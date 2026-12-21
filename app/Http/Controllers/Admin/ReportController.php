<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\StudentReportMail;
use App\Models\Classes;
use App\Models\Paper;
use App\Models\PaperAttempt;
use App\Models\User;
use App\Services\StudentReportPdfGenerator;
use App\Services\StudentReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ReportController extends Controller
{
    /**
     * Display the Create a Report (Individual Student Report) page.
     */
    public function index(Request $request)
    {
        $classes = Classes::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $papers = Paper::orderBy('title')->get(['id', 'title', 'type', 'class_id', 'subject_id']);

        $initialState = $this->resolveSelectorState($request);

        return view('admin.reports.create', compact('classes', 'papers', 'initialState'));
    }

    /**
     * AJAX: Fetch real-time student selector list, attempts, and report metrics.
     */
    public function fetchData(Request $request)
    {
        $state = $this->resolveSelectorState($request);

        return response()->json(array_merge(['success' => true], $state));
    }

    /**
     * AJAX: Re-evaluate objective questions for an attempt against live Question Bank keys.
     */
    public function regrade(Request $request)
    {
        $request->validate([
            'attempt_id' => 'required|integer|exists:paper_attempts,id',
        ]);

        $attempt = PaperAttempt::findOrFail((int) $request->input('attempt_id'));
        $report = StudentReportService::regradeAttempt($attempt);

        return response()->json([
            'success' => true,
            'message' => 'Attempt regraded successfully against current answer keys.',
            'report'  => $report,
        ]);
    }

    /**
     * AJAX: Manually grade or update marks and tutor feedback for a single question.
     */
    public function gradeQuestion(Request $request, PaperAttempt $attempt)
    {
        $validated = $request->validate([
            'question_id'    => 'required|integer|exists:questions,id',
            'marks_obtained' => 'required|numeric|min:0|max:1000',
            'is_correct'     => 'nullable|boolean',
            'feedback'       => 'nullable|string|max:2000',
        ]);

        try {
            $isCorrectOverride = array_key_exists('is_correct', $validated) && $validated['is_correct'] !== null
                ? (bool) $validated['is_correct']
                : null;

            $report = StudentReportService::gradeSingleQuestion(
                $attempt,
                (int) $validated['question_id'],
                (float) $validated['marks_obtained'],
                $isCorrectOverride,
                $validated['feedback'] ?? null,
                auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Question grade and feedback saved successfully.',
                'report'  => $report,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Download the Individual Student Report as a PDF document.
     */
    public function exportPdf(Request $request)
    {
        $request->validate([
            'attempt_id' => 'required|integer|exists:paper_attempts,id',
        ]);

        $attempt = PaperAttempt::findOrFail((int) $request->input('attempt_id'));
        $report = StudentReportService::buildReportPayload($attempt);
        $pdfBytes = StudentReportPdfGenerator::generate($report);

        $safeStudent = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($report['student']['name'] ?? 'Student')) ?: 'Student';
        $safePaper = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($report['paper']['title'] ?? 'Report')) ?: 'Report';
        $filename = "Individual_Student_Report_{$safeStudent}_{$safePaper}.pdf";

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Send the Individual Student Report with PDF attachment to parent/guardian email.
     */
    public function emailParents(Request $request)
    {
        $validated = $request->validate([
            'attempt_id'  => 'required|integer|exists:paper_attempts,id',
            'email'       => 'required|email|max:255',
            'custom_note' => 'nullable|string|max:2000',
        ]);

        $attempt = PaperAttempt::findOrFail((int) $validated['attempt_id']);
        $report = StudentReportService::buildReportPayload($attempt);

        try {
            Mail::to($validated['email'])->send(new StudentReportMail($report, $validated['custom_note'] ?? null));

            return response()->json([
                'success' => true,
                'message' => 'Student report emailed successfully to ' . $validated['email'] . '.',
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to email student report to parent', [
                'attempt_id' => $attempt->id,
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to send email right now. Please verify your SMTP configuration in System Configs.',
            ], 500);
        }
    }

    /**
     * Resolve live dropdown options, active student/attempt selection, and computed report payload.
     *
     * @return array<string, mixed>
     */
    private function resolveSelectorState(Request $request): array
    {
        $classId = $request->filled('class_id') ? (int) $request->input('class_id') : null;
        $paperId = $request->filled('paper_id') ? (int) $request->input('paper_id') : null;
        $requestedAttemptId = $request->filled('attempt_id') ? (int) $request->input('attempt_id') : null;
        $requestedStudentId = $request->filled('student_id') ? (int) $request->input('student_id') : null;

        // If attempt_id is explicitly provided without student_id, bind student_id to that attempt's owner
        $explicitAttempt = $requestedAttemptId ? PaperAttempt::find($requestedAttemptId) : null;
        if ($explicitAttempt && ! $requestedStudentId) {
            $requestedStudentId = (int) $explicitAttempt->user_id;
        }

        $studentsQuery = User::where('role', 'student')
            ->with(['studentDetail.parent', 'classes'])
            ->withCount('paperAttempts')
            ->orderBy('name');

        if ($classId) {
            $studentsQuery->whereHas('classes', fn ($q) => $q->where('classes.id', $classId));
        }

        if ($paperId) {
            $studentsQuery->whereHas('paperAttempts', fn ($q) => $q->where('paper_id', $paperId));
        }

        $students = $studentsQuery->get();

        // Fallback: if paper filter produced 0 students with attempts, still show class/all students
        if ($students->isEmpty() && $paperId) {
            $fallbackQuery = User::where('role', 'student')
                ->with(['studentDetail.parent', 'classes'])
                ->withCount('paperAttempts')
                ->orderBy('name');
            if ($classId) {
                $fallbackQuery->whereHas('classes', fn ($q) => $q->where('classes.id', $classId));
            }
            $students = $fallbackQuery->get();
        }

        // Determine selected student
        $selectedStudent = $requestedStudentId
            ? $students->firstWhere('id', $requestedStudentId)
            : null;

        if (! $selectedStudent && $students->isNotEmpty()) {
            // Default to the student owning the latest completed attempt in scope
            $latestQuery = PaperAttempt::whereIn('user_id', $students->pluck('id'))
                ->when($paperId, fn ($q) => $q->where('paper_id', $paperId))
                ->orderByRaw("CASE WHEN status = 'completed' THEN 0 ELSE 1 END")
                ->orderByDesc('completed_at')
                ->orderByDesc('id');

            $latestAttempt = $latestQuery->first();
            $selectedStudent = $latestAttempt
                ? ($students->firstWhere('id', (int) $latestAttempt->user_id) ?? $students->first())
                : $students->first();
        }

        // Build student attempts list
        $attemptsList = collect();
        $selectedAttempt = null;

        if ($selectedStudent) {
            $attemptsList = PaperAttempt::with('paper')
                ->where('user_id', $selectedStudent->id)
                ->when($paperId, fn ($q) => $q->where('paper_id', $paperId))
                ->orderByRaw("CASE WHEN status = 'completed' THEN 0 ELSE 1 END")
                ->orderByDesc('completed_at')
                ->orderByDesc('id')
                ->get();

            if ($explicitAttempt && (int) $explicitAttempt->user_id === (int) $selectedStudent->id) {
                $selectedAttempt = $attemptsList->firstWhere('id', $explicitAttempt->id) ?? $explicitAttempt;
            } else {
                $selectedAttempt = $attemptsList->first();
            }
        }

        $report = $selectedAttempt ? StudentReportService::buildReportPayload($selectedAttempt) : null;

        return [
            'filters' => [
                'class_id'   => $classId,
                'paper_id'   => $paperId,
                'student_id' => $selectedStudent?->id,
                'attempt_id' => $selectedAttempt?->id,
            ],
            'students' => $students->map(function (User $s) {
                $classLabel = $s->classes->first()?->name ?: ($s->studentDetail?->group_year ?: 'Unassigned');
                $code = StudentReportService::formatStudentCode($s);
                return [
                    'id'             => $s->id,
                    'name'           => $s->name,
                    'code'           => $code,
                    'class_label'    => $classLabel,
                    'display_label'  => "{$s->name} ({$classLabel} • ID: {$code})",
                    'parent_name'    => $s->studentDetail?->parent?->name ?? '',
                    'parent_email'   => $s->studentDetail?->parent?->email ?? '',
                    'attempts_count' => (int) ($s->paper_attempts_count ?? 0),
                ];
            })->values()->all(),
            'attempts' => $attemptsList->map(function (PaperAttempt $a) {
                $dt = $a->completed_at ?? $a->updated_at ?? $a->created_at;
                $qCount = $a->paper ? $a->paper->questions()->count() : (int) $a->total_questions;
                $statusTag = $a->status === 'completed' ? '' : ' [' . ucfirst(str_replace('_', ' ', $a->status)) . ']';
                return [
                    'id'             => $a->id,
                    'paper_id'       => $a->paper_id,
                    'paper_title'    => $a->paper?->title ?? 'Deleted Paper',
                    'question_count' => $qCount,
                    'status'         => $a->status,
                    'date_label'     => $dt ? $dt->format('M d, Y') : '',
                    'display_label'  => ($a->paper?->title ?? 'Assessment') . " ({$qCount} Questions)" . $statusTag . ($dt ? ' • ' . $dt->format('M d, Y') : ''),
                ];
            })->values()->all(),
            'report' => $report,
        ];
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\GroupReportMail;
use App\Mail\StudentReportMail;
use App\Models\Classes;
use App\Models\Paper;
use App\Models\PaperAttempt;
use App\Models\User;
use App\Services\GroupReportPdfGenerator;
use App\Services\GroupReportService;
use App\Services\StudentReportPdfGenerator;
use App\Services\StudentReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ReportController extends Controller
{
    /**
     * Display the Create a Report (Individual & Group Report) page.
     */
    public function index(Request $request)
    {
        $classes = Classes::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $papers = Paper::orderBy('title')->get(['id', 'title', 'type', 'class_id', 'subject_id']);

        $initialMode = $request->input('mode') === 'group' ? 'group' : 'individual';
        $initialState = $this->resolveSelectorState($request);
        $initialGroupState = GroupReportService::resolveGroupState(
            $request->input('group_class_id') ?? $request->input('class_id'),
            $request->filled('paper_id') ? (int) $request->input('paper_id') : null
        );

        return view('admin.reports.create', compact(
            'classes',
            'papers',
            'initialMode',
            'initialState',
            'initialGroupState'
        ));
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
     * AJAX: Fetch real-time Group Report selector options, analytics, and leaderboard.
     */
    public function fetchGroupData(Request $request)
    {
        $classKey = $request->filled('class_id') ? (string) $request->input('class_id') : null;
        $paperId = $request->filled('paper_id') ? (int) $request->input('paper_id') : null;

        $state = GroupReportService::resolveGroupState($classKey, $paperId);

        return response()->json(array_merge(['success' => true], $state));
    }

    /**
     * Download the Group Assessment Report as a PDF document.
     */
    public function exportGroupPdf(Request $request)
    {
        $validated = $request->validate([
            'paper_id' => 'required|integer|exists:papers,id',
            'class_id' => 'nullable|string|max:32',
        ]);

        $state = GroupReportService::resolveGroupState(
            $validated['class_id'] ?? null,
            (int) $validated['paper_id']
        );
        $report = $state['report'];

        if (! $report) {
            abort(404, 'Group report data not found.');
        }

        $pdfBytes = GroupReportPdfGenerator::generate($report);
        $safeGroup = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($report['group']['name'] ?? 'Group')) ?: 'Group';
        $safePaper = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($report['paper']['title'] ?? 'Report')) ?: 'Report';
        $filename = "Group_Report_{$safeGroup}_{$safePaper}.pdf";

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Download the Group Assessment Report leaderboard as a CSV spreadsheet.
     */
    public function exportGroupCsv(Request $request)
    {
        $validated = $request->validate([
            'paper_id' => 'required|integer|exists:papers,id',
            'class_id' => 'nullable|string|max:32',
        ]);

        $state = GroupReportService::resolveGroupState(
            $validated['class_id'] ?? null,
            (int) $validated['paper_id']
        );
        $report = $state['report'];

        if (! $report) {
            abort(404, 'Group report data not found.');
        }

        $safeGroup = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($report['group']['name'] ?? 'Group')) ?: 'Group';
        $safePaper = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($report['paper']['title'] ?? 'Report')) ?: 'Report';
        $filename = "Group_Report_{$safeGroup}_{$safePaper}.csv";

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, [
            'Rank',
            'Student Name',
            'Student ID',
            'Score',
            'Max Marks',
            'Percentage',
            'Accuracy',
            'Time Taken',
            'Status',
        ]);

        foreach ($report['leaderboard'] ?? [] as $row) {
            fputcsv($handle, [
                $this->sanitizeCsvCell((string) $row['rank_display']),
                $this->sanitizeCsvCell((string) $row['student_name']),
                $this->sanitizeCsvCell((string) $row['student_code']),
                $row['score_earned'] !== null ? StudentReportService::formatNumber((float) $row['score_earned']) : '—',
                StudentReportService::formatNumber((float) ($row['score_max'] ?? 0)),
                $this->sanitizeCsvCell((string) $row['percentage_text']),
                $this->sanitizeCsvCell((string) $row['accuracy_text']),
                $this->sanitizeCsvCell((string) $row['time_short']),
                $this->sanitizeCsvCell((string) $row['status_label']),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Send the Group Assessment Report summary with PDF attachment via email.
     */
    public function emailGroupSummary(Request $request)
    {
        $validated = $request->validate([
            'paper_id'    => 'required|integer|exists:papers,id',
            'class_id'    => 'nullable|string|max:32',
            'email'       => 'required|string|max:1000',
            'custom_note' => 'nullable|string|max:2000',
        ]);

        $recipients = array_values(array_filter(array_map('trim', explode(',', $validated['email']))));
        if (empty($recipients)) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter at least one valid recipient email address.',
            ], 422);
        }

        foreach ($recipients as $addr) {
            if (! filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                return response()->json([
                    'success' => false,
                    'message' => "Invalid email address: {$addr}",
                ], 422);
            }
        }

        $state = GroupReportService::resolveGroupState(
            $validated['class_id'] ?? null,
            (int) $validated['paper_id']
        );
        $report = $state['report'];

        if (! $report) {
            return response()->json([
                'success' => false,
                'message' => 'Group report data could not be loaded for this assessment.',
            ], 422);
        }

        try {
            Mail::to($recipients)->send(new GroupReportMail($report, $validated['custom_note'] ?? null));

            return response()->json([
                'success' => true,
                'message' => 'Group report summary emailed successfully to ' . implode(', ', $recipients) . '.',
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to email group assessment report', [
                'paper_id' => $validated['paper_id'],
                'class_id' => $validated['class_id'] ?? null,
                'error'    => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to send email right now. Please verify your SMTP configuration in System Configs.',
            ], 500);
        }
    }

    private function sanitizeCsvCell(string $value): string
    {
        $trimmed = ltrim($value);
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        if ($trimmed !== '' && $trimmed[0] === '-' && ! is_numeric($trimmed)) {
            return "'" . $value;
        }

        return $value;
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

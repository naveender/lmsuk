<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\CohortReportMail;
use App\Models\User;
use App\Services\CohortReportPdfGenerator;
use App\Services\CohortReportService;
use App\Services\StudentReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CohortReportController extends Controller
{
    /**
     * Display the Cohort Performance Report page.
     */
    public function index(Request $request)
    {
        $cohortKey = $request->filled('cohort_id') ? (string) $request->input('cohort_id') : null;
        $paperId = $request->filled('paper_id') ? (int) $request->input('paper_id') : null;
        $subjectId = $request->filled('subject_id') ? (string) $request->input('subject_id') : null;

        $initialState = CohortReportService::resolveCohortState($cohortKey, $paperId, $subjectId);

        $teachers = User::whereIn('role', ['tutor', 'admin'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        return view('admin.reports.cohort', compact('initialState', 'teachers'));
    }

    /**
     * AJAX: Fetch live cohort performance data for selected cohort, assessment, and subject.
     */
    public function fetchData(Request $request)
    {
        $cohortKey = $request->filled('cohort_id') ? (string) $request->input('cohort_id') : null;
        $paperId = $request->filled('paper_id') ? (int) $request->input('paper_id') : null;
        $subjectId = $request->filled('subject_id') ? (string) $request->input('subject_id') : null;

        $state = CohortReportService::resolveCohortState($cohortKey, $paperId, $subjectId);

        return response()->json(array_merge(['success' => true], $state));
    }

    /**
     * AJAX: Compare two cohorts side-by-side on the same assessment and subject scope.
     */
    public function compare(Request $request)
    {
        $validated = $request->validate([
            'paper_id'   => 'required|integer|exists:papers,id',
            'cohort_a'   => 'required|string|max:32',
            'cohort_b'   => 'required|string|max:32',
            'subject_id' => 'nullable|string|max:32',
        ]);

        $comparison = CohortReportService::compareCohorts(
            $validated['cohort_a'],
            $validated['cohort_b'],
            (int) $validated['paper_id'],
            $validated['subject_id'] ?? null
        );

        return response()->json(array_merge(['success' => true], $comparison));
    }

    /**
     * Download the Cohort Performance Report as a PDF document.
     */
    public function exportPdf(Request $request)
    {
        $validated = $request->validate([
            'paper_id'   => 'required|integer|exists:papers,id',
            'cohort_id'  => 'nullable|string|max:32',
            'subject_id' => 'nullable|string|max:32',
        ]);

        $state = CohortReportService::resolveCohortState(
            $validated['cohort_id'] ?? null,
            (int) $validated['paper_id'],
            $validated['subject_id'] ?? null
        );
        $report = $state['report'];

        if (! $report) {
            abort(404, 'Cohort report data not found.');
        }

        $pdfBytes = CohortReportPdfGenerator::generate($report);
        $safeCohort = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($report['cohort']['name'] ?? 'Cohort')) ?: 'Cohort';
        $safePaper = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($report['paper']['title'] ?? 'Report')) ?: 'Report';
        $filename = "Cohort_Report_{$safeCohort}_{$safePaper}.pdf";

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Download the Cohort Student Performance Directory as a CSV spreadsheet.
     */
    public function exportCsv(Request $request)
    {
        $validated = $request->validate([
            'paper_id'   => 'required|integer|exists:papers,id',
            'cohort_id'  => 'nullable|string|max:32',
            'subject_id' => 'nullable|string|max:32',
        ]);

        $state = CohortReportService::resolveCohortState(
            $validated['cohort_id'] ?? null,
            (int) $validated['paper_id'],
            $validated['subject_id'] ?? null
        );
        $report = $state['report'];

        if (! $report) {
            abort(404, 'Cohort report data not found.');
        }

        $safeCohort = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($report['cohort']['name'] ?? 'Cohort')) ?: 'Cohort';
        $safePaper = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($report['paper']['title'] ?? 'Report')) ?: 'Report';
        $filename = "Cohort_Report_{$safeCohort}_{$safePaper}.csv";

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, [
            'Rank',
            'Student Name',
            'ID',
            'Score',
            'Max Marks',
            'Percentage',
            'Subject Strengths',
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
                $this->sanitizeCsvCell((string) $row['subject_strengths']),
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
     * Share the Cohort Performance Report via email (with PDF attachment) to selected teachers/tutors.
     */
    public function shareWithTeachers(Request $request)
    {
        $validated = $request->validate([
            'paper_id'      => 'required|integer|exists:papers,id',
            'cohort_id'     => 'nullable|string|max:32',
            'subject_id'    => 'nullable|string|max:32',
            'teacher_emails'=> 'nullable|array',
            'teacher_emails.*' => 'nullable|email|max:255',
            'email'         => 'nullable|string|max:1000',
            'custom_note'   => 'nullable|string|max:2000',
        ]);

        $recipients = collect($validated['teacher_emails'] ?? [])
            ->merge(explode(',', (string) ($validated['email'] ?? '')))
            ->map(fn ($addr) => trim((string) $addr))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($recipients)) {
            return response()->json([
                'success' => false,
                'message' => 'Please select at least one teacher or enter a valid email address.',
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

        $state = CohortReportService::resolveCohortState(
            $validated['cohort_id'] ?? null,
            (int) $validated['paper_id'],
            $validated['subject_id'] ?? null
        );
        $report = $state['report'];

        if (! $report) {
            return response()->json([
                'success' => false,
                'message' => 'Cohort report data could not be loaded for this assessment.',
            ], 422);
        }

        try {
            Mail::to($recipients)->send(new CohortReportMail($report, $validated['custom_note'] ?? null));

            return response()->json([
                'success' => true,
                'message' => 'Cohort report shared successfully with ' . implode(', ', $recipients) . '.',
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to share cohort report with teachers', [
                'paper_id'  => $validated['paper_id'],
                'cohort_id' => $validated['cohort_id'] ?? null,
                'error'     => $e->getMessage(),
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
}

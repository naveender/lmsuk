<?php

namespace App\Services;

use App\Models\Classes;
use App\Models\Paper;
use App\Models\PaperAttempt;
use App\Models\Subject;
use App\Models\User;
use App\Models\YearGroup;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CohortReportService
{
    private const HIGH_ACHIEVER_THRESHOLD = 85.0;
    private const PROFICIENT_THRESHOLD = 70.0;
    private const PASS_THRESHOLD = StudentReportService::PASS_PERCENTAGE; // 50.0%

    /**
     * Resolve cohort, assessment, and subject filter options plus the computed Cohort Report payload.
     *
     * @return array<string, mixed>
     */
    public static function resolveCohortState(
        ?string $requestedCohortKey,
        ?int $requestedPaperId,
        ?string $requestedSubjectId = null
    ): array {
        $cohortsData = self::buildCohortOptions();
        $cohorts = $cohortsData['options'];
        $classes = $cohortsData['classes'];
        $yearGroups = $cohortsData['year_groups'];

        $selectedCohortKey = self::resolveSelectedCohortKey($requestedCohortKey, $classes, $yearGroups);
        $cohortMeta = self::resolveCohortStudentsAndMeta($selectedCohortKey, $classes, $yearGroups);

        /** @var Collection<int, User> $students */
        $students = $cohortMeta['students'];
        $studentIds = $students->pluck('id');

        // Load papers with question counts and subject metadata
        $papers = Paper::with(['subject:id,title'])
            ->withCount('questions')
            ->orderBy('title')
            ->get([
                'id',
                'title',
                'type',
                'total_time',
                'default_marks',
                'subject_id',
                'topic_id',
                'class_id',
                'year_group_id',
            ]);

        $attemptMetaByPaper = $studentIds->isNotEmpty()
            ? PaperAttempt::whereIn('user_id', $studentIds)
                ->selectRaw("paper_id, MAX(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as has_completed, MAX(COALESCE(completed_at, updated_at, created_at)) as latest_dt")
                ->groupBy('paper_id')
                ->get()
                ->keyBy('paper_id')
            : collect();

        $selectedPaper = $requestedPaperId ? $papers->firstWhere('id', $requestedPaperId) : null;
        if (! $selectedPaper && $papers->isNotEmpty()) {
            $bestAttemptMeta = $attemptMetaByPaper
                ->sortByDesc(fn ($m) => sprintf('%d_%s', (int) $m->has_completed, (string) $m->latest_dt))
                ->first();

            $selectedPaper = $bestAttemptMeta
                ? ($papers->firstWhere('id', (int) $bestAttemptMeta->paper_id) ?? $papers->first())
                : $papers->first();
        }

        $paperOptions = $papers->map(function (Paper $p) use ($attemptMetaByPaper) {
            $qCount = (int) $p->questions_count;
            $meta = $attemptMetaByPaper->get($p->id);
            return [
                'id'             => $p->id,
                'title'          => $p->title,
                'question_count' => $qCount,
                'has_attempts'   => $meta !== null,
                'display_label'  => "{$p->title} ({$qCount} " . Str::plural('Question', $qCount) . ')',
            ];
        })->values()->all();

        // Build Subject filter options from the selected paper's questions
        $subjectFilterData = self::resolveSubjectOptions($selectedPaper, $requestedSubjectId);
        $subjectOptions = $subjectFilterData['options'];
        $selectedSubjectKey = $subjectFilterData['selected_key'];
        $activeSubject = $subjectFilterData['selected_subject'];

        $report = $selectedPaper
            ? self::buildCohortReportPayload(
                $cohortMeta['meta'],
                $selectedPaper,
                $students,
                $activeSubject,
                $classes
            )
            : null;

        return [
            'filters' => [
                'cohort_id'  => $selectedCohortKey,
                'paper_id'   => $selectedPaper?->id,
                'subject_id' => $selectedSubjectKey,
            ],
            'cohorts'  => $cohorts,
            'papers'   => $paperOptions,
            'subjects' => $subjectOptions,
            'report'   => $report,
        ];
    }

    /**
     * Compare two cohorts side-by-side on a given assessment and optional subject filter.
     *
     * @return array<string, mixed>
     */
    public static function compareCohorts(
        string $cohortAKey,
        string $cohortBKey,
        int $paperId,
        ?string $requestedSubjectId = null
    ): array {
        $cohortsData = self::buildCohortOptions();
        $classes = $cohortsData['classes'];
        $yearGroups = $cohortsData['year_groups'];

        $keyA = self::resolveSelectedCohortKey($cohortAKey, $classes, $yearGroups);
        $keyB = self::resolveSelectedCohortKey($cohortBKey, $classes, $yearGroups);

        $paper = Paper::with([
            'subject',
            'topic',
            'questions.subject',
            'questions.topic',
            'questions.subtopic',
        ])->findOrFail($paperId);

        $subjectFilterData = self::resolveSubjectOptions($paper, $requestedSubjectId);
        $activeSubject = $subjectFilterData['selected_subject'];

        $metaA = self::resolveCohortStudentsAndMeta($keyA, $classes, $yearGroups);
        $metaB = self::resolveCohortStudentsAndMeta($keyB, $classes, $yearGroups);

        $reportA = self::buildCohortReportPayload($metaA['meta'], $paper, $metaA['students'], $activeSubject, $classes);
        $reportB = self::buildCohortReportPayload($metaB['meta'], $paper, $metaB['students'], $activeSubject, $classes);

        $avgPctDiff = round((float) $reportA['kpis']['avg_percentage'] - (float) $reportB['kpis']['avg_percentage'], 1);
        $passRateDiff = round((float) $reportA['kpis']['pass_rate'] - (float) $reportB['kpis']['pass_rate'], 1);
        $completionDiff = round((float) $reportA['kpis']['completion_rate'] - (float) $reportB['kpis']['completion_rate'], 1);
        $timeDiffSeconds = (int) $reportA['kpis']['avg_time_seconds'] - (int) $reportB['kpis']['avg_time_seconds'];

        return [
            'paper' => [
                'id'            => $paper->id,
                'title'         => $paper->title,
                'subject_label' => $activeSubject?->title ?? 'All Subjects',
            ],
            'cohort_a' => $reportA,
            'cohort_b' => $reportB,
            'deltas'   => [
                'avg_pct_diff'        => $avgPctDiff,
                'avg_pct_text'        => self::formatSignedDelta($avgPctDiff, '%'),
                'pass_rate_diff'      => $passRateDiff,
                'pass_rate_text'      => self::formatSignedDelta($passRateDiff, '%'),
                'completion_diff'     => $completionDiff,
                'completion_text'     => self::formatSignedDelta($completionDiff, '%'),
                'time_diff_seconds'   => $timeDiffSeconds,
                'time_diff_formatted' => ($timeDiffSeconds >= 0 ? '+' : '-') . StudentReportService::formatDuration(abs($timeDiffSeconds))['short'],
            ],
        ];
    }

    /**
     * Build the full Cohort Performance Report payload.
     *
     * @param  array{id: string, name: string, type: string, display_label: string}  $cohortMeta
     * @param  Collection<int, User>  $students
     * @param  Collection<int, Classes>  $allActiveClasses
     * @return array<string, mixed>
     */
    public static function buildCohortReportPayload(
        array $cohortMeta,
        Paper $paper,
        Collection $students,
        ?Subject $activeSubject,
        Collection $allActiveClasses
    ): array {
        $paper->loadMissing([
            'subject',
            'topic',
            'questions.subject',
            'questions.topic',
            'questions.subtopic',
        ]);

        $allQuestions = $paper->questions;
        $activeSubjectId = $activeSubject?->id;

        $questionsInScope = $activeSubjectId !== null
            ? $allQuestions->filter(function ($q) use ($activeSubjectId, $paper) {
                $qSubjectId = $q->subject_id ?? $paper->subject_id;
                return $qSubjectId !== null && (int) $qSubjectId === (int) $activeSubjectId;
            })->values()
            : $allQuestions->values();

        $totalQuestionsInScope = $questionsInScope->count();
        $scopeMaxScore = 0.0;
        foreach ($questionsInScope as $q) {
            $qMax = (float) ($q->pivot->marks ?? $q->marks ?? $paper->default_marks ?? 1);
            $scopeMaxScore += max(1.0, $qMax);
        }

        $studentIds = $students->pluck('id');
        $attemptsByUser = $studentIds->isNotEmpty()
            ? PaperAttempt::where('paper_id', $paper->id)
                ->whereIn('user_id', $studentIds)
                ->with('answers')
                ->orderByRaw("CASE WHEN status = 'completed' THEN 0 ELSE 1 END")
                ->orderByDesc('completed_at')
                ->orderByDesc('id')
                ->get()
                ->groupBy('user_id')
                ->map->first()
            : collect();

        $completedEntries = [];
        $otherEntries = [];
        $topicBuckets = [];
        $questionAggregates = [];
        $latestCompletedAt = null;
        $fallbackMaxScore = $scopeMaxScore;
        $distinctSubjectsInScope = $questionsInScope
            ->map(fn ($q) => $q->subject_id ?? $paper->subject_id)
            ->filter()
            ->unique()
            ->count();

        // Pre-seed question aggregates in exact display order
        foreach ($questionsInScope as $idx => $q) {
            $qMax = max(1.0, (float) ($q->pivot->marks ?? $q->marks ?? $paper->default_marks ?? 1));
            $topicName = $q->topic?->name ?? $q->subtopic?->name ?? $paper->topic?->name ?? '';
            $subjName = $q->subject?->title ?? $paper->subject?->title ?? '';

            $questionAggregates[$q->id] = [
                'number'         => $idx + 1,
                'q_label'        => 'Q' . ($idx + 1),
                'question_id'    => $q->id,
                'title'          => (string) $q->title,
                'type_label'     => $q->type_label,
                'difficulty'     => ucfirst((string) ($q->difficulty ?: 'medium')),
                'subject_name'   => $subjName !== '' ? $subjName : 'General',
                'topic_name'     => $topicName !== '' ? $topicName : ($subjName !== '' ? $subjName : 'General'),
                'marks_max'      => $qMax,
                'earned_sum'     => 0.0,
                'possible_sum'   => 0.0,
                'correct_count'  => 0,
                'partial_count'  => 0,
                'incorrect_count'=> 0,
                'skipped_count'  => 0,
                'time_sum'       => 0,
                'answer_count'   => 0,
                'evaluated_count'=> 0,
            ];
        }

        foreach ($students as $student) {
            /** @var PaperAttempt|null $attempt */
            $attempt = $attemptsByUser->get($student->id);
            $code = StudentReportService::formatStudentCode($student);

            if (! $attempt) {
                $otherEntries[] = [
                    'student_id'        => $student->id,
                    'student_name'      => $student->name,
                    'student_code'      => $code,
                    'attempt_id'        => null,
                    'score_earned'      => null,
                    'score_max'         => $scopeMaxScore,
                    'score_display'     => '—',
                    'percentage'        => null,
                    'percentage_text'   => '—',
                    'accuracy'          => null,
                    'accuracy_text'     => '—',
                    'subject_strengths' => '—',
                    'time_seconds'      => 0,
                    'time_short'        => '—',
                    'status_key'        => 'not_started',
                    'status_label'      => 'Not Started',
                    'passed'            => null,
                    'report_url'        => null,
                ];
                continue;
            }

            $eval = self::evaluateAttemptInScope(
                $paper,
                $attempt,
                $questionsInScope,
                $scopeMaxScore,
                $activeSubjectId !== null,
                $distinctSubjectsInScope
            );

            if ($fallbackMaxScore <= 0 && $eval['max_score'] > 0) {
                $fallbackMaxScore = $eval['max_score'];
            }

            $duration = StudentReportService::formatDuration((int) $attempt->time_spent);
            $isCompleted = $attempt->status === 'completed';

            if ($isCompleted) {
                $completedDt = $attempt->completed_at ?? $attempt->updated_at ?? $attempt->created_at;
                if ($completedDt && (! $latestCompletedAt || $completedDt->gt($latestCompletedAt))) {
                    $latestCompletedAt = $completedDt;
                }

                foreach ($eval['topic_buckets'] as $tKey => $tb) {
                    if (! isset($topicBuckets[$tKey])) {
                        $topicBuckets[$tKey] = [
                            'label'          => $tb['label'],
                            'earned'         => 0.0,
                            'max'            => 0.0,
                            'question_count' => $tb['question_count'],
                        ];
                    }
                    $topicBuckets[$tKey]['earned'] += $tb['earned'];
                    $topicBuckets[$tKey]['max'] += $tb['max'];
                }

                foreach ($eval['question_outcomes'] as $qid => $outcome) {
                    if (! isset($questionAggregates[$qid])) {
                        continue;
                    }
                    $questionAggregates[$qid]['earned_sum'] += $outcome['earned'];
                    $questionAggregates[$qid]['possible_sum'] += $outcome['max'];
                    $questionAggregates[$qid]['time_sum'] += $outcome['time_spent'];
                    $questionAggregates[$qid]['answer_count'] += $outcome['answered'] ? 1 : 0;
                    $questionAggregates[$qid]['evaluated_count']++;

                    match ($outcome['bucket']) {
                        'correct' => $questionAggregates[$qid]['correct_count']++,
                        'partial' => $questionAggregates[$qid]['partial_count']++,
                        'skipped' => $questionAggregates[$qid]['skipped_count']++,
                        default   => $questionAggregates[$qid]['incorrect_count']++,
                    };
                }

                $passed = $eval['score_percentage'] >= self::PASS_THRESHOLD;

                $completedEntries[] = [
                    'student_id'        => $student->id,
                    'student_name'      => $student->name,
                    'student_code'      => $code,
                    'attempt_id'        => $attempt->id,
                    'score_earned'      => $eval['earned'],
                    'score_max'         => $eval['max_score'],
                    'score_display'     => StudentReportService::formatNumber($eval['earned']) . ' / ' . StudentReportService::formatNumber($eval['max_score']),
                    'percentage'        => $eval['score_percentage'],
                    'percentage_text'   => number_format($eval['score_percentage'], 1) . '%',
                    'accuracy'          => $eval['accuracy_percentage'],
                    'accuracy_text'     => $eval['accuracy_percentage'] . '%',
                    'subject_strengths' => $eval['subject_strengths'],
                    'time_seconds'      => (int) $attempt->time_spent,
                    'time_short'        => $duration['short'],
                    'status_key'        => $passed ? 'passed' : 'failed',
                    'status_label'      => $passed ? 'Passed' : 'Failed / Retake',
                    'passed'            => $passed,
                    'report_url'        => route('admin.reports.index', [
                        'student_id' => $student->id,
                        'attempt_id' => $attempt->id,
                    ]),
                ];
            } else {
                $statusLabel = ucfirst(str_replace('_', ' ', (string) $attempt->status));
                $otherEntries[] = [
                    'student_id'        => $student->id,
                    'student_name'      => $student->name,
                    'student_code'      => $code,
                    'attempt_id'        => $attempt->id,
                    'score_earned'      => null,
                    'score_max'         => $eval['max_score'],
                    'score_display'     => '—',
                    'percentage'        => null,
                    'percentage_text'   => '—',
                    'accuracy'          => null,
                    'accuracy_text'     => '—',
                    'subject_strengths' => '—',
                    'time_seconds'      => (int) $attempt->time_spent,
                    'time_short'        => $duration['short'],
                    'status_key'        => 'in_progress',
                    'status_label'      => $statusLabel,
                    'passed'            => null,
                    'report_url'        => route('admin.reports.index', [
                        'student_id' => $student->id,
                        'attempt_id' => $attempt->id,
                    ]),
                ];
            }
        }

        $effectiveMaxScore = $scopeMaxScore > 0 ? $scopeMaxScore : $fallbackMaxScore;

        // Sort completed rows for leaderboard (percentage DESC, accuracy DESC, time ASC, name ASC)
        usort($completedEntries, function (array $a, array $b) {
            if (abs($b['percentage'] - $a['percentage']) > 0.0001) {
                return $b['percentage'] <=> $a['percentage'];
            }
            if ($b['accuracy'] !== $a['accuracy']) {
                return $b['accuracy'] <=> $a['accuracy'];
            }
            if ($a['time_seconds'] !== $b['time_seconds']) {
                return $a['time_seconds'] <=> $b['time_seconds'];
            }
            return strcmp($a['student_name'], $b['student_name']);
        });

        $completedCount = count($completedEntries);
        foreach ($completedEntries as &$entry) {
            $higher = 0;
            foreach ($completedEntries as $other) {
                if ($other['percentage'] > $entry['percentage'] + 0.0001) {
                    $higher++;
                }
            }
            $entry['rank'] = $higher + 1;
            $entry['rank_display'] = '#' . $entry['rank'];
        }
        unset($entry);

        foreach ($otherEntries as &$otherEntry) {
            $otherEntry['rank'] = null;
            $otherEntry['rank_display'] = '—';
        }
        unset($otherEntry);

        $leaderboard = array_merge($completedEntries, $otherEntries);

        // Compute KPI summary
        $totalStudents = $students->count();
        $avgScore = 0.0;
        $avgPct = 0.0;
        $passedCount = 0;
        $failedCount = 0;
        $passRatePct = 0.0;
        $highestEarned = 0.0;
        $lowestEarned = 0.0;
        $highestStudentName = '—';
        $lowestStudentName = '—';
        $avgSeconds = 0;
        $avgTimeShort = '0m 00s';

        if ($completedCount > 0) {
            $avgScore = round(collect($completedEntries)->avg('score_earned'), 1);
            $avgPct = $effectiveMaxScore > 0 ? round(($avgScore / $effectiveMaxScore) * 100, 1) : 0.0;
            $passedCount = collect($completedEntries)->where('passed', true)->count();
            $failedCount = $completedCount - $passedCount;
            $passRatePct = round(($passedCount / $completedCount) * 100, 1);

            $highestRow = collect($completedEntries)->sortByDesc('score_earned')->first();
            $lowestRow = collect($completedEntries)->sortBy('score_earned')->first();
            $highestEarned = (float) ($highestRow['score_earned'] ?? 0);
            $lowestEarned = (float) ($lowestRow['score_earned'] ?? 0);
            $highestStudentName = (string) ($highestRow['student_name'] ?? '—');
            $lowestStudentName = (string) ($lowestRow['student_name'] ?? '—');

            $avgSeconds = (int) round(collect($completedEntries)->avg('time_seconds'));
            $avgTimeShort = StudentReportService::formatDuration($avgSeconds)['short'];
        }

        $completionRatePct = $totalStudents > 0
            ? round(($completedCount / $totalStudents) * 100, 1)
            : 0.0;

        $passMark = round($effectiveMaxScore * (self::PASS_THRESHOLD / 100), 2);
        $delta = self::computeCohortDelta(
            $cohortMeta,
            $paper,
            $studentIds,
            $questionsInScope,
            $effectiveMaxScore,
            $activeSubjectId,
            $avgPct,
            $completedCount,
            $latestCompletedAt,
            $allActiveClasses
        );

        // 4 Pie / Donut Charts
        $scoreRangeDistribution = self::buildScoreRangePie(
            collect($completedEntries)->pluck('score_earned')->all(),
            $effectiveMaxScore,
            $completedCount
        );

        $passFailBreakdown = [
            'passed_count' => $passedCount,
            'passed_pct'   => $completedCount > 0 ? round(($passedCount / $completedCount) * 100, 1) : 0.0,
            'failed_count' => $failedCount,
            'failed_pct'   => $completedCount > 0 ? round(100 - round(($passedCount / $completedCount) * 100, 1), 1) : 0.0,
            'total'        => $completedCount,
        ];

        $topicMasteryDistribution = self::buildTopicMasteryPie($topicBuckets);

        $performanceTierBreakdown = self::buildPerformanceTierBreakdown($completedEntries);

        // Question Difficulty & Cohort Success Rate
        $questionAnalysis = self::buildQuestionAnalysis($questionAggregates, $completedCount);

        return [
            'cohort' => [
                'id'                   => $cohortMeta['id'],
                'name'                 => $cohortMeta['name'],
                'type'                 => $cohortMeta['type'],
                'student_count'        => $totalStudents,
                'completed_count'      => $completedCount,
                'not_completed_count'  => count($otherEntries),
                'display_label'        => $cohortMeta['display_label'],
            ],
            'paper' => [
                'id'               => $paper->id,
                'title'            => $paper->title,
                'total_questions'  => $totalQuestionsInScope > 0 ? $totalQuestionsInScope : (int) ($attemptsByUser->first()?->total_questions ?? 0),
                'total_marks'      => StudentReportService::formatNumber($effectiveMaxScore),
                'total_marks_num'  => $effectiveMaxScore,
                'allocated_label'  => $paper->total_time > 0 ? "Allocated: {$paper->total_time} mins" : 'Allocated: Untimed',
                'completed_at_fmt' => $latestCompletedAt ? $latestCompletedAt->format('M d, Y') : 'No Completed Submissions',
                'subject_label'    => $activeSubject?->title ?? 'All Subjects',
                'subject_id'       => $activeSubject?->id ? (string) $activeSubject->id : 'all',
            ],
            'kpis' => [
                'has_completed'        => $completedCount > 0,
                'avg_score'            => StudentReportService::formatNumber($avgScore),
                'max_score'            => StudentReportService::formatNumber($effectiveMaxScore),
                'avg_percentage'       => number_format($avgPct, 1),
                'avg_percentage_num'   => $avgPct,
                'delta_text'           => $delta['text'],
                'delta_positive'       => $delta['positive'],
                'delta_context'        => $delta['context'],
                'pass_rate'            => self::formatCleanPct($passRatePct),
                'pass_rate_num'        => $passRatePct,
                'passed_count'         => $passedCount,
                'failed_count'         => $failedCount,
                'completed_count'      => $completedCount,
                'total_students'       => $totalStudents,
                'pass_mark'            => StudentReportService::formatNumber($passMark),
                'pass_subtext'         => "{$passedCount} of {$completedCount} Students Passed",
                'highest_score'        => StudentReportService::formatNumber($highestEarned),
                'lowest_score'         => StudentReportService::formatNumber($lowestEarned),
                'highest_student_name' => $highestStudentName,
                'lowest_student_name'  => $lowestStudentName,
                'completion_rate'      => self::formatCleanPct($completionRatePct),
                'completion_rate_num'  => $completionRatePct,
                'completion_subtext'   => "{$completedCount}/{$totalStudents} submissions · Avg. Time: {$avgTimeShort}",
                'avg_time_short'       => $avgTimeShort,
                'avg_time_seconds'     => $avgSeconds,
            ],
            'score_range_distribution'   => $scoreRangeDistribution,
            'pass_fail_breakdown'        => $passFailBreakdown,
            'topic_mastery_distribution' => $topicMasteryDistribution,
            'performance_tier_breakdown' => $performanceTierBreakdown,
            'question_analysis'          => $questionAnalysis,
            'leaderboard'                => $leaderboard,
            'generated_at'               => now()->format('M d, Y • g:i:s A'),
        ];
    }

    /**
     * Build cohort selector options from active classes, active year groups with students, and All Students.
     *
     * @return array{
     *     options: array<int, array<string, mixed>>,
     *     classes: Collection<int, Classes>,
     *     year_groups: Collection<int, YearGroup>
     * }
     */
    private static function buildCohortOptions(): array
    {
        $classes = Classes::where('is_active', true)
            ->withCount(['students' => fn ($q) => $q->where('role', 'student')])
            ->orderBy('name')
            ->get(['id', 'name', 'group_year', 'academic_year']);

        $yearGroups = YearGroup::where('is_active', true)
            ->orderBy('title')
            ->get(['id', 'title', 'value']);

        $totalStudents = User::where('role', 'student')->count();
        $options = [];

        foreach ($classes as $c) {
            $count = (int) $c->students_count;
            $options[] = [
                'id'            => (string) $c->id,
                'name'          => $c->name,
                'type'          => 'class',
                'group'         => 'Classes',
                'student_count' => $count,
                'display_label' => "{$c->name} ({$count} " . Str::plural('Student', $count) . ')',
            ];
        }

        // Include Year Groups that have enrolled students (supports schools grouping by year level)
        foreach ($yearGroups as $yg) {
            $vals = array_values(array_unique(array_filter([$yg->value, $yg->title])));
            if (empty($vals)) {
                continue;
            }
            $ygCount = User::where('role', 'student')
                ->where(function ($q) use ($vals) {
                    $q->whereHas('studentDetail', fn ($sd) => $sd->whereIn('group_year', $vals))
                      ->orWhereHas('classes', fn ($cq) => $cq->whereIn('classes.group_year', $vals));
                })
                ->count();

            if ($ygCount > 0) {
                $options[] = [
                    'id'            => 'yg:' . $yg->id,
                    'name'          => $yg->title,
                    'type'          => 'year_group',
                    'group'         => 'Year Groups',
                    'student_count' => $ygCount,
                    'display_label' => "{$yg->title} ({$ygCount} " . Str::plural('Student', $ygCount) . ')',
                ];
            }
        }

        $options[] = [
            'id'            => 'all',
            'name'          => 'All Students',
            'type'          => 'all',
            'group'         => 'All',
            'student_count' => $totalStudents,
            'display_label' => "All Students ({$totalStudents} " . Str::plural('Student', $totalStudents) . ')',
        ];

        return [
            'options'     => $options,
            'classes'     => $classes,
            'year_groups' => $yearGroups,
        ];
    }

    /**
     * Resolve the active cohort key safely from user request or database activity.
     *
     * @param  Collection<int, Classes>  $classes
     * @param  Collection<int, YearGroup>  $yearGroups
     */
    private static function resolveSelectedCohortKey(
        ?string $requestedKey,
        Collection $classes,
        Collection $yearGroups
    ): string {
        $normalized = $requestedKey !== null ? trim($requestedKey) : '';
        if (str_starts_with($normalized, 'class:')) {
            $normalized = substr($normalized, 6);
        }

        if ($normalized === 'all') {
            return 'all';
        }

        if ($normalized !== '' && ctype_digit($normalized)) {
            $match = $classes->firstWhere('id', (int) $normalized);
            if ($match) {
                return (string) $match->id;
            }
        }

        if (str_starts_with($normalized, 'yg:')) {
            $ygId = substr($normalized, 3);
            if (ctype_digit($ygId) && $yearGroups->firstWhere('id', (int) $ygId)) {
                return 'yg:' . $ygId;
            }
        }

        if ($classes->isNotEmpty()) {
            $latestClassId = DB::table('paper_attempts')
                ->join('class_student', 'paper_attempts.user_id', '=', 'class_student.user_id')
                ->whereIn('class_student.class_id', $classes->pluck('id'))
                ->orderByRaw("CASE WHEN paper_attempts.status = 'completed' THEN 0 ELSE 1 END")
                ->orderByDesc('paper_attempts.completed_at')
                ->orderByDesc('paper_attempts.id')
                ->value('class_student.class_id');

            if ($latestClassId) {
                return (string) $latestClassId;
            }

            return (string) $classes->first()->id;
        }

        return 'all';
    }

    /**
     * Fetch the User collection and display metadata for a resolved cohort key.
     *
     * @param  Collection<int, Classes>  $classes
     * @param  Collection<int, YearGroup>  $yearGroups
     * @return array{
     *     students: Collection<int, User>,
     *     meta: array{id: string, name: string, type: string, display_label: string}
     * }
     */
    private static function resolveCohortStudentsAndMeta(
        string $cohortKey,
        Collection $classes,
        Collection $yearGroups
    ): array {
        if (ctype_digit($cohortKey)) {
            $class = $classes->firstWhere('id', (int) $cohortKey);
            if ($class) {
                $students = $class->students()
                    ->where('role', 'student')
                    ->orderBy('name')
                    ->get(['users.id', 'users.name', 'users.email']);
                $count = $students->count();

                return [
                    'students' => $students,
                    'meta'     => [
                        'id'            => (string) $class->id,
                        'name'          => $class->name,
                        'type'          => 'class',
                        'display_label' => "{$class->name} ({$count} " . Str::plural('Student', $count) . ')',
                    ],
                ];
            }
        }

        if (str_starts_with($cohortKey, 'yg:')) {
            $yg = $yearGroups->firstWhere('id', (int) substr($cohortKey, 3));
            if ($yg) {
                $vals = array_values(array_unique(array_filter([$yg->value, $yg->title])));
                $students = User::where('role', 'student')
                    ->where(function ($q) use ($vals) {
                        $q->whereHas('studentDetail', fn ($sd) => $sd->whereIn('group_year', $vals))
                          ->orWhereHas('classes', fn ($cq) => $cq->whereIn('classes.group_year', $vals));
                    })
                    ->orderBy('name')
                    ->get(['id', 'name', 'email']);
                $count = $students->count();

                return [
                    'students' => $students,
                    'meta'     => [
                        'id'            => 'yg:' . $yg->id,
                        'name'          => $yg->title,
                        'type'          => 'year_group',
                        'display_label' => "{$yg->title} ({$count} " . Str::plural('Student', $count) . ')',
                    ],
                ];
            }
        }

        $students = User::where('role', 'student')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
        $count = $students->count();

        return [
            'students' => $students,
            'meta'     => [
                'id'            => 'all',
                'name'          => 'All Students',
                'type'          => 'all',
                'display_label' => "All Students ({$count} " . Str::plural('Student', $count) . ')',
            ],
        ];
    }

    /**
     * Build subject filter options present in the selected paper's questions.
     *
     * @return array{
     *     options: array<int, array{id: string, title: string, display_label: string}>,
     *     selected_key: string,
     *     selected_subject: ?Subject
     * }
     */
    private static function resolveSubjectOptions(?Paper $paper, ?string $requestedSubjectId): array
    {
        $options = [
            [
                'id'            => 'all',
                'title'         => 'All Subjects',
                'display_label' => 'All Subjects',
            ],
        ];

        if (! $paper) {
            return [
                'options'          => $options,
                'selected_key'     => 'all',
                'selected_subject' => null,
            ];
        }

        $paper->loadMissing(['subject', 'questions.subject']);
        $subjects = collect();

        foreach ($paper->questions as $q) {
            $subj = $q->subject ?? $paper->subject;
            if ($subj && ! $subjects->has($subj->id)) {
                $subjects->put($subj->id, $subj);
            }
        }

        if ($subjects->isEmpty() && $paper->subject) {
            $subjects->put($paper->subject->id, $paper->subject);
        }

        $sortedSubjects = $subjects->sortBy('title')->values();
        foreach ($sortedSubjects as $subj) {
            $options[] = [
                'id'            => (string) $subj->id,
                'title'         => $subj->title,
                'display_label' => $subj->title,
            ];
        }

        $selectedSubject = null;
        $selectedKey = 'all';
        if ($requestedSubjectId !== null && $requestedSubjectId !== '' && $requestedSubjectId !== 'all' && ctype_digit($requestedSubjectId)) {
            $match = $sortedSubjects->firstWhere('id', (int) $requestedSubjectId);
            if ($match) {
                $selectedSubject = $match;
                $selectedKey = (string) $match->id;
            }
        }

        return [
            'options'          => $options,
            'selected_key'     => $selectedKey,
            'selected_subject' => $selectedSubject,
        ];
    }

    /**
     * Evaluate a single attempt against the questions in scope (all questions or subject-filtered).
     *
     * @param  Collection<int, \App\Models\Question>  $questionsInScope
     * @return array{
     *     earned: float,
     *     max_score: float,
     *     score_percentage: float,
     *     accuracy_percentage: int,
     *     subject_strengths: string,
     *     topic_buckets: array<string, array{label: string, earned: float, max: float, question_count: int}>,
     *     question_outcomes: array<int, array{earned: float, max: float, bucket: string, time_spent: int, answered: bool}>
     * }
     */
    private static function evaluateAttemptInScope(
        Paper $paper,
        PaperAttempt $attempt,
        Collection $questionsInScope,
        float $scopeMaxScore,
        bool $isSubjectFiltered,
        int $distinctSubjectsCount
    ): array {
        $answersByQuestion = $attempt->answers->keyBy('question_id');

        if (! $isSubjectFiltered && ($questionsInScope->isEmpty() || ($attempt->answers->isEmpty() && ((float) $attempt->score > 0 || (int) $attempt->correct_answers > 0)))) {
            $earned = max(0.0, (float) $attempt->score);
            $maxScore = $scopeMaxScore > 0 ? $scopeMaxScore : max(0.0, (float) $attempt->max_score);
            $pct = $maxScore > 0 ? round(($earned / $maxScore) * 100, 1) : 0.0;
            $qTotal = (int) $attempt->total_questions;
            $acc = $qTotal > 0 ? (int) round(((int) $attempt->correct_answers / $qTotal) * 100) : (int) round($pct);

            $subjTitle = $paper->subject?->title ?? '';
            $topicTitle = $paper->topic?->name ?? '';
            $tLabel = $topicTitle !== '' ? $topicTitle : ($subjTitle !== '' ? $subjTitle : 'General');

            return [
                'earned'              => $earned,
                'max_score'           => $maxScore,
                'score_percentage'    => $pct,
                'accuracy_percentage' => $acc,
                'subject_strengths'   => $subjTitle !== '' ? ($pct >= 50.0 ? self::formatShortSubjectName($subjTitle) : 'Needs Support') : '—',
                'topic_buckets'       => $maxScore > 0 ? ['fallback' => ['label' => $tLabel, 'earned' => $earned, 'max' => $maxScore, 'question_count' => max(1, $qTotal)]] : [],
                'question_outcomes'   => [],
            ];
        }

        $totalScore = 0.0;
        $ratioSum = 0.0;
        $topicBuckets = [];
        $subjectBuckets = [];
        $questionOutcomes = [];
        $questionCount = $questionsInScope->count();

        foreach ($questionsInScope as $question) {
            $qMax = max(1.0, (float) ($question->pivot->marks ?? $question->marks ?? $paper->default_marks ?? 1));
            $ans = $answersByQuestion->get($question->id);
            $earned = $ans ? max(0.0, (float) ($ans->marks_obtained ?? 0)) : 0.0;

            $totalScore += $earned;
            $ratioSum += min(1.0, max(0.0, $earned / $qMax));

            $answered = $ans !== null && self::hasAnyResponse($question, $ans);
            if (! $answered && (! $ans || ($earned <= 0 && ! $ans->is_correct))) {
                $bucket = 'skipped';
            } elseif ($ans && ($ans->is_correct || $earned >= $qMax)) {
                $bucket = 'correct';
            } elseif ($ans && $earned > 0 && $earned < $qMax) {
                $bucket = 'partial';
            } else {
                $bucket = 'incorrect';
            }

            $questionOutcomes[$question->id] = [
                'earned'     => $earned,
                'max'        => $qMax,
                'bucket'     => $bucket,
                'time_spent' => $ans ? max(0, (int) $ans->time_spent) : 0,
                'answered'   => $answered,
            ];

            $subjTitle = trim((string) ($question->subject?->title ?? $paper->subject?->title ?? ''));
            $topicTitle = trim((string) ($question->topic?->name ?? $question->subtopic?->name ?? $paper->topic?->name ?? ''));
            $shortSubj = $subjTitle !== '' ? self::formatShortSubjectName($subjTitle) : '';

            if ($distinctSubjectsCount > 1 && $shortSubj !== '' && $topicTitle !== '') {
                $topicLabel = "{$shortSubj} - {$topicTitle}";
            } elseif ($topicTitle !== '') {
                $topicLabel = $topicTitle;
            } elseif ($subjTitle !== '') {
                $topicLabel = $subjTitle;
            } else {
                $topicLabel = 'General Assessment';
            }

            $topicKey = strtolower($topicLabel);
            if (! isset($topicBuckets[$topicKey])) {
                $topicBuckets[$topicKey] = [
                    'label'          => $topicLabel,
                    'earned'         => 0.0,
                    'max'            => 0.0,
                    'question_count' => 0,
                ];
            }
            $topicBuckets[$topicKey]['earned'] += $earned;
            $topicBuckets[$topicKey]['max'] += $qMax;
            $topicBuckets[$topicKey]['question_count']++;

            if ($subjTitle !== '') {
                $sKey = strtolower($subjTitle);
                if (! isset($subjectBuckets[$sKey])) {
                    $subjectBuckets[$sKey] = [
                        'title'  => self::formatShortSubjectName($subjTitle),
                        'earned' => 0.0,
                        'max'    => 0.0,
                    ];
                }
                $subjectBuckets[$sKey]['earned'] += $earned;
                $subjectBuckets[$sKey]['max'] += $qMax;
            }
        }

        $scorePct = $scopeMaxScore > 0 ? round(($totalScore / $scopeMaxScore) * 100, 1) : 0.0;
        $accPct = $questionCount > 0 ? (int) round(($ratioSum / $questionCount) * 100) : (int) round($scorePct);
        $strengthsLabel = self::resolveSubjectStrengths($subjectBuckets);

        return [
            'earned'              => $totalScore,
            'max_score'           => $scopeMaxScore,
            'score_percentage'    => $scorePct,
            'accuracy_percentage' => $accPct,
            'subject_strengths'   => $strengthsLabel,
            'topic_buckets'       => $topicBuckets,
            'question_outcomes'   => $questionOutcomes,
        ];
    }

    /**
     * Resolve student's top subject strengths cleanly from per-subject scores.
     *
     * @param  array<string, array{title: string, earned: float, max: float}>  $subjectBuckets
     */
    private static function resolveSubjectStrengths(array $subjectBuckets): string
    {
        if (empty($subjectBuckets)) {
            return '—';
        }

        $scored = [];
        foreach ($subjectBuckets as $bucket) {
            if ($bucket['max'] <= 0) {
                continue;
            }
            $scored[] = [
                'title' => $bucket['title'],
                'pct'   => ($bucket['earned'] / $bucket['max']) * 100,
            ];
        }

        if (empty($scored)) {
            return '—';
        }

        usort($scored, fn ($a, $b) => $b['pct'] <=> $a['pct']);

        $strong = array_values(array_filter($scored, fn ($item) => $item['pct'] >= 70.0));
        if (! empty($strong)) {
            return implode(', ', array_map(fn ($s) => $s['title'], array_slice($strong, 0, 2)));
        }

        if ($scored[0]['pct'] >= 50.0) {
            return $scored[0]['title'];
        }

        return 'Needs Support';
    }

    /**
     * Compute real delta vs previous cohort on the same assessment, or fallback to previous assessment in this cohort.
     *
     * @param  array{id: string, name: string, type: string, display_label: string}  $cohortMeta
     * @param  Collection<int, int>  $studentIds
     * @param  Collection<int, \App\Models\Question>  $questionsInScope
     * @param  Collection<int, Classes>  $allActiveClasses
     * @return array{text: ?string, positive: ?bool, context: string}
     */
    private static function computeCohortDelta(
        array $cohortMeta,
        Paper $paper,
        Collection $studentIds,
        Collection $questionsInScope,
        float $effectiveMaxScore,
        ?int $activeSubjectId,
        float $currentAvgPct,
        int $currentCompletedCount,
        mixed $currentLatestAt,
        Collection $allActiveClasses
    ): array {
        if ($currentCompletedCount === 0 || $studentIds->isEmpty()) {
            return ['text' => null, 'positive' => null, 'context' => 'No completed submissions yet'];
        }

        // 1. Compare against another active class cohort that also completed this exact paper
        if ($cohortMeta['type'] === 'class') {
            $otherClasses = $allActiveClasses->where('id', '!=', (int) $cohortMeta['id']);
            foreach ($otherClasses as $otherClass) {
                $otherIds = $otherClass->students()->where('role', 'student')->pluck('users.id');
                if ($otherIds->isEmpty()) {
                    continue;
                }

                $otherAttempts = PaperAttempt::where('paper_id', $paper->id)
                    ->whereIn('user_id', $otherIds)
                    ->where('status', 'completed')
                    ->with('answers')
                    ->orderByDesc('completed_at')
                    ->orderByDesc('id')
                    ->get()
                    ->groupBy('user_id')
                    ->map->first();

                if ($otherAttempts->isEmpty()) {
                    continue;
                }

                $pcts = [];
                foreach ($otherAttempts as $oa) {
                    $eval = self::evaluateAttemptInScope($paper, $oa, $questionsInScope, $effectiveMaxScore, $activeSubjectId !== null, 1);
                    $pcts[] = $eval['score_percentage'];
                }

                $otherAvgPct = round(collect($pcts)->avg(), 1);
                $diff = round($currentAvgPct - $otherAvgPct, 1);

                return [
                    'text'     => self::formatSignedDelta($diff, '%'),
                    'positive' => $diff > 0 ? true : ($diff < 0 ? false : null),
                    'context'  => "vs {$otherClass->name}",
                ];
            }
        }

        // 2. Fallback: compare against this cohort's most recent prior completed assessment
        $priorAttemptQuery = PaperAttempt::where('paper_id', '!=', $paper->id)
            ->whereIn('user_id', $studentIds)
            ->where('status', 'completed');

        if ($currentLatestAt) {
            $priorAttemptQuery->where(function ($q) use ($currentLatestAt) {
                $q->where('completed_at', '<=', $currentLatestAt)
                  ->orWhereNull('completed_at');
            });
        }

        $priorPaperId = $priorAttemptQuery
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->value('paper_id');

        if (! $priorPaperId) {
            return [
                'text'     => null,
                'positive' => null,
                'context'  => "Across {$currentCompletedCount} " . Str::plural('submission', $currentCompletedCount),
            ];
        }

        $priorPaper = Paper::with(['questions.subject', 'questions.topic'])->find($priorPaperId);
        if (! $priorPaper) {
            return [
                'text'     => null,
                'positive' => null,
                'context'  => "Across {$currentCompletedCount} " . Str::plural('submission', $currentCompletedCount),
            ];
        }

        $priorQuestions = $activeSubjectId !== null
            ? $priorPaper->questions->filter(fn ($q) => (int) ($q->subject_id ?? $priorPaper->subject_id ?? 0) === $activeSubjectId)->values()
            : $priorPaper->questions->values();

        if ($activeSubjectId !== null && $priorQuestions->isEmpty()) {
            $priorQuestions = $priorPaper->questions->values();
        }

        $priorMax = 0.0;
        foreach ($priorQuestions as $pq) {
            $priorMax += max(1.0, (float) ($pq->pivot->marks ?? $pq->marks ?? $priorPaper->default_marks ?? 1));
        }

        $priorAttempts = PaperAttempt::where('paper_id', $priorPaper->id)
            ->whereIn('user_id', $studentIds)
            ->where('status', 'completed')
            ->with('answers')
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy('user_id')
            ->map->first();

        if ($priorAttempts->isEmpty()) {
            return [
                'text'     => null,
                'positive' => null,
                'context'  => "Across {$currentCompletedCount} " . Str::plural('submission', $currentCompletedCount),
            ];
        }

        $pcts = [];
        foreach ($priorAttempts as $pa) {
            $eval = self::evaluateAttemptInScope($priorPaper, $pa, $priorQuestions, $priorMax, false, 1);
            $pcts[] = $eval['score_percentage'];
        }

        $priorAvgPct = round(collect($pcts)->avg(), 1);
        $diff = round($currentAvgPct - $priorAvgPct, 1);

        return [
            'text'     => self::formatSignedDelta($diff, '%'),
            'positive' => $diff > 0 ? true : ($diff < 0 ? false : null),
            'context'  => 'vs previous assessment',
        ];
    }

    /**
     * Build 5 score-range pie chart slices scaled to maxScore.
     *
     * @param  array<int, float>  $scores
     * @return array<int, array{label: string, count: int, percentage: float, color: string}>
     */
    private static function buildScoreRangePie(array $scores, float $maxScore, int $completedCount): array
    {
        $colors = ['#3b82f6', '#10b981', '#f59e0b', '#f97316', '#ef4444'];

        if ($maxScore <= 0) {
            $ranges = ['81-100%', '61-80%', '41-60%', '21-40%', '0-20%'];
            return collect($ranges)->map(fn ($lbl, $i) => [
                'label'      => $lbl,
                'count'      => 0,
                'percentage' => 0.0,
                'color'      => $colors[$i],
            ])->all();
        }

        $isWholeMax = abs($maxScore - round($maxScore)) < 0.001 && $maxScore >= 5;

        if ($isWholeMax) {
            $maxInt = (int) round($maxScore);
            $b1 = max(1, (int) floor($maxInt * 0.35));
            $b2 = max($b1 + 1, (int) round($maxInt * 0.50));
            $b3 = max($b2 + 1, (int) round($maxInt * 0.67));
            $b4 = max($b3 + 1, (int) round($maxInt * 0.83));
            $b5 = max($b4 + 1, $maxInt);

            if ($b5 > $maxInt) {
                $b5 = $maxInt;
                $b4 = min($b4, max(1, $b5 - 1));
                $b3 = min($b3, max(1, $b4 - 1));
                $b2 = min($b2, max(1, $b3 - 1));
                $b1 = min($b1, max(0, $b2 - 1));
            }

            // Build top-to-bottom bands (e.g., 21-25, 26-30, 16-20, 11-15, 0-10)
            $buckets = [
                ['min' => $b3 + 1, 'max' => $b4, 'label' => ($b3 + 1) === $b4 ? "{$b4} marks" : ($b3 + 1) . "-{$b4} marks", 'count' => 0, 'color' => $colors[0]],
                ['min' => $b4 + 1, 'max' => $b5, 'label' => ($b4 + 1) >= $b5 ? "{$b5} marks" : ($b4 + 1) . "-{$b5} marks", 'count' => 0, 'color' => $colors[1]],
                ['min' => $b2 + 1, 'max' => $b3, 'label' => ($b2 + 1) === $b3 ? "{$b3} marks" : ($b2 + 1) . "-{$b3} marks", 'count' => 0, 'color' => $colors[2]],
                ['min' => $b1 + 1, 'max' => $b2, 'label' => ($b1 + 1) === $b2 ? "{$b2} marks" : ($b1 + 1) . "-{$b2} marks", 'count' => 0, 'color' => $colors[3]],
                ['min' => 0,       'max' => $b1, 'label' => $b1 === 0 ? '0 marks' : "0-{$b1} marks",                         'count' => 0, 'color' => $colors[4]],
            ];

            foreach ($scores as $s) {
                $rounded = (int) max(0, min($maxInt, round((float) $s)));
                foreach ($buckets as &$bucket) {
                    if ($rounded >= $bucket['min'] && $rounded <= $bucket['max']) {
                        $bucket['count']++;
                        break;
                    }
                }
                unset($bucket);
            }
        } else {
            $buckets = [
                ['min' => 68, 'max' => 83,  'label' => '68-83%',  'count' => 0, 'color' => $colors[0]],
                ['min' => 84, 'max' => 100, 'label' => '84-100%', 'count' => 0, 'color' => $colors[1]],
                ['min' => 51, 'max' => 67,  'label' => '51-67%',  'count' => 0, 'color' => $colors[2]],
                ['min' => 36, 'max' => 50,  'label' => '36-50%',  'count' => 0, 'color' => $colors[3]],
                ['min' => 0,  'max' => 35,  'label' => '0-35%',   'count' => 0, 'color' => $colors[4]],
            ];

            foreach ($scores as $s) {
                $pct = (int) max(0, min(100, round(((float) $s / $maxScore) * 100)));
                foreach ($buckets as &$bucket) {
                    if ($pct >= $bucket['min'] && $pct <= $bucket['max']) {
                        $bucket['count']++;
                        break;
                    }
                }
                unset($bucket);
            }
        }

        return array_map(fn (array $b) => [
            'label'      => $b['label'],
            'count'      => $b['count'],
            'percentage' => $completedCount > 0 ? round(($b['count'] / $completedCount) * 100, 1) : 0.0,
            'color'      => $b['color'],
        ], $buckets);
    }

    /**
     * Build Topic Mastery Distribution pie chart slices from real topic earned/max marks.
     *
     * @param  array<string, array{label: string, earned: float, max: float, question_count: int}>  $topicBuckets
     * @return array<int, array{label: string, share_pct: float, mastery_pct: float, earned_marks: float, max_marks: float, color: string}>
     */
    private static function buildTopicMasteryPie(array $topicBuckets): array
    {
        if (empty($topicBuckets)) {
            return [];
        }

        $palette = ['#10b981', '#3b82f6', '#8b5cf6', '#f97316', '#eab308'];

        $items = array_values($topicBuckets);
        usort($items, fn ($a, $b) => $b['earned'] <=> $a['earned']);

        if (count($items) > 5) {
            $top = array_slice($items, 0, 4);
            $rest = array_slice($items, 4);
            $otherEarned = array_sum(array_column($rest, 'earned'));
            $otherMax = array_sum(array_column($rest, 'max'));
            $otherQCount = array_sum(array_column($rest, 'question_count'));
            $top[] = [
                'label'          => 'Other Topics',
                'earned'         => $otherEarned,
                'max'            => $otherMax,
                'question_count' => $otherQCount,
            ];
            $items = $top;
        }

        $totalEarned = array_sum(array_column($items, 'earned'));
        $totalQuestions = max(1, array_sum(array_column($items, 'question_count')));

        $result = [];
        foreach ($items as $idx => $item) {
            $share = $totalEarned > 0
                ? round(($item['earned'] / $totalEarned) * 100, 1)
                : round(($item['question_count'] / $totalQuestions) * 100, 1);

            $mastery = $item['max'] > 0
                ? round(($item['earned'] / $item['max']) * 100, 1)
                : 0.0;

            $result[] = [
                'label'        => $item['label'],
                'share_pct'    => $share,
                'mastery_pct'  => $mastery,
                'earned_marks' => round($item['earned'], 2),
                'max_marks'    => round($item['max'], 2),
                'color'        => $palette[$idx % count($palette)],
            ];
        }

        return $result;
    }

    /**
     * Build Performance Tier Breakdown donut data.
     *
     * @param  array<int, array<string, mixed>>  $completedEntries
     * @return array{
     *     total_students: int,
     *     tiers: array<int, array{key: string, label: string, range_label: string, count: int, percentage: float, color: string}>
     * }
     */
    private static function buildPerformanceTierBreakdown(array $completedEntries): array
    {
        $total = count($completedEntries);
        $high = 0;
        $proficient = 0;
        $developing = 0;
        $needsReview = 0;

        foreach ($completedEntries as $entry) {
            $pct = (float) $entry['percentage'];
            if ($pct >= self::HIGH_ACHIEVER_THRESHOLD) {
                $high++;
            } elseif ($pct >= self::PROFICIENT_THRESHOLD) {
                $proficient++;
            } elseif ($pct >= self::PASS_THRESHOLD) {
                $developing++;
            } else {
                $needsReview++;
            }
        }

        $tiers = [
            [
                'key'         => 'high_achievers',
                'label'       => 'High Achievers',
                'range_label' => '85%+',
                'count'       => $high,
                'percentage'  => $total > 0 ? round(($high / $total) * 100, 1) : 0.0,
                'color'       => '#10b981',
            ],
            [
                'key'         => 'proficient',
                'label'       => 'Proficient',
                'range_label' => '70% - 84.9%',
                'count'       => $proficient,
                'percentage'  => $total > 0 ? round(($proficient / $total) * 100, 1) : 0.0,
                'color'       => '#3b82f6',
            ],
            [
                'key'         => 'developing',
                'label'       => 'Developing',
                'range_label' => '50% - 69.9%',
                'count'       => $developing,
                'percentage'  => $total > 0 ? round(($developing / $total) * 100, 1) : 0.0,
                'color'       => '#f59e0b',
            ],
            [
                'key'         => 'needs_review',
                'label'       => 'Needs Review',
                'range_label' => '< 50%',
                'count'       => $needsReview,
                'percentage'  => $total > 0 ? round(($needsReview / $total) * 100, 1) : 0.0,
                'color'       => '#ef4444',
            ],
        ];

        return [
            'total_students' => $total,
            'tiers'          => $tiers,
        ];
    }

    /**
     * Build question-by-question cohort difficulty & success rate tiles.
     *
     * @param  array<int, array<string, mixed>>  $questionAggregates
     * @return array<int, array<string, mixed>>
     */
    private static function buildQuestionAnalysis(array $questionAggregates, int $completedCount): array
    {
        $rows = [];
        foreach ($questionAggregates as $agg) {
            $successRate = $agg['possible_sum'] > 0
                ? (int) round(($agg['earned_sum'] / $agg['possible_sum']) * 100)
                : 0;

            $avgTimeSec = $agg['answer_count'] > 0
                ? (int) round($agg['time_sum'] / $agg['answer_count'])
                : 0;

            if ($completedCount === 0 || $agg['evaluated_count'] === 0) {
                $tier = 'neutral';
                $subLabel = $completedCount === 0 ? 'No submissions' : 'No item data';
            } elseif ($successRate >= 70) {
                $tier = 'good';
                $subLabel = 'Success Rate';
            } elseif ($successRate >= 50) {
                $tier = 'review';
                $subLabel = 'Needs Review';
            } else {
                $tier = 'critical';
                $topicShort = Str::limit((string) $agg['topic_name'], 18, '');
                $subLabel = $topicShort !== '' ? "{$topicShort}, review needed" : 'Review needed';
            }

            $rows[] = [
                'number'           => $agg['number'],
                'q_label'          => $agg['q_label'],
                'question_id'      => $agg['question_id'],
                'title'            => $agg['title'],
                'type_label'       => $agg['type_label'],
                'difficulty'       => $agg['difficulty'],
                'subject_name'     => $agg['subject_name'],
                'topic_name'       => $agg['topic_name'],
                'marks_max'        => StudentReportService::formatNumber($agg['marks_max']),
                'success_rate'     => $successRate,
                'status_tier'      => $tier,
                'sub_label'        => $subLabel,
                'correct_count'    => $agg['correct_count'],
                'partial_count'    => $agg['partial_count'],
                'incorrect_count'  => $agg['incorrect_count'],
                'skipped_count'    => $agg['skipped_count'],
                'total_evaluated'  => $agg['evaluated_count'],
                'avg_time_short'   => StudentReportService::formatDuration($avgTimeSec)['short'],
            ];
        }

        return $rows;
    }

    private static function hasAnyResponse(\App\Models\Question $question, \App\Models\StudentAnswer $ans): bool
    {
        if (in_array($question->type, ['single_choice_radio', 'single_choice_dropdown', 'picture_choice'], true)) {
            return ! empty($ans->selected_option_id);
        }
        if ($question->type === 'multiple_choice') {
            return is_array($ans->selected_options) && count($ans->selected_options) > 0;
        }
        return trim((string) ($ans->answer_text ?? '')) !== '';
    }

    private static function formatShortSubjectName(string $title): string
    {
        $lower = strtolower(trim($title));
        if (str_contains($lower, 'math')) {
            return 'Maths';
        }
        if (str_contains($lower, 'non') || str_contains($lower, 'nvr')) {
            return 'Non-Verbal';
        }
        if (str_contains($lower, 'verbal')) {
            return 'Verbal';
        }
        if (str_contains($lower, 'eng')) {
            return 'English';
        }
        return Str::limit(trim($title), 18, '');
    }

    private static function formatCleanPct(float $pct): string
    {
        if (abs($pct - round($pct)) < 0.05) {
            return (string) (int) round($pct);
        }
        return number_format($pct, 1);
    }

    private static function formatSignedDelta(float $diff, string $suffix = ''): string
    {
        if ($diff > 0) {
            return '+' . number_format($diff, 1) . $suffix;
        }
        if ($diff < 0) {
            return number_format($diff, 1) . $suffix;
        }
        return '0.0' . $suffix;
    }
}

<?php

namespace App\Services;

use App\Models\Classes;
use App\Models\Paper;
use App\Models\PaperAttempt;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GroupReportService
{
    /**
     * Resolve group/class selector options, paper selector options, and the computed group report payload.
     *
     * @return array<string, mixed>
     */
    public static function resolveGroupState(?string $requestedClassKey, ?int $requestedPaperId): array
    {
        $classes = Classes::where('is_active', true)
            ->withCount(['students' => fn ($q) => $q->where('role', 'student')])
            ->orderBy('name')
            ->get(['id', 'name']);

        $totalStudents = User::where('role', 'student')->count();

        $groups = $classes->map(function (Classes $c) {
            $count = (int) $c->students_count;
            return [
                'id'            => (string) $c->id,
                'name'          => $c->name,
                'student_count' => $count,
                'display_label' => "{$c->name} ({$count} " . Str::plural('Student', $count) . ')',
            ];
        })->values()->all();

        $groups[] = [
            'id'            => 'all',
            'name'          => 'All Classes',
            'student_count' => $totalStudents,
            'display_label' => "All Classes ({$totalStudents} " . Str::plural('Student', $totalStudents) . ')',
        ];

        // Determine active group selection
        $selectedGroupKey = null;
        if ($requestedClassKey === 'all') {
            $selectedGroupKey = 'all';
        } elseif ($requestedClassKey !== null && $requestedClassKey !== '' && ctype_digit($requestedClassKey)) {
            $match = $classes->firstWhere('id', (int) $requestedClassKey);
            if ($match) {
                $selectedGroupKey = (string) $match->id;
            }
        }

        if ($selectedGroupKey === null) {
            // Default to the active class whose students have the most recent completed attempt
            $latestClassId = DB::table('paper_attempts')
                ->join('class_student', 'paper_attempts.user_id', '=', 'class_student.user_id')
                ->whereIn('class_student.class_id', $classes->pluck('id'))
                ->orderByRaw("CASE WHEN paper_attempts.status = 'completed' THEN 0 ELSE 1 END")
                ->orderByDesc('paper_attempts.completed_at')
                ->orderByDesc('paper_attempts.id')
                ->value('class_student.class_id');

            if ($latestClassId) {
                $selectedGroupKey = (string) $latestClassId;
            } elseif ($classes->isNotEmpty()) {
                $selectedGroupKey = (string) $classes->first()->id;
            } else {
                $selectedGroupKey = 'all';
            }
        }

        $selectedClass = $selectedGroupKey !== 'all'
            ? $classes->firstWhere('id', (int) $selectedGroupKey)
            : null;

        // Students in scope
        if ($selectedClass) {
            $students = $selectedClass->students()
                ->where('role', 'student')
                ->orderBy('name')
                ->get(['users.id', 'users.name', 'users.email']);
        } else {
            $students = User::where('role', 'student')
                ->orderBy('name')
                ->get(['id', 'name', 'email']);
        }

        $studentIds = $students->pluck('id');

        // Load papers and find latest attempt activity within the selected group
        $papers = Paper::withCount('questions')
            ->orderBy('title')
            ->get(['id', 'title', 'type', 'total_time', 'default_marks', 'subject_id', 'topic_id']);

        $attemptMetaByPaper = $studentIds->isNotEmpty()
            ? PaperAttempt::whereIn('user_id', $studentIds)
                ->selectRaw('paper_id, MAX(CASE WHEN status = \'completed\' THEN 1 ELSE 0 END) as has_completed, MAX(COALESCE(completed_at, updated_at, created_at)) as latest_dt')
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
                'id'            => $p->id,
                'title'         => $p->title,
                'question_count'=> $qCount,
                'has_attempts'  => $meta !== null,
                'display_label' => "{$p->title} ({$qCount} " . Str::plural('Question', $qCount) . ')',
            ];
        })->values()->all();

        $groupReport = $selectedPaper
            ? self::buildGroupReportPayload($selectedClass, $selectedPaper, $students)
            : null;

        return [
            'filters' => [
                'class_id' => $selectedGroupKey,
                'paper_id' => $selectedPaper?->id,
            ],
            'groups' => $groups,
            'papers' => $paperOptions,
            'report' => $groupReport,
        ];
    }

    /**
     * Build the full Group Report payload for a given class/cohort and paper.
     *
     * @param  Collection<int, User>  $students
     * @return array<string, mixed>
     */
    public static function buildGroupReportPayload(?Classes $class, Paper $paper, Collection $students): array
    {
        $paper->loadMissing([
            'subject',
            'topic',
            'questions.subject',
            'questions.topic',
            'questions.subtopic',
        ]);

        $questions = $paper->questions;
        $totalQuestions = $questions->count();
        $paperMaxScore = 0.0;
        foreach ($questions as $q) {
            $qMax = (float) ($q->pivot->marks ?? $q->marks ?? $paper->default_marks ?? 1);
            $paperMaxScore += max(1.0, $qMax);
        }

        // For "All Classes", focus on students who have actually attempted this paper (if any),
        // so the leaderboard and cohort count reflect actual participants.
        if ($class === null) {
            $participantIds = PaperAttempt::where('paper_id', $paper->id)
                ->pluck('user_id')
                ->unique();
            if ($participantIds->isNotEmpty()) {
                $students = User::whereIn('id', $participantIds)
                    ->where('role', 'student')
                    ->orderBy('name')
                    ->get(['id', 'name', 'email']);
            }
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
        $subjectTopicBuckets = [];
        $latestCompletedAt = null;
        $fallbackMaxScore = $paperMaxScore;

        foreach ($students as $student) {
            /** @var PaperAttempt|null $attempt */
            $attempt = $attemptsByUser->get($student->id);
            $code = StudentReportService::formatStudentCode($student);

            if (! $attempt) {
                $otherEntries[] = [
                    'student_id'      => $student->id,
                    'student_name'    => $student->name,
                    'student_code'    => $code,
                    'attempt_id'      => null,
                    'score_earned'    => null,
                    'score_max'       => $paperMaxScore,
                    'score_display'   => '—',
                    'percentage'      => null,
                    'percentage_text' => '—',
                    'accuracy'        => null,
                    'accuracy_text'   => '—',
                    'time_seconds'    => 0,
                    'time_short'      => '—',
                    'status_key'      => 'not_started',
                    'status_label'    => 'Not Started',
                    'passed'          => null,
                ];
                continue;
            }

            $eval = self::evaluateAttemptSummary($paper, $attempt, $paperMaxScore);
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

                // Accumulate subject/topic average buckets across completed attempts
                foreach ($eval['subject_buckets'] as $stLabel => $bucket) {
                    if (! isset($subjectTopicBuckets[$stLabel])) {
                        $subjectTopicBuckets[$stLabel] = ['label' => $stLabel, 'earned' => 0.0, 'max' => 0.0];
                    }
                    $subjectTopicBuckets[$stLabel]['earned'] += $bucket['earned'];
                    $subjectTopicBuckets[$stLabel]['max'] += $bucket['max'];
                }

                $passed = $eval['score_percentage'] >= StudentReportService::PASS_PERCENTAGE;

                $completedEntries[] = [
                    'student_id'      => $student->id,
                    'student_name'    => $student->name,
                    'student_code'    => $code,
                    'attempt_id'      => $attempt->id,
                    'score_earned'    => $eval['earned'],
                    'score_max'       => $eval['max_score'],
                    'score_display'   => StudentReportService::formatNumber($eval['earned']) . ' / ' . StudentReportService::formatNumber($eval['max_score']),
                    'percentage'      => $eval['score_percentage'],
                    'percentage_text' => number_format($eval['score_percentage'], 1) . '%',
                    'accuracy'        => $eval['accuracy_percentage'],
                    'accuracy_text'   => $eval['accuracy_percentage'] . '%',
                    'time_seconds'    => (int) $attempt->time_spent,
                    'time_short'      => $duration['short'],
                    'status_key'      => $passed ? 'passed' : 'failed',
                    'status_label'    => $passed ? 'Passed' : 'Needs Review',
                    'passed'          => $passed,
                ];
            } else {
                $statusLabel = ucfirst(str_replace('_', ' ', (string) $attempt->status));
                $otherEntries[] = [
                    'student_id'      => $student->id,
                    'student_name'    => $student->name,
                    'student_code'    => $code,
                    'attempt_id'      => $attempt->id,
                    'score_earned'    => null,
                    'score_max'       => $eval['max_score'],
                    'score_display'   => '—',
                    'percentage'      => null,
                    'percentage_text' => '—',
                    'accuracy'        => null,
                    'accuracy_text'   => '—',
                    'time_seconds'    => (int) $attempt->time_spent,
                    'time_short'      => $duration['short'],
                    'status_key'      => 'in_progress',
                    'status_label'    => $statusLabel,
                    'passed'          => null,
                ];
            }
        }

        $effectiveMaxScore = $paperMaxScore > 0 ? $paperMaxScore : $fallbackMaxScore;

        // Sort completed rows for leaderboard (score desc, accuracy desc, time asc, name asc)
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

        // Assign competition ranks consistent with StudentReportService (based on percentage)
        $completedCount = count($completedEntries);
        foreach ($completedEntries as $idx => &$entry) {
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

        // Compute KPI summary from completed attempts
        $avgScore = 0.0;
        $avgPct = 0.0;
        $passedCount = 0;
        $passRatePct = 0;
        $highestEarned = 0.0;
        $lowestEarned = 0.0;
        $topStudentSubtext = '—';
        $avgTimeShort = '0m 00s';

        if ($completedCount > 0) {
            $avgScore = round(collect($completedEntries)->avg('score_earned'), 1);
            $avgPct = $effectiveMaxScore > 0 ? round(($avgScore / $effectiveMaxScore) * 100, 1) : 0.0;
            $passedCount = collect($completedEntries)->where('passed', true)->count();
            $passRatePct = (int) round(($passedCount / $completedCount) * 100);

            $highestRow = collect($completedEntries)->sortByDesc('score_earned')->first();
            $lowestRow = collect($completedEntries)->sortBy('score_earned')->first();
            $highestEarned = (float) ($highestRow['score_earned'] ?? 0);
            $lowestEarned = (float) ($lowestRow['score_earned'] ?? 0);

            $topStudentSubtext = sprintf(
                'Top Score: %s (%s/%s)',
                $highestRow['student_name'] ?? '—',
                StudentReportService::formatNumber($highestEarned),
                StudentReportService::formatNumber($effectiveMaxScore)
            );

            $avgSeconds = (int) round(collect($completedEntries)->avg('time_seconds'));
            $avgTimeShort = StudentReportService::formatDuration($avgSeconds)['short'];
        }

        $passMark = round($effectiveMaxScore * (StudentReportService::PASS_PERCENTAGE / 100), 2);
        $delta = self::computeDeltaVsLastTest($paper, $studentIds, $avgPct, $completedCount, $latestCompletedAt);

        $distribution = self::buildScoreDistribution(
            collect($completedEntries)->pluck('score_earned')->all(),
            $effectiveMaxScore
        );

        $subjectAvgBreakdown = collect($subjectTopicBuckets)->map(function (array $b) {
            $pct = $b['max'] > 0 ? (int) max(0, min(100, round(($b['earned'] / $b['max']) * 100))) : 0;
            $tier = $pct >= 75 ? 'green' : ($pct >= 60 ? 'orange' : 'red');

            return [
                'label'      => $b['label'],
                'percentage' => $pct,
                'color_tier' => $tier,
            ];
        })->values()->all();

        $groupName = $class ? $class->name : 'All Classes';
        $totalGroupStudents = $students->count();
        $notCompletedCount = count($otherEntries);

        $passSubtext = $completedCount > 0
            ? "{$passedCount} / {$completedCount} Passed (Pass mark: " . StudentReportService::formatNumber($passMark) . ')'
            : '0 Passed (Pass mark: ' . StudentReportService::formatNumber($passMark) . ')';

        return [
            'group' => [
                'id'                   => $class ? (string) $class->id : 'all',
                'name'                 => $groupName,
                'student_count'        => $totalGroupStudents,
                'completed_count'      => $completedCount,
                'not_completed_count'  => $notCompletedCount,
                'display_label'        => "{$groupName} ({$totalGroupStudents} " . Str::plural('Student', $totalGroupStudents) . ')',
            ],
            'paper' => [
                'id'              => $paper->id,
                'title'           => $paper->title,
                'total_questions' => $totalQuestions > 0 ? $totalQuestions : (int) ($attemptsByUser->first()?->total_questions ?? 0),
                'total_marks'     => StudentReportService::formatNumber($effectiveMaxScore),
                'total_marks_num' => $effectiveMaxScore,
                'allocated_label' => $paper->total_time > 0 ? "Allocated: {$paper->total_time} mins" : 'Allocated: Untimed',
                'completed_at_fmt'=> $latestCompletedAt ? $latestCompletedAt->format('M d, Y') : 'No Completed Submissions',
            ],
            'kpis' => [
                'has_completed'        => $completedCount > 0,
                'avg_score'            => StudentReportService::formatNumber($avgScore),
                'max_score'            => StudentReportService::formatNumber($effectiveMaxScore),
                'avg_percentage'       => number_format($avgPct, 1),
                'delta_text'           => $delta['text'],
                'delta_positive'       => $delta['positive'],
                'delta_label'          => $delta['label'],
                'pass_rate'            => $passRatePct,
                'passed_count'         => $passedCount,
                'completed_count'      => $completedCount,
                'pass_mark'            => StudentReportService::formatNumber($passMark),
                'pass_subtext'         => $passSubtext,
                'highest_score'        => StudentReportService::formatNumber($highestEarned),
                'lowest_score'         => StudentReportService::formatNumber($lowestEarned),
                'top_student_subtext'  => $topStudentSubtext,
                'avg_time_short'       => $avgTimeShort,
            ],
            'score_distribution'          => $distribution,
            'subject_average_performance' => $subjectAvgBreakdown,
            'leaderboard'                 => $leaderboard,
            'generated_at'                => now()->format('M d, Y • g:i:s A'),
        ];
    }

    /**
     * Evaluate a single attempt's live score, accuracy, and subject/topic sums without N+1 queries.
     *
     * @return array{
     *     earned: float,
     *     max_score: float,
     *     score_percentage: float,
     *     accuracy_percentage: int,
     *     subject_buckets: array<string, array{earned: float, max: float}>
     * }
     */
    private static function evaluateAttemptSummary(Paper $paper, PaperAttempt $attempt, float $paperMaxScore): array
    {
        $questions = $paper->questions;
        $answersByQuestion = $attempt->answers->keyBy('question_id');

        if ($questions->isEmpty() || ($attempt->answers->isEmpty() && ((float) $attempt->score > 0 || (int) $attempt->correct_answers > 0))) {
            $earned = max(0.0, (float) $attempt->score);
            $maxScore = $paperMaxScore > 0 ? $paperMaxScore : max(0.0, (float) $attempt->max_score);
            $pct = $maxScore > 0 ? round(($earned / $maxScore) * 100, 1) : 0.0;
            $qTotal = $questions->isNotEmpty() ? $questions->count() : (int) $attempt->total_questions;
            $acc = $qTotal > 0
                ? (int) round(((int) $attempt->correct_answers / $qTotal) * 100)
                : (int) round($pct);

            $subjTitle = $paper->subject?->title ?? '';
            $topicTitle = $paper->topic?->name ?? '';
            $stLabel = $subjTitle !== '' && $topicTitle !== ''
                ? "{$subjTitle} - {$topicTitle}"
                : ($topicTitle !== '' ? $topicTitle : ($subjTitle !== '' ? $subjTitle : 'General Assessment'));

            return [
                'earned'              => $earned,
                'max_score'           => $maxScore,
                'score_percentage'    => $pct,
                'accuracy_percentage' => $acc,
                'subject_buckets'     => $maxScore > 0 ? [$stLabel => ['earned' => $earned, 'max' => $maxScore]] : [],
            ];
        }

        $totalScore = 0.0;
        $ratioSum = 0.0;
        $subjectBuckets = [];
        $questionCount = $questions->count();

        foreach ($questions as $question) {
            $qMax = max(1.0, (float) ($question->pivot->marks ?? $question->marks ?? $paper->default_marks ?? 1));
            $ans = $answersByQuestion->get($question->id);
            $earned = $ans ? max(0.0, (float) ($ans->marks_obtained ?? 0)) : 0.0;

            $totalScore += $earned;
            $ratioSum += min(1.0, max(0.0, $earned / $qMax));

            $subjTitle = $question->subject?->title ?? $paper->subject?->title ?? '';
            $topicTitle = $question->topic?->name ?? $question->subtopic?->name ?? $paper->topic?->name ?? '';
            if ($subjTitle !== '' && $topicTitle !== '') {
                $stLabel = "{$subjTitle} - {$topicTitle}";
            } elseif ($topicTitle !== '') {
                $stLabel = $topicTitle;
            } elseif ($subjTitle !== '') {
                $stLabel = $subjTitle;
            } else {
                $stLabel = 'General Assessment';
            }

            if (! isset($subjectBuckets[$stLabel])) {
                $subjectBuckets[$stLabel] = ['earned' => 0.0, 'max' => 0.0];
            }
            $subjectBuckets[$stLabel]['earned'] += $earned;
            $subjectBuckets[$stLabel]['max'] += $qMax;
        }

        $scorePct = $paperMaxScore > 0 ? round(($totalScore / $paperMaxScore) * 100, 1) : 0.0;
        $accPct = $questionCount > 0 ? (int) round(($ratioSum / $questionCount) * 100) : (int) round($scorePct);

        return [
            'earned'              => $totalScore,
            'max_score'           => $paperMaxScore,
            'score_percentage'    => $scorePct,
            'accuracy_percentage' => $accPct,
            'subject_buckets'     => $subjectBuckets,
        ];
    }

    /**
     * Compute real percentage point delta vs the most recent prior assessment for the same student group.
     *
     * @param  Collection<int, int>  $studentIds
     * @return array{text: string|null, positive: bool|null, label: string|null}
     */
    private static function computeDeltaVsLastTest(
        Paper $currentPaper,
        Collection $studentIds,
        float $currentAvgPct,
        int $currentCompletedCount,
        mixed $currentLatestAt
    ): array {
        if ($currentCompletedCount === 0 || $studentIds->isEmpty()) {
            return ['text' => null, 'positive' => null, 'label' => null];
        }

        $priorAttemptQuery = PaperAttempt::where('paper_id', '!=', $currentPaper->id)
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
            return ['text' => null, 'positive' => null, 'label' => null];
        }

        $priorPaper = Paper::with(['questions'])->find($priorPaperId);
        if (! $priorPaper) {
            return ['text' => null, 'positive' => null, 'label' => null];
        }

        $priorMax = 0.0;
        foreach ($priorPaper->questions as $pq) {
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
            return ['text' => null, 'positive' => null, 'label' => null];
        }

        $pcts = [];
        foreach ($priorAttempts as $pa) {
            $summary = self::evaluateAttemptSummary($priorPaper, $pa, $priorMax);
            $pcts[] = $summary['score_percentage'];
        }

        $priorAvgPct = round(collect($pcts)->avg(), 1);
        $diff = round($currentAvgPct - $priorAvgPct, 1);

        if ($diff > 0) {
            return [
                'text'     => '+' . number_format($diff, 1) . '%',
                'positive' => true,
                'label'    => 'vs Last Test',
            ];
        }

        if ($diff < 0) {
            return [
                'text'     => number_format($diff, 1) . '%',
                'positive' => false,
                'label'    => 'vs Last Test',
            ];
        }

        return [
            'text'     => '0.0%',
            'positive' => null,
            'label'    => 'vs Last Test',
        ];
    }

    /**
     * Build 5 score-range distribution buckets scaled to the paper's total marks.
     *
     * @param  array<int, float>  $scores
     * @return array<int, array{label: string, count: int, height_pct: int}>
     */
    private static function buildScoreDistribution(array $scores, float $maxScore): array
    {
        if ($maxScore <= 0) {
            $ranges = [
                ['label' => '0-20%', 'min' => 0, 'max' => 20],
                ['label' => '21-40%', 'min' => 21, 'max' => 40],
                ['label' => '41-60%', 'min' => 41, 'max' => 60],
                ['label' => '61-80%', 'min' => 61, 'max' => 80],
                ['label' => '81-100%', 'min' => 81, 'max' => 100],
            ];
            return array_map(fn ($r) => ['label' => $r['label'], 'count' => 0, 'height_pct' => 0], $ranges);
        }

        $isWholeMax = abs($maxScore - round($maxScore)) < 0.001 && $maxScore >= 5;

        if ($isWholeMax) {
            $maxInt = (int) round($maxScore);
            $b1 = max(1, (int) floor($maxInt * 0.35));
            $b2 = max($b1 + 1, (int) round($maxInt * 0.50));
            $b3 = max($b2 + 1, (int) round($maxInt * 0.67));
            $b4 = max($b3 + 1, (int) round($maxInt * 0.83));
            $b5 = max($b4 + 1, $maxInt);

            // Clamp downward if maxInt is small (e.g. 5..8)
            if ($b5 > $maxInt) {
                $b5 = $maxInt;
                $b4 = min($b4, max(1, $b5 - 1));
                $b3 = min($b3, max(1, $b4 - 1));
                $b2 = min($b2, max(1, $b3 - 1));
                $b1 = min($b1, max(0, $b2 - 1));
            }

            $buckets = [
                ['min' => 0,       'max' => $b1, 'label' => $b1 === 0 ? '0' : "0-{$b1}",                     'count' => 0],
                ['min' => $b1 + 1, 'max' => $b2, 'label' => ($b1 + 1) === $b2 ? (string) $b2 : ($b1 + 1) . "-{$b2}", 'count' => 0],
                ['min' => $b2 + 1, 'max' => $b3, 'label' => ($b2 + 1) === $b3 ? (string) $b3 : ($b2 + 1) . "-{$b3}", 'count' => 0],
                ['min' => $b3 + 1, 'max' => $b4, 'label' => ($b3 + 1) === $b4 ? (string) $b4 : ($b3 + 1) . "-{$b4}", 'count' => 0],
                ['min' => $b4 + 1, 'max' => $b5, 'label' => ($b4 + 1) >= $b5 ? (string) $b5 : ($b4 + 1) . "-{$b5}", 'count' => 0],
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
            // Percentage-based buckets when total marks < 5 or fractional max
            $buckets = [
                ['min' => 0,  'max' => 35,  'label' => '0-35%',   'count' => 0],
                ['min' => 36, 'max' => 50,  'label' => '36-50%',  'count' => 0],
                ['min' => 51, 'max' => 67,  'label' => '51-67%',  'count' => 0],
                ['min' => 68, 'max' => 83,  'label' => '68-83%',  'count' => 0],
                ['min' => 84, 'max' => 100, 'label' => '84-100%', 'count' => 0],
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

        $maxCount = max(1, (int) collect($buckets)->max('count'));

        return array_map(fn (array $b) => [
            'label'      => $b['label'],
            'count'      => $b['count'],
            'height_pct' => $b['count'] > 0 ? (int) max(10, round(($b['count'] / $maxCount) * 100)) : 0,
        ], $buckets);
    }
}

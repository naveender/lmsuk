<?php

namespace App\Services;

use App\Models\Paper;
use App\Models\PaperAttempt;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StudentReportService
{
    public const PASS_PERCENTAGE = 50.0;

    private static ?bool $hasFeedbackColumn = null;

    /**
     * Check whether the student_answers.feedback column exists in the current database.
     */
    public static function hasFeedbackColumn(): bool
    {
        if (self::$hasFeedbackColumn === null) {
            try {
                self::$hasFeedbackColumn = Schema::hasColumn('student_answers', 'feedback');
            } catch (\Throwable) {
                self::$hasFeedbackColumn = false;
            }
        }

        return self::$hasFeedbackColumn;
    }

    /**
     * Format numeric marks cleanly without trailing .00 for whole numbers.
     */
    public static function formatNumber(float|int $value): string
    {
        $rounded = round((float) $value, 2);
        if (abs($rounded - round($rounded)) < 0.001) {
            return (string) (int) round($rounded);
        }

        return rtrim(rtrim(number_format($rounded, 2, '.', ''), '0'), '.');
    }

    /**
     * Format student code consistently for admin reports.
     */
    public static function formatStudentCode(User $student): string
    {
        return 'STU-' . str_pad((string) $student->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Format duration in seconds into short and long human strings.
     *
     * @return array{short: string, long: string}
     */
    public static function formatDuration(int $seconds): array
    {
        $seconds = max(0, $seconds);
        $hours = (int) floor($seconds / 3600);
        $mins = (int) floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return [
                'short' => sprintf('%dh %02dm %02ds', $hours, $mins, $secs),
                'long'  => sprintf('%d hrs %d mins %d secs', $hours, $mins, $secs),
            ];
        }

        return [
            'short' => sprintf('%dm %02ds', $mins, $secs),
            'long'  => sprintf('%d mins %d secs', $mins, $secs),
        ];
    }

    /**
     * Build the full real-time Individual Student Report payload for an attempt.
     *
     * @return array<string, mixed>
     */
    public static function buildReportPayload(PaperAttempt $attempt): array
    {
        $attempt->loadMissing([
            'user.studentDetail.parent',
            'user.classes',
            'paper.subject',
            'paper.topic',
            'paper.class',
            'paper.yearGroup',
            'paper.questions.options',
            'paper.questions.subject',
            'paper.questions.topic',
            'paper.questions.subtopic',
            'answers.selectedOption',
        ]);

        $student = $attempt->user;
        $paper = $attempt->paper;
        $answersByQuestion = $attempt->answers->keyBy('question_id');

        $questions = $paper ? $paper->questions : collect();
        if ($paper && $paper->shuffle_questions && $questions->isNotEmpty()) {
            $questions = $questions->sortBy(fn ($q) => md5($q->id . '_' . $attempt->id))->values();
        }

        $hasFeedback = self::hasFeedbackColumn();

        $questionRows = [];
        $totalScore = 0.0;
        $maxScore = 0.0;
        $ratioSum = 0.0;

        $correctCount = 0;
        $partialCount = 0;
        $incorrectCount = 0;
        $gradedCount = 0;
        $pendingCount = 0;
        $skippedCount = 0;

        $subjectTopicBuckets = [];
        $typeBuckets = [];

        foreach ($questions->values() as $idx => $question) {
            $qMax = (float) ($question->pivot->marks ?? $question->marks ?? $paper?->default_marks ?? 1);
            if ($qMax <= 0) {
                $qMax = 1.0;
            }

            /** @var StudentAnswer|null $ans */
            $ans = $answersByQuestion->get($question->id);
            $isManualType = in_array($question->type, ['free_text', 'file_upload'], true);
            $feedbackText = $hasFeedback && $ans ? trim((string) ($ans->feedback ?? '')) : '';

            $earned = $ans ? max(0.0, (float) ($ans->marks_obtained ?? 0)) : 0.0;
            $hasSubmittedResponse = $ans !== null && self::hasNonEmptyResponse($question, $ans);

            $formatted = self::formatAnswerComparison($question, $ans);

            // Determine granular status
            if (! $hasSubmittedResponse && (! $ans || ($earned <= 0 && ! $ans->is_correct && $feedbackText === ''))) {
                $statusKey = 'skipped';
                $statusLabel = 'Skipped';
                $skippedCount++;
            } elseif ($isManualType) {
                $isGraded = $ans && (($hasFeedback && $ans->graded_at !== null) || $earned > 0 || $ans->is_correct || $feedbackText !== '');
                if ($isGraded) {
                    if ($earned > 0 || $ans->is_correct) {
                        $statusKey = 'graded';
                        $statusLabel = 'Graded';
                        $gradedCount++;
                    } else {
                        $statusKey = 'incorrect';
                        $statusLabel = 'Incorrect';
                        $incorrectCount++;
                    }
                } else {
                    $statusKey = 'pending';
                    $statusLabel = 'Pending';
                    $pendingCount++;
                }
            } else {
                if ($ans && ($ans->is_correct || $earned >= $qMax)) {
                    $statusKey = 'correct';
                    $statusLabel = 'Correct';
                    $correctCount++;
                } elseif ($ans && $earned > 0 && $earned < $qMax) {
                    $statusKey = 'partial';
                    $statusLabel = 'Partial';
                    $partialCount++;
                } else {
                    $statusKey = 'incorrect';
                    $statusLabel = 'Incorrect';
                    $incorrectCount++;
                }
            }

            $totalScore += $earned;
            $maxScore += $qMax;
            $ratioSum += min(1.0, max(0.0, $earned / $qMax));

            // Subject & Topic grouping
            $subjTitle = $question->subject?->title ?? $paper?->subject?->title ?? '';
            $topicTitle = $question->topic?->name ?? $question->subtopic?->name ?? $paper?->topic?->name ?? '';
            if ($subjTitle !== '' && $topicTitle !== '') {
                $stLabel = "{$subjTitle} - {$topicTitle}";
            } elseif ($topicTitle !== '') {
                $stLabel = $topicTitle;
            } elseif ($subjTitle !== '') {
                $stLabel = $subjTitle;
            } else {
                $stLabel = 'General Assessment';
            }

            if (! isset($subjectTopicBuckets[$stLabel])) {
                $subjectTopicBuckets[$stLabel] = [
                    'label'  => $stLabel,
                    'earned' => 0.0,
                    'max'    => 0.0,
                    'count'  => 0,
                ];
            }
            $subjectTopicBuckets[$stLabel]['earned'] += $earned;
            $subjectTopicBuckets[$stLabel]['max'] += $qMax;
            $subjectTopicBuckets[$stLabel]['count']++;

            // Question Type grouping
            $qType = (string) $question->type;
            if (! isset($typeBuckets[$qType])) {
                $typeBuckets[$qType] = [
                    'type'          => $qType,
                    'label'         => self::shortTypeLabel($qType, true),
                    'total'         => 0,
                    'correct'       => 0,
                    'graded_items'  => 0,
                    'earned_marks'  => 0.0,
                    'max_marks'     => 0.0,
                    'is_manual'     => $isManualType,
                ];
            }
            $typeBuckets[$qType]['total']++;
            $typeBuckets[$qType]['earned_marks'] += $earned;
            $typeBuckets[$qType]['max_marks'] += $qMax;
            if ($statusKey === 'correct') {
                $typeBuckets[$qType]['correct']++;
            } elseif ($statusKey === 'partial') {
                $typeBuckets[$qType]['correct'] += 0.5;
            }
            if ($statusKey === 'graded') {
                $typeBuckets[$qType]['graded_items']++;
            }

            $questionRows[] = [
                'number'              => $idx + 1,
                'q_label'             => 'Q' . ($idx + 1),
                'question_id'         => $question->id,
                'answer_id'           => $ans?->id,
                'title'               => (string) $question->title,
                'description'         => HtmlSanitizer::sanitizeRichText((string) ($question->description ?? '')),
                'type'                => $qType,
                'type_short'          => self::shortTypeLabel($qType, false),
                'type_full'           => $question->type_label,
                'difficulty'          => ucfirst((string) ($question->difficulty ?: 'easy')),
                'marks_earned'        => $earned,
                'marks_max'           => $qMax,
                'marks_display'       => self::formatNumber($earned) . '/' . self::formatNumber($qMax),
                'student_answer'      => $formatted['student_short'],
                'student_answer_full' => $formatted['student_full'],
                'correct_answer'      => $formatted['correct_short'],
                'correct_answer_full' => $formatted['correct_full'],
                'status_key'          => $statusKey,
                'status_label'        => $statusLabel,
                'time_spent_seconds'  => $ans ? max(0, (int) $ans->time_spent) : 0,
                'is_correct'          => $ans ? (bool) $ans->is_correct : false,
                'is_manual_type'      => $isManualType,
                'feedback'            => $feedbackText,
                'explanation'         => HtmlSanitizer::sanitizeRichText((string) ($question->explanation ?? '')),
            ];
        }

        // Fallback if paper currently has no attached questions
        $totalQuestions = count($questionRows);
        if ($totalQuestions === 0) {
            $totalQuestions = max(0, (int) $attempt->total_questions);
            $totalScore = (float) $attempt->score;
            $maxScore = (float) $attempt->max_score;
            $correctCount = (int) $attempt->correct_answers;
            $incorrectCount = max(0, $totalQuestions - $correctCount);
        }

        $scorePercentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 1) : 0.0;
        $accuracyPercentage = $totalQuestions > 0
            ? (int) round(($ratioSum / $totalQuestions) * 100)
            : (int) round($scorePercentage);

        $isCompleted = $attempt->status === 'completed';
        $passed = $isCompleted ? ($scorePercentage >= self::PASS_PERCENTAGE) : null;

        // Percentile & Rank calculation across real cohort attempts
        $cohortStats = self::computeCohortRanking($attempt, $totalScore, $maxScore);

        // Subject & Topic Performance list
        $subjectTopicBreakdown = collect($subjectTopicBuckets)->map(function (array $bucket) {
            $pct = $bucket['max'] > 0 ? (int) max(0, min(100, round(($bucket['earned'] / $bucket['max']) * 100))) : 0;
            $tier = $pct >= 80 ? 'green' : ($pct >= 70 ? 'orange' : ($pct >= 60 ? 'amber' : 'red'));

            return [
                'label'        => $bucket['label'],
                'earned'       => self::formatNumber($bucket['earned']),
                'max'          => self::formatNumber($bucket['max']),
                'percentage'   => $pct,
                'color_tier'   => $tier,
                'questions'    => $bucket['count'],
            ];
        })->values()->all();

        // Question Type Breakdown list
        $typeOrder = array_keys(Question::TYPES);
        $questionTypeBreakdown = collect($typeBuckets)
            ->sortBy(fn ($item) => array_search($item['type'], $typeOrder, true) !== false ? array_search($item['type'], $typeOrder, true) : 999)
            ->map(function (array $b) {
                $pct = $b['max_marks'] > 0 ? (int) max(0, min(100, round(($b['earned_marks'] / $b['max_marks']) * 100))) : 0;
                if ($b['is_manual']) {
                    $detailText = self::formatNumber($b['earned_marks']) . ' / ' . self::formatNumber($b['max_marks']) . ' graded';
                } else {
                    $detailText = self::formatNumber($b['correct']) . ' / ' . $b['total'] . ' correct';
                }

                return [
                    'type'       => $b['type'],
                    'label'      => $b['label'],
                    'detail'     => $detailText,
                    'percentage' => $pct,
                    'color_tier' => $pct >= 80 ? 'green' : ($pct >= 60 ? 'amber' : 'red'),
                ];
            })
            ->values()
            ->all();

        $duration = self::formatDuration((int) $attempt->time_spent);
        $completedDt = $attempt->completed_at ?? $attempt->paused_at ?? $attempt->updated_at ?? $attempt->created_at;

        $classObj = $student?->classes?->first();
        $groupLabel = $classObj?->name ?: ($student?->studentDetail?->group_year ?: 'Unassigned');

        $parent = $student?->studentDetail?->parent;

        // Accuracy breakdown summary string
        $effectiveCorrect = $correctCount + $gradedCount;
        $accParts = ["{$effectiveCorrect} Correct"];
        if ($partialCount > 0) {
            $accParts[] = "{$partialCount} Partial";
        }
        if ($incorrectCount > 0) {
            $accParts[] = "{$incorrectCount} Incorrect";
        }
        if ($pendingCount > 0) {
            $accParts[] = "{$pendingCount} Pending";
        }
        if ($skippedCount > 0) {
            $accParts[] = "{$skippedCount} Skipped";
        }

        return [
            'attempt' => [
                'id'               => $attempt->id,
                'status'           => $attempt->status,
                'completed_label'  => $isCompleted ? 'Completed' : ucfirst(str_replace('_', ' ', $attempt->status)),
                'completed_at_fmt' => $completedDt ? $completedDt->format('M d, Y • g:i A') : '—',
                'time_short'       => $duration['short'],
                'time_long'        => $duration['long'],
                'time_seconds'     => (int) $attempt->time_spent,
            ],
            'student' => [
                'id'           => $student?->id,
                'name'         => $student?->name ?? 'Unknown Student',
                'code'         => $student ? self::formatStudentCode($student) : 'N/A',
                'email'        => $student?->email ?? '',
                'class_label'  => $groupLabel,
                'parent_name'  => $parent?->name ?? '',
                'parent_email' => $parent?->email ?? '',
            ],
            'paper' => [
                'id'              => $paper?->id,
                'title'           => $paper?->title ?? 'Deleted Assessment',
                'type_label'      => $paper ? (Paper::TYPES[$paper->type] ?? ucfirst((string) $paper->type)) : 'Test',
                'subject_name'    => $paper?->subject?->title ?? '',
                'total_time'      => (int) ($paper?->total_time ?? 0),
                'allocated_label' => ($paper && $paper->total_time > 0)
                    ? "Allocated: {$paper->total_time} mins"
                    : 'Allocated: Untimed',
                'total_questions' => $totalQuestions,
            ],
            'kpis' => [
                'score_earned'        => self::formatNumber($totalScore),
                'score_max'           => self::formatNumber($maxScore),
                'score_percentage'    => self::formatNumber($scorePercentage),
                'passed'              => $passed,
                'status_badge'        => $passed === null ? strtoupper(str_replace('_', ' ', $attempt->status)) : ($passed ? 'PASSED' : 'NEEDS REVIEW'),
                'accuracy_percentage' => $accuracyPercentage,
                'accuracy_summary'    => implode(', ', $accParts),
                'correct_count'       => $effectiveCorrect,
                'partial_count'       => $partialCount,
                'incorrect_count'     => $incorrectCount,
                'pending_count'       => $pendingCount,
                'skipped_count'       => $skippedCount,
                'percentile'          => $cohortStats['percentile'],
                'percentile_ordinal'  => $cohortStats['percentile_ordinal'],
                'rank'                => $cohortStats['rank'],
                'cohort_total'        => $cohortStats['cohort_total'],
                'rank_subtext'        => $cohortStats['subtext'],
            ],
            'subject_topic_breakdown' => $subjectTopicBreakdown,
            'question_type_breakdown' => $questionTypeBreakdown,
            'questions'               => $questionRows,
            'generated_at'            => now()->format('M d, Y • g:i:s A'),
        ];
    }

    /**
     * Re-evaluate objective answers in an attempt against current Question Bank keys.
     *
     * @return array<string, mixed>
     */
    public static function regradeAttempt(PaperAttempt $attempt): array
    {
        $attempt->load(['paper.questions.options', 'answers']);

        DB::transaction(function () use ($attempt) {
            $paper = $attempt->paper;
            $answersByQ = $attempt->answers->keyBy('question_id');

            $totalScore = 0.0;
            $maxScore = 0.0;
            $correctCount = 0;

            foreach ($paper->questions as $question) {
                $qMax = (float) ($question->pivot->marks ?? $question->marks ?? $paper->default_marks ?? 1);
                if ($qMax <= 0) {
                    $qMax = 1.0;
                }
                $maxScore += $qMax;

                /** @var StudentAnswer|null $ans */
                $ans = $answersByQ->get($question->id);
                if (! $ans) {
                    continue;
                }

                $isManualType = in_array($question->type, ['free_text', 'file_upload'], true);
                if (! $isManualType) {
                    [$isCorrect, $marksObtained] = self::evaluateObjectiveAnswer($question, $ans, $qMax);
                    $ans->is_correct = $isCorrect;
                    $ans->marks_obtained = $marksObtained;
                    $ans->save();
                }

                if ($ans->is_correct) {
                    $correctCount++;
                }
                $totalScore += (float) $ans->marks_obtained;
            }

            $attempt->score = $totalScore;
            $attempt->max_score = $maxScore;
            $attempt->correct_answers = $correctCount;
            $attempt->total_questions = $paper->questions->count();
            $attempt->save();
        });

        return self::buildReportPayload($attempt->fresh());
    }

    /**
     * Manually update grade and tutor feedback for a single question in an attempt.
     *
     * @return array<string, mixed>
     */
    public static function gradeSingleQuestion(
        PaperAttempt $attempt,
        int $questionId,
        float $marksObtained,
        ?bool $isCorrectOverride,
        ?string $feedback,
        ?int $adminUserId
    ): array {
        $attempt->load(['paper.questions', 'answers']);
        $question = $attempt->paper?->questions->firstWhere('id', $questionId);
        if (! $question) {
            throw new \InvalidArgumentException('Question does not belong to this assessment paper.');
        }

        $qMax = (float) ($question->pivot->marks ?? $question->marks ?? $attempt->paper->default_marks ?? 1);
        if ($qMax <= 0) {
            $qMax = 1.0;
        }

        $clampedMarks = max(0.0, min($qMax, round($marksObtained, 2)));
        $isCorrect = $isCorrectOverride ?? ($clampedMarks >= $qMax);

        DB::transaction(function () use ($attempt, $questionId, $clampedMarks, $isCorrect, $feedback, $adminUserId) {
            $attributes = [
                'marks_obtained' => $clampedMarks,
                'is_correct'     => $isCorrect,
            ];

            if (self::hasFeedbackColumn()) {
                $attributes['feedback'] = $feedback !== null && trim($feedback) !== '' ? trim($feedback) : null;
                $attributes['graded_by'] = $adminUserId;
                $attributes['graded_at'] = now();
            }

            StudentAnswer::updateOrCreate(
                [
                    'paper_attempt_id' => $attempt->id,
                    'question_id'      => $questionId,
                ],
                $attributes
            );

            $freshAnswers = StudentAnswer::where('paper_attempt_id', $attempt->id)->get();
            $maxScore = 0.0;
            foreach ($attempt->paper->questions as $pq) {
                $m = (float) ($pq->pivot->marks ?? $pq->marks ?? $attempt->paper->default_marks ?? 1);
                $maxScore += max(1.0, $m);
            }

            $attempt->score = $freshAnswers->sum('marks_obtained');
            $attempt->max_score = $maxScore;
            $attempt->correct_answers = $freshAnswers->where('is_correct', true)->count();
            $attempt->total_questions = $attempt->paper->questions->count();
            $attempt->save();
        });

        return self::buildReportPayload($attempt->fresh());
    }

    /**
     * Evaluate objective answer against current question options / metadata.
     *
     * @return array{0: bool, 1: float}
     */
    private static function evaluateObjectiveAnswer(Question $question, StudentAnswer $ans, float $qMax): array
    {
        if (in_array($question->type, ['single_choice_radio', 'single_choice_dropdown', 'picture_choice'], true)) {
            if (! $ans->selected_option_id) {
                return [false, 0.0];
            }
            $option = $question->options->firstWhere('id', (int) $ans->selected_option_id);
            if ($option && $option->is_correct) {
                return [true, $qMax];
            }
            return [false, 0.0];
        }

        if ($question->type === 'multiple_choice') {
            $selectedIds = is_array($ans->selected_options) ? array_map('intval', $ans->selected_options) : [];
            $correctIds = $question->options->where('is_correct', true)->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
            sort($selectedIds);
            sort($correctIds);

            if (! empty($correctIds) && $selectedIds === $correctIds) {
                return [true, $qMax];
            }
            return [false, 0.0];
        }

        if ($question->type === 'fill_in_the_blanks') {
            $correctAnswers = is_array($question->metadata['blank_answers'] ?? null)
                ? $question->metadata['blank_answers']
                : [];
            if (empty($correctAnswers)) {
                $opt = $question->options->where('is_correct', true)->first();
                if ($opt) {
                    $correctAnswers = [$opt->option_text];
                }
            }

            $submitted = self::decodeAnswerArray($ans->answer_text);
            if (count($correctAnswers) > 0 && count($submitted) >= count($correctAnswers)) {
                foreach ($correctAnswers as $idx => $expected) {
                    if (strtolower(trim((string) ($submitted[$idx] ?? ''))) !== strtolower(trim((string) $expected))) {
                        return [false, 0.0];
                    }
                }
                return [true, $qMax];
            }
            return [false, 0.0];
        }

        if (in_array($question->type, ['matching_drag_drop', 'matching_text'], true)) {
            $pairs = $question->metadata['matching_pairs'] ?? [];
            $submitted = self::decodeAnswerArray($ans->answer_text);

            if (count($pairs) > 0 && count($submitted) >= count($pairs)) {
                foreach ($pairs as $idx => $pair) {
                    $expectedRight = strtolower(trim((string) ($pair['right'] ?? '')));
                    $actualRight = strtolower(trim((string) ($submitted[$idx] ?? '')));
                    if ($expectedRight !== $actualRight) {
                        return [false, 0.0];
                    }
                }
                return [true, $qMax];
            }
            return [false, 0.0];
        }

        return [(bool) $ans->is_correct, (float) $ans->marks_obtained];
    }

    /**
     * Compute real class/paper rank and percentile across completed student attempts.
     *
     * @return array{rank: int, cohort_total: int, percentile: int, percentile_ordinal: string, subtext: string}
     */
    private static function computeCohortRanking(PaperAttempt $attempt, float $currentScore, float $currentMax): array
    {
        $paperId = $attempt->paper_id;
        $student = $attempt->user;
        $classIds = $student?->classes?->pluck('id') ?? collect();

        $allCompleted = PaperAttempt::where('paper_id', $paperId)
            ->where('status', 'completed')
            ->get(['id', 'user_id', 'score', 'max_score']);

        $scopeLabel = 'Paper';
        $scopedAttempts = $allCompleted;

        if ($classIds->isNotEmpty()) {
            $classUserIds = DB::table('class_student')
                ->whereIn('class_id', $classIds)
                ->pluck('user_id')
                ->unique();

            $classAttempts = $allCompleted->whereIn('user_id', $classUserIds);
            if ($classAttempts->pluck('user_id')->unique()->count() >= 2) {
                $scopedAttempts = $classAttempts;
                $scopeLabel = 'Class';
            }
        }

        // Best percentage per unique student in the cohort
        $pctByUser = [];
        foreach ($scopedAttempts as $a) {
            $pct = $a->max_score > 0 ? ($a->score / $a->max_score) * 100 : 0.0;
            $uid = (int) $a->user_id;
            if (! isset($pctByUser[$uid]) || $pct > $pctByUser[$uid]) {
                $pctByUser[$uid] = $pct;
            }
        }

        // Ensure current attempt's student score is represented accurately
        $myPct = $currentMax > 0 ? ($currentScore / $currentMax) * 100 : 0.0;
        $pctByUser[(int) $attempt->user_id] = $myPct;

        $cohortTotal = count($pctByUser);
        $higherCount = 0;
        foreach ($pctByUser as $pct) {
            if ($pct > $myPct + 0.0001) {
                $higherCount++;
            }
        }

        $rank = $higherCount + 1;
        $percentile = $cohortTotal > 1
            ? (int) max(1, min(99, round((($cohortTotal - $rank) / $cohortTotal) * 100)))
            : 100;

        return [
            'rank'               => $rank,
            'cohort_total'       => $cohortTotal,
            'percentile'         => $percentile,
            'percentile_ordinal' => self::ordinal($percentile),
            'subtext'            => "Rank #{$rank} of {$cohortTotal} in {$scopeLabel}",
        ];
    }

    /**
     * Format student answer and correct key for both compact table cells and detail inspection.
     *
     * @return array{student_short: string, student_full: string, correct_short: string, correct_full: string}
     */
    private static function formatAnswerComparison(Question $question, ?StudentAnswer $ans): array
    {
        $optionsById = $question->options->keyBy('id');
        $correctOptions = $question->options->where('is_correct', true);

        if (in_array($question->type, ['single_choice_radio', 'single_choice_dropdown', 'picture_choice'], true)) {
            $selectedOpt = ($ans && $ans->selected_option_id)
                ? ($optionsById->get((int) $ans->selected_option_id) ?? $ans->selectedOption)
                : null;
            $studentText = $selectedOpt ? trim((string) ($selectedOpt->option_text ?: 'Image option')) : 'Not Answered';
            $correctText = $correctOptions->map(fn ($o) => trim((string) ($o->option_text ?: 'Image option')))->filter()->implode(', ') ?: 'N/A';

            return [
                'student_short' => $studentText,
                'student_full'  => $studentText,
                'correct_short' => $correctText,
                'correct_full'  => $correctText,
            ];
        }

        if ($question->type === 'multiple_choice') {
            $selectedIds = ($ans && is_array($ans->selected_options)) ? array_map('intval', $ans->selected_options) : [];
            $selectedTexts = [];
            foreach ($selectedIds as $sid) {
                if ($opt = $optionsById->get($sid)) {
                    $selectedTexts[] = trim((string) $opt->option_text);
                }
            }

            $correctIds = $correctOptions->pluck('id')->map(fn ($id) => (int) $id)->all();
            $correctTexts = $correctOptions->pluck('option_text')->map(fn ($t) => trim((string) $t))->filter()->values()->all();

            $missedTexts = [];
            foreach ($correctOptions as $cOpt) {
                if (! in_array((int) $cOpt->id, $selectedIds, true)) {
                    $missedTexts[] = trim((string) $cOpt->option_text);
                }
            }

            if (empty($selectedTexts)) {
                $studentShort = 'Not Answered';
                $studentFull = 'Not Answered';
            } else {
                $joined = implode(', ', $selectedTexts);
                $studentFull = $joined;
                $studentShort = (! empty($missedTexts) && count($selectedIds) > 0)
                    ? "{$joined} (missed " . implode(', ', $missedTexts) . ')'
                    : $joined;
            }

            $correctText = implode(', ', $correctTexts) ?: 'N/A';

            return [
                'student_short' => $studentShort,
                'student_full'  => $studentFull,
                'correct_short' => $correctText,
                'correct_full'  => $correctText,
            ];
        }

        if ($question->type === 'fill_in_the_blanks') {
            $correctBlanks = is_array($question->metadata['blank_answers'] ?? null)
                ? array_values($question->metadata['blank_answers'])
                : [];
            if (empty($correctBlanks)) {
                $opt = $correctOptions->first();
                if ($opt) {
                    $correctBlanks = [$opt->option_text];
                }
            }

            $submitted = $ans ? self::decodeAnswerArray($ans->answer_text) : [];
            $studentText = ! empty($submitted) ? implode(' | ', $submitted) : 'Not Answered';
            $correctText = ! empty($correctBlanks) ? implode(' | ', $correctBlanks) : 'N/A';

            return [
                'student_short' => $studentText,
                'student_full'  => $studentText,
                'correct_short' => $correctText,
                'correct_full'  => $correctText,
            ];
        }

        if (in_array($question->type, ['matching_drag_drop', 'matching_text'], true)) {
            $pairs = $question->metadata['matching_pairs'] ?? [];
            $totalPairs = count($pairs);
            $submitted = $ans ? self::decodeAnswerArray($ans->answer_text) : [];

            if (empty($submitted) || $totalPairs === 0) {
                $pairLines = [];
                foreach ($pairs as $p) {
                    $pairLines[] = ($p['left'] ?? '') . ' -> ' . ($p['right'] ?? '');
                }

                return [
                    'student_short' => empty($submitted) ? 'Not Answered' : implode(', ', $submitted),
                    'student_full'  => empty($submitted) ? 'Not Answered' : implode(', ', $submitted),
                    'correct_short' => $totalPairs > 0 ? "{$totalPairs}/{$totalPairs} pairs" : 'N/A',
                    'correct_full'  => ! empty($pairLines) ? implode(' | ', $pairLines) : 'N/A',
                ];
            }

            $matchedCount = 0;
            $studentLines = [];
            $correctLines = [];
            foreach ($pairs as $idx => $pair) {
                $left = (string) ($pair['left'] ?? '');
                $expected = (string) ($pair['right'] ?? '');
                $actual = (string) ($submitted[$idx] ?? '—');
                if (strtolower(trim($actual)) === strtolower(trim($expected))) {
                    $matchedCount++;
                }
                $studentLines[] = "{$left} -> {$actual}";
                $correctLines[] = "{$left} -> {$expected}";
            }

            return [
                'student_short' => "{$matchedCount}/{$totalPairs} correct pairs",
                'student_full'  => implode(' | ', $studentLines),
                'correct_short' => "{$totalPairs}/{$totalPairs} pairs",
                'correct_full'  => implode(' | ', $correctLines),
            ];
        }

        if ($question->type === 'free_text') {
            $rawText = $ans ? trim((string) ($ans->answer_text ?? '')) : '';
            if ($rawText === '') {
                return [
                    'student_short' => 'Not Answered',
                    'student_full'  => 'Not Answered',
                    'correct_short' => 'Rubric grading',
                    'correct_full'  => 'Rubric / Tutor grading',
                ];
            }

            $wordCount = str_word_count(strip_tags($rawText));
            $isGraded = $ans && (($ans->marks_obtained ?? 0) > 0 || $ans->is_correct || (self::hasFeedbackColumn() && ! empty($ans->feedback)));
            $prefix = $isGraded ? 'Graded response' : 'Submitted response';

            return [
                'student_short' => "{$prefix} ({$wordCount} words)",
                'student_full'  => $rawText,
                'correct_short' => 'Rubric grading',
                'correct_full'  => 'Rubric / Tutor grading',
            ];
        }

        // file_upload or fallback
        $rawText = $ans ? trim((string) ($ans->answer_text ?? '')) : '';
        return [
            'student_short' => $rawText !== '' ? basename($rawText) : 'Not Uploaded',
            'student_full'  => $rawText !== '' ? $rawText : 'Not Uploaded',
            'correct_short' => 'Rubric grading',
            'correct_full'  => 'Tutor assessment',
        ];
    }

    private static function hasNonEmptyResponse(Question $question, StudentAnswer $ans): bool
    {
        if (in_array($question->type, ['single_choice_radio', 'single_choice_dropdown', 'picture_choice'], true)) {
            return ! empty($ans->selected_option_id);
        }
        if ($question->type === 'multiple_choice') {
            return is_array($ans->selected_options) && count($ans->selected_options) > 0;
        }
        return trim((string) ($ans->answer_text ?? '')) !== '';
    }

    /**
     * @return array<int, string>
     */
    private static function decodeAnswerArray(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values(array_map(fn ($v) => (string) $v, $decoded));
        }

        return [trim($raw)];
    }

    private static function shortTypeLabel(string $type, bool $breakdownFormat): string
    {
        return match ($type) {
            'single_choice_radio'    => 'Single Choice',
            'single_choice_dropdown' => 'Dropdown Choice',
            'multiple_choice'        => 'Multiple Choice',
            'picture_choice'         => 'Picture Choice',
            'fill_in_the_blanks'     => $breakdownFormat ? 'Fill in the Blanks' : 'Fill in Blanks',
            'matching_text'          => 'Matching Text',
            'matching_drag_drop'     => 'Matching Drag & Drop',
            'free_text'              => $breakdownFormat ? 'Free Text / Essay' : 'Free Text',
            'file_upload'            => 'File Upload',
            default                  => ucwords(str_replace('_', ' ', $type)),
        };
    }

    private static function ordinal(int $number): string
    {
        $abs = abs($number);
        $mod100 = $abs % 100;
        if ($mod100 >= 11 && $mod100 <= 13) {
            return $number . 'th';
        }

        return match ($abs % 10) {
            1       => $number . 'st',
            2       => $number . 'nd',
            3       => $number . 'rd',
            default => $number . 'th',
        };
    }
}

<?php

namespace App\Services;

use App\Models\Classes;
use App\Models\Course;
use App\Models\Paper;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Models\Week;
use App\Models\YearGroup;
use Carbon\Carbon;
use DOMDocument;
use DOMText;
use DOMXPath;
use Illuminate\Support\Collection;

class PaperPreviewBuilder
{
    /**
     * Build preview payload from an existing persisted Paper model.
     *
     * @return array{paperPreview: array<string, mixed>, previewQuestions: array<int, array<string, mixed>>}
     */
    public static function fromPaper(Paper $paper): array
    {
        $paper->loadMissing([
            'subject',
            'topic',
            'subtopic',
            'class',
            'yearGroup',
            'user',
            'courses',
            'questions.options',
            'questions.subject',
            'questions.topic',
            'questions.subtopic',
        ]);

        $defaultMarks = max(1, (int) ($paper->default_marks ?: 1));
        $preparedQuestions = self::prepareQuestions($paper->questions, $defaultMarks, true);

        $courseSummary = null;
        $firstCourse = $paper->courses->first();
        if ($firstCourse) {
            $weekLabel = null;
            if (! empty($firstCourse->pivot?->week_id)) {
                $weekModel = Week::find($firstCourse->pivot->week_id);
                if ($weekModel) {
                    $weekLabel = $weekModel->name;
                    if ($weekModel->due_date) {
                        $weekLabel .= ' (Due: ' . Carbon::parse($weekModel->due_date)->format('d M Y') . ')';
                    }
                }
            } elseif (! empty($firstCourse->pivot?->week)) {
                $weekLabel = 'Week ' . $firstCourse->pivot->week;
            }

            $courseSummary = $weekLabel ? "{$firstCourse->name} • {$weekLabel}" : $firstCourse->name;
        }

        $paperPreview = self::normalizeMetadata([
            'paper_id' => $paper->id,
            'is_unsaved_draft' => false,
            'is_edit' => false,
            'title' => (string) $paper->title,
            'type' => (string) ($paper->type ?: 'test'),
            'instruction' => (string) ($paper->instruction ?? ''),
            'subject_name' => $paper->subject?->title,
            'topic_name' => $paper->topic?->name,
            'subtopic_name' => $paper->subtopic?->name,
            'class_name' => $paper->class?->name,
            'year_group_label' => self::formatYearGroupLabel($paper->yearGroup),
            'academic_year' => $paper->academic_year,
            'creator_name' => $paper->user?->name,
            'difficulty' => (string) ($paper->difficulty ?? ''),
            'total_time' => (int) ($paper->total_time ?? 0),
            'default_marks' => $defaultMarks,
            'course_summary' => $courseSummary,
            'question_pooling' => (bool) $paper->question_pooling,
            'shuffle_questions' => (bool) $paper->shuffle_questions,
            'allow_instant_feedback' => (bool) $paper->allow_instant_feedback,
            'display_result_question_by_question' => (bool) $paper->display_result_question_by_question,
            'allow_reattempt_question' => (bool) $paper->allow_reattempt_question,
            'allow_attempt_without_signup' => (bool) $paper->allow_attempt_without_signup,
            'hide_result' => (bool) $paper->hide_result,
        ], $preparedQuestions);

        return [
            'paperPreview' => $paperPreview,
            'previewQuestions' => $preparedQuestions,
        ];
    }

    /**
     * Build preview payload from live Livewire PaperForm state (unsaved create or in-progress edit).
     *
     * @param  array<string, mixed>  $state
     * @param  Collection<int, Question>  $questions
     * @param  array<string, mixed>  $lookups
     * @return array{paperPreview: array<string, mixed>, previewQuestions: array<int, array<string, mixed>>}
     */
    public static function fromFormState(array $state, Collection $questions, array $lookups = []): array
    {
        $defaultMarks = max(1, (int) (($state['default_marks'] ?? 1) ?: 1));
        $preparedQuestions = self::prepareQuestions($questions, $defaultMarks, false);

        $subjectName = self::resolveLookupLabel($lookups['subjects'] ?? null, $state['subject_id'] ?? null, 'title')
            ?? ($state['subject_id'] ? Subject::find($state['subject_id'])?->title : null);

        $topicName = self::resolveArrayLookup($lookups['topics'] ?? [], $state['topic_id'] ?? null, 'name')
            ?? ($state['topic_id'] ? Topic::find($state['topic_id'])?->name : null);

        $subtopicName = self::resolveArrayLookup($lookups['subtopics'] ?? [], $state['subtopic_id'] ?? null, 'name')
            ?? ($state['subtopic_id'] ? Topic::find($state['subtopic_id'])?->name : null);

        $className = self::resolveLookupLabel($lookups['classes'] ?? null, $state['class_id'] ?? null, 'name')
            ?? ($state['class_id'] ? Classes::find($state['class_id'])?->name : null);

        $yearGroupObj = self::resolveLookupModel($lookups['yearGroups'] ?? null, $state['year_group_id'] ?? null)
            ?? ($state['year_group_id'] ? YearGroup::find($state['year_group_id']) : null);
        $yearGroupLabel = self::formatYearGroupLabel($yearGroupObj);

        $creatorName = self::resolveLookupLabel($lookups['tutors'] ?? null, $state['user_id'] ?? null, 'name')
            ?? ($state['user_id'] ? User::find($state['user_id'])?->name : null);

        $courseSummary = self::buildFormCourseSummary($state, $lookups);

        $paperPreview = self::normalizeMetadata([
            'paper_id' => $state['paper_id'] ?? null,
            'is_unsaved_draft' => true,
            'is_edit' => (bool) ($state['is_edit'] ?? false),
            'title' => (string) ($state['title'] ?? ''),
            'type' => (string) ($state['type'] ?? 'test'),
            'instruction' => (string) ($state['instruction'] ?? ''),
            'subject_name' => $subjectName,
            'topic_name' => $topicName,
            'subtopic_name' => $subtopicName,
            'class_name' => $className,
            'year_group_label' => $yearGroupLabel,
            'academic_year' => (string) ($state['academic_year'] ?? ''),
            'creator_name' => $creatorName,
            'difficulty' => (string) ($state['difficulty'] ?? ''),
            'total_time' => (int) ($state['total_time'] ?? 0),
            'default_marks' => $defaultMarks,
            'course_summary' => $courseSummary,
            'question_pooling' => (bool) ($state['question_pooling'] ?? false),
            'shuffle_questions' => (bool) ($state['shuffle_questions'] ?? false),
            'allow_instant_feedback' => (bool) ($state['allow_instant_feedback'] ?? false),
            'display_result_question_by_question' => (bool) ($state['display_result_question_by_question'] ?? false),
            'allow_reattempt_question' => (bool) ($state['allow_reattempt_question'] ?? false),
            'allow_attempt_without_signup' => (bool) ($state['allow_attempt_without_signup'] ?? false),
            'hide_result' => (bool) ($state['hide_result'] ?? false),
        ], $preparedQuestions);

        return [
            'paperPreview' => $paperPreview,
            'previewQuestions' => $preparedQuestions,
        ];
    }

    /**
     * Normalize common metadata, type breakdown, and readiness hints.
     *
     * @param  array<string, mixed>  $raw
     * @param  array<int, array<string, mixed>>  $preparedQuestions
     * @return array<string, mixed>
     */
    private static function normalizeMetadata(array $raw, array $preparedQuestions): array
    {
        $title = trim((string) ($raw['title'] ?? ''));
        $type = strtolower(trim((string) ($raw['type'] ?? 'test')));
        $instructionHtml = HtmlSanitizer::sanitizeRichText($raw['instruction'] ?? '');
        $hasInstruction = trim(strip_tags($instructionHtml)) !== '';

        $difficulty = strtolower(trim((string) ($raw['difficulty'] ?? '')));
        $difficultyLabel = Paper::DIFFICULTIES[$difficulty] ?? ($difficulty !== '' ? ucfirst($difficulty) : 'Not selected');

        $questionCount = count($preparedQuestions);
        $totalMarks = array_sum(array_column($preparedQuestions, 'marks'));

        $typeCounts = [];
        foreach ($preparedQuestions as $pq) {
            $label = $pq['type_label'];
            $typeCounts[$label] = ($typeCounts[$label] ?? 0) + 1;
        }
        $typeBreakdown = [];
        foreach ($typeCounts as $label => $count) {
            $typeBreakdown[] = ['label' => $label, 'count' => $count];
        }

        $warnings = [];
        if ($title === '') {
            $warnings[] = 'Paper title is not set yet.';
        }
        if (empty($raw['subject_name'])) {
            $warnings[] = 'Subject is not selected.';
        }
        if ((int) ($raw['total_time'] ?? 0) <= 0) {
            $warnings[] = 'Total time is not set.';
        }
        if ($questionCount === 0) {
            $warnings[] = 'No questions have been added to this paper yet.';
        }

        $settings = [
            ['key' => 'question_pooling', 'label' => 'Question Pooling', 'enabled' => (bool) $raw['question_pooling']],
            ['key' => 'shuffle_questions', 'label' => 'Shuffle Questions', 'enabled' => (bool) $raw['shuffle_questions']],
            ['key' => 'allow_instant_feedback', 'label' => 'Instant Feedback', 'enabled' => (bool) $raw['allow_instant_feedback']],
            ['key' => 'display_result_question_by_question', 'label' => 'Question-by-Question Results', 'enabled' => (bool) $raw['display_result_question_by_question']],
            ['key' => 'allow_reattempt_question', 'label' => 'Allow Reattempt', 'enabled' => (bool) $raw['allow_reattempt_question']],
            ['key' => 'allow_attempt_without_signup', 'label' => 'Attempt Without Signup', 'enabled' => (bool) $raw['allow_attempt_without_signup']],
            ['key' => 'hide_result', 'label' => 'Hide Result from Students', 'enabled' => (bool) $raw['hide_result']],
        ];

        return [
            'paper_id' => $raw['paper_id'] ?? null,
            'is_unsaved_draft' => (bool) ($raw['is_unsaved_draft'] ?? true),
            'is_edit' => (bool) ($raw['is_edit'] ?? false),
            'has_title' => $title !== '',
            'title' => $title !== '' ? $title : 'Untitled Exam Paper',
            'type' => $type,
            'type_label' => Paper::TYPES[$type] ?? ucfirst($type ?: 'test'),
            'instruction_html' => $instructionHtml,
            'has_instruction' => $hasInstruction,
            'has_subject' => ! empty($raw['subject_name']),
            'subject_name' => $raw['subject_name'] ?: 'Not selected',
            'topic_name' => $raw['topic_name'] ?: null,
            'subtopic_name' => $raw['subtopic_name'] ?: null,
            'class_name' => $raw['class_name'] ?: 'Not selected',
            'year_group_label' => $raw['year_group_label'] ?: 'Not selected',
            'academic_year' => trim((string) ($raw['academic_year'] ?? '')) !== '' ? $raw['academic_year'] : 'Not set',
            'creator_name' => $raw['creator_name'] ?: 'Not selected',
            'difficulty' => $difficulty,
            'difficulty_label' => $difficultyLabel,
            'total_time' => max(0, (int) ($raw['total_time'] ?? 0)),
            'default_marks' => max(1, (int) ($raw['default_marks'] ?? 1)),
            'question_count' => $questionCount,
            'total_marks' => $totalMarks,
            'course_summary' => $raw['course_summary'] ?: null,
            'settings' => $settings,
            'active_settings' => array_values(array_filter($settings, fn ($s) => $s['enabled'])),
            'type_breakdown' => $typeBreakdown,
            'warnings' => $warnings,
        ];
    }

    /**
     * Prepare ordered Question models for uniform rendering in the preview partial.
     *
     * @param  Collection<int, Question>  $questions
     * @return array<int, array<string, mixed>>
     */
    private static function prepareQuestions(Collection $questions, int $defaultMarks, bool $usePivotMarks): array
    {
        $prepared = [];

        foreach ($questions->values() as $index => $question) {
            $marks = $usePivotMarks
                ? max(1, (int) ($question->pivot->marks ?? $defaultMarks))
                : $defaultMarks;

            $rawTitle = (string) ($question->title ?? '');
            $rawDescription = (string) ($question->description ?? '');
            $descriptionHtml = HtmlSanitizer::sanitizeRichText($rawDescription);
            $cleanTitle = trim(strip_tags($rawTitle));
            $cleanDescription = trim(strip_tags($descriptionHtml));

            $options = $question->options
                ? $question->options->sortBy('sort_order')->values()
                : collect();

            $metadata = is_array($question->metadata) ? $question->metadata : [];

            $blankAnswers = array_values(array_filter(
                array_map(fn ($v) => trim((string) $v), $metadata['blank_answers'] ?? []),
                fn ($v) => $v !== ''
            ));
            if (empty($blankAnswers) && $question->type === 'fill_in_the_blanks') {
                $blankAnswers = $options
                    ->where('is_correct', true)
                    ->pluck('option_text')
                    ->map(fn ($v) => trim((string) $v))
                    ->filter(fn ($v) => $v !== '')
                    ->values()
                    ->all();
            }

            $hasInlineBlanks = $question->type === 'fill_in_the_blanks'
                && $descriptionHtml !== ''
                && preg_match('/_{3,}/', strip_tags($descriptionHtml)) === 1;

            $inlineBlanksStudentHtml = $descriptionHtml;
            $inlineBlanksKeyHtml = $descriptionHtml;
            if ($hasInlineBlanks) {
                [$inlineBlanksStudentHtml, $inlineBlanksKeyHtml] = self::renderInlineBlanksHtml($descriptionHtml, $blankAnswers);
            }

            $matchingPairs = [];
            foreach (($metadata['matching_pairs'] ?? []) as $pair) {
                if (! is_array($pair)) {
                    continue;
                }
                $left = trim((string) ($pair['left'] ?? ''));
                $right = trim((string) ($pair['right'] ?? ''));
                if ($left !== '' || $right !== '') {
                    $matchingPairs[] = ['left' => $left, 'right' => $right];
                }
            }

            $matchingPool = [];
            foreach ($matchingPairs as $pIdx => $pair) {
                $matchingPool[] = [
                    'label' => $pair['right'],
                    'sort_key' => md5($question->id . ':' . $pIdx . ':' . $pair['right']),
                ];
            }
            usort($matchingPool, fn ($a, $b) => strcmp($a['sort_key'], $b['sort_key']));
            $matchingPool = array_column($matchingPool, 'label');

            $images = self::collectMediaUrls(array_merge(
                $question->image ? [$question->image] : [],
                is_array($question->images) ? $question->images : []
            ));

            $explanationHtml = HtmlSanitizer::sanitizeRichText($question->explanation ?? '');
            $explanationImages = self::collectMediaUrls(
                is_array($question->explanation_images) ? $question->explanation_images : []
            );

            $preparedOptions = $options->map(function ($opt, $optIdx) {
                $letter = $optIdx < 26 ? chr(65 + $optIdx) : (string) ($optIdx + 1);

                return [
                    'id' => $opt->id,
                    'letter' => $letter,
                    'text' => (string) ($opt->option_text ?? ''),
                    'image_url' => ! empty($opt->option_image) ? self::storageAssetUrl((string) $opt->option_image) : null,
                    'is_correct' => (bool) $opt->is_correct,
                ];
            })->all();

            $qualityWarnings = [];
            if (! $question->is_active) {
                $qualityWarnings[] = 'Question is marked inactive';
            }
            if ($question->usesOptions()) {
                if (count($preparedOptions) < 2) {
                    $qualityWarnings[] = 'Fewer than 2 options configured';
                }
                if (collect($preparedOptions)->where('is_correct', true)->isEmpty()) {
                    $qualityWarnings[] = 'No correct option marked';
                }
            } elseif ($question->type === 'fill_in_the_blanks' && empty($blankAnswers)) {
                $qualityWarnings[] = 'No expected blank answer configured';
            } elseif (in_array($question->type, ['matching_drag_drop', 'matching_text'], true) && count($matchingPairs) < 2) {
                $qualityWarnings[] = 'Fewer than 2 matching pairs configured';
            }

            $prepared[] = [
                'number' => $index + 1,
                'id' => $question->id,
                'type' => (string) $question->type,
                'type_label' => $question->type_label,
                'difficulty' => (string) ($question->difficulty ?? ''),
                'marks' => $marks,
                'subject_name' => $question->subject?->title,
                'topic_name' => $question->topic?->name,
                'subtopic_name' => $question->subtopic?->name,
                'title' => $rawTitle,
                'show_description' => $cleanDescription !== '' && $cleanDescription !== $cleanTitle,
                'description_html' => $descriptionHtml,
                'has_inline_blanks' => $hasInlineBlanks,
                'inline_blanks_student_html' => $inlineBlanksStudentHtml,
                'inline_blanks_key_html' => $inlineBlanksKeyHtml,
                'images' => $images,
                'options' => $preparedOptions,
                'blank_answers' => $blankAnswers,
                'matching_pairs' => $matchingPairs,
                'matching_pool' => $matchingPool,
                'word_limit' => ! empty($metadata['word_limit']) ? (int) $metadata['word_limit'] : null,
                'allowed_file_types' => is_array($metadata['allowed_file_types'] ?? null) ? $metadata['allowed_file_types'] : [],
                'max_file_size' => ! empty($metadata['max_file_size']) ? (int) $metadata['max_file_size'] : null,
                'explanation_html' => $explanationHtml,
                'explanation_images' => $explanationImages,
                'has_explanation' => trim(strip_tags($explanationHtml)) !== '' || ! empty($explanationImages),
                'quality_warnings' => $qualityWarnings,
            ];
        }

        return $prepared;
    }

    /**
     * Replace underscore placeholders (___) safely inside text nodes only.
     *
     * @param  array<int, string>  $blankAnswers
     * @return array{0: string, 1: string}
     */
    private static function renderInlineBlanksHtml(string $sanitizedHtml, array $blankAnswers): array
    {
        return [
            self::replaceBlankTextNodes($sanitizedHtml, $blankAnswers, false),
            self::replaceBlankTextNodes($sanitizedHtml, $blankAnswers, true),
        ];
    }

    /**
     * Replace ___ occurrences inside DOM text nodes without touching element attributes.
     *
     * @param  array<int, string>  $blankAnswers
     */
    private static function replaceBlankTextNodes(string $sanitizedHtml, array $blankAnswers, bool $withKey): string
    {
        $previousUseErrors = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><body><div id="__pp_blank_root__">' . $sanitizedHtml . '</div></body></html>';
        $encoded = mb_encode_numericentity($wrapped, [0x80, 0x10FFFF, 0, ~0], 'UTF-8');

        $dom->loadHTML($encoded, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseErrors);

        $root = $dom->getElementById('__pp_blank_root__');
        if (! $root) {
            return $sanitizedHtml;
        }

        $xpath = new DOMXPath($dom);
        $textNodes = [];
        foreach ($xpath->query('.//text()', $root) as $node) {
            if ($node instanceof DOMText) {
                $textNodes[] = $node;
            }
        }

        $blankIndex = 0;
        foreach ($textNodes as $textNode) {
            $text = $textNode->wholeText;
            if (! preg_match('/_{3,}/', $text)) {
                continue;
            }

            $parts = preg_split('/(_{3,})/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
            if ($parts === false) {
                continue;
            }

            $parent = $textNode->parentNode;
            if (! $parent) {
                continue;
            }

            foreach ($parts as $part) {
                if ($part === '') {
                    continue;
                }

                if (preg_match('/^_{3,}$/', $part)) {
                    $span = $dom->createElement('span');
                    if ($withKey) {
                        $span->setAttribute('class', 'pp-inline-blank-key');
                        $numSpan = $dom->createElement('span', 'Blank ' . ($blankIndex + 1) . ': ');
                        $numSpan->setAttribute('class', 'pp-inline-blank-key-num');
                        $span->appendChild($numSpan);

                        $answerText = $blankAnswers[$blankIndex] ?? '—';
                        $span->appendChild($dom->createTextNode($answerText !== '' ? $answerText : '—'));
                    } else {
                        $span->setAttribute('class', 'pp-inline-blank-slot');
                        $span->appendChild($dom->createTextNode('Blank ' . ($blankIndex + 1)));
                    }
                    $parent->insertBefore($span, $textNode);
                    $blankIndex++;
                } else {
                    $parent->insertBefore($dom->createTextNode($part), $textNode);
                }
            }

            $parent->removeChild($textNode);
        }

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    /**
     * Collect unique, valid public asset URLs from raw storage paths.
     *
     * @param  array<int, mixed>  $paths
     * @return array<int, string>
     */
    private static function collectMediaUrls(array $paths): array
    {
        $urls = [];
        foreach ($paths as $rawPath) {
            if (! is_string($rawPath)) {
                continue;
            }
            $trimmed = trim($rawPath);
            if ($trimmed === '') {
                continue;
            }
            $url = self::storageAssetUrl($trimmed);
            if (! in_array($url, $urls, true)) {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    private static function storageAssetUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    private static function formatYearGroupLabel(mixed $yearGroup): ?string
    {
        if (! $yearGroup) {
            return null;
        }

        $value = trim((string) ($yearGroup->value ?? ''));

        return $value !== '' ? "{$yearGroup->title} ({$value})" : (string) $yearGroup->title;
    }

    private static function resolveLookupModel(mixed $collection, mixed $id): mixed
    {
        if (! $id || ! $collection instanceof Collection) {
            return null;
        }

        return $collection->firstWhere('id', (int) $id);
    }

    private static function resolveLookupLabel(mixed $collection, mixed $id, string $attribute): ?string
    {
        $model = self::resolveLookupModel($collection, $id);

        return $model ? ($model->{$attribute} ?? null) : null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private static function resolveArrayLookup(array $items, mixed $id, string $key): ?string
    {
        if (! $id) {
            return null;
        }

        $found = collect($items)->firstWhere('id', (int) $id);

        return is_array($found) ? ($found[$key] ?? null) : null;
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $lookups
     */
    private static function buildFormCourseSummary(array $state, array $lookups): ?string
    {
        $createNewCourse = (bool) ($state['create_new_course'] ?? false);
        $courseId = $state['course_id'] ?? null;

        if (! $createNewCourse && ! $courseId) {
            return null;
        }

        if ($createNewCourse) {
            $newCourseName = trim((string) ($state['new_course_name'] ?? ''));
            $courseLabel = $newCourseName !== '' ? "New Course: {$newCourseName}" : 'New Course (Unnamed)';
        } else {
            $courseLabel = self::resolveLookupLabel($lookups['coursesList'] ?? null, $courseId, 'name')
                ?? Course::find($courseId)?->name
                ?? 'Selected Course';
        }

        $weekLabel = null;
        $weekMode = (string) ($state['week_mode'] ?? 'existing');
        if (! $createNewCourse && $weekMode === 'existing') {
            $weekId = $state['selected_week_id'] ?? null;
            if ($weekId) {
                $weekData = collect($lookups['courseWeeks'] ?? [])->firstWhere('id', (int) $weekId);
                if (is_array($weekData)) {
                    $weekLabel = $weekData['name'] ?? null;
                    if (! empty($weekData['due_date'])) {
                        $weekLabel .= ' (Due: ' . Carbon::parse($weekData['due_date'])->format('d M Y') . ')';
                    }
                } elseif ($weekModel = Week::find($weekId)) {
                    $weekLabel = $weekModel->name;
                    if ($weekModel->due_date) {
                        $weekLabel .= ' (Due: ' . Carbon::parse($weekModel->due_date)->format('d M Y') . ')';
                    }
                }
            }
        } else {
            $newWeekName = trim((string) ($state['new_week_name'] ?? ''));
            if ($newWeekName !== '') {
                $weekLabel = $newWeekName;
                if (! empty($state['new_week_due_date'])) {
                    $weekLabel .= ' (Due: ' . Carbon::parse($state['new_week_due_date'])->format('d M Y') . ')';
                }
            }
        }

        return $weekLabel ? "{$courseLabel} • {$weekLabel}" : $courseLabel;
    }
}

<?php

namespace App\Services;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Subject;
use App\Models\Topic;
use App\Support\SecurityHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QuestionImportService
{
    public const TYPE_MAPPING = [
        'single choice radio'    => 'single_choice_radio',
        'single choice dropdown' => 'single_choice_dropdown',
        'multiple choice'        => 'multiple_choice',
        'picture choice'         => 'picture_choice',
        'fill in the blanks'     => 'fill_in_the_blanks',
        'matching drag drop'     => 'matching_drag_drop',
        'matching text'          => 'matching_text',
        'free text'              => 'free_text',
        'file upload'            => 'file_upload',
        'single choice'          => 'single_choice_radio',
        'sc'                     => 'single_choice_radio',
        'mc'                     => 'multiple_choice',
        'mcq'                    => 'multiple_choice',
        'fb'                     => 'fill_in_the_blanks',
        'essay'                  => 'free_text',
    ];

    /**
     * Normalize a raw question type label or alias to a Question::TYPES key when possible.
     */
    public static function normalizeType(?string $rawType): string
    {
        $trimmed = trim(self::ensureUtf8($rawType));
        if ($trimmed === '') {
            return '';
        }

        $lower = strtolower($trimmed);
        if (array_key_exists($lower, Question::TYPES)) {
            return $lower;
        }

        $normalized = strtolower(str_replace(['_', '-'], ' ', $trimmed));
        return self::TYPE_MAPPING[$normalized] ?? $trimmed;
    }

    /**
     * Ensure text extracted from CSV or DOCX is valid UTF-8 so JSON serialization cannot fail.
     */
    public static function ensureUtf8(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (! mb_check_encoding($value, 'UTF-8')) {
            return (string) mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
        }

        return $value;
    }

    /**
     * Parse a CSV file into normalized question preview items.
     *
     * @return array{headers: array<int, string>, questions: array<int, array<string, mixed>>, total_rows: int}
     */
    public static function parseCsvFile(string $csvPath): array
    {
        $headers = [];
        $questions = [];

        if (! file_exists($csvPath) || ($handle = fopen($csvPath, 'r')) === false) {
            return ['headers' => [], 'questions' => [], 'total_rows' => 0];
        }

        // Preload existing subjects & topics for fast case-insensitive lookup without N+1 queries
        $subjects = Subject::all(['id', 'title']);
        $subjectMap = [];
        foreach ($subjects as $s) {
            $subjectMap[strtolower(trim($s->title))] = $s;
        }

        $topics = Topic::all(['id', 'name', 'subject_id', 'parent']);
        $topicMap = [];
        $subtopicMap = [];
        foreach ($topics as $t) {
            $key = strtolower(trim($t->name));
            if (empty($t->parent)) {
                $topicMap[(int) $t->subject_id][$key] = $t;
            } else {
                $subtopicMap[(int) $t->parent][$key] = $t;
            }
        }

        $rawHeaders = fgetcsv($handle);
        $headerMap = [];
        if ($rawHeaders !== false) {
            foreach ($rawHeaders as $index => $header) {
                $cleanHeader = self::ensureUtf8((string) $header);
                if ($index === 0) {
                    $cleanHeader = preg_replace('/^\xEF\xBB\xBF/', '', $cleanHeader) ?? $cleanHeader;
                }
                $cleanHeader = trim($cleanHeader);
                $headers[] = $cleanHeader;

                $normalized = strtolower(str_replace([' ', '-'], '_', $cleanHeader));
                $headerMap[$normalized] = $index;
            }
        }

        // Detect option_N and match_left_N / match_right_N columns in numeric order
        $optionIndices = [];
        $matchIndices = [];
        foreach (array_keys($headerMap) as $colKey) {
            if (preg_match('/^option_(\d+)$/', $colKey, $m)) {
                $optionIndices[] = (int) $m[1];
            } elseif (preg_match('/^match_left_(\d+)$/', $colKey, $m)) {
                $matchIndices[] = (int) $m[1];
            }
        }
        sort($optionIndices);
        sort($matchIndices);
        if (empty($optionIndices)) {
            $optionIndices = [1, 2, 3, 4, 5];
        }
        if (empty($matchIndices)) {
            $matchIndices = [1, 2, 3, 4];
        }

        $csvRowNumber = 1; // Header is row 1
        $itemIndex = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $csvRowNumber++;
            if (empty(array_filter($row, fn ($v) => trim(self::ensureUtf8((string) $v)) !== ''))) {
                continue;
            }

            $itemIndex++;
            $getValue = function (string $key, ?string $default = null) use ($row, $headerMap): ?string {
                if (! isset($headerMap[$key]) || ! array_key_exists($headerMap[$key], $row)) {
                    return $default;
                }
                return trim(self::ensureUtf8((string) $row[$headerMap[$key]]));
            };

            $title = (string) $getValue('title', '');
            $description = (string) $getValue('description', '');
            $rawType = (string) $getValue('type', '');
            $type = self::normalizeType($rawType);

            if ($type === 'fill_in_the_blanks') {
                $title = str_replace('[blank]', '___', $title);
                if ($description !== '') {
                    $description = str_replace('[blank]', '___', $description);
                    if (! str_contains($description, '___') && str_contains($title, '___')) {
                        $description = $title;
                    }
                } else {
                    $description = $title;
                }
            } elseif ($description === '' && strlen($title) > 255) {
                $description = $title;
            }

            // Subject / Topic / Subtopic from CSV columns (leave null if empty so global fallback applies)
            $subjectName = (string) $getValue('subject', '');
            $topicName = (string) $getValue('topic', '');
            $subtopicName = (string) $getValue('subtopic', '');

            $subjectId = null;
            $topicId = null;
            $subtopicId = null;

            if ($subjectName !== '') {
                $matchedSub = $subjectMap[strtolower($subjectName)] ?? null;
                if ($matchedSub) {
                    $subjectId = (int) $matchedSub->id;
                    if ($topicName !== '') {
                        $matchedTopic = $topicMap[$subjectId][strtolower($topicName)] ?? null;
                        if ($matchedTopic) {
                            $topicId = (int) $matchedTopic->id;
                            if ($subtopicName !== '') {
                                $matchedSubtopic = $subtopicMap[$topicId][strtolower($subtopicName)] ?? null;
                                if ($matchedSubtopic) {
                                    $subtopicId = (int) $matchedSubtopic->id;
                                }
                            }
                        }
                    }
                }
            }

            // Options & correct indices
            $correctIndices = self::parseCorrectOptionIndices((string) $getValue('correct_options', ''));
            $options = [];
            foreach ($optionIndices as $optColNum) {
                $optText = (string) $getValue("option_{$optColNum}", '');
                if ($optText !== '') {
                    $optIdx = count($options);
                    $options[] = [
                        'option_text'  => $optText,
                        'is_correct'   => in_array($optIdx, $correctIndices, true),
                        'option_image' => null,
                        'letter'       => chr(65 + ($optIdx % 26)),
                    ];
                }
            }

            // Type-specific metadata
            $blankAnswersRaw = (string) $getValue('blank_answers', '');
            $blankAnswers = [];
            if ($blankAnswersRaw !== '') {
                $blankAnswers = array_values(array_filter(array_map('trim', explode('|', $blankAnswersRaw)), fn ($v) => $v !== ''));
                if (empty($blankAnswers)) {
                    $blankAnswers = array_values(array_filter(array_map('trim', explode(',', $blankAnswersRaw)), fn ($v) => $v !== ''));
                }
            }

            $matchingPairs = [];
            foreach ($matchIndices as $mNum) {
                $left = (string) $getValue("match_left_{$mNum}", '');
                $right = (string) $getValue("match_right_{$mNum}", '');
                if ($left !== '' || $right !== '') {
                    $matchingPairs[] = ['left' => $left, 'right' => $right];
                }
            }

            $wordLimitRaw = $getValue('word_limit', '');
            $wordLimit = ($wordLimitRaw !== null && $wordLimitRaw !== '' && (int) $wordLimitRaw > 0)
                ? (int) $wordLimitRaw
                : null;

            $allowedTypesRaw = (string) $getValue('allowed_file_types', '');
            $allowedFileTypes = $allowedTypesRaw !== ''
                ? array_values(array_filter(array_map('trim', explode(',', $allowedTypesRaw)), fn ($v) => $v !== ''))
                : ['pdf', 'docx', 'doc', 'jpg', 'png'];

            $maxFileSizeRaw = $getValue('max_file_size', '');
            $maxFileSize = ($maxFileSizeRaw !== null && $maxFileSizeRaw !== '' && (int) $maxFileSizeRaw > 0)
                ? (int) $maxFileSizeRaw
                : 5;

            $difficulty = strtolower((string) $getValue('difficulty', 'easy'));
            if (! in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
                $difficulty = 'easy';
            }

            $marks = (int) ($getValue('marks', '1') ?: 1);
            if ($marks <= 0) {
                $marks = 1;
            }

            $negMarksRaw = $getValue('negative_marks', '0');
            $negativeMarks = max(0.0, (float) ($negMarksRaw ?: 0));

            $questions[] = [
                'uid'                => 'q_' . $itemIndex,
                'source_row'         => $csvRowNumber,
                'included'           => true,
                'title'              => $title,
                'description'        => $description,
                'type'               => $type,
                'raw_type'           => $rawType,
                'subject_id'         => $subjectId,
                'topic_id'           => $topicId,
                'subtopic_id'        => $subtopicId,
                'subject_name'       => $subjectName,
                'topic_name'         => $topicName,
                'subtopic_name'      => $subtopicName,
                'difficulty'         => $difficulty,
                'marks'              => $marks,
                'negative_marks'     => $negativeMarks,
                'explanation'        => (string) $getValue('explanation', ''),
                'images'             => [],
                'explanation_images' => [],
                'options'            => $options,
                'metadata'           => [
                    'blank_answers'      => $blankAnswers,
                    'matching_pairs'     => $matchingPairs,
                    'word_limit'         => $wordLimit,
                    'allowed_file_types' => $allowedFileTypes,
                    'max_file_size'      => $maxFileSize,
                ],
                'is_active'          => true,
            ];
        }

        fclose($handle);

        return [
            'headers'    => $headers,
            'questions'  => $questions,
            'total_rows' => count($questions),
        ];
    }

    /**
     * Normalize DOCX parser output into the unified preview schema.
     *
     * @param  array<int, array<string, mixed>>  $docxQuestions
     * @return array<int, array<string, mixed>>
     */
    public static function normalizeDocxQuestions(array $docxQuestions): array
    {
        $normalized = [];
        foreach (array_values($docxQuestions) as $idx => $q) {
            $title = self::ensureUtf8((string) ($q['title'] ?? ''));
            $description = self::ensureUtf8((string) ($q['description'] ?? $title));
            $type = self::normalizeType((string) ($q['type'] ?? 'single_choice_radio'));

            $options = [];
            foreach (($q['options'] ?? []) as $optIdx => $opt) {
                $options[] = [
                    'option_text'  => self::ensureUtf8((string) ($opt['option_text'] ?? '')),
                    'is_correct'   => (bool) ($opt['is_correct'] ?? false),
                    'option_image' => $opt['option_image'] ?? null,
                    'letter'       => (string) ($opt['letter'] ?? chr(65 + ($optIdx % 26))),
                ];
            }

            $rawMeta = is_array($q['metadata'] ?? null) ? $q['metadata'] : [];
            $difficulty = strtolower((string) ($q['difficulty'] ?? 'easy'));
            if (! in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
                $difficulty = 'easy';
            }

            $marks = max(1, (int) ($q['marks'] ?? 1));
            $negativeMarks = max(0.0, (float) ($q['negative_marks'] ?? ($rawMeta['negative_marks'] ?? 0)));

            $normalized[] = [
                'uid'                => 'q_' . ($idx + 1),
                'source_row'         => $idx + 1,
                'included'           => true,
                'title'              => $title,
                'description'        => $description,
                'type'               => $type,
                'raw_type'           => (string) ($q['type'] ?? ''),
                'subject_id'         => null,
                'topic_id'           => null,
                'subtopic_id'        => null,
                'subject_name'       => '',
                'topic_name'         => '',
                'subtopic_name'      => '',
                'difficulty'         => $difficulty,
                'marks'              => $marks,
                'negative_marks'     => $negativeMarks,
                'explanation'        => self::ensureUtf8((string) ($q['explanation'] ?? '')),
                'images'             => array_values(array_filter((array) ($q['images'] ?? []), 'is_string')),
                'explanation_images' => array_values(array_filter((array) ($q['explanation_images'] ?? []), 'is_string')),
                'options'            => $options,
                'metadata'           => [
                    'blank_answers'      => array_values(array_map(fn ($v) => self::ensureUtf8((string) $v), (array) ($rawMeta['blank_answers'] ?? []))),
                    'matching_pairs'     => array_values((array) ($rawMeta['matching_pairs'] ?? [])),
                    'word_limit'         => ! empty($rawMeta['word_limit']) ? (int) $rawMeta['word_limit'] : null,
                    'allowed_file_types' => (array) ($rawMeta['allowed_file_types'] ?? ['pdf', 'docx', 'doc', 'jpg', 'png']),
                    'max_file_size'      => ! empty($rawMeta['max_file_size']) ? (int) $rawMeta['max_file_size'] : 5,
                ],
                'is_active'          => true,
            ];
        }

        return $normalized;
    }

    /**
     * Sanitize and normalize staged questions submitted from the preview editor.
     *
     * @param  array<int, array<string, mixed>>  $rawQuestions
     * @return array<int, array<string, mixed>>
     */
    public static function sanitizeStagedQuestions(array $rawQuestions): array
    {
        $sanitized = [];

        foreach ($rawQuestions as $idx => $q) {
            if (! is_array($q)) {
                continue;
            }
            if (array_key_exists('included', $q) && ! filter_var($q['included'], FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }

            $title = trim(self::ensureUtf8((string) ($q['title'] ?? '')));
            $description = trim(self::ensureUtf8((string) ($q['description'] ?? '')));
            $type = self::normalizeType((string) ($q['type'] ?? ''));

            $difficulty = strtolower(trim((string) ($q['difficulty'] ?? 'easy')));
            if (! in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
                $difficulty = 'easy';
            }

            $marks = max(1, (int) ($q['marks'] ?? 1));
            $negativeMarks = max(0.0, (float) ($q['negative_marks'] ?? 0));

            $images = self::filterSafeImagePaths((array) ($q['images'] ?? []));
            $explanationImages = self::filterSafeImagePaths((array) ($q['explanation_images'] ?? []));

            $options = [];
            foreach ((array) ($q['options'] ?? []) as $optIdx => $opt) {
                if (! is_array($opt)) {
                    continue;
                }
                $optText = trim(self::ensureUtf8((string) ($opt['option_text'] ?? '')));
                $optImgRaw = isset($opt['option_image']) && is_string($opt['option_image']) ? trim($opt['option_image']) : null;
                $optImg = ($optImgRaw && SecurityHelper::isSafeStoragePath($optImgRaw, ['questions/', 'question_options/']))
                    ? $optImgRaw
                    : null;

                if ($optText === '' && $optImg === null) {
                    continue;
                }

                $options[] = [
                    'option_text'  => $optText,
                    'is_correct'   => filter_var($opt['is_correct'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'option_image' => $optImg,
                    'letter'       => (string) ($opt['letter'] ?? chr(65 + (count($options) % 26))),
                ];
            }

            $rawMeta = is_array($q['metadata'] ?? null) ? $q['metadata'] : [];
            $blankAnswers = array_values(array_filter(
                array_map(fn ($v) => trim(self::ensureUtf8((string) $v)), (array) ($rawMeta['blank_answers'] ?? [])),
                fn ($v) => $v !== ''
            ));

            $matchingPairs = [];
            foreach ((array) ($rawMeta['matching_pairs'] ?? []) as $pair) {
                if (! is_array($pair)) {
                    continue;
                }
                $left = trim(self::ensureUtf8((string) ($pair['left'] ?? '')));
                $right = trim(self::ensureUtf8((string) ($pair['right'] ?? '')));
                if ($left !== '' && $right !== '') {
                    $matchingPairs[] = ['left' => $left, 'right' => $right];
                }
            }

            $wordLimit = ! empty($rawMeta['word_limit']) && (int) $rawMeta['word_limit'] > 0
                ? (int) $rawMeta['word_limit']
                : null;

            $allowedTypes = array_values(array_filter(
                array_map(fn ($v) => strtolower(trim((string) $v)), (array) ($rawMeta['allowed_file_types'] ?? [])),
                fn ($v) => $v !== ''
            ));

            $maxFileSize = ! empty($rawMeta['max_file_size']) && (int) $rawMeta['max_file_size'] > 0
                ? (int) $rawMeta['max_file_size']
                : 5;

            $metadata = [];
            if ($type === 'fill_in_the_blanks') {
                $metadata['blank_answers'] = $blankAnswers;
            } elseif (in_array($type, ['matching_drag_drop', 'matching_text'], true)) {
                $metadata['matching_pairs'] = $matchingPairs;
            } elseif ($type === 'free_text') {
                $metadata['word_limit'] = $wordLimit;
            } elseif ($type === 'file_upload') {
                $metadata['allowed_file_types'] = ! empty($allowedTypes) ? $allowedTypes : ['pdf', 'docx', 'doc', 'jpg', 'png'];
                $metadata['max_file_size'] = $maxFileSize;
            }

            $sanitized[] = [
                'uid'                => (string) ($q['uid'] ?? 'q_' . ($idx + 1)),
                'source_row'         => (int) ($q['source_row'] ?? ($idx + 1)),
                'title'              => $title,
                'description'        => $description,
                'type'               => $type,
                'subject_id'         => ! empty($q['subject_id']) ? (int) $q['subject_id'] : null,
                'topic_id'           => ! empty($q['topic_id']) ? (int) $q['topic_id'] : null,
                'subtopic_id'        => ! empty($q['subtopic_id']) ? (int) $q['subtopic_id'] : null,
                'subject_name'       => trim(self::ensureUtf8((string) ($q['subject_name'] ?? ''))),
                'topic_name'         => trim(self::ensureUtf8((string) ($q['topic_name'] ?? ''))),
                'subtopic_name'      => trim(self::ensureUtf8((string) ($q['subtopic_name'] ?? ''))),
                'difficulty'         => $difficulty,
                'marks'              => $marks,
                'negative_marks'     => $negativeMarks,
                'explanation'        => trim(self::ensureUtf8((string) ($q['explanation'] ?? ''))),
                'images'             => $images,
                'explanation_images' => $explanationImages,
                'options'            => $options,
                'metadata'           => $metadata,
                'is_active'          => array_key_exists('is_active', $q) ? filter_var($q['is_active'], FILTER_VALIDATE_BOOLEAN) : true,
            ];
        }

        return $sanitized;
    }

    /**
     * Persist a single normalized question (from staged JSON or DOCX JSON) into the database.
     *
     * @param  array<string, mixed>  $q
     * @param  array<string, mixed>  $globalMeta
     * @param  array<string, mixed>  $results
     */
    public static function persistNormalizedQuestion(array $q, array $globalMeta, int $rowNumber, array &$results): bool
    {
        $title = trim(self::ensureUtf8((string) ($q['title'] ?? '')));
        $type = self::normalizeType((string) ($q['type'] ?? 'single_choice_radio'));

        if ($title === '') {
            $results['errors'][] = [
                'row'     => $rowNumber,
                'message' => 'Question title is missing.',
            ];
            $results['failed_count']++;
            return false;
        }

        if ($type === '' || ! array_key_exists($type, Question::TYPES)) {
            $results['errors'][] = [
                'row'     => $rowNumber,
                'message' => "Invalid question type: '{$type}'. Allowed types are: " . implode(', ', array_keys(Question::TYPES)),
            ];
            $results['failed_count']++;
            return false;
        }

        $description = trim(self::ensureUtf8((string) ($q['description'] ?? '')));
        if ($type === 'fill_in_the_blanks') {
            $title = str_replace('[blank]', '___', $title);
            if ($description !== '') {
                $description = str_replace('[blank]', '___', $description);
                if (! str_contains($description, '___') && str_contains($title, '___')) {
                    $description = $title;
                }
            } else {
                $description = $title;
            }
        } elseif ($description === '') {
            $description = $title;
        }

        if (mb_strlen($title, 'UTF-8') > 255) {
            if ($description === '' || $description === $title) {
                $description = $title;
            }
            $title = mb_substr($title, 0, 250, 'UTF-8') . '...';
        }

        try {
            DB::beginTransaction();

            [$subjectId, $topicId, $subtopicId] = self::resolveOrCreateCategories(
                ! empty($q['subject_id']) ? (int) $q['subject_id'] : null,
                ! empty($q['topic_id']) ? (int) $q['topic_id'] : null,
                ! empty($q['subtopic_id']) ? (int) $q['subtopic_id'] : null,
                trim((string) ($q['subject_name'] ?? '')),
                trim((string) ($q['topic_name'] ?? '')),
                trim((string) ($q['subtopic_name'] ?? '')),
                $globalMeta,
                $rowNumber,
                $results
            );

            $metadata = is_array($q['metadata'] ?? null) ? $q['metadata'] : [];
            if (isset($q['negative_marks']) && (float) $q['negative_marks'] > 0) {
                $metadata['negative_marks'] = (float) $q['negative_marks'];
            }

            if ($type === 'fill_in_the_blanks' && empty($metadata['blank_answers'])) {
                throw new \Exception("Fill in the blanks question requires at least one blank answer.");
            }
            if (in_array($type, ['matching_drag_drop', 'matching_text'], true) && empty($metadata['matching_pairs'])) {
                throw new \Exception("Matching question requires at least one left-right match pair.");
            }

            $validOptions = [];
            if (in_array($type, ['single_choice_radio', 'single_choice_dropdown', 'multiple_choice', 'picture_choice'], true)) {
                foreach (array_values((array) ($q['options'] ?? [])) as $opt) {
                    $optText = trim((string) ($opt['option_text'] ?? ''));
                    $optImg = isset($opt['option_image']) && is_string($opt['option_image']) && SecurityHelper::isSafeStoragePath($opt['option_image'], ['questions/', 'question_options/'])
                        ? $opt['option_image']
                        : null;
                    if ($optText === '' && $optImg === null) {
                        continue;
                    }
                    $validOptions[] = [
                        'option_text'  => $optText,
                        'is_correct'   => (bool) ($opt['is_correct'] ?? false),
                        'option_image' => $optImg,
                    ];
                }

                if (count($validOptions) < 2) {
                    throw new \Exception("Choice-based question requires at least 2 options.");
                }

                $hasCorrect = false;
                foreach ($validOptions as $vOpt) {
                    if ($vOpt['is_correct']) {
                        $hasCorrect = true;
                        break;
                    }
                }
                if (! $hasCorrect) {
                    $results['warnings'][] = [
                        'row'     => $rowNumber,
                        'message' => 'Choice-based question was imported without a marked correct answer.',
                    ];
                }
            }

            $qImages = self::filterSafeImagePaths((array) ($q['images'] ?? []));
            $singleImage = null;
            $multipleImages = null;
            if (count($qImages) > 0) {
                $singleImage = $qImages[0];
                if (count($qImages) > 1) {
                    $multipleImages = array_slice($qImages, 1);
                }
            }

            $explanationImages = self::filterSafeImagePaths((array) ($q['explanation_images'] ?? []));

            $difficulty = strtolower(trim((string) ($q['difficulty'] ?? 'easy')));
            if (! in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
                $difficulty = 'easy';
            }

            $marks = max(1, (int) ($q['marks'] ?? 1));

            $question = Question::create([
                'title'              => $title,
                'description'        => HtmlSanitizer::sanitizeRichText($description),
                'type'               => $type,
                'subject_id'         => $subjectId,
                'topic_id'           => $topicId,
                'subtopic_id'        => $subtopicId,
                'difficulty'         => $difficulty,
                'marks'              => $marks,
                'explanation'        => isset($q['explanation']) && $q['explanation'] !== ''
                    ? HtmlSanitizer::sanitizeRichText((string) $q['explanation'])
                    : null,
                'explanation_images' => ! empty($explanationImages) ? $explanationImages : null,
                'images'             => $multipleImages,
                'image'              => $singleImage,
                'is_active'          => array_key_exists('is_active', $q) ? (bool) $q['is_active'] : true,
                'metadata'           => ! empty($metadata) ? $metadata : null,
            ]);

            if ($question->usesOptions()) {
                foreach ($validOptions as $optIdx => $opt) {
                    QuestionOption::create([
                        'question_id'  => $question->id,
                        'option_text'  => $opt['option_text'],
                        'is_correct'   => $opt['is_correct'],
                        'option_image' => $opt['option_image'],
                        'sort_order'   => $optIdx,
                    ]);
                }
            }

            DB::commit();
            $results['success_count']++;
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            $results['errors'][] = [
                'row'     => $rowNumber,
                'message' => $e->getMessage(),
            ];
            $results['failed_count']++;
            return false;
        }
    }

    /**
     * Resolve or dynamically create Subject, Topic, and Subtopic IDs with global fallback.
     *
     * @param  array<string, mixed>  $globalMeta
     * @param  array<string, mixed>  $results
     * @return array{0: ?int, 1: ?int, 2: ?int}
     */
    public static function resolveOrCreateCategories(
        ?int $explicitSubjectId,
        ?int $explicitTopicId,
        ?int $explicitSubtopicId,
        string $subjectName,
        string $topicName,
        string $subtopicName,
        array $globalMeta,
        int $rowNumber,
        array &$results
    ): array {
        $subjectId = null;
        $topicId = null;
        $subtopicId = null;

        if ($explicitSubjectId) {
            $subjectId = $explicitSubjectId;
        } elseif ($subjectName !== '') {
            $subject = Subject::whereRaw('LOWER(title) = ?', [strtolower($subjectName)])->first();
            if (! $subject) {
                $subject = Subject::create([
                    'title'     => $subjectName,
                    'is_active' => true,
                ]);
                $results['warnings'][] = [
                    'row'     => $rowNumber,
                    'message' => "Subject '{$subjectName}' was not found and has been created dynamically.",
                ];
            }
            $subjectId = $subject->id;
        } elseif (! empty($globalMeta['subject_id'])) {
            $subjectId = (int) $globalMeta['subject_id'];
        }

        if ($subjectId) {
            if ($explicitTopicId) {
                $topic = Topic::where('id', $explicitTopicId)->where('subject_id', $subjectId)->first();
                if ($topic) {
                    $topicId = $topic->id;
                }
            } elseif ($topicName !== '') {
                $topic = Topic::where('subject_id', $subjectId)
                    ->where(function ($query) {
                        $query->whereNull('parent')->orWhere('parent', 0);
                    })
                    ->whereRaw('LOWER(name) = ?', [strtolower($topicName)])
                    ->first();

                if (! $topic) {
                    $topic = Topic::create([
                        'name'       => $topicName,
                        'subject_id' => $subjectId,
                        'parent'     => null,
                        'slug'       => self::uniqueTopicSlug($topicName),
                    ]);
                    $displaySubject = $subjectName !== '' ? $subjectName : (Subject::find($subjectId)?->title ?? 'Selected Subject');
                    $results['warnings'][] = [
                        'row'     => $rowNumber,
                        'message' => "Topic '{$topicName}' was not found under '{$displaySubject}' and has been created dynamically.",
                    ];
                }
                $topicId = $topic->id;
            } elseif (! empty($globalMeta['topic_id'])) {
                $topic = Topic::where('id', $globalMeta['topic_id'])->where('subject_id', $subjectId)->first();
                if ($topic) {
                    $topicId = $topic->id;
                }
            }

            if ($topicId) {
                if ($explicitSubtopicId) {
                    $subtopic = Topic::where('id', $explicitSubtopicId)->where('parent', $topicId)->first();
                    if ($subtopic) {
                        $subtopicId = $subtopic->id;
                    }
                } elseif ($subtopicName !== '') {
                    $subtopic = Topic::where('subject_id', $subjectId)
                        ->where('parent', $topicId)
                        ->whereRaw('LOWER(name) = ?', [strtolower($subtopicName)])
                        ->first();

                    if (! $subtopic) {
                        $subtopic = Topic::create([
                            'name'       => $subtopicName,
                            'subject_id' => $subjectId,
                            'parent'     => $topicId,
                            'slug'       => self::uniqueTopicSlug($subtopicName),
                        ]);
                        $displayTopic = $topicName !== '' ? $topicName : (Topic::find($topicId)?->name ?? 'Selected Topic');
                        $results['warnings'][] = [
                            'row'     => $rowNumber,
                            'message' => "Subtopic '{$subtopicName}' was not found under '{$displayTopic}' and has been created dynamically.",
                        ];
                    }
                    $subtopicId = $subtopic->id;
                } elseif (! empty($globalMeta['subtopic_id'])) {
                    $subtopic = Topic::where('id', $globalMeta['subtopic_id'])->where('parent', $topicId)->first();
                    if ($subtopic) {
                        $subtopicId = $subtopic->id;
                    }
                }
            }
        }

        return [$subjectId, $topicId, $subtopicId];
    }

    /**
     * Parse 1-based numbers or letter indices (e.g. "1,2" or "A, B") into 0-based indices.
     *
     * @return array<int, int>
     */
    public static function parseCorrectOptionIndices(string $correctOptionsStr): array
    {
        if (trim($correctOptionsStr) === '') {
            return [];
        }

        $correctIndices = [];
        foreach (explode(',', $correctOptionsStr) as $part) {
            $part = strtoupper(trim($part));
            if ($part === '') {
                continue;
            }
            if (is_numeric($part)) {
                $idx = (int) $part - 1;
                if ($idx >= 0) {
                    $correctIndices[] = $idx;
                }
            } else {
                $code = ord($part[0]) - ord('A');
                if ($code >= 0 && $code < 26) {
                    $correctIndices[] = $code;
                }
            }
        }

        return array_values(array_unique($correctIndices));
    }

    /**
     * Filter an array of storage paths to valid, safe question/option paths only.
     *
     * @param  array<int, mixed>  $paths
     * @return array<int, string>
     */
    private static function filterSafeImagePaths(array $paths): array
    {
        $clean = [];
        foreach ($paths as $path) {
            if (! is_string($path)) {
                continue;
            }
            $trimmed = trim($path);
            if ($trimmed !== '' && SecurityHelper::isSafeStoragePath($trimmed, ['questions/', 'question_options/'])) {
                if (! in_array($trimmed, $clean, true)) {
                    $clean[] = $trimmed;
                }
            }
        }

        return $clean;
    }

    private static function uniqueTopicSlug(string $name): string
    {
        $slug = Str::slug($name);
        if ($slug === '') {
            $slug = 'topic-' . Str::random(6);
        }
        $originalSlug = $slug;
        $count = 1;
        while (Topic::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }

        return $slug;
    }
}

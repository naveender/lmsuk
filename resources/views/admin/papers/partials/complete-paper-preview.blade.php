@php
    $isModal = $isModal ?? false;
    $backUrl = $backUrl ?? route('admin.papers.index');
    $editUrl = $editUrl ?? (! empty($paperPreview['paper_id']) ? route('admin.papers.edit', $paperPreview['paper_id']) : null);
    $questionCount = count($previewQuestions);
    $typeBadgeClass = match ($paperPreview['type'] ?? 'test') {
        'exam' => 'pp-type-exam',
        'quiz' => 'pp-type-quiz',
        'homework' => 'pp-type-homework',
        default => 'pp-type-test',
    };
@endphp

<div id="ppPreviewRoot"
    class="pp-mode-key {{ $isModal ? 'pp-modal-shell' : '' }}"
    x-data="{
        viewMode: 'full',
        showAnswerKey: true,
        activeStep: 1,
        zoomedImage: null,
        totalQuestions: {{ $questionCount }},
        scrollToTarget(id) {
            const target = document.getElementById(id);
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    }"
    x-bind:class="showAnswerKey ? 'pp-mode-key' : 'pp-mode-student'"
    @keydown.escape.window="if (zoomedImage) { zoomedImage = null; } @if($isModal) else { $wire.closePreview(); } @endif">

    <!-- Studio Header Toolbar -->
    <div class="pp-studio-toolbar {{ $isModal ? '' : 'pp-standalone-toolbar' }}">
        <div class="pp-toolbar-brand">
            <div class="pp-toolbar-icon">
                <i class="feather icon-file-text"></i>
            </div>
            <div style="min-width: 0;">
                <h4 class="pp-toolbar-title">
                    <span>Complete Paper Preview</span>
                    @if($paperPreview['is_unsaved_draft'])
                        <span class="pp-draft-pill">
                            <i class="feather icon-edit-2" style="font-size: 11px;"></i>
                            {{ $paperPreview['is_edit'] ? 'Live Edit Preview' : 'Unsaved Draft Preview' }}
                        </span>
                    @else
                        <span class="pp-saved-pill">
                            <i class="feather icon-check-circle" style="font-size: 11px;"></i>
                            Saved Paper
                        </span>
                    @endif
                </h4>
                <div class="pp-toolbar-sub">
                    <span class="font-weight-bold text-white">{{ $paperPreview['title'] }}</span>
                    <span>&bull;</span>
                    <span>{{ $questionCount }} {{ \Illuminate\Support\Str::plural('Question', $questionCount) }}</span>
                    <span>&bull;</span>
                    <span>{{ $paperPreview['total_marks'] }} Total {{ \Illuminate\Support\Str::plural('Mark', $paperPreview['total_marks']) }}</span>
                </div>
            </div>
        </div>

        <div class="pp-toolbar-controls">
            @if($questionCount > 0)
                <!-- View Mode Toggle -->
                <div class="pp-segmented-group" role="group" aria-label="Paper preview layout mode">
                    <button type="button"
                        class="pp-seg-btn"
                        x-bind:class="{ 'is-active': viewMode === 'full' }"
                        @click="viewMode = 'full'">
                        <i class="feather icon-layers"></i>
                        <span>Full Paper</span>
                    </button>
                    <button type="button"
                        class="pp-seg-btn"
                        x-bind:class="{ 'is-active': viewMode === 'step' }"
                        @click="viewMode = 'step'; activeStep = Math.min(Math.max(1, activeStep), totalQuestions)">
                        <i class="feather icon-sliders"></i>
                        <span>Step-by-Step</span>
                    </button>
                </div>

                <!-- Answer Key vs Student View Toggle -->
                <div class="pp-segmented-group" role="group" aria-label="Answer visibility mode">
                    <button type="button"
                        class="pp-seg-btn"
                        x-bind:class="{ 'is-active': showAnswerKey }"
                        @click="showAnswerKey = true">
                        <i class="feather icon-check-square"></i>
                        <span>Answer Key</span>
                    </button>
                    <button type="button"
                        class="pp-seg-btn"
                        x-bind:class="{ 'is-active': !showAnswerKey }"
                        @click="showAnswerKey = false">
                        <i class="feather icon-user"></i>
                        <span>Student View</span>
                    </button>
                </div>
            @endif

            <button type="button"
                class="pp-toolbar-btn"
                data-paper-title="{{ $paperPreview['title'] }}"
                onclick="window.printCompletePaperSheet('ppPreviewRoot', this.dataset.paperTitle)">
                <i class="feather icon-printer"></i>
                <span>Print Paper</span>
            </button>

            @if(!$isModal)
                @if($editUrl)
                    <a href="{{ $editUrl }}" class="pp-toolbar-btn">
                        <i class="feather icon-edit-3"></i>
                        <span>Edit Paper</span>
                    </a>
                @endif
                <a href="{{ $backUrl }}" class="pp-toolbar-btn">
                    <i class="feather icon-arrow-left"></i>
                    <span>Back to Papers</span>
                </a>
            @else
                <button type="button"
                    class="pp-close-btn"
                    wire:click="closePreview"
                    aria-label="Close complete paper preview"
                    title="Close Preview (Esc)">
                    <span aria-hidden="true">&times;</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Scrollable Paper Workspace -->
    <div class="{{ $isModal ? 'pp-modal-scroll-body' : '' }}" id="ppScrollContainer">
        <div class="pp-layout-grid">
            <!-- Left / Main Complete Paper Sheet -->
            <div id="ppPrintSheet">
                <!-- Draft Readiness Notice (Admin Only, Not Printed) -->
                @if(!empty($paperPreview['warnings']) && $paperPreview['is_unsaved_draft'])
                    <div class="pp-readiness-banner pp-no-print">
                        <div class="font-weight-bold mb-25 d-flex align-items-center" style="gap: 6px;">
                            <i class="feather icon-alert-triangle"></i>
                            <span>Draft Configuration Notes (you can still continue editing before saving):</span>
                        </div>
                        <ul class="mb-0 pl-2">
                            @foreach($paperPreview['warnings'] as $warning)
                                <li>{{ $warning }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Complete Paper Header & Metadata Card -->
                <div class="pp-sheet-card" id="ppPaperHeaderCard">
                    <div class="pp-paper-banner">
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                            <span class="pp-type-pill {{ $typeBadgeClass }}">
                                {{ $paperPreview['type_label'] }}
                            </span>
                            @if(!$paperPreview['has_title'])
                                <span class="badge badge-light-warning font-small-2">Title Pending</span>
                            @endif
                            @if($paperPreview['course_summary'])
                                <span class="badge badge-light-primary font-small-2">
                                    <i class="feather icon-book-open mr-25"></i>{{ $paperPreview['course_summary'] }}
                                </span>
                            @endif
                        </div>

                        <h2 class="pp-paper-title">{{ $paperPreview['title'] }}</h2>

                        <div class="pp-paper-curriculum">
                            <span><strong>Subject:</strong> {{ $paperPreview['subject_name'] }}</span>
                            @if($paperPreview['topic_name'])
                                <span>&rsaquo;</span>
                                <span><strong>Topic:</strong> {{ $paperPreview['topic_name'] }}</span>
                            @endif
                            @if($paperPreview['subtopic_name'])
                                <span>&rsaquo;</span>
                                <span><strong>Subtopic:</strong> {{ $paperPreview['subtopic_name'] }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- 5-Stat Overview Bar -->
                    <div class="pp-stats-grid">
                        <div class="pp-stat-box">
                            <span class="pp-stat-label">Questions</span>
                            <span class="pp-stat-value">{{ $paperPreview['question_count'] }}</span>
                        </div>
                        <div class="pp-stat-box">
                            <span class="pp-stat-label">Total Marks</span>
                            <span class="pp-stat-value">{{ $paperPreview['total_marks'] }}</span>
                        </div>
                        <div class="pp-stat-box">
                            <span class="pp-stat-label">Duration</span>
                            <span class="pp-stat-value">
                                {{ $paperPreview['total_time'] > 0 ? $paperPreview['total_time'] . ' mins' : 'Not set' }}
                            </span>
                        </div>
                        <div class="pp-stat-box">
                            <span class="pp-stat-label">Marks / Question</span>
                            <span class="pp-stat-value">{{ $paperPreview['default_marks'] }}</span>
                        </div>
                        <div class="pp-stat-box">
                            <span class="pp-stat-label">Difficulty</span>
                            <span class="pp-stat-value">{{ $paperPreview['difficulty_label'] }}</span>
                        </div>
                    </div>

                    <!-- Detailed Metadata & Active Rules -->
                    <div class="pp-meta-section">
                        <div class="pp-meta-grid">
                            <div>
                                <span class="pp-meta-item-label">Class</span>
                                <span class="pp-meta-item-val">{{ $paperPreview['class_name'] }}</span>
                            </div>
                            <div>
                                <span class="pp-meta-item-label">Group Year</span>
                                <span class="pp-meta-item-val">{{ $paperPreview['year_group_label'] }}</span>
                            </div>
                            <div>
                                <span class="pp-meta-item-label">Academic Year</span>
                                <span class="pp-meta-item-val">{{ $paperPreview['academic_year'] }}</span>
                            </div>
                            <div>
                                <span class="pp-meta-item-label">Created By</span>
                                <span class="pp-meta-item-val">{{ $paperPreview['creator_name'] }}</span>
                            </div>
                        </div>

                        @if(!empty($paperPreview['active_settings']))
                            <div class="pp-rules-row">
                                <span class="font-small-2 font-weight-bold text-muted mr-50">Active Paper Rules:</span>
                                @foreach($paperPreview['active_settings'] as $setting)
                                    <span class="pp-rule-pill">
                                        <i class="feather icon-check-circle" style="font-size: 11px;"></i>
                                        {{ $setting['label'] }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Paper Instructions Card -->
                @if($paperPreview['has_instruction'])
                    <div class="pp-sheet-card pp-instructions-card">
                        <div class="pp-section-kicker">
                            <i class="feather icon-info"></i>
                            <span>Paper Instructions</span>
                        </div>
                        <div class="pp-rich-content">
                            {!! $paperPreview['instruction_html'] !!}
                        </div>
                    </div>
                @endif

                <!-- Shuffle / Pooling Preview Note -->
                @if($questionCount > 0)
                    @php
                        $shuffleEnabled = collect($paperPreview['active_settings'])->contains('key', 'shuffle_questions');
                        $poolingEnabled = collect($paperPreview['active_settings'])->contains('key', 'question_pooling');
                    @endphp
                    @if($shuffleEnabled || $poolingEnabled)
                        <div class="alert alert-info py-75 px-1 mb-2 pp-no-print" style="border-radius: 12px;">
                            <i class="feather icon-shuffle mr-50"></i>
                            <strong>Ordering Note:</strong>
                            @if($shuffleEnabled && $poolingEnabled)
                                Shuffle Questions and Question Pooling are enabled — students receive randomized/pooled questions, shown here in your configured order (1 to {{ $questionCount }}).
                            @elseif($shuffleEnabled)
                                Shuffle Questions is enabled — students receive these questions in randomized order, shown here in your configured order (1 to {{ $questionCount }}).
                            @else
                                Question Pooling is enabled — questions are distributed across attempts, shown here in full (1 to {{ $questionCount }}).
                            @endif
                        </div>
                    @endif
                @endif

                <!-- Complete Questions List -->
                @if($questionCount === 0)
                    <div class="pp-sheet-card text-center py-5 px-3">
                        <i class="feather icon-layers font-large-2 text-primary d-block mb-1"></i>
                        <h5 class="font-weight-bold mb-50">No Questions Added Yet</h5>
                        <p class="text-muted mb-2">
                            Select questions from the Question Bank panel on the right to see every question, option, image, and answer key rendered in this complete paper preview.
                        </p>
                        @if($isModal)
                            <button type="button" class="btn btn-primary font-weight-bold" wire:click="closePreview">
                                <i class="feather icon-plus-circle mr-25"></i> Back to Form &amp; Add Questions
                            </button>
                        @endif
                    </div>
                @else
                    @foreach($previewQuestions as $q)
                        <div class="pp-question-card"
                            id="pp-question-{{ $q['number'] }}"
                            data-pp-question-card
                            x-bind:class="{ 'd-none': viewMode === 'step' && activeStep !== {{ $q['number'] }} }">

                            <!-- Question Card Header -->
                            <div class="pp-q-header">
                                <div class="pp-q-header-left">
                                    <span class="pp-q-number-badge">
                                        Question {{ $q['number'] }} of {{ $questionCount }}
                                    </span>
                                    <span class="pp-q-meta-chip">{{ $q['type_label'] }}</span>
                                    @if($q['subject_name'] && $q['subject_name'] !== $paperPreview['subject_name'])
                                        <span class="pp-q-meta-chip">{{ $q['subject_name'] }}</span>
                                    @endif
                                    @if($q['topic_name'])
                                        <span class="pp-q-meta-chip">{{ $q['topic_name'] }}</span>
                                    @endif
                                    @if($q['subtopic_name'])
                                        <span class="pp-q-meta-chip">{{ $q['subtopic_name'] }}</span>
                                    @endif
                                </div>

                                <div class="pp-q-header-right">
                                    @foreach($q['quality_warnings'] as $qWarn)
                                        <span class="pp-q-warning-chip pp-key-only pp-no-print">
                                            <i class="feather icon-alert-circle"></i>
                                            {{ $qWarn }}
                                        </span>
                                    @endforeach
                                    @if($q['difficulty'])
                                        <span class="badge badge-pill @if($q['difficulty'] === 'easy') badge-light-success @elseif($q['difficulty'] === 'medium') badge-light-warning @else badge-light-danger @endif">
                                            {{ ucfirst($q['difficulty']) }}
                                        </span>
                                    @endif
                                    <span class="pp-q-marks-pill">
                                        {{ $q['marks'] }} {{ \Illuminate\Support\Str::plural('Mark', $q['marks']) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Question Body -->
                            <div class="pp-q-body">
                                <!-- Prompt & Description / Passage -->
                                <div class="pp-q-stem">
                                    <div class="pp-q-title">{!! nl2br(e($q['title'])) !!}</div>

                                    @if($q['has_inline_blanks'])
                                        <div class="pp-q-desc pp-student-only">{!! $q['inline_blanks_student_html'] !!}</div>
                                        <div class="pp-q-desc pp-key-only">{!! $q['inline_blanks_key_html'] !!}</div>
                                    @elseif($q['show_description'])
                                        <div class="pp-q-desc pp-rich-content">{!! $q['description_html'] !!}</div>
                                    @endif
                                </div>

                                <!-- Question Images -->
                                @if(!empty($q['images']))
                                    <div class="pp-q-images">
                                        @foreach($q['images'] as $imgUrl)
                                            <img src="{{ $imgUrl }}"
                                                class="pp-q-img"
                                                alt="Question {{ $q['number'] }} Image"
                                                data-zoom-src="{{ $imgUrl }}"
                                                @click="zoomedImage = $el.dataset.zoomSrc">
                                        @endforeach
                                    </div>
                                @endif

                                <!-- Answer Area by Question Type -->
                                @if(in_array($q['type'], ['single_choice_radio', 'multiple_choice'], true))
                                    @php $isMulti = $q['type'] === 'multiple_choice'; @endphp
                                    <div class="pp-options-list">
                                        @forelse($q['options'] as $opt)
                                            <div class="pp-option-row {{ $opt['is_correct'] ? 'is-correct' : '' }}">
                                                <span class="pp-opt-indicator {{ $isMulti ? 'is-checkbox' : 'is-radio' }}">
                                                    @if($opt['is_correct'])
                                                        <i class="feather icon-check pp-key-only" style="font-size: 11px;"></i>
                                                    @endif
                                                </span>
                                                <span class="pp-opt-letter">{{ $opt['letter'] }}.</span>
                                                @if($opt['image_url'])
                                                    <img src="{{ $opt['image_url'] }}"
                                                        class="pp-opt-img"
                                                        alt="Option {{ $opt['letter'] }}"
                                                        data-zoom-src="{{ $opt['image_url'] }}"
                                                        @click="zoomedImage = $el.dataset.zoomSrc">
                                                @endif
                                                <span class="pp-opt-text">{{ $opt['text'] !== '' ? $opt['text'] : '—' }}</span>
                                                @if($opt['is_correct'])
                                                    <span class="pp-opt-correct-badge pp-key-only">
                                                        <i class="feather icon-check"></i> Correct Answer
                                                    </span>
                                                @endif
                                            </div>
                                        @empty
                                            <div class="text-muted font-small-3 font-italic">No answer options configured for this question.</div>
                                        @endforelse
                                    </div>

                                @elseif($q['type'] === 'picture_choice')
                                    <div class="pp-picture-grid">
                                        @forelse($q['options'] as $opt)
                                            <div class="pp-picture-card {{ $opt['is_correct'] ? 'is-correct' : '' }}">
                                                <div class="d-flex align-items-center justify-content-between" style="gap: 8px;">
                                                    <div class="d-flex align-items-center" style="gap: 8px;">
                                                        <span class="pp-opt-indicator is-radio">
                                                            @if($opt['is_correct'])
                                                                <i class="feather icon-check pp-key-only" style="font-size: 11px;"></i>
                                                            @endif
                                                        </span>
                                                        <span class="pp-opt-letter">{{ $opt['letter'] }}.</span>
                                                        @if($opt['text'] !== '')
                                                            <span class="pp-opt-text">{{ $opt['text'] }}</span>
                                                        @endif
                                                    </div>
                                                    @if($opt['is_correct'])
                                                        <span class="pp-opt-correct-badge pp-key-only">
                                                            <i class="feather icon-check"></i> Correct
                                                        </span>
                                                    @endif
                                                </div>
                                                @if($opt['image_url'])
                                                    <div class="pp-picture-img-wrap">
                                                        <img src="{{ $opt['image_url'] }}"
                                                            alt="Option {{ $opt['letter'] }}"
                                                            data-zoom-src="{{ $opt['image_url'] }}"
                                                            @click="zoomedImage = $el.dataset.zoomSrc">
                                                    </div>
                                                @endif
                                            </div>
                                        @empty
                                            <div class="text-muted font-small-3 font-italic">No picture options configured for this question.</div>
                                        @endforelse
                                    </div>

                                @elseif($q['type'] === 'single_choice_dropdown')
                                    @if(!empty($q['options']))
                                        <div class="mb-75">
                                            <select class="form-control" style="max-width: 420px;">
                                                <option value="">-- Choose an option --</option>
                                                @foreach($q['options'] as $opt)
                                                    <option value="{{ $opt['id'] }}">{{ $opt['letter'] }}. {{ $opt['text'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="pp-options-list">
                                            @foreach($q['options'] as $opt)
                                                <div class="pp-option-row py-50 {{ $opt['is_correct'] ? 'is-correct' : '' }}">
                                                    <span class="pp-opt-letter">{{ $opt['letter'] }}.</span>
                                                    <span class="pp-opt-text">{{ $opt['text'] }}</span>
                                                    @if($opt['is_correct'])
                                                        <span class="pp-opt-correct-badge pp-key-only">
                                                            <i class="feather icon-check"></i> Correct Answer
                                                        </span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="text-muted font-small-3 font-italic">No dropdown options configured for this question.</div>
                                    @endif

                                @elseif($q['type'] === 'fill_in_the_blanks')
                                    @if(!$q['has_inline_blanks'])
                                        <div class="pp-input-placeholder-box pp-student-only">
                                            <i class="feather icon-edit-3 mr-50"></i> Student enters answer here...
                                        </div>
                                    @endif
                                    @if(!empty($q['blank_answers']))
                                        <div class="pp-key-box pp-key-only">
                                            <div class="font-weight-bold mb-50">
                                                <i class="feather icon-check-square mr-25"></i> Expected Blank Answers:
                                            </div>
                                            <div class="d-flex flex-wrap" style="gap: 6px;">
                                                @foreach($q['blank_answers'] as $bIdx => $bAns)
                                                    <span class="pp-answer-chip">
                                                        Blank {{ $bIdx + 1 }}: {{ $bAns }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                @elseif(in_array($q['type'], ['matching_drag_drop', 'matching_text'], true))
                                    @if(!empty($q['matching_pairs']))
                                        <!-- Student View: Targets + Pool -->
                                        <div class="pp-matching-grid pp-student-only">
                                            <div>
                                                <div class="font-small-2 font-weight-bold text-muted text-uppercase mb-50">Matching Prompts</div>
                                                @foreach($q['matching_pairs'] as $pair)
                                                    <div class="pp-match-row">
                                                        <span class="pp-match-left">{{ $pair['left'] }}</span>
                                                        <i class="feather icon-arrow-right text-primary"></i>
                                                        <span class="pp-match-target-placeholder">
                                                            {{ $q['type'] === 'matching_drag_drop' ? 'Drop match here' : 'Select match' }}
                                                        </span>
                                                    </div>
                                                @endforeach
                                            </div>
                                            <div>
                                                <div class="font-small-2 font-weight-bold text-muted text-uppercase mb-50">Available Choices</div>
                                                <div>
                                                    @foreach($q['matching_pool'] as $poolItem)
                                                        <span class="pp-pool-pill">{{ $poolItem }}</span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Answer Key View: Exact Correct Pairs -->
                                        <div class="pp-key-only">
                                            <div class="font-small-2 font-weight-bold text-success text-uppercase mb-50">Correct Matching Pairs</div>
                                            @foreach($q['matching_pairs'] as $pair)
                                                <div class="pp-match-row">
                                                    <span class="pp-match-left">{{ $pair['left'] }}</span>
                                                    <i class="feather icon-arrow-right text-success"></i>
                                                    <span class="pp-match-right-solution">{{ $pair['right'] }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="text-muted font-small-3 font-italic">No matching pairs configured.</div>
                                    @endif

                                @elseif($q['type'] === 'free_text')
                                    <div class="pp-input-placeholder-box" style="min-height: 92px;">
                                        <i class="feather icon-align-left mr-50"></i> Student writes essay / detailed response here...
                                    </div>
                                    @if($q['word_limit'])
                                        <div class="mt-50 font-small-2 text-muted font-weight-bold">
                                            Word Limit: Max {{ $q['word_limit'] }} words
                                        </div>
                                    @endif

                                @elseif($q['type'] === 'file_upload')
                                    <div class="pp-upload-preview-box">
                                        <i class="feather icon-upload-cloud font-large-1 d-block mb-50"></i>
                                        <div class="font-weight-bold">Student File Upload Area</div>
                                        <div class="font-small-2 mt-25">
                                            @if(!empty($q['allowed_file_types']))
                                                Allowed types: <strong>{{ strtoupper(implode(', ', $q['allowed_file_types'])) }}</strong>
                                            @else
                                                Allowed types: Any configured document/image
                                            @endif
                                            @if($q['max_file_size'])
                                                &bull; Max size: <strong>{{ $q['max_file_size'] }} MB</strong>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                <!-- Question Explanation (Answer Key Mode Only) -->
                                @if($q['has_explanation'])
                                    <div class="pp-explanation-box pp-key-only">
                                        <div class="pp-section-kicker mb-50">
                                            <i class="feather icon-info"></i>
                                            <span>Explanation</span>
                                        </div>
                                        @if(trim(strip_tags($q['explanation_html'])) !== '')
                                            <div class="pp-rich-content font-small-3">
                                                {!! $q['explanation_html'] !!}
                                            </div>
                                        @endif
                                        @if(!empty($q['explanation_images']))
                                            <div class="d-flex flex-wrap mt-75" style="gap: 8px;">
                                                @foreach($q['explanation_images'] as $expImgUrl)
                                                    <img src="{{ $expImgUrl }}"
                                                        class="pp-q-img"
                                                        style="max-height: 110px;"
                                                        alt="Explanation Image"
                                                        data-zoom-src="{{ $expImgUrl }}"
                                                        @click="zoomedImage = $el.dataset.zoomSrc">
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <!-- Step-by-Step Navigation Footer -->
                            <div class="pp-step-footer pp-no-print" x-show="viewMode === 'step'" style="display: none;">
                                <button type="button"
                                    class="btn btn-sm btn-outline-secondary font-weight-bold"
                                    x-bind:disabled="activeStep <= 1"
                                    @click="if (activeStep > 1) { activeStep--; scrollToTarget('ppPaperHeaderCard'); }">
                                    <i class="feather icon-arrow-left mr-25"></i> Previous Question
                                </button>
                                <span class="font-small-3 font-weight-bold text-muted">
                                    Question <span x-text="activeStep"></span> of {{ $questionCount }}
                                </span>
                                <button type="button"
                                    class="btn btn-sm btn-primary font-weight-bold"
                                    x-bind:disabled="activeStep >= totalQuestions"
                                    @click="if (activeStep < totalQuestions) { activeStep++; scrollToTarget('ppPaperHeaderCard'); }">
                                    Next Question <i class="feather icon-arrow-right ml-25"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            <!-- Right Sticky Question Navigator & Summary -->
            <aside class="pp-no-print">
                <div class="pp-nav-card">
                    <div class="d-flex align-items-center justify-content-between mb-50">
                        <h6 class="font-weight-bold mb-0">Paper Outline</h6>
                        <span class="badge badge-light-primary font-small-2">{{ $questionCount }} Qs</span>
                    </div>
                    <div class="font-small-2 text-muted mb-1">
                        Total: <strong>{{ $paperPreview['total_marks'] }} {{ \Illuminate\Support\Str::plural('Mark', $paperPreview['total_marks']) }}</strong>
                        @if($paperPreview['total_time'] > 0)
                            &bull; <strong>{{ $paperPreview['total_time'] }} mins</strong>
                        @endif
                    </div>

                    @if($questionCount > 0)
                        <div class="pp-nav-grid">
                            @foreach($previewQuestions as $q)
                                <button type="button"
                                    class="pp-nav-btn"
                                    x-bind:class="{ 'is-active': viewMode === 'step' && activeStep === {{ $q['number'] }} }"
                                    @click="if (viewMode === 'step') { activeStep = {{ $q['number'] }}; } else { scrollToTarget('pp-question-{{ $q['number'] }}'); }"
                                    title="Jump to Question {{ $q['number'] }} ({{ $q['type_label'] }})">
                                    {{ $q['number'] }}
                                </button>
                            @endforeach
                        </div>

                        @if(!empty($paperPreview['type_breakdown']))
                            <div class="border-top pt-1 mt-1">
                                <div class="font-small-2 font-weight-bold text-muted text-uppercase mb-50">Question Breakdown</div>
                                <div class="d-flex flex-column" style="gap: 5px;">
                                    @foreach($paperPreview['type_breakdown'] as $tb)
                                        <div class="d-flex justify-content-between align-items-center font-small-2">
                                            <span class="text-truncate mr-1">{{ $tb['label'] }}</span>
                                            <span class="badge badge-light-secondary font-weight-bold">{{ $tb['count'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <button type="button"
                            class="btn btn-sm btn-outline-primary btn-block font-weight-bold mt-1"
                            @click="scrollToTarget('ppPaperHeaderCard')">
                            <i class="feather icon-arrow-up mr-25"></i> Back to Top
                        </button>
                    @endif

                    @if($isModal)
                        <button type="button"
                            class="btn btn-sm btn-outline-secondary btn-block font-weight-bold mt-75"
                            wire:click="closePreview">
                            <i class="feather icon-edit-2 mr-25"></i> Return to Editor
                        </button>
                    @endif
                </div>
            </aside>
        </div>
    </div>

    <!-- Image Zoom Lightbox -->
    <div class="pp-lightbox-backdrop"
        x-show="zoomedImage !== null"
        style="display: none;"
        @click="zoomedImage = null">
        <img :src="zoomedImage" class="pp-lightbox-img" alt="Zoomed preview" @click.stop>
    </div>
</div>

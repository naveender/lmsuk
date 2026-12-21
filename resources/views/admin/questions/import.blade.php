@extends('layouts.app')

@section('title', 'Import Questions - Admin Panel')

@push('styles')
@include('admin.questions.partials.import-preview-styles')
@endpush

@section('content')
<!-- BEGIN: Content-->
<div class="app-content content">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper">
        <div class="content-header row">
            <div class="content-header-left col-md-9 col-12 mb-2">
                <div class="row breadcrumbs-top">
                    <div class="col-12">
                        <h2 class="content-header-title float-left mb-0 font-weight-bold">Import Questions</h2>
                        <div class="breadcrumb-wrapper col-12">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.questions.index') }}">Question Bank</a></li>
                                <li class="breadcrumb-item active">Import</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="content-body">
            <!-- Phase 1: Guide & Upload Section -->
            <div class="row" id="upload-section">
                <!-- Left panel: Guide & Upload -->
                <div class="col-lg-7 col-md-12">
                    <!-- Instruction Card -->
                    <div class="card import-card mb-2">
                        <div class="card-header bg-transparent border-0 pb-0">
                            <h4 class="card-title font-weight-bold">How to Import Questions</h4>
                        </div>
                        <div class="card-body">
                            <p class="card-text">
                                Follow these quick steps to upload, preview, edit, and import questions in bulk. Supported formats: <strong>CSV, DOCX (Templates 1, 2 &amp; 3)</strong>.
                            </p>

                            <div class="d-flex align-items-start mb-1">
                                <div class="bg-light-primary rounded p-1 mr-1 text-center" style="width: 40px; height: 40px; line-height: 20px;">
                                    <span class="font-weight-bold text-primary">1</span>
                                </div>
                                <div>
                                    <h5 class="font-weight-bold mb-0">Prepare Your Categories &amp; Template</h5>
                                    <p>For CSV, use our sample template. For DOCX, choose from paragraph-based with markers (Template 1), metadata tags (Template 2), or table-based (Template 3). Select a Subject/Topic from the dropdowns to categorize imported questions.</p>
                                    <div class="mb-1">
                                        <a href="{{ route('admin.questions.import-sample') }}" class="btn btn-outline-primary btn-sm mb-50 mr-50">
                                            <i class="feather icon-download mr-50"></i> Download Sample CSV Template
                                        </a>
                                        <a href="{{ route('admin.questions.import-sample-docx-1') }}" class="btn btn-outline-success btn-sm mb-50 mr-50">
                                            <i class="feather icon-download mr-50"></i> Download DOCX Template 1 (Markers)
                                        </a>
                                        <a href="{{ route('admin.questions.import-sample-docx-2') }}" class="btn btn-outline-info btn-sm mb-50 mr-50">
                                            <i class="feather icon-download mr-50"></i> Download DOCX Template 2 (Tags)
                                        </a>
                                        <a href="{{ route('admin.questions.import-sample-docx-3') }}" class="btn btn-outline-warning btn-sm mb-50">
                                            <i class="feather icon-download mr-50"></i> Download DOCX Template 3 (Table)
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-start mb-1">
                                <div class="bg-light-primary rounded p-1 mr-1 text-center" style="width: 40px; height: 40px; line-height: 20px;">
                                    <span class="font-weight-bold text-primary">2</span>
                                </div>
                                <div>
                                    <h5 class="font-weight-bold mb-0">Upload &amp; Preview Before Importing</h5>
                                    <p class="mb-0">Upload your CSV or DOCX file to inspect every parsed question, options, images, blanks, and answer keys on this page.</p>
                                </div>
                            </div>

                            <div class="d-flex align-items-start">
                                <div class="bg-light-primary rounded p-1 mr-1 text-center" style="width: 40px; height: 40px; line-height: 20px;">
                                    <span class="font-weight-bold text-primary">3</span>
                                </div>
                                <div>
                                    <h5 class="font-weight-bold mb-0">Edit Any Mistakes &amp; Start Import</h5>
                                    <p class="mb-0">Fix question text, options, correct answers, marks, categories, or exclude unwanted rows right in the preview before starting the chunked import.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- File Dropzone Card -->
                    <div class="card import-card" id="upload-card">
                        <div class="card-body">
                            <h4 class="card-title font-weight-bold mb-2">Upload File</h4>

                            <!-- Category Selection Dropdowns -->
                            <div class="row mb-3">
                                <div class="col-md-4 mb-1">
                                    <label class="form-label font-weight-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;" for="subject-select">Subject</label>
                                    <select class="form-control" id="subject-select" style="border-radius: 8px; border: 1px solid #d8d6de; padding: 8px 12px; height: auto;">
                                        <option value="">-- Select Subject (Optional for CSV) --</option>
                                        @foreach($subjects as $subject)
                                            <option value="{{ $subject->id }}">{{ $subject->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 mb-1">
                                    <label class="form-label font-weight-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;" for="topic-select">Topic</label>
                                    <select class="form-control" id="topic-select" style="border-radius: 8px; border: 1px solid #d8d6de; padding: 8px 12px; height: auto;" disabled>
                                        <option value="">-- Select Topic --</option>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-1">
                                    <label class="form-label font-weight-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;" for="subtopic-select">Subtopic</label>
                                    <select class="form-control" id="subtopic-select" style="border-radius: 8px; border: 1px solid #d8d6de; padding: 8px 12px; height: auto;" disabled>
                                        <option value="">-- Select Subtopic --</option>
                                    </select>
                                </div>
                            </div>

                            <div class="dropzone-container" id="dropzone">
                                <input type="file" id="csv-file-input" accept=".csv,.txt,.docx" class="d-none">
                                <div class="dropzone-icon">
                                    <i class="feather icon-upload-cloud"></i>
                                </div>
                                <h5 class="font-weight-bold">Drag and drop your CSV or DOCX file here</h5>
                                <p>or click to browse from your computer</p>
                                <div class="badge badge-light-secondary mt-1">Maximum file size: 10MB</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right panel: Supported Types Guide -->
                <div class="col-lg-5 col-md-12">
                    <div class="card import-card" id="guide-card">
                        <div class="card-header bg-transparent border-0 pb-0">
                            <h4 class="card-title font-weight-bold">Supported Types Reference</h4>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center pl-0 pr-0">
                                    <span>Single Choice (Radio/Dropdown)</span>
                                    <span class="badge badge-light-primary info-badge">single_choice_radio</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center pl-0 pr-0">
                                    <span>Multiple Choice MCQ</span>
                                    <span class="badge badge-light-primary info-badge">multiple_choice</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center pl-0 pr-0">
                                    <span>Fill in the Blanks</span>
                                    <span class="badge badge-light-primary info-badge">fill_in_the_blanks</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center pl-0 pr-0">
                                    <span>Matching Text / Drag Drop</span>
                                    <span class="badge badge-light-primary info-badge">matching_text</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center pl-0 pr-0">
                                    <span>Free Essay Text</span>
                                    <span class="badge badge-light-primary info-badge">free_text</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center pl-0 pr-0 border-bottom-0">
                                    <span>File Upload Assessment</span>
                                    <span class="badge badge-light-primary info-badge">file_upload</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Phase 2: Pre-Import Preview & Live Inline Editor Workspace -->
            <div class="d-none" id="preview-workspace">
                <!-- Top Studio Action & Summary Header -->
                <div class="imp-studio-bar">
                    <div>
                        <h4 class="imp-studio-title">
                            <i class="feather icon-eye"></i>
                            <span>Pre-Import Question Preview &amp; Editor</span>
                            <span class="imp-format-pill" id="preview-format-badge">CSV</span>
                        </h4>
                        <div class="imp-studio-sub">
                            <span class="font-weight-bold text-white" id="preview-file-name">questions.csv</span>
                            <span>&bull;</span>
                            <span id="preview-file-size">0 KB</span>
                            <span>&bull;</span>
                            <span>Review, edit questions or options below before starting import</span>
                        </div>
                    </div>

                    <div class="imp-stat-strip" id="studio-stats-strip">
                        <div class="imp-stat-chip" id="pv-chip-all" title="Show all parsed questions">
                            <span>Total</span>
                            <strong id="pv-stat-total">0</strong>
                        </div>
                        <div class="imp-stat-chip" title="Questions selected to import">
                            <span>Selected</span>
                            <strong id="pv-stat-included">0</strong>
                        </div>
                        <div class="imp-stat-chip is-success" id="pv-chip-ready" title="Filter ready questions">
                            <span>Ready</span>
                            <strong id="pv-stat-ready">0</strong>
                        </div>
                        <div class="imp-stat-chip is-error" id="pv-chip-errors" title="Filter questions with errors">
                            <span>Errors</span>
                            <strong id="pv-stat-errors">0</strong>
                        </div>
                        <div class="imp-stat-chip is-warning" id="pv-chip-warnings" title="Filter questions with notes/warnings">
                            <span>Notes</span>
                            <strong id="pv-stat-warnings">0</strong>
                        </div>
                        <div class="imp-stat-chip" id="pv-chip-excluded" title="Filter excluded questions">
                            <span>Excluded</span>
                            <strong id="pv-stat-excluded">0</strong>
                        </div>
                        <div class="imp-stat-chip" title="Total marks across selected questions">
                            <span>Marks</span>
                            <strong id="pv-stat-marks">0</strong>
                        </div>
                    </div>

                    <div class="imp-toolbar-actions">
                        <button type="button" class="imp-btn-ghost" id="btn-preview-cancel">
                            <i class="feather icon-upload"></i> Change File
                        </button>
                        <button type="button" class="imp-btn-ghost" id="btn-preview-add-question">
                            <i class="feather icon-plus"></i> Add Question
                        </button>
                        <button type="button" class="imp-btn-start" id="btn-preview-start-import">
                            <i class="feather icon-play"></i>
                            <span>Start Import (<span id="btn-start-import-count">0</span>)</span>
                        </button>
                    </div>
                </div>

                <!-- Global Category & View Controls Card -->
                <div class="imp-controls-card">
                    <!-- Row 1: Global Fallback Category -->
                    <div class="row align-items-end pb-1 mb-1 border-bottom">
                        <div class="col-lg-3 col-md-6 mb-50">
                            <label class="font-small-2 font-weight-bold text-uppercase mb-25" for="global-subject-select">Global Fallback Subject</label>
                            <select class="form-control form-control-sm" id="global-subject-select">
                                <option value="">-- Global Subject (Optional) --</option>
                                @foreach($subjects as $subject)
                                    <option value="{{ $subject->id }}">{{ $subject->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-50">
                            <label class="font-small-2 font-weight-bold text-uppercase mb-25" for="global-topic-select">Global Fallback Topic</label>
                            <select class="form-control form-control-sm" id="global-topic-select" disabled>
                                <option value="">-- Global Topic (Optional) --</option>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-50">
                            <label class="font-small-2 font-weight-bold text-uppercase mb-25" for="global-subtopic-select">Global Fallback Subtopic</label>
                            <select class="form-control form-control-sm" id="global-subtopic-select" disabled>
                                <option value="">-- Global Subtopic (Optional) --</option>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-50 d-flex align-items-center justify-content-lg-end" style="gap: 8px;">
                            <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" id="btn-apply-global-all" title="Override per-question categories with the global category above">
                                <i class="feather icon-globe mr-25"></i> Apply Global to All
                            </button>
                        </div>
                    </div>

                    <!-- Row 2: Search, Status Filter, View Mode & Batch Actions -->
                    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
                        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                            <input type="text" class="form-control form-control-sm" id="preview-search-input" style="width: 230px;" placeholder="Search questions, options, topics...">

                            <select class="form-control form-control-sm" id="preview-type-filter" style="width: 185px;">
                                <option value="">All Question Types</option>
                                @foreach(($questionTypes ?? \App\Models\Question::TYPES) as $typeKey => $typeLabel)
                                    <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                                @endforeach
                            </select>

                            <div class="imp-filter-pills">
                                <button type="button" class="imp-filter-pill is-active" data-filter="all">All</button>
                                <button type="button" class="imp-filter-pill" data-filter="ready">Ready</button>
                                <button type="button" class="imp-filter-pill" data-filter="issues">Needs Attention</button>
                                <button type="button" class="imp-filter-pill" data-filter="errors">Errors Only</button>
                                <button type="button" class="imp-filter-pill" data-filter="excluded">Excluded</button>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                            <!-- Perspective Toggle -->
                            <div class="imp-segmented" role="group" aria-label="Preview perspective">
                                <button type="button" class="imp-seg-btn imp-perspective-btn is-active" data-perspective="key">
                                    <i class="feather icon-check-square"></i> Answer Key
                                </button>
                                <button type="button" class="imp-seg-btn imp-perspective-btn" data-perspective="student">
                                    <i class="feather icon-user"></i> Student View
                                </button>
                            </div>

                            <!-- Display Mode Toggle -->
                            <div class="imp-segmented" role="group" aria-label="Display layout">
                                <button type="button" class="imp-seg-btn imp-display-mode-btn is-active" data-mode="detailed">
                                    <i class="feather icon-layout"></i> Preview Cards
                                </button>
                                <button type="button" class="imp-seg-btn imp-display-mode-btn" data-mode="compact">
                                    <i class="feather icon-list"></i> Compact List
                                </button>
                            </div>

                            <!-- Batch Dropdown -->
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="batchActionsMenu" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="feather icon-sliders mr-25"></i> Bulk Actions
                                </button>
                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="batchActionsMenu">
                                    <button class="dropdown-item" type="button" id="btn-include-all"><i class="feather icon-check-circle mr-50 text-success"></i> Include All Questions</button>
                                    <button class="dropdown-item" type="button" id="btn-exclude-all"><i class="feather icon-minus-circle mr-50 text-secondary"></i> Exclude All Questions</button>
                                    <button class="dropdown-item" type="button" id="btn-exclude-errors"><i class="feather icon-x-circle mr-50 text-danger"></i> Exclude Questions With Errors</button>
                                    <div class="dropdown-divider"></div>
                                    <button class="dropdown-item" type="button" id="btn-expand-all"><i class="feather icon-edit-3 mr-50 text-primary"></i> Expand All Editors (Current Filter)</button>
                                    <button class="dropdown-item" type="button" id="btn-collapse-all"><i class="feather icon-minimize-2 mr-50"></i> Collapse All Editors</button>
                                </div>
                            </div>

                            <select class="form-control form-control-sm" id="preview-page-size" style="width: 96px;" title="Questions per page">
                                <option value="20" selected>20 / page</option>
                                <option value="50">50 / page</option>
                                <option value="100">100 / page</option>
                                <option value="9999">Show All</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Dynamic Question Cards / Compact Table -->
                <div id="preview-questions-list"></div>

                <!-- Pagination Bar -->
                <div class="mt-1 mb-2" id="preview-pagination-bar"></div>
            </div>

            <!-- Phase 3: Import Execution Progress Card -->
            <div class="row justify-content-center d-none" id="progress-section">
                <div class="col-lg-8 col-md-10 col-12">
                    <div class="card import-card d-none" id="progress-card">
                        <div class="card-header bg-transparent border-0 pb-0">
                            <h4 class="card-title font-weight-bold">Import Status</h4>
                            <span class="badge badge-light-primary pulse-glow" id="status-badge">Ready</span>
                        </div>

                        <div class="card-body">
                            <div id="file-info" class="p-1 mb-2 rounded bg-light d-flex align-items-center">
                                <i class="feather icon-file text-primary font-large-1 mr-1"></i>
                                <div class="overflow-hidden">
                                    <h6 class="font-weight-bold mb-0 text-truncate" id="import-file-name">questions.csv</h6>
                                    <small id="import-file-size">0 KB</small>
                                </div>
                            </div>

                            <div class="progress-wrapper">
                                <div class="d-flex justify-content-between mb-50">
                                    <span class="font-weight-bold">Overall Progress</span>
                                    <span class="font-weight-bold text-primary" id="progress-percent">0%</span>
                                </div>
                                <div class="progress-bar-container">
                                    <div class="progress-bar-fill" id="progress-bar"></div>
                                </div>
                            </div>

                            <!-- Metrics Grid -->
                            <div class="row text-center mt-2">
                                <div class="col-4 border-right">
                                    <h4 class="font-weight-bold mb-0" id="stat-total">0</h4>
                                    <small>Total Questions</small>
                                </div>
                                <div class="col-4 border-right">
                                    <h4 class="font-weight-bold text-success mb-0" id="stat-success">0</h4>
                                    <small>Imported</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="font-weight-bold text-danger mb-0" id="stat-failed">0</h4>
                                    <small>Failed</small>
                                </div>
                            </div>

                            <!-- Controls -->
                            <div class="mt-3 text-center">
                                <button class="btn btn-primary btn-block btn-lg d-none" id="btn-start-import">
                                    <i class="feather icon-play mr-50"></i> Start Import
                                </button>
                                <button class="btn btn-warning btn-block btn-lg d-none" id="btn-retry-import">
                                    <i class="feather icon-refresh-cw mr-50"></i> Retry Remaining
                                </button>
                                <a href="{{ route('admin.questions.index') }}" class="btn btn-outline-secondary btn-block mt-1 d-none" id="btn-view-questions">
                                    <i class="feather icon-list mr-50"></i> Go to Question Bank
                                </a>
                                <button class="btn btn-outline-danger btn-block mt-1" id="btn-cancel">
                                    Cancel
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row for error/warning log console (Shown only when failures/warnings occur) -->
            <div class="row mt-2 d-none" id="log-card-row">
                <div class="col-12">
                    <div class="card import-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="card-title font-weight-bold text-danger">
                                <i class="feather icon-alert-circle mr-50"></i> Import Logs &amp; Errors
                            </h4>
                            <span class="badge badge-danger" id="log-errors-count">0 Errors</span>
                        </div>
                        <div class="card-body">
                            <p>Review any errors or warnings from the import below. Valid questions have still been saved.</p>
                            <div class="log-container" id="log-container">
                                <!-- Log rows dynamically injected -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Image Zoom Lightbox -->
<div class="imp-lightbox-backdrop d-none" id="imp-lightbox">
    <button type="button" class="imp-lightbox-close" id="imp-lightbox-close" aria-label="Close image zoom">&times;</button>
    <img src="" alt="Zoomed question media" id="imp-lightbox-img">
</div>
<!-- END: Content-->
@endsection

@push('scripts')
@include('admin.questions.partials.import-preview-scripts')
@endpush

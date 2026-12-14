@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" type="text/css" href="{{ asset('theme/app-assets/vendors/css/forms/select/select2.min.css') }}">
    <style>
        .select2-container {
            width: 100% !important;
        }

        .recipient-group-card {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 15px;
            background-color: #f8fafc;
            transition: all 0.2s ease-in-out;
        }

        .recipient-group-card:hover {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
    </style>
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
                            <h2 class="content-header-title float-left mb-0 font-weight-bold">
                                Edit Announcement
                            </h2>
                            <div class="breadcrumb-wrapper col-12">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                                    <li class="breadcrumb-item"><a
                                            href="{{ route('admin.announcements.index') }}">Announcements</a></li>
                                    <li class="breadcrumb-item">Edit</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="content-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form class="form form-horizontal" action="{{ route('admin.announcements.update', $announcement->id) }}"
                    method="POST" enctype="multipart/form-data" id="announcement-form">
                    @csrf
                    @method('PUT')
                    <div class="row match-height">
                        <!-- Left Panel: Announcement details -->
                        <div class="col-md-7 col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title"><i class="feather icon-edit-3"></i> Announcement Details</h4>
                                </div>
                                <div class="card-content">
                                    <div class="card-body">
                                        <div class="form-body">
                                            <div class="row">
                                                <div class="col-12">
                                                    <div class="form-group row">
                                                        <div class="col-md-3">
                                                            <span>Announcement Type <span
                                                                    class="text-danger">*</span></span>
                                                        </div>
                                                        <div class="col-md-9">
                                                            <select name="type" id="type" class="form-control" required>
                                                                <option value="1" {{ old('type', $announcement->type) == '1' ? 'selected' : '' }}>Text Only</option>
                                                                <option value="2" {{ old('type', $announcement->type) == '2' ? 'selected' : '' }}>Media Only</option>
                                                                <option value="3" {{ old('type', $announcement->type) == '3' ? 'selected' : '' }}>Text & Media</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <div class="form-group row">
                                                        <div class="col-md-3">
                                                            <span>Title <span class="text-danger">*</span></span>
                                                        </div>
                                                        <div class="col-md-9">
                                                            <input type="text" id="title" class="form-control" name="title"
                                                                value="{{ old('title', $announcement->title) }}"
                                                                placeholder="Announcement Title" required>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12" id="content-group">
                                                    <div class="form-group row">
                                                        <div class="col-md-3">
                                                            <span>Content</span>
                                                        </div>
                                                        <div class="col-md-9">
                                                            <textarea id="content" class="form-control" name="content"
                                                                rows="6"
                                                                placeholder="Announcement Content">{{ old('content', $announcement->content) }}</textarea>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12" id="media-group" style="display:none;">
                                                    <div class="form-group row">
                                                        <div class="col-md-3">
                                                            <span>Media (Image/PDF)</span>
                                                        </div>
                                                        <div class="col-md-9">
                                                            <input type="file" id="media" class="form-control" name="media"
                                                                accept="image/*,.pdf">
                                                            @if ($announcement->media)
                                                                <div class="mt-1">
                                                                    <a href="{{ asset('storage/' . $announcement->media) }}"
                                                                        target="_blank" id="current-media-link"
                                                                        data-filename="{{ basename($announcement->media) }}">View
                                                                        Current Media ({{ basename($announcement->media) }})</a>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12" id="description-group" style="display:none;">
                                                    <div class="form-group row">
                                                        <div class="col-md-3">
                                                            <span>Small Description</span>
                                                        </div>
                                                        <div class="col-md-9">
                                                            <textarea id="description" class="form-control"
                                                                name="description" rows="3"
                                                                placeholder="Small description here...">{{ old('description', $announcement->description) }}</textarea>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <div class="form-group row">
                                                        <div class="col-md-3">
                                                            <span>Academic Year <span class="text-danger">*</span></span>
                                                        </div>
                                                        <div class="col-md-9">
                                                            <select name="academic_year_id" id="academic_year_id"
                                                                class="form-control" required>
                                                                <option value="">--Select Academic Year--</option>
                                                                @foreach($academicYears as $year)
                                                                    <option value="{{ $year->id }}" {{ old('academic_year_id', $announcement->academic_year_id) == $year->id ? 'selected' : '' }}>{{ $year->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <div class="form-group row">
                                                        <div class="col-md-3">
                                                            <span>Priority <span class="text-danger">*</span></span>
                                                        </div>
                                                        <div class="col-md-9">
                                                            <select name="priority" id="priority" class="form-control"
                                                                required>
                                                                <option value="low" {{ old('priority', $announcement->priority) === 'low' ? 'selected' : '' }}>
                                                                    Low (Standard Ordering)</option>
                                                                <option value="medium" {{ old('priority', $announcement->priority) === 'medium' ? 'selected' : '' }}>Medium (Featured Ordering)</option>
                                                                <option value="high" {{ old('priority', $announcement->priority) === 'high' ? 'selected' : '' }}>
                                                                    High (Prominent Display & Alerts)</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <div class="form-group row">
                                                        <div class="col-md-3">
                                                            <span>Show From</span>
                                                        </div>
                                                        <div class="col-md-9">
                                                            <input type="datetime-local" name="show_from" id="show_from"
                                                                value="{{ old('show_from', $announcement->show_from ? $announcement->show_from->format('Y-m-d\TH:i') : '') }}"
                                                                class="form-control">
                                                            <small>Defines when the announcement becomes
                                                                visible. Leave blank for immediate visibility.</small>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <div class="form-group row">
                                                        <div class="col-md-3">
                                                            <span>Expire Date</span>
                                                        </div>
                                                        <div class="col-md-9">
                                                            <input type="datetime-local" name="expires_at" id="expires_at"
                                                                value="{{ old('expires_at', $announcement->expires_at ? $announcement->expires_at->format('Y-m-d\TH:i') : '') }}"
                                                                class="form-control">
                                                            <small>Defines when the announcement
                                                                automatically expires and is hidden.</small>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <div class="form-group row">
                                                        <div class="col-md-3">
                                                            <span>Publishing Status <span
                                                                    class="text-danger">*</span></span>
                                                        </div>
                                                        <div class="col-md-9">
                                                            <div class="custom-control custom-switch custom-control-inline">
                                                                <input type="checkbox" class="custom-control-input"
                                                                    id="is_draft" name="is_draft" {{ old('is_draft', $announcement->is_draft ? '1' : '0') == '1' ? 'checked' : '' }}>
                                                                <label class="font-weight-bold" for="is_draft"
                                                                    id="is_draft_label">Save as Draft</label>
                                                            </div>
                                                            <small class="d-block mt-50" id="is_draft_help">
                                                                Invisible to recipients until published.
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Panel: Recipient Targeting -->
                        <div class="col-md-5 col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title"><i class="feather icon-users"></i> Recipient Targeting</h4>
                                </div>
                                <div class="card-content">
                                    <div class="card-body">
                                        <p class="font-small-3">Choose one or more recipient groups. (Bypassed if
                                            saved as Draft, required if publishing immediately).</p>

                                        <!-- Active students checkbox -->
                                        <div class="recipient-group-card">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input"
                                                    id="target_all_active_students" name="target_all_active_students"
                                                    value="1" {{ old('target_all_active_students', in_array('all_active_students', $currentTargetTypes)) ? 'checked' : '' }}>
                                                <label class="custom-control-label font-weight-bold"
                                                    for="target_all_active_students">
                                                    All Students Active Within Last 12 Months
                                                </label>
                                            </div>
                                        </div>

                                        <!-- Tutors checkbox -->
                                        <div class="recipient-group-card">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="target_all_tutors"
                                                    name="target_all_tutors" value="1" {{ old('target_all_tutors', in_array('all_tutors', $currentTargetTypes)) ? 'checked' : '' }}>
                                                <label class="custom-control-label font-weight-bold"
                                                    for="target_all_tutors">
                                                    All Tutors
                                                </label>
                                            </div>
                                        </div>

                                        <!-- Class selector -->
                                        <div class="recipient-group-card">
                                            <label class="font-weight-bold text-dark">Specific Classes</label>
                                            <select class="form-control select2" name="target_classes[]" multiple
                                                id="target_classes">
                                                @foreach($classes as $class)
                                                    <option value="{{ $class->id }}" {{ is_array(old('target_classes', $currentClasses)) && in_array($class->id, old('target_classes', $currentClasses)) ? 'selected' : '' }}>
                                                        {{ $class->name }} ({{ $class->academic_year }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <!-- Year group selector -->
                                        <div class="recipient-group-card">
                                            <label class="font-weight-bold text-dark">Year Groups</label>
                                            <select class="form-control select2" name="target_year_groups[]" multiple
                                                id="target_year_groups">
                                                @foreach($yearGroups as $group)
                                                    <option value="{{ $group->id }}" {{ is_array(old('target_year_groups', $currentYearGroups)) && in_array($group->id, old('target_year_groups', $currentYearGroups)) ? 'selected' : '' }}>
                                                        {{ $group->title }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <!-- User selector -->
                                        <div class="recipient-group-card">
                                            <label class="font-weight-bold text-dark">Individual Users</label>
                                            <select class="form-control select2" name="target_users[]" multiple
                                                id="target_users">
                                                <optgroup label="Students">
                                                    @foreach($users->where('role', 'student') as $user)
                                                        <option value="{{ $user->id }}" {{ is_array(old('target_users', $currentUsers)) && in_array($user->id, old('target_users', $currentUsers)) ? 'selected' : '' }}>
                                                            {{ $user->name }} ({{ $user->email }})
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                                <optgroup label="Tutors">
                                                    @foreach($users->where('role', 'tutor') as $user)
                                                        <option value="{{ $user->id }}" {{ is_array(old('target_users', $currentUsers)) && in_array($user->id, old('target_users', $currentUsers)) ? 'selected' : '' }}>
                                                            {{ $user->name }} ({{ $user->email }})
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                                <optgroup label="Parents">
                                                    @foreach($users->where('role', 'parent') as $user)
                                                        <option value="{{ $user->id }}" {{ is_array(old('target_users', $currentUsers)) && in_array($user->id, old('target_users', $currentUsers)) ? 'selected' : '' }}>
                                                            {{ $user->name }} ({{ $user->email }})
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom panel actions -->
                        <div class="col-12 mt-1">
                            <div class="card">
                                <div class="card-body d-flex justify-content-between align-items-center">
                                    <div>
                                        <button type="submit" class="btn btn-primary mr-1">
                                            <i class="feather icon-save"></i> Update Announcement
                                        </button>
                                        <button type="button" class="btn btn-outline-info mr-1" id="preview-btn">
                                            <i class="feather icon-eye"></i> Live Preview
                                        </button>
                                        <a href="{{ route('admin.announcements.index') }}"
                                            class="btn btn-outline-warning">Cancel</a>
                                    </div>
                                    <div>
                                        <span id="validation-error" class="text-danger font-weight-bold"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- END: Content-->

    @include('admin.announcements.partials.preview-modal')
@endsection

@push('scripts')
    <script src="{{ asset('theme/app-assets/vendors/js/forms/select/select2.full.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Initialize Select2
            $('.select2').select2({
                placeholder: "Select targets...",
                allowClear: true
            });

            const typeSelect = document.getElementById('type');
            const contentGroup = document.getElementById('content-group');
            const mediaGroup = document.getElementById('media-group');
            const descriptionGroup = document.getElementById('description-group');

            function toggleFields() {
                const val = typeSelect.value;
                contentGroup.style.display = (val == 1 || val == 3) ? 'block' : 'none';
                mediaGroup.style.display = (val == 2 || val == 3) ? 'block' : 'none';
                descriptionGroup.style.display = (val == 3) ? 'block' : 'none';
            }

            typeSelect.addEventListener('change', toggleFields);
            toggleFields(); // Initial call (Preview modal events handled by partials.preview-modal)

            // Client-side Validation helper
            const form = document.getElementById('announcement-form');
            form.addEventListener('submit', function (e) {
                const isDraft = document.getElementById('is_draft').checked;
                const showFromVal = document.getElementById('show_from').value;
                const expiresVal = document.getElementById('expires_at').value;
                const errSpan = document.getElementById('validation-error');
                errSpan.textContent = '';

                // Date Check
                if (showFromVal && expiresVal) {
                    const showDate = new Date(showFromVal);
                    const expireDate = new Date(expiresVal);
                    if (expireDate <= showDate) {
                        e.preventDefault();
                        errSpan.textContent = 'Expiry Date must be greater than Show From Date.';
                        return;
                    }
                }

                // Target Check for published items
                if (!isDraft) {
                    const activeCheck = document.getElementById('target_all_active_students').checked;
                    const tutorsCheck = document.getElementById('target_all_tutors').checked;
                    const classesCount = $('#target_classes').val().length;
                    const groupsCount = $('#target_year_groups').val().length;
                    const usersCount = $('#target_users').val().length;

                    if (!activeCheck && !tutorsCheck && classesCount === 0 && groupsCount === 0 && usersCount === 0) {
                        e.preventDefault();
                        errSpan.textContent = 'Please select at least one recipient targeting group before publishing.';
                    }
                }
            });

            // Draft Switch dynamic label text
            const isDraftCheckbox = document.getElementById('is_draft');
            const isDraftLabel = document.getElementById('is_draft_label');
            const isDraftHelp = document.getElementById('is_draft_help');

            function updateDraftToggleText() {
                if (isDraftCheckbox.checked) {
                    isDraftLabel.innerHTML = '<span class="text-warning"><i class="feather icon-edit-2"></i> Save as Draft</span>';
                    isDraftHelp.textContent = 'Announcement will be saved as draft and hidden from all recipients.';
                } else {
                    isDraftLabel.innerHTML = '<span class="text-success"><i class="feather icon-send"></i> Publish Immediately</span>';
                    isDraftHelp.textContent = 'Announcement will be visible to targeted recipients starting from the "Show From" date.';
                }
            }

            isDraftCheckbox.addEventListener('change', updateDraftToggleText);
            updateDraftToggleText(); // Initial call
        });
    </script>
@endpush
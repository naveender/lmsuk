@php
    $assignedCourseId = $assignedCourseId ?? '';
    $assignedWeekId = $assignedWeekId ?? '';
    $weeks = $weeks ?? collect();
    $useFormFieldNames = $useFormFieldNames ?? false;
    $isInitiallyAssigned = ! empty($assignedCourseId);
    $initialWeekMode = ($isInitiallyAssigned && empty($assignedWeekId) && count($weeks) === 0) ? 'new' : 'existing';
@endphp

@push('styles')
    <style>
        /* Course & Weekly Scheduling Section */
        .cms-scheduling-shell {
            background: #ffffff;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 20px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        }

        .cms-scheduling-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .cms-scheduling-title-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .cms-scheduling-icon {
            width: 42px;
            height: 42px;
            border-radius: 11px;
            background: rgba(36, 119, 249, 0.1);
            color: #2477F9;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            flex-shrink: 0;
        }

        .cms-scheduling-heading {
            font-size: 15.5px;
            font-weight: 700;
            color: #0F172A;
            margin: 0;
            line-height: 1.3;
        }

        .cms-scheduling-sub {
            font-size: 12.5px;
            color: #64748B;
            margin: 2px 0 0;
        }

        .cms-scheduling-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.01em;
            background: #F1F5F9;
            color: #475569;
            border: 1px solid #E2E8F0;
            white-space: nowrap;
            transition: all 0.2s ease;
        }

        .cms-scheduling-status-pill.is-scheduled {
            background: rgba(36, 119, 249, 0.1);
            color: #063080;
            border-color: rgba(36, 119, 249, 0.3);
        }

        .cms-scheduling-status-pill .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #94A3B8;
        }

        .cms-scheduling-status-pill.is-scheduled .status-dot {
            background: #2477F9;
        }

        /* Destination Mode Cards */
        .scheduling-mode-selector {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 0;
        }

        @media (max-width: 576px) {
            .scheduling-mode-selector {
                grid-template-columns: 1fr;
            }
        }

        .scheduling-mode-card {
            position: relative;
            width: 100%;
            display: flex;
            align-items: center;
            gap: 13px;
            text-align: left;
            border: 1.5px solid #E2E8F0;
            border-radius: 12px;
            padding: 15px 40px 15px 16px;
            background: #F8FAFC;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .scheduling-mode-card:hover {
            border-color: #93C5FD;
            background: #FFFFFF;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.05);
        }

        .scheduling-mode-card:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(36, 119, 249, 0.16);
        }

        .scheduling-mode-card.active {
            border-color: #2477F9;
            background: #FFFFFF;
            box-shadow: 0 8px 20px rgba(36, 119, 249, 0.12);
        }

        .scheduling-mode-card .mode-icon-box {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: #E2E8F0;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }

        .scheduling-mode-card.active .mode-icon-box {
            background: linear-gradient(135deg, #063080 0%, #2477F9 100%);
            color: #FFFFFF;
        }

        .scheduling-mode-card .mode-text {
            min-width: 0;
            flex: 1;
        }

        .scheduling-mode-card .mode-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #1E293B;
            line-height: 1.3;
        }

        .scheduling-mode-card.active .mode-title {
            color: #063080;
        }

        .scheduling-mode-card .mode-desc {
            font-size: 12px;
            color: #64748B;
            margin-top: 2px;
            line-height: 1.35;
        }

        .scheduling-mode-card .mode-check {
            position: absolute;
            top: 12px;
            right: 12px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            border: 1.5px solid #CBD5E1;
            background: #FFFFFF;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            transition: all 0.2s ease;
        }

        .scheduling-mode-card .mode-check i {
            opacity: 0;
            font-size: 11px;
        }

        .scheduling-mode-card.active .mode-check {
            background: #2477F9;
            border-color: #2477F9;
        }

        .scheduling-mode-card.active .mode-check i {
            opacity: 1;
        }

        /* Schedule to Course Panel */
        .scheduling-card-body {
            margin-top: 18px;
            border: 1px solid #DBEAFE;
            border-left: 4px solid #2477F9;
            border-radius: 12px;
            background: #F8FAFC;
            padding: 18px;
        }

        .schedule-panel-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 14px;
        }

        .schedule-panel-heading {
            font-size: 13.5px;
            font-weight: 700;
            color: #063080;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .schedule-step-pill {
            font-size: 11px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 999px;
            background: #DBEAFE;
            color: #1D4ED8;
        }

        .scheduling-step-block {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 14px;
        }

        .scheduling-step-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 12px;
        }

        .scheduling-step-label {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            font-size: 13.5px;
            font-weight: 700;
            color: #0F172A;
            margin: 0;
        }

        .scheduling-step-num {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: rgba(36, 119, 249, 0.12);
            color: #2477F9;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Segmented Switch Bar */
        .scheduling-segmented {
            display: inline-flex;
            align-items: center;
            background: #F1F5F9;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 3px;
            gap: 4px;
        }

        .scheduling-seg-btn {
            border: none;
            background: transparent;
            color: #475569;
            font-size: 12px;
            font-weight: 600;
            padding: 5px 11px;
            border-radius: 6px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.16s ease;
            white-space: nowrap;
        }

        .scheduling-seg-btn:hover:not(:disabled) {
            color: #0F172A;
        }

        .scheduling-seg-btn.active {
            background: #FFFFFF;
            color: #063080;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
        }

        .scheduling-seg-btn:disabled {
            opacity: 0.48;
            cursor: not-allowed;
        }

        .scheduling-field-hint {
            font-size: 11.5px;
            color: #64748B;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .scheduling-inline-callout {
            display: none;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            margin-bottom: 12px;
            border-radius: 8px;
            background: #FEF3C7;
            border: 1px solid #FDE68A;
            color: #92400E;
            font-size: 12px;
            font-weight: 600;
        }

        .scheduling-summary-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            padding: 11px 14px;
            border-radius: 9px;
            background: rgba(36, 119, 249, 0.06);
            border: 1px dashed rgba(36, 119, 249, 0.35);
            font-size: 12.5px;
            color: #1E293B;
        }

        .scheduling-summary-banner .summary-target {
            font-weight: 700;
            color: #063080;
        }

        /* Dark Mode Support */
        body.dark-layout .cms-scheduling-shell {
            background: #1E293B;
            border-color: #334155;
        }

        body.dark-layout .cms-scheduling-heading,
        body.dark-layout .scheduling-mode-card .mode-title,
        body.dark-layout .scheduling-step-label {
            color: #F1F5F9;
        }

        body.dark-layout .cms-scheduling-sub,
        body.dark-layout .scheduling-mode-card .mode-desc,
        body.dark-layout .scheduling-field-hint {
            color: #94A3B8;
        }

        body.dark-layout .cms-scheduling-status-pill {
            background: #0F172A;
            border-color: #334155;
            color: #CBD5E1;
        }

        body.dark-layout .cms-scheduling-status-pill.is-scheduled {
            background: rgba(59, 130, 246, 0.18);
            border-color: rgba(96, 165, 250, 0.45);
            color: #93C5FD;
        }

        body.dark-layout .scheduling-mode-card {
            background: #0F172A;
            border-color: #334155;
        }

        body.dark-layout .scheduling-mode-card:hover,
        body.dark-layout .scheduling-mode-card.active {
            background: #172554;
            border-color: #3B82F6;
        }

        body.dark-layout .scheduling-mode-card.active .mode-title {
            color: #DBEAFE;
        }

        body.dark-layout .scheduling-mode-card .mode-icon-box {
            background: #1E293B;
            color: #94A3B8;
        }

        body.dark-layout .scheduling-card-body {
            background: #0F172A;
            border-color: #334155;
            border-left-color: #3B82F6;
        }

        body.dark-layout .schedule-panel-heading {
            color: #93C5FD;
        }

        body.dark-layout .scheduling-step-block {
            background: #1E293B;
            border-color: #334155;
        }

        body.dark-layout .scheduling-segmented {
            background: #0F172A;
            border-color: #334155;
        }

        body.dark-layout .scheduling-seg-btn {
            color: #94A3B8;
        }

        body.dark-layout .scheduling-seg-btn.active {
            background: #334155;
            color: #F8FAFC;
        }

        body.dark-layout .scheduling-summary-banner {
            background: rgba(59, 130, 246, 0.12);
            border-color: rgba(96, 165, 250, 0.35);
            color: #E2E8F0;
        }

        body.dark-layout .scheduling-summary-banner .summary-target {
            color: #93C5FD;
        }
    </style>
@endpush

<div class="cms-scheduling-shell" id="courseSchedulingShell">
    <!-- Section Header -->
    <div class="cms-scheduling-header">
        <div class="cms-scheduling-title-wrap">
            <div class="cms-scheduling-icon">
                <i class="feather icon-calendar"></i>
            </div>
            <div>
                <h5 class="cms-scheduling-heading">Course &amp; Weekly Scheduling</h5>
                <p class="cms-scheduling-sub">Keep this media asset in the general repository or schedule it directly into a course week.</p>
            </div>
        </div>
        <span class="cms-scheduling-status-pill {{ $isInitiallyAssigned ? 'is-scheduled' : '' }}" id="schedulingHeaderBadge">
            <span class="status-dot"></span>
            <span id="schedulingHeaderBadgeText">{{ $isInitiallyAssigned ? 'Schedule Active' : 'Repository Only' }}</span>
        </span>
    </div>

    <!-- Destination Selector Cards -->
    <div class="scheduling-mode-selector" role="radiogroup" aria-label="Course scheduling mode">
        <button type="button"
            class="scheduling-mode-card {{ ! $isInitiallyAssigned ? 'active' : '' }}"
            id="mode_card_unassigned"
            aria-pressed="{{ ! $isInitiallyAssigned ? 'true' : 'false' }}">
            <span class="mode-icon-box"><i class="feather icon-folder"></i></span>
            <span class="mode-text">
                <span class="mode-title d-block">General Video File</span>
                <span class="mode-desc d-block">Unassigned asset in Media Library</span>
            </span>
            <span class="mode-check" aria-hidden="true"><i class="feather icon-check"></i></span>
        </button>

        <button type="button"
            class="scheduling-mode-card {{ $isInitiallyAssigned ? 'active' : '' }}"
            id="mode_card_assigned"
            aria-pressed="{{ $isInitiallyAssigned ? 'true' : 'false' }}">
            <span class="mode-icon-box"><i class="feather icon-award"></i></span>
            <span class="mode-text">
                <span class="mode-title d-block">Schedule to Course</span>
                <span class="mode-desc d-block">Link directly to a Course &amp; Week timeline</span>
            </span>
            <span class="mode-check" aria-hidden="true"><i class="feather icon-check"></i></span>
        </button>
    </div>

    <!-- Hidden checkbox managed programmatically -->
    <input type="checkbox" id="assign_to_course_switch" class="d-none" {{ $isInitiallyAssigned ? 'checked' : '' }}>

    <!-- Schedule to Course Workflow Drawer -->
    <div id="courseAssignmentSection" class="scheduling-card-body" style="display: {{ $isInitiallyAssigned ? 'block' : 'none' }};">
        <div class="schedule-panel-banner">
            <span class="schedule-panel-heading">
                <i class="feather icon-layers"></i>
                <span>Schedule to Course Configuration</span>
            </span>
            <span class="schedule-step-pill">Course &amp; Week Timeline</span>
        </div>

        <input type="checkbox"
            @if($useFormFieldNames) name="create_new_course" value="1" @endif
            id="create_new_course_switch"
            class="d-none">

        <!-- Step 1: Target Course -->
        <div class="scheduling-step-block">
            <div class="scheduling-step-header">
                <label class="scheduling-step-label">
                    <span class="scheduling-step-num">1</span>
                    <span>Target Course</span>
                </label>
                <div class="scheduling-segmented" role="tablist" aria-label="Course selection mode">
                    <button type="button" class="scheduling-seg-btn active" id="btn_select_existing_course">
                        <i class="feather icon-list"></i>
                        <span>Existing Course</span>
                    </button>
                    <button type="button" class="scheduling-seg-btn" id="btn_create_new_course">
                        <i class="feather icon-plus"></i>
                        <span>New Course</span>
                    </button>
                </div>
            </div>

            <!-- Select Existing Course Input Group -->
            <div class="form-group mb-0" id="group_existing_course">
                <label for="assignment_course_id" class="font-weight-bold font-small-3">
                    Select Target Course <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text"><i class="feather icon-book"></i></span>
                    </div>
                    <select @if($useFormFieldNames) name="course_id" @endif id="assignment_course_id" class="form-control">
                        <option value="">-- Choose a Course --</option>
                        @foreach($courses as $course)
                            @php
                                $weekCount = $course->weeks->count();
                            @endphp
                            <option value="{{ $course->id }}" {{ (string) $assignedCourseId === (string) $course->id ? 'selected' : '' }}>
                                {{ $course->name }} ({{ $weekCount }} {{ \Illuminate\Support\Str::plural('week', $weekCount) }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Create New Course Input Group -->
            <div class="form-group mb-0" id="group_new_course" style="display: none;">
                <label for="assignment_new_course_name" class="font-weight-bold font-small-3">
                    New Course Name <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text"><i class="feather icon-edit-1"></i></span>
                    </div>
                    <input type="text"
                        @if($useFormFieldNames) name="new_course_name" @endif
                        id="assignment_new_course_name"
                        class="form-control"
                        placeholder="e.g. Year 5 Mathematics Advanced">
                </div>
                <div class="scheduling-field-hint">
                    <i class="feather icon-info"></i>
                    <span>A new active course will be created and linked when saved.</span>
                </div>
            </div>
        </div>

        <!-- Step 2: Weekly Timeline -->
        <div class="scheduling-step-block">
            <div class="scheduling-step-header">
                <label class="scheduling-step-label">
                    <span class="scheduling-step-num">2</span>
                    <span>Weekly Schedule</span>
                </label>
                <div class="scheduling-segmented" role="tablist" aria-label="Week selection mode">
                    <button type="button" class="scheduling-seg-btn {{ $initialWeekMode === 'existing' ? 'active' : '' }}" id="btn_select_existing_week">
                        <i class="feather icon-calendar"></i>
                        <span>Existing Week</span>
                    </button>
                    <button type="button" class="scheduling-seg-btn {{ $initialWeekMode === 'new' ? 'active' : '' }}" id="btn_create_new_week">
                        <i class="feather icon-plus-circle"></i>
                        <span>Schedule New Week</span>
                    </button>
                </div>
            </div>

            <!-- Hidden dropdown selector kept enabled so form submission always submits week_mode -->
            <select @if($useFormFieldNames) name="week_mode" @endif id="assignment_week_mode" class="d-none">
                <option value="existing" {{ $initialWeekMode === 'existing' ? 'selected' : '' }}>existing</option>
                <option value="new" {{ $initialWeekMode === 'new' ? 'selected' : '' }}>new</option>
            </select>

            <div class="scheduling-inline-callout" id="schedulingNoWeeksNotice">
                <i class="feather icon-info"></i>
                <span id="schedulingNoWeeksNoticeText">No weeks exist for this course yet — define its first scheduled week below.</span>
            </div>

            <!-- Select Existing Week Input Group -->
            <div class="form-group mb-0" id="group_existing_week" style="display: {{ $initialWeekMode === 'existing' ? 'block' : 'none' }};">
                <label for="assignment_selected_week_id" class="font-weight-bold font-small-3">
                    Select Scheduled Week <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text"><i class="feather icon-clock"></i></span>
                    </div>
                    <select @if($useFormFieldNames) name="selected_week_id" @endif id="assignment_selected_week_id" class="form-control">
                        <option value="">-- Select Week --</option>
                        @foreach($weeks as $w)
                            <option value="{{ $w->id }}" {{ (string) $assignedWeekId === (string) $w->id ? 'selected' : '' }}>
                                {{ $w->name }}{{ $w->due_date ? ' (Due: ' . \Carbon\Carbon::parse($w->due_date)->format('d M Y') . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Create New Week Input Group -->
            <div id="group_new_week" style="display: {{ $initialWeekMode === 'new' ? 'block' : 'none' }};">
                <div class="row">
                    <div class="col-md-7 col-12">
                        <div class="form-group mb-md-0">
                            <label for="assignment_new_week_name" class="font-weight-bold font-small-3">
                                New Week Title <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="feather icon-folder"></i></span>
                                </div>
                                <input type="text"
                                    @if($useFormFieldNames) name="new_week_name" @endif
                                    id="assignment_new_week_name"
                                    class="form-control"
                                    placeholder="e.g. Week 15 - Geometry Concepts">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-5 col-12">
                        <div class="form-group mb-0">
                            <label for="assignment_new_week_due_date" class="font-weight-bold font-small-3">
                                Due Date <span class="font-weight-normal text-muted">(Optional)</span>
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="feather icon-calendar"></i></span>
                                </div>
                                <input type="date"
                                    @if($useFormFieldNames) name="new_week_due_date" @endif
                                    id="assignment_new_week_due_date"
                                    class="form-control">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Destination Summary -->
        <div class="scheduling-summary-banner" id="schedulingSummaryBanner">
            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                <i class="feather icon-check-circle text-primary"></i>
                <span id="schedulingSummaryText">Select a course and week above to complete scheduling.</span>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const assignSwitch = document.getElementById('assign_to_course_switch');
            const courseAssignmentSection = document.getElementById('courseAssignmentSection');
            const newCourseSwitch = document.getElementById('create_new_course_switch');
            const groupExistingCourse = document.getElementById('group_existing_course');
            const groupNewCourse = document.getElementById('group_new_course');
            const weekModeSelect = document.getElementById('assignment_week_mode');
            const groupExistingWeek = document.getElementById('group_existing_week');
            const groupNewWeek = document.getElementById('group_new_week');
            const courseSelect = document.getElementById('assignment_course_id');
            const weekSelect = document.getElementById('assignment_selected_week_id');
            const newCourseInput = document.getElementById('assignment_new_course_name');
            const newWeekNameInput = document.getElementById('assignment_new_week_name');
            const newWeekDateInput = document.getElementById('assignment_new_week_due_date');

            const modeCardUnassigned = document.getElementById('mode_card_unassigned');
            const modeCardAssigned = document.getElementById('mode_card_assigned');
            const btnSelectExistingCourse = document.getElementById('btn_select_existing_course');
            const btnCreateNewCourse = document.getElementById('btn_create_new_course');
            const btnSelectExistingWeek = document.getElementById('btn_select_existing_week');
            const btnCreateNewWeek = document.getElementById('btn_create_new_week');
            const headerBadge = document.getElementById('schedulingHeaderBadge');
            const headerBadgeText = document.getElementById('schedulingHeaderBadgeText');
            const noWeeksNotice = document.getElementById('schedulingNoWeeksNotice');
            const noWeeksNoticeText = document.getElementById('schedulingNoWeeksNoticeText');
            const summaryTextEl = document.getElementById('schedulingSummaryText');

            const courseWeeksMap = @json($courses->mapWithKeys(fn($c) => [$c->id => $c->weeks]));
            const courseNamesMap = @json($courses->mapWithKeys(fn($c) => [$c->id => $c->name]));

            function escapeSchedulingHtml(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function formatDueLabel(rawDate) {
                if (!rawDate) return '';
                const parsed = new Date(rawDate);
                if (isNaN(parsed.getTime())) return rawDate;
                return parsed.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
            }

            function setWeekMode(mode) {
                const creatingNewCourse = newCourseSwitch.checked;
                const selectedCourseId = courseSelect.value;
                const existingWeeks = (selectedCourseId && courseWeeksMap[selectedCourseId]) ? courseWeeksMap[selectedCourseId] : [];
                const canUseExistingWeek = !creatingNewCourse && (!selectedCourseId || existingWeeks.length > 0);

                if (!canUseExistingWeek) {
                    mode = 'new';
                }

                btnSelectExistingWeek.disabled = creatingNewCourse || (Boolean(selectedCourseId) && existingWeeks.length === 0);
                weekModeSelect.value = mode;

                if (mode === 'existing') {
                    btnSelectExistingWeek.classList.add('active');
                    btnCreateNewWeek.classList.remove('active');
                    groupExistingWeek.style.display = 'block';
                    groupNewWeek.style.display = 'none';
                } else {
                    btnCreateNewWeek.classList.add('active');
                    btnSelectExistingWeek.classList.remove('active');
                    groupExistingWeek.style.display = 'none';
                    groupNewWeek.style.display = 'block';
                }

                if (creatingNewCourse) {
                    noWeeksNoticeText.textContent = 'Creating a new course requires defining its initial scheduled week below.';
                    noWeeksNotice.style.display = 'flex';
                } else if (selectedCourseId && existingWeeks.length === 0) {
                    noWeeksNoticeText.textContent = 'This course has no scheduled weeks yet — create the first week below.';
                    noWeeksNotice.style.display = 'flex';
                } else {
                    noWeeksNotice.style.display = 'none';
                }

                updateScheduleSummary();
            }

            function setCourseMode(isCreateNew) {
                newCourseSwitch.checked = isCreateNew;
                if (isCreateNew) {
                    btnCreateNewCourse.classList.add('active');
                    btnSelectExistingCourse.classList.remove('active');
                    groupExistingCourse.style.display = 'none';
                    groupNewCourse.style.display = 'block';
                    setWeekMode('new');
                } else {
                    btnSelectExistingCourse.classList.add('active');
                    btnCreateNewCourse.classList.remove('active');
                    groupExistingCourse.style.display = 'block';
                    groupNewCourse.style.display = 'none';

                    const selectedCourseId = courseSelect.value;
                    const existingWeeks = (selectedCourseId && courseWeeksMap[selectedCourseId]) ? courseWeeksMap[selectedCourseId] : [];
                    setWeekMode(selectedCourseId && existingWeeks.length === 0 ? 'new' : 'existing');
                }
                updateScheduleSummary();
            }

            function setAssignEnabled(enabled) {
                assignSwitch.checked = enabled;
                courseAssignmentSection.style.display = enabled ? 'block' : 'none';

                modeCardAssigned.classList.toggle('active', enabled);
                modeCardAssigned.setAttribute('aria-pressed', enabled ? 'true' : 'false');
                modeCardUnassigned.classList.toggle('active', !enabled);
                modeCardUnassigned.setAttribute('aria-pressed', !enabled ? 'true' : 'false');

                if (headerBadge && headerBadgeText) {
                    headerBadge.classList.toggle('is-scheduled', enabled);
                    headerBadgeText.textContent = enabled ? 'Schedule Active' : 'Repository Only';
                }

                updateScheduleSummary();
            }

            function populateWeeksForCourse(courseId, preselectWeekId = null) {
                weekSelect.innerHTML = '<option value="">-- Select Week --</option>';

                const weeks = (courseId && courseWeeksMap[courseId]) ? courseWeeksMap[courseId] : [];
                weeks.forEach(w => {
                    const opt = document.createElement('option');
                    opt.value = w.id;
                    const due = w.due_date ? ' (Due: ' + formatDueLabel(w.due_date) + ')' : '';
                    opt.textContent = w.name + due;
                    if (preselectWeekId && String(preselectWeekId) === String(w.id)) {
                        opt.selected = true;
                    }
                    weekSelect.appendChild(opt);
                });

                if (courseId && weeks.length === 0) {
                    setWeekMode('new');
                } else if (!newCourseSwitch.checked) {
                    setWeekMode('existing');
                }
            }

            function updateScheduleSummary() {
                if (!summaryTextEl) return;

                if (!assignSwitch.checked) {
                    summaryTextEl.textContent = 'This media file will be stored as a general repository asset.';
                    return;
                }

                const courseLabel = newCourseSwitch.checked
                    ? (newCourseInput.value.trim() ? newCourseInput.value.trim() + ' (New Course)' : '')
                    : (courseSelect.value ? (courseNamesMap[courseSelect.value] || courseSelect.options[courseSelect.selectedIndex]?.text || '') : '');

                let weekLabel = '';
                if (weekModeSelect.value === 'new') {
                    const wName = newWeekNameInput.value.trim();
                    if (wName) {
                        const dueStr = newWeekDateInput.value ? ' · Due ' + formatDueLabel(newWeekDateInput.value) : '';
                        weekLabel = wName + dueStr + ' (New Week)';
                    }
                } else if (weekSelect.value) {
                    weekLabel = weekSelect.options[weekSelect.selectedIndex]?.text || '';
                }

                if (courseLabel && weekLabel) {
                    summaryTextEl.innerHTML = 'Destination: <span class="summary-target">' + escapeSchedulingHtml(courseLabel) + '</span> &rarr; <span class="summary-target">' + escapeSchedulingHtml(weekLabel) + '</span>';
                } else if (courseLabel) {
                    summaryTextEl.innerHTML = 'Target course: <span class="summary-target">' + escapeSchedulingHtml(courseLabel) + '</span> &mdash; now choose or create a week.';
                } else {
                    summaryTextEl.textContent = 'Select or enter a target course and week above to complete scheduling.';
                }
            }

            modeCardUnassigned.addEventListener('click', () => setAssignEnabled(false));
            modeCardAssigned.addEventListener('click', () => setAssignEnabled(true));

            btnSelectExistingCourse.addEventListener('click', () => setCourseMode(false));
            btnCreateNewCourse.addEventListener('click', () => setCourseMode(true));

            btnSelectExistingWeek.addEventListener('click', () => {
                if (!btnSelectExistingWeek.disabled) {
                    setWeekMode('existing');
                }
            });
            btnCreateNewWeek.addEventListener('click', () => setWeekMode('new'));

            courseSelect.addEventListener('change', function () {
                populateWeeksForCourse(this.value);
                updateScheduleSummary();
            });

            [weekSelect, newCourseInput, newWeekNameInput, newWeekDateInput].forEach(el => {
                if (el) {
                    el.addEventListener('input', updateScheduleSummary);
                    el.addEventListener('change', updateScheduleSummary);
                }
            });

            // Initialize initial UI state cleanly
            if (courseSelect.value) {
                populateWeeksForCourse(courseSelect.value, @json($assignedWeekId ?: null));
            }
            setAssignEnabled(assignSwitch.checked);
            if (!newCourseSwitch.checked && weekModeSelect.value === 'new') {
                setWeekMode('new');
            }
            updateScheduleSummary();
        });
    </script>
@endpush

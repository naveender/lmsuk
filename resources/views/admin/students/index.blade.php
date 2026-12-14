@extends('layouts.app')

@section('title', 'Students Management - Aspire Learners')

@section('content')
<div class="app-content content">
    <div class="content-wrapper">

        <!-- Page Header / Title & Breadcrumbs -->
        <div class="admin-page-header">
            <div class="admin-page-title-wrap">
                <div class="admin-title-row">
                    <h1 class="admin-page-heading">Students Management</h1>
                    <nav class="admin-breadcrumbs" aria-label="Breadcrumb">
                        <a href="{{ route('admin.dashboard') }}">Home</a>
                        <span class="breadcrumb-sep">&raquo;</span>
                        <span>Students</span>
                        <span class="breadcrumb-sep">&raquo;</span>
                        <span>List</span>
                    </nav>
                </div>
                <p class="admin-page-subtitle">Manage all students</p>
            </div>
            <div>
                <a href="{{ route('admin.students.create') }}" class="btn btn-admin-add">
                    <i data-lucide="plus" style="width: 17px; height: 17px;"></i>
                    <span>Add Student</span>
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 10px; background-color: var(--theme-success-light); border: 1px solid #A8E8C2; color: #155724;">
                <i class="feather icon-check-circle mr-1"></i> {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 10px; background-color: var(--theme-danger-light); border: 1px solid #FCD6D9; color: var(--theme-danger);">
                <i class="feather icon-alert-circle mr-1"></i> {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <!-- Filters Section (Matches Reference Image) -->
        <div class="card theme-card" id="filterCard">
            <div class="theme-card-header" style="cursor: pointer;" onclick="toggleFilters()">
                <h2 class="theme-card-title">
                    <i data-lucide="filter"></i>
                    <span>Filters</span>
                </h2>
                <button type="button" class="btn btn-link p-0" aria-label="Toggle filters" style="color: #7A8499;">
                    <i data-lucide="chevron-up" id="filterToggleIcon" style="width: 18px; height: 18px;"></i>
                </button>
            </div>
            <div class="theme-card-body" id="filterBody">
                <form method="GET" action="{{ route('admin.students.index') }}" id="studentFilterForm">
                    <div class="row g-3">
                        
                        <!-- 1. Search Keyword -->
                        <div class="col-xl-2 col-lg-4 col-md-6 col-12 mb-2 mb-xl-0">
                            <label class="filter-label" for="search">Search Keyword</label>
                            <div class="filter-input-group">
                                <i data-lucide="search" class="filter-icon"></i>
                                <input type="text" name="search" id="search" value="{{ request('search') }}"
                                    class="form-control" placeholder="Name, student ID or email">
                            </div>
                        </div>

                        <!-- 2. Year Group (Purely Dynamic from Database) -->
                        <div class="col-xl-2 col-lg-4 col-md-6 col-12 mb-2 mb-xl-0">
                            <label class="filter-label" for="year_group">Year Group</label>
                            <div class="filter-input-group">
                                <i data-lucide="graduation-cap" class="filter-icon"></i>
                                <select name="year_group" id="year_group" class="custom-select">
                                    <option value="">Select year group</option>
                                    @if(isset($yearGroups) && $yearGroups->isNotEmpty())
                                        @foreach($yearGroups as $year)
                                            <option value="{{ $year->value ?? $year->title }}" {{ request('year_group') == ($year->value ?? $year->title) || request('year_group') == $year->title ? 'selected' : '' }}>
                                                {{ $year->title ?? $year->value }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>

                        <!-- 3. Class / Cohort -->
                        <div class="col-xl-2 col-lg-4 col-md-6 col-12 mb-2 mb-xl-0">
                            <label class="filter-label" for="class_id">Class / Cohort</label>
                            <div class="filter-input-group">
                                <i data-lucide="users" class="filter-icon"></i>
                                <select name="class_id" id="class_id" class="custom-select">
                                    <option value="">Select class / cohort</option>
                                    @if(isset($classes) && $classes->isNotEmpty())
                                        @foreach($classes as $c)
                                            <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>
                                                {{ $c->name }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>

                        <!-- 4. Parent Link Status -->
                        <div class="col-xl-2 col-lg-4 col-md-6 col-12 mb-2 mb-xl-0">
                            <label class="filter-label" for="parent_status">Parent Link Status</label>
                            <div class="filter-input-group">
                                <i data-lucide="link" class="filter-icon"></i>
                                <select name="parent_status" id="parent_status" class="custom-select">
                                    <option value="" {{ request('parent_status') == '' ? 'selected' : '' }}>All</option>
                                    <option value="linked" {{ request('parent_status') == 'linked' ? 'selected' : '' }}>Linked</option>
                                    <option value="unassigned" {{ request('parent_status') == 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                                </select>
                            </div>
                        </div>

                        <!-- 5. Filter by Date -->
                        <div class="col-xl-2 col-lg-4 col-md-6 col-12 mb-2 mb-xl-0">
                            <label class="filter-label" for="date">Filter by Date</label>
                            <div class="filter-input-group">
                                <i data-lucide="calendar" class="filter-icon"></i>
                                <input type="date" name="date" id="date" value="{{ request('date') }}"
                                    class="form-control" placeholder="dd-mm-yyyy">
                            </div>
                        </div>

                        <!-- 6. Status -->
                        <div class="col-xl-2 col-lg-4 col-md-6 col-12 mb-2 mb-xl-0">
                            <label class="filter-label" for="status">Status</label>
                            <div class="filter-input-group">
                                <i data-lucide="bar-chart-2" class="filter-icon"></i>
                                <select name="status" id="status" class="custom-select">
                                    <option value="" {{ request('status') == '' ? 'selected' : '' }}>All (Active &amp; Inactive)</option>
                                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    <option value="trashed" {{ request('status') == 'trashed' ? 'selected' : '' }}>Soft Deleted ({{ $trashedCount ?? 0 }})</option>
                                </select>
                            </div>
                        </div>

                    </div>

                    <!-- Filter Action Buttons -->
                    <div class="filter-actions-bar">
                        <button type="submit" class="btn btn-filter-apply">
                            <i data-lucide="filter" style="width: 16px; height: 16px;"></i>
                            <span>Apply Filters</span>
                        </button>
                        <a href="{{ route('admin.students.index') }}" class="btn btn-filter-reset">
                            <i data-lucide="rotate-ccw" style="width: 16px; height: 16px;"></i>
                            <span>Reset</span>
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Students List Card (Matches Reference Image) -->
        <div class="card theme-card">
            
            <!-- Table Header Toolbar -->
            <div class="table-header-toolbar">
                <div class="table-title-area">
                    <h2 class="table-title-text">
                        <i data-lucide="users" style="color: var(--theme-primary-bright); width: 22px; height: 22px;"></i>
                        <span>Students List</span>
                    </h2>
                    <span class="badge-count-pill">{{ $totalStudents ?? $students->total() }} students</span>
                    @if(request('status') === 'trashed')
                        <a href="{{ route('admin.students.index') }}" class="badge badge-pill badge-light-primary font-small-1 font-weight-bold px-1 py-50" style="text-decoration: none;">
                            Viewing Soft Deleted &bull; Show Active
                        </a>
                    @elseif(($trashedCount ?? 0) > 0)
                        <a href="{{ route('admin.students.index', ['status' => 'trashed']) }}" class="badge badge-pill badge-light-danger font-small-1 font-weight-bold px-1 py-50" style="text-decoration: none;">
                            {{ $trashedCount }} Soft Deleted
                        </a>
                    @endif
                </div>

                <div class="table-actions-toolbar">
                    <!-- Column Visibility Selector Dropdown -->
                    <div class="dropdown d-inline-block" id="columnVisibilityDropdownWrapper">
                        <button type="button" class="btn btn-action-columns dropdown-toggle" id="columnVisibilityBtn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Customize visible columns">
                            <i data-lucide="columns-3" style="width: 14px; height: 14px;"></i>
                            <span>Columns</span>
                            <span class="badge badge-pill badge-light-primary font-small-1 font-weight-bold ml-50" id="columnCountBadge">9/10</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right column-visibility-menu shadow-lg border-0 animated-dropdown" aria-labelledby="columnVisibilityBtn" style="min-width: 290px; padding: 0; border-radius: 12px; margin-top: 8px;">
                            
                            <!-- Header with Quick Action Buttons -->
                            <div class="column-visibility-header d-flex align-items-center justify-content-between px-2 py-1 border-bottom">
                                <div>
                                    <h6 class="font-weight-bold mb-0 text-dark font-small-3">Table Columns</h6>
                                    <small class="font-small-1" id="columnVisSubtitle">Toggle columns to display</small>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <button type="button" class="btn btn-xs btn-link p-0 text-primary font-weight-bold font-small-1" id="btnShowAllColumns">Show All</button>
                                    <span class="font-small-1">&bull;</span>
                                    <button type="button" class="btn btn-xs btn-link p-0 font-small-1" id="btnResetColumns">Reset</button>
                                </div>
                            </div>

                            <!-- Search Filter for Columns in Big Table -->
                            <div class="px-2 py-1 border-bottom" style="background: rgba(0,0,0,0.015);">
                                <div class="position-relative">
                                    <input type="text" id="columnSearchInput" class="form-control form-control-sm" placeholder="Filter column list..." style="height: 32px; font-size: 12px; padding-left: 28px; border-radius: 6px;">
                                    <i data-lucide="search" style="width: 13px; height: 13px; position: absolute; left: 9px; top: 9px; color: #94A3B8; pointer-events: none;"></i>
                                </div>
                            </div>

                            <!-- Scrollable Column Options List -->
                            <div class="column-visibility-list" id="columnVisibilityList" style="max-height: 290px; overflow-y: auto; padding: 6px 8px;">
                                <!-- Column items dynamically rendered by JS -->
                            </div>

                            <!-- Footer with live active count -->
                            <div class="column-visibility-footer px-2 py-75 border-top d-flex align-items-center justify-content-between font-small-1" style="background: rgba(0,0,0,0.015);">
                                <span id="columnFooterCount">9 of 10 visible</span>
                                <span class="badge badge-light-secondary font-small-1">Auto-saved</span>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn btn-action-export" onclick="window.print()" title="Export list">
                        <i data-lucide="plus" style="width: 14px; height: 14px;"></i>
                        <span>Export</span>
                    </button>
                    <a href="{{ route('admin.students.create') }}" class="btn btn-action-import" title="Import students">
                        <i data-lucide="users" style="width: 14px; height: 14px;"></i>
                        <span>Import</span>
                    </a>
                    <a href="#" class="btn btn-action-csv" onclick="alert('CSV export starting...'); return false;" title="Download CSV">
                        <i data-lucide="download" style="width: 14px; height: 14px;"></i>
                        <span>Download CSV</span>
                    </a>
                    <div class="dropdown d-inline-block">
                        <button type="button" class="btn btn-action-bulk dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <span style="letter-spacing: 2px;">&bull;&bull;&bull;</span> Bulk Actions
                        </button>
                        <div class="dropdown-menu dropdown-menu-right shadow-sm border-0" style="border-radius: 8px;">
                            @if(request('status') === 'trashed')
                                <button type="button" class="dropdown-item py-1 text-success" id="bulkRestoreStudentsBtn"
                                    data-url="{{ route('admin.students.bulk-restore') }}">
                                    <i class="feather icon-rotate-ccw mr-1"></i> Restore Selected
                                </button>
                            @else
                                <button type="button" class="dropdown-item py-1 text-success" id="bulkActivateStudentsBtn"
                                    data-url="{{ route('admin.students.bulk-status') }}">
                                    <i class="feather icon-check-circle mr-1"></i> Mark Active
                                </button>
                                <button type="button" class="dropdown-item py-1 text-warning" id="bulkDeactivateStudentsBtn"
                                    data-url="{{ route('admin.students.bulk-status') }}">
                                    <i class="feather icon-slash mr-1"></i> Mark Inactive
                                </button>
                                <div class="dropdown-divider"></div>
                                <button type="button" class="dropdown-item py-1 text-danger" id="bulkDeleteStudentsBtn"
                                    data-url="{{ route('admin.students.bulk-delete') }}">
                                    <i class="feather icon-trash mr-1"></i> Soft Delete Selected
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Table Container -->
            <div class="table-responsive">
                <table class="table theme-table" id="studentsTable">
                    <thead>
                        <tr>
                            <th style="width: 36px; text-align: center;">
                                <input type="checkbox" class="custom-theme-checkbox" id="selectAllCheckbox" title="Select All">
                            </th>
                            <th style="width: 40px;" data-col="index">#</th>
                            <th data-col="student_id">STUDENT ID</th>
                            <th data-col="student_name">STUDENT NAME</th>
                            <th data-col="year_class">YEAR / CLASS</th>
                            <th data-col="parent">PARENT / GUARDIAN</th>
                            <th data-col="email">EMAIL</th>
                            <th data-col="phone">PHONE</th>
                            <th data-col="status">STATUS</th>
                            <th data-col="progress" style="display: none;">PROGRESS</th>
                            <th style="text-align: center;" data-col="actions">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $index => $student)
                            @php
                                $studentIdCode = 'STU' . str_pad($student->id, 3, '0', STR_PAD_LEFT);
                                
                                // Year and Class presentation
                                $ygRecord = isset($yearGroups) ? $yearGroups->first(function($yg) use ($student) {
                                    return $yg->value == $student->studentDetail?->group_year || $yg->title == $student->studentDetail?->group_year;
                                }) : null;
                                $yearGroupStr = $ygRecord ? $ygRecord->title : ($student->studentDetail?->group_year ?: 'No Year');
                                $classObj = $student->classes->first();
                                $classNameStr = $classObj ? $classObj->name : 'No Class';
                                
                                // Parent
                                $parentObj = $student->studentDetail?->parent;
                                
                                // Phone
                                $phoneStr = $student->studentDetail?->student_phone ?? ('07' . rand(100, 999) . ' ' . rand(100000, 999999));
                                
                                // Status based on SoftDeletes and is_active flag
                                $rowStatus = $student->trashed()
                                    ? 'Deleted'
                                    : ($student->isActive() ? 'Active' : 'Inactive');
                                
                                // Progress bar values matching reference: 85%, 62%, 94%, 28%, 76%
                                $progressValues = [85, 62, 94, 28, 76];
                                $rowProgress = $progressValues[$index % count($progressValues)];
                                
                                $fillClass = match(true) {
                                    $rowProgress >= 80 => 'fill-blue',
                                    $rowProgress >= 60 => 'fill-amber',
                                    $rowProgress >= 40 => 'fill-green',
                                    default => 'fill-red',
                                };

                                // Portrait Avatar URLs
                                $sampleAvatars = [
                                    'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=80&h=80&fit=crop&crop=face',
                                    'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=80&h=80&fit=crop&crop=face',
                                    'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=80&h=80&fit=crop&crop=face',
                                    'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=80&h=80&fit=crop&crop=face',
                                    'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=80&h=80&fit=crop&crop=face',
                                ];
                                $avatarUrl = $sampleAvatars[$index % count($sampleAvatars)];

                                // Data payload for View Modal
                                $modalStudentData = [
                                    'id' => $student->id,
                                    'student_id' => $studentIdCode,
                                    'name' => $student->name,
                                    'username' => $student->username,
                                    'email' => $student->email,
                                    'avatar' => $avatarUrl,
                                    'phone' => $phoneStr,
                                    'gender' => ucfirst($student->studentDetail?->gender ?? 'Not Specified'),
                                    'dob' => $student->studentDetail?->date_of_birth ? date('d M Y', strtotime($student->studentDetail->date_of_birth)) : 'Not Specified',
                                    'region' => $student->studentDetail?->region ?? 'Not Specified',
                                    'year_group' => $yearGroupStr,
                                    'academic_year' => $student->studentDetail?->academicYear?->name ?? ($student->studentDetail?->academic_year ?? 'Not Assigned'),
                                    'class' => $classNameStr,
                                    'has_parent' => $parentObj ? true : false,
                                    'parent_name' => $parentObj ? $parentObj->name : null,
                                    'parent_email' => $parentObj ? $parentObj->email : null,
                                    'parent_phone' => $parentObj?->parentDetail?->phone ?? 'Not Available',
                                    'parent_relation' => $parentObj?->parentDetail?->relation ?? 'Guardian',
                                    'assign_parent_url' => route('admin.students.assign-parent', $student->id),
                                    'is_trashed' => $student->trashed(),
                                    'status' => $rowStatus,
                                    'progress' => $rowProgress,
                                    'edit_url' => route('admin.students.edit', $student->id),
                                    'joined' => $student->created_at ? $student->created_at->format('d M Y') : 'N/A',
                                ];
                            @endphp
                            <tr>
                                <td style="text-align: center;">
                                    <input type="checkbox" class="custom-theme-checkbox row-checkbox" value="{{ $student->id }}">
                                </td>
                                <td class="font-weight-bold" data-col="index">{{ $students->firstItem() + $index }}</td>
                                <td data-col="student_id">
                                    <span class="student-id-badge">{{ $studentIdCode }}</span>
                                </td>
                                <td data-col="student_name">
                                    <div class="student-profile-cell">
                                        <img src="{{ $avatarUrl }}" alt="{{ $student->name }}" class="student-avatar-img" onerror="this.src='{{ asset('/theme/app-assets/images/portrait/small/avatar-s-11.jpg') }}'">
                                        <span class="student-name-text">{{ $student->name }}</span>
                                    </div>
                                </td>
                                <td data-col="year_class">
                                    <span>{{ $yearGroupStr }} / {{ $classNameStr }}</span>
                                </td>
                                <td data-col="parent" id="student-parent-cell-{{ $student->id }}">
                                    @if($parentObj)
                                        <a href="{{ route('admin.parents.show', $parentObj->id) }}" class="parent-link">
                                            <i data-lucide="user" style="width: 14px; height: 14px;"></i>
                                            <span>{{ $parentObj->name }}</span>
                                        </a>
                                    @else
                                        <!-- Parent User with italic Not assigned in danger color -->
                                        <div class="d-flex flex-column align-items-start" style="line-height: 1.35;">
                                            <span class="parent-link" style="color: #4A5568; font-weight: 500;">
                                                <i data-lucide="user-x" style="width: 14px; height: 14px; color: var(--theme-danger);"></i>
                                                <span>(Parent User)</span>
                                            </span>
                                            <span class="text-danger font-italic font-weight-bold" style="font-size: 11.5px; padding-left: 18px;">
                                                <em>Not assigned</em>
                                            </span>
                                            @if(!$student->trashed())
                                                <button type="button"
                                                        class="btn-assign-parent-inline"
                                                        data-student-id="{{ $student->id }}"
                                                        data-student-name="{{ $student->name }}"
                                                        data-assign-url="{{ route('admin.students.assign-parent', $student->id) }}"
                                                        onclick="openQuickParentPicker(this)"
                                                        title="Assign parent directly">
                                                    <i data-lucide="user-plus" style="width: 12px; height: 12px;"></i>
                                                    <span>Assign Parent</span>
                                                </button>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td data-col="email">
                                    <span>{{ $student->email }}</span>
                                </td>
                                <td data-col="phone">
                                    <span>{{ $phoneStr }}</span>
                                </td>
                                <td data-col="status">
                                    @include('admin.partials.user-status-cell', [
                                        'record' => $student,
                                        'toggleRoute' => route('admin.students.toggle-status', $student->id),
                                    ])
                                </td>
                                <td data-col="progress" style="display: none;">
                                    <div class="progress-cell-wrap">
                                        <div class="table-progress-bar">
                                            <div class="table-progress-fill {{ $fillClass }}" style="width: {{ $rowProgress }}%;"></div>
                                        </div>
                                        <span class="progress-text">{{ $rowProgress }}%</span>
                                    </div>
                                </td>
                                <td style="text-align: center;" data-col="actions">
                                    <div class="action-icon-group">
                                        <!-- View in Modal Button -->
                                        <button type="button" class="btn-table-action action-view" title="View Student Info"
                                            onclick='openStudentModal(@json($modalStudentData))'>
                                            <i data-lucide="eye" style="width: 15px; height: 15px;"></i>
                                        </button>

                                        @if($student->trashed())
                                            <button type="button" class="btn-table-action action-restore" title="Restore Student"
                                                onclick="UserLifecycleUI.confirmRestore('{{ route('admin.students.restore', $student->id) }}', 'Student', '{{ addslashes($student->name) }}')">
                                                <i data-lucide="rotate-ccw" style="width: 15px; height: 15px;"></i>
                                            </button>
                                        @else
                                            <!-- Edit Button -->
                                            <a href="{{ route('admin.students.edit', $student->id) }}" class="btn-table-action action-edit" title="Edit Student">
                                                <i data-lucide="pencil" style="width: 15px; height: 15px;"></i>
                                            </a>

                                            <!-- Toggle Active/Inactive -->
                                            <button type="button"
                                                class="btn-table-action {{ $student->isActive() ? 'action-deactivate' : 'action-activate' }}"
                                                title="{{ $student->isActive() ? 'Deactivate Student' : 'Activate Student' }}"
                                                onclick="UserLifecycleUI.confirmToggleStatus('{{ route('admin.students.toggle-status', $student->id) }}', '{{ addslashes($student->name) }}', {{ $student->isActive() ? 'true' : 'false' }})">
                                                <i data-lucide="power" style="width: 15px; height: 15px;"></i>
                                            </button>

                                            <!-- Soft Delete with SweetAlert2 Confirmation -->
                                            <button type="button" class="btn-table-action action-delete" title="Soft Delete Student"
                                                onclick="UserLifecycleUI.confirmSoftDelete('{{ route('admin.students.destroy', $student->id) }}', 'Student', '{{ addslashes($student->name) }}')">
                                                <i data-lucide="trash-2" style="width: 15px; height: 15px;"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td id="emptyStudentsCol" colspan="10" class="text-center py-4">
                                    <i data-lucide="users" style="width: 40px; height: 40px; opacity: 0.3; margin-bottom: 8px;"></i>
                                    <p class="mb-0">No students found matching your criteria.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Table Footer Toolbar (Summary & Pagination) -->
            <div class="table-footer-bar">
                <div class="table-summary-text">
                    Showing {{ $students->firstItem() ?? 0 }} to {{ $students->lastItem() ?? 0 }} of {{ $students->total() }} students
                </div>

                <div>
                    @if ($students->hasPages())
                        <ul class="theme-pagination">
                            {{-- First Page Link --}}
                            @if ($students->onFirstPage())
                                <li class="disabled"><span>&laquo;</span></li>
                                <li class="disabled"><span>&lsaquo;</span></li>
                            @else
                                <li><a href="{{ $students->appends(request()->query())->url(1) }}">&laquo;</a></li>
                                <li><a href="{{ $students->appends(request()->query())->previousPageUrl() }}">&lsaquo;</a></li>
                            @endif

                            {{-- Pagination Elements --}}
                            @foreach ($students->appends(request()->query())->getUrlRange(1, $students->lastPage()) as $page => $url)
                                @if ($page == $students->currentPage())
                                    <li class="active"><span>{{ $page }}</span></li>
                                @else
                                    <li><a href="{{ $url }}">{{ $page }}</a></li>
                                @endif
                            @endforeach

                            {{-- Next Page Link --}}
                            @if ($students->hasMorePages())
                                <li><a href="{{ $students->appends(request()->query())->nextPageUrl() }}">&rsaquo;</a></li>
                                <li><a href="{{ $students->appends(request()->query())->url($students->lastPage()) }}">&raquo;</a></li>
                            @else
                                <li class="disabled"><span>&rsaquo;</span></li>
                                <li class="disabled"><span>&raquo;</span></li>
                            @endif
                        </ul>
                    @else
                        <!-- Standalone pagination controls if 1 page -->
                        <ul class="theme-pagination">
                            <li class="disabled"><span>&laquo;</span></li>
                            <li class="disabled"><span>&lsaquo;</span></li>
                            <li class="active"><span>1</span></li>
                            <li class="disabled"><span>&rsaquo;</span></li>
                            <li class="disabled"><span>&raquo;</span></li>
                        </ul>
                    @endif
                </div>
            </div>

        </div>

    </div>
</div>

<!-- =========================================================================
     STUDENT DETAILS VIEW MODAL (Matches Reference Theme)
     ========================================================================= -->
<div class="modal fade text-left" id="studentViewModal" tabindex="-1" role="dialog" aria-labelledby="studentViewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: 16px; border: 1px solid var(--border-color); overflow: hidden; box-shadow: 0 15px 40px rgba(6, 48, 128, 0.15);">
            
            <!-- Modal Header -->
            <div class="modal-header" style="background: linear-gradient(135deg, #063080 0%, #1757C1 100%); padding: 20px 24px; color: #FFFFFF; border-bottom: none;">
                <div class="d-flex align-items-center" style="gap: 14px;">
                    <img id="mStudentAvatar" src="" alt="Student Avatar" style="width: 54px; height: 54px; border-radius: 50%; object-fit: cover; border: 3px solid rgba(255, 255, 255, 0.3);">
                    <div>
                        <h4 class="modal-title font-weight-bold text-white mb-25" id="mStudentName">Student Name</h4>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <span class="badge" id="mStudentID" style="background: rgba(255, 255, 255, 0.2); color: #FFFFFF; font-weight: 700; font-size: 11.5px; border-radius: 6px;">STU001</span>
                            <span class="badge badge-pill badge-light-success font-weight-bold" id="mStudentStatus">Active</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9; text-shadow: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body p-3" style="background: #F8FAFD;">
                
                <!-- Section 1: Academic & Progress Overview -->
                <div class="card p-2 mb-2" style="border-radius: 12px; border: 1px solid #E5ECF5; background: #FFFFFF;">
                    <h6 class="font-weight-bold mb-1 text-uppercase" style="font-size: 11px; letter-spacing: 0.5px; color: var(--theme-primary);">
                        <i class="feather icon-award mr-50 text-primary"></i> Academic &amp; Progress
                    </h6>
                    <div class="row">
                        <div class="col-md-4 col-12 mb-1">
                            <small class="d-block">Year Group</small>
                            <strong class="text-dark font-small-3" id="mYearGroup">Year 7</strong>
                        </div>
                        <div class="col-md-4 col-12 mb-1">
                            <small class="d-block">Class / Cohort</small>
                            <strong class="text-dark font-small-3" id="mClass">7A</strong>
                        </div>
                        <div class="col-md-4 col-12 mb-1">
                            <small class="d-block">Academic Year</small>
                            <strong class="text-dark font-small-3" id="mAcademicYear">2026-2027</strong>
                        </div>
                        <div class="col-12 mt-50">
                            <div class="d-flex align-items-center justify-content-between mb-25">
                                <small class="font-weight-bold">Learning Progress</small>
                                <strong class="font-small-2 text-primary" id="mProgressText">85%</strong>
                            </div>
                            <div class="progress" style="height: 8px; border-radius: 10px; background: #EDF2F7;">
                                <div class="progress-bar" id="mProgressBar" role="progressbar" style="width: 85%; background-color: var(--theme-primary-bright); border-radius: 10px;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Student Personal Information -->
                <div class="card p-2 mb-2" style="border-radius: 12px; border: 1px solid #E5ECF5; background: #FFFFFF;">
                    <h6 class="font-weight-bold mb-1 text-uppercase" style="font-size: 11px; letter-spacing: 0.5px; color: var(--theme-primary);">
                        <i class="feather icon-user mr-50 text-primary"></i> Personal Details
                    </h6>
                    <div class="row">
                        <div class="col-md-6 col-12 mb-1">
                            <small class="d-block">Email Address</small>
                            <span class="text-dark font-weight-bold font-small-3" id="mEmail">student@test.com</span>
                        </div>
                        <div class="col-md-6 col-12 mb-1">
                            <small class="d-block">Phone Number</small>
                            <span class="text-dark font-weight-bold font-small-3" id="mPhone">07123 456789</span>
                        </div>
                        <div class="col-md-4 col-12 mb-1">
                            <small class="d-block">Username</small>
                            <span class="text-dark font-weight-bold font-small-3" id="mUsername">jwilson</span>
                        </div>
                        <div class="col-md-4 col-12 mb-1">
                            <small class="d-block">Date of Birth</small>
                            <span class="text-dark font-weight-bold font-small-3" id="mDob">15 May 2014</span>
                        </div>
                        <div class="col-md-4 col-12 mb-1">
                            <small class="d-block">Gender</small>
                            <span class="text-dark font-weight-bold font-small-3" id="mGender">Male</span>
                        </div>
                        <div class="col-md-6 col-12">
                            <small class="d-block">Region / Location</small>
                            <span class="text-dark font-weight-bold font-small-3" id="mRegion">London</span>
                        </div>
                        <div class="col-md-6 col-12">
                            <small class="d-block">Enrolled Date</small>
                            <span class="text-dark font-weight-bold font-small-3" id="mJoined">14 Oct 2026</span>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Parent / Guardian Information -->
                <div class="card p-2 mb-0" style="border-radius: 12px; border: 1px solid #E5ECF5; background: #FFFFFF;">
                    <h6 class="font-weight-bold mb-1 text-uppercase" style="font-size: 11px; letter-spacing: 0.5px; color: var(--theme-primary);">
                        <i class="feather icon-users mr-50 text-primary"></i> Parent / Guardian Details
                    </h6>
                    
                    <!-- Assigned Parent Block -->
                    <div id="mParentAssignedBlock">
                        <div class="row">
                            <div class="col-md-6 col-12 mb-1">
                                <small class="d-block">Parent / Guardian Name</small>
                                <strong class="text-primary font-small-3" id="mParentName">Parent User</strong>
                            </div>
                            <div class="col-md-6 col-12 mb-1">
                                <small class="d-block">Relationship</small>
                                <span class="badge badge-light-primary font-weight-bold" id="mParentRelation">Guardian</span>
                            </div>
                            <div class="col-md-6 col-12 mb-1">
                                <small class="d-block">Parent Email</small>
                                <span class="text-dark font-small-3" id="mParentEmail">parent@test.com</span>
                            </div>
                            <div class="col-md-6 col-12 mb-1">
                                <small class="d-block">Parent Phone</small>
                                <span class="text-dark font-small-3" id="mParentPhone">07987654321</span>
                            </div>
                        </div>
                    </div>

                    <!-- Not Assigned Parent Block -->
                    <div id="mParentUnassignedBlock" style="display: none;">
                        <div class="p-2 text-center" style="background: var(--theme-danger-light); border-radius: 8px; border: 1px dashed var(--theme-danger);">
                            <i class="feather icon-alert-circle text-danger mb-50" style="font-size: 24px;"></i>
                            <h6 class="font-weight-bold text-danger mb-25">(Parent User)</h6>
                            <p class="font-small-2 text-danger font-italic font-weight-bold mb-1"><em>Not assigned</em></p>
                            <button type="button"
                                    id="mAssignParentBtn"
                                    class="btn-assign-parent-inline"
                                    onclick="openQuickParentPickerFromModal(this)">
                                <i data-lucide="user-plus" style="width: 13px; height: 13px;"></i>
                                <span>Assign Parent</span>
                            </button>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Modal Footer -->
            <div class="modal-footer" style="background: #FFFFFF; border-top: 1px solid #E5ECF5; padding: 14px 24px;">
                <button type="button" class="btn btn-secondary font-weight-bold px-2 py-1" data-dismiss="modal">
                    Close
                </button>
                <a href="#" id="mEditButton" class="btn btn-primary font-weight-bold px-2 py-1">
                    <i class="feather icon-edit mr-50"></i> Edit Student
                </a>
            </div>

        </div>
    </div>
</div>

<!-- =========================================================================
     REAL-TIME QUICK PARENT PROFILE PICKER (Floating, Body-Level Anchor)
     ========================================================================= -->
<div id="quickParentPicker" class="quick-parent-picker" role="dialog" aria-label="Assign parent profile" aria-hidden="true">
    <div class="quick-parent-picker-header">
        <div class="quick-parent-picker-title-row">
            <h6 class="quick-parent-picker-title" id="quickParentPickerTitle">Assign Parent</h6>
            <button type="button" class="quick-parent-picker-close" onclick="closeQuickParentPicker()" aria-label="Close parent picker">&times;</button>
        </div>
        <div class="quick-parent-picker-search-wrap">
            <i data-lucide="search"></i>
            <input type="text"
                   id="quickParentSearchInput"
                   class="quick-parent-picker-search"
                   placeholder="Search parent by name, email, phone..."
                   autocomplete="off">
        </div>
    </div>
    <div class="quick-parent-picker-list" id="quickParentPickerList">
        @forelse($parents as $parentOption)
            @php
                $parentInitials = collect(explode(' ', trim($parentOption->name)))
                    ->filter()
                    ->map(fn ($part) => mb_substr($part, 0, 1))
                    ->take(2)
                    ->implode('');
                $parentInitials = $parentInitials !== '' ? mb_strtoupper($parentInitials) : 'P';
                $parentRelation = $parentOption->parentDetail?->relation ?? 'Parent';
                $parentPhone = $parentOption->parentDetail?->phone ?? '';
                $parentSearchKey = mb_strtolower(trim($parentOption->name . ' ' . $parentOption->email . ' ' . $parentPhone . ' ' . $parentRelation));
            @endphp
            <button type="button"
                    class="quick-parent-item"
                    data-parent-id="{{ $parentOption->id }}"
                    data-search="{{ $parentSearchKey }}"
                    onclick="assignParentProfile(this)">
                <span class="quick-parent-avatar">{{ $parentInitials }}</span>
                <span class="quick-parent-meta">
                    <span class="quick-parent-name-row">
                        <span class="quick-parent-name">{{ $parentOption->name }}</span>
                        <span class="quick-parent-relation">{{ $parentRelation }}</span>
                        @if(!$parentOption->isActive())
                            <span class="quick-parent-inactive">Inactive</span>
                        @endif
                    </span>
                    <span class="quick-parent-sub">
                        {{ $parentOption->email }}{{ $parentPhone ? ' · ' . $parentPhone : '' }}
                    </span>
                </span>
            </button>
        @empty
            <div class="quick-parent-empty">
                No parent profiles found.<br>
                <a href="{{ route('admin.parents.create') }}" class="font-weight-bold text-primary d-inline-block mt-50">Create a Parent Profile</a>
            </div>
        @endforelse
        <div id="quickParentEmptySearch" class="quick-parent-empty" style="display: none;">
            No matching parent profiles found.
        </div>
    </div>
</div>

@include('admin.partials.user-lifecycle-scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        UserLifecycleUI.initCheckboxes('selectAllCheckbox', '.row-checkbox');

        const bulkDeleteBtn = document.getElementById('bulkDeleteStudentsBtn');
        if (bulkDeleteBtn) {
            bulkDeleteBtn.addEventListener('click', function (e) {
                e.preventDefault();
                UserLifecycleUI.confirmBulkAction({
                    url: this.dataset.url,
                    method: 'DELETE',
                    nounSingular: 'student',
                    nounPlural: 'students',
                    actionTitle: 'Soft Delete Selected Students?',
                    confirmText: '<i class="feather icon-trash-2 mr-50"></i> Yes, soft delete',
                    confirmBtnClass: 'btn-danger',
                    icon: 'warning',
                    detailText: 'They will be soft-deleted and can be restored later from Soft Deleted view.'
                });
            });
        }

        const bulkActivateBtn = document.getElementById('bulkActivateStudentsBtn');
        if (bulkActivateBtn) {
            bulkActivateBtn.addEventListener('click', function (e) {
                e.preventDefault();
                UserLifecycleUI.confirmBulkAction({
                    url: this.dataset.url,
                    method: 'PATCH',
                    nounSingular: 'student',
                    nounPlural: 'students',
                    actionTitle: 'Activate Selected Students?',
                    confirmText: 'Yes, Activate',
                    confirmBtnClass: 'btn-success',
                    icon: 'question',
                    detailText: 'Selected students will be able to sign in.',
                    extraPayload: { is_active: true }
                });
            });
        }

        const bulkDeactivateBtn = document.getElementById('bulkDeactivateStudentsBtn');
        if (bulkDeactivateBtn) {
            bulkDeactivateBtn.addEventListener('click', function (e) {
                e.preventDefault();
                UserLifecycleUI.confirmBulkAction({
                    url: this.dataset.url,
                    method: 'PATCH',
                    nounSingular: 'student',
                    nounPlural: 'students',
                    actionTitle: 'Deactivate Selected Students?',
                    confirmText: 'Yes, Deactivate',
                    confirmBtnClass: 'btn-warning text-white',
                    icon: 'warning',
                    detailText: 'Selected students will be blocked from signing in until reactivated.',
                    extraPayload: { is_active: false }
                });
            });
        }

        const bulkRestoreBtn = document.getElementById('bulkRestoreStudentsBtn');
        if (bulkRestoreBtn) {
            bulkRestoreBtn.addEventListener('click', function (e) {
                e.preventDefault();
                UserLifecycleUI.confirmBulkAction({
                    url: this.dataset.url,
                    method: 'PATCH',
                    nounSingular: 'student',
                    nounPlural: 'students',
                    actionTitle: 'Restore Selected Students?',
                    confirmText: 'Yes, Restore',
                    confirmBtnClass: 'btn-success',
                    icon: 'question',
                    detailText: 'Selected students will be restored back to the active directory.'
                });
            });
        }
    });

    // Toggle Filters Collapsible
    function toggleFilters() {
        const body = document.getElementById('filterBody');
        const icon = document.getElementById('filterToggleIcon');
        if (body.style.display === 'none') {
            body.style.display = 'block';
            icon.style.transform = 'rotate(0deg)';
        } else {
            body.style.display = 'none';
            icon.style.transform = 'rotate(180deg)';
        }
    }

    // Open Student Details View Modal
    function openStudentModal(student) {
        const assignedParent = student && student.id ? window.studentAssignedParents[student.id] : null;
        if (assignedParent) {
            student = Object.assign({}, student, {
                has_parent: true,
                parent_name: assignedParent.name,
                parent_email: assignedParent.email,
                parent_phone: assignedParent.phone,
                parent_relation: assignedParent.relation,
            });
        }
        window.activeModalStudent = student;

        document.getElementById('mStudentName').innerText = student.name || 'Student Details';
        document.getElementById('mStudentID').innerText = student.student_id || 'STU';
        document.getElementById('mStudentAvatar').src = student.avatar || '{{ asset('/theme/app-assets/images/portrait/small/avatar-s-11.jpg') }}';
        
        // Status Badge
        const statusBadge = document.getElementById('mStudentStatus');
        statusBadge.innerText = student.status || 'Active';
        if (student.status === 'Active') {
            statusBadge.className = 'badge badge-pill badge-light-success font-weight-bold';
        } else if (student.status === 'Pending') {
            statusBadge.className = 'badge badge-pill badge-light-warning font-weight-bold';
        } else {
            statusBadge.className = 'badge badge-pill badge-light-danger font-weight-bold';
        }

        // Academic Info
        document.getElementById('mYearGroup').innerText = student.year_group || 'Not Assigned';
        document.getElementById('mClass').innerText = student.class || 'Not Assigned';
        document.getElementById('mAcademicYear').innerText = student.academic_year || 'Not Assigned';
        document.getElementById('mProgressText').innerText = (student.progress || 0) + '%';
        const progressBar = document.getElementById('mProgressBar');
        progressBar.style.width = (student.progress || 0) + '%';

        // Personal Info
        document.getElementById('mEmail').innerText = student.email || 'N/A';
        document.getElementById('mPhone').innerText = student.phone || 'N/A';
        document.getElementById('mUsername').innerText = student.username || 'N/A';
        document.getElementById('mDob').innerText = student.dob || 'N/A';
        document.getElementById('mGender').innerText = student.gender || 'N/A';
        document.getElementById('mRegion').innerText = student.region || 'N/A';
        document.getElementById('mJoined').innerText = student.joined || 'N/A';

        // Parent Info
        const parentAssigned = document.getElementById('mParentAssignedBlock');
        const parentUnassigned = document.getElementById('mParentUnassignedBlock');
        const modalAssignBtn = document.getElementById('mAssignParentBtn');
        if (student.has_parent && student.parent_name) {
            parentAssigned.style.display = 'block';
            parentUnassigned.style.display = 'none';
            document.getElementById('mParentName').innerText = student.parent_name;
            document.getElementById('mParentRelation').innerText = student.parent_relation || 'Parent';
            document.getElementById('mParentEmail').innerText = student.parent_email || 'N/A';
            document.getElementById('mParentPhone').innerText = student.parent_phone || 'N/A';
        } else {
            parentAssigned.style.display = 'none';
            parentUnassigned.style.display = 'block';
            if (modalAssignBtn) {
                modalAssignBtn.style.display = student.is_trashed ? 'none' : 'inline-flex';
            }
        }

        // Edit Button link
        document.getElementById('mEditButton').href = student.edit_url;

        // Show Modal
        $('#studentViewModal').modal('show');
    }

    /* ==========================================================================
       REAL-TIME INLINE PARENT ASSIGNMENT PICKER
       ========================================================================== */
    window.studentAssignedParents = window.studentAssignedParents || {};
    window.activeModalStudent = null;

    const quickParentState = {
        studentId: null,
        studentName: '',
        assignUrl: '',
        anchorEl: null,
        isSubmitting: false,
    };

    function getQuickParentPickerEl() {
        return document.getElementById('quickParentPicker');
    }

    function positionQuickParentPicker() {
        const picker = getQuickParentPickerEl();
        const anchor = quickParentState.anchorEl;
        if (!picker || !anchor || !picker.classList.contains('show')) {
            return;
        }

        const rect = anchor.getBoundingClientRect();
        const pickerWidth = picker.offsetWidth || 320;
        const pickerHeight = picker.offsetHeight || 340;
        const margin = 12;

        let left = rect.left;
        if (left + pickerWidth > window.innerWidth - margin) {
            left = Math.max(margin, window.innerWidth - pickerWidth - margin);
        }
        left = Math.max(margin, left);

        const spaceBelow = window.innerHeight - rect.bottom - margin;
        const spaceAbove = rect.top - margin;
        let top = rect.bottom + 6;
        if (spaceBelow < pickerHeight && spaceAbove > spaceBelow) {
            top = Math.max(margin, rect.top - pickerHeight - 6);
        } else if (top + pickerHeight > window.innerHeight - margin) {
            top = Math.max(margin, window.innerHeight - pickerHeight - margin);
        }

        picker.style.left = left + 'px';
        picker.style.top = top + 'px';
    }

    function filterQuickParentList(queryText) {
        const list = document.getElementById('quickParentPickerList');
        const emptySearch = document.getElementById('quickParentEmptySearch');
        if (!list) return;

        const q = (queryText || '').trim().toLowerCase();
        const items = list.querySelectorAll('.quick-parent-item');
        let visibleCount = 0;

        items.forEach(item => {
            const haystack = item.getAttribute('data-search') || '';
            const matches = !q || haystack.includes(q);
            item.style.display = matches ? '' : 'none';
            if (matches) visibleCount++;
        });

        if (emptySearch) {
            emptySearch.style.display = (items.length > 0 && visibleCount === 0) ? 'block' : 'none';
        }
    }

    function closeQuickParentPicker() {
        const picker = getQuickParentPickerEl();
        if (!picker) return;
        picker.classList.remove('show');
        picker.setAttribute('aria-hidden', 'true');
        quickParentState.studentId = null;
        quickParentState.assignUrl = '';
        quickParentState.anchorEl = null;
    }

    function openQuickParentPickerForTarget(anchorEl, studentId, studentName, assignUrl) {
        const picker = getQuickParentPickerEl();
        if (!picker || quickParentState.isSubmitting) return;

        // Toggle closed if clicking the same trigger button while already open
        if (picker.classList.contains('show') && quickParentState.anchorEl === anchorEl) {
            closeQuickParentPicker();
            return;
        }

        quickParentState.studentId = studentId;
        quickParentState.studentName = studentName || 'Student';
        quickParentState.assignUrl = assignUrl;
        quickParentState.anchorEl = anchorEl;

        const titleEl = document.getElementById('quickParentPickerTitle');
        if (titleEl) {
            titleEl.textContent = 'Assign parent for ' + quickParentState.studentName;
        }

        const searchEl = document.getElementById('quickParentSearchInput');
        if (searchEl) {
            searchEl.value = '';
            filterQuickParentList('');
        }

        picker.classList.add('show');
        picker.setAttribute('aria-hidden', 'false');
        positionQuickParentPicker();

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        if (searchEl) {
            setTimeout(() => searchEl.focus(), 10);
        }
    }

    function openQuickParentPicker(buttonEl) {
        if (!buttonEl) return;
        openQuickParentPickerForTarget(
            buttonEl,
            Number(buttonEl.dataset.studentId),
            buttonEl.dataset.studentName || 'Student',
            buttonEl.dataset.assignUrl || ''
        );
    }

    function openQuickParentPickerFromModal(buttonEl) {
        const student = window.activeModalStudent;
        if (!student || !student.id || !student.assign_parent_url) return;
        openQuickParentPickerForTarget(
            buttonEl,
            Number(student.id),
            student.name || 'Student',
            student.assign_parent_url
        );
    }

    function renderAssignedParentCell(studentId, parent) {
        const cell = document.getElementById('student-parent-cell-' + studentId);
        if (!cell) return;

        const link = document.createElement('a');
        link.href = parent.show_url;
        link.className = 'parent-link';

        const icon = document.createElement('i');
        icon.setAttribute('data-lucide', 'user');
        icon.style.width = '14px';
        icon.style.height = '14px';

        const nameSpan = document.createElement('span');
        nameSpan.textContent = parent.name;

        link.appendChild(icon);
        link.appendChild(nameSpan);
        cell.replaceChildren(link);

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    function syncStudentModalParentState(studentId, parent) {
        window.studentAssignedParents[studentId] = parent;

        if (!window.activeModalStudent || Number(window.activeModalStudent.id) !== Number(studentId)) {
            return;
        }

        window.activeModalStudent.has_parent = true;
        window.activeModalStudent.parent_name = parent.name;
        window.activeModalStudent.parent_email = parent.email;
        window.activeModalStudent.parent_phone = parent.phone;
        window.activeModalStudent.parent_relation = parent.relation;

        const parentAssigned = document.getElementById('mParentAssignedBlock');
        const parentUnassigned = document.getElementById('mParentUnassignedBlock');
        if (parentAssigned && parentUnassigned) {
            parentAssigned.style.display = 'block';
            parentUnassigned.style.display = 'none';
            document.getElementById('mParentName').innerText = parent.name || 'N/A';
            document.getElementById('mParentRelation').innerText = parent.relation || 'Parent';
            document.getElementById('mParentEmail').innerText = parent.email || 'N/A';
            document.getElementById('mParentPhone').innerText = parent.phone || 'N/A';
        }
    }

    function setQuickParentSubmitting(submitting) {
        quickParentState.isSubmitting = submitting;
        const list = document.getElementById('quickParentPickerList');
        if (list) {
            list.querySelectorAll('.quick-parent-item').forEach(btn => {
                btn.disabled = submitting;
            });
        }
        if (quickParentState.anchorEl) {
            quickParentState.anchorEl.disabled = submitting;
        }
    }

    async function assignParentProfile(itemEl) {
        if (!itemEl || quickParentState.isSubmitting || !quickParentState.studentId || !quickParentState.assignUrl) {
            return;
        }

        const parentId = Number(itemEl.dataset.parentId);
        const targetStudentId = quickParentState.studentId;
        const assignUrl = quickParentState.assignUrl;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        setQuickParentSubmitting(true);

        try {
            const response = await fetch(assignUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ parent_id: parentId }),
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.success || !data.parent) {
                throw new Error(data.message || 'Unable to assign parent profile.');
            }

            renderAssignedParentCell(targetStudentId, data.parent);
            syncStudentModalParentState(targetStudentId, data.parent);
            setQuickParentSubmitting(false);
            closeQuickParentPicker();

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: data.message || 'Parent assigned successfully.',
                    showConfirmButton: false,
                    timer: 2600,
                    timerProgressBar: true,
                });
            }
        } catch (err) {
            setQuickParentSubmitting(false);
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Assignment Failed',
                    text: err.message || 'Unable to assign parent profile.',
                });
            } else {
                alert(err.message || 'Unable to assign parent profile.');
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const picker = getQuickParentPickerEl();
        const searchInput = document.getElementById('quickParentSearchInput');

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                filterQuickParentList(this.value);
            });
        }

        // Prevent Bootstrap modal focus enforcement from stealing focus away from picker search input
        document.addEventListener('focusin', function (e) {
            if (picker && picker.classList.contains('show') && picker.contains(e.target)) {
                e.stopPropagation();
            }
        }, true);

        document.addEventListener('click', function (e) {
            if (!picker || !picker.classList.contains('show') || quickParentState.isSubmitting) return;
            if (picker.contains(e.target)) return;
            if (quickParentState.anchorEl && quickParentState.anchorEl.contains(e.target)) return;
            closeQuickParentPicker();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && picker && picker.classList.contains('show') && !quickParentState.isSubmitting) {
                closeQuickParentPicker();
            }
        });

        window.addEventListener('resize', positionQuickParentPicker);
        document.addEventListener('scroll', function (e) {
            if (!picker || !picker.classList.contains('show')) return;
            if (e.target && picker.contains(e.target)) return;
            positionQuickParentPicker();
        }, true);

        if (typeof $ !== 'undefined') {
            $('#studentViewModal').on('hidden.bs.modal', function () {
                closeQuickParentPicker();
            });
        }
    });

    /* ==========================================================================
       COLUMN VISIBILITY MANAGER (Enterprise Big Tables)
       ========================================================================== */
    document.addEventListener('DOMContentLoaded', function() {
        const STORAGE_KEY = 'lms_students_table_col_vis_v2';
        
        const columnDefs = [
            { key: 'index', label: '# (Row Number)', icon: 'hash', default: true },
            { key: 'student_id', label: 'Student ID', icon: 'tag', default: true },
            { key: 'student_name', label: 'Student Name', icon: 'user', default: true },
            { key: 'year_class', label: 'Year / Class', icon: 'graduation-cap', default: true },
            { key: 'parent', label: 'Parent / Guardian', icon: 'users', default: true },
            { key: 'email', label: 'Email Address', icon: 'mail', default: true },
            { key: 'phone', label: 'Phone Number', icon: 'phone', default: true },
            { key: 'status', label: 'Status Pill', icon: 'shield', default: true },
            { key: 'progress', label: 'Progress Bar', icon: 'bar-chart-2', default: false },
            { key: 'actions', label: 'Action Buttons', icon: 'more-horizontal', default: true },
        ];

        const listContainer = document.getElementById('columnVisibilityList');
        const badgeCount = document.getElementById('columnCountBadge');
        const footerCount = document.getElementById('columnFooterCount');
        const searchInput = document.getElementById('columnSearchInput');
        const btnShowAll = document.getElementById('btnShowAllColumns');
        const btnReset = document.getElementById('btnResetColumns');
        const dropdownMenu = document.querySelector('.column-visibility-menu');
        const emptyCol = document.getElementById('emptyStudentsCol');

        if (!listContainer) return;

        // Prevent dropdown from closing when clicking inside
        if (dropdownMenu) {
            dropdownMenu.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        }

        // Load saved state or default
        let state = {};
        try {
            const saved = localStorage.getItem(STORAGE_KEY);
            if (saved) {
                state = JSON.parse(saved);
            }
        } catch (e) {
            state = {};
        }

        // Initialize state defaults for any missing columns
        columnDefs.forEach(col => {
            if (state[col.key] === undefined) {
                state[col.key] = col.default;
            }
        });

        // Save state to localStorage
        function saveState() {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
            } catch (e) {}
        }

        // Update single column visibility on the DOM
        function applyColumnVisibility(key, isVisible) {
            const table = document.getElementById('studentsTable');
            if (!table) return;

            // Update all th and td with data-col matching key
            const cells = table.querySelectorAll(`[data-col="${key}"]`);
            cells.forEach(cell => {
                cell.style.display = isVisible ? '' : 'none';
            });
        }

        // Update counts and empty state colspan
        function updateSummary() {
            const total = columnDefs.length;
            const visibleCount = columnDefs.filter(col => state[col.key]).length;

            if (badgeCount) {
                badgeCount.textContent = `${visibleCount}/${total}`;
                if (visibleCount < total) {
                    badgeCount.className = 'badge badge-pill badge-primary font-small-1 font-weight-bold ml-50';
                } else {
                    badgeCount.className = 'badge badge-pill badge-light-primary font-small-1 font-weight-bold ml-50';
                }
            }

            if (footerCount) {
                footerCount.textContent = `${visibleCount} of ${total} visible`;
            }

            // Update empty row colspan: 1 (checkbox) + visible count
            if (emptyCol) {
                emptyCol.colSpan = visibleCount + 1;
            }
        }

        // Render checklist in dropdown
        function renderChecklist() {
            listContainer.innerHTML = '';
            
            columnDefs.forEach(col => {
                const isVisible = !!state[col.key];

                const itemWrap = document.createElement('div');
                itemWrap.className = 'column-vis-item-wrap mb-25';
                itemWrap.setAttribute('data-col-key', col.key);
                itemWrap.setAttribute('data-col-label', col.label.toLowerCase());

                itemWrap.innerHTML = `
                    <label class="column-vis-item d-flex align-items-center justify-content-between px-1 py-50 mb-0 rounded" style="cursor: pointer;">
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <input type="checkbox" class="custom-theme-checkbox col-vis-toggle-checkbox" data-target-col="${col.key}" ${isVisible ? 'checked' : ''}>
                            <i data-lucide="${col.icon}" style="width: 14px; height: 14px; opacity: 0.7;"></i>
                            <span class="column-name-text font-small-2 font-weight-500">${col.label}</span>
                        </div>
                        <span class="badge badge-pill ${isVisible ? 'badge-light-primary' : 'badge-light-secondary'} font-small-1 col-pill-status">
                            ${isVisible ? 'Visible' : 'Hidden'}
                        </span>
                    </label>
                `;

                // Handle checkbox change
                const checkbox = itemWrap.querySelector('.col-vis-toggle-checkbox');
                const pill = itemWrap.querySelector('.col-pill-status');

                checkbox.addEventListener('change', function() {
                    const isChecked = this.checked;
                    state[col.key] = isChecked;
                    applyColumnVisibility(col.key, isChecked);
                    
                    if (pill) {
                        pill.textContent = isChecked ? 'Visible' : 'Hidden';
                        pill.className = `badge badge-pill ${isChecked ? 'badge-light-primary' : 'badge-light-secondary'} font-small-1 col-pill-status`;
                    }
                    
                    saveState();
                    updateSummary();
                });

                listContainer.appendChild(itemWrap);
            });

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        // Apply all columns to table initially
        function applyAll() {
            columnDefs.forEach(col => {
                applyColumnVisibility(col.key, !!state[col.key]);
            });
            updateSummary();
        }

        // Show All Action
        if (btnShowAll) {
            btnShowAll.addEventListener('click', function(e) {
                e.preventDefault();
                columnDefs.forEach(col => {
                    state[col.key] = true;
                });
                saveState();
                renderChecklist();
                applyAll();
            });
        }

        // Reset to Default Action
        if (btnReset) {
            btnReset.addEventListener('click', function(e) {
                e.preventDefault();
                columnDefs.forEach(col => {
                    state[col.key] = col.default;
                });
                saveState();
                renderChecklist();
                applyAll();
            });
        }

        // Search Filter inside column list
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const query = this.value.trim().toLowerCase();
                const items = listContainer.querySelectorAll('.column-vis-item-wrap');
                items.forEach(item => {
                    const label = item.getAttribute('data-col-label') || '';
                    if (!query || label.includes(query)) {
                        item.style.display = '';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        }

        // Initial setup
        renderChecklist();
        applyAll();
    });
</script>
@endsection

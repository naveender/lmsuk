@extends('layouts.app')
@section('title', $parent->name . ' - Parent Profile')

@push('styles')
<link rel="stylesheet" type="text/css" href="{{ asset('theme/app-assets/vendors/css/forms/select/select2.min.css') }}">
<style>
    /* ==========================================================================
       PARENT PROFILE SHOW PAGE - MODERN ADMIN UI (LIGHT & DARK MODE)
       ========================================================================== */
    .ps-profile-card {
        background: var(--card-bg, #ffffff);
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
    }

    .ps-hero-banner {
        background: linear-gradient(135deg, #063080 0%, #1757C1 60%, #2477F9 100%);
        padding: 26px 22px 46px;
        position: relative;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .ps-hero-role-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 11px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.28);
        color: #ffffff;
        font-size: 0.74rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    .ps-avatar-wrap {
        margin-top: -42px;
        padding: 0 22px;
        position: relative;
        z-index: 2;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 12px;
    }

    .ps-avatar-circle {
        width: 82px;
        height: 82px;
        border-radius: 20px;
        background: linear-gradient(135deg, #2477F9 0%, #063080 100%);
        border: 4px solid var(--card-bg, #ffffff);
        color: #ffffff;
        font-size: 1.75rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 24px rgba(6, 48, 128, 0.24);
        flex-shrink: 0;
    }

    .ps-identity-block {
        padding: 14px 22px 18px;
        border-bottom: 1px solid var(--border-subtle, #edf2f7);
    }

    .ps-parent-name {
        font-size: 1.32rem;
        font-weight: 800;
        color: var(--text-primary, #0a1b3f);
        margin: 0 0 4px;
        line-height: 1.25;
    }

    .ps-parent-sub {
        font-size: 0.84rem;
        color: var(--text-muted, #64748b);
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .ps-info-list {
        padding: 16px 22px;
        display: flex;
        flex-direction: column;
        gap: 13px;
    }

    .ps-info-row {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }

    .ps-info-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: var(--theme-primary-light, #EBF3FF);
        color: var(--theme-primary-bright, #2477F9);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .ps-info-content {
        flex: 1;
        min-width: 0;
    }

    .ps-info-label {
        display: block;
        font-size: 0.71rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--text-muted, #64748b);
        margin-bottom: 1px;
    }

    .ps-info-value {
        font-size: 0.88rem;
        font-weight: 600;
        color: var(--text-primary, #1e293b);
        word-break: break-word;
        line-height: 1.4;
    }

    .ps-info-value a {
        color: inherit;
        text-decoration: none;
    }

    .ps-info-value a:hover {
        color: var(--theme-primary-bright, #2477F9);
        text-decoration: underline;
    }

    .ps-copy-btn {
        border: 1px solid var(--border-color, #e2e8f0);
        background: var(--body-bg, #f8fafc);
        color: var(--text-muted, #64748b);
        border-radius: 6px;
        padding: 2px 7px;
        font-size: 0.7rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .ps-copy-btn:hover {
        border-color: var(--theme-primary-bright, #2477F9);
        color: var(--theme-primary-bright, #2477F9);
    }

    .ps-profile-footer {
        padding: 16px 22px;
        border-top: 1px solid var(--border-subtle, #edf2f7);
        background: var(--body-bg, #f8fafc);
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    /* Right Side Summary KPI Row */
    .ps-kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }

    @media (max-width: 767.98px) {
        .ps-kpi-grid {
            grid-template-columns: 1fr;
        }
    }

    .ps-kpi-card {
        background: var(--card-bg, #ffffff);
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: 14px;
        padding: 14px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }

    .ps-kpi-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .ps-kpi-blue { background: rgba(36, 119, 249, 0.12); color: #2477F9; }
    .ps-kpi-green { background: rgba(16, 185, 129, 0.12); color: #059669; }
    .ps-kpi-amber { background: rgba(245, 158, 11, 0.14); color: #D97706; }

    .ps-kpi-val {
        font-size: 1.15rem;
        font-weight: 800;
        color: var(--text-primary, #0a1b3f);
        line-height: 1.15;
    }

    .ps-kpi-label {
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--text-muted, #64748b);
    }

    /* Child Student Avatar & Tags */
    .ps-child-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .ps-child-avatar {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: rgba(36, 119, 249, 0.12);
        color: #1757C1;
        font-size: 0.82rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .ps-child-name {
        font-weight: 700;
        color: var(--text-primary, #0a1b3f);
        text-decoration: none;
        display: block;
        line-height: 1.25;
    }

    .ps-child-name:hover {
        color: var(--theme-primary-bright, #2477F9);
        text-decoration: underline;
    }

    .ps-class-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 6px;
        background: rgba(6, 48, 128, 0.08);
        color: var(--theme-primary, #063080);
        font-size: 0.72rem;
        font-weight: 600;
    }

    .ps-actions-group {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        flex-wrap: nowrap;
    }

    .ps-actions-group .btn-table-action {
        width: 32px;
        height: 32px;
        border-radius: 8px;
    }

    .btn-table-action.action-unlink {
        background-color: var(--theme-warning-light, #FFF5E8);
        color: #B45309;
    }

    .btn-table-action.action-unlink:hover {
        background-color: #FDE68A;
        color: #92400E;
        transform: scale(1.08);
    }

    /* Link Student Card */
    .ps-link-box {
        padding: 20px 22px;
    }

    .select2-container--default .select2-selection--single {
        height: 42px !important;
        border: 1px solid var(--border-color, #d8d6de) !important;
        border-radius: 8px !important;
        background-color: var(--card-bg, #ffffff) !important;
        display: flex !important;
        align-items: center !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: var(--text-primary, #1e293b) !important;
        line-height: 40px !important;
        padding-left: 12px !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px !important;
        right: 8px !important;
    }

    /* Dark Mode Overrides */
    body.dark-layout .ps-child-avatar {
        background: rgba(59, 130, 246, 0.22);
        color: #93C5FD;
    }
    body.dark-layout .ps-class-chip {
        background: rgba(59, 130, 246, 0.18);
        color: #93C5FD;
    }
    body.dark-layout .btn-table-action.action-unlink {
        background-color: rgba(245, 158, 11, 0.2) !important;
        color: #FBBF24 !important;
    }
    body.dark-layout .btn-table-action.action-unlink:hover {
        background-color: rgba(245, 158, 11, 0.34) !important;
        color: #FDE68A !important;
    }
    body.dark-layout .select2-dropdown {
        background-color: #1E293B !important;
        border-color: #334155 !important;
        color: #F8FAFC !important;
    }
    body.dark-layout .select2-search--dropdown .select2-search__field {
        background-color: #0F172A !important;
        border-color: #334155 !important;
        color: #F8FAFC !important;
    }
    body.dark-layout .select2-results__option--highlighted[aria-selected] {
        background-color: #2477F9 !important;
    }
</style>
@endpush

@section('content')
@php
    $parentInitials = collect(explode(' ', trim($parent->name)))
        ->filter()
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->take(2)
        ->implode('');
    $parentInitials = $parentInitials !== '' ? mb_strtoupper($parentInitials) : 'P';

    $detail = $parent->parentDetail;
    $linkedChildren = $parent->children->filter(fn ($child) => $child->user !== null)->values();
@endphp

<div class="app-content content">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper">

        <!-- Page Header / Title & Breadcrumbs -->
        <div class="admin-page-header">
            <div class="admin-page-title-wrap">
                <div class="admin-title-row">
                    <h1 class="admin-page-heading">Parent Profile</h1>
                    <nav class="admin-breadcrumbs" aria-label="Breadcrumb">
                        <a href="{{ route('admin.dashboard') }}">Home</a>
                        <span class="breadcrumb-sep">&raquo;</span>
                        <a href="{{ route('admin.parents.index') }}">Parents</a>
                        <span class="breadcrumb-sep">&raquo;</span>
                        <span>{{ $parent->name }}</span>
                    </nav>
                </div>
                <p class="admin-page-subtitle">View parent contact details, account status, and linked student hierarchy</p>
            </div>
            <div class="page-actions d-flex flex-wrap align-items-center" style="gap: 10px;">
                <a href="{{ route('admin.parents.edit', $parent->id) }}" class="btn btn-admin-add">
                    <i data-lucide="pencil" style="width: 16px; height: 16px;"></i>
                    <span>Edit Parent</span>
                </a>
                <a href="{{ route('admin.parents.index') }}" class="btn btn-admin-secondary">
                    <i data-lucide="arrow-left" style="width: 17px; height: 17px;"></i>
                    <span>Back to Parents</span>
                </a>
            </div>
        </div>

        <div class="content-body">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 10px;">
                    <div class="alert-body d-flex align-items-center" style="gap: 8px;">
                        <i data-lucide="check-circle" style="width: 18px; height: 18px;"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 10px;">
                    <div class="alert-body d-flex align-items-center" style="gap: 8px;">
                        <i data-lucide="alert-circle" style="width: 18px; height: 18px;"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <div class="row">
                <!-- Left Column: Parent Information Card -->
                <div class="col-xl-4 col-lg-5 col-12 mb-2">
                    <div class="ps-profile-card">
                        <div class="ps-hero-banner">
                            <span class="ps-hero-role-pill">
                                <i data-lucide="shield" style="width: 13px; height: 13px;"></i>
                                {{ ucfirst($detail?->relation ?: 'Parent / Guardian') }}
                            </span>
                            <span class="font-small-2 font-weight-bold" style="opacity: 0.85;">ID #{{ $parent->id }}</span>
                        </div>

                        <div class="ps-avatar-wrap">
                            <div class="ps-avatar-circle">{{ $parentInitials }}</div>
                            <div>
                                @include('admin.partials.user-status-cell', [
                                    'record' => $parent,
                                    'toggleRoute' => route('admin.parents.toggle-status', $parent->id),
                                ])
                            </div>
                        </div>

                        <div class="ps-identity-block">
                            <h2 class="ps-parent-name">{{ $parent->name }}</h2>
                            <div class="ps-parent-sub">
                                <span>&#64;{{ $parent->username }}</span>
                                <span>&bull;</span>
                                <span>Joined {{ $parent->created_at?->format('d M Y') ?? 'N/A' }}</span>
                            </div>
                        </div>

                        <div class="ps-info-list">
                            <div class="ps-info-row">
                                <span class="ps-info-icon">
                                    <i data-lucide="mail" style="width: 16px; height: 16px;"></i>
                                </span>
                                <div class="ps-info-content">
                                    <span class="ps-info-label">Email Address</span>
                                    <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                        <span class="ps-info-value">
                                            <a href="mailto:{{ $parent->email }}">{{ $parent->email }}</a>
                                        </span>
                                        <button type="button" class="ps-copy-btn" data-copy-text="{{ $parent->email }}" title="Copy email">
                                            <i data-lucide="copy" style="width: 11px; height: 11px;"></i>
                                            <span>Copy</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="ps-info-row">
                                <span class="ps-info-icon">
                                    <i data-lucide="phone" style="width: 16px; height: 16px;"></i>
                                </span>
                                <div class="ps-info-content">
                                    <span class="ps-info-label">Primary Phone</span>
                                    <span class="ps-info-value">
                                        @if(!empty($detail?->phone))
                                            <a href="tel:{{ $detail->phone }}">{{ $detail->phone }}</a>
                                        @else
                                            <span class="text-muted font-italic font-weight-normal">Not provided</span>
                                        @endif
                                    </span>
                                </div>
                            </div>

                            <div class="ps-info-row">
                                <span class="ps-info-icon">
                                    <i data-lucide="phone-call" style="width: 16px; height: 16px;"></i>
                                </span>
                                <div class="ps-info-content">
                                    <span class="ps-info-label">Alternate Phone</span>
                                    <span class="ps-info-value">
                                        @if(!empty($detail?->alternate_phone))
                                            <a href="tel:{{ $detail->alternate_phone }}">{{ $detail->alternate_phone }}</a>
                                        @else
                                            <span class="text-muted font-italic font-weight-normal">Not provided</span>
                                        @endif
                                    </span>
                                </div>
                            </div>

                            <div class="ps-info-row">
                                <span class="ps-info-icon">
                                    <i data-lucide="alert-circle" style="width: 16px; height: 16px;"></i>
                                </span>
                                <div class="ps-info-content">
                                    <span class="ps-info-label">Emergency Contact</span>
                                    <span class="ps-info-value">
                                        @if(!empty($detail?->emergency_contact))
                                            {{ $detail->emergency_contact }}
                                        @else
                                            <span class="text-muted font-italic font-weight-normal">Not provided</span>
                                        @endif
                                    </span>
                                </div>
                            </div>

                            <div class="ps-info-row">
                                <span class="ps-info-icon">
                                    <i data-lucide="map-pin" style="width: 16px; height: 16px;"></i>
                                </span>
                                <div class="ps-info-content">
                                    <span class="ps-info-label">Home Address</span>
                                    <span class="ps-info-value">
                                        @if(!empty($detail?->address))
                                            {!! nl2br(e($detail->address)) !!}
                                        @else
                                            <span class="text-muted font-italic font-weight-normal">Not provided</span>
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="ps-profile-footer">
                            <a href="{{ route('admin.parents.edit', $parent->id) }}" class="btn btn-primary btn-block font-weight-bold">
                                <i data-lucide="pencil" style="width: 15px; height: 15px; vertical-align: middle;" class="mr-25"></i>
                                Edit Parent Profile
                            </a>
                            <button type="button"
                                class="btn btn-outline-danger btn-block font-weight-bold"
                                onclick="confirmDeleteParentProfile('{{ route('admin.parents.destroy', $parent->id) }}', '{{ addslashes($parent->name) }}')">
                                <i data-lucide="trash-2" style="width: 15px; height: 15px; vertical-align: middle;" class="mr-25"></i>
                                Soft Delete Parent
                            </button>
                            <form id="deleteParentProfileForm" action="{{ route('admin.parents.destroy', $parent->id) }}" method="POST" style="display: none;">
                                @csrf
                                @method('DELETE')
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Family Overview, Linked Children & Link Student -->
                <div class="col-xl-8 col-lg-7 col-12">

                    <!-- Compact KPI Summary Strip -->
                    <div class="ps-kpi-grid">
                        <div class="ps-kpi-card">
                            <span class="ps-kpi-icon ps-kpi-blue">
                                <i data-lucide="users" style="width: 20px; height: 20px;"></i>
                            </span>
                            <div>
                                <div class="ps-kpi-val">{{ $linkedChildren->count() }}</div>
                                <div class="ps-kpi-label">Linked {{ \Illuminate\Support\Str::plural('Child', $linkedChildren->count()) }}</div>
                            </div>
                        </div>

                        <div class="ps-kpi-card">
                            <span class="ps-kpi-icon ps-kpi-green">
                                <i data-lucide="user-check" style="width: 20px; height: 20px;"></i>
                            </span>
                            <div>
                                <div class="ps-kpi-val">{{ $parent->isActive() ? 'Active' : 'Inactive' }}</div>
                                <div class="ps-kpi-label">Account Status</div>
                            </div>
                        </div>

                        <div class="ps-kpi-card">
                            <span class="ps-kpi-icon ps-kpi-amber">
                                <i data-lucide="user-plus" style="width: 20px; height: 20px;"></i>
                            </span>
                            <div>
                                <div class="ps-kpi-val">{{ $unassignedStudents->count() }}</div>
                                <div class="ps-kpi-label">Unassigned Students</div>
                            </div>
                        </div>
                    </div>

                    <!-- Linked Children Card -->
                    <div class="card theme-card">
                        <div class="table-header-toolbar">
                            <div class="table-title-area">
                                <h2 class="table-title-text">
                                    <i data-lucide="users" style="color: var(--theme-primary-bright); width: 21px; height: 21px;"></i>
                                    <span>Linked Children</span>
                                </h2>
                                <span class="badge-count-pill">{{ $linkedChildren->count() }} {{ \Illuminate\Support\Str::plural('student', $linkedChildren->count()) }}</span>
                            </div>
                           
                        </div>

                        @if($linkedChildren->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table theme-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Student</th>
                                            <th>Year &amp; Classes</th>
                                            <th>Academic Year</th>
                                            <th>Status</th>
                                            <th class="text-center" style="width: 130px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($linkedChildren as $index => $child)
                                            @php
                                                $childUser = $child->user;
                                                $childInitials = collect(explode(' ', trim($childUser->name)))
                                                    ->filter()
                                                    ->map(fn ($part) => mb_substr($part, 0, 1))
                                                    ->take(2)
                                                    ->implode('');
                                                $childInitials = $childInitials !== '' ? mb_strtoupper($childInitials) : 'S';

                                                $ygRecord = isset($yearGroups) ? $yearGroups->first(function ($yg) use ($child) {
                                                    return (string) $yg->value === (string) $child->group_year
                                                        || (string) $yg->title === (string) $child->group_year;
                                                }) : null;
                                                $yearGroupLabel = $ygRecord
                                                    ? $ygRecord->title
                                                    : ($child->group_year ?: 'N/A');

                                                $academicYearLabel = $academicYears[$child->academic_year]
                                                    ?? ($child->academicYear?->name ?? ($child->academic_year ?: 'N/A'));

                                                $childClasses = $childUser->classes ? $childUser->classes->pluck('name')->values()->all() : [];

                                                $childModalData = [
                                                    'name' => $childUser->name,
                                                    'username' => $childUser->username,
                                                    'email' => $childUser->email,
                                                    'phone' => $child->student_phone ?: 'Not provided',
                                                    'dob' => $child->date_of_birth ? \Carbon\Carbon::parse($child->date_of_birth)->format('d M Y') : 'Not provided',
                                                    'gender' => $child->gender ? ucfirst($child->gender) : 'Not specified',
                                                    'region' => $child->region ?: 'Not specified',
                                                    'year_group' => $yearGroupLabel,
                                                    'academic_year' => $academicYearLabel,
                                                    'classes' => ! empty($childClasses) ? implode(', ', $childClasses) : 'No classes assigned',
                                                    'status' => $childUser->isActive() ? 'Active' : 'Inactive',
                                                    'joined' => $childUser->created_at?->format('d M Y') ?? 'N/A',
                                                    'edit_url' => route('admin.students.edit', $childUser->id),
                                                ];
                                            @endphp
                                            <tr>
                                                <td class="font-weight-bold align-middle">{{ $index + 1 }}</td>
                                                <td class="align-middle">
                                                    <div class="ps-child-cell">
                                                        <span class="ps-child-avatar">{{ $childInitials }}</span>
                                                        <div style="min-width: 0;">
                                                            <a href="{{ route('admin.students.edit', $childUser->id) }}" class="ps-child-name">
                                                                {{ $childUser->name }}
                                                            </a>
                                                            <div class="font-small-2 text-muted text-truncate" style="max-width: 220px;">
                                                                {{ $childUser->email }}
                                                            </div>
                                                            @if(!empty($child->student_phone))
                                                                <div class="font-small-1 text-muted">{{ $child->student_phone }}</div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="align-middle">
                                                    <div class="font-weight-bold font-small-3 mb-25">{{ $yearGroupLabel }}</div>
                                                    @if(!empty($childClasses))
                                                        <div class="d-flex flex-wrap" style="gap: 4px;">
                                                            @foreach($childClasses as $cName)
                                                                <span class="ps-class-chip">{{ $cName }}</span>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="font-small-1 text-muted">No class assigned</span>
                                                    @endif
                                                </td>
                                                <td class="align-middle">
                                                    <span class="font-weight-bold font-small-3">{{ $academicYearLabel }}</span>
                                                    @if(!empty($child->gender))
                                                        <span class="d-block font-small-1 text-muted">{{ ucfirst($child->gender) }}</span>
                                                    @endif
                                                </td>
                                                <td class="align-middle">
                                                    @if($childUser->isActive())
                                                        <span class="status-pill status-active">
                                                            <span class="status-dot"></span> Active
                                                        </span>
                                                    @else
                                                        <span class="status-pill status-inactive">
                                                            <span class="status-dot"></span> Inactive
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="align-middle text-center" style="white-space: nowrap;">
                                                    <div class="ps-actions-group">
                                                        <button type="button"
                                                            class="btn-table-action action-view"
                                                            data-toggle="tooltip"
                                                            data-placement="top"
                                                            title="View Student Details"
                                                            aria-label="View Student Details"
                                                            data-child="{{ json_encode($childModalData) }}"
                                                            onclick="openChildDetailModal(JSON.parse(this.dataset.child))">
                                                            <i data-lucide="eye" style="width: 15px; height: 15px;"></i>
                                                        </button>

                                                        <a href="{{ route('admin.students.edit', $childUser->id) }}"
                                                            class="btn-table-action action-edit"
                                                            data-toggle="tooltip"
                                                            data-placement="top"
                                                            title="Edit Student"
                                                            aria-label="Edit Student">
                                                            <i data-lucide="pencil" style="width: 15px; height: 15px;"></i>
                                                        </a>

                                                        <button type="button"
                                                            class="btn-table-action action-unlink"
                                                            data-toggle="tooltip"
                                                            data-placement="top"
                                                            title="Unlink from Parent"
                                                            aria-label="Unlink Student"
                                                            data-form-id="unlink-student-form-{{ $childUser->id }}"
                                                            data-student-name="{{ $childUser->name }}"
                                                            onclick="confirmUnlinkChild(this.dataset.formId, this.dataset.studentName)">
                                                            <i data-lucide="unlink" style="width: 15px; height: 15px;"></i>
                                                        </button>
                                                    </div>

                                                    <form id="unlink-student-form-{{ $childUser->id }}"
                                                        action="{{ route('admin.parents.unlink-student', [$parent->id, $childUser->id]) }}"
                                                        method="POST"
                                                        style="display: none;">
                                                        @csrf
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-4 px-3">
                                <div class="mb-1" style="opacity: 0.4;">
                                    <i data-lucide="users" style="width: 44px; height: 44px;"></i>
                                </div>
                                <h5 class="font-weight-bold mb-50">No Children Linked Yet</h5>
                                <p class="text-muted font-small-3 mb-2">
                                    Link an existing unassigned student below or create a new student account assigned to this parent.
                                </p>
                                <a href="{{ route('admin.students.create') }}" class="btn btn-sm btn-outline-primary font-weight-bold">
                                    <i data-lucide="user-plus" style="width: 14px; height: 14px; vertical-align: middle;" class="mr-25"></i>
                                    Create New Student
                                </a>
                            </div>
                        @endif
                    </div>

                    <!-- Link Existing Student Card -->
                    <div class="card theme-card" id="linkStudentSection">
                        <div class="table-header-toolbar">
                            <div class="table-title-area">
                                <h2 class="table-title-text">
                                    <i data-lucide="link" style="color: var(--theme-primary-bright); width: 20px; height: 20px;"></i>
                                    <span>Link an Existing Student</span>
                                </h2>
                                <span class="badge-count-pill">{{ $unassignedStudents->count() }} available</span>
                            </div>
                        </div>

                        <div class="ps-link-box">
                            @if($unassignedStudents->isNotEmpty())
                                <form action="{{ route('admin.parents.link-student', $parent->id) }}" method="POST">
                                    @csrf
                                    <div class="row align-items-end">
                                        <div class="col-md-8 col-12 mb-1 mb-md-0">
                                            <label for="link_student_id" class="filter-label">Select Unassigned Student</label>
                                            <select class="form-control select2 @error('student_id') is-invalid @enderror"
                                                id="link_student_id"
                                                name="student_id"
                                                required>
                                                <option value="">-- Search by student name or email --</option>
                                                @foreach($unassignedStudents as $student)
                                                    <option value="{{ $student->id }}" {{ old('student_id') == $student->id ? 'selected' : '' }}>
                                                        {{ $student->name }} ({{ $student->email }})@if($student->username) &bull; &#64;{{ $student->username }}@endif
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('student_id')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="col-md-4 col-12">
                                            <button type="submit" class="btn btn-success btn-block font-weight-bold" style="height: 42px; border-radius: 8px;">
                                                <i data-lucide="link" style="width: 15px; height: 15px; vertical-align: middle;" class="mr-25"></i>
                                                Link Student
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            @else
                                <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
                                    <div>
                                        <div class="font-weight-bold mb-25">All students already have a linked parent</div>
                                        <div class="font-small-3 text-muted">Create a new student account if you need to add another child to this family.</div>
                                    </div>
                                    <a href="{{ route('admin.students.create') }}" class="btn btn-sm btn-outline-primary font-weight-bold">
                                        <i data-lucide="plus" style="width: 14px; height: 14px; vertical-align: middle;" class="mr-25"></i>
                                        Create New Student
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Child Student Quick View Modal -->
<div class="modal fade" id="childDetailModal" tabindex="-1" role="dialog" aria-labelledby="childDetailModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden; border: none; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #063080 0%, #1757C1 100%);">
                <h5 class="modal-title text-white font-weight-bold d-flex align-items-center" id="childDetailModalTitle" style="gap: 8px;">
                    <i data-lucide="user" style="width: 18px; height: 18px;"></i>
                    <span>Student Details</span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3" id="childDetailModalBody"></div>
            <div class="modal-footer" style="background: var(--body-bg, #f8fafc);">
                <a href="#" id="childModalEditBtn" class="btn btn-primary font-weight-bold">
                    <i data-lucide="pencil" style="width: 14px; height: 14px; vertical-align: middle;" class="mr-25"></i>
                    Edit Student
                </a>
                <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('theme/app-assets/vendors/js/forms/select/select2.full.min.js') }}"></script>
@include('admin.partials.user-lifecycle-scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        if (typeof $.fn.select2 === 'function') {
            $('#link_student_id').select2({
                placeholder: '-- Search by student name or email --',
                allowClear: true,
                width: '100%'
            });
        }

        if (typeof $.fn.tooltip === 'function') {
            $('[data-toggle="tooltip"]').tooltip({
                trigger: 'hover',
                container: 'body'
            }).on('click', function () {
                $(this).tooltip('hide');
            });
        }

        document.querySelectorAll('[data-copy-text]').forEach(btn => {
            btn.addEventListener('click', function () {
                const value = this.getAttribute('data-copy-text');
                if (!value || !navigator.clipboard) return;
                navigator.clipboard.writeText(value).then(() => {
                    const labelEl = this.querySelector('span');
                    if (!labelEl) return;
                    const original = labelEl.textContent;
                    labelEl.textContent = 'Copied!';
                    setTimeout(() => { labelEl.textContent = original; }, 1400);
                });
            });
        });
    });

    function openChildDetailModal(child) {
        const esc = window.escapeHtml || (v => String(v ?? ''));
        document.getElementById('childModalEditBtn').setAttribute('href', child.edit_url || '#');

        const statusBadge = child.status === 'Active'
            ? '<span class="status-pill status-active"><span class="status-dot"></span> Active</span>'
            : '<span class="status-pill status-inactive"><span class="status-dot"></span> Inactive</span>';

        document.getElementById('childDetailModalBody').innerHTML = `
            <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                <div>
                    <h5 class="font-weight-bold mb-25">${esc(child.name)}</h5>
                    <small class="text-muted">&#64;${esc(child.username)}</small>
                </div>
                ${statusBadge}
            </div>
            <div class="row font-small-3">
                <div class="col-6 mb-1"><small class="text-muted d-block">Email</small><strong>${esc(child.email)}</strong></div>
                <div class="col-6 mb-1"><small class="text-muted d-block">Phone</small><strong>${esc(child.phone)}</strong></div>
                <div class="col-6 mb-1"><small class="text-muted d-block">Year Group</small><strong>${esc(child.year_group)}</strong></div>
                <div class="col-6 mb-1"><small class="text-muted d-block">Academic Year</small><strong>${esc(child.academic_year)}</strong></div>
                <div class="col-6 mb-1"><small class="text-muted d-block">Date of Birth</small><strong>${esc(child.dob)}</strong></div>
                <div class="col-6 mb-1"><small class="text-muted d-block">Gender</small><strong>${esc(child.gender)}</strong></div>
                <div class="col-6 mb-1"><small class="text-muted d-block">Region</small><strong>${esc(child.region)}</strong></div>
                <div class="col-6 mb-1"><small class="text-muted d-block">Joined</small><strong>${esc(child.joined)}</strong></div>
                <div class="col-12 mt-50"><small class="text-muted d-block">Enrolled Classes</small><strong>${esc(child.classes)}</strong></div>
            </div>
        `;

        $('#childDetailModal').modal('show');
    }

    function confirmUnlinkChild(formId, studentName) {
        const form = document.getElementById(formId);
        if (!form) return;

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Unlink Student?',
                html: `Are you sure you want to unlink <strong>${escapeHtml(studentName)}</strong> from this parent?<br><small>The student account will remain active and can be linked to another parent later.</small>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#F3A521',
                cancelButtonColor: '#7A8499',
                confirmButtonText: 'Yes, Unlink',
                cancelButtonText: 'Cancel',
                reverseButtons: true,
                customClass: {
                    confirmButton: 'btn btn-warning text-white font-weight-bold px-2 py-1',
                    cancelButton: 'btn btn-secondary font-weight-bold px-2 py-1 mr-1'
                },
                buttonsStyling: false
            }).then(result => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        } else if (confirm('Unlink ' + studentName + ' from this parent?')) {
            form.submit();
        }
    }

    function confirmDeleteParentProfile(deleteUrl, parentName) {
        const fallbackForm = document.getElementById('deleteParentProfileForm');

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Soft Delete Parent?',
                html: `Are you sure you want to soft delete <strong>${escapeHtml(parentName)}</strong>?<br><small>Linked children will be unlinked first, and the parent can be restored later from Soft Deleted.</small>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#FA2833',
                cancelButtonColor: '#7A8499',
                confirmButtonText: 'Yes, Soft Delete',
                cancelButtonText: 'Cancel',
                reverseButtons: true,
                customClass: {
                    confirmButton: 'btn btn-danger font-weight-bold px-2 py-1',
                    cancelButton: 'btn btn-secondary font-weight-bold px-2 py-1 mr-1'
                },
                buttonsStyling: false
            }).then(result => {
                if (!result.isConfirmed) return;

                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                fetch(deleteUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json().then(data => ({ ok: res.ok, data })).catch(() => ({ ok: res.ok, data: {} })))
                .then(({ ok, data }) => {
                    if (ok) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Soft Deleted!',
                            text: data.message || 'Parent soft-deleted successfully.',
                            timer: 1300,
                            showConfirmButton: false
                        }).then(() => {
                            window.location.href = '{{ route("admin.parents.index") }}';
                        });
                    } else if (fallbackForm) {
                        fallbackForm.submit();
                    }
                })
                .catch(() => {
                    if (fallbackForm) fallbackForm.submit();
                });
            });
        } else if (confirm('Soft delete ' + parentName + '?')) {
            if (fallbackForm) fallbackForm.submit();
        }
    }
</script>
@endpush

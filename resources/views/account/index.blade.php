@extends('layouts.app')

@section('title', 'My Account - Aspire Learners')

@php
    $studentAcademic = $studentAcademic ?? null;
    $parentInfo = $parentInfo ?? null;

    $isStudent = $user->isStudent();
    $isParent = $user->isParent();

    $securityTabActive = session('tab') === 'security'
        || $errors->has('current_password')
        || $errors->has('password');

    $nameParts = collect(preg_split('/\s+/', trim((string) $user->name)))->filter();
    $userInitials = $nameParts->count() >= 2
        ? mb_strtoupper(mb_substr($nameParts->first(), 0, 1) . mb_substr($nameParts->last(), 0, 1))
        : mb_strtoupper(mb_substr((string) $user->name, 0, 2) ?: 'U');

    $rawDob = old('date_of_birth', $user->studentDetail?->date_of_birth);
    $dobValue = '';
    if (filled($rawDob)) {
        try {
            $dobValue = \Carbon\Carbon::parse($rawDob)->format('Y-m-d');
        } catch (\Throwable $e) {
            $dobValue = is_string($rawDob) ? substr($rawDob, 0, 10) : '';
        }
    }

    $roleBadgeClass = match ($user->role) {
        'admin' => 'acc-role-admin',
        'student' => 'acc-role-student',
        'tutor' => 'acc-role-tutor',
        'parent' => 'acc-role-parent',
        default => 'acc-role-default',
    };

    $assignedClasses = $studentAcademic['classes'] ?? collect();
    $classSummaryText = $assignedClasses->isNotEmpty()
        ? $assignedClasses->pluck('name')->filter()->join(', ')
        : 'Not Assigned';
    $groupYearText = filled($studentAcademic['group_year'] ?? null)
        ? $studentAcademic['group_year']
        : 'Not Assigned';
    $academicYearText = filled($studentAcademic['academic_year'] ?? null)
        ? $studentAcademic['academic_year']
        : 'Not Assigned';
    $regionText = filled($studentAcademic['region'] ?? null)
        ? $studentAcademic['region']
        : 'Not Specified';

    $parentInitials = 'PG';
    if ($parentInfo && filled($parentInfo['name'] ?? null)) {
        $pParts = collect(preg_split('/\s+/', trim((string) $parentInfo['name'])))->filter();
        $parentInitials = $pParts->count() >= 2
            ? mb_strtoupper(mb_substr($pParts->first(), 0, 1) . mb_substr($pParts->last(), 0, 1))
            : mb_strtoupper(mb_substr((string) $parentInfo['name'], 0, 2));
    }
@endphp

@push('styles')
    <style>
        /* ==========================================================================
           MY ACCOUNT - ASPIRE LEARNERS MODERN UI/UX (LIGHT & DARK MODE)
           ========================================================================== */
        .acc-page {
            --acc-surface: #ffffff;
            --acc-surface-soft: #f8fafd;
            --acc-border: #e6edf7;
            --acc-border-strong: #d5e0f0;
            --acc-title: #063080;
            --acc-text: #1e293b;
            --acc-muted: #64748b;
            --acc-input-bg: #f8fafd;
            --acc-input-border: #dbe4f0;
            --acc-shadow: 0 4px 20px rgba(6, 48, 128, 0.05);
        }

        body.dark-layout .acc-page,
        html[data-theme="dark"] .acc-page {
            --acc-surface: #1e293b;
            --acc-surface-soft: #0f172a;
            --acc-border: #334155;
            --acc-border-strong: #475569;
            --acc-title: #f8fafc;
            --acc-text: #e2e8f0;
            --acc-muted: #94a3b8;
            --acc-input-bg: #0f172a;
            --acc-input-border: #334155;
            --acc-shadow: 0 8px 26px rgba(0, 0, 0, 0.28);
        }

        /* Page Top Header */
        .acc-page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 1.35rem;
        }

        .acc-page-title {
            color: var(--acc-title);
            font-size: 1.95rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            line-height: 1.2;
            margin: 0 0 4px;
        }

        .acc-page-subtitle {
            color: var(--acc-muted);
            font-size: 0.94rem;
            font-weight: 500;
            margin: 0;
        }

        .acc-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .acc-header-pill-btn {
            background-color: var(--acc-surface);
            border: 1px solid var(--acc-border-strong);
            color: var(--acc-text) !important;
            border-radius: 12px;
            padding: 9px 16px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none !important;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            transition: all 0.2s ease;
        }

        .acc-header-pill-btn:hover {
            border-color: #2477F9;
            color: #2477F9 !important;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(36, 119, 249, 0.14);
        }

        /* Alerts */
        .acc-page .acc-alert {
            border-radius: 14px;
            border-width: 1px;
            padding: 14px 18px;
            margin-bottom: 1.25rem;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
        }

        /* Hero Identity Banner */
        .acc-hero-banner {
            background: linear-gradient(135deg, #063080 0%, #1757C1 55%, #2477F9 100%);
            border-radius: 20px;
            padding: 26px 28px;
            position: relative;
            overflow: hidden;
            color: #ffffff;
            box-shadow: 0 12px 32px rgba(6, 48, 128, 0.2);
            margin-bottom: 1.4rem;
        }

        .acc-hero-banner::before {
            content: '';
            position: absolute;
            top: -65px;
            right: 140px;
            width: 240px;
            height: 240px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(251, 218, 51, 0.18) 0%, rgba(251, 218, 51, 0) 70%);
            pointer-events: none;
        }

        .acc-hero-banner::after {
            content: '';
            position: absolute;
            bottom: -90px;
            right: -30px;
            width: 280px;
            height: 280px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.12) 0%, rgba(255, 255, 255, 0) 70%);
            pointer-events: none;
        }

        .acc-hero-inner {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            flex-wrap: wrap;
        }

        .acc-hero-identity {
            display: flex;
            align-items: center;
            gap: 20px;
            min-width: 0;
            flex: 1 1 360px;
        }

        .acc-hero-avatar-wrap {
            position: relative;
            flex-shrink: 0;
        }

        .acc-hero-avatar {
            width: 80px;
            height: 80px;
            border-radius: 22px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.26) 0%, rgba(255, 255, 255, 0.1) 100%);
            border: 2px solid rgba(255, 255, 255, 0.42);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: 0.5px;
            color: #ffffff;
            box-shadow: 0 8px 20px rgba(4, 21, 56, 0.28);
        }

        .acc-hero-status-dot {
            position: absolute;
            bottom: -3px;
            right: -3px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 3px solid #1757C1;
            background: #22c55e;
        }

        .acc-hero-status-dot.is-inactive {
            background: #ef4444;
        }

        .acc-hero-title-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 6px;
        }

        .acc-hero-name {
            color: #ffffff !important;
            font-size: 1.55rem;
            font-weight: 800;
            letter-spacing: -0.3px;
            margin: 0;
            line-height: 1.2;
        }

        .acc-hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 11px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .acc-role-student {
            background: #FBDA33;
            color: #063080;
        }

        .acc-role-admin {
            background: #FA2833;
            color: #ffffff;
        }

        .acc-role-tutor {
            background: #22c55e;
            color: #ffffff;
        }

        .acc-role-parent {
            background: #f59e0b;
            color: #0f172a;
        }

        .acc-role-default {
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }

        .acc-code-pill {
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #ffffff;
        }

        .acc-hero-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.88);
        }

        .acc-hero-meta-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Student Quick Academic Snapshot inside Hero */
        .acc-hero-academic-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(120px, 1fr));
            gap: 10px;
            flex: 0 1 auto;
            min-width: 390px;
        }

        .acc-hero-stat-chip {
            background: rgba(255, 255, 255, 0.13);
            border: 1px solid rgba(255, 255, 255, 0.24);
            backdrop-filter: blur(8px);
            border-radius: 14px;
            padding: 11px 14px;
            transition: background 0.2s ease, transform 0.2s ease;
        }

        .acc-hero-stat-chip:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }

        .acc-hero-stat-label {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: rgba(255, 255, 255, 0.78);
            margin-bottom: 4px;
        }

        .acc-hero-stat-value {
            font-size: 0.94rem;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Modern Pill Tab Switcher */
        .acc-tabs-bar {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--acc-surface);
            border: 1px solid var(--acc-border);
            border-radius: 14px;
            padding: 6px;
            box-shadow: 0 2px 10px rgba(6, 48, 128, 0.04);
            margin-bottom: 1.35rem;
        }

        .acc-tabs-bar .nav-item {
            margin: 0;
        }

        .acc-page .acc-tabs-bar .nav-item .nav-link,
        body.dark-layout .acc-page .acc-tabs-bar .nav-item .nav-link {
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--acc-muted);
            background: transparent;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }

        .acc-page .acc-tabs-bar .nav-item .nav-link:hover:not(.active),
        body.dark-layout .acc-page .acc-tabs-bar .nav-item .nav-link:hover:not(.active) {
            background: var(--acc-surface-soft);
            color: var(--acc-title);
        }

        .acc-page .acc-tabs-bar .nav-item .nav-link.active,
        body.dark-layout .acc-page .acc-tabs-bar .nav-item .nav-link.active {
            background: linear-gradient(135deg, #2477F9 0%, #1757C1 100%);
            color: #ffffff !important;
            box-shadow: 0 4px 14px rgba(36, 119, 249, 0.28);
        }

        .acc-page .acc-tabs-bar ~ .tab-content .tab-pane,
        body.dark-layout .acc-page .acc-tabs-bar ~ .tab-content .tab-pane {
            background-color: transparent;
        }

        .acc-page .min-w-0 {
            min-width: 0;
        }

        /* Clean Section Cards (Avoid Vuexy .card dark overrides) */
        .acc-card {
            background-color: var(--acc-surface);
            border: 1px solid var(--acc-border);
            border-radius: 18px;
            box-shadow: var(--acc-shadow);
            overflow: hidden;
            transition: box-shadow 0.2s ease, border-color 0.2s ease;
        }

        .acc-card-header {
            padding: 20px 24px 16px;
            border-bottom: 1px solid var(--acc-border);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .acc-card-title-group {
            display: flex;
            align-items: center;
            gap: 13px;
            min-width: 0;
        }

        .acc-card-icon-box {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .acc-icon-blue {
            background: #EBF3FF;
            color: #2477F9;
        }

        .acc-icon-amber {
            background: #FFF5E8;
            color: #D97706;
        }

        .acc-icon-green {
            background: #DCFCE7;
            color: #16A34A;
        }

        .acc-icon-purple {
            background: #EDE9FE;
            color: #7C3AED;
        }

        body.dark-layout .acc-icon-blue {
            background: rgba(36, 119, 249, 0.18);
            color: #60A5FA;
        }

        body.dark-layout .acc-icon-amber {
            background: rgba(245, 158, 11, 0.18);
            color: #FBBF24;
        }

        body.dark-layout .acc-icon-green {
            background: rgba(16, 185, 129, 0.18);
            color: #34D399;
        }

        body.dark-layout .acc-icon-purple {
            background: rgba(139, 92, 246, 0.18);
            color: #A78BFA;
        }

        .acc-card-title {
            color: var(--acc-title);
            font-size: 1.06rem;
            font-weight: 800;
            margin: 0 0 2px;
            line-height: 1.3;
        }

        .acc-card-subtitle {
            color: var(--acc-muted);
            font-size: 0.82rem;
            margin: 0;
            line-height: 1.35;
        }

        .acc-mode-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.25px;
            white-space: nowrap;
        }

        .acc-badge-editable {
            background: #EAF8F0;
            color: #15803D;
            border: 1px solid #BBF7D0;
        }

        .acc-badge-readonly {
            background: #F1F5F9;
            color: #475569;
            border: 1px solid #E2E8F0;
        }

        body.dark-layout .acc-badge-editable {
            background: rgba(16, 185, 129, 0.16);
            color: #34D399;
            border-color: rgba(16, 185, 129, 0.3);
        }

        body.dark-layout .acc-badge-readonly {
            background: rgba(148, 163, 184, 0.14);
            color: #CBD5E1;
            border-color: rgba(148, 163, 184, 0.25);
        }

        .acc-card-body {
            padding: 22px 24px;
        }

        /* Form Section Labels & Controls */
        .acc-section-label {
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: var(--acc-muted);
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .acc-section-label::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--acc-border);
        }

        .acc-page .acc-label {
            display: block;
            font-size: 0.83rem;
            font-weight: 600;
            color: var(--acc-text);
            margin-bottom: 6px;
        }

        .acc-page input.acc-control,
        .acc-page select.acc-control,
        body.dark-layout .acc-page input.acc-control,
        body.dark-layout .acc-page select.acc-control {
            height: 44px;
            border-radius: 11px;
            background-color: var(--acc-input-bg);
            border: 1.5px solid var(--acc-input-border);
            color: var(--acc-text);
            font-size: 0.9rem;
            font-weight: 500;
            padding: 0 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }

        .acc-page input.acc-control:focus,
        .acc-page select.acc-control:focus,
        body.dark-layout .acc-page input.acc-control:focus,
        body.dark-layout .acc-page select.acc-control:focus {
            background-color: var(--acc-surface);
            border-color: #2477F9;
            box-shadow: 0 0 0 3px rgba(36, 119, 249, 0.14);
            color: var(--acc-text);
        }

        .acc-page .input-group .acc-input-prefix {
            background-color: var(--acc-surface-soft);
            border: 1.5px solid var(--acc-input-border);
            border-right: none;
            border-radius: 11px 0 0 11px;
            color: var(--acc-muted);
            font-weight: 700;
            padding: 0 13px;
        }

        .acc-page .input-group input.acc-control {
            border-radius: 0 11px 11px 0;
        }

        .acc-readonly-field-box {
            height: 44px;
            border-radius: 11px;
            background-color: var(--acc-surface-soft);
            border: 1.5px dashed var(--acc-border-strong);
            padding: 0 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            color: var(--acc-text);
            font-size: 0.9rem;
            font-weight: 600;
        }

        .acc-form-footer {
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid var(--acc-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .acc-btn-primary {
            background: linear-gradient(135deg, #2477F9 0%, #1757C1 100%) !important;
            border: none !important;
            color: #ffffff !important;
            border-radius: 11px !important;
            padding: 11px 24px !important;
            font-size: 0.9rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 6px 16px rgba(36, 119, 249, 0.28);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .acc-btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(36, 119, 249, 0.36);
            color: #ffffff !important;
        }

        .acc-btn-primary:disabled {
            opacity: 0.7;
            transform: none;
            cursor: not-allowed;
        }

        /* Read-Only Academic Info Tiles */
        .acc-academic-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .acc-academic-tile {
            background: var(--acc-surface-soft);
            border: 1px solid var(--acc-border);
            border-radius: 14px;
            padding: 14px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            min-width: 0;
        }

        .acc-academic-tile.is-full {
            grid-column: 1 / -1;
        }

        .acc-tile-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .acc-tile-body {
            min-width: 0;
            flex: 1;
        }

        .acc-tile-label {
            font-size: 0.73rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.45px;
            color: var(--acc-muted);
            margin-bottom: 3px;
        }

        .acc-tile-value {
            font-size: 0.96rem;
            font-weight: 700;
            color: var(--acc-title);
            line-height: 1.35;
            word-break: break-word;
        }

        .acc-class-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 2px;
        }

        .acc-class-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 8px;
            background: #EBF3FF;
            border: 1px solid #BFDBFE;
            color: #063080;
            font-size: 0.84rem;
            font-weight: 700;
        }

        body.dark-layout .acc-class-chip {
            background: rgba(36, 119, 249, 0.2);
            border-color: rgba(96, 165, 250, 0.35);
            color: #DBEAFE;
        }

        .acc-empty-val {
            color: var(--acc-muted);
            font-weight: 600;
            font-style: italic;
            font-size: 0.88rem;
        }

        /* Read-Only Parent Information Card */
        .acc-parent-banner {
            background: var(--acc-surface-soft);
            border: 1px solid var(--acc-border);
            border-radius: 14px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 14px;
        }

        .acc-parent-avatar {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: linear-gradient(135deg, #F3A521 0%, #D97706 100%);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            font-weight: 800;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(243, 165, 33, 0.28);
        }

        .acc-parent-name {
            color: var(--acc-title);
            font-size: 1rem;
            font-weight: 800;
            margin: 0 0 3px;
            line-height: 1.25;
        }

        .acc-relation-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 9px;
            border-radius: 999px;
            background: #FFF5E8;
            border: 1px solid #FDE68A;
            color: #B45309;
            font-size: 0.72rem;
            font-weight: 700;
        }

        body.dark-layout .acc-relation-pill {
            background: rgba(245, 158, 11, 0.18);
            border-color: rgba(251, 191, 36, 0.35);
            color: #FCD34D;
        }

        .acc-readonly-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .acc-readonly-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 12px;
            border-radius: 11px;
            background: var(--acc-surface-soft);
            border: 1px solid var(--acc-border);
        }

        .acc-readonly-key {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--acc-muted);
            flex-shrink: 0;
        }

        .acc-readonly-val {
            font-size: 0.86rem;
            font-weight: 700;
            color: var(--acc-text);
            text-align: right;
            word-break: break-word;
        }

        .acc-readonly-note {
            margin-top: 14px;
            padding: 10px 12px;
            border-radius: 10px;
            background: rgba(36, 119, 249, 0.06);
            border: 1px solid rgba(36, 119, 249, 0.15);
            color: var(--acc-muted);
            font-size: 0.78rem;
            line-height: 1.45;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .acc-readonly-note i {
            color: #2477F9;
            margin-top: 2px;
            flex-shrink: 0;
        }

        .acc-empty-state {
            border: 1.5px dashed var(--acc-border-strong);
            border-radius: 14px;
            padding: 24px 18px;
            text-align: center;
            background: var(--acc-surface-soft);
        }

        .acc-empty-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: var(--acc-surface);
            border: 1px solid var(--acc-border);
            color: var(--acc-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 10px;
        }

        /* Password & Security Enhancements */
        .acc-password-wrap {
            position: relative;
        }

        .acc-password-wrap input.acc-control {
            padding-right: 44px;
        }

        .acc-toggle-pw-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: var(--acc-muted);
            cursor: pointer;
            padding: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s ease;
        }

        .acc-toggle-pw-btn:hover {
            color: #2477F9;
        }

        .acc-pw-meter-box {
            margin-top: 10px;
            padding: 12px 14px;
            border-radius: 12px;
            background: var(--acc-surface-soft);
            border: 1px solid var(--acc-border);
        }

        .acc-pw-track {
            height: 6px;
            border-radius: 999px;
            background: var(--acc-border);
            overflow: hidden;
            margin-bottom: 10px;
        }

        .acc-pw-fill {
            height: 100%;
            width: 0;
            border-radius: 999px;
            transition: width 0.25s ease, background-color 0.25s ease;
        }

        .acc-pw-rules {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .acc-pw-rule {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--acc-muted);
            padding: 3px 9px;
            border-radius: 999px;
            background: var(--acc-surface);
            border: 1px solid var(--acc-border);
            transition: all 0.2s ease;
        }

        .acc-pw-rule.is-met {
            color: #15803D;
            background: #EAF8F0;
            border-color: #BBF7D0;
        }

        body.dark-layout .acc-pw-rule.is-met {
            color: #34D399;
            background: rgba(16, 185, 129, 0.16);
            border-color: rgba(16, 185, 129, 0.35);
        }

        .acc-guideline-item {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding: 10px 0;
            border-bottom: 1px solid var(--acc-border);
        }

        .acc-guideline-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .acc-guideline-check {
            width: 24px;
            height: 24px;
            border-radius: 8px;
            background: #EAF8F0;
            color: #16A34A;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            flex-shrink: 0;
            margin-top: 1px;
        }

        body.dark-layout .acc-guideline-check {
            background: rgba(16, 185, 129, 0.16);
            color: #34D399;
        }

        @media (max-width: 1199.98px) {
            .acc-hero-academic-grid {
                min-width: 100%;
            }
        }

        @media (max-width: 767.98px) {
            .acc-hero-banner {
                padding: 20px;
            }
            .acc-hero-avatar {
                width: 64px;
                height: 64px;
                font-size: 1.4rem;
                border-radius: 18px;
            }
            .acc-hero-academic-grid {
                grid-template-columns: 1fr;
                min-width: 100%;
            }
            .acc-tabs-bar {
                display: flex;
                width: 100%;
            }
            .acc-tabs-bar .nav-item {
                flex: 1;
            }
            .acc-page .acc-tabs-bar .nav-link {
                width: 100%;
                justify-content: center;
                padding: 9px 12px;
                font-size: 0.82rem;
            }
            .acc-card-header,
            .acc-card-body {
                padding: 18px;
            }
            .acc-academic-grid {
                grid-template-columns: 1fr;
            }
            .acc-readonly-row {
                flex-direction: column;
                gap: 4px;
            }
            .acc-readonly-val {
                text-align: left;
            }
        }
    </style>
@endpush

@section('content')
    <div class="app-content content">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper">
            <div class="content-body acc-page">

                <!-- Page Header -->
                <div class="acc-page-header">
                    <div>
                        <h1 class="acc-page-title">My Account</h1>
                        <p class="acc-page-subtitle">
                            @if($isStudent)
                                Manage your personal profile, view your class &amp; academic placement, and check parent/guardian records.
                            @else
                                Manage your personal identification, contact details, and account security.
                            @endif
                        </p>
                    </div>
                    <div class="acc-header-actions">
                        <a href="{{ route('settings.index') }}" class="acc-header-pill-btn">
                            <i class="feather icon-sliders"></i>
                            <span>Preferences</span>
                        </a>
                        <a href="{{ route('dashboard') }}" class="acc-header-pill-btn">
                            <i class="feather icon-home"></i>
                            <span>Dashboard</span>
                        </a>
                    </div>
                </div>

                <!-- Flash Alerts -->
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show acc-alert" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="feather icon-check-circle mr-2 font-medium-2"></i>
                            <span class="font-weight-bold">{{ session('success') }}</span>
                        </div>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show acc-alert" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="feather icon-alert-triangle mr-2 font-medium-2"></i>
                            <span class="font-weight-bold">{{ session('error') }}</span>
                        </div>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show acc-alert" role="alert">
                        <div class="d-flex align-items-center mb-1">
                            <i class="feather icon-alert-circle mr-2 font-medium-2"></i>
                            <strong>Please resolve the following errors:</strong>
                        </div>
                        <ul class="mb-0 pl-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                <!-- Account Hero Banner -->
                <div class="acc-hero-banner">
                    <div class="acc-hero-inner">
                        <div class="acc-hero-identity">
                            <div class="acc-hero-avatar-wrap">
                                <div class="acc-hero-avatar">{{ $userInitials }}</div>
                                <span class="acc-hero-status-dot {{ $user->isActive() ? '' : 'is-inactive' }}"
                                    title="{{ $user->isActive() ? 'Active Account' : 'Inactive Account' }}"></span>
                            </div>

                            <div class="min-w-0">
                                <div class="acc-hero-title-row">
                                    <h2 class="acc-hero-name">{{ $user->name }}</h2>
                                    <span class="acc-hero-pill {{ $roleBadgeClass }}">
                                        {{ ucfirst($user->role) }}
                                    </span>
                                    @if($isStudent && !empty($studentAcademic['student_code']))
                                        <span class="acc-hero-pill acc-code-pill">
                                            {{ $studentAcademic['student_code'] }}
                                        </span>
                                    @endif
                                </div>

                                <div class="acc-hero-meta">
                                    <span class="acc-hero-meta-item">
                                        <i class="feather icon-at-sign"></i>
                                        <span>{{ $user->username }}</span>
                                    </span>
                                    <span class="acc-hero-meta-item">
                                        <i class="feather icon-mail"></i>
                                        <span>{{ $user->email }}</span>
                                    </span>
                                    <span class="acc-hero-meta-item">
                                        <i class="feather icon-calendar"></i>
                                        <span>Joined {{ $user->created_at ? $user->created_at->format('M Y') : 'Recently' }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        @if($isStudent)
                            <div class="acc-hero-academic-grid" aria-label="Academic placement summary">
                                <div class="acc-hero-stat-chip">
                                    <div class="acc-hero-stat-label">
                                        <i class="feather icon-layers"></i>
                                        <span>Class</span>
                                    </div>
                                    <div class="acc-hero-stat-value" title="{{ $classSummaryText }}">
                                        {{ $classSummaryText }}
                                    </div>
                                </div>

                                <div class="acc-hero-stat-chip">
                                    <div class="acc-hero-stat-label">
                                        <i class="feather icon-award"></i>
                                        <span>Group Year</span>
                                    </div>
                                    <div class="acc-hero-stat-value" title="{{ $groupYearText }}">
                                        {{ $groupYearText }}
                                    </div>
                                </div>

                                <div class="acc-hero-stat-chip">
                                    <div class="acc-hero-stat-label">
                                        <i class="feather icon-calendar"></i>
                                        <span>Academic Year</span>
                                    </div>
                                    <div class="acc-hero-stat-value" title="{{ $academicYearText }}">
                                        {{ $academicYearText }}
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Segmented Tab Navigation -->
                <ul class="nav nav-pills acc-tabs-bar" id="accountTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link {{ $securityTabActive ? '' : 'active' }}"
                            id="profile-tab" data-toggle="tab" href="#profile-tab-pane" role="tab"
                            aria-controls="profile-tab-pane" aria-selected="{{ $securityTabActive ? 'false' : 'true' }}">
                            <i class="feather icon-user"></i>
                            <span>{{ $isStudent ? 'Profile & Overview' : 'Profile Information' }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $securityTabActive ? 'active' : '' }}"
                            id="security-tab" data-toggle="tab" href="#security-tab-pane" role="tab"
                            aria-controls="security-tab-pane" aria-selected="{{ $securityTabActive ? 'true' : 'false' }}">
                            <i class="feather icon-shield"></i>
                            <span>Password &amp; Security</span>
                        </a>
                    </li>
                </ul>

                <!-- Tab Contents -->
                <div class="tab-content" id="accountTabContent">

                    <!-- TAB 1: Profile & Overview -->
                    <div class="tab-pane fade {{ $securityTabActive ? '' : 'show active' }}"
                        id="profile-tab-pane" role="tabpanel" aria-labelledby="profile-tab">

                        <div class="row">
                            <!-- Left Column: Editable Profile Form -->
                            <div class="{{ $isStudent ? 'col-xl-7 col-lg-7' : 'col-xl-8 col-lg-8' }} col-12 mb-2">
                                <form action="{{ route('account.updateProfile') }}" method="POST" id="accountProfileForm">
                                    @csrf
                                    @method('PUT')

                                    <div class="acc-card">
                                        <div class="acc-card-header">
                                            <div class="acc-card-title-group">
                                                <div class="acc-card-icon-box acc-icon-blue">
                                                    <i class="feather icon-edit-2"></i>
                                                </div>
                                                <div>
                                                    <h3 class="acc-card-title">Personal Information</h3>
                                                    <p class="acc-card-subtitle">Update your identification and contact details.</p>
                                                </div>
                                            </div>
                                            <span class="acc-mode-badge acc-badge-editable">
                                                <i class="feather icon-edit-3"></i> Editable
                                            </span>
                                        </div>

                                        <div class="acc-card-body">
                                            <div class="acc-section-label">Account Identity</div>

                                            <div class="row">
                                                <div class="col-md-6 col-12">
                                                    <div class="form-group">
                                                        <label for="name" class="acc-label">
                                                            Full Name <span class="text-danger">*</span>
                                                        </label>
                                                        <input type="text" id="name" name="name"
                                                            class="form-control acc-control @error('name') is-invalid @enderror"
                                                            value="{{ old('name', $user->name) }}" required
                                                            placeholder="e.g. Alice Smith">
                                                        @error('name')
                                                            <div class="invalid-feedback">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                </div>

                                                <div class="col-md-6 col-12">
                                                    <div class="form-group">
                                                        <label for="username" class="acc-label">
                                                            Username <span class="text-danger">*</span>
                                                        </label>
                                                        <div class="input-group">
                                                            <div class="input-group-prepend">
                                                                <span class="input-group-text acc-input-prefix">@</span>
                                                            </div>
                                                            <input type="text" id="username" name="username"
                                                                class="form-control acc-control @error('username') is-invalid @enderror"
                                                                value="{{ old('username', $user->username) }}" required
                                                                placeholder="username">
                                                        </div>
                                                        @error('username')
                                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                </div>

                                                <div class="col-md-6 col-12">
                                                    <div class="form-group">
                                                        <label for="email" class="acc-label">
                                                            Email Address <span class="text-danger">*</span>
                                                        </label>
                                                        <input type="email" id="email" name="email"
                                                            class="form-control acc-control @error('email') is-invalid @enderror"
                                                            value="{{ old('email', $user->email) }}" required
                                                            placeholder="email@example.com">
                                                        @error('email')
                                                            <div class="invalid-feedback">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                </div>

                                                <div class="col-md-6 col-12">
                                                    <div class="form-group">
                                                        <label class="acc-label">Account Role</label>
                                                        <div class="acc-readonly-field-box" aria-readonly="true">
                                                            <span>{{ ucfirst($user->role) }}</span>
                                                            <span class="acc-mode-badge acc-badge-readonly">
                                                                <i class="feather icon-lock"></i> System Assigned
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            @if($isStudent)
                                                <div class="acc-section-label mt-2">Student Contact &amp; Details</div>
                                                <div class="row">
                                                    <div class="col-md-4 col-12">
                                                        <div class="form-group">
                                                            <label for="student_phone" class="acc-label">Phone Number</label>
                                                            <input type="text" id="student_phone" name="student_phone"
                                                                class="form-control acc-control @error('student_phone') is-invalid @enderror"
                                                                value="{{ old('student_phone', $user->studentDetail?->student_phone) }}"
                                                                placeholder="e.g. +44 7123 456789">
                                                            @error('student_phone')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>

                                                    <div class="col-md-4 col-12">
                                                        <div class="form-group">
                                                            <label for="gender" class="acc-label">Gender</label>
                                                            <select id="gender" name="gender"
                                                                class="form-control acc-control @error('gender') is-invalid @enderror">
                                                                <option value="">Select Gender</option>
                                                                <option value="male" {{ old('gender', strtolower($user->studentDetail?->gender ?? '')) === 'male' ? 'selected' : '' }}>Male</option>
                                                                <option value="female" {{ old('gender', strtolower($user->studentDetail?->gender ?? '')) === 'female' ? 'selected' : '' }}>Female</option>
                                                                <option value="other" {{ old('gender', strtolower($user->studentDetail?->gender ?? '')) === 'other' ? 'selected' : '' }}>Other</option>
                                                            </select>
                                                            @error('gender')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>

                                                    <div class="col-md-4 col-12">
                                                        <div class="form-group">
                                                            <label for="date_of_birth" class="acc-label">Date of Birth</label>
                                                            <input type="date" id="date_of_birth" name="date_of_birth"
                                                                class="form-control acc-control @error('date_of_birth') is-invalid @enderror"
                                                                value="{{ $dobValue }}">
                                                            @error('date_of_birth')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>
                                                </div>
                                            @elseif($isParent)
                                                <div class="acc-section-label mt-2">Parent Contact Details</div>
                                                <div class="row">
                                                    <div class="col-md-6 col-12">
                                                        <div class="form-group">
                                                            <label for="phone" class="acc-label">Primary Contact Phone</label>
                                                            <input type="text" id="phone" name="phone"
                                                                class="form-control acc-control @error('phone') is-invalid @enderror"
                                                                value="{{ old('phone', $user->parentDetail?->phone) }}"
                                                                placeholder="e.g. +44 7123 456789">
                                                            @error('phone')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6 col-12">
                                                        <div class="form-group">
                                                            <label for="alternate_phone" class="acc-label">Alternate Phone</label>
                                                            <input type="text" id="alternate_phone" name="alternate_phone"
                                                                class="form-control acc-control @error('alternate_phone') is-invalid @enderror"
                                                                value="{{ old('alternate_phone', $user->parentDetail?->alternate_phone) }}"
                                                                placeholder="Optional backup phone">
                                                            @error('alternate_phone')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6 col-12">
                                                        <div class="form-group">
                                                            <label for="emergency_contact" class="acc-label">Emergency Contact Person</label>
                                                            <input type="text" id="emergency_contact" name="emergency_contact"
                                                                class="form-control acc-control @error('emergency_contact') is-invalid @enderror"
                                                                value="{{ old('emergency_contact', $user->parentDetail?->emergency_contact) }}"
                                                                placeholder="Name and contact number">
                                                            @error('emergency_contact')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6 col-12">
                                                        <div class="form-group">
                                                            <label for="address" class="acc-label">Home Address</label>
                                                            <input type="text" id="address" name="address"
                                                                class="form-control acc-control @error('address') is-invalid @enderror"
                                                                value="{{ old('address', $user->parentDetail?->address) }}"
                                                                placeholder="Full postal address">
                                                            @error('address')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif

                                            <div class="acc-form-footer">
                                                <span class="small" style="color: var(--acc-muted);">
                                                    <i class="feather icon-info mr-50"></i>
                                                    Fields marked with <span class="text-danger">*</span> are required.
                                                </span>
                                                <button type="submit" class="btn acc-btn-primary" id="saveProfileBtn">
                                                    <i class="feather icon-check"></i>
                                                    <span>Save Changes</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <!-- Right Column -->
                            @if($isStudent)
                                <div class="col-xl-5 col-lg-5 col-12">

                                    <!-- Card A: Read-Only Academic Information -->
                                    <div class="acc-card mb-2" id="studentAcademicCard">
                                        <div class="acc-card-header">
                                            <div class="acc-card-title-group">
                                                <div class="acc-card-icon-box acc-icon-blue">
                                                    <i class="feather icon-award"></i>
                                                </div>
                                                <div>
                                                    <h3 class="acc-card-title">Academic Information</h3>
                                                    <p class="acc-card-subtitle">Your current class &amp; year placement.</p>
                                                </div>
                                            </div>
                                            <span class="acc-mode-badge acc-badge-readonly">
                                                <i class="feather icon-lock"></i> Read-Only
                                            </span>
                                        </div>

                                        <div class="acc-card-body">
                                            <div class="acc-academic-grid">
                                                <!-- Class -->
                                                <div class="acc-academic-tile is-full">
                                                    <div class="acc-tile-icon acc-icon-blue">
                                                        <i class="feather icon-layers"></i>
                                                    </div>
                                                    <div class="acc-tile-body">
                                                        <div class="acc-tile-label">Class</div>
                                                        @if($assignedClasses->isNotEmpty())
                                                            <div class="acc-class-chips">
                                                                @foreach($assignedClasses as $classItem)
                                                                    <span class="acc-class-chip">
                                                                        <i class="feather icon-book-open"></i>
                                                                        <span>{{ $classItem->name }}</span>
                                                                        @if(!$classItem->is_active)
                                                                            <span class="badge badge-secondary ml-25">Inactive</span>
                                                                        @endif
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <div class="acc-empty-val">Not Assigned</div>
                                                        @endif
                                                    </div>
                                                </div>

                                                <!-- Group Year -->
                                                <div class="acc-academic-tile">
                                                    <div class="acc-tile-icon acc-icon-amber">
                                                        <i class="feather icon-award"></i>
                                                    </div>
                                                    <div class="acc-tile-body">
                                                        <div class="acc-tile-label">Group Year</div>
                                                        @if(filled($studentAcademic['group_year'] ?? null))
                                                            <div class="acc-tile-value">{{ $studentAcademic['group_year'] }}</div>
                                                        @else
                                                            <div class="acc-empty-val">Not Assigned</div>
                                                        @endif
                                                    </div>
                                                </div>

                                                <!-- Academic Year -->
                                                <div class="acc-academic-tile">
                                                    <div class="acc-tile-icon acc-icon-purple">
                                                        <i class="feather icon-calendar"></i>
                                                    </div>
                                                    <div class="acc-tile-body">
                                                        <div class="acc-tile-label">Academic Year</div>
                                                        @if(filled($studentAcademic['academic_year'] ?? null))
                                                            <div class="acc-tile-value">{{ $studentAcademic['academic_year'] }}</div>
                                                        @else
                                                            <div class="acc-empty-val">Not Assigned</div>
                                                        @endif
                                                    </div>
                                                </div>

                                                <!-- Region / Campus -->
                                                <div class="acc-academic-tile is-full">
                                                    <div class="acc-tile-icon acc-icon-green">
                                                        <i class="feather icon-map-pin"></i>
                                                    </div>
                                                    <div class="acc-tile-body">
                                                        <div class="acc-tile-label">Region / Campus</div>
                                                        @if(filled($studentAcademic['region'] ?? null))
                                                            <div class="acc-tile-value">{{ $regionText }}</div>
                                                        @else
                                                            <div class="acc-empty-val">Not Specified</div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="acc-readonly-note">
                                                <i class="feather icon-lock"></i>
                                                <span>Class, Group Year, and Academic Year are read-only and managed by Aspire Learners administration.</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Card B: Read-Only Parent / Guardian Information -->
                                    <div class="acc-card mb-2" id="studentParentCard">
                                        <div class="acc-card-header">
                                            <div class="acc-card-title-group">
                                                <div class="acc-card-icon-box acc-icon-amber">
                                                    <i class="feather icon-users"></i>
                                                </div>
                                                <div>
                                                    <h3 class="acc-card-title">Parent / Guardian Information</h3>
                                                    <p class="acc-card-subtitle">Linked family contact details on file.</p>
                                                </div>
                                            </div>
                                            <span class="acc-mode-badge acc-badge-readonly">
                                                <i class="feather icon-lock"></i> Read-Only
                                            </span>
                                        </div>

                                        <div class="acc-card-body">
                                            @if($parentInfo)
                                                <div class="acc-parent-banner">
                                                    <div class="acc-parent-avatar">{{ $parentInitials }}</div>
                                                    <div class="min-w-0 flex-grow-1">
                                                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                                            <h4 class="acc-parent-name">{{ $parentInfo['name'] }}</h4>
                                                            <span class="acc-relation-pill">{{ $parentInfo['relation'] }}</span>
                                                        </div>
                                                        @if(filled($parentInfo['username'] ?? null))
                                                            <div class="small" style="color: var(--acc-muted);">
                                                                {{ '@' . $parentInfo['username'] }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="acc-readonly-list">
                                                    <div class="acc-readonly-row">
                                                        <span class="acc-readonly-key">
                                                            <i class="feather icon-mail"></i>
                                                            <span>Email Address</span>
                                                        </span>
                                                        <span class="acc-readonly-val">
                                                            {{ $parentInfo['email'] ?: 'Not provided' }}
                                                        </span>
                                                    </div>

                                                    <div class="acc-readonly-row">
                                                        <span class="acc-readonly-key">
                                                            <i class="feather icon-phone"></i>
                                                            <span>Primary Phone</span>
                                                        </span>
                                                        <span class="acc-readonly-val">
                                                            {{ $parentInfo['phone'] ?: 'Not provided' }}
                                                        </span>
                                                    </div>

                                                    @if(filled($parentInfo['alternate_phone'] ?? null))
                                                        <div class="acc-readonly-row">
                                                            <span class="acc-readonly-key">
                                                                <i class="feather icon-phone-call"></i>
                                                                <span>Alternate Phone</span>
                                                            </span>
                                                            <span class="acc-readonly-val">
                                                                {{ $parentInfo['alternate_phone'] }}
                                                            </span>
                                                        </div>
                                                    @endif

                                                    @if(filled($parentInfo['emergency_contact'] ?? null))
                                                        <div class="acc-readonly-row">
                                                            <span class="acc-readonly-key">
                                                                <i class="feather icon-alert-circle"></i>
                                                                <span>Emergency Contact</span>
                                                            </span>
                                                            <span class="acc-readonly-val">
                                                                {{ $parentInfo['emergency_contact'] }}
                                                            </span>
                                                        </div>
                                                    @endif

                                                    <div class="acc-readonly-row">
                                                        <span class="acc-readonly-key">
                                                            <i class="feather icon-home"></i>
                                                            <span>Home Address</span>
                                                        </span>
                                                        <span class="acc-readonly-val">
                                                            {{ $parentInfo['address'] ?: 'Not provided' }}
                                                        </span>
                                                    </div>
                                                </div>

                                                <div class="acc-readonly-note">
                                                    <i class="feather icon-info"></i>
                                                    <span>Parent/guardian information is read-only. Ask your parent or centre administrator if details need updating.</span>
                                                </div>
                                            @else
                                                <div class="acc-empty-state">
                                                    <div class="acc-empty-icon">
                                                        <i class="feather icon-user-x"></i>
                                                    </div>
                                                    <h4 class="acc-card-title mb-1">No Parent / Guardian Linked</h4>
                                                    <p class="acc-card-subtitle mb-0">
                                                        No parent or guardian profile is currently linked to your account. Please contact your centre administrator for assistance.
                                                    </p>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                </div>
                            @else
                                <!-- Account Summary Card for Non-Student Roles -->
                                <div class="col-xl-4 col-lg-4 col-12">
                                    <div class="acc-card">
                                        <div class="acc-card-header">
                                            <div class="acc-card-title-group">
                                                <div class="acc-card-icon-box acc-icon-purple">
                                                    <i class="feather icon-info"></i>
                                                </div>
                                                <div>
                                                    <h3 class="acc-card-title">Account Summary</h3>
                                                    <p class="acc-card-subtitle">Status and quick overview</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="acc-card-body">
                                            <div class="acc-readonly-list">
                                                <div class="acc-readonly-row">
                                                    <span class="acc-readonly-key">
                                                        <i class="feather icon-check-circle"></i>
                                                        <span>Status</span>
                                                    </span>
                                                    <span class="acc-readonly-val">
                                                        {{ $user->isActive() ? 'Active' : 'Inactive' }}
                                                    </span>
                                                </div>
                                                <div class="acc-readonly-row">
                                                    <span class="acc-readonly-key">
                                                        <i class="feather icon-shield"></i>
                                                        <span>Role</span>
                                                    </span>
                                                    <span class="acc-readonly-val">{{ ucfirst($user->role) }}</span>
                                                </div>
                                                <div class="acc-readonly-row">
                                                    <span class="acc-readonly-key">
                                                        <i class="feather icon-calendar"></i>
                                                        <span>Member Since</span>
                                                    </span>
                                                    <span class="acc-readonly-val">
                                                        {{ $user->created_at ? $user->created_at->format('d M Y') : 'Recently' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- TAB 2: Password & Security -->
                    <div class="tab-pane fade {{ $securityTabActive ? 'show active' : '' }}"
                        id="security-tab-pane" role="tabpanel" aria-labelledby="security-tab">

                        <div class="row">
                            <div class="col-lg-7 col-12 mb-2">
                                <form action="{{ route('account.updatePassword') }}" method="POST" id="accountPasswordForm">
                                    @csrf
                                    @method('PUT')

                                    <div class="acc-card">
                                        <div class="acc-card-header">
                                            <div class="acc-card-title-group">
                                                <div class="acc-card-icon-box acc-icon-blue">
                                                    <i class="feather icon-lock"></i>
                                                </div>
                                                <div>
                                                    <h3 class="acc-card-title">Change Password</h3>
                                                    <p class="acc-card-subtitle">Use a strong, unique password to keep your account safe.</p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="acc-card-body">
                                            <div class="form-group">
                                                <label for="current_password" class="acc-label">
                                                    Current Password <span class="text-danger">*</span>
                                                </label>
                                                <div class="acc-password-wrap">
                                                    <input type="password" id="current_password" name="current_password"
                                                        class="form-control acc-control @error('current_password') is-invalid @enderror"
                                                        required placeholder="Enter your current password">
                                                    <button type="button" class="acc-toggle-pw-btn toggle-password-btn"
                                                        data-target="current_password" title="Toggle visibility" aria-label="Toggle current password visibility">
                                                        <i class="feather icon-eye"></i>
                                                    </button>
                                                </div>
                                                @error('current_password')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="form-group">
                                                <label for="password" class="acc-label">
                                                    New Password <span class="text-danger">*</span>
                                                </label>
                                                <div class="acc-password-wrap">
                                                    <input type="password" id="password" name="password"
                                                        class="form-control acc-control @error('password') is-invalid @enderror"
                                                        required placeholder="At least 8 characters">
                                                    <button type="button" class="acc-toggle-pw-btn toggle-password-btn"
                                                        data-target="password" title="Toggle visibility" aria-label="Toggle new password visibility">
                                                        <i class="feather icon-eye"></i>
                                                    </button>
                                                </div>
                                                @error('password')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror

                                                <div class="acc-pw-meter-box">
                                                    <div class="d-flex align-items-center justify-content-between mb-50">
                                                        <span class="small font-weight-bold" style="color: var(--acc-muted);">Password Strength</span>
                                                        <span class="small font-weight-bold" id="pwStrengthLabel" style="color: var(--acc-muted);">Enter a password</span>
                                                    </div>
                                                    <div class="acc-pw-track">
                                                        <div class="acc-pw-fill" id="pwStrengthBar"></div>
                                                    </div>
                                                    <ul class="acc-pw-rules">
                                                        <li class="acc-pw-rule" id="ruleLength">
                                                            <i class="feather icon-circle"></i>
                                                            <span>8+ characters</span>
                                                        </li>
                                                        <li class="acc-pw-rule" id="ruleCase">
                                                            <i class="feather icon-circle"></i>
                                                            <span>Upper &amp; lowercase</span>
                                                        </li>
                                                        <li class="acc-pw-rule" id="ruleNumber">
                                                            <i class="feather icon-circle"></i>
                                                            <span>At least 1 number</span>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>

                                            <div class="form-group">
                                                <label for="password_confirmation" class="acc-label">
                                                    Confirm New Password <span class="text-danger">*</span>
                                                </label>
                                                <div class="acc-password-wrap">
                                                    <input type="password" id="password_confirmation"
                                                        name="password_confirmation" class="form-control acc-control"
                                                        required placeholder="Re-enter new password">
                                                    <button type="button" class="acc-toggle-pw-btn toggle-password-btn"
                                                        data-target="password_confirmation" title="Toggle visibility" aria-label="Toggle confirm password visibility">
                                                        <i class="feather icon-eye"></i>
                                                    </button>
                                                </div>
                                                <div class="small mt-50 d-none" id="pwMatchHint"></div>
                                            </div>

                                            <div class="acc-form-footer">
                                                <span class="small" style="color: var(--acc-muted);">
                                                    <i class="feather icon-shield mr-50"></i>
                                                    Session stays protected after updating.
                                                </span>
                                                <button type="submit" class="btn acc-btn-primary" id="updatePasswordBtn">
                                                    <i class="feather icon-shield"></i>
                                                    <span>Update Password</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <!-- Security Tips & Status Column -->
                            <div class="col-lg-5 col-12">
                                <div class="acc-card mb-2">
                                    <div class="acc-card-header">
                                        <div class="acc-card-title-group">
                                            <div class="acc-card-icon-box acc-icon-green">
                                                <i class="feather icon-check-square"></i>
                                            </div>
                                            <div>
                                                <h3 class="acc-card-title">Security Guidelines</h3>
                                                <p class="acc-card-subtitle">Keep your Aspire Learners account safe.</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="acc-card-body">
                                        <div class="acc-guideline-item">
                                            <span class="acc-guideline-check"><i class="feather icon-check"></i></span>
                                            <span class="small" style="color: var(--acc-text);">Use at least 8 characters — longer passphrases are even harder to guess.</span>
                                        </div>
                                        <div class="acc-guideline-item">
                                            <span class="acc-guideline-check"><i class="feather icon-check"></i></span>
                                            <span class="small" style="color: var(--acc-text);">Include both uppercase and lowercase letters alongside at least one number.</span>
                                        </div>
                                        <div class="acc-guideline-item">
                                            <span class="acc-guideline-check"><i class="feather icon-check"></i></span>
                                            <span class="small" style="color: var(--acc-text);">Avoid reusing passwords from other apps or websites.</span>
                                        </div>
                                        <div class="acc-guideline-item">
                                            <span class="acc-guideline-check"><i class="feather icon-check"></i></span>
                                            <span class="small" style="color: var(--acc-text);">Never share your login credentials on public or untrusted devices.</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="acc-card">
                                    <div class="acc-card-body">
                                        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                                            <div>
                                                <div class="acc-card-title" style="font-size: 0.96rem;">Theme &amp; Notification Settings</div>
                                                <p class="acc-card-subtitle">Customize dark/light mode and email preferences.</p>
                                            </div>
                                            <a href="{{ route('settings.index') }}" class="acc-header-pill-btn">
                                                <i class="feather icon-sliders"></i>
                                                <span>Open Settings</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Password visibility toggles
            document.querySelectorAll('.toggle-password-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var targetId = this.getAttribute('data-target');
                    var input = document.getElementById(targetId);
                    var icon = this.querySelector('i');
                    if (!input || !icon) return;

                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.remove('icon-eye');
                        icon.classList.add('icon-eye-off');
                    } else {
                        input.type = 'password';
                        icon.classList.remove('icon-eye-off');
                        icon.classList.add('icon-eye');
                    }
                });
            });

            // Live password strength & validation checklist
            var pwInput = document.getElementById('password');
            var pwConfirmInput = document.getElementById('password_confirmation');
            var pwBar = document.getElementById('pwStrengthBar');
            var pwLabel = document.getElementById('pwStrengthLabel');
            var ruleLength = document.getElementById('ruleLength');
            var ruleCase = document.getElementById('ruleCase');
            var ruleNumber = document.getElementById('ruleNumber');
            var pwMatchHint = document.getElementById('pwMatchHint');

            function updateRuleBadge(el, met) {
                if (!el) return;
                var icon = el.querySelector('i');
                if (met) {
                    el.classList.add('is-met');
                    if (icon) {
                        icon.classList.remove('icon-circle');
                        icon.classList.add('icon-check-circle');
                    }
                } else {
                    el.classList.remove('is-met');
                    if (icon) {
                        icon.classList.remove('icon-check-circle');
                        icon.classList.add('icon-circle');
                    }
                }
            }

            function updatePasswordFeedback() {
                if (!pwInput) return;
                var val = pwInput.value || '';
                var hasLength = val.length >= 8;
                var hasCase = /[a-z]/.test(val) && /[A-Z]/.test(val);
                var hasNumber = /[0-9]/.test(val);
                var hasSymbol = /[^A-Za-z0-9]/.test(val);

                updateRuleBadge(ruleLength, hasLength);
                updateRuleBadge(ruleCase, hasCase);
                updateRuleBadge(ruleNumber, hasNumber);

                var score = [hasLength, hasCase, hasNumber, hasSymbol && val.length >= 10].filter(Boolean).length;

                if (pwBar && pwLabel) {
                    if (val.length === 0) {
                        pwBar.style.width = '0%';
                        pwBar.style.backgroundColor = 'transparent';
                        pwLabel.textContent = 'Enter a password';
                        pwLabel.style.color = 'var(--acc-muted)';
                    } else if (score <= 1) {
                        pwBar.style.width = '28%';
                        pwBar.style.backgroundColor = '#FA2833';
                        pwLabel.textContent = 'Weak';
                        pwLabel.style.color = '#FA2833';
                    } else if (score === 2) {
                        pwBar.style.width = '56%';
                        pwBar.style.backgroundColor = '#F3A521';
                        pwLabel.textContent = 'Fair';
                        pwLabel.style.color = '#D97706';
                    } else if (score === 3) {
                        pwBar.style.width = '82%';
                        pwBar.style.backgroundColor = '#2477F9';
                        pwLabel.textContent = 'Good';
                        pwLabel.style.color = '#2477F9';
                    } else {
                        pwBar.style.width = '100%';
                        pwBar.style.backgroundColor = '#1EB564';
                        pwLabel.textContent = 'Strong';
                        pwLabel.style.color = '#16A34A';
                    }
                }

                updateMatchFeedback();
            }

            function updateMatchFeedback() {
                if (!pwMatchHint || !pwInput || !pwConfirmInput) return;
                var pw = pwInput.value || '';
                var confirm = pwConfirmInput.value || '';

                if (confirm.length === 0) {
                    pwMatchHint.classList.add('d-none');
                    return;
                }

                pwMatchHint.classList.remove('d-none');
                if (pw === confirm) {
                    pwMatchHint.style.color = '#16A34A';
                    pwMatchHint.innerHTML = '<i class="feather icon-check-circle mr-25"></i> Passwords match';
                } else {
                    pwMatchHint.style.color = '#FA2833';
                    pwMatchHint.innerHTML = '<i class="feather icon-alert-circle mr-25"></i> Passwords do not match yet';
                }
            }

            if (pwInput) {
                pwInput.addEventListener('input', updatePasswordFeedback);
            }
            if (pwConfirmInput) {
                pwConfirmInput.addEventListener('input', updateMatchFeedback);
            }

            // Prevent duplicate form submits
            var profileForm = document.getElementById('accountProfileForm');
            var saveProfileBtn = document.getElementById('saveProfileBtn');
            if (profileForm && saveProfileBtn) {
                profileForm.addEventListener('submit', function () {
                    saveProfileBtn.disabled = true;
                    saveProfileBtn.innerHTML = '<i class="feather icon-loader"></i><span>Saving...</span>';
                });
            }

            var passwordForm = document.getElementById('accountPasswordForm');
            var updatePasswordBtn = document.getElementById('updatePasswordBtn');
            if (passwordForm && updatePasswordBtn) {
                passwordForm.addEventListener('submit', function () {
                    updatePasswordBtn.disabled = true;
                    updatePasswordBtn.innerHTML = '<i class="feather icon-loader"></i><span>Updating...</span>';
                });
            }
        });
    </script>
@endpush

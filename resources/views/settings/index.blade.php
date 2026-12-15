@extends('layouts.app')

@section('title', 'Settings - Aspire Learners')

@php
    $user = $user ?? auth()->user();
    $isAdmin = $user && $user->isAdmin();
    $userPrefs = $userPrefs ?? [];

    $currentTheme = $currentTheme ?? session('theme', request()->cookie('theme', 'light'));
    if (!in_array($currentTheme, ['light', 'dark'], true)) {
        $currentTheme = 'light';
    }

    $prefVal = function (string $key, string $default = '1') use ($isAdmin, $userPrefs) {
        if (!$isAdmin && array_key_exists($key, $userPrefs)) {
            return (string) $userPrefs[$key];
        }
        return (string) setting($key, $default);
    };

    $announcementsEnabled = in_array($prefVal('pref_announcements_email', '1'), ['1', 'true', 'on'], true);
    $assessmentsEnabled = in_array($prefVal('pref_assessments_email', '1'), ['1', 'true', 'on'], true);
    $soundAlertsEnabled = in_array($prefVal('pref_sound_alerts', '1'), ['1', 'true', 'on'], true);
    $dateFormatValue = $prefVal('pref_date_format', 'd/m/Y');

    $activeNotifCount = collect([$announcementsEnabled, $assessmentsEnabled, $soundAlertsEnabled])->filter()->count();
    $systemTabActive = $isAdmin && $errors->has('notification_email');
@endphp

@push('styles')
    <style>
        /* ==========================================================================
           SETTINGS - ASPIRE LEARNERS MODERN UI/UX (LIGHT & DARK MODE)
           ========================================================================== */
        .set-page {
            --set-surface: #ffffff;
            --set-surface-soft: #f8fafd;
            --set-border: #e6edf7;
            --set-border-strong: #d5e0f0;
            --set-title: #063080;
            --set-text: #1e293b;
            --set-muted: #64748b;
            --set-input-bg: #f8fafd;
            --set-input-border: #dbe4f0;
            --set-shadow: 0 4px 20px rgba(6, 48, 128, 0.05);
        }

        body.dark-layout .set-page,
        html[data-theme="dark"] .set-page {
            --set-surface: #1e293b;
            --set-surface-soft: #0f172a;
            --set-border: #334155;
            --set-border-strong: #475569;
            --set-title: #f8fafc;
            --set-text: #e2e8f0;
            --set-muted: #94a3b8;
            --set-input-bg: #0f172a;
            --set-input-border: #334155;
            --set-shadow: 0 8px 26px rgba(0, 0, 0, 0.28);
        }

        /* Header */
        .set-page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 1.35rem;
        }

        .set-page-title {
            color: var(--set-title);
            font-size: 1.95rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            line-height: 1.2;
            margin: 0 0 4px;
        }

        .set-page-subtitle {
            color: var(--set-muted);
            font-size: 0.94rem;
            font-weight: 500;
            margin: 0;
        }

        .set-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .set-header-pill-btn {
            background-color: var(--set-surface);
            border: 1px solid var(--set-border-strong);
            color: var(--set-text) !important;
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

        .set-header-pill-btn:hover {
            border-color: #2477F9;
            color: #2477F9 !important;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(36, 119, 249, 0.14);
        }

        /* Alerts */
        .set-page .set-alert {
            border-radius: 14px;
            border-width: 1px;
            padding: 14px 18px;
            margin-bottom: 1.25rem;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
        }

        /* Hero Banner */
        .set-hero-banner {
            background: linear-gradient(135deg, #063080 0%, #1757C1 55%, #2477F9 100%);
            border-radius: 20px;
            padding: 24px 28px;
            position: relative;
            overflow: hidden;
            color: #ffffff;
            box-shadow: 0 12px 32px rgba(6, 48, 128, 0.2);
            margin-bottom: 1.4rem;
        }

        .set-hero-banner::before {
            content: '';
            position: absolute;
            top: -70px;
            right: 120px;
            width: 240px;
            height: 240px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(251, 218, 51, 0.18) 0%, rgba(251, 218, 51, 0) 70%);
            pointer-events: none;
        }

        .set-hero-banner::after {
            content: '';
            position: absolute;
            bottom: -85px;
            right: -35px;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.12) 0%, rgba(255, 255, 255, 0) 70%);
            pointer-events: none;
        }

        .set-hero-inner {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }

        .set-hero-left {
            display: flex;
            align-items: center;
            gap: 18px;
            min-width: 0;
            flex: 1 1 340px;
        }

        .set-hero-icon-badge {
            width: 62px;
            height: 62px;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.34);
            backdrop-filter: blur(8px);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.55rem;
            color: #FBDA33;
            flex-shrink: 0;
        }

        .set-hero-title {
            color: #ffffff !important;
            font-size: 1.38rem;
            font-weight: 800;
            margin: 0 0 4px;
            line-height: 1.25;
        }

        .set-hero-desc {
            color: rgba(255, 255, 255, 0.88);
            font-size: 0.88rem;
            margin: 0;
            line-height: 1.45;
        }

        .set-hero-chips {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .set-hero-chip {
            background: rgba(255, 255, 255, 0.13);
            border: 1px solid rgba(255, 255, 255, 0.24);
            backdrop-filter: blur(8px);
            border-radius: 13px;
            padding: 10px 14px;
            min-width: 135px;
        }

        .set-hero-chip-label {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: rgba(255, 255, 255, 0.78);
            margin-bottom: 3px;
        }

        .set-hero-chip-value {
            font-size: 0.92rem;
            font-weight: 700;
            color: #ffffff;
        }

        /* Segmented Tabs (Admin) */
        .set-tabs-bar {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--set-surface);
            border: 1px solid var(--set-border);
            border-radius: 14px;
            padding: 6px;
            box-shadow: 0 2px 10px rgba(6, 48, 128, 0.04);
            margin-bottom: 1.35rem;
        }

        .set-tabs-bar .nav-item {
            margin: 0;
        }

        .set-page .set-tabs-bar .nav-item .nav-link,
        body.dark-layout .set-page .set-tabs-bar .nav-item .nav-link {
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--set-muted);
            background: transparent;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }

        .set-page .set-tabs-bar .nav-item .nav-link:hover:not(.active),
        body.dark-layout .set-page .set-tabs-bar .nav-item .nav-link:hover:not(.active) {
            background: var(--set-surface-soft);
            color: var(--set-title);
        }

        .set-page .set-tabs-bar .nav-item .nav-link.active,
        body.dark-layout .set-page .set-tabs-bar .nav-item .nav-link.active {
            background: linear-gradient(135deg, #2477F9 0%, #1757C1 100%);
            color: #ffffff !important;
            box-shadow: 0 4px 14px rgba(36, 119, 249, 0.28);
        }

        .set-page .set-tabs-bar ~ .tab-content .tab-pane,
        body.dark-layout .set-page .set-tabs-bar ~ .tab-content .tab-pane {
            background-color: transparent;
        }

        /* Section Cards */
        .set-card {
            background-color: var(--set-surface);
            border: 1px solid var(--set-border);
            border-radius: 18px;
            box-shadow: var(--set-shadow);
            overflow: hidden;
        }

        .set-card-header {
            padding: 20px 24px 16px;
            border-bottom: 1px solid var(--set-border);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .set-card-title-group {
            display: flex;
            align-items: center;
            gap: 13px;
            min-width: 0;
        }

        .set-card-icon-box {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .set-icon-blue {
            background: #EBF3FF;
            color: #2477F9;
        }

        .set-icon-amber {
            background: #FFF5E8;
            color: #D97706;
        }

        .set-icon-purple {
            background: #EDE9FE;
            color: #7C3AED;
        }

        .set-icon-green {
            background: #DCFCE7;
            color: #16A34A;
        }

        body.dark-layout .set-icon-blue {
            background: rgba(36, 119, 249, 0.18);
            color: #60A5FA;
        }

        body.dark-layout .set-icon-amber {
            background: rgba(245, 158, 11, 0.18);
            color: #FBBF24;
        }

        body.dark-layout .set-icon-purple {
            background: rgba(139, 92, 246, 0.18);
            color: #A78BFA;
        }

        body.dark-layout .set-icon-green {
            background: rgba(16, 185, 129, 0.18);
            color: #34D399;
        }

        .set-card-title {
            color: var(--set-title);
            font-size: 1.06rem;
            font-weight: 800;
            margin: 0 0 2px;
            line-height: 1.3;
        }

        .set-card-subtitle {
            color: var(--set-muted);
            font-size: 0.82rem;
            margin: 0;
            line-height: 1.35;
        }

        .set-pill-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.73rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .set-pill-blue {
            background: #EBF3FF;
            color: #1757C1;
            border: 1px solid #BFDBFE;
        }

        .set-pill-neutral {
            background: #F1F5F9;
            color: #475569;
            border: 1px solid #E2E8F0;
        }

        .set-pill-amber {
            background: #FFF5E8;
            color: #B45309;
            border: 1px solid #FDE68A;
        }

        .set-pill-green {
            background: #EAF8F0;
            color: #15803D;
            border: 1px solid #BBF7D0;
        }

        body.dark-layout .set-pill-blue {
            background: rgba(36, 119, 249, 0.2);
            color: #93C5FD;
            border-color: rgba(96, 165, 250, 0.35);
        }

        body.dark-layout .set-pill-neutral {
            background: rgba(148, 163, 184, 0.14);
            color: #CBD5E1;
            border-color: rgba(148, 163, 184, 0.28);
        }

        body.dark-layout .set-pill-amber {
            background: rgba(245, 158, 11, 0.18);
            color: #FCD34D;
            border-color: rgba(251, 191, 36, 0.35);
        }

        body.dark-layout .set-pill-green {
            background: rgba(16, 185, 129, 0.18);
            color: #34D399;
            border-color: rgba(16, 185, 129, 0.35);
        }

        .set-card-body {
            padding: 22px 24px;
        }

        /* Theme Preview Cards */
        .set-theme-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .set-theme-card {
            border: 2px solid var(--set-border);
            border-radius: 16px;
            padding: 14px;
            cursor: pointer;
            transition: all 0.22s ease;
            background: var(--set-surface-soft);
            position: relative;
            height: 100%;
        }

        .set-theme-card:hover {
            transform: translateY(-2px);
            border-color: #93C5FD;
            box-shadow: 0 10px 24px rgba(6, 48, 128, 0.08);
        }

        .set-theme-card.active {
            border-color: #2477F9;
            background: rgba(36, 119, 249, 0.05);
            box-shadow: 0 0 0 3px rgba(36, 119, 249, 0.12);
        }

        body.dark-layout .set-theme-card.active {
            background: rgba(36, 119, 249, 0.14);
        }

        .set-theme-check {
            position: absolute;
            top: 22px;
            right: 22px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #2477F9;
            color: #ffffff;
            display: none;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            box-shadow: 0 3px 10px rgba(36, 119, 249, 0.35);
            z-index: 2;
        }

        .set-theme-card.active .set-theme-check {
            display: inline-flex;
        }

        .set-theme-mockup {
            height: 92px;
            border-radius: 11px;
            margin-bottom: 12px;
            display: flex;
            overflow: hidden;
            border: 1px solid rgba(15, 23, 42, 0.08);
        }

        .set-mockup-sidebar {
            width: 27%;
            background: #063080;
            padding: 10px 8px;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .set-mockup-sb-bar {
            height: 6px;
            border-radius: 99px;
            background: rgba(255, 255, 255, 0.25);
        }

        .set-mockup-sb-bar.is-active {
            background: #2477F9;
            width: 100%;
        }

        .set-mockup-main {
            width: 73%;
            padding: 10px;
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .set-mockup-light .set-mockup-main {
            background: #f4f7fc;
        }

        .set-mockup-dark .set-mockup-main {
            background: #0f172a;
        }

        .set-mockup-top {
            height: 11px;
            border-radius: 4px;
            width: 100%;
        }

        .set-mockup-light .set-mockup-top {
            background: #ffffff;
            border: 1px solid #e2e8f0;
        }

        .set-mockup-dark .set-mockup-top {
            background: #1e293b;
            border: 1px solid #334155;
        }

        .set-mockup-cards {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 6px;
            flex: 1;
        }

        .set-mockup-hero {
            border-radius: 6px;
            background: linear-gradient(135deg, #1757C1 0%, #2477F9 100%);
        }

        .set-mockup-panel {
            border-radius: 6px;
        }

        .set-mockup-light .set-mockup-panel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
        }

        .set-mockup-dark .set-mockup-panel {
            background: #1e293b;
            border: 1px solid #334155;
        }

        .set-theme-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .set-theme-name {
            color: var(--set-title);
            font-size: 0.96rem;
            font-weight: 800;
            margin: 0 0 2px;
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .set-theme-desc {
            color: var(--set-muted);
            font-size: 0.79rem;
            margin: 0;
        }

        /* Notification Toggle Rows */
        .set-pref-stack {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .set-pref-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 15px 16px;
            border-radius: 14px;
            background: var(--set-surface-soft);
            border: 1px solid var(--set-border);
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }

        .set-pref-row:hover {
            border-color: var(--set-border-strong);
        }

        .set-pref-left {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            min-width: 0;
            flex: 1;
        }

        .set-pref-icon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .set-pref-title {
            color: var(--set-title);
            font-size: 0.94rem;
            font-weight: 700;
            margin: 0 0 3px;
            cursor: pointer;
        }

        .set-pref-desc {
            color: var(--set-muted);
            font-size: 0.81rem;
            margin: 0;
            line-height: 1.4;
        }

        /* Sleek Pill Toggle Switch */
        .set-switch {
            position: relative;
            display: inline-block;
            width: 48px;
            height: 27px;
            flex-shrink: 0;
            margin: 0;
            cursor: pointer;
        }

        .set-switch input {
            opacity: 0;
            width: 0;
            height: 0;
            position: absolute;
        }

        .set-switch-slider {
            position: absolute;
            inset: 0;
            background-color: #cbd5e1;
            border-radius: 999px;
            transition: background-color 0.22s ease;
        }

        body.dark-layout .set-switch-slider {
            background-color: #475569;
        }

        .set-switch-slider::before {
            content: '';
            position: absolute;
            height: 21px;
            width: 21px;
            left: 3px;
            top: 3px;
            background-color: #ffffff;
            border-radius: 50%;
            box-shadow: 0 2px 5px rgba(15, 23, 42, 0.2);
            transition: transform 0.22s ease;
        }

        .set-switch input:checked + .set-switch-slider {
            background: linear-gradient(135deg, #2477F9 0%, #1757C1 100%);
        }

        .set-switch input:checked + .set-switch-slider::before {
            transform: translateX(21px);
        }

        .set-switch input:focus-visible + .set-switch-slider {
            box-shadow: 0 0 0 3px rgba(36, 119, 249, 0.28);
        }

        /* Form Inputs & Read-only Display */
        .set-page .set-label {
            display: block;
            font-size: 0.83rem;
            font-weight: 600;
            color: var(--set-text);
            margin-bottom: 6px;
        }

        .set-page input.set-control,
        .set-page select.set-control,
        body.dark-layout .set-page input.set-control,
        body.dark-layout .set-page select.set-control {
            height: 44px;
            border-radius: 11px;
            background-color: var(--set-input-bg);
            border: 1.5px solid var(--set-input-border);
            color: var(--set-text);
            font-size: 0.9rem;
            font-weight: 500;
            padding: 0 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }

        .set-page input.set-control:focus,
        .set-page select.set-control:focus,
        body.dark-layout .set-page input.set-control:focus,
        body.dark-layout .set-page select.set-control:focus {
            background-color: var(--set-surface);
            border-color: #2477F9;
            box-shadow: 0 0 0 3px rgba(36, 119, 249, 0.14);
            color: var(--set-text);
        }

        .set-readonly-box {
            min-height: 44px;
            border-radius: 11px;
            background-color: var(--set-surface-soft);
            border: 1.5px dashed var(--set-border-strong);
            padding: 8px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            color: var(--set-text);
            font-size: 0.88rem;
            font-weight: 600;
        }

        .set-preview-chip {
            margin-top: 8px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 12px;
            border-radius: 9px;
            background: rgba(36, 119, 249, 0.08);
            border: 1px solid rgba(36, 119, 249, 0.18);
            color: var(--set-title);
            font-size: 0.8rem;
            font-weight: 600;
        }

        /* Save Card & Buttons */
        .set-btn-primary {
            background: linear-gradient(135deg, #2477F9 0%, #1757C1 100%) !important;
            border: none !important;
            color: #ffffff !important;
            border-radius: 12px !important;
            padding: 12px 24px !important;
            font-size: 0.92rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 6px 18px rgba(36, 119, 249, 0.28);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .set-btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 22px rgba(36, 119, 249, 0.36);
            color: #ffffff !important;
        }

        .set-btn-primary:disabled {
            opacity: 0.7;
            transform: none;
            cursor: not-allowed;
        }

        /* Admin System Tiles */
        .set-info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .set-info-tile {
            background: var(--set-surface-soft);
            border: 1px solid var(--set-border);
            border-radius: 14px;
            padding: 14px 16px;
        }

        .set-info-label {
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.45px;
            color: var(--set-muted);
            margin-bottom: 5px;
        }

        .set-info-value {
            font-size: 0.96rem;
            font-weight: 700;
            color: var(--set-title);
        }

        .set-storage-track {
            height: 10px;
            border-radius: 999px;
            background: var(--set-border);
            overflow: hidden;
        }

        .set-storage-fill {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #2477F9 0%, #60A5FA 100%);
        }

        @media (max-width: 767.98px) {
            .set-hero-banner {
                padding: 20px;
            }
            .set-theme-grid,
            .set-info-grid {
                grid-template-columns: 1fr;
            }
            .set-tabs-bar {
                display: flex;
                width: 100%;
            }
            .set-tabs-bar .nav-item {
                flex: 1;
            }
            .set-page .set-tabs-bar .nav-item .nav-link {
                width: 100%;
                justify-content: center;
                padding: 9px 12px;
                font-size: 0.82rem;
            }
            .set-card-header,
            .set-card-body {
                padding: 18px;
            }
            .set-pref-row {
                align-items: flex-start;
            }
        }
    </style>
@endpush

@section('content')
    <div class="app-content content">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper">
            <div class="content-body set-page">

                <!-- Page Header -->
                <div class="set-page-header">
                    <div>
                        <h1 class="set-page-title">Settings</h1>
                        <p class="set-page-subtitle">
                            @if($isAdmin)
                                Customize your interface preferences, notifications, and system configuration.
                            @else
                                Personalize your visual theme, notification alerts, and regional display preferences.
                            @endif
                        </p>
                    </div>
                    <div class="set-header-actions">
                        <a href="{{ route('account.index') }}" class="set-header-pill-btn">
                            <i class="feather icon-user"></i>
                            <span>My Account</span>
                        </a>
                        <a href="{{ route('dashboard') }}" class="set-header-pill-btn">
                            <i class="feather icon-home"></i>
                            <span>Dashboard</span>
                        </a>
                    </div>
                </div>

                <!-- Flash Alerts -->
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show set-alert" role="alert">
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
                    <div class="alert alert-danger alert-dismissible fade show set-alert" role="alert">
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
                    <div class="alert alert-danger alert-dismissible fade show set-alert" role="alert">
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

                <!-- Settings Hero Banner -->
                <div class="set-hero-banner">
                    <div class="set-hero-inner">
                        <div class="set-hero-left">
                            <div class="set-hero-icon-badge">
                                <i class="feather icon-sliders"></i>
                            </div>
                            <div>
                                <h2 class="set-hero-title">Workspace &amp; Study Preferences</h2>
                                <p class="set-hero-desc">
                                    Tailor how Aspire Learners looks, sounds, and keeps you informed.
                                </p>
                            </div>
                        </div>
                        <div class="set-hero-chips">
                            <div class="set-hero-chip">
                                <div class="set-hero-chip-label">
                                    <i class="feather icon-{{ $currentTheme === 'dark' ? 'moon' : 'sun' }}" id="heroThemeIcon"></i>
                                    <span>Theme</span>
                                </div>
                                <div class="set-hero-chip-value" id="heroThemeLabel">
                                    {{ $currentTheme === 'dark' ? 'Dark Mode' : 'Light Mode' }}
                                </div>
                            </div>
                            <div class="set-hero-chip">
                                <div class="set-hero-chip-label">
                                    <i class="feather icon-clock"></i>
                                    <span>Timezone</span>
                                </div>
                                <div class="set-hero-chip-value">Europe/London</div>
                            </div>
                        </div>
                    </div>
                </div>

                @if($isAdmin)
                    <!-- Admin Segmented Tab Switcher -->
                    <ul class="nav nav-pills set-tabs-bar" id="settingsTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link {{ $systemTabActive ? '' : 'active' }}" id="preferences-tab" data-toggle="tab" href="#preferences-pane" role="tab"
                                aria-controls="preferences-pane" aria-selected="{{ $systemTabActive ? 'false' : 'true' }}">
                                <i class="feather icon-sliders"></i>
                                <span>User Preferences</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $systemTabActive ? 'active' : '' }}" id="system-tab" data-toggle="tab" href="#system-pane" role="tab"
                                aria-controls="system-pane" aria-selected="{{ $systemTabActive ? 'true' : 'false' }}">
                                <i class="feather icon-server"></i>
                                <span>System &amp; Backup Configuration</span>
                            </a>
                        </li>
                    </ul>
                @endif

                <form action="{{ route('settings.update') }}" method="POST" id="settingsForm">
                    @csrf

                    <div class="tab-content" id="settingsTabContent">
                        <!-- TAB 1: User Preferences -->
                        <div class="tab-pane fade {{ $systemTabActive ? '' : 'show active' }}" id="preferences-pane" role="tabpanel"
                            aria-labelledby="{{ $isAdmin ? 'preferences-tab' : '' }}">

                            <div class="row">
                                <!-- Left Column: Appearance & Notifications -->
                                <div class="col-xl-7 col-lg-7 col-12">

                                    <!-- Card 1: Appearance & Theme -->
                                    <div class="set-card mb-2">
                                        <div class="set-card-header">
                                            <div class="set-card-title-group">
                                                <div class="set-card-icon-box set-icon-amber">
                                                    <i class="feather icon-sun"></i>
                                                </div>
                                                <div>
                                                    <h3 class="set-card-title">Appearance &amp; Theme</h3>
                                                    <p class="set-card-subtitle">Choose a theme that feels comfortable on your eyes.</p>
                                                </div>
                                            </div>
                                            <span class="set-pill-badge set-pill-blue" id="themeStatusBadge">
                                                {{ $currentTheme === 'dark' ? 'Dark Active' : 'Light Active' }}
                                            </span>
                                        </div>

                                        <div class="set-card-body">
                                            <div class="set-theme-grid">
                                                <!-- Light Mode Option -->
                                                <label class="mb-0 w-100">
                                                    <input type="radio" name="theme" value="light" class="d-none theme-radio"
                                                        {{ $currentTheme === 'light' ? 'checked' : '' }}>
                                                    <div class="set-theme-card {{ $currentTheme === 'light' ? 'active' : '' }}" id="themeCardLight">
                                                        <span class="set-theme-check" aria-hidden="true">
                                                            <i class="feather icon-check"></i>
                                                        </span>
                                                        <div class="set-theme-mockup set-mockup-light">
                                                            <div class="set-mockup-sidebar">
                                                                <div class="set-mockup-sb-bar is-active"></div>
                                                                <div class="set-mockup-sb-bar" style="width: 75%;"></div>
                                                                <div class="set-mockup-sb-bar" style="width: 60%;"></div>
                                                            </div>
                                                            <div class="set-mockup-main">
                                                                <div class="set-mockup-top"></div>
                                                                <div class="set-mockup-cards">
                                                                    <div class="set-mockup-hero"></div>
                                                                    <div class="set-mockup-panel"></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="set-theme-meta">
                                                            <div>
                                                                <h4 class="set-theme-name">
                                                                    <i class="feather icon-sun text-warning"></i>
                                                                    <span>Light Mode</span>
                                                                </h4>
                                                                <p class="set-theme-desc">Bright &amp; crisp daytime clarity</p>
                                                            </div>
                                                            <span class="set-pill-badge set-pill-amber">Light</span>
                                                        </div>
                                                    </div>
                                                </label>

                                                <!-- Dark Mode Option -->
                                                <label class="mb-0 w-100">
                                                    <input type="radio" name="theme" value="dark" class="d-none theme-radio"
                                                        {{ $currentTheme === 'dark' ? 'checked' : '' }}>
                                                    <div class="set-theme-card {{ $currentTheme === 'dark' ? 'active' : '' }}" id="themeCardDark">
                                                        <span class="set-theme-check" aria-hidden="true">
                                                            <i class="feather icon-check"></i>
                                                        </span>
                                                        <div class="set-theme-mockup set-mockup-dark">
                                                            <div class="set-mockup-sidebar">
                                                                <div class="set-mockup-sb-bar is-active"></div>
                                                                <div class="set-mockup-sb-bar" style="width: 75%;"></div>
                                                                <div class="set-mockup-sb-bar" style="width: 60%;"></div>
                                                            </div>
                                                            <div class="set-mockup-main">
                                                                <div class="set-mockup-top"></div>
                                                                <div class="set-mockup-cards">
                                                                    <div class="set-mockup-hero"></div>
                                                                    <div class="set-mockup-panel"></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="set-theme-meta">
                                                            <div>
                                                                <h4 class="set-theme-name">
                                                                    <i class="feather icon-moon text-primary"></i>
                                                                    <span>Dark Mode</span>
                                                                </h4>
                                                                <p class="set-theme-desc">Sleek low-glare evening comfort</p>
                                                            </div>
                                                            <span class="set-pill-badge set-pill-neutral">Dark</span>
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Card 2: Notification Preferences -->
                                    <div class="set-card mb-2">
                                        <div class="set-card-header">
                                            <div class="set-card-title-group">
                                                <div class="set-card-icon-box set-icon-blue">
                                                    <i class="feather icon-bell"></i>
                                                </div>
                                                <div>
                                                    <h3 class="set-card-title">Notification Preferences</h3>
                                                    <p class="set-card-subtitle">Manage email alerts and interactive study sounds.</p>
                                                </div>
                                            </div>
                                            <span class="set-pill-badge set-pill-green" id="activeNotifBadge">
                                                {{ $activeNotifCount }}/3 Active
                                            </span>
                                        </div>

                                        <div class="set-card-body">
                                            <div class="set-pref-stack">
                                                <!-- Switch 1 -->
                                                <div class="set-pref-row">
                                                    <div class="set-pref-left">
                                                        <div class="set-pref-icon set-icon-blue">
                                                            <i class="feather icon-mail"></i>
                                                        </div>
                                                        <div>
                                                            <label class="set-pref-title d-block" for="announcementsEmailSwitch">
                                                                Announcement &amp; Notice Alerts
                                                            </label>
                                                            <p class="set-pref-desc">
                                                                Receive email notifications whenever a new class announcement is published.
                                                            </p>
                                                        </div>
                                                    </div>
                                                    <label class="set-switch" aria-label="Announcement and Notice Alerts">
                                                        <input type="hidden" name="pref_announcements_email" value="0">
                                                        <input type="checkbox" class="pref-switch-input" id="announcementsEmailSwitch"
                                                            name="pref_announcements_email" value="1"
                                                            {{ $announcementsEnabled ? 'checked' : '' }}>
                                                        <span class="set-switch-slider"></span>
                                                    </label>
                                                </div>

                                                <!-- Switch 2 -->
                                                <div class="set-pref-row">
                                                    <div class="set-pref-left">
                                                        <div class="set-pref-icon set-icon-amber">
                                                            <i class="feather icon-calendar"></i>
                                                        </div>
                                                        <div>
                                                            <label class="set-pref-title d-block" for="assessmentsEmailSwitch">
                                                                Assessments &amp; Homework Reminders
                                                            </label>
                                                            <p class="set-pref-desc">
                                                                Stay notified about upcoming weekly paper deadlines and published exam results.
                                                            </p>
                                                        </div>
                                                    </div>
                                                    <label class="set-switch" aria-label="Assessments and Homework Reminders">
                                                        <input type="hidden" name="pref_assessments_email" value="0">
                                                        <input type="checkbox" class="pref-switch-input" id="assessmentsEmailSwitch"
                                                            name="pref_assessments_email" value="1"
                                                            {{ $assessmentsEnabled ? 'checked' : '' }}>
                                                        <span class="set-switch-slider"></span>
                                                    </label>
                                                </div>

                                                <!-- Switch 3 -->
                                                <div class="set-pref-row">
                                                    <div class="set-pref-left">
                                                        <div class="set-pref-icon set-icon-purple">
                                                            <i class="feather icon-volume-2"></i>
                                                        </div>
                                                        <div>
                                                            <label class="set-pref-title d-block" for="soundAlertsSwitch">
                                                                Audio Cues &amp; Sound Alerts
                                                            </label>
                                                            <p class="set-pref-desc">
                                                                Play gentle helpful sounds during practice tests and timer notifications.
                                                            </p>
                                                        </div>
                                                    </div>
                                                    <label class="set-switch" aria-label="Audio Cues and Sound Alerts">
                                                        <input type="hidden" name="pref_sound_alerts" value="0">
                                                        <input type="checkbox" class="pref-switch-input" id="soundAlertsSwitch"
                                                            name="pref_sound_alerts" value="1"
                                                            {{ $soundAlertsEnabled ? 'checked' : '' }}>
                                                        <span class="set-switch-slider"></span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>

                                <!-- Right Column: Region & Display + Save Actions -->
                                <div class="col-xl-5 col-lg-5 col-12">

                                    <!-- Card 3: Region & Display -->
                                    <div class="set-card mb-2">
                                        <div class="set-card-header">
                                            <div class="set-card-title-group">
                                                <div class="set-card-icon-box set-icon-purple">
                                                    <i class="feather icon-globe"></i>
                                                </div>
                                                <div>
                                                    <h3 class="set-card-title">Region &amp; Display Preferences</h3>
                                                    <p class="set-card-subtitle">Academic timezone and date formatting.</p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="set-card-body">
                                            <div class="form-group">
                                                <label class="set-label">Timezone</label>
                                                <div class="set-readonly-box" aria-readonly="true">
                                                    <span>Europe/London (GMT / BST)</span>
                                                    <span class="set-pill-badge set-pill-neutral">
                                                        <i class="feather icon-lock"></i> Standard
                                                    </span>
                                                </div>
                                                <small class="d-block mt-50" style="color: var(--set-muted);">
                                                    Standard academic calendar timezone.
                                                </small>
                                            </div>

                                            <div class="form-group mb-0">
                                                <label for="prefDateFormat" class="set-label">Date Format</label>
                                                <select id="prefDateFormat" name="pref_date_format"
                                                    class="form-control set-control @error('pref_date_format') is-invalid @enderror">
                                                    <option value="d/m/Y" {{ $dateFormatValue === 'd/m/Y' ? 'selected' : '' }}>DD/MM/YYYY (UK Standard)</option>
                                                    <option value="m/d/Y" {{ $dateFormatValue === 'm/d/Y' ? 'selected' : '' }}>MM/DD/YYYY</option>
                                                    <option value="Y-m-d" {{ $dateFormatValue === 'Y-m-d' ? 'selected' : '' }}>YYYY-MM-DD (ISO)</option>
                                                </select>
                                                @error('pref_date_format')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                                <div class="set-preview-chip">
                                                    <i class="feather icon-calendar text-primary"></i>
                                                    <span>Sample: <strong id="datePreviewSample">{{ now()->format(in_array($dateFormatValue, ['d/m/Y', 'm/d/Y', 'Y-m-d'], true) ? $dateFormatValue : 'd/m/Y') }}</strong></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Card 4: Save & Account Shortcuts -->
                                    <div class="set-card mb-2">
                                        <div class="set-card-body">
                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                <span class="set-card-title" style="font-size: 0.96rem;">Save Preferences</span>
                                                <span class="set-pill-badge set-pill-green d-none" id="unsavedPrefsBadge">
                                                    Unsaved Changes
                                                </span>
                                            </div>
                                            <p class="set-card-subtitle mb-2">
                                                Theme changes preview immediately. Click below to save your notification and display settings.
                                            </p>
                                            <button type="submit" class="btn set-btn-primary btn-block mb-2" id="saveSettingsBtn">
                                                <i class="feather icon-save"></i>
                                                <span>Save Settings</span>
                                            </button>

                                            <div class="pt-2" style="border-top: 1px solid var(--set-border);">
                                                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
                                                    <span class="small" style="color: var(--set-muted);">
                                                        Looking for profile or password settings?
                                                    </span>
                                                    <a href="{{ route('account.index') }}" class="font-weight-bold small text-primary">
                                                        Go to My Account &rarr;
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>

                        </div>

                        @if($isAdmin)
                            <!-- TAB 2: Admin System & Backup Configuration -->
                            <div class="tab-pane fade {{ $systemTabActive ? 'show active' : '' }}" id="system-pane" role="tabpanel" aria-labelledby="system-tab">

                                <div class="row">
                                    <div class="col-lg-7 col-12">
                                        <!-- Storage Configuration -->
                                        <div class="set-card mb-2">
                                            <div class="set-card-header">
                                                <div class="set-card-title-group">
                                                    <div class="set-card-icon-box set-icon-blue">
                                                        <i class="feather icon-server"></i>
                                                    </div>
                                                    <div>
                                                        <h3 class="set-card-title">Storage Configuration</h3>
                                                        <p class="set-card-subtitle">Backup volume location and capacity overview.</p>
                                                    </div>
                                                </div>
                                                <span class="set-pill-badge set-pill-neutral">
                                                    <i class="feather icon-lock"></i> Read-Only
                                                </span>
                                            </div>

                                            <div class="set-card-body">
                                                <div class="form-group">
                                                    <label class="set-label">Default Storage Path</label>
                                                    <div class="set-readonly-box" aria-readonly="true">
                                                        <span>{{ setting('storage_default_path', '/app/storage/restore') }}</span>
                                                        <i class="feather icon-folder text-primary"></i>
                                                    </div>
                                                </div>

                                                <div class="form-group">
                                                    <div class="d-flex justify-content-between align-items-center mb-50">
                                                        <label class="set-label mb-0">Storage Usage</label>
                                                        <span class="small font-weight-bold text-primary">31.3% (156.7 GB / 500 GB)</span>
                                                    </div>
                                                    <div class="set-storage-track">
                                                        <div class="set-storage-fill" style="width: 31.3%;"></div>
                                                    </div>
                                                </div>

                                                <div class="set-info-tile">
                                                    <div class="set-info-label">Available Space</div>
                                                    <div class="set-info-value d-flex align-items-center" style="gap: 8px;">
                                                        <i class="feather icon-hard-drive text-success"></i>
                                                        <span>343.3 GB remaining on backup volume</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- System Notifications -->
                                        <div class="set-card mb-2">
                                            <div class="set-card-header">
                                                <div class="set-card-title-group">
                                                    <div class="set-card-icon-box set-icon-amber">
                                                        <i class="feather icon-mail"></i>
                                                    </div>
                                                    <div>
                                                        <h3 class="set-card-title">Automated Backup Notifications</h3>
                                                        <p class="set-card-subtitle">Control system health and backup alert delivery.</p>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="set-card-body">
                                                <div class="set-pref-row mb-2">
                                                    <div class="set-pref-left">
                                                        <div class="set-pref-icon set-icon-amber">
                                                            <i class="feather icon-bell"></i>
                                                        </div>
                                                        <div>
                                                            <label class="set-pref-title d-block" for="EmailNotificationSwitch">
                                                                Email Notifications
                                                            </label>
                                                            <p class="set-pref-desc">
                                                                Receive backup and system health alerts via email.
                                                            </p>
                                                        </div>
                                                    </div>
                                                    <label class="set-switch" aria-label="Backup Email Notifications">
                                                        <input type="hidden" name="notification_email_enabled" value="0">
                                                        <input type="checkbox" id="EmailNotificationSwitch"
                                                            name="notification_email_enabled" value="1"
                                                            {{ setting('notification_email_enabled') ? 'checked' : '' }}>
                                                        <span class="set-switch-slider"></span>
                                                    </label>
                                                </div>

                                                <div class="form-group mb-0">
                                                    <label for="NotificationEmail" class="set-label">Notification Recipient Email</label>
                                                    <input type="email" id="NotificationEmail" name="notification_email"
                                                        class="form-control set-control @error('notification_email') is-invalid @enderror"
                                                        placeholder="admin@aspire.com"
                                                        value="{{ old('notification_email', setting('notification_email', $user->email)) }}">
                                                    @error('notification_email')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-lg-5 col-12">
                                        <!-- System Information -->
                                        <div class="set-card mb-2">
                                            <div class="set-card-header">
                                                <div class="set-card-title-group">
                                                    <div class="set-card-icon-box set-icon-green">
                                                        <i class="feather icon-cpu"></i>
                                                    </div>
                                                    <div>
                                                        <h3 class="set-card-title">System Information</h3>
                                                        <p class="set-card-subtitle">Runtime diagnostics and backup status.</p>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="set-card-body">
                                                <div class="set-info-grid">
                                                    <div class="set-info-tile">
                                                        <div class="set-info-label">Backup Service Status</div>
                                                        <div class="set-info-value">
                                                            <span class="set-pill-badge set-pill-green">
                                                                <i class="feather icon-check"></i> Operational
                                                            </span>
                                                            <div class="small mt-50" style="color: var(--set-muted);">
                                                                {{ setting('system_backup_status', 'Healthy') }}
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="set-info-tile">
                                                        <div class="set-info-label">Last System Backup</div>
                                                        <div class="set-info-value">
                                                            {{ setting('system_last_backup', now()->subHours(6)->format('Y-m-d H:i')) }}
                                                        </div>
                                                    </div>

                                                    <div class="set-info-tile">
                                                        <div class="set-info-label">Framework Version</div>
                                                        <div class="set-info-value">
                                                            <span class="set-pill-badge set-pill-blue">
                                                                Laravel {{ app()->version() }}
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <div class="set-info-tile">
                                                        <div class="set-info-label">Database Engine</div>
                                                        <div class="set-info-value">
                                                            {{ setting('system_database_engine', config('database.default', 'mysql')) }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="set-card mb-2">
                                            <div class="set-card-body">
                                                <h4 class="set-card-title mb-50" style="font-size: 0.96rem;">Apply Configuration</h4>
                                                <p class="set-card-subtitle mb-2">
                                                    Saves both user preferences and system backup notification settings.
                                                </p>
                                                <button type="submit" class="btn set-btn-primary btn-block" id="saveAllSettingsBtn">
                                                    <i class="feather icon-save"></i>
                                                    <span>Save All Settings</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        @endif

                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @if(session('success'))
        <script>
            try {
                localStorage.setItem('theme', @json($currentTheme));
            } catch (e) {}
        </script>
    @endif
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var themeRadios = document.querySelectorAll('.theme-radio');
            var cardLight = document.getElementById('themeCardLight');
            var cardDark = document.getElementById('themeCardDark');
            var themeStatusBadge = document.getElementById('themeStatusBadge');
            var heroThemeLabel = document.getElementById('heroThemeLabel');
            var heroThemeIcon = document.getElementById('heroThemeIcon');
            var unsavedBadge = document.getElementById('unsavedPrefsBadge');

            function markUnsaved() {
                if (unsavedBadge) {
                    unsavedBadge.classList.remove('d-none');
                }
            }

            function syncThemeUI(theme) {
                var isDark = theme === 'dark';
                if (cardLight && cardDark) {
                    cardLight.classList.toggle('active', !isDark);
                    cardDark.classList.toggle('active', isDark);
                }
                themeRadios.forEach(function (radio) {
                    radio.checked = radio.value === theme;
                });
                if (themeStatusBadge) {
                    themeStatusBadge.textContent = isDark ? 'Dark Active' : 'Light Active';
                }
                if (heroThemeLabel) {
                    heroThemeLabel.textContent = isDark ? 'Dark Mode' : 'Light Mode';
                }
                if (heroThemeIcon) {
                    heroThemeIcon.className = 'feather icon-' + (isDark ? 'moon' : 'sun');
                }
            }

            themeRadios.forEach(function (radio) {
                radio.addEventListener('change', function () {
                    var selectedTheme = this.value === 'dark' ? 'dark' : 'light';
                    syncThemeUI(selectedTheme);
                    if (typeof window.toggleAppTheme === 'function') {
                        window.toggleAppTheme(selectedTheme);
                    }
                    markUnsaved();
                });
            });

            // Keep theme preview cards synchronized if user toggles theme via header button
            window.addEventListener('appThemeChanged', function (e) {
                if (e && e.detail && e.detail.theme) {
                    syncThemeUI(e.detail.theme);
                }
            });

            // Live notification counter badge
            var prefSwitches = document.querySelectorAll('.pref-switch-input');
            var activeNotifBadge = document.getElementById('activeNotifBadge');

            function updateNotifCount() {
                if (!activeNotifBadge || !prefSwitches.length) return;
                var count = 0;
                prefSwitches.forEach(function (sw) {
                    if (sw.checked) count++;
                });
                activeNotifBadge.textContent = count + '/' + prefSwitches.length + ' Active';
            }

            prefSwitches.forEach(function (sw) {
                sw.addEventListener('change', function () {
                    updateNotifCount();
                    markUnsaved();
                });
            });

            // Live date format sample preview
            var dateSelect = document.getElementById('prefDateFormat');
            var dateSample = document.getElementById('datePreviewSample');
            if (dateSelect && dateSample) {
                dateSelect.addEventListener('change', function () {
                    var now = new Date();
                    var dd = String(now.getDate()).padStart(2, '0');
                    var mm = String(now.getMonth() + 1).padStart(2, '0');
                    var yyyy = now.getFullYear();

                    if (this.value === 'm/d/Y') {
                        dateSample.textContent = mm + '/' + dd + '/' + yyyy;
                    } else if (this.value === 'Y-m-d') {
                        dateSample.textContent = yyyy + '-' + mm + '-' + dd;
                    } else {
                        dateSample.textContent = dd + '/' + mm + '/' + yyyy;
                    }
                    markUnsaved();
                });
            }

            // Prevent duplicate form submits
            var settingsForm = document.getElementById('settingsForm');
            var saveSettingsBtn = document.getElementById('saveSettingsBtn');
            var saveAllSettingsBtn = document.getElementById('saveAllSettingsBtn');
            if (settingsForm) {
                settingsForm.addEventListener('submit', function () {
                    [saveSettingsBtn, saveAllSettingsBtn].forEach(function (btn) {
                        if (btn) {
                            btn.disabled = true;
                            btn.innerHTML = '<i class="feather icon-loader"></i><span>Saving...</span>';
                        }
                    });
                });
            }
        });
    </script>
@endpush

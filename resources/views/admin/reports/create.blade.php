@extends('layouts.app')

@section('title', 'Create a Report - Individual & Group Reports')

@push('styles')
<style>
    /* ==========================================================================
       CREATE A REPORT - INDIVIDUAL STUDENT REPORT (MATCHING REFERENCE DESIGN)
       ========================================================================== */
    .rep-shell {
        max-width: 1440px;
        margin: 0 auto;
    }

    .rep-page-header {
        max-width: 1440px;
        margin-left: auto;
        margin-right: auto;
    }

    .rep-breadcrumbs a {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .rep-breadcrumb-current {
        color: #334155;
        font-weight: 600;
    }

    .dark-layout .rep-breadcrumb-current {
        color: #e2e8f0;
    }

    /* Mode Switcher (Individual Report | Group Report) */
    .rep-mode-switcher {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #e9eef6;
        border: 1px solid #d7e0ec;
        border-radius: 10px;
        padding: 4px;
    }

    .dark-layout .rep-mode-switcher {
        background: #0f172a;
        border-color: #334155;
    }

    .rep-mode-btn {
        border: none;
        background: transparent;
        color: #475569;
        font-size: 0.84rem;
        font-weight: 600;
        padding: 7px 14px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.16s ease;
        white-space: nowrap;
    }

    .rep-mode-btn:hover:not(.is-active) {
        color: #063080;
    }

    .rep-mode-btn.is-active {
        background: #ffffff;
        color: #063080;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }

    .dark-layout .rep-mode-btn {
        color: #94a3b8;
    }

    .dark-layout .rep-mode-btn:hover:not(.is-active) {
        color: #f8fafc;
    }

    .dark-layout .rep-mode-btn.is-active {
        background: #1e293b;
        color: #f8fafc;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
    }

    /* Group KPI Delta Stack */
    .rep-delta-stack {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 2px;
        flex-shrink: 0;
    }

    .rep-delta-pill {
        font-size: 0.68rem;
        font-weight: 800;
        padding: 2px 7px;
        border-radius: 6px;
        line-height: 1.3;
    }

    .rep-delta-pill.is-up {
        background: #dcfce7;
        color: #15803d;
    }

    .rep-delta-pill.is-down {
        background: #fee2e2;
        color: #b91c1c;
    }

    .rep-delta-pill.is-flat {
        background: #f1f5f9;
        color: #475569;
    }

    .rep-delta-sub {
        font-size: 0.66rem;
        color: #64748b;
        font-weight: 500;
        white-space: nowrap;
    }

    .dark-layout .rep-delta-sub {
        color: #94a3b8;
    }

    /* Group Score Distribution Chart */
    .rep-dist-chart {
        position: relative;
        height: 192px;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        padding-top: 20px;
    }

    .rep-dist-grid {
        position: absolute;
        inset: 20px 6px 28px 6px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        pointer-events: none;
    }

    .rep-dist-gridline {
        border-top: 1px solid #eef2f7;
        width: 100%;
    }

    .dark-layout .rep-dist-gridline {
        border-top-color: rgba(51, 65, 85, 0.55);
    }

    .rep-dist-bars {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: flex-end;
        justify-content: space-around;
        gap: 12px;
        height: 144px;
        padding: 0 12px;
        border-bottom: 1px solid #e2e8f0;
    }

    .dark-layout .rep-dist-bars {
        border-bottom-color: #334155;
    }

    .rep-dist-col {
        flex: 1;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-end;
        min-width: 0;
    }

    .rep-dist-count {
        font-size: 0.8rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 5px;
        font-variant-numeric: tabular-nums;
    }

    .dark-layout .rep-dist-count {
        color: #f8fafc;
    }

    .rep-dist-bar {
        width: 100%;
        max-width: 58px;
        background: #1d6ef2;
        border-radius: 6px 6px 0 0;
        transition: height 0.35s ease;
    }

    .rep-dist-bar.is-empty {
        background: #e2e8f0;
        height: 3px !important;
    }

    .dark-layout .rep-dist-bar.is-empty {
        background: #334155;
    }

    .rep-dist-labels {
        display: flex;
        justify-content: space-around;
        gap: 12px;
        padding: 8px 12px 0;
    }

    .rep-dist-label {
        flex: 1;
        text-align: center;
        font-size: 0.77rem;
        font-weight: 500;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dark-layout .rep-dist-label {
        color: #94a3b8;
    }

    /* Group Subject Average Performance Rows */
    .rep-subavg-row {
        padding: 8px 0;
    }

    .rep-subavg-row:first-child {
        padding-top: 2px;
    }

    .rep-subavg-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 6px;
        font-size: 0.85rem;
    }

    .rep-subavg-label {
        color: #1e293b;
        font-weight: 500;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .dark-layout .rep-subavg-label {
        color: #e2e8f0;
    }

    .rep-status-pill.passed {
        background: #dcfce7;
        color: #15803d;
    }

    .rep-status-pill.failed {
        background: #fee2e2;
        color: #b91c1c;
    }

    .rep-status-pill.in_progress {
        background: #fef3c7;
        color: #b45309;
    }

    .rep-status-pill.not_started {
        background: #f1f5f9;
        color: #475569;
    }

    .dark-layout .rep-status-pill.passed {
        background: rgba(16, 185, 129, 0.2);
        color: #6ee7b7;
    }

    .dark-layout .rep-status-pill.failed {
        background: rgba(239, 68, 68, 0.2);
        color: #fca5a5;
    }

    .dark-layout .rep-status-pill.in_progress {
        background: rgba(245, 158, 11, 0.2);
        color: #fcd34d;
    }

    .dark-layout .rep-status-pill.not_started {
        background: rgba(148, 163, 184, 0.18);
        color: #cbd5e1;
    }

    /* Main Header Block */
    .rep-header-bar {
        background: #ffffff;
        border: 1px solid #e5eaf2;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 18px;
    }

    .dark-layout .rep-header-bar {
        background: #1e293b;
        border-color: #334155;
    }

    .rep-page-title {
        font-size: 1.28rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0 0 10px;
        line-height: 1.25;
    }

    .dark-layout .rep-page-title {
        color: #f8fafc;
    }

    .rep-selector-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 6px;
    }

    .rep-select-pill {
        appearance: auto;
        background: #ffffff;
        border: 1px solid #d7e0ec;
        border-radius: 8px;
        padding: 6px 12px;
        font-size: 0.87rem;
        font-weight: 600;
        color: #1e293b;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        max-width: 100%;
        cursor: pointer;
    }

    .dark-layout .rep-select-pill {
        background: #1e293b;
        border-color: #334155;
        color: #f1f5f9;
    }

    .rep-test-meta {
        font-size: 0.88rem;
        color: #475569;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .dark-layout .rep-test-meta {
        color: #cbd5e1;
    }

    .rep-timestamp-line {
        font-size: 0.82rem;
        color: #64748b;
        margin: 0;
    }

    .dark-layout .rep-timestamp-line {
        color: #94a3b8;
    }

    /* Action Buttons Row */
    .rep-action-buttons {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .rep-action-btn {
        background: #ffffff;
        border: 1px solid #d7e0ec;
        color: #1e293b !important;
        border-radius: 8px;
        padding: 7px 13px;
        font-size: 0.83rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.16s ease;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        text-decoration: none !important;
        white-space: nowrap;
    }

    .rep-action-btn:hover:not(:disabled) {
        border-color: #2477F9;
        color: #2477F9 !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(36, 119, 249, 0.12);
    }

    .rep-action-btn:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    .dark-layout .rep-action-btn {
        background: #1e293b;
        border-color: #334155;
        color: #f1f5f9 !important;
    }

    /* 4 KPI Summary Cards */
    .rep-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 16px;
    }

    @media (max-width: 1199px) {
        .rep-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575px) {
        .rep-kpi-grid {
            grid-template-columns: 1fr;
        }
    }

    .rep-kpi-card {
        background: #ffffff;
        border: 1px solid #e5eaf2;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        display: flex;
        align-items: center;
        gap: 14px;
        position: relative;
    }

    .dark-layout .rep-kpi-card {
        background: #1e293b;
        border-color: #334155;
    }

    .rep-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .rep-kpi-icon.pink { background: #fee2e2; color: #ef4444; }
    .rep-kpi-icon.cyan { background: #e0f2fe; color: #0891b2; }
    .rep-kpi-icon.amber { background: #fef3c7; color: #d97706; }
    .rep-kpi-icon.green { background: #dcfce7; color: #16a34a; }

    .dark-layout .rep-kpi-icon.pink { background: rgba(239, 68, 68, 0.18); color: #fca5a5; }
    .dark-layout .rep-kpi-icon.cyan { background: rgba(8, 145, 178, 0.18); color: #67e8f9; }
    .dark-layout .rep-kpi-icon.amber { background: rgba(217, 119, 6, 0.18); color: #fcd34d; }
    .dark-layout .rep-kpi-icon.green { background: rgba(22, 163, 74, 0.18); color: #6ee7b7; }

    .rep-kpi-body {
        min-width: 0;
        flex: 1;
    }

    .rep-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 3px;
    }

    .rep-kpi-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: #64748b;
    }

    .dark-layout .rep-kpi-label {
        color: #94a3b8;
    }

    .rep-pass-pill {
        font-size: 0.67rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        padding: 2px 8px;
        border-radius: 6px;
        text-transform: uppercase;
    }

    .rep-pass-pill.passed { background: #dcfce7; color: #15803d; }
    .rep-pass-pill.failed { background: #fee2e2; color: #b91c1c; }
    .rep-pass-pill.progress { background: #fef3c7; color: #b45309; }

    .rep-kpi-value {
        font-size: 1.32rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
        margin-bottom: 2px;
        font-variant-numeric: tabular-nums;
    }

    .dark-layout .rep-kpi-value {
        color: #f8fafc;
    }

    .rep-kpi-sub {
        font-size: 0.76rem;
        color: #64748b;
        font-weight: 500;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dark-layout .rep-kpi-sub {
        color: #94a3b8;
    }

    /* Middle 2-Column Breakdown Cards */
    .rep-mid-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 16px;
    }

    @media (max-width: 991px) {
        .rep-mid-grid {
            grid-template-columns: 1fr;
        }
    }

    .rep-panel-card {
        background: #ffffff;
        border: 1px solid #e5eaf2;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }

    .dark-layout .rep-panel-card {
        background: #1e293b;
        border-color: #334155;
    }

    .rep-panel-title {
        font-size: 0.98rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 14px;
    }

    .dark-layout .rep-panel-title {
        color: #f8fafc;
    }

    .rep-st-row {
        display: grid;
        grid-template-columns: minmax(140px, 1.15fr) minmax(100px, 1fr) 44px;
        align-items: center;
        gap: 12px;
        padding: 7px 0;
        font-size: 0.85rem;
    }

    .rep-st-label {
        color: #1e293b;
        font-weight: 500;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .dark-layout .rep-st-label {
        color: #e2e8f0;
    }

    .rep-progress-track {
        height: 8px;
        background: #e9eef5;
        border-radius: 999px;
        overflow: hidden;
    }

    .dark-layout .rep-progress-track {
        background: #0f172a;
    }

    .rep-progress-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.35s ease;
    }

    .rep-fill-green { background: #16a34a; }
    .rep-fill-orange { background: #f97316; }
    .rep-fill-amber { background: #eab308; }
    .rep-fill-red { background: #ef4444; }

    .rep-pct-text {
        text-align: right;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .rep-text-green { color: #16a34a; }
    .rep-text-orange { color: #f97316; }
    .rep-text-amber { color: #d97706; }
    .rep-text-red { color: #ef4444; }

    .rep-qt-row {
        display: grid;
        grid-template-columns: minmax(120px, 1fr) auto 44px;
        align-items: center;
        gap: 14px;
        padding: 7px 0;
        font-size: 0.85rem;
        border-bottom: 1px dashed rgba(226, 232, 240, 0.7);
    }

    .dark-layout .rep-qt-row {
        border-bottom-color: rgba(51, 65, 85, 0.65);
    }

    .rep-qt-row:last-child {
        border-bottom: none;
    }

    .rep-qt-detail {
        color: #64748b;
        font-size: 0.82rem;
        font-weight: 500;
        white-space: nowrap;
    }

    .dark-layout .rep-qt-detail {
        color: #94a3b8;
    }

    /* Question-by-Question Table Card */
    .rep-table-card {
        background: #ffffff;
        border: 1px solid #e5eaf2;
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        overflow: hidden;
    }

    .dark-layout .rep-table-card {
        background: #1e293b;
        border-color: #334155;
    }

    .rep-table-headbar {
        padding: 16px 20px;
        border-bottom: 1px solid #edf2f7;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .dark-layout .rep-table-headbar {
        border-bottom-color: #334155;
    }

    .rep-q-table {
        width: 100%;
        margin-bottom: 0;
        font-size: 0.84rem;
    }

    .rep-q-table thead th {
        background: #f8fafc;
        color: #475569;
        font-weight: 700;
        font-size: 0.77rem;
        border-top: none;
        border-bottom: 1px solid #e5eaf2;
        padding: 11px 14px;
        white-space: nowrap;
    }

    .dark-layout .rep-q-table thead th {
        background: #162033;
        color: #94a3b8;
        border-bottom-color: #334155;
    }

    .rep-q-table tbody td {
        padding: 11px 14px;
        vertical-align: middle;
        border-top: 1px solid #f1f5f9;
        color: #1e293b;
    }

    .dark-layout .rep-q-table tbody td {
        border-top-color: #293548;
        color: #e2e8f0;
    }

    .rep-q-table tbody tr:hover {
        background: #fafcff;
    }

    .dark-layout .rep-q-table tbody tr:hover {
        background: #243044;
    }

    .rep-status-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .rep-status-pill.correct,
    .rep-status-pill.graded {
        background: #dcfce7;
        color: #15803d;
    }

    .rep-status-pill.partial {
        background: #fef3c7;
        color: #b45309;
    }

    .rep-status-pill.incorrect {
        background: #fee2e2;
        color: #b91c1c;
    }

    .rep-status-pill.pending {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .rep-status-pill.skipped {
        background: #f1f5f9;
        color: #475569;
    }

    .dark-layout .rep-status-pill.correct,
    .dark-layout .rep-status-pill.graded {
        background: rgba(16, 185, 129, 0.2);
        color: #6ee7b7;
    }

    .dark-layout .rep-status-pill.partial {
        background: rgba(245, 158, 11, 0.2);
        color: #fcd34d;
    }

    .dark-layout .rep-status-pill.incorrect {
        background: rgba(239, 68, 68, 0.2);
        color: #fca5a5;
    }

    .rep-action-link {
        color: #2563eb;
        font-weight: 600;
        font-size: 0.8rem;
        background: none;
        border: none;
        padding: 0;
        cursor: pointer;
        white-space: nowrap;
    }

    .rep-action-link:hover {
        text-decoration: underline;
    }

    .dark-layout .rep-action-link {
        color: #60a5fa;
    }

    .rep-status-filter-btn {
        border: 1px solid #dce4ef;
        background: #f8fafc;
        color: #475569;
        font-size: 0.76rem;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
        cursor: pointer;
    }

    .rep-status-filter-btn.is-active {
        background: #063080;
        border-color: #063080;
        color: #ffffff;
    }

    .dark-layout .rep-status-filter-btn {
        background: #0f172a;
        border-color: #334155;
        color: #cbd5e1;
    }

    .dark-layout .rep-status-filter-btn.is-active {
        background: #2477F9;
        border-color: #2477F9;
        color: #ffffff;
    }

    /* Clean Print Stylesheet */
    @media print {
        .main-menu,
        .header-navbar,
        .footer,
        .rep-no-print,
        .rep-action-buttons {
            display: none !important;
        }
        .app-content {
            margin-left: 0 !important;
            padding-top: 0 !important;
            background: #ffffff !important;
        }
        .rep-header-bar {
            background: transparent !important;
            border: none !important;
            border-bottom: 1px solid #e2e8f0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            padding: 0 0 12px !important;
        }
        .rep-page-title {
            font-size: 1.55rem;
        }
        .rep-kpi-card,
        .rep-panel-card,
        .rep-table-card {
            box-shadow: none !important;
            break-inside: avoid;
        }
        .rep-dist-bar,
        .rep-progress-fill,
        .rep-status-pill {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .rep-q-table th:last-child,
        .rep-q-table td:last-child {
            display: none !important;
        }
    }
</style>
@endpush

@section('content')
<div class="app-content content">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper">
        <!-- Page Header / Title & Breadcrumbs -->
        <div class="admin-page-header rep-page-header rep-no-print">
            <div class="admin-page-title-wrap">
                <div class="admin-title-row">
                    <h1 class="admin-page-heading">Create a Report</h1>
                    <nav class="admin-breadcrumbs rep-breadcrumbs" aria-label="Breadcrumb">
                        <a href="{{ route('admin.dashboard') }}">
                            <i class="feather icon-home" aria-hidden="true"></i>
                            <span>Home</span>
                        </a>
                        <span class="breadcrumb-sep" aria-hidden="true">&raquo;</span>
                        <a href="{{ route('admin.reports.index') }}">Reports</a>
                        <span class="breadcrumb-sep" aria-hidden="true">&raquo;</span>
                        <span class="rep-breadcrumb-current" id="rep-breadcrumb-mode" aria-current="page">
                            {{ ($initialMode ?? 'individual') === 'group' ? 'Group Report' : 'Individual Report' }}
                        </span>
                    </nav>
                </div>
                <p class="admin-page-subtitle" id="rep-page-subtitle">
                    {{ ($initialMode ?? 'individual') === 'group'
                        ? 'Analyze cohort performance, score distribution, subject averages, and class rankings'
                        : 'Generate, review, grade, print, and share individual student assessment reports' }}
                </p>
            </div>

            <div class="page-actions rep-no-print">
                <div class="rep-mode-switcher" role="tablist" aria-label="Report Type">
                    <button type="button"
                            class="rep-mode-btn {{ ($initialMode ?? 'individual') !== 'group' ? 'is-active' : '' }}"
                            id="btn-mode-individual"
                            data-mode="individual"
                            role="tab"
                            aria-selected="{{ ($initialMode ?? 'individual') !== 'group' ? 'true' : 'false' }}">
                        <i class="feather icon-user"></i>
                        <span>Individual Report</span>
                    </button>
                    <button type="button"
                            class="rep-mode-btn {{ ($initialMode ?? 'individual') === 'group' ? 'is-active' : '' }}"
                            id="btn-mode-group"
                            data-mode="group"
                            role="tab"
                            aria-selected="{{ ($initialMode ?? 'individual') === 'group' ? 'true' : 'false' }}">
                        <i class="feather icon-users"></i>
                        <span>Group Report</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="content-body rep-shell">

            <!-- ==================== INDIVIDUAL REPORT VIEW ==================== -->
            <div id="rep-individual-view" class="{{ ($initialMode ?? 'individual') === 'group' ? 'd-none' : '' }}">

            <!-- Individual Student Report Header -->
            <div class="rep-header-bar">
                <div>
                    <h2 class="rep-page-title">Individual Student Report</h2>
                    <div class="rep-selector-row">
                        <select id="select-student" class="rep-select-pill rep-no-print" aria-label="Select Student">
                            <!-- Hydrated by JS from real-time state -->
                        </select>
                        <span class="d-none d-print-inline font-weight-bold" id="print-student-label"></span>

                        <div class="rep-test-meta">
                            <span>Test:</span>
                            <select id="select-attempt" class="rep-select-pill rep-no-print" aria-label="Select Test Attempt">
                                <!-- Hydrated by JS from real-time state -->
                            </select>
                            <span class="d-none d-print-inline font-weight-bold" id="print-test-label"></span>
                        </div>
                    </div>
                    <p class="rep-timestamp-line" id="rep-timestamp-line">
                        Loading student attempt details...
                    </p>
                </div>

                <div class="rep-action-buttons rep-no-print">
                    <button type="button" class="rep-action-btn" id="btn-export-pdf" disabled>
                        <i class="feather icon-file-text"></i>
                        <span>Export PDF</span>
                    </button>
                    <button type="button" class="rep-action-btn" id="btn-print-report" disabled>
                        <i class="feather icon-printer"></i>
                        <span>Print Report</span>
                    </button>
                    <button type="button" class="rep-action-btn" id="btn-email-parents" disabled>
                        <i class="feather icon-mail"></i>
                        <span>Email to Parents</span>
                    </button>
                    <button type="button" class="rep-action-btn" id="btn-regrade-response" disabled>
                        <i class="feather icon-edit"></i>
                        <span>Regrade Response</span>
                    </button>
                </div>
            </div>

            <!-- Empty State when Selected Student / Scope has no Attempts -->
            <div class="rep-panel-card text-center py-5 d-none" id="rep-empty-state">
                <i class="feather icon-bar-chart-2 font-large-2 text-primary d-block mb-1"></i>
                <h4 class="font-weight-bold mb-50" id="rep-empty-title">No Assessment Attempts Available</h4>
                <p class="text-muted mb-0" id="rep-empty-desc">
                    Select a student who has started or completed an assessment to generate their live report.
                </p>
            </div>

            <!-- Live Report Body -->
            <div id="rep-report-content" class="d-none">
                <!-- 4 KPI Cards -->
                <div class="rep-kpi-grid">
                    <!-- Total Score -->
                    <div class="rep-kpi-card">
                        <div class="rep-kpi-icon pink">
                            <i class="feather icon-trending-up" style="font-size: 20px;"></i>
                        </div>
                        <div class="rep-kpi-body">
                            <div class="rep-kpi-top">
                                <span class="rep-kpi-label">Total Score</span>
                                <span class="rep-pass-pill passed" id="kpi-pass-badge">PASSED</span>
                            </div>
                            <div class="rep-kpi-value" id="kpi-score-value">0 / 0 Marks</div>
                            <div class="rep-kpi-sub" id="kpi-score-pct">0%</div>
                        </div>
                    </div>

                    <!-- Accuracy -->
                    <div class="rep-kpi-card">
                        <div class="rep-kpi-icon cyan">
                            <i class="feather icon-crosshair" style="font-size: 20px;"></i>
                        </div>
                        <div class="rep-kpi-body">
                            <div class="rep-kpi-top">
                                <span class="rep-kpi-label">Accuracy</span>
                            </div>
                            <div class="rep-kpi-value" id="kpi-accuracy-value">0%</div>
                            <div class="rep-kpi-sub" id="kpi-accuracy-sub">—</div>
                        </div>
                    </div>

                    <!-- Percentile Rank -->
                    <div class="rep-kpi-card">
                        <div class="rep-kpi-icon amber">
                            <i class="feather icon-award" style="font-size: 20px;"></i>
                        </div>
                        <div class="rep-kpi-body">
                            <div class="rep-kpi-top">
                                <span class="rep-kpi-label">Percentile Rank</span>
                            </div>
                            <div class="rep-kpi-value" id="kpi-percentile-value">—</div>
                            <div class="rep-kpi-sub" id="kpi-rank-sub">—</div>
                        </div>
                    </div>

                    <!-- Time Taken -->
                    <div class="rep-kpi-card">
                        <div class="rep-kpi-icon green">
                            <i class="feather icon-clock" style="font-size: 20px;"></i>
                        </div>
                        <div class="rep-kpi-body">
                            <div class="rep-kpi-top">
                                <span class="rep-kpi-label">Time Taken</span>
                            </div>
                            <div class="rep-kpi-value" id="kpi-time-value">0m 00s</div>
                            <div class="rep-kpi-sub" id="kpi-time-sub">Allocated: —</div>
                        </div>
                    </div>
                </div>

                <!-- Middle 2-Column Analytics -->
                <div class="rep-mid-grid">
                    <div class="rep-panel-card">
                        <h3 class="rep-panel-title">Performance by Subject &amp; Topic</h3>
                        <div id="rep-subject-topic-list"></div>
                    </div>

                    <div class="rep-panel-card">
                        <h3 class="rep-panel-title">Question Type Breakdown</h3>
                        <div id="rep-question-type-list"></div>
                    </div>
                </div>

                <!-- Bottom Question-by-Question Breakdown Table -->
                <div class="rep-table-card">
                    <div class="rep-table-headbar">
                        <h3 class="rep-panel-title mb-0" id="rep-table-heading">Question-by-Question Breakdown (0 Questions)</h3>
                        <div class="d-flex flex-wrap align-items-center rep-no-print" style="gap: 6px;" id="rep-row-filters">
                            <button type="button" class="rep-status-filter-btn is-active" data-status="all">All</button>
                            <button type="button" class="rep-status-filter-btn" data-status="correct">Correct</button>
                            <button type="button" class="rep-status-filter-btn" data-status="partial">Partial</button>
                            <button type="button" class="rep-status-filter-btn" data-status="incorrect">Incorrect</button>
                            <button type="button" class="rep-status-filter-btn" data-status="graded">Graded</button>
                            <button type="button" class="rep-status-filter-btn" data-status="pending">Pending</button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table rep-q-table">
                            <thead>
                                <tr>
                                    <th>Q#</th>
                                    <th style="min-width: 240px;">Question Title</th>
                                    <th>Type</th>
                                    <th>Difficulty</th>
                                    <th>Marks</th>
                                    <th style="min-width: 170px;">Student Answer</th>
                                    <th style="min-width: 150px;">Correct Answer</th>
                                    <th>Status</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="rep-questions-tbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            </div>
            <!-- ==================== END INDIVIDUAL REPORT VIEW ==================== -->

            <!-- ==================== GROUP REPORT VIEW ==================== -->
            <div id="rep-group-view" class="{{ ($initialMode ?? 'individual') === 'group' ? '' : 'd-none' }}">

                <!-- Group Report Header -->
                <div class="rep-header-bar">
                    <div>
                        <h2 class="rep-page-title">Group Report</h2>
                        <div class="rep-selector-row">
                            <select id="group-select-class" class="rep-select-pill rep-no-print" aria-label="Select Group or Class">
                                <!-- Hydrated by JS from group state -->
                            </select>
                            <span class="d-none d-print-inline font-weight-bold" id="print-group-class-label"></span>

                            <div class="rep-test-meta">
                                <span>Test:</span>
                                <select id="group-select-paper" class="rep-select-pill rep-no-print" aria-label="Select Assessment">
                                    <!-- Hydrated by JS from group state -->
                                </select>
                                <span class="d-none d-print-inline font-weight-bold" id="print-group-test-label"></span>
                            </div>
                        </div>
                        <p class="rep-timestamp-line" id="group-meta-line">
                            Loading group assessment analytics...
                        </p>
                    </div>

                    <div class="rep-action-buttons rep-no-print">
                        <button type="button" class="rep-action-btn" id="btn-group-export-pdf" disabled>
                            <i class="feather icon-file-text"></i>
                            <span>Export PDF</span>
                        </button>
                        <button type="button" class="rep-action-btn" id="btn-group-print-report" disabled>
                            <i class="feather icon-printer"></i>
                            <span>Print Report</span>
                        </button>
                        <button type="button" class="rep-action-btn" id="btn-group-export-csv" disabled>
                            <i class="feather icon-download"></i>
                            <span>Export CSV</span>
                        </button>
                        <button type="button" class="rep-action-btn" id="btn-group-email-summary" disabled>
                            <i class="feather icon-mail"></i>
                            <span>Email Summary</span>
                        </button>
                    </div>
                </div>

                <!-- Group Empty State -->
                <div class="rep-panel-card text-center py-5 d-none" id="group-empty-state">
                    <i class="feather icon-users font-large-2 text-primary d-block mb-1"></i>
                    <h4 class="font-weight-bold mb-50" id="group-empty-title">No Completed Assessment Data Available</h4>
                    <p class="text-muted mb-0" id="group-empty-desc">
                        Select a class and assessment with completed student attempts to view group performance analytics.
                    </p>
                </div>

                <!-- Live Group Report Body -->
                <div id="group-report-content" class="d-none">
                    <!-- 4 KPI Cards -->
                    <div class="rep-kpi-grid">
                        <!-- Class Average -->
                        <div class="rep-kpi-card">
                            <div class="rep-kpi-icon pink">
                                <i class="feather icon-trending-up" style="font-size: 20px;"></i>
                            </div>
                            <div class="rep-kpi-body">
                                <div class="rep-kpi-top">
                                    <span class="rep-kpi-label">Class Average</span>
                                    <div class="rep-delta-stack d-none" id="group-kpi-delta-wrap">
                                        <span class="rep-delta-pill is-up" id="group-kpi-delta-pill">+0%</span>
                                        <span class="rep-delta-sub" id="group-kpi-delta-label">vs Last Test</span>
                                    </div>
                                </div>
                                <div class="rep-kpi-value" id="group-kpi-avg-score">0 / 0</div>
                                <div class="rep-kpi-sub" id="group-kpi-avg-pct">0% Class Avg.</div>
                            </div>
                        </div>

                        <!-- Pass Rate -->
                        <div class="rep-kpi-card">
                            <div class="rep-kpi-icon cyan">
                                <i class="feather icon-crosshair" style="font-size: 20px;"></i>
                            </div>
                            <div class="rep-kpi-body">
                                <div class="rep-kpi-top">
                                    <span class="rep-kpi-label">Pass Rate</span>
                                </div>
                                <div class="rep-kpi-value" id="group-kpi-pass-rate">0%</div>
                                <div class="rep-kpi-sub" id="group-kpi-pass-sub">0 / 0 Passed</div>
                            </div>
                        </div>

                        <!-- Highest / Lowest -->
                        <div class="rep-kpi-card">
                            <div class="rep-kpi-icon amber">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M7 16V4M7 4L3 8M7 4L11 8M17 8V20M17 20L13 16M17 20L21 16"/>
                                </svg>
                            </div>
                            <div class="rep-kpi-body">
                                <div class="rep-kpi-top">
                                    <span class="rep-kpi-label">Highest / Lowest</span>
                                </div>
                                <div class="rep-kpi-value" id="group-kpi-high-low">0 / 0</div>
                                <div class="rep-kpi-sub" id="group-kpi-top-student">Top Score: —</div>
                            </div>
                        </div>

                        <!-- Avg. Time Taken -->
                        <div class="rep-kpi-card">
                            <div class="rep-kpi-icon green">
                                <i class="feather icon-clock" style="font-size: 20px;"></i>
                            </div>
                            <div class="rep-kpi-body">
                                <div class="rep-kpi-top">
                                    <span class="rep-kpi-label">Avg. Time Taken</span>
                                </div>
                                <div class="rep-kpi-value" id="group-kpi-avg-time">0m 00s</div>
                                <div class="rep-kpi-sub" id="group-kpi-allocated">Allocated: —</div>
                            </div>
                        </div>
                    </div>

                    <!-- Middle 2-Column Analytics -->
                    <div class="rep-mid-grid">
                        <div class="rep-panel-card">
                            <h3 class="rep-panel-title">Score Distribution</h3>
                            <div class="rep-dist-chart" id="group-score-distribution"></div>
                        </div>

                        <div class="rep-panel-card">
                            <h3 class="rep-panel-title">Subject Average Performance</h3>
                            <div id="group-subject-avg-list"></div>
                        </div>
                    </div>

                    <!-- Bottom Student Leaderboard & Breakdown Table -->
                    <div class="rep-table-card">
                        <div class="rep-table-headbar">
                            <h3 class="rep-panel-title mb-0" id="group-leaderboard-heading">Student Leaderboard &amp; Breakdown (0 Students)</h3>
                            <div class="d-flex flex-wrap align-items-center rep-no-print" style="gap: 6px;" id="group-row-filters">
                                <button type="button" class="rep-status-filter-btn is-active" data-status="all">All</button>
                                <button type="button" class="rep-status-filter-btn" data-status="passed">Passed</button>
                                <button type="button" class="rep-status-filter-btn" data-status="failed">Needs Review</button>
                                <button type="button" class="rep-status-filter-btn" data-status="pending">Not Completed</button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table rep-q-table">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th style="min-width: 180px;">Student Name</th>
                                        <th>Student ID</th>
                                        <th>Score</th>
                                        <th>Percentage</th>
                                        <th>Accuracy</th>
                                        <th>Time Taken</th>
                                        <th>Status</th>
                                        <th class="text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="group-leaderboard-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
            <!-- ==================== END GROUP REPORT VIEW ==================== -->

        </div>
    </div>
</div>

<!-- Email to Parents Modal -->
<div class="modal fade" id="emailParentsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px;">
            <div class="modal-header bg-primary text-white" style="border-top-left-radius: 14px; border-top-right-radius: 14px;">
                <h5 class="modal-title text-white font-weight-bold">
                    <i class="feather icon-mail mr-50"></i> Email Report to Parents
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="emailParentsForm">
                <div class="modal-body">
                    <div class="alert alert-light border mb-2 py-75 px-1" id="email-modal-summary"></div>
                    <div class="form-group">
                        <label class="font-weight-bold" for="parent-email-input">Parent / Guardian Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="parent-email-input" required placeholder="parent@example.com">
                        <small class="text-muted" id="parent-name-hint"></small>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold" for="parent-note-input">Instructor Note (Optional)</label>
                        <textarea class="form-control" id="parent-note-input" rows="3" placeholder="Add personalized feedback or encouragement to include in the email..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary font-weight-bold" id="btn-send-parent-email">
                        <i class="feather icon-send mr-25"></i> Send Report + PDF
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Question Detail, Feedback & Manual Grade Modal -->
<div class="modal fade" id="gradeQuestionModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: 14px;">
            <div class="modal-header bg-primary text-white" style="border-top-left-radius: 14px; border-top-right-radius: 14px;">
                <h5 class="modal-title text-white font-weight-bold" id="grade-modal-title">Question Response &amp; Grading</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="gradeQuestionForm">
                <div class="modal-body">
                    <input type="hidden" id="grade-question-id">

                    <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 8px;" id="grade-modal-badges"></div>

                    <div class="p-1 rounded bg-light border mb-2">
                        <div class="font-weight-bold text-dark mb-25" id="grade-q-title"></div>
                        <div class="small text-muted" id="grade-q-desc"></div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-6 mb-1 mb-md-0">
                            <div class="p-1 rounded border h-100">
                                <div class="font-small-2 font-weight-bold text-uppercase text-muted mb-25">Student Response</div>
                                <div id="grade-student-answer" style="white-space: pre-wrap; word-break: break-word;"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-1 rounded border h-100" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                                <div class="font-small-2 font-weight-bold text-uppercase text-success mb-25">Expected / Rubric Key</div>
                                <div id="grade-correct-answer" class="text-dark" style="white-space: pre-wrap; word-break: break-word;"></div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info py-75 px-1 mb-2 d-none" id="grade-explanation-box">
                        <strong class="d-block mb-25">Question Explanation:</strong>
                        <div id="grade-explanation-text" class="small"></div>
                    </div>

                    <hr>
                    <h6 class="font-weight-bold mb-1">Score &amp; Tutor Feedback</h6>
                    <div class="row align-items-center mb-1">
                        <div class="col-md-4 mb-50">
                            <label class="font-weight-bold font-small-3" for="grade-marks-input">Marks Obtained (Max: <span id="grade-max-marks">1</span>)</label>
                            <input type="number" step="any" min="0" class="form-control" id="grade-marks-input" required>
                        </div>
                        <div class="col-md-4 mb-50 pt-md-1">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="grade-is-correct-cb">
                                <label class="custom-control-label font-weight-bold" for="grade-is-correct-cb">Mark as Fully Correct</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold font-small-3" for="grade-feedback-input">Tutor Feedback (Visible in Report)</label>
                        <textarea class="form-control" id="grade-feedback-input" rows="3" placeholder="Enter constructive feedback for this response..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary font-weight-bold" id="btn-save-grade">
                        <i class="feather icon-save mr-25"></i> Save Grade &amp; Update Report
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Email Group Summary Modal -->
<div class="modal fade" id="emailGroupSummaryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px;">
            <div class="modal-header bg-primary text-white" style="border-top-left-radius: 14px; border-top-right-radius: 14px;">
                <h5 class="modal-title text-white font-weight-bold">
                    <i class="feather icon-mail mr-50"></i> Email Group Report Summary
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="emailGroupSummaryForm">
                <div class="modal-body">
                    <div class="alert alert-light border mb-2 py-75 px-1" id="group-email-modal-summary"></div>
                    <div class="form-group">
                        <label class="font-weight-bold" for="group-email-input">Recipient Email(s) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="group-email-input" required placeholder="coordinator@school.org, head@school.org">
                        <small class="text-muted">Enter one email or multiple comma-separated email addresses.</small>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold" for="group-email-note">Summary Note (Optional)</label>
                        <textarea class="form-control" id="group-email-note" rows="3" placeholder="Add remarks or follow-up actions for this cohort assessment..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary font-weight-bold" id="btn-send-group-email">
                        <i class="feather icon-send mr-25"></i> Send Summary + PDF
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    if (typeof axios !== 'undefined') {
        axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;
    }

    const ROUTES = {
        data: '{{ route("admin.reports.data") }}',
        regrade: '{{ route("admin.reports.regrade") }}',
        exportPdf: '{{ route("admin.reports.export-pdf") }}',
        emailParents: '{{ route("admin.reports.email-parents") }}',
        gradeBase: '{{ url("admin/reports/attempts") }}',
        groupData: '{{ route("admin.reports.group.data") }}',
        groupExportPdf: '{{ route("admin.reports.group.export-pdf") }}',
        groupExportCsv: '{{ route("admin.reports.group.export-csv") }}',
        groupEmailSummary: '{{ route("admin.reports.group.email-summary") }}',
    };

    const btnModeIndividual = document.getElementById('btn-mode-individual');
    const btnModeGroup = document.getElementById('btn-mode-group');
    const individualViewEl = document.getElementById('rep-individual-view');
    const groupViewEl = document.getElementById('rep-group-view');
    const breadcrumbModeEl = document.getElementById('rep-breadcrumb-mode');
    const pageSubtitleEl = document.getElementById('rep-page-subtitle');

    const selectStudent = document.getElementById('select-student');
    const selectAttempt = document.getElementById('select-attempt');

    const btnExportPdf = document.getElementById('btn-export-pdf');
    const btnPrintReport = document.getElementById('btn-print-report');
    const btnEmailParents = document.getElementById('btn-email-parents');
    const btnRegradeResponse = document.getElementById('btn-regrade-response');

    const emptyStateEl = document.getElementById('rep-empty-state');
    const emptyTitleEl = document.getElementById('rep-empty-title');
    const emptyDescEl = document.getElementById('rep-empty-desc');
    const reportContentEl = document.getElementById('rep-report-content');
    const timestampLine = document.getElementById('rep-timestamp-line');

    const printStudentLabel = document.getElementById('print-student-label');
    const printTestLabel = document.getElementById('print-test-label');

    const tbody = document.getElementById('rep-questions-tbody');

    let state = @json($initialState);
    let groupState = @json($initialGroupState);
    let currentMode = @json($initialMode ?? 'individual');
    let currentRowStatusFilter = 'all';
    let currentGroupStatusFilter = 'all';

    function renderSafeTextHtml(raw) {
        const str = String(raw || '').trim();
        if (!str) return '';
        if (!/<[a-z][\s\S]*>/i.test(str)) {
            return escapeHtml(str).replace(/\n/g, '<br>');
        }
        const doc = new DOMParser().parseFromString('<div>' + str + '</div>', 'text/html');
        const allowed = new Set(['P', 'BR', 'B', 'STRONG', 'I', 'EM', 'U', 'S', 'UL', 'OL', 'LI', 'CODE', 'PRE', 'SPAN', 'DIV', 'SUB', 'SUP']);
        (function clean(node) {
            Array.from(node.childNodes).forEach(child => {
                if (child.nodeType === Node.TEXT_NODE) return;
                if (child.nodeType !== Node.ELEMENT_NODE) { child.remove(); return; }
                const tag = child.tagName.toUpperCase();
                if (['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'SVG', 'MATH'].includes(tag)) {
                    child.remove(); return;
                }
                clean(child);
                if (!allowed.has(tag)) {
                    const frag = document.createDocumentFragment();
                    while (child.firstChild) frag.appendChild(child.firstChild);
                    child.replaceWith(frag);
                    return;
                }
                Array.from(child.attributes).forEach(a => child.removeAttribute(a.name));
            });
        })(doc.body.firstElementChild);
        return doc.body.firstElementChild?.innerHTML || '';
    }

    function renderAll() {
        renderSelectors();
        renderReport();
        if (currentMode === 'individual') {
            syncUrlParams();
        }
    }

    function renderSelectors() {
        const students = state.students || [];
        const selectedStudentId = state.filters?.student_id;
        selectStudent.innerHTML = '';

        if (students.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'No students found';
            selectStudent.appendChild(opt);
            selectStudent.disabled = true;
        } else {
            selectStudent.disabled = false;
            students.forEach(s => {
                const opt = document.createElement('option');
                opt.value = String(s.id);
                opt.textContent = s.display_label;
                if (String(s.id) === String(selectedStudentId)) {
                    opt.selected = true;
                }
                selectStudent.appendChild(opt);
            });
        }

        const attempts = state.attempts || [];
        const selectedAttemptId = state.filters?.attempt_id;
        selectAttempt.innerHTML = '';

        if (attempts.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'No test attempts found';
            selectAttempt.appendChild(opt);
            selectAttempt.disabled = true;
        } else {
            selectAttempt.disabled = false;
            attempts.forEach(a => {
                const opt = document.createElement('option');
                opt.value = String(a.id);
                opt.textContent = a.display_label;
                if (String(a.id) === String(selectedAttemptId)) {
                    opt.selected = true;
                }
                selectAttempt.appendChild(opt);
            });
        }

        if (printStudentLabel) {
            printStudentLabel.textContent = selectStudent.options[selectStudent.selectedIndex]?.textContent || '';
        }
        if (printTestLabel) {
            printTestLabel.textContent = selectAttempt.options[selectAttempt.selectedIndex]?.textContent || '';
        }
    }

    function renderReport() {
        const report = state.report;
        const hasReport = Boolean(report && report.attempt);

        btnExportPdf.disabled = !hasReport;
        btnPrintReport.disabled = !hasReport;
        btnEmailParents.disabled = !hasReport;
        btnRegradeResponse.disabled = !hasReport;

        if (!hasReport) {
            reportContentEl.classList.add('d-none');
            emptyStateEl.classList.remove('d-none');
            const selectedStu = (state.students || []).find(s => String(s.id) === String(state.filters?.student_id));
            emptyTitleEl.textContent = selectedStu
                ? `No Assessment Attempts Yet for ${selectedStu.name}`
                : 'No Assessment Attempts Found';
            emptyDescEl.textContent = 'Select another student with an active or completed assessment attempt to inspect their live report.';
            timestampLine.textContent = 'No assessment attempt selected.';
            return;
        }

        emptyStateEl.classList.add('d-none');
        reportContentEl.classList.remove('d-none');

        const { attempt, paper, kpis } = report;
        timestampLine.textContent = `${attempt.completed_label}: ${attempt.completed_at_fmt}  |  Time Taken: ${attempt.time_long}`;

        // 4 KPI Cards
        const passBadge = document.getElementById('kpi-pass-badge');
        passBadge.textContent = kpis.status_badge;
        passBadge.className = 'rep-pass-pill ' + (kpis.passed === null ? 'progress' : (kpis.passed ? 'passed' : 'failed'));

        document.getElementById('kpi-score-value').textContent = `${kpis.score_earned} / ${kpis.score_max} Marks`;
        document.getElementById('kpi-score-pct').textContent = `${kpis.score_percentage}%`;

        document.getElementById('kpi-accuracy-value').textContent = `${kpis.accuracy_percentage}%`;
        document.getElementById('kpi-accuracy-sub').textContent = kpis.accuracy_summary;

        document.getElementById('kpi-percentile-value').textContent = `${kpis.percentile_ordinal} Percentile`;
        document.getElementById('kpi-rank-sub').textContent = kpis.rank_subtext;

        document.getElementById('kpi-time-value').textContent = attempt.time_short;
        document.getElementById('kpi-time-sub').textContent = paper.allocated_label;

        // Subject & Topic Breakdown
        const stContainer = document.getElementById('rep-subject-topic-list');
        const stItems = report.subject_topic_breakdown || [];
        if (stItems.length === 0) {
            stContainer.innerHTML = '<div class="text-muted font-small-3">No subject/topic breakdown available for this assessment.</div>';
        } else {
            stContainer.innerHTML = stItems.map(item => `
                <div class="rep-st-row">
                    <span class="rep-st-label" title="${escapeHtml(item.label)}">${escapeHtml(item.label)}</span>
                    <div class="rep-progress-track">
                        <div class="rep-progress-fill rep-fill-${escapeHtml(item.color_tier)}" style="width: ${item.percentage}%;"></div>
                    </div>
                    <span class="rep-pct-text rep-text-${escapeHtml(item.color_tier)}">${item.percentage}%</span>
                </div>
            `).join('');
        }

        // Question Type Breakdown
        const qtContainer = document.getElementById('rep-question-type-list');
        const qtItems = report.question_type_breakdown || [];
        if (qtItems.length === 0) {
            qtContainer.innerHTML = '<div class="text-muted font-small-3">No question type breakdown available.</div>';
        } else {
            qtContainer.innerHTML = qtItems.map(item => `
                <div class="rep-qt-row">
                    <span class="font-weight-bold">${escapeHtml(item.label)}</span>
                    <span class="rep-qt-detail">${escapeHtml(item.detail)}</span>
                    <span class="rep-pct-text rep-text-${escapeHtml(item.color_tier)}">${item.percentage}%</span>
                </div>
            `).join('');
        }

        // Question-by-Question Table
        document.getElementById('rep-table-heading').textContent =
            `Question-by-Question Breakdown (${paper.total_questions} ${paper.total_questions === 1 ? 'Question' : 'Questions'})`;

        renderQuestionsTable();
    }

    function renderQuestionsTable() {
        const allRows = state.report?.questions || [];
        const rows = currentRowStatusFilter === 'all'
            ? allRows
            : allRows.filter(r => r.status_key === currentRowStatusFilter);

        if (rows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="9" class="text-center py-4 text-muted">No questions match the selected filter.</td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map(q => {
            const actionText = (q.feedback || q.is_manual_type) ? 'View feedback' : 'Grade / Details';
            return `
                <tr>
                    <td class="font-weight-bold">${escapeHtml(q.q_label)}</td>
                    <td style="max-width: 280px;">
                        <div class="font-weight-bold">${escapeHtml(q.title)}</div>
                        ${q.feedback ? `<small class="text-primary d-block text-truncate"><i class="feather icon-message-square mr-25"></i>${escapeHtml(q.feedback)}</small>` : ''}
                    </td>
                    <td>${escapeHtml(q.type_short)}</td>
                    <td>${escapeHtml(q.difficulty)}</td>
                    <td class="font-weight-bold">${escapeHtml(q.marks_display)}</td>
                    <td style="max-width: 210px;">${escapeHtml(q.student_answer)}</td>
                    <td style="max-width: 190px;">${escapeHtml(q.correct_answer)}</td>
                    <td><span class="rep-status-pill ${escapeHtml(q.status_key)}">${escapeHtml(q.status_label)}</span></td>
                    <td class="text-right">
                        <button type="button" class="rep-action-link rep-open-grade-modal" data-qid="${q.question_id}">
                            ${actionText}
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    async function fetchLiveReport(overrides = {}) {
        const params = {
            class_id: overrides.class_id !== undefined ? overrides.class_id : (state.filters?.class_id || ''),
            paper_id: overrides.paper_id !== undefined ? overrides.paper_id : (state.filters?.paper_id || ''),
            student_id: overrides.student_id !== undefined ? overrides.student_id : selectStudent.value,
            attempt_id: overrides.attempt_id !== undefined ? overrides.attempt_id : selectAttempt.value,
        };

        selectStudent.disabled = true;
        selectAttempt.disabled = true;

        try {
            const res = await axios.get(ROUTES.data, { params });
            if (res.data.success) {
                state = res.data;
                renderAll();
            } else {
                renderSelectors();
            }
        } catch (err) {
            renderSelectors();
            Swal.fire({
                icon: 'error',
                title: 'Failed to Load Report',
                text: err.response?.data?.message || 'Unable to fetch live student report data.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        }
    }

    function syncUrlParams() {
        if (!window.history || !window.history.replaceState) return;
        const url = new URL(window.location.href);
        if (currentMode === 'group') {
            url.searchParams.set('mode', 'group');
            const gf = groupState.filters || {};
            if (gf.class_id) {
                url.searchParams.set('class_id', gf.class_id);
            } else {
                url.searchParams.delete('class_id');
            }
            if (gf.paper_id) {
                url.searchParams.set('paper_id', gf.paper_id);
            } else {
                url.searchParams.delete('paper_id');
            }
            url.searchParams.delete('student_id');
            url.searchParams.delete('attempt_id');
        } else {
            url.searchParams.delete('mode');
            const f = state.filters || {};
            ['class_id', 'paper_id', 'student_id', 'attempt_id'].forEach(k => {
                if (f[k]) {
                    url.searchParams.set(k, f[k]);
                } else {
                    url.searchParams.delete(k);
                }
            });
        }
        window.history.replaceState({}, '', url.toString());
    }

    // Selector Event Listeners
    selectStudent.addEventListener('change', () => fetchLiveReport({ student_id: selectStudent.value, attempt_id: '' }));
    selectAttempt.addEventListener('change', () => fetchLiveReport({ student_id: selectStudent.value, attempt_id: selectAttempt.value }));

    // Table Row Status Filters
    document.getElementById('rep-row-filters').addEventListener('click', function (e) {
        const btn = e.target.closest('.rep-status-filter-btn');
        if (!btn) return;
        currentRowStatusFilter = btn.dataset.status || 'all';
        this.querySelectorAll('.rep-status-filter-btn').forEach(b => b.classList.toggle('is-active', b === btn));
        renderQuestionsTable();
    });

    // Export PDF
    btnExportPdf.addEventListener('click', function () {
        const attemptId = state.report?.attempt?.id;
        if (!attemptId) return;
        window.location.href = `${ROUTES.exportPdf}?attempt_id=${encodeURIComponent(attemptId)}`;
    });

    // Print Report
    btnPrintReport.addEventListener('click', function () {
        window.print();
    });

    // Regrade Response
    btnRegradeResponse.addEventListener('click', function () {
        const attemptId = state.report?.attempt?.id;
        if (!attemptId) return;

        Swal.fire({
            icon: 'question',
            title: 'Regrade Student Attempt?',
            text: 'This will re-evaluate all objective questions against the latest Question Bank answer keys while preserving manual essay grades.',
            showCancelButton: true,
            confirmButtonText: 'Yes, Regrade Now',
            cancelButtonText: 'Cancel',
            customClass: { confirmButton: 'btn btn-primary mr-1', cancelButton: 'btn btn-outline-secondary' },
            buttonsStyling: false,
        }).then(async result => {
            if (!result.isConfirmed) return;
            Swal.fire({ title: 'Regrading...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            try {
                const res = await axios.post(ROUTES.regrade, { attempt_id: attemptId });
                Swal.close();
                if (res.data.success && res.data.report) {
                    state.report = res.data.report;
                    renderAll();
                    Swal.fire({
                        icon: 'success',
                        title: 'Regrade Complete',
                        text: `Updated Score: ${res.data.report.kpis.score_earned} / ${res.data.report.kpis.score_max} Marks (${res.data.report.kpis.score_percentage}%)`,
                        confirmButtonClass: 'btn btn-primary',
                        buttonsStyling: false,
                    });
                }
            } catch (err) {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Regrade Failed',
                    text: err.response?.data?.message || 'Unable to regrade attempt.',
                    confirmButtonClass: 'btn btn-primary',
                    buttonsStyling: false,
                });
            }
        });
    });

    // Email to Parents Modal
    btnEmailParents.addEventListener('click', function () {
        if (!state.report) return;
        const { student, paper, kpis } = state.report;
        document.getElementById('email-modal-summary').innerHTML = `
            <div><strong>Student:</strong> ${escapeHtml(student.name)} (${escapeHtml(student.code)})</div>
            <div><strong>Assessment:</strong> ${escapeHtml(paper.title)}</div>
            <div><strong>Score:</strong> ${escapeHtml(kpis.score_earned)} / ${escapeHtml(kpis.score_max)} Marks (${escapeHtml(kpis.score_percentage)}%)</div>
        `;
        document.getElementById('parent-email-input').value = student.parent_email || '';
        document.getElementById('parent-name-hint').textContent = student.parent_name
            ? `Linked Parent: ${student.parent_name}`
            : 'No linked parent email found — enter a recipient email address manually.';
        document.getElementById('parent-note-input').value = '';
        $('#emailParentsModal').modal('show');
    });

    document.getElementById('emailParentsForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const attemptId = state.report?.attempt?.id;
        if (!attemptId) return;

        const btn = document.getElementById('btn-send-parent-email');
        btn.disabled = true;
        btn.innerHTML = '<i class="feather icon-loader mr-25"></i> Sending...';

        try {
            const res = await axios.post(ROUTES.emailParents, {
                attempt_id: attemptId,
                email: document.getElementById('parent-email-input').value.trim(),
                custom_note: document.getElementById('parent-note-input').value.trim(),
            });
            $('#emailParentsModal').modal('hide');
            Swal.fire({
                icon: 'success',
                title: 'Email Sent!',
                text: res.data.message || 'Report emailed successfully.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Email Failed',
                text: err.response?.data?.message || 'Unable to send email.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="feather icon-send mr-25"></i> Send Report + PDF';
        }
    });

    // View Feedback / Manual Grade Modal
    tbody.addEventListener('click', function (e) {
        const btn = e.target.closest('.rep-open-grade-modal');
        if (!btn) return;
        const qId = parseInt(btn.dataset.qid, 10);
        const q = (state.report?.questions || []).find(item => Number(item.question_id) === qId);
        if (!q) return;

        document.getElementById('grade-question-id').value = q.question_id;
        document.getElementById('grade-modal-title').textContent = `${q.q_label}: Response & Grading`;
        document.getElementById('grade-modal-badges').innerHTML = `
            <span class="badge badge-light-primary">${escapeHtml(q.type_full)}</span>
            <span class="badge badge-light-secondary">${escapeHtml(q.difficulty)}</span>
            <span class="rep-status-pill ${escapeHtml(q.status_key)}">${escapeHtml(q.status_label)}</span>
            ${q.time_spent_seconds > 0 ? `<span class="badge badge-light-info"><i class="feather icon-clock mr-25"></i>${q.time_spent_seconds}s</span>` : ''}
        `;
        document.getElementById('grade-q-title').textContent = q.title;
        document.getElementById('grade-q-desc').innerHTML = (q.description && q.description !== q.title) ? renderSafeTextHtml(q.description) : '';
        document.getElementById('grade-student-answer').textContent = q.student_answer_full || q.student_answer;
        document.getElementById('grade-correct-answer').textContent = q.correct_answer_full || q.correct_answer;

        const expBox = document.getElementById('grade-explanation-box');
        const expText = document.getElementById('grade-explanation-text');
        if (q.explanation && q.explanation.trim() !== '') {
            expText.innerHTML = renderSafeTextHtml(q.explanation);
            expBox.classList.remove('d-none');
        } else {
            expBox.classList.add('d-none');
        }

        document.getElementById('grade-max-marks').textContent = q.marks_max;
        const marksInput = document.getElementById('grade-marks-input');
        marksInput.max = q.marks_max;
        marksInput.value = q.marks_earned;
        document.getElementById('grade-is-correct-cb').checked = Boolean(q.is_correct || q.marks_earned >= q.marks_max);
        document.getElementById('grade-feedback-input').value = q.feedback || '';

        $('#gradeQuestionModal').modal('show');
    });

    document.getElementById('grade-marks-input').addEventListener('input', function () {
        const maxM = parseFloat(this.max || 1);
        const val = parseFloat(this.value || 0);
        document.getElementById('grade-is-correct-cb').checked = maxM > 0 && val >= maxM;
    });

    document.getElementById('gradeQuestionForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const attemptId = state.report?.attempt?.id;
        const questionId = document.getElementById('grade-question-id').value;
        if (!attemptId || !questionId) return;

        const btn = document.getElementById('btn-save-grade');
        btn.disabled = true;

        try {
            const res = await axios.post(`${ROUTES.gradeBase}/${attemptId}/grade-question`, {
                question_id: parseInt(questionId, 10),
                marks_obtained: parseFloat(document.getElementById('grade-marks-input').value || 0),
                is_correct: document.getElementById('grade-is-correct-cb').checked ? 1 : 0,
                feedback: document.getElementById('grade-feedback-input').value,
            });
            $('#gradeQuestionModal').modal('hide');
            if (res.data.success && res.data.report) {
                state.report = res.data.report;
                renderAll();
                Swal.fire({
                    icon: 'success',
                    title: 'Saved!',
                    text: 'Score and feedback updated in real time.',
                    timer: 1500,
                    showConfirmButton: false,
                });
            }
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Update Failed',
                text: err.response?.data?.message || 'Unable to save grade.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        } finally {
            btn.disabled = false;
        }
    });

    // ==================== GROUP REPORT LOGIC ====================
    const groupSelectClass = document.getElementById('group-select-class');
    const groupSelectPaper = document.getElementById('group-select-paper');
    const printGroupClassLabel = document.getElementById('print-group-class-label');
    const printGroupTestLabel = document.getElementById('print-group-test-label');
    const groupMetaLine = document.getElementById('group-meta-line');
    const groupEmptyStateEl = document.getElementById('group-empty-state');
    const groupEmptyTitleEl = document.getElementById('group-empty-title');
    const groupEmptyDescEl = document.getElementById('group-empty-desc');
    const groupReportContentEl = document.getElementById('group-report-content');
    const groupLeaderboardTbody = document.getElementById('group-leaderboard-tbody');

    const btnGroupExportPdf = document.getElementById('btn-group-export-pdf');
    const btnGroupPrint = document.getElementById('btn-group-print-report');
    const btnGroupExportCsv = document.getElementById('btn-group-export-csv');
    const btnGroupEmailSummary = document.getElementById('btn-group-email-summary');

    function setReportMode(mode, skipFetch = false) {
        currentMode = mode === 'group' ? 'group' : 'individual';
        const isGroup = currentMode === 'group';

        btnModeIndividual.classList.toggle('is-active', !isGroup);
        btnModeIndividual.setAttribute('aria-selected', isGroup ? 'false' : 'true');
        btnModeGroup.classList.toggle('is-active', isGroup);
        btnModeGroup.setAttribute('aria-selected', isGroup ? 'true' : 'false');

        individualViewEl.classList.toggle('d-none', isGroup);
        groupViewEl.classList.toggle('d-none', !isGroup);

        breadcrumbModeEl.textContent = isGroup ? 'Group Report' : 'Individual Report';
        pageSubtitleEl.textContent = isGroup
            ? 'Analyze cohort performance, score distribution, subject averages, and class rankings'
            : 'Generate, review, grade, print, and share individual student assessment reports';

        if (isGroup && !skipFetch) {
            renderGroupAll();
        } else {
            syncUrlParams();
        }
    }

    function renderGroupAll() {
        renderGroupSelectors();
        renderGroupReport();
        if (currentMode === 'group') {
            syncUrlParams();
        }
    }

    function renderGroupSelectors() {
        const groups = groupState.groups || [];
        const selectedClassId = String(groupState.filters?.class_id ?? '');
        groupSelectClass.innerHTML = '';

        if (groups.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'No groups found';
            groupSelectClass.appendChild(opt);
            groupSelectClass.disabled = true;
        } else {
            groupSelectClass.disabled = false;
            groups.forEach(g => {
                const opt = document.createElement('option');
                opt.value = String(g.id);
                opt.textContent = g.display_label;
                if (String(g.id) === selectedClassId) {
                    opt.selected = true;
                }
                groupSelectClass.appendChild(opt);
            });
        }

        const papers = groupState.papers || [];
        const selectedPaperId = String(groupState.filters?.paper_id ?? '');
        groupSelectPaper.innerHTML = '';

        if (papers.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'No assessments found';
            groupSelectPaper.appendChild(opt);
            groupSelectPaper.disabled = true;
        } else {
            groupSelectPaper.disabled = false;
            papers.forEach(p => {
                const opt = document.createElement('option');
                opt.value = String(p.id);
                opt.textContent = p.display_label;
                if (String(p.id) === selectedPaperId) {
                    opt.selected = true;
                }
                groupSelectPaper.appendChild(opt);
            });
        }

        if (printGroupClassLabel) {
            printGroupClassLabel.textContent = groupSelectClass.options[groupSelectClass.selectedIndex]?.textContent || '';
        }
        if (printGroupTestLabel) {
            printGroupTestLabel.textContent = groupSelectPaper.options[groupSelectPaper.selectedIndex]?.textContent || '';
        }
    }

    function renderGroupReport() {
        const report = groupState.report;
        const hasCompleted = Boolean(report && report.kpis && report.kpis.has_completed);

        btnGroupExportPdf.disabled = !hasCompleted;
        btnGroupPrint.disabled = !hasCompleted;
        btnGroupExportCsv.disabled = !hasCompleted;
        btnGroupEmailSummary.disabled = !hasCompleted;

        if (!report || !hasCompleted) {
            groupReportContentEl.classList.add('d-none');
            groupEmptyStateEl.classList.remove('d-none');
            const groupLabel = report?.group?.name || 'this group';
            const paperLabel = report?.paper?.title || 'the selected assessment';
            groupEmptyTitleEl.textContent = `No Completed Submissions Yet for ${groupLabel}`;
            groupEmptyDescEl.textContent = `Once students in ${groupLabel} complete "${paperLabel}", group KPIs, score distribution, and rankings will appear here.`;
            groupMetaLine.textContent = report?.paper
                ? `Completed: ${report.paper.completed_at_fmt}  |  Total Marks: ${report.paper.total_marks}`
                : 'No assessment selected.';
            return;
        }

        groupEmptyStateEl.classList.add('d-none');
        groupReportContentEl.classList.remove('d-none');

        const { group, paper, kpis } = report;
        groupMetaLine.textContent = `Completed: ${paper.completed_at_fmt}  |  Total Marks: ${paper.total_marks}`;

        // KPI Cards
        document.getElementById('group-kpi-avg-score').textContent = `${kpis.avg_score} / ${kpis.max_score}`;
        document.getElementById('group-kpi-avg-pct').textContent = `${kpis.avg_percentage}% Class Avg.`;

        const deltaWrap = document.getElementById('group-kpi-delta-wrap');
        const deltaPill = document.getElementById('group-kpi-delta-pill');
        const deltaLabel = document.getElementById('group-kpi-delta-label');
        if (kpis.delta_text) {
            deltaWrap.classList.remove('d-none');
            deltaPill.textContent = kpis.delta_text;
            deltaPill.className = 'rep-delta-pill ' + (kpis.delta_positive === true ? 'is-up' : (kpis.delta_positive === false ? 'is-down' : 'is-flat'));
            deltaLabel.textContent = kpis.delta_label || 'vs Last Test';
        } else {
            deltaWrap.classList.add('d-none');
        }

        document.getElementById('group-kpi-pass-rate').textContent = `${kpis.pass_rate}%`;
        document.getElementById('group-kpi-pass-sub').textContent = kpis.pass_subtext;

        document.getElementById('group-kpi-high-low').textContent = `${kpis.highest_score} / ${kpis.lowest_score}`;
        document.getElementById('group-kpi-top-student').textContent = kpis.top_student_subtext;

        document.getElementById('group-kpi-avg-time').textContent = kpis.avg_time_short;
        document.getElementById('group-kpi-allocated').textContent = paper.allocated_label;

        // Score Distribution Column Chart
        const distContainer = document.getElementById('group-score-distribution');
        const buckets = report.score_distribution || [];
        if (buckets.length === 0) {
            distContainer.innerHTML = '<div class="text-muted font-small-3">No distribution data available.</div>';
        } else {
            distContainer.innerHTML = `
                <div class="rep-dist-grid">
                    <div class="rep-dist-gridline"></div>
                    <div class="rep-dist-gridline"></div>
                    <div class="rep-dist-gridline"></div>
                    <div class="rep-dist-gridline"></div>
                    <div class="rep-dist-gridline"></div>
                </div>
                <div class="rep-dist-bars">
                    ${buckets.map(b => `
                        <div class="rep-dist-col">
                            <span class="rep-dist-count">${b.count}</span>
                            <div class="rep-dist-bar ${b.count === 0 ? 'is-empty' : ''}" style="height: ${b.count > 0 ? Math.max(8, b.height_pct) : 3}%;" title="${escapeHtml(b.label)}: ${b.count} students"></div>
                        </div>
                    `).join('')}
                </div>
                <div class="rep-dist-labels">
                    ${buckets.map(b => `<span class="rep-dist-label">${escapeHtml(b.label)}</span>`).join('')}
                </div>
            `;
        }

        // Subject Average Performance
        const subAvgContainer = document.getElementById('group-subject-avg-list');
        const subAvgs = report.subject_average_performance || [];
        if (subAvgs.length === 0) {
            subAvgContainer.innerHTML = '<div class="text-muted font-small-3">No subject average data available for this assessment.</div>';
        } else {
            subAvgContainer.innerHTML = subAvgs.map(item => `
                <div class="rep-subavg-row">
                    <div class="rep-subavg-head">
                        <span class="rep-subavg-label" title="${escapeHtml(item.label)}">${escapeHtml(item.label)}</span>
                        <span class="rep-pct-text rep-text-${escapeHtml(item.color_tier)}">${item.percentage}%</span>
                    </div>
                    <div class="rep-progress-track">
                        <div class="rep-progress-fill rep-fill-${escapeHtml(item.color_tier)}" style="width: ${item.percentage}%;"></div>
                    </div>
                </div>
            `).join('');
        }

        // Leaderboard Heading & Table
        document.getElementById('group-leaderboard-heading').textContent =
            `Student Leaderboard & Breakdown (${group.student_count} ${group.student_count === 1 ? 'Student' : 'Students'})`;

        renderGroupLeaderboard();
    }

    function renderGroupLeaderboard() {
        const allRows = groupState.report?.leaderboard || [];
        const rows = allRows.filter(r => {
            if (currentGroupStatusFilter === 'all') return true;
            if (currentGroupStatusFilter === 'pending') {
                return r.status_key === 'in_progress' || r.status_key === 'not_started';
            }
            return r.status_key === currentGroupStatusFilter;
        });

        if (rows.length === 0) {
            groupLeaderboardTbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No students match the selected filter.</td></tr>';
            return;
        }

        groupLeaderboardTbody.innerHTML = rows.map(r => `
            <tr>
                <td class="font-weight-bold">${escapeHtml(r.rank_display)}</td>
                <td class="font-weight-bold">${escapeHtml(r.student_name)}</td>
                <td>${escapeHtml(r.student_code)}</td>
                <td class="font-weight-bold">${escapeHtml(r.score_display)}</td>
                <td>${escapeHtml(r.percentage_text)}</td>
                <td>${escapeHtml(r.accuracy_text)}</td>
                <td>${escapeHtml(r.time_short)}</td>
                <td><span class="rep-status-pill ${escapeHtml(r.status_key)}">${escapeHtml(r.status_label)}</span></td>
                <td class="text-right">
                    ${r.attempt_id
                        ? `<button type="button" class="rep-action-link group-view-student-report" data-student-id="${r.student_id}" data-attempt-id="${r.attempt_id}">View Report</button>`
                        : '<span class="text-muted font-small-2">—</span>'}
                </td>
            </tr>
        `).join('');
    }

    async function fetchGroupReport(overrides = {}) {
        const params = {
            class_id: overrides.class_id !== undefined ? overrides.class_id : groupSelectClass.value,
            paper_id: overrides.paper_id !== undefined ? overrides.paper_id : groupSelectPaper.value,
        };

        groupSelectClass.disabled = true;
        groupSelectPaper.disabled = true;

        try {
            const res = await axios.get(ROUTES.groupData, { params });
            if (res.data.success) {
                groupState = res.data;
                renderGroupAll();
            } else {
                renderGroupSelectors();
            }
        } catch (err) {
            renderGroupSelectors();
            Swal.fire({
                icon: 'error',
                title: 'Failed to Load Group Report',
                text: err.response?.data?.message || 'Unable to fetch live group report data.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        }
    }

    // Mode Switcher Listeners
    btnModeIndividual.addEventListener('click', () => {
        if (currentMode !== 'individual') {
            setReportMode('individual');
            renderAll();
        }
    });

    btnModeGroup.addEventListener('click', () => {
        if (currentMode !== 'group') {
            setReportMode('group');
            if (groupSelectPaper.value) {
                fetchGroupReport();
            }
        }
    });

    // Group Selector & Filter Listeners
    groupSelectClass.addEventListener('change', () => fetchGroupReport({ class_id: groupSelectClass.value, paper_id: '' }));
    groupSelectPaper.addEventListener('change', () => fetchGroupReport({ class_id: groupSelectClass.value, paper_id: groupSelectPaper.value }));

    document.getElementById('group-row-filters').addEventListener('click', function (e) {
        const btn = e.target.closest('.rep-status-filter-btn');
        if (!btn) return;
        currentGroupStatusFilter = btn.dataset.status || 'all';
        this.querySelectorAll('.rep-status-filter-btn').forEach(b => b.classList.toggle('is-active', b === btn));
        renderGroupLeaderboard();
    });

    // Group Leaderboard -> View Individual Student Report
    groupLeaderboardTbody.addEventListener('click', function (e) {
        const btn = e.target.closest('.group-view-student-report');
        if (!btn) return;
        const studentId = btn.dataset.studentId;
        const attemptId = btn.dataset.attemptId;
        if (!studentId || !attemptId) return;

        setReportMode('individual', true);
        fetchLiveReport({ class_id: '', paper_id: '', student_id: studentId, attempt_id: attemptId });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // Group Action Buttons
    btnGroupExportPdf.addEventListener('click', function () {
        const paperId = groupState.report?.paper?.id;
        const classId = groupState.filters?.class_id || 'all';
        if (!paperId) return;
        window.location.href = `${ROUTES.groupExportPdf}?class_id=${encodeURIComponent(classId)}&paper_id=${encodeURIComponent(paperId)}`;
    });

    btnGroupExportCsv.addEventListener('click', function () {
        const paperId = groupState.report?.paper?.id;
        const classId = groupState.filters?.class_id || 'all';
        if (!paperId) return;
        window.location.href = `${ROUTES.groupExportCsv}?class_id=${encodeURIComponent(classId)}&paper_id=${encodeURIComponent(paperId)}`;
    });

    btnGroupPrint.addEventListener('click', function () {
        window.print();
    });

    btnGroupEmailSummary.addEventListener('click', function () {
        if (!groupState.report) return;
        const { group, paper, kpis } = groupState.report;
        document.getElementById('group-email-modal-summary').innerHTML = `
            <div><strong>Group:</strong> ${escapeHtml(group.display_label)}</div>
            <div><strong>Assessment:</strong> ${escapeHtml(paper.title)}</div>
            <div><strong>Class Average:</strong> ${escapeHtml(kpis.avg_score)} / ${escapeHtml(kpis.max_score)} (${escapeHtml(kpis.avg_percentage)}%)</div>
            <div><strong>Pass Rate:</strong> ${escapeHtml(kpis.pass_rate)}% (${escapeHtml(kpis.pass_subtext)})</div>
        `;
        document.getElementById('group-email-input').value = '';
        document.getElementById('group-email-note').value = '';
        $('#emailGroupSummaryModal').modal('show');
    });

    document.getElementById('emailGroupSummaryForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const paperId = groupState.report?.paper?.id;
        const classId = groupState.filters?.class_id || 'all';
        if (!paperId) return;

        const btn = document.getElementById('btn-send-group-email');
        btn.disabled = true;
        btn.innerHTML = '<i class="feather icon-loader mr-25"></i> Sending...';

        try {
            const res = await axios.post(ROUTES.groupEmailSummary, {
                class_id: classId,
                paper_id: paperId,
                email: document.getElementById('group-email-input').value.trim(),
                custom_note: document.getElementById('group-email-note').value.trim(),
            });
            $('#emailGroupSummaryModal').modal('hide');
            Swal.fire({
                icon: 'success',
                title: 'Summary Sent!',
                text: res.data.message || 'Group report summary emailed successfully.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Email Failed',
                text: err.response?.data?.message || 'Unable to send group summary email.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="feather icon-send mr-25"></i> Send Summary + PDF';
        }
    });

    renderAll();
    renderGroupAll();
    setReportMode(currentMode, true);
});
</script>
@endpush

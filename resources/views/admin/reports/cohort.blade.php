@extends('layouts.app')

@section('title', 'Cohort Performance Report')

@push('styles')
<style>
    /* ==========================================================================
       COHORT PERFORMANCE REPORT - MATCHING REFERENCE LAYOUT
       ========================================================================== */
    .coh-shell {
        max-width: 1460px;
        margin: 0 auto;
    }

    /* Header Bar */
    .coh-header-card {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 18px;
    }

    .coh-title-wrap {
        flex: 1;
        min-width: 280px;
    }

    .coh-main-title {
        font-size: 1.55rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0 0 12px;
        line-height: 1.2;
    }

    .dark-layout .coh-main-title {
        color: #f8fafc;
    }

    .coh-filters-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .coh-filter-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffffff;
        border: 1px solid #dce4ef;
        border-radius: 10px;
        padding: 5px 11px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        max-width: 100%;
    }

    .dark-layout .coh-filter-pill {
        background: #1e293b;
        border-color: #334155;
    }

    .coh-filter-prefix {
        font-size: 0.81rem;
        font-weight: 500;
        color: #64748b;
        white-space: nowrap;
    }

    .dark-layout .coh-filter-prefix {
        color: #94a3b8;
    }

    .coh-filter-select {
        border: none;
        background: transparent;
        font-size: 0.83rem;
        font-weight: 700;
        color: #0f172a;
        padding: 2px 4px 2px 0;
        cursor: pointer;
        outline: none;
        max-width: 280px;
    }

    .dark-layout .coh-filter-select {
        color: #f1f5f9;
        background: #1e293b;
    }

    .coh-completed-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffffff;
        border: 1px solid #dce4ef;
        border-radius: 10px;
        padding: 7px 12px;
        font-size: 0.82rem;
        color: #64748b;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        white-space: nowrap;
    }

    .coh-completed-pill strong {
        color: #0f172a;
        font-weight: 700;
    }

    .dark-layout .coh-completed-pill {
        background: #1e293b;
        border-color: #334155;
        color: #94a3b8;
    }

    .dark-layout .coh-completed-pill strong {
        color: #f1f5f9;
    }

    /* Action Buttons 2x2 Stack */
    .coh-actions-grid {
        display: grid;
        grid-template-columns: repeat(2, auto);
        gap: 8px;
        align-items: center;
        justify-content: flex-end;
    }

    @media (max-width: 575px) {
        .coh-actions-grid {
            grid-template-columns: 1fr 1fr;
            width: 100%;
        }
    }

    .coh-action-btn {
        background: #ffffff;
        border: 1px solid #dce4ef;
        color: #1e293b !important;
        border-radius: 9px;
        padding: 7px 13px;
        font-size: 0.81rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.16s ease;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        white-space: nowrap;
        text-decoration: none !important;
    }

    .coh-action-btn:hover:not(:disabled) {
        border-color: #2477F9;
        color: #2477F9 !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(36, 119, 249, 0.12);
    }

    .coh-action-btn:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    .dark-layout .coh-action-btn {
        background: #1e293b;
        border-color: #334155;
        color: #f1f5f9 !important;
    }

    /* 4 Top KPI Cards (Reference Wave Cards) */
    .coh-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }

    @media (max-width: 1199px) {
        .coh-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575px) {
        .coh-kpi-grid {
            grid-template-columns: 1fr;
        }
    }

    .coh-kpi-card {
        background: #ffffff;
        border: 1px solid #e5eaf2;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        display: flex;
        align-items: center;
        gap: 14px;
        position: relative;
        overflow: hidden;
    }

    .dark-layout .coh-kpi-card {
        background: #1e293b;
        border-color: #334155;
    }

    .coh-kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        position: relative;
        z-index: 2;
    }

    .coh-kpi-icon.pink  { background: #fee2e2; color: #ef4444; }
    .coh-kpi-icon.blue  { background: #e0f2fe; color: #0284c7; }
    .coh-kpi-icon.amber { background: #fef3c7; color: #d97706; }
    .coh-kpi-icon.green { background: #dcfce7; color: #10b981; }

    .dark-layout .coh-kpi-icon.pink  { background: rgba(239, 68, 68, 0.18); color: #fca5a5; }
    .dark-layout .coh-kpi-icon.blue  { background: rgba(2, 132, 199, 0.18); color: #7dd3fc; }
    .dark-layout .coh-kpi-icon.amber { background: rgba(217, 119, 6, 0.18); color: #fcd34d; }
    .dark-layout .coh-kpi-icon.green { background: rgba(16, 185, 129, 0.18); color: #6ee7b7; }

    .coh-kpi-body {
        min-width: 0;
        flex: 1;
        position: relative;
        z-index: 2;
    }

    .coh-kpi-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 2px;
    }

    .dark-layout .coh-kpi-label {
        color: #94a3b8;
    }

    .coh-kpi-value {
        font-size: 1.42rem;
        font-weight: 800;
        line-height: 1.15;
        margin-bottom: 4px;
        letter-spacing: -0.02em;
        font-variant-numeric: tabular-nums;
    }

    .coh-kpi-value.pink  { color: #ef4444; }
    .coh-kpi-value.blue  { color: #0284c7; }
    .coh-kpi-value.amber { color: #d97706; }
    .coh-kpi-value.green { color: #10b981; }

    .coh-kpi-inline-pct {
        font-size: 0.85rem;
        font-weight: 600;
        color: #64748b;
        margin-left: 4px;
    }

    .dark-layout .coh-kpi-inline-pct {
        color: #94a3b8;
    }

    .coh-kpi-sub {
        font-size: 0.75rem;
        color: #64748b;
        font-weight: 500;
        line-height: 1.35;
    }

    .dark-layout .coh-kpi-sub {
        color: #94a3b8;
    }

    .coh-kpi-trend-up {
        color: #16a34a;
        font-weight: 700;
    }

    .coh-kpi-trend-down {
        color: #ef4444;
        font-weight: 700;
    }

    .coh-kpi-wave {
        position: absolute;
        right: 0;
        bottom: 0;
        width: 140px;
        height: 68px;
        pointer-events: none;
        z-index: 1;
    }

    .coh-kpi-card.pink .coh-kpi-wave path  { fill: #ef4444; opacity: 0.08; }
    .coh-kpi-card.blue .coh-kpi-wave path  { fill: #0284c7; opacity: 0.08; }
    .coh-kpi-card.amber .coh-kpi-wave path { fill: #f59e0b; opacity: 0.09; }
    .coh-kpi-card.green .coh-kpi-wave path { fill: #10b981; opacity: 0.08; }

    /* Section Headings */
    .coh-section-heading {
        font-size: 1.02rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 12px;
        letter-spacing: -0.01em;
    }

    .dark-layout .coh-section-heading {
        color: #f8fafc;
    }

    /* 4 Pie Charts Grid */
    .coh-pies-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 22px;
    }

    @media (max-width: 1360px) {
        .coh-pies-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767px) {
        .coh-pies-grid {
            grid-template-columns: 1fr;
        }
    }

    .coh-pie-card {
        background: #ffffff;
        border: 1px solid #e5eaf2;
        border-radius: 14px;
        padding: 16px 16px 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        display: flex;
        flex-direction: column;
    }

    .dark-layout .coh-pie-card {
        background: #1e293b;
        border-color: #334155;
    }

    .coh-pie-title {
        font-size: 0.92rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 10px;
    }

    .dark-layout .coh-pie-title {
        color: #f8fafc;
    }

    .coh-pie-body {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex: 1;
        min-height: 175px;
    }

    .coh-pie-chart-wrap {
        width: 145px;
        min-width: 145px;
        height: 165px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    @media (max-width: 420px) {
        .coh-pie-body {
            flex-direction: column;
        }
    }

    .coh-pie-legend {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .coh-legend-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        font-size: 0.77rem;
        line-height: 1.25;
    }

    .coh-legend-left {
        display: flex;
        align-items: center;
        gap: 6px;
        min-width: 0;
        flex: 1;
    }

    .coh-legend-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .coh-legend-label {
        color: #334155;
        font-weight: 500;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dark-layout .coh-legend-label {
        color: #cbd5e1;
    }

    .coh-legend-pct {
        color: #0f172a;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        flex-shrink: 0;
    }

    .dark-layout .coh-legend-pct {
        color: #f8fafc;
    }

    .coh-legend-footer {
        margin-top: 6px;
        padding-top: 6px;
        border-top: 1px solid #edf2f7;
        font-size: 0.77rem;
        font-weight: 700;
        color: #0f172a;
    }

    .dark-layout .coh-legend-footer {
        border-top-color: #334155;
        color: #f1f5f9;
    }

    /* Question Difficulty & Cohort Success Rate Grid */
    .coh-panel-card {
        background: #ffffff;
        border: 1px solid #e5eaf2;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        margin-bottom: 22px;
    }

    .dark-layout .coh-panel-card {
        background: #1e293b;
        border-color: #334155;
    }

    .coh-qgrid-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 12px;
    }

    .coh-qgrid-title {
        font-size: 0.9rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }

    .dark-layout .coh-qgrid-title {
        color: #f8fafc;
    }

    .coh-qgrid-legend {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        font-size: 0.75rem;
        color: #64748b;
    }

    .dark-layout .coh-qgrid-legend {
        color: #94a3b8;
    }

    .coh-qgrid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(112px, 1fr));
        gap: 10px;
    }

    .coh-q-tile {
        border-radius: 10px;
        padding: 10px 8px;
        text-align: center;
        cursor: pointer;
        border: 1px solid transparent;
        transition: transform 0.14s ease, box-shadow 0.14s ease;
        user-select: none;
    }

    .coh-q-tile:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
    }

    .coh-q-tile.good {
        background: #e6f7ee;
        border-color: #c6ebd7;
        color: #15803d;
    }

    .coh-q-tile.review {
        background: #fef5d4;
        border-color: #fde68a;
        color: #b45309;
    }

    .coh-q-tile.critical {
        background: #fee7e7;
        border-color: #fecaca;
        color: #b91c1c;
    }

    .coh-q-tile.neutral {
        background: #f1f5f9;
        border-color: #e2e8f0;
        color: #475569;
    }

    .dark-layout .coh-q-tile.good {
        background: rgba(16, 185, 129, 0.16);
        border-color: rgba(16, 185, 129, 0.35);
        color: #6ee7b7;
    }

    .dark-layout .coh-q-tile.review {
        background: rgba(245, 158, 11, 0.16);
        border-color: rgba(245, 158, 11, 0.35);
        color: #fcd34d;
    }

    .dark-layout .coh-q-tile.critical {
        background: rgba(239, 68, 68, 0.16);
        border-color: rgba(239, 68, 68, 0.35);
        color: #fca5a5;
    }

    .dark-layout .coh-q-tile.neutral {
        background: rgba(148, 163, 184, 0.14);
        border-color: rgba(148, 163, 184, 0.25);
        color: #cbd5e1;
    }

    .coh-q-num {
        font-size: 0.74rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 2px;
    }

    .dark-layout .coh-q-num {
        color: #e2e8f0;
    }

    .coh-q-rate {
        font-size: 1.05rem;
        font-weight: 800;
        line-height: 1.2;
        margin-bottom: 2px;
        font-variant-numeric: tabular-nums;
    }

    .coh-q-sub {
        font-size: 0.67rem;
        font-weight: 600;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Student Performance Directory Table */
    .coh-table-card {
        background: #ffffff;
        border: 1px solid #e5eaf2;
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        overflow: hidden;
    }

    .dark-layout .coh-table-card {
        background: #1e293b;
        border-color: #334155;
    }

    .coh-table-headbar {
        padding: 15px 18px;
        border-bottom: 1px solid #edf2f7;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .dark-layout .coh-table-headbar {
        border-bottom-color: #334155;
    }

    .coh-table-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .coh-search-input {
        border: 1px solid #dce4ef;
        background: #f8fafc;
        color: #1e293b;
        border-radius: 8px;
        padding: 5px 10px;
        font-size: 0.8rem;
        min-width: 190px;
        outline: none;
    }

    .coh-search-input:focus {
        border-color: #2477F9;
        background: #ffffff;
    }

    .dark-layout .coh-search-input {
        background: #0f172a;
        border-color: #334155;
        color: #f1f5f9;
    }

    .coh-status-filter-btn {
        border: 1px solid #dce4ef;
        background: #f8fafc;
        color: #475569;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
        cursor: pointer;
    }

    .coh-status-filter-btn.is-active {
        background: #063080;
        border-color: #063080;
        color: #ffffff;
    }

    .dark-layout .coh-status-filter-btn {
        background: #0f172a;
        border-color: #334155;
        color: #cbd5e1;
    }

    .dark-layout .coh-status-filter-btn.is-active {
        background: #2477F9;
        border-color: #2477F9;
        color: #ffffff;
    }

    .coh-table {
        width: 100%;
        margin-bottom: 0;
        font-size: 0.84rem;
    }

    .coh-table thead th {
        background: #f8fafc;
        color: #475569;
        font-weight: 700;
        font-size: 0.77rem;
        border-top: none;
        border-bottom: 1px solid #e5eaf2;
        padding: 11px 14px;
        white-space: nowrap;
    }

    .dark-layout .coh-table thead th {
        background: #162033;
        color: #94a3b8;
        border-bottom-color: #334155;
    }

    .coh-table tbody td {
        padding: 11px 14px;
        vertical-align: middle;
        border-top: 1px solid #f1f5f9;
        color: #1e293b;
    }

    .dark-layout .coh-table tbody td {
        border-top-color: #293548;
        color: #e2e8f0;
    }

    .coh-table tbody tr:hover {
        background: #fafcff;
    }

    .dark-layout .coh-table tbody tr:hover {
        background: #243044;
    }

    .coh-status-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 3px 10px;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .coh-status-pill.passed      { background: #dcfce7; color: #15803d; }
    .coh-status-pill.failed      { background: #fee2e2; color: #b91c1c; }
    .coh-status-pill.in_progress { background: #fef3c7; color: #b45309; }
    .coh-status-pill.not_started { background: #f1f5f9; color: #475569; }

    .dark-layout .coh-status-pill.passed      { background: rgba(16, 185, 129, 0.2); color: #6ee7b7; }
    .dark-layout .coh-status-pill.failed      { background: rgba(239, 68, 68, 0.2); color: #fca5a5; }
    .dark-layout .coh-status-pill.in_progress { background: rgba(245, 158, 11, 0.2); color: #fcd34d; }
    .dark-layout .coh-status-pill.not_started { background: rgba(148, 163, 184, 0.18); color: #cbd5e1; }

    .coh-view-link {
        color: #2563eb !important;
        font-weight: 600;
        font-size: 0.81rem;
        text-decoration: none !important;
        white-space: nowrap;
    }

    .coh-view-link:hover {
        text-decoration: underline !important;
    }

    .dark-layout .coh-view-link {
        color: #60a5fa !important;
    }

    /* ==========================================================================
       ENTERPRISE MODALS (COMPARE COHORTS, SHARE WITH TEACHERS, QUESTION DETAIL)
       ========================================================================== */
    @media (min-width: 576px) {
        #compareCohortsModal .modal-dialog.modal-xl {
            width: calc(100% - 24px);
            max-width: 1140px;
            margin: 1.75rem auto;
        }

        #shareTeachersModal .modal-dialog.modal-lg {
            width: calc(100% - 24px);
            max-width: 800px;
            margin: 1.75rem auto;
        }
    }

    #compareCohortsModal .modal-content,
    #shareTeachersModal .modal-content,
    #questionDetailModal .modal-content {
        border: 1px solid #dbe3ef;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 28px 65px -15px rgba(2, 6, 23, 0.35), 0 0 0 1px rgba(15, 23, 42, 0.04);
        background: #ffffff;
    }

    body.dark-layout #compareCohortsModal .modal-content,
    body.dark-layout #shareTeachersModal .modal-content,
    body.dark-layout #questionDetailModal .modal-content {
        background: #0f172a !important;
        border: 1px solid #26334d !important;
        box-shadow: 0 28px 65px -15px rgba(0, 0, 0, 0.7) !important;
    }

    .ent-modal-header {
        background: linear-gradient(135deg, #07193f 0%, #0d2b6b 58%, #1545a8 100%);
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        padding: 16px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
    }

    .ent-modal-header-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .ent-modal-icon-badge {
        width: 40px;
        height: 40px;
        border-radius: 11px;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.22);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.2);
    }

    .ent-modal-title {
        color: #ffffff;
        font-size: 1.05rem;
        font-weight: 800;
        margin: 0;
        line-height: 1.25;
        letter-spacing: -0.01em;
    }

    .ent-modal-subtitle {
        color: rgba(219, 234, 254, 0.86);
        font-size: 0.77rem;
        font-weight: 500;
        margin: 2px 0 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ent-modal-close {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        border: 1px solid rgba(255, 255, 255, 0.18);
        background: rgba(255, 255, 255, 0.08);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.15s ease;
        flex-shrink: 0;
        font-size: 1.15rem;
        line-height: 1;
    }

    .ent-modal-close:hover {
        background: rgba(255, 255, 255, 0.2);
        transform: scale(1.04);
    }

    .ent-modal-body {
        padding: 20px 22px;
        background: #f8fafc;
        max-height: calc(100vh - 205px);
        overflow-y: auto;
    }

    .dark-layout .ent-modal-body {
        background: #0b1220;
    }

    .ent-modal-footer {
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
        padding: 13px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .dark-layout .ent-modal-footer {
        background: #111827;
        border-top-color: #1e293b;
    }

    .ent-footer-meta {
        font-size: 0.77rem;
        color: #64748b;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .dark-layout .ent-footer-meta {
        color: #94a3b8;
    }

    .ent-btn-secondary {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #334155 !important;
        border-radius: 9px;
        padding: 8px 16px;
        font-size: 0.83rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .ent-btn-secondary:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    .dark-layout .ent-btn-secondary {
        background: #1e293b;
        border-color: #334155;
        color: #e2e8f0 !important;
    }

    .ent-btn-primary {
        background: linear-gradient(135deg, #1757c1 0%, #2477f9 100%);
        border: none;
        color: #ffffff !important;
        border-radius: 9px;
        padding: 8px 18px;
        font-size: 0.83rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(36, 119, 249, 0.25);
        transition: all 0.15s ease;
    }

    .ent-btn-primary:hover:not(:disabled) {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(36, 119, 249, 0.35);
    }

    .ent-btn-primary:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    /* Compare Cohorts Workbench */
    .ent-compare-toolbar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 13px;
        padding: 14px;
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr) auto;
        align-items: end;
        gap: 12px;
        margin-bottom: 16px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }

    .dark-layout .ent-compare-toolbar {
        background: #162033;
        border-color: #293548;
    }

    @media (max-width: 767px) {
        .ent-compare-toolbar {
            grid-template-columns: 1fr;
        }
    }

    .ent-cohort-picker-label {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-bottom: 5px;
    }

    .dark-layout .ent-cohort-picker-label {
        color: #94a3b8;
    }

    .ent-cohort-tag {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
    }

    .ent-cohort-tag.a { background: #2563eb; }
    .ent-cohort-tag.b { background: #8b5cf6; }

    .ent-select-control {
        width: 100%;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #0f172a;
        border-radius: 9px;
        padding: 8px 11px;
        font-size: 0.84rem;
        font-weight: 600;
        outline: none;
        transition: border-color 0.15s ease;
    }

    .ent-select-control:focus {
        border-color: #2477f9;
        background: #ffffff;
    }

    .dark-layout .ent-select-control {
        background: #0f172a;
        border-color: #334155;
        color: #f1f5f9;
    }

    .ent-swap-btn {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .ent-swap-btn:hover {
        border-color: #2477f9;
        color: #2477f9;
        background: #eff6ff;
    }

    .dark-layout .ent-swap-btn {
        background: #0f172a;
        border-color: #334155;
        color: #cbd5e1;
    }

    .ent-insight-banner {
        border-radius: 12px;
        padding: 11px 14px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        font-size: 0.83rem;
        border: 1px solid #bfdbfe;
        background: linear-gradient(90deg, #eff6ff 0%, #f5f3ff 100%);
        color: #1e3a8a;
    }

    .dark-layout .ent-insight-banner {
        background: linear-gradient(90deg, rgba(37, 99, 235, 0.16) 0%, rgba(139, 92, 246, 0.16) 100%);
        border-color: rgba(96, 165, 250, 0.3);
        color: #dbeafe;
    }

    .ent-compare-snapshots {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 16px;
    }

    @media (max-width: 767px) {
        .ent-compare-snapshots {
            grid-template-columns: 1fr;
        }
    }

    .ent-snap-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 13px;
        padding: 14px 16px;
        position: relative;
        overflow: hidden;
    }

    .ent-snap-card.cohort-a { border-top: 3px solid #2563eb; }
    .ent-snap-card.cohort-b { border-top: 3px solid #8b5cf6; }

    .dark-layout .ent-snap-card {
        background: #162033;
        border-color: #293548;
    }

    .ent-snap-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 8px;
    }

    .ent-snap-badge {
        font-size: 0.68rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 2px 8px;
        border-radius: 999px;
    }

    .ent-snap-badge.a { background: #dbeafe; color: #1d4ed8; }
    .ent-snap-badge.b { background: #ede9fe; color: #6d28d9; }

    .dark-layout .ent-snap-badge.a { background: rgba(37, 99, 235, 0.25); color: #93c5fd; }
    .dark-layout .ent-snap-badge.b { background: rgba(139, 92, 246, 0.25); color: #c4b5fd; }

    .ent-snap-name {
        font-size: 0.96rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 8px;
    }

    .dark-layout .ent-snap-name {
        color: #f8fafc;
    }

    .ent-snap-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 10px;
    }

    .ent-snap-stat-val {
        font-size: 1.08rem;
        font-weight: 800;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }

    .dark-layout .ent-snap-stat-val {
        color: #f8fafc;
    }

    .ent-snap-stat-lbl {
        font-size: 0.7rem;
        color: #64748b;
        font-weight: 600;
    }

    .dark-layout .ent-snap-stat-lbl {
        color: #94a3b8;
    }

    .ent-tier-bar {
        height: 8px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
        display: flex;
    }

    .dark-layout .ent-tier-bar {
        background: #0f172a;
    }

    .ent-compare-viz-grid {
        display: grid;
        grid-template-columns: 1.05fr 0.95fr;
        gap: 14px;
        margin-bottom: 16px;
    }

    @media (max-width: 991px) {
        .ent-compare-viz-grid {
            grid-template-columns: 1fr;
        }
    }

    .ent-subpanel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 13px;
        padding: 14px 16px;
    }

    .dark-layout .ent-subpanel {
        background: #162033;
        border-color: #293548;
    }

    .ent-subpanel-title {
        font-size: 0.84rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 10px;
    }

    .dark-layout .ent-subpanel-title {
        color: #f8fafc;
    }

    .ent-topic-cmp-row {
        margin-bottom: 10px;
    }

    .ent-topic-cmp-row:last-child {
        margin-bottom: 0;
    }

    .ent-topic-cmp-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.77rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 4px;
    }

    .dark-layout .ent-topic-cmp-head {
        color: #cbd5e1;
    }

    .ent-topic-bars {
        display: flex;
        flex-direction: column;
        gap: 3px;
    }

    .ent-topic-track {
        height: 6px;
        border-radius: 999px;
        background: #edf2f7;
        overflow: hidden;
    }

    .dark-layout .ent-topic-track {
        background: #0f172a;
    }

    .ent-delta-pill {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 0.74rem;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        font-variant-numeric: tabular-nums;
    }

    .ent-delta-pill.up   { background: #dcfce7; color: #15803d; }
    .ent-delta-pill.down { background: #fee2e2; color: #b91c1c; }
    .ent-delta-pill.flat { background: #f1f5f9; color: #475569; }

    .dark-layout .ent-delta-pill.up   { background: rgba(16, 185, 129, 0.2); color: #6ee7b7; }
    .dark-layout .ent-delta-pill.down { background: rgba(239, 68, 68, 0.2); color: #fca5a5; }
    .dark-layout .ent-delta-pill.flat { background: rgba(148, 163, 184, 0.2); color: #cbd5e1; }

    .ent-cmp-table {
        width: 100%;
        margin: 0;
        font-size: 0.82rem;
    }

    .ent-cmp-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        border-bottom: 1px solid #e2e8f0;
        padding: 10px 12px;
    }

    .dark-layout .ent-cmp-table thead th {
        background: #0f172a;
        color: #94a3b8;
        border-bottom-color: #293548;
    }

    .ent-cmp-table tbody td {
        padding: 10px 12px;
        border-top: 1px solid #f1f5f9;
        color: #1e293b;
        vertical-align: middle;
    }

    .dark-layout .ent-cmp-table tbody td {
        border-top-color: #243044;
        color: #e2e8f0;
    }

    /* Share with Teachers Enterprise Composer */
    .ent-share-context-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 14px;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .dark-layout .ent-share-context-card {
        background: #162033;
        border-color: #293548;
    }

    .ent-attach-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
        border-radius: 8px;
        padding: 5px 10px;
        font-size: 0.74rem;
        font-weight: 700;
    }

    .dark-layout .ent-attach-chip {
        background: rgba(239, 68, 68, 0.16);
        border-color: rgba(239, 68, 68, 0.35);
        color: #fca5a5;
    }

    .ent-section-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 13px 14px;
        margin-bottom: 14px;
    }

    .dark-layout .ent-section-card {
        background: #162033;
        border-color: #293548;
    }

    .ent-recipients-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        min-height: 28px;
        align-items: center;
    }

    .ent-recipient-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e40af;
        border-radius: 999px;
        padding: 3px 9px 3px 4px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .dark-layout .ent-recipient-pill {
        background: rgba(37, 99, 235, 0.22);
        border-color: rgba(96, 165, 250, 0.35);
        color: #bfdbfe;
    }

    .ent-pill-avatar {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: #2563eb;
        color: #ffffff;
        font-size: 0.63rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .ent-pill-remove {
        border: none;
        background: transparent;
        color: inherit;
        font-size: 0.9rem;
        line-height: 1;
        padding: 0 2px;
        cursor: pointer;
        opacity: 0.7;
    }

    .ent-pill-remove:hover {
        opacity: 1;
    }

    .ent-staff-directory {
        max-height: 185px;
        overflow-y: auto;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 7px;
        margin-top: 9px;
    }

    @media (max-width: 575px) {
        .ent-staff-directory {
            grid-template-columns: 1fr;
        }
    }

    .ent-staff-card {
        display: flex;
        align-items: center;
        gap: 9px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 7px 10px;
        background: #f8fafc;
        cursor: pointer;
        transition: all 0.14s ease;
        margin: 0;
        user-select: none;
    }

    .ent-staff-card:hover {
        border-color: #93c5fd;
        background: #ffffff;
    }

    .ent-staff-card.is-selected {
        border-color: #2563eb;
        background: #eff6ff;
        box-shadow: 0 0 0 1px rgba(37, 99, 235, 0.15);
    }

    .dark-layout .ent-staff-card {
        background: #0f172a;
        border-color: #293548;
    }

    .dark-layout .ent-staff-card.is-selected {
        border-color: #3b82f6;
        background: rgba(37, 99, 235, 0.18);
    }

    .ent-staff-avatar {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%);
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .ent-staff-meta {
        min-width: 0;
        flex: 1;
    }

    .ent-staff-name {
        font-size: 0.79rem;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dark-layout .ent-staff-name {
        color: #f1f5f9;
    }

    .ent-staff-sub {
        font-size: 0.7rem;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dark-layout .ent-staff-sub {
        color: #94a3b8;
    }

    .ent-template-chip {
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 0.72rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.14s ease;
    }

    .ent-template-chip:hover {
        border-color: #2477f9;
        color: #2477f9;
        background: #eff6ff;
    }

    .dark-layout .ent-template-chip {
        background: #0f172a;
        border-color: #334155;
        color: #cbd5e1;
    }

    /* Print Stylesheet */
    @media print {
        .main-menu,
        .header-navbar,
        .footer,
        .coh-no-print,
        .coh-actions-grid {
            display: none !important;
        }
        .app-content {
            margin-left: 0 !important;
            padding-top: 0 !important;
            background: #ffffff !important;
        }
        .coh-kpi-card,
        .coh-pie-card,
        .coh-panel-card,
        .coh-table-card {
            box-shadow: none !important;
            break-inside: avoid;
        }
        .coh-kpi-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        }
        .coh-pies-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
        .coh-q-tile,
        .coh-status-pill,
        .coh-legend-dot {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .coh-table th:last-child,
        .coh-table td:last-child {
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
        <div class="content-body coh-shell">

            <!-- Top Header Bar & Filter Controls -->
            <div class="coh-header-card">
                <div class="coh-title-wrap">
                    <h1 class="coh-main-title">Cohort Performance Report</h1>
                    <div class="coh-filters-row">
                        <div class="coh-filter-pill">
                            <span class="coh-filter-prefix">Cohort:</span>
                            <select id="cohort-select-cohort" class="coh-filter-select coh-no-print" aria-label="Select Cohort"></select>
                            <span class="d-none d-print-inline font-weight-bold" id="print-cohort-label"></span>
                        </div>

                        <div class="coh-filter-pill">
                            <span class="coh-filter-prefix">Assessment:</span>
                            <select id="cohort-select-paper" class="coh-filter-select coh-no-print" aria-label="Select Assessment"></select>
                            <span class="d-none d-print-inline font-weight-bold" id="print-paper-label"></span>
                        </div>

                        <div class="coh-filter-pill">
                            <span class="coh-filter-prefix">Subject:</span>
                            <select id="cohort-select-subject" class="coh-filter-select coh-no-print" aria-label="Filter by Subject"></select>
                            <span class="d-none d-print-inline font-weight-bold" id="print-subject-label"></span>
                        </div>

                        <div class="coh-completed-pill" id="cohort-completed-pill">
                            <span>Completed:</span>
                            <strong id="cohort-completed-date">—</strong>
                        </div>
                    </div>
                </div>

                <!-- 2x2 Action Buttons matching Reference Layout -->
                <div class="coh-actions-grid coh-no-print">
                    <div class="dropdown">
                        <button type="button"
                                class="coh-action-btn dropdown-toggle"
                                id="btn-export-dropdown"
                                data-toggle="dropdown"
                                aria-haspopup="true"
                                aria-expanded="false"
                                disabled>
                            <i data-lucide="file-spreadsheet" style="width: 15px; height: 15px;"></i>
                            <span>Export Report (PDF / CSV)</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="btn-export-dropdown">
                            <button type="button" class="dropdown-item" id="btn-cohort-export-pdf">
                                <i class="feather icon-file-text mr-50"></i> Export PDF Report
                            </button>
                            <button type="button" class="dropdown-item" id="btn-cohort-export-csv">
                                <i class="feather icon-download mr-50"></i> Export CSV Directory
                            </button>
                        </div>
                    </div>

                    <button type="button" class="coh-action-btn" id="btn-compare-cohorts" disabled>
                        <i data-lucide="arrow-left-right" style="width: 15px; height: 15px;"></i>
                        <span>Compare Cohorts</span>
                    </button>

                    <button type="button" class="coh-action-btn" id="btn-print-summary" disabled>
                        <i data-lucide="printer" style="width: 15px; height: 15px;"></i>
                        <span>Print Summary</span>
                    </button>

                    <button type="button" class="coh-action-btn" id="btn-share-teachers" disabled>
                        <i data-lucide="share-2" style="width: 15px; height: 15px;"></i>
                        <span>Share with Teachers</span>
                    </button>
                </div>
            </div>

            <!-- Empty State when no completed attempts exist -->
            <div class="coh-panel-card text-center py-5 d-none" id="cohort-empty-state">
                <i data-lucide="pie-chart" style="width: 44px; height: 44px;" class="text-primary d-inline-block mb-1"></i>
                <h4 class="font-weight-bold mb-50" id="cohort-empty-title">No Completed Assessment Data Available</h4>
                <p class="text-muted mb-0" id="cohort-empty-desc">
                    Select a cohort and assessment with completed student attempts to generate live cohort analytics.
                </p>
            </div>

            <!-- Main Cohort Report Body -->
            <div id="cohort-report-content" class="d-none">

                <!-- 1. 4 Top KPI Summary Cards -->
                <div class="coh-kpi-grid">
                    <!-- Cohort Average Score -->
                    <div class="coh-kpi-card pink">
                        <div class="coh-kpi-icon pink">
                            <i data-lucide="users" style="width: 22px; height: 22px;"></i>
                        </div>
                        <div class="coh-kpi-body">
                            <div class="coh-kpi-label">Cohort Average Score</div>
                            <div class="coh-kpi-value pink">
                                <span id="kpi-avg-score">0 / 0</span>
                                <span class="coh-kpi-inline-pct" id="kpi-avg-pct">(0.0%)</span>
                            </div>
                            <div class="coh-kpi-sub" id="kpi-delta-line">—</div>
                        </div>
                        <svg class="coh-kpi-wave" viewBox="0 0 140 70" preserveAspectRatio="none">
                            <path d="M0,70 C40,35 85,65 140,15 L140,70 Z"></path>
                        </svg>
                    </div>

                    <!-- Pass Rate -->
                    <div class="coh-kpi-card blue">
                        <div class="coh-kpi-icon blue">
                            <i data-lucide="graduation-cap" style="width: 22px; height: 22px;"></i>
                        </div>
                        <div class="coh-kpi-body">
                            <div class="coh-kpi-label">Pass Rate</div>
                            <div class="coh-kpi-value blue" id="kpi-pass-rate">0%</div>
                            <div class="coh-kpi-sub">
                                <div id="kpi-pass-sub">0 of 0 Students Passed</div>
                                <div id="kpi-pass-mark">Pass mark: 0</div>
                            </div>
                        </div>
                        <svg class="coh-kpi-wave" viewBox="0 0 140 70" preserveAspectRatio="none">
                            <path d="M0,70 C40,35 85,65 140,15 L140,70 Z"></path>
                        </svg>
                    </div>

                    <!-- Highest / Lowest Score -->
                    <div class="coh-kpi-card amber">
                        <div class="coh-kpi-icon amber">
                            <i data-lucide="help-circle" style="width: 22px; height: 22px;"></i>
                        </div>
                        <div class="coh-kpi-body">
                            <div class="coh-kpi-label">Highest / Lowest Score</div>
                            <div class="coh-kpi-value amber" id="kpi-high-low">0 / 0 Marks</div>
                            <div class="coh-kpi-sub">
                                <div id="kpi-top-student">Top: —</div>
                                <div id="kpi-low-student">Lowest: —</div>
                            </div>
                        </div>
                        <svg class="coh-kpi-wave" viewBox="0 0 140 70" preserveAspectRatio="none">
                            <path d="M0,70 C40,35 85,65 140,15 L140,70 Z"></path>
                        </svg>
                    </div>

                    <!-- Completion Rate -->
                    <div class="coh-kpi-card green">
                        <div class="coh-kpi-icon green">
                            <i data-lucide="file-check" style="width: 22px; height: 22px;"></i>
                        </div>
                        <div class="coh-kpi-body">
                            <div class="coh-kpi-label">Completion Rate</div>
                            <div class="coh-kpi-value green" id="kpi-completion-rate">0%</div>
                            <div class="coh-kpi-sub" id="kpi-completion-sub">0/0 submissions · Avg. Time: 0m 00s</div>
                        </div>
                        <svg class="coh-kpi-wave" viewBox="0 0 140 70" preserveAspectRatio="none">
                            <path d="M0,70 C40,35 85,65 140,15 L140,70 Z"></path>
                        </svg>
                    </div>
                </div>

                <!-- 2. Detailed Cohort Performance (Pie Charts) -->
                <h2 class="coh-section-heading">Detailed Cohort Performance (Pie Charts)</h2>
                <div class="coh-pies-grid">
                    <!-- Score Range Distribution -->
                    <div class="coh-pie-card">
                        <h3 class="coh-pie-title">Score Range Distribution</h3>
                        <div class="coh-pie-body">
                            <div class="coh-pie-chart-wrap" id="chart-score-range"></div>
                            <div class="coh-pie-legend" id="legend-score-range"></div>
                        </div>
                    </div>

                    <!-- Pass vs. Fail Breakdown -->
                    <div class="coh-pie-card">
                        <h3 class="coh-pie-title">Pass vs. Fail Breakdown</h3>
                        <div class="coh-pie-body">
                            <div class="coh-pie-chart-wrap" id="chart-pass-fail"></div>
                            <div class="coh-pie-legend" id="legend-pass-fail"></div>
                        </div>
                    </div>

                    <!-- Topic Mastery Distribution -->
                    <div class="coh-pie-card">
                        <h3 class="coh-pie-title">Topic Mastery Distribution</h3>
                        <div class="coh-pie-body">
                            <div class="coh-pie-chart-wrap" id="chart-topic-mastery"></div>
                            <div class="coh-pie-legend" id="legend-topic-mastery"></div>
                        </div>
                    </div>

                    <!-- Performance Tier Breakdown -->
                    <div class="coh-pie-card">
                        <h3 class="coh-pie-title">Performance Tier Breakdown</h3>
                        <div class="coh-pie-body">
                            <div class="coh-pie-chart-wrap" id="chart-performance-tier"></div>
                            <div class="coh-pie-legend" id="legend-performance-tier"></div>
                        </div>
                    </div>
                </div>

                <!-- 3. Question Difficulty & Cohort Success Rate -->
                <h2 class="coh-section-heading">Question Difficulty &amp; Cohort Success Rate</h2>
                <div class="coh-panel-card">
                    <div class="coh-qgrid-head">
                        <h3 class="coh-qgrid-title">Question-by-Question Cohort Success Rate (% Correct)</h3>
                        <div class="coh-qgrid-legend coh-no-print">
                            <span><span class="coh-legend-dot d-inline-block mr-25" style="background:#10b981;"></span>&ge;70% Strong</span>
                            <span><span class="coh-legend-dot d-inline-block mr-25" style="background:#f59e0b;"></span>50-69% Needs Review</span>
                            <span><span class="coh-legend-dot d-inline-block mr-25" style="background:#ef4444;"></span>&lt;50% Review Needed</span>
                        </div>
                    </div>
                    <div class="coh-qgrid" id="cohort-question-grid"></div>
                </div>

                <!-- 4. Cohort Student Leaderboard & Performance Table -->
                <h2 class="coh-section-heading">Cohort Student Leaderboard &amp; Performance Table</h2>
                <div class="coh-table-card">
                    <div class="coh-table-headbar">
                        <h3 class="coh-qgrid-title mb-0" id="cohort-directory-heading">Student Performance Directory (0 Students Total)</h3>
                        <div class="coh-table-controls coh-no-print">
                            <input type="search"
                                   id="cohort-directory-search"
                                   class="coh-search-input"
                                   placeholder="Search student or ID..."
                                   aria-label="Search students">
                            <div class="d-flex flex-wrap align-items-center" style="gap: 5px;" id="cohort-status-filters">
                                <button type="button" class="coh-status-filter-btn is-active" data-status="all">All</button>
                                <button type="button" class="coh-status-filter-btn" data-status="passed">Passed</button>
                                <button type="button" class="coh-status-filter-btn" data-status="failed">Failed / Retake</button>
                                <button type="button" class="coh-status-filter-btn" data-status="pending">Not Completed</button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table coh-table">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th style="min-width: 170px;">Student Name</th>
                                    <th>ID</th>
                                    <th>Score</th>
                                    <th>Percentage</th>
                                    <th style="min-width: 150px;">Subject Strengths</th>
                                    <th>Time Taken</th>
                                    <th>Status</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="cohort-directory-tbody"></tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Enterprise Compare Cohorts Modal -->
<div class="modal fade" id="compareCohortsModal" tabindex="-1" role="dialog" aria-labelledby="compareModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
        <div class="modal-content ent-modal-content">
            <div class="ent-modal-header">
                <div class="ent-modal-header-left">
                    <div class="ent-modal-icon-badge">
                        <i data-lucide="arrow-left-right" style="width: 19px; height: 19px;"></i>
                    </div>
                    <div style="min-width: 0;">
                        <h5 class="ent-modal-title" id="compareModalTitle">Cohort Benchmark &amp; Comparison</h5>
                        <p class="ent-modal-subtitle" id="compare-modal-subtitle">Side-by-side performance analysis on the selected assessment</p>
                    </div>
                </div>
                <button type="button" class="ent-modal-close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="ent-modal-body">
                <div class="ent-compare-toolbar">
                    <div>
                        <label class="ent-cohort-picker-label" for="compare-cohort-a">
                            <span class="ent-cohort-tag a"></span> Cohort A (Baseline)
                        </label>
                        <select id="compare-cohort-a" class="ent-select-control"></select>
                    </div>

                    <button type="button" class="ent-swap-btn" id="btn-swap-cohorts" title="Swap Cohorts A &amp; B" aria-label="Swap Cohorts">
                        <i data-lucide="repeat" style="width: 16px; height: 16px;"></i>
                    </button>

                    <div>
                        <label class="ent-cohort-picker-label" for="compare-cohort-b">
                            <span class="ent-cohort-tag b"></span> Cohort B (Benchmark)
                        </label>
                        <select id="compare-cohort-b" class="ent-select-control"></select>
                    </div>

                    <button type="button" class="ent-btn-primary" id="btn-run-compare">
                        <i data-lucide="bar-chart-3" style="width: 15px; height: 15px;"></i>
                        <span>Compare</span>
                    </button>
                </div>

                <div id="compare-results-area">
                    <div class="text-center text-muted py-4">Select two cohorts to analyze side-by-side performance metrics.</div>
                </div>
            </div>

            <div class="ent-modal-footer">
                <div class="ent-footer-meta" id="compare-footer-meta">
                    <i data-lucide="layers" style="width: 14px; height: 14px;"></i>
                    <span>Real-time cohort comparison</span>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <button type="button" class="ent-btn-secondary d-none" id="btn-switch-to-cohort-b">
                        View Cohort B Report
                    </button>
                    <button type="button" class="ent-btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enterprise Share with Teachers Modal -->
<div class="modal fade" id="shareTeachersModal" tabindex="-1" role="dialog" aria-labelledby="shareModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content ent-modal-content">
            <div class="ent-modal-header">
                <div class="ent-modal-header-left">
                    <div class="ent-modal-icon-badge">
                        <i data-lucide="send" style="width: 18px; height: 18px;"></i>
                    </div>
                    <div style="min-width: 0;">
                        <h5 class="ent-modal-title" id="shareModalTitle">Share Cohort Report with Teachers</h5>
                        <p class="ent-modal-subtitle">Distribute executive summary &amp; full PDF report directly to faculty</p>
                    </div>
                </div>
                <button type="button" class="ent-modal-close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="shareTeachersForm">
                <div class="ent-modal-body">
                    <!-- Report & Attachment Context Card -->
                    <div class="ent-share-context-card" id="share-modal-summary"></div>

                    <!-- Recipients Composer -->
                    <div class="ent-section-card">
                        <div class="d-flex align-items-center justify-content-between flex-wrap mb-75" style="gap: 8px;">
                            <span class="font-weight-bold font-small-3">Recipients <span class="badge badge-light-primary ml-25" id="share-recipient-count-badge">0 selected</span></span>
                            @if($teachers->isNotEmpty())
                                <div class="d-flex align-items-center" style="gap: 10px;">
                                    <button type="button" class="btn btn-link btn-sm p-0 font-weight-bold" id="btn-select-all-teachers">Select All Staff</button>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-muted" id="btn-clear-teachers">Clear</button>
                                </div>
                            @endif
                        </div>

                        <div class="ent-recipients-pills mb-1" id="share-recipients-pills">
                            <span class="text-muted font-small-2">No recipients selected yet — choose staff below or add external emails.</span>
                        </div>

                        @if($teachers->isNotEmpty())
                            <input type="search"
                                   id="share-teacher-search"
                                   class="form-control form-control-sm"
                                   placeholder="Filter staff by name, role, or email..."
                                   aria-label="Filter staff">

                            <div class="ent-staff-directory" id="share-staff-directory">
                                @foreach($teachers as $teacher)
                                    @php
                                        $initials = collect(explode(' ', trim($teacher->name)))
                                            ->filter()
                                            ->map(fn ($p) => mb_substr($p, 0, 1))
                                            ->take(2)
                                            ->implode('');
                                        $initials = $initials !== '' ? mb_strtoupper($initials) : 'TR';
                                    @endphp
                                    <label class="ent-staff-card"
                                           for="teacher-cb-{{ $teacher->id }}"
                                           data-search="{{ strtolower($teacher->name . ' ' . $teacher->role . ' ' . $teacher->email) }}">
                                        <input type="checkbox"
                                               class="share-teacher-cb"
                                               id="teacher-cb-{{ $teacher->id }}"
                                               value="{{ $teacher->email }}"
                                               data-name="{{ $teacher->name }}"
                                               data-initials="{{ $initials }}"
                                               style="accent-color: #2563eb; width: 15px; height: 15px; flex-shrink: 0;">
                                        <span class="ent-staff-avatar">{{ $initials }}</span>
                                        <div class="ent-staff-meta">
                                            <div class="ent-staff-name">{{ $teacher->name }}</div>
                                            <div class="ent-staff-sub">{{ ucfirst($teacher->role) }} &bull; {{ $teacher->email }}</div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-1 pt-75 border-top">
                            <label class="font-weight-bold font-small-2 mb-25 d-block" for="share-extra-emails">Additional Email(s)</label>
                            <div class="input-group input-group-sm">
                                <input type="text"
                                       class="form-control"
                                       id="share-extra-emails"
                                       placeholder="Type email(s) e.g. head@school.org and press Enter or comma...">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-primary font-weight-bold" id="btn-add-extra-email">+ Add</button>
                                </div>
                            </div>
                            <small class="text-danger d-none mt-25" id="share-email-error"></small>
                        </div>
                    </div>

                    <!-- Note & Quick Templates -->
                    <div class="ent-section-card mb-0">
                        <div class="d-flex align-items-center justify-content-between flex-wrap mb-75" style="gap: 6px;">
                            <label class="font-weight-bold font-small-3 mb-0" for="share-custom-note">Note for Teachers <span class="text-muted font-weight-normal">(Optional)</span></label>
                            <div class="d-flex flex-wrap align-items-center" style="gap: 5px;">
                                <button type="button" class="ent-template-chip" data-template="weak">Review Weak Questions</button>
                                <button type="button" class="ent-template-chip" data-template="highlights">Cohort Highlights</button>
                                <button type="button" class="ent-template-chip" data-template="intervention">Intervention Plan</button>
                            </div>
                        </div>
                        <textarea class="form-control"
                                  id="share-custom-note"
                                  rows="3"
                                  maxlength="2000"
                                  placeholder="Add context, review priorities, or follow-up actions for this cohort..."></textarea>
                        <div class="d-flex justify-content-between align-items-center mt-25">
                            <small class="text-muted">Included directly in the email body above the KPI summary.</small>
                            <small class="text-muted" id="share-note-counter">0 / 2000</small>
                        </div>
                    </div>
                </div>

                <div class="ent-modal-footer">
                    <div class="ent-footer-meta" id="share-footer-status">
                        <i data-lucide="paperclip" style="width: 14px; height: 14px;"></i>
                        <span>PDF report will be attached automatically</span>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <button type="button" class="ent-btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="ent-btn-primary" id="btn-send-teacher-share">
                            <i class="feather icon-send"></i>
                            <span>Send Report + PDF</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Question Cohort Breakdown Modal -->
<div class="modal fade" id="questionDetailModal" tabindex="-1" role="dialog" aria-labelledby="qdetail-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content ent-modal-content">
            <div class="ent-modal-header">
                <div class="ent-modal-header-left">
                    <div class="ent-modal-icon-badge">
                        <i data-lucide="help-circle" style="width: 18px; height: 18px;"></i>
                    </div>
                    <div style="min-width: 0;">
                        <h5 class="ent-modal-title" id="qdetail-modal-title">Question Analytics</h5>
                        <p class="ent-modal-subtitle">Item-level cohort performance &amp; response distribution</p>
                    </div>
                </div>
                <button type="button" class="ent-modal-close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="ent-modal-body" id="qdetail-modal-body"></div>
            <div class="ent-modal-footer">
                <div class="ent-footer-meta">Cohort item breakdown</div>
                <button type="button" class="ent-btn-secondary" data-dismiss="modal">Close</button>
            </div>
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
        data: '{{ route("admin.cohort-report.data") }}',
        compare: '{{ route("admin.cohort-report.compare") }}',
        exportPdf: '{{ route("admin.cohort-report.export-pdf") }}',
        exportCsv: '{{ route("admin.cohort-report.export-csv") }}',
        shareTeachers: '{{ route("admin.cohort-report.share-teachers") }}',
    };

    const selectCohort = document.getElementById('cohort-select-cohort');
    const selectPaper = document.getElementById('cohort-select-paper');
    const selectSubject = document.getElementById('cohort-select-subject');
    const completedDateEl = document.getElementById('cohort-completed-date');

    const printCohortLabel = document.getElementById('print-cohort-label');
    const printPaperLabel = document.getElementById('print-paper-label');
    const printSubjectLabel = document.getElementById('print-subject-label');

    const btnExportDropdown = document.getElementById('btn-export-dropdown');
    const btnExportPdf = document.getElementById('btn-cohort-export-pdf');
    const btnExportCsv = document.getElementById('btn-cohort-export-csv');
    const btnCompareCohorts = document.getElementById('btn-compare-cohorts');
    const btnPrintSummary = document.getElementById('btn-print-summary');
    const btnShareTeachers = document.getElementById('btn-share-teachers');

    const emptyStateEl = document.getElementById('cohort-empty-state');
    const emptyTitleEl = document.getElementById('cohort-empty-title');
    const emptyDescEl = document.getElementById('cohort-empty-desc');
    const reportContentEl = document.getElementById('cohort-report-content');

    const directorySearch = document.getElementById('cohort-directory-search');
    const directoryTbody = document.getElementById('cohort-directory-tbody');
    const questionGrid = document.getElementById('cohort-question-grid');

    let state = @json($initialState);
    let currentStatusFilter = 'all';
    let currentSearchQuery = '';
    const pieCharts = {
        scoreRange: null,
        passFail: null,
        topicMastery: null,
        performanceTier: null,
    };

    function isDarkTheme() {
        return document.body.classList.contains('dark-layout');
    }

    function destroyChart(key) {
        if (pieCharts[key]) {
            try { pieCharts[key].destroy(); } catch (e) {}
            pieCharts[key] = null;
        }
    }

    function populateCohortDropdown(selectEl, cohorts, selectedId) {
        selectEl.innerHTML = '';
        if (!cohorts || cohorts.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'No cohorts found';
            selectEl.appendChild(opt);
            selectEl.disabled = true;
            return;
        }
        selectEl.disabled = false;

        const grouped = { Classes: [], 'Year Groups': [], All: [] };
        cohorts.forEach(c => {
            const g = grouped[c.group] ? c.group : 'All';
            grouped[g].push(c);
        });

        const groupOrder = ['Classes', 'Year Groups', 'All'];
        const nonEmptyGroups = groupOrder.filter(g => grouped[g].length > 0);
        const useOptgroups = nonEmptyGroups.length > 1;

        nonEmptyGroups.forEach(gName => {
            const container = useOptgroups && gName !== 'All' ? document.createElement('optgroup') : selectEl;
            if (container !== selectEl) {
                container.label = gName;
                selectEl.appendChild(container);
            }
            grouped[gName].forEach(c => {
                const opt = document.createElement('option');
                opt.value = String(c.id);
                opt.textContent = c.display_label;
                if (String(c.id) === String(selectedId)) {
                    opt.selected = true;
                }
                container.appendChild(opt);
            });
        });
    }

    function renderSelectors() {
        populateCohortDropdown(selectCohort, state.cohorts || [], state.filters?.cohort_id ?? '');

        const papers = state.papers || [];
        const selectedPaperId = String(state.filters?.paper_id ?? '');
        selectPaper.innerHTML = '';
        if (papers.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'No assessments found';
            selectPaper.appendChild(opt);
            selectPaper.disabled = true;
        } else {
            selectPaper.disabled = false;
            papers.forEach(p => {
                const opt = document.createElement('option');
                opt.value = String(p.id);
                opt.textContent = p.display_label;
                if (String(p.id) === selectedPaperId) {
                    opt.selected = true;
                }
                selectPaper.appendChild(opt);
            });
        }

        const subjects = state.subjects || [];
        const selectedSubjectId = String(state.filters?.subject_id ?? 'all');
        selectSubject.innerHTML = '';
        subjects.forEach(s => {
            const opt = document.createElement('option');
            opt.value = String(s.id);
            opt.textContent = s.display_label;
            if (String(s.id) === selectedSubjectId) {
                opt.selected = true;
            }
            selectSubject.appendChild(opt);
        });
        selectSubject.disabled = subjects.length <= 1;

        if (printCohortLabel) printCohortLabel.textContent = selectCohort.options[selectCohort.selectedIndex]?.textContent || '';
        if (printPaperLabel) printPaperLabel.textContent = selectPaper.options[selectPaper.selectedIndex]?.textContent || '';
        if (printSubjectLabel) printSubjectLabel.textContent = selectSubject.options[selectSubject.selectedIndex]?.textContent || '';
    }

    function renderReport() {
        const report = state.report;
        const hasPaper = Boolean(report && report.paper);
        const hasCompleted = Boolean(report && report.kpis && report.kpis.has_completed);

        btnExportDropdown.disabled = !hasCompleted;
        btnCompareCohorts.disabled = !hasPaper || (state.cohorts || []).length < 2;
        btnPrintSummary.disabled = !hasCompleted;
        btnShareTeachers.disabled = !hasCompleted;

        completedDateEl.textContent = report?.paper?.completed_at_fmt || '—';

        if (!report || !hasCompleted) {
            reportContentEl.classList.add('d-none');
            emptyStateEl.classList.remove('d-none');
            const cohortLabel = report?.cohort?.name || 'this cohort';
            const paperLabel = report?.paper?.title || 'the selected assessment';
            const pendingCount = report?.cohort?.not_completed_count ?? 0;
            emptyTitleEl.textContent = `No Completed Submissions Yet for ${cohortLabel}`;
            emptyDescEl.textContent = pendingCount > 0
                ? `${pendingCount} student(s) in ${cohortLabel} are enrolled for "${paperLabel}", but none have completed the assessment yet.`
                : `Once students in ${cohortLabel} complete "${paperLabel}", cohort KPIs, pie charts, question difficulty, and leaderboard metrics will appear here.`;

            Object.keys(pieCharts).forEach(destroyChart);
            return;
        }

        emptyStateEl.classList.add('d-none');
        reportContentEl.classList.remove('d-none');

        const { cohort, paper, kpis } = report;

        // 1. KPI Cards
        document.getElementById('kpi-avg-score').textContent = `${kpis.avg_score} / ${kpis.max_score}`;
        document.getElementById('kpi-avg-pct').textContent = `(${kpis.avg_percentage}%)`;

        const deltaEl = document.getElementById('kpi-delta-line');
        if (kpis.delta_text) {
            const cls = kpis.delta_positive === true ? 'coh-kpi-trend-up' : (kpis.delta_positive === false ? 'coh-kpi-trend-down' : '');
            const arrow = kpis.delta_positive === true ? '&#8599; ' : (kpis.delta_positive === false ? '&#8600; ' : '');
            deltaEl.innerHTML = `<span class="${cls}">${arrow}${escapeHtml(kpis.delta_text)}</span> ${escapeHtml(kpis.delta_context || '')}`;
        } else {
            deltaEl.textContent = kpis.delta_context || `${kpis.completed_count} completed`;
        }

        document.getElementById('kpi-pass-rate').textContent = `${kpis.pass_rate}%`;
        document.getElementById('kpi-pass-sub').textContent = kpis.pass_subtext;
        document.getElementById('kpi-pass-mark').textContent = `Pass mark: ${kpis.pass_mark}`;

        document.getElementById('kpi-high-low').textContent = `${kpis.highest_score} / ${kpis.lowest_score} Marks`;
        document.getElementById('kpi-top-student').textContent = `Top: ${kpis.highest_student_name} (${kpis.highest_score})`;
        document.getElementById('kpi-low-student').textContent = `Lowest: ${kpis.lowest_student_name} (${kpis.lowest_score})`;

        document.getElementById('kpi-completion-rate').textContent = `${kpis.completion_rate}%`;
        document.getElementById('kpi-completion-sub').textContent = kpis.completion_subtext;

        // 2. 4 Pie / Donut Charts
        renderPieCharts(report);

        // 3. Question Difficulty & Cohort Success Rate
        renderQuestionGrid(report.question_analysis || []);

        // 4. Student Performance Directory
        document.getElementById('cohort-directory-heading').textContent =
            `Student Performance Directory (${cohort.student_count} ${cohort.student_count === 1 ? 'Student' : 'Students'} Total)`;
        renderDirectoryTable();
    }

    function renderPieCharts(report) {
        const dark = isDarkTheme();
        const strokeColor = dark ? '#1e293b' : '#ffffff';
        const textColor = dark ? '#f8fafc' : '#0f172a';
        const mutedColor = dark ? '#94a3b8' : '#64748b';
        const tooltipTheme = dark ? 'dark' : 'light';

        // Chart 1: Score Range Distribution (Pie)
        destroyChart('scoreRange');
        const srItems = report.score_range_distribution || [];
        const srSeries = srItems.map(i => i.count);
        const srColors = srItems.map(i => i.color);
        const srLabels = srItems.map(i => i.label);

        document.getElementById('legend-score-range').innerHTML = srItems.map(i => `
            <div class="coh-legend-row" title="${escapeHtml(i.label)}: ${i.count} students">
                <div class="coh-legend-left">
                    <span class="coh-legend-dot" style="background:${escapeHtml(i.color)};"></span>
                    <span class="coh-legend-label">${escapeHtml(i.label)}</span>
                </div>
                <span class="coh-legend-pct">${i.percentage}%</span>
            </div>
        `).join('');

        const srEl = document.getElementById('chart-score-range');
        if (srSeries.some(v => v > 0) && typeof ApexCharts !== 'undefined') {
            pieCharts.scoreRange = new ApexCharts(srEl, {
                chart: { type: 'pie', width: 145, height: 165, sparkline: { enabled: false } },
                series: srSeries,
                labels: srLabels,
                colors: srColors,
                stroke: { width: 2, colors: [strokeColor] },
                dataLabels: { enabled: false },
                legend: { show: false },
                tooltip: {
                    theme: tooltipTheme,
                    y: { formatter: (val) => `${val} ${val === 1 ? 'Student' : 'Students'}` },
                },
            });
            pieCharts.scoreRange.render();
        } else {
            srEl.innerHTML = '<div class="text-muted font-small-2">No data</div>';
        }

        // Chart 2: Pass vs. Fail Breakdown (Donut)
        destroyChart('passFail');
        const pf = report.pass_fail_breakdown || { passed_count: 0, passed_pct: 0, failed_count: 0, failed_pct: 0, total: 0 };
        document.getElementById('legend-pass-fail').innerHTML = `
            <div class="coh-legend-row">
                <div class="coh-legend-left">
                    <span class="coh-legend-dot" style="background:#10b981;"></span>
                    <span class="coh-legend-label">Passed</span>
                </div>
                <span class="coh-legend-pct">${pf.passed_pct}%</span>
            </div>
            <div class="coh-legend-row">
                <div class="coh-legend-left">
                    <span class="coh-legend-dot" style="background:#ef4444;"></span>
                    <span class="coh-legend-label">Failed / Retake</span>
                </div>
                <span class="coh-legend-pct">${pf.failed_pct}%</span>
            </div>
            <div class="coh-legend-footer">Total: ${pf.total} ${pf.total === 1 ? 'Student' : 'Students'}</div>
        `;

        const pfEl = document.getElementById('chart-pass-fail');
        if (pf.total > 0 && typeof ApexCharts !== 'undefined') {
            pieCharts.passFail = new ApexCharts(pfEl, {
                chart: { type: 'donut', width: 145, height: 165 },
                series: [pf.passed_count, pf.failed_count],
                labels: ['Passed', 'Failed / Retake'],
                colors: ['#10b981', '#ef4444'],
                stroke: { width: 2, colors: [strokeColor] },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '68%',
                            labels: {
                                show: true,
                                name: { show: true, fontSize: '10px', color: mutedColor, offsetY: -4 },
                                value: {
                                    show: true,
                                    fontSize: '16px',
                                    fontWeight: 800,
                                    color: textColor,
                                    offsetY: 4,
                                    formatter: () => `${pf.passed_pct}%`,
                                },
                                total: {
                                    show: true,
                                    showAlways: true,
                                    label: 'Pass Rate',
                                    fontSize: '10px',
                                    color: mutedColor,
                                    formatter: () => `${pf.passed_pct}%`,
                                },
                            },
                        },
                    },
                },
                dataLabels: { enabled: false },
                legend: { show: false },
                tooltip: {
                    theme: tooltipTheme,
                    y: { formatter: (val) => `${val} ${val === 1 ? 'Student' : 'Students'}` },
                },
            });
            pieCharts.passFail.render();
        } else {
            pfEl.innerHTML = '<div class="text-muted font-small-2">No data</div>';
        }

        // Chart 3: Topic Mastery Distribution (Pie)
        destroyChart('topicMastery');
        const tmItems = report.topic_mastery_distribution || [];
        document.getElementById('legend-topic-mastery').innerHTML = tmItems.length > 0
            ? tmItems.map(i => `
                <div class="coh-legend-row" title="${escapeHtml(i.label)}: ${i.mastery_pct}% mastery (${i.earned_marks}/${i.max_marks} marks)">
                    <div class="coh-legend-left">
                        <span class="coh-legend-dot" style="background:${escapeHtml(i.color)};"></span>
                        <span class="coh-legend-label">${escapeHtml(i.label)}</span>
                    </div>
                    <span class="coh-legend-pct">${i.share_pct}%</span>
                </div>
            `).join('')
            : '<div class="text-muted font-small-2">No topic data available</div>';

        const tmEl = document.getElementById('chart-topic-mastery');
        const tmSeries = tmItems.map(i => i.share_pct);
        if (tmItems.length > 0 && tmSeries.some(v => v > 0) && typeof ApexCharts !== 'undefined') {
            pieCharts.topicMastery = new ApexCharts(tmEl, {
                chart: { type: 'pie', width: 145, height: 165 },
                series: tmSeries,
                labels: tmItems.map(i => i.label),
                colors: tmItems.map(i => i.color),
                stroke: { width: 2, colors: [strokeColor] },
                dataLabels: { enabled: false },
                legend: { show: false },
                tooltip: {
                    theme: tooltipTheme,
                    y: {
                        formatter: (val, opts) => {
                            const item = tmItems[opts.seriesIndex];
                            return item ? `${item.share_pct}% share (${item.mastery_pct}% accuracy)` : `${val}%`;
                        },
                    },
                },
            });
            pieCharts.topicMastery.render();
        } else {
            tmEl.innerHTML = '<div class="text-muted font-small-2">No data</div>';
        }

        // Chart 4: Performance Tier Breakdown (Donut)
        destroyChart('performanceTier');
        const pt = report.performance_tier_breakdown || { total_students: 0, tiers: [] };
        const tierItems = pt.tiers || [];
        document.getElementById('legend-performance-tier').innerHTML = tierItems.map(t => `
            <div class="coh-legend-row" title="${escapeHtml(t.label)} (${escapeHtml(t.range_label)}): ${t.count} students">
                <div class="coh-legend-left">
                    <span class="coh-legend-dot" style="background:${escapeHtml(t.color)};"></span>
                    <span class="coh-legend-label">${escapeHtml(t.label)}</span>
                </div>
                <span class="coh-legend-pct">${t.percentage}%</span>
            </div>
        `).join('');

        const ptEl = document.getElementById('chart-performance-tier');
        const ptSeries = tierItems.map(t => t.count);
        if (pt.total_students > 0 && typeof ApexCharts !== 'undefined') {
            pieCharts.performanceTier = new ApexCharts(ptEl, {
                chart: { type: 'donut', width: 145, height: 165 },
                series: ptSeries,
                labels: tierItems.map(t => `${t.label} (${t.range_label})`),
                colors: tierItems.map(t => t.color),
                stroke: { width: 2, colors: [strokeColor] },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '68%',
                            labels: {
                                show: true,
                                name: { show: true, fontSize: '10px', color: mutedColor, offsetY: 14 },
                                value: {
                                    show: true,
                                    fontSize: '17px',
                                    fontWeight: 800,
                                    color: textColor,
                                    offsetY: -10,
                                    formatter: () => String(pt.total_students),
                                },
                                total: {
                                    show: true,
                                    showAlways: true,
                                    label: 'Students',
                                    fontSize: '10px',
                                    color: mutedColor,
                                    formatter: () => String(pt.total_students),
                                },
                            },
                        },
                    },
                },
                dataLabels: { enabled: false },
                legend: { show: false },
                tooltip: {
                    theme: tooltipTheme,
                    y: { formatter: (val) => `${val} ${val === 1 ? 'Student' : 'Students'}` },
                },
            });
            pieCharts.performanceTier.render();
        } else {
            ptEl.innerHTML = '<div class="text-muted font-small-2">No data</div>';
        }
    }

    function renderQuestionGrid(questions) {
        if (!questions || questions.length === 0) {
            questionGrid.innerHTML = '<div class="text-muted font-small-3">No question-level metrics available for this filter.</div>';
            return;
        }

        questionGrid.innerHTML = questions.map(q => `
            <div class="coh-q-tile ${escapeHtml(q.status_tier)}"
                 data-qid="${q.question_id}"
                 title="${escapeHtml(q.q_label)}: ${escapeHtml(q.title)} (${q.success_rate}% success)">
                <div class="coh-q-num">${escapeHtml(q.q_label)}</div>
                <div class="coh-q-rate">${q.success_rate}%</div>
                <div class="coh-q-sub">${escapeHtml(q.sub_label)}</div>
            </div>
        `).join('');
    }

    function renderDirectoryTable() {
        const allRows = state.report?.leaderboard || [];
        const query = currentSearchQuery.trim().toLowerCase();

        const rows = allRows.filter(r => {
            if (currentStatusFilter === 'passed' && r.status_key !== 'passed') return false;
            if (currentStatusFilter === 'failed' && r.status_key !== 'failed') return false;
            if (currentStatusFilter === 'pending' && !['in_progress', 'not_started'].includes(r.status_key)) return false;

            if (query !== '') {
                const hay = `${r.student_name} ${r.student_code} ${r.subject_strengths}`.toLowerCase();
                if (!hay.includes(query)) return false;
            }
            return true;
        });

        if (rows.length === 0) {
            directoryTbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No students match the selected filter.</td></tr>';
            return;
        }

        directoryTbody.innerHTML = rows.map(r => `
            <tr>
                <td class="font-weight-bold">${escapeHtml(r.rank_display)}</td>
                <td class="font-weight-bold">${escapeHtml(r.student_name)}</td>
                <td>${escapeHtml(r.student_code)}</td>
                <td class="font-weight-bold">${escapeHtml(r.score_display)}</td>
                <td>${escapeHtml(r.percentage_text)}</td>
                <td>${escapeHtml(r.subject_strengths)}</td>
                <td>${escapeHtml(r.time_short)}</td>
                <td><span class="coh-status-pill ${escapeHtml(r.status_key)}">${escapeHtml(r.status_label)}</span></td>
                <td class="text-right">
                    ${r.report_url
                        ? `<a href="${escapeHtml(r.report_url)}" class="coh-view-link">View Report</a>`
                        : '<span class="text-muted font-small-2">—</span>'}
                </td>
            </tr>
        `).join('');
    }

    function syncUrlParams() {
        if (!window.history || !window.history.replaceState) return;
        const url = new URL(window.location.href);
        const f = state.filters || {};
        ['cohort_id', 'paper_id', 'subject_id'].forEach(k => {
            if (f[k] && !(k === 'subject_id' && f[k] === 'all')) {
                url.searchParams.set(k, f[k]);
            } else {
                url.searchParams.delete(k);
            }
        });
        window.history.replaceState({}, '', url.toString());
    }

    function renderAll() {
        renderSelectors();
        renderReport();
        syncUrlParams();
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    async function fetchCohortReport(overrides = {}) {
        const params = {
            cohort_id: overrides.cohort_id !== undefined ? overrides.cohort_id : selectCohort.value,
            paper_id: overrides.paper_id !== undefined ? overrides.paper_id : selectPaper.value,
            subject_id: overrides.subject_id !== undefined ? overrides.subject_id : selectSubject.value,
        };

        selectCohort.disabled = true;
        selectPaper.disabled = true;
        selectSubject.disabled = true;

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
                title: 'Failed to Load Cohort Report',
                text: err.response?.data?.message || 'Unable to fetch live cohort performance data.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        }
    }

    // Filter Change Listeners
    selectCohort.addEventListener('change', () => fetchCohortReport({ cohort_id: selectCohort.value, paper_id: '', subject_id: 'all' }));
    selectPaper.addEventListener('change', () => fetchCohortReport({ cohort_id: selectCohort.value, paper_id: selectPaper.value, subject_id: 'all' }));
    selectSubject.addEventListener('change', () => fetchCohortReport({ cohort_id: selectCohort.value, paper_id: selectPaper.value, subject_id: selectSubject.value }));

    // Directory Search & Status Filter
    directorySearch.addEventListener('input', function () {
        currentSearchQuery = this.value || '';
        renderDirectoryTable();
    });

    document.getElementById('cohort-status-filters').addEventListener('click', function (e) {
        const btn = e.target.closest('.coh-status-filter-btn');
        if (!btn) return;
        currentStatusFilter = btn.dataset.status || 'all';
        this.querySelectorAll('.coh-status-filter-btn').forEach(b => b.classList.toggle('is-active', b === btn));
        renderDirectoryTable();
    });

    // Question Tile Detail Modal
    questionGrid.addEventListener('click', function (e) {
        const tile = e.target.closest('.coh-q-tile');
        if (!tile) return;
        const qid = parseInt(tile.dataset.qid, 10);
        const q = (state.report?.question_analysis || []).find(item => Number(item.question_id) === qid);
        if (!q) return;

        document.getElementById('qdetail-modal-title').textContent = `${q.q_label}: Cohort Question Analysis`;
        document.getElementById('qdetail-modal-body').innerHTML = `
            <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 8px;">
                <span class="badge badge-light-primary">${escapeHtml(q.subject_name)}</span>
                <span class="badge badge-light-info">${escapeHtml(q.topic_name)}</span>
                <span class="badge badge-light-secondary">${escapeHtml(q.type_label)}</span>
                <span class="badge badge-light-warning">${escapeHtml(q.difficulty)} &bull; ${escapeHtml(q.marks_max)} Marks</span>
            </div>
            <div class="ent-section-card mb-2">
                <div class="font-weight-bold">${escapeHtml(q.title)}</div>
            </div>
            <div class="row text-center mb-2">
                <div class="col-4">
                    <div class="ent-subpanel p-1">
                        <div class="font-small-2 text-muted">Success Rate</div>
                        <div class="h4 font-weight-bold mb-0">${q.success_rate}%</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="ent-subpanel p-1">
                        <div class="font-small-2 text-muted">Evaluated</div>
                        <div class="h4 font-weight-bold mb-0">${q.total_evaluated}</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="ent-subpanel p-1">
                        <div class="font-small-2 text-muted">Avg. Time</div>
                        <div class="h4 font-weight-bold mb-0">${escapeHtml(q.avg_time_short)}</div>
                    </div>
                </div>
            </div>
            <div class="row text-center">
                <div class="col-3"><span class="badge badge-success d-block py-50">Correct: ${q.correct_count}</span></div>
                <div class="col-3"><span class="badge badge-warning d-block py-50">Partial: ${q.partial_count}</span></div>
                <div class="col-3"><span class="badge badge-danger d-block py-50">Incorrect: ${q.incorrect_count}</span></div>
                <div class="col-3"><span class="badge badge-secondary d-block py-50">Skipped: ${q.skipped_count}</span></div>
            </div>
        `;
        $('#questionDetailModal').modal('show');
    });

    // Exports & Print
    btnExportPdf.addEventListener('click', function () {
        const paperId = state.report?.paper?.id;
        const cohortId = state.filters?.cohort_id || 'all';
        const subjectId = state.filters?.subject_id || 'all';
        if (!paperId) return;
        window.location.href = `${ROUTES.exportPdf}?cohort_id=${encodeURIComponent(cohortId)}&paper_id=${encodeURIComponent(paperId)}&subject_id=${encodeURIComponent(subjectId)}`;
    });

    btnExportCsv.addEventListener('click', function () {
        const paperId = state.report?.paper?.id;
        const cohortId = state.filters?.cohort_id || 'all';
        const subjectId = state.filters?.subject_id || 'all';
        if (!paperId) return;
        window.location.href = `${ROUTES.exportCsv}?cohort_id=${encodeURIComponent(cohortId)}&paper_id=${encodeURIComponent(paperId)}&subject_id=${encodeURIComponent(subjectId)}`;
    });

    btnPrintSummary.addEventListener('click', function () {
        window.print();
    });

    // ==================== ENTERPRISE COMPARE COHORTS MODAL ====================
    const compareCohortA = document.getElementById('compare-cohort-a');
    const compareCohortB = document.getElementById('compare-cohort-b');
    const compareResultsArea = document.getElementById('compare-results-area');
    const compareModalSubtitle = document.getElementById('compare-modal-subtitle');
    const compareFooterMeta = document.getElementById('compare-footer-meta');
    const btnSwitchToCohortB = document.getElementById('btn-switch-to-cohort-b');
    let compareChartInstance = null;
    let lastComparePayload = null;

    function destroyCompareChart() {
        if (compareChartInstance) {
            try { compareChartInstance.destroy(); } catch (e) {}
            compareChartInstance = null;
        }
    }

    function renderTierStackHtml(tiers) {
        if (!tiers || tiers.length === 0) return '';
        const segs = tiers.map(t => `<div style="width:${t.percentage}%; background:${escapeHtml(t.color)};" title="${escapeHtml(t.label)}: ${t.percentage}% (${t.count})"></div>`).join('');
        return `
            <div class="ent-tier-bar" title="Performance Tiers">${segs}</div>
            <div class="d-flex flex-wrap justify-content-between mt-50" style="gap: 4px; font-size: 0.69rem; color: #64748b;">
                ${tiers.map(t => `<span><span class="coh-legend-dot d-inline-block mr-25" style="width:7px;height:7px;background:${escapeHtml(t.color)};"></span>${escapeHtml(t.label.split(' ')[0])} ${t.percentage}%</span>`).join('')}
            </div>
        `;
    }

    function renderTopicComparisonHtml(cohortA, cohortB) {
        const topicsA = cohortA.topic_mastery_distribution || [];
        const topicsB = cohortB.topic_mastery_distribution || [];
        const mapA = new Map(topicsA.map(t => [t.label, t]));
        const mapB = new Map(topicsB.map(t => [t.label, t]));
        const labels = Array.from(new Set([...topicsA.map(t => t.label), ...topicsB.map(t => t.label)])).slice(0, 5);

        if (labels.length === 0) {
            return '<div class="text-muted font-small-2 py-2">No topic-level mastery data available to compare.</div>';
        }

        return labels.map(lbl => {
            const aPct = mapA.has(lbl) ? mapA.get(lbl).mastery_pct : 0;
            const bPct = mapB.has(lbl) ? mapB.get(lbl).mastery_pct : 0;
            const diff = Math.round((aPct - bPct) * 10) / 10;
            const diffStr = diff > 0 ? `+${diff}%` : (diff < 0 ? `${diff}%` : '0%');
            const diffCls = diff > 0 ? 'text-success' : (diff < 0 ? 'text-danger' : 'text-muted');
            return `
                <div class="ent-topic-cmp-row">
                    <div class="ent-topic-cmp-head">
                        <span class="text-truncate" style="max-width: 65%;" title="${escapeHtml(lbl)}">${escapeHtml(lbl)}</span>
                        <span>
                            <strong style="color:#2563eb;">${aPct}%</strong> vs <strong style="color:#8b5cf6;">${bPct}%</strong>
                            <span class="ml-25 font-weight-bold ${diffCls}">(${diffStr})</span>
                        </span>
                    </div>
                    <div class="ent-topic-bars">
                        <div class="ent-topic-track"><div style="height:100%;width:${aPct}%;background:#2563eb;border-radius:999px;"></div></div>
                        <div class="ent-topic-track"><div style="height:100%;width:${bPct}%;background:#8b5cf6;border-radius:999px;"></div></div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderCompareBarChart(payload) {
        destroyCompareChart();
        const el = document.getElementById('compare-benchmark-chart');
        if (!el || typeof ApexCharts === 'undefined' || !payload) return;

        const { cohort_a, cohort_b } = payload;
        const dark = isDarkTheme();
        compareChartInstance = new ApexCharts(el, {
            chart: { type: 'bar', height: 215, toolbar: { show: false }, parentHeightOffset: 0 },
            series: [
                {
                    name: cohort_a.cohort.name,
                    data: [
                        Number(cohort_a.kpis.avg_percentage_num ?? cohort_a.kpis.avg_percentage ?? 0),
                        Number(cohort_a.kpis.pass_rate_num ?? cohort_a.kpis.pass_rate ?? 0),
                        Number(cohort_a.kpis.completion_rate_num ?? cohort_a.kpis.completion_rate ?? 0),
                    ],
                },
                {
                    name: cohort_b.cohort.name,
                    data: [
                        Number(cohort_b.kpis.avg_percentage_num ?? cohort_b.kpis.avg_percentage ?? 0),
                        Number(cohort_b.kpis.pass_rate_num ?? cohort_b.kpis.pass_rate ?? 0),
                        Number(cohort_b.kpis.completion_rate_num ?? cohort_b.kpis.completion_rate ?? 0),
                    ],
                },
            ],
            colors: ['#2563eb', '#8b5cf6'],
            plotOptions: { bar: { horizontal: false, columnWidth: '48%', borderRadius: 5 } },
            dataLabels: { enabled: false },
            stroke: { show: true, width: 2, colors: ['transparent'] },
            xaxis: {
                categories: ['Avg. Score %', 'Pass Rate %', 'Completion %'],
                labels: { style: { colors: dark ? '#94a3b8' : '#475569', fontSize: '11px', fontWeight: 600 } },
            },
            yaxis: {
                min: 0,
                max: 100,
                tickAmount: 4,
                labels: {
                    formatter: v => `${Math.round(v)}%`,
                    style: { colors: dark ? '#94a3b8' : '#64748b', fontSize: '11px' },
                },
            },
            grid: { borderColor: dark ? 'rgba(148,163,184,0.14)' : '#e2e8f0' },
            legend: { position: 'top', horizontalAlign: 'left', labels: { colors: dark ? '#e2e8f0' : '#334155' } },
            tooltip: { theme: dark ? 'dark' : 'light', y: { formatter: v => `${v}%` } },
        });
        compareChartInstance.render();
    }

    function deltaBadgeHtml(val, text, invertGood = false) {
        if (val === 0) return `<span class="ent-delta-pill flat">&mdash; ${escapeHtml(text)}</span>`;
        const isGood = invertGood ? val < 0 : val > 0;
        const cls = isGood ? 'up' : 'down';
        const arrow = val > 0 ? '&#9650;' : '&#9660;';
        return `<span class="ent-delta-pill ${cls}">${arrow} ${escapeHtml(text)}</span>`;
    }

    async function runCompareCohorts() {
        const paperId = state.report?.paper?.id;
        const subjectId = state.filters?.subject_id || 'all';
        if (!paperId || !compareCohortA.value || !compareCohortB.value) return;

        compareResultsArea.innerHTML = `
            <div class="text-center py-4 text-muted">
                <div class="spinner-border spinner-border-sm text-primary mr-50" role="status"></div>
                <span>Running cohort benchmark analysis...</span>
            </div>
        `;
        destroyCompareChart();

        try {
            const res = await axios.get(ROUTES.compare, {
                params: {
                    paper_id: paperId,
                    subject_id: subjectId,
                    cohort_a: compareCohortA.value,
                    cohort_b: compareCohortB.value,
                },
            });
            lastComparePayload = res.data;
            const { cohort_a, cohort_b, deltas, paper } = res.data;

            compareModalSubtitle.textContent = `${paper.title} • ${paper.subject_label}`;
            compareFooterMeta.innerHTML = `<i data-lucide="layers" style="width:14px;height:14px;"></i><span>Comparing ${escapeHtml(cohort_a.cohort.name)} vs ${escapeHtml(cohort_b.cohort.name)}</span>`;

            if (String(compareCohortB.value) !== String(state.filters?.cohort_id || '')) {
                btnSwitchToCohortB.classList.remove('d-none');
                btnSwitchToCohortB.textContent = `Open ${cohort_b.cohort.name} Report`;
            } else {
                btnSwitchToCohortB.classList.add('d-none');
            }

            let insightHtml = '';
            if (!cohort_a.kpis.has_completed || !cohort_b.kpis.has_completed) {
                insightHtml = `<span><strong>Benchmark Notice:</strong> One or both selected cohorts have no completed submissions yet for this assessment.</span>`;
            } else if (Math.abs(deltas.avg_pct_diff) < 0.1) {
                insightHtml = `<span><strong>Balanced Performance:</strong> <strong>${escapeHtml(cohort_a.cohort.name)}</strong> and <strong>${escapeHtml(cohort_b.cohort.name)}</strong> achieved virtually identical average scores (${escapeHtml(cohort_a.kpis.avg_percentage)}%).</span>`;
            } else {
                const leader = deltas.avg_pct_diff > 0 ? cohort_a.cohort.name : cohort_b.cohort.name;
                const follower = deltas.avg_pct_diff > 0 ? cohort_b.cohort.name : cohort_a.cohort.name;
                const leadBy = Math.abs(deltas.avg_pct_diff).toFixed(1);
                insightHtml = `<span><strong>Executive Insight:</strong> <strong>${escapeHtml(leader)}</strong> leads <strong>${escapeHtml(follower)}</strong> by <strong>+${leadBy}%</strong> average score on <em>${escapeHtml(paper.title)}</em>.</span>`;
            }

            compareResultsArea.innerHTML = `
                <div class="ent-insight-banner">
                    ${insightHtml}
                    <span class="badge badge-light-primary">${escapeHtml(paper.subject_label)}</span>
                </div>

                <div class="ent-compare-snapshots">
                    <div class="ent-snap-card cohort-a">
                        <div class="ent-snap-head">
                            <span class="ent-snap-badge a">Cohort A</span>
                            <span class="font-small-2 text-muted font-weight-bold">${cohort_a.kpis.completed_count} / ${cohort_a.kpis.total_students} Completed</span>
                        </div>
                        <div class="ent-snap-name">${escapeHtml(cohort_a.cohort.name)}</div>
                        <div class="ent-snap-stats">
                            <div>
                                <div class="ent-snap-stat-val">${escapeHtml(cohort_a.kpis.avg_percentage)}%</div>
                                <div class="ent-snap-stat-lbl">Avg (${escapeHtml(cohort_a.kpis.avg_score)}/${escapeHtml(cohort_a.kpis.max_score)})</div>
                            </div>
                            <div>
                                <div class="ent-snap-stat-val">${escapeHtml(cohort_a.kpis.pass_rate)}%</div>
                                <div class="ent-snap-stat-lbl">Pass Rate</div>
                            </div>
                            <div>
                                <div class="ent-snap-stat-val">${escapeHtml(cohort_a.kpis.avg_time_short)}</div>
                                <div class="ent-snap-stat-lbl">Avg Time</div>
                            </div>
                        </div>
                        ${renderTierStackHtml(cohort_a.performance_tier_breakdown?.tiers || [])}
                    </div>

                    <div class="ent-snap-card cohort-b">
                        <div class="ent-snap-head">
                            <span class="ent-snap-badge b">Cohort B</span>
                            <span class="font-small-2 text-muted font-weight-bold">${cohort_b.kpis.completed_count} / ${cohort_b.kpis.total_students} Completed</span>
                        </div>
                        <div class="ent-snap-name">${escapeHtml(cohort_b.cohort.name)}</div>
                        <div class="ent-snap-stats">
                            <div>
                                <div class="ent-snap-stat-val">${escapeHtml(cohort_b.kpis.avg_percentage)}%</div>
                                <div class="ent-snap-stat-lbl">Avg (${escapeHtml(cohort_b.kpis.avg_score)}/${escapeHtml(cohort_b.kpis.max_score)})</div>
                            </div>
                            <div>
                                <div class="ent-snap-stat-val">${escapeHtml(cohort_b.kpis.pass_rate)}%</div>
                                <div class="ent-snap-stat-lbl">Pass Rate</div>
                            </div>
                            <div>
                                <div class="ent-snap-stat-val">${escapeHtml(cohort_b.kpis.avg_time_short)}</div>
                                <div class="ent-snap-stat-lbl">Avg Time</div>
                            </div>
                        </div>
                        ${renderTierStackHtml(cohort_b.performance_tier_breakdown?.tiers || [])}
                    </div>
                </div>

                <div class="ent-compare-viz-grid">
                    <div class="ent-subpanel">
                        <h6 class="ent-subpanel-title">Core KPI Benchmark (%)</h6>
                        <div id="compare-benchmark-chart" style="min-height: 215px;"></div>
                    </div>
                    <div class="ent-subpanel">
                        <h6 class="ent-subpanel-title">Topic Mastery Comparison</h6>
                        ${renderTopicComparisonHtml(cohort_a, cohort_b)}
                    </div>
                </div>

                <div class="ent-subpanel p-0 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table ent-cmp-table">
                            <thead>
                                <tr>
                                    <th>Performance Metric</th>
                                    <th>${escapeHtml(cohort_a.cohort.name)}</th>
                                    <th>${escapeHtml(cohort_b.cohort.name)}</th>
                                    <th class="text-right">Delta (A - B)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="font-weight-bold">Average Score</td>
                                    <td>${escapeHtml(cohort_a.kpis.avg_score)} / ${escapeHtml(cohort_a.kpis.max_score)} (${escapeHtml(cohort_a.kpis.avg_percentage)}%)</td>
                                    <td>${escapeHtml(cohort_b.kpis.avg_score)} / ${escapeHtml(cohort_b.kpis.max_score)} (${escapeHtml(cohort_b.kpis.avg_percentage)}%)</td>
                                    <td class="text-right">${deltaBadgeHtml(deltas.avg_pct_diff, deltas.avg_pct_text)}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Pass Rate</td>
                                    <td>${escapeHtml(cohort_a.kpis.pass_rate)}% (${cohort_a.kpis.passed_count}/${cohort_a.kpis.completed_count})</td>
                                    <td>${escapeHtml(cohort_b.kpis.pass_rate)}% (${cohort_b.kpis.passed_count}/${cohort_b.kpis.completed_count})</td>
                                    <td class="text-right">${deltaBadgeHtml(deltas.pass_rate_diff, deltas.pass_rate_text)}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Completion Rate</td>
                                    <td>${escapeHtml(cohort_a.kpis.completion_rate)}% (${cohort_a.kpis.completed_count}/${cohort_a.kpis.total_students})</td>
                                    <td>${escapeHtml(cohort_b.kpis.completion_rate)}% (${cohort_b.kpis.completed_count}/${cohort_b.kpis.total_students})</td>
                                    <td class="text-right">${deltaBadgeHtml(deltas.completion_diff, deltas.completion_text)}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Highest / Lowest Score</td>
                                    <td>${escapeHtml(cohort_a.kpis.highest_score)} / ${escapeHtml(cohort_a.kpis.lowest_score)} Marks</td>
                                    <td>${escapeHtml(cohort_b.kpis.highest_score)} / ${escapeHtml(cohort_b.kpis.lowest_score)} Marks</td>
                                    <td class="text-right"><span class="ent-delta-pill flat">&mdash;</span></td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Top Performer</td>
                                    <td>${escapeHtml(cohort_a.kpis.highest_student_name)}</td>
                                    <td>${escapeHtml(cohort_b.kpis.highest_student_name)}</td>
                                    <td class="text-right"><span class="ent-delta-pill flat">&mdash;</span></td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Needs Review (&lt;50%)</td>
                                    <td>${cohort_a.kpis.failed_count} ${cohort_a.kpis.failed_count === 1 ? 'student' : 'students'}</td>
                                    <td>${cohort_b.kpis.failed_count} ${cohort_b.kpis.failed_count === 1 ? 'student' : 'students'}</td>
                                    <td class="text-right">${deltaBadgeHtml(cohort_a.kpis.failed_count - cohort_b.kpis.failed_count, (cohort_a.kpis.failed_count - cohort_b.kpis.failed_count > 0 ? '+' : '') + (cohort_a.kpis.failed_count - cohort_b.kpis.failed_count), true)}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Avg. Time Taken</td>
                                    <td>${escapeHtml(cohort_a.kpis.avg_time_short)}</td>
                                    <td>${escapeHtml(cohort_b.kpis.avg_time_short)}</td>
                                    <td class="text-right">${deltaBadgeHtml(deltas.time_diff_seconds, deltas.time_diff_formatted, true)}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            `;

            if ($('#compareCohortsModal').hasClass('show')) {
                renderCompareBarChart(lastComparePayload);
            }
            if (typeof lucide !== 'undefined') lucide.createIcons();
        } catch (err) {
            compareResultsArea.innerHTML = '<div class="alert alert-danger mb-0">Unable to load cohort comparison. Please try again.</div>';
        }
    }

    $('#compareCohortsModal').on('shown.bs.modal', function () {
        if (lastComparePayload) {
            renderCompareBarChart(lastComparePayload);
        }
    }).on('hidden.bs.modal', function () {
        destroyCompareChart();
    });

    btnCompareCohorts.addEventListener('click', function () {
        const cohorts = state.cohorts || [];
        const currentId = String(state.filters?.cohort_id || '');
        const secondCohort = cohorts.find(c => String(c.id) !== currentId) || cohorts[0];

        lastComparePayload = null;
        populateCohortDropdown(compareCohortA, cohorts, currentId);
        populateCohortDropdown(compareCohortB, cohorts, secondCohort ? String(secondCohort.id) : currentId);
        $('#compareCohortsModal').modal('show');
        runCompareCohorts();
    });

    compareCohortA.addEventListener('change', runCompareCohorts);
    compareCohortB.addEventListener('change', runCompareCohorts);
    document.getElementById('btn-run-compare').addEventListener('click', runCompareCohorts);
    document.getElementById('btn-swap-cohorts').addEventListener('click', function () {
        const aVal = compareCohortA.value;
        compareCohortA.value = compareCohortB.value;
        compareCohortB.value = aVal;
        runCompareCohorts();
    });

    btnSwitchToCohortB.addEventListener('click', function () {
        const targetId = compareCohortB.value;
        if (!targetId) return;
        $('#compareCohortsModal').modal('hide');
        fetchCohortReport({ cohort_id: targetId, paper_id: state.report?.paper?.id || '', subject_id: state.filters?.subject_id || 'all' });
    });

    // ==================== ENTERPRISE SHARE WITH TEACHERS MODAL ====================
    const shareRecipientsPills = document.getElementById('share-recipients-pills');
    const shareRecipientCountBadge = document.getElementById('share-recipient-count-badge');
    const shareFooterStatus = document.getElementById('share-footer-status');
    const shareExtraInput = document.getElementById('share-extra-emails');
    const shareEmailError = document.getElementById('share-email-error');
    const shareNoteInput = document.getElementById('share-custom-note');
    const shareNoteCounter = document.getElementById('share-note-counter');
    const shareTeacherSearch = document.getElementById('share-teacher-search');
    const extraEmailSet = new Set();

    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    function syncShareRecipientsUI() {
        const pills = [];
        document.querySelectorAll('.share-teacher-cb').forEach(cb => {
            const card = cb.closest('.ent-staff-card');
            if (card) card.classList.toggle('is-selected', cb.checked);
            if (cb.checked) {
                pills.push({
                    type: 'staff',
                    value: cb.value,
                    label: cb.dataset.name || cb.value,
                    initials: cb.dataset.initials || 'TR',
                });
            }
        });

        extraEmailSet.forEach(email => {
            pills.push({
                type: 'extra',
                value: email,
                label: email,
                initials: email.slice(0, 2).toUpperCase(),
            });
        });

        const count = pills.length;
        shareRecipientCountBadge.textContent = `${count} selected`;

        if (count === 0) {
            shareRecipientsPills.innerHTML = '<span class="text-muted font-small-2">No recipients selected yet — choose staff below or add external emails.</span>';
            shareFooterStatus.innerHTML = '<i data-lucide="paperclip" style="width:14px;height:14px;"></i><span>PDF report will be attached automatically</span>';
        } else {
            shareRecipientsPills.innerHTML = pills.map(p => `
                <span class="ent-recipient-pill">
                    <span class="ent-pill-avatar">${escapeHtml(p.initials)}</span>
                    <span>${escapeHtml(p.label)}</span>
                    <button type="button"
                            class="ent-pill-remove"
                            data-type="${p.type}"
                            data-value="${escapeHtml(p.value)}"
                            aria-label="Remove ${escapeHtml(p.label)}">&times;</button>
                </span>
            `).join('');
            shareFooterStatus.innerHTML = `<i data-lucide="check-circle-2" class="text-success" style="width:14px;height:14px;"></i><span>Ready to send to <strong>${count}</strong> ${count === 1 ? 'recipient' : 'recipients'} + PDF</span>`;
        }
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    function commitExtraEmailsFromInput(showErrors = true) {
        const raw = shareExtraInput.value.trim();
        if (!raw) {
            shareEmailError.classList.add('d-none');
            return true;
        }
        const parts = raw.split(/[\s,;]+/).map(s => s.trim()).filter(Boolean);
        const invalid = [];
        parts.forEach(addr => {
            if (isValidEmail(addr)) {
                extraEmailSet.add(addr.toLowerCase());
            } else {
                invalid.push(addr);
            }
        });

        if (invalid.length > 0 && showErrors) {
            shareEmailError.textContent = `Invalid email format: ${invalid.join(', ')}`;
            shareEmailError.classList.remove('d-none');
            shareExtraInput.value = invalid.join(', ');
            syncShareRecipientsUI();
            return false;
        }

        shareEmailError.classList.add('d-none');
        shareExtraInput.value = '';
        syncShareRecipientsUI();
        return true;
    }

    document.querySelectorAll('.share-teacher-cb').forEach(cb => {
        cb.addEventListener('change', syncShareRecipientsUI);
    });

    shareRecipientsPills.addEventListener('click', function (e) {
        const rm = e.target.closest('.ent-pill-remove');
        if (!rm) return;
        const type = rm.dataset.type;
        const val = rm.dataset.value;
        if (type === 'staff') {
            document.querySelectorAll('.share-teacher-cb').forEach(cb => {
                if (cb.value === val) cb.checked = false;
            });
        } else {
            extraEmailSet.delete(val);
        }
        syncShareRecipientsUI();
    });

    if (shareTeacherSearch) {
        shareTeacherSearch.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('#share-staff-directory .ent-staff-card').forEach(card => {
                const match = !q || (card.dataset.search || '').includes(q);
                card.style.display = match ? '' : 'none';
            });
        });
    }

    const btnSelectAllTeachers = document.getElementById('btn-select-all-teachers');
    const btnClearTeachers = document.getElementById('btn-clear-teachers');
    if (btnSelectAllTeachers) {
        btnSelectAllTeachers.addEventListener('click', function () {
            document.querySelectorAll('#share-staff-directory .ent-staff-card').forEach(card => {
                if (card.style.display !== 'none') {
                    const cb = card.querySelector('.share-teacher-cb');
                    if (cb) cb.checked = true;
                }
            });
            syncShareRecipientsUI();
        });
    }
    if (btnClearTeachers) {
        btnClearTeachers.addEventListener('click', function () {
            document.querySelectorAll('.share-teacher-cb').forEach(cb => { cb.checked = false; });
            extraEmailSet.clear();
            shareExtraInput.value = '';
            shareEmailError.classList.add('d-none');
            syncShareRecipientsUI();
        });
    }

    document.getElementById('btn-add-extra-email').addEventListener('click', () => commitExtraEmailsFromInput(true));
    shareExtraInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ',') {
            e.preventDefault();
            commitExtraEmailsFromInput(true);
        }
    });

    shareNoteInput.addEventListener('input', function () {
        shareNoteCounter.textContent = `${this.value.length} / 2000`;
    });

    document.querySelectorAll('.ent-template-chip').forEach(chip => {
        chip.addEventListener('click', function () {
            if (!state.report) return;
            const { cohort, paper, kpis, question_analysis } = state.report;
            const weakQs = (question_analysis || []).filter(q => q.status_tier !== 'good').slice(0, 3);
            const weakText = weakQs.length > 0
                ? weakQs.map(q => `${q.q_label} (${q.topic_name}: ${q.success_rate}%)`).join(', ')
                : 'lower-scoring topics';

            let tpl = '';
            if (this.dataset.template === 'weak') {
                tpl = `Hi Team, please review the attached ${paper.title} Cohort Report for ${cohort.name}. Focus areas requiring targeted revision: ${weakText}.`;
            } else if (this.dataset.template === 'highlights') {
                tpl = `Hi Team, sharing the ${paper.title} results for ${cohort.name}: Cohort Average is ${kpis.avg_score}/${kpis.max_score} (${kpis.avg_percentage}%), Pass Rate is ${kpis.pass_rate}%, and Top Performer is ${kpis.highest_student_name}.`;
            } else {
                tpl = `Hi Team, ${kpis.failed_count} student(s) in ${cohort.name} scored below the ${kpis.pass_mark}-mark pass threshold on ${paper.title}. Let's schedule follow-up support sessions focusing on ${weakText}.`;
            }
            shareNoteInput.value = tpl;
            shareNoteCounter.textContent = `${tpl.length} / 2000`;
        });
    });

    btnShareTeachers.addEventListener('click', function () {
        if (!state.report) return;
        const { cohort, paper, kpis } = state.report;
        const safeCohort = (cohort.name || 'Cohort').replace(/[^A-Za-z0-9_-]/g, '_');
        const safePaper = (paper.title || 'Report').replace(/[^A-Za-z0-9_-]/g, '_');

        document.getElementById('share-modal-summary').innerHTML = `
            <div style="min-width: 0;">
                <div class="font-weight-bold mb-25" style="font-size:0.9rem;">${escapeHtml(cohort.display_label)} &bull; ${escapeHtml(paper.title)}</div>
                <div class="d-flex flex-wrap align-items-center font-small-2 text-muted" style="gap: 10px;">
                    <span>Subject: <strong>${escapeHtml(paper.subject_label)}</strong></span>
                    <span>Avg: <strong>${escapeHtml(kpis.avg_percentage)}%</strong></span>
                    <span>Pass Rate: <strong>${escapeHtml(kpis.pass_rate)}%</strong></span>
                    <span>Completion: <strong>${escapeHtml(kpis.completion_rate)}%</strong></span>
                </div>
            </div>
            <div class="ent-attach-chip">
                <i data-lucide="file-text" style="width:14px;height:14px;"></i>
                <span>Cohort_Report_${escapeHtml(safeCohort)}_${escapeHtml(safePaper)}.pdf</span>
            </div>
        `;

        document.querySelectorAll('.share-teacher-cb').forEach(cb => { cb.checked = false; });
        extraEmailSet.clear();
        if (shareTeacherSearch) {
            shareTeacherSearch.value = '';
            document.querySelectorAll('#share-staff-directory .ent-staff-card').forEach(c => { c.style.display = ''; });
        }
        shareExtraInput.value = '';
        shareEmailError.classList.add('d-none');
        shareNoteInput.value = '';
        shareNoteCounter.textContent = '0 / 2000';
        syncShareRecipientsUI();
        $('#shareTeachersModal').modal('show');
    });

    document.getElementById('shareTeachersForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const paperId = state.report?.paper?.id;
        const cohortId = state.filters?.cohort_id || 'all';
        const subjectId = state.filters?.subject_id || 'all';
        if (!paperId) return;

        if (!commitExtraEmailsFromInput(true)) {
            return;
        }

        const selectedTeacherEmails = Array.from(document.querySelectorAll('.share-teacher-cb:checked')).map(cb => cb.value);
        const extraEmails = Array.from(extraEmailSet).join(', ');

        if (selectedTeacherEmails.length === 0 && extraEmails === '') {
            shareEmailError.textContent = 'Please select at least one staff member or enter a valid email address.';
            shareEmailError.classList.remove('d-none');
            return;
        }

        const btn = document.getElementById('btn-send-teacher-share');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-50" role="status"></span><span>Sending Report...</span>';

        try {
            const res = await axios.post(ROUTES.shareTeachers, {
                cohort_id: cohortId,
                paper_id: paperId,
                subject_id: subjectId,
                teacher_emails: selectedTeacherEmails,
                email: extraEmails,
                custom_note: shareNoteInput.value.trim(),
            });
            $('#shareTeachersModal').modal('hide');
            Swal.fire({
                icon: 'success',
                title: 'Shared with Teachers!',
                text: res.data.message || 'Cohort report emailed successfully.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Sharing Failed',
                text: err.response?.data?.message || 'Unable to send cohort report email.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="feather icon-send"></i><span>Send Report + PDF</span>';
        }
    });

    renderAll();
});
</script>
@endpush

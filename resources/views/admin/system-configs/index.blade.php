@extends('layouts.app')
@section('title', 'System Configurations')

@push('styles')
<style>
    /* ==========================================================================
       SYSTEM CONFIGURATIONS HUB - LIGHT & DARK MODE COMPATIBLE
       ========================================================================== */
    .sc-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }

    @media (max-width: 1199.98px) {
        .sc-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .sc-summary-grid {
            grid-template-columns: 1fr;
        }
    }

    .sc-stat-card {
        background: var(--card-bg, #ffffff);
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: 14px;
        padding: 15px 16px;
        display: flex;
        align-items: center;
        gap: 13px;
        cursor: pointer;
        text-align: left;
        width: 100%;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }

    .sc-stat-card:hover {
        transform: translateY(-2px);
        border-color: var(--theme-primary-bright, #2477F9);
        box-shadow: 0 8px 20px rgba(36, 119, 249, 0.1);
    }

    .sc-stat-card.is-active {
        border-color: var(--theme-primary-bright, #2477F9);
        box-shadow: 0 0 0 3px rgba(36, 119, 249, 0.14);
    }

    .sc-stat-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sc-icon-blue { background: rgba(36, 119, 249, 0.12); color: #2477F9; }
    .sc-icon-teal { background: rgba(16, 185, 129, 0.12); color: #059669; }
    .sc-icon-amber { background: rgba(245, 158, 11, 0.14); color: #D97706; }
    .sc-icon-indigo { background: rgba(99, 102, 241, 0.12); color: #4F46E5; }

    .sc-stat-meta {
        flex: 1;
        min-width: 0;
    }

    .sc-stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 3px;
    }

    .sc-stat-label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--text-muted, #64748b);
    }

    .sc-stat-pill {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        white-space: nowrap;
    }

    .sc-pill-ready {
        background: rgba(16, 185, 129, 0.14);
        color: #059669;
    }

    .sc-pill-pending {
        background: rgba(245, 158, 11, 0.15);
        color: #B45309;
    }

    .sc-pill-info {
        background: rgba(36, 119, 249, 0.14);
        color: #1757C1;
    }

    .sc-stat-value {
        font-size: 0.92rem;
        font-weight: 700;
        color: var(--text-primary, #0a1b3f);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Two-column Workspace */
    .sc-workspace {
        display: grid;
        grid-template-columns: 270px minmax(0, 1fr);
        gap: 20px;
        align-items: start;
    }

    @media (max-width: 991.98px) {
        .sc-workspace {
            grid-template-columns: 1fr;
        }
    }

    /* Left Vertical Rail */
    .sc-nav-card {
        background: var(--card-bg, #ffffff);
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: 16px;
        padding: 12px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.035);
        position: sticky;
        top: 88px;
    }

    @media (max-width: 991.98px) {
        .sc-nav-card {
            position: static;
        }
        .sc-nav-list {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
    }

    @media (max-width: 575.98px) {
        .sc-nav-list {
            grid-template-columns: 1fr;
        }
    }

    .sc-nav-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .sc-nav-btn {
        display: flex;
        align-items: center;
        gap: 11px;
        width: 100%;
        padding: 11px 12px;
        border-radius: 11px;
        border: 1px solid transparent;
        background: transparent;
        color: var(--text-body, #334155);
        text-align: left;
        cursor: pointer;
        transition: all 0.16s ease;
    }

    .sc-nav-btn:hover {
        background: rgba(36, 119, 249, 0.06);
        color: var(--theme-primary, #063080);
    }

    .sc-nav-btn.active {
        background: linear-gradient(135deg, #063080 0%, #1757C1 100%);
        color: #ffffff;
        box-shadow: 0 6px 16px rgba(6, 48, 128, 0.22);
    }

    .sc-nav-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: rgba(148, 163, 184, 0.14);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: all 0.16s ease;
    }

    .sc-nav-btn.active .sc-nav-icon {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
    }

    .sc-nav-title {
        display: block;
        font-size: 0.88rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .sc-nav-sub {
        display: block;
        font-size: 0.72rem;
        opacity: 0.78;
        margin-top: 2px;
    }

    .sc-nav-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        margin-left: auto;
        flex-shrink: 0;
    }

    .sc-dot-ok { background: #10B981; }
    .sc-dot-warn { background: #F59E0B; }
    .sc-nav-btn.active .sc-nav-dot { box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.45); }

    /* Right Settings Panel */
    .sc-panel-card {
        background: var(--card-bg, #ffffff);
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: 16px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .sc-pane-header {
        padding: 20px 24px 16px;
        border-bottom: 1px solid var(--border-subtle, #edf2f7);
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }

    .sc-pane-title-wrap {
        display: flex;
        align-items: flex-start;
        gap: 13px;
        min-width: 0;
        flex: 1;
    }

    .sc-pane-heading {
        font-size: 1.1rem;
        font-weight: 800;
        color: var(--text-primary, #0a1b3f);
        margin: 0 0 3px;
    }

    .sc-pane-desc {
        font-size: 0.84rem;
        color: var(--text-muted, #64748b);
        margin: 0;
        line-height: 1.45;
    }

    .sc-pane-body {
        padding: 22px 24px;
    }

    @media (max-width: 575.98px) {
        .sc-pane-header,
        .sc-pane-body,
        .sc-panel-footer {
            padding-left: 16px !important;
            padding-right: 16px !important;
        }
    }

    /* Quick Preset Pills */
    .sc-preset-bar {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 18px;
        padding: 10px 14px;
        border-radius: 10px;
        background: var(--body-bg, #f8fafc);
        border: 1px solid var(--border-color, #e2e8f0);
    }

    .sc-preset-label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--text-muted, #64748b);
        margin-right: 4px;
    }

    .sc-preset-chip {
        border: 1px solid var(--border-color, #cbd5e1);
        background: var(--card-bg, #ffffff);
        color: var(--text-body, #334155);
        font-size: 0.76rem;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .sc-preset-chip:hover,
    .sc-preset-chip.is-selected {
        border-color: #2477F9;
        background: rgba(36, 119, 249, 0.12);
        color: #1757C1;
    }

    /* Field & Secret Input Styling */
    .sc-field-label {
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--text-primary, #1e293b);
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .sc-secret-wrap {
        position: relative;
    }

    .sc-secret-wrap .form-control {
        padding-right: 42px;
    }

    .sc-secret-toggle {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: var(--text-muted, #64748b);
        width: 30px;
        height: 30px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .sc-secret-toggle:hover {
        background: rgba(148, 163, 184, 0.15);
        color: var(--theme-primary-bright, #2477F9);
    }

    /* Inline Connection Test Button & Result Box */
    .btn-sc-test {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 15px;
        border-radius: 9px;
        font-size: 0.82rem;
        font-weight: 700;
        border: 1.5px solid #2477F9;
        background: rgba(36, 119, 249, 0.08);
        color: #1757C1;
        cursor: pointer;
        transition: all 0.16s ease;
        white-space: nowrap;
    }

    .btn-sc-test:hover:not(:disabled) {
        background: #2477F9;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(36, 119, 249, 0.25);
    }

    .btn-sc-test:disabled {
        opacity: 0.7;
        cursor: wait;
    }

    .sc-test-result {
        display: none;
        border-radius: 10px;
        padding: 12px 15px;
        margin-bottom: 18px;
        font-size: 0.85rem;
        align-items: flex-start;
        gap: 10px;
    }

    .sc-test-result.is-visible {
        display: flex;
    }

    .sc-test-result.is-success {
        background: #ECFDF5;
        border: 1px solid #A7F3D0;
        color: #065F46;
    }

    .sc-test-result.is-error {
        background: #FEF2F2;
        border: 1px solid #FECACA;
        color: #991B1B;
    }

    /* Upload Range Slider */
    .sc-range-slider {
        width: 100%;
        accent-color: #2477F9;
        cursor: pointer;
    }

    /* Sticky Action Footer */
    .sc-panel-footer {
        padding: 15px 24px;
        border-top: 1px solid var(--border-subtle, #edf2f7);
        background: var(--body-bg, #f8fafc);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .sc-dirty-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 700;
        background: rgba(16, 185, 129, 0.12);
        color: #059669;
    }

    .sc-dirty-badge.is-dirty {
        background: rgba(245, 158, 11, 0.16);
        color: #B45309;
    }

    .btn-sc-save {
        background: linear-gradient(135deg, #063080 0%, #2477F9 100%);
        border: none;
        color: #ffffff !important;
        padding: 10px 22px;
        border-radius: 10px;
        font-size: 0.88rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 14px rgba(36, 119, 249, 0.25);
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .btn-sc-save:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(36, 119, 249, 0.35);
    }

    /* Dark Mode Overrides */
    body.dark-layout .sc-pill-ready {
        background: rgba(16, 185, 129, 0.2);
        color: #6EE7B7;
    }
    body.dark-layout .sc-pill-pending {
        background: rgba(245, 158, 11, 0.2);
        color: #FCD34D;
    }
    body.dark-layout .sc-pill-info {
        background: rgba(36, 119, 249, 0.22);
        color: #93C5FD;
    }
    body.dark-layout .sc-nav-btn:hover {
        background: rgba(59, 130, 246, 0.12);
        color: #93C5FD;
    }
    body.dark-layout .sc-preset-chip:hover,
    body.dark-layout .sc-preset-chip.is-selected {
        background: rgba(36, 119, 249, 0.25);
        color: #93C5FD;
    }
    body.dark-layout .btn-sc-test {
        background: rgba(36, 119, 249, 0.18);
        color: #93C5FD;
        border-color: #3B82F6;
    }
    body.dark-layout .btn-sc-test:hover:not(:disabled) {
        background: #2477F9;
        color: #ffffff;
    }
    body.dark-layout .sc-test-result.is-success {
        background: rgba(16, 185, 129, 0.16);
        border-color: rgba(16, 185, 129, 0.35);
        color: #6EE7B7;
    }
    body.dark-layout .sc-test-result.is-error {
        background: rgba(239, 68, 68, 0.16);
        border-color: rgba(239, 68, 68, 0.35);
        color: #FCA5A5;
    }
    body.dark-layout .sc-dirty-badge {
        background: rgba(16, 185, 129, 0.18);
        color: #6EE7B7;
    }
    body.dark-layout .sc-dirty-badge.is-dirty {
        background: rgba(245, 158, 11, 0.2);
        color: #FCD34D;
    }
</style>
@endpush

@section('content')
@php
    $smtpHost = old('smtp_host', $configs['smtp_host']);
    $smtpPort = old('smtp_port', $configs['smtp_port']);
    $smtpEncryption = old('smtp_encryption', $configs['smtp_encryption']);
    $smtpUsername = old('smtp_username', $configs['smtp_username']);
    $smtpPassword = old('smtp_password', $configs['smtp_password']);
    $smtpFromAddress = old('smtp_from_address', $configs['smtp_from_address']);
    $smtpFromName = old('smtp_from_name', $configs['smtp_from_name']);

    $wasabiKey = old('wasabi_key', $configs['wasabi_key']);
    $wasabiSecret = old('wasabi_secret', $configs['wasabi_secret']);
    $wasabiBucket = old('wasabi_bucket', $configs['wasabi_bucket']);
    $wasabiRegion = old('wasabi_region', $configs['wasabi_region']);
    $wasabiEndpoint = old('wasabi_endpoint', $configs['wasabi_endpoint']);

    $s3Key = old('s3_key', $configs['s3_key']);
    $s3Secret = old('s3_secret', $configs['s3_secret']);
    $s3Bucket = old('s3_bucket', $configs['s3_bucket']);
    $s3Region = old('s3_region', $configs['s3_region']);

    $maxUploadSize = old('max_upload_size', $configs['max_upload_size']);

    $smtpConfigured = ! empty($configs['smtp_host']) && ! empty($configs['smtp_port']) && ! empty($configs['smtp_from_address']);
    $wasabiConfigured = ! empty($configs['wasabi_key']) && ! empty($configs['wasabi_secret']) && ! empty($configs['wasabi_bucket']) && ! empty($configs['wasabi_endpoint']);
    $s3Configured = ! empty($configs['s3_key']) && ! empty($configs['s3_secret']) && ! empty($configs['s3_bucket']) && ! empty($configs['s3_region']);

    $errorTab = 'smtp';
    if ($errors->hasAny(['wasabi_key', 'wasabi_secret', 'wasabi_bucket', 'wasabi_region', 'wasabi_endpoint'])) {
        $errorTab = 'wasabi';
    } elseif ($errors->hasAny(['s3_key', 's3_secret', 's3_bucket', 's3_region'])) {
        $errorTab = 's3';
    } elseif ($errors->hasAny(['max_upload_size', 'general_max_upload_size'])) {
        $errorTab = 'global';
    }
@endphp

<!-- BEGIN: Content-->
<div class="app-content content">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper">

        <!-- Page Header / Title & Breadcrumbs -->
        <div class="admin-page-header">
            <div class="admin-page-title-wrap">
                <div class="admin-title-row">
                    <h1 class="admin-page-heading">System Configurations</h1>
                    <nav class="admin-breadcrumbs" aria-label="Breadcrumb">
                        <a href="{{ route('admin.dashboard') }}">Home</a>
                        <span class="breadcrumb-sep">&raquo;</span>
                        <span>Settings</span>
                        <span class="breadcrumb-sep">&raquo;</span>
                        <span>System Configs</span>
                    </nav>
                </div>
                <p class="admin-page-subtitle">Manage outbound email delivery, cloud media storage integrations, and platform upload limits</p>
            </div>
            <div class="page-actions d-flex align-items-center" style="gap: 10px;">
                <button type="button" class="btn-sc-save" onclick="document.getElementById('scSaveSubmitBtn').click()">
                    <i data-lucide="save" style="width: 16px; height: 16px;"></i>
                    <span>Save All Settings</span>
                </button>
            </div>
        </div>

        <div class="content-body">
            @if(session('success'))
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

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 10px;">
                    <div class="alert-body">
                        <div class="font-weight-bold d-flex align-items-center mb-25" style="gap: 8px;">
                            <i data-lucide="alert-circle" style="width: 18px; height: 18px;"></i>
                            <span>Please review the highlighted configuration fields:</span>
                        </div>
                        <ul class="mb-0 pl-2">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <!-- Integration Status Summary Strip -->
            <div class="sc-summary-grid">
                <button type="button" class="sc-stat-card is-active" data-sc-tab-trigger="smtp">
                    <span class="sc-stat-icon sc-icon-blue">
                        <i data-lucide="mail" style="width: 20px; height: 20px;"></i>
                    </span>
                    <div class="sc-stat-meta">
                        <div class="sc-stat-top">
                            <span class="sc-stat-label">SMTP Mail</span>
                            <span class="sc-stat-pill {{ $smtpConfigured ? 'sc-pill-ready' : 'sc-pill-pending' }}">
                                {{ $smtpConfigured ? 'Configured' : 'Needs Setup' }}
                            </span>
                        </div>
                        <div class="sc-stat-value">{{ $configs['smtp_host'] ?: 'Not configured yet' }}</div>
                    </div>
                </button>

                <button type="button" class="sc-stat-card" data-sc-tab-trigger="wasabi">
                    <span class="sc-stat-icon sc-icon-teal">
                        <i data-lucide="cloud" style="width: 20px; height: 20px;"></i>
                    </span>
                    <div class="sc-stat-meta">
                        <div class="sc-stat-top">
                            <span class="sc-stat-label">Wasabi Storage</span>
                            <span class="sc-stat-pill {{ $wasabiConfigured ? 'sc-pill-ready' : 'sc-pill-pending' }}">
                                {{ $wasabiConfigured ? 'Configured' : 'Needs Setup' }}
                            </span>
                        </div>
                        <div class="sc-stat-value">{{ $configs['wasabi_bucket'] ?: 'No bucket configured' }}</div>
                    </div>
                </button>

                <button type="button" class="sc-stat-card" data-sc-tab-trigger="s3">
                    <span class="sc-stat-icon sc-icon-amber">
                        <i data-lucide="hard-drive" style="width: 20px; height: 20px;"></i>
                    </span>
                    <div class="sc-stat-meta">
                        <div class="sc-stat-top">
                            <span class="sc-stat-label">Amazon S3</span>
                            <span class="sc-stat-pill {{ $s3Configured ? 'sc-pill-ready' : 'sc-pill-pending' }}">
                                {{ $s3Configured ? 'Configured' : 'Needs Setup' }}
                            </span>
                        </div>
                        <div class="sc-stat-value">{{ $configs['s3_bucket'] ?: 'No bucket configured' }}</div>
                    </div>
                </button>

                <button type="button" class="sc-stat-card" data-sc-tab-trigger="global">
                    <span class="sc-stat-icon sc-icon-indigo">
                        <i data-lucide="sliders" style="width: 20px; height: 20px;"></i>
                    </span>
                    <div class="sc-stat-meta">
                        <div class="sc-stat-top">
                            <span class="sc-stat-label">Upload Limit</span>
                            <span class="sc-stat-pill sc-pill-info">Active</span>
                        </div>
                        <div class="sc-stat-value">
                            {{ number_format((int) ($configs['max_upload_size'] ?: 1024)) }} MB
                            ({{ number_format(((int) ($configs['max_upload_size'] ?: 1024)) / 1024, 2) }} GB)
                        </div>
                    </div>
                </button>
            </div>

            <!-- Main Two-Column Settings Workspace -->
            <div class="sc-workspace">
                <!-- Left Settings Navigation Rail -->
                <aside class="sc-nav-card" aria-label="Configuration sections">
                    <div class="sc-nav-list" id="configTabs" role="tablist">
                        <button type="button" class="sc-nav-btn active" id="smtp-tab" data-sc-tab="smtp" role="tab" aria-controls="smtp-pane" aria-selected="true">
                            <span class="sc-nav-icon">
                                <i data-lucide="mail" style="width: 17px; height: 17px;"></i>
                            </span>
                            <span style="min-width: 0;">
                                <span class="sc-nav-title">SMTP Mail</span>
                                <span class="sc-nav-sub">Email server &amp; sender</span>
                            </span>
                            <span class="sc-nav-dot {{ $smtpConfigured ? 'sc-dot-ok' : 'sc-dot-warn' }}" title="{{ $smtpConfigured ? 'Configured' : 'Incomplete' }}"></span>
                        </button>

                        <button type="button" class="sc-nav-btn" id="wasabi-tab" data-sc-tab="wasabi" role="tab" aria-controls="wasabi-pane" aria-selected="false">
                            <span class="sc-nav-icon">
                                <i data-lucide="cloud" style="width: 17px; height: 17px;"></i>
                            </span>
                            <span style="min-width: 0;">
                                <span class="sc-nav-title">Wasabi Cloud</span>
                                <span class="sc-nav-sub">S3-compatible storage</span>
                            </span>
                            <span class="sc-nav-dot {{ $wasabiConfigured ? 'sc-dot-ok' : 'sc-dot-warn' }}" title="{{ $wasabiConfigured ? 'Configured' : 'Incomplete' }}"></span>
                        </button>

                        <button type="button" class="sc-nav-btn" id="s3-tab" data-sc-tab="s3" role="tab" aria-controls="s3-pane" aria-selected="false">
                            <span class="sc-nav-icon">
                                <i data-lucide="server" style="width: 17px; height: 17px;"></i>
                            </span>
                            <span style="min-width: 0;">
                                <span class="sc-nav-title">Amazon S3</span>
                                <span class="sc-nav-sub">AWS bucket credentials</span>
                            </span>
                            <span class="sc-nav-dot {{ $s3Configured ? 'sc-dot-ok' : 'sc-dot-warn' }}" title="{{ $s3Configured ? 'Configured' : 'Incomplete' }}"></span>
                        </button>

                        <button type="button" class="sc-nav-btn" id="global-tab" data-sc-tab="global" role="tab" aria-controls="global-pane" aria-selected="false">
                            <span class="sc-nav-icon">
                                <i data-lucide="globe" style="width: 17px; height: 17px;"></i>
                            </span>
                            <span style="min-width: 0;">
                                <span class="sc-nav-title">Global Settings</span>
                                <span class="sc-nav-sub">Upload size &amp; defaults</span>
                            </span>
                            <span class="sc-nav-dot sc-dot-ok" title="Active"></span>
                        </button>
                    </div>
                </aside>

                <!-- Right Settings Form Panel -->
                <div class="sc-panel-card">
                    <form action="{{ route('admin.system-configs.update') }}" method="POST" id="configForm">
                        @csrf
                        <div class="tab-content">

                            <!-- 1. SMTP Configuration Pane -->
                            <div class="tab-pane active" id="smtp-pane" data-sc-pane="smtp" role="tabpanel" aria-labelledby="smtp-tab">
                                <div class="sc-pane-header">
                                    <div class="sc-pane-title-wrap">
                                        <span class="sc-stat-icon sc-icon-blue">
                                            <i data-lucide="mail" style="width: 20px; height: 20px;"></i>
                                        </span>
                                        <div>
                                            <h2 class="sc-pane-heading">SMTP Mail Delivery Settings</h2>
                                            <p class="sc-pane-desc">Configure outbound SMTP credentials for transactional notifications, password resets, and system alerts.</p>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-sc-test" id="btnTestSmtp">
                                        <i data-lucide="send" style="width: 15px; height: 15px;"></i>
                                        <span>Test SMTP Connection</span>
                                    </button>
                                </div>

                                <div class="sc-pane-body">
                                    <div id="smtpTestResult" class="sc-test-result" role="status" aria-live="polite"></div>

                                    <div class="sc-preset-bar">
                                        <span class="sc-preset-label">Quick Port &amp; Encryption:</span>
                                        <button type="button" class="sc-preset-chip" data-smtp-preset data-port="587" data-enc="tls">TLS &bull; Port 587 (Recommended)</button>
                                        <button type="button" class="sc-preset-chip" data-smtp-preset data-port="465" data-enc="ssl">SSL &bull; Port 465</button>
                                        <button type="button" class="sc-preset-chip" data-smtp-preset data-port="2525" data-enc="tls">Mailtrap &bull; Port 2525</button>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 col-12">
                                            <div class="form-group">
                                                <label for="smtp_host" class="sc-field-label">SMTP Host</label>
                                                <input type="text" id="smtp_host" name="smtp_host"
                                                    class="form-control @error('smtp_host') is-invalid @enderror"
                                                    placeholder="e.g. smtp.mailtrap.io or smtp.gmail.com"
                                                    value="{{ $smtpHost }}">
                                                @error('smtp_host') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6 col-12">
                                            <div class="form-group">
                                                <label for="smtp_port" class="sc-field-label">SMTP Port</label>
                                                <input type="number" id="smtp_port" name="smtp_port"
                                                    class="form-control @error('smtp_port') is-invalid @enderror"
                                                    placeholder="587" min="1" max="65535"
                                                    value="{{ $smtpPort }}">
                                                @error('smtp_port') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6 col-12">
                                            <div class="form-group">
                                                <label for="smtp_encryption" class="sc-field-label">Encryption</label>
                                                <select name="smtp_encryption" id="smtp_encryption" class="form-control">
                                                    <option value="" {{ $smtpEncryption == '' ? 'selected' : '' }}>None</option>
                                                    <option value="tls" {{ $smtpEncryption == 'tls' ? 'selected' : '' }}>TLS (STARTTLS)</option>
                                                    <option value="ssl" {{ $smtpEncryption == 'ssl' ? 'selected' : '' }}>SSL</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6 col-12">
                                            <div class="form-group">
                                                <label for="smtp_username" class="sc-field-label">SMTP Username</label>
                                                <input type="text" id="smtp_username" name="smtp_username"
                                                    class="form-control" autocomplete="off"
                                                    placeholder="user@domain.com"
                                                    value="{{ $smtpUsername }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6 col-12">
                                            <div class="form-group">
                                                <label for="smtp_password" class="sc-field-label">SMTP Password</label>
                                                <div class="sc-secret-wrap">
                                                    <input type="password" id="smtp_password" name="smtp_password"
                                                        class="form-control" autocomplete="new-password"
                                                        placeholder="••••••••••••"
                                                        value="{{ $smtpPassword }}">
                                                    <button type="button" class="sc-secret-toggle" data-toggle-secret="smtp_password" title="Show / Hide Password" aria-label="Show or hide SMTP password">
                                                        <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6 col-12">
                                            <div class="form-group mb-md-0">
                                                <label for="smtp_from_address" class="sc-field-label">Sender Email Address</label>
                                                <input type="email" id="smtp_from_address" name="smtp_from_address"
                                                    class="form-control @error('smtp_from_address') is-invalid @enderror"
                                                    placeholder="no-reply@yourdomain.com"
                                                    value="{{ $smtpFromAddress }}">
                                                @error('smtp_from_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                <small class="text-muted">Also used as the recipient address when running a connection test.</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6 col-12">
                                            <div class="form-group mb-0">
                                                <label for="smtp_from_name" class="sc-field-label">Sender Display Name</label>
                                                <input type="text" id="smtp_from_name" name="smtp_from_name"
                                                    class="form-control"
                                                    placeholder="Aspire Learners"
                                                    value="{{ $smtpFromName }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Wasabi Cloud Storage Pane -->
                            <div class="tab-pane" id="wasabi-pane" data-sc-pane="wasabi" role="tabpanel" aria-labelledby="wasabi-tab">
                                <div class="sc-pane-header">
                                    <div class="sc-pane-title-wrap">
                                        <span class="sc-stat-icon sc-icon-teal">
                                            <i data-lucide="cloud" style="width: 20px; height: 20px;"></i>
                                        </span>
                                        <div>
                                            <h2 class="sc-pane-heading">Wasabi Cloud Storage Settings</h2>
                                            <p class="sc-pane-desc">Configure Wasabi S3-compatible object storage credentials for hosting and streaming video lessons.</p>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-sc-test" id="btnTestWasabi">
                                        <i data-lucide="activity" style="width: 15px; height: 15px;"></i>
                                        <span>Test Wasabi Connection</span>
                                    </button>
                                </div>

                                <div class="sc-pane-body">
                                    <div id="wasabiTestResult" class="sc-test-result" role="status" aria-live="polite"></div>

                                    <div class="sc-preset-bar">
                                        <span class="sc-preset-label">Region Endpoints:</span>
                                        <button type="button" class="sc-preset-chip" data-wasabi-preset data-region="us-east-1" data-endpoint="https://s3.wasabisys.com">US East 1 (N. Virginia)</button>
                                        <button type="button" class="sc-preset-chip" data-wasabi-preset data-region="us-west-1" data-endpoint="https://s3.us-west-1.wasabisys.com">US West 1</button>
                                        <button type="button" class="sc-preset-chip" data-wasabi-preset data-region="eu-central-1" data-endpoint="https://s3.eu-central-1.wasabisys.com">EU Central 1</button>
                                        <button type="button" class="sc-preset-chip" data-wasabi-preset data-region="eu-west-2" data-endpoint="https://s3.eu-west-2.wasabisys.com">EU West 2 (London)</button>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 col-12">
                                            <div class="form-group">
                                                <label for="wasabi_key" class="sc-field-label">Wasabi Access Key</label>
                                                <input type="text" id="wasabi_key" name="wasabi_key"
                                                    class="form-control" autocomplete="off"
                                                    placeholder="Wasabi API Key ID"
                                                    value="{{ $wasabiKey }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6 col-12">
                                            <div class="form-group">
                                                <label for="wasabi_secret" class="sc-field-label">Wasabi Secret Key</label>
                                                <div class="sc-secret-wrap">
                                                    <input type="password" id="wasabi_secret" name="wasabi_secret"
                                                        class="form-control" autocomplete="new-password"
                                                        placeholder="Wasabi Secret Access Key"
                                                        value="{{ $wasabiSecret }}">
                                                    <button type="button" class="sc-secret-toggle" data-toggle-secret="wasabi_secret" title="Show / Hide Secret Key" aria-label="Show or hide Wasabi secret key">
                                                        <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-5 col-12">
                                            <div class="form-group mb-md-0">
                                                <label for="wasabi_bucket" class="sc-field-label">Bucket Name</label>
                                                <input type="text" id="wasabi_bucket" name="wasabi_bucket"
                                                    class="form-control @error('wasabi_bucket') is-invalid @enderror"
                                                    placeholder="lms-videos"
                                                    value="{{ $wasabiBucket }}">
                                                @error('wasabi_bucket') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-12">
                                            <div class="form-group mb-md-0">
                                                <label for="wasabi_region" class="sc-field-label">Region</label>
                                                <input type="text" id="wasabi_region" name="wasabi_region"
                                                    class="form-control @error('wasabi_region') is-invalid @enderror"
                                                    placeholder="us-east-1"
                                                    value="{{ $wasabiRegion }}">
                                                @error('wasabi_region') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-4 col-12">
                                            <div class="form-group mb-0">
                                                <label for="wasabi_endpoint" class="sc-field-label">S3 Endpoint URL</label>
                                                <input type="url" id="wasabi_endpoint" name="wasabi_endpoint"
                                                    class="form-control @error('wasabi_endpoint') is-invalid @enderror"
                                                    placeholder="https://s3.wasabisys.com"
                                                    value="{{ $wasabiEndpoint }}">
                                                @error('wasabi_endpoint') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Amazon S3 Pane -->
                            <div class="tab-pane" id="s3-pane" data-sc-pane="s3" role="tabpanel" aria-labelledby="s3-tab">
                                <div class="sc-pane-header">
                                    <div class="sc-pane-title-wrap">
                                        <span class="sc-stat-icon sc-icon-amber">
                                            <i data-lucide="server" style="width: 20px; height: 20px;"></i>
                                        </span>
                                        <div>
                                            <h2 class="sc-pane-heading">Amazon S3 Storage Settings</h2>
                                            <p class="sc-pane-desc">Configure AWS S3 bucket credentials for distributing course media assets and backups.</p>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-sc-test" id="btnTestS3">
                                        <i data-lucide="activity" style="width: 15px; height: 15px;"></i>
                                        <span>Test S3 Connection</span>
                                    </button>
                                </div>

                                <div class="sc-pane-body">
                                    <div id="s3TestResult" class="sc-test-result" role="status" aria-live="polite"></div>

                                    <div class="sc-preset-bar">
                                        <span class="sc-preset-label">Common AWS Regions:</span>
                                        @foreach(['us-east-1' => 'US East (us-east-1)', 'eu-west-2' => 'London (eu-west-2)', 'eu-central-1' => 'Frankfurt (eu-central-1)', 'ap-southeast-1' => 'Singapore (ap-southeast-1)'] as $regionCode => $regionName)
                                            <button type="button" class="sc-preset-chip" data-s3-region="{{ $regionCode }}">{{ $regionName }}</button>
                                        @endforeach
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 col-12">
                                            <div class="form-group">
                                                <label for="s3_key" class="sc-field-label">AWS Access Key ID</label>
                                                <input type="text" id="s3_key" name="s3_key"
                                                    class="form-control" autocomplete="off"
                                                    placeholder="AKIA..."
                                                    value="{{ $s3Key }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6 col-12">
                                            <div class="form-group">
                                                <label for="s3_secret" class="sc-field-label">AWS Secret Access Key</label>
                                                <div class="sc-secret-wrap">
                                                    <input type="password" id="s3_secret" name="s3_secret"
                                                        class="form-control" autocomplete="new-password"
                                                        placeholder="AWS Secret Access Key"
                                                        value="{{ $s3Secret }}">
                                                    <button type="button" class="sc-secret-toggle" data-toggle-secret="s3_secret" title="Show / Hide Secret Key" aria-label="Show or hide AWS secret key">
                                                        <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6 col-12">
                                            <div class="form-group mb-md-0">
                                                <label for="s3_bucket" class="sc-field-label">S3 Bucket Name</label>
                                                <input type="text" id="s3_bucket" name="s3_bucket"
                                                    class="form-control"
                                                    placeholder="lms-assets-bucket"
                                                    value="{{ $s3Bucket }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6 col-12">
                                            <div class="form-group mb-0">
                                                <label for="s3_region" class="sc-field-label">AWS Region</label>
                                                <input type="text" id="s3_region" name="s3_region"
                                                    class="form-control" list="awsRegionsList"
                                                    placeholder="us-east-1"
                                                    value="{{ $s3Region }}">
                                                <datalist id="awsRegionsList">
                                                    <option value="us-east-1">
                                                    <option value="us-west-2">
                                                    <option value="eu-west-2">
                                                    <option value="eu-central-1">
                                                    <option value="ap-south-1">
                                                    <option value="ap-southeast-1">
                                                </datalist>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Global Settings Pane -->
                            <div class="tab-pane" id="global-pane" data-sc-pane="global" role="tabpanel" aria-labelledby="global-tab">
                                <div class="sc-pane-header">
                                    <div class="sc-pane-title-wrap">
                                        <span class="sc-stat-icon sc-icon-indigo">
                                            <i data-lucide="globe" style="width: 20px; height: 20px;"></i>
                                        </span>
                                        <div>
                                            <h2 class="sc-pane-heading">Global Application Settings</h2>
                                            <p class="sc-pane-desc">Control site-wide chunked upload limits and global runtime defaults across the platform.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="sc-pane-body">
                                    <div class="sc-preset-bar">
                                        <span class="sc-preset-label">Quick Capacity Presets:</span>
                                        <button type="button" class="sc-preset-chip" data-upload-preset="256">256 MB</button>
                                        <button type="button" class="sc-preset-chip" data-upload-preset="512">512 MB</button>
                                        <button type="button" class="sc-preset-chip" data-upload-preset="1024">1 GB (1024 MB)</button>
                                        <button type="button" class="sc-preset-chip" data-upload-preset="2048">2 GB (2048 MB)</button>
                                        <button type="button" class="sc-preset-chip" data-upload-preset="5120">5 GB (5120 MB Max)</button>
                                    </div>

                                    <div class="row">
                                        <div class="col-lg-8 col-12">
                                            <div class="form-group mb-0">
                                                <div class="d-flex justify-content-between align-items-center mb-50">
                                                    <label for="max_upload_size" class="sc-field-label mb-0">Maximum Upload File Size (MB)</label>
                                                    <span class="badge badge-light-primary font-weight-bold" id="uploadSizeHumanLabel">
                                                        {{ number_format((int) ($maxUploadSize ?: 1024)) }} MB ({{ number_format(((int) ($maxUploadSize ?: 1024)) / 1024, 2) }} GB)
                                                    </span>
                                                </div>

                                                <input type="range" id="max_upload_size_range" class="sc-range-slider mb-1"
                                                    min="1" max="5120" step="1"
                                                    value="{{ min(5120, max(1, (int) ($maxUploadSize ?: 1024))) }}">

                                                <div class="input-group" style="max-width: 280px;">
                                                    <input type="number" id="max_upload_size" name="max_upload_size"
                                                        class="form-control @error('max_upload_size') is-invalid @enderror"
                                                        placeholder="1024" min="1" max="5120"
                                                        value="{{ $maxUploadSize }}">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text font-weight-bold">MB</span>
                                                    </div>
                                                </div>
                                                @error('max_upload_size') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                                <small class="text-muted d-block mt-50">
                                                    Allowed range: 1 MB to 5120 MB (5 GB). Used by the chunked video and media repository uploader.
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Bottom Save Bar -->
                        <div class="sc-panel-footer">
                            <span class="sc-dirty-badge" id="scDirtyBadge">
                                <i data-lucide="check-circle" style="width: 14px; height: 14px;"></i>
                                <span id="scDirtyText">All changes saved</span>
                            </span>

                            <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                                <button type="button" class="btn btn-outline-secondary btn-sm font-weight-bold d-none" id="scResetChangesBtn">
                                    <i data-lucide="rotate-ccw" style="width: 14px; height: 14px; vertical-align: middle;"></i>
                                    <span>Revert Unsaved</span>
                                </button>
                                <button type="submit" class="btn-sc-save" id="scSaveSubmitBtn">
                                    <i data-lucide="save" style="width: 16px; height: 16px;"></i>
                                    <span>Save Settings</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>
<!-- END: Content-->
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || document.querySelector('input[name="_token"]')?.value
            || '';

        const tabKeyStorage = 'admin_system_configs_active_tab';
        const hasValidationErrors = @json($errors->any());
        const serverErrorTab = @json($errorTab);

        function activateTab(tabName) {
            if (!tabName) return;

            document.querySelectorAll('[data-sc-tab]').forEach(btn => {
                const isTarget = btn.getAttribute('data-sc-tab') === tabName;
                btn.classList.toggle('active', isTarget);
                btn.setAttribute('aria-selected', isTarget ? 'true' : 'false');
            });

            document.querySelectorAll('[data-sc-pane]').forEach(pane => {
                const isTarget = pane.getAttribute('data-sc-pane') === tabName;
                pane.classList.toggle('active', isTarget);
            });

            document.querySelectorAll('[data-sc-tab-trigger]').forEach(card => {
                card.classList.toggle('is-active', card.getAttribute('data-sc-tab-trigger') === tabName);
            });

            try {
                sessionStorage.setItem(tabKeyStorage, tabName);
            } catch (e) {}
        }

        document.querySelectorAll('[data-sc-tab]').forEach(btn => {
            btn.addEventListener('click', () => activateTab(btn.getAttribute('data-sc-tab')));
        });

        document.querySelectorAll('[data-sc-tab-trigger]').forEach(card => {
            card.addEventListener('click', () => activateTab(card.getAttribute('data-sc-tab-trigger')));
        });

        let initialTab = 'smtp';
        if (hasValidationErrors) {
            initialTab = serverErrorTab;
        } else {
            const hashTab = window.location.hash ? window.location.hash.replace('#', '') : '';
            if (['smtp', 'wasabi', 's3', 'global'].includes(hashTab)) {
                initialTab = hashTab;
            } else {
                try {
                    const storedTab = sessionStorage.getItem(tabKeyStorage);
                    if (storedTab && ['smtp', 'wasabi', 's3', 'global'].includes(storedTab)) {
                        initialTab = storedTab;
                    }
                } catch (e) {}
            }
        }
        activateTab(initialTab);

        // Show / Hide Secret Keys & Passwords
        document.querySelectorAll('[data-toggle-secret]').forEach(btn => {
            btn.addEventListener('click', function () {
                const targetId = this.getAttribute('data-toggle-secret');
                const input = document.getElementById(targetId);
                if (!input) return;

                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                this.innerHTML = `<i data-lucide="${isPassword ? 'eye-off' : 'eye'}" style="width: 16px; height: 16px;"></i>`;
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons({ root: this });
                }
            });
        });

        // Dirty State Tracking
        const configForm = document.getElementById('configForm');
        const dirtyBadge = document.getElementById('scDirtyBadge');
        const dirtyText = document.getElementById('scDirtyText');
        const resetBtn = document.getElementById('scResetChangesBtn');
        const trackedInputs = Array.from(configForm.querySelectorAll('input:not([type="hidden"]):not([type="range"]), select'));
        const initialSnapshot = new Map(trackedInputs.map(el => [el.id || el.name, el.value]));

        function refreshDirtyState() {
            const isDirty = trackedInputs.some(el => el.value !== initialSnapshot.get(el.id || el.name));
            dirtyBadge.classList.toggle('is-dirty', isDirty);
            dirtyText.textContent = isDirty ? 'Unsaved changes pending' : 'All changes saved';
            resetBtn.classList.toggle('d-none', !isDirty);
        }

        trackedInputs.forEach(el => {
            el.addEventListener('input', refreshDirtyState);
            el.addEventListener('change', refreshDirtyState);
        });

        resetBtn.addEventListener('click', function () {
            trackedInputs.forEach(el => {
                const orig = initialSnapshot.get(el.id || el.name);
                if (orig !== undefined) {
                    el.value = orig;
                }
            });
            syncUploadSliderFromInput();
            refreshDirtyState();
        });

        // Quick Presets
        document.querySelectorAll('[data-smtp-preset]').forEach(chip => {
            chip.addEventListener('click', function () {
                document.getElementById('smtp_port').value = this.getAttribute('data-port');
                document.getElementById('smtp_encryption').value = this.getAttribute('data-enc');
                refreshDirtyState();
            });
        });

        document.querySelectorAll('[data-wasabi-preset]').forEach(chip => {
            chip.addEventListener('click', function () {
                document.getElementById('wasabi_region').value = this.getAttribute('data-region');
                document.getElementById('wasabi_endpoint').value = this.getAttribute('data-endpoint');
                refreshDirtyState();
            });
        });

        document.querySelectorAll('[data-s3-region]').forEach(chip => {
            chip.addEventListener('click', function () {
                document.getElementById('s3_region').value = this.getAttribute('data-s3-region');
                refreshDirtyState();
            });
        });

        // Upload Limit Slider & Presets Sync
        const uploadInput = document.getElementById('max_upload_size');
        const uploadRange = document.getElementById('max_upload_size_range');
        const uploadLabel = document.getElementById('uploadSizeHumanLabel');

        function updateUploadHumanLabel(mbValue) {
            const mb = Math.max(1, parseInt(mbValue || '1024', 10) || 1024);
            uploadLabel.textContent = `${mb.toLocaleString()} MB (${(mb / 1024).toFixed(2)} GB)`;
            document.querySelectorAll('[data-upload-preset]').forEach(chip => {
                chip.classList.toggle('is-selected', parseInt(chip.getAttribute('data-upload-preset'), 10) === mb);
            });
        }

        function syncUploadSliderFromInput() {
            const val = Math.min(5120, Math.max(1, parseInt(uploadInput.value || '1024', 10) || 1024));
            uploadRange.value = String(val);
            updateUploadHumanLabel(uploadInput.value);
        }

        uploadRange.addEventListener('input', function () {
            uploadInput.value = this.value;
            updateUploadHumanLabel(this.value);
            refreshDirtyState();
        });

        uploadInput.addEventListener('input', syncUploadSliderFromInput);

        document.querySelectorAll('[data-upload-preset]').forEach(chip => {
            chip.addEventListener('click', function () {
                const presetVal = this.getAttribute('data-upload-preset');
                uploadInput.value = presetVal;
                syncUploadSliderFromInput();
                refreshDirtyState();
            });
        });

        syncUploadSliderFromInput();

        // Shared Connection Test Helper
        function showTestBanner(containerId, isSuccess, message) {
            const box = document.getElementById(containerId);
            if (!box) return;
            box.className = `sc-test-result is-visible ${isSuccess ? 'is-success' : 'is-error'}`;
            const iconName = isSuccess ? 'check-circle' : 'alert-triangle';
            const titleText = isSuccess ? 'Connection Verified' : 'Connection Test Failed';
            const safeMessage = window.escapeHtml ? window.escapeHtml(message) : message;
            box.innerHTML = `
                <i data-lucide="${iconName}" style="width: 18px; height: 18px; flex-shrink: 0; margin-top: 2px;"></i>
                <div style="flex: 1;">
                    <div class="font-weight-bold">${titleText}</div>
                    <div>${safeMessage}</div>
                </div>
            `;
            if (typeof lucide !== 'undefined') {
                lucide.createIcons({ root: box });
            }
        }

        async function runConnectionTest({ button, resultBoxId, url, payload, emptyCheckMessage }) {
            if (emptyCheckMessage) {
                showTestBanner(resultBoxId, false, emptyCheckMessage);
                return;
            }

            const originalHtml = button.innerHTML;
            button.disabled = true;
            button.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>Testing...</span>`;

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await response.json().catch(() => ({}));
                if (response.ok && data.success) {
                    showTestBanner(resultBoxId, true, data.message || 'Connection test succeeded.');
                } else {
                    let errMsg = data.message || 'Connection test failed.';
                    if (data.errors && typeof data.errors === 'object') {
                        const firstErrorGroup = Object.values(data.errors)[0];
                        if (Array.isArray(firstErrorGroup) && firstErrorGroup.length > 0) {
                            errMsg = firstErrorGroup[0];
                        }
                    }
                    showTestBanner(resultBoxId, false, errMsg);
                }
            } catch (err) {
                showTestBanner(resultBoxId, false, err?.message || 'Network error while testing connection.');
            } finally {
                button.disabled = false;
                button.innerHTML = originalHtml;
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons({ root: button });
                }
            }
        }

        document.getElementById('btnTestSmtp').addEventListener('click', function () {
            const host = document.getElementById('smtp_host').value.trim();
            const port = document.getElementById('smtp_port').value.trim();
            const fromAddress = document.getElementById('smtp_from_address').value.trim();

            runConnectionTest({
                button: this,
                resultBoxId: 'smtpTestResult',
                url: '{{ route("admin.system-configs.test-smtp") }}',
                payload: {
                    host,
                    port,
                    username: document.getElementById('smtp_username').value,
                    password: document.getElementById('smtp_password').value,
                    encryption: document.getElementById('smtp_encryption').value,
                    from_address: fromAddress,
                    from_name: document.getElementById('smtp_from_name').value,
                },
                emptyCheckMessage: (!host || !port || !fromAddress)
                    ? 'Please fill in SMTP Host, Port, and Sender Email Address before running the test.'
                    : null
            });
        });

        document.getElementById('btnTestWasabi').addEventListener('click', function () {
            const key = document.getElementById('wasabi_key').value.trim();
            const secret = document.getElementById('wasabi_secret').value.trim();
            const region = document.getElementById('wasabi_region').value.trim();
            const bucket = document.getElementById('wasabi_bucket').value.trim();
            const endpoint = document.getElementById('wasabi_endpoint').value.trim();

            runConnectionTest({
                button: this,
                resultBoxId: 'wasabiTestResult',
                url: '{{ route("admin.system-configs.test-wasabi") }}',
                payload: { key, secret, region, bucket, endpoint },
                emptyCheckMessage: (!key || !secret || !bucket || !region || !endpoint)
                    ? 'Please fill in all Wasabi fields (Access Key, Secret Key, Bucket, Region, Endpoint) before testing.'
                    : null
            });
        });

        document.getElementById('btnTestS3').addEventListener('click', function () {
            const key = document.getElementById('s3_key').value.trim();
            const secret = document.getElementById('s3_secret').value.trim();
            const region = document.getElementById('s3_region').value.trim();
            const bucket = document.getElementById('s3_bucket').value.trim();

            runConnectionTest({
                button: this,
                resultBoxId: 's3TestResult',
                url: '{{ route("admin.system-configs.test-s3") }}',
                payload: { key, secret, region, bucket },
                emptyCheckMessage: (!key || !secret || !bucket || !region)
                    ? 'Please fill in AWS Access Key ID, Secret Access Key, Bucket Name, and Region before testing.'
                    : null
            });
        });
    });
</script>
@endpush

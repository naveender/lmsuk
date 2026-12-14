@php
    $previewAuthorName = auth()->user()?->name ?: 'System Administrator';
    $previewAuthorInitials = collect(explode(' ', trim($previewAuthorName)))
        ->filter()
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->take(2)
        ->implode('');
    $previewAuthorInitials = $previewAuthorInitials !== '' ? mb_strtoupper($previewAuthorInitials) : 'AD';
@endphp

@push('styles')
    <style>
        /* Enterprise Live Viewport Simulator Modal */
        .sim-modal-dialog {
            max-width: min(1080px, calc(100vw - 24px));
        }

        .sim-modal-content {
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid #1E293B;
            background-color: #0B1120;
            box-shadow: 0 28px 60px -12px rgba(2, 6, 23, 0.55);
            display: flex;
            flex-direction: column;
            max-height: 92vh;
        }

        .sim-studio-header {
            background: linear-gradient(180deg, #0F172A 0%, #0B1120 100%);
            border-bottom: 1px solid #1E293B;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .sim-studio-brand {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
        }

        .sim-studio-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, rgba(36, 119, 249, 0.25), rgba(59, 130, 246, 0.1));
            border: 1px solid rgba(59, 130, 246, 0.35);
            color: #60A5FA;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            flex-shrink: 0;
        }

        .sim-studio-title {
            color: #F8FAFC;
            font-size: 14.5px;
            font-weight: 700;
            margin: 0;
            line-height: 1.25;
            letter-spacing: -0.01em;
        }

        .sim-studio-sub {
            color: #94A3B8;
            font-size: 11.5px;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 2px;
        }

        .sim-status-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
        }

        .sim-status-chip.is-draft {
            background: rgba(245, 158, 11, 0.16);
            color: #FBBF24;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .sim-status-chip.is-live {
            background: rgba(16, 185, 129, 0.16);
            color: #34D399;
            border: 1px solid rgba(16, 185, 129, 0.32);
        }

        .sim-studio-controls {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Segmented Device Toggle Switch */
        .segmented-toggle {
            background: #162033;
            border-radius: 10px;
            padding: 3px;
            display: inline-flex;
            align-items: center;
            border: 1px solid #26334D;
            gap: 4px;
        }

        .segmented-toggle .btn {
            border-radius: 7px !important;
            border: none !important;
            padding: 6px 14px !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            color: #94A3B8 !important;
            background: transparent !important;
            transition: all 0.18s ease;
            box-shadow: none !important;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .segmented-toggle .btn:hover {
            color: #E2E8F0 !important;
        }

        .segmented-toggle .btn.active {
            background: #2477F9 !important;
            color: #FFFFFF !important;
            box-shadow: 0 2px 8px rgba(36, 119, 249, 0.38) !important;
        }

        .segmented-toggle .viewport-dim {
            font-size: 10.5px;
            opacity: 0.78;
            font-weight: 500;
        }

        /* Single Prominent Close Button in Header */
        .sim-close-btn {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            border: 1px solid #334155;
            background: #1E293B;
            color: #CBD5E1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            line-height: 1;
            cursor: pointer;
            transition: all 0.16s ease;
            flex-shrink: 0;
        }

        .sim-close-btn:hover {
            background: #EF4444;
            border-color: #EF4444;
            color: #FFFFFF;
        }

        .sim-close-btn:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.35);
        }

        /* Canvas Workspace */
        .sim-modal-body {
            background-color: #0F172A;
            overflow-y: auto;
            flex: 1;
            padding: 0;
        }

        .canvas-workspace {
            background-color: #0F172A;
            background-image: radial-gradient(rgba(148, 163, 184, 0.16) 1.1px, transparent 1.1px);
            background-size: 22px 22px;
            padding: 28px 24px;
            min-height: 520px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            width: 100%;
        }

        /* Desktop Web Portal Mockup */
        .browser-mockup {
            width: 100%;
            max-width: 860px;
            margin: 0 auto;
            background: #FFFFFF;
            border-radius: 12px;
            box-shadow: 0 24px 48px rgba(2, 6, 23, 0.45);
            overflow: hidden;
            border: 1px solid #1E293B;
        }

        .browser-header {
            background: #F1F5F9;
            height: 44px;
            padding: 0 16px;
            display: flex;
            align-items: center;
            border-bottom: 1px solid #E2E8F0;
            position: relative;
        }

        .browser-buttons {
            display: flex;
            gap: 6px;
            flex-shrink: 0;
        }

        .browser-button {
            width: 11px;
            height: 11px;
            border-radius: 50%;
            display: inline-block;
        }

        .browser-button.close { background: #FF5F56; }
        .browser-button.minimize { background: #FFBD2E; }
        .browser-button.maximize { background: #27C93F; }

        .browser-tabs {
            margin-left: 14px;
            display: flex;
            align-items: flex-end;
            height: 100%;
        }

        .browser-tab {
            background: #FFFFFF;
            padding: 6px 14px;
            border-radius: 7px 7px 0 0;
            font-size: 11px;
            font-weight: 600;
            color: #334155;
            border: 1px solid #E2E8F0;
            border-bottom: none;
            display: flex;
            align-items: center;
            gap: 6px;
            height: 31px;
            white-space: nowrap;
        }

        .browser-address-bar {
            flex: 1;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 7px;
            height: 28px;
            margin-left: 14px;
            padding: 0 12px;
            display: flex;
            align-items: center;
            font-size: 11px;
            color: #64748B;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .browser-address-bar i {
            font-size: 10px;
            margin-right: 6px;
            color: #10B981;
        }

        .browser-content {
            padding: 22px 26px 26px;
            background: #F8FAFC;
            min-height: 360px;
        }

        .portal-context-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid #E2E8F0;
        }

        .portal-context-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .portal-context-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            font-size: 11px;
            color: #475569;
        }

        .portal-meta-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 999px;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            font-weight: 600;
            color: #334155;
        }

        /* Announcement Card Inside Canvas */
        .preview-card {
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
            transition: all 0.25s ease;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            overflow: hidden;
        }

        .priority-high {
            border-left: 5px solid #EA5455;
        }

        .priority-medium {
            border-left: 5px solid #F59E0B;
        }

        .priority-low {
            border-left: 5px solid #64748B;
        }

        .preview-header-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
        }

        .preview-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #063080 0%, #2477F9 100%);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 13px;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(36, 119, 249, 0.24);
        }

        .preview-author-info {
            display: flex;
            flex-direction: column;
            text-align: left;
            min-width: 0;
        }

        .preview-author-name {
            font-size: 13px;
            font-weight: 700;
            color: #0F172A;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .preview-author-name i {
            font-size: 11px;
            color: #2563EB;
        }

        .preview-meta-date {
            font-size: 11px;
            color: #64748B;
        }

        .preview-badge-priority {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.03em;
            white-space: nowrap;
        }

        .preview-summary-callout {
            border-left: 4px solid #0284C7;
            background-color: #F0F9FF;
            color: #0C4A6E;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 14px;
            font-size: 0.9rem;
            font-style: italic;
            text-align: left;
        }

        /* Mobile Device Mockup */
        .iphone-mockup {
            width: 332px;
            height: 605px;
            margin: 0 auto;
            background: #090D16;
            border-radius: 44px;
            padding: 9px;
            box-shadow: 0 25px 50px rgba(2, 6, 23, 0.55), inset 0 0 2px 2px rgba(255, 255, 255, 0.08);
            position: relative;
            border: 4px solid #334155;
        }

        .iphone-inner {
            width: 100%;
            height: 100%;
            background: #F8FAFC;
            border-radius: 34px;
            overflow: hidden;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .iphone-dynamic-island {
            position: absolute;
            top: 9px;
            left: 50%;
            transform: translateX(-50%);
            width: 86px;
            height: 23px;
            background: #000000;
            border-radius: 14px;
            z-index: 20;
        }

        .iphone-status-bar {
            height: 36px;
            padding: 11px 22px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 11px;
            font-weight: 600;
            color: #0F172A;
            flex-shrink: 0;
        }

        .iphone-status-bar .status-right {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .iphone-nav-bar {
            height: 44px;
            background: #FFFFFF;
            border-bottom: 1px solid #E2E8F0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 14px;
            font-size: 12.5px;
            font-weight: 700;
            color: #0F172A;
            flex-shrink: 0;
        }

        .iphone-screen-content {
            flex: 1;
            padding: 14px 12px 24px;
            overflow-y: auto;
            scrollbar-width: none;
        }

        .iphone-screen-content::-webkit-scrollbar {
            display: none;
        }

        .iphone-home-indicator {
            position: absolute;
            bottom: 7px;
            left: 50%;
            transform: translateX(-50%);
            width: 105px;
            height: 4px;
            background: #0F172A;
            border-radius: 2px;
            opacity: 0.75;
        }

        /* Slim Informational Studio Telemetry Bar (No duplicate close button) */
        .sim-studio-footer {
            background: #0B1120;
            border-top: 1px solid #1E293B;
            padding: 9px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 11.5px;
            color: #94A3B8;
        }

        .sim-kbd-hint {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .sim-kbd {
            padding: 1px 6px;
            border-radius: 4px;
            background: #1E293B;
            border: 1px solid #334155;
            color: #E2E8F0;
            font-size: 10.5px;
            font-weight: 600;
        }

        @media (max-width: 767px) {
            .canvas-workspace {
                padding: 16px 12px;
            }
            .browser-tabs,
            .segmented-toggle .viewport-dim {
                display: none;
            }
            .browser-content {
                padding: 16px;
            }
        }
    </style>
@endpush

<!-- Live Viewport Simulator Modal (Single Close Button in Studio Header) -->
<div class="modal fade" id="previewModal" tabindex="-1" role="dialog" aria-labelledby="previewModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl sim-modal-dialog" role="document">
        <div class="modal-content sim-modal-content">
            <!-- Studio Header Bar -->
            <div class="sim-studio-header">
                <div class="sim-studio-brand">
                    <div class="sim-studio-icon">
                        <i class="feather icon-monitor"></i>
                    </div>
                    <div style="min-width: 0;">
                        <h5 class="sim-studio-title" id="previewModalTitle">Live Viewport Simulator</h5>
                        <div class="sim-studio-sub">
                            <span class="sim-status-chip is-draft" id="simStatusChip">Draft Preview</span>
                            <span id="simAudienceChip" class="text-truncate" style="max-width: 240px;">No target audience selected</span>
                        </div>
                    </div>
                </div>

                <div class="sim-studio-controls">
                    <div class="segmented-toggle" role="group" aria-label="Simulator viewport switcher">
                        <button type="button" class="btn active" id="viewport-desktop">
                            <i class="feather icon-monitor"></i>
                            <span>Desktop</span>
                            <span class="viewport-dim">1280px</span>
                        </button>
                        <button type="button" class="btn" id="viewport-mobile">
                            <i class="feather icon-smartphone"></i>
                            <span>Mobile</span>
                            <span class="viewport-dim">390px</span>
                        </button>
                    </div>

                    <button type="button"
                        class="sim-close-btn"
                        id="previewModalCloseBtn"
                        data-dismiss="modal"
                        aria-label="Close Live Viewport Simulator"
                        title="Close preview (Esc)">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>

            <!-- Canvas Workspace -->
            <div class="modal-body sim-modal-body">
                <div class="canvas-workspace">
                    <!-- Viewport: Desktop Canvas -->
                    <div id="desktop-canvas" class="w-100" style="display: block;">
                        <div class="browser-mockup">
                            <div class="browser-header">
                                <div class="browser-buttons" aria-hidden="true">
                                    <span class="browser-button close"></span>
                                    <span class="browser-button minimize"></span>
                                    <span class="browser-button maximize"></span>
                                </div>
                                <div class="browser-tabs">
                                    <div class="browser-tab">
                                        <i class="feather icon-bell text-primary"></i>
                                        <span>Notice Board &bull; LMS Portal</span>
                                    </div>
                                </div>
                                <div class="browser-address-bar">
                                    <i class="feather icon-lock"></i>
                                    <span>{{ url('/student/announcements') }}</span>
                                </div>
                            </div>

                            <div class="browser-content">
                                <div class="portal-context-bar">
                                    <span class="portal-context-title">
                                        <i class="feather icon-bell text-primary"></i>
                                        <span>Recipient Notice Feed</span>
                                    </span>
                                    <div class="portal-context-meta">
                                        <span class="portal-meta-chip" id="preview-schedule-chip">
                                            <i class="feather icon-clock text-primary"></i>
                                            <span id="preview-schedule-text">Immediate Release</span>
                                        </span>
                                        <span class="portal-meta-chip" id="preview-type-chip">Text Notice</span>
                                    </div>
                                </div>

                                <div class="card preview-card priority-medium" id="desktop-preview-card" style="margin-bottom: 0;">
                                    <div class="card-body">
                                        <div class="preview-header-profile">
                                            <div class="preview-avatar">{{ $previewAuthorInitials }}</div>
                                            <div class="preview-author-info">
                                                <span class="preview-author-name">
                                                    {{ $previewAuthorName }}
                                                    <i class="feather icon-check-circle" title="Verified Staff"></i>
                                                </span>
                                                <span class="preview-meta-date">
                                                    <i class="feather icon-calendar mr-25"></i>Just now
                                                </span>
                                            </div>
                                            <div class="ml-auto d-flex align-items-center flex-wrap" style="gap: 8px;">
                                                <span class="badge badge-pill badge-light-success font-weight-bold" style="font-size: 10.5px;">
                                                    Unread
                                                </span>
                                                <span class="preview-badge-priority bg-light-warning text-warning" id="preview-priority-badge">
                                                    MEDIUM PRIORITY
                                                </span>
                                            </div>
                                        </div>

                                        <h3 id="preview-title" class="font-weight-bold text-dark mb-1" style="font-size: 1.4rem; text-align: left;">
                                            Announcement Title
                                        </h3>

                                        <div id="preview-desc-container" class="preview-summary-callout" style="display: none;">
                                            <p class="mb-0" id="preview-desc"></p>
                                        </div>

                                        <div id="preview-content" class="text-secondary mb-1" style="white-space: pre-wrap; font-size: 0.98rem; line-height: 1.65; text-align: left;">
                                            Content
                                        </div>

                                        <div id="preview-media-container" class="mt-2 text-center" style="display: none;">
                                            <div class="border rounded p-2 bg-light d-flex align-items-center justify-content-center">
                                                <div id="preview-image-box" style="display: none;" class="w-100">
                                                    <img src="" id="preview-img" class="img-fluid rounded" style="max-height: 260px; object-fit: contain;" alt="Announcement Media Preview">
                                                </div>
                                                <div id="preview-pdf-box" style="display: none;" class="w-100">
                                                    <div class="d-flex align-items-center p-1 border rounded bg-white">
                                                        <i class="feather icon-file-text font-large-1 text-danger mr-75"></i>
                                                        <div style="flex: 1; min-width: 0; text-align: left;">
                                                            <div id="preview-pdf-name" class="font-weight-bold text-dark text-truncate" style="font-size: 0.9rem;">
                                                                document.pdf
                                                            </div>
                                                            <small class="text-muted">PDF Document Attachment</small>
                                                        </div>
                                                        <span class="badge badge-light-primary font-small-1 ml-1">View / Download</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Viewport: Mobile Canvas -->
                    <div id="mobile-canvas" style="display: none;">
                        <div class="iphone-mockup">
                            <div class="iphone-dynamic-island"></div>
                            <div class="iphone-inner">
                                <div class="iphone-status-bar">
                                    <span>9:41</span>
                                    <div class="status-right">
                                        <i class="feather icon-wifi"></i>
                                        <i class="feather icon-battery"></i>
                                    </div>
                                </div>
                                <div class="iphone-nav-bar">
                                    <i class="feather icon-chevron-left text-primary"></i>
                                    <span>Notice Details</span>
                                    <i class="feather icon-more-horizontal text-secondary"></i>
                                </div>
                                <div class="iphone-screen-content">
                                    <div class="card preview-card priority-medium" id="mobile-preview-card" style="margin-bottom: 0;">
                                        <div class="card-body p-1">
                                            <div class="preview-header-profile mb-1">
                                                <div class="preview-avatar" style="width: 32px; height: 32px; font-size: 11px;">
                                                    {{ $previewAuthorInitials }}
                                                </div>
                                                <div class="preview-author-info">
                                                    <span class="preview-author-name" style="font-size: 11.5px;">
                                                        {{ \Illuminate\Support\Str::limit($previewAuthorName, 16) }}
                                                        <i class="feather icon-check-circle" style="font-size: 9px;"></i>
                                                    </span>
                                                    <span class="preview-meta-date" style="font-size: 9.5px;">Just now</span>
                                                </div>
                                                <div class="ml-auto">
                                                    <span class="preview-badge-priority bg-light-warning text-warning" id="m-preview-priority-badge" style="font-size: 8.5px; padding: 2px 7px;">
                                                        MEDIUM
                                                    </span>
                                                </div>
                                            </div>

                                            <h4 id="m-preview-title" class="font-weight-bold text-dark mb-75 font-medium-1" style="text-align: left;">
                                                Title
                                            </h4>

                                            <div id="m-preview-desc-container" class="preview-summary-callout py-50 px-75 mb-1" style="display: none; font-size: 0.78rem;">
                                                <p class="mb-0" id="m-preview-desc"></p>
                                            </div>

                                            <div id="m-preview-content" class="text-secondary mb-1" style="white-space: pre-wrap; font-size: 0.85rem; line-height: 1.45; text-align: left;">
                                                Content
                                            </div>

                                            <div id="m-preview-media-container" class="mt-1 text-center" style="display: none;">
                                                <div class="border rounded p-50 bg-light d-flex align-items-center justify-content-center">
                                                    <div id="m-preview-image-box" style="display: none;" class="w-100">
                                                        <img src="" id="m-preview-img" class="img-fluid rounded" style="max-height: 160px; object-fit: contain;" alt="Mobile Media Preview">
                                                    </div>
                                                    <div id="m-preview-pdf-box" style="display: none;" class="w-100">
                                                        <div class="d-flex align-items-center p-50 border rounded bg-white">
                                                            <i class="feather icon-file-text font-medium-3 text-danger mr-50"></i>
                                                            <div style="flex: 1; min-width: 0; text-align: left;">
                                                                <div id="m-preview-pdf-name" class="font-weight-bold text-dark text-truncate" style="font-size: 0.75rem;">
                                                                    document.pdf
                                                                </div>
                                                                <small class="text-muted" style="font-size: 0.65rem;">PDF Document</small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="iphone-home-indicator"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slim Telemetry Footer (Informational only — no duplicate close button) -->
            <div class="sim-studio-footer">
                <span id="simFooterViewport">Viewport: Desktop Web (1280px Canvas)</span>
                <span class="sim-kbd-hint">Press <kbd class="sim-kbd">Esc</kbd> to exit preview</span>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const desktopBtn = document.getElementById('viewport-desktop');
            const mobileBtn = document.getElementById('viewport-mobile');
            const desktopCanvas = document.getElementById('desktop-canvas');
            const mobileCanvas = document.getElementById('mobile-canvas');
            const footerViewport = document.getElementById('simFooterViewport');
            const previewBtn = document.getElementById('preview-btn');

            if (desktopBtn && mobileBtn) {
                desktopBtn.addEventListener('click', function () {
                    desktopBtn.classList.add('active');
                    mobileBtn.classList.remove('active');
                    desktopCanvas.style.display = 'block';
                    mobileCanvas.style.display = 'none';
                    if (footerViewport) {
                        footerViewport.textContent = 'Viewport: Desktop Web (1280px Canvas)';
                    }
                });

                mobileBtn.addEventListener('click', function () {
                    mobileBtn.classList.add('active');
                    desktopBtn.classList.remove('active');
                    desktopCanvas.style.display = 'none';
                    mobileCanvas.style.display = 'block';
                    if (footerViewport) {
                        footerViewport.textContent = 'Viewport: Mobile iOS (390 × 844)';
                    }
                });
            }

            function summarizeTargets() {
                const groups = [];
                if (document.getElementById('target_all_active_students')?.checked) groups.push('Active Students');
                if (document.getElementById('target_all_tutors')?.checked) groups.push('All Tutors');

                const classCount = (typeof $ !== 'undefined' && $('#target_classes').length) ? ($('#target_classes').val() || []).length : 0;
                const ygCount = (typeof $ !== 'undefined' && $('#target_year_groups').length) ? ($('#target_year_groups').val() || []).length : 0;
                const userCount = (typeof $ !== 'undefined' && $('#target_users').length) ? ($('#target_users').val() || []).length : 0;

                if (classCount > 0) groups.push(classCount + (classCount === 1 ? ' Class' : ' Classes'));
                if (ygCount > 0) groups.push(ygCount + (ygCount === 1 ? ' Year Group' : ' Year Groups'));
                if (userCount > 0) groups.push(userCount + (userCount === 1 ? ' Individual' : ' Individuals'));

                return groups.length ? 'Audience: ' + groups.join(', ') : 'No target audience selected';
            }

            function summarizeSchedule() {
                const showFrom = document.getElementById('show_from')?.value;
                const expiresAt = document.getElementById('expires_at')?.value;
                if (!showFrom && !expiresAt) return 'Immediate Release';

                const fmt = (v) => {
                    const d = new Date(v);
                    return isNaN(d.getTime()) ? v : d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short' });
                };

                if (showFrom && expiresAt) return fmt(showFrom) + ' → ' + fmt(expiresAt);
                if (showFrom) return 'From ' + fmt(showFrom);
                return 'Until ' + fmt(expiresAt);
            }

            if (previewBtn) {
                previewBtn.addEventListener('click', function () {
                    const title = document.getElementById('title').value || 'Announcement Title';
                    const type = document.getElementById('type').value;
                    const priority = document.getElementById('priority').value;
                    const content = document.getElementById('content').value || '';
                    const description = document.getElementById('description').value || '';
                    const mediaInput = document.getElementById('media');
                    const isDraft = document.getElementById('is_draft')?.checked ?? false;

                    // Studio metadata chips
                    const statusChip = document.getElementById('simStatusChip');
                    if (statusChip) {
                        statusChip.className = 'sim-status-chip ' + (isDraft ? 'is-draft' : 'is-live');
                        statusChip.textContent = isDraft ? 'Draft Preview' : 'Publishing Live';
                    }

                    const audienceChip = document.getElementById('simAudienceChip');
                    if (audienceChip) {
                        audienceChip.textContent = summarizeTargets();
                    }

                    const scheduleText = document.getElementById('preview-schedule-text');
                    if (scheduleText) {
                        scheduleText.textContent = summarizeSchedule();
                    }

                    const typeChip = document.getElementById('preview-type-chip');
                    if (typeChip) {
                        const typeLabels = { '1': 'Text Notice', '2': 'Media Notice', '3': 'Text & Media' };
                        typeChip.textContent = typeLabels[String(type)] || 'Notice';
                    }

                    // Title & Priority Badges
                    document.getElementById('preview-title').textContent = title;
                    document.getElementById('m-preview-title').textContent = title;

                    const badge = document.getElementById('preview-priority-badge');
                    const mBadge = document.getElementById('m-preview-priority-badge');
                    badge.textContent = priority.toUpperCase() + ' PRIORITY';
                    mBadge.textContent = priority.toUpperCase();

                    badge.className = 'preview-badge-priority ';
                    mBadge.className = 'preview-badge-priority ';
                    if (priority === 'high') {
                        badge.classList.add('bg-light-danger', 'text-danger');
                        mBadge.classList.add('bg-light-danger', 'text-danger');
                    } else if (priority === 'medium') {
                        badge.classList.add('bg-light-warning', 'text-warning');
                        mBadge.classList.add('bg-light-warning', 'text-warning');
                    } else {
                        badge.classList.add('bg-light-secondary', 'text-secondary');
                        mBadge.classList.add('bg-light-secondary', 'text-secondary');
                    }

                    // Priority Card Borders
                    const card = document.getElementById('desktop-preview-card');
                    const mCard = document.getElementById('mobile-preview-card');
                    card.className = 'card preview-card priority-' + priority;
                    mCard.className = 'card preview-card priority-' + priority;

                    // Content display
                    const contentDiv = document.getElementById('preview-content');
                    const mContentDiv = document.getElementById('m-preview-content');
                    if (type == 1 || type == 3) {
                        contentDiv.textContent = content || 'Announcement content will appear here.';
                        mContentDiv.textContent = content || 'Announcement content will appear here.';
                        contentDiv.style.display = 'block';
                        mContentDiv.style.display = 'block';
                    } else {
                        contentDiv.style.display = 'none';
                        mContentDiv.style.display = 'none';
                    }

                    // Summary description display
                    const descContainer = document.getElementById('preview-desc-container');
                    const mDescContainer = document.getElementById('m-preview-desc-container');
                    if (type == 3 && description) {
                        document.getElementById('preview-desc').textContent = description;
                        document.getElementById('m-preview-desc').textContent = description;
                        descContainer.style.display = 'block';
                        mDescContainer.style.display = 'block';
                    } else {
                        descContainer.style.display = 'none';
                        mDescContainer.style.display = 'none';
                    }

                    // Media display
                    const mediaContainer = document.getElementById('preview-media-container');
                    const mMediaContainer = document.getElementById('m-preview-media-container');
                    const imgBox = document.getElementById('preview-image-box');
                    const mImgBox = document.getElementById('m-preview-image-box');
                    const pdfBox = document.getElementById('preview-pdf-box');
                    const mPdfBox = document.getElementById('m-preview-pdf-box');

                    mediaContainer.style.display = 'none';
                    mMediaContainer.style.display = 'none';
                    imgBox.style.display = 'none';
                    mImgBox.style.display = 'none';
                    pdfBox.style.display = 'none';
                    mPdfBox.style.display = 'none';

                    if (type == 2 || type == 3) {
                        if (mediaInput && mediaInput.files && mediaInput.files[0]) {
                            const file = mediaInput.files[0];
                            mediaContainer.style.display = 'block';
                            mMediaContainer.style.display = 'block';

                            if (file.type.match('image.*')) {
                                const reader = new FileReader();
                                reader.onload = function (e) {
                                    document.getElementById('preview-img').src = e.target.result;
                                    document.getElementById('m-preview-img').src = e.target.result;
                                    imgBox.style.display = 'block';
                                    mImgBox.style.display = 'block';
                                };
                                reader.readAsDataURL(file);
                            } else if (file.type === 'application/pdf') {
                                document.getElementById('preview-pdf-name').textContent = file.name;
                                document.getElementById('m-preview-pdf-name').textContent = file.name;
                                pdfBox.style.display = 'block';
                                mPdfBox.style.display = 'block';
                            }
                        } else {
                            const curMedia = document.getElementById('current-media-link');
                            if (curMedia) {
                                mediaContainer.style.display = 'block';
                                mMediaContainer.style.display = 'block';
                                const url = curMedia.href;
                                const filename = curMedia.dataset.filename || 'attachment';
                                if (url.match(/\.(jpeg|jpg|gif|png|webp)(\?.*)?$/i)) {
                                    document.getElementById('preview-img').src = url;
                                    document.getElementById('m-preview-img').src = url;
                                    imgBox.style.display = 'block';
                                    mImgBox.style.display = 'block';
                                } else {
                                    document.getElementById('preview-pdf-name').textContent = filename;
                                    document.getElementById('m-preview-pdf-name').textContent = filename;
                                    pdfBox.style.display = 'block';
                                    mPdfBox.style.display = 'block';
                                }
                            }
                        }
                    }

                    $('#previewModal').modal('show');
                });
            }
        });
    </script>
@endpush

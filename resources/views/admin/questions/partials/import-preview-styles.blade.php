<style>
    /* Premium modern gradients and styling */
    .import-card {
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
        border: 1px solid #e2e8f0;
        transition: all 0.25s ease;
        background: #ffffff;
    }

    .dark-layout .import-card {
        background: #1e293b;
        border-color: #334155;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.28);
    }

    .dropzone-container {
        border: 2px dashed #2477F9;
        border-radius: 12px;
        background: rgba(36, 119, 249, 0.03);
        padding: 40px 20px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .dropzone-container:hover, .dropzone-container.dragover {
        background: rgba(36, 119, 249, 0.09);
        border-color: #1757C1;
        transform: translateY(-2px);
    }

    .dropzone-icon {
        font-size: 3.5rem;
        color: #2477F9;
        margin-bottom: 15px;
        transition: all 0.3s ease;
        display: inline-block;
    }

    .dropzone-container:hover .dropzone-icon {
        transform: scale(1.1) translateY(-5px);
        color: #1757C1;
    }

    /* Glowing Progress Bar */
    .progress-wrapper {
        position: relative;
        margin: 25px 0;
    }

    .progress-bar-container {
        height: 18px;
        width: 100%;
        background-color: #f1f3f9;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
        position: relative;
    }

    .dark-layout .progress-bar-container {
        background-color: #0f172a;
    }

    .progress-bar-fill {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, #063080 0%, #2477F9 50%, #8b5cf6 100%);
        background-size: 200% 200%;
        animation: gradient-shift 3s ease infinite;
        border-radius: 20px;
        transition: width 0.4s cubic-bezier(0.1, 0.8, 0.1, 1);
        box-shadow: 0 0 10px rgba(36, 119, 249, 0.45);
    }

    @keyframes gradient-shift {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    .pulse-glow {
        animation: glow-pulse 1.8s infinite ease-in-out;
    }

    @keyframes glow-pulse {
        0% { box-shadow: 0 0 0 0 rgba(36, 119, 249, 0.4); }
        70% { box-shadow: 0 0 0 10px rgba(36, 119, 249, 0); }
        100% { box-shadow: 0 0 0 0 rgba(36, 119, 249, 0); }
    }

    /* Log card styling */
    .log-container {
        max-height: 350px;
        overflow-y: auto;
        border-radius: 8px;
        font-family: 'Consolas', 'Monaco', monospace;
        font-size: 0.9rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }

    .dark-layout .log-container {
        background: #0f172a;
        border-color: #334155;
    }

    .log-row {
        padding: 8px 15px;
        border-bottom: 1px solid rgba(0,0,0,0.05);
        display: flex;
        align-items: flex-start;
    }

    .dark-layout .log-row {
        border-bottom-color: rgba(255,255,255,0.06);
    }

    .log-row:last-child {
        border-bottom: none;
    }

    .log-badge {
        font-size: 0.75rem;
        padding: 2px 6px;
        border-radius: 4px;
        font-weight: bold;
        margin-right: 12px;
        text-transform: uppercase;
        flex-shrink: 0;
        margin-top: 2px;
    }

    .log-error {
        background: rgba(234, 84, 85, 0.14);
        color: #ea5455;
    }

    .log-warning {
        background: rgba(255, 159, 67, 0.16);
        color: #ff9f43;
    }

    .info-badge {
        font-size: 0.8rem;
        padding: 3px 8px;
        border-radius: 20px;
    }

    /* ======================================================================
       PRE-IMPORT PREVIEW & INLINE EDITOR STUDIO
       ====================================================================== */
    .imp-studio-bar {
        background: linear-gradient(135deg, #063080 0%, #1757c1 100%);
        color: #ffffff;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 16px;
        box-shadow: 0 10px 26px rgba(6, 48, 128, 0.18);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }

    .imp-studio-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: #ffffff;
        margin: 0;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .imp-format-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: #ffffff;
    }

    .imp-studio-sub {
        color: rgba(226, 232, 240, 0.9);
        font-size: 0.82rem;
        margin-top: 4px;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .imp-stat-strip {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .imp-stat-chip {
        background: rgba(4, 23, 56, 0.42);
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 10px;
        padding: 6px 11px;
        font-size: 0.78rem;
        color: #e2e8f0;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .imp-stat-chip:hover {
        background: rgba(255, 255, 255, 0.16);
        color: #ffffff;
    }

    .imp-stat-chip strong {
        color: #ffffff;
        font-size: 0.9rem;
    }

    .imp-stat-chip.is-error {
        background: rgba(239, 68, 68, 0.25);
        border-color: rgba(252, 165, 165, 0.45);
    }

    .imp-stat-chip.is-warning {
        background: rgba(245, 158, 11, 0.25);
        border-color: rgba(253, 230, 138, 0.45);
    }

    .imp-stat-chip.is-success {
        background: rgba(16, 185, 129, 0.25);
        border-color: rgba(110, 231, 183, 0.45);
    }

    .imp-toolbar-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .imp-btn-ghost {
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: #ffffff !important;
        font-weight: 600;
        border-radius: 9px;
        padding: 8px 14px;
        font-size: 0.84rem;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .imp-btn-ghost:hover {
        background: rgba(255, 255, 255, 0.24);
    }

    .imp-btn-start {
        background: #10b981;
        border: 1px solid #059669;
        color: #ffffff !important;
        font-weight: 700;
        border-radius: 9px;
        padding: 9px 18px;
        font-size: 0.88rem;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
    }

    .imp-btn-start:hover:not(:disabled) {
        background: #059669;
        transform: translateY(-1px);
    }

    .imp-btn-start:disabled {
        opacity: 0.55;
        cursor: not-allowed;
        box-shadow: none;
    }

    /* Controls & Filters Bar */
    .imp-controls-card {
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        padding: 14px 18px;
        margin-bottom: 16px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }

    .dark-layout .imp-controls-card {
        background: #1e293b;
        border-color: #334155;
    }

    .imp-segmented {
        display: inline-flex;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 3px;
        gap: 2px;
    }

    .dark-layout .imp-segmented {
        background: #0f172a;
        border-color: #334155;
    }

    .imp-seg-btn {
        border: none;
        background: transparent;
        color: #475569;
        font-size: 0.79rem;
        font-weight: 600;
        padding: 5px 11px;
        border-radius: 7px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.15s ease;
    }

    .dark-layout .imp-seg-btn {
        color: #94a3b8;
    }

    .imp-seg-btn.is-active {
        background: #ffffff;
        color: #063080;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.12);
    }

    .dark-layout .imp-seg-btn.is-active {
        background: #2477F9;
        color: #ffffff;
    }

    .imp-filter-pills {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    .imp-filter-pill {
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 5px 11px;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .dark-layout .imp-filter-pill {
        background: #0f172a;
        border-color: #334155;
        color: #cbd5e1;
    }

    .imp-filter-pill.is-active {
        background: #063080;
        border-color: #063080;
        color: #ffffff;
    }

    .dark-layout .imp-filter-pill.is-active {
        background: #2477F9;
        border-color: #2477F9;
        color: #ffffff;
    }

    /* Question Preview Card */
    .imp-q-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        margin-bottom: 16px;
        box-shadow: 0 3px 14px rgba(15, 23, 42, 0.04);
        overflow: hidden;
        transition: border-color 0.2s ease, opacity 0.2s ease, box-shadow 0.2s ease;
    }

    .dark-layout .imp-q-card {
        background: #1e293b;
        border-color: #334155;
    }

    .imp-q-card.has-error {
        border-left: 4px solid #ef4444;
    }

    .imp-q-card.has-warning {
        border-left: 4px solid #f59e0b;
    }

    .imp-q-card.is-ready {
        border-left: 4px solid #10b981;
    }

    .imp-q-card.is-excluded {
        opacity: 0.62;
        border-left: 4px solid #94a3b8;
        background: #f8fafc;
    }

    .dark-layout .imp-q-card.is-excluded {
        background: #131c2e;
    }

    .imp-q-card.is-editing {
        border-color: #2477F9;
        box-shadow: 0 8px 28px rgba(36, 119, 249, 0.14);
    }

    .imp-q-header {
        padding: 12px 16px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .dark-layout .imp-q-header {
        background: #162033;
        border-bottom-color: #334155;
    }

    .imp-q-header-left, .imp-q-header-right {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
    }

    .imp-q-num {
        font-weight: 700;
        font-size: 0.84rem;
        color: #063080;
        background: #e0ecff;
        padding: 3px 10px;
        border-radius: 999px;
    }

    .dark-layout .imp-q-num {
        background: rgba(36, 119, 249, 0.25);
        color: #93c5fd;
    }

    .imp-chip {
        font-size: 0.74rem;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
        background: #eef2f6;
        color: #334155;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .dark-layout .imp-chip {
        background: #0f172a;
        color: #cbd5e1;
        border: 1px solid #334155;
    }

    .imp-chip-type {
        background: rgba(36, 119, 249, 0.11);
        color: #1757c1;
    }

    .dark-layout .imp-chip-type {
        background: rgba(36, 119, 249, 0.24);
        color: #93c5fd;
    }

    .imp-chip-new {
        background: rgba(139, 92, 246, 0.14);
        color: #6d28d9;
    }

    .dark-layout .imp-chip-new {
        color: #c4b5fd;
    }

    .imp-status-pill {
        font-size: 0.73rem;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .imp-status-pill.ready {
        background: #dcfce7;
        color: #166534;
    }

    .dark-layout .imp-status-pill.ready {
        background: rgba(16, 185, 129, 0.2);
        color: #6ee7b7;
    }

    .imp-status-pill.error {
        background: #fee2e2;
        color: #b91c1c;
    }

    .dark-layout .imp-status-pill.error {
        background: rgba(239, 68, 68, 0.22);
        color: #fca5a5;
    }

    .imp-status-pill.warning {
        background: #fef3c7;
        color: #92400e;
    }

    .dark-layout .imp-status-pill.warning {
        background: rgba(245, 158, 11, 0.22);
        color: #fcd34d;
    }

    .imp-status-pill.edited {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .dark-layout .imp-status-pill.edited {
        background: rgba(59, 130, 246, 0.25);
        color: #93c5fd;
    }

    /* Card Preview Body */
    .imp-q-body {
        padding: 18px 20px;
    }

    .imp-q-title {
        font-size: 1.03rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.5;
        margin-bottom: 6px;
        word-break: break-word;
    }

    .dark-layout .imp-q-title {
        color: #f8fafc;
    }

    .imp-q-desc {
        font-size: 0.92rem;
        color: #475569;
        line-height: 1.55;
        margin-bottom: 12px;
        word-break: break-word;
    }

    .dark-layout .imp-q-desc {
        color: #cbd5e1;
    }

    .imp-issues-box {
        border-radius: 9px;
        padding: 8px 12px;
        margin-bottom: 12px;
        font-size: 0.82rem;
    }

    .imp-issues-box.is-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    .dark-layout .imp-issues-box.is-error {
        background: rgba(239, 68, 68, 0.14);
        border-color: rgba(239, 68, 68, 0.35);
        color: #fca5a5;
    }

    .imp-issues-box.is-warning {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
    }

    .dark-layout .imp-issues-box.is-warning {
        background: rgba(245, 158, 11, 0.14);
        border-color: rgba(245, 158, 11, 0.35);
        color: #fcd34d;
    }

    /* Options & Answers Preview */
    .imp-options-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-top: 10px;
    }

    .imp-opt-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 13px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 0.92rem;
        color: #1e293b;
    }

    .dark-layout .imp-opt-row {
        background: #0f172a;
        border-color: #334155;
        color: #e2e8f0;
    }

    .imp-opt-row.is-correct {
        background: #ecfdf5;
        border-color: #10b981;
        color: #065f46;
        font-weight: 600;
    }

    .dark-layout .imp-opt-row.is-correct {
        background: rgba(16, 185, 129, 0.16);
        border-color: #10b981;
        color: #a7f3d0;
    }

    .imp-opt-marker {
        width: 18px;
        height: 18px;
        border: 2px solid #94a3b8;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 11px;
    }

    .imp-opt-marker.is-radio {
        border-radius: 50%;
    }

    .imp-opt-marker.is-checkbox {
        border-radius: 4px;
    }

    .imp-opt-row.is-correct .imp-opt-marker {
        background: #10b981;
        border-color: #10b981;
        color: #ffffff;
    }

    .imp-opt-letter {
        font-weight: 700;
        min-width: 20px;
        color: #64748b;
    }

    .dark-layout .imp-opt-letter {
        color: #94a3b8;
    }

    .imp-opt-row.is-correct .imp-opt-letter {
        color: inherit;
    }

    .imp-opt-correct-tag {
        margin-left: auto;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        background: #10b981;
        color: #ffffff;
        white-space: nowrap;
    }

    .imp-pic-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
        gap: 12px;
        margin-top: 10px;
    }

    .imp-pic-card {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px;
        background: #f8fafc;
    }

    .dark-layout .imp-pic-card {
        background: #0f172a;
        border-color: #334155;
    }

    .imp-pic-card.is-correct {
        background: #ecfdf5;
        border-color: #10b981;
    }

    .dark-layout .imp-pic-card.is-correct {
        background: rgba(16, 185, 129, 0.16);
        border-color: #10b981;
    }

    .imp-pic-card img {
        width: 100%;
        height: 115px;
        object-fit: contain;
        border-radius: 6px;
        margin-top: 8px;
        background: #ffffff;
        cursor: zoom-in;
    }

    .imp-inline-blank-slot {
        display: inline-block;
        padding: 1px 10px;
        margin: 0 2px;
        border-radius: 6px;
        border: 1.5px dashed #2477F9;
        background: rgba(36, 119, 249, 0.08);
        color: #1757c1;
        font-weight: 600;
        font-size: 0.85em;
    }

    .dark-layout .imp-inline-blank-slot {
        color: #93c5fd;
    }

    .imp-inline-blank-key {
        display: inline-block;
        padding: 1px 10px;
        margin: 0 2px;
        border-radius: 6px;
        border: 1px solid #10b981;
        background: #d1fae5;
        color: #065f46;
        font-weight: 700;
        font-size: 0.88em;
    }

    .dark-layout .imp-inline-blank-key {
        background: rgba(16, 185, 129, 0.25);
        color: #6ee7b7;
    }

    .imp-key-box {
        margin-top: 10px;
        padding: 10px 14px;
        border-radius: 10px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
        font-size: 0.88rem;
    }

    .dark-layout .imp-key-box {
        background: rgba(16, 185, 129, 0.14);
        border-color: rgba(16, 185, 129, 0.35);
        color: #a7f3d0;
    }

    .imp-answer-chip {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 6px;
        background: #ffffff;
        border: 1px solid #10b981;
        color: #065f46;
        font-weight: 600;
        font-size: 0.82rem;
    }

    .dark-layout .imp-answer-chip {
        background: #0f172a;
        color: #6ee7b7;
    }

    .imp-match-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 7px 10px;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        margin-bottom: 6px;
        font-size: 0.88rem;
    }

    .dark-layout .imp-match-row {
        background: #0f172a;
        border-color: #334155;
    }

    .imp-match-left {
        flex: 1;
        font-weight: 600;
    }

    .imp-match-right {
        flex: 1;
        padding: 4px 9px;
        border-radius: 6px;
        background: #ecfdf5;
        border: 1px solid #10b981;
        color: #065f46;
        font-weight: 600;
    }

    .dark-layout .imp-match-right {
        background: rgba(16, 185, 129, 0.18);
        color: #6ee7b7;
    }

    .imp-explanation-box {
        margin-top: 12px;
        padding: 11px 14px;
        border-radius: 10px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        font-size: 0.88rem;
        color: #1e3a8a;
    }

    .dark-layout .imp-explanation-box {
        background: rgba(36, 119, 249, 0.13);
        border-color: rgba(96, 165, 250, 0.3);
        color: #bfdbfe;
    }

    .imp-media-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 10px 0;
    }

    .imp-media-thumb {
        position: relative;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        overflow: hidden;
        background: #ffffff;
        width: 104px;
        height: 82px;
    }

    .dark-layout .imp-media-thumb {
        background: #0f172a;
        border-color: #475569;
    }

    .imp-media-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        cursor: zoom-in;
    }

    .imp-media-remove {
        position: absolute;
        top: 3px;
        right: 3px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: none;
        background: rgba(239, 68, 68, 0.9);
        color: #ffffff;
        font-size: 13px;
        line-height: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    /* Inline Split Editor inside Card */
    .imp-editor-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
        gap: 20px;
        align-items: start;
    }

    @media (max-width: 1199px) {
        .imp-editor-grid {
            grid-template-columns: 1fr;
        }
    }

    .imp-editor-pane {
        background: #ffffff;
    }

    .dark-layout .imp-editor-pane {
        background: transparent;
    }

    .imp-live-preview-pane {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
        position: sticky;
        top: 84px;
    }

    .dark-layout .imp-live-preview-pane {
        background: #0f172a;
        border-color: #334155;
    }

    .imp-live-kicker {
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #2477F9;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .imp-editor-section {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        margin-bottom: 12px;
        background: #fcfdff;
    }

    .dark-layout .imp-editor-section {
        border-color: #334155;
        background: #162033;
    }

    .imp-editor-section-title {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .dark-layout .imp-editor-section-title {
        color: #94a3b8;
    }

    .imp-edit-opt-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        padding: 8px 10px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        margin-bottom: 8px;
    }

    .dark-layout .imp-edit-opt-row {
        background: #0f172a;
        border-color: #334155;
    }

    .imp-edit-opt-row.is-correct-row {
        border-color: #10b981;
        background: #f0fdf4;
    }

    .dark-layout .imp-edit-opt-row.is-correct-row {
        border-color: #10b981;
        background: rgba(16, 185, 129, 0.12);
    }

    .imp-opt-letter-badge {
        width: 26px;
        height: 26px;
        border-radius: 7px;
        background: #e2e8f0;
        color: #334155;
        font-weight: 700;
        font-size: 0.78rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .dark-layout .imp-opt-letter-badge {
        background: #334155;
        color: #e2e8f0;
    }

    .imp-opt-img-mini {
        width: 36px;
        height: 36px;
        border-radius: 6px;
        object-fit: cover;
        border: 1px solid #cbd5e1;
    }

    /* Compact Table Mode */
    .imp-compact-table th {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        background: #f8fafc;
        color: #475569;
        border-top: none;
    }

    .dark-layout .imp-compact-table th {
        background: #162033;
        color: #94a3b8;
        border-color: #334155;
    }

    .dark-layout .imp-compact-table td {
        border-color: #334155;
        color: #e2e8f0;
    }

    /* Image Zoom Lightbox */
    .imp-lightbox-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10050;
        background: rgba(2, 6, 23, 0.82);
        backdrop-filter: blur(4px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px;
    }

    .imp-lightbox-backdrop img {
        max-width: 92vw;
        max-height: 88vh;
        border-radius: 10px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.6);
        background: #ffffff;
    }

    .imp-lightbox-close {
        position: fixed;
        top: 18px;
        right: 22px;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 1px solid rgba(255, 255, 255, 0.3);
        background: rgba(15, 23, 42, 0.75);
        color: #ffffff;
        font-size: 24px;
        line-height: 1;
        cursor: pointer;
    }
</style>

<style>
    body.pp-modal-open {
        overflow: hidden !important;
    }

    /* Full-Viewport Overlay Shell for Live Paper Preview Modal */
    .pp-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 9990;
        background: rgba(15, 23, 42, 0.72);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }

    .pp-modal-shell {
        width: 100%;
        max-width: 1360px;
        height: 92vh;
        max-height: 92vh;
        background: #f0f4f9;
        border-radius: 18px;
        border: 1px solid rgba(255, 255, 255, 0.18);
        box-shadow: 0 28px 70px -12px rgba(2, 6, 23, 0.55);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    body.dark-layout .pp-modal-shell {
        background: #0f172a;
        border-color: #334155;
    }

    /* Top Control Toolbar */
    .pp-studio-toolbar {
        background: linear-gradient(135deg, #063080 0%, #1757c1 100%);
        color: #ffffff;
        padding: 14px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        flex-shrink: 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.14);
    }

    .pp-standalone-toolbar {
        border-radius: 14px;
        margin-bottom: 18px;
        box-shadow: 0 8px 24px rgba(6, 48, 128, 0.16);
    }

    .pp-toolbar-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .pp-toolbar-icon {
        width: 40px;
        height: 40px;
        border-radius: 11px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.25);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .pp-toolbar-title {
        color: #ffffff;
        font-size: 1.05rem;
        font-weight: 700;
        margin: 0;
        line-height: 1.25;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .pp-toolbar-sub {
        color: rgba(226, 232, 240, 0.88);
        font-size: 0.78rem;
        margin-top: 2px;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .pp-draft-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        background: rgba(251, 218, 51, 0.2);
        color: #fde68a;
        border: 1px solid rgba(251, 218, 51, 0.4);
    }

    .pp-saved-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 9px;
        border-radius: 999px;
        font-size: 0.7rem;
        font-weight: 700;
        background: rgba(16, 185, 129, 0.22);
        color: #a7f3d0;
        border: 1px solid rgba(16, 185, 129, 0.42);
    }

    .pp-toolbar-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .pp-segmented-group {
        display: inline-flex;
        align-items: center;
        background: rgba(4, 23, 56, 0.42);
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 10px;
        padding: 3px;
        gap: 3px;
    }

    .pp-seg-btn {
        border: none;
        background: transparent;
        color: rgba(226, 232, 240, 0.86);
        font-size: 0.78rem;
        font-weight: 600;
        padding: 6px 12px;
        border-radius: 7px;
        cursor: pointer;
        transition: all 0.16s ease;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
        outline: none !important;
    }

    .pp-seg-btn:hover {
        color: #ffffff;
        background: rgba(255, 255, 255, 0.08);
    }

    .pp-seg-btn.is-active {
        background: #ffffff;
        color: #063080;
        box-shadow: 0 2px 6px rgba(2, 6, 23, 0.22);
    }

    .pp-toolbar-btn {
        border: 1px solid rgba(255, 255, 255, 0.28);
        background: rgba(255, 255, 255, 0.14);
        color: #ffffff !important;
        font-size: 0.8rem;
        font-weight: 600;
        padding: 7px 13px;
        border-radius: 9px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.16s ease;
        text-decoration: none !important;
        white-space: nowrap;
    }

    .pp-toolbar-btn:hover {
        background: rgba(255, 255, 255, 0.24);
        color: #ffffff !important;
    }

    .pp-close-btn {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        border: 1px solid rgba(255, 255, 255, 0.28);
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
        font-size: 21px;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.16s ease;
        flex-shrink: 0;
    }

    .pp-close-btn:hover {
        background: #ef4444;
        border-color: #ef4444;
    }

    /* Scroll Body */
    .pp-modal-scroll-body {
        flex: 1;
        overflow-y: auto;
        padding: 22px 24px 32px;
    }

    /* Layout Grid */
    .pp-layout-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 295px;
        gap: 20px;
        align-items: start;
    }

    @media (max-width: 1100px) {
        .pp-layout-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Paper Sheet Cards */
    .pp-sheet-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.045);
        margin-bottom: 18px;
        overflow: hidden;
    }

    body.dark-layout .pp-sheet-card {
        background: #1e293b;
        border-color: #334155;
    }

    .pp-paper-banner {
        padding: 22px 24px;
        border-bottom: 1px solid #edf2f7;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    }

    body.dark-layout .pp-paper-banner {
        background: linear-gradient(180deg, #1e293b 0%, #162032 100%);
        border-bottom-color: #334155;
    }

    .pp-type-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .pp-type-test {
        background: #fff5e8;
        color: #c27803;
        border: 1px solid #fde68a;
    }

    .pp-type-exam {
        background: #eaf8f0;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .pp-type-quiz {
        background: #ebf3ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }

    .pp-type-homework {
        background: #f3ebfc;
        color: #6d28d9;
        border: 1px solid #ddd6fe;
    }

    .pp-paper-title {
        font-size: 1.5rem;
        font-weight: 800;
        color: #0a1b3f;
        margin: 8px 0 6px;
        line-height: 1.25;
        letter-spacing: -0.02em;
    }

    body.dark-layout .pp-paper-title {
        color: #f8fafc;
    }

    .pp-paper-curriculum {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        font-size: 0.84rem;
        color: #64748b;
        font-weight: 500;
    }

    body.dark-layout .pp-paper-curriculum {
        color: #94a3b8;
    }

    /* Overview 5-Stat Strip */
    .pp-stats-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
        padding: 16px 24px;
        border-bottom: 1px solid #edf2f7;
        background: #ffffff;
    }

    body.dark-layout .pp-stats-grid {
        background: #1e293b;
        border-bottom-color: #334155;
    }

    @media (max-width: 768px) {
        .pp-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .pp-stat-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 12px;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    body.dark-layout .pp-stat-box {
        background: #0f172a;
        border-color: #334155;
    }

    .pp-stat-label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
    }

    body.dark-layout .pp-stat-label {
        color: #94a3b8;
    }

    .pp-stat-value {
        font-size: 1.05rem;
        font-weight: 800;
        color: #063080;
    }

    body.dark-layout .pp-stat-value {
        color: #60a5fa;
    }

    /* Meta Grid & Rule Pills */
    .pp-meta-section {
        padding: 16px 24px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .pp-meta-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px 16px;
    }

    @media (max-width: 768px) {
        .pp-meta-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .pp-meta-item-label {
        font-size: 0.72rem;
        color: #64748b;
        font-weight: 600;
        display: block;
    }

    body.dark-layout .pp-meta-item-label {
        color: #94a3b8;
    }

    .pp-meta-item-val {
        font-size: 0.86rem;
        font-weight: 700;
        color: #1e293b;
    }

    body.dark-layout .pp-meta-item-val {
        color: #f1f5f9;
    }

    .pp-rules-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        padding-top: 10px;
        border-top: 1px dashed #e2e8f0;
    }

    body.dark-layout .pp-rules-row {
        border-top-color: #334155;
    }

    .pp-rule-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 600;
        background: #ebf3ff;
        color: #1757c1;
        border: 1px solid #bfdbfe;
    }

    body.dark-layout .pp-rule-pill {
        background: rgba(36, 119, 249, 0.16);
        color: #93c5fd;
        border-color: rgba(96, 165, 250, 0.3);
    }

    /* Instructions Box */
    .pp-instructions-card {
        padding: 18px 24px;
    }

    .pp-section-kicker {
        font-size: 0.76rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #1757c1;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    body.dark-layout .pp-section-kicker {
        color: #60a5fa;
    }

    .pp-rich-content {
        font-size: 0.94rem;
        line-height: 1.65;
        color: #334155;
    }

    .pp-rich-content p:last-child {
        margin-bottom: 0;
    }

    body.dark-layout .pp-rich-content {
        color: #cbd5e1;
    }

    /* Readiness Alert */
    .pp-readiness-banner {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-left: 4px solid #f59e0b;
        color: #92400e;
        border-radius: 12px;
        padding: 12px 16px;
        margin-bottom: 18px;
        font-size: 0.84rem;
    }

    body.dark-layout .pp-readiness-banner {
        background: rgba(245, 158, 11, 0.14);
        border-color: rgba(245, 158, 11, 0.35);
        color: #fde68a;
    }

    /* Question Cards */
    .pp-question-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 3px 14px rgba(15, 23, 42, 0.035);
        margin-bottom: 18px;
        overflow: hidden;
        scroll-margin-top: 16px;
    }

    body.dark-layout .pp-question-card {
        background: #1e293b;
        border-color: #334155;
    }

    .pp-q-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 12px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }

    body.dark-layout .pp-q-header {
        background: #0f172a;
        border-bottom-color: #334155;
    }

    .pp-q-header-left,
    .pp-q-header-right {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .pp-q-number-badge {
        background: #063080;
        color: #ffffff;
        font-size: 0.8rem;
        font-weight: 700;
        padding: 4px 11px;
        border-radius: 8px;
    }

    .pp-q-meta-chip {
        background: #ffffff;
        border: 1px solid #dbe4f0;
        color: #334155;
        font-size: 0.74rem;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
    }

    body.dark-layout .pp-q-meta-chip {
        background: #1e293b;
        border-color: #334155;
        color: #cbd5e1;
    }

    .pp-q-marks-pill {
        background: #ebf3ff;
        color: #1757c1;
        border: 1px solid #bfdbfe;
        font-size: 0.76rem;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
    }

    body.dark-layout .pp-q-marks-pill {
        background: rgba(36, 119, 249, 0.2);
        color: #93c5fd;
        border-color: rgba(96, 165, 250, 0.35);
    }

    .pp-q-warning-chip {
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .pp-q-body {
        padding: 20px 22px;
    }

    .pp-q-stem {
        background: #f1f5fb;
        border-radius: 12px;
        padding: 15px 18px;
        margin-bottom: 16px;
    }

    body.dark-layout .pp-q-stem {
        background: #0f172a;
        border: 1px solid #334155;
    }

    .pp-q-title {
        font-size: 1.04rem;
        font-weight: 700;
        color: #0b1f51;
        line-height: 1.5;
        margin: 0;
    }

    body.dark-layout .pp-q-title {
        color: #f8fafc;
    }

    .pp-q-desc {
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px solid rgba(15, 23, 42, 0.08);
        font-size: 0.94rem;
        line-height: 1.65;
        color: #334155;
    }

    body.dark-layout .pp-q-desc {
        border-top-color: rgba(255, 255, 255, 0.08);
        color: #cbd5e1;
    }

    .pp-q-images {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 16px;
    }

    .pp-q-img {
        max-height: 220px;
        max-width: 100%;
        object-fit: contain;
        border-radius: 10px;
        border: 1px solid #dbe4f0;
        background: #ffffff;
        cursor: zoom-in;
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }

    .pp-q-img:hover {
        transform: scale(1.02);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.12);
    }

    /* Options List */
    .pp-options-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .pp-option-row {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 11px 14px;
        border-radius: 10px;
        border: 1.5px solid #e2e8f0;
        background: #ffffff;
        transition: all 0.15s ease;
    }

    body.dark-layout .pp-option-row {
        background: #0f172a;
        border-color: #334155;
    }

    .pp-mode-key .pp-option-row.is-correct {
        background: #ecfdf5;
        border-color: #10b981;
    }

    body.dark-layout .pp-mode-key .pp-option-row.is-correct {
        background: rgba(16, 185, 129, 0.16);
        border-color: #10b981;
    }

    .pp-opt-indicator {
        width: 18px;
        height: 18px;
        border: 2px solid #cbd5e1;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #ffffff;
    }

    .pp-opt-indicator.is-radio {
        border-radius: 50%;
    }

    .pp-opt-indicator.is-checkbox {
        border-radius: 4px;
    }

    .pp-mode-key .pp-option-row.is-correct .pp-opt-indicator {
        background: #10b981;
        border-color: #10b981;
        color: #ffffff;
    }

    .pp-opt-letter {
        font-weight: 800;
        font-size: 0.88rem;
        color: #063080;
        min-width: 20px;
    }

    body.dark-layout .pp-opt-letter {
        color: #93c5fd;
    }

    .pp-opt-text {
        font-size: 0.92rem;
        font-weight: 500;
        color: #1e293b;
        flex: 1;
        word-break: break-word;
    }

    body.dark-layout .pp-opt-text {
        color: #e2e8f0;
    }

    .pp-opt-correct-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 9px;
        border-radius: 999px;
        background: #10b981;
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 700;
        margin-left: auto;
        white-space: nowrap;
    }

    .pp-opt-img {
        max-height: 70px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        cursor: zoom-in;
    }

    /* Picture Choice Grid */
    .pp-picture-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    @media (max-width: 576px) {
        .pp-picture-grid {
            grid-template-columns: 1fr;
        }
    }

    .pp-picture-card {
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px;
        background: #ffffff;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    body.dark-layout .pp-picture-card {
        background: #0f172a;
        border-color: #334155;
    }

    .pp-mode-key .pp-picture-card.is-correct {
        border-color: #10b981;
        background: #ecfdf5;
    }

    body.dark-layout .pp-mode-key .pp-picture-card.is-correct {
        background: rgba(16, 185, 129, 0.16);
        border-color: #10b981;
    }

    .pp-picture-img-wrap {
        background: #f8fafc;
        border-radius: 8px;
        padding: 8px;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 110px;
    }

    body.dark-layout .pp-picture-img-wrap {
        background: #1e293b;
    }

    .pp-picture-img-wrap img {
        max-height: 150px;
        max-width: 100%;
        object-fit: contain;
        cursor: zoom-in;
    }

    /* Inline Blanks & Answer Key */
    .pp-inline-blank-slot {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 90px;
        padding: 2px 10px;
        margin: 0 4px;
        border-bottom: 2px dashed #2477f9;
        background: #ffffff;
        color: #64748b;
        border-radius: 6px;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .pp-inline-blank-key {
        display: inline-flex;
        align-items: center;
        padding: 2px 10px;
        margin: 0 4px;
        background: #dcfce7;
        border: 1px solid #86efac;
        color: #15803d;
        border-radius: 6px;
        font-size: 0.85rem;
        font-weight: 700;
    }

    .pp-inline-blank-key-num {
        opacity: 0.75;
        margin-right: 4px;
        font-weight: 600;
    }

    .pp-key-box {
        margin-top: 12px;
        padding: 12px 14px;
        border-radius: 10px;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
        font-size: 0.86rem;
    }

    body.dark-layout .pp-key-box {
        background: rgba(16, 185, 129, 0.14);
        border-color: rgba(16, 185, 129, 0.32);
        color: #86efac;
    }

    .pp-answer-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 8px;
        background: #ffffff;
        border: 1px solid #86efac;
        color: #15803d;
        font-weight: 700;
        font-size: 0.82rem;
    }

    body.dark-layout .pp-answer-chip {
        background: #0f172a;
        border-color: rgba(16, 185, 129, 0.4);
        color: #86efac;
    }

    /* Matching & Free Text & File Upload Preview */
    .pp-matching-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    @media (max-width: 768px) {
        .pp-matching-grid {
            grid-template-columns: 1fr;
        }
    }

    .pp-match-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 12px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        margin-bottom: 8px;
    }

    body.dark-layout .pp-match-row {
        background: #0f172a;
        border-color: #334155;
    }

    .pp-match-left {
        font-weight: 700;
        color: #0a1b3f;
        flex: 1;
        font-size: 0.88rem;
    }

    body.dark-layout .pp-match-left {
        color: #f8fafc;
    }

    .pp-match-target-placeholder {
        flex: 1;
        padding: 5px 10px;
        border: 1.5px dashed #cbd5e1;
        border-radius: 7px;
        color: #64748b;
        font-size: 0.8rem;
        text-align: center;
        background: #ffffff;
    }

    body.dark-layout .pp-match-target-placeholder {
        background: #1e293b;
        border-color: #475569;
        color: #94a3b8;
    }

    .pp-match-right-solution {
        flex: 1;
        padding: 5px 10px;
        border: 1px solid #86efac;
        border-radius: 7px;
        background: #dcfce7;
        color: #15803d;
        font-weight: 700;
        font-size: 0.84rem;
    }

    body.dark-layout .pp-match-right-solution {
        background: rgba(16, 185, 129, 0.2);
        border-color: rgba(16, 185, 129, 0.4);
        color: #86efac;
    }

    .pp-pool-pill {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 8px;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        color: #1e293b;
        font-size: 0.84rem;
        font-weight: 600;
        margin: 0 6px 6px 0;
    }

    body.dark-layout .pp-pool-pill {
        background: #0f172a;
        border-color: #475569;
        color: #e2e8f0;
    }

    .pp-input-placeholder-box {
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 12px 14px;
        background: #f8fafc;
        color: #64748b;
        font-size: 0.88rem;
    }

    body.dark-layout .pp-input-placeholder-box {
        background: #0f172a;
        border-color: #334155;
        color: #94a3b8;
    }

    .pp-upload-preview-box {
        border: 2px dashed #93c5fd;
        border-radius: 12px;
        padding: 18px;
        text-align: center;
        background: #f8fbff;
        color: #1e40af;
    }

    body.dark-layout .pp-upload-preview-box {
        background: rgba(36, 119, 249, 0.08);
        border-color: rgba(96, 165, 250, 0.4);
        color: #93c5fd;
    }

    /* Explanation Box */
    .pp-explanation-box {
        margin-top: 14px;
        padding: 14px 16px;
        border-radius: 12px;
        background: linear-gradient(135deg, #eef4ff 0%, #e5efff 100%);
        border: 1px solid #d5e5ff;
    }

    body.dark-layout .pp-explanation-box {
        background: linear-gradient(135deg, rgba(36, 119, 249, 0.16) 0%, rgba(15, 23, 42, 0.9) 100%);
        border-color: #334155;
    }

    /* Visibility Mode Toggling */
    .pp-mode-student .pp-key-only {
        display: none !important;
    }

    .pp-mode-key .pp-student-only {
        display: none !important;
    }

    /* Sticky Question Navigator */
    .pp-nav-card {
        position: sticky;
        top: 0;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 18px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    }

    body.dark-layout .pp-nav-card {
        background: #1e293b;
        border-color: #334155;
    }

    .pp-nav-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 7px;
        margin: 12px 0;
    }

    .pp-nav-btn {
        height: 36px;
        border-radius: 8px;
        border: 1px solid #dbe4f0;
        background: #f8fafc;
        color: #1e293b;
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .pp-nav-btn:hover {
        border-color: #2477f9;
        color: #2477f9;
        background: #ebf3ff;
    }

    .pp-nav-btn.is-active {
        background: #2477f9;
        border-color: #2477f9;
        color: #ffffff;
    }

    body.dark-layout .pp-nav-btn {
        background: #0f172a;
        border-color: #334155;
        color: #e2e8f0;
    }

    body.dark-layout .pp-nav-btn.is-active {
        background: #2477f9;
        border-color: #2477f9;
        color: #ffffff;
    }

    /* Step Footer */
    .pp-step-footer {
        padding: 12px 22px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    body.dark-layout .pp-step-footer {
        background: #0f172a;
        border-top-color: #334155;
    }

    /* Image Lightbox */
    .pp-lightbox-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10050;
        background: rgba(2, 6, 23, 0.86);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px;
    }

    .pp-lightbox-img {
        max-width: 92vw;
        max-height: 88vh;
        border-radius: 12px;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.55);
        background: #ffffff;
    }

    @media (max-width: 767.98px) {
        .pp-modal-backdrop {
            padding: 6px;
        }
        .pp-modal-shell {
            height: 96vh;
            max-height: 96vh;
            border-radius: 12px;
        }
        .pp-modal-scroll-body {
            padding: 14px 12px 24px;
        }
        .pp-studio-toolbar {
            padding: 12px 14px;
        }
        .pp-paper-banner,
        .pp-stats-grid,
        .pp-meta-section,
        .pp-instructions-card,
        .pp-q-body {
            padding-left: 14px;
            padding-right: 14px;
        }
    }
</style>

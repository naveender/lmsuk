<script>
    window.triggerPaperFormPreview = function () {
        var rootEl = document.querySelector('[data-paper-form-root][wire\\:id]');
        if (rootEl && window.Livewire && typeof window.Livewire.find === 'function') {
            var component = window.Livewire.find(rootEl.getAttribute('wire:id'));
            if (component) {
                component.call('openPreview');
                return;
            }
        }
        var fallbackBtn = document.querySelector('[data-paper-preview-trigger]');
        if (fallbackBtn) {
            fallbackBtn.click();
        }
    };

    window.printCompletePaperSheet = function (rootId, paperTitle) {
        var rootEl = document.getElementById(rootId || 'ppPreviewRoot');
        var sheetEl = document.getElementById('ppPrintSheet');
        if (!rootEl || !sheetEl) {
            window.print();
            return;
        }

        var isStudentMode = rootEl.classList.contains('pp-mode-student');
        var modeClass = isStudentMode ? 'pp-mode-student' : 'pp-mode-key';
        var safeTitle = window.escapeHtml ? window.escapeHtml(paperTitle || 'Exam Paper Preview') : 'Exam Paper Preview';

        var printCss = [
            '@page { size: A4; margin: 14mm 14mm 16mm; }',
            '* { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }',
            'body { margin: 0; padding: 0; font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; background: #ffffff; line-height: 1.45; }',
            '.pp-no-print, .pp-step-footer, .pp-readiness-banner { display: none !important; }',
            '[data-pp-question-card] { display: block !important; break-inside: avoid-page; page-break-inside: avoid; }',
            '.pp-mode-student .pp-key-only { display: none !important; }',
            '.pp-mode-key .pp-student-only { display: none !important; }',
            '.pp-sheet-card, .pp-question-card { border: 1px solid #cbd5e1; border-radius: 10px; margin-bottom: 14px; background: #ffffff; overflow: hidden; }',
            '.pp-paper-banner { padding: 14px 18px; border-bottom: 1px solid #cbd5e1; background: #f8fafc; }',
            '.pp-type-pill { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase; border: 1px solid #94a3b8; }',
            '.pp-paper-title { font-size: 20px; font-weight: 800; margin: 6px 0 4px; color: #0a1b3f; }',
            '.pp-paper-curriculum { font-size: 12px; color: #475569; }',
            '.pp-stats-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; padding: 10px 18px; border-bottom: 1px solid #e2e8f0; }',
            '.pp-stat-box { border: 1px solid #cbd5e1; border-radius: 8px; padding: 6px 8px; background: #f8fafc; }',
            '.pp-stat-label { font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700; display: block; }',
            '.pp-stat-value { font-size: 13px; font-weight: 800; color: #063080; }',
            '.pp-meta-section { padding: 10px 18px; }',
            '.pp-meta-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }',
            '.pp-meta-item-label { font-size: 10px; color: #64748b; display: block; font-weight: 600; }',
            '.pp-meta-item-val { font-size: 12px; font-weight: 700; color: #0f172a; }',
            '.pp-rules-row { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 8px; padding-top: 8px; border-top: 1px dashed #cbd5e1; }',
            '.pp-rule-pill { font-size: 10px; padding: 2px 8px; border-radius: 999px; border: 1px solid #bfdbfe; background: #ebf3ff; color: #1757c1; font-weight: 600; }',
            '.pp-instructions-card { padding: 12px 18px; }',
            '.pp-section-kicker { font-size: 11px; font-weight: 800; text-transform: uppercase; color: #1757c1; margin-bottom: 6px; }',
            '.pp-rich-content { font-size: 13px; color: #1e293b; }',
            '.pp-q-header { padding: 8px 14px; background: #f1f5f9; border-bottom: 1px solid #cbd5e1; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px; }',
            '.pp-q-header-left, .pp-q-header-right { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }',
            '.pp-q-number-badge { background: #063080; color: #ffffff; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 6px; }',
            '.pp-q-meta-chip, .pp-q-marks-pill { font-size: 11px; padding: 2px 8px; border-radius: 999px; border: 1px solid #cbd5e1; background: #ffffff; font-weight: 600; }',
            '.pp-q-body { padding: 12px 14px; }',
            '.pp-q-stem { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; margin-bottom: 10px; }',
            '.pp-q-title { font-size: 14px; font-weight: 700; margin: 0; color: #0b1f51; }',
            '.pp-q-desc { margin-top: 6px; padding-top: 6px; border-top: 1px solid #e2e8f0; font-size: 13px; }',
            '.pp-q-images { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; }',
            '.pp-q-img { max-height: 170px; max-width: 100%; border-radius: 6px; border: 1px solid #cbd5e1; }',
            '.pp-options-list { display: flex; flex-direction: column; gap: 6px; }',
            '.pp-option-row { display: flex; align-items: center; gap: 8px; padding: 7px 10px; border-radius: 7px; border: 1px solid #cbd5e1; font-size: 12.5px; }',
            '.pp-mode-key .pp-option-row.is-correct { background: #ecfdf5; border-color: #10b981; }',
            '.pp-opt-indicator { width: 14px; height: 14px; border: 1.5px solid #94a3b8; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 10px; }',
            '.pp-opt-indicator.is-radio { border-radius: 50%; }',
            '.pp-opt-indicator.is-checkbox { border-radius: 3px; }',
            '.pp-mode-key .pp-option-row.is-correct .pp-opt-indicator { background: #10b981; border-color: #10b981; color: #fff; }',
            '.pp-opt-letter { font-weight: 700; min-width: 18px; }',
            '.pp-opt-text { flex: 1; }',
            '.pp-opt-correct-badge { margin-left: auto; background: #10b981; color: #fff; padding: 1px 7px; border-radius: 999px; font-size: 10px; font-weight: 700; }',
            '.pp-opt-img { max-height: 55px; border-radius: 4px; }',
            '.pp-picture-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; }',
            '.pp-picture-card { border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px; }',
            '.pp-mode-key .pp-picture-card.is-correct { border-color: #10b981; background: #ecfdf5; }',
            '.pp-picture-img-wrap { text-align: center; padding: 4px; }',
            '.pp-picture-img-wrap img { max-height: 120px; max-width: 100%; }',
            '.pp-inline-blank-slot { display: inline-block; min-width: 80px; border-bottom: 1.5px dashed #2477f9; text-align: center; font-size: 11px; padding: 0 6px; margin: 0 3px; }',
            '.pp-inline-blank-key { display: inline-block; background: #dcfce7; border: 1px solid #86efac; border-radius: 4px; padding: 1px 6px; margin: 0 3px; font-size: 12px; font-weight: 700; color: #15803d; }',
            '.pp-key-box { margin-top: 8px; padding: 8px 10px; border-radius: 7px; background: #f0fdf4; border: 1px solid #bbf7d0; font-size: 12px; color: #166534; }',
            '.pp-answer-chip { display: inline-block; padding: 2px 8px; border-radius: 6px; background: #ffffff; border: 1px solid #86efac; font-weight: 700; margin: 2px 4px 2px 0; }',
            '.pp-matching-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }',
            '.pp-match-row { display: flex; align-items: center; gap: 8px; padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 7px; margin-bottom: 5px; font-size: 12px; }',
            '.pp-match-left { font-weight: 700; flex: 1; }',
            '.pp-match-target-placeholder { flex: 1; border: 1px dashed #94a3b8; border-radius: 5px; padding: 3px 6px; text-align: center; font-size: 11px; color: #64748b; }',
            '.pp-match-right-solution { flex: 1; background: #dcfce7; border: 1px solid #86efac; border-radius: 5px; padding: 3px 8px; font-weight: 700; color: #15803d; }',
            '.pp-pool-pill { display: inline-block; padding: 3px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 11.5px; margin: 0 4px 4px 0; }',
            '.pp-input-placeholder-box { border: 1px solid #cbd5e1; border-radius: 7px; padding: 10px 12px; color: #64748b; font-size: 12px; min-height: 44px; }',
            '.pp-upload-preview-box { border: 1.5px dashed #93c5fd; border-radius: 8px; padding: 10px; text-align: center; font-size: 12px; color: #1e40af; }',
            '.pp-explanation-box { margin-top: 10px; padding: 10px 12px; border-radius: 8px; background: #eef4ff; border: 1px solid #bfdbfe; font-size: 12px; }',
            '.d-none { display: none !important; }'
        ].join('\n');

        var iframe = document.createElement('iframe');
        iframe.style.position = 'fixed';
        iframe.style.right = '0';
        iframe.style.bottom = '0';
        iframe.style.width = '0';
        iframe.style.height = '0';
        iframe.style.border = '0';
        document.body.appendChild(iframe);

        var doc = iframe.contentWindow.document;
        doc.open();
        doc.write('<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' + safeTitle + '</title><style>' + printCss + '</style></head><body class="' + modeClass + '">' + sheetEl.innerHTML + '</body></html>');
        doc.close();

        var printTriggered = false;
        var runPrint = function () {
            if (printTriggered) return;
            printTriggered = true;
            setTimeout(function () {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
                setTimeout(function () {
                    if (iframe.parentNode) {
                        iframe.parentNode.removeChild(iframe);
                    }
                }, 1000);
            }, 200);
        };

        iframe.onload = runPrint;
        setTimeout(runPrint, 600);
    };
</script>

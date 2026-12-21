<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (csrfMeta && typeof axios !== 'undefined') {
        axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfMeta.getAttribute('content');
    }

    const QUESTION_TYPES = @json($questionTypes ?? \App\Models\Question::TYPES);
    const DIFFICULTIES = @json($difficulties ?? \App\Models\Question::DIFFICULTIES);
    const SUBJECTS_LIST = @json(($subjects ?? collect())->map(fn($s) => ['id' => $s->id, 'title' => $s->title])->values());
    const ALLOWED_FILE_EXTENSIONS = [
        { key: 'pdf', label: 'PDF' },
        { key: 'doc', label: 'DOC' },
        { key: 'docx', label: 'DOCX' },
        { key: 'xls', label: 'XLS/XLSX' },
        { key: 'ppt', label: 'PPT/PPTX' },
        { key: 'jpg', label: 'JPG' },
        { key: 'png', label: 'PNG' },
        { key: 'zip', label: 'ZIP/RAR' },
    ];

    const ROUTES = {
        parse: '{{ route("admin.questions.import-parse") }}',
        stage: '{{ route("admin.questions.import-stage") }}',
        uploadImage: '{{ route("admin.questions.import-upload-image") }}',
        process: '{{ route("admin.questions.import-process") }}',
        getTopics: '{{ url("admin/questions/get-topics") }}',
        getSubtopics: '{{ url("admin/questions/get-subtopics") }}',
    };

    // Upload & Progress DOM elements
    const dropzone = document.getElementById('dropzone');
    const fileInput = document.getElementById('csv-file-input');
    const uploadSection = document.getElementById('upload-section');
    const uploadCard = document.getElementById('upload-card');
    const guideCard = document.getElementById('guide-card');
    const previewWorkspace = document.getElementById('preview-workspace');
    const progressSection = document.getElementById('progress-section');
    const progressCard = document.getElementById('progress-card');
    const logCardRow = document.getElementById('log-card-row');

    const statusBadge = document.getElementById('status-badge');
    const importFileName = document.getElementById('import-file-name');
    const importFileSize = document.getElementById('import-file-size');
    const progressPercent = document.getElementById('progress-percent');
    const progressBar = document.getElementById('progress-bar');

    const statTotal = document.getElementById('stat-total');
    const statSuccess = document.getElementById('stat-success');
    const statFailed = document.getElementById('stat-failed');
    const logContainer = document.getElementById('log-container');
    const logErrorsCount = document.getElementById('log-errors-count');

    const btnStartImportProgress = document.getElementById('btn-start-import');
    const btnRetryImport = document.getElementById('btn-retry-import');
    const btnViewQuestions = document.getElementById('btn-view-questions');
    const btnCancel = document.getElementById('btn-cancel');

    // Upload Category dropdowns
    const subjectSelect = document.getElementById('subject-select');
    const topicSelect = document.getElementById('topic-select');
    const subtopicSelect = document.getElementById('subtopic-select');

    // Preview Workspace DOM elements
    const previewFileName = document.getElementById('preview-file-name');
    const previewFileSize = document.getElementById('preview-file-size');
    const previewFormatBadge = document.getElementById('preview-format-badge');
    const statChipTotal = document.getElementById('pv-stat-total');
    const statChipIncluded = document.getElementById('pv-stat-included');
    const statChipReady = document.getElementById('pv-stat-ready');
    const statChipErrors = document.getElementById('pv-stat-errors');
    const statChipWarnings = document.getElementById('pv-stat-warnings');
    const statChipExcluded = document.getElementById('pv-stat-excluded');
    const statChipMarks = document.getElementById('pv-stat-marks');

    const btnPreviewCancel = document.getElementById('btn-preview-cancel');
    const btnPreviewAddQuestion = document.getElementById('btn-preview-add-question');
    const btnPreviewStartImport = document.getElementById('btn-preview-start-import');
    const btnStartImportCount = document.getElementById('btn-start-import-count');

    const globalSubjectSelect = document.getElementById('global-subject-select');
    const globalTopicSelect = document.getElementById('global-topic-select');
    const globalSubtopicSelect = document.getElementById('global-subtopic-select');
    const btnApplyGlobalAll = document.getElementById('btn-apply-global-all');

    const previewSearchInput = document.getElementById('preview-search-input');
    const previewTypeFilter = document.getElementById('preview-type-filter');
    const previewPageSize = document.getElementById('preview-page-size');
    const previewQuestionsList = document.getElementById('preview-questions-list');
    const previewPaginationBar = document.getElementById('preview-pagination-bar');

    const btnIncludeAll = document.getElementById('btn-include-all');
    const btnExcludeAll = document.getElementById('btn-exclude-all');
    const btnExcludeErrors = document.getElementById('btn-exclude-errors');
    const btnExpandAll = document.getElementById('btn-expand-all');
    const btnCollapseAll = document.getElementById('btn-collapse-all');

    const lightbox = document.getElementById('imp-lightbox');
    const lightboxImg = document.getElementById('imp-lightbox-img');
    const lightboxClose = document.getElementById('imp-lightbox-close');

    // State
    let selectedFile = null;
    let importToken = null;
    let sourceFormat = 'csv';
    let storageBaseUrl = '{{ asset("storage") }}/';
    let totalRows = 0;
    let currentOffset = 0;
    const chunkSize = 10;
    let successCount = 0;
    let failedCount = 0;
    let isImporting = false;
    let errorsList = [];

    let questionsList = [];
    let nextManualUid = 1;
    let displayMode = 'detailed'; // 'detailed' | 'compact'
    let perspective = 'key'; // 'key' | 'student'
    let statusFilter = 'all'; // 'all' | 'ready' | 'issues' | 'errors' | 'warnings' | 'excluded'
    let typeFilter = '';
    let searchQuery = '';
    let pageSize = 20;
    let currentPage = 1;

    const topicsCache = {};
    const subtopicsCache = {};

    // ── Helpers ─────────────────────────────────────────────────────────────
    function deepClone(obj) {
        return JSON.parse(JSON.stringify(obj));
    }

    function formatBytes(bytes, decimals = 2) {
        if (!bytes || bytes === 0) return '0 Bytes';
        const k = 1024;
        const dm = decimals < 0 ? 0 : decimals;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    }

    function resolveStorageUrl(path) {
        if (!path) return '';
        const p = String(path).trim();
        if (p.startsWith('http://') || p.startsWith('https://') || p.startsWith('/')) {
            return p;
        }
        return storageBaseUrl.replace(/\/+$/, '') + '/' + p.replace(/^\/+/, '');
    }

    function isChoiceType(type) {
        return ['single_choice_radio', 'single_choice_dropdown', 'multiple_choice', 'picture_choice'].includes(type);
    }

    function isMatchingType(type) {
        return ['matching_text', 'matching_drag_drop'].includes(type);
    }

    function renderSafeRichText(raw) {
        const text = String(raw || '').trim();
        if (!text) return '';

        if (!/<[a-z][\s\S]*>/i.test(text)) {
            return escapeHtml(text).replace(/\n/g, '<br>');
        }

        const doc = new DOMParser().parseFromString('<div>' + text + '</div>', 'text/html');
        const allowedTags = new Set([
            'P', 'BR', 'B', 'STRONG', 'I', 'EM', 'U', 'S', 'STRIKE', 'DEL', 'INS',
            'SUB', 'SUP', 'UL', 'OL', 'LI', 'BLOCKQUOTE', 'PRE', 'CODE',
            'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'SPAN', 'DIV', 'HR', 'A'
        ]);

        function cleanNode(node) {
            const children = Array.from(node.childNodes);
            children.forEach(child => {
                if (child.nodeType === Node.TEXT_NODE) {
                    return;
                }
                if (child.nodeType !== Node.ELEMENT_NODE) {
                    child.remove();
                    return;
                }
                const tag = child.tagName.toUpperCase();
                if (['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'SVG', 'MATH', 'FORM', 'INPUT', 'BUTTON'].includes(tag)) {
                    child.remove();
                    return;
                }
                cleanNode(child);
                if (!allowedTags.has(tag)) {
                    const frag = document.createDocumentFragment();
                    while (child.firstChild) frag.appendChild(child.firstChild);
                    child.replaceWith(frag);
                    return;
                }
                Array.from(child.attributes).forEach(attr => {
                    const name = attr.name.toLowerCase();
                    if (name.startsWith('on')) {
                        child.removeAttribute(attr.name);
                        return;
                    }
                    if (tag === 'A' && name === 'href') {
                        const val = attr.value.trim().toLowerCase();
                        if (!val.startsWith('http://') && !val.startsWith('https://') && !val.startsWith('mailto:') && !val.startsWith('#')) {
                            child.removeAttribute('href');
                        } else {
                            child.setAttribute('rel', 'noopener noreferrer');
                            child.setAttribute('target', '_blank');
                        }
                        return;
                    }
                    if (!['class', 'href', 'target', 'rel'].includes(name)) {
                        child.removeAttribute(attr.name);
                    }
                });
            });
        }

        const root = doc.body.firstElementChild;
        if (!root) return escapeHtml(text).replace(/\n/g, '<br>');
        cleanNode(root);
        return root.innerHTML;
    }

    function renderInlineBlanksHtml(rawText, blankAnswers, isKeyMode) {
        const escaped = escapeHtml(rawText || '').replace(/\n/g, '<br>');
        let idx = 0;
        return escaped.replace(/_{3,}|\[blank\]/gi, () => {
            const currentIdx = idx++;
            const ans = (blankAnswers && blankAnswers[currentIdx] !== undefined) ? String(blankAnswers[currentIdx]).trim() : '';
            if (isKeyMode) {
                const label = ans !== '' ? escapeHtml(ans) : '<em class="text-danger">Missing</em>';
                return `<span class="imp-inline-blank-key">Blank ${currentIdx + 1}: ${label}</span>`;
            }
            return `<span class="imp-inline-blank-slot">Blank ${currentIdx + 1}</span>`;
        });
    }

    // ── Cached Topic / Subtopic Loaders ─────────────────────────────────────
    async function fetchTopics(subjectId) {
        if (!subjectId) return [];
        if (topicsCache[subjectId]) return topicsCache[subjectId];
        try {
            const res = await axios.get(`${ROUTES.getTopics}/${subjectId}`);
            topicsCache[subjectId] = Array.isArray(res.data) ? res.data : [];
            return topicsCache[subjectId];
        } catch (err) {
            console.error('Error fetching topics:', err);
            return [];
        }
    }

    async function fetchSubtopics(topicId) {
        if (!topicId) return [];
        if (subtopicsCache[topicId]) return subtopicsCache[topicId];
        try {
            const res = await axios.get(`${ROUTES.getSubtopics}/${topicId}`);
            subtopicsCache[topicId] = Array.isArray(res.data) ? res.data : [];
            return subtopicsCache[topicId];
        } catch (err) {
            console.error('Error fetching subtopics:', err);
            return [];
        }
    }

    async function populateSelectOptions(selectEl, items, placeholder, selectedValue, labelKey = 'name') {
        selectEl.innerHTML = `<option value="">${escapeHtml(placeholder)}</option>`;
        items.forEach(item => {
            const opt = document.createElement('option');
            opt.value = String(item.id);
            opt.textContent = item[labelKey];
            if (String(item.id) === String(selectedValue || '')) {
                opt.selected = true;
            }
            selectEl.appendChild(opt);
        });
        selectEl.disabled = items.length === 0;
    }

    // Upload card dropdown wiring
    subjectSelect.addEventListener('change', async function () {
        const subjectId = this.value;
        topicSelect.innerHTML = '<option value="">-- Select Topic --</option>';
        topicSelect.disabled = true;
        subtopicSelect.innerHTML = '<option value="">-- Select Subtopic --</option>';
        subtopicSelect.disabled = true;
        if (!subjectId) return;
        const topics = await fetchTopics(subjectId);
        await populateSelectOptions(topicSelect, topics, '-- Select Topic --', '');
    });

    topicSelect.addEventListener('change', async function () {
        const topicId = this.value;
        subtopicSelect.innerHTML = '<option value="">-- Select Subtopic --</option>';
        subtopicSelect.disabled = true;
        if (!topicId) return;
        const subtopics = await fetchSubtopics(topicId);
        await populateSelectOptions(subtopicSelect, subtopics, '-- Select Subtopic --', '');
    });

    // Global preview category dropdown wiring
    globalSubjectSelect.addEventListener('change', async function () {
        subjectSelect.value = this.value;
        const topics = await fetchTopics(this.value);
        await populateSelectOptions(globalTopicSelect, topics, '-- Global Topic (Optional) --', '');
        await populateSelectOptions(topicSelect, topics, '-- Select Topic --', '');
        globalSubtopicSelect.innerHTML = '<option value="">-- Global Subtopic (Optional) --</option>';
        globalSubtopicSelect.disabled = true;
        subtopicSelect.innerHTML = '<option value="">-- Select Subtopic --</option>';
        subtopicSelect.disabled = true;
        renderWorkspace();
    });

    globalTopicSelect.addEventListener('change', async function () {
        topicSelect.value = this.value;
        const subtopics = await fetchSubtopics(this.value);
        await populateSelectOptions(globalSubtopicSelect, subtopics, '-- Global Subtopic (Optional) --', '');
        await populateSelectOptions(subtopicSelect, subtopics, '-- Select Subtopic --', '');
        renderWorkspace();
    });

    globalSubtopicSelect.addEventListener('change', function () {
        subtopicSelect.value = this.value;
        renderWorkspace();
    });

    btnApplyGlobalAll.addEventListener('click', function () {
        if (!globalSubjectSelect.value) {
            Swal.fire({
                icon: 'info',
                title: 'Select a Subject First',
                text: 'Choose a Global Subject above before applying it to all questions.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
            return;
        }
        Swal.fire({
            icon: 'question',
            title: 'Apply Global Category to All Questions?',
            text: 'All questions (including any custom CSV category names) will inherit the Global Subject, Topic, and Subtopic selected above.',
            showCancelButton: true,
            confirmButtonText: 'Yes, Apply to All',
            cancelButtonText: 'Cancel',
            customClass: { confirmButton: 'btn btn-primary mr-1', cancelButton: 'btn btn-outline-secondary' },
            buttonsStyling: false,
        }).then(res => {
            if (!res.isConfirmed) return;
            questionsList.forEach(q => {
                q._catMode = 'global';
                q.subject_id = null;
                q.topic_id = null;
                q.subtopic_id = null;
                q.subject_name = '';
                q.topic_name = '';
                q.subtopic_name = '';
                markEditedFlag(q);
            });
            renderWorkspace();
        });
    });

    // ── Lightbox ────────────────────────────────────────────────────────────
    function openLightbox(src) {
        if (!src) return;
        lightboxImg.src = src;
        lightbox.classList.remove('d-none');
    }
    lightboxClose.addEventListener('click', () => lightbox.classList.add('d-none'));
    lightbox.addEventListener('click', (e) => {
        if (e.target === lightbox) lightbox.classList.add('d-none');
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !lightbox.classList.contains('d-none')) {
            lightbox.classList.add('d-none');
        }
    });

    // ── Dropzone & File Parsing ─────────────────────────────────────────────
    dropzone.addEventListener('click', () => fileInput.click());

    ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
        }, false);
    });

    dropzone.addEventListener('drop', (e) => {
        const files = e.dataTransfer?.files;
        if (files && files.length) {
            handleFileSelect(files[0]);
        }
    });

    fileInput.addEventListener('change', (e) => {
        if (e.target.files.length) {
            handleFileSelect(e.target.files[0]);
        }
    });

    function handleFileSelect(file) {
        const lowerName = file.name.toLowerCase();
        const isDocx = lowerName.endsWith('.docx');
        if (!lowerName.endsWith('.csv') && !lowerName.endsWith('.txt') && !isDocx) {
            Swal.fire({
                icon: 'error',
                title: 'Invalid File',
                text: 'Please upload a valid CSV or DOCX file.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
            return;
        }

        if (isDocx && !subjectSelect.value) {
            Swal.fire({
                icon: 'warning',
                title: 'Subject Required',
                text: 'Please select a Subject before importing a DOCX file.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
            return;
        }

        selectedFile = file;
        importFileName.textContent = file.name;
        importFileSize.textContent = formatBytes(file.size);

        Swal.fire({
            title: 'Parsing File...',
            text: 'Extracting questions, options, and media for preview',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading(),
        });

        const formData = new FormData();
        formData.append('file', selectedFile);
        formData.append('subject_id', subjectSelect.value);
        formData.append('topic_id', topicSelect.value);
        formData.append('subtopic_id', subtopicSelect.value);

        axios.post(ROUTES.parse, formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        })
        .then(async response => {
            Swal.close();
            if (response.data.success) {
                importToken = response.data.import_token;
                sourceFormat = response.data.source_format || (isDocx ? 'docx' : 'csv');
                storageBaseUrl = response.data.storage_base_url || storageBaseUrl;
                totalRows = response.data.total_rows || 0;

                await initPreviewWorkspace(response.data.questions || []);
            }
        })
        .catch(error => {
            Swal.close();
            let errMsg = 'Failed to parse the uploaded file.';
            if (error.response && error.response.data && error.response.data.message) {
                errMsg = error.response.data.message;
            }
            Swal.fire({
                icon: 'error',
                title: 'Parsing Error',
                text: errMsg,
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        });
    }

    // ── Initialize Preview Workspace ────────────────────────────────────────
    async function initPreviewWorkspace(rawQuestions) {
        // Sync global category selectors with upload dropdowns
        globalSubjectSelect.value = subjectSelect.value;
        if (subjectSelect.value) {
            const topics = await fetchTopics(subjectSelect.value);
            await populateSelectOptions(globalTopicSelect, topics, '-- Global Topic (Optional) --', topicSelect.value);
            if (topicSelect.value) {
                const subtopics = await fetchSubtopics(topicSelect.value);
                await populateSelectOptions(globalSubtopicSelect, subtopics, '-- Global Subtopic (Optional) --', subtopicSelect.value);
            } else {
                globalSubtopicSelect.innerHTML = '<option value="">-- Global Subtopic (Optional) --</option>';
                globalSubtopicSelect.disabled = true;
            }
        } else {
            globalTopicSelect.innerHTML = '<option value="">-- Global Topic (Optional) --</option>';
            globalTopicSelect.disabled = true;
            globalSubtopicSelect.innerHTML = '<option value="">-- Global Subtopic (Optional) --</option>';
            globalSubtopicSelect.disabled = true;
        }

        // Normalize client objects & capture original snapshots
        questionsList = rawQuestions.map((raw, idx) => {
            const q = normalizeClientQuestion(raw, idx + 1);
            q._originalSnapshot = deepClone(cleanSnapshotFields(q));
            q._editing = false;
            q._edited = false;
            return q;
        });

        previewFileName.textContent = selectedFile ? selectedFile.name : 'Imported File';
        previewFileSize.textContent = selectedFile ? formatBytes(selectedFile.size) : '';
        previewFormatBadge.textContent = sourceFormat.toUpperCase();

        // Reset filter & display state
        statusFilter = 'all';
        typeFilter = '';
        searchQuery = '';
        currentPage = 1;
        previewSearchInput.value = '';
        previewTypeFilter.value = '';
        updateFilterPillUI();

        // Switch visible views
        uploadSection.classList.add('d-none');
        progressSection.classList.add('d-none');
        logCardRow.classList.add('d-none');
        previewWorkspace.classList.remove('d-none');

        renderWorkspace();
    }

    function normalizeClientQuestion(raw, fallbackRow) {
        const meta = raw.metadata || {};
        const hasCustomNames = Boolean((raw.subject_name && raw.subject_name.trim()) || (raw.topic_name && raw.topic_name.trim()) || (raw.subtopic_name && raw.subtopic_name.trim()));
        const hasExplicitIds = Boolean(raw.subject_id || raw.topic_id || raw.subtopic_id);

        let catMode = 'global';
        if (hasCustomNames) {
            const allMatched = (!raw.subject_name || raw.subject_id) && (!raw.topic_name || raw.topic_id) && (!raw.subtopic_name || raw.subtopic_id);
            catMode = allMatched && hasExplicitIds ? 'dropdown' : 'custom';
        } else if (hasExplicitIds) {
            catMode = 'dropdown';
        }

        return {
            uid: raw.uid || ('q_' + fallbackRow),
            source_row: raw.source_row || fallbackRow,
            included: raw.included !== undefined ? Boolean(raw.included) : true,
            is_manual: Boolean(raw.is_manual),
            title: String(raw.title || ''),
            description: String(raw.description || ''),
            type: String(raw.type || 'single_choice_radio'),
            subject_id: raw.subject_id ? String(raw.subject_id) : '',
            topic_id: raw.topic_id ? String(raw.topic_id) : '',
            subtopic_id: raw.subtopic_id ? String(raw.subtopic_id) : '',
            subject_name: String(raw.subject_name || ''),
            topic_name: String(raw.topic_name || ''),
            subtopic_name: String(raw.subtopic_name || ''),
            _catMode: catMode,
            difficulty: ['easy', 'medium', 'hard'].includes(String(raw.difficulty || '').toLowerCase()) ? String(raw.difficulty).toLowerCase() : 'easy',
            marks: Math.max(1, parseInt(raw.marks || 1, 10) || 1),
            negative_marks: Math.max(0, parseFloat(raw.negative_marks || 0) || 0),
            explanation: String(raw.explanation || ''),
            images: Array.isArray(raw.images) ? [...raw.images] : [],
            explanation_images: Array.isArray(raw.explanation_images) ? [...raw.explanation_images] : [],
            options: Array.isArray(raw.options) ? raw.options.map((opt, oIdx) => ({
                option_text: String(opt.option_text || ''),
                is_correct: Boolean(opt.is_correct),
                option_image: opt.option_image || null,
                letter: opt.letter || String.fromCharCode(65 + (oIdx % 26)),
            })) : [],
            metadata: {
                blank_answers: Array.isArray(meta.blank_answers) ? [...meta.blank_answers] : [],
                matching_pairs: Array.isArray(meta.matching_pairs) ? meta.matching_pairs.map(p => ({ left: String(p.left || ''), right: String(p.right || '') })) : [],
                word_limit: meta.word_limit ? parseInt(meta.word_limit, 10) : '',
                allowed_file_types: Array.isArray(meta.allowed_file_types) && meta.allowed_file_types.length > 0 ? [...meta.allowed_file_types] : ['pdf', 'docx', 'doc', 'jpg', 'png'],
                max_file_size: meta.max_file_size ? parseInt(meta.max_file_size, 10) : 5,
            },
            is_active: raw.is_active !== undefined ? Boolean(raw.is_active) : true,
        };
    }

    function cleanSnapshotFields(q) {
        return {
            included: q.included,
            title: q.title,
            description: q.description,
            type: q.type,
            subject_id: q.subject_id,
            topic_id: q.topic_id,
            subtopic_id: q.subtopic_id,
            subject_name: q.subject_name,
            topic_name: q.topic_name,
            subtopic_name: q.subtopic_name,
            _catMode: q._catMode,
            difficulty: q.difficulty,
            marks: q.marks,
            negative_marks: q.negative_marks,
            explanation: q.explanation,
            images: q.images,
            explanation_images: q.explanation_images,
            options: q.options,
            metadata: q.metadata,
            is_active: q.is_active,
        };
    }

    function markEditedFlag(q) {
        if (!q._originalSnapshot) {
            q._edited = true;
            return;
        }
        q._edited = JSON.stringify(cleanSnapshotFields(q)) !== JSON.stringify(q._originalSnapshot);
    }

    // ── Category Resolution Display Helper ──────────────────────────────────
    function resolveCategoryDisplay(q) {
        const globalSubName = globalSubjectSelect.value ? (globalSubjectSelect.options[globalSubjectSelect.selectedIndex]?.text || '') : '';
        const globalTopicName = globalTopicSelect.value ? (globalTopicSelect.options[globalTopicSelect.selectedIndex]?.text || '') : '';
        const globalSubtopicName = globalSubtopicSelect.value ? (globalSubtopicSelect.options[globalSubtopicSelect.selectedIndex]?.text || '') : '';

        if (q._catMode === 'global') {
            return {
                isGlobal: true,
                hasSubject: Boolean(globalSubjectSelect.value),
                parts: [globalSubName, globalTopicName, globalSubtopicName].filter(Boolean),
                isNewSubject: false,
                isNewTopic: false,
                isNewSubtopic: false,
            };
        }

        if (q._catMode === 'dropdown') {
            const subObj = SUBJECTS_LIST.find(s => String(s.id) === String(q.subject_id));
            const subLabel = subObj ? subObj.title : (q.subject_name || '');
            const topicObj = q.subject_id && topicsCache[q.subject_id] ? topicsCache[q.subject_id].find(t => String(t.id) === String(q.topic_id)) : null;
            const topicLabel = topicObj ? topicObj.name : (q.topic_name || '');
            const stObj = q.topic_id && subtopicsCache[q.topic_id] ? subtopicsCache[q.topic_id].find(t => String(t.id) === String(q.subtopic_id)) : null;
            const stLabel = stObj ? stObj.name : (q.subtopic_name || '');

            const useGlobal = !subLabel && Boolean(globalSubjectSelect.value);
            return {
                isGlobal: useGlobal,
                hasSubject: Boolean(subLabel || globalSubjectSelect.value),
                parts: useGlobal ? [globalSubName, globalTopicName, globalSubtopicName].filter(Boolean) : [subLabel, topicLabel, stLabel].filter(Boolean),
                isNewSubject: false,
                isNewTopic: false,
                isNewSubtopic: false,
            };
        }

        // Custom text names mode
        const subName = q.subject_name.trim();
        const topName = q.topic_name.trim();
        const subTopName = q.subtopic_name.trim();
        if (!subName) {
            return {
                isGlobal: true,
                hasSubject: Boolean(globalSubjectSelect.value),
                parts: [globalSubName, globalTopicName, globalSubtopicName].filter(Boolean),
                isNewSubject: false,
                isNewTopic: false,
                isNewSubtopic: false,
            };
        }

        return {
            isGlobal: false,
            hasSubject: true,
            parts: [subName, topName, subTopName].filter(Boolean),
            isNewSubject: Boolean(subName && !q.subject_id),
            isNewTopic: Boolean(topName && !q.topic_id),
            isNewSubtopic: Boolean(subTopName && !q.subtopic_id),
        };
    }

    // ── Client-Side Validation Engine ───────────────────────────────────────
    function validateQuestion(q) {
        const errors = [];
        const warnings = [];
        const title = (q.title || '').trim();
        const type = (q.type || '').trim();

        if (!title) {
            errors.push('Question title is missing.');
        }
        if (!type || !QUESTION_TYPES[type]) {
            errors.push(`Invalid question type: "${type || 'empty'}".`);
        }

        if (isChoiceType(type)) {
            const validOpts = (q.options || []).filter(o => (o.option_text && o.option_text.trim() !== '') || o.option_image);
            if (validOpts.length < 2) {
                errors.push('Choice question requires at least 2 options.');
            }
            const correctCount = validOpts.filter(o => o.is_correct).length;
            if (validOpts.length > 0 && correctCount === 0) {
                errors.push('Mark at least 1 correct option.');
            }
            if ((type === 'single_choice_radio' || type === 'single_choice_dropdown') && correctCount > 1) {
                warnings.push(`${correctCount} options are marked correct on a Single Choice question.`);
            }
            if (type === 'picture_choice') {
                const missingImg = validOpts.some(o => !o.option_image);
                if (missingImg) {
                    warnings.push('One or more picture options do not have an image attached.');
                }
            }
        } else if (type === 'fill_in_the_blanks') {
            const blanks = (q.metadata?.blank_answers || []).filter(b => String(b).trim() !== '');
            if (blanks.length === 0) {
                errors.push('Add at least 1 expected blank answer.');
            }
            const hasBlankInDesc = q.description && (q.description.includes('___') || /\[blank\]/i.test(q.description));
            const promptText = hasBlankInDesc ? q.description : q.title;
            const slotCount = ((promptText || '').match(/_{3,}|\[blank\]/gi) || []).length;
            if (blanks.length > 0 && slotCount === 0) {
                warnings.push('No ___ placeholder found in the question text.');
            } else if (blanks.length > 0 && slotCount !== blanks.length) {
                warnings.push(`Text has ${slotCount} blank(s) (___) while ${blanks.length} answer(s) are defined.`);
            }
        } else if (isMatchingType(type)) {
            const pairs = q.metadata?.matching_pairs || [];
            const validPairs = pairs.filter(p => (p.left || '').trim() !== '' && (p.right || '').trim() !== '');
            const partialPairs = pairs.filter(p => ((p.left || '').trim() !== '') !== ((p.right || '').trim() !== ''));
            if (partialPairs.length > 0) {
                errors.push('Complete or remove partial matching pairs with an empty side.');
            }
            if (validPairs.length === 0) {
                errors.push('Add at least 1 matching pair.');
            } else if (validPairs.length < 2) {
                warnings.push('At least 2 matching pairs are recommended.');
            }
        }

        if (title.length > 255) {
            warnings.push(`Title is ${title.length} chars (DB limit 255 — full text stays in Description).`);
        }

        const catInfo = resolveCategoryDisplay(q);
        if (!catInfo.hasSubject) {
            warnings.push('No Subject selected (neither question-level nor Global fallback).');
        }
        if (catInfo.isNewSubject || catInfo.isNewTopic || catInfo.isNewSubtopic) {
            warnings.push('New Subject/Topic/Subtopic name will be auto-created during import.');
        }

        if (q.is_active === false) {
            warnings.push('Question is marked Inactive.');
        }

        const status = errors.length > 0 ? 'error' : (warnings.length > 0 ? 'warning' : 'ready');
        return { errors, warnings, status };
    }

    // ── Summary Stats & Filtering ───────────────────────────────────────────
    function computeSummaryStats() {
        let total = questionsList.length;
        let included = 0;
        let excluded = 0;
        let ready = 0;
        let withErrors = 0;
        let withWarnings = 0;
        let totalMarks = 0;

        questionsList.forEach(q => {
            const v = validateQuestion(q);
            if (!q.included) {
                excluded++;
                return;
            }
            included++;
            totalMarks += Math.max(1, parseInt(q.marks || 1, 10) || 1);
            if (v.errors.length > 0) {
                withErrors++;
            } else if (v.warnings.length > 0) {
                withWarnings++;
            } else {
                ready++;
            }
        });

        return { total, included, excluded, ready, withErrors, withWarnings, totalMarks };
    }

    function updateSummaryUI() {
        const stats = computeSummaryStats();
        statChipTotal.textContent = stats.total;
        statChipIncluded.textContent = stats.included;
        statChipReady.textContent = stats.ready;
        statChipErrors.textContent = stats.withErrors;
        statChipWarnings.textContent = stats.withWarnings;
        statChipExcluded.textContent = stats.excluded;
        statChipMarks.textContent = stats.totalMarks;

        btnStartImportCount.textContent = stats.included;
        btnPreviewStartImport.disabled = stats.included === 0;
    }

    function getFilteredQuestions() {
        const query = searchQuery.trim().toLowerCase();
        return questionsList.filter(q => {
            const v = validateQuestion(q);
            if (statusFilter === 'ready' && (!q.included || v.status !== 'ready')) return false;
            if (statusFilter === 'issues' && (!q.included || (v.errors.length === 0 && v.warnings.length === 0))) return false;
            if (statusFilter === 'errors' && (!q.included || v.errors.length === 0)) return false;
            if (statusFilter === 'warnings' && (!q.included || v.warnings.length === 0)) return false;
            if (statusFilter === 'excluded' && q.included) return false;

            if (typeFilter && q.type !== typeFilter) return false;

            if (query) {
                const cat = resolveCategoryDisplay(q).parts.join(' ').toLowerCase();
                const optText = (q.options || []).map(o => o.option_text).join(' ').toLowerCase();
                const blankText = (q.metadata?.blank_answers || []).join(' ').toLowerCase();
                const matchText = (q.metadata?.matching_pairs || []).map(p => `${p.left} ${p.right}`).join(' ').toLowerCase();
                const haystack = `${q.title} ${q.description} ${q.explanation} ${cat} ${optText} ${blankText} ${matchText} row ${q.source_row}`.toLowerCase();
                if (!haystack.includes(query)) return false;
            }
            return true;
        });
    }

    // ── Render Single Question Preview Content (Used in Card & Live Editor) ─
    function buildQuestionPreviewHtml(q, indexLabel) {
        const validation = validateQuestion(q);
        const isKeyMode = perspective === 'key';

        let issuesHtml = '';
        if (validation.errors.length > 0) {
            issuesHtml += `<div class="imp-issues-box is-error">
                <strong><i class="feather icon-alert-octagon mr-25"></i>Fix Before Import:</strong>
                <ul class="mb-0 pl-2 mt-25">${validation.errors.map(e => `<li>${escapeHtml(e)}</li>`).join('')}</ul>
            </div>`;
        }
        if (validation.warnings.length > 0) {
            issuesHtml += `<div class="imp-issues-box is-warning">
                <strong><i class="feather icon-alert-triangle mr-25"></i>Notes / Advisories:</strong>
                <ul class="mb-0 pl-2 mt-25">${validation.warnings.map(w => `<li>${escapeHtml(w)}</li>`).join('')}</ul>
            </div>`;
        }

        // Stem / Title / Description
        const cleanTitle = (q.title || '').trim();
        const cleanDesc = (q.description || '').trim();
        const titleHtml = q.type === 'fill_in_the_blanks' && (cleanTitle.includes('___') || /\[blank\]/i.test(cleanTitle))
            ? renderInlineBlanksHtml(cleanTitle, q.metadata?.blank_answers || [], isKeyMode)
            : escapeHtml(cleanTitle || '(Untitled Question)').replace(/\n/g, '<br>');

        let descHtml = '';
        const showDesc = cleanDesc !== '' && cleanDesc !== cleanTitle;
        if (showDesc) {
            if (q.type === 'fill_in_the_blanks' && (cleanDesc.includes('___') || /\[blank\]/i.test(cleanDesc))) {
                descHtml = `<div class="imp-q-desc">${renderInlineBlanksHtml(cleanDesc, q.metadata?.blank_answers || [], isKeyMode)}</div>`;
            } else {
                descHtml = `<div class="imp-q-desc">${renderSafeRichText(cleanDesc)}</div>`;
            }
        }

        // Question Images
        let imagesHtml = '';
        if (q.images && q.images.length > 0) {
            imagesHtml = `<div class="imp-media-grid">` + q.images.map(path => {
                const url = resolveStorageUrl(path);
                return `<div class="imp-media-thumb"><img src="${escapeHtml(url)}" alt="Question image" class="imp-zoomable-img"></div>`;
            }).join('') + `</div>`;
        }

        // Type-Specific Answer Preview
        let answerHtml = '';
        if (q.type === 'single_choice_radio' || q.type === 'multiple_choice') {
            const isMulti = q.type === 'multiple_choice';
            const opts = q.options || [];
            if (opts.length === 0) {
                answerHtml = `<div class="text-muted font-italic font-small-3">No answer options configured yet.</div>`;
            } else {
                answerHtml = `<div class="imp-options-list">` + opts.map((opt, idx) => {
                    const letter = String.fromCharCode(65 + (idx % 26));
                    const highlightCorrect = isKeyMode && opt.is_correct;
                    const optImgUrl = opt.option_image ? resolveStorageUrl(opt.option_image) : '';
                    return `
                        <div class="imp-opt-row ${highlightCorrect ? 'is-correct' : ''}">
                            <span class="imp-opt-marker ${isMulti ? 'is-checkbox' : 'is-radio'}">
                                ${highlightCorrect ? '<i class="feather icon-check"></i>' : ''}
                            </span>
                            <span class="imp-opt-letter">${letter}.</span>
                            ${optImgUrl ? `<img src="${escapeHtml(optImgUrl)}" alt="Option ${letter}" class="imp-opt-img-mini imp-zoomable-img">` : ''}
                            <span class="flex-grow-1" style="word-break: break-word;">${opt.option_text ? escapeHtml(opt.option_text) : '<span class="text-muted font-italic">(Empty text)</span>'}</span>
                            ${highlightCorrect ? `<span class="imp-opt-correct-tag"><i class="feather icon-check mr-25"></i>Correct</span>` : ''}
                        </div>
                    `;
                }).join('') + `</div>`;
            }
        } else if (q.type === 'single_choice_dropdown') {
            const opts = q.options || [];
            if (opts.length === 0) {
                answerHtml = `<div class="text-muted font-italic font-small-3">No dropdown options configured yet.</div>`;
            } else {
                answerHtml = `
                    <div class="mb-75 mt-50">
                        <select class="form-control form-control-sm" style="max-width: 380px;">
                            <option value="">-- Select an answer --</option>
                            ${opts.map((opt, idx) => `<option>${String.fromCharCode(65 + (idx % 26))}. ${escapeHtml(opt.option_text || '')}</option>`).join('')}
                        </select>
                    </div>
                    <div class="imp-options-list">
                        ${opts.map((opt, idx) => {
                            const letter = String.fromCharCode(65 + (idx % 26));
                            const highlightCorrect = isKeyMode && opt.is_correct;
                            return `
                                <div class="imp-opt-row py-50 ${highlightCorrect ? 'is-correct' : ''}">
                                    <span class="imp-opt-letter">${letter}.</span>
                                    <span class="flex-grow-1">${escapeHtml(opt.option_text || '(Empty)')}</span>
                                    ${highlightCorrect ? `<span class="imp-opt-correct-tag"><i class="feather icon-check mr-25"></i>Correct</span>` : ''}
                                </div>
                            `;
                        }).join('')}
                    </div>
                `;
            }
        } else if (q.type === 'picture_choice') {
            const opts = q.options || [];
            if (opts.length === 0) {
                answerHtml = `<div class="text-muted font-italic font-small-3">No picture options configured yet.</div>`;
            } else {
                answerHtml = `<div class="imp-pic-grid">` + opts.map((opt, idx) => {
                    const letter = String.fromCharCode(65 + (idx % 26));
                    const highlightCorrect = isKeyMode && opt.is_correct;
                    const optImgUrl = opt.option_image ? resolveStorageUrl(opt.option_image) : '';
                    return `
                        <div class="imp-pic-card ${highlightCorrect ? 'is-correct' : ''}">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="font-weight-bold">${letter}. ${escapeHtml(opt.option_text || '')}</span>
                                ${highlightCorrect ? `<span class="badge badge-success font-small-1">Correct</span>` : ''}
                            </div>
                            ${optImgUrl
                                ? `<img src="${escapeHtml(optImgUrl)}" alt="Option ${letter}" class="imp-zoomable-img">`
                                : `<div class="text-center text-muted font-small-2 py-2 border rounded mt-1">No Image</div>`}
                        </div>
                    `;
                }).join('') + `</div>`;
            }
        } else if (q.type === 'fill_in_the_blanks') {
            const blanks = (q.metadata?.blank_answers || []).filter(b => String(b).trim() !== '');
            if (isKeyMode && blanks.length > 0) {
                answerHtml = `
                    <div class="imp-key-box">
                        <div class="font-weight-bold mb-50"><i class="feather icon-check-square mr-25"></i>Expected Blank Answers</div>
                        <div class="d-flex flex-wrap" style="gap: 6px;">
                            ${blanks.map((ans, idx) => `<span class="imp-answer-chip">Blank ${idx + 1}: ${escapeHtml(ans)}</span>`).join('')}
                        </div>
                    </div>
                `;
            } else if (!isKeyMode) {
                answerHtml = `<div class="p-1 rounded border text-muted font-small-3"><i class="feather icon-edit-3 mr-50"></i>Student types blank answer(s) here.</div>`;
            }
        } else if (isMatchingType(q.type)) {
            const pairs = q.metadata?.matching_pairs || [];
            if (pairs.length === 0) {
                answerHtml = `<div class="text-muted font-italic font-small-3">No matching pairs configured yet.</div>`;
            } else if (isKeyMode) {
                answerHtml = `<div class="mt-75">` + pairs.map((p, idx) => `
                    <div class="imp-match-row">
                        <span class="badge badge-light-secondary">${idx + 1}</span>
                        <span class="imp-match-left">${escapeHtml(p.left || '—')}</span>
                        <i class="feather icon-arrow-right text-success"></i>
                        <span class="imp-match-right">${escapeHtml(p.right || '—')}</span>
                    </div>
                `).join('') + `</div>`;
            } else {
                answerHtml = `<div class="mt-75">` + pairs.map((p, idx) => `
                    <div class="imp-match-row">
                        <span class="badge badge-light-secondary">${idx + 1}</span>
                        <span class="imp-match-left">${escapeHtml(p.left || '—')}</span>
                        <i class="feather icon-arrow-right text-primary"></i>
                        <span class="text-muted font-italic flex-grow-1">${q.type === 'matching_drag_drop' ? 'Drop match here' : 'Select match'}</span>
                    </div>
                `).join('') + `</div>`;
            }
        } else if (q.type === 'free_text') {
            const wl = q.metadata?.word_limit;
            answerHtml = `
                <div class="p-1 rounded border text-muted font-small-3">
                    <i class="feather icon-align-left mr-50"></i>Student essay / free text response box
                    ${wl ? `<span class="badge badge-light-primary ml-1">Word Limit: ${escapeHtml(wl)}</span>` : ''}
                </div>
            `;
        } else if (q.type === 'file_upload') {
            const types = (q.metadata?.allowed_file_types || []).join(', ').toUpperCase() || 'ANY';
            const maxMb = q.metadata?.max_file_size || 5;
            answerHtml = `
                <div class="p-1 rounded border text-muted font-small-3">
                    <i class="feather icon-upload-cloud mr-50"></i>Student file upload area &bull;
                    <strong>${escapeHtml(types)}</strong> &bull; Max <strong>${escapeHtml(maxMb)} MB</strong>
                </div>
            `;
        }

        // Explanation (in Answer Key mode)
        let expHtml = '';
        const hasExpText = (q.explanation || '').trim() !== '';
        const hasExpImages = q.explanation_images && q.explanation_images.length > 0;
        if (isKeyMode && (hasExpText || hasExpImages)) {
            expHtml = `
                <div class="imp-explanation-box">
                    <div class="font-weight-bold mb-25"><i class="feather icon-info mr-25"></i>Explanation</div>
                    ${hasExpText ? `<div>${renderSafeRichText(q.explanation)}</div>` : ''}
                    ${hasExpImages ? `<div class="imp-media-grid mt-50">${q.explanation_images.map(p => `<div class="imp-media-thumb"><img src="${escapeHtml(resolveStorageUrl(p))}" alt="Explanation" class="imp-zoomable-img"></div>`).join('')}</div>` : ''}
                </div>
            `;
        }

        return `
            ${issuesHtml}
            <div class="imp-q-title">${titleHtml}</div>
            ${descHtml}
            ${imagesHtml}
            ${answerHtml}
            ${expHtml}
        `;
    }

    // ── Build Inline Editor HTML for a Question ─────────────────────────────
    function buildQuestionEditorHtml(q) {
        const uid = q.uid;
        const typeOptions = Object.entries(QUESTION_TYPES).map(([k, label]) =>
            `<option value="${escapeHtml(k)}" ${q.type === k ? 'selected' : ''}>${escapeHtml(label)}</option>`
        ).join('');
        const diffOptions = Object.entries(DIFFICULTIES).map(([k, label]) =>
            `<option value="${escapeHtml(k)}" ${q.difficulty === k ? 'selected' : ''}>${escapeHtml(label)}</option>`
        ).join('');

        // Quick 1-click smart fixes
        const quickFixes = [];
        if ((q.type === 'single_choice_radio' || q.type === 'single_choice_dropdown') && (q.options || []).filter(o => o.is_correct).length > 1) {
            quickFixes.push(`<button type="button" class="btn btn-sm btn-outline-primary imp-quick-fix" data-fix="convert-mc" data-uid="${uid}">
                <i class="feather icon-check-square mr-25"></i>Convert to Multiple Choice
            </button>`);
        }
        if ((q.title || '').length > 255) {
            quickFixes.push(`<button type="button" class="btn btn-sm btn-outline-warning imp-quick-fix" data-fix="trim-title" data-uid="${uid}">
                <i class="feather icon-scissors mr-25"></i>Move Full Text to Description &amp; Shorten Title
            </button>`);
        }
        if (q.type === 'fill_in_the_blanks') {
            const hasBlankInDesc = q.description && (q.description.includes('___') || /\[blank\]/i.test(q.description));
            const promptText = hasBlankInDesc ? q.description : q.title;
            const slotCount = ((promptText || '').match(/_{3,}|\[blank\]/gi) || []).length;
            const ansCount = (q.metadata?.blank_answers || []).length;
            if (slotCount > 0 && slotCount !== ansCount) {
                quickFixes.push(`<button type="button" class="btn btn-sm btn-outline-info imp-quick-fix" data-fix="sync-blanks" data-uid="${uid}">
                    <i class="feather icon-refresh-cw mr-25"></i>Sync Blank Inputs (${slotCount} slots)
                </button>`);
            }
        }

        const quickFixBar = quickFixes.length > 0
            ? `<div class="alert alert-light border d-flex flex-wrap align-items-center mb-1 py-75 px-1" style="gap: 8px;">
                    <span class="font-small-2 font-weight-bold mr-50"><i class="feather icon-zap text-warning mr-25"></i>Quick Fix:</span>
                    ${quickFixes.join('')}
               </div>`
            : '';

        // Category Editor Section
        const subjectDropdownOpts = SUBJECTS_LIST.map(s =>
            `<option value="${s.id}" ${String(q.subject_id) === String(s.id) ? 'selected' : ''}>${escapeHtml(s.title)}</option>`
        ).join('');

        let categorySectionHtml = `
            <div class="imp-editor-section">
                <div class="imp-editor-section-title">
                    <span><i class="feather icon-folder mr-25"></i>Category Assignment</span>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-sm ${q._catMode === 'global' ? 'btn-primary' : 'btn-outline-secondary'} imp-cat-mode-btn" data-mode="global" data-uid="${uid}">Global Default</button>
                        <button type="button" class="btn btn-sm ${q._catMode === 'dropdown' ? 'btn-primary' : 'btn-outline-secondary'} imp-cat-mode-btn" data-mode="dropdown" data-uid="${uid}">Pick Existing</button>
                        <button type="button" class="btn btn-sm ${q._catMode === 'custom' ? 'btn-primary' : 'btn-outline-secondary'} imp-cat-mode-btn" data-mode="custom" data-uid="${uid}">Custom / New Name</button>
                    </div>
                </div>
        `;

        if (q._catMode === 'global') {
            const cat = resolveCategoryDisplay(q);
            categorySectionHtml += `
                <div class="font-small-3 text-muted">
                    Inherits Global Fallback:
                    <strong class="text-dark">${cat.parts.length ? escapeHtml(cat.parts.join(' › ')) : 'Not Selected'}</strong>
                </div>
            `;
        } else if (q._catMode === 'dropdown') {
            categorySectionHtml += `
                <div class="row">
                    <div class="col-md-4 mb-50">
                        <label class="font-small-2 font-weight-bold mb-25">Subject</label>
                        <select class="form-control form-control-sm imp-q-subject-sel" data-uid="${uid}">
                            <option value="">-- Use Global --</option>
                            ${subjectDropdownOpts}
                        </select>
                    </div>
                    <div class="col-md-4 mb-50">
                        <label class="font-small-2 font-weight-bold mb-25">Topic</label>
                        <select class="form-control form-control-sm imp-q-topic-sel" data-uid="${uid}" ${!q.subject_id ? 'disabled' : ''}>
                            <option value="">-- Use Global / None --</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-50">
                        <label class="font-small-2 font-weight-bold mb-25">Subtopic</label>
                        <select class="form-control form-control-sm imp-q-subtopic-sel" data-uid="${uid}" ${!q.topic_id ? 'disabled' : ''}>
                            <option value="">-- Use Global / None --</option>
                        </select>
                    </div>
                </div>
            `;
        } else {
            categorySectionHtml += `
                <div class="row">
                    <div class="col-md-4 mb-50">
                        <label class="font-small-2 font-weight-bold mb-25">Subject Name</label>
                        <input type="text" class="form-control form-control-sm imp-live-input" data-field="subject_name" data-uid="${uid}" value="${escapeHtml(q.subject_name)}" placeholder="e.g. Mathematics">
                    </div>
                    <div class="col-md-4 mb-50">
                        <label class="font-small-2 font-weight-bold mb-25">Topic Name</label>
                        <input type="text" class="form-control form-control-sm imp-live-input" data-field="topic_name" data-uid="${uid}" value="${escapeHtml(q.topic_name)}" placeholder="e.g. Algebra">
                    </div>
                    <div class="col-md-4 mb-50">
                        <label class="font-small-2 font-weight-bold mb-25">Subtopic Name</label>
                        <input type="text" class="form-control form-control-sm imp-live-input" data-field="subtopic_name" data-uid="${uid}" value="${escapeHtml(q.subtopic_name)}" placeholder="Optional subtopic">
                    </div>
                </div>
                <small class="text-muted">Matching existing names are reused; missing names are created automatically upon import.</small>
            `;
        }
        categorySectionHtml += `</div>`;

        // Answer Configuration Section (depends on q.type)
        const answerEditorHtml = buildAnswerEditorHtml(q);

        // Question Images Editor
        const qImagesThumbs = (q.images || []).map((path, i) => `
            <div class="imp-media-thumb">
                <img src="${escapeHtml(resolveStorageUrl(path))}" alt="Question image" class="imp-zoomable-img">
                <button type="button" class="imp-media-remove imp-remove-img" data-target="question" data-idx="${i}" data-uid="${uid}" title="Remove image">&times;</button>
            </div>
        `).join('');

        // Explanation Images Editor
        const expImagesThumbs = (q.explanation_images || []).map((path, i) => `
            <div class="imp-media-thumb">
                <img src="${escapeHtml(resolveStorageUrl(path))}" alt="Explanation image" class="imp-zoomable-img">
                <button type="button" class="imp-media-remove imp-remove-img" data-target="explanation" data-idx="${i}" data-uid="${uid}" title="Remove image">&times;</button>
            </div>
        `).join('');

        const titleLen = (q.title || '').length;

        return `
            <div class="imp-editor-grid">
                <!-- Left: Interactive Editor Form -->
                <div class="imp-editor-pane" id="editor-pane-${uid}">
                    ${quickFixBar}

                    <div class="imp-editor-section">
                        <div class="imp-editor-section-title">
                            <span><i class="feather icon-edit-3 mr-25"></i>Question Prompt &amp; Settings</span>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input imp-active-toggle" id="active_${uid}" data-uid="${uid}" ${q.is_active ? 'checked' : ''}>
                                <label class="custom-control-label font-small-2" for="active_${uid}">Active</label>
                            </div>
                        </div>

                        <div class="form-group mb-1">
                            <div class="d-flex justify-content-between align-items-center mb-25">
                                <label class="font-small-2 font-weight-bold mb-0">Question Title / Prompt <span class="text-danger">*</span></label>
                                <small class="${titleLen > 255 ? 'text-warning font-weight-bold' : 'text-muted'}" id="title-counter-${uid}">${titleLen} / 255 chars</small>
                            </div>
                            <textarea class="form-control form-control-sm imp-live-input" data-field="title" data-uid="${uid}" rows="2" placeholder="Enter question text...">${escapeHtml(q.title)}</textarea>
                        </div>

                        <div class="form-group mb-1">
                            <div class="d-flex justify-content-between align-items-center mb-25">
                                <label class="font-small-2 font-weight-bold mb-0">Description / Full Prompt (Optional)</label>
                                <button type="button" class="btn btn-link btn-sm p-0 font-small-1 imp-copy-title-desc" data-uid="${uid}">Copy from Title</button>
                            </div>
                            <textarea class="form-control form-control-sm imp-live-input" data-field="description" data-uid="${uid}" rows="2" placeholder="Optional extended prompt, passage, or instructions (supports HTML)...">${escapeHtml(q.description)}</textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-5 col-sm-6 mb-50">
                                <label class="font-small-2 font-weight-bold mb-25">Question Type</label>
                                <select class="form-control form-control-sm imp-type-select" data-uid="${uid}">
                                    ${typeOptions}
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-50">
                                <label class="font-small-2 font-weight-bold mb-25">Difficulty</label>
                                <select class="form-control form-control-sm imp-difficulty-select" data-uid="${uid}">
                                    ${diffOptions}
                                </select>
                            </div>
                            <div class="col-md-2 col-6 mb-50">
                                <label class="font-small-2 font-weight-bold mb-25">Marks</label>
                                <input type="number" min="1" class="form-control form-control-sm imp-live-input" data-field="marks" data-uid="${uid}" value="${escapeHtml(q.marks)}">
                            </div>
                            <div class="col-md-2 col-6 mb-50">
                                <label class="font-small-2 font-weight-bold mb-25">Neg. Marks</label>
                                <input type="number" min="0" step="0.25" class="form-control form-control-sm imp-live-input" data-field="negative_marks" data-uid="${uid}" value="${escapeHtml(q.negative_marks)}">
                            </div>
                        </div>
                    </div>

                    ${categorySectionHtml}

                    <div id="editor-answer-section-${uid}">
                        ${answerEditorHtml}
                    </div>

                    <div class="imp-editor-section">
                        <div class="imp-editor-section-title">
                            <span><i class="feather icon-image mr-25"></i>Question Images</span>
                            <label class="btn btn-outline-primary btn-sm mb-0 py-25 px-75" style="cursor:pointer;">
                                <i class="feather icon-upload mr-25"></i>Add Image
                                <input type="file" class="d-none imp-upload-img-input" data-target="question" data-uid="${uid}" accept="image/*" multiple>
                            </label>
                        </div>
                        <div class="imp-media-grid mb-0">
                            ${qImagesThumbs || '<span class="text-muted font-small-2">No question images attached.</span>'}
                        </div>
                    </div>

                    <div class="imp-editor-section mb-0">
                        <div class="imp-editor-section-title">
                            <span><i class="feather icon-info mr-25"></i>Explanation &amp; Feedback</span>
                            <label class="btn btn-outline-info btn-sm mb-0 py-25 px-75" style="cursor:pointer;">
                                <i class="feather icon-upload mr-25"></i>Add Explanation Image
                                <input type="file" class="d-none imp-upload-img-input" data-target="explanation" data-uid="${uid}" accept="image/*" multiple>
                            </label>
                        </div>
                        <textarea class="form-control form-control-sm imp-live-input mb-1" data-field="explanation" data-uid="${uid}" rows="2" placeholder="Optional explanation shown to students in review/answer key...">${escapeHtml(q.explanation)}</textarea>
                        <div class="imp-media-grid mb-0">
                            ${expImagesThumbs}
                        </div>
                    </div>
                </div>

                <!-- Right: Live Synchronized Preview -->
                <div class="imp-live-preview-pane">
                    <div class="imp-live-kicker">
                        <span><i class="feather icon-eye mr-25"></i>Live Question Preview (${perspective === 'key' ? 'Answer Key' : 'Student View'})</span>
                        <span class="badge badge-light-primary">${escapeHtml(QUESTION_TYPES[q.type] || q.type)}</span>
                    </div>
                    <div id="live-preview-${uid}">
                        ${buildQuestionPreviewHtml(q)}
                    </div>
                </div>
            </div>
        `;
    }

    function buildAnswerEditorHtml(q) {
        const uid = q.uid;
        if (isChoiceType(q.type)) {
            const isSingle = ['single_choice_radio', 'single_choice_dropdown'].includes(q.type);
            const opts = q.options || [];
            const rowsHtml = opts.map((opt, idx) => {
                const letter = String.fromCharCode(65 + (idx % 26));
                const optImgUrl = opt.option_image ? resolveStorageUrl(opt.option_image) : '';
                return `
                    <div class="imp-edit-opt-row ${opt.is_correct ? 'is-correct-row' : ''}">
                        <span class="imp-opt-letter-badge">${letter}</span>
                        <div class="custom-control ${isSingle ? 'custom-radio' : 'custom-checkbox'} mr-25">
                            <input type="${isSingle ? 'radio' : 'checkbox'}"
                                class="custom-control-input imp-opt-correct-toggle"
                                id="opt_correct_${uid}_${idx}"
                                name="opt_correct_${uid}${isSingle ? '' : '[]'}"
                                data-opt-idx="${idx}"
                                data-uid="${uid}"
                                ${opt.is_correct ? 'checked' : ''}>
                            <label class="custom-control-label font-small-2 font-weight-bold" for="opt_correct_${uid}_${idx}">Correct</label>
                        </div>
                        <input type="text"
                            class="form-control form-control-sm flex-grow-1 imp-opt-text-input"
                            style="min-width: 160px;"
                            data-opt-idx="${idx}"
                            data-uid="${uid}"
                            value="${escapeHtml(opt.option_text)}"
                            placeholder="Option ${letter} text...">
                        ${optImgUrl ? `
                            <img src="${escapeHtml(optImgUrl)}" alt="Opt ${letter}" class="imp-opt-img-mini imp-zoomable-img">
                            <button type="button" class="btn btn-sm btn-outline-danger py-25 px-50 imp-remove-opt-img" data-opt-idx="${idx}" data-uid="${uid}" title="Remove option image">
                                <i class="feather icon-slash"></i>
                            </button>
                        ` : ''}
                        <label class="btn btn-sm btn-outline-secondary py-25 px-50 mb-0" title="Upload Option Image" style="cursor:pointer;">
                            <i class="feather icon-image"></i>
                            <input type="file" class="d-none imp-upload-opt-img-input" data-opt-idx="${idx}" data-uid="${uid}" accept="image/*">
                        </label>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-sm btn-outline-secondary py-25 px-50 imp-move-opt" data-dir="up" data-opt-idx="${idx}" data-uid="${uid}" ${idx === 0 ? 'disabled' : ''} title="Move Up">
                                <i class="feather icon-arrow-up"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-25 px-50 imp-move-opt" data-dir="down" data-opt-idx="${idx}" data-uid="${uid}" ${idx === opts.length - 1 ? 'disabled' : ''} title="Move Down">
                                <i class="feather icon-arrow-down"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger py-25 px-50 imp-remove-opt" data-opt-idx="${idx}" data-uid="${uid}" title="Delete Option">
                                <i class="feather icon-trash-2"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');

            return `
                <div class="imp-editor-section">
                    <div class="imp-editor-section-title">
                        <span><i class="feather icon-list mr-25"></i>Answer Options (${opts.length})</span>
                        <button type="button" class="btn btn-sm btn-outline-primary py-25 px-75 imp-add-opt" data-uid="${uid}">
                            <i class="feather icon-plus mr-25"></i>Add Option
                        </button>
                    </div>
                    ${rowsHtml || '<div class="text-muted font-small-2 mb-50">No options yet. Click "Add Option" to add choices.</div>'}
                </div>
            `;
        }

        if (q.type === 'fill_in_the_blanks') {
            const blanks = q.metadata?.blank_answers || [];
            const blanksHtml = blanks.map((ans, idx) => `
                <div class="d-flex align-items-center mb-50" style="gap: 8px;">
                    <span class="badge badge-light-primary" style="min-width: 68px;">Blank ${idx + 1}</span>
                    <input type="text" class="form-control form-control-sm imp-blank-input" data-blank-idx="${idx}" data-uid="${uid}" value="${escapeHtml(ans)}" placeholder="Expected answer for blank ${idx + 1}">
                    <button type="button" class="btn btn-sm btn-outline-danger py-25 px-50 imp-remove-blank" data-blank-idx="${idx}" data-uid="${uid}" title="Remove Blank">
                        <i class="feather icon-x"></i>
                    </button>
                </div>
            `).join('');

            return `
                <div class="imp-editor-section">
                    <div class="imp-editor-section-title">
                        <span><i class="feather icon-edit-2 mr-25"></i>Fill in the Blanks Answers</span>
                        <div class="d-flex flex-wrap" style="gap: 5px;">
                            <button type="button" class="btn btn-sm btn-outline-secondary py-25 px-75 imp-insert-blank-token" data-target="title" data-uid="${uid}">+ Insert ___ in Title</button>
                            <button type="button" class="btn btn-sm btn-outline-primary py-25 px-75 imp-add-blank" data-uid="${uid}"><i class="feather icon-plus mr-25"></i>Add Blank</button>
                        </div>
                    </div>
                    ${blanksHtml || '<div class="text-muted font-small-2">No blank answers configured. Click "Add Blank" above.</div>'}
                </div>
            `;
        }

        if (isMatchingType(q.type)) {
            const pairs = q.metadata?.matching_pairs || [];
            const pairsHtml = pairs.map((p, idx) => `
                <div class="row align-items-center mb-50 no-gutters" style="gap: 6px;">
                    <div class="col">
                        <input type="text" class="form-control form-control-sm imp-pair-input" data-side="left" data-pair-idx="${idx}" data-uid="${uid}" value="${escapeHtml(p.left)}" placeholder="Left item ${idx + 1}">
                    </div>
                    <div class="px-25 text-muted"><i class="feather icon-arrow-right"></i></div>
                    <div class="col">
                        <input type="text" class="form-control form-control-sm imp-pair-input" data-side="right" data-pair-idx="${idx}" data-uid="${uid}" value="${escapeHtml(p.right)}" placeholder="Right match ${idx + 1}">
                    </div>
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-danger py-25 px-50 imp-remove-pair" data-pair-idx="${idx}" data-uid="${uid}" title="Remove Pair">
                            <i class="feather icon-x"></i>
                        </button>
                    </div>
                </div>
            `).join('');

            return `
                <div class="imp-editor-section">
                    <div class="imp-editor-section-title">
                        <span><i class="feather icon-git-merge mr-25"></i>Matching Pairs</span>
                        <button type="button" class="btn btn-sm btn-outline-primary py-25 px-75 imp-add-pair" data-uid="${uid}">
                            <i class="feather icon-plus mr-25"></i>Add Pair
                        </button>
                    </div>
                    ${pairsHtml || '<div class="text-muted font-small-2">No matching pairs yet. Click "Add Pair".</div>'}
                </div>
            `;
        }

        if (q.type === 'free_text') {
            return `
                <div class="imp-editor-section">
                    <div class="imp-editor-section-title">
                        <span><i class="feather icon-align-left mr-25"></i>Free Text / Essay Options</span>
                    </div>
                    <div class="row align-items-center">
                        <div class="col-md-5"><label class="font-small-2 font-weight-bold mb-0">Word Limit (Optional)</label></div>
                        <div class="col-md-4"><input type="number" min="1" class="form-control form-control-sm imp-live-input" data-field="word_limit" data-uid="${uid}" value="${escapeHtml(q.metadata?.word_limit || '')}" placeholder="e.g. 500"></div>
                    </div>
                </div>
            `;
        }

        if (q.type === 'file_upload') {
            const currentExts = q.metadata?.allowed_file_types || [];
            const extCheckboxes = ALLOWED_FILE_EXTENSIONS.map(ext => `
                <div class="custom-control custom-checkbox mr-1 mb-50">
                    <input type="checkbox" class="custom-control-input imp-ftype-cb" id="ftype_${uid}_${ext.key}" value="${ext.key}" data-uid="${uid}" ${currentExts.includes(ext.key) ? 'checked' : ''}>
                    <label class="custom-control-label font-small-2" for="ftype_${uid}_${ext.key}">${ext.label}</label>
                </div>
            `).join('');

            return `
                <div class="imp-editor-section">
                    <div class="imp-editor-section-title">
                        <span><i class="feather icon-upload-cloud mr-25"></i>File Upload Settings</span>
                    </div>
                    <label class="font-small-2 font-weight-bold d-block mb-50">Allowed File Extensions</label>
                    <div class="d-flex flex-wrap mb-75">${extCheckboxes}</div>
                    <div class="row align-items-center">
                        <div class="col-md-4"><label class="font-small-2 font-weight-bold mb-0">Max Size (MB)</label></div>
                        <div class="col-md-3"><input type="number" min="1" max="100" class="form-control form-control-sm imp-live-input" data-field="max_file_size" data-uid="${uid}" value="${escapeHtml(q.metadata?.max_file_size || 5)}"></div>
                    </div>
                </div>
            `;
        }

        return '';
    }

    // ── Header Badges HTML helper (for zero-rerender updates) ───────────────
    function buildCardHeaderBadgesHtml(q, displayNum) {
        const v = validateQuestion(q);
        const cat = resolveCategoryDisplay(q);
        const diffBadgeClass = q.difficulty === 'easy'
            ? 'badge-light-success'
            : (q.difficulty === 'medium' ? 'badge-light-warning' : 'badge-light-danger');

        let statusBadgeHtml = '';
        if (!q.included) {
            statusBadgeHtml = `<span class="imp-chip">Excluded</span>`;
        } else if (v.errors.length > 0) {
            statusBadgeHtml = `<span class="imp-status-pill error"><i class="feather icon-x-circle"></i>${v.errors.length} Error${v.errors.length > 1 ? 's' : ''}</span>`;
        } else if (v.warnings.length > 0) {
            statusBadgeHtml = `<span class="imp-status-pill warning"><i class="feather icon-alert-triangle"></i>${v.warnings.length} Note${v.warnings.length > 1 ? 's' : ''}</span>`;
        } else {
            statusBadgeHtml = `<span class="imp-status-pill ready"><i class="feather icon-check-circle"></i>Ready</span>`;
        }

        const catText = cat.parts.length > 0 ? cat.parts.join(' › ') : 'No Category';
        const isNewCat = cat.isNewSubject || cat.isNewTopic || cat.isNewSubtopic;

        return `
            <div class="imp-q-header-left">
                <div class="custom-control custom-checkbox mr-25" title="Include or exclude this question from import">
                    <input type="checkbox" class="custom-control-input imp-include-cb" id="inc_${q.uid}" data-uid="${q.uid}" ${q.included ? 'checked' : ''}>
                    <label class="custom-control-label font-weight-bold font-small-2" for="inc_${q.uid}"></label>
                </div>
                <span class="imp-q-num">#${displayNum}</span>
                ${!q.is_manual ? `<span class="imp-chip">${sourceFormat === 'csv' ? 'Row' : 'Item'} ${q.source_row}</span>` : `<span class="imp-chip">Added Manually</span>`}
                <span class="imp-chip imp-chip-type">${escapeHtml(QUESTION_TYPES[q.type] || q.type || 'Unknown')}</span>
                <span class="imp-chip ${isNewCat ? 'imp-chip-new' : ''}" title="${cat.isGlobal ? 'Inheriting Global Category' : 'Question Category'}">
                    ${cat.isGlobal ? '<i class="feather icon-globe"></i>' : '<i class="feather icon-folder"></i>'}
                    ${escapeHtml(catText)}${isNewCat ? ' (New)' : ''}
                </span>
                ${statusBadgeHtml}
                ${q._edited ? `<span class="imp-status-pill edited"><i class="feather icon-edit-2"></i>Edited</span>` : ''}
                ${!q.is_active ? `<span class="imp-chip text-danger">Inactive</span>` : ''}
            </div>
            <div class="imp-q-header-right">
                <span class="badge badge-pill ${diffBadgeClass} text-capitalize">${escapeHtml(q.difficulty)}</span>
                <span class="imp-chip font-weight-bold">${escapeHtml(q.marks)} ${q.marks === 1 ? 'Mark' : 'Marks'}</span>
                ${q.negative_marks > 0 ? `<span class="imp-chip text-danger">-${escapeHtml(q.negative_marks)} Neg</span>` : ''}
                <button type="button" class="btn btn-sm ${q._editing ? 'btn-primary' : 'btn-outline-primary'} imp-toggle-edit" data-uid="${q.uid}">
                    <i class="feather ${q._editing ? 'icon-check' : 'icon-edit-3'} mr-25"></i>${q._editing ? 'Done Editing' : 'Edit'}
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary imp-duplicate-q" data-uid="${q.uid}" title="Duplicate question">
                    <i class="feather icon-copy"></i>
                </button>
                ${q._edited && !q.is_manual ? `
                    <button type="button" class="btn btn-sm btn-outline-warning imp-reset-q" data-uid="${q.uid}" title="Revert to parsed original">
                        <i class="feather icon-rotate-ccw"></i>
                    </button>
                ` : ''}
                ${q.is_manual ? `
                    <button type="button" class="btn btn-sm btn-outline-danger imp-delete-manual-q" data-uid="${q.uid}" title="Delete added question">
                        <i class="feather icon-trash-2"></i>
                    </button>
                ` : ''}
            </div>
        `;
    }

    async function hydrateCategoryDropdownsForEditor(q) {
        if (!q._editing || q._catMode !== 'dropdown') return;
        const card = document.getElementById(`card-${q.uid}`);
        if (!card) return;
        const topicSel = card.querySelector('.imp-q-topic-sel');
        const subtopicSel = card.querySelector('.imp-q-subtopic-sel');

        if (q.subject_id && topicSel) {
            const topics = await fetchTopics(q.subject_id);
            await populateSelectOptions(topicSel, topics, '-- Use Global / None --', q.topic_id);
        }
        if (q.topic_id && subtopicSel) {
            const subtopics = await fetchSubtopics(q.topic_id);
            await populateSelectOptions(subtopicSel, subtopics, '-- Use Global / None --', q.subtopic_id);
        }
    }

    // ── Full Workspace Render ───────────────────────────────────────────────
    function renderWorkspace() {
        updateSummaryUI();

        const filtered = getFilteredQuestions();
        const totalFiltered = filtered.length;
        const effectiveSize = pageSize >= 9999 ? Math.max(1, totalFiltered) : pageSize;
        const totalPages = Math.max(1, Math.ceil(totalFiltered / effectiveSize));
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIdx = (currentPage - 1) * effectiveSize;
        const pageItems = filtered.slice(startIdx, startIdx + effectiveSize);

        if (questionsList.length === 0) {
            previewQuestionsList.innerHTML = `
                <div class="card import-card text-center py-4 px-3">
                    <i class="feather icon-file-text font-large-2 text-warning d-block mb-1"></i>
                    <h5 class="font-weight-bold">No Questions Detected in Uploaded File</h5>
                    <p class="text-muted mb-1">Verify your CSV columns or DOCX template markers, choose another file, or add a question manually.</p>
                    <div class="d-flex justify-content-center" style="gap: 8px;">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-empty-change-file">Choose Another File</button>
                        <button type="button" class="btn btn-sm btn-primary" id="btn-empty-add-question"><i class="feather icon-plus mr-25"></i>Add Question Manually</button>
                    </div>
                </div>
            `;
            previewPaginationBar.innerHTML = '';
            return;
        }

        if (totalFiltered === 0) {
            previewQuestionsList.innerHTML = `
                <div class="card import-card text-center py-4 px-3">
                    <i class="feather icon-search font-large-2 text-primary d-block mb-1"></i>
                    <h5 class="font-weight-bold">No Questions Match This Filter</h5>
                    <p class="text-muted mb-1">Try clearing your search or switching back to "All" questions.</p>
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-clear-preview-filters">Show All Questions</button>
                    </div>
                </div>
            `;
            previewPaginationBar.innerHTML = '';
            return;
        }

        if (displayMode === 'compact') {
            renderCompactTable(pageItems);
        } else {
            renderDetailedCards(pageItems);
        }

        renderPagination(totalFiltered, startIdx, pageItems.length, totalPages);
    }

    function renderDetailedCards(pageItems) {
        previewQuestionsList.innerHTML = pageItems.map(q => {
            const globalIndex = questionsList.indexOf(q) + 1;
            const v = validateQuestion(q);
            const stateClass = !q.included ? 'is-excluded' : (v.errors.length > 0 ? 'has-error' : (v.warnings.length > 0 ? 'has-warning' : 'is-ready'));
            const editingClass = q._editing ? 'is-editing' : '';

            return `
                <div class="imp-q-card ${stateClass} ${editingClass}" id="card-${q.uid}" data-uid="${q.uid}">
                    <div class="imp-q-header" id="card-header-${q.uid}">
                        ${buildCardHeaderBadgesHtml(q, globalIndex)}
                    </div>
                    <div class="imp-q-body" id="card-body-${q.uid}">
                        ${q._editing ? buildQuestionEditorHtml(q) : buildQuestionPreviewHtml(q, globalIndex)}
                    </div>
                </div>
            `;
        }).join('');

        pageItems.forEach(q => {
            if (q._editing && q._catMode === 'dropdown') {
                hydrateCategoryDropdownsForEditor(q);
            }
        });
    }

    function renderCompactTable(pageItems) {
        const rows = pageItems.map(q => {
            const globalIndex = questionsList.indexOf(q) + 1;
            const v = validateQuestion(q);
            const cat = resolveCategoryDisplay(q);
            const statusPill = !q.included
                ? `<span class="imp-chip">Excluded</span>`
                : (v.errors.length > 0
                    ? `<span class="imp-status-pill error">${v.errors.length} Error${v.errors.length > 1 ? 's' : ''}</span>`
                    : (v.warnings.length > 0
                        ? `<span class="imp-status-pill warning">${v.warnings.length} Note${v.warnings.length > 1 ? 's' : ''}</span>`
                        : `<span class="imp-status-pill ready">Ready</span>`));

            const titlePreview = (q.title || '').length > 90 ? q.title.slice(0, 90) + '...' : (q.title || '(Untitled)');
            const summaryRight = isChoiceType(q.type)
                ? `${(q.options || []).length} opts (${(q.options || []).filter(o => o.is_correct).length} correct)`
                : (q.type === 'fill_in_the_blanks'
                    ? `${(q.metadata?.blank_answers || []).length} blanks`
                    : (isMatchingType(q.type) ? `${(q.metadata?.matching_pairs || []).length} pairs` : '—'));

            return `
                <tr class="${!q.included ? 'text-muted' : ''}" style="${!q.included ? 'opacity:0.6;' : ''}">
                    <td>
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input imp-include-cb" id="cinc_${q.uid}" data-uid="${q.uid}" ${q.included ? 'checked' : ''}>
                            <label class="custom-control-label" for="cinc_${q.uid}"></label>
                        </div>
                    </td>
                    <td class="font-weight-bold">#${globalIndex} <small class="text-muted d-block">${sourceFormat === 'csv' ? 'Row ' + q.source_row : ''}</small></td>
                    <td style="max-width: 340px;">
                        <div class="font-weight-bold">${escapeHtml(titlePreview)}</div>
                        ${v.errors.length > 0 ? `<small class="text-danger d-block">${escapeHtml(v.errors[0])}</small>` : ''}
                    </td>
                    <td><span class="imp-chip imp-chip-type">${escapeHtml(QUESTION_TYPES[q.type] || q.type)}</span></td>
                    <td><small>${escapeHtml(cat.parts.join(' › ') || 'No Category')}</small></td>
                    <td><small>${escapeHtml(summaryRight)}</small></td>
                    <td class="text-center font-weight-bold">${escapeHtml(q.marks)}</td>
                    <td>${statusPill}</td>
                    <td class="text-right">
                        <button type="button" class="btn btn-sm btn-outline-primary imp-compact-edit" data-uid="${q.uid}">
                            <i class="feather icon-edit-3 mr-25"></i>Edit
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        previewQuestionsList.innerHTML = `
            <div class="card import-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 imp-compact-table">
                        <thead>
                            <tr>
                                <th style="width: 40px;">Use</th>
                                <th style="width: 70px;">#</th>
                                <th>Question</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th>Answer Summary</th>
                                <th class="text-center">Marks</th>
                                <th>Status</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>${rows}</tbody>
                    </table>
                </div>
            </div>
        `;
    }

    function renderPagination(totalFiltered, startIdx, shownCount, totalPages) {
        if (totalFiltered <= pageSize && pageSize < 9999) {
            previewPaginationBar.innerHTML = `<div class="text-muted font-small-2">Showing ${totalFiltered} of ${questionsList.length} total question(s)</div>`;
            return;
        }
        if (pageSize >= 9999) {
            previewPaginationBar.innerHTML = `<div class="text-muted font-small-2">Showing all ${totalFiltered} matching question(s)</div>`;
            return;
        }

        const from = startIdx + 1;
        const to = startIdx + shownCount;
        previewPaginationBar.innerHTML = `
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                <div class="text-muted font-small-2">Showing <strong>${from}–${to}</strong> of <strong>${totalFiltered}</strong> matching questions (Page ${currentPage} of ${totalPages})</div>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-primary imp-page-btn" data-page="${currentPage - 1}" ${currentPage <= 1 ? 'disabled' : ''}>
                        <i class="feather icon-chevron-left"></i> Prev
                    </button>
                    <button type="button" class="btn btn-outline-primary imp-page-btn" data-page="${currentPage + 1}" ${currentPage >= totalPages ? 'disabled' : ''}>
                        Next <i class="feather icon-chevron-right"></i>
                    </button>
                </div>
            </div>
        `;
    }

    // Fast live update when typing inside an active editor (never destroys editor inputs!)
    function refreshCardLivePreview(uid) {
        const q = questionsList.find(item => item.uid === uid);
        if (!q) return;
        markEditedFlag(q);
        updateSummaryUI();

        const globalIndex = questionsList.indexOf(q) + 1;
        const liveEl = document.getElementById(`live-preview-${uid}`);
        if (liveEl) {
            liveEl.innerHTML = buildQuestionPreviewHtml(q, globalIndex);
        }

        const counterEl = document.getElementById(`title-counter-${uid}`);
        if (counterEl) {
            const len = (q.title || '').length;
            counterEl.textContent = `${len} / 255 chars`;
            counterEl.className = len > 255 ? 'text-warning font-weight-bold' : 'text-muted';
        }

        const headerEl = document.getElementById(`card-header-${uid}`);
        if (headerEl) {
            headerEl.innerHTML = buildCardHeaderBadgesHtml(q, globalIndex);
        }

        const cardEl = document.getElementById(`card-${uid}`);
        if (cardEl) {
            const v = validateQuestion(q);
            cardEl.classList.remove('has-error', 'has-warning', 'is-ready', 'is-excluded');
            cardEl.classList.add(!q.included ? 'is-excluded' : (v.errors.length > 0 ? 'has-error' : (v.warnings.length > 0 ? 'has-warning' : 'is-ready')));
        }
    }

    function rerenderSingleCard(uid) {
        const q = questionsList.find(item => item.uid === uid);
        if (!q) return;
        markEditedFlag(q);
        updateSummaryUI();

        if (displayMode !== 'detailed') {
            renderWorkspace();
            return;
        }

        const cardEl = document.getElementById(`card-${uid}`);
        if (!cardEl) {
            renderWorkspace();
            return;
        }

        const globalIndex = questionsList.indexOf(q) + 1;
        const v = validateQuestion(q);
        cardEl.className = `imp-q-card ${!q.included ? 'is-excluded' : (v.errors.length > 0 ? 'has-error' : (v.warnings.length > 0 ? 'has-warning' : 'is-ready'))} ${q._editing ? 'is-editing' : ''}`;
        document.getElementById(`card-header-${uid}`).innerHTML = buildCardHeaderBadgesHtml(q, globalIndex);
        document.getElementById(`card-body-${uid}`).innerHTML = q._editing ? buildQuestionEditorHtml(q) : buildQuestionPreviewHtml(q, globalIndex);

        if (q._editing && q._catMode === 'dropdown') {
            hydrateCategoryDropdownsForEditor(q);
        }
    }

    // ── Event Delegation for Workspace ──────────────────────────────────────
    previewQuestionsList.addEventListener('click', async function (e) {
        if (e.target.closest('#btn-empty-change-file')) {
            resetUI();
            return;
        }
        if (e.target.closest('#btn-empty-add-question')) {
            btnPreviewAddQuestion.click();
            return;
        }
        if (e.target.closest('#btn-clear-preview-filters')) {
            statusFilter = 'all';
            typeFilter = '';
            searchQuery = '';
            previewSearchInput.value = '';
            previewTypeFilter.value = '';
            updateFilterPillUI();
            renderWorkspace();
            return;
        }

        const zoomImg = e.target.closest('.imp-zoomable-img');
        if (zoomImg) {
            openLightbox(zoomImg.getAttribute('src'));
            return;
        }

        const compactEdit = e.target.closest('.imp-compact-edit');
        if (compactEdit) {
            const uid = compactEdit.dataset.uid;
            const q = questionsList.find(item => item.uid === uid);
            if (q) {
                q._editing = true;
                displayMode = 'detailed';
                updateDisplayModeButtons();
                const filtered = getFilteredQuestions();
                const pos = filtered.indexOf(q);
                if (pos >= 0 && pageSize < 9999) {
                    currentPage = Math.floor(pos / pageSize) + 1;
                }
                renderWorkspace();
                document.getElementById(`card-${uid}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            return;
        }

        const toggleEdit = e.target.closest('.imp-toggle-edit');
        if (toggleEdit) {
            const uid = toggleEdit.dataset.uid;
            const q = questionsList.find(item => item.uid === uid);
            if (q) {
                q._editing = !q._editing;
                rerenderSingleCard(uid);
            }
            return;
        }

        const duplicateBtn = e.target.closest('.imp-duplicate-q');
        if (duplicateBtn) {
            const uid = duplicateBtn.dataset.uid;
            const idx = questionsList.findIndex(item => item.uid === uid);
            if (idx >= 0) {
                const clone = deepClone(questionsList[idx]);
                clone.uid = 'q_dup_' + (nextManualUid++);
                clone.is_manual = true;
                clone._editing = true;
                clone._edited = true;
                clone._originalSnapshot = null;
                questionsList.splice(idx + 1, 0, clone);
                renderWorkspace();
            }
            return;
        }

        const resetBtn = e.target.closest('.imp-reset-q');
        if (resetBtn) {
            const uid = resetBtn.dataset.uid;
            const idx = questionsList.findIndex(item => item.uid === uid);
            if (idx >= 0 && questionsList[idx]._originalSnapshot) {
                const snap = deepClone(questionsList[idx]._originalSnapshot);
                const wasEditing = questionsList[idx]._editing;
                questionsList[idx] = {
                    ...questionsList[idx],
                    ...snap,
                    _editing: wasEditing,
                    _edited: false,
                };
                rerenderSingleCard(uid);
            }
            return;
        }

        const deleteManualBtn = e.target.closest('.imp-delete-manual-q');
        if (deleteManualBtn) {
            const uid = deleteManualBtn.dataset.uid;
            questionsList = questionsList.filter(item => item.uid !== uid);
            renderWorkspace();
            return;
        }

        const catModeBtn = e.target.closest('.imp-cat-mode-btn');
        if (catModeBtn) {
            const uid = catModeBtn.dataset.uid;
            const mode = catModeBtn.dataset.mode;
            const q = questionsList.find(item => item.uid === uid);
            if (q) {
                q._catMode = mode;
                if (mode === 'global') {
                    q.subject_id = '';
                    q.topic_id = '';
                    q.subtopic_id = '';
                    q.subject_name = '';
                    q.topic_name = '';
                    q.subtopic_name = '';
                } else if (mode === 'dropdown') {
                    q.subject_name = '';
                    q.topic_name = '';
                    q.subtopic_name = '';
                }
                rerenderSingleCard(uid);
            }
            return;
        }

        const copyTitleDesc = e.target.closest('.imp-copy-title-desc');
        if (copyTitleDesc) {
            const uid = copyTitleDesc.dataset.uid;
            const q = questionsList.find(item => item.uid === uid);
            if (q) {
                q.description = q.title;
                rerenderSingleCard(uid);
            }
            return;
        }

        const quickFixBtn = e.target.closest('.imp-quick-fix');
        if (quickFixBtn) {
            const uid = quickFixBtn.dataset.uid;
            const fix = quickFixBtn.dataset.fix;
            const q = questionsList.find(item => item.uid === uid);
            if (!q) return;
            if (fix === 'convert-mc') {
                q.type = 'multiple_choice';
            } else if (fix === 'trim-title') {
                if (!q.description || q.description.trim() === '' || q.description === q.title) {
                    q.description = q.title;
                }
                q.title = q.title.slice(0, 250) + '...';
            } else if (fix === 'sync-blanks') {
                const hasBlankInDesc = q.description && (q.description.includes('___') || /\[blank\]/i.test(q.description));
                const promptText = hasBlankInDesc ? q.description : q.title;
                const slotCount = ((promptText || '').match(/_{3,}|\[blank\]/gi) || []).length;
                const existing = q.metadata.blank_answers || [];
                const synced = [];
                for (let i = 0; i < slotCount; i++) {
                    synced.push(existing[i] || '');
                }
                q.metadata.blank_answers = synced;
            }
            rerenderSingleCard(uid);
            return;
        }

        const addOptBtn = e.target.closest('.imp-add-opt');
        if (addOptBtn) {
            const uid = addOptBtn.dataset.uid;
            const q = questionsList.find(item => item.uid === uid);
            if (q) {
                const nextIdx = q.options.length;
                q.options.push({
                    option_text: '',
                    is_correct: false,
                    option_image: null,
                    letter: String.fromCharCode(65 + (nextIdx % 26)),
                });
                rerenderSingleCard(uid);
                const newInput = document.querySelector(`.imp-opt-text-input[data-uid="${uid}"][data-opt-idx="${nextIdx}"]`);
                if (newInput) newInput.focus();
            }
            return;
        }

        const removeOptBtn = e.target.closest('.imp-remove-opt');
        if (removeOptBtn) {
            const uid = removeOptBtn.dataset.uid;
            const idx = parseInt(removeOptBtn.dataset.optIdx, 10);
            const q = questionsList.find(item => item.uid === uid);
            if (q && !isNaN(idx)) {
                q.options.splice(idx, 1);
                rerenderSingleCard(uid);
            }
            return;
        }

        const moveOptBtn = e.target.closest('.imp-move-opt');
        if (moveOptBtn) {
            const uid = moveOptBtn.dataset.uid;
            const idx = parseInt(moveOptBtn.dataset.optIdx, 10);
            const dir = moveOptBtn.dataset.dir;
            const q = questionsList.find(item => item.uid === uid);
            if (q && !isNaN(idx)) {
                const swapIdx = dir === 'up' ? idx - 1 : idx + 1;
                if (swapIdx >= 0 && swapIdx < q.options.length) {
                    const tmp = q.options[idx];
                    q.options[idx] = q.options[swapIdx];
                    q.options[swapIdx] = tmp;
                    rerenderSingleCard(uid);
                }
            }
            return;
        }

        const removeOptImgBtn = e.target.closest('.imp-remove-opt-img');
        if (removeOptImgBtn) {
            const uid = removeOptImgBtn.dataset.uid;
            const idx = parseInt(removeOptImgBtn.dataset.optIdx, 10);
            const q = questionsList.find(item => item.uid === uid);
            if (q && q.options[idx]) {
                q.options[idx].option_image = null;
                rerenderSingleCard(uid);
            }
            return;
        }

        const insertBlankBtn = e.target.closest('.imp-insert-blank-token');
        if (insertBlankBtn) {
            const uid = insertBlankBtn.dataset.uid;
            const q = questionsList.find(item => item.uid === uid);
            if (q) {
                const titleInput = document.querySelector(`textarea.imp-live-input[data-field="title"][data-uid="${uid}"]`);
                if (titleInput) {
                    const start = titleInput.selectionStart ?? q.title.length;
                    const end = titleInput.selectionEnd ?? q.title.length;
                    q.title = q.title.slice(0, start) + ' ___ ' + q.title.slice(end);
                    q.title = q.title.replace(/\s{2,}/g, ' ').trim();
                } else {
                    q.title = (q.title + ' ___').trim();
                }
                rerenderSingleCard(uid);
            }
            return;
        }

        const addBlankBtn = e.target.closest('.imp-add-blank');
        if (addBlankBtn) {
            const uid = addBlankBtn.dataset.uid;
            const q = questionsList.find(item => item.uid === uid);
            if (q) {
                q.metadata.blank_answers.push('');
                rerenderSingleCard(uid);
            }
            return;
        }

        const removeBlankBtn = e.target.closest('.imp-remove-blank');
        if (removeBlankBtn) {
            const uid = removeBlankBtn.dataset.uid;
            const idx = parseInt(removeBlankBtn.dataset.blankIdx, 10);
            const q = questionsList.find(item => item.uid === uid);
            if (q && !isNaN(idx)) {
                q.metadata.blank_answers.splice(idx, 1);
                rerenderSingleCard(uid);
            }
            return;
        }

        const addPairBtn = e.target.closest('.imp-add-pair');
        if (addPairBtn) {
            const uid = addPairBtn.dataset.uid;
            const q = questionsList.find(item => item.uid === uid);
            if (q) {
                q.metadata.matching_pairs.push({ left: '', right: '' });
                rerenderSingleCard(uid);
            }
            return;
        }

        const removePairBtn = e.target.closest('.imp-remove-pair');
        if (removePairBtn) {
            const uid = removePairBtn.dataset.uid;
            const idx = parseInt(removePairBtn.dataset.pairIdx, 10);
            const q = questionsList.find(item => item.uid === uid);
            if (q && !isNaN(idx)) {
                q.metadata.matching_pairs.splice(idx, 1);
                rerenderSingleCard(uid);
            }
            return;
        }

        const removeImgBtn = e.target.closest('.imp-remove-img');
        if (removeImgBtn) {
            const uid = removeImgBtn.dataset.uid;
            const target = removeImgBtn.dataset.target;
            const idx = parseInt(removeImgBtn.dataset.idx, 10);
            const q = questionsList.find(item => item.uid === uid);
            if (q && !isNaN(idx)) {
                if (target === 'explanation') {
                    q.explanation_images.splice(idx, 1);
                } else {
                    q.images.splice(idx, 1);
                }
                rerenderSingleCard(uid);
            }
        }
    });

    // Input live bindings (no editor DOM teardown!)
    previewQuestionsList.addEventListener('input', function (e) {
        const el = e.target;
        const uid = el.dataset.uid;
        if (!uid) return;
        const q = questionsList.find(item => item.uid === uid);
        if (!q) return;

        if (el.classList.contains('imp-live-input')) {
            const field = el.dataset.field;
            if (field === 'marks') {
                q.marks = Math.max(1, parseInt(el.value || 1, 10) || 1);
            } else if (field === 'negative_marks') {
                q.negative_marks = Math.max(0, parseFloat(el.value || 0) || 0);
            } else if (field === 'word_limit') {
                q.metadata.word_limit = el.value ? Math.max(1, parseInt(el.value, 10)) : '';
            } else if (field === 'max_file_size') {
                q.metadata.max_file_size = Math.max(1, parseInt(el.value || 5, 10) || 5);
            } else {
                q[field] = el.value;
            }
            refreshCardLivePreview(uid);
            return;
        }

        if (el.classList.contains('imp-opt-text-input')) {
            const idx = parseInt(el.dataset.optIdx, 10);
            if (q.options[idx]) {
                q.options[idx].option_text = el.value;
                refreshCardLivePreview(uid);
            }
            return;
        }

        if (el.classList.contains('imp-blank-input')) {
            const idx = parseInt(el.dataset.blankIdx, 10);
            if (!isNaN(idx)) {
                q.metadata.blank_answers[idx] = el.value;
                refreshCardLivePreview(uid);
            }
            return;
        }

        if (el.classList.contains('imp-pair-input')) {
            const idx = parseInt(el.dataset.pairIdx, 10);
            const side = el.dataset.side;
            if (q.metadata.matching_pairs[idx] && (side === 'left' || side === 'right')) {
                q.metadata.matching_pairs[idx][side] = el.value;
                refreshCardLivePreview(uid);
            }
        }
    });

    // Change events (checkboxes, selects, file uploads)
    previewQuestionsList.addEventListener('change', async function (e) {
        const el = e.target;
        const uid = el.dataset.uid;
        if (!uid) return;
        const q = questionsList.find(item => item.uid === uid);
        if (!q) return;

        if (el.classList.contains('imp-include-cb')) {
            q.included = el.checked;
            if (displayMode === 'compact') {
                renderWorkspace();
            } else {
                refreshCardLivePreview(uid);
            }
            return;
        }

        if (el.classList.contains('imp-active-toggle')) {
            q.is_active = el.checked;
            refreshCardLivePreview(uid);
            return;
        }

        if (el.classList.contains('imp-type-select')) {
            q.type = el.value;
            if (isChoiceType(q.type) && q.options.length === 0) {
                q.options = [
                    { option_text: '', is_correct: true, option_image: null, letter: 'A' },
                    { option_text: '', is_correct: false, option_image: null, letter: 'B' },
                ];
            } else if (['single_choice_radio', 'single_choice_dropdown'].includes(q.type)) {
                // Keep at most 1 correct if switching from free/multi only when >1? Let warning offer convert or user adjust
            } else if (q.type === 'fill_in_the_blanks' && q.metadata.blank_answers.length === 0) {
                q.metadata.blank_answers = [''];
            } else if (isMatchingType(q.type) && q.metadata.matching_pairs.length === 0) {
                q.metadata.matching_pairs = [{ left: '', right: '' }, { left: '', right: '' }];
            }
            rerenderSingleCard(uid);
            return;
        }

        if (el.classList.contains('imp-difficulty-select')) {
            q.difficulty = el.value;
            refreshCardLivePreview(uid);
            return;
        }

        if (el.classList.contains('imp-opt-correct-toggle')) {
            const idx = parseInt(el.dataset.optIdx, 10);
            const isSingle = ['single_choice_radio', 'single_choice_dropdown'].includes(q.type);
            if (isSingle) {
                q.options.forEach((opt, i) => {
                    opt.is_correct = (i === idx);
                });
            } else if (q.options[idx]) {
                q.options[idx].is_correct = el.checked;
            }
            // Update row highlight styling in place
            const optRows = document.querySelectorAll(`#editor-answer-section-${uid} .imp-edit-opt-row`);
            optRows.forEach((row, i) => {
                row.classList.toggle('is-correct-row', Boolean(q.options[i]?.is_correct));
            });
            refreshCardLivePreview(uid);
            return;
        }

        if (el.classList.contains('imp-ftype-cb')) {
            const checked = Array.from(document.querySelectorAll(`.imp-ftype-cb[data-uid="${uid}"]:checked`)).map(c => c.value);
            q.metadata.allowed_file_types = checked;
            refreshCardLivePreview(uid);
            return;
        }

        if (el.classList.contains('imp-q-subject-sel')) {
            q.subject_id = el.value;
            q.topic_id = '';
            q.subtopic_id = '';
            if (q.subject_id) {
                await fetchTopics(q.subject_id);
            }
            rerenderSingleCard(uid);
            return;
        }

        if (el.classList.contains('imp-q-topic-sel')) {
            q.topic_id = el.value;
            q.subtopic_id = '';
            if (q.topic_id) {
                await fetchSubtopics(q.topic_id);
            }
            rerenderSingleCard(uid);
            return;
        }

        if (el.classList.contains('imp-q-subtopic-sel')) {
            q.subtopic_id = el.value;
            refreshCardLivePreview(uid);
            return;
        }

        if (el.classList.contains('imp-upload-img-input')) {
            const target = el.dataset.target || 'question';
            const files = Array.from(el.files || []);
            if (files.length === 0) return;
            await uploadImagesForQuestion(q, files, target);
            el.value = '';
            rerenderSingleCard(uid);
            return;
        }

        if (el.classList.contains('imp-upload-opt-img-input')) {
            const idx = parseInt(el.dataset.optIdx, 10);
            const file = el.files?.[0];
            if (!file || !q.options[idx]) return;
            await uploadOptionImage(q, idx, file);
            el.value = '';
            rerenderSingleCard(uid);
        }
    });

    async function uploadImagesForQuestion(q, files, target) {
        Swal.fire({ title: 'Uploading image(s)...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        try {
            for (const file of files) {
                const fd = new FormData();
                fd.append('image', file);
                fd.append('target', target);
                const res = await axios.post(ROUTES.uploadImage, fd, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                });
                if (res.data.success && res.data.path) {
                    if (target === 'explanation') {
                        q.explanation_images.push(res.data.path);
                    } else {
                        q.images.push(res.data.path);
                    }
                }
            }
            Swal.close();
        } catch (err) {
            Swal.close();
            Swal.fire({
                icon: 'error',
                title: 'Image Upload Failed',
                text: err.response?.data?.message || 'Ensure the file is a valid JPEG, PNG, GIF, or WebP under 4MB.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        }
    }

    async function uploadOptionImage(q, optIdx, file) {
        Swal.fire({ title: 'Uploading option image...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        try {
            const fd = new FormData();
            fd.append('image', file);
            fd.append('target', 'option');
            const res = await axios.post(ROUTES.uploadImage, fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            Swal.close();
            if (res.data.success && res.data.path) {
                q.options[optIdx].option_image = res.data.path;
            }
        } catch (err) {
            Swal.close();
            Swal.fire({
                icon: 'error',
                title: 'Option Image Upload Failed',
                text: err.response?.data?.message || 'Ensure the file is a valid image under 4MB.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        }
    }

    // ── Toolbar, Filter & View Mode Bindings ────────────────────────────────
    function updateFilterPillUI() {
        document.querySelectorAll('.imp-filter-pill').forEach(btn => {
            btn.classList.toggle('is-active', btn.dataset.filter === statusFilter);
        });
    }

    function updateDisplayModeButtons() {
        document.querySelectorAll('.imp-display-mode-btn').forEach(btn => {
            btn.classList.toggle('is-active', btn.dataset.mode === displayMode);
        });
    }

    document.querySelectorAll('.imp-filter-pill').forEach(btn => {
        btn.addEventListener('click', () => {
            statusFilter = btn.dataset.filter;
            currentPage = 1;
            updateFilterPillUI();
            renderWorkspace();
        });
    });

    [
        { el: document.getElementById('pv-chip-all'), filter: 'all' },
        { el: document.getElementById('pv-chip-ready'), filter: 'ready' },
        { el: document.getElementById('pv-chip-errors'), filter: 'errors' },
        { el: document.getElementById('pv-chip-warnings'), filter: 'warnings' },
        { el: document.getElementById('pv-chip-excluded'), filter: 'excluded' },
    ].forEach(item => {
        if (item.el) {
            item.el.addEventListener('click', () => {
                statusFilter = item.filter;
                currentPage = 1;
                updateFilterPillUI();
                renderWorkspace();
            });
        }
    });

    document.querySelectorAll('.imp-display-mode-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            displayMode = btn.dataset.mode;
            updateDisplayModeButtons();
            renderWorkspace();
        });
    });

    document.querySelectorAll('.imp-perspective-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            perspective = btn.dataset.perspective;
            document.querySelectorAll('.imp-perspective-btn').forEach(b => {
                b.classList.toggle('is-active', b.dataset.perspective === perspective);
            });
            renderWorkspace();
        });
    });

    previewSearchInput.addEventListener('input', function () {
        searchQuery = this.value;
        currentPage = 1;
        renderWorkspace();
    });

    previewTypeFilter.addEventListener('change', function () {
        typeFilter = this.value;
        currentPage = 1;
        renderWorkspace();
    });

    previewPageSize.addEventListener('change', function () {
        pageSize = parseInt(this.value, 10) || 20;
        currentPage = 1;
        renderWorkspace();
    });

    previewPaginationBar.addEventListener('click', function (e) {
        const btn = e.target.closest('.imp-page-btn');
        if (!btn || btn.disabled) return;
        currentPage = parseInt(btn.dataset.page, 10) || 1;
        renderWorkspace();
        previewWorkspace.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    // Batch actions
    btnIncludeAll.addEventListener('click', () => {
        questionsList.forEach(q => { q.included = true; });
        renderWorkspace();
    });

    btnExcludeAll.addEventListener('click', () => {
        questionsList.forEach(q => { q.included = false; });
        renderWorkspace();
    });

    btnExcludeErrors.addEventListener('click', () => {
        let count = 0;
        questionsList.forEach(q => {
            if (q.included && validateQuestion(q).errors.length > 0) {
                q.included = false;
                count++;
            }
        });
        renderWorkspace();
        if (count === 0) {
            Swal.fire({ icon: 'info', title: 'No Errors Found', text: 'All included questions have zero blocking errors.', confirmButtonClass: 'btn btn-primary', buttonsStyling: false });
        }
    });

    btnExpandAll.addEventListener('click', () => {
        displayMode = 'detailed';
        updateDisplayModeButtons();
        getFilteredQuestions().forEach(q => { q._editing = true; });
        renderWorkspace();
    });

    btnCollapseAll.addEventListener('click', () => {
        questionsList.forEach(q => { q._editing = false; });
        renderWorkspace();
    });

    btnPreviewAddQuestion.addEventListener('click', () => {
        const uid = 'q_manual_' + (nextManualUid++);
        const newQ = normalizeClientQuestion({
            uid: uid,
            source_row: questionsList.length + 1,
            included: true,
            is_manual: true,
            title: '',
            description: '',
            type: 'single_choice_radio',
            difficulty: 'easy',
            marks: 1,
            negative_marks: 0,
            explanation: '',
            images: [],
            explanation_images: [],
            options: [
                { option_text: '', is_correct: true, option_image: null, letter: 'A' },
                { option_text: '', is_correct: false, option_image: null, letter: 'B' },
            ],
            metadata: {
                blank_answers: [],
                matching_pairs: [],
                word_limit: '',
                allowed_file_types: ['pdf', 'docx', 'doc', 'jpg', 'png'],
                max_file_size: 5,
            },
            is_active: true,
        }, questionsList.length + 1);
        newQ._editing = true;
        newQ._edited = true;
        newQ._originalSnapshot = null;

        questionsList.unshift(newQ);
        statusFilter = 'all';
        typeFilter = '';
        searchQuery = '';
        previewSearchInput.value = '';
        previewTypeFilter.value = '';
        updateFilterPillUI();
        displayMode = 'detailed';
        updateDisplayModeButtons();
        currentPage = 1;
        renderWorkspace();
    });

    btnPreviewCancel.addEventListener('click', () => {
        const hasEdits = questionsList.some(q => q._edited);
        if (hasEdits) {
            Swal.fire({
                icon: 'warning',
                title: 'Discard Reviewed Changes?',
                text: 'You have unsaved edits in the preview. Going back will reset the uploaded file.',
                showCancelButton: true,
                confirmButtonText: 'Yes, Change File',
                cancelButtonText: 'Stay Here',
                customClass: { confirmButton: 'btn btn-danger mr-1', cancelButton: 'btn btn-outline-secondary' },
                buttonsStyling: false,
            }).then(res => {
                if (res.isConfirmed) resetUI();
            });
        } else {
            resetUI();
        }
    });

    // ── Start Import (Validate -> Stage -> Chunked Process) ─────────────────
    btnPreviewStartImport.addEventListener('click', () => {
        const stats = computeSummaryStats();
        if (stats.included === 0) {
            Swal.fire({
                icon: 'info',
                title: 'No Questions Selected',
                text: 'Please include at least one question before starting the import.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
            return;
        }

        if (stats.withErrors > 0) {
            Swal.fire({
                icon: 'warning',
                title: `${stats.withErrors} Question(s) Have Errors`,
                html: `<p class="mb-1">Review and fix these errors before importing so nothing fails:</p>
                       <p class="small text-muted mb-0">Ready: <strong>${stats.ready + stats.withWarnings}</strong> &bull; With Errors: <strong class="text-danger">${stats.withErrors}</strong></p>`,
                showCancelButton: true,
                showDenyButton: (stats.ready + stats.withWarnings) > 0,
                confirmButtonText: 'Review Errors',
                denyButtonText: `Skip ${stats.withErrors} & Import ${stats.ready + stats.withWarnings}`,
                cancelButtonText: 'Import Anyway',
                customClass: {
                    confirmButton: 'btn btn-primary mr-1',
                    denyButton: 'btn btn-success mr-1',
                    cancelButton: 'btn btn-outline-secondary',
                },
                buttonsStyling: false,
            }).then(result => {
                if (result.isConfirmed) {
                    statusFilter = 'errors';
                    currentPage = 1;
                    updateFilterPillUI();
                    renderWorkspace();
                } else if (result.isDenied) {
                    questionsList.forEach(q => {
                        if (q.included && validateQuestion(q).errors.length > 0) {
                            q.included = false;
                        }
                    });
                    stageAndStartImport();
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    stageAndStartImport();
                }
            });
            return;
        }

        stageAndStartImport();
    });

    function buildStagedQuestionPayload(q) {
        return {
            uid: q.uid,
            source_row: q.source_row,
            included: q.included,
            title: q.title,
            description: q.description,
            type: q.type,
            subject_id: q._catMode === 'dropdown' && q.subject_id ? parseInt(q.subject_id, 10) : null,
            topic_id: q._catMode === 'dropdown' && q.topic_id ? parseInt(q.topic_id, 10) : null,
            subtopic_id: q._catMode === 'dropdown' && q.subtopic_id ? parseInt(q.subtopic_id, 10) : null,
            subject_name: q._catMode === 'custom' ? q.subject_name : '',
            topic_name: q._catMode === 'custom' ? q.topic_name : '',
            subtopic_name: q._catMode === 'custom' ? q.subtopic_name : '',
            difficulty: q.difficulty,
            marks: q.marks,
            negative_marks: q.negative_marks,
            explanation: q.explanation,
            images: q.images,
            explanation_images: q.explanation_images,
            options: q.options,
            metadata: q.metadata,
            is_active: q.is_active,
        };
    }

    async function stageAndStartImport() {
        const included = questionsList.filter(q => q.included).map(buildStagedQuestionPayload);
        if (included.length === 0) return;

        btnPreviewStartImport.disabled = true;
        Swal.fire({
            title: 'Preparing Import...',
            text: `Saving your reviewed ${included.length} question(s)...`,
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading(),
        });

        try {
            const res = await axios.post(ROUTES.stage, {
                import_token: importToken,
                subject_id: globalSubjectSelect.value ? parseInt(globalSubjectSelect.value, 10) : null,
                topic_id: globalTopicSelect.value ? parseInt(globalTopicSelect.value, 10) : null,
                subtopic_id: globalSubtopicSelect.value ? parseInt(globalSubtopicSelect.value, 10) : null,
                questions: included,
            });

            Swal.close();
            btnPreviewStartImport.disabled = false;

            if (!res.data.success) {
                throw new Error(res.data.message || 'Unable to stage questions for import.');
            }

            totalRows = res.data.total_rows;
            currentOffset = 0;
            successCount = 0;
            failedCount = 0;
            errorsList = [];
            logContainer.innerHTML = '';
            logErrorsCount.textContent = '0 Errors';
            logCardRow.classList.add('d-none');

            statTotal.textContent = totalRows;
            statSuccess.textContent = '0';
            statFailed.textContent = '0';
            progressPercent.textContent = '0%';
            progressBar.style.width = '0%';

            previewWorkspace.classList.add('d-none');
            progressSection.classList.remove('d-none');
            progressCard.classList.remove('d-none');
            btnRetryImport.classList.add('d-none');
            btnViewQuestions.classList.add('d-none');

            startImportProcess();
        } catch (err) {
            Swal.close();
            btnPreviewStartImport.disabled = false;
            Swal.fire({
                icon: 'error',
                title: 'Could Not Prepare Import',
                text: err.response?.data?.message || err.message || 'An unexpected error occurred.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        }
    }

    // ── Chunked Import Execution ────────────────────────────────────────────
    if (btnStartImportProgress) {
        btnStartImportProgress.addEventListener('click', () => startImportProcess());
    }
    btnRetryImport.addEventListener('click', () => startImportProcess());

    btnCancel.addEventListener('click', () => {
        if (isImporting && !confirm('Are you sure you want to stop the current import?')) {
            return;
        }
        resetUI();
    });

    function startImportProcess() {
        isImporting = true;
        btnStartImportProgress.classList.add('d-none');
        btnRetryImport.classList.add('d-none');
        btnCancel.classList.add('d-none');

        statusBadge.textContent = 'Processing';
        statusBadge.className = 'badge badge-light-warning pulse-glow';

        importNextChunk();
    }

    function importNextChunk() {
        if (!isImporting) return;

        statusBadge.textContent = `Importing questions ${currentOffset + 1} to ${Math.min(currentOffset + chunkSize, totalRows)}...`;

        axios.post(ROUTES.process, {
            import_token: importToken,
            offset: currentOffset,
            limit: chunkSize,
        })
        .then(response => {
            if (response.data.success) {
                const results = response.data.results;

                successCount += results.success_count;
                failedCount += results.failed_count;

                statSuccess.textContent = successCount;
                statFailed.textContent = failedCount;

                if (results.errors.length > 0 || results.warnings.length > 0) {
                    logCardRow.classList.remove('d-none');

                    results.errors.forEach(err => {
                        errorsList.push(err);
                        const rowEl = document.createElement('div');
                        rowEl.className = 'log-row';
                        rowEl.innerHTML = `
                            <span class="log-badge log-error">Row ${escapeHtml(err.row)}</span>
                            <span class="font-weight-bold">${escapeHtml(err.message)}</span>
                        `;
                        logContainer.appendChild(rowEl);
                    });

                    results.warnings.forEach(warn => {
                        const rowEl = document.createElement('div');
                        rowEl.className = 'log-row';
                        rowEl.innerHTML = `
                            <span class="log-badge log-warning">Row ${escapeHtml(warn.row)}</span>
                            <span>${escapeHtml(warn.message)}</span>
                        `;
                        logContainer.appendChild(rowEl);
                    });

                    logContainer.scrollTop = logContainer.scrollHeight;
                    logErrorsCount.textContent = `${errorsList.length} Errors`;
                }

                currentOffset += results.processed;
                const percent = totalRows > 0 ? Math.min(Math.round((currentOffset / totalRows) * 100), 100) : 100;
                progressPercent.textContent = `${percent}%`;
                progressBar.style.width = `${percent}%`;

                if (results.completed || currentOffset >= totalRows) {
                    finishImport();
                } else {
                    importNextChunk();
                }
            }
        })
        .catch(error => {
            isImporting = false;
            statusBadge.textContent = 'Paused / Error';
            statusBadge.className = 'badge badge-light-danger';
            btnRetryImport.classList.remove('d-none');
            btnCancel.classList.remove('d-none');

            let errMsg = 'Connection lost or server timeout occurred during chunk processing.';
            if (error.response && error.response.data && error.response.data.message) {
                errMsg = error.response.data.message;
            }

            Swal.fire({
                icon: 'warning',
                title: 'Import Interrupted',
                text: errMsg + ' You can retry importing the remaining questions.',
                confirmButtonClass: 'btn btn-primary',
                buttonsStyling: false,
            });
        });
    }

    function finishImport() {
        isImporting = false;
        statusBadge.textContent = 'Completed';
        statusBadge.className = 'badge badge-light-success';

        btnViewQuestions.classList.remove('d-none');
        btnCancel.textContent = 'Import Another File';
        btnCancel.classList.remove('d-none');
        btnCancel.className = 'btn btn-outline-primary btn-block mt-1';

        let titleStr = 'Import Completed!';
        let textStr = `Successfully imported ${successCount} questions.`;
        let iconType = 'success';

        if (failedCount > 0) {
            titleStr = 'Import Complete with Failures';
            textStr = `Imported ${successCount} questions successfully. ${failedCount} questions failed to import. See details in the log.`;
            iconType = 'warning';
        }

        Swal.fire({
            icon: iconType,
            title: titleStr,
            text: textStr,
            confirmButtonClass: 'btn btn-primary',
            buttonsStyling: false,
        });
    }

    function resetUI() {
        selectedFile = null;
        importToken = null;
        questionsList = [];
        totalRows = 0;
        currentOffset = 0;
        successCount = 0;
        failedCount = 0;
        isImporting = false;
        errorsList = [];

        uploadSection.classList.remove('d-none');
        uploadCard.classList.remove('d-none');
        guideCard.classList.remove('d-none');
        previewWorkspace.classList.add('d-none');
        progressSection.classList.add('d-none');
        progressCard.classList.add('d-none');
        logCardRow.classList.add('d-none');

        fileInput.value = '';
        previewQuestionsList.innerHTML = '';
        logContainer.innerHTML = '';
        logErrorsCount.textContent = '0 Errors';

        btnCancel.textContent = 'Cancel';
        btnCancel.className = 'btn btn-outline-danger btn-block mt-1';
    }
});
</script>

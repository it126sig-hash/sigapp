(function () {
    'use strict';

    var config = window.COPILOT_CONFIG || {};
    var BASE_URL = String(config.baseUrl || '').replace(/\/+$/, '');
    var MAX_CHARS = Number(config.maxChars) > 0 ? Number(config.maxChars) : 2000;

    var TOOL_LABELS = {
        get_jatuh_tempo_cicilan: 'Jatuh Tempo Cicilan',
        get_booking_per_bulan: 'Booking per Bulan',
        get_konversi_booking_akad: 'Konversi Booking-Akad',
        save_user_memory: 'Simpan Preferensi'
    };

    var MEMORY_SCOPE_LABELS = {
        global: 'Global',
        group: 'Grup',
        project: 'Proyek',
        user: 'Pribadi'
    };

    var MEMORY_SCOPE_OPTION_LABELS = {
        user: 'Pribadi (User)',
        global: 'Global (Semua User)',
        group: 'Grup / Role',
        project: 'Proyek'
    };

    var MEMORY_CATEGORY_LABELS = {
        preference: 'Preferensi',
        business_rule: 'Aturan Bisnis',
        project_context: 'Konteks Proyek',
        summary: 'Ringkasan'
    };

    var QUICK_PROMPTS = [
        {
            tool: 'get_jatuh_tempo_cicilan',
            requiresPermission: true,
            label: 'Cicilan jatuh tempo 7 hari',
            prompt: 'Tampilkan cicilan jatuh tempo 7 hari ke depan'
        },
        {
            tool: 'get_booking_per_bulan',
            requiresPermission: false,
            label: 'Booking per bulan',
            prompt: 'Rekap booking per bulan tahun ini'
        },
        {
            tool: 'get_konversi_booking_akad',
            requiresPermission: false,
            label: 'Konversi booking-akad',
            prompt: 'Berapa persentase konversi booking ke akad tahun ini?'
        }
    ];

    var state = {
        csrfHash: String(config.csrfHash || ''),
        meta: null,
        agentName: 'NARA',
        messages: [],
        memories: [],
        memoryFilter: '',
        memoryRefOptions: null,
        memoryLimits: {
            max_per_user: 25,
            max_content_length: 500,
            max_title_length: 100
        },
        isSending: false,
        isLinkingTelegram: false,
        isUnlinkingTelegram: false,
        isSavingSettings: false,
        isLoadingMemories: false,
        isSavingMemory: false,
        deletingMemoryId: null,
        editingMemoryId: null,
        activeTab: 'chat',
        selectedProviderId: '',
        pairingCode: ''
    };

    var dom = {};

    function byId(id) {
        return document.getElementById(id);
    }

    function apiUrl(path) {
        return BASE_URL + '/' + String(path || '').replace(/^\/+/, '');
    }

    function updateCsrfToken(payload) {
        if (payload && typeof payload.token === 'string' && payload.token !== '') {
            state.csrfHash = payload.token;
        }
    }

    function formatDateTime(value) {
        if (!value) {
            return '-';
        }
        var normalized = String(value).trim().replace(' ', 'T');
        var date = new Date(normalized);
        if (isNaN(date.getTime())) {
            return String(value);
        }
        return date.toLocaleString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function extractErrorMessage(json, status) {
        var msg = (json && (json.messages || json.message)) ? String(json.messages || json.message) : '';
        if (json && json.errors && typeof json.errors === 'object') {
            var firstKey = Object.keys(json.errors)[0];
            if (firstKey && json.errors[firstKey]) {
                msg = String(json.errors[firstKey]);
            }
        }
        if (msg !== '') {
            return msg;
        }
        if (status === 401) {
            return 'Sesi login Anda telah berakhir. Silakan login kembali.';
        }
        if (status === 403) {
            return 'Anda tidak memiliki izin untuk mengakses fitur ini.';
        }
        if (status === 429) {
            return 'Batas permintaan sementara tercapai. Silakan tunggu beberapa saat sebelum mencoba lagi.';
        }
        if (status === 502) {
            return 'Provider AI belum siap atau API key server belum dikonfigurasi. Hubungi Admin.';
        }
        return 'Permintaan gagal diproses. Silakan coba beberapa saat lagi.';
    }

    async function apiRequest(path, options) {
        var opts = options ? Object.assign({}, options) : {};
        var method = String(opts.method || 'GET').toUpperCase();
        var headers = Object.assign({
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }, opts.headers || {});

        if (state.csrfHash) {
            headers['X-CSRF-TOKEN'] = state.csrfHash;
        }

        if (opts.jsonBody !== undefined) {
            headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(opts.jsonBody);
            delete opts.jsonBody;
        }

        opts.method = method;
        opts.headers = headers;
        opts.credentials = 'same-origin';

        var response = await fetch(apiUrl(path), opts);
        var json = null;
        try {
            json = await response.json();
        } catch (err) {
            json = null;
        }

        updateCsrfToken(json);

        if (!response.ok || (json && json.success === false)) {
            var error = new Error(extractErrorMessage(json, response.status));
            error.status = response.status;
            error.payload = json;
            throw error;
        }

        return (json && json.data !== undefined) ? json.data : json;
    }

    function isWordChar(ch) {
        return ch !== '' && /[A-Za-z0-9_]/.test(ch);
    }

    function findClosingMarker(text, fromIndex, marker) {
        var len = marker.length;
        for (var j = fromIndex; j <= text.length - len; j++) {
            if (text.charAt(j) === '`') {
                var codeEnd = text.indexOf('`', j + 1);
                if (codeEnd !== -1) {
                    j = codeEnd;
                    continue;
                }
            }
            if (text.slice(j, j + len) === marker) {
                if (j > fromIndex && text.slice(fromIndex, j).trim() !== '') {
                    return j;
                }
            }
        }
        return -1;
    }

    function findClosingSingleAsterisk(text, fromIndex) {
        for (var j = fromIndex; j < text.length; j++) {
            if (text.charAt(j) === '`') {
                var codeEnd = text.indexOf('`', j + 1);
                if (codeEnd !== -1) {
                    j = codeEnd;
                    continue;
                }
            }
            if (text.charAt(j) === '*') {
                if (text.charAt(j + 1) === '*') {
                    while (j + 1 < text.length && text.charAt(j + 1) === '*') {
                        j++;
                    }
                    continue;
                }
                if (j > fromIndex && !/\s/.test(text.charAt(j - 1))) {
                    return j;
                }
            }
        }
        return -1;
    }

    function findClosingUnderscore(text, fromIndex) {
        for (var j = fromIndex; j < text.length; j++) {
            if (text.charAt(j) === '`') {
                var codeEnd = text.indexOf('`', j + 1);
                if (codeEnd !== -1) {
                    j = codeEnd;
                    continue;
                }
            }
            if (text.charAt(j) === '_') {
                var prevCh = text.charAt(j - 1);
                var nextCh = text.charAt(j + 1);
                if (prevCh !== '_' && nextCh !== '_' && !/\s/.test(prevCh) && !isWordChar(nextCh)) {
                    return j;
                }
            }
        }
        return -1;
    }

    function appendInlineFormattedText(parent, line) {
        var text = String(line == null ? '' : line);
        var buffer = '';
        var i = 0;

        function flushBuffer() {
            if (buffer !== '') {
                parent.appendChild(document.createTextNode(buffer));
                buffer = '';
            }
        }

        while (i < text.length) {
            var ch = text.charAt(i);

            if (ch === '`') {
                var codeEnd = text.indexOf('`', i + 1);
                if (codeEnd > i + 1) {
                    flushBuffer();
                    var codeEl = document.createElement('code');
                    codeEl.className = 'copilot-msg-inline-code';
                    codeEl.textContent = text.slice(i + 1, codeEnd);
                    parent.appendChild(codeEl);
                    i = codeEnd + 1;
                    continue;
                }
            }

            if (text.slice(i, i + 3) === '***') {
                var tripleEnd = findClosingMarker(text, i + 3, '***');
                if (tripleEnd !== -1) {
                    flushBuffer();
                    var strongEm = document.createElement('strong');
                    var innerEm = document.createElement('em');
                    appendInlineFormattedText(innerEm, text.slice(i + 3, tripleEnd));
                    strongEm.appendChild(innerEm);
                    parent.appendChild(strongEm);
                    i = tripleEnd + 3;
                    continue;
                }
            }

            if (text.slice(i, i + 2) === '**') {
                var boldEnd = findClosingMarker(text, i + 2, '**');
                if (boldEnd !== -1) {
                    flushBuffer();
                    var strongEl = document.createElement('strong');
                    appendInlineFormattedText(strongEl, text.slice(i + 2, boldEnd));
                    parent.appendChild(strongEl);
                    i = boldEnd + 2;
                    continue;
                }
            }

            if (ch === '*' && text.charAt(i + 1) !== '*' && i + 1 < text.length && !/\s/.test(text.charAt(i + 1))) {
                var italicStarEnd = findClosingSingleAsterisk(text, i + 1);
                if (italicStarEnd !== -1) {
                    flushBuffer();
                    var emStar = document.createElement('em');
                    appendInlineFormattedText(emStar, text.slice(i + 1, italicStarEnd));
                    parent.appendChild(emStar);
                    i = italicStarEnd + 1;
                    continue;
                }
            }

            if (
                ch === '_' &&
                text.charAt(i + 1) !== '_' &&
                !isWordChar(text.charAt(i - 1)) &&
                i + 1 < text.length &&
                !/\s/.test(text.charAt(i + 1))
            ) {
                var italicUnderEnd = findClosingUnderscore(text, i + 1);
                if (italicUnderEnd !== -1) {
                    flushBuffer();
                    var emUnder = document.createElement('em');
                    appendInlineFormattedText(emUnder, text.slice(i + 1, italicUnderEnd));
                    parent.appendChild(emUnder);
                    i = italicUnderEnd + 1;
                    continue;
                }
            }

            buffer += ch;
            i++;
        }

        flushBuffer();
    }

    function parsePipeRow(line) {
        var trimmed = String(line == null ? '' : line).trim();
        if (trimmed === '' || trimmed.indexOf('|') === -1) {
            return null;
        }
        if (trimmed.charAt(0) === '|') {
            trimmed = trimmed.slice(1);
        }
        if (trimmed.length > 0 && trimmed.charAt(trimmed.length - 1) === '|') {
            trimmed = trimmed.slice(0, -1);
        }
        return trimmed.split('|').map(function (cell) {
            return cell.trim();
        });
    }

    function parseTableSeparator(line) {
        var cells = parsePipeRow(line);
        if (!cells || cells.length === 0) {
            return null;
        }
        var alignments = [];
        for (var c = 0; c < cells.length; c++) {
            var cell = cells[c];
            if (!/^:?-{1,}:?$/.test(cell)) {
                return null;
            }
            var hasLeft = cell.charAt(0) === ':';
            var hasRight = cell.charAt(cell.length - 1) === ':';
            if (hasLeft && hasRight) {
                alignments.push('center');
            } else if (hasRight) {
                alignments.push('right');
            } else {
                alignments.push('left');
            }
        }
        return alignments;
    }

    function isTableAt(lines, idx) {
        if (idx + 1 >= lines.length) {
            return null;
        }
        var headerCells = parsePipeRow(lines[idx]);
        var alignments = parseTableSeparator(lines[idx + 1]);
        if (!headerCells || !alignments || headerCells.length === 0 || headerCells.length !== alignments.length) {
            return null;
        }
        return {
            headerCells: headerCells,
            alignments: alignments
        };
    }

    function renderSafeFormattedText(container, rawText, isAssistant) {
        var text = String(rawText == null ? '' : rawText).replace(/\r\n/g, '\n');

        if (!isAssistant) {
            var userLines = text.split('\n');
            var userP = document.createElement('p');
            userP.className = 'copilot-msg-p';
            userLines.forEach(function (line, index) {
                if (index > 0) {
                    userP.appendChild(document.createElement('br'));
                }
                userP.appendChild(document.createTextNode(line));
            });
            container.appendChild(userP);
            return;
        }

        var lines = text.split('\n');
        var i = 0;

        while (i < lines.length) {
            var line = lines[i];
            var trimmed = line.trim();

            if (trimmed === '') {
                i++;
                continue;
            }

            if (/^\s*```/.test(line)) {
                var codeLines = [];
                i++;
                while (i < lines.length && !/^\s*```\s*$/.test(lines[i])) {
                    codeLines.push(lines[i]);
                    i++;
                }
                if (i < lines.length && /^\s*```\s*$/.test(lines[i])) {
                    i++;
                }
                var preEl = document.createElement('pre');
                preEl.className = 'copilot-msg-pre';
                var codeBlockEl = document.createElement('code');
                codeBlockEl.textContent = codeLines.join('\n');
                preEl.appendChild(codeBlockEl);
                container.appendChild(preEl);
                continue;
            }

            var tableSpec = isTableAt(lines, i);
            if (tableSpec) {
                var tableWrap = document.createElement('div');
                tableWrap.className = 'table-responsive copilot-msg-table-wrap';

                var tableEl = document.createElement('table');
                tableEl.className = 'table table-sm table-bordered copilot-msg-table';

                var thead = document.createElement('thead');
                var headRow = document.createElement('tr');
                tableSpec.headerCells.forEach(function (cellText, colIdx) {
                    var th = document.createElement('th');
                    th.scope = 'col';
                    th.className = 'text-' + tableSpec.alignments[colIdx];
                    appendInlineFormattedText(th, cellText);
                    headRow.appendChild(th);
                });
                thead.appendChild(headRow);
                tableEl.appendChild(thead);

                var tbody = document.createElement('tbody');
                var rowIdx = i + 2;
                var colCount = tableSpec.headerCells.length;
                while (rowIdx < lines.length) {
                    var rowLine = lines[rowIdx];
                    if (rowLine.trim() === '' || /^\s*```/.test(rowLine)) {
                        break;
                    }
                    var rowCells = parsePipeRow(rowLine);
                    if (!rowCells) {
                        break;
                    }
                    var bodyRow = document.createElement('tr');
                    for (var c = 0; c < colCount; c++) {
                        var td = document.createElement('td');
                        td.className = 'text-' + tableSpec.alignments[c];
                        appendInlineFormattedText(td, rowCells[c] !== undefined ? rowCells[c] : '');
                        bodyRow.appendChild(td);
                    }
                    tbody.appendChild(bodyRow);
                    rowIdx++;
                }

                tableEl.appendChild(tbody);
                tableWrap.appendChild(tableEl);
                container.appendChild(tableWrap);
                i = rowIdx;
                continue;
            }

            if (/^\s*(?:-{3,}|\*{3,}|_{3,})\s*$/.test(line)) {
                var hrEl = document.createElement('hr');
                hrEl.className = 'copilot-msg-hr';
                container.appendChild(hrEl);
                i++;
                continue;
            }

            var headingMatch = /^\s*(#{1,6})\s+(.+?)\s*$/.exec(line);
            if (headingMatch) {
                var level = headingMatch[1].length;
                var headingText = headingMatch[2].replace(/\s+#+\s*$/, '').trim();
                var hEl = document.createElement('h' + level);
                hEl.className = 'copilot-msg-h copilot-msg-h--' + level;
                appendInlineFormattedText(hEl, headingText);
                container.appendChild(hEl);
                i++;
                continue;
            }

            if (/^\s*>/.test(line)) {
                var quoteEl = document.createElement('blockquote');
                quoteEl.className = 'copilot-msg-quote';
                var quoteP = null;
                while (i < lines.length && /^\s*>/.test(lines[i])) {
                    var qLine = lines[i].replace(/^\s*>\s?/, '');
                    if (qLine.trim() === '') {
                        if (quoteP) {
                            quoteEl.appendChild(quoteP);
                            quoteP = null;
                        }
                    } else {
                        if (!quoteP) {
                            quoteP = document.createElement('p');
                            quoteP.className = 'copilot-msg-p';
                        } else {
                            quoteP.appendChild(document.createElement('br'));
                        }
                        appendInlineFormattedText(quoteP, qLine);
                    }
                    i++;
                }
                if (quoteP) {
                    quoteEl.appendChild(quoteP);
                }
                if (quoteEl.hasChildNodes()) {
                    container.appendChild(quoteEl);
                }
                continue;
            }

            if (/^\s*[-*•]\s+/.test(line)) {
                var ulEl = document.createElement('ul');
                ulEl.className = 'copilot-msg-list';
                while (i < lines.length) {
                    var ulMatch = /^\s*[-*•]\s+(.+)$/.exec(lines[i]);
                    if (!ulMatch || /^\s*(?:-{3,}|\*{3,})\s*$/.test(lines[i])) {
                        break;
                    }
                    var ulItem = document.createElement('li');
                    appendInlineFormattedText(ulItem, ulMatch[1]);
                    ulEl.appendChild(ulItem);
                    i++;
                }
                container.appendChild(ulEl);
                continue;
            }

            if (/^\s*\d+[.)]\s+/.test(line)) {
                var olEl = document.createElement('ol');
                olEl.className = 'copilot-msg-list';
                while (i < lines.length) {
                    var olMatch = /^\s*\d+[.)]\s+(.+)$/.exec(lines[i]);
                    if (!olMatch) {
                        break;
                    }
                    var olItem = document.createElement('li');
                    appendInlineFormattedText(olItem, olMatch[1]);
                    olEl.appendChild(olItem);
                    i++;
                }
                container.appendChild(olEl);
                continue;
            }

            var pEl = document.createElement('p');
            pEl.className = 'copilot-msg-p';
            var isFirstLine = true;
            while (i < lines.length) {
                var pLine = lines[i];
                if (
                    pLine.trim() === '' ||
                    /^\s*```/.test(pLine) ||
                    /^\s*(?:-{3,}|\*{3,}|_{3,})\s*$/.test(pLine) ||
                    /^\s*(#{1,6})\s+/.test(pLine) ||
                    /^\s*>/.test(pLine) ||
                    /^\s*[-*•]\s+/.test(pLine) ||
                    /^\s*\d+[.)]\s+/.test(pLine) ||
                    isTableAt(lines, i) !== null
                ) {
                    break;
                }
                if (!isFirstLine) {
                    pEl.appendChild(document.createElement('br'));
                }
                appendInlineFormattedText(pEl, pLine);
                isFirstLine = false;
                i++;
            }
            if (!isFirstLine) {
                container.appendChild(pEl);
            } else {
                i++;
            }
        }

        if (!container.hasChildNodes()) {
            var emptyP = document.createElement('p');
            emptyP.className = 'copilot-msg-p';
            emptyP.textContent = text;
            container.appendChild(emptyP);
        }
    }

    function createMessageNode(msg) {
        var role = msg.role === 'user' ? 'user' : 'assistant';
        var wrapper = document.createElement('div');
        wrapper.className = 'copilot-msg copilot-msg--' + role;
        if (msg.localId) {
            wrapper.setAttribute('data-local-id', msg.localId);
        }

        var bubble = document.createElement('div');
        bubble.className = 'copilot-msg-bubble';
        renderSafeFormattedText(bubble, msg.content, role === 'assistant');
        wrapper.appendChild(bubble);

        var meta = document.createElement('div');
        meta.className = 'copilot-msg-meta';

        var who = document.createElement('span');
        who.className = 'copilot-msg-who';
        who.textContent = role === 'user' ? 'Anda' : (state.agentName || 'NARA');
        meta.appendChild(who);

        if (msg.created_at) {
            var timeSpan = document.createElement('span');
            timeSpan.className = 'copilot-msg-time';
            timeSpan.textContent = '· ' + formatDateTime(msg.created_at);
            meta.appendChild(timeSpan);
        }

        var toolsUsed = (msg.metadata && Array.isArray(msg.metadata.tools_used))
            ? msg.metadata.tools_used
            : [];
        toolsUsed.forEach(function (toolName) {
            var tag = document.createElement('span');
            tag.className = 'copilot-msg-tool-tag';
            tag.textContent = TOOL_LABELS[toolName] || toolName;
            tag.title = toolName;
            meta.appendChild(tag);
        });

        wrapper.appendChild(meta);
        return wrapper;
    }

    function scrollMessagesToBottom() {
        if (dom.messages) {
            dom.messages.scrollTop = dom.messages.scrollHeight;
        }
    }

    function renderMessages() {
        if (!dom.messages) {
            return;
        }

        while (dom.messages.firstChild) {
            dom.messages.removeChild(dom.messages.firstChild);
        }

        if (!state.messages || state.messages.length === 0) {
            if (dom.emptyState) {
                dom.emptyState.hidden = false;
                dom.messages.appendChild(dom.emptyState);
            }
            return;
        }

        if (dom.emptyState) {
            dom.emptyState.hidden = true;
        }

        state.messages.forEach(function (msg) {
            dom.messages.appendChild(createMessageNode(msg));
        });

        scrollMessagesToBottom();
    }

    function showChatError(message) {
        if (!dom.chatError || !dom.chatErrorText) {
            return;
        }
        dom.chatErrorText.textContent = message;
        dom.chatError.hidden = false;
    }

    function hideChatError() {
        if (dom.chatError) {
            dom.chatError.hidden = true;
        }
    }

    function setSendingState(sending) {
        state.isSending = sending;
        if (dom.input) {
            dom.input.disabled = sending;
        }
        if (dom.sendBtn) {
            dom.sendBtn.disabled = sending;
        }
        if (dom.typingIndicator) {
            dom.typingIndicator.hidden = !sending;
        }
        if (dom.quickPrompts) {
            var chips = dom.quickPrompts.querySelectorAll('.copilot-prompt-chip');
            Array.prototype.forEach.call(chips, function (chip) {
                chip.disabled = sending;
            });
        }
        if (sending) {
            scrollMessagesToBottom();
        }
    }

    function updateCharCounter() {
        if (!dom.input || !dom.charCount) {
            return;
        }
        var length = dom.input.value.length;
        dom.charCount.textContent = length + ' / ' + MAX_CHARS;
        if (length >= Math.floor(MAX_CHARS * 0.9)) {
            dom.charCount.classList.add('is-near-limit');
        } else {
            dom.charCount.classList.remove('is-near-limit');
        }
    }

    function renderProviderBadges(meta) {
        var providerConfig = (meta && meta.provider_config) ? meta.provider_config : {};
        var providers = Array.isArray(providerConfig.available_providers) ? providerConfig.available_providers : [];
        var activeId = String(providerConfig.provider || '');
        var activeModel = String(providerConfig.model || '');

        var activeSpec = providers.find(function (p) {
            return p && p.id === activeId;
        }) || null;

        if (dom.providerBadge) {
            var providerLabel = activeSpec && activeSpec.label ? activeSpec.label : (activeId || 'Provider');
            var textSpan = dom.providerBadge.querySelector('span');
            if (textSpan) {
                textSpan.textContent = activeModel ? (providerLabel + ' · ' + activeModel) : providerLabel;
            }
        }

        if (dom.keyBadge) {
            var hasKey = Boolean(activeSpec && activeSpec.has_api_key);
            dom.keyBadge.className = 'copilot-pill ' + (hasKey ? 'copilot-pill--success' : 'copilot-pill--warning');
            var keySpan = dom.keyBadge.querySelector('span');
            if (keySpan) {
                keySpan.textContent = hasKey ? 'API Key .env: Aktif' : 'API Key .env: Belum Diatur';
            }
        }
    }

    function renderProjectsAndTools(meta) {
        var projects = (meta && Array.isArray(meta.accessible_projects)) ? meta.accessible_projects : [];
        var allowedTools = (meta && Array.isArray(meta.allowed_tools)) ? meta.allowed_tools : [];

        if (dom.projectsList) {
            while (dom.projectsList.firstChild) {
                dom.projectsList.removeChild(dom.projectsList.firstChild);
            }

            if (projects.length === 0) {
                var noProj = document.createElement('span');
                noProj.className = 'copilot-chip copilot-chip--muted';
                noProj.textContent = 'Belum ada proyek ditugaskan';
                dom.projectsList.appendChild(noProj);
            } else {
                var maxVisible = 10;
                projects.slice(0, maxVisible).forEach(function (project) {
                    var chip = document.createElement('span');
                    chip.className = 'copilot-chip';
                    chip.textContent = project.nama_proyek || ('Proyek #' + project.id_proyek);
                    dom.projectsList.appendChild(chip);
                });

                if (projects.length > maxVisible) {
                    var extraChip = document.createElement('span');
                    extraChip.className = 'copilot-chip copilot-chip--tool';
                    extraChip.textContent = '+' + (projects.length - maxVisible) + ' proyek lainnya';
                    extraChip.title = projects.map(function (p) {
                        return p.nama_proyek || ('Proyek #' + p.id_proyek);
                    }).join(', ');
                    dom.projectsList.appendChild(extraChip);
                }
            }
        }

        if (dom.toolsList) {
            while (dom.toolsList.firstChild) {
                dom.toolsList.removeChild(dom.toolsList.firstChild);
            }

            if (allowedTools.length === 0) {
                var noTool = document.createElement('span');
                noTool.className = 'copilot-chip copilot-chip--muted';
                noTool.textContent = 'Tidak ada tool aktif';
                dom.toolsList.appendChild(noTool);
            } else {
                allowedTools.forEach(function (toolName) {
                    var chip = document.createElement('span');
                    chip.className = 'copilot-chip copilot-chip--tool';
                    chip.title = toolName;

                    var labelSpan = document.createElement('span');
                    labelSpan.textContent = TOOL_LABELS[toolName] || toolName;
                    chip.appendChild(labelSpan);

                    var codeSpan = document.createElement('span');
                    codeSpan.className = 'copilot-chip-code';
                    codeSpan.textContent = '(' + toolName + ')';
                    chip.appendChild(codeSpan);

                    dom.toolsList.appendChild(chip);
                });
            }
        }

        renderQuickPrompts(allowedTools);
    }

    function renderQuickPrompts(allowedTools) {
        if (!dom.quickPrompts) {
            return;
        }
        var tools = Array.isArray(allowedTools) ? allowedTools : [];
        while (dom.quickPrompts.firstChild) {
            dom.quickPrompts.removeChild(dom.quickPrompts.firstChild);
        }

        QUICK_PROMPTS.forEach(function (item) {
            if (item.requiresPermission && tools.indexOf(item.tool) === -1) {
                return;
            }
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'copilot-prompt-chip';
            btn.setAttribute('data-prompt', item.prompt);
            btn.disabled = state.isSending;

            var icon = document.createElement('i');
            icon.className = 'fas fa-bolt';
            icon.setAttribute('aria-hidden', 'true');
            btn.appendChild(icon);

            var span = document.createElement('span');
            span.textContent = item.label;
            btn.appendChild(span);

            btn.addEventListener('click', function () {
                if (state.isSending || !dom.input) {
                    return;
                }
                dom.input.value = item.prompt;
                updateCharCounter();
                sendChatMessage(item.prompt);
            });

            dom.quickPrompts.appendChild(btn);
        });
    }

    function renderTelegramStatus(telegram) {
        var tg = telegram || {};
        var isLinked = Boolean(tg.linked);

        if (dom.telegramStatusBadge) {
            dom.telegramStatusBadge.className = 'copilot-pill ' + (isLinked ? 'copilot-pill--success' : 'copilot-pill--neutral');
            dom.telegramStatusBadge.textContent = isLinked ? 'Terhubung' : 'Belum Terhubung';
        }

        if (dom.telegramLinkedBox) {
            dom.telegramLinkedBox.hidden = !isLinked;
        }
        if (dom.telegramUnlinkedBox) {
            dom.telegramUnlinkedBox.hidden = isLinked;
        }

        if (isLinked) {
            state.pairingCode = '';
            if (dom.telegramCodeBox) {
                dom.telegramCodeBox.hidden = true;
            }
            if (dom.telegramPendingNote) {
                dom.telegramPendingNote.hidden = true;
            }
            if (dom.telegramUsername) {
                dom.telegramUsername.textContent = tg.telegram_username
                    ? ('@' + String(tg.telegram_username).replace(/^@/, ''))
                    : 'Akun Telegram Terverifikasi';
            }
            if (dom.telegramVerifiedAt) {
                dom.telegramVerifiedAt.textContent = formatDateTime(tg.verified_at);
            }
            return;
        }

        if (dom.telegramPendingNote) {
            if (tg.pending_expires_at && !state.pairingCode) {
                dom.telegramPendingNote.textContent = 'Ada kode tautan aktif yang berlaku hingga ' + formatDateTime(tg.pending_expires_at) + '. Buat kode baru jika Anda belum menyalinnya.';
                dom.telegramPendingNote.hidden = false;
            } else {
                dom.telegramPendingNote.hidden = true;
            }
        }
    }

    function renderSelectedProviderKeyStatus() {
        if (!dom.settingKeyStatus || !dom.settingProvider || !state.meta) {
            return;
        }
        var providers = (state.meta.provider_config && Array.isArray(state.meta.provider_config.available_providers))
            ? state.meta.provider_config.available_providers
            : [];
        var selectedId = dom.settingProvider.value;
        var spec = providers.find(function (p) {
            return p && p.id === selectedId;
        });

        while (dom.settingKeyStatus.firstChild) {
            dom.settingKeyStatus.removeChild(dom.settingKeyStatus.firstChild);
        }

        if (!spec) {
            return;
        }

        var badge = document.createElement('span');
        badge.className = 'copilot-pill ' + (spec.has_api_key ? 'copilot-pill--success' : 'copilot-pill--warning');
        badge.textContent = spec.has_api_key
            ? 'API key .env terkonfigurasi'
            : 'API key .env belum diisi di server';
        dom.settingKeyStatus.appendChild(badge);
    }

    function renderAdminSettings(meta) {
        var isAdmin = Boolean(meta && meta.is_admin === true);

        if (dom.settingsPanel) {
            dom.settingsPanel.hidden = !isAdmin;
        }
        if (dom.tabSettingsItem) {
            dom.tabSettingsItem.hidden = !isAdmin;
        }

        if (!isAdmin) {
            if (state.activeTab === 'settings') {
                switchMobileTab('chat');
            }
            return;
        }

        var providerConfig = meta.provider_config || {};
        var providers = Array.isArray(providerConfig.available_providers) ? providerConfig.available_providers : [];

        if (dom.settingProvider) {
            while (dom.settingProvider.firstChild) {
                dom.settingProvider.removeChild(dom.settingProvider.firstChild);
            }
            providers.forEach(function (spec) {
                var option = document.createElement('option');
                option.value = spec.id;
                option.textContent = spec.label + (spec.has_api_key ? ' (API Key OK)' : ' (Belum ada API Key)');
                dom.settingProvider.appendChild(option);
            });
            dom.settingProvider.value = providerConfig.provider || '';
            state.selectedProviderId = dom.settingProvider.value;
        }

        if (dom.modelSuggestions) {
            while (dom.modelSuggestions.firstChild) {
                dom.modelSuggestions.removeChild(dom.modelSuggestions.firstChild);
            }
            var seenModels = {};
            providers.forEach(function (spec) {
                if (spec.default_model && !seenModels[spec.default_model]) {
                    seenModels[spec.default_model] = true;
                    var opt = document.createElement('option');
                    opt.value = spec.default_model;
                    opt.label = spec.label;
                    dom.modelSuggestions.appendChild(opt);
                }
            });
        }

        if (dom.settingModel) {
            dom.settingModel.value = providerConfig.model || '';
        }
        if (dom.settingBaseUrl) {
            dom.settingBaseUrl.value = providerConfig.base_url || '';
            var activeSpec = providers.find(function (p) {
                return p && p.id === (providerConfig.provider || '');
            });
            dom.settingBaseUrl.placeholder = (activeSpec && activeSpec.default_base_url)
                ? activeSpec.default_base_url
                : 'Kosongkan untuk default provider';
        }

        var agentConfig = (meta && meta.agent_config) ? meta.agent_config : {};
        if (dom.settingAgentName) {
            dom.settingAgentName.value = agentConfig.agent_name || 'NARA';
        }
        if (dom.settingAgentSoul) {
            dom.settingAgentSoul.value = agentConfig.agent_soul || '';
        }

        renderSelectedProviderKeyStatus();
    }

    function resolveAgentName(meta) {
        var raw = (meta && meta.agent_config && typeof meta.agent_config.agent_name === 'string')
            ? meta.agent_config.agent_name.trim()
            : '';
        return raw !== '' ? raw : 'NARA';
    }

    function renderAgentIdentity(agentName) {
        var name = agentName || 'NARA';

        if (dom.agentNameBadge) {
            dom.agentNameBadge.textContent = name;
        }
        if (dom.chatSubtitle) {
            dom.chatSubtitle.textContent = 'Tanyakan ringkasan booking, konversi akad, atau cicilan jatuh tempo dengan ' + name + ' sesuai hak akses Anda.';
        }
        if (dom.emptyTitle) {
            dom.emptyTitle.textContent = 'Halo, saya ' + name + ' — AI Copilot SIGAPP';
        }
        if (dom.typingText) {
            dom.typingText.textContent = name + ' sedang memproses jawaban...';
        }
        if (dom.messages) {
            var assistantLabels = dom.messages.querySelectorAll('.copilot-msg--assistant .copilot-msg-who');
            Array.prototype.forEach.call(assistantLabels, function (el) {
                el.textContent = name;
            });
        }
    }

    function renderPolicy(policy) {
        var pol = policy || {};
        var maxMsg = Number(pol.rate_limit_max) > 0 ? Number(pol.rate_limit_max) : 20;
        var winMin = Number(pol.rate_limit_window_minutes) > 0 ? Number(pol.rate_limit_window_minutes) : 10;
        var retentionDays = Number(pol.retention_days) > 0 ? Number(pol.retention_days) : 90;

        if (dom.policyRateLimit) {
            dom.policyRateLimit.textContent = 'Maksimal ' + maxMsg + ' pesan per ' + winMin + ' menit.';
        }
        if (dom.policyRetention) {
            dom.policyRetention.textContent = 'Riwayat percakapan disimpan selama ' + retentionDays + ' hari.';
        }
    }

    function renderMeta(meta) {
        state.meta = meta;
        state.agentName = resolveAgentName(meta);
        renderAgentIdentity(state.agentName);
        renderProviderBadges(meta);
        renderProjectsAndTools(meta);
        renderTelegramStatus(meta ? meta.telegram : null);
        renderAdminSettings(meta);
        renderMemoryReferenceOptions(meta ? meta.memory : null);
        renderPolicy(meta ? meta.policy : null);
    }

    async function loadMeta() {
        try {
            var data = await apiRequest('/api/copilot/meta');
            renderMeta(data);
        } catch (err) {
            showChatError(err.message || 'Gagal memuat status AI Copilot.');
        }
    }

    async function loadHistory() {
        try {
            var data = await apiRequest('/api/copilot/history?limit=30');
            state.messages = Array.isArray(data && data.messages) ? data.messages : [];
            renderMessages();
        } catch (err) {
            showChatError(err.message || 'Gagal memuat riwayat percakapan.');
        }
    }

    async function sendChatMessage(rawText) {
        var text = String(rawText == null ? '' : rawText).trim();
        if (!text) {
            showChatError('Silakan ketik pertanyaan terlebih dahulu.');
            return;
        }
        if (text.length > MAX_CHARS) {
            showChatError('Pesan maksimal ' + MAX_CHARS + ' karakter.');
            return;
        }
        if (state.isSending) {
            return;
        }

        hideChatError();

        var localId = 'local-' + Date.now();
        var optimisticMsg = {
            localId: localId,
            role: 'user',
            content: text,
            created_at: new Date().toISOString()
        };

        state.messages.push(optimisticMsg);
        renderMessages();

        if (dom.input) {
            dom.input.value = '';
            updateCharCounter();
        }

        setSendingState(true);

        try {
            var result = await apiRequest('/api/copilot/chat', {
                method: 'POST',
                jsonBody: { message: text }
            });

            var toolsUsed = (result && Array.isArray(result.tools_used)) ? result.tools_used : [];

            state.messages.push({
                role: 'assistant',
                content: result && result.reply ? result.reply : '',
                metadata: {
                    provider: result ? result.provider : '',
                    model: result ? result.model : '',
                    tools_used: toolsUsed
                },
                created_at: new Date().toISOString()
            });
            renderMessages();

            if (toolsUsed.indexOf('save_user_memory') !== -1) {
                loadMemories();
            }
        } catch (err) {
            if (!err.status || err.status === 422 || err.status === 429 || err.status === 401 || err.status === 403) {
                state.messages = state.messages.filter(function (m) {
                    return m.localId !== localId;
                });
                renderMessages();
                if (dom.input && dom.input.value.trim() === '') {
                    dom.input.value = text;
                    updateCharCounter();
                }
            }
            showChatError(err.message || 'Gagal memproses pertanyaan AI Copilot.');
        } finally {
            setSendingState(false);
            if (dom.input) {
                dom.input.focus();
            }
        }
    }

    async function handleGenerateTelegramLink() {
        if (state.isLinkingTelegram) {
            return;
        }
        state.isLinkingTelegram = true;
        if (dom.telegramLinkBtn) {
            dom.telegramLinkBtn.disabled = true;
        }

        try {
            var data = await apiRequest('/api/copilot/telegram/link', {
                method: 'POST'
            });
            var code = String(data && data.code ? data.code : '');
            state.pairingCode = code;

            if (dom.telegramCode) {
                dom.telegramCode.textContent = code;
            }
            if (dom.telegramCommand) {
                dom.telegramCommand.textContent = '/link ' + code;
            }
            if (dom.telegramStepCmd) {
                dom.telegramStepCmd.textContent = '/link ' + code;
            }
            if (dom.telegramExpires) {
                var mins = (data && data.expires_in_minutes) ? data.expires_in_minutes : 10;
                dom.telegramExpires.textContent = 'Berlaku ' + mins + ' menit (hingga ' + formatDateTime(data ? data.expires_at : '') + ')';
            }
            if (dom.telegramCodeBox) {
                dom.telegramCodeBox.hidden = false;
            }
            if (dom.telegramPendingNote) {
                dom.telegramPendingNote.hidden = true;
            }
        } catch (err) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'Gagal membuat kode', text: err.message });
            } else {
                showChatError(err.message);
            }
        } finally {
            state.isLinkingTelegram = false;
            if (dom.telegramLinkBtn) {
                dom.telegramLinkBtn.disabled = false;
            }
        }
    }

    async function copyTextToClipboard(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            try {
                await navigator.clipboard.writeText(text);
                return true;
            } catch (err) {
                // Fallback below
            }
        }
        var temp = document.createElement('textarea');
        temp.value = text;
        temp.style.position = 'fixed';
        temp.style.left = '-9999px';
        temp.style.opacity = '0';
        document.body.appendChild(temp);
        temp.select();
        var copied = false;
        try {
            copied = document.execCommand('copy');
        } catch (err) {
            copied = false;
        }
        document.body.removeChild(temp);
        return copied;
    }

    async function handleCopyTelegramCommand() {
        var code = state.pairingCode || (dom.telegramCode ? dom.telegramCode.textContent.trim() : '');
        if (!code || code === '------') {
            return;
        }
        var commandText = '/link ' + code;
        var ok = await copyTextToClipboard(commandText);

        if (ok && dom.telegramCopyBtn) {
            var copyLabel = byId('copilot-telegram-copy-label');
            if (copyLabel) {
                copyLabel.textContent = 'Tersalin!';
                setTimeout(function () {
                    copyLabel.textContent = 'Salin /link';
                }, 1800);
            }
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: ok ? 'success' : 'info',
                title: ok ? 'Perintah Disalin' : 'Salin Manual',
                text: ok ? ('Perintah "' + commandText + '" disalin ke clipboard.') : commandText,
                timer: 1800,
                showConfirmButton: false
            });
        }
    }

    async function confirmAction(title, text, confirmText) {
        if (typeof Swal !== 'undefined') {
            var result = await Swal.fire({
                icon: 'warning',
                title: title,
                text: text,
                showCancelButton: true,
                confirmButtonText: confirmText || 'Ya, Putuskan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626'
            });
            return Boolean(result && result.isConfirmed);
        }
        return window.confirm(text);
    }

    async function handleUnlinkTelegram() {
        if (state.isUnlinkingTelegram) {
            return;
        }

        var confirmed = await confirmAction(
            'Putuskan Tautan Telegram?',
            'Akun Telegram Anda tidak akan bisa mengakses AI Copilot sampai ditautkan ulang.'
        );
        if (!confirmed) {
            return;
        }

        state.isUnlinkingTelegram = true;
        if (dom.telegramUnlinkBtn) {
            dom.telegramUnlinkBtn.disabled = true;
        }

        try {
            await apiRequest('/api/copilot/telegram/link', {
                method: 'DELETE'
            });
            state.pairingCode = '';
            await loadMeta();
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Tautan Diputuskan',
                    text: 'Tautan Telegram berhasil diputuskan.',
                    timer: 1800,
                    showConfirmButton: false
                });
            }
        } catch (err) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'Gagal Memutuskan Tautan', text: err.message });
            } else {
                showChatError(err.message);
            }
        } finally {
            state.isUnlinkingTelegram = false;
            if (dom.telegramUnlinkBtn) {
                dom.telegramUnlinkBtn.disabled = false;
            }
        }
    }

    function showSettingsFeedback(message, isSuccess) {
        if (!dom.settingsFeedback) {
            return;
        }
        dom.settingsFeedback.className = 'copilot-inline-feedback ' +
            (isSuccess ? 'copilot-inline-feedback--success' : 'copilot-inline-feedback--error');
        dom.settingsFeedback.textContent = message;
        dom.settingsFeedback.hidden = false;
    }

    function handleProviderChange() {
        if (!dom.settingProvider || !state.meta) {
            return;
        }
        var providers = (state.meta.provider_config && Array.isArray(state.meta.provider_config.available_providers))
            ? state.meta.provider_config.available_providers
            : [];
        var prevId = state.selectedProviderId;
        var nextId = dom.settingProvider.value;

        var prevSpec = providers.find(function (p) { return p && p.id === prevId; });
        var nextSpec = providers.find(function (p) { return p && p.id === nextId; });

        if (dom.settingModel && nextSpec) {
            var currentModel = dom.settingModel.value.trim();
            if (currentModel === '' || (prevSpec && currentModel === prevSpec.default_model)) {
                dom.settingModel.value = nextSpec.default_model || '';
            }
        }

        if (dom.settingBaseUrl && nextSpec) {
            var currentBaseUrl = dom.settingBaseUrl.value.trim();
            if (currentBaseUrl === '' || (prevSpec && currentBaseUrl === prevSpec.default_base_url)) {
                dom.settingBaseUrl.value = nextSpec.default_base_url || '';
            }
            dom.settingBaseUrl.placeholder = nextSpec.default_base_url || 'Kosongkan untuk default provider';
        }

        state.selectedProviderId = nextId;
        renderSelectedProviderKeyStatus();
    }

    async function handleSaveSettings(event) {
        event.preventDefault();
        if (state.isSavingSettings || !dom.settingProvider || !dom.settingModel) {
            return;
        }

        var provider = dom.settingProvider.value.trim();
        var model = dom.settingModel.value.trim();
        var baseUrl = dom.settingBaseUrl ? dom.settingBaseUrl.value.trim() : '';
        var agentName = dom.settingAgentName ? dom.settingAgentName.value.trim() : '';
        var agentSoul = dom.settingAgentSoul ? dom.settingAgentSoul.value.trim() : '';

        if (!provider || !model) {
            showSettingsFeedback('Provider dan nama model wajib diisi.', false);
            return;
        }

        state.isSavingSettings = true;
        if (dom.settingsSaveBtn) {
            dom.settingsSaveBtn.disabled = true;
        }
        if (dom.settingsFeedback) {
            dom.settingsFeedback.hidden = true;
        }

        try {
            await apiRequest('/api/copilot/settings', {
                method: 'POST',
                jsonBody: {
                    provider: provider,
                    model: model,
                    base_url: baseUrl !== '' ? baseUrl : null,
                    agent_name: agentName,
                    agent_soul: agentSoul
                }
            });

            await loadMeta();
            showSettingsFeedback('Pengaturan AI Copilot berhasil disimpan.', true);
        } catch (err) {
            showSettingsFeedback(err.message || 'Gagal menyimpan pengaturan AI.', false);
        } finally {
            state.isSavingSettings = false;
            if (dom.settingsSaveBtn) {
                dom.settingsSaveBtn.disabled = false;
            }
        }
    }

    function isMemoryAdmin() {
        if (state.memoryRefOptions && typeof state.memoryRefOptions.is_admin === 'boolean') {
            return state.memoryRefOptions.is_admin;
        }
        return Boolean(state.meta && state.meta.is_admin === true);
    }

    function showMemoryFeedback(message, isSuccess) {
        if (!dom.memoryFeedback) {
            return;
        }
        dom.memoryFeedback.className = 'copilot-inline-feedback ' +
            (isSuccess ? 'copilot-inline-feedback--success' : 'copilot-inline-feedback--error');
        dom.memoryFeedback.textContent = message;
        dom.memoryFeedback.hidden = false;
    }

    function hideMemoryFeedback() {
        if (dom.memoryFeedback) {
            dom.memoryFeedback.hidden = true;
        }
    }

    function updateMemoryCharCounter() {
        if (!dom.memoryContent || !dom.memoryCharCount) {
            return;
        }
        var maxLen = Number(state.memoryLimits && state.memoryLimits.max_content_length) > 0
            ? Number(state.memoryLimits.max_content_length)
            : 500;
        var length = dom.memoryContent.value.length;
        dom.memoryCharCount.textContent = length + ' / ' + maxLen;
        if (length >= Math.floor(maxLen * 0.9)) {
            dom.memoryCharCount.classList.add('is-near-limit');
        } else {
            dom.memoryCharCount.classList.remove('is-near-limit');
        }
    }

    function populateSelectOptions(selectEl, items, placeholderText, mapItem) {
        if (!selectEl) {
            return;
        }
        var currentVal = selectEl.value;
        while (selectEl.firstChild) {
            selectEl.removeChild(selectEl.firstChild);
        }
        if (placeholderText !== null && placeholderText !== undefined) {
            var placeholderOpt = document.createElement('option');
            placeholderOpt.value = '';
            placeholderOpt.textContent = placeholderText;
            selectEl.appendChild(placeholderOpt);
        }

        var validValues = {};
        (Array.isArray(items) ? items : []).forEach(function (item) {
            var mapped = mapItem(item);
            if (!mapped) {
                return;
            }
            var opt = document.createElement('option');
            opt.value = String(mapped.value);
            opt.textContent = String(mapped.label);
            selectEl.appendChild(opt);
            validValues[opt.value] = true;
        });

        if (currentVal && validValues[currentVal]) {
            selectEl.value = currentVal;
        } else if (selectEl.options.length > 0 && (placeholderText === null || placeholderText === undefined)) {
            selectEl.selectedIndex = 0;
        } else {
            selectEl.value = '';
        }
    }

    function renderMemoryReferenceOptions(refOptions) {
        var opts = refOptions || (state.meta && state.meta.memory) || {};
        state.memoryRefOptions = opts;

        if (opts.limits && typeof opts.limits === 'object') {
            state.memoryLimits = Object.assign({}, state.memoryLimits, opts.limits);
            if (dom.memoryTitle && Number(state.memoryLimits.max_title_length) > 0) {
                dom.memoryTitle.maxLength = Number(state.memoryLimits.max_title_length);
            }
            if (dom.memoryContent && Number(state.memoryLimits.max_content_length) > 0) {
                dom.memoryContent.maxLength = Number(state.memoryLimits.max_content_length);
            }
            updateMemoryCharCounter();
        }

        var isAdmin = Boolean(opts.is_admin === true || (state.meta && state.meta.is_admin === true));
        var allowedScopes = Array.isArray(opts.scopes) && opts.scopes.length > 0
            ? opts.scopes
            : (isAdmin ? ['global', 'group', 'project', 'user'] : ['user']);
        var allowedCategories = Array.isArray(opts.categories) && opts.categories.length > 0
            ? opts.categories
            : ['preference', 'business_rule', 'project_context', 'summary'];

        if (dom.memoryFilter) {
            var prevFilter = state.memoryFilter || dom.memoryFilter.value || '';
            var filterOptions = [{ value: '', label: 'Semua' }];
            if (isAdmin) {
                ['user', 'global', 'group', 'project'].forEach(function (scopeKey) {
                    if (allowedScopes.indexOf(scopeKey) !== -1) {
                        filterOptions.push({
                            value: scopeKey,
                            label: MEMORY_SCOPE_LABELS[scopeKey] || scopeKey
                        });
                    }
                });
            } else {
                filterOptions.push({ value: 'user', label: MEMORY_SCOPE_LABELS.user });
            }

            populateSelectOptions(dom.memoryFilter, filterOptions, null, function (entry) {
                return entry;
            });
            var hasPrevFilter = filterOptions.some(function (entry) {
                return entry.value === prevFilter;
            });
            dom.memoryFilter.value = hasPrevFilter ? prevFilter : '';
            state.memoryFilter = dom.memoryFilter.value;
        }

        if (dom.memoryScope) {
            var scopeOrder = isAdmin ? ['user', 'global', 'group', 'project'] : ['user'];
            var scopeChoices = scopeOrder.filter(function (s) {
                return allowedScopes.indexOf(s) !== -1;
            });
            if (scopeChoices.length === 0) {
                scopeChoices = ['user'];
            }
            var prevScope = dom.memoryScope.value || 'user';
            populateSelectOptions(dom.memoryScope, scopeChoices, null, function (scopeKey) {
                return {
                    value: scopeKey,
                    label: MEMORY_SCOPE_OPTION_LABELS[scopeKey] || scopeKey
                };
            });
            dom.memoryScope.value = scopeChoices.indexOf(prevScope) !== -1 ? prevScope : scopeChoices[0];
            dom.memoryScope.disabled = !isAdmin;
        }

        if (dom.memoryCategory) {
            var prevCat = dom.memoryCategory.value || 'preference';
            populateSelectOptions(dom.memoryCategory, allowedCategories, null, function (catKey) {
                return {
                    value: catKey,
                    label: MEMORY_CATEGORY_LABELS[catKey] || catKey
                };
            });
            if (allowedCategories.indexOf(prevCat) !== -1) {
                dom.memoryCategory.value = prevCat;
            }
        }

        if (dom.memoryGroup) {
            populateSelectOptions(dom.memoryGroup, opts.groups, '-- Pilih Grup / Role --', function (grp) {
                if (!grp || !grp.id) {
                    return null;
                }
                var label = grp.name ? String(grp.name) : ('Grup #' + grp.id);
                if (grp.description) {
                    label += ' — ' + String(grp.description);
                }
                return { value: grp.id, label: label };
            });
        }

        if (dom.memoryProject) {
            populateSelectOptions(dom.memoryProject, opts.projects, '-- Pilih Proyek --', function (proj) {
                if (!proj || !proj.id_proyek) {
                    return null;
                }
                return {
                    value: proj.id_proyek,
                    label: proj.nama_proyek ? String(proj.nama_proyek) : ('Proyek #' + proj.id_proyek)
                };
            });
        }

        if (dom.memoryRequiredTool) {
            populateSelectOptions(dom.memoryRequiredTool, opts.tools, 'Tanpa Prasyarat Tool (Semua)', function (toolName) {
                if (!toolName) {
                    return null;
                }
                var t = String(toolName);
                return {
                    value: t,
                    label: TOOL_LABELS[t] ? (TOOL_LABELS[t] + ' (' + t + ')') : t
                };
            });
        }

        handleMemoryScopeChange();
    }

    function handleMemoryScopeChange() {
        var scope = dom.memoryScope ? dom.memoryScope.value : 'user';
        var isAdmin = isMemoryAdmin();

        if (dom.memoryGroupWrap) {
            dom.memoryGroupWrap.hidden = !(isAdmin && scope === 'group');
        }
        if (dom.memoryProjectWrap) {
            dom.memoryProjectWrap.hidden = !(isAdmin && scope === 'project');
        }
        if (dom.memoryToolWrap) {
            dom.memoryToolWrap.hidden = !(isAdmin && (scope === 'global' || scope === 'group' || scope === 'project'));
        }
    }

    function resolveMemoryGroupName(groupId) {
        var idNum = Number(groupId || 0);
        if (idNum <= 0) {
            return '';
        }
        var groups = (state.memoryRefOptions && Array.isArray(state.memoryRefOptions.groups))
            ? state.memoryRefOptions.groups
            : [];
        var found = groups.find(function (g) {
            return g && Number(g.id) === idNum;
        });
        return (found && found.name) ? String(found.name) : ('Grup #' + idNum);
    }

    function resolveMemoryProjectName(projectId) {
        var idNum = Number(projectId || 0);
        if (idNum <= 0) {
            return '';
        }
        var projects = (state.memoryRefOptions && Array.isArray(state.memoryRefOptions.projects))
            ? state.memoryRefOptions.projects
            : [];
        var found = projects.find(function (p) {
            return p && Number(p.id_proyek) === idNum;
        });
        return (found && found.nama_proyek) ? String(found.nama_proyek) : ('Proyek #' + idNum);
    }

    function createMemoryItemNode(item) {
        var card = document.createElement('div');
        card.className = 'copilot-memory-item';
        card.setAttribute('data-memory-id', String(item.id || ''));
        if (Number(state.editingMemoryId) > 0 && Number(state.editingMemoryId) === Number(item.id)) {
            card.classList.add('is-editing');
        }

        var header = document.createElement('div');
        header.className = 'copilot-memory-item-header';

        var badges = document.createElement('div');
        badges.className = 'copilot-memory-item-badges';

        var scopeKey = String(item.scope || 'user');
        var scopeBadge = document.createElement('span');
        scopeBadge.className = 'copilot-memory-badge copilot-memory-badge--scope-' + scopeKey;
        scopeBadge.textContent = MEMORY_SCOPE_LABELS[scopeKey] || scopeKey;
        badges.appendChild(scopeBadge);

        var catKey = String(item.category || 'preference');
        var catBadge = document.createElement('span');
        catBadge.className = 'copilot-memory-badge copilot-memory-badge--category';
        catBadge.textContent = MEMORY_CATEGORY_LABELS[catKey] || catKey;
        badges.appendChild(catBadge);

        var importanceVal = Number(item.importance || 3);
        var prioBadge = document.createElement('span');
        prioBadge.className = 'copilot-memory-badge copilot-memory-badge--priority';
        prioBadge.textContent = 'P' + importanceVal;
        prioBadge.title = 'Prioritas ' + importanceVal + ' dari 5';
        badges.appendChild(prioBadge);

        if (item.source === 'ai_tool') {
            var sourceBadge = document.createElement('span');
            sourceBadge.className = 'copilot-memory-badge copilot-memory-badge--source';
            sourceBadge.textContent = 'Dari Chat';
            badges.appendChild(sourceBadge);
        }

        header.appendChild(badges);

        var actions = document.createElement('div');
        actions.className = 'copilot-memory-item-actions';

        var editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.className = 'btn btn-sm btn-outline-primary copilot-memory-action-btn';
        editBtn.setAttribute('data-memory-action', 'edit');
        editBtn.title = 'Edit memori';
        editBtn.setAttribute('aria-label', 'Edit memori ' + String(item.title || ''));
        var editIcon = document.createElement('i');
        editIcon.className = 'fas fa-pen';
        editIcon.setAttribute('aria-hidden', 'true');
        editBtn.appendChild(editIcon);
        editBtn.addEventListener('click', function () {
            startEditMemory(item);
        });
        actions.appendChild(editBtn);

        var deleteBtn = document.createElement('button');
        deleteBtn.type = 'button';
        deleteBtn.className = 'btn btn-sm btn-outline-danger copilot-memory-action-btn';
        deleteBtn.setAttribute('data-memory-action', 'delete');
        deleteBtn.title = 'Hapus memori';
        deleteBtn.setAttribute('aria-label', 'Hapus memori ' + String(item.title || ''));
        deleteBtn.disabled = Number(state.deletingMemoryId) === Number(item.id);
        var deleteIcon = document.createElement('i');
        deleteIcon.className = 'fas fa-trash-alt';
        deleteIcon.setAttribute('aria-hidden', 'true');
        deleteBtn.appendChild(deleteIcon);
        deleteBtn.addEventListener('click', function () {
            handleDeleteMemory(item);
        });
        actions.appendChild(deleteBtn);

        header.appendChild(actions);
        card.appendChild(header);

        var titleEl = document.createElement('div');
        titleEl.className = 'copilot-memory-item-title';
        titleEl.textContent = String(item.title || '-');
        card.appendChild(titleEl);

        var contentEl = document.createElement('div');
        contentEl.className = 'copilot-memory-item-content';
        contentEl.textContent = String(item.content || '');
        card.appendChild(contentEl);

        var meta = document.createElement('div');
        meta.className = 'copilot-memory-item-meta';

        if (scopeKey === 'group' && item.target_group_id) {
            var grpTag = document.createElement('span');
            grpTag.className = 'copilot-memory-meta-tag';
            grpTag.textContent = 'Grup: ' + resolveMemoryGroupName(item.target_group_id);
            meta.appendChild(grpTag);
        }

        if (scopeKey === 'project' && item.id_proyek) {
            var projTag = document.createElement('span');
            projTag.className = 'copilot-memory-meta-tag';
            projTag.textContent = 'Proyek: ' + resolveMemoryProjectName(item.id_proyek);
            meta.appendChild(projTag);
        }

        if (item.required_tool) {
            var toolTag = document.createElement('span');
            toolTag.className = 'copilot-memory-meta-tag';
            toolTag.textContent = 'Tool: ' + (TOOL_LABELS[item.required_tool] || item.required_tool);
            meta.appendChild(toolTag);
        }

        var timeSpan = document.createElement('span');
        timeSpan.textContent = formatDateTime(item.updated_at || item.created_at);
        meta.appendChild(timeSpan);

        card.appendChild(meta);
        return card;
    }

    function renderMemories() {
        var items = Array.isArray(state.memories) ? state.memories : [];

        if (dom.memoryCountBadge) {
            dom.memoryCountBadge.textContent = items.length + ' Item';
            dom.memoryCountBadge.className = 'copilot-pill ' +
                (items.length > 0 ? 'copilot-pill--primary' : 'copilot-pill--neutral');
        }

        if (!dom.memoryList) {
            return;
        }

        while (dom.memoryList.firstChild) {
            dom.memoryList.removeChild(dom.memoryList.firstChild);
        }

        if (items.length === 0) {
            if (dom.memoryEmpty) {
                dom.memoryEmpty.hidden = false;
            }
            dom.memoryList.hidden = true;
            return;
        }

        if (dom.memoryEmpty) {
            dom.memoryEmpty.hidden = true;
        }
        dom.memoryList.hidden = false;

        items.forEach(function (item) {
            dom.memoryList.appendChild(createMemoryItemNode(item));
        });
    }

    async function loadMemories(scopeFilter) {
        if (scopeFilter !== undefined) {
            state.memoryFilter = String(scopeFilter || '');
            if (dom.memoryFilter && dom.memoryFilter.value !== state.memoryFilter) {
                dom.memoryFilter.value = state.memoryFilter;
            }
        } else if (dom.memoryFilter) {
            state.memoryFilter = String(dom.memoryFilter.value || '');
        }

        state.isLoadingMemories = true;
        if (dom.memoryRefreshBtn) {
            dom.memoryRefreshBtn.disabled = true;
        }

        try {
            var path = '/api/copilot/memories';
            if (state.memoryFilter !== '') {
                path += '?scope=' + encodeURIComponent(state.memoryFilter);
            }
            var data = await apiRequest(path);
            if (data && data.reference_options) {
                renderMemoryReferenceOptions(data.reference_options);
            }
            state.memories = Array.isArray(data && data.items) ? data.items : [];
            renderMemories();
        } catch (err) {
            showMemoryFeedback(err.message || 'Gagal memuat daftar memori agent.', false);
        } finally {
            state.isLoadingMemories = false;
            if (dom.memoryRefreshBtn) {
                dom.memoryRefreshBtn.disabled = false;
            }
        }
    }

    function startEditMemory(item) {
        if (!item || !dom.memoryForm) {
            return;
        }
        hideMemoryFeedback();
        state.editingMemoryId = Number(item.id || 0);

        if (dom.memoryId) {
            dom.memoryId.value = String(item.id || '');
        }
        if (dom.memoryScope) {
            dom.memoryScope.value = String(item.scope || 'user');
        }
        handleMemoryScopeChange();

        if (dom.memoryGroup) {
            dom.memoryGroup.value = item.target_group_id ? String(item.target_group_id) : '';
        }
        if (dom.memoryProject) {
            dom.memoryProject.value = item.id_proyek ? String(item.id_proyek) : '';
        }
        if (dom.memoryRequiredTool) {
            dom.memoryRequiredTool.value = item.required_tool ? String(item.required_tool) : '';
        }
        if (dom.memoryCategory) {
            dom.memoryCategory.value = String(item.category || 'preference');
        }
        if (dom.memoryImportance) {
            dom.memoryImportance.value = String(item.importance || 3);
        }
        if (dom.memoryTitle) {
            dom.memoryTitle.value = String(item.title || '');
        }
        if (dom.memoryContent) {
            dom.memoryContent.value = String(item.content || '');
            updateMemoryCharCounter();
        }
        if (dom.memoryCancelBtn) {
            dom.memoryCancelBtn.hidden = false;
        }
        if (dom.memorySaveLabel) {
            dom.memorySaveLabel.textContent = 'Perbarui Memori';
        }

        renderMemories();
        if (dom.memoryTitle) {
            dom.memoryTitle.focus();
        }
    }

    function cancelEditMemory() {
        state.editingMemoryId = null;

        if (dom.memoryId) {
            dom.memoryId.value = '';
        }
        if (dom.memoryScope) {
            dom.memoryScope.value = 'user';
        }
        handleMemoryScopeChange();

        if (dom.memoryGroup) {
            dom.memoryGroup.value = '';
        }
        if (dom.memoryProject) {
            dom.memoryProject.value = '';
        }
        if (dom.memoryRequiredTool) {
            dom.memoryRequiredTool.value = '';
        }
        if (dom.memoryCategory) {
            dom.memoryCategory.value = 'preference';
        }
        if (dom.memoryImportance) {
            dom.memoryImportance.value = '3';
        }
        if (dom.memoryTitle) {
            dom.memoryTitle.value = '';
        }
        if (dom.memoryContent) {
            dom.memoryContent.value = '';
            updateMemoryCharCounter();
        }
        if (dom.memoryCancelBtn) {
            dom.memoryCancelBtn.hidden = true;
        }
        if (dom.memorySaveLabel) {
            dom.memorySaveLabel.textContent = 'Simpan Memori';
        }

        renderMemories();
    }

    async function handleSaveMemory(event) {
        event.preventDefault();
        if (state.isSavingMemory || !dom.memoryTitle || !dom.memoryContent) {
            return;
        }

        hideMemoryFeedback();

        var editingId = dom.memoryId ? Number(dom.memoryId.value || 0) : 0;
        var scope = dom.memoryScope ? String(dom.memoryScope.value || 'user').trim() : 'user';
        var category = dom.memoryCategory ? String(dom.memoryCategory.value || 'preference').trim() : 'preference';
        var importance = dom.memoryImportance ? Number(dom.memoryImportance.value || 3) : 3;
        var title = dom.memoryTitle.value.trim();
        var content = dom.memoryContent.value.trim();
        var groupId = dom.memoryGroup ? dom.memoryGroup.value.trim() : '';
        var projectId = dom.memoryProject ? dom.memoryProject.value.trim() : '';
        var requiredTool = dom.memoryRequiredTool ? dom.memoryRequiredTool.value.trim() : '';

        var maxTitleLen = Number(state.memoryLimits && state.memoryLimits.max_title_length) > 0
            ? Number(state.memoryLimits.max_title_length)
            : 100;
        var maxContentLen = Number(state.memoryLimits && state.memoryLimits.max_content_length) > 0
            ? Number(state.memoryLimits.max_content_length)
            : 500;

        if (!title) {
            showMemoryFeedback('Judul memori wajib diisi.', false);
            dom.memoryTitle.focus();
            return;
        }
        if (title.length > maxTitleLen) {
            showMemoryFeedback('Judul memori maksimal ' + maxTitleLen + ' karakter.', false);
            dom.memoryTitle.focus();
            return;
        }
        if (!content) {
            showMemoryFeedback('Konten memori wajib diisi.', false);
            dom.memoryContent.focus();
            return;
        }
        if (content.length > maxContentLen) {
            showMemoryFeedback('Konten memori maksimal ' + maxContentLen + ' karakter.', false);
            dom.memoryContent.focus();
            return;
        }
        if (scope === 'group' && !groupId) {
            showMemoryFeedback('Pilih grup/role target untuk memori scope Grup.', false);
            if (dom.memoryGroup) {
                dom.memoryGroup.focus();
            }
            return;
        }
        if (scope === 'project' && !projectId) {
            showMemoryFeedback('Pilih proyek target untuk memori scope Proyek.', false);
            if (dom.memoryProject) {
                dom.memoryProject.focus();
            }
            return;
        }

        var payload = {
            scope: scope,
            category: category,
            title: title,
            content: content,
            importance: importance
        };

        if (scope === 'group') {
            payload.target_group_id = Number(groupId);
        }
        if (scope === 'project') {
            payload.id_proyek = Number(projectId);
        }
        if (scope === 'global' || scope === 'group' || scope === 'project') {
            payload.required_tool = requiredTool !== '' ? requiredTool : null;
        }

        state.isSavingMemory = true;
        if (dom.memorySaveBtn) {
            dom.memorySaveBtn.disabled = true;
        }

        try {
            if (editingId > 0) {
                await apiRequest('/api/copilot/memories/' + editingId, {
                    method: 'PUT',
                    jsonBody: payload
                });
            } else {
                await apiRequest('/api/copilot/memories', {
                    method: 'POST',
                    jsonBody: payload
                });
            }

            cancelEditMemory();
            showMemoryFeedback(
                editingId > 0 ? 'Memori berhasil diperbarui.' : 'Memori berhasil disimpan.',
                true
            );
            await loadMemories();
        } catch (err) {
            showMemoryFeedback(err.message || 'Gagal menyimpan memori.', false);
        } finally {
            state.isSavingMemory = false;
            if (dom.memorySaveBtn) {
                dom.memorySaveBtn.disabled = false;
            }
        }
    }

    async function handleDeleteMemory(item) {
        if (!item || !item.id || Number(state.deletingMemoryId) === Number(item.id)) {
            return;
        }

        var confirmed = await confirmAction(
            'Hapus Memori Agent?',
            'Memori "' + String(item.title || '') + '" akan dihapus permanen dan tidak lagi digunakan Copilot.',
            'Ya, Hapus'
        );
        if (!confirmed) {
            return;
        }

        hideMemoryFeedback();
        state.deletingMemoryId = Number(item.id);
        renderMemories();

        try {
            await apiRequest('/api/copilot/memories/' + item.id, {
                method: 'DELETE'
            });
            if (Number(state.editingMemoryId) === Number(item.id)) {
                cancelEditMemory();
            }
            showMemoryFeedback('Memori berhasil dihapus.', true);
            await loadMemories();
        } catch (err) {
            showMemoryFeedback(err.message || 'Gagal menghapus memori.', false);
        } finally {
            state.deletingMemoryId = null;
            renderMemories();
        }
    }

    function switchMobileTab(tabName) {
        state.activeTab = tabName;

        var tabButtons = document.querySelectorAll('#copilot-mobile-tabs [data-copilot-tab]');
        Array.prototype.forEach.call(tabButtons, function (btn) {
            var isTarget = btn.getAttribute('data-copilot-tab') === tabName;
            btn.classList.toggle('active', isTarget);
            btn.setAttribute('aria-selected', isTarget ? 'true' : 'false');
        });

        var panels = document.querySelectorAll('.copilot-page [data-copilot-panel]');
        Array.prototype.forEach.call(panels, function (panel) {
            var isTarget = panel.getAttribute('data-copilot-panel') === tabName;
            panel.classList.toggle('is-active', isTarget);
        });
    }

    function bindEvents() {
        if (dom.chatForm) {
            dom.chatForm.addEventListener('submit', function (event) {
                event.preventDefault();
                sendChatMessage(dom.input ? dom.input.value : '');
            });
        }

        if (dom.input) {
            dom.input.addEventListener('input', updateCharCounter);
            dom.input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' && !event.shiftKey) {
                    event.preventDefault();
                    sendChatMessage(dom.input.value);
                }
            });
        }

        if (dom.chatErrorClose) {
            dom.chatErrorClose.addEventListener('click', hideChatError);
        }

        if (dom.refreshMetaBtn) {
            dom.refreshMetaBtn.addEventListener('click', function () {
                loadMeta();
            });
        }

        if (dom.historyRefreshBtn) {
            dom.historyRefreshBtn.addEventListener('click', function () {
                loadHistory();
            });
        }

        if (dom.telegramLinkBtn) {
            dom.telegramLinkBtn.addEventListener('click', handleGenerateTelegramLink);
        }

        if (dom.telegramCopyBtn) {
            dom.telegramCopyBtn.addEventListener('click', handleCopyTelegramCommand);
        }

        if (dom.telegramRefreshBtn) {
            dom.telegramRefreshBtn.addEventListener('click', loadMeta);
        }

        if (dom.telegramUnlinkBtn) {
            dom.telegramUnlinkBtn.addEventListener('click', handleUnlinkTelegram);
        }

        if (dom.memoryFilter) {
            dom.memoryFilter.addEventListener('change', function () {
                loadMemories(dom.memoryFilter.value);
            });
        }

        if (dom.memoryRefreshBtn) {
            dom.memoryRefreshBtn.addEventListener('click', function () {
                loadMemories();
            });
        }

        if (dom.memoryScope) {
            dom.memoryScope.addEventListener('change', handleMemoryScopeChange);
        }

        if (dom.memoryContent) {
            dom.memoryContent.addEventListener('input', updateMemoryCharCounter);
        }

        if (dom.memoryForm) {
            dom.memoryForm.addEventListener('submit', handleSaveMemory);
        }

        if (dom.memoryCancelBtn) {
            dom.memoryCancelBtn.addEventListener('click', function () {
                hideMemoryFeedback();
                cancelEditMemory();
            });
        }

        if (dom.settingProvider) {
            dom.settingProvider.addEventListener('change', handleProviderChange);
        }

        if (dom.settingsForm) {
            dom.settingsForm.addEventListener('submit', handleSaveSettings);
        }

        var tabButtons = document.querySelectorAll('#copilot-mobile-tabs [data-copilot-tab]');
        Array.prototype.forEach.call(tabButtons, function (btn) {
            btn.addEventListener('click', function () {
                var target = btn.getAttribute('data-copilot-tab') || 'chat';
                switchMobileTab(target);
            });
        });
    }

    function cacheDom() {
        dom.providerBadge = byId('copilot-provider-badge');
        dom.keyBadge = byId('copilot-key-badge');
        dom.refreshMetaBtn = byId('copilot-refresh-meta-btn');
        dom.projectsList = byId('copilot-projects-list');
        dom.toolsList = byId('copilot-tools-list');

        dom.messages = byId('copilot-messages');
        dom.agentNameBadge = byId('copilot-agent-name-badge');
        dom.chatSubtitle = byId('copilot-chat-subtitle');
        dom.emptyState = byId('copilot-empty-state');
        dom.emptyTitle = byId('copilot-empty-title');
        dom.typingIndicator = byId('copilot-typing-indicator');
        dom.typingText = byId('copilot-typing-text');
        dom.chatError = byId('copilot-chat-error');
        dom.chatErrorText = byId('copilot-chat-error-text');
        dom.chatErrorClose = byId('copilot-chat-error-close');
        dom.historyRefreshBtn = byId('copilot-history-refresh-btn');

        dom.quickPrompts = byId('copilot-quick-prompts');
        dom.chatForm = byId('copilot-chat-form');
        dom.input = byId('copilot-input');
        dom.charCount = byId('copilot-char-count');
        dom.sendBtn = byId('copilot-send-btn');

        dom.telegramStatusBadge = byId('copilot-telegram-status-badge');
        dom.telegramUnlinkedBox = byId('copilot-telegram-unlinked');
        dom.telegramPendingNote = byId('copilot-telegram-pending-note');
        dom.telegramCodeBox = byId('copilot-telegram-code-box');
        dom.telegramCode = byId('copilot-telegram-code');
        dom.telegramExpires = byId('copilot-telegram-expires');
        dom.telegramCommand = byId('copilot-telegram-command');
        dom.telegramStepCmd = byId('copilot-telegram-step-cmd');
        dom.telegramCopyBtn = byId('copilot-telegram-copy-btn');
        dom.telegramLinkBtn = byId('copilot-telegram-link-btn');
        dom.telegramRefreshBtn = byId('copilot-telegram-refresh-btn');
        dom.telegramLinkedBox = byId('copilot-telegram-linked');
        dom.telegramUsername = byId('copilot-telegram-username');
        dom.telegramVerifiedAt = byId('copilot-telegram-verified-at');
        dom.telegramUnlinkBtn = byId('copilot-telegram-unlink-btn');

        dom.memoryPanel = byId('copilot-memory-panel');
        dom.memoryCountBadge = byId('copilot-memory-count-badge');
        dom.memoryRefreshBtn = byId('copilot-memory-refresh-btn');
        dom.memoryFilter = byId('copilot-memory-filter');
        dom.memoryForm = byId('copilot-memory-form');
        dom.memoryId = byId('copilot-memory-id');
        dom.memoryScope = byId('copilot-memory-scope');
        dom.memoryGroupWrap = byId('copilot-memory-group-wrap');
        dom.memoryGroup = byId('copilot-memory-group');
        dom.memoryProjectWrap = byId('copilot-memory-project-wrap');
        dom.memoryProject = byId('copilot-memory-project');
        dom.memoryToolWrap = byId('copilot-memory-tool-wrap');
        dom.memoryRequiredTool = byId('copilot-memory-required-tool');
        dom.memoryCategory = byId('copilot-memory-category');
        dom.memoryImportance = byId('copilot-memory-importance');
        dom.memoryTitle = byId('copilot-memory-title');
        dom.memoryContent = byId('copilot-memory-content');
        dom.memoryCharCount = byId('copilot-memory-char-count');
        dom.memoryFeedback = byId('copilot-memory-feedback');
        dom.memorySaveBtn = byId('copilot-memory-save-btn');
        dom.memorySaveLabel = byId('copilot-memory-save-label');
        dom.memoryCancelBtn = byId('copilot-memory-cancel-btn');
        dom.memoryEmpty = byId('copilot-memory-empty');
        dom.memoryList = byId('copilot-memory-list');

        dom.settingsPanel = byId('copilot-settings-panel');
        dom.tabSettingsItem = byId('copilot-tab-settings-item');
        dom.settingsForm = byId('copilot-settings-form');
        dom.settingProvider = byId('copilot-setting-provider');
        dom.settingKeyStatus = byId('copilot-setting-key-status');
        dom.settingModel = byId('copilot-setting-model');
        dom.modelSuggestions = byId('copilot-model-suggestions');
        dom.settingBaseUrl = byId('copilot-setting-base-url');
        dom.settingAgentName = byId('copilot-setting-agent-name');
        dom.settingAgentSoul = byId('copilot-setting-agent-soul');
        dom.settingsFeedback = byId('copilot-settings-feedback');
        dom.settingsSaveBtn = byId('copilot-settings-save-btn');

        dom.policyRateLimit = byId('copilot-policy-rate-limit');
        dom.policyRetention = byId('copilot-policy-retention');
    }

    function init() {
        cacheDom();
        if (!dom.chatForm) {
            return;
        }
        updateCharCounter();
        updateMemoryCharCounter();
        bindEvents();
        loadMeta();
        loadHistory();
        loadMemories();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

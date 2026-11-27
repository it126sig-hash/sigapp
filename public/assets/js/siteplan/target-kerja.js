/**
 * Modul Siteplan: Target Kerja (Panel Overlay — List, Filter, Search, & Canvas Toggle Max 3)
 * Namespace: window.SIGAPP_TARGET_KERJA
 */
(function (window, document, $) {
    'use strict';

    const $filterSide = $('#filter-side');
    const $panel = $('#target-kerja-panel');
    const $btnOpen = $('#btn-open-target-kerja');
    if (!$panel.length || !$filterSide.length) {
        return;
    }

    const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const URGENSI_LABELS = {
        urgent: 'Urgent',
        tinggi: 'Tinggi',
        normal: 'Normal',
        rendah: 'Rendah'
    };

    const state = {
        isOpen: false,
        activeView: 'list',
        activeStatus: 'aktif',
        searchQuery: '',
        filterUrgensi: '',
        sortBy: 'deadline_asc',
        maxCanvasOverlays: 3,
        counts: {
            aktif: 0,
            selesai: 0,
            batal: 0
        },
        items: [],
        itemMap: new Map(),
        activeCanvasTargets: new Map(),
        meta: {
            loadedForProyek: 0,
            users: [],
            kavlings: [],
            urgensi_options: [],
            status_options: [],
            max_canvas_overlays: 3
        },
        isLoadingList: false,
        isLoadingMeta: false,
        searchTimer: null,
        listRequestSeq: 0
    };

    const hooks = {
        isDirty: null,
        onOpenForm: null,
        onOpenDetail: null,
        onBackToList: null,
        onPanelClosed: null,
        onMetaLoaded: null,
        onFormSubmit: null,
        onCommentSubmit: null,
        onQuickStatus: null
    };

    const $el = {
        openBadge: $('#badge-target-kerja-aktif'),
        btnBack: $('#tk-btn-back'),
        btnClose: $('#tk-btn-close'),
        panelTitle: $('#tk-panel-title'),
        canvasPill: $('#tk-canvas-active-pill'),
        canvasPillText: $('#tk-canvas-active-text'),
        viewList: $('#tk-view-list'),
        viewForm: $('#tk-view-form'),
        viewDetail: $('#tk-view-detail'),
        btnAdd: $('#tk-btn-add'),
        btnRefresh: $('#tk-btn-refresh'),
        tabBtns: $panel.find('.tk-tab-btn'),
        countAktif: $('#tk-count-aktif'),
        countSelesai: $('#tk-count-selesai'),
        countBatal: $('#tk-count-batal'),
        searchInput: $('#tk-search-input'),
        searchClear: $('#tk-search-clear'),
        filterUrgensi: $('#tk-filter-urgensi'),
        sortSelect: $('#tk-sort-select'),
        listContainer: $('#tk-list-container'),
        btnCancelForm: $('#tk-btn-cancel-form'),
        form: $('#tk-form'),
        formId: $('#tk-form-id'),
        formNama: $('#tk-form-nama'),
        formTanggal: $('#tk-form-tanggal'),
        formUrgensi: $('#tk-form-urgensi'),
        formStatusWrap: $('#tk-form-status-wrap'),
        formStatus: $('#tk-form-status'),
        formDeskripsi: $('#tk-form-deskripsi'),
        detailBody: $('#tk-detail-body'),
        detailComments: $('#tk-detail-comments'),
        commentForm: $('#tk-comment-form')
    };

    function apiUrl(path) {
        const base = typeof base_url !== 'undefined' ? String(base_url || '') : '';
        const cleanBase = base.replace(/\/+$/, '');
        const cleanPath = String(path || '').replace(/^\/+/, '');
        return cleanBase + '/' + cleanPath;
    }

    const endpoints = {
        meta: apiUrl('api/target-kerja/meta'),
        list: apiUrl('api/target-kerja/list'),
        detail: apiUrl('api/target-kerja/detail'),
        save: apiUrl('api/target-kerja/save'),
        status: apiUrl('api/target-kerja/status'),
        addComment: apiUrl('api/target-kerja/add-comment')
    };

    function getProyekId() {
        if (typeof dt_proyek !== 'undefined' && dt_proyek && dt_proyek.id_proyek) {
            return parseInt(dt_proyek.id_proyek, 10) || 0;
        }
        return 0;
    }

    function updateCsrf(token) {
        if (token && typeof csrfHash !== 'undefined') {
            csrfHash = token;
        }
    }

    function extractErrorMessage(xhr, fallback) {
        const json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
        if (json) {
            if (typeof json.messages === 'string' && json.messages.trim() !== '') {
                return json.messages;
            }
            if (json.messages && typeof json.messages === 'object') {
                const firstKey = Object.keys(json.messages)[0];
                if (firstKey && json.messages[firstKey]) {
                    return String(json.messages[firstKey]);
                }
            }
            if (typeof json.message === 'string' && json.message.trim() !== '') {
                return json.message;
            }
        }
        return fallback || 'Terjadi kesalahan saat memproses permintaan.';
    }

    function ajaxGet(url, params) {
        return $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            data: params || {}
        }).done(function (res) {
            if (res && res.token) {
                updateCsrf(res.token);
            }
        });
    }

    function ajaxPost(url, payload) {
        const body = Object.assign({}, payload || {});
        if (typeof csrfName !== 'undefined' && typeof csrfHash !== 'undefined' && csrfName) {
            body[csrfName] = csrfHash;
        }
        return $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: body
        }).done(function (res) {
            if (res && res.token) {
                updateCsrf(res.token);
            }
        });
    }

    function escHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getShapeConf() {
        return typeof conf !== 'undefined' && conf && typeof conf === 'object' ? conf : null;
    }

    function resolveUrgensiStyle(urgensi) {
        if (typeof SiteplanTargetOverlay !== 'undefined' && typeof SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle === 'function') {
            return SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle(urgensi, getShapeConf());
        }
        const key = String(urgensi || 'normal').toLowerCase();
        const fallback = {
            rendah: { color: '#10b981', priorityOrder: 1 },
            normal: { color: '#2563eb', priorityOrder: 2 },
            tinggi: { color: '#f97316', priorityOrder: 3 },
            urgent: { color: '#ea5455', priorityOrder: 4 }
        }[key] || { color: '#2563eb', priorityOrder: 2 };
        return {
            urgensi: key,
            color: fallback.color,
            strokeColor: fallback.color,
            borderWidth: 3,
            priorityOrder: fallback.priorityOrder
        };
    }

    function getUrgensiLabel(urgensi) {
        const key = String(urgensi || 'normal').toLowerCase();
        const fromMeta = (state.meta.urgensi_options || []).find(function (opt) {
            return opt && String(opt.value).toLowerCase() === key;
        });
        if (fromMeta && fromMeta.label) {
            return String(fromMeta.label);
        }
        return URGENSI_LABELS[key] || 'Normal';
    }

    function parseLocalDate(dateStr) {
        if (!dateStr) return null;
        const match = String(dateStr).trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (match) {
            return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
        }
        const parsed = new Date(dateStr);
        return Number.isNaN(parsed.getTime()) ? null : parsed;
    }

    function formatDateId(dateStr) {
        const d = parseLocalDate(dateStr);
        if (!d) return '-';
        const day = String(d.getDate()).padStart(2, '0');
        const month = MONTHS_SHORT[d.getMonth()] || '';
        const year = d.getFullYear();
        return day + ' ' + month + ' ' + year;
    }

    function formatDateTimeId(dateTimeStr) {
        if (!dateTimeStr) return '-';
        const normalized = String(dateTimeStr).trim().replace(' ', 'T');
        const d = new Date(normalized);
        if (Number.isNaN(d.getTime())) {
            return formatDateId(dateTimeStr);
        }
        const day = String(d.getDate()).padStart(2, '0');
        const month = MONTHS_SHORT[d.getMonth()] || '';
        const year = d.getFullYear();
        const hh = String(d.getHours()).padStart(2, '0');
        const mm = String(d.getMinutes()).padStart(2, '0');
        return day + ' ' + month + ' ' + year + ' ' + hh + ':' + mm;
    }

    function getDeadlineMeta(tanggalTarget, status) {
        const st = String(status || 'aktif').toLowerCase();
        if (st === 'selesai') {
            return { text: 'Selesai', cls: 'is-neutral' };
        }
        if (st === 'batal') {
            return { text: 'Dibatalkan', cls: 'is-neutral' };
        }
        const target = parseLocalDate(tanggalTarget);
        if (!target) {
            return { text: '-', cls: 'is-neutral' };
        }
        const now = new Date();
        const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        const diffDays = Math.round((target.getTime() - today.getTime()) / 86400000);

        if (diffDays < 0) {
            return { text: 'Terlambat ' + Math.abs(diffDays) + ' hari', cls: 'is-overdue' };
        }
        if (diffDays === 0) {
            return { text: 'Hari ini', cls: 'is-today' };
        }
        if (diffDays <= 3) {
            return { text: diffDays + ' hari lagi', cls: 'is-soon' };
        }
        return { text: diffDays + ' hari lagi', cls: 'is-upcoming' };
    }

    function showToast(icon, title, timer) {
        if (typeof Swal === 'undefined') {
            return;
        }
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: icon || 'info',
            title: title || '',
            showConfirmButton: false,
            timer: timer || 2800,
            timerProgressBar: true
        });
    }

    function updateOpenBadgeCount(count) {
        const num = Math.max(0, parseInt(count, 10) || 0);
        if (!$el.openBadge.length) return;
        $el.openBadge.text(num);
        $el.openBadge.prop('hidden', num <= 0);
    }

    function updateTabCounts(counts) {
        const c = counts || {};
        state.counts = {
            aktif: parseInt(c.aktif, 10) || 0,
            selesai: parseInt(c.selesai, 10) || 0,
            batal: parseInt(c.batal, 10) || 0
        };
        $el.countAktif.text(state.counts.aktif);
        $el.countSelesai.text(state.counts.selesai);
        $el.countBatal.text(state.counts.batal);
        updateOpenBadgeCount(state.counts.aktif);
    }

    function updateCanvasPill() {
        const count = state.activeCanvasTargets.size;
        const max = state.maxCanvasOverlays || 3;
        $el.canvasPillText.text(count + '/' + max + ' di kanvas');
        $el.canvasPill.prop('hidden', count <= 0);
    }

    function getVisibleKavlingIdSet() {
        if (typeof window.getSiteplanVisibleKavlingIds !== 'function') {
            return null;
        }
        const ids = window.getSiteplanVisibleKavlingIds();
        if (!Array.isArray(ids)) {
            return null;
        }
        return new Set(ids.map(function (id) {
            return String(id).trim();
        }));
    }

    function computeVisibleKavlingStats(item, visibleSet) {
        const kavlings = Array.isArray(item && item.kavlings) ? item.kavlings : [];
        const total = kavlings.length;
        if (total === 0) {
            return { total: 0, visible: 0, hasHidden: false };
        }
        if (!visibleSet) {
            return { total: total, visible: total, hasHidden: false };
        }
        let visible = 0;
        for (let i = 0; i < kavlings.length; i++) {
            const idKav = kavlings[i] && kavlings[i].id_kavling !== undefined ? String(kavlings[i].id_kavling) : '';
            if (idKav && visibleSet.has(idKav)) {
                visible += 1;
            }
        }
        return {
            total: total,
            visible: visible,
            hasHidden: visible < total
        };
    }

    function syncCanvasOverlays() {
        const groups = [];
        state.activeCanvasTargets.forEach(function (item) {
            if (!item || !Array.isArray(item.kavlings) || item.kavlings.length === 0) {
                return;
            }
            const style = resolveUrgensiStyle(item.urgensi);
            groups.push({
                id: item.id,
                urgensi: item.urgensi,
                items: item.kavlings,
                strokeColor: style.strokeColor,
                borderWidth: style.borderWidth,
                priorityOrder: style.priorityOrder
            });
        });

        if (typeof window.setSiteplanTargetKerjaOverlays === 'function') {
            window.setSiteplanTargetKerjaOverlays(groups);
        }
        updateCanvasPill();
    }

    function updateCardToggleStates() {
        $el.listContainer.find('.tk-card').each(function () {
            const $card = $(this);
            const id = String($card.data('id') || '');
            const isActive = state.activeCanvasTargets.has(id);
            $card.toggleClass('is-canvas-active', isActive);
            const $btn = $card.find('.tk-canvas-toggle-btn');
            if ($btn.length) {
                $btn.toggleClass('is-active', isActive);
                $btn.attr('aria-pressed', isActive ? 'true' : 'false');
                $btn.find('.tk-toggle-label').text(isActive ? 'Tampil di Kanvas' : 'Tampilkan di Kanvas');
            }
        });
    }

    function updateVisibleKavlingIndicators() {
        const visibleSet = getVisibleKavlingIdSet();
        $el.listContainer.find('.tk-card').each(function () {
            const $card = $(this);
            const id = String($card.data('id') || '');
            const item = state.itemMap.get(id);
            if (!item) return;

            const stats = computeVisibleKavlingStats(item, visibleSet);
            const $info = $card.find('.tk-visible-info');
            if (!$info.length) return;

            if (stats.total > 0 && stats.hasHidden) {
                $info.text(stats.visible + '/' + stats.total + ' tampil di kanvas');
                $info.toggleClass('is-none-visible', stats.visible === 0);
                $info.prop('hidden', false);
            } else {
                $info.text('');
                $info.removeClass('is-none-visible');
                $info.prop('hidden', true);
            }
        });
    }

    function toggleCanvasOverlay(targetId) {
        const key = String(targetId || '');
        const item = state.itemMap.get(key) || state.activeCanvasTargets.get(key);
        if (!item) return;

        const kavlings = Array.isArray(item.kavlings) ? item.kavlings : [];
        if (kavlings.length === 0) {
            showToast('info', 'Target kerja ini tidak memiliki kavling untuk ditampilkan di kanvas.');
            return;
        }

        if (state.activeCanvasTargets.has(key)) {
            state.activeCanvasTargets.delete(key);
            syncCanvasOverlays();
            updateCardToggleStates();
            return;
        }

        const maxAllowed = state.maxCanvasOverlays || 3;
        if (state.activeCanvasTargets.size >= maxAllowed) {
            showToast(
                'warning',
                'Maksimal ' + maxAllowed + ' Target Kerja dapat ditampilkan bersamaan di kanvas. Nonaktifkan salah satu terlebih dahulu.',
                3400
            );
            return;
        }

        state.activeCanvasTargets.set(key, item);
        syncCanvasOverlays();
        updateCardToggleStates();
    }

    function clearAllCanvasOverlays() {
        if (state.activeCanvasTargets.size === 0) {
            return;
        }
        state.activeCanvasTargets.clear();
        syncCanvasOverlays();
        updateCardToggleStates();
        showToast('info', 'Semua overlay Target Kerja di kanvas dibersihkan.');
    }

    function focusTargetKavlings(targetId) {
        const key = String(targetId || '');
        const item = state.itemMap.get(key) || state.activeCanvasTargets.get(key);
        if (!item) return;

        const kavlings = Array.isArray(item.kavlings) ? item.kavlings : [];
        if (kavlings.length === 0) {
            showToast('info', 'Target kerja ini belum memiliki kavling.');
            return;
        }

        const ids = kavlings.map(function (k) {
            return k.id_kavling;
        }).filter(Boolean);

        if (typeof window.focusSiteplanKavlingIds !== 'function') {
            return;
        }

        const focused = window.focusSiteplanKavlingIds(ids);
        if (!focused) {
            showToast('info', 'Kavling target kerja ini berada di luar filter/cluster yang sedang aktif di kanvas.');
        }
    }

    function buildKavlingPreviewHtml(item, visibleSet) {
        const kavlings = Array.isArray(item.kavlings) ? item.kavlings : [];
        const total = typeof item.kavling_count === 'number' ? item.kavling_count : kavlings.length;

        if (total === 0 || kavlings.length === 0) {
            return '<span class="tk-no-kavling-pill"><i class="fas fa-layer-group" aria-hidden="true"></i>Tanpa Kavling</span>';
        }

        const previewLabels = kavlings.slice(0, 3).map(function (k) {
            return escHtml(k.no_kavling || ('#' + k.id_kavling));
        });
        const remaining = total - previewLabels.length;
        const labelsText = previewLabels.join(', ') + (remaining > 0 ? ' +' + remaining + ' lainnya' : '');
        const stats = computeVisibleKavlingStats(item, visibleSet);
        const showVisibleWarning = stats.total > 0 && stats.hasHidden;

        return (
            '<div class="tk-card-kavlings">' +
                '<div class="tk-kavling-summary">' +
                    '<i class="fas fa-map-marker-alt text-primary" aria-hidden="true"></i>' +
                    '<span>' + total + ' Kavling</span>' +
                    '<span class="tk-kavling-labels">(' + labelsText + ')</span>' +
                '</div>' +
                '<div class="tk-visible-info' + (stats.visible === 0 ? ' is-none-visible' : '') + '"' + (showVisibleWarning ? '' : ' hidden') + '>' +
                    (showVisibleWarning ? escHtml(stats.visible + '/' + stats.total + ' tampil di kanvas') : '') +
                '</div>' +
            '</div>'
        );
    }

    function buildPicsSummaryText(pics) {
        if (!Array.isArray(pics) || pics.length === 0) {
            return 'Belum ada PIC';
        }
        const names = pics.slice(0, 2).map(function (p) {
            return p.name || p.username || 'User';
        });
        const extra = pics.length - names.length;
        return names.join(', ') + (extra > 0 ? ' +' + extra : '');
    }

    function renderCardHtml(item, visibleSet) {
        const idStr = String(item.id);
        const style = resolveUrgensiStyle(item.urgensi);
        const urgensiLabel = getUrgensiLabel(item.urgensi);
        const deadline = getDeadlineMeta(item.tanggal_target, item.status);
        const isCanvasActive = state.activeCanvasTargets.has(idStr);
        const kavlings = Array.isArray(item.kavlings) ? item.kavlings : [];
        const hasKavlings = kavlings.length > 0;
        const creatorText = (item.creator_name || 'User') + (item.creator_role ? ' (' + item.creator_role + ')' : '');
        const lastActivity = formatDateTimeId(item.last_activity_at || item.updated_at || item.created_at);
        const picsText = buildPicsSummaryText(item.pics);
        const commentCount = parseInt(item.comment_count, 10) || 0;

        let actionsHtml = '';
        if (hasKavlings) {
            actionsHtml = (
                '<div class="tk-card-actions">' +
                    '<button type="button" class="tk-canvas-toggle-btn' + (isCanvasActive ? ' is-active' : '') + '" data-id="' + escHtml(idStr) + '" aria-pressed="' + (isCanvasActive ? 'true' : 'false') + '">' +
                        '<span class="tk-toggle-switch" aria-hidden="true"></span>' +
                        '<span class="tk-toggle-label">' + (isCanvasActive ? 'Tampil di Kanvas' : 'Tampilkan di Kanvas') + '</span>' +
                    '</button>' +
                    '<button type="button" class="tk-focus-btn" data-id="' + escHtml(idStr) + '" title="Fokus ke kavling di kanvas" aria-label="Fokus ke kavling di kanvas">' +
                        '<i class="fas fa-crosshairs" aria-hidden="true"></i>' +
                    '</button>' +
                '</div>'
            );
        }

        return (
            '<article class="tk-card' + (isCanvasActive ? ' is-canvas-active' : '') + '" data-id="' + escHtml(idStr) + '" style="--tk-urgensi-color:' + escHtml(style.color) + ';" tabindex="0">' +
                '<div class="tk-card-head">' +
                    '<h6 class="tk-card-title">' + escHtml(item.nama_target) + '</h6>' +
                    '<span class="tk-urgensi-badge">' +
                        '<span class="tk-urgensi-dot" aria-hidden="true"></span>' +
                        '<span>' + escHtml(urgensiLabel) + '</span>' +
                    '</span>' +
                '</div>' +
                '<div class="tk-card-dates">' +
                    '<span class="tk-date-text"><i class="far fa-calendar-alt mr-25" aria-hidden="true"></i>' + escHtml(formatDateId(item.tanggal_target)) + '</span>' +
                    '<span class="tk-deadline-badge ' + escHtml(deadline.cls) + '">' + escHtml(deadline.text) + '</span>' +
                '</div>' +
                buildKavlingPreviewHtml(item, visibleSet) +
                '<div class="tk-card-meta">' +
                    '<div class="tk-meta-row">' +
                        '<span class="tk-meta-item" title="Pembuat Target"><i class="far fa-user" aria-hidden="true"></i><strong>' + escHtml(creatorText) + '</strong></span>' +
                        '<span class="tk-meta-item" title="Jumlah Komentar"><i class="far fa-comment-dots" aria-hidden="true"></i>' + commentCount + '</span>' +
                    '</div>' +
                    '<div class="tk-meta-row">' +
                        '<span class="tk-meta-item" title="PIC / Tag User"><i class="fas fa-user-tag" aria-hidden="true"></i>' + escHtml(picsText) + '</span>' +
                    '</div>' +
                    '<div class="tk-meta-row">' +
                        '<span class="tk-meta-item" title="Aktivitas Terakhir"><i class="far fa-clock" aria-hidden="true"></i>Update: ' + escHtml(lastActivity) + '</span>' +
                    '</div>' +
                '</div>' +
                actionsHtml +
            '</article>'
        );
    }

    function renderListLoading() {
        $el.listContainer.html(
            '<div class="tk-skeleton-card"></div>' +
            '<div class="tk-skeleton-card"></div>' +
            '<div class="tk-skeleton-card"></div>'
        );
    }

    function renderList() {
        const items = state.items;
        if (!Array.isArray(items) || items.length === 0) {
            const hasFilter = state.searchQuery.trim() !== '' || state.filterUrgensi !== '';
            const emptyTitle = hasFilter
                ? 'Tidak ada target yang cocok'
                : 'Belum ada Target Kerja ' + state.activeStatus;
            const emptyDesc = hasFilter
                ? 'Coba ubah kata kunci pencarian atau filter urgensi.'
                : 'Klik tombol + Tambah Target untuk membuat target kerja baru.';

            $el.listContainer.html(
                '<div class="tk-empty-state">' +
                    '<i class="fas fa-tasks tk-empty-icon" aria-hidden="true"></i>' +
                    '<p class="tk-empty-title mb-25">' + escHtml(emptyTitle) + '</p>' +
                    '<p class="tk-empty-desc mb-0">' + escHtml(emptyDesc) + '</p>' +
                '</div>'
            );
            return;
        }

        const visibleSet = getVisibleKavlingIdSet();
        const html = items.map(function (item) {
            return renderCardHtml(item, visibleSet);
        }).join('');
        $el.listContainer.html(html);
    }

    function syncActiveCanvasTargetData(items) {
        let changed = false;
        (items || []).forEach(function (item) {
            const key = String(item.id);
            if (!state.activeCanvasTargets.has(key)) {
                return;
            }
            state.activeCanvasTargets.set(key, item);
            changed = true;
        });
        if (changed) {
            syncCanvasOverlays();
        }
    }

    function loadActiveBadgeCount() {
        const proyekId = getProyekId();
        if (!proyekId) {
            updateOpenBadgeCount(0);
            return $.Deferred().resolve().promise();
        }
        return ajaxGet(endpoints.list, {
            id_proyek: proyekId,
            status: 'aktif'
        }).done(function (res) {
            if (res && res.success && res.data && res.data.counts) {
                updateTabCounts(res.data.counts);
            }
        });
    }

    function loadMeta(forceReload) {
        const proyekId = getProyekId();
        if (!proyekId) {
            return $.Deferred().resolve().promise();
        }
        if (!forceReload && state.meta.loadedForProyek === proyekId) {
            return $.Deferred().resolve(state.meta).promise();
        }
        if (state.isLoadingMeta) {
            return $.Deferred().resolve(state.meta).promise();
        }

        state.isLoadingMeta = true;
        return ajaxGet(endpoints.meta, { id_proyek: proyekId })
            .done(function (res) {
                if (res && res.success && res.data) {
                    state.meta = {
                        loadedForProyek: proyekId,
                        users: Array.isArray(res.data.users) ? res.data.users : [],
                        kavlings: Array.isArray(res.data.kavlings) ? res.data.kavlings : [],
                        urgensi_options: Array.isArray(res.data.urgensi_options) ? res.data.urgensi_options : [],
                        status_options: Array.isArray(res.data.status_options) ? res.data.status_options : [],
                        max_canvas_overlays: parseInt(res.data.max_canvas_overlays, 10) || 3
                    };
                    state.maxCanvasOverlays = state.meta.max_canvas_overlays;
                    updateCanvasPill();
                    if (typeof hooks.onMetaLoaded === 'function') {
                        hooks.onMetaLoaded(state.meta);
                    }
                }
            })
            .always(function () {
                state.isLoadingMeta = false;
            });
    }

    function loadList() {
        const proyekId = getProyekId();
        if (!proyekId) {
            state.items = [];
            state.itemMap.clear();
            renderList();
            return $.Deferred().resolve().promise();
        }

        state.isLoadingList = true;
        const seq = ++state.listRequestSeq;
        $el.btnRefresh.addClass('is-spinning');
        renderListLoading();

        return ajaxGet(endpoints.list, {
            id_proyek: proyekId,
            status: state.activeStatus,
            q: state.searchQuery.trim(),
            urgensi: state.filterUrgensi,
            sort: state.sortBy
        }).done(function (res) {
            if (seq !== state.listRequestSeq) return;
            if (!res || !res.success || !res.data) {
                showToast('error', (res && res.messages) || 'Gagal memuat daftar Target Kerja.');
                return;
            }
            const data = res.data;
            const items = Array.isArray(data.items) ? data.items : [];
            state.items = items;
            state.itemMap = new Map();
            items.forEach(function (item) {
                state.itemMap.set(String(item.id), item);
            });
            if (data.counts) {
                updateTabCounts(data.counts);
            }
            syncActiveCanvasTargetData(items);
            renderList();
        }).fail(function (xhr) {
            if (seq !== state.listRequestSeq) return;
            $el.listContainer.html(
                '<div class="tk-empty-state">' +
                    '<i class="fas fa-exclamation-triangle tk-empty-icon text-danger" aria-hidden="true"></i>' +
                    '<p class="tk-empty-title mb-25">Gagal memuat daftar</p>' +
                    '<p class="tk-empty-desc mb-0">' + escHtml(extractErrorMessage(xhr, 'Silakan coba muat ulang.')) + '</p>' +
                '</div>'
            );
        }).always(function () {
            if (seq === state.listRequestSeq) {
                state.isLoadingList = false;
                $el.btnRefresh.removeClass('is-spinning');
            }
        });
    }

    function switchView(viewName, titleText) {
        state.activeView = viewName;
        $el.viewList.prop('hidden', viewName !== 'list');
        $el.viewForm.prop('hidden', viewName !== 'form');
        $el.viewDetail.prop('hidden', viewName !== 'detail');
        $el.btnBack.prop('hidden', viewName === 'list');
        $el.panelTitle.text(titleText || 'Target Kerja');
    }

    function confirmDiscardIfDirty(onProceed) {
        if (typeof hooks.isDirty === 'function' && hooks.isDirty()) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Perubahan belum disimpan',
                    text: 'Keluar sekarang akan membatalkan perubahan pada form ini.',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Lanjutkan',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#2057a3'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        onProceed();
                    }
                });
                return;
            }
        }
        onProceed();
    }

    function openPanel() {
        const proyekId = getProyekId();
        if (!proyekId) {
            showToast('warning', 'Pilih proyek aktif terlebih dahulu.');
            return;
        }
        state.isOpen = true;
        $filterSide.addClass('is-tk-panel-open');
        $filterSide.scrollTop(0);
        $panel.prop('hidden', false);
        switchView('list', 'Target Kerja');
        updateCanvasPill();
        loadMeta(false);
        loadList();
    }

    function closePanel() {
        confirmDiscardIfDirty(function () {
            state.isOpen = false;
            switchView('list', 'Target Kerja');
            $panel.prop('hidden', true);
            $filterSide.removeClass('is-tk-panel-open');
            if (typeof hooks.onPanelClosed === 'function') {
                hooks.onPanelClosed();
            }
        });
    }

    function openCreateFormStub() {
        if (typeof hooks.onOpenForm === 'function') {
            hooks.onOpenForm({ mode: 'create' });
            return;
        }
        if ($el.form.length && $el.form[0]) {
            $el.form[0].reset();
        }
        $el.formId.val('');
        $el.formStatusWrap.prop('hidden', true);
        switchView('form', 'Tambah Target Kerja');
    }

    function openDetailStub(item) {
        if (typeof hooks.onOpenDetail === 'function') {
            hooks.onOpenDetail(item);
            return;
        }
        const style = resolveUrgensiStyle(item.urgensi);
        const kavlingNames = (item.kavlings || []).map(function (k) {
            return escHtml(k.no_kavling || ('#' + k.id_kavling));
        }).join(', ') || 'Tanpa Kavling';
        const picNames = (item.pics || []).map(function (p) {
            return escHtml(p.name || p.username);
        }).join(', ') || '-';

        $el.detailBody.html(
            '<div class="tk-info-row">' +
                '<div class="tk-info-label">Nama Target</div>' +
                '<div class="tk-info-value">' + escHtml(item.nama_target) + '</div>' +
            '</div>' +
            '<div class="tk-info-row">' +
                '<div class="tk-info-label">Tanggal Target &amp; Urgensi</div>' +
                '<div class="tk-info-value">' + escHtml(formatDateId(item.tanggal_target)) + ' &middot; <span style="color:' + escHtml(style.color) + ';font-weight:700;">' + escHtml(getUrgensiLabel(item.urgensi)) + '</span></div>' +
            '</div>' +
            '<div class="tk-info-row">' +
                '<div class="tk-info-label">Kavling (' + (item.kavling_count || (item.kavlings || []).length) + ')</div>' +
                '<div class="tk-info-value">' + kavlingNames + '</div>' +
            '</div>' +
            '<div class="tk-info-row">' +
                '<div class="tk-info-label">PIC / Tag User</div>' +
                '<div class="tk-info-value">' + picNames + '</div>' +
            '</div>' +
            '<div class="tk-info-row mb-0">' +
                '<div class="tk-info-label">Deskripsi</div>' +
                '<div class="tk-info-value">' + escHtml(item.deskripsi || '-') + '</div>' +
            '</div>'
        );
        switchView('detail', item.nama_target || 'Detail Target Kerja');
    }

    function handleBackToList() {
        confirmDiscardIfDirty(function () {
            if (typeof hooks.onBackToList === 'function') {
                hooks.onBackToList();
            }
            switchView('list', 'Target Kerja');
        });
    }

    function bindEvents() {
        $btnOpen.on('click', function () {
            openPanel();
        });

        $el.btnClose.on('click', function () {
            closePanel();
        });

        $el.btnBack.on('click', function () {
            handleBackToList();
        });

        $el.btnCancelForm.on('click', function () {
            handleBackToList();
        });

        $el.btnAdd.on('click', function () {
            openCreateFormStub();
        });

        $el.btnRefresh.on('click', function () {
            loadList();
        });

        $el.canvasPill.on('click', function () {
            clearAllCanvasOverlays();
        });

        $el.tabBtns.on('click', function () {
            const $tab = $(this);
            const nextStatus = String($tab.data('status') || 'aktif');
            if (nextStatus === state.activeStatus) return;

            state.activeStatus = nextStatus;
            $el.tabBtns.removeClass('is-active').attr('aria-selected', 'false');
            $tab.addClass('is-active').attr('aria-selected', 'true');
            loadList();
        });

        $el.searchInput.on('input', function () {
            const val = String($(this).val() || '');
            state.searchQuery = val;
            $el.searchClear.prop('hidden', val.length === 0);

            if (state.searchTimer) {
                clearTimeout(state.searchTimer);
            }
            state.searchTimer = setTimeout(function () {
                loadList();
            }, 280);
        });

        $el.searchClear.on('click', function () {
            if (state.searchTimer) {
                clearTimeout(state.searchTimer);
            }
            state.searchQuery = '';
            $el.searchInput.val('').trigger('focus');
            $el.searchClear.prop('hidden', true);
            loadList();
        });

        $el.filterUrgensi.on('change', function () {
            state.filterUrgensi = String($(this).val() || '');
            loadList();
        });

        $el.sortSelect.on('change', function () {
            state.sortBy = String($(this).val() || 'deadline_asc');
            loadList();
        });

        $el.listContainer.on('click', '.tk-canvas-toggle-btn', function (e) {
            e.stopPropagation();
            toggleCanvasOverlay($(this).data('id'));
        });

        $el.listContainer.on('click', '.tk-focus-btn', function (e) {
            e.stopPropagation();
            focusTargetKavlings($(this).data('id'));
        });

        $el.listContainer.on('click', '.tk-card', function (e) {
            if ($(e.target).closest('button, a, input, select').length) {
                return;
            }
            const id = String($(this).data('id') || '');
            const item = state.itemMap.get(id);
            if (item) {
                openDetailStub(item);
            }
        });

        $el.listContainer.on('keydown', '.tk-card', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                if ($(e.target).closest('button').length) return;
                e.preventDefault();
                const id = String($(this).data('id') || '');
                const item = state.itemMap.get(id);
                if (item) {
                    openDetailStub(item);
                }
            }
        });

        $el.form.on('submit', function (e) {
            e.preventDefault();
            if (typeof hooks.onFormSubmit === 'function') {
                hooks.onFormSubmit(e);
            } else {
                showToast('info', 'Penyimpanan Target Kerja akan aktif setelah wiring penuh Fase E.');
            }
        });

        $el.commentForm.on('submit', function (e) {
            e.preventDefault();
            if (typeof hooks.onCommentSubmit === 'function') {
                hooks.onCommentSubmit(e);
            } else {
                showToast('info', 'Pengiriman komentar akan aktif setelah wiring penuh Fase E.');
            }
        });
    }

    const previousCanvasSyncedCallback = window.onSiteplanTargetKerjaCanvasSynced;
    window.onSiteplanTargetKerjaCanvasSynced = function () {
        if (typeof previousCanvasSyncedCallback === 'function') {
            previousCanvasSyncedCallback();
        }
        updateVisibleKavlingIndicators();
    };

    window.SIGAPP_TARGET_KERJA = {
        state: state,
        hooks: hooks,
        endpoints: endpoints,
        elements: $el,
        registerHandlers: function (handlers) {
            if (handlers && typeof handlers === 'object') {
                Object.assign(hooks, handlers);
            }
        },
        helpers: {
            apiUrl: apiUrl,
            ajaxGet: ajaxGet,
            ajaxPost: ajaxPost,
            getProyekId: getProyekId,
            getShapeConf: getShapeConf,
            resolveUrgensiStyle: resolveUrgensiStyle,
            getUrgensiLabel: getUrgensiLabel,
            escHtml: escHtml,
            formatDateId: formatDateId,
            formatDateTimeId: formatDateTimeId,
            getDeadlineMeta: getDeadlineMeta,
            showToast: showToast,
            extractErrorMessage: extractErrorMessage,
            getVisibleKavlingIdSet: getVisibleKavlingIdSet
        },
        actions: {
            openPanel: openPanel,
            closePanel: closePanel,
            switchView: switchView,
            loadMeta: loadMeta,
            loadList: loadList,
            loadActiveBadgeCount: loadActiveBadgeCount,
            updateTabCounts: updateTabCounts,
            toggleCanvasOverlay: toggleCanvasOverlay,
            clearAllCanvasOverlays: clearAllCanvasOverlays,
            syncCanvasOverlays: syncCanvasOverlays,
            updateCardToggleStates: updateCardToggleStates,
            updateVisibleKavlingIndicators: updateVisibleKavlingIndicators,
            focusTargetKavlings: focusTargetKavlings
        }
    };

    $(function () {
        bindEvents();
        loadActiveBadgeCount();
    });
})(window, document, window.jQuery);

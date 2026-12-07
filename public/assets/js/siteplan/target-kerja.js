/**
 * Modul Siteplan: Target Kerja (Panel Overlay — List, Form Tambah/Edit, Canvas Pick, Detail, Status, Komentar, & Deep-Link)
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
    const STATUS_LABELS = {
        aktif: 'Aktif',
        selesai: 'Selesai',
        batal: 'Batal'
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
        hasAppliedInitialCanvasDefaults: false,
        hasUserModifiedCanvasSelection: false,
        meta: {
            loadedForProyek: 0,
            users: [],
            kavlings: [],
            urgensi_options: [],
            status_options: [],
            max_canvas_overlays: 3
        },
        kavlingMetaMap: new Map(),
        userMetaMap: new Map(),
        metaPromise: null,
        isLoadingList: false,
        isLoadingMeta: false,
        searchTimer: null,
        listRequestSeq: 0,

        // Form state
        formMode: 'create',
        formSnapshot: null,
        isSubmittingForm: false,
        isProgrammaticSync: false,
        pendingFormKavlingIds: null,
        pendingFormPicIds: null,
        pickHighlightGroup: null,

        // Detail & comment state
        currentDetailId: null,
        currentDetail: null,
        detailRequestSeq: 0,
        isUpdatingStatus: false,
        isSubmittingComment: false,
        replyParentId: null,

        // Deep-link state
        deepLinkHandledId: null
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
        btnSubmitForm: $('#tk-btn-submit-form'),
        form: $('#tk-form'),
        formScroll: $('#tk-view-form .tk-view-scroll'),
        formId: $('#tk-form-id'),
        formNama: $('#tk-form-nama'),
        formTanggal: $('#tk-form-tanggal'),
        formUrgensi: $('#tk-form-urgensi'),
        formStatusWrap: $('#tk-form-status-wrap'),
        formStatus: $('#tk-form-status'),
        formDeskripsi: $('#tk-form-deskripsi'),
        btnPickCanvas: $('#tk-btn-pick-canvas'),
        canvasPickBanner: $('#tk-canvas-pick-banner'),
        btnFinishPickCanvas: $('#tk-btn-finish-pick-canvas'),
        formKavlingSelect: $('#tk-form-kavling-select'),
        formKavlingChips: $('#tk-form-kavling-chips'),
        formPicSelect: $('#tk-form-pic-select'),
        detailScroll: $('#tk-view-detail .tk-detail-scroll'),
        detailBtnEdit: $('#tk-detail-btn-edit'),
        detailStatusActions: $('#tk-detail-status-actions'),
        detailBody: $('#tk-detail-body'),
        detailComments: $('#tk-detail-comments'),
        commentForm: $('#tk-comment-form'),
        commentReplyBanner: $('#tk-comment-reply-banner'),
        commentReplyText: $('#tk-comment-reply-text'),
        commentReplyCancel: $('#tk-comment-reply-cancel'),
        commentTagSelect: $('#tk-comment-tag-select'),
        commentInput: $('#tk-comment-input'),
        commentSubmit: $('#tk-comment-submit')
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

    function hexToRgba(hex, alpha) {
        const clean = String(hex || '').trim().replace(/^#/, '');
        let r = 32;
        let g = 87;
        let b = 163;
        if (/^[0-9a-f]{3}$/i.test(clean)) {
            r = parseInt(clean[0] + clean[0], 16);
            g = parseInt(clean[1] + clean[1], 16);
            b = parseInt(clean[2] + clean[2], 16);
        } else if (/^[0-9a-f]{6}$/i.test(clean)) {
            r = parseInt(clean.slice(0, 2), 16);
            g = parseInt(clean.slice(2, 4), 16);
            b = parseInt(clean.slice(4, 6), 16);
        }
        return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + (alpha == null ? 0.26 : alpha) + ')';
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

    function getStatusLabel(status) {
        const key = String(status || 'aktif').toLowerCase();
        return STATUS_LABELS[key] || 'Aktif';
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

    function updateDetailCanvasToggleState() {
        const $detailBtn = $('#tk-detail-canvas-toggle');
        if (!$detailBtn.length || !state.currentDetail) return;
        const id = String(state.currentDetail.id);
        const isActive = state.activeCanvasTargets.has(id);
        $detailBtn.toggleClass('is-active', isActive);
        $detailBtn.attr('aria-pressed', isActive ? 'true' : 'false');
        $detailBtn.find('.tk-toggle-label').text(isActive ? 'Tampil di Kanvas' : 'Tampilkan di Kanvas');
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
        updateDetailCanvasToggleState();
    }

    function updateDetailVisibleKavlingIndicator() {
        if (state.activeView !== 'detail' || !state.currentDetail) return;
        const visibleSet = getVisibleKavlingIdSet();
        const stats = computeVisibleKavlingStats(state.currentDetail, visibleSet);
        const $info = $('#tk-detail-visible-info');
        if ($info.length) {
            if (stats.total > 0 && stats.hasHidden) {
                $info.text(stats.visible + '/' + stats.total + ' kavling tampil di kanvas saat ini');
                $info.toggleClass('is-none-visible', stats.visible === 0);
                $info.prop('hidden', false);
            } else {
                $info.text('');
                $info.removeClass('is-none-visible');
                $info.prop('hidden', true);
            }
        }
        $el.detailBody.find('.tk-detail-kavling-chip').each(function () {
            const $chip = $(this);
            const kavId = String($chip.data('kavling-id') || '');
            const hiddenInCanvas = Boolean(visibleSet && kavId && !visibleSet.has(kavId));
            $chip.toggleClass('is-hidden-canvas', hiddenInCanvas);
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
        updateDetailVisibleKavlingIndicator();
    }

    function findTargetItem(targetId) {
        const key = String(targetId || '');
        if (state.currentDetail && String(state.currentDetail.id) === key) {
            return state.currentDetail;
        }
        return state.itemMap.get(key) || state.activeCanvasTargets.get(key) || null;
    }

    function toggleCanvasOverlay(targetId) {
        const key = String(targetId || '');
        const item = findTargetItem(key);
        if (!item) return;

        const kavlings = Array.isArray(item.kavlings) ? item.kavlings : [];
        if (kavlings.length === 0) {
            showToast('info', 'Target kerja ini tidak memiliki kavling untuk ditampilkan di kanvas.');
            return;
        }

        if (state.activeCanvasTargets.has(key)) {
            state.activeCanvasTargets.delete(key);
            state.hasUserModifiedCanvasSelection = true;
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
        state.hasUserModifiedCanvasSelection = true;
        syncCanvasOverlays();
        updateCardToggleStates();
    }

    function clearAllCanvasOverlays() {
        if (state.activeCanvasTargets.size === 0) {
            return;
        }
        state.activeCanvasTargets.clear();
        state.hasUserModifiedCanvasSelection = true;
        syncCanvasOverlays();
        updateCardToggleStates();
        showToast('info', 'Semua overlay Target Kerja di kanvas dibersihkan.');
    }

    function focusTargetKavlings(targetId, silent) {
        const item = findTargetItem(targetId);
        if (!item) return false;

        const kavlings = Array.isArray(item.kavlings) ? item.kavlings : [];
        if (kavlings.length === 0) {
            if (!silent) {
                showToast('info', 'Target kerja ini belum memiliki kavling.');
            }
            return false;
        }

        const ids = kavlings.map(function (k) {
            return k.id_kavling;
        }).filter(Boolean);

        if (typeof window.focusSiteplanKavlingIds !== 'function') {
            return false;
        }

        const focused = window.focusSiteplanKavlingIds(ids);
        if (!focused && !silent) {
            showToast('info', 'Kavling target kerja ini berada di luar filter/cluster yang sedang aktif di kanvas.');
        }
        return Boolean(focused);
    }

    function focusSingleKavling(kavlingId) {
        const cleanId = String(kavlingId || '').trim();
        if (!cleanId || typeof window.focusSiteplanKavlingIds !== 'function') {
            return false;
        }
        const focused = window.focusSiteplanKavlingIds([cleanId]);
        if (!focused) {
            showToast('info', 'Kavling ini sedang berada di luar filter/cluster yang aktif di kanvas.');
        }
        return Boolean(focused);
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
            if (Array.isArray(item.kavlings) && item.kavlings.length > 0) {
                state.activeCanvasTargets.set(key, item);
            } else {
                state.activeCanvasTargets.delete(key);
            }
            changed = true;
        });
        if (changed) {
            syncCanvasOverlays();
            updateCardToggleStates();
        }
    }

    /* =========================================================================
       META & SELECT2 MANAGEMENT
       ========================================================================= */

    function initSelect2($select, placeholder) {
        if (!$select || !$select.length || typeof $.fn.select2 !== 'function') {
            return;
        }
        if ($select.hasClass('select2-hidden-accessible')) {
            return;
        }
        $select.select2({
            dropdownParent: $panel,
            width: '100%',
            closeOnSelect: false,
            placeholder: placeholder || $select.data('placeholder') || 'Pilih...'
        });
    }

    function ensureAllSelect2Initialized() {
        initSelect2($el.formKavlingSelect, 'Pilih satu atau lebih kavling...');
        initSelect2($el.formPicSelect, 'Tag PIC atau anggota tim...');
        initSelect2($el.commentTagSelect, 'Tag user di komentar (opsional)...');
    }

    function normalizeUniqueIds(rawValues) {
        const list = Array.isArray(rawValues) ? rawValues : (rawValues ? [rawValues] : []);
        const seen = new Set();
        const result = [];
        list.forEach(function (val) {
            const clean = String(val == null ? '' : val).trim();
            if (clean && !seen.has(clean)) {
                seen.add(clean);
                result.push(clean);
            }
        });
        return result;
    }

    function getSelectedKavlingIds() {
        return normalizeUniqueIds($el.formKavlingSelect.val());
    }

    function getSelectedPicIds() {
        return normalizeUniqueIds($el.formPicSelect.val());
    }

    function getSelectedCommentTagIds() {
        return normalizeUniqueIds($el.commentTagSelect.val());
    }

    function ensureKavlingOption(kavlingObj) {
        if (!kavlingObj || !kavlingObj.id_kavling) return;
        const idStr = String(kavlingObj.id_kavling);
        if (!state.kavlingMetaMap.has(idStr)) {
            const noKav = String(kavlingObj.no_kavling || ('#' + idStr));
            const jalan = String(kavlingObj.nama_jalan || '');
            const cluster = String(kavlingObj.nama_cluster || '');
            const baseLabel = (jalan ? jalan + ' - ' : '') + noKav;
            const label = kavlingObj.label || (cluster ? baseLabel + ' (' + cluster + ')' : baseLabel);
            state.kavlingMetaMap.set(idStr, {
                id_kavling: parseInt(idStr, 10) || idStr,
                no_kavling: noKav,
                nama_jalan: jalan,
                nama_cluster: cluster,
                id_cluster: kavlingObj.id_cluster || 0,
                label: label
            });
        }
        const meta = state.kavlingMetaMap.get(idStr);
        if ($el.formKavlingSelect.find('option[value="' + idStr.replace(/"/g, '\\"') + '"]').length === 0) {
            $el.formKavlingSelect.append(new Option(meta.label, idStr, false, false));
        }
    }

    function ensureUserOption($select, userObj) {
        if (!userObj) return;
        const rawId = userObj.id !== undefined ? userObj.id : userObj.user_id;
        if (!rawId) return;
        const idStr = String(rawId);
        if (!state.userMetaMap.has(idStr)) {
            const name = String(userObj.name || userObj.username || ('User #' + idStr));
            const role = String(userObj.role_name || '');
            const label = userObj.label || (role ? name + ' (' + role + ')' : name);
            state.userMetaMap.set(idStr, {
                id: parseInt(idStr, 10) || idStr,
                name: name,
                username: String(userObj.username || ''),
                role_name: role,
                label: label
            });
        }
        const meta = state.userMetaMap.get(idStr);
        if ($select.find('option[value="' + idStr.replace(/"/g, '\\"') + '"]').length === 0) {
            $select.append(new Option(meta.label, idStr, false, false));
        }
    }

    function setSelectValues($select, ids) {
        const cleanIds = normalizeUniqueIds(ids);
        state.isProgrammaticSync = true;
        try {
            $select.val(cleanIds).trigger('change.select2');
        } finally {
            state.isProgrammaticSync = false;
        }
    }

    function populateMetaSelects() {
        ensureAllSelect2Initialized();

        const currentKavIds = state.pendingFormKavlingIds !== null
            ? state.pendingFormKavlingIds
            : getSelectedKavlingIds();
        const currentPicIds = state.pendingFormPicIds !== null
            ? state.pendingFormPicIds
            : getSelectedPicIds();
        const currentCommentTagIds = getSelectedCommentTagIds();

        state.kavlingMetaMap.clear();
        const kavOptionsHtml = [];
        (state.meta.kavlings || []).forEach(function (k) {
            if (!k || !k.id_kavling) return;
            const idStr = String(k.id_kavling);
            state.kavlingMetaMap.set(idStr, k);
            kavOptionsHtml.push('<option value="' + escHtml(idStr) + '">' + escHtml(k.label || k.no_kavling || ('#' + idStr)) + '</option>');
        });
        $el.formKavlingSelect.html(kavOptionsHtml.join(''));

        state.userMetaMap.clear();
        const userOptionsHtml = [];
        (state.meta.users || []).forEach(function (u) {
            if (!u || !u.id) return;
            const idStr = String(u.id);
            state.userMetaMap.set(idStr, u);
            userOptionsHtml.push('<option value="' + escHtml(idStr) + '">' + escHtml(u.label || u.name || u.username) + '</option>');
        });
        const userHtmlJoined = userOptionsHtml.join('');
        $el.formPicSelect.html(userHtmlJoined);
        $el.commentTagSelect.html(userHtmlJoined);

        // Preserve items from active detail if any were outside active list
        if (state.activeView === 'form' && state.formMode === 'edit' && state.currentDetail) {
            (state.currentDetail.kavlings || []).forEach(ensureKavlingOption);
            (state.currentDetail.pics || []).forEach(function (p) {
                ensureUserOption($el.formPicSelect, p);
            });
        }

        setSelectValues($el.formKavlingSelect, currentKavIds);
        setSelectValues($el.formPicSelect, currentPicIds);
        setSelectValues($el.commentTagSelect, currentCommentTagIds);

        const hadPending = state.pendingFormKavlingIds !== null || state.pendingFormPicIds !== null;
        state.pendingFormKavlingIds = null;
        state.pendingFormPicIds = null;

        if (state.activeView === 'form') {
            renderFormKavlingChips();
            if (hadPending) {
                state.formSnapshot = captureFormSnapshot();
            }
            if (window.targetKerjaCanvasPickMode) {
                window.renderTargetKerjaCanvasHighlights();
            }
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
            status: 'aktif',
            sort: 'updated_desc'
        }).done(function (res) {
            if (!res || !res.success || !res.data) {
                return;
            }
            if (res.data.counts) {
                updateTabCounts(res.data.counts);
            }
            if (
                !state.hasAppliedInitialCanvasDefaults &&
                !state.hasUserModifiedCanvasSelection &&
                state.activeCanvasTargets.size === 0
            ) {
                state.hasAppliedInitialCanvasDefaults = true;
                const items = Array.isArray(res.data.items) ? res.data.items : [];
                const maxDefaults = state.maxCanvasOverlays || 3;
                let addedCount = 0;

                for (let i = 0; i < items.length && addedCount < maxDefaults; i++) {
                    const item = items[i];
                    if (!item || !Array.isArray(item.kavlings) || item.kavlings.length === 0) {
                        continue;
                    }
                    const key = String(item.id);
                    state.activeCanvasTargets.set(key, item);
                    if (!state.itemMap.has(key)) {
                        state.itemMap.set(key, item);
                    }
                    addedCount++;
                }

                if (addedCount > 0) {
                    syncCanvasOverlays();
                    updateCardToggleStates();
                }
            }
        });
    }

    function loadMeta(forceReload) {
        const proyekId = getProyekId();
        if (!proyekId) {
            return $.Deferred().resolve().promise();
        }
        if (!forceReload && state.meta.loadedForProyek === proyekId) {
            ensureAllSelect2Initialized();
            return $.Deferred().resolve(state.meta).promise();
        }
        if (state.isLoadingMeta && state.metaPromise) {
            return state.metaPromise;
        }

        state.isLoadingMeta = true;
        state.metaPromise = ajaxGet(endpoints.meta, { id_proyek: proyekId })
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
                    populateMetaSelects();
                    if (typeof hooks.onMetaLoaded === 'function') {
                        hooks.onMetaLoaded(state.meta);
                    }
                }
            })
            .always(function () {
                state.isLoadingMeta = false;
                state.metaPromise = null;
            });

        return state.metaPromise;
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
        if (viewName !== 'form' && window.targetKerjaCanvasPickMode) {
            stopCanvasPickMode();
        }
        state.activeView = viewName;
        $el.viewList.prop('hidden', viewName !== 'list');
        $el.viewForm.prop('hidden', viewName !== 'form');
        $el.viewDetail.prop('hidden', viewName !== 'detail');
        $el.btnBack.prop('hidden', viewName === 'list');
        $el.panelTitle.text(titleText || 'Target Kerja');
    }

    /* =========================================================================
       CANVAS PICK MODE & KONVA TEMPORARY HIGHLIGHTS
       ========================================================================= */

    function extractNodePoints(node) {
        if (!node) return null;
        if (typeof node.points === 'function') {
            const pts = node.points();
            if (Array.isArray(pts) && pts.length >= 6) {
                return pts;
            }
        }
        const attrPts = typeof node.getAttr === 'function'
            ? node.getAttr('points')
            : (node.attrs ? node.attrs.points : null);
        if (Array.isArray(attrPts) && attrPts.length >= 6) {
            return attrPts;
        }
        if (typeof attrPts === 'string' && attrPts.trim() !== '') {
            const parsed = attrPts.split(',').map(Number).filter(function (n) {
                return !Number.isNaN(n);
            });
            if (parsed.length >= 6) {
                return parsed;
            }
        }
        // Multi-color Konva.Group fallback
        if (typeof node.getChildren === 'function') {
            const children = node.getChildren();
            for (let i = 0; i < children.length; i++) {
                const childPts = extractNodePoints(children[i]);
                if (childPts && childPts.length >= 6) {
                    return childPts;
                }
            }
        }
        return null;
    }

    function clearPickCanvasHighlights() {
        if (state.pickHighlightGroup) {
            try {
                state.pickHighlightGroup.destroy();
            } catch (e) {}
            state.pickHighlightGroup = null;
        }
        if (typeof masked !== 'undefined' && masked) {
            try {
                const lingering = masked.find('.tk-pick-selection-group');
                if (lingering && typeof lingering.forEach === 'function') {
                    lingering.forEach(function (g) {
                        g.destroy();
                    });
                }
                if (typeof masked.batchDraw === 'function') {
                    masked.batchDraw();
                }
            } catch (e) {}
        }
    }

    window.renderTargetKerjaCanvasHighlights = function () {
        clearPickCanvasHighlights();

        if (!window.targetKerjaCanvasPickMode || state.activeView !== 'form') {
            return;
        }
        const selectedIds = getSelectedKavlingIds();
        if (selectedIds.length === 0) {
            return;
        }
        if (typeof Konva === 'undefined' || typeof masked === 'undefined' || !masked || typeof siteplan === 'undefined' || !siteplan) {
            return;
        }

        const urgensiStyle = resolveUrgensiStyle($el.formUrgensi.val() || 'normal');
        const strokeColor = urgensiStyle.strokeColor || urgensiStyle.color || '#2057a3';
        const fillRgba = hexToRgba(strokeColor, 0.28);

        const group = new Konva.Group({
            name: 'tk-pick-selection-group',
            listening: false
        });

        let hasAny = false;
        selectedIds.forEach(function (idKav) {
            const node = siteplan.findOne('#kav' + idKav);
            if (!node) return;
            const isVisible = typeof node.visible === 'function' ? node.visible() : true;
            if (!isVisible) return;

            const points = extractNodePoints(node);
            if (!points || points.length < 6) return;

            const outer = new Konva.Line({
                points: points,
                stroke: '#ffffff',
                strokeWidth: 6,
                closed: true,
                listening: false,
                strokeScaleEnabled: false,
                perfectDrawEnabled: false
            });
            const inner = new Konva.Line({
                points: points,
                stroke: strokeColor,
                strokeWidth: 3,
                fill: fillRgba,
                dash: [6, 3],
                closed: true,
                listening: false,
                strokeScaleEnabled: false,
                perfectDrawEnabled: false
            });
            group.add(outer, inner);
            hasAny = true;
        });

        if (!hasAny) {
            group.destroy();
            return;
        }

        masked.add(group);
        group.moveToTop();
        masked.batchDraw();
        state.pickHighlightGroup = group;
    };

    function startCanvasPickMode() {
        if (state.activeView !== 'form') {
            return;
        }
        // Matikan mode interaktif kanvas lain agar tidak bentrok
        if (typeof window.isTargetSetModeActive === 'function' && window.isTargetSetModeActive()) {
            if (typeof window.exitTargetSetMode === 'function') {
                window.exitTargetSetMode();
            } else {
                window.targetInteractiveMode = false;
            }
        }
        if (typeof window.isRequestKavlingCanvasPickActive === 'function' && window.isRequestKavlingCanvasPickActive()) {
            if (typeof window.cancelRequestKavlingCanvasPick === 'function') {
                window.cancelRequestKavlingCanvasPick();
            }
        }
        if (typeof hapus_seleksi === 'function') {
            try {
                hapus_seleksi();
            } catch (e) {}
        }

        window.targetKerjaCanvasPickMode = true;
        $el.btnPickCanvas
            .removeClass('btn-outline-primary')
            .addClass('btn-primary is-active')
            .attr('aria-pressed', 'true')
            .find('span').text('Selesai Pilih Kanvas');
        $el.canvasPickBanner.prop('hidden', false);
        window.renderTargetKerjaCanvasHighlights();
    }

    function stopCanvasPickMode() {
        window.targetKerjaCanvasPickMode = false;
        $el.btnPickCanvas
            .removeClass('btn-primary is-active')
            .addClass('btn-outline-primary')
            .attr('aria-pressed', 'false')
            .find('span').text('Pilih di Kanvas');
        $el.canvasPickBanner.prop('hidden', true);
        clearPickCanvasHighlights();
    }

    window.cancelTargetKerjaCanvasPick = function () {
        stopCanvasPickMode();
    };

    window.handleTargetKerjaCanvasClick = function (sh, idKavling) {
        if (!state.isOpen || state.activeView !== 'form' || !window.targetKerjaCanvasPickMode) {
            return;
        }

        const rawAttrId = sh && sh.id ? String(sh.id) : '';
        if (rawAttrId && rawAttrId.indexOf('kav') !== 0) {
            showToast('info', 'Hanya shape kavling yang dapat dipilih untuk Target Kerja.');
            return;
        }
        if (sh && sh.data && sh.data.tipe && sh.data.tipe !== 'kavling') {
            showToast('info', 'Hanya shape kavling yang dapat dipilih untuk Target Kerja.');
            return;
        }

        const cleanId = String(idKavling || (rawAttrId.indexOf('kav') === 0 ? rawAttrId.slice(3) : '')).trim();
        if (!cleanId) return;

        // Pastikan opsi kavling tersedia di meta map & Select2
        const shapeData = sh && sh.data ? sh.data : {};
        ensureKavlingOption({
            id_kavling: cleanId,
            no_kavling: shapeData.no_kavling || ('#' + cleanId),
            nama_jalan: shapeData.nama_jalan || '',
            nama_cluster: shapeData.nama_cluster || '',
            id_cluster: shapeData.id_cluster || 0
        });

        const currentIds = getSelectedKavlingIds();
        const idx = currentIds.indexOf(cleanId);
        let nextIds;
        if (idx >= 0) {
            nextIds = currentIds.filter(function (item) {
                return item !== cleanId;
            });
        } else {
            nextIds = currentIds.concat([cleanId]);
        }

        setSelectValues($el.formKavlingSelect, nextIds);
        renderFormKavlingChips();
        window.renderTargetKerjaCanvasHighlights();
    };

    /* =========================================================================
       FORM TAMBAH / EDIT & DIRTY-FORM TRACKING
       ========================================================================= */

    function captureFormSnapshot() {
        return {
            id: String($el.formId.val() || ''),
            nama_target: String($el.formNama.val() || '').trim(),
            tanggal_target: String($el.formTanggal.val() || '').trim(),
            urgensi: String($el.formUrgensi.val() || 'normal'),
            status: String($el.formStatus.val() || 'aktif'),
            deskripsi: String($el.formDeskripsi.val() || '').trim(),
            kavling_ids: getSelectedKavlingIds().slice().sort(),
            pic_user_ids: getSelectedPicIds().slice().sort()
        };
    }

    function isFormDirty() {
        if (state.activeView !== 'form') {
            return false;
        }
        if (typeof hooks.isDirty === 'function') {
            return Boolean(hooks.isDirty());
        }
        if (!state.formSnapshot) {
            return false;
        }
        return JSON.stringify(captureFormSnapshot()) !== JSON.stringify(state.formSnapshot);
    }

    function confirmLeaveForm(reason, onProceed) {
        if (state.activeView !== 'form') {
            onProceed();
            return;
        }

        const dirty = isFormDirty();
        const mustConfirm = reason === 'close' ? true : dirty;
        if (!mustConfirm) {
            stopCanvasPickMode();
            onProceed();
            return;
        }

        let title = 'Perubahan belum disimpan';
        let text = reason === 'close'
            ? 'Perubahan belum disimpan. Yakin ingin menutup panel Target Kerja?'
            : 'Perubahan belum disimpan. Yakin ingin kembali dan membuang perubahan?';
        let confirmText = 'Ya, Buang Perubahan';

        if (reason === 'close' && !dirty) {
            title = 'Tutup Form Target Kerja?';
            text = 'Anda sedang berada di form Target Kerja. Yakin ingin menutup panel?';
            confirmText = 'Ya, Tutup';
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: title,
                text: text,
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: 'Tetap di Form',
                confirmButtonColor: '#2057a3',
                reverseButtons: true
            }).then(function (result) {
                if (result.isConfirmed) {
                    stopCanvasPickMode();
                    onProceed();
                }
            });
            return;
        }

        if (window.confirm(text)) {
            stopCanvasPickMode();
            onProceed();
        }
    }

    function getKavlingDisplayInfo(idKavling) {
        const idStr = String(idKavling || '');
        const meta = state.kavlingMetaMap.get(idStr);
        if (meta) {
            const shortText = meta.nama_jalan
                ? (meta.nama_jalan + ' - ' + (meta.no_kavling || ('#' + idStr)))
                : (meta.no_kavling || ('#' + idStr));
            return {
                shortLabel: shortText,
                fullLabel: meta.label || shortText
            };
        }
        const $opt = $el.formKavlingSelect.find('option[value="' + idStr.replace(/"/g, '\\"') + '"]');
        const optText = $opt.length ? $opt.text() : ('Kavling #' + idStr);
        return {
            shortLabel: optText,
            fullLabel: optText
        };
    }

    function renderFormKavlingChips() {
        const ids = getSelectedKavlingIds();
        if (ids.length === 0) {
            $el.formKavlingChips.html(
                '<span class="tk-muted-hint">Belum ada kavling dipilih (target tetap dapat disimpan tanpa kavling).</span>'
            );
            return;
        }

        const html = ids.map(function (idStr) {
            const info = getKavlingDisplayInfo(idStr);
            return (
                '<span class="tk-chip" data-kavling-id="' + escHtml(idStr) + '" title="' + escHtml(info.fullLabel) + '">' +
                    '<span class="tk-chip-label">' + escHtml(info.shortLabel) + '</span>' +
                    '<button type="button" class="tk-chip-remove" data-kavling-id="' + escHtml(idStr) + '" title="Hapus kavling" aria-label="Hapus kavling ' + escHtml(info.shortLabel) + '">&times;</button>' +
                '</span>'
            );
        }).join('');

        $el.formKavlingChips.html(html);
    }

    function openCreateForm() {
        if (typeof hooks.onOpenForm === 'function') {
            hooks.onOpenForm({ mode: 'create' });
            return;
        }
        stopCanvasPickMode();
        ensureAllSelect2Initialized();

        state.formMode = 'create';
        state.pendingFormKavlingIds = [];
        state.pendingFormPicIds = [];

        if ($el.form.length && $el.form[0]) {
            $el.form[0].reset();
        }
        $el.formId.val('');
        $el.formNama.val('');
        $el.formTanggal.val('');
        $el.formUrgensi.val('normal');
        $el.formStatus.val('aktif');
        $el.formStatusWrap.prop('hidden', true);
        $el.formDeskripsi.val('');
        setSelectValues($el.formKavlingSelect, []);
        setSelectValues($el.formPicSelect, []);
        renderFormKavlingChips();

        $el.btnSubmitForm.find('span').text('Simpan Target');
        switchView('form', 'Tambah Target Kerja');
        state.formSnapshot = captureFormSnapshot();
        $el.formScroll.scrollTop(0);

        loadMeta(false);
    }

    function openEditForm(targetData) {
        const detail = targetData || state.currentDetail;
        if (!detail || !detail.id) {
            showToast('warning', 'Data target kerja belum tersedia untuk diedit.');
            return;
        }
        if (typeof hooks.onOpenForm === 'function') {
            hooks.onOpenForm({ mode: 'edit', target: detail });
            return;
        }

        stopCanvasPickMode();
        ensureAllSelect2Initialized();

        state.formMode = 'edit';
        state.currentDetail = detail;
        state.currentDetailId = String(detail.id);

        const kavlingIds = (detail.kavlings || []).map(function (k) {
            ensureKavlingOption(k);
            return String(k.id_kavling);
        });
        const picIds = (detail.pics || []).map(function (p) {
            ensureUserOption($el.formPicSelect, p);
            return String(p.user_id || p.id);
        });

        state.pendingFormKavlingIds = kavlingIds.slice();
        state.pendingFormPicIds = picIds.slice();

        $el.formId.val(String(detail.id));
        $el.formNama.val(detail.nama_target || '');
        $el.formTanggal.val(String(detail.tanggal_target || '').slice(0, 10));
        $el.formUrgensi.val(detail.urgensi || 'normal');
        $el.formStatus.val(detail.status || 'aktif');
        $el.formStatusWrap.prop('hidden', false);
        $el.formDeskripsi.val(detail.deskripsi || '');

        setSelectValues($el.formKavlingSelect, kavlingIds);
        setSelectValues($el.formPicSelect, picIds);
        renderFormKavlingChips();

        $el.btnSubmitForm.find('span').text('Simpan Perubahan');
        switchView('form', 'Edit Target Kerja');
        state.formSnapshot = captureFormSnapshot();
        $el.formScroll.scrollTop(0);

        loadMeta(false).done(function () {
            if (state.activeView === 'form' && state.formMode === 'edit' && String($el.formId.val()) === String(detail.id)) {
                (detail.kavlings || []).forEach(ensureKavlingOption);
                (detail.pics || []).forEach(function (p) {
                    ensureUserOption($el.formPicSelect, p);
                });
                setSelectValues($el.formKavlingSelect, kavlingIds);
                setSelectValues($el.formPicSelect, picIds);
                renderFormKavlingChips();
                state.formSnapshot = captureFormSnapshot();
            }
        });
    }

    function submitForm() {
        if (state.isSubmittingForm) {
            return;
        }

        const proyekId = getProyekId();
        if (!proyekId) {
            showToast('warning', 'Proyek aktif belum dipilih.');
            return;
        }

        const editId = parseInt($el.formId.val(), 10) || 0;
        const namaTarget = String($el.formNama.val() || '').trim();
        const tanggalTarget = String($el.formTanggal.val() || '').trim();
        const urgensi = String($el.formUrgensi.val() || 'normal').trim().toLowerCase();
        const statusVal = String($el.formStatus.val() || 'aktif').trim().toLowerCase();
        const deskripsi = String($el.formDeskripsi.val() || '').trim();
        const kavlingIds = getSelectedKavlingIds().map(function (id) {
            return parseInt(id, 10);
        }).filter(function (n) {
            return n > 0;
        });
        const picUserIds = getSelectedPicIds().map(function (id) {
            return parseInt(id, 10);
        }).filter(function (n) {
            return n > 0;
        });

        if (!namaTarget) {
            showToast('warning', 'Nama target kerja wajib diisi.');
            $el.formNama.trigger('focus');
            return;
        }
        if (!/^\d{4}-\d{2}-\d{2}$/.test(tanggalTarget)) {
            showToast('warning', 'Tanggal target wajib diisi dengan format tanggal yang valid.');
            $el.formTanggal.trigger('focus');
            return;
        }

        const payload = {
            id_proyek: proyekId,
            nama_target: namaTarget,
            deskripsi: deskripsi,
            tanggal_target: tanggalTarget,
            urgensi: urgensi,
            kavling_ids: JSON.stringify(kavlingIds),
            pic_user_ids: JSON.stringify(picUserIds)
        };
        if (editId > 0) {
            payload.id = editId;
            payload.status = statusVal;
        }

        state.isSubmittingForm = true;
        const originalBtnHtml = $el.btnSubmitForm.html();
        $el.btnSubmitForm.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-50"></i><span>Menyimpan...</span>');

        ajaxPost(endpoints.save, payload)
            .done(function (res) {
                if (!res || !res.success || !res.data) {
                    showToast('error', (res && res.messages) || 'Gagal menyimpan target kerja.');
                    return;
                }

                const saved = res.data;
                const savedKey = String(saved.id);
                stopCanvasPickMode();
                state.formSnapshot = captureFormSnapshot();

                // Sinkronkan overlay kanvas jika target ini sedang tampil di kanvas
                if (state.activeCanvasTargets.has(savedKey)) {
                    if (Array.isArray(saved.kavlings) && saved.kavlings.length > 0) {
                        state.activeCanvasTargets.set(savedKey, saved);
                    } else {
                        state.activeCanvasTargets.delete(savedKey);
                    }
                    syncCanvasOverlays();
                }

                state.itemMap.set(savedKey, saved);
                showToast('success', res.messages || (editId > 0 ? 'Target kerja berhasil diperbarui.' : 'Target kerja berhasil dibuat.'));

                // Buka Detail target terbaru & segarkan list + tab counts di background
                renderDetailView(saved);
                switchView('detail', saved.nama_target || 'Detail Target Kerja');
                $el.detailScroll.scrollTop(0);
                loadList();
            })
            .fail(function (xhr) {
                showToast('error', extractErrorMessage(xhr, 'Gagal menyimpan target kerja.'));
            })
            .always(function () {
                state.isSubmittingForm = false;
                $el.btnSubmitForm.prop('disabled', false).html(originalBtnHtml);
            });
    }

    /* =========================================================================
       DETAIL TARGET, UBAH STATUS, & KOMENTAR
       ========================================================================= */

    function clearCommentReply() {
        state.replyParentId = null;
        $el.commentReplyBanner.prop('hidden', true);
        $el.commentReplyText.text('Membalas komentar...');
    }

    function setCommentReply(commentId, authorName) {
        const pid = parseInt(commentId, 10) || 0;
        if (pid <= 0) return;
        state.replyParentId = pid;
        $el.commentReplyText.text('Membalas ' + (authorName || 'komentar'));
        $el.commentReplyBanner.prop('hidden', false);
        $el.commentInput.trigger('focus');
    }

    function updateQuickStatusButtons(status) {
        const st = String(status || 'aktif').toLowerCase();
        const $btnSelesai = $el.detailStatusActions.find('[data-next-status="selesai"]');
        const $btnBatal = $el.detailStatusActions.find('[data-next-status="batal"]');
        const $btnAktif = $el.detailStatusActions.find('[data-next-status="aktif"]');

        if (st === 'aktif') {
            $btnSelesai.prop('hidden', false);
            $btnBatal.prop('hidden', false);
            $btnAktif.prop('hidden', true);
        } else {
            $btnSelesai.prop('hidden', true);
            $btnBatal.prop('hidden', true);
            $btnAktif.prop('hidden', false);
        }
    }

    function renderComments(comments) {
        const list = Array.isArray(comments) ? comments : [];
        if (list.length === 0) {
            $el.detailComments.html('<div class="tk-muted-hint">Belum ada komentar atau update progres.</div>');
            return;
        }

        const commentMap = new Map();
        list.forEach(function (c) {
            if (c && c.id !== undefined) {
                commentMap.set(String(c.id), c);
            }
        });

        const html = list.map(function (c) {
            const authorName = c.author_name || c.author_username || 'User';
            const authorRole = c.author_role || '';
            const createdAt = formatDateTimeId(c.created_at);

            let quoteHtml = '';
            if (c.parent_id) {
                const parent = commentMap.get(String(c.parent_id));
                const parentAuthor = parent ? (parent.author_name || parent.author_username || 'User') : 'komentar sebelumnya';
                const parentSnippetRaw = parent && parent.komentar ? String(parent.komentar).replace(/\s+/g, ' ').trim() : '';
                const parentSnippet = parentSnippetRaw.length > 85 ? (parentSnippetRaw.slice(0, 82) + '...') : parentSnippetRaw;
                quoteHtml = (
                    '<div class="tk-comment-quote">' +
                        '<i class="fas fa-reply mr-25" aria-hidden="true"></i>' +
                        'Membalas <strong>' + escHtml(parentAuthor) + '</strong>' +
                        (parentSnippet ? ': &ldquo;' + escHtml(parentSnippet) + '&rdquo;' : '') +
                    '</div>'
                );
            }

            let tagsHtml = '';
            if (Array.isArray(c.tagged_users) && c.tagged_users.length > 0) {
                tagsHtml = (
                    '<div class="tk-comment-tags">' +
                        c.tagged_users.map(function (u) {
                            const tagName = u.name || u.username || 'User';
                            return '<span class="tk-comment-tag-chip">@' + escHtml(tagName) + '</span>';
                        }).join('') +
                    '</div>'
                );
            }

            return (
                '<div class="tk-comment-item" data-comment-id="' + escHtml(c.id) + '">' +
                    quoteHtml +
                    '<div class="tk-comment-head">' +
                        '<span class="tk-comment-author-wrap">' +
                            '<span class="tk-comment-author">' + escHtml(authorName) + '</span>' +
                            (authorRole ? '<span class="tk-comment-role">' + escHtml(authorRole) + '</span>' : '') +
                        '</span>' +
                        '<span class="tk-comment-time">' + escHtml(createdAt) + '</span>' +
                    '</div>' +
                    '<div class="tk-comment-body tk-pre-wrap">' + escHtml(c.komentar || '') + '</div>' +
                    tagsHtml +
                    '<div class="tk-comment-footer">' +
                        '<button type="button" class="tk-comment-reply-btn" data-comment-id="' + escHtml(c.id) + '" data-author="' + escHtml(authorName) + '">' +
                            '<i class="fas fa-reply mr-25" aria-hidden="true"></i>Balas' +
                        '</button>' +
                    '</div>' +
                '</div>'
            );
        }).join('');

        $el.detailComments.html(html);
    }

    function renderDetailView(detail) {
        if (!detail || !detail.id) return;

        state.currentDetail = detail;
        state.currentDetailId = String(detail.id);
        state.itemMap.set(state.currentDetailId, detail);

        if (state.activeCanvasTargets.has(state.currentDetailId)) {
            if (Array.isArray(detail.kavlings) && detail.kavlings.length > 0) {
                state.activeCanvasTargets.set(state.currentDetailId, detail);
            } else {
                state.activeCanvasTargets.delete(state.currentDetailId);
            }
            syncCanvasOverlays();
        }

        $el.panelTitle.text(detail.nama_target || 'Detail Target Kerja');
        updateQuickStatusButtons(detail.status);

        const idStr = String(detail.id);
        const statusKey = String(detail.status || 'aktif').toLowerCase();
        const statusLabel = getStatusLabel(statusKey);
        const urgensiStyle = resolveUrgensiStyle(detail.urgensi);
        const urgensiLabel = getUrgensiLabel(detail.urgensi);
        const deadline = getDeadlineMeta(detail.tanggal_target, statusKey);
        const kavlings = Array.isArray(detail.kavlings) ? detail.kavlings : [];
        const pics = Array.isArray(detail.pics) ? detail.pics : [];
        const visibleSet = getVisibleKavlingIdSet();
        const visibleStats = computeVisibleKavlingStats(detail, visibleSet);
        const isCanvasActive = state.activeCanvasTargets.has(idStr);

        let canvasBarHtml = '';
        if (kavlings.length > 0) {
            const showVisibleInfo = visibleStats.total > 0 && visibleStats.hasHidden;
            canvasBarHtml = (
                '<div class="tk-detail-canvas-bar" style="--tk-urgensi-color:' + escHtml(urgensiStyle.color) + ';">' +
                    '<div class="tk-detail-canvas-row">' +
                        '<button type="button" id="tk-detail-canvas-toggle" class="tk-canvas-toggle-btn' + (isCanvasActive ? ' is-active' : '') + '" data-id="' + escHtml(idStr) + '" aria-pressed="' + (isCanvasActive ? 'true' : 'false') + '">' +
                            '<span class="tk-toggle-switch" aria-hidden="true"></span>' +
                            '<span class="tk-toggle-label">' + (isCanvasActive ? 'Tampil di Kanvas' : 'Tampilkan di Kanvas') + '</span>' +
                        '</button>' +
                        '<button type="button" id="tk-detail-focus-all-btn" class="tk-focus-btn" data-id="' + escHtml(idStr) + '" title="Fokus ke semua kavling target ini" aria-label="Fokus ke semua kavling target ini">' +
                            '<i class="fas fa-crosshairs" aria-hidden="true"></i>' +
                        '</button>' +
                    '</div>' +
                    '<div id="tk-detail-visible-info" class="tk-visible-info' + (visibleStats.visible === 0 ? ' is-none-visible' : '') + '"' + (showVisibleInfo ? '' : ' hidden') + '>' +
                        (showVisibleInfo ? escHtml(visibleStats.visible + '/' + visibleStats.total + ' kavling tampil di kanvas saat ini') : '') +
                    '</div>' +
                '</div>'
            );
        }

        let kavlingsHtml = '';
        if (kavlings.length === 0) {
            kavlingsHtml = '<span class="tk-no-kavling-pill"><i class="fas fa-layer-group" aria-hidden="true"></i>Tanpa Kavling (Target Umum)</span>';
        } else {
            kavlingsHtml = '<div class="tk-chip-list">' + kavlings.map(function (k) {
                const kid = String(k.id_kavling || '');
                const labelText = (k.nama_jalan ? (k.nama_jalan + ' - ') : '') + (k.no_kavling || ('#' + kid));
                const fullTitle = labelText + (k.nama_cluster ? (' (' + k.nama_cluster + ')') : '') + ' — Klik untuk fokus di kanvas';
                const isHiddenInCanvas = Boolean(visibleSet && kid && !visibleSet.has(kid));
                return (
                    '<button type="button" class="tk-chip tk-detail-kavling-chip' + (isHiddenInCanvas ? ' is-hidden-canvas' : '') + '" data-kavling-id="' + escHtml(kid) + '" title="' + escHtml(fullTitle) + '">' +
                        '<i class="fas fa-crosshairs" aria-hidden="true"></i>' +
                        '<span class="tk-chip-label">' + escHtml(labelText) + '</span>' +
                    '</button>'
                );
            }).join('') + '</div>';
        }

        let picsHtml = '';
        if (pics.length === 0) {
            picsHtml = '<span class="tk-muted-hint">Belum ada PIC ditugaskan.</span>';
        } else {
            picsHtml = '<div class="tk-chip-list">' + pics.map(function (p) {
                const name = p.name || p.username || 'User';
                const role = p.role_name || '';
                return (
                    '<span class="tk-pic-badge">' +
                        '<i class="far fa-user" aria-hidden="true"></i>' +
                        '<span>' + escHtml(name) + '</span>' +
                        (role ? '<span class="tk-pic-role">(' + escHtml(role) + ')</span>' : '') +
                    '</span>'
                );
            }).join('') + '</div>';
        }

        const creatorText = (detail.creator_name || 'User') + (detail.creator_role ? ' (' + detail.creator_role + ')' : '');
        const createdAtText = formatDateTimeId(detail.created_at);
        const updatedByText = detail.updated_by_name ? detail.updated_by_name : '-';
        const lastActivityText = formatDateTimeId(detail.last_activity_at || detail.updated_at || detail.created_at);

        $el.detailBody.html(
            '<div class="tk-detail-header" style="--tk-urgensi-color:' + escHtml(urgensiStyle.color) + ';">' +
                '<h6 class="tk-detail-title">' + escHtml(detail.nama_target || '-') + '</h6>' +
                '<div class="tk-detail-badges">' +
                    '<span class="tk-status-badge is-' + escHtml(statusKey) + '">' + escHtml(statusLabel) + '</span>' +
                    '<span class="tk-urgensi-badge">' +
                        '<span class="tk-urgensi-dot" aria-hidden="true"></span>' +
                        '<span>' + escHtml(urgensiLabel) + '</span>' +
                    '</span>' +
                    (statusKey === 'aktif'
                        ? '<span class="tk-deadline-badge ' + escHtml(deadline.cls) + '">' + escHtml(deadline.text) + '</span>'
                        : '') +
                '</div>' +
            '</div>' +
            canvasBarHtml +
            '<div class="tk-info-row">' +
                '<div class="tk-info-label">Tanggal Target</div>' +
                '<div class="tk-info-value">' +
                    '<i class="far fa-calendar-alt mr-25 text-primary" aria-hidden="true"></i>' +
                    escHtml(formatDateId(detail.tanggal_target)) +
                '</div>' +
            '</div>' +
            '<div class="tk-info-row">' +
                '<div class="tk-info-label">Deskripsi / Catatan</div>' +
                '<div class="tk-info-value tk-info-value-normal tk-pre-wrap">' + escHtml(detail.deskripsi || '-') + '</div>' +
            '</div>' +
            '<div class="tk-info-row">' +
                '<div class="tk-info-label">Kavling Target (' + kavlings.length + ')</div>' +
                '<div class="tk-info-value">' + kavlingsHtml + '</div>' +
            '</div>' +
            '<div class="tk-info-row">' +
                '<div class="tk-info-label">PIC / User yang Di-tag (' + pics.length + ')</div>' +
                '<div class="tk-info-value">' + picsHtml + '</div>' +
            '</div>' +
            '<div class="tk-info-row mb-0">' +
                '<div class="tk-info-label">Informasi &amp; Aktivitas</div>' +
                '<div class="tk-detail-meta-list">' +
                    '<div class="tk-detail-meta-line">Dibuat oleh <strong>' + escHtml(creatorText) + '</strong> &middot; <span class="tk-mono-time">' + escHtml(createdAtText) + '</span></div>' +
                    '<div class="tk-detail-meta-line">Update terakhir oleh <strong>' + escHtml(updatedByText) + '</strong> &middot; <span class="tk-mono-time">' + escHtml(lastActivityText) + '</span></div>' +
                '</div>' +
            '</div>'
        );

        renderComments(detail.comments || []);
    }

    function openDetail(targetOrId, options) {
        const opts = options || {};
        const targetId = (targetOrId && typeof targetOrId === 'object')
            ? parseInt(targetOrId.id, 10)
            : parseInt(targetOrId, 10);
        if (!targetId || targetId <= 0) {
            return $.Deferred().reject().promise();
        }

        if (typeof hooks.onOpenDetail === 'function') {
            hooks.onOpenDetail(targetOrId);
            return $.Deferred().resolve().promise();
        }

        stopCanvasPickMode();
        ensureAllSelect2Initialized();
        clearCommentReply();
        $el.commentInput.val('');
        setSelectValues($el.commentTagSelect, []);

        state.currentDetailId = String(targetId);
        const cached = (targetOrId && typeof targetOrId === 'object')
            ? targetOrId
            : state.itemMap.get(String(targetId));

        const seq = ++state.detailRequestSeq;
        switchView('detail', (cached && cached.nama_target) ? cached.nama_target : 'Detail Target Kerja');
        $el.detailScroll.scrollTop(0);
        $el.detailBody.html(
            '<div class="tk-skeleton-card mb-50"></div>' +
            '<div class="tk-skeleton-card"></div>'
        );
        $el.detailComments.html('<div class="tk-muted-hint">Memuat komentar...</div>');

        loadMeta(false);

        const params = {};
        const proyekId = getProyekId();
        if (proyekId > 0) {
            params.id_proyek = proyekId;
        }

        return ajaxGet(endpoints.detail + '/' + targetId, params)
            .done(function (res) {
                if (seq !== state.detailRequestSeq) return;
                if (!res || !res.success || !res.data) {
                    const msg = (res && res.messages) || 'Gagal memuat detail Target Kerja.';
                    $el.detailBody.html(
                        '<div class="tk-empty-state">' +
                            '<i class="fas fa-exclamation-triangle tk-empty-icon text-danger" aria-hidden="true"></i>' +
                            '<p class="tk-empty-title mb-25">Detail tidak dapat dimuat</p>' +
                            '<p class="tk-empty-desc mb-0">' + escHtml(msg) + '</p>' +
                        '</div>'
                    );
                    $el.detailComments.html('');
                    return;
                }

                const detail = res.data;
                renderDetailView(detail);

                if (opts.focusOnCanvas && Array.isArray(detail.kavlings) && detail.kavlings.length > 0) {
                    focusTargetKavlings(detail.id, true);
                }
            })
            .fail(function (xhr) {
                if (seq !== state.detailRequestSeq) return;
                const msg = extractErrorMessage(xhr, 'Gagal memuat detail Target Kerja.');
                $el.detailBody.html(
                    '<div class="tk-empty-state">' +
                        '<i class="fas fa-exclamation-triangle tk-empty-icon text-danger" aria-hidden="true"></i>' +
                        '<p class="tk-empty-title mb-25">Gagal memuat detail</p>' +
                        '<p class="tk-empty-desc mb-0">' + escHtml(msg) + '</p>' +
                    '</div>'
                );
                $el.detailComments.html('');
                showToast('error', msg);
            });
    }

    function promptQuickStatusChange(nextStatus) {
        if (!state.currentDetail || !state.currentDetail.id || state.isUpdatingStatus) {
            return;
        }
        if (typeof hooks.onQuickStatus === 'function') {
            hooks.onQuickStatus(state.currentDetail, nextStatus);
            return;
        }

        const statusKey = String(nextStatus || '').toLowerCase();
        const configs = {
            selesai: {
                title: 'Tandai Target Selesai?',
                placeholder: 'Catatan penyelesaian (opsional)...',
                confirmText: 'Ya, Tandai Selesai',
                confirmColor: '#15803d',
                requireNote: false
            },
            batal: {
                title: 'Batalkan Target Kerja?',
                placeholder: 'Tulis alasan pembatalan...',
                confirmText: 'Ya, Batalkan Target',
                confirmColor: '#dc2626',
                requireNote: true
            },
            aktif: {
                title: 'Aktifkan Kembali Target?',
                placeholder: 'Catatan pengaktifan kembali (opsional)...',
                confirmText: 'Ya, Aktifkan Kembali',
                confirmColor: '#2057a3',
                requireNote: false
            }
        };
        const cfg = configs[statusKey];
        if (!cfg) return;

        const executeUpdate = function (catatan) {
            state.isUpdatingStatus = true;
            $el.detailStatusActions.find('.tk-status-quick-btn').prop('disabled', true);

            ajaxPost(endpoints.status, {
                id: state.currentDetail.id,
                id_proyek: getProyekId(),
                status: statusKey,
                catatan: catatan || ''
            }).done(function (res) {
                if (!res || !res.success || !res.data) {
                    showToast('error', (res && res.messages) || 'Gagal memperbarui status target kerja.');
                    return;
                }
                const updated = res.data;
                renderDetailView(updated);
                showToast('success', res.messages || 'Status target kerja berhasil diperbarui.');
                loadList();
            }).fail(function (xhr) {
                showToast('error', extractErrorMessage(xhr, 'Gagal memperbarui status target kerja.'));
            }).always(function () {
                state.isUpdatingStatus = false;
                $el.detailStatusActions.find('.tk-status-quick-btn').prop('disabled', false);
            });
        };

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: cfg.title,
                input: 'textarea',
                inputPlaceholder: cfg.placeholder,
                inputAttributes: {
                    'aria-label': cfg.placeholder
                },
                showCancelButton: true,
                confirmButtonText: cfg.confirmText,
                cancelButtonText: 'Batal',
                confirmButtonColor: cfg.confirmColor,
                reverseButtons: true,
                inputValidator: function (value) {
                    if (cfg.requireNote && String(value || '').trim() === '') {
                        return 'Alasan pembatalan wajib diisi singkat.';
                    }
                    return null;
                }
            }).then(function (result) {
                if (result.isConfirmed) {
                    executeUpdate(result.value);
                }
            });
            return;
        }

        const note = window.prompt(cfg.title + '\n' + cfg.placeholder, '');
        if (note === null) return;
        if (cfg.requireNote && note.trim() === '') {
            showToast('warning', 'Alasan pembatalan wajib diisi singkat.');
            return;
        }
        executeUpdate(note);
    }

    function submitComment() {
        if (state.isSubmittingComment || !state.currentDetail || !state.currentDetail.id) {
            return;
        }

        const komentar = String($el.commentInput.val() || '').trim();
        if (!komentar) {
            showToast('warning', 'Tulis komentar terlebih dahulu.');
            $el.commentInput.trigger('focus');
            return;
        }

        const taggedUserIds = getSelectedCommentTagIds().map(function (id) {
            return parseInt(id, 10);
        }).filter(function (n) {
            return n > 0;
        });

        const payload = {
            id_target_kerja: state.currentDetail.id,
            id_proyek: getProyekId(),
            komentar: komentar,
            tagged_user_ids: JSON.stringify(taggedUserIds)
        };
        if (state.replyParentId) {
            payload.parent_id = state.replyParentId;
        }

        state.isSubmittingComment = true;
        const originalHtml = $el.commentSubmit.html();
        $el.commentSubmit.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        ajaxPost(endpoints.addComment, payload)
            .done(function (res) {
                if (!res || !res.success || !res.data) {
                    showToast('error', (res && res.messages) || 'Gagal menambahkan komentar.');
                    return;
                }

                $el.commentInput.val('');
                setSelectValues($el.commentTagSelect, []);
                clearCommentReply();

                if (res.data.target) {
                    const updatedTarget = res.data.target;
                    renderDetailView(updatedTarget);

                    // Update cache list tanpa hard reload
                    const idx = state.items.findIndex(function (it) {
                        return String(it.id) === String(updatedTarget.id);
                    });
                    if (idx >= 0) {
                        state.items[idx] = Object.assign({}, state.items[idx], {
                            comment_count: updatedTarget.comment_count,
                            last_comment_at: updatedTarget.last_comment_at,
                            last_activity_at: updatedTarget.last_activity_at,
                            updated_at: updatedTarget.updated_at,
                            updated_by_name: updatedTarget.updated_by_name
                        });
                        state.itemMap.set(String(updatedTarget.id), state.items[idx]);
                        renderList();
                    }

                    // Auto-scroll ke komentar baru
                    if ($el.detailScroll.length) {
                        $el.detailScroll.animate({
                            scrollTop: $el.detailScroll[0].scrollHeight
                        }, 220);
                    }
                }

                showToast('success', res.messages || 'Komentar berhasil ditambahkan.');
            })
            .fail(function (xhr) {
                showToast('error', extractErrorMessage(xhr, 'Gagal menambahkan komentar.'));
            })
            .always(function () {
                state.isSubmittingComment = false;
                $el.commentSubmit.prop('disabled', false).html(originalHtml);
            });
    }

    /* =========================================================================
       PANEL LIFECYCLE & DEEP-LINK
       ========================================================================= */

    let closeTransitionTimer = null;

    function cancelPendingDrawerClose() {
        if (closeTransitionTimer) {
            clearTimeout(closeTransitionTimer);
            closeTransitionTimer = null;
        }
        $panel.off('transitionend.tkDrawer');
    }

    function prefersReducedMotion() {
        return Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    function showPanelDrawer() {
        cancelPendingDrawerClose();
        $filterSide.addClass('is-tk-panel-open');
        $filterSide.scrollTop(0);
        $panel.prop('hidden', false);

        if (prefersReducedMotion()) {
            $panel.addClass('is-tk-visible');
            return;
        }

        // Force reflow so browser paints initial translateX(100%) before sliding in
        void $panel[0].offsetWidth;
        $panel.addClass('is-tk-visible');
    }

    function hidePanelDrawer(onHidden) {
        cancelPendingDrawerClose();
        const finalizeClose = function () {
            cancelPendingDrawerClose();
            if (state.isOpen) {
                return;
            }
            $panel.prop('hidden', true);
            $filterSide.removeClass('is-tk-panel-open');
            if (typeof onHidden === 'function') {
                onHidden();
            }
        };

        if (prefersReducedMotion() || $panel.prop('hidden')) {
            $panel.removeClass('is-tk-visible');
            finalizeClose();
            return;
        }

        $panel.on('transitionend.tkDrawer', function (e) {
            if (e.target === $panel[0] && e.originalEvent && e.originalEvent.propertyName === 'transform') {
                finalizeClose();
            }
        });
        closeTransitionTimer = setTimeout(finalizeClose, 320);
        $panel.removeClass('is-tk-visible');
    }

    function openPanel(skipListSwitch) {
        const proyekId = getProyekId();
        if (!proyekId) {
            showToast('warning', 'Pilih proyek aktif terlebih dahulu.');
            return false;
        }
        if (window.SIGAPP_TIKET_MASALAH_PANEL && window.SIGAPP_TIKET_MASALAH_PANEL.state && window.SIGAPP_TIKET_MASALAH_PANEL.state.isOpen) {
            if (window.SIGAPP_TIKET_MASALAH_PANEL.actions && typeof window.SIGAPP_TIKET_MASALAH_PANEL.actions.closePanel === 'function') {
                window.SIGAPP_TIKET_MASALAH_PANEL.actions.closePanel();
            }
        }
        state.isOpen = true;
        showPanelDrawer();
        ensureAllSelect2Initialized();
        updateCanvasPill();
        loadMeta(false);
        if (!skipListSwitch) {
            switchView('list', 'Target Kerja');
        }
        loadList();
        return true;
    }

    function closePanel() {
        confirmLeaveForm('close', function () {
            stopCanvasPickMode();
            clearCommentReply();
            state.isOpen = false;
            hidePanelDrawer(function () {
                switchView('list', 'Target Kerja');
                if (typeof hooks.onPanelClosed === 'function') {
                    hooks.onPanelClosed();
                }
            });
        });
    }

    function handleBackToList() {
        confirmLeaveForm('back', function () {
            clearCommentReply();
            if (typeof hooks.onBackToList === 'function') {
                hooks.onBackToList();
            }
            switchView('list', 'Target Kerja');
        });
    }

    function handleCancelForm() {
        confirmLeaveForm('back', function () {
            if (state.formMode === 'edit' && state.currentDetail && state.currentDetail.id) {
                renderDetailView(state.currentDetail);
                switchView('detail', state.currentDetail.nama_target || 'Detail Target Kerja');
                return;
            }
            if (typeof hooks.onBackToList === 'function') {
                hooks.onBackToList();
            }
            switchView('list', 'Target Kerja');
        });
    }

    window.openTargetKerjaFromDeepLink = function (targetKerjaId) {
        const id = parseInt(targetKerjaId, 10) || 0;
        if (id <= 0) {
            return;
        }
        if (state.deepLinkHandledId === id && state.isOpen && state.activeView === 'detail' && String(state.currentDetailId) === String(id)) {
            return;
        }
        state.deepLinkHandledId = id;

        if (window.SIGAPP_TIKET_MASALAH_PANEL && window.SIGAPP_TIKET_MASALAH_PANEL.state && window.SIGAPP_TIKET_MASALAH_PANEL.state.isOpen) {
            if (window.SIGAPP_TIKET_MASALAH_PANEL.actions && typeof window.SIGAPP_TIKET_MASALAH_PANEL.actions.closePanel === 'function') {
                window.SIGAPP_TIKET_MASALAH_PANEL.actions.closePanel();
            }
        }

        state.isOpen = true;
        showPanelDrawer();
        ensureAllSelect2Initialized();
        updateCanvasPill();

        if (getProyekId() > 0) {
            loadMeta(false);
            loadList();
        }
        openDetail(id, { focusOnCanvas: true });
    };

    function checkFallbackDeepLinkOnInit() {
        try {
            const params = new URLSearchParams(window.location.search);
            const targetId = parseInt(params.get('target_kerja'), 10) || 0;
            if (targetId <= 0) {
                return;
            }
            setTimeout(function () {
                if (state.deepLinkHandledId === targetId) {
                    return;
                }
                if (typeof window.handlePendingTargetKerjaDeepLink === 'function') {
                    window.handlePendingTargetKerjaDeepLink();
                }
                setTimeout(function () {
                    if (state.deepLinkHandledId !== targetId) {
                        window.openTargetKerjaFromDeepLink(targetId);
                    }
                }, 400);
            }, 600);
        } catch (e) {}
    }

    /* =========================================================================
       EVENT BINDINGS
       ========================================================================= */

    function bindEvents() {
        $btnOpen.on('click', function () {
            openPanel(false);
        });

        $el.btnClose.on('click', function () {
            closePanel();
        });

        $el.btnBack.on('click', function () {
            handleBackToList();
        });

        $el.btnCancelForm.on('click', function () {
            handleCancelForm();
        });

        $el.btnAdd.on('click', function () {
            openCreateForm();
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
            openDetail(item || id);
        });

        $el.listContainer.on('keydown', '.tk-card', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                if ($(e.target).closest('button').length) return;
                e.preventDefault();
                const id = String($(this).data('id') || '');
                const item = state.itemMap.get(id);
                openDetail(item || id);
            }
        });

        // Form events: Canvas pick, Select2 kavling sync, Chip remove, Urgensi color highlight
        $el.btnPickCanvas.on('click', function () {
            if (window.targetKerjaCanvasPickMode) {
                stopCanvasPickMode();
            } else {
                startCanvasPickMode();
            }
        });

        $el.btnFinishPickCanvas.on('click', function () {
            stopCanvasPickMode();
        });

        $el.formKavlingSelect.on('change', function () {
            if (state.isProgrammaticSync) return;
            renderFormKavlingChips();
            if (window.targetKerjaCanvasPickMode) {
                window.renderTargetKerjaCanvasHighlights();
            }
        });

        $el.formUrgensi.on('change', function () {
            if (window.targetKerjaCanvasPickMode) {
                window.renderTargetKerjaCanvasHighlights();
            }
        });

        $el.formKavlingChips.on('click', '.tk-chip-remove', function () {
            const removeId = String($(this).data('kavling-id') || '');
            if (!removeId) return;
            const nextIds = getSelectedKavlingIds().filter(function (id) {
                return id !== removeId;
            });
            setSelectValues($el.formKavlingSelect, nextIds);
            renderFormKavlingChips();
            if (window.targetKerjaCanvasPickMode) {
                window.renderTargetKerjaCanvasHighlights();
            }
        });

        $el.form.on('submit', function (e) {
            e.preventDefault();
            if (typeof hooks.onFormSubmit === 'function') {
                hooks.onFormSubmit(e);
            } else {
                submitForm();
            }
        });

        // Detail events: Edit, Quick Status, Canvas Toggle, Focus All, Focus Single Kavling
        $el.detailBtnEdit.on('click', function () {
            openEditForm(state.currentDetail);
        });

        $el.detailStatusActions.on('click', '.tk-status-quick-btn', function () {
            const nextStatus = String($(this).data('next-status') || '');
            if (nextStatus) {
                promptQuickStatusChange(nextStatus);
            }
        });

        $el.detailBody.on('click', '#tk-detail-canvas-toggle', function () {
            toggleCanvasOverlay($(this).data('id'));
        });

        $el.detailBody.on('click', '#tk-detail-focus-all-btn', function () {
            focusTargetKavlings($(this).data('id'));
        });

        $el.detailBody.on('click', '.tk-detail-kavling-chip', function () {
            focusSingleKavling($(this).data('kavling-id'));
        });

        // Comment events: Reply, Cancel Reply, Submit
        $el.detailComments.on('click', '.tk-comment-reply-btn', function () {
            setCommentReply($(this).data('comment-id'), $(this).data('author'));
        });

        $el.commentReplyCancel.on('click', function () {
            clearCommentReply();
        });

        $el.commentForm.on('submit', function (e) {
            e.preventDefault();
            if (typeof hooks.onCommentSubmit === 'function') {
                hooks.onCommentSubmit(e);
            } else {
                submitComment();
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
            getStatusLabel: getStatusLabel,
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
            focusTargetKavlings: focusTargetKavlings,
            focusSingleKavling: focusSingleKavling,
            openCreateForm: openCreateForm,
            openEditForm: openEditForm,
            openDetail: openDetail,
            startCanvasPickMode: startCanvasPickMode,
            stopCanvasPickMode: stopCanvasPickMode,
            isFormDirty: isFormDirty,
            submitForm: submitForm,
            submitComment: submitComment,
            promptQuickStatusChange: promptQuickStatusChange
        }
    };

    $(function () {
        ensureAllSelect2Initialized();
        bindEvents();
        loadActiveBadgeCount();
        checkFallbackDeepLinkOnInit();
    });
})(window, document, window.jQuery);

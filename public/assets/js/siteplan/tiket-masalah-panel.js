/**
 * Modul Siteplan: Side Panel Tiket Masalah (List 4 Tab + Lazy Load + Pilih Lokasi Kavling/Others/Manual)
 * Namespace: window.SIGAPP_TIKET_MASALAH_PANEL
 */
(function (window, document, $) {
    'use strict';

    if (!$) {
        return;
    }

    const $filterSide = $('#filter-side');
    const $panel = $('#tiket-masalah-panel');
    if (!$panel.length || !$filterSide.length) {
        return;
    }

    const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const ALLOWED_OTHERS_TYPES = new Set(['jalan', 'fasos', 'fasum']);
    const PRIORITAS_LABELS = {
        urgent: 'Urgent',
        medium: 'Medium',
        normal: 'Normal',
        low: 'Low',
        laporan: 'Laporan'
    };
    const STATUS_LABELS = {
        draft: 'Draft',
        dibuat: 'Dibuat',
        dalam_proses: 'Dalam Proses',
        hold: 'Hold',
        selesai: 'Selesai',
        batal: 'Batal'
    };

    const state = {
        isOpen: false,
        activeView: 'list',
        activeStatus: 'active',
        searchQuery: '',
        filterPrioritas: '',
        page: 1,
        perPage: 15,
        total: 0,
        totalPages: 0,
        hasMore: false,
        counts: {
            aktif: 0,
            selesai: 0,
            batal: 0,
            semua: 0
        },
        items: [],
        itemMap: new Map(),
        focusedTicketKey: null,
        isLoading: false,
        isLoadingMore: false,
        listRequestSeq: 0,
        searchTimer: null,
        metaLoadedForProyek: 0,
        isLoadingMeta: false,
        metaPromise: null,
        meta: {
            kavlings: [],
            others: [],
            permissions: {},
            prioritas_options: [],
            status_options: []
        },
        kavlingMap: new Map(),
        othersMap: new Map(),
        pickRefType: 'kavling',
        pickOthersTipe: '',
        isCanvasPickActive: false,
        isProgrammaticPickSync: false
    };

    const $el = {
        btnBack: $('#tm-panel-btn-back'),
        btnClose: $('#tm-panel-btn-close'),
        panelTitle: $('#tm-panel-title'),
        viewList: $('#tm-panel-view-list'),
        viewPick: $('#tm-panel-view-pick'),
        btnAdd: $('#tm-panel-btn-add'),
        btnRefresh: $('#tm-panel-btn-refresh'),
        tabBtns: $panel.find('.tm-panel-tab-btn'),
        countAktif: $('#tm-panel-count-aktif'),
        countSelesai: $('#tm-panel-count-selesai'),
        countBatal: $('#tm-panel-count-batal'),
        countSemua: $('#tm-panel-count-semua'),
        searchInput: $('#tm-panel-search-input'),
        searchClear: $('#tm-panel-search-clear'),
        filterPrioritas: $('#tm-panel-filter-prioritas'),
        totalInfo: $('#tm-panel-total-info'),
        listContainer: $('#tm-panel-list-container'),
        listItems: $('#tm-panel-list-items'),
        loadMoreWrap: $('#tm-panel-load-more-wrap'),
        btnLoadMore: $('#tm-panel-btn-load-more'),
        scrollSentinel: $('#tm-panel-scroll-sentinel'),
        refTypeBtns: $panel.find('.tm-panel-ref-type-btn'),
        othersFilterWrap: $('#tm-pick-others-filter-wrap'),
        othersTipeSelect: $('#tm-pick-others-tipe'),
        pickItemLabel: $('#tm-pick-item-label'),
        pickItemSelect: $('#tm-pick-item-select'),
        pickBtnCanvas: $('#tm-pick-btn-canvas'),
        pickCanvasBanner: $('#tm-pick-canvas-banner'),
        pickPreviewBox: $('#tm-pick-preview-box'),
        pickBtnConfirm: $('#tm-pick-btn-confirm'),
        pickBtnManual: $('#tm-pick-btn-manual'),
        pickBtnCancel: $('#tm-pick-btn-cancel')
    };

    let closeTransitionTimer = null;
    let intersectionObserver = null;

    function apiUrl(path) {
        const base = typeof base_url !== 'undefined' ? String(base_url || '') : '';
        return base.replace(/\/+$/, '') + '/' + String(path || '').replace(/^\/+/, '');
    }

    const endpoints = {
        meta: apiUrl('api/tiket-masalah/meta'),
        datatable: apiUrl('api/tiket-masalah/datatable')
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

    function escHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function stripHtml(html) {
        if (!html) return '';
        const div = document.createElement('div');
        div.innerHTML = String(html);
        return (div.textContent || div.innerText || '').replace(/\s+/g, ' ').trim();
    }

    function formatDateId(dateStr) {
        if (!dateStr) return '-';
        const match = String(dateStr).trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
        let d = null;
        if (match) {
            d = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
        } else {
            const parsed = new Date(dateStr);
            if (!Number.isNaN(parsed.getTime())) {
                d = parsed;
            }
        }
        if (!d) return '-';
        const day = String(d.getDate()).padStart(2, '0');
        const month = MONTHS_SHORT[d.getMonth()] || '';
        return day + ' ' + month + ' ' + d.getFullYear();
    }

    function showToast(icon, title, timer) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon || 'info',
                title: title || '',
                showConfirmButton: false,
                timer: timer || 2800,
                timerProgressBar: true
            });
            return;
        }
        if (typeof toastr !== 'undefined' && typeof toastr[icon || 'info'] === 'function') {
            toastr[icon || 'info'](title || '');
        }
    }

    function isMobileViewport() {
        return Boolean(window.matchMedia && window.matchMedia('(max-width: 767.98px)').matches);
    }

    function prefersReducedMotion() {
        return Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    function ensureMobileFilterSheetOpen() {
        if (!isMobileViewport()) {
            return;
        }
        if ($('body').hasClass('sigapp-mobile-bottom-nav-ready')) {
            const $sheet = $('#sigapp-mobile-filter-sheet');
            if (!$sheet.hasClass('is-active') && window.SIGAPPMobileBottomNav && typeof window.SIGAPPMobileBottomNav.open === 'function') {
                window.SIGAPPMobileBottomNav.open('filter');
            }
        }
    }

    function closeMobileFilterSheetIfActive() {
        if (!isMobileViewport()) {
            return;
        }
        if ($('body').hasClass('sigapp-mobile-bottom-nav-ready') && $('#sigapp-mobile-filter-sheet').hasClass('is-active')) {
            if (window.SIGAPPMobileBottomNav && typeof window.SIGAPPMobileBottomNav.close === 'function') {
                window.SIGAPPMobileBottomNav.close(false);
            }
        }
    }

    function cancelPendingDrawerClose() {
        if (closeTransitionTimer) {
            clearTimeout(closeTransitionTimer);
            closeTransitionTimer = null;
        }
        $panel.off('transitionend.tmDrawer');
    }

    function showPanelDrawer() {
        cancelPendingDrawerClose();
        ensureMobileFilterSheetOpen();
        $filterSide.addClass('is-tm-panel-open');
        $filterSide.scrollTop(0);
        $panel.prop('hidden', false);

        if (prefersReducedMotion()) {
            $panel.addClass('is-tm-visible');
            return;
        }

        void $panel[0].offsetWidth;
        $panel.addClass('is-tm-visible');
    }

    function hidePanelDrawer(onHidden) {
        cancelPendingDrawerClose();
        const finalizeClose = function () {
            cancelPendingDrawerClose();
            if (state.isOpen) {
                return;
            }
            $panel.prop('hidden', true);
            $filterSide.removeClass('is-tm-panel-open');
            if (typeof onHidden === 'function') {
                onHidden();
            }
        };

        if (prefersReducedMotion() || $panel.prop('hidden')) {
            $panel.removeClass('is-tm-visible');
            finalizeClose();
            return;
        }

        $panel.on('transitionend.tmDrawer', function (e) {
            if (e.target === $panel[0] && e.originalEvent && e.originalEvent.propertyName === 'transform') {
                finalizeClose();
            }
        });
        closeTransitionTimer = setTimeout(finalizeClose, 320);
        $panel.removeClass('is-tm-visible');
    }

    function switchView(viewName) {
        const nextView = viewName === 'pick' ? 'pick' : 'list';
        state.activeView = nextView;

        $el.viewList.prop('hidden', nextView !== 'list');
        $el.viewPick.prop('hidden', nextView !== 'pick');
        $el.btnBack.prop('hidden', nextView === 'list');
        $el.panelTitle.text(nextView === 'pick' ? 'Tambah Tiket Masalah' : 'Tiket Masalah');

        if (nextView === 'pick') {
            ensurePickSelect2Initialized();
            loadMeta(false).always(function () {
                populatePickItemOptions();
            });
        } else {
            stopCanvasPickMode();
        }
    }

    function updateTabCounts(counts) {
        const c = counts || {};
        state.counts = {
            aktif: parseInt(c.aktif, 10) || 0,
            selesai: parseInt(c.selesai, 10) || 0,
            batal: parseInt(c.batal, 10) || 0,
            semua: parseInt(c.semua, 10) || 0
        };
        $el.countAktif.text(state.counts.aktif);
        $el.countSelesai.text(state.counts.selesai);
        $el.countBatal.text(state.counts.batal);
        $el.countSemua.text(state.counts.semua);
    }

    function updateTotalInfo() {
        const total = Math.max(0, parseInt(state.total, 10) || 0);
        $el.totalInfo.text(total + ' tiket');
    }

    function updateLoadMoreVisibility() {
        const showWrap = state.hasMore && state.items.length > 0;
        $el.loadMoreWrap.prop('hidden', !showWrap);
        $el.btnLoadMore.prop('disabled', state.isLoadingMore);
        if (state.isLoadingMore) {
            $el.btnLoadMore.html('<span class="spinner-border spinner-border-sm mr-50" role="status" aria-hidden="true"></span><span>Memuat...</span>');
        } else {
            $el.btnLoadMore.html('<i class="fas fa-chevron-down mr-50"></i><span>Muat Lebih Banyak</span>');
        }
    }

    function setLoadingListUi(isLoading, isAppend) {
        $el.btnRefresh.toggleClass('is-spinning', Boolean(isLoading));
        if (!isAppend && isLoading && state.items.length === 0) {
            $el.listItems.html(
                '<div class="tm-panel-skeleton-card"></div>' +
                '<div class="tm-panel-skeleton-card"></div>' +
                '<div class="tm-panel-skeleton-card"></div>'
            );
            $el.loadMoreWrap.prop('hidden', true);
        }
    }

    function getLocationNode(refType, refId) {
        const cleanType = String(refType || '').trim();
        const cleanId = parseInt(refId, 10) || 0;
        if (!cleanType || cleanId <= 0) {
            return null;
        }
        if (typeof window.findSiteplanLocationNode === 'function') {
            return window.findSiteplanLocationNode(cleanType, cleanId);
        }
        return null;
    }

    function focusTicketLocation(refType, refId, cardEl) {
        const node = getLocationNode(refType, refId);
        if (!node || typeof window.focusSiteplanLocation !== 'function') {
            showToast('info', 'Lokasi ini belum tampil di kanvas (cek cluster/filter aktif).');
            return false;
        }

        const focused = window.focusSiteplanLocation(node);
        if (focused) {
            state.focusedTicketKey = String(refType) + ':' + String(refId);
            $el.listItems.find('.tm-panel-card').removeClass('is-focused-card');
            if (cardEl) {
                $(cardEl).addClass('is-focused-card');
            }
            if (isMobileViewport()) {
                closeMobileFilterSheetIfActive();
            }
        } else {
            showToast('info', 'Lokasi ini belum dapat difokuskan di kanvas.');
        }
        return Boolean(focused);
    }

    function buildTicketCardHtml(item) {
        const id = parseInt(item && item.id, 10) || 0;
        const refType = String((item && item.ref_type) || 'kavling');
        const refId = parseInt(item && item.ref_id, 10) || 0;
        const prioKey = String((item && item.prioritas) || 'normal').toLowerCase();
        const prioLabel = PRIORITAS_LABELS[prioKey] || prioKey.toUpperCase();
        const statusKey = String((item && item.status) || 'dibuat').toLowerCase();
        const statusLabel = STATUS_LABELS[statusKey] || statusKey.replace(/_/g, ' ');

        const refLabel = refType === 'others'
            ? (item && item.others_tipe ? String(item.others_tipe).toUpperCase() : 'OTHERS')
            : 'KAVLING';
        const refPillClass = refType === 'others' ? 'tm-panel-ref-pill is-others' : 'tm-panel-ref-pill';

        const lokasiText = String((item && item.lokasi) || '').trim()
            || [item && item.nama_jalan, item && item.no_kavling].filter(Boolean).join(' - ')
            || 'Lokasi #' + refId;
        const clusterName = String((item && item.nama_cluster) || '').trim();
        const descText = stripHtml(item && item.keterangan) || '-';
        const tglText = formatDateId(item && (item.tanggal_masalah || item.created_at));
        const picName = String((item && item.pic_username) || '-');
        const fotoCount = Array.isArray(item && item.foto_urls) ? item.foto_urls.length : 0;

        const hasNode = Boolean(getLocationNode(refType, refId));
        const isFocused = state.focusedTicketKey === (refType + ':' + refId);
        const focusBtnClass = hasNode ? 'tm-panel-focus-btn' : 'tm-panel-focus-btn is-off-canvas';
        const focusBtnLabel = hasNode ? 'Fokus Kanvas' : 'Di Luar Filter Kanvas';

        return '' +
            '<article class="tm-panel-card prio-' + escHtml(prioKey) + (isFocused ? ' is-focused-card' : '') + '" ' +
            'tabindex="0" role="button" data-id="' + id + '" data-ref-type="' + escHtml(refType) + '" data-ref-id="' + refId + '" ' +
            'aria-label="Tiket #' + id + ' ' + escHtml(lokasiText) + '">' +
                '<div class="tm-panel-card-head">' +
                    '<div class="tm-panel-card-id-group">' +
                        '<span class="tm-panel-tkt-id">#TKT-' + id + '</span>' +
                        '<span class="tm-panel-prio-badge is-' + escHtml(prioKey) + '">' + escHtml(prioLabel) + '</span>' +
                    '</div>' +
                    '<span class="tm-panel-status-badge is-' + escHtml(statusKey) + '">' + escHtml(statusLabel) + '</span>' +
                '</div>' +
                '<div class="tm-panel-card-location">' +
                    '<span class="' + refPillClass + '">' + escHtml(refLabel) + '</span>' +
                    '<div class="tm-panel-loc-text">' +
                        '<span>' + escHtml(lokasiText) + '</span>' +
                        (clusterName ? '<span class="tm-panel-loc-cluster">' + escHtml(clusterName) + '</span>' : '') +
                    '</div>' +
                '</div>' +
                '<div class="tm-panel-card-desc">' + escHtml(descText) + '</div>' +
                '<div class="tm-panel-card-meta">' +
                    '<span class="tm-panel-meta-item"><i class="far fa-calendar-alt" aria-hidden="true"></i>' + escHtml(tglText) + '</span>' +
                    '<span class="tm-panel-meta-item"><i class="far fa-user" aria-hidden="true"></i>' + escHtml(picName) + '</span>' +
                    (fotoCount > 0 ? '<span class="tm-panel-meta-item"><i class="fas fa-camera" aria-hidden="true"></i>' + fotoCount + '</span>' : '') +
                '</div>' +
                '<div class="tm-panel-card-actions">' +
                    '<button type="button" class="' + focusBtnClass + '" data-ref-type="' + escHtml(refType) + '" data-ref-id="' + refId + '" title="Fokuskan lokasi di kanvas">' +
                        '<i class="fas fa-crosshairs" aria-hidden="true"></i>' +
                        '<span>' + escHtml(focusBtnLabel) + '</span>' +
                    '</button>' +
                    '<button type="button" class="tm-panel-detail-btn" data-id="' + id + '" data-ref-type="' + escHtml(refType) + '" data-ref-id="' + refId + '" title="Buka detail tiket">' +
                        '<span>Detail</span>' +
                        '<i class="fas fa-chevron-right" aria-hidden="true"></i>' +
                    '</button>' +
                '</div>' +
            '</article>';
    }

    function renderEmptyState() {
        const hasFilter = state.searchQuery.trim() !== '' || state.filterPrioritas !== '';
        const title = hasFilter ? 'Tiket tidak ditemukan' : 'Belum ada tiket masalah';
        const desc = hasFilter
            ? 'Coba ubah kata kunci pencarian atau filter prioritas.'
            : 'Klik "+ Tambah Tiket Masalah" untuk membuat laporan baru.';
        $el.listItems.html(
            '<div class="tm-panel-empty-state">' +
                '<i class="fas fa-clipboard-check tm-panel-empty-icon" aria-hidden="true"></i>' +
                '<p class="tm-panel-empty-title mb-25">' + escHtml(title) + '</p>' +
                '<p class="tm-panel-empty-desc mb-0">' + escHtml(desc) + '</p>' +
            '</div>'
        );
    }

    function renderListItems(items, append) {
        if (!append) {
            state.items = [];
            state.itemMap.clear();
            $el.listItems.empty();
        }

        if (Array.isArray(items) && items.length > 0) {
            const htmlParts = [];
            items.forEach(function (item) {
                if (!item || !item.id) return;
                const key = String(item.id);
                if (!state.itemMap.has(key)) {
                    state.items.push(item);
                    state.itemMap.set(key, item);
                    htmlParts.push(buildTicketCardHtml(item));
                }
            });
            if (htmlParts.length > 0) {
                $el.listItems.append(htmlParts.join(''));
            }
        }

        if (state.items.length === 0) {
            renderEmptyState();
        }
    }

    function loadList(options) {
        const opts = options || {};
        const append = Boolean(opts.append);
        const proyekId = getProyekId();
        if (!proyekId) {
            state.items = [];
            state.itemMap.clear();
            state.total = 0;
            state.hasMore = false;
            updateTabCounts({ aktif: 0, selesai: 0, batal: 0, semua: 0 });
            updateTotalInfo();
            updateLoadMoreVisibility();
            renderEmptyState();
            return $.Deferred().resolve().promise();
        }

        if (append) {
            if (state.isLoading || state.isLoadingMore || !state.hasMore) {
                return $.Deferred().resolve().promise();
            }
            state.isLoadingMore = true;
        } else {
            state.isLoading = true;
            state.isLoadingMore = false;
            state.page = 1;
            state.hasMore = false;
        }

        const nextPage = append ? (state.page + 1) : 1;
        const reqSeq = append ? state.listRequestSeq : ++state.listRequestSeq;

        setLoadingListUi(true, append);
        updateLoadMoreVisibility();

        const params = {
            format: 'raw',
            page: nextPage,
            per_page: state.perPage,
            filter_proyek: proyekId,
            filter_status: state.activeStatus,
            search: state.searchQuery.trim(),
            filter_prioritas: state.filterPrioritas
        };

        return ajaxGet(endpoints.datatable, params)
            .done(function (res) {
                if (reqSeq !== state.listRequestSeq) {
                    return;
                }
                if (!res || !res.success || !res.data) {
                    if (!append) {
                        renderEmptyState();
                    }
                    return;
                }

                const payload = res.data;
                const rows = Array.isArray(payload.items) ? payload.items : [];
                const meta = payload.meta || {};
                const summary = payload.summary || {};

                state.page = parseInt(meta.page, 10) || nextPage;
                state.total = parseInt(meta.total, 10) || 0;
                state.totalPages = parseInt(meta.total_pages, 10) || 0;
                state.hasMore = Boolean(meta.has_more);

                if (summary.status_counts) {
                    updateTabCounts(summary.status_counts);
                }
                updateTotalInfo();
                renderListItems(rows, append);
                updateLoadMoreVisibility();
            })
            .fail(function () {
                if (reqSeq !== state.listRequestSeq) {
                    return;
                }
                if (!append && state.items.length === 0) {
                    $el.listItems.html(
                        '<div class="tm-panel-empty-state">' +
                            '<i class="fas fa-exclamation-circle tm-panel-empty-icon text-danger" aria-hidden="true"></i>' +
                            '<p class="tm-panel-empty-title mb-25">Gagal memuat data</p>' +
                            '<p class="tm-panel-empty-desc mb-0">Silakan klik tombol refresh untuk mencoba lagi.</p>' +
                        '</div>'
                    );
                } else {
                    showToast('error', 'Gagal memuat daftar tiket masalah.');
                }
            })
            .always(function () {
                if (reqSeq === state.listRequestSeq) {
                    state.isLoading = false;
                    state.isLoadingMore = false;
                    setLoadingListUi(false, append);
                    updateLoadMoreVisibility();
                }
            });
    }

    function loadMeta(force) {
        const proyekId = getProyekId();
        if (!proyekId) {
            return $.Deferred().resolve(state.meta).promise();
        }
        if (!force && state.metaLoadedForProyek === proyekId && !state.isLoadingMeta) {
            return $.Deferred().resolve(state.meta).promise();
        }
        if (state.isLoadingMeta && state.metaPromise && !force) {
            return state.metaPromise;
        }

        state.isLoadingMeta = true;
        state.metaPromise = ajaxGet(endpoints.meta, { filter_proyek: proyekId })
            .done(function (res) {
                if (res && res.success && res.data) {
                    const data = res.data;
                    state.meta = {
                        kavlings: Array.isArray(data.kavlings) ? data.kavlings : [],
                        others: Array.isArray(data.others) ? data.others : [],
                        permissions: data.permissions || {},
                        prioritas_options: Array.isArray(data.prioritas_options) ? data.prioritas_options : [],
                        status_options: Array.isArray(data.status_options) ? data.status_options : []
                    };
                    state.metaLoadedForProyek = proyekId;

                    state.kavlingMap.clear();
                    state.meta.kavlings.forEach(function (k) {
                        if (k && k.id_kavling) {
                            state.kavlingMap.set(String(k.id_kavling), k);
                        }
                    });

                    state.othersMap.clear();
                    state.meta.others.forEach(function (o) {
                        if (o && o.id) {
                            state.othersMap.set(String(o.id), o);
                        }
                    });
                }
            })
            .always(function () {
                state.isLoadingMeta = false;
            });

        return state.metaPromise;
    }

    function ensurePickSelect2Initialized() {
        if (!$.fn.select2 || !$el.pickItemSelect.length) {
            return;
        }
        if ($el.pickItemSelect.hasClass('select2-hidden-accessible')) {
            return;
        }
        $el.pickItemSelect.select2({
            dropdownParent: $panel,
            width: '100%',
            placeholder: 'Cari dan pilih lokasi...',
            allowClear: true
        });
    }

    function formatKavlingOptionLabel(k) {
        const parts = [];
        if (k.nama_cluster) parts.push(k.nama_cluster);
        if (k.nama_jalan) parts.push(k.nama_jalan);
        const nomor = k.no_kavling ? ('No. ' + k.no_kavling) : ('Kavling #' + k.id_kavling);
        parts.push(nomor);
        const tipe = k.tipe_rumah || k.tipe_unit || '';
        return parts.join(' - ') + (tipe ? ' (Tipe ' + tipe + ')' : '');
    }

    function formatOthersOptionLabel(o) {
        const tipe = o.tipe ? String(o.tipe).toUpperCase() : 'OTHERS';
        const nama = o.nama || ('Area #' + o.id);
        const locParts = [o.nama_cluster, o.nama_jalan].filter(Boolean);
        return '[' + tipe + '] ' + nama + (locParts.length ? ' — ' + locParts.join(' / ') : '');
    }

    function populatePickItemOptions() {
        const refType = state.pickRefType;
        const isOthers = refType === 'others';

        $el.othersFilterWrap.prop('hidden', !isOthers);
        $el.pickItemLabel.text(isOthers ? 'Pilih Area Others (Jalan / Fasos / Fasum)' : 'Pilih Kavling');

        let optionsHtml = '<option value=""></option>';
        if (!isOthers) {
            state.meta.kavlings.forEach(function (k) {
                if (!k || !k.id_kavling) return;
                optionsHtml += '<option value="' + escHtml(k.id_kavling) + '">' + escHtml(formatKavlingOptionLabel(k)) + '</option>';
            });
        } else {
            const tipeFilter = String(state.pickOthersTipe || '').toLowerCase();
            state.meta.others.forEach(function (o) {
                if (!o || !o.id) return;
                const tipe = String(o.tipe || '').toLowerCase();
                if (!ALLOWED_OTHERS_TYPES.has(tipe)) {
                    return;
                }
                if (tipeFilter && tipe !== tipeFilter) {
                    return;
                }
                optionsHtml += '<option value="' + escHtml(o.id) + '">' + escHtml(formatOthersOptionLabel(o)) + '</option>';
            });
        }

        $el.pickItemSelect.html(optionsHtml).val('').trigger('change');
        updatePickSelectionPreview('');
    }

    function updatePickSelectionPreview(selectedId) {
        const cleanId = String(selectedId || '').trim();
        if (!cleanId) {
            $el.pickBtnConfirm.prop('disabled', true);
            $el.pickPreviewBox.prop('hidden', true).empty();
            return;
        }

        const refType = state.pickRefType;
        const item = refType === 'others'
            ? state.othersMap.get(cleanId)
            : state.kavlingMap.get(cleanId);

        if (!item) {
            $el.pickBtnConfirm.prop('disabled', true);
            $el.pickPreviewBox.prop('hidden', true).empty();
            return;
        }

        const title = refType === 'others' ? formatOthersOptionLabel(item) : formatKavlingOptionLabel(item);
        const onCanvas = Boolean(getLocationNode(refType, cleanId));
        const canvasHint = onCanvas
            ? '<span class="d-block mt-25"><i class="fas fa-check-circle text-success mr-25"></i>Lokasi tersedia di kanvas aktif.</span>'
            : '<span class="d-block mt-25 text-muted"><i class="fas fa-info-circle mr-25"></i>Lokasi tidak tampil di kanvas saat ini, tetap dapat dibuat tiket.</span>';

        $el.pickPreviewBox
            .html('<strong>Terpilih:</strong> ' + escHtml(title) + canvasHint)
            .prop('hidden', false);
        $el.pickBtnConfirm.prop('disabled', false);
    }

    function setActivePickRefTypeUi(refType) {
        const nextType = refType === 'others' ? 'others' : 'kavling';
        state.pickRefType = nextType;
        $el.refTypeBtns.each(function () {
            const $btn = $(this);
            const isMatch = String($btn.data('ref-type') || 'kavling') === nextType;
            $btn.toggleClass('is-active', isMatch).attr('aria-pressed', isMatch ? 'true' : 'false');
        });
    }

    function startCanvasPickMode() {
        if (!state.isOpen || state.activeView !== 'pick') {
            return;
        }
        if (typeof window.isTargetSetModeActive === 'function' && window.isTargetSetModeActive()
            && typeof window.exitTargetSetMode === 'function') {
            window.exitTargetSetMode();
        }
        if (typeof window.isRequestKavlingCanvasPickActive === 'function' && window.isRequestKavlingCanvasPickActive()
            && typeof window.cancelRequestKavlingCanvasPick === 'function') {
            window.cancelRequestKavlingCanvasPick();
        }
        if (typeof window.isTargetKerjaCanvasPickActive === 'function' && window.isTargetKerjaCanvasPickActive()
            && typeof window.cancelTargetKerjaCanvasPick === 'function') {
            window.cancelTargetKerjaCanvasPick();
        }

        state.isCanvasPickActive = true;
        $el.pickBtnCanvas
            .removeClass('btn-outline-primary')
            .addClass('btn-primary is-active')
            .attr('aria-pressed', 'true')
            .find('span').text('Selesai Pilih di Kanvas');
        $el.pickCanvasBanner.prop('hidden', false);

        if (isMobileViewport()) {
            closeMobileFilterSheetIfActive();
            showToast('info', 'Klik langsung Kavling atau Others di kanvas.');
        }
    }

    function stopCanvasPickMode() {
        state.isCanvasPickActive = false;
        if ($el.pickBtnCanvas.length) {
            $el.pickBtnCanvas
                .removeClass('btn-primary is-active')
                .addClass('btn-outline-primary')
                .attr('aria-pressed', 'false')
                .find('span').text('Pilih Langsung di Kanvas');
        }
        if ($el.pickCanvasBanner.length) {
            $el.pickCanvasBanner.prop('hidden', true);
        }
    }

    function ensureCanvasPickedItemInSelect(refType, cleanId, shapeData) {
        const data = shapeData || {};
        if (refType === 'others') {
            let item = state.othersMap.get(cleanId);
            if (!item) {
                item = {
                    id: cleanId,
                    nama: data.nama || ('Area #' + cleanId),
                    tipe: String(data.tipe || 'fasum').toLowerCase(),
                    nama_jalan: data.nama_jalan || '',
                    nama_cluster: data.nama_cluster || ''
                };
                state.othersMap.set(cleanId, item);
            }
            if (!$el.pickItemSelect.find('option[value="' + cleanId + '"]').length) {
                $el.pickItemSelect.append(
                    '<option value="' + escHtml(cleanId) + '">' + escHtml(formatOthersOptionLabel(item)) + '</option>'
                );
            }
            return item;
        }

        let kav = state.kavlingMap.get(cleanId);
        if (!kav) {
            kav = {
                id_kavling: cleanId,
                no_kavling: data.no_kavling || ('#' + cleanId),
                nama_jalan: data.nama_jalan || '',
                nama_cluster: data.nama_cluster || '',
                tipe_rumah: data.tipe_rumah || ''
            };
            state.kavlingMap.set(cleanId, kav);
        }
        if (!$el.pickItemSelect.find('option[value="' + cleanId + '"]').length) {
            $el.pickItemSelect.append(
                '<option value="' + escHtml(cleanId) + '">' + escHtml(formatKavlingOptionLabel(kav)) + '</option>'
            );
        }
        return kav;
    }

    function selectAndFocusLocationOnCanvas(refType, refId, shouldFocus) {
        const cleanId = String(refId || '').trim();
        if (!cleanId) {
            return null;
        }
        if (typeof window.selectSiteplanLocation === 'function') {
            return window.selectSiteplanLocation(refType, cleanId, { focus: Boolean(shouldFocus) });
        }
        const node = getLocationNode(refType, cleanId);
        if (shouldFocus && node && typeof window.focusSiteplanLocation === 'function') {
            window.focusSiteplanLocation(node);
        }
        return node;
    }

    window.isTiketMasalahCanvasPickActive = function () {
        return Boolean(state.isOpen && state.activeView === 'pick' && state.isCanvasPickActive);
    };

    window.cancelTiketMasalahCanvasPick = function () {
        stopCanvasPickMode();
    };

    window.handleTiketMasalahCanvasClick = function (sh, id) {
        if (!window.isTiketMasalahCanvasPickActive()) {
            return;
        }
        const rawShapeId = sh && sh.id ? String(sh.id) : '';
        const shapeData = sh && sh.data ? sh.data : {};
        const isOthers = rawShapeId.indexOf('others') === 0 || (shapeData.tipe && shapeData.tipe !== 'kavling');
        const refType = isOthers ? 'others' : 'kavling';
        const cleanId = isOthers
            ? String(shapeData.id || rawShapeId.replace(/^others/, '')).trim()
            : String(id || rawShapeId.replace(/^kav/, '')).trim();

        if (!cleanId || !/^\d+$/.test(cleanId)) {
            showToast('warning', 'Shape yang dipilih tidak memiliki ID lokasi yang valid.');
            return;
        }

        state.isProgrammaticPickSync = true;
        try {
            if (isOthers) {
                state.pickOthersTipe = '';
                $el.othersTipeSelect.val('');
            }
            if (state.pickRefType !== refType) {
                setActivePickRefTypeUi(refType);
                populatePickItemOptions();
            }
            ensureCanvasPickedItemInSelect(refType, cleanId, shapeData);
            $el.pickItemSelect.val(cleanId).trigger('change');
        } finally {
            state.isProgrammaticPickSync = false;
        }

        updatePickSelectionPreview(cleanId);
        selectAndFocusLocationOnCanvas(refType, cleanId, false);

        if (isMobileViewport()) {
            stopCanvasPickMode();
            ensureMobileFilterSheetOpen();
        }
    };

    function openPanel() {
        const proyekId = getProyekId();
        if (!proyekId) {
            showToast('warning', 'Pilih proyek aktif terlebih dahulu.');
            return false;
        }

        if (window.SIGAPP_TARGET_KERJA && window.SIGAPP_TARGET_KERJA.state && window.SIGAPP_TARGET_KERJA.state.isOpen) {
            const tkActions = window.SIGAPP_TARGET_KERJA.actions || {};
            if (typeof tkActions.isFormDirty === 'function' && tkActions.isFormDirty()) {
                if (typeof tkActions.closePanel === 'function') {
                    tkActions.closePanel();
                }
                return false;
            }
            if (typeof tkActions.closePanel === 'function') {
                tkActions.closePanel();
            }
        }

        state.isOpen = true;
        showPanelDrawer();
        switchView('list');
        loadMeta(false);
        loadList({ append: false });
        return true;
    }

    function closePanel() {
        stopCanvasPickMode();
        state.isOpen = false;
        hidePanelDrawer(function () {
            switchView('list');
        });
    }

    function togglePanel() {
        if (state.isOpen) {
            closePanel();
        } else {
            openPanel();
        }
    }

    function refresh(options) {
        const opts = options || {};
        if (opts.invalidateMeta) {
            state.metaLoadedForProyek = 0;
        }
        if (state.isOpen) {
            loadList({ append: false });
            if (state.activeView === 'pick') {
                loadMeta(true).always(function () {
                    populatePickItemOptions();
                });
            }
        }
    }

    function setupIntersectionObserver() {
        if (typeof IntersectionObserver === 'undefined' || !$el.scrollSentinel.length || !$el.listContainer.length) {
            return;
        }
        intersectionObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting && state.isOpen && state.activeView === 'list' && state.hasMore && !state.isLoading && !state.isLoadingMore) {
                    loadList({ append: true });
                }
            });
        }, {
            root: $el.listContainer[0],
            rootMargin: '80px 0px',
            threshold: 0.01
        });
        intersectionObserver.observe($el.scrollSentinel[0]);
    }

    function bindEvents() {
        $el.btnClose.on('click', function () {
            closePanel();
        });

        $el.btnBack.on('click', function () {
            switchView('list');
        });

        $el.pickBtnCancel.on('click', function () {
            switchView('list');
        });

        $el.btnAdd.on('click', function () {
            switchView('pick');
        });

        $el.btnRefresh.on('click', function () {
            loadList({ append: false });
        });

        $el.tabBtns.on('click', function () {
            const $tab = $(this);
            const nextStatus = String($tab.data('status') || '');
            if (nextStatus === state.activeStatus) {
                return;
            }
            state.activeStatus = nextStatus;
            $el.tabBtns.removeClass('is-active').attr('aria-selected', 'false');
            $tab.addClass('is-active').attr('aria-selected', 'true');
            loadList({ append: false });
        });

        $el.searchInput.on('input', function () {
            const val = String($(this).val() || '');
            state.searchQuery = val;
            $el.searchClear.prop('hidden', val.length === 0);
            if (state.searchTimer) {
                clearTimeout(state.searchTimer);
            }
            state.searchTimer = setTimeout(function () {
                loadList({ append: false });
            }, 300);
        });

        $el.searchClear.on('click', function () {
            if (state.searchTimer) {
                clearTimeout(state.searchTimer);
            }
            state.searchQuery = '';
            $el.searchInput.val('').trigger('focus');
            $el.searchClear.prop('hidden', true);
            loadList({ append: false });
        });

        $el.filterPrioritas.on('change', function () {
            state.filterPrioritas = String($(this).val() || '');
            loadList({ append: false });
        });

        $el.btnLoadMore.on('click', function () {
            loadList({ append: true });
        });

        $el.listContainer.on('scroll', function () {
            if (!state.isOpen || state.activeView !== 'list' || !state.hasMore || state.isLoading || state.isLoadingMore) {
                return;
            }
            const el = this;
            if (el.scrollTop + el.clientHeight >= el.scrollHeight - 80) {
                loadList({ append: true });
            }
        });

        $el.listItems.on('click', '.tm-panel-focus-btn', function (e) {
            e.stopPropagation();
            const $btn = $(this);
            const refType = String($btn.data('ref-type') || '');
            const refId = parseInt($btn.data('ref-id'), 10) || 0;
            focusTicketLocation(refType, refId, $btn.closest('.tm-panel-card')[0]);
        });

        $el.listItems.on('click', '.tm-panel-detail-btn', function (e) {
            e.stopPropagation();
            const $btn = $(this);
            const id = parseInt($btn.data('id'), 10) || 0;
            const refType = String($btn.data('ref-type') || '');
            const refId = parseInt($btn.data('ref-id'), 10) || 0;
            if (id > 0 && typeof window.tm_open_detail === 'function') {
                window.tm_open_detail(id, refType, refId);
            }
        });

        $el.listItems.on('click', '.tm-panel-card', function (e) {
            if ($(e.target).closest('button, a, input, select').length) {
                return;
            }
            const $card = $(this);
            const refType = String($card.data('ref-type') || '');
            const refId = parseInt($card.data('ref-id'), 10) || 0;
            focusTicketLocation(refType, refId, this);
        });

        $el.listItems.on('keydown', '.tm-panel-card', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                if ($(e.target).closest('button').length) return;
                e.preventDefault();
                const $card = $(this);
                const refType = String($card.data('ref-type') || '');
                const refId = parseInt($card.data('ref-id'), 10) || 0;
                focusTicketLocation(refType, refId, this);
            }
        });

        $el.refTypeBtns.on('click', function () {
            const $btn = $(this);
            const nextType = String($btn.data('ref-type') || 'kavling');
            if (nextType === state.pickRefType) {
                return;
            }
            setActivePickRefTypeUi(nextType);
            populatePickItemOptions();
        });

        $el.pickBtnCanvas.on('click', function () {
            if (state.isCanvasPickActive) {
                stopCanvasPickMode();
            } else {
                startCanvasPickMode();
            }
        });

        $el.othersTipeSelect.on('change', function () {
            state.pickOthersTipe = String($(this).val() || '');
            populatePickItemOptions();
        });

        $el.pickItemSelect.on('change', function () {
            if (state.isProgrammaticPickSync) {
                return;
            }
            const selectedId = String($(this).val() || '').trim();
            updatePickSelectionPreview(selectedId);
            if (selectedId) {
                selectAndFocusLocationOnCanvas(state.pickRefType, selectedId, true);
            } else if (typeof window.clearSiteplanSelection === 'function') {
                window.clearSiteplanSelection();
            }
        });

        $el.pickBtnConfirm.on('click', function () {
            const selectedId = parseInt($el.pickItemSelect.val(), 10) || 0;
            if (selectedId <= 0) {
                showToast('warning', 'Pilih Kavling atau Area Others terlebih dahulu.');
                return;
            }
            const chosenType = state.pickRefType === 'others' ? 'others' : 'kavling';
            stopCanvasPickMode();
            switchView('list');
            if (isMobileViewport()) {
                closeMobileFilterSheetIfActive();
            }
            if (typeof window.openTiketMasalah === 'function') {
                window.openTiketMasalah(chosenType, selectedId, { autoCreate: true });
            }
        });

        $el.pickBtnManual.on('click', function () {
            stopCanvasPickMode();
            switchView('list');
            if (isMobileViewport()) {
                closeMobileFilterSheetIfActive();
            }
            if (typeof window.startTiketMasalahManualSelection === 'function') {
                window.startTiketMasalahManualSelection();
            }
        });
    }

    window.SIGAPP_TIKET_MASALAH_PANEL = {
        state: state,
        endpoints: endpoints,
        elements: $el,
        helpers: {
            getProyekId: getProyekId,
            escHtml: escHtml,
            stripHtml: stripHtml,
            formatDateId: formatDateId
        },
        actions: {
            openPanel: openPanel,
            closePanel: closePanel,
            togglePanel: togglePanel,
            refresh: refresh,
            loadList: loadList,
            loadMeta: loadMeta,
            switchView: switchView,
            focusTicketLocation: focusTicketLocation
        }
    };

    $(function () {
        setupIntersectionObserver();
        bindEvents();
    });
})(window, document, window.jQuery);

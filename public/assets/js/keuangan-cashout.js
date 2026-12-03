(function ($) {
    'use strict';

    var config = window.KEUANGAN_CASHOUT_CONFIG || {};
    var urls = config.urls || {};
    var permissions = config.permissions || {};
    var activeProject = config.activeProject || null;
    var activeProjectId = Number((activeProject && activeProject.id) || 0);
    var defaultProjectVal = activeProjectId > 0 ? String(activeProjectId) : '';
    var initialMeta = config.initialMeta || {};

    var MAX_LAMPIRAN_BYTES = 10 * 1024 * 1024;
    var ALLOWED_LAMPIRAN_EXTS = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

    var listState = {
        rows: [],
        rowMap: {},
        summary: {},
        isLoading: false,
        filterMetaReqSeq: 0,
        clusterOptions: Array.isArray(initialMeta.cluster_options) ? initialMeta.cluster_options : [],
        jalanOptions: Array.isArray(initialMeta.jalan_options) ? initialMeta.jalan_options : []
    };

    var detailState = {
        currentId: 0,
        currentRow: null
    };

    var editCoaState = {
        cashoutId: 0,
        row: null,
        proyekId: 0,
        needsProyekSelection: false,
        coaOptions: [],
        coaKasOptions: [],
        metaReqSeq: 0,
        isSubmitting: false,
        reopenDetailOnHide: false
    };

    var formState = {
        proyekId: activeProjectId > 0 ? activeProjectId : 0,
        meta: {
            list_item_cashout: Array.isArray(initialMeta.list_item_cashout) ? initialMeta.list_item_cashout : [],
            coa_options: Array.isArray(initialMeta.coa_options) ? initialMeta.coa_options : [],
            coa_kas_options: Array.isArray(initialMeta.coa_kas_options) ? initialMeta.coa_kas_options : [],
            cluster_options: Array.isArray(initialMeta.cluster_options) ? initialMeta.cluster_options : [],
            jalan_options: Array.isArray(initialMeta.jalan_options) ? initialMeta.jalan_options : []
        },
        coaAutoMatched: false,
        kavlingList: [],
        kavlingMap: {},
        selectedKavlingIds: [],
        allocationMode: 'auto_equal',
        manualNominals: {},
        sources: [],
        pickerSources: [],
        pickerLoadedProyekId: null,
        totalAutoFilledFromSources: false,
        selectedFile: null,
        fileObjectUrl: null,
        isSubmitting: false,
        metaReqSeq: 0,
        kavlingReqSeq: 0,
        pickerReqSeq: 0
    };

    function escapeHtml(value) {
        return $('<div>').text(String(value == null ? '' : value)).html();
    }

    function round2(num) {
        var n = Number(num || 0);
        if (!isFinite(n)) {
            return 0;
        }
        return Math.round(n * 100) / 100;
    }

    function toNumericString(num) {
        var val = round2(num);
        if (Math.abs(val - Math.round(val)) < 0.0001) {
            return String(Math.round(val));
        }
        return val.toFixed(2);
    }

    function parseAmount(raw) {
        if (typeof raw === 'number') {
            return isFinite(raw) ? round2(raw) : 0;
        }
        if (raw == null) {
            return 0;
        }
        var str = String(raw).trim();
        if (!str) {
            return 0;
        }
        var cleaned = str.replace(/[^\d.,-]/g, '');
        if (!cleaned) {
            return 0;
        }

        var hasComma = cleaned.indexOf(',') !== -1;
        var hasDot = cleaned.indexOf('.') !== -1;

        if (hasComma && hasDot) {
            if (cleaned.lastIndexOf(',') > cleaned.lastIndexOf('.')) {
                cleaned = cleaned.replace(/\./g, '').replace(',', '.');
            } else {
                cleaned = cleaned.replace(/,/g, '');
            }
        } else if (hasComma) {
            var commaParts = cleaned.split(',');
            if (commaParts.length > 2) {
                cleaned = cleaned.replace(/,/g, '');
            } else {
                var afterComma = commaParts[1] || '';
                if (afterComma.length <= 2) {
                    cleaned = commaParts[0] + '.' + afterComma;
                } else {
                    cleaned = cleaned.replace(/,/g, '');
                }
            }
        } else if (hasDot) {
            var dotParts = cleaned.split('.');
            if (dotParts.length > 2) {
                cleaned = cleaned.replace(/\./g, '');
            } else {
                var afterDot = dotParts[1] || '';
                if (afterDot.length === 3 && dotParts[0].length >= 1) {
                    cleaned = cleaned.replace(/\./g, '');
                }
            }
        }

        var num = parseFloat(cleaned);
        return isFinite(num) ? round2(Math.max(0, num)) : 0;
    }

    function formatInputNumber(num) {
        var val = round2(num);
        if (val <= 0) {
            return '';
        }
        var hasFraction = Math.abs(val - Math.round(val)) > 0.004;
        return val.toLocaleString('id-ID', {
            minimumFractionDigits: hasFraction ? 2 : 0,
            maximumFractionDigits: hasFraction ? 2 : 0
        });
    }

    function formatEditableNumber(num) {
        var val = round2(num);
        if (val <= 0) {
            return '';
        }
        if (Math.abs(val - Math.round(val)) <= 0.004) {
            return String(Math.round(val));
        }
        return val.toFixed(2).replace(/0+$/, '').replace(/\.$/, '').replace('.', ',');
    }

    function formatRupiah(amount) {
        var num = round2(amount);
        var hasFraction = Math.abs(num - Math.round(num)) > 0.004;
        return 'Rp ' + num.toLocaleString('id-ID', {
            minimumFractionDigits: hasFraction ? 2 : 0,
            maximumFractionDigits: hasFraction ? 2 : 0
        });
    }

    function formatTanggal(dateStr) {
        if (!dateStr) {
            return '-';
        }
        var raw = String(dateStr).trim();
        var match = raw.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}:\d{2}))?/);
        if (!match) {
            return raw;
        }
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        var monthIdx = parseInt(match[2], 10) - 1;
        var monthLabel = months[monthIdx] || match[2];
        var formatted = match[3] + ' ' + monthLabel + ' ' + match[1];
        if (match[4]) {
            formatted += ' ' + match[4];
        }
        return formatted;
    }

    function formatBytes(bytes) {
        var size = Number(bytes || 0);
        if (size < 1024) {
            return size + ' B';
        }
        if (size < 1024 * 1024) {
            return (size / 1024).toFixed(1) + ' KB';
        }
        return (size / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function updateToken(res) {
        if (res && res.token) {
            config.csrfHash = res.token;
        }
    }

    function csrfHeaders() {
        var headers = {};
        if (config.csrfHash) {
            headers['X-CSRF-TOKEN'] = config.csrfHash;
        }
        return headers;
    }

    function appendCsrf(data) {
        var payload = $.extend({}, data || {});
        if (config.csrfName && config.csrfHash) {
            payload[config.csrfName] = config.csrfHash;
        }
        return payload;
    }

    function extractErrorMessage(xhr, fallback) {
        var json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
        if (!json && xhr && xhr.responseText) {
            try {
                json = JSON.parse(xhr.responseText);
            } catch (e) {
                json = null;
            }
        }
        if (json) {
            updateToken(json);
            var msg = json.messages || json.message || '';
            if (json.errors && typeof json.errors === 'object') {
                var detailList = [];
                Object.keys(json.errors).forEach(function (k) {
                    if (json.errors[k]) {
                        detailList.push(String(json.errors[k]));
                    }
                });
                if (detailList.length > 0 && (!msg || detailList.join(' ').indexOf(msg) === -1)) {
                    msg = msg ? (msg + ' (' + detailList.join('; ') + ')') : detailList.join('; ');
                }
            }
            if (msg) {
                return String(msg);
            }
        }
        return fallback || 'Terjadi kesalahan pada server.';
    }

    function notifySuccess(title, text) {
        if (typeof Swal !== 'undefined') {
            return Swal.fire({
                icon: 'success',
                title: title || 'Berhasil',
                text: text || '',
                timer: 2200,
                showConfirmButton: false
            });
        }
        return null;
    }

    function notifyWarning(title, text) {
        if (typeof Swal !== 'undefined') {
            return Swal.fire({
                icon: 'warning',
                title: title || 'Perhatian',
                text: text || ''
            });
        }
        window.alert((title ? title + ': ' : '') + (text || ''));
        return null;
    }

    function notifyError(title, text) {
        if (typeof Swal !== 'undefined') {
            return Swal.fire({
                icon: 'error',
                title: title || 'Gagal',
                text: text || 'Terjadi kesalahan.'
            });
        }
        window.alert((title ? title + ': ' : '') + (text || 'Terjadi kesalahan.'));
        return null;
    }

    function buildGroupedCoaOptionsHtml(coaOptions, emptyLabel, selectedId, topExtraOptionsHtml) {
        var groups = {};
        var groupOrder = [];

        (coaOptions || []).forEach(function (opt) {
            var groupKey = opt.parent_id ? String(opt.parent_id) : '__root__';
            var groupLabel = opt.parent_no_akun
                ? (opt.parent_no_akun + (opt.parent_nama_akun ? ' — ' + opt.parent_nama_akun : ''))
                : 'Akun Utama (Tanpa Induk)';

            if (!groups[groupKey]) {
                groups[groupKey] = { label: groupLabel, items: [] };
                groupOrder.push(groupKey);
            }
            groups[groupKey].items.push(opt);
        });

        var html = '<option value="">' + escapeHtml(emptyLabel || '-- Pilih Akun COA --') + '</option>';
        if (topExtraOptionsHtml) {
            html += topExtraOptionsHtml;
        }
        groupOrder.forEach(function (key) {
            var grp = groups[key];
            html += '<optgroup label="' + escapeHtml(grp.label) + '">';
            grp.items.forEach(function (item) {
                var id = Number(item.id || 0);
                var isSelected = Number(selectedId || 0) === id && id > 0;
                var label = (item.no_akun || '') + ' - ' + (item.nama_akun || '');
                html += '<option value="' + id + '"' + (isSelected ? ' selected' : '') + '>' +
                    escapeHtml(label) +
                    '</option>';
            });
            html += '</optgroup>';
        });

        return html;
    }

    function destroySelect2IfNeeded($el) {
        if ($el && $el.length && $el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }
    }

    function initSelect2($el, options) {
        if (!$.fn.select2 || !$el || !$el.length) {
            return;
        }
        destroySelect2IfNeeded($el);
        $el.select2($.extend({ width: '100%' }, options || {}));
    }

    /* ======================================================================
       HALAMAN UTAMA: FILTER, KPI SUMMARY, TABEL DESKTOP, MOBILE CARDS
       ====================================================================== */

    function pad2(num) {
        return num < 10 ? ('0' + num) : String(num);
    }

    function formatIsoDate(dateObj) {
        return dateObj.getFullYear() + '-' + pad2(dateObj.getMonth() + 1) + '-' + pad2(dateObj.getDate());
    }

    function getBaseDateObj() {
        var todayStr = String(config.today || '').trim();
        var m = todayStr.match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (m) {
            return new Date(parseInt(m[1], 10), parseInt(m[2], 10) - 1, parseInt(m[3], 10));
        }
        var now = new Date();
        return new Date(now.getFullYear(), now.getMonth(), now.getDate());
    }

    function getDatePresetRange(preset) {
        if (preset === 'all') {
            return {
                date_from: '',
                date_to: ''
            };
        }

        var base = getBaseDateObj();
        var year = base.getFullYear();
        var month = base.getMonth();

        if (preset === '7d') {
            var start7d = new Date(year, month, base.getDate() - 6);
            return {
                date_from: formatIsoDate(start7d),
                date_to: formatIsoDate(base)
            };
        }

        if (preset === 'ytd') {
            return {
                date_from: year + '-01-01',
                date_to: year + '-12-31'
            };
        }

        // Default '1m': tanggal 1 s/d akhir bulan berjalan
        var firstDay = new Date(year, month, 1);
        var lastDay = new Date(year, month + 1, 0);
        return {
            date_from: formatIsoDate(firstDay),
            date_to: formatIsoDate(lastDay)
        };
    }

    function setActiveDatePresetButton(activePreset) {
        $('.kco-preset-btn').each(function () {
            var isMatch = activePreset && String($(this).data('preset') || '') === activePreset;
            $(this).toggleClass('is-active', Boolean(isMatch)).attr('aria-pressed', isMatch ? 'true' : 'false');
        });
    }

    function applyDatePreset(preset, shouldLoad) {
        var range = getDatePresetRange(preset || '1m');
        $('#kco-filter-date-from').val(range.date_from);
        $('#kco-filter-date-to').val(range.date_to);
        setActiveDatePresetButton(preset || '1m');
        if (shouldLoad) {
            loadList();
        }
    }

    function syncActiveDatePreset() {
        var fromVal = $('#kco-filter-date-from').val() || '';
        var toVal = $('#kco-filter-date-to').val() || '';
        var presets = ['7d', '1m', 'ytd', 'all'];
        var matched = '';
        for (var i = 0; i < presets.length; i++) {
            var r = getDatePresetRange(presets[i]);
            if (fromVal === r.date_from && toVal === r.date_to) {
                matched = presets[i];
                break;
            }
        }
        setActiveDatePresetButton(matched);
    }

    function renderFilterCoaOptions(coaOptions) {
        var $select = $('#kco-filter-coa');
        var prevVal = String($select.val() || '');
        var noneOptionHtml = '<option value="none"' + (prevVal === 'none' ? ' selected' : '') + '>Tanpa COA</option>';
        $select.html(buildGroupedCoaOptionsHtml(coaOptions || [], 'Semua Akun COA', prevVal, noneOptionHtml));
        if (prevVal && $select.find('option[value="' + prevVal + '"]').length) {
            $select.val(prevVal);
        } else {
            $select.val('');
        }
        initSelect2($select, {
            allowClear: true,
            placeholder: 'Semua Akun COA'
        });
    }

    function renderListFilterClusterOptions(clusters, selectedClusterId) {
        var $select = $('#kco-filter-cluster');
        var hasProyek = Number($('#kco-filter-proyek').val() || 0) > 0;
        var list = hasProyek && Array.isArray(clusters) ? clusters : [];
        var selectedNum = hasProyek ? Number(selectedClusterId || 0) : 0;

        var html = '<option value="">Semua Cluster</option>';
        list.forEach(function (c) {
            var cid = Number(c.id_cluster || 0);
            if (cid > 0) {
                html += '<option value="' + cid + '"' + (selectedNum === cid ? ' selected' : '') + '>' +
                    escapeHtml(c.nama_cluster || ('Cluster #' + cid)) +
                    '</option>';
            }
        });

        $select.html(html).prop('disabled', !hasProyek);
        if (!hasProyek) {
            $select.val('');
        }
    }

    function renderListFilterJalanOptions(clusterId, selectedJalanId, jalansSource) {
        var $select = $('#kco-filter-jalan');
        var hasProyek = Number($('#kco-filter-proyek').val() || 0) > 0;
        var jalans = hasProyek
            ? (Array.isArray(jalansSource) ? jalansSource : (listState.jalanOptions || []))
            : [];
        var cidNum = hasProyek ? Number(clusterId || 0) : 0;
        var selectedNum = hasProyek ? Number(selectedJalanId || 0) : 0;

        var filtered = cidNum > 0
            ? jalans.filter(function (j) { return Number(j.id_cluster || 0) === cidNum; })
            : jalans;

        var html = '<option value="">Semua Jalan</option>';
        filtered.forEach(function (j) {
            var jid = Number(j.id_jalan || 0);
            if (jid > 0) {
                html += '<option value="' + jid + '"' + (selectedNum === jid ? ' selected' : '') + '>' +
                    escapeHtml(j.nama_jalan || ('Jalan #' + jid)) +
                    '</option>';
            }
        });

        $select.html(html).prop('disabled', !hasProyek);
        if (!hasProyek) {
            $select.val('');
        }
    }

    function currentListFilters() {
        return {
            id_proyek: $('#kco-filter-proyek').val() || '',
            id_cluster: $('#kco-filter-cluster').val() || '',
            id_jalan: $('#kco-filter-jalan').val() || '',
            date_from: $('#kco-filter-date-from').val() || '',
            date_to: $('#kco-filter-date-to').val() || '',
            id_coa: $('#kco-filter-coa').val() || '',
            target_type: $('#kco-filter-target').val() || '',
            status: $('#kco-filter-status').val() || 'paid',
            search: $.trim($('#kco-filter-search').val() || '')
        };
    }

    function showPageError(message) {
        $('#kco-error-banner').text(message || 'Gagal memuat daftar cashout.').prop('hidden', false);
    }

    function clearPageError() {
        $('#kco-error-banner').prop('hidden', true).empty();
    }

    function setListLoading(loading) {
        listState.isLoading = Boolean(loading);
        $('#kco-loading-bar').prop('hidden', !listState.isLoading);
    }

    function renderListSummary(summary, rows) {
        var s = summary || {};
        var totalCount = Number(s.total_count || rows.length || 0);
        var paidCount = Number(s.paid_count || 0);
        var voidCount = Number(s.void_count || 0);
        var totalPaid = Number(s.total_nominal_paid || 0);
        var totalVoid = Number(s.total_nominal_void || 0);

        var kavlingRows = 0;
        var umumRows = 0;
        (rows || []).forEach(function (r) {
            if (r.target_type === 'umum') {
                umumRows += 1;
            } else {
                kavlingRows += 1;
            }
        });

        $('#kco-kpi-total-paid').text(formatRupiah(totalPaid));
        $('#kco-kpi-paid-count').text(paidCount.toLocaleString('id-ID'));
        $('#kco-kpi-total-count').text(totalCount.toLocaleString('id-ID'));
        $('#kco-kpi-total-void').text(formatRupiah(totalVoid));
        $('#kco-kpi-void-count').text(voidCount.toLocaleString('id-ID'));
        $('#kco-kpi-kavling-count').text(kavlingRows.toLocaleString('id-ID'));
        $('#kco-kpi-umum-count').text(umumRows.toLocaleString('id-ID'));

        var selectedProyekText = $.trim($('#kco-filter-proyek option:selected').text() || '');
        var selectedStatusText = $.trim($('#kco-filter-status option:selected').text() || '');
        $('#kco-kpi-project-label').text(selectedProyekText || 'Semua Proyek');
        $('#kco-kpi-filter-label').text('Status: ' + (selectedStatusText || 'Paid (Aktif)'));
        $('#kco-result-meta').text('Menampilkan ' + totalCount.toLocaleString('id-ID') + ' transaksi cashout');
    }

    function renderStatusBadge(status) {
        if (status === 'void') {
            return '<span class="kco-badge kco-badge--void"><i class="fas fa-ban" aria-hidden="true"></i>VOID</span>';
        }
        return '<span class="kco-badge kco-badge--paid"><i class="fas fa-check-circle" aria-hidden="true"></i>PAID</span>';
    }

    function formatAllocationModeLabel(type) {
        if (type === 'auto_equal') {
            return 'Bagi Rata';
        }
        if (type === 'manual') {
            return 'Manual';
        }
        if (type === 'umum') {
            return 'Biaya Umum';
        }
        return 'Langsung';
    }

    function renderTargetCell(row) {
        var isUmum = row.target_type === 'umum';
        var badge = isUmum
            ? '<span class="kco-badge kco-badge--umum"><i class="fas fa-building" aria-hidden="true"></i>Biaya Umum</span>'
            : '<span class="kco-badge kco-badge--kavling"><i class="fas fa-home" aria-hidden="true"></i>Per Kavling' +
              (Number(row.kavling_count || 0) > 1 ? ' (' + Number(row.kavling_count) + ')' : '') +
              '</span>';

        var sub = row.kavling_summary || (isUmum ? 'Biaya Umum Proyek' : '-');

        return badge + '<span class="kco-cell-sub">' + escapeHtml(sub) + '</span>';
    }

    function renderSourceLampiranPills(row) {
        var pills = [];
        var sourceCount = Number(row.source_count || 0);
        if (sourceCount > 0) {
            pills.push(
                '<span class="kco-badge kco-badge--neutral" title="Terhubung ke ' + sourceCount + ' sumber pembayaran departemen">' +
                '<i class="fas fa-link" aria-hidden="true"></i>' + sourceCount + ' Sumber</span>'
            );
        }
        if (row.has_lampiran && row.lampiran_access_url) {
            pills.push(
                '<a href="' + escapeHtml(row.lampiran_access_url) + '" target="_blank" rel="noopener noreferrer" class="kco-badge kco-badge--kavling" title="Lihat lampiran bukti">' +
                '<i class="fas fa-paperclip" aria-hidden="true"></i>Bukti</a>'
            );
        }
        if (pills.length === 0) {
            return '<span class="text-muted small">-</span>';
        }
        return '<div class="kco-meta-pills">' + pills.join('') + '</div>';
    }

    function isMissingCoa(row) {
        return !(row && (row.has_coa || row.coa_no_akun));
    }

    function renderMissingCoaBadgeHtml() {
        return '<span class="kco-badge kco-badge--warning kco-badge-tanpa-coa"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i>Tanpa COA</span>';
    }

    function renderDesktopTable(rows) {
        var $tbody = $('#kco-table-body');
        if (!rows || rows.length === 0) {
            $tbody.empty();
            return;
        }

        var html = rows.map(function (row) {
            var id = Number(row.id || 0);
            var isVoid = row.status === 'void';
            var voucher = row.no_voucher || ('#' + id);
            var missingCoa = isMissingCoa(row);
            var coaLabel;
            if (missingCoa) {
                coaLabel = renderMissingCoaBadgeHtml();
            } else if (row.coa_no_akun) {
                coaLabel = '<span class="kco-badge kco-badge--coa"><span class="kco-code">' + escapeHtml(row.coa_no_akun) + '</span></span>' +
                    '<span class="kco-cell-sub">' + escapeHtml(row.coa_nama_akun || '-') + '</span>';
            } else {
                coaLabel = '<span class="kco-badge kco-badge--coa">COA #' + escapeHtml(row.id_coa || '-') + '</span>';
            }

            var penerimaText = row.penerima || '-';
            var ketText = row.keterangan || '';

            var actionHtml =
                '<div class="kco-row-actions">' +
                    '<button type="button" class="btn btn-outline-primary btn-sm kco-btn-action kco-btn-detail" data-id="' + id + '">' +
                        '<i class="fas fa-eye mr-25"></i>Detail' +
                    '</button>';
            if (permissions.can_edit_coa && !isVoid) {
                var editCoaLabel = missingCoa ? 'Lengkapi COA' : 'Edit COA';
                var editCoaBtnClass = missingCoa ? 'btn-outline-warning' : 'btn-outline-secondary';
                actionHtml +=
                    '<button type="button" class="btn ' + editCoaBtnClass + ' btn-sm kco-btn-action kco-btn-edit-coa" data-id="' + id + '" title="' + editCoaLabel + '">' +
                        '<i class="fas fa-tags mr-25"></i>' + editCoaLabel +
                    '</button>';
            }
            if (permissions.can_void && !isVoid) {
                actionHtml +=
                    '<button type="button" class="btn btn-outline-danger btn-sm kco-btn-action kco-btn-row-void" data-id="' + id + '" title="Void Cashout">' +
                        '<i class="fas fa-ban"></i>' +
                    '</button>';
            }
            actionHtml += '</div>';

            return (
                '<tr class="' + (isVoid ? 'kco-row-void' : '') + '" data-id="' + id + '">' +
                    '<td>' +
                        '<div class="kco-code">' + escapeHtml(voucher) + '</div>' +
                        '<span class="kco-cell-sub">' + escapeHtml(formatTanggal(row.tanggal_bayar)) + '</span>' +
                        '<span class="kco-cell-sub">Oleh: ' + escapeHtml(row.add_by_name || '- (Data Historis)') + '</span>' +
                    '</td>' +
                    '<td>' +
                        '<div class="kco-cell-primary">' + escapeHtml(row.nama_item || row.item || '-') + '</div>' +
                        '<span class="kco-cell-sub">' + escapeHtml(row.nama_proyek || '-') + '</span>' +
                    '</td>' +
                    '<td>' + coaLabel + '</td>' +
                    '<td>' + renderTargetCell(row) + '</td>' +
                    '<td>' +
                        '<div class="kco-cell-primary">' + escapeHtml(penerimaText) + '</div>' +
                        (ketText ? '<span class="kco-cell-sub">' + escapeHtml(ketText) + '</span>' : '') +
                    '</td>' +
                    '<td>' + renderSourceLampiranPills(row) + '</td>' +
                    '<td class="text-right kco-money">' + escapeHtml(formatRupiah(row.total || 0)) + '</td>' +
                    '<td>' + renderStatusBadge(row.status) + '</td>' +
                    '<td class="text-center">' + actionHtml + '</td>' +
                '</tr>'
            );
        }).join('');

        $tbody.html(html);
    }

    function renderMobileCards(rows) {
        var $container = $('#kco-mobile-list');
        if (!rows || rows.length === 0) {
            $container.empty();
            return;
        }

        var html = rows.map(function (row) {
            var id = Number(row.id || 0);
            var isVoid = row.status === 'void';
            var voucher = row.no_voucher || ('#' + id);
            var missingCoa = isMissingCoa(row);
            var coaMobileHtml = missingCoa
                ? renderMissingCoaBadgeHtml()
                : escapeHtml(row.coa_no_akun ? (row.coa_no_akun + ' - ' + (row.coa_nama_akun || '')) : ('COA #' + (row.id_coa || '-')));
            var targetText = row.kavling_summary || (row.target_type === 'umum' ? 'Biaya Umum Proyek' : '-');

            var actions =
                '<button type="button" class="btn btn-outline-primary btn-sm kco-btn-action kco-btn-detail" data-id="' + id + '">Detail</button>';
            if (permissions.can_edit_coa && !isVoid) {
                var editCoaLabel = missingCoa ? 'Lengkapi COA' : 'Edit COA';
                var editCoaBtnClass = missingCoa ? 'btn-outline-warning' : 'btn-outline-secondary';
                actions +=
                    '<button type="button" class="btn ' + editCoaBtnClass + ' btn-sm kco-btn-action kco-btn-edit-coa" data-id="' + id + '">' + editCoaLabel + '</button>';
            }
            if (permissions.can_void && !isVoid) {
                actions +=
                    '<button type="button" class="btn btn-outline-danger btn-sm kco-btn-action kco-btn-row-void" data-id="' + id + '">Void</button>';
            }

            return (
                '<div class="kco-mobile-card' + (isVoid ? ' kco-row-void' : '') + '" data-id="' + id + '">' +
                    '<div class="kco-mobile-card-head">' +
                        '<div>' +
                            '<div class="kco-code">' + escapeHtml(voucher) + '</div>' +
                            '<div class="kco-mobile-card-title">' + escapeHtml(row.nama_item || row.item || '-') + '</div>' +
                        '</div>' +
                        renderStatusBadge(row.status) +
                    '</div>' +
                    '<div class="kco-mobile-card-meta">' +
                        escapeHtml(formatTanggal(row.tanggal_bayar)) + ' · ' + escapeHtml(row.nama_proyek || '-') +
                    '</div>' +
                    '<div class="kco-mobile-info-box">' +
                        '<div><div class="kco-mobile-info-label">Akun COA</div><div class="kco-mobile-info-val">' + coaMobileHtml + '</div></div>' +
                        '<div><div class="kco-mobile-info-label">Target</div><div class="kco-mobile-info-val">' + escapeHtml(targetText) + '</div></div>' +
                        '<div><div class="kco-mobile-info-label">Penerima</div><div class="kco-mobile-info-val">' + escapeHtml(row.penerima || '-') + '</div></div>' +
                        '<div><div class="kco-mobile-info-label">Nominal</div><div class="kco-mobile-info-val kco-money">' + escapeHtml(formatRupiah(row.total || 0)) + '</div></div>' +
                    '</div>' +
                    '<div class="kco-mobile-card-foot">' +
                        renderSourceLampiranPills(row) +
                        '<div class="kco-row-actions">' + actions + '</div>' +
                    '</div>' +
                '</div>'
            );
        }).join('');

        $container.html(html);
    }

    function renderEmptyState(isEmpty) {
        var $empty = $('#kco-empty-state');
        if (!isEmpty) {
            $empty.prop('hidden', true).empty();
            return;
        }
        $empty.html(
            '<div class="kco-empty-icon"><i class="fas fa-receipt"></i></div>' +
            '<h5>Tidak Ada Transaksi Cashout</h5>' +
            '<p class="mb-1">Belum ada transaksi yang sesuai dengan filter saat ini. Ubah filter atau buat transaksi Cashout baru.</p>' +
            '<div class="d-inline-flex flex-wrap justify-content-center" style="gap:.5rem;">' +
                '<button type="button" class="btn btn-sm btn-outline-secondary kco-empty-reset-btn">' +
                    '<i class="fas fa-undo mr-25"></i>Reset Filter' +
                '</button>' +
                (permissions.can_create
                    ? '<button type="button" class="btn btn-sm btn-primary kco-empty-create-btn">' +
                      '<i class="fas fa-plus mr-25"></i>Input Cashout' +
                      '</button>'
                    : '') +
            '</div>'
        ).prop('hidden', false);
    }

    function loadList() {
        var filters = currentListFilters();
        if (filters.date_from && filters.date_to && filters.date_from > filters.date_to) {
            notifyWarning('Rentang Tanggal Tidak Valid', 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir.');
            return $.Deferred().reject().promise();
        }

        clearPageError();
        setListLoading(true);

        return $.ajax({
            url: urls.list,
            type: 'POST',
            dataType: 'json',
            headers: csrfHeaders(),
            data: appendCsrf(filters)
        }).done(function (res) {
            updateToken(res);
            var data = (res && res.data) || {};
            var rows = Array.isArray(data.rows) ? data.rows : [];
            listState.rows = rows;
            listState.rowMap = {};
            rows.forEach(function (r) {
                listState.rowMap[Number(r.id)] = r;
            });
            listState.summary = data.summary || {};

            renderListSummary(listState.summary, rows);
            renderDesktopTable(rows);
            renderMobileCards(rows);
            renderEmptyState(rows.length === 0);
        }).fail(function (xhr) {
            showPageError(extractErrorMessage(xhr, 'Gagal memuat daftar transaksi cashout.'));
            listState.rows = [];
            renderListSummary({}, []);
            renderDesktopTable([]);
            renderMobileCards([]);
            renderEmptyState(true);
        }).always(function () {
            setListLoading(false);
        });
    }

    function refreshListFilterCoaForProject(proyekId) {
        var reqSeq = ++listState.filterMetaReqSeq;
        if (!proyekId || Number(proyekId) <= 0) {
            listState.clusterOptions = [];
            listState.jalanOptions = [];
            renderFilterCoaOptions(initialMeta.coa_options || []);
            renderListFilterClusterOptions([], '');
            renderListFilterJalanOptions('', '', []);
            return $.Deferred().resolve().promise();
        }

        return $.ajax({
            url: urls.meta,
            type: 'GET',
            dataType: 'json',
            data: { id_proyek: Number(proyekId) }
        }).done(function (res) {
            updateToken(res);
            if (reqSeq !== listState.filterMetaReqSeq) {
                return;
            }
            if (res && res.success && res.data) {
                listState.clusterOptions = Array.isArray(res.data.cluster_options) ? res.data.cluster_options : [];
                listState.jalanOptions = Array.isArray(res.data.jalan_options) ? res.data.jalan_options : [];
                renderFilterCoaOptions(res.data.coa_options || []);
                renderListFilterClusterOptions(listState.clusterOptions, '');
                renderListFilterJalanOptions('', '', listState.jalanOptions);
            }
        });
    }

    /* ======================================================================
       MODAL DETAIL & VOID CASHOUT
       ====================================================================== */

    function renderDetailModalContent(detail) {
        detailState.currentRow = detail;
        var isVoid = detail.status === 'void';
        var voucher = detail.no_voucher || ('Cashout #' + detail.id);

        $('#kco-detail-voucher').text(voucher);
        $('#kco-detail-subtitle').text((detail.nama_proyek || 'Proyek') + ' · ' + formatTanggal(detail.tanggal_bayar));
        $('#kco-detail-status-badge').html(renderStatusBadge(detail.status));

        if (isVoid) {
            $('#kco-detail-void-reason').text('Alasan: ' + (detail.void_reason || '-'));
            var voidMetaParts = [];
            if (detail.void_by_name) {
                voidMetaParts.push('Oleh: ' + detail.void_by_name);
            }
            if (detail.void_at) {
                voidMetaParts.push('Waktu: ' + formatTanggal(detail.void_at));
            }
            $('#kco-detail-void-meta').text(voidMetaParts.join(' · '));
            $('#kco-detail-void-alert').prop('hidden', false);
        } else {
            $('#kco-detail-void-alert').prop('hidden', true);
        }

        $('#kco-detail-no-voucher').text(voucher);
        $('#kco-detail-tanggal').text(formatTanggal(detail.tanggal_bayar));
        $('#kco-detail-proyek').text(detail.nama_proyek || '-');
        $('#kco-detail-item').text(detail.nama_item || detail.item || '-');
        $('#kco-detail-creator').text(detail.add_by_name || '- (Data Historis)');

        if (isMissingCoa(detail)) {
            $('#kco-detail-coa').html(renderMissingCoaBadgeHtml());
        } else {
            var coaText = detail.coa_no_akun
                ? (detail.coa_no_akun + ' - ' + (detail.coa_nama_akun || ''))
                : ('COA #' + (detail.id_coa || '-'));
            $('#kco-detail-coa').text(coaText);
        }

        var coaKasText = detail.coa_kas_no_akun
            ? (detail.coa_kas_no_akun + ' - ' + (detail.coa_kas_nama_akun || ''))
            : '-';
        $('#kco-detail-coa-kas').text(coaKasText);

        $('#kco-detail-penerima').text(detail.penerima || '-');
        $('#kco-detail-total').text(formatRupiah(detail.total || 0));
        $('#kco-detail-keterangan').text(detail.keterangan || '-');

        // Alokasi Target
        var isUmum = detail.target_type === 'umum';
        $('#kco-detail-target-badge').html(
            isUmum
                ? '<span class="kco-badge kco-badge--umum"><i class="fas fa-building"></i>Biaya Umum Proyek</span>'
                : '<span class="kco-badge kco-badge--kavling"><i class="fas fa-home"></i>Per Kavling (' + Number(detail.kavling_count || 0) + ')</span>'
        );

        var allocations = Array.isArray(detail.allocations) ? detail.allocations : [];
        if (allocations.length === 0) {
            $('#kco-detail-alloc-body').html(
                '<tr><td colspan="5" class="text-center text-muted py-2">' +
                escapeHtml(detail.kavling_summary || 'Biaya Umum Proyek') +
                '</td></tr>'
            );
        } else {
            var allocHtml = allocations.map(function (al, idx) {
                var isAlUmum = al.target_type === 'umum';
                var targetName = isAlUmum ? 'Biaya Umum Proyek' : (al.kavling_label || ('Kavling #' + al.id_kavling));
                var subInfo = isAlUmum
                    ? (detail.nama_proyek || 'Seluruh Proyek')
                    : ((al.nama_cluster || '-') + (al.nama_konsumen ? ' · ' + al.nama_konsumen : ''));
                return (
                    '<tr>' +
                        '<td>' + (idx + 1) + '</td>' +
                        '<td class="font-weight-bold">' + escapeHtml(targetName) + '</td>' +
                        '<td>' + escapeHtml(subInfo) + '</td>' +
                        '<td><span class="kco-badge kco-badge--neutral">' + escapeHtml(formatAllocationModeLabel(al.allocation_type)) + '</span></td>' +
                        '<td class="text-right kco-money">' + escapeHtml(formatRupiah(al.nominal || 0)) + '</td>' +
                    '</tr>'
                );
            }).join('');
            $('#kco-detail-alloc-body').html(allocHtml);
        }

        // Sumber Departemen
        var sources = Array.isArray(detail.sources) ? detail.sources : [];
        $('#kco-detail-sources-total').text(formatRupiah(detail.total_source_covered || 0));
        if (sources.length === 0) {
            $('#kco-detail-sources-body').empty();
            $('#kco-detail-sources-table-wrap').prop('hidden', true);
            $('#kco-detail-sources-empty').prop('hidden', false);
        } else {
            var sourcesHtml = sources.map(function (src) {
                var mismatchBadge = src.has_snapshot_mismatch
                    ? '<div class="mt-25"><span class="kco-badge kco-badge--warning"><i class="fas fa-exclamation-triangle"></i>Selisih Snapshot</span></div>'
                    : '';
                var terkiniHtml = src.nominal_terkini != null
                    ? '<div class="small text-muted">Terkini: ' + escapeHtml(formatRupiah(src.nominal_terkini)) + '</div>'
                    : '';
                var subkonMetaHtml = renderSourceSubkonMetaHtml(src, 'mt-25');
                var multiBadgeHtml = renderMultiKavlingBadgeHtml(src);
                return (
                    '<tr>' +
                        '<td>' +
                            '<span class="kco-badge kco-badge--kavling">' + escapeHtml(src.departemen_label || src.source_type || '-') + '</span>' +
                            '<div class="small text-muted mt-25">#' + Number(src.source_id || 0) + '</div>' +
                        '</td>' +
                        '<td>' +
                            '<div class="font-weight-bold">' + escapeHtml(src.item_label || '-') + '</div>' +
                            subkonMetaHtml +
                            '<div class="small text-muted">' + escapeHtml(formatTanggal(src.tanggal)) + '</div>' +
                        '</td>' +
                        '<td>' +
                            escapeHtml(src.kavling_label || '-') +
                            (src.nama_konsumen ? '<div class="small text-muted">' + escapeHtml(src.nama_konsumen) + '</div>' : '') +
                            (multiBadgeHtml ? '<div>' + multiBadgeHtml + '</div>' : '') +
                        '</td>' +
                        '<td class="text-right kco-money">' + escapeHtml(formatRupiah(src.nominal_covered || 0)) + '</td>' +
                        '<td class="text-right">' +
                            '<div class="kco-money">' + escapeHtml(formatRupiah(src.nominal_snapshot || 0)) + '</div>' +
                            terkiniHtml +
                            mismatchBadge +
                        '</td>' +
                    '</tr>'
                );
            }).join('');
            $('#kco-detail-sources-body').html(sourcesHtml);
            $('#kco-detail-sources-table-wrap').prop('hidden', false);
            $('#kco-detail-sources-empty').prop('hidden', true);
        }

        // Lampiran (FileAccessService URLs)
        if (detail.has_lampiran && detail.lampiran_access_url) {
            $('#kco-detail-lampiran-name').text(detail.lampiran_name || 'Lampiran Bukti Cashout');
            $('#kco-detail-lampiran-view').attr('href', detail.lampiran_access_url);
            $('#kco-detail-lampiran-download').attr('href', detail.lampiran_download_url || detail.lampiran_access_url);
            $('#kco-detail-lampiran-box').prop('hidden', false);
            $('#kco-detail-lampiran-empty').prop('hidden', true);
        } else {
            $('#kco-detail-lampiran-box').prop('hidden', true);
            $('#kco-detail-lampiran-empty').prop('hidden', false);
        }

        // Edit COA & Void button visibility
        var $editCoaBtn = $('#kco-detail-btn-edit-coa');
        if ($editCoaBtn.length) {
            var canShowEditCoa = Boolean(permissions.can_edit_coa && !isVoid);
            $editCoaBtn.prop('hidden', !canShowEditCoa);
            if (canShowEditCoa) {
                var missingCoaDetail = isMissingCoa(detail);
                $('#kco-detail-btn-edit-coa-label').text(missingCoaDetail ? 'Lengkapi COA' : 'Edit COA');
                $editCoaBtn
                    .toggleClass('btn-warning', missingCoaDetail)
                    .toggleClass('btn-primary', !missingCoaDetail);
            }
        }

        var $voidBtn = $('#kco-detail-btn-void');
        if ($voidBtn.length) {
            $voidBtn.prop('hidden', !(permissions.can_void && !isVoid));
        }
    }

    function openDetailModal(id) {
        var cashoutId = Number(id || 0);
        if (cashoutId <= 0) {
            return;
        }

        detailState.currentId = cashoutId;
        detailState.currentRow = null;

        $('#kco-detail-voucher').text('Detail Transaksi Cashout');
        $('#kco-detail-subtitle').text('Memuat...');
        $('#kco-detail-status-badge').empty();
        $('#kco-detail-loading').prop('hidden', false);
        $('#kco-detail-error').prop('hidden', true).empty();
        $('#kco-detail-content').prop('hidden', true);
        $('#kco-detail-btn-edit-coa').prop('hidden', true);
        $('#kco-detail-btn-void').prop('hidden', true);

        $('#modal-cashout-detail').modal('show');

        $.ajax({
            url: urls.detail + '/' + cashoutId,
            type: 'GET',
            dataType: 'json'
        }).done(function (res) {
            updateToken(res);
            var detail = (res && res.data) || null;
            if (!res || !res.success || !detail) {
                $('#kco-detail-error').text((res && res.messages) || 'Detail transaksi cashout tidak ditemukan.').prop('hidden', false);
                return;
            }
            renderDetailModalContent(detail);
            $('#kco-detail-content').prop('hidden', false);
        }).fail(function (xhr) {
            $('#kco-detail-error').text(extractErrorMessage(xhr, 'Gagal memuat detail transaksi cashout.')).prop('hidden', false);
        }).always(function () {
            $('#kco-detail-loading').prop('hidden', true);
        });
    }

    function executeVoidCashout(id, voidReason) {
        return $.ajax({
            url: urls.void + '/' + id,
            type: 'POST',
            dataType: 'json',
            headers: csrfHeaders(),
            data: appendCsrf({ void_reason: voidReason })
        }).done(function (res) {
            updateToken(res);
            if (!res || !res.success) {
                notifyError('Gagal Void', (res && res.messages) || 'Gagal membatalkan cashout.');
                return;
            }
            notifySuccess('Cashout Di-void', res.messages || 'Transaksi cashout berhasil di-void.');
            if ($('#modal-cashout-detail').hasClass('show') && detailState.currentId === id && res.data) {
                renderDetailModalContent(res.data);
            }
            loadList();
        }).fail(function (xhr) {
            notifyError('Gagal Void', extractErrorMessage(xhr, 'Gagal membatalkan transaksi cashout.'));
        });
    }

    function promptVoidCashout(id, noVoucher) {
        var cashoutId = Number(id || 0);
        if (cashoutId <= 0 || !permissions.can_void) {
            return;
        }

        if (typeof Swal === 'undefined') {
            var reasonText = window.prompt('Masukkan alasan void untuk voucher ' + (noVoucher || '#' + cashoutId) + ':');
            if (reasonText && $.trim(reasonText)) {
                executeVoidCashout(cashoutId, $.trim(reasonText));
            }
            return;
        }

        Swal.fire({
            icon: 'warning',
            title: 'Void Transaksi Cashout?',
            html: 'Voucher <strong>' + escapeHtml(noVoucher || ('#' + cashoutId)) + '</strong> akan dibatalkan dan dikeluarkan dari realisasi biaya.',
            input: 'textarea',
            inputLabel: 'Alasan Void (Wajib)',
            inputPlaceholder: 'Contoh: Salah pilih kavling / nominal revisi / batal bayar...',
            inputAttributes: {
                maxlength: 255,
                'aria-label': 'Alasan void cashout'
            },
            showCancelButton: true,
            confirmButtonText: 'Ya, Void Cashout',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc2626',
            inputValidator: function (value) {
                if (!value || !$.trim(value)) {
                    return 'Alasan void wajib diisi!';
                }
                return null;
            }
        }).then(function (result) {
            if (result.isConfirmed && result.value) {
                executeVoidCashout(cashoutId, $.trim(result.value));
            }
        });
    }

    /* ======================================================================
       MODAL LENGKAPI / EDIT AKUN COA CASHOUT
       ====================================================================== */

    function showEditCoaError(message) {
        $('#kco-edit-coa-error').text(message || 'Periksa kembali pilihan akun COA.').prop('hidden', false);
        var $body = $('#modal-cashout-edit-coa .modal-body');
        if ($body.length) {
            $body.scrollTop(0);
        }
    }

    function clearEditCoaError() {
        $('#kco-edit-coa-error').prop('hidden', true).empty();
    }

    function setEditCoaLoading(loading) {
        $('#kco-edit-coa-loading').prop('hidden', !loading);
    }

    function updateEditCoaHint(mode) {
        var $hint = $('#kco-edit-coa-hint');
        $hint.removeClass('text-danger');
        if (mode === 'need_proyek') {
            $hint.text('Pilih proyek terlebih dahulu untuk menampilkan daftar akun COA Leaf aktif.');
            return;
        }
        if (mode === 'empty') {
            $hint.addClass('text-danger').text('Proyek ini belum memiliki akun COA Leaf aktif. Tambahkan akun di menu Master COA terlebih dahulu.');
            return;
        }
        $hint.text('Hanya akun COA Leaf aktif milik proyek terkait yang dapat dipilih.');
    }

    function populateEditCoaDropdowns(coaOptions, coaKasOptions, selectedCoaId, selectedCoaKasId, hasProyek) {
        var $modal = $('#modal-cashout-edit-coa');
        var coaList = Array.isArray(coaOptions) ? coaOptions : [];
        var coaKasList = Array.isArray(coaKasOptions) ? coaKasOptions : [];

        var $coa = $('#kco-edit-coa-akun');
        $coa.html(buildGroupedCoaOptionsHtml(coaList, '-- Pilih Akun COA Biaya --', selectedCoaId));
        $coa.prop('disabled', !hasProyek || coaList.length === 0);
        initSelect2($coa, {
            dropdownParent: $modal,
            placeholder: '-- Pilih Akun COA Biaya --'
        });

        var $coaKas = $('#kco-edit-coa-kas');
        $coaKas.html(buildGroupedCoaOptionsHtml(coaKasList, '-- Tidak ditentukan --', selectedCoaKasId));
        $coaKas.prop('disabled', !hasProyek);
        initSelect2($coaKas, {
            dropdownParent: $modal,
            allowClear: true,
            placeholder: '-- Tidak ditentukan --'
        });

        if (!hasProyek) {
            updateEditCoaHint('need_proyek');
        } else if (coaList.length === 0) {
            updateEditCoaHint('empty');
        } else {
            updateEditCoaHint('default');
        }

        $('#kco-edit-coa-submit').prop('disabled', !hasProyek || coaList.length === 0 || editCoaState.isSubmitting);
    }

    function loadEditCoaMetaForProject(proyekId, selectedCoaId, selectedCoaKasId) {
        var pid = Number(proyekId || 0);
        editCoaState.proyekId = pid;
        var reqSeq = ++editCoaState.metaReqSeq;

        if (pid <= 0) {
            editCoaState.coaOptions = [];
            editCoaState.coaKasOptions = [];
            setEditCoaLoading(false);
            populateEditCoaDropdowns([], [], '', '', false);
            return $.Deferred().resolve().promise();
        }

        clearEditCoaError();
        setEditCoaLoading(true);
        $('#kco-edit-coa-akun, #kco-edit-coa-kas, #kco-edit-coa-submit').prop('disabled', true);

        return $.ajax({
            url: urls.meta,
            type: 'GET',
            dataType: 'json',
            data: { id_proyek: pid }
        }).done(function (res) {
            updateToken(res);
            if (reqSeq !== editCoaState.metaReqSeq) {
                return;
            }
            var data = (res && res.data) || {};
            editCoaState.coaOptions = Array.isArray(data.coa_options) ? data.coa_options : [];
            editCoaState.coaKasOptions = Array.isArray(data.coa_kas_options) ? data.coa_kas_options : [];
            populateEditCoaDropdowns(editCoaState.coaOptions, editCoaState.coaKasOptions, selectedCoaId, selectedCoaKasId, true);
        }).fail(function (xhr) {
            if (reqSeq !== editCoaState.metaReqSeq) {
                return;
            }
            showEditCoaError(extractErrorMessage(xhr, 'Gagal memuat daftar akun COA proyek.'));
            populateEditCoaDropdowns([], [], '', '', false);
        }).always(function () {
            if (reqSeq === editCoaState.metaReqSeq) {
                setEditCoaLoading(false);
            }
        });
    }

    function populateAndShowEditCoaModal(row, fromDetail) {
        if (!row || row.status === 'void' || !permissions.can_edit_coa) {
            return;
        }

        var cashoutId = Number(row.id || 0);
        if (cashoutId <= 0) {
            return;
        }

        var missingCoa = isMissingCoa(row);
        editCoaState.cashoutId = cashoutId;
        editCoaState.row = row;
        editCoaState.isSubmitting = false;

        clearEditCoaError();
        $('#kco-edit-coa-id').val(String(cashoutId));
        $('#kco-edit-coa-heading').text(missingCoa ? 'Lengkapi Akun COA' : 'Edit Akun COA');
        $('#kco-edit-coa-subtitle').text((row.no_voucher || ('Cashout #' + cashoutId)) + ' · ' + formatTanggal(row.tanggal_bayar));
        $('#kco-edit-coa-submit').html('<i class="fas fa-save mr-50"></i>' + (missingCoa ? 'Simpan COA' : 'Perbarui COA'));

        $('#kco-edit-coa-voucher').text(row.no_voucher || ('#' + cashoutId));
        $('#kco-edit-coa-tanggal').text(formatTanggal(row.tanggal_bayar));
        $('#kco-edit-coa-item').text(row.nama_item || row.item || '-');
        $('#kco-edit-coa-total').text(formatRupiah(row.total || 0));
        $('#kco-edit-coa-penerima').text(row.penerima || '-');
        $('#kco-edit-coa-target').text(row.kavling_summary || (row.target_type === 'umum' ? 'Biaya Umum Proyek' : '-'));

        var resolvedProyekId = Number(row.id_proyek || 0);
        editCoaState.needsProyekSelection = resolvedProyekId <= 0;

        if (resolvedProyekId > 0) {
            $('#kco-edit-coa-proyek-group').prop('hidden', true);
            $('#kco-edit-coa-proyek-static').prop('hidden', false);
            $('#kco-edit-coa-proyek-name').text(row.nama_proyek || ('Proyek #' + resolvedProyekId));
            loadEditCoaMetaForProject(resolvedProyekId, row.id_coa || '', row.id_coa_kas || '');
        } else {
            $('#kco-edit-coa-proyek-static').prop('hidden', true);
            $('#kco-edit-coa-proyek-group').prop('hidden', false);
            $('#kco-edit-coa-proyek').val('');
            populateEditCoaDropdowns([], [], '', '', false);
        }

        var showEditModal = function () {
            $('#modal-cashout-edit-coa').modal('show');
        };

        if (fromDetail && $('#modal-cashout-detail').hasClass('show')) {
            editCoaState.reopenDetailOnHide = true;
            $('#modal-cashout-detail').one('hidden.bs.modal', showEditModal).modal('hide');
        } else {
            editCoaState.reopenDetailOnHide = false;
            showEditModal();
        }
    }

    function openEditCoaModal(id, rowSource, fromDetail) {
        var cashoutId = Number(id || 0);
        if (cashoutId <= 0 || !permissions.can_edit_coa) {
            return;
        }

        var row = rowSource || listState.rowMap[cashoutId] || null;
        if (row && row.status === 'void') {
            notifyWarning('Transaksi Void', 'Transaksi yang sudah di-void tidak dapat diubah COA-nya.');
            return;
        }

        if (!row || (!row.id_proyek && Number(row.kavling_count || 0) > 0)) {
            $.ajax({
                url: urls.detail + '/' + cashoutId,
                type: 'GET',
                dataType: 'json'
            }).done(function (res) {
                updateToken(res);
                var detail = (res && res.data) || null;
                if (!res || !res.success || !detail) {
                    notifyError('Data Tidak Ditemukan', (res && res.messages) || 'Detail cashout tidak ditemukan.');
                    return;
                }
                populateAndShowEditCoaModal(detail, Boolean(fromDetail));
            }).fail(function (xhr) {
                notifyError('Gagal Memuat', extractErrorMessage(xhr, 'Gagal memuat detail transaksi cashout.'));
            });
            return;
        }

        populateAndShowEditCoaModal(row, Boolean(fromDetail));
    }

    function submitEditCoaForm(event) {
        event.preventDefault();
        clearEditCoaError();

        if (!permissions.can_edit_coa || editCoaState.isSubmitting || editCoaState.cashoutId <= 0) {
            return;
        }

        var proyekId = editCoaState.needsProyekSelection
            ? Number($('#kco-edit-coa-proyek').val() || 0)
            : Number(editCoaState.proyekId || 0);
        var coaId = Number($('#kco-edit-coa-akun').val() || 0);
        var coaKasId = Number($('#kco-edit-coa-kas').val() || 0);

        if (editCoaState.needsProyekSelection && proyekId <= 0) {
            showEditCoaError('Proyek wajib dipilih untuk transaksi historis yang belum memiliki proyek.');
            $('#kco-edit-coa-proyek').trigger('focus');
            return;
        }
        if (coaId <= 0) {
            showEditCoaError('Akun COA biaya wajib dipilih.');
            return;
        }

        var payload = {
            id_coa: String(coaId),
            id_coa_kas: coaKasId > 0 ? String(coaKasId) : ''
        };
        if (editCoaState.needsProyekSelection && proyekId > 0) {
            payload.id_proyek = String(proyekId);
        }

        editCoaState.isSubmitting = true;
        var $btn = $('#kco-edit-coa-submit');
        var originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-50"></span>Menyimpan...');

        $.ajax({
            url: urls.updateCoa + '/' + editCoaState.cashoutId,
            type: 'POST',
            dataType: 'json',
            headers: csrfHeaders(),
            data: appendCsrf(payload)
        }).done(function (res) {
            updateToken(res);
            if (!res || !res.success) {
                showEditCoaError((res && res.messages) || 'Gagal memperbarui akun COA cashout.');
                return;
            }

            if (res.data) {
                listState.rowMap[editCoaState.cashoutId] = res.data;
                if (detailState.currentId === editCoaState.cashoutId) {
                    detailState.currentRow = res.data;
                    renderDetailModalContent(res.data);
                }
            }

            $('#modal-cashout-edit-coa').data('isConfirmedClose', true).modal('hide');
            notifySuccess('COA Diperbarui', res.messages || 'Akun COA cashout berhasil diperbarui.');
            loadList();
        }).fail(function (xhr) {
            showEditCoaError(extractErrorMessage(xhr, 'Gagal memperbarui akun COA cashout.'));
        }).always(function () {
            editCoaState.isSubmitting = false;
            $btn.html(originalHtml).prop('disabled', false);
        });
    }

    /* ======================================================================
       MODAL FORM CASHOUT (BAGIAN 1-4 + PREFILL + VALIDASI)
       ====================================================================== */

    function showFormError(message) {
        $('#kco-form-error').text(message || 'Periksa kembali input Anda.').prop('hidden', false);
        var $body = $('#modal-cashout-form .modal-body');
        if ($body.length) {
            $body.scrollTop(0);
        }
    }

    function clearFormError() {
        $('#kco-form-error').prop('hidden', true).empty();
    }

    function showFormPrefillInfo(messages) {
        if (!messages || messages.length === 0) {
            $('#kco-form-prefill-info').prop('hidden', true).empty();
            return;
        }
        var html = '<strong><i class="fas fa-info-circle mr-25"></i>Informasi Prefill Sumber Departemen:</strong><ul class="mb-0 mt-25 pl-1">';
        messages.forEach(function (m) {
            html += '<li>' + escapeHtml(m) + '</li>';
        });
        html += '</ul>';
        $('#kco-form-prefill-info').html(html).prop('hidden', false);
    }

    function getFormTotal() {
        return parseAmount($('#kco-form-total').val());
    }

    function computeAutoEqualAllocations(total, count) {
        var totalNum = round2(total);
        var totalCents = Math.round(totalNum * 100);
        if (count <= 0 || totalCents <= 0) {
            var emptyRes = [];
            for (var j = 0; j < count; j++) {
                emptyRes.push(0);
            }
            return emptyRes;
        }

        var baseNominal = Math.floor(totalCents / count) / 100;
        var allocatedSoFar = 0;
        var result = [];

        for (var i = 0; i < count; i++) {
            var rowNominal;
            if (i === count - 1) {
                rowNominal = round2(totalNum - allocatedSoFar);
            } else {
                rowNominal = round2(baseNominal);
                allocatedSoFar = round2(allocatedSoFar + rowNominal);
            }
            result.push(rowNominal);
        }
        return result;
    }

    function populateItemDropdown(selectedItemId) {
        var $select = $('#kco-form-item');
        var items = Array.isArray(formState.meta.list_item_cashout) ? formState.meta.list_item_cashout : [];
        var html = '<option value="">-- Pilih Item Pengeluaran --</option>';

        items.forEach(function (item) {
            var id = Number(item.id_item_cashout || 0);
            var isSelected = Number(selectedItemId || 0) === id && id > 0;
            var hasDefault = item.id_coa && Number(item.coa_is_active) !== 0;
            var suffix = hasDefault && item.no_akun ? ' [' + item.no_akun + ']' : '';
            html += '<option value="' + id + '"' + (isSelected ? ' selected' : '') + '>' +
                escapeHtml((item.nama_item || ('Item #' + id)) + suffix) +
                '</option>';
        });

        $select.html(html);
        initSelect2($select, {
            dropdownParent: $('#modal-cashout-form'),
            placeholder: '-- Pilih Item Pengeluaran --'
        });
    }

    function populateFormCoaDropdowns(selectedCoaId, selectedCoaKasId) {
        var coaOpts = Array.isArray(formState.meta.coa_options) ? formState.meta.coa_options : [];
        var coaKasOpts = Array.isArray(formState.meta.coa_kas_options) ? formState.meta.coa_kas_options : [];

        var $coa = $('#kco-form-coa');
        $coa.html(buildGroupedCoaOptionsHtml(coaOpts, '-- Pilih Akun COA Biaya --', selectedCoaId));
        initSelect2($coa, {
            dropdownParent: $('#modal-cashout-form'),
            placeholder: '-- Pilih Akun COA Biaya --'
        });

        var $coaKas = $('#kco-form-coa-kas');
        $coaKas.html(buildGroupedCoaOptionsHtml(coaKasOpts, '-- Tidak ditentukan --', selectedCoaKasId));
        initSelect2($coaKas, {
            dropdownParent: $('#modal-cashout-form'),
            allowClear: true,
            placeholder: '-- Tidak ditentukan --'
        });

        updateCoaHintMessage(coaOpts.length === 0 ? 'empty' : (formState.coaAutoMatched ? 'auto' : 'default'));
    }

    function updateCoaHintMessage(mode, itemLabel, coaLabel) {
        var $hint = $('#kco-form-coa-hint');
        $hint.removeClass('is-auto text-danger');

        if (mode === 'empty') {
            $hint.addClass('text-danger').text('Proyek ini belum memiliki akun COA Leaf aktif. Tambahkan/import akun di menu Master COA terlebih dahulu.');
            return;
        }
        if (mode === 'auto') {
            $hint.addClass('is-auto').html(
                '<i class="fas fa-magic mr-25"></i>Otomatis terisi dari default item <strong>' + escapeHtml(itemLabel || '') + '</strong> (' + escapeHtml(coaLabel || '') + ').'
            );
            return;
        }
        if (mode === 'inactive_default') {
            $hint.text('COA default pada item ini sedang nonaktif. Silakan pilih akun COA Leaf aktif secara manual.');
            return;
        }
        $hint.text('Hanya akun COA Leaf aktif milik proyek terpilih yang dapat dipilih.');
    }

    function applyDefaultCoaForSelectedItem() {
        var itemId = Number($('#kco-form-item').val() || 0);
        if (itemId <= 0) {
            return;
        }

        var items = Array.isArray(formState.meta.list_item_cashout) ? formState.meta.list_item_cashout : [];
        var found = items.find(function (it) {
            return Number(it.id_item_cashout) === itemId;
        });
        if (!found) {
            return;
        }

        if (found.id_coa) {
            var coaExists = (formState.meta.coa_options || []).some(function (c) {
                return Number(c.id) === Number(found.id_coa);
            });
            if (coaExists && Number(found.coa_is_active) !== 0) {
                formState.coaAutoMatched = true;
                $('#kco-form-coa').val(String(found.id_coa)).trigger('change.select2');
                updateCoaHintMessage('auto', found.nama_item, (found.no_akun || '') + ' - ' + (found.nama_akun || ''));
                return;
            }
            updateCoaHintMessage('inactive_default');
            return;
        }

        if (formState.coaAutoMatched) {
            formState.coaAutoMatched = false;
            $('#kco-form-coa').val('').trigger('change.select2');
        }
        updateCoaHintMessage('default');
    }

    function populateClusterJalanDropdowns(selectedClusterId, selectedJalanId) {
        var clusters = Array.isArray(formState.meta.cluster_options) ? formState.meta.cluster_options : [];
        var jalans = Array.isArray(formState.meta.jalan_options) ? formState.meta.jalan_options : [];

        var clusterHtml = '<option value="">Semua Cluster</option>';
        clusters.forEach(function (c) {
            var cid = Number(c.id_cluster || 0);
            clusterHtml += '<option value="' + cid + '"' + (Number(selectedClusterId || 0) === cid ? ' selected' : '') + '>' +
                escapeHtml(c.nama_cluster || ('Cluster #' + cid)) +
                '</option>';
        });
        $('#kco-form-cluster').html(clusterHtml);

        populateJalanDropdownFiltered(selectedClusterId, selectedJalanId, jalans);
    }

    function populateJalanDropdownFiltered(clusterId, selectedJalanId, jalansSource) {
        var jalans = Array.isArray(jalansSource) ? jalansSource : (formState.meta.jalan_options || []);
        var cidNum = Number(clusterId || 0);
        var filtered = cidNum > 0
            ? jalans.filter(function (j) { return Number(j.id_cluster) === cidNum; })
            : jalans;

        var jalanHtml = '<option value="">Semua Jalan</option>';
        filtered.forEach(function (j) {
            var jid = Number(j.id_jalan || 0);
            jalanHtml += '<option value="' + jid + '"' + (Number(selectedJalanId || 0) === jid ? ' selected' : '') + '>' +
                escapeHtml(j.nama_jalan || ('Jalan #' + jid)) +
                '</option>';
        });
        $('#kco-form-jalan').html(jalanHtml);
    }

    function renderKavlingSelectOptions() {
        var $select = $('#kco-form-kavling');
        var selectedMap = {};
        formState.selectedKavlingIds.forEach(function (id) {
            selectedMap[Number(id)] = true;
        });

        var combinedList = [];
        var seen = {};
        (formState.kavlingList || []).forEach(function (k) {
            var kid = Number(k.id_kavling || 0);
            if (kid > 0 && !seen[kid]) {
                seen[kid] = true;
                combinedList.push(k);
            }
        });

        // Pertahankan kavling yang sudah ter-select meskipun filter cluster/jalan diubah
        formState.selectedKavlingIds.forEach(function (kid) {
            if (!seen[kid] && formState.kavlingMap[kid]) {
                seen[kid] = true;
                combinedList.push(formState.kavlingMap[kid]);
            }
        });

        var groups = {};
        var groupOrder = [];
        combinedList.forEach(function (k) {
            var gKey = k.nama_cluster ? String(k.nama_cluster) : 'Lainnya';
            if (!groups[gKey]) {
                groups[gKey] = [];
                groupOrder.push(gKey);
            }
            groups[gKey].push(k);
        });

        var html = '';
        groupOrder.forEach(function (gKey) {
            html += '<optgroup label="' + escapeHtml(gKey) + '">';
            groups[gKey].forEach(function (k) {
                var kid = Number(k.id_kavling || 0);
                var hasKonsumen = Boolean(k.has_konsumen);
                var isSelected = Boolean(selectedMap[kid]);
                var baseLabel = k.kavling_label || ('Kavling #' + kid);
                var label = hasKonsumen
                    ? (baseLabel + (k.nama_konsumen ? ' — ' + k.nama_konsumen : ''))
                    : (baseLabel + ' (Belum ada konsumen)');

                html += '<option value="' + kid + '"' +
                    (isSelected ? ' selected' : '') + '>' +
                    escapeHtml(label) +
                    '</option>';
            });
            html += '</optgroup>';
        });

        $select.html(html);
        initSelect2($select, {
            dropdownParent: $('#modal-cashout-form'),
            placeholder: 'Pilih 1 atau beberapa kavling (kosongkan untuk Biaya Umum Proyek)',
            allowClear: true,
            closeOnSelect: false
        });
    }

    function loadKavlingOptionsForModal(preserveSelection) {
        var proyekId = Number(formState.proyekId || 0);
        var reqSeq = ++formState.kavlingReqSeq;

        if (proyekId <= 0) {
            formState.kavlingList = [];
            if (!preserveSelection) {
                formState.kavlingMap = {};
                formState.selectedKavlingIds = [];
                formState.manualNominals = {};
            }
            renderKavlingSelectOptions();
            renderTargetAllocationPreview();
            return $.Deferred().resolve().promise();
        }

        $('#kco-kavling-loading').prop('hidden', false);

        return $.ajax({
            url: urls.kavlingOptions,
            type: 'GET',
            dataType: 'json',
            data: {
                id_proyek: proyekId,
                id_cluster: $('#kco-form-cluster').val() || '',
                id_jalan: $('#kco-form-jalan').val() || ''
            }
        }).done(function (res) {
            updateToken(res);
            if (reqSeq !== formState.kavlingReqSeq) {
                return;
            }
            var data = (res && res.data) || {};
            var kavlings = Array.isArray(data.kavlings) ? data.kavlings : [];
            formState.kavlingList = kavlings;
            kavlings.forEach(function (k) {
                formState.kavlingMap[Number(k.id_kavling)] = k;
            });

            if (!preserveSelection) {
                formState.selectedKavlingIds = [];
                formState.manualNominals = {};
            }

            renderKavlingSelectOptions();
            renderTargetAllocationPreview();
        }).fail(function (xhr) {
            if (reqSeq !== formState.kavlingReqSeq) {
                return;
            }
            showFormError(extractErrorMessage(xhr, 'Gagal memuat daftar opsi kavling proyek.'));
        }).always(function () {
            if (reqSeq === formState.kavlingReqSeq) {
                $('#kco-kavling-loading').prop('hidden', true);
            }
        });
    }

    function loadFormProjectDependencies(proyekId) {
        var pid = Number(proyekId || 0);
        formState.proyekId = pid;
        var reqSeq = ++formState.metaReqSeq;

        formState.kavlingList = [];
        formState.kavlingMap = {};
        formState.selectedKavlingIds = [];
        formState.manualNominals = {};
        formState.allocationMode = 'auto_equal';
        formState.pickerLoadedProyekId = null;
        formState.pickerSources = [];
        $('#kco-mode-auto').prop('checked', true);

        if (pid <= 0) {
            formState.meta = {
                list_item_cashout: formState.meta.list_item_cashout || [],
                coa_options: [],
                coa_kas_options: [],
                cluster_options: [],
                jalan_options: []
            };
            populateItemDropdown('');
            populateFormCoaDropdowns('', '');
            populateClusterJalanDropdowns('', '');
            renderKavlingSelectOptions();
            renderTargetAllocationPreview();
            syncSubmitButtonState();
            return $.Deferred().resolve().promise();
        }

        var metaPromise = $.ajax({
            url: urls.meta,
            type: 'GET',
            dataType: 'json',
            data: { id_proyek: pid }
        }).done(function (res) {
            updateToken(res);
            if (reqSeq !== formState.metaReqSeq) {
                return;
            }
            if (res && res.success && res.data) {
                formState.meta = {
                    list_item_cashout: Array.isArray(res.data.list_item_cashout) ? res.data.list_item_cashout : [],
                    coa_options: Array.isArray(res.data.coa_options) ? res.data.coa_options : [],
                    coa_kas_options: Array.isArray(res.data.coa_kas_options) ? res.data.coa_kas_options : [],
                    cluster_options: Array.isArray(res.data.cluster_options) ? res.data.cluster_options : [],
                    jalan_options: Array.isArray(res.data.jalan_options) ? res.data.jalan_options : []
                };
                formState.coaAutoMatched = false;
                populateItemDropdown($('#kco-form-item').val() || '');
                populateFormCoaDropdowns('', '');
                populateClusterJalanDropdowns('', '');
                applyDefaultCoaForSelectedItem();
            }
        }).fail(function (xhr) {
            if (reqSeq === formState.metaReqSeq) {
                showFormError(extractErrorMessage(xhr, 'Gagal memuat metadata COA proyek.'));
            }
        });

        var kavlingPromise = loadKavlingOptionsForModal(false);

        return $.when(metaPromise, kavlingPromise);
    }

    function getAllocationValidationState() {
        var ids = formState.selectedKavlingIds;
        var total = getFormTotal();

        if (ids.length <= 1) {
            return {
                isBalanced: true,
                hasInvalidManualRow: false,
                sum: total,
                diff: 0
            };
        }

        if (formState.allocationMode === 'auto_equal') {
            var autoVals = computeAutoEqualAllocations(total, ids.length);
            var autoSum = 0;
            autoVals.forEach(function (v) { autoSum = round2(autoSum + v); });
            return {
                isBalanced: total > 0 && Math.abs(total - autoSum) < 0.005,
                hasInvalidManualRow: false,
                sum: autoSum,
                diff: round2(total - autoSum)
            };
        }

        var manualSum = 0;
        var hasInvalidRow = false;
        ids.forEach(function (kid) {
            var val = round2(formState.manualNominals[kid] || 0);
            if (val <= 0) {
                hasInvalidRow = true;
            }
            manualSum = round2(manualSum + val);
        });

        var diff = round2(total - manualSum);
        return {
            isBalanced: total > 0 && !hasInvalidRow && Math.abs(diff) < 0.005,
            hasInvalidManualRow: hasInvalidRow,
            sum: manualSum,
            diff: diff
        };
    }

    function updateDiffIndicator() {
        if (formState.selectedKavlingIds.length < 2) {
            syncSubmitButtonState();
            return;
        }

        var total = getFormTotal();
        var state = getAllocationValidationState();
        var $bar = $('#kco-diff-indicator');

        $('#kco-diff-summary').text(
            'Total Alokasi: ' + formatRupiah(state.sum) + ' dari Total Cashout: ' + formatRupiah(total)
        );

        if (state.isBalanced) {
            $bar.removeClass('kco-diff-bar--invalid').addClass('kco-diff-bar--valid');
            $('#kco-diff-status').html('<i class="fas fa-check-circle mr-25"></i>Selisih = Rp 0 (Seimbang)');
        } else {
            $bar.removeClass('kco-diff-bar--valid').addClass('kco-diff-bar--invalid');
            var errMsg = '';
            if (total <= 0) {
                errMsg = 'Total Nominal Cashout harus > Rp 0';
            } else if (Math.abs(state.diff) >= 0.005) {
                errMsg = 'Selisih: ' + formatRupiah(Math.abs(state.diff)) +
                    (state.diff > 0 ? ' (Kurang alokasi)' : ' (Kelebihan alokasi)');
            } else if (state.hasInvalidManualRow) {
                errMsg = 'Setiap baris kavling wajib memiliki nominal > Rp 0';
            }
            $('#kco-diff-status').html('<i class="fas fa-exclamation-triangle mr-25"></i>' + escapeHtml(errMsg));
        }

        syncSubmitButtonState();
    }

    function renderTargetAllocationPreview() {
        var ids = formState.selectedKavlingIds;
        var total = getFormTotal();

        if (ids.length === 0) {
            $('#kco-umum-total-label').text(formatRupiah(total));
            $('#kco-umum-preview').prop('hidden', false);
            $('#kco-single-preview').prop('hidden', true);
            $('#kco-multi-preview').prop('hidden', true);
            syncSubmitButtonState();
            return;
        }

        if (ids.length === 1) {
            var k = formState.kavlingMap[ids[0]] || {};
            var kLabel = (k.kavling_label || ('Kavling #' + ids[0])) + (k.nama_konsumen ? ' (' + k.nama_konsumen + ')' : '');
            $('#kco-single-total-label').text(formatRupiah(total));
            $('#kco-single-kavling-label').text(kLabel);
            $('#kco-umum-preview').prop('hidden', true);
            $('#kco-single-preview').prop('hidden', false);
            $('#kco-multi-preview').prop('hidden', true);
            syncSubmitButtonState();
            return;
        }

        $('#kco-umum-preview').prop('hidden', true);
        $('#kco-single-preview').prop('hidden', true);
        $('#kco-multi-preview').prop('hidden', false);

        var isManual = formState.allocationMode === 'manual';
        $('#kco-btn-fill-equal').prop('hidden', !isManual);
        $('#kco-mode-auto').prop('checked', !isManual);
        $('#kco-mode-manual').prop('checked', isManual);

        var autoNominals = computeAutoEqualAllocations(total, ids.length);
        var html = ids.map(function (kid, idx) {
            var k = formState.kavlingMap[kid] || {};
            var kavLabel = k.kavling_label || ('Kavling #' + kid);
            var subMeta = (k.nama_cluster || '-') + ' · ' + (k.nama_konsumen || 'Belum ada konsumen');
            var nominalCell = '';

            if (isManual) {
                var manualVal = formState.manualNominals[kid];
                var formattedVal = manualVal > 0 ? formatInputNumber(manualVal) : '';
                nominalCell =
                    '<input type="text" inputmode="decimal" class="form-control form-control-sm kco-alloc-input" data-kavling-id="' + kid + '" value="' + escapeHtml(formattedVal) + '" placeholder="0">';
            } else {
                nominalCell =
                    '<span class="kco-money text-dark">' + escapeHtml(formatRupiah(autoNominals[idx] || 0)) + '</span>';
            }

            return (
                '<tr data-kavling-id="' + kid + '">' +
                    '<td>' + (idx + 1) + '</td>' +
                    '<td class="font-weight-bold">' + escapeHtml(kavLabel) + '</td>' +
                    '<td class="text-muted small">' + escapeHtml(subMeta) + '</td>' +
                    '<td class="text-right">' + nominalCell + '</td>' +
                '</tr>'
            );
        }).join('');

        $('#kco-alloc-body').html(html);
        updateDiffIndicator();
    }

    /* ======================================================================
       BAGIAN 3: SUMBER PEMBAYARAN DEPARTEMEN (PICKER & TABEL TAUTAN)
       ====================================================================== */

    function sourceKey(src) {
        return String(src.source_type || '') + ':' + String(src.source_id || '');
    }

    function buildSourceKavlingTooltip(src) {
        var allocs = Array.isArray(src && src.allocations) ? src.allocations : [];
        if (allocs.length > 0) {
            return allocs.map(function (a) {
                var lbl = a.kavling_label || ('Kavling #' + (a.id_kavling || ''));
                var nom = Number(a.nominal_alokasi || 0);
                return nom > 0 ? (lbl + ' (' + formatRupiah(nom) + ')') : lbl;
            }).join(' | ');
        }
        return (src && src.kavling_label) ? String(src.kavling_label) : '';
    }

    function renderSourceSubkonMetaHtml(src, extraClass) {
        if (!src) {
            return '';
        }
        var parts = [];
        if (src.nomor_surat) {
            parts.push('SPK: ' + src.nomor_surat);
        }
        var subkonName = src.nama_subkon || src.penerima || '';
        if (subkonName) {
            parts.push('Subkon: ' + subkonName);
        }
        if (parts.length === 0) {
            return '';
        }
        var cls = 'small text-muted' + (extraClass ? (' ' + extraClass) : '');
        return '<div class="' + cls + '">' + escapeHtml(parts.join(' · ')) + '</div>';
    }

    function renderMultiKavlingBadgeHtml(src) {
        if (!src) {
            return '';
        }
        var allocs = Array.isArray(src.allocations) ? src.allocations : [];
        var kavCount = Number(src.kavling_count || allocs.length || 0);
        var isMulti = Boolean(src.is_multi_kavling) || kavCount > 1;
        if (!isMulti) {
            return '';
        }
        var unitCount = kavCount > 1 ? kavCount : allocs.length;
        var tooltip = buildSourceKavlingTooltip(src);
        var label = 'Multi-Kavling' + (unitCount > 0 ? (' (' + unitCount + ' unit)') : '');
        return '<span class="kco-badge kco-badge--umum mt-25"' +
            (tooltip ? (' title="' + escapeHtml(tooltip) + '"') : '') +
            '><i class="fas fa-layer-group" aria-hidden="true"></i>' + escapeHtml(label) + '</span>';
    }

    function computeSourceKavlingBreakdown(src) {
        if (!src) {
            return [];
        }
        var covered = round2(src.nominal_covered != null ? src.nominal_covered : (src.nominal_sisa || 0));
        var nominalSumber = round2(src.nominal_sumber != null ? src.nominal_sumber : (src.nominal || covered));
        var rawAllocs = Array.isArray(src.allocations) ? src.allocations : [];
        var validAllocs = rawAllocs.filter(function (a) {
            return Number((a && a.id_kavling) || 0) > 0;
        });

        if (validAllocs.length > 0) {
            var allocSum = 0;
            validAllocs.forEach(function (a) {
                allocSum = round2(allocSum + round2(a.nominal_alokasi || 0));
            });

            var useExactAlloc = allocSum > 0 &&
                Math.abs(covered - allocSum) < 0.005 &&
                Math.abs(covered - nominalSumber) < 0.005;

            var runningSum = 0;
            var autoFallback = (!useExactAlloc && allocSum <= 0)
                ? computeAutoEqualAllocations(covered, validAllocs.length)
                : null;

            return validAllocs.map(function (a, idx) {
                var kid = Number(a.id_kavling || 0);
                if (kid > 0 && !formState.kavlingMap[kid]) {
                    formState.kavlingMap[kid] = {
                        id_kavling: kid,
                        kavling_label: a.kavling_label || ('Kavling #' + kid),
                        nama_cluster: a.nama_cluster || '',
                        nama_konsumen: a.nama_konsumen || '',
                        has_konsumen: Boolean(a.nama_konsumen)
                    };
                }

                var val = 0;
                if (useExactAlloc) {
                    val = round2(a.nominal_alokasi || 0);
                } else if (autoFallback) {
                    val = round2(autoFallback[idx] || 0);
                } else if (idx === validAllocs.length - 1) {
                    val = round2(Math.max(0, covered - runningSum));
                } else {
                    var ratio = round2(a.nominal_alokasi || 0) / allocSum;
                    val = round2(covered * ratio);
                    runningSum = round2(runningSum + val);
                }

                return {
                    id_kavling: kid,
                    nominal_alokasi: val
                };
            });
        }

        var scalarKid = Number(src.id_kavling || 0);
        if (scalarKid > 0) {
            if (!formState.kavlingMap[scalarKid] && src.kavling_label) {
                formState.kavlingMap[scalarKid] = {
                    id_kavling: scalarKid,
                    kavling_label: src.kavling_label,
                    nama_cluster: src.nama_cluster || '',
                    nama_konsumen: src.nama_konsumen || '',
                    has_konsumen: Boolean(src.nama_konsumen)
                };
            }
            return [{
                id_kavling: scalarKid,
                nominal_alokasi: covered
            }];
        }

        return [];
    }

    function applySourcesPrefillMetadataAndAllocations(sources, options) {
        var opts = options || {};
        var list = Array.isArray(sources) ? sources : [];

        // 1. Total Nominal Cashout
        var sumCov = 0;
        list.forEach(function (s) {
            sumCov = round2(sumCov + round2(s.nominal_covered != null ? s.nominal_covered : (s.nominal_sisa || 0)));
        });
        if (list.length > 0 && (opts.overwriteTotal || getFormTotal() <= 0 || formState.totalAutoFilledFromSources)) {
            $('#kco-form-total').val(formatInputNumber(sumCov));
            formState.totalAutoFilledFromSources = true;
        }

        // 2. Penerima / Vendor
        if (!$.trim($('#kco-form-penerima').val() || '')) {
            for (var pIdx = 0; pIdx < list.length; pIdx++) {
                var pen = $.trim(list[pIdx].penerima || list[pIdx].nama_subkon || '');
                if (pen) {
                    $('#kco-form-penerima').val(pen);
                    break;
                }
            }
        }

        // 3. Suggested Item Pengeluaran & Default COA
        if (!Number($('#kco-form-item').val() || 0)) {
            for (var iIdx = 0; iIdx < list.length; iIdx++) {
                var suggestedItemId = Number(list[iIdx].suggested_item_cashout_id || 0);
                if (suggestedItemId > 0 && $('#kco-form-item option[value="' + suggestedItemId + '"]').length > 0) {
                    $('#kco-form-item').val(String(suggestedItemId)).trigger('change.select2');
                    applyDefaultCoaForSelectedItem();
                    break;
                }
            }
        }

        // 4. Keterangan ringkas
        if (!$.trim($('#kco-form-keterangan').val() || '')) {
            var ket = buildDefaultPrefillKeterangan(list);
            if (ket) {
                $('#kco-form-keterangan').val(ket);
            }
        }

        // 5. Target Kavling & Breakdown Alokasi Multi-Kavling
        var kavlingTotals = {};
        var preselectKids = [];
        var hasSourceWithoutKavling = false;

        list.forEach(function (src) {
            var breakdown = computeSourceKavlingBreakdown(src);
            if (breakdown.length === 0) {
                hasSourceWithoutKavling = true;
                return;
            }
            breakdown.forEach(function (item) {
                var kid = Number(item.id_kavling || 0);
                if (kid <= 0) {
                    return;
                }
                if (!Object.prototype.hasOwnProperty.call(kavlingTotals, kid)) {
                    kavlingTotals[kid] = 0;
                    preselectKids.push(kid);
                }
                kavlingTotals[kid] = round2(kavlingTotals[kid] + round2(item.nominal_alokasi || 0));
            });
        });

        if (opts.replaceKavlings) {
            formState.selectedKavlingIds = preselectKids;
        } else {
            var mergedKids = formState.selectedKavlingIds.slice();
            preselectKids.forEach(function (kid) {
                if (mergedKids.indexOf(kid) === -1) {
                    mergedKids.push(kid);
                }
            });
            formState.selectedKavlingIds = mergedKids;
        }

        var formTotal = getFormTotal();
        var sumKav = 0;
        formState.selectedKavlingIds.forEach(function (kid) {
            sumKav = round2(sumKav + round2(kavlingTotals[kid] || 0));
        });

        var allSelectedCoveredBySources = formState.selectedKavlingIds.every(function (kid) {
            return Object.prototype.hasOwnProperty.call(kavlingTotals, kid);
        });

        if (
            formState.selectedKavlingIds.length >= 2 &&
            !hasSourceWithoutKavling &&
            allSelectedCoveredBySources &&
            formTotal > 0 &&
            Math.abs(sumKav - formTotal) < 0.005
        ) {
            formState.allocationMode = 'manual';
            formState.manualNominals = kavlingTotals;
        } else if (opts.replaceKavlings) {
            formState.allocationMode = 'auto_equal';
            formState.manualNominals = {};
        }

        renderKavlingSelectOptions();
        renderTargetAllocationPreview();
    }

    function getSourcesValidationState() {
        var totalCashout = getFormTotal();
        var totalCovered = 0;
        var errorMsg = '';

        if (formState.sources.length === 0) {
            return { isValid: true, totalCovered: 0, errorMessage: '' };
        }

        formState.sources.forEach(function (src) {
            var cov = round2(src.nominal_covered || 0);
            var sisa = round2(src.nominal_sisa || 0);
            totalCovered = round2(totalCovered + cov);

            if (cov <= 0) {
                errorMsg = 'Setiap sumber departemen harus memiliki nominal dicover > Rp 0.';
            } else if (cov > sisa + 0.005) {
                errorMsg = 'Nominal dicover pada ' + (src.item_label || sourceKey(src)) + ' melebihi sisa tersedia (' + formatRupiah(sisa) + ').';
            }
        });

        if (!errorMsg && totalCashout > 0 && totalCovered > totalCashout + 0.005) {
            errorMsg = 'Total nominal sumber dicover (' + formatRupiah(totalCovered) + ') melebihi Total Cashout (' + formatRupiah(totalCashout) + ').';
        }

        return {
            isValid: errorMsg === '',
            totalCovered: totalCovered,
            errorMessage: errorMsg
        };
    }

    function updateSourcesSummary() {
        if (formState.sources.length === 0) {
            syncSubmitButtonState();
            return;
        }
        var totalCashout = getFormTotal();
        var valState = getSourcesValidationState();

        $('#kco-sources-total-covered').text(formatRupiah(valState.totalCovered));
        $('#kco-sources-total-cashout').text(formatRupiah(totalCashout));

        if (valState.errorMessage) {
            $('#kco-sources-warning').text(valState.errorMessage).prop('hidden', false);
        } else {
            $('#kco-sources-warning').prop('hidden', true).empty();
        }
        syncSubmitButtonState();
    }

    function renderLinkedSourcesTable() {
        if (formState.sources.length === 0) {
            $('#kco-sources-body').empty();
            $('#kco-sources-table-wrap').prop('hidden', true);
            $('#kco-sources-empty').prop('hidden', false);
            updateSourcesSummary();
            return;
        }

        $('#kco-sources-empty').prop('hidden', true);
        $('#kco-sources-table-wrap').prop('hidden', false);

        var html = formState.sources.map(function (src) {
            var key = sourceKey(src);
            var kavText = src.kavling_label || '-';
            if (src.nama_konsumen) {
                kavText += ' · ' + src.nama_konsumen;
            }
            var subkonMetaHtml = renderSourceSubkonMetaHtml(src, '');
            var multiBadgeHtml = renderMultiKavlingBadgeHtml(src);
            var valFormatted = Number(src.nominal_covered || 0) > 0 ? formatInputNumber(src.nominal_covered) : '';

            return (
                '<tr data-key="' + escapeHtml(key) + '">' +
                    '<td>' +
                        '<span class="kco-badge kco-badge--kavling">' + escapeHtml(src.departemen_label || src.source_type || '-') + '</span>' +
                        '<div class="small text-muted mt-25">#' + Number(src.source_id || 0) + '</div>' +
                    '</td>' +
                    '<td>' +
                        '<div class="font-weight-bold">' + escapeHtml(src.item_label || '-') + '</div>' +
                        subkonMetaHtml +
                        '<div class="small text-muted">' + escapeHtml(formatTanggal(src.tanggal)) + '</div>' +
                    '</td>' +
                    '<td class="small">' +
                        '<div>' + escapeHtml(kavText) + '</div>' +
                        (multiBadgeHtml ? '<div>' + multiBadgeHtml + '</div>' : '') +
                    '</td>' +
                    '<td class="text-right kco-money">' + escapeHtml(formatRupiah(src.nominal_sisa || 0)) + '</td>' +
                    '<td class="text-right">' +
                        '<input type="text" inputmode="decimal" class="form-control form-control-sm kco-source-covered-input" data-key="' + escapeHtml(key) + '" value="' + escapeHtml(valFormatted) + '" placeholder="0">' +
                    '</td>' +
                    '<td class="text-center">' +
                        '<button type="button" class="btn btn-sm btn-outline-danger kco-btn-remove-source" data-key="' + escapeHtml(key) + '" title="Hapus sumber">' +
                            '<i class="fas fa-trash-alt"></i>' +
                        '</button>' +
                    '</td>' +
                '</tr>'
            );
        }).join('');

        $('#kco-sources-body').html(html);
        updateSourcesSummary();
        renderSourcePickerTable();
    }

    function renderSourcePickerTable() {
        var $tbody = $('#kco-source-picker-body');
        if ($('#kco-source-picker-panel').prop('hidden')) {
            return;
        }

        var search = $.trim($('#kco-source-picker-search').val() || '').toLowerCase();
        var linkedKeys = {};
        formState.sources.forEach(function (s) {
            linkedKeys[sourceKey(s)] = true;
        });

        var filtered = (formState.pickerSources || []).filter(function (row) {
            if (Number(row.nominal_sisa || 0) <= 0) {
                return false;
            }
            if (!search) {
                return true;
            }
            var allocSearchText = Array.isArray(row.allocations)
                ? row.allocations.map(function (a) { return (a && a.kavling_label) || ''; }).join(' ')
                : '';
            var haystack = [
                row.departemen_label || '',
                row.item_label || '',
                row.nomor_surat || '',
                row.nama_subkon || '',
                row.penerima || '',
                row.referensi || '',
                row.kavling_label || '',
                allocSearchText,
                row.nama_konsumen || '',
                row.keterangan || ''
            ].join(' ').toLowerCase();
            return haystack.indexOf(search) !== -1;
        });

        if (filtered.length === 0) {
            $tbody.html(
                '<tr><td colspan="6" class="text-center text-muted py-3">' +
                'Tidak ada sumber pembayaran departemen dengan sisa > Rp 0 pada proyek ini.' +
                '</td></tr>'
            );
            return;
        }

        var html = filtered.map(function (row) {
            var key = sourceKey(row);
            var isLinked = Boolean(linkedKeys[key]);
            var subkonMetaHtml = renderSourceSubkonMetaHtml(row, '');
            var multiBadgeHtml = renderMultiKavlingBadgeHtml(row);
            return (
                '<tr data-key="' + escapeHtml(key) + '">' +
                    '<td class="small">' + escapeHtml(formatTanggal(row.tanggal)) + '</td>' +
                    '<td><span class="kco-badge kco-badge--kavling">' + escapeHtml(row.departemen_label || '-') + '</span></td>' +
                    '<td>' +
                        '<div class="font-weight-bold small">' + escapeHtml(row.item_label || '-') + '</div>' +
                        subkonMetaHtml +
                        (row.keterangan ? '<div class="small text-muted">' + escapeHtml(row.keterangan) + '</div>' : '') +
                    '</td>' +
                    '<td class="small">' +
                        '<div>' + escapeHtml(row.kavling_label || '-') + '</div>' +
                        (multiBadgeHtml ? '<div>' + multiBadgeHtml + '</div>' : '') +
                    '</td>' +
                    '<td class="text-right kco-money small">' + escapeHtml(formatRupiah(row.nominal_sisa || 0)) + '</td>' +
                    '<td class="text-center">' +
                        (isLinked
                            ? '<button type="button" class="btn btn-sm btn-outline-secondary" disabled>Terpilih</button>'
                            : '<button type="button" class="btn btn-sm btn-primary kco-btn-add-source" data-key="' + escapeHtml(key) + '"><i class="fas fa-plus mr-25"></i>Tambah</button>') +
                    '</td>' +
                '</tr>'
            );
        }).join('');

        $tbody.html(html);
    }

    function openSourcePicker() {
        var proyekId = Number(formState.proyekId || 0);
        if (proyekId <= 0) {
            showFormError('Pilih Proyek terlebih dahulu sebelum memilih sumber pembayaran departemen.');
            return;
        }

        $('#kco-source-picker-panel').prop('hidden', false);
        if (formState.pickerLoadedProyekId === proyekId && formState.pickerSources.length > 0) {
            renderSourcePickerTable();
            return;
        }

        var reqSeq = ++formState.pickerReqSeq;
        $('#kco-source-picker-loading').prop('hidden', false);
        $('#kco-source-picker-body').empty();

        $.ajax({
            url: urls.sumberList,
            type: 'POST',
            dataType: 'json',
            headers: csrfHeaders(),
            data: appendCsrf({
                id_proyek: proyekId,
                status_cashout: ''
            })
        }).done(function (res) {
            updateToken(res);
            if (reqSeq !== formState.pickerReqSeq) {
                return;
            }
            var rows = (res && res.data && Array.isArray(res.data.rows)) ? res.data.rows : [];
            formState.pickerSources = rows.filter(function (r) {
                return Number(r.nominal_sisa || 0) > 0;
            });
            formState.pickerLoadedProyekId = proyekId;
            renderSourcePickerTable();
        }).fail(function (xhr) {
            if (reqSeq !== formState.pickerReqSeq) {
                return;
            }
            $('#kco-source-picker-body').html(
                '<tr><td colspan="6" class="text-center text-danger py-2">' +
                escapeHtml(extractErrorMessage(xhr, 'Gagal memuat sumber pembayaran departemen.')) +
                '</td></tr>'
            );
        }).always(function () {
            if (reqSeq === formState.pickerReqSeq) {
                $('#kco-source-picker-loading').prop('hidden', true);
            }
        });
    }

    function addSourceToForm(src) {
        if (!src || Number(src.nominal_sisa || 0) <= 0) {
            return;
        }
        var key = sourceKey(src);
        var exists = formState.sources.some(function (s) {
            return sourceKey(s) === key;
        });
        if (exists) {
            return;
        }

        var copy = $.extend({}, src, {
            nominal_covered: round2(src.nominal_sisa)
        });
        formState.sources.push(copy);

        applySourcesPrefillMetadataAndAllocations(formState.sources, {
            overwriteTotal: false,
            replaceKavlings: false
        });
        renderLinkedSourcesTable();
    }

    /* ======================================================================
       BAGIAN 4: DROPZONE LAMPIRAN
       ====================================================================== */

    function clearSelectedFile() {
        if (formState.fileObjectUrl) {
            try {
                URL.revokeObjectURL(formState.fileObjectUrl);
            } catch (e) {}
            formState.fileObjectUrl = null;
        }
        formState.selectedFile = null;
        $('#kco-form-lampiran').val('');
        $('#kco-file-thumb').prop('hidden', true).attr('src', '');
        $('#kco-file-icon').prop('hidden', false);
        $('#kco-file-name').empty();
        $('#kco-file-size').empty();
        $('#kco-file-preview').prop('hidden', true);
    }

    function handleSelectedFile(file) {
        if (!file) {
            return;
        }
        clearFormError();

        var name = String(file.name || '');
        var ext = name.indexOf('.') !== -1 ? name.split('.').pop().toLowerCase() : '';
        if (ALLOWED_LAMPIRAN_EXTS.indexOf(ext) === -1) {
            clearSelectedFile();
            showFormError('Format lampiran harus PDF, JPG, JPEG, PNG, atau WEBP.');
            return;
        }

        if (file.size > MAX_LAMPIRAN_BYTES) {
            clearSelectedFile();
            showFormError('Ukuran file lampiran maksimal 10 MB.');
            return;
        }

        clearSelectedFile();
        formState.selectedFile = file;
        $('#kco-file-name').text(name);
        $('#kco-file-size').text(formatBytes(file.size));

        if (ext !== 'pdf' && typeof URL !== 'undefined' && URL.createObjectURL) {
            formState.fileObjectUrl = URL.createObjectURL(file);
            $('#kco-file-thumb').attr('src', formState.fileObjectUrl).prop('hidden', false);
            $('#kco-file-icon').prop('hidden', true);
        } else {
            $('#kco-file-thumb').prop('hidden', true).attr('src', '');
            $('#kco-file-icon').prop('hidden', false).html('<i class="fas fa-file-pdf text-danger"></i>');
        }

        $('#kco-file-preview').prop('hidden', false);
    }

    function syncSubmitButtonState() {
        var $btn = $('#kco-btn-submit');
        if (formState.isSubmitting) {
            $btn.prop('disabled', true);
            return;
        }

        var allocState = getAllocationValidationState();
        var srcState = getSourcesValidationState();
        var blockAlloc = formState.selectedKavlingIds.length >= 2 &&
            formState.allocationMode === 'manual' &&
            !allocState.isBalanced;
        var blockSource = formState.sources.length > 0 && !srcState.isValid;

        $btn.prop('disabled', Boolean(blockAlloc || blockSource));
    }

    function resetFormModal(targetProyekId) {
        clearFormError();
        showFormPrefillInfo([]);
        clearSelectedFile();

        formState.coaAutoMatched = false;
        formState.selectedKavlingIds = [];
        formState.allocationMode = 'auto_equal';
        formState.manualNominals = {};
        formState.sources = [];
        formState.pickerSources = [];
        formState.pickerLoadedProyekId = null;
        formState.totalAutoFilledFromSources = false;

        $('#kco-form-tanggal').val(config.today || new Date().toISOString().slice(0, 10));
        $('#kco-form-item').val('').trigger('change.select2');
        $('#kco-form-coa').val('').trigger('change.select2');
        $('#kco-form-coa-kas').val('').trigger('change.select2');
        $('#kco-form-penerima').val('');
        $('#kco-form-total').val('');
        $('#kco-form-keterangan').val('');
        $('#kco-mode-auto').prop('checked', true);
        $('#kco-source-picker-panel').prop('hidden', true);
        $('#kco-source-picker-search').val('');

        renderLinkedSourcesTable();

        var pid = targetProyekId !== undefined
            ? Number(targetProyekId || 0)
            : (activeProjectId > 0 ? activeProjectId : Number($('#kco-filter-proyek').val() || 0));

        $('#kco-form-proyek').val(pid > 0 ? String(pid) : '');
        return loadFormProjectDependencies(pid);
    }

    function openCreateModal() {
        if (!permissions.can_create) {
            return;
        }
        resetFormModal();
        $('#modal-cashout-form').modal('show');
    }

    function submitCashoutForm(event) {
        event.preventDefault();
        clearFormError();

        if (!permissions.can_create || formState.isSubmitting) {
            return;
        }

        var proyekId = Number($('#kco-form-proyek').val() || 0);
        var tanggal = $.trim($('#kco-form-tanggal').val() || '');
        var itemId = Number($('#kco-form-item').val() || 0);
        var coaId = Number($('#kco-form-coa').val() || 0);
        var coaKasId = Number($('#kco-form-coa-kas').val() || 0);
        var penerima = $.trim($('#kco-form-penerima').val() || '');
        var keterangan = $.trim($('#kco-form-keterangan').val() || '');
        var total = getFormTotal();

        if (proyekId <= 0) {
            showFormError('Proyek wajib dipilih.');
            $('#kco-form-proyek').trigger('focus');
            return;
        }
        if (!/^\d{4}-\d{2}-\d{2}$/.test(tanggal)) {
            showFormError('Tanggal bayar wajib berformat YYYY-MM-DD yang valid.');
            $('#kco-form-tanggal').trigger('focus');
            return;
        }
        if (itemId <= 0) {
            showFormError('Item pengeluaran wajib dipilih.');
            return;
        }
        if (coaId <= 0) {
            showFormError('Akun COA biaya wajib dipilih.');
            return;
        }
        if (total <= 0) {
            showFormError('Total nominal cashout harus lebih dari Rp 0.');
            $('#kco-form-total').trigger('focus');
            return;
        }

        var allocState = getAllocationValidationState();
        if (formState.selectedKavlingIds.length >= 2 && formState.allocationMode === 'manual' && !allocState.isBalanced) {
            showFormError('Total alokasi manual harus sama persis dengan total nominal cashout (Selisih = Rp 0).');
            return;
        }

        var srcState = getSourcesValidationState();
        if (!srcState.isValid) {
            showFormError(srcState.errorMessage);
            return;
        }

        var fd = new FormData();
        if (config.csrfName && config.csrfHash) {
            fd.append(config.csrfName, config.csrfHash);
        }
        fd.append('id_proyek', String(proyekId));
        fd.append('id_item_cashout', String(itemId));
        fd.append('id_coa', String(coaId));
        if (coaKasId > 0) {
            fd.append('id_coa_kas', String(coaKasId));
        }
        fd.append('tanggal_bayar', tanggal);
        fd.append('total', toNumericString(total));
        fd.append('penerima', penerima);
        fd.append('keterangan', keterangan);

        if (formState.selectedKavlingIds.length === 0) {
            fd.append('target_type', 'umum');
            fd.append('kavling_ids', '[]');
        } else {
            fd.append('target_type', 'kavling');
            fd.append('kavling_ids', JSON.stringify(formState.selectedKavlingIds));

            if (formState.selectedKavlingIds.length === 1) {
                fd.append('allocation_mode', 'auto_equal');
            } else {
                fd.append('allocation_mode', formState.allocationMode);
                if (formState.allocationMode === 'manual') {
                    var allocPayload = formState.selectedKavlingIds.map(function (kid) {
                        return {
                            id_kavling: kid,
                            nominal: Number(toNumericString(formState.manualNominals[kid] || 0))
                        };
                    });
                    fd.append('allocations', JSON.stringify(allocPayload));
                }
            }
        }

        if (formState.sources.length > 0) {
            var srcPayload = formState.sources.map(function (s) {
                return {
                    source_type: s.source_type,
                    source_id: Number(s.source_id),
                    nominal_covered: Number(toNumericString(s.nominal_covered))
                };
            });
            fd.append('sources', JSON.stringify(srcPayload));
        }

        if (formState.selectedFile) {
            fd.append('lampiran', formState.selectedFile);
        }

        formState.isSubmitting = true;
        var $btn = $('#kco-btn-submit');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-50"></span>Menyimpan...');

        $.ajax({
            url: urls.save,
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            headers: csrfHeaders()
        }).done(function (res) {
            updateToken(res);
            if (!res || !res.success) {
                showFormError((res && res.messages) || 'Gagal menyimpan transaksi cashout.');
                return;
            }

            $('#modal-cashout-form').data('isConfirmedClose', true).modal('hide');
            var createdVoucher = (res.data && res.data.no_voucher) ? (' (' + res.data.no_voucher + ')') : '';
            notifySuccess('Cashout Tersimpan', (res.messages || 'Transaksi cashout berhasil disimpan.') + createdVoucher);
            loadList();
        }).fail(function (xhr) {
            showFormError(extractErrorMessage(xhr, 'Gagal menyimpan transaksi cashout.'));
        }).always(function () {
            formState.isSubmitting = false;
            $btn.html('<i class="fas fa-save mr-50"></i>Simpan Cashout');
            syncSubmitButtonState();
        });
    }

    /* ======================================================================
       HANDOFF PREFILL DARI HALAMAN PEMBAYARAN DEPARTEMEN
       ====================================================================== */

    function clearPrefillQueryParams() {
        if (!window.history || !window.history.replaceState || !window.location.search) {
            return;
        }
        try {
            var urlObj = new URL(window.location.href);
            urlObj.searchParams.delete('prefill_sources');
            urlObj.searchParams.delete('id_proyek');
            var cleanSearch = urlObj.searchParams.toString();
            var nextUrl = urlObj.pathname + (cleanSearch ? ('?' + cleanSearch) : '') + urlObj.hash;
            window.history.replaceState({}, document.title, nextUrl);
        } catch (e) {}
    }

    function buildDefaultPrefillKeterangan(sources) {
        if (!sources || sources.length === 0) {
            return '';
        }
        if (sources.length === 1) {
            var s = sources[0];
            if (s.source_type === 'cashout_subkon_detail' || s.nomor_surat || s.berita_acara) {
                var subkonRef = [s.nomor_surat || '', s.berita_acara || ''].filter(Boolean).join(' - ');
                if (subkonRef) {
                    return 'Pembayaran Subkon ' + subkonRef;
                }
                var subkonVendor = s.nama_subkon || s.penerima || '';
                return 'Pembayaran Subkon' + (subkonVendor ? (' - ' + subkonVendor) : '');
            }
            var kav = s.kavling_label ? (' (' + s.kavling_label + ')') : '';
            return 'Realisasi ' + (s.departemen_label || 'Departemen') + ': ' + (s.item_label || 'Pembayaran') + kav;
        }
        var allSubkon = sources.every(function (s) {
            return s.source_type === 'cashout_subkon_detail';
        });
        if (allSubkon) {
            var subkonRefs = [];
            sources.forEach(function (s) {
                var ref = [s.nomor_surat || '', s.berita_acara || ''].filter(Boolean).join(' - ') || (s.item_label || '');
                if (ref && subkonRefs.indexOf(ref) === -1) {
                    subkonRefs.push(ref);
                }
            });
            var summaryRefs = subkonRefs.slice(0, 3).join(', ') + (subkonRefs.length > 3 ? ', dll.' : '');
            return 'Pembayaran Subkon (' + sources.length + ' termin)' + (summaryRefs ? ': ' + summaryRefs : '');
        }
        var itemNames = [];
        sources.forEach(function (s) {
            var lbl = s.item_label || '';
            if (lbl && itemNames.indexOf(lbl) === -1) {
                itemNames.push(lbl);
            }
        });
        var summaryItems = itemNames.slice(0, 3).join(', ') + (itemNames.length > 3 ? ', dll.' : '');
        return 'Realisasi ' + sources.length + ' pembayaran departemen' + (summaryItems ? ': ' + summaryItems : '');
    }

    function fetchAllPrefillSources(pairs) {
        var dfd = $.Deferred();
        var results = new Array(pairs.length);
        var remaining = pairs.length;

        pairs.forEach(function (pair, idx) {
            $.ajax({
                url: urls.sumberDetail,
                type: 'GET',
                dataType: 'json',
                data: {
                    source_type: pair.source_type,
                    source_id: pair.source_id
                }
            }).done(function (res) {
                updateToken(res);
                if (res && res.success && res.data) {
                    results[idx] = { ok: true, data: res.data, pair: pair };
                } else {
                    results[idx] = { ok: false, error: (res && res.messages) || 'Data tidak ditemukan.', pair: pair };
                }
            }).fail(function (xhr) {
                results[idx] = {
                    ok: false,
                    error: extractErrorMessage(xhr, 'Gagal memuat sumber ' + pair.key),
                    pair: pair
                };
            }).always(function () {
                remaining -= 1;
                if (remaining === 0) {
                    dfd.resolve(results);
                }
            });
        });

        return dfd.promise();
    }

    function handleUrlPrefillIfNeeded() {
        if (!permissions.can_create || !window.location.search) {
            return;
        }

        var params = new URLSearchParams(window.location.search);
        var rawSources = $.trim(params.get('prefill_sources') || '');
        if (!rawSources) {
            return;
        }

        var queryProyekId = parseInt(params.get('id_proyek') || '0', 10) || 0;
        var pairs = [];
        var seenKeys = {};

        rawSources.split(',').forEach(function (token) {
            var trimmed = $.trim(token);
            var sepIdx = trimmed.indexOf(':');
            if (sepIdx <= 0) {
                return;
            }
            var sourceType = $.trim(trimmed.slice(0, sepIdx));
            var sourceId = parseInt($.trim(trimmed.slice(sepIdx + 1)), 10) || 0;
            if (!sourceType || sourceId <= 0) {
                return;
            }
            var key = sourceType + ':' + sourceId;
            if (!seenKeys[key]) {
                seenKeys[key] = true;
                pairs.push({ source_type: sourceType, source_id: sourceId, key: key });
            }
        });

        if (pairs.length === 0) {
            clearPrefillQueryParams();
            return;
        }

        var infoMessages = [];
        fetchAllPrefillSources(pairs).done(function (results) {
            var validSources = [];

            results.forEach(function (item) {
                if (!item || !item.ok || !item.data) {
                    infoMessages.push('Sumber ' + (item && item.pair ? item.pair.key : '-') + ' gagal dimuat: ' + ((item && item.error) || 'tidak ditemukan.'));
                    return;
                }
                if (Number(item.data.nominal_sisa || 0) <= 0) {
                    infoMessages.push('Sumber ' + (item.data.item_label || item.pair.key) + ' sudah lunas dicashout sehingga dilewati.');
                    return;
                }
                validSources.push(item.data);
            });

            if (validSources.length === 0) {
                clearPrefillQueryParams();
                notifyWarning('Prefill Tidak Tersedia', infoMessages.join(' ') || 'Semua sumber pembayaran yang dipilih tidak tersedia atau sudah lunas.');
                return;
            }

            var targetProyekId = queryProyekId > 0 ? queryProyekId : Number(validSources[0].id_proyek || 0);
            var usableSources = [];
            validSources.forEach(function (src) {
                if (targetProyekId > 0 && Number(src.id_proyek || 0) > 0 && Number(src.id_proyek) !== targetProyekId) {
                    infoMessages.push('Sumber ' + (src.item_label || sourceKey(src)) + ' berasal dari proyek berbeda sehingga dilewati.');
                    return;
                }
                usableSources.push($.extend({}, src, {
                    nominal_covered: round2(src.nominal_sisa)
                }));
            });

            if (usableSources.length === 0) {
                clearPrefillQueryParams();
                notifyWarning('Proyek Tidak Sesuai', infoMessages.join(' '));
                return;
            }

            if (targetProyekId > 0 && Number($('#kco-filter-proyek').val() || 0) !== targetProyekId) {
                $('#kco-filter-proyek').val(String(targetProyekId));
                refreshListFilterCoaForProject(targetProyekId);
                loadList();
            }

            $('#modal-cashout-form').modal('show');
            resetFormModal(targetProyekId).always(function () {
                formState.sources = usableSources;

                applySourcesPrefillMetadataAndAllocations(usableSources, {
                    overwriteTotal: true,
                    replaceKavlings: true
                });

                renderLinkedSourcesTable();
                showFormPrefillInfo(infoMessages);
                clearPrefillQueryParams();
            });
        });
    }

    /* ======================================================================
       EVENT BINDINGS & BOOTSTRAP
       ====================================================================== */

    function bindEvents() {
        // Filter halaman utama
        $('#kco-filter-proyek').on('change', function () {
            var pid = $(this).val() || '';
            refreshListFilterCoaForProject(pid);
        });

        $('#kco-filter-cluster').on('change', function () {
            var cid = $(this).val() || '';
            renderListFilterJalanOptions(cid, '');
        });

        $(document).on('click', '.kco-preset-btn', function () {
            var preset = String($(this).data('preset') || '1m');
            applyDatePreset(preset, true);
        });

        $('#kco-filter-date-from, #kco-filter-date-to').on('change input', function () {
            syncActiveDatePreset();
        });

        $('#kco-filter-form').on('submit', function (e) {
            e.preventDefault();
            loadList();
        });

        $('#kco-btn-reset').on('click', function () {
            $('#kco-filter-proyek').val(defaultProjectVal);
            applyDatePreset('1m', false);
            $('#kco-filter-target').val('');
            $('#kco-filter-status').val('paid');
            $('#kco-filter-search').val('');
            refreshListFilterCoaForProject(defaultProjectVal).always(function () {
                $('#kco-filter-coa').val('').trigger('change.select2');
                $('#kco-filter-cluster').val('');
                renderListFilterJalanOptions('', '');
                loadList();
            });
        });

        $('#kco-btn-refresh').on('click', function () {
            loadList();
        });

        $(document).on('click', '.kco-empty-reset-btn', function () {
            $('#kco-btn-reset').trigger('click');
        });

        // Create button
        $('#kco-btn-create').on('click', openCreateModal);
        $(document).on('click', '.kco-empty-create-btn', openCreateModal);

        // Detail & Void dari tabel/mobile
        $(document).on('click', '.kco-btn-detail', function () {
            var id = Number($(this).data('id') || 0);
            if (id > 0) {
                openDetailModal(id);
            }
        });

        $(document).on('click', '.kco-btn-row-void', function () {
            var id = Number($(this).data('id') || 0);
            var row = listState.rowMap[id];
            if (id > 0) {
                promptVoidCashout(id, row ? row.no_voucher : '');
            }
        });

        $(document).on('click', '.kco-btn-edit-coa', function () {
            var id = Number($(this).data('id') || 0);
            if (id > 0) {
                openEditCoaModal(id, listState.rowMap[id] || null, false);
            }
        });

        $('#kco-detail-btn-edit-coa').on('click', function () {
            if (detailState.currentId > 0) {
                openEditCoaModal(detailState.currentId, detailState.currentRow || null, true);
            }
        });

        $('#kco-detail-btn-void').on('click', function () {
            if (detailState.currentId > 0) {
                var row = detailState.currentRow;
                promptVoidCashout(detailState.currentId, row ? row.no_voucher : '');
            }
        });

        // Modal Edit / Lengkapi COA
        $('#kco-edit-coa-proyek').on('change', function () {
            var pid = Number($(this).val() || 0);
            loadEditCoaMetaForProject(pid, '', '');
        });

        $('#kco-edit-coa-form').on('submit', submitEditCoaForm);

        $('#modal-cashout-edit-coa').on('hidden.bs.modal', function () {
            clearEditCoaError();
            setEditCoaLoading(false);
            if (editCoaState.reopenDetailOnHide) {
                editCoaState.reopenDetailOnHide = false;
                if (detailState.currentId > 0) {
                    $('#modal-cashout-detail').modal('show');
                }
            }
        });

        // Modal Form: Bagian 1
        $('#kco-form-proyek').on('change', function () {
            var newProyekId = Number($(this).val() || 0);
            if (formState.sources.length > 0 && newProyekId !== formState.proyekId) {
                formState.sources = [];
                renderLinkedSourcesTable();
            }
            loadFormProjectDependencies(newProyekId);
        });

        $('#kco-form-item').on('change', function () {
            applyDefaultCoaForSelectedItem();
        });

        $('#kco-form-coa').on('change', function () {
            formState.coaAutoMatched = false;
            updateCoaHintMessage('default');
        });

        $('#kco-form-total').on('focus', function () {
            var numeric = getFormTotal();
            $(this).val(numeric > 0 ? formatEditableNumber(numeric) : '');
        });

        $('#kco-form-total').on('input', function () {
            formState.totalAutoFilledFromSources = false;
            renderTargetAllocationPreview();
            updateSourcesSummary();
        });

        $('#kco-form-total').on('blur', function () {
            var numeric = getFormTotal();
            $(this).val(numeric > 0 ? formatInputNumber(numeric) : '');
            renderTargetAllocationPreview();
            updateSourcesSummary();
        });

        // Modal Form: Bagian 2 (Cluster, Jalan, Multi-Kavling, Mode Alokasi)
        $('#kco-form-cluster').on('change', function () {
            var cid = $(this).val() || '';
            populateJalanDropdownFiltered(cid, '');
            loadKavlingOptionsForModal(true);
        });

        $('#kco-form-jalan').on('change', function () {
            loadKavlingOptionsForModal(true);
        });

        $('#kco-btn-clear-kavling').on('click', function () {
            formState.selectedKavlingIds = [];
            formState.manualNominals = {};
            $('#kco-form-kavling').val(null).trigger('change.select2');
            renderTargetAllocationPreview();
        });

        $('#kco-form-kavling').on('change', function () {
            var rawVals = $(this).val() || [];
            var newIds = rawVals.map(function (v) { return parseInt(v, 10); }).filter(function (v) { return v > 0; });

            var prevOrder = formState.selectedKavlingIds.filter(function (id) {
                return newIds.indexOf(id) !== -1;
            });
            newIds.forEach(function (id) {
                if (prevOrder.indexOf(id) === -1) {
                    prevOrder.push(id);
                }
            });
            formState.selectedKavlingIds = prevOrder;

            // Bersihkan nominal manual yang tidak terpilih lagi
            var nextManual = {};
            prevOrder.forEach(function (id) {
                if (formState.manualNominals[id] !== undefined) {
                    nextManual[id] = formState.manualNominals[id];
                }
            });
            formState.manualNominals = nextManual;

            renderTargetAllocationPreview();
        });

        $('input[name="kco_alloc_mode"]').on('change', function () {
            var mode = $('input[name="kco_alloc_mode"]:checked').val() === 'manual' ? 'manual' : 'auto_equal';
            formState.allocationMode = mode;

            if (mode === 'manual') {
                var hasAnyManual = formState.selectedKavlingIds.some(function (kid) {
                    return Number(formState.manualNominals[kid] || 0) > 0;
                });
                if (!hasAnyManual && formState.selectedKavlingIds.length >= 2) {
                    var equalVals = computeAutoEqualAllocations(getFormTotal(), formState.selectedKavlingIds.length);
                    formState.selectedKavlingIds.forEach(function (kid, idx) {
                        formState.manualNominals[kid] = equalVals[idx] || 0;
                    });
                }
            }

            renderTargetAllocationPreview();
        });

        $('#kco-btn-fill-equal').on('click', function () {
            if (formState.selectedKavlingIds.length < 2) {
                return;
            }
            var equalVals = computeAutoEqualAllocations(getFormTotal(), formState.selectedKavlingIds.length);
            formState.selectedKavlingIds.forEach(function (kid, idx) {
                formState.manualNominals[kid] = equalVals[idx] || 0;
            });
            renderTargetAllocationPreview();
        });

        $(document).on('focus', '.kco-alloc-input', function () {
            var num = parseAmount($(this).val());
            $(this).val(num > 0 ? formatEditableNumber(num) : '');
        });

        $(document).on('input', '.kco-alloc-input', function () {
            var kid = Number($(this).data('kavling-id') || 0);
            if (kid > 0) {
                formState.manualNominals[kid] = parseAmount($(this).val());
                updateDiffIndicator();
            }
        });

        $(document).on('blur', '.kco-alloc-input', function () {
            var kid = Number($(this).data('kavling-id') || 0);
            if (kid > 0) {
                var num = parseAmount($(this).val());
                formState.manualNominals[kid] = num;
                $(this).val(num > 0 ? formatInputNumber(num) : '');
                updateDiffIndicator();
            }
        });

        // Modal Form: Bagian 3 (Sumber Departemen)
        $('#kco-btn-pick-source').on('click', openSourcePicker);
        $('#kco-btn-close-picker').on('click', function () {
            $('#kco-source-picker-panel').prop('hidden', true);
        });
        $('#kco-source-picker-search').on('input', function () {
            renderSourcePickerTable();
        });

        $(document).on('click', '.kco-btn-add-source', function () {
            var key = String($(this).data('key') || '');
            var found = (formState.pickerSources || []).find(function (r) {
                return sourceKey(r) === key;
            });
            if (found) {
                addSourceToForm(found);
            }
        });

        $(document).on('click', '.kco-btn-remove-source', function () {
            var key = String($(this).data('key') || '');
            formState.sources = formState.sources.filter(function (s) {
                return sourceKey(s) !== key;
            });
            renderLinkedSourcesTable();
        });

        $(document).on('focus', '.kco-source-covered-input', function () {
            var num = parseAmount($(this).val());
            $(this).val(num > 0 ? formatEditableNumber(num) : '');
        });

        $(document).on('input', '.kco-source-covered-input', function () {
            var key = String($(this).data('key') || '');
            var val = parseAmount($(this).val());
            formState.sources.forEach(function (s) {
                if (sourceKey(s) === key) {
                    s.nominal_covered = val;
                }
            });
            updateSourcesSummary();
        });

        $(document).on('blur', '.kco-source-covered-input', function () {
            var key = String($(this).data('key') || '');
            var val = parseAmount($(this).val());
            formState.sources.forEach(function (s) {
                if (sourceKey(s) === key) {
                    s.nominal_covered = val;
                }
            });
            $(this).val(val > 0 ? formatInputNumber(val) : '');
            updateSourcesSummary();
        });

        // Modal Form: Bagian 4 (Dropzone Lampiran)
        var $dropzone = $('#kco-dropzone');
        var $fileInput = $('#kco-form-lampiran');

        $dropzone.on('click', function (e) {
            if ($(e.target).closest('#kco-select-file-btn').length) {
                return;
            }
            $fileInput.trigger('click');
        });
        $('#kco-select-file-btn').on('click', function (e) {
            e.stopPropagation();
            $fileInput.trigger('click');
        });
        $dropzone.on('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $fileInput.trigger('click');
            }
        });
        $dropzone.on('dragenter dragover', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $dropzone.addClass('is-dragging');
        });
        $dropzone.on('dragleave drop', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $dropzone.removeClass('is-dragging');
        });
        $dropzone.on('drop', function (e) {
            var dt = e.originalEvent && e.originalEvent.dataTransfer;
            if (dt && dt.files && dt.files.length > 0) {
                handleSelectedFile(dt.files[0]);
            }
        });
        $fileInput.on('change', function () {
            if (this.files && this.files.length > 0) {
                handleSelectedFile(this.files[0]);
            }
        });
        $('#kco-btn-remove-file').on('click', clearSelectedFile);

        // Submit Form & Cleanup Modal
        $('#kco-form').on('submit', submitCashoutForm);
        $('#modal-cashout-form').on('hidden.bs.modal', function () {
            clearSelectedFile();
        });
    }

    $(function () {
        applyDatePreset('1m', false);
        renderFilterCoaOptions(initialMeta.coa_options || []);
        renderListFilterClusterOptions(defaultProjectVal ? listState.clusterOptions : [], '');
        renderListFilterJalanOptions('', '', defaultProjectVal ? listState.jalanOptions : []);
        bindEvents();
        if (typeof window.initModalListener === 'function') {
            window.initModalListener('#modal-cashout-form');
            window.initModalListener('#modal-cashout-edit-coa');
        }
        loadList();
        handleUrlPrefillIfNeeded();
    });
})(jQuery);

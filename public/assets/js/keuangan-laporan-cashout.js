(function ($) {
    'use strict';

    var config = window.KEUANGAN_LAPORAN_CASHOUT_CONFIG || {};
    var urls = config.urls || {};
    var activeProjectId = Number((config.activeProject && config.activeProject.id) || 0);
    var defaultProjectVal = activeProjectId > 0 ? String(activeProjectId) : '';

    var state = {
        activeTab: 'coa',
        canCreateCashout: Boolean(config.canCreateCashout),
        coaOptions: Array.isArray(config.coaOptions) ? config.coaOptions : [],
        clusterOptions: Array.isArray(config.clusterOptions) ? config.clusterOptions : [],
        jalanOptions: Array.isArray(config.jalanOptions) ? config.jalanOptions : [],
        loadedTabs: {
            coa: false,
            kvu: false,
            belum: false
        },
        dirtyTabs: {
            coa: true,
            kvu: true,
            belum: true
        },
        seq: {
            meta: 0,
            coa: 0,
            kvu: 0,
            belum: 0
        }
    };

    var txModalState = {
        title: 'Daftar Transaksi Cashout',
        contextLabel: '',
        id_proyek: '',
        date_from: '',
        date_to: '',
        id_cluster: '',
        id_jalan: '',
        target_type: 'all',
        id_coa: '',
        id_kavling: '',
        search: '',
        page: 1,
        per_page: 10,
        total_pages: 0,
        total_items: 0,
        seq: 0
    };

    function escapeHtml(value) {
        return $('<div>').text(String(value == null ? '' : value)).html();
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
            if (json.messages) {
                return String(json.messages);
            }
            if (json.message) {
                return String(json.message);
            }
        }
        return fallback || 'Terjadi kesalahan pada server.';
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

    function formatRupiah(amount) {
        var num = Number(amount || 0);
        if (!isFinite(num)) {
            num = 0;
        }
        var sign = num < 0 ? '-' : '';
        var absNum = Math.abs(num);
        var hasFraction = Math.abs(absNum - Math.round(absNum)) > 0.004;
        return sign + 'Rp ' + absNum.toLocaleString('id-ID', {
            minimumFractionDigits: hasFraction ? 2 : 0,
            maximumFractionDigits: hasFraction ? 2 : 0
        });
    }

    function formatPercent(val) {
        var num = Number(val || 0);
        if (!isFinite(num)) {
            num = 0;
        }
        return num.toLocaleString('id-ID', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + '%';
    }

    function formatTanggal(dateStr) {
        if (!dateStr) {
            return '-';
        }
        var raw = String(dateStr).trim();
        var match = raw.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!match) {
            return raw;
        }
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        var monthIdx = parseInt(match[2], 10) - 1;
        var monthLabel = months[monthIdx] || match[2];
        return match[3] + ' ' + monthLabel + ' ' + match[1];
    }

    function showPageError(message) {
        $('#klc-error-banner').text(message || 'Gagal memuat laporan cashout.').prop('hidden', false);
    }

    function clearPageError() {
        $('#klc-error-banner').prop('hidden', true).empty();
    }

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
        $('.klc-preset-btn').each(function () {
            var isMatch = activePreset && String($(this).data('preset') || '') === activePreset;
            $(this).toggleClass('is-active', Boolean(isMatch)).attr('aria-pressed', isMatch ? 'true' : 'false');
        });
    }

    function syncActiveDatePreset() {
        var fromVal = $('#klc-filter-date-from').val() || '';
        var toVal = $('#klc-filter-date-to').val() || '';
        var presets = ['7d', '1m', 'ytd'];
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

    function applyDatePreset(preset, shouldLoad) {
        var range = getDatePresetRange(preset || '1m');
        $('#klc-filter-date-from').val(range.date_from);
        $('#klc-filter-date-to').val(range.date_to);
        setActiveDatePresetButton(preset || '1m');
        if (shouldLoad) {
            markAllTabsDirty();
            loadActiveTab(true);
        }
    }

    function getGlobalFilters() {
        return {
            id_proyek: $('#klc-filter-proyek').val() || '',
            id_cluster: $('#klc-filter-cluster').val() || '',
            id_jalan: $('#klc-filter-jalan').val() || '',
            date_from: $('#klc-filter-date-from').val() || '',
            date_to: $('#klc-filter-date-to').val() || ''
        };
    }

    function validateDateRange(filters) {
        if (filters.date_from && filters.date_to && filters.date_from > filters.date_to) {
            notifyWarning('Rentang Tanggal Tidak Valid', 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir.');
            return false;
        }
        return true;
    }

    function markAllTabsDirty() {
        state.dirtyTabs.coa = true;
        state.dirtyTabs.kvu = true;
        state.dirtyTabs.belum = true;
    }

    function getSelectedProjectLabel() {
        var $opt = $('#klc-filter-proyek option:selected');
        return $opt.length ? $.trim($opt.text()) : 'Semua Proyek';
    }

    function populateCoaSelect() {
        var $sel = $('#klc-coa-filter-id');
        var prev = $sel.val() || '';
        var html = '<option value="">Semua Akun COA</option>';
        html += '<option value="none">Tanpa COA (Historis)</option>';

        state.coaOptions.forEach(function (coa) {
            var label = String(coa.no_akun || '') + ' - ' + String(coa.nama_akun || '');
            html += '<option value="' + escapeHtml(coa.id) + '">' + escapeHtml(label) + '</option>';
        });

        $sel.html(html);
        if (prev && $sel.find('option[value="' + prev.replace(/"/g, '\\"') + '"]').length) {
            $sel.val(prev);
        } else {
            $sel.val('');
        }
    }

    function populateClusterSelect() {
        var $sel = $('#klc-filter-cluster');
        var hasProyek = Number($('#klc-filter-proyek').val() || 0) > 0;
        var prev = hasProyek ? ($sel.val() || '') : '';
        var html = '<option value="">Semua Cluster</option>';

        if (hasProyek) {
            state.clusterOptions.forEach(function (cl) {
                html += '<option value="' + escapeHtml(cl.id_cluster) + '">' + escapeHtml(cl.nama_cluster || '') + '</option>';
            });
        }

        $sel.html(html).prop('disabled', !hasProyek);
        if (hasProyek && prev && $sel.find('option[value="' + prev.replace(/"/g, '\\"') + '"]').length) {
            $sel.val(prev);
        } else {
            $sel.val('');
        }
    }

    function populateJalanSelect(selectedClusterId) {
        var $sel = $('#klc-filter-jalan');
        var hasProyek = Number($('#klc-filter-proyek').val() || 0) > 0;
        var prev = hasProyek ? ($sel.val() || '') : '';
        var clusterIdNum = hasProyek ? Number(selectedClusterId || 0) : 0;
        var html = '<option value="">Semua Jalan</option>';

        if (hasProyek) {
            state.jalanOptions.forEach(function (jl) {
                if (clusterIdNum > 0 && Number(jl.id_cluster || 0) !== clusterIdNum) {
                    return;
                }
                html += '<option value="' + escapeHtml(jl.id_jalan) + '">' + escapeHtml(jl.nama_jalan || '') + '</option>';
            });
        }

        $sel.html(html).prop('disabled', !hasProyek);
        if (hasProyek && prev && $sel.find('option[value="' + prev.replace(/"/g, '\\"') + '"]').length) {
            $sel.val(prev);
        } else {
            $sel.val('');
        }
    }

    function reloadProjectMeta(proyekVal, doneCallback) {
        $('#klc-filter-cluster').val('');
        $('#klc-filter-jalan').val('');

        if (!proyekVal) {
            state.coaOptions = [];
            state.clusterOptions = [];
            state.jalanOptions = [];
            populateCoaSelect();
            populateClusterSelect();
            populateJalanSelect(0);
            if (typeof doneCallback === 'function') {
                doneCallback();
            }
            return;
        }

        var seq = ++state.seq.meta;
        $.ajax({
            url: urls.meta,
            type: 'GET',
            dataType: 'json',
            data: { id_proyek: proyekVal }
        }).done(function (res) {
            if (seq !== state.seq.meta) {
                return;
            }
            updateToken(res);
            var data = (res && res.data) || {};
            state.coaOptions = Array.isArray(data.coa_options) ? data.coa_options : [];
            state.clusterOptions = Array.isArray(data.cluster_options) ? data.cluster_options : [];
            state.jalanOptions = Array.isArray(data.jalan_options) ? data.jalan_options : [];
            populateCoaSelect();
            populateClusterSelect();
            populateJalanSelect(0);
            if (typeof doneCallback === 'function') {
                doneCallback();
            }
        }).fail(function (xhr) {
            if (seq !== state.seq.meta) {
                return;
            }
            showPageError(extractErrorMessage(xhr, 'Gagal memuat opsi filter proyek.'));
            if (typeof doneCallback === 'function') {
                doneCallback();
            }
        });
    }

    function buildCashoutPrefillUrl(sourceKeyStr, idProyek) {
        var base = String(urls.cashout || '');
        var params = ['prefill_sources=' + encodeURIComponent(sourceKeyStr)];
        var projId = Number(idProyek || 0);
        if (projId > 0) {
            params.push('id_proyek=' + encodeURIComponent(String(projId)));
        }
        return base + (base.indexOf('?') === -1 ? '?' : '&') + params.join('&');
    }

    function buildKavlingTooltip(row) {
        var allocs = Array.isArray(row && row.allocations) ? row.allocations : [];
        if (allocs.length > 0) {
            return allocs.map(function (a) {
                var lbl = a.kavling_label || ('Kavling #' + (a.id_kavling || ''));
                var nom = Number(a.nominal_alokasi || 0);
                return nom > 0 ? (lbl + ' (' + formatRupiah(nom) + ')') : lbl;
            }).join(' | ');
        }
        return (row && row.kavling_label) ? String(row.kavling_label) : '';
    }

    function renderMultiKavlingBadge(row) {
        if (!row) {
            return '';
        }
        var allocs = Array.isArray(row.allocations) ? row.allocations : [];
        var kavCount = Number(row.kavling_count || allocs.length || 0);
        var isMulti = Boolean(row.is_multi_kavling) || kavCount > 1;
        if (!isMulti) {
            return '';
        }
        var unitCount = kavCount > 1 ? kavCount : allocs.length;
        var tooltip = buildKavlingTooltip(row);
        var label = 'Multi-Kavling' + (unitCount > 0 ? (' (' + unitCount + ' unit)') : '');
        return '<span class="klc-badge klc-badge--dept mt-25"' +
            (tooltip ? (' title="' + escapeHtml(tooltip) + '"') : '') +
            '><i class="fas fa-layer-group" aria-hidden="true"></i>' + escapeHtml(label) + '</span>';
    }

    function renderSubkonMetaHtml(row) {
        if (!row) {
            return '';
        }
        var parts = [];
        if (row.nomor_surat) {
            parts.push('SPK: ' + row.nomor_surat);
        }
        var subkonName = row.nama_subkon || row.penerima || '';
        if (subkonName) {
            parts.push('Subkon: ' + subkonName);
        }
        if (parts.length === 0) {
            return '';
        }
        return '<span class="klc-cell-sub">' + escapeHtml(parts.join(' · ')) + '</span>';
    }

    function renderBelumStatusBadge(status, hasMismatch) {
        var cls = 'klc-badge--danger';
        var label = 'Belum Dicashout';
        var icon = 'fa-clock';

        if (status === 'sebagian') {
            cls = 'klc-badge--warning';
            label = 'Sebagian';
            icon = 'fa-adjust';
        } else if (status === 'sudah_dicashout') {
            cls = 'klc-badge--success';
            label = 'Sudah Dicashout';
            icon = 'fa-check-circle';
        }

        var html = '<div class="klc-status-stack">';
        html += '<span class="klc-badge ' + cls + '"><i class="fas ' + icon + '" aria-hidden="true"></i>' + escapeHtml(label) + '</span>';
        if (hasMismatch) {
            html += '<span class="klc-badge klc-badge--warning" title="Nominal sumber saat ini berbeda dengan snapshot saat Cashout dibuat"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i>Selisih Snapshot</span>';
        }
        html += '</div>';
        return html;
    }

    /* ======================================================================
       TAB 1: CASHOUT PER COA
       ====================================================================== */
    function loadPerCoa() {
        var globalFilters = getGlobalFilters();
        if (!validateDateRange(globalFilters)) {
            return;
        }

        clearPageError();
        $('#klc-coa-loading').prop('hidden', false);

        var payload = $.extend({}, globalFilters, {
            target_type: $('#klc-coa-target-type').val() || 'all',
            id_coa: $('#klc-coa-filter-id').val() || ''
        });

        var seq = ++state.seq.coa;
        $.ajax({
            url: urls.perCoa,
            type: 'POST',
            dataType: 'json',
            headers: csrfHeaders(),
            data: appendCsrf(payload)
        }).done(function (res) {
            if (seq !== state.seq.coa) {
                return;
            }
            updateToken(res);
            var data = (res && res.data) || {};
            var rows = Array.isArray(data.rows) ? data.rows : [];
            var summary = data.summary || {};

            state.loadedTabs.coa = true;
            state.dirtyTabs.coa = false;

            renderPerCoa(rows, summary);
        }).fail(function (xhr) {
            if (seq !== state.seq.coa) {
                return;
            }
            showPageError(extractErrorMessage(xhr, 'Gagal memuat laporan Cashout per COA.'));
            renderPerCoa([], {});
        }).always(function () {
            if (seq === state.seq.coa) {
                $('#klc-coa-loading').prop('hidden', true);
            }
        });
    }

    function renderPerCoa(rows, summary) {
        var coaCount = Number(summary.coa_count || rows.length || 0);
        var totalTrx = Number(summary.total_transaksi || 0);
        var totalKavling = Number(summary.total_kavling || 0);
        var totalUmum = Number(summary.total_umum || 0);
        var grandTotal = Number(summary.grand_total || 0);

        $('#klc-tab-count-coa').text(coaCount.toLocaleString('id-ID'));
        $('#klc-coa-kpi-count').text(coaCount.toLocaleString('id-ID'));
        $('#klc-coa-kpi-project').text(getSelectedProjectLabel());
        $('#klc-coa-kpi-kavling').text(formatRupiah(totalKavling));
        $('#klc-coa-kpi-umum').text(formatRupiah(totalUmum));
        $('#klc-coa-kpi-grand').text(formatRupiah(grandTotal));
        $('#klc-coa-kpi-trx').text(totalTrx.toLocaleString('id-ID'));

        var $tbody = $('#klc-coa-tbody');
        var $tfoot = $('#klc-coa-tfoot');
        var $empty = $('#klc-coa-empty');

        if (!rows || rows.length === 0) {
            $tbody.empty();
            $tfoot.prop('hidden', true);
            $empty.html(
                '<div class="klc-empty-icon"><i class="fas fa-sitemap"></i></div>' +
                '<h5>Belum Ada Data Cashout per COA</h5>' +
                '<p class="mb-0">Tidak ditemukan transaksi Cashout pada proyek, rentang tanggal, atau filter COA yang dipilih.</p>'
            ).prop('hidden', false);
            return;
        }

        $empty.prop('hidden', true).empty();

        var html = '';
        rows.forEach(function (row) {
            var hasCoa = Boolean(row.has_coa);
            var trxCount = Number(row.transaksi_count || 0);
            var rowTotal = Number(row.total_nominal || 0);
            var pct = grandTotal > 0 ? (rowTotal / grandTotal) * 100 : 0;
            var pctClamped = Math.max(0, Math.min(100, pct));
            var coaKey = hasCoa ? String(row.id_coa || '') : 'none';
            var coaLabel = hasCoa
                ? $.trim((row.coa_no_akun ? row.coa_no_akun + ' - ' : '') + (row.coa_nama_akun || ''))
                : 'Tanpa COA (Historis)';

            html += '<tr>';
            html += '<td>';
            if (hasCoa) {
                html += '<span class="klc-code">' + escapeHtml(row.coa_no_akun || '-') + '</span>';
            } else {
                html += '<span class="klc-badge klc-badge--neutral"><i class="fas fa-history" aria-hidden="true"></i>Historis</span>';
            }
            html += '</td>';

            html += '<td>';
            html += '<div class="klc-cell-primary">' + escapeHtml(row.coa_nama_akun || 'Tanpa COA (Historis)') + '</div>';
            if (row.tipe_akun) {
                html += '<span class="klc-cell-sub">' + escapeHtml(row.tipe_akun) + '</span>';
            } else if (!hasCoa) {
                html += '<span class="klc-cell-sub">Transaksi sebelum mapping COA</span>';
            }
            html += '</td>';

            html += '<td class="text-right klc-money">';
            if (trxCount > 0) {
                html += '<button type="button" class="klc-tx-trigger klc-btn-drilldown-coa" ' +
                    'data-coa-id="' + escapeHtml(coaKey) + '" ' +
                    'data-coa-label="' + escapeHtml(coaLabel) + '" ' +
                    'title="Klik untuk melihat daftar transaksi">' +
                    '<i class="fas fa-list-ul" aria-hidden="true"></i>' +
                    '<span>' + trxCount.toLocaleString('id-ID') + '</span>' +
                    '</button>';
            } else {
                html += '<span class="text-muted">0</span>';
            }
            html += '</td>';
            html += '<td class="text-right klc-money">' + escapeHtml(formatRupiah(row.kavling_nominal || 0)) + '</td>';
            html += '<td class="text-right klc-money">' + escapeHtml(formatRupiah(row.umum_nominal || 0)) + '</td>';
            html += '<td class="text-right klc-money"><strong>' + escapeHtml(formatRupiah(rowTotal)) + '</strong></td>';

            html += '<td class="text-right">';
            html += '<div class="klc-share-bar">';
            html += '<span class="klc-share-track" aria-hidden="true"><span class="klc-share-fill" style="width:' + pctClamped.toFixed(1) + '%"></span></span>';
            html += '<span class="klc-money">' + escapeHtml(formatPercent(pct)) + '</span>';
            html += '</div>';
            html += '</td>';
            html += '</tr>';
        });

        $tbody.html(html);
        if (totalTrx > 0) {
            $('#klc-coa-foot-trx').html(
                '<button type="button" class="klc-tx-trigger klc-btn-drilldown-coa-all" title="Klik untuk melihat daftar transaksi">' +
                '<i class="fas fa-list-ul" aria-hidden="true"></i>' +
                '<span>' + totalTrx.toLocaleString('id-ID') + '</span>' +
                '</button>'
            );
        } else {
            $('#klc-coa-foot-trx').text('0');
        }
        $('#klc-coa-foot-kavling').text(formatRupiah(totalKavling));
        $('#klc-coa-foot-umum').text(formatRupiah(totalUmum));
        $('#klc-coa-foot-total').text(formatRupiah(grandTotal));
        $tfoot.prop('hidden', false);
    }

    /* ======================================================================
       TAB 2: BIAYA KAVLING VS BIAYA UMUM
       ====================================================================== */
    function loadKavlingVsUmum() {
        var globalFilters = getGlobalFilters();
        if (!validateDateRange(globalFilters)) {
            return;
        }

        clearPageError();
        $('#klc-kvu-loading').prop('hidden', false);

        var subSearch = $.trim($('#klc-kvu-search').val() || '');

        var payload = $.extend({}, globalFilters, {
            search: subSearch
        });

        var seq = ++state.seq.kvu;
        $.ajax({
            url: urls.kavlingVsUmum,
            type: 'POST',
            dataType: 'json',
            headers: csrfHeaders(),
            data: appendCsrf(payload)
        }).done(function (res) {
            if (seq !== state.seq.kvu) {
                return;
            }
            updateToken(res);
            var data = (res && res.data) || {};
            var kavlingRows = Array.isArray(data.kavling_rows) ? data.kavling_rows : [];
            var umumRows = Array.isArray(data.umum_rows) ? data.umum_rows : [];
            var summary = data.summary || {};

            state.loadedTabs.kvu = true;
            state.dirtyTabs.kvu = false;

            renderKavlingVsUmum(kavlingRows, umumRows, summary, Boolean(globalFilters.id_cluster || globalFilters.id_jalan || subSearch));
        }).fail(function (xhr) {
            if (seq !== state.seq.kvu) {
                return;
            }
            showPageError(extractErrorMessage(xhr, 'Gagal memuat laporan Biaya Kavling vs Biaya Umum.'));
            renderKavlingVsUmum([], [], {}, false);
        }).always(function () {
            if (seq === state.seq.kvu) {
                $('#klc-kvu-loading').prop('hidden', true);
            }
        });
    }

    function renderKavlingVsUmum(kavlingRows, umumRows, summary, hasSubFilter) {
        var kavlingCount = Number(summary.kavling_count || kavlingRows.length || 0);
        var umumCount = Number(summary.umum_count || umumRows.length || 0);
        var totalKavling = Number(summary.total_kavling || 0);
        var totalUmum = Number(summary.total_umum || 0);
        var grandTotal = Number(summary.grand_total || 0);
        var ledgerTotal = Number(summary.ledger_cashout_total || 0);
        var ledgerSelisih = Number(summary.ledger_selisih || 0);
        var persenKavling = Number(summary.persen_kavling || 0);
        var persenUmum = Number(summary.persen_umum || 0);

        $('#klc-tab-count-kvu').text((kavlingRows.length + umumRows.length).toLocaleString('id-ID'));
        $('#klc-kvu-kpi-kavling').text(formatRupiah(totalKavling));
        $('#klc-kvu-kpi-kavling-pct').text(formatPercent(persenKavling));
        $('#klc-kvu-kpi-kavling-count').text(kavlingCount.toLocaleString('id-ID'));

        $('#klc-kvu-kpi-umum').text(formatRupiah(totalUmum));
        $('#klc-kvu-kpi-umum-pct').text(formatPercent(persenUmum));
        $('#klc-kvu-kpi-umum-count').text(umumCount.toLocaleString('id-ID'));

        $('#klc-kvu-kpi-grand').text(formatRupiah(grandTotal));

        // Banner Rekonsiliasi Ledger
        var $banner = $('#klc-ledger-check');
        var $badge = $('#klc-ledger-badge');
        var $note = $('#klc-ledger-note');
        $('#klc-ledger-grand').text(formatRupiah(grandTotal));
        $('#klc-ledger-total').text(formatRupiah(ledgerTotal));
        $('#klc-ledger-selisih').text(formatRupiah(ledgerSelisih));

        var isMatched = Math.abs(ledgerSelisih) < 0.01;
        $banner.toggleClass('is-matched', isMatched).toggleClass('is-mismatch', !isMatched);
        $badge
            .removeClass('klc-badge--neutral klc-badge--success klc-badge--warning')
            .addClass(isMatched ? 'klc-badge--success' : 'klc-badge--warning')
            .html(
                isMatched
                    ? '<i class="fas fa-check-circle" aria-hidden="true"></i>Terekonsiliasi (Selisih Rp 0)'
                    : '<i class="fas fa-exclamation-triangle" aria-hidden="true"></i>Selisih ' + escapeHtml(formatRupiah(ledgerSelisih))
            );

        if (hasSubFilter) {
            $note
                .text('Catatan: Total Ledger Cashout dihitung untuk proyek & rentang tanggal aktif (tanpa filter Cluster, Jalan, atau Pencarian).')
                .prop('hidden', false);
        } else {
            $note.prop('hidden', true).empty();
        }

        // Section 1: Rekap Biaya per Kavling
        var $kavBody = $('#klc-kvu-kavling-tbody');
        var $kavFoot = $('#klc-kvu-kavling-tfoot');
        var $kavEmpty = $('#klc-kvu-kavling-empty');

        if (!kavlingRows || kavlingRows.length === 0) {
            $kavBody.empty();
            $kavFoot.prop('hidden', true);
            $kavEmpty.html(
                '<div class="klc-empty-icon"><i class="fas fa-home"></i></div>' +
                '<h5>Belum Ada Alokasi Biaya Kavling</h5>' +
                '<p class="mb-0">Tidak ada realisasi Cashout per kavling yang cocok dengan filter aktif.</p>'
            ).prop('hidden', false);
        } else {
            $kavEmpty.prop('hidden', true).empty();
            var kavHtml = '';
            var sumKavTrx = 0;
            kavlingRows.forEach(function (row) {
                var trx = Number(row.transaksi_count || 0);
                sumKavTrx += trx;
                var locationParts = [];
                if (row.nama_cluster) {
                    locationParts.push(row.nama_cluster);
                }
                if (row.kavling_label) {
                    locationParts.push(row.kavling_label);
                } else if (row.nama_jalan || row.no_kavling) {
                    locationParts.push($.trim((row.nama_jalan || '') + ' ' + (row.no_kavling ? 'No ' + row.no_kavling : '')));
                }
                var primaryLoc = locationParts.length ? locationParts.join(' · ') : ('Kavling #' + (row.id_kavling || '-'));

                kavHtml += '<tr>';
                kavHtml += '<td>';
                kavHtml += '<div class="klc-cell-primary">' + escapeHtml(primaryLoc) + '</div>';
                if (row.nama_proyek) {
                    kavHtml += '<span class="klc-cell-sub">' + escapeHtml(row.nama_proyek) + '</span>';
                }
                kavHtml += '</td>';
                kavHtml += '<td>' + escapeHtml(row.nama_konsumen || '-') + '</td>';
                kavHtml += '<td class="text-right klc-money">';
                if (trx > 0 && Number(row.id_kavling || 0) > 0) {
                    kavHtml += '<button type="button" class="klc-tx-trigger klc-btn-drilldown-kavling" ' +
                        'data-kavling-id="' + escapeHtml(row.id_kavling) + '" ' +
                        'data-kavling-label="' + escapeHtml(primaryLoc) + '" ' +
                        'data-konsumen-label="' + escapeHtml(row.nama_konsumen || '') + '" ' +
                        'title="Klik untuk melihat daftar transaksi">' +
                        '<i class="fas fa-list-ul" aria-hidden="true"></i>' +
                        '<span>' + trx.toLocaleString('id-ID') + '</span>' +
                        '</button>';
                } else {
                    kavHtml += '<span class="text-muted">' + trx.toLocaleString('id-ID') + '</span>';
                }
                kavHtml += '</td>';
                kavHtml += '<td class="text-right klc-money"><strong>' + escapeHtml(formatRupiah(row.total_nominal || 0)) + '</strong></td>';
                kavHtml += '</tr>';
            });
            $kavBody.html(kavHtml);
            $('#klc-kvu-kavling-foot-trx').text(sumKavTrx.toLocaleString('id-ID'));
            $('#klc-kvu-kavling-foot-total').text(formatRupiah(totalKavling));
            $kavFoot.prop('hidden', false);
        }

        // Section 2: Rincian Biaya Umum Proyek
        var $umumBody = $('#klc-kvu-umum-tbody');
        var $umumFoot = $('#klc-kvu-umum-tfoot');
        var $umumEmpty = $('#klc-kvu-umum-empty');

        if (!umumRows || umumRows.length === 0) {
            $umumBody.empty();
            $umumFoot.prop('hidden', true);
            $umumEmpty.html(
                '<div class="klc-empty-icon"><i class="fas fa-building"></i></div>' +
                '<h5>Belum Ada Biaya Umum Proyek</h5>' +
                '<p class="mb-0">Tidak ada transaksi Cashout biaya umum proyek (tanpa kavling) pada filter aktif.</p>'
            ).prop('hidden', false);
        } else {
            $umumEmpty.prop('hidden', true).empty();
            var umumHtml = '';
            umumRows.forEach(function (row) {
                var coaLabel = '';
                if (row.coa_no_akun || row.coa_nama_akun) {
                    coaLabel = $.trim((row.coa_no_akun ? row.coa_no_akun + ' - ' : '') + (row.coa_nama_akun || ''));
                } else {
                    coaLabel = 'Tanpa COA';
                }

                umumHtml += '<tr>';
                umumHtml += '<td><span class="klc-code">' + escapeHtml(row.no_voucher || ('#' + (row.id_cashout || '-'))) + '</span></td>';
                umumHtml += '<td>' + escapeHtml(formatTanggal(row.tanggal_bayar)) + '</td>';
                umumHtml += '<td>' + escapeHtml(row.nama_proyek || '-') + '</td>';
                umumHtml += '<td>';
                umumHtml += '<div class="klc-cell-primary">' + escapeHtml(row.item || 'Cashout Keuangan') + '</div>';
                umumHtml += '<span class="klc-cell-sub">' + escapeHtml(coaLabel) + '</span>';
                umumHtml += '</td>';
                umumHtml += '<td>';
                umumHtml += '<div class="klc-cell-primary">' + escapeHtml(row.penerima || '-') + '</div>';
                if (row.keterangan) {
                    umumHtml += '<span class="klc-cell-sub">' + escapeHtml(row.keterangan) + '</span>';
                }
                umumHtml += '</td>';
                umumHtml += '<td class="text-right klc-money"><strong>' + escapeHtml(formatRupiah(row.nominal || 0)) + '</strong></td>';
                umumHtml += '</tr>';
            });
            $umumBody.html(umumHtml);
            $('#klc-kvu-umum-foot-total').text(formatRupiah(totalUmum));
            $umumFoot.prop('hidden', false);
        }
    }

    /* ======================================================================
       TAB 3: BELUM DICASHOUT KE DEPARTEMEN
       ====================================================================== */
    function loadBelumDicashout() {
        var globalFilters = getGlobalFilters();
        if (!validateDateRange(globalFilters)) {
            return;
        }

        clearPageError();
        $('#klc-belum-loading').prop('hidden', false);

        var payload = $.extend({}, globalFilters, {
            departemen: $('#klc-belum-departemen').val() || '',
            status_mode: $('#klc-belum-status').val() || 'belum_tuntas',
            search: $.trim($('#klc-belum-search').val() || '')
        });

        var seq = ++state.seq.belum;
        $.ajax({
            url: urls.belumDicashout,
            type: 'POST',
            dataType: 'json',
            headers: csrfHeaders(),
            data: appendCsrf(payload)
        }).done(function (res) {
            if (seq !== state.seq.belum) {
                return;
            }
            updateToken(res);
            var data = (res && res.data) || {};
            var rows = Array.isArray(data.rows) ? data.rows : [];
            var summary = data.summary || {};

            state.loadedTabs.belum = true;
            state.dirtyTabs.belum = false;

            renderBelumDicashout(rows, summary);
        }).fail(function (xhr) {
            if (seq !== state.seq.belum) {
                return;
            }
            showPageError(extractErrorMessage(xhr, 'Gagal memuat daftar pembayaran departemen yang belum dicashout.'));
            renderBelumDicashout([], {});
        }).always(function () {
            if (seq === state.seq.belum) {
                $('#klc-belum-loading').prop('hidden', true);
            }
        });
    }

    function renderBelumDicashout(rows, summary) {
        var totalCount = Number(summary.total_count || rows.length || 0);
        var totalNominal = Number(summary.total_nominal || 0);
        var totalCovered = Number(summary.total_covered || 0);
        var totalSisa = Number(summary.total_sisa || 0);
        var belumCount = Number(summary.belum_count || 0);
        var sebagianCount = Number(summary.sebagian_count || 0);
        var sudahCount = Number(summary.sudah_count || 0);

        $('#klc-tab-count-belum').text(totalCount.toLocaleString('id-ID'));
        $('#klc-belum-kpi-nominal').text(formatRupiah(totalNominal));
        $('#klc-belum-kpi-count').text(totalCount.toLocaleString('id-ID'));
        $('#klc-belum-kpi-covered').text(formatRupiah(totalCovered));
        $('#klc-belum-kpi-sisa').text(formatRupiah(totalSisa));
        $('#klc-belum-kpi-belum').text(belumCount.toLocaleString('id-ID'));
        $('#klc-belum-kpi-sebagian').text(sebagianCount.toLocaleString('id-ID'));
        $('#klc-belum-kpi-sudah').text(sudahCount.toLocaleString('id-ID'));
        $('#klc-belum-kpi-mode-label').text($.trim($('#klc-belum-status option:selected').text()) || 'Belum Tuntas');

        var $tbody = $('#klc-belum-tbody');
        var $tfoot = $('#klc-belum-tfoot');
        var $empty = $('#klc-belum-empty');

        if (!rows || rows.length === 0) {
            $tbody.empty();
            $tfoot.prop('hidden', true);
            $empty.html(
                '<div class="klc-empty-icon"><i class="fas fa-check-circle"></i></div>' +
                '<h5>Tidak Ada Item yang Belum Dicashout</h5>' +
                '<p class="mb-0">Semua pembayaran departemen pada filter ini sudah tuntas atau belum ada data input departemen.</p>'
            ).prop('hidden', false);
            return;
        }

        $empty.prop('hidden', true).empty();

        var html = '';
        rows.forEach(function (row) {
            var sisa = Number(row.nominal_sisa || 0);
            var unitInfo = row.kavling_label || '-';
            if (row.nama_konsumen) {
                unitInfo += ' · ' + row.nama_konsumen;
            }
            var sourceKey = String(row.source_type || '') + ':' + String(row.source_id || '');

            html += '<tr>';

            html += '<td>';
            html += '<div class="klc-cell-primary">' + escapeHtml(formatTanggal(row.tanggal)) + '</div>';
            if (row.created_by_name) {
                html += '<span class="klc-cell-sub">Oleh: ' + escapeHtml(row.created_by_name) + '</span>';
            }
            html += '</td>';

            html += '<td><span class="klc-badge klc-badge--dept">' + escapeHtml(row.departemen_label || row.departemen_code || '-') + '</span></td>';

            html += '<td>';
            html += '<div class="klc-cell-primary">' + escapeHtml(row.nama_proyek || '-') + '</div>';
            html += '<span class="klc-cell-sub">' + escapeHtml(unitInfo) + '</span>';
            html += renderMultiKavlingBadge(row);
            html += '</td>';

            html += '<td>';
            html += '<div class="klc-cell-primary">' + escapeHtml(row.item_label || '-') + '</div>';
            html += renderSubkonMetaHtml(row);
            if (row.keterangan) {
                html += '<span class="klc-cell-sub">' + escapeHtml(row.keterangan) + '</span>';
            }
            html += '</td>';

            html += '<td class="text-right klc-money">' + escapeHtml(formatRupiah(row.nominal || 0)) + '</td>';
            html += '<td class="text-right klc-money">' + escapeHtml(formatRupiah(row.nominal_covered || 0)) + '</td>';
            html += '<td class="text-right klc-money ' + (sisa > 0 ? 'klc-money--sisa' : 'klc-money--done') + '">' + escapeHtml(formatRupiah(sisa)) + '</td>';

            html += '<td>' + renderBelumStatusBadge(row.status_cashout, Boolean(row.has_snapshot_mismatch)) + '</td>';

            html += '<td class="text-center">';
            if (sisa > 0 && state.canCreateCashout) {
                var prefillUrl = row.prefill_url || buildCashoutPrefillUrl(sourceKey, row.id_proyek);
                html += '<a href="' + escapeHtml(prefillUrl) + '" class="btn btn-primary btn-sm klc-btn-create-cashout">';
                html += '<i class="fas fa-plus-circle mr-25"></i>Buat Cashout';
                html += '</a>';
            } else {
                html += '<span class="text-muted small">-</span>';
            }
            html += '</td>';

            html += '</tr>';
        });

        $tbody.html(html);
        $('#klc-belum-foot-nominal').text(formatRupiah(totalNominal));
        $('#klc-belum-foot-covered').text(formatRupiah(totalCovered));
        $('#klc-belum-foot-sisa').text(formatRupiah(totalSisa));
        $tfoot.prop('hidden', false);
    }

    /* ======================================================================
       MODAL DRILL-DOWN: DAFTAR TRANSAKSI CASHOUT BERPAGINASI
       ====================================================================== */
    function getSelectedOptionLabel(selector, emptyLabel) {
        var $sel = $(selector);
        var val = $sel.val() || '';
        if (!val) {
            return emptyLabel || '';
        }
        var $opt = $sel.find('option:selected');
        return $opt.length ? $.trim($opt.text()) : '';
    }

    function buildTxModalSubtitle(ctx) {
        var parts = [];
        if (ctx.contextLabel) {
            parts.push(ctx.contextLabel);
        }

        if (ctx.target_type === 'kavling' && !ctx.id_kavling) {
            parts.push('Target: Per Kavling');
        } else if (ctx.target_type === 'umum') {
            parts.push('Target: Biaya Umum Proyek');
        }

        if (ctx.date_from && ctx.date_to) {
            parts.push('Periode: ' + formatTanggal(ctx.date_from) + ' s/d ' + formatTanggal(ctx.date_to));
        } else if (ctx.date_from) {
            parts.push('Mulai: ' + formatTanggal(ctx.date_from));
        } else if (ctx.date_to) {
            parts.push('Sampai: ' + formatTanggal(ctx.date_to));
        } else {
            parts.push('Semua Periode');
        }

        var locParts = [getSelectedProjectLabel()];
        var clusterLabel = getSelectedOptionLabel('#klc-filter-cluster', '');
        var jalanLabel = getSelectedOptionLabel('#klc-filter-jalan', '');
        if (clusterLabel) {
            locParts.push('Cluster ' + clusterLabel);
        }
        if (jalanLabel) {
            locParts.push('Jalan ' + jalanLabel);
        }
        parts.push(locParts.join(' · '));

        return parts.join(' | ');
    }

    function buildPaginationItems(currentPage, totalPages) {
        if (totalPages <= 7) {
            var all = [];
            for (var p = 1; p <= totalPages; p++) {
                all.push(p);
            }
            return all;
        }

        var items = [1];
        var start = Math.max(2, currentPage - 1);
        var end = Math.min(totalPages - 1, currentPage + 1);

        if (currentPage <= 3) {
            start = 2;
            end = 4;
        } else if (currentPage >= totalPages - 2) {
            start = totalPages - 3;
            end = totalPages - 1;
        }

        if (start > 2) {
            items.push('ellipsis');
        }
        for (var i = start; i <= end; i++) {
            items.push(i);
        }
        if (end < totalPages - 1) {
            items.push('ellipsis');
        }
        items.push(totalPages);
        return items;
    }

    function renderTransaksiPagination(currentPage, totalPages) {
        var $ul = $('#klc-tx-pagination');
        if (!totalPages || totalPages < 1) {
            $ul.empty();
            return;
        }

        var html = '';
        var prevDisabled = currentPage <= 1;
        html += '<li class="page-item' + (prevDisabled ? ' disabled' : '') + '">';
        html += '<button type="button" class="page-link klc-tx-page-btn" data-page="' + (currentPage - 1) + '"' + (prevDisabled ? ' disabled' : '') + ' aria-label="Halaman sebelumnya">Prev</button>';
        html += '</li>';

        var items = buildPaginationItems(currentPage, totalPages);
        items.forEach(function (item) {
            if (item === 'ellipsis') {
                html += '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
            } else {
                var isActive = item === currentPage;
                html += '<li class="page-item' + (isActive ? ' active' : '') + '">';
                html += '<button type="button" class="page-link klc-tx-page-btn" data-page="' + item + '"' + (isActive ? ' aria-current="page"' : '') + '>' + item + '</button>';
                html += '</li>';
            }
        });

        var nextDisabled = currentPage >= totalPages;
        html += '<li class="page-item' + (nextDisabled ? ' disabled' : '') + '">';
        html += '<button type="button" class="page-link klc-tx-page-btn" data-page="' + (currentPage + 1) + '"' + (nextDisabled ? ' disabled' : '') + ' aria-label="Halaman berikutnya">Next</button>';
        html += '</li>';

        $ul.html(html);
    }

    function renderTransaksiModal(rows, pagination, summary) {
        var pg = pagination || {};
        var sm = summary || {};
        var page = Number(pg.page || txModalState.page || 1);
        var perPage = Number(pg.per_page || txModalState.per_page || 10);
        var totalItems = Number(pg.total_items || 0);
        var totalPages = Number(pg.total_pages || 0);
        var from = Number(pg.from || 0);
        var to = Number(pg.to || 0);

        txModalState.page = page;
        txModalState.per_page = perPage;
        txModalState.total_items = totalItems;
        txModalState.total_pages = totalPages;

        var totalTrx = Number(sm.total_transaksi != null ? sm.total_transaksi : totalItems);
        var totalNominal = Number(sm.total_nominal || 0);

        $('#klc-tx-summary-count').text(totalTrx.toLocaleString('id-ID'));
        $('#klc-tx-summary-nominal').text(formatRupiah(totalNominal));

        if (totalItems > 0 && from > 0 && to >= from) {
            $('#klc-tx-page-info').text(
                'Menampilkan ' + from.toLocaleString('id-ID') + '–' + to.toLocaleString('id-ID') +
                ' dari ' + totalItems.toLocaleString('id-ID') + ' transaksi'
            );
        } else {
            $('#klc-tx-page-info').text('Menampilkan 0 dari 0 transaksi');
        }

        renderTransaksiPagination(page, totalPages);

        var $tbody = $('#klc-tx-tbody');
        var $tableWrap = $('#klc-tx-table-wrap');
        var $empty = $('#klc-tx-empty');

        if (!rows || rows.length === 0) {
            $tbody.empty();
            $tableWrap.prop('hidden', true);
            $empty.html(
                '<div class="klc-tx-empty-icon"><i class="fas fa-receipt"></i></div>' +
                '<h5>Tidak Ada Transaksi Ditemukan</h5>' +
                '<p class="mb-0">Belum ada transaksi Cashout yang sesuai dengan filter atau kata kunci pencarian ini.</p>'
            ).prop('hidden', false);
            return;
        }

        $empty.prop('hidden', true).empty();
        $tableWrap.prop('hidden', false);

        var startNum = from > 0 ? from : (((page - 1) * perPage) + 1);
        var html = '';

        rows.forEach(function (row, idx) {
            var rowNum = startNum + idx;
            var coaLabel = '';
            if (row.coa_no_akun || row.coa_nama_akun) {
                coaLabel = $.trim((row.coa_no_akun ? row.coa_no_akun + ' - ' : '') + (row.coa_nama_akun || ''));
            } else {
                coaLabel = 'Tanpa COA (Historis)';
            }

            var kavCount = Number(row.kavling_count || 0);
            var isUmum = row.target_type === 'umum' || kavCount === 0;
            var nominalFiltered = Number(row.nominal_filtered != null ? row.nominal_filtered : (row.total_cashout || 0));
            var totalCashout = Number(row.total_cashout != null ? row.total_cashout : nominalFiltered);
            var hasPartialDiff = totalCashout > 0 && (totalCashout - nominalFiltered) > 0.005;

            html += '<tr>';
            html += '<td class="text-center text-muted font-weight-bold">' + rowNum.toLocaleString('id-ID') + '</td>';

            html += '<td>';
            html += '<div class="klc-code">' + escapeHtml(row.no_voucher || ('#' + (row.id_cashout || '-'))) + '</div>';
            html += '<span class="klc-cell-sub">' + escapeHtml(formatTanggal(row.tanggal_bayar)) + '</span>';
            if (row.nama_proyek) {
                html += '<span class="klc-cell-sub">' + escapeHtml(row.nama_proyek) + '</span>';
            }
            html += '</td>';

            html += '<td>';
            html += '<div class="klc-cell-primary">' + escapeHtml(row.item || 'Cashout Keuangan') + '</div>';
            html += '<span class="klc-cell-sub">' + escapeHtml(coaLabel) + '</span>';
            html += '</td>';

            html += '<td>';
            if (isUmum) {
                html += '<span class="klc-badge klc-badge--neutral"><i class="fas fa-building" aria-hidden="true"></i>Biaya Umum Proyek</span>';
            } else {
                html += '<span class="klc-badge klc-badge--dept"><i class="fas fa-home" aria-hidden="true"></i>' + kavCount.toLocaleString('id-ID') + ' Kavling</span>';
                if (row.kavling_summary) {
                    html += '<span class="klc-cell-sub">' + escapeHtml(row.kavling_summary) + '</span>';
                }
            }
            html += '</td>';

            html += '<td>';
            html += '<div class="klc-cell-primary">' + escapeHtml(row.penerima || '-') + '</div>';
            if (row.keterangan) {
                html += '<span class="klc-cell-sub">' + escapeHtml(row.keterangan) + '</span>';
            }
            if (row.add_by_name) {
                html += '<span class="klc-cell-sub">Input: ' + escapeHtml(row.add_by_name) + '</span>';
            }
            html += '</td>';

            html += '<td class="text-right klc-money">';
            html += '<strong>' + escapeHtml(formatRupiah(nominalFiltered)) + '</strong>';
            if (hasPartialDiff) {
                html += '<span class="klc-cell-sub">dari total ' + escapeHtml(formatRupiah(totalCashout)) + '</span>';
            }
            html += '</td>';

            html += '<td class="text-center">';
            if (row.has_lampiran && row.lampiran_access_url) {
                html += '<a href="' + escapeHtml(row.lampiran_access_url) + '" target="_blank" rel="noopener noreferrer" ' +
                    'class="btn btn-outline-primary btn-sm klc-tx-lampiran-btn" ' +
                    'title="' + escapeHtml(row.lampiran_name || 'Lihat Lampiran') + '">' +
                    '<i class="fas fa-paperclip mr-25" aria-hidden="true"></i>Lihat</a>';
            } else {
                html += '<span class="text-muted small">-</span>';
            }
            html += '</td>';
            html += '</tr>';
        });

        $tbody.html(html);
    }

    function loadTransaksiModalPage(page) {
        if (!urls.transaksi) {
            return;
        }

        txModalState.page = Math.max(1, Number(page || 1));
        $('#klc-tx-error').prop('hidden', true).empty();
        $('#klc-tx-loading').prop('hidden', false);

        var payload = {
            id_proyek: txModalState.id_proyek,
            date_from: txModalState.date_from,
            date_to: txModalState.date_to,
            id_cluster: txModalState.id_cluster,
            id_jalan: txModalState.id_jalan,
            target_type: txModalState.target_type || 'all',
            id_coa: txModalState.id_coa,
            id_kavling: txModalState.id_kavling,
            search: txModalState.search,
            page: txModalState.page,
            per_page: txModalState.per_page
        };

        var seq = ++txModalState.seq;
        $.ajax({
            url: urls.transaksi,
            type: 'POST',
            dataType: 'json',
            headers: csrfHeaders(),
            data: appendCsrf(payload)
        }).done(function (res) {
            if (seq !== txModalState.seq) {
                return;
            }
            updateToken(res);
            var data = (res && res.data) || {};
            var rows = Array.isArray(data.rows) ? data.rows : [];
            renderTransaksiModal(rows, data.pagination || {}, data.summary || {});
        }).fail(function (xhr) {
            if (seq !== txModalState.seq) {
                return;
            }
            $('#klc-tx-error')
                .text(extractErrorMessage(xhr, 'Gagal memuat daftar transaksi Cashout.'))
                .prop('hidden', false);
            renderTransaksiModal([], null, null);
        }).always(function () {
            if (seq === txModalState.seq) {
                $('#klc-tx-loading').prop('hidden', true);
            }
        });
    }

    function openTransaksiModal(options) {
        var opts = options || {};
        var globalFilters = getGlobalFilters();
        if (!validateDateRange(globalFilters)) {
            return;
        }

        txModalState.title = opts.title || 'Daftar Transaksi Cashout';
        txModalState.contextLabel = opts.contextLabel || '';
        txModalState.id_proyek = globalFilters.id_proyek;
        txModalState.date_from = globalFilters.date_from;
        txModalState.date_to = globalFilters.date_to;
        txModalState.id_cluster = globalFilters.id_cluster;
        txModalState.id_jalan = globalFilters.id_jalan;
        txModalState.target_type = opts.target_type || 'all';
        txModalState.id_coa = opts.id_coa != null ? String(opts.id_coa) : '';
        txModalState.id_kavling = opts.id_kavling != null ? String(opts.id_kavling) : '';
        txModalState.search = '';
        txModalState.page = 1;
        txModalState.per_page = Number($('#klc-tx-per-page').val() || 10);

        $('#klc-tx-search').val('');
        $('#klc-tx-modal-title').text(txModalState.title);
        $('#klc-tx-modal-subtitle').text(buildTxModalSubtitle(txModalState));
        $('#klc-tx-error').prop('hidden', true).empty();
        $('#klc-tx-empty').prop('hidden', true).empty();
        $('#klc-tx-table-wrap').prop('hidden', false);
        $('#klc-tx-tbody').empty();
        $('#klc-tx-pagination').empty();
        $('#klc-tx-summary-count').text('0');
        $('#klc-tx-summary-nominal').text('Rp 0');
        $('#klc-tx-page-info').text('Memuat...');

        $('#modal-laporan-cashout-list').modal('show');
        loadTransaksiModalPage(1);
    }

    function loadActiveTab(force) {
        if (state.activeTab === 'coa') {
            if (force || state.dirtyTabs.coa || !state.loadedTabs.coa) {
                loadPerCoa();
            }
        } else if (state.activeTab === 'kvu') {
            if (force || state.dirtyTabs.kvu || !state.loadedTabs.kvu) {
                loadKavlingVsUmum();
            }
        } else if (state.activeTab === 'belum') {
            if (force || state.dirtyTabs.belum || !state.loadedTabs.belum) {
                loadBelumDicashout();
            }
        }
    }

    function bindEvents() {
        // Tab switch (lazy load or reload if global filters changed)
        $('#klc-tabs a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
            var tabKey = String($(e.target).data('tab-key') || 'coa');
            state.activeTab = tabKey;
            loadActiveTab(false);
        });

        // Date preset buttons
        $('.klc-preset-btn').on('click', function () {
            var preset = String($(this).data('preset') || '1m');
            applyDatePreset(preset, true);
        });

        // Sync preset pill when manual date inputs change
        $('#klc-filter-date-from, #klc-filter-date-to').on('change', function () {
            syncActiveDatePreset();
        });

        // Global project change -> reload meta options (COA, Cluster, Jalan) & active tab
        $('#klc-filter-proyek').on('change', function () {
            var val = $(this).val() || '';
            markAllTabsDirty();
            reloadProjectMeta(val, function () {
                loadActiveTab(true);
            });
        });

        // Global Cluster & Jalan cascading filter
        $('#klc-filter-cluster').on('change', function () {
            populateJalanSelect($(this).val() || 0);
            markAllTabsDirty();
            loadActiveTab(true);
        });
        $('#klc-filter-jalan').on('change', function () {
            markAllTabsDirty();
            loadActiveTab(true);
        });

        // Global filter apply
        $('#klc-global-filter-form').on('submit', function (e) {
            e.preventDefault();
            if (!validateDateRange(getGlobalFilters())) {
                return;
            }
            syncActiveDatePreset();
            markAllTabsDirty();
            loadActiveTab(true);
        });

        // Global filter reset (kembalikan ke proyek aktif + rentang 1 bulan berjalan)
        $('#klc-btn-reset-global').on('click', function () {
            var prevProyek = $('#klc-filter-proyek').val() || '';
            var defaultRange = getDatePresetRange('1m');
            var resetFrom = config.defaultDateFrom || defaultRange.date_from;
            var resetTo = config.defaultDateTo || defaultRange.date_to;

            $('#klc-filter-proyek').val(defaultProjectVal);
            $('#klc-filter-cluster').val('');
            $('#klc-filter-jalan').val('');
            $('#klc-filter-date-from').val(resetFrom);
            $('#klc-filter-date-to').val(resetTo);
            setActiveDatePresetButton('1m');

            $('#klc-coa-target-type').val('all');
            $('#klc-coa-filter-id').val('');
            $('#klc-kvu-search').val('');
            $('#klc-belum-departemen').val('');
            $('#klc-belum-status').val('belum_tuntas');
            $('#klc-belum-search').val('');

            markAllTabsDirty();
            if (prevProyek !== defaultProjectVal) {
                reloadProjectMeta(defaultProjectVal, function () {
                    loadActiveTab(true);
                });
            } else {
                populateClusterSelect();
                populateJalanSelect(0);
                loadActiveTab(true);
            }
        });

        // Tab 1 sub-filters
        $('#klc-coa-target-type, #klc-coa-filter-id').on('change', function () {
            loadPerCoa();
        });
        $('#klc-coa-filter-form').on('submit', function (e) {
            e.preventDefault();
            loadPerCoa();
        });
        $('#klc-coa-btn-refresh').on('click', function () {
            loadPerCoa();
        });

        // Tab 1 drill-down triggers
        $('#klc-coa-tbody').on('click', '.klc-btn-drilldown-coa', function () {
            var coaId = $(this).attr('data-coa-id') || '';
            var coaLabel = $(this).attr('data-coa-label') || 'Tanpa COA (Historis)';
            openTransaksiModal({
                title: 'Daftar Transaksi Cashout',
                contextLabel: 'COA: ' + coaLabel,
                id_coa: coaId,
                id_kavling: '',
                target_type: $('#klc-coa-target-type').val() || 'all'
            });
        });

        $('#klc-coa-tfoot').on('click', '.klc-btn-drilldown-coa-all', function () {
            var selectedCoaId = $('#klc-coa-filter-id').val() || '';
            var selectedCoaLabel = selectedCoaId
                ? ('COA: ' + getSelectedOptionLabel('#klc-coa-filter-id', 'Semua Akun COA'))
                : 'Semua Akun COA';
            openTransaksiModal({
                title: 'Daftar Transaksi Cashout',
                contextLabel: selectedCoaLabel,
                id_coa: selectedCoaId,
                id_kavling: '',
                target_type: $('#klc-coa-target-type').val() || 'all'
            });
        });

        // Tab 2 sub-filters
        $('#klc-kvu-filter-form').on('submit', function (e) {
            e.preventDefault();
            loadKavlingVsUmum();
        });
        $('#klc-kvu-btn-refresh').on('click', function () {
            loadKavlingVsUmum();
        });

        // Tab 2 drill-down trigger (Rekap Biaya per Kavling)
        $('#klc-kvu-kavling-tbody').on('click', '.klc-btn-drilldown-kavling', function () {
            var kavlingId = $(this).attr('data-kavling-id') || '';
            var kavlingLabel = $(this).attr('data-kavling-label') || ('Kavling #' + kavlingId);
            var konsumenLabel = $(this).attr('data-konsumen-label') || '';
            var ctxLabel = 'Kavling: ' + kavlingLabel + (konsumenLabel ? (' (' + konsumenLabel + ')') : '');
            openTransaksiModal({
                title: 'Daftar Transaksi Cashout',
                contextLabel: ctxLabel,
                id_coa: '',
                id_kavling: kavlingId,
                target_type: 'kavling'
            });
        });

        // Tab 3 sub-filters
        $('#klc-belum-departemen, #klc-belum-status').on('change', function () {
            loadBelumDicashout();
        });
        $('#klc-belum-filter-form').on('submit', function (e) {
            e.preventDefault();
            loadBelumDicashout();
        });
        $('#klc-belum-btn-refresh').on('click', function () {
            loadBelumDicashout();
        });

        // Modal Daftar Transaksi: Search, Per-Page, & Pagination
        $('#klc-tx-search-form').on('submit', function (e) {
            e.preventDefault();
            txModalState.search = $.trim($('#klc-tx-search').val() || '');
            loadTransaksiModalPage(1);
        });

        $('#klc-tx-per-page').on('change', function () {
            txModalState.per_page = Number($(this).val() || 10);
            loadTransaksiModalPage(1);
        });

        $('#klc-tx-pagination').on('click', '.klc-tx-page-btn', function () {
            var $btn = $(this);
            if ($btn.prop('disabled') || $btn.closest('.page-item').hasClass('disabled')) {
                return;
            }
            var targetPage = Number($btn.data('page') || 0);
            if (targetPage >= 1 && targetPage !== txModalState.page) {
                loadTransaksiModalPage(targetPage);
            }
        });
    }

    $(document).ready(function () {
        var defaultRange = getDatePresetRange('1m');
        if (!$('#klc-filter-date-from').val()) {
            $('#klc-filter-date-from').val(config.defaultDateFrom || defaultRange.date_from);
        }
        if (!$('#klc-filter-date-to').val()) {
            $('#klc-filter-date-to').val(config.defaultDateTo || defaultRange.date_to);
        }
        syncActiveDatePreset();

        populateCoaSelect();
        populateClusterSelect();
        populateJalanSelect($('#klc-filter-cluster').val() || 0);
        bindEvents();
        loadActiveTab(true);
    });
})(jQuery);

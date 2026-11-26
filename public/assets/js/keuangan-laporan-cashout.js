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

    function getGlobalFilters() {
        return {
            id_proyek: $('#klc-filter-proyek').val() || '',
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
        var $sel = $('#klc-kvu-cluster');
        var prev = $sel.val() || '';
        var html = '<option value="">Semua Cluster</option>';

        state.clusterOptions.forEach(function (cl) {
            html += '<option value="' + escapeHtml(cl.id_cluster) + '">' + escapeHtml(cl.nama_cluster || '') + '</option>';
        });

        $sel.html(html);
        if (prev && $sel.find('option[value="' + prev.replace(/"/g, '\\"') + '"]').length) {
            $sel.val(prev);
        } else {
            $sel.val('');
        }
    }

    function populateJalanSelect(selectedClusterId) {
        var $sel = $('#klc-kvu-jalan');
        var prev = $sel.val() || '';
        var clusterIdNum = Number(selectedClusterId || 0);
        var html = '<option value="">Semua Jalan</option>';

        state.jalanOptions.forEach(function (jl) {
            if (clusterIdNum > 0 && Number(jl.id_cluster || 0) !== clusterIdNum) {
                return;
            }
            html += '<option value="' + escapeHtml(jl.id_jalan) + '">' + escapeHtml(jl.nama_jalan || '') + '</option>';
        });

        $sel.html(html);
        if (prev && $sel.find('option[value="' + prev.replace(/"/g, '\\"') + '"]').length) {
            $sel.val(prev);
        } else {
            $sel.val('');
        }
    }

    function reloadProjectMeta(proyekVal, doneCallback) {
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
            var rowTotal = Number(row.total_nominal || 0);
            var pct = grandTotal > 0 ? (rowTotal / grandTotal) * 100 : 0;
            var pctClamped = Math.max(0, Math.min(100, pct));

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

            html += '<td class="text-right klc-money">' + Number(row.transaksi_count || 0).toLocaleString('id-ID') + '</td>';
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
        $('#klc-coa-foot-trx').text(totalTrx.toLocaleString('id-ID'));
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

        var subCluster = $('#klc-kvu-cluster').val() || '';
        var subJalan = $('#klc-kvu-jalan').val() || '';
        var subSearch = $.trim($('#klc-kvu-search').val() || '');

        var payload = $.extend({}, globalFilters, {
            id_cluster: subCluster,
            id_jalan: subJalan,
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

            renderKavlingVsUmum(kavlingRows, umumRows, summary, Boolean(subCluster || subJalan || subSearch));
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
                kavHtml += '<td class="text-right klc-money">' + trx.toLocaleString('id-ID') + '</td>';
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
            html += '</td>';

            html += '<td>';
            html += '<div class="klc-cell-primary">' + escapeHtml(row.item_label || '-') + '</div>';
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
                var prefillUrl = buildCashoutPrefillUrl(sourceKey, row.id_proyek);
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

        // Global project change -> reload meta options & active tab
        $('#klc-filter-proyek').on('change', function () {
            var val = $(this).val() || '';
            markAllTabsDirty();
            reloadProjectMeta(val, function () {
                loadActiveTab(true);
            });
        });

        // Global filter apply
        $('#klc-global-filter-form').on('submit', function (e) {
            e.preventDefault();
            if (!validateDateRange(getGlobalFilters())) {
                return;
            }
            markAllTabsDirty();
            loadActiveTab(true);
        });

        // Global filter reset
        $('#klc-btn-reset-global').on('click', function () {
            var prevProyek = $('#klc-filter-proyek').val() || '';
            $('#klc-filter-proyek').val(defaultProjectVal);
            $('#klc-filter-date-from').val('');
            $('#klc-filter-date-to').val('');

            $('#klc-coa-target-type').val('all');
            $('#klc-coa-filter-id').val('');
            $('#klc-kvu-cluster').val('');
            $('#klc-kvu-jalan').val('');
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

        // Tab 2 sub-filters
        $('#klc-kvu-cluster').on('change', function () {
            populateJalanSelect($(this).val() || 0);
            loadKavlingVsUmum();
        });
        $('#klc-kvu-jalan').on('change', function () {
            loadKavlingVsUmum();
        });
        $('#klc-kvu-filter-form').on('submit', function (e) {
            e.preventDefault();
            loadKavlingVsUmum();
        });
        $('#klc-kvu-btn-refresh').on('click', function () {
            loadKavlingVsUmum();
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
    }

    $(document).ready(function () {
        if (!defaultProjectVal) {
            populateCoaSelect();
            populateClusterSelect();
            populateJalanSelect(0);
        }
        bindEvents();
        loadActiveTab(true);
    });
})(jQuery);

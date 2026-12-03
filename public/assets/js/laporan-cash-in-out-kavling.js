(function ($) {
    'use strict';

    var config = window.KAVLING_CASHFLOW_REPORT || {};
    var csrfName = config.csrfName || '';
    var csrfHash = config.csrfHash || '';
    var initialMeta = config.initialMeta || {};

    var allClusters = Array.isArray(initialMeta.cluster_options) ? initialMeta.cluster_options : [];
    var allJalan = Array.isArray(initialMeta.jalan_options) ? initialMeta.jalan_options : [];
    var summaryTable = null;
    var lastOrderState = { orderBy: 'default', orderDir: 'ASC' };

    function updateToken(response) {
        if (response && response.token) {
            csrfHash = response.token;
        }
    }

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function formatMoney(value) {
        var num = Number(value || 0);
        if (!isFinite(num)) {
            num = 0;
        }
        var prefix = num < 0 ? '-Rp ' : 'Rp ';
        return prefix + new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(Math.abs(Math.round(num)));
    }

    function formatNumber(value) {
        var num = Number(value || 0);
        if (!isFinite(num)) {
            num = 0;
        }
        return new Intl.NumberFormat('id-ID', {
            maximumFractionDigits: 0
        }).format(num);
    }

    function formatDate(value) {
        if (!value || value === '0000-00-00') {
            return '-';
        }
        var dateOnly = String(value).split(' ')[0];
        var parts = dateOnly.split('-');
        if (parts.length === 3) {
            return parts[2] + '-' + parts[1] + '-' + parts[0];
        }
        return String(value);
    }

    function formatLocalIsoDate(dateObj) {
        var y = dateObj.getFullYear();
        var m = String(dateObj.getMonth() + 1).padStart(2, '0');
        var d = String(dateObj.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    function showError(message) {
        $('#kavling_cashflow_error')
            .text(message || 'Gagal memuat laporan Summary Cash-In & Cash-Out Kavling.')
            .prop('hidden', false);
    }

    function clearError() {
        $('#kavling_cashflow_error').prop('hidden', true).empty();
    }

    function setTableLoading(isLoading) {
        $('#kavling_cashflow_loading').prop('hidden', !isLoading);
    }

    function getActiveFilters() {
        return {
            id_proyek: $('#filter_proyek').val() || '',
            id_cluster: $('#filter_cluster').val() || '',
            id_jalan: $('#filter_jalan').val() || '',
            status_filter: $('#filter_status').val() || 'all',
            date_from: ($('#filter_date_from').val() || '').trim(),
            date_to: ($('#filter_date_to').val() || '').trim()
        };
    }

    function validateFilters(filters) {
        if (filters.date_from && filters.date_to && filters.date_from > filters.date_to) {
            return 'Tanggal awal tidak boleh lebih besar dari tanggal akhir.';
        }
        return null;
    }

    function getPeriodLabel(filters) {
        if (!filters.date_from && !filters.date_to) {
            return 'Keseluruhan (All-Time)';
        }
        var fromLabel = filters.date_from ? formatDate(filters.date_from) : 'Awal';
        var toLabel = filters.date_to ? formatDate(filters.date_to) : 'Sekarang';
        return fromLabel + ' s/d ' + toLabel;
    }

    function updateActiveInfo() {
        var filters = getActiveFilters();
        var proyekText = $('#filter_proyek option:selected').text().trim() || 'Semua Proyek';
        var periodText = getPeriodLabel(filters);
        var clusterText = filters.id_cluster ? ($('#filter_cluster option:selected').text().trim() || '') : '';
        var jalanText = filters.id_jalan ? ($('#filter_jalan option:selected').text().trim() || '') : '';

        var parts = ['Proyek: <strong>' + escapeHtml(proyekText) + '</strong>'];
        if (clusterText) {
            parts.push('Cluster: <strong>' + escapeHtml(clusterText) + '</strong>');
        }
        if (jalanText) {
            parts.push('Jalan: <strong>' + escapeHtml(jalanText) + '</strong>');
        }
        parts.push('Periode: <strong>' + escapeHtml(periodText) + '</strong>');

        $('#kavling_cashflow_active_info').html(parts.join(' &middot; '));
    }

    function syncPresetButtons() {
        var fromVal = ($('#filter_date_from').val() || '').trim();
        var toVal = ($('#filter_date_to').val() || '').trim();

        var now = new Date();
        var todayIso = formatLocalIsoDate(now);
        var monthStartIso = formatLocalIsoDate(new Date(now.getFullYear(), now.getMonth(), 1));
        var yearStartIso = formatLocalIsoDate(new Date(now.getFullYear(), 0, 1));

        var matched = '';
        if (!fromVal && !toVal) {
            matched = 'all';
        } else if (fromVal === monthStartIso && toVal === todayIso) {
            matched = 'month';
        } else if (fromVal === yearStartIso && toVal === todayIso) {
            matched = 'year';
        }

        $('.kavling-cashflow-preset-btn').each(function () {
            var $btn = $(this);
            $btn.toggleClass('is-active', $btn.data('preset') === matched);
        });
    }

    function applyPreset(preset) {
        var now = new Date();
        var todayIso = formatLocalIsoDate(now);

        if (preset === 'all') {
            $('#filter_date_from').val('');
            $('#filter_date_to').val('');
        } else if (preset === 'month') {
            $('#filter_date_from').val(formatLocalIsoDate(new Date(now.getFullYear(), now.getMonth(), 1)));
            $('#filter_date_to').val(todayIso);
        } else if (preset === 'year') {
            $('#filter_date_from').val(formatLocalIsoDate(new Date(now.getFullYear(), 0, 1)));
            $('#filter_date_to').val(todayIso);
        }

        syncPresetButtons();
    }

    function renderClusterOptions(clusters, selectedClusterId) {
        var $select = $('#filter_cluster');
        var html = ['<option value="">Semua Cluster</option>'];

        (clusters || []).forEach(function (c) {
            var id = String(c.id_cluster || '');
            var name = c.nama_cluster || ('Cluster #' + id);
            var selected = selectedClusterId && String(selectedClusterId) === id ? ' selected' : '';
            html.push('<option value="' + escapeHtml(id) + '" data-proyek="' + escapeHtml(c.id_proyek || '') + '"' + selected + '>' + escapeHtml(name) + '</option>');
        });

        $select.html(html.join(''));
    }

    function renderJalanOptions(jalanList, clusterId, selectedJalanId) {
        var $select = $('#filter_jalan');
        var html = ['<option value="">Semua Jalan</option>'];
        var targetCluster = clusterId ? String(clusterId) : '';

        (jalanList || []).forEach(function (j) {
            if (targetCluster && String(j.id_cluster || '') !== targetCluster) {
                return;
            }
            var id = String(j.id_jalan || '');
            var name = j.nama_jalan || ('Jalan #' + id);
            var selected = selectedJalanId && String(selectedJalanId) === id ? ' selected' : '';
            html.push('<option value="' + escapeHtml(id) + '" data-cluster="' + escapeHtml(j.id_cluster || '') + '"' + selected + '>' + escapeHtml(name) + '</option>');
        });

        $select.html(html.join(''));
    }

    function fetchMetaForProject(idProyek) {
        if (!config.metaUrl) {
            return Promise.resolve();
        }

        // Backend meta() falls back to active_project when id_proyek is empty string,
        // whereas id_proyek=0 instructs backend to return options across all projects.
        var queryId = (idProyek === '' || idProyek == null) ? '0' : String(idProyek);

        return $.ajax({
            url: config.metaUrl,
            type: 'GET',
            data: { id_proyek: queryId },
            dataType: 'json'
        }).then(function (res) {
            updateToken(res);
            var data = (res && res.data) ? res.data : {};
            allClusters = Array.isArray(data.cluster_options) ? data.cluster_options : [];
            allJalan = Array.isArray(data.jalan_options) ? data.jalan_options : [];
            renderClusterOptions(allClusters, '');
            renderJalanOptions(allJalan, '', '');
        });
    }

    function renderCashflowBadge(status, netVal) {
        var normalized = String(status || '').toLowerCase();
        if (!normalized) {
            normalized = netVal > 0 ? 'surplus' : (netVal < 0 ? 'defisit' : 'impas');
        }
        if (normalized === 'surplus') {
            return '<span class="kc-badge kc-badge--success">Surplus</span>';
        }
        if (normalized === 'defisit') {
            return '<span class="kc-badge kc-badge--danger">Defisit</span>';
        }
        return '<span class="kc-badge kc-badge--neutral">Impas</span>';
    }

    function updateKpi(kpi) {
        var safe = kpi || {};
        var totalKavling = Number(safe.total_kavling || 0);
        var totalIn = Number(safe.total_cashin || 0);
        var totalOut = Number(safe.total_cashout || 0);
        var net = Number(safe.net_cashflow || 0);

        $('#kpi_total_kavling').text(formatNumber(totalKavling));
        $('#kpi_kavling_sub').text(totalKavling > 0 ? 'Kavling sesuai filter aktif' : 'Tidak ada kavling cocok');

        $('#kpi_total_cashin').text(formatMoney(totalIn));
        $('#kpi_cashin_breakdown').text(
            'Pembayaran: ' + formatMoney(safe.cashin_pembayaran) +
            ' \u00B7 Akad: ' + formatMoney(safe.cashin_akad) +
            ' \u00B7 Dajam: ' + formatMoney(safe.cashin_dajam)
        );

        $('#kpi_total_cashout').text(formatMoney(totalOut));
        $('#kpi_cashout_breakdown').text(
            'Keu: ' + formatMoney(safe.cashout_keuangan) +
            ' \u00B7 Prod: ' + formatMoney(safe.cashout_produksi) +
            ' \u00B7 Subkon: ' + formatMoney(safe.cashout_subkon) +
            ' \u00B7 MGM: ' + formatMoney(safe.cashout_mgm) +
            ' \u00B7 Pajak: ' + formatMoney(safe.cashout_pajak)
        );

        var $netEl = $('#kpi_net_cashflow');
        $netEl.text(formatMoney(net))
            .toggleClass('is-positive', net > 0)
            .toggleClass('is-negative', net < 0);

        var badgeHtml = renderCashflowBadge('', net);
        $('#kpi_net_sub').html(badgeHtml);
    }

    function updateFooter(kpi) {
        var safe = kpi || {};
        $('#foot_total_kavling').text(formatNumber(safe.total_kavling || 0) + ' Kavling');
        $('#foot_cashin_pembayaran').text(formatMoney(safe.cashin_pembayaran));
        $('#foot_cashin_akad').text(formatMoney(safe.cashin_akad));
        $('#foot_cashin_dajam').text(formatMoney(safe.cashin_dajam));
        $('#foot_total_cashin').text(formatMoney(safe.total_cashin));
        $('#foot_cashout_keuangan').text(formatMoney(safe.cashout_keuangan));
        $('#foot_cashout_produksi').text(formatMoney(safe.cashout_produksi));
        $('#foot_cashout_subkon').text(formatMoney(safe.cashout_subkon));
        $('#foot_cashout_mgm').text(formatMoney(safe.cashout_mgm));
        $('#foot_cashout_pajak').text(formatMoney(safe.cashout_pajak));
        $('#foot_total_cashout').text(formatMoney(safe.total_cashout));

        var net = Number(safe.net_cashflow || 0);
        var cls = net > 0 ? 'kc-net-val is-surplus' : (net < 0 ? 'kc-net-val is-defisit' : 'kc-net-val is-impas');
        $('#foot_net_cashflow').html('<span class="' + cls + '">' + escapeHtml(formatMoney(net)) + '</span>');
    }

    function buildSummaryPayload(dtParams) {
        var filters = getActiveFilters();
        var payload = $.extend({}, dtParams, filters);
        if (csrfName) {
            payload[csrfName] = csrfHash;
        }

        if (Array.isArray(dtParams.order) && dtParams.order.length > 0 && Array.isArray(dtParams.columns)) {
            var ord = dtParams.order[0];
            var col = dtParams.columns[ord.column] || {};
            lastOrderState = {
                orderBy: col.data || col.name || 'default',
                orderDir: String(ord.dir || 'asc').toUpperCase() === 'DESC' ? 'DESC' : 'ASC'
            };
        } else {
            lastOrderState = { orderBy: 'default', orderDir: 'ASC' };
        }

        return payload;
    }

    function initDataTable() {
        var moneyCell = function (data, type) {
            if (type === 'sort' || type === 'type') {
                return Number(data || 0);
            }
            return escapeHtml(formatMoney(data));
        };

        summaryTable = $('#kavling_cashflow_table').DataTable({
            processing: false,
            serverSide: true,
            responsive: false,
            autoWidth: false,
            searching: true,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, 250], [10, 25, 50, 100, 250]],
            order: [],
            language: {
                emptyTable: 'Tidak ada data kavling sesuai filter yang dipilih.',
                zeroRecords: 'Tidak ada data kavling yang cocok dengan pencarian.',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ kavling',
                infoEmpty: 'Menampilkan 0 dari 0 kavling',
                infoFiltered: '(disaring dari _MAX_ total kavling)',
                search: 'Cari Kavling / Konsumen:',
                paginate: {
                    first: 'Pertama',
                    last: 'Terakhir',
                    next: 'Berikutnya',
                    previous: 'Sebelumnya'
                }
            },
            ajax: function (dtParams, callback) {
                var filters = getActiveFilters();
                var validationError = validateFilters(filters);
                if (validationError) {
                    showError(validationError);
                    callback({
                        draw: dtParams.draw || 0,
                        recordsTotal: 0,
                        recordsFiltered: 0,
                        data: []
                    });
                    return;
                }

                clearError();
                setTableLoading(true);
                updateActiveInfo();

                var payload = buildSummaryPayload(dtParams);

                $.ajax({
                    url: config.summaryUrl,
                    type: 'POST',
                    data: payload,
                    dataType: 'json',
                    headers: csrfName ? { 'X-CSRF-TOKEN': csrfHash } : {}
                })
                    .done(function (res) {
                        updateToken(res);
                        if (!res || res.success === false || !res.data) {
                            showError((res && res.messages) || 'Gagal memuat laporan Summary Cash-In & Cash-Out.');
                            callback({
                                draw: dtParams.draw || 0,
                                recordsTotal: 0,
                                recordsFiltered: 0,
                                data: []
                            });
                            return;
                        }

                        var data = res.data;
                        updateKpi(data.kpi);
                        updateFooter(data.kpi);

                        callback({
                            draw: Number(data.draw || dtParams.draw || 0),
                            recordsTotal: Number(data.recordsTotal || 0),
                            recordsFiltered: Number(data.recordsFiltered || 0),
                            data: Array.isArray(data.rows) ? data.rows : []
                        });
                    })
                    .fail(function (xhr) {
                        var json = xhr.responseJSON || {};
                        updateToken(json);
                        showError(json.messages || 'Terjadi kesalahan jaringan saat memuat data laporan.');
                        callback({
                            draw: dtParams.draw || 0,
                            recordsTotal: 0,
                            recordsFiltered: 0,
                            data: []
                        });
                    })
                    .always(function () {
                        setTableLoading(false);
                    });
            },
            columns: [
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: 'alamat_kavling',
                    name: 'alamat_kavling',
                    className: 'kc-col-left',
                    render: function (data, type, row) {
                        if (type !== 'display') {
                            return data || '';
                        }
                        var subParts = [];
                        if (row.nama_proyek) {
                            subParts.push(row.nama_proyek);
                        }
                        if (row.nama_cluster) {
                            subParts.push(row.nama_cluster);
                        }
                        if (row.tipe_rumah) {
                            subParts.push('Tipe ' + row.tipe_rumah);
                        }
                        return '<div class="kc-unit-title">' + escapeHtml(row.alamat_kavling || '-') + '</div>' +
                            '<div class="kc-unit-meta">' + escapeHtml(subParts.join(' \u00B7 ') || '-') + '</div>';
                    }
                },
                {
                    data: 'nama_konsumen',
                    name: 'nama_konsumen',
                    className: 'kc-col-left',
                    render: function (data, type, row) {
                        if (type !== 'display') {
                            return data || '';
                        }
                        var unitBadgeClass = row.is_terjual ? 'kc-badge--success' : 'kc-badge--neutral';
                        var badges = '<span class="kc-badge ' + unitBadgeClass + '">' + escapeHtml(row.status_unit || 'Stock') + '</span>';
                        if (row.status_mkdt) {
                            badges += ' <span class="kc-badge kc-badge--primary">' + escapeHtml(row.status_mkdt) + '</span>';
                        }
                        return '<div class="kc-konsumen-name">' + escapeHtml(row.nama_konsumen || '-') + '</div>' +
                            '<div>' + badges + '</div>';
                    }
                },
                { data: 'cashin_pembayaran', className: 'kc-col-num', render: moneyCell },
                { data: 'cashin_akad', className: 'kc-col-num', render: moneyCell },
                { data: 'cashin_dajam', className: 'kc-col-num', render: moneyCell },
                { data: 'total_cashin', className: 'kc-col-num kc-col-total-in', render: moneyCell },
                { data: 'cashout_keuangan', className: 'kc-col-num', render: moneyCell },
                { data: 'cashout_produksi', className: 'kc-col-num', render: moneyCell },
                { data: 'cashout_subkon', className: 'kc-col-num', render: moneyCell },
                { data: 'cashout_mgm', className: 'kc-col-num', render: moneyCell },
                { data: 'cashout_pajak', className: 'kc-col-num', render: moneyCell },
                { data: 'total_cashout', className: 'kc-col-num kc-col-total-out', render: moneyCell },
                {
                    data: 'net_cashflow',
                    className: 'kc-col-num',
                    render: function (data, type, row) {
                        var num = Number(data || 0);
                        if (type !== 'display') {
                            return num;
                        }
                        var cls = num > 0 ? 'is-surplus' : (num < 0 ? 'is-defisit' : 'is-impas');
                        return '<span class="kc-net-val ' + cls + '">' + escapeHtml(formatMoney(num)) + '</span>' +
                            renderCashflowBadge(row.status_cashflow, num);
                    }
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function (data, type, row) {
                        return '<button type="button" class="btn btn-sm btn-outline-primary kc-btn-detail" data-id-kavling="' +
                            escapeHtml(row.id_kavling) + '" title="Lihat rincian transaksi">' +
                            '<i class="fas fa-eye mr-25"></i>Detail</button>';
                    }
                }
            ]
        });
    }

    function renderDetailModal(data, filters) {
        var kavling = data.kavling || {};
        var summary = data.summary || {};
        var cashInRows = Array.isArray(data.cash_in_rows) ? data.cash_in_rows : [];
        var cashOutRows = Array.isArray(data.cash_out_rows) ? data.cash_out_rows : [];

        $('#detail_modal_title').text('Detail Cash Flow \u2014 ' + (kavling.alamat_kavling || 'Kavling'));
        $('#detail_modal_subtitle').text(
            [kavling.nama_proyek || '-', kavling.nama_cluster || ''].filter(Boolean).join(' \u00B7 ')
        );
        $('#detail_modal_status_badge')
            .replaceWith(
                $(renderCashflowBadge(summary.status_cashflow, Number(summary.net_cashflow || 0)))
                    .attr('id', 'detail_modal_status_badge')
            );

        $('#detail_info_proyek').text(kavling.nama_proyek || '-');
        $('#detail_info_cluster').text(kavling.nama_cluster || '-');
        $('#detail_info_alamat').text(kavling.alamat_kavling || '-');
        $('#detail_info_tipe').text(kavling.tipe_rumah || '-');
        $('#detail_info_konsumen').text(kavling.nama_konsumen || '-');

        var statusParts = [kavling.status_unit || 'Stock'];
        if (kavling.status_mkdt) {
            statusParts.push(kavling.status_mkdt);
        }
        $('#detail_info_status').text(statusParts.join(' \u00B7 '));

        $('#detail_cashin_count').text(formatNumber(summary.cashin_count || cashInRows.length));
        $('#detail_cashout_count').text(formatNumber(summary.cashout_count || cashOutRows.length));
        $('#detail_summary_cashin').text(formatMoney(summary.total_cashin));
        $('#detail_summary_cashout').text(formatMoney(summary.total_cashout));

        var netVal = Number(summary.net_cashflow || 0);
        $('#detail_summary_net')
            .text(formatMoney(netVal))
            .css('color', netVal > 0 ? '#166534' : (netVal < 0 ? '#dc2626' : '#111827'));

        $('#detail_tab_cashin_badge').text(formatNumber(cashInRows.length));
        $('#detail_tab_cashout_badge').text(formatNumber(cashOutRows.length));

        $('#detail_cashin_chips').html(
            '<span class="kc-breakdown-chip">Pembayaran Konsumen:<strong>' + escapeHtml(formatMoney(summary.cashin_pembayaran)) + '</strong></span>' +
            '<span class="kc-breakdown-chip">Pencairan Akad / KPR:<strong>' + escapeHtml(formatMoney(summary.cashin_akad)) + '</strong></span>' +
            '<span class="kc-breakdown-chip">Dana Jaminan:<strong>' + escapeHtml(formatMoney(summary.cashin_dajam)) + '</strong></span>'
        );

        $('#detail_cashout_chips').html(
            '<span class="kc-breakdown-chip">Keuangan:<strong>' + escapeHtml(formatMoney(summary.cashout_keuangan)) + '</strong></span>' +
            '<span class="kc-breakdown-chip">Produksi:<strong>' + escapeHtml(formatMoney(summary.cashout_produksi)) + '</strong></span>' +
            '<span class="kc-breakdown-chip">Subkon:<strong>' + escapeHtml(formatMoney(summary.cashout_subkon)) + '</strong></span>' +
            '<span class="kc-breakdown-chip">MGM:<strong>' + escapeHtml(formatMoney(summary.cashout_mgm)) + '</strong></span>' +
            '<span class="kc-breakdown-chip">Pajak:<strong>' + escapeHtml(formatMoney(summary.cashout_pajak)) + '</strong></span>'
        );

        if (cashInRows.length === 0) {
            $('#detail_cashin_tbody').html(
                '<tr><td colspan="5" class="text-center text-muted py-2">Tidak ada transaksi Cash-In pada periode ini.</td></tr>'
            );
        } else {
            var inHtml = cashInRows.map(function (row) {
                return '<tr>' +
                    '<td class="kc-mono">' + escapeHtml(formatDate(row.tanggal_transaksi)) + '</td>' +
                    '<td><span class="kc-badge kc-badge--primary">' + escapeHtml(row.kategori_label || row.kategori || '-') + '</span></td>' +
                    '<td>' + escapeHtml(row.label || '-') + '</td>' +
                    '<td>' + escapeHtml(row.keterangan || '-') + '</td>' +
                    '<td class="text-right font-weight-bold">' + escapeHtml(formatMoney(row.nominal)) + '</td>' +
                    '</tr>';
            }).join('');
            $('#detail_cashin_tbody').html(inHtml);
        }

        if (cashOutRows.length === 0) {
            $('#detail_cashout_tbody').html(
                '<tr><td colspan="7" class="text-center text-muted py-2">Tidak ada transaksi Cash-Out pada periode ini.</td></tr>'
            );
        } else {
            var outHtml = cashOutRows.map(function (row) {
                var coaParts = [];
                if (row.coa_no_akun) {
                    coaParts.push(row.coa_no_akun);
                }
                if (row.coa_nama_akun) {
                    coaParts.push(row.coa_nama_akun);
                }
                var coaSub = coaParts.length > 0
                    ? '<div class="text-muted small">' + escapeHtml(coaParts.join(' - ')) + '</div>'
                    : '';

                var voucherParts = [];
                if (row.no_voucher) {
                    voucherParts.push('<span class="kc-mono">' + escapeHtml(row.no_voucher) + '</span>');
                }
                if (row.penerima) {
                    voucherParts.push('<div class="small text-muted">' + escapeHtml(row.penerima) + '</div>');
                }
                var voucherHtml = voucherParts.length > 0 ? voucherParts.join('') : '-';

                var allocNote = '';
                if (Number(row.kavling_count || 1) > 1 && Number(row.total_header || 0) > 0) {
                    allocNote = '<div class="small text-muted">Alokasi ke ' +
                        escapeHtml(row.kavling_count) + ' kavling (Total: ' +
                        escapeHtml(formatMoney(row.total_header)) + ')</div>';
                }

                var lampiranHtml = '<span class="text-muted">-</span>';
                if (row.has_lampiran && row.lampiran_url) {
                    lampiranHtml = '<div class="d-inline-flex align-items-center" style="gap:.35rem;">' +
                        '<a href="' + escapeHtml(row.lampiran_url) + '" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary" title="Lihat lampiran">' +
                        '<i class="fas fa-external-link-alt mr-25"></i>Lihat</a>';
                    if (row.lampiran_download_url) {
                        lampiranHtml += '<a href="' + escapeHtml(row.lampiran_download_url) + '" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary" title="Unduh lampiran">' +
                            '<i class="fas fa-download"></i></a>';
                    }
                    lampiranHtml += '</div>';
                }

                return '<tr>' +
                    '<td class="kc-mono">' + escapeHtml(formatDate(row.tanggal_transaksi)) + '</td>' +
                    '<td><span class="kc-badge kc-badge--warning">' + escapeHtml(row.departemen || row.kategori || '-') + '</span></td>' +
                    '<td><div class="font-weight-bold">' + escapeHtml(row.item || '-') + '</div>' + coaSub + '</td>' +
                    '<td>' + voucherHtml + '</td>' +
                    '<td>' + escapeHtml(row.keterangan || '-') + allocNote + '</td>' +
                    '<td class="text-right font-weight-bold">' + escapeHtml(formatMoney(row.nominal)) + '</td>' +
                    '<td class="text-center">' + lampiranHtml + '</td>' +
                    '</tr>';
            }).join('');
            $('#detail_cashout_tbody').html(outHtml);
        }

        $('#detail_modal_period_note').text('Periode: ' + getPeriodLabel(filters));
    }

    function openDetailModal(idKavling) {
        if (!idKavling) {
            return;
        }

        var filters = getActiveFilters();
        $('#detail_modal_title').text('Detail Cash-In & Cash-Out Kavling');
        $('#detail_modal_subtitle').text('Memuat informasi kavling...');
        $('#detail_modal_error').prop('hidden', true).empty();
        $('#detail_modal_content').prop('hidden', true);
        $('#detail_modal_loading').prop('hidden', false);
        $('#detail_tab_cashin').tab('show');
        $('#kavling_cashflow_detail_modal').modal('show');

        var payload = {
            id_kavling: idKavling,
            date_from: filters.date_from,
            date_to: filters.date_to
        };
        if (csrfName) {
            payload[csrfName] = csrfHash;
        }

        $.ajax({
            url: config.detailUrl,
            type: 'POST',
            data: payload,
            dataType: 'json',
            headers: csrfName ? { 'X-CSRF-TOKEN': csrfHash } : {}
        })
            .done(function (res) {
                updateToken(res);
                if (!res || res.success === false || !res.data) {
                    $('#detail_modal_error')
                        .text((res && res.messages) || 'Gagal memuat detail transaksi kavling.')
                        .prop('hidden', false);
                    return;
                }

                renderDetailModal(res.data, filters);
                $('#detail_modal_content').prop('hidden', false);
            })
            .fail(function (xhr) {
                var json = xhr.responseJSON || {};
                updateToken(json);
                $('#detail_modal_error')
                    .text(json.messages || 'Terjadi kesalahan saat mengambil detail transaksi kavling.')
                    .prop('hidden', false);
            })
            .always(function () {
                $('#detail_modal_loading').prop('hidden', true);
            });
    }

    function exportExcel() {
        if (!config.exportExcelUrl) {
            return;
        }
        var filters = getActiveFilters();
        var validationError = validateFilters(filters);
        if (validationError) {
            showError(validationError);
            return;
        }

        var searchVal = summaryTable ? summaryTable.search() : '';
        var params = new URLSearchParams({
            id_proyek: filters.id_proyek,
            id_cluster: filters.id_cluster,
            id_jalan: filters.id_jalan,
            status_filter: filters.status_filter,
            date_from: filters.date_from,
            date_to: filters.date_to,
            search: searchVal || '',
            order_by: lastOrderState.orderBy || 'default',
            order_dir: lastOrderState.orderDir || 'ASC'
        });

        window.location.assign(config.exportExcelUrl + '?' + params.toString());
    }

    function resetFilters() {
        var activeProjectId = (initialMeta.active_project && initialMeta.active_project.id)
            ? String(initialMeta.active_project.id)
            : '';

        $('#filter_proyek').val(activeProjectId);
        $('#filter_status').val('all');
        applyPreset('all');

        if (summaryTable) {
            summaryTable.search('');
        }

        fetchMetaForProject(activeProjectId)
            .always(function () {
                if (summaryTable) {
                    summaryTable.ajax.reload();
                }
            });
    }

    function bindEvents() {
        $('#filter_proyek').on('change', function () {
            var selectedProyek = $(this).val() || '';
            fetchMetaForProject(selectedProyek)
                .fail(function () {
                    showError('Gagal memuat daftar cluster dan jalan untuk proyek terpilih.');
                })
                .always(function () {
                    if (summaryTable) {
                        summaryTable.ajax.reload();
                    }
                });
        });

        $('#filter_cluster').on('change', function () {
            var selectedCluster = $(this).val() || '';
            renderJalanOptions(allJalan, selectedCluster, '');
        });

        $('.kavling-cashflow-preset-btn').on('click', function () {
            var preset = $(this).data('preset');
            applyPreset(preset);
            if (summaryTable) {
                summaryTable.ajax.reload();
            }
        });

        $('#filter_date_from, #filter_date_to').on('change', function () {
            syncPresetButtons();
        });

        $('#btn_apply_filter').on('click', function () {
            if (summaryTable) {
                summaryTable.ajax.reload();
            }
        });

        $('#btn_reset_filter').on('click', function () {
            resetFilters();
        });

        $('#btn_export_excel').on('click', function () {
            exportExcel();
        });

        $('#kavling_cashflow_table').on('click', '.kc-btn-detail', function () {
            var idKavling = Number($(this).data('id-kavling') || 0);
            openDetailModal(idKavling);
        });
    }

    $(function () {
        if (!config.summaryUrl) {
            return;
        }
        syncPresetButtons();
        updateActiveInfo();
        initDataTable();
        bindEvents();
    });
})(jQuery);

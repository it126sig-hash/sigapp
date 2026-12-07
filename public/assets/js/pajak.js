/* ==========================================================================
   MODUL: PAJAK - KELOLA PAJAK (PPh Final 4(2) & PPN)
   ========================================================================== */
(function (window, document, $) {
    'use strict';

    const cfg = window.KELOLA_PAJAK_CONFIG || {};
    const baseUrl = String(cfg.baseUrl || '/').replace(/\/?$/, '/');
    const urls = Object.assign({
        meta: baseUrl + 'api/pajak/meta',
        list: baseUrl + 'api/pajak/list',
        getOne: baseUrl + 'api/pajak/get-one',
        save: baseUrl + 'api/pajak/save',
        createCashout: baseUrl + 'api/pajak/create-cashout',
        cashoutPage: baseUrl + 'keuangan/cashout'
    }, cfg.urls || {});

    const state = {
        meta: cfg.initialMeta || {},
        metaProyekId: Number((cfg.initialMeta && cfg.initialMeta.active_project && cfg.initialMeta.active_project.id) || 0),
        metaCacheByProyek: {},
        rows: [],
        rowsByKavling: {},
        dataTable: null,
        searchTimer: null,
        activeCashoutRow: null,
        activeCashoutMeta: null,
        isSubmittingCashout: false
    };

    if (state.metaProyekId > 0) {
        state.metaCacheByProyek[state.metaProyekId] = state.meta;
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, function (ch) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[ch];
        });
    }

    function formatRupiah(value) {
        const num = Number(value || 0);
        if (!Number.isFinite(num)) return 'Rp 0';
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function formatNumberInput(value) {
        const num = Math.round(Number(value || 0));
        if (!Number.isFinite(num) || num <= 0) return '';
        return num.toLocaleString('en-US');
    }

    function parseNumericInput(value) {
        if (typeof value === 'number') return Number.isFinite(value) ? value : 0;
        const cleaned = String(value || '').replace(/[^\d.-]/g, '');
        const parsed = parseFloat(cleaned);
        return Number.isFinite(parsed) ? parsed : 0;
    }

    function formatDateShort(dateStr) {
        if (!dateStr) return '-';
        if (typeof window.format_date === 'function') {
            return window.format_date(dateStr) || '-';
        }
        return String(dateStr);
    }

    function syncCsrf(token) {
        if (!token) return;
        cfg.csrfHash = token;
        if (typeof window.csrfHash !== 'undefined') {
            window.csrfHash = token;
        }
        const name = cfg.csrfName || window.csrfName || '';
        if (name) {
            $('input[name="' + name + '"]').val(token);
        }
    }

    function getCsrfPayload() {
        const name = cfg.csrfName || window.csrfName || 'csrf_test_name';
        const hash = (typeof window.csrfHash !== 'undefined' && window.csrfHash) ? window.csrfHash : (cfg.csrfHash || '');
        const obj = {};
        obj[name] = hash;
        return obj;
    }

    function canCreateCashout() {
        const perms = (state.meta && state.meta.permissions) || {};
        if (typeof perms.can_create_cashout === 'boolean') {
            return perms.can_create_cashout;
        }
        return Boolean(cfg.canCreateCashout);
    }

    function showErrorBanner(message) {
        const $banner = $('#kpjk-error-banner');
        if (!message) {
            $banner.attr('hidden', true).text('');
            return;
        }
        $banner.text(message).removeAttr('hidden');
    }

    function setLoading(isLoading) {
        const $bar = $('#kpjk-loading-bar');
        if (isLoading) {
            $bar.removeAttr('hidden');
        } else {
            $bar.attr('hidden', true);
        }
    }

    function statusPajakBadge(status, roleType) {
        if (status === 'dibayar' || status === 'selesai') {
            return '<span class="kpjk-badge kpjk-badge--success"><i class="fas fa-check-circle"></i> Dibayar</span>';
        }
        if (status === 'belum_bayar') {
            return '<span class="kpjk-badge kpjk-badge--warning"><i class="fas fa-clock"></i> Belum Bayar</span>';
        }
        if (status === 'sebagian') {
            return '<span class="kpjk-badge kpjk-badge--primary"><i class="fas fa-adjust"></i> Sebagian</span>';
        }
        return '<span class="kpjk-badge kpjk-badge--muted">' + (roleType === 'cashout' ? 'Belum Input' : 'Belum Input') + '</span>';
    }

    function statusCashoutBadge(status) {
        if (status === 'lunas_cashout') {
            return '<span class="kpjk-badge kpjk-badge--success"><i class="fas fa-check-double"></i> Lunas CashOut</span>';
        }
        if (status === 'sebagian') {
            return '<span class="kpjk-badge kpjk-badge--warning"><i class="fas fa-hourglass-half"></i> Sebagian CashOut</span>';
        }
        if (status === 'belum_cashout') {
            return '<span class="kpjk-badge kpjk-badge--danger"><i class="fas fa-exclamation-circle"></i> Belum CashOut</span>';
        }
        return '<span class="kpjk-badge kpjk-badge--muted">Belum Ada Pajak</span>';
    }

    function renderTaxCell(taxObj, isPpn) {
        const t = taxObj || {};
        const nilai = Number(t.nilai || 0);
        if (nilai <= 0 && (!t.status || t.status === 'belum_input')) {
            return statusPajakBadge('belum_input') + '<div class="kpjk-cell-sub">Belum ada nominal</div>';
        }

        const tarifStr = t.tarif_besar !== null && t.tarif_besar !== undefined
            ? (Number(t.tarif_besar) + '%' + (t.tarif_ket ? ' (' + t.tarif_ket + ')' : ''))
            : '-';

        const metaLines = [];
        metaLines.push('Tarif: <strong>' + escapeHtml(tarifStr) + '</strong>');
        if (isPpn && t.no_faktur) {
            metaLines.push('Faktur: <span class="kpjk-mono">' + escapeHtml(t.no_faktur) + '</span>');
        }
        if (t.id_billing) {
            metaLines.push('Billing: <span class="kpjk-mono">' + escapeHtml(t.id_billing) + '</span>');
        }
        if (t.ntpn) {
            metaLines.push('NTPN: <span class="kpjk-mono">' + escapeHtml(t.ntpn) + '</span>');
        }
        if (t.tgl_bayar) {
            metaLines.push('Tgl Bayar: ' + escapeHtml(formatDateShort(t.tgl_bayar)));
        }

        return '<div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:.25rem;">' +
            '<span class="kpjk-nominal">' + escapeHtml(formatRupiah(nilai)) + '</span>' +
            statusPajakBadge(t.status) +
            '</div>' +
            '<div class="kpjk-cell-sub">' + metaLines.join('<br>') + '</div>';
    }

    function collectVouchers(cashoutObj) {
        const co = cashoutObj || {};
        const list = [];
        ['pph42', 'ppn'].forEach(function (key) {
            const label = key === 'pph42' ? 'PPh' : 'PPN';
            const linked = (co[key] && Array.isArray(co[key].linked_cashouts)) ? co[key].linked_cashouts : [];
            linked.forEach(function (vc) {
                if (vc && vc.no_voucher) {
                    list.push({
                        taxLabel: label,
                        id_cashout: vc.id_cashout || 0,
                        no_voucher: vc.no_voucher,
                        tanggal_bayar: vc.tanggal_bayar || '',
                        nominal_covered: Number(vc.nominal_covered || 0)
                    });
                }
            });
        });
        return list;
    }

    function renderCashoutCell(row) {
        const co = row.cashout || {};
        const status = row.status_cashout || 'belum_input';
        const sisa = Number(co.total_sisa || 0);
        const covered = Number(co.total_covered || 0);
        const vouchers = collectVouchers(co);
        const cashoutUrl = urls.cashoutPage || (baseUrl + 'keuangan/cashout');
        const allowCashoutLink = canCreateCashout() === true;

        let voucherHtml = '';
        if (vouchers.length > 0) {
            voucherHtml = '<div class="kpjk-voucher-list">';
            vouchers.forEach(function (vc) {
                const chipContent = '<i class="fas fa-receipt"></i> ' +
                    '<span>' + escapeHtml(vc.no_voucher) + '</span>' +
                    '<span class="text-muted">(' + escapeHtml(vc.taxLabel) + ')</span>';

                if (allowCashoutLink) {
                    const href = cashoutUrl + '?search=' + encodeURIComponent(vc.no_voucher);
                    voucherHtml += '<a href="' + escapeHtml(href) + '" class="kpjk-voucher-chip" title="Lihat voucher di Menu CashOut">' +
                        chipContent +
                        '</a>';
                } else {
                    voucherHtml += '<span class="kpjk-voucher-chip kpjk-voucher-chip--readonly" title="Nomor voucher CashOut Keuangan">' +
                        chipContent +
                        '</span>';
                }
            });
            voucherHtml += '</div>';
        }

        const detailLines = [];
        if (covered > 0) {
            detailLines.push('Tercover: <strong>' + escapeHtml(formatRupiah(covered)) + '</strong>');
        }
        if (sisa > 0.004) {
            detailLines.push('Sisa: <strong class="text-danger">' + escapeHtml(formatRupiah(sisa)) + '</strong>');
        }

        return '<div>' + statusCashoutBadge(status) + '</div>' +
            voucherHtml +
            (detailLines.length ? '<div class="kpjk-cell-sub">' + detailLines.join(' · ') + '</div>' : '');
    }

    function renderFilesCell(row) {
        const files = row.files || {};
        const total = Number(files.total || 0);
        const pphCount = Number(files.pph42 || 0);
        const ppnCount = Number(files.ppn || 0);

        if (total <= 0) {
            return '<span class="kpjk-badge kpjk-badge--muted">0 berkas</span>';
        }

        return '<span class="kpjk-badge kpjk-badge--primary"><i class="fas fa-paperclip"></i> ' + total + ' berkas</span>' +
            '<div class="kpjk-cell-sub">PPh: ' + pphCount + ' · PPN: ' + ppnCount + '</div>';
    }

    function renderActionsCell(row) {
        const idKavling = Number(row.id_kavling || 0);
        const co = row.cashout || {};
        const totalSisa = Number(co.total_sisa || 0);
        const canCashoutBtn = canCreateCashout() && Boolean(row.has_pajak) && totalSisa > 0.004;

        let html = '<div class="kpjk-action-stack">' +
            '<button type="button" class="btn btn-sm btn-outline-primary kpjk-btn-kelola" data-id-kavling="' + idKavling + '">' +
            '<i class="fas fa-edit mr-25"></i>Kelola Pajak' +
            '</button>';

        if (canCashoutBtn) {
            html += '<button type="button" class="btn btn-sm btn-primary kpjk-btn-cashout" data-id-kavling="' + idKavling + '">' +
                '<i class="fas fa-cash-register mr-25"></i>Catat ke CashOut' +
                '</button>';
        }

        html += '</div>';
        return html;
    }

    function initDataTable() {
        if (state.dataTable) return;

        state.dataTable = $('#tbl-kelola-pajak').DataTable({
            data: [],
            deferRender: true,
            autoWidth: false,
            pageLength: 25,
            order: [],
            language: {
                emptyTable: 'Tidak ada data kavling pajak yang sesuai dengan filter.',
                zeroRecords: 'Tidak ada data kavling pajak yang sesuai dengan filter.',
                search: 'Cari cepat:',
                lengthMenu: 'Tampilkan _MENU_ baris',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ kavling',
                infoEmpty: 'Menampilkan 0 kavling',
                paginate: {
                    previous: '&laquo;',
                    next: '&raquo;'
                }
            },
            columns: [
                {
                    data: null,
                    render: function (_d, _t, row) {
                        const tipeParts = [row.tipe_rumah, row.no_tipe_rumah].filter(Boolean).join(' · ');
                        return '<div class="kpjk-cell-title">' + escapeHtml(row.kavling_label || '-') + '</div>' +
                            '<div class="kpjk-cell-sub">' +
                            escapeHtml(row.nama_proyek || '-') + ' · ' + escapeHtml(row.nama_cluster || '-') +
                            (tipeParts ? '<br>Tipe: ' + escapeHtml(tipeParts) : '') +
                            '</div>';
                    }
                },
                {
                    data: null,
                    render: function (_d, _t, row) {
                        const nop = row.legal_ref && row.legal_ref.nop_pbb ? row.legal_ref.nop_pbb : '';
                        const akad = row.akad_tgl ? formatDateShort(row.akad_tgl) : '';
                        return '<div class="kpjk-cell-title">' + escapeHtml(row.nama_konsumen || '-') + '</div>' +
                            '<div class="kpjk-cell-sub">' +
                            'Harga Net: <strong>' + escapeHtml(formatRupiah(row.harga_jual_net)) + '</strong>' +
                            (akad ? '<br>Akad: ' + escapeHtml(akad) : '') +
                            '</div>' +
                            (nop ? '<div class="kpjk-nop-tag"><i class="fas fa-map-pin"></i> NOP: <span class="kpjk-mono">' + escapeHtml(nop) + '</span></div>' : '');
                    }
                },
                {
                    data: null,
                    render: function (_d, _t, row) {
                        return renderTaxCell(row.pph42, false);
                    }
                },
                {
                    data: null,
                    render: function (_d, _t, row) {
                        return renderTaxCell(row.ppn, true);
                    }
                },
                {
                    data: null,
                    render: function (_d, _t, row) {
                        return renderCashoutCell(row);
                    }
                },
                {
                    data: null,
                    className: 'text-center',
                    orderable: false,
                    render: function (_d, _t, row) {
                        return renderFilesCell(row);
                    }
                },
                {
                    data: null,
                    className: 'text-center',
                    orderable: false,
                    searchable: false,
                    render: function (_d, _t, row) {
                        return renderActionsCell(row);
                    }
                }
            ]
        });
    }

    function renderSummaryKpis(summary) {
        const s = summary || {};
        $('#kpjk-kpi-total-kavling').text(Number(s.total_kavling || 0).toLocaleString('id-ID'));
        $('#kpjk-kpi-sudah-pajak').text(Number(s.sudah_ada_pajak || 0).toLocaleString('id-ID'));

        $('#kpjk-kpi-pph-terutang').text(formatRupiah(s.pph42_terutang));
        $('#kpjk-kpi-pph-dibayar').text(formatRupiah(s.pph42_dibayar));
        $('#kpjk-kpi-pph-belum').text(formatRupiah(s.pph42_belum_bayar));

        $('#kpjk-kpi-ppn-terutang').text(formatRupiah(s.ppn_terutang));
        $('#kpjk-kpi-ppn-dibayar').text(formatRupiah(s.ppn_dibayar));
        $('#kpjk-kpi-ppn-belum').text(formatRupiah(s.ppn_belum_bayar));

        $('#kpjk-kpi-sudah-cashout').text(formatRupiah(s.sudah_cashout_nominal));
        $('#kpjk-kpi-belum-cashout').text(formatRupiah(s.belum_cashout_nominal));
        $('#kpjk-kpi-belum-cashout-count').text(Number(s.belum_cashout_count || 0).toLocaleString('id-ID'));

        const proyekLabel = $('#kpjk-filter-proyek option:selected').text() || 'Semua Proyek';
        $('#kpjk-kpi-project-label').text(proyekLabel.trim());
    }

    function populateClusterOptions(clusters, selectedClusterId) {
        const $cluster = $('#kpjk-filter-cluster');
        const proyekId = Number($('#kpjk-filter-proyek').val() || 0);

        $cluster.empty().append('<option value="">Semua Cluster</option>');
        (clusters || []).forEach(function (cl) {
            $cluster.append(
                $('<option>', {
                    value: cl.id_cluster,
                    text: cl.nama_cluster
                })
            );
        });

        if (proyekId <= 0) {
            $cluster.val('').prop('disabled', true);
        } else {
            $cluster.prop('disabled', false);
            if (selectedClusterId) {
                $cluster.val(String(selectedClusterId));
            }
        }
    }

    function populateJalanOptions(jalans, clusterId, selectedJalanId) {
        const $jalan = $('#kpjk-filter-jalan');
        const proyekId = Number($('#kpjk-filter-proyek').val() || 0);
        const cid = Number(clusterId || 0);

        $jalan.empty().append('<option value="">Semua Blok / Jalan</option>');
        (jalans || []).forEach(function (jl) {
            if (cid > 0 && Number(jl.id_cluster) !== cid) {
                return;
            }
            $jalan.append(
                $('<option>', {
                    value: jl.id_jalan,
                    text: jl.nama_jalan
                }).attr('data-cluster', jl.id_cluster || '')
            );
        });

        if (proyekId <= 0) {
            $jalan.val('').prop('disabled', true);
        } else {
            $jalan.prop('disabled', false);
            if (selectedJalanId) {
                $jalan.val(String(selectedJalanId));
            }
        }
    }

    function fetchMetaForProyek(proyekId) {
        const pid = Number(proyekId || 0);
        if (pid <= 0) {
            return $.Deferred().resolve(state.meta).promise();
        }
        if (state.metaCacheByProyek[pid]) {
            return $.Deferred().resolve(state.metaCacheByProyek[pid]).promise();
        }

        return $.ajax({
            url: urls.meta,
            type: 'GET',
            dataType: 'json',
            data: { id_proyek: pid },
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            if (res && res.token) {
                syncCsrf(res.token);
            }
            const meta = (res && res.data) ? res.data : {};
            state.metaCacheByProyek[pid] = meta;
            return meta;
        });
    }

    function loadPajakList() {
        showErrorBanner('');
        setLoading(true);

        const params = {
            id_proyek: $('#kpjk-filter-proyek').val() || '',
            id_cluster: $('#kpjk-filter-cluster').val() || '',
            id_jalan: $('#kpjk-filter-jalan').val() || '',
            status_pajak: $('#kpjk-filter-status-pajak').val() || 'all',
            status_cashout: $('#kpjk-filter-status-cashout').val() || 'all',
            search: $.trim($('#kpjk-filter-search').val() || '')
        };

        return $.ajax({
            url: urls.list,
            type: 'GET',
            dataType: 'json',
            data: params,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).done(function (res) {
            if (res && res.token) {
                syncCsrf(res.token);
            }
            if (!res || res.success !== true) {
                showErrorBanner((res && res.messages) || 'Gagal memuat daftar kelola pajak.');
                return;
            }

            const payload = res.data || {};
            const rows = Array.isArray(payload.rows) ? payload.rows : [];
            const summary = payload.summary || {};

            state.rows = rows;
            state.rowsByKavling = {};
            rows.forEach(function (r) {
                if (r && r.id_kavling) {
                    state.rowsByKavling[Number(r.id_kavling)] = r;
                }
            });

            renderSummaryKpis(summary);
            initDataTable();
            state.dataTable.clear().rows.add(rows).draw(false);

            $('#kpjk-result-meta').text(rows.length.toLocaleString('id-ID') + ' kavling ditampilkan');
        }).fail(function (xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.messages) || 'Terjadi kesalahan saat memuat daftar pajak kavling.';
            showErrorBanner(msg);
            $('#kpjk-result-meta').text('Gagal memuat data');
        }).always(function () {
            setLoading(false);
        });
    }

    function buildSiteplanShapeFromRow(row) {
        return {
            id: 'kav' + row.id_kavling,
            data: {
                tipe: 'kavling',
                id_kavling: row.id_kavling,
                id_mkdt: row.id_mkdt || null,
                nama_jalan: row.nama_jalan || '',
                no_kavling: row.no_kavling || '',
                status_mkdt: row.status_mkdt || '',
                nama_proyek: row.nama_proyek || ''
            },
            data2: {
                no_tipe_rumah: row.no_tipe_rumah || '',
                tipe_rumah: row.tipe_rumah || '',
                status_mkdt: row.status_mkdt || ''
            }
        };
    }

    function openPajakModalForRow(idKavling) {
        const row = state.rowsByKavling[Number(idKavling)];
        if (!row) return;

        if (!row.id_mkdt) {
            Swal.fire({
                icon: 'warning',
                title: 'Belum Ada Konsumen',
                text: 'Kavling ' + (row.kavling_label || '') + ' belum memiliki data konsumen aktif (MKDT).'
            });
            return;
        }

        if (typeof window.open_pajak !== 'function') {
            Swal.fire({
                icon: 'error',
                title: 'Komponen Modal Tidak Tersedia',
                text: 'Modal Form Pajak belum dimuat di halaman ini.'
            });
            return;
        }

        const sh = buildSiteplanShapeFromRow(row);
        window.editdtt = [sh];
        window.dt_proyek = {
            id_proyek: Number(row.id_proyek || 0),
            nama_proyek: row.nama_proyek || ''
        };

        window.open_pajak(sh, 10, row.id_kavling);
    }

    function showCashoutModalError(msg) {
        const $err = $('#kpjk-co-error');
        if (!msg) {
            $err.attr('hidden', true).text('');
            return;
        }
        $err.text(msg).removeAttr('hidden');
    }

    function initCashoutSelect2() {
        const $modal = $('#modal_pajak_cashout');
        ['#kpjk-co-coa', '#kpjk-co-coa-kas'].forEach(function (sel) {
            const $el = $(sel);
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.select2('destroy');
            }
            $el.select2({
                width: '100%',
                dropdownParent: $modal
            });
        });
    }

    function populateCashoutDropdowns(meta) {
        const m = meta || {};
        const coaOptions = Array.isArray(m.coa_options) ? m.coa_options : [];
        const coaKasOptions = Array.isArray(m.coa_kas_options) ? m.coa_kas_options : [];
        const defItems = m.default_cashout_items || {};
        const itemList = Array.isArray(defItems.items) ? defItems.items : [];

        const $coa = $('#kpjk-co-coa');
        $coa.empty().append('<option value="">-- Pilih Akun COA Biaya --</option>');
        coaOptions.forEach(function (c) {
            const label = [c.no_akun, c.nama_akun].filter(Boolean).join(' - ');
            $coa.append($('<option>', { value: c.id, text: label }));
        });

        const $coaKas = $('#kpjk-co-coa-kas');
        $coaKas.empty().append('<option value="">-- Tidak ditentukan --</option>');
        coaKasOptions.forEach(function (c) {
            const label = [c.no_akun, c.nama_akun].filter(Boolean).join(' - ');
            $coaKas.append($('<option>', { value: c.id, text: label }));
        });

        const $item = $('#kpjk-co-item');
        $item.empty().append('<option value="">-- Otomatis sesuai jenis pajak --</option>');
        const seenItemIds = {};
        [defItems.pph42, defItems.ppn].concat(itemList).forEach(function (it) {
            if (!it || !it.id || seenItemIds[it.id]) return;
            seenItemIds[it.id] = true;
            $item.append($('<option>', { value: it.id, text: it.item }));
        });

        initCashoutSelect2();
    }

    function applyTaxTypeToCashoutModal(jenis) {
        const row = state.activeCashoutRow;
        const meta = state.activeCashoutMeta || state.meta || {};
        if (!row) return;

        const co = row.cashout || {};
        const block = co[jenis] || { nominal: 0, covered: 0, sisa: 0, status: 'tidak_ada' };
        const defItems = meta.default_cashout_items || {};
        const itemObj = defItems[jenis] || null;

        $('#kpjk-co-opt-pph42').toggleClass('is-selected', jenis === 'pph42');
        $('#kpjk-co-opt-ppn').toggleClass('is-selected', jenis === 'ppn');
        $('#kpjk-co-radio-' + jenis).prop('checked', true);

        $('#kpjk-co-nominal-pajak').text(formatRupiah(block.nominal));
        $('#kpjk-co-covered-display').text(formatRupiah(block.covered));
        $('#kpjk-co-sisa-display').text(formatRupiah(block.sisa));
        $('#kpjk-co-nominal').val(formatNumberInput(block.sisa));
        $('#kpjk-co-nominal-hint').text('Maksimal sisa ' + (jenis === 'pph42' ? 'PPh Final 4(2)' : 'PPN') + ': ' + formatRupiah(block.sisa));

        if (itemObj && itemObj.id) {
            $('#kpjk-co-item').val(String(itemObj.id));
        } else {
            $('#kpjk-co-item').val('');
        }

        if (itemObj && itemObj.default_id_coa) {
            $('#kpjk-co-coa').val(String(itemObj.default_id_coa)).trigger('change');
        } else {
            $('#kpjk-co-coa').val('').trigger('change');
        }
    }

    function openCashoutModalForRow(idKavling) {
        const row = state.rowsByKavling[Number(idKavling)];
        if (!row || !row.id_pajak) {
            Swal.fire({
                icon: 'warning',
                title: 'Data Pajak Belum Ada',
                text: 'Silakan input dan simpan data pajak terlebih dahulu sebelum mencatat CashOut.'
            });
            return;
        }

        const co = row.cashout || {};
        const pphBlock = co.pph42 || { nominal: 0, covered: 0, sisa: 0, status: 'tidak_ada' };
        const ppnBlock = co.ppn || { nominal: 0, covered: 0, sisa: 0, status: 'tidak_ada' };

        const pphAvail = Number(pphBlock.sisa || 0) > 0.004;
        const ppnAvail = Number(ppnBlock.sisa || 0) > 0.004;
        if (!pphAvail && !ppnAvail) {
            Swal.fire({
                icon: 'info',
                title: 'Sudah Lunas CashOut',
                text: 'Seluruh kewajiban pajak pada kavling ini sudah tercatat ke CashOut.'
            });
            return;
        }

        state.activeCashoutRow = row;
        showCashoutModalError('');

        $('#kpjk-cashout-form')[0].reset();
        $('#kpjk-co-id-pajak').val(row.id_pajak);
        $('#kpjk-co-id-kavling').val(row.id_kavling);
        $('#kpjk-co-id-proyek').val(row.id_proyek || '');
        $('#kpjk-co-tanggal').val(cfg.today || new Date().toISOString().slice(0, 10));
        $('#kpjk-co-penerima').val('Kas Negara (DJP)');

        $('#kpjk-co-proyek-cluster').text([row.nama_proyek, row.nama_cluster].filter(Boolean).join(' · ') || '-');
        $('#kpjk-co-kavling').text(row.kavling_label || '-');
        $('#kpjk-co-konsumen').text(row.nama_konsumen || '-');
        $('#kpjk-co-harga-net').text(formatRupiah(row.harga_jual_net));

        $('#kpjk-co-opt-pph42').toggleClass('is-disabled', !pphAvail);
        $('#kpjk-co-radio-pph42').prop('disabled', !pphAvail);
        $('#kpjk-co-badge-pph42')
            .attr('class', 'kpjk-badge ' + (pphAvail ? 'kpjk-badge--warning' : 'kpjk-badge--muted'))
            .text(pphAvail ? 'Tersedia' : (Number(pphBlock.nominal || 0) > 0 ? 'Lunas' : 'Kosong'));
        $('#kpjk-co-meta-pph42').text('Nominal: ' + formatRupiah(pphBlock.nominal) + ' · Sisa: ' + formatRupiah(pphBlock.sisa));

        $('#kpjk-co-opt-ppn').toggleClass('is-disabled', !ppnAvail);
        $('#kpjk-co-radio-ppn').prop('disabled', !ppnAvail);
        $('#kpjk-co-badge-ppn')
            .attr('class', 'kpjk-badge ' + (ppnAvail ? 'kpjk-badge--warning' : 'kpjk-badge--muted'))
            .text(ppnAvail ? 'Tersedia' : (Number(ppnBlock.nominal || 0) > 0 ? 'Lunas' : 'Kosong'));
        $('#kpjk-co-meta-ppn').text('Nominal: ' + formatRupiah(ppnBlock.nominal) + ' · Sisa: ' + formatRupiah(ppnBlock.sisa));

        const defaultJenis = pphAvail ? 'pph42' : 'ppn';

        fetchMetaForProyek(row.id_proyek).done(function (proyekMeta) {
            state.activeCashoutMeta = proyekMeta || state.meta;
            populateCashoutDropdowns(state.activeCashoutMeta);
            applyTaxTypeToCashoutModal(defaultJenis);
            $('#modal_pajak_cashout').modal('show');
        }).fail(function () {
            state.activeCashoutMeta = state.meta;
            populateCashoutDropdowns(state.activeCashoutMeta);
            applyTaxTypeToCashoutModal(defaultJenis);
            $('#modal_pajak_cashout').modal('show');
        });
    }

    function submitCashoutForm(e) {
        e.preventDefault();
        if (state.isSubmittingCashout) return;

        showCashoutModalError('');

        const row = state.activeCashoutRow;
        const idPajak = Number($('#kpjk-co-id-pajak').val() || 0);
        const jenisPajak = $('input[name="jenis_pajak"]:checked').val() || '';
        const tanggalBayar = $.trim($('#kpjk-co-tanggal').val() || '');
        const nominal = parseNumericInput($('#kpjk-co-nominal').val());
        const idCoa = Number($('#kpjk-co-coa').val() || 0);
        const idCoaKas = $('#kpjk-co-coa-kas').val() || '';
        const idItemCashout = $('#kpjk-co-item').val() || '';
        const noVoucher = $.trim($('#kpjk-co-voucher').val() || '');
        const penerima = $.trim($('#kpjk-co-penerima').val() || '') || 'Kas Negara (DJP)';
        const keterangan = $.trim($('#kpjk-co-keterangan').val() || '');

        if (!idPajak || !jenisPajak) {
            showCashoutModalError('Pilih jenis pajak yang akan dicatat ke CashOut.');
            return;
        }
        if (!tanggalBayar) {
            showCashoutModalError('Tanggal pembayaran wajib diisi.');
            return;
        }
        if (nominal <= 0) {
            showCashoutModalError('Nominal CashOut harus lebih dari 0.');
            return;
        }
        const sisa = row && row.cashout && row.cashout[jenisPajak] ? Number(row.cashout[jenisPajak].sisa || 0) : 0;
        if (sisa > 0 && nominal > sisa + 0.005) {
            showCashoutModalError('Nominal melebihi sisa kewajiban CashOut (' + formatRupiah(sisa) + ').');
            return;
        }
        if (!idCoa) {
            showCashoutModalError('Akun COA biaya pajak wajib dipilih.');
            return;
        }

        const payload = Object.assign({
            id_pajak: idPajak,
            jenis_pajak: jenisPajak,
            tanggal_bayar: tanggalBayar,
            nominal: nominal,
            id_coa: idCoa,
            id_coa_kas: idCoaKas,
            id_item_cashout: idItemCashout,
            no_voucher: noVoucher,
            penerima: penerima,
            keterangan: keterangan
        }, getCsrfPayload());

        state.isSubmittingCashout = true;
        const $btn = $('#kpjk-co-submit');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-50"></i>Menyimpan...');

        $.ajax({
            url: urls.createCashout,
            type: 'POST',
            dataType: 'json',
            data: payload,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).done(function (res) {
            if (res && res.token) {
                syncCsrf(res.token);
            }
            if (!res || res.success !== true) {
                showCashoutModalError((res && res.messages) || 'Gagal membuat voucher CashOut pajak.');
                return;
            }

            const createdVoucher = (res.data && res.data.cashout && res.data.cashout.no_voucher)
                ? ('Voucher ' + res.data.cashout.no_voucher + ' berhasil dibuat.')
                : (res.messages || 'Voucher CashOut pajak berhasil dibuat.');

            $('#modal_pajak_cashout').modal('hide');
            Swal.fire({
                icon: 'success',
                title: 'Berhasil Dicatat ke CashOut',
                text: createdVoucher,
                timer: 2000,
                showConfirmButton: false
            });
            loadPajakList();
        }).fail(function (xhr) {
            const resp = xhr.responseJSON || {};
            if (resp.token) {
                syncCsrf(resp.token);
            }
            showCashoutModalError(resp.messages || 'Terjadi kesalahan saat mencatat CashOut pajak.');
        }).always(function () {
            state.isSubmittingCashout = false;
            $btn.prop('disabled', false).html('<i class="fas fa-save mr-50"></i>Simpan CashOut Pajak');
        });
    }

    function bindEvents() {
        $('#kpjk-filter-proyek').on('change', function () {
            const pid = Number($(this).val() || 0);
            if (pid <= 0) {
                populateClusterOptions([], '');
                populateJalanOptions([], '', '');
                loadPajakList();
                return;
            }
            fetchMetaForProyek(pid).done(function (meta) {
                state.meta = meta || state.meta;
                state.metaProyekId = pid;
                populateClusterOptions(meta.cluster_options || [], '');
                populateJalanOptions(meta.jalan_options || [], '', '');
                loadPajakList();
            }).fail(function () {
                populateClusterOptions([], '');
                populateJalanOptions([], '', '');
                loadPajakList();
            });
        });

        $('#kpjk-filter-cluster').on('change', function () {
            const cid = $(this).val() || '';
            const jalans = (state.meta && state.meta.jalan_options) || [];
            populateJalanOptions(jalans, cid, '');
            loadPajakList();
        });

        $('#kpjk-filter-jalan, #kpjk-filter-status-pajak, #kpjk-filter-status-cashout').on('change', function () {
            loadPajakList();
        });

        $('#kpjk-filter-search').on('input', function () {
            clearTimeout(state.searchTimer);
            state.searchTimer = setTimeout(function () {
                loadPajakList();
            }, 320);
        });

        $('#kpjk-filter-form').on('submit', function (e) {
            e.preventDefault();
            clearTimeout(state.searchTimer);
            loadPajakList();
        });

        $('#kpjk-btn-refresh').on('click', function () {
            loadPajakList();
        });

        $('#kpjk-btn-reset').on('click', function () {
            const defaultProyekId = (cfg.activeProject && cfg.activeProject.id) ? String(cfg.activeProject.id) : '';
            $('#kpjk-filter-proyek').val(defaultProyekId);
            $('#kpjk-filter-status-pajak').val('all');
            $('#kpjk-filter-status-cashout').val('all');
            $('#kpjk-filter-search').val('');

            if (defaultProyekId) {
                fetchMetaForProyek(Number(defaultProyekId)).done(function (meta) {
                    state.meta = meta || state.meta;
                    populateClusterOptions(meta.cluster_options || [], '');
                    populateJalanOptions(meta.jalan_options || [], '', '');
                    loadPajakList();
                });
            } else {
                populateClusterOptions([], '');
                populateJalanOptions([], '', '');
                loadPajakList();
            }
        });

        $('#tbl-kelola-pajak tbody')
            .on('click', '.kpjk-btn-kelola', function () {
                openPajakModalForRow($(this).data('id-kavling'));
            })
            .on('click', '.kpjk-btn-cashout', function () {
                openCashoutModalForRow($(this).data('id-kavling'));
            });

        $('input[name="jenis_pajak"]', '#modal_pajak_cashout').on('change', function () {
            if (!$(this).prop('disabled')) {
                applyTaxTypeToCashoutModal($(this).val());
            }
        });

        $('#kpjk-co-nominal').on('input', function () {
            const raw = String($(this).val() || '').replace(/[^\d]/g, '');
            if (!raw) {
                $(this).val('');
                return;
            }
            const num = parseInt(raw, 10);
            $(this).val(Number.isFinite(num) ? num.toLocaleString('en-US') : '');
        });

        $('#kpjk-cashout-form').on('submit', submitCashoutForm);

        // Hook dipanggil dari siteplan/pajak.js setelah save_pajak() berhasil
        window.onPajakSaved = function () {
            loadPajakList();
        };
    }

    $(document).ready(function () {
        initDataTable();
        bindEvents();
        loadPajakList();
    });
})(window, document, jQuery);

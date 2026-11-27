(function ($) {
    'use strict';

    var config = window.KEUANGAN_SUMBER_CONFIG || {};
    var urls = config.urls || {};
    var activeProjectId = Number((config.activeProject && config.activeProject.id) || 0);
    var defaultProjectVal = activeProjectId > 0 ? String(activeProjectId) : '';

    var state = {
        canCreateCashout: Boolean(config.canCreateCashout),
        rows: [],
        rowMap: {},
        selectedMap: {},
        selectedProjectId: null,
        isLoading: false,
        clusterOptions: Array.isArray(config.clusterOptions) ? config.clusterOptions : [],
        jalanOptions: Array.isArray(config.jalanOptions) ? config.jalanOptions : [],
        metaReqSeq: 0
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
        var match = raw.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!match) {
            return raw;
        }
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        var monthIdx = parseInt(match[2], 10) - 1;
        var monthLabel = months[monthIdx] || match[2];
        return match[3] + ' ' + monthLabel + ' ' + match[1];
    }

    function sourceKey(row) {
        return String(row.source_type || '') + ':' + String(row.source_id || '');
    }

    function buildCashoutPrefillUrl(sourceKeys, idProyek) {
        var base = String(urls.cashout || '');
        var params = ['prefill_sources=' + encodeURIComponent((sourceKeys || []).join(','))];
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
        return '<span class="ksmb-badge ksmb-badge--dept mt-25"' +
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
        return '<span class="ksmb-cell-sub">' + escapeHtml(parts.join(' · ')) + '</span>';
    }

    function ensureDetailAllocCard() {
        var $existing = $('#ksmb-detail-alloc-card');
        if ($existing.length) {
            return $existing;
        }
        var $linkedCard = $('#ksmb-detail-linked-table').closest('.card');
        if (!$linkedCard.length) {
            return $();
        }
        var cardHtml =
            '<div class="card" id="ksmb-detail-alloc-card" hidden>' +
                '<div class="card-body">' +
                    '<div class="d-flex flex-wrap align-items-center justify-content-between mb-50" style="gap: .5rem;">' +
                        '<div class="divider divider-left my-0 flex-grow-1">' +
                            '<div class="divider-text">Rincian Alokasi Kavling</div>' +
                        '</div>' +
                        '<span class="ksmb-badge ksmb-badge--dept" id="ksmb-detail-alloc-badge">0 Unit</span>' +
                    '</div>' +
                    '<div class="table-responsive">' +
                        '<table class="table table-sm table-hover ksmb-linked-table" id="ksmb-detail-alloc-table">' +
                            '<thead>' +
                                '<tr>' +
                                    '<th>Kavling</th>' +
                                    '<th>Cluster / Jalan</th>' +
                                    '<th class="text-right">Nominal Alokasi</th>' +
                                '</tr>' +
                            '</thead>' +
                            '<tbody id="ksmb-detail-alloc-body"></tbody>' +
                        '</table>' +
                    '</div>' +
                '</div>' +
            '</div>';
        return $(cardHtml).insertBefore($linkedCard);
    }

    function renderStatusBadge(status, hasMismatch) {
        var cls = 'ksmb-badge--belum';
        var label = 'Belum Dicashout';
        var icon = 'fa-clock';

        if (status === 'sebagian') {
            cls = 'ksmb-badge--sebagian';
            label = 'Sebagian';
            icon = 'fa-adjust';
        } else if (status === 'sudah_dicashout') {
            cls = 'ksmb-badge--sudah';
            label = 'Sudah Dicashout';
            icon = 'fa-check-circle';
        }

        var html = '<div class="ksmb-status-stack">';
        html += '<span class="ksmb-badge ' + cls + '"><i class="fas ' + icon + '" aria-hidden="true"></i>' + escapeHtml(label) + '</span>';
        if (hasMismatch) {
            html += '<span class="ksmb-badge ksmb-badge--mismatch" title="Nominal sumber saat ini berbeda dengan snapshot saat Cashout dibuat"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i>Selisih Snapshot</span>';
        }
        html += '</div>';
        return html;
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
        $('.ksmb-preset-btn').each(function () {
            var isMatch = activePreset && String($(this).data('preset') || '') === activePreset;
            $(this).toggleClass('is-active', Boolean(isMatch)).attr('aria-pressed', isMatch ? 'true' : 'false');
        });
    }

    function applyDatePreset(preset, shouldLoad) {
        var range = getDatePresetRange(preset || '1m');
        $('#ksmb-filter-date-from').val(range.date_from);
        $('#ksmb-filter-date-to').val(range.date_to);
        setActiveDatePresetButton(preset || '1m');
        if (shouldLoad) {
            loadList();
        }
    }

    function syncActiveDatePreset() {
        var fromVal = $('#ksmb-filter-date-from').val() || '';
        var toVal = $('#ksmb-filter-date-to').val() || '';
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

    function renderClusterOptions(clusters, selectedClusterId) {
        var $select = $('#ksmb-filter-cluster');
        var hasProyek = Number($('#ksmb-filter-proyek').val() || 0) > 0;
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

    function renderJalanOptions(clusterId, selectedJalanId, jalansSource) {
        var $select = $('#ksmb-filter-jalan');
        var hasProyek = Number($('#ksmb-filter-proyek').val() || 0) > 0;
        var jalans = hasProyek
            ? (Array.isArray(jalansSource) ? jalansSource : (state.jalanOptions || []))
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

    function refreshFilterMetaForProject(proyekId) {
        var reqSeq = ++state.metaReqSeq;
        if (!proyekId || Number(proyekId) <= 0) {
            state.clusterOptions = [];
            state.jalanOptions = [];
            renderClusterOptions([], '');
            renderJalanOptions('', '', []);
            return $.Deferred().resolve().promise();
        }

        return $.ajax({
            url: urls.meta,
            type: 'GET',
            dataType: 'json',
            data: { id_proyek: Number(proyekId) }
        }).done(function (res) {
            updateToken(res);
            if (reqSeq !== state.metaReqSeq) {
                return;
            }
            if (res && res.success && res.data) {
                state.clusterOptions = Array.isArray(res.data.cluster_options) ? res.data.cluster_options : [];
                state.jalanOptions = Array.isArray(res.data.jalan_options) ? res.data.jalan_options : [];
                renderClusterOptions(state.clusterOptions, '');
                renderJalanOptions('', '', state.jalanOptions);
            }
        });
    }

    function currentFilters() {
        return {
            id_proyek: $('#ksmb-filter-proyek').val() || '',
            id_cluster: $('#ksmb-filter-cluster').val() || '',
            id_jalan: $('#ksmb-filter-jalan').val() || '',
            departemen: $('#ksmb-filter-departemen').val() || '',
            status_cashout: $('#ksmb-filter-status').val() || '',
            date_from: $('#ksmb-filter-date-from').val() || '',
            date_to: $('#ksmb-filter-date-to').val() || '',
            search: $.trim($('#ksmb-filter-search').val() || '')
        };
    }

    function showPageError(message) {
        $('#ksmb-error-banner').text(message || 'Gagal memuat data pembayaran departemen.').prop('hidden', false);
    }

    function clearPageError() {
        $('#ksmb-error-banner').prop('hidden', true).empty();
    }

    function setLoading(loading) {
        state.isLoading = Boolean(loading);
        $('#ksmb-loading-bar').prop('hidden', !state.isLoading);
    }

    function renderSummary(summary) {
        var s = summary || {};
        var totalCount = Number(s.total_count || 0);
        var belumCount = Number(s.belum_count || 0);
        var sebagianCount = Number(s.sebagian_count || 0);
        var sudahCount = Number(s.sudah_count || 0);

        $('#ksmb-kpi-total-nominal').text(formatRupiah(s.total_nominal || 0));
        $('#ksmb-kpi-total-count').text(totalCount.toLocaleString('id-ID'));
        $('#ksmb-kpi-total-covered').text(formatRupiah(s.total_covered || 0));
        $('#ksmb-kpi-total-sisa').text(formatRupiah(s.total_sisa || 0));
        $('#ksmb-kpi-outstanding-count').text((belumCount + sebagianCount).toLocaleString('id-ID'));
        $('#ksmb-kpi-belum').text(belumCount.toLocaleString('id-ID'));
        $('#ksmb-kpi-sebagian').text(sebagianCount.toLocaleString('id-ID'));
        $('#ksmb-kpi-sudah').text(sudahCount.toLocaleString('id-ID'));

        var selectedProyekText = $.trim($('#ksmb-filter-proyek option:selected').text() || '');
        $('#ksmb-kpi-project-label').text(selectedProyekText || 'Semua Proyek');
        $('#ksmb-result-meta').text('Menampilkan ' + totalCount.toLocaleString('id-ID') + ' transaksi sumber departemen');
    }

    function syncSelectionUi() {
        var selectedKeys = Object.keys(state.selectedMap);
        var count = selectedKeys.length;

        if (state.canCreateCashout) {
            var $batchBtn = $('#ksmb-btn-batch-cashout');
            var $batchCount = $('#ksmb-batch-count');
            $batchBtn.prop('disabled', count === 0);
            $batchCount.text(count).prop('hidden', count === 0);
        }

        if (count > 0) {
            var totalSelectedSisa = 0;
            selectedKeys.forEach(function (key) {
                var item = state.selectedMap[key];
                totalSelectedSisa += Number((item && item.nominal_sisa) || 0);
            });
            $('#ksmb-selection-text').text(count + ' item dipilih (' + formatRupiah(totalSelectedSisa) + ')');
            $('#ksmb-selection-summary').prop('hidden', false);
        } else {
            $('#ksmb-selection-summary').prop('hidden', true);
        }

        // Sync individual checkboxes and row highlights across desktop & mobile
        $('.ksmb-row-checkbox').each(function () {
            var key = String($(this).data('key') || '');
            var isChecked = Boolean(state.selectedMap[key]);
            $(this).prop('checked', isChecked);
        });

        $('#ksmb-table-body tr, #ksmb-mobile-list .ksmb-mobile-card').each(function () {
            var key = String($(this).data('key') || '');
            $(this).toggleClass('ksmb-row-selected', Boolean(state.selectedMap[key]));
        });

        // Sync select-all checkbox state
        var $selectAll = $('#ksmb-select-all');
        if ($selectAll.length) {
            var eligibleVisible = state.rows.filter(function (row) {
                return Number(row.nominal_sisa || 0) > 0;
            });
            if (eligibleVisible.length === 0) {
                $selectAll.prop('checked', false).prop('disabled', true);
            } else {
                $selectAll.prop('disabled', false);
                var allSelected = eligibleVisible.every(function (row) {
                    return Boolean(state.selectedMap[sourceKey(row)]);
                });
                $selectAll.prop('checked', allSelected);
            }
        }
    }

    function renderDesktopTable(rows) {
        var $tbody = $('#ksmb-table-body');
        if (!rows || rows.length === 0) {
            $tbody.empty();
            return;
        }

        var html = '';
        rows.forEach(function (row, idx) {
            var key = sourceKey(row);
            var sisa = Number(row.nominal_sisa || 0);
            var canSelect = state.canCreateCashout && sisa > 0;
            var isSelected = Boolean(state.selectedMap[key]);
            var rowClass = isSelected ? ' class="ksmb-row-selected"' : '';
            var unitInfo = row.kavling_label || '-';
            if (row.nama_konsumen) {
                unitInfo += ' · ' + row.nama_konsumen;
            }
            var cbId = 'ksmb-cb-' + idx;

            html += '<tr data-key="' + escapeHtml(key) + '"' + rowClass + '>';

            if (state.canCreateCashout) {
                html += '<td class="text-center ksmb-col-check">';
                html += '<div class="custom-control custom-checkbox">';
                html += '<input type="checkbox" class="custom-control-input ksmb-row-checkbox" id="' + cbId + '" data-key="' + escapeHtml(key) + '"' +
                    (isSelected ? ' checked' : '') +
                    (canSelect ? '' : ' disabled title="Item sudah lunas dicashout"') + '>';
                html += '<label class="custom-control-label" for="' + cbId + '"></label>';
                html += '</div>';
                html += '</td>';
            }

            html += '<td>';
            html += '<div class="ksmb-cell-primary">' + escapeHtml(formatTanggal(row.tanggal)) + '</div>';
            if (row.created_by_name) {
                html += '<span class="ksmb-cell-sub">Oleh: ' + escapeHtml(row.created_by_name) + '</span>';
            }
            html += '</td>';

            html += '<td><span class="ksmb-badge ksmb-badge--dept">' + escapeHtml(row.departemen_label || row.departemen_code || '-') + '</span></td>';

            html += '<td>';
            html += '<div class="ksmb-cell-primary">' + escapeHtml(row.nama_proyek || '-') + '</div>';
            html += '<span class="ksmb-cell-sub">' + escapeHtml(unitInfo) + '</span>';
            html += renderMultiKavlingBadge(row);
            html += '</td>';

            html += '<td>';
            html += '<div class="ksmb-cell-primary">' + escapeHtml(row.item_label || '-') + '</div>';
            html += renderSubkonMetaHtml(row);
            if (row.keterangan) {
                html += '<span class="ksmb-cell-sub">' + escapeHtml(row.keterangan) + '</span>';
            }
            html += '</td>';

            html += '<td class="text-right ksmb-money">' + escapeHtml(formatRupiah(row.nominal)) + '</td>';
            html += '<td class="text-right ksmb-money">' + escapeHtml(formatRupiah(row.nominal_covered)) + '</td>';
            html += '<td class="text-right ksmb-money ' + (sisa > 0 ? 'ksmb-money--sisa' : 'ksmb-money--done') + '">' + escapeHtml(formatRupiah(sisa)) + '</td>';

            html += '<td>' + renderStatusBadge(row.status_cashout, Boolean(row.has_snapshot_mismatch)) + '</td>';

            html += '<td class="text-center">';
            html += '<div class="ksmb-row-actions">';
            html += '<button type="button" class="btn btn-outline-secondary btn-sm ksmb-btn-action ksmb-btn-detail" data-source-type="' + escapeHtml(row.source_type) + '" data-source-id="' + escapeHtml(row.source_id) + '">';
            html += '<i class="fas fa-eye mr-25"></i>Detail';
            html += '</button>';
            if (state.canCreateCashout && sisa > 0) {
                var prefillUrl = row.prefill_url || buildCashoutPrefillUrl([key], row.id_proyek);
                html += '<a href="' + escapeHtml(prefillUrl) + '" class="btn btn-primary btn-sm ksmb-btn-action ksmb-btn-create-cashout">';
                html += '<i class="fas fa-plus-circle mr-25"></i>Buat Cashout';
                html += '</a>';
            }
            html += '</div>';
            html += '</td>';

            html += '</tr>';
        });

        $tbody.html(html);
    }

    function renderMobileCards(rows) {
        var $container = $('#ksmb-mobile-list');
        if (!rows || rows.length === 0) {
            $container.empty();
            return;
        }

        var html = '';
        rows.forEach(function (row, idx) {
            var key = sourceKey(row);
            var sisa = Number(row.nominal_sisa || 0);
            var canSelect = state.canCreateCashout && sisa > 0;
            var isSelected = Boolean(state.selectedMap[key]);
            var mobCbId = 'ksmb-mob-cb-' + idx;
            var unitInfo = row.kavling_label || '-';
            if (row.nama_konsumen) {
                unitInfo += ' · ' + row.nama_konsumen;
            }

            html += '<div class="ksmb-mobile-card' + (isSelected ? ' ksmb-row-selected' : '') + '" data-key="' + escapeHtml(key) + '">';
            html += '<div class="ksmb-mobile-card-head">';
            html += '<div class="d-flex align-items-start" style="gap: .5rem;">';
            if (state.canCreateCashout) {
                html += '<div class="custom-control custom-checkbox mt-25">';
                html += '<input type="checkbox" class="custom-control-input ksmb-row-checkbox" id="' + mobCbId + '" data-key="' + escapeHtml(key) + '"' +
                    (isSelected ? ' checked' : '') +
                    (canSelect ? '' : ' disabled') + '>';
                html += '<label class="custom-control-label" for="' + mobCbId + '"></label>';
                html += '</div>';
            }
            html += '<div>';
            html += '<div class="ksmb-mobile-card-title">' + escapeHtml(row.item_label || '-') + '</div>';
            html += '<div class="ksmb-mobile-card-meta">' + escapeHtml(formatTanggal(row.tanggal)) + ' · ' + escapeHtml(row.nama_proyek || '-') + ' · ' + escapeHtml(unitInfo) + '</div>';
            html += renderSubkonMetaHtml(row);
            html += renderMultiKavlingBadge(row);
            html += '</div>';
            html += '</div>';
            html += '<span class="ksmb-badge ksmb-badge--dept">' + escapeHtml(row.departemen_label || '-') + '</span>';
            html += '</div>';

            if (row.keterangan) {
                html += '<p class="text-muted mb-50" style="font-size:.78rem;">' + escapeHtml(row.keterangan) + '</p>';
            }

            html += '<div class="ksmb-mobile-amounts">';
            html += '<div><div class="ksmb-mobile-amount-label">Input</div><div class="ksmb-mobile-amount-val">' + escapeHtml(formatRupiah(row.nominal)) + '</div></div>';
            html += '<div><div class="ksmb-mobile-amount-label">Dicashout</div><div class="ksmb-mobile-amount-val">' + escapeHtml(formatRupiah(row.nominal_covered)) + '</div></div>';
            html += '<div><div class="ksmb-mobile-amount-label">Sisa</div><div class="ksmb-mobile-amount-val ' + (sisa > 0 ? 'ksmb-money--sisa' : 'ksmb-money--done') + '">' + escapeHtml(formatRupiah(sisa)) + '</div></div>';
            html += '</div>';

            html += '<div class="ksmb-mobile-card-foot">';
            html += renderStatusBadge(row.status_cashout, Boolean(row.has_snapshot_mismatch));
            html += '<div class="ksmb-row-actions">';
            html += '<button type="button" class="btn btn-outline-secondary btn-sm ksmb-btn-action ksmb-btn-detail" data-source-type="' + escapeHtml(row.source_type) + '" data-source-id="' + escapeHtml(row.source_id) + '">Detail</button>';
            if (state.canCreateCashout && sisa > 0) {
                var prefillUrl = row.prefill_url || buildCashoutPrefillUrl([key], row.id_proyek);
                html += '<a href="' + escapeHtml(prefillUrl) + '" class="btn btn-primary btn-sm ksmb-btn-action ksmb-btn-create-cashout">Buat Cashout</a>';
            }
            html += '</div>';
            html += '</div>';

            html += '</div>';
        });

        $container.html(html);
    }

    function renderEmptyState(isEmpty) {
        var $empty = $('#ksmb-empty-state');
        if (!isEmpty) {
            $empty.prop('hidden', true).empty();
            return;
        }
        $empty.html(
            '<div class="ksmb-empty-icon"><i class="fas fa-inbox"></i></div>' +
            '<h5>Tidak Ada Data Pembayaran Departemen</h5>' +
            '<p class="mb-0">Belum ada data yang sesuai dengan filter yang dipilih. Ubah atau reset filter untuk melihat data lainnya.</p>'
        ).prop('hidden', false);
    }

    function loadList() {
        var filters = currentFilters();
        if (filters.date_from && filters.date_to && filters.date_from > filters.date_to) {
            notifyWarning('Rentang Tanggal Tidak Valid', 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir.');
            return;
        }

        clearPageError();
        setLoading(true);

        $.ajax({
            url: urls.list,
            type: 'POST',
            dataType: 'json',
            headers: csrfHeaders(),
            data: appendCsrf(filters)
        }).done(function (res) {
            updateToken(res);
            var data = (res && res.data) || {};
            var rows = Array.isArray(data.rows) ? data.rows : [];
            state.rows = rows;
            state.rowMap = {};
            rows.forEach(function (row) {
                var key = sourceKey(row);
                state.rowMap[key] = row;
                // Refresh selected item data if still present & still has sisa > 0
                if (state.selectedMap[key]) {
                    if (Number(row.nominal_sisa || 0) > 0) {
                        state.selectedMap[key] = row;
                    } else {
                        delete state.selectedMap[key];
                    }
                }
            });
            if (Object.keys(state.selectedMap).length === 0) {
                state.selectedProjectId = null;
            }

            renderSummary(data.summary || {});
            renderDesktopTable(rows);
            renderMobileCards(rows);
            renderEmptyState(rows.length === 0);
            syncSelectionUi();
        }).fail(function (xhr) {
            var msg = extractErrorMessage(xhr, 'Gagal memuat daftar pembayaran departemen.');
            showPageError(msg);
            state.rows = [];
            renderDesktopTable([]);
            renderMobileCards([]);
            renderEmptyState(true);
            syncSelectionUi();
        }).always(function () {
            setLoading(false);
        });
    }

    function handleRowCheckboxChange($cb) {
        var key = String($cb.data('key') || '');
        var row = state.rowMap[key];
        if (!row || Number(row.nominal_sisa || 0) <= 0) {
            $cb.prop('checked', false);
            return;
        }

        var checked = $cb.is(':checked');
        if (checked) {
            var rowProjectId = Number(row.id_proyek || 0);
            var selectedKeys = Object.keys(state.selectedMap);

            if (selectedKeys.length > 0 && state.selectedProjectId !== rowProjectId) {
                $cb.prop('checked', false);
                notifyWarning(
                    'Proyek Tidak Sama',
                    'Batch Cashout hanya dapat menggabungkan item pembayaran dari proyek yang sama. Batalkan pilihan sebelumnya atau pilih item dari proyek yang sama.'
                );
                return;
            }

            state.selectedMap[key] = row;
            state.selectedProjectId = rowProjectId;
        } else {
            delete state.selectedMap[key];
            if (Object.keys(state.selectedMap).length === 0) {
                state.selectedProjectId = null;
            }
        }

        syncSelectionUi();
    }

    function handleSelectAllChange($selectAll) {
        var checked = $selectAll.is(':checked');
        var eligible = state.rows.filter(function (row) {
            return Number(row.nominal_sisa || 0) > 0;
        });

        if (!checked) {
            eligible.forEach(function (row) {
                delete state.selectedMap[sourceKey(row)];
            });
            if (Object.keys(state.selectedMap).length === 0) {
                state.selectedProjectId = null;
            }
            syncSelectionUi();
            return;
        }

        if (eligible.length === 0) {
            $selectAll.prop('checked', false);
            return;
        }

        var distinctProjects = {};
        eligible.forEach(function (row) {
            distinctProjects[Number(row.id_proyek || 0)] = true;
        });
        var projectIds = Object.keys(distinctProjects).map(Number);

        if (state.selectedProjectId === null) {
            if (projectIds.length > 1) {
                $selectAll.prop('checked', false);
                notifyWarning(
                    'Lebih dari Satu Proyek',
                    'Data yang tampil berasal dari beberapa proyek. Filter satu proyek terlebih dahulu sebelum memilih semua baris sekaligus.'
                );
                return;
            }
            state.selectedProjectId = projectIds[0];
        }

        var matchingRows = eligible.filter(function (row) {
            return Number(row.id_proyek || 0) === state.selectedProjectId;
        });

        if (matchingRows.length === 0) {
            $selectAll.prop('checked', false);
            notifyWarning(
                'Proyek Tidak Sama',
                'Item pada tampilan saat ini berasal dari proyek berbeda dengan pilihan Anda sebelumnya.'
            );
            return;
        }

        matchingRows.forEach(function (row) {
            state.selectedMap[sourceKey(row)] = row;
        });
        syncSelectionUi();
    }

    function openDetailModal(sourceType, sourceId) {
        var $modal = $('#modal-sumber-detail');
        var $allocCard = ensureDetailAllocCard();
        $('#ksmb-detail-loading').prop('hidden', false);
        $('#ksmb-detail-error').prop('hidden', true).empty();
        $('#ksmb-detail-content').prop('hidden', true);
        $('#ksmb-detail-status-badge').empty();
        $('#ksmb-detail-btn-cashout').prop('hidden', true);
        if ($allocCard.length) {
            $allocCard.prop('hidden', true);
            $('#ksmb-detail-alloc-body').empty();
        }

        $modal.modal('show');

        $.ajax({
            url: urls.detail,
            type: 'GET',
            dataType: 'json',
            data: {
                source_type: sourceType,
                source_id: sourceId
            }
        }).done(function (res) {
            updateToken(res);
            var detail = (res && res.data) || null;
            if (!detail) {
                $('#ksmb-detail-error').text('Detail sumber pembayaran tidak ditemukan.').prop('hidden', false);
                return;
            }

            $('#ksmb-detail-heading').text(detail.item_label || 'Detail Pembayaran Departemen');
            $('#ksmb-detail-subtitle').text((detail.departemen_label || 'Departemen') + ' · Referensi ' + detail.source_type + ' #' + detail.source_id);
            $('#ksmb-detail-status-badge').html(renderStatusBadge(detail.status_cashout, false));

            $('#ksmb-detail-mismatch-alert').prop('hidden', !detail.has_snapshot_mismatch);

            $('#ksmb-detail-dept').text((detail.departemen_label || detail.departemen_code || '-') + ' (' + (detail.source_type || '-') + ')');
            $('#ksmb-detail-tanggal').text(formatTanggal(detail.tanggal));
            $('#ksmb-detail-proyek').text(detail.nama_proyek || '-');

            var kavlingText = detail.kavling_label || '-';
            if (detail.nama_konsumen) {
                kavlingText += ' (' + detail.nama_konsumen + ')';
            }
            var multiBadgeHtml = renderMultiKavlingBadge(detail);
            if (multiBadgeHtml) {
                $('#ksmb-detail-kavling').html(escapeHtml(kavlingText) + ' <div>' + multiBadgeHtml + '</div>');
            } else {
                $('#ksmb-detail-kavling').text(kavlingText);
            }

            var subkonMetaHtml = renderSubkonMetaHtml(detail);
            if (subkonMetaHtml) {
                $('#ksmb-detail-item').html(escapeHtml(detail.item_label || '-') + subkonMetaHtml);
            } else {
                $('#ksmb-detail-item').text(detail.item_label || '-');
            }
            $('#ksmb-detail-creator').text(detail.created_by_name || '-');
            $('#ksmb-detail-keterangan').text(detail.keterangan || '-');

            var sourceNominal = Number(detail.nominal || 0);
            var sisa = Number(detail.nominal_sisa || 0);
            $('#ksmb-detail-nominal').text(formatRupiah(sourceNominal));
            $('#ksmb-detail-covered').text(formatRupiah(detail.nominal_covered || 0));
            $('#ksmb-detail-sisa').text(formatRupiah(sisa));

            var detailAllocations = Array.isArray(detail.allocations) ? detail.allocations : [];
            if ($allocCard.length && detail.is_multi_kavling && detailAllocations.length > 0) {
                var allocHtml = detailAllocations.map(function (al) {
                    var clusterJalan = [al.nama_cluster || '', al.nama_jalan || ''].filter(Boolean).join(' · ') || '-';
                    var kavName = al.kavling_label || ('Kavling #' + (al.id_kavling || '-'));
                    return '<tr>' +
                        '<td>' +
                            '<div class="font-weight-bold">' + escapeHtml(kavName) + '</div>' +
                            (al.nama_konsumen ? '<span class="ksmb-cell-sub">' + escapeHtml(al.nama_konsumen) + '</span>' : '') +
                        '</td>' +
                        '<td>' + escapeHtml(clusterJalan) + '</td>' +
                        '<td class="text-right ksmb-money">' + escapeHtml(formatRupiah(al.nominal_alokasi || 0)) + '</td>' +
                    '</tr>';
                }).join('');
                $('#ksmb-detail-alloc-badge').text(detailAllocations.length + ' Unit');
                $('#ksmb-detail-alloc-body').html(allocHtml);
                $allocCard.prop('hidden', false);
            } else if ($allocCard.length) {
                $allocCard.prop('hidden', true);
                $('#ksmb-detail-alloc-body').empty();
            }

            var linked = Array.isArray(detail.linked_cashouts) ? detail.linked_cashouts : [];
            var $linkedBody = $('#ksmb-detail-linked-body');
            if (linked.length === 0) {
                $linkedBody.empty();
                $('#ksmb-detail-linked-table').closest('.table-responsive').prop('hidden', true);
                $('#ksmb-detail-linked-empty').prop('hidden', false);
            } else {
                var linkedHtml = '';
                linked.forEach(function (item) {
                    var snapshot = Number(item.nominal_snapshot || 0);
                    var isItemMismatch = Math.abs(snapshot - sourceNominal) > 0.009;
                    var voucher = item.no_voucher ? item.no_voucher : ('Cashout #' + item.id_cashout);

                    linkedHtml += '<tr>';
                    linkedHtml += '<td><span class="ksmb-code">' + escapeHtml(voucher) + '</span></td>';
                    linkedHtml += '<td>' + escapeHtml(formatTanggal(item.tanggal_bayar)) + '</td>';
                    linkedHtml += '<td class="text-right ksmb-money">' + escapeHtml(formatRupiah(item.nominal_covered || 0)) + '</td>';
                    linkedHtml += '<td class="text-right ksmb-money">' + escapeHtml(formatRupiah(snapshot)) + '</td>';
                    linkedHtml += '<td class="text-center">';
                    if (isItemMismatch) {
                        linkedHtml += '<span class="ksmb-badge ksmb-badge--mismatch"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i>Selisih</span>';
                    } else {
                        linkedHtml += '<span class="ksmb-badge ksmb-badge--sudah"><i class="fas fa-check" aria-hidden="true"></i>Sesuai</span>';
                    }
                    linkedHtml += '</td>';
                    linkedHtml += '</tr>';
                });
                $linkedBody.html(linkedHtml);
                $('#ksmb-detail-linked-table').closest('.table-responsive').prop('hidden', false);
                $('#ksmb-detail-linked-empty').prop('hidden', true);
            }

            if (state.canCreateCashout && sisa > 0) {
                var prefillUrl = detail.prefill_url || buildCashoutPrefillUrl([sourceKey(detail)], detail.id_proyek);
                $('#ksmb-detail-btn-cashout').attr('href', prefillUrl).prop('hidden', false);
            } else {
                $('#ksmb-detail-btn-cashout').prop('hidden', true);
            }

            $('#ksmb-detail-content').prop('hidden', false);
        }).fail(function (xhr) {
            var msg = extractErrorMessage(xhr, 'Gagal memuat detail sumber pembayaran.');
            $('#ksmb-detail-error').text(msg).prop('hidden', false);
        }).always(function () {
            $('#ksmb-detail-loading').prop('hidden', true);
        });
    }

    function bindEvents() {
        $('#ksmb-filter-proyek').on('change', function () {
            var pid = $(this).val() || '';
            refreshFilterMetaForProject(pid);
        });

        $('#ksmb-filter-cluster').on('change', function () {
            var cid = $(this).val() || '';
            renderJalanOptions(cid, '');
        });

        $(document).on('click', '.ksmb-preset-btn', function () {
            var preset = String($(this).data('preset') || '1m');
            applyDatePreset(preset, true);
        });

        $('#ksmb-filter-date-from, #ksmb-filter-date-to').on('change input', function () {
            syncActiveDatePreset();
        });

        $('#ksmb-filter-form').on('submit', function (e) {
            e.preventDefault();
            loadList();
        });

        $('#ksmb-btn-reset').on('click', function () {
            $('#ksmb-filter-proyek').val(defaultProjectVal);
            $('#ksmb-filter-departemen').val('');
            $('#ksmb-filter-status').val('');
            applyDatePreset('1m', false);
            $('#ksmb-filter-search').val('');
            refreshFilterMetaForProject(defaultProjectVal).always(function () {
                $('#ksmb-filter-cluster').val('');
                renderJalanOptions('', '');
                loadList();
            });
        });

        $('#ksmb-btn-refresh').on('click', function () {
            loadList();
        });

        $(document).on('change', '.ksmb-row-checkbox', function () {
            handleRowCheckboxChange($(this));
        });

        $('#ksmb-select-all').on('change', function () {
            handleSelectAllChange($(this));
        });

        $('#ksmb-btn-clear-selection').on('click', function () {
            state.selectedMap = {};
            state.selectedProjectId = null;
            syncSelectionUi();
        });

        $('#ksmb-btn-batch-cashout').on('click', function () {
            var keys = Object.keys(state.selectedMap);
            if (keys.length === 0) {
                return;
            }
            window.location.href = buildCashoutPrefillUrl(keys, state.selectedProjectId);
        });

        $(document).on('click', '.ksmb-btn-detail', function () {
            var sourceType = String($(this).data('source-type') || '');
            var sourceId = Number($(this).data('source-id') || 0);
            if (sourceType && sourceId > 0) {
                openDetailModal(sourceType, sourceId);
            }
        });
    }

    $(function () {
        applyDatePreset('1m', false);
        renderClusterOptions(defaultProjectVal ? state.clusterOptions : [], '');
        renderJalanOptions('', '', defaultProjectVal ? state.jalanOptions : []);
        bindEvents();
        loadList();
    });
})(jQuery);

(function ($) {
    'use strict';

    var config = window.KEUANGAN_CASHOUT_SUBKON_CONFIG || {};
    var urls = config.urls || {};

    function resolveActiveProyekId() {
        if (typeof window.activeProyekId === 'function') {
            return window.activeProyekId();
        }
        return (window.SIGAPP && window.SIGAPP.activeProyekId) ? window.SIGAPP.activeProyekId : null;
    }

    function resolveActiveProyekName() {
        return (window.SIGAPP && window.SIGAPP.activeProyekName) ? window.SIGAPP.activeProyekName : '';
    }

    function syncLegacyProyekContext(overrideProyekId) {
        var resolvedId = overrideProyekId || resolveActiveProyekId() || '';
        window.dt_proyek = {
            id_proyek: resolvedId,
            nama_proyek: resolveActiveProyekName() || ''
        };
    }

    // Legacy globals required by included modal siteplan/cashout_subkon.js
    window.state = window.state || {
        status: { tab: { isClosed: false } },
        id_cashout_subkon: null
    };
    if (typeof window.roleid === 'undefined') {
        window.roleid = Number(config.roleId || 0);
    }
    if (typeof window.rolename === 'undefined') {
        window.rolename = String(config.roleName || '');
    }
    if (typeof window.not_found === 'undefined') {
        window.not_found = 'images/not_found.png';
    }
    if (!Array.isArray(window.editdtt)) {
        window.editdtt = [];
    }
    syncLegacyProyekContext();

    var pageState = {
        metaLoaded: false,
        permissions: {},
        queueCounts: {
            menunggu_kontrabon: 0,
            siap_ajukan_spp: 0,
            perlu_ajukan_direksi: 0,
            siap_cair: 0,
            overdue_kontrabon: 0
        },
        contractStatuses: [],
        detailStatuses: [],
        activeProject: null,
        cashoutV2Url: urls.cashoutV2 || (base_url + 'keuangan/cashout'),
        sumberPembayaranUrl: urls.sumberPembayaran || (base_url + 'keuangan/sumber-pembayaran'),
        queueFilter: '',
        contractStatusFilter: '',
        rowMap: {},
        terminCache: {},
        selectedTermins: {},
        expandedContracts: {},
        table: null,
        openKavlingHandled: false
    };

    var STEP_LABELS = ['SPK', 'Kontrabon', 'SPP', 'Direksi', 'Cair'];

    var QUEUE_LABELS = {
        '': 'Semua Kontrak',
        '0': 'Menunggu Kontrabon',
        '1': 'Siap Ajukan SPP',
        '2': 'Perlu Ajukan Direksi',
        '3': 'Siap Cair',
        'overdue': 'Jatuh Tempo Terlewat'
    };

    var CONTRACT_STATUS_FALLBACK = {
        0: 'Berjalan',
        1: 'Selesai Penuh',
        2: 'Selesai Sebagian / Ganti Subkon',
        3: 'Void / Dibatalkan'
    };

    function escapeHtml(value) {
        return $('<div>').text(value === null || value === undefined ? '' : String(value)).html();
    }

    function todayIso() {
        if (config.today && /^\d{4}-\d{2}-\d{2}$/.test(String(config.today))) {
            return String(config.today);
        }
        var d = new Date();
        var m = String(d.getMonth() + 1).padStart(2, '0');
        var day = String(d.getDate()).padStart(2, '0');
        return d.getFullYear() + '-' + m + '-' + day;
    }

    function syncCsrfToken(res) {
        if (res && res.token) {
            window.csrfHash = res.token;
            config.csrfHash = res.token;
            if (typeof csrfName !== 'undefined') {
                $('input[name="' + csrfName + '"]').val(res.token);
            }
        }
    }

    function getCsrfName() {
        return (typeof csrfName !== 'undefined' && csrfName) ? csrfName : (config.csrfName || 'csrf_test_name');
    }

    function getCsrfHash() {
        return (typeof csrfHash !== 'undefined' && csrfHash) ? csrfHash : (config.csrfHash || '');
    }

    function buildPostPayload(data) {
        var payload = $.extend({}, data || {});
        payload[getCsrfName()] = getCsrfHash();
        return payload;
    }

    function csrfHeaders() {
        var token = getCsrfHash();
        return token ? { 'X-CSRF-TOKEN': token } : {};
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
            syncCsrfToken(json);
            if (json.messages) {
                return String(json.messages);
            }
            if (json.message) {
                return String(json.message);
            }
        }
        return fallback || 'Terjadi kesalahan saat memproses permintaan.';
    }

    function formatMoney(value) {
        var num = Number(value || 0);
        if (!isFinite(num)) {
            num = 0;
        }
        var hasFraction = Math.abs(num - Math.round(num)) > 0.004;
        return 'Rp ' + num.toLocaleString('id-ID', {
            minimumFractionDigits: hasFraction ? 2 : 0,
            maximumFractionDigits: hasFraction ? 2 : 0
        });
    }

    function formatDate(dateStr) {
        if (!dateStr) {
            return '-';
        }
        var raw = String(dateStr).trim();
        if (raw === '' || raw === '0000-00-00' || raw === '0000-00-00 00:00:00') {
            return '-';
        }
        var match = raw.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!match) {
            return escapeHtml(raw);
        }
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        var idx = parseInt(match[2], 10) - 1;
        return match[3] + ' ' + (months[idx] || match[2]) + ' ' + match[1];
    }

    function formatPercent(val) {
        var num = Number(val || 0);
        if (!isFinite(num)) {
            return '0';
        }
        return Number.isInteger(num) ? String(num) : String(Number(num.toFixed(2)));
    }

    function isValidDateStr(dateStr) {
        if (!dateStr) {
            return false;
        }
        var s = String(dateStr).trim();
        return /^\d{4}-\d{2}-\d{2}$/.test(s) && s !== '0000-00-00';
    }

    function isTerminOverdue(item) {
        var st = Number(item.status || 0);
        var paid = Number(item.is_paid || 0) === 1;
        if (paid || (st !== 1 && st !== 2 && st !== 3)) {
            return false;
        }
        var jt = item.tanggal_jatuh_tempo ? String(item.tanggal_jatuh_tempo).slice(0, 10) : '';
        if (!isValidDateStr(jt)) {
            return false;
        }
        return jt < todayIso();
    }

    function hasOverdueDateInList(dateList) {
        if (!Array.isArray(dateList) || dateList.length === 0) {
            return false;
        }
        var today = todayIso();
        return dateList.some(function (dt) {
            var s = dt ? String(dt).slice(0, 10) : '';
            return isValidDateStr(s) && s < today;
        });
    }

    function showToastSuccess(message) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: message || 'Perubahan berhasil disimpan.',
                timer: 2200,
                showConfirmButton: false
            });
            return;
        }
        window.alert(message || 'Berhasil');
    }

    function showErrorAlert(message, title) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: title || 'Gagal',
                text: message || 'Terjadi kesalahan.'
            });
            return;
        }
        window.alert(message || 'Gagal');
    }

    function showBannerError(message) {
        var $banner = $('#cos-error-banner');
        if (!message) {
            $banner.attr('hidden', true).empty();
            return;
        }
        $banner.html('<i class="fas fa-exclamation-circle mr-50"></i>' + escapeHtml(message)).removeAttr('hidden');
    }

    function setButtonBusy($btn, isBusy, busyLabel) {
        if (!$btn || !$btn.length) {
            return;
        }
        if (isBusy) {
            if (!$btn.data('cosIsBusy')) {
                $btn.data('cosOriginalHtml', $btn.html());
                $btn.data('cosOriginalDisabled', Boolean($btn.prop('disabled')));
            }
            $btn.data('cosIsBusy', true);
            $btn.prop('disabled', true).addClass('disabled');
            if ($btn.is('a')) {
                $btn.attr('aria-disabled', 'true');
            }
            var labelHtml = busyLabel ? '<span class="ml-25">' + escapeHtml(busyLabel) + '</span>' : '';
            $btn.html('<i class="fas fa-spinner fa-spin" aria-hidden="true"></i>' + labelHtml);
            return;
        }
        if ($btn.data('cosIsBusy')) {
            var origHtml = $btn.data('cosOriginalHtml');
            if (origHtml !== undefined) {
                $btn.html(origHtml);
            }
            $btn.prop('disabled', Boolean($btn.data('cosOriginalDisabled'))).removeClass('disabled');
            if ($btn.is('a')) {
                $btn.removeAttr('aria-disabled');
            }
            $btn.data('cosIsBusy', false);
        }
    }

    function canActOnTermin(item, contractStatus) {
        if (Number(contractStatus) !== 0) {
            return false;
        }
        var st = Number(item.status || 0);
        var p = pageState.permissions || {};
        if (st === 0) return Boolean(p.can_catat_kontrabon);
        if (st === 1) return Boolean(p.can_ajukan_spp);
        if (st === 2) return Boolean(p.can_ajukan_direksi);
        if (st === 3) return Boolean(p.can_cairkan_cashout);
        return false;
    }

    function canRevertTermin(item, contractStatus) {
        if (Number(contractStatus) !== 0 || item.has_active_cashout_link) {
            return false;
        }
        var st = Number(item.status || 0);
        var p = pageState.permissions || {};
        if (st === 1) return Boolean(p.can_revert_kontrabon);
        if (st === 2) return Boolean(p.can_revert_spp);
        if (st === 3) return Boolean(p.can_revert_direksi);
        return false;
    }

    function buildCashoutPrefillUrl(items, fallbackProyekId) {
        var base = String(pageState.cashoutV2Url || (base_url + 'keuangan/cashout'));
        var keys = (items || []).map(function (it) {
            return 'cashout_subkon_detail:' + Number(it.id_cashout_subkon_detail);
        });
        var projId = 0;
        for (var i = 0; i < (items || []).length; i++) {
            if (Number(items[i].id_proyek || 0) > 0) {
                projId = Number(items[i].id_proyek);
                break;
            }
        }
        if (!projId) {
            projId = Number(fallbackProyekId || resolveActiveProyekId() || 0);
        }
        var params = ['prefill_sources=' + encodeURIComponent(keys.join(','))];
        if (projId > 0) {
            params.push('id_proyek=' + encodeURIComponent(String(projId)));
        }
        return base + (base.indexOf('?') === -1 ? '?' : '&') + params.join('&');
    }

    function applyMetaToUI(data) {
        var d = data || {};
        pageState.metaLoaded = true;
        pageState.permissions = d.permissions || {};
        pageState.queueCounts = $.extend({
            menunggu_kontrabon: 0,
            siap_ajukan_spp: 0,
            perlu_ajukan_direksi: 0,
            siap_cair: 0,
            overdue_kontrabon: 0
        }, d.queue_counts || {});
        pageState.contractStatuses = Array.isArray(d.contract_statuses) ? d.contract_statuses : [];
        pageState.detailStatuses = Array.isArray(d.detail_statuses) ? d.detail_statuses : [];
        pageState.activeProject = d.active_project || null;
        if (d.cashout_v2_url) {
            pageState.cashoutV2Url = d.cashout_v2_url;
        }
        if (d.sumber_pembayaran_url) {
            pageState.sumberPembayaranUrl = d.sumber_pembayaran_url;
        }

        // Active project badge
        var projName = (pageState.activeProject && pageState.activeProject.name)
            ? pageState.activeProject.name
            : (resolveActiveProyekName() || 'Semua Proyek');
        $('#cos-active-project-label').text(projName);

        // Header action buttons strictly based on server permissions
        if (pageState.permissions.can_create_spk) {
            $('#btn-add-cashout-subkon').removeAttr('hidden');
        } else {
            $('#btn-add-cashout-subkon').attr('hidden', true);
        }

        if (pageState.permissions.can_cairkan_cashout && pageState.cashoutV2Url) {
            $('#cos-link-cashout-v2').attr('href', pageState.cashoutV2Url).removeAttr('hidden');
        } else {
            $('#cos-link-cashout-v2').attr('hidden', true);
        }

        if (pageState.permissions.can_cairkan_cashout && pageState.sumberPembayaranUrl) {
            $('#cos-link-sumber-pembayaran').attr('href', pageState.sumberPembayaranUrl).removeAttr('hidden');
        } else {
            $('#cos-link-sumber-pembayaran').attr('hidden', true);
        }

        // Update Queue Pill counters
        var counterMap = {
            '#cos-queue-count-0': Number(pageState.queueCounts.menunggu_kontrabon || 0),
            '#cos-queue-count-1': Number(pageState.queueCounts.siap_ajukan_spp || 0),
            '#cos-queue-count-2': Number(pageState.queueCounts.perlu_ajukan_direksi || 0),
            '#cos-queue-count-3': Number(pageState.queueCounts.siap_cair || 0),
            '#cos-queue-count-overdue': Number(pageState.queueCounts.overdue_kontrabon || 0)
        };
        Object.keys(counterMap).forEach(function (selector) {
            var count = counterMap[selector];
            $(selector).text(count).toggleClass('has-items', count > 0);
        });

        // Populate status filter select if options returned from meta
        if (pageState.contractStatuses.length > 0) {
            var $select = $('#filter-status');
            var currentVal = $select.val();
            var html = '<option value="">Semua Status Kontrak</option>';
            pageState.contractStatuses.forEach(function (opt) {
                html += '<option value="' + escapeHtml(opt.value) + '">' + escapeHtml(opt.label) + '</option>';
            });
            $select.html(html);
            if (currentVal !== undefined && currentVal !== null) {
                $select.val(String(currentVal)).trigger('change.select2');
            }
        }
    }

    function refreshMeta() {
        var reqParams = {};
        var proyekId = resolveActiveProyekId();
        if (proyekId) {
            reqParams.id_proyek = proyekId;
        }

        return $.ajax({
            url: urls.meta || (base_url + 'api/keuangan/cashout-subkon/meta'),
            type: 'GET',
            dataType: 'json',
            data: reqParams
        }).done(function (res) {
            syncCsrfToken(res);
            if (res && res.success && res.data) {
                applyMetaToUI(res.data);
            } else if (res && res.success === false) {
                showBannerError((res.messages || res.message) || 'Gagal memuat metadata Cashout Subkon.');
            }
        }).fail(function (xhr) {
            showBannerError(extractErrorMessage(xhr, 'Gagal memuat metadata Cashout Subkon.'));
        });
    }

    function updateQueuePillUI() {
        $('.cos-queue-pill').each(function () {
            var $btn = $(this);
            var key = String($btn.attr('data-queue') || '');
            var isActive = key === pageState.queueFilter;
            $btn.toggleClass('is-active', isActive).attr('aria-pressed', isActive ? 'true' : 'false');
        });
    }

    function renderActiveFilterBar() {
        var $bar = $('#cos-active-filter-bar');
        var chips = [];

        if (pageState.queueFilter !== '') {
            chips.push(
                '<span class="cos-filter-chip">' +
                    '<span>Antrean: ' + escapeHtml(QUEUE_LABELS[pageState.queueFilter] || pageState.queueFilter) + '</span>' +
                    '<button type="button" class="cos-filter-chip-clear" data-clear="queue" aria-label="Hapus filter antrean">&times;</button>' +
                '</span>'
            );
        }

        if (pageState.contractStatusFilter !== '') {
            var statusLabel = CONTRACT_STATUS_FALLBACK[Number(pageState.contractStatusFilter)] || pageState.contractStatusFilter;
            pageState.contractStatuses.forEach(function (opt) {
                if (String(opt.value) === String(pageState.contractStatusFilter)) {
                    statusLabel = opt.label;
                }
            });
            chips.push(
                '<span class="cos-filter-chip">' +
                    '<span>Status Kontrak: ' + escapeHtml(statusLabel) + '</span>' +
                    '<button type="button" class="cos-filter-chip-clear" data-clear="status" aria-label="Hapus filter status">&times;</button>' +
                '</span>'
            );
        }

        if (chips.length === 0) {
            $bar.attr('hidden', true).empty();
            return;
        }

        $bar.html(
            '<span class="text-muted font-weight-bold">Filter Aktif:</span>' +
            chips.join('') +
            '<button type="button" class="btn btn-link btn-sm p-0 ml-50" id="cos-btn-clear-all-filters">Reset Semua</button>'
        ).removeAttr('hidden');
    }

    function renderSpkCell(row) {
        var chainParts = [];
        if (row.replaced_from && row.replaced_from.nomor_surat) {
            var fromTitle = row.replaced_from.nama_subkon
                ? 'Menggantikan subkon: ' + row.replaced_from.nama_subkon
                : 'SPK sebelumnya';
            chainParts.push(
                '<span class="cos-chain-badge cos-chain-badge--from" title="' + escapeHtml(fromTitle) + '">' +
                    '<i class="fas fa-level-up-alt"></i>Menggantikan SPK ' + escapeHtml(row.replaced_from.nomor_surat) +
                '</span>'
            );
        }
        if (row.replaced_by && row.replaced_by.nomor_surat) {
            var byTitle = row.replaced_by.nama_subkon
                ? 'Digantikan oleh subkon: ' + row.replaced_by.nama_subkon
                : 'SPK pengganti';
            chainParts.push(
                '<span class="cos-chain-badge cos-chain-badge--by" title="' + escapeHtml(byTitle) + '">' +
                    '<i class="fas fa-exchange-alt"></i>Digantikan SPK ' + escapeHtml(row.replaced_by.nomor_surat) +
                '</span>'
            );
        }

        return (
            '<div class="cos-spk-number">' + escapeHtml(row.nomor_surat || '-') + '</div>' +
            '<span class="cos-cell-sub"><i class="far fa-calendar-alt mr-25"></i>' + formatDate(row.tanggal_surat) + '</span>' +
            (chainParts.length ? '<div class="cos-chain-list">' + chainParts.join('') + '</div>' : '')
        );
    }

    function renderSubkonKavlingCell(row) {
        var kavlings = Array.isArray(row.selected_kavlings) ? row.selected_kavlings : [];
        var maxShow = 4;
        var kavHtml = '';

        if (kavlings.length > 0) {
            var shown = kavlings.slice(0, maxShow).map(function (k) {
                var label = (k.nama_jalan ? k.nama_jalan + ' No ' : '') + (k.no_kavling || '');
                return '<span class="cos-kavling-chip">' + escapeHtml(label.trim() || '-') + '</span>';
            });
            if (kavlings.length > maxShow) {
                var fullList = kavlings.map(function (k) {
                    return ((k.nama_jalan ? k.nama_jalan + ' No ' : '') + (k.no_kavling || '')).trim();
                }).join(', ');
                shown.push(
                    '<span class="cos-kavling-chip cos-kavling-chip--more" title="' + escapeHtml(fullList) + '">+' +
                        (kavlings.length - maxShow) + ' kavling' +
                    '</span>'
                );
            }
            kavHtml = '<div class="cos-kavling-chips">' + shown.join('') + '</div>';
        } else {
            kavHtml = '<span class="cos-cell-sub">Kavling: -</span>';
        }

        return (
            '<div class="cos-subkon-name">' + escapeHtml(row.nama_subkon || '-') + '</div>' +
            (row.nama_proyek
                ? '<div class="cos-proyek-meta"><i class="fas fa-building"></i>' + escapeHtml(row.nama_proyek) + '</div>'
                : '') +
            kavHtml
        );
    }

    function renderValueSummaryCell(row) {
        var totalKontrak = Number(row.total_nominal || 0);
        var sudahCair = Number(row.total_sudah_cair || 0);
        var sisaHutang = Number(row.total_hutang || 0);
        var isOverdueContract = Number(row.status) === 0 && hasOverdueDateInList(row.tanggal_hutang_list);
        var debtClass = isOverdueContract
            ? 'cos-value-amount cos-value-amount--overdue'
            : (sisaHutang > 0 ? 'cos-value-amount cos-value-amount--debt' : 'cos-value-amount');
        var totalAktif = Number(row.total_termin_aktif || 0);
        var totalLunas = Number(row.total_termin_lunas || 0);

        return (
            '<div class="cos-value-summary">' +
                '<div class="cos-value-row">' +
                    '<span class="cos-value-label">Kontrak</span>' +
                    '<span class="cos-value-amount">' + formatMoney(totalKontrak) + '</span>' +
                '</div>' +
                '<div class="cos-value-row">' +
                    '<span class="cos-value-label">Sudah Cair</span>' +
                    '<span class="cos-value-amount cos-value-amount--paid">' + formatMoney(sudahCair) + '</span>' +
                '</div>' +
                '<div class="cos-value-row">' +
                    '<span class="cos-value-label">Sisa Hutang</span>' +
                    '<span class="' + debtClass + '">' + formatMoney(sisaHutang) + '</span>' +
                '</div>' +
                '<div class="cos-termin-progress-meta">' +
                    '<span>Termin lunas: <strong>' + totalLunas + '/' + totalAktif + '</strong></span>' +
                    (isOverdueContract ? '<span class="cos-overdue-badge"><i class="fas fa-exclamation-triangle"></i>Overdue</span>' : '') +
                '</div>' +
            '</div>'
        );
    }

    function renderContractStatusCell(row) {
        var st = Number(row.status || 0);
        var label = row.status_label || CONTRACT_STATUS_FALLBACK[st] || 'Tidak Diketahui';
        var reasonHtml = '';

        if ((st === 2 || st === 3) && row.closed_reason) {
            reasonHtml =
                '<div class="cos-closed-reason" title="' + escapeHtml(row.closed_reason) + '">' +
                    escapeHtml(row.closed_reason) +
                '</div>';
        }

        return (
            '<div>' +
                '<span class="cos-badge cos-contract-badge--' + st + '">' + escapeHtml(label) + '</span>' +
                reasonHtml +
            '</div>'
        );
    }

    function renderContractActionCell(row) {
        var id = Number(row.id_cashout_subkon || 0);
        var st = Number(row.status || 0);
        var canCloseReplace = st === 0 && Boolean(pageState.permissions.can_close_or_replace);

        var buttons = [
            '<button type="button" class="btn btn-sm btn-outline-primary btn-edit-cashout-subkon" data-id="' + id + '">' +
                '<i class="fas fa-file-contract mr-25"></i>Detail / SPK' +
            '</button>'
        ];

        if (canCloseReplace) {
            buttons.push(
                '<button type="button" class="btn btn-sm btn-outline-warning btn-replace-subkon" data-id="' + id + '" title="Ganti subkon & buat SPK penerus">' +
                    '<i class="fas fa-exchange-alt mr-25"></i>Ganti Subkon' +
                '</button>'
            );
            buttons.push(
                '<button type="button" class="btn btn-sm btn-outline-danger btn-close-subkon" data-id="' + id + '" title="Hentikan atau void kontrak ini">' +
                    '<i class="fas fa-ban mr-25"></i>Hentikan / Void' +
                '</button>'
            );
        }

        return '<div class="cos-contract-actions">' + buttons.join('') + '</div>';
    }

    function renderProgressStepper(item) {
        var st = Number(item.status || 0);
        var isPaid = Number(item.is_paid || 0) === 1 || st === 4;

        if (st === 5) {
            return '<span class="cos-badge cos-badge--void"><i class="fas fa-ban"></i>Void / Dibatalkan</span>';
        }

        var currentStep = isPaid ? 4 : Math.max(0, Math.min(4, st));
        var stepsHtml = STEP_LABELS.map(function (label, idx) {
            var cls = 'cos-step';
            var iconHtml = String(idx + 1);
            if (isPaid || idx < currentStep) {
                cls += ' is-done is-completed';
                iconHtml = '<i class="fas fa-check"></i>';
            } else if (idx === currentStep) {
                cls += ' is-active';
                iconHtml = '<i class="fas fa-circle" style="font-size:.42rem;"></i>';
            }
            return (
                '<div class="' + cls + '" title="' + escapeHtml(label) + '">' +
                    '<span class="cos-step-dot">' + iconHtml + '</span>' +
                    '<span class="cos-step-label">' + escapeHtml(label) + '</span>' +
                '</div>'
            );
        }).join('');

        return '<div class="cos-stepper-wrap"><div class="cos-stepper">' + stepsHtml + '</div></div>';
    }

    function renderTerminNominalCell(item) {
        var nominal = Number(item.nominal || 0);
        var covered = Number(item.nominal_covered || 0);
        var sisa = Number(item.nominal_sisa || 0);
        var vouchers = Array.isArray(item.cashout_vouchers) ? item.cashout_vouchers : [];

        var html = '<div class="cos-termin-nominal">' + formatMoney(nominal) + '</div>';

        if (covered > 0 && sisa > 0) {
            var pct = nominal > 0 ? Math.min(100, Math.round((covered / nominal) * 100)) : 0;
            html +=
                '<div class="cos-coverage-wrap">' +
                    '<div class="cos-coverage-bar"><div class="cos-coverage-fill" style="width:' + pct + '%;"></div></div>' +
                    '<div class="cos-coverage-text">Tercover ' + formatMoney(covered) + ' &middot; Sisa <strong>' + formatMoney(sisa) + '</strong></div>' +
                '</div>';
        }

        if (vouchers.length > 0) {
            html += '<div class="cos-voucher-list">' + vouchers.map(function (v) {
                return '<span class="cos-voucher-badge"><i class="fas fa-receipt"></i>' + escapeHtml(v) + '</span>';
            }).join('') + '</div>';
        }

        return html;
    }

    function renderTerminDocMetaCell(item) {
        var lines = [];
        var overdue = isTerminOverdue(item);

        if (isValidDateStr(item.tanggal_jatuh_tempo ? String(item.tanggal_jatuh_tempo).slice(0, 10) : '')) {
            lines.push(
                '<div class="cos-doc-line">' +
                    '<span class="cos-doc-label">JT:</span>' +
                    '<span class="' + (overdue ? 'text-danger font-weight-bold' : '') + '">' + formatDate(item.tanggal_jatuh_tempo) + '</span>' +
                    (overdue ? '<span class="cos-overdue-badge"><i class="fas fa-exclamation-triangle"></i>Terlewat</span>' : '') +
                '</div>'
            );
        }

        if (item.spp_no) {
            lines.push(
                '<div class="cos-doc-line">' +
                    '<span class="cos-doc-label">SPP:</span>' +
                    '<span class="cos-doc-code">' + escapeHtml(item.spp_no) + '</span>' +
                    (isValidDateStr(item.spp_tgl ? String(item.spp_tgl).slice(0, 10) : '')
                        ? '<span class="text-muted">(' + formatDate(item.spp_tgl) + ')</span>'
                        : '') +
                '</div>'
            );
        }

        if (isValidDateStr(item.pengajuan_cair_tgl ? String(item.pengajuan_cair_tgl).slice(0, 10) : '')) {
            var dirLine =
                '<div class="cos-doc-line">' +
                    '<span class="cos-doc-label">Direksi:</span>' +
                    '<span>' + formatDate(item.pengajuan_cair_tgl) + '</span>';
            if (isValidDateStr(item.pengajuan_cari_tgl_rencana_cair ? String(item.pengajuan_cari_tgl_rencana_cair).slice(0, 10) : '')) {
                dirLine += '<span class="text-muted">&middot; Rencana: ' + formatDate(item.pengajuan_cari_tgl_rencana_cair) + '</span>';
            }
            dirLine += '</div>';
            lines.push(dirLine);
        }

        if (item.cek_no) {
            lines.push(
                '<div class="cos-doc-line">' +
                    '<span class="cos-doc-label">Voucher/Cek:</span>' +
                    '<span class="cos-doc-code">' + escapeHtml(item.cek_no) + '</span>' +
                    (isValidDateStr(item.cek_tgl ? String(item.cek_tgl).slice(0, 10) : '')
                        ? '<span class="text-muted">(' + formatDate(item.cek_tgl) + ')</span>'
                        : '') +
                '</div>'
            );
        }

        if (lines.length === 0) {
            return '<span class="text-muted">-</span>';
        }
        return '<div class="cos-doc-meta">' + lines.join('') + '</div>';
    }

    function renderTerminActionCell(item, contractStatus) {
        var idDetail = Number(item.id_cashout_subkon_detail || 0);
        var idContract = Number(item.id_cashout_subkon || 0);
        var st = Number(item.status || 0);
        var isPaid = Number(item.is_paid || 0) === 1 || st === 4;

        if (st === 5) {
            return '<span class="text-muted small">Void</span>';
        }
        if (isPaid) {
            return '<span class="cos-termin-done-label"><i class="fas fa-check-circle"></i>Lunas</span>';
        }
        if (Number(contractStatus) !== 0) {
            return '<span class="text-muted small">Kontrak Ditutup</span>';
        }

        var parts = [];
        var p = pageState.permissions || {};

        if (st === 0) {
            if (p.can_catat_kontrabon) {
                parts.push(
                    '<button type="button" class="btn btn-sm btn-primary btn-termin-kontrabon" data-contract-id="' + idContract + '" data-detail-id="' + idDetail + '">' +
                        '<i class="fas fa-calendar-check mr-25"></i>Catat Kontrabon' +
                    '</button>'
                );
            } else {
                parts.push('<span class="cos-termin-waiting">Menunggu Keuangan</span>');
            }
        } else if (st === 1) {
            if (p.can_ajukan_spp) {
                parts.push(
                    '<button type="button" class="btn btn-sm btn-primary btn-termin-spp" data-contract-id="' + idContract + '" data-detail-id="' + idDetail + '">' +
                        '<i class="fas fa-file-signature mr-25"></i>Ajukan SPP' +
                    '</button>'
                );
            } else {
                parts.push('<span class="cos-termin-waiting">Menunggu Produksi</span>');
            }
        } else if (st === 2) {
            if (p.can_ajukan_direksi) {
                parts.push(
                    '<button type="button" class="btn btn-sm btn-primary btn-termin-direksi" data-contract-id="' + idContract + '" data-detail-id="' + idDetail + '">' +
                        '<i class="fas fa-paper-plane mr-25"></i>Ajukan Direksi' +
                    '</button>'
                );
            } else {
                parts.push('<span class="cos-termin-waiting">Menunggu Keuangan</span>');
            }
        } else if (st === 3) {
            if (p.can_cairkan_cashout) {
                var prefillUrl = buildCashoutPrefillUrl([item], item.id_proyek);
                var cairLabel = Number(item.nominal_covered || 0) > 0 && Number(item.nominal_sisa || 0) > 0
                    ? 'Cairkan Sisa'
                    : 'Cairkan di Cashout';
                parts.push(
                    '<a href="' + escapeHtml(prefillUrl) + '" class="btn btn-sm btn-success btn-termin-cairkan" data-contract-id="' + idContract + '" data-detail-id="' + idDetail + '">' +
                        '<i class="fas fa-cash-register mr-25"></i>' + escapeHtml(cairLabel) +
                    '</a>'
                );
            } else {
                parts.push('<span class="cos-termin-waiting">Siap Cair (Keuangan)</span>');
            }
        }

        if (canRevertTermin(item, contractStatus)) {
            parts.push(
                '<button type="button" class="btn btn-sm btn-outline-secondary btn-termin-revert" data-contract-id="' + idContract + '" data-detail-id="' + idDetail + '" title="Kembalikan 1 langkah">' +
                    '<i class="fas fa-undo"></i>' +
                '</button>'
            );
        }

        return '<div class="cos-termin-actions">' + parts.join('') + '</div>';
    }

    function renderChildMessage(message, isError) {
        var cls = isError ? 'text-danger' : 'text-muted';
        var icon = isError
            ? '<i class="fas fa-exclamation-circle"></i>'
            : '<i class="fas fa-spinner fa-spin"></i>';
        return '<div class="cos-child-wrap"><div class="cos-child-empty ' + cls + '">' + icon + '<span>' + escapeHtml(message) + '</span></div></div>';
    }

    function renderTerminChildHtml(contractId, items) {
        if (!Array.isArray(items) || items.length === 0) {
            return '<div class="cos-child-wrap"><div class="cos-child-empty"><i class="fas fa-info-circle"></i><span>Belum ada termin pembayaran pada SPK ini.</span></div></div>';
        }

        var parentRow = pageState.rowMap[contractId] || {};
        var contractStatus = typeof parentRow.status !== 'undefined'
            ? Number(parentRow.status)
            : Number(items[0].status_kontrak || 0);
        var selectedMap = pageState.selectedTermins[contractId] || {};
        var eligibleCount = 0;

        var rowsHtml = items.map(function (item) {
            var idDetail = Number(item.id_cashout_subkon_detail || 0);
            var actionable = canActOnTermin(item, contractStatus);
            if (actionable) {
                eligibleCount++;
            }
            var isChecked = actionable && Boolean(selectedMap[idDetail]);
            var rowClasses = [];
            if (isTerminOverdue(item)) {
                rowClasses.push('cos-termin-row--overdue');
            }
            if (Number(item.status) === 5) {
                rowClasses.push('cos-termin-row--void');
            }
            if (isChecked) {
                rowClasses.push('cos-termin-row--selected');
            }

            var checkboxCell = actionable
                ? '<input type="checkbox" class="cos-termin-check" data-contract-id="' + contractId + '" data-detail-id="' + idDetail + '" data-status="' + Number(item.status || 0) + '"' + (isChecked ? ' checked' : '') + ' aria-label="Pilih termin ' + escapeHtml(item.berita_acara || ('#' + idDetail)) + '">'
                : '';

            return (
                '<tr class="' + rowClasses.join(' ') + '" data-detail-id="' + idDetail + '">' +
                    '<td class="cos-termin-col-check">' + checkboxCell + '</td>' +
                    '<td>' +
                        '<div>' +
                            '<span class="cos-termin-ba">' + escapeHtml(item.berita_acara || '-') + '</span>' +
                            '<span class="cos-termin-pct">' + escapeHtml(formatPercent(item.persentase)) + '%</span>' +
                        '</div>' +
                        (item.keterangan ? '<span class="cos-termin-note">' + escapeHtml(item.keterangan) + '</span>' : '') +
                    '</td>' +
                    '<td class="text-right">' + renderTerminNominalCell(item) + '</td>' +
                    '<td>' + renderProgressStepper(item) + '</td>' +
                    '<td>' + renderTerminDocMetaCell(item) + '</td>' +
                    '<td class="text-right">' + renderTerminActionCell(item, contractStatus) + '</td>' +
                '</tr>'
            );
        }).join('');

        var selectAllCheckbox = eligibleCount > 0
            ? '<input type="checkbox" class="cos-termin-select-all" data-contract-id="' + contractId + '" aria-label="Pilih semua termin yang dapat diproses">'
            : '';

        return (
            '<div class="cos-child-wrap" data-child-contract-id="' + contractId + '">' +
                '<div class="cos-child-header">' +
                    '<div class="cos-child-title">' +
                        '<i class="fas fa-stream text-primary"></i>' +
                        '<span>Rincian Termin (' + items.length + ' Termin)</span>' +
                    '</div>' +
                    (eligibleCount > 0
                        ? '<small class="text-muted">Centang 1 atau lebih termin berstatus sama untuk aksi batch.</small>'
                        : '') +
                '</div>' +
                '<div class="cos-batch-toolbar" id="cos-batch-toolbar-' + contractId + '" hidden></div>' +
                '<div class="table-responsive">' +
                    '<table class="table table-sm cos-termin-table">' +
                        '<thead>' +
                            '<tr>' +
                                '<th class="cos-termin-col-check">' + selectAllCheckbox + '</th>' +
                                '<th>Berita Acara &amp; Persentase</th>' +
                                '<th class="text-right">Nominal &amp; Coverage</th>' +
                                '<th>Progres 5 Tahap</th>' +
                                '<th>Tanggal &amp; Dokumen</th>' +
                                '<th class="text-right">Aksi</th>' +
                            '</tr>' +
                        '</thead>' +
                        '<tbody>' + rowsHtml + '</tbody>' +
                    '</table>' +
                '</div>' +
            '</div>'
        );
    }

    function updateBatchToolbar(contractId) {
        var $toolbar = $('#cos-batch-toolbar-' + contractId);
        if (!$toolbar.length) {
            return;
        }

        var selectedMap = pageState.selectedTermins[contractId] || {};
        var selectedItems = Object.keys(selectedMap).map(function (k) { return selectedMap[k]; });
        var $wrap = $('[data-child-contract-id="' + contractId + '"]');

        // Update select-all checkbox state
        var $allChecks = $wrap.find('.cos-termin-check');
        var $checked = $allChecks.filter(':checked');
        var $selectAll = $wrap.find('.cos-termin-select-all');
        if ($selectAll.length) {
            $selectAll.prop('checked', $allChecks.length > 0 && $checked.length === $allChecks.length);
            $selectAll.prop('indeterminate', $checked.length > 0 && $checked.length < $allChecks.length);
        }

        if (selectedItems.length === 0) {
            $toolbar.attr('hidden', true).empty();
            return;
        }

        var totalNominal = selectedItems.reduce(function (sum, it) {
            return sum + Number(it.nominal || 0);
        }, 0);
        var distinctStatuses = [];
        selectedItems.forEach(function (it) {
            var st = Number(it.status || 0);
            if (distinctStatuses.indexOf(st) === -1) {
                distinctStatuses.push(st);
            }
        });

        var p = pageState.permissions || {};
        var actionBtnHtml = '';
        var warningHtml = '';

        if (distinctStatuses.length > 1) {
            warningHtml =
                '<span class="cos-batch-warning">' +
                    '<i class="fas fa-exclamation-triangle"></i>' +
                    'Termin yang dipilih berbeda status. Pilih termin berstatus sama untuk aksi batch.' +
                '</span>';
        } else {
            var st = distinctStatuses[0];
            var count = selectedItems.length;
            if (st === 0 && p.can_catat_kontrabon) {
                actionBtnHtml =
                    '<button type="button" class="btn btn-sm btn-primary btn-batch-action" data-action="kontrabon" data-contract-id="' + contractId + '">' +
                        '<i class="fas fa-calendar-check mr-25"></i>Catat Kontrabon (' + count + ' Termin)' +
                    '</button>';
            } else if (st === 1 && p.can_ajukan_spp) {
                actionBtnHtml =
                    '<button type="button" class="btn btn-sm btn-primary btn-batch-action" data-action="spp" data-contract-id="' + contractId + '">' +
                        '<i class="fas fa-file-signature mr-25"></i>Ajukan SPP (' + count + ' Termin)' +
                    '</button>';
            } else if (st === 2 && p.can_ajukan_direksi) {
                actionBtnHtml =
                    '<button type="button" class="btn btn-sm btn-primary btn-batch-action" data-action="direksi" data-contract-id="' + contractId + '">' +
                        '<i class="fas fa-paper-plane mr-25"></i>Ajukan ke Direksi (' + count + ' Termin)' +
                    '</button>';
            } else if (st === 3 && p.can_cairkan_cashout) {
                actionBtnHtml =
                    '<button type="button" class="btn btn-sm btn-success btn-batch-action" data-action="cairkan" data-contract-id="' + contractId + '">' +
                        '<i class="fas fa-cash-register mr-25"></i>Cairkan di Cashout (' + count + ' Termin)' +
                    '</button>';
            }
        }

        $toolbar.html(
            '<div class="cos-batch-info">' +
                '<span><i class="fas fa-check-square mr-25"></i>' + selectedItems.length + ' termin dipilih (' + formatMoney(totalNominal) + ')</span>' +
                warningHtml +
            '</div>' +
            '<div class="cos-batch-actions">' +
                actionBtnHtml +
                '<button type="button" class="btn btn-sm btn-outline-secondary btn-batch-clear" data-contract-id="' + contractId + '">' +
                    '<i class="fas fa-times mr-25"></i>Batal Pilih' +
                '</button>' +
            '</div>'
        ).removeAttr('hidden');
    }

    function buildSwalTerminSummary(items) {
        var total = items.reduce(function (acc, it) {
            return acc + Number(it.nominal || 0);
        }, 0);
        var listHtml = items.map(function (it) {
            return '<li>' + escapeHtml(it.berita_acara || ('Termin #' + it.id_cashout_subkon_detail)) + ' &mdash; <strong>' + formatMoney(it.nominal) + '</strong></li>';
        }).join('');

        return (
            '<div class="cos-swal-summary">' +
                '<div><strong>' + items.length + ' Termin</strong> &middot; Total <strong>' + formatMoney(total) + '</strong></div>' +
                '<ul class="cos-swal-summary-list">' + listHtml + '</ul>' +
            '</div>'
        );
    }

    function executeWorkflowAjax(url, payload, defaultErrMsg) {
        return new Promise(function (resolve) {
            $.ajax({
                url: url,
                type: 'POST',
                dataType: 'json',
                headers: csrfHeaders(),
                data: buildPostPayload(payload)
            }).done(function (res) {
                syncCsrfToken(res);
                var ok = Boolean(res && (res.success === true || res.status === 'success'));
                if (!ok) {
                    var errMsg = (res && (res.messages || res.message)) || defaultErrMsg || 'Gagal memproses aksi termin.';
                    if (typeof Swal !== 'undefined') {
                        Swal.showValidationMessage(errMsg);
                    } else {
                        showErrorAlert(errMsg);
                    }
                    resolve(false);
                    return;
                }
                resolve(res);
            }).fail(function (xhr) {
                var errMsg = extractErrorMessage(xhr, defaultErrMsg || 'Gagal memproses aksi termin.');
                if (typeof Swal !== 'undefined') {
                    Swal.showValidationMessage(errMsg);
                } else {
                    showErrorAlert(errMsg);
                }
                resolve(false);
            });
        });
    }

    function handleWorkflowSuccess(res, contractId, fallbackMessage) {
        if (contractId) {
            delete pageState.selectedTermins[contractId];
            delete pageState.terminCache[contractId];
        }
        showToastSuccess((res && (res.messages || res.message)) || fallbackMessage || 'Aksi berhasil disimpan.');
        window.reloadCashoutSubkonPage();
    }

    function openKontrabonDialog(items, contractId) {
        if (!items || items.length === 0) {
            showErrorAlert('Pilih minimal 1 termin terlebih dahulu.');
            return;
        }
        if (typeof Swal === 'undefined') {
            showErrorAlert('Komponen dialog SweetAlert2 tidak tersedia.');
            return;
        }

        var defaultJt = todayIso();
        Swal.fire({
            title: items.length > 1 ? 'Catat Kontrabon (' + items.length + ' Termin)' : 'Catat Kontrabon / Jatuh Tempo',
            customClass: { popup: 'cos-swal-popup' },
            html:
                buildSwalTerminSummary(items) +
                '<div class="cos-swal-form">' +
                    '<div class="cos-swal-field">' +
                        '<label for="cos-swal-tgl-jt">Tanggal Jatuh Tempo <span class="text-danger">*</span></label>' +
                        '<input type="date" id="cos-swal-tgl-jt" class="form-control" value="' + escapeHtml(defaultJt) + '" required>' +
                    '</div>' +
                    '<div class="cos-swal-field">' +
                        '<label for="cos-swal-keterangan">Catatan (Opsional)</label>' +
                        '<input type="text" id="cos-swal-keterangan" class="form-control" placeholder="Nomor berkas / catatan kontrabon...">' +
                    '</div>' +
                '</div>',
            showCancelButton: true,
            confirmButtonText: 'Simpan Kontrabon',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#2057a3',
            focusConfirm: false,
            showLoaderOnConfirm: true,
            allowOutsideClick: function () { return !Swal.isLoading(); },
            allowEscapeKey: function () { return !Swal.isLoading(); },
            preConfirm: function () {
                var tgl = String($('#cos-swal-tgl-jt').val() || '').trim();
                var ket = String($('#cos-swal-keterangan').val() || '').trim();
                if (!tgl) {
                    Swal.showValidationMessage('Tanggal Jatuh Tempo wajib diisi.');
                    return false;
                }
                return executeWorkflowAjax(
                    urls.kontrabon || (base_url + 'api/keuangan/cashout-subkon/kontrabon'),
                    {
                        id_details: items.map(function (it) { return Number(it.id_cashout_subkon_detail); }),
                        tanggal_jatuh_tempo: tgl,
                        keterangan: ket
                    },
                    'Gagal mencatat kontrabon.'
                );
            }
        }).then(function (result) {
            if (!result.isConfirmed || !result.value) return;
            handleWorkflowSuccess(result.value, contractId, 'Kontrabon berhasil dicatat.');
        });
    }

    function openSppDialog(items, contractId) {
        if (!items || items.length === 0) {
            showErrorAlert('Pilih minimal 1 termin terlebih dahulu.');
            return;
        }
        if (typeof Swal === 'undefined') {
            showErrorAlert('Komponen dialog SweetAlert2 tidak tersedia.');
            return;
        }

        var defaultTgl = todayIso();
        Swal.fire({
            title: items.length > 1 ? 'Ajukan SPP (' + items.length + ' Termin)' : 'Ajukan SPP',
            customClass: { popup: 'cos-swal-popup' },
            html:
                buildSwalTerminSummary(items) +
                '<div class="cos-swal-form">' +
                    '<div class="cos-swal-field">' +
                        '<label for="cos-swal-spp-no">No. SPP <span class="text-danger">*</span></label>' +
                        '<input type="text" id="cos-swal-spp-no" class="form-control" placeholder="Contoh: SPP/2026/001" required>' +
                    '</div>' +
                    '<div class="cos-swal-field">' +
                        '<label for="cos-swal-spp-tgl">Tanggal SPP <span class="text-danger">*</span></label>' +
                        '<input type="date" id="cos-swal-spp-tgl" class="form-control" value="' + escapeHtml(defaultTgl) + '" required>' +
                    '</div>' +
                '</div>',
            showCancelButton: true,
            confirmButtonText: 'Ajukan SPP',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#2057a3',
            focusConfirm: false,
            showLoaderOnConfirm: true,
            allowOutsideClick: function () { return !Swal.isLoading(); },
            allowEscapeKey: function () { return !Swal.isLoading(); },
            didOpen: function () {
                $('#cos-swal-spp-no').trigger('focus');
            },
            preConfirm: function () {
                var sppNo = String($('#cos-swal-spp-no').val() || '').trim();
                var sppTgl = String($('#cos-swal-spp-tgl').val() || '').trim();
                if (!sppNo) {
                    Swal.showValidationMessage('No. SPP wajib diisi.');
                    return false;
                }
                if (!sppTgl) {
                    Swal.showValidationMessage('Tanggal SPP wajib diisi.');
                    return false;
                }
                return executeWorkflowAjax(
                    urls.ajukanSpp || (base_url + 'api/keuangan/cashout-subkon/ajukan-spp'),
                    {
                        id_details: items.map(function (it) { return Number(it.id_cashout_subkon_detail); }),
                        spp_no: sppNo,
                        spp_tgl: sppTgl
                    },
                    'Gagal mengajukan SPP.'
                );
            }
        }).then(function (result) {
            if (!result.isConfirmed || !result.value) return;
            handleWorkflowSuccess(result.value, contractId, 'Pengajuan SPP berhasil disimpan.');
        });
    }

    function openDireksiDialog(items, contractId) {
        if (!items || items.length === 0) {
            showErrorAlert('Pilih minimal 1 termin terlebih dahulu.');
            return;
        }
        if (typeof Swal === 'undefined') {
            showErrorAlert('Komponen dialog SweetAlert2 tidak tersedia.');
            return;
        }

        // Zero re-typing: show existing SPP info read-only
        var sppSummaries = [];
        items.forEach(function (it) {
            var label = (it.spp_no ? it.spp_no : '-') + (it.spp_tgl ? ' (' + formatDate(it.spp_tgl) + ')' : '');
            if (sppSummaries.indexOf(label) === -1) {
                sppSummaries.push(label);
            }
        });

        var defaultTgl = todayIso();
        Swal.fire({
            title: items.length > 1 ? 'Ajukan ke Direksi (' + items.length + ' Termin)' : 'Ajukan ke Direksi',
            customClass: { popup: 'cos-swal-popup' },
            html:
                buildSwalTerminSummary(items) +
                '<div class="cos-swal-form">' +
                    '<div class="cos-swal-field">' +
                        '<label>Referensi SPP Tersimpan (Otomatis Dipertahankan)</label>' +
                        '<div class="cos-swal-readonly-box">' + escapeHtml(sppSummaries.join(', ')) + '</div>' +
                    '</div>' +
                    '<div class="cos-swal-field">' +
                        '<label for="cos-swal-direksi-tgl">Tanggal Pengajuan Direksi <span class="text-danger">*</span></label>' +
                        '<input type="date" id="cos-swal-direksi-tgl" class="form-control" value="' + escapeHtml(defaultTgl) + '" required>' +
                    '</div>' +
                    '<div class="cos-swal-field">' +
                        '<label for="cos-swal-rencana-tgl">Tanggal Rencana Cair (Opsional)</label>' +
                        '<input type="date" id="cos-swal-rencana-tgl" class="form-control">' +
                    '</div>' +
                '</div>',
            showCancelButton: true,
            confirmButtonText: 'Ajukan ke Direksi',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#2057a3',
            focusConfirm: false,
            showLoaderOnConfirm: true,
            allowOutsideClick: function () { return !Swal.isLoading(); },
            allowEscapeKey: function () { return !Swal.isLoading(); },
            preConfirm: function () {
                var pengajuanTgl = String($('#cos-swal-direksi-tgl').val() || '').trim();
                var rencanaTgl = String($('#cos-swal-rencana-tgl').val() || '').trim();
                if (!pengajuanTgl) {
                    Swal.showValidationMessage('Tanggal Pengajuan Direksi wajib diisi.');
                    return false;
                }
                return executeWorkflowAjax(
                    urls.ajukanDireksi || (base_url + 'api/keuangan/cashout-subkon/ajukan-direksi'),
                    {
                        id_details: items.map(function (it) { return Number(it.id_cashout_subkon_detail); }),
                        pengajuan_cair_tgl: pengajuanTgl,
                        tgl_rencana_cair: rencanaTgl
                    },
                    'Gagal mengajukan ke Direksi.'
                );
            }
        }).then(function (result) {
            if (!result.isConfirmed || !result.value) return;
            handleWorkflowSuccess(result.value, contractId, 'Pengajuan ke Direksi berhasil disimpan.');
        });
    }

    function openRevertDialog(item, contractId) {
        if (!item) {
            showErrorAlert('Data termin tidak ditemukan.');
            return;
        }
        if (typeof Swal === 'undefined') {
            showErrorAlert('Komponen dialog SweetAlert2 tidak tersedia.');
            return;
        }

        var st = Number(item.status || 0);
        var transitionMap = {
            1: 'Kontrabon / Jatuh Tempo &rarr; SPK Terbit',
            2: 'SPP Diajukan &rarr; Kontrabon / Jatuh Tempo',
            3: 'Diajukan ke Direksi &rarr; SPP Diajukan'
        };
        var desc = transitionMap[st] || '1 langkah sebelumnya';

        Swal.fire({
            title: 'Kembalikan Status Termin?',
            icon: 'warning',
            customClass: { popup: 'cos-swal-popup' },
            html:
                '<div class="cos-swal-summary">' +
                    '<div><strong>' + escapeHtml(item.berita_acara || ('Termin #' + item.id_cashout_subkon_detail)) + '</strong> (' + formatMoney(item.nominal) + ')</div>' +
                    '<div class="mt-25">Perubahan: ' + desc + '</div>' +
                '</div>' +
                '<div class="cos-swal-form">' +
                    '<div class="cos-swal-field">' +
                        '<label for="cos-swal-revert-alasan">Alasan Pengembalian (Opsional)</label>' +
                        '<input type="text" id="cos-swal-revert-alasan" class="form-control" placeholder="Contoh: Revisi nomor SPP / jadwal jatuh tempo...">' +
                    '</div>' +
                '</div>',
            showCancelButton: true,
            confirmButtonText: 'Ya, Kembalikan',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#d97706',
            focusConfirm: false,
            showLoaderOnConfirm: true,
            allowOutsideClick: function () { return !Swal.isLoading(); },
            allowEscapeKey: function () { return !Swal.isLoading(); },
            preConfirm: function () {
                var alasan = String($('#cos-swal-revert-alasan').val() || '').trim();
                return executeWorkflowAjax(
                    urls.revertStatus || (base_url + 'api/keuangan/cashout-subkon/revert-status'),
                    {
                        id_details: [Number(item.id_cashout_subkon_detail)],
                        alasan: alasan
                    },
                    'Gagal mengembalikan status termin.'
                );
            }
        }).then(function (result) {
            if (!result.isConfirmed || !result.value) return;
            handleWorkflowSuccess(result.value, contractId, 'Status termin berhasil dikembalikan.');
        });
    }

    function openFallbackCloseDialog(rowData) {
        if (!rowData) {
            showErrorAlert('Data kontrak tidak ditemukan.');
            return;
        }
        if (typeof Swal === 'undefined') {
            showErrorAlert('Komponen dialog SweetAlert2 tidak tersedia.');
            return;
        }

        var contractId = Number(rowData.id_cashout_subkon);
        Swal.fire({
            title: 'Hentikan / Void Kontrak SPK?',
            icon: 'warning',
            customClass: { popup: 'cos-swal-popup' },
            html:
                '<div class="cos-swal-summary">' +
                    '<div><strong>SPK ' + escapeHtml(rowData.nomor_surat || '-') + '</strong> &mdash; ' + escapeHtml(rowData.nama_subkon || '-') + '</div>' +
                    '<div class="mt-25">Termin yang belum cair akan di-void dan kavling akan dilepas agar dapat dibuatkan SPK baru.</div>' +
                '</div>' +
                '<div class="cos-swal-form">' +
                    '<div class="cos-swal-field">' +
                        '<label for="cos-swal-close-alasan">Alasan Penghentian / Void <span class="text-danger">*</span></label>' +
                        '<textarea id="cos-swal-close-alasan" class="form-control" rows="3" placeholder="Tuliskan alasan penghentian kontrak (minimal 5 karakter)..."></textarea>' +
                    '</div>' +
                '</div>',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hentikan Kontrak',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc2626',
            focusConfirm: false,
            showLoaderOnConfirm: true,
            allowOutsideClick: function () { return !Swal.isLoading(); },
            allowEscapeKey: function () { return !Swal.isLoading(); },
            preConfirm: function () {
                var alasan = String($('#cos-swal-close-alasan').val() || '').trim();
                if (alasan.length < 5) {
                    Swal.showValidationMessage('Alasan penghentian wajib diisi minimal 5 karakter.');
                    return false;
                }
                return executeWorkflowAjax(
                    urls.closeContract || (base_url + 'api/keuangan/cashout-subkon/close'),
                    {
                        id_cashout_subkon: contractId,
                        alasan: alasan
                    },
                    'Gagal menghentikan / void kontrak.'
                );
            }
        }).then(function (result) {
            if (!result.isConfirmed || !result.value) return;
            handleWorkflowSuccess(result.value, contractId, 'Kontrak SPK berhasil ditutup.');
        });
    }

    function triggerCloseOrReplace(rowData, mode) {
        if (!rowData) return;

        if (typeof window.openSubkonCloseReplaceModal === 'function') {
            window.openSubkonCloseReplaceModal(rowData, mode);
            return;
        }

        if (mode === 'close') {
            openFallbackCloseDialog(rowData);
            return;
        }

        Swal.fire({
            icon: 'info',
            title: 'Modal Ganti Subkon Belum Tersedia',
            text: 'Form penggantian subkon belum dimuat pada halaman ini. Silakan gunakan Detail / SPK atau muat ulang halaman.'
        });
    }

    function loadTerminChild(tr, row, $button, contractId, forceFresh) {
        if (!contractId) {
            row.child(renderChildMessage('ID kontrak cashout subkon tidak valid.', true)).show();
            return;
        }

        tr.addClass('shown');
        pageState.expandedContracts[contractId] = true;
        if ($button && $button.length) {
            $button.attr('aria-expanded', 'true').find('i').removeClass('fa-plus').addClass('fa-minus');
        }

        if (!forceFresh && Array.isArray(pageState.terminCache[contractId])) {
            row.child(renderTerminChildHtml(contractId, pageState.terminCache[contractId])).show();
            updateBatchToolbar(contractId);
            return;
        }

        row.child(renderChildMessage('Memuat rincian termin pembayaran...', false)).show();
        if ($button && $button.length) {
            $button.prop('disabled', true);
        }

        $.ajax({
            url: urls.detailList || (base_url + 'cashout/subkon/detail-list?format=raw'),
            type: 'POST',
            dataType: 'json',
            headers: csrfHeaders(),
            data: buildPostPayload({ id_cashout_subkon: contractId })
        }).done(function (res) {
            syncCsrfToken(res);
            var ok = Boolean(res && (res.success === true || res.status === 'success'));
            if (!ok) {
                if (tr.hasClass('shown')) {
                    row.child(renderChildMessage((res && (res.messages || res.message)) || 'Gagal memuat termin pembayaran.', true)).show();
                }
                return;
            }

            var list = Array.isArray(res.data) ? res.data : [];
            pageState.terminCache[contractId] = list;
            if (tr.hasClass('shown')) {
                row.child(renderTerminChildHtml(contractId, list)).show();
                updateBatchToolbar(contractId);
            }
        }).fail(function (xhr) {
            if (tr.hasClass('shown')) {
                row.child(renderChildMessage(extractErrorMessage(xhr, 'Gagal memuat termin pembayaran.'), true)).show();
            }
        }).always(function () {
            if ($button && $button.length) {
                $button.prop('disabled', false);
            }
        });
    }

    function findTerminItem(contractId, detailId) {
        var list = pageState.terminCache[contractId] || [];
        for (var i = 0; i < list.length; i++) {
            if (Number(list[i].id_cashout_subkon_detail) === Number(detailId)) {
                return list[i];
            }
        }
        return null;
    }

    function initDataTable() {
        pageState.table = $('#cashout-subkon-table').DataTable({
            processing: true,
            serverSide: true,
            lengthChange: true,
            searching: true,
            ordering: false,
            paging: true,
            autoWidth: false,
            language: {
                processing: 'Memuat data SPK Subkon...',
                search: 'Cari:',
                searchPlaceholder: 'No SPK, subkon, proyek, kavling...',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ kontrak',
                infoEmpty: 'Belum ada kontrak SPK subkon',
                infoFiltered: '(disaring dari _MAX_ total kontrak)',
                zeroRecords: 'Tidak ada kontrak SPK subkon yang sesuai filter',
                paginate: {
                    first: 'Awal',
                    last: 'Akhir',
                    next: 'Berikutnya',
                    previous: 'Sebelumnya'
                }
            },
            ajax: function (dtData, callback) {
                showBannerError('');
                var payload = buildPostPayload({
                    draw: dtData.draw,
                    start: dtData.start,
                    length: dtData.length,
                    'search[value]': dtData.search ? dtData.search.value : '',
                    id_proyek: resolveActiveProyekId() || '',
                    status: pageState.contractStatusFilter,
                    queue_filter: pageState.queueFilter
                });

                $.ajax({
                    url: urls.list || (base_url + 'cashout/subkon/list?format=raw'),
                    type: 'POST',
                    dataType: 'json',
                    headers: csrfHeaders(),
                    data: payload
                }).done(function (res) {
                    syncCsrfToken(res);
                    if (!res || res.success === false) {
                        showBannerError((res && (res.messages || res.message)) || 'Gagal memuat daftar Cashout Subkon.');
                        callback({ draw: dtData.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
                        return;
                    }

                    var raw = res.data || {};
                    var items = Array.isArray(raw.items) ? raw.items : (Array.isArray(res.data) ? res.data : []);
                    var meta = raw.meta || {};

                    pageState.rowMap = {};
                    items.forEach(function (item) {
                        if (item && item.id_cashout_subkon) {
                            pageState.rowMap[Number(item.id_cashout_subkon)] = item;
                        }
                    });

                    var filtered = Number(meta.recordsFiltered != null ? meta.recordsFiltered : (res.recordsFiltered != null ? res.recordsFiltered : items.length));
                    var total = Number(meta.recordsTotal != null ? meta.recordsTotal : (res.recordsTotal != null ? res.recordsTotal : filtered));
                    $('#cos-result-meta').text(filtered + ' kontrak ditemukan');

                    callback({
                        draw: Number(meta.draw || res.draw || dtData.draw),
                        recordsTotal: total,
                        recordsFiltered: filtered,
                        data: items
                    });
                }).fail(function (xhr) {
                    showBannerError(extractErrorMessage(xhr, 'Gagal memuat daftar Cashout Subkon.'));
                    callback({ draw: dtData.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
                });
            },
            columns: [
                {
                    data: null,
                    className: 'text-center',
                    width: '42px',
                    render: function (data, type, row) {
                        var id = Number(row.id_cashout_subkon || 0);
                        var isExpanded = Boolean(pageState.expandedContracts[id]);
                        return (
                            '<button type="button" class="cos-toggle-btn btn-cashout-subkon-detail" data-id-cashout-subkon="' + id + '" aria-expanded="' + (isExpanded ? 'true' : 'false') + '" title="Lihat rincian termin">' +
                                '<i class="fas ' + (isExpanded ? 'fa-minus' : 'fa-plus') + '"></i>' +
                            '</button>'
                        );
                    }
                },
                {
                    data: 'nomor_surat',
                    render: function (data, type, row) {
                        return renderSpkCell(row);
                    }
                },
                {
                    data: 'nama_subkon',
                    render: function (data, type, row) {
                        return renderSubkonKavlingCell(row);
                    }
                },
                {
                    data: 'total_nominal',
                    render: function (data, type, row) {
                        return renderValueSummaryCell(row);
                    }
                },
                {
                    data: 'status',
                    render: function (data, type, row) {
                        return renderContractStatusCell(row);
                    }
                },
                {
                    data: null,
                    render: function (data, type, row) {
                        return renderContractActionCell(row);
                    }
                }
            ],
            drawCallback: function () {
                var api = this.api();
                api.rows({ page: 'current' }).every(function () {
                    var row = this;
                    var rowData = row.data();
                    if (!rowData || !rowData.id_cashout_subkon) {
                        return;
                    }
                    var id = Number(rowData.id_cashout_subkon);
                    if (pageState.expandedContracts[id]) {
                        var $tr = $(row.node());
                        var $btn = $tr.find('.btn-cashout-subkon-detail');
                        loadTerminChild($tr, row, $btn, id, false);
                    }
                });
            }
        });

        // Debounced / enter search on DataTable search box
        var searchTimer = null;
        $('#cashout-subkon-table_filter input')
            .off()
            .on('keyup', function (e) {
                var val = this.value;
                if (e.key === 'Enter') {
                    clearTimeout(searchTimer);
                    pageState.table.search(val).draw();
                    return;
                }
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () {
                    pageState.table.search(val).draw();
                }, 350);
            });
    }

    function handleOpenKavlingQueryParam() {
        if (pageState.openKavlingHandled) {
            return;
        }
        pageState.openKavlingHandled = true;

        var params = new URLSearchParams(window.location.search || '');
        var openKavling = String(params.get('open_kavling') || '').trim();
        var openDetail = String(params.get('id_cashout_subkon_detail') || '').trim();
        if (!openKavling || !/^\d+$/.test(openKavling)) {
            return;
        }

        if (typeof window.openCOSubkon === 'function') {
            syncLegacyProyekContext();
            var opts = {
                id_kavlings: [openKavling],
                id_proyek: resolveActiveProyekId() || ''
            };
            if (openDetail && /^\d+$/.test(openDetail)) {
                opts.id_cashout_subkon_detail = Number(openDetail);
            }
            window.openCOSubkon(opts);

            if (window.history && typeof window.history.replaceState === 'function') {
                params.delete('open_kavling');
                params.delete('id_cashout_subkon_detail');
                var nextQuery = params.toString();
                var cleanUrl = window.location.pathname + (nextQuery ? '?' + nextQuery : '') + window.location.hash;
                window.history.replaceState({}, document.title, cleanUrl);
            }
        }
    }

    window.reloadCashoutSubkonPage = function (options) {
        pageState.terminCache = {};
        pageState.selectedTermins = {};
        var onComplete = options && typeof options.onComplete === 'function' ? options.onComplete : null;
        var pending = 1 + (pageState.table ? 1 : 0);
        var finishPart = function () {
            pending--;
            if (pending <= 0 && onComplete) {
                onComplete();
                onComplete = null;
            }
        };
        refreshMeta().always(finishPart);
        if (pageState.table) {
            var resetPaging = Boolean(options && options.resetPaging);
            pageState.table.ajax.reload(finishPart, resetPaging);
        }
    };

    $(function () {
        if ($.fn.select2) {
            $('#filter-status').select2({
                minimumResultsForSearch: Infinity,
                width: '100%'
            });
        }

        // Action Queue Pill clicks
        $(document).on('click', '.cos-queue-pill', function () {
            var nextQueue = String($(this).attr('data-queue') || '');
            pageState.queueFilter = nextQueue;

            if (nextQueue !== '') {
                pageState.contractStatusFilter = '0';
                $('#filter-status').val('0').trigger('change.select2');
            }

            updateQueuePillUI();
            renderActiveFilterBar();
            if (pageState.table) {
                pageState.table.ajax.reload();
            }
        });

        // Contract status filter change
        $('#filter-status').on('change', function () {
            var nextStatus = String($(this).val() || '');
            pageState.contractStatusFilter = nextStatus;
            if (nextStatus !== '0' && pageState.queueFilter !== '') {
                pageState.queueFilter = '';
                updateQueuePillUI();
            }
            renderActiveFilterBar();
            if (pageState.table) {
                pageState.table.ajax.reload();
            }
        });

        // Active filter chips clear
        $(document).on('click', '.cos-filter-chip-clear', function () {
            var target = String($(this).attr('data-clear') || '');
            if (target === 'queue') {
                pageState.queueFilter = '';
                updateQueuePillUI();
            } else if (target === 'status') {
                pageState.contractStatusFilter = '';
                pageState.queueFilter = '';
                $('#filter-status').val('').trigger('change.select2');
                updateQueuePillUI();
            }
            renderActiveFilterBar();
            if (pageState.table) {
                pageState.table.ajax.reload();
            }
        });

        $(document).on('click', '#cos-btn-clear-all-filters', function () {
            pageState.queueFilter = '';
            pageState.contractStatusFilter = '';
            $('#filter-status').val('').trigger('change.select2');
            updateQueuePillUI();
            renderActiveFilterBar();
            if (pageState.table) {
                pageState.table.ajax.reload();
            }
        });

        // Refresh button
        $('#btn-refresh-cashout-subkon').on('click', function () {
            var $btn = $(this);
            if ($btn.data('cosIsBusy')) {
                return;
            }
            setButtonBusy($btn, true, 'Memuat...');
            window.reloadCashoutSubkonPage({
                onComplete: function () {
                    setButtonBusy($btn, false);
                }
            });
        });

        // Add SPK button
        $('#btn-add-cashout-subkon').on('click', function () {
            syncLegacyProyekContext();
            if (!window.dt_proyek.id_proyek) {
                showErrorAlert('Pilih proyek aktif terlebih dahulu sebelum membuat SPK Subkon.', 'Proyek Belum Dipilih');
                return;
            }
            if (typeof window.openCashoutSubkonCreate === 'function') {
                window.openCashoutSubkonCreate();
            } else {
                showErrorAlert('Form tambah SPK belum tersedia. Silakan muat ulang halaman.');
            }
        });

        // Detail / SPK modal button
        $(document).on('click', '.btn-edit-cashout-subkon', function () {
            var id = Number($(this).attr('data-id') || 0);
            var rowData = pageState.rowMap[id];
            if (!rowData) {
                showErrorAlert('Data kontrak tidak ditemukan. Silakan muat ulang tabel.');
                return;
            }
            syncLegacyProyekContext(rowData.id_proyek);
            if (typeof window.openCOSubkon === 'function') {
                window.openCOSubkon({
                    id_cashout_subkon: rowData.id_cashout_subkon,
                    id_proyek: rowData.id_proyek || window.dt_proyek.id_proyek || '',
                    id_kavlings: rowData.id_kavlings || [],
                    selected_kavlings: rowData.selected_kavlings || []
                });
            } else {
                showErrorAlert('Form detail SPK belum tersedia. Silakan muat ulang halaman.');
            }
        });

        // Ganti Subkon button
        $(document).on('click', '.btn-replace-subkon', function () {
            var id = Number($(this).attr('data-id') || 0);
            var rowData = pageState.rowMap[id];
            if (!rowData) {
                showErrorAlert('Data kontrak tidak ditemukan. Silakan muat ulang tabel.');
                return;
            }
            triggerCloseOrReplace(rowData, 'replace');
        });

        // Hentikan / Void button
        $(document).on('click', '.btn-close-subkon', function () {
            var id = Number($(this).attr('data-id') || 0);
            var rowData = pageState.rowMap[id];
            if (!rowData) {
                showErrorAlert('Data kontrak tidak ditemukan. Silakan muat ulang tabel.');
                return;
            }
            triggerCloseOrReplace(rowData, 'close');
        });

        // Expand / Collapse Child Row Termin
        $('#cashout-subkon-table tbody').on('click', '.btn-cashout-subkon-detail', function () {
            var $button = $(this);
            var $tr = $button.closest('tr');
            var row = pageState.table.row($tr);
            var contractId = Number($button.attr('data-id-cashout-subkon') || 0);

            if (row.child.isShown()) {
                row.child.hide();
                $tr.removeClass('shown');
                delete pageState.expandedContracts[contractId];
                delete pageState.selectedTermins[contractId];
                $button.attr('aria-expanded', 'false').find('i').removeClass('fa-minus').addClass('fa-plus');
                return;
            }

            loadTerminChild($tr, row, $button, contractId, false);
        });

        // Individual termin checkbox
        $('#cashout-subkon-table tbody').on('change', '.cos-termin-check', function () {
            var $cb = $(this);
            var contractId = Number($cb.attr('data-contract-id') || 0);
            var detailId = Number($cb.attr('data-detail-id') || 0);
            var item = findTerminItem(contractId, detailId);
            if (!item) return;

            pageState.selectedTermins[contractId] = pageState.selectedTermins[contractId] || {};
            if ($cb.is(':checked')) {
                pageState.selectedTermins[contractId][detailId] = item;
                $cb.closest('tr').addClass('cos-termin-row--selected');
            } else {
                delete pageState.selectedTermins[contractId][detailId];
                $cb.closest('tr').removeClass('cos-termin-row--selected');
            }
            updateBatchToolbar(contractId);
        });

        // Select-all termin checkbox inside a contract child table
        $('#cashout-subkon-table tbody').on('change', '.cos-termin-select-all', function () {
            var $all = $(this);
            var contractId = Number($all.attr('data-contract-id') || 0);
            var checked = $all.is(':checked');
            var $wrap = $('[data-child-contract-id="' + contractId + '"]');

            pageState.selectedTermins[contractId] = {};
            $wrap.find('.cos-termin-check').each(function () {
                var $cb = $(this);
                var detailId = Number($cb.attr('data-detail-id') || 0);
                var item = findTerminItem(contractId, detailId);
                $cb.prop('checked', checked);
                $cb.closest('tr').toggleClass('cos-termin-row--selected', checked);
                if (checked && item) {
                    pageState.selectedTermins[contractId][detailId] = item;
                }
            });
            updateBatchToolbar(contractId);
        });

        // Batch clear selection
        $('#cashout-subkon-table tbody').on('click', '.btn-batch-clear', function () {
            var contractId = Number($(this).attr('data-contract-id') || 0);
            var $wrap = $('[data-child-contract-id="' + contractId + '"]');
            delete pageState.selectedTermins[contractId];
            $wrap.find('.cos-termin-check, .cos-termin-select-all').prop('checked', false).prop('indeterminate', false);
            $wrap.find('tr.cos-termin-row--selected').removeClass('cos-termin-row--selected');
            updateBatchToolbar(contractId);
        });

        // Batch action button
        $('#cashout-subkon-table tbody').on('click', '.btn-batch-action', function () {
            var $btn = $(this);
            var contractId = Number($btn.attr('data-contract-id') || 0);
            var action = String($btn.attr('data-action') || '');
            var selectedMap = pageState.selectedTermins[contractId] || {};
            var items = Object.keys(selectedMap).map(function (k) { return selectedMap[k]; });
            if (items.length === 0) {
                showErrorAlert('Pilih minimal 1 termin terlebih dahulu.');
                return;
            }

            if (action === 'kontrabon') {
                openKontrabonDialog(items, contractId);
            } else if (action === 'spp') {
                openSppDialog(items, contractId);
            } else if (action === 'direksi') {
                openDireksiDialog(items, contractId);
            } else if (action === 'cairkan') {
                if ($btn.data('cosIsBusy')) {
                    return;
                }
                setButtonBusy($btn, true, 'Membuka Cashout...');
                var parentRow = pageState.rowMap[contractId] || {};
                window.location.href = buildCashoutPrefillUrl(items, parentRow.id_proyek);
            }
        });

        // Single-row Cairkan button (navigation loading state)
        $('#cashout-subkon-table tbody').on('click', '.btn-termin-cairkan', function (e) {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (e.which && e.which !== 1)) {
                return;
            }
            var $btn = $(this);
            if ($btn.data('cosIsBusy')) {
                e.preventDefault();
                return;
            }
            var href = $btn.attr('href');
            if (!href || href === '#') {
                e.preventDefault();
                showErrorAlert('URL pencairan Cashout tidak tersedia.');
                return;
            }
            setButtonBusy($btn, true, 'Membuka Cashout...');
        });

        // Restore busy state if returning via browser bfcache
        $(window).on('pageshow', function () {
            $('#cashout-subkon-table .btn-termin-cairkan, #cashout-subkon-table .btn-batch-action[data-action="cairkan"]').each(function () {
                setButtonBusy($(this), false);
            });
        });

        // Single-row inline termin actions
        $('#cashout-subkon-table tbody').on('click', '.btn-termin-kontrabon', function () {
            var contractId = Number($(this).attr('data-contract-id') || 0);
            var detailId = Number($(this).attr('data-detail-id') || 0);
            var item = findTerminItem(contractId, detailId);
            if (!item) {
                showErrorAlert('Data termin tidak ditemukan. Silakan muat ulang tabel.');
                return;
            }
            openKontrabonDialog([item], contractId);
        });

        $('#cashout-subkon-table tbody').on('click', '.btn-termin-spp', function () {
            var contractId = Number($(this).attr('data-contract-id') || 0);
            var detailId = Number($(this).attr('data-detail-id') || 0);
            var item = findTerminItem(contractId, detailId);
            if (!item) {
                showErrorAlert('Data termin tidak ditemukan. Silakan muat ulang tabel.');
                return;
            }
            openSppDialog([item], contractId);
        });

        $('#cashout-subkon-table tbody').on('click', '.btn-termin-direksi', function () {
            var contractId = Number($(this).attr('data-contract-id') || 0);
            var detailId = Number($(this).attr('data-detail-id') || 0);
            var item = findTerminItem(contractId, detailId);
            if (!item) {
                showErrorAlert('Data termin tidak ditemukan. Silakan muat ulang tabel.');
                return;
            }
            openDireksiDialog([item], contractId);
        });

        $('#cashout-subkon-table tbody').on('click', '.btn-termin-revert', function () {
            var contractId = Number($(this).attr('data-contract-id') || 0);
            var detailId = Number($(this).attr('data-detail-id') || 0);
            var item = findTerminItem(contractId, detailId);
            if (!item) {
                showErrorAlert('Data termin tidak ditemukan. Silakan muat ulang tabel.');
                return;
            }
            openRevertDialog(item, contractId);
        });

        // Sync automatically when legacy SPK modal saves or mutates cashout/subkon/*
        $(document).ajaxSuccess(function (event, xhr, settings) {
            if (!settings || !settings.url) {
                return;
            }
            var reqUrl = String(settings.url);
            if (!reqUrl.includes('cashout/subkon/')) {
                return;
            }
            if (
                reqUrl.includes('/list') ||
                reqUrl.includes('/ambil') ||
                reqUrl.includes('/history') ||
                reqUrl.includes('/detail-list')
            ) {
                return;
            }
            window.reloadCashoutSubkonPage();
        });

        // Load metadata first so permissions & queue counters are accurate on first DataTable render
        refreshMeta().always(function () {
            updateQueuePillUI();
            renderActiveFilterBar();
            initDataTable();
            handleOpenKavlingQueryParam();
        });
    });
})(jQuery);

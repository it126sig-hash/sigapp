/**
 * Modul Siteplan: Tandai Kavling Selesai (Backfill) Single & Batch
 */
(function (window, document, $) {
    'use strict';

    const $modal = $('#modal-backfill-selesai');
    if (!$modal.length) {
        return;
    }

    const state = {
        selectedKavlings: [],
        activeMkdtKavlings: [],
        isSubmitting: false
    };

    function apiUrl(path) {
        const base = typeof base_url !== 'undefined' ? String(base_url || '') : '';
        return base.replace(/\/+$/, '') + '/' + String(path || '').replace(/^\/+/, '');
    }

    const BACKFILL_ENDPOINT = apiUrl('api/siteplan/kavling/backfill-selesai');

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[ch];
        });
    }

    function getProyekId() {
        const fromInput = parseInt($('#bf-id-proyek').val() || '0', 10);
        if (fromInput > 0) return fromInput;
        if (typeof dt_proyek !== 'undefined' && dt_proyek && dt_proyek.id_proyek) {
            return parseInt(dt_proyek.id_proyek, 10) || 0;
        }
        return 0;
    }

    function getProyekName() {
        if (typeof dt_proyek !== 'undefined' && dt_proyek && dt_proyek.nama_proyek) {
            return String(dt_proyek.nama_proyek);
        }
        return '-';
    }

    function updateCsrf(token) {
        if (!token) return;
        if (typeof csrfHash !== 'undefined') {
            csrfHash = token;
        }
        if (typeof csrfName !== 'undefined' && csrfName) {
            $('input[name="' + csrfName + '"]').val(token);
        }
    }

    function extractErrorMessage(xhr, fallback) {
        const json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
        if (json) {
            updateCsrf(json.token);
            if (typeof json.messages === 'string' && json.messages.trim() !== '') {
                return json.messages.trim();
            }
            if (json.errors && typeof json.errors === 'object') {
                const errs = Object.values(json.errors).filter(Boolean);
                if (errs.length > 0) {
                    return errs.join(' ');
                }
            }
        }
        return fallback || 'Terjadi kesalahan saat menyimpan status backfill.';
    }

    function parseSelectedFromEditdtt() {
        const rawList = (typeof editdtt !== 'undefined' && Array.isArray(editdtt)) ? editdtt : [];
        const seen = new Set();
        const items = [];

        rawList.forEach(function (sh) {
            if (!sh) return;
            const d = sh.data || {};
            const d2 = sh.data2 || {};
            const rawId = sh.id ? String(sh.id) : '';
            if (d.tipe && d.tipe !== 'kavling') return;
            if (!d.id_kavling && rawId.indexOf('kav') !== 0) return;

            const kavId = parseInt(d.id_kavling || rawId.replace(/^kav/i, ''), 10);
            if (!kavId || seen.has(kavId)) return;
            seen.add(kavId);

            const idMkdt = parseInt(d.id_mkdt || 0, 10) || 0;
            const isBatal = Number(d.is_batal || 0) === 1;
            const statusMkdt = String(d2.status_mkdt || d.status_mkdt || '').trim();
            const statusLower = statusMkdt.toLowerCase();
            const hasActiveMkdt = !isBatal && statusLower !== 'batal' && (
                statusLower === 'booking' || statusLower === 'akad' || idMkdt > 0
            );

            items.push({
                id_kavling: kavId,
                nama_jalan: String(d.nama_jalan || '').trim(),
                no_kavling: String(d.no_kavling || kavId).trim(),
                id_mkdt: idMkdt,
                status_mkdt: statusMkdt,
                nama_konsumen: d.nama_konsumen ? String(d.nama_konsumen).trim() : '',
                has_active_mkdt: hasActiveMkdt,
                is_selesai_backfill: Number(d.is_selesai_backfill || 0) === 1,
                backfill_jenis_akad: d.backfill_jenis_akad ? String(d.backfill_jenis_akad).trim().toLowerCase() : '',
                backfill_tahun: d.backfill_tahun ? String(d.backfill_tahun) : '',
                backfill_catatan: d.backfill_catatan ? String(d.backfill_catatan) : ''
            });
        });

        return items;
    }

    function formatKavlingLabel(item) {
        return (item.nama_jalan ? (item.nama_jalan + ' ') : '') + 'No. ' + item.no_kavling;
    }

    function renderSelectedSummary() {
        const items = state.selectedKavlings;
        const activeList = items.filter(function (it) { return it.has_active_mkdt; });
        state.activeMkdtKavlings = activeList;

        $('#bf-modal-project-badge').text(getProyekName());
        $('#bf-selected-count').html(
            '<i class="fas fa-th-large"></i> ' + items.length + ' Kavling Dipilih'
        );

        const chipsHtml = items.map(function (it) {
            let chipCls = 'bf-kavling-chip';
            let tagHtml = '';

            if (it.has_active_mkdt) {
                chipCls += ' is-active-mkdt';
                const statusText = it.status_mkdt || 'MKDT Aktif';
                tagHtml = '<span class="bf-chip-tag is-mkdt">' + escapeHtml(statusText) + '</span>';
            } else if (it.is_selesai_backfill) {
                chipCls += ' is-backfilled';
                const akadLabel = it.backfill_jenis_akad === 'subsidi'
                    ? 'Subsidi'
                    : (it.backfill_jenis_akad === 'komersil' ? 'Komersil' : 'Backfill');
                const tagCls = it.backfill_jenis_akad === 'komersil' ? 'is-komersil' : 'is-subsidi';
                tagHtml = '<span class="bf-chip-tag ' + tagCls + '">Backfill: ' + escapeHtml(akadLabel) + '</span>';
            }

            return '<span class="' + chipCls + '">'
                + '<span>' + escapeHtml(formatKavlingLabel(it)) + '</span>'
                + tagHtml
                + '</span>';
        }).join('');

        $('#bf-selected-list').html(chipsHtml);

        const $warning = $('#bf-active-mkdt-warning');
        const $warningList = $('#bf-active-mkdt-warning-list');
        if (activeList.length > 0) {
            const listHtml = activeList.map(function (it) {
                const detail = (it.nama_konsumen ? it.nama_konsumen + ' · ' : '') + (it.status_mkdt || 'Transaksi MKDT Aktif');
                return '<li><strong>' + escapeHtml(formatKavlingLabel(it)) + '</strong> (' + escapeHtml(detail) + ')</li>';
            }).join('');
            $warningList.html(listHtml);
            $warning.prop('hidden', false);
        } else {
            $warningList.empty();
            $warning.prop('hidden', true);
        }
    }

    function syncOptionCardSelection() {
        const action = $('input[name="bf_action"]:checked').val() || 'set';
        $('#bf-action-options .bf-option-card').each(function () {
            const $card = $(this);
            const checked = $card.find('input[type="radio"]').is(':checked');
            $card.toggleClass('is-selected', checked);
        });

        $('#bf-jenis-options .bf-option-card').each(function () {
            const $card = $(this);
            const checked = $card.find('input[type="radio"]').is(':checked');
            $card.toggleClass('is-selected', checked);
        });

        const isSet = action === 'set';
        $('#bf-set-fields').prop('hidden', !isSet);

        const $btnSubmit = $('#btn-submit-backfill-selesai');
        if (!state.isSubmitting) {
            if (isSet) {
                $btnSubmit
                    .removeClass('btn-danger')
                    .addClass('btn-primary')
                    .html('<i class="fas fa-save mr-25"></i>Simpan Status Backfill');
            } else {
                $btnSubmit
                    .removeClass('btn-primary')
                    .addClass('btn-danger')
                    .html('<i class="fas fa-undo-alt mr-25"></i>Batalkan Flag Backfill');
            }
        }
    }

    function prefillFormFromSelection() {
        const items = state.selectedKavlings;
        $('#bf-action-set').prop('checked', true);
        $('input[name="bf_jenis_akad"]').prop('checked', false);
        $('#bf-tahun').val('');
        $('#bf-catatan').val('');

        if (items.length > 0 && items.every(function (it) { return it.is_selesai_backfill; })) {
            const firstAkad = items[0].backfill_jenis_akad;
            if (firstAkad && items.every(function (it) { return it.backfill_jenis_akad === firstAkad; })) {
                $('input[name="bf_jenis_akad"][value="' + firstAkad + '"]').prop('checked', true);
            }
            const firstTahun = items[0].backfill_tahun;
            if (firstTahun && items.every(function (it) { return it.backfill_tahun === firstTahun; })) {
                $('#bf-tahun').val(firstTahun);
            }
            const firstCatatan = items[0].backfill_catatan;
            if (firstCatatan && items.every(function (it) { return it.backfill_catatan === firstCatatan; })) {
                $('#bf-catatan').val(firstCatatan);
            }
        }

        syncOptionCardSelection();
    }

    function setSubmitting(submitting) {
        state.isSubmitting = Boolean(submitting);
        const $btn = $('#btn-submit-backfill-selesai');
        $btn.prop('disabled', state.isSubmitting);
        if (state.isSubmitting) {
            $btn.html('<i class="fas fa-spinner fa-spin mr-25"></i>Menyimpan...');
        } else {
            syncOptionCardSelection();
        }
    }

    function submitBackfillForm() {
        if (state.isSubmitting) return;

        const idProyek = getProyekId();
        if (!idProyek) {
            Swal.fire({
                icon: 'error',
                title: 'Proyek Tidak Ditemukan',
                text: 'ID proyek aktif tidak valid.'
            });
            return;
        }

        const kavlingIds = state.selectedKavlings.map(function (it) { return it.id_kavling; });
        if (kavlingIds.length === 0) {
            Swal.fire({
                icon: 'info',
                title: 'Tidak Ada Kavling Dipilih',
                text: 'Silakan pilih minimal 1 kavling.'
            });
            return;
        }

        const action = $('input[name="bf_action"]:checked').val() || 'set';
        const payload = {
            id_proyek: idProyek,
            kavling_ids: kavlingIds,
            action: action
        };

        if (action === 'set') {
            const jenisAkad = $('input[name="bf_jenis_akad"]:checked').val() || '';
            if (jenisAkad !== 'subsidi' && jenisAkad !== 'komersil') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Jenis Akad Wajib Dipilih',
                    text: 'Silakan pilih Akad Subsidi atau Akad Komersil.'
                });
                return;
            }

            const rawTahun = String($('#bf-tahun').val() || '').trim();
            let parsedTahun = null;
            if (rawTahun !== '') {
                const numTahun = Number(rawTahun);
                if (!/^\d{4}$/.test(rawTahun) || !Number.isInteger(numTahun) || numTahun < 1990 || numTahun > 2100) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Tahun Akad Tidak Valid',
                        text: 'Tahun akad harus berupa 4 digit angka antara 1990 hingga 2100.'
                    });
                    return;
                }
                parsedTahun = numTahun;
            }

            const rawCatatan = String($('#bf-catatan').val() || '').trim();
            if (rawCatatan.length > 255) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Catatan Terlalu Panjang',
                    text: 'Catatan backfill maksimal 255 karakter.'
                });
                return;
            }

            payload.jenis_akad = jenisAkad;
            payload.backfill_tahun = parsedTahun;
            payload.backfill_catatan = rawCatatan !== '' ? rawCatatan : null;
        }

        const headers = {};
        if (typeof csrfName !== 'undefined' && typeof csrfHash !== 'undefined' && csrfHash) {
            payload[csrfName] = csrfHash;
            headers['X-CSRF-TOKEN'] = csrfHash;
        }

        setSubmitting(true);

        $.ajax({
            url: BACKFILL_ENDPOINT,
            type: 'POST',
            contentType: 'application/json; charset=utf-8',
            data: JSON.stringify(payload),
            dataType: 'json',
            headers: headers
        }).done(function (res) {
            updateCsrf(res && res.token);
            $modal.modal('hide');

            if (typeof hapus_seleksi === 'function') {
                hapus_seleksi();
            }
            if (typeof load_kavling === 'function') {
                load_kavling();
            }

            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: (res && res.messages) ? res.messages : 'Status backfill kavling berhasil diperbarui.',
                timer: 2200,
                showConfirmButton: false
            });
        }).fail(function (xhr) {
            const message = extractErrorMessage(xhr, 'Gagal menyimpan status backfill kavling.');
            Swal.fire({
                icon: 'error',
                title: 'Gagal Menyimpan',
                text: message
            });
        }).always(function () {
            setSubmitting(false);
        });
    }

    window.open_backfill_selesai = function () {
        const items = parseSelectedFromEditdtt();
        if (items.length === 0) {
            Swal.fire({
                icon: 'info',
                title: 'Pilih Kavling Terlebih Dahulu',
                text: 'Silakan pilih 1 atau lebih kavling di kanvas (gunakan Ctrl+Klik untuk batch), lalu buka menu Tandai Selesai (Backfill).'
            });
            return;
        }

        state.selectedKavlings = items;
        renderSelectedSummary();
        prefillFormFromSelection();
        $modal.modal('show');
    };

    $modal.on('change', 'input[name="bf_action"], input[name="bf_jenis_akad"]', function () {
        syncOptionCardSelection();
    });

    $('#form-backfill-selesai').on('submit', function (e) {
        e.preventDefault();
        submitBackfillForm();
    });

    $('#btn-submit-backfill-selesai').on('click', function () {
        submitBackfillForm();
    });

    $modal.on('hidden.bs.modal', function () {
        state.isSubmitting = false;
        setSubmitting(false);
    });
})(window, document, jQuery);

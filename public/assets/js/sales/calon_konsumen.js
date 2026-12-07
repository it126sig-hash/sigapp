(function ($) {
    'use strict';

    const config = window.CALON_KONSUMEN_CONFIG || {};
    const baseUrl = String(config.baseUrl || (typeof base_url !== 'undefined' ? base_url : '')).replace(/\/+$/, '');
    const meta = config.meta || {};
    const csrfName = config.csrfName || (typeof window.csrfName !== 'undefined' ? window.csrfName : 'csrf_test_name');
    let localCsrfHash = config.csrfHash || (typeof window.csrfHash !== 'undefined' ? window.csrfHash : '');

    // Pastikan helper Select2 Sales mendapat base_url & csrf global yang konsisten
    if (typeof window.base_url !== 'string' || !window.base_url) {
        window.base_url = baseUrl + '/';
    }
    window.csrfName = csrfName;
    if (localCsrfHash) {
        window.csrfHash = localCsrfHash;
    }

    let dataTable = null;
    let currentRows = [];
    let currentDetail = null;
    let currentCatatanPage = 1;
    let searchTimer = null;
    const kavlingCache = {};
    const proyekThumbCache = new Map();

    function apiUrl(path) {
        return baseUrl + '/' + String(path || '').replace(/^\/+/, '');
    }

    function esc(val) {
        return String(val === null || val === undefined ? '' : val).replace(/[&<>"']/g, function (ch) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
            }[ch];
        });
    }

    function currentToken() {
        if (typeof csrfHash !== 'undefined' && csrfHash) {
            return csrfHash;
        }
        return window.csrfHash || localCsrfHash;
    }

    function syncToken(payload) {
        if (payload && payload.token) {
            localCsrfHash = payload.token;
            window.csrfHash = payload.token;
            if (typeof csrfHash !== 'undefined') {
                try {
                    csrfHash = payload.token;
                } catch (_) {}
            }
            $('input[name="' + csrfName + '"]').val(payload.token);
        }
    }

    function extractError(json, xhr, fallback) {
        if (json) {
            syncToken(json);
            if (typeof json.messages === 'string' && json.messages) return json.messages;
            if (json.messages && typeof json.messages === 'object') {
                const vals = Object.values(json.messages).filter(Boolean);
                if (vals.length) return vals.join(' ');
            }
            if (typeof json.message === 'string' && json.message) return json.message;
            if (json.errors && typeof json.errors === 'object') {
                const errs = Object.values(json.errors).filter(Boolean);
                if (errs.length) return errs.join(' ');
            }
        }
        if (xhr && xhr.responseJSON) {
            return extractError(xhr.responseJSON, null, fallback);
        }
        return fallback || 'Terjadi kesalahan saat menghubungi server.';
    }

    async function apiGet(path, params) {
        const u = new URL(apiUrl(path), window.location.origin);
        if (params && typeof params === 'object') {
            Object.entries(params).forEach(([k, v]) => {
                if (v !== undefined && v !== null && v !== '') {
                    u.searchParams.set(k, String(v));
                }
            });
        }
        const res = await fetch(u.toString(), {
            method: 'GET',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const json = await res.json().catch(() => ({}));
        syncToken(json);
        if (!res.ok || json.success === false) {
            throw new Error(extractError(json, null, 'Gagal memuat data dari server.'));
        }
        return json;
    }

    async function apiPost(path, payload) {
        const token = currentToken();
        const fd = new URLSearchParams();
        fd.append(csrfName, token);
        if (payload && typeof payload === 'object') {
            Object.entries(payload).forEach(([k, v]) => {
                if (v !== undefined && v !== null) {
                    fd.append(k, String(v));
                }
            });
        }
        const res = await fetch(apiUrl(path), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token,
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            },
            body: fd.toString(),
        });
        const json = await res.json().catch(() => ({}));
        syncToken(json);
        if (!res.ok || json.success === false) {
            throw new Error(extractError(json, null, 'Permintaan gagal diproses.'));
        }
        return json;
    }

    function showError(msg) {
        Swal.fire({
            icon: 'error',
            title: 'Gagal',
            text: msg || 'Terjadi kesalahan.',
        });
    }

    function showSuccess(msg) {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: msg || 'Data berhasil disimpan.',
            timer: 1600,
            showConfirmButton: false,
        });
    }

    function formatDateTime(val) {
        if (!val) return '-';
        const normalized = String(val).replace(' ', 'T');
        const dt = new Date(normalized);
        if (Number.isNaN(dt.getTime())) return String(val);
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }).format(dt);
    }

    function rowPerm(row, key) {
        const p = (row && row.permissions) || {};
        if (Object.prototype.hasOwnProperty.call(p, key)) {
            return !!p[key];
        }
        return !!(row && row[key]);
    }

    function statusBadgeHtml(status, label) {
        const map = {
            follow_up: { cls: 'ck-badge--follow-up', text: 'Follow Up' },
            confirm: { cls: 'ck-badge--confirm', text: 'Confirm' },
            batal: { cls: 'ck-badge--batal', text: 'Batal' },
        };
        const item = map[status] || { cls: 'ck-badge--tarik-belum', text: label || status || '-' };
        return `<span class="ck-badge ${item.cls}">${esc(label || item.text)}</span>`;
    }

    function sumberBadgeHtml(sumber, label) {
        const isExt = sumber === 'external';
        const cls = isExt ? 'ck-badge--sumber-external' : 'ck-badge--sumber-internal';
        const text = label || (isExt ? 'Sales External' : 'Sales Internal');
        return `<span class="ck-badge ${cls}">${esc(text)}</span>`;
    }

    function tarikBadgeHtml(tarikStatus, label) {
        let cls = 'ck-badge--tarik-belum';
        if (tarikStatus === 'diajukan') cls = 'ck-badge--tarik-diajukan';
        if (tarikStatus === 'ditarik_nup' || tarikStatus === 'ditarik_konsumen') cls = 'ck-badge--tarik-done';
        return `<span class="ck-badge ${cls}">${esc(label || tarikStatus || 'Belum Ditarik')}</span>`;
    }

    function buildTarikUrl(row, target) {
        let url = baseUrl + '/siteplan/view?id_proyek=' + encodeURIComponent(row.id_proyek || '') +
            '&tarik_calon_konsumen=' + encodeURIComponent(row.id || '') +
            '&target=' + encodeURIComponent(target || 'isi_data_konsumen');
        if (row.id_kavling) {
            url += '&id_kavling=' + encodeURIComponent(row.id_kavling);
        }
        return url;
    }

    /* ======================================================================
       PROYEK THUMBNAIL CLIENT-SIDE CACHE
       ====================================================================== */
    function getProyekInitials(namaProyek) {
        const words = String(namaProyek || '').trim().split(/\s+/).filter(Boolean);
        if (!words.length) return 'PR';
        if (words.length === 1) return words[0].slice(0, 2).toUpperCase();
        return (words[0][0] + words[1][0]).toUpperCase();
    }

    function getMetaProjectLogoUrl(idProyek) {
        const pid = Number(idProyek || 0);
        const list = Array.isArray(meta.projects) ? meta.projects : [];
        const found = list.find(p => Number(p.id_proyek) === pid);
        return found ? String(found.logo_thumbnail_url || '') : '';
    }

    function buildThumbFallbackSpan(namaProyek) {
        const initials = getProyekInitials(namaProyek);
        return `<span class="ck-proyek-thumb ck-proyek-thumb--fallback" title="${esc(namaProyek || 'Proyek')}">${esc(initials)}</span>`;
    }

    function applyCachedThumbToDom(idProyek, objectUrl) {
        if (!objectUrl) return;
        $(`[data-ck-proyek-thumb-wrap="${idProyek}"]`).each(function () {
            const $wrap = $(this);
            const nama = $wrap.attr('data-proyek-name') || 'Proyek';
            $wrap.html(
                `<img class="ck-proyek-thumb" src="${esc(objectUrl)}" alt="${esc(nama)}" title="${esc(nama)}" data-ck-proyek-img="${idProyek}">`
            );
        });
    }

    function markThumbFallbackInDom(idProyek) {
        $(`[data-ck-proyek-thumb-wrap="${idProyek}"]`).each(function () {
            const $wrap = $(this);
            const nama = $wrap.attr('data-proyek-name') || 'Proyek';
            $wrap.html(buildThumbFallbackSpan(nama));
        });
    }

    function cacheProyekThumb(idProyek, rawUrl) {
        const pid = Number(idProyek || 0);
        const url = String(rawUrl || '').trim();
        if (pid <= 0 || !url) return null;

        const existing = proyekThumbCache.get(pid);
        if (existing && existing.sourceUrl === url) {
            return existing;
        }

        const entry = {
            sourceUrl: url,
            objectUrl: null,
            status: 'pending',
            promise: null,
        };

        entry.promise = fetch(url, {
            cache: 'force-cache',
            credentials: 'same-origin',
        })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.blob();
            })
            .then(blob => {
                if (!blob || !blob.size) throw new Error('Empty blob');
                entry.objectUrl = URL.createObjectURL(blob);
                entry.status = 'ready';
                applyCachedThumbToDom(pid, entry.objectUrl);
                return entry.objectUrl;
            })
            .catch(() => {
                entry.status = 'error';
                markThumbFallbackInDom(pid);
                return null;
            });

        proyekThumbCache.set(pid, entry);
        return entry;
    }

    function preloadProyekThumbs() {
        const list = Array.isArray(meta.projects) ? meta.projects : [];
        list.forEach(p => {
            if (p && p.id_proyek && p.logo_thumbnail_url) {
                cacheProyekThumb(p.id_proyek, p.logo_thumbnail_url);
            }
        });
    }

    function renderProyekThumbHtml(row) {
        const pid = Number((row && row.id_proyek) || 0);
        const nama = (row && row.nama_proyek) || 'Proyek';
        const rawUrl = (row && row.proyek_logo_url) || getMetaProjectLogoUrl(pid);
        const entry = rawUrl ? cacheProyekThumb(pid, rawUrl) : proyekThumbCache.get(pid);

        let innerHtml = buildThumbFallbackSpan(nama);
        if (entry && entry.status === 'ready' && entry.objectUrl) {
            innerHtml = `<img class="ck-proyek-thumb" src="${esc(entry.objectUrl)}" alt="${esc(nama)}" title="${esc(nama)}" data-ck-proyek-img="${pid}">`;
        }

        return `<div class="ck-proyek-thumb-wrap" data-ck-proyek-thumb-wrap="${pid}" data-proyek-name="${esc(nama)}">${innerHtml}</div>`;
    }

    /* ======================================================================
       KAVLING OPTIONS HELPER
       ====================================================================== */
    async function loadKavlingOptions(idProyek) {
        const pid = Number(idProyek || 0);
        if (pid <= 0) return [];
        if (Array.isArray(kavlingCache[pid])) {
            return kavlingCache[pid];
        }
        const res = await apiGet('api/calon-konsumen/kavling-options', { id_proyek: pid });
        const list = Array.isArray(res.data) ? res.data : [];
        kavlingCache[pid] = list;
        return list;
    }

    function populateKavlingSelect(selectSel, options, selectedId, emptyLabel) {
        const $sel = $(selectSel);
        if (!$sel.length) return;
        const targetVal = selectedId ? String(selectedId) : '';

        $sel.empty();
        $sel.append(new Option(emptyLabel || '-- Pilih Kavling (Opsional) --', '', false, false));

        (options || []).forEach(opt => {
            let text = opt.label || ('Kavling #' + opt.id_kavling);
            if (opt.has_konsumen) {
                text += ' (Terisi: ' + (opt.nama_konsumen || 'Aktif') + ')';
            }
            const o = new Option(text, String(opt.id_kavling), false, false);
            $sel.append(o);
        });

        if (targetVal) {
            if (!$sel.find(`option[value="${targetVal}"]`).length) {
                $sel.append(new Option('Kavling #' + targetVal, targetVal, true, true));
            }
            $sel.val(targetVal);
        } else {
            $sel.val('');
        }

        if ($sel.hasClass('select2-hidden-accessible')) {
            $sel.trigger('change.select2');
        }
    }

    /* ======================================================================
       FILTER CHIPS & TABLE RENDERING
       ====================================================================== */
    function renderActiveFilterChips() {
        const chips = [];
        const idProyek = $('#ck-filter-proyek').val() || '';
        const scope = $('#ck-filter-scope').val() || 'all';
        const status = $('#ck-filter-status').val() || 'all';
        const sumber = $('#ck-filter-sumber').val() || 'all';
        const search = ($('#ck-filter-search').val() || '').trim();
        const defaultScope = meta.default_scope || 'all';

        if (idProyek) {
            chips.push({ key: 'proyek', label: 'Proyek: ' + $('#ck-filter-proyek option:selected').text().trim() });
        }
        if (scope !== defaultScope) {
            chips.push({ key: 'scope', label: 'Tampilan: ' + $('#ck-filter-scope option:selected').text().trim() });
        }
        if (status !== 'all') {
            chips.push({ key: 'status', label: 'Status: ' + $('#ck-filter-status option:selected').text().trim() });
        }
        if (sumber !== 'all') {
            chips.push({ key: 'sumber', label: 'Sumber: ' + $('#ck-filter-sumber option:selected').text().trim() });
        }
        if (search) {
            chips.push({ key: 'search', label: 'Cari: "' + search + '"' });
        }

        const $wrap = $('#ck-active-filters');
        if (!chips.length) {
            $wrap.empty().addClass('d-none');
            return;
        }

        const html = chips.map(c =>
            `<span class="ck-filter-chip">${esc(c.label)}<button type="button" data-ck-clear-chip="${esc(c.key)}" aria-label="Hapus filter">&times;</button></span>`
        ).join('') + '<button type="button" class="btn btn-link btn-sm p-0 ml-50" id="ck-clear-all-filters">Reset filter</button>';
        $wrap.html(html).removeClass('d-none');
    }

    function renderRowActions(row) {
        const row1 = [];
        row1.push(`<button type="button" class="btn btn-sm btn-outline-primary ck-btn-detail" data-id="${row.id}"><i class="fas fa-eye mr-25"></i>Detail &amp; Catatan</button>`);

        if (rowPerm(row, 'can_edit')) {
            row1.push(`<button type="button" class="btn btn-sm btn-outline-secondary ck-btn-edit" data-id="${row.id}" title="Edit Data"><i class="fas fa-edit mr-25"></i>Edit</button>`);
        }
        if (rowPerm(row, 'can_change_status')) {
            row1.push(`<button type="button" class="btn btn-sm btn-outline-info ck-btn-status" data-id="${row.id}" title="Ubah Status"><i class="fas fa-exchange-alt mr-25"></i>Ubah Status</button>`);
        }
        if (rowPerm(row, 'can_request_tarik')) {
            row1.push(`<button type="button" class="btn btn-sm btn-warning ck-btn-request" data-id="${row.id}"><i class="fas fa-paper-plane mr-25"></i>Request Tarik</button>`);
        }

        const rowsHtml = [`<div class="ck-actions-row">${row1.join('')}</div>`];
        if (rowPerm(row, 'can_tarik')) {
            const row2 = [
                `<a class="btn btn-sm btn-primary" href="${esc(buildTarikUrl(row, 'nup'))}"><i class="fas fa-ticket-alt mr-25"></i>Tarik ke NUP</a>`,
                `<a class="btn btn-sm btn-success" href="${esc(buildTarikUrl(row, 'isi_data_konsumen'))}"><i class="fas fa-user-check mr-25"></i>Tarik ke Konsumen</a>`,
            ];
            rowsHtml.push(`<div class="ck-actions-row">${row2.join('')}</div>`);
        }
        return rowsHtml.join('');
    }

    function renderMobileCards(rows) {
        const $wrap = $('#ck-mobile-list');
        if (!rows || !rows.length) {
            $wrap.html('<div class="text-center text-muted py-3">Belum ada data calon konsumen yang sesuai.</div>');
            return;
        }

        const html = rows.map(row => {
            const latestNote = row.latest_catatan
                ? esc(row.latest_catatan)
                : '<span class="text-muted">Belum ada catatan</span>';
            const noteCount = Number(row.catatan_count || 0);
            const salesDetail = esc(row.nama_sales_display || '-') +
                (row.keterangan_sales ? ` <span class="text-muted">(${esc(row.keterangan_sales)})</span>` : '');

            return `<article class="ck-mobile-card" data-id="${row.id}">
                <div class="ck-mobile-card-head">
                    <div class="ck-konsumen-cell">
                        ${renderProyekThumbHtml(row)}
                        <div class="ck-konsumen-body">
                            <div class="ck-primary-name">${esc(row.nama_konsumen || '-')}</div>
                            <div class="ck-meta-line">${esc(row.nama_proyek || '-')}${row.kontak ? ' · ' + esc(row.kontak) : ''}</div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap" style="gap:.25rem;">
                        ${statusBadgeHtml(row.status, row.status_label)}
                        ${tarikBadgeHtml(row.tarik_status, row.tarik_status_label)}
                    </div>
                </div>
                <div class="ck-mobile-card-meta">
                    <div><small>Minat Kavling</small><span>${esc(row.nama_kavling || '-')}</span></div>
                    <div><small>Sales</small><span>${salesDetail}</span><div class="mt-25">${sumberBadgeHtml(row.sumber_sales, row.sumber_sales_label)}</div></div>
                    <div style="grid-column: 1 / -1;"><small>Catatan Terakhir (${noteCount})</small><div>${latestNote}</div></div>
                </div>
                <div class="ck-mobile-card-actions">${renderRowActions(row)}</div>
            </article>`;
        }).join('');

        $wrap.html(html);
    }

    function initDataTable() {
        dataTable = $('#ck-table').DataTable({
            processing: true,
            serverSide: true,
            ordering: false,
            autoWidth: false,
            pageLength: 25,
            dom: "<'row'<'col-12'tr>><'row align-items-center px-1 py-1'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            language: {
                processing: 'Memuat data calon konsumen...',
                emptyTable: 'Belum ada data calon konsumen.',
                zeroRecords: 'Tidak ada data yang cocok dengan filter.',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                infoEmpty: 'Menampilkan 0 data',
                infoFiltered: '(disaring dari _MAX_ total data)',
                paginate: {
                    previous: '&laquo; Prev',
                    next: 'Next &raquo;',
                },
            },
            ajax: {
                url: apiUrl('api/calon-konsumen/list'),
                type: 'POST',
                data: function (d) {
                    d[csrfName] = currentToken();
                    d.id_proyek = $('#ck-filter-proyek').val() || '';
                    d.scope = $('#ck-filter-scope').val() || (meta.default_scope || 'all');
                    d.status = $('#ck-filter-status').val() || 'all';
                    d.sumber_sales = $('#ck-filter-sumber').val() || 'all';
                    d.search = { value: ($('#ck-filter-search').val() || '').trim() };
                },
                dataSrc: function (json) {
                    syncToken(json);
                    currentRows = (json && Array.isArray(json.data)) ? json.data : [];
                    return currentRows;
                },
                error: function (xhr) {
                    const msg = extractError(xhr && xhr.responseJSON, xhr, 'Gagal memuat daftar calon konsumen.');
                    $('#ck-mobile-list').html(`<div class="alert alert-danger m-1">${esc(msg)}</div>`);
                },
            },
            columns: [
                {
                    data: null,
                    className: 'text-left text-muted',
                    render: function (_data, _type, _row, metaInfo) {
                        return metaInfo.row + metaInfo.settings._iDisplayStart + 1;
                    },
                },
                {
                    data: 'nama_konsumen',
                    render: function (_data, _type, row) {
                        const kontakHtml = row.kontak
                            ? `<div class="ck-meta-line"><i class="fas fa-phone-alt mr-25"></i>${esc(row.kontak)}</div>`
                            : '';
                        const alamatHtml = row.alamat
                            ? `<div class="ck-meta-line"><i class="fas fa-map-marker-alt mr-25"></i>${esc(row.alamat)}</div>`
                            : '';
                        const proyekHtml = `<div class="ck-meta-line"><strong>${esc(row.nama_proyek || '-')}</strong> · ${esc(formatDateTime(row.created_at))}</div>`;
                        return `<div class="ck-konsumen-cell">
                            ${renderProyekThumbHtml(row)}
                            <div class="ck-konsumen-body">
                                <div class="ck-primary-name">${esc(row.nama_konsumen || '-')}</div>${kontakHtml}${alamatHtml}${proyekHtml}
                            </div>
                        </div>`;
                    },
                },
                {
                    data: 'nama_kavling',
                    render: function (_data, _type, row) {
                        if (!row.nama_kavling) {
                            return '<span class="text-muted">-</span>';
                        }
                        const cluster = row.nama_cluster ? `<div class="ck-meta-line">${esc(row.nama_cluster)}</div>` : '';
                        return `<span class="font-weight-bold">${esc(row.nama_kavling)}</span>${cluster}`;
                    },
                },
                {
                    data: 'nama_sales_display',
                    render: function (_data, _type, row) {
                        const ket = row.keterangan_sales
                            ? `<div class="ck-meta-line">Ket: <strong>${esc(row.keterangan_sales)}</strong></div>`
                            : '';
                        return `<div class="font-weight-bold">${esc(row.nama_sales_display || '-')}</div>${ket}<div class="mt-25">${sumberBadgeHtml(row.sumber_sales, row.sumber_sales_label)}</div>`;
                    },
                },
                {
                    data: 'status',
                    render: function (_data, _type, row) {
                        const nupLine = row.mkdt_no_nup
                            ? `<div class="ck-meta-line">NUP: <strong>${esc(row.mkdt_no_nup)}</strong></div>`
                            : '';
                        return `<div class="d-flex flex-column align-items-start" style="gap:.25rem;">
                            ${statusBadgeHtml(row.status, row.status_label)}
                            ${tarikBadgeHtml(row.tarik_status, row.tarik_status_label)}
                            ${nupLine}
                        </div>`;
                    },
                },
                {
                    data: 'latest_catatan',
                    render: function (_data, _type, row) {
                        const count = Number(row.catatan_count || 0);
                        const note = row.latest_catatan
                            ? `<div class="ck-note-preview" title="${esc(row.latest_catatan)}">${esc(row.latest_catatan)}</div>`
                            : '<span class="text-muted small">Belum ada catatan</span>';
                        const time = row.latest_catatan_at
                            ? `<div class="ck-meta-line">${esc(formatDateTime(row.latest_catatan_at))}</div>`
                            : '';
                        return `<div class="d-flex align-items-center justify-content-between mb-25" style="gap:.35rem;">
                            <span class="ck-badge ck-badge--note-count"><i class="fas fa-comment-dots"></i>${count}</span>
                        </div>${note}${time}`;
                    },
                },
                {
                    data: null,
                    className: 'text-left',
                    render: function (_data, _type, row) {
                        return `<div class="ck-actions-wrap">${renderRowActions(row)}</div>`;
                    },
                },
            ],
            drawCallback: function () {
                renderMobileCards(currentRows);
            },
        });
    }

    function reloadTable(resetPaging) {
        renderActiveFilterChips();
        if (dataTable) {
            dataTable.ajax.reload(null, !!resetPaging);
        }
    }

    function findRowById(id) {
        const target = Number(id);
        return currentRows.find(r => Number(r.id) === target) || null;
    }

    /* ======================================================================
       MODAL 1: CREATE / EDIT FORM
       ====================================================================== */
    function initFormSelect2() {
        if ($.fn.select2) {
            $('#ck-form-id-kavling').select2({
                width: '100%',
                placeholder: '-- Pilih Kavling (Opsional) --',
                allowClear: true,
                dropdownParent: $('#modal-calon-konsumen-form'),
            });
            $('#ck-catatan-kavling').select2({
                width: '100%',
                placeholder: 'Sesuai Minat Kavling',
                allowClear: true,
                dropdownParent: $('#modal-calon-konsumen-detail'),
            });
            $('#ck-req-kavling').select2({
                width: '100%',
                placeholder: '-- Pilih Kavling Tujuan --',
                allowClear: true,
                dropdownParent: $('#modal-calon-konsumen-request'),
            });
        }

        if (window.SIGAPP_SALES_SELECT2) {
            window.SIGAPP_SALES_SELECT2.init({
                selectSelector: '#ck-form-sales-select',
                hiddenIdSelector: '#ck-form-id-sales',
                hiddenNameSelector: '#ck-form-nama-sales',
                dropdownParent: '#modal-calon-konsumen-form',
                quickAddButton: '#btn-ck-quick-add-sales',
                placeholder: 'Pilih atau cari Sales...',
                allowClear: true,
                allowCreateTag: true,
            });
        }
    }

    async function openCreateModal() {
        const formEl = document.getElementById('ck-form');
        if (formEl) formEl.reset();

        $('#ck-form-id').val('');
        $('#ck-form-title-text').text('Tambah Calon Konsumen');
        $('#ck-form-subtitle-text').text('Input data prospek calon konsumen baru');
        $('#ck-form-initial-note-wrap').removeClass('d-none');
        $('#ck-form-status').val('follow_up').prop('disabled', false);
        $('#ck-form-status-locked-hint').addClass('d-none');

        const filterProyek = $('#ck-filter-proyek').val();
        const defaultProyek = filterProyek || (meta.active_proyek_id ? String(meta.active_proyek_id) : '');
        if (defaultProyek && $('#ck-form-id-proyek option[value="' + defaultProyek + '"]').length) {
            $('#ck-form-id-proyek').val(defaultProyek);
        } else {
            $('#ck-form-id-proyek').val('');
        }

        if ($('#ck-form-sumber-sales').is('select')) {
            $('#ck-form-sumber-sales').val(meta.is_sales_external && !meta.can_manage_all ? 'external' : 'internal');
        }

        if (window.SIGAPP_SALES_SELECT2) {
            window.SIGAPP_SALES_SELECT2.setValue('#ck-form-sales-select', '', '');
        } else {
            $('#ck-form-id-sales').val('');
            $('#ck-form-nama-sales').val('');
        }

        populateKavlingSelect('#ck-form-id-kavling', [], '', '-- Pilih Kavling (Opsional) --');
        $('#modal-calon-konsumen-form').modal('show');

        const pid = Number($('#ck-form-id-proyek').val() || 0);
        if (pid > 0) {
            try {
                const opts = await loadKavlingOptions(pid);
                populateKavlingSelect('#ck-form-id-kavling', opts, '', '-- Pilih Kavling (Opsional) --');
            } catch (_) {}
        }
    }

    async function openEditModal(id) {
        try {
            const res = await apiGet(`api/calon-konsumen/detail/${id}`);
            const d = res.data || {};
            const formEl = document.getElementById('ck-form');
            if (formEl) formEl.reset();

            $('#ck-form-id').val(d.id || '');
            $('#ck-form-title-text').text('Edit Calon Konsumen');
            $('#ck-form-subtitle-text').text(d.nama_konsumen || 'Perbarui data calon konsumen');
            $('#ck-form-initial-note-wrap').addClass('d-none');

            $('#ck-form-id-proyek').val(d.id_proyek ? String(d.id_proyek) : '');
            $('#ck-form-nama-konsumen').val(d.nama_konsumen || '');
            $('#ck-form-kontak').val(d.kontak || '');
            $('#ck-form-alamat').val(d.alamat || '');
            $('#ck-form-keterangan-sales').val(d.keterangan_sales || '');

            const isPulled = ['ditarik_nup', 'ditarik_konsumen'].includes(String(d.tarik_status || ''));
            $('#ck-form-status').val(d.status || 'follow_up').prop('disabled', isPulled);
            $('#ck-form-status-locked-hint').toggleClass('d-none', !isPulled);

            if ($('#ck-form-sumber-sales').is('select')) {
                $('#ck-form-sumber-sales').val(d.sumber_sales || 'internal');
            }

            if (window.SIGAPP_SALES_SELECT2) {
                window.SIGAPP_SALES_SELECT2.setValue('#ck-form-sales-select', d.id_sales || '', d.nama_sales || '');
            } else {
                $('#ck-form-id-sales').val(d.id_sales || '');
                $('#ck-form-nama-sales').val(d.nama_sales || '');
            }

            populateKavlingSelect('#ck-form-id-kavling', [], d.id_kavling || '', '-- Pilih Kavling (Opsional) --');
            $('#modal-calon-konsumen-form').modal('show');

            if (d.id_proyek) {
                const opts = await loadKavlingOptions(d.id_proyek);
                populateKavlingSelect('#ck-form-id-kavling', opts, d.id_kavling || '', '-- Pilih Kavling (Opsional) --');
            }
        } catch (err) {
            showError(err.message);
        }
    }

    /* ======================================================================
       MODAL 2: DETAIL & CATATAN APPEND-ONLY
       ====================================================================== */
    function renderCatatanList(catatanData) {
        const items = (catatanData && Array.isArray(catatanData.items)) ? catatanData.items : [];
        const pag = (catatanData && catatanData.meta) || { page: 1, per_page: 10, total: 0, total_pages: 0 };

        $('#ck-catatan-total').text(Number(pag.total || items.length || 0));

        if (!items.length) {
            $('#ck-catatan-list').html('<div class="text-muted small">Belum ada riwayat catatan follow up.</div>');
            $('#ck-catatan-pagination').addClass('d-none');
            return;
        }

        const listHtml = items.map(note => {
            const kavBadge = note.nama_kavling
                ? `<span class="badge badge-light-primary ml-25">${esc(note.nama_kavling)}</span>`
                : '';
            return `<div class="ck-catatan-item">
                <div class="ck-catatan-meta">
                    <div>
                        <strong>${esc(note.add_by_name || 'User')}</strong>
                        ${sumberBadgeHtml(note.sumber_sales)}
                        ${kavBadge}
                    </div>
                    <span class="ck-mono">${esc(formatDateTime(note.created_at))}</span>
                </div>
                <div class="ck-catatan-text">${esc(note.catatan || '')}</div>
            </div>`;
        }).join('');

        $('#ck-catatan-list').html(listHtml);

        const totalPages = Number(pag.total_pages || 0);
        const page = Number(pag.page || 1);
        if (totalPages > 1) {
            $('#ck-catatan-page-info').text(`Halaman ${page} dari ${totalPages} (${pag.total} catatan)`);
            const btns = [];
            btns.push(`<button type="button" class="btn btn-outline-secondary ck-catatan-page-btn" data-page="${page - 1}" ${page <= 1 ? 'disabled' : ''}>&laquo; Prev</button>`);
            btns.push(`<button type="button" class="btn btn-outline-secondary ck-catatan-page-btn" data-page="${page + 1}" ${page >= totalPages ? 'disabled' : ''}>Next &raquo;</button>`);
            $('#ck-catatan-page-controls').html(btns.join(''));
            $('#ck-catatan-pagination').removeClass('d-none');
        } else {
            $('#ck-catatan-pagination').addClass('d-none');
        }
    }

    async function loadCatatanPage(id, page) {
        currentCatatanPage = Math.max(1, Number(page) || 1);
        const res = await apiGet(`api/calon-konsumen/catatan/${id}`, {
            page: currentCatatanPage,
            per_page: 10,
        });
        renderCatatanList(res.data || {});
    }

    function renderDetailView(d) {
        currentDetail = d;
        $('#ck-detail-title').text(d.nama_konsumen || 'Detail Calon Konsumen');
        $('#ck-detail-subtitle').text(`${d.nama_proyek || '-'} · Diinput oleh ${d.created_by_name || '-'} (${formatDateTime(d.created_at)})`);

        const stMap = {
            follow_up: 'ck-badge ck-badge--follow-up',
            confirm: 'ck-badge ck-badge--confirm',
            batal: 'ck-badge ck-badge--batal',
        };
        $('#ck-detail-status-badge')
            .attr('class', stMap[d.status] || 'ck-badge ck-badge--tarik-belum')
            .text(d.status_label || d.status || '-');

        let trCls = 'ck-badge ck-badge--tarik-belum';
        if (d.tarik_status === 'diajukan') trCls = 'ck-badge ck-badge--tarik-diajukan';
        if (['ditarik_nup', 'ditarik_konsumen'].includes(d.tarik_status)) trCls = 'ck-badge ck-badge--tarik-done';
        $('#ck-detail-tarik-badge').attr('class', trCls).text(d.tarik_status_label || d.tarik_status || '-');

        const salesDisplay = esc(d.nama_sales_display || '-') +
            (d.keterangan_sales ? ` <span class="text-muted">(${esc(d.keterangan_sales)})</span>` : '');
        const kavlingDisplay = d.nama_kavling
            ? `${esc(d.nama_kavling)}${d.nama_cluster ? ' · ' + esc(d.nama_cluster) : ''}`
            : '-';
        const mkdtInfo = d.id_mkdt_terkait
            ? `ID #${esc(d.id_mkdt_terkait)}${d.mkdt_no_nup ? ' · NUP: ' + esc(d.mkdt_no_nup) : ''}${d.ditarik_at ? ' · ' + esc(formatDateTime(d.ditarik_at)) : ''}`
            : 'Belum ditarik ke transaksi';

        $('#ck-detail-info-grid').html(`
            <div class="row">
                <div class="col-md-4"><div class="info-row"><span class="info-label">Nama Calon Konsumen</span><span class="info-value">${esc(d.nama_konsumen || '-')}</span></div></div>
                <div class="col-md-4"><div class="info-row"><span class="info-label">No. Kontak / WhatsApp</span><span class="info-value">${esc(d.kontak || '-')}</span></div></div>
                <div class="col-md-4"><div class="info-row"><span class="info-label">Proyek</span><span class="info-value">${esc(d.nama_proyek || '-')}</span></div></div>
                <div class="col-md-4"><div class="info-row"><span class="info-label">Minat Kavling</span><span class="info-value">${kavlingDisplay}</span></div></div>
                <div class="col-md-4"><div class="info-row"><span class="info-label">Sales &amp; Sumber</span><span class="info-value">${salesDisplay} <span class="ml-25">${sumberBadgeHtml(d.sumber_sales, d.sumber_sales_label)}</span></span></div></div>
                <div class="col-md-4"><div class="info-row"><span class="info-label">Status Penarikan MKDT</span><span class="info-value">${mkdtInfo}</span></div></div>
                <div class="col-12"><div class="info-row mb-0"><span class="info-label">Alamat</span><span class="info-value">${esc(d.alamat || '-')}</span></div></div>
            </div>
        `);

        if (d.latest_request) {
            const lr = d.latest_request;
            const alertCls = lr.status === 'approved' ? 'alert-success' : (lr.status === 'rejected' ? 'alert-danger' : 'alert-warning');
            const targetText = lr.target_tujuan === 'nup' ? 'NUP' : 'Isi Data Konsumen';
            $('#ck-detail-request-banner')
                .attr('class', `alert ${alertCls} mb-0`)
                .html(
                    `<div class="font-weight-bold">Request Tarik Data (${esc(targetText)}) — Status: ${esc(String(lr.status || '').toUpperCase())}</div>` +
                    (lr.nama_kavling_tujuan ? `<div class="small">Kavling Tujuan: <strong>${esc(lr.nama_kavling_tujuan)}</strong></div>` : '') +
                    (lr.catatan_request ? `<div class="small">Catatan Request: ${esc(lr.catatan_request)}</div>` : '') +
                    (lr.catatan_respon ? `<div class="small">Catatan MKDT: ${esc(lr.catatan_respon)}</div>` : '')
                )
                .removeClass('d-none');
        } else {
            $('#ck-detail-request-banner').addClass('d-none').empty();
        }

        $('#ck-detail-catatan-form-card').toggleClass('d-none', !rowPerm(d, 'can_add_catatan'));

        const actionBtns = [];
        if (rowPerm(d, 'can_edit')) {
            actionBtns.push(`<button type="button" class="btn btn-outline-secondary btn-sm ck-btn-edit" data-id="${d.id}"><i class="fas fa-edit mr-25"></i>Edit</button>`);
        }
        if (rowPerm(d, 'can_change_status')) {
            actionBtns.push(`<button type="button" class="btn btn-outline-info btn-sm ck-btn-status" data-id="${d.id}"><i class="fas fa-exchange-alt mr-25"></i>Ubah Status</button>`);
        }
        if (rowPerm(d, 'can_request_tarik')) {
            actionBtns.push(`<button type="button" class="btn btn-warning btn-sm ck-btn-request" data-id="${d.id}"><i class="fas fa-paper-plane mr-25"></i>Request Tarik</button>`);
        }
        if (rowPerm(d, 'can_tarik')) {
            actionBtns.push(`<a class="btn btn-primary btn-sm" href="${esc(buildTarikUrl(d, 'nup'))}"><i class="fas fa-ticket-alt mr-25"></i>Tarik ke NUP</a>`);
            actionBtns.push(`<a class="btn btn-success btn-sm" href="${esc(buildTarikUrl(d, 'isi_data_konsumen'))}"><i class="fas fa-user-check mr-25"></i>Tarik ke Konsumen</a>`);
        }
        $('#ck-detail-actions-left').html(actionBtns.join(''));
    }

    function syncDetailModalCloseGuard() {
        const hasDraft = ($('#ck-catatan-input').val() || '').trim() !== '';
        if (hasDraft) {
            if (typeof window.initModalListener === 'function') {
                window.initModalListener('#modal-calon-konsumen-detail');
            }
        } else if (typeof window.removeModalListener === 'function') {
            window.removeModalListener('#modal-calon-konsumen-detail');
        }
    }

    function initCkModalListeners() {
        if (typeof window.initModalListener === 'function') {
            window.initModalListener('#modal-calon-konsumen-form');
            window.initModalListener('#modal-calon-konsumen-request');
            window.initModalListener('#modal-calon-konsumen-status');
        }
    }

    async function openDetailModal(id, page = 1) {
        $('#ck-detail-error').addClass('d-none').empty();
        $('#ck-detail-content').addClass('d-none');
        $('#ck-detail-loading').removeClass('d-none');
        $('#ck-detail-actions-left').empty();
        $('#ck-catatan-input').val('');
        syncDetailModalCloseGuard();
        $('#modal-calon-konsumen-detail').modal('show');

        try {
            const [detailRes, catatanRes] = await Promise.all([
                apiGet(`api/calon-konsumen/detail/${id}`),
                apiGet(`api/calon-konsumen/catatan/${id}`, { page, per_page: 10 }),
            ]);
            const d = detailRes.data || {};
            currentCatatanPage = Number(page) || 1;
            renderDetailView(d);
            renderCatatanList(catatanRes.data || {});

            $('#ck-detail-loading').addClass('d-none');
            $('#ck-detail-content').removeClass('d-none');

            if (d.id_proyek) {
                loadKavlingOptions(d.id_proyek).then(opts => {
                    populateKavlingSelect('#ck-catatan-kavling', opts, d.id_kavling || '', 'Sesuai Minat Kavling');
                }).catch(() => {});
            }
        } catch (err) {
            $('#ck-detail-loading').addClass('d-none');
            $('#ck-detail-error').text(err.message).removeClass('d-none');
        }
    }

    /* ======================================================================
       MODAL 3: REQUEST TARIK DATA KE MKDT
       ====================================================================== */
    async function openRequestModal(id) {
        let row = findRowById(id) || (currentDetail && Number(currentDetail.id) === Number(id) ? currentDetail : null);
        if (!row) {
            try {
                const res = await apiGet(`api/calon-konsumen/detail/${id}`);
                row = res.data;
            } catch (err) {
                showError(err.message);
                return;
            }
        }
        if (!row) return;

        $('#ck-req-id-calon').val(row.id);
        $('#ck-req-subtitle').text(`${row.nama_konsumen || '-'} · ${row.nama_proyek || '-'}`);
        $('#ck-req-target').val('isi_data_konsumen');
        $('#ck-req-catatan').val('');
        $('#ck-req-konsumen-info').html(`
            <div class="row">
                <div class="col-md-6"><div class="info-row"><span class="info-label">Calon Konsumen</span><span class="info-value">${esc(row.nama_konsumen || '-')}</span></div></div>
                <div class="col-md-6"><div class="info-row"><span class="info-label">Sales &amp; Sumber</span><span class="info-value">${esc(row.nama_sales_display || '-')} ${sumberBadgeHtml(row.sumber_sales, row.sumber_sales_label)}</span></div></div>
            </div>
        `);

        populateKavlingSelect('#ck-req-kavling', [], row.id_kavling || '', '-- Pilih Kavling Tujuan --');
        $('#modal-calon-konsumen-request').modal('show');

        if (row.id_proyek) {
            try {
                const opts = await loadKavlingOptions(row.id_proyek);
                populateKavlingSelect('#ck-req-kavling', opts, row.id_kavling || '', '-- Pilih Kavling Tujuan --');
            } catch (_) {}
        }
    }

    /* ======================================================================
       MODAL 4: UBAH STATUS CEPAT
       ====================================================================== */
    async function openStatusModal(id) {
        let row = findRowById(id) || (currentDetail && Number(currentDetail.id) === Number(id) ? currentDetail : null);
        if (!row) {
            try {
                const res = await apiGet(`api/calon-konsumen/detail/${id}`);
                row = res.data;
            } catch (err) {
                showError(err.message);
                return;
            }
        }
        if (!row) return;

        $('#ck-status-id-calon').val(row.id);
        $('#ck-status-konsumen-name').text(row.nama_konsumen || '-');
        $('#ck-status-select').val(row.status || 'follow_up');
        $('#modal-calon-konsumen-status').modal('show');
    }

    /* ======================================================================
       EVENT BINDINGS & BOOTSTRAP
       ====================================================================== */
    $(function () {
        if (meta.default_scope) {
            $('#ck-filter-scope').val(meta.default_scope);
        }

        preloadProyekThumbs();
        initCkModalListeners();
        initFormSelect2();
        initDataTable();
        renderActiveFilterChips();

        document.addEventListener('error', function (e) {
            const img = e.target;
            if (!img || !img.classList || !img.classList.contains('ck-proyek-thumb') || img.tagName !== 'IMG') return;
            const $wrap = $(img).closest('[data-ck-proyek-thumb-wrap]');
            if (!$wrap.length) return;
            const nama = $wrap.attr('data-proyek-name') || 'Proyek';
            const pid = Number($wrap.attr('data-ck-proyek-thumb-wrap') || 0);
            if (pid > 0 && proyekThumbCache.has(pid)) {
                proyekThumbCache.get(pid).status = 'error';
            }
            $wrap.html(buildThumbFallbackSpan(nama));
        }, true);

        $('#ck-catatan-input').on('input change', syncDetailModalCloseGuard);
        $('#modal-calon-konsumen-detail').on('hidden.bs.modal', function () {
            $('#ck-catatan-input').val('');
            syncDetailModalCloseGuard();
        });

        // Filter bindings
        $('#ck-filter-proyek, #ck-filter-scope, #ck-filter-status, #ck-filter-sumber').on('change', function () {
            reloadTable(true);
        });

        $('#ck-filter-search').on('input', function () {
            const val = $(this).val().trim();
            $('#ck-search-clear').toggleClass('d-none', !val);
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => reloadTable(true), 350);
        }).on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(searchTimer);
                reloadTable(true);
            }
        });

        $('#ck-search-clear').on('click', function () {
            $('#ck-filter-search').val('');
            $(this).addClass('d-none');
            reloadTable(true);
        });

        $('#ck-btn-refresh').on('click', function () {
            reloadTable(false);
        });

        $(document).on('click', '[data-ck-clear-chip]', function () {
            const key = $(this).data('ck-clear-chip');
            if (key === 'proyek') $('#ck-filter-proyek').val('');
            if (key === 'scope') $('#ck-filter-scope').val(meta.default_scope || 'all');
            if (key === 'status') $('#ck-filter-status').val('all');
            if (key === 'sumber') $('#ck-filter-sumber').val('all');
            if (key === 'search') {
                $('#ck-filter-search').val('');
                $('#ck-search-clear').addClass('d-none');
            }
            reloadTable(true);
        });

        $(document).on('click', '#ck-clear-all-filters', function () {
            $('#ck-filter-proyek').val('');
            $('#ck-filter-scope').val(meta.default_scope || 'all');
            $('#ck-filter-status').val('all');
            $('#ck-filter-sumber').val('all');
            $('#ck-filter-search').val('');
            $('#ck-search-clear').addClass('d-none');
            reloadTable(true);
        });

        // Create & Edit
        $('#btn-add-calon-konsumen').on('click', openCreateModal);

        $('#ck-form-id-proyek').on('change', async function () {
            const pid = Number($(this).val() || 0);
            populateKavlingSelect('#ck-form-id-kavling', [], '', '-- Pilih Kavling (Opsional) --');
            if (pid > 0) {
                try {
                    const opts = await loadKavlingOptions(pid);
                    populateKavlingSelect('#ck-form-id-kavling', opts, '', '-- Pilih Kavling (Opsional) --');
                } catch (_) {}
            }
        });

        $('#ck-form').on('submit', async function (e) {
            e.preventDefault();
            const idProyek = $('#ck-form-id-proyek').val();
            const namaKonsumen = ($('#ck-form-nama-konsumen').val() || '').trim();
            if (!idProyek) {
                showError('Proyek wajib dipilih.');
                return;
            }
            if (!namaKonsumen) {
                showError('Nama calon konsumen wajib diisi.');
                $('#ck-form-nama-konsumen').focus();
                return;
            }

            const payload = {
                id: $('#ck-form-id').val() || '',
                id_proyek: idProyek,
                nama_konsumen: namaKonsumen,
                kontak: ($('#ck-form-kontak').val() || '').trim(),
                alamat: ($('#ck-form-alamat').val() || '').trim(),
                id_kavling: $('#ck-form-id-kavling').val() || '',
                id_sales: $('#ck-form-id-sales').val() || '',
                nama_sales: $('#ck-form-nama-sales').val() || '',
                keterangan_sales: ($('#ck-form-keterangan-sales').val() || '').trim(),
                sumber_sales: $('#ck-form-sumber-sales').val() || '',
                status: $('#ck-form-status').val() || 'follow_up',
            };
            if (!payload.id) {
                payload.catatan = ($('#ck-form-catatan').val() || '').trim();
            }

            const $btn = $('#ck-form-submit').prop('disabled', true);
            try {
                const res = await apiPost('api/calon-konsumen/save', payload);
                $('#modal-calon-konsumen-form').data('isConfirmedClose', true).modal('hide');
                reloadTable(!payload.id);
                if (currentDetail && payload.id && Number(currentDetail.id) === Number(payload.id) && $('#modal-calon-konsumen-detail').hasClass('show')) {
                    openDetailModal(payload.id, currentCatatanPage);
                }
                showSuccess(res.messages || 'Data calon konsumen berhasil disimpan.');
            } catch (err) {
                showError(err.message);
            } finally {
                $btn.prop('disabled', false);
            }
        });

        // Row & Modal Detail Buttons
        $(document).on('click', '.ck-btn-detail', function () {
            openDetailModal($(this).data('id'), 1);
        });

        $(document).on('click', '.ck-btn-edit', function () {
            openEditModal($(this).data('id'));
        });

        $(document).on('click', '.ck-btn-status', function () {
            openStatusModal($(this).data('id'));
        });

        $(document).on('click', '.ck-btn-request', function () {
            openRequestModal($(this).data('id'));
        });

        // Append Catatan
        $('#ck-catatan-form').on('submit', async function (e) {
            e.preventDefault();
            if (!currentDetail || !currentDetail.id) return;
            const catatan = ($('#ck-catatan-input').val() || '').trim();
            if (!catatan) {
                showError('Catatan follow up tidak boleh kosong.');
                $('#ck-catatan-input').focus();
                return;
            }

            const $btn = $('#ck-catatan-submit').prop('disabled', true);
            try {
                await apiPost(`api/calon-konsumen/catatan/${currentDetail.id}`, {
                    catatan: catatan,
                    id_kavling: $('#ck-catatan-kavling').val() || '',
                });
                $('#ck-catatan-input').val('');
                syncDetailModalCloseGuard();
                await loadCatatanPage(currentDetail.id, 1);
                reloadTable(false);
                showSuccess('Catatan follow up berhasil ditambahkan.');
            } catch (err) {
                showError(err.message);
            } finally {
                $btn.prop('disabled', false);
            }
        });

        $(document).on('click', '.ck-catatan-page-btn', function () {
            if (!currentDetail || !currentDetail.id) return;
            const p = Number($(this).data('page'));
            if (p > 0) {
                loadCatatanPage(currentDetail.id, p).catch(err => showError(err.message));
            }
        });

        // Submit Request Tarik
        $('#ck-request-form').on('submit', async function (e) {
            e.preventDefault();
            const id = $('#ck-req-id-calon').val();
            if (!id) return;

            const $btn = $('#ck-req-submit').prop('disabled', true);
            try {
                const res = await apiPost(`api/calon-konsumen/request-tarik/${id}`, {
                    target_tujuan: $('#ck-req-target').val() || 'isi_data_konsumen',
                    id_kavling_tujuan: $('#ck-req-kavling').val() || '',
                    catatan_request: ($('#ck-req-catatan').val() || '').trim(),
                });
                $('#modal-calon-konsumen-request').data('isConfirmedClose', true).modal('hide');
                reloadTable(false);
                if (currentDetail && Number(currentDetail.id) === Number(id) && $('#modal-calon-konsumen-detail').hasClass('show')) {
                    openDetailModal(id, currentCatatanPage);
                }
                showSuccess(res.messages || 'Request tarik data berhasil diajukan ke MKDT.');
            } catch (err) {
                showError(err.message);
            } finally {
                $btn.prop('disabled', false);
            }
        });

        // Submit Status Update
        $('#ck-status-form').on('submit', async function (e) {
            e.preventDefault();
            const id = $('#ck-status-id-calon').val();
            const status = $('#ck-status-select').val();
            if (!id || !status) return;

            const $btn = $('#ck-status-submit').prop('disabled', true);
            try {
                const res = await apiPost(`api/calon-konsumen/status/${id}`, { status: status });
                $('#modal-calon-konsumen-status').data('isConfirmedClose', true).modal('hide');
                reloadTable(false);
                if (currentDetail && Number(currentDetail.id) === Number(id) && $('#modal-calon-konsumen-detail').hasClass('show')) {
                    openDetailModal(id, currentCatatanPage);
                }
                showSuccess(res.messages || 'Status calon konsumen berhasil diperbarui.');
            } catch (err) {
                showError(err.message);
            } finally {
                $btn.prop('disabled', false);
            }
        });

        // Auto open ?open=<id>
        const urlOpenId = Number(new URLSearchParams(window.location.search).get('open') || 0);
        const openId = Number(config.openId || urlOpenId || 0);
        if (openId > 0) {
            openDetailModal(openId, 1);
        }
    });
})(jQuery);

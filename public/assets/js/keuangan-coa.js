(function ($) {
    'use strict';

    var config = window.KEUANGAN_COA_CONFIG || {};
    var urls = config.urls || {};

    var state = {
        proyekId: Number((config.activeProject && config.activeProject.id) || 0),
        proyekName: String((config.activeProject && config.activeProject.name) || ''),
        proyekList: Array.isArray(config.proyekList) ? config.proyekList : [],
        canManage: Boolean(config.canManage),
        allRows: [],
        rows: [],
        leafOptions: [],
        itemDefaults: Array.isArray(config.itemDefaults) ? config.itemDefaults : [],
        summary: { total: 0, headers: 0, leaves: 0, active: 0, inactive: 0 },
        selectedFile: null,
        previewResult: null,
        searchTimer: null,
        isLoading: false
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

    function currentFilters() {
        return {
            search: $.trim($('#kcoa-filter-search').val() || ''),
            is_active: $('#kcoa-filter-active').val() || '',
            is_header: $('#kcoa-filter-header').val() || '',
            tipe_akun: $('#kcoa-filter-tipe').val() || ''
        };
    }

    function hasActiveFilters(filters) {
        return Boolean(
            filters.search !== '' ||
            filters.is_active !== '' ||
            filters.is_header !== '' ||
            filters.tipe_akun !== ''
        );
    }

    function compareCoaRows(a, b) {
        var orderA = Number(a.sort_order || 0);
        var orderB = Number(b.sort_order || 0);
        if (orderA !== orderB) {
            return orderA - orderB;
        }
        return String(a.no_akun || '').localeCompare(String(b.no_akun || ''), 'id', { numeric: true, sensitivity: 'base' });
    }

    function orderCoaTree(rows) {
        if (!Array.isArray(rows) || rows.length === 0) {
            return [];
        }

        var byId = {};
        var childrenMap = {};
        rows.forEach(function (row) {
            byId[Number(row.id)] = row;
        });

        var roots = [];
        rows.forEach(function (row) {
            var parentId = row.parent_id ? Number(row.parent_id) : 0;
            if (parentId > 0 && byId[parentId]) {
                if (!childrenMap[parentId]) {
                    childrenMap[parentId] = [];
                }
                childrenMap[parentId].push(row);
            } else {
                roots.push(row);
            }
        });

        roots.sort(compareCoaRows);
        Object.keys(childrenMap).forEach(function (key) {
            childrenMap[key].sort(compareCoaRows);
        });

        var ordered = [];
        var visited = {};

        function visit(node) {
            var id = Number(node.id);
            if (visited[id]) {
                return;
            }
            visited[id] = true;
            ordered.push(node);
            var kids = childrenMap[id] || [];
            kids.forEach(visit);
        }

        roots.forEach(visit);
        rows.forEach(visit);

        return ordered;
    }

    function syncProjectUi() {
        var hasProject = state.proyekId > 0;
        $('#kcoa-no-project').prop('hidden', hasProject);
        $('#kcoa-main-section').prop('hidden', !hasProject);
        $('#kcoa-btn-add, #kcoa-btn-import').prop('disabled', !hasProject);

        var selectedOpt = $('#kcoa-proyek-select option:selected');
        if (hasProject && selectedOpt.length) {
            state.proyekName = $.trim(selectedOpt.text());
        }
        $('#kcoa-kpi-project-label').text(state.proyekName || 'Proyek aktif');
        $('#kcoa-import-project-name').text(state.proyekName || '-');
    }

    function showPageError(message) {
        $('#kcoa-error-banner').text(message || 'Gagal memuat data Master COA.').prop('hidden', false);
    }

    function clearPageError() {
        $('#kcoa-error-banner').prop('hidden', true).empty();
    }

    function setLoading(loading) {
        state.isLoading = Boolean(loading);
        $('#kcoa-loading-bar').prop('hidden', !state.isLoading);
    }

    function renderSummary() {
        var s = state.summary || {};
        $('#kcoa-kpi-total').text(Number(s.total || 0));
        $('#kcoa-kpi-headers').text(Number(s.headers || 0));
        $('#kcoa-kpi-leaves').text(Number(s.leaves || 0));
        $('#kcoa-kpi-active').text(Number(s.active || 0));
        $('#kcoa-kpi-inactive').text(Number(s.inactive || 0));
        $('#kcoa-tab-count-list').text(state.rows.length);
        $('#kcoa-tab-count-mapping').text(state.itemDefaults.length);
    }

    function renderTipeAkunFilterOptions(sourceRows) {
        var $select = $('#kcoa-filter-tipe');
        var currentVal = $select.val() || '';
        var typesMap = {};

        (sourceRows || []).forEach(function (row) {
            if (row.tipe_akun) {
                typesMap[String(row.tipe_akun)] = true;
            }
        });

        var types = Object.keys(typesMap).sort(function (a, b) {
            return a.localeCompare(b, 'id');
        });

        var optionsHtml = '<option value="">Semua Tipe</option>';
        types.forEach(function (t) {
            var safe = escapeHtml(t);
            optionsHtml += '<option value="' + safe + '">' + safe + '</option>';
        });
        $select.html(optionsHtml);

        if (currentVal && typesMap[currentVal]) {
            $select.val(currentVal);
        }
    }

    function renderCoaTable() {
        var $tbody = $('#kcoa-table-body');
        var $empty = $('#kcoa-empty-state');
        var orderedRows = orderCoaTree(state.rows);
        var filters = currentFilters();

        if (orderedRows.length === 0) {
            $tbody.empty();
            var emptyHtml = '';
            if (hasActiveFilters(filters)) {
                emptyHtml =
                    '<div class="kcoa-empty-icon"><i class="fas fa-search"></i></div>' +
                    '<h5>Tidak ada akun yang sesuai filter</h5>' +
                    '<p class="mb-1">Coba ubah kata kunci pencarian atau reset filter untuk melihat seluruh akun.</p>' +
                    '<button type="button" class="btn btn-sm btn-outline-primary kcoa-empty-reset-btn">' +
                    '<i class="fas fa-undo mr-25"></i>Reset Filter</button>';
            } else {
                emptyHtml =
                    '<div class="kcoa-empty-icon"><i class="fas fa-sitemap"></i></div>' +
                    '<h5>Belum ada Master COA pada proyek ini</h5>' +
                    '<p class="mb-1">Mulai dengan mengimpor daftar akun dari Excel Accurate atau menambahkan akun secara manual.</p>' +
                    (state.canManage
                        ? '<div class="d-inline-flex flex-wrap justify-content-center" style="gap:.5rem;">' +
                          '<button type="button" class="btn btn-sm btn-outline-primary kcoa-empty-import-btn">' +
                          '<i class="fas fa-file-excel mr-25"></i>Import Excel COA</button>' +
                          '<button type="button" class="btn btn-sm btn-primary kcoa-empty-add-btn">' +
                          '<i class="fas fa-plus mr-25"></i>Tambah Akun Manual</button>' +
                          '</div>'
                        : '');
            }
            $empty.html(emptyHtml).prop('hidden', false);
            return;
        }

        $empty.prop('hidden', true).empty();

        var html = orderedRows.map(function (row) {
            var level = Math.max(0, Number(row.level || 0));
            var levelClass = 'kcoa-level-' + Math.min(level, 4);
            var isHeader = Number(row.is_header || 0) === 1;
            var isActive = Number(row.is_active || 0) === 1;

            var rowClasses = [levelClass];
            if (isHeader) {
                rowClasses.push('kcoa-row-header');
            }
            if (!isActive) {
                rowClasses.push('kcoa-row-inactive');
            }

            var branchHtml = level > 0 ? '<span class="kcoa-tree-branch" aria-hidden="true">└─</span>' : '';
            var iconHtml = isHeader
                ? '<span class="kcoa-tree-icon kcoa-tree-icon--header" aria-hidden="true"><i class="fas fa-folder"></i></span>'
                : '<span class="kcoa-tree-icon kcoa-tree-icon--leaf" aria-hidden="true"><i class="fas fa-file-alt"></i></span>';

            var parentHint = '';
            if (row.parent_no_akun || row.parent_nama_akun) {
                parentHint = '<span class="kcoa-parent-hint">Induk: ' +
                    escapeHtml((row.parent_no_akun || '') + (row.parent_nama_akun ? ' - ' + row.parent_nama_akun : '')) +
                    '</span>';
            }

            var jenisBadge = isHeader
                ? '<span class="kcoa-badge kcoa-badge--header">Header</span>'
                : '<span class="kcoa-badge kcoa-badge--leaf">Leaf</span>';

            var statusBadge = isActive
                ? '<span class="kcoa-badge kcoa-badge--active">Aktif</span>'
                : '<span class="kcoa-badge kcoa-badge--inactive">Nonaktif</span>';

            var actionCell = '';
            if (state.canManage) {
                var toggleTitle = isActive ? 'Nonaktifkan akun' : 'Aktifkan akun';
                var toggleIcon = isActive ? 'fa-ban' : 'fa-check';
                var toggleBtnClass = isActive ? 'btn-outline-danger' : 'btn-outline-success';

                actionCell =
                    '<td class="text-center">' +
                        '<div class="kcoa-row-actions">' +
                            '<button type="button" class="btn btn-sm btn-outline-primary kcoa-btn-icon kcoa-btn-edit" data-id="' + Number(row.id) + '" title="Edit Akun">' +
                                '<i class="fas fa-edit"></i>' +
                            '</button>' +
                            '<button type="button" class="btn btn-sm ' + toggleBtnClass + ' kcoa-btn-icon kcoa-btn-toggle" data-id="' + Number(row.id) + '" title="' + toggleTitle + '">' +
                                '<i class="fas ' + toggleIcon + '"></i>' +
                            '</button>' +
                        '</div>' +
                    '</td>';
            }

            return (
                '<tr class="' + rowClasses.join(' ') + '" data-id="' + Number(row.id) + '" style="--kcoa-level:' + level + ';">' +
                    '<td class="kcoa-tree-cell">' +
                        '<div class="kcoa-tree-node">' +
                            branchHtml +
                            iconHtml +
                            '<span class="kcoa-code">' + escapeHtml(row.no_akun) + '</span>' +
                        '</div>' +
                    '</td>' +
                    '<td class="kcoa-name-cell">' +
                        '<span class="kcoa-account-name">' + escapeHtml(row.nama_akun) + '</span>' +
                        parentHint +
                    '</td>' +
                    '<td>' + (row.tipe_akun ? escapeHtml(row.tipe_akun) : '<span class="text-muted">-</span>') + '</td>' +
                    '<td>' + jenisBadge + '</td>' +
                    '<td>' + statusBadge + '</td>' +
                    actionCell +
                '</tr>'
            );
        }).join('');

        $tbody.html(html);
    }

    function buildLeafSelectOptionsHtml(selectedId, inactiveMappedRow) {
        var groups = {};
        var groupOrder = [];

        (state.leafOptions || []).forEach(function (opt) {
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

        var html = '<option value="">-- Tidak ada default --</option>';

        if (inactiveMappedRow && inactiveMappedRow.id_coa && Number(inactiveMappedRow.coa_is_active) === 0) {
            html += '<option value="' + Number(inactiveMappedRow.id_coa) + '" selected>' +
                '[Nonaktif] ' + escapeHtml((inactiveMappedRow.no_akun || '') + ' - ' + (inactiveMappedRow.nama_akun || '')) +
                '</option>';
        }

        groupOrder.forEach(function (key) {
            var grp = groups[key];
            html += '<optgroup label="' + escapeHtml(grp.label) + '">';
            grp.items.forEach(function (item) {
                var isSelected = Number(selectedId || 0) === Number(item.id);
                var label = (item.no_akun || '') + ' - ' + (item.nama_akun || '');
                html += '<option value="' + Number(item.id) + '"' + (isSelected ? ' selected' : '') + '>' +
                    escapeHtml(label) +
                    '</option>';
            });
            html += '</optgroup>';
        });

        return html;
    }

    function destroyMappingSelect2() {
        $('#kcoa-mapping-body .kcoa-mapping-select').each(function () {
            if ($(this).hasClass('select2-hidden-accessible')) {
                $(this).select2('destroy');
            }
        });
    }

    function initMappingSelect2() {
        if (!$.fn.select2) {
            return;
        }
        $('#kcoa-mapping-body .kcoa-mapping-select').each(function () {
            var $el = $(this);
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.select2('destroy');
            }
            $el.select2({
                width: '100%',
                allowClear: true,
                placeholder: '-- Tidak ada default --'
            });
        });
    }

    function renderMappingTable() {
        destroyMappingSelect2();

        var $tbody = $('#kcoa-mapping-body');
        var search = $.trim($('#kcoa-mapping-search').val() || '').toLowerCase();
        var hasLeaf = (state.leafOptions || []).length > 0;
        $('#kcoa-mapping-no-leaf').prop('hidden', hasLeaf);

        var filtered = (state.itemDefaults || []).filter(function (item) {
            if (!search) {
                return true;
            }
            var haystack = [
                item.nama_item || '',
                item.no_akun || '',
                item.nama_akun || ''
            ].join(' ').toLowerCase();
            return haystack.indexOf(search) !== -1;
        });

        if (filtered.length === 0) {
            $tbody.html(
                '<tr><td colspan="5" class="text-center text-muted py-3">' +
                (state.itemDefaults.length === 0
                    ? 'Belum ada master Item Cashout yang tersedia.'
                    : 'Tidak ada item cashout yang cocok dengan pencarian.') +
                '</td></tr>'
            );
            return;
        }

        var rowsHtml = filtered.map(function (item, idx) {
            var currentHtml = '<span class="text-muted">Belum dipetakan</span>';
            if (item.id_coa) {
                var isInactive = Number(item.coa_is_active) === 0;
                var badgeClass = isInactive ? 'kcoa-badge--warning' : 'kcoa-badge--header';
                currentHtml =
                    '<span class="kcoa-badge ' + badgeClass + '">' +
                    '<span class="kcoa-code">' + escapeHtml(item.no_akun || '-') + '</span> ' +
                    escapeHtml(item.nama_akun || '') +
                    (isInactive ? ' (Nonaktif)' : '') +
                    '</span>';
            }

            var selectHtml =
                '<select class="form-control kcoa-mapping-select" data-item-id="' + Number(item.id_item_cashout) + '" ' +
                (!state.canManage ? 'disabled' : '') + '>' +
                buildLeafSelectOptionsHtml(item.id_coa, item) +
                '</select>';

            var saveBtn = state.canManage
                ? '<button type="button" class="btn btn-sm btn-primary kcoa-btn-save-mapping" data-item-id="' + Number(item.id_item_cashout) + '">' +
                  '<i class="fas fa-save mr-25"></i>Simpan</button>'
                : '<span class="text-muted small">Read-only</span>';

            return (
                '<tr data-item-id="' + Number(item.id_item_cashout) + '">' +
                    '<td>' + (idx + 1) + '</td>' +
                    '<td class="font-weight-bold">' + escapeHtml(item.nama_item || '-') + '</td>' +
                    '<td class="kcoa-mapping-current-cell">' + currentHtml + '</td>' +
                    '<td class="kcoa-mapping-select-cell">' + selectHtml + '</td>' +
                    '<td class="text-center">' + saveBtn + '</td>' +
                '</tr>'
            );
        }).join('');

        $tbody.html(rowsHtml);
        initMappingSelect2();
    }

    function loadCoaData() {
        if (state.proyekId <= 0) {
            syncProjectUi();
            return $.Deferred().resolve().promise();
        }

        clearPageError();
        setLoading(true);
        var filters = currentFilters();

        return $.ajax({
            url: urls.list,
            type: 'GET',
            dataType: 'json',
            data: $.extend({ id_proyek: state.proyekId }, filters)
        }).done(function (res) {
            updateToken(res);
            if (!res || !res.success) {
                showPageError((res && res.messages) || 'Gagal memuat daftar COA.');
                return;
            }

            var data = res.data || {};
            state.rows = Array.isArray(data.rows) ? data.rows : [];
            state.leafOptions = Array.isArray(data.leaf_options) ? data.leaf_options : [];
            state.itemDefaults = Array.isArray(data.item_defaults) ? data.item_defaults : [];
            state.summary = data.summary || { total: 0, headers: 0, leaves: 0, active: 0, inactive: 0 };

            if (!hasActiveFilters(filters)) {
                state.allRows = state.rows.slice();
                renderTipeAkunFilterOptions(state.allRows);
            } else if (state.allRows.length === 0) {
                refreshAllRowsCache();
            }

            renderSummary();
            renderCoaTable();
            renderMappingTable();
        }).fail(function (xhr) {
            showPageError(extractErrorMessage(xhr, 'Gagal memuat daftar COA.'));
        }).always(function () {
            setLoading(false);
        });
    }

    function refreshAllRowsCache() {
        if (state.proyekId <= 0) {
            state.allRows = [];
            return $.Deferred().resolve().promise();
        }
        return $.ajax({
            url: urls.list,
            type: 'GET',
            dataType: 'json',
            data: { id_proyek: state.proyekId }
        }).done(function (res) {
            updateToken(res);
            if (res && res.success && res.data && Array.isArray(res.data.rows)) {
                state.allRows = res.data.rows;
                renderTipeAkunFilterOptions(state.allRows);
            }
        });
    }

    function collectDescendantIds(rootId, rows) {
        var descendants = {};
        var queue = [Number(rootId)];
        descendants[Number(rootId)] = true;

        while (queue.length > 0) {
            var currentId = queue.shift();
            rows.forEach(function (r) {
                if (Number(r.parent_id || 0) === currentId && !descendants[Number(r.id)]) {
                    descendants[Number(r.id)] = true;
                    queue.push(Number(r.id));
                }
            });
        }
        return descendants;
    }

    function populateParentDropdown(editId, selectedParentId) {
        var $select = $('#kcoa-form-parent-id');
        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }

        var sourceRows = state.allRows.length > 0 ? state.allRows : state.rows;
        var excluded = editId > 0 ? collectDescendantIds(editId, sourceRows) : {};
        var ordered = orderCoaTree(sourceRows);

        var html = '<option value="">-- Tanpa Induk (Root Level 0) --</option>';
        ordered.forEach(function (row) {
            var id = Number(row.id);
            if (excluded[id]) {
                return;
            }
            var level = Math.max(0, Number(row.level || 0));
            var indentPrefix = level > 0 ? new Array(level + 1).join('— ') : '';
            var tag = Number(row.is_header || 0) === 1 ? ' [Header]' : '';
            var inactiveTag = Number(row.is_active || 0) === 0 ? ' (Nonaktif)' : '';
            var isSelected = Number(selectedParentId || 0) === id;

            html += '<option value="' + id + '"' + (isSelected ? ' selected' : '') + '>' +
                escapeHtml(indentPrefix + row.no_akun + ' - ' + row.nama_akun + tag + inactiveTag) +
                '</option>';
        });

        $select.html(html);
        if ($.fn.select2) {
            $select.select2({
                dropdownParent: $('#modal-coa-form'),
                width: '100%'
            });
        }
    }

    function showFormError(message) {
        $('#kcoa-form-error').text(message || 'Periksa kembali input Anda.').prop('hidden', false);
    }

    function clearFormError() {
        $('#kcoa-form-error').prop('hidden', true).empty();
    }

    function openCoaFormModal(row) {
        clearFormError();
        var isEdit = Boolean(row && row.id);
        var editId = isEdit ? Number(row.id) : 0;

        $('#modal-coa-form-heading').text(isEdit ? 'Edit Akun COA' : 'Tambah Akun COA');
        $('#modal-coa-form-subtitle').text(
            (isEdit ? 'Perbarui akun pada proyek ' : 'Tambahkan akun baru ke proyek ') + (state.proyekName || '-')
        );

        $('#kcoa-form-id').val(isEdit ? editId : '');
        $('#kcoa-form-no-akun').val(isEdit ? (row.no_akun || '') : '');
        $('#kcoa-form-nama-akun').val(isEdit ? (row.nama_akun || '') : '');
        $('#kcoa-form-tipe-akun').val(isEdit ? (row.tipe_akun || '') : '');
        $('#kcoa-form-sort-order').val(isEdit ? Number(row.sort_order || 0) : 0);
        $('#kcoa-form-is-header').prop('checked', isEdit ? Number(row.is_header || 0) === 1 : false);
        $('#kcoa-form-is-active').prop('checked', isEdit ? Number(row.is_active || 0) === 1 : true);

        var ensureCache = state.allRows.length > 0
            ? $.Deferred().resolve().promise()
            : refreshAllRowsCache();

        ensureCache.always(function () {
            populateParentDropdown(editId, isEdit ? row.parent_id : '');
            $('#modal-coa-form').modal('show');
        });
    }

    function submitCoaForm(event) {
        event.preventDefault();
        clearFormError();

        if (state.proyekId <= 0) {
            showFormError('Proyek wajib dipilih.');
            return;
        }

        var noAkun = $.trim($('#kcoa-form-no-akun').val() || '');
        var namaAkun = $.trim($('#kcoa-form-nama-akun').val() || '');

        if (!noAkun) {
            showFormError('No. Akun wajib diisi.');
            $('#kcoa-form-no-akun').trigger('focus');
            return;
        }
        if (!namaAkun) {
            showFormError('Nama Akun wajib diisi.');
            $('#kcoa-form-nama-akun').trigger('focus');
            return;
        }

        var payload = appendCsrf({
            id: $('#kcoa-form-id').val() || '',
            id_proyek: state.proyekId,
            no_akun: noAkun,
            nama_akun: namaAkun,
            tipe_akun: $.trim($('#kcoa-form-tipe-akun').val() || ''),
            parent_id: $('#kcoa-form-parent-id').val() || '',
            is_header: $('#kcoa-form-is-header').is(':checked') ? 1 : 0,
            is_active: $('#kcoa-form-is-active').is(':checked') ? 1 : 0,
            sort_order: $('#kcoa-form-sort-order').val() || 0
        });

        var $btn = $('#kcoa-btn-save-coa');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-50"></span>Menyimpan...');

        $.ajax({
            url: urls.save,
            type: 'POST',
            dataType: 'json',
            headers: csrfHeaders(),
            data: payload
        }).done(function (res) {
            updateToken(res);
            if (!res || !res.success) {
                showFormError((res && res.messages) || 'Gagal menyimpan akun COA.');
                return;
            }
            $('#modal-coa-form').modal('hide');
            notifySuccess('Tersimpan', res.messages || 'Akun COA berhasil disimpan.');

            refreshAllRowsCache().always(function () {
                loadCoaData();
            });
        }).fail(function (xhr) {
            showFormError(extractErrorMessage(xhr, 'Gagal menyimpan akun COA.'));
        }).always(function () {
            $btn.prop('disabled', false).html('<i class="fas fa-save mr-50"></i>Simpan Akun');
        });
    }

    function handleToggleActive(id) {
        var row = state.rows.find(function (r) {
            return Number(r.id) === Number(id);
        });
        if (!row) {
            return;
        }

        var isCurrentlyActive = Number(row.is_active || 0) === 1;
        var actionLabel = isCurrentlyActive ? 'Nonaktifkan' : 'Aktifkan';

        function executeToggle() {
            $.ajax({
                url: urls.toggleActive,
                type: 'POST',
                dataType: 'json',
                headers: csrfHeaders(),
                data: appendCsrf({ id: id })
            }).done(function (res) {
                updateToken(res);
                if (!res || !res.success) {
                    notifyError('Gagal', (res && res.messages) || 'Gagal mengubah status akun.');
                    return;
                }
                notifySuccess('Berhasil', res.messages || 'Status akun berhasil diperbarui.');
                refreshAllRowsCache().always(function () {
                    loadCoaData();
                });
            }).fail(function (xhr) {
                notifyError('Gagal', extractErrorMessage(xhr, 'Gagal mengubah status akun.'));
            });
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'question',
                title: actionLabel + ' Akun COA?',
                text: (row.no_akun || '') + ' - ' + (row.nama_akun || ''),
                showCancelButton: true,
                confirmButtonText: 'Ya, ' + actionLabel,
                cancelButtonText: 'Batal',
                confirmButtonColor: isCurrentlyActive ? '#dc2626' : '#2057a3'
            }).then(function (result) {
                if (result.isConfirmed) {
                    executeToggle();
                }
            });
        } else if (window.confirm(actionLabel + ' akun ' + row.no_akun + ' - ' + row.nama_akun + '?')) {
            executeToggle();
        }
    }

    function handleSaveMapping($btn) {
        var itemId = Number($btn.data('item-id'));
        var $row = $btn.closest('tr');
        var idCoa = $row.find('.kcoa-mapping-select').val() || '';

        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: urls.saveItemDefault,
            type: 'POST',
            dataType: 'json',
            headers: csrfHeaders(),
            data: appendCsrf({
                id_proyek: state.proyekId,
                id_item_cashout: itemId,
                id_coa: idCoa
            })
        }).done(function (res) {
            updateToken(res);
            if (!res || !res.success) {
                notifyError('Gagal', (res && res.messages) || 'Gagal menyimpan mapping default.');
                return;
            }

            var saved = res.data || {};
            state.itemDefaults = state.itemDefaults.map(function (item) {
                if (Number(item.id_item_cashout) !== itemId) {
                    return item;
                }
                return $.extend({}, item, {
                    id_coa: saved.id_coa || null,
                    no_akun: saved.no_akun || null,
                    nama_akun: saved.nama_akun || null,
                    coa_is_active: saved.id_coa ? 1 : null
                });
            });

            renderMappingTable();
            notifySuccess('Mapping Tersimpan', res.messages || 'Default COA item cashout diperbarui.');
        }).fail(function (xhr) {
            notifyError('Gagal', extractErrorMessage(xhr, 'Gagal menyimpan mapping default.'));
        }).always(function () {
            $btn.prop('disabled', false).html('<i class="fas fa-save mr-25"></i>Simpan');
        });
    }

    /* ---------------- Import Excel Modal Logic ---------------- */

    function showImportError(message) {
        $('#kcoa-import-error').text(message || 'Gagal memproses file Excel.').prop('hidden', false);
    }

    function clearImportError() {
        $('#kcoa-import-error').prop('hidden', true).empty();
    }

    function resetImportModalState() {
        state.selectedFile = null;
        state.previewResult = null;
        $('#kcoa-import-file').val('');
        $('#kcoa-import-file-info').prop('hidden', true);
        $('#kcoa-import-result').prop('hidden', true);
        $('#kcoa-import-errors-box').prop('hidden', true);
        $('#kcoa-import-errors-body').empty();
        $('#kcoa-import-preview-body').empty();
        $('#kcoa-btn-import-commit').prop('disabled', true);
        clearImportError();
    }

    function setImportFile(file) {
        clearImportError();
        if (!file) {
            return;
        }

        var name = String(file.name || '');
        if (!/\.(xlsx|xls)$/i.test(name)) {
            showImportError('Format file harus .xlsx atau .xls.');
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            showImportError('Ukuran file maksimal 10 MB.');
            return;
        }

        state.selectedFile = file;
        state.previewResult = null;
        $('#kcoa-import-file-name').text(name);
        $('#kcoa-import-file-size').text(formatBytes(file.size));
        $('#kcoa-import-file-info').prop('hidden', false);
        $('#kcoa-import-result').prop('hidden', true);
        $('#kcoa-btn-import-commit').prop('disabled', true);
    }

    function renderImportPreview(data) {
        var summary = (data && data.summary) || {};
        var errors = (data && Array.isArray(data.errors)) ? data.errors : [];
        var rows = (data && Array.isArray(data.rows)) ? data.rows : [];

        $('#kcoa-import-stat-total').text(Number(summary.total_rows || 0));
        $('#kcoa-import-stat-valid').text(Number(summary.valid_rows || 0));
        $('#kcoa-import-stat-error').text(Number(summary.error_rows || 0));
        $('#kcoa-import-stat-header').text(Number(summary.header_count || 0));
        $('#kcoa-import-stat-leaf').text(Number(summary.leaf_count || 0));

        if (errors.length > 0) {
            var errHtml = errors.map(function (err) {
                return (
                    '<tr class="table-danger">' +
                        '<td class="font-weight-bold">Baris ' + Number(err.row || 0) + '</td>' +
                        '<td class="kcoa-code">' + escapeHtml(err.no_akun || '-') + '</td>' +
                        '<td>' + escapeHtml(err.nama_akun || '-') + '</td>' +
                        '<td class="text-danger font-weight-bold">' + escapeHtml(err.message || '') + '</td>' +
                    '</tr>'
                );
            }).join('');
            $('#kcoa-import-errors-body').html(errHtml);
            $('#kcoa-import-errors-box').prop('hidden', false);
        } else {
            $('#kcoa-import-errors-body').empty();
            $('#kcoa-import-errors-box').prop('hidden', true);
        }

        if (rows.length > 0) {
            var rowsHtml = rows.map(function (row) {
                var level = Math.max(0, Number(row.level || 0));
                var isHeader = Number(row.is_header || 0) === 1;
                var jenisBadge = isHeader
                    ? '<span class="kcoa-badge kcoa-badge--header">Header</span>'
                    : '<span class="kcoa-badge kcoa-badge--leaf">Leaf</span>';
                var indentBranch = level > 0 ? '<span class="text-muted mr-25">└─</span>' : '';

                return (
                    '<tr class="' + (isHeader ? 'font-weight-bold bg-light' : '') + '" style="--kcoa-level:' + level + ';">' +
                        '<td>' + Number(row.row || 0) + '</td>' +
                        '<td class="kcoa-preview-indent kcoa-code">' + indentBranch + escapeHtml(row.no_akun || '') + '</td>' +
                        '<td>' + escapeHtml(row.nama_akun || '') + '</td>' +
                        '<td>' + (row.tipe_akun ? escapeHtml(row.tipe_akun) : '<span class="text-muted">-</span>') + '</td>' +
                        '<td>' + level + '</td>' +
                        '<td class="kcoa-code">' + (row.parent_no_akun ? escapeHtml(row.parent_no_akun) : '<span class="text-muted">-</span>') + '</td>' +
                        '<td>' + jenisBadge + '</td>' +
                    '</tr>'
                );
            }).join('');
            $('#kcoa-import-preview-body').html(rowsHtml);
            $('#kcoa-import-preview-card').prop('hidden', false);
        } else {
            $('#kcoa-import-preview-body').empty();
            $('#kcoa-import-preview-card').prop('hidden', true);
        }

        $('#kcoa-import-result').prop('hidden', false);

        var canCommit = Number(summary.valid_rows || 0) > 0 && Number(summary.error_rows || 0) === 0;
        $('#kcoa-btn-import-commit').prop('disabled', !canCommit);
    }

    function runImportPreview() {
        clearImportError();
        if (!state.selectedFile) {
            showImportError('Pilih file Excel (.xlsx / .xls) terlebih dahulu.');
            return;
        }

        var formData = new FormData();
        formData.append('file', state.selectedFile);
        if (config.csrfName && config.csrfHash) {
            formData.append(config.csrfName, config.csrfHash);
        }

        var $btn = $('#kcoa-btn-import-preview');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-25"></span>Memvalidasi...');

        $.ajax({
            url: urls.importPreview,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            headers: csrfHeaders()
        }).done(function (res) {
            updateToken(res);
            if (!res || !res.success) {
                showImportError((res && res.messages) || 'Gagal memproses file Excel.');
                return;
            }
            state.previewResult = res.data || {};
            renderImportPreview(state.previewResult);
        }).fail(function (xhr) {
            showImportError(extractErrorMessage(xhr, 'Gagal memproses file Excel.'));
        }).always(function () {
            $btn.prop('disabled', false).html('<i class="fas fa-search mr-25"></i>Preview & Validasi');
        });
    }

    function runImportCommit() {
        clearImportError();
        if (state.proyekId <= 0) {
            showImportError('Proyek wajib dipilih.');
            return;
        }
        if (!state.selectedFile || !state.previewResult) {
            showImportError('Lakukan Preview & Validasi terlebih dahulu.');
            return;
        }

        var formData = new FormData();
        formData.append('id_proyek', String(state.proyekId));
        formData.append('file', state.selectedFile);
        if (config.csrfName && config.csrfHash) {
            formData.append(config.csrfName, config.csrfHash);
        }

        var $btn = $('#kcoa-btn-import-commit');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-50"></span>Menyimpan...');

        $.ajax({
            url: urls.importCommit,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            headers: csrfHeaders()
        }).done(function (res) {
            updateToken(res);
            if (!res || !res.success) {
                showImportError((res && res.messages) || 'Gagal menyimpan import Master COA.');
                $btn.prop('disabled', false);
                return;
            }

            var d = res.data || {};
            $('#modal-coa-import').modal('hide');
            resetImportModalState();

            var infoText = 'Ditambahkan: ' + Number(d.inserted || 0) +
                ' akun, Diperbarui: ' + Number(d.updated || 0) +
                ' akun (Total: ' + Number(d.total || 0) + ').';
            notifySuccess('Import COA Berhasil', infoText);

            refreshAllRowsCache().always(function () {
                loadCoaData();
            });
        }).fail(function (xhr) {
            showImportError(extractErrorMessage(xhr, 'Gagal menyimpan import Master COA.'));
            $btn.prop('disabled', false);
        }).always(function () {
            $btn.html('<i class="fas fa-check-circle mr-50"></i>Simpan Import ke Proyek');
        });
    }

    /* ---------------- Event Bindings ---------------- */

    function bindEvents() {
        $('#kcoa-proyek-select').on('change', function () {
            state.proyekId = Number($(this).val() || 0);
            state.allRows = [];
            state.rows = [];
            state.leafOptions = [];
            state.itemDefaults = [];
            syncProjectUi();

            if (state.proyekId > 0) {
                loadCoaData();
            }
        });

        $('#kcoa-filter-search').on('input', function () {
            clearTimeout(state.searchTimer);
            state.searchTimer = setTimeout(function () {
                loadCoaData();
            }, 300);
        });

        $('#kcoa-filter-active, #kcoa-filter-header, #kcoa-filter-tipe').on('change', function () {
            loadCoaData();
        });

        $('#kcoa-btn-reset-filter').on('click', function () {
            $('#kcoa-filter-search').val('');
            $('#kcoa-filter-active').val('');
            $('#kcoa-filter-header').val('');
            $('#kcoa-filter-tipe').val('');
            loadCoaData();
        });

        $('#kcoa-btn-refresh').on('click', function () {
            loadCoaData();
        });

        $(document).on('click', '.kcoa-empty-reset-btn', function () {
            $('#kcoa-btn-reset-filter').trigger('click');
        });

        $(document).on('click', '.kcoa-empty-add-btn, #kcoa-btn-add', function () {
            openCoaFormModal(null);
        });

        $(document).on('click', '.kcoa-empty-import-btn, #kcoa-btn-import', function () {
            resetImportModalState();
            syncProjectUi();
            $('#modal-coa-import').modal('show');
        });

        $(document).on('click', '.kcoa-btn-edit', function () {
            var id = Number($(this).data('id'));
            var row = state.rows.find(function (r) {
                return Number(r.id) === id;
            });
            if (row) {
                openCoaFormModal(row);
            }
        });

        $(document).on('click', '.kcoa-btn-toggle', function () {
            handleToggleActive(Number($(this).data('id')));
        });

        $('#kcoa-form').on('submit', submitCoaForm);

        $('#kcoa-mapping-search').on('input', function () {
            renderMappingTable();
        });

        $(document).on('click', '.kcoa-btn-save-mapping', function () {
            handleSaveMapping($(this));
        });

        $('#kcoa-tab-mapping').on('shown.bs.tab', function () {
            initMappingSelect2();
        });

        /* Dropzone bindings */
        var $dropzone = $('#kcoa-import-dropzone');
        var $fileInput = $('#kcoa-import-file');

        $dropzone.on('click', function (e) {
            if ($(e.target).closest('#kcoa-import-select-file-btn').length) {
                return;
            }
            $fileInput.trigger('click');
        });

        $('#kcoa-import-select-file-btn').on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $fileInput.trigger('click');
        });

        $dropzone.on('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $fileInput.trigger('click');
            }
        });

        $dropzone.on('dragover dragenter', function (e) {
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
                setImportFile(dt.files[0]);
            }
        });

        $fileInput.on('change', function () {
            if (this.files && this.files.length > 0) {
                setImportFile(this.files[0]);
            }
        });

        $('#kcoa-import-clear-file').on('click', function () {
            resetImportModalState();
        });

        $('#kcoa-btn-import-preview').on('click', runImportPreview);
        $('#kcoa-btn-import-commit').on('click', runImportCommit);
    }

    $(function () {
        bindEvents();
        syncProjectUi();
        if (state.proyekId > 0) {
            loadCoaData();
        }
    });
})(jQuery);

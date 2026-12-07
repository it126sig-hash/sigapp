    let pmSelectedKavling = null;
    const pmSelectedKavlingsMap = new Map();
    let pmHistoryOffset = 0;
    let pmCatatanPage = 1;
    let pmCatatanHistorySeq = 0;

    function pmEscape(value) {
        return $("<div>").text(value == null || value === "" ? "-" : value).html();
    }

    function pmEscapeText(value) {
        if (value === null || value === undefined) return "";
        return $("<div>").text(String(value)).html();
    }

    function pmUpdateCsrf(token) {
        if (!token) return;
        if (typeof csrfHash !== "undefined") {
            csrfHash = token;
        }
        if (typeof csrfName !== "undefined" && csrfName) {
            $('input[name="' + csrfName + '"]').val(token);
        }
    }

    function pmFormatDate(value) {
        if (!value || value === "0000-00-00") return "-";
        if (typeof format_date === "function") return format_date(value);
        return value;
    }

    function pmSetFlatpickrValue(selector, value) {
        const input = document.querySelector(selector);
        if (!input) return;
        if (input._flatpickr) {
            input._flatpickr.setDate(value || null, false);
        } else {
            input.value = value || "";
        }
    }

    function pmKavlingText(item) {
        const tipe = [item.no_tipe_rumah, item.tipe_rumah].filter(Boolean).join(" - ");
        const konsumen = item.nama_konsumen || "-";
        return `${item.nama_jalan || "-"} No ${item.no_kavling || "-"}: ${konsumen}${tipe ? " (" + tipe + ")" : ""}`;
    }

    function pmResetUploads() {
        const categories = $(".pm-upload-form").map(function() {
            return $(this).data("category");
        }).get();
        categories.forEach(function(category) {
            const input = document.getElementById(category);
            if (input) input.value = "";
            $("#list_" + category).html("");
            $("#label_" + category).html("Bisa lebih dari 1 foto");
        });
        window.produksiUploadFileStore = {};
    }

    function pmSyncWorkspaceMode() {
        const selected = Array.from(pmSelectedKavlingsMap.values());
        if (selected.length === 0) {
            pmSelectedKavling = null;
            $("#pm-empty-state").removeClass("d-none");
            $("#pm-workspace").addClass("d-none");
            $("#pm-batch-workspace").addClass("d-none");
            return;
        }

        if (selected.length === 1) {
            pmSelectedKavling = selected[0];
            $("#pm-empty-state").addClass("d-none");
            $("#pm-batch-workspace").addClass("d-none");
            $("#pm-workspace").removeClass("d-none");
            pmLoadProduksi();
            return;
        }

        pmSelectedKavling = null;
        $("#pm-empty-state").addClass("d-none");
        $("#pm-workspace").addClass("d-none");
        $("#pm-batch-workspace").removeClass("d-none");
        pmRenderBatchSelection(selected);
    }

    function pmRenderBatchSelection(selected) {
        const list = Array.isArray(selected) ? selected : [];
        $("#pm-batch-count").text(list.length + " Kavling Dipilih");
        const chipsHtml = list.map(function(item) {
            return `<span class="pm-batch-chip">${pmEscapeText(pmKavlingText(item))}</span>`;
        }).join("");
        $("#pm-batch-chips").html(chipsHtml);
    }

    function pmRenderLatestNote(latestNote, fallbackText) {
        const $box = $("#pm-latest-note-box");
        if (!$box.length) return;

        if (latestNote && typeof latestNote === "object" && String(latestNote.catatan || "").trim() !== "") {
            const timeText = latestNote.created_at_formatted || pmFormatDate(latestNote.created_at);
            const authorText = latestNote.author_name || latestNote.author_username || "-";
            const batchBadge = latestNote.batch_uuid
                ? '<span class="scn-batch-badge mr-25"><i class="fas fa-layer-group"></i> Batch</span>'
                : "";
            $box.removeClass("is-empty").html(`
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-25" style="gap:.25rem;">
                    <span class="font-weight-bold text-primary small">Catatan Terakhir Produksi</span>
                    <div>${batchBadge}<span class="text-muted small">${pmEscapeText(timeText)}</span></div>
                </div>
                <div class="pm-latest-note-text">${pmEscapeText(latestNote.catatan)}</div>
                <div class="pm-latest-note-meta">Oleh: <strong>${pmEscapeText(authorText)}</strong></div>
            `);
            return;
        }

        const fb = String(fallbackText || "").trim();
        if (fb) {
            $box.removeClass("is-empty").html(`
                <div class="font-weight-bold text-primary small mb-25">Catatan Terakhir Produksi</div>
                <div class="pm-latest-note-text">${pmEscapeText(fb)}</div>
            `);
            return;
        }

        $box.addClass("is-empty").text("Belum ada catatan produksi.");
    }

    function pmPopulateProgress(data) {
        const r = data || {};
        const progress = r.progres_bangunan || 0;
        $("#pm-form-id-kavling").val(pmSelectedKavling.id_kavling);
        $("#pm-form-id-produksi").val(pmSelectedKavling.id_produksi || r.id_produksi || "");
        $("#pm-progres-bangunan").val(progress);
        $("#pm-progres-label, #pm-summary-progress").text(progress);
        $("#pm-keterangan").val(r.keterangan || "");
        $("#pm-catatan-baru").val("");
        if ($("#pm-latest-note-box").data("catatan-loaded") !== true) {
            pmRenderLatestNote(null, r.keterangan || "");
        }

        pmSetFlatpickrValue("#pm-tanggal-pembangunan", r.tanggal_pembangunan || "");
        pmSetFlatpickrValue("#pm-tanggal-rencana", r.tanggal_rencana_selesai_pembangunan || "");
        pmSetFlatpickrValue("#pm-tanggal-selesai", r.tanggal_selesai_pembangunan || "");
        $("#pm-tanggal-pembangunan-old").val(r.tanggal_pembangunan || "");
        $("#pm-tanggal-rencana-old").val(r.tanggal_rencana_selesai_pembangunan || "");
        $("#pm-tanggal-selesai-old").val(r.tanggal_selesai_pembangunan || "");

        $("#pm-listrik-jenis").val(r.listrik_jenis || "PLN");
        $("#pm-listrik-pln").val(r.listrik_pln || "");
        $("#pm-air-jenis").val(r.air_jenis || "Air Tanah");
        $("#pm-air-pdam-no").val(r.air_pdam_no || "");
        $("#pm-preserve-bp").val(r.bp || "");
        $("#pm-preserve-st-jalan").val(r.st_jalan || "");
        $("#pm-preserve-st-saluran").val(r.st_saluran || "");
        $("#pm-preserve-st-air").val(r.st_air || "");
        $("#pm-preserve-lpa-tanggal").val(r.lpa_tanggal || "");
        $("#pm-preserve-listrik-disediakan-no").val(r.listrik_disediakan_no || "");
        $("#pm-preserve-listrik-disediakan-tanggal").val(r.listrik_disediakan_tanggal || "");
        $("#pm-preserve-air-deskripsi-unit").val(r.air_deskripsi_unit || "");
        $("#pm-preserve-sumurbor").val(r.sumurbor || "");
        $("#pm-preserve-sumurbor-keterangan").val(r.sumurbor_keterangan || "");
        $("#pm-preserve-sumurbor-tanggal").val(r.sumurbor_tanggal || "");

        ["st_0", "st_25", "st_50", "st_75", "st_100", "lpa", "slo"].forEach(function(field) {
            $("#pm-" + field.replace(/_/g, "-")).prop("checked", String(r[field] || "") === "1");
        });
    }

    function pmRenderFiles(files) {
        const $list = $("#pm-file-list");
        if (!files || files.length === 0) {
            $list.html('<div class="text-muted">Belum ada foto tersimpan.</div>');
            return;
        }

        const html = files.map(function(file) {
            const title = file.file_keterangan || file.kategori || file.file_name || "Foto";
            const coordinate = file.foto_lat && file.foto_lng ? `${Number(file.foto_lat).toFixed(6)}, ${Number(file.foto_lng).toFixed(6)}` : "-, -";
            const preview = file.thumbnail_url || file.access_url || file_url("file_produksi", file.id);
            const href = file.access_url || file_url("file_produksi", file.id);
            return `
                <div class="produksi-mobile-file-tile">
                    <a class="produksi-mobile-file-preview" href="${pmEscape(href)}" target="_blank">
                        <img src="${pmEscape(preview)}" alt="">
                    </a>
                    <div class="produksi-mobile-file-body">
                        <div class="produksi-mobile-file-title">${pmEscape(title)}</div>
                        <div class="produksi-mobile-file-meta">${pmEscape(file.kategori || "-")}</div>
                        <div class="produksi-mobile-file-meta">Tanggal foto: ${pmEscape(pmFormatDate(file.tgl_capture))}</div>
                        <div class="produksi-mobile-file-meta">Titik koordinat: ${pmEscape(coordinate)}</div>
                    </div>
                </div>
            `;
        }).join("");
        $list.html(html);
    }

    function pmRenderHistory(history, append, meta) {
        const $list = $("#pm-history-list");
        if (!append) $list.html("");
        if (!history || history.length === 0) {
            if (!append) $list.html('<div class="text-muted">Belum ada riwayat.</div>');
        } else {
            $list.append(history.map(function(item) {
                return `
                    <div class="produksi-mobile-history-item">
                        <div class="produksi-mobile-history-title">${pmEscape(item.summary || "Data produksi diperbarui")}</div>
                        <div class="produksi-mobile-history-meta">${pmEscape(pmFormatDate(item.created_at))} oleh ${pmEscape(item.username || "-")}</div>
                    </div>
                `;
            }).join(""));
        }

        pmHistoryOffset = meta ? (meta.history_next_offset || 0) : 0;
        $("#pm-history-more").toggleClass("d-none", !(meta && meta.history_has_more));
    }

    function pmLoadHistory(append) {
        if (!pmSelectedKavling) return;
        $.ajax({
            url: base_url + "api/produksi/history",
            type: "post",
            dataType: "json",
            data: {
                [csrfName]: csrfHash,
                id_kavling: pmSelectedKavling.id_kavling,
                history_limit: pmConfig.historyLimit,
                history_offset: append ? pmHistoryOffset : 0
            },
            success: function(response) {
                pmUpdateCsrf(response.token);
                pmRenderHistory(response.history || [], append, response);
            },
            error: function() {
                $("#pm-history-list").html('<div class="text-danger">Gagal memuat riwayat.</div>');
            }
        });
    }

    function pmRenderCatatanHistory(data, append) {
        const $list = $("#pm-catatan-history-list");
        const items = Array.isArray(data && data.items) ? data.items : [];
        const meta = (data && data.meta) ? data.meta : {};
        const page = Number(meta.page || 1);
        const totalPages = Number(meta.total_pages || 0);

        if (!append) {
            $list.empty();
        }

        if (items.length === 0 && !append) {
            $list.html('<div class="text-muted">Belum ada catatan produksi.</div>');
        } else {
            const html = items.map(function(item) {
                const timeText = item.created_at_formatted || pmFormatDate(item.created_at);
                const authorText = item.author_name || item.author_username || "-";
                const batchBadge = item.batch_uuid
                    ? '<span class="scn-batch-badge mr-25"><i class="fas fa-layer-group"></i> Batch</span>'
                    : "";
                return `
                    <div class="pm-catatan-history-item">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-25" style="gap:.25rem;">
                            <div>${batchBadge}</div>
                            <span class="text-muted small">${pmEscapeText(timeText)}</span>
                        </div>
                        <div class="pm-catatan-history-text">${pmEscapeText(item.catatan || "")}</div>
                        <div class="produksi-mobile-history-meta">Oleh: <strong>${pmEscapeText(authorText)}</strong></div>
                    </div>
                `;
            }).join("");
            $list.append(html);
        }

        pmCatatanPage = page;
        $("#pm-catatan-history-more").toggleClass("d-none", !(totalPages > 0 && page < totalPages));
    }

    function pmLoadCatatanHistory(append) {
        if (!pmSelectedKavling) return;
        const targetId = Number(pmSelectedKavling.id_kavling || 0);
        if (!targetId) return;

        const nextPage = append ? (pmCatatanPage + 1) : 1;
        const seq = ++pmCatatanHistorySeq;
        if (!append) {
            $("#pm-catatan-history-list").html('<div class="text-muted"><i class="fa fa-spinner fa-spin mr-25"></i>Memuat riwayat catatan...</div>');
            $("#pm-catatan-history-more").addClass("d-none");
        }

        $.ajax({
            url: base_url + "api/catatan-kavling/" + encodeURIComponent(targetId) + "?departemen=produksi&page=" + encodeURIComponent(nextPage) + "&per_page=8",
            type: "GET",
            dataType: "json",
            success: function(response) {
                if (seq !== pmCatatanHistorySeq || !pmSelectedKavling || Number(pmSelectedKavling.id_kavling) !== targetId) {
                    return;
                }
                if (response && response.token) pmUpdateCsrf(response.token);
                const data = (response && response.data) ? response.data : {};
                $("#pm-latest-note-box").data("catatan-loaded", true);
                const latestMap = data.latest_notes && typeof data.latest_notes === "object" ? data.latest_notes : {};
                pmRenderLatestNote(latestMap.produksi || null, $("#pm-keterangan").val() || "");
                pmRenderCatatanHistory(data, append);
            },
            error: function() {
                if (!append) {
                    $("#pm-catatan-history-list").html('<div class="text-danger">Gagal memuat riwayat catatan.</div>');
                }
            }
        });
    }

    function pmLoadProduksi() {
        if (!pmSelectedKavling) return;
        pmResetUploads();
        $("#pm-latest-note-box").data("catatan-loaded", false).addClass("is-empty").text("Memuat catatan terakhir...");
        $("#pm-summary-title").text(pmKavlingText(pmSelectedKavling));
        $("#pm-summary-meta").text([pmSelectedKavling.no_tipe_rumah, pmSelectedKavling.tipe_rumah].filter(Boolean).join(" - ") || "-");
        $("#pm-summary-konsumen").text(pmSelectedKavling.nama_konsumen || "-");

        $.ajax({
            url: base_url + "api/produksi/get_data_by_id",
            type: "post",
            dataType: "json",
            data: {
                [csrfName]: csrfHash,
                id_kavling: pmSelectedKavling.id_kavling,
                id_produksi: pmSelectedKavling.id_produksi || ""
            },
            beforeSend: function() {
                loading(true);
            },
            success: function(response) {
                loading(false);
                pmUpdateCsrf(response.token);
                pmPopulateProgress(response);
                pmRenderFiles(response.files || []);
                pmLoadCatatanHistory(false);
                pmLoadHistory(false);
            },
            error: function() {
                loading(false);
                Swal.fire("Error", "Gagal memuat data produksi", "error");
            }
        });
    }

    function pmSelectInitialKavling(idKavling) {
        if (!idKavling) return;
        $.ajax({
            url: base_url + "api/produksi/getKavling",
            type: "post",
            dataType: "json",
            data: {
                [csrfName]: csrfHash,
                id_proyek: pmConfig.idProyek,
                id_kavling: idKavling
            },
            success: function(response) {
                pmUpdateCsrf(response.token);
                const item = response.data && response.data[0] ? response.data[0] : null;
                if (!item) return;
                const key = String(item.id_kavling);
                pmSelectedKavlingsMap.clear();
                pmSelectedKavlingsMap.set(Number(item.id_kavling), item);
                const option = new Option(pmKavlingText(item), key, true, true);
                $("#pm-id-kavling").empty().append(option).trigger("change.select2");
                pmSyncWorkspaceMode();
            }
        });
    }

    function pmSaveProgress() {
        if (!pmSelectedKavling) {
            Swal.fire("Error", "Pilih kavling terlebih dahulu", "error");
            return;
        }

        const formData = new FormData(document.getElementById("pm-progress-form"));
        const newCatatan = $.trim($("#pm-catatan-baru").val() || "");
        if (newCatatan !== "") {
            formData.set("produksi_keterangan", newCatatan);
        }
        formData.append(csrfName, csrfHash);

        $.ajax({
            url: base_url + "api/produksi/save",
            type: "post",
            data: formData,
            processData: false,
            contentType: false,
            dataType: "json",
            beforeSend: function() {
                simpanBtn("#pm-save-progress", true);
            },
            success: function(response) {
                pmUpdateCsrf(response.token);
                simpanBtn("#pm-save-progress", false);
                if (response.success === true) {
                    Swal.fire("Berhasil", response.messages || "Data produksi tersimpan", "success");
                    pmLoadProduksi();
                } else {
                    Swal.fire("Error", response.messages || "Gagal menyimpan data", "error");
                }
            },
            error: function() {
                simpanBtn("#pm-save-progress", false);
                Swal.fire("Error", "Gagal menyimpan data produksi", "error");
            }
        });
    }

    function pmAppendSingleCatatan() {
        if (!pmSelectedKavling) {
            Swal.fire("Error", "Pilih kavling terlebih dahulu", "error");
            return;
        }
        const catatan = $.trim($("#pm-catatan-baru").val() || "");
        if (!catatan) {
            $("#pm-catatan-baru").focus();
            Swal.fire("Peringatan", "Tulis catatan baru terlebih dahulu.", "warning");
            return;
        }

        const $btn = $("#pm-btn-append-catatan");
        $btn.prop("disabled", true).html('<i class="fa fa-spinner fa-spin mr-25"></i>Menyimpan...');

        const payload = {
            departemen: "produksi",
            id_kavling: [Number(pmSelectedKavling.id_kavling)],
            catatan: catatan,
            konteks: "progress"
        };
        if (typeof csrfName !== "undefined" && csrfName && typeof csrfHash !== "undefined") {
            payload[csrfName] = csrfHash;
        }

        $.ajax({
            url: base_url + "api/catatan-kavling",
            type: "POST",
            contentType: "application/json; charset=utf-8",
            headers: typeof csrfHash !== "undefined" && csrfHash ? { "X-CSRF-TOKEN": csrfHash } : {},
            data: JSON.stringify(payload),
            dataType: "json",
            success: function(response) {
                if (response && response.token) pmUpdateCsrf(response.token);
                $("#pm-catatan-baru").val("");
                $("#pm-keterangan").val(catatan);
                pmLoadCatatanHistory(false);
                pmLoadHistory(false);
                Swal.fire("Berhasil", (response && response.messages) || "Catatan produksi ditambahkan", "success");
            },
            error: function(xhr) {
                const resp = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
                if (resp.token) pmUpdateCsrf(resp.token);
                Swal.fire("Error", resp.messages || "Gagal menyimpan catatan produksi", "error");
            },
            complete: function() {
                $btn.prop("disabled", false).html('<i class="fas fa-plus mr-25"></i>Tambah Catatan');
            }
        });
    }

    function pmSaveBatchCatatan() {
        const selected = Array.from(pmSelectedKavlingsMap.values());
        const ids = selected.map(function(item) { return Number(item.id_kavling); }).filter(Boolean);
        const catatan = $.trim($("#pm-batch-catatan").val() || "");

        if (ids.length === 0) {
            Swal.fire("Peringatan", "Pilih minimal 1 kavling terlebih dahulu.", "warning");
            return;
        }
        if (!catatan) {
            $("#pm-batch-catatan").focus();
            Swal.fire("Peringatan", "Tulis catatan produksi terlebih dahulu.", "warning");
            return;
        }

        const $btn = $("#pm-batch-save-catatan");
        $btn.prop("disabled", true).html('<i class="fa fa-spinner fa-spin mr-50"></i>Menyimpan...');

        const payload = {
            departemen: "produksi",
            id_kavling: ids,
            catatan: catatan,
            konteks: "progress"
        };
        if (typeof csrfName !== "undefined" && csrfName && typeof csrfHash !== "undefined") {
            payload[csrfName] = csrfHash;
        }

        $.ajax({
            url: base_url + "api/catatan-kavling",
            type: "POST",
            contentType: "application/json; charset=utf-8",
            headers: typeof csrfHash !== "undefined" && csrfHash ? { "X-CSRF-TOKEN": csrfHash } : {},
            data: JSON.stringify(payload),
            dataType: "json",
            success: function(response) {
                if (response && response.token) pmUpdateCsrf(response.token);
                const count = (response && response.data && response.data.count) ? response.data.count : ids.length;
                $("#pm-batch-catatan").val("");
                Swal.fire("Berhasil", `Catatan berhasil dicatat untuk ${count} kavling.`, "success");
            },
            error: function(xhr) {
                const resp = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
                if (resp.token) pmUpdateCsrf(resp.token);
                Swal.fire("Error", resp.messages || "Gagal menyimpan catatan multi-kavling", "error");
            },
            complete: function() {
                $btn.prop("disabled", false).html('<i class="fas fa-save mr-50"></i>Simpan Catatan ke Semua Kavling');
            }
        });
    }

    function pmUploadCategory(form) {
        if (!pmSelectedKavling) {
            Swal.fire("Error", "Pilih kavling terlebih dahulu", "error");
            return;
        }

        const category = $(form).data("category");
        const input = document.getElementById(category);
        if (!input || input.files.length === 0) {
            Swal.fire("Error", "Pilih minimal 1 foto", "error");
            return;
        }

        const formData = new FormData(form);
        formData.append(csrfName, csrfHash);
        formData.append("id_kavling", pmSelectedKavling.id_kavling);
        formData.append("id_produksi", $("#pm-form-id-produksi").val() || pmSelectedKavling.id_produksi || "");

        $.ajax({
            url: base_url + "api/produksi/upload-mobile",
            type: "post",
            data: formData,
            processData: false,
            contentType: false,
            dataType: "json",
            beforeSend: function() {
                $(form).find(".pm-upload-btn").prop("disabled", true).html('Mengunggah <i class="fa fa-spinner fa-spin"></i>');
            },
            success: function(response) {
                pmUpdateCsrf(response.token);
                $(form).find(".pm-upload-btn").prop("disabled", false).html('<i class="fas fa-cloud-upload-alt mr-50"></i>Upload');
                if (response.success === true) {
                    Swal.fire("Berhasil", response.messages || "Foto berhasil diunggah", "success");
                    pmResetUploads();
                    pmRenderFiles(response.files || []);
                    pmLoadHistory(false);
                } else {
                    Swal.fire("Error", response.messages || "Gagal upload foto", "error");
                }
            },
            error: function() {
                $(form).find(".pm-upload-btn").prop("disabled", false).html('<i class="fas fa-cloud-upload-alt mr-50"></i>Upload');
                Swal.fire("Error", "Gagal upload foto", "error");
            }
        });
    }

    $(function() {
        $("#pm-id-kavling").select2({
            placeholder: "Cari jalan, nomor kavling, atau konsumen (bisa pilih >1)",
            allowClear: true,
            width: "100%",
            ajax: {
                url: base_url + "api/produksi/getKavling",
                dataType: "json",
                delay: 250,
                method: "post",
                data: function(params) {
                    return {
                        [csrfName]: csrfHash,
                        search: params.term,
                        id_proyek: pmConfig.idProyek
                    };
                },
                processResults: function(response) {
                    pmUpdateCsrf(response.token);
                    return {
                        results: (response.data || []).map(function(item) {
                            return {
                                id: String(item.id_kavling),
                                text: pmKavlingText(item),
                                raw: item
                            };
                        })
                    };
                },
                cache: true
            }
        }).on("select2:select", function(event) {
            const raw = event.params && event.params.data ? event.params.data.raw : null;
            if (raw && raw.id_kavling) {
                pmSelectedKavlingsMap.set(Number(raw.id_kavling), raw);
            }
            pmSyncWorkspaceMode();
        }).on("select2:unselect", function(event) {
            const idVal = event.params && event.params.data ? Number(event.params.data.id) : 0;
            if (idVal > 0) {
                pmSelectedKavlingsMap.delete(idVal);
            }
            pmSyncWorkspaceMode();
        }).on("select2:clear", function() {
            pmSelectedKavlingsMap.clear();
            pmSyncWorkspaceMode();
        });

        $("#pm-progres-bangunan").on("input", function() {
            $("#pm-progres-label, #pm-summary-progress").text(this.value || 0);
        });

        $("#pm-save-progress").on("click", pmSaveProgress);
        $("#pm-btn-append-catatan").on("click", pmAppendSingleCatatan);
        $("#pm-batch-catatan-form").on("submit", function(event) {
            event.preventDefault();
            pmSaveBatchCatatan();
        });
        $(".pm-upload-form").on("submit", function(event) {
            event.preventDefault();
            pmUploadCategory(this);
        });
        $("#pm-catatan-history-more").on("click", function() {
            pmLoadCatatanHistory(true);
        });
        $("#pm-history-more").on("click", function() {
            pmLoadHistory(true);
        });

        if (typeof initFlatpickrHumanFriendly === "function") {
            initFlatpickrHumanFriendly(document);
        }

        pmSelectInitialKavling(pmConfig.initialIdKavling);
    });

function siteplanActiveProyekName() {
    if (typeof dt_proyek === 'object' && dt_proyek && dt_proyek.nama_proyek) {
        return dt_proyek.nama_proyek;
    }
    if (window.SIGAPP && window.SIGAPP.activeProyekName) {
        return window.SIGAPP.activeProyekName;
    }
    return '';
}

function lihat_detail() {
        if (editdtt.length == 0) {
            Swal.fire({

                icon: 'error',
                title: "Terjadi Kesalahan.",
                text: "Tidak ada kavling yang dipilih",
                showConfirmButton: false,
            });
            return;
        }
        last_update("#last_update_legal, #last_update_mkdt, #last_update_keuangan, #last_update_prod")
        var sh = editdtt[0],
            id_kavling = sh.id.substr(3);

        // $("#fm-detail")[0].reset();
        $('#fm-detail input,#fm-detail select').val('');
        $("#tb-data-tagihan-detail").html("");

        if (sh.data.tipe == 'kavling') {
            return detail_kavling(sh, id_kavling)
        } else {
            return detail_others(sh)
        }
    }

    function detail_others(sh, explicitIdOthers) {
        const $modal = $("#modal_othersdetail");
        const idOthers = Number(
            explicitIdOthers
            || (sh && sh.data && sh.data.id)
            || String(sh && sh.id ? sh.id : (editdtt[0] ? editdtt[0].id : "")).replace(/^others/, "")
        ) || 0;
        const tipe = sh && sh.data && sh.data.tipe ? String(sh.data.tipe).toLowerCase() : "";

        $("#f_detail_progres_jalan").val(0);
        $modal.find(".t_luas_planning, .t_keterangan_planning, .t_luas_legal, .t_keterangan_legal, .t_luas_produksi, .t_keterangan_produksi").html("-");
        $modal.find(".r_progres").html("0");
        $modal.find(".detail-progres-badge").removeClass("is-done is-partial is-zero").addClass("is-zero");
        $("#detail_jalan_segments_wrap").addClass("d-none");
        $("#detail_jalan_segments_list").empty();
        $("#detail_produksi_jalan_history_wrap").addClass("d-none");
        resetProduksiJalanHistoryTimeline("#detail_produksi_jalan_history");

        $.ajax({
            url: base_url + 'siteplan/get_others',
            type: 'post',
            data: {
                [csrfName]: csrfHash,
                id_kavling: idOthers,
                history_limit: 200,
                history_offset: 0
            },
            dataType: 'json',
            success: function(r) {
                if (r && r.token) csrfHash = r.token;

                if (r && r.data && r.data[0]) {
                    let d = r.data[0],
                        progres = Math.max(0, Math.min(100, Math.round(Number(d.progres) || 0)));

                    if (d.planning_luas) {
                        $modal.find(".t_luas_planning").html(escapeProduksiJalanHistoryValue(d.planning_luas) + " m&sup2; (" + escapeProduksiJalanHistoryValue(d.planning_edit || "-") + ": " + format_datetime(d.planning_updated_at) + ")");
                        $modal.find(".t_keterangan_planning").html(escapeProduksiJalanHistoryValue(d.planning_keterangan || "-"));
                    }

                    if (d.legal_luas) {
                        $modal.find(".t_luas_legal").html(escapeProduksiJalanHistoryValue(d.legal_luas) + " m&sup2; (" + escapeProduksiJalanHistoryValue(d.legal_edit || "-") + ": " + format_datetime(d.legal_updated_at) + ")");
                        $modal.find(".t_keterangan_legal").html(escapeProduksiJalanHistoryValue(d.legal_keterangan || "-"));
                    }

                    if (d.produksi_luas) {
                        $modal.find(".t_luas_produksi").html(escapeProduksiJalanHistoryValue(d.produksi_luas) + " m&sup2; (" + escapeProduksiJalanHistoryValue(d.produksi_edit || "-") + ": " + format_datetime(d.produksi_updated_at) + ")");
                        $modal.find(".t_keterangan_produksi").html(escapeProduksiJalanHistoryValue(d.produksi_keterangan || "-"));
                    }

                    $("#f_detail_progres_jalan").val(progres);
                    $modal.find(".r_progres").html(String(progres));
                    const badgeCls = progres >= 100 ? "is-done" : (progres > 0 ? "is-partial" : "is-zero");
                    $modal.find(".detail-progres-badge").removeClass("is-done is-partial is-zero").addClass(badgeCls);

                    const isJalan = String(d.tipe || tipe).toLowerCase() === "jalan";
                    $("#detail_jalan_segments_wrap").toggleClass("d-none", !isJalan);
                    if (isJalan) {
                        renderDetailJalanSegments(Array.isArray(d.segments) ? d.segments : []);
                        renderDetailJalanHistoryCards(
                            "#detail_produksi_jalan_history",
                            Array.isArray(d.segments) ? d.segments : [],
                            Array.isArray(r.history) ? r.history : []
                        );
                    }

                    $("#detail_produksi_jalan_history_wrap").toggleClass("d-none", !isJalan);
                }
            },
            error: function(xhr) {
                if (xhr && xhr.responseJSON && xhr.responseJSON.token) {
                    csrfHash = xhr.responseJSON.token;
                }
                Swal.fire({
                    icon: 'error',
                    title: "Terjadi kesalahan",
                    showConfirmButton: false,
                    timer: 1500
                });
            }
        });

        const proyekName = siteplanActiveProyekName();
        const titleTarget = (sh && sh.data && (sh.data.nama_jalan || sh.data.nama)) || "-";
        $("#label_detail_others").html(
            (proyekName ? "<b>" + escapeProduksiJalanHistoryValue(proyekName) + "</b><br/>" : "") +
            "<span class='capitalize'>" + escapeProduksiJalanHistoryValue(tipe || "Area") + "</span>: " +
            escapeProduksiJalanHistoryValue(titleTarget)
        );
        $modal.modal({
            backdrop: 'static',
            keyboard: false
        });
    }

    function renderDetailJalanSegments(segments) {
        const $list = $("#detail_jalan_segments_list").empty();
        if (!Array.isArray(segments) || segments.length === 0) {
            $list.html('<div class="text-muted small">Belum ada segmen progres jalan yang tercatat.</div>');
            return;
        }

        segments.forEach(function(seg) {
            const prog = Math.max(0, Math.min(100, Math.round(Number(seg.progres) || 0)));
            const cls = prog >= 100 ? "is-done" : (prog > 0 ? "is-partial" : "is-zero");
            const color = prog >= 100 ? "#28c76f" : (prog > 0 ? "#ff9f43" : "#6c757d");
            const nama = seg.nama_segmen || ("Segmen " + (seg.titik_awal ?? 0) + "% - " + (seg.titik_akhir ?? 0) + "%");
            const job = seg.jenis_pekerjaan ? '<span class="prod-seg-job-pill">' + escapeProduksiJalanHistoryValue(seg.jenis_pekerjaan) + '</span>' : '';

            const metaParts = [];
            if (seg.produksi_luas) metaParts.push("Luas: " + escapeProduksiJalanHistoryValue(seg.produksi_luas));
            if (seg.keterangan) metaParts.push(escapeProduksiJalanHistoryValue(seg.keterangan));

            $list.append(
                '<div class="prod-jalan-segment-item ' + cls + '">' +
                    '<div class="d-flex flex-wrap align-items-center mb-25" style="gap:.35rem;">' +
                        '<strong>' + escapeProduksiJalanHistoryValue(nama) + '</strong>' +
                        '<span class="prod-seg-range-pill">' + Number(seg.titik_awal ?? 0) + '% &rarr; ' + Number(seg.titik_akhir ?? 0) + '%</span>' +
                        job +
                    '</div>' +
                    '<div class="d-flex align-items-center" style="gap:.6rem;">' +
                        '<div class="prod-seg-item-progress flex-grow-1">' +
                            '<div style="width:' + prog + '%;height:100%;background:' + color + ';"></div>' +
                        '</div>' +
                        '<span class="font-weight-bold small" style="color:' + color + ';min-width:38px;text-align:right;">' + prog + '%</span>' +
                    '</div>' +
                    (metaParts.length ? '<div class="text-muted small mt-25">' + metaParts.join(' &bull; ') + '</div>' : '') +
                '</div>'
            );
        });
    }

    function renderDetailJalanHistoryItemHtml(item) {
        let photos = "";
        $.each(item.foto_urls || [], function(fotoIndex, url) {
            const safeUrl = detailSafeUrl(url);
            if (!safeUrl) return;
            const escapedUrl = escapeProduksiJalanHistoryValue(safeUrl);
            photos +=
                '<a href="' + escapedUrl + '" target="_blank" rel="noopener" class="mr-50 mb-50 d-inline-block">' +
                '<img src="' + escapedUrl + '" class="img-thumbnail produksi-jalan-timeline-photo" alt="Foto progres jalan" />' +
                '</a>';
        });

        const hasRange = item.titik_awal !== null && item.titik_awal !== undefined
            && item.titik_akhir !== null && item.titik_akhir !== undefined;
        const rangeBadge = hasRange
            ? '<span class="prod-seg-range-pill mr-50">' + Number(item.titik_awal) + '% &ndash; ' + Number(item.titik_akhir) + '%</span>'
            : '';
        const jobBadge = item.jenis_pekerjaan
            ? '<span class="prod-seg-job-pill mr-50">' + escapeProduksiJalanHistoryValue(item.jenis_pekerjaan) + '</span>'
            : '';
        const progresVal = item.progres !== null && item.progres !== undefined ? item.progres : 0;

        return (
            '<div class="produksi-jalan-timeline-item">' +
                '<div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:.4rem;">' +
                    '<div class="produksi-jalan-timeline-title d-flex flex-wrap align-items-center">' +
                        rangeBadge + jobBadge + '<span>Progres ' + escapeProduksiJalanHistoryValue(progresVal) + '%</span>' +
                    '</div>' +
                    '<div class="produksi-jalan-timeline-meta">' + escapeProduksiJalanHistoryValue(format_datetime(item.created_at)) + '</div>' +
                '</div>' +
                '<div class="produksi-jalan-timeline-meta mb-50">Oleh: ' +
                    escapeProduksiJalanHistoryValue(item.username || '-') +
                    (item.produksi_luas ? (' &bull; Luas: ' + escapeProduksiJalanHistoryValue(item.produksi_luas)) : '') +
                '</div>' +
                '<div class="small">' + escapeProduksiJalanHistoryValue(item.keterangan || '-') + '</div>' +
                (photos ? '<div class="mt-75">' + photos + '</div>' : '') +
            '</div>'
        );
    }

    function renderDetailJalanHistoryCards(targetSelector, segments, history) {
        const $target = $(targetSelector);
        if (!$target.length) return;

        const segmentList = Array.isArray(segments) ? segments : [];
        const historyList = Array.isArray(history) ? history : [];

        const activeGroups = [];
        const archivedGroups = [];
        let generalGroup = null;
        const groupMap = {};

        segmentList.forEach(function(seg) {
            const segId = Number(seg && seg.id ? seg.id : 0);
            if (segId <= 0) return;
            const key = String(segId);
            const hasStart = seg.titik_awal !== null && seg.titik_awal !== undefined;
            const hasEnd = seg.titik_akhir !== null && seg.titik_akhir !== undefined;
            const start = hasStart ? Math.round(Number(seg.titik_awal) || 0) : null;
            const end = hasEnd ? Math.round(Number(seg.titik_akhir) || 0) : null;
            const progres = Math.max(0, Math.min(100, Math.round(Number(seg.progres) || 0)));
            const nama = seg.nama_segmen || (hasStart && hasEnd ? ("Segmen " + start + "% - " + end + "%") : ("Tahap #" + key));

            const group = {
                key: key,
                nama: nama,
                titik_awal: start,
                titik_akhir: end,
                jenis_pekerjaan: seg.jenis_pekerjaan || "",
                progres: progres,
                isArchived: false,
                isGeneral: false,
                items: [],
            };
            groupMap[key] = group;
            activeGroups.push(group);
        });

        historyList.forEach(function(item) {
            const rawId = item && item.id_segmen !== null && item.id_segmen !== undefined && String(item.id_segmen).trim() !== ""
                ? Number(item.id_segmen)
                : 0;
            const key = rawId > 0 ? String(rawId) : "__general__";

            if (!groupMap[key]) {
                if (key === "__general__") {
                    generalGroup = {
                        key: key,
                        nama: "Riwayat Umum / Tanpa Tahap",
                        titik_awal: null,
                        titik_akhir: null,
                        jenis_pekerjaan: "",
                        progres: null,
                        isArchived: false,
                        isGeneral: true,
                        items: [],
                    };
                    groupMap[key] = generalGroup;
                } else {
                    const hasStart = item.titik_awal !== null && item.titik_awal !== undefined;
                    const hasEnd = item.titik_akhir !== null && item.titik_akhir !== undefined;
                    const start = hasStart ? Math.round(Number(item.titik_awal) || 0) : null;
                    const end = hasEnd ? Math.round(Number(item.titik_akhir) || 0) : null;
                    const progres = item.progres !== null && item.progres !== undefined
                        ? Math.max(0, Math.min(100, Math.round(Number(item.progres) || 0)))
                        : null;
                    const archivedGroup = {
                        key: key,
                        nama: item.nama_segmen || (hasStart && hasEnd ? ("Segmen " + start + "% - " + end + "%") : ("Segmen #" + key)),
                        titik_awal: start,
                        titik_akhir: end,
                        jenis_pekerjaan: item.jenis_pekerjaan || "",
                        progres: progres,
                        isArchived: true,
                        isGeneral: false,
                        items: [],
                    };
                    groupMap[key] = archivedGroup;
                    archivedGroups.push(archivedGroup);
                }
            }

            groupMap[key].items.push(item);
        });

        const groups = activeGroups.concat(archivedGroups, generalGroup ? [generalGroup] : []);
        if (!groups.length) {
            $target.html('<div class="text-muted small">Belum ada history progres.</div>');
            return;
        }

        let cardsHtml = '<div class="detail-tahap-list">';
        groups.forEach(function(group, idx) {
            const bodyId = "detail-tahap-body-" + idx;
            const hasProg = group.progres !== null && group.progres !== undefined;
            const stateCls = hasProg
                ? (group.progres >= 100 ? "is-done" : (group.progres > 0 ? "is-partial" : "is-zero"))
                : "";
            const progBadgeHtml = hasProg
                ? '<span class="badge badge-pill detail-progres-badge ' + stateCls + '">' + group.progres + '%</span>'
                : '';

            const hasRange = group.titik_awal !== null && group.titik_awal !== undefined
                && group.titik_akhir !== null && group.titik_akhir !== undefined;
            const rangePillHtml = hasRange
                ? '<span class="prod-seg-range-pill">' + Number(group.titik_awal) + '% &ndash; ' + Number(group.titik_akhir) + '%</span>'
                : '';
            const jobPillHtml = group.jenis_pekerjaan
                ? '<span class="prod-seg-job-pill">' + escapeProduksiJalanHistoryValue(group.jenis_pekerjaan) + '</span>'
                : '';
            const archivedHtml = group.isArchived
                ? '<span class="badge badge-light-secondary">Terarsip</span>'
                : '';

            const countLabel = group.items.length + ' riwayat';
            const bodyContentHtml = group.items.length > 0
                ? '<div class="produksi-jalan-timeline">' + group.items.map(renderDetailJalanHistoryItemHtml).join("") + '</div>'
                : '<div class="detail-tahap-empty">Belum ada riwayat update</div>';

            cardsHtml +=
                '<div class="detail-tahap-card ' + stateCls + '" data-tahap-key="' + escapeProduksiJalanHistoryValue(group.key) + '">' +
                    '<button type="button" class="detail-tahap-card-header" aria-expanded="false" aria-controls="' + bodyId + '">' +
                        '<div class="detail-tahap-card-title-wrap">' +
                            '<span class="detail-tahap-card-title">' + escapeProduksiJalanHistoryValue(group.nama) + '</span>' +
                            rangePillHtml +
                            jobPillHtml +
                            archivedHtml +
                        '</div>' +
                        '<div class="detail-tahap-card-meta">' +
                            progBadgeHtml +
                            '<span class="detail-tahap-count-pill">' + countLabel + '</span>' +
                            '<i class="fas fa-chevron-down detail-tahap-chevron" aria-hidden="true"></i>' +
                        '</div>' +
                    '</button>' +
                    '<div class="detail-tahap-card-body" id="' + bodyId + '" hidden>' +
                        bodyContentHtml +
                    '</div>' +
                '</div>';
        });
        cardsHtml += '</div>';

        $target.html(cardsHtml);
    }

    $(document)
        .off("click.detailTahapCard", "#modal_othersdetail .detail-tahap-card-header")
        .on("click.detailTahapCard", "#modal_othersdetail .detail-tahap-card-header", function() {
            const $btn = $(this);
            const $card = $btn.closest(".detail-tahap-card");
            const $body = $card.find(".detail-tahap-card-body").first();
            const isExpanded = $btn.attr("aria-expanded") === "true";
            const nextExpanded = !isExpanded;

            $btn.attr("aria-expanded", nextExpanded ? "true" : "false");
            $card.toggleClass("is-expanded", nextExpanded);
            if (nextExpanded) {
                $body.removeAttr("hidden");
            } else {
                $body.attr("hidden", true);
            }
        });

    const PRODUKSI_JALAN_HISTORY_LIMIT = 5;

    function escapeProduksiJalanHistoryValue(value) {
        return $("<div>").text(value === null || value === undefined ? "" : value).html();
    }

    function resetProduksiJalanHistoryTimeline(targetSelector) {
        const $target = $(targetSelector);
        $target
            .data("id-others", "")
            .data("next-offset", 0)
            .data("history-limit", PRODUKSI_JALAN_HISTORY_LIMIT)
            .html('<div class="text-muted">Memuat history...</div>');
    }

    function renderProduksiJalanHistoryTimeline(targetSelector, history, meta, append) {
        const $target = $(targetSelector);
        const idOthers = meta && meta.data && meta.data[0] ? meta.data[0].id : $target.data("id-others");
        const nextOffset = meta ? (meta.history_next_offset || 0) : 0;
        const limit = meta ? (meta.history_limit || PRODUKSI_JALAN_HISTORY_LIMIT) : PRODUKSI_JALAN_HISTORY_LIMIT;
        const hasMore = !!(meta && meta.history_has_more);

        $target
            .data("id-others", idOthers || "")
            .data("next-offset", nextOffset)
            .data("history-limit", limit);

        if (!append) {
            $target.html('<div class="produksi-jalan-timeline"></div><div class="produksi-jalan-history-action mt-1"></div>');
        }

        const $timeline = $target.find(".produksi-jalan-timeline");
        if (!history.length && !append) {
            $timeline.html('<div class="text-muted">Belum ada history progres.</div>');
        }

        $.each(history, function(index, item) {
            let photos = "";
            $.each(item.foto_urls || [], function(fotoIndex, url) {
                const safeUrl = escapeProduksiJalanHistoryValue(url);
                photos +=
                    '<a href="' + safeUrl + '" target="_blank" rel="noopener" class="mr-50 mb-50 d-inline-block">' +
                    '<img src="' + safeUrl + '" class="img-thumbnail produksi-jalan-timeline-photo" alt="Foto progres jalan" />' +
                    '</a>';
            });

            const hasRange = item.titik_awal !== null && item.titik_awal !== undefined
                && item.titik_akhir !== null && item.titik_akhir !== undefined;
            const rangeBadge = hasRange
                ? '<span class="prod-seg-range-pill mr-50">' + Number(item.titik_awal) + '% &ndash; ' + Number(item.titik_akhir) + '%</span>'
                : '';
            const jobBadge = item.jenis_pekerjaan
                ? '<span class="prod-seg-job-pill mr-50">' + escapeProduksiJalanHistoryValue(item.jenis_pekerjaan) + '</span>'
                : '';

            $timeline.append(
                '<div class="produksi-jalan-timeline-item">' +
                    '<div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:.4rem;">' +
                        '<div class="produksi-jalan-timeline-title d-flex flex-wrap align-items-center">' +
                            rangeBadge + jobBadge + '<span>Progres ' + escapeProduksiJalanHistoryValue(item.progres) + '%</span>' +
                        '</div>' +
                        '<div class="produksi-jalan-timeline-meta">' + format_datetime(item.created_at) + '</div>' +
                    '</div>' +
                    '<div class="produksi-jalan-timeline-meta mb-50">Oleh: ' +
                        escapeProduksiJalanHistoryValue(item.username || '-') +
                        (item.produksi_luas ? (' &bull; Luas: ' + escapeProduksiJalanHistoryValue(item.produksi_luas)) : '') +
                    '</div>' +
                    '<div class="small">' + escapeProduksiJalanHistoryValue(item.keterangan || '-') + '</div>' +
                    (photos ? '<div class="mt-75">' + photos + '</div>' : '') +
                '</div>'
            );
        });

        const $action = $target.find(".produksi-jalan-history-action");
        if (hasMore) {
            $action.html(
                '<button type="button" class="btn btn-outline-primary btn-sm produksi-jalan-load-more" data-target="' +
                    escapeProduksiJalanHistoryValue(targetSelector) + '">Muat lagi</button>'
            );
        } else {
            $action.empty();
        }
    }

    $(document).off("click", ".produksi-jalan-load-more").on("click", ".produksi-jalan-load-more", function() {
        loadProduksiJalanHistoryMore($(this).data("target"));
    });

    function loadProduksiJalanHistoryMore(targetSelector) {
        const $target = $(targetSelector);
        const idOthers = $target.data("id-others");
        if (!idOthers) return;

        const $button = $target.find(".produksi-jalan-history-action .btn");
        $button.prop("disabled", true).html('Memuat <i class="fa fa-spinner fa-spin"></i>');

        $.ajax({
            url: base_url + 'siteplan/get_others',
            type: 'post',
            data: {
                [csrfName]: csrfHash,
                id_kavling: idOthers,
                history_limit: $target.data("history-limit") || PRODUKSI_JALAN_HISTORY_LIMIT,
                history_offset: $target.data("next-offset") || 0
            },
            dataType: 'json',
            success: function(r) {
                csrfHash = r.token;
                renderProduksiJalanHistoryTimeline(targetSelector, r.history || [], r, true);
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Terjadi kesalahan saat memuat history',
                    showConfirmButton: false,
                    timer: 1500
                });
                $button.prop("disabled", false).html("Muat lagi");
            }
        });
    }
    const KAVLING_HISTORY_LIMIT = 15;

    function escapeKavlingHistoryValue(value) {
        return $("<div>").text(value === null || value === undefined ? "" : value).html();
    }

    function resetKavlingHistoryTimeline(idKavling) {
        const $target = $("#dt-riwayat-timeline");
        $target
            .data("id-kavling", idKavling || "")
            .data("next-offset", 0)
            .data("loaded", false)
            .data("history-limit", KAVLING_HISTORY_LIMIT)
            .html('<div class="text-muted text-center py-2">Memuat riwayat...</div>');
        $("#dt-riwayat-total-info").text("Klik tab untuk memuat riwayat...");
    }

    function loadKavlingHistory(idKavling, moduleFilter, append) {
        const $target = $("#dt-riwayat-timeline");
        const currentKavling = idKavling || $target.data("id-kavling");
        if (!currentKavling) {
            $target.html('<div class="text-muted text-center py-2">Pilih kavling terlebih dahulu.</div>');
            return;
        }

        const offset = append ? ($target.data("next-offset") || 0) : 0;
        const limit = $target.data("history-limit") || KAVLING_HISTORY_LIMIT;
        const selectedModule = moduleFilter !== undefined ? moduleFilter : ($("#dt-riwayat-module-filter").val() || "");

        if (!append) {
            $target.data("id-kavling", currentKavling).data("next-offset", 0);
            $target.html('<div class="text-muted text-center py-2"><i class="fa fa-spinner fa-spin mr-50"></i>Memuat riwayat perubahan...</div>');
            $("#dt-riwayat-total-info").text("Memuat...");
        } else {
            $target.find(".detail-kavling-history-action .btn").prop("disabled", true).html('Memuat <i class="fa fa-spinner fa-spin"></i>');
        }

        $.ajax({
            url: base_url + "api/riwayat-perubahan/kavling",
            type: "post",
            data: {
                [csrfName]: csrfHash,
                id_kavling: currentKavling,
                module: selectedModule,
                history_limit: limit,
                history_offset: offset,
            },
            dataType: "json",
            success: function(res) {
                if (res.token) {
                    csrfHash = res.token;
                    $('input[name="' + csrfName + '"]').val(csrfHash);
                }
                $target.data("loaded", true);
                renderKavlingHistoryTimeline(res.history || [], res, append);
            },
            error: function(xhr) {
                const response = xhr.responseJSON || {};
                if (!append) {
                    $target.html('<div class="text-danger text-center py-2"><i class="fas fa-exclamation-circle mr-50"></i>' + escapeKavlingHistoryValue(response.messages || response.message || "Gagal memuat riwayat perubahan.") + '</div>');
                    $("#dt-riwayat-total-info").text("Gagal memuat");
                } else {
                    $target.find(".detail-kavling-history-action .btn").prop("disabled", false).text("Muat lagi");
                }
            }
        });
    }

    function renderKavlingHistoryTimeline(history, meta, append) {
        const $target = $("#dt-riwayat-timeline");
        const nextOffset = meta ? (meta.history_next_offset || 0) : 0;
        const limit = meta ? (meta.history_limit || KAVLING_HISTORY_LIMIT) : KAVLING_HISTORY_LIMIT;
        const hasMore = !!(meta && meta.history_has_more);
        const total = meta ? (meta.history_total || 0) : 0;

        $target
            .data("next-offset", nextOffset)
            .data("history-limit", limit);

        $("#dt-riwayat-total-info").text("Total " + total + " catatan riwayat");

        if (!append) {
            $target.html('<div class="detail-kavling-history-list"></div><div class="detail-kavling-history-action text-center mt-2 mb-1"></div>');
        }

        const $list = $target.find(".detail-kavling-history-list");
        if (!history.length && !append) {
            $list.html('<div class="text-muted text-center py-3"><i class="fas fa-info-circle mr-50"></i>Belum ada catatan riwayat untuk kavling ini.</div>');
            return;
        }

        const offsetIndex = append ? ($list.children().length) : 0;

        $.each(history, function(index, item) {
            const itemIdx = offsetIndex + index;
            const moduleKey = item.module || "mkdt";
            const moduleClass = "module-" + moduleKey;
            const badgeClass = "badge-module-" + moduleKey;
            const moduleLabel = item.module_label || moduleKey.toUpperCase();
            const actionTitle = item.action_label || item.action || "Perubahan Data";
            const createdAt = typeof format_datetime === 'function' ? format_datetime(item.created_at) : item.created_at;
            const actorName = item.username || item.add_by_username || "-";
            const summary = item.summary || "-";

            const hasOldData = item.old_data && typeof item.old_data === 'object' && Object.keys(item.old_data).length > 0;
            const hasNewData = item.new_data && typeof item.new_data === 'object' && Object.keys(item.new_data).length > 0;
            const hasMetadata = item.metadata && typeof item.metadata === 'object' && Object.keys(item.metadata).length > 0;
            const hasDetail = hasOldData || hasNewData || hasMetadata;

            let detailHtml = "";
            if (hasDetail) {
                const collapseId = "kavling-hist-detail-" + itemIdx;
                detailHtml = `
                    <div class="mt-1">
                        <button type="button" class="btn btn-outline-secondary btn-sm py-25 px-50" data-toggle="collapse" data-target="#${collapseId}" aria-expanded="false">
                            <i class="fas fa-code mr-50"></i>Lihat Detail Perubahan <i class="fas fa-chevron-down ml-50"></i>
                        </button>
                        <div class="collapse mt-1" id="${collapseId}">
                            <div class="card card-body p-1 mb-0 border">
                                ${hasOldData ? '<div class="font-weight-bold text-muted small mb-25">Data Sebelum:</div><pre class="detail-kavling-json-view mb-1">' + escapeKavlingHistoryValue(JSON.stringify(item.old_data, null, 2)) + '</pre>' : ''}
                                ${hasNewData ? '<div class="font-weight-bold text-muted small mb-25">Data Sesudah:</div><pre class="detail-kavling-json-view mb-1">' + escapeKavlingHistoryValue(JSON.stringify(item.new_data, null, 2)) + '</pre>' : ''}
                                ${hasMetadata ? '<div class="font-weight-bold text-muted small mb-25">Metadata:</div><pre class="detail-kavling-json-view mb-0">' + escapeKavlingHistoryValue(JSON.stringify(item.metadata, null, 2)) + '</pre>' : ''}
                            </div>
                        </div>
                    </div>
                `;
            }

            $list.append(`
                <div class="detail-kavling-history-item ${moduleClass}">
                    <div class="d-flex justify-content-between align-items-start flex-wrap mb-25">
                        <div class="d-flex align-items-center flex-wrap">
                            <span class="badge ${badgeClass} mr-50 mb-25">${escapeKavlingHistoryValue(moduleLabel)}</span>
                            <span class="detail-kavling-history-title mr-1 mb-25">${escapeKavlingHistoryValue(actionTitle)}</span>
                        </div>
                        <span class="detail-kavling-history-meta mb-25"><i class="far fa-clock mr-25"></i>${escapeKavlingHistoryValue(createdAt)}</span>
                    </div>
                    <div class="detail-kavling-history-meta mb-50">
                        <i class="far fa-user mr-25"></i>Oleh: <strong>${escapeKavlingHistoryValue(actorName)}</strong>
                    </div>
                    <div class="detail-kavling-history-summary">${escapeKavlingHistoryValue(summary)}</div>
                    ${detailHtml}
                </div>
            `);
        });

        const $action = $target.find(".detail-kavling-history-action");
        if (hasMore) {
            $action.html(
                '<button type="button" class="btn btn-outline-primary btn-sm dt-riwayat-load-more"><i class="fas fa-chevron-down mr-50"></i>Muat lagi</button>'
            );
        } else {
            $action.empty();
        }
    }

    $(document).off("click", ".dt-riwayat-load-more").on("click", ".dt-riwayat-load-more", function() {
        const idKavling = $("#dt-riwayat-timeline").data("id-kavling");
        const moduleFilter = $("#dt-riwayat-module-filter").val();
        loadKavlingHistory(idKavling, moduleFilter, true);
    });

    $(document).off("change", "#dt-riwayat-module-filter").on("change", "#dt-riwayat-module-filter", function() {
        const idKavling = $("#dt-riwayat-timeline").data("id-kavling");
        loadKavlingHistory(idKavling, $(this).val(), false);
    });

    $(document).off("click", "#dt-riwayat-refresh-btn").on("click", "#dt-riwayat-refresh-btn", function() {
        const idKavling = $("#dt-riwayat-timeline").data("id-kavling");
        loadKavlingHistory(idKavling, $("#dt-riwayat-module-filter").val(), false);
    });

    $(document).off("shown.bs.tab", "#dt-riwayat-tab").on("shown.bs.tab", "#dt-riwayat-tab", function() {
        const $timeline = $("#dt-riwayat-timeline");
        const idKavling = $timeline.data("id-kavling");
        if (!$timeline.data("loaded")) {
            loadKavlingHistory(idKavling, $("#dt-riwayat-module-filter").val(), false);
        }
    });

    const isSubsidi = ['Non-Subsidi', 'Subsidi'],
        isKPR = ['Tunai/Cash Keras', 'KPR', 'Tunai/Bertahap']

    let dmkdt,
        dpl,
        dpr,
        dlg,
        dlc,
        dbprod,
        dr;

    function detail_kavling(sh, id_kavling) {
        prepareDetailModalRedesign();
        resetKavlingHistoryTimeline(id_kavling);
        resetCatatanKavlingSection(id_kavling);
        $(".id_sikumbang").html("Memuat data sikumbang...");
        let src = not_found
        $("#fm-detail input, #fm-detail select:not(#dt-riwayat-module-filter, #dt-catatan-history-dept-filter, #dt-catatan-quick-dept, #dt-catatan-quick-konteks), #fm-detail textarea:not(#dt-catatan-quick-input)").prop("disabled", true)
        $("#dt-riwayat-module-filter, #dt-catatan-history-dept-filter, #dt-catatan-quick-dept, #dt-catatan-quick-konteks, #dt-catatan-quick-input").prop("disabled", false);
        $('#dtt-summary-tab').tab('show');
        $("#detailConsumerMore").collapse('hide');
        $(".detail-consumer-toggle").attr('aria-expanded', 'false');
        $("#detailHargaJualPricelist").collapse('hide');
        $(".detail-price-toggle").attr('aria-expanded', 'false');

        $([
            "#dt-pl_hargajual", "#dt-pl_harga_diskon_hargajual", "#dt-pl_hargajual_net", "#dt-pl_kpr",
            "#dt-pl_uang_muka", "#dt-pl_harga_diskon_uang_muka", "#dt-pl_biaya_adm", "#dt-pl_ppn",
            "#dt-pl_bphtb", "#dt-pl_biaya_proses",
            "#dt-hargajual", "#dt-harga_diskon_hargajual", "#dt-hargajual_net", "#dt-kpr", "#dt-uang_muka",
            "#dt-harga_diskon_uang_muka", "#dt-biaya_adm", "#dt-ppn", "#dt-bphtb", "#dt-biaya_proses",
            "#dt-st_harga_kpr_acc", "#dt-st_harga_penambahan_um", "#dt-st_harga_penambahan",
            "#dt-st_harga_penambahan_tanah",
        ].join(",")).text('-')
        $("#dt-pl_keterangan").html('-')

        $("#dt-promo").text('-')
        $("#dt-is_kpr").text('-')
        $("#dt-is_subsidi").text('-')
        $("#dt-no_spptb").text('-')
        $("#dt-nama_konsumen").text('-')
        $("#dt-kode_referal").text('-')
        $("#dt-alamat_konsumen").text('-')
        $("#dt-nik_konsumen").text('-')
        $("#dt-npwp_konsumen").text('-')
        $("#dt-hp_konsumen").text('-')
        $("#dt-email_konsumen").text('-')
        $("#dt-sales").text('-')
        $("#dt-pajak-summary-wrap").html('')
        renderDetailBackfillBadge(null)
        loadTipeDetail(null, null)

        let categories = [
            "rab_dokumen",
            "prod_foto_konstruksi",
            "prod_foto_exterior",
            "prod_foto_interior",
            "jalan_foto",
            "jalan_foto_update",
            "listrik_pln_foto",
            "listrik_disediakan_dokumen",
            "listrik_disediakan_foto",
            "air_komunal",
            "air_tanah",
            "air_pdam",
        ];

        categories.forEach((cat) => {
            $("#dt-list_" + cat).html("");
            $("#dt-label_" + cat).html("Upload file/Foto");
        });

        $(".files-here").prop('src', src)

        $.ajax({
            url: base_url + 'siteplan/get/detail',
            type: 'post',
            data: {
                [csrfName]: csrfHash,
                id_kavling: id_kavling,
                id_legal: sh.data.id_legal,
                id_produksi: sh.data.id_produksi,
                id_keuangan: sh.data.id_keuangan,
                id_mkdt: sh.data.id_mkdt,
                id_hargajual: sh.data2.id_hargajual
            },
            dataType: 'json',
            beforeSend: function() {
                $("#loading").removeClass("hidden");
            },
            success: function(r) {
                $("#loading").addClass("hidden");

                csrfHash = r.token;
                dr = r

                loadSummary(dr)
                loadPL(r.pricelist)
                loadKavling(r)
                loadTipeDetail(r.tipe_detail, r.kavling || null)
                loadMKDT(r.mkdt)
                loadLegal(r.legal)
                loadTagihan(r)
                loadProduksi(r.produksi, r.files)
                loadBuktiBayarPajak(r)
                loadCashOut(r.cashout || [])
                loadFinanceFlow(r.finance_flow || {})
                loadBayarProduksi(r.bayar_produksi || [])
                loaded['sm'] = true

                /************************ load bayar produksi  ***************************/

                const tipeManualVal = r.kavling ? (r.kavling.tipe_manual || null) : (sh.data2.tipe_manual || null);
                let lAlamat = setLabelAlamat(siteplanActiveProyekName(), sh.data.nama_jalan, sh.data.no_kavling, sh.data2.no_tipe_rumah, sh.data2.tipe_rumah, false, tipeManualVal)

                if (r.pricelist && r.pricelist.hargajual) {
                    sh.data2.harga_akhir = num_format(r.pricelist.hargajual);
                }
                if (r.kavling) {
                    sh.data2.harga_akhir_tgl = r.kavling.harga_akhir_tgl || sh.data2.harga_akhir_tgl;
                    sh.data2.harga_akhir_oleh = r.kavling.harga_akhir_oleh_username || sh.data2.harga_akhir_oleh;
                    sh.data2.tipe_manual = r.kavling.tipe_manual || null;
                }

                $(".label_alamat").html(lAlamat);
                $("#label-hargajual").html(`
                    <h5 class="text-primary mb-0"><strong>Rp. ${sh.data2.harga_akhir}</strong></h5>
                    <small class="text-muted">(${format_date(sh.data2.harga_akhir_tgl)} - ${sh.data2.harga_akhir_oleh})</small>`);

                $("#modal_detail").modal('show');
            },
            error: function(xhr, st, err) {
                $("#loading").addClass("hidden")
                return swal("error", err);
            },
        });



        let no_kavling_pad = (parseInt(sh.data.no_kavling, 10) < 10 ? '0' : '') + sh.data.no_kavling;
        let id_kavling_sikumbang = dt_proyek.id_perumahan_sikumbang + sh.data.nama_jalan.replace(/\s+/g, '').toUpperCase() + no_kavling_pad;


        fetch('https://sikumbang.tapera.go.id/ajax/trilogi/' + id_kavling_sikumbang)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                console.log('Fetched data from SIKUMBANG:', data);

                let tpengembang, tbank, tmbr, txt
                if (data.error === true) {
                    txt = "ID TIdak Ditemukan/Sikumbang Sedang tidak bisa diakses."
                } else {
                    tpengembang = (data.data.pengembang === true) ? '<span class="badge badge-success">Ready Stock</span>' : '';
                    tbank = (data.data.bank === true) ? '<span class="badge badge-success">Trilogy Bank</span>' : '';
                    tmbr = (data.data.mbr === true) ? '<span class="badge badge-success">Trilogy MBR</span>' : '';

                    txt = `<b>${id_kavling_sikumbang}</b> <br>${tpengembang} ${tbank} ${tmbr}`;
                }
                // You can handle/use the fetched data as needed here
                $(".id_sikumbang").html(txt);
            })
            .catch(error => {
                console.error('Fetch error:', error);
            });
    }

    $('#modal_detail').on('hidden.bs.modal', function() {
        // alert()
        loaded = [];
    });


    let modalKeuanganChart = null;
    let modalHasilAkadChart = null;


    function isValidDate(val) {
        if (!val) return false;
        const s = String(val).trim();
        if (s === '' || s === '-' || s === '0000-00-00' || s.startsWith('0000-00-00') || s.startsWith('1970-01-01')) {
            return false;
        }
        return true;
    }

    function resolveMkdtStatusInfo(m) {
        if (!m) {
            return {
                status: '-',
                badgeCls: 'badge-secondary',
                date: null
            };
        }

        const statusMkdtUpper = m.status_mkdt ? String(m.status_mkdt).trim().toUpperCase() : '';
        const isAjbUpper = m.is_ajb ? String(m.is_ajb).trim().toUpperCase() : '';

        // a. Batal: jika m.is_batal == 1 atau status_mkdt === 'Batal'
        const isBatal = (m.is_batal == 1 || statusMkdtUpper === 'BATAL');
        if (isBatal) {
            const tgl = isValidDate(m.mkdt_batal_tgl) ? m.mkdt_batal_tgl : (isValidDate(m.keuangan_batal_tgl) ? m.keuangan_batal_tgl : (isValidDate(m.updated_at) ? m.updated_at : null));
            return {
                status: 'Batal',
                badgeCls: 'badge-danger',
                date: tgl
            };
        }

        // b. Akad AJB: jika m.akad == 1 atau isValidDate(m.akad_tgl) atau (status_mkdt === 'Akad' dan m.akad_indent != 1)
        // CATATAN PENTING: Jika m.akad == 1, PASTI tampilkan 'Akad AJB' (meskipun m.akad_indent == 1)
        const isAkadAjb = (m.akad == 1 || isValidDate(m.akad_tgl) || (statusMkdtUpper === 'AKAD' && m.akad_indent != 1));
        if (isAkadAjb) {
            const tgl = isValidDate(m.akad_tgl) ? m.akad_tgl : (isValidDate(m.rencana_akad_tgl) ? m.rencana_akad_tgl : (isValidDate(m.updated_at) ? m.updated_at : null));
            return {
                status: 'Akad AJB',
                badgeCls: 'badge-success',
                date: tgl
            };
        }

        // c. Akad Indent: jika (m.akad_indent == 1 atau isValidDate(m.akad_indent_tgl) atau is_ajb === 'PPJB') dan m.akad != 1
        const isAkadIndent = ((m.akad_indent == 1 || isValidDate(m.akad_indent_tgl) || isAjbUpper === 'PPJB') && m.akad != 1);
        if (isAkadIndent) {
            const tgl = isValidDate(m.akad_indent_tgl) ? m.akad_indent_tgl : (isValidDate(m.rencana_akad_tgl) ? m.rencana_akad_tgl : (isValidDate(m.updated_at) ? m.updated_at : null));
            return {
                status: 'Akad Indent',
                badgeCls: 'badge-primary',
                date: tgl
            };
        }

        // d. SP3K: jika m.sp3k == 1 atau status_mkdt === 'SP3K' atau isValidDate(m.sp3k_tgl)
        const isSp3k = (m.sp3k == 1 || statusMkdtUpper === 'SP3K' || isValidDate(m.sp3k_tgl));
        if (isSp3k) {
            const tgl = isValidDate(m.sp3k_tgl) ? m.sp3k_tgl : null;
            return {
                status: 'SP3K',
                badgeCls: 'badge-info',
                date: tgl
            };
        }

        // e. Wawancara: jika m.wawancara == 1 atau status_mkdt === 'WAWANCARA' atau isValidDate(m.wawancara_tgl)
        const isWawancara = (m.wawancara == 1 || statusMkdtUpper === 'WAWANCARA' || isValidDate(m.wawancara_tgl));
        if (isWawancara) {
            const tgl = isValidDate(m.wawancara_tgl) ? m.wawancara_tgl : null;
            return {
                status: 'Wawancara',
                badgeCls: 'badge-warning',
                date: tgl
            };
        }

        // f. Default Booking: status 'Booking', badgeCls 'badge-primary', date m.booking_tgl
        const tglBooking = isValidDate(m.booking_tgl) ? m.booking_tgl : null;
        return {
            status: 'Booking',
            badgeCls: 'badge-primary',
            date: tglBooking
        };
    }

    function format_date_clean(val) {
        if (!isValidDate(val)) {
            return '-';
        }
        return typeof format_date === 'function' ? format_date(val) : String(val);
    }

    function setAmenityIcon(selector, val) {
        const isChecked = (val == 1 || val === true || val === '1');
        if (isChecked) {
            $(selector).html('<i class="fas fa-check text-success"></i>');
        } else {
            $(selector).html('<span class="text-muted font-weight-bold">-</span>');
        }
    }

    function updateRingkasanHasilAkad(pa) {
        const items = pa && Array.isArray(pa.items) ? pa.items : [];
        const plan = pa && pa.plan ? pa.plan : null;
        const totalHasilAkad = plan ? parseFloat(plan.total_hasil_akad || 0) : 0;

        if (!plan || totalHasilAkad <= 0) {
            setText("#s-pa_total_hasil_akad_display", 'Rp 0');
            setText("#s-pa_sudah_cair_display", 'Rp 0');
            setText("#s-pa_belum_cair_display", 'Rp 0');
            $("#s-pa_cair_bar").css("width", "0%");
            $("#s-pa_sisa_bar").css("width", "0%");
            setText("#s-pa_cair_pct", "0%");
            setText("#s-pa_sisa_pct", "0%");
            return;
        }

        const totalCair = items
            .filter(v => v.jenis === 'tenor')
            .reduce((sum, v) => sum + (parseFloat(v.sudah_cair || 0)), 0);
        const sisa = Math.max(0, totalHasilAkad - totalCair);

        const cairPct = Math.min(100, Math.round((totalCair / totalHasilAkad) * 100));
        const sisaPct = Math.max(0, 100 - cairPct);

        setText("#s-pa_total_hasil_akad_display", detailRupiah(totalHasilAkad));
        setText("#s-pa_sudah_cair_display", detailRupiah(totalCair));
        setText("#s-pa_belum_cair_display", detailRupiah(sisa));

        $("#s-pa_cair_bar").css("width", cairPct + "%");
        $("#s-pa_sisa_bar").css("width", sisaPct + "%");
        setText("#s-pa_cair_pct", cairPct + "%");
        setText("#s-pa_sisa_pct", sisaPct + "%");
    }

    function resolveKavlingTimelineStages(mkdt, currentStatus) {
        if (!mkdt) return [];
        const statusMkdtUpper = mkdt.status_mkdt ? String(mkdt.status_mkdt).trim().toUpperCase() : '';
        const isAjbUpper = mkdt.is_ajb ? String(mkdt.is_ajb).trim().toUpperCase() : '';
        const isBatal = mkdt.is_batal == 1 || statusMkdtUpper === 'BATAL';

        const stages = [
            {
                key: 'Booking',
                title: 'Booking',
                date: isValidDate(mkdt.booking_tgl) ? mkdt.booking_tgl : null,
                desc: 'Tahap pemesanan',
                isDone: isValidDate(mkdt.booking_tgl)
            },
            {
                key: 'Wawancara',
                title: 'Wawancara',
                date: isValidDate(mkdt.wawancara_tgl) ? mkdt.wawancara_tgl : null,
                desc: 'Verifikasi berkas',
                isDone: (mkdt.wawancara == 1 || isValidDate(mkdt.wawancara_tgl))
            },
            {
                key: 'SP3K',
                title: 'SP3K',
                date: isValidDate(mkdt.sp3k_tgl) ? mkdt.sp3k_tgl : null,
                desc: 'Persetujuan kredit',
                isDone: (mkdt.sp3k == 1 || isValidDate(mkdt.sp3k_tgl))
            },
            {
                key: 'Akad Indent',
                title: 'Akad Indent',
                date: isValidDate(mkdt.akad_indent_tgl) ? mkdt.akad_indent_tgl : (mkdt.akad_indent == 1 && isValidDate(mkdt.rencana_akad_tgl) ? mkdt.rencana_akad_tgl : null),
                desc: 'Akad indent',
                isDone: (mkdt.akad_indent == 1 || isValidDate(mkdt.akad_indent_tgl) || isAjbUpper === 'PPJB')
            },
            {
                key: 'Akad AJB',
                title: 'Akad AJB',
                date: isValidDate(mkdt.akad_tgl) ? mkdt.akad_tgl : (mkdt.akad == 1 && isValidDate(mkdt.rencana_akad_tgl) ? mkdt.rencana_akad_tgl : null),
                desc: 'Transaksi disetujui',
                isDone: (mkdt.akad == 1 || isValidDate(mkdt.akad_tgl) || (statusMkdtUpper === 'AKAD' && mkdt.akad_indent != 1))
            }
        ];

        if (isBatal) {
            stages.push({
                key: 'Batal',
                title: 'Batal',
                date: isValidDate(mkdt.mkdt_batal_tgl) ? mkdt.mkdt_batal_tgl : (isValidDate(mkdt.keuangan_batal_tgl) ? mkdt.keuangan_batal_tgl : (isValidDate(mkdt.updated_at) ? mkdt.updated_at : null)),
                desc: 'Transaksi dibatalkan',
                isDone: true,
                isBatalStage: true
            });
        }

        let activeIdx = -1;
        for (let i = stages.length - 1; i >= 0; i--) {
            if (stages[i].key === currentStatus) {
                activeIdx = i;
                break;
            }
        }
        if (activeIdx === -1) {
            for (let i = stages.length - 1; i >= 0; i--) {
                if (stages[i].isDone) {
                    activeIdx = i;
                    break;
                }
            }
        }
        if (activeIdx === -1) {
            activeIdx = 0;
        }

        const isAkadAjbCompleted = (currentStatus === 'Akad AJB' && (mkdt.akad == 1 || isValidDate(mkdt.akad_tgl)));

        return stages.map(function(st, idx) {
            let cls = '';
            let iconHtml = '';
            let state = 'pending';

            if (st.isBatalStage) {
                cls = 'is-batal';
                iconHtml = '<i class="fas fa-times"></i>';
                state = 'cancel';
            } else if (isAkadAjbCompleted) {
                // Sesuai Opsi B: jika Akad AJB selesai, semua tahap 1 s/d 5 berstatus is-completed (centang)
                cls = 'is-completed';
                iconHtml = '<i class="fas fa-check"></i>';
                state = 'done';
            } else if (idx < activeIdx) {
                cls = 'is-completed';
                iconHtml = '<i class="fas fa-check"></i>';
                state = 'done';
            } else if (idx === activeIdx) {
                cls = 'is-active';
                iconHtml = '<i class="far fa-dot-circle"></i>';
                state = 'active';
            } else {
                iconHtml = `<span class="small font-weight-bold">${idx + 1}</span>`;
            }

            return { ...st, className: cls, iconHtml, state };
        });
    }

    function renderKavlingTimeline(mkdt, currentStatus) {
        const $timeline = $("#s-kavling-timeline");
        $timeline.empty();

        if (!mkdt) {
            $timeline.html('<div class="text-center text-muted py-2 w-100">Belum ada data aktivitas transaksi pada kavling ini.</div>');
            return;
        }

        const stages = resolveKavlingTimelineStages(mkdt, currentStatus);
        const html = stages.map(function(st) {
            return `
                <div class="kavling-timeline-item ${st.className}">
                    <div class="kavling-timeline-circle">${st.iconHtml}</div>
                    <div class="kavling-timeline-title">${st.title}</div>
                    <div class="kavling-timeline-date">${format_date_clean(st.date)}</div>
                    <div class="kavling-timeline-desc">${st.desc}</div>
                </div>
            `;
        }).join('');

        $timeline.html(html);
    }

    function loadSummary(r) {
        //load data konsumen
        if (r.mkdt) {
            let mkdt = r.mkdt
            setText("#dt-promo", mkdt.promo)
            setText("#dt-kode_referal", mkdt.kode_referal)
            if (typeof setReferralQrPayload === 'function') {
                setReferralQrPayload({
                    kode_referal: mkdt.kode_referal || '',
                    nama_konsumen: mkdt.nama_konsumen || '',
                    id_mkdt: mkdt.id_mkdt || '',
                    id_proyek: (typeof activeProyekId === 'function' ? activeProyekId() : '')
                });
            }
            if (mkdt.referred_by_nama) {
                $("#s-referred_by_kode").text(mkdt.referred_by_kode || '-');
                $("#s-referred_by_nama").text(mkdt.referred_by_nama);
                $("#s-referred_by_container").css("display", "flex");
            } else {
                $("#s-referred_by_container").hide();
            }
            setText("#dt-is_kpr", isKPR[mkdt.is_kpr], true, "success")
            setText("#dt-is_subsidi", isSubsidi[mkdt.is_subsidi], true, "success")
            setText("#dt-no_spptb", mkdt.no_spptb)
            setText("#dt-nama_konsumen", mkdt.nama_konsumen)
            setText("#dt-alamat_konsumen", mkdt.alamat_konsumen)
            setText("#dt-nik_konsumen", mkdt.nik_konsumen)
            setText("#dt-npwp_konsumen", mkdt.npwp)
            setText("#dt-hp_konsumen", mkdt.hp_konsumen)
            setText("#dt-email_konsumen", mkdt.email_konsumen)
            setText("#dt-sales", mkdt.sales)

            // console.log()

            setStatusMkdtBadge(mkdt.status_mkdt)
            const displayBank = mkdt.nama_bank || mkdt.bank || (mkdt.id_bank && mkdt.id_bank != '0' ? mkdt.id_bank : '-');
            setText("#s-st_bank", displayBank)
            setText("#s-notaris", mkdt.notaris)
            setText("#s-st_sp3k_tgl", format_date_clean(mkdt.sp3k_tgl))
            setText("#s-st_sp3k_tgl_exp", format_date_clean(mkdt.sp3k_tgl_exp))
            setText("#s-akad_indent_tgl", format_date_clean(mkdt.akad_indent_tgl))
            setText("#s-akad_tgl", format_date_clean(mkdt.akad_tgl))
        } else {
            setText("#dt-promo", '-')
            setText("#dt-kode_referal", '-')
            if (typeof setReferralQrPayload === 'function') {
                setReferralQrPayload({});
            }
            setText("#dt-is_kpr", '-')
            setText("#dt-is_subsidi", '-')
            setText("#dt-no_spptb", '-')
            setText("#dt-nama_konsumen", '-')
            setText("#dt-alamat_konsumen", '-')
            setText("#dt-nik_konsumen", '-')
            setText("#dt-npwp_konsumen", '-')
            setText("#dt-hp_konsumen", '-')
            setText("#dt-email_konsumen", '-')
            setText("#dt-sales", '-')

            // console.log()

            setStatusMkdtBadge('-')
            setText("#s-st_bank", '-')
            setText("#s-notaris", '-')
            setText("#s-st_sp3k_tgl", '-')
            setText("#s-st_sp3k_tgl_exp", '-')
            setText("#s-akad_indent_tgl", '-')
            setText("#s-akad_tgl", '-')
        }

        // --- Status Konsumen (Card Awal) ---
        const statusInfo = resolveMkdtStatusInfo(r.mkdt);
        const currentStatus = statusInfo.status;

        $("#s-status_konsumen_badge")
            .text(statusInfo.status)
            .removeClass('badge-secondary badge-primary badge-success badge-warning badge-danger badge-info')
            .addClass(statusInfo.badgeCls);
        setText("#s-status_konsumen_tgl", format_date_clean(statusInfo.date));

        // --- Warning Banner (Perlu Perhatian) ---
        let warnCount = 0;
        const $warnContainer = $("#detail-summary-warning-container");
        const $warnSp3k = $("#warn-sp3k");
        const $warnTagihan = $("#warn-tagihan");

        // Warning 1: SP3K mendekati kedaluwarsa (H-21 atau telah lewat)
        if (r.mkdt && isValidDate(r.mkdt.sp3k_tgl_exp) && !r.mkdt.is_batal && r.mkdt.status_mkdt !== 'Batal' && !isValidDate(r.mkdt.akad_tgl) && currentStatus !== 'Akad AJB' && currentStatus !== 'Akad Indent') {
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const expDate = new Date(r.mkdt.sp3k_tgl_exp);
            expDate.setHours(0, 0, 0, 0);
            const diffTime = expDate - today;
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

            if (diffDays <= 21) {
                warnCount++;
                $warnSp3k.removeClass('d-none');
                if (diffDays < 0) {
                    $("#warn-sp3k-desc").text(`Telah kedaluwarsa pada ${format_date(r.mkdt.sp3k_tgl_exp)} (${Math.abs(diffDays)} hari lalu)`);
                } else if (diffDays === 0) {
                    $("#warn-sp3k-desc").text(`Kedaluwarsa HARI INI (${format_date(r.mkdt.sp3k_tgl_exp)})`);
                } else {
                    $("#warn-sp3k-desc").text(`Berlaku hingga ${format_date(r.mkdt.sp3k_tgl_exp)} (${diffDays} hari lagi)`);
                }
            } else {
                $warnSp3k.addClass('d-none');
            }
        } else {
            $warnSp3k.addClass('d-none');
        }

        // Warning 2: Tagihan jatuh tempo
        const tagihanJatuhTempoList = Array.isArray(r.tagihan_jatuh_tempo) ? r.tagihan_jatuh_tempo : [];
        if (tagihanJatuhTempoList.length > 0) {
            warnCount++;
            $warnTagihan.removeClass('d-none');
            const totalOverdue = tagihanJatuhTempoList.reduce((acc, v) => acc + (parseFloat(v.nominal) || 0), 0);
            $("#warn-tagihan-desc").text(`${tagihanJatuhTempoList.length} tagihan belum dibayar (${detailRupiah(totalOverdue)})`);
        } else {
            $warnTagihan.addClass('d-none');
        }

        if (warnCount > 0) {
            $("#detail-warning-count").text(`${warnCount} ITEM`);
            $warnContainer.removeClass('d-none');
        } else {
            $warnContainer.addClass('d-none');
        }

        $warnSp3k.off('click').on('click', function() {
            $('#dt-stdetail-tab').tab('show');
        });
        $warnTagihan.off('click').on('click', function() {
            if ($('#detailFinanceLayout').length) {
                $('#dtt-hj-tab').tab('show');
            } else {
                $('#dt-tagihan-tab').tab('show');
            }
        });

        // --- Timeline Aktivitas Kavling ---
        renderKavlingTimeline(r.mkdt, currentStatus);
        renderDetailStatusTimeline(r.mkdt, currentStatus, r.kavling);

        if (r.kavling) {
            setText("#s-perintah_bangun_tgl", format_date_clean(r.kavling.perintah_bangun_tgl))
        } else {
            setText("#s-perintah_bangun_tgl", "-")
        }

        //keuangan
        const tg = hitungTagihan(r)
        setText("#s-persentase_bayar_tagihan_um", tg.ldp)
        setText("#s-persentase_bayar_tagihan_um_ll", tg.ldp_semua)
        setText("#s-persentase_bayar_tagihan_bb", tg.ldp_bb)

        // --- Ringkasan Keuangan Redesign ---
        const totalBayarTg = parseFloat(tg.sb_semua) || 0;
        const sisaTagihanTg = parseFloat(tg.sisa_semua) || 0;
        const totalTagihanTg = totalBayarTg + sisaTagihanTg;
        const pctTagihanTg = totalTagihanTg > 0 ? Math.min(100, Math.round((totalBayarTg / totalTagihanTg) * 100)) : (totalBayarTg > 0 ? 100 : 0);

        setText("#s-keu_total_tagihan", detailRupiah(totalTagihanTg));
        setText("#s-keu_sudah_bayar", detailRupiah(totalBayarTg));
        $("#s-keu_tagihan_bar").css("width", pctTagihanTg + "%").attr("aria-valuenow", pctTagihanTg);
        setText("#s-keu_tagihan_pct", pctTagihanTg + "%");

        const tagihanJatuhTempo = Array.isArray(r.tagihan_jatuh_tempo) ? r.tagihan_jatuh_tempo : []
        const $tagihanJatuhTempoWrap = $("#s-jatuh-tempo-wrap")
        const $tagihanJatuhTempo = $("#s-jatuh-tempo")

        $tagihanJatuhTempo.empty()
        $tagihanJatuhTempoWrap.addClass("d-none")

        if (tagihanJatuhTempo.length > 0) {
            const items = tagihanJatuhTempo.map(function(v) {
                return `
                    <div class="detail-summary-list-item">
                        <div class="detail-info-row">
                            <div class="detail-info-col">
                                <span class="detail-info-label">${detailEscapeHtml(v.berita_acara || '-')}</span>
                                <span class="detail-info-value">${detailEscapeHtml(v.jatuh_tempo_tgl ? format_date(v.jatuh_tempo_tgl) : '-')}</span>
                            </div>
                            <div class="detail-info-col text-right">
                                <span class="detail-status-badge badge-danger">Jatuh Tempo</span>
                                <span class="detail-info-value detail-text-danger">${detailRupiah(v.nominal)}</span>
                            </div>
                        </div>
                    </div>`
            }).join('')

            $tagihanJatuhTempo.html(`<div class="detail-summary-list">${items}</div>`)
            $tagihanJatuhTempoWrap.removeClass("d-none")
        }

        if (r.produksi) {
            let pr = r.produksi
            let p_bangunan = parseInt(pr.progres_bangunan) || 0;
            setText("#s-progress_bangunan_text", p_bangunan + '%')
            $("#s-progress_bangunan_bar").css("width", p_bangunan + "%").attr("aria-valuenow", p_bangunan)
                .toggleClass("is-empty", p_bangunan <= 0)
                .toggleClass("is-partial", p_bangunan > 0 && p_bangunan < 100);

            setText("#s-tanggal_pembangunan", format_date(pr.tanggal_pembangunan))
            setText("#s-tanggal_selesai_pembangunan", format_date(pr.tanggal_selesai_pembangunan))

            setAmenityChip("#s-st_saluran", pr.st_saluran)
            setAmenityChip("#s-st_air", pr.st_air)
            setAmenityChip("#s-st_jalan", pr.st_jalan)
            setAmenityChip("#s-slo", pr.slo)
            setAmenityChip("#s-lpa", pr.lpa)

            // Redesign fields
            setText("#s-progress_bangunan_pct", p_bangunan + '%');
            $("#s-progress_bangunan_fill").css("width", p_bangunan + "%").attr("aria-valuenow", p_bangunan);
            setAmenityIcon("#amenity-saluran", pr.st_saluran);
            setAmenityIcon("#amenity-air", pr.st_air || pr.sumurbor);
            setAmenityIcon("#amenity-listrik", pr.st_jalan);
            setAmenityIcon("#amenity-slo", pr.slo);
            setAmenityIcon("#amenity-lpa", pr.lpa);
        } else {
            setText("#s-progress_bangunan_text", "-")
            $("#s-progress_bangunan_bar").css("width", "0%").attr("aria-valuenow", 0)
                .addClass("is-empty").removeClass("is-partial");

            setText("#s-progress_bangunan_pct", "0%");
            $("#s-progress_bangunan_fill").css("width", "0%").attr("aria-valuenow", 0);

            setText("#s-tanggal_pembangunan", "-")
            setText("#s-tanggal_selesai_pembangunan", "-")

            setAmenityChip("#s-st_saluran", false)
            setAmenityChip("#s-st_air", false)
            setAmenityChip("#s-st_jalan", false)
            setAmenityChip("#s-slo", false)
            setAmenityChip("#s-lpa", false)

            setAmenityIcon("#amenity-saluran", false);
            setAmenityIcon("#amenity-air", false);
            setAmenityIcon("#amenity-listrik", false);
            setAmenityIcon("#amenity-slo", false);
            setAmenityIcon("#amenity-lpa", false);
        }

        const financeFlowTypeTag = {
            'cashout_subkon_allocation': { label: 'Subkon', cls: 'badge-warning' },
            'bayar_produksi': { label: 'Produksi', cls: 'badge-secondary' },
            'member_get_member': { label: 'MGM', cls: 'badge-info' },
            'pencairan_akad_payment_detail': { label: 'Retensi Akad', cls: 'badge-success' },
            'dana_jaminan': { label: 'Dana Jaminan', cls: 'badge-success' },
            'bank_kpr_disbursement': { label: 'Retensi Bank', cls: 'badge-success' },
        };

        if (r.finance_flow) {
            let cashout = ''
            const rows = Array.isArray(r.finance_flow.expense_rows) ? r.finance_flow.expense_rows : []

            if (rows.length == 0) {
                cashout += `<div class="detail-summary-empty">
                    <i class="far fa-folder-open"></i>
                    <span>Belum ada riwayat pembayaran yang tercatat</span>
                </div>`

            } else {
                // list ini mengikuti data & urutan yang sama dengan tabel Cashout di tab Keuangan, tanpa kolom nominal
                let items = ''
                $.each(rows, function(i, v) {
                    const tanggal = v.tanggal_transaksi || v.tanggal_bayar
                    const label = v.label || v.item
                    const tag = financeFlowTypeTag[v.source_type]
                    items += `
                <div class="detail-cashout-timeline-item">
                    <div class="detail-info-row">
                        <div class="detail-info-col">
                            <span class="detail-info-label">${detailEscapeHtml(label)} ${tag ? `<span class="detail-status-badge ${tag.cls}">${tag.label}</span>` : ''}</span>
                            <span class="detail-info-value">${tanggal ? format_date(tanggal) : '-'}</span>
                        </div>
                    </div>
                    ${v.keterangan ? `<div class="text-muted" style="font-size:.76rem; margin-top:-.35rem; margin-bottom:.5rem;">${detailEscapeHtml(v.keterangan)}</div>` : ''}
                </div>`
                });
                cashout = `<div class="detail-cashout-timeline">${items}</div>`
            }


            applyLoadingEffect("#s-co")
            setTimeout(() => {
                setText("#s-co", cashout)
                removeLoadingEffect("#s-co");
            }, 500);
        }

        if (r.hutang_subkon) {
            let hutang = ''
            const rows = r.hutang_subkon

            if (rows.length == 0) {
                hutang += `<div class="detail-summary-empty">
                    <i class="far fa-folder-open"></i>
                    <span>Tidak ada hutang subkon</span>
                </div>`
            } else {
                $.each(rows, function(i, v) {
                    hutang += `
                <div class="detail-summary-list-item">
                    <div class="detail-info-row">
                        <div class="detail-info-col">
                            <span class="detail-info-label">${v.nomor_surat ?? '-'}</span>
                            <span class="detail-info-value">${v.tanggal_jatuh_tempo ? format_date(v.tanggal_jatuh_tempo) : '-'}</span>
                        </div>
                        <div class="detail-info-col text-right">
                            <span class="detail-info-value">${detailRupiah(v.nominal)}</span>
                        </div>
                    </div>
                    ${v.keterangan ? `<div class="detail-summary-item-note">${v.keterangan}</div>` : ''}
                </div>`
                });

                hutang = `<div class="detail-summary-list">${hutang}</div>`
            }

            applyLoadingEffect("#s-hutang-subkon")
            setTimeout(() => {
                setText("#s-hutang-subkon", hutang)
                removeLoadingEffect("#s-hutang-subkon");
            }, 500);
        }

        // --- Render Keuangan Chart ---
        if (modalKeuanganChart) {
            modalKeuanganChart.destroy();
        }

        let ctx = document.getElementById('keuanganChart');
        if (ctx) {
            ctx = ctx.getContext('2d');

            let totalBayar = parseFloat(tg.sb_semua) || 0;
            let sisaTagihan = parseFloat(tg.sisa_semua) || 0;

            setText("#s-total_dibayar", "Rp " + num_format(totalBayar));
            setText("#s-sisa_tagihan", "Rp " + num_format(sisaTagihan));

            if (totalBayar === 0 && sisaTagihan === 0) {
                $("#keuanganChart-empty").show();
                $("#keuanganChart").hide();
            } else {
                $("#keuanganChart-empty").hide();
                $("#keuanganChart").show();

                let isLunas = sisaTagihan <= 0 && totalBayar > 0;
                let percentLabel = tg.ldp_semua || '0%';

                modalKeuanganChart = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Cash In / Telah Dibayar', 'Sisa Piutang'],
                        datasets: [{
                            data: [totalBayar, sisaTagihan],
                            backgroundColor: ['#28c76f', '#ea5455'], // Success green and Danger red
                            borderWidth: 0
                        }]
                    },
                    plugins: [{
                        id: 'detailCenterText',
                        afterDraw(chart) {
                            const { ctx, chartArea: { top, bottom, left, right } } = chart;
                            const cx = (left + right) / 2, cy = (top + bottom) / 2;
                            ctx.save();
                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'middle';
                            ctx.font = '700 20px sans-serif';
                            ctx.fillStyle = document.body.classList.contains('dark-layout') ? '#f8fafc' : '#020617';
                            ctx.fillText(percentLabel, cx, cy - 9);
                            ctx.font = '700 11px sans-serif';
                            ctx.fillStyle = isLunas ? '#28c76f' : '#ea5455';
                            ctx.fillText(isLunas ? 'LUNAS' : 'BELUM LUNAS', cx, cy + 11);
                            ctx.restore();
                        }
                    }],
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '70%',
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        let label = context.label || '';
                                        if (label) {
                                            label += ': ';
                                        }
                                        if (context.raw !== null) {
                                            label += 'Rp ' + num_format(context.raw);
                                        }
                                        return label;
                                    }
                                }
                            }
                        }
                    }
                });
            }
        }

        // --- Render Retensi & Hasil Akad ---
        renderRetensiHasilAkad(r.pencairan_akad);
        updateRingkasanHasilAkad(r.pencairan_akad);

        // --- Render Catatan Terakhir per Departemen ---
        renderLatestDepartemenNotes(r);

        // --- Render Catatan Sales / Calon Konsumen ---
        renderSalesNotesSection(r);
    }

    const CATATAN_DEPARTEMEN_FALLBACK = [
        { value: 'produksi', label: 'Produksi' },
        { value: 'keuangan', label: 'Keuangan' },
        { value: 'mkdt', label: 'MKDT' },
        { value: 'legal', label: 'Legal' },
        { value: 'planning', label: 'Planning' },
        { value: 'promosi', label: 'Promosi' },
    ];
    const CATATAN_HISTORY_PER_PAGE = 10;
    let catatanHistoryRequestSeq = 0;

    function escapeCatatanHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value).replace(/[&<>"']/g, function(ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function normalizeCatatanDeptKey(dept) {
        const key = String(dept || '').trim().toLowerCase();
        const allowed = ['produksi', 'keuangan', 'mkdt', 'legal', 'planning', 'promosi'];
        return allowed.includes(key) ? key : 'default';
    }

    function resolveCatatanDepartemenList(response) {
        const opts = response && Array.isArray(response.catatan_departemen_options)
            ? response.catatan_departemen_options
            : [];
        if (opts.length > 0) {
            return opts.map(function(opt) {
                return {
                    value: String(opt.value || '').trim().toLowerCase(),
                    label: opt.label || String(opt.value || '').toUpperCase(),
                };
            }).filter(function(opt) { return opt.value !== ''; });
        }
        return CATATAN_DEPARTEMEN_FALLBACK;
    }

    function resetCatatanKavlingSection(idKavling) {
        const $card = $("#dt-catatan-summary-card");
        if (!$card.length) return;

        catatanHistoryRequestSeq++;
        $card
            .data("id-kavling", idKavling || "")
            .data("history-loaded", false)
            .data("history-page", 1);

        $("#dt-catatan-dept-count").text("0/6");
        $("#dt-catatan-empty-banner").prop("hidden", true);
        $("#dt-catatan-latest-grid").html('<div class="text-muted small py-1">Memuat catatan departemen...</div>');

        $("#dt-catatan-history-panel").prop("hidden", true);
        $("#dt-catatan-history-toggle-btn")
            .attr("aria-expanded", "false")
            .removeClass("active");
        $("#dt-catatan-quick-add-toggle")
            .prop("hidden", true)
            .attr("aria-expanded", "false")
            .removeClass("active");
        $("#dt-catatan-quick-add-panel").prop("hidden", true);
        $("#dt-catatan-quick-dept").html('<option value="keuangan">Keuangan</option>').val("keuangan").prop("disabled", false);
        $("#dt-catatan-quick-konteks").val("umum").prop("disabled", false);
        $("#dt-catatan-quick-input").val("").prop("disabled", false);
        $("#dt-catatan-history-dept-filter").val("").prop("disabled", false);
        $("#dt-catatan-history-total").text("Memuat riwayat...");
        $("#dt-catatan-history-list").empty();
        $("#dt-catatan-history-pagination").prop("hidden", true);

        $("#dt-sales-notes-count").text("0");
        $("#dt-sales-notes-list").html('<div class="text-muted small py-1">Memuat catatan sales...</div>');
    }

    function renderLatestDepartemenNotes(response) {
        const $grid = $("#dt-catatan-latest-grid");
        const $emptyBanner = $("#dt-catatan-empty-banner");
        const $countBadge = $("#dt-catatan-dept-count");
        if (!$grid.length) return;

        const r = response || {};
        if (r.kavling && r.kavling.id) {
            $("#dt-catatan-summary-card").data("id-kavling", r.kavling.id);
        }

        const rawLatest = r.latest_notes;
        const latestMap = (rawLatest && typeof rawLatest === 'object' && !Array.isArray(rawLatest)) ? rawLatest : {};
        const deptList = resolveCatatanDepartemenList(r);

        // Quick-add Catatan Departemen (muncul bila can_write_keuangan / can_write_mkdt / departemen writable aktif)
        const perms = r.catatan_permissions && typeof r.catatan_permissions === 'object' ? r.catatan_permissions : {};
        const rawOpts = Array.isArray(r.catatan_departemen_options) ? r.catatan_departemen_options : [];
        let writableOpts = rawOpts.filter(function(opt) { return opt && opt.can_write === true; });
        if (writableOpts.length === 0) {
            if (perms.can_write_keuangan === true) writableOpts.push({ value: 'keuangan', label: 'Keuangan', can_write: true });
            if (perms.can_write_mkdt === true) writableOpts.push({ value: 'mkdt', label: 'MKDT', can_write: true });
            if (perms.can_write_produksi === true) writableOpts.push({ value: 'produksi', label: 'Produksi', can_write: true });
        }

        const $quickAddBtn = $("#dt-catatan-quick-add-toggle");
        const $quickAddPanel = $("#dt-catatan-quick-add-panel");
        const $quickDeptSel = $("#dt-catatan-quick-dept");

        if ($quickAddBtn.length) {
            if (writableOpts.length > 0) {
                let toggleLabel = 'Tambah Catatan';
                if (writableOpts.length === 1) {
                    toggleLabel = 'Tambah Catatan ' + (writableOpts[0].label || writableOpts[0].value.toUpperCase());
                }
                $quickAddBtn.find("span").text(toggleLabel);
                $quickAddBtn.prop("hidden", false);

                if ($quickDeptSel.length) {
                    $quickDeptSel.html(writableOpts.map(function(opt) {
                        return `<option value="${escapeCatatanHtml(opt.value)}">${escapeCatatanHtml(opt.label)}</option>`;
                    }).join(""));
                    const hasKeu = writableOpts.some(function(opt) { return opt.value === 'keuangan'; });
                    const hasMkdt = writableOpts.some(function(opt) { return opt.value === 'mkdt'; });
                    const defaultDept = hasKeu ? 'keuangan' : (hasMkdt ? 'mkdt' : writableOpts[0].value);
                    $quickDeptSel.val(defaultDept).prop("disabled", false);
                    $("#dt-catatan-quick-konteks").val(defaultDept === 'mkdt' ? 'status' : (defaultDept === 'produksi' ? 'progress' : 'umum'));
                }
                $("#dt-catatan-quick-konteks, #dt-catatan-quick-input").prop("disabled", false);
            } else {
                $quickAddBtn.prop("hidden", true).attr("aria-expanded", "false").removeClass("active");
                $quickAddPanel.prop("hidden", true);
            }
        }

        // Sync department filter options if provided dynamically
        const $filterSelect = $("#dt-catatan-history-dept-filter");
        if ($filterSelect.length && deptList.length > 0) {
            const prevVal = $filterSelect.val() || "";
            let optHtml = '<option value="">Semua Departemen</option>';
            deptList.forEach(function(dept) {
                optHtml += `<option value="${escapeCatatanHtml(dept.value)}">${escapeCatatanHtml(dept.label)}</option>`;
            });
            $filterSelect.html(optHtml).val(prevVal).prop("disabled", false);
        }

        let filledCount = 0;
        const cardsHtml = deptList.map(function(dept) {
            const deptKey = dept.value;
            const badgeTone = normalizeCatatanDeptKey(deptKey);
            const note = latestMap[deptKey] && typeof latestMap[deptKey] === 'object' ? latestMap[deptKey] : null;
            const hasNote = Boolean(note && String(note.catatan || '').trim() !== '');

            if (!hasNote) {
                return `
                    <div class="scn-note-card is-empty" data-departemen="${escapeCatatanHtml(deptKey)}">
                        <div class="scn-note-top">
                            <span class="scn-dept-badge scn-dept-badge--${badgeTone}">${escapeCatatanHtml(dept.label)}</span>
                            <span class="scn-note-time">-</span>
                        </div>
                        <div class="scn-note-empty-text">Belum ada catatan</div>
                    </div>
                `;
            }

            filledCount++;
            const deptLabel = note.departemen_label || dept.label;
            const timeText = note.created_at_formatted || (typeof format_datetime === 'function' && note.created_at ? format_datetime(note.created_at) : (note.created_at || '-'));
            const authorText = note.author_name || note.author_username || '-';

            return `
                <div class="scn-note-card has-note" data-departemen="${escapeCatatanHtml(deptKey)}">
                    <div class="scn-note-top">
                        <span class="scn-dept-badge scn-dept-badge--${badgeTone}">${escapeCatatanHtml(deptLabel)}</span>
                        <span class="scn-note-time">${escapeCatatanHtml(timeText)}</span>
                    </div>
                    <div class="scn-note-body">${escapeCatatanHtml(note.catatan)}</div>
                    <div class="scn-note-meta">
                        <span><i class="far fa-user mr-25"></i>Oleh: <strong>${escapeCatatanHtml(authorText)}</strong></span>
                    </div>
                </div>
            `;
        }).join('');

        $countBadge.text(`${filledCount}/${deptList.length}`);
        $emptyBanner.prop("hidden", filledCount > 0);
        $grid.html(cardsHtml);
    }

    function renderSalesNotesSection(response) {
        const $list = $("#dt-sales-notes-list");
        const $count = $("#dt-sales-notes-count");
        if (!$list.length) return;

        const notes = response && Array.isArray(response.sales_notes) ? response.sales_notes : [];
        if ($count.length) {
            $count.text(String(notes.length));
        }

        if (notes.length === 0) {
            $list.html(
                '<div class="scn-empty-banner mb-0">' +
                    '<i class="far fa-comment-dots"></i>' +
                    '<span>Belum ada catatan sales / calon konsumen untuk kavling ini.</span>' +
                '</div>'
            );
            return;
        }

        const html = notes.map(function(item) {
            const sumberKey = String(item.sumber_sales || 'internal').trim().toLowerCase() === 'external' ? 'external' : 'internal';
            const sumberLabel = item.sumber_label || (sumberKey === 'external' ? 'Sales External' : 'Sales Internal');

            const rawStatus = String(item.status || 'follow_up').trim().toLowerCase();
            const statusKey = (rawStatus === 'confirm' || rawStatus === 'batal') ? rawStatus : 'follow_up';
            const statusLabel = item.status_label || (statusKey === 'confirm' ? 'Confirm' : (statusKey === 'batal' ? 'Batal' : 'Follow Up'));

            const namaKonsumen = item.nama_konsumen ? String(item.nama_konsumen) : '-';
            const namaSales = item.nama_sales ? String(item.nama_sales) : '-';
            const ketSales = item.keterangan_sales ? String(item.keterangan_sales).trim() : '';
            const salesDisplay = ketSales ? (namaSales + ' (' + ketSales + ')') : namaSales;
            const authorText = item.add_by_name ? String(item.add_by_name) : 'User';
            const timeText = item.created_at
                ? (typeof format_datetime === 'function' ? format_datetime(item.created_at) : String(item.created_at))
                : '-';

            return `
                <div class="scn-sales-item" data-sumber="${escapeCatatanHtml(sumberKey)}" data-status="${escapeCatatanHtml(statusKey)}">
                    <div class="scn-sales-item-head">
                        <div class="scn-sales-item-badges">
                            <span class="scn-sales-source-badge scn-sales-source-badge--${escapeCatatanHtml(sumberKey)}">${escapeCatatanHtml(sumberLabel)}</span>
                            <span class="scn-sales-status-badge scn-sales-status-badge--${escapeCatatanHtml(statusKey)}">${escapeCatatanHtml(statusLabel)}</span>
                            <span class="scn-sales-konsumen">${escapeCatatanHtml(namaKonsumen)}</span>
                        </div>
                        <span class="scn-note-time"><i class="far fa-clock mr-25"></i>${escapeCatatanHtml(timeText)}</span>
                    </div>
                    <div class="scn-sales-item-sales">
                        <i class="fas fa-user-tie mr-25"></i>Sales: <strong>${escapeCatatanHtml(salesDisplay)}</strong>
                    </div>
                    <div class="scn-sales-item-body">${escapeCatatanHtml(item.catatan || '-')}</div>
                    <div class="scn-sales-item-foot">
                        <span><i class="far fa-user mr-25"></i>Oleh: <strong>${escapeCatatanHtml(authorText)}</strong></span>
                    </div>
                </div>
            `;
        }).join('');

        $list.html(html);
    }

    function loadCatatanKavlingHistory(idKavling, departemen, page) {
        const $card = $("#dt-catatan-summary-card");
        const $list = $("#dt-catatan-history-list");
        const $total = $("#dt-catatan-history-total");
        const $pagination = $("#dt-catatan-history-pagination");

        const targetId = Number(idKavling || $card.data("id-kavling") || 0);
        if (!targetId) {
            $list.html('<div class="text-muted text-center py-2 small">Kavling belum dipilih.</div>');
            $pagination.prop("hidden", true);
            return;
        }

        const currentPage = Math.max(1, Number(page || 1));
        const deptFilter = departemen !== undefined ? String(departemen || '').trim() : String($("#dt-catatan-history-dept-filter").val() || '').trim();
        const seq = ++catatanHistoryRequestSeq;

        $card.data("history-page", currentPage);
        $total.text("Memuat riwayat...");
        $list.html('<div class="text-muted text-center py-2 small"><i class="fa fa-spinner fa-spin mr-50"></i>Memuat riwayat catatan...</div>');
        $pagination.prop("hidden", true);

        const params = new URLSearchParams();
        if (deptFilter) {
            params.set('departemen', deptFilter);
        }
        params.set('page', String(currentPage));
        params.set('per_page', String(CATATAN_HISTORY_PER_PAGE));

        const url = base_url + 'api/catatan-kavling/' + encodeURIComponent(targetId) + '?' + params.toString();

        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (seq !== catatanHistoryRequestSeq || Number($card.data("id-kavling")) !== targetId) {
                    return;
                }
                $card.data("history-loaded", true);
                const payload = (res && res.data) ? res.data : {};
                renderCatatanKavlingHistory(payload);
            },
            error: function(xhr) {
                if (seq !== catatanHistoryRequestSeq || Number($card.data("id-kavling")) !== targetId) {
                    return;
                }
                const resp = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
                const errMsg = resp.messages || resp.message || 'Gagal memuat riwayat catatan kavling.';
                $total.text("Gagal memuat");
                $list.html(`<div class="text-danger text-center py-2 small"><i class="fas fa-exclamation-circle mr-50"></i>${escapeCatatanHtml(errMsg)}</div>`);
                $pagination.prop("hidden", true);
            }
        });
    }

    function renderCatatanKavlingHistory(data) {
        const $list = $("#dt-catatan-history-list");
        const $total = $("#dt-catatan-history-total");
        const $pagination = $("#dt-catatan-history-pagination");
        const $pageInfo = $("#dt-catatan-history-page-info");
        const $prevBtn = $("#dt-catatan-history-prev");
        const $nextBtn = $("#dt-catatan-history-next");

        const items = Array.isArray(data.items) ? data.items : [];
        const meta = data.meta || {};
        const page = Math.max(1, Number(meta.page || 1));
        const total = Math.max(0, Number(meta.total || 0));
        const totalPages = Math.max(0, Number(meta.total_pages || 0));

        $("#dt-catatan-summary-card").data("history-page", page);
        $total.text(`Total ${total} catatan`);

        if (items.length === 0) {
            $list.html('<div class="text-muted text-center py-2 small"><i class="far fa-comment-dots mr-50"></i>Belum ada riwayat catatan untuk filter ini.</div>');
            $pagination.prop("hidden", true);
            return;
        }

        const itemsHtml = items.map(function(item) {
            const deptKey = String(item.departemen || '').trim().toLowerCase();
            const badgeTone = normalizeCatatanDeptKey(deptKey);
            const deptLabel = item.departemen_label || (deptKey ? deptKey.toUpperCase() : '-');
            const timeText = item.created_at_formatted || (typeof format_datetime === 'function' && item.created_at ? format_datetime(item.created_at) : (item.created_at || '-'));
            const authorText = item.author_name || item.author_username || '-';
            const konteksHtml = item.konteks
                ? `<span class="scn-history-konteks-pill">${escapeCatatanHtml(item.konteks)}</span>`
                : '';

            return `
                <div class="scn-history-item" data-departemen="${escapeCatatanHtml(deptKey)}">
                    <div class="scn-history-item-head">
                        <div class="scn-history-item-left">
                            <span class="scn-dept-badge scn-dept-badge--${badgeTone}">${escapeCatatanHtml(deptLabel)}</span>
                            ${konteksHtml}
                        </div>
                        <span class="scn-note-time"><i class="far fa-clock mr-25"></i>${escapeCatatanHtml(timeText)}</span>
                    </div>
                    <div class="scn-history-item-body">${escapeCatatanHtml(item.catatan)}</div>
                    <div class="scn-history-item-foot">
                        <i class="far fa-user mr-25"></i>Oleh: <strong>${escapeCatatanHtml(authorText)}</strong>
                    </div>
                </div>
            `;
        }).join('');

        $list.html(itemsHtml);

        if (totalPages > 1) {
            $pageInfo.text(`Halaman ${page} dari ${totalPages}`);
            $prevBtn.prop("disabled", page <= 1);
            $nextBtn.prop("disabled", page >= totalPages);
            $pagination.prop("hidden", false);
        } else {
            $pagination.prop("hidden", true);
        }
    }

    $(document)
        .off("click.scnHistoryToggle", "#dt-catatan-history-toggle-btn")
        .on("click.scnHistoryToggle", "#dt-catatan-history-toggle-btn", function() {
            const $panel = $("#dt-catatan-history-panel");
            const $btn = $(this);
            const $card = $("#dt-catatan-summary-card");
            const willOpen = $panel.prop("hidden") === true;

            $panel.prop("hidden", !willOpen);
            $btn.attr("aria-expanded", willOpen ? "true" : "false").toggleClass("active", willOpen);

            if (willOpen && !$card.data("history-loaded")) {
                loadCatatanKavlingHistory($card.data("id-kavling"), $("#dt-catatan-history-dept-filter").val(), 1);
            }
        });

    $(document)
        .off("change.scnHistoryFilter", "#dt-catatan-history-dept-filter")
        .on("change.scnHistoryFilter", "#dt-catatan-history-dept-filter", function() {
            const $card = $("#dt-catatan-summary-card");
            loadCatatanKavlingHistory($card.data("id-kavling"), $(this).val(), 1);
        });

    $(document)
        .off("click.scnHistoryRefresh", "#dt-catatan-history-refresh-btn")
        .on("click.scnHistoryRefresh", "#dt-catatan-history-refresh-btn", function() {
            const $card = $("#dt-catatan-summary-card");
            loadCatatanKavlingHistory($card.data("id-kavling"), $("#dt-catatan-history-dept-filter").val(), 1);
        });

    $(document)
        .off("click.scnHistoryPrev", "#dt-catatan-history-prev")
        .on("click.scnHistoryPrev", "#dt-catatan-history-prev", function() {
            const $card = $("#dt-catatan-summary-card");
            const curPage = Math.max(1, Number($card.data("history-page") || 1));
            if (curPage > 1) {
                loadCatatanKavlingHistory($card.data("id-kavling"), $("#dt-catatan-history-dept-filter").val(), curPage - 1);
            }
        });

    $(document)
        .off("click.scnHistoryNext", "#dt-catatan-history-next")
        .on("click.scnHistoryNext", "#dt-catatan-history-next", function() {
            const $card = $("#dt-catatan-summary-card");
            const curPage = Math.max(1, Number($card.data("history-page") || 1));
            loadCatatanKavlingHistory($card.data("id-kavling"), $("#dt-catatan-history-dept-filter").val(), curPage + 1);
        });

    $(document)
        .off("click.scnQuickAddToggle", "#dt-catatan-quick-add-toggle")
        .on("click.scnQuickAddToggle", "#dt-catatan-quick-add-toggle", function() {
            const $panel = $("#dt-catatan-quick-add-panel");
            const $btn = $(this);
            const willOpen = $panel.prop("hidden") === true;
            $panel.prop("hidden", !willOpen);
            $btn.attr("aria-expanded", willOpen ? "true" : "false").toggleClass("active", willOpen);
            if (willOpen) {
                $("#dt-catatan-quick-input").trigger("focus");
            }
        });

    $(document)
        .off("change.scnQuickAddDept", "#dt-catatan-quick-dept")
        .on("change.scnQuickAddDept", "#dt-catatan-quick-dept", function() {
            const dept = String($(this).val() || "").trim().toLowerCase();
            if (dept === "mkdt") {
                $("#dt-catatan-quick-konteks").val("status");
            } else if (dept === "produksi") {
                $("#dt-catatan-quick-konteks").val("progress");
            } else {
                $("#dt-catatan-quick-konteks").val("umum");
            }
        });

    $(document)
        .off("click.scnQuickAddCancel", "#dt-catatan-quick-cancel")
        .on("click.scnQuickAddCancel", "#dt-catatan-quick-cancel", function() {
            $("#dt-catatan-quick-add-panel").prop("hidden", true);
            $("#dt-catatan-quick-add-toggle").attr("aria-expanded", "false").removeClass("active");
        });

    $(document)
        .off("click.scnQuickAddSubmit", "#dt-catatan-quick-submit")
        .on("click.scnQuickAddSubmit", "#dt-catatan-quick-submit", function() {
            const $card = $("#dt-catatan-summary-card");
            const idKavling = Number($card.data("id-kavling") || 0);
            const departemen = String($("#dt-catatan-quick-dept").val() || "keuangan").trim().toLowerCase();
            const konteks = String($("#dt-catatan-quick-konteks").val() || "umum").trim();
            const catatan = $.trim($("#dt-catatan-quick-input").val() || "");

            if (!idKavling) {
                return Swal.fire({ icon: "error", title: "Kavling tidak ditemukan" });
            }
            if (!catatan) {
                $("#dt-catatan-quick-input").trigger("focus");
                return Swal.fire({
                    icon: "warning",
                    title: "Catatan masih kosong",
                    text: "Tulis catatan terlebih dahulu sebelum menyimpan.",
                });
            }

            const $btn = $(this);
            $btn.prop("disabled", true).html('<i class="fa fa-spinner fa-spin mr-25"></i>Menyimpan...');

            const payload = {
                departemen: departemen,
                id_kavling: [idKavling],
                catatan: catatan,
                konteks: konteks,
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
                success: function(res) {
                    if (res && res.token && typeof csrfHash !== "undefined") {
                        csrfHash = res.token;
                        if (typeof csrfName !== "undefined" && csrfName) {
                            $('input[name="' + csrfName + '"]').val(csrfHash);
                        }
                    }

                    $("#dt-catatan-quick-input").val("");
                    $("#dt-catatan-quick-add-panel").prop("hidden", true);
                    $("#dt-catatan-quick-add-toggle").attr("aria-expanded", "false").removeClass("active");

                    // Refresh latest_notes dari endpoint history + refresh panel riwayat jika terbuka/pernah dimuat
                    $.getJSON(base_url + "api/catatan-kavling/" + encodeURIComponent(idKavling) + "?departemen=&page=1&per_page=10", function(histRes) {
                        const histData = (histRes && histRes.data) ? histRes.data : {};
                        if (typeof dr === "object" && dr) {
                            dr.latest_notes = histData.latest_notes || {};
                            renderLatestDepartemenNotes(dr);
                        } else {
                            renderLatestDepartemenNotes({
                                kavling: { id: idKavling },
                                latest_notes: histData.latest_notes || {},
                            });
                        }
                    });

                    if ($card.data("history-loaded") || $("#dt-catatan-history-panel").prop("hidden") === false) {
                        loadCatatanKavlingHistory(idKavling, $("#dt-catatan-history-dept-filter").val(), 1);
                    }
                    $("#dt-riwayat-timeline").data("loaded", false);
                    if ($("#dt-riwayat").hasClass("active")) {
                        loadKavlingHistory(idKavling, $("#dt-riwayat-module-filter").val(), false);
                    }
                    if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.refreshIfOpen === "function") {
                        window.SiteplanQuickDetail.refreshIfOpen();
                    }

                    Swal.fire({
                        icon: "success",
                        title: (res && res.messages) || "Catatan berhasil disimpan",
                        timer: 1400,
                        showConfirmButton: false,
                    });
                },
                error: function(xhr) {
                    const resp = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
                    if (resp.token && typeof csrfHash !== "undefined") {
                        csrfHash = resp.token;
                    }
                    Swal.fire({
                        icon: "error",
                        title: "Gagal menyimpan catatan",
                        text: resp.messages || "Terjadi kesalahan saat menyimpan catatan.",
                    });
                },
                complete: function() {
                    $btn.prop("disabled", false).html('<i class="fas fa-save mr-25"></i>Simpan Catatan');
                },
            });
        });

    function renderRetensiHasilAkadItems(items) {
        const retensiItems = (Array.isArray(items) ? items : []).filter(v => v.jenis === 'retensi' && parseFloat(v.nominal || 0) > 0);

        if (retensiItems.length === 0) {
            return `<div class="detail-summary-empty">
                <i class="far fa-folder-open"></i>
                <span>Belum ada rencana retensi</span>
            </div>`;
        }

        const rows = retensiItems.map(function(v) {
            const nominal = parseFloat(v.nominal || 0);
            const sudahCair = parseFloat(v.sudah_cair || 0);
            let status = '-';
            let badgeClass = 'badge-secondary';
            if (v.is_locked) {
                if (sudahCair >= nominal - 0.01) {
                    status = 'Sudah cair';
                    badgeClass = 'badge-success';
                } else {
                    status = 'Diajukan pencairan';
                    badgeClass = 'badge-warning';
                }
            }

            return `
                <div class="detail-cashout-timeline-item">
                    <div class="detail-info-row">
                        <div class="detail-info-col">
                            <span class="detail-info-label">${detailEscapeHtml(v.nama_jaminan || 'Retensi')}</span>
                            <span class="detail-info-value">${detailRupiah(nominal)}</span>
                        </div>
                        <div class="detail-info-col text-right">
                            <span class="detail-status-badge ${badgeClass}">${status}</span>
                        </div>
                    </div>
                </div>`;
        }).join('');

        return `<div class="detail-cashout-timeline">${rows}</div>`;
    }

    function renderPengajuanHasilAkad(listPengajuan) {
        const pengajuan = (Array.isArray(listPengajuan) ? listPengajuan : [])
            .filter(v => v.status !== 'void');

        const section = $("#s-pa-pengajuan-section");
        if (pengajuan.length === 0) {
            section.addClass("d-none");
            setText("#s-pa-pengajuan", "");
            return;
        }

        const statusMap = {
            active: { label: 'Aktif', cls: 'badge-secondary' },
            partial: { label: 'Sebagian cair', cls: 'badge-warning' },
            paid: { label: 'Sudah cair', cls: 'badge-success' },
        };

        const rows = pengajuan.map(function(v) {
            const status = statusMap[v.status] || {
                label: v.status || '-',
                cls: 'badge-secondary',
            };
            const itemList = (Array.isArray(v.details) ? v.details : []).map(function(item) {
                if (item.jenis === 'retensi') {
                    return `Retensi ${detailEscapeHtml(item.nama_jaminan || '')}`.trim();
                }

                return `Termin ${detailEscapeHtml(item.urutan_tenor || '-')}`;
            }).join(', ');

            return `
                <div class="detail-summary-list-item">
                    <div class="detail-info-row">
                        <div class="detail-info-col">
                            <span class="detail-info-label">Pengajuan #${detailEscapeHtml(v.id || '-')}</span>
                            <span class="detail-info-value">${v.tanggal_pengajuan ? format_date(v.tanggal_pengajuan) : '-'}</span>
                        </div>
                        <div class="detail-info-col text-right">
                            <span class="detail-status-badge ${status.cls}">${detailEscapeHtml(status.label)}</span>
                            <span class="detail-info-value">${detailRupiah(v.total_pengajuan)}</span>
                        </div>
                    </div>
                    <div class="detail-summary-item-note">
                        ${itemList ? `${itemList} &middot; ` : ''}Sudah cair ${detailRupiah(v.total_cair)}
                    </div>
                </div>`;
        }).join('');

        setText("#s-pa-pengajuan", `<div class="detail-summary-list">${rows}</div>`);
        section.removeClass("d-none");
    }

    function renderRetensiHasilAkad(pa) {
        if (modalHasilAkadChart) {
            modalHasilAkadChart.destroy();
            modalHasilAkadChart = null;
        }

        const items = pa && Array.isArray(pa.items) ? pa.items : [];
        const plan = pa && pa.plan ? pa.plan : null;
        const totalHasilAkad = plan ? parseFloat(plan.total_hasil_akad || 0) : 0;

        renderPengajuanHasilAkad(pa && pa.list_pengajuan);

        applyLoadingEffect("#s-pa-retensi")
        setTimeout(() => {
            setText("#s-pa-retensi", renderRetensiHasilAkadItems(items))
            removeLoadingEffect("#s-pa-retensi");
        }, 500);

        let ctx = document.getElementById('hasilAkadChart');
        if (!ctx) {
            return;
        }
        ctx = ctx.getContext('2d');

        if (!plan || totalHasilAkad <= 0) {
            setText("#s-pa_total_hasil_akad", '-');
            setText("#s-pa_total_cair", '-');
            $("#hasilAkadChart-empty").show();
            $("#hasilAkadChart").hide();
            return;
        }

        const totalCair = items
            .filter(v => v.jenis === 'tenor')
            .reduce((sum, v) => sum + (parseFloat(v.sudah_cair || 0)), 0);
        const sisa = Math.max(0, totalHasilAkad - totalCair);

        setText("#s-pa_total_hasil_akad", detailRupiah(totalHasilAkad));
        setText("#s-pa_total_cair", detailRupiah(totalCair));

        $("#hasilAkadChart-empty").hide();
        $("#hasilAkadChart").show();

        const percentLabel = Math.round((totalCair / totalHasilAkad) * 100) + '%';
        const isLunas = sisa <= 0.01 && totalCair > 0;

        modalHasilAkadChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Sudah Cair', 'Belum Cair'],
                datasets: [{
                    data: [totalCair, sisa],
                    backgroundColor: ['#28c76f', '#e2e8f0'],
                    borderWidth: 0
                }]
            },
            plugins: [{
                id: 'hasilAkadCenterText',
                afterDraw(chart) {
                    const { ctx, chartArea: { top, bottom, left, right } } = chart;
                    const cx = (left + right) / 2, cy = (top + bottom) / 2;
                    ctx.save();
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.font = '700 20px sans-serif';
                    ctx.fillStyle = document.body.classList.contains('dark-layout') ? '#f8fafc' : '#020617';
                    ctx.fillText(percentLabel, cx, cy - 9);
                    ctx.font = '700 11px sans-serif';
                    ctx.fillStyle = isLunas ? '#28c76f' : '#b45309';
                    ctx.fillText(isLunas ? 'CAIR' : 'BELUM CAIR', cx, cy + 11);
                    ctx.restore();
                }
            }],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.raw !== null) {
                                    label += 'Rp ' + num_format(context.raw);
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        });
    }


    function isSudah(e) {
        if (e)
            return `<i class="fa fa-solid fa-check"></i> Sudah`
        return `-`
    }

    function setStatusMkdtBadge(status) {
        $("#s-status_mkdt").text(status || '-')
            .removeClass('badge-success badge-secondary badge-danger')
            .addClass(status === 'Akad' ? 'badge-success' : (status === 'Batal' ? 'badge-danger' : 'badge-secondary'));
    }

    function setAmenityChip(id, val) {
        const ok = !!val;
        $(id).text(ok ? 'Sudah' : 'Belum')
            .removeClass('badge-success badge-secondary')
            .addClass(ok ? 'badge-success' : 'badge-secondary');
    }

    function last_update(id, username = null, date = null) {
        let u = '-',
            t = '-'
        if (username) {
            u = username
            t = format_datetime(date)
        }
        $(id).html(`Terakhir diubah oleh: <b>${u}</b>, pada: <b>${t}</b> `);
    }

    let detailModalRedesignPrepared = false;

    function detailMoneyValue(value) {
        if (value === null || value === undefined || value === '') return 0;
        if (typeof value === 'number') return value;
        return Number(String(value).replace(/[^0-9.-]/g, '')) || 0;
    }

    function detailRupiah(value) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(detailMoneyValue(value));
    }

    function detailDocFilename(url) {
        if (!url) return 'Belum diunggah';
        const clean = String(url).split('?')[0];
        const name = decodeURIComponent(clean.split('/').pop() || '');
        return name || 'Belum diunggah';
    }

    function detailEscapeHtml(value) {
        return $('<div>').text(value === null || value === undefined || value === '' ? '-' : value).html();
    }

    function detailEscapeAttr(value) {
        return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, function(char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }

    function detailSafeUrl(url) {
        const raw = String(url || '').trim();
        if (!raw) return '';
        return /^(https?:\/\/|\/)/i.test(raw) ? raw : '';
    }

    function detailHasValue(value) {
        return value !== null && value !== undefined && String(value).trim() !== '';
    }

    function buildDetailCashoutMeta(row) {
        const safeRow = row || {};
        const badges = [];
        if (detailHasValue(safeRow.no_voucher)) {
            badges.push(`<span class="badge badge-light-secondary mr-25 mb-25 detail-cashout-voucher-badge" style="font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;">${detailEscapeHtml(safeRow.no_voucher)}</span>`);
        }
        if (detailHasValue(safeRow.departemen)) {
            badges.push(`<span class="badge badge-light-primary mr-25 mb-25 detail-cashout-dept-badge">${detailEscapeHtml(safeRow.departemen)}</span>`);
        }
        const kavlingCount = Number(safeRow.kavling_count || 0);
        if (kavlingCount > 1) {
            badges.push(`<span class="badge badge-light-warning mr-25 mb-25 detail-cashout-multi-badge">Multi-Kavling (${kavlingCount} kav)</span>`);
        }

        const coaBiaya = [safeRow.coa_no_akun, safeRow.coa_nama_akun].filter(detailHasValue).join(' - ');
        const coaKas = [safeRow.coa_kas_no_akun, safeRow.coa_kas_nama_akun].filter(detailHasValue).join(' - ');
        const accessUrl = detailSafeUrl(safeRow.lampiran_access_url);
        const downloadUrl = detailSafeUrl(safeRow.lampiran_download_url);

        const lampiranHtml = accessUrl
            ? `
                <div class="detail-finance-breakdown-item mt-25 detail-cashout-lampiran-actions">
                    <a href="${detailEscapeAttr(accessUrl)}" target="_blank" rel="noopener noreferrer"
                        class="btn btn-outline-primary btn-sm py-0 px-50 detail-cashout-lampiran-preview"
                        title="${detailEscapeAttr(safeRow.lampiran_name || 'Lihat Lampiran')}">
                        <i class="fas fa-eye mr-25" aria-hidden="true"></i>Preview
                    </a>
                    ${downloadUrl ? `
                    <a href="${detailEscapeAttr(downloadUrl)}" target="_blank" rel="noopener noreferrer"
                        class="btn btn-outline-secondary btn-sm py-0 px-50 detail-cashout-lampiran-download"
                        title="${detailEscapeAttr(safeRow.lampiran_name || 'Unduh Lampiran')}">
                        <i class="fas fa-download mr-25" aria-hidden="true"></i>Unduh
                    </a>` : ''}
                </div>
            `
            : '';

        return {
            badgesHtml: badges.length ? `<div class="mt-25">${badges.join('')}</div>` : '',
            coaBiaya,
            coaKas,
            kavlingCount,
            lampiranHtml
        };
    }

    function detailTextValue(value) {
        return value === null || value === undefined || value === '' ? '-' : value;
    }

    function detailPercentValue(value) {
        const n = Number(String(value || '0').replace('%', '')) || 0;
        return Math.max(0, Math.min(100, n));
    }

    function renderTipeDetailFile(selector, label, accessUrl, downloadUrl) {
        const safeLabel = detailEscapeHtml(label);

        if (!accessUrl) {
            $(selector).html(`
                <div class="detail-spec-file-preview">
                    <div class="detail-spec-file-empty">Belum ada file</div>
                </div>
                <div class="detail-spec-file-body">
                    <div class="detail-mini-label">${safeLabel}</div>
                    <div class="detail-mini-value">-</div>
                </div>
            `);
            return;
        }

        const previewUrl = detailEscapeHtml(accessUrl);
        const actionUrl = detailEscapeHtml(downloadUrl || accessUrl);
        $(selector).html(`
            <a class="detail-spec-file-preview" href="${actionUrl}" target="_blank" rel="noopener">
                <img src="${previewUrl}" alt="${safeLabel}">
            </a>
            <div class="detail-spec-file-body">
                <div class="detail-mini-label">${safeLabel}</div>
                <a class="btn btn-outline-primary btn-sm detail-file-btn" href="${actionUrl}" target="_blank" rel="noopener">
                    <i class="fas fa-external-link-alt mr-50"></i> Lihat / Unduh
                </a>
            </div>
        `);
    }

    function loadTipeDetail(tipe, kavling) {
        const data = tipe || {};
        let tipeLabel = [
            detailTextValue(data.no_tipe_rumah),
            detailTextValue(data.tipe_rumah)
        ].filter((item) => item !== '-').join(' / ');

        if (!tipe) {
            const tipeManual = kavling && kavling.tipe_manual ? String(kavling.tipe_manual).trim() : '';
            tipeLabel = tipeManual ? `Belum ditetapkan (Rencana: ${tipeManual})` : 'Belum ditetapkan';
        } else if (!tipeLabel) {
            tipeLabel = '-';
        }

        $("#dt-spesifikasi-tipe").text(tipeLabel);
        $("#dt-spesifikasi-lb").text(data.lb ? `${data.lb} m2` : '-');
        $("#dt-spesifikasi-lt").text(data.lt ? `${data.lt} m2` : '-');
        $("#dt-spesifikasi-kamar-tidur").text(detailTextValue(data.jumlah_kamar_tidur));
        $("#dt-spesifikasi-kamar-mandi").text(detailTextValue(data.jumlah_kamar_mandi));
        $("#dt-spesifikasi-atap").text(detailTextValue(data.spesifikasi_teknis_atap));
        $("#dt-spesifikasi-dinding").text(detailTextValue(data.spesifikasi_teknis_dinding));
        $("#dt-spesifikasi-lantai").text(detailTextValue(data.spesifikasi_teknis_lantai));
        $("#dt-spesifikasi-pondasi").text(detailTextValue(data.spesifikasi_teknis_pondasi));

        renderTipeDetailFile(
            "#dt-spesifikasi-gambar-tipe",
            "Gambar Ilustrasi",
            data.gambar_tipe_access_url,
            data.gambar_tipe_download_url
        );
        renderTipeDetailFile(
            "#dt-spesifikasi-gambar-denah",
            "Denah Arsitektural",
            data.gambar_denah_access_url,
            data.gambar_denah_download_url
        );
    }

    function detailAccordionItem(parentId, itemId, title, isOpen = false) {
        return `
            <div class="detail-accordion-card">
                <button class="detail-accordion-toggle" type="button" data-toggle="collapse"
                    data-target="#${itemId}" aria-expanded="${isOpen ? 'true' : 'false'}"
                    aria-controls="${itemId}">
                    <span>${title}</span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div id="${itemId}" class="collapse ${isOpen ? 'show' : ''}" data-parent="#${parentId}">
                    <div class="detail-accordion-body" id="${itemId}-body"></div>
                </div>
            </div>`;
    }

    function detailTagihanSummaryCard() {
        return `
            <div class="detail-tagihan-card" data-tagihan-card="semua">
                <input type="hidden" id="dt-total_tagihan_semua" name="dt-total_tagihan_semua">
                <input type="hidden" id="dt-sudah_bayar_semua" name="dt-sudah_bayar_semua">
                <div class="detail-tagihan-grid">
                    <div class="detail-tagihan-col-total">
                        <div class="detail-card-icon"><i class="fas fa-file-invoice-dollar"></i></div>
                        <div>
                            <div class="detail-tagihan-label">Total Tagihan</div>
                            <div class="detail-tagihan-total" id="dt-total_tagihan_semua_text">Rp 0</div>
                        </div>
                    </div>
                    <div class="detail-tagihan-col-status">
                        <div class="detail-tagihan-side">
                            <div class="detail-tagihan-side-block">
                                <div class="detail-tagihan-side-label">Sudah Dibayar</div>
                                <div class="detail-tagihan-side-value" id="dt-sudah_bayar_semua_text">Rp 0</div>
                            </div>
                            <div class="detail-tagihan-side-block">
                                <div class="detail-tagihan-side-label">Status</div>
                                <span class="detail-status-badge badge-secondary" id="dt-tagihan-status-badge">Belum Lunas</span>
                            </div>
                        </div>
                        <div class="detail-tagihan-progress-wrap">
                            <div class="detail-progress-track">
                                <div class="detail-progress-fill is-empty" id="detail-tagihan-semua-bar"></div>
                            </div>
                            <div class="detail-tagihan-progress-labels">
                                <span>0%</span>
                                <span id="dt-tagihan-percent-text">0% Paid</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;
    }

    function renderTagihanSummaryCard(total, paid) {
        const percent = total > 0 ? Math.max(0, Math.min(100, (paid / total) * 100)) : 0;
        const isLunas = total > 0 && paid >= total;

        $('#dt-total_tagihan_semua_text').text(detailRupiah(total));
        $('#dt-sudah_bayar_semua_text').text(detailRupiah(paid));
        $('#dt-tagihan-percent-text').text(`${Math.round(percent)}% Paid`);
        $('#detail-tagihan-semua-bar')
            .css('width', `${percent}%`)
            .toggleClass('is-empty', percent <= 0)
            .toggleClass('is-partial', percent > 0 && percent < 100);
        $('#dt-tagihan-status-badge')
            .text(isLunas ? 'Lunas' : 'Belum Lunas')
            .toggleClass('badge-success', isLunas)
            .toggleClass('badge-secondary', !isLunas);
    }

    function prepareDetailModalRedesign() {
        if (detailModalRedesignPrepared || !$('#modal_detail').length) return;
        detailModalRedesignPrepared = true;

        $('#dtt-hj-tab').text('Keuangan');
        $('#dt-stdetail-tab').text('Status Konsumen');
        $('#dt-legal-tab').text('Legal & Pajak');
        $('#dt-tagihan-tab, #dt-cashout-tab, #dt-pajak-tab').closest('.nav-item').addClass('detail-legacy-hidden');


        buildDetailFinancePanel();
        buildDetailStatusPanel();
        buildDetailLegalPanel();
        buildDetailProductionPanel();
        bindDetailModalRedesignEvents();
    }

    function buildDetailFinancePanel() {
        const $finance = $('#dtt-hj');
        if ($('#detailFinanceLayout').length) return;

        const $hargaContent = $finance.children().detach();

        $('#dt-tagihan').empty().append(`
            <small id="last_update_keuangan" class="text-muted d-block mb-1"></small>
            <div id="detail-tagihan-cards">
                ${detailTagihanSummaryCard()}
            </div>
        `);

        const $tagihanContent = $('#dt-tagihan').children().detach();
        $('#dt-fm-prod-bayar_produksi').empty();

        $finance.append(`
            <div class="detail-finance-layout" id="detailFinanceLayout">
                <div class="detail-finance-main">
                    <div class="detail-finance-overview">
                        <div class="detail-finance-overview-total"></div>
                        <div class="detail-mini-card">
                            <div class="detail-mini-label">Cash In</div>
                            <div class="detail-mini-value detail-text-primary" id="dt-finance-income-total">Rp 0</div>
                            <small class="text-muted" id="dt-finance-income-count">0 transaksi</small>
                        </div>
                        <div class="detail-mini-card">
                            <div class="detail-mini-label">Cash Out</div>
                            <div class="detail-mini-value detail-text-danger" id="dt-finance-expense-total">Rp 0</div>
                            <small class="text-muted" id="dt-finance-expense-count">0 transaksi</small>
                        </div>
                    </div>
                    <div class="detail-finance-transactions">
                        <section class="detail-summary-card detail-finance-table-card">
                            <div class="divider divider-left"><div class="divider-text">Cash In</div></div>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0" id="dt-finance-income-table">
                                    <thead><tr><th>Tanggal</th><th>Label</th><th class="text-right">Nominal (Rp)</th></tr></thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </section>
                        <section class="detail-summary-card detail-finance-table-card">
                            <div class="divider divider-left"><div class="divider-text">Cash Out</div></div>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0" id="dt-finance-expense-table">
                                    <thead><tr><th>Tanggal</th><th>Item</th><th class="text-right">Nominal (Rp)</th></tr></thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                </div>
                <aside class="detail-finance-pricing detail-price-comparison">
                    <div class="divider divider-left"><div class="divider-text">Rincian Harga Jual, KPR & Dokumen</div></div>
                    <div class="detail-finance-pricing-content"></div>
                </aside>
            </div>
        `);

        $('#detailFinanceLayout .detail-finance-overview-total').prepend($tagihanContent);
        $('#detailFinanceLayout .detail-finance-pricing-content').append($hargaContent);
    }

    function buildDetailStatusPanel() {
        const $status = $('#dt-stdetail');
        if ($('#detailMkdtTimeline').length) return;

        const $cards = $status.children('.detail-dashboard-grid').children('.detail-summary-card');
        if ($cards.length < 3) return;

        const $bookingNodes = $cards.eq(0).children().detach();
        const $sp3kNodes = $cards.eq(1).children().detach();
        const $commandNodes = $cards.eq(2).children().detach();
        const $timeline = $('<div class="detail-status-timeline" id="detailMkdtTimeline" aria-label="Tahapan status konsumen"></div>');

        function addStep(key, header, body) {
            const $step = $(`
                <article class="detail-status-step-card detail-summary-card detail-status-card is-pending" data-status-stage="${key}">
                    <span class="detail-status-marker" aria-label="Menunggu">1</span>
                    <div class="detail-status-step-content">
                        <div class="detail-status-step-header"></div>
                        <div class="detail-status-step-body"></div>
                    </div>
                </article>
            `);
            $step.find('.detail-status-step-header').append(header);
            $step.find('.detail-status-step-body').append(body);
            $timeline.append($step);
        }

        const $bookingHeader = $bookingNodes.eq(0);
        $bookingHeader.find('.detail-status-card-title').first().text('Booking');
        addStep('Booking', $bookingHeader, $bookingNodes.slice(1, 4));

        const $wawancaraHeader = $bookingNodes.eq(4);
        $wawancaraHeader.find('.detail-section-title').first().text('Wawancara');
        addStep('Wawancara', $wawancaraHeader, $bookingNodes.slice(5));

        const $sp3kHeader = $sp3kNodes.eq(0);
        addStep('SP3K', $sp3kHeader, $sp3kNodes.slice(1));

        const $commandHeader = $commandNodes.eq(0);
        $commandHeader.find('.detail-status-card-title').first().text('Perintah Bangun');
        $commandNodes.eq(1).remove();
        addStep('Perintah Bangun', $commandHeader, $commandNodes.slice(2, 4));

        addStep('Akad Indent', $commandNodes.eq(4), $commandNodes.slice(5, 6));
        addStep('Akad AJB', $commandNodes.eq(6), $commandNodes.slice(7));

        $status.empty().append($timeline);
    }

    function renderDetailStatusTimeline(mkdt, currentStatus, kavling) {
        const $timeline = $('#detailMkdtTimeline');
        if (!$timeline.length) return;

        const stages = resolveKavlingTimelineStages(mkdt, currentStatus);
        const stageByKey = new Map(stages.map(stage => [stage.key, stage]));
        const canceled = stageByKey.get('Batal');
        const commandDate = kavling && isValidDate(kavling.perintah_bangun_tgl)
            ? kavling.perintah_bangun_tgl
            : null;
        let commandState = 'pending';
        if (canceled || currentStatus === 'Akad Indent' || currentStatus === 'Akad AJB') {
            commandState = 'done';
        } else if (commandDate) {
            commandState = 'active';
        }

        const markerByState = {
            done: { className: 'is-completed', label: 'Selesai', html: '<i class="fas fa-check"></i>' },
            active: { className: 'is-active', label: 'Berlangsung', html: '<i class="far fa-dot-circle"></i>' },
            pending: { className: 'is-pending', label: 'Belum dimulai', html: '' }
        };

        $timeline.children('.detail-status-step-card').each(function(index) {
            const $step = $(this);
            const key = $step.attr('data-status-stage');
            const timelineStage = stageByKey.get(key);
            let state = key === 'Perintah Bangun'
                ? commandState
                : (timelineStage ? timelineStage.state : 'pending');
            let marker = markerByState[state] || markerByState.pending;
            let markerHtml = marker.html || `<span>${index + 1}</span>`;

            if (timelineStage && timelineStage.state === 'cancel') {
                marker = { className: 'is-batal', label: 'Dibatalkan', html: '<i class="fas fa-times"></i>' };
                markerHtml = marker.html;
            }

            $step
                .removeClass('is-completed is-active is-pending is-batal')
                .addClass(marker.className);
            $step.find('.detail-status-marker')
                .html(markerHtml)
                .attr('aria-label', marker.label);
        });

        let $cancelStep = $timeline.children('[data-status-stage="Batal"]');
        if (canceled && !$cancelStep.length) {
            $cancelStep = $(`
                <article class="detail-status-step-card detail-summary-card detail-status-card is-batal" data-status-stage="Batal">
                    <span class="detail-status-marker" aria-label="Dibatalkan"><i class="fas fa-times"></i></span>
                    <div class="detail-status-step-content">
                        <div class="detail-status-step-header"><strong>Transaksi Dibatalkan</strong></div>
                        <div class="detail-status-step-body text-muted">${format_date_clean(canceled.date)}</div>
                    </div>
                </article>
            `);
            $timeline.append($cancelStep);
        } else if (canceled && $cancelStep.length) {
            $cancelStep.find('.detail-status-step-body').text(format_date_clean(canceled.date));
        } else if (!canceled && $cancelStep.length) {
            $cancelStep.remove();
        }
    }

    function buildDetailLegalPanel() {
        const $legal = $('#dt-legal');
        if ($('#detailLegalSubtabs').length) return;

        const $lastUpdate = $('#last_update_legal').detach();
        const groups = {
            sertifikat: [
                $('#dt-legal-sertifikat').children().detach(),
                $('#dt-legal-pbb').children().detach()
            ],
            pajak: [
                $('#dt-legal-bphtb').children().detach(),
                $('#dt-legal-pph').children().detach(),
                $('#dt-pajak').children().detach()
            ],
            akad: [
                $('#dt-legal-pbg').children().detach(),
                $('#dt-legal-ajb').children().detach()
            ]
        };

        $legal.empty().append($lastUpdate).append(`
            <ul class="nav nav-pills detail-subtabs mt-1" id="detailLegalSubtabs" role="tablist">
                <li class="nav-item"><a class="nav-link active" id="detail-legal-sertifikat-tab" data-toggle="tab" href="#detail-legal-sertifikat-pane" role="tab" aria-controls="detail-legal-sertifikat-pane" aria-selected="true">Sertipikat & PBB</a></li>
                <li class="nav-item"><a class="nav-link" id="detail-legal-pajak-tab" data-toggle="tab" href="#detail-legal-pajak-pane" role="tab" aria-controls="detail-legal-pajak-pane" aria-selected="false">BPHTB, PPH & Bukti Bayar</a></li>
                <li class="nav-item"><a class="nav-link" id="detail-legal-akad-tab" data-toggle="tab" href="#detail-legal-akad-pane" role="tab" aria-controls="detail-legal-akad-pane" aria-selected="false">PBG & AJB/PPJB</a></li>
            </ul>
            <div class="tab-content detail-subtabs-content" id="detailLegalPanels">
                <div class="tab-pane fade show active" id="detail-legal-sertifikat-pane" role="tabpanel" aria-labelledby="detail-legal-sertifikat-tab"></div>
                <div class="tab-pane fade" id="detail-legal-pajak-pane" role="tabpanel" aria-labelledby="detail-legal-pajak-tab"></div>
                <div class="tab-pane fade" id="detail-legal-akad-pane" role="tabpanel" aria-labelledby="detail-legal-akad-tab"></div>
            </div>
        `);

        groups.sertifikat.forEach($content => $('#detail-legal-sertifikat-pane').append($content));
        groups.pajak.forEach($content => $('#detail-legal-pajak-pane').append($content));
        groups.akad.forEach($content => $('#detail-legal-akad-pane').append($content));
    }

    function buildDetailProductionPanel() {
        const $produksi = $('#dt-produksi');
        if ($('#detailProductionSubtabs').length) return;

        const $lastUpdate = $('#last_update_produksi').detach();
        const sections = {
            progress: $('#dt-fm-prod-progress').children().detach(),
            dokumentasi: $('#dt-fm-prod-dokumentasi').children().detach(),
            jalan: $('#dt-fm-prod-jalan').children().detach(),
            listrik: $('#dt-fm-prod-listrik').children().detach(),
            air: $('#dt-fm-prod-air').children().detach()
        };

        $produksi.empty().append($lastUpdate).append(`
            <div class="detail-production-dashboard mt-1">
                <div class="detail-progress-card">
                    <div class="detail-mini-label"><i class="fas fa-chart-line text-primary mr-50"></i> Progres Bangunan</div>
                    <div class="detail-progress-number"><span id="dt-produksi-progress-summary">0</span>%</div>
                    <div class="detail-progress-track mt-1">
                        <div class="detail-progress-fill is-empty" id="dt-produksi-progress-bar"></div>
                    </div>
                    <div class="detail-production-dates">
                        <span>Mulai <strong id="dt-produksi-tanggal-bangun">-</strong></span>
                        <span>Selesai <strong id="dt-produksi-tanggal-selesai">-</strong></span>
                    </div>
                </div>
                <div class="detail-mini-card detail-production-utilities">
                    <div class="detail-mini-label">Utilitas</div>
                    <div class="detail-production-utility-row"><span><i class="fas fa-bolt text-warning mr-50"></i>Listrik</span><strong id="dt-produksi-listrik-summary">-</strong></div>
                    <div class="detail-production-utility-row"><span><i class="fas fa-tint text-info mr-50"></i>Air</span><strong id="dt-produksi-air-summary">-</strong></div>
                </div>
            </div>
            <ul class="nav nav-pills detail-subtabs mt-1" id="detailProductionSubtabs" role="tablist">
                <li class="nav-item"><a class="nav-link active" id="detail-produksi-progress-tab" data-toggle="tab" href="#detail-produksi-progress-pane" role="tab" aria-controls="detail-produksi-progress-pane" aria-selected="true">Progres & Jadwal</a></li>
                <li class="nav-item"><a class="nav-link" id="detail-produksi-dokumentasi-tab" data-toggle="tab" href="#detail-produksi-dokumentasi-pane" role="tab" aria-controls="detail-produksi-dokumentasi-pane" aria-selected="false">Dokumentasi</a></li>
                <li class="nav-item"><a class="nav-link" id="detail-produksi-jalan-tab" data-toggle="tab" href="#detail-produksi-jalan-pane" role="tab" aria-controls="detail-produksi-jalan-pane" aria-selected="false">Jalan</a></li>
                <li class="nav-item"><a class="nav-link" id="detail-produksi-listrik-tab" data-toggle="tab" href="#detail-produksi-listrik-pane" role="tab" aria-controls="detail-produksi-listrik-pane" aria-selected="false">Listrik</a></li>
                <li class="nav-item"><a class="nav-link" id="detail-produksi-air-tab" data-toggle="tab" href="#detail-produksi-air-pane" role="tab" aria-controls="detail-produksi-air-pane" aria-selected="false">Air</a></li>
            </ul>
            <div class="tab-content detail-subtabs-content" id="detailProductionPanels">
                <div class="tab-pane fade show active" id="detail-produksi-progress-pane" role="tabpanel" aria-labelledby="detail-produksi-progress-tab"></div>
                <div class="tab-pane fade" id="detail-produksi-dokumentasi-pane" role="tabpanel" aria-labelledby="detail-produksi-dokumentasi-tab"></div>
                <div class="tab-pane fade" id="detail-produksi-jalan-pane" role="tabpanel" aria-labelledby="detail-produksi-jalan-tab"></div>
                <div class="tab-pane fade" id="detail-produksi-listrik-pane" role="tabpanel" aria-labelledby="detail-produksi-listrik-tab"></div>
                <div class="tab-pane fade" id="detail-produksi-air-pane" role="tabpanel" aria-labelledby="detail-produksi-air-tab"></div>
            </div>
        `);

        $('#detail-produksi-progress-pane').append(sections.progress);
        $('#detail-produksi-dokumentasi-pane').append(sections.dokumentasi);
        $('#detail-produksi-jalan-pane').append(sections.jalan);
        $('#detail-produksi-listrik-pane').append(sections.listrik);
        $('#detail-produksi-air-pane').append(sections.air);
    }

    function bindDetailModalRedesignEvents() {
        $(document)
            .off('change.detailRedesign', '#dt-listrik_jenis')
            .on('change.detailRedesign', '#dt-listrik_jenis', function() {
                if (this.value == "PLN") {
                    $("#dt-listrik-pln-input-form").removeClass("hidden");
                    $("#listrik_disediakan").addClass("hidden");
                } else {
                    $("#dt-listrik-pln-input-form").addClass("hidden");
                    $("#listrik_disediakan").removeClass("hidden");
                }
            });

        $(document)
            .off('change.detailRedesign', '#dt-air_jenis')
            .on('change.detailRedesign', '#dt-air_jenis', function() {
                if (this.value == "Air Tanah") {
                    $("#dt-air_tanah-input_form").removeClass("hidden");
                    $("#dt-air_komunal-input_form").addClass("hidden");
                    $("#dt-air_pdam-input_form").addClass("hidden");
                } else if (this.value == "Komunal Warga") {
                    $("#dt-air_tanah-input_form").addClass("hidden");
                    $("#dt-air_komunal-input_form").removeClass("hidden");
                    $("#dt-air_pdam-input_form").addClass("hidden");
                } else {
                    $("#dt-air_tanah-input_form").addClass("hidden");
                    $("#dt-air_komunal-input_form").addClass("hidden");
                    $("#dt-air_pdam-input_form").removeClass("hidden");
                }
            });

        $(document)
            .off('click.detailFinanceToggle', '.detail-finance-toggle-btn')
            .on('click.detailFinanceToggle', '.detail-finance-toggle-btn', function() {
                const $tbody = $(this).closest('tbody');
                const rows = $tbody.data('finance-rows') || [];
                const type = $tbody.data('finance-type') || 'expense';
                const expanded = !!$tbody.data('finance-expanded');
                renderFinanceFlowTable($tbody, rows, type, !expanded);
            });
    }

    function loadPL(pl) {
        //load harga pricelist
        if (pl) {
            $.each(pl, function(i, v) {
                if (i === 'tgl_harga' || i === 'keterangan') return;
                applyLoadingEffect("#dt-pl_" + i, v)
                setTimeout(() => {
                    $("#dt-pl_" + i).text(num_format(v))
                    removeLoadingEffect("#dt-pl_" + i, v);
                }, 500);

            });
            setDatePicker(pl.tgl_harga, "#dt-pl_tgl_harga")
            $("#dt-pl_keterangan").html(pl.keterangan || '-')
        }

    }

    // buka gambar embed di catatan pricelist dalam lightbox
    $(document).on('click', '#dt-pl_keterangan img', function() {
        $('#modal_image_lightbox_img').attr('src', $(this).attr('src'));
        $('#modal_image_lightbox').modal('show');
    });

    function renderDetailBackfillBadge(kavling) {
        const $badge = $("#detail-backfill-badge");
        if (!$badge.length) return;

        if (!kavling || Number(kavling.is_selesai_backfill || 0) !== 1) {
            $badge.prop("hidden", true);
            $("#dt-backfill_jenis_akad").text("-").removeClass("is-subsidi is-komersil");
            $("#dt-backfill_tahun").text("-").prop("hidden", true);
            $("#dt-backfill_catatan").text("").prop("hidden", true);
            $("#dt-backfill_meta").text("");
            return;
        }

        const jenisRaw = String(kavling.backfill_jenis_akad || "").trim().toLowerCase();
        const isSubsidi = jenisRaw === "subsidi";
        const isKomersil = jenisRaw === "komersil";
        const jenisLabel = isSubsidi ? "Akad Subsidi" : (isKomersil ? "Akad Komersil" : "Selesai");

        $("#dt-backfill_jenis_akad")
            .text(jenisLabel)
            .removeClass("is-subsidi is-komersil")
            .addClass(isKomersil ? "is-komersil" : "is-subsidi");

        const tahunVal = kavling.backfill_tahun ? String(kavling.backfill_tahun).trim() : "";
        if (tahunVal !== "") {
            $("#dt-backfill_tahun").text("Tahun " + tahunVal).prop("hidden", false);
        } else {
            $("#dt-backfill_tahun").text("-").prop("hidden", true);
        }

        const catatanVal = kavling.backfill_catatan ? String(kavling.backfill_catatan).trim() : "";
        if (catatanVal !== "") {
            $("#dt-backfill_catatan").text("Catatan: " + catatanVal).prop("hidden", false);
        } else {
            $("#dt-backfill_catatan").text("").prop("hidden", true);
        }

        const byUser = kavling.backfill_by_username ? String(kavling.backfill_by_username).trim() : "-";
        const atFormatted = isValidDate(kavling.backfill_at)
            ? (typeof format_datetime === "function" ? format_datetime(kavling.backfill_at) : String(kavling.backfill_at))
            : "-";
        $("#dt-backfill_meta").text("Ditandai oleh " + byUser + " \u00b7 " + atFormatted);
        $badge.prop("hidden", false);
    }

    function loadKavling(r) {
        renderDetailBackfillBadge(r ? (r.kavling || null) : null);
        if (r.kavling) {
            setDatePicker(r.kavling.perintah_bangun_tgl, '#dt-st_perintah_bangun_tgl')
            changeVal("#dt-st_perintah_bangun_oleh", r.kavling.username)
            src = not_found
            if (r.kavling.perintah_bangun_access_url) {
                src = r.kavling.perintah_bangun_access_url
            }

            $("#dt-pph_ntpn").val(r.kavling.pph42_ntpn)
            $("#dt-pph_nominal_bayar").val(r.kavling.pph42_nilai).keyup()
            setDatePicker(r.kavling.pph42_tgl_bayar, "#dt-pph_tgl_bayar")

        }
        $("#dt-st_list-upload_perintah_bangun_file").prop('href', resolveFileHref(src))
    }

    function updateLegalBadge(id, value, positiveValues, positiveLabel, negativeLabel) {
        const $badge = $(id);
        if (positiveValues.includes(String(value))) {
            $badge.text(positiveLabel).removeClass('badge-secondary badge-danger').addClass('badge-success');
        } else {
            $badge.text(negativeLabel).removeClass('badge-success badge-danger').addClass('badge-secondary');
        }
    }

    function updateSp3kStatusBadge(sp3k) {
        const $badge = $('#dt-sp3k-status-badge');
        if (sp3k && sp3k != "0") {
            $badge.text('Disetujui').removeClass('badge-secondary badge-danger').addClass('badge-success');
        } else {
            $badge.text('Belum SP3K').removeClass('badge-success badge-danger').addClass('badge-secondary');
        }
    }

    function updateSp3kExpiryStyle(expDate) {
        const $el = $('#dt-st_sp3k_tgl_exp');
        if (!expDate || expDate === '0000-00-00') {
            $el.removeClass('detail-text-danger');
            return;
        }
        $el.toggleClass('detail-text-danger', new Date(expDate) < new Date());
    }

    function loadMKDT(mkdt) {
        src = not_found

        $("#dt-st_list-upload_sp3k_file").prop('href', resolveFileHref(src))

        $("#dt-st_list-upload_bast_file").prop('href', resolveFileHref(src))

        $("#dt-btn-bl_here").prop('href', resolveFileHref(src))
        $(".dt-cl-bl_here").prop('src', resolveFileHref(src))

        $("#dt-btn-npwp_here").prop('href', resolveFileHref(src))
        $(".dt-cl-npwp_here").prop('src', resolveFileHref(src))

        $("#dt-btn-ktp_here").prop('href', resolveFileHref(src))
        $(".dt-cl-ktp_here").prop('src', resolveFileHref(src))

        if (mkdt) {
            //load price list dari keuangan
            setDatePicker(mkdt.tgl_harga, "#dt-tgl_harga")
            $("#dt-hargajual").text(num_format(mkdt.harga_jual))
            $("#dt-harga_diskon_hargajual").text(num_format(mkdt.harga_diskon_hargajual))
            $("#dt-hargajual_net").text(num_format(mkdt.harga_jual_net))
            $("#dt-kpr").text(num_format(mkdt.harga_kpr))
            $("#dt-uang_muka").text(num_format(mkdt.harga_uang_muka))
            $("#dt-harga_diskon_uang_muka").text(num_format(mkdt.harga_diskon_uang_muka))
            $("#dt-biaya_adm").text(num_format(mkdt.harga_administrasi))
            $("#dt-bphtb").text(num_format(mkdt.harga_bphtb))
            $("#dt-ppn").text(num_format(mkdt.harga_ppn))
            $("#dt-biaya_proses").text(num_format(mkdt.harga_biaya_proses))
            changeVal("#dt-row", mkdt.row)
            changeVal("#dt-tipe", mkdt.tipe)
            changeVal("#dt-lt", mkdt.lb)
            changeVal("#dt-lb", mkdt.lt)
            changeVal("#dt-is_ajb", mkdt.is_ajb)
            changeVal("#dt-notaris", mkdt.notaris)



            //kpr disetujui
            $("#dt-st_harga_kpr_acc").text(num_format(mkdt.harga_kpr_acc))
            $("#dt-st_harga_penambahan_um").text(num_format(mkdt.harga_penambahan_um))
            $("#dt-st_harga_penambahan").text(num_format(mkdt.harga_penambahan))
            $("#dt-st_harga_penambahan_tanah").text(num_format(mkdt.harga_penambahan_tanah))
            changeVal("#dt-st_keterangan_harga_penambahan", mkdt.keterangan_harga_penambahan)

            //status
            changeVal('#dt-status_mkdt', mkdt.status_mkdt)
            setDatePicker(mkdt.booking_tgl, '#dt-st_booking_tgl')
            const displayBank = mkdt.nama_bank || mkdt.bank || (mkdt.id_bank && mkdt.id_bank != '0' ? mkdt.id_bank : '');
            changeVal('#dt-st_bank', displayBank)

            changeVal('#dt-st_booking_fee', mkdt.booking_fee)

            $("#dt-st_wawancara").prop('checked', mkdt.wawancara)
            setDatePicker(mkdt.wawancara_tgl, '#dt-st_wawancara_tgl')

            changeVal('#dt-st_harga_kpr', mkdt.harga_kpr)
            changeVal('#dt-st_acc_harga_kpr', mkdt.harga_kpr_acc)
            changeVal('#dt-st_harga_turun_kpr', parseFloat(mkdt.harga_kpr) - parseFloat(mkdt.harga_kpr_acc))
            changeVal('#dt-st_sp3k_no', mkdt.sp3k_no)
            setDatePicker(mkdt.sp3k_tgl, "#dt-st_sp3k_tgl")
            setDatePicker(mkdt.sp3k_tgl_exp, "#dt-st_sp3k_tgl_exp")

            $("#dt-sp3k").prop('checked', mkdt.sp3k == "0" || !mkdt.sp3k ? 0 : 1)
            updateSp3kStatusBadge(mkdt.sp3k)
            updateSp3kExpiryStyle(mkdt.sp3k_tgl_exp)

            src = not_found

            if (mkdt.sp3k_access_url) {
                src = mkdt.sp3k_access_url
            }
            $("#dt-st_list-upload_sp3k_file").prop('href', resolveFileHref(src))

            src = not_found
            if (mkdt.ktp_access_url) {
                src = mkdt.ktp_access_url
            }
            $("#dt-btn-ktp_here").prop('href', resolveFileHref(src))
            $(".dt-cl-ktp_here").prop('src', resolveFileHref(src))
            setText('#dt-doc-ktp_name', detailDocFilename(mkdt.ktp_access_url))

            src = not_found
            if (mkdt.npwp_access_url) {
                src = mkdt.npwp_access_url
            }
            $("#dt-btn-npwp_here").prop('href', resolveFileHref(src))
            $(".dt-cl-npwp_here").prop('src', resolveFileHref(src))
            setText('#dt-doc-npwp_name', detailDocFilename(mkdt.npwp_access_url))

            src = not_found
            if (mkdt.data_diri_access_url) {
                src = mkdt.data_diri_access_url
            }
            $("#dt-btn-bl_here").prop('href', resolveFileHref(src))
            $(".dt-cl-bl_here").prop('src', resolveFileHref(src))
            setText('#dt-doc-bl_name', detailDocFilename(mkdt.data_diri_access_url))





            $("#dt-st_akad_indent").prop('checked', mkdt.akad_indent == "1")
            setDatePicker(mkdt.akad_indent_tgl, '#dt-st_akad_indent_tgl')
            setDatePicker(mkdt.rencana_akad_tgl, '#dt-st_rencana_akad_tgl')
            $("#dt-st_akad").prop('checked', mkdt.akad == "0" ? 0 : 1)
            setDatePicker(mkdt.akad_tgl, '#dt-st_akad_tgl')

            changeVal("#dt-st_debitur_no", mkdt.debitur_no)
            changeVal("#dt-st_bast_no", mkdt.bast_no)

            src = not_found
            if (mkdt.bast_access_url) {
                src = mkdt.bast_access_url
            }
            $("#dt-st_list-upload_bast_file").prop('href', resolveFileHref(src))

            // $("#last_update_legal").html(`Terakhir dipudate oleh: ${lg.uadd_by}, pada: ${format_datetime(lg.created_at)} `);
            // if(lg.uedit_by){
            //     $("#last_update_legal").html(`Terakhir dipudate oleh: -${lg.uedit_by}, pada: ${format_datetime(lg.updated_at)} `);
            // }
        }
    }


    function loadLegal(lg) {
        /************************ load table legal ***************************/
        if (lg) {
            for (let i in lg) {
                $("#dt-" + i).val(lg[i]).change();
            }

            if (lg.data) {
                $("#dt-sertifikat_balik_nama").val(lg.data.nama_konsumen ? lg.data.nama_konsumen : '')
                $("#dt-pbb_balik_nama").val(lg.data.nama_konsumen ? lg.data.nama_konsumen : '')
                $("#dt-bphtb_nominal_disetujui").val(lg.data.harga_bphtb ? lg.data.harga_bphtb : '').change().keyup()
            }

            setDatePicker(lg.sertifikat_split_tanggal_terbit, "#dt-sertifikat_split_tanggal_terbit")
            setDatePicker(lg.sertifikat_split_tanggal_berakhir, "#dt-sertifikat_split_tanggal_berakhir")
            setDatePicker(lg.sertifikat_split_tanggal_surat_ukur, "#dt-sertifikat_split_tanggal_surat_ukur")
            setDatePicker(lg.sertifikat_balik_nama_tgl_pengiriman, "#dt-sertifikat_balik_nama_tgl_pengiriman")
            setDatePicker(lg.pbb_pecah_tanggal_bayar, "#dt-pbb_pecah_tanggal_bayar")

            setDatePicker(lg.bphtb_tanggal_verifikasi, "#dt-bphtb_tanggal_verifikasi")
            setDatePicker(lg.bphtb_jatuh_tempo, "#dt-bphtb_jatuh_tempo")
            setDatePicker(lg.bphtb_perpanjang_jatuh_tempo, "#dt-bphtb_perpanjang_jatuh_tempo")
            setDatePicker(lg.bphtb_tanggal_pembayaran, "#dt-bphtb_tanggal_pembayaran")
            setDatePicker(lg.bphtb_tanggal_validasi, "#dt-bphtb_tanggal_validasi")

            setDatePicker(lg.pph_tgl_permohonan, "#dt-pph_tgl_permohonan")
            setDatePicker(lg.pph_tanggal_validasi, "#dt-pph_tanggal_validasi")
            setDatePicker(lg.pph_tgl_bayar, "#dt-pph_tgl_bayar")
            setDatePicker(lg.ajb_tanggal, "#dt-ajb_tanggal")
            setDatePicker(lg.ajb_tanggal_dikirim, "#dt-ajb_tanggal_dikirim")
            setDatePicker(lg.ppjb_tanggal, "#dt-ppjb_tanggal")

            setDatePicker(lg.pbb_balik_nama_tgl_pengiriman, "#dt-pbb_balik_nama_tgl_pengiriman")
            setDatePicker(lg.pbb_tgl_pembetulan, "#dt-pbb_tgl_pembetulan")
            setDatePicker(lg.pbg_tanggal_kirim, "#dt-pbg_tanggal_kirim")
            setDatePicker(lg.pph_tgl_selesai, "#dt-pph_tgl_selesai")

            $("#dt-legal_keterangan").val(lg.keterangan);

            updateLegalBadge('#dt-sertifikat_is_split-badge', lg.sertifikat_is_split, ['1'], 'Split', 'Tidak Split');
            updateLegalBadge('#dt-sertifikat_is_balik_nama-badge', lg.sertifikat_is_balik_nama, ['Sudah'], 'Sudah', 'Belum');
            updateLegalBadge('#dt-pbb_is_balik_nama-badge', lg.pbb_is_balik_nama, ['Sudah'], 'Sudah', 'Belum');
            updateLegalBadge('#dt-pbb_is_pembetulan-badge', lg.pbb_is_pembetulan, ['Iya'], 'Ada', 'Tidak Ada');
            updateLegalBadge('#dt-pbg_is_revisi-badge', lg.pbg_is_revisi, ['Ya'], 'Revisi', 'Tidak Revisi');

            const $pbgBadge = $('#dt-pbg_status-badge');
            const pbgStatus = lg.pbg_status || '';
            $pbgBadge.text(pbgStatus || '-')
                .removeClass('badge-success badge-secondary badge-danger')
                .addClass(pbgStatus === 'Selesai' ? 'badge-success' : pbgStatus === 'Terjadi Masalah' ? 'badge-danger' : 'badge-secondary');

            last_update("#last_update_legal", lg.uadd_by, lg.created_at)
            if (lg.uedit_by) {
                last_update("#last_update_legal", lg.uedit_by, lg.updated_at)
            }

        }

        /************************ end of table legal ***************************/
    }

    function hitungTagihan(r) {
        const hitungMetricTagihan = (total, bayar) => {
            total = parseFloat(total) || 0;
            bayar = parseFloat(bayar) || 0;

            const sisa = Math.max(total - bayar, 0);
            const persen = total > 0 ? Math.min((bayar / total) * 100, 100) : (bayar > 0 ? 100 : 0);

            return {
                total,
                bayar,
                sisa,
                persen: bayar > 0 ? ~~persen + "%" : "0%"
            };
        };

        let um = hitungMetricTagihan(r.total_um, r.sb_um);
        let um_ll = hitungMetricTagihan(r.total_um_ll, r.sb_um_ll);
        let bb = hitungMetricTagihan(r.total_bb, r.sb_bb);

        let total_um = um.total
        let sb_um = um.bayar
        let sisa_um = um.sisa,
            ldp = um.persen;

        let total_um_ll = um_ll.total,
            sb_um_ll = um_ll.bayar
        let sisa_um_ll = um_ll.sisa,
            ldp_ll = um_ll.persen;

        let total_bb = bb.total
        let sb_bb = bb.bayar
        let sisa_bb = bb.sisa,
            ldp_bb = bb.persen;

        let total_semua = parseFloat(r.total_tagihan_semua) || 0,
            sb_semua = parseFloat(r.sudah_bayar_semua) || 0,
            tagihan_semua = hitungMetricTagihan(total_semua, sb_semua),
            sisa_semua = tagihan_semua.sisa,
            ldp_semua = tagihan_semua.persen;
        // console.log(total_semua, sb_semua)
        return {
            sisa_um: sisa_um,
            ldp: ldp,
            total_um: total_um,
            sb_um: sb_um,
            sisa_um_ll: sisa_um_ll,
            ldp_ll: ldp_ll,
            sb_um_ll: sb_um_ll,
            total_um_ll: total_um_ll,
            total_bb: total_bb,
            sb_bb: sb_bb,
            sisa_bb: sisa_bb,
            ldp_bb: ldp_bb,
            total_semua: total_semua,
            sb_semua: sb_semua,
            sisa_semua: sisa_semua,
            ldp_semua: ldp_semua

        }
    }

    function loadTagihan(r) {
        /************************ load table tagihan ***************************/

        let tagihan = hitungTagihan(r);

        changeVal("#dt-total_tagihan_semua", tagihan.total_semua)
        changeVal("#dt-sudah_bayar_semua", tagihan.sb_semua)
        renderTagihanSummaryCard(tagihan.total_semua, tagihan.sb_semua)

        if (r.ku)
            $("#last_update_keuangan").html("Terakhir diupdate oleh: " + r.ku.username + " pada: " + format_datetime(r.ku.created_at));
        /************************ end of load table tagihan ***************************/
    }

    function loadProduksi(pr, files) {
        /************************ load produksi ***************************/
        if (pr) {
            $("#dt-st_0").prop('checked', pr.st_0)
            $("#dt-st_25").prop('checked', pr.st_25)
            $("#dt-st_50").prop('checked', pr.st_50)
            $("#dt-st_75").prop('checked', pr.st_75)
            $("#dt-st_100").prop('checked', pr.st_100)
            $("#dt-st_saluran").prop('checked', pr.st_saluran)
            $("#dt-st_jalan").prop('checked', pr.st_jalan)
            $("#dt-st_air").prop('checked', pr.st_air)
            $("#dt-bp").prop('checked', pr.bp)
            $("#dt-lpa").prop('checked', pr.lpa)
            $("#dt-slo").prop('checked', pr.slo)
            $("#dt-sumurbor").prop('checked', pr.sumurbor)

            setDatePicker(pr.lpa_tanggal, "#dt-lpa_tanggal")

            setDatePicker(pr.tanggal_pembangunan, '#dt-tanggal_pembangunan')
            setDatePicker(pr.tanggal_rencana_selesai_pembangunan, '#dt-tanggal_rencana_selesai_pembangunan')
            setDatePicker(pr.tanggal_selesai_pembangunan, '#dt-tanggal_selesai_pembangunan')

            $("#dt-progres_bangunan").val(pr.progres_bangunan)
            setText("#dt-t_progres_bangunan", pr.progres_bangunan)
            const progress = detailPercentValue(pr.progres_bangunan)
            $("#dt-produksi-progress-summary").text(progress)
            $("#dt-produksi-progress-bar")
                .css('width', `${progress}%`)
                .toggleClass('is-empty', progress <= 0)
                .toggleClass('is-partial', progress > 0 && progress < 100)

            $("#dt-produksi_keterangan").val(pr.keterangan)

            changeVal("#dt-air_jenis", pr.air_jenis);
            changeVal("#dt-listrik_jenis", pr.listrik_jenis);

            changeVal("#dt-listrik_pln", pr.listrik_pln);
            changeVal("#dt-listrik_disediakan_no", pr.listrik_disediakan_no);
            changeVal("#dt-listrik_disediakan_tanggal", pr.listrik_disediakan_tanggal);
            changeVal("#dt-air_deskripsi_unit", pr.air_deskripsi_unit);
            changeVal("#dt-air_pdam_no", pr.air_pdam_no);
            $("#dt-produksi-tanggal-bangun").text(pr.tanggal_pembangunan ? format_date(pr.tanggal_pembangunan) : '-')
            $("#dt-produksi-tanggal-selesai").text(pr.tanggal_selesai_pembangunan ? format_date(pr.tanggal_selesai_pembangunan) : '-')
            $("#dt-produksi-listrik-summary").text(isSudah(pr.st_jalan).replace(/<[^>]*>/g, ''))
            $("#dt-produksi-air-summary").text(isSudah(pr.st_air).replace(/<[^>]*>/g, ''))


            changeVal("#dt-sumurbor_keterangan", pr.sumurbor_keterangan);
            setDatePicker(pr.sumurbor_tanggal, '#dt-sumurbor_tanggal')
            $("#dt-last_update-sumurbor").html(
                `Diubah pada: ${pr.sumurbor_updated ? format_datetime(pr.sumurbor_updated) : '-'},
                    oleh: ${pr.sumurbor_oleh_u ? pr.sumurbor_oleh_u : '-'}`
            )

        } else {
            $("#dt-st_0").prop('checked', false)
            $("#dt-st_25").prop('checked', false)
            $("#dt-st_50").prop('checked', false)
            $("#dt-st_75").prop('checked', false)
            $("#dt-st_100").prop('checked', false)
            $("#dt-st_saluran").prop('checked', false)
            $("#dt-st_jalan").prop('checked', false)
            $("#dt-st_air").prop('checked', false)
            $("#dt-bp").prop('checked', false)
            $("#dt-lpa").prop('checked', false)
            $("#dt-slo").prop('checked', false)
            $("#dt-sumurbor").prop('checked', false)

            setDatePicker(null, "#dt-lpa_tanggal")

            setDatePicker(null, '#dt-tanggal_pembangunan')
            setDatePicker(null, '#dt-tanggal_rencana_selesai_pembangunan')
            setDatePicker(null, '#dt-tanggal_selesai_pembangunan')

            $("#dt-progres_bangunan").val(null)
            setText("#dt-t_progres_bangunan", null)
            $("#dt-produksi-progress-summary").text('0')
            $("#dt-produksi-progress-bar").css('width', '0%').addClass('is-empty').removeClass('is-partial')

            $("#dt-produksi_keterangan").val(null)

            changeVal("#dt-air_jenis", null);
            changeVal("#dt-listrik_jenis", null);

            changeVal("#dt-listrik_pln", null);
            changeVal("#dt-listrik_disediakan_no", null);
            changeVal("#dt-listrik_disediakan_tanggal", null);
            changeVal("#dt-air_deskripsi_unit", null);
            changeVal("#dt-air_pdam_no", null);
            $("#dt-produksi-tanggal-bangun").text('-')
            $("#dt-produksi-tanggal-selesai").text('-')
            $("#dt-produksi-listrik-summary").text('-')
            $("#dt-produksi-air-summary").text('-')

            changeVal("#dt-sumurbor_keterangan", null);
            setDatePicker(null, '#dt-sumurbor_tanggal')
            $("#dt-last_update-sumurbor").html(null)
        }
        // console.log(files)
        if (files)
            showFoto(files, 'dt-', "false", { embedGpsMetadata: true });


        /************************ end of produksi ***************************/
    }
    /************************ load bukti bayar pajak  ***************************/
    function formatDetailPajakRupiah(value) {
        const num = Number(value || 0);
        if (!Number.isFinite(num) || num <= 0) return 'Rp 0';
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function renderDetailPajakCashoutBadge(block) {
        const status = block && block.status ? block.status : 'belum_cashout';
        if (status === 'lunas_cashout') {
            return '<span class="badge badge-light-success">Lunas CashOut</span>';
        }
        if (status === 'sebagian') {
            return '<span class="badge badge-light-warning">Sebagian CashOut</span>';
        }
        return '<span class="badge badge-light-danger">Belum CashOut</span>';
    }

    function renderDetailPajakCashoutHtml(block, nominalPajak) {
        if (!nominalPajak || Number(nominalPajak) <= 0) {
            return '<span class="text-muted">Belum ada nominal pajak</span>';
        }
        const b = block || {};
        const linked = Array.isArray(b.linked_cashouts) ? b.linked_cashouts : [];
        const vouchersHtml = linked.length
            ? linked.map(function (vc) {
                const noVoucher = escapeKavlingHistoryValue(vc.no_voucher || ('#' + (vc.id_cashout || '')));
                const covered = escapeKavlingHistoryValue(formatDetailPajakRupiah(vc.nominal_covered || 0));
                return '<span class="badge badge-light-primary mr-25 mb-25" style="font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;">' +
                    noVoucher + ' (' + covered + ')</span>';
            }).join('')
            : '<span class="text-muted small">Belum ada voucher CashOut</span>';

        return '<div class="d-flex align-items-center justify-content-between flex-wrap mb-25" style="gap:.35rem;">' +
            renderDetailPajakCashoutBadge(b) +
            '<span class="small text-muted">Tercover: <strong>' + escapeKavlingHistoryValue(formatDetailPajakRupiah(b.total_covered || 0)) + '</strong></span>' +
            '</div>' +
            '<div>' + vouchersHtml + '</div>';
    }

    function renderDetailPajakSummary(pajak) {
        const $wrap = $('#dt-pajak-summary-wrap');
        if (!$wrap.length) return;

        if (!pajak || typeof pajak !== 'object') {
            $wrap.html('<div class="alert alert-light border text-muted mb-1 py-75 px-1 small"><i class="fas fa-info-circle mr-50"></i>Belum ada data pajak (PPh Final 4(2) &amp; PPN) yang diinput untuk kavling ini.</div>');
            return;
        }

        const pphCashout = (pajak.cashout && pajak.cashout.pph42) ? pajak.cashout.pph42 : null;
        const ppnCashout = (pajak.cashout && pajak.cashout.ppn) ? pajak.cashout.ppn : null;
        const pphTgl = pajak.pph42_tgl_bayar ? (typeof format_date === 'function' ? format_date(pajak.pph42_tgl_bayar) : pajak.pph42_tgl_bayar) : '-';
        const ppnTgl = pajak.ppn_tgl_bayar ? (typeof format_date === 'function' ? format_date(pajak.ppn_tgl_bayar) : pajak.ppn_tgl_bayar) : '-';

        $wrap.html(`
            <div class="row">
                <div class="col-md-6">
                    <div class="detail-summary-card mb-1">
                        <div class="detail-status-card-header">
                            <div class="detail-card-icon"><i class="fas fa-percent"></i></div>
                            <div class="detail-status-card-title">Ringkasan PPh Final 4(2)</div>
                        </div>
                        <div class="detail-highlight-box">
                            <span class="detail-highlight-label">Nominal PPh 4(2) ${pajak.pph42_tarif_label ? '(' + escapeKavlingHistoryValue(pajak.pph42_tarif_label) + ')' : ''}</span>
                            <div class="detail-highlight-value">${escapeKavlingHistoryValue(formatDetailPajakRupiah(pajak.pph42_nilai))}</div>
                        </div>
                        <div class="detail-info-row">
                            <div class="detail-info-col">
                                <span class="detail-info-label">ID Billing</span>
                                <div class="detail-info-value">${escapeKavlingHistoryValue(pajak.pph42_id_billing || '-')}</div>
                            </div>
                            <div class="detail-info-col text-right">
                                <span class="detail-info-label">NTPN</span>
                                <div class="detail-info-value">${escapeKavlingHistoryValue(pajak.pph42_ntpn || '-')}</div>
                            </div>
                        </div>
                        <div class="detail-info-row">
                            <div class="detail-info-col">
                                <span class="detail-info-label">Tanggal Bayar</span>
                                <div class="detail-info-value">${escapeKavlingHistoryValue(pphTgl)}</div>
                            </div>
                            <div class="detail-info-col text-right">
                                <span class="detail-info-label">Keterangan</span>
                                <div class="detail-info-value">${escapeKavlingHistoryValue(pajak.pph42_keterangan || '-')}</div>
                            </div>
                        </div>
                        <div class="detail-info-row mb-0">
                            <div class="detail-info-col w-100">
                                <span class="detail-info-label d-block mb-25">Status CashOut Keuangan</span>
                                ${renderDetailPajakCashoutHtml(pphCashout, pajak.pph42_nilai)}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="detail-summary-card mb-1">
                        <div class="detail-status-card-header">
                            <div class="detail-card-icon"><i class="fas fa-file-invoice"></i></div>
                            <div class="detail-status-card-title">Ringkasan PPN</div>
                        </div>
                        <div class="detail-highlight-box">
                            <span class="detail-highlight-label">Nominal PPN ${pajak.ppn_tarif_label ? '(' + escapeKavlingHistoryValue(pajak.ppn_tarif_label) + ')' : ''}</span>
                            <div class="detail-highlight-value">${escapeKavlingHistoryValue(formatDetailPajakRupiah(pajak.ppn_nilai))}</div>
                        </div>
                        <div class="detail-info-row">
                            <div class="detail-info-col">
                                <span class="detail-info-label">No. Faktur</span>
                                <div class="detail-info-value">${escapeKavlingHistoryValue(pajak.ppn_no_faktur || '-')}</div>
                            </div>
                            <div class="detail-info-col text-right">
                                <span class="detail-info-label">ID Billing</span>
                                <div class="detail-info-value">${escapeKavlingHistoryValue(pajak.ppn_id_billing || '-')}</div>
                            </div>
                        </div>
                        <div class="detail-info-row">
                            <div class="detail-info-col">
                                <span class="detail-info-label">NTPN</span>
                                <div class="detail-info-value">${escapeKavlingHistoryValue(pajak.ppn_ntpn || '-')}</div>
                            </div>
                            <div class="detail-info-col text-right">
                                <span class="detail-info-label">Tanggal Bayar</span>
                                <div class="detail-info-value">${escapeKavlingHistoryValue(ppnTgl)}</div>
                            </div>
                        </div>
                        <div class="detail-info-row mb-0">
                            <div class="detail-info-col w-100">
                                <span class="detail-info-label d-block mb-25">Status CashOut Keuangan</span>
                                ${renderDetailPajakCashoutHtml(ppnCashout, pajak.ppn_nilai)}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `);
    }

    function loadBuktiBayarPajak(r) {
        renderDetailPajakSummary(r ? r.pajak : null);

        let dv = ''
        $.each(r.file_pph, function(i, v) {
            const href = v.access_url || file_url('file_upload', v.id);
            dv += `
                <div class="detail-file-tile">
                    <a class="detail-file-preview" href="${href}" target="_blank">
                        <embed src="${href}" class="files-here dt-cl-ktp_here">
                    </a>
                    <div class="detail-file-body">
                        <div class="detail-file-title">Bukti pembayaran ${v.default_filename}</div>
                        <div class="detail-file-meta">${v.keterangan || '-'}</div>
                        <div class="detail-file-meta">Diunggah ${format_datetime(v.upload_at)} (${v.uupload_by || '-'})</div>
                        <div class="detail-file-action">
                            <a href="${href}" class="btn btn-outline-primary btn-sm" target="_blank">
                                <i class="fas fa-external-link-alt"></i> Lihat
                            </a>
                        </div>
                    </div>
                </div>
                 `;
        });
        $("#dt-file_pph42-here").html(dv)

        dv = '';
        $.each(r.file_ppn, function(i, v) {
            const href = v.access_url || file_url('file_upload', v.id);
            dv += `
                <div class="detail-file-tile">
                    <a class="detail-file-preview" href="${href}" target="_blank">
                        <embed src="${href}" class="files-here dt-cl-ktp_here">
                    </a>
                    <div class="detail-file-body">
                        <div class="detail-file-title">Bukti pembayaran ${v.default_filename}</div>
                        <div class="detail-file-meta">${v.keterangan || '-'}</div>
                        <div class="detail-file-meta">Diunggah ${format_datetime(v.upload_at)} (${v.uupload_by || '-'})</div>
                        <div class="detail-file-action">
                            <a href="${href}" class="btn btn-outline-primary btn-sm" target="_blank">
                                <i class="fas fa-external-link-alt"></i> Lihat
                            </a>
                        </div>
                    </div>
                </div>
                 `;
        });
        $("#dt-file_ppn-here").html(dv)

    }

    function loadCashOut(d) {
        let total = 0;
        const rows = Array.isArray(d) ? d : [];
        const $tbody = $("#dt-cashout-table tbody");
        $tbody.empty();

        if (rows.length === 0) {
            $tbody.html(`<tr><td colspan='4' class='text-center'>Data tidak ditemukan</td></tr>`);
        }

        $.each(rows, function(i, val) {
            const safeVal = val || {};
            total += detailMoneyValue(safeVal.nominal);
            const meta = buildDetailCashoutMeta(safeVal);
            const itemSublines = [];
            if (meta.coaBiaya) {
                itemSublines.push(`<div class="detail-finance-breakdown-item"><strong>COA Biaya:</strong> <span>${detailEscapeHtml(meta.coaBiaya)}</span></div>`);
            }
            if (meta.coaKas) {
                itemSublines.push(`<div class="detail-finance-breakdown-item"><strong>Kas/Bank:</strong> <span>${detailEscapeHtml(meta.coaKas)}</span></div>`);
            }

            const ketLines = [];
            if (detailHasValue(safeVal.penerima)) {
                ketLines.push(`<div class="detail-finance-breakdown-item"><strong>Penerima:</strong> <span>${detailEscapeHtml(safeVal.penerima)}</span></div>`);
            }
            ketLines.push(`<div>${detailEscapeHtml(safeVal.keterangan)}</div>`);
            if (meta.lampiranHtml) {
                ketLines.push(meta.lampiranHtml);
            }

            const nominalHtml = meta.kavlingCount > 1 && detailHasValue(safeVal.total_header)
                ? `<div>${detailRupiah(safeVal.nominal)}</div><div class="detail-finance-breakdown-amount small">Total Voucher: ${detailRupiah(safeVal.total_header)}</div>`
                : detailRupiah(safeVal.nominal);

            $tbody.append(`
        <tr>
            <td>
                <div class="detail-finance-label-main">${detailEscapeHtml(safeVal.item)}</div>
                ${meta.badgesHtml}
                ${itemSublines.length ? `<div class="detail-finance-breakdown">${itemSublines.join('')}</div>` : ''}
            </td>
            <td>${safeVal.tanggal_bayar ? detailEscapeHtml(format_date(safeVal.tanggal_bayar)) : '-'}</td>
            <td class="text-right">${nominalHtml}</td>
            <td>${ketLines.join('')}</td>
        </tr>`);
        });

        $("#dt-cashout-summary-total").text(detailRupiah(total));
        $("#dt-cashout-summary-count").text(`${rows.length} item`);
        $("#dt-cashout-summary-status").text(rows.length > 0 ? 'Ada pembayaran' : 'Belum ada data');
    }

    function loadFinanceFlow(data) {
        const incomeRows = Array.isArray(data.income_rows) ? data.income_rows : [];
        const expenseRows = Array.isArray(data.expense_rows) ? data.expense_rows : [];
        const incomeTotal = detailMoneyValue(data.income_total);
        const expenseTotal = detailMoneyValue(data.expense_total);

        $("#dt-finance-income-total").text(detailRupiah(incomeTotal));
        $("#dt-finance-expense-total").text(detailRupiah(expenseTotal));
        $("#dt-finance-income-count").text(`${incomeRows.length} transaksi`);
        $("#dt-finance-expense-count").text(`${expenseRows.length} transaksi`);

        renderFinanceFlowTable("#dt-finance-income-table tbody", incomeRows, 'income', false);
        renderFinanceFlowTable("#dt-finance-expense-table tbody", expenseRows, 'expense', false);
    }

    const FINANCE_FLOW_PREVIEW_LIMIT = 10;

    function renderFinanceFlowTable(target, rows, type, isExpanded = false) {
        const $tbody = $(target);
        const list = Array.isArray(rows) ? rows : [];
        $tbody
            .data('finance-rows', list)
            .data('finance-type', type)
            .data('finance-expanded', !!isExpanded)
            .empty();

        if (!list.length) {
            $tbody.html(`<tr><td colspan="3" class="text-center">Data tidak ditemukan</td></tr>`);
            return;
        }

        const hasMoreThanLimit = list.length > FINANCE_FLOW_PREVIEW_LIMIT;
        const visibleRows = (hasMoreThanLimit && !isExpanded)
            ? list.slice(0, FINANCE_FLOW_PREVIEW_LIMIT)
            : list;

        visibleRows.forEach(function(row) {
            const safeRow = row || {};
            const date = safeRow.tanggal_transaksi || safeRow.tanggal_bayar || safeRow.tanggal;
            const label = safeRow.label || safeRow.item;
            let labelHtml = '';

            if (type === 'income') {
                const breakdown = Array.isArray(safeRow.breakdown) ? safeRow.breakdown : [];
                const breakdownHtml = breakdown.map(function(item) {
                    return `
                        <div class="detail-finance-breakdown-item">
                            <span class="detail-finance-breakdown-amount">${detailRupiah(item.nominal)}</span>
                            <span aria-hidden="true">&middot;</span>
                            <span>${detailEscapeHtml(item.label)}</span>
                        </div>
                    `;
                }).join('');
                labelHtml = `
                    <div class="detail-finance-label">
                        <div class="detail-finance-label-main">${detailEscapeHtml(label)}</div>
                        ${breakdownHtml ? `<div class="detail-finance-breakdown">${breakdownHtml}</div>` : ''}
                    </div>
                `;
            } else {
                const meta = buildDetailCashoutMeta(safeRow);
                const detailLines = [];
                if (meta.coaBiaya) {
                    detailLines.push(`<div class="detail-finance-breakdown-item"><strong>COA Biaya:</strong> <span>${detailEscapeHtml(meta.coaBiaya)}</span></div>`);
                }
                if (meta.coaKas) {
                    detailLines.push(`<div class="detail-finance-breakdown-item"><strong>Kas/Bank:</strong> <span>${detailEscapeHtml(meta.coaKas)}</span></div>`);
                }
                if (detailHasValue(safeRow.penerima)) {
                    detailLines.push(`<div class="detail-finance-breakdown-item"><strong>Penerima:</strong> <span>${detailEscapeHtml(safeRow.penerima)}</span></div>`);
                }
                if (detailHasValue(safeRow.keterangan)) {
                    detailLines.push(`<div class="detail-finance-breakdown-item"><strong>Ket:</strong> <span>${detailEscapeHtml(safeRow.keterangan)}</span></div>`);
                }
                if (meta.kavlingCount > 1 && detailHasValue(safeRow.total_header)) {
                    detailLines.push(`<div class="detail-finance-breakdown-item"><span class="detail-finance-breakdown-amount">Total Voucher: ${detailRupiah(safeRow.total_header)}</span></div>`);
                }
                if (meta.lampiranHtml) {
                    detailLines.push(meta.lampiranHtml);
                }
                labelHtml = `
                    <div class="detail-finance-label">
                        <div class="detail-finance-label-main">${detailEscapeHtml(label)}</div>
                        ${meta.badgesHtml}
                        ${detailLines.length ? `<div class="detail-finance-breakdown">${detailLines.join('')}</div>` : ''}
                    </div>
                `;
            }

            $tbody.append(`
                <tr>
                    <td>${date ? detailEscapeHtml(format_date(date)) : '-'}</td>
                    <td>${labelHtml}</td>
                    <td class="text-right">${detailRupiah(safeRow.nominal)}</td>
                </tr>
            `);
        });

        if (hasMoreThanLimit) {
            const toggleLabel = isExpanded
                ? `Tampilkan Ringkas (${FINANCE_FLOW_PREVIEW_LIMIT})`
                : `Tampilkan Semua (${list.length})`;
            $tbody.append(`
                <tr class="detail-finance-toggle-row">
                    <td colspan="3" class="text-center">
                        <button type="button" class="btn btn-outline-primary btn-sm detail-finance-toggle-btn" data-finance-type="${detailEscapeAttr(type)}">
                            ${toggleLabel}
                        </button>
                    </td>
                </tr>
            `);
        }
    }

    function loadBayarProduksi(bprod) {
        const hasData = Array.isArray(bprod) && bprod.length > 0;
        $('#detail-cashout-produksi-wrap').toggleClass('d-none', !hasData);

        const $tbody = $('#dt-div-bayar_produksi-here');
        $tbody.empty();
        if (!hasData) return;

        bprod.forEach(function(v) {
            $tbody.append(`
                <tr>
                    <td>${detailEscapeHtml(v.item)}</td>
                    <td>${v.tanggal_bayar ? format_date(v.tanggal_bayar) : '-'}</td>
                    <td class="text-right">${detailRupiah(v.nominal)}</td>
                    <td>${detailEscapeHtml(v.keterangan)}</td>
                </tr>
            `);
        });
    }

if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        isValidDate,
        format_date_clean,
        resolveMkdtStatusInfo,
        renderKavlingTimeline
    };
}

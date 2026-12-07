    var planningTipeMap = {};
    var planningTipePreviewRequestId = 0;

    function planningApiUrl(path) {
        const base = typeof base_url !== "undefined" ? String(base_url || "") : "";
        const cleanBase = base.replace(/\/+$/, "");
        const cleanPath = String(path || "").replace(/^\/+/, "");
        return cleanBase + "/" + cleanPath;
    }

    function planningEscapeHtml(str) {
        return String(str == null ? "" : str).replace(/[&<>"']/g, function (ch) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;",
            }[ch];
        });
    }

    function planningSanitizeAccessUrl(url) {
        const raw = String(url == null ? "" : url).trim();
        if (!raw) return "";
        if (/^(https?:\/\/|\/(?!\/))/i.test(raw)) {
            return raw;
        }
        return "";
    }

    function planningFormatTipeText(tipe) {
        if (!tipe) return "";
        const noTipe = String(tipe.no_tipe_rumah || "").trim();
        const tipeRumah = String(tipe.tipe_rumah || "").trim();
        if (noTipe && tipeRumah) {
            return noTipe + " (" + tipeRumah + ")";
        }
        return noTipe || tipeRumah || ("Tipe #" + (tipe.id_tipe || ""));
    }

    function planningFormatDimension(a, b, unit) {
        const first = String(a == null ? "" : a).trim();
        const second = String(b == null ? "" : b).trim();
        const hasFirst = first !== "" && first !== "0";
        const hasSecond = second !== "" && second !== "0";
        if (!hasFirst && !hasSecond) return "-";
        const firstStr = hasFirst ? first : "-";
        const secondStr = hasSecond ? second : "-";
        return firstStr + " / " + secondStr + (unit ? " " + unit : "");
    }

    function planningFormatSpecValue(val) {
        const text = String(val == null ? "" : val).trim();
        return text || "-";
    }

    function hasCompletePlanningTipeSpec(tipe) {
        if (!tipe || typeof tipe !== "object") return false;
        if (tipe._specLoaded === true) return true;
        return (
            Object.prototype.hasOwnProperty.call(tipe, "spesifikasi_teknis_atap") &&
            Object.prototype.hasOwnProperty.call(tipe, "gambar_tipe_access_url")
        );
    }

    function buildPlanningTipePreviewHtml(tipe) {
        const tipeTitle = planningFormatTipeText(tipe);
        const isSubsidi = Number(tipe.is_subsidi || 0) === 1;
        const isInactive =
            tipe.is_active !== undefined &&
            tipe.is_active !== null &&
            Number(tipe.is_active) === 0;

        const badgesHtml =
            '<div class="planning-tipe-preview-badges">' +
            '<span class="planning-tipe-preview-badge ' +
            (isSubsidi ? "is-subsidi" : "is-komersil") +
            '">' +
            (isSubsidi ? "Subsidi" : "Komersil") +
            "</span>" +
            (isInactive
                ? '<span class="planning-tipe-preview-badge is-inactive">Non-Aktif</span>'
                : "") +
            "</div>";

        const url3d = planningSanitizeAccessUrl(tipe.gambar_tipe_access_url);
        const urlDenah = planningSanitizeAccessUrl(tipe.gambar_denah_access_url);
        const urlKerja = planningSanitizeAccessUrl(tipe.gambar_kerja_access_url);

        const renderThumb = function (url, caption) {
            if (url) {
                const lightboxTitle = caption + " - " + tipeTitle;
                return (
                    '<button type="button" class="planning-tipe-preview-thumb-card planning-tipe-thumb-btn"' +
                    ' data-preview-url="' +
                    planningEscapeHtml(url) +
                    '"' +
                    ' data-preview-title="' +
                    planningEscapeHtml(lightboxTitle) +
                    '"' +
                    ' title="Klik untuk perbesar ' +
                    planningEscapeHtml(caption) +
                    '">' +
                    '<div class="planning-tipe-preview-thumb-img-wrap">' +
                    '<img class="planning-tipe-preview-thumb-img" src="' +
                    planningEscapeHtml(url) +
                    '" alt="' +
                    planningEscapeHtml(caption) +
                    '" loading="lazy">' +
                    '<span class="planning-tipe-preview-thumb-zoom"><i class="fas fa-search-plus"></i></span>' +
                    "</div>" +
                    '<span class="planning-tipe-preview-thumb-caption">' +
                    planningEscapeHtml(caption) +
                    "</span>" +
                    "</button>"
                );
            }
            return (
                '<div class="planning-tipe-preview-thumb-card is-empty">' +
                '<div class="planning-tipe-preview-thumb-img-wrap">' +
                '<span class="planning-tipe-preview-thumb-empty">Belum ada gambar</span>' +
                "</div>" +
                '<span class="planning-tipe-preview-thumb-caption">' +
                planningEscapeHtml(caption) +
                "</span>" +
                "</div>"
            );
        };

        const specs = [
            { label: "LB / LT", value: planningFormatDimension(tipe.lb, tipe.lt, "m²") },
            {
                label: "KT / KM",
                value: planningFormatDimension(tipe.jumlah_kamar_tidur, tipe.jumlah_kamar_mandi, ""),
            },
            { label: "Atap", value: planningFormatSpecValue(tipe.spesifikasi_teknis_atap) },
            { label: "Dinding", value: planningFormatSpecValue(tipe.spesifikasi_teknis_dinding) },
            { label: "Lantai", value: planningFormatSpecValue(tipe.spesifikasi_teknis_lantai) },
            { label: "Pondasi", value: planningFormatSpecValue(tipe.spesifikasi_teknis_pondasi) },
        ];

        const specsHtml = specs
            .map(function (sp) {
                return (
                    '<div class="planning-tipe-preview-spec-item">' +
                    '<span class="planning-tipe-preview-spec-label">' +
                    planningEscapeHtml(sp.label) +
                    "</span>" +
                    '<span class="planning-tipe-preview-spec-val">' +
                    planningEscapeHtml(sp.value) +
                    "</span>" +
                    "</div>"
                );
            })
            .join("");

        const kerjaHtml = urlKerja
            ? '<div class="planning-tipe-preview-actions">' +
              '<a href="' +
              planningEscapeHtml(urlKerja) +
              '" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm planning-tipe-preview-kerja-btn">' +
              '<i class="fas fa-drafting-compass mr-25"></i>Lihat Gambar Kerja</a>' +
              "</div>"
            : "";

        return (
            '<div class="planning-tipe-preview-head">' +
            '<span class="planning-tipe-preview-title">' +
            planningEscapeHtml(tipeTitle) +
            "</span>" +
            badgesHtml +
            "</div>" +
            '<div class="planning-tipe-preview-thumbs">' +
            renderThumb(url3d, "Gambar 3D") +
            renderThumb(urlDenah, "Denah") +
            "</div>" +
            '<div class="planning-tipe-preview-section-title">Spesifikasi Teknis</div>' +
            '<div class="planning-tipe-preview-specs">' +
            specsHtml +
            "</div>" +
            kerjaHtml
        );
    }

    function renderPlanningTipePreview(idTipe) {
        const $preview = $("#planning-tipe-preview");
        if (!$preview.length) return;

        const tipeId = String(idTipe == null ? "" : idTipe).trim();
        const jenisVal = String($("#fm-add_kavling #id_jenis").val() || "").trim();

        if (!tipeId || (jenisVal !== "kavling" && jenisVal !== "ruko")) {
            planningTipePreviewRequestId++;
            $preview.attr("hidden", true).empty();
            return;
        }

        const cached = planningTipeMap[tipeId] || null;
        if (hasCompletePlanningTipeSpec(cached)) {
            planningTipePreviewRequestId++;
            $preview.html(buildPlanningTipePreviewHtml(cached)).removeAttr("hidden");
            return;
        }

        const requestId = ++planningTipePreviewRequestId;
        $preview
            .html(
                '<div class="planning-tipe-preview-loading">' +
                    '<i class="fa fa-spinner fa-spin text-primary"></i>' +
                    "<span>Memuat gambar &amp; spesifikasi tipe...</span>" +
                    "</div>"
            )
            .removeAttr("hidden");

        $.ajax({
            url: planningApiUrl("api/tipe/getone"),
            type: "post",
            data: {
                [csrfName]: csrfHash,
                id_tipe: tipeId,
            },
            dataType: "json",
            success: function (res) {
                if (res && res.token) {
                    csrfHash = res.token;
                }

                const fetched =
                    res && res.data && typeof res.data === "object"
                        ? res.data
                        : res && res.id_tipe
                          ? res
                          : null;

                if (
                    requestId !== planningTipePreviewRequestId ||
                    String($("#fm-add_kavling #id_tipe").val() || "").trim() !== tipeId
                ) {
                    return;
                }

                const currentJenis = String($("#fm-add_kavling #id_jenis").val() || "").trim();
                if (currentJenis !== "kavling" && currentJenis !== "ruko") {
                    $preview.attr("hidden", true).empty();
                    return;
                }

                if (!fetched || !fetched.id_tipe) {
                    $preview
                        .html(
                            '<div class="planning-tipe-preview-alert">Detail spesifikasi tipe tidak ditemukan.</div>'
                        )
                        .removeAttr("hidden");
                    return;
                }

                const normalized = Object.assign({}, fetched, { _specLoaded: true });
                planningTipeMap[String(fetched.id_tipe)] = normalized;
                $preview.html(buildPlanningTipePreviewHtml(normalized)).removeAttr("hidden");
            },
            error: function () {
                if (
                    requestId !== planningTipePreviewRequestId ||
                    String($("#fm-add_kavling #id_tipe").val() || "").trim() !== tipeId
                ) {
                    return;
                }
                $preview
                    .html(
                        '<div class="planning-tipe-preview-alert">Gagal memuat gambar &amp; spesifikasi tipe.</div>'
                    )
                    .removeAttr("hidden");
            },
        });
    }

    function openPlanningTipeLightbox(url, title) {
        const safeUrl = planningSanitizeAccessUrl(url);
        if (!safeUrl) return;
        const $lightbox = $("#modal-planning-tipe-image");
        if (!$lightbox.length) return;

        const safeTitle = String(title || "Preview Gambar Tipe").trim();
        $("#planning-tipe-image-title").text(safeTitle);
        $("#planning-tipe-image-img").attr({
            src: safeUrl,
            alt: safeTitle,
        });
        $("#planning-tipe-image-newtab").attr("href", safeUrl);
        $lightbox.modal("show");
    }

    function syncPlanningTipeManualVisibility() {
        const $container = $("#div_tipe_manual");
        if (!$container.length) return;

        const jenisVal = String($("#fm-add_kavling #id_jenis").val() || "").trim();
        const tipeVal = String($("#fm-add_kavling #id_tipe").val() || "").trim();
        const isKavlingOrRuko = jenisVal === "kavling" || jenisVal === "ruko";

        if (!isKavlingOrRuko || tipeVal !== "") {
            $container.attr("hidden", true).hide();
            $("#fm-add_kavling #tipe_manual").val("");
        } else {
            $container.removeAttr("hidden").show();
        }
    }

    function syncPlanningBatchTipeNote(isBatchEdit) {
        const $note = $("#planning-batch-tipe-note");
        if (!$note.length) return;
        if (isBatchEdit) {
            $note.removeAttr("hidden").show();
        } else {
            $note.attr("hidden", true).hide();
        }
    }

    function tambah_kavling(from_pilih_seleksi = false) {
        if (editdtt.length > 0) {
            return swal('error', "Terjadi Kesalahan.", "Lokasi sudah diisi oleh kavling lain")
        }

        if (dtt.length === 0 && !from_pilih_seleksi) {
            $("#btn_pilih_seleksi, #btn_batal_seleksi, #container_tambah_jalan, #planning_undo_manual_selection").removeClass('d-none').show();
            $("#add_kavling, #edit_kavling_batch, #planning_toggle_btn").hide();
            return;
        }

        if (dtt.length === 0 && from_pilih_seleksi) {
            return swal('warning', 'Peringatan', 'Harus ada seleksi di canvas!');
        }

        $("#fm-add_kavling")

        let shape
        if ($("#tambah_jalan").prop("checked")) {
            shape = dtt
            batchdtt[0] = dtt

            if (dtt.length < 6) {
                return swal('error', "Seleksi manual minimal 3 titik")
            }
        } else {
            shape = stage.find('#sel')[0]
            if (typeof shape === 'undefined') {
                return swal('error', 'Terjadi Kesalahan', 'Seleksi kavling kosong terlebih dahulu')
            }
        }
        planning_reset_simplify_state();
        $("#fm-add_kavling")[0].reset()
        $("#fm-add_kavling #id_tipe").empty()
        $("#fm-add_kavling .select2").val(null).trigger('change')
        renderPlanningTipePreview("")
        syncPlanningBatchTipeNote(false)
        syncPlanningTipeManualVisibility()
        planningSetArahPointsValue("", { renderPreview: false })
        syncPlanningArahJalanVisibility()
        $("#rotation").val("");
        $("#ui-rotation").val("");
        $("#rotation-icon").css("transform", "rotate(0deg)");


        $(".t_luas_legal, .t_luas_produksi, .r_progres").html('-')
        $("#pindah_lokasi_btn").hide()
        act = "add";

        $(".t_luas_legal, .t_luas_produksi, .r_progres").html('-')
        $("#pindah_lokasi_btn").hide()
        act = "add";


        $('#status_tanah').val("Standar").trigger('change');

        if (batchdtt && batchdtt.length > 0 && typeof PolygonClip !== 'undefined' && PolygonClip.computeMABR) {
            interactiveFacadeArrow(batchdtt[0], function(selectedAngle) {
                if (selectedAngle !== null) {
                    $("#rotation").val(selectedAngle.toFixed(1));
                    $("#ui-rotation").val(selectedAngle.toFixed(1));
                    $("#rotation-icon").css("transform", "rotate(" + selectedAngle.toFixed(1) + "deg)");
                }
                $('#modals-slide-in').modal({
                    backdrop: 'static',
                    keyboard: false
                });
                $("#fm-add_kavling #planning_points").val(dtt);
            });
        } else {
            $('#modals-slide-in').modal({
                backdrop: 'static',
                keyboard: false
            });
            $("#fm-add_kavling #planning_points").val(dtt);
        }
    }

    function batal_tambah_kavling() {
        $("#btn_pilih_seleksi, #btn_batal_seleksi, #container_tambah_jalan, #planning_undo_manual_selection").hide();
        $("#add_kavling, #edit_kavling_batch, #planning_toggle_btn").show();
        
        if ($("#tambah_jalan").prop("checked")) {
            $("#tambah_jalan").prop("checked", false).trigger('change');
        }
    }

    /**************************** planning ***************************** */
var act;
//masking kavling on dbl click
if (typeof siteplan !== "undefined") {
  siteplan.on("dblclick dbltap", function (e) {
    if (typeof window.isExportCropModeActive === "function" && window.isExportCropModeActive()) return;
    if (typeof window.isPlanningArahPickActive === "function" && window.isPlanningArahPickActive()) return;
    if (typeof window.isProduksiSegmentPickActive === "function" && window.isProduksiSegmentPickActive()) return;
    if (typeof window.isTargetKerjaCanvasPickActive === "function" && window.isTargetKerjaCanvasPickActive()) return;
    if (typeof isManualSelectionActive === "function" ? isManualSelectionActive() : $("#tambah_jalan").prop("checked")) return;

    let va = $("#pilih-divisi option:selected").val();

    //planning only
    // if (va != 6 roleid) {
    //     Swal.fire({
    //         //position: 'bottom-end',
    //         icon: 'error',
    //         title: "Ubah list data ke pilihan planning",
    //         showConfirmButton: false,
    //         timer: 1500
    //     })
    //     return;
    // }
    dtt = [];

    e = e.evt;

    allowDraw = true;
    addMode = e.ctrlKey;

    downPoint = stage.getPointerPosition();

    if (!addMode) hapus_seleksi();

    let a = stage.getAbsoluteTransform().copy();
    a.invert();
    let l = a.point(downPoint);

    let xy = {
      x: parseInt(l.x, 10),
      y: parseInt(l.y, 10),
    };

    drawMask(xy.x, xy.y);
  });
}

//open modal untuk tambah kavling

// $("#add_kavling").click(function() {});
function planning_split_semicolon(value) {
  return String(value || "")
    .split(";")
    .map((item) => item.trim())
    .filter((item) => item !== "");
}

function planning_normalize_points(value) {
  if (Array.isArray(value)) return value.join(",");
  return String(value || "").trim();
}

function planning_join_semicolon(values) {
  const filtered = values.map(planning_normalize_points).filter((item) => item !== "");
  return filtered.length ? filtered.join(";") + ";" : "";
}

function planning_collect_selection_points() {
  const points = [];

  for (let z = 0; z < batchdtt.length; z++) {
    const point = planning_normalize_points(batchdtt[z]);
    if (point !== "") points.push(point);
  }

  const singlePoint = planning_normalize_points(dtt);
  if (!points.length && singlePoint !== "") points.push(singlePoint);

  return points;
}

function planning_is_kavling_selection() {
  if (!editdtt.length) return false;

  return editdtt.every(function (item) {
    return item && item.data && item.data.tipe == "kavling";
  });
}

var planningSimplifyState = {
  initialized: false,
  active: false,
  originalPoints: "",
  originalBatchDtt: [],
  originalRotation: "",
};

function planning_reset_simplify_state() {
  planningSimplifyState = {
    initialized: false,
    active: false,
    originalPoints: "",
    originalBatchDtt: [],
    originalRotation: "",
  };

  $("#btn-simplify-rect")
    .text("Sederhanakan ke Rect")
    .removeClass("btn-warning")
    .addClass("btn-outline-primary");
}

function planning_capture_simplify_state() {
  planningSimplifyState.initialized = true;
  planningSimplifyState.originalPoints = $("#fm-add_kavling #planning_points").val() || "";
  planningSimplifyState.originalBatchDtt = JSON.parse(
    JSON.stringify(typeof batchdtt !== "undefined" ? batchdtt : []),
  );
  planningSimplifyState.originalRotation = $("#rotation").val() || "";
}

function planning_get_working_points(isEditMode) {
  if (isEditMode) {
    return planning_split_semicolon($("#fm-add_kavling #planning_points").val());
  }

  const batchPoints = (typeof batchdtt !== "undefined" ? batchdtt : [])
    .map(planning_normalize_points)
    .filter((item) => item !== "");

  return batchPoints.length
    ? batchPoints
    : planning_split_semicolon($("#fm-add_kavling #planning_points").val());
}

function planning_set_working_points(points, isEditMode) {
  const normalizedPoints = points
    .map(planning_normalize_points)
    .filter((item) => item !== "");

  if (isEditMode) {
    $("#fm-add_kavling #planning_points").val(normalizedPoints.join(";"));
    return;
  }

  batchdtt = normalizedPoints.slice();
  $("#fm-add_kavling #planning_points").val(normalizedPoints[0] || "");
}

function edit_kavling_batch() {
  if (editdtt.length == 0) return;
  $("#pindah_lokasi_btn").show();
  planning_reset_simplify_state();

  $(".t_luas_legal, .t_luas_produksi, .r_progres").html("-");

  let data, tipe;

  let url = base_url + "/siteplan/get_others";
  tipe = editdtt[0].data.tipe;
  data = editdtt[0].id.substr(6);

  if (tipe == "kavling") {
    data = [];
    url = base_url + "/siteplan/get_kavling_by_multiple_id";
    for (let a = 0; a < editdtt.length; a++) {
      data.push(editdtt[a].id.substr(3));
      tipe = editdtt[a].data.tipe;
    }
  }

  $("#fm-add_kavling")[0].reset();
  $("#fm-add_kavling #id_tipe").empty();
  $("#fm-add_kavling .select2").val(null).trigger("change");
  renderPlanningTipePreview("");
  syncPlanningBatchTipeNote(false);
  syncPlanningTipeManualVisibility();
  planningSetArahPointsValue("", { renderPreview: false });
  syncPlanningArahJalanVisibility();
  $("#rotation").val("");
  $("#ui-rotation").val("");
  $("#rotation-icon").css("transform", "rotate(0deg)");

  $.ajax({
    url: url,
    type: "post",
    data: {
      [csrfName]: csrfHash,
      id_kavling: data,
    },
    dataType: "json",
    beforeSend: function () {
      $("#loading").removeClass("hidden");
    },
    success: function (res) {
      csrfHash = res.token;
      
      let form_jenis = tipe;
      if (tipe === "kavling" && editdtt[0].data && editdtt[0].data.jenis) {
          form_jenis = editdtt[0].data.jenis;
      }
      $("#fm-add_kavling #id_jenis").val(form_jenis).change();

      let r = res.data,
        id_kavling = "",
        id_cluster,
        id_jalan,
        id_tipe,
        no = "",
        points = "";

      $("#fm-add_kavling #id_cluster")
        .append(
          $("<option selected></option>")
            .attr("value", r[0].id_cluster)
            .text(r[0].nama_cluster),
        )
        .trigger("change");
      $("#fm-add_kavling #id_jalan")
        .append(
          $("<option selected></option>")
            .attr("value", r[0].id_jalan)
            .text(r[0].nama_jalan),
        )
        .trigger("change");
      const $tipeSelect = $("#fm-add_kavling #id_tipe");
      $tipeSelect.empty();
      if (tipe === "kavling" && r && r[0] && r[0].id_tipe && Number(r[0].id_tipe) > 0) {
        $tipeSelect
          .append(
            $("<option selected></option>")
              .attr("value", r[0].id_tipe)
              .text(planningFormatTipeText(r[0])),
          )
          .trigger("change");
      } else {
        $tipeSelect.val(null).trigger("change");
        if (tipe === "kavling" && r && r[0]) {
          $("#fm-add_kavling #tipe_manual").val(r[0].tipe_manual || "");
        }
        syncPlanningTipeManualVisibility();
      }
      syncPlanningBatchTipeNote(tipe === "kavling" && Array.isArray(r) && r.length > 1);

      if (tipe == "kavling") {
        if (r.length > 0) {
          for (let a = 0; a < r.length; a++) {
            id_kavling += r[a].id_kavling + ";";
            no += r[a].no_kavling + ";";
            id_cluster = r[a].id_cluster;
            id_jalan = r[a].id_jalan;
            id_tipe = r[a].id_tipe;
            points += r[a].points + ";";
          }
          $("#status_tanah").val(r[0].status_tanah).change();
          $(".id_kavling").val(id_kavling);
          $("#no_kavling").val(no);
          $("#fm-add_kavling #planning_points").val(points);
          $("#f_luas").val(r[0].luas_tanah);
          
          let rotVal = r[0].rotation;
          if (rotVal !== null && rotVal !== undefined && rotVal !== '') {
              $("#rotation").val(rotVal);
              $("#ui-rotation").val(rotVal);
              $("#rotation-icon").css("transform", "rotate(" + rotVal + "deg)");
          }
        }
      } else {
        if (r.length > 0) {
          $(".id_kavling").val(r[0].id);
          $("#fm-add_kavling #planning_points").val(r[0].points);
          $("#f_luas").val(r[0].planning_luas);
          $("#f_nama").val(r[0].nama);
          $("#f_planning_keterangan").val(r[0].planning_keterangan);

          if (tipe === "jalan") {
            const savedArahPoints = (r[0].arah_points !== undefined && r[0].arah_points !== null && String(r[0].arah_points).trim() !== "")
              ? r[0].arah_points
              : (editdtt[0] && editdtt[0].data && editdtt[0].data.arah_points ? editdtt[0].data.arah_points : "");
            planningSetArahPointsValue(savedArahPoints, { renderPreview: true });
          } else {
            planningSetArahPointsValue("", { renderPreview: false });
          }
          syncPlanningArahJalanVisibility();

          let d = r[0];

          if (d.produksi_luas)
            $(".t_luas_produksi").html(
              d.produksi_luas +
                "  m&sup2  (" +
                d.produksi_edit +
                ": " +
                format_datetime(d.produksi_updated_at) +
                ")",
            );
          if (d.legal_luas)
            $(".t_luas_legal").html(
              d.legal_luas +
                "  m&sup2  (" +
                d.legal_edit +
                ": " +
                format_datetime(d.legal_updated_at) +
                ")",
            );
        }
      }

      $("#modals-slide-in").modal({
        backdrop: "static",
        keyboard: false,
      });
    },
    error: function () {
      Swal.fire({
        //position: 'bottom-end',
        icon: "error",
        title: "Terjadi kesalahan saat memuat data",
        showConfirmButton: false,
        timer: 1500,
      });
      return;
    },
  });

  $("#loading").addClass("hidden");
  act = "edit";
}

function open_planning(sh, role, id_kavling) {
  $("#fm-add_kavling")[0].reset();
  $(".id_kavling").val(id_kavling);
  $(".t_luas_legal, .t_luas_produksi, .r_progres").html("-");

  $.ajax({
    url: base_url + "/siteplan/get_kavling_by_id",
    type: "post",
    data: {
      [csrfName]: csrfHash,
      id_kavling: id_kavling,
    },
    dataType: "json",
    beforeSend: function () {
      $("#loading").removeClass("hidden");
    },
    success: function (res) {
      csrfHash = res.token;
      let r = res.data;
      if (r) {
        for (let i in r) {
          $("#fm-add_kavling #" + i).val(r[i]);
        }
        // $('.id_cluster').append($("<option selected></option>").attr("value",r['id_cluster']).text(r['nama_cluster']));
        // var id_cluster = new Option(r.nama_cluster, r.id_cluster, false, false);
        // $('.id_cluster').append(newOption).trigger('change');
        // $('.id_cluster').trigger({
        //     type: 'select2:select',
        //     params: {
        //         data: r
        //     }
        // });

        $("#modals-slide-in-edit").modal({
          backdrop: "static",
          keyboard: false,
        });
      }
    },
    error: function () {
      Swal.fire({
        //position: 'bottom-end',
        icon: "error",
        title: "Terjadi kesalahan saat memuat data",
        showConfirmButton: false,
        timer: 1500,
      });
      return;
    },
  });
  $("#loading").addClass("hidden");
}

function edit_kavling() {
  if (!editdtt.length || !editdtt[0] || !editdtt[0].data) {
    return Swal.fire({
      icon: "error",
      title: "Pilih data yang akan diubah terlebih dahulu",
      showConfirmButton: false,
      timer: 1500,
    });
  }

  let no_kav = $("#fm-add_kavling #no_kavling").val().split(";"),
    no_kavlen =
      no_kav[no_kav.length - 1] == "" ? no_kav.length - 1 : no_kav.length,
    points_len = planning_split_semicolon($("#fm-add_kavling #planning_points").val()).length,
    tipe = editdtt[0].data.tipe,
    url = base_url + "/siteplan/edit_others";

  //jika no kavling dan selection tidak sesuai
  if (tipe == "kavling") {
    if (editdtt.length > 0) {
      if (editdtt.length != no_kavlen || editdtt.length != points_len) {
        Swal.fire({
          //position: 'bottom-end',
          icon: "error",
          title: "Terjadi Kesalahan.",
          text:
            "Jumlah Kavling yang dipilih: " +
            editdtt.length +
            "\n" +
            "Jumlah No Kavling yang diisi: " +
            no_kavlen +
            "\n" +
            "Jumlah Lokasi yang dipilih: " +
            points_len,
          showConfirmButton: false,
        });
        return;
      }
    }
    url = base_url + "/siteplan/edit_kavling";
  }

  let editRequestData = $("#fm-add_kavling").serialize() + "&" + csrfName + "=" + csrfHash;
  if ($("#fm-add_kavling #id_jenis").val() === "jalan" && !/(?:^|&)arah_points=/.test(editRequestData)) {
    editRequestData += "&arah_points=" + encodeURIComponent($("#planning_arah_points").val() || "");
  }

  $.ajax({
    url: url,
    type: "post",
    data: editRequestData, // /converting the form data into array and sending it to server
    dataType: "json",
    beforeSend: function () {
      $("#add-form-btn").html(
        'Menyimpan <i class="fa fa-spinner fa-spin"></i>',
      );
      $("#add-form-btn").addClass("disabled");
    },
    success: function (response) {
      csrfHash = response.token;
      if (response.success === true) {
        $("#tambah_jalan").prop("checked", false).trigger('change');
        planning_forget_hidden_move_nodes();
        planningResetArahPickMode(true);
        planningClearArahJalanPreview();
        Swal.fire({
          //position: 'bottom-end',
          icon: "success",
          title: response.messages,
          showConfirmButton: false,
          timer: 1500,
        }).then(function () {
          $("#modals-slide-in").modal("hide");
          $("#add-form-btn").html("Simpan");
          $("#add-form-btn").removeClass("disabled");
        });
        load_kavling();
        hapus_seleksi();
      } else {
        Swal.fire({
          //position: 'bottom-end',
          icon: "error",
          title: response.messages,
          showConfirmButton: false,
          timer: 1500,
        }).then(function () {
          $("#add-form-btn").html("Simpan");
          $("#add-form-btn").removeClass("disabled");
        });
      }
    },
    error: function () {
      Swal.fire({
        //position: 'bottom-end',
        icon: "error",
        title: "Terjadi kesalahan",
        showConfirmButton: false,
        timer: 1500,
      }).then(function () {
        $("#add-form-btn").html("Simpan");
        $("#add-form-btn").removeClass("disabled");
      });
    },
  });
}

//proses tambah kavling ke db
function add_kavling() {
  if (act == "edit") return edit_kavling();

  if ($("#fm-add_kavling #id_jenis").val() == "") {
    Swal.fire({
      //position: 'bottom-end',
      icon: "error",
      title: "Jenis harus diisi",
      showConfirmButton: false,
      timer: 1500,
    });
    return;
  }
  if (!$("#fm-add_kavling #id_cluster").val()) {
    Swal.fire({
      //position: 'bottom-end',
      icon: "error",
      title: "Cluster harus diisi",
      showConfirmButton: false,
      timer: 1500,
    });
    return;
  }
  if (!$("#fm-add_kavling #id_jalan").val()) {
    Swal.fire({
      //position: 'bottom-end',
      icon: "error",
      title: "jalan harus diisi",
      showConfirmButton: false,
      timer: 1500,
    });
    return;
  }

  $(".form-control").removeClass("is-invalid").removeClass("is-valid");
  let par = "";

  for (let z = 0; z < batchdtt.length; z++) {
    par += "&bpoints[]=" + batchdtt[z];
  }

  //jika no kavling terakhir kosong
  let no_kav = $("#fm-add_kavling #no_kavling").val().split(";"),
    no_kavlen =
      no_kav[no_kav.length - 1] == "" ? no_kav.length - 1 : no_kav.length;

  if ($("#fm-add_kavling #id_jenis").val() == "kavling" || $("#fm-add_kavling #id_jenis").val() == "ruko") {
    //jika no kavling dan selection tidak sesuai
    if (batchdtt.length != no_kavlen) {
      Swal.fire({
        //position: 'bottom-end',
        icon: "error",
        title: "Terjadi Kesalahan.",
        text:
          "Jumlah Kavling yang dipilih: " +
          batchdtt.length +
          "\n" +
          "Jumlah No Kavling yang diisi: " +
          no_kavlen,
        showConfirmButton: false,
      });
      return;
    }
  }
  const selectedTipeId = String($("#fm-add_kavling #id_tipe").val() || "").trim();
  const selectedTipeText = selectedTipeId
    ? String($("#fm-add_kavling #id_tipe option:selected").text() || "").trim()
    : "";
  const tipeManualVal = String($("#fm-add_kavling #tipe_manual").val() || "").trim();
  const safeNamaTipe = (selectedTipeText && selectedTipeText !== "null")
    ? selectedTipeText
    : (tipeManualVal || "Belum ditetapkan");
  const safeNamaJalan = String($("#fm-add_kavling #id_jalan option:selected").text() || $("#fm-add_kavling #id_jalan").text() || "").trim();
  par += `&nama_jalan=${encodeURIComponent(safeNamaJalan)}&nama_tipe=${encodeURIComponent(safeNamaTipe)}`;

  let addSerialized = $("#fm-add_kavling").serialize();
  if ($("#fm-add_kavling #id_jenis").val() === "jalan" && !/(?:^|&)arah_points=/.test(addSerialized)) {
    par += "&arah_points=" + encodeURIComponent($("#planning_arah_points").val() || "");
  }

  $.ajax({
    url: base_url + "/siteplan/add_kavling",
    type: "post",
    data:
      addSerialized + par + "&" + csrfName + "=" + csrfHash, // /converting the form data into array and sending it to server
    dataType: "json",
    beforeSend: function () {
      $("#add-form-btn").html(
        'Menyimpan <i class="fa fa-spinner fa-spin"></i>',
      );
      $("#add-form-btn").addClass("disabled");
    },
    success: function (response) {
      csrfHash = response.token;

      if (response.success === true) {
        Swal.fire({
          //position: 'bottom-end',
          icon: "success",
          title: response.messages,
          showConfirmButton: false,
          timer: 1500,
        }).then(function () {
          $("#modals-slide-in").modal("hide");
          $("#tambah_jalan").prop("checked", false).trigger('change');
          planningResetArahPickMode(true);
          planningClearArahJalanPreview();
          load_kavling();
          hapus_seleksi();
        });
      } else {
        // $('#modals-slide-in').modal('hide');
        Swal.fire({
          //position: 'bottom-end',
          icon: "error",
          title: response.messages,
          showConfirmButton: false,
          timer: 1500,
        });
      }
      $("#add-form-btn").html("Simpan");
      $("#add-form-btn").removeClass("disabled");
    },
    error: function () {
      Swal.fire({
        //position: 'bottom-end',
        icon: "error",
        title:
          "Terjadi Kesalahan saat melakukan penambahan data kaving, jalan atau fasos",
        showConfirmButton: false,
        timer: 1500,
      });
      $("#add-form-btn").html("Simpan");
      $("#add-form-btn").removeClass("disabled");
    },
  });
}

var editdtt_tmp = [];
var planningMoveState = {
  active: false,
  selected: [],
  previousPoints: "",
};
var planningHiddenMoveNodes = [];

function planning_redraw_move_nodes(nodes) {
  const layers = [];

  nodes.forEach(function (node) {
    const nodeLayer = node.getLayer();
    if (nodeLayer && layers.indexOf(nodeLayer) === -1) layers.push(nodeLayer);
  });

  layers.forEach(function (nodeLayer) {
    nodeLayer.batchDraw();
  });
}

function planning_find_move_node(item) {
  if (!item || !item.id || typeof siteplan === "undefined") return null;

  if (typeof siteplan.findOne === "function") {
    return siteplan.findOne("#" + item.id);
  }

  const nodes = siteplan.find("#" + item.id);
  return nodes.length ? nodes[0] : null;
}

function planning_hide_move_nodes(selectedItems) {
  planningHiddenMoveNodes = selectedItems
    .map(planning_find_move_node)
    .filter(function (node, index, nodes) {
      return node && nodes.indexOf(node) === index;
    });

  planningHiddenMoveNodes.forEach(function (node) {
    node.hide();
  });
  planning_redraw_move_nodes(planningHiddenMoveNodes);
}

function planning_restore_hidden_move_nodes() {
  planningHiddenMoveNodes.forEach(function (node) {
    node.show();
  });
  planning_redraw_move_nodes(planningHiddenMoveNodes);
  planningHiddenMoveNodes = [];
}

function planning_forget_hidden_move_nodes() {
  planningHiddenMoveNodes = [];
}

function planning_reset_move_state() {
  planningMoveState = {
    active: false,
    selected: [],
    previousPoints: "",
  };
}

function pindah_kavling() {
  if (!editdtt.length) {
    return Swal.fire({
      icon: "error",
      title: "Pilih objek terlebih dahulu",
      showConfirmButton: false,
      timer: 1500,
    });
  }

  editdtt_tmp = editdtt.slice();
  planningMoveState = {
    active: true,
    selected: editdtt.slice(),
    previousPoints: $("#fm-add_kavling #planning_points").val(),
  };
  planning_hide_move_nodes(planningMoveState.selected);

  $("#modals-slide-in").modal("hide");
  $("#add_kavling, #edit_kavling_batch, #planning_toggle_btn").hide();
  $("#selesai_pindah_btn, #batal_pindah_btn, #planning_undo_manual_selection, #container_tambah_jalan").removeClass('d-none').show();
  hapus_seleksi();
  $("#tambah_jalan").prop("checked", true).trigger('change');
}

function selesai_selection(e) {
  let destinationPoints = [];
  const wasMoveActive = planningMoveState.active;
  const selectedForEdit = wasMoveActive ? planningMoveState.selected.slice() : editdtt_tmp.slice();
  if (e == 1) {
    destinationPoints = planning_collect_selection_points();
    const expectedCount = planningMoveState.active ? planningMoveState.selected.length : 1;

    if (!destinationPoints.length) {
      Swal.fire({
        icon: "error",
        title: "Tidak ada lokasi yang dipilih",
        showConfirmButton: false,
        timer: 1500,
      });
      return;
    }

    if (destinationPoints.length != expectedCount) {
      Swal.fire({
        icon: "error",
        title: "Jumlah lokasi tidak sesuai",
        text:
          "Jumlah Kavling yang dipindah: " +
          expectedCount +
          "\n" +
          "Jumlah Lokasi yang dipilih: " +
          destinationPoints.length,
        showConfirmButton: false,
      });
      return;
    }

    $("#fm-add_kavling #planning_points").val(planning_join_semicolon(destinationPoints));
  } else if (wasMoveActive) {
    $("#fm-add_kavling #planning_points").val(planningMoveState.previousPoints);
    planning_restore_hidden_move_nodes();
  }

  let openModal = function() {
    $("#modals-slide-in").modal("show");
    $("#add_kavling, #edit_kavling_batch, #planning_toggle_btn").show();
    $("#selesai_pindah_btn, #batal_pindah_btn, #planning_undo_manual_selection, #container_tambah_jalan").hide();
  };

  let completeSelection = function(keepPreview) {
    if (!keepPreview) {
      $("#tambah_jalan").prop("checked", false).trigger('change');
    }
    editdtt = selectedForEdit;
    planning_reset_move_state();
    planning_reset_simplify_state();
    openModal();
  };

  if (!wasMoveActive && selectedForEdit.length === 0) {
    $("#fm-add_kavling")[0].reset();
    $("#fm-add_kavling .select2").val(null).trigger("change");
    $("#rotation").val("");
    $("#ui-rotation").val("");
    $("#rotation-icon").css("transform", "rotate(0deg)");
  }
  if (e == 1 && typeof interactiveFacadeArrow !== 'undefined') {
    let ptsArr = typeof destinationPoints !== 'undefined' && destinationPoints.length > 0 ? destinationPoints[0] : (typeof dtt !== 'undefined' ? dtt : []);
    interactiveFacadeArrow(ptsArr, function(selectedAngle) {
      if (selectedAngle !== null) {
          $("#rotation").val(selectedAngle.toFixed(1));
          $("#ui-rotation").val(selectedAngle.toFixed(1));
          $("#rotation-icon").css("transform", "rotate(" + selectedAngle.toFixed(1) + "deg)");
      }
      completeSelection(true);
    });
  } else {
    completeSelection(false);
  }
}

$(document).on("click", "#modals-slide-in [data-planning-cancel-edit]", function () {
  if (planningMoveState.active) {
    $("#fm-add_kavling #planning_points").val(planningMoveState.previousPoints);
  }
  $("#tambah_jalan").prop("checked", false).trigger('change');
  planning_restore_hidden_move_nodes();
  planning_reset_move_state();
  planning_reset_simplify_state();
  planningResetArahPickMode(true);
  planningClearArahJalanPreview();
});

(function () {
  const $planningForm = $("#fm-add_kavling");
  if (!$planningForm.length) return;

  const $planningModal = $("#modals-slide-in");
  const $planningCluster = $planningForm.find("#id_cluster");
  const $planningJalan = $planningForm.find("#id_jalan");
  const $planningTipe = $planningForm.find("#id_tipe");
  const $planningJenis = $planningForm.find("#id_jenis");
  const getPlanningProyekId = () => $planningForm.find("[name=id_proyek]").val() || "";

  //select2 cluster
  $planningCluster.select2({
    dropdownParent: $planningModal,
    placeholder: "Pilih Cluster",
    allowClear: true,
    ajax: {
      url: base_url + "/cluster/getAll",
      dataType: "json",
      delay: 250,
      method: "post",
      data: function (params) {
        return {
          [csrfName]: csrfHash,
          search: params.term,
          id_proyek: getPlanningProyekId(),
        };
      },
      processResults: function (r) {
        csrfHash = r.token;

        let results = [];
        $.each(r.data, function (index, item) {
          results.push({
            id: item[0],
            text: item[3],
          });
        });

        return {
          results: results,
        };
      },
      cache: false,
    },
  });
  // on select cluster
  $planningCluster.on("change", function (e) {
    $planningJalan.val(null).trigger("change");
    if (this.value) $planningJalan.prop("disabled", false);
    else $planningJalan.prop("disabled", true);
  });

  //select jalan
  $planningJalan.select2({
    dropdownParent: $planningModal,
    placeholder: "Pilih Blok",
    allowClear: true,
    ajax: {
      url: base_url + "/jalan/getAll",
      dataType: "json",
      delay: 250,
      method: "post",
      data: function (params) {
        return {
          [csrfName]: csrfHash,
          search: params.term,
          id_cluster: $planningCluster.val(),
          id_proyek: getPlanningProyekId(),
        };
      },
      processResults: function (r) {
        csrfHash = r.token;

        let results = [];
        $.each(r.data, function (index, item) {
          results.push({
            id: item[0],
            text: item[3],
          });
        });

        return {
          results: results,
        };
      },
      cache: true,
    },
  });

  $planningTipe.select2({
    dropdownParent: $planningModal,
    placeholder: "Pilih Tipe",
    allowClear: true,
    minimumInputLength: 0,
    width: "100%",
    ajax: {
      url: planningApiUrl("api/tipe/all?only_active=1&format=raw"),
      dataType: "json",
      delay: 250,
      method: "post",
      data: function (params) {
        return {
          [csrfName]: csrfHash,
          search: params && params.term ? params.term : "",
          id_proyek: getPlanningProyekId(),
          only_active: 1,
          format: "raw",
        };
      },
      processResults: function (r) {
        if (r && r.token) {
          csrfHash = r.token;
        }

        const rows = Array.isArray(r && r.data) ? r.data : [];
        const results = [];
        $.each(rows, function (index, item) {
          if (!item || !item.id_tipe) return;
          if (Number(item.is_active != null ? item.is_active : 1) !== 1) return;
          planningTipeMap[String(item.id_tipe)] = item;
          results.push({
            id: String(item.id_tipe),
            text: planningFormatTipeText(item),
            tipeData: item,
          });
        });

        return {
          results: results,
        };
      },
      cache: false,
    },
  });

  $planningTipe
    .on("select2:select", function (e) {
      const data = e && e.params ? e.params.data : null;
      if (data && data.tipeData && data.tipeData.id_tipe) {
        planningTipeMap[String(data.tipeData.id_tipe)] = data.tipeData;
      }
      renderPlanningTipePreview(String($(this).val() || ""));
      syncPlanningTipeManualVisibility();
    })
    .on("select2:clear change", function () {
      renderPlanningTipePreview(String($(this).val() || ""));
      syncPlanningTipeManualVisibility();
    });

  $planningForm.find("#status_tanah").select2({
    dropdownParent: $planningModal,
  });

  $planningJenis.select2({
    dropdownParent: $planningModal,
  });
  $planningJenis.change(function () {
    if (this.value == "") {
      $(".h").hide();
      renderPlanningTipePreview("");
    } else if (this.value == "kavling" || this.value == "ruko") {
      $(".h").hide();
      $("#div_kavling").show();
      renderPlanningTipePreview(String($planningTipe.val() || ""));
    } else if (this.value == "jalan") {
      $(".h").hide();
      $("#div_jalan, #div_luas").show();
      renderPlanningTipePreview("");
    } else if (this.value == "fasos" || this.value == "rth") {
      $(".h").hide();
      $("#div_jalan, #div_fasos").show();
      renderPlanningTipePreview("");
    } else {
      $(".h").hide();
      renderPlanningTipePreview("");
    }
    syncPlanningTipeManualVisibility();
    syncPlanningArahJalanVisibility();
  });

  $(document).on("click", "#planning-tipe-preview .planning-tipe-thumb-btn", function () {
    const previewUrl = $(this).attr("data-preview-url") || "";
    const previewTitle = $(this).attr("data-preview-title") || "Preview Gambar Tipe";
    openPlanningTipeLightbox(previewUrl, previewTitle);
  });

  $("#modal-planning-tipe-image").on("hidden.bs.modal", function () {
    $("#planning-tipe-image-img").attr("src", "");
    $("#planning-tipe-image-newtab").attr("href", "#");
    if ($("#modals-slide-in").hasClass("show")) {
      $("body").addClass("modal-open");
    }
  });
})();

/**************************** planning ***************************** */

document.addEventListener("DOMContentLoaded", function() {
    const planningForm = document.getElementById("fm-add_kavling");
    if (!planningForm) return;

    const namaProyek = planningForm.querySelector("#nama_proyek");
    const idProyek = planningForm.querySelector("[name=id_proyek]");
    if (namaProyek) namaProyek.value = pl_nama_proyek;
    if (idProyek) idProyek.value = pl_id_proyek;
});


var isFacadeArrowActive = false;

$(document).ready(function() {

    // 4. Klik luar shape otomatis deselect
    if (typeof stage !== 'undefined') {
        stage.on('click.planningDeselect tap.planningDeselect', function(e) {
            if (typeof window.isPlanningArahPickActive === 'function' && window.isPlanningArahPickActive()) return;
            if (typeof window.isTargetSetModeActive === 'function' && window.isTargetSetModeActive()) return;
            if (typeof window.isRequestKavlingCanvasPickActive === 'function' && window.isRequestKavlingCanvasPickActive()) return;
            if (typeof window.isTargetKerjaCanvasPickActive === 'function' && window.isTargetKerjaCanvasPickActive()) return;
            if (typeof isFacadeArrowActive !== 'undefined' && isFacadeArrowActive) return;
            if (typeof isManualSelectionActive === 'function' && isManualSelectionActive()) return;
            if ($("#tambah_jalan").prop("checked")) return; 
            
            let targetData = e.target.attrs && e.target.attrs.data;
            let isShape = targetData && targetData.tipe;
            let isSubShape = e.target.hasName && e.target.hasName('subShape');
            
            if (!isShape && !isSubShape && typeof editdtt !== 'undefined' && editdtt.length > 0) {
                if (typeof hapus_seleksi === 'function') {
                    hapus_seleksi();
                    $("#add_kavling, #edit_kavling_batch").show();
                    if (typeof layer !== 'undefined') layer.batchDraw();
                }
            }
        });
    }
    $('#modals-slide-in').on('shown.bs.modal', function () {
        let isEditMode = act === "edit" && typeof editdtt !== "undefined" && editdtt.length > 0;
        let workingPoints = planning_get_working_points(isEditMode);
        let firstPts = workingPoints.length > 0 ? workingPoints[0] : null;

        if (!planningSimplifyState.initialized) {
            planning_capture_simplify_state();
        }

        let hasManyPoints = false;
        if (firstPts) {
            let len = typeof firstPts === 'string' ? firstPts.split(',').length : firstPts.length;
            if (len >= 6) hasManyPoints = true;
        }

        // Tampilkan container jika banyak titik (magic wand) ATAU sedang mode edit
        if (hasManyPoints || isEditMode) {
            $("#simplify-rect-container").show();
            $("#btn-simplify-rect")
                .text(planningSimplifyState.active ? "Batal Menyederhanakan" : "Sederhanakan ke Rect")
                .toggleClass("btn-warning", planningSimplifyState.active)
                .toggleClass("btn-outline-primary", !planningSimplifyState.active);
            
            // Cek apakah ada value rotation dari database (Edit Mode)
            if (isEditMode && editdtt[0] && editdtt[0].data && editdtt[0].data.rotation !== null && editdtt[0].data.rotation !== undefined) {
                // Jika belum diset oleh arrow, set dari DB
                if (!$("#rotation").val()) {
                    $("#rotation").val(editdtt[0].data.rotation);
                }
            }
            
            let existingRot = $("#rotation").val();
            if (existingRot !== "" && existingRot !== null && existingRot !== undefined) {
                $("#ui-rotation").val(existingRot);
                $("#rotation-icon").css("transform", "rotate(" + existingRot + "deg)");
            } else {
                $("#ui-rotation").val("");
                $("#rotation-icon").css("transform", "rotate(0deg)");
            }
        } else {
            $("#simplify-rect-container").hide();
        }
    });

    $("#ui-rotation").on("input", function() {
        let val = $(this).val();
        $("#rotation").val(val);
        if (val !== "") {
            $("#rotation-icon").css("transform", "rotate(" + val + "deg)");
        } else {
            $("#rotation-icon").css("transform", "rotate(0deg)");
        }
    });

    $("#btn-ubah-fasad").on("click", function() {
        $('#modals-slide-in').modal('hide');
        let targetPoints = (typeof batchdtt !== 'undefined' && batchdtt.length > 0) ? batchdtt[0] : (typeof editdtt !== 'undefined' && editdtt.length > 0 ? editdtt[0].points : (typeof dtt !== 'undefined' ? dtt : []));
        
        interactiveFacadeArrow(targetPoints, function(selectedAngle) {
            if (selectedAngle !== null) {
                $("#rotation").val(selectedAngle.toFixed(1));
                $("#ui-rotation").val(selectedAngle.toFixed(1));
                $("#rotation-icon").css("transform", "rotate(" + selectedAngle.toFixed(1) + "deg)");
            }
            $('#modals-slide-in').modal('show');
        });
    });

    $("#btn-simplify-rect").on("click", function() {
        let isEditMode = act === "edit" && typeof editdtt !== "undefined" && editdtt.length > 0;
        
        if (!planningSimplifyState.active) {
            if (typeof PolygonClip !== 'undefined' && PolygonClip.computeMABR) {
                let targetArray = planning_get_working_points(isEditMode);
                let allPointsStr = [];
                
                for (let i = 0; i < targetArray.length; i++) {
                    const currentItem = targetArray[i];
                    const currentPoints = typeof currentItem === 'string' ? currentItem.split(',').map(Number) : currentItem;
                    if (currentPoints.length < 6) {
                        allPointsStr.push(planning_normalize_points(currentItem));
                        continue;
                    }

                    const mabr = PolygonClip.computeMABR(currentPoints);
                    let newPointsStr = mabr.points.join(',');
                    allPointsStr.push(newPointsStr);
                    
                    if (i === 0) {
                        if (!$("#rotation").val()) {
                            let angle = mabr.angle;
                            $("#ui-rotation").val(angle.toFixed(1));
                            $("#rotation-icon").css("transform", "rotate(" + angle.toFixed(1) + "deg)");
                            $("#rotation").val(angle.toFixed(1));
                        }
                    }
                }

                planning_set_working_points(allPointsStr, isEditMode);
                planningSimplifyState.active = true;
                
                $(this).text("Batal Menyederhanakan");
                $(this).removeClass("btn-outline-primary").addClass("btn-warning");
                
                updateSelectionPreview(allPointsStr);
            }
        } else {
            if (isEditMode) {
                const originalPoints = planning_split_semicolon(planningSimplifyState.originalPoints);
                planning_set_working_points(originalPoints, true);
                updateSelectionPreview(originalPoints);
            } else {
                const originalBatchDtt = JSON.parse(JSON.stringify(planningSimplifyState.originalBatchDtt));
                planning_set_working_points(originalBatchDtt, false);
                updateSelectionPreview(originalBatchDtt);
            }

            const originalRotation = planningSimplifyState.originalRotation;
            $("#rotation").val(originalRotation);
            $("#ui-rotation").val(originalRotation);
            $("#rotation-icon").css("transform", "rotate(" + (originalRotation || 0) + "deg)");
            planningSimplifyState.active = false;
            $(this).text("Sederhanakan ke Rect");
            $(this).removeClass("btn-warning").addClass("btn-outline-primary");
        }
    });

    function updateSelectionPreview(targetArray) {
        if (typeof stage === 'undefined') return;
        let lines = stage.find("#sel");
        for (let i = 0; i < lines.length; i++) {
            let item = targetArray[i];
            if (item) {
                let pts = item && item.points ? item.points : item;
                pts = typeof pts === 'string' ? pts.split(',').map(Number) : pts;
                if (lines[i]) lines[i].points(pts);
            }
        }
        stage.batchDraw();
    }
});

function interactiveFacadeArrow(pointsArr, callback) {
    isFacadeArrowActive = true;
    if (typeof pointsArr === 'string') pointsArr = pointsArr.split(',').map(Number);
    if (pointsArr.length < 6) {
        isFacadeArrowActive = false;
        callback(null); return;
    }

    let cx = 0, cy = 0;
    for(let i=0; i<pointsArr.length; i+=2) {
        cx += pointsArr[i];
        cy += pointsArr[i+1];
    }
    cx /= (pointsArr.length/2);
    cy /= (pointsArr.length/2);

    let selLine = stage.find('#sel')[0];
    let layer = selLine ? selLine.getLayer() : stage.getLayers()[0];
    
    let arrow = new Konva.Arrow({
        points: [cx, cy, cx, cy - 50],
        pointerLength: 10,
        pointerWidth: 10,
        fill: 'black',
        stroke: 'black',
        strokeWidth: 4,
        id: 'facade_arrow'
    });
    
    layer.add(arrow);
    layer.batchDraw();

    let arrowAngle = 0;

    let moveHandler = function() {
        let pos = stage.getPointerPosition();
        if (!pos) return;
        
        let t = stage.getAbsoluteTransform().copy();
        t.invert();
        let localPos = t.point(pos);
        
        let dx = localPos.x - cx;
        let dy = localPos.y - cy;
        arrowAngle = Math.atan2(dy, dx) * 180 / Math.PI;
        
        let len = Math.sqrt(dx*dx + dy*dy);
        if (len < 20) len = 20; 
        
        arrow.points([cx, cy, cx + Math.cos(arrowAngle * Math.PI/180)*len, cy + Math.sin(arrowAngle * Math.PI/180)*len]);
        layer.batchDraw();
    };

    stage.on('mousemove.facade', moveHandler);
    stage.on('touchmove.facade', moveHandler);

    const Toast = Swal.mixin({
        toast: true,
        position: 'bottom',
        showConfirmButton: false,
        timer: 10000,
        timerProgressBar: true,
    });
    Toast.fire({
        icon: 'warning',
        title: 'Arahkan panah ke arah jalan, lalu KLIK KIRI pada peta.'
    });

    let clickHandler = function(e) {
        isFacadeArrowActive = false;
        if (e.evt) e.evt.preventDefault();
        
        stage.off('mousemove.facade');
        stage.off('touchmove.facade');
        stage.off('click.facade');
        stage.off('tap.facade');
        
        arrow.destroy();
        layer.batchDraw();
        Swal.close();
        
        callback(arrowAngle);
    };

    setTimeout(() => {
        stage.on('click.facade', clickHandler);
        stage.on('tap.facade', clickHandler);
    }, 100);
}


/**************************** Arah Jalan (Planning) *****************************/
var planningArahState = {
    picking: false,
    previousPoints: "",
    draftCoords: [],
    cursorPos: null,
    pickDelayTimer: null,
};

window.isPlanningArahPickActive = function () {
    return Boolean(planningArahState.picking);
};

function planningRoundCoord(val) {
    const num = Number(val);
    if (!Number.isFinite(num)) return 0;
    return Math.round(num * 10) / 10;
}

function planningParseArahCoords(raw, options) {
    const opts = options || {};
    const minNumbers = opts.allowPartial ? 2 : 4;
    let parts = [];

    if (Array.isArray(raw)) {
        parts = raw;
    } else if (typeof raw === "string") {
        const trimmed = raw.trim().replace(/^;+|;+$/g, "");
        if (!trimmed) return [];
        parts = trimmed.split(/\s*[,;]\s*/);
    } else {
        return [];
    }

    const nums = [];
    for (let i = 0; i < parts.length; i++) {
        if (parts[i] === "" || parts[i] === null || parts[i] === undefined) continue;
        const parsed = Number(parts[i]);
        if (!Number.isFinite(parsed)) {
            return [];
        }
        nums.push(planningRoundCoord(parsed));
    }

    const evenLen = nums.length - (nums.length % 2);
    if (evenLen < minNumbers) return [];
    return nums.slice(0, evenLen);
}

function planningFormatArahCoords(coords) {
    if (!Array.isArray(coords) || coords.length < 4 || coords.length % 2 !== 0) {
        return "";
    }
    return coords.map(planningRoundCoord).join(",");
}

function planningGetArahLayer() {
    if (typeof masked !== "undefined" && masked) return masked;
    if (typeof siteplan !== "undefined" && siteplan) return siteplan;
    if (typeof stage !== "undefined" && stage && typeof stage.getLayers === "function") {
        const layers = stage.getLayers();
        return layers && layers.length ? layers[0] : null;
    }
    return null;
}

function planningClearArahJalanPreview() {
    const layer = planningGetArahLayer();
    if (typeof stage !== "undefined" && stage && typeof stage.find === "function") {
        const existing = stage.find("#planning-arah-preview-group");
        if (existing && existing.length) {
            existing.forEach(function (node) {
                node.destroy();
            });
        }
    }
    if (layer && typeof layer.batchDraw === "function") {
        layer.batchDraw();
    }
}

function planningCreateArahBadgeLabel(x, y, text, bgColor, pointerDirection) {
    const label = new Konva.Label({
        x: x,
        y: y,
        listening: false,
    });
    label.add(
        new Konva.Tag({
            fill: bgColor,
            stroke: "#ffffff",
            strokeWidth: 1,
            cornerRadius: 4,
            pointerDirection: pointerDirection,
            pointerWidth: 8,
            pointerHeight: 5,
            shadowColor: "rgba(15, 23, 42, 0.25)",
            shadowBlur: 4,
            shadowOffset: { x: 0, y: 1 },
        }),
    );
    label.add(
        new Konva.Text({
            text: text,
            fontFamily: "'Plus Jakarta Sans', sans-serif",
            fontSize: 11,
            fontStyle: "bold",
            padding: 4,
            fill: "#ffffff",
        }),
    );
    return label;
}

function planningRenderArahPreview(coordsOrRaw, options) {
    planningClearArahJalanPreview();
    const layer = planningGetArahLayer();
    if (!layer || typeof Konva === "undefined") return;

    const opts = Object.assign({ previewCursor: null }, options || {});
    const coords = Array.isArray(coordsOrRaw)
        ? coordsOrRaw.slice()
        : planningParseArahCoords(coordsOrRaw, { allowPartial: true });

    if (coords.length < 2) {
        layer.batchDraw();
        return;
    }

    const previewGroup = new Konva.Group({
        id: "planning-arah-preview-group",
        listening: false,
    });

    if (
        opts.previewCursor &&
        Number.isFinite(opts.previewCursor.x) &&
        Number.isFinite(opts.previewCursor.y)
    ) {
        const lastX = coords[coords.length - 2];
        const lastY = coords[coords.length - 1];
        const curX = planningRoundCoord(opts.previewCursor.x);
        const curY = planningRoundCoord(opts.previewCursor.y);
        if (Math.hypot(curX - lastX, curY - lastY) >= 4) {
            previewGroup.add(
                new Konva.Arrow({
                    points: [lastX, lastY, curX, curY],
                    stroke: "#2057a3",
                    fill: "#2057a3",
                    strokeWidth: 3,
                    dash: [6, 4],
                    pointerLength: 10,
                    pointerWidth: 8,
                    opacity: 0.78,
                    lineCap: "round",
                    lineJoin: "round",
                }),
            );
        }
    }

    if (coords.length >= 4) {
        previewGroup.add(
            new Konva.Line({
                points: coords,
                stroke: "#ffffff",
                strokeWidth: 7,
                opacity: 0.92,
                lineCap: "round",
                lineJoin: "round",
            }),
        );
        previewGroup.add(
            new Konva.Arrow({
                points: coords,
                stroke: "#2057a3",
                fill: "#2057a3",
                strokeWidth: 4,
                pointerLength: 12,
                pointerWidth: 10,
                lineCap: "round",
                lineJoin: "round",
            }),
        );
    }

    for (let i = 2; i <= coords.length - 4; i += 2) {
        previewGroup.add(
            new Konva.Circle({
                x: coords[i],
                y: coords[i + 1],
                radius: 4,
                fill: "#2057a3",
                stroke: "#ffffff",
                strokeWidth: 1.5,
            }),
        );
    }

    const startX = coords[0];
    const startY = coords[1];
    previewGroup.add(
        new Konva.Circle({
            x: startX,
            y: startY,
            radius: 6,
            fill: "#2a9d8f",
            stroke: "#ffffff",
            strokeWidth: 2,
        }),
    );
    previewGroup.add(planningCreateArahBadgeLabel(startX, startY - 9, "Awal 0%", "#15803d", "down"));

    if (coords.length >= 4) {
        const endX = coords[coords.length - 2];
        const endY = coords[coords.length - 1];
        previewGroup.add(
            new Konva.Circle({
                x: endX,
                y: endY,
                radius: 6,
                fill: "#2057a3",
                stroke: "#ffffff",
                strokeWidth: 2,
            }),
        );
        previewGroup.add(planningCreateArahBadgeLabel(endX, endY + 9, "Akhir 100%", "#2057a3", "up"));
    }

    layer.add(previewGroup);
    previewGroup.moveToTop();
    layer.batchDraw();
}

function planningUpdateArahStatusUi(coords) {
    const $status = $("#planning-arah-status");
    const valid = Array.isArray(coords) && coords.length >= 4 && coords.length % 2 === 0;
    const vertexCount = valid ? coords.length / 2 : 0;

    if ($status.length) {
        if (valid) {
            $status
                .text("Awal \u2192 Akhir (" + vertexCount + " titik)")
                .removeClass("is-empty")
                .addClass("is-set");
        } else {
            $status
                .text("Belum ditentukan")
                .removeClass("is-set")
                .addClass("is-empty");
        }
    }

    $("#btn-planning-reverse-arah, #btn-planning-reset-arah").prop("disabled", !valid);
}

function planningSetArahPointsValue(raw, options) {
    const opts = options || {};
    const coords = planningParseArahCoords(raw);
    const formatted = planningFormatArahCoords(coords);

    $("#planning_arah_points").val(formatted);
    planningUpdateArahStatusUi(coords);

    const isJalan = String($("#fm-add_kavling #id_jenis").val() || "").trim() === "jalan";
    if (opts.renderPreview && isJalan && coords.length >= 4) {
        planningRenderArahPreview(coords);
    } else if (!coords.length) {
        planningClearArahJalanPreview();
    }

    return coords;
}

function syncPlanningArahJalanVisibility() {
    const $box = $("#planning-arah-jalan-box");
    const $input = $("#planning_arah_points");
    if (!$box.length || !$input.length) return;

    const jenisVal = String($("#fm-add_kavling #id_jenis").val() || "").trim();
    const isJalan = jenisVal === "jalan";

    if (isJalan) {
        $input.prop("disabled", false);
        $box.removeAttr("hidden").show();
        const coords = planningParseArahCoords($input.val());
        planningUpdateArahStatusUi(coords);
        if (coords.length >= 4 && $("#modals-slide-in").hasClass("show")) {
            planningRenderArahPreview(coords);
        }
    } else {
        $input.prop("disabled", true);
        $box.attr("hidden", true).hide();
        if (!planningArahState.picking) {
            planningClearArahJalanPreview();
        }
    }
}

function planningComputeAutoArahFromPolygon() {
    const isEditMode = act === "edit" && typeof editdtt !== "undefined" && editdtt.length > 0;
    const workingPoints = planning_get_working_points(isEditMode);
    let rawPoly = workingPoints.length > 0 ? workingPoints[0] : "";

    if ((!rawPoly || rawPoly === "") && isEditMode && editdtt[0] && editdtt[0].points) {
        rawPoly = editdtt[0].points;
    }

    const polyCoords = planningParseArahCoords(rawPoly, { allowPartial: true });
    if (polyCoords.length < 6) {
        return null;
    }

    if (typeof PolygonClip !== "undefined" && typeof PolygonClip.computeMABR === "function") {
        const mabr = PolygonClip.computeMABR(polyCoords);
        if (mabr && Array.isArray(mabr.points) && mabr.points.length >= 8) {
            const p0 = { x: mabr.points[0], y: mabr.points[1] };
            const p1 = { x: mabr.points[2], y: mabr.points[3] };
            const p2 = { x: mabr.points[4], y: mabr.points[5] };
            const p3 = { x: mabr.points[6], y: mabr.points[7] };

            const len01 = Math.hypot(p1.x - p0.x, p1.y - p0.y);
            const len12 = Math.hypot(p2.x - p1.x, p2.y - p1.y);

            let startPt, endPt;
            if (len01 >= len12) {
                startPt = { x: (p0.x + p3.x) / 2, y: (p0.y + p3.y) / 2 };
                endPt = { x: (p1.x + p2.x) / 2, y: (p1.y + p2.y) / 2 };
            } else {
                startPt = { x: (p0.x + p1.x) / 2, y: (p0.y + p1.y) / 2 };
                endPt = { x: (p3.x + p2.x) / 2, y: (p3.y + p2.y) / 2 };
            }

            return [
                planningRoundCoord(startPt.x),
                planningRoundCoord(startPt.y),
                planningRoundCoord(endPt.x),
                planningRoundCoord(endPt.y),
            ];
        }
    }

    let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
    for (let i = 0; i < polyCoords.length; i += 2) {
        if (polyCoords[i] < minX) minX = polyCoords[i];
        if (polyCoords[i] > maxX) maxX = polyCoords[i];
        if (polyCoords[i + 1] < minY) minY = polyCoords[i + 1];
        if (polyCoords[i + 1] > maxY) maxY = polyCoords[i + 1];
    }

    const width = maxX - minX;
    const height = maxY - minY;
    if (width >= height) {
        const midY = planningRoundCoord((minY + maxY) / 2);
        return [planningRoundCoord(minX), midY, planningRoundCoord(maxX), midY];
    }

    const midX = planningRoundCoord((minX + maxX) / 2);
    return [midX, planningRoundCoord(minY), midX, planningRoundCoord(maxY)];
}

function planningReverseArahPoints() {
    const coords = planningParseArahCoords($("#planning_arah_points").val());
    if (coords.length < 4) return;

    const reversed = [];
    for (let i = coords.length - 2; i >= 0; i -= 2) {
        reversed.push(coords[i], coords[i + 1]);
    }
    planningSetArahPointsValue(reversed, { renderPreview: true });
}

function ensurePlanningArahCanvasBar() {
    const $stageParent = $("#stage-parent");
    if (!$stageParent.length) return $();

    let $bar = $("#planning-arah-canvas-bar");
    if ($bar.length) return $bar;

    const barHtml =
        '<div id="planning-arah-canvas-bar" hidden role="region" aria-label="Toolbar Penentuan Arah Jalan">' +
            '<div class="planning-arah-bar-info">' +
                '<span class="planning-arah-bar-badge" id="planning-arah-bar-count">0 titik</span>' +
                '<span class="planning-arah-bar-hint" id="planning-arah-bar-hint">Klik titik Awal (0%) di kanvas</span>' +
            '</div>' +
            '<div class="planning-arah-bar-actions">' +
                '<button type="button" class="btn btn-sm btn-outline-secondary" id="btn-planning-arah-undo" disabled>' +
                    '<i class="fas fa-undo mr-25"></i>Undo' +
                '</button>' +
                '<button type="button" class="btn btn-sm btn-outline-danger" id="btn-planning-arah-cancel">Batal</button>' +
                '<button type="button" class="btn btn-sm btn-primary planning-arah-bar-done" id="btn-planning-arah-done" disabled>' +
                    '<i class="fas fa-check mr-25"></i>Selesai' +
                '</button>' +
            '</div>' +
        '</div>';

    $stageParent.prepend(barHtml);
    $bar = $("#planning-arah-canvas-bar");

    $bar.on("click", "#btn-planning-arah-undo", function () {
        if (!planningArahState.picking || planningArahState.draftCoords.length < 2) return;
        planningArahState.draftCoords.splice(-2, 2);
        updatePlanningArahCanvasBar();
        planningRenderArahPreview(planningArahState.draftCoords, {
            previewCursor: planningArahState.cursorPos,
        });
    });

    $bar.on("click", "#btn-planning-arah-cancel", function () {
        window.cancelPlanningArahPick(false);
    });

    $bar.on("click", "#btn-planning-arah-done", function () {
        finishPlanningArahPickMode();
    });

    return $bar;
}

function updatePlanningArahCanvasBar() {
    const $bar = ensurePlanningArahCanvasBar();
    if (!$bar.length) return;

    const vertexCount = Math.floor(planningArahState.draftCoords.length / 2);
    $("#planning-arah-bar-count").text(vertexCount + " titik");

    if (vertexCount === 0) {
        $("#planning-arah-bar-hint").text("Klik titik Awal (0%) di kanvas");
    } else if (vertexCount === 1) {
        $("#planning-arah-bar-hint").text("Titik Awal (0%) terpasang. Klik titik Akhir (100%) atau belokan berikutnya");
    } else {
        $("#planning-arah-bar-hint").text("Jalur Awal \u2192 Akhir (" + vertexCount + " titik). Klik lagi untuk tambah belokan, atau Selesai");
    }

    $("#btn-planning-arah-undo").prop("disabled", vertexCount < 1);
    $("#btn-planning-arah-done").prop("disabled", vertexCount < 2);
}

function planningUnbindArahPickListeners() {
    if (planningArahState.pickDelayTimer) {
        clearTimeout(planningArahState.pickDelayTimer);
        planningArahState.pickDelayTimer = null;
    }
    if (typeof stage !== "undefined" && stage) {
        stage.off("click.planningArah tap.planningArah mousemove.planningArah");
        if (typeof stage.container === "function" && stage.container()) {
            stage.container().style.cursor = "default";
        }
    }
    $(document).off("keydown.planningArah");
}

function planningResetArahPickMode(silent) {
    planningArahState.picking = false;
    planningArahState.draftCoords = [];
    planningArahState.cursorPos = null;
    planningUnbindArahPickListeners();

    const $bar = $("#planning-arah-canvas-bar");
    if ($bar.length) {
        $bar.attr("hidden", true).hide();
    }

    if (!silent && $("#modals-slide-in").length) {
        $("#modals-slide-in").modal("show");
    }
}

window.cancelPlanningArahPick = function (silent) {
    if (!planningArahState.picking) return;
    const prev = planningArahState.previousPoints || "";
    planningResetArahPickMode(Boolean(silent));

    if (silent) {
        planningSetArahPointsValue(prev, { renderPreview: false });
        planningClearArahJalanPreview();
    } else {
        planningSetArahPointsValue(prev, { renderPreview: true });
    }
};

function finishPlanningArahPickMode() {
    if (!planningArahState.picking) return;
    if (planningArahState.draftCoords.length < 4) {
        Swal.fire({
            icon: "warning",
            title: "Titik Arah Belum Lengkap",
            text: "Minimal pilih 2 titik di kanvas (Titik Awal 0% dan Titik Akhir 100%).",
            timer: 1800,
            showConfirmButton: false,
        });
        return;
    }

    const finalCoords = planningArahState.draftCoords.slice();
    planningResetArahPickMode(false);
    planningSetArahPointsValue(finalCoords, { renderPreview: true });
}

function planningGetStageRelativePos() {
    if (typeof stage === "undefined" || !stage) return null;
    if (typeof stage.getRelativePointerPosition === "function") {
        const rel = stage.getRelativePointerPosition();
        if (rel && Number.isFinite(rel.x) && Number.isFinite(rel.y)) {
            return rel;
        }
    }
    const pos = typeof stage.getPointerPosition === "function" ? stage.getPointerPosition() : null;
    if (!pos) return null;
    const t = stage.getAbsoluteTransform().copy();
    t.invert();
    return t.point(pos);
}

function startPlanningArahPickMode() {
    if (typeof stage === "undefined" || !stage || !$("#stage-parent").length) {
        Swal.fire({
            icon: "warning",
            title: "Kanvas Tidak Tersedia",
            text: "Penentuan arah jalan di kanvas hanya dapat digunakan pada halaman Siteplan.",
        });
        return;
    }

    if (typeof window.SiteplanQuickDetail !== "undefined" && typeof window.SiteplanQuickDetail.close === "function") {
        window.SiteplanQuickDetail.close();
    }

    planningUnbindArahPickListeners();

    planningArahState.picking = true;
    planningArahState.previousPoints = $("#planning_arah_points").val() || "";
    planningArahState.draftCoords = [];
    planningArahState.cursorPos = null;

    $("#modals-slide-in").modal("hide");
    planningClearArahJalanPreview();

    const $bar = ensurePlanningArahCanvasBar();
    updatePlanningArahCanvasBar();
    $bar.removeAttr("hidden").show();

    if (typeof stage.container === "function" && stage.container()) {
        stage.container().style.cursor = "crosshair";
    }

    stage.on("mousemove.planningArah", function () {
        if (!planningArahState.picking || planningArahState.draftCoords.length < 2) return;
        const pos = planningGetStageRelativePos();
        if (!pos) return;
        planningArahState.cursorPos = pos;
        planningRenderArahPreview(planningArahState.draftCoords, { previewCursor: pos });
    });

    $(document).on("keydown.planningArah", function (e) {
        if (!planningArahState.picking) return;
        if (e.key === "Escape") {
            e.preventDefault();
            window.cancelPlanningArahPick(false);
            return;
        }
        if ((e.ctrlKey || e.metaKey) && e.key && e.key.toLowerCase() === "z") {
            e.preventDefault();
            if (planningArahState.draftCoords.length >= 2) {
                planningArahState.draftCoords.splice(-2, 2);
                updatePlanningArahCanvasBar();
                planningRenderArahPreview(planningArahState.draftCoords, {
                    previewCursor: planningArahState.cursorPos,
                });
            }
        }
    });

    planningArahState.pickDelayTimer = setTimeout(function () {
        if (!planningArahState.picking) return;
        stage.on("click.planningArah tap.planningArah", function (e) {
            if (!planningArahState.picking) return;
            const evt = e && e.evt ? e.evt : null;
            if (evt && e.type !== "tap" && typeof evt.button === "number" && evt.button !== 0) {
                return;
            }
            if (typeof stage.isDragging === "function" && stage.isDragging()) {
                return;
            }

            const pos = planningGetStageRelativePos();
            if (!pos) return;

            const rx = planningRoundCoord(pos.x);
            const ry = planningRoundCoord(pos.y);
            const len = planningArahState.draftCoords.length;
            if (len >= 2 && Math.hypot(rx - planningArahState.draftCoords[len - 2], ry - planningArahState.draftCoords[len - 1]) < 2) {
                return;
            }

            planningArahState.draftCoords.push(rx, ry);
            planningArahState.cursorPos = { x: rx, y: ry };
            updatePlanningArahCanvasBar();
            planningRenderArahPreview(planningArahState.draftCoords);
        });
    }, 80);
}

$(document).ready(function () {
    $(document).on("click", "#btn-planning-set-arah", function () {
        startPlanningArahPickMode();
    });

    $(document).on("click", "#btn-planning-auto-arah", function () {
        const autoCoords = planningComputeAutoArahFromPolygon();
        if (!autoCoords) {
            Swal.fire({
                icon: "warning",
                title: "Poligon Tidak Valid",
                text: "Poligon jalan minimal memiliki 3 titik untuk menghitung arah otomatis.",
                timer: 2000,
                showConfirmButton: false,
            });
            return;
        }
        planningSetArahPointsValue(autoCoords, { renderPreview: true });
    });

    $(document).on("click", "#btn-planning-reverse-arah", function () {
        planningReverseArahPoints();
    });

    $(document).on("click", "#btn-planning-reset-arah", function () {
        planningSetArahPointsValue("", { renderPreview: false });
    });

    $("#modals-slide-in").on("shown.bs.modal", function () {
        syncPlanningArahJalanVisibility();
    });

    $("#modals-slide-in").on("hidden.bs.modal", function () {
        if (planningArahState.picking) return;
        if (typeof planningMoveState !== "undefined" && planningMoveState.active) return;
        if (typeof isFacadeArrowActive !== "undefined" && isFacadeArrowActive) return;
        planningClearArahJalanPreview();
    });
});

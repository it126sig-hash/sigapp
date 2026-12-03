	function updateState(elementId, variableName) {
  $(elementId).change(function () {
    window[variableName] = this.checked ? 1 : 0;
  });
}
/******************************** produksi ******************************************/
//cekbok produksi
var slo = 0,
  bp = 0,
  lpa = 0,
  tot = 0,
  st_0 = 0,
  st_25 = 0,
  st_50 = 0,
  st_75 = 0,
  st_100 = 0,
  st_saluran = 0,
  st_jalan = 0,
  st_air = 0;

updateState("#bp", "bp");
updateState("#slo", "slo");
updateState("#lpa", "lpa");
updateState("#st_0", "st_0");
updateState("#st_25", "st_25");
updateState("#st_50", "st_50");
updateState("#st_75", "st_75");
updateState("#st_100", "st_100");
updateState("#st_saluran", "st_saluran");
updateState("#st_jalan", "st_jalan"); // Field legacy: status listrik.
updateState("#st_air", "st_air");

var produksiMoveState = {
  active: false,
  selected: [],
  previousPoints: "",
};

window.isProduksiOthersMoveActive = function () {
  return Boolean(produksiMoveState && produksiMoveState.active);
};

function ensureProduksiOthersMoveBar() {
  const $stageParent = $("#stage-parent");
  if (!$stageParent.length) return $();

  let $bar = $("#prod-others-move-bar");
  if ($bar.length) return $bar;

  const html =
    '<div id="prod-others-move-bar" hidden role="region" aria-label="Pindah Lokasi Area">' +
      '<div class="font-weight-bold text-primary"><i class="fas fa-draw-polygon mr-50"></i>Klik minimal 3 titik di kanvas untuk memindahkan area</div>' +
      '<div class="d-flex align-items-center" style="gap:.4rem;">' +
        '<button type="button" class="btn btn-sm btn-outline-warning" id="btn-prod-move-undo"><i class="fas fa-undo mr-25"></i>Undo Titik</button>' +
        '<button type="button" class="btn btn-sm btn-outline-secondary" id="btn-prod-move-cancel"><i class="fas fa-times mr-25"></i>Batal</button>' +
        '<button type="button" class="btn btn-sm btn-success" id="btn-prod-move-ok"><i class="fas fa-check mr-25"></i>OK</button>' +
      '</div>' +
    '</div>';

  $stageParent.prepend(html);
  $bar = $("#prod-others-move-bar");

  $bar.on("click", "#btn-prod-move-undo", function () {
    if (typeof undo_manual_selection === "function") {
      undo_manual_selection();
    }
  });

  $bar.on("click", "#btn-prod-move-cancel", function () {
    window.cancelProduksiOthersMove(false);
  });

  $bar.on("click", "#btn-prod-move-ok", function () {
    finishProduksiOthersMove();
  });

  return $bar;
}

window.cancelProduksiOthersMove = function (silent) {
  if (!produksiMoveState || !produksiMoveState.active) return;

  $("#fother_points").val(produksiMoveState.previousPoints);
  if (typeof hapus_seleksi === "function") {
    hapus_seleksi();
  }
  editdtt = produksiMoveState.selected.slice();
  produksiMoveState.active = false;
  $("#prod-others-move-bar").attr("hidden", true).hide();

  if (!silent) {
    openFotherProduksiDrawer();
  }
};

function finishProduksiOthersMove() {
  if (!produksiMoveState || !produksiMoveState.active) return;
  if (typeof dtt === "undefined" || !dtt || dtt.length < 6) {
    return Swal.fire({
      icon: "error",
      title: "Seleksi manual minimal 3 titik",
      showConfirmButton: false,
      timer: 1500,
    });
  }

  $("#fother_points").val(dtt.join(","));
  if (typeof hapus_seleksi === "function") {
    hapus_seleksi();
  }
  editdtt = produksiMoveState.selected.slice();
  produksiMoveState.active = false;
  $("#prod-others-move-bar").attr("hidden", true).hide();
  openFotherProduksiDrawer();
}

function pindah_others_produksi() {
  if (!editdtt || !editdtt.length) {
    return Swal.fire({
      icon: "error",
      title: "Pilih objek terlebih dahulu",
      showConfirmButton: false,
      timer: 1500,
    });
  }

  produksiMoveState = {
    active: true,
    selected: editdtt.slice(),
    previousPoints: $("#fother_points").val() || "",
  };

  $("#modal_fothersproduksi").modal("hide");
  if (typeof hapus_seleksi === "function") {
    hapus_seleksi();
  }
  const $bar = ensureProduksiOthersMoveBar();
  $bar.removeAttr("hidden").show();
}


$("#listrik_jenis").change(function () {
  if (this.value == "PLN") {
    $("#listrik-pln-input-form").removeClass("hidden");
    $("#listrik_disediakan").addClass("hidden");
  } else {
    $("#listrik-pln-input-form").addClass("hidden");
    $("#listrik_disediakan").removeClass("hidden");
  }
});
$("#air_jenis").change(function () {
  if (this.value == "Air Tanah") {
    $("#air_tanah-input_form").removeClass("hidden");
    $("#air_komunal-input_form").addClass("hidden");
    $("#air_pdam-input_form").addClass("hidden");
  } else if (this.value == "Komunal Warga") {
    $("#air_tanah-input_form").addClass("hidden");
    $("#air_komunal-input_form").removeClass("hidden");
    $("#air_pdam-input_form").addClass("hidden");
  } else {
    $("#air_tanah-input_form").addClass("hidden");
    $("#air_komunal-input_form").addClass("hidden");
    $("#air_pdam-input_form").removeClass("hidden");
  }
});

$("#progres_bangunan").on("input", function () {
  $("#t_progres_bangunan").html($(this).val());
});

function focusProduksiProgressForm() {
  const $progressTab = $("#fm-prod-progress-tab");
  if (typeof $progressTab.tab === "function") {
    $progressTab.tab("show");
  } else {
    $progressTab.click();
  }

  const $target = $("#produksi-progress-edit-area");
  const $body = $("#modal_divisi7 .modal-body");

  if ($target.length && $body.length) {
    const targetTop = $target.position().top + $body.scrollTop() - 12;
    $body.animate({ scrollTop: targetTop }, 220);
    $target.addClass("produksi-edit-highlight");
    window.setTimeout(function () {
      $target.removeClass("produksi-edit-highlight");
    }, 1600);
  }

  const $firstInput = $("#progres_bangunan");
  if ($firstInput.length) $firstInput.trigger("focus");
}

function showProduksiUploadProgress(title = "Menyimpan Data Produksi") {
  Swal.fire({
    title: title,
    html: `
      <div class="text-left py-50">
        <div class="d-flex justify-content-between align-items-center mb-50 font-small-3">
          <span id="swal-upload-status" class="font-weight-bold text-primary">
            <i class="fas fa-cloud-upload-alt mr-50"></i>Mengunggah berkas...
          </span>
          <span id="swal-upload-pct" class="font-weight-bold text-primary font-small-3">0%</span>
        </div>
        <div class="progress progress-bar-primary mb-50" style="height: 10px; border-radius: 6px; background: #e5eaf2; overflow: hidden;">
          <div id="swal-upload-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
               role="progressbar" style="width: 0%; transition: width 0.2s ease;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
        <small id="swal-upload-detail" class="text-muted d-block font-small-2">
          Mohon tunggu, berkas dan data sedang dikirim ke server...
        </small>
      </div>
    `,
    allowOutsideClick: false,
    allowEscapeKey: false,
    showConfirmButton: false,
  });
}

function updateProduksiUploadProgress(percent) {
  let safePercent = Math.min(Math.max(percent, 0), 100);

  // Update SweetAlert Progress
  let $bar = $("#swal-upload-bar");
  let $pct = $("#swal-upload-pct");
  let $status = $("#swal-upload-status");
  let $detail = $("#swal-upload-detail");

  if (safePercent < 100) {
    if ($bar.length) $bar.css("width", safePercent + "%").attr("aria-valuenow", safePercent);
    if ($pct.length) $pct.text(safePercent + "%");
    if ($status.length) {
      $status.html('<i class="fas fa-cloud-upload-alt mr-50"></i>Mengunggah berkas...');
    }
    if ($detail.length) {
      $detail.text("Mohon tunggu, berkas dan data sedang dikirim ke server (" + safePercent + "%)...");
    }
  } else {
    if ($bar.length) $bar.css("width", "100%").attr("aria-valuenow", 100);
    if ($pct.length) $pct.text("100%");
    if ($status.length) {
      $status.html('<i class="fas fa-cog fa-spin mr-50 text-warning"></i>Memproses & menyimpan data...');
    }
    if ($detail.length) {
      $detail.html('Berkas selesai diunggah. Sedang memproses dan menyimpan ke database...');
    }
  }

  // Update Inline Progress di Modal Footer
  let $inlineBar = $("#produksi-upload-bar");
  let $inlinePct = $("#produksi-upload-percentage");
  let $inlineStatus = $("#produksi-upload-status");
  let $inlineHint = $("#produksi-upload-hint");

  if ($inlineBar.length) {
    $inlineBar.css("width", safePercent + "%").attr("aria-valuenow", safePercent);
  }
  if ($inlinePct.length) {
    $inlinePct.text(safePercent + "%");
  }
  if ($inlineStatus.length) {
    if (safePercent < 100) {
      $inlineStatus.html('<i class="fas fa-cloud-upload-alt mr-50"></i>Mengunggah berkas...');
      if ($inlineHint.length) $inlineHint.text("Sedang mengunggah berkas ke server (" + safePercent + "%)...");
    } else {
      $inlineStatus.html('<i class="fas fa-cog fa-spin mr-50 text-warning"></i>Memproses & menyimpan data...');
      if ($inlineHint.length) $inlineHint.text("Berkas selesai diunggah. Sedang menulis ke database...");
    }
  }

  // Update Tombol Simpan
  let $btn = $("#add-form-btn-produksi");
  if ($btn.length) {
    if (safePercent < 100) {
      $btn.html('Mengunggah ' + safePercent + '% <i class="fas fa-spinner fa-spin ml-50"></i>');
    } else {
      $btn.html('Memproses... <i class="fas fa-spinner fa-spin ml-50"></i>');
    }
  }
}

function save_produksi() {
  if ($("#tanggal_pembangunan").val() == "") {
    $(".tanggal_pembangunan").addClass("is-invalid");
    return swal("error", "Tanggal pembangunan harus diisi");
  }
  $(".tanggal_pembangunan").removeClass("is-invalid");

  if ($("#tanggal_rencana_selesai_pembangunan").val() == "") {
    $(".tanggal_rencana_selesai_pembangunan").addClass("is-invalid");
    return swal("error", "Tanggal rencana selesai pembangunan harus diisi");
  }
  $(".tanggal_rencana_selesai_pembangunan").removeClass("is-invalid");

  let form = $("#fm-produksi")[0];
  let fd = new FormData(form);
  const newCatatanBaru = $.trim($("#prod-catatan-baru").val() || "");
  if (newCatatanBaru !== "") {
    fd.set("produksi_keterangan", newCatatanBaru);
  }
  fd.append(csrfName, csrfHash);

  let hasFiles = false;
  $("#fm-produksi input[type='file']").each(function () {
    if (this.files && this.files.length > 0) {
      hasFiles = true;
      return false;
    }
  });

  $.ajax({
    url: base_url + "api/produksi/save",
    type: "post",
    contentType: false,
    processData: false,
    data: fd,
    dataType: "json",
    xhr: function () {
      let xhr = new window.XMLHttpRequest();
      xhr.upload.addEventListener(
        "progress",
        function (evt) {
          if (evt.lengthComputable) {
            let percentComplete = Math.round((evt.loaded / evt.total) * 100);
            updateProduksiUploadProgress(percentComplete);
          }
        },
        false,
      );
      return xhr;
    },
    beforeSend: function () {
      $("#add-form-btn-produksi").prop("disabled", true);
      $("#modal_divisi7 .modal-footer button").prop("disabled", true);
      $("#produksi-upload-progress").slideDown(200);
      updateProduksiUploadProgress(0);
      showProduksiUploadProgress(hasFiles ? "Mengunggah Data & Foto Produksi" : "Menyimpan Data Produksi");
    },
    success: function (r) {
      csrfHash = r.token;
      $("#produksi-upload-progress").slideUp(200);
      $("#modal_divisi7 .modal-footer button").prop("disabled", false);
      $("#add-form-btn-produksi").html('<i class="fas fa-save mr-50"></i>Simpan');

      if (r.success === true) {
        Swal.fire({
          icon: "success",
          title: r.messages,
          showConfirmButton: false,
          timer: 1500,
        }).then(function () {
          $(".modal").modal("hide");
        });
      } else {
        Swal.fire({
          icon: "error",
          title: r.messages,
          showConfirmButton: false,
          timer: 1500,
        });
      }
      load_kavling();
      hapus_seleksi();
    },
    error: function (xhr, st, err) {
      $("#produksi-upload-progress").slideUp(200);
      $("#modal_divisi7 .modal-footer button").prop("disabled", false);
      $("#add-form-btn-produksi").html('<i class="fas fa-save mr-50"></i>Simpan');
      return swal("error", err || "Terjadi kesalahan saat menyimpan data");
    },
  });
}

function resetProduksiHistoryTimeline() {
  $("#produksi-history-timeline")
    .data("id-kavling", "")
    .data("next-offset", 0)
    .data("history-limit", 10)
    .html('<div class="text-muted">Memuat riwayat...</div>');
}

function escapeProduksiHistoryValue(value) {
  return $("<div>").text(value === null || value === undefined ? "" : value).html();
}

const produksiHistoryFieldLabels = {
  progres_bangunan: "Progres Bangunan",
  st_0: "sd Sloof",
  st_25: "Dinding sd Ringbalok",
  st_50: "Dinding Full, Atap, Plester dan Aci",
  st_75: "Plafon, Keramik, Dapur, Kamar Mandi dan Cat",
  st_100: "Finishing",
  slo: "SLO / NIDI",
  bp: "BP",
  lpa: "LPA",
  lpa_tanggal: "Tanggal LPA",
  st_jalan: "Listrik",
  st_saluran: "Saluran Jalan",
  st_air: "Air",
  air_jenis: "Jenis Sumber Air",
  listrik_jenis: "Jenis Sumber Listrik",
  listrik_pln: "No Meteran Listrik PLN",
  listrik_disediakan_no: "No Pengajuan Listrik",
  listrik_disediakan_tanggal: "Tanggal Pengajuan Listrik",
  air_deskripsi_unit: "Deskripsi Unit",
  air_pdam_no: "No Meteran Air PDAM",
  keterangan: "Keterangan Pembangunan",
  tanggal_pembangunan: "Tanggal Pembangunan",
  tanggal_rencana_selesai_pembangunan: "Tanggal Rencana Selesai",
  tanggal_selesai_pembangunan: "Tanggal Selesai Pembangunan",
};

const produksiHistoryBooleanFields = [
  "st_0",
  "st_25",
  "st_50",
  "st_75",
  "st_100",
  "slo",
  "bp",
  "lpa",
  "st_jalan",
  "st_saluran",
  "st_air",
];

function formatProduksiHistoryValue(field, value) {
  if (value === null || value === undefined || value === "") return "-";
  if (produksiHistoryBooleanFields.indexOf(field) >= 0) {
    return String(value) === "1" ? "Sudah" : "Belum";
  }
  return value;
}

function renderProduksiHistoryChanges(item) {
  const oldData = item.old_data || {};
  const newData = item.new_data || {};
  let html = "";

  Object.keys(newData).forEach(function (field) {
    if (field === "checklist") return;

    const label = produksiHistoryFieldLabels[field] || field;
    const oldValue = formatProduksiHistoryValue(field, oldData[field]);
    const newValue = formatProduksiHistoryValue(field, newData[field]);

    html +=
      '<div class="produksi-history-change-row">' +
        '<div class="produksi-history-change-label">' +
          escapeProduksiHistoryValue(label) +
        "</div>" +
        '<div class="produksi-history-change-value">' +
          escapeProduksiHistoryValue(oldValue) +
          ' <i class="fas fa-arrow-right mx-50 text-muted"></i> ' +
          escapeProduksiHistoryValue(newValue) +
        "</div>" +
      "</div>";
  });

  if (item.files && item.files.length) {
    let files = "";
    $.each(item.files, function (index, file) {
      files +=
        "<li>" +
        escapeProduksiHistoryValue(file.kategori || "File") +
        (file.file_keterangan ? ": " + escapeProduksiHistoryValue(file.file_keterangan) : "") +
        "</li>";
    });

    html +=
      '<div class="produksi-history-change-row">' +
        '<div class="produksi-history-change-label">Upload</div>' +
        '<div class="produksi-history-change-value"><ul class="produksi-history-file-list">' +
          files +
        "</ul></div>" +
      "</div>";
  }

  return html ? '<div class="produksi-history-change-list">' + html + "</div>" : "";
}

function renderProduksiHistoryTimeline(history, meta, append) {
  const $target = $("#produksi-history-timeline");
  const nextOffset = meta ? (meta.history_next_offset || 0) : 0;
  const limit = meta ? (meta.history_limit || 10) : 10;
  const hasMore = !!(meta && meta.history_has_more);

  $target
    .data("next-offset", nextOffset)
    .data("history-limit", limit);

  if (!append) {
    $target.html('<div class="produksi-jalan-timeline"></div><div class="produksi-history-action mt-1"></div>');
  }

  const $timeline = $target.find(".produksi-jalan-timeline");
  if (!history.length && !append) {
    $timeline.html('<div class="text-muted">Belum ada riwayat produksi.</div>');
  }

  $.each(history, function (index, item) {
    let changeInfo = renderProduksiHistoryChanges(item);

    $timeline.append(
      '<div class="produksi-jalan-timeline-item">' +
        '<div class="d-flex justify-content-between align-items-start flex-wrap">' +
          '<div class="produksi-jalan-timeline-title">' +
            escapeProduksiHistoryValue(item.summary || "Data produksi diperbarui") +
          "</div>" +
          '<div class="produksi-jalan-timeline-meta">' +
            escapeProduksiHistoryValue(format_datetime(item.created_at) || "-") +
          "</div>" +
        "</div>" +
        '<div class="produksi-jalan-timeline-meta mb-1">Oleh: ' +
          escapeProduksiHistoryValue(item.username || "-") +
        "</div>" +
        changeInfo +
      "</div>",
    );
  });

  const $action = $target.find(".produksi-history-action");
  if (hasMore) {
    $action.html(
      '<button type="button" class="btn btn-outline-primary btn-sm" onclick="loadProduksiHistoryMore()">Muat lagi</button>',
    );
  } else {
    $action.empty();
  }
}

function loadProduksiHistory(idKavling, append = false) {
  const $target = $("#produksi-history-timeline");
  if (!idKavling) return;

  if (!append) {
    resetProduksiHistoryTimeline();
    $target.data("id-kavling", idKavling);
  }

  $.ajax({
    url: base_url + "api/produksi/history",
    type: "post",
    data: {
      [csrfName]: csrfHash,
      id_kavling: idKavling,
      history_limit: $target.data("history-limit") || 10,
      history_offset: append ? ($target.data("next-offset") || 0) : 0,
    },
    dataType: "json",
    success: function (r) {
      csrfHash = r.token;
      renderProduksiHistoryTimeline(r.history || [], r, append);
    },
    error: function () {
      $("#produksi-history-timeline").html('<div class="text-danger">Gagal memuat riwayat produksi.</div>');
    },
  });
}

function loadProduksiHistoryMore() {
  loadProduksiHistory($("#produksi-history-timeline").data("id-kavling"), true);
}
$("#terima_komplain").change(function () {
  if (this.checked) {
    $("#terima_komplain_div").removeClass("hidden");
  } else {
    $("#terima_komplain_div").addClass("hidden", true);
  }
});

function open_komplain_produksi() {
  if (!editdtt[0]) {
    Swal.fire({
      //position: 'bottom-end',
      icon: "error",
      title: "Pilih salahsatu kavling",
      showConfirmButton: false,
      timer: 1500,
    });
    return;
  }

  var sh = editdtt[0],
    id_kavling = sh.id.substr(3);

  if (!sh.data2.id_komplain) {
    Swal.fire({
      //position: 'bottom-end',
      icon: "error",
      title: "Tidak ada komplain",
      showConfirmButton: false,
      timer: 1500,
    });
    return;
  }

  $("#fm-komplain-produksi")[0].reset();

  $(
    "#fm-komplain-produksi #foto_komplain_sales, #fm-komplain-produksi #foto_komplain_produksi",
  ).html("");

  $(
    ".ditangani_form, #selesaikan_komplain_div, #komplain_selesai_btn_produksi",
  ).addClass("hidden", true);
  $("#keterangan_ditangani").prop("readonly", false);
  $("#komplain-produksi-form-btn").prop("disabled", false);

  $("#terima_komplain, #is_selesai_produksi").attr("onclick", "");
  $("#fm-komplain-produksi #keterangan_ditangani").prop("disabled", false);
  $("#fm-komplain-produksi #selesai_keterangan_produksi").prop(
    "disabled",
    false,
  );

  $("#komplain_selesai_sip").addClass("hidden");

  $("#last_update_komplain_produksi").html(
    "Terakhir diupdate oleh: -, pada: -",
  );

  $(".id_kavling").val(id_kavling);
  $("#fm-komplain-produksi #id_komplain").val(sh.data2.id_komplain);

  $.ajax({
    url: base_url + "api/produksi/get_data_komplain_by_id",
    type: "post",
    data: {
      [csrfName]: csrfHash,
      id_komplain: sh.data2.id_komplain,
      id_kavling: id_kavling,
    },
    dataType: "json",
    success: function (r) {
      csrfHash = r.token;
      let st = r.komplain,
        fotok,
        fotok_display = "",
        fotokp,
        fotokp_display = "";

      if (st) {
        //display foto komplain dari sales
        fotok = st.upload_komplain_sales_urls || [];

        if (Array.isArray(fotok)) {
          let is_active = "active";
          for (let e = 0; e < fotok.length; e++) {
            if (e > 0) is_active = "";

            fotok_display +=
              '<div class="carousel-item ' +
              is_active +
              '">' +
              '<img class="d-block w-100 ft_kom" src="' +
              fotok[e] +
              '" alt="First slide">' +
              "</div>";
          }
        }
        $("#fm-komplain-produksi #foto_komplain_sales").html(fotok_display);

        //display foto penyelsaian dari produksi
        fotokp = st.upload_komplain_produksi_urls || [];

        if (Array.isArray(fotokp)) {
          let is_active = "active";
          for (let e = 0; e < fotokp.length; e++) {
            if (e > 0) is_active = "";

            fotokp_display +=
              '<div class="carousel-item ' +
              is_active +
              '">' +
              '<img class="d-block w-100 ft_kom" src="' +
              fotokp[e] +
              '" alt="First slide">' +
              "</div>";
          }
        }
        $("#fm-komplain-produksi #foto_komplain_produksi").html(fotokp_display);

        //komplain
        $("#fm-komplain-produksi #keterangan_komplain").val(
          st.keterangan_komplain,
        );
        $("#fm-komplain-produksi #username_komplain_oleh").val(
          st.username_komplain_oleh,
        );

        if (st.komplain_tgl != "0000-00-00")
          document
            .querySelector("#fm-komplain-produksi #komplain_tgl")
            ._flatpickr.setDate(st.komplain_tgl);

        $("#last_update_komplain_produksi").html(
          "Terakhir diupdate oleh: " +
            st.username_last_update +
            ", pada: " +
            format_datetime(st.updated_at),
        );

        //ditangani
        if (st.status_komplain == 2) {
          $("#terima_komplain").attr("onclick", "return false;");
          $("#terima_komplain").prop("checked", true);

          $(".ditangani_form, #selesaikan_komplain_div").removeClass("hidden");

          $("#fm-komplain-produksi #keterangan_ditangani").val(
            st.keterangan_ditangani,
          );
          $("#fm-komplain-produksi #username_ditangani_oleh").val(
            st.username_ditangani_oleh,
          );

          if (st.ditangani_tgl != "0000-00-00")
            document
              .querySelector("#fm-komplain-produksi #ditangani_tgl")
              ._flatpickr.setDate(st.ditangani_tgl);
        } else if (st.status_komplain == 3) {
          $("#terima_komplain").attr("onclick", "return false;");
          $("#terima_komplain").prop("checked", true);

          $("#is_selesai_produksi").attr("onclick", "return false;");
          $("#is_selesai_produksi").prop("checked", true);

          $("#keterangan_ditangani").prop("readonly", true);

          $(".ditangani_form, #selesaikan_komplain_div").removeClass("hidden");

          $("#fm-komplain-produksi #keterangan_ditangani").val(
            st.keterangan_ditangani,
          );
          $("#fm-komplain-produksi #username_ditangani_oleh").val(
            st.username_ditangani_oleh,
          );

          if (st.ditangani_tgl != "0000-00-00")
            document
              .querySelector("#fm-komplain-produksi #ditangani_tgl")
              ._flatpickr.setDate(st.ditangani_tgl);

          $("#fm-komplain-produksi #selesai_keterangan_produksi").val(
            st.selesai_keterangan_produksi,
          );
          $("#fm-komplain-produksi #username_selesai_oleh_produksi").val(
            st.username_selesai_oleh_produksi,
          );

          if (st.selesai_tgl_produksi != "0000-00-00")
            document
              .querySelector("#fm-komplain-produksi #selesai_tgl_produksi")
              ._flatpickr.setDate(st.selesai_tgl_produksi);
        } else if (st.status_komplain == 4) {
          $("#terima_komplain").attr("onclick", "return false;");
          $("#terima_komplain").prop("checked", true);

          $("#is_selesai_produksi").attr("onclick", "return false;");
          $("#is_selesai_produksi").prop("checked", true);

          $("#komplain-produksi-form-btn").prop("disabled", true);

          $("#keterangan_ditangani").prop("readonly", true);

          $("#fm-komplain-produksi #selesai_keterangan_produksi").prop(
            "disabled",
            true,
          );

          $("#fm-komplain-produksi #keterangan_ditangani").prop(
            "disabled",
            true,
          );

          $(
            ".ditangani_form, #selesaikan_komplain_div, #komplain_selesai_btn_produksi",
          ).removeClass("hidden");

          $("#fm-komplain-produksi #keterangan_ditangani").val(
            st.keterangan_ditangani,
          );
          $("#fm-komplain-produksi #username_ditangani_oleh").val(
            st.username_ditangani_oleh,
          );

          if (st.ditangani_tgl != "0000-00-00")
            document
              .querySelector("#fm-komplain-produksi #ditangani_tgl")
              ._flatpickr.setDate(st.ditangani_tgl);

          $("#fm-komplain-produksi #selesai_keterangan_produksi").val(
            st.selesai_keterangan_produksi,
          );
          $("#fm-komplain-produksi #username_selesai_oleh_produksi").val(
            st.username_selesai_oleh_produksi,
          );

          if (st.selesai_tgl_produksi != "0000-00-00")
            document
              .querySelector("#fm-komplain-produksi #selesai_tgl_produksi")
              ._flatpickr.setDate(st.selesai_tgl_produksi);

          $("#komplain_selesai_sip").removeClass("hidden");

          $("#fm-komplain-produksi #selesai_keterangan_sales").val(
            st.selesai_keterangan_sales,
          );
          $("#fm-komplain-produksi #username_selesai_oleh_sales").val(
            st.username_selesai_oleh_sales,
          );

          if (st.selesai_tgl_sales != "0000-00-00")
            document
              .querySelector("#fm-komplain-produksi #selesai_tgl_sales")
              ._flatpickr.setDate(st.selesai_tgl_sales);
        }
      }
      $(".label_alamat").html(
        dt_proyek.nama_proyek +
          "<br/>" +
          sh.data.nama_jalan +
          ", No." +
          sh.data.no_kavling +
          "<br/>" +
          sh.data2.no_tipe_rumah +
          " (" +
          sh.data2.tipe_rumah +
          ")<br/>",
      );
      $("#modal_komplain_produksi").modal({
        backdrop: "static",
        keyboard: false,
      });
    },
    error: function () {},
  });
}

function save_komplain_produksi() {
  var files = $("#upload_komplain_sales")[0].files;
  var form = $("#fm-komplain-produksi")[0];
  var fd = new FormData(form);
  fd.append(csrfName, csrfHash);

  $.ajax({
    url: base_url + "api/produksi/save_komplain_produksi",
    type: "POST",
    contentType: false,
    processData: false,
    // data: $("#fm-komplain-sales").serialize() + "&" + csrfName + "=" + csrfHash,
    data: fd,
    dataType: "json",
    beforeSend: function () {
      $("#komplain-produksi-form-btn").prop("disabled", true);
      $("#komplain-produksi-form-btn").html(
        'Menyimpan <i class="fa fa-spinner fa-spin"></i>',
      );
    },
    success: function (r) {
      csrfHash = r.token;

      if (r.success === true) {
        swal("success", r.messages);
        // Swal.fire({
        //   //position: 'bottom-end',
        //   icon: "success",
        //   title: r.messages,
        //   showConfirmButton: false,
        //   timer: 1500,
        // });

        $(".modal").modal("hide");
        hapus_seleksi();
        load_kavling();
      } else {
        swal("error", r.messages);
      }
      $("#komplain-produksi-form-btn").html("Simpan");
      $("#komplain-produksi-form-btn").prop("disabled", false);
    },
  });
}
//open form add/edit
function open_produksi() {
  if (!Array.isArray(editdtt) || editdtt.length === 0) {
    return swal("error", "Terjadi Kesalahan", "Tidak ada kavling yang dipilih");
  }

  if (editdtt.length > 1) {
    const kavlingShapes = editdtt.filter(function (sh) {
      const tipe = sh && sh.data && sh.data.tipe ? String(sh.data.tipe).toLowerCase() : "";
      const rawId = sh && sh.id ? String(sh.id) : "";
      return tipe === "kavling" || rawId.indexOf("kav") === 0;
    });

    if (kavlingShapes.length === 0) {
      return swal("error", "Terjadi Kesalahan", "Multi-pilih hanya mendukung data kavling");
    }

    return open_catatan_produksi_batch(kavlingShapes);
  }

  const role = 7,
      sh = editdtt[0],
      id_kavling = sh.id.substr(3);

  if (sh.data.tipe == "kavling") {
    return open_fproduksi(sh, role, id_kavling);
  } else {
    return open_fotherproduksi(sh);
  }
}

const prodJalanState = {
  mode: "jalan", // "jalan" | "other"
  idOthers: 0,
  jalanList: [],
  jalanDetail: null,
  segments: [],
  history: [],
  editingSegmentId: 0,
  syncingSlider: false,
  hasRangeSelection: false,
  hasOverlap: false,
  isRangeValid: false,
  selectedFiles: [],
  historyFilterSegmentId: "",
};

const prodSegPickState = {
  active: false,
  idOthers: 0,
  centerline: [],
  pointA: null,
  hoverPct: null,
  hoverSnapTarget: null,
  conflictSegment: null,
  reopenMobileDrawer: false,
  hidingForMobilePick: false,
  pickDelayTimer: null,
};

window.isProduksiSegmentPickActive = function () {
  return Boolean(prodSegPickState && prodSegPickState.active);
};

function getProduksiStageRelativePos() {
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

function resolveProduksiRoadCenterline(idOthers) {
  const cleanId = Number(idOthers) || 0;
  if (cleanId <= 0 || typeof window.SiteplanJalanHelper === "undefined") {
    return [];
  }

  let polyPoints = null;
  let arahPoints = "";

  if (typeof siteplan !== "undefined" && siteplan) {
    const node = siteplan.findOne("#others" + cleanId);
    if (node && typeof node.points === "function") {
      const pts = node.points();
      if (Array.isArray(pts) && pts.length >= 6) {
        polyPoints = pts;
      }
      const attrData = typeof node.getAttr === "function" ? node.getAttr("data") : null;
      if (attrData && attrData.arah_points) {
        arahPoints = attrData.arah_points;
      }
    }
  }

  const detail = prodJalanState.jalanDetail;
  if (detail && Number(detail.id || 0) === cleanId) {
    if (!arahPoints && detail.arah_points) {
      arahPoints = detail.arah_points;
    }
    if ((!polyPoints || polyPoints.length < 6) && detail.points) {
      const parsed = window.SiteplanJalanHelper.parseCoords(detail.points);
      polyPoints = [];
      parsed.forEach(function (pt) {
        polyPoints.push(pt.x, pt.y);
      });
    }
  }

  if (!polyPoints || polyPoints.length < 6) {
    const found = (prodJalanState.jalanList || []).find(function (it) {
      return Number(it.id || 0) === cleanId;
    });
    if (found) {
      if (!arahPoints && found.arah_points) {
        arahPoints = found.arah_points;
      }
      if (found.points) {
        const parsed = window.SiteplanJalanHelper.parseCoords(found.points);
        polyPoints = [];
        parsed.forEach(function (pt) {
          polyPoints.push(pt.x, pt.y);
        });
      }
    }
  }

  if (!polyPoints || polyPoints.length < 6) {
    return [];
  }

  const resolved = window.SiteplanJalanHelper.resolveCenterlineAndWidth(arahPoints, polyPoints);
  return resolved && Array.isArray(resolved.line) ? resolved.line : [];
}

function applyProduksiSegmentAutoSnap(rawPct) {
  const clamped = Math.max(0, Math.min(100, Math.round(Number(rawPct) || 0)));
  const targets = [0, 100];
  const editingId = Number(prodJalanState.editingSegmentId || 0);

  (prodJalanState.segments || []).forEach(function (seg) {
    const segId = Number(seg.id || 0);
    if (editingId > 0 && segId === editingId) return;
    const s = Math.max(0, Math.min(100, Math.round(Number(seg.titik_awal) || 0)));
    const e = Math.max(0, Math.min(100, Math.round(Number(seg.titik_akhir) || 0)));
    if (targets.indexOf(s) === -1) targets.push(s);
    if (targets.indexOf(e) === -1) targets.push(e);
  });

  let bestTarget = null;
  let bestDiff = Infinity;
  targets.forEach(function (target) {
    const diff = Math.abs(clamped - target);
    if (diff <= 2 && diff < bestDiff) {
      bestDiff = diff;
      bestTarget = target;
    }
  });

  if (bestTarget !== null) {
    return { percent: bestTarget, snapTarget: bestTarget };
  }
  return { percent: clamped, snapTarget: null };
}

function computeProduksiPickConflict(pointA, hoverPct) {
  if (pointA === null || pointA === undefined || hoverPct === null || hoverPct === undefined) {
    return null;
  }
  const start = Math.min(Number(pointA), Number(hoverPct));
  const end = Math.max(Number(pointA), Number(hoverPct));
  if (end <= start) {
    return null;
  }
  return findSegmentOverlap(start, end, prodJalanState.editingSegmentId);
}

function ensureProduksiSegmentCanvasBar() {
  const $stageParent = $("#stage-parent");
  if (!$stageParent.length) return $();

  let $bar = $("#prod-seg-canvas-bar");
  if ($bar.length) return $bar;

  const html =
    '<div id="prod-seg-canvas-bar" hidden role="region" aria-label="Toolbar Pilih Segmen Jalan">' +
      '<div class="prod-seg-bar-info">' +
        '<span class="prod-seg-bar-badge" id="prod-seg-bar-badge">Titik A</span>' +
        '<span class="prod-seg-bar-hint" id="prod-seg-bar-hint">Klik Titik A pada jalan</span>' +
      '</div>' +
      '<div class="prod-seg-bar-actions">' +
        '<button type="button" class="btn btn-sm btn-outline-primary" id="btn-prod-seg-reset-a" disabled>' +
          '<i class="fas fa-undo mr-25"></i>Ulangi A' +
        '</button>' +
        '<button type="button" class="btn btn-sm btn-outline-danger" id="btn-prod-seg-cancel">' +
          '<i class="fas fa-times mr-25"></i>Batal' +
        '</button>' +
      '</div>' +
    '</div>';

  $stageParent.prepend(html);
  $bar = $("#prod-seg-canvas-bar");

  $bar.on("click", "#btn-prod-seg-reset-a", function () {
    if (!prodSegPickState.active) return;
    prodSegPickState.pointA = null;
    prodSegPickState.conflictSegment = null;
    updateProduksiSegmentCanvasBar();
    renderCurrentProduksiPickOverlay();
  });

  $bar.on("click", "#btn-prod-seg-cancel", function () {
    window.cancelProduksiSegmentPick(false);
  });

  return $bar;
}

function renderCurrentProduksiPickOverlay() {
  if (!prodSegPickState.active || typeof window.renderProduksiSegmentPickOverlay !== "function") {
    return;
  }
  window.renderProduksiSegmentPickOverlay(prodSegPickState.idOthers, {
    centerline: prodSegPickState.centerline,
    segments: prodJalanState.segments || [],
    editingSegmentId: prodJalanState.editingSegmentId || 0,
    pointA: prodSegPickState.pointA,
    hoverPct: prodSegPickState.hoverPct,
    hoverSnapTarget: prodSegPickState.hoverSnapTarget,
    conflictSegment: prodSegPickState.conflictSegment,
  });
}

function updateProduksiSegmentCanvasBar() {
  const $bar = ensureProduksiSegmentCanvasBar();
  if (!$bar.length) return;

  const isDrawerOpen = window.innerWidth >= 768 && $("#modal_fothersproduksi").hasClass("show");
  $bar.toggleClass("is-drawer-open", isDrawerOpen);

  const $badge = $("#prod-seg-bar-badge");
  const $hint = $("#prod-seg-bar-hint");
  const $resetBtn = $("#btn-prod-seg-reset-a");

  const hasA = prodSegPickState.pointA !== null && prodSegPickState.pointA !== undefined;
  const hasHover = prodSegPickState.hoverPct !== null && prodSegPickState.hoverPct !== undefined;
  const hasSnap = prodSegPickState.hoverSnapTarget !== null && prodSegPickState.hoverSnapTarget !== undefined;
  const hasConflict = Boolean(prodSegPickState.conflictSegment);

  $resetBtn.prop("disabled", !hasA);

  $badge.removeClass("is-snap is-conflict");
  if (hasConflict) {
    $badge.addClass("is-conflict");
  } else if (hasSnap) {
    $badge.addClass("is-snap");
  }

  if (!hasA) {
    const hoverStr = hasHover
      ? (prodSegPickState.hoverPct + "%" + (hasSnap ? " • Snap " + prodSegPickState.hoverSnapTarget + "%" : ""))
      : "Pilih Titik A";
    $badge.text(hoverStr);
    $hint.text("Klik Titik A pada jalan");
  } else {
    const aStr = prodSegPickState.pointA + "%";
    const bStr = hasHover
      ? (prodSegPickState.hoverPct + "%" + (hasSnap ? " • Snap " + prodSegPickState.hoverSnapTarget + "%" : ""))
      : "...";
    $badge.text(aStr + " → " + bStr);
    if (hasConflict) {
      const cName = prodSegPickState.conflictSegment.nama_segmen || "segmen lain";
      $hint.text("Titik A: " + prodSegPickState.pointA + "% — Bentrok dengan " + cName);
    } else {
      $hint.text("Titik A: " + prodSegPickState.pointA + "% — Klik Titik B");
    }
  }
}

function unbindProduksiSegmentPickListeners() {
  if (prodSegPickState.pickDelayTimer) {
    clearTimeout(prodSegPickState.pickDelayTimer);
    prodSegPickState.pickDelayTimer = null;
  }
  if (typeof stage !== "undefined" && stage) {
    stage.off(".prodSegPick");
    if (typeof stage.container === "function" && stage.container()) {
      stage.container().style.cursor = "default";
    }
  }
  $("#stage-parent").removeClass("prod-seg-pick-active");
  $(document).off(".prodSegPick");
  $(window).off(".prodSegPick");
}

window.stopProduksiSegmentPick = function (silent) {
  const wasActive = Boolean(prodSegPickState.active);
  const shouldReopenMobile = !silent && Boolean(prodSegPickState.reopenMobileDrawer);

  unbindProduksiSegmentPickListeners();

  prodSegPickState.active = false;
  prodSegPickState.idOthers = 0;
  prodSegPickState.centerline = [];
  prodSegPickState.pointA = null;
  prodSegPickState.hoverPct = null;
  prodSegPickState.hoverSnapTarget = null;
  prodSegPickState.conflictSegment = null;
  prodSegPickState.reopenMobileDrawer = false;
  prodSegPickState.hidingForMobilePick = false;

  $("#btn-prod-pick-canvas").removeClass("is-picking");
  $("#prod-seg-pick-hint").text("Klik Titik A lalu Titik B pada jalan di kanvas atau geser slider");

  const $bar = $("#prod-seg-canvas-bar");
  if ($bar.length) {
    $bar.attr("hidden", true).hide();
  }

  if (typeof window.clearProduksiSegmentPickOverlay === "function") {
    window.clearProduksiSegmentPickOverlay();
  }

  if (wasActive && shouldReopenMobile) {
    const $drawer = $("#modal_fothersproduksi");
    const bsModal = $drawer.data("bs.modal");
    if (bsModal && bsModal._isTransitioning) {
      $drawer.one("hidden.bs.modal", function () {
        openFotherProduksiDrawer();
      });
    } else {
      openFotherProduksiDrawer();
    }
  }
};

window.cancelProduksiSegmentPick = function (silent) {
  if (!prodSegPickState || !prodSegPickState.active) return;
  window.stopProduksiSegmentPick(Boolean(silent));

  if (!silent && prodJalanState.mode === "jalan" && prodJalanState.idOthers > 0 && prodJalanState.hasRangeSelection && prodJalanState.isRangeValid) {
    const start = Math.max(0, Math.min(100, Math.round(Number($("#prod_seg_titik_awal").val()) || 0)));
    const end = Math.max(0, Math.min(100, Math.round(Number($("#prod_seg_titik_akhir").val()) || 100)));
    if (end > start && typeof window.previewProduksiJalanSegment === "function") {
      window.previewProduksiJalanSegment(prodJalanState.idOthers, start, end);
    }
  }
};

window.startProduksiSegmentPick = function (idOthers) {
  const cleanId = Number(idOthers || prodJalanState.idOthers) || 0;
  if (!cleanId || typeof stage === "undefined" || !stage || !$("#stage-parent").length || typeof window.SiteplanJalanHelper === "undefined") {
    Swal.fire({
      icon: "warning",
      title: "Kanvas Tidak Tersedia",
      text: "Pemilihan segmen di kanvas hanya dapat digunakan pada halaman Siteplan setelah memilih jalan.",
    });
    return;
  }

  const centerline = resolveProduksiRoadCenterline(cleanId);
  if (!centerline || centerline.length < 2) {
    Swal.fire({
      icon: "warning",
      title: "Koordinat Jalan Tidak Ditemukan",
      text: "Poligon atau garis arah jalan belum tersedia di kanvas.",
      timer: 1800,
      showConfirmButton: false,
    });
    return;
  }

  if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.close === "function") {
    window.SiteplanQuickDetail.close();
  }
  if (typeof window.isPlanningArahPickActive === "function" && window.isPlanningArahPickActive()
      && typeof window.cancelPlanningArahPick === "function") {
    window.cancelPlanningArahPick(true);
  }
  if (typeof window.isProduksiOthersMoveActive === "function" && window.isProduksiOthersMoveActive()
      && typeof window.cancelProduksiOthersMove === "function") {
    window.cancelProduksiOthersMove(true);
  }
  if (typeof window.clearProduksiJalanSegmentPreview === "function") {
    window.clearProduksiJalanSegmentPreview();
  }

  unbindProduksiSegmentPickListeners();

  const isMobile = window.innerWidth < 768;
  const $drawer = $("#modal_fothersproduksi");
  const isDrawerShown = Boolean($drawer.length && $drawer.hasClass("show"));

  prodSegPickState.active = true;
  prodSegPickState.idOthers = cleanId;
  prodSegPickState.centerline = centerline;
  prodSegPickState.pointA = null;
  prodSegPickState.hoverPct = null;
  prodSegPickState.hoverSnapTarget = null;
  prodSegPickState.conflictSegment = null;
  prodSegPickState.reopenMobileDrawer = isMobile && isDrawerShown;
  prodSegPickState.hidingForMobilePick = isMobile && isDrawerShown;

  if (prodSegPickState.hidingForMobilePick) {
    $drawer.modal("hide");
  }

  if (typeof window.focusSiteplanRoadForDrawer === "function") {
    window.focusSiteplanRoadForDrawer(cleanId, { assumeDrawerOpen: !isMobile && isDrawerShown });
  }

  $("#btn-prod-pick-canvas").addClass("is-picking");
  $("#prod-seg-pick-hint").text("Mode pilih kanvas aktif: klik Titik A lalu Titik B pada jalan.");

  const $bar = ensureProduksiSegmentCanvasBar();
  updateProduksiSegmentCanvasBar();
  $bar.removeAttr("hidden").show();

  $("#stage-parent").addClass("prod-seg-pick-active");
  if (typeof stage.container === "function" && stage.container()) {
    stage.container().style.cursor = "crosshair";
  }

  renderCurrentProduksiPickOverlay();

  stage.on("mousemove.prodSegPick", function () {
    if (!prodSegPickState.active) return;
    const pt = getProduksiStageRelativePos();
    if (!pt) return;
    const proj = window.SiteplanJalanHelper.projectPointToPolyline(pt, prodSegPickState.centerline);
    if (!proj) return;

    const snapped = applyProduksiSegmentAutoSnap(proj.percent);
    prodSegPickState.hoverPct = snapped.percent;
    prodSegPickState.hoverSnapTarget = snapped.snapTarget;
    prodSegPickState.conflictSegment = computeProduksiPickConflict(prodSegPickState.pointA, snapped.percent);

    updateProduksiSegmentCanvasBar();
    renderCurrentProduksiPickOverlay();
  });

  $(document).on("keydown.prodSegPick", function (e) {
    if (!prodSegPickState.active) return;
    if (e.key === "Escape") {
      e.preventDefault();
      window.cancelProduksiSegmentPick(false);
    }
  });

  $(window).on("resize.prodSegPick", function () {
    if (!prodSegPickState.active) return;
    updateProduksiSegmentCanvasBar();
  });

  prodSegPickState.pickDelayTimer = setTimeout(function () {
    if (!prodSegPickState.active) return;
    stage.on("click.prodSegPick tap.prodSegPick", function (e) {
      if (!prodSegPickState.active) return;
      const evt = e && e.evt ? e.evt : null;
      if (evt && e.type !== "tap" && typeof evt.button === "number" && evt.button !== 0) {
        return;
      }
      if (typeof stage.isDragging === "function" && stage.isDragging()) {
        return;
      }

      const pt = getProduksiStageRelativePos();
      if (!pt) return;
      const proj = window.SiteplanJalanHelper.projectPointToPolyline(pt, prodSegPickState.centerline);
      if (!proj) return;

      const snapped = applyProduksiSegmentAutoSnap(proj.percent);
      if (prodSegPickState.pointA === null) {
        prodSegPickState.pointA = snapped.percent;
        prodSegPickState.hoverPct = snapped.percent;
        prodSegPickState.hoverSnapTarget = snapped.snapTarget;
        prodSegPickState.conflictSegment = null;
        updateProduksiSegmentCanvasBar();
        renderCurrentProduksiPickOverlay();
        return;
      }

      const pointB = snapped.percent;
      let start = Math.min(prodSegPickState.pointA, pointB);
      let end = Math.max(prodSegPickState.pointA, pointB);
      if (start === end) {
        if (start < 100) {
          end = Math.min(100, start + 1);
        } else {
          start = Math.max(0, end - 1);
        }
      }

      window.stopProduksiSegmentPick(false);
      setProduksiSegmentRangeValues(start, end);
    });
  }, 80);
};

function syncFotherProduksiBodyState() {
  const $otherOpenModals = $(".modal.show").not("#modal_fothersproduksi");
  if ($otherOpenModals.length === 0) {
    $("body").removeClass("modal-open").css("padding-right", "");
  } else {
    $("body").addClass("modal-open");
  }
}

function openFotherProduksiDrawer() {
  const $modal = $("#modal_fothersproduksi");
  if (!$modal.length) return;
  const bsModal = $modal.data("bs.modal");
  if (bsModal && bsModal._config) {
    bsModal._config.backdrop = false;
    bsModal._config.keyboard = false;
    bsModal._config.focus = false;
  }
  $modal.modal({
    backdrop: false,
    keyboard: false,
    focus: false,
  });
  window.setTimeout(syncFotherProduksiBodyState, 0);
}

function escapeProdJalanHtml(value) {
  return $("<div>").text(value === null || value === undefined ? "" : String(value)).html();
}

function getProduksiProyekId() {
  if (typeof dt_proyek === "object" && dt_proyek && Number(dt_proyek.id_proyek || 0) > 0) {
    return Number(dt_proyek.id_proyek);
  }
  if (window.SIGAPP && Number(window.SIGAPP.activeProyekId || 0) > 0) {
    return Number(window.SIGAPP.activeProyekId);
  }
  return 0;
}

function hasValidJalanArahPoints(raw) {
  if (!raw || String(raw).trim() === "") return false;
  const nums = String(raw)
    .replace(/[\[\]]/g, "")
    .split(",")
    .map((v) => Number(String(v).trim()))
    .filter(Number.isFinite);
  return nums.length >= 4 && nums.length % 2 === 0;
}

function getSegmentProgressClass(progres) {
  const val = Number(progres) || 0;
  if (val >= 100) return "is-done";
  if (val > 0) return "is-partial";
  return "is-zero";
}

function getSegmentProgressColor(progres) {
  const val = Number(progres) || 0;
  if (val >= 100) return "#28c76f";
  if (val > 0) return "#ff9f43";
  return "#6c757d";
}

function findSegmentOverlap(titikAwal, titikAkhir, excludeSegmentId) {
  const excludeId = Number(excludeSegmentId) || 0;
  return (prodJalanState.segments || []).find((seg) => {
    const segId = Number(seg.id || 0);
    if (excludeId > 0 && segId === excludeId) return false;
    const eStart = Number(seg.titik_awal);
    const eEnd = Number(seg.titik_akhir);
    return titikAwal < eEnd && titikAkhir > eStart;
  }) || null;
}

function syncProduksiJalanFilesInput() {
  const input = document.getElementById("produksi_jalan_foto");
  if (input && typeof DataTransfer !== "undefined") {
    const dt = new DataTransfer();
    (prodJalanState.selectedFiles || []).forEach((file) => dt.items.add(file));
    input.files = dt.files;
  }

  const $list = $("#list_produksi_jalan_foto").empty();
  const count = (prodJalanState.selectedFiles || []).length;
  $("#label_produksi_jalan_foto").text(
    count > 0
      ? count + " foto dipilih (klik atau seret untuk menambah)"
      : "Klik atau seret foto ke sini (bisa lebih dari 1 foto)",
  );

  (prodJalanState.selectedFiles || []).forEach((file, idx) => {
    const previewUrl = URL.createObjectURL(file);
    const $tile = $('<div class="prod-jalan-preview-tile"></div>');
    const $img = $("<img>").attr("src", previewUrl).attr("alt", file.name || "Foto Jalan");
    $img.on("load", function () {
      try {
        URL.revokeObjectURL(previewUrl);
      } catch (_) {}
    });
    const $btn = $('<button type="button" class="prod-jalan-preview-remove" title="Hapus foto">&times;</button>');
    $btn.on("click", function (e) {
      e.preventDefault();
      e.stopPropagation();
      prodJalanState.selectedFiles.splice(idx, 1);
      syncProduksiJalanFilesInput();
    });
    $tile.append($img, $btn);
    $list.append($tile);
  });
}

function renderProduksiJalanOccupiedTrack(draftStart, draftEnd) {
  const $track = $("#prod-seg-occupied-track");
  if (!$track.length) return;
  $track.empty();

  const editingId = Number(prodJalanState.editingSegmentId || 0);
  (prodJalanState.segments || []).forEach((seg) => {
    const segId = Number(seg.id || 0);
    if (editingId > 0 && segId === editingId) return;
    const s = Math.max(0, Math.min(100, Number(seg.titik_awal) || 0));
    const e = Math.max(0, Math.min(100, Number(seg.titik_akhir) || 0));
    if (e <= s) return;
    const cls = getSegmentProgressClass(seg.progres);
    const label = (e - s) >= 12 ? (s + "%-" + e + "%") : "";
    const $bar = $('<div class="prod-seg-occupied-bar"></div>')
      .addClass(cls)
      .css({ left: s + "%", width: (e - s) + "%" })
      .attr("title", (seg.nama_segmen || "Segmen") + " (" + s + "% - " + e + "%, Progres " + (seg.progres || 0) + "%)")
      .text(label);
    $track.append($bar);
  });

  if (Number.isFinite(draftStart) && Number.isFinite(draftEnd) && draftEnd > draftStart) {
    const $draft = $('<div class="prod-seg-occupied-bar is-draft"></div>')
      .css({ left: draftStart + "%", width: (draftEnd - draftStart) + "%" })
      .attr("title", "Rentang aktif: " + draftStart + "% - " + draftEnd + "%");
    $track.append($draft);
  }
}

function updateSaveFotherProduksiButtonState() {
  const $btn = $("#save_fotherproduksi-btn");
  if (prodJalanState.mode !== "jalan") {
    $btn.prop("disabled", false).text("Simpan");
    return;
  }
  const disabled = !prodJalanState.idOthers || !prodJalanState.hasRangeSelection || !prodJalanState.isRangeValid || prodJalanState.hasOverlap;
  $btn.prop("disabled", disabled).text(prodJalanState.editingSegmentId > 0 ? "Simpan Perubahan Segmen" : "Simpan Segmen");
}

function clearProduksiSegmentRangeSelection() {
  prodJalanState.hasRangeSelection = false;
  prodJalanState.isRangeValid = false;
  prodJalanState.hasOverlap = false;

  $("#prod_seg_titik_awal").val("");
  $("#prod_seg_titik_akhir").val("");
  $("#prod-seg-active-range-label").text("Belum dipilih");
  $("#prod-seg-overlap-alert").addClass("d-none").empty();

  const slider = ensureProduksiSegmentRangeSlider();
  const sliderEl = document.getElementById("prod-seg-range-slider");
  if (sliderEl) {
    $(sliderEl).addClass("is-unselected");
  }
  if (slider) {
    prodJalanState.syncingSlider = true;
    try {
      slider.set([0, 100]);
    } finally {
      prodJalanState.syncingSlider = false;
    }
  }

  renderProduksiJalanOccupiedTrack(null, null);
  updateSaveFotherProduksiButtonState();

  if (typeof window.clearProduksiJalanSegmentPreview === "function") {
    window.clearProduksiJalanSegmentPreview();
  }
}

function onProduksiSegmentRangeChange(a, b) {
  const start = Math.max(0, Math.min(100, Math.round(Number(a) || 0)));
  const end = Math.max(0, Math.min(100, Math.round(Number(b) || 0)));

  $("#prod-seg-active-range-label").text(start + "% \u2192 " + end + "%");

  const valid = start >= 0 && end <= 100 && start < end;
  prodJalanState.isRangeValid = valid;

  let conflict = null;
  if (valid) {
    conflict = findSegmentOverlap(start, end, prodJalanState.editingSegmentId);
  }
  prodJalanState.hasOverlap = Boolean(conflict);

  const $alert = $("#prod-seg-overlap-alert");
  if (!valid) {
    $alert
      .html('<i class="fas fa-exclamation-triangle mr-50"></i>Titik akhir (B) harus lebih besar dari titik awal (A).')
      .removeClass("d-none");
  } else if (conflict) {
    const cName = escapeProdJalanHtml(conflict.nama_segmen || "Segmen lain");
    $alert
      .html(
        '<i class="fas fa-exclamation-triangle mr-50"></i>Rentang <strong>' +
          start + '% &rarr; ' + end + '%</strong> bertabrakan dengan <strong>' +
          cName + ' (' + conflict.titik_awal + '% &ndash; ' + conflict.titik_akhir + '%)</strong>. Sesuaikan slider atau pilih segmen yang ada.',
      )
      .removeClass("d-none");
  } else {
    $alert.addClass("d-none").empty();
  }

  renderProduksiJalanOccupiedTrack(start, end);
  updateSaveFotherProduksiButtonState();

  if (valid && prodJalanState.idOthers > 0 && typeof window.previewProduksiJalanSegment === "function") {
    window.previewProduksiJalanSegment(prodJalanState.idOthers, start, end);
  } else if (typeof window.clearProduksiJalanSegmentPreview === "function") {
    window.clearProduksiJalanSegmentPreview();
  }
}

function ensureProduksiSegmentRangeSlider() {
  const sliderEl = document.getElementById("prod-seg-range-slider");
  if (!sliderEl || typeof noUiSlider === "undefined") return null;

  if (!sliderEl.noUiSlider) {
    prodJalanState.syncingSlider = true;
    try {
      noUiSlider.create(sliderEl, {
        start: [0, 100],
        connect: true,
        step: 1,
        margin: 1,
        range: { min: 0, max: 100 },
        format: {
          to: function (val) {
            return Math.round(Number(val) || 0);
          },
          from: function (val) {
            return Number(val) || 0;
          },
        },
      });
    } finally {
      prodJalanState.syncingSlider = false;
    }

    const handleSliderUserInput = function (values) {
      if (prodJalanState.syncingSlider) return;
      const a = Math.round(Number(values[0]) || 0);
      const b = Math.round(Number(values[1]) || 0);
      prodJalanState.hasRangeSelection = true;
      $(sliderEl).removeClass("is-unselected");
      $("#prod_seg_titik_awal").val(a);
      $("#prod_seg_titik_akhir").val(b);
      if (prodJalanState.mode === "jalan") {
        onProduksiSegmentRangeChange(a, b);
      }
    };

    sliderEl.noUiSlider.on("slide", handleSliderUserInput);
    sliderEl.noUiSlider.on("change", handleSliderUserInput);
  }

  return sliderEl.noUiSlider;
}

function setProduksiSegmentRangeValues(a, b) {
  const start = Math.max(0, Math.min(100, Math.round(Number(a) || 0)));
  const end = Math.max(0, Math.min(100, Math.round(Number(b) || 0)));
  prodJalanState.hasRangeSelection = true;
  $("#prod-seg-range-slider").removeClass("is-unselected");
  $("#prod_seg_titik_awal").val(start);
  $("#prod_seg_titik_akhir").val(end);

  const slider = ensureProduksiSegmentRangeSlider();
  if (slider) {
    prodJalanState.syncingSlider = true;
    try {
      slider.set([start, end]);
    } finally {
      prodJalanState.syncingSlider = false;
    }
  }
  onProduksiSegmentRangeChange(start, end);
}

function renderProduksiJalanSummary(jalan) {
  const data = jalan || {};
  const namaJalan = data.nama_jalan || ("Jalan #" + (data.id || "-"));
  const clusterTxt = data.nama_cluster ? " (" + data.nama_cluster + ")" : "";
  const namaProyek = (typeof dt_proyek === "object" && dt_proyek && dt_proyek.nama_proyek) ? dt_proyek.nama_proyek : "";

  $("#label_fothersproduksi").html(
    (namaProyek ? "<strong>" + escapeProdJalanHtml(namaProyek) + "</strong><br>" : "") +
      "<span>Jalan: " + escapeProdJalanHtml(namaJalan + clusterTxt) + "</span>",
  );

  $("#modal_fothersproduksi .t_luas_planning").html(
    data.planning_luas ? escapeProdJalanHtml(data.planning_luas) + " m&sup2;" : "-",
  );
  $("#modal_fothersproduksi .t_luas_legal").html(
    data.legal_luas ? escapeProdJalanHtml(data.legal_luas) + " m&sup2;" : "-",
  );

  const totalProg = Math.max(0, Math.min(100, Math.round(Number(data.progres) || 0)));
  $("#prod-jalan-total-progres")
    .removeClass("is-done is-partial is-zero")
    .addClass(getSegmentProgressClass(totalProg))
    .text(totalProg + "%");

  const hasArah = hasValidJalanArahPoints(data.arah_points);
  $("#prod-jalan-arah-status")
    .removeClass("is-available is-fallback")
    .addClass(hasArah ? "is-available" : "is-fallback")
    .text(hasArah ? "Arah Planning Tersedia" : "Default Sumbu Poligon");
}

function renderProduksiJalanSegmentList() {
  const $list = $("#prod-jalan-segment-list").empty();
  const segments = prodJalanState.segments || [];

  if (!prodJalanState.idOthers) {
    $list.html('<div class="text-muted small">Pilih jalan Planning terlebih dahulu.</div>');
    return;
  }

  if (!segments.length) {
    $list.html('<div class="alert alert-light border mb-0 py-75 small text-muted">Belum ada segmen progres. Gunakan slider Titik A &rarr; B di bawah untuk menambahkan segmen pertama.</div>');
    return;
  }

  segments.forEach((seg) => {
    const segId = Number(seg.id || 0);
    const prog = Math.max(0, Math.min(100, Math.round(Number(seg.progres) || 0)));
    const cls = getSegmentProgressClass(prog);
    const color = getSegmentProgressColor(prog);
    const isEditing = Number(prodJalanState.editingSegmentId || 0) === segId;
    const nama = seg.nama_segmen || ("Segmen " + seg.titik_awal + "% - " + seg.titik_akhir + "%");
    const job = seg.jenis_pekerjaan || "Basecourse";

    const metaParts = [];
    if (seg.produksi_luas) metaParts.push("Luas: " + escapeProdJalanHtml(seg.produksi_luas));
    if (seg.keterangan) metaParts.push(escapeProdJalanHtml(seg.keterangan));

    const $item = $('<div class="prod-jalan-segment-item"></div>')
      .addClass(cls)
      .toggleClass("is-editing", isEditing);

    $item.html(
      '<div class="d-flex flex-wrap justify-content-between align-items-start" style="gap:.5rem;">' +
        '<div class="flex-grow-1">' +
          '<div class="d-flex flex-wrap align-items-center mb-25" style="gap:.35rem;">' +
            '<strong class="text-dark">' + escapeProdJalanHtml(nama) + '</strong>' +
            '<span class="prod-seg-range-pill">' + Number(seg.titik_awal) + '% &rarr; ' + Number(seg.titik_akhir) + '%</span>' +
            '<span class="prod-seg-job-pill">' + escapeProdJalanHtml(job) + '</span>' +
          '</div>' +
          '<div class="d-flex align-items-center" style="gap:.6rem;">' +
            '<div class="prod-seg-item-progress flex-grow-1">' +
              '<div style="width:' + prog + '%;height:100%;background:' + color + ';"></div>' +
            '</div>' +
            '<span class="font-weight-bold small" style="color:' + color + ';min-width:38px;text-align:right;">' + prog + '%</span>' +
          '</div>' +
          (metaParts.length ? '<div class="text-muted small mt-25">' + metaParts.join(" &bull; ") + '</div>' : '') +
        '</div>' +
        '<div class="d-flex align-items-center" style="gap:.3rem;">' +
          '<button type="button" class="btn btn-sm btn-outline-primary btn-prod-edit-segment" data-id="' + segId + '" title="Edit segmen">' +
            '<i class="fas fa-edit"></i> Edit' +
          '</button>' +
          '<button type="button" class="btn btn-sm btn-outline-danger btn-prod-delete-segment" data-id="' + segId + '" title="Hapus segmen">' +
            '<i class="fas fa-trash"></i>' +
          '</button>' +
        '</div>' +
      '</div>',
    );

    $list.append($item);
  });
}

function resetProduksiSegmentForm() {
  prodJalanState.editingSegmentId = 0;
  $("#prod_seg_id").val("");
  $("#prod_seg_nama").val("");
  $("#slf_jenis").val("Basecourse");
  $("#prod_seg_progres").val(0);
  $(".r_seg_progres").text("0");
  $("#f_produksi_luas").val("");
  $("#f_produksi_keterangan").val("");
  prodJalanState.selectedFiles = [];
  syncProduksiJalanFilesInput();

  $("#prod-seg-form-title").html("Tambah Segmen Baru (Titik A &rarr; Titik B)");
  $("#btn-prod-cancel-edit-segment").addClass("d-none");

  clearProduksiSegmentRangeSelection();
  renderProduksiJalanSegmentList();
}

function editProduksiJalanSegment(idSegmen) {
  const seg = (prodJalanState.segments || []).find((s) => Number(s.id || 0) === Number(idSegmen));
  if (!seg) return;

  prodJalanState.editingSegmentId = Number(seg.id);
  $("#prod_seg_id").val(String(seg.id));
  $("#prod_seg_nama").val(seg.nama_segmen || "");
  $("#slf_jenis").val(seg.jenis_pekerjaan || "Basecourse");
  const prog = Math.max(0, Math.min(100, Math.round(Number(seg.progres) || 0)));
  $("#prod_seg_progres").val(prog);
  $(".r_seg_progres").text(String(prog));
  $("#f_produksi_luas").val(seg.produksi_luas || "");
  $("#f_produksi_keterangan").val(seg.keterangan || "");
  prodJalanState.selectedFiles = [];
  syncProduksiJalanFilesInput();

  $("#prod-seg-form-title").text("Edit Segmen: " + (seg.nama_segmen || ("Segmen " + seg.titik_awal + "% - " + seg.titik_akhir + "%")));
  $("#btn-prod-cancel-edit-segment").removeClass("d-none");

  setProduksiSegmentRangeValues(seg.titik_awal, seg.titik_akhir);
  renderProduksiJalanSegmentList();

  const $body = $("#modal_fothersproduksi .modal-body");
  const $wrap = $("#prod-jalan-segment-form-wrap");
  if ($body.length && $wrap.length) {
    $body.animate({ scrollTop: Math.max(0, $body.scrollTop() + $wrap.position().top - 12) }, 220);
  }
}

function renderProduksiJalanHistoryFromState() {
  const $target = $("#produksi_jalan_history");
  if (!$target.length) return;

  const filterSegId = String($("#prod-jalan-history-filter").val() || "");
  const items = (prodJalanState.history || []).filter((item) => {
    if (!filterSegId) return true;
    return String(item.id_segmen || "") === filterSegId;
  });

  if (!items.length) {
    $target.html('<div class="text-muted small">Belum ada riwayat progres untuk pilihan ini.</div>');
    return;
  }

  let html = '<div class="produksi-jalan-timeline">';
  items.forEach((item) => {
    const hasRange = item.titik_awal !== null && item.titik_awal !== undefined
      && item.titik_akhir !== null && item.titik_akhir !== undefined;
    const rangeHtml = hasRange
      ? '<span class="prod-seg-range-pill mr-50">' + Number(item.titik_awal) + '% &ndash; ' + Number(item.titik_akhir) + '%</span>'
      : '';
    const jobHtml = item.jenis_pekerjaan
      ? '<span class="prod-seg-job-pill mr-50">' + escapeProdJalanHtml(item.jenis_pekerjaan) + '</span>'
      : '';

    let photos = "";
    (item.foto_urls || []).forEach((url) => {
      const safeUrl = escapeProdJalanHtml(url);
      photos +=
        '<a href="' + safeUrl + '" target="_blank" rel="noopener" class="mr-50 mb-50 d-inline-block">' +
          '<img src="' + safeUrl + '" class="img-thumbnail produksi-jalan-timeline-photo" alt="Foto progres jalan" />' +
        '</a>';
    });

    const dateStr = typeof format_datetime === "function" ? format_datetime(item.created_at) : (item.created_at || "-");

    html +=
      '<div class="produksi-jalan-timeline-item">' +
        '<div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:.4rem;">' +
          '<div class="produksi-jalan-timeline-title d-flex flex-wrap align-items-center">' +
            rangeHtml + jobHtml + '<span>Progres ' + escapeProdJalanHtml(item.progres ?? 0) + '%</span>' +
          '</div>' +
          '<div class="produksi-jalan-timeline-meta">' + escapeProdJalanHtml(dateStr) + '</div>' +
        '</div>' +
        '<div class="produksi-jalan-timeline-meta mb-50">Oleh: ' + escapeProdJalanHtml(item.username || "-") +
          (item.produksi_luas ? (' &bull; Luas: ' + escapeProdJalanHtml(item.produksi_luas)) : '') +
        '</div>' +
        '<div class="small">' + escapeProdJalanHtml(item.keterangan || "-") + '</div>' +
        (photos ? '<div class="mt-75">' + photos + '</div>' : '') +
      '</div>';
  });
  html += '</div>';

  $target.html(html);
}

function syncProduksiJalanHistoryFilterOptions() {
  const $filter = $("#prod-jalan-history-filter");
  if (!$filter.length) return;
  const currentVal = $filter.val() || "";
  $filter.empty().append('<option value="">Semua Segmen</option>');

  const seen = {};
  (prodJalanState.segments || []).forEach((seg) => {
    const id = String(seg.id || "");
    if (!id || seen[id]) return;
    seen[id] = true;
    const label = (seg.nama_segmen || "Segmen") + " (" + seg.titik_awal + "%–" + seg.titik_akhir + "%)";
    $filter.append($("<option>").val(id).text(label));
  });
  (prodJalanState.history || []).forEach((item) => {
    const id = String(item.id_segmen || "");
    if (!id || seen[id]) return;
    seen[id] = true;
    const hasRange = item.titik_awal !== null && item.titik_awal !== undefined;
    const label = "Segmen #" + id + (hasRange ? (" (" + item.titik_awal + "%–" + item.titik_akhir + "%)") : "");
    $filter.append($("<option>").val(id).text(label));
  });

  if (currentVal && seen[currentVal]) {
    $filter.val(currentVal);
  }
}

function applyProduksiJalanPayload(payload) {
  const data = payload || {};
  const jalan = data.jalan || {};
  const segments = Array.isArray(data.segments) ? data.segments : (Array.isArray(jalan.segments) ? jalan.segments : []);
  const history = Array.isArray(data.history) ? data.history : [];

  prodJalanState.idOthers = Number(jalan.id || prodJalanState.idOthers || 0);
  prodJalanState.jalanDetail = jalan;
  prodJalanState.segments = segments;
  prodJalanState.history = history;

  $("#modal_fothersproduksi .id_kavling").val(prodJalanState.idOthers > 0 ? String(prodJalanState.idOthers) : "");
  $("#fother_points").val(jalan.points || "");

  $("#prod-jalan-picker-empty").addClass("d-none");
  $("#prod-jalan-summary-box").removeClass("d-none");
  $("#prod-jalan-segments-card, #prod-jalan-segment-form-wrap").removeClass("d-none");

  renderProduksiJalanSummary(jalan);
  syncProduksiJalanHistoryFilterOptions();
  renderProduksiJalanHistoryFromState();
  resetProduksiSegmentForm();
}

function loadProduksiJalanSegments(idOthers) {
  const cleanId = Number(idOthers) || 0;
  if (cleanId <= 0) {
    prodJalanState.idOthers = 0;
    prodJalanState.jalanDetail = null;
    prodJalanState.segments = [];
    prodJalanState.history = [];
    $("#prod-jalan-picker-empty").removeClass("d-none");
    $("#prod-jalan-summary-box").addClass("d-none");
    $("#prod-jalan-segments-card, #prod-jalan-segment-form-wrap").addClass("d-none");
    $("#produksi_jalan_history").empty();
    clearProduksiSegmentRangeSelection();
    return;
  }

  prodJalanState.idOthers = cleanId;
  $("#prod-jalan-segment-list").html('<div class="text-muted small py-50"><i class="fa fa-spinner fa-spin mr-50"></i>Memuat segmen jalan...</div>');

  $.ajax({
    url: base_url + "api/produksi/jalan/" + cleanId + "/segments",
    type: "GET",
    dataType: "json",
    success: function (r) {
      if (r && r.token) csrfHash = r.token;
      if (r && r.success && r.data) {
        applyProduksiJalanPayload(r.data);
      } else {
        Swal.fire({
          icon: "error",
          title: (r && r.messages) || "Gagal memuat data segmen jalan",
          showConfirmButton: false,
          timer: 1800,
        });
      }
    },
    error: function (xhr) {
      const res = xhr && xhr.responseJSON ? xhr.responseJSON : null;
      if (res && res.token) csrfHash = res.token;
      Swal.fire({
        icon: "error",
        title: (res && res.messages) || "Terjadi kesalahan saat memuat segmen jalan",
        showConfirmButton: false,
        timer: 1800,
      });
    },
  });
}

function loadProduksiJalanList(preselectId) {
  const proyekId = getProduksiProyekId();
  const $select = $("#prod-jalan-select");
  if (!$select.length) return;

  if ($select.hasClass("select2-hidden-accessible")) {
    $select.select2("destroy");
  }
  $select.empty().append('<option value="">-- Memuat daftar jalan Planning --</option>');

  $.ajax({
    url: base_url + "api/produksi/jalan/list",
    type: "GET",
    data: { id_proyek: proyekId },
    dataType: "json",
    success: function (r) {
      if (r && r.token) csrfHash = r.token;
      const items = (r && r.data && Array.isArray(r.data.items)) ? r.data.items : [];
      prodJalanState.jalanList = items;

      $select.empty().append('<option value="">-- Pilih Jalan Planning --</option>');
      items.forEach((item) => {
        const label =
          (item.nama_cluster ? item.nama_cluster + " \u2014 " : "") +
          (item.nama_jalan || ("Jalan #" + item.id)) +
          " (" + (Math.round(Number(item.progres) || 0)) + "%)";
        $select.append($("<option>").val(String(item.id)).text(label));
      });

      $select.select2({
        placeholder: "Pilih Jalan Planning...",
        allowClear: true,
        width: "100%",
        dropdownParent: $("#modal_fothersproduksi"),
      });

      const targetId = Number(preselectId || 0);
      if (targetId > 0) {
        $select.val(String(targetId)).trigger("change.select2");
      } else if (items.length === 1) {
        $select.val(String(items[0].id)).trigger("change.select2");
        loadProduksiJalanSegments(items[0].id);
        if (typeof window.focusSiteplanRoadForDrawer === "function") {
          window.focusSiteplanRoadForDrawer(items[0].id, { assumeDrawerOpen: true });
        }
      } else {
        loadProduksiJalanSegments(0);
      }
    },
    error: function (xhr) {
      const res = xhr && xhr.responseJSON ? xhr.responseJSON : null;
      if (res && res.token) csrfHash = res.token;
      $select.empty().append('<option value="">Gagal memuat daftar jalan</option>');
    },
  });
}

function deleteProduksiJalanSegment(idSegmen) {
  const cleanId = Number(idSegmen) || 0;
  if (cleanId <= 0) return;

  Swal.fire({
    icon: "warning",
    title: "Hapus Segmen Jalan?",
    text: "Segmen yang dihapus tidak akan dihitung lagi dalam progres total jalan.",
    showCancelButton: true,
    confirmButtonText: "Ya, Hapus",
    cancelButtonText: "Batal",
    confirmButtonColor: "#dc2626",
  }).then(function (result) {
    if (!result.value && !result.isConfirmed) return;

    $.ajax({
      url: base_url + "api/produksi/jalan/segment/delete",
      type: "POST",
      data: {
        [csrfName]: csrfHash,
        id_segmen: cleanId,
      },
      dataType: "json",
      success: function (r) {
        if (r && r.token) csrfHash = r.token;
        if (r && r.success) {
          Swal.fire({
            icon: "success",
            title: r.messages || "Segmen berhasil dihapus",
            showConfirmButton: false,
            timer: 1400,
          });
          loadProduksiJalanSegments(prodJalanState.idOthers);
          if (typeof load_kavling === "function") {
            load_kavling();
          }
          if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.refreshIfOpen === "function") {
            window.SiteplanQuickDetail.refreshIfOpen();
          }
        } else {
          Swal.fire({
            icon: "error",
            title: (r && r.messages) || "Gagal menghapus segmen",
            showConfirmButton: false,
            timer: 1800,
          });
        }
      },
      error: function (xhr) {
        const res = xhr && xhr.responseJSON ? xhr.responseJSON : null;
        if (res && res.token) csrfHash = res.token;
        Swal.fire({
          icon: "error",
          title: (res && res.messages) || "Terjadi kesalahan saat menghapus segmen",
          showConfirmButton: false,
          timer: 1800,
        });
      },
    });
  });
}

function configureFotherProduksiModalMode(mode) {
  prodJalanState.mode = mode === "jalan" ? "jalan" : "other";
  const isJalan = prodJalanState.mode === "jalan";

  $("#modal_fothersproduksi_title").text(isJalan ? "Progress Jalan Produksi" : "Data Fasilitas Produksi");
  $("#modal_fothersproduksi .produksi-jalan-only").toggleClass("d-none", !isJalan);
  $("#modal_fothersproduksi .produksi-nonjalan-only").toggleClass("d-none", isJalan);
  $("#prod-jalan-progress-tab").tab("show");

  if (!isJalan) {
    if (typeof window.stopProduksiSegmentPick === "function") {
      window.stopProduksiSegmentPick(true);
    }
    $("#btn-prod-cancel-edit-segment").addClass("d-none");
    if (typeof window.clearProduksiJalanSegmentPreview === "function") {
      window.clearProduksiJalanSegmentPreview();
    }
  }
  updateSaveFotherProduksiButtonState();
}

window.open_jalan_produksi_picker = function () {
  if (typeof window.stopProduksiSegmentPick === "function") {
    window.stopProduksiSegmentPick(true);
  }
  $("#fm-fotherproduksi")[0].reset();
  prodJalanState.selectedFiles = [];
  syncProduksiJalanFilesInput();
  prodJalanState.idOthers = 0;
  prodJalanState.editingSegmentId = 0;

  configureFotherProduksiModalMode("jalan");
  loadProduksiJalanSegments(0);
  loadProduksiJalanList(0);

  openFotherProduksiDrawer();
};

function save_fotherproduksi() {
  if (prodJalanState.mode === "jalan") {
    if (typeof window.stopProduksiSegmentPick === "function") {
      window.stopProduksiSegmentPick(true);
    }
    if (!prodJalanState.idOthers) {
      return Swal.fire({ icon: "warning", title: "Pilih jalan Planning terlebih dahulu", timer: 1600, showConfirmButton: false });
    }
    if (!prodJalanState.hasRangeSelection) {
      return Swal.fire({
        icon: "warning",
        title: "Rentang Segmen Belum Dipilih",
        text: "Silakan tentukan Titik Awal (A) dan Titik Akhir (B) melalui kanvas, slider, atau input persentase terlebih dahulu.",
        timer: 2200,
        showConfirmButton: false,
      });
    }
    if (!prodJalanState.isRangeValid || prodJalanState.hasOverlap) {
      return Swal.fire({ icon: "error", title: "Rentang segmen tidak valid atau bertabrakan", timer: 1800, showConfirmButton: false });
    }

    const formData = new FormData();
    formData.append(csrfName, csrfHash);
    formData.append("id_others", String(prodJalanState.idOthers));
    if (prodJalanState.editingSegmentId > 0) {
      formData.append("id_segmen", String(prodJalanState.editingSegmentId));
    }
    formData.append("nama_segmen", $("#prod_seg_nama").val() || "");
    formData.append("titik_awal", $("#prod_seg_titik_awal").val() || "0");
    formData.append("titik_akhir", $("#prod_seg_titik_akhir").val() || "100");
    formData.append("progres", $("#prod_seg_progres").val() || "0");
    formData.append("jenis_pekerjaan", $("#slf_jenis").val() || "Basecourse");
    formData.append("produksi_luas", $("#f_produksi_luas").val() || "");
    formData.append("keterangan", $("#f_produksi_keterangan").val() || "");
    (prodJalanState.selectedFiles || []).forEach((file) => {
      formData.append("produksi_jalan_foto[]", file);
    });

    $.ajax({
      url: base_url + "api/produksi/jalan/segment/save",
      type: "POST",
      data: formData,
      processData: false,
      contentType: false,
      dataType: "json",
      xhr: function () {
        const xhr = new window.XMLHttpRequest();
        xhr.upload.addEventListener("progress", function (evt) {
          if (evt.lengthComputable) {
            updateProduksiUploadProgress(Math.round((evt.loaded / evt.total) * 100));
          }
        }, false);
        return xhr;
      },
      beforeSend: function () {
        $("#save_fotherproduksi-btn").prop("disabled", true).html('Menyimpan <i class="fa fa-spinner fa-spin"></i>');
        updateProduksiUploadProgress(0);
        showProduksiUploadProgress("Menyimpan Progres Segmen Jalan");
      },
      success: function (r) {
        if (r && r.token) csrfHash = r.token;
        if (r && r.success) {
          Swal.fire({
            icon: "success",
            title: r.messages || "Segmen progres jalan berhasil disimpan",
            showConfirmButton: false,
            timer: 1400,
          });
          if (r.data) {
            applyProduksiJalanPayload(r.data);
          } else {
            loadProduksiJalanSegments(prodJalanState.idOthers);
          }
          if (typeof load_kavling === "function") {
            load_kavling();
          }
          if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.refreshIfOpen === "function") {
            window.SiteplanQuickDetail.refreshIfOpen();
          }
        } else {
          Swal.fire({
            icon: "error",
            title: (r && r.messages) || "Gagal menyimpan segmen jalan",
            showConfirmButton: false,
            timer: 1800,
          });
        }
        updateSaveFotherProduksiButtonState();
      },
      error: function (xhr) {
        const res = xhr && xhr.responseJSON ? xhr.responseJSON : null;
        if (res && res.token) csrfHash = res.token;
        let errText = (res && res.messages) ? res.messages : "Terjadi kesalahan saat menyimpan segmen jalan";
        if (res && res.errors && typeof res.errors === "object") {
          const firstKey = Object.keys(res.errors)[0];
          if (firstKey && res.errors[firstKey]) {
            errText = res.errors[firstKey];
          }
        }
        Swal.fire({
          icon: "error",
          title: "Gagal Menyimpan",
          text: errText,
          showConfirmButton: false,
          timer: 2200,
        });
        updateSaveFotherProduksiButtonState();
      },
    });
    return;
  }

  let form = $("#fm-fotherproduksi")[0],
    formData = new FormData(form);
  formData.append(csrfName, csrfHash);

  $.ajax({
    url: base_url + "api/produksi/edit_others",
    type: "POST",
    data: formData,
    processData: false,
    contentType: false,
    dataType: "json",
    beforeSend: function () {
      $("#save_fotherproduksi-btn").prop("disabled", true).html('Menyimpan <i class="fa fa-spinner fa-spin"></i>');
    },
    success: function (r) {
      if (r && r.token) csrfHash = r.token;

      if (r && r.success === true) {
        Swal.fire({
          icon: "success",
          title: r.messages,
          showConfirmButton: false,
          timer: 1500,
        });

        $("#modal_fothersproduksi").modal("hide");
        if (typeof hapus_seleksi === "function") hapus_seleksi();
        if (typeof load_kavling === "function") load_kavling();
      } else {
        Swal.fire({
          icon: "error",
          title: (r && r.messages) || "Gagal menyimpan data",
          showConfirmButton: false,
          timer: 1500,
        });
      }
      updateSaveFotherProduksiButtonState();
    },
    error: function (xhr) {
      const res = xhr && xhr.responseJSON ? xhr.responseJSON : null;
      if (res && res.token) csrfHash = res.token;
      Swal.fire({
        icon: "error",
        title: (res && res.messages) || "Terjadi kesalahan saat menginput data",
        showConfirmButton: false,
        timer: 1500,
      });
      updateSaveFotherProduksiButtonState();
    },
  });
}

$(document).off("click.prodOthersModal").on("click.prodOthersModal", "#save_fotherproduksi-btn", function (e) {
  e.preventDefault();
});

$(document).ready(function () {
  $("#prod-jalan-select").on("change", function () {
    if (typeof window.stopProduksiSegmentPick === "function") {
      window.stopProduksiSegmentPick(true);
    }
    const selectedId = Number($(this).val() || 0);
    loadProduksiJalanSegments(selectedId);
    if (selectedId > 0 && typeof window.focusSiteplanRoadForDrawer === "function") {
      window.focusSiteplanRoadForDrawer(selectedId, { assumeDrawerOpen: true });
    }
  });

  $("#btn-prod-new-segment, #btn-prod-cancel-edit-segment").on("click", function () {
    if (typeof window.stopProduksiSegmentPick === "function") {
      window.stopProduksiSegmentPick(true);
    }
    resetProduksiSegmentForm();
  });

  $(document).on("click", ".btn-prod-edit-segment", function () {
    if (typeof window.stopProduksiSegmentPick === "function") {
      window.stopProduksiSegmentPick(true);
    }
    editProduksiJalanSegment(Number($(this).data("id") || 0));
  });

  $(document).on("click", ".btn-prod-delete-segment", function () {
    deleteProduksiJalanSegment(Number($(this).data("id") || 0));
  });

  $("#prod_seg_progres").on("input change", function () {
    $(".r_seg_progres").text($(this).val());
  });

  $("#prod_seg_titik_awal, #prod_seg_titik_akhir").on("input change", function () {
    const rawA = String($("#prod_seg_titik_awal").val() || "").trim();
    const rawB = String($("#prod_seg_titik_akhir").val() || "").trim();
    if (rawA === "" || rawB === "") {
      prodJalanState.hasRangeSelection = false;
      prodJalanState.isRangeValid = false;
      prodJalanState.hasOverlap = false;
      $("#prod-seg-active-range-label").text("Belum dipilih");
      $("#prod-seg-range-slider").addClass("is-unselected");
      $("#prod-seg-overlap-alert").addClass("d-none").empty();
      renderProduksiJalanOccupiedTrack(null, null);
      updateSaveFotherProduksiButtonState();
      if (typeof window.clearProduksiJalanSegmentPreview === "function") {
        window.clearProduksiJalanSegmentPreview();
      }
      return;
    }

    const a = Number(rawA);
    const b = Number(rawB);
    if (Number.isFinite(a) && Number.isFinite(b)) {
      const clampedA = Math.max(0, Math.min(100, Math.round(a)));
      const clampedB = Math.max(0, Math.min(100, Math.round(b)));
      prodJalanState.hasRangeSelection = true;
      $("#prod-seg-range-slider").removeClass("is-unselected");
      const slider = ensureProduksiSegmentRangeSlider();
      if (slider && clampedA < clampedB) {
        prodJalanState.syncingSlider = true;
        try {
          slider.set([clampedA, clampedB]);
        } finally {
          prodJalanState.syncingSlider = false;
        }
      }
      onProduksiSegmentRangeChange(clampedA, clampedB);
    }
  });

  $("#prod-jalan-history-filter").on("change", function () {
    renderProduksiJalanHistoryFromState();
  });

  const $dropzone = $("#prod-jalan-dropzone");
  $("#produksi_jalan_foto").on("change", function () {
    const incoming = Array.from(this.files || []);
    if (incoming.length) {
      prodJalanState.selectedFiles = (prodJalanState.selectedFiles || []).concat(incoming);
      syncProduksiJalanFilesInput();
    }
  });

  $dropzone.on("dragenter dragover", function (e) {
    e.preventDefault();
    e.stopPropagation();
    $dropzone.addClass("is-dragging");
  });
  $dropzone.on("dragleave drop", function (e) {
    e.preventDefault();
    e.stopPropagation();
    $dropzone.removeClass("is-dragging");
    if (e.type === "drop" && e.originalEvent && e.originalEvent.dataTransfer) {
      const dropped = Array.from(e.originalEvent.dataTransfer.files || []).filter((f) => f.type && f.type.startsWith("image/"));
      if (dropped.length) {
        prodJalanState.selectedFiles = (prodJalanState.selectedFiles || []).concat(dropped);
        syncProduksiJalanFilesInput();
      }
    }
  });

  $("#btn-prod-pick-canvas").on("click", function () {
    if (typeof window.isProduksiSegmentPickActive === "function" && window.isProduksiSegmentPickActive()) {
      window.cancelProduksiSegmentPick(false);
      return;
    }
    if (!prodJalanState.idOthers) {
      Swal.fire({
        icon: "info",
        title: "Pilih Jalan Planning terlebih dahulu",
        text: "Silakan pilih jalan pada daftar atau klik poligon jalan di kanvas.",
        timer: 1800,
        showConfirmButton: false,
      });
      return;
    }
    if (typeof window.startProduksiSegmentPick === "function") {
      window.startProduksiSegmentPick(prodJalanState.idOthers);
      return;
    }
    $("#prod-seg-pick-hint").text("Mode pilih di kanvas belum aktif. Gunakan slider atau input persentase untuk sementara.");
  });

  $("#modal_fothersproduksi")
    .on("show.bs.modal", function () {
      window.setTimeout(syncFotherProduksiBodyState, 0);
    })
    .on("shown.bs.modal", function () {
      syncFotherProduksiBodyState();
      if (prodSegPickState.active) {
        updateProduksiSegmentCanvasBar();
      }
    })
    .on("hidden.bs.modal", function () {
      syncFotherProduksiBodyState();
      if (prodSegPickState.hidingForMobilePick) {
        prodSegPickState.hidingForMobilePick = false;
        return;
      }
      if (typeof window.stopProduksiSegmentPick === "function") {
        window.stopProduksiSegmentPick(true);
      }
      if (typeof window.clearProduksiJalanSegmentPreview === "function") {
        window.clearProduksiJalanSegmentPreview();
      }
    });
});

function open_fotherproduksi(sh) {
  if (typeof window.stopProduksiSegmentPick === "function") {
    window.stopProduksiSegmentPick(true);
  }
  $("#fm-fotherproduksi")[0].reset();
  prodJalanState.selectedFiles = [];
  syncProduksiJalanFilesInput();
  $("#produksi_jalan_history").empty();

  const idOthers = Number(String(sh && sh.id ? sh.id : "").replace(/^others/, "")) || 0;
  const tipe = sh && sh.data && sh.data.tipe ? String(sh.data.tipe).toLowerCase() : "";

  if (tipe === "jalan") {
    configureFotherProduksiModalMode("jalan");
    loadProduksiJalanList(idOthers);
    loadProduksiJalanSegments(idOthers);
    openFotherProduksiDrawer();
    if (idOthers > 0 && typeof window.focusSiteplanRoadForDrawer === "function") {
      window.focusSiteplanRoadForDrawer(idOthers, { assumeDrawerOpen: true });
    }
    return;
  }

  configureFotherProduksiModalMode("other");
  prodJalanState.idOthers = idOthers;
  $("#f_progres_jalan").val(0);
  $("#modal_fothersproduksi .t_luas_legal, #modal_fothersproduksi .t_luas_planning").html("-");

  $.ajax({
    url: base_url + "siteplan/get_others",
    type: "post",
    data: {
      [csrfName]: csrfHash,
      id_kavling: idOthers,
      history_limit: 5,
      history_offset: 0,
    },
    dataType: "json",
    success: function (r) {
      if (r && r.token) csrfHash = r.token;

      if (r && r.data && r.data[0]) {
        const d = r.data[0];
        const progres = d.progres ? d.progres : 0;
        $("#modal_fothersproduksi .id_kavling").val(d.id);
        $("#fother_points").val(d.points || "");

        if (d.planning_luas) {
          $("#modal_fothersproduksi .t_luas_planning").html(
            escapeProdJalanHtml(d.planning_luas) +
              " m&sup2; (" + escapeProdJalanHtml(d.planning_edit || "-") + ": " +
              format_datetime(d.planning_updated_at) + ")",
          );
        }
        if (d.legal_luas) {
          $("#modal_fothersproduksi .t_luas_legal").html(
            escapeProdJalanHtml(d.legal_luas) +
              " m&sup2; (" + escapeProdJalanHtml(d.legal_edit || "-") + ": " +
              format_datetime(d.legal_updated_at) + ")",
          );
        }

        $("#f_produksi_luas").val(d.produksi_luas || "");
        $("#f_produksi_keterangan").val(d.produksi_keterangan || "");
        $("#f_progres_jalan").val(progres);
      }
    },
    error: function (xhr) {
      const res = xhr && xhr.responseJSON ? xhr.responseJSON : null;
      if (res && res.token) csrfHash = res.token;
      Swal.fire({
        icon: "error",
        title: "Terjadi kesalahan saat memuat data",
        showConfirmButton: false,
        timer: 1500,
      });
    },
  });

  const proyekName = (typeof dt_proyek === "object" && dt_proyek && dt_proyek.nama_proyek) ? dt_proyek.nama_proyek : "";
  $("#label_fothernonjalan_produksi").html(
    (proyekName ? "<strong>" + escapeProdJalanHtml(proyekName) + "</strong><br/>" : "") +
      "<span class='capitalize'>" + escapeProdJalanHtml(tipe || "Area") + "</span>: " +
      escapeProdJalanHtml((sh && sh.data && (sh.data.nama_jalan || sh.data.nama)) || "-"),
  );
  openFotherProduksiDrawer();
}

function open_fproduksi(sh, role, id_kavling) {
  $(".tgl_bangun")
    .prop("disabled", false)
    .each(function () {
      if (this._flatpickr && this._flatpickr.altInput) {
        this._flatpickr.altInput.disabled = false;
      }
    });

  $("#fm-prod-progress-tab").click();
  resetProduksiHistoryTimeline();
  ((st_0 = 0),
    (st_25 = 0),
    (st_50 = 0),
    (st_75 = 0),
    (st_100 = 0),
    (st_saluran = 0),
    (st_air = 0),
    (st_jalan = 0),
    (bp = 0),
    (lpa = 0),
    (tot = 0));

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
    $("#list_" + cat).html("");
    $("#label_" + cat).html("Upload file/Foto");
  });
  window.produksiUploadFileStore = {};
  $(".produksi-photo-input").val("");

  $(".af .cbp").prop("disabled", true);

  $("#t_progres_bangunan").html("0");
  $("#fm-produksi")[0].reset();
  $("#produksi_keterangan").val("");
  $("#prod-catatan-baru").val("");
  resetProduksiCatatanSection(id_kavling);
  $("#last_update_checklist_prod").html("Terakhir diupdate oleh: -, pada: -");

  $(".id_kavling").val(id_kavling);
  $("#id_produksi").val(sh.data.id_produksi);
  $("#produksi-mobile-link").attr(
    "href",
    base_url + "siteplan/produksi-mobile?id_kavling=" + encodeURIComponent(id_kavling),
  );
  loadProduksiHistory(id_kavling, false);
  loadProduksiCatatanHistory(id_kavling, 1);

  $("#download_gambar_kerja").off("click").on("click", function () {
    simpanBtn(
      "#download_gambar_kerja",
      true,
      'Mengunduh <i class="fa fa-spinner fa-spin"></i>',
      "Unduh Gambar Kerja",
    );
    download(sh.data2.id_gambar_kerja, () => {
      simpanBtn(
        "#download_gambar_kerja",
        false,
        'Mengunduh <i class="fa fa-spinner fa-spin"></i>',
        "Unduh Gambar Kerja",
      );
    });
  });

  $.ajax({
    url: base_url + "api/produksi/get_data_by_id",
    type: "post",
    data: {
      [csrfName]: csrfHash,
      id_produksi: sh.data.id_produksi,
      id_kavling: id_kavling,
    },
    dataType: "json",
    success: function (r) {
      csrfHash = r.token;
      let cl = r.cl,
        pb = 0;
      if (r) {
        if (r.progres_bangunan) {
          $("#progres_bangunan").val(r.progres_bangunan);
          $("#t_progres_bangunan").html(r.progres_bangunan);
        }

        changeVal("#air_jenis", r.air_jenis);
        changeVal("#listrik_jenis", r.listrik_jenis);

        changeVal("#listrik_pln", r.listrik_pln);
        changeVal("#listrik_disediakan_no", r.listrik_disediakan_no);
        changeVal("#listrik_disediakan_tanggal", r.listrik_disediakan_tanggal);
        changeVal("#air_deskripsi_unit", r.air_deskripsi_unit);
        changeVal("#air_pdam_no", r.air_pdam_no);
        // changeVal("#lpa_tanggal", r.lpa_tanggal);

        setDatePicker(r.lpa_tanggal, "#lpa_tanggal");

        setDatePicker(r.tanggal_pembangunan, "#tanggal_pembangunan");
        setDatePicker(
          r.tanggal_rencana_selesai_pembangunan,
          "#tanggal_rencana_selesai_pembangunan",
        );
        setDatePicker(
          r.tanggal_selesai_pembangunan,
          "#tanggal_selesai_pembangunan",
        );

        $("#tanggal_pembangunan_old").val(r.tanggal_pembangunan);
        $("#tanggal_rencana_selesai_pembangunan_old").val(
          r.tanggal_rencana_selesai_pembangunan,
        );
        $("#tanggal_selesai_pembangunan_old").val(
          r.tanggal_selesai_pembangunan,
        );

        $("#lu-tanggal_pembangunan").html(
          `Diinput pada:
            ${r.tanggal_pembangunan_pada ? format_datetime(r.tanggal_pembangunan_pada) : "-"},
            oleh: ${r.tanggal_pembangunan_oleh ? r.tanggal_pembangunan_oleh_u : "-"}`,
        );
        $("#lu-tanggal_rencana_selesai_pembangunan").html(
          `Diubah pada:
            ${r.tanggal_pembangunan_diubah_pada ? format_datetime(r.tanggal_pembangunan_diubah_pada) : "-"},
            oleh: ${r.tanggal_pembangunan_diubah_oleh ? r.tanggal_pembangunan_diubah_oleh_u : "-"}`,
        );
        $("#lu-tanggal_selesai_pembangunan").html(
          `Diinput pada:
            ${r.tanggal_selesai_pembangunan_diubah_pada ? format_datetime(r.tanggal_selesai_pembangunan_diubah_pada) : "-"},
            oleh: ${r.tanggal_selesai_pembangunan_diubah_oleh ? r.tanggal_selesai_pembangunan_diubah_oleh_u : "-"}`,
        );

        changeVal("#tanggal_pembangunan_oleh", r.tanggal_pembangunan_oleh);
        changeVal(
          "#tanggal_pembangunan_diubah_oleh",
          r.tanggal_pembangunan_diubah_oleh,
        );
        changeVal(
          "#tanggal_selesai_pembangunan_oleh",
          r.tanggal_selesai_pembangunan_oleh,
        );
        changeVal(
          "#tanggal_selesai_pembangunan_diubah_oleh",
          r.tanggal_selesai_pembangunan_diubah_oleh,
        );

        setDatePicker(r.tanggal_pembangunan_pada, "#tanggal_pembangunan_pada");
        setDatePicker(
          r.tanggal_pembangunan_diubah_pada,
          "#tanggal_pembangunan_diubah_pada",
        );
        setDatePicker(
          r.tanggal_selesai_pembangunan_pada,
          "#tanggal_selesai_pembangunan_pada",
        );
        setDatePicker(
          r.tanggal_selesai_pembangunan_diubah_pada,
          "#tanggal_selesai_pembangunan_diubah_pada",
        );

        changeVal("#sumurbor_keterangan", r.sumurbor_keterangan);
        setDatePicker(r.sumurbor_tanggal, "#sumurbor_tanggal");
        $("#last_update-sumurbor").html(
          `Diubah pada: ${r.sumurbor_updated ? format_datetime(r.sumurbor_updated) : "-"},
                    oleh: ${r.sumurbor_oleh_u ? r.sumurbor_oleh_u : "-"}`,
        );

        const fields = [
          { id: "st_0", value: r.st_0 },
          { id: "st_25", value: r.st_25 },
          { id: "st_50", value: r.st_50 },
          { id: "st_75", value: r.st_75 },
          { id: "st_100", value: r.st_100 },
          { id: "st_saluran", value: r.st_saluran },
          { id: "st_air", value: r.st_air },
          { id: "st_jalan", value: r.st_jalan },
          { id: "bp", value: r.bp },
          { id: "lpa", value: r.lpa },
          { id: "slo", value: r.slo },
          { id: "sumurbor", value: r.sumurbor },
        ];

        fields.forEach((field) => {
          $("#" + field.id)
            .prop("checked", field.value == 1)
            .change();
        });

        if (cl && cl.length > 0) {
          let lates_date = cl[0].produksi_cek_tgl;
          cl.forEach((val) => {
            ["t", "f", "v"].forEach((type) => {
              if (val["hasil_cek_" + type] == 1) {
                $("#hasil_cek_" + type + "\\[" + val.id_subitem + "\\]").prop(
                  "checked",
                  true,
                );
              }
            });

            $("#keterangan_cek_produksi\\[" + val.id_subitem + "\\]").val(
              val.keterangan_cek_produksi,
            );

            if (lates_date < val.produksi_cek_tgl)
              lates_date = val.produksi_cek_tgl;
          });
          $("#last_update_checklist_prod").html(
            "Terakhir diupdate oleh: " +
              cl[0].username +
              ", pada: " +
              format_date(lates_date),
          );
        }

        $("#produksi_keterangan").val(r.keterangan || "");
        if ($("#prod-latest-note-box").data("has-loaded-catatan") !== true && r.keterangan) {
          renderProduksiLatestNoteFallback(r.keterangan);
        }

        showFoto(r.files);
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
  $(".label_alamat").html(
    dt_proyek.nama_proyek +
      "<br/>" +
      sh.data.nama_jalan +
      ", No." +
      sh.data.no_kavling +
      "<br/>" +
      sh.data2.no_tipe_rumah +
      " (" +
      sh.data2.tipe_rumah +
      ")<br/>",
  );
  const modalRole = role || 7;
  $("#modal_divisi" + modalRole).modal({
    backdrop: "static",
    keyboard: false,
  });
}

function download(e, callback = null) {
  (async () => {
    const response = await fetch(base_url + "api/produksi/get_gambarkerja", {
      method: "POST",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        [csrfName]: csrfHash,
        id_gambar_kerja: e,
        pass: "password",
      }),
    });

    if (!response.ok) {
      throw new Error("Gagal mengunduh file");
    }

    const data = await response.json();
    const url = data.lokasi;
    const a = document.createElement("a");
    let sh = editdtt[0].data2;

    a.href = url;
    const date = new Date();
    const filename = `${sh.no_tipe_rumah}: diunduh pada: ${date.toISOString().split("T")[0]} - ${date.getHours()}:${date.getMinutes()}}.pdf`;
    a.download = filename;
    a.click();
    callback();
  })().catch((error) => {
    swal("error", "Gagal mengunduh file");
    callback();
  });
}

$("#fm-slf-id_kavling").select2({
  placeholder: "Pilih Kavling",
  allowClear: true,
  ajax: {
    url: base_url + "api/produksi/getKavling",
    dataType: "json",
    delay: 250,
    method: "post",
    data: function (params) {
      return {
        [csrfName]: csrfHash,
        search: params.term,
        id_proyek: dt_proyek.id_proyek,
      };
    },
    processResults: function (r) {
      csrfHash = r.token;

      let results = [];
      $.each(r.data, function (i, v) {
        results.push({
          id: v.id_kavling,
          text: `${v.nama_jalan} No ${v.no_kavling}: ${v.nama_konsumen ? v.nama_konsumen : "-"}`,
        });
      });

      return {
        results: results,
      };
    },
    cache: true,
  },
});

function simpan_slf() {
  // Validate required fields
  let requiredFields = $("#fm-pr_slf").find("[required]");
  let isValid = true;

  requiredFields.each(function () {
    if ($(this).val() === "") {
      isValid = false;
      $(this).addClass("is-invalid");
    } else {
      $(this).removeClass("is-invalid");
    }
  });

  if ($("#fm-slf-id_kavling").val().length == 0) {
    isValid = false;
    $(this).addClass("is-invalid");
  } else {
    isValid = true;
    $(this).removeClass("is-invalid");
  }

  if (!isValid) {
    swal("Error", "Mohon lengkapi semua field yang wajib diisi", "error");
    return;
  }

  // If all required fields are filled, proceed with form submission
  let formData = new FormData($("#fm-pr_slf")[0]);

  formData.append(csrfName, csrfHash);
  formData.append("id_proyek", dt_proyek.id_proyek);

  $.ajax({
    url: base_url + "api/produksi/saveSLF",
    type: "POST",
    data: formData,
    processData: false,
    contentType: false,
    success: function (response) {
      if (response.success === true) {
        swal("success", "Berhasil", "Data SLF berhasil disimpan");
        // Optionally, refresh the SLF list or perform other actions
        form_slf_reset();
        // Refresh the SLF list
        getlistSLF();

        // Reset and focus on the SLF tab
        $("#fm-slf-id_kavling").val(null).trigger("change");
        $('a[href="#fm-pr_list_slf"]').tab("show");
      } else {
        swal("error", "terjadi kesalahan", "Gagal menyimpan data SLF");
      }
    },
    error: function () {
      swal(
        "error",
        "Terjadi kesalahan",
        "Terjadi kesalahan saat menyimpan data",
      );
    },
  });
}

function getlistSLF() {
  $.ajax({
    url: base_url + "api/produksi/getSlf",
    type: "GET",
    data: { id_proyek: dt_proyek.id_proyek },
    success: function (response) {
      if (response.data && response.data.length > 0) {
        let tableContent = "";
        $.each(response.data, function (i, v) {
          tableContent += `
                                  <tr>
                                      <td>${i + 1}</td>
                                      <td>${v.no_slf}</td>
                                      <td>${v.kavling}</td>
                                      <td>
                                          <div class="form-group">
                                               <a href="${base_url}api/produksi/getSLFPDF/${v.id}" class="btn btn-outline-primary waves-effect btn-sm" target="_blank"><i class="fa fa-eye"></i></a>
                                              <a href=javascript:void(0) onclick="editSLF(${v.id})" class="btn btn-outline-warning waves-effect btn-sm"><i class="fa fa-edit"></i></a>
                                              <a href=javascript:void(0) onclick="hapusSLF(${v.id})" class="btn btn-outline-danger waves-effect btn-sm"><i class="fa fa-trash"></i></a>
                                          </div>
                                         </td>
                                      <td>${v.username + "<br>" + format_datetime(v.created_at)}</td>
                                  </tr>
                              `;
        });
        $("#tb-pr_lsit_slf-here").html(tableContent);
      } else {
        $("#tb-pr_lsit_slf-here").html(
          "<tr><td colspan='5' style='text-align: center'>Tidak ada data</td></tr>",
        );
      }
    },
    error: function () {
      swal("Error", "Gagal memuat data SLF", "error");
    },
  });
}

function hapusSLF(id) {
  Swal.fire({
    title: "Apakah Anda yakin?",
    text: "Data SLF akan dihapus secara permanen!",
    icon: "warning",
    showCancelButton: true,
    onfirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Ya, hapus!",
    dangerMode: true,
  }).then((willDelete) => {
    if (willDelete.isConfirmed) {
      $.ajax({
        url: base_url + "api/produksi/hapusSLF",
        type: "POST",
        data: { id: id, [csrfName]: csrfHash },
        success: function (response) {
          if (response.success === true) {
            swal("Berhasil!", "Data SLF telah dihapus.", "success");
            getlistSLF(); // Refresh the SLF list
          } else {
            swal("Error", "Gagal menghapus data SLF", "error");
          }
        },
        error: function () {
          swal("Error", "Terjadi kesalahan saat menghapus data SLF", "error");
        },
      });
    }
  });
}

function form_slf_reset() {
  $("#fm-pr_slf")[0].reset();
  $("#tb-pr_lsit_slf-here").html(
    "<tr><td colspan='5' style='text-align: center'>Tidak ada data</td></tr>",
  );

  $("#fm-slf-id_kavling").val(null).trigger("change");

  $("#fm-slf-kelurahan").val(dt_proyek.kelurahan);
  $("#fm-slf-kecamatan").val(dt_proyek.kecamatan);
  $("#fm-slf-kota").val(dt_proyek.kota);
  $("#fm-slf-provinsi").val(dt_proyek.provinsi);
  $("#fm-slf-alamat_proyek").val(dt_proyek.alamat_proyek);
  $("#fm-slf-nama_perusahaan").val(dt_proyek.nama_pt);
  $("#fm-slf-nama_bangunan").val(dt_proyek.nama_proyek);
}

function buat_slf() {
  let sh = editdtt;
  let dvl = "";
  form_slf_reset();
  getlistSLF();

  $(".label_alamat").html(dt_proyek.nama_proyek);
  $("#modal-pr_slf").modal({
    backdrop: "static",
    keyboard: false,
  });
}
$("#bp-untuk_pembayaran").select2({
  placeholder: "Pilih Item Pembayaran",
  allowClear: true,
  dropdownParent: $("#modal-bayar_produksi-prod"),
  ajax: {
    url: base_url + "api/produksi/getBayarProduksiListItem",
    dataType: "json",
    delay: 250,
    method: "post",
    data: function (params) {
      return {
        [csrfName]: csrfHash,
        search: params.term,
      };
    },
    processResults: function (r) {
      csrfHash = r.token;

      let results = [];
      $.each(r.list_item, function (_k, v) {
        results.push({
          id: v.id,
          text: v.item,
        });
      });

      return {
        results: results,
      };
    },
    cache: false,
  },
});

function hapus_bayar_produksi(id) {
  Swal.fire({
    title: "Hapus Data?",
    text: "",
    type: "warning",
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Ya!",
    confirmButtonClass: "btn btn-primary",
    cancelButtonClass: "btn btn-danger ml-1",
    buttonsStyling: !1,
  }).then(function (t) {
    if (t.value) {
      let sbtn = ".bp-del-btn";
      $.ajax({
        url: base_url + "api/produksi/deleteBayarProduksi",
        type: "post",
        data: {
          [csrfName]: csrfHash,
          id: id,
        },
        dataType: "json",
        beforeSend: function () {
          simpanBtn(sbtn, true, '<i class="fa fa-spinner fa-spin"></i>');
        },
        success: function (r) {
          csrfHash = r.token;
          if (r.success === true) {
            swal("success", r.messages);
            simpanBtn(sbtn, false, "", '<i class="fa fa-trash"></i>');
            load_kavling();
            isi_pembayaran(r.id_kavling);
          } else {
            swal("error", "Terjadi kesalahan", r.messages);
            simpanBtn(sbtn, false, "", '<i class="fa fa-trash"></i>');
          }
        },
        error: function () {
          Swal.fire({
            icon: "error",
            title: "terjadi kesalahan",
            showConfirmButton: false,
          });
          simpanBtn(sbtn, false, "", '<i class="fa fa-trash"></i>');
        },
      });
    }
  });
}

function isi_pembayaran(id_kav = null) {
  if (!editdtt[0] && !id_kav) {
    return swal("error", "Tidak ada kavling yang dipilih");
  }

  var sh = editdtt[0],
    id_kavling = id_kav ?? sh.id.substr(3);

  $("#fm-bayar_produksi-prod")[0].reset();
  $("#bp-untuk_pembayaran").val(null).trigger("change");
  $("#bayar-produksi-table tbody").html("");

  $.ajax({
    url: base_url + "api/produksi/getBayarProduksi",
    type: "post",
    data: {
      [csrfName]: csrfHash,
      id_kavling: id_kavling,
    },
    dataType: "json",
    beforeSend: function () {
      $("#loading").removeClass("hidden");
    },
    success: function (r) {
      $("#loading").addClass("hidden");
      csrfHash = r.token;
      let d = r.riwayat_bayar || [];

      if (d.length === 0) {
        $("#bayar-produksi-table tbody").html(
          "<tr><td colspan='5' class='text-center'>Data tidak ditemukan</td></tr>",
        );
      } else {
        $.each(d, function (_index, val) {
          let btn = `<button type="button" class="btn btn-danger btn-sm bp-del-btn" onclick="hapus_bayar_produksi(${val.id})"><i class="fa fa-trash"></i></button>`;
          let row = `
        <tr>
            <td>${btn}</td>
            <td>${val.item}</td>
            <td>${format_date(val.tanggal_bayar) ?? "-"}</td>
            <td>${num_format(val.nominal) ?? "0"}</td>
            <td>${val.keterangan ?? "-"}</td>
        </tr>`;
          $("#bayar-produksi-table tbody").append(row);
        });
      }

      $("#bayar_produksi-id_kavling").val(id_kavling);

      let nama_proyek = dt_proyek?.nama_proyek ?? sh.data.nama_proyek;
      let label_alamat = setLabelAlamat(
        nama_proyek,
        sh.data.nama_jalan,
        sh.data.no_kavling,
        sh.data2.no_tipe_rumah,
        sh.data2.tipe_rumah,
      );
      $("#modal-bayar_produksi-prod .label_alamat").html(label_alamat);

      if (r.konsumen) {
        $("#fm-bp-label_konsumen").html(r.konsumen.nama_konsumen ?? "-");
        $("#fm-bp-label_tgl").html(format_date(r.konsumen.booking_tgl) ?? "-");
        $("#fm-bp-label_bookingfee").html(num_format(r.konsumen.harga_jual) ?? "0");
      }

      initModalListener("#modal-bayar_produksi-prod");
      $("#modal-bayar_produksi-prod").modal({
        backdrop: "static",
        keyboard: false,
      });
    },
    error: function () {
      $("#loading").addClass("hidden");
      Swal.fire({
        icon: "error",
        title: "terjadi kesalahan",
        showConfirmButton: false,
      });
    },
  });
}

function save_bayar_produksi() {
  if ($("#bp-untuk_pembayaran").val() == null) {
    return swal("error", "Item pembayaran harus diisi");
  }
  if ($("#bp-tanggal_bayar").val() == "") {
    return swal("error", "Tanggal pembayaran harus diisi");
  }
  if ($("#bp-nominal").val() == "" || $("#bp-nominal").val() <= 0) {
    return swal("error", "Nominal pembayaran harus diisi");
  }

  Swal.fire({
    title: "Simpan Data?",
    text: "",
    type: "warning",
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Ya!",
    confirmButtonClass: "btn btn-primary",
    cancelButtonClass: "btn btn-danger ml-1",
    buttonsStyling: !1,
  }).then(function (t) {
    if (t.value) {
      let sbtn = "#add-form-btn-bayar_produksi";
      $.ajax({
        url: base_url + "api/produksi/saveBayarProduksi",
        type: "post",
        data:
          $("#fm-bayar_produksi-prod").serialize() +
          "&" +
          csrfName +
          "=" +
          csrfHash,
        dataType: "json",
        beforeSend: function () {
          simpanBtn(sbtn, true);
        },
        success: function (r) {
          csrfHash = r.token;
          if (r.success === true) {
            swal("success", r.messages);
            simpanBtn(sbtn, false);
            load_kavling();
            isi_pembayaran(r.id_kavling);
          } else {
            swal("error", "Terjadi kesalahan", r.messages);
            simpanBtn(sbtn, false);
          }
        },
        error: function () {
          Swal.fire({
            icon: "error",
            title: "terjadi kesalahan",
            showConfirmButton: false,
          });
          simpanBtn(sbtn, false);
        },
      });
    }
  });
}

/******************************** Catatan Kavling Produksi (Single & Batch) ******************************************/
let prodCatatanHistorySeq = 0;
let prodCatatanCurrentKavlingId = 0;
let prodCatatanCurrentPage = 1;
const PROD_CATATAN_PER_PAGE = 10;
const prodBatchSelectedMap = new Map();
let prodBatchSelect2Initialized = false;

function prodUpdateCsrfToken(token) {
  if (!token) return;
  if (typeof csrfHash !== "undefined") {
    csrfHash = token;
  }
  if (typeof csrfName !== "undefined" && csrfName) {
    $('input[name="' + csrfName + '"]').val(token);
  }
}

function getProduksiProyekId() {
  if (typeof dt_proyek === "object" && dt_proyek && dt_proyek.id_proyek) {
    return Number(dt_proyek.id_proyek) || 0;
  }
  if (typeof activeProyekId === "function") {
    return Number(activeProyekId()) || 0;
  }
  if (window.SIGAPP && window.SIGAPP.activeProyekId) {
    return Number(window.SIGAPP.activeProyekId) || 0;
  }
  return 0;
}

function resetProduksiCatatanSection(idKavling) {
  prodCatatanCurrentKavlingId = Number(idKavling || 0);
  prodCatatanCurrentPage = 1;
  prodCatatanHistorySeq++;

  $("#prod-latest-note-box")
    .data("has-loaded-catatan", false)
    .addClass("is-empty")
    .html("Belum ada catatan produksi.");
  $("#prod-catatan-history-total").text("0");
  $("#prod-catatan-history-list").html('<div class="text-muted small">Memuat riwayat catatan...</div>');
  $("#prod-catatan-history-pagination").prop("hidden", true);
}

function renderProduksiLatestNoteFallback(rawKeterangan) {
  const text = String(rawKeterangan || "").trim();
  const $box = $("#prod-latest-note-box");
  if (!$box.length) return;
  if (!text) {
    $box.addClass("is-empty").html("Belum ada catatan produksi.");
    return;
  }
  $box.removeClass("is-empty").html(
    '<div class="prod-catatan-latest-head">' +
      '<span class="prod-catatan-latest-label">Catatan Terakhir Produksi</span>' +
    "</div>" +
    '<div class="prod-catatan-latest-text">' + escapeProduksiHistoryValue(text) + "</div>"
  );
}

function renderProduksiLatestNoteFromApi(latestNote) {
  const $box = $("#prod-latest-note-box");
  if (!$box.length) return;
  $box.data("has-loaded-catatan", true);

  if (!latestNote || typeof latestNote !== "object" || !String(latestNote.catatan || "").trim()) {
    const fallbackText = $.trim($("#produksi_keterangan").val() || "");
    if (fallbackText) {
      renderProduksiLatestNoteFallback(fallbackText);
      return;
    }
    $box.addClass("is-empty").html("Belum ada catatan produksi.");
    return;
  }

  const timeText = latestNote.created_at_formatted || (typeof format_datetime === "function" && latestNote.created_at ? format_datetime(latestNote.created_at) : (latestNote.created_at || "-"));
  const authorText = latestNote.author_name || latestNote.author_username || "-";
  const batchBadge = latestNote.batch_uuid
    ? '<span class="scn-batch-badge"><i class="fas fa-layer-group"></i> Batch</span>'
    : "";

  $box.removeClass("is-empty").html(
    '<div class="prod-catatan-latest-head">' +
      '<span class="prod-catatan-latest-label">Catatan Terakhir Produksi</span>' +
      '<div class="d-flex align-items-center" style="gap:.3rem;">' +
        batchBadge +
        '<span class="prod-catatan-history-time">' + escapeProduksiHistoryValue(timeText) + "</span>" +
      "</div>" +
    "</div>" +
    '<div class="prod-catatan-latest-text">' + escapeProduksiHistoryValue(latestNote.catatan) + "</div>" +
    '<div class="prod-catatan-latest-meta">Oleh: <strong>' + escapeProduksiHistoryValue(authorText) + "</strong></div>"
  );
}

function loadProduksiCatatanHistory(idKavling, page) {
  const targetId = Number(idKavling || prodCatatanCurrentKavlingId || 0);
  if (!targetId) return;

  const targetPage = Math.max(1, Number(page || 1));
  const seq = ++prodCatatanHistorySeq;
  prodCatatanCurrentKavlingId = targetId;
  prodCatatanCurrentPage = targetPage;

  const $list = $("#prod-catatan-history-list");
  const $pagination = $("#prod-catatan-history-pagination");
  $list.html('<div class="text-muted small"><i class="fa fa-spinner fa-spin mr-25"></i>Memuat riwayat catatan...</div>');
  $pagination.prop("hidden", true);

  $.ajax({
    url: base_url + "api/catatan-kavling/" + encodeURIComponent(targetId) + "?departemen=produksi&page=" + encodeURIComponent(targetPage) + "&per_page=" + PROD_CATATAN_PER_PAGE,
    type: "GET",
    dataType: "json",
    success: function (res) {
      if (seq !== prodCatatanHistorySeq || Number(prodCatatanCurrentKavlingId) !== targetId) {
        return;
      }
      if (res && res.token) prodUpdateCsrfToken(res.token);
      const data = (res && res.data) ? res.data : {};
      const latestMap = data.latest_notes && typeof data.latest_notes === "object" ? data.latest_notes : {};
      renderProduksiLatestNoteFromApi(latestMap.produksi || null);
      renderProduksiCatatanHistoryList(data);
    },
    error: function () {
      if (seq !== prodCatatanHistorySeq || Number(prodCatatanCurrentKavlingId) !== targetId) {
        return;
      }
      $list.html('<div class="text-danger small">Gagal memuat riwayat catatan produksi.</div>');
    },
  });
}

function renderProduksiCatatanHistoryList(data) {
  const $list = $("#prod-catatan-history-list");
  const $total = $("#prod-catatan-history-total");
  const $pagination = $("#prod-catatan-history-pagination");
  const $pageInfo = $("#prod-catatan-history-page-info");
  const $prevBtn = $("#prod-catatan-history-prev");
  const $nextBtn = $("#prod-catatan-history-next");

  const items = Array.isArray(data.items) ? data.items : [];
  const meta = data.meta || {};
  const page = Math.max(1, Number(meta.page || 1));
  const total = Math.max(0, Number(meta.total || 0));
  const totalPages = Math.max(0, Number(meta.total_pages || 0));

  prodCatatanCurrentPage = page;
  $total.text(String(total));

  if (items.length === 0) {
    $list.html('<div class="text-muted small">Belum ada riwayat catatan produksi.</div>');
    $pagination.prop("hidden", true);
    return;
  }

  const html = items.map(function (item) {
    const timeText = item.created_at_formatted || (typeof format_datetime === "function" && item.created_at ? format_datetime(item.created_at) : (item.created_at || "-"));
    const authorText = item.author_name || item.author_username || "-";
    const batchBadge = item.batch_uuid
      ? '<span class="scn-batch-badge"><i class="fas fa-layer-group"></i> Batch</span>'
      : "";

    return (
      '<div class="prod-catatan-history-item">' +
        '<div class="prod-catatan-history-head">' +
          '<div>' + batchBadge + "</div>" +
          '<span class="prod-catatan-history-time">' + escapeProduksiHistoryValue(timeText) + "</span>" +
        "</div>" +
        '<div class="prod-catatan-history-text">' + escapeProduksiHistoryValue(item.catatan || "") + "</div>" +
        '<div class="prod-catatan-history-author">Oleh: <strong>' + escapeProduksiHistoryValue(authorText) + "</strong></div>" +
      "</div>"
    );
  }).join("");

  $list.html(html);

  if (totalPages > 1) {
    $pageInfo.text("Hal " + page + " / " + totalPages);
    $prevBtn.prop("disabled", page <= 1);
    $nextBtn.prop("disabled", page >= totalPages);
    $pagination.prop("hidden", false);
  } else {
    $pagination.prop("hidden", true);
  }
}

function submitSingleProduksiCatatan() {
  const idKavling = Number($(".id_kavling").val() || prodCatatanCurrentKavlingId || 0);
  const catatan = $.trim($("#prod-catatan-baru").val() || "");

  if (!idKavling) {
    return swal("error", "Kavling tidak ditemukan");
  }
  if (!catatan) {
    $("#prod-catatan-baru").focus();
    return Swal.fire({
      icon: "warning",
      title: "Catatan masih kosong",
      text: "Tulis catatan produksi terlebih dahulu sebelum menambahkan.",
      timer: 1600,
      showConfirmButton: false,
    });
  }

  const $btn = $("#btn-prod-append-catatan");
  $btn.prop("disabled", true).html('<i class="fa fa-spinner fa-spin mr-25"></i>Menyimpan...');

  const payload = {
    departemen: "produksi",
    id_kavling: [idKavling],
    catatan: catatan,
    konteks: "progress",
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
    success: function (res) {
      if (res && res.token) prodUpdateCsrfToken(res.token);
      $("#prod-catatan-baru").val("");
      $("#produksi_keterangan").val(catatan);
      loadProduksiCatatanHistory(idKavling, 1);
      loadProduksiHistory(idKavling, false);
      if (typeof load_kavling === "function") {
        load_kavling();
      }
      Swal.fire({
        icon: "success",
        title: (res && res.messages) || "Catatan produksi ditambahkan",
        timer: 1400,
        showConfirmButton: false,
      });
    },
    error: function (xhr) {
      const resp = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
      if (resp.token) prodUpdateCsrfToken(resp.token);
      Swal.fire({
        icon: "error",
        title: "Gagal menyimpan catatan",
        text: resp.messages || "Terjadi kesalahan saat menyimpan catatan produksi.",
      });
    },
    complete: function () {
      $btn.prop("disabled", false).html('<i class="fas fa-plus mr-25"></i>Tambah Catatan');
    },
  });
}

function normalizeBatchKavlingEntry(item) {
  if (!item) return null;
  if (item.data && item.id) {
    const d = item.data || {};
    const idKav = Number(d.id_kavling || String(item.id).replace(/^kav/i, "")) || 0;
    if (!idKav) return null;
    const label = (d.nama_jalan ? d.nama_jalan + " " : "") + "No. " + (d.no_kavling || idKav)
      + (d.nama_konsumen ? " (" + d.nama_konsumen + ")" : "");
    return { id_kavling: idKav, label: label };
  }
  const idKav = Number(item.id_kavling || item.id || 0);
  if (!idKav) return null;
  const label = item.label || item.text || (
    (item.nama_jalan ? item.nama_jalan + " " : "") + "No. " + (item.no_kavling || idKav)
    + (item.nama_konsumen ? " (" + item.nama_konsumen + ")" : "")
  );
  return { id_kavling: idKav, label: label };
}

function renderProdBatchChips() {
  const $wrap = $("#prod-batch-selected-chips");
  const $count = $("#prod-batch-selected-count");
  const items = Array.from(prodBatchSelectedMap.values());

  $count.html('<i class="fas fa-th-large"></i> ' + items.length + " Kavling Dipilih");

  if (items.length === 0) {
    $wrap.html('<span class="text-muted small">Belum ada kavling dipilih. Pilih dari siteplan atau cari melalui kolom di bawah.</span>');
    return;
  }

  $wrap.html(items.map(function (it) {
    return (
      '<span class="prod-batch-chip">' +
        "<span>" + escapeProduksiHistoryValue(it.label) + "</span>" +
        '<button type="button" class="prod-batch-chip-remove" data-id-kavling="' + escapeProduksiHistoryValue(it.id_kavling) + '" title="Hapus dari daftar" aria-label="Hapus kavling">&times;</button>' +
      "</span>"
    );
  }).join(""));
}

function syncProdBatchSelect2FromMap() {
  const $sel = $("#prod-batch-kavling-select");
  if (!$sel.length) return;

  const selectedIds = [];
  prodBatchSelectedMap.forEach(function (entry, id) {
    const key = String(id);
    selectedIds.push(key);
    if ($sel.find('option[value="' + key + '"]').length === 0) {
      $sel.append(new Option(entry.label, key, true, true));
    }
  });
  $sel.val(selectedIds).trigger("change.select2");
}

function ensureProdBatchSelect2() {
  const $sel = $("#prod-batch-kavling-select");
  if (!$sel.length || prodBatchSelect2Initialized || typeof $.fn.select2 !== "function") return;
  prodBatchSelect2Initialized = true;

  $sel.select2({
    placeholder: "Cari jalan, nomor kavling, atau konsumen...",
    width: "100%",
    dropdownParent: $("#modal_produksi_catatan_batch"),
    ajax: {
      url: base_url + "api/produksi/getKavling",
      dataType: "json",
      delay: 250,
      method: "post",
      data: function (params) {
        const reqData = {
          search: params.term || "",
          id_proyek: getProduksiProyekId(),
        };
        if (typeof csrfName !== "undefined" && csrfName && typeof csrfHash !== "undefined") {
          reqData[csrfName] = csrfHash;
        }
        return reqData;
      },
      processResults: function (response) {
        if (response && response.token) prodUpdateCsrfToken(response.token);
        const rows = Array.isArray(response && response.data) ? response.data : [];
        return {
          results: rows.map(function (item) {
            const entry = normalizeBatchKavlingEntry(item);
            return {
              id: String(entry.id_kavling),
              text: entry.label,
              raw: entry,
            };
          }),
        };
      },
      cache: true,
    },
  }).on("select2:select", function (e) {
    const data = e.params && e.params.data ? e.params.data : null;
    if (data && data.id) {
      const idNum = Number(data.id);
      if (idNum > 0) {
        prodBatchSelectedMap.set(idNum, { id_kavling: idNum, label: data.text || ("Kavling #" + idNum) });
        renderProdBatchChips();
      }
    }
  }).on("select2:unselect", function (e) {
    const data = e.params && e.params.data ? e.params.data : null;
    if (data && data.id) {
      prodBatchSelectedMap.delete(Number(data.id));
      renderProdBatchChips();
    }
  });
}

window.open_catatan_produksi_batch = function (preselectedItems) {
  const $modal = $("#modal_produksi_catatan_batch");
  if (!$modal.length) {
    return swal("error", "Modal catatan multi-kavling tidak tersedia");
  }

  prodBatchSelectedMap.clear();
  const sourceList = Array.isArray(preselectedItems)
    ? preselectedItems
    : (typeof editdtt !== "undefined" && Array.isArray(editdtt) ? editdtt : []);

  sourceList.forEach(function (item) {
    const entry = normalizeBatchKavlingEntry(item);
    if (entry && entry.id_kavling > 0) {
      prodBatchSelectedMap.set(entry.id_kavling, entry);
    }
  });

  ensureProdBatchSelect2();
  $("#prod-batch-catatan-input").val("");
  renderProdBatchChips();
  syncProdBatchSelect2FromMap();

  $modal.modal({
    backdrop: "static",
    keyboard: false,
  });
};

function submitProdCatatanBatch() {
  const ids = Array.from(prodBatchSelectedMap.keys());
  const catatan = $.trim($("#prod-batch-catatan-input").val() || "");

  if (ids.length === 0) {
    return Swal.fire({
      icon: "warning",
      title: "Belum ada kavling dipilih",
      text: "Pilih minimal 1 kavling terlebih dahulu.",
    });
  }
  if (!catatan) {
    $("#prod-batch-catatan-input").focus();
    return Swal.fire({
      icon: "warning",
      title: "Catatan masih kosong",
      text: "Silakan isi catatan produksi sebelum menyimpan.",
    });
  }

  const $btn = $("#btn-submit-prod-catatan-batch");
  $btn.prop("disabled", true).html('<i class="fa fa-spinner fa-spin mr-50"></i>Menyimpan...');

  const payload = {
    departemen: "produksi",
    id_kavling: ids,
    catatan: catatan,
    konteks: "progress",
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
    success: function (res) {
      if (res && res.token) prodUpdateCsrfToken(res.token);
      const count = (res && res.data && res.data.count) ? res.data.count : ids.length;
      const isBatch = Boolean(res && res.data && res.data.batch_uuid);

      if (typeof load_kavling === "function") {
        load_kavling();
      }
      if (typeof hapus_seleksi === "function") {
        hapus_seleksi();
      }

      Swal.fire({
        icon: "success",
        title: "Catatan Produksi Tersimpan",
        html: "Berhasil mencatat ke <strong>" + escapeProduksiHistoryValue(count) + "</strong> kavling"
          + (isBatch ? ' <span class="badge badge-light-primary ml-25">Batch</span>' : "") + ".",
        timer: 1800,
        showConfirmButton: false,
      }).then(function () {
        $("#modal_produksi_catatan_batch").modal("hide");
      });
    },
    error: function (xhr) {
      const resp = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
      if (resp.token) prodUpdateCsrfToken(resp.token);
      Swal.fire({
        icon: "error",
        title: "Gagal Menyimpan Catatan",
        text: resp.messages || "Terjadi kesalahan saat menyimpan catatan multi-kavling.",
      });
    },
    complete: function () {
      $btn.prop("disabled", false).html('<i class="fas fa-save mr-50"></i>Simpan Catatan ke Semua Kavling');
    },
  });
}

$(document)
  .off("click.prodCatatanAppend", "#btn-prod-append-catatan")
  .on("click.prodCatatanAppend", "#btn-prod-append-catatan", submitSingleProduksiCatatan);

$(document)
  .off("click.prodCatatanPrev", "#prod-catatan-history-prev")
  .on("click.prodCatatanPrev", "#prod-catatan-history-prev", function () {
    if (prodCatatanCurrentPage > 1) {
      loadProduksiCatatanHistory(prodCatatanCurrentKavlingId, prodCatatanCurrentPage - 1);
    }
  });

$(document)
  .off("click.prodCatatanNext", "#prod-catatan-history-next")
  .on("click.prodCatatanNext", "#prod-catatan-history-next", function () {
    loadProduksiCatatanHistory(prodCatatanCurrentKavlingId, prodCatatanCurrentPage + 1);
  });

$(document)
  .off("click.prodOpenBatchFromModal", "#btn-prod-open-catatan-batch")
  .on("click.prodOpenBatchFromModal", "#btn-prod-open-catatan-batch", function () {
    const idKav = Number($(".id_kavling").val() || prodCatatanCurrentKavlingId || 0);
    const labelRaw = $.trim($("#label_alamat7").text() || "").replace(/\s+/g, " ");
    const seed = idKav > 0 ? [{ id_kavling: idKav, label: labelRaw || ("Kavling #" + idKav) }] : [];
    $("#modal_divisi7").one("hidden.bs.modal", function () {
      open_catatan_produksi_batch(seed);
    }).modal("hide");
  });

$(document)
  .off("click.prodBatchRemoveChip", "#prod-batch-selected-chips .prod-batch-chip-remove")
  .on("click.prodBatchRemoveChip", "#prod-batch-selected-chips .prod-batch-chip-remove", function () {
    const idKav = Number($(this).data("id-kavling") || 0);
    if (idKav > 0) {
      prodBatchSelectedMap.delete(idKav);
      renderProdBatchChips();
      syncProdBatchSelect2FromMap();
    }
  });

$(document)
  .off("submit.prodBatchSubmit", "#fm-produksi-catatan-batch")
  .on("submit.prodBatchSubmit", "#fm-produksi-catatan-batch", function (e) {
    e.preventDefault();
    submitProdCatatanBatch();
  });

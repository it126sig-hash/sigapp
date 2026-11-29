let hasilAkadTable = null;
let hasilAkadDetailCache = {};
let periodeTanggalPicker = null;
let batchPengajuanTable = null;
let batchPeriodePicker = null;

function hasilAkadSummaryMoney(value) {
  const nominal = parseFloat(value || 0);
  return "Rp " + num_format(Number.isFinite(nominal) ? nominal : 0);
}

function renderHasilAkadSummary(summary) {
  const data = summary || {};
  const jumlahKavling = parseInt(data.jumlah_kavling || 0, 10);

  $("#summary_jumlah_kavling").text(num_format(Number.isFinite(jumlahKavling) ? jumlahKavling : 0));
  $("#summary_total_harga_jual").text(hasilAkadSummaryMoney(data.total_harga_jual));
  $("#summary_total_acc_kpr").text(hasilAkadSummaryMoney(data.total_acc_kpr));
  $("#summary_total_pengajuan_outstanding").text(hasilAkadSummaryMoney(data.total_pengajuan_outstanding));
  $("#summary_total_sudah_cair").text(hasilAkadSummaryMoney(data.total_sudah_cair));
  $("#summary_total_sisa").text(hasilAkadSummaryMoney(data.total_sisa));
  $("#hasil_akad_summary").attr("aria-busy", "false");
}

function paChildEscape(value) {
  return $("<div>").text(value === null || value === undefined ? "" : value).html();
}

function paChildEscapeAttr(value) {
  return paChildEscape(value).replace(/"/g, "&quot;").replace(/'/g, "&#39;");
}

function paChildStatusBadge(status) {
  const map = {
    active: '<span class="badge badge-secondary">Aktif</span>',
    partial: '<span class="badge badge-warning">Partial</span>',
    paid: '<span class="badge badge-success">Paid</span>',
    void: '<span class="badge badge-light-danger">Void</span>',
  };
  return map[status] || status;
}

function formatHasilAkadItems(items) {
  if (!Array.isArray(items) || items.length === 0) {
    return '<div class="hasil-akad-child-empty">Belum ada item retensi/hasil akad.</div>';
  }

  const rows = items.map(function (item) {
    const label = item.jenis === "retensi"
      ? "Retensi - " + paChildEscape(item.nama_jaminan || "-")
      : "Termin #" + item.urutan_tenor;
    const locked = item.is_locked
      ? '<span class="badge badge-light-secondary">Sudah diajukan pencairan</span>'
      : '<span class="badge badge-light-primary">Belum Diajukan</span>';

    return `
      <tr>
        <td>${item.jenis === "retensi" ? "Retensi" : "Termin"}</td>
        <td>${label}</td>
        <td class="text-right">Rp ${num_format(parseFloat(item.nominal || 0))}</td>
        <td class="text-right">Rp ${num_format(parseFloat(item.sisa || 0))}</td>
        <td>${locked}</td>
      </tr>`;
  }).join("");

  return `
    <table class="table table-sm table-bordered hasil-akad-child-table mb-0">
      <thead>
        <tr>
          <th>Jenis</th>
          <th>Keterangan</th>
          <th class="text-right">Nominal</th>
          <th class="text-right">Sisa</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>${rows}</tbody>
    </table>`;
}

function formatHasilAkadPengajuan(pengajuan) {
  if (!Array.isArray(pengajuan) || pengajuan.length === 0) {
    return '<div class="hasil-akad-child-empty">Belum ada pengajuan pencairan.</div>';
  }

  const rows = pengajuan.map(function (row) {
    return `
      <tr>
        <td>${row.tanggal_pengajuan ? format_date(row.tanggal_pengajuan) : "-"}</td>
        <td class="text-right">Rp ${num_format(parseFloat(row.total_pengajuan || 0))}</td>
        <td class="text-right">Rp ${num_format(parseFloat(row.total_cair || 0))}</td>
        <td>${paChildStatusBadge(row.status)}</td>
      </tr>`;
  }).join("");

  return `
    <table class="table table-sm table-bordered hasil-akad-child-table mb-0">
      <thead>
        <tr>
          <th>Tgl Pengajuan</th>
          <th class="text-right">Total Pengajuan</th>
          <th class="text-right">Total Cair</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>${rows}</tbody>
    </table>`;
}

function formatHasilAkadChild(data) {
  return `
    <div class="hasil-akad-child-wrap">
      <div class="font-weight-bold mb-50">Item Retensi &amp; Termin</div>
      ${formatHasilAkadItems(data.items)}
      <div class="font-weight-bold mt-1 mb-50">Daftar Pengajuan</div>
      ${formatHasilAkadPengajuan(data.pengajuan)}
    </div>`;
}

function loadHasilAkadChild(row, rowData) {
  const idMkdt = rowData.id_mkdt;
  row.child('<div class="hasil-akad-child-wrap"><div class="hasil-akad-child-loading">Memuat detail...</div></div>').show();

  if (hasilAkadDetailCache[idMkdt]) {
    row.child(formatHasilAkadChild(hasilAkadDetailCache[idMkdt])).show();
    return;
  }

  $.ajax({
    url: base_url + "keuangan/hasil-akad/list/detail",
    type: "post",
    dataType: "json",
    data: {
      [csrfName]: csrfHash,
      id_mkdt: idMkdt,
    },
    success: function (r) {
      if (r.token) csrfHash = r.token;
      if (r.success === true) {
        hasilAkadDetailCache[idMkdt] = {
          items: r.items || [],
          pengajuan: r.pengajuan || [],
        };
        row.child(formatHasilAkadChild(hasilAkadDetailCache[idMkdt])).show();
      } else {
        row.child('<div class="hasil-akad-child-wrap"><div class="hasil-akad-child-error">' + paChildEscape(r.message || "Gagal memuat detail") + "</div></div>").show();
      }
    },
    error: function () {
      row.child('<div class="hasil-akad-child-wrap"><div class="hasil-akad-child-error">Terjadi kesalahan saat memuat detail.</div></div>').show();
    },
  });
}

$(function () {
  hasilAkadTable = $("#data_table_hasil_akad").DataTable({
    fnDrawCallback: function () {
      var api = this.api();
      setTimeout(function () {
        api.columns.adjust();
      }, 10);
    },
    scrollY: "50vh",
    scrollX: true,
    scrollCollapse: true,
    autoWidth: false,
    processing: true,
    serverSide: true,
    lengthChange: true,
    pageLength: 25,
    searching: true,
    ordering: true,
    paging: true,
    order: [
      [3, "asc"],
    ],
    columns: [
      {
        data: null,
        orderable: false,
        searchable: false,
        className: "text-center",
        defaultContent: '<button type="button" class="btn btn-outline-primary btn-sm hasil-akad-detail-toggle"><i class="fas fa-chevron-down"></i></button>',
      },
      {
        data: "no",
        orderable: false,
        searchable: false,
        className: "text-center",
      },
      {
        data: "Aksi",
        orderable: false,
        searchable: false,
        className: "text-center",
      },
      {
        data: "akad_tgl",
        name: "m.akad_tgl",
      },
      {
        data: "nama_konsumen",
        name: "c.nama_konsumen",
      },
      {
        data: "nama_jalan",
        name: "j.nama_jalan",
      },
      {
        data: "no_kavling",
        name: "k.no_kavling",
        className: "text-center",
      },
      {
        data: "tipe_rumah",
        orderable: false,
      },
      {
        data: "hargajual",
        orderable: false,
        searchable: false,
        className: "text-right",
      },
      {
        data: "harga_kpr_acc",
        orderable: false,
        searchable: false,
        className: "text-right",
      },
      {
        data: "pengajuan_outstanding",
        orderable: false,
        searchable: false,
        className: "text-right",
      },
      {
        data: "sudah_cair",
        orderable: false,
        searchable: false,
        className: "text-right",
      },
      {
        data: "sisa",
        orderable: false,
        searchable: false,
        className: "text-right font-weight-bold",
      },
    ],
    ajax: {
      url: base_url + "keuangan/hasil-akad/list/ambil-grouped",
      type: "POST",
      dataType: "json",
      data: function (data) {
        data[csrfName] = csrfHash;
        data.id_proyek = activeProyekId();
        data.id_cluster = $("#id_cluster").val();
        data.id_jalan = $("#id_jalan").val();
        data.status_cair = $("#status_cair").val();
        data.jenis_tanggal = $("#jenis_tanggal").val();
        data.periode_tanggal = $("#periode_tanggal").val();
      },
      dataSrc: function (r) {
        if (r.token) csrfHash = r.token;
        renderHasilAkadSummary(r.summary);
        return r.data;
      },
      async: "true",
    },
  });

  $("#data_table_hasil_akad")
    .on("preXhr.dt", function () {
      $("#hasil_akad_summary").attr("aria-busy", "true");
    })
    .on("error.dt", function () {
      renderHasilAkadSummary({});
    });

  $("#data_table_hasil_akad tbody").on("click", ".hasil-akad-detail-toggle", function () {
    const tr = $(this).closest("tr");
    const row = hasilAkadTable.row(tr);

    if (row.child.isShown()) {
      row.child.hide();
      tr.removeClass("shown");
      $(this).find("i").removeClass("fa-chevron-up").addClass("fa-chevron-down");
      return;
    }

    tr.addClass("shown");
    $(this).find("i").removeClass("fa-chevron-down").addClass("fa-chevron-up");
    loadHasilAkadChild(row, row.data());
  });

  $(".dataTables_filter input")
    .off()
    .on("change", function () {
      hasilAkadTable.search(this.value).draw();
    });

  if (activeProyekId()) {
    $("#id_cluster").prop("disabled", false);
    updateActiveFilterText();
    hasilAkadTable.draw();
  }

  $("#id_cluster").select2({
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
          id_proyek: activeProyekId(),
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

  $("#id_cluster").on("change", function () {
    $("#id_jalan").val(null).trigger("change");
    if (this.value) {
      $("#id_jalan").prop("disabled", false);
    } else {
      $("#id_jalan").prop("disabled", true);
    }
  });

  $("#id_jalan").select2({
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
          id_cluster: $("#id_cluster").val(),
          id_proyek: activeProyekId(),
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

  $("#modal-filter").on("shown.bs.modal", function () {
    if (!periodeTanggalPicker) {
      periodeTanggalPicker = $("#periode_tanggal").flatpickr({
        mode: "range",
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "d-m-Y",
        showMonths: 2,
        static: window.matchMedia("(max-width: 767.98px)").matches,
      });
    }
  });

  function updateActiveFilterText() {
    let activeFilters = [];

    let tgl = $("#periode_tanggal").val();
    let jenisTanggal = $("#jenis_tanggal").find("option:selected").text();
    if (tgl) activeFilters.push(jenisTanggal + ": " + tgl.replace(" to ", " s/d "));

    let cluster = $("#id_cluster").find("option:selected").text();
    if ($("#id_cluster").val() && cluster) activeFilters.push("Cluster: " + cluster);

    let jalan = $("#id_jalan").find("option:selected").text();
    if ($("#id_jalan").val() && jalan) activeFilters.push("Blok/Jalan: " + jalan);

    let status = $("#status_cair").find("option:selected").text();
    if ($("#status_cair").val() && status && status !== "Semua") activeFilters.push("Status Pencairan: " + status);

    if (activeFilters.length > 0) {
      $("#active_filter_text").text(activeFilters.join(" | "));
      $("#active_filter_container").show();
    } else {
      $("#active_filter_container").hide();
      $("#active_filter_text").text("");
    }
  }

  $(".btn-clear-filter").on("click", function () {
    if (periodeTanggalPicker) periodeTanggalPicker.clear();
    $("#jenis_tanggal").val("tanggal_akad");
    $("#id_cluster").val(null).trigger("change");
    $("#id_jalan").val(null).trigger("change");
    $("#status_cair").val("belum_cair");

    updateActiveFilterText();
    hasilAkadDetailCache = {};
    renderHasilAkadSummary({});
    hasilAkadTable.draw();
  });

  $("#btn_draw").on("click", function () {
    updateActiveFilterText();
    hasilAkadDetailCache = {};
    hasilAkadTable.draw();
  });

  $("#status_cair").on("change", function () {
    updateActiveFilterText();
    hasilAkadDetailCache = {};
    hasilAkadTable.draw();
  });

  /* =========================================================================
   * TAB SWITCHING & BATCH TABLE
   * ========================================================================= */
  function initBatchPengajuanTable() {
    if (batchPengajuanTable) {
      batchPengajuanTable.columns.adjust().draw();
      return;
    }

    if (!batchPeriodePicker && $("#batch_periode_tanggal").length) {
      batchPeriodePicker = $("#batch_periode_tanggal").flatpickr({
        mode: "range",
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "d-m-Y",
        showMonths: 2,
        static: window.matchMedia("(max-width: 767.98px)").matches,
        onClose: function () {
          if (batchPengajuanTable) batchPengajuanTable.ajax.reload();
        },
      });
    }

    batchPengajuanTable = $("#data_table_pengajuan_batch").DataTable({
      scrollY: "50vh",
      scrollX: true,
      scrollCollapse: true,
      autoWidth: false,
      processing: true,
      serverSide: true,
      lengthChange: true,
      pageLength: 25,
      searching: true,
      ordering: true,
      paging: true,
      order: [
        [1, "desc"],
      ],
      columns: [
        { data: "no", orderable: false, searchable: false, className: "text-center align-middle" },
        { data: "nomor_batch", name: "b.nomor_batch", className: "text-left align-middle" },
        { data: "jumlah_kavling", orderable: false, searchable: false, className: "text-left align-middle" },
        { data: "total_pengajuan", name: "b.total_pengajuan", className: "text-right align-middle" },
        { data: "total_cair", name: "b.total_cair", className: "text-right align-middle" },
        { data: "sisa", orderable: false, searchable: false, className: "text-right align-middle" },
        { data: "status", name: "b.status", className: "text-center align-middle" },
        { data: "Aksi", orderable: false, searchable: false, className: "text-center align-middle text-nowrap", width: "160px" },
      ],
      ajax: {
        url: base_url + "keuangan/pencairan-akad/batch/list",
        type: "POST",
        dataType: "json",
        data: function (d) {
          d[csrfName] = csrfHash;
          d.id_proyek = activeProyekId();
          d.status = $("#batch_status_filter").val();
          d.periode_tanggal = $("#batch_periode_tanggal").val();
        },
        dataSrc: function (r) {
          if (r.token) csrfHash = r.token;
          return r.data;
        },
      },
    });

    $("#data_table_pengajuan_batch_filter input").off().on("change", function () {
      batchPengajuanTable.search(this.value).draw();
    });
  }

  $('a[data-toggle="tab"]').on("shown.bs.tab", function (e) {
    var target = $(e.target).attr("href");
    if (target === "#tab-pane-pengajuan") {
      initBatchPengajuanTable();
    } else if (target === "#tab-pane-kavling") {
      if (hasilAkadTable) {
        hasilAkadTable.columns.adjust().draw(false);
      }
    }
  });

  $("#batch_status_filter").on("change", function () {
    if (batchPengajuanTable) batchPengajuanTable.ajax.reload();
  });

  $("#btn-refresh-batch").on("click", function () {
    if (batchPengajuanTable) batchPengajuanTable.ajax.reload();
  });

  $("#btn-clear-filter-batch").on("click", function () {
    $("#batch_status_filter").val("");
    if (batchPeriodePicker) batchPeriodePicker.clear();
    $("#batch_periode_tanggal").val("");
    if (batchPengajuanTable) batchPengajuanTable.ajax.reload();
  });

  /* =========================================================================
   * EVENT INTEGRATION: PER-KAVLING MODAL UPDATES (FASE C PREP)
   * ========================================================================= */
  $(document).on("pencairanAkad:updated", function () {
    hasilAkadDetailCache = {};
    if (hasilAkadTable) {
      hasilAkadTable.ajax.reload(null, false);
    }
    if (batchPengajuanTable) {
      batchPengajuanTable.ajax.reload(null, false);
    }
  });

  /* =========================================================================
   * BATCH PENGAJUAN MODAL
   * ========================================================================= */
  let availableEligibleKavlings = [];
  let currentBatchKavlings = [];

  $("#btn-batch-pengajuan").on("click", function () {
    openBatchPengajuanModal();
  });

  function openBatchPengajuanModal() {
    if (!canKeuangan) {
      Swal.fire("Akses Ditolak", "Hanya user Keuangan yang berhak membuat pengajuan pencairan.", "error");
      return;
    }

    currentBatchKavlings = [];
    availableEligibleKavlings = [];
    $("#batch-hidden-inputs").empty();
    $("#batch-picker-items-list").empty();
    $("#batch-item-picker-wrap").hide();
    renderBatchKavlingDraftTable();

    Swal.fire({
      title: "Memuat Data...",
      text: "Menyiapkan daftar kavling yang eligible untuk diajukan...",
      allowOutsideClick: false,
      didOpen: function () {
        Swal.showLoading();
      },
    });

    $.ajax({
      url: base_url + "keuangan/pencairan-akad/batch/eligible-kavling",
      type: "POST",
      dataType: "json",
      data: {
        [csrfName]: csrfHash,
        id_kavlings: [],
        id_proyek: activeProyekId(),
      },
      success: function (res) {
        Swal.close();
        if (res.token) csrfHash = res.token;
        if (!res.success) {
          Swal.fire("Gagal", res.message || "Tidak dapat memuat daftar kavling", "error");
          return;
        }

        initBatchPengajuanModal(res);
      },
      error: function () {
        Swal.fire("Error", "Terjadi kesalahan pada server saat memuat kavling", "error");
      },
    });
  }

  function renderBatchNeedsSetupBox(needsSetupKavlings, noEligibleKavlings) {
    const list = Array.isArray(needsSetupKavlings) ? needsSetupKavlings : [];
    const $box = $("#batch-needs-setup-box");
    if (!list.length) {
      $box.hide();
      $("#batch-needs-setup-list").empty();
      $("#batch-needs-setup-guide").hide();
      return;
    }

    $("#batch-needs-setup-summary").text(
      list.length + " kavling Akad KPR belum diatur Retensi/Termin-nya."
    );

    if (noEligibleKavlings) {
      $("#batch-needs-setup-guide").show();
    } else {
      $("#batch-needs-setup-guide").hide();
    }

    const itemsHtml = list.map(function (kav) {
      const jalan = paChildEscape(kav.nama_jalan || "-");
      const noKav = paChildEscape(kav.no_kavling || "-");
      const konsumen = paChildEscape(kav.nama_konsumen || "-");
      const bank = paChildEscape(kav.bank || "-");
      const msg = paChildEscape(kav.setup_message || "Belum atur Retensi / Termin di Kelola Hasil Akad");

      return `
        <div class="batch-needs-setup-item">
          <div class="batch-needs-setup-item-info">
            <div class="batch-needs-setup-item-title">
              ${jalan} No. ${noKav} &mdash; ${konsumen}
            </div>
            <div class="batch-needs-setup-item-meta">
              <i class="fas fa-university mr-25"></i>${bank} &middot; ${msg}
            </div>
          </div>
          <button type="button"
            class="btn btn-outline-primary btn-xs btn-batch-setup-kavling"
            data-id-kavling="${paChildEscapeAttr(kav.id_kavling)}"
            data-id-mkdt="${paChildEscapeAttr(kav.id_mkdt)}"
            data-nama-jalan="${paChildEscapeAttr(kav.nama_jalan || "")}"
            data-no-kavling="${paChildEscapeAttr(kav.no_kavling || "")}"
            data-nama-proyek="${paChildEscapeAttr(kav.nama_proyek || "")}"
            data-nama-konsumen="${paChildEscapeAttr(kav.nama_konsumen || "")}">
            <i class="fas fa-sliders-h mr-25"></i> Atur Retensi/Termin
          </button>
        </div>
      `;
    }).join("");

    $("#batch-needs-setup-list").html(itemsHtml).show();
    $("#btn-toggle-batch-needs-setup").attr("aria-expanded", "true").text("Sembunyikan Daftar");
    $box.show();
  }

  function initBatchPengajuanModal(data) {
    data = (data && data.data) ? data.data : (data || {});
    availableEligibleKavlings = data.kavlings || [];
    const needsSetupKavlings = data.needs_setup_kavlings || [];
    const noEligibleKavlings = availableEligibleKavlings.length === 0;

    $("#batch-input-nomor").val(
      data.suggested_nomor_batch || data.nomor_pengajuan || data.nomor_batch || "Otomatis"
    );

    if (!$("#batch-input-tgl-pengajuan").val()) {
      const now = new Date();
      const today = [
        now.getFullYear(),
        String(now.getMonth() + 1).padStart(2, "0"),
        String(now.getDate()).padStart(2, "0"),
      ].join("-");
      $("#batch-input-tgl-pengajuan").val(today);
    }
    $("#batch-input-tgl-rencana").val("");
    $("#batch-input-catatan").val("");
    $("#batch-input-lampiran").val("");
    $("#batch-lampiran-label").text("Pilih file...");

    let optHtml = noEligibleKavlings
      ? '<option value="">-- Belum ada kavling siap diajukan --</option>'
      : '<option value="">-- Pilih Kavling untuk Diajukan --</option>';
    availableEligibleKavlings.forEach(function (kav) {
      optHtml += `<option value="${kav.id_plan}">${paChildEscape(kav.nama_jalan)} No. ${paChildEscape(kav.no_kavling)} - ${paChildEscape(kav.nama_konsumen)} (${paChildEscape(kav.bank)})</option>`;
    });
    $("#batch-select-kavling").html(optHtml).prop("disabled", noEligibleKavlings);

    if ($("#batch-select-kavling").data("select2")) {
      $("#batch-select-kavling").select2("destroy");
    }
    $("#batch-select-kavling").select2({
      dropdownParent: $("#modal_batch_pengajuan"),
      width: "100%",
    });

    renderBatchNeedsSetupBox(needsSetupKavlings, noEligibleKavlings);

    $("#batch-item-picker-wrap").hide();
    renderBatchKavlingDraftTable();

    const $modal = $("#modal_batch_pengajuan");
    $modal.removeData("isConfirmedClose");
    if (typeof window.initModalListener === "function") {
      window.initModalListener("#modal_batch_pengajuan");
    }
    $modal.modal({ backdrop: "static", keyboard: false, show: true });
  }

  $("#btn-toggle-batch-needs-setup").on("click", function () {
    const $list = $("#batch-needs-setup-list");
    const isVisible = $list.is(":visible");
    if (isVisible) {
      $list.hide();
      $(this).attr("aria-expanded", "false").text("Lihat Daftar");
    } else {
      $list.show();
      $(this).attr("aria-expanded", "true").text("Sembunyikan Daftar");
    }
  });

  $(document).on("click", ".btn-batch-setup-kavling", function () {
    const $btn = $(this);
    const kavPayload = {
      id_kavling: $btn.data("id-kavling"),
      id_mkdt: $btn.data("id-mkdt"),
      nama_jalan: $btn.data("nama-jalan") || "",
      no_kavling: $btn.data("no-kavling") || "",
      nama_proyek: $btn.data("nama-proyek") || "",
      nama_konsumen: $btn.data("nama-konsumen") || "",
    };

    const $batchModal = $("#modal_batch_pengajuan");
    $batchModal.one("hidden.bs.modal", function () {
      if (typeof openPencairanAkadModal === "function") {
        openPencairanAkadModal(kavPayload);
      }
    });
    $batchModal.data("isConfirmedClose", true).modal("hide");
  });

  $("#batch-select-kavling").on("change", function () {
    const selectedPlanId = $(this).val();
    if (!selectedPlanId) {
      $("#batch-item-picker-wrap").hide();
      return;
    }

    const kav = availableEligibleKavlings.find((k) => String(k.id_plan) === String(selectedPlanId));
    if (!kav) {
      $("#batch-item-picker-wrap").hide();
      return;
    }

    const alreadyAdded = currentBatchKavlings.find((k) => String(k.id_plan) === String(selectedPlanId));
    const alreadyItemIds = alreadyAdded ? alreadyAdded.items.map((it) => String(it.id)) : [];

    $("#batch-picker-kavling-label").text(kav.nama_jalan + " No. " + kav.no_kavling + " (" + kav.nama_konsumen + ")");

    let itemsHtml = "";
    (kav.items || []).forEach(function (it) {
      const itemId = it.id || it.id_item;
      const isChecked = alreadyItemIds.length > 0 ? alreadyItemIds.includes(String(itemId)) : true;
      const isRetensi = it.jenis === "retensi";
      const badgeType = isRetensi
        ? '<span class="badge badge-light-warning mr-50"><i class="fas fa-shield-alt mr-25"></i>Retensi</span>'
        : '<span class="badge badge-light-primary mr-50"><i class="fas fa-file-invoice-dollar mr-25"></i>Hasil Akad</span>';
      const catatanHtml = it.catatan
        ? `<div class="small text-muted font-italic mt-25"><i class="far fa-comment-dots mr-25"></i>Catatan: ${paChildEscape(it.catatan)}</div>`
        : "";

      itemsHtml += `
        <div class="custom-control custom-checkbox my-50 p-50 border rounded bg-white">
          <input type="checkbox" class="custom-control-input batch-picker-item-chk"
            id="picker_item_${itemId}"
            value="${itemId}"
            data-label="${paChildEscape(it.label)}"
            data-jenis="${it.jenis}"
            data-catatan="${paChildEscape(it.catatan || "")}"
            data-sisa="${it.sisa}"
            ${isChecked ? "checked" : ""}>
          <label class="custom-control-label d-flex justify-content-between align-items-center w-100 pl-50" for="picker_item_${itemId}" style="cursor: pointer;">
            <div>
              <div>${badgeType} <strong>${paChildEscape(it.label)}</strong></div>
              ${catatanHtml}
            </div>
            <span class="text-right font-weight-bold ml-1 text-primary" style="font-size: 0.9rem;">Rp ${num_format(it.sisa)}</span>
          </label>
        </div>
      `;
    });

    $("#batch-picker-items-list").html(itemsHtml);
    $("#batch-item-picker-wrap").show();
  });

  $("#btn-batch-picker-check-all").on("click", function () {
    const anyUnchecked = $(".batch-picker-item-chk:not(:checked)").length > 0;
    $(".batch-picker-item-chk").prop("checked", anyUnchecked);
  });

  $("#btn-add-kavling-to-batch").on("click", function () {
    const selectedPlanId = $("#batch-select-kavling").val();
    if (!selectedPlanId) return;

    const kav = availableEligibleKavlings.find((k) => String(k.id_plan) === String(selectedPlanId));
    if (!kav) return;

    const selectedItems = [];
    $("#batch-picker-items-list .batch-picker-item-chk:checked").each(function () {
      selectedItems.push({
        id: $(this).val(),
        label: $(this).data("label"),
        jenis: $(this).data("jenis"),
        catatan: $(this).data("catatan"),
        sisa: parseFloat($(this).data("sisa")) || 0,
      });
    });

    if (selectedItems.length === 0) {
      Swal.fire("Perhatian", "Pilih minimal satu item untuk kavling ini.", "warning");
      return;
    }

    const existingIndex = currentBatchKavlings.findIndex((k) => String(k.id_plan) === String(kav.id_plan));
    if (existingIndex >= 0) {
      currentBatchKavlings[existingIndex].items = selectedItems;
    } else {
      currentBatchKavlings.push({
        ...kav,
        items: selectedItems,
      });
    }

    renderBatchKavlingDraftTable();

    $("#batch-select-kavling").val("").trigger("change");
    $("#batch-item-picker-wrap").hide();
  });

  function renderBatchKavlingDraftTable() {
    let tbodyHtml = "";
    let hiddenHtml = "";
    let grandTotal = 0;

    if (currentBatchKavlings.length === 0) {
      tbodyHtml = '<tr><td colspan="5" class="text-center text-muted py-2">Belum ada kavling yang ditambahkan. Silakan pilih kavling di atas.</td></tr>';
    } else {
      currentBatchKavlings.forEach(function (kav, idx) {
        let kavSubtotal = 0;
        let itemsBadgeHtml = "";

        hiddenHtml += `<input type="hidden" name="kavlings[${idx}][id_plan]" value="${kav.id_plan}">`;

        kav.items.forEach(function (it) {
          kavSubtotal += parseFloat(it.sisa) || 0;
          const isRetensi = it.jenis === "retensi";
          const badgeClass = isRetensi ? "badge-light-warning" : "badge-light-primary";
          const catatanHtml = it.catatan
            ? `<div class="small text-muted font-italic"><i class="far fa-comment-dots mr-25"></i>Catatan: ${paChildEscape(it.catatan)}</div>`
            : "";

          itemsBadgeHtml += `
            <div class="mb-50 p-25 border rounded bg-white w-100">
              <span class="badge ${badgeClass} mr-25" style="font-size: 0.8rem;">
                ${paChildEscape(it.label)}: <strong class="text-primary">Rp ${num_format(it.sisa)}</strong>
              </span>
              ${catatanHtml}
            </div>
          `;
          hiddenHtml += `<input type="hidden" name="kavlings[${idx}][items][]" value="${it.id}">`;
        });

        grandTotal += kavSubtotal;

        tbodyHtml += `
          <tr data-kav-idx="${idx}">
            <td class="text-center align-middle">${idx + 1}</td>
            <td class="align-middle">
              <span class="badge badge-light-primary font-weight-bold" style="font-size: 0.85rem;">${paChildEscape(kav.no_kavling)}</span>
              <div class="small text-muted">${paChildEscape(kav.nama_jalan)}</div>
              <div class="font-weight-bold mt-25">${paChildEscape(kav.nama_konsumen)}</div>
              <div class="small text-muted"><i class="fas fa-university mr-25"></i> ${paChildEscape(kav.bank)}</div>
            </td>
            <td class="align-middle">
              <div class="d-flex flex-wrap" style="gap: 4px;">
                ${itemsBadgeHtml}
              </div>
            </td>
            <td class="text-right align-middle font-weight-bold text-primary">
              Rp ${num_format(kavSubtotal)}
            </td>
            <td class="text-center align-middle">
              <button type="button" class="btn btn-outline-danger btn-sm p-25 btn-remove-batch-kav" data-id-plan="${kav.id_plan}" title="Hapus dari batch">
                <i class="fas fa-trash-alt"></i>
              </button>
            </td>
          </tr>
        `;
      });
    }

    $("#batch-kavling-tbody").html(tbodyHtml);
    $("#batch-hidden-inputs").html(hiddenHtml);
    $("#batch-modal-kavling-count").text(currentBatchKavlings.length);
    $("#batch-modal-grand-total").text("Rp " + num_format(grandTotal));
    $("#batch-footer-total").text("Rp " + num_format(grandTotal));

    if (currentBatchKavlings.length === 0 || grandTotal <= 0) {
      $("#btn-submit-batch-pengajuan").prop("disabled", true);
    } else {
      $("#btn-submit-batch-pengajuan").prop("disabled", false);
    }
  }

  $(document).on("click", ".btn-remove-batch-kav", function () {
    const planId = $(this).data("id-plan");
    currentBatchKavlings = currentBatchKavlings.filter((k) => String(k.id_plan) !== String(planId));
    renderBatchKavlingDraftTable();
  });

  $("#batch-input-lampiran").on("change", function () {
    const fileName = $(this).val().split("\\").pop() || "Pilih file...";
    $("#batch-lampiran-label").text(fileName);
  });

  $("#form-batch-pengajuan").on("submit", function (e) {
    e.preventDefault();

    if (currentBatchKavlings.length === 0) {
      Swal.fire("Peringatan", "Pilih minimal satu kavling dan item untuk diajukan.", "warning");
      return;
    }

    Swal.fire({
      title: "Konfirmasi Pengajuan Batch",
      text: "Simpan pengajuan pencairan untuk " + currentBatchKavlings.length + " kavling terpilih?",
      icon: "question",
      showCancelButton: true,
      confirmButtonText: "Ya, Simpan",
      cancelButtonText: "Batal",
    }).then(function (result) {
      if (!result.isConfirmed) return;

      const formData = new FormData($("#form-batch-pengajuan")[0]);
      formData.set(csrfName, csrfHash);

      $("#btn-submit-batch-pengajuan").prop("disabled", true).html('<i class="fas fa-spinner fa-spin mr-25"></i> Menyimpan...');

      $.ajax({
        url: base_url + "keuangan/pencairan-akad/batch/pengajuan/store",
        type: "POST",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (res) {
          $("#btn-submit-batch-pengajuan").prop("disabled", false).html('<i class="fas fa-paper-plane mr-25"></i> Simpan Pengajuan Batch');
          if (res.token) csrfHash = res.token;

          if (res.success) {
            $("#modal_batch_pengajuan").data("isConfirmedClose", true).modal("hide");
            Swal.fire("Berhasil", res.message || "Pengajuan batch berhasil dibuat.", "success");
            hasilAkadDetailCache = {};
            hasilAkadTable.draw();

            $('a[href="#tab-pane-pengajuan"]').tab("show");
            if (batchPengajuanTable) {
              batchPengajuanTable.ajax.reload();
            }
          } else {
            Swal.fire("Gagal", res.message || "Terjadi kesalahan saat menyimpan", "error");
          }
        },
        error: function () {
          $("#btn-submit-batch-pengajuan").prop("disabled", false).html('<i class="fas fa-paper-plane mr-25"></i> Simpan Pengajuan Batch');
          Swal.fire("Error", "Terjadi kesalahan pada server saat menyimpan pengajuan batch", "error");
        },
      });
    });
  });

  /* =========================================================================
   * BATCH PENCAIRAN MODAL
   * ========================================================================= */
  window.openBatchPencairanModal = function (idBatch) {
    if (!canKeuangan) {
      Swal.fire("Akses Ditolak", "Hanya user Keuangan yang berhak memproses pencairan dana.", "error");
      return;
    }

    Swal.fire({
      title: "Memuat Data...",
      allowOutsideClick: false,
      didOpen: function () {
        Swal.showLoading();
      },
    });

    $.ajax({
      url: base_url + "keuangan/pencairan-akad/batch/detail",
      type: "POST",
      dataType: "json",
      data: {
        [csrfName]: csrfHash,
        id_batch: idBatch,
      },
      success: function (res) {
        Swal.close();
        if (res.token) csrfHash = res.token;
        if (!res.success) {
          Swal.fire("Gagal", res.message || "Data tidak ditemukan", "error");
          return;
        }

        renderBatchPencairanModal(res);
      },
      error: function () {
        Swal.fire("Error", "Terjadi kesalahan server saat memuat detail batch", "error");
      },
    });
  };

  function renderBatchPencairanModal(data) {
    data = (data && data.data) ? data.data : (data || {});
    const batch = data.batch || {};
    const kavlings = data.kavlings || [];

    $("#cair-batch-id").val(batch.id);
    $("#cair-batch-mode").val("partial");
    $("#cair-batch-nomor").text(batch.nomor_batch || "-");
    $("#cair-batch-total-pengajuan").text("Rp " + num_format(batch.total_pengajuan || 0));
    $("#cair-batch-total-cair").text("Rp " + num_format(batch.total_cair || 0));
    $("#cair-batch-total-sisa").text("Rp " + num_format(batch.sisa || 0));

    $("#cair-input-tanggal").val("");
    $("#cair-input-catatan").val("");
    $("#cair-check-all-box").prop("checked", false);

    renderCairKavlingTbody(kavlings);

    const $modal = $("#modal_batch_pencairan");
    $modal.removeData("isConfirmedClose");
    if (typeof window.initModalListener === "function") {
      window.initModalListener("#modal_batch_pencairan");
    }
    $modal.modal({ backdrop: "static", keyboard: false, show: true });
  }

  function renderCairKavlingTbody(kavlings) {
    let tbodyHtml = "";
    let rowNumber = 1;

    kavlings.forEach(function (kav) {
      if (kav.items && kav.items.length > 0) {
        kav.items.forEach(function (it) {
          const itemSisa = parseFloat(it.sisa) || 0;
          if (itemSisa <= 0.01) return;

          tbodyHtml += `
            <tr>
              <td class="text-center align-middle">
                <input type="checkbox" class="cair-item-check"
                  id="cair_chk_${it.id_pengajuan_detail}"
                  data-id="${it.id_pengajuan_detail}"
                  data-sisa="${itemSisa}"
                  style="cursor: pointer;">
              </td>
              <td class="text-center align-middle">${rowNumber++}</td>
              <td class="align-middle">
                <span class="badge badge-light-primary font-weight-bold">${paChildEscape(kav.no_kavling)}</span>
                <div class="small text-muted">${paChildEscape(kav.nama_jalan)}</div>
              </td>
              <td class="align-middle">
                <div class="font-weight-bold">${paChildEscape(kav.nama_konsumen)}</div>
                <div class="small text-muted">${paChildEscape(kav.bank)}</div>
              </td>
              <td class="align-middle">
                <span class="badge badge-light-info">${paChildEscape(it.label)}</span>
              </td>
              <td class="text-right align-middle text-danger font-weight-bold">
                Rp ${num_format(itemSisa)}
              </td>
              <td class="text-right align-middle">
                <input type="number"
                  class="form-control form-control-sm text-right cair-partial-nominal"
                  name="details[${it.id_pengajuan_detail}][nominal_cair]"
                  value="${itemSisa}"
                  min="0"
                  max="${itemSisa}"
                  data-max="${itemSisa}"
                  step="1000"
                  disabled>
              </td>
            </tr>
          `;
        });
      }
    });

    if (!tbodyHtml) {
      tbodyHtml = '<tr><td colspan="7" class="text-center text-muted py-2">Semua item pengajuan telah cair penuh.</td></tr>';
    }

    $("#cair-kavling-tbody").html(tbodyHtml);
    updateCairCurrentTotal();
  }

  function updateCairCurrentTotal() {
    let total = 0;
    let totalChecked = 0;
    let totalCheckboxes = $(".cair-item-check").length;

    $(".cair-item-check").each(function () {
      const isChecked = $(this).is(":checked");
      const inputNominal = $(this).closest("tr").find(".cair-partial-nominal");

      if (isChecked) {
        totalChecked++;
        inputNominal.prop("disabled", false);
        total += parseFloat(inputNominal.val()) || 0;
      } else {
        inputNominal.prop("disabled", true);
      }
    });

    $("#cair-current-total").text("Rp " + num_format(total));
    $("#cair-check-all-box").prop("checked", totalCheckboxes > 0 && totalChecked === totalCheckboxes);
  }

  $(document).on("change", ".cair-item-check", function () {
    const isChecked = $(this).is(":checked");
    const inputNominal = $(this).closest("tr").find(".cair-partial-nominal");
    if (isChecked && (!inputNominal.val() || parseFloat(inputNominal.val()) <= 0)) {
      inputNominal.val(inputNominal.data("max"));
    }
    updateCairCurrentTotal();
  });

  $("#cair-check-all-box").on("change", function () {
    const isChecked = $(this).is(":checked");
    $(".cair-item-check").each(function () {
      $(this).prop("checked", isChecked);
      const inputNominal = $(this).closest("tr").find(".cair-partial-nominal");
      if (isChecked) {
        inputNominal.prop("disabled", false);
        if (!inputNominal.val() || parseFloat(inputNominal.val()) <= 0) {
          inputNominal.val(inputNominal.data("max"));
        }
      } else {
        inputNominal.prop("disabled", true);
      }
    });
    updateCairCurrentTotal();
  });

  $("#btn-check-all-cair").on("click", function () {
    $("#cair-check-all-box").prop("checked", true).trigger("change");
  });

  $("#btn-uncheck-all-cair").on("click", function () {
    $("#cair-check-all-box").prop("checked", false).trigger("change");
  });

  $(document).on("input change", ".cair-partial-nominal", function () {
    const max = parseFloat($(this).data("max")) || 0;
    let val = parseFloat($(this).val()) || 0;
    if (val > max) {
      val = max;
      $(this).val(val);
    }
    if (val < 0) {
      val = 0;
      $(this).val(val);
    }
    updateCairCurrentTotal();
  });

  $("#form-batch-pencairan").on("submit", function (e) {
    e.preventDefault();

    const tgl = $("#cair-input-tanggal").val();
    if (!tgl) {
      Swal.fire("Peringatan", "Tanggal pencairan wajib diisi.", "warning");
      return;
    }

    const checkedCount = $(".cair-item-check:checked").length;
    let totalCair = 0;
    $(".cair-item-check:checked").each(function () {
      const row = $(this).closest("tr");
      totalCair += parseFloat(row.find(".cair-partial-nominal").val()) || 0;
    });

    if (checkedCount === 0 || totalCair <= 0) {
      Swal.fire("Peringatan", "Silakan pilih minimal satu item untuk dicairkan.", "warning");
      return;
    }

    Swal.fire({
      title: "Konfirmasi Pencairan Dana",
      text: "Simpan pencairan sebesar " + $("#cair-current-total").text() + " untuk " + checkedCount + " item terpilih?",
      icon: "question",
      showCancelButton: true,
      confirmButtonText: "Ya, Simpan Pencairan",
      cancelButtonText: "Batal",
    }).then(function (result) {
      if (!result.isConfirmed) return;

      const postData = $("#form-batch-pencairan").serialize() + "&" + csrfName + "=" + encodeURIComponent(csrfHash);

      $("#btn-submit-cair-batch").prop("disabled", true).html('<i class="fas fa-spinner fa-spin mr-25"></i> Menyimpan...');

      $.ajax({
        url: base_url + "keuangan/pencairan-akad/batch/pencairan/store",
        type: "POST",
        data: postData,
        dataType: "json",
        success: function (res) {
          $("#btn-submit-cair-batch").prop("disabled", false).html('<i class="fas fa-save mr-25"></i> Simpan Pencairan');
          if (res.token) csrfHash = res.token;

          if (res.success) {
            $("#modal_batch_pencairan").data("isConfirmedClose", true).modal("hide");
            Swal.fire("Berhasil", res.message || "Pencairan batch berhasil disimpan.", "success");
            if (batchPengajuanTable) batchPengajuanTable.ajax.reload();
            hasilAkadDetailCache = {};
            hasilAkadTable.draw();
          } else {
            Swal.fire("Gagal", res.message || "Gagal menyimpan pencairan", "error");
          }
        },
        error: function () {
          $("#btn-submit-cair-batch").prop("disabled", false).html('<i class="fas fa-save mr-25"></i> Simpan Pencairan');
          Swal.fire("Error", "Terjadi kesalahan server saat menyimpan pencairan", "error");
        },
      });
    });
  });

  /* =========================================================================
   * BATCH DETAIL, HISTORY & VOID
   * ========================================================================= */
  window.openBatchDetailModal = function (idBatch, targetTab) {
    Swal.fire({
      title: "Memuat Detail...",
      allowOutsideClick: false,
      didOpen: function () { Swal.showLoading(); },
    });

    const pDetail = $.ajax({
      url: base_url + "keuangan/pencairan-akad/batch/detail",
      type: "POST",
      dataType: "json",
      data: {
        [csrfName]: csrfHash,
        id_batch: idBatch,
      },
    });

    const pHistory = $.ajax({
      url: base_url + "keuangan/pencairan-akad/batch/history/" + idBatch,
      type: "GET",
      dataType: "json",
    });

    Promise.all([pDetail, pHistory]).then(function (results) {
      Swal.close();
      const resDetail = results[0];
      const resHistory = results[1];

      if (resDetail && resDetail.token) csrfHash = resDetail.token;
      if (!resDetail || !resDetail.success) {
        Swal.fire("Gagal", (resDetail && resDetail.message) || "Data tidak ditemukan", "error");
        return;
      }

      const data = (resDetail && resDetail.data) ? resDetail.data : (resDetail || {});
      const b = data.batch || {};
      const kavs = data.kavlings || [];

      $("#detail-batch-header-nomor").text(b.nomor_batch || ("#" + idBatch));
      $("#detail-batch-header-status").html(paChildStatusBadge(b.status));

      $("#detail-batch-nomor").text(b.nomor_batch || "-");
      $("#detail-batch-tgl").text(b.tanggal_pengajuan ? format_date(b.tanggal_pengajuan) : "-");
      $("#detail-batch-tgl-rencana").text(b.tanggal_rencana_cair ? format_date(b.tanggal_rencana_cair) : "-");
      $("#detail-batch-pic").text(b.pic_nama || "-");
      $("#detail-batch-total").text("Rp " + num_format(b.total_pengajuan || 0));
      $("#detail-batch-cair").text("Rp " + num_format(b.total_cair || 0));
      $("#detail-batch-sisa").text("Rp " + num_format(b.sisa || 0));

      if (b.lampiran_url) {
        $("#detail-batch-lampiran").html('<a href="' + b.lampiran_url + '" target="_blank" class="btn btn-outline-primary btn-sm"><i class="fas fa-paperclip mr-25"></i> Lihat Surat</a>');
      } else {
        $("#detail-batch-lampiran").text("-");
      }

      if (b.catatan) {
        $("#detail-batch-catatan").text(b.catatan);
        $("#detail-batch-catatan-box").show();
      } else {
        $("#detail-batch-catatan-box").hide();
      }

      let kavRows = "";
      kavs.forEach(function (k, idx) {
        kavRows += `
          <tr>
            <td class="text-center">${idx + 1}</td>
            <td>
              <span class="badge badge-light-primary font-weight-bold">${paChildEscape(k.no_kavling)}</span>
              <div class="small text-muted">${paChildEscape(k.nama_jalan)}</div>
            </td>
            <td>
              <div class="font-weight-bold">${paChildEscape(k.nama_konsumen)}</div>
              <div class="small text-muted">${paChildEscape(k.bank)}</div>
            </td>
            <td class="text-right">Rp ${num_format(k.total_pengajuan)}</td>
            <td class="text-right text-success font-weight-bold">Rp ${num_format(k.total_cair)}</td>
            <td class="text-right text-danger font-weight-bold">Rp ${num_format(k.sisa)}</td>
            <td class="text-center">${paChildStatusBadge(k.status)}</td>
          </tr>
        `;
      });
      $("#detail-batch-tbody").html(kavRows || '<tr><td colspan="7" class="text-center text-muted">Tidak ada data</td></tr>');

      const logs = (resHistory && resHistory.data) ? resHistory.data : [];
      if (logs.length === 0) {
        $("#detail-batch-history-timeline").html('<div class="text-center text-muted py-2">Belum ada catatan riwayat untuk batch ini.</div>');
      } else {
        let timelineHtml = "";
        logs.forEach(function (row) {
          const actionIcons = {
            pengajuan_batch: ["bg-primary", "fas fa-file-invoice"],
            pencairan_batch: ["bg-success", "fas fa-hand-holding-usd"],
            void_batch: ["bg-danger", "fas fa-ban"],
          };
          const iconConf = actionIcons[row.action] || ["bg-secondary", "fas fa-info-circle"];

          timelineHtml += `
            <div class="pa-history-item d-flex mb-1 pb-1 border-bottom">
              <div class="pa-history-icon ${iconConf[0]} text-white rounded-circle d-flex align-items-center justify-content-center mr-1" style="width: 36px; height: 36px; min-width: 36px;">
                <i class="${iconConf[1]}" style="font-size: 0.9rem;"></i>
              </div>
              <div class="pa-history-content flex-grow-1">
                <div class="d-flex justify-content-between align-items-center">
                  <span class="font-weight-bold text-dark">${paChildEscape(row.description || row.action)}</span>
                  <span class="badge badge-light-secondary font-weight-normal text-muted">${row.created_at || "-"}</span>
                </div>
                <div class="small text-muted mt-25">
                  <i class="far fa-user mr-25"></i> Oleh: <strong>${paChildEscape(row.username || row.add_by_username || "-")}</strong>
                </div>
              </div>
            </div>
          `;
        });
        $("#detail-batch-history-timeline").html(timelineHtml);
      }

      const totalCair = parseFloat(b.total_cair) || 0;
      const sisa = parseFloat(b.sisa) || 0;
      const canVoid = canKeuangan && totalCair <= 0 && b.status !== "void";
      const canCair = canKeuangan && ["active", "partial"].includes(b.status) && sisa > 0;

      if (canVoid) {
        $("#btn-detail-void-batch").show().data("id", b.id);
      } else {
        $("#btn-detail-void-batch").hide();
      }

      if (canCair) {
        $("#btn-detail-cair-batch").show().data("id", b.id);
      } else {
        $("#btn-detail-cair-batch").hide();
      }

      if (targetTab === "history") {
        $("#tab-batch-detail-history").tab("show");
      } else {
        $("#tab-batch-detail-rincian").tab("show");
      }

      $("#modal_batch_detail").modal("show");
    }).catch(function () {
      Swal.fire("Error", "Terjadi kesalahan saat memuat detail batch", "error");
    });
  };

  window.openBatchHistoryModal = function (idBatch) {
    openBatchDetailModal(idBatch, "history");
  };

  $("#btn-detail-cair-batch").on("click", function () {
    const idBatch = $(this).data("id");
    $("#modal_batch_detail").modal("hide");
    if (idBatch) {
      openBatchPencairanModal(idBatch);
    }
  });

  $("#btn-detail-void-batch").on("click", function () {
    const idBatch = $(this).data("id");
    if (idBatch) {
      voidBatchPengajuan(idBatch);
    }
  });

  window.voidBatchPengajuan = function (idBatch) {
    if (!canKeuangan) {
      Swal.fire("Akses Ditolak", "Hanya user Keuangan yang berhak membatalkan pengajuan pencairan.", "error");
      return;
    }

    Swal.fire({
      title: "Batalkan Pengajuan Batch?",
      text: "Pengajuan yang dibatalkan tidak dapat dikembalikan. Masukkan alasan pembatalan:",
      input: "textarea",
      inputPlaceholder: "Tuliskan alasan pembatalan batch di sini...",
      inputAttributes: {
        "aria-label": "Alasan pembatalan",
      },
      showCancelButton: true,
      confirmButtonText: "Ya, Batalkan Batch",
      confirmButtonColor: "#ea5455",
      cancelButtonText: "Batal",
      inputValidator: function (value) {
        if (!value || !value.trim()) {
          return "Alasan pembatalan wajib diisi!";
        }
      },
    }).then(function (result) {
      if (!result.isConfirmed) return;

      const reason = result.value;
      Swal.fire({
        title: "Membatalkan...",
        allowOutsideClick: false,
        didOpen: function () { Swal.showLoading(); },
      });

      $.ajax({
        url: base_url + "keuangan/pencairan-akad/batch/void",
        type: "POST",
        dataType: "json",
        data: {
          [csrfName]: csrfHash,
          id_batch: idBatch,
          reason: reason,
        },
        success: function (res) {
          if (res.token) csrfHash = res.token;
          if (res.success) {
            $("#modal_batch_detail").modal("hide");
            Swal.fire("Dibatalkan", res.message || "Pengajuan batch berhasil dibatalkan.", "success");
            if (batchPengajuanTable) batchPengajuanTable.ajax.reload();
            hasilAkadDetailCache = {};
            hasilAkadTable.draw();
          } else {
            Swal.fire("Gagal", res.message || "Gagal membatalkan batch", "error");
          }
        },
        error: function () {
          Swal.fire("Error", "Terjadi kesalahan saat membatalkan batch", "error");
        },
      });
    });
  };

  $(".select2-selection__arrow").css("pointer-events", "none");
});

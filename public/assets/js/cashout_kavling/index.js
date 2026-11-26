function buildKavlingShapeFromPayload(payload) {
  return {
    id: "kav" + payload.id_kavling,
    data: {
      tipe: "kavling",
      id_kavling: payload.id_kavling,
      id_mkdt: payload.id_mkdt || null,
      nama_jalan: payload.nama_jalan || "",
      no_kavling: payload.no_kavling || "",
      status_mkdt: payload.status_mkdt || "",
      nama_proyek: dt_proyek.nama_proyek || "",
    },
    data2: {
      no_tipe_rumah: payload.no_tipe_rumah || "",
      tipe_rumah: payload.tipe_rumah || "",
      status_mkdt: payload.status_mkdt || "",
    },
  };
}

function decodeCkPayload(el) {
  try {
    return JSON.parse($(el).attr("data-payload"));
  } catch (error) {
    return null;
  }
}

function escapeCkHtml(value) {
  return String(value ?? "").replace(/[&<>"']/g, function (char) {
    return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[char];
  });
}

function hasCkValue(value) {
  return value !== null && value !== undefined && String(value).trim() !== "";
}

function safeCkUrl(url) {
  const raw = String(url || "").trim();
  if (!raw) return "";
  return /^(https?:\/\/|\/)/i.test(raw) ? raw : "";
}

function formatCkRupiah(value) {
  return "Rp " + Number(value || 0).toLocaleString("id-ID");
}

function renderCkDetailTable(items) {
  if (!Array.isArray(items) || items.length === 0) {
    return '<div class="ck-detail-wrap"><div class="ck-detail-empty">Belum ada transaksi cashout untuk kavling ini</div></div>';
  }

  let html =
    '<div class="ck-detail-wrap"><div class="table-responsive"><table class="table table-sm ck-detail-table">' +
    "<thead><tr>" +
    "<th>Tanggal</th>" +
    "<th>Departemen</th>" +
    "<th>Item</th>" +
    '<th class="text-right">Nominal</th>' +
    "<th>Penerima &amp; Keterangan</th>" +
    '<th class="text-center">Lampiran</th>' +
    "</tr></thead><tbody>";

  items.forEach(function (item) {
    const safeItem = item || {};
    const voucherHtml = hasCkValue(safeItem.no_voucher)
      ? '<div class="mt-25"><span class="badge badge-light-secondary ck-voucher-badge" style="font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;">' +
        escapeCkHtml(safeItem.no_voucher) +
        "</span></div>"
      : "";

    const coaBiaya = [safeItem.coa_no_akun, safeItem.coa_nama_akun].filter(hasCkValue).join(" - ");
    const coaKas = [safeItem.coa_kas_no_akun, safeItem.coa_kas_nama_akun].filter(hasCkValue).join(" - ");
    const itemHtml =
      '<div class="font-weight-bold text-dark">' +
      escapeCkHtml(hasCkValue(safeItem.item) ? safeItem.item : "-") +
      "</div>" +
      (coaBiaya
        ? '<div class="mt-25"><span class="badge badge-light-info ck-coa-badge">' +
          escapeCkHtml(coaBiaya) +
          "</span></div>"
        : "") +
      (coaKas
        ? '<div class="small text-muted mt-25">Kas/Bank: ' + escapeCkHtml(coaKas) + "</div>"
        : "");

    const kavlingCount = Number(safeItem.kavling_count || 0);
    const multiHtml =
      kavlingCount > 1
        ? '<div class="mt-25"><span class="badge badge-light-warning ck-multi-badge">Multi-Kavling (' +
          kavlingCount +
          " kav)</span></div>" +
          (hasCkValue(safeItem.total_header)
            ? '<div class="small text-muted mt-25">Total Voucher: ' + escapeCkHtml(formatCkRupiah(safeItem.total_header)) + "</div>"
            : "")
        : "";
    const nominalHtml = "<div>" + escapeCkHtml(formatCkRupiah(safeItem.nominal)) + "</div>" + multiHtml;

    const ketHtml =
      (hasCkValue(safeItem.penerima)
        ? '<div class="font-weight-bold text-dark">' + escapeCkHtml(safeItem.penerima) + "</div>"
        : "") +
      '<div class="small text-muted">' +
      escapeCkHtml(hasCkValue(safeItem.keterangan) ? safeItem.keterangan : "-") +
      "</div>";

    const accessUrl = safeCkUrl(safeItem.lampiran_access_url);
    const downloadUrl = safeCkUrl(safeItem.lampiran_download_url);
    let lampiranHtml = '<span class="text-muted">-</span>';
    if (accessUrl) {
      lampiranHtml =
        '<div class="btn-group btn-group-sm ck-lampiran-actions" role="group" aria-label="Lampiran">' +
        '<a href="' +
        escapeCkHtml(accessUrl) +
        '" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm ck-lampiran-preview" title="' +
        escapeCkHtml(safeItem.lampiran_name || "Lihat Lampiran") +
        '"><i class="fas fa-eye" aria-hidden="true"></i></a>' +
        (downloadUrl
          ? '<a href="' +
            escapeCkHtml(downloadUrl) +
            '" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm ck-lampiran-download" title="' +
            escapeCkHtml(safeItem.lampiran_name || "Unduh Lampiran") +
            '"><i class="fas fa-download" aria-hidden="true"></i></a>'
          : "") +
        "</div>";
    }

    html +=
      "<tr>" +
      "<td>" + escapeCkHtml(hasCkValue(safeItem.tanggal) ? safeItem.tanggal : "-") + voucherHtml + "</td>" +
      '<td><span class="badge badge-light-primary">' + escapeCkHtml(hasCkValue(safeItem.departemen) ? safeItem.departemen : "-") + "</span></td>" +
      "<td>" + itemHtml + "</td>" +
      '<td class="text-right">' + nominalHtml + "</td>" +
      "<td>" + ketHtml + "</td>" +
      '<td class="text-center">' + lampiranHtml + "</td>" +
      "</tr>";
  });

  html += "</tbody></table></div></div>";
  return html;
}

$(document).ready(function () {
  const openDetailKavlingIds = new Set();

  const table = $("#cashout-kavling-table").DataTable({
    processing: true,
    serverSide: true,
    searching: true,
    ajax: {
      url: base_url + "cashout/kavling/list",
      type: "POST",
      data: function (d) {
        d[csrfName] = csrfHash;
        d.id_proyek = dt_proyek.id_proyek;
      },
      dataSrc: function (json) {
        csrfHash = json.token;
        return json.data;
      },
    },
    columns: [
      { orderable: false, searchable: false },
      { orderable: false, searchable: false },
      { orderable: false },
      { orderable: false },
      { orderable: false, searchable: false, className: "text-right" },
      { orderable: false, searchable: false, className: "text-right" },
      { orderable: false, searchable: false, className: "text-right" },
      { orderable: false, searchable: false, className: "text-right" },
      { orderable: false, searchable: false, className: "text-right" },
      { orderable: false, searchable: false, className: "text-right" },
    ],
  });

  function fetchCkDetailRow($btn, row, idKavling) {
    row.child('<div class="ck-detail-wrap"><div class="text-center text-muted py-2"><i class="fa fa-spinner fa-spin mr-1"></i> Memuat riwayat...</div></div>').show();
    $btn.find("i").removeClass("fa-chevron-down").addClass("fa-chevron-up");

    $.ajax({
      url: base_url + "cashout/kavling/detail-list",
      type: "post",
      data: {
        [csrfName]: csrfHash,
        id_kavling: idKavling,
      },
      dataType: "json",
      success: function (r) {
        if (r && r.token) {
          csrfHash = r.token;
        }
        if (openDetailKavlingIds.has(Number(idKavling))) {
          row.child(renderCkDetailTable(r && r.data ? r.data : [])).show();
        }
      },
      error: function () {
        if (openDetailKavlingIds.has(Number(idKavling))) {
          row.child('<div class="ck-detail-wrap"><div class="ck-detail-empty text-danger">Gagal memuat detail cashout kavling.</div></div>').show();
        }
      },
    });
  }

  $("#cashout-kavling-table tbody").on("click", ".btn-ck-detail", function () {
    const $btn = $(this);
    const tr = $btn.closest("tr");
    const row = table.row(tr);
    const idKavling = Number($btn.data("id-kavling") || 0);

    if (row.child.isShown()) {
      row.child.hide();
      $btn.find("i").removeClass("fa-chevron-up").addClass("fa-chevron-down");
      openDetailKavlingIds.delete(idKavling);
      return;
    }

    openDetailKavlingIds.add(idKavling);
    fetchCkDetailRow($btn, row, idKavling);
  });

  table.on("draw.ckDetail", function () {
    if (openDetailKavlingIds.size === 0) return;
    $("#cashout-kavling-table tbody .btn-ck-detail").each(function () {
      const $btn = $(this);
      const idKavling = Number($btn.data("id-kavling") || 0);
      if (!openDetailKavlingIds.has(idKavling)) return;
      const row = table.row($btn.closest("tr"));
      if (row && row.length) {
        fetchCkDetailRow($btn, row, idKavling);
      }
    });
  });

  $(document)
    .off("sigapp:cashout-updated.ckDetail")
    .on("sigapp:cashout-updated.ckDetail", function (_e, payload) {
      const targetKavling = payload && payload.id_kavling ? Number(payload.id_kavling) : 0;
      $("#cashout-kavling-table tbody .btn-ck-detail").each(function () {
        const $btn = $(this);
        const idKavling = Number($btn.data("id-kavling") || 0);
        if (targetKavling && idKavling !== targetKavling) return;
        const row = table.row($btn.closest("tr"));
        if (row && row.child.isShown()) {
          openDetailKavlingIds.add(idKavling);
          fetchCkDetailRow($btn, row, idKavling);
        }
      });
    });

  $("#cashout-kavling-table tbody").on("click", ".ck-open-cashout", function () {
    const payload = decodeCkPayload(this);
    if (!payload) return;
    window.editdtt = [buildKavlingShapeFromPayload(payload)];
    isi_cashout(payload.id_kavling);
  });

  $("#cashout-kavling-table tbody").on("click", ".ck-open-produksi", function () {
    const payload = decodeCkPayload(this);
    if (!payload) return;
    window.editdtt = [buildKavlingShapeFromPayload(payload)];
    isi_pembayaran(payload.id_kavling);
  });

  $("#cashout-kavling-table tbody").on("click", ".ck-open-pajak", function () {
    const payload = decodeCkPayload(this);
    if (!payload) return;
    const sh = buildKavlingShapeFromPayload(payload);
    window.editdtt = [sh];
    open_pajak(sh, 10, payload.id_kavling);
  });
});

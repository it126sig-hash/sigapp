/* Shared bayar tagihan modal. Keep this in sync by editing this file only. */
var alokasi_items = [];
var keuSubmitInProgress = false;

$("#btn-add-item-alokasi").click(function () {
  let nominal = removeComma($("#bt-bayar_tagihan_um").val());
  let tanggal = $("#bt-tanggal_bayar_um").val();
  let metode = $("#bt-for").val();
  if (tanggal == "") {
    Swal.fire({
      icon: "warning",
      title: "Peringatan",
      text: "Tanggal pembayaran belum diisi",
      showConfirmButton: false,
      timer: 1500,
    }).then(() => {
      $("#bt-tanggal_bayar_um").focus();
    });
    return;
  }
  if (nominal == 0 || nominal == "") {
    Swal.fire({
      icon: "warning",
      title: "Peringatan",
      text: "Nominal pembayaran belum diisi",
      showConfirmButton: false,
      timer: 1500,
    }).then(() => {
      $("#bt-bayar_tagihan_um").focus();
    });
    return;
  }
  if (!metode || (Array.isArray(metode) && metode.length === 0)) {
    Swal.fire({
      icon: "warning",
      title: "Peringatan",
      text: "Pilih minimal 1 tagihan pada Alokasi ke Daftar Tagihan",
      showConfirmButton: false,
      timer: 1500,
    }).then(() => {
      const el = document.getElementById("tb-data-tagihan");
      if (el) el.scrollIntoView({ behavior: "smooth", block: "center" });
    });
    return;
  }

  let options = {};
  li_keu.filter(keuCanAllocateItem).forEach((item) => {
    options[item.id_keuangan_item_list] = item.item;
  });

  Swal.fire({
    title: "Pilih Item",
    input: "select",
    inputOptions: options,
    inputPlaceholder: "Pilih item alokasi",
    showCancelButton: true,
  }).then((result) => {
    if (result.value) {
      let selectedItem = li_keu.find(
        (item) => String(item.id_keuangan_item_list) === String(result.value),
      );
      if (selectedItem) {
        // alokasi_items.push(selectedItem);
        const autoNominal = keuAllocationAutoNominal(selectedItem);
        if (autoNominal <= 0) {
          Swal.fire({
            icon: "warning",
            title: "Item pembyaran yang kamu pilih tidak memiliki nominal",
            text: "Item ini sudah lunas/nominal yang ditagihkan sudah terbayar.",
            confirmButtonText: "OK",
          }).then(() => {
            renderTableAlokasi(selectedItem, 0);
          });
          return;
        }

        renderTableAlokasi(selectedItem, autoNominal);
      }
    }
  });
});

function renderTableAlokasi(item, nominal = 0) {
  let html = "";
  const itemMax = keuItemRemaining(item);
  const maxInfo = itemMax === null
    ? "Maks. mengikuti sisa nominal pembayaran"
    : "Maks. Rp " + num_format(itemMax);

  if ($(`#fm-bayar_nominal-${item.id_keuangan_item_list}`).length) {
    Swal.fire({
      icon: "error",
      title: item.item + " sudah ditambahkan",
      showConfirmButton: false,
    });
    return;
  }
  alokasi_items.push(item);
  html = `
  <tr id="tr-li-${item.id_keuangan_item_list}">
    <td><a href="javascript:void(0)" onclick="deleteItemAlokasi(${item.id_keuangan_item_list})" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></a></td>
    <td>${item.item}</td>
    <td class="text-right">
      <input type="text"
        onchange="setAlokasi(this)"
        name="nominal-${item.id_keuangan_item_list}"
        id="fm-bayar_nominal-${item.id_keuangan_item_list}"
        class="form-control num item-alokasi"
        data-item-max="${itemMax === null ? "" : itemMax}"
        value="${nominal}"
        placeholder="Nominal alokasi dari pembayaran">
      <small class="text-muted d-block mt-25">${maxInfo}</small>
    </td>
  </tr>`;
  $("#tb-alokasi-dana").append(html);
  $(`#fm-bayar_nominal-${item.id_keuangan_item_list}`).keyup();
  setAlokasi();
}

function deleteItemAlokasi(id) {
  Swal.fire({
    title: "Apakah anda yakin?",
    text: "Item alokasi akan dihapus!",
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Ya, hapus!",
  }).then((result) => {
    if (result.isConfirmed) {
      let index = alokasi_items.findIndex(
        (item) => item.id_keuangan_item_list == id,
      );
      if (index !== -1) {
        alokasi_items.splice(index, 1);
        $(`#tr-li-${id}`).remove();
        setAlokasi();
        Swal.fire("Terhapus!", "Item alokasi telah dihapus.", "success");
      }
    }
  });
}

/********************************* keuangan *******************************************/
function keuRound2(value) {
  return Math.round((Number(value) || 0) * 100) / 100;
}

function ubahMaksNominal(id) {
  let s = Math.max(0, keuRound2(state.total_cicilan - state.sudah_bayar)),
    b = removeComma($(id).val());

  if (b > s) $(id).val(s).keyup();
  else $(id).val(b > 0 ? b : "").keyup();

  setAlokasi();
}

function setAlokasi(e = null) {
  function recomputeAlokasiTotals() {
    const alokasi = $("#fm-keu-total_dialokasi");
    const sisa_alokasi = $("#fm-keu-sisa_belum_dialokasi");
    const nominal = removeComma($("#bt-bayar_tagihan_um").val());

    let total = 0;
    $(".item-alokasi").each(function () {
      total += removeComma($(this).val());
    });

    let sisa = nominal - total;

    if (total > nominal) {
      Swal.fire({
        icon: "warning",
        title: "Total alokasi melebihi nominal",
        text: "Nominal akan disesuaikan dengan total alokasi",
        showConfirmButton: false,
      });
      sisa = 0;
      if (e) {
        e.value = 0;
      }
    }
    alokasi.html(num_format(nominal));
    sisa_alokasi.html(num_format(sisa));
  }

  if (e) {
    const input = $(e);
    const currentValue = removeComma(input.val());
    const rawItemMax = input.attr("data-item-max");
    const itemMax = rawItemMax === "" || rawItemMax === undefined
      ? null
      : keuToNumber(rawItemMax);
    const nominal = removeComma($("#bt-bayar_tagihan_um").val());
    // Hard cap: total alokasi tidak boleh melebihi nominal pembayaran (yang sendiri
    // sudah dibatasi oleh sisa tagihan lewat ubahMaksNominal).
    const paymentRemaining = Math.max(0, nominal - keuAllocatedTotal(e));

    if (currentValue > paymentRemaining) {
      input.val(paymentRemaining).keyup();
      Swal.fire({
        icon: "warning",
        title: "Nominal alokasi melebihi batas",
        text: "Nominal disesuaikan dengan sisa nominal pembayaran",
        showConfirmButton: false,
        timer: 1800,
      });
      recomputeAlokasiTotals();
      return;
    }

    // Soft cap: item boleh dibayar lebih dari nominal yang ditagihkan untuk
    // kategori ini, asal dikonfirmasi (mis. booking fee 0 tapi ingin bayar 1jt).
    if (itemMax !== null && currentValue > itemMax) {
      Swal.fire({
        icon: "warning",
        title: "Nominal melebihi tagihan kategori ini",
        text: "Nominal alokasi lebih besar dari nominal yang ditagihkan untuk item ini. Tetap gunakan nominal ini?",
        showCancelButton: true,
        confirmButtonText: "Ya, tetap gunakan",
        cancelButtonText: "Tidak, sesuaikan",
      }).then((result) => {
        if (!result.isConfirmed) {
          input.val(itemMax).keyup();
        }
        recomputeAlokasiTotals();
      });
      return;
    }
  }

  recomputeAlokasiTotals();
}

if ($("#bt-for_bb").length) {
  $("#bt-for_bb").select2();
}
var keu_tg,
  keu_lp,
  keu_nom_ll,
  keu_nom_bb,
  keu_sb,
  keu_item_sudah_bayar,
  keu_biaya_mkdt = {},
  keu_current_id_mkdt,
  keu_total_item_sudah_bayar = 0,
  keu_total_sudah_bayar = 0,
  keu_riwayat_loaded = false,
  keu_riwayat_loading = false,
  keu_booking = null;

function keuToNumber(value) {
  if (value === null || value === undefined || value === "") return 0;
  return parseFloat(String(value).replace(/,/g, "")) || 0;
}

function keuEscapeHtml(value) {
  return $("<div>").text(value === null || value === undefined ? "" : value).html();
}

function keuEscapeAttribute(value) {
  return keuEscapeHtml(value)
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;")
    .replace(/`/g, "&#096;");
}

function renderBiayaMkdt(biaya = {}) {
  keu_biaya_mkdt = biaya || {};
  $("#fm-keu-biaya-mkdt [data-biaya-mkdt]").each(function () {
    const key = $(this).data("biaya-mkdt");
    $(this).html("Rp. " + num_format(keuToNumber(biaya[key])));
  });
}

function keuNormalizeText(value) {
  return String(value || "").toLowerCase();
}

function keuFormatDate(value) {
  if (!value) return "-";
  const datePart = String(value).trim().split(" ")[0];
  if (!datePart) return "-";
  return typeof format_date === "function" ? (format_date(datePart) || datePart) : datePart;
}

function keuFormatDateTime(value) {
  if (!value) return "-";
  const raw = String(value).trim();
  if (!raw) return "-";
  if (raw.indexOf(" ") !== -1 && typeof format_datetime === "function") {
    return format_datetime(raw) || raw;
  }
  return keuFormatDate(raw);
}

function keuCanAllocateItem(item) {
  const bookingItem = keuNormalizeText(item?.kategori) === "bo" || keuNormalizeText(item?.item).includes("booking");
  return !(bookingItem && (keuToNumber(keu_booking?.nominal_mkdt) > 0 || keu_booking?.is_verified));
}

function renderBookingFee(booking) {
  keu_booking = booking || null;
  const target = $("#keu-booking-fee-section");
  if (!booking) return target.empty();
  const verified = booking.is_verified
    ? '<span class="badge badge-success">Terverifikasi</span>'
    : '<span class="badge badge-warning">Belum diverifikasi</span>';
  const promo = booking.is_promo ? '<span class="badge badge-info ml-25">Promo MKDT Rp0</span>' : '';
  const verifyButton = booking.is_verified
    ? ''
    : '<button type="button" class="btn btn-primary btn-sm" title="Verifikasi Booking Fee" onclick="verifyBookingFee()"><i class="fas fa-check-circle"></i> Verifikasi</button>';
  const unverifyButton = booking.can_unverify === true
    ? '<button type="button" class="btn btn-outline-danger btn-sm" title="Batalkan Verifikasi Booking Fee" onclick="unverifyBookingFee()"><i class="fas fa-undo-alt"></i> Batalkan Verifikasi</button>'
    : '';
  const verifiedMeta = booking.is_verified
    ? `<div class="booking-fee-verified-meta">
        <span><i class="fas fa-user-check mr-25"></i> Diverifikasi oleh <strong>${keuEscapeHtml(booking.verified_by_name || "-")}</strong></span>
        <span><i class="far fa-clock mr-25"></i> ${keuEscapeHtml(keuFormatDateTime(booking.verified_at))}</span>
      </div>`
    : '';
  const lockNote = (booking.is_verified && booking.unverify_blocked_reason)
    ? `<div class="booking-fee-lock-note"><i class="fas fa-lock"></i><span>${keuEscapeHtml(booking.unverify_blocked_reason)}</span></div>`
    : '';
  const rows = Array.isArray(booking.history) ? booking.history : [];
  const fallbackActions = `${verifyButton}${unverifyButton}`;
  const history = rows.length ? rows.map((row, index) => `
    <div class="booking-fee-history-row">
      <span><strong>#${keuEscapeHtml(row.id_pembayaran)}</strong> &middot; ${keuEscapeHtml(keuFormatDate(row.tanggal_bayar))} &middot; Rp ${num_format(keuToNumber(row.nominal))}${row.is_installment ? ' <span class="badge badge-light">bagian angsuran</span>' : ''}</span>
      <div class="booking-fee-history-actions">
        ${index === 0 ? verifyButton : ''}
        ${index === 0 ? unverifyButton : ''}
        <button type="button" class="btn btn-outline-primary btn-sm" onclick="printBookingReceipt('${keuEscapeAttribute(row.id_pembayaran)}')"><i class="fa fa-print"></i> Kuitansi Booking</button>
      </div>
    </div>`).join('') : `
    <div class="booking-fee-history-row">
      <span class="text-muted small">Promo Rp0 tanpa penerimaan booking terpisah.</span>
      ${fallbackActions ? `<div class="booking-fee-history-actions">${fallbackActions}</div>` : ''}
    </div>`;
  target.html(`
    <div class="booking-fee-card">
      <h5 class="text-primary font-weight-bold mb-75">Booking Fee</h5>
      <div class="booking-fee-grid">
        <div><span class="booking-fee-label">Nominal</span><span class="booking-fee-value">Rp ${num_format(keuToNumber(booking.nominal))}</span></div>
        <div><span class="booking-fee-label">Tanggal</span><span class="booking-fee-value">${keuEscapeHtml(keuFormatDate(booking.tanggal))}</span></div>
        <div><span class="booking-fee-label">Pembayaran</span><span class="badge badge-success">Sudah dibayar</span></div>
        <div><span class="booking-fee-label">Verifikasi</span>${verified}${promo}</div>
      </div>
      ${verifiedMeta}
      ${lockNote}
      <div class="booking-fee-history"><strong class="small">Riwayat Booking Fee</strong>${history}</div>
    </div>`);
}

function syncTagihanViewsAfterBookingChange() {
  if (typeof window.refreshTagihanList === "function") {
    window.refreshTagihanList(true);
  } else if (window.BookingVerifiedTab && typeof window.BookingVerifiedTab.reload === "function") {
    window.BookingVerifiedTab.reload();
  }

  if (typeof loadNotificationBadge === "function") {
    loadNotificationBadge();
  }
  if (typeof getNotif === "function") {
    getNotif(true);
  }
  if (typeof loadSiteplanUrgentPanel === "function") {
    loadSiteplanUrgentPanel({ force: false });
  }
}

window.confirmUnverifyBookingFee = function (options) {
  if (!options || !options.id_mkdt) return;
  const namaKonsumen = keuEscapeHtml(options.nama_konsumen || "-");
  const nominalText = "Rp " + num_format(keuToNumber(options.nominal));
  const tanggalText = keuEscapeHtml(keuFormatDate(options.tanggal));
  const promoBadge = options.is_promo ? ' <span class="badge badge-info ml-25">Promo Rp 0</span>' : '';

  Swal.fire({
    title: "Batalkan Verifikasi Booking Fee?",
    icon: "warning",
    html: `
      <div class="text-left">
        <div class="border rounded p-1 mb-1 bg-light">
          <div class="d-flex justify-content-between mb-25">
            <span class="text-muted small font-weight-bold">Konsumen</span>
            <span class="font-weight-bold text-dark small text-right">${namaKonsumen}</span>
          </div>
          <div class="d-flex justify-content-between mb-25">
            <span class="text-muted small font-weight-bold">Nominal Booking</span>
            <span class="font-weight-bold text-primary small text-right">${keuEscapeHtml(nominalText)}${promoBadge}</span>
          </div>
          <div class="d-flex justify-content-between">
            <span class="text-muted small font-weight-bold">Tanggal Booking</span>
            <span class="font-weight-bold text-dark small text-right">${tanggalText}</span>
          </div>
        </div>
        <div class="alert alert-warning py-75 px-1 mb-1 small">
          <i class="fas fa-exclamation-triangle mr-25"></i>
          Pembatalan ini hanya membuka kunci verifikasi agar data booking fee dapat dikoreksi atau diverifikasi ulang, tanpa menghapus penerimaan kas yang sudah tercatat.
        </div>
        <div class="form-group mb-0">
          <label for="booking-unverify-reason" class="font-weight-bold small mb-25">Alasan Pembatalan Verifikasi <span class="text-danger">*</span></label>
          <textarea id="booking-unverify-reason" class="form-control" rows="3" maxlength="500" placeholder="Tuliskan alasan pembatalan verifikasi..."></textarea>
          <small class="text-muted d-block mt-25">Wajib diisi 3–500 karakter.</small>
        </div>
      </div>`,
    showCancelButton: true,
    confirmButtonText: '<i class="fas fa-undo-alt mr-25"></i> Ya, Batalkan Verifikasi',
    cancelButtonText: "Tutup",
    confirmButtonColor: "#dc2626",
    focusConfirm: false,
    showLoaderOnConfirm: true,
    allowOutsideClick: function () {
      return !Swal.isLoading();
    },
    didOpen: function (popup) {
      const textarea = popup ? popup.querySelector("#booking-unverify-reason") : null;
      if (textarea) {
        textarea.addEventListener("input", function () {
          Swal.resetValidationMessage();
        });
        textarea.focus();
      }
    },
    preConfirm: function () {
      const popup = Swal.getPopup();
      const inputEl = popup ? popup.querySelector("#booking-unverify-reason") : null;
      const reason = (inputEl ? inputEl.value : "").trim();
      if (reason.length < 3) {
        Swal.showValidationMessage("Alasan pembatalan verifikasi wajib diisi minimal 3 karakter.");
        return false;
      }
      if (reason.length > 500) {
        Swal.showValidationMessage("Alasan pembatalan verifikasi maksimal 500 karakter.");
        return false;
      }

      return new Promise(function (resolve) {
        $.ajax({
          url: base_url + "api/tagihan/booking/batal-verifikasi",
          type: "post",
          dataType: "json",
          data: {
            [csrfName]: csrfHash,
            id_mkdt: options.id_mkdt,
            reason: reason,
          },
          success: function (response) {
            if (response && response.token) {
              csrfHash = response.token;
            }
            resolve({
              ok: !!(response && response.success === true),
              response: response || {},
            });
          },
          error: function (xhr) {
            const response = xhr && xhr.responseJSON ? xhr.responseJSON : {};
            if (response.token) {
              csrfHash = response.token;
            }
            resolve({
              ok: false,
              response: response,
            });
          },
        });
      });
    },
  }).then(function (result) {
    if (!result.isConfirmed || !result.value) return;
    const payload = result.value;
    const response = payload.response || {};
    if (payload.ok) {
      if (typeof options.onSuccess === "function") {
        options.onSuccess(response.data);
      }
      syncTagihanViewsAfterBookingChange();
      Swal.fire({
        icon: "success",
        title: "Berhasil",
        text: response.messages || "Verifikasi booking fee berhasil dibatalkan.",
        timer: 1600,
        showConfirmButton: false,
      });
    } else {
      Swal.fire({
        icon: "error",
        title: "Gagal",
        text: response.messages || "Pembatalan verifikasi booking fee gagal.",
      });
    }
  });
};

function unverifyBookingFee() {
  if (!keu_current_id_mkdt || !keu_booking) return;
  const namaKonsumen = $("#fm-bayar-label_konsumen").text().trim();
  window.confirmUnverifyBookingFee({
    id_mkdt: keu_current_id_mkdt,
    nama_konsumen: namaKonsumen || "-",
    nominal: keu_booking.nominal,
    tanggal: keu_booking.tanggal,
    is_promo: keu_booking.is_promo,
    onSuccess: function (updatedBooking) {
      if (updatedBooking) {
        renderBookingFee(updatedBooking);
      }
      refreshKeuanganModal();
    },
  });
}

function verifyBookingFee() {
  if (!keu_current_id_mkdt) return;
  const currentNominal = Math.max(0, Math.round(keuToNumber(keu_booking?.nominal_mkdt ?? keu_booking?.nominal)));
  const currentTanggal = keu_booking?.tanggal_mkdt || keu_booking?.tanggal || "";
  Swal.fire({
    title: "Verifikasi Booking Fee",
    html: `
      <div class="text-left">
        <div class="form-group mb-1">
          <label for="booking-verification-nominal" class="font-weight-bold">Nominal Booking</label>
          <div class="input-group">
            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
            <input id="booking-verification-nominal" type="number" min="0" step="1" class="form-control" value="${keuEscapeAttribute(currentNominal)}">
          </div>
        </div>
        <div class="form-group mb-1">
          <label for="booking-verification-date" class="font-weight-bold">Tanggal Booking</label>
          <input id="booking-verification-date" type="date" class="form-control" value="${keuEscapeAttribute(currentTanggal)}">
        </div>
        <small class="text-muted">Nominal dan tanggal akan dikunci setelah diverifikasi.</small>
      </div>`,
    showCancelButton: true,
    confirmButtonText: '<i class="fas fa-check-circle mr-25"></i> Simpan & Verifikasi',
    cancelButtonText: "Batal",
    focusConfirm: false,
    preConfirm: () => {
      const popup = Swal.getPopup();
      const nominalInput = popup.querySelector("#booking-verification-nominal").value.trim();
      const tanggal = popup.querySelector("#booking-verification-date").value;
      const nominal = Number(nominalInput);
      if (nominalInput === "" || !Number.isFinite(nominal) || nominal < 0 || !Number.isInteger(nominal)) {
        Swal.showValidationMessage("Nominal booking harus berupa angka bulat Rp0 atau lebih.");
        return false;
      }
      if (!tanggal) {
        Swal.showValidationMessage("Tanggal booking wajib diisi.");
        return false;
      }
      return { nominal, tanggal };
    },
  }).then((result) => {
    if (!result.value) return;
    $.ajax({
      url: base_url + "api/tagihan/booking/verifikasi", type:"post", dataType:"json",
      data: {
        [csrfName]: csrfHash,
        id_mkdt: keu_current_id_mkdt,
        booking_fee: result.value.nominal,
        booking_tgl: result.value.tanggal,
      },
      success: function (response) {
        if (response && response.token) csrfHash = response.token;
        if (!response || !response.success) return swal("error", (response && response.messages) || "Verifikasi gagal");
        renderBookingFee(response.data);
        refreshKeuanganModal();
        syncTagihanViewsAfterBookingChange();
        Swal.fire({ icon:"success", title:response.messages, timer:1400, showConfirmButton:false });
      },
      error: function (xhr) {
        const response = xhr.responseJSON || {};
        if (response.token) csrfHash = response.token;
        swal("error", response.messages || "Verifikasi booking fee gagal");
      },
    });
  });
}

function printBookingReceipt(idPembayaran) {
  const proyekId = (typeof dt_proyek !== "undefined" && dt_proyek && dt_proyek["id_proyek"])
    || (typeof activeProyekId === "function" && activeProyekId())
    || "";
  window.open(base_url + `pembayaran/kuitansi/cetak?e=${encodeURIComponent(idPembayaran)}&e2=${encodeURIComponent(keu_current_id_mkdt)}&e3=${encodeURIComponent(proyekId)}`, "_blank", "top=100,left=300,width=700,height=600");
}

function keuFindPaidItem(item) {
  const id = String(item?.id_keuangan_item_list || "");
  return (Array.isArray(keu_item_sudah_bayar) ? keu_item_sudah_bayar : []).find(
    (paid) => String(paid.id_keuangan_item_list || "") === id,
  );
}

function keuPaidByItem(item) {
  const paid = keuFindPaidItem(item);
  return keuToNumber(paid?.total_nominal);
}

function keuItemLimit(item) {
  const id = String(item?.id_keuangan_item_list || "");
  const name = keuNormalizeText(item?.item);
  const category = keuNormalizeText(item?.kategori);
  const biaya = keu_biaya_mkdt || {};

  if (id === "1" || name.includes("booking")) return keuToNumber(biaya.booking_fee);
  if (id === "2" || category === "um" || name.includes("uang muka")) return keuToNumber(biaya.total_um);
  if (id === "3" || category === "adm" || name.includes("administrasi")) return keuToNumber(biaya.harga_administrasi);
  if (id === "6" || name.includes("bphtb")) return keuToNumber(biaya.harga_bphtb);
  if (id === "7" || name.includes("proses")) return keuToNumber(biaya.harga_biaya_proses);
  if (id === "8" || name.includes("ppn")) return keuToNumber(biaya.harga_ppn);
  if (id === "9" || name.includes("turun")) return keuToNumber(biaya.harga_penambahan_um);
  if (name.includes("kelebihan") || name.includes("tanah")) return keuToNumber(biaya.harga_penambahan_tanah);
  if (name.includes("kavling") || name.includes("siap")) return keuToNumber(biaya.harga_penambahan);

  return null;
}

function keuItemRemaining(item) {
  const limit = keuItemLimit(item);
  if (limit === null) return null;
  return Math.max(0, limit - keuPaidByItem(item));
}

function keuAllocatedTotal(exceptEl = null) {
  let total = 0;
  $(".item-alokasi").each(function () {
    if (exceptEl && this === exceptEl) return;
    total += removeComma($(this).val());
  });
  return total;
}

function keuAllocationAutoNominal(item, exceptEl = null) {
  const paymentNominal = removeComma($("#bt-bayar_tagihan_um").val());
  const paymentRemaining = Math.max(0, paymentNominal - keuAllocatedTotal(exceptEl));
  const itemRemaining = keuItemRemaining(item);

  if (itemRemaining === null) {
    return paymentRemaining;
  }

  return Math.min(paymentRemaining, itemRemaining);
}

function loadKeuanganRiwayatLazy(done) {
  if (keu_riwayat_loaded) {
    loadLogPembayaran(keu_lp);
    if (typeof done === "function") done();
    return;
  }

  if (keu_riwayat_loading || !keu_current_id_mkdt) {
    if (typeof done === "function") done();
    return;
  }

  keu_riwayat_loading = true;
  $.ajax({
    url: base_url + "tagihan/riwayat/ambilsatu",
    type: "post",
    data: {
      [csrfName]: csrfHash,
      id_mkdt: keu_current_id_mkdt,
    },
    dataType: "json",
    success: function (r) {
      csrfHash = r.token;
      if (r.success === false) {
        loaded["keu_lp"] = false;
        swal("error", r.messages || "Riwayat pembayaran tidak ditemukan");
        return;
      }
      keu_lp = Array.isArray(r.log_pembayaran) ? r.log_pembayaran : [];
      keu_sb = keu_lp;
      keu_riwayat_loaded = true;
      loadLogPembayaran(keu_lp);
    },
    error: function (xhr, st, err) {
      loaded["keu_lp"] = false;
      swal("error", "Terjadi kesalahan saat memuat riwayat pembayaran", err);
    },
    complete: function () {
      keu_riwayat_loading = false;
      if (typeof done === "function") done();
    },
  });
}

function open_keuangan(sh, role, id_kavling) {
  if (!sh) {
    if (!Array.isArray(editdtt) || editdtt.length === 0) {
      return swal("error", "Terjad Kesalahan", "Tidak ada kavling yang dipilih");
    }
    if (editdtt.length > 1) {
      swal("error", "Terjad Kesalahan", "Tidak bisa merubah data lebih dari 1 kavling");
      hapus_seleksi();
      return;
    }
    sh = editdtt[0];
  }

  if (sh.data && sh.data.tipe && sh.data.tipe !== "kavling") {
    return swal("error", "Tidak ada kavling terpilih", null, true);
  }

  if (!sh.data || !sh.data.id_mkdt) {
    const namaJalan = sh.data && sh.data.nama_jalan ? sh.data.nama_jalan : "-";
    const noKavling = sh.data && sh.data.no_kavling ? sh.data.no_kavling : "-";
    return swal(
      "error",
      "Terjad Kesalahan",
      `Belum ada data konsumen di kavling ${namaJalan}, No. ${noKavling}`,
    );
  }

  role = role || 3;
  id_kavling =
    id_kavling !== undefined && id_kavling !== null && id_kavling !== ""
      ? id_kavling
      : (sh.data && sh.data.id_kavling) || (sh.id ? String(sh.id).substr(3) : "");

  loading(true);
  $("#tb-alokasi-dana").html("");
  alokasi_items = [];

  loaded = [];
  keu_lp = [];
  keu_tg = [];
  keu_current_id_mkdt = sh.data.id_mkdt;
  keu_item_sudah_bayar = [];
  keu_total_item_sudah_bayar = 0;
  keu_total_sudah_bayar = 0;
  keu_riwayat_loaded = false;
  keu_riwayat_loading = false;
  keu_booking = null;
  renderBookingFee(null);
  renderBiayaMkdt({});
  resetKeuAllocState();

  keu_sb = [];
  keu_nom_bb = 0;
  keu_nom_ll = 0;

  state.sisa_cicilan = 0;
  state.sudah_bayar = 0;
  state.total_cicilan = 0;

  $("#tagihan-tab").tab("show");
  $("#fm-keuangan")[0].reset(); //reset form
  $("#label_konsumen").html(""); //reset label nama
  $(
    "#tb-data-log_pembayaran, #tb-data-log_pembayaran_bb, #tb-data-tagihan, #tb-data-tagihan_bb, #keu-payment-summary-section",
  ).empty(); //reset table log
  $("#keu-alloc-inline-msg").addClass("d-none").text("");
  $("#booking_fee_paid, #keu_booking_fee").prop("disabled", false); //set disabled false untuk input booking

  // document.querySelector("#keu_booking_tgl")._flatpickr._input.disabled = false; //set disabled false untuk input tanggal booking

  $("#hide_lunas").removeClass("hidden");
  $("#hide_refund").addClass("hidden");

  $("#is_lunas").prop("checked", false).change();

  $(".id_kavling").val(id_kavling);
  $("#fm-keuangan #id_mkdt").val(sh.data.id_mkdt);

  $("#add-form-btn-keuangan").prop("disabled", false);
  $("#keterangan_refund, #nominal_refund, #tanggal_refund, #refund_paid").prop(
    "disabled",
    0,
  );
  document.querySelector("#tanggal_refund")._flatpickr._input.disabled = false;

  $.ajax({
    url: base_url + "tagihan/ambilsatu",
    type: "post",
    data: {
      [csrfName]: csrfHash,
      // id_keuangan: sh.data.id_keuangan,
      // id_kavling: id_kavling,
      id_mkdt: sh.data.id_mkdt,
      include_log: 0,
      // id_hargajual: sh.data2.id_hargajual,
    },
    dataType: "json",
    beforeSend: function () {
      loading(true);
    },
    success: function (r) {
      loading(false);
      let mkdt = r.mkdt,
        sb = Array.isArray(r.log_pembayaran) ? r.log_pembayaran : [],
        lp = Array.isArray(r.log_pembayaran) ? r.log_pembayaran : [],
        disabled = "";
      tg = r.tagihan;
      csrfHash = r.token;
      keu_total_sudah_bayar = keuToNumber(r.total_sudah_bayar);
      keu_item_sudah_bayar = Array.isArray(r.item_sudah_bayar)
        ? r.item_sudah_bayar
        : [];
      keu_total_item_sudah_bayar = keuToNumber(r.total_item_sudah_bayar);
      renderBookingFee(r.booking);
      renderBiayaMkdt(Object.assign({}, mkdt || {}, r.biaya_mkdt || {}));

      if ((!Array.isArray(tg) || tg.length === 0) && !r.booking) {
        Swal.fire({
          icon: "error",
          title: "Oops!",
          text: "Belum ada konsumen dan tagihannya",
          showConfirmButton: false,
        });
        return;
      }

      let nama_proyek = dt_proyek?.nama_proyek ?? sh.data.nama_proyek;

      //load label alamat
      let label_alamat = setLabelAlamat(
        nama_proyek,
        sh.data.nama_jalan,
        sh.data.no_kavling,
        sh.data2.no_tipe_rumah,
        sh.data2.tipe_rumah,
      );
      $(".label_alamat").html(label_alamat);

      //load label konsumen
      $("#fm-bayar-label_konsumen").html(mkdt.nama_konsumen);
      $("#fm-bayar-label_tgl").html(format_date(mkdt.booking_tgl));
      $("#fm-bayar-label_bookingfee").html(num_format(mkdt.booking_fee));

      $("#modal_divisi" + role).modal({
        backdrop: "static",
        keyboard: false,
      });

      //load detail biaya dari mkdt
      $("#label_konsumen").html(mkdt.nama_konsumen);

      if (mkdt) {
        $("#fm-keuangan #status_mkdt").val(mkdt.status_mkdt);

        //jika status batal
        if (mkdt.status_mkdt == "Batal") {
          $("#hide_lunas").addClass("hidden");
          $("#hide_refund").removeClass("hidden");
        }

        // console.log(hitung_total(true, mkdt));

        //matikan tombol simpan jika sudah refund
        if (mkdt.refund_paid == 1) {
          $("#add-form-btn-keuangan").prop("disabled", true);
          $("#hide_lunas").addClass("hidden");
          $(
            "#keterangan_refund, #nominal_refund, #tanggal_refund, #refund_paid",
          ).prop("disabled", 1);
          $("#fm-keuangan #refund_paid").prop("checked", 1);

          $("#keterangan_refund").val(mkdt.refund_keterangan).change();
          $("#nominal_refund").val(mkdt.refund).change();

          setDatePicker(mkdt.refund_tgl, "#tanggal_refund");
          document.querySelector("#tanggal_refund")._flatpickr._input.disabled =
            true;

          disabled = "disabled";
        }

        //matikan tombol simpan jika sudah lunas
        if (mkdt.is_lunas == 1) {
          $("#is_lunas").prop("checked", true);
          // $(".hide_lunas").addClass("hidden");
          // disabled = "disabled"
        }

        $("#fm-keuangan #nama_konsumen").val(mkdt.nama_konsumen);

        $("#bt-total_biaya_um")
          .val(
            parseFloat(mkdt.harga_uang_muka) -
              parseFloat(mkdt.harga_diskon_uang_muka),
          )
          .change();
        // $("#bt-total_biaya_um_ll")
        //   .val(
        //     parseFloat(mkdt.harga_penambahan_um) +
        //       parseFloat(mkdt.harga_penambahan) +
        //       parseFloat(mkdt.harga_penambahan_tanah) +
        //       parseFloat(mkdt.harga_administrasi)
        //   )
        //   .change();

        // $("#bt-total_biaya_bb")
        //   .val(
        //     parseFloat(mkdt.harga_bphtb) +
        //       parseFloat(mkdt.harga_biaya_proses) +
        //       parseFloat(mkdt.harga_ppn)
        //   )
        //   .change();

        //set checnkbox value to prevent being 0 by automatic load data
        $("#fm-keuangan #is_lunas").val(1);

        // setDatePicker(mkdt.booking_tgl, "#fm-keuangan #booking_tgl");
        // setDatePicker(mkdt.booking_tgl, "#keu_booking_tgl");

        $(".num").keyup().change();
        // total('#fm-keuangan');

        $("#fm-keuangan #booking_fee").val(mkdt.booking_fee).change();
        $("#keu_booking_fee").val(mkdt.booking_fee).change();

        //set booking paid/not
        // $("#booking_fee_paid").val(1);
        // if (mkdt.booking_paid == 1) {
        //   $("#booking_fee_paid, #keu_booking_fee").prop("disabled", true);
        //   document.querySelector(
        //     "#keu_booking_tgl"
        //   )._flatpickr._input.disabled = true;
        // }
      }
      //untuk load data sudah bayar
      keu_sb = sb;

      //load_table tagihan
      keu_tg = tg;
      state.total_cicilan = tg
        .filter((item) => Number(item.is_void) !== 1)
        .reduce((sum, item) => sum + parseInt(item.nominal, 10), 0);

      // /************************ load table log pembayaran ***************************/
      //   load table riwayat bayar
      keu_lp = lp;

      /************************ end of load table log pembayaran ***************************/

      loadTableTagihan(tg);
      loaded["keu_tg"] = true;

      removeModalListener("#modal_divisi3");
      initModalListener("#modal_divisi3");
    },
    error: function (xhr, st, err) {
      $("#loading").addClass("hidden");
      return swal("error", "Terjadi kesalahan saat memuat data", err);
    },
  });
}

// Refresh modal content in place after a successful save/delete, without
// closing the modal (unlike open_keuangan, which also opens it from scratch).
function refreshKeuanganModal(clearEntryForm = false) {
  if (!keu_current_id_mkdt) return;

  $.ajax({
    url: base_url + "tagihan/ambilsatu",
    type: "post",
    data: {
      [csrfName]: csrfHash,
      id_mkdt: keu_current_id_mkdt,
      include_log: 0,
    },
    dataType: "json",
    success: function (r) {
      csrfHash = r.token;

      let mkdt = r.mkdt;
      let tg = r.tagihan;
      let sb = Array.isArray(r.log_pembayaran) ? r.log_pembayaran : [];

      if ((!Array.isArray(tg) || tg.length === 0) && !r.booking) {
        swal("error", "Belum ada konsumen dan tagihannya");
        return;
      }

      keu_total_sudah_bayar = keuToNumber(r.total_sudah_bayar);
      keu_item_sudah_bayar = Array.isArray(r.item_sudah_bayar)
        ? r.item_sudah_bayar
        : [];
      keu_total_item_sudah_bayar = keuToNumber(r.total_item_sudah_bayar);
      renderBookingFee(r.booking);
      renderBiayaMkdt(Object.assign({}, mkdt || {}, r.biaya_mkdt || {}));

      if (mkdt) {
        $("#fm-keuangan #status_mkdt").val(mkdt.status_mkdt);

        $("#hide_lunas").removeClass("hidden");
        $("#hide_refund").addClass("hidden");
        if (mkdt.status_mkdt == "Batal") {
          $("#hide_lunas").addClass("hidden");
          $("#hide_refund").removeClass("hidden");
        }

        if (mkdt.refund_paid == 1) {
          $("#add-form-btn-keuangan").prop("disabled", true);
          $("#hide_lunas").addClass("hidden");
          $(
            "#keterangan_refund, #nominal_refund, #tanggal_refund, #refund_paid",
          ).prop("disabled", 1);
          $("#fm-keuangan #refund_paid").prop("checked", 1);
          $("#keterangan_refund").val(mkdt.refund_keterangan).change();
          $("#nominal_refund").val(mkdt.refund).change();
          setDatePicker(mkdt.refund_tgl, "#tanggal_refund");
          document.querySelector("#tanggal_refund")._flatpickr._input.disabled =
            true;
        } else {
          $("#add-form-btn-keuangan").prop("disabled", false);
        }

        $("#is_lunas").prop("checked", mkdt.is_lunas == 1);
        $("#fm-bayar-label_tgl").html(format_date(mkdt.booking_tgl));
        $("#fm-bayar-label_bookingfee").html(num_format(mkdt.booking_fee));
      }

      keu_sb = sb;
      keu_lp = sb;
      keu_tg = tg;

      if (clearEntryForm) {
        resetKeuAllocState();
        $("#keu-alloc-inline-msg").addClass("d-none").text("");
        $("#bt-for").val(null).trigger("change");
        // Kosongkan tabel alokasi dulu sebelum reset nominal, supaya .change()
        // di bawah ini tidak menghitung ulang total alokasi lama vs nominal 0
        // (yang selalu memicu warning "Total alokasi melebihi nominal" palsu).
        alokasi_items = [];
        $("#tb-alokasi-dana").html("");
        $("#bt-bayar_tagihan_um").val("").keyup();
        $("#bt-berita_acara_um").val("");
        if (document.querySelector("#bt-tanggal_bayar_um")._flatpickr) {
          document.querySelector("#bt-tanggal_bayar_um")._flatpickr.clear();
        }
        setAlokasi();
      }

      loadTableTagihan(tg);

      // Paksa tab Riwayat Pembayaran mengambil data terbaru, apapun tab yang aktif.
      keu_riwayat_loaded = false;
      loadKeuanganRiwayatLazy();
    },
    error: function (xhr, st, err) {
      swal("error", "Terjadi kesalahan saat memuat data terbaru", err);
    },
  });
}

function loadKeuSB(sb) {
  let nom = 0,
    tot = state.total_cicilan,
    sisa = 0,
    prs = 0;
  // nom_bb = 0,
  // tot_bb = removeComma($("#bt-total_biaya_bb").val()) || 0,
  // sisa_bb = 0,
  // prs_bb = 0,
  // nom_ll = 0,
  // // tot_ll = removeComma($("#bt-total_biaya_um_ll").val()) || 0,
  // sisa_ll = 0,
  // prs_ll = 0;

  const fallbackSudahBayar = keu_total_item_sudah_bayar > 0
    ? keu_total_item_sudah_bayar
    : keu_total_sudah_bayar;

  if ((!Array.isArray(sb) || sb.length === 0) && fallbackSudahBayar > 0) {
    nom = fallbackSudahBayar;
    nom = nom > tot ? tot : nom;
    prs = nom == 0 || tot == 0 ? 0 : (nom / tot) * 100;

    return {
      total_sudah_bayar: nom,
      sisa_tagihan: sisa,
      persentase: prs.toFixed(2) + "%",
    };
  }

  $.each(sb, function (i, v) {
    nom += parseFloat(v.nominal) || 0;
  });
  nom = nom > tot ? tot : nom;
  // sisa = tot - nom;
  // sisa_bb = tot_bb - nom_bb;

  prs = nom == 0 || tot == 0 ? 0 : (nom / tot) * 100;

  return {
    total_sudah_bayar: nom,
    sisa_tagihan: sisa,
    persentase: prs.toFixed(2) + "%",
  };

  // prs_bb = nom_bb == 0 ? 0 : (nom_bb / tot_bb) * 100;

  // $("#bt-sudah_bayar_um").val(nom).keyup();
  // $("#bt-sisa_tagihan_um").val(sisa).keyup();

  // $("#bt-persentase_bayar_tagihan_um").val(prs.toFixed(2) + "%");

  // $("#bt-sudah_bayar_bb").val(nom_bb).keyup();
  // $("#bt-sisa_tagihan_bb").val(sisa_bb).keyup();

  // $("#bt-persentase_bayar_tagihan_bb").val(prs_bb.toFixed(2) + "%");

  // keu_nom_bb = nom_bb;
  // keu_nom_ll = nom_ll;
}

function renderKeuSubItemSudahBayar() {
  const items = Array.isArray(keu_item_sudah_bayar)
    ? keu_item_sudah_bayar.filter((item) => keuToNumber(item.total_nominal) > 0)
    : [];

  if (items.length === 0) {
    return '<div class="keu-payment-empty">Belum ada detail alokasi pembayaran tercatat.</div>';
  }

  return items
    .map((item) => {
      const label = keuEscapeHtml(item.item || "-");
      const kategori = item.kategori || item.item || "-";
      const badge = kategori
        ? `<span class="keu-payment-allocation-badge">${keuEscapeHtml(kategori)}</span>`
        : "";

      return `
        <div class="keu-payment-allocation-row">
          <div class="keu-payment-allocation-label">
            ${badge}
            <span class="keu-payment-allocation-name">${label}</span>
          </div>
          <div class="keu-payment-allocation-value">Rp ${num_format(keuToNumber(item.total_nominal))}</div>
        </div>`;
    })
    .join("");
}

function renderKeuPaymentSummary(totalTagihan, sudahBayar) {
  const totalAlokasiItem = Array.isArray(keu_item_sudah_bayar)
    ? keu_item_sudah_bayar.reduce(
        (sum, item) => sum + keuToNumber(item.total_nominal),
        0,
      )
    : 0;
  const sisaTagihan = Math.max(totalTagihan - sudahBayar, 0);
  const paidPercent = totalTagihan > 0
    ? Math.max(0, Math.min(100, (sudahBayar / totalTagihan) * 100))
    : 0;
  const progressClass = paidPercent <= 0
    ? "is-empty"
    : paidPercent >= 100
      ? ""
      : "is-partial";

  return `
    <div class="keu-payment-summary">
      <div class="keu-payment-summary-header">
        <span>Ringkasan Pembayaran</span>
      </div>
      <div class="keu-payment-percent">${paidPercent.toFixed(0)}%</div>

      <div class="keu-payment-primary-label">Sisa Tagihan</div>
      <div class="keu-payment-primary-value">Rp ${num_format(sisaTagihan)}</div>

      <div class="keu-payment-metric-row">
        <span class="keu-payment-metric-label">Total Tagihan</span>
        <span class="keu-payment-metric-value">Rp ${num_format(totalTagihan)}</span>
      </div>
      <div class="keu-payment-metric-row">
        <span class="keu-payment-metric-label">Sudah Bayar</span>
        <span class="keu-payment-metric-value is-paid">Rp ${num_format(sudahBayar)}</span>
      </div>
      <div class="keu-payment-progress-track">
        <div class="keu-payment-progress-fill ${progressClass}" style="width:${paidPercent}%"></div>
      </div>

      <div class="keu-payment-detail-title">Breakdown Pembayaran</div>
      ${renderKeuSubItemSudahBayar()}

      <div class="keu-payment-allocation-total">
        <span>Total Breakdown Pembayaran</span>
        <span class="keu-payment-allocation-value">Rp ${num_format(totalAlokasiItem)}</span>
      </div>
    </div>`;
}

var keuAllocState = {
  mode: "auto",
  bills: [],
  billsById: {},
  activeBills: [],
  settledBills: [],
  manualPriorityOrder: [],
  allocations: {},
  nominalAutoFromChecks: false,
  settledExpanded: false,
};

function resetKeuAllocState() {
  keuAllocState.mode = "auto";
  keuAllocState.bills = [];
  keuAllocState.billsById = {};
  keuAllocState.activeBills = [];
  keuAllocState.settledBills = [];
  keuAllocState.manualPriorityOrder = [];
  keuAllocState.allocations = {};
  keuAllocState.nominalAutoFromChecks = false;
  keuAllocState.settledExpanded = false;
}

function showKeuAllocInlineMsg(msg) {
  const el = $("#keu-alloc-inline-msg");
  if (!el.length) return;
  if (!msg) {
    el.addClass("d-none").text("");
    return;
  }
  el.removeClass("d-none").text(msg);
}

function normalizeTagihanRows(tg) {
  const rows = Array.isArray(tg) ? tg : [];
  const normalized = [];
  const billsById = {};
  let totalNominal = 0;
  let totalSisa = 0;

  rows.forEach((v) => {
    const id = Number(v.id_keuangan || 0);
    if (!id) return;
    const isVoid = Number(v.is_void || 0) === 1;
    const nominal = keuRound2(keuToNumber(v.nominal));
    let terbayar = v.nominal_terbayar !== undefined && v.nominal_terbayar !== null
      ? keuRound2(keuToNumber(v.nominal_terbayar))
      : (Number(v.sudah_dibayar || 0) === 1 ? nominal : 0);
    let sisa = v.sisa_tagihan !== undefined && v.sisa_tagihan !== null
      ? keuRound2(keuToNumber(v.sisa_tagihan))
      : keuRound2(Math.max(0, nominal - terbayar));

    if (isVoid) {
      terbayar = 0;
      sisa = 0;
    }

    const statusBayar = isVoid
      ? "void"
      : (v.status_bayar || (sisa <= 0.009 || Number(v.sudah_dibayar || 0) === 1 ? "lunas" : (terbayar > 0.009 ? "parsial" : "belum")));

    const item = {
      id_keuangan: id,
      berita_acara: String(v.berita_acara || "-"),
      jatuh_tempo_tgl: v.jatuh_tempo_tgl || "",
      status: String(v.status || ""),
      nominal: nominal,
      nominal_terbayar: terbayar,
      sisa_tagihan: sisa,
      status_bayar: statusBayar,
      sudah_dibayar: statusBayar === "lunas" ? 1 : 0,
      is_void: isVoid ? 1 : 0,
      void_reason: String(v.void_reason || ""),
    };

    normalized.push(item);
    billsById[id] = item;

    if (!isVoid) {
      totalNominal = keuRound2(totalNominal + nominal);
      totalSisa = keuRound2(totalSisa + sisa);
    }
  });

  const activeBills = normalized
    .filter((b) => b.is_void !== 1 && b.sisa_tagihan > 0.009)
    .sort((a, b) => {
      const da = a.jatuh_tempo_tgl || "9999-12-31";
      const db = b.jatuh_tempo_tgl || "9999-12-31";
      if (da !== db) return da.localeCompare(db);
      return a.id_keuangan - b.id_keuangan;
    });

  const settledBills = normalized.filter(
    (b) => b.is_void === 1 || b.sisa_tagihan <= 0.009,
  );

  return {
    bills: normalized,
    billsById: billsById,
    activeBills: activeBills,
    settledBills: settledBills,
    totalNominal: totalNominal,
    totalSisa: totalSisa,
    totalTerbayar: keuRound2(Math.max(0, totalNominal - totalSisa)),
  };
}

function computeAutoAllocations(nominalBayar) {
  let remaining = Math.max(0, keuRound2(keuToNumber(nominalBayar)));
  const allocs = {};
  const order = [];

  keuAllocState.activeBills.forEach((bill) => {
    if (remaining <= 0.009) {
      allocs[bill.id_keuangan] = 0;
      return;
    }
    const take = keuRound2(Math.min(remaining, bill.sisa_tagihan));
    allocs[bill.id_keuangan] = take;
    if (take > 0.009) {
      order.push(bill.id_keuangan);
      remaining = keuRound2(remaining - take);
    }
  });

  return { allocs, order };
}

function distributeManualByOrder(nominalBayar, priorityOrder) {
  let remaining = Math.max(0, keuRound2(keuToNumber(nominalBayar)));
  const allocs = {};
  const seen = {};

  (Array.isArray(priorityOrder) ? priorityOrder : []).forEach((rawId) => {
    const id = Number(rawId);
    if (!id || seen[id]) return;
    seen[id] = true;
    const bill = keuAllocState.billsById[id];
    if (!bill || bill.is_void === 1 || bill.sisa_tagihan <= 0.009) return;

    if (remaining <= 0.009) {
      allocs[id] = 0;
      return;
    }
    const take = keuRound2(Math.min(remaining, bill.sisa_tagihan));
    allocs[id] = take;
    remaining = keuRound2(remaining - take);
  });

  return allocs;
}

function getKeuAllocTotal() {
  let sum = 0;
  keuAllocState.activeBills.forEach((bill) => {
    sum = keuRound2(sum + Math.max(0, keuToNumber(keuAllocState.allocations[bill.id_keuangan] || 0)));
  });
  return sum;
}

function getOrderedAllocatedTagihanList() {
  const list = [];
  const seen = {};

  if (keuAllocState.mode === "manual") {
    keuAllocState.manualPriorityOrder.forEach((id) => {
      const numId = Number(id);
      if (!numId || seen[numId]) return;
      seen[numId] = true;
      const alloc = keuRound2(keuAllocState.allocations[numId] || 0);
      if (alloc > 0.009 && keuAllocState.billsById[numId]) {
        list.push({ id_keuangan: numId, nominal_alokasi: alloc });
      }
    });
  }

  keuAllocState.activeBills.forEach((bill) => {
    const numId = bill.id_keuangan;
    if (seen[numId]) return;
    const alloc = keuRound2(keuAllocState.allocations[numId] || 0);
    if (alloc > 0.009) {
      seen[numId] = true;
      list.push({ id_keuangan: numId, nominal_alokasi: alloc });
    }
  });

  return list;
}

function syncHiddenBtFor() {
  const selectEl = $("#bt-for");
  if (!selectEl.length) return;

  const selectedList = getOrderedAllocatedTagihanList();
  const selectedIds = {};
  selectedList.forEach((item) => {
    selectedIds[item.id_keuangan] = true;
  });

  let optHtml = "";
  selectedList.forEach((item) => {
    const bill = keuAllocState.billsById[item.id_keuangan];
    if (bill) {
      optHtml += `<option value="${bill.id_keuangan}" selected>${keuEscapeHtml(bill.berita_acara)}</option>`;
    }
  });
  keuAllocState.activeBills.forEach((bill) => {
    if (!selectedIds[bill.id_keuangan]) {
      optHtml += `<option value="${bill.id_keuangan}">${keuEscapeHtml(bill.berita_acara)}</option>`;
    }
  });

  selectEl.html(optHtml);
}

function syncTagihanAllocationUI(sourceInputEl = null) {
  const nominalBayar = keuRound2(removeComma($("#bt-bayar_tagihan_um").val()));
  const totalAlloc = getKeuAllocTotal();
  const remainingUnallocated = keuRound2(nominalBayar - totalAlloc);

  const isManual = keuAllocState.mode === "manual";
  const badgeEl = $("#keu-alloc-mode-badge");
  const hintEl = $("#keu-alloc-mode-hint");
  if (badgeEl.length) {
    badgeEl
      .toggleClass("is-auto", !isManual)
      .toggleClass("is-manual", isManual)
      .html(
        isManual
          ? '<i class="fas fa-hand-pointer mr-25"></i>Manual Override'
          : '<i class="fas fa-magic mr-25"></i>Otomatis (Urut Jatuh Tempo)',
      );
  }
  if (hintEl.length) {
    hintEl.text(
      isManual
        ? "Urutan centang menentukan prioritas alokasi. Anda juga dapat mengisi nominal per tagihan."
        : "Nominal otomatis dialokasikan berurutan dari jatuh tempo paling awal. Centang atau ubah nominal baris untuk prioritas manual.",
    );
  }

  $("#btn-keu-reset-auto").toggleClass("d-none", !isManual);

  const hasRoomInAnyBill = keuAllocState.activeBills.some((bill) => {
    const cur = keuRound2(keuAllocState.allocations[bill.id_keuangan] || 0);
    return bill.sisa_tagihan - cur > 0.009;
  });
  $("#btn-keu-alloc-remaining").toggleClass(
    "d-none",
    !(isManual && remainingUnallocated > 0.009 && hasRoomInAnyBill),
  );

  $("#keu-alloc-total-text").text("Rp " + num_format(totalAlloc));
  const remEl = $("#keu-alloc-remaining-text");
  remEl.text("Rp " + num_format(remainingUnallocated));
  remEl.toggleClass("is-ok", Math.abs(remainingUnallocated) <= 0.01);
  remEl.toggleClass("is-warn", Math.abs(remainingUnallocated) > 0.01);

  $("#btn-keu-lunasi-sisa").prop("disabled", state.sisa_cicilan <= 0.009);

  $("#tb-data-tagihan .keu-alloc-row").each(function () {
    const rowEl = $(this);
    const id = Number(rowEl.data("id"));
    const bill = keuAllocState.billsById[id];
    if (!bill) return;

    const alloc = keuRound2(keuAllocState.allocations[id] || 0);
    const orderIdx = isManual ? keuAllocState.manualPriorityOrder.indexOf(id) : -1;
    const isChecked = alloc > 0.009 || (isManual && orderIdx !== -1);

    rowEl.toggleClass("is-selected", isChecked);
    rowEl.find(".keu-alloc-check").prop("checked", isChecked);

    const orderChip = rowEl.find(".keu-alloc-order-chip");
    if (isManual && orderIdx !== -1) {
      orderChip.text("#" + (orderIdx + 1)).removeClass("d-none");
    } else {
      orderChip.addClass("d-none").text("");
    }

    const inputEl = rowEl.find(".keu-tagihan-alloc-input")[0];
    if (inputEl && inputEl !== sourceInputEl) {
      $(inputEl).val(alloc > 0.009 ? num_format(alloc) : "");
    }

    const previewEl = rowEl.find(".keu-alloc-preview-slot");
    if (alloc > bill.sisa_tagihan + 0.009) {
      previewEl.html(
        `<span class="keu-badge-semantic is-error">Melebihi sisa (Maks Rp ${num_format(bill.sisa_tagihan)})</span>`,
      );
    } else if (alloc > 0.009 && alloc >= bill.sisa_tagihan - 0.009) {
      previewEl.html(
        '<span class="keu-badge-semantic is-akan-lunas"><i class="fas fa-check-circle mr-25"></i>AKAN LUNAS</span>',
      );
    } else if (alloc > 0.009) {
      const sisaAfter = keuRound2(Math.max(0, bill.sisa_tagihan - alloc));
      previewEl.html(
        `<span class="keu-badge-semantic is-parsial">PARSIAL &bull; Sisa Rp ${num_format(sisaAfter)}</span>`,
      );
    } else {
      previewEl.empty();
    }
  });

  syncHiddenBtFor();
}

function recomputeTagihanAllocations(nominalBayar, sourceInputEl = null) {
  const effectiveNominal = Math.max(0, keuRound2(keuToNumber(nominalBayar)));
  if (keuAllocState.mode === "manual") {
    keuAllocState.allocations = distributeManualByOrder(
      effectiveNominal,
      keuAllocState.manualPriorityOrder,
    );
  } else {
    const res = computeAutoAllocations(effectiveNominal);
    keuAllocState.allocations = res.allocs;
  }
  syncTagihanAllocationUI(sourceInputEl);
}

function renderTagihanListHtml() {
  const container = $("#tb-data-tagihan");
  if (!container.length) return;

  let html = "";
  if (keuAllocState.activeBills.length === 0) {
    html += `
      <div class="keu-settled-row">
        <span class="text-muted small font-weight-bold">
          <i class="fas fa-check-circle text-success mr-25"></i>Tidak ada tagihan aktif yang belum lunas.
        </span>
      </div>`;
  } else {
    keuAllocState.activeBills.forEach((bill) => {
      const isUm = bill.status.toUpperCase() === "UM";
      const catBadge = isUm
        ? '<span class="keu-alloc-cat-badge is-um">UM</span>'
        : '<span class="keu-alloc-cat-badge is-bb">BB / Biaya Lain</span>';
      const statusBadge = bill.status_bayar === "parsial"
        ? '<span class="keu-badge-semantic is-parsial">PARSIAL</span>'
        : '<span class="keu-badge-semantic is-belum">BELUM LUNAS</span>';
      const paidPct = bill.nominal > 0
        ? Math.max(0, Math.min(100, (bill.nominal_terbayar / bill.nominal) * 100))
        : 0;
      const miniProgress = bill.status_bayar === "parsial" || bill.nominal_terbayar > 0.009
        ? `<div class="keu-alloc-mini-progress" title="Terbayar ${paidPct.toFixed(0)}%">
             <div class="keu-alloc-mini-progress-fill" style="width:${paidPct}%"></div>
           </div>`
        : "";

      html += `
        <div class="keu-alloc-row" data-id="${bill.id_keuangan}">
          <div class="keu-alloc-row-main">
            <div class="keu-alloc-check-wrap">
              <input type="checkbox" class="keu-alloc-check" id="keu-alloc-check-${bill.id_keuangan}" data-id="${bill.id_keuangan}" aria-label="Pilih ${keuEscapeAttribute(bill.berita_acara)}">
            </div>
            <div class="keu-alloc-info">
              <div class="keu-alloc-title-line">
                <span class="keu-alloc-order-chip d-none"></span>
                <label class="keu-alloc-title mb-0" for="keu-alloc-check-${bill.id_keuangan}">${keuEscapeHtml(bill.berita_acara)}</label>
                ${catBadge}
                ${statusBadge}
              </div>
              <div class="keu-alloc-meta-line">
                <span><i class="far fa-calendar-alt mr-25"></i>JT: <strong>${keuEscapeHtml(keuFormatDate(bill.jatuh_tempo_tgl))}</strong></span>
                <span>Tagihan: <strong>Rp ${num_format(bill.nominal)}</strong></span>
                <span>Terbayar: <strong class="text-success">Rp ${num_format(bill.nominal_terbayar)}</strong></span>
                <span>Sisa: <strong class="text-danger">Rp ${num_format(bill.sisa_tagihan)}</strong></span>
              </div>
              ${miniProgress}
            </div>
          </div>
          <div class="keu-alloc-row-control">
            <div class="input-group input-group-sm keu-alloc-input-group">
              <div class="input-group-prepend">
                <span class="input-group-text">Rp</span>
              </div>
              <input type="text" inputmode="decimal"
                class="form-control form-control-sm num keu-tagihan-alloc-input"
                id="keu-tagihan-alloc-${bill.id_keuangan}"
                data-id="${bill.id_keuangan}"
                placeholder="0"
                aria-label="Nominal alokasi ${keuEscapeAttribute(bill.berita_acara)}">
            </div>
            <div class="keu-alloc-preview-slot"></div>
          </div>
        </div>`;
    });
  }

  if (keuAllocState.settledBills.length > 0) {
    const defaultOpen = keuAllocState.activeBills.length === 0 || keuAllocState.settledExpanded;
    keuAllocState.settledExpanded = defaultOpen;
    const settledRows = keuAllocState.settledBills
      .map((bill) => {
        const isVoid = bill.is_void === 1;
        const badge = isVoid
          ? `<span class="keu-badge-semantic is-void" title="${keuEscapeAttribute(bill.void_reason)}">VOID</span>`
          : '<span class="keu-badge-semantic is-lunas">LUNAS</span>';
        const voidNote = isVoid && bill.void_reason
          ? `<div class="text-danger small mt-25">Alasan void: ${keuEscapeHtml(bill.void_reason)}</div>`
          : "";
        return `
          <div class="keu-settled-row ${isVoid ? "is-void" : ""}">
            <div>
              <div class="keu-settled-title">${keuEscapeHtml(bill.berita_acara)}</div>
              <div class="keu-settled-meta">
                JT: ${keuEscapeHtml(keuFormatDate(bill.jatuh_tempo_tgl))} &bull; Nominal: Rp ${num_format(bill.nominal)}
              </div>
              ${voidNote}
            </div>
            <div>${badge}</div>
          </div>`;
      })
      .join("");

    html += `
      <div class="keu-settled-collapse-wrap">
        <button type="button" class="keu-settled-toggle-btn" id="btn-keu-toggle-settled" aria-expanded="${defaultOpen ? "true" : "false"}">
          <span><i class="fas fa-archive mr-50"></i>Lihat ${keuAllocState.settledBills.length} tagihan sudah lunas / void</span>
          <i class="fas ${defaultOpen ? "fa-chevron-up" : "fa-chevron-down"} keu-settled-chevron"></i>
        </button>
        <div id="keu-settled-list" class="keu-settled-list ${defaultOpen ? "" : "d-none"}">
          ${settledRows}
        </div>
      </div>`;
  }

  container.html(html);
}

function loadTableTagihan(tg) {
  const normalized = normalizeTagihanRows(tg);
  keuAllocState.bills = normalized.bills;
  keuAllocState.billsById = normalized.billsById;
  keuAllocState.activeBills = normalized.activeBills;
  keuAllocState.settledBills = normalized.settledBills;

  state.total_cicilan = normalized.totalNominal;
  state.sisa_cicilan = normalized.totalSisa;
  state.sudah_bayar = normalized.totalTerbayar;

  // Pertahankan manualPriorityOrder hanya untuk tagihan yang masih aktif
  keuAllocState.manualPriorityOrder = keuAllocState.manualPriorityOrder.filter((id) => {
    const b = keuAllocState.billsById[id];
    return !!(b && b.is_void !== 1 && b.sisa_tagihan > 0.009);
  });

  $("#keu-payment-summary-section").html(
    renderKeuPaymentSummary(state.total_cicilan, state.sudah_bayar),
  );

  renderTagihanListHtml();

  const currentPay = removeComma($("#bt-bayar_tagihan_um").val());
  recomputeTagihanAllocations(Math.min(currentPay, state.sisa_cicilan));
}

function loadLogPembayaran(lp) {
  if (!loaded["keu_sb"]) {
    loadKeuSB(keu_sb);
  }
  $("#tb-data-log_pembayaran").html("");
  let t = "",
    tot_lp = 0,
    no = 1;

  const canonicalBookingId = String(keu_booking?.id_pembayaran || "");
  const proyekId = (typeof dt_proyek !== "undefined" && dt_proyek && dt_proyek["id_proyek"])
    || (typeof activeProyekId === "function" && activeProyekId())
    || "";

  $.each(lp, function (k, v) {
    if (canonicalBookingId && String(v.id_pembayaran) === canonicalBookingId && !keu_booking?.is_promo) return;
    let detail = Array.isArray(v.detail) ? v.detail : [];
    let item = "";
    $.each(detail, function (k2, v2) {
      item += `<strong>${keuEscapeHtml(v2.item)}</strong>: Rp. ${num_format(v2.nominal)}<br>`;
    });

    const tagihanAllocs = Array.isArray(v.tagihan_allocations) ? v.tagihan_allocations : [];
    const tagihanAllocSummary = tagihanAllocs.length > 0
      ? `<div class="keu-log-alloc-summary"><strong>Alokasi Tagihan:</strong> ${tagihanAllocs
          .map((a) => `${keuEscapeHtml(a.berita_acara || "-")} (Rp ${num_format(keuToNumber(a.nominal_alokasi))})`)
          .join(", ")}</div>`
      : "";

    tot_lp += parseInt(v.nominal, 10) || 0;
    t += `
      <tr>
        <td>${no}</td>
        <td>${format_date(v.tanggal_bayar)}</td>
        <td style="text-align:right">${num_format(v.nominal)}</td>
        <td class="text-left">Untuk Pembayaran: ${
          keuEscapeHtml(v.payment_type || "-")
        }<br>Dengan Detail: <br>${item}${tagihanAllocSummary}</td>
        <td>
          ${keuEscapeHtml(v.username || "-")}<br/>
          ${format_datetime(v.created_at)}
        </td>
        <td>
          <div class="btn-group">
            <button
              type="button"
              class="btn btn-outline-primary waves-effect btn-sm"
              onclick="printRiwayatBayar('${keuEscapeAttribute(v.id_pembayaran)}', '${keuEscapeAttribute(v.id_mkdt)}', '${keuEscapeAttribute(proyekId)}')"
            >
              <i class="fa fa-print"></i>
            </button>

            <button
              type="button"
              class="btn btn-outline-danger waves-effect btn-sm"
              onclick="removeRiwayatBayar('${keuEscapeAttribute(v.id_pembayaran)}')"
            >
              <i class="fa fa-trash"></i>
            </button>
          </div>
        </td>
      </tr>
    `;
    no++;
  });

  t +=
    "<tr>" +
    "<th colspan='2'>Total</th>" +
    "<th style='text-align:right'>" +
    num_format(tot_lp) +
    "</th>" +
    "<th colspan='3'></th>" +
    "<tr>";

  $("#tb-data-log_pembayaran").append($(t).hide().slideDown(2000));
}

function printRiwayatBayar(ee, e2, e3) {
  $("#btnDetail").off("click");
  $("#btnUangMuka").off("click");
  Swal.fire({
    title: "Pilih Jenis Kuitansi",
    text: "Silakan pilih jenis cetakan yang ingin dibuat:",
    showCancelButton: true,
    showConfirmButton: false,
    cancelButtonText: "Batal",
    html: `
    <div class="d-grid gap-2">
      <button id="btnDetail" class="swal2-confirm swal2-styled" style="background:#0d6efd">
        Kuitansi Detail
      </button>
      <button id="btnUangMuka" class="swal2-confirm swal2-styled" style="background:#198754">
        Kuitansi Uang Muka
      </button>
    </div>
  `,
  });
  $("#btnDetail").on("click", function () {
    Swal.close();
    var myWindow = window.open(
      base_url + `pembayaran/kuitansi/cetak?e=${ee}&e2=${e2}&e3=${e3}`,
      "_blank",
      "top=100,left=300,width=700,height=600",
    );
    setTimeout(function () {
      myWindow.focus();
    }, 1000);
  });
  $("#btnUangMuka").on("click", function () {
    Swal.close();
    var myWindow = window.open(
      base_url + `pembayaran/kuitansi-um/cetak?e=${ee}&e2=${e2}&e3=${e3}`,
      "_blank",
      "top=100,left=300,width=700,height=600",
    );
    setTimeout(function () {
      myWindow.focus();
    }, 1000);
  });
}

function removeRiwayatBayar(e) {
  Swal.fire({
    title: "Hapus Data?",
    text: "Apakah anda yakin akan menghapus data?",
    // type: 'warning',
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Ya!",
    confirmButtonClass: "btn btn-primary",
    cancelButtonClass: "btn btn-danger ml-1",
    buttonsStyling: !1,
  }).then(function (t) {
    if (t.value) {
      $.ajax({
        url: base_url + "pembayaran/hapus",
        type: "post",
        data: {
          [csrfName]: csrfHash,
          id_pembayaran: e,
        },
        dataType: "json",
        beforeSend: function () {
          $("#loading").removeClass("hidden");
        },
        success: function (r) {
          $("#loading").addClass("hidden");
          csrfHash = r.token;
          if (r.success) {
            Swal.fire({
              //position: 'bottom-end',
              icon: "success",
              title: r.messages,
              showConfirmButton: false,
              timer: 1500,
            }).then(function () {
              refreshKeuanganModal(false);
              syncTagihanViewsAfterBookingChange();
            });
          } else {
            Swal.fire({
              //position: 'bottom-end',
              icon: "error",
              title: r.messages,
              showConfirmButton: false,
              timer: 1500,
            });
          }
        },
        error: function (e) {
          $("#loading").addClass("hidden");
          Swal.fire({
            //position: 'bottom-end',
            icon: "error",
            title: "Terjadi Kesalahan",
            showConfirmButton: true,
            // timer: 1500
          });
        },
      });
    }
  });
}

function save_keuangan(e = "") {
  if (keuSubmitInProgress) return;

  syncHiddenBtFor();

  let nominal = keuRound2(removeComma($("#bt-bayar_tagihan_um").val()));
  let tanggal = $("#bt-tanggal_bayar_um").val();

  if (tanggal == "") {
    Swal.fire({
      icon: "warning",
      title: "Peringatan",
      text: "Tanggal pembayaran belum diisi",
      showConfirmButton: false,
      timer: 1500,
    }).then(() => {
      $("#bt-tanggal_bayar_um").focus();
    });
    return;
  }
  if (nominal <= 0 || isNaN(nominal)) {
    Swal.fire({
      icon: "warning",
      title: "Peringatan",
      text: "Nominal pembayaran belum diisi",
      showConfirmButton: false,
      timer: 1500,
    }).then(() => {
      $("#bt-bayar_tagihan_um").focus();
    });
    return;
  }

  const tagihanAllocList = getOrderedAllocatedTagihanList();
  const totalTagihanAlloc = tagihanAllocList.reduce(
    (sum, row) => keuRound2(sum + keuToNumber(row.nominal_alokasi)),
    0,
  );

  for (let i = 0; i < tagihanAllocList.length; i++) {
    const allocItem = tagihanAllocList[i];
    const bill = keuAllocState.billsById[allocItem.id_keuangan];
    if (bill && allocItem.nominal_alokasi > bill.sisa_tagihan + 0.01) {
      Swal.fire({
        icon: "warning",
        title: "Alokasi Melebihi Sisa Tagihan",
        text: `Nominal alokasi untuk "${bill.berita_acara}" melebihi sisa tagihan (Rp ${num_format(bill.sisa_tagihan)}).`,
      }).then(() => {
        const el = document.getElementById("keu-tagihan-alloc-" + bill.id_keuangan);
        if (el) el.focus();
      });
      return;
    }
  }

  if (tagihanAllocList.length === 0 || Math.abs(totalTagihanAlloc - nominal) > 0.01) {
    Swal.fire({
      icon: "warning",
      title: "Alokasi Tagihan Belum Sesuai",
      text: `Total alokasi ke daftar tagihan (Rp ${num_format(totalTagihanAlloc)}) harus sama dengan nominal pembayaran (Rp ${num_format(nominal)}).`,
    }).then(() => {
      const el = document.getElementById("tb-data-tagihan");
      if (el) el.scrollIntoView({ behavior: "smooth", block: "center" });
    });
    return;
  }

  let total = 0;
  $(".item-alokasi").each(function () {
    total = keuRound2(total + removeComma($(this).val()));
  });

  if (Math.abs(total - nominal) > 0.01) {
    Swal.fire({
      icon: "warning",
      title: "Peringatan",
      text: "Total alokasi pos biaya tidak sesuai dengan nominal pembayaran",
      showConfirmButton: false,
      timer: 1800,
    }).then(() => {
      $("#bt-bayar_tagihan_um").focus();
    });
    return;
  }

  keuSubmitInProgress = true;
  simpanBtn(".add-form-btn-keuangan", true);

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
      let text_um = [];

      $("#bt-for option:selected").each(function () {
        text_um.push($(this).text());
      });

      text_um = text_um.join(";");
      text_um = text_um != "" ? text_um + ";" : text_um;

      let text_bb = [];

      $("#bt-for_bb option:selected").each(function () {
        text_bb.push($(this).text());
      });

      text_bb = text_bb.join(";");
      text_bb = text_bb != "" ? text_bb + ";" : text_bb;

      const allocModePayload = keuAllocState.mode === "manual" ? "manual" : "auto";
      const allocJsonPayload = JSON.stringify(tagihanAllocList);

      $.ajax({
        url: base_url + "pembayaran/simpan",
        type: "post",
        data:
          $("#fm-keuangan").serialize() +
          "&" +
          encodeURIComponent(csrfName) +
          "=" +
          encodeURIComponent(csrfHash) +
          "&text_um=" +
          encodeURIComponent(text_um) +
          "&text_bb=" +
          encodeURIComponent(text_bb) +
          "&e=" +
          encodeURIComponent(e) +
          "&cis_lunas=" +
          encodeURIComponent($("#is_lunas").prop("checked")) +
          "&allocation_mode=" +
          encodeURIComponent(allocModePayload) +
          "&tagihan_allocations=" +
          encodeURIComponent(allocJsonPayload),
        dataType: "json",
        success: function (r) {
          if (r && r.token) csrfHash = r.token;
          if (r && r.status === true) {
            swal("success", r.message);

            // Berhasil disimpan: reset mode & refresh konten modal di tempat.
            resetKeuAllocState();
            refreshKeuanganModal(true);

            syncTagihanViewsAfterBookingChange();
          } else {
            swal("error", (r && (r.message || r.messages)) || "Terjadi kesalahan");
          }
          keuSubmitInProgress = false;
          simpanBtn(".add-form-btn-keuangan", false);
        },
        error: function (xhr, f, g) {
          const resp = xhr && xhr.responseJSON ? xhr.responseJSON : null;
          if (resp && resp.token) csrfHash = resp.token;
          keuSubmitInProgress = false;
          simpanBtn(".add-form-btn-keuangan", false);
          swal("error", (resp && (resp.message || resp.messages)) || g || "Terjadi kesalahan");
        },
      });
    } else {
      keuSubmitInProgress = false;
      simpanBtn(".add-form-btn-keuangan", false);
      return false;
    }
  });
}

function bindTagihanAllocationEvents() {
  $("#bt-bayar_tagihan_um")
    .off(".tagihanAlloc")
    .on("input.tagihanAlloc", function () {
      keuAllocState.nominalAutoFromChecks = false;
      showKeuAllocInlineMsg("");
      const rawNominal = keuToNumber($(this).val());
      const maxSisa = Math.max(0, keuRound2(state.total_cicilan - state.sudah_bayar));
      recomputeTagihanAllocations(Math.min(rawNominal, maxSisa));
      setAlokasi();
    })
    .on("change.tagihanAlloc", function () {
      keuAllocState.nominalAutoFromChecks = false;
      ubahMaksNominal("#bt-bayar_tagihan_um");
      const cappedNominal = removeComma($("#bt-bayar_tagihan_um").val());
      recomputeTagihanAllocations(cappedNominal);
    });

  $("#btn-keu-lunasi-sisa")
    .off(".tagihanAlloc")
    .on("click.tagihanAlloc", function () {
      const sisaTotal = Math.max(0, keuRound2(state.total_cicilan - state.sudah_bayar));
      if (sisaTotal <= 0.009) return;
      keuAllocState.nominalAutoFromChecks = false;
      showKeuAllocInlineMsg("");
      $("#bt-bayar_tagihan_um").val(sisaTotal).keyup();
      recomputeTagihanAllocations(sisaTotal);
      setAlokasi();
    });

  $("#btn-keu-reset-auto")
    .off(".tagihanAlloc")
    .on("click.tagihanAlloc", function () {
      keuAllocState.mode = "auto";
      keuAllocState.manualPriorityOrder = [];
      keuAllocState.nominalAutoFromChecks = false;
      showKeuAllocInlineMsg("");
      const maxSisa = Math.max(0, keuRound2(state.total_cicilan - state.sudah_bayar));
      const nominalBayar = Math.min(removeComma($("#bt-bayar_tagihan_um").val()), maxSisa);
      recomputeTagihanAllocations(nominalBayar);
    });

  $("#btn-keu-alloc-remaining")
    .off(".tagihanAlloc")
    .on("click.tagihanAlloc", function () {
      const nominalBayar = keuRound2(removeComma($("#bt-bayar_tagihan_um").val()));
      let remaining = keuRound2(nominalBayar - getKeuAllocTotal());
      if (remaining <= 0.009) return;

      keuAllocState.mode = "manual";
      keuAllocState.nominalAutoFromChecks = false;
      showKeuAllocInlineMsg("");

      // Penuhi sisa ruang pada tagihan yang sudah ada di prioritas manual dulu
      keuAllocState.manualPriorityOrder.forEach((id) => {
        if (remaining <= 0.009) return;
        const bill = keuAllocState.billsById[id];
        if (!bill || bill.is_void === 1) return;
        const cur = keuRound2(keuAllocState.allocations[id] || 0);
        const room = keuRound2(Math.max(0, bill.sisa_tagihan - cur));
        if (room > 0.009) {
          const add = keuRound2(Math.min(remaining, room));
          keuAllocState.allocations[id] = keuRound2(cur + add);
          remaining = keuRound2(remaining - add);
        }
      });

      // Lanjutkan FIFO ke tagihan aktif lain yang belum masuk prioritas
      keuAllocState.activeBills.forEach((bill) => {
        if (remaining <= 0.009) return;
        const id = bill.id_keuangan;
        const cur = keuRound2(keuAllocState.allocations[id] || 0);
        const room = keuRound2(Math.max(0, bill.sisa_tagihan - cur));
        if (room > 0.009) {
          const add = keuRound2(Math.min(remaining, room));
          keuAllocState.allocations[id] = keuRound2(cur + add);
          if (keuAllocState.manualPriorityOrder.indexOf(id) === -1) {
            keuAllocState.manualPriorityOrder.push(id);
          }
          remaining = keuRound2(remaining - add);
        }
      });

      syncTagihanAllocationUI();
    });

  $("#tb-data-tagihan")
    .off(".tagihanAlloc")
    .on("change.tagihanAlloc", ".keu-alloc-check", function () {
      const id = Number($(this).data("id"));
      const checked = $(this).is(":checked");
      let nominalBayar = keuRound2(removeComma($("#bt-bayar_tagihan_um").val()));
      showKeuAllocInlineMsg("");

      if (keuAllocState.mode === "auto") {
        keuAllocState.mode = "manual";
        keuAllocState.manualPriorityOrder = keuAllocState.activeBills
          .filter((b) => keuRound2(keuAllocState.allocations[b.id_keuangan] || 0) > 0.009)
          .map((b) => b.id_keuangan);
      }

      if (checked) {
        if (keuAllocState.manualPriorityOrder.indexOf(id) === -1) {
          keuAllocState.manualPriorityOrder.push(id);
        }
      } else {
        keuAllocState.manualPriorityOrder = keuAllocState.manualPriorityOrder.filter(
          (itemId) => itemId !== id,
        );
      }

      if (nominalBayar <= 0.009 || keuAllocState.nominalAutoFromChecks) {
        keuAllocState.nominalAutoFromChecks = keuAllocState.manualPriorityOrder.length > 0;
        const sumChecked = keuAllocState.manualPriorityOrder.reduce((sum, itemId) => {
          const bill = keuAllocState.billsById[itemId];
          return bill ? keuRound2(sum + bill.sisa_tagihan) : sum;
        }, 0);
        $("#bt-bayar_tagihan_um").val(sumChecked > 0 ? sumChecked : "").keyup();
        nominalBayar = sumChecked;
        setAlokasi();
      }

      recomputeTagihanAllocations(nominalBayar);
    })
    .on("input.tagihanAlloc", ".keu-tagihan-alloc-input", function () {
      const id = Number($(this).data("id"));
      const bill = keuAllocState.billsById[id];
      if (!bill) return;

      if (keuAllocState.mode === "auto") {
        keuAllocState.mode = "manual";
        keuAllocState.manualPriorityOrder = keuAllocState.activeBills
          .filter((b) => keuRound2(keuAllocState.allocations[b.id_keuangan] || 0) > 0.009)
          .map((b) => b.id_keuangan);
      }

      keuAllocState.nominalAutoFromChecks = false;
      const rawVal = Math.max(0, keuRound2(keuToNumber($(this).val())));
      keuAllocState.allocations[id] = rawVal;

      if (rawVal > 0.009) {
        if (keuAllocState.manualPriorityOrder.indexOf(id) === -1) {
          keuAllocState.manualPriorityOrder.push(id);
        }
      } else {
        keuAllocState.manualPriorityOrder = keuAllocState.manualPriorityOrder.filter(
          (itemId) => itemId !== id,
        );
      }

      syncTagihanAllocationUI(this);
    })
    .on("change.tagihanAlloc", ".keu-tagihan-alloc-input", function () {
      const id = Number($(this).data("id"));
      const bill = keuAllocState.billsById[id];
      if (!bill) return;

      let val = Math.max(0, keuRound2(keuToNumber($(this).val())));
      const nominalBayar = keuRound2(removeComma($("#bt-bayar_tagihan_um").val()));

      if (nominalBayar <= 0.009) {
        if (val > bill.sisa_tagihan + 0.009) {
          val = bill.sisa_tagihan;
          showKeuAllocInlineMsg(
            `Nominal alokasi untuk ${bill.berita_acara} melebihi sisa tagihan, disesuaikan ke Rp ${num_format(val)}.`,
          );
        } else {
          showKeuAllocInlineMsg("");
        }
        keuAllocState.allocations[id] = val;
        if (val > 0.009) {
          if (keuAllocState.manualPriorityOrder.indexOf(id) === -1) {
            keuAllocState.manualPriorityOrder.push(id);
          }
        } else {
          keuAllocState.manualPriorityOrder = keuAllocState.manualPriorityOrder.filter(
            (itemId) => itemId !== id,
          );
        }
        const totalAlloc = getKeuAllocTotal();
        $("#bt-bayar_tagihan_um").val(totalAlloc > 0 ? totalAlloc : "").keyup();
        setAlokasi();
      } else {
        let otherTotal = 0;
        keuAllocState.activeBills.forEach((b) => {
          if (b.id_keuangan !== id) {
            otherTotal = keuRound2(otherTotal + Math.max(0, keuToNumber(keuAllocState.allocations[b.id_keuangan] || 0)));
          }
        });
        const available = keuRound2(Math.max(0, nominalBayar - otherTotal));
        const maxAllowed = keuRound2(Math.min(bill.sisa_tagihan, available));

        if (val > bill.sisa_tagihan + 0.009) {
          val = maxAllowed;
          showKeuAllocInlineMsg(
            `Nominal alokasi melebihi sisa tagihan ${bill.berita_acara}, disesuaikan ke maks. Rp ${num_format(val)}.`,
          );
        } else if (val > available + 0.009) {
          val = maxAllowed;
          showKeuAllocInlineMsg(
            `Total alokasi melebihi nominal pembayaran, disesuaikan ke sisa tersedia (Rp ${num_format(val)}).`,
          );
        } else {
          showKeuAllocInlineMsg("");
        }

        keuAllocState.allocations[id] = Math.max(0, val);
        if (val > 0.009) {
          if (keuAllocState.manualPriorityOrder.indexOf(id) === -1) {
            keuAllocState.manualPriorityOrder.push(id);
          }
        } else {
          keuAllocState.manualPriorityOrder = keuAllocState.manualPriorityOrder.filter(
            (itemId) => itemId !== id,
          );
        }
      }

      $(this).val(val > 0.009 ? val : "").keyup();
      syncTagihanAllocationUI();
    })
    .on("click.tagihanAlloc", "#btn-keu-toggle-settled", function () {
      keuAllocState.settledExpanded = !keuAllocState.settledExpanded;
      $("#keu-settled-list").toggleClass("d-none", !keuAllocState.settledExpanded);
      $(this).attr("aria-expanded", keuAllocState.settledExpanded ? "true" : "false");
      $(this)
        .find(".keu-settled-chevron")
        .toggleClass("fa-chevron-up", keuAllocState.settledExpanded)
        .toggleClass("fa-chevron-down", !keuAllocState.settledExpanded);
    });
}

$(function () {
  bindTagihanAllocationEvents();
  $("#log_pembayaran-tab")
    .off("shown.bs.tab.tagihanBayarModal")
    .on("shown.bs.tab.tagihanBayarModal", function () {
      loadKeuanganRiwayatLazy();
    });
});

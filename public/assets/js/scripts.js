let loadmore = 0;
//load infinite scroll
var offset = 5; // Halaman awal
var start = 0;
var isLoading = false;
// palidasi manual
function palid(id, val, msg) {
    const $el = $("#" + id);

    // 1. Keamanan: Cek apakah elemen benar-benar ada di DOM
    if ($el.length === 0) {
        console.warn("[palid] Warning: Elemen tidak ditemukan (#" + id + ")");
        return true;
    }

    let elValue = $el.val();

    // 2. Mencegah bypass validasi yang hanya berisi spasi kosong (misal: "   ")
    if (typeof elValue === 'string') {
        elValue = elValue.trim();
    }

    // 3. Loose equality (==) tetap dipertahankan karena kompatibilitas dengan legacy code (null, "", 0)
    if (elValue == val) {
        Swal.fire({
            icon: 'error',
            title: msg,
            showConfirmButton: false,
            // timer: 1500
        });

        // 4. UX: Otomatis memfokuskan kursor ke input yang gagal divalidasi
        $el.focus();

        return false;
    }

    return true;
}

function initSigappModalStacking(attempt = 0) {
  if (window.SIGAPP_MODAL_STACKING_READY) {
    return;
  }

  if (!window.jQuery || !$.fn.modal) {
    if (attempt < 20) {
      window.setTimeout(() => initSigappModalStacking(attempt + 1), 100);
    }
    return;
  }

  window.SIGAPP_MODAL_STACKING_READY = true;

  $(document).on("show.bs.modal", ".modal", function () {
    const zIndex = 1050 + ($(".modal.show").not(this).length * 20);
    $(this).css("z-index", zIndex);

    window.setTimeout(() => {
      $(".modal-backdrop")
        .not(".sigapp-modal-stack")
        .last()
        .css("z-index", zIndex - 10)
        .addClass("sigapp-modal-stack");
    }, 0);
  });

  $(document).on("hidden.bs.modal", ".modal", function () {
    $(this).css("z-index", "");

    window.setTimeout(() => {
      const openModalCount = $(".modal.show").length;
      if (openModalCount > 0) {
        $("body").addClass("modal-open");
      } else {
        $(".modal-backdrop.sigapp-modal-stack").removeClass("sigapp-modal-stack").css("z-index", "");
      }
    }, 0);
  });
}

initSigappModalStacking();

(function (window, undefined) {
  "use strict";
  /*
    NOTE:
    ------
    PLACE HERE YOUR OWN JAVASCRIPT CODE IF NEEDED
    WE WILL RELEASE FUTURE UPDATES SO IN ORDER TO NOT OVERWRITE YOUR JAVASCRIPT CODE PLEASE CONSIDER WRITING YOUR SCRIPT HERE.  */
  function num_cleave() {
    $(".num")
      .toArray()
      .forEach(function (field) {
        new Cleave(field, {
          numericOnly: true,
          numeral: true,
          numeralDecimalMark: ".",
          delimiter: ",",
          numeralThousandsGroupStyle: "thousand",
        });
      });
  }
  num_cleave();

  $(document).on("keyup", ".num", function () {
    num_cleave();
    // var n = parseInt($(this).val().replace(/\D/g, ''), 10);
    // if (!isNaN(n)) {
    //   $(this).val(n.toLocaleString());
    // } else {
    //   $(this).val(0);
    // }
  });
  // $(".num").keyup(function () {
  //   var n = parseInt($(this).val().replace(/\D/g, ''), 10);
  //   if (!isNaN(n)) {
  //     $(this).val(n.toLocaleString());
  //   } else {
  //     $(this).val("");
  //   }
  // });

  //disable selection after dblclick
  document.addEventListener(
    "mousedown",
    function (event) {
      if (event.detail > 1) {
        event.preventDefault();
        // of course, you still do not know what you prevent here...
        // You could also check event.ctrlKey/event.shiftKey/event.altKey
        // to not prevent something useful.
      }
    },
    false,
  );

  initNotificationRealtimeListeners();
  window.setTimeout(loadNotificationBadge, 0);
})(window);

function resolveFileHref(src, placeholder = null) {
  if (!isNotEmpty(src)) {
    return placeholder ? base_url + placeholder : null;
  }

  src = String(src);
  if (/^(https?:)?\/\//.test(src) || src.startsWith("/")) {
    return src;
  }

  return base_url + src;
}

function setBtnHref(id, target, teks = null) {
  $(id).off("click"); // hapus semua event click sebelumnya
  if (
    target != "" &&
    target != null &&
    target != undefined &&
    target != "null"
  ) {
    teks = "Klik untuk melihat file";
    $(id).on("click", function (e) {
      e.preventDefault();
      window.open(resolveFileHref(target), "_blank");
    });
  } else {
    teks = "Berkas tidak tersedia";
    $(id).on("click", function (e) {
      e.preventDefault();
      showToast("Berkas tidak tersedia", "warning");
    });
  }
  $(id).html(teks);
}
function showToast(message, type = "primary") {
  const id = "toast-" + Date.now();
  $(".toast-container").css("z-index", 1080);

  const toastHtml = `
        <div id="${id}" class="toast" role="alert" data-delay="5000" data-autohide="true">
            <div class="toast-header bg-${type} text-white" data-bs-dismiss="toast">
                <strong class="me-auto">Info</strong>
            </div>
            <div class="toast-body">
                ${message}
            </div>
        </div>
    `;

  const container = $("#toast-container");
  container.append(toastHtml);

  const toastElement = $("#" + id);
  const toast = new bootstrap.Toast(toastElement[0], {
    delay: 5000,
  });

  toast.show();

  // Hapus dari DOM setelah selesai
  toastElement.on("hidden.bs.toast", function () {
    $(this).remove();
    $(".toast-container").css("z-index", 0);
  });
}

function num_format(e) {
  if (e == null) return e;
  if (!isNaN(e)) return e.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
  return e;
}

function removeComma(e) {
  if (e === null || e === undefined || e === "") return 0; // atau return e sesuai kebutuhan
  if (Number.isInteger(e)) return e;
  return parseFloat(e.replace(/\,/g, ""));
  //   if (typeof x === "number") return x;
  //   if (typeof x === "string")
  //     return Number(String(x).replace(/[^\d.-]/g, "")) || 0;
  //   return 0;
}
function escapeLabelAlamatHtml(value) {
  return String(value == null ? "" : value).replace(/[&<>"']/g, function (ch) {
    return {
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#039;",
    }[ch];
  });
}

function setLabelAlamat(
  nama_proyek,
  nama_jalan,
  no_kavling,
  no_tipe_rumah,
  tipe_rumah,
  dark = false,
  tipe_manual = null,
) {
  let isDark = false;
  let resolvedManual = tipe_manual;
  if (typeof dark === "boolean") {
    isDark = dark;
  } else if (typeof dark === "string") {
    resolvedManual = dark;
    isDark = typeof tipe_manual === "boolean" ? tipe_manual : false;
  }

  let text_dark = isDark ? "text-dark" : "text-light";
  const safeProyek = escapeLabelAlamatHtml(nama_proyek || "-");
  const safeJalan = escapeLabelAlamatHtml(nama_jalan || "-");
  const safeKavling = escapeLabelAlamatHtml(no_kavling || "-");
  const noTipe = String(no_tipe_rumah == null ? "" : no_tipe_rumah).trim();
  const tipeRumah = String(tipe_rumah == null ? "" : tipe_rumah).trim();
  const tipeManual = String(resolvedManual == null ? "" : resolvedManual).trim();

  let tipeLine = "";
  if (noTipe || tipeRumah) {
    if (tipeRumah && noTipe) {
      tipeLine = `Tipe ${escapeLabelAlamatHtml(tipeRumah)} (${escapeLabelAlamatHtml(noTipe)})`;
    } else {
      tipeLine = `Tipe ${escapeLabelAlamatHtml(tipeRumah || noTipe)}`;
    }
  } else {
    tipeLine = "Tipe: Belum ditetapkan";
    if (tipeManual) {
      tipeLine += ` — Rencana: ${escapeLabelAlamatHtml(tipeManual)}`;
    }
  }

  return `
   <h2 class="${text_dark}"><i class="fa-solid fa-location-pin"></i><b>${safeProyek}</b></h2>
   <p class="mb-0"> <i class="fas fa-map-marker-alt"></i> ${safeJalan}, No.${safeKavling}</p>
   <p class="mb-0"> <i class="fas fa-home"></i> ${tipeLine}</p>`;
}

function nama_bulan(e) {
  switch (e) {
    case "01":
      return "Jan";
    case "02":
      return "Feb";
    case "03":
      return "Mar";
    case "04":
      return "Apr";
    case "05":
      return "May";
    case "06":
      return "Jun";
    case "07":
      return "Jul";
    case "08":
      return "Aug";
    case "09":
      return "Sep";
    case "10":
      return "Oct";
    case "11":
      return "Nov";
    case "12":
      return "Dec";
    default:
      return "Jan";
  }
}

function format_datetime(e) {
  if (e) {
    e = e.split(" ");
    e[0] = e[0].split("-");
    e[0] = e[0][2] + " " + nama_bulan(e[0][1]) + " " + e[0][0];
    return e[0] + " " + e[1];
  } else {
    return e;
  }
}

function format_date(e) {
  if (e) {
    e = e.split("-");
    e = e[2] + " " + nama_bulan(e[1]) + " " + e[0];
    return e;
  } else if (e == null) {
    return "";
  } else {
    return e;
  }
}
function initModalListener(id) {
  const $modal = $(id);
  $modal.off("hide.bs.modal");

  $modal.on("hide.bs.modal", function (e) {
    if ($modal.data("isConfirmedClose")) {
      $modal.removeData("isConfirmedClose");
      return true;
    }

    e.preventDefault();

    Swal.fire({
      title: "Konfirmasi",
      text: "Apakah Anda yakin ingin membatalkan dan menutup form?",
      showDenyButton: true,
      confirmButtonText: "Ya",
      denyButtonText: `Tidak`,
    }).then((result) => {
      /* Read more about isConfirmed, isDenied below */
      if (result.isConfirmed) {
        $modal.data("isConfirmedClose", true);
        $modal.modal("hide");
        if (typeof state !== 'undefined') {
          if (state.status && state.status.tab) {
              state.status.tab.isClosed = true;
          }
          state.id_cashout_subkon = null;

          //
          state.mkdt = {};

          //unload data um & bb
          state.data_um = {};
          state.data_bb = {};
        }
      }
    });
  });
}
window.initModalListener = initModalListener;
window.modalInitListener = initModalListener;

function removeModalListener(id) {
  $(id).off("hide.bs.modal");
  $(id).removeData("isConfirmedClose");
}
function applyLoadingEffect(selector) {
  $(selector).addClass("input-loading");
}

function removeLoadingEffect(selector) {
  $(selector).removeClass("input-loading");
}

let loaded = [];
let tabId;
$('a[data-toggle="tab"]').on("shown.bs.tab", function (e) {
  const targetId = $(e.target).attr("href"); // ex: #profile
  tabId = targetId;
  if (targetId === "#dtt-summary" && !loaded["sm"]) {
    applyLoadingEffect(targetId);
    setTimeout(() => {
      loadSummary(dr);
      loaded["sm"] = true;
      removeLoadingEffect(targetId);
    }, 200);
  }
  if (targetId === "#dtt-hj" && !loaded["pl"]) {
    applyLoadingEffect(targetId);
    setTimeout(() => {
      loadPL(dr.pricelist);
      loadMKDT(dr.mkdt);
      removeLoadingEffect(targetId);
    }, 200);
    loaded["pl"] = true;
  }
  if (targetId === "#dt-stdetail" && !loaded["mkdt"]) {
    applyLoadingEffect(targetId);
    setTimeout(() => {
      loadMKDT(dr.mkdt);
      loadKavling(dr);
      loaded["mkdt"] = true;
      removeLoadingEffect(targetId);
    }, 200);
  }
  if (targetId === "#dt-cashout" && !loaded["co"]) {
    applyLoadingEffect(targetId);
    setTimeout(() => {
      loadCashOut(dr.cashout);
      removeLoadingEffect(targetId);
    }, 200);
    loaded["co"] = true;
  }
  if (targetId === "#dt-tagihan" && !loaded["tg"]) {
    applyLoadingEffect(targetId);
    setTimeout(() => {
      loadTagihan(dr);
      removeLoadingEffect(targetId);
    }, 200);
    loaded["tg"] = true;
  }
  if (targetId === "#dt-legal" && !loaded["lg"]) {
    applyLoadingEffect(targetId);
    setTimeout(() => {
      loadLegal(dr.legal);
      removeLoadingEffect(targetId);
    }, 200);
    loaded["lg"] = true;
  }
  if (targetId === "#dt-produksi" && !loaded["pr"]) {
    applyLoadingEffect(targetId);
    setTimeout(() => {
      loadProduksi(dr.produksi, dr.files);
      loadBayarProduksi(dr.bayar_produksi);
      removeLoadingEffect(targetId);
    }, 200);
    loaded["pr"] = true;
  }
  if (targetId === "#dt-pajak" && !loaded["pj"]) {
    loadBuktiBayarPajak(dr);
    loaded["pj"] = true;
  }
  if (targetId === "#log_pembayaran" && !loaded["keu_lp"]) {
    applyLoadingEffect(targetId);
    setTimeout(() => {
      if (typeof loadKeuanganRiwayatLazy === "function") {
        loadKeuanganRiwayatLazy(() => removeLoadingEffect(targetId));
      } else {
        loadLogPembayaran(keu_lp);
        removeLoadingEffect(targetId);
      }
    }, 200);
    loaded["keu_lp"] = true;
  }
  if (
    (targetId === "#tagihan" && !loaded["keu_tg"]) ||
    (targetId === "#bb" && !loaded["keu_tg"])
  ) {
    applyLoadingEffect(targetId);
    setTimeout(() => {
      loadTableTagihan(keu_tg);
      removeLoadingEffect(targetId);
    }, 200);
    loaded["keu_tg"] = true;
  }
  if (targetId === "#fm-cashout-subkon-status") {
    applyLoadingEffect(targetId);
    setTimeout(() => {
      loadHistoryStatusCashoutSubkon();
      removeLoadingEffect(targetId);
    }, 200);
    loaded["fm_cs_st"] = true;
  }
  if (
    targetId === "#idk_data_konsumen" ||
    targetId === "#idk_biaya" ||
    targetId === "#idk_tagihan"
  ) {
    let btnN = "#add-form-btn-idk_keu";
    let btnPr = "#prev-form-btn-idk_keu";
    // updateButtons(btnN, btnPr)
  }
});
/******************************** modified magicwand js start *********************************/
//untuk set warna shape kavling
function set_fill(t, a, e, d) {
  ((fill = t), (stroke = a), (strokeWidth = e), (dashed = d));
}

function onRadiusChange(t) {
  blurRadius = t.target.value;
}

function showThreshold() {
  document.getElementById("threshold").innerHTML =
    "Threshold: " + currentThreshold;
}
let test, poly, tpoly;

function drawMask(t, a) {
  if (!imageInfo) return;
  showThreshold();
  let e = {
    data: imageInfo.data.data,
    width: imageInfo.width,
    height: imageInfo.height,
    bytes: 4,
  };
  let d = oldMask ? oldMask.data : null;
  ((mask = MagicWand.floodFill(
    e,
    Math.trunc(t),
    Math.trunc(a),
    currentThreshold,
    d,
    !1,
  )),
    mask && (mask = MagicWand.gaussBlurOnlyBorder(mask, blurRadius, d)),
    addMode && batchMask.push(mask),
    drawBorder());
}

function drawBorder(t) {
  mask &&
    (batchMask.length > 0
      ? ((dtt = []),
        drawBorderAct(batchMask[bml_old], t, bml_old),
        (bml_old += 1))
      : ((dtt_first = []), drawBorderAct(mask, t), (bml_old = 0)));
}

function drawBorderEdit(t) {
  let a = editdtt.length;
  let selectionHighlight = SiteplanInteractionHighlight.createSelectionHighlight(
    Konva,
    t.points,
    a,
  );

  poly = selectionHighlight.innerLine;
  tpoly = selectionHighlight.badgeText;
  maskedGroup.add(selectionHighlight);
  masked.add(maskedGroup);
  masked.batchDraw();
}

function drawBorderAct(t, a, e = null) {
  let d = MagicWand.traceContours(t);
  ((d = MagicWand.simplifyContours(d, simplifyTolerant, simplifyCount)),
    imageInfo.context.clearRect(0, 0, imageInfo.width, imageInfo.height));
  for (let o = 0; o < d.length; o++)
    if (!d[o].inner) {
      let n = d[o].points;
      (dtt.push(n[0].x), dtt.push(n[0].y));
      for (let i = 1; i < n.length; i++) (dtt.push(n[i].x), dtt.push(n[i].y));
    }
  let l = stage.find("#sel"),
    s = l ? l.length : 0,
    r = (poly = new Konva.Line({
      points: dtt,
      fill: "#eee",
      stroke: "red",
      strokeWidth: 2,
      dash: [5, 5],
      opacity: 0.6,
      closed: !0,
      id: "sel",
    })).getClientRect(),
    h = r.x + r.width / 5,
    u = r.y + r.height / 3;
  ((tpoly = new Konva.Text({
    x: h,
    y: u,
    text: s + 1,
    fontSize: 18,
    fontFamily: "Calibri",
    fill: "red",
    width: 40,
    padding: 5,
    align: "center",
    id: "tsel",
  })),
    maskedGroup.add(poly),
    maskedGroup.add(tpoly),
    masked.add(maskedGroup),
    null != e || 0 == s ? batchdtt.push(dtt) : (batchdtt = []));
}

function paint(t, a, e, d = null) {
  let o;
  if ((hapus_seleksi(), null == d)) {
    if (!dtt) return;
    o = new Konva.Line({
      points: dtt,
      fill: "#00D2FF",
      stroke: "black",
      strokeWidth: 1,
      opacity: 0.4,
      closed: !0,
      data: {
        nama_jalan: a,
        no_kavling: e,
      },
      id: "kav" + t,
    });
  } else
    o = new Konva.Line({
      points: JSON.parse("[" + d + "]"),
      fill: "#00D2FF",
      stroke: "black",
      strokeWidth: 1,
      opacity: 0.4,
      closed: !0,
      data: {
        nama_jalan: a,
        no_kavling: e,
      },
      id: "kav" + t,
    });
  (datal.add(o), datal.draw(), (dtt = []));
}

// function drawLine(point) {
//   if(stage.find("#manual_selection")[0])
//     stage.find("#manual_selection")[0].destroy();

//   return new Konva.Line({
//     points: point,
//     stroke: "red",
//     strokeWidth: 2,
//     dash: [5, 5],
//     opacity: 1,
//     closed: !0,
//     id: "manual_selection"
//   });
// }
/******************************** magicwand js end *********************************/

/******************************** getNotif *********************************/

let notificationCenterUrgentItems = {};
let notificationActivityItemsMap = {};
let notificationCenterRequest = null;
let notificationBadgeRequest = null;
let notificationCenterLoaded = false;
let notificationCenterUserSelectedTab = false;
let notificationActivityHasMore = true;
let currentNotifProjectId = "auto"; // Default: ikut proyek aktif
let currentNotifIntent = "";

function notificationProjectId() {
  if (currentNotifProjectId && currentNotifProjectId !== "auto") {
    return currentNotifProjectId;
  }

  if (typeof dt_proyek !== "undefined" && dt_proyek && dt_proyek.id_proyek) {
    return dt_proyek.id_proyek;
  }

  if (window.SIGAPP && window.SIGAPP.activeProyekId) {
    return window.SIGAPP.activeProyekId;
  }

  return "";
}

function notificationEscape(value) {
  return $("<div>")
    .text(value === null || value === undefined || value === "" ? "-" : value)
    .html();
}

function notificationPlainText(value) {
  const holder = document.createElement("div");
  holder.innerHTML = value === null || value === undefined
    ? ""
    : String(value).replace(/<\s*(br|\/p|\/div|\/li)\s*\/?>/gi, " ");
  const text = (holder.textContent || holder.innerText || "")
    .replace(/\s+/g, " ")
    .trim();

  return text || "-";
}

function refreshNotificationIcons() {
  if (window.feather && typeof window.feather.replace === "function") {
    window.feather.replace();
  }
}

function setNotificationRefreshLoading(loading) {
  const $button = $("#refresh-notif-center");
  if (!$button.length) {
    return;
  }

  $button.prop("disabled", loading);
  $button.html(loading
    ? '<i class="fa fa-spinner fa-spin"></i>'
    : '<i data-feather="refresh-cw"></i>');
  refreshNotificationIcons();
}

function renderNotificationCenterError(message) {
  const target = $("#notif-activity-pane").hasClass("is-active")
    ? "#notif-here"
    : "#notif-urgent-here";

  $(target).html(
    `<div class="notification-center-empty">${notificationEscape(message || "Gagal memuat notifikasi.")}</div>`,
  );
}

function updateNotificationBadge(total) {
  total = parseInt(total || 0, 10);
  if (total > 0) {
    $("#notif-badge").text(total).show();
    $("#notif-summary-badge").text(total).show();
  } else {
    $("#notif-badge").hide();
    $("#notif-summary-badge").hide();
  }
}

function updateNotificationToken(token) {
  if (!token) {
    return;
  }

  csrfHash = token;
  $('input[name="' + csrfName + '"]').val(csrfHash);
}

function renderNotificationSummary(response) {
  const urgentTotal = parseInt(response.urgent_total || 0, 10);
  const activityUnread = parseInt(response.activity_unread_count || 0, 10);
  const badgeTotal = parseInt(response.badge_total || urgentTotal + activityUnread, 10);

  updateNotificationBadge(badgeTotal);
  $("#notif-urgent-count").text(urgentTotal);
  $("#notif-activity-count").text(activityUnread);
}

// Smart Polling AJAX (Fallback realtime) + BroadcastChannel & SW Push Listener
let notifPollTimer = null;
let notifRealtimeDebounceTimer = null;
let lastNotifSyncAt = 0;
const NOTIF_POLL_INTERVAL = 30000; // 30 detik
const NOTIF_VISIBILITY_STALE_MS = 15000; // 15 detik

function scheduleRealtimeNotifSync() {
  if (notifRealtimeDebounceTimer) {
    clearTimeout(notifRealtimeDebounceTimer);
  }
  notifRealtimeDebounceTimer = window.setTimeout(function () {
    notifRealtimeDebounceTimer = null;
    loadNotificationBadge();
    if ($("#list-notif").hasClass("show")) {
      getNotif(true);
    }
  }, 400);
}

function initNotificationRealtimeListeners() {
  if (window.SIGAPP_NOTIF_REALTIME_READY) {
    return;
  }
  window.SIGAPP_NOTIF_REALTIME_READY = true;

  if (typeof BroadcastChannel !== "undefined") {
    try {
      const notifChannel = new BroadcastChannel("sigapp_notif_realtime");
      notifChannel.addEventListener("message", function (event) {
        const msg = event && event.data ? event.data : {};
        if (msg.type === "PUSH_RECEIVED" || msg.type === "SIGAPP_PUSH_RECEIVED") {
          scheduleRealtimeNotifSync();
        }
      });
    } catch (e) {
      // Abaikan jika BroadcastChannel diblokir oleh context browser
    }
  }

  if ("serviceWorker" in navigator && navigator.serviceWorker) {
    navigator.serviceWorker.addEventListener("message", function (event) {
      const msg = event && event.data ? event.data : {};
      if (msg.type === "SIGAPP_PUSH_RECEIVED" || msg.type === "PUSH_RECEIVED") {
        scheduleRealtimeNotifSync();
      }
    });
  }
}

function loadNotificationBadge() {
  if (notifPollTimer) {
      clearTimeout(notifPollTimer);
      notifPollTimer = null;
  }

  // Jika tab tidak aktif, jeda polling
  if (document.visibilityState === 'hidden') {
      notifPollTimer = setTimeout(loadNotificationBadge, 5000);
      return;
  }

  if (notificationBadgeRequest && notificationBadgeRequest.readyState !== 4) {
    notificationBadgeRequest.abort();
  }

  lastNotifSyncAt = Date.now();
  notificationBadgeRequest = $.ajax({
    type: "get",
    url: base_url + "/notif/summary",
    data: {
      [csrfName]: csrfHash,
      id_proyek: notificationProjectId(),
    },
    dataType: "json",
    success: function (r) {
      updateNotificationToken(r.token);
      renderNotificationSummary(r);
    },
    complete: function () {
      notificationBadgeRequest = null;
      notifPollTimer = setTimeout(loadNotificationBadge, NOTIF_POLL_INTERVAL);
    }
  });
}

// Refresh summary saat user kembali membuka tab setelah > 15 detik
document.addEventListener('visibilitychange', function() {
    if (document.visibilityState === 'visible') {
        if (Date.now() - lastNotifSyncAt > NOTIF_VISIBILITY_STALE_MS) {
            loadNotificationBadge();
            if ($("#list-notif").hasClass("show")) {
                getNotif(true);
            }
        }
    }
});

function getNotif(forceReload = true) {
  if (notificationCenterRequest && notificationCenterRequest.readyState !== 4) {
    if (!forceReload) {
      return;
    }

    notificationCenterRequest.abort();
  }

  start = 0;
  notificationActivityHasMore = true;
  const centerParams = {
    [csrfName]: csrfHash,
    id_proyek: notificationProjectId(),
  };
  if (currentNotifIntent) {
    centerParams.intent = currentNotifIntent;
  }

  notificationCenterRequest = $.ajax({
    type: "get",
    url: base_url + "/notif/center",
    data: centerParams,
    dataType: "json",
    beforeSend: function () {
      setNotificationRefreshLoading(true);
      $("#notification-center-body").addClass("is-loading");
    },
    success: function (r) {
      lastNotifSyncAt = Date.now();
      updateNotificationToken(r.token);

      setNotificationRefreshLoading(false);
      $("#notification-center-body").removeClass("is-loading");
      notificationCenterLoaded = true;
      renderNotificationCenter(r);
    },
    error: function (xhr, status) {
      if (status === "abort") {
        return;
      }

      setNotificationRefreshLoading(false);
      $("#notification-center-body").removeClass("is-loading");
      renderNotificationCenterError("Gagal memuat notifikasi.");
    },
    complete: function () {
      notificationCenterRequest = null;
    },
  });
}

function ensureNotificationCenterLoaded() {
  getNotif(false);
}

function renderNotificationCenter(response) {
  const urgent = response.urgent || {};
  const activity = response.activity || {};
  const activityItems = activity.items || [];
  const urgentTotal = parseInt(response.urgent_total || urgent.total || 0, 10);
  const activityUnread = parseInt(response.activity_unread_count || 0, 10);
  const badgeTotal = parseInt(response.badge_total || urgentTotal + activityUnread, 10);

  updateNotificationBadge(badgeTotal);
  $("#notif-urgent-count").text(urgentTotal);
  $("#notif-activity-count").text(activityUnread);
  renderNotificationUrgent(urgent.sections || {}, urgentTotal);
  renderNotificationActivity(activityItems, true);
  start = activityItems.length;
  notificationActivityHasMore = activityItems.length >= 10;

  if (!notificationCenterUserSelectedTab) {
    setNotificationCenterTab(urgentTotal > 0 ? "urgent" : "activity", false);
  }
}

function renderNotificationUrgent(sections, total) {
  const sectionOrder = [
    "tagihan_overdue",
    "tagihan_due",
    "cashout_subkon",
    "sp3k_expire",
    "rencana_akad",
    "pembangunan_telat",
  ];
  let html = "";
  notificationCenterUrgentItems = {};

  if (!total) {
    $("#notif-urgent-here").html(
      '<div class="notification-center-empty">Belum ada jatuh tempo urgent untuk proyek aktif.</div>',
    );
    return;
  }

  $.each(sectionOrder, function (_, sectionKey) {
    const section = sections[sectionKey] || {};
    const items = section.items || [];
    if (!items.length) {
      return;
    }

    html += `
      <div class="notification-center-section">
        <div class="notification-center-section-title">
          <span>${notificationEscape(section.label || sectionKey)}</span>
          <span class="badge badge-light-primary">${items.length}</span>
        </div>
    `;

    $.each(items, function (i, item) {
      const key = sectionKey + "-" + i;
      const severity = ["danger", "warning", "info", "primary"].includes(item.severity)
        ? item.severity
        : "primary";
      notificationCenterUrgentItems[key] = item;
      html += `
        <div class="notification-center-item is-${severity}" onclick="openNotificationUrgentItem('${key}')">
          <div class="notification-center-item-title">${notificationEscape(item.title)}</div>
          <div class="notification-center-item-desc">${notificationEscape(item.description)}</div>
          <div class="notification-center-item-meta">${notificationEscape(item.meta)}</div>
          <div class="notification-center-snooze">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="snoozeNotificationUrgent(event, '${key}', 15)">15 menit</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="snoozeNotificationUrgent(event, '${key}', 60)">1 jam</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="snoozeNotificationUrgent(event, '${key}', 240)">4 jam</button>
          </div>
        </div>
      `;
    });

    html += "</div>";
  });

  $("#notif-urgent-here").html(html);
}

function renderNotificationActivity(items, replace = false) {
  let notif = "";

  if (replace) {
    $("#notif-here").html("");
  }

  if (!items.length && replace) {
    $("#notif-here").html(
      '<div class="notification-center-empty">Belum ada aktivitas perubahan.</div>',
    );
    return;
  }

  $.each(items, function (i, v) {
    notif += renderNotificationActivityItem(v);
  });

  $("#notif-here").append(notif);
}

function renderNotificationActivityItem(v) {
  return renderActivityItem(v);
}

// id departemen (auth_groups.id) -> class badge & warna avatar. Cakupan: dropdown lonceng navbar + widget "Aktivitas Terakhir" dashboard.
const DIVISI_BADGE_CLASS = {
  1: "badge-light-dark", // Admin
  2: "badge-light-secondary", // Umum
  3: "badge-light-success", // Keuangan
  4: "badge-light-info", // MKDT
  5: "badge-light-warning", // Legal
  6: "badge-light-primary", // Planning
  7: "badge-light-danger", // Produksi
  8: "badge-light-primary", // Sales
  9: "badge-light-dark", // Direksi
  10: "badge-light-secondary", // Pajak
};

const DIVISI_AVATAR_COLOR = {
  1: "#5e5873",
  2: "#82868b",
  3: "#28c76f",
  4: "#00cfe8",
  5: "#ff9f43",
  6: "#7367f0",
  7: "#ea5455",
  8: "#7367f0",
  9: "#5e5873",
  10: "#82868b",
};

function notificationAttrEscape(value) {
  if (value === null || value === undefined) {
    return "";
  }
  return String(value)
    .replace(/&/g, "&amp;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;");
}

function renderActivityItem(v) {
  if (v && v.id !== undefined && v.id !== null) {
    notificationActivityItemsMap[String(v.id)] = v;
  }

  const unread = v.is_read == 0;
  const username = v.username || "Sistem";
  const initial = username.trim().charAt(0).toUpperCase() || "?";
  const badgeClass = DIVISI_BADGE_CLASS[v.divisi_id] || "badge-light-secondary";
  const avatarColor = DIVISI_AVATAR_COLOR[v.divisi_id] || "#82868b";
  const divisiBadge = v.divisi
    ? `<span class="badge badge-pill ${badgeClass}">${notificationEscape(v.divisi)}</span>`
    : "";
  const intentBadge = v.intent === "action_required"
    ? '<span class="activity-intent-badge">Perlu Tindakan</span>'
    : "";
  const notifText = notificationEscape(v.notif_text || notificationPlainText(v.notif));
  const hasLocation = v.nama_jalan || v.no_kavling;
  const locationText = hasLocation
    ? `<span class="activity-location">${notificationEscape(v.nama_jalan)} No. ${notificationEscape(v.no_kavling)}</span>`
    : "";

  const defaultLogo = (typeof base_url !== 'undefined' ? base_url : '/') + 'assets/images/pwa/icon-192.png';
  const logoUrl = v.logo_thumbnail_url || v.logo_access_url || defaultLogo;
  const eventTypeAttr = notificationAttrEscape(v.event_type || "");
  const actionUrlAttr = notificationAttrEscape(v.action_url || "");
  const safeTypeJs = notificationAttrEscape(v.type || "");
  const safeKavlingJs = notificationAttrEscape(v.id_kavling ?? "");

  return `
    <div class="activity-item${unread ? " is-unread" : ""}" data-notif-id="${notificationAttrEscape(v.id)}" data-event-type="${eventTypeAttr}" data-action-url="${actionUrlAttr}" onclick="handleNotificationClick(${Number(v.id) || 0}, '${safeKavlingJs}', '${safeTypeJs}', this)">
      <div class="activity-avatar bg-transparent" style="padding:0; overflow:hidden; border: 1px solid #ebe9f1;">
        <img src="${notificationEscape(logoUrl)}" alt="logo" style="width:100%; height:100%; object-fit:cover; border-radius:50%;">
      </div>
      <div class="activity-body">
        <div class="activity-title-row">
          <strong>${notificationEscape(username)}</strong>
          ${divisiBadge}
          ${intentBadge}
        </div>
        <p class="activity-text">${notifText}</p>
        <div class="activity-meta">
          <span class="activity-time">${notificationEscape(format_datetime(v.created_at))}</span>
          ${locationText}
        </div>
      </div>
    </div>
  `;
}

window.openNotificationCenter = function () {
  const $modal = $("#list-notif");
  if ($modal.length) {
    $modal.modal("show");
  }
};

function closeNotificationCenterModal() {
  const $modal = $("#list-notif");
  if ($modal.length && $modal.hasClass("show")) {
    $modal.modal("hide");
  }
}

$("#list-notif").on("shown.bs.modal", function () {
  ensureNotificationCenterLoaded();
});

$("#refresh-notif-center").click(function (event) {
  event.preventDefault();
  getNotif();
});

$("#mark-all-read-notif-center").click(function (event) {
  event.preventDefault();
  let btn = $(this);
  btn.prop("disabled", true);
  
  $.ajax({
    type: "POST",
    url: base_url + "/notif/mark-all-as-read",
    data: { [csrfName]: csrfHash },
    dataType: "json",
    success: function (response) {
      if (response && response.token) {
        updateNotificationToken(response.token);
      }
      btn.prop("disabled", false);
      getNotif(); // Refresh notifikasi agar badge & warna terupdate
    },
    error: function () {
      btn.prop("disabled", false);
      showToast("Gagal menandai notifikasi sebagai dibaca.", "danger");
    }
  });
});

$("#list-notif").on("click", ".notif-project-btn", function(e) {
  e.preventDefault();
  e.stopPropagation();

  // Reset active classes
  $(".notif-project-btn").removeClass("btn-primary active text-white").addClass("bg-white border text-secondary");
  
  // Set current to active
  $(this).removeClass("bg-white border text-secondary").addClass("btn-primary active text-white");

  // Update active project name in header
  const idProyek = $(this).data("id-proyek");
  const namaProyek = $(this).data("nama-proyek");
  $("#notif-active-project-name").text(namaProyek);

  currentNotifProjectId = idProyek;
  
  loadNotificationBadge();
  if ($("#list-notif").hasClass("show")) {
      getNotif(true);
  }
});

// Enable horizontal scrolling with mouse wheel for the project & intent filters
$(document).on("wheel", ".notif-project-scroll, .notif-intent-scroll", function(e) {
  if (e.originalEvent.deltaY !== 0) {
    e.preventDefault();
    this.scrollLeft += e.originalEvent.deltaY;
  }
});

$("#list-notif").on("click", ".notif-intent-pill", function (e) {
  e.preventDefault();
  e.stopPropagation();

  currentNotifIntent = String($(this).data("intent") || "");

  $("#list-notif .notif-intent-pill")
    .removeClass("active")
    .attr("aria-pressed", "false");
  $(this).addClass("active").attr("aria-pressed", "true");

  start = 0;
  notificationActivityHasMore = true;
  getNotif(true);
});

function setNotificationCenterTab(target, fromUser = true) {
  const normalizedTarget = target === "activity" ? "activity" : "urgent";
  if (fromUser) {
    notificationCenterUserSelectedTab = true;
  }

  $("#notif-urgent-tab, #notif-activity-tab").removeClass("active");
  $("#notif-urgent-pane, #notif-activity-pane").removeClass("is-active active");

  if (normalizedTarget === "activity") {
    $("#notif-activity-tab").addClass("active");
    $("#notif-activity-pane").addClass("is-active active");
  } else {
    $("#notif-urgent-tab").addClass("active");
    $("#notif-urgent-pane").addClass("is-active active");
  }

  $("#notification-center-body").scrollTop(0);
}

$("#notif-urgent-tab, #notif-activity-tab").on("click", function (event) {
  event.preventDefault();
  setNotificationCenterTab($(this).data("notif-target"), true);
});

// Fungsi untuk memuat data dari server
function loadData() {
  if (!notificationActivityHasMore) {
    return;
  }

  isLoading = true;
  const loadParams = {
    [csrfName]: csrfHash,
    offset: start,
    id_proyek: notificationProjectId(),
  };
  if (currentNotifIntent) {
    loadParams.intent = currentNotifIntent;
  }

  $.ajax({
    url: base_url + "/loadnotif",
    method: "GET",
    data: loadParams,
    success: function (r) {
      if (r.token) {
        csrfHash = r.token;
        $('input[name="' + csrfName + '"]').val(csrfHash);
      }
      renderNotificationActivity(r.notif || [], false);
      if (r.notif && r.notif.length > 0) start += r.notif.length;
      if (!r.notif || r.notif.length < 10) notificationActivityHasMore = false;
      isLoading = false;
    },
    error: function () {
      isLoading = false;
      console.log("Error loading data");
    },
  });
}

function snoozeNotificationUrgent(event, key, minutes) {
  if (event) {
    event.preventDefault();
    event.stopPropagation();
  }

  const item = notificationCenterUrgentItems[key];
  if (!item || !item.item_key) {
    return;
  }

  $.ajax({
    url: base_url + "/notif/snooze",
    type: "POST",
    dataType: "json",
    data: {
      [csrfName]: csrfHash,
      item_key: item.item_key,
      id_proyek: item.id_proyek || notificationProjectId(),
      minutes: minutes,
    },
    success: function (response) {
      if (response.token) {
        csrfHash = response.token;
        $('input[name="' + csrfName + '"]').val(csrfHash);
      }
      if (response.success) {
        showToast(response.messages || "Notifikasi urgent ditunda", "primary");
        getNotif();
      } else {
        showToast(response.messages || "Gagal menunda notifikasi", "warning");
      }
    },
    error: function () {
      showToast("Gagal menunda notifikasi", "warning");
    },
  });
}

function goToNotificationUrgentAction(item) {
  if (item && item.action_url) {
    window.location.href = item.action_url;
    return true;
  }

  if (item && item.id_proyek) {
    const params = new URLSearchParams({
      urgent_action: item.action_target || item.type || "detail",
      id_kavling: item.id_kavling || "",
    });
    if (item.id_mkdt) params.set("id_mkdt", item.id_mkdt);
    if (item.id_keuangan) params.set("id_keuangan", item.id_keuangan);
    if (item.id_cashout_subkon) params.set("id_cashout_subkon", item.id_cashout_subkon);
    if (item.id_cashout_subkon_detail) {
      params.set("id_cashout_subkon_detail", item.id_cashout_subkon_detail);
    }
    window.location.href = base_url + "siteplan/view_siteplan/" + item.id_proyek + "?" + params.toString();
    return true;
  }

  return false;
}

function openNotificationUrgentItem(key) {
  const item = notificationCenterUrgentItems[key];
  if (!item) {
    return;
  }

  if (item.type === "cashout_subkon" && typeof openCOSubkon === "function") {
    closeNotificationCenterModal();
    return openCOSubkon({
      id_proyek: item.id_proyek || notificationProjectId(),
      id_cashout_subkon: item.id_cashout_subkon,
      id_cashout_subkon_detail: item.id_cashout_subkon_detail,
      id_kavlings: [String(item.id_kavling)],
      selected_kavlings: [
        {
          id_kavling: item.id_kavling,
          nama_jalan: item.nama_jalan || "-",
          no_kavling: item.no_kavling || "-",
        },
      ],
    });
  }

  if (item.type === "tagihan") {
    if (typeof openSiteplanKeuanganFromUrgent === "function") {
      closeNotificationCenterModal();
      return openSiteplanKeuanganFromUrgent(item);
    }
    if (typeof openSiteplanKeuanganFromNotification === "function") {
      closeNotificationCenterModal();
      return openSiteplanKeuanganFromNotification(item.id_kavling);
    }
    if (typeof modal_tagihan === "function") {
      closeNotificationCenterModal();
      return modal_tagihan(item.id_kavling);
    }
  }

  if (typeof openSiteplanKavlingFromNotification === "function") {
    closeNotificationCenterModal();
    return openSiteplanKavlingFromNotification(item.id_kavling);
  }

  if (goToNotificationUrgentAction(item)) {
    return;
  }

  if (typeof view_detail === "function") {
    closeNotificationCenterModal();
    return view_detail(item.id_kavling);
  }
}

function handleNotificationClick(id_notif, id_kavling, type, el) {
  const itemMeta = notificationActivityItemsMap[String(id_notif)] || {};
  const eventType = String(
    itemMeta.event_type || (el ? $(el).attr("data-event-type") : "") || type || "",
  );
  const actionUrl = String(
    itemMeta.action_url || (el ? $(el).attr("data-action-url") : "") || "",
  );
  const baseRoot = typeof base_url === "string" ? base_url.replace(/\/+$/, "") : "";
  const openNotifUrl = baseRoot + "/notif/open/" + id_notif;
  const hasValidKavling =
    id_kavling !== null &&
    id_kavling !== undefined &&
    id_kavling !== "" &&
    id_kavling !== "null" &&
    id_kavling !== "undefined";
  const navigateEvents = [
    "legal_dokumen_updated",
    "tagihan_signature_requested",
    "tagihan_signature_responded",
    "bpb_execution_requested",
    "dajam_pengajuan_created",
    "dajam_pencairan_completed",
  ];

  // Tandai notifikasi sebagai dibaca
  $.ajax({
    url: baseRoot + "/notif/mark-as-read/" + id_notif,
    type: "POST",
    data: {
      [csrfName]: csrfHash,
    },
    dataType: "json",
    success: function (response) {
      // Update csrf hash
      if (response.token) {
        csrfHash = response.token;
        $('input[name="' + csrfName + '"]').val(csrfHash);
      }

      // Tandai item yang diklik sebagai sudah dibaca tanpa menghapusnya dari list
      if (el) {
        $(el).removeClass("is-unread");
      }

      if (type === "cashout_subkon") {
        getNotif();
        if (typeof openCOSubkon === "function") {
          closeNotificationCenterModal();
          openCOSubkon({
            id_kavlings: [String(id_kavling)],
          });
        } else if (actionUrl) {
          closeNotificationCenterModal();
          window.location.href = openNotifUrl;
        } else {
          console.log("openCOSubkon function is not available.");
        }
      } else if (type === "tagihan") {
        getNotif();
        if (typeof openSiteplanKeuanganFromNotification === "function") {
          closeNotificationCenterModal();
          openSiteplanKeuanganFromNotification(id_kavling);
        } else if (typeof modal_tagihan === "function") {
          closeNotificationCenterModal();
          modal_tagihan(id_kavling);
        } else if (actionUrl) {
          closeNotificationCenterModal();
          window.location.href = openNotifUrl;
        }
      } else if (type && type.startsWith("tiket_masalah")) {
        getNotif();
        let parts = type.split("|");
        let tmRefType = parts[1] || null;
        let tmRefId = parts[2] || null;

        // Auto-select filter Masalah di #pilih-divisi
        if ($('#pilih-divisi').length) {
          $('#pilih-divisi').val('Masalah').trigger('change');
          // Trigger apply filter agar data siteplan ter-load
          if (typeof apply_server_filter === 'function') {
            apply_server_filter();
          }
        }
        
        if (tmRefType && tmRefId && typeof window.openTiketMasalah === 'function') {
          closeNotificationCenterModal();
          window.openTiketMasalah(tmRefType, tmRefId);
        } else if (hasValidKavling && typeof window.openTiketMasalah === 'function') {
          closeNotificationCenterModal();
          window.openTiketMasalah('kavling', id_kavling);
        } else if (actionUrl) {
          closeNotificationCenterModal();
          window.location.href = openNotifUrl;
        }
      } else if (type && type.startsWith("fee_sales")) {
        closeNotificationCenterModal();
        window.location.href = openNotifUrl;
      } else if (
        navigateEvents.includes(eventType) ||
        navigateEvents.includes(type)
      ) {
        if (
          eventType === "legal_dokumen_updated" &&
          hasValidKavling &&
          typeof openSiteplanKavlingFromNotification === "function" &&
          (!actionUrl || actionUrl.indexOf("siteplan") !== -1)
        ) {
          getNotif();
          closeNotificationCenterModal();
          openSiteplanKavlingFromNotification(id_kavling);
        } else {
          closeNotificationCenterModal();
          window.location.href = openNotifUrl;
        }
      } else if (actionUrl) {
        closeNotificationCenterModal();
        window.location.href = openNotifUrl;
      } else if (type === "progress" && typeof openSiteplanKavlingFromNotification === "function") {
        getNotif();
        closeNotificationCenterModal();
        openSiteplanKavlingFromNotification(id_kavling);
      } else {
        getNotif();
        if (hasValidKavling && typeof openSiteplanKavlingFromNotification === "function") {
          closeNotificationCenterModal();
          openSiteplanKavlingFromNotification(id_kavling);
        } else if (hasValidKavling && typeof view_detail === "function") {
          closeNotificationCenterModal();
          view_detail(id_kavling);
        } else if (id_notif) {
          closeNotificationCenterModal();
          window.location.href = openNotifUrl;
        }
      }
    },
  });
}

// Deteksi scroll pada div
$("#notification-center-body").scroll(function () {
  if (
    $(this).scrollTop() + $(this).innerHeight() >= $(this)[0].scrollHeight - 24 &&
    !isLoading &&
    notificationActivityHasMore &&
    $("#notif-activity-pane").hasClass("is-active")
  ) {
    loadData();
  }
});

function setDatePicker(val, id) {
  let el = null;

  if (typeof id === "string") {
    try {
      el = document.querySelector(id);
    } catch (error) {
      return false;
    }
  } else if (id && id.jquery) {
    el = id.get(0);
  } else {
    el = id;
  }

  const isValidDate = (dateStr) => {
    if (typeof dateStr !== "string" || !/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) {
      return false;
    }

    const [year, month, day] = dateStr.split("-").map(Number);
    const date = new Date(year, month - 1, day);

    return (
      date.getFullYear() === year &&
      date.getMonth() === month - 1 &&
      date.getDate() === day
    );
  };

  if (!el) {
    return false;
  }

  const fp = el._flatpickr;
  const validDate = val && val !== "0000-00-00" && isValidDate(val);

  if (validDate) {
    if (fp && typeof fp.setDate === "function") {
      fp.setDate(val);
    } else if ("value" in el) {
      el.value = val;
    }
    return true;
  }

  if (fp && typeof fp.clear === "function") {
    fp.clear(); // menghapus nilai flatpickr
  }
  if ("value" in el) {
    el.value = ""; // kosongkan input jika tidak valid
  }

  return false;
}

function swal(
  icon,
  title,
  text = null,
  showConfirmButton = false,
  callback = null,
) {
  Swal.fire({
    icon: icon,
    title: title,
    text: text,
    showConfirmButton: showConfirmButton,
  }).then(function () {
    if (callback) {
      callback();
    }
  });
}

function changeVal(id, val) {
  return $(id).val(val).change().keyup();
}

function simpanBtn(
  id,
  simpan = true,
  tekss = 'Menyimpan <i class="fa fa-spinner fa-spin"></i>',
  tekse = "Simpan",
) {
  $(id).prop("disabled", simpan);
  if (simpan) {
    $(id).html(tekss);
  } else {
    $(id).html(tekse);
  }
}

function setText(id, val, isBadge = false, color = "") {
  val = !isBadge ? val : `<span class="badge badge-${color}">${val}</span>`;
  if (val) {
    $(id).html(val);
  } else {
    $(id).html("-");
  }
}

// script produksi
function tampilkanKoordinatGPS(img, callback) {
  EXIF.getData(img, function () {
    var lat = EXIF.getTag(this, "GPSLatitude");
    var lon = EXIF.getTag(this, "GPSLongitude");
    var latRef = EXIF.getTag(this, "GPSLatitudeRef") || "N";
    var lonRef = EXIF.getTag(this, "GPSLongitudeRef") || "W";

    if (!lat || !lon) {
      callback({
        lat: null,
        lon: null,
      });
      return;
    }
    lat = (lat[0] + lat[1] / 60 + lat[2] / 3600) * (latRef === "N" ? 1 : -1);
    lon = (lon[0] + lon[1] / 60 + lon[2] / 3600) * (lonRef === "W" ? -1 : 1);

    callback({
      lat: lat,
      lon: lon,
    });
  });
}

function createInputForm(
  name = null,
  el = "input",
  ty = "text",
  cl = [],
  dt = null,
) {
  const Input = document.createElement(el);
  Input.type = ty;
  Input.style.position = "relative";
  Input.style.borderRadius = "3px";
  // Input.style.top = "5px";

  Input.style.width = "150px";
  Input.id = name;
  if (el == "select") {
  } else {
    Input.value = dt;
  }
  Input.name = name;
  cl.forEach((v) => Input.classList.add(v));
  return Input;
}

function displayUploadedFiles(input, listId) {
  const listElement = document.getElementById(listId);
  if (!listElement) return;
  let renderInput = input;
  let filesToRender = Array.from(input.files || []);

  if (input.classList.contains("produksi-photo-input")) {
    window.produksiUploadFileStore = window.produksiUploadFileStore || {};
    const primaryInput = getProduksiUploadPrimaryInput(input);
    const inputKey = primaryInput.id || primaryInput.name || input.id || input.name;
    const existingFiles = window.produksiUploadFileStore[inputKey] || [];
    const isRerendering = input.dataset.produksiUploadRendering === "1";
    const incomingFiles = isRerendering ? [] : filesToRender;
    filesToRender = isRerendering
      ? existingFiles
      : primaryInput.multiple
        ? existingFiles.concat(incomingFiles)
        : incomingFiles.slice(-1);
    window.produksiUploadFileStore[inputKey] = filesToRender;

    const dataTransfer = new DataTransfer();
    filesToRender.forEach((file) => dataTransfer.items.add(file));
    primaryInput.files = dataTransfer.files;
    renderInput = primaryInput;

    if (primaryInput !== input) input.value = "";
  }

  const inputBaseName = String(renderInput.name || renderInput.id || "").replace(/\[\]$/, "");

  // Hanya menghapus elemen yang belum terupload
  Array.from(listElement.children).forEach((child) => {
    if (child.id.startsWith("uploaded_foto_")) {
      child.remove();
    }
  });

  filesToRender.forEach((file, index) => {
    const imgDiv = document.createElement("div");
    imgDiv.id = `uploaded_foto_${index}`;
    imgDiv.style.position = "relative";
    imgDiv.style.flexWrap = "wrap";
    imgDiv.classList.add("input-foto-container", "mt-1", "mr-1");
    const previewUrl = URL.createObjectURL(file);
    let previewElement;

    //tampilkan gambar/ tombol link
    if (file.type.startsWith("image/")) {
      const img = document.createElement("img");
      img.src = previewUrl;
      previewElement = img;
    } else {
      const link = document.createElement("a");
      link.href = previewUrl;
      link.innerText = "Lihat File";
      link.target = "_blank";
      link.classList.add("btn", "btn-outline-primary");
      link.style.textAlign = "left";
      previewElement = link;
    }

    //tombol hapus
    const deleteButton = document.createElement("button");
    deleteButton.innerText = "Hapus";
    deleteButton.style.position = "absolute";
    deleteButton.style.top = "5px";
    deleteButton.style.right = "5px";
    deleteButton.style.backgroundColor = "red";
    deleteButton.style.color = "white";
    deleteButton.style.border = "none";
    deleteButton.style.cursor = "pointer";

    //event tombol hapus
    deleteButton.addEventListener("click", function (event) {
      event.preventDefault();
      if (input.classList.contains("produksi-photo-input")) {
        removeSelectedUploadFile(input, listId, index);
      } else {
        imgDiv.remove();
      }
    });

    //keterangan
    const keterangan = document.createElement("div");
    keterangan.innerText = "Belum terupload";
    keterangan.style.position = "absolute";
    keterangan.style.bottom = "5px";
    keterangan.style.left = "5px";
    keterangan.style.backgroundColor = "rgba(0, 0, 0, 0.5)";
    keterangan.style.color = "white";
    keterangan.style.padding = "2px 5px";
    keterangan.style.borderRadius = "3px";

    //
    const imgContainer = document.createElement("div");
    imgContainer.classList.add("input-foto");
    imgContainer.appendChild(previewElement);
    imgContainer.appendChild(keterangan);
    imgContainer.appendChild(deleteButton);
    const metaContainer = document.createElement("div");
    metaContainer.classList.add("input-foto-meta");

    //text input tanggal foto
    let te = document.createElement("div");
    te.innerHTML = "<strong>Tanggal Ambil Foto</strong>";
    metaContainer.appendChild(te);

    //input tanggal foto
    const tanggalInput = createInputForm(
      "tgl_" + renderInput.name,
      "input",
      "date",
      ["form-control", "flatpickr-human-friendly", "mb-50"],
      new Date().toISOString().split("T")[0],
    );
    tanggalInput.id = `tgl_${inputBaseName}_${index}`;
    metaContainer.appendChild(tanggalInput);

    if (file.type.startsWith("image/")) {
      const latInput = createInputForm(
        `foto_lat_${inputBaseName}[]`,
        "input",
        "hidden",
        [],
      );
      const lngInput = createInputForm(
        `foto_lng_${inputBaseName}[]`,
        "input",
        "hidden",
        [],
      );
      const accuracyInput = createInputForm(
        `foto_accuracy_${inputBaseName}[]`,
        "input",
        "hidden",
        [],
      );
      const sourceInput = createInputForm(
        `foto_coordinate_source_${inputBaseName}[]`,
        "input",
        "hidden",
        [],
      );
      const coordinateStatus = document.createElement("div");
      coordinateStatus.classList.add("foto-coordinate-status", "mt-50");
      coordinateStatus.innerText = "Titik koordinat: memeriksa...";

      metaContainer.appendChild(latInput);
      metaContainer.appendChild(lngInput);
      metaContainer.appendChild(accuracyInput);
      metaContainer.appendChild(sourceInput);
      metaContainer.appendChild(coordinateStatus);

      readSelectedPhotoCoordinate(file, function (coordinate) {
        latInput.value = coordinate.lat || "";
        lngInput.value = coordinate.lng || "";
        accuracyInput.value = coordinate.accuracy || "";
        sourceInput.value = coordinate.source || "";
        coordinateStatus.innerText =
          coordinate.lat && coordinate.lng
            ? `Titik koordinat: ${Number(coordinate.lat).toFixed(6)}, ${Number(coordinate.lng).toFixed(6)}`
            : "Titik koordinat: tidak tersedia";
      });
    }

    //text keterangan
    te = document.createElement("div");
    te.innerHTML = "<strong>Keterangan Foto</strong>";
    metaContainer.appendChild(te);

    // console.log(input, listId)
    if (listId == "list_prod_foto_konstruksi") {
      const keteranganInput = createInputForm(
        "kategoriPekerjaan_" + renderInput.name,
        "select",
        "select",
        ["form-control", "mb-50", "kategoriPekerjaan"],
        list_pekerjaan,
      );
      keteranganInput.id = `kategoriPekerjaan_${inputBaseName}_${index}`;
      metaContainer.appendChild(keteranganInput);

      const keteranganInput2 = createInputForm(
        "tugasPekerjaan_" + renderInput.name,
        "select",
        "select",
        ["form-control"],
      );
      keteranganInput2.id = `tugasPekerjaan_${inputBaseName}_${index}`;
      metaContainer.appendChild(keteranganInput2);

      imgDiv.appendChild(imgContainer);
      imgDiv.appendChild(metaContainer);

      listElement.appendChild(imgDiv);

      buatOpsiSelect(keteranganInput, list_pekerjaan);
      updateTugasPekerjaan(keteranganInput.value, keteranganInput2);
      // Event listener untuk mengubah opsi tugas saat kategori berubah
      keteranganInput.addEventListener("change", (event) => {
        updateTugasPekerjaan(event.target.value, keteranganInput2);
      });
    } else {
      const keteranganInput = createInputForm(
        "ket_" + renderInput.name,
        "input",
        "text",
        ["form-control"],
      );
      keteranganInput.id = `ket_${inputBaseName}_${index}`;
      metaContainer.appendChild(keteranganInput);

      imgDiv.appendChild(imgContainer);
      imgDiv.appendChild(metaContainer);

      listElement.appendChild(imgDiv);
    }
  });
}

function triggerProduksiUpload(inputId) {
  const input = document.getElementById(inputId);
  if (input) input.click();
}

function getProduksiUploadPrimaryInput(input) {
  const targetId = input.getAttribute("data-produksi-upload-target");
  if (!targetId) return input;
  return document.getElementById(targetId) || input;
}

function removeSelectedUploadFile(input, listId, removeIndex) {
  const primaryInput = getProduksiUploadPrimaryInput(input);
  const inputKey = primaryInput.id || primaryInput.name || input.id || input.name;
  window.produksiUploadFileStore = window.produksiUploadFileStore || {};
  const sourceFiles = window.produksiUploadFileStore[inputKey] || Array.from(primaryInput.files);
  const files = sourceFiles.filter((file, index) => index !== removeIndex);
  window.produksiUploadFileStore[inputKey] = files;

  const dataTransfer = new DataTransfer();
  files.forEach((file) => dataTransfer.items.add(file));
  primaryInput.files = dataTransfer.files;
  primaryInput.dataset.produksiUploadRendering = "1";
  displayUploadedFiles(primaryInput, listId);
  delete primaryInput.dataset.produksiUploadRendering;
}

function readSelectedPhotoCoordinate(file, callback) {
  const fallback = function () {
    if (!navigator.geolocation) {
      callback({ lat: null, lng: null, accuracy: null, source: "" });
      return;
    }

    navigator.geolocation.getCurrentPosition(
      function (position) {
        callback({
          lat: position.coords.latitude,
          lng: position.coords.longitude,
          accuracy: position.coords.accuracy,
          source: "browser",
        });
      },
      function () {
        callback({ lat: null, lng: null, accuracy: null, source: "" });
      },
      { enableHighAccuracy: true, timeout: 7000, maximumAge: 60000 },
    );
  };

  if (typeof EXIF === "undefined" || !file.type.startsWith("image/")) {
    fallback();
    return;
  }

  const objectUrl = URL.createObjectURL(file);
  const img = new Image();
  img.onload = function () {
    tampilkanKoordinatGPS(img, function (gps) {
      URL.revokeObjectURL(objectUrl);
      if (gps.lat && gps.lon) {
        callback({
          lat: gps.lat,
          lng: gps.lon,
          accuracy: null,
          source: "exif",
        });
      } else {
        fallback();
      }
    });
  };
  img.onerror = function () {
    URL.revokeObjectURL(objectUrl);
    fallback();
  };
  img.src = objectUrl;
}

function showFoto(data, imbuhan = "", del = true, options = {}) {
  if (!Array.isArray(data)) {
    return;
  }

  const allowDelete = del === true || del === "true";

  data.forEach((item) => {
    const containerElement = document.getElementById(
      `${imbuhan}list_${item.kategori}`,
    );
    if (containerElement) {
      const fileName = String(item.file_name || "");
      const isDocument = fileName.endsWith(".pdf") || fileName.endsWith(".xlsx");
      const fileHref = item.access_url || file_url('file_produksi', item.id);
      const downloadHref = item.download_url || file_url('file_produksi', item.id, true);
      const gpsDownloadHref = !isDocument && options.embedGpsMetadata
        ? `${downloadHref}${downloadHref.includes("?") ? "&" : "?"}gps=1`
        : downloadHref;
      const imgDiv = document.createElement("div");
      imgDiv.id = `${imbuhan}foto_produksi_${item.id}`;
      imgDiv.style.position = "relative";
      imgDiv.classList.add("input-foto-container");

      const imgContainer = document.createElement("div");
      imgContainer.classList.add("input-foto");

      if (isDocument) {
        const link = document.createElement("a");
        link.href = fileHref;
        link.target = "_blank";
        link.rel = "noopener noreferrer";
        link.classList.add("detail-file-icon", "btn", "btn-outline-primary");
        link.innerHTML = `<i class="${fileName.endsWith(".pdf") ? "far fa-file-pdf" : "far fa-file-excel"}"></i><span class="ml-50">Lihat File</span>`;
        imgContainer.appendChild(link);
      } else {
        const img = document.createElement("img");
        img.src = item.thumbnail_url || file_thumbnail_url('file_produksi', item.id);
        imgContainer.appendChild(img);
      }

      const bodyDiv = document.createElement("div");
      bodyDiv.classList.add("detail-file-body");
      const coordinateText =
        item.foto_lat && item.foto_lng
          ? `${Number(item.foto_lat).toFixed(6)}, ${Number(item.foto_lng).toFixed(6)}`
          : "-, -";
      
      const coordinateHTML =
        item.foto_lat && item.foto_lng
          ? `<div class="detail-file-meta" style="cursor: pointer;" onclick="copyCoordinateToClipboard(this, '${coordinateText}')" title="Klik untuk menyalin"><i class="fas fa-map-marker-alt text-danger mr-50"></i> ${coordinateText}</div>`
          : `<div class="detail-file-meta"><i class="fas fa-map-marker-alt text-secondary mr-50"></i> -, -</div>`;
          
      bodyDiv.innerHTML = `
        <div class="detail-file-title font-weight-bold mb-50">${item.file_keterangan || (isDocument ? "Dokumen" : "Foto")}</div>
        ${isDocument ? "" : `<div class="detail-file-meta text-primary"><i class="fas fa-calendar-alt mr-50"></i> ${item.tgl_capture ? format_date(item.tgl_capture) : "-"}</div>`}
        <div class="detail-file-meta text-info"><i class="fas fa-user mr-50"></i> ${item.username || "-"}</div>
        ${isDocument ? "" : coordinateHTML}
      `;

      const actionDiv = document.createElement("div");
      actionDiv.classList.add("detail-file-action");

      const viewButton = document.createElement("a");
      viewButton.href = fileHref;
      viewButton.target = "_blank";
      viewButton.rel = "noopener noreferrer";
      viewButton.innerHTML = '<i class="fas fa-external-link-alt"></i> Lihat';
      viewButton.classList.add("btn", "btn-outline-primary", "btn-sm");

      const downloadButton = document.createElement("button");
      downloadButton.type = "button";
      downloadButton.title = "Unduh";
      downloadButton.setAttribute("aria-label", "Unduh");
      downloadButton.innerHTML = '<i class="fas fa-download"></i>';
      downloadButton.classList.add("btn", "btn-primary", "btn-sm");

      downloadButton.addEventListener("click", function (event) {
        event.preventDefault();
        const link = document.createElement("a");
        link.href = gpsDownloadHref;
        link.innerText = "Lihat File";
        link.target = "_blank";
        link.click();
      });

      actionDiv.appendChild(viewButton);
      actionDiv.appendChild(downloadButton);

      if (allowDelete) {
        const deleteButton = document.createElement("button");
        deleteButton.type = "button";
        deleteButton.classList.add("btn", "btn-outline-danger", "btn-sm", "btn-hapus-foto");
        deleteButton.dataset.fotoId = item.id;
        deleteButton.innerHTML = '<i class="fas fa-trash-alt mr-25"></i>Hapus';

        deleteButton.addEventListener("click", function (event) {
          event.preventDefault();
          hapusFoto(item.id);
        });

        actionDiv.appendChild(deleteButton);
      }

      imgDiv.appendChild(imgContainer);
      bodyDiv.appendChild(actionDiv);
      imgDiv.appendChild(bodyDiv);

      containerElement.appendChild(imgDiv);
    }
  });
}

function hapusFoto(id) {
  Swal.fire({
    title: "Apakah Anda yakin?",
    text: "Anda tidak akan dapat mengembalikan ini!",
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#dc2626",
    cancelButtonColor: "#6b7280",
    confirmButtonText: "Ya, hapus!",
    cancelButtonText: "Batal",
  }).then((result) => {
    if (!result.isConfirmed) {
      return;
    }

    const $btn = $(`.btn-hapus-foto[data-foto-id="${id}"]`);
    $btn.prop("disabled", true);

    $.ajax({
      url: base_url.replace(/\/+$/, "") + "/api/produksi/hapus_foto",
      type: "post",
      dataType: "json",
      data: {
        [csrfName]: csrfHash,
        id: id,
      },
      success: function (response) {
        if (response && response.token) {
          csrfHash = response.token;
        }

        if (response && response.success) {
          $(`#foto_produksi_${id}`).remove();

          const modalKavlingId =
            $("#modal_divisi7 .id_kavling").val() || $("#id_kavling").val();
          if (
            typeof loadProduksiHistory === "function" &&
            modalKavlingId &&
            $("#modal_divisi7").hasClass("show")
          ) {
            loadProduksiHistory(modalKavlingId, false);
          }

          Swal.fire({
            icon: "success",
            title: "Berhasil",
            text: (response && response.messages) || "Foto berhasil dihapus",
          });
        } else {
          $btn.prop("disabled", false);
          Swal.fire({
            icon: "error",
            title: "Gagal",
            text:
              (response && (response.messages || response.message)) ||
              "Foto gagal dihapus",
          });
        }
      },
      error: function (xhr) {
        $btn.prop("disabled", false);
        const errJson = xhr && xhr.responseJSON ? xhr.responseJSON : null;
        if (errJson && errJson.token) {
          csrfHash = errJson.token;
        }

        Swal.fire({
          icon: "error",
          title: "Gagal",
          text:
            (errJson && (errJson.messages || errJson.message)) ||
            "Terjadi kesalahan saat menghapus foto",
        });
      },
    });
  });
}

$("#pph_jenis_validasi, #dt-pph_jenis_validasi").change(function () {
  if (this.value === "Online") {
    $(".select-pph-validasi-offline").hide();
    $(".select-pph-validasi-online").show();
  } else if (this.value === "Offline") {
    $(".select-pph-validasi-offline").show();
    $(".select-pph-validasi-online").hide();
  } else {
    $(".select-pph-validasi-offline").hide();
    $(".select-pph-validasi-online").hide();
  }
});

$("#sertifikat_is_balik_nama, #dt-sertifikat_is_balik_nama").change(
  function () {
    if (this.value === "Belum") {
      $(".select-sertifikat_is_balik_nama").hide();
    } else if (this.value === "Sudah") {
      $(".select-sertifikat_is_balik_nama").show();
    }
  },
);

$("#pbb_is_balik_nama, #dt-pbb_is_balik_nama").change(function () {
  if (this.value === "Belum") {
    $(".select-pbb_is_balik_nama").hide();
  } else if (this.value === "Sudah") {
    $(".select-pbb_is_balik_nama").show();
  }
});

$("#pbg_is_revisi, #dt-pbg_is_revisi").change(function () {
  if (this.value === "Tidak") {
    $(".select-pbg_is_revisi").hide();
  } else if (this.value === "Ya") {
    $(".select-pbg_is_revisi").show();
  }
});

$("#sertifikat_is_split, #dt-sertifikat_is_split").change(function () {
  if (this.value === "0") {
    $(".select-sertifikat_is_split").hide();
  } else if (this.value === "1") {
    $(".select-sertifikat_is_split").show();
  }
});

function buatOpsiSelect(selectTarget, data) {
  const selectElement =
    typeof selectTarget === "string"
      ? document.getElementsByClassName(selectTarget)
      : [selectTarget];

  for (let i = 0; i < selectElement.length; i++) {
    const select = selectElement[i];
    if (!select) continue;
    select.innerHTML = "";
    for (const kategori in data) {
      const option = document.createElement("option");
      option.value = kategori;
      option.text = kategori;

      select.appendChild(option);
    }
  }
}

function updateTugasPekerjaan(kategori, tugasTarget = "tugasPekerjaan") {
  const tugasSelect =
    typeof tugasTarget === "string"
      ? document.getElementById(tugasTarget)
      : tugasTarget;
  if (!tugasSelect) return;

  tugasSelect.innerHTML = "";
  const selectedKategori = typeof kategori === "string" ? kategori : kategori.value;
  const data = typeof list_pekerjaan !== "undefined" ? list_pekerjaan : {};

  if (selectedKategori in data) {
    const tugasList = data[selectedKategori];
    for (const tugas of tugasList) {
      const option = document.createElement("option");
      option.value = tugas;
      option.text = tugas;
      tugasSelect.appendChild(option);
    }
  }
}
function isNotEmpty(val) {
  if (val === null || val === undefined) return false;
  if (val === "") return false;
  if (Array.isArray(val)) return val.length > 0;
  if (typeof val === "object") return Object.keys(val).length > 0;
  return true;
}
function setImgOrPlaceholder(
  $a,
  src,
  placeholder,
  width = "100%",
  height = "150px",
) {
  if (!isNotEmpty(src)) {
    $a.html("Belum Unggah File");
    $a.prop("href", base_url + placeholder);
  } else {
    $a.html("Klik untuk melihat file");
    $a.prop("href", resolveFileHref(src));
  }
}
function load_dropzone(id) {
  const input = document.getElementById(id);
  const dropzone = input.closest(".dropzone");
  const preview = dropzone.querySelector(".dz-preview");
  const placeholder = dropzone.querySelector(".dz-placeholder");

  preview.style.display = "none";
  placeholder.style.display = "block";

  input.addEventListener("change", function () {
    preview.innerHTML = ""; // reset dulu

    if (this.files && this.files[0]) {
      const file = this.files[0];

      // Kalau gambar → tampilkan thumbnail
      if (file.type.startsWith("image/")) {
        const reader = new FileReader();
        reader.onload = function (e) {
          preview.innerHTML = `
                        <img src="${e.target.result}"
                             class="preview-thumb"
                             style="height:100%;"/>
                        <div class="text-truncate mb-1">${file.name}</div>
                    `;
        };
        reader.readAsDataURL(file);
      }
      // Kalau PDF → tampilkan icon + nama file
      else if (file.type === "application/pdf") {
        preview.innerHTML = `
                    <div class="p-2 border rounded bg-light text-center">
                        <i class="fa fa-file-pdf fa-3x text-danger"></i>
                        <div class="text-truncate">${file.name}</div>
                    </div>
                `;
      }
      // toggle tampil
      preview.style.display = "block";
      placeholder.style.display = "none";
    }
  });
}
function createTable(cols, rows) {
  const table = document.createElement("table");
  table.style.borderCollapse = "collapse";
  table.style.width = "100%";

  const thead = document.createElement("thead");
  const headerRow = document.createElement("tr");

  cols.forEach((col) => {
    const th = document.createElement("th");
    th.textContent = col;
    th.style.border = "1px solid black";
    th.style.padding = "8px";
    headerRow.appendChild(th);
  });

  thead.appendChild(headerRow);
  table.appendChild(thead);

  const tbody = document.createElement("tbody");

  rows.forEach((row) => {
    const tr = document.createElement("tr");
    row.forEach((cell) => {
      const td = document.createElement("td");
      td.style.border = "1px solid black";
      td.style.padding = "8px";

      // Tambahkan logika untuk konten HTML
      if (typeof cell === "string" && cell.includes("<")) {
        td.innerHTML = cell;
      } else {
        td.textContent = cell;
      }

      tr.appendChild(td);
    });
    tbody.appendChild(tr);
  });

  table.appendChild(tbody);

  return table;
}

//highligth button
function hlButton(selector) {
  const btn = $(selector);
  btn.addClass("btn-highlight");

  setTimeout(() => {
    btn.removeClass("btn-highlight");
  }, 3000); // durasi harus sama dengan animasi CSS
}

window.SIGAPPMobileBottomNavQueue = window.SIGAPPMobileBottomNavQueue || [];

(function (window, $) {
  if (!$) return;

  const mobileQuery = window.matchMedia
    ? window.matchMedia("(max-width: 767.98px)")
    : null;
  const queuedConfigs = window.SIGAPPMobileBottomNavQueue || [];
  const state = {
    config: null,
    activeSheet: null,
    movedSources: [],
  };
  let sheetCloseTimer = null;

  const defaults = {
    filter: null,
    actions: [],
    showBack: true,
    showMenu: true,
  };

  function isMobile() {
    return mobileQuery ? mobileQuery.matches : $(window).width() <= 767;
  }

  function navButton(name) {
    return $('#sigapp-mobile-bottom-nav [data-sigapp-mobile-nav="' + name + '"]');
  }

  function hasFilter() {
    return !!(
      state.config &&
      state.config.filter &&
      (state.config.filter.sourceSelector ||
        typeof state.config.filter.onClick === "function")
    );
  }

  function hasActions() {
    return !!(state.config && Array.isArray(state.config.actions) && state.config.actions.length);
  }

  function escapeHtml(text) {
    return $("<div>").text(text || "").html();
  }

  function iconHtml(icon) {
    if (!icon) return "";
    return '<i class="' + escapeHtml(icon) + '"></i>';
  }

  function sourceLabel($source, fallback) {
    const title = ($source.attr("title") || "").trim();
    const text = ($source.text() || "").replace(/\s+/g, " ").trim();
    return title || text || fallback || "Aksi";
  }

  function restoreMovedSources() {
    if (!state.movedSources.length) return;

    for (let i = state.movedSources.length - 1; i >= 0; i--) {
      const moved = state.movedSources[i];
      if (moved.placeholder && moved.placeholder.parentNode) {
        $(moved.placeholder).replaceWith(moved.$source);
      }
    }

    state.movedSources = [];
  }

  function moveSourceToSheet(selector, $target) {
    const $source = $(selector).first();
    if (!$source.length) return false;

    const placeholder = document.createComment("sigapp-mobile-bottom-nav-source");
    $source.before(placeholder);
    $target.append($source);
    state.movedSources.push({
      $source: $source,
      placeholder: placeholder,
    });

    return true;
  }

  function finishSheetClose() {
    if (sheetCloseTimer) {
      window.clearTimeout(sheetCloseTimer);
      sheetCloseTimer = null;
    }

    restoreMovedSources();
    state.activeSheet = null;
    $(".sigapp-mobile-sheet, .sigapp-mobile-sheet-backdrop").removeClass(
      "is-active is-closing"
    );
    $(".sigapp-mobile-sheet").attr("aria-hidden", "true");
    $("#sigapp-mobile-filter-sheet .sigapp-mobile-sheet-body").empty();
    $("#sigapp-mobile-action-sheet .sigapp-mobile-sheet-body").empty();
    navButton("filter").removeClass("is-active");
    navButton("actions").removeClass("is-active");
  }

  function closeSheet(animate = true) {
    if (!animate || window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      finishSheetClose();
      return;
    }

    const $sheet = $(".sigapp-mobile-sheet.is-active").first();
    if (!$sheet.length) return;

    if (sheetCloseTimer) {
      window.clearTimeout(sheetCloseTimer);
    }

    state.activeSheet = null;
    $sheet.removeClass("is-active").addClass("is-closing").attr("aria-hidden", "true");
    $(".sigapp-mobile-sheet-backdrop")
      .removeClass("is-active")
      .addClass("is-closing");
    navButton("filter").removeClass("is-active");
    navButton("actions").removeClass("is-active");

    sheetCloseTimer = window.setTimeout(finishSheetClose, 220);
  }

  function emptyMessage(message) {
    return '<div class="sigapp-mobile-sheet-empty">' + escapeHtml(message) + "</div>";
  }

  function openSheet(sheetName) {
    if (!isMobile()) return;

    closeSheet(false);

    let $sheet = null;
    if (sheetName === "filter") {
      $sheet = $("#sigapp-mobile-filter-sheet");
      renderFilterSheet();
      navButton("filter").addClass("is-active");
    } else if (sheetName === "actions") {
      $sheet = $("#sigapp-mobile-action-sheet");
      renderActionSheet();
      navButton("actions").addClass("is-active");
    }

    if (!$sheet || !$sheet.length) return;

    state.activeSheet = sheetName;
    $(".sigapp-mobile-sheet-backdrop").addClass("is-active");
    $sheet.addClass("is-active").attr("aria-hidden", "false");
  }

  function renderFilterSheet() {
    const $body = $('#sigapp-mobile-filter-sheet [data-sigapp-mobile-filter-body]');
    restoreMovedSources();
    $body.empty();

    if (
      !hasFilter() ||
      !state.config.filter.sourceSelector ||
      !moveSourceToSheet(state.config.filter.sourceSelector, $body)
    ) {
      $body.html('<div class="text-muted text-center py-1">Filter belum tersedia.</div>');
    }
  }

  function createDescriptorActionButton(action) {
    const $source = action.sourceSelector ? $(action.sourceSelector).first() : $();
    const label = action.label || sourceLabel($source, "Aksi");
    const sourceIcon = $source.find("i").first().attr("class");
    const btnClass = action.className || "btn btn-outline-primary";
    const $btn = $(
      '<button type="button" class="sigapp-mobile-action-btn ' +
        escapeHtml(btnClass) +
        '">' +
        iconHtml(action.icon || sourceIcon) +
        "<span>" +
        escapeHtml(label) +
        "</span></button>",
    );

    if ($source.length && ($source.prop("disabled") || $source.hasClass("disabled"))) {
      $btn.prop("disabled", true);
    }

    $btn.on("click", function (event) {
      event.preventDefault();
      closeSheet(false);

      window.setTimeout(function () {
        if (typeof action.onClick === "function") {
          action.onClick();
          return;
        }

        if (typeof action.onClick === "string" && action.onClick.trim() !== "") {
          new Function(action.onClick).call(window);
          return;
        }

        if ($source.length) {
          $source.trigger("click");
        }
      }, 80);
    });

    return $btn;
  }

  function renderActionSheet() {
    const $body = $('#sigapp-mobile-action-sheet [data-sigapp-mobile-action-body]');
    const actions = state.config && Array.isArray(state.config.actions) ? state.config.actions : [];

    restoreMovedSources();
    $body.empty();

    if (!actions.length) {
      $body.html(emptyMessage("Aksi belum tersedia."));
      return;
    }

    let $currentList = null;
    function flushActionList() {
      if ($currentList && $currentList.children().length) {
        $body.append($currentList);
      }
      $currentList = null;
    }

    actions.forEach(function (action) {
      if (!action) return;

      if (action.type === "divider") {
        flushActionList();
        if (
          $body.children().length &&
          !$body.children().last().is("hr.sigapp-mobile-action-divider")
        ) {
          $body.append('<hr class="sigapp-mobile-action-divider">');
        }
        return;
      }

      const isDomAction =
        action.type === "dom" ||
        (action.sourceSelector && !action.label && !action.onClick);

      if (isDomAction) {
        flushActionList();
        if (action.sourceSelector) {
          moveSourceToSheet(action.sourceSelector, $body);
        }
        return;
      }

      if (!$currentList) {
        $currentList = $('<div class="sigapp-mobile-action-list"></div>');
      }
      $currentList.append(createDescriptorActionButton(action));
    });

    flushActionList();

    while ($body.children().last().is("hr.sigapp-mobile-action-divider")) {
      $body.children().last().remove();
    }

    const $availableActions = $body
      .find(".sigapp-mobile-action-btn, button, a, .custom-switch, .custom-control")
      .filter(function () {
        const $item = $(this);
        return (
          !$item.hasClass("mobile-menu-trigger") &&
          !$item.closest(".hidden, .d-none, [hidden]").length
        );
      });

    if (!$availableActions.length) {
      $body.append(emptyMessage("Aksi belum tersedia."));
    }
  }

  function openMobileMenu() {
    $("body").addClass("menu-open");
    $(".sidenav-overlay").addClass("show");
  }

  function closeMobileMenu() {
    $("body").removeClass("menu-open");
    $(".sidenav-overlay").removeClass("show");
  }

  function runMenu() {
    if (isMobile() && $("body").hasClass("sigapp-mobile-bottom-nav-ready")) {
      closeSheet(false);
      if ($("body").hasClass("menu-open")) {
        closeMobileMenu();
      } else {
        openMobileMenu();
      }
      return;
    }

    const $menuToggle = $(".header-navbar .menu-toggle").first();
    if ($menuToggle.length) {
      $menuToggle.trigger("click");
      return;
    }

    $("body").toggleClass("menu-open");
  }

  function refresh() {
    const ready = isMobile();
    $("body").toggleClass("sigapp-mobile-bottom-nav-ready", ready);

    if (!ready) {
      closeSheet(false);
      return;
    }

    const pathname =
      window.location && window.location.pathname
        ? window.location.pathname.toLowerCase()
        : "";
    navButton("siteplan").toggleClass("is-route-active", pathname.indexOf("/siteplan") !== -1);
    navButton("permohonan").toggleClass("is-route-active", pathname.indexOf("/permohonan") !== -1);

    const showMenu = !(state.config && state.config.showMenu === false);
    navButton("menu").prop("hidden", !showMenu);

    const filterEnabled = hasFilter();
    navButton("filter")
      .prop("hidden", false)
      .prop("disabled", !filterEnabled)
      .toggleClass("is-disabled", !filterEnabled)
      .attr("aria-disabled", filterEnabled ? "false" : "true");

    const actionsEnabled = hasActions();
    navButton("actions")
      .prop("hidden", false)
      .prop("disabled", !actionsEnabled)
      .toggleClass("is-disabled", !actionsEnabled)
      .attr("aria-disabled", actionsEnabled ? "false" : "true");
  }

  function register(config) {
    const incoming = config || {};
    const nextConfig = $.extend(true, {}, defaults, state.config || {});

    if (Object.prototype.hasOwnProperty.call(incoming, "filter")) {
      nextConfig.filter = incoming.filter;
    }
    if (Object.prototype.hasOwnProperty.call(incoming, "actions")) {
      nextConfig.actions = incoming.actions;
    }
    if (Object.prototype.hasOwnProperty.call(incoming, "showBack")) {
      nextConfig.showBack = incoming.showBack;
    }
    if (Object.prototype.hasOwnProperty.call(incoming, "showMenu")) {
      nextConfig.showMenu = incoming.showMenu;
    }

    state.config = nextConfig;

    $(function () {
      refresh();
    });
  }

  window.SIGAPPMobileBottomNav = {
    register: register,
    open: openSheet,
    close: closeSheet,
    refresh: refresh,
  };

  $("#sigapp-mobile-bottom-nav").on("click", "[data-sigapp-mobile-nav]", function (event) {
    const $btn = $(this);
    if ($btn.prop("disabled") || $btn.hasClass("is-disabled")) {
      event.preventDefault();
      return;
    }

    const target = $btn.data("sigapp-mobile-nav");

    if (target === "menu") return runMenu();
    if (target === "siteplan" || target === "permohonan") {
      closeSheet(false);
      return;
    }
    if (target === "filter") {
      if (!hasFilter()) return;
      if (state.config && state.config.filter && typeof state.config.filter.onClick === "function") {
        closeSheet(false);
        state.config.filter.onClick();
        return;
      }
      if (state.activeSheet === "filter") {
        return closeSheet();
      }
      return openSheet("filter");
    }
    if (target === "actions") {
      if (!hasActions()) return;
      if (state.activeSheet === "actions") {
        return closeSheet();
      }
      return openSheet("actions");
    }
  });

  $("#sigapp-mobile-action-sheet").on("click", "button, a, .btn", function (event) {
    const $target = $(event.target);
    if ($target.closest(".custom-control").length || $target.is("input, select, textarea")) {
      return;
    }
    if ($(this).closest(".sigapp-mobile-action-list").length) {
      return;
    }
    window.setTimeout(function () {
      if (state.activeSheet === "actions") {
        closeSheet(false);
      }
    }, 60);
  });

  $(document).on("click", "[data-sigapp-mobile-close]", closeSheet);
  $(document).on("keyup", function (event) {
    if (event.key === "Escape") closeSheet();
  });
  $(window).on("resize orientationchange", refresh);

  $(function () {
    refresh();
  });

  document.addEventListener(
    "click",
    function (event) {
      if (
        !isMobile() ||
        !$("body").hasClass("sigapp-mobile-bottom-nav-ready") ||
        !$("body").hasClass("menu-open")
      ) {
        return;
      }

      if (event.target && event.target.closest && event.target.closest(".sidenav-overlay")) {
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();
        closeMobileMenu();
      }
    },
    true,
  );

  queuedConfigs.forEach(register);
  queuedConfigs.length = 0;
  queuedConfigs.push = function (config) {
    register(config);
    return 1;
  };
})(window, window.jQuery);

// buatOpsiSelect('kategoriPekerjaan', data);

const list_pekerjaan = {
        "Pekerjaan Persiapan": ["Persiapan Pembersihan lokasi", "Pemasangan bouplank"],
        "Pekerjaan Pondasi": ["Galian tanah pondasi", "Pasangan Pondasi Batu kali", "Pasangan Pondasi plat Setempat", "Instalasi Pipa Air Kotor pendam 3 inch", "Instalasi Pipa Air Kotor Pendam 4 inch", "Instalasi Pipa Air Kotor Pendam lebih dari 4 inch", "Urugan tanah pondasi tinggi 0-20 cm dari jalan lingkungan", "Urugan tanah pondasi tinggi 20-50 cm dari jalan lingkungan", "Urugan tanah pondasi tinggi lebih dari 50 cm dari jalan lingkungan"],
        "Pekerjaan Pembesian/Kontruksi": ["Rangkaian pemasangan besi/tulangan pada sloof Bawah", "Rangkaian pemasangan Pasang besi/tulangan pada Ring Balok/balok atas", "Rangkaian pemasangan besi/tulangan pada kolom", "Rangkaian pemasangan besi/tulangan pada sopi-sopi/Gewel/gunungan", "Rangkaian pemasangan pertemuan Besi Tulangan antara Kolom dan Sloof Bawah", "Rangkaian pemasangan pertemuan Tulangan antara Kolom dan Ring Balk/balok atas", "Rangkaian pemasangan pertemuan Tulangan antara Kolom, Ring Balk/balok atas dan sopi-sopi/gunungan", ],
        "Pekerjaan Cor Beton": ["Cor Beton sloof bawah", "Cor Beton Ring Balk/balok atas", "Tangga Beton (jika rumah 2 lantai)", "Plat Lantai Beton lantai 2", "Plat Lantai Beton lantai"],
        "Pekerjaan Pasangan Dinding": ["Pasang Bata/Batako/Bata Ringan/Jenis lain", "Plesteran tebal", "Acian semen", "Pasangan keramik dinding kamar mandi", "Pasangan keramik dinding dapur"],
        "Pekerjaan Atap": ["Rangka atap & Kuda Kuda", "Tutup atap/genting", "Genting bubung", "Listplang kayu", "Talang sudut"],
        "Pekerjaan Instalasi": ["Instalasi Air bersih", "Instalasi/Jaringan Listrik"],
        "Pekerjaan Langit-langit (Plapond)": ["Rangka plapond", "Penutup plapond"],
        "Pekerjaan Lantai": ["Lantai kerja (pasir lantai)", "Penutup lantai"],
        "Pekerjaan kusen": ["Kusen/pintu Utama", "Jendela Utama/jendela teras", "Kusen/pintu Kamar", "Jendela Kamar"],
        "Pekerjaan Kaca dan Kunci": ["Pasang kaca jendela", "Pasang kunci tanam pintu", "Pasang kunci kamar mandi", "Pasang engsel pintu", "Pasang engsel jendela", "Pasang tulak angin/Hak angin /windows stay"],
        "Pekerjaan Sanitasi": ["Pasang closet", "Pasang washtafel", "Pasang bak mandi", "Pasang bak cuci piring", "Septictank"],
        "Pekerjaan Finishing & Pegecatan": ["Pengecatan kusen", "Pengecatan pintu dan jendela", "Pengecatan Plapond", "Pengecatan tembok"]
    };

window.copyCoordinateToClipboard = function(el, text) {
    if (!text || text === '-' || text === '-, -') return;
    const prevHtml = el.innerHTML;
    const onSuccess = () => {
        el.innerHTML = '<i class="fas fa-check text-success mr-50"></i> <span class="text-success">Tersalin!</span>';
        setTimeout(() => { el.innerHTML = prevHtml; }, 1500);
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(onSuccess).catch(() => fallback());
    } else {
        fallback();
    }

    function fallback() {
        const textArea = document.createElement("textarea");
        textArea.value = text;
        textArea.style.position = "fixed";
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            if(document.execCommand('copy')) onSuccess();
        } catch (err) {}
        document.body.removeChild(textArea);
    }
};

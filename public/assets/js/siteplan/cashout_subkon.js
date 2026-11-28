(function ($) {
  "use strict";

  if (window.__SIGAPP_COS_MODAL_INIT__) {
    return;
  }
  window.__SIGAPP_COS_MODAL_INIT__ = true;

  // Ensure legacy global state object exists on every host page
  window.state = window.state || {
    status: { tab: { isClosed: false } },
    id_cashout_subkon: null,
  };

  var PRESET_6_TERMIN = [20, 20, 20, 20, 15, 5];

  var DETAIL_STATUS_BADGE = {
    0: "<span class='badge badge-primary'>SPK Terbit</span>",
    1: "<span class='badge badge-secondary'>Kontrabon / Jatuh Tempo</span>",
    2: "<span class='badge badge-info'>SPP Diajukan</span>",
    3: "<span class='badge badge-warning'>Diajukan ke Direksi</span>",
    4: "<span class='badge badge-success'>Lunas / Dibayar</span>",
    5: "<span class='badge badge-danger'>Void / Dibatalkan</span>",
  };

  var HISTORY_STATUS_ICON = {
    0: ["bg-primary", "fa fa-plus"],
    1: ["bg-secondary", "fa fa-calendar"],
    2: ["bg-info", "fa fa-file"],
    3: ["bg-warning", "fa fa-share"],
    4: ["bg-success", "fa fa-check"],
    5: ["bg-danger", "fa fa-ban"],
  };

  var CONTRACT_STATUS_LABELS = {
    0: "Berjalan",
    1: "Selesai Penuh",
    2: "Selesai Sebagian / Ganti Subkon",
    3: "Void / Dibatalkan",
  };

  var modalRuntime = {
    metaPromise: null,
    permissions: null,
    cashoutV2Url: null,
    activeProjectId: null,
    currentContract: null,
    currentSubkon: null,
    currentKavlings: [],
    currentDetails: [],
    relatedContracts: [],
    replacedFrom: null,
    replacedBy: null,
    currentProyekId: null,
    isEditable: false,
    historyInFlight: false,
    lastHistoryFetchAt: 0,
    lastHistoryContractId: null,
    crMode: "close",
    crContract: null,
    crSubmitting: false,
    spkSubmitting: false,
    blockingSwalActive: false,
    subkonPicker: {
      cos: { mode: "new", snapshot: null },
      cr: { mode: "new", snapshot: null },
    },
  };

  /* ========================================================================
     1. Utilities: CSRF, Formatting, Escaping, Alerts, Modal Lifecycle
     ======================================================================== */

  function getBaseUrl() {
    if (typeof base_url !== "undefined" && base_url) {
      return String(base_url).replace(/\/+$/, "") + "/";
    }
    return "/";
  }

  function getConfigUrls() {
    var cfg = window.KEUANGAN_CASHOUT_SUBKON_CONFIG || {};
    var u = cfg.urls || {};
    var b = getBaseUrl();
    return {
      meta: u.meta || b + "api/keuangan/cashout-subkon/meta",
      kontrabon: u.kontrabon || b + "api/keuangan/cashout-subkon/kontrabon",
      ajukanSpp: u.ajukanSpp || b + "api/keuangan/cashout-subkon/ajukan-spp",
      ajukanDireksi: u.ajukanDireksi || b + "api/keuangan/cashout-subkon/ajukan-direksi",
      revertStatus: u.revertStatus || b + "api/keuangan/cashout-subkon/revert-status",
      closeContract: u.closeContract || b + "api/keuangan/cashout-subkon/close",
      replaceSubkon: u.replaceSubkon || b + "api/keuangan/cashout-subkon/replace-subkon",
      cashoutV2: u.cashoutV2 || b + "keuangan/cashout",
      ambil: b + "cashout/subkon/ambil",
      save: b + "cashout/subkon/save",
      history: b + "cashout/subkon/history",
      subkonList: b + "subkon/list/ambil?format=raw",
      kavlingList: b + "kavling/list/ambil",
    };
  }

  function readCookie(name) {
    if (!document.cookie) return "";
    var prefix = name + "=";
    var parts = document.cookie.split(";");
    for (var i = 0; i < parts.length; i++) {
      var c = parts[i].trim();
      if (c.indexOf(prefix) === 0) {
        return decodeURIComponent(c.substring(prefix.length));
      }
    }
    return "";
  }

  function getCsrfName() {
    if (typeof csrfName !== "undefined" && csrfName) {
      return csrfName;
    }
    if (window.KEUANGAN_CASHOUT_SUBKON_CONFIG && window.KEUANGAN_CASHOUT_SUBKON_CONFIG.csrfName) {
      return window.KEUANGAN_CASHOUT_SUBKON_CONFIG.csrfName;
    }
    return "csrf_test_name";
  }

  function getCsrfHash() {
    var fromCookie = readCookie("csrf_cookie_name");
    if (fromCookie) {
      return fromCookie;
    }
    if (typeof csrfHash !== "undefined" && csrfHash) {
      return csrfHash;
    }
    if (window.csrfHash) {
      return window.csrfHash;
    }
    if (window.KEUANGAN_CASHOUT_SUBKON_CONFIG && window.KEUANGAN_CASHOUT_SUBKON_CONFIG.csrfHash) {
      return window.KEUANGAN_CASHOUT_SUBKON_CONFIG.csrfHash;
    }
    return "";
  }

  function syncCashoutSubkonToken(response) {
    var nextToken = (response && response.token) ? String(response.token) : readCookie("csrf_cookie_name");
    if (!nextToken) {
      return;
    }
    if (typeof csrfHash !== "undefined") {
      try {
        csrfHash = nextToken; // eslint-disable-line no-undef
      } catch (e) {
        // ignore if non-writable
      }
    }
    window.csrfHash = nextToken;
    if (window.KEUANGAN_CASHOUT_SUBKON_CONFIG) {
      window.KEUANGAN_CASHOUT_SUBKON_CONFIG.csrfHash = nextToken;
    }
    $('input[name="' + getCsrfName() + '"]').val(nextToken);
  }

  function cashoutSubkonPostData(data) {
    var payload = $.extend({}, data || {});
    payload[getCsrfName()] = getCsrfHash();
    return payload;
  }

  function cashoutSubkonHeaders() {
    var hash = getCsrfHash();
    return hash ? { "X-CSRF-TOKEN": hash } : {};
  }

  function extractAjaxError(xhr, fallback) {
    var json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
    if (!json && xhr && xhr.responseText) {
      try {
        json = JSON.parse(xhr.responseText);
      } catch (e) {
        json = null;
      }
    }
    if (json) {
      syncCashoutSubkonToken(json);
      if (json.messages) return String(json.messages);
      if (json.message) return String(json.message);
    }
    return fallback || "Terjadi kesalahan saat memproses permintaan.";
  }

  function escapeHtml(value) {
    return $("<div>").text(value === null || value === undefined ? "" : String(value)).html();
  }

  function escapeAttr(value) {
    return escapeHtml(value).replace(/`/g, "&#96;");
  }

  function isValNotEmpty(val) {
    if (typeof isNotEmpty === "function") {
      return isNotEmpty(val);
    }
    if (val === null || val === undefined || val === "") return false;
    if (Array.isArray(val)) return val.length > 0;
    if (typeof val === "object") return Object.keys(val).length > 0;
    return true;
  }

  function round2(val) {
    var n = Number(val || 0);
    if (!isFinite(n)) return 0;
    return Math.round((n + Number.EPSILON) * 100) / 100;
  }

  function parseNumeric(val) {
    if (val === null || val === undefined || val === "") return 0;
    if (typeof val === "number") return isFinite(val) ? val : 0;
    var s = String(val).trim().replace(/[^\d.,-]/g, "");
    if (!s) return 0;
    if (s.indexOf(",") !== -1 && s.indexOf(".") !== -1) {
      if (s.lastIndexOf(",") > s.lastIndexOf(".")) {
        s = s.replace(/\./g, "").replace(",", ".");
      } else {
        s = s.replace(/,/g, "");
      }
    } else if ((s.match(/\./g) || []).length > 1) {
      s = s.replace(/\./g, "");
    } else {
      s = s.replace(/,/g, "");
    }
    var num = parseFloat(s);
    return isFinite(num) ? num : 0;
  }

  function formatInputNumber(val) {
    var n = round2(val);
    if (!isFinite(n)) n = 0;
    var parts = String(n).split(".");
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    return parts.length > 1 ? parts[0] + "." + parts[1] : parts[0];
  }

  function formatPercentInput(val) {
    var n = round2(val);
    if (!isFinite(n)) return "0";
    return Number.isInteger(n) ? String(n) : String(n);
  }

  function formatMoneyRp(val) {
    var n = round2(val);
    var hasFrac = Math.abs(n - Math.round(n)) > 0.004;
    return (
      "Rp " +
      n.toLocaleString("id-ID", {
        minimumFractionDigits: hasFrac ? 2 : 0,
        maximumFractionDigits: hasFrac ? 2 : 0,
      })
    );
  }

  function todayIso() {
    var cfg = window.KEUANGAN_CASHOUT_SUBKON_CONFIG || {};
    if (cfg.today && /^\d{4}-\d{2}-\d{2}$/.test(String(cfg.today))) {
      return String(cfg.today);
    }
    var d = new Date();
    var m = String(d.getMonth() + 1).padStart(2, "0");
    var day = String(d.getDate()).padStart(2, "0");
    return d.getFullYear() + "-" + m + "-" + day;
  }

  function formatDateDisplay(dateStr) {
    if (!dateStr) return "-";
    var raw = String(dateStr).trim();
    if (!raw || raw === "0000-00-00" || raw === "0000-00-00 00:00:00") return "-";
    var match = raw.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!match) return raw;
    var months = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
    return match[3] + " " + (months[parseInt(match[2], 10) - 1] || match[2]) + " " + match[1];
  }

  function formatDateTimeDisplay(dtStr) {
    if (!dtStr) return "-";
    var raw = String(dtStr).trim();
    if (!raw || raw.indexOf("0000-00-00") === 0) return "-";
    if (typeof format_datetime === "function") {
      try {
        return format_datetime(raw);
      } catch (e) {
        // fallback below
      }
    }
    var parts = raw.split(" ");
    return formatDateDisplay(parts[0]) + (parts[1] ? " " + parts[1].slice(0, 5) : "");
  }

  function formatFileSize(bytes) {
    var b = Number(bytes || 0);
    if (b >= 1024 * 1024) return (b / (1024 * 1024)).toFixed(2) + " MB";
    if (b >= 1024) return Math.round(b / 1024) + " KB";
    return b + " B";
  }

  function notifySuccess(message) {
    modalRuntime.blockingSwalActive = false;
    if (typeof Swal !== "undefined") {
      fixModalFocusForSwal();
      Swal.fire({
        icon: "success",
        title: "Berhasil",
        text: message || "Data berhasil disimpan.",
        timer: 2200,
        showConfirmButton: false,
      });
      return;
    }
    if (typeof swal === "function") {
      swal("success", message || "Berhasil");
      return;
    }
    window.alert(message || "Berhasil");
  }

  function notifyError(message, title) {
    modalRuntime.blockingSwalActive = false;
    if (typeof Swal !== "undefined") {
      fixModalFocusForSwal();
      Swal.fire({
        icon: "error",
        title: title || "Gagal",
        text: message || "Terjadi kesalahan.",
      });
      return;
    }
    if (typeof swal === "function") {
      swal("error", message || "Terjadi kesalahan");
      return;
    }
    window.alert(message || "Terjadi kesalahan");
  }

  function fixModalFocusForSwal() {
    if (!$.fn.modal || !$.fn.modal.Constructor) return;
    $.fn.modal.Constructor.prototype.enforceFocus = function () {};
    $.fn.modal.Constructor.prototype._enforceFocus = function () {};
  }

  function showBlockingProgress(title, text) {
    $("#loading").removeClass("hidden");
    if (typeof Swal !== "undefined") {
      fixModalFocusForSwal();
      modalRuntime.blockingSwalActive = true;
      Swal.fire({
        title: title || "Memproses data...",
        text: text || "Mohon tunggu sebentar...",
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        customClass: { popup: "cos-swal-popup" },
        didOpen: function () {
          if (!modalRuntime.blockingSwalActive) {
            Swal.close();
            return;
          }
          Swal.showLoading();
        },
      });
    }
  }

  function hideBlockingProgress() {
    $("#loading").addClass("hidden");
    if (typeof Swal !== "undefined") {
      if (modalRuntime.blockingSwalActive) {
        modalRuntime.blockingSwalActive = false;
        if (Swal.isVisible()) {
          Swal.close();
        }
      } else if (Swal.isVisible() && Swal.isLoading()) {
        Swal.close();
      }
    } else {
      modalRuntime.blockingSwalActive = false;
    }
  }

  function clearFieldInvalidState($el) {
    if (!$el || !$el.length) return;
    $el.removeClass("is-invalid");
    if ($el.is("select")) {
      $el.next(".select2-container").removeClass("select2-container--invalid");
    }
    if ($el[0] && $el[0]._flatpickr && $el[0]._flatpickr.altInput) {
      $($el[0]._flatpickr.altInput).removeClass("is-invalid");
    }
    if ($el.hasClass("flatpickr-input")) {
      $el.prev("input.flatpickr-input").removeClass("is-invalid");
      $el.next("input.flatpickr-input").removeClass("is-invalid");
    }
    if ($el.is("#fm-cashout-subkon-file_surat")) {
      $("#dz-spk").removeClass("is-invalid");
    }
  }

  function clearInvalidFields(scope) {
    var $scope = $(scope);
    if (!$scope.length) return;
    $scope.find(".is-invalid").removeClass("is-invalid");
    $scope.find(".select2-container--invalid").removeClass("select2-container--invalid");
  }

  function scrollElementIntoModalView($target) {
    if (!$target || !$target.length) return;
    var $modalBody = $target.closest(".modal-body");
    if ($modalBody.length) {
      var bodyRect = $modalBody[0].getBoundingClientRect();
      var elRect = $target[0].getBoundingClientRect();
      var targetTop = $modalBody.scrollTop() + (elRect.top - bodyRect.top) - 96;
      $modalBody.stop(true).animate({ scrollTop: Math.max(0, targetTop) }, 220);
      return;
    }
    if (typeof $target[0].scrollIntoView === "function") {
      $target[0].scrollIntoView({ behavior: "smooth", block: "center" });
    }
  }

  function markInvalidField(el) {
    var $el = el instanceof $ ? el : $(el);
    if (!$el || !$el.length) return;

    var $visualTarget = $el;
    var $focusTarget = $el;

    if ($el.is("#fm-cashout-subkon-file_surat")) {
      var $dz = $("#dz-spk");
      if ($dz.length) {
        $dz.addClass("is-invalid");
        $visualTarget = $dz;
        $focusTarget = $dz;
      }
    } else if ($el.is("select") && $el.next(".select2-container").length) {
      var $s2 = $el.next(".select2-container");
      $el.addClass("is-invalid");
      $s2.addClass("select2-container--invalid");
      $visualTarget = $s2;
      var $selection = $s2.find(".select2-selection");
      $focusTarget = $selection.length ? $selection : $el;
    } else if ($el[0] && $el[0]._flatpickr && $el[0]._flatpickr.altInput) {
      var $alt = $($el[0]._flatpickr.altInput);
      $el.addClass("is-invalid");
      $alt.addClass("is-invalid");
      $visualTarget = $alt;
      $focusTarget = $alt;
    } else {
      $el.addClass("is-invalid");
    }

    scrollElementIntoModalView($visualTarget);
    if ($focusTarget && $focusTarget.length && !$focusTarget.prop("disabled")) {
      setTimeout(function () {
        try {
          $focusTarget.trigger("focus");
        } catch (err) {
          // ignore non-focusable targets
        }
      }, 120);
    }
  }

  function notifyValidationToast(message, $focusEl) {
    if ($focusEl) {
      markInvalidField($focusEl);
    }
    var msg = message || "Mohon lengkapi data yang wajib diisi.";
    if (typeof Swal !== "undefined") {
      fixModalFocusForSwal();
      Swal.fire({
        toast: true,
        position: "top-end",
        icon: "warning",
        title: msg,
        showConfirmButton: false,
        showCloseButton: true,
        timer: 4500,
        timerProgressBar: true,
      });
      return;
    }
    notifyError(msg, "Validasi Form");
  }

  function computeDetailPaidAmount(d) {
    var st = Number(d && d.status !== undefined ? d.status : 0);
    if (st === 5) return 0;
    var nominal = round2(parseNumeric(d && d.nominal));
    if (st === 4 || Number(d && d.is_paid !== undefined ? d.is_paid : 0) === 1) {
      return nominal;
    }
    var covered = round2(parseNumeric(d && d.nominal_covered));
    return covered > 0 ? Math.min(nominal, covered) : 0;
  }

  function computeContractFinancialSummary(contract, details) {
    var c = contract || {};
    var list = Array.isArray(details) ? details : [];
    var totalNominal = round2(parseNumeric(c.total_nominal));

    var hasBackendPaid =
      c.total_sudah_cair !== undefined &&
      c.total_sudah_cair !== null &&
      c.total_sudah_cair !== "";
    var totalPaid = hasBackendPaid ? round2(parseNumeric(c.total_sudah_cair)) : 0;

    if (!hasBackendPaid) {
      list.forEach(function (d) {
        totalPaid = round2(totalPaid + computeDetailPaidAmount(d));
      });
    }

    var hasBackendRemaining =
      c.total_sisa_belum_bayar !== undefined &&
      c.total_sisa_belum_bayar !== null &&
      c.total_sisa_belum_bayar !== "";
    var totalRemaining = hasBackendRemaining
      ? Math.max(0, round2(parseNumeric(c.total_sisa_belum_bayar)))
      : Math.max(0, round2(totalNominal - totalPaid));

    return {
      total_nominal: totalNominal,
      total_sudah_cair: totalPaid,
      total_sisa_belum_bayar: totalRemaining,
    };
  }

  var SUBKON_PICKER_CONFIG = {
    cos: {
      select: "#fm-cashout-subkon-id_subkon",
      nama: "#fm-cashout-subkon-nama_subkon",
      hp1: "#fm-cashout-subkon-hp1_subkon",
      alamat: "#fm-cashout-subkon-alamat_subkon",
      toolbar: "#cos-subkon-toolbar",
      badge: "#cos-subkon-mode-badge",
      btnEdit: "#btn-cos-edit-subkon",
      btnCancel: "#btn-cos-cancel-edit-subkon",
      btnNew: "#btn-cos-new-subkon",
    },
    cr: {
      select: "#cr-replace-id-subkon",
      nama: "#cr-replace-nama-subkon",
      hp1: "#cr-replace-hp1-subkon",
      alamat: "#cr-replace-alamat-subkon",
      toolbar: "#cr-subkon-toolbar",
      badge: "#cr-subkon-mode-badge",
      btnEdit: "#btn-cr-edit-subkon",
      btnCancel: "#btn-cr-cancel-edit-subkon",
      btnNew: "#btn-cr-new-subkon",
    },
  };

  function syncSubkonPickerUI(prefix) {
    var cfg = SUBKON_PICKER_CONFIG[prefix];
    var state = modalRuntime.subkonPicker[prefix];
    if (!cfg || !state) return;

    var formEditable = prefix === "cos" ? Boolean(modalRuntime.isEditable) : true;
    var isReadonly = state.mode === "readonly";
    var isEdit = state.mode === "edit";

    var $fields = $(cfg.nama + ", " + cfg.hp1 + ", " + cfg.alamat);
    $fields.prop("readonly", isReadonly).toggleClass("cos-input-readonly", isReadonly);

    var $toolbar = $(cfg.toolbar);
    var $badge = $(cfg.badge);
    var $btnEdit = $(cfg.btnEdit);
    var $btnCancel = $(cfg.btnCancel);
    var $btnNew = $(cfg.btnNew);

    if (!formEditable) {
      $toolbar.attr("hidden", true);
      $btnEdit.attr("hidden", true);
      $btnCancel.attr("hidden", true);
      $btnNew.attr("hidden", true);
      return;
    }

    $toolbar.removeAttr("hidden");
    $badge.removeClass("is-readonly is-edit is-new");

    if (isReadonly) {
      $badge.addClass("is-readonly").text("Subkon Terpilih (Read-only)");
      $btnEdit.removeAttr("hidden");
      $btnCancel.attr("hidden", true);
      $btnNew.removeAttr("hidden");
    } else if (isEdit) {
      $badge.addClass("is-edit").text("Mode Edit Subkon");
      $btnEdit.attr("hidden", true);
      $btnCancel.removeAttr("hidden");
      $btnNew.removeAttr("hidden");
    } else {
      $badge.addClass("is-new").text("Input Subkon Baru");
      $btnEdit.attr("hidden", true);
      $btnCancel.attr("hidden", true);
      $btnNew.removeAttr("hidden");
    }
  }

  function applySubkonPickerState(prefix, mode, snapshot, opts) {
    var cfg = SUBKON_PICKER_CONFIG[prefix];
    var state = modalRuntime.subkonPicker[prefix];
    if (!cfg || !state) return;

    var options = opts || {};
    var $sel = $(cfg.select);
    var $nama = $(cfg.nama);
    var $hp1 = $(cfg.hp1);
    var $alamat = $(cfg.alamat);

    if (mode === "readonly") {
      var snap = snapshot || state.snapshot || {};
      state.snapshot = {
        id_subkon: snap.id_subkon !== undefined ? String(snap.id_subkon || "") : String(snap.id || ""),
        nama_subkon: String(snap.nama_subkon || ""),
        hp1_subkon: String(snap.hp1_subkon || ""),
        alamat_subkon: String(snap.alamat_subkon || ""),
      };
      state.mode = "readonly";

      $nama.val(state.snapshot.nama_subkon);
      $hp1.val(state.snapshot.hp1_subkon);
      $alamat.val(state.snapshot.alamat_subkon);

      clearFieldInvalidState($sel);
      clearFieldInvalidState($nama);
      clearFieldInvalidState($hp1);
      clearFieldInvalidState($alamat);
      syncSubkonPickerUI(prefix);
      return;
    }

    if (mode === "edit") {
      if (!state.snapshot || !state.snapshot.id_subkon) {
        applySubkonPickerState(prefix, "new", null, options);
        return;
      }
      state.mode = "edit";
      syncSubkonPickerUI(prefix);
      if (options.focus !== false) {
        $nama.trigger("focus");
      }
      return;
    }

    // Mode "new"
    state.mode = "new";
    state.snapshot = null;

    if (options.clearSelect !== false) {
      $sel.val(null).trigger("change.select2");
    }
    if (options.clearInputs !== false) {
      $nama.val(options.prefillNama ? String(options.prefillNama) : "");
      $hp1.val("");
      $alamat.val("");
    }
    clearFieldInvalidState($sel);
    clearFieldInvalidState($nama);
    clearFieldInvalidState($hp1);
    clearFieldInvalidState($alamat);
    syncSubkonPickerUI(prefix);

    if (options.focusTarget === "hp1") {
      $hp1.trigger("focus");
    } else if (options.focus) {
      $nama.trigger("focus");
    }
  }

  function attachModalDirtyGuard(selector) {
    if (typeof window.initModalListener === "function") {
      window.initModalListener(selector);
    }
  }

  function closeModalSilently(selector) {
    var $modal = $(selector);
    if (typeof window.removeModalListener === "function") {
      window.removeModalListener(selector);
    } else {
      $modal.off("hide.bs.modal");
    }
    $modal.data("isConfirmedClose", true);
    $modal.modal("hide");
  }

  function resolveActiveProyekId() {
    if (modalRuntime.currentProyekId && Number(modalRuntime.currentProyekId) > 0) {
      return Number(modalRuntime.currentProyekId);
    }
    if (typeof dt_proyek === "object" && dt_proyek && Number(dt_proyek.id_proyek || 0) > 0) {
      return Number(dt_proyek.id_proyek);
    }
    if (typeof window.activeProyekId === "function") {
      var id = Number(window.activeProyekId() || 0);
      if (id > 0) return id;
    }
    if (window.SIGAPP && Number(window.SIGAPP.activeProyekId || 0) > 0) {
      return Number(window.SIGAPP.activeProyekId);
    }
    if (modalRuntime.activeProjectId && Number(modalRuntime.activeProjectId) > 0) {
      return Number(modalRuntime.activeProjectId);
    }
    return null;
  }

  function buildCashoutPrefillUrl(detailId, overrideProyekId) {
    var base = String(modalRuntime.cashoutV2Url || getConfigUrls().cashoutV2);
    var proyekId = Number(overrideProyekId || resolveActiveProyekId() || 0);
    var params = ["prefill_sources=" + encodeURIComponent("cashout_subkon_detail:" + Number(detailId))];
    if (proyekId > 0) {
      params.push("id_proyek=" + encodeURIComponent(String(proyekId)));
    }
    return base + (base.indexOf("?") === -1 ? "?" : "&") + params.join("&");
  }

  function getPermissions() {
    if (window.KEUANGAN_CASHOUT_SUBKON_META && window.KEUANGAN_CASHOUT_SUBKON_META.permissions) {
      return window.KEUANGAN_CASHOUT_SUBKON_META.permissions;
    }
    if (modalRuntime.permissions) {
      return modalRuntime.permissions;
    }
    return {};
  }

  function ensureCashoutSubkonMeta() {
    if (window.KEUANGAN_CASHOUT_SUBKON_META && window.KEUANGAN_CASHOUT_SUBKON_META.permissions) {
      modalRuntime.permissions = window.KEUANGAN_CASHOUT_SUBKON_META.permissions;
      if (window.KEUANGAN_CASHOUT_SUBKON_META.cashout_v2_url) {
        modalRuntime.cashoutV2Url = window.KEUANGAN_CASHOUT_SUBKON_META.cashout_v2_url;
      }
      if (window.KEUANGAN_CASHOUT_SUBKON_META.active_project && window.KEUANGAN_CASHOUT_SUBKON_META.active_project.id) {
        modalRuntime.activeProjectId = Number(window.KEUANGAN_CASHOUT_SUBKON_META.active_project.id);
      }
      return $.Deferred().resolve(window.KEUANGAN_CASHOUT_SUBKON_META).promise();
    }

    if (modalRuntime.metaPromise) {
      return modalRuntime.metaPromise;
    }

    var reqData = {};
    var proyekId = resolveActiveProyekId();
    if (proyekId) {
      reqData.id_proyek = proyekId;
    }

    modalRuntime.metaPromise = $.ajax({
      url: getConfigUrls().meta,
      type: "GET",
      dataType: "json",
      data: reqData,
    })
      .then(
        function (res) {
          syncCashoutSubkonToken(res);
          var data = (res && res.data) ? res.data : {};
          window.KEUANGAN_CASHOUT_SUBKON_META = data;
          modalRuntime.permissions = data.permissions || {};
          if (data.cashout_v2_url) {
            modalRuntime.cashoutV2Url = data.cashout_v2_url;
          }
          if (data.active_project && data.active_project.id) {
            modalRuntime.activeProjectId = Number(data.active_project.id);
          }
          return data;
        },
        function () {
          modalRuntime.metaPromise = null;
          return { permissions: modalRuntime.permissions || {} };
        }
      );

    return modalRuntime.metaPromise;
  }

  function refreshHostAfterMutation() {
    if (typeof window.reloadCashoutSubkonPage === "function") {
      window.reloadCashoutSubkonPage();
    } else if ($.fn.DataTable && $.fn.DataTable.isDataTable("#cashout-subkon-table")) {
      $("#cashout-subkon-table").DataTable().ajax.reload(null, false);
    }
    if (typeof loadSiteplanUrgentPanel === "function") {
      loadSiteplanUrgentPanel({ force: false });
    }
  }

  /* ========================================================================
     2. Shared Dropzone (.bpb-dropzone) Helper
     ======================================================================== */

  var ALLOWED_EXTS = ["pdf", "jpg", "jpeg", "png", "webp", "doc", "docx"];
  var MAX_FILE_BYTES = 10 * 1024 * 1024;

  function validateUploadedFile(file) {
    if (!file) return null;
    if (file.size > MAX_FILE_BYTES) {
      return "Ukuran file melebihi batas maksimal 10 MB.";
    }
    var name = String(file.name || "");
    var ext = name.lastIndexOf(".") !== -1 ? name.slice(name.lastIndexOf(".") + 1).toLowerCase() : "";
    if (ext && ALLOWED_EXTS.indexOf(ext) === -1) {
      return "Format file harus PDF, JPG, PNG, WEBP, atau DOC/DOCX.";
    }
    return null;
  }

  function renderSelectedFilePreview($preview, $input, file) {
    if (!file) {
      $preview.attr("hidden", true).empty();
      return;
    }
    var iconCls = file.type === "application/pdf" ? "fa-file-pdf text-danger" : (file.type && file.type.indexOf("image/") === 0 ? "fa-file-image text-primary" : "fa-file-alt text-primary");
    $preview
      .html(
        '<div class="d-flex align-items-center min-w-0" style="gap:.45rem;">' +
          '<i class="fas ' + iconCls + '"></i>' +
          '<span class="text-truncate font-weight-bold">' + escapeHtml(file.name) + "</span>" +
          '<small class="text-muted text-nowrap">(' + escapeHtml(formatFileSize(file.size)) + ")</small>" +
        "</div>" +
        '<button type="button" class="btn btn-sm btn-link text-danger p-0 cos-clear-selected-file" aria-label="Hapus file terpilih">' +
          '<i class="fas fa-times"></i>' +
        "</button>"
      )
      .removeAttr("hidden");

    $preview.find(".cos-clear-selected-file").off("click").on("click", function () {
      $input.val("");
      $preview.attr("hidden", true).empty();
    });
  }

  function bindBpbDropzone(dropzoneSel, inputSel, previewSel) {
    var $dz = $(dropzoneSel);
    var $input = $(inputSel);
    var $preview = $(previewSel);
    if (!$dz.length || !$input.length) return;

    function handleFileSelection(file) {
      if (!file) {
        renderSelectedFilePreview($preview, $input, null);
        return;
      }
      var err = validateUploadedFile(file);
      if (err) {
        $input.val("");
        renderSelectedFilePreview($preview, $input, null);
        notifyError(err, "File Tidak Valid");
        return;
      }
      $dz.removeClass("is-invalid");
      renderSelectedFilePreview($preview, $input, file);
    }

    $dz.on("click", function () {
      if ($dz.hasClass("is-disabled") || $input.prop("disabled")) return;
      $input.trigger("click");
    });

    $dz.on("keydown", function (e) {
      if ($dz.hasClass("is-disabled") || $input.prop("disabled")) return;
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        $input.trigger("click");
      }
    });

    $dz.on("dragenter dragover", function (e) {
      e.preventDefault();
      e.stopPropagation();
      if ($dz.hasClass("is-disabled") || $input.prop("disabled")) return;
      $dz.addClass("is-dragging");
    });

    $dz.on("dragleave dragend drop", function (e) {
      e.preventDefault();
      e.stopPropagation();
      $dz.removeClass("is-dragging");
    });

    $dz.on("drop", function (e) {
      if ($dz.hasClass("is-disabled") || $input.prop("disabled")) return;
      var files = e.originalEvent && e.originalEvent.dataTransfer ? e.originalEvent.dataTransfer.files : null;
      if (!files || !files.length) return;
      var file = files[0];
      try {
        var dt = new DataTransfer();
        dt.items.add(file);
        $input[0].files = dt.files;
      } catch (err) {
        // Fallback when DataTransfer constructor is restricted
      }
      handleFileSelection(file);
    });

    $input.on("change", function () {
      var file = this.files && this.files[0] ? this.files[0] : null;
      handleFileSelection(file);
    });
  }

  /* ========================================================================
     3. Dynamic Termin Math & Validation Helpers
     ======================================================================== */

  function buildPresetTerminRows(totalNominal) {
    var total = round2(totalNominal);
    var rows = [];
    var acc = 0;
    PRESET_6_TERMIN.forEach(function (pct, idx) {
      var isLast = idx === PRESET_6_TERMIN.length - 1;
      var nominal = isLast ? round2(total - acc) : round2((total * pct) / 100);
      if (nominal < 0) nominal = 0;
      acc = round2(acc + nominal);
      rows.push({
        id_cashout_subkon_detail: "",
        berita_acara: "Termin " + (idx + 1),
        persentase: pct,
        nominal: nominal,
        tanggal_jatuh_tempo: "",
        status: 0,
        keterangan: "",
      });
    });
    return rows;
  }

  function updateTerminValidationUI($tbody, $totalInput, $bar, pctClass, nomClass) {
    var totalContract = round2(parseNumeric($totalInput.val()));
    var sumPct = 0;
    var sumNom = 0;
    var rowCount = 0;
    var hasEmptyBa = false;
    var hasNonPositive = false;

    $tbody.find("tr").each(function () {
      rowCount++;
      var $tr = $(this);
      var ba = String($tr.find("input[name='berita_acara[]']").val() || "").trim();
      var pct = round2(parseNumeric($tr.find("." + pctClass).val()));
      var nom = round2(parseNumeric($tr.find("." + nomClass).val()));
      if (!ba) hasEmptyBa = true;
      if (pct <= 0 || nom <= 0) hasNonPositive = true;
      sumPct = round2(sumPct + pct);
      sumNom = round2(sumNom + nom);
    });

    var diffPct = round2(sumPct - 100);
    var diffNom = round2(sumNom - totalContract);
    var pctValid = rowCount > 0 && Math.abs(diffPct) <= 0.01;
    var nomValid = rowCount > 0 && totalContract > 0 && Math.abs(diffNom) <= 0.01;
    var isAllValid = pctValid && nomValid && !hasEmptyBa && !hasNonPositive;

    var diffInfo = "";
    if (!nomValid && totalContract > 0) {
      var selisih = round2(totalContract - sumNom);
      diffInfo =
        ' <span class="ml-50">(' +
        (selisih > 0 ? "Kurang " : "Lebih ") +
        formatMoneyRp(Math.abs(selisih)) +
        ")</span>";
    }

    var statusIcon = isAllValid
      ? '<i class="fas fa-check-circle mr-25"></i>Valid'
      : '<i class="fas fa-exclamation-triangle mr-25"></i>Perlu Penyesuaian';

    $bar
      .removeClass("is-valid is-invalid")
      .addClass(isAllValid ? "is-valid" : "is-invalid")
      .html(
        '<div>' +
          "<strong>" + statusIcon + "</strong> &middot; " +
          rowCount + " Termin" +
        "</div>" +
        '<div class="d-flex flex-wrap align-items-center" style="gap:.75rem;">' +
          "<span>Total Persentase: <strong>" + formatPercentInput(sumPct) + "%</strong> / 100%</span>" +
          "<span>Total Nominal: <strong>" + formatMoneyRp(sumNom) + "</strong> / " + formatMoneyRp(totalContract) + diffInfo + "</span>" +
        "</div>"
      )
      .removeAttr("hidden");

    return {
      valid: isAllValid,
      rowCount: rowCount,
      sumPct: sumPct,
      sumNom: sumNom,
      totalContract: totalContract,
      hasEmptyBa: hasEmptyBa,
      hasNonPositive: hasNonPositive,
    };
  }

  function recalcTerminNominalsFromTotal($tbody, $totalInput, pctClass, nomClass) {
    var totalContract = round2(parseNumeric($totalInput.val()));
    var $rows = $tbody.find("tr");
    if (!$rows.length) return;

    var sumPct = 0;
    $rows.each(function () {
      sumPct = round2(sumPct + parseNumeric($(this).find("." + pctClass).val()));
    });

    var acc = 0;
    var count = $rows.length;
    $rows.each(function (idx) {
      var $tr = $(this);
      var pct = parseNumeric($tr.find("." + pctClass).val());
      var isLastExact = idx === count - 1 && Math.abs(sumPct - 100) <= 0.01;
      var nom = isLastExact ? round2(totalContract - acc) : round2((totalContract * pct) / 100);
      if (nom < 0) nom = 0;
      acc = round2(acc + nom);
      $tr.find("." + nomClass).val(formatInputNumber(nom));
    });
  }

  function updateDeleteButtonsState($tbody, btnClass) {
    var count = $tbody.find("tr").length;
    $tbody.find("." + btnClass).prop("disabled", count <= 1);
  }

  /* ========================================================================
     4. #modal-cashout-subkon: Rendering (Banner, Switcher, File, Termin, History)
     ======================================================================== */

  function updateCashoutSubkonHeroLabel(data) {
    var text = "Belum ada kavling dipilih";
    if (isValNotEmpty(data)) {
      var parts = data.map(function (item) {
        if (item.text) return item.text;
        var jln = item.nama_jalan || "";
        var kav = item.no_kavling || "";
        return (jln ? jln + " No " : "") + kav;
      });
      text = parts.filter(Boolean).join(", ") || text;
    }
    $("#modal-cashout-subkon .cos-sk-hero-label").text(text);
  }

  function updateSpkSignedFileLinks(contract) {
    var accessUrl = contract && contract.file_surat_access_url ? String(contract.file_surat_access_url) : "";
    var downloadUrl = contract && contract.file_surat_download_url ? String(contract.file_surat_download_url) : "";
    var $viewBtn = $("#fm-cashout-subkon-file_surat-here");
    var $dlBtn = $("#fm-cashout-subkon-file_surat-download");
    var $emptyNote = $("#cos-spk-no-file-note");

    if (accessUrl) {
      $viewBtn.attr("href", accessUrl).removeAttr("hidden");
      if (downloadUrl) {
        $dlBtn.attr("href", downloadUrl).removeAttr("hidden");
      } else {
        $dlBtn.attr("href", "#").attr("hidden", true);
      }
      $emptyNote.attr("hidden", true);
    } else {
      $viewBtn.attr("href", "#").attr("hidden", true);
      $dlBtn.attr("href", "#").attr("hidden", true);
      $emptyNote.removeAttr("hidden");
    }
  }

  function renderContractBannerAndSwitcher() {
    var contract = modalRuntime.currentContract;
    var related = Array.isArray(modalRuntime.relatedContracts) ? modalRuntime.relatedContracts : [];
    var replacedFrom = modalRuntime.replacedFrom;
    var replacedBy = modalRuntime.replacedBy;

    var $headerBadge = $("#cos-modal-header-status-badge");
    var $banner = $("#cos-contract-banner");
    var $bannerBadge = $("#cos-banner-status-badge");
    var $closedAt = $("#cos-banner-closed-at");
    var $closedReason = $("#cos-banner-closed-reason");
    var $chainLinks = $("#cos-contract-chain-links");
    var $switcherWrap = $("#cos-contract-switcher-wrap");
    var $switcherList = $("#cos-contract-switcher-list");

    if (!contract || !contract.id_cashout_subkon) {
      $headerBadge.attr("hidden", true);
      $banner.attr("hidden", true);
      $("#cos-modal-header-subtitle").text("Buat SPK Sub-Konstruksi baru beserta jadwal termin pembayaran");
      return;
    }

    var st = Number(contract.status || 0);
    var statusLabel = contract.status_label || CONTRACT_STATUS_LABELS[st] || "Tidak Diketahui";
    var badgeCls = "cos-badge cos-contract-badge--" + st;

    $headerBadge.attr("class", badgeCls).text(statusLabel).removeAttr("hidden");
    $("#cos-modal-header-subtitle").text(
      "SPK " + (contract.nomor_surat || "#" + contract.id_cashout_subkon) +
      (modalRuntime.currentSubkon && modalRuntime.currentSubkon.nama_subkon
        ? " · " + modalRuntime.currentSubkon.nama_subkon
        : "")
    );

    var showBanner = st !== 0 || related.length > 1 || Boolean(replacedFrom) || Boolean(replacedBy);
    if (!showBanner) {
      $banner.attr("hidden", true);
      return;
    }

    $banner
      .removeClass("is-status-0 is-status-1 is-status-2 is-status-3")
      .addClass("is-status-" + st)
      .removeAttr("hidden");

    $bannerBadge.attr("class", badgeCls).text(statusLabel);

    if ((st === 2 || st === 3) && contract.closed_at) {
      $closedAt
        .html('<i class="far fa-clock mr-25"></i>Ditutup: ' + escapeHtml(formatDateTimeDisplay(contract.closed_at)))
        .removeAttr("hidden");
    } else {
      $closedAt.attr("hidden", true).empty();
    }

    if ((st === 2 || st === 3) && contract.closed_reason) {
      $closedReason
        .html(
          '<i class="fas fa-info-circle mr-25"></i><strong>Alasan Penutupan:</strong> ' +
            escapeHtml(contract.closed_reason)
        )
        .removeAttr("hidden");
    } else {
      $closedReason.attr("hidden", true).empty();
    }

    // Chain links (replaced_from / replaced_by)
    var chainHtml = [];
    if (replacedFrom && replacedFrom.id_cashout_subkon) {
      chainHtml.push(
        '<button type="button" class="cos-chain-link-btn cos-chain-link-btn--from cos-switch-contract-btn" data-contract-id="' +
          Number(replacedFrom.id_cashout_subkon) +
          '">' +
          '<i class="fas fa-level-up-alt"></i>Menggantikan SPK ' +
          escapeHtml(replacedFrom.nomor_surat || "#" + replacedFrom.id_cashout_subkon) +
          (replacedFrom.nama_subkon ? " (" + escapeHtml(replacedFrom.nama_subkon) + ")" : "") +
        "</button>"
      );
    }
    if (replacedBy && replacedBy.id_cashout_subkon) {
      chainHtml.push(
        '<button type="button" class="cos-chain-link-btn cos-chain-link-btn--by cos-switch-contract-btn" data-contract-id="' +
          Number(replacedBy.id_cashout_subkon) +
          '">' +
          '<i class="fas fa-exchange-alt"></i>Digantikan oleh SPK ' +
          escapeHtml(replacedBy.nomor_surat || "#" + replacedBy.id_cashout_subkon) +
          (replacedBy.nama_subkon ? " (" + escapeHtml(replacedBy.nama_subkon) + ")" : "") +
        "</button>"
      );
    }
    if (chainHtml.length > 0) {
      $chainLinks.html(chainHtml.join("")).removeAttr("hidden");
    } else {
      $chainLinks.attr("hidden", true).empty();
    }

    // Historical contract switcher pills (when kavling has > 1 SPK)
    if (related.length > 1) {
      var currentId = Number(contract.id_cashout_subkon);
      var pillsHtml = related
        .map(function (rc) {
          var rcId = Number(rc.id_cashout_subkon || 0);
          var isCurrent = rcId === currentId;
          var rcLabel = rc.status_label || CONTRACT_STATUS_LABELS[Number(rc.status || 0)] || "-";
          return (
            '<button type="button" class="cos-switcher-pill cos-switch-contract-btn' +
            (isCurrent ? " is-current" : "") +
            '" data-contract-id="' + rcId + '"' +
            (isCurrent ? ' aria-selected="true"' : ' aria-selected="false"') +
            ">" +
              "<span>" + escapeHtml(rc.nomor_surat || "SPK #" + rcId) + "</span>" +
              (rc.nama_subkon ? '<span class="opacity-75">· ' + escapeHtml(rc.nama_subkon) + "</span>" : "") +
              '<span class="cos-switcher-pill-status">' + escapeHtml(rcLabel) + "</span>" +
            "</button>"
          );
        })
        .join("");

      $switcherList.html(pillsHtml);
      $switcherWrap.removeAttr("hidden");
    } else {
      $switcherList.empty();
      $switcherWrap.attr("hidden", true);
    }
  }

  function updateModalLifecycleButtons() {
    var p = getPermissions();
    var contract = modalRuntime.currentContract;
    var canShow =
      Boolean(contract && Number(contract.id_cashout_subkon || 0) > 0) &&
      Number(contract.status || 0) === 0 &&
      Boolean(p.can_close_or_replace);

    if (canShow) {
      $("#cos-modal-lifecycle-actions").removeAttr("hidden");
    } else {
      $("#cos-modal-lifecycle-actions").attr("hidden", true);
    }
  }

  function buildEditableSpkTerminRow(item, idx, contract, permissions) {
    var detailId = item.id_cashout_subkon_detail ? Number(item.id_cashout_subkon_detail) : "";
    var ba = item.berita_acara || "";
    var pct = formatPercentInput(item.persentase || 0);
    var nom = formatInputNumber(item.nominal || 0);
    var ket = item.keterangan || "";
    var contractStatus = contract ? Number(contract.status || 0) : 0;

    var actionsHtml = [];
    if (detailId && contractStatus === 0 && permissions.can_catat_kontrabon) {
      actionsHtml.push(
        '<button type="button" class="btn btn-sm btn-primary cos-modal-btn-kontrabon" data-detail-id="' +
          detailId +
          '" title="Catat Kontrabon / Jatuh Tempo">' +
          '<i class="fas fa-calendar-check mr-25"></i>Kontrabon' +
        "</button>"
      );
    }
    actionsHtml.push(
      '<button type="button" class="btn btn-sm btn-outline-danger cos-btn-remove-termin" title="Hapus baris termin">' +
        '<i class="fas fa-trash-alt"></i>' +
      "</button>"
    );

    return $(
      '<tr data-id-cashout-subkon-detail="' + escapeAttr(detailId) + '">' +
        "<td>" +
          '<input type="hidden" name="id_cashout_subkon_detail[]" value="' + escapeAttr(detailId) + '">' +
          '<input type="text" class="form-control form-control-sm termin-ba" name="berita_acara[]" value="' + escapeAttr(ba) + '" placeholder="Contoh: Termin ' + (idx + 1) + '">' +
        "</td>" +
        "<td>" +
          '<input type="text" class="form-control form-control-sm termin-percentage num" name="persentase[]" value="' + escapeAttr(pct) + '">' +
        "</td>" +
        "<td>" +
          '<input type="text" class="form-control form-control-sm termin-nominal num" name="nominal[]" value="' + escapeAttr(nom) + '">' +
        "</td>" +
        '<td class="text-muted small text-nowrap">-</td>' +
        "<td>" + (DETAIL_STATUS_BADGE[0] || "-") + "</td>" +
        "<td>" +
          '<input type="text" class="form-control form-control-sm termin-keterangan" name="keterangan[]" value="' + escapeAttr(ket) + '" placeholder="Opsional">' +
        "</td>" +
        '<td class="text-right"><div class="cos-modal-row-actions">' + actionsHtml.join("") + "</div></td>" +
      "</tr>"
    );
  }

  function buildLockedSpkTerminRow(item, contract, permissions) {
    var detailId = Number(item.id_cashout_subkon_detail || 0);
    var st = Number(item.status || 0);
    var isPaid = Number(item.is_paid || 0) === 1 || st === 4;
    var contractStatus = contract ? Number(contract.status || 0) : 0;

    // Metadata lines under status
    var metaLines = [];
    if (item.spp_no) {
      metaLines.push(
        '<div>SPP: <span class="cos-modal-termin-code">' +
          escapeHtml(item.spp_no) +
          "</span>" +
          (item.spp_tgl ? " (" + escapeHtml(formatDateDisplay(item.spp_tgl)) + ")" : "") +
        "</div>"
      );
    }
    if (item.pengajuan_cair_tgl && String(item.pengajuan_cair_tgl).indexOf("0000-00-00") !== 0) {
      metaLines.push(
        "<div>Direksi: " +
          escapeHtml(formatDateDisplay(item.pengajuan_cair_tgl)) +
          (item.pengajuan_cari_tgl_rencana_cair && String(item.pengajuan_cari_tgl_rencana_cair).indexOf("0000-00-00") !== 0
            ? " · Rencana: " + escapeHtml(formatDateDisplay(item.pengajuan_cari_tgl_rencana_cair))
            : "") +
        "</div>"
      );
    }
    if (item.cek_no) {
      metaLines.push(
        '<div>Voucher/Cek: <span class="cos-modal-termin-code">' +
          escapeHtml(item.cek_no) +
          "</span>" +
          (item.cek_tgl ? " (" + escapeHtml(formatDateDisplay(item.cek_tgl)) + ")" : "") +
        "</div>"
      );
    }

    // Action buttons strictly from server permissions
    var actions = [];
    if (st === 5) {
      actions.push('<span class="text-muted small">Void</span>');
    } else if (isPaid) {
      actions.push('<span class="text-success font-weight-bold small"><i class="fas fa-check-circle mr-25"></i>Lunas</span>');
    } else if (contractStatus !== 0) {
      actions.push('<span class="text-muted small">Kontrak Ditutup</span>');
    } else {
      if (st === 0) {
        if (permissions.can_catat_kontrabon) {
          actions.push(
            '<button type="button" class="btn btn-sm btn-primary cos-modal-btn-kontrabon" data-detail-id="' + detailId + '">' +
              '<i class="fas fa-calendar-check mr-25"></i>Catat Kontrabon' +
            "</button>"
          );
        } else {
          actions.push('<span class="text-muted small font-italic">Menunggu Keuangan</span>');
        }
      } else if (st === 1) {
        if (permissions.can_ajukan_spp) {
          actions.push(
            '<button type="button" class="btn btn-sm btn-primary cos-modal-btn-spp" data-detail-id="' + detailId + '">' +
              '<i class="fas fa-file-signature mr-25"></i>Ajukan SPP' +
            "</button>"
          );
        } else {
          actions.push('<span class="text-muted small font-italic">Menunggu Produksi</span>');
        }
      } else if (st === 2) {
        if (permissions.can_ajukan_direksi) {
          actions.push(
            '<button type="button" class="btn btn-sm btn-primary cos-modal-btn-direksi" data-detail-id="' + detailId + '">' +
              '<i class="fas fa-paper-plane mr-25"></i>Ajukan Direksi' +
            "</button>"
          );
        } else {
          actions.push('<span class="text-muted small font-italic">Menunggu Keuangan</span>');
        }
      } else if (st === 3) {
        if (permissions.can_cairkan_cashout) {
          var prefillUrl = buildCashoutPrefillUrl(detailId, item.id_proyek || modalRuntime.currentProyekId);
          actions.push(
            '<a href="' + escapeAttr(prefillUrl) + '" class="btn btn-sm btn-success cos-modal-btn-cairkan" data-detail-id="' + detailId + '">' +
              '<i class="fas fa-cash-register mr-25"></i>Cairkan di Cashout' +
            "</a>"
          );
        } else {
          actions.push('<span class="text-muted small font-italic">Siap Cair (Keuangan)</span>');
        }
      }

      var canRevert =
        !item.has_active_cashout_link &&
        ((st === 1 && permissions.can_revert_kontrabon) ||
          (st === 2 && permissions.can_revert_spp) ||
          (st === 3 && permissions.can_revert_direksi));

      if (canRevert) {
        actions.push(
          '<button type="button" class="btn btn-sm btn-outline-secondary cos-modal-btn-revert" data-detail-id="' +
            detailId +
            '" title="Undo 1 langkah">' +
            '<i class="fas fa-undo"></i>' +
          "</button>"
        );
      }
    }

    var nominalVal = round2(parseNumeric(item.nominal));
    var coveredVal = round2(parseNumeric(item.nominal_covered));
    var sisaVal =
      item.nominal_sisa !== undefined && item.nominal_sisa !== null
        ? Math.max(0, round2(parseNumeric(item.nominal_sisa)))
        : Math.max(0, round2(nominalVal - coveredVal));
    var vouchers = Array.isArray(item.cashout_vouchers) ? item.cashout_vouchers : [];

    var nominalCellHtml = '<div class="font-weight-bold text-nowrap">' + escapeHtml(formatMoneyRp(nominalVal)) + "</div>";
    if (!isPaid && st !== 5 && coveredVal > 0) {
      var covPct = nominalVal > 0 ? Math.min(100, Math.round((coveredVal / nominalVal) * 100)) : 0;
      nominalCellHtml +=
        '<div class="cos-coverage-wrap">' +
          '<div class="cos-coverage-bar"><div class="cos-coverage-fill" style="width:' + covPct + '%;"></div></div>' +
          '<div class="cos-coverage-text">Cair sebagian: <strong>' + escapeHtml(formatMoneyRp(coveredVal)) + "</strong> / Sisa <strong>" + escapeHtml(formatMoneyRp(sisaVal)) + "</strong></div>" +
        "</div>";
    }
    if (vouchers.length > 0) {
      nominalCellHtml +=
        '<div class="cos-voucher-list">' +
        vouchers
          .map(function (v) {
            return '<span class="cos-voucher-badge"><i class="fas fa-receipt"></i>' + escapeHtml(v) + "</span>";
          })
          .join("") +
        "</div>";
    }

    return $(
      '<tr data-id-cashout-subkon-detail="' + escapeAttr(detailId) + '">' +
        "<td>" +
          '<input type="hidden" name="id_cashout_subkon_detail[]" value="' + escapeAttr(detailId) + '">' +
          '<input type="hidden" name="berita_acara[]" value="' + escapeAttr(item.berita_acara || "") + '">' +
          '<span class="font-weight-bold">' + escapeHtml(item.berita_acara || "-") + "</span>" +
        "</td>" +
        '<td class="text-right text-nowrap">' + escapeHtml(formatPercentInput(item.persentase)) + "%</td>" +
        '<td class="text-right">' + nominalCellHtml + "</td>" +
        '<td class="text-nowrap">' + escapeHtml(formatDateDisplay(item.tanggal_jatuh_tempo)) + "</td>" +
        "<td>" +
          (DETAIL_STATUS_BADGE[st] || "-") +
          (metaLines.length ? '<div class="cos-modal-termin-meta">' + metaLines.join("") + "</div>" : "") +
        "</td>" +
        '<td class="small text-muted">' + escapeHtml(item.keterangan || "-") + "</td>" +
        '<td class="text-right"><div class="cos-modal-row-actions">' + actions.join("") + "</div></td>" +
      "</tr>"
    );
  }

  function applySpkFormEditState(isEditable) {
    modalRuntime.isEditable = Boolean(isEditable);
    $("#modal-cashout-subkon .fm-input").prop("disabled", !isEditable);
    $("#dz-spk").toggleClass("is-disabled", !isEditable);
    syncSubkonPickerUI("cos");

    if (isEditable) {
      $("#cos-termin-edit-toolbar").removeAttr("hidden");
      $("#fm-cashout-subkon-submit").prop("disabled", false).removeAttr("hidden");
      updateTerminValidationUI(
        $("#fm-cashout-subkon-termin"),
        $("#fm-cashout-subkon-total_nominal"),
        $("#cos-termin-validation-bar"),
        "termin-percentage",
        "termin-nominal"
      );
    } else {
      $("#cos-termin-edit-toolbar").attr("hidden", true);
      $("#cos-termin-validation-bar").attr("hidden", true).empty();
      $("#fm-cashout-subkon-submit").prop("disabled", true).attr("hidden", true);
    }
  }

  function renderSpkTerminTable(details, forceEditable) {
    var list = Array.isArray(details) ? details : [];
    modalRuntime.currentDetails = list;

    var permissions = getPermissions();
    var contract = modalRuntime.currentContract;
    var isNew = !contract || !contract.id_cashout_subkon;
    var contractRunning = isNew || Number(contract.status || 0) === 0;
    var hasProgressed = list.some(function (it) {
      return Number(it.status || 0) !== 0;
    });
    var canEdit =
      typeof forceEditable === "boolean"
        ? forceEditable
        : Boolean(permissions.can_create_spk) && contractRunning && !hasProgressed;

    var $tbody = $("#fm-cashout-subkon-termin");
    $tbody.empty();

    if (list.length === 0) {
      if (canEdit) {
        $tbody.append(
          buildEditableSpkTerminRow(
            { berita_acara: "Termin 1", persentase: 100, nominal: parseNumeric($("#fm-cashout-subkon-total_nominal").val()) },
            0,
            contract,
            permissions
          )
        );
      } else {
        $tbody.append('<tr><td colspan="7" class="text-center text-muted py-2">Belum ada rincian termin pembayaran.</td></tr>');
      }
    } else {
      list.forEach(function (item, idx) {
        if (canEdit) {
          $tbody.append(buildEditableSpkTerminRow(item, idx, contract, permissions));
        } else {
          $tbody.append(buildLockedSpkTerminRow(item, contract, permissions));
        }
      });
    }

    if (canEdit) {
      updateDeleteButtonsState($tbody, "cos-btn-remove-termin");
    }
    applySpkFormEditState(canEdit);
  }

  function findModalDetailById(detailId) {
    var list = modalRuntime.currentDetails || [];
    for (var i = 0; i < list.length; i++) {
      if (Number(list[i].id_cashout_subkon_detail) === Number(detailId)) {
        return list[i];
      }
    }
    return null;
  }

  function loadCashoutSubkonFields(data) {
    if (!data || !data.id_cashout_subkon) {
      $("#fm-cashout-subkon-id_cashout_subkon").val("");
      $("#fm-cashout-subkon-nomor_surat").val("");
      if (typeof setDatePicker === "function") {
        setDatePicker(todayIso(), "#fm-cashout-subkon-tanggal_surat");
      } else {
        $("#fm-cashout-subkon-tanggal_surat").val(todayIso());
      }
      $("#fm-cashout-subkon-total_nominal").val("");
      $("#fm-cashout-subkon-keterangan_cashout_subkon").val("");
    } else {
      $("#fm-cashout-subkon-id_cashout_subkon").val(data.id_cashout_subkon);
      $("#fm-cashout-subkon-nomor_surat").val(data.nomor_surat || "");
      if (typeof setDatePicker === "function") {
        setDatePicker(data.tanggal_surat || "", "#fm-cashout-subkon-tanggal_surat");
      } else {
        $("#fm-cashout-subkon-tanggal_surat").val(data.tanggal_surat || "");
      }
      $("#fm-cashout-subkon-total_nominal").val(formatInputNumber(data.total_nominal || 0));
      $("#fm-cashout-subkon-keterangan_cashout_subkon").val(data.keterangan || "");
    }
  }

  function loadSelectedKavlingSelect2(data, selectSelector) {
    var $sel = $(selectSelector);
    $sel.empty();
    (data || []).forEach(function (item) {
      var label = item.text || ((item.nama_jalan ? item.nama_jalan + " - " : "") + (item.no_kavling || ""));
      var opt = new Option(label, item.id_kavling, true, true);
      $sel.append(opt);
    });
    $sel.trigger("change.select2");
    updateCashoutSubkonHeroLabel(data);
  }

  function loadSubkonFields(data) {
    var $sel = $("#fm-cashout-subkon-id_subkon");
    if (!isValNotEmpty(data) || !data.nama_subkon) {
      applySubkonPickerState("cos", "new", null, { clearSelect: true, clearInputs: true, focus: false });
      return;
    }
    var subkonId = data.id || data.id_subkon || "";
    if (subkonId) {
      if (!$sel.find('option[value="' + escapeAttr(subkonId) + '"]').length) {
        $sel.append(new Option(data.nama_subkon, subkonId, true, true));
      }
      $sel.val(String(subkonId)).trigger("change.select2");
      applySubkonPickerState("cos", "readonly", {
        id_subkon: String(subkonId),
        nama_subkon: data.nama_subkon || "",
        hp1_subkon: data.hp1_subkon || "",
        alamat_subkon: data.alamat_subkon || "",
      });
      return;
    }
    applySubkonPickerState("cos", "new", null, { clearSelect: true, clearInputs: false, focus: false });
    $("#fm-cashout-subkon-nama_subkon").val(data.nama_subkon || "");
    $("#fm-cashout-subkon-hp1_subkon").val(data.hp1_subkon || "");
    $("#fm-cashout-subkon-alamat_subkon").val(data.alamat_subkon || "");
  }

  function resetCashoutSubkonForm() {
    var formEl = $("#fm-cashout-subkon")[0];
    if (formEl) formEl.reset();
    clearInvalidFields("#modal-cashout-subkon");

    $("#fm-cashout-subkon-id_kavling").empty().val(null).trigger("change.select2");
    $("#fm-cashout-subkon-id_subkon").empty().val(null).trigger("change.select2");
    $("#fm-cashout-subkon-file_surat").val("");
    $("#prev_file_surat").attr("hidden", true).empty();

    window.state.id_cashout_subkon = null;
    modalRuntime.currentContract = null;
    modalRuntime.currentSubkon = null;
    modalRuntime.currentKavlings = [];
    modalRuntime.currentDetails = [];
    modalRuntime.relatedContracts = [];
    modalRuntime.replacedFrom = null;
    modalRuntime.replacedBy = null;
    modalRuntime.currentProyekId = null;

    loadCashoutSubkonFields(null);
    loadSubkonFields(null);
    updateCashoutSubkonHeroLabel([]);
    updateSpkSignedFileLinks(null);
    renderContractBannerAndSwitcher();
    updateModalLifecycleButtons();

    // Always switch back to Form SPK tab
    $('#cos-tab-link-form').tab("show");
    $("#cashout-subkon-history-timeline").html(
      '<div class="text-center text-muted py-3">Belum ada riwayat aktivitas.</div>'
    );
  }

  function focusCashoutSubkonDetail(id) {
    if (!id) return;
    setTimeout(function () {
      var $row = $('#fm-cashout-subkon-termin tr[data-id-cashout-subkon-detail="' + id + '"]');
      if (!$row.length) return;
      $row.addClass("cashout-subkon-urgent-focus");
      var $body = $("#modal-cashout-subkon .modal-body");
      if ($body.length && $row.position()) {
        $body.animate({ scrollTop: $body.scrollTop() + $row.position().top - 120 }, 250);
      }
    }, 250);
  }

  function loadHistoryStatusCashoutSubkon(explicitId) {
    var contractId = Number(explicitId || window.state.id_cashout_subkon || 0);
    var $timeline = $("#cashout-subkon-history-timeline");

    if (!contractId) {
      $timeline.html(
        '<div class="text-center text-muted py-3">' +
          '<i class="far fa-clock mr-25"></i>Simpan SPK terlebih dahulu untuk melihat riwayat perubahan status.' +
        "</div>"
      );
      return;
    }

    var now = Date.now();
    if (
      modalRuntime.historyInFlight ||
      (modalRuntime.lastHistoryContractId === contractId && now - modalRuntime.lastHistoryFetchAt < 350)
    ) {
      return;
    }
    modalRuntime.historyInFlight = true;
    modalRuntime.lastHistoryContractId = contractId;
    modalRuntime.lastHistoryFetchAt = now;

    $.ajax({
      url: getConfigUrls().history,
      type: "POST",
      headers: cashoutSubkonHeaders(),
      data: cashoutSubkonPostData({ id_cashout_subkon: contractId }),
      dataType: "json",
      beforeSend: function () {
        $timeline.html(
          '<div class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat riwayat...</div>'
        );
      },
      success: function (r) {
        syncCashoutSubkonToken(r);
        $timeline.empty();
        if (!r || r.status === "error" || r.success === false) {
          $timeline.html(
            '<div class="alert alert-danger mb-0">' +
              escapeHtml((r && (r.message || r.messages)) || "Gagal memuat riwayat status.") +
            "</div>"
          );
          return;
        }
        var rows = Array.isArray(r.data) ? r.data : [];
        if (rows.length === 0) {
          $timeline.html(
            '<div class="text-center text-muted py-3"><i class="far fa-folder-open mr-25"></i>Belum ada aktivitas riwayat.</div>'
          );
          return;
        }
        rows.forEach(function (item) {
          var iconCfg = HISTORY_STATUS_ICON[Number(item.status)] || ["bg-secondary", "fa fa-info-circle"];
          $timeline.append(
            '<div class="timeline-item pb-3">' +
              '<div class="timeline-icon ' + iconCfg[0] + '"><i class="' + iconCfg[1] + '"></i></div>' +
              '<div class="timeline-content">' +
                '<div class="d-flex flex-wrap justify-content-between align-items-center" style="gap:.35rem;">' +
                  '<h6 class="mb-0 font-weight-bold">' + escapeHtml(item.keterangan || "-") + "</h6>" +
                  '<span class="badge badge-success-light text-success px-2">' +
                    '<i class="far fa-calendar-alt mr-25"></i>' + escapeHtml(formatDateTimeDisplay(item.created_at)) +
                  "</span>" +
                "</div>" +
                '<div class="text-muted small mt-25">' +
                  '<i class="far fa-user mr-25"></i>' + escapeHtml(item.username || "Sistem") +
                "</div>" +
              "</div>" +
            "</div>"
          );
        });
      },
      error: function (xhr) {
        $timeline.html(
          '<div class="alert alert-danger mb-0">' +
            escapeHtml(extractAjaxError(xhr, "Terjadi kesalahan saat memuat riwayat.")) +
          "</div>"
        );
      },
      complete: function () {
        modalRuntime.historyInFlight = false;
      },
    });
  }

  /* ========================================================================
     5. Open Modal Entry Points (Zero-Downtime openCOSubkon & Create)
     ======================================================================== */

  function normalizeCashoutSubkonOptions(options, argCount) {
    if (argCount === 0 || options === undefined || options === null) {
      return { __noArgs: true };
    }
    if (Array.isArray(options)) {
      return { id_kavlings: options };
    }
    if (typeof options === "number" || typeof options === "string") {
      var str = String(options).trim();
      var hasSiteplanSelection = typeof editdtt !== "undefined" && Array.isArray(editdtt) && editdtt.length > 0;
      if (str === "1" && hasSiteplanSelection) {
        return {};
      }
      if (/^\d+$/.test(str)) {
        return { id_cashout_subkon: Number(str) };
      }
      return {};
    }
    return options;
  }

  function isSiteplanPage() {
    return (
      window.location.pathname.indexOf("siteplan") !== -1 ||
      $("#canvas").length > 0 ||
      typeof window.loadSiteplanUrgentPanel === "function"
    );
  }

  function openCashoutSubkonCreate() {
    var needsMetaFetch = !(window.KEUANGAN_CASHOUT_SUBKON_META && window.KEUANGAN_CASHOUT_SUBKON_META.permissions);
    if (needsMetaFetch) {
      showBlockingProgress("Menyiapkan Form SPK...", "Mohon tunggu sebentar...");
    }
    ensureCashoutSubkonMeta().always(function () {
      if (needsMetaFetch) {
        hideBlockingProgress();
      }
      resetCashoutSubkonForm();
      renderSpkTerminTable([], Boolean(getPermissions().can_create_spk));
      attachModalDirtyGuard("#modal-cashout-subkon");
      $("#modal-cashout-subkon").modal("show");
    });
  }

  function openCOSubkon(options) {
    var normalized = normalizeCashoutSubkonOptions(options, arguments.length);

    if (normalized.id_proyek) {
      modalRuntime.currentProyekId = Number(normalized.id_proyek) || null;
      if (typeof dt_proyek === "object" && dt_proyek) {
        dt_proyek.id_proyek = normalized.id_proyek;
      }
    }

    var sh = typeof editdtt !== "undefined" && Array.isArray(editdtt) ? editdtt : [];
    var id_cashout_subkon = normalized.id_cashout_subkon ? Number(normalized.id_cashout_subkon) : 0;
    var id_kavlings = isValNotEmpty(normalized.id_kavlings)
      ? normalized.id_kavlings.map(function (item) { return String(item); })
      : sh.map(function (item) { return item && item.id ? String(item.id).substr(3) : ""; }).filter(Boolean);

    if (!id_cashout_subkon && id_kavlings.length === 0) {
      if (normalized.__noArgs && !isSiteplanPage()) {
        return openCashoutSubkonCreate();
      }
      return notifyError("Pilih kavling terlebih dahulu");
    }

    var selected_kavlings = isValNotEmpty(normalized.selected_kavlings)
      ? normalized.selected_kavlings
      : sh.map(function (item) {
          return {
            id_kavling: item.id ? String(item.id).substr(3) : "",
            nama_jalan: item.data ? item.data.nama_jalan : "",
            no_kavling: item.data ? item.data.no_kavling : "",
          };
        });

    resetCashoutSubkonForm();

    if (normalized.id_proyek) {
      modalRuntime.currentProyekId = Number(normalized.id_proyek) || null;
      if (typeof dt_proyek === "object" && dt_proyek) {
        dt_proyek.id_proyek = normalized.id_proyek;
      }
    }

    if (!normalized.silentProgress) {
      showBlockingProgress("Memuat Detail SPK...", "Mohon tunggu sebentar...");
    }

    ensureCashoutSubkonMeta().always(function () {
      $.ajax({
        url: getConfigUrls().ambil,
        type: "POST",
        headers: cashoutSubkonHeaders(),
        data: cashoutSubkonPostData(
          id_cashout_subkon ? { id_cashout_subkon: id_cashout_subkon } : { id_kavlings: id_kavlings }
        ),
        dataType: "json",
        beforeSend: function () {
          $("#loading").removeClass("hidden");
        },
        success: function (r) {
          syncCashoutSubkonToken(r);
          hideBlockingProgress();
          if (!r || r.status === "error" || r.success === false) {
            return notifyError((r && (r.message || r.messages)) || "Gagal memuat data SPK Subkon.");
          }

          var payload = r.data && r.data.cashout_subkon !== undefined ? r.data : r;
          var subkon = isValNotEmpty(payload.subkon) ? payload.subkon : null;
          var kavlings = isValNotEmpty(payload.detail_kavling) ? payload.detail_kavling : selected_kavlings;
          var contract = isValNotEmpty(payload.cashout_subkon) ? payload.cashout_subkon : null;
          var details = Array.isArray(payload.cashout_subkon_detail) ? payload.cashout_subkon_detail : [];

          modalRuntime.currentSubkon = subkon;
          modalRuntime.currentKavlings = kavlings || [];
          modalRuntime.currentContract = contract;
          modalRuntime.relatedContracts = Array.isArray(payload.related_contracts) ? payload.related_contracts : [];
          modalRuntime.replacedFrom = payload.replaced_from || null;
          modalRuntime.replacedBy = payload.replaced_by || null;

          if (!modalRuntime.currentProyekId && kavlings && kavlings[0] && kavlings[0].id_proyek) {
            modalRuntime.currentProyekId = Number(kavlings[0].id_proyek);
          }

          loadSubkonFields(subkon);
          loadSelectedKavlingSelect2(kavlings, "#fm-cashout-subkon-id_kavling");

          if (contract && contract.id_cashout_subkon) {
            window.state.id_cashout_subkon = Number(contract.id_cashout_subkon);
            loadCashoutSubkonFields(contract);
            updateSpkSignedFileLinks(contract);
          } else {
            window.state.id_cashout_subkon = null;
            loadCashoutSubkonFields(null);
            updateSpkSignedFileLinks(null);
          }

          renderContractBannerAndSwitcher();
          updateModalLifecycleButtons();
          renderSpkTerminTable(details);

          attachModalDirtyGuard("#modal-cashout-subkon");
          $("#modal-cashout-subkon").modal("show");
          focusCashoutSubkonDetail(normalized.id_cashout_subkon_detail);

          if (typeof normalized.onLoaded === "function") {
            normalized.onLoaded(payload);
          }
        },
        error: function (xhr) {
          hideBlockingProgress();
          notifyError(extractAjaxError(xhr, "Terjadi kesalahan saat memuat data."));
        },
      });
    });
  }

  function reloadCurrentCashoutSubkon() {
    if (!window.state.id_cashout_subkon) {
      refreshHostAfterMutation();
      return;
    }
    openCOSubkon({
      id_cashout_subkon: window.state.id_cashout_subkon,
      id_proyek: resolveActiveProyekId() || "",
      silentProgress: true,
      onLoaded: function () {
        refreshHostAfterMutation();
      },
    });
  }

  /* ========================================================================
     6. Workflow Actions inside #modal-cashout-subkon (Fase B/D APIs)
     ======================================================================== */

  function executeModalWorkflowAjax(url, payload, defaultErrMsg) {
    return new Promise(function (resolve) {
      $.ajax({
        url: url,
        type: "POST",
        dataType: "json",
        headers: cashoutSubkonHeaders(),
        data: cashoutSubkonPostData(payload),
      })
        .done(function (res) {
          syncCashoutSubkonToken(res);
          var ok = Boolean(res && (res.success === true || res.status === "success"));
          if (!ok) {
            var errMsg = (res && (res.messages || res.message)) || defaultErrMsg || "Gagal memproses aksi termin.";
            if (typeof Swal !== "undefined") {
              Swal.showValidationMessage(errMsg);
            } else {
              notifyError(errMsg);
            }
            resolve(false);
            return;
          }
          resolve(res);
        })
        .fail(function (xhr) {
          var errMsg = extractAjaxError(xhr, defaultErrMsg || "Gagal memproses aksi termin.");
          if (typeof Swal !== "undefined") {
            Swal.showValidationMessage(errMsg);
          } else {
            notifyError(errMsg);
          }
          resolve(false);
        });
    });
  }

  $(document).on("click", "#modal-cashout-subkon .cos-modal-btn-kontrabon", function () {
    var detailId = Number($(this).attr("data-detail-id") || 0);
    var item = findModalDetailById(detailId);
    if (!item) {
      notifyError("Data termin tidak ditemukan.");
      return;
    }

    fixModalFocusForSwal();
    Swal.fire({
      title: "Catat Kontrabon / Jatuh Tempo",
      customClass: { popup: "cos-swal-popup" },
      html:
        '<div class="cos-swal-summary">' +
          "<div><strong>" + escapeHtml(item.berita_acara || "Termin #" + detailId) + "</strong> &middot; " + formatMoneyRp(item.nominal) + "</div>" +
        "</div>" +
        '<div class="cos-swal-form">' +
          '<div class="cos-swal-field">' +
            '<label for="cos-modal-swal-jt">Tanggal Jatuh Tempo <span class="text-danger">*</span></label>' +
            '<input type="date" id="cos-modal-swal-jt" class="form-control" value="' + escapeAttr(todayIso()) + '" required>' +
          "</div>" +
          '<div class="cos-swal-field">' +
            '<label for="cos-modal-swal-ket">Catatan (Opsional)</label>' +
            '<input type="text" id="cos-modal-swal-ket" class="form-control" placeholder="Nomor berkas / catatan kontrabon...">' +
          "</div>" +
        "</div>",
      showCancelButton: true,
      confirmButtonText: "Simpan Kontrabon",
      cancelButtonText: "Batal",
      confirmButtonColor: "#2057a3",
      focusConfirm: false,
      showLoaderOnConfirm: true,
      allowOutsideClick: function () { return !Swal.isLoading(); },
      allowEscapeKey: function () { return !Swal.isLoading(); },
      preConfirm: function () {
        var tgl = String($("#cos-modal-swal-jt").val() || "").trim();
        var ket = String($("#cos-modal-swal-ket").val() || "").trim();
        if (!tgl) {
          Swal.showValidationMessage("Tanggal Jatuh Tempo wajib diisi.");
          return false;
        }
        return executeModalWorkflowAjax(
          getConfigUrls().kontrabon,
          {
            id_details: [detailId],
            tanggal_jatuh_tempo: tgl,
            keterangan: ket,
          },
          "Gagal mencatat kontrabon."
        );
      },
    }).then(function (result) {
      if (!result.isConfirmed || !result.value) return;
      notifySuccess(result.value.messages || result.value.message || "Kontrabon berhasil dicatat.");
      reloadCurrentCashoutSubkon();
    });
  });

  $(document).on("click", "#modal-cashout-subkon .cos-modal-btn-spp", function () {
    var detailId = Number($(this).attr("data-detail-id") || 0);
    var item = findModalDetailById(detailId);
    if (!item) {
      notifyError("Data termin tidak ditemukan.");
      return;
    }

    fixModalFocusForSwal();
    Swal.fire({
      title: "Ajukan SPP",
      customClass: { popup: "cos-swal-popup" },
      html:
        '<div class="cos-swal-summary">' +
          "<div><strong>" + escapeHtml(item.berita_acara || "Termin #" + detailId) + "</strong> &middot; " + formatMoneyRp(item.nominal) + "</div>" +
        "</div>" +
        '<div class="cos-swal-form">' +
          '<div class="cos-swal-field">' +
            '<label for="cos-modal-swal-spp-no">No. SPP <span class="text-danger">*</span></label>' +
            '<input type="text" id="cos-modal-swal-spp-no" class="form-control" placeholder="Contoh: SPP/2026/001" value="' + escapeAttr(item.spp_no || "") + '" required>' +
          "</div>" +
          '<div class="cos-swal-field">' +
            '<label for="cos-modal-swal-spp-tgl">Tanggal SPP <span class="text-danger">*</span></label>' +
            '<input type="date" id="cos-modal-swal-spp-tgl" class="form-control" value="' + escapeAttr(item.spp_tgl || todayIso()) + '" required>' +
          "</div>" +
        "</div>",
      showCancelButton: true,
      confirmButtonText: "Ajukan SPP",
      cancelButtonText: "Batal",
      confirmButtonColor: "#2057a3",
      focusConfirm: false,
      showLoaderOnConfirm: true,
      allowOutsideClick: function () { return !Swal.isLoading(); },
      allowEscapeKey: function () { return !Swal.isLoading(); },
      didOpen: function () {
        $("#cos-modal-swal-spp-no").trigger("focus");
      },
      preConfirm: function () {
        var sppNo = String($("#cos-modal-swal-spp-no").val() || "").trim();
        var sppTgl = String($("#cos-modal-swal-spp-tgl").val() || "").trim();
        if (!sppNo || !sppTgl) {
          Swal.showValidationMessage("No. SPP dan Tanggal SPP wajib diisi.");
          return false;
        }
        return executeModalWorkflowAjax(
          getConfigUrls().ajukanSpp,
          {
            id_details: [detailId],
            spp_no: sppNo,
            spp_tgl: sppTgl,
          },
          "Gagal mengajukan SPP."
        );
      },
    }).then(function (result) {
      if (!result.isConfirmed || !result.value) return;
      notifySuccess(result.value.messages || result.value.message || "Pengajuan SPP berhasil disimpan.");
      reloadCurrentCashoutSubkon();
    });
  });

  $(document).on("click", "#modal-cashout-subkon .cos-modal-btn-direksi", function () {
    var detailId = Number($(this).attr("data-detail-id") || 0);
    var item = findModalDetailById(detailId);
    if (!item) {
      notifyError("Data termin tidak ditemukan.");
      return;
    }

    var sppInfo = (item.spp_no || "-") + (item.spp_tgl ? " (" + formatDateDisplay(item.spp_tgl) + ")" : "");
    fixModalFocusForSwal();
    Swal.fire({
      title: "Ajukan ke Direksi",
      customClass: { popup: "cos-swal-popup" },
      html:
        '<div class="cos-swal-summary">' +
          "<div><strong>" + escapeHtml(item.berita_acara || "Termin #" + detailId) + "</strong> &middot; " + formatMoneyRp(item.nominal) + "</div>" +
        "</div>" +
        '<div class="cos-swal-form">' +
          '<div class="cos-swal-field">' +
            "<label>Referensi SPP Tersimpan (Otomatis Dipertahankan)</label>" +
            '<div class="cos-swal-readonly-box">' + escapeHtml(sppInfo) + "</div>" +
          "</div>" +
          '<div class="cos-swal-field">' +
            '<label for="cos-modal-swal-dir-tgl">Tanggal Pengajuan Direksi <span class="text-danger">*</span></label>' +
            '<input type="date" id="cos-modal-swal-dir-tgl" class="form-control" value="' + escapeAttr(todayIso()) + '" required>' +
          "</div>" +
          '<div class="cos-swal-field">' +
            '<label for="cos-modal-swal-rencana-tgl">Tanggal Rencana Cair (Opsional)</label>' +
            '<input type="date" id="cos-modal-swal-rencana-tgl" class="form-control">' +
          "</div>" +
        "</div>",
      showCancelButton: true,
      confirmButtonText: "Ajukan ke Direksi",
      cancelButtonText: "Batal",
      confirmButtonColor: "#2057a3",
      focusConfirm: false,
      showLoaderOnConfirm: true,
      allowOutsideClick: function () { return !Swal.isLoading(); },
      allowEscapeKey: function () { return !Swal.isLoading(); },
      preConfirm: function () {
        var tgl = String($("#cos-modal-swal-dir-tgl").val() || "").trim();
        var rencana = String($("#cos-modal-swal-rencana-tgl").val() || "").trim();
        if (!tgl) {
          Swal.showValidationMessage("Tanggal Pengajuan Direksi wajib diisi.");
          return false;
        }
        return executeModalWorkflowAjax(
          getConfigUrls().ajukanDireksi,
          {
            id_details: [detailId],
            pengajuan_cair_tgl: tgl,
            tgl_rencana_cair: rencana,
          },
          "Gagal mengajukan ke Direksi."
        );
      },
    }).then(function (result) {
      if (!result.isConfirmed || !result.value) return;
      notifySuccess(result.value.messages || result.value.message || "Pengajuan ke Direksi berhasil disimpan.");
      reloadCurrentCashoutSubkon();
    });
  });

  $(document).on("click", "#modal-cashout-subkon .cos-modal-btn-revert", function () {
    var detailId = Number($(this).attr("data-detail-id") || 0);
    var item = findModalDetailById(detailId);
    if (!item) {
      notifyError("Data termin tidak ditemukan.");
      return;
    }

    var st = Number(item.status || 0);
    var transMap = {
      1: "Kontrabon / Jatuh Tempo → SPK Terbit",
      2: "SPP Diajukan → Kontrabon / Jatuh Tempo",
      3: "Diajukan ke Direksi → SPP Diajukan",
    };

    fixModalFocusForSwal();
    Swal.fire({
      title: "Kembalikan Status Termin?",
      icon: "warning",
      customClass: { popup: "cos-swal-popup" },
      html:
        '<div class="cos-swal-summary">' +
          "<div><strong>" + escapeHtml(item.berita_acara || "Termin #" + detailId) + "</strong> (" + formatMoneyRp(item.nominal) + ")</div>" +
          '<div class="mt-25">Perubahan: ' + escapeHtml(transMap[st] || "1 langkah sebelumnya") + "</div>" +
        "</div>" +
        '<div class="cos-swal-form">' +
          '<div class="cos-swal-field">' +
            '<label for="cos-modal-swal-revert-alasan">Alasan Pengembalian (Opsional)</label>' +
            '<input type="text" id="cos-modal-swal-revert-alasan" class="form-control" placeholder="Contoh: Revisi nomor SPP / jatuh tempo...">' +
          "</div>" +
        "</div>",
      showCancelButton: true,
      confirmButtonText: "Ya, Kembalikan",
      cancelButtonText: "Batal",
      confirmButtonColor: "#d97706",
      focusConfirm: false,
      showLoaderOnConfirm: true,
      allowOutsideClick: function () { return !Swal.isLoading(); },
      allowEscapeKey: function () { return !Swal.isLoading(); },
      preConfirm: function () {
        var alasan = String($("#cos-modal-swal-revert-alasan").val() || "").trim();
        return executeModalWorkflowAjax(
          getConfigUrls().revertStatus,
          {
            id_details: [detailId],
            alasan: alasan,
          },
          "Gagal mengembalikan status termin."
        );
      },
    }).then(function (result) {
      if (!result.isConfirmed || !result.value) return;
      notifySuccess(result.value.messages || result.value.message || "Status termin berhasil dikembalikan.");
      reloadCurrentCashoutSubkon();
    });
  });

  $(document).on("click", "#modal-cashout-subkon .cos-modal-btn-cairkan", function (e) {
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (e.which && e.which !== 1)) {
      return;
    }
    var $btn = $(this);
    if ($btn.data("cosIsBusy")) {
      e.preventDefault();
      return;
    }
    var href = $btn.attr("href");
    if (!href || href === "#") {
      e.preventDefault();
      notifyError("URL pencairan Cashout tidak tersedia.");
      return;
    }
    $btn.data("cosOriginalHtml", $btn.html());
    $btn.data("cosIsBusy", true);
    $btn.addClass("disabled").attr("aria-disabled", "true").html('<i class="fas fa-spinner fa-spin mr-25"></i>Membuka Cashout...');
    showBlockingProgress("Membuka Halaman Cashout...", "Sedang mengalihkan ke form pencairan Cashout...");
  });

  $(window).on("pageshow", function () {
    hideBlockingProgress();
    $("#modal-cashout-subkon .cos-modal-btn-cairkan").each(function () {
      var $btn = $(this);
      if ($btn.data("cosIsBusy")) {
        $btn.data("cosIsBusy", false).removeClass("disabled").removeAttr("aria-disabled");
        if ($btn.data("cosOriginalHtml") !== undefined) {
          $btn.html($btn.data("cosOriginalHtml"));
        }
      }
    });
  });

  /* ========================================================================
     7. #modal-cashout-subkon Events (Save SPK, Dynamic Termin, Tabs, Switcher)
     ======================================================================== */

  // Switch between historical contracts or chain links
  $(document).on("click", "#modal-cashout-subkon .cos-switch-contract-btn", function () {
    var targetId = Number($(this).attr("data-contract-id") || 0);
    if (!targetId || targetId === Number(window.state.id_cashout_subkon || 0)) {
      return;
    }
    openCOSubkon({
      id_cashout_subkon: targetId,
      id_proyek: resolveActiveProyekId() || "",
    });
  });

  // Tab Riwayat Perubahan Status auto-load
  $(document).on(
    "shown.bs.tab",
    '#modal-cashout-subkon a[data-toggle="tab"][href="#fm-cashout-subkon-status"]',
    function () {
      loadHistoryStatusCashoutSubkon(window.state.id_cashout_subkon);
    }
  );

  // Lifecycle buttons inside #modal-cashout-subkon
  $(document).on("click", "#btn-modal-replace-subkon", function () {
    if (!modalRuntime.currentContract) return;
    window.openSubkonCloseReplaceModal(buildCurrentContractSnapshotForCR(), "replace");
  });

  $(document).on("click", "#btn-modal-close-subkon", function () {
    if (!modalRuntime.currentContract) return;
    window.openSubkonCloseReplaceModal(buildCurrentContractSnapshotForCR(), "close");
  });

  function buildCurrentContractSnapshotForCR() {
    var c = modalRuntime.currentContract || {};
    var details = modalRuntime.currentDetails || [];
    var fin = computeContractFinancialSummary(c, details);
    return {
      id_cashout_subkon: Number(c.id_cashout_subkon || 0),
      nomor_surat: c.nomor_surat || "",
      nama_subkon: (modalRuntime.currentSubkon && modalRuntime.currentSubkon.nama_subkon) || "",
      total_nominal: fin.total_nominal,
      total_sudah_cair: fin.total_sudah_cair,
      total_sisa_belum_bayar: fin.total_sisa_belum_bayar,
      selected_kavlings: modalRuntime.currentKavlings || [],
      status: Number(c.status || 0),
      id_proyek: resolveActiveProyekId(),
    };
  }

  // Dynamic termin controls in #modal-cashout-subkon
  $(document).on("click", "#btn-cos-add-termin", function () {
    if (!modalRuntime.isEditable) return;
    var $tbody = $("#fm-cashout-subkon-termin");
    var totalContract = round2(parseNumeric($("#fm-cashout-subkon-total_nominal").val()));
    var sumPct = 0;
    var sumNom = 0;
    $tbody.find("tr").each(function () {
      sumPct = round2(sumPct + parseNumeric($(this).find(".termin-percentage").val()));
      sumNom = round2(sumNom + parseNumeric($(this).find(".termin-nominal").val()));
    });
    var remPct = Math.max(0, round2(100 - sumPct));
    var remNom = Math.max(0, round2(totalContract - sumNom));
    var nextIdx = $tbody.find("tr").length;

    $tbody.append(
      buildEditableSpkTerminRow(
        {
          id_cashout_subkon_detail: "",
          berita_acara: "Termin " + (nextIdx + 1),
          persentase: remPct,
          nominal: remNom,
          keterangan: "",
        },
        nextIdx,
        modalRuntime.currentContract,
        getPermissions()
      )
    );
    updateDeleteButtonsState($tbody, "cos-btn-remove-termin");
    updateTerminValidationUI(
      $tbody,
      $("#fm-cashout-subkon-total_nominal"),
      $("#cos-termin-validation-bar"),
      "termin-percentage",
      "termin-nominal"
    );
  });

  $(document).on("click", "#btn-cos-preset-termin", function () {
    if (!modalRuntime.isEditable) return;
    var totalContract = round2(parseNumeric($("#fm-cashout-subkon-total_nominal").val()));
    var rows = buildPresetTerminRows(totalContract);
    renderSpkTerminTable(rows, true);
  });

  $(document).on("click", "#fm-cashout-subkon-termin .cos-btn-remove-termin", function () {
    if (!modalRuntime.isEditable) return;
    var $tbody = $("#fm-cashout-subkon-termin");
    if ($tbody.find("tr").length <= 1) return;
    $(this).closest("tr").remove();
    updateDeleteButtonsState($tbody, "cos-btn-remove-termin");
    updateTerminValidationUI(
      $tbody,
      $("#fm-cashout-subkon-total_nominal"),
      $("#cos-termin-validation-bar"),
      "termin-percentage",
      "termin-nominal"
    );
  });

  $(document).on("input change", "#fm-cashout-subkon-termin .termin-percentage", function () {
    if (!modalRuntime.isEditable) return;
    var $tr = $(this).closest("tr");
    var pct = parseNumeric($(this).val());
    var total = parseNumeric($("#fm-cashout-subkon-total_nominal").val());
    $tr.find(".termin-nominal").val(formatInputNumber(round2((total * pct) / 100)));
    updateTerminValidationUI(
      $("#fm-cashout-subkon-termin"),
      $("#fm-cashout-subkon-total_nominal"),
      $("#cos-termin-validation-bar"),
      "termin-percentage",
      "termin-nominal"
    );
  });

  $(document).on("input change", "#fm-cashout-subkon-termin .termin-nominal", function () {
    if (!modalRuntime.isEditable) return;
    var $tr = $(this).closest("tr");
    var nom = parseNumeric($(this).val());
    var total = parseNumeric($("#fm-cashout-subkon-total_nominal").val());
    if (total > 0) {
      $tr.find(".termin-percentage").val(formatPercentInput(round2((nom / total) * 100)));
    }
    updateTerminValidationUI(
      $("#fm-cashout-subkon-termin"),
      $("#fm-cashout-subkon-total_nominal"),
      $("#cos-termin-validation-bar"),
      "termin-percentage",
      "termin-nominal"
    );
  });

  $(document).on("input change", "#fm-cashout-subkon-termin .termin-ba", function () {
    if (!modalRuntime.isEditable) return;
    updateTerminValidationUI(
      $("#fm-cashout-subkon-termin"),
      $("#fm-cashout-subkon-total_nominal"),
      $("#cos-termin-validation-bar"),
      "termin-percentage",
      "termin-nominal"
    );
  });

  $(document).on("change", "#fm-cashout-subkon-total_nominal", function () {
    if (!modalRuntime.isEditable) return;
    var total = round2(parseNumeric($(this).val()));
    var $tbody = $("#fm-cashout-subkon-termin");
    if ($tbody.find("tr").length === 0 && total > 0) {
      renderSpkTerminTable(buildPresetTerminRows(total), true);
      return;
    }
    recalcTerminNominalsFromTotal($tbody, $(this), "termin-percentage", "termin-nominal");
    updateTerminValidationUI(
      $tbody,
      $(this),
      $("#cos-termin-validation-bar"),
      "termin-percentage",
      "termin-nominal"
    );
  });

  function findFirstInvalidTerminField($tbody, baSel, pctSel, nomSel, kind) {
    var $found = null;
    if (kind === "empty_ba") {
      $tbody.find(baSel).each(function () {
        if (!String($(this).val() || "").trim()) {
          $found = $(this);
          return false;
        }
      });
    } else if (kind === "non_positive") {
      $tbody.find("tr").each(function () {
        var $tr = $(this);
        var $pct = $tr.find(pctSel);
        var $nom = $tr.find(nomSel);
        if (round2(parseNumeric($pct.val())) <= 0) {
          $found = $pct;
          return false;
        }
        if (round2(parseNumeric($nom.val())) <= 0) {
          $found = $nom;
          return false;
        }
      });
    } else if (kind === "sum_pct") {
      $found = $tbody.find(pctSel).last();
    } else if (kind === "sum_nom") {
      $found = $tbody.find(nomSel).last();
    }
    return $found && $found.length ? $found : null;
  }

  // Prevent native HTML5 submit on both modal forms (handled via SweetAlert2 Toast + .is-invalid)
  $(document).on("submit", "#fm-cashout-subkon", function (e) {
    e.preventDefault();
    $("#fm-cashout-subkon-submit").trigger("click");
  });

  $(document).on("submit", "#form-subkon-close-replace", function (e) {
    e.preventDefault();
    $("#cr-btn-submit").trigger("click");
  });

  // Submit SPK Form
  $(document).on("click", "#fm-cashout-subkon-submit", function (e) {
    e.preventDefault();
    if (modalRuntime.spkSubmitting || !modalRuntime.isEditable) return;

    clearInvalidFields("#modal-cashout-subkon");

    var namaSubkon = String($("#fm-cashout-subkon-nama_subkon").val() || "").trim();
    var hpSubkon = String($("#fm-cashout-subkon-hp1_subkon").val() || "").trim();
    var alamatSubkon = String($("#fm-cashout-subkon-alamat_subkon").val() || "").trim();
    var kavlingIds = $("#fm-cashout-subkon-id_kavling").val() || [];
    var tglSurat = String($("#fm-cashout-subkon-tanggal_surat").val() || "").trim();
    var noSurat = String($("#fm-cashout-subkon-nomor_surat").val() || "").trim();
    var totalNominal = round2(parseNumeric($("#fm-cashout-subkon-total_nominal").val()));
    var existingId = String($("#fm-cashout-subkon-id_cashout_subkon").val() || "").trim();

    if (!namaSubkon) {
      return notifyValidationToast("Nama Subkontraktor harus diisi.", $("#fm-cashout-subkon-nama_subkon"));
    }
    if (!hpSubkon) {
      return notifyValidationToast("No. HP Subkontraktor harus diisi.", $("#fm-cashout-subkon-hp1_subkon"));
    }
    if (!alamatSubkon) {
      return notifyValidationToast("Alamat Subkontraktor harus diisi.", $("#fm-cashout-subkon-alamat_subkon"));
    }
    if (!kavlingIds.length) {
      return notifyValidationToast("Pilih minimal 1 kavling.", $("#fm-cashout-subkon-id_kavling"));
    }
    if (!noSurat) {
      return notifyValidationToast("No. SPK harus diisi.", $("#fm-cashout-subkon-nomor_surat"));
    }
    if (!tglSurat) {
      return notifyValidationToast("Tanggal SPK harus diisi.", $("#fm-cashout-subkon-tanggal_surat"));
    }
    if (totalNominal <= 0) {
      return notifyValidationToast("Total Nilai Kontrak harus lebih dari 0.", $("#fm-cashout-subkon-total_nominal"));
    }

    var $spkTbody = $("#fm-cashout-subkon-termin");
    var check = updateTerminValidationUI(
      $spkTbody,
      $("#fm-cashout-subkon-total_nominal"),
      $("#cos-termin-validation-bar"),
      "termin-percentage",
      "termin-nominal"
    );
    if (check.rowCount < 1) {
      return notifyValidationToast("Minimal harus terdapat 1 termin pembayaran.", $("#btn-cos-add-termin"));
    }
    if (check.hasEmptyBa) {
      return notifyValidationToast(
        "Nama / Berita Acara setiap termin wajib diisi.",
        findFirstInvalidTerminField($spkTbody, ".termin-ba", ".termin-percentage", ".termin-nominal", "empty_ba")
      );
    }
    if (check.hasNonPositive) {
      return notifyValidationToast(
        "Persentase dan Nominal setiap termin harus lebih dari 0.",
        findFirstInvalidTerminField($spkTbody, ".termin-ba", ".termin-percentage", ".termin-nominal", "non_positive")
      );
    }
    if (Math.abs(check.sumPct - 100) > 0.01) {
      return notifyValidationToast(
        "Total Persentase termin harus tepat 100%.",
        findFirstInvalidTerminField($spkTbody, ".termin-ba", ".termin-percentage", ".termin-nominal", "sum_pct")
      );
    }
    if (Math.abs(check.sumNom - totalNominal) > 0.01) {
      return notifyValidationToast(
        "Total Nominal termin harus sama dengan Total Nilai Kontrak.",
        findFirstInvalidTerminField($spkTbody, ".termin-ba", ".termin-percentage", ".termin-nominal", "sum_nom")
      );
    }

    var fileInput = $("#fm-cashout-subkon-file_surat")[0];
    var file = fileInput && fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
    if (!existingId && !file) {
      return notifyValidationToast("Soft file SPK wajib diunggah untuk SPK baru.", $("#fm-cashout-subkon-file_surat"));
    }

    var formData = new FormData();
    formData.append(getCsrfName(), getCsrfHash());
    formData.append("id_cashout_subkon", existingId);

    var selectedSubkonId = $("#fm-cashout-subkon-id_subkon").val();
    if (selectedSubkonId && /^\d+$/.test(String(selectedSubkonId))) {
      formData.append("id_subkon", String(selectedSubkonId));
    }
    formData.append("nama_subkon", namaSubkon);
    formData.append("hp1_subkon", hpSubkon);
    formData.append("alamat_subkon", alamatSubkon);
    formData.append("nomor_surat", noSurat);
    formData.append("tanggal_surat", tglSurat);
    formData.append("total_nominal", String(totalNominal));
    formData.append(
      "keterangan_cashout_subkon",
      String($("#fm-cashout-subkon-keterangan_cashout_subkon").val() || "").trim()
    );

    kavlingIds.forEach(function (kid) {
      formData.append("id_kavling[]", String(kid));
    });

    $("#fm-cashout-subkon-termin tr").each(function () {
      var $tr = $(this);
      formData.append("id_cashout_subkon_detail[]", String($tr.find('input[name="id_cashout_subkon_detail[]"]').val() || ""));
      formData.append("berita_acara[]", String($tr.find('input[name="berita_acara[]"]').val() || "").trim());
      formData.append("persentase[]", String(round2(parseNumeric($tr.find(".termin-percentage").val()))));
      formData.append("nominal[]", String(round2(parseNumeric($tr.find(".termin-nominal").val()))));
      formData.append("keterangan[]", String($tr.find('input[name="keterangan[]"]').val() || "").trim());
    });

    if (file) {
      formData.append("file_surat", file);
    }

    var $btn = $("#fm-cashout-subkon-submit");
    modalRuntime.spkSubmitting = true;
    $btn.prop("disabled", true).html('<i class="fas fa-spinner fa-spin mr-25"></i>Menyimpan...');
    showBlockingProgress("Menyimpan SPK Subkon...", "Sedang mengunggah dokumen dan menyimpan data SPK...");

    $.ajax({
      url: getConfigUrls().save,
      type: "POST",
      headers: cashoutSubkonHeaders(),
      data: formData,
      processData: false,
      contentType: false,
      dataType: "json",
      success: function (r) {
        syncCashoutSubkonToken(r);
        hideBlockingProgress();
        if (!r || r.status === "error" || r.success === false) {
          return notifyError((r && (r.message || r.messages)) || "Gagal menyimpan SPK Subkon.");
        }
        closeModalSilently("#modal-cashout-subkon");
        notifySuccess(r.message || r.messages || "SPK Subkon berhasil disimpan.");
        // On /cashout/subkon index, keuangan-cashout-subkon.js ajaxSuccess already reloads once for cashout/subkon/save
        if (!window.KEUANGAN_CASHOUT_SUBKON_CONFIG) {
          refreshHostAfterMutation();
        }
      },
      error: function (xhr) {
        hideBlockingProgress();
        notifyError(extractAjaxError(xhr, "Terjadi kesalahan saat menyimpan SPK Subkon."));
      },
      complete: function () {
        hideBlockingProgress();
        modalRuntime.spkSubmitting = false;
        $btn.prop("disabled", !modalRuntime.isEditable).text("Simpan");
      },
    });
  });

  /* ========================================================================
     8. Modal #modal-subkon-close-replace (Hentikan / Void / Ganti Subkon)
     ======================================================================== */

  function setCrBannerError(msg, $focusEl, options) {
    var $banner = $("#cr-error-banner");
    if (!msg) {
      $banner.attr("hidden", true).empty();
      return;
    }
    var opts = options || {};
    $banner.html('<i class="fas fa-exclamation-circle mr-50"></i>' + escapeHtml(msg)).removeAttr("hidden");
    if (opts.isServerError) {
      notifyError(msg, opts.title || "Gagal Memproses");
    } else if (!opts.silent) {
      notifyValidationToast(msg, $focusEl);
    }
  }

  function applyCrModeUI(mode) {
    modalRuntime.crMode = mode === "replace" ? "replace" : "close";
    var isReplace = modalRuntime.crMode === "replace";

    $("#cr-tab-close")
      .toggleClass("active", !isReplace)
      .attr("aria-selected", isReplace ? "false" : "true");
    $("#cr-tab-replace")
      .toggleClass("active", isReplace)
      .attr("aria-selected", isReplace ? "true" : "false");

    $("#cr-pane-close").toggleClass("show active", !isReplace);
    $("#cr-pane-replace").toggleClass("show active", isReplace);

    var $submit = $("#cr-btn-submit");
    if (isReplace) {
      $("#cr-header-icon").attr("class", "fas fa-exchange-alt");
      $("#modal-subkon-close-replace-label").text("Ganti Subkontraktor (Buat SPK Baru)");
      $("#cr-header-subtitle").text("Tutup kontrak lama secara atomik dan terbitkan SPK penerus pada kavling yang dialihkan");
      $submit
        .removeClass("btn-danger")
        .addClass("btn-primary")
        .html('<i class="fas fa-exchange-alt mr-50"></i>Ganti Subkon &amp; Terbitkan SPK Baru');
    } else {
      $("#cr-header-icon").attr("class", "fas fa-ban");
      $("#modal-subkon-close-replace-label").text("Hentikan / Void Kontrak SPK");
      $("#cr-header-subtitle").text("Tutup kontrak lebih awal, batalkan termin belum dibayar, dan lepaskan kavling");
      $submit
        .removeClass("btn-primary")
        .addClass("btn-danger")
        .html('<i class="fas fa-ban mr-50"></i>Hentikan / Void Kontrak');
    }
  }

  function buildCrTerminRow(item, idx) {
    var ba = item.berita_acara || "Termin " + (idx + 1);
    var pct = formatPercentInput(item.persentase || 0);
    var nom = formatInputNumber(item.nominal || 0);

    return $(
      "<tr>" +
        "<td>" +
          '<input type="text" class="form-control form-control-sm cr-termin-ba" name="berita_acara[]" value="' + escapeAttr(ba) + '" placeholder="Contoh: Termin ' + (idx + 1) + '">' +
        "</td>" +
        "<td>" +
          '<input type="text" class="form-control form-control-sm cr-termin-percentage num" name="persentase[]" value="' + escapeAttr(pct) + '">' +
        "</td>" +
        "<td>" +
          '<input type="text" class="form-control form-control-sm cr-termin-nominal num" name="nominal[]" value="' + escapeAttr(nom) + '">' +
        "</td>" +
        '<td class="text-center">' +
          '<button type="button" class="btn btn-sm btn-outline-danger cr-btn-remove-termin" title="Hapus baris termin">' +
            '<i class="fas fa-trash-alt"></i>' +
          "</button>" +
        "</td>" +
      "</tr>"
    );
  }

  function renderCrTerminRows(rows) {
    var $tbody = $("#cr-replace-termin-tbody");
    $tbody.empty();
    (rows || []).forEach(function (item, idx) {
      $tbody.append(buildCrTerminRow(item, idx));
    });
    updateDeleteButtonsState($tbody, "cr-btn-remove-termin");
    updateTerminValidationUI(
      $tbody,
      $("#cr-replace-total-nominal"),
      $("#cr-replace-termin-validation"),
      "cr-termin-percentage",
      "cr-termin-nominal"
    );
  }

  function updateCrKavlingCount() {
    var checkedCount = $("#cr-replace-kavling-list .cr-kavling-checkbox:checked").length;
    var totalCount = $("#cr-replace-kavling-list .cr-kavling-checkbox").length;
    $("#cr-replace-kavling-count").text(checkedCount + " dari " + totalCount + " kavling dipilih");
  }

  function populateCloseReplaceModal(summary) {
    modalRuntime.crContract = summary;
    var totalAwal = round2(parseNumeric(summary.total_nominal));
    var sudahDibayar = round2(parseNumeric(summary.total_sudah_cair));
    var hasSisa =
      summary.total_sisa_belum_bayar !== undefined &&
      summary.total_sisa_belum_bayar !== null &&
      summary.total_sisa_belum_bayar !== "";
    var sisaBelumDibayar = hasSisa
      ? Math.max(0, round2(parseNumeric(summary.total_sisa_belum_bayar)))
      : Math.max(0, round2(totalAwal - sudahDibayar));
    var kavlings = Array.isArray(summary.selected_kavlings) ? summary.selected_kavlings : [];

    $("#cr-old-contract-id").val(String(summary.id_cashout_subkon || ""));
    $("#cr-old-nomor-surat").text(summary.nomor_surat || "#" + summary.id_cashout_subkon);
    $("#cr-old-subkon").text(summary.nama_subkon || "-");

    var kavlingLabels = kavlings.map(function (k) {
      return ((k.nama_jalan ? k.nama_jalan + " No " : "") + (k.no_kavling || "")).trim() || ("Kavling #" + k.id_kavling);
    });
    $("#cr-old-kavlings").text(kavlingLabels.length ? kavlingLabels.join(", ") : "-");

    $("#cr-old-total-nominal").text(formatMoneyRp(totalAwal));
    $("#cr-old-total-paid").text(formatMoneyRp(sudahDibayar));
    $("#cr-old-total-remaining").text(formatMoneyRp(sisaBelumDibayar));

    // Automatic end-status prediction banner
    var $pred = $("#cr-status-prediction");
    $pred.removeClass("is-void is-partial");
    if (sudahDibayar <= 0.005) {
      $pred.addClass("is-void");
      $("#cr-status-prediction-text").html(
        'Prediksi Status Akhir Kontrak Lama: <strong>Void / Dibatalkan</strong> &mdash; Belum ada pembayaran cair (Rp 0). Seluruh termin akan di-void dan kavling dilepas.'
      );
    } else {
      $pred.addClass("is-partial");
      $("#cr-status-prediction-text").html(
        'Prediksi Status Akhir Kontrak Lama: <strong>Selesai Sebagian / Ganti Subkon</strong> &mdash; Sudah dibayar ' +
          "<strong>" + formatMoneyRp(sudahDibayar) + "</strong>. Pembayaran cair tetap tercatat, sisa <strong>" +
          formatMoneyRp(sisaBelumDibayar) + "</strong> di-void, dan kavling dilepas."
      );
    }

    // Kavling checkboxes for Replace mode (default all checked)
    var $kavList = $("#cr-replace-kavling-list");
    $kavList.empty();
    if (kavlings.length === 0) {
      $kavList.html('<span class="text-muted small">Tidak ada kavling terdeteksi pada kontrak lama.</span>');
    } else {
      kavlings.forEach(function (k) {
        var kid = Number(k.id_kavling || 0);
        var label = ((k.nama_jalan ? k.nama_jalan + " No " : "") + (k.no_kavling || "")).trim() || ("Kavling #" + kid);
        $kavList.append(
          '<label class="cos-cr-kavling-chip is-checked">' +
            '<input type="checkbox" class="cr-kavling-checkbox" value="' + kid + '" checked> ' +
            "<span>" + escapeHtml(label) + "</span>" +
          "</label>"
        );
      });
    }
    updateCrKavlingCount();

    // Prefill Replace SPK defaults
    var defaultNewNominal = sisaBelumDibayar > 0 ? sisaBelumDibayar : totalAwal;
    $("#cr-replace-total-nominal").val(formatInputNumber(defaultNewNominal));

    var $tglInput = $("#cr-replace-tanggal-surat");
    if ($tglInput[0] && $tglInput[0]._flatpickr) {
      $tglInput[0]._flatpickr.setDate(todayIso(), true);
    } else {
      $tglInput.val(todayIso());
    }

    renderCrTerminRows(buildPresetTerminRows(defaultNewNominal));
  }

  function resetCloseReplaceModal() {
    setCrBannerError("");
    clearInvalidFields("#modal-subkon-close-replace");
    $("#cr-old-contract-id").val("");
    $("#cr-close-alasan").val("");
    $("#cr-replace-alasan").val("");
    $("#cr-replace-id-subkon").empty();
    applySubkonPickerState("cr", "new", null, { clearSelect: true, clearInputs: true, focus: false });
    $("#cr-replace-nomor-surat").val("");
    $("#cr-replace-total-nominal").val("");
    $("#cr-replace-keterangan").val("");
    $("#cr-replace-file-surat").val("");
    $("#cr-replace-file-preview").attr("hidden", true).empty();
    $("#cr-replace-kavling-list").empty();
    $("#cr-replace-termin-tbody").empty();
    $("#cr-replace-termin-validation").attr("hidden", true).empty();
  }

  function openSubkonCloseReplaceModal(contractData, mode) {
    if (!contractData) return;

    var contractId =
      typeof contractData === "object"
        ? Number(contractData.id_cashout_subkon || 0)
        : Number(contractData || 0);
    if (!contractId) {
      return notifyError("ID kontrak cashout subkon tidak valid.");
    }

    // If #modal-cashout-subkon is open, close it cleanly first so Bootstrap 4 backdrop doesn't collide
    if ($("#modal-cashout-subkon").hasClass("show")) {
      closeModalSilently("#modal-cashout-subkon");
    }

    resetCloseReplaceModal();
    applyCrModeUI(mode === "replace" ? "replace" : "close");
    attachModalDirtyGuard("#modal-subkon-close-replace");

    var hasCompleteSummary =
      typeof contractData === "object" &&
      contractData.nomor_surat !== undefined &&
      contractData.total_nominal !== undefined &&
      contractData.total_sudah_cair !== undefined &&
      Array.isArray(contractData.selected_kavlings) &&
      contractData.selected_kavlings.length > 0;

    if (hasCompleteSummary) {
      $("#cr-loading-state").attr("hidden", true);
      $("#cr-main-content").removeAttr("hidden");
      populateCloseReplaceModal(contractData);
      $("#modal-subkon-close-replace").modal("show");
      return;
    }

    // Fetch complete details via POST /cashout/subkon/ambil?format=raw
    $("#cr-loading-state").removeAttr("hidden");
    $("#cr-main-content").attr("hidden", true);
    $("#modal-subkon-close-replace").modal("show");
    showBlockingProgress("Memuat Detail Kontrak...", "Mohon tunggu sebentar...");

    $.ajax({
      url: getConfigUrls().ambil + "?format=raw",
      type: "POST",
      headers: cashoutSubkonHeaders(),
      data: cashoutSubkonPostData({ id_cashout_subkon: contractId }),
      dataType: "json",
      success: function (res) {
        syncCashoutSubkonToken(res);
        hideBlockingProgress();
        var ok = Boolean(res && (res.success === true || res.status === "success"));
        if (!ok) {
          $("#cr-loading-state").attr("hidden", true);
          setCrBannerError((res && (res.messages || res.message)) || "Gagal memuat detail kontrak.", null, {
            isServerError: true,
          });
          return;
        }
        var d = res.data || res;
        var contract = d.cashout_subkon || {};
        var subkon = d.subkon || {};
        var kavlings = Array.isArray(d.detail_kavling) ? d.detail_kavling : [];
        var details = Array.isArray(d.cashout_subkon_detail) ? d.cashout_subkon_detail : [];
        var fin = computeContractFinancialSummary(contract, details);

        $("#cr-loading-state").attr("hidden", true);
        $("#cr-main-content").removeAttr("hidden");
        populateCloseReplaceModal({
          id_cashout_subkon: Number(contract.id_cashout_subkon || contractId),
          nomor_surat: contract.nomor_surat || "",
          nama_subkon: subkon.nama_subkon || "",
          total_nominal: fin.total_nominal,
          total_sudah_cair: fin.total_sudah_cair,
          total_sisa_belum_bayar: fin.total_sisa_belum_bayar,
          selected_kavlings: kavlings,
          status: Number(contract.status || 0),
        });
      },
      error: function (xhr) {
        hideBlockingProgress();
        $("#cr-loading-state").attr("hidden", true);
        setCrBannerError(extractAjaxError(xhr, "Gagal memuat detail kontrak."), null, {
          isServerError: true,
        });
      },
    });
  }

  // Close/Replace Modal Events
  $(document).on("click", "#cr-mode-pills .nav-link", function (e) {
    e.preventDefault();
    var mode = String($(this).attr("data-mode") || "close");
    setCrBannerError("");
    clearInvalidFields("#modal-subkon-close-replace");
    applyCrModeUI(mode);
  });

  $(document).on("change", "#cr-replace-kavling-list .cr-kavling-checkbox", function () {
    $(this).closest(".cos-cr-kavling-chip").toggleClass("is-checked", $(this).is(":checked"));
    updateCrKavlingCount();
  });

  $(document).on("click", "#cr-btn-add-termin", function () {
    var $tbody = $("#cr-replace-termin-tbody");
    var totalContract = round2(parseNumeric($("#cr-replace-total-nominal").val()));
    var sumPct = 0;
    var sumNom = 0;
    $tbody.find("tr").each(function () {
      sumPct = round2(sumPct + parseNumeric($(this).find(".cr-termin-percentage").val()));
      sumNom = round2(sumNom + parseNumeric($(this).find(".cr-termin-nominal").val()));
    });
    var remPct = Math.max(0, round2(100 - sumPct));
    var remNom = Math.max(0, round2(totalContract - sumNom));
    var nextIdx = $tbody.find("tr").length;

    $tbody.append(
      buildCrTerminRow(
        { berita_acara: "Termin " + (nextIdx + 1), persentase: remPct, nominal: remNom },
        nextIdx
      )
    );
    updateDeleteButtonsState($tbody, "cr-btn-remove-termin");
    updateTerminValidationUI(
      $tbody,
      $("#cr-replace-total-nominal"),
      $("#cr-replace-termin-validation"),
      "cr-termin-percentage",
      "cr-termin-nominal"
    );
  });

  $(document).on("click", "#cr-btn-preset-termin", function () {
    var total = round2(parseNumeric($("#cr-replace-total-nominal").val()));
    renderCrTerminRows(buildPresetTerminRows(total));
  });

  $(document).on("click", "#cr-replace-termin-tbody .cr-btn-remove-termin", function () {
    var $tbody = $("#cr-replace-termin-tbody");
    if ($tbody.find("tr").length <= 1) return;
    $(this).closest("tr").remove();
    updateDeleteButtonsState($tbody, "cr-btn-remove-termin");
    updateTerminValidationUI(
      $tbody,
      $("#cr-replace-total-nominal"),
      $("#cr-replace-termin-validation"),
      "cr-termin-percentage",
      "cr-termin-nominal"
    );
  });

  $(document).on("input change", "#cr-replace-termin-tbody .cr-termin-percentage", function () {
    var $tr = $(this).closest("tr");
    var pct = parseNumeric($(this).val());
    var total = parseNumeric($("#cr-replace-total-nominal").val());
    $tr.find(".cr-termin-nominal").val(formatInputNumber(round2((total * pct) / 100)));
    updateTerminValidationUI(
      $("#cr-replace-termin-tbody"),
      $("#cr-replace-total-nominal"),
      $("#cr-replace-termin-validation"),
      "cr-termin-percentage",
      "cr-termin-nominal"
    );
  });

  $(document).on("input change", "#cr-replace-termin-tbody .cr-termin-nominal", function () {
    var $tr = $(this).closest("tr");
    var nom = parseNumeric($(this).val());
    var total = parseNumeric($("#cr-replace-total-nominal").val());
    if (total > 0) {
      $tr.find(".cr-termin-percentage").val(formatPercentInput(round2((nom / total) * 100)));
    }
    updateTerminValidationUI(
      $("#cr-replace-termin-tbody"),
      $("#cr-replace-total-nominal"),
      $("#cr-replace-termin-validation"),
      "cr-termin-percentage",
      "cr-termin-nominal"
    );
  });

  $(document).on("input change", "#cr-replace-termin-tbody .cr-termin-ba", function () {
    updateTerminValidationUI(
      $("#cr-replace-termin-tbody"),
      $("#cr-replace-total-nominal"),
      $("#cr-replace-termin-validation"),
      "cr-termin-percentage",
      "cr-termin-nominal"
    );
  });

  $(document).on("change", "#cr-replace-total-nominal", function () {
    var total = round2(parseNumeric($(this).val()));
    var $tbody = $("#cr-replace-termin-tbody");
    if ($tbody.find("tr").length === 0 && total > 0) {
      renderCrTerminRows(buildPresetTerminRows(total));
      return;
    }
    recalcTerminNominalsFromTotal($tbody, $(this), "cr-termin-percentage", "cr-termin-nominal");
    updateTerminValidationUI(
      $tbody,
      $(this),
      $("#cr-replace-termin-validation"),
      "cr-termin-percentage",
      "cr-termin-nominal"
    );
  });

  // Submit Close or Replace
  $(document).on("click", "#cr-btn-submit", function () {
    if (modalRuntime.crSubmitting) return;
    setCrBannerError("");
    clearInvalidFields("#modal-subkon-close-replace");

    var oldContractId = Number($("#cr-old-contract-id").val() || 0);
    if (!oldContractId) {
      return setCrBannerError("ID kontrak lama tidak ditemukan.", null, { isServerError: true });
    }

    if (modalRuntime.crMode === "close") {
      var alasanClose = String($("#cr-close-alasan").val() || "").trim();
      if (alasanClose.length < 5) {
        return setCrBannerError(
          "Alasan penghentian / pembatalan wajib diisi minimal 5 karakter.",
          $("#cr-close-alasan")
        );
      }

      var $btnClose = $("#cr-btn-submit");
      modalRuntime.crSubmitting = true;
      $btnClose.prop("disabled", true).html('<i class="fas fa-spinner fa-spin mr-50"></i>Memproses...');
      showBlockingProgress("Menghentikan Kontrak...", "Sedang memproses penutupan / void kontrak SPK...");

      $.ajax({
        url: getConfigUrls().closeContract,
        type: "POST",
        dataType: "json",
        headers: cashoutSubkonHeaders(),
        data: cashoutSubkonPostData({
          id_cashout_subkon: oldContractId,
          alasan: alasanClose,
        }),
        success: function (res) {
          syncCashoutSubkonToken(res);
          hideBlockingProgress();
          var ok = Boolean(res && (res.success === true || res.status === "success"));
          if (!ok) {
            return setCrBannerError((res && (res.messages || res.message)) || "Gagal menutup kontrak.", null, {
              isServerError: true,
            });
          }
          closeModalSilently("#modal-subkon-close-replace");
          notifySuccess(res.messages || res.message || "Kontrak SPK berhasil ditutup.");
          refreshHostAfterMutation();
        },
        error: function (xhr) {
          hideBlockingProgress();
          setCrBannerError(extractAjaxError(xhr, "Gagal menutup kontrak."), null, {
            isServerError: true,
          });
        },
        complete: function () {
          hideBlockingProgress();
          modalRuntime.crSubmitting = false;
          $btnClose.prop("disabled", false);
          applyCrModeUI(modalRuntime.crMode);
        },
      });
      return;
    }

    // Mode Replace Subkon
    var alasanReplace = String($("#cr-replace-alasan").val() || "").trim();
    if (alasanReplace.length < 5) {
      return setCrBannerError("Alasan ganti subkon wajib diisi minimal 5 karakter.", $("#cr-replace-alasan"));
    }

    var selectedKavlings = [];
    $("#cr-replace-kavling-list .cr-kavling-checkbox:checked").each(function () {
      var kid = Number($(this).val() || 0);
      if (kid > 0) selectedKavlings.push(kid);
    });
    if (selectedKavlings.length === 0) {
      return setCrBannerError(
        "Pilih minimal 1 kavling yang akan dialihkan ke SPK baru.",
        $("#cr-replace-kavling-list")
      );
    }

    var namaSubkon = String($("#cr-replace-nama-subkon").val() || "").trim();
    var hpSubkon = String($("#cr-replace-hp1-subkon").val() || "").trim();
    var alamatSubkon = String($("#cr-replace-alamat-subkon").val() || "").trim();
    var noSpkBaru = String($("#cr-replace-nomor-surat").val() || "").trim();
    var tglSpkBaru = String($("#cr-replace-tanggal-surat").val() || "").trim();
    var totalBaru = round2(parseNumeric($("#cr-replace-total-nominal").val()));
    var ketBaru = String($("#cr-replace-keterangan").val() || "").trim();

    if (!namaSubkon) return setCrBannerError("Nama Subkon Baru wajib diisi.", $("#cr-replace-nama-subkon"));
    if (!hpSubkon) return setCrBannerError("No. HP Subkon Baru wajib diisi.", $("#cr-replace-hp1-subkon"));
    if (!alamatSubkon) return setCrBannerError("Alamat Subkon Baru wajib diisi.", $("#cr-replace-alamat-subkon"));
    if (!noSpkBaru) return setCrBannerError("No. SPK Baru wajib diisi.", $("#cr-replace-nomor-surat"));
    if (!tglSpkBaru) return setCrBannerError("Tanggal SPK Baru wajib diisi.", $("#cr-replace-tanggal-surat"));
    if (totalBaru <= 0) return setCrBannerError("Nilai Kontrak Baru harus lebih dari 0.", $("#cr-replace-total-nominal"));

    var $crTbody = $("#cr-replace-termin-tbody");
    var check = updateTerminValidationUI(
      $crTbody,
      $("#cr-replace-total-nominal"),
      $("#cr-replace-termin-validation"),
      "cr-termin-percentage",
      "cr-termin-nominal"
    );
    if (check.rowCount < 1) {
      return setCrBannerError("Minimal harus terdapat 1 termin pembayaran.", $("#cr-btn-add-termin"));
    }
    if (check.hasEmptyBa) {
      return setCrBannerError(
        "Nama / Berita Acara setiap termin wajib diisi.",
        findFirstInvalidTerminField($crTbody, ".cr-termin-ba", ".cr-termin-percentage", ".cr-termin-nominal", "empty_ba")
      );
    }
    if (check.hasNonPositive) {
      return setCrBannerError(
        "Persentase dan Nominal setiap termin harus lebih dari 0.",
        findFirstInvalidTerminField($crTbody, ".cr-termin-ba", ".cr-termin-percentage", ".cr-termin-nominal", "non_positive")
      );
    }
    if (Math.abs(check.sumPct - 100) > 0.01) {
      return setCrBannerError(
        "Total Persentase termin SPK baru harus tepat 100%.",
        findFirstInvalidTerminField($crTbody, ".cr-termin-ba", ".cr-termin-percentage", ".cr-termin-nominal", "sum_pct")
      );
    }
    if (Math.abs(check.sumNom - totalBaru) > 0.01) {
      return setCrBannerError(
        "Total Nominal termin SPK baru harus sama dengan Nilai Kontrak Baru.",
        findFirstInvalidTerminField($crTbody, ".cr-termin-ba", ".cr-termin-percentage", ".cr-termin-nominal", "sum_nom")
      );
    }

    var formData = new FormData();
    formData.append(getCsrfName(), getCsrfHash());
    formData.append("id_cashout_subkon", String(oldContractId));
    formData.append("alasan", alasanReplace);

    var selectedSubkonVal = $("#cr-replace-id-subkon").val();
    if (selectedSubkonVal && /^\d+$/.test(String(selectedSubkonVal))) {
      formData.append("id_subkon", String(selectedSubkonVal));
    }
    formData.append("nama_subkon", namaSubkon);
    formData.append("hp1_subkon", hpSubkon);
    formData.append("alamat_subkon", alamatSubkon);
    formData.append("nomor_surat", noSpkBaru);
    formData.append("tanggal_surat", tglSpkBaru);
    formData.append("total_nominal", String(totalBaru));
    formData.append("keterangan_cashout_subkon", ketBaru);

    selectedKavlings.forEach(function (kid) {
      formData.append("id_kavling[]", String(kid));
    });

    $("#cr-replace-termin-tbody tr").each(function () {
      var $tr = $(this);
      formData.append("berita_acara[]", String($tr.find(".cr-termin-ba").val() || "").trim());
      formData.append("persentase[]", String(round2(parseNumeric($tr.find(".cr-termin-percentage").val()))));
      formData.append("nominal[]", String(round2(parseNumeric($tr.find(".cr-termin-nominal").val()))));
    });

    var fileEl = $("#cr-replace-file-surat")[0];
    if (fileEl && fileEl.files && fileEl.files[0]) {
      formData.append("file_surat", fileEl.files[0]);
    }

    var $btnRep = $("#cr-btn-submit");
    modalRuntime.crSubmitting = true;
    $btnRep.prop("disabled", true).html('<i class="fas fa-spinner fa-spin mr-50"></i>Memproses...');
    showBlockingProgress("Memproses Ganti Subkon...", "Sedang menutup kontrak lama dan menerbitkan SPK baru...");

    $.ajax({
      url: getConfigUrls().replaceSubkon,
      type: "POST",
      headers: cashoutSubkonHeaders(),
      data: formData,
      processData: false,
      contentType: false,
      dataType: "json",
      success: function (res) {
        syncCashoutSubkonToken(res);
        hideBlockingProgress();
        var ok = Boolean(res && (res.success === true || res.status === "success"));
        if (!ok) {
          return setCrBannerError((res && (res.messages || res.message)) || "Gagal memproses ganti subkon.", null, {
            isServerError: true,
          });
        }
        closeModalSilently("#modal-subkon-close-replace");
        var newNo = res.data && res.data.new_contract && res.data.new_contract.nomor_surat
          ? " (SPK Baru: " + res.data.new_contract.nomor_surat + ")"
          : "";
        notifySuccess((res.messages || res.message || "Subkon berhasil diganti.") + newNo);
        refreshHostAfterMutation();
      },
      error: function (xhr) {
        hideBlockingProgress();
        setCrBannerError(extractAjaxError(xhr, "Gagal memproses ganti subkon."), null, {
          isServerError: true,
        });
      },
      complete: function () {
        hideBlockingProgress();
        modalRuntime.crSubmitting = false;
        $btnRep.prop("disabled", false);
        applyCrModeUI(modalRuntime.crMode);
      },
    });
  });

  /* ========================================================================
     9. Initialize Select2, Flatpickr, Dropzones & Deep Link
     ======================================================================== */

  function initSelect2Widgets() {
    if (!$.fn.select2) return;

    // Kavling Select2 inside #modal-cashout-subkon
    $("#fm-cashout-subkon-id_kavling")
      .select2({
        dropdownParent: $("#modal-cashout-subkon"),
        placeholder: "Pilih Kavling",
        allowClear: true,
        multiple: true,
        width: "100%",
        ajax: {
          url: getConfigUrls().kavlingList,
          dataType: "json",
          delay: 250,
          method: "POST",
          headers: cashoutSubkonHeaders(),
          data: function (params) {
            return cashoutSubkonPostData({
              search: params.term,
              is_cashout_subkon: 1,
              id_proyek: resolveActiveProyekId() || "",
              limit: 20,
            });
          },
          processResults: function (r) {
            syncCashoutSubkonToken(r);
            var list = Array.isArray(r) ? r : (r && Array.isArray(r.data) ? r.data : []);
            var results = [];
            $.each(list, function (i, v) {
              var disabled = Boolean(v.id_cashout_subkon);
              var text = (v.nama_jalan || "") + " No " + (v.no_kavling || "");
              if (disabled) {
                text += " (Sudah ada SPK aktif)";
              }
              results.push({ id: v.id_kavling, text: text, disabled: disabled });
            });
            return { results: results };
          },
          cache: false,
        },
      })
      .on("change", function () {
        var items = $(this)
          .select2("data")
          .map(function (item) {
            var parts = item.text ? item.text.split(" No ") : ["", ""];
            return {
              id_kavling: item.id,
              nama_jalan: parts[0] || "",
              no_kavling: parts[1] || "",
              text: item.text,
            };
          });
        updateCashoutSubkonHeroLabel(items);
      });

    // Subkon Select2 inside #modal-cashout-subkon
    $("#fm-cashout-subkon-id_subkon")
      .select2({
        dropdownParent: $("#modal-cashout-subkon"),
        placeholder: "Pilih Subkon",
        allowClear: true,
        width: "100%",
        ajax: {
          url: getConfigUrls().subkonList,
          dataType: "json",
          delay: 250,
          method: "POST",
          headers: cashoutSubkonHeaders(),
          data: function (params) {
            return cashoutSubkonPostData({
              search: params.term || "",
              limit: 20,
            });
          },
          processResults: function (r) {
            syncCashoutSubkonToken(r);
            var list = Array.isArray(r) ? r : (r && Array.isArray(r.data) ? r.data : []);
            var results = [];
            $.each(list, function (i, v) {
              results.push({
                id: v.id,
                text: String(v.nama_subkon || ""),
                nama_subkon: v.nama_subkon,
                hp1_subkon: v.hp1_subkon,
                alamat_subkon: v.alamat_subkon,
              });
            });
            return { results: results };
          },
          cache: false,
        },
      })
      .on("select2:select", function (e) {
        var data = e.params && e.params.data ? e.params.data : null;
        if (data) {
          applySubkonPickerState("cos", "readonly", {
            id_subkon: String(data.id || ""),
            nama_subkon: data.nama_subkon || data.text || "",
            hp1_subkon: data.hp1_subkon || "",
            alamat_subkon: data.alamat_subkon || "",
          });
        }
      })
      .on("select2:clear", function () {
        applySubkonPickerState("cos", "new", null, { clearSelect: false, clearInputs: true, focus: false });
      });

    // Subkon Baru Select2 (with tags) inside #modal-subkon-close-replace
    $("#cr-replace-id-subkon")
      .select2({
        dropdownParent: $("#modal-subkon-close-replace"),
        placeholder: "Cari subkon eksisting atau ketik nama baru...",
        allowClear: true,
        tags: true,
        width: "100%",
        createTag: function (params) {
          var term = $.trim(params.term || "");
          if (!term) return null;
          return {
            id: "new:" + term,
            text: term + " (Subkon Baru)",
            rawName: term,
            isNewTag: true,
          };
        },
        ajax: {
          url: getConfigUrls().subkonList,
          dataType: "json",
          delay: 250,
          method: "POST",
          headers: cashoutSubkonHeaders(),
          data: function (params) {
            return cashoutSubkonPostData({
              search: params.term || "",
              limit: 20,
            });
          },
          processResults: function (r) {
            syncCashoutSubkonToken(r);
            var list = Array.isArray(r) ? r : (r && Array.isArray(r.data) ? r.data : []);
            var results = [];
            $.each(list, function (i, v) {
              results.push({
                id: String(v.id),
                text: String(v.nama_subkon || ""),
                nama_subkon: v.nama_subkon,
                hp1_subkon: v.hp1_subkon,
                alamat_subkon: v.alamat_subkon,
              });
            });
            return { results: results };
          },
          cache: false,
        },
      })
      .on("select2:select", function (e) {
        var data = e.params && e.params.data ? e.params.data : null;
        if (!data) return;
        if (data.isNewTag) {
          applySubkonPickerState("cr", "new", null, {
            clearSelect: true,
            clearInputs: true,
            prefillNama: data.rawName || "",
            focusTarget: "hp1",
          });
        } else {
          applySubkonPickerState("cr", "readonly", {
            id_subkon: String(data.id || ""),
            nama_subkon: data.nama_subkon || data.text || "",
            hp1_subkon: data.hp1_subkon || "",
            alamat_subkon: data.alamat_subkon || "",
          });
        }
      })
      .on("select2:clear", function () {
        applySubkonPickerState("cr", "new", null, { clearSelect: false, clearInputs: true, focus: false });
      });
  }

  // Subkon Picker Toolbar Buttons (#modal-cashout-subkon)
  $(document).on("click", "#btn-cos-edit-subkon", function () {
    if (!modalRuntime.isEditable) return;
    applySubkonPickerState("cos", "edit", null, { focus: true });
  });

  $(document).on("click", "#btn-cos-cancel-edit-subkon", function () {
    if (!modalRuntime.isEditable) return;
    var snap = modalRuntime.subkonPicker.cos.snapshot;
    if (snap && snap.id_subkon) {
      applySubkonPickerState("cos", "readonly", snap);
    } else {
      applySubkonPickerState("cos", "new", null, { clearSelect: true, clearInputs: true, focus: false });
    }
  });

  $(document).on("click", "#btn-cos-new-subkon", function () {
    if (!modalRuntime.isEditable) return;
    applySubkonPickerState("cos", "new", null, { clearSelect: true, clearInputs: true, focus: true });
  });

  // Subkon Picker Toolbar Buttons (#modal-subkon-close-replace)
  $(document).on("click", "#btn-cr-edit-subkon", function () {
    applySubkonPickerState("cr", "edit", null, { focus: true });
  });

  $(document).on("click", "#btn-cr-cancel-edit-subkon", function () {
    var snap = modalRuntime.subkonPicker.cr.snapshot;
    if (snap && snap.id_subkon) {
      applySubkonPickerState("cr", "readonly", snap);
    } else {
      applySubkonPickerState("cr", "new", null, { clearSelect: true, clearInputs: true, focus: false });
    }
  });

  $(document).on("click", "#btn-cr-new-subkon", function () {
    applySubkonPickerState("cr", "new", null, { clearSelect: true, clearInputs: true, focus: true });
  });

  // Auto-clear invalid field highlights on input/change across both modals
  $(document).on(
    "input change",
    "#modal-cashout-subkon input, #modal-cashout-subkon select, #modal-cashout-subkon textarea, #modal-subkon-close-replace input, #modal-subkon-close-replace select, #modal-subkon-close-replace textarea",
    function () {
      var $el = $(this);
      clearFieldInvalidState($el);
      if ($el.hasClass("cr-kavling-checkbox")) {
        $("#cr-replace-kavling-list").removeClass("is-invalid");
      }
    }
  );

  function initFlatpickrWidgets() {
    if (typeof flatpickr === "undefined" && !$.fn.flatpickr) return;
    var opts = {
      altInput: true,
      altFormat: "j F Y",
      dateFormat: "Y-m-d",
    };
    if ($("#fm-cashout-subkon-tanggal_surat").length && !$("#fm-cashout-subkon-tanggal_surat")[0]._flatpickr) {
      $("#fm-cashout-subkon-tanggal_surat").flatpickr(opts);
    }
    if ($("#cr-replace-tanggal-surat").length && !$("#cr-replace-tanggal-surat")[0]._flatpickr) {
      $("#cr-replace-tanggal-surat").flatpickr($.extend({ defaultDate: todayIso() }, opts));
    }
  }

  // Export global hooks
  window.openCOSubkon = openCOSubkon;
  window.openCashoutSubkonCreate = openCashoutSubkonCreate;
  window.loadHistoryStatusCashoutSubkon = loadHistoryStatusCashoutSubkon;
  window.reloadCurrentCashoutSubkon = reloadCurrentCashoutSubkon;
  window.openSubkonCloseReplaceModal = openSubkonCloseReplaceModal;
  window.syncCashoutSubkonToken = syncCashoutSubkonToken;

  $(function () {
    initSelect2Widgets();
    initFlatpickrWidgets();
    bindBpbDropzone("#dz-spk", "#fm-cashout-subkon-file_surat", "#prev_file_surat");
    bindBpbDropzone("#cr-replace-dropzone", "#cr-replace-file-surat", "#cr-replace-file-preview");

    // Pre-warm server permissions metadata on non-index pages (index page loads its own)
    ensureCashoutSubkonMeta();

    // Handle ?open_kavling=... only if keuangan-cashout-subkon.js isn't already handling it
    if (!window.KEUANGAN_CASHOUT_SUBKON_CONFIG) {
      setTimeout(function () {
        var params = new URLSearchParams(window.location.search || "");
        var openKavling = String(params.get("open_kavling") || "").trim();
        if (openKavling && /^\d+$/.test(openKavling)) {
          openCOSubkon({ id_kavlings: [openKavling] });
        }
      }, 450);
    }
  });
})(jQuery);

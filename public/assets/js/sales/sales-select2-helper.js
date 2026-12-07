/**
 * SIGAPP Reusable Select2 Helper untuk Master Sales External
 * Digunakan pada Calon Konsumen, Modal NUP, dan Modal Isi Data Konsumen (MKDT).
 *
 * API:
 * - window.SIGAPP_SALES_SELECT2.init(opts)
 * - window.SIGAPP_SALES_SELECT2.setValue(selectSel, selectedId, selectedText)
 * - window.SIGAPP_SALES_SELECT2.openQuickCreateModal(onCreated, initialNama)
 * - window.SIGAPP_SALES_SELECT2.refreshAll(force)
 */
(function (window, $) {
  'use strict';

  if (!$ || window.SIGAPP_SALES_SELECT2) {
    return;
  }

  var QUICK_CREATE_PREFIX = '__SIGAPP_QUICK_CREATE__:';
  var TEXT_FALLBACK_PREFIX = '__SIGAPP_TEXT_SALES__:';

  var cachedSales = null;
  var inflightRequest = null;
  var instances = [];

  function getBaseUrl() {
    var url = '';
    if (typeof window.base_url === 'string' && window.base_url) {
      url = window.base_url;
    } else if (typeof base_url === 'string' && base_url) {
      url = base_url;
    } else {
      url = '/';
    }
    return url.endsWith('/') ? url : url + '/';
  }

  function escHtml(str) {
    return String(str === null || str === undefined ? '' : str).replace(/[&<>"']/g, function (ch) {
      return {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
      }[ch];
    });
  }

  function findInstance(selectSelector) {
    var $target = $(selectSelector);
    if (!$target.length) return null;
    var el = $target[0];
    for (var i = 0; i < instances.length; i++) {
      if (instances[i].el === el) {
        return instances[i];
      }
    }
    return null;
  }

  function updateCsrfToken(res) {
    if (res && res.token) {
      if (typeof window.csrfHash !== 'undefined') {
        window.csrfHash = res.token;
      }
      if (typeof csrfHash !== 'undefined') {
        try {
          csrfHash = res.token;
        } catch (e) {}
      }
      var activeCsrfName = window.csrfName || (typeof csrfName === 'string' ? csrfName : '');
      if (activeCsrfName) {
        $('input[name="' + activeCsrfName + '"]').val(res.token);
      }
    }
  }

  function getCsrfPayload() {
    var name = typeof window.csrfName === 'string' && window.csrfName
      ? window.csrfName
      : (typeof csrfName !== 'undefined' ? csrfName : '');
    var hash = typeof window.csrfHash !== 'undefined'
      ? window.csrfHash
      : (typeof csrfHash !== 'undefined' ? csrfHash : '');

    var payload = {};
    if (name) {
      payload[name] = hash;
    }
    return payload;
  }

  function fetchActiveList(forceRefresh) {
    if (!forceRefresh && Array.isArray(cachedSales)) {
      return $.Deferred().resolve(cachedSales).promise();
    }
    if (!forceRefresh && inflightRequest) {
      return inflightRequest;
    }

    var dfd = $.Deferred();
    inflightRequest = dfd.promise();

    $.ajax({
      url: getBaseUrl() + 'api/sales-external/list-active',
      type: 'GET',
      dataType: 'json',
      success: function (res) {
        updateCsrfToken(res);
        cachedSales = (res && Array.isArray(res.data)) ? res.data : [];
        inflightRequest = null;
        dfd.resolve(cachedSales);
      },
      error: function () {
        inflightRequest = null;
        if (!Array.isArray(cachedSales)) {
          cachedSales = [];
        }
        dfd.resolve(cachedSales);
      },
    });

    return inflightRequest;
  }

  function syncHiddenInputs(inst, idVal, namaVal) {
    if (inst.hiddenIdSelector) {
      $(inst.hiddenIdSelector).val(idVal === null || idVal === undefined ? '' : String(idVal));
    }
    if (inst.hiddenNameSelector) {
      $(inst.hiddenNameSelector).val(namaVal === null || namaVal === undefined ? '' : String(namaVal));
    }
  }

  function findSalesInList(list, numId, cleanText) {
    if (!Array.isArray(list)) return null;
    if (numId > 0) {
      for (var i = 0; i < list.length; i++) {
        if (Number(list[i].id) === numId) {
          return list[i];
        }
      }
    }
    if (cleanText) {
      var lower = cleanText.toLowerCase();
      for (var j = 0; j < list.length; j++) {
        if (String(list[j].nama || '').trim().toLowerCase() === lower) {
          return list[j];
        }
      }
    }
    return null;
  }

  function rebuildOptions(inst, list, selectedId, selectedText) {
    var $sel = $(inst.el);
    if (!$sel.length) return;

    var numId = Number(selectedId || 0);
    var cleanText = $.trim(String(selectedText || ''));

    inst.isInternalSync = true;
    try {
      $sel.empty();
      $sel.append(new Option('', '', false, false));

      var activeMatchById = numId > 0 ? findSalesInList(list, numId, '') : null;

      for (var i = 0; i < list.length; i++) {
        var item = list[i];
        var itemId = String(item.id);
        var itemNama = String(item.nama || '');
        var opt = new Option(itemNama, itemId, false, false);
        $(opt).data('sales', item);
        $(opt).attr('data-sales-nama', itemNama);
        $sel.append(opt);
      }

      if (numId > 0) {
        if (activeMatchById) {
          $sel.val(String(activeMatchById.id));
          syncHiddenInputs(inst, String(activeMatchById.id), String(activeMatchById.nama || cleanText));
        } else {
          // Sales inactive / tidak ada di list aktif: WAJIB pertahankan ID & nama
          var fallbackLabel = cleanText || ('Sales #' + numId);
          var inactiveOpt = new Option(fallbackLabel, String(numId), true, true);
          $(inactiveOpt).attr('data-sales-nama', fallbackLabel);
          $(inactiveOpt).attr('data-inactive-fallback', '1');
          $sel.append(inactiveOpt);
          $sel.val(String(numId));
          syncHiddenInputs(inst, String(numId), fallbackLabel);
        }
      } else if (cleanText) {
        var matchByName = findSalesInList(list, 0, cleanText);
        if (matchByName) {
          $sel.val(String(matchByName.id));
          syncHiddenInputs(inst, String(matchByName.id), String(matchByName.nama || cleanText));
        } else {
          var textVal = TEXT_FALLBACK_PREFIX + cleanText;
          var textOpt = new Option(cleanText, textVal, true, true);
          $(textOpt).attr('data-sales-nama', cleanText);
          $(textOpt).attr('data-text-fallback', '1');
          $sel.append(textOpt);
          $sel.val(textVal);
          syncHiddenInputs(inst, '', cleanText);
        }
      } else {
        $sel.val(null);
        syncHiddenInputs(inst, '', '');
      }

      if ($sel.hasClass('select2-hidden-accessible')) {
        $sel.trigger('change.select2');
      }
    } finally {
      inst.isInternalSync = false;
    }
  }

  function applySelectionFromDom(inst) {
    var $sel = $(inst.el);
    var val = $sel.val();

    if (!val) {
      inst.pendingValue = { id: '', text: '' };
      syncHiddenInputs(inst, '', '');
      if (typeof inst.onChange === 'function') {
        inst.onChange('', '', null);
      }
      return;
    }

    var strVal = String(val);
    if (strVal.indexOf(QUICK_CREATE_PREFIX) === 0) {
      return;
    }

    var $selectedOpt = $sel.find('option:selected');
    var salesObj = $selectedOpt.data('sales') || null;
    var optNama = $selectedOpt.attr('data-sales-nama') || $.trim($selectedOpt.text());

    if (strVal.indexOf(TEXT_FALLBACK_PREFIX) === 0) {
      var rawText = strVal.substring(TEXT_FALLBACK_PREFIX.length) || optNama;
      inst.pendingValue = { id: '', text: rawText };
      syncHiddenInputs(inst, '', rawText);
      if (typeof inst.onChange === 'function') {
        inst.onChange('', rawText, null);
      }
      return;
    }

    var numVal = Number(strVal);
    if (numVal > 0 && !isNaN(numVal)) {
      var resolvedName = (salesObj && salesObj.nama) ? String(salesObj.nama) : optNama;
      inst.pendingValue = { id: String(numVal), text: resolvedName };
      syncHiddenInputs(inst, String(numVal), resolvedName);
      if (typeof inst.onChange === 'function') {
        inst.onChange(String(numVal), resolvedName, salesObj);
      }
    } else {
      inst.pendingValue = { id: '', text: optNama };
      syncHiddenInputs(inst, '', optNama);
      if (typeof inst.onChange === 'function') {
        inst.onChange('', optNama, null);
      }
    }
  }

  function buildSelect2Config(inst) {
    var cfg = {
      placeholder: inst.placeholder || 'Pilih Sales...',
      allowClear: inst.allowClear !== false,
      width: '100%',
      templateResult: function (item) {
        if (!item || item.loading) return item ? item.text : '';
        if (item.newTag || (item.id && String(item.id).indexOf(QUICK_CREATE_PREFIX) === 0)) {
          return $('<span class="text-primary font-weight-bold"><i class="fa fa-plus-circle mr-25"></i>' + escHtml(item.text) + '</span>');
        }
        var data = item.element ? $(item.element).data('sales') : null;
        if (data && data.kontak) {
          return $(
            '<div class="d-flex justify-content-between align-items-center">' +
              '<span>' + escHtml(item.text) + '</span>' +
              '<small class="text-muted ml-50">' + escHtml(data.kontak) + '</small>' +
            '</div>'
          );
        }
        return item.text;
      },
      templateSelection: function (item) {
        if (!item || !item.id) return item ? item.text : '';
        if (item.element) {
          var cleanNama = $(item.element).attr('data-sales-nama');
          if (cleanNama) return cleanNama;
        }
        return item.text;
      },
    };

    if (inst.dropdownParent && $(inst.dropdownParent).length) {
      cfg.dropdownParent = $(inst.dropdownParent);
    }

    if (inst.allowCreateTag !== false) {
      cfg.tags = true;
      cfg.createTag = function (params) {
        var term = $.trim(params.term || '');
        if (!term) return null;

        var list = Array.isArray(cachedSales) ? cachedSales : [];
        var exact = findSalesInList(list, 0, term);
        if (exact) {
          return null;
        }

        return {
          id: QUICK_CREATE_PREFIX + term,
          text: '+ Tambah Sales Baru: "' + term + '"',
          newTag: true,
          rawNama: term,
        };
      };
    }

    return cfg;
  }

  function upsertSalesCache(salesObj) {
    if (!salesObj || !salesObj.id) return;
    if (!Array.isArray(cachedSales)) {
      cachedSales = [];
    }
    var targetId = Number(salesObj.id);
    var replaced = false;
    for (var i = 0; i < cachedSales.length; i++) {
      if (Number(cachedSales[i].id) === targetId) {
        cachedSales[i] = $.extend({}, cachedSales[i], salesObj);
        replaced = true;
        break;
      }
    }
    if (!replaced) {
      cachedSales.push({
        id: targetId,
        nama: String(salesObj.nama || ''),
        kontak: String(salesObj.kontak || ''),
        has_pks: Number(salesObj.has_pks || 0),
      });
      cachedSales.sort(function (a, b) {
        return String(a.nama || '').localeCompare(String(b.nama || ''), 'id');
      });
    }
  }

  function refreshAllInstances(forceFetch, targetInst, createdSales) {
    var listPromise = forceFetch ? fetchActiveList(true) : fetchActiveList(false);
    return listPromise.then(function (list) {
      for (var i = 0; i < instances.length; i++) {
        var inst = instances[i];
        if (!document.body.contains(inst.el)) continue;

        if (targetInst && inst.el === targetInst.el && createdSales && createdSales.id) {
          inst.pendingValue = { id: String(createdSales.id), text: String(createdSales.nama || '') };
          rebuildOptions(inst, list, createdSales.id, createdSales.nama);
        } else {
          var selId = inst.pendingValue ? inst.pendingValue.id : $(inst.hiddenIdSelector).val();
          var selName = inst.pendingValue ? inst.pendingValue.text : $(inst.hiddenNameSelector).val();
          rebuildOptions(inst, list, selId, selName);
        }
      }
      return list;
    });
  }

  function openQuickCreateModal(onCreated, initialNama) {
    if (typeof window.Swal === 'undefined') {
      return;
    }

    var safeInit = escHtml($.trim(initialNama || ''));

    window.Swal.fire({
      title: 'Tambah Master Sales Baru',
      html:
        '<div class="text-left">' +
          '<div class="form-group mb-1">' +
            '<label class="font-weight-bold mb-25" for="swal-quick-sales-nama">Nama Sales <span class="text-danger">*</span></label>' +
            '<input type="text" id="swal-quick-sales-nama" class="form-control" placeholder="Masukkan nama sales..." value="' + safeInit + '">' +
          '</div>' +
          '<div class="form-group mb-0">' +
            '<label class="font-weight-bold mb-25" for="swal-quick-sales-kontak">No. Kontak (Opsional)</label>' +
            '<input type="text" id="swal-quick-sales-kontak" class="form-control" placeholder="08xxxxxxxxxx">' +
          '</div>' +
        '</div>',
      showCancelButton: true,
      confirmButtonText: '<i class="fa fa-save mr-25"></i> Simpan Sales',
      cancelButtonText: 'Batal',
      focusConfirm: false,
      showLoaderOnConfirm: true,
      didOpen: function () {
        var container = window.Swal.getContainer();
        if (container) {
          container.style.zIndex = '20060';
        }
        var namaInput = document.getElementById('swal-quick-sales-nama');
        if (namaInput) {
          namaInput.focus();
          if (safeInit) {
            var kontakInput = document.getElementById('swal-quick-sales-kontak');
            if (kontakInput) kontakInput.focus();
          }
        }
      },
      preConfirm: function () {
        var nama = $.trim($('#swal-quick-sales-nama').val());
        var kontak = $.trim($('#swal-quick-sales-kontak').val());

        if (!nama) {
          window.Swal.showValidationMessage('Nama sales wajib diisi.');
          return false;
        }

        var payload = $.extend({}, getCsrfPayload(), {
          nama: nama,
          kontak: kontak,
        });

        return $.ajax({
          url: getBaseUrl() + 'api/sales-external/quick-create',
          type: 'POST',
          dataType: 'json',
          data: payload,
        })
          .then(function (res) {
            updateCsrfToken(res);
            if (!res || !res.success || !res.data) {
              window.Swal.showValidationMessage((res && res.messages) || 'Gagal menambahkan sales.');
              return false;
            }
            return res;
          })
          .catch(function (xhr) {
            var json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
            updateCsrfToken(json);
            var msg = (json && json.messages) || 'Terjadi kesalahan saat menambahkan sales.';
            window.Swal.showValidationMessage(msg);
            return false;
          });
      },
      allowOutsideClick: function () {
        return !window.Swal.isLoading();
      },
    }).then(function (result) {
      if (!result || (!result.isConfirmed && !result.value)) {
        return;
      }
      var res = result.value;
      var created = res && res.data ? res.data : null;
      if (!created || !created.id) return;

      upsertSalesCache(created);
      refreshAllInstances(true).then(function () {
        if (typeof onCreated === 'function') {
          onCreated(created, res);
        }
      });

      window.Swal.fire({
        icon: 'success',
        title: created.is_existing ? 'Sales Ditemukan' : 'Sales Ditambahkan',
        text: res.messages || 'Sales berhasil dipilih.',
        timer: 1500,
        showConfirmButton: false,
      });
    });
  }

  var SIGAPP_SALES_SELECT2 = {
    init: function (opts) {
      opts = opts || {};
      var $sel = $(opts.selectSelector);
      if (!$sel.length) return null;

      var existing = findInstance($sel);
      if (existing) {
        existing.hiddenIdSelector = opts.hiddenIdSelector || existing.hiddenIdSelector;
        existing.hiddenNameSelector = opts.hiddenNameSelector || existing.hiddenNameSelector;
        existing.dropdownParent = opts.dropdownParent || existing.dropdownParent;
        existing.quickAddButton = opts.quickAddButton || existing.quickAddButton;
        existing.onChange = opts.onChange || existing.onChange;

        if (!$sel.hasClass('select2-hidden-accessible')) {
          $sel.select2(buildSelect2Config(existing));
        }
        if (existing.quickAddButton) {
          $(existing.quickAddButton)
            .off('click.sigappSalesQuickAdd')
            .on('click.sigappSalesQuickAdd', function (e) {
              e.preventDefault();
              openQuickCreateModal(function (created) {
                SIGAPP_SALES_SELECT2.setValue(existing.el, created.id, created.nama);
              });
            });
        }
        return existing;
      }

      var inst = {
        el: $sel[0],
        selectSelector: opts.selectSelector,
        hiddenIdSelector: opts.hiddenIdSelector || '',
        hiddenNameSelector: opts.hiddenNameSelector || '',
        dropdownParent: opts.dropdownParent || null,
        quickAddButton: opts.quickAddButton || '',
        placeholder: opts.placeholder || 'Pilih Sales...',
        allowClear: opts.allowClear !== false,
        allowCreateTag: opts.allowCreateTag !== false,
        onChange: opts.onChange || null,
        isInternalSync: false,
        pendingValue: null,
      };
      instances.push(inst);

      if ($sel.hasClass('select2-hidden-accessible')) {
        $sel.select2('destroy');
      }
      $sel.select2(buildSelect2Config(inst));

      $sel
        .off('select2:select.sigappSales')
        .on('select2:select.sigappSales', function (e) {
          var data = e && e.params ? e.params.data : null;
          if (data && data.id && String(data.id).indexOf(QUICK_CREATE_PREFIX) === 0) {
            var rawNama = data.rawNama || String(data.id).substring(QUICK_CREATE_PREFIX.length);
            var prevId = inst.pendingValue ? inst.pendingValue.id : '';
            var prevText = inst.pendingValue ? inst.pendingValue.text : '';

            // Kembalikan selection sebelumnya sementara modal input terbuka
            rebuildOptions(inst, Array.isArray(cachedSales) ? cachedSales : [], prevId, prevText);
            if ($sel.data('select2')) {
              $sel.select2('close');
            }

            openQuickCreateModal(function (created) {
              SIGAPP_SALES_SELECT2.setValue(inst.el, created.id, created.nama);
            }, rawNama);
            return;
          }

          applySelectionFromDom(inst);
        });

      $sel
        .off('select2:clear.sigappSales')
        .on('select2:clear.sigappSales', function () {
          inst.pendingValue = { id: '', text: '' };
          syncHiddenInputs(inst, '', '');
          if (typeof inst.onChange === 'function') {
            inst.onChange('', '', null);
          }
        });

      $sel
        .off('change.sigappSales')
        .on('change.sigappSales', function () {
          if (inst.isInternalSync) return;
          applySelectionFromDom(inst);
        });

      if (inst.quickAddButton) {
        $(inst.quickAddButton)
          .off('click.sigappSalesQuickAdd')
          .on('click.sigappSalesQuickAdd', function (e) {
            e.preventDefault();
            openQuickCreateModal(function (created) {
              SIGAPP_SALES_SELECT2.setValue(inst.el, created.id, created.nama);
            });
          });
      }

      fetchActiveList(false).then(function (list) {
        if (!document.body.contains(inst.el)) return;
        var selId = inst.pendingValue ? inst.pendingValue.id : $(inst.hiddenIdSelector).val();
        var selText = inst.pendingValue ? inst.pendingValue.text : $(inst.hiddenNameSelector).val();
        rebuildOptions(inst, list, selId, selText);
      });

      return inst;
    },

    setValue: function (selectSel, selectedId, selectedText) {
      var inst = findInstance(selectSel);
      var numId = Number(selectedId || 0);
      var cleanText = $.trim(String(selectedText || ''));

      if (!inst) {
        // Fallback bila dipanggil sebelum init
        return;
      }

      inst.pendingValue = {
        id: numId > 0 ? String(numId) : '',
        text: cleanText || (numId > 0 ? ('Sales #' + numId) : ''),
      };

      // Segera sinkronkan hidden input agar tidak kosong saat proses async berjalan
      if (numId > 0) {
        syncHiddenInputs(inst, String(numId), cleanText || ('Sales #' + numId));
      } else if (cleanText) {
        syncHiddenInputs(inst, '', cleanText);
      } else {
        syncHiddenInputs(inst, '', '');
      }

      if (Array.isArray(cachedSales)) {
        rebuildOptions(inst, cachedSales, selectedId, selectedText);
      } else {
        fetchActiveList(false).then(function (list) {
          if (!document.body.contains(inst.el)) return;
          var targetId = inst.pendingValue ? inst.pendingValue.id : selectedId;
          var targetText = inst.pendingValue ? inst.pendingValue.text : selectedText;
          rebuildOptions(inst, list, targetId, targetText);
        });
      }
    },

    openQuickCreateModal: function (onCreated, initialNama) {
      openQuickCreateModal(onCreated, initialNama);
    },

    refreshAll: function (force) {
      return refreshAllInstances(force !== false);
    },
  };

  window.SIGAPP_SALES_SELECT2 = SIGAPP_SALES_SELECT2;
})(window, window.jQuery);

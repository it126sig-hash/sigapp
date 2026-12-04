(function (window, $) {
  'use strict';

  if (!$) return;

  const cfg = window.POSKON_BATAL_CONFIG || {};

  function getProyekId() {
    if (typeof window.activeProyekId === 'function') {
      return window.activeProyekId();
    }
    return (window.SIGAPP && window.SIGAPP.activeProyekId) ? window.SIGAPP.activeProyekId : '';
  }

  function escHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatDateStr(val) {
    if (typeof window.format_date === 'function') {
      return window.format_date(val);
    }
    return val || '-';
  }

  function formatDateTimeStr(val) {
    if (typeof window.format_datetime === 'function') {
      return window.format_datetime(val);
    }
    return val || '-';
  }

  function registerMobileBottomNav(config) {
    window.SIGAPPMobileBottomNavQueue = window.SIGAPPMobileBottomNavQueue || [];
    if (window.SIGAPPMobileBottomNav && typeof window.SIGAPPMobileBottomNav.register === 'function') {
      window.SIGAPPMobileBottomNav.register(config);
    } else {
      window.SIGAPPMobileBottomNavQueue.push(config);
    }
  }

  $(function () {
    if ($.fn.modal && $.fn.modal.Constructor && $.fn.modal.Constructor.prototype) {
      $.fn.modal.Constructor.prototype.enforceFocus = function () {};
      $.fn.modal.Constructor.prototype._enforceFocus = function () {};
    }

    const poskonMobileMedia = window.matchMedia('(max-width: 767.98px)');
    let isMobileTable = poskonMobileMedia.matches;
    let isProgrammaticStatusChange = false;
    let table = null;

    function mountJenisBatalFilter(isMobile) {
      const $wrap = $('#poskon-status-filter-wrap');
      const $select = $('#filter_jenis_batal');
      const $targetSlot = isMobile
        ? $('#poskon-status-filter-mobile-slot')
        : $('#poskon-status-filter-desktop-slot');

      if (!$wrap.length || !$select.length || !$targetSlot.length) return;

      isProgrammaticStatusChange = true;
      try {
        const currentVal = $select.val() || '';
        if ($select.hasClass('select2-hidden-accessible')) {
          $select.select2('destroy');
        }
        $targetSlot.append($wrap);
        $select.select2({
          minimumResultsForSearch: Infinity,
          width: '100%',
          dropdownParent: isMobile ? $('#modal-filter-lanjutan') : $(document.body)
        });
        $select.val(currentVal).trigger('change');
      } finally {
        isProgrammaticStatusChange = false;
      }
    }

    mountJenisBatalFilter(poskonMobileMedia.matches);
    if (typeof poskonMobileMedia.addEventListener === 'function') {
      poskonMobileMedia.addEventListener('change', function (e) {
        isMobileTable = e.matches;
        mountJenisBatalFilter(e.matches);
      });
    } else if (typeof poskonMobileMedia.addListener === 'function') {
      poskonMobileMedia.addListener(function (e) {
        isMobileTable = e.matches;
        mountJenisBatalFilter(e.matches);
      });
    }

    $('#filter_jenis_batal').on('change', function () {
      if (!isProgrammaticStatusChange && !poskonMobileMedia.matches) {
        applyPoskonBatalFilters();
      }
    });

    function applyPoskonTableHeight() {
      if (isMobileTable) {
        if ($.fn.dataTable.isDataTable('#data_tables')) {
          $('#data_tables').DataTable().columns.adjust();
        }
        return;
      }
      const $wrapper = $('#data_tables_wrapper');
      const $scrollBody = $wrapper.find('.dataTables_scrollBody').first();
      if (!$scrollBody.length) return;

      const $bottomBar = $wrapper.find('.dataTables_info, .dataTables_paginate').first().closest('.row');
      const bottomHeight = $bottomBar.length ? $bottomBar.outerHeight(true) : 50;

      const top = $scrollBody.offset().top;
      const $card = $scrollBody.closest('.card');
      const $cardBody = $card.find('.card-body').first();
      const cardBottomOverhead = (parseFloat($cardBody.css('padding-bottom')) || 0) +
        (parseFloat($card.css('margin-bottom')) || 0) + 8;
      const available = Math.max(200, $(window).height() - top - bottomHeight - cardBottomOverhead);

      $scrollBody.css({
        height: available + 'px',
        maxHeight: available + 'px'
      });
      if ($.fn.dataTable.isDataTable('#data_tables')) {
        const api = $('#data_tables').DataTable();
        api.columns.adjust();
        if (api.fixedColumns) api.fixedColumns().relayout();
        syncPoskonFixedHeaderWidths();
      }
    }

    function syncPoskonFixedHeaderWidths() {
      if (isMobileTable) return;
      const $wrapper = $('#data_tables_wrapper');
      const $scrollHead = $wrapper.find('.dataTables_scrollHead');
      const $leftHead = $wrapper.find('.DTFC_LeftHeadWrapper');
      if (!$scrollHead.length || !$leftHead.length) return;

      const $scrollRows = $scrollHead.find('thead > tr');
      $leftHead.find('thead > tr').each(function (rowIdx) {
        const $srcCells = $scrollRows.eq(rowIdx).children('th');
        $(this).children('th').each(function (colIdx) {
          const $src = $srcCells.eq(colIdx);
          if (!$src.length) return;
          const w = $src.css('width');
          $(this).css({
            width: w,
            minWidth: w,
            maxWidth: w
          });
        });
      });
    }

    $(window).on('resize', function () {
      clearTimeout(window._poskonBatalResizeTimer);
      window._poskonBatalResizeTimer = setTimeout(applyPoskonTableHeight, 150);
    });
    $(window).on('load', applyPoskonTableHeight);
    if (document.fonts && document.fonts.ready && typeof document.fonts.ready.then === 'function') {
      document.fonts.ready.then(applyPoskonTableHeight);
    }

    function initPoskonBatalTable(mobileMode) {
      try {
        table = $('#data_tables').DataTable({
          fnDrawCallback: function () {
            $('[data-toggle="popover"]').popover();
            setTimeout(applyPoskonTableHeight, 10);
          },
          initComplete: function () {
            applyPoskonTableHeight();
          },
          scrollY: mobileMode ? '60vh' : '50vh',
          scrollX: true,
          scrollCollapse: true,
          fixedColumns: {
            leftColumns: mobileMode ? 0 : 6
          },
          processing: true,
          serverSide: true,
          lengthChange: true,
          pageLength: 25,
          searching: true,
          ordering: false,
          paging: true,
          columnDefs: [
            { targets: [1], className: 'poskon-col-blok' },
            { targets: [4], className: 'poskon-col-left poskon-col-ket-batal', width: '220px' },
            { targets: [5, 7], className: 'poskon-col-left' },
            { targets: [8], className: 'poskon-col-date', width: '130px' },
            { targets: [10, 11, 12], className: 'poskon-col-right' }
          ],
          ajax: {
            url: cfg.ambilUrl || (base_url + 'list-kavling/batal/ambil'),
            type: 'POST',
            dataType: 'json',
            data: function (data) {
              data[csrfName] = csrfHash;
              data.id_proyek = getProyekId();
              data.id_cluster = $('#id_cluster').val() || '';
              data.id_jalan = $('#id_jalan').val() || '';
              data.periode_booking = $('#periode_booking').val() || '';
              data.periode_batal = $('#periode_batal').val() || '';
              data.jenis_batal = $('#filter_jenis_batal').val() || '';
              data.status_refund = $('#filter_status_refund').val() || '';
            },
            dataSrc: function (r) {
              if (r && r.token) {
                csrfHash = r.token;
              }
              return (r && Array.isArray(r.data)) ? r.data : [];
            },
            async: true
          }
        });
      } catch (error) {
        console.error('Gagal memuat DataTables list kavling batal:', error);
      }
    }

    initPoskonBatalTable(isMobileTable);

    // Trigger search on change / enter
    $('.dataTables_filter input')
      .off()
      .on('change', function () {
        if (!table) return;
        table.search(this.value).draw();
      });

    // Init flatpickr range
    $('.flatpickr-range').flatpickr({
      mode: 'range',
      dateFormat: 'Y-m-d'
    });

    function initFilterSelect2($el, options) {
      if ($el.hasClass('select2-hidden-accessible')) {
        $el.select2('destroy');
      }
      $el.select2(options);
    }

    initFilterSelect2($('#filter_status_refund'), {
      minimumResultsForSearch: Infinity,
      width: '100%',
      dropdownParent: $('#modal-filter-lanjutan')
    });

    if (getProyekId()) {
      $('#id_cluster').prop('disabled', false);
    }

    initFilterSelect2($('#id_cluster'), {
      placeholder: 'Pilih Cluster',
      allowClear: true,
      dropdownParent: $('#modal-filter-lanjutan'),
      ajax: {
        url: cfg.clusterUrl || (base_url + 'cluster/getAll'),
        dataType: 'json',
        delay: 250,
        method: 'post',
        data: function (params) {
          return {
            [csrfName]: csrfHash,
            search: params.term,
            id_proyek: getProyekId()
          };
        },
        processResults: function (r) {
          if (r && r.token) csrfHash = r.token;
          const results = [];
          $.each((r && r.data) || [], function (index, item) {
            results.push({
              id: item[0],
              text: item[3]
            });
          });
          return { results: results };
        },
        cache: true
      }
    });

    $('#id_cluster').on('change', function () {
      $('#id_jalan').val(null).trigger('change');
      $('#id_jalan').prop('disabled', !this.value);
    });

    initFilterSelect2($('#id_jalan'), {
      placeholder: 'Pilih Blok',
      allowClear: true,
      dropdownParent: $('#modal-filter-lanjutan'),
      ajax: {
        url: cfg.jalanUrl || (base_url + 'jalan/getAll'),
        dataType: 'json',
        delay: 250,
        method: 'post',
        data: function (params) {
          return {
            [csrfName]: csrfHash,
            search: params.term,
            id_cluster: $('#id_cluster').val(),
            id_proyek: getProyekId()
          };
        },
        processResults: function (r) {
          if (r && r.token) csrfHash = r.token;
          const results = [];
          $.each((r && r.data) || [], function (index, item) {
            results.push({
              id: item[0],
              text: item[3]
            });
          });
          return { results: results };
        },
        cache: true
      }
    });

    function clearFlatpickrInput(selector) {
      const el = document.querySelector(selector);
      if (el && el._flatpickr) {
        el._flatpickr.clear();
      } else {
        $(selector).val('');
      }
    }

    function applyPoskonBatalFilters() {
      if (table) {
        table.ajax.reload(function () {
          table.columns.adjust();
          if (table.fixedColumns) table.fixedColumns().relayout();
          applyPoskonTableHeight();
        });
      }
      loadRiwayat();
      renderActiveFilterChips();
    }

    function resetPoskonBatalFilterFields() {
      $('#id_cluster').val(null).trigger('change');
      $('#id_jalan').val(null).trigger('change');

      isProgrammaticStatusChange = true;
      try {
        $('#filter_jenis_batal').val('').trigger('change');
      } finally {
        isProgrammaticStatusChange = false;
      }

      $('#filter_status_refund').val('').trigger('change');
      clearFlatpickrInput('#periode_booking');
      clearFlatpickrInput('#periode_batal');
    }

    function removeFilterByKey(key) {
      if (key === 'id_cluster') {
        $('#id_cluster').val(null).trigger('change');
      } else if (key === 'id_jalan') {
        $('#id_jalan').val(null).trigger('change');
      } else if (key === 'jenis_batal') {
        isProgrammaticStatusChange = true;
        try {
          $('#filter_jenis_batal').val('').trigger('change');
        } finally {
          isProgrammaticStatusChange = false;
        }
      } else if (key === 'status_refund') {
        $('#filter_status_refund').val('').trigger('change');
      } else if (key === 'periode_booking') {
        clearFlatpickrInput('#periode_booking');
      } else if (key === 'periode_batal') {
        clearFlatpickrInput('#periode_batal');
      }
      applyPoskonBatalFilters();
    }

    function renderActiveFilterChips() {
      const chips = [];

      function addChip(key, label) {
        chips.push(
          '<span class="poskon-filter-chip" data-filter-key="' + escHtml(key) + '">' +
            escHtml(label) +
            ' <i class="fa fa-times" data-remove-filter="' + escHtml(key) + '" title="Hapus filter"></i>' +
          '</span>'
        );
      }

      const clusterData = $('#id_cluster').select2('data')[0];
      if (clusterData && clusterData.id) {
        addChip('id_cluster', 'Cluster: ' + clusterData.text);
      }

      const jalanData = $('#id_jalan').select2('data')[0];
      if (jalanData && jalanData.id) {
        addChip('id_jalan', 'Blok: ' + jalanData.text);
      }

      const jenisBatal = $('#filter_jenis_batal').val() || '';
      if (jenisBatal) {
        addChip('jenis_batal', 'Jenis: ' + $('#filter_jenis_batal option:selected').text());
      }

      const statusRefund = $('#filter_status_refund').val();
      if (statusRefund !== '' && statusRefund !== null && statusRefund !== undefined) {
        addChip('status_refund', 'Refund: ' + $('#filter_status_refund option:selected').text());
      }

      const periodeBooking = $.trim($('#periode_booking').val() || '');
      if (periodeBooking) {
        addChip('periode_booking', 'Booking: ' + periodeBooking);
      }

      const periodeBatal = $.trim($('#periode_batal').val() || '');
      if (periodeBatal) {
        addChip('periode_batal', 'Batal: ' + periodeBatal);
      }

      $('#poskon-active-filters-chips').html(chips.join(''));
      $('#poskon-active-filters').prop('hidden', chips.length === 0);
    }

    $('#btn_draw').on('click', function () {
      $('#modal-filter-lanjutan').modal('show');
    });

    $('#btn_filter_apply').on('click', function () {
      applyPoskonBatalFilters();
      $('#modal-filter-lanjutan').modal('hide');
    });

    $('#btn_filter_reset').on('click', function () {
      resetPoskonBatalFilterFields();
    });

    $(document).on('click', '[data-remove-filter]', function () {
      removeFilterByKey($(this).data('remove-filter'));
    });

    $('#btn_filter_clear_all').on('click', function () {
      resetPoskonBatalFilterFields();
      applyPoskonBatalFilters();
    });

    // Export Logic with Progress Modal
    let isPoskonExportRunning = false;
    let poskonExportModalShown = false;
    let pendingPoskonExportModalHide = null;

    $('#modal_export_progress')
      .off('shown.bs.modal.poskonExport hidden.bs.modal.poskonExport')
      .on('shown.bs.modal.poskonExport', function () {
        poskonExportModalShown = true;
        if (typeof pendingPoskonExportModalHide === 'function') {
          const cb = pendingPoskonExportModalHide;
          pendingPoskonExportModalHide = null;
          cb();
        }
      })
      .on('hidden.bs.modal.poskonExport', function () {
        poskonExportModalShown = false;
      });

    function setPoskonExportButtonsDisabled(disabled, $activeBtn) {
      const $excel = $('#btn_export_excel');
      const $pdf = $('#btn_export_pdf');
      const $toggle = $('#btn_export_toggle');

      if (!$excel.data('old-html')) $excel.data('old-html', $excel.html());
      if (!$pdf.data('old-html')) $pdf.data('old-html', $pdf.html());
      if (!$toggle.data('old-html')) $toggle.data('old-html', $toggle.html());

      $excel.prop('disabled', disabled);
      $pdf.prop('disabled', disabled);
      $toggle.prop('disabled', disabled);

      $('.sigapp-mobile-action-btn').each(function () {
        const text = $.trim($(this).text());
        if (text === 'Excel' || text === 'PDF') {
          $(this).prop('disabled', disabled);
        }
      });

      if (disabled) {
        if ($activeBtn && $activeBtn.length) {
          $activeBtn.html("<i class='fa fa-spinner fa-spin mr-50'></i> Sedang Mengeksport");
        }
        $toggle.html("<i class='fa fa-spinner fa-spin'></i> Exporting...");
      } else {
        $excel.html($excel.data('old-html'));
        $pdf.html($pdf.data('old-html'));
        $toggle.html($toggle.data('old-html'));
      }
    }

    function updateExportProgressModal(percent, message) {
      const safePercent = Math.max(0, Math.min(100, parseInt(percent, 10) || 0));
      $('#poskon-export-progress-bar')
        .css('width', safePercent + '%')
        .attr('aria-valuenow', safePercent);
      $('#poskon-export-progress-percent').text(safePercent + '%');
      if (message) {
        $('#poskon-export-progress-message').text(message);
      }
    }

    function openExportProgressModal(type) {
      poskonExportModalShown = false;
      pendingPoskonExportModalHide = null;
      const formatLabel = type === 'xlsx' ? 'Excel (.xlsx)' : 'PDF (.pdf)';
      $('#poskon-export-modal-title').text('Mengeksport ' + formatLabel);
      updateExportProgressModal(5, 'Menyiapkan data export...');
      $('#modal_export_progress').modal({
        backdrop: 'static',
        keyboard: false,
        show: true
      });
    }

    function closeExportProgressModal(onClosed) {
      const $modal = $('#modal_export_progress');
      const doHide = function () {
        if ($modal.hasClass('show')) {
          $modal.one('hidden.bs.modal.poskonExportClose', function () {
            if (typeof onClosed === 'function') onClosed();
          });
          $modal.modal('hide');
        } else {
          $modal.removeClass('show').attr('aria-hidden', 'true').css('display', '');
          $('.modal-backdrop').remove();
          $('body').removeClass('modal-open').css('padding-right', '');
          if (typeof onClosed === 'function') onClosed();
        }
      };

      if ($modal.hasClass('show') && !poskonExportModalShown) {
        pendingPoskonExportModalHide = doHide;
      } else {
        doHide();
      }
    }

    function exportFile(type, $btn) {
      if (isPoskonExportRunning) return;
      isPoskonExportRunning = true;

      const exportToken = 'poskon_batal_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8);
      let currentPercent = 5;
      let exportFinished = false;
      let isPollingInFlight = false;
      let pollTimer = null;

      function stopPolling() {
        if (pollTimer) {
          clearInterval(pollTimer);
          pollTimer = null;
        }
      }

      function handleExportFailure(errorMessage) {
        if (exportFinished) return;
        exportFinished = true;
        isPoskonExportRunning = false;
        stopPolling();
        setPoskonExportButtonsDisabled(false);
        closeExportProgressModal(function () {
          Swal.fire({
            icon: 'error',
            title: 'Export Gagal',
            text: errorMessage || 'Terjadi kesalahan saat memproses export data.',
            confirmButtonColor: '#2057a3'
          });
        });
      }

      setPoskonExportButtonsDisabled(true, $btn);
      openExportProgressModal(type);

      if (cfg.exportProgressUrl) {
        pollTimer = setInterval(function () {
          if (exportFinished || isPollingInFlight) return;
          isPollingInFlight = true;
          $.ajax({
            type: 'get',
            url: cfg.exportProgressUrl + '/' + encodeURIComponent(exportToken),
            dataType: 'json',
            success: function (res) {
              if (exportFinished) return;
              const progressData = res && res.data ? res.data : null;
              if (!progressData) return;

              const serverPercent = parseInt(progressData.percent, 10);
              if (!isNaN(serverPercent) && serverPercent > 0) {
                currentPercent = Math.max(currentPercent, Math.min(99, serverPercent));
              }
              updateExportProgressModal(currentPercent, progressData.message || 'Memproses data export...');
              if (progressData.done === true) {
                stopPolling();
              }
            },
            complete: function () {
              isPollingInFlight = false;
            }
          });
        }, 350);
      }

      $.ajax({
        type: 'post',
        url: (cfg.exportBaseUrl || (base_url + 'export/poskon')) + '/' + type + '/batal',
        data: {
          [csrfName]: csrfHash,
          id_proyek: getProyekId(),
          id_cluster: $('#id_cluster').val() || '',
          id_jalan: $('#id_jalan').val() || '',
          periode_booking: $('#periode_booking').val() || '',
          periode_batal: $('#periode_batal').val() || '',
          jenis_batal: $('#filter_jenis_batal').val() || '',
          status_refund: $('#filter_status_refund').val() || '',
          search: table ? (table.search() || '') : '',
          export_token: exportToken
        },
        dataType: 'json',
        success: function (data) {
          if (data && data.token) {
            csrfHash = data.token;
          }
          if (!data || data.status === false || data.status === 'error' || !data.file) {
            handleExportFailure((data && data.message) ? data.message : 'File hasil export tidak tersedia.');
            return;
          }

          exportFinished = true;
          stopPolling();
          updateExportProgressModal(100, 'Export selesai! Memulai unduhan file...');

          setTimeout(function () {
            isPoskonExportRunning = false;
            setPoskonExportButtonsDisabled(false);

            closeExportProgressModal(function () {
              const now = new Date();
              const rawDate = now.getFullYear() + '-' + (now.getMonth() + 1) + '-' + now.getDate();
              const formattedDate = formatDateStr(rawDate);
              const proyekName = (window.SIGAPP && window.SIGAPP.activeProyekName) ? window.SIGAPP.activeProyekName : 'Proyek';
              const downloadName = 'Konsumen Batal Per ' + formattedDate + ' - ' + proyekName + '.' + type;

              const $a = $('<a>');
              $a.attr('href', data.file);
              $a.attr('download', downloadName);
              $('body').append($a);
              $a[0].click();
              $a.remove();

              loadRiwayat();

              Swal.fire({
                icon: 'success',
                title: 'Export berhasil',
                text: 'File ' + (type === 'xlsx' ? 'Excel' : 'PDF') + ' siap diunduh.',
                timer: 2500,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
              });
            });
          }, 350);
        },
        error: function (xhr, statusText) {
          const json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
          if (json && json.token) {
            csrfHash = json.token;
          }
          let errMsg = 'Gagal mengekspor data.';
          if (statusText === 'abort') {
            errMsg = 'Proses export dibatalkan.';
          } else if (json) {
            errMsg = json.message || json.messages || errMsg;
          }
          handleExportFailure(errMsg);
        }
      });
    }

    $('#btn_export_excel').on('click', function (e) {
      if (!getProyekId()) {
        return Swal.fire({
          icon: 'error',
          title: 'Proyek belum dipilih',
          showConfirmButton: false
        });
      }
      e.preventDefault();
      if (isPoskonExportRunning || $(this).prop('disabled')) return;
      exportFile('xlsx', $(this));
    });

    $('#btn_export_pdf').on('click', function (e) {
      if (!getProyekId()) {
        return Swal.fire({
          icon: 'error',
          title: 'Proyek belum dipilih',
          showConfirmButton: false
        });
      }
      e.preventDefault();
      if (isPoskonExportRunning || $(this).prop('disabled')) return;
      exportFile('pdf', $(this));
    });

    function loadRiwayat() {
      const $div = $('#riwayat-here');
      if (!$div.length) return;
      $div.empty();

      $.ajax({
        type: 'post',
        url: cfg.riwayatUrl || (base_url + 'riwayat/poskon/batal'),
        data: {
          [csrfName]: csrfHash,
          id_proyek: getProyekId(),
          id_cluster: $('#id_cluster').val() || '',
          id_jalan: $('#id_jalan').val() || ''
        },
        dataType: 'json',
        beforeSend: function () {
          $div.append("<tr><td class='text-center' colspan='6'><i class='fa fa-spinner fa-spin'></i> Memuat Data</td></tr>");
        },
        success: function (res) {
          if (res && res.token) {
            csrfHash = res.token;
          }
          const rows = Array.isArray(res) ? res : (res && Array.isArray(res.data) ? res.data : []);
          $div.empty();

          if (rows.length === 0) {
            $div.append("<tr><td class='text-center text-muted' colspan='6'>Data Tidak Ditemukan</td></tr>");
            return;
          }

          let no = 1;
          $.each(rows, function (index, item) {
            const icon = item.tipe_file === 'xlsx'
              ? "Excel <i class='fa fa-file-excel text-success'></i>"
              : "PDF <i class='fa fa-file-pdf text-danger'></i>";
            const downloadHtml = item.download_url
              ? "<a href='" + escHtml(item.download_url) + "' target='_blank' rel='noopener'>Download</a>"
              : '-';
            $div.append(
              '<tr>' +
                '<td>' + (no++) + '</td>' +
                '<td>' + escHtml(item.nama_proyek || '-') + '</td>' +
                '<td>' + escHtml(formatDateTimeStr(item.export_tgl)) + '</td>' +
                '<td>' + escHtml(item.export_by || '-') + '</td>' +
                '<td>' + icon + '</td>' +
                '<td>' + downloadHtml + '</td>' +
              '</tr>'
            );
          });
        },
        error: function () {
          $div.empty();
          $div.append("<tr><td class='text-center text-muted' colspan='6'>Data Tidak Ditemukan</td></tr>");
        }
      });
    }

    $('#list_poskon-tab').on('click', function () {
      if ($.fn.DataTable && $.fn.DataTable.isDataTable('#data_tables')) {
        const dtApi = $('#data_tables').DataTable();
        dtApi.ajax.reload(function () {
          dtApi.columns.adjust();
          if (dtApi.fixedColumns) dtApi.fixedColumns().relayout();
          applyPoskonTableHeight();
        }, false);
      }
    });

    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
      const target = $(e.target).attr('href');
      if (target === '#riwayat_eksport') {
        loadRiwayat();
      } else if (target === '#list_poskon' && $.fn.DataTable && $.fn.DataTable.isDataTable('#data_tables')) {
        const dtApi = $('#data_tables').DataTable();
        dtApi.ajax.reload(function () {
          dtApi.columns.adjust();
          if (dtApi.fixedColumns) dtApi.fixedColumns().relayout();
          applyPoskonTableHeight();
        }, false);
      }
    });

    registerMobileBottomNav({
      filter: {
        onClick: function () {
          $('#modal-filter-lanjutan').modal('show');
        }
      },
      actions: [
        {
          label: 'Excel',
          icon: 'fa fa-file-excel',
          className: 'btn btn-success',
          sourceSelector: '#btn_export_excel'
        },
        {
          label: 'PDF',
          icon: 'fa fa-file-pdf',
          className: 'btn btn-danger',
          sourceSelector: '#btn_export_pdf'
        }
      ],
      showMenu: true
    });

    $('#poskon-filter .select2-selection__arrow, #modal-filter-lanjutan .select2-selection__arrow')
      .css('pointer-events', 'none');
  });
})(window, window.jQuery);

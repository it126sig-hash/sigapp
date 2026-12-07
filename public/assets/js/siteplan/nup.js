(function (window, $) {
  'use strict';

  if (!$) return;

  function getActiveProyekId() {
    if (typeof window.activeProyekId === 'function') {
      const id = Number(window.activeProyekId());
      if (id > 0) return id;
    }
    if (typeof dt_proyek !== 'undefined' && dt_proyek && Number(dt_proyek.id_proyek) > 0) {
      return Number(dt_proyek.id_proyek);
    }
    if (window.dt_proyek && Number(window.dt_proyek.id_proyek) > 0) {
      return Number(window.dt_proyek.id_proyek);
    }
    if (window.SIGAPP && Number(window.SIGAPP.activeProyekId) > 0) {
      return Number(window.SIGAPP.activeProyekId);
    }
    return 0;
  }

  function canManageMkdt() {
    const r = Number((typeof roleid !== 'undefined' ? roleid : window.roleid) || 0);
    return r === 1 || r === 4;
  }

  function canInputNup() {
    const r = Number((typeof roleid !== 'undefined' ? roleid : window.roleid) || 0);
    return [1, 3, 4, 8].includes(r);
  }

  function canCancelNup() {
    const r = Number((typeof roleid !== 'undefined' ? roleid : window.roleid) || 0);
    return [1, 3, 4].includes(r);
  }

  function escHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatRupiah(val) {
    const n = Number(String(val ?? 0).replace(/[^\d.-]/g, '')) || 0;
    if (typeof window.num_format === 'function') {
      return 'Rp ' + window.num_format(n);
    }
    return 'Rp ' + n.toLocaleString('id-ID');
  }

  function formatNumberInput(val) {
    const clean = String(val ?? '').replace(/[^\d]/g, '');
    if (!clean) return '';
    return Number(clean).toLocaleString('en-US');
  }

  function formatDateDisplay(val) {
    if (!val || val === '0000-00-00') return '-';
    if (typeof window.format_date === 'function') {
      try {
        return window.format_date(val);
      } catch (e) {}
    }
    return escHtml(val);
  }

  function formatDateTimeDisplay(val) {
    if (!val) return '-';
    if (typeof window.format_datetime === 'function') {
      try {
        return window.format_datetime(val);
      } catch (e) {}
    }
    return escHtml(val);
  }

  function resolveActiveSelection() {
    let sh = (typeof editdtt !== 'undefined' && Array.isArray(editdtt) && editdtt[0])
      ? editdtt[0]
      : ((window.editdtt && Array.isArray(window.editdtt) && window.editdtt[0]) ? window.editdtt[0] : null);

    let idKavling = 0;
    if (sh && sh.data && Number(sh.data.id_kavling || 0) > 0) {
      idKavling = Number(sh.data.id_kavling);
    } else if (sh && sh.id && String(sh.id).toLowerCase().indexOf('kav') === 0) {
      idKavling = Number(String(sh.id).replace(/^kav/i, '') || 0);
    }
    if (!idKavling) {
      const domKav = Number(
        $('#modal-isi_data_konsumen.show .id_kavling').first().val() ||
        $('#modal_divisi4.show .id_kavling').first().val() ||
        $('.id_kavling').first().val() ||
        0
      );
      if (domKav > 0) idKavling = domKav;
    }

    let idMkdt = 0;
    if (sh && sh.data && Number(sh.data.id_mkdt || 0) > 0) {
      idMkdt = Number(sh.data.id_mkdt);
    }
    if (!idMkdt) {
      const domMkdt = Number(
        ($('#modal-isi_data_konsumen').hasClass('show') && $('#idk-id_mkdt').val()) ||
        ($('#modal_divisi4').hasClass('show') && $('#id_mkdt').val()) ||
        $('#idk-id_mkdt').val() ||
        $('#id_mkdt').val() ||
        $('.id_mkdt').first().val() ||
        0
      );
      if (domMkdt > 0) idMkdt = domMkdt;
    }

    return { sh: sh, idKavling: idKavling, idMkdt: idMkdt };
  }

  function forceCloseModal(selector) {
    const $m = $(selector);
    if (!$m.length) return;
    if (typeof window.removeModalListener === 'function') {
      window.removeModalListener(selector);
    }
    $m.off('hide.bs.modal');
    $m.data('isConfirmedClose', true);
    $m.modal('hide');
  }

  const NUP = {
    pendingTransferContext: null,
    pendingSalesContext: null,
    overrideProyekId: 0,
    cachedList: [],
    requestCalonKonsumenList: [],
    selectedKavlingData: null,
    catatanHistoryState: { id: 0, page: 1, totalPages: 1 },

    init: function () {
      const self = this;

      if (window.SIGAPP_SALES_SELECT2) {
        window.SIGAPP_SALES_SELECT2.init({
          selectSelector: '#nup-sales_select',
          hiddenIdSelector: '#nup-id_sales',
          hiddenNameSelector: '#nup-sales',
          dropdownParent: $('#modal-form-nup'),
          quickAddButton: '#btn-nup-quick-add-sales',
          placeholder: 'Pilih Sales / Marketing...',
          allowClear: true,
          allowCreateTag: true
        });
      }

      $(document).on('input', '#nup-booking_fee', function () {
        if (this.readOnly) return;
        const formatted = formatNumberInput($(this).val());
        $(this).val(formatted);
      });

      $(document).on('change', '#form-nup .custom-file-input, #form-tarik-nup .custom-file-input, #pindah-kavling-file', function () {
        const fileName = this.files && this.files[0] ? this.files[0].name : 'Pilih file...';
        $(this).siblings('.custom-file-label').text(fileName);
      });

      $(document).on('change', '#batal-nup-surat_batal', function () {
        self.renderCancelNupFilePreview(this.files && this.files[0] ? this.files[0] : null);
      });

      $(document).on('click', '#btn-clear-batal-nup-file', function () {
        $('#batal-nup-surat_batal').val('');
        self.renderCancelNupFilePreview(null);
      });

      $(document).on('dragenter dragover', '#batal-nup-dropzone', function (e) {
        e.preventDefault();
        $(this).addClass('is-dragging');
      });

      $(document).on('dragleave dragend drop', '#batal-nup-dropzone', function () {
        $(this).removeClass('is-dragging');
      });

      $(document).on('change', '#filter-kavling-hargajual-nup', function () {
        const curr = Number($('#pilih-kavling-from_id_kavling').val() || 0);
        const last = Number($('#pilih-kavling-last_id_kavling').val() || 0);
        self.initKavlingSelect2(curr, last);
      });

      let searchTimer = null;
      $(document).on('input', '#modal-nup-search, #tab-nup-search', function () {
        const val = $(this).val();
        $('#modal-nup-search, #tab-nup-search').not(this).val(val);
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
          self.loadList(val);
        }, 250);
      });

      $(document).on('shown.bs.tab', 'a[data-toggle="tab"]', function (e) {
        const target = $(e.target).attr('href');
        if (target === '#list_nup') {
          self.loadList($('#tab-nup-search').val() || '');
        }
      });

      $('#modal-isi_data_konsumen').on('hidden.bs.modal', function () {
        self.pendingTransferContext = null;
        self.clearPendingTransferBanner();
      });

      if ($('#tbody-tab-daftar-nup').length || $('#badge-nup-count').length) {
        self.loadList('');
      }

      if ($('#btn-open-request-calon-konsumen').length > 0) {
        self.loadRequestCalonKonsumen();
      }

      $(document).on('input', '#modal-rck-search', function () {
        self.renderRequestCalonKonsumenRows(self.requestCalonKonsumenList, $(this).val());
      });

      $(document).on('click', '.rck-btn-tarik-nup', function () {
        const id = Number($(this).data('id') || 0);
        const row = self.findRequestCalonKonsumenById(id);
        if (!row) return;
        const $reqModal = $('#modal-request-calon-konsumen');
        if ($reqModal.hasClass('show')) {
          $reqModal.one('hidden.bs.modal', function () {
            self.openFormFromCalonKonsumen(row);
          });
          forceCloseModal('#modal-request-calon-konsumen');
        } else {
          self.openFormFromCalonKonsumen(row);
        }
      });

      $(document).on('click', '.rck-btn-tarik-konsumen', function () {
        if (!canManageMkdt()) {
          return Swal.fire('Akses Ditolak', 'Penarikan calon konsumen hanya dapat dilakukan oleh MKDT atau Administrator.', 'warning');
        }
        const id = Number($(this).data('id') || 0);
        const row = self.findRequestCalonKonsumenById(id);
        if (!row) return;
        const $reqModal = $('#modal-request-calon-konsumen');
        if ($reqModal.hasClass('show')) {
          $reqModal.one('hidden.bs.modal', function () {
            self.openTarikCalonKonsumenKavlingModal(row);
          });
          forceCloseModal('#modal-request-calon-konsumen');
        } else {
          self.openTarikCalonKonsumenKavlingModal(row);
        }
      });

      $(document).on('click', '.rck-btn-tolak', function () {
        const id = Number($(this).data('id') || 0);
        const row = self.findRequestCalonKonsumenById(id);
        if (row) {
          self.rejectRequestCalonKonsumen(row);
        }
      });

      $(document).on('click', '.rck-btn-catatan-history', function () {
        const id = Number($(this).data('id') || 0);
        if (id > 0) {
          self.openCatatanHistoryModal(id, 1);
        }
      });

      $(document).on('click', '#rck-history-prev', function () {
        if (self.catatanHistoryState.id > 0 && self.catatanHistoryState.page > 1) {
          self.loadCatatanHistoryPage(self.catatanHistoryState.id, self.catatanHistoryState.page - 1);
        }
      });

      $(document).on('click', '#rck-history-next', function () {
        if (self.catatanHistoryState.id > 0 && self.catatanHistoryState.page < self.catatanHistoryState.totalPages) {
          self.loadCatatanHistoryPage(self.catatanHistoryState.id, self.catatanHistoryState.page + 1);
        }
      });

      self.handleTarikCalonKonsumenFromUrl();
    },

    reloadAll: function () {
      const q = $('#modal-nup-search').val() || $('#tab-nup-search').val() || '';
      this.loadList(q);
      if ($('#btn-open-request-calon-konsumen').length > 0) {
        this.loadRequestCalonKonsumen();
      }
      if ($.fn.DataTable && $.fn.DataTable.isDataTable('#data_tables')) {
        try {
          $('#data_tables').DataTable().ajax.reload(null, false);
        } catch (e) {}
      }
      if (typeof window.load_kavling === 'function') {
        try {
          window.load_kavling();
        } catch (e) {}
      }
    },

    openListModal: function () {
      $('#modal-daftar-nup').modal({ backdrop: 'static', keyboard: false }).modal('show');
      this.loadList($('#modal-nup-search').val() || '');
    },

    loadTabNupList: function () {
      this.loadList($('#tab-nup-search').val() || '');
    },

    loadList: function (searchQuery) {
      const self = this;
      const idProyek = getActiveProyekId();
      if (!idProyek) return;

      const $tbModal = $('#tbody-modal-daftar-nup');
      const $tbTab = $('#tbody-tab-daftar-nup');

      const loadingRow = '<tr><td colspan="8" class="text-center py-2"><i class="fa fa-spinner fa-spin mr-50"></i> Memuat daftar NUP...</td></tr>';
      if ($tbModal.length) $tbModal.html(loadingRow);
      if ($tbTab.length) $tbTab.html(loadingRow);

      $.ajax({
        url: base_url + 'api/nup/list',
        type: 'POST',
        dataType: 'json',
        data: {
          [csrfName]: csrfHash,
          id_proyek: idProyek,
          search: searchQuery || ''
        },
        success: function (res) {
          if (res && res.token) csrfHash = res.token;
          const rows = (res && Array.isArray(res.data)) ? res.data : [];
          self.cachedList = rows;

          $('#badge-nup-count, .badge-nup-count').text(rows.length);

          const html = self.renderListRows(rows);
          if ($tbModal.length) $tbModal.html(html);
          if ($tbTab.length) $tbTab.html(html);
        },
        error: function () {
          const errRow = '<tr><td colspan="8" class="text-center text-danger py-2">Gagal memuat data NUP.</td></tr>';
          if ($tbModal.length) $tbModal.html(errRow);
          if ($tbTab.length) $tbTab.html(errRow);
        }
      });
    },

    renderListRows: function (rows) {
      if (!rows || rows.length === 0) {
        return '<tr><td colspan="8" class="text-center text-muted py-2">Belum ada konsumen dengan status NUP pada proyek ini.</td></tr>';
      }

      const isMkdt = canManageMkdt();
      const canEdit = canInputNup();
      const canCancel = canCancelNup();

      return rows.map(function (r, idx) {
        const isTarikan = String(r.nup_source || '').toUpperCase() === 'TARIKAN';
        const sourceBadge = isTarikan
          ? '<span class="badge badge-light-warning nup-badge-source"><i class="fas fa-undo-alt mr-25"></i> Tarikan Kavling</span>'
          : '<span class="badge badge-light-primary nup-badge-source"><i class="fas fa-star mr-25"></i> NUP Baru</span>';

        const eksKavlingInfo = (isTarikan && r.last_kavling_label)
          ? '<div class="small text-muted">Eks: <strong>' + escHtml(r.last_kavling_label) + '</strong></div>'
          : '';

        const files = [];
        if (r.file_ktp_url) {
          files.push('<a href="' + escHtml(r.file_ktp_url) + '" target="_blank" class="badge badge-light-info mr-25 mb-25"><i class="fa fa-id-card"></i> KTP</a>');
        }
        if (r.file_npwp_url) {
          files.push('<a href="' + escHtml(r.file_npwp_url) + '" target="_blank" class="badge badge-light-info mr-25 mb-25"><i class="fa fa-file-alt"></i> NPWP</a>');
        }
        if (r.file_nup_url) {
          files.push('<a href="' + escHtml(r.file_nup_url) + '" target="_blank" class="badge badge-light-primary mr-25 mb-25"><i class="fa fa-paperclip"></i> Bukti NUP</a>');
        }

        const actions = [];
        if (isMkdt) {
          actions.push(
            '<button type="button" class="btn btn-success btn-sm btn-block" onclick="window.SIGAPP_NUP.openActivateNupModal(' + Number(r.id_mkdt) + ')" title="Pilih Kavling & Aktifkan menjadi Konsumen Aktif">' +
              '<i class="fas fa-check-circle mr-25"></i> Pilih Kavling' +
            '</button>'
          );
        }
        if (canEdit) {
          actions.push(
            '<button type="button" class="btn btn-outline-primary btn-sm btn-block" onclick="window.SIGAPP_NUP.openFormModal(' + Number(r.id_mkdt) + ')" title="Edit Data NUP">' +
              '<i class="fas fa-edit mr-25"></i> Edit' +
            '</button>'
          );
        }
        if (canCancel) {
          actions.push(
            '<button type="button" class="btn btn-outline-danger btn-sm btn-block nup-btn-batal" data-id-mkdt="' + Number(r.id_mkdt) + '" onclick="window.SIGAPP_NUP.openCancelNupModal(' + Number(r.id_mkdt) + ')" title="Batalkan NUP">' +
              '<i class="fas fa-ban mr-25"></i> Batal NUP' +
            '</button>'
          );
        }

        const contactHtml = (window.SIGAPP_PHONE && typeof window.SIGAPP_PHONE.renderContactActions === 'function')
          ? window.SIGAPP_PHONE.renderContactActions(r.hp_konsumen, { emptyText: 'HP: -' })
          : (r.hp_konsumen ? escHtml(r.hp_konsumen) : '<span class="text-muted small">HP: -</span>');

        const salesHtml = r.sales
          ? '<div class="small text-primary font-weight-bold mt-25"><i class="fas fa-user-tie mr-25"></i>Sales: ' + escHtml(r.sales) + '</div>'
          : '';
        const salesKetHtml = r.keterangan_sales
          ? '<div class="small text-muted">Ket: ' + escHtml(r.keterangan_sales) + '</div>'
          : '';

        const noNupDisplay = escHtml(r.no_nup || '-');
        const noNupBadge = r.no_nup
          ? '<span class="badge badge-light-primary font-weight-bold">' + noNupDisplay + '</span>'
          : '<span class="text-muted small">-</span>';

        return (
          '<tr>' +
            '<td class="text-center">' + (idx + 1) + '</td>' +
            '<td class="text-center">' + noNupBadge + '</td>' +
            '<td>' + (actions.length ? ('<div class="nup-action-stack">' + actions.join('') + '</div>') : '-') + '</td>' +
            '<td>' +
              '<div>' + formatDateDisplay(r.booking_tgl) + '</div>' +
              '<div class="small text-muted">Oleh: ' + escHtml(r.diinput_oleh || '-') + '</div>' +
              salesHtml +
              salesKetHtml +
            '</td>' +
            '<td>' +
              '<div class="d-flex align-items-center flex-wrap mb-25" style="gap:.35rem;">' +
                '<span class="font-weight-bold">' + escHtml(r.nama_konsumen || '-') + '</span>' +
                sourceBadge +
              '</div>' +
              '<div class="mt-25 mb-25">' + contactHtml + '</div>' +
              eksKavlingInfo +
              (r.nik ? '<div class="small text-muted">NIK: ' + escHtml(r.nik) + '</div>' : '') +
              (r.npwp ? '<div class="small text-muted">NPWP: ' + escHtml(r.npwp) + '</div>' : '') +
            '</td>' +
            '<td><div class="font-weight-bold text-success">' + formatRupiah(r.total_sudah_bayar) + '</div>' +
              (Number(r.total_angsuran_masuk) > 0 ? '<div class="small text-muted">Termasuk angsuran: ' + formatRupiah(r.total_angsuran_masuk) + '</div>' : '') +
            '</td>' +
            '<td class="nup-catatan-cell">' + escHtml(r.catatan_nup || '-') + '</td>' +
            '<td>' + (files.length ? files.join(' ') : '<span class="text-muted small">-</span>') + '</td>' +
          '</tr>'
        );
      }).join('');
    },

    resetForm: function () {
      const form = document.getElementById('form-nup');
      if (form) form.reset();

      $('#nup-id_mkdt').val('');
      $('#nup-id_konsumen').val('');
      $('#nup-id_calon_konsumen').val('');
      $('#nup-no_nup').val('');
      $('#nup-id_proyek').val(getActiveProyekId());
      $('#nup-id_sales').val('');
      $('#nup-sales').val('');
      $('#nup-keterangan_sales').val('');
      if (window.SIGAPP_SALES_SELECT2) {
        window.SIGAPP_SALES_SELECT2.setValue('#nup-sales_select', '', '');
      }
      $('#nup-booking_tgl').val(new Date().toISOString().slice(0, 10)).prop('readonly', false).removeClass('bg-light');
      $('#nup-booking_fee').val('').prop('readonly', false).removeClass('bg-light');
      $('#nup-booking-lock-hint').hide().text('');
      $('#nup-preview-file_ktp, #nup-preview-file_npwp, #nup-preview-file_data_diri, #nup-preview-file_nup').empty();
      $('#form-nup .custom-file-label').text('Pilih file...');
      $('#nup-form-history-card').hide();
      $('#nup-form-history-tbody').empty();
    },

    openFormModal: function (idMkdt) {
      const self = this;
      self.resetForm();

      if (!idMkdt) {
        $('#modal-form-nup-title').text('Input Konsumen NUP Baru');
        $('#modal-form-nup').modal({ backdrop: 'static', keyboard: false }).modal('show');
        return;
      }

      $('#modal-form-nup-title').text('Edit / Detail Konsumen NUP');
      $.ajax({
        url: base_url + 'api/nup/detail',
        type: 'POST',
        dataType: 'json',
        data: {
          [csrfName]: csrfHash,
          id_mkdt: idMkdt
        },
        success: function (res) {
          if (res && res.token) csrfHash = res.token;
          if (!res || !res.success || !res.data) {
            return Swal.fire('Gagal', (res && res.messages) || 'Data NUP tidak ditemukan.', 'error');
          }

          const d = res.data;
          $('#nup-id_mkdt').val(d.id_mkdt || '');
          $('#nup-no_nup').val(d.no_nup || '');
          $('#nup-id_konsumen').val(d.id_konsumen || '');
          $('#nup-id_proyek').val(d.id_proyek || getActiveProyekId());
          $('#nup-booking_tgl').val(d.booking_tgl || '');
          $('#nup-booking_fee').val(formatNumberInput(Math.round(Number(d.booking_fee || 0))));
          $('#nup-catatan_nup').val(d.catatan_nup || d.keterangan || '');

          const locked = d.booking_state && d.booking_state.is_verified;
          $('#nup-booking_tgl, #nup-booking_fee').prop('readonly', Boolean(locked)).toggleClass('bg-light', Boolean(locked));
          if (locked) {
            $('#nup-booking-lock-hint').text('Booking fee sudah diverifikasi Keuangan dan terkunci.').show();
          }

          $('#nup-nama_konsumen').val(d.nama_konsumen || '');
          $('#nup-nik_konsumen').val(d.nik || '');
          $('#nup-npwp_konsumen').val(d.npwp || '');
          $('#nup-hp_konsumen').val(d.hp_konsumen || '');
          $('#nup-email_konsumen').val(d.email_konsumen || '');
          $('#nup-id_sales').val(Number(d.id_sales || 0) > 0 ? d.id_sales : '');
          $('#nup-sales').val(d.sales || '');
          $('#nup-keterangan_sales').val(d.keterangan_sales || '');
          if (window.SIGAPP_SALES_SELECT2) {
            window.SIGAPP_SALES_SELECT2.setValue('#nup-sales_select', d.id_sales || '', d.sales || '');
          }
          $('#nup-alamat_konsumen').val(d.alamat_konsumen || '');
          $('#nup-alamat_surat').val(d.alamat_surat || '');
          $('#nup-pekerjaan').val(d.pekerjaan || 'Pegawai');
          $('#nup-nama_instansi').val(d.nama_instansi || '');
          $('#nup-bidang_pekerjaan').val(d.bidang_pekerjaan || '');
          $('#nup-lama_bekerja').val(d.lama_bekerja || '');
          $('#nup-tel_instansi').val(d.tel_instansi || '');
          $('#nup-email_instansi').val(d.email_instansi || '');
          $('#nup-alamat_instansi').val(d.alamat_instansi || '');
          $('#nup-status_pernikahan').val(d.status_pernikahan || 'Belum Menikah');
          $('#nup-nama_pasangan').val(d.nama_pasangan || '');
          $('#nup-nik_pasangan').val(d.nik_pasangan || '');
          $('#nup-hp_pasangan').val(d.hp_pasangan || '');
          $('#nup-status_pekerjaan_pasangan').val(d.status_pekerjaan_pasangan || 'Tidak Bekerja');
          $('#nup-instansi_pasangan').val(d.instansi_pasangan || '');
          $('#nup-no_spptb').val(d.no_spptb || '');

          if (d.file_ktp_url) {
            $('#nup-preview-file_ktp').html('<a href="' + escHtml(d.file_ktp_url) + '" target="_blank" class="btn btn-outline-info btn-sm"><i class="fa fa-eye"></i> Lihat File KTP Tersimpan</a>');
          }
          if (d.file_npwp_url) {
            $('#nup-preview-file_npwp').html('<a href="' + escHtml(d.file_npwp_url) + '" target="_blank" class="btn btn-outline-info btn-sm"><i class="fa fa-eye"></i> Lihat File NPWP Tersimpan</a>');
          }
          if (d.file_data_diri_url) {
            $('#nup-preview-file_data_diri').html('<a href="' + escHtml(d.file_data_diri_url) + '" target="_blank" class="btn btn-outline-info btn-sm"><i class="fa fa-eye"></i> Lihat File Data Diri Tersimpan</a>');
          }
          if (d.file_nup_url) {
            $('#nup-preview-file_nup').html('<a href="' + escHtml(d.file_nup_url) + '" target="_blank" class="btn btn-outline-primary btn-sm"><i class="fa fa-eye"></i> Lihat Lampiran NUP Tersimpan</a>');
          }

          if (Array.isArray(d.kavling_history) && d.kavling_history.length > 0) {
            $('#nup-form-history-card').show();
            $('#nup-form-history-tbody').html(
              d.kavling_history.map(function (h, i) {
                const fileLink = h.file_lampiran_url
                  ? '<div class="mt-25"><a href="' + escHtml(h.file_lampiran_url) + '" target="_blank" class="badge badge-light-primary"><i class="fa fa-paperclip"></i> Lihat Lampiran</a></div>'
                  : '';
                return (
                  '<tr>' +
                    '<td>' + (i + 1) + '</td>' +
                    '<td><span class="badge badge-light-info">' + escHtml(h.action_label || h.action_type) + '</span></td>' +
                    '<td>' + escHtml(h.from_kavling_label || '-') + '</td>' +
                    '<td>' + escHtml(h.to_kavling_label || '-') + '</td>' +
                    '<td>' + formatRupiah(h.nominal_sudah_bayar_snapshot || 0) + '</td>' +
                    '<td>' + escHtml(h.catatan || '-') + fileLink + '</td>' +
                    '<td>' + escHtml(h.actor_name || '-') + '<div class="small text-muted">' + formatDateTimeDisplay(h.created_at) + '</div></td>' +
                  '</tr>'
                );
              }).join('')
            );
          }

          $('#modal-form-nup').modal({ backdrop: 'static', keyboard: false }).modal('show');
        },
        error: function () {
          Swal.fire('Error', 'Gagal mengambil detail konsumen NUP.', 'error');
        }
      });
    },

    submitForm: function () {
      const self = this;
      const formEl = document.getElementById('form-nup');
      if (!formEl) return;

      const noNup = $.trim($('#nup-no_nup').val());
      const nama = $.trim($('#nup-nama_konsumen').val());
      const tgl = $.trim($('#nup-booking_tgl').val());
      const fee = Number(String($('#nup-booking_fee').val() || '').replace(/[^\d.-]/g, '')) || 0;
      const catatan = $.trim($('#nup-catatan_nup').val());

      if (!noNup) {
        return Swal.fire('Validasi', 'Nomor Urut Pemesanan (No NUP) wajib diisi manual.', 'warning');
      }
      if (!nama) {
        return Swal.fire('Validasi', 'Nama konsumen wajib diisi.', 'warning');
      }
      if (!tgl) {
        return Swal.fire('Validasi', 'Tanggal booking wajib diisi.', 'warning');
      }
      if (fee <= 0) {
        return Swal.fire('Validasi', 'Nominal Booking Fee wajib diisi lebih dari Rp 0.', 'warning');
      }
      if (!catatan) {
        return Swal.fire('Validasi', 'Catatan NUP wajib diisi.', 'warning');
      }

      $('#nup-id_proyek').val(getActiveProyekId());

      const fd = new FormData(formEl);
      fd.append(csrfName, csrfHash);

      const $btn = $('#btn-submit-form-nup');
      const oldHtml = $btn.html();
      $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-50"></i> Menyimpan...');

      $.ajax({
        url: base_url + 'api/nup/save',
        type: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function (res) {
          if (res && res.token) csrfHash = res.token;
          $btn.prop('disabled', false).html(oldHtml);

          if (!res || !res.success) {
            return Swal.fire('Gagal', (res && res.messages) || 'Gagal menyimpan data NUP.', 'error');
          }

          window.SIGAPP_TARIK_CALON_KONSUMEN = null;
          $('#nup-id_calon_konsumen').val('');
          $('#modal-form-nup').modal('hide');
          Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: res.messages || 'Data NUP berhasil disimpan.',
            timer: 1800,
            showConfirmButton: false
          });
          self.reloadAll();
        },
        error: function (xhr) {
          $btn.prop('disabled', false).html(oldHtml);
          const json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
          if (json && json.token) csrfHash = json.token;
          Swal.fire('Gagal', (json && json.messages) || 'Terjadi kesalahan saat menyimpan data NUP.', 'error');
        }
      });
    },

    renderCancelNupFilePreview: function (file) {
      const $preview = $('#batal-nup-surat-preview');
      if (!$preview.length) return;
      if (!file) {
        $preview.empty();
        return;
      }

      const sizeKb = Math.max(1, Math.round((Number(file.size || 0)) / 1024));
      const isImage = /^image\//i.test(file.type || '') || /\.(jpe?g|png)$/i.test(file.name || '');
      let thumbHtml = '<i class="fas fa-file-pdf text-danger mr-50"></i>';
      if (isImage && typeof window.URL !== 'undefined' && typeof window.URL.createObjectURL === 'function') {
        const objUrl = window.URL.createObjectURL(file);
        thumbHtml = '<img src="' + escHtml(objUrl) + '" alt="Pratinjau surat batal" class="mr-50 rounded" style="width:32px;height:32px;object-fit:cover;">';
      }

      $preview.html(
        '<div class="nup-file-preview-item">' +
          '<div class="d-flex align-items-center" style="min-width:0;">' +
            thumbHtml +
            '<span class="text-truncate font-weight-bold">' + escHtml(file.name) + '</span>' +
            '<small class="text-muted ml-50 text-nowrap">(' + sizeKb + ' KB)</small>' +
          '</div>' +
          '<button type="button" class="btn btn-outline-danger btn-sm py-25 px-50" id="btn-clear-batal-nup-file" title="Hapus file">' +
            '<i class="fas fa-times"></i>' +
          '</button>' +
        '</div>'
      );
    },

    openCancelNupModal: function (idMkdt) {
      const self = this;
      if (!canCancelNup()) {
        return Swal.fire('Akses Ditolak', 'Pembatalan NUP hanya dapat dilakukan oleh MKDT, Keuangan, atau Administrator.', 'warning');
      }

      const targetId = Number(idMkdt || 0);
      if (!targetId) {
        return Swal.fire('Perhatian', 'Data NUP tidak ditemukan.', 'warning');
      }

      const cached = (self.cachedList || []).find(function (item) {
        return Number(item.id_mkdt) === targetId;
      }) || null;

      const formEl = document.getElementById('form-batal-nup');
      if (formEl) formEl.reset();

      $('#batal-nup-id_mkdt').val(targetId);
      $('#batal-nup-keterangan_batal').val('');
      $('#batal-nup-perlu_refund_0').prop('checked', true);
      $('#batal-nup-surat_batal').val('');
      self.renderCancelNupFilePreview(null);

      $('#batal-nup-info-no_nup').text((cached && cached.no_nup) ? cached.no_nup : '-');
      $('#batal-nup-info-konsumen').text((cached && cached.nama_konsumen) ? cached.nama_konsumen : 'Memuat...');
      $('#batal-nup-info-bayar').text(cached ? formatRupiah(cached.total_sudah_bayar || cached.booking_fee || 0) : 'Memuat...');

      $('#modal-batal-nup').modal({ backdrop: 'static', keyboard: false }).modal('show');

      if (!cached) {
        $.ajax({
          url: base_url + 'api/nup/detail',
          type: 'POST',
          dataType: 'json',
          data: {
            [csrfName]: csrfHash,
            id_mkdt: targetId
          },
          success: function (res) {
            if (res && res.token) csrfHash = res.token;
            if (res && res.data) {
              $('#batal-nup-info-no_nup').text(res.data.no_nup || '-');
              $('#batal-nup-info-konsumen').text(res.data.nama_konsumen || '-');
              $('#batal-nup-info-bayar').text(formatRupiah(res.data.total_sudah_bayar || res.data.booking_fee || 0));
            }
          }
        });
      }
    },

    submitCancelNup: function () {
      const self = this;
      if (!canCancelNup()) {
        return Swal.fire('Akses Ditolak', 'Pembatalan NUP hanya dapat dilakukan oleh MKDT, Keuangan, atau Administrator.', 'warning');
      }

      const idMkdt = Number($('#batal-nup-id_mkdt').val() || 0);
      const keterangan = $.trim($('#batal-nup-keterangan_batal').val());
      const noNupText = $.trim($('#batal-nup-info-no_nup').text()) || '-';
      const namaText = $.trim($('#batal-nup-info-konsumen').text()) || '-';

      if (!idMkdt) {
        return Swal.fire('Validasi', 'ID transaksi NUP tidak valid.', 'warning');
      }
      if (!keterangan) {
        $('#batal-nup-keterangan_batal').focus();
        return Swal.fire('Validasi', 'Keterangan / alasan batal wajib diisi.', 'warning');
      }

      Swal.fire({
        title: 'Batalkan NUP Ini?',
        html: 'NUP <strong>' + escHtml(noNupText) + '</strong> atas nama <strong>' + escHtml(namaText) + '</strong> akan dibatalkan dan dipindahkan ke daftar <strong>Posisi Konsumen Batal</strong>.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Ya, Batalkan NUP',
        cancelButtonText: 'Batal'
      }).then(function (confirmRes) {
        if (!confirmRes.isConfirmed && !confirmRes.value) return;

        const formEl = document.getElementById('form-batal-nup');
        const fd = new FormData(formEl);
        fd.append(csrfName, csrfHash);

        const $btn = $('#btn-submit-batal-nup');
        const oldHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-50"></i> Memproses...');

        $.ajax({
          url: base_url + 'api/nup/cancel',
          type: 'POST',
          data: fd,
          processData: false,
          contentType: false,
          dataType: 'json',
          success: function (res) {
            if (res && res.token) csrfHash = res.token;
            $btn.prop('disabled', false).html(oldHtml);

            if (!res || !res.success) {
              return Swal.fire('Gagal', (res && res.messages) || 'Gagal membatalkan NUP.', 'error');
            }

            forceCloseModal('#modal-batal-nup');

            Swal.fire({
              icon: 'success',
              title: 'NUP Dibatalkan',
              text: res.messages || 'Pembatalan NUP berhasil disimpan.',
              timer: 1800,
              showConfirmButton: false
            });

            self.reloadAll();
          },
          error: function (xhr) {
            $btn.prop('disabled', false).html(oldHtml);
            const json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
            if (json && json.token) csrfHash = json.token;
            let errMsg = (json && json.messages) || 'Terjadi kesalahan saat membatalkan NUP.';
            if (json && json.errors && typeof json.errors === 'object') {
              const firstErr = Object.values(json.errors)[0];
              if (firstErr) errMsg = String(firstErr);
            }
            Swal.fire('Gagal', errMsg, 'error');
          }
        });
      });
    },

    openPullToNupModal: function () {
      const sel = resolveActiveSelection();
      const idKavling = sel.idKavling;
      const idMkdt = sel.idMkdt;
      const sh = sel.sh;

      if (!idKavling || !idMkdt) {
        return Swal.fire('Perhatian', 'Kavling ini belum memiliki transaksi konsumen aktif untuk ditarik ke NUP.', 'warning');
      }

      $('#tarik-nup-id_mkdt').val(idMkdt);
      $('#tarik-nup-id_kavling').val(idKavling);
      $('#tarik-nup-no_nup').val('');
      $('#tarik-nup-catatan').val('');
      $('#tarik-nup-file').val('');
      $('#form-tarik-nup .custom-file-label').text('Pilih file pendukung...');

      const kavLabel = (sh && sh.data && (sh.data.nama_jalan || sh.data.no_kavling))
        ? $.trim((sh.data.nama_jalan || '') + ' No. ' + (sh.data.no_kavling || '-'))
        : ('Kavling #' + idKavling);
      $('#tarik-nup-info-kavling').text(kavLabel);
      $('#tarik-nup-info-konsumen').text($('#idk-nama_konsumen').val() || $('#st-mkdt-nama_konsumen').text() || 'Memuat...');
      $('#tarik-nup-info-bayar').text('Memuat...');

      $.ajax({
        url: base_url + 'api/nup/detail',
        type: 'POST',
        dataType: 'json',
        data: {
          [csrfName]: csrfHash,
          id_mkdt: idMkdt
        },
        success: function (res) {
          if (res && res.token) csrfHash = res.token;
          if (res && res.data) {
            $('#tarik-nup-info-konsumen').text(res.data.nama_konsumen || '-');
            $('#tarik-nup-info-bayar').text(formatRupiah(res.data.total_sudah_bayar || res.data.booking_fee || 0));
            if (res.data.no_nup) {
              $('#tarik-nup-no_nup').val(res.data.no_nup);
            }
          }
        }
      });

      $('#modal-tarik-nup').modal({ backdrop: 'static', keyboard: false }).modal('show');
    },

    submitPullToNup: function () {
      const self = this;
      const idMkdt = Number($('#tarik-nup-id_mkdt').val() || 0);
      const idKavling = Number($('#tarik-nup-id_kavling').val() || 0);
      const noNup = $.trim($('#tarik-nup-no_nup').val());
      const catatan = $.trim($('#tarik-nup-catatan').val());

      if (!noNup) {
        return Swal.fire('Validasi', 'Nomor Urut Pemesanan (No NUP) wajib diisi manual.', 'warning');
      }
      if (!catatan) {
        return Swal.fire('Validasi', 'Catatan / alasan penarikan konsumen ke NUP wajib diisi.', 'warning');
      }

      Swal.fire({
        title: 'Tarik Konsumen ke NUP?',
        html: 'Status kavling akan menjadi <strong>Kosong</strong> di Siteplan, dan konsumen beserta seluruh pembayaran yang sudah masuk akan tersimpan di <strong>Daftar NUP</strong>.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Tarik ke NUP',
        cancelButtonText: 'Batal'
      }).then(function (confirmRes) {
        if (!confirmRes.isConfirmed && !confirmRes.value) return;

        const formEl = document.getElementById('form-tarik-nup');
        const fd = new FormData(formEl);
        fd.append(csrfName, csrfHash);

        const $btn = $('#btn-submit-tarik-nup');
        const oldHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-50"></i> Memproses...');

        $.ajax({
          url: base_url + 'api/nup/pull',
          type: 'POST',
          data: fd,
          processData: false,
          contentType: false,
          dataType: 'json',
          success: function (res) {
            if (res && res.token) csrfHash = res.token;
            $btn.prop('disabled', false).html(oldHtml);

            if (!res || !res.success) {
              return Swal.fire('Gagal', (res && res.messages) || 'Gagal menarik konsumen ke NUP.', 'error');
            }

            forceCloseModal('#modal-tarik-nup');
            forceCloseModal('#modal-isi_data_konsumen');
            forceCloseModal('#modal_divisi4');

            Swal.fire({
              icon: 'success',
              title: 'Berhasil Ditarik ke NUP',
              text: res.messages || 'Konsumen telah dipindahkan ke daftar NUP dan kavling telah dikosongkan.',
              timer: 2200,
              showConfirmButton: false
            });

            self.reloadAll();
          },
          error: function (xhr) {
            $btn.prop('disabled', false).html(oldHtml);
            const json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
            if (json && json.token) csrfHash = json.token;
            Swal.fire('Gagal', (json && json.messages) || 'Terjadi kesalahan saat menarik konsumen ke NUP.', 'error');
          }
        });
      });
    },

    formatKavlingLtInfo: function (item) {
      if (!item) return { hasLt: false, ltDisplay: '', isKt: false };
      const primaryLt = Number(item.luas_tanah);
      const fallbackLt = Number(item.lt);
      const effectiveLt = Number.isFinite(primaryLt) && primaryLt > 0
        ? primaryLt
        : (Number.isFinite(fallbackLt) && fallbackLt > 0 ? fallbackLt : 0);
      if (effectiveLt <= 0) {
        return { hasLt: false, ltDisplay: '', isKt: false };
      }
      const ltDisplay = Number.isInteger(effectiveLt)
        ? String(effectiveLt)
        : String(Number(effectiveLt.toFixed(2)));
      const isKt = String(item.status_tanah || '').trim().toLowerCase() === 'kelebihan tanah';
      return {
        hasLt: true,
        ltDisplay: ltDisplay,
        isKt: isKt
      };
    },

    initKavlingSelect2: function (currentIdKavling, lastIdKavling, overrideIdProyek) {
      const self = this;
      if (overrideIdProyek !== undefined) {
        self.overrideProyekId = Number(overrideIdProyek || 0);
      }
      const $sel = $('#select-target-kavling-nup');
      if ($sel.hasClass('select2-hidden-accessible')) {
        $sel.select2('destroy');
      }
      $sel.empty().val(null);
      self.selectedKavlingData = null;

      $sel.select2({
        dropdownParent: $('#modal-pilih-kavling-nup'),
        placeholder: 'Ketik Nama Jalan / Blok atau Nomor Kavling...',
        allowClear: true,
        width: '100%',
        ajax: {
          url: base_url + 'api/nup/kavling-options',
          type: 'POST',
          dataType: 'json',
          delay: 200,
          data: function (params) {
            return {
              [csrfName]: csrfHash,
              id_proyek: self.overrideProyekId > 0 ? self.overrideProyekId : getActiveProyekId(),
              search: params.term || '',
              current_id_kavling: currentIdKavling || 0,
              last_id_kavling: lastIdKavling || 0,
              filter_hargajual: $('#filter-kavling-hargajual-nup').val() || 'sudah'
            };
          },
          processResults: function (res) {
            if (res && res.token) csrfHash = res.token;
            const list = (res && Array.isArray(res.data)) ? res.data : [];
            return {
              results: list.map(function (item) {
                const label = $.trim((item.nama_jalan || '') + ' No. ' + (item.no_kavling || '-'));
                return $.extend({}, item, {
                  id: item.id_kavling,
                  text: label,
                  disabled: Boolean(item.is_occupied)
                });
              })
            };
          },
          cache: false
        },
        templateResult: function (item) {
          if (item.loading) return item.text;
          const label = escHtml($.trim((item.nama_jalan || '') + ' No. ' + (item.no_kavling || '-')));
          const tipe = item.tipe_rumah ? ' (' + escHtml(item.tipe_rumah) + ')' : '';
          const ltInfo = self.formatKavlingLtInfo(item);
          const ltBadge = ltInfo.hasLt
            ? ' <span class="badge badge-light-secondary ml-50" title="' +
              (ltInfo.isKt ? 'Luas Tanah Efektif (Kelebihan Tanah)' : 'Luas Tanah Standar') +
              '">LT ' + escHtml(ltInfo.ltDisplay) + ' m²' + (ltInfo.isKt ? ' · KT' : '') + '</span>'
            : '';

          if (item.is_current) {
            return $(
              '<div class="nup-kavling-opt-occupied">' +
                '<i class="fas fa-ban mr-50"></i>' + label + tipe + ltBadge +
                ' <span class="badge badge-danger ml-50">Kavling Saat Ini</span>' +
              '</div>'
            );
          }

          if (item.is_occupied) {
            const occInfo = item.active_konsumen
              ? 'Terisi: ' + escHtml(item.active_konsumen) + (item.status_mkdt ? ' [' + escHtml(item.status_mkdt) + ']' : '')
              : 'Sudah Terisi Konsumen Aktif';
            return $(
              '<div class="nup-kavling-opt-occupied">' +
                '<i class="fas fa-lock mr-50"></i>' + label + tipe + ltBadge +
                ' <span class="badge badge-light-danger ml-50">' + occInfo + '</span>' +
              '</div>'
            );
          }

          const priceBadge = item.has_hargajual
            ? ' <span class="badge badge-light-info ml-50" title="Harga Jual Tersedia">' + formatRupiah(item.nominal_hargajual || 0) + '</span>'
            : ' <span class="badge badge-light-secondary ml-50" title="Belum diset harga jual">Belum Ada Harga Jual</span>';

          const lastBadge = item.is_last_kavling
            ? ' <span class="badge badge-light-warning ml-50"><i class="fa fa-history"></i> Kavling Sebelumnya (Tersedia)</span>'
            : ' <span class="badge badge-light-success ml-50">Kosong / Tersedia</span>';

          return $(
            '<div class="nup-kavling-opt-available">' +
              '<i class="fas fa-check-circle text-success mr-50"></i>' + label + tipe + ltBadge + lastBadge + priceBadge +
            '</div>'
          );
        },
        templateSelection: function (item) {
          if (!item || !item.id) return item.text || '';
          const label = $.trim((item.nama_jalan || '') + ' No. ' + (item.no_kavling || '-'));
          const tipe = item.tipe_rumah ? ' (' + item.tipe_rumah + ')' : '';
          const ltInfo = self.formatKavlingLtInfo(item);
          const ltText = ltInfo.hasLt
            ? ' · LT ' + ltInfo.ltDisplay + ' m²' + (ltInfo.isKt ? ' (Kelebihan Tanah)' : '')
            : '';
          const price = item.has_hargajual ? ' [' + formatRupiah(item.nominal_hargajual || 0) + ']' : (item.nominal_hargajual ? '' : ' [Belum Ada Harga Jual]');
          return label + tipe + ltText + price;
        }
      });

      $sel.off('select2:select').on('select2:select', function (e) {
        self.selectedKavlingData = e.params.data || null;
      });
      $sel.off('select2:clear').on('select2:clear', function () {
        self.selectedKavlingData = null;
      });
    },

    openActivateNupModal: function (idMkdt) {
      const self = this;
      if (!canManageMkdt()) {
        return Swal.fire('Akses Ditolak', 'Aktivasi NUP ke kavling hanya dapat dilakukan oleh MKDT atau Administrator.', 'warning');
      }

      self.overrideProyekId = 0;
      self.pendingSalesContext = null;
      $('#group-pindah-kavling-surat').show();
      $('#pilih-kavling-mode').val('AKTIFKAN_NUP');
      $('#pilih-kavling-id_mkdt').val(idMkdt);
      $('#pilih-kavling-from_id_kavling').val('');
      $('#pilih-kavling-last_id_kavling').val('');
      $('#pilih-kavling-modal-title').text('Aktifkan NUP — Pilih Kavling Tujuan');
      $('#pindah-kavling-file').val('');
      $('#pindah-kavling-file').siblings('.custom-file-label').text('Pilih file pendukung (opsional)...');
      $('#pindah-kavling-catatan').val('');

      $.ajax({
        url: base_url + 'api/nup/detail',
        type: 'POST',
        dataType: 'json',
        data: {
          [csrfName]: csrfHash,
          id_mkdt: idMkdt
        },
        success: function (res) {
          if (res && res.token) csrfHash = res.token;
          if (!res || !res.success || !res.data) {
            return Swal.fire('Gagal', 'Data NUP tidak ditemukan.', 'error');
          }

          const d = res.data;
          self.pendingSalesContext = {
            id_sales: Number(d.id_sales || 0) > 0 ? d.id_sales : '',
            sales: d.sales || '',
            keterangan_sales: d.keterangan_sales || ''
          };
          const lastIdKav = Number(d.last_id_kavling || 0);
          $('#pilih-kavling-last_id_kavling').val(lastIdKav || '');
          $('#pilih-kavling-info-konsumen').text(d.nama_konsumen || '-');
          $('#pilih-kavling-info-asal').text(
            d.last_kavling_label
              ? 'NUP (Eks ' + d.last_kavling_label + ')'
              : 'NUP Baru (Belum Pernah Pilih Kavling)'
          );
          $('#pilih-kavling-info-bayar').text(formatRupiah(d.total_sudah_bayar || d.booking_fee || 0));
          $('#pindah-kavling-catatan').val(d.catatan_nup || '');

          self.initKavlingSelect2(0, lastIdKav, 0);
          $('#modal-pilih-kavling-nup').modal({ backdrop: 'static', keyboard: false }).modal('show');
        }
      });
    },

    openPindahKavlingModal: function () {
      const self = this;
      if (!canManageMkdt()) {
        return Swal.fire('Akses Ditolak', 'Pindah Kavling hanya dapat dilakukan oleh MKDT atau Administrator.', 'warning');
      }

      const sel = resolveActiveSelection();
      const idKavling = sel.idKavling;
      const idMkdt = sel.idMkdt;
      const sh = sel.sh;

      if (!idKavling || !idMkdt) {
        return Swal.fire('Perhatian', 'Kavling ini belum memiliki konsumen aktif untuk dipindahkan.', 'warning');
      }

      const kavLabel = (sh && sh.data && (sh.data.nama_jalan || sh.data.no_kavling))
        ? $.trim((sh.data.nama_jalan || '') + ' No. ' + (sh.data.no_kavling || '-'))
        : ('Kavling #' + idKavling);

      self.overrideProyekId = 0;
      self.pendingSalesContext = null;
      $('#group-pindah-kavling-surat').show();
      $('#pilih-kavling-mode').val('PINDAH_KAVLING');
      $('#pilih-kavling-id_mkdt').val(idMkdt);
      $('#pilih-kavling-from_id_kavling').val(idKavling);
      $('#pilih-kavling-last_id_kavling').val(idKavling);
      $('#pilih-kavling-modal-title').text('Pindah Kavling Konsumen Aktif');
      $('#pilih-kavling-info-konsumen').text($('#idk-nama_konsumen').val() || $('#st-mkdt-nama_konsumen').text() || 'Memuat...');
      $('#pilih-kavling-info-asal').text(kavLabel);
      $('#pilih-kavling-info-bayar').text('Memuat...');
      $('#pindah-kavling-file').val('');
      $('#pindah-kavling-file').siblings('.custom-file-label').text('Pilih file surat pindah...');
      $('#pindah-kavling-catatan').val('');

      $.ajax({
        url: base_url + 'api/nup/detail',
        type: 'POST',
        dataType: 'json',
        data: {
          [csrfName]: csrfHash,
          id_mkdt: idMkdt
        },
        success: function (res) {
          if (res && res.token) csrfHash = res.token;
          if (res && res.data) {
            self.pendingSalesContext = {
              id_sales: Number(res.data.id_sales || 0) > 0 ? res.data.id_sales : '',
              sales: res.data.sales || '',
              keterangan_sales: res.data.keterangan_sales || ''
            };
            $('#pilih-kavling-info-konsumen').text(res.data.nama_konsumen || '-');
            $('#pilih-kavling-info-bayar').text(formatRupiah(res.data.total_sudah_bayar || res.data.booking_fee || 0));
          }
        }
      });

      self.initKavlingSelect2(idKavling, idKavling, 0);
      $('#modal-pilih-kavling-nup').modal({ backdrop: 'static', keyboard: false }).modal('show');
    },

    openTarikCalonKonsumenKavlingModal: function (ck, reasonMsg) {
      const self = this;
      if (!ck) return;

      window.SIGAPP_TARIK_CALON_KONSUMEN = ck;
      self.pendingSalesContext = {
        id_sales: Number(ck.id_sales || 0) > 0 ? ck.id_sales : '',
        sales: ck.nama_sales || '',
        keterangan_sales: ck.keterangan_sales || ''
      };

      const proyekId = Number(ck.id_proyek || getActiveProyekId() || 0);
      const lastKavId = Number((ck.latest_request && ck.latest_request.id_kavling_tujuan) || ck.id_kavling || 0);

      $('#group-pindah-kavling-surat').hide();
      $('#pilih-kavling-mode').val('TARIK_CALON_KONSUMEN');
      $('#pilih-kavling-id_mkdt').val('');
      $('#pilih-kavling-from_id_kavling').val('');
      $('#pilih-kavling-last_id_kavling').val(lastKavId || '');
      $('#pilih-kavling-modal-title').text('Tarik Calon Konsumen — Pilih Kavling Tujuan');
      $('#pilih-kavling-info-konsumen').text(ck.nama_konsumen || '-');
      $('#pilih-kavling-info-asal').text(
        ck.nama_kavling
          ? 'Calon Konsumen (Preferensi: ' + ck.nama_kavling + ')'
          : 'Calon Konsumen'
      );
      $('#pilih-kavling-info-bayar').text('Rp 0');
      $('#pindah-kavling-file').val('');
      $('#pindah-kavling-file').siblings('.custom-file-label').text('Pilih file...');
      $('#pindah-kavling-catatan').val(ck.latest_catatan || '');

      self.initKavlingSelect2(0, lastKavId, proyekId);
      $('#modal-pilih-kavling-nup').modal({ backdrop: 'static', keyboard: false }).modal('show');

      if (reasonMsg) {
        Swal.fire({
          icon: 'info',
          title: 'Pilih Kavling Tujuan',
          text: reasonMsg
        });
      }
    },

    proceedToIsiDataKonsumen: function () {
      const self = this;
      const selected = self.selectedKavlingData;
      if (!selected || !selected.id_kavling) {
        return Swal.fire('Validasi', 'Silakan pilih kavling tujuan yang masih kosong terlebih dahulu.', 'warning');
      }
      if (selected.is_occupied) {
        return Swal.fire('Tidak Dapat Dipilih', 'Kavling tersebut sudah terisi oleh konsumen aktif lain.', 'error');
      }
      if (!selected.has_hargajual || selected.harga_akhir === '-' || !selected.id_hargajual || selected.id_hargajual === '-') {
        return Swal.fire('Belum Ada Harga Jual', 'Kavling ini belum dipasarkan / belum memiliki harga jual. Silakan set harga jual kavling terlebih dahulu atau pilih kavling lain yang sudah memiliki harga jual.', 'warning');
      }

      const mode = $('#pilih-kavling-mode').val() || 'AKTIFKAN_NUP';
      const isTarikCalon = mode === 'TARIK_CALON_KONSUMEN' && Boolean(window.SIGAPP_TARIK_CALON_KONSUMEN);
      let idMkdt = isTarikCalon ? 0 : Number($('#pilih-kavling-id_mkdt').val() || 0);
      if (!isTarikCalon && !idMkdt) {
        const sel = resolveActiveSelection();
        idMkdt = sel.idMkdt;
      }
      const fromIdKavling = isTarikCalon ? 0 : Number($('#pilih-kavling-from_id_kavling').val() || 0);
      const catatan = $.trim($('#pindah-kavling-catatan').val());
      const fileInput = document.getElementById('pindah-kavling-file');
      const suratFile = (!isTarikCalon && fileInput && fileInput.files && fileInput.files[0]) ? fileInput.files[0] : null;

      const toLabel = $.trim((selected.nama_jalan || '') + ' No. ' + (selected.no_kavling || '-'));
      const fromLabel = $('#pilih-kavling-info-asal').text() || '-';

      if (isTarikCalon) {
        window.SIGAPP_PENDING_CALON_KONSUMEN = window.SIGAPP_TARIK_CALON_KONSUMEN;
      }

      const salesFallback = self.pendingSalesContext || {};
      self.pendingTransferContext = {
        mode: mode,
        id_mkdt: idMkdt,
        from_id_kavling: fromIdKavling,
        to_id_kavling: Number(selected.id_kavling),
        from_kavling_label: fromLabel,
        to_kavling_label: toLabel,
        catatan_pindah_kavling: catatan,
        file_surat_pindah: suratFile,
        id_sales: salesFallback.id_sales || '',
        sales: salesFallback.sales || '',
        keterangan_sales: salesFallback.keterangan_sales || '',
        id_calon_konsumen: isTarikCalon ? Number(window.SIGAPP_TARIK_CALON_KONSUMEN.id || 0) : 0
      };

      const targetShape = {
        id: 'kav' + selected.id_kavling,
        data: {
          tipe: 'kavling',
          id_kavling: String(selected.id_kavling),
          id_mkdt: idMkdt > 0 ? String(idMkdt) : null,
          id_keuangan: selected.id_keuangan || null,
          id_legal: selected.id_legal || null,
          id_produksi: selected.id_produksi || null,
          nama_jalan: selected.nama_jalan || '',
          no_kavling: selected.no_kavling || ''
        },
        data2: {
          harga_akhir: selected.harga_akhir || selected.id_hargajual || '-',
          id_hargajual: selected.id_hargajual || selected.harga_akhir || '-',
          no_tipe_rumah: selected.no_tipe_rumah || '',
          tipe_rumah: selected.tipe_rumah || '',
          harga_akhir_tgl: selected.harga_akhir_tgl || '',
          harga_akhir_oleh: selected.harga_akhir_oleh || ''
        }
      };

      forceCloseModal('#modal-pilih-kavling-nup');
      forceCloseModal('#modal-daftar-nup');
      forceCloseModal('#modal_divisi4');

      window.editdtt = [targetShape];
      if (typeof editdtt !== 'undefined') {
        editdtt = [targetShape];
      }
      $('.id_kavling').val(selected.id_kavling);
      $('.id_mkdt').val(idMkdt > 0 ? idMkdt : '');
      $('#id_mkdt').val(idMkdt > 0 ? idMkdt : '');
      $('#idk-id_mkdt').val(idMkdt > 0 ? idMkdt : '');

      if (typeof window.isi_data_konsumen === 'function') {
        window.isi_data_konsumen();
        setTimeout(function () {
          self.renderPendingTransferBanner();
        }, 350);
      } else {
        Swal.fire('Error', 'Fungsi form Isi Data Konsumen tidak ditemukan pada halaman ini.', 'error');
      }
    },

    renderPendingTransferBanner: function () {
      const ctx = this.pendingTransferContext;
      this.clearPendingTransferBanner();
      if (!ctx) return;

      if (ctx.mode === 'TARIK_CALON_KONSUMEN') {
        const ck = window.SIGAPP_PENDING_CALON_KONSUMEN || window.SIGAPP_TARIK_CALON_KONSUMEN || {};
        const bannerHtml =
          '<div id="idk-transfer-banner" class="alert alert-primary p-1 mb-1">' +
            '<div><i class="fas fa-user-plus mr-50"></i> Mode Tarik Calon Konsumen ke Kavling: <strong>' + escHtml(ctx.to_kavling_label) + '</strong></div>' +
            '<div class="small mt-25">Data calon konsumen (<strong>' + escHtml(ck.nama_konsumen || '-') + '</strong>) dan sales sudah terisi otomatis. Silakan lengkapi NIK, harga &amp; tagihan, lalu klik <strong>Simpan</strong> di langkah terakhir.</div>' +
          '</div>';
        $('#modal-isi_data_konsumen .modal-body').first().prepend(bannerHtml);
        $('#modal-isi_data_konsumen .label_alamat').text(ctx.to_kavling_label);
        return;
      }

      const isNup = ctx.mode === 'AKTIFKAN_NUP';
      const badgeClass = isNup ? 'alert-success' : 'alert-info';
      const title = isNup
        ? '<i class="fas fa-user-check mr-50"></i> Mode Aktivasi NUP ke Kavling: <strong>' + escHtml(ctx.to_kavling_label) + '</strong>'
        : '<i class="fas fa-exchange-alt mr-50"></i> Mode Pindah Kavling: <strong>' + escHtml(ctx.from_kavling_label) + ' &rarr; ' + escHtml(ctx.to_kavling_label) + '</strong>';

      const fileInfo = ctx.file_surat_pindah
        ? '<div class="small mt-25"><i class="fa fa-paperclip"></i> Lampiran Surat Pindah: <strong>' + escHtml(ctx.file_surat_pindah.name) + '</strong></div>'
        : '';

      const bannerHtml =
        '<div id="idk-transfer-banner" class="alert ' + badgeClass + ' p-1 mb-1">' +
          '<div>' + title + '</div>' +
          '<div class="small mt-25">Seluruh data konsumen, riwayat pembayaran, dan rincian sebelumnya telah terisi otomatis. Silakan periksa kembali harga &amp; jadwal tagihan pada kavling tujuan lalu klik <strong>Simpan</strong> di langkah terakhir.</div>' +
          (ctx.catatan_pindah_kavling ? '<div class="small mt-25">Catatan: <em>' + escHtml(ctx.catatan_pindah_kavling) + '</em></div>' : '') +
          fileInfo +
          '<input type="hidden" name="from_id_kavling" value="' + Number(ctx.from_id_kavling || 0) + '">' +
          '<input type="hidden" name="catatan_pindah_kavling" value="' + escHtml(ctx.catatan_pindah_kavling || '') + '">' +
        '</div>';

      $('#modal-isi_data_konsumen .modal-body').first().prepend(bannerHtml);
      $('#modal-isi_data_konsumen .label_alamat').text(ctx.to_kavling_label);
    },

    clearPendingTransferBanner: function () {
      $('#idk-transfer-banner').remove();
    },

    appendPendingTransferToFormData: function (formData) {
      const ctx = this.pendingTransferContext;
      if (!ctx) return;
      if (ctx.mode === 'TARIK_CALON_KONSUMEN') {
        if (ctx.id_calon_konsumen > 0) {
          formData.set('id_calon_konsumen', String(ctx.id_calon_konsumen));
        }
        return;
      }
      if (ctx.from_id_kavling) {
        formData.set('from_id_kavling', String(ctx.from_id_kavling));
      }
      if (ctx.catatan_pindah_kavling) {
        formData.set('catatan_pindah_kavling', String(ctx.catatan_pindah_kavling));
      }
      if (ctx.file_surat_pindah) {
        formData.set('file_surat_pindah', ctx.file_surat_pindah);
      }
    },

    handleTarikCalonKonsumenFromUrl: function () {
      const self = this;
      if (typeof window.URLSearchParams === 'undefined') return;

      const params = new URLSearchParams(window.location.search || '');
      const calonId = Number(params.get('tarik_calon_konsumen') || 0);
      if (calonId <= 0) return;

      const rawTarget = String(params.get('target') || 'isi_data_konsumen').trim().toLowerCase();
      const target = rawTarget === 'nup' ? 'nup' : 'isi_data_konsumen';
      const urlKavlingId = Number(params.get('id_kavling') || 0);

      try {
        params.delete('tarik_calon_konsumen');
        params.delete('target');
        params.delete('id_kavling');
        const nextQuery = params.toString();
        const nextUrl = window.location.pathname + (nextQuery ? ('?' + nextQuery) : '') + (window.location.hash || '');
        window.history.replaceState({}, document.title, nextUrl);
      } catch (e) {}

      $.ajax({
        url: base_url + 'api/calon-konsumen/detail/' + encodeURIComponent(calonId),
        type: 'GET',
        dataType: 'json',
        success: function (res) {
          if (res && res.token) csrfHash = res.token;
          if (!res || !res.success || !res.data) {
            return Swal.fire('Gagal', (res && res.messages) || 'Data calon konsumen tidak ditemukan.', 'error');
          }

          const ck = res.data;
          if (ck.tarik_status === 'ditarik_nup' || ck.tarik_status === 'ditarik_konsumen') {
            return Swal.fire('Sudah Ditarik', 'Calon konsumen ini sudah pernah ditarik ke transaksi sebelumnya.', 'info');
          }

          window.SIGAPP_TARIK_CALON_KONSUMEN = ck;

          if (target === 'nup') {
            self.openFormFromCalonKonsumen(ck);
            return;
          }

          if (!canManageMkdt()) {
            return Swal.fire('Akses Ditolak', 'Aktivasi calon konsumen ke Form Isi Data Konsumen hanya dapat dilakukan oleh MKDT atau Administrator.', 'warning');
          }

          const targetKavId = urlKavlingId > 0
            ? urlKavlingId
            : Number((ck.latest_request && ck.latest_request.id_kavling_tujuan) || ck.id_kavling || 0);
          const proyekId = Number(ck.id_proyek || getActiveProyekId() || 0);

          if (targetKavId <= 0) {
            return self.openTarikCalonKonsumenKavlingModal(ck);
          }

          $.ajax({
            url: base_url + 'api/nup/kavling-options',
            type: 'POST',
            dataType: 'json',
            data: {
              [csrfName]: csrfHash,
              id_proyek: proyekId,
              search: '',
              current_id_kavling: 0,
              last_id_kavling: 0,
              filter_hargajual: 'semua'
            },
            success: function (kavRes) {
              if (kavRes && kavRes.token) csrfHash = kavRes.token;
              const list = (kavRes && Array.isArray(kavRes.data)) ? kavRes.data : [];
              let matched = null;
              for (let i = 0; i < list.length; i++) {
                if (Number(list[i].id_kavling) === targetKavId) {
                  matched = list[i];
                  break;
                }
              }

              if (!matched) {
                return self.openTarikCalonKonsumenKavlingModal(ck, 'Kavling tujuan tidak ditemukan pada proyek ini. Silakan pilih kavling yang tersedia.');
              }
              if (matched.is_occupied) {
                return self.openTarikCalonKonsumenKavlingModal(ck, 'Kavling tujuan sudah terisi konsumen aktif. Silakan pilih kavling lain yang kosong.');
              }
              if (!matched.has_hargajual || matched.harga_akhir === '-' || !matched.id_hargajual || matched.id_hargajual === '-') {
                return self.openTarikCalonKonsumenKavlingModal(ck, 'Kavling tujuan belum memiliki harga jual. Silakan pilih kavling lain yang sudah memiliki harga jual.');
              }

              window.SIGAPP_PENDING_CALON_KONSUMEN = ck;
              const toLabel = $.trim((matched.nama_jalan || '') + ' No. ' + (matched.no_kavling || '-'));
              self.pendingTransferContext = {
                mode: 'TARIK_CALON_KONSUMEN',
                id_mkdt: 0,
                from_id_kavling: 0,
                to_id_kavling: Number(matched.id_kavling),
                from_kavling_label: 'Calon Konsumen',
                to_kavling_label: toLabel,
                catatan_pindah_kavling: '',
                file_surat_pindah: null,
                id_sales: Number(ck.id_sales || 0) > 0 ? ck.id_sales : '',
                sales: ck.nama_sales || '',
                keterangan_sales: ck.keterangan_sales || '',
                id_calon_konsumen: Number(ck.id || 0)
              };

              const targetShape = {
                id: 'kav' + matched.id_kavling,
                data: {
                  tipe: 'kavling',
                  id_kavling: String(matched.id_kavling),
                  id_mkdt: null,
                  id_keuangan: matched.id_keuangan || null,
                  id_legal: matched.id_legal || null,
                  id_produksi: matched.id_produksi || null,
                  nama_jalan: matched.nama_jalan || '',
                  no_kavling: matched.no_kavling || ''
                },
                data2: {
                  harga_akhir: matched.harga_akhir || matched.id_hargajual || '-',
                  id_hargajual: matched.id_hargajual || matched.harga_akhir || '-',
                  no_tipe_rumah: matched.no_tipe_rumah || '',
                  tipe_rumah: matched.tipe_rumah || '',
                  harga_akhir_tgl: matched.harga_akhir_tgl || '',
                  harga_akhir_oleh: matched.harga_akhir_oleh || ''
                }
              };

              window.editdtt = [targetShape];
              if (typeof editdtt !== 'undefined') {
                editdtt = [targetShape];
              }
              $('.id_kavling').val(matched.id_kavling);
              $('.id_mkdt').val('');
              $('#id_mkdt').val('');
              $('#idk-id_mkdt').val('');

              if (typeof window.isi_data_konsumen === 'function') {
                window.isi_data_konsumen();
                setTimeout(function () {
                  self.renderPendingTransferBanner();
                }, 350);
              } else {
                Swal.fire('Error', 'Fungsi form Isi Data Konsumen tidak ditemukan pada halaman ini.', 'error');
              }
            },
            error: function () {
              self.openTarikCalonKonsumenKavlingModal(ck, 'Gagal memverifikasi kavling tujuan. Silakan pilih kavling secara manual.');
            }
          });
        },
        error: function (xhr) {
          const json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
          if (json && json.token) csrfHash = json.token;
          Swal.fire('Gagal', (json && json.messages) || 'Gagal memuat detail calon konsumen.', 'error');
        }
      });
    },

    renderKavlingHistoryTable: function (historyRows) {
      const $tbody = $('#ganti_kavling-here');
      if (!$tbody.length) return;

      if (!Array.isArray(historyRows) || historyRows.length === 0) {
        $tbody.html('<tr><td colspan="3" class="text-center text-muted">Belum ada riwayat perpindahan kavling / NUP</td></tr>');
        return;
      }

      const html = historyRows.map(function (h, idx) {
        const fileBtn = h.file_lampiran_url
          ? '<div class="mt-25"><a href="' + escHtml(h.file_lampiran_url) + '" target="_blank" class="btn btn-outline-primary btn-sm py-25 px-50"><i class="fa fa-file-alt mr-25"></i> Lihat Surat / Lampiran</a></div>'
          : '';

        return (
          '<tr>' +
            '<td>' + (idx + 1) + '</td>' +
            '<td>' +
              '<div class="font-weight-bold text-primary">' + escHtml(h.action_label || h.action_type) + '</div>' +
              '<div class="small">Dari: <strong>' + escHtml(h.from_kavling_label || '-') + '</strong> &rarr; Ke: <strong>' + escHtml(h.to_kavling_label || '-') + '</strong></div>' +
              '<div class="small text-success">Sudah Bayar Tersimpan: ' + formatRupiah(h.nominal_sudah_bayar_snapshot || 0) + '</div>' +
              (h.catatan ? '<div class="small text-muted">Catatan: ' + escHtml(h.catatan) + '</div>' : '') +
              fileBtn +
            '</td>' +
            '<td>' +
              '<div class="font-weight-bold">' + escHtml(h.actor_name || '-') + '</div>' +
              '<div class="small text-muted">' + formatDateTimeDisplay(h.created_at) + '</div>' +
            '</td>' +
          '</tr>'
        );
      }).join('');

      $tbody.html(html);
    },

    loadKavlingHistoryForCurrentSelection: function () {
      const self = this;
      const sel = resolveActiveSelection();
      const idKavling = sel.idKavling;
      const idMkdt = sel.idMkdt;

      if (!idKavling && !idMkdt) {
        self.renderKavlingHistoryTable([]);
        return;
      }

      $.ajax({
        url: base_url + 'api/nup/kavling-history',
        type: 'POST',
        dataType: 'json',
        data: {
          [csrfName]: csrfHash,
          id_mkdt: idMkdt,
          id_kavling: idKavling
        },
        success: function (res) {
          if (res && res.token) csrfHash = res.token;
          self.renderKavlingHistoryTable((res && res.history) ? res.history : []);
        }
      });
    },

    openFormFromCalonKonsumen: function (ck) {
      if (!ck) return;
      if (!canInputNup()) {
        return Swal.fire('Akses Ditolak', 'Anda tidak memiliki izin untuk membuat transaksi NUP.', 'warning');
      }
      window.SIGAPP_TARIK_CALON_KONSUMEN = ck;
      this.openFormModal(null);
      $('#modal-form-nup-title').text('Input Konsumen NUP Baru (Dari Calon Konsumen)');
      $('#nup-id_calon_konsumen').val(ck.id || '');
      $('#nup-id_proyek').val(ck.id_proyek || getActiveProyekId());
      $('#nup-nama_konsumen').val(ck.nama_konsumen || '');
      $('#nup-hp_konsumen').val(ck.kontak || '');
      $('#nup-alamat_konsumen').val(ck.alamat || '');
      $('#nup-keterangan_sales').val(ck.keterangan_sales || '');
      const noteFallback = ck.latest_catatan || (ck.latest_request && ck.latest_request.catatan_request) || '';
      if (noteFallback) {
        $('#nup-catatan_nup').val(noteFallback);
      }
      const salesName = ck.nama_sales || (ck.nama_sales_display && ck.nama_sales_display !== '-' ? ck.nama_sales_display : '');
      $('#nup-id_sales').val(Number(ck.id_sales || 0) > 0 ? ck.id_sales : '');
      $('#nup-sales').val(salesName);
      if (window.SIGAPP_SALES_SELECT2) {
        window.SIGAPP_SALES_SELECT2.setValue('#nup-sales_select', ck.id_sales || '', salesName);
      }
    },

    findRequestCalonKonsumenById: function (id) {
      const target = Number(id || 0);
      return (this.requestCalonKonsumenList || []).find(function (item) {
        return Number(item.id) === target;
      }) || null;
    },

    updateRequestCalonKonsumenBadge: function (count) {
      const total = Math.max(0, Number(count || 0));
      const $badge = $('#badge-request-calon-konsumen-pending');
      if ($badge.length) {
        $badge.text(total);
        $badge.prop('hidden', total <= 0).toggleClass('d-none', total <= 0);
      }
      const $modalBadge = $('#modal-rck-pending-badge');
      if ($modalBadge.length) {
        $modalBadge.text(total + ' Pending');
      }
    },

    openRequestCalonKonsumenModal: function () {
      if (!canManageMkdt()) {
        return Swal.fire('Akses Ditolak', 'Daftar request calon konsumen hanya dapat diakses oleh MKDT atau Administrator.', 'warning');
      }
      $('#modal-rck-search').val('');
      $('#modal-request-calon-konsumen').modal('show');
      this.loadRequestCalonKonsumen();
    },

    loadRequestCalonKonsumen: function () {
      const self = this;
      const idProyek = getActiveProyekId();
      const $tbody = $('#tbody-modal-request-calon-konsumen');
      if ($tbody.length) {
        $tbody.html('<tr><td colspan="6" class="text-center text-muted py-2"><i class="fa fa-spinner fa-spin mr-50"></i> Memuat request calon konsumen...</td></tr>');
      }

      $.ajax({
        url: base_url + 'api/calon-konsumen/list',
        type: 'POST',
        dataType: 'json',
        data: {
          [csrfName]: csrfHash,
          id_proyek: idProyek > 0 ? idProyek : '',
          tarik_status: 'diajukan',
          draw: 1,
          start: 0,
          length: 50
        },
        success: function (res) {
          if (res && res.token) csrfHash = res.token;
          const rows = (res && Array.isArray(res.data)) ? res.data : [];
          self.requestCalonKonsumenList = rows;
          const totalPending = (res && res.recordsFiltered !== undefined)
            ? Number(res.recordsFiltered)
            : rows.length;
          self.updateRequestCalonKonsumenBadge(totalPending);
          self.renderRequestCalonKonsumenRows(rows, $('#modal-rck-search').val() || '');
        },
        error: function () {
          if ($tbody.length) {
            $tbody.html('<tr><td colspan="6" class="text-center text-danger py-2">Gagal memuat daftar request calon konsumen.</td></tr>');
          }
        }
      });
    },

    renderRequestCalonKonsumenRows: function (rows, searchFilter) {
      const $tbody = $('#tbody-modal-request-calon-konsumen');
      if (!$tbody.length) return;

      const q = $.trim(String(searchFilter || '')).toLowerCase();
      const filtered = (rows || []).filter(function (r) {
        if (!q) return true;
        const lr = r.latest_request || {};
        const haystack = [
          r.nama_konsumen,
          r.kontak,
          r.nama_sales_display,
          r.keterangan_sales,
          r.nama_kavling,
          r.nama_cluster,
          lr.nama_kavling_tujuan,
          lr.nama_cluster_tujuan,
          lr.target_tujuan,
          lr.catatan_request,
          r.latest_catatan
        ].join(' ').toLowerCase();
        return haystack.indexOf(q) !== -1;
      });

      if (!filtered.length) {
        $tbody.html('<tr><td colspan="6" class="text-center text-muted py-2">Tidak ada request calon konsumen yang menunggu respon.</td></tr>');
        return;
      }

      const html = filtered.map(function (r, idx) {
        const lr = r.latest_request || {};
        const isExt = String(r.sumber_sales || '').toLowerCase() === 'external';
        const sumberBadge = isExt
          ? '<span class="badge badge-light-warning nup-badge-source"><i class="fas fa-user-tag mr-25"></i> ' + escHtml(r.sumber_sales_label || 'Sales External') + '</span>'
          : '<span class="badge badge-light-primary nup-badge-source"><i class="fas fa-user-tie mr-25"></i> ' + escHtml(r.sumber_sales_label || 'Sales Internal') + '</span>';

        const targetVal = String(lr.target_tujuan || 'isi_data_konsumen').toLowerCase();
        const targetBadge = targetVal === 'nup'
          ? '<span class="badge badge-light-primary"><i class="fas fa-ticket-alt mr-25"></i> Tujuan: NUP</span>'
          : '<span class="badge badge-light-success"><i class="fas fa-user-check mr-25"></i> Tujuan: Isi Data Konsumen</span>';

        const targetKav = lr.nama_kavling_tujuan || r.nama_kavling || '';
        const targetCluster = lr.nama_kavling_tujuan
          ? (lr.nama_cluster_tujuan || '')
          : (r.nama_cluster || '');
        let kavHtml = targetKav
          ? '<div class="font-weight-bold mt-25">' + escHtml(targetKav) + '</div>' +
            (targetCluster ? '<div class="small text-muted">' + escHtml(targetCluster) + '</div>' : '')
          : '<div class="text-muted small mt-25">Belum pilih kavling</div>';
        if (lr.nama_kavling_tujuan && r.nama_kavling && lr.nama_kavling_tujuan !== r.nama_kavling) {
          kavHtml += '<div class="small text-muted">Minat awal: ' + escHtml(r.nama_kavling) + '</div>';
        }

        const contactHtml = (window.SIGAPP_PHONE && typeof window.SIGAPP_PHONE.renderContactActions === 'function')
          ? window.SIGAPP_PHONE.renderContactActions(r.kontak, { emptyText: 'Kontak: -' })
          : (r.kontak ? escHtml(r.kontak) : '<span class="text-muted small">Kontak: -</span>');

        const catatanReqHtml = lr.catatan_request
          ? '<div class="rck-request-note mb-25">' + escHtml(lr.catatan_request) + '</div>'
          : '';

        const totalNotes = Number(r.catatan_count || 0);
        const hasSalesNote = Boolean(r.latest_catatan) || totalNotes > 0;
        const latestNoteBtnHtml = hasSalesNote
          ? (
            '<button type="button" class="rck-latest-note-btn rck-btn-catatan-history" data-id="' + Number(r.id) + '" title="Klik untuk melihat riwayat catatan sales">' +
              '<div class="rck-latest-note-meta">' +
                '<span><i class="fas fa-comments mr-25"></i>Catatan Sales' + (totalNotes > 0 ? ' (' + totalNotes + ')' : '') + '</span>' +
                '<span class="small font-weight-normal"><i class="fas fa-history mr-25"></i>Riwayat</span>' +
              '</div>' +
              '<div class="rck-latest-note-text">' + escHtml(r.latest_catatan || 'Lihat riwayat catatan sales...') + '</div>' +
              (r.latest_catatan_at ? '<div class="small text-muted mt-25">' + formatDateTimeDisplay(r.latest_catatan_at) + '</div>' : '') +
            '</button>'
          )
          : '';

        const catatanColHtml = (catatanReqHtml || latestNoteBtnHtml)
          ? (catatanReqHtml + latestNoteBtnHtml)
          : '<span class="text-muted small">-</span>';

        const salesKet = r.keterangan_sales
          ? '<div class="small text-muted">Ket: ' + escHtml(r.keterangan_sales) + '</div>'
          : '';

        const actionBtns = [
          '<button type="button" class="btn btn-primary btn-sm rck-btn-tarik-nup" data-id="' + Number(r.id) + '" title="Tarik ke Form Input NUP"><i class="fas fa-ticket-alt mr-25"></i>Tarik ke NUP</button>',
          '<button type="button" class="btn btn-success btn-sm rck-btn-tarik-konsumen" data-id="' + Number(r.id) + '" title="Tarik ke Form Isi Data Konsumen"><i class="fas fa-user-check mr-25"></i>Tarik ke Konsumen</button>',
          '<button type="button" class="btn btn-outline-danger btn-sm rck-btn-tolak" data-id="' + Number(r.id) + '" title="Tolak Request"><i class="fas fa-times mr-25"></i>Tolak</button>'
        ].join('');

        return (
          '<tr>' +
            '<td class="text-left text-muted">' + (idx + 1) + '</td>' +
            '<td class="text-left">' +
              '<div class="font-weight-bold">' + escHtml(r.nama_konsumen || '-') + '</div>' +
              '<div class="mt-25 mb-25">' + contactHtml + '</div>' +
              (r.alamat ? '<div class="small text-muted">' + escHtml(r.alamat) + '</div>' : '') +
              (lr.created_at ? '<div class="small text-muted">Diajukan: ' + formatDateTimeDisplay(lr.created_at) + '</div>' : '') +
            '</td>' +
            '<td class="text-left">' +
              '<div class="font-weight-bold">' + escHtml(r.nama_sales_display || '-') + '</div>' +
              salesKet +
              '<div class="mt-25">' + sumberBadge + '</div>' +
            '</td>' +
            '<td class="text-left">' +
              '<div>' + targetBadge + '</div>' +
              kavHtml +
            '</td>' +
            '<td class="text-left">' + catatanColHtml + '</td>' +
            '<td class="text-left">' +
              '<div class="d-flex flex-wrap" style="gap:.3rem;">' + actionBtns + '</div>' +
            '</td>' +
          '</tr>'
        );
      }).join('');

      $tbody.html(html);
    },

    openCatatanHistoryModal: function (idCalonKonsumen, page) {
      const id = Number(idCalonKonsumen || 0);
      if (id <= 0) return;
      const row = this.findRequestCalonKonsumenById(id) || {};
      this.catatanHistoryState = {
        id: id,
        page: Number(page || 1),
        totalPages: 1
      };

      $('#rck-history-konsumen').text(row.nama_konsumen || ('Calon Konsumen #' + id));
      $('#rck-history-subtitle').text(
        row.nama_sales_display
          ? ('Sales: ' + row.nama_sales_display)
          : 'Kronologi catatan follow up calon konsumen'
      );
      $('#rck-history-total').text((Number(row.catatan_count || 0)) + ' Catatan');
      $('#rck-history-pagination').addClass('d-none');

      $('#modal-rck-catatan-history').modal('show');
      this.loadCatatanHistoryPage(id, Number(page || 1));
    },

    loadCatatanHistoryPage: function (idCalonKonsumen, page) {
      const self = this;
      const id = Number(idCalonKonsumen || 0);
      const targetPage = Math.max(1, Number(page || 1));
      if (id <= 0) return;

      $('#rck-history-list').html('<div class="text-center text-muted py-2"><i class="fa fa-spinner fa-spin mr-50"></i> Memuat riwayat catatan sales...</div>');

      $.ajax({
        url: base_url + 'api/calon-konsumen/catatan/' + encodeURIComponent(id),
        type: 'GET',
        dataType: 'json',
        data: {
          page: targetPage,
          per_page: 10
        },
        success: function (res) {
          if (!res || res.success === false) {
            $('#rck-history-list').html('<div class="alert alert-danger mb-0">' + escHtml((res && res.messages) || 'Gagal memuat riwayat catatan sales.') + '</div>');
            return;
          }
          const data = res.data || res;
          self.renderCatatanHistory(data);
        },
        error: function (xhr) {
          const json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
          $('#rck-history-list').html('<div class="alert alert-danger mb-0">' + escHtml((json && json.messages) || 'Terjadi kesalahan saat memuat riwayat catatan sales.') + '</div>');
        }
      });
    },

    renderCatatanHistory: function (data) {
      const items = (data && Array.isArray(data.items)) ? data.items : [];
      const meta = (data && data.meta) || { page: 1, per_page: 10, total: items.length, total_pages: 1 };
      const total = Number(meta.total || items.length || 0);
      const page = Number(meta.page || 1);
      const totalPages = Math.max(1, Number(meta.total_pages || 1));

      this.catatanHistoryState.page = page;
      this.catatanHistoryState.totalPages = totalPages;

      $('#rck-history-total').text(total + ' Catatan');

      if (!items.length) {
        $('#rck-history-list').html('<div class="text-center text-muted py-2">Belum ada riwayat catatan sales untuk calon konsumen ini.</div>');
        $('#rck-history-pagination').addClass('d-none');
        return;
      }

      const html = items.map(function (note) {
        const isExt = String(note.sumber_sales || '').toLowerCase() === 'external';
        const sumberBadge = isExt
          ? '<span class="badge badge-light-warning ml-25">External</span>'
          : '<span class="badge badge-light-primary ml-25">Internal</span>';
        const kavBadge = note.nama_kavling
          ? '<span class="badge badge-light-secondary ml-25">' + escHtml(note.nama_kavling) + '</span>'
          : '';
        return (
          '<div class="rck-history-item">' +
            '<div class="rck-history-meta">' +
              '<div>' +
                '<span class="rck-history-author">' + escHtml(note.add_by_name || 'User') + '</span>' +
                sumberBadge +
                kavBadge +
              '</div>' +
              '<span class="rck-history-time">' + formatDateTimeDisplay(note.created_at) + '</span>' +
            '</div>' +
            '<div class="rck-history-text">' + escHtml(note.catatan || '-') + '</div>' +
          '</div>'
        );
      }).join('');

      $('#rck-history-list').html(html);

      if (Number(meta.total_pages || 0) > 1) {
        $('#rck-history-page-info').text('Halaman ' + page + ' dari ' + totalPages + ' (' + total + ' catatan)');
        $('#rck-history-prev').prop('disabled', page <= 1);
        $('#rck-history-next').prop('disabled', page >= totalPages);
        $('#rck-history-pagination').removeClass('d-none');
      } else {
        $('#rck-history-pagination').addClass('d-none');
      }
    },

    rejectRequestCalonKonsumen: function (row) {
      const self = this;
      if (!row) return;
      if (!canManageMkdt()) {
        return Swal.fire('Akses Ditolak', 'Hanya MKDT atau Administrator yang dapat menolak request tarik data.', 'warning');
      }
      const idRequest = Number((row.latest_request && row.latest_request.id) || 0);
      if (idRequest <= 0) {
        return Swal.fire('Gagal', 'ID request tarik data tidak ditemukan.', 'error');
      }

      Swal.fire({
        title: 'Tolak Request Tarik Data?',
        text: 'Masukkan alasan penolakan untuk ' + (row.nama_konsumen || 'calon konsumen ini') + ':',
        input: 'textarea',
        inputPlaceholder: 'Tuliskan alasan penolakan (opsional)...',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Ya, Tolak Request',
        cancelButtonText: 'Batal'
      }).then(function (swalRes) {
        if (swalRes.dismiss || (!swalRes.isConfirmed && swalRes.value === undefined)) return;

        $.ajax({
          url: base_url + 'api/calon-konsumen/request-respond/' + encodeURIComponent(idRequest),
          type: 'POST',
          dataType: 'json',
          data: {
            [csrfName]: csrfHash,
            action: 'reject',
            catatan_respon: $.trim(swalRes.value || '')
          },
          success: function (res) {
            if (res && res.token) csrfHash = res.token;
            if (!res || res.success === false) {
              return Swal.fire('Gagal', (res && res.messages) || 'Gagal menolak request tarik data.', 'error');
            }
            Swal.fire({
              icon: 'success',
              title: 'Request Ditolak',
              text: (res && res.messages) || 'Request tarik data calon konsumen telah ditolak.',
              timer: 1600,
              showConfirmButton: false
            });
            self.loadRequestCalonKonsumen();
          },
          error: function (xhr) {
            const json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
            if (json && json.token) csrfHash = json.token;
            Swal.fire('Gagal', (json && json.messages) || 'Terjadi kesalahan saat menolak request.', 'error');
          }
        });
      });
    }
  };

  window.SIGAPP_NUP = NUP;

  window.openPindahKavlingModal = function () {
    NUP.openPindahKavlingModal();
  };

  window.openTarikKeNupModal = function () {
    NUP.openPullToNupModal();
  };

  window.ganti_kavling = function () {
    NUP.openPindahKavlingModal();
  };

  window.getRiwayatGantiKavling = function () {
    NUP.loadKavlingHistoryForCurrentSelection();
  };

  $(function () {
    NUP.init();
  });
})(window, window.jQuery);

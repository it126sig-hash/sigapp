<!-- TODO(follow-up): migrate /list-kavling*, /export/poskon*, /riwayat/poskon* AJAX calls to /api/mkdt/posisi-konsumen/*?format=raw -->
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/tables/datatable/dataTables.bootstrap4.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/tables/datatable/responsive.bootstrap4.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/tables/datatable/buttons.bootstrap4.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/extensions/sweetalert2.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/forms/select/select2.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/pickers/flatpickr/flatpickr.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/bootstrap/extensions/fixed-columns/fixedColumns.bootstrap4.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>assets/css/richtext.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/poskon-list-kavling.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/poskon-list-kavling.css') ?>">
<style>
  #poskon-filter {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    box-shadow: none;
  }

  #poskon-filter .poskon-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: calc(.5rem * var(--sigapp-space-ratio, 1)) calc(.65rem * var(--sigapp-space-ratio, 1));
    padding: calc(.6rem * var(--sigapp-space-ratio, 1)) calc(.85rem * var(--sigapp-space-ratio, 1));
    border-bottom: 1px solid #edf0f4;
    background: #fff;
  }

  #poskon-filter .poskon-toolbar-title h2 {
    margin: 0;
    color: #111827;
    font-size: 1rem;
    font-weight: 800;
    line-height: 1.3;
    white-space: nowrap;
  }

  #modal-filter-lanjutan .poskon-filter-grid {
    display: flex;
    flex-direction: column;
    gap: calc(.85rem * var(--sigapp-space-ratio, 1));
  }

  #modal-filter-lanjutan .poskon-filter-field {
    width: 100%;
    margin-bottom: 0 !important;
  }

  #modal-filter-lanjutan .poskon-filter-field label {
    display: block;
    font-size: .78rem;
    font-weight: 600;
    color: #4b5563;
    margin-bottom: calc(.3rem * var(--sigapp-space-ratio, 1));
  }

  #poskon-filter .form-control,
  #modal-filter-lanjutan .form-control,
  #poskon-filter .select2-container--default .select2-selection--single,
  #modal-filter-lanjutan .select2-container--default .select2-selection--single {
    min-height: calc(30px * var(--sigapp-ui-scale, 1));
    border-color: #d8dee8;
    border-radius: 6px;
  }

  #poskon-filter .select2-container--default .select2-selection--single .select2-selection__rendered,
  #modal-filter-lanjutan .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: calc(28px * var(--sigapp-ui-scale, 1));
    font-size: .78rem;
  }

  #poskon-filter .select2-container--default .select2-selection--single .select2-selection__arrow,
  #modal-filter-lanjutan .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: calc(28px * var(--sigapp-ui-scale, 1));
  }

  .poskon-tabs-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: calc(.5rem * var(--sigapp-space-ratio, 1));
  }

  .poskon-tabs-bar .poskon-tabs {
    margin-bottom: 0;
    flex: 1 1 auto;
    min-width: 0;
  }

  .poskon-filter-actions {
    display: flex;
    flex-wrap: wrap;
    gap: calc(.4rem * var(--sigapp-space-ratio, 1));
    align-items: center;
    justify-content: flex-end;
    margin-left: auto;
  }

  .poskon-page .poskon-filter-actions .btn,
  .poskon-page .poskon-filter-actions .btn-group .btn {
    min-height: calc(30px * var(--sigapp-ui-scale, 1));
    padding: calc(.3rem * var(--sigapp-space-ratio, 1)) calc(.6rem * var(--sigapp-space-ratio, 1));
    border-radius: 6px;
    font-size: .78rem;
    font-weight: 600;
    line-height: 1.2;
  }

  .poskon-page .poskon-filter-actions .btn i {
    margin-right: calc(.25rem * var(--sigapp-space-ratio, 1));
  }

  #poskon-filter .btn-primary,
  #modal-filter-lanjutan .btn-primary {
    border-color: #2057a3;
    background-color: #2057a3;
  }

  #poskon-filter .btn-primary:hover,
  #poskon-filter .btn-primary:focus,
  #modal-filter-lanjutan .btn-primary:hover,
  #modal-filter-lanjutan .btn-primary:focus {
    border-color: #184783;
    background-color: #184783;
  }

  #poskon-filter .btn-outline-primary {
    border-color: #2057a3;
    color: #2057a3;
  }

  #poskon-filter .btn-outline-primary:hover,
  #poskon-filter .btn-outline-primary:focus {
    border-color: #2057a3;
    background-color: #2057a3;
    color: #fff;
  }

  .poskon-active-filters {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: calc(.5rem * var(--sigapp-space-ratio, 1));
    padding: calc(.6rem * var(--sigapp-space-ratio, 1)) calc(.85rem * var(--sigapp-space-ratio, 1));
    margin-bottom: calc(1rem * var(--sigapp-space-ratio, 1));
    background: #f8fafc;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
  }

  .poskon-active-filters-label {
    font-size: .78rem;
    font-weight: 700;
    color: #4b5563;
    white-space: nowrap;
  }

  .poskon-active-filters-chips {
    display: flex;
    flex-wrap: wrap;
    gap: calc(.4rem * var(--sigapp-space-ratio, 1));
  }

  .poskon-filter-chip {
    display: inline-flex;
    align-items: center;
    gap: calc(.35rem * var(--sigapp-space-ratio, 1));
    padding: calc(.3rem * var(--sigapp-space-ratio, 1)) calc(.6rem * var(--sigapp-space-ratio, 1));
    border-radius: 999px;
    background: #eaf1fb;
    color: #2057a3;
    font-size: .75rem;
    font-weight: 600;
  }

  .poskon-filter-chip i {
    cursor: pointer;
    font-size: .7rem;
  }

  .poskon-active-filters-clear {
    margin-left: auto;
    font-size: .78rem;
    font-weight: 600;
    color: #2057a3;
    white-space: nowrap;
    cursor: pointer;
  }

  .poskon-page .poskon-table-card .card-body {
    padding: calc(1rem * var(--sigapp-space-ratio, 1));
  }

  .card.poskon-table-card {
    overflow: visible !important;
  }

  #poskon-filter .select2-container,
  #modal-tambah-poskon .select2-container,
  #modal-filter-lanjutan .select2-container {
    width: 100% !important;
  }

  .select2-dropdown {
    z-index: 1060;
  }

  @media (max-width: 767.98px) {
    .app-content.content {
      padding-left: calc(.75rem * var(--sigapp-space-ratio, 1));
      padding-right: calc(.75rem * var(--sigapp-space-ratio, 1));
    }

    #poskon-filter .poskon-toolbar {
      align-items: flex-start;
      padding: calc(.85rem * var(--sigapp-space-ratio, 1));
    }

    #poskon-filter .poskon-toolbar-title {
      width: 100%;
    }

    #poskon-filter .poskon-toolbar-title h2 {
      font-size: 1rem;
    }

    .poskon-filter-actions {
      display: none;
    }

    .poskon-tabs {
      flex-wrap: nowrap;
      overflow-x: auto;
      overflow-y: hidden;
      -webkit-overflow-scrolling: touch;
    }

    .poskon-tabs .nav-link {
      white-space: nowrap;
    }

    .poskon-active-filters-clear {
      margin-left: 0;
      width: 100%;
      text-align: right;
    }

    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter {
      width: 100%;
      text-align: left;
      margin-bottom: calc(.75rem * var(--sigapp-space-ratio, 1));
    }

    .dataTables_wrapper .dataTables_filter input {
      width: 100%;
      margin-left: 0;
      margin-top: calc(.35rem * var(--sigapp-space-ratio, 1));
    }

    .dataTables_scrollBody {
      max-height: 62vh !important;
    }

    #riwayat_export {
      font-size: .82rem;
    }
  }

  #poskon-tabs-bar .poskon-status-filter-desktop-slot {
    width: 205px;
    flex: 0 0 auto;
  }

  #poskon-tabs-bar .poskon-status-filter-desktop-slot .poskon-status-filter-wrap {
    width: 100%;
    margin-bottom: 0;
  }

  #poskon-tabs-bar .poskon-status-filter-desktop-slot .poskon-status-filter-wrap label {
    display: none;
  }

  #poskon-tabs-bar .select2-container {
    width: 100% !important;
  }

  #poskon-tabs-bar .select2-container--default .select2-selection--single {
    min-height: calc(30px * var(--sigapp-ui-scale, 1)) !important;
    height: calc(30px * var(--sigapp-ui-scale, 1)) !important;
    border-color: #d8dee8;
    border-radius: 6px !important;
  }

  #poskon-tabs-bar .select2-container--default.select2-container--open .select2-selection--single,
  #poskon-tabs-bar .select2-container--default.select2-container--focus .select2-selection--single {
    border-color: #2057a3;
  }

  #poskon-tabs-bar .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: calc(28px * var(--sigapp-ui-scale, 1)) !important;
    font-size: .78rem;
    font-weight: 600;
    color: #111827;
    padding-right: calc(24px * var(--sigapp-ui-scale, 1)) !important;
  }

  #poskon-tabs-bar .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: calc(28px * var(--sigapp-ui-scale, 1)) !important;
    pointer-events: none;
  }

  #modal-filter-lanjutan .poskon-status-filter-mobile-slot:empty {
    display: none;
  }

  #modal-filter-lanjutan .select2-selection__arrow {
    pointer-events: none;
  }
</style>
<style>
  <?= view('siteplan/partials/modal_detail_styles') ?>

  @media (max-width: 1199.98px) {
    #modal_detail .detail-kavling-layout {
      flex-wrap: wrap;
    }

    #modal_detail .detail-kavling-sidebar,
    #modal_detail .detail-kavling-content {
      flex: 0 0 100%;
      max-width: 100%;
    }

    #modal_detail .detail-kavling-sidebar {
      position: static;
    }
  }

  @media (max-width: 767.98px) {
    #modal_detail .modal-dialog {
      max-width: calc(100vw - 12px);
      margin: .5rem auto;
    }

    #modal_detail .modal-body {
      max-height: calc(100vh - 5.5rem);
      padding: .75rem;
    }

    #modal_detail .nav-pills {
      flex-direction: row !important;
      flex-wrap: nowrap;
      overflow-x: auto;
      padding-bottom: .25rem;
    }

    #modal_detail .detail-dashboard-grid,
    #modal_detail .detail-card-grid,
    #modal_detail .detail-production-dashboard {
      grid-template-columns: 1fr;
    }

    #modal_detail .card-body {
      padding: .85rem;
    }
  }
</style>
<!--
<link rel="stylesheet" href="<?= base_url() ?>app-assets/vendors/css/bootstrap/extensions/sticky-header/bootstrap-table-sticky-header.min.css">
<link rel="stylesheet" href="<?= base_url() ?>app-assets/vendors/css/bootstrap/extensions/fixed-columns/bootstrap-table-fixed-columns.min.css"> -->

<script>
  // var csrfName = '<?= csrf_token() ?>';
  // var csrfHash = '<?= csrf_hash() ?>';
  const state = {
    status: {
      tab: {
        isClosed: false
      }
    }
  };

  let dt_proyek = [];

  document.addEventListener("DOMContentLoaded", function() {
    var fp = flatpickr(".flatpickr-human-friendly", {
      altInput: true,
      altFormat: 'F j, Y',
      dateFormat: 'Y-m-d'
    })
  });
  const not_found = "images/not_found.png"
</script>


<!-- /.card-header -->
<div class="app-content content poskon-page">
  <div class="content-overlay"></div>
  <div class="header-navbar-shadow"></div>
  <section id="basic-datatable">
    <div class="row">
      <div class="col-12">
        <div class="card hidden" id="poskon-filter">
          <div class="poskon-toolbar">
            <div class="poskon-toolbar-title">
              <h2>Posisi Konsumen Aktif</h2>
            </div>
          </div>
        </div>
        <div class="card poskon-table-card">
          <div class="card-body pb-0 pt-0">
            <div class="poskon-tabs-bar" id="poskon-tabs-bar">
              <ul class="nav nav-tabs poskon-tabs mb-1 mt-1" role="tablist">
                <li class="nav-item">
                  <a class="nav-link active" id="list_poskon-tab"
                    data-toggle="tab" href="#list_poskon"
                    aria-controls="list_poskon" role="tab" aria-selected="true">List Posisi Konsumen Aktif</a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" id="list_nup-tab" data-toggle="tab"
                    href="#list_nup" aria-controls="list_nup" role="tab"
                    aria-selected="false"><i class="fa fa-ticket-alt mr-25"></i> Daftar NUP <span id="badge-nup-count" class="badge badge-pill badge-primary ml-50">0</span></a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" id="riwayat_eksport-tab" data-toggle="tab"
                    href="#riwayat_eksport" aria-controls="riwayat_eksport" role="tab"
                    aria-selected="true">Riwayat Eksport</a>
                </li>
              </ul>
              <div class="poskon-filter-actions">
                <div id="poskon-status-filter-desktop-slot" class="poskon-status-filter-desktop-slot"></div>
                <button type="button" id="btn_draw" class="btn btn-outline-primary waves-effect btn-sm" title="Filter Data"><i class="fa fa-filter"></i> Filter</button>
                <button type="button" id="btn_open_add_modal" class="btn btn-primary waves-effect btn-sm" title="Tambah Data"><i class="fa fa-plus"></i> Tambah</button>
                <button type="button" id="btn_open_input_nup" class="btn btn-success waves-effect btn-sm" onclick="window.SIGAPP_NUP && window.SIGAPP_NUP.openFormModal(0)" title="Input Konsumen NUP Baru"><i class="fa fa-user-plus"></i> Input NUP</button>
                <div class="btn-group">
                  <button type="button" id="btn_export_toggle" class="btn btn-outline-primary waves-effect btn-sm dropdown-toggle" data-toggle="dropdown" title="Export Data"><i class="fa fa-file-export"></i> Export</button>
                  <div class="dropdown-menu dropdown-menu-right">
                    <button type="button" id="btn_export_excel" class="dropdown-item"><i class="fa fa-file-excel text-success mr-50"></i> Export Excel</button>
                    <button type="button" id="btn_export_pdf" class="dropdown-item"><i class="fa fa-file-pdf text-danger mr-50"></i> Export PDF</button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="poskon-active-filters" id="poskon-active-filters" hidden>
          <span class="poskon-active-filters-label">Filter Aktif:</span>
          <div class="poskon-active-filters-chips" id="poskon-active-filters-chips"></div>
          <a href="javascript:void(0)" id="btn_filter_clear_all" class="poskon-active-filters-clear">Bersihkan</a>
        </div>
        <div class="card poskon-datatable-card">
          <div class="card-body">
            <div class="tab-content">
              <div class="tab-pane show active" id="list_poskon"
                aria-labelledby="list_poskon-tab" role="tabpanel">
                <table id="data_tables" class="datatables-basic table compact sigapp-table-compact table-hover table-bordered">
                  <thead>
                    <tr>
                      <th rowspan="3" id="tb-action">AKSI</th>
                      <th rowspan="3" id="tb-NO">NO</th>
                      <th colspan="2" id="tb-KAVLING">KAVLING</th>
                      <th rowspan="3" id="tb-TYPE">TYPE</th>
                      <th rowspan="3" id="tb-NAMA_KONSUMEN">NAMA KONSUMEN</th>
                      <th rowspan="3" id="tb-SALES">SALES</th>
                      <th rowspan="3" id="tb-TGL_BOOKING">TGL BOOKING</th>
                      <th rowspan="3" id="tb-TGL_WAWANCARA">TGL WAWANCARA</th>
                      <th rowspan="3" id="tb-TGL_AKAD">TGL AKAD</th>
                      <th colspan="6" id="tb-MARKETING_DATA">MARKETING DATA</th>
                      <th colspan="4" id="tb-KEUANGAN">KEUANGAN</th>
                      <th colspan="4" id="tb-PRODUKSI">PRODUKSI</th>
                      <th colspan="4" id="tb-LEGAL">LEGAL</th>
                      <th id="tb-GA">GA</th>
                      <th rowspan="3" id="tb-KETERANGAN_STATUS">KETERANGAN STATUS</th>
                    </tr>

                    <tr>
                      <th rowspan="2" id="tb-BLOK">BLOK</th>
                      <th rowspan="2" id="tb-NO_KAVLING">NO</th>

                      <th colspan="2" id="tb-PENGAJUAN">PENGAJUAN</th>
                      <th rowspan="2" id="tb-STATUS">STATUS</th>
                      <th colspan="2" id="tb-SP3K">SP3K</th>
                      <th rowspan="2" id="tb-SIKASEP">SIKASEP</th>

                      <th rowspan="2" id="tb-TUNAI">TUNAI</th>
                      <th rowspan="2" id="tb-UM">UM</th>
                      <th rowspan="2" id="tb-B_ADM">B. ADM</th>
                      <th rowspan="2" id="tb-BIAYA_BIAYA">BIAYA-BIAYA</th>

                      <th colspan="2" id="tb-BANGUNAN">BANGUNAN</th>
                      <th rowspan="2" id="tb-LISTRIK">LISTRIK</th>
                      <th rowspan="2" id="tb-JALAN">JALAN</th>

                      <th rowspan="2" id="tb-HGB">HGB</th>
                      <th rowspan="2" id="tb-NIB_ELEKTRONIK">NIB ELEKTRONIK</th>
                      <th rowspan="2" id="tb-IMB">IMB</th>
                      <th rowspan="2" id="tb-PBB">PBB</th>

                      <th rowspan="2" id="tb-SIKUMBANG">SIKUMBANG</th>
                    </tr>

                    <tr>
                      <th id="tb-TUNAI_KPR">TUNAI/KPR</th>
                      <th id="tb-BANK">BANK</th>
                      <th id="tb-TERBIT">TERBIT</th>
                      <th id="tb-EXPIRED">EXPIRED</th>

                      <th id="tb-%">%</th>
                      <th id="tb-LPA">LPA</th>
                    </tr>
                  </thead>
                </table>
              </div>
              <div class="tab-pane fade" id="list_nup"
                aria-labelledby="list_nup-tab" role="tabpanel">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-1" style="gap:.75rem;">
                  <div class="d-flex align-items-center flex-grow-1" style="max-width:440px;gap:.5rem;">
                    <div class="input-group input-group-sm">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fa fa-search"></i></span>
                      </div>
                      <input type="text" id="tab-nup-search" class="form-control" placeholder="Cari nama konsumen, NIK, HP, sales, atau catatan NUP...">
                      <div class="input-group-append">
                        <button type="button" class="btn btn-outline-primary" id="btn-refresh-tab-nup" onclick="window.SIGAPP_NUP && window.SIGAPP_NUP.reloadAll()" title="Refresh Data NUP">
                          <i class="fa fa-sync-alt"></i>
                        </button>
                      </div>
                    </div>
                  </div>
                  <div>
                    <button type="button" class="btn btn-success btn-sm" onclick="window.SIGAPP_NUP && window.SIGAPP_NUP.openFormModal(0)">
                      <i class="fa fa-user-plus mr-25"></i> Input Konsumen NUP Baru
                    </button>
                  </div>
                </div>
                <div class="table-responsive">
                  <table class="table table-bordered table-hover compact" id="table-tab-daftar-nup">
                    <thead>
                      <tr>
                        <th style="width:45px;">No</th>
                        <th style="width:110px;">No NUP</th>
                        <th style="width:150px;">Aksi</th>
                        <th>Tgl Booking</th>
                        <th>Nama Konsumen &amp; NIK/NPWP</th>
                        <th>Kontak &amp; Sales</th>
                        <th>Total Sudah Bayar</th>
                        <th>Catatan NUP</th>
                        <th>Berkas</th>
                      </tr>
                    </thead>
                    <tbody id="tbody-tab-daftar-nup">
                      <tr>
                        <td colspan="9" class="text-center text-muted">Memuat data NUP...</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
              <div class="tab-pane show" id="riwayat_eksport"
                aria-labelledby="riwayat_eksport-tab" role="tabpanel">
                <table id="riwayat_export" class=" table compact table-hover table-bordered">
                  <thead>
                    <tr>
                      <th>No</th>
                      <th>Proyek</th>
                      <th>Tanggal Eksport</th>
                      <th>Dieksport Oleh</th>
                      <th>Tipe</th>
                      <th>File</th>
                    </tr>
                  </thead>
                  <tbody id="riwayat-here">
                  </tbody>
                </table>
              </div>
            </div>


          </div>
        </div>
      </div>
    </div>

  </section>
</div>

<div class="modal modal-slide-in fade" id="modal-filter-lanjutan">
  <div class="modal-dialog sidebar-sm">
    <div class="add-new-record modal-content pt-0">
      <button type="button" class="close" data-dismiss="modal" aria-label="Close">x</button>
      <div class="modal-header mb-1">
        <h5 class="modal-title">Filter Lanjutan</h5>
      </div>
      <div class="modal-body flex-grow-1">
        <div class="poskon-filter-grid">
          <div class="poskon-filter-field">
            <label>Cluster</label>
            <select disabled id="id_cluster" name="id_cluster" class="select2  form-control"></select>
          </div>
          <div class="poskon-filter-field">
            <label>Blok / Jalan</label>
            <select disabled id="id_jalan" name="id_jalan" class="select2 form-control"></select>
          </div>
          <div class="poskon-filter-field" hidden>
            <select id="poskon_filter_wawancara" name="wawancara" class="select2 self form-control">
              <option value=""> Tanpa Filter </option>
              <option value="1"> Sudah </option>
              <option value="0"> Belum </option>
            </select>
          </div>
          <div class="poskon-filter-field" hidden>
            <select id="poskon_filter_sp3k" name="sp3k" class="select2 self form-control">
              <option value=""> Tanpa Filter </option>
              <option value="1"> Sudah </option>
              <option value="0"> Belum </option>
            </select>
          </div>

          <div id="poskon-status-filter-mobile-slot" class="poskon-status-filter-mobile-slot">
            <div class="poskon-filter-field poskon-status-filter-wrap" id="poskon-status-filter-wrap">
              <label for="filter_status_kavling">Status Konsumen</label>
              <select id="filter_status_kavling" class="form-control">
                <option value="semua">Semua Status</option>
                <option value="aktif" selected>Kavling Aktif</option>
                <option value="indent">Akad Indent</option>
                <option value="akad">Akad AJB</option>
                <option value="ajb_indent">Akad AJB &amp; Indent</option>
              </select>
            </div>
          </div>

          <div class="poskon-filter-field">
            <label>Tanggal Acuan Bulan/Tahun</label>
            <select id="filter_bulan_field" class="select2 self form-control">
              <option value="booking" selected>Tgl. Booking</option>
              <option value="akad">Tgl. Akad (AJB)</option>
              <option value="indent">Tgl. Akad Indent</option>
            </select>
          </div>
          <div class="poskon-filter-field">
            <label>Bulan</label>
            <select id="filter_bulan" class="select2 self form-control">
              <option value="">Semua Bulan</option>
              <option value="1">Januari</option>
              <option value="2">Februari</option>
              <option value="3">Maret</option>
              <option value="4">April</option>
              <option value="5">Mei</option>
              <option value="6">Juni</option>
              <option value="7">Juli</option>
              <option value="8">Agustus</option>
              <option value="9">September</option>
              <option value="10">Oktober</option>
              <option value="11">November</option>
              <option value="12">Desember</option>
            </select>
          </div>
          <div class="poskon-filter-field">
            <label>Tahun</label>
            <select id="filter_tahun" class="select2 self form-control">
              <option value="">Semua Tahun</option>
              <?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 5; $y--): ?>
                <option value="<?= $y ?>"><?= $y ?></option>
              <?php endfor; ?>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" id="btn_filter_reset" class="btn btn-outline-secondary">Reset</button>
        <button type="button" id="btn_filter_apply" class="btn btn-primary">Terapkan</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modal-tambah-poskon" tabindex="-1" role="dialog" aria-labelledby="modalTambahPoskonLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalTambahPoskonLabel">Tambah Data Kavling</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-12 mb-1">
            <label>Kavling</label>
            <select id="add_id_kavling" class="select2 form-control"></select>
          </div>
          <div class="col-12" id="add_menu_wrapper" hidden>
            <label>Pilih Aksi</label>
            <div id="add_menu_items" class="list-group"></div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modal_export_progress" tabindex="-1" role="dialog" aria-labelledby="modalExportProgressLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalExportProgressLabel">
          <span class="poskon-export-title-icon"><i class="fa fa-file-export"></i></span>
          <span id="poskon-export-modal-title">Mengeksport Data</span>
        </h5>
      </div>
      <div class="modal-body">
        <div class="poskon-export-card">
          <div class="poskon-export-status-row">
            <span id="poskon-export-progress-message" class="poskon-export-stage">Menyiapkan data export...</span>
            <span id="poskon-export-progress-percent" class="poskon-export-percent">0%</span>
          </div>
          <div class="progress">
            <div id="poskon-export-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
          </div>
          <p class="poskon-export-hint">Mohon tunggu, proses export sedang berlangsung dan akan otomatis mengunduh file setelah selesai.</p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- BEGIN: Page Vendor JS-->
<script src="<?= base_url() ?>app-assets/vendors/js/vendors.min.js"></script>
<script src="<?= base_url() ?>app-assets/vendors/js/tables/datatable/jquery.dataTables.min.js"></script>
<script src="<?= base_url() ?>app-assets/vendors/js/tables/datatable/datatables.bootstrap4.min.js"></script>
<script src="<?= base_url() ?>app-assets/vendors/js/tables/datatable/dataTables.responsive.min.js"></script>
<script src="<?= base_url() ?>app-assets/vendors/js/tables/datatable/responsive.bootstrap4.js"></script>
<script src="<?= base_url() ?>app-assets/vendors/js/tables/datatable/datatables.buttons.min.js"></script>
<script src="<?= base_url() ?>app-assets/vendors/js/tables/datatable/dataTables.rowGroup.min.js"></script>
<script src="<?= base_url() ?>app-assets/vendors/js/pickers/flatpickr/flatpickr.min.js"></script>
<script src="<?= base_url() ?>app-assets/vendors/js/forms/validation/jquery.validate.min.js"></script>
<script src="<?= base_url() ?>app-assets/vendors/js/extensions/sweetalert2.all.min.js"></script>
<script src="<?= base_url() ?>app-assets/vendors/js/extensions/polyfill.min.js"></script>
<script src="<?= base_url() ?>app-assets/vendors/js/forms/select/select2.full.min.js"></script>
<script src="<?= base_url() ?>app-assets/vendors/js/bootstrap/extensions/fixed-columns/dataTables.fixedColumns.js"></script>
<script src="<?= base_url() ?>app-assets/vendors/js/charts/chart.min.js"></script>

<script src="<?= base_url() ?>assets/js/jquery.richtext.min.js"></script>

<?php
$k = null;
$v = null;
$roles = user()->getRoles();
if (!empty($roles)) {
  foreach ($roles as $key => $val) {
    $k = $key;
    $v = $val;
    break; // Just need the first one if multiple
  }
}
?>
<script>
  var roleid = "<?= $k; ?>";
  var rolename = "<?= $v; ?>";
  const has_akses = JSON.parse('<?= json_encode($has_akses ?? $data['data']['has_akses'] ?? ['proyek' => false, 'legal' => false]) ?>');
  const pph = JSON.parse('<?= json_encode($pph ?? $data['data']['pph'] ?? []) ?>');
  const ppn = JSON.parse('<?= json_encode($ppn ?? $data['data']['ppn'] ?? []) ?>');
  const li_keu = JSON.parse('<?= $li_keu ?? $data['data']['li_keu'] ?? '[]' ?>');
  var conf = JSON.parse('<?= $conf ?? $data['data']['conf'] ?? '{}' ?>');
  const proyekContext = <?= json_encode($proyek ?? $data['data']['proyek'] ?? null) ?>;
  window.siteplanMenuItems = [];

  window.editdtt = [];

  function getKavlingIdFromShape(sh, fallbackId) {
    if (!sh) return fallbackId || '';
    return (sh.data && sh.data.id_kavling) || fallbackId || String(sh.id || '').replace(/^kav/, '');
  }

  function buildKavlingShape(row) {
    row = row || {};
    const idKavling = row.id_kavling || row.id || '';

    return {
      id: "kav" + idKavling,
      data: {
        tipe: "kavling",
        id_kavling: idKavling,
        id_mkdt: row.id_mkdt || null,
        status_mkdt: row.status_mkdt || '',
        id_keuangan: row.id_keuangan || null,
        id_legal: row.id_legal || null,
        id_produksi: row.id_produksi || null,
        id_sales: row.id_sales || null,
        nama_proyek: row.nama_proyek || (dt_proyek && dt_proyek.nama_proyek) || '',
        nama_jalan: row.nama_jalan || '',
        no_kavling: row.no_kavling || ''
      },
      data2: {
        harga_akhir: row.harga_akhir || row.id_hargajual || "-",
        id_hargajual: row.id_hargajual || row.harga_akhir || "-",
        id_komplain: row.id_komplain || null,
        id_serah_terima: row.id_serah_terima || null,
        is_serah_terima: row.is_serah_terima || null,
        id_gambar_kerja: row.id_gambar_kerja || null,
        no_tipe_rumah: row.no_tipe_rumah || '',
        tipe_rumah: row.tipe_rumah || '',
        harga_akhir_tgl: row.harga_akhir_tgl || '',
        harga_akhir_oleh: row.harga_akhir_oleh || row.uadd_by || ''
      }
    };
  }

  function syncProjectContextFromRow(row) {
    dt_proyek = $.extend({}, proyekContext || {}, dt_proyek || {}, {
      id_proyek: activeProyekId() || (proyekContext && proyekContext.id_proyek) || '',
      nama_proyek: window.SIGAPP.activeProyekName || (proyekContext && proyekContext.nama_proyek) || '',
      id_perumahan_sikumbang: (proyekContext && proyekContext.id_perumahan_sikumbang) || (dt_proyek && dt_proyek.id_perumahan_sikumbang) || ''
    });
    if (row && row.nama_proyek) {
      dt_proyek.nama_proyek = row.nama_proyek;
    }
    window.dt_proyek = dt_proyek;
    return dt_proyek;
  }

  function encodePoskonRow(row) {
    return encodeURIComponent(JSON.stringify(row || {}));
  }

  function decodePoskonRow(encoded) {
    if (!encoded) return {};
    try {
      return JSON.parse(decodeURIComponent(encoded));
    } catch (error) {
      return {};
    }
  }

  function loadSiteplanMenuItems() {
    return $.ajax({
      url: base_url + 'home/getMenuItemsJson',
      type: 'post',
      data: {
        [csrfName]: csrfHash
      },
      dataType: 'json'
    }).done(function(response) {
      csrfHash = response.token;
      window.siteplanMenuItems = response.items || [];
    }).fail(function() {
      window.siteplanMenuItems = [];
    });
  }

  function buildSiteplanMenuItemsHtml(row, itemClass) {
    const rowEncoded = encodePoskonRow(row);
    let menuHtml = '';
    let lastGroup = null;

    (window.siteplanMenuItems || []).forEach(function(item) {
      if (parseInt(roleid, 10) === 1 && item.group_label && item.group_label !== lastGroup) {
        lastGroup = item.group_label;
        menuHtml += '<div class="dropdown-header">' + $('<div>').text(item.group_label).html() + '</div>';
      }

      const icon = item.icon ? '<i class="' + item.icon + '"></i> ' : '';
      menuHtml += '<button type="button" class="' + itemClass + ' poskon-menu-action" data-onclick="' +
        encodeURIComponent(item.onclick || '') + '" data-row="' + rowEncoded + '" data-group="' + (item.id_group || '') + '">' +
        icon + $('<div>').text(item.label || '').html() + '</button>';
    });

    if (row && row.id_mkdt && [1, 4].includes(parseInt(roleid, 10))) {
      menuHtml += '<div class="dropdown-divider"></div>';
      menuHtml += '<button type="button" class="' + itemClass + ' poskon-menu-action" data-onclick="' +
        encodeURIComponent('openPindahKavlingModal()') + '" data-row="' + rowEncoded + '"><i class="fa fa-exchange-alt text-info mr-50"></i> Pindah Kavling</button>';
      menuHtml += '<button type="button" class="' + itemClass + ' poskon-menu-action" data-onclick="' +
        encodeURIComponent('openTarikKeNupModal()') + '" data-row="' + rowEncoded + '"><i class="fa fa-undo text-warning mr-50"></i> Tarik ke NUP</button>';
    }

    return menuHtml;
  }

  function renderPoskonActionCell(row) {
    const idKavling = row.id_kavling;
    if (!idKavling) return '';

    const rowEncoded = encodePoskonRow(row);
    const menuHtml = buildSiteplanMenuItemsHtml(row, 'dropdown-item');

    const dropdown = menuHtml ?
      '<div class="btn-group ml-50">' +
      '<button type="button" class="btn btn-outline-primary btn-sm dropdown-toggle poskon-action-menu-btn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Menu Aksi" aria-label="Menu Aksi"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></button>' +
      '<div class="dropdown-menu dropdown-menu-right">' + menuHtml + '</div>' +
      '</div>' :
      '';

    return '<div class="btn-group poskon-action-cell" style="white-space:nowrap">' +
      '<button type="button" class="btn btn-info btn-sm poskon-detail-btn" data-row="' + rowEncoded + '" title="Lihat Detail">' +
      '<i class="fa fa-eye"></i></button>' + dropdown + '</div>';
  }

  function runSiteplanMenuAction(onclick, row, menuItem) {
    if (!onclick) return;

    if ($('#modal-tambah-poskon').hasClass('show')) {
      $('#modal-tambah-poskon').modal('hide');
    }

    syncProjectContextFromRow(row);
    const sh = buildKavlingShape(row);
    window.editdtt = [sh];
    $('.id_kavling').val(sh.data.id_kavling || '');

    try {
      const fn = new Function(onclick);
      fn.call(window);
    } catch (error) {
      Swal.fire({
        icon: 'error',
        title: 'Aksi gagal dijalankan',
        text: error.message || 'Fungsi aksi tidak tersedia pada halaman ini.'
      });
    }
  }

  window.openDetailModal = function(id_kavling, rowData) {
    const row = rowData || {};
    const idKav = id_kavling || row.id_kavling;
    if (!idKav) return;

    syncProjectContextFromRow(row);
    const sh = buildKavlingShape($.extend({}, row, {
      id_kavling: idKav
    }));
    window.editdtt = [sh];

    if (typeof detail_kavling === 'function') {
      return detail_kavling(sh, idKav);
    }

    Swal.fire({
      icon: 'error',
      title: 'Modal detail tidak tersedia',
      text: 'Komponen detail kavling belum dimuat pada halaman.'
    });
  };

  function openDepartmentModal(roleToOpen, sh, source = 'edit') {
    const targetRole = parseInt(roleToOpen, 10);
    const idKavling = getKavlingIdFromShape(sh);

    window.editdtt = [sh];
    $('.id_kavling').val(idKavling || '');

    if ([3, 9, 10].includes(targetRole) && !sh.data.id_mkdt) {
      return Swal.fire({
        icon: 'warning',
        title: 'Data konsumen belum ada',
        text: 'Isi data konsumen dari MKDT terlebih dahulu sebelum membuka departemen ini.',
        showConfirmButton: true
      });
    }

    if (targetRole === 6) {
      if (!$('#modals-slide-in-edit').length) {
        return Swal.fire({
          icon: 'info',
          title: 'Planning dibuka dari Siteplan',
          text: 'Tambah atau ubah data planning kavling masih membutuhkan seleksi area di Siteplan.',
          showConfirmButton: true
        });
      }
      if (typeof open_planning === 'function') return open_planning(sh, targetRole, idKavling);
    }
    if (targetRole === 7 && typeof open_produksi === 'function') return open_produksi(sh, targetRole, idKavling);
    if (targetRole === 8) {
      if (typeof open_sales === 'function') return open_sales(sh, targetRole, idKavling);
      if (typeof open_checklist_sales === 'function') return open_checklist_sales();
    }
    if (targetRole === 5 && typeof open_legal === 'function') return open_legal(sh, targetRole, idKavling);
    if (targetRole === 4) {
      if (sh.data.id_mkdt && typeof open_mkdt === 'function') return open_mkdt(sh, targetRole, idKavling);
      if (typeof isi_data_konsumen === 'function') return isi_data_konsumen();
      if (typeof open_mkdt === 'function') return open_mkdt(sh, targetRole, idKavling);
    }
    if (targetRole === 9) {
      if (typeof open_direksi === 'function') return open_direksi(sh, targetRole, idKavling);
      if (typeof open_diskresi === 'function') return open_diskresi();
    }
    if (targetRole === 3 && typeof open_keuangan === 'function') return open_keuangan(sh, targetRole, idKavling);
    if (targetRole === 10 && typeof open_pajak === 'function') return open_pajak(sh, targetRole, idKavling);

    return Swal.fire({
      icon: 'error',
      title: 'Modal tidak tersedia',
      text: 'Komponen form departemen ini belum dimuat pada halaman.',
      showConfirmButton: true
    });
  }

  window.load_kavling = function() {
    if ($.fn.DataTable.isDataTable('#data_tables')) {
      $('#data_tables').DataTable().ajax.reload(null, false);
    }
  };

  window.hapus_seleksi = function() {
    window.editdtt = [];
  };

  window.openEdit = function(btn) {
    let rowData = $(btn).attr('data-kavling');

    if (!rowData) {
      console.error("Data baris tidak ditemukan pada atribut data-kavling");
      return;
    }

    let row = JSON.parse(rowData);
    console.log("Extracted row data:", row);

    syncProjectContextFromRow(row);
    let sh = buildKavlingShape(row);

    // Debug:
    console.log("Membuka Modal dengan Mock editdtt:", [sh]);
    openDepartmentModal(roleid == 1 ? 6 : roleid, sh, 'edit');
  };

  $(document).ajaxSuccess(function(event, xhr, settings) {
    if (settings.url.includes('simpan')) {
      if ($.fn.DataTable.isDataTable('#data_tables')) {
        $('#data_tables').DataTable().draw(false);
      }
    }
  });

  $(function() {
    if ($.fn.modal && $.fn.modal.Constructor && $.fn.modal.Constructor.prototype) {
      $.fn.modal.Constructor.prototype.enforceFocus = function() {};
      $.fn.modal.Constructor.prototype._enforceFocus = function() {};
    }

    var poskonMobileMedia = window.matchMedia("(max-width: 767.98px)");
    var isMobileTable = poskonMobileMedia.matches;
    var isProgrammaticStatusChange = false;
    var table = null;

    function mountStatusKavlingFilter(isMobile) {
      var $wrap = $("#poskon-status-filter-wrap");
      var $select = $("#filter_status_kavling");
      var $targetSlot = isMobile
        ? $("#poskon-status-filter-mobile-slot")
        : $("#poskon-status-filter-desktop-slot");

      if (!$wrap.length || !$select.length || !$targetSlot.length) return;

      isProgrammaticStatusChange = true;
      try {
        var currentVal = $select.val() || 'aktif';
        if ($select.hasClass('select2-hidden-accessible')) {
          $select.select2('destroy');
        }
        $targetSlot.append($wrap);
        $select.select2({
          minimumResultsForSearch: Infinity,
          width: '100%',
          dropdownParent: isMobile ? $("#modal-filter-lanjutan") : $(document.body)
        });
        $select.val(currentVal).trigger('change');
      } finally {
        isProgrammaticStatusChange = false;
      }
    }

    mountStatusKavlingFilter(poskonMobileMedia.matches);
    if (typeof poskonMobileMedia.addEventListener === "function") {
      poskonMobileMedia.addEventListener("change", function(e) {
        mountStatusKavlingFilter(e.matches);
      });
    } else if (typeof poskonMobileMedia.addListener === "function") {
      poskonMobileMedia.addListener(function(e) {
        mountStatusKavlingFilter(e.matches);
      });
    }

    $("#filter_status_kavling").on("change", function() {
      if (!isProgrammaticStatusChange && !poskonMobileMedia.matches) {
        applyPoskonFilters();
      }
    });

    initPoskonTable(isMobileTable);

    function applyPoskonTableHeight() {
      if (isMobileTable) {
        if ($.fn.dataTable.isDataTable('#data_tables')) {
          $('#data_tables').DataTable().columns.adjust();
        }
        return;
      }
      var $wrapper = $('#data_tables_wrapper');
      var $scrollBody = $wrapper.find('.dataTables_scrollBody').first();
      if (!$scrollBody.length) return;

      // ponytail: pakai tinggi baris info/pagination langsung (bukan "semua children minus scroll"),
      // karena fixedColumns membungkus .dataTables_scroll di dalam .DTFC_ScrollWrapper sehingga
      // pendekatan "children().not(...)" ikut menghitung tabel itu sendiri sebagai "sisa di bawah".
      var $bottomBar = $wrapper.find('.dataTables_info, .dataTables_paginate').first().closest('.row');
      var bottomHeight = $bottomBar.length ? $bottomBar.outerHeight(true) : 50;

      var top = $scrollBody.offset().top;
      var $card = $scrollBody.closest('.card');
      var $cardBody = $card.find('.card-body').first();
      var cardBottomOverhead = (parseFloat($cardBody.css('padding-bottom')) || 0) +
        (parseFloat($card.css('margin-bottom')) || 0) + 8; // 8px jarak aman
      var available = Math.max(200, $(window).height() - top - bottomHeight - cardBottomOverhead);

      $scrollBody.css({
        height: available + 'px',
        maxHeight: available + 'px'
      });
      if ($.fn.dataTable.isDataTable('#data_tables')) {
        var api = $('#data_tables').DataTable();
        api.columns.adjust();
        if (api.fixedColumns) api.fixedColumns().relayout();
        syncPoskonFixedHeaderWidths();
      }
    }

    function syncPoskonFixedHeaderWidths() {
      if (isMobileTable) return;
      var $wrapper = $('#data_tables_wrapper');
      var $scrollHead = $wrapper.find('.dataTables_scrollHead');
      var $leftHead = $wrapper.find('.DTFC_LeftHeadWrapper');
      if (!$scrollHead.length || !$leftHead.length) return;

      var $scrollRows = $scrollHead.find('thead > tr');
      $leftHead.find('thead > tr').each(function(rowIdx) {
        var $srcCells = $scrollRows.eq(rowIdx).children('th');
        $(this).children('th').each(function(colIdx) {
          var $src = $srcCells.eq(colIdx);
          if (!$src.length) return;
          var w = $src.css('width');
          $(this).css({
            width: w,
            minWidth: w,
            maxWidth: w
          });
        });
      });
    }

    $(window).on('resize', function() {
      clearTimeout(window._poskonResizeTimer);
      window._poskonResizeTimer = setTimeout(applyPoskonTableHeight, 150);
    });
    $(window).on('load', applyPoskonTableHeight);
    if (document.fonts && document.fonts.ready && typeof document.fonts.ready.then === 'function') {
      document.fonts.ready.then(applyPoskonTableHeight);
    }

    function initPoskonTable(isMobileTable) {
    try {
      table = $('#data_tables').DataTable({
        fnDrawCallback: function() {
          $('[data-toggle="popover"]').popover();
          setTimeout(applyPoskonTableHeight, 10);
        },
        initComplete: function() {
          applyPoskonTableHeight();
        },
        scrollY: isMobileTable ? "60vh" : "50vh",
        scrollX: true,
        scrollCollapse: true,
        fixedColumns: {
          leftColumns: isMobileTable ? 0 : 6
        },
        processing: true,
        serverSide: true,
        lengthChange: true,
        pageLength: 25,
        searching: true,
        ordering: true,
        order: [
          [2, 'asc'],
          [3, 'asc']
        ],
        columnDefs: [{
            targets: [7, 9],
            orderable: true
          },
          {
            targets: '_all',
            orderable: false
          },
          {
            targets: [2],
            className: 'poskon-col-left poskon-col-blok'
          },
          {
            targets: [5],
            className: 'poskon-col-left'
          },
          {
            targets: [7, 8, 9, 13, 14],
            className: 'poskon-col-date',
            width: '130px'
          },
          {
            targets: 9,
            visible: ($("#filter_status_kavling").val() || 'aktif') !== 'aktif'
          },
          {
            targets: [15],
            visible: false
          },
          {
            targets: 29,
            className: 'poskon-keterangan-status',
            width: '260px'
          }
        ],
        paging: true,
        ajax: {
          url: base_url + 'list-kavling/ambil',
          type: "POST",
          dataType: "json",
          data: function(data) {
            data[csrfName] = csrfHash
            data.id_proyek = activeProyekId()
            data.id_cluster = $("#id_cluster").val()
            data.id_jalan = $("#id_jalan").val()
            data.sp3k = $("#poskon_filter_sp3k").val()
            data.wawancara = $("#poskon_filter_wawancara").val()
            data.status_kavling = $("#filter_status_kavling").val() || 'aktif'
            data.bulan_field = $("#filter_bulan_field").val()
            data.bulan = $("#filter_bulan").val()
            data.tahun = $("#filter_tahun").val()
          },
          dataSrc: function(r) {
            csrfHash = r.token
            return r.data;
          },
          async: "true"
        }
      });
    } catch (error) {
      console.error('Gagal memuat DataTables list kavling:', error);
    }
    }

    $(document).on('click', '.poskon-detail-btn', function() {
      const row = decodePoskonRow($(this).attr('data-row'));
      openDetailModal(row.id_kavling, row);
    });

    $(document).on('click', '.poskon-menu-action', function(e) {
      e.preventDefault();
      const $btn = $(this);
      const row = decodePoskonRow($btn.attr('data-row'));
      const onclick = decodeURIComponent($btn.attr('data-onclick') || '');
      const menuItem = {
        id_group: parseInt($btn.attr('data-group') || '0', 10)
      };
      runSiteplanMenuAction(onclick, row, menuItem);
    });

    //on chnage search
    $(".dataTables_filter input")
      .off()
      .on('change', function(e) {
        if (!table) return;
        table.search(this.value).draw();
      });

    //select filter for sp3k, wawancara, akad
    $(".self").select2();

    loadSiteplanMenuItems();

    if (activeProyekId()) {
      $("#id_cluster").prop("disabled", false);
      dt_proyek = {
        id_proyek: activeProyekId(),
        nama_proyek: window.SIGAPP.activeProyekName || ""
      };
    }

    function initFilterSelect2($el, options) {
      if ($el.hasClass('select2-hidden-accessible')) {
        $el.select2('destroy');
      }
      $el.select2(options);
    }

    //select2 cluster
    initFilterSelect2($("#id_cluster"), {
      placeholder: "Pilih Cluster",
      allowClear: true,
      ajax: {
        url: base_url + "/cluster/getAll",
        dataType: 'json',
        delay: 250,
        method: 'post',
        data: function(params) {
          return {
            [csrfName]: csrfHash,
            search: params.term,
            id_proyek: activeProyekId()
          };
        },
        processResults: function(r) {
          csrfHash = r.token

          let results = [];
          $.each(r.data, function(index, item) {
            results.push({
              id: item[0],
              text: item[3]
            });
          });

          return {
            results: results
          };
        },
        cache: true
      },
    });
    // on select cluster
    $("#id_cluster").on("change", function(e) {
      $('#id_jalan').val(null).trigger('change');
      if (this.value)
        $("#id_jalan").prop("disabled", false)
      else
        $("#id_jalan").prop("disabled", true)
    });

    //select jalan
    initFilterSelect2($("#id_jalan"), {
      placeholder: "Pilih Blok",
      allowClear: true,
      ajax: {
        url: base_url + "/jalan/getAll",
        dataType: 'json',
        delay: 250,
        method: 'post',
        data: function(params) {
          return {
            [csrfName]: csrfHash,
            search: params.term,
            id_cluster: $("#id_cluster").val(),
            id_proyek: activeProyekId()
          };
        },
        processResults: function(r) {
          csrfHash = r.token

          let results = [];
          $.each(r.data, function(index, item) {
            results.push({
              id: item[0],
              text: item[3]
            });
          });

          return {
            results: results
          };
        },
        cache: true
      },
    });

    $("#btn_open_add_modal").on("click", function() {
      $("#add_id_kavling").val(null).trigger('change');
      $("#add_menu_wrapper").prop('hidden', true);
      $("#add_menu_items").empty();
      $("#modal-tambah-poskon").modal({
        backdrop: "static",
        keyboard: false
      });
    });

    $("#add_id_kavling").select2({
      dropdownParent: $("#modal-tambah-poskon"),
      placeholder: "Cari Blok / No. Kavling",
      allowClear: true,
      width: '100%',
      ajax: {
        url: base_url + "kavling/list/ambil",
        dataType: 'json',
        delay: 250,
        method: 'post',
        data: function(params) {
          return {
            [csrfName]: csrfHash,
            search: params.term,
            id_proyek: activeProyekId(),
            only_available: 1,
            limit: 25
          };
        },
        processResults: function(r) {
          let results = [];
          $.each(r, function(index, item) {
            results.push({
              id: item.id_kavling,
              text: item.nama_jalan + ' No. ' + item.no_kavling,
              id_kavling: item.id_kavling,
              nama_jalan: item.nama_jalan,
              no_kavling: item.no_kavling
            });
          });

          return {
            results: results
          };
        },
        cache: true
      },
    });

    $("#add_id_kavling").on("select2:select", function() {
      const selectedKavling = $(this).select2('data')[0] || {};
      loadAddKavlingMenu(selectedKavling);
    });

    $("#add_id_kavling").on("select2:clear", function() {
      $("#add_menu_wrapper").prop('hidden', true);
      $("#add_menu_items").empty();
    });

    function loadAddKavlingMenu(selectedKavling) {
      $("#add_menu_wrapper").prop('hidden', false);
      $("#add_menu_items").html("<div class='text-center p-2'><i class='fa fa-spinner fa-spin'></i></div>");

      $.ajax({
        url: base_url + "siteplan/get_kavling_by_id",
        type: "post",
        dataType: "json",
        data: {
          [csrfName]: csrfHash,
          id_kavling: selectedKavling.id_kavling
        },
        success: function(res) {
          csrfHash = res.token;
          const row = $.extend({}, selectedKavling, res.data || {});
          const menuHtml = buildSiteplanMenuItemsHtml(row, 'list-group-item list-group-item-action');
          $("#add_menu_items").html(menuHtml || "<div class='text-muted p-2'>Tidak ada aksi tersedia</div>");
        },
        error: function() {
          $("#add_menu_items").html("<div class='text-danger p-2'>Gagal memuat menu aksi</div>");
        }
      });
    }

    //buka panel filter
    $("#btn_draw").on("click", function(e) {
      $("#modal-filter-lanjutan").modal("show");
    })

    function applyPoskonFilters() {
      if (table) {
        var filterVal = $("#filter_status_kavling").val() || 'aktif';
        table.column(9).visible(filterVal !== 'aktif');
        table.ajax.url(base_url + 'list-kavling/ambil').load(function() {
          table.columns.adjust();
          if (table.fixedColumns) table.fixedColumns().relayout();
          applyPoskonTableHeight();
        });
      }
      load_riwayat();
      renderActiveFilterChips();
    }

    function resetPoskonFilterFields() {
      $("#id_cluster").val(null).trigger('change');
      isProgrammaticStatusChange = true;
      try {
        $("#filter_status_kavling").val('aktif').trigger('change');
      } finally {
        isProgrammaticStatusChange = false;
      }
      $("#filter_bulan_field").val('booking').trigger('change');
      $("#filter_bulan").val('').trigger('change');
      $("#filter_tahun").val('').trigger('change');
    }

    function removeFilterByKey(key) {
      if (key === 'id_cluster') {
        $("#id_cluster").val(null).trigger('change');
      } else if (key === 'id_jalan') {
        $("#id_jalan").val(null).trigger('change');
      } else if (key === 'filter_status_kavling') {
        isProgrammaticStatusChange = true;
        try {
          $("#filter_status_kavling").val('aktif').trigger('change');
        } finally {
          isProgrammaticStatusChange = false;
        }
      } else if (key === 'bulan_tahun') {
        $("#filter_bulan").val('').trigger('change');
        $("#filter_tahun").val('').trigger('change');
      }
      applyPoskonFilters();
    }

    function renderActiveFilterChips() {
      var chips = [];

      function addChip(key, label) {
        chips.push('<span class="poskon-filter-chip" data-filter-key="' + key + '">' + label +
          ' <i class="fa fa-times" data-remove-filter="' + key + '"></i></span>');
      }

      var clusterData = $("#id_cluster").select2('data')[0];
      if (clusterData && clusterData.id) addChip('id_cluster', 'Cluster: ' + $('<div>').text(clusterData.text).html());

      var jalanData = $("#id_jalan").select2('data')[0];
      if (jalanData && jalanData.id) addChip('id_jalan', 'Blok: ' + $('<div>').text(jalanData.text).html());

      var status = $("#filter_status_kavling").val() || 'aktif';
      if (status && status !== 'aktif') addChip('filter_status_kavling', 'Status: ' + $('<div>').text($("#filter_status_kavling option:selected").text()).html());

      var bulan = $("#filter_bulan").val();
      var tahun = $("#filter_tahun").val();
      if (bulan || tahun) {
        var fieldLabel = $("#filter_bulan_field option:selected").text();
        var bulanLabel = bulan ? $("#filter_bulan option:selected").text() : '';
        var parts = [bulanLabel, tahun].filter(Boolean).join(' ');
        addChip('bulan_tahun', fieldLabel + ': ' + parts);
      }

      $("#poskon-active-filters-chips").html(chips.join(''));
      $("#poskon-active-filters").prop('hidden', chips.length === 0);
    }

    $("#btn_filter_apply").on("click", function() {
      applyPoskonFilters();
      $("#modal-filter-lanjutan").modal("hide");
    });

    $("#btn_filter_reset").on("click", function() {
      resetPoskonFilterFields();
    });

    $(document).on('click', '[data-remove-filter]', function() {
      removeFilterByKey($(this).data('remove-filter'));
    });

    $("#btn_filter_clear_all").on('click', function() {
      resetPoskonFilterFields();
      applyPoskonFilters();
    });

    var isPoskonExportRunning = false;
    var poskonExportModalShown = false;
    var pendingPoskonExportModalHide = null;

    $('#modal_export_progress')
      .off('shown.bs.modal.poskonExport hidden.bs.modal.poskonExport')
      .on('shown.bs.modal.poskonExport', function() {
        poskonExportModalShown = true;
        if (typeof pendingPoskonExportModalHide === 'function') {
          var cb = pendingPoskonExportModalHide;
          pendingPoskonExportModalHide = null;
          cb();
        }
      })
      .on('hidden.bs.modal.poskonExport', function() {
        poskonExportModalShown = false;
      });

    function setPoskonExportButtonsDisabled(disabled, $activeBtn) {
      var $excel = $("#btn_export_excel");
      var $pdf = $("#btn_export_pdf");
      var $toggle = $("#btn_export_toggle");

      if (!$excel.data("old-html")) $excel.data("old-html", $excel.html());
      if (!$pdf.data("old-html")) $pdf.data("old-html", $pdf.html());
      if (!$toggle.data("old-html")) $toggle.data("old-html", $toggle.html());

      $excel.prop("disabled", disabled);
      $pdf.prop("disabled", disabled);
      $toggle.prop("disabled", disabled);

      $(".sigapp-mobile-action-btn").each(function() {
        var text = $.trim($(this).text());
        if (text === "Excel" || text === "PDF") {
          $(this).prop("disabled", disabled);
        }
      });

      if (disabled) {
        if ($activeBtn && $activeBtn.length) {
          $activeBtn.html("<i class='fa fa-spinner fa-spin mr-50'></i> Sedang Mengeksport");
        }
        $toggle.html("<i class='fa fa-spinner fa-spin'></i> Exporting...");
      } else {
        $excel.html($excel.data("old-html"));
        $pdf.html($pdf.data("old-html"));
        $toggle.html($toggle.data("old-html"));
      }
    }

    function updateExportProgressModal(percent, message) {
      var safePercent = Math.max(0, Math.min(100, parseInt(percent, 10) || 0));
      $("#poskon-export-progress-bar")
        .css("width", safePercent + "%")
        .attr("aria-valuenow", safePercent);
      $("#poskon-export-progress-percent").text(safePercent + "%");
      if (message) {
        $("#poskon-export-progress-message").text(message);
      }
    }

    function openExportProgressModal(type) {
      poskonExportModalShown = false;
      pendingPoskonExportModalHide = null;
      var formatLabel = type === "xlsx" ? "Excel (.xlsx)" : "PDF (.pdf)";
      $("#poskon-export-modal-title").text("Mengeksport " + formatLabel);
      updateExportProgressModal(5, "Menyiapkan data export...");
      $("#modal_export_progress").modal({
        backdrop: "static",
        keyboard: false,
        show: true
      });
    }

    function closeExportProgressModal(onClosed) {
      var $modal = $("#modal_export_progress");
      var doHide = function() {
        if ($modal.hasClass("show")) {
          $modal.one("hidden.bs.modal.poskonExportClose", function() {
            if (typeof onClosed === "function") onClosed();
          });
          $modal.modal("hide");
        } else {
          $modal.removeClass("show").attr("aria-hidden", "true").css("display", "");
          $(".modal-backdrop").remove();
          $("body").removeClass("modal-open").css("padding-right", "");
          if (typeof onClosed === "function") onClosed();
        }
      };

      if ($modal.hasClass("show") && !poskonExportModalShown) {
        pendingPoskonExportModalHide = doHide;
      } else {
        doHide();
      }
    }

    $("#btn_export_excel").on('click', function(e) {
      if (!activeProyekId()) {
        return Swal.fire({
          icon: 'error',
          title: "Proyek belum dipilih",
          showConfirmButton: false
        });
      }
      e.preventDefault();
      if (isPoskonExportRunning || $(this).prop("disabled")) return;

      export_file("xlsx", $(this));
    });

    $("#btn_export_pdf").on('click', function(e) {
      if (!activeProyekId()) {
        return Swal.fire({
          icon: 'error',
          title: "Proyek belum dipilih",
          showConfirmButton: false
        });
      }
      e.preventDefault();
      if (isPoskonExportRunning || $(this).prop("disabled")) return;

      export_file("pdf", $(this));
    });

    registerPoskonMobileBottomNav();

    function export_file(type, $btn) {
      if (isPoskonExportRunning) return;
      isPoskonExportRunning = true;

      var exportToken = 'poskon_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8);
      var statusLabel = $.trim($("#filter_status_kavling option:selected").text()) || "Kavling Aktif";
      var currentPercent = 5;
      var exportFinished = false;
      var isPollingInFlight = false;
      var pollTimer = null;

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
        closeExportProgressModal(function() {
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

      pollTimer = setInterval(function() {
        if (exportFinished || isPollingInFlight) return;
        isPollingInFlight = true;
        $.ajax({
          type: "get",
          url: "<?= base_url('api/mkdt/posisi-konsumen/export/progress') ?>/" + encodeURIComponent(exportToken),
          dataType: "json",
          success: function(res) {
            if (exportFinished) return;
            var progressData = res && res.data ? res.data : null;
            if (!progressData) return;

            var serverPercent = parseInt(progressData.percent, 10);
            if (!isNaN(serverPercent) && serverPercent > 0) {
              currentPercent = Math.max(currentPercent, Math.min(99, serverPercent));
            }
            updateExportProgressModal(currentPercent, progressData.message || "Memproses data export...");
            if (progressData.done === true) {
              stopPolling();
            }
          },
          complete: function() {
            isPollingInFlight = false;
          }
        });
      }, 350);

      $.ajax({
        type: "post",
        url: "<?= base_url('export/poskon') ?>/" + type + "/aktif",
        data: {
          [csrfName]: csrfHash,
          id_proyek: activeProyekId(),
          id_cluster: $("#id_cluster").val() || '',
          id_jalan: $("#id_jalan").val() || '',
          status_kavling: $("#filter_status_kavling").val() || 'aktif',
          bulan_field: $("#filter_bulan_field").val() || '',
          bulan: $("#filter_bulan").val() || '',
          tahun: $("#filter_tahun").val() || '',
          sp3k: $("#poskon_filter_sp3k").val() || '',
          wawancara: $("#poskon_filter_wawancara").val() || '',
          search: table ? (table.search() || '') : '',
          export_token: exportToken
        },
        dataType: "json",
        success: function(data) {
          if (data && data.token) {
            csrfHash = data.token;
          }
          if (!data || data.status === false || !data.file) {
            handleExportFailure((data && data.message) ? data.message : "File hasil export tidak tersedia.");
            return;
          }

          exportFinished = true;
          stopPolling();
          updateExportProgressModal(100, "Export selesai! Memulai unduhan file...");

          setTimeout(function() {
            isPoskonExportRunning = false;
            setPoskonExportButtonsDisabled(false);

            closeExportProgressModal(function() {
              var now = new Date();
              var rawDate = now.getFullYear() + "-" + (now.getMonth() + 1) + "-" + now.getDate();
              var formattedDate = (typeof format_date === 'function') ? format_date(rawDate) : rawDate;
              var proyekName = (window.SIGAPP && window.SIGAPP.activeProyekName) ? window.SIGAPP.activeProyekName : "Proyek";
              var downloadName = statusLabel + " Per " + formattedDate + " - " + proyekName + "." + type;

              var $a = $("<a>");
              $a.attr("href", data.file);
              $a.attr("download", downloadName);
              $("body").append($a);
              $a[0].click();
              $a.remove();

              if (typeof load_riwayat === 'function') {
                load_riwayat();
              }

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
        error: function(xhr, statusText) {
          var errMsg = "Gagal mengekspor data.";
          if (statusText === "abort") {
            errMsg = "Proses export dibatalkan.";
          } else if (xhr && xhr.responseJSON) {
            errMsg = xhr.responseJSON.message || xhr.responseJSON.messages || errMsg;
          }
          handleExportFailure(errMsg);
        }
      });
    }

    function registerMobileBottomNav(config) {
      window.SIGAPPMobileBottomNavQueue = window.SIGAPPMobileBottomNavQueue || [];
      if (window.SIGAPPMobileBottomNav && typeof window.SIGAPPMobileBottomNav.register === 'function') {
        window.SIGAPPMobileBottomNav.register(config);
      } else {
        window.SIGAPPMobileBottomNavQueue.push(config);
      }
    }

    function registerPoskonMobileBottomNav() {
      registerMobileBottomNav({
        // ponytail: filter sekarang pakai modal slide-in bersama (#modal-filter-lanjutan),
        // jadi tombol "Filter" di bawah cukup buka modal itu (lewat #btn_draw), tidak perlu
        // sheet filter terpisah yang memindahkan node grid keluar dari modal.
        actions: [{
            label: 'Filter',
            icon: 'fa fa-filter',
            className: 'btn btn-outline-primary',
            sourceSelector: '#btn_draw'
          },
          {
            label: 'Tambah',
            icon: 'fa fa-plus',
            className: 'btn btn-primary',
            sourceSelector: '#btn_open_add_modal'
          },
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
        showBack: true,
        showMenu: true
      });
    }

    function load_riwayat() {
      $div = $("#riwayat-here")
      $div.empty()
      $.ajax({
        type: "post",
        url: base_url + "riwayat/poskon/aktif",
        data: {
          [csrfName]: csrfHash,
          id_proyek: activeProyekId(),
          id_cluster: $("#id_cluster").val(),
          id_jalan: $("#id_jalan").val(),
        },
        dataType: "json",
        beforeSend: function() {
          $div.append("<tr  ><td class='text-center' colspan=6><i class='fa fa-spinner fa-spin'></i> Memuat Data</td></tr>")
        },
        success: function(data) {
          $div.empty()
          let no = 1;
          if (data.length == 0) {
            $div.append("<tr  ><td class='text-center' colspan=6>Data Tidak Ditemukan</td></tr>")
          }
          $.each(data, function(index, item) {
            let icon = "PDF <i class='fa fa-file-pdf text-danger'></i>";
            if (item.tipe_file == "xlsx") {
              icon = "Excel <i class='fa fa-file-excel text-success'></i>";
            }
            $div.append("<tr><td>" + no++ + "</td><td>" + item.nama_proyek + "</td><td>" + format_datetime(item.export_tgl) + "</td><td>" + item.export_by + "</td><td>" + icon + "</td><td>" + (item.download_url ? "<a href='" + item.download_url + "' target='_blank' rel='noopener'>Download</a>" : "-") + "</td></tr>")
          })
        },
        error: function() {
          $div.empty()
          $div.append("<tr  ><td class='text-center' colspan=6>Data Tidak Ditemukan</td></tr>")
        }
      });
    }
    $('#list_poskon-tab').on('click', function() {
      if ($.fn.DataTable && $.fn.DataTable.isDataTable('#data_tables')) {
        var dtApi = $('#data_tables').DataTable();
        dtApi.ajax.reload(function() {
          dtApi.columns.adjust();
          if (dtApi.fixedColumns) dtApi.fixedColumns().relayout();
          applyPoskonTableHeight();
        }, false);
      }
    });

    $('a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
      // e.target adalah tab yang baru saja aktif
      var target = $(e.target).attr("href");

      if (target === '#riwayat_eksport') {
        load_riwayat();
      } else if ((target === '#list_poskon' || target === '#list_kavling') && $.fn.DataTable.isDataTable('#data_tables')) {
        var dtApi = $('#data_tables').DataTable();
        dtApi.ajax.reload(function() {
          dtApi.columns.adjust();
          if (dtApi.fixedColumns) dtApi.fixedColumns().relayout();
          applyPoskonTableHeight();
        }, false);
      }
    });
    // Hindari arrow select2 menutupi area klik (regresi dari style.css global)
    $("#poskon-filter .select2-selection__arrow, #modal-tambah-poskon .select2-selection__arrow, #modal-filter-lanjutan .select2-selection__arrow")
      .css("pointer-events", "none");

  });
</script>

<?php
// Dapatkan role_id dari variable $k yang sudah di-set di atas
$role_id = $k;

// Include Modal View Sesuai Role
if (in_array($role_id, [6, 1])) {
  echo view('siteplan/planning');
}
if (in_array($role_id, [7, 1])) {
  echo view('siteplan/produksi');
}
if (in_array($role_id, [8, 1])) {
  echo view('siteplan/sales');
}
if (in_array($role_id, [5, 1])) {
  echo view('siteplan/legal');
}
if (in_array($role_id, [4, 1])) {
  echo view('siteplan/mkdt');
}
if (in_array($role_id, [9, 1])) {
  echo view('siteplan/direksi');
}
if (in_array($role_id, [3, 1])) {
  echo view('siteplan/keuangan');
}
if (in_array($role_id, [10, 1])) {
  echo view('siteplan/pajak');
}
if (in_array($role_id, [1, 7, 3])) {
  echo view('siteplan/cashout_subkon');
}
?>
<?= view('siteplan/partials/modal_detail', isset($data['data']) ? ['data' => $data['data']] : (isset($data) ? $data : [])) ?>
<script src="<?= base_url() ?>assets/js/siteplan-detail-modal.js?<?= filemtime(FCPATH . 'assets/js/siteplan-detail-modal.js') ?>"></script>
<?= view('siteplan/modal/nup-modals') ?>
<script src="<?= base_url() ?>assets/js/siteplan/nup.js?<?= filemtime(FCPATH . 'assets/js/siteplan/nup.js') ?>"></script>

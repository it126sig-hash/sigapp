<!-- TODO(follow-up): migrate /list-kavling*, /export/poskon*, /riwayat/poskon* AJAX calls to /api/mkdt/posisi-konsumen/*?format=raw -->
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/tables/datatable/dataTables.bootstrap4.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/tables/datatable/responsive.bootstrap4.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/tables/datatable/buttons.bootstrap4.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/extensions/sweetalert2.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/forms/select/select2.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/pickers/flatpickr/flatpickr.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/bootstrap/extensions/fixed-columns/fixedColumns.bootstrap4.css">
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/poskon-list-kavling.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/poskon-list-kavling.css') ?>">

<div class="app-content content poskon-page poskon-batal-page">
  <div class="content-overlay"></div>
  <div class="header-navbar-shadow"></div>
  <section id="basic-datatable">
    <div class="row">
      <div class="col-12">
        <div class="card hidden" id="poskon-filter">
          <div class="poskon-toolbar">
            <div class="poskon-toolbar-title">
              <h2>Posisi Konsumen Batal</h2>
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
                    aria-controls="list_poskon" role="tab" aria-selected="true">List Posisi Konsumen Batal</a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" id="riwayat_eksport-tab" data-toggle="tab"
                    href="#riwayat_eksport" aria-controls="riwayat_eksport" role="tab"
                    aria-selected="false">Riwayat Eksport</a>
                </li>
              </ul>
              <div class="poskon-filter-actions">
                <div id="poskon-status-filter-desktop-slot" class="poskon-status-filter-desktop-slot"></div>
                <button type="button" id="btn_draw" class="btn btn-outline-primary waves-effect btn-sm" title="Filter Data">
                  <i class="fa fa-filter"></i> Filter
                </button>
                <div class="btn-group">
                  <button type="button" id="btn_export_toggle" class="btn btn-outline-primary waves-effect btn-sm dropdown-toggle" data-toggle="dropdown" title="Export Data">
                    <i class="fa fa-file-export"></i> Export
                  </button>
                  <div class="dropdown-menu dropdown-menu-right">
                    <button type="button" id="btn_export_excel" class="dropdown-item">
                      <i class="fa fa-file-excel text-success mr-50"></i> Export Excel
                    </button>
                    <button type="button" id="btn_export_pdf" class="dropdown-item">
                      <i class="fa fa-file-pdf text-danger mr-50"></i> Export PDF
                    </button>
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
                      <th rowspan="2" id="tb-NO">NO</th>
                      <th colspan="2" id="tb-KAVLING">KAVLING / NUP</th>
                      <th rowspan="2" id="tb-TYPE">TYPE</th>
                      <th rowspan="2" id="tb-KET_BATAL">Keterangan Batal</th>
                      <th rowspan="2" id="tb-TGL_BATAL">Tanggal Batal &amp; Oleh</th>
                      <th rowspan="2" id="tb-STATUS_REFUND">Status Refund</th>
                      <th rowspan="2" id="tb-NAMA_KONSUMEN">Nama Konsumen</th>
                      <th rowspan="2" id="tb-TGL_BOOKING">Tanggal Booking</th>
                      <th rowspan="2" id="tb-TUNAI_KPR">TUNAI/KPR</th>
                      <th rowspan="2" id="tb-TOTAL_TAGIHAN">TOTAL TAGIHAN</th>
                      <th rowspan="2" id="tb-SUDAH_BAYAR">SUDAH BAYAR</th>
                      <th rowspan="2" id="tb-SISA_TAGIHAN">SISA TAGIHAN</th>
                    </tr>
                    <tr>
                      <th id="tb-BLOK">BLOK</th>
                      <th id="tb-NO_KAVLING">NO</th>
                    </tr>
                  </thead>
                </table>
              </div>
              <div class="tab-pane" id="riwayat_eksport"
                aria-labelledby="riwayat_eksport-tab" role="tabpanel">
                <div class="table-responsive">
                  <table id="riwayat_export" class="table compact table-hover table-bordered">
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
    </div>
  </section>
</div>

<div class="modal modal-slide-in fade" id="modal-filter-lanjutan">
  <div class="modal-dialog sidebar-sm">
    <div class="add-new-record modal-content pt-0">
      <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
      <div class="modal-header mb-1">
        <h5 class="modal-title">Filter Lanjutan</h5>
      </div>
      <div class="modal-body flex-grow-1">
        <div class="poskon-filter-grid">
          <div class="poskon-filter-field">
            <label for="id_cluster">Cluster</label>
            <select disabled id="id_cluster" name="id_cluster" class="select2 form-control"></select>
          </div>
          <div class="poskon-filter-field">
            <label for="id_jalan">Blok / Jalan</label>
            <select disabled id="id_jalan" name="id_jalan" class="select2 form-control"></select>
          </div>

          <div id="poskon-status-filter-mobile-slot" class="poskon-status-filter-mobile-slot">
            <div class="poskon-filter-field poskon-status-filter-wrap" id="poskon-status-filter-wrap">
              <label for="filter_jenis_batal">Jenis / Status Batal</label>
              <select id="filter_jenis_batal" name="jenis_batal" class="form-control">
                <option value="" selected>Semua Status</option>
                <option value="NUP">NUP</option>
                <option value="Kavling">Kavling</option>
              </select>
            </div>
          </div>

          <div class="poskon-filter-field">
            <label for="filter_status_refund">Status Refund</label>
            <select id="filter_status_refund" name="status_refund" class="form-control">
              <option value="" selected>Semua</option>
              <option value="1">Perlu Refund</option>
              <option value="0">Tidak Perlu Refund</option>
            </select>
          </div>

          <div class="poskon-filter-field">
            <label for="periode_booking">Periode Tanggal Booking</label>
            <input type="text" id="periode_booking" name="periode_booking" class="form-control flatpickr-range" placeholder="Pilih Periode Booking">
          </div>

          <div class="poskon-filter-field">
            <label for="periode_batal">Periode Tanggal Batal</label>
            <input type="text" id="periode_batal" name="periode_batal" class="form-control flatpickr-range" placeholder="Pilih Periode Batal">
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

<script>
  window.POSKON_BATAL_CONFIG = <?= json_encode([
      'ambilUrl'          => base_url('list-kavling/batal/ambil'),
      'exportBaseUrl'     => base_url('export/poskon'),
      'exportProgressUrl' => base_url('api/mkdt/posisi-konsumen/export/progress'),
      'riwayatUrl'        => base_url('riwayat/poskon/batal'),
      'clusterUrl'        => base_url('cluster/getAll'),
      'jalanUrl'          => base_url('jalan/getAll'),
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="<?= base_url('assets/js/poskon-list-kavling-batal.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/poskon-list-kavling-batal.js') ?>"></script>

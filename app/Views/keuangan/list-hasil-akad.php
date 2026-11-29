<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/tables/datatable/dataTables.bootstrap4.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/tables/datatable/responsive.bootstrap4.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/tables/datatable/buttons.bootstrap4.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/extensions/sweetalert2.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/forms/select/select2.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url() ?>app-assets/vendors/css/bootstrap/extensions/fixed-columns/fixedColumns.bootstrap4.css">
<link rel="stylesheet" type="text/css"
  href="<?= base_url() ?>app-assets/vendors/css/pickers/flatpickr/flatpickr.min.css">
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/hasil-akad.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/hasil-akad.css') ?>">
<?php $GLOBALS['sigapp_hasil_akad_css_loaded'] = true; ?>
<?php $canKeuangan = !function_exists('in_groups') || in_groups(['1', '3']); ?>
<script>
  var csrfName = '<?= csrf_token() ?>';
  var csrfHash = '<?= csrf_hash() ?>';
  var canKeuangan = <?= $canKeuangan ? 'true' : 'false' ?>;
  const dt_proyek = {}
</script>
<!-- /.card-header -->
<div class="app-content content list-hasil-akad-page">
  <div class="content-overlay"></div>
  <div class="header-navbar-shadow"></div>
  <section id="basic-datatable">
    <div class="row">
      <div class="col-12">
        <ul class="nav nav-tabs mb-1" id="hasil-akad-main-tabs" role="tablist">
          <li class="nav-item">
            <a class="nav-link active font-weight-bold" id="tab-nav-kavling" data-toggle="tab" href="#tab-pane-kavling" role="tab">
              <i class="fas fa-home mr-25"></i> List Kavling (Hasil Akad)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link font-weight-bold" id="tab-nav-pengajuan" data-toggle="tab" href="#tab-pane-pengajuan" role="tab">
              <i class="fas fa-file-invoice-dollar mr-25"></i> Daftar Pengajuan &amp; Riwayat
            </a>
          </li>
        </ul>

        <div class="tab-content">
          <!-- TAB 1: LIST KAVLING -->
          <div class="tab-pane show active" id="tab-pane-kavling" role="tabpanel">
            <div class="card">
              <div class="card-header">
                <h5 class="list-hasil-akad-title"><?= $data['title'] ?></h5>
                <div class="list-hasil-akad-divider"></div>
                <div class="list-hasil-akad-filter">
                  <?php if ($canKeuangan): ?>
                  <div class="filter-action">
                    <button type="button" class="btn btn-success waves-effect btn-sm text-uppercase" id="btn-batch-pengajuan">
                      <i class="fas fa-layer-group mr-25"></i> Buat Pengajuan
                    </button>
                  </div>
                  <?php endif; ?>
                  <div class="filter-action">
                    <button type="button" class="btn btn-primary waves-effect btn-sm text-uppercase" data-toggle="modal" data-target="#modal-filter">
                      <i class="fas fa-filter mr-25"></i> Filter Data
                    </button>
                  </div>
                  <div class="filter-action">
                    <button type="button" class="btn btn-outline-secondary waves-effect btn-sm text-uppercase btn-clear-filter">
                      <i class="fas fa-times mr-25"></i> Clear Filter
                    </button>
                  </div>
                  <?php if ($canKeuangan): ?>
                  <div class="filter-action">
                    <a href="<?= base_url('keuangan/hasil-akad/import') ?>" class="btn btn-outline-primary waves-effect btn-sm text-uppercase">
                      <i class="fas fa-upload mr-25"></i> Import Tanggal Cair
                    </a>
                  </div>
                  <?php endif; ?>
                </div>
                <div class="w-100 mt-50" id="active_filter_container" style="display: none;">
                  <div class="text-muted" style="font-size: 0.8rem;">
                    <i class="fas fa-info-circle mr-25"></i> <strong>Filter Aktif:</strong> <span id="active_filter_text"></span>
                  </div>
                </div>
              </div>
            </div>
            <div class="card">
              <div class="card-datatable">
                <table id="data_table_hasil_akad" class="datatables-basic table compact">
                  <thead>
                    <tr>
                      <th></th>
                      <th>No</th>
                      <th>Aksi</th>
                      <th>Tgl Akad</th>
                      <th>Nama Konsumen</th>
                      <th>Blok</th>
                      <th>No Kavling</th>
                      <th>Tipe Rumah</th>
                      <th>Harga Jual</th>
                      <th>KPR (ACC KPR)</th>
                      <th>Pengajuan Pencairan</th>
                      <th>Sudah Cair</th>
                      <th>Sisa</th>
                    </tr>
                  </thead>
                </table>
              </div>
              <div class="hasil-akad-summary" id="hasil_akad_summary" aria-live="polite">
                <div class="divider divider-left">
                  <div class="divider-text">Ringkasan Hasil Filter</div>
                </div>
                <div class="hasil-akad-summary-grid">
                  <div class="hasil-akad-summary-card">
                    <span class="hasil-akad-summary-icon"><i class="fas fa-home"></i></span>
                    <span class="min-width-0">
                      <span class="hasil-akad-summary-label">Jumlah Kavling</span>
                      <span class="hasil-akad-summary-value" id="summary_jumlah_kavling">0</span>
                    </span>
                  </div>
                  <div class="hasil-akad-summary-card">
                    <span class="hasil-akad-summary-icon"><i class="fas fa-tag"></i></span>
                    <span class="min-width-0">
                      <span class="hasil-akad-summary-label">Total Harga Jual</span>
                      <span class="hasil-akad-summary-value" id="summary_total_harga_jual">Rp 0</span>
                    </span>
                  </div>
                  <div class="hasil-akad-summary-card">
                    <span class="hasil-akad-summary-icon"><i class="fas fa-university"></i></span>
                    <span class="min-width-0">
                      <span class="hasil-akad-summary-label">Total ACC KPR</span>
                      <span class="hasil-akad-summary-value" id="summary_total_acc_kpr">Rp 0</span>
                    </span>
                  </div>
                  <div class="hasil-akad-summary-card">
                    <span class="hasil-akad-summary-icon"><i class="fas fa-file-invoice-dollar"></i></span>
                    <span class="min-width-0">
                      <span class="hasil-akad-summary-label">Pengajuan Outstanding</span>
                      <span class="hasil-akad-summary-value text-warning" id="summary_total_pengajuan_outstanding">Rp 0</span>
                    </span>
                  </div>
                  <div class="hasil-akad-summary-card">
                    <span class="hasil-akad-summary-icon"><i class="fas fa-check-circle"></i></span>
                    <span class="min-width-0">
                      <span class="hasil-akad-summary-label">Sudah Cair</span>
                      <span class="hasil-akad-summary-value text-success" id="summary_total_sudah_cair">Rp 0</span>
                    </span>
                  </div>
                  <div class="hasil-akad-summary-card">
                    <span class="hasil-akad-summary-icon"><i class="fas fa-wallet"></i></span>
                    <span class="min-width-0">
                      <span class="hasil-akad-summary-label">Sisa</span>
                      <span class="hasil-akad-summary-value text-danger" id="summary_total_sisa">Rp 0</span>
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- TAB 2: DAFTAR PENGAJUAN BATCH -->
          <div class="tab-pane" id="tab-pane-pengajuan" role="tabpanel">
            <div class="card mb-1">
              <div class="card-header">
                <h5 class="list-hasil-akad-title">Daftar Pengajuan Pencairan Akad &amp; Retensi</h5>
                <div class="list-hasil-akad-divider"></div>
                <div class="list-hasil-akad-filter">
                  <div class="filter-field-sm">
                    <select id="batch_status_filter" class="form-control form-control-sm">
                      <option value="">Semua Status</option>
                      <option value="active">Aktif / Belum Cair</option>
                      <option value="partial">Partial</option>
                      <option value="paid">Lunas</option>
                      <option value="void">Void</option>
                    </select>
                  </div>
                  <div class="filter-field">
                    <input type="text" id="batch_periode_tanggal" class="form-control form-control-sm" placeholder="Filter Tanggal Pengajuan" autocomplete="off">
                  </div>
                  <div class="filter-action">
                    <button type="button" class="btn btn-outline-secondary btn-sm text-uppercase" id="btn-clear-filter-batch">
                      <i class="fas fa-times mr-25"></i> Reset
                    </button>
                  </div>
                  <div class="filter-action">
                    <button type="button" class="btn btn-primary btn-sm text-uppercase" id="btn-refresh-batch">
                      <i class="fas fa-sync-alt mr-25"></i> Refresh
                    </button>
                  </div>
                </div>
              </div>
            </div>
            <div class="card">
              <div class="card-datatable">
                <table id="data_table_pengajuan_batch" class="datatables-basic table compact w-100">
                  <thead>
                    <tr>
                      <th class="text-center" style="width: 4%;">No</th>
                      <th class="text-left" style="width: 18%;">No. Pengajuan</th>
                      <th class="text-left" style="width: 30%;">Kavling &amp; Item Diajukan</th>
                      <th class="text-right" style="width: 10%;">Total Pengajuan</th>
                      <th class="text-right" style="width: 9%;">Sudah Cair</th>
                      <th class="text-right" style="width: 9%;">Sisa</th>
                      <th class="text-center" style="width: 8%;">Status</th>
                      <th class="text-center" style="min-width: 160px; width: 12%;">Aksi</th>
                    </tr>
                  </thead>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- Modal Filter -->
<div class="modal modal-slide-in fade" id="modal-filter">
  <div class="modal-dialog sidebar-sm">
    <form class="add-new-record modal-content pt-0">
      <button type="button" class="close" data-dismiss="modal" aria-label="Close">x</button>
      <div class="modal-header mb-1">
        <h5 class="modal-title" id="exampleModalLabel">Filter Data</h5>
      </div>
      <div class="modal-body flex-grow-1">
        <div class="form-group">
          <label class="form-label">Jenis Tanggal</label>
          <select id="jenis_tanggal" name="jenis_tanggal" class="form-control">
            <option value="tanggal_pengajuan">Tanggal Pengajuan Pencairan</option>
            <option value="tanggal_akad" selected>Tanggal Akad</option>
            <option value="tanggal_pencairan">Tanggal Pencairan Hasil Akad &amp; Retensi</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Periode Tanggal</label>
          <input type="text" id="periode_tanggal" class="form-control" placeholder="Pilih Periode" autocomplete="off">
        </div>
        <div class="form-group">
          <label class="form-label">Cluster</label>
          <select disabled id="id_cluster" name="id_cluster" class="select2 form-control"></select>
        </div>
        <div class="form-group">
          <label class="form-label">Blok / Jalan</label>
          <select disabled id="id_jalan" name="id_jalan" class="select2 form-control"></select>
        </div>
        <div class="form-group">
          <label class="form-label">Status Pencairan</label>
          <select id="status_cair" name="status_cair" class="form-control">
            <option value="belum_cair" selected>Belum Cair</option>
            <option value="sudah_cair">Sudah Cair</option>
            <option value="">Semua</option>
          </select>
        </div>
        <button type="button" id="btn_draw" class="btn btn-primary btn-block waves-effect text-uppercase mt-2" data-dismiss="modal">
          <i class="fas fa-filter mr-25"></i> Terapkan Filter
        </button>
        <button type="button" class="btn btn-outline-secondary btn-block waves-effect text-uppercase mt-1 btn-clear-filter" data-dismiss="modal">
          <i class="fas fa-times mr-25"></i> Clear Filter
        </button>
      </div>
    </form>
  </div>
</div>

<?= view('keuangan/partials/modal_pencairan_akad') ?>
<?= view('keuangan/partials/modal_batch_pengajuan') ?>
<?= view('keuangan/partials/modal_batch_pencairan') ?>
<?= view('keuangan/partials/modal_batch_history') ?>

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

<script src="<?= base_url('assets/js/pencairan-akad-modal.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/pencairan-akad-modal.js') ?>"></script>
<script src="<?= base_url('assets/js/hasil-akad.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/hasil-akad.js') ?>"></script>

<?php
$roleId = 0;
$roleName = '';
if (function_exists('user') && user()) {
    foreach (user()->getRoles() as $key => $val) {
        $roleId = (int) $key;
        $roleName = (string) $val;
        break;
    }
}
$todayDate = date('Y-m-d');
?>

<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/tables/datatable/dataTables.bootstrap4.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/tables/datatable/responsive.bootstrap4.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/tables/datatable/buttons.bootstrap4.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/extensions/sweetalert2.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/forms/select/select2.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/pickers/flatpickr/flatpickr.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/keuangan-cashout-subkon.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/keuangan-cashout-subkon.css') ?>">

<div class="app-content content cashout-subkon-page">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper">
        <div class="cos-page-header">
            <div>
                <div class="cos-page-title-row">
                    <h2 class="content-header-title mb-0"><?= esc($title ?? 'Cashout Subkon') ?></h2>
                    <span class="cos-project-chip">
                        <i class="fas fa-building" aria-hidden="true"></i>
                        <span id="cos-active-project-label">Memuat proyek...</span>
                    </span>
                </div>
                <p class="cos-page-subtitle">
                    Kelola SPK subkontraktor, antrean progres termin 5 tahap, aksi batch, hingga pencairan terintegrasi Cashout Keuangan.
                </p>
            </div>
            <div class="cos-header-actions">
                <a href="<?= site_url('keuangan/sumber-pembayaran') ?>" class="btn btn-outline-secondary" id="cos-link-sumber-pembayaran" hidden>
                    <i class="fas fa-file-invoice-dollar mr-50"></i>Pembayaran Departemen
                </a>
                <a href="<?= site_url('keuangan/cashout') ?>" class="btn btn-outline-primary" id="cos-link-cashout-v2" hidden>
                    <i class="fas fa-cash-register mr-50"></i>Menu Cashout
                </a>
                <button type="button" class="btn btn-outline-secondary" id="btn-refresh-cashout-subkon" title="Muat ulang data">
                    <i class="fas fa-sync-alt"></i><span class="ml-50 d-none d-sm-inline">Refresh</span>
                </button>
                <button type="button" class="btn btn-primary" id="btn-add-cashout-subkon" hidden>
                    <i class="fas fa-plus mr-50"></i>Tambah SPK Subkon
                </button>
            </div>
        </div>

        <!-- Action Queue Pills -->
        <section class="cos-queue-card" aria-label="Antrean aksi termin subkon">
            <div class="cos-queue-header">
                <span class="cos-queue-title"><i class="fas fa-tasks mr-25" aria-hidden="true"></i>Antrean Aksi Termin (Kontrak Berjalan)</span>
                <span class="cos-queue-hint">Klik pill untuk menyaring kontrak berdasarkan tahap termin yang menunggu diproses</span>
            </div>
            <div class="cos-queue-pills" role="group" aria-label="Filter antrean termin">
                <button type="button" class="cos-queue-pill is-active" data-queue="" aria-pressed="true">
                    <span>Semua</span>
                </button>
                <button type="button" class="cos-queue-pill" data-queue="0" aria-pressed="false">
                    <span>Menunggu Kontrabon</span>
                    <span class="cos-queue-count" id="cos-queue-count-0">0</span>
                </button>
                <button type="button" class="cos-queue-pill" data-queue="1" aria-pressed="false">
                    <span>Siap Ajukan SPP</span>
                    <span class="cos-queue-count" id="cos-queue-count-1">0</span>
                </button>
                <button type="button" class="cos-queue-pill" data-queue="2" aria-pressed="false">
                    <span>Perlu Ajukan Direksi</span>
                    <span class="cos-queue-count" id="cos-queue-count-2">0</span>
                </button>
                <button type="button" class="cos-queue-pill" data-queue="3" aria-pressed="false">
                    <span>Siap Cair</span>
                    <span class="cos-queue-count" id="cos-queue-count-3">0</span>
                </button>
                <button type="button" class="cos-queue-pill cos-queue-pill--danger" data-queue="overdue" aria-pressed="false">
                    <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                    <span>Jatuh Tempo Terlewat</span>
                    <span class="cos-queue-count" id="cos-queue-count-overdue">0</span>
                </button>
            </div>
        </section>

        <div id="cos-error-banner" class="alert alert-danger" role="alert" hidden></div>

        <section id="cashout-subkon-list">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                    <div>
                        <h4 class="card-title mb-0">Daftar SPK &amp; Termin Subkon</h4>
                        <small class="text-muted" id="cos-result-meta">Memuat data...</small>
                    </div>
                    <div class="cos-filter-controls">
                        <div class="cos-filter-group">
                            <label for="filter-status">Status Kontrak</label>
                            <select id="filter-status" class="form-control">
                                <option value="">Semua Status Kontrak</option>
                                <option value="0">Berjalan</option>
                                <option value="1">Selesai Penuh</option>
                                <option value="2">Selesai Sebagian / Ganti Subkon</option>
                                <option value="3">Void / Dibatalkan</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div id="cos-active-filter-bar" class="cos-active-filter-bar" aria-live="polite" hidden></div>

                <div class="card-datatable table-responsive cos-table-wrap">
                    <table id="cashout-subkon-table" class="table table-hover w-100">
                        <thead>
                            <tr>
                                <th class="text-center" aria-label="Expand Termin"></th>
                                <th>No. SPK &amp; Tgl Surat</th>
                                <th>Subkon &amp; Proyek / Kavling</th>
                                <th>Ringkasan Nilai</th>
                                <th>Status Kontrak</th>
                                <th>Aksi Kontrak</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</div>

<script src="<?= base_url('app-assets/vendors/js/vendors.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/datatables.bootstrap4.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/dataTables.responsive.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/responsive.bootstrap4.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/datatables.buttons.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/dataTables.rowGroup.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/pickers/flatpickr/flatpickr.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/extensions/sweetalert2.all.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/forms/select/select2.full.min.js') ?>"></script>

<script>
window.KEUANGAN_CASHOUT_SUBKON_CONFIG = <?= json_encode([
    'roleId'   => $roleId,
    'roleName' => $roleName,
    'today'    => $todayDate,
    'csrfName' => csrf_token(),
    'csrfHash' => csrf_hash(),
    'urls'     => [
        'meta'             => site_url('api/keuangan/cashout-subkon/meta'),
        'list'             => site_url('cashout/subkon/list') . '?format=raw',
        'detailList'       => site_url('cashout/subkon/detail-list') . '?format=raw',
        'kontrabon'        => site_url('api/keuangan/cashout-subkon/kontrabon'),
        'ajukanSpp'        => site_url('api/keuangan/cashout-subkon/ajukan-spp'),
        'ajukanDireksi'    => site_url('api/keuangan/cashout-subkon/ajukan-direksi'),
        'revertStatus'     => site_url('api/keuangan/cashout-subkon/revert-status'),
        'closeContract'    => site_url('api/keuangan/cashout-subkon/close'),
        'cashoutV2'        => site_url('keuangan/cashout'),
        'sumberPembayaran' => site_url('keuangan/sumber-pembayaran'),
    ],
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>

<?= $this->include('siteplan/cashout_subkon') ?>

<script src="<?= base_url('assets/js/keuangan-cashout-subkon.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/keuangan-cashout-subkon.js') ?>"></script>

<?php
$metaData      = is_array($meta ?? null) ? $meta : [];
$proyekList    = is_array($metaData['proyek_list'] ?? null) ? $metaData['proyek_list'] : [];
$targetOptions = is_array($metaData['target_type_options'] ?? null) ? $metaData['target_type_options'] : [];
$statusOptions = is_array($metaData['status_options'] ?? null) ? $metaData['status_options'] : [];
$activeProject = $metaData['active_project'] ?? null;
$activeId      = (int) ($activeProject['id'] ?? ($active_project->id_proyek ?? 0));
$activeName    = (string) ($activeProject['name'] ?? ($active_project->nama_proyek ?? ''));
$permissions   = is_array($metaData['permissions'] ?? null) ? $metaData['permissions'] : [];
$canCreate       = ! empty($permissions['can_create']);
$canEditCoa      = ! empty($permissions['can_edit_coa']);
$canVoid         = ! empty($permissions['can_void']);
$todayDate       = date('Y-m-d');
$defaultDateFrom = date('Y-m-01');
$defaultDateTo   = date('Y-m-t');
?>

<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/extensions/sweetalert2.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/forms/select/select2.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/keuangan-cashout.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/keuangan-cashout.css') ?>">

<div class="app-content content keuangan-cashout-page">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper">
        <div class="kco-page-header">
            <div>
                <h2 class="content-header-title mb-0"><?= esc($title ?? 'Cashout Keuangan') ?></h2>
                <p class="kco-page-subtitle">
                    Kelola transaksi pengeluaran proyek untuk multi-kavling maupun biaya umum dengan alokasi COA, tautan pembayaran departemen, dan lampiran bukti.
                </p>
            </div>
            <div class="kco-header-actions">
                <a href="<?= base_url('keuangan/sumber-pembayaran') ?>" class="btn btn-outline-secondary" id="kco-link-sumber">
                    <i class="fas fa-file-invoice-dollar mr-50"></i>Pembayaran Departemen
                </a>
                <a href="<?= base_url('keuangan/laporan-cashout') ?>" class="btn btn-outline-primary" id="kco-link-laporan">
                    <i class="fas fa-chart-bar mr-50"></i>Laporan Cashout
                </a>
                <?php if ($canCreate): ?>
                    <button type="button" class="btn btn-primary" id="kco-btn-create">
                        <i class="fas fa-plus mr-50"></i>Input Cashout
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div id="kco-error-banner" class="alert alert-danger" role="alert" hidden></div>

        <!-- 4 KPI Summary Cards -->
        <div class="kco-kpi-grid">
            <div class="kco-kpi-card">
                <span class="kco-kpi-icon"><i class="fas fa-wallet"></i></span>
                <div class="kco-kpi-body">
                    <div class="kco-kpi-label">Total Pengeluaran Aktif</div>
                    <div class="kco-kpi-value" id="kco-kpi-total-paid">Rp 0</div>
                    <div class="kco-kpi-sub" id="kco-kpi-project-label"><?= esc($activeName !== '' ? $activeName : 'Semua Proyek') ?></div>
                </div>
            </div>
            <div class="kco-kpi-card">
                <span class="kco-kpi-icon kco-kpi-icon--success"><i class="fas fa-check-circle"></i></span>
                <div class="kco-kpi-body">
                    <div class="kco-kpi-label">Jumlah Transaksi Aktif</div>
                    <div class="kco-kpi-value" id="kco-kpi-paid-count">0</div>
                    <div class="kco-kpi-sub">Dari <span id="kco-kpi-total-count">0</span> transaksi tercatat</div>
                </div>
            </div>
            <div class="kco-kpi-card">
                <span class="kco-kpi-icon kco-kpi-icon--danger"><i class="fas fa-ban"></i></span>
                <div class="kco-kpi-body">
                    <div class="kco-kpi-label">Total Void</div>
                    <div class="kco-kpi-value" id="kco-kpi-total-void">Rp 0</div>
                    <div class="kco-kpi-sub"><span id="kco-kpi-void-count">0</span> transaksi dibatalkan</div>
                </div>
            </div>
            <div class="kco-kpi-card">
                <span class="kco-kpi-icon kco-kpi-icon--info"><i class="fas fa-layer-group"></i></span>
                <div class="kco-kpi-body">
                    <div class="kco-kpi-label">Ringkasan Target / Filter</div>
                    <div class="kco-kpi-pill-row">
                        <span class="kco-kpi-pill kco-kpi-pill--kavling">Kavling: <strong id="kco-kpi-kavling-count">0</strong></span>
                        <span class="kco-kpi-pill kco-kpi-pill--umum">Umum: <strong id="kco-kpi-umum-count">0</strong></span>
                    </div>
                    <div class="kco-kpi-sub" id="kco-kpi-filter-label">Status: Paid (Aktif)</div>
                </div>
            </div>
        </div>

        <!-- Main Card: Filter + Table + Mobile Cards -->
        <div class="card kco-main-card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                <div>
                    <h4 class="card-title mb-0">Daftar Transaksi Cashout</h4>
                    <small class="text-muted" id="kco-result-meta">Memuat data...</small>
                </div>
            </div>

            <form id="kco-filter-form" class="kco-filter-bar">
                <div class="kco-date-presets" role="group" aria-label="Pintasan periode tanggal">
                    <span class="kco-date-presets-label"><i class="far fa-calendar-alt mr-25" aria-hidden="true"></i>Periode:</span>
                    <button type="button" class="kco-preset-btn" data-preset="7d" aria-pressed="false">7 Hari</button>
                    <button type="button" class="kco-preset-btn is-active" data-preset="1m" aria-pressed="true">1 Bulan</button>
                    <button type="button" class="kco-preset-btn" data-preset="ytd" aria-pressed="false">Tahun Berjalan</button>
                    <button type="button" class="kco-preset-btn" data-preset="all" aria-pressed="false">Semua Periode</button>
                </div>
                <div class="kco-filter-fields">
                    <div class="kco-filter-group">
                        <label for="kco-filter-proyek">Proyek</label>
                        <select id="kco-filter-proyek" class="form-control">
                            <option value="">Semua Proyek</option>
                            <?php foreach ($proyekList as $proyek): ?>
                                <?php $pid = (int) ($proyek['id_proyek'] ?? 0); ?>
                                <option value="<?= $pid ?>" <?= $pid === $activeId ? 'selected' : '' ?>>
                                    <?= esc($proyek['nama_proyek'] ?? ('Proyek #' . $pid)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="kco-filter-group">
                        <label for="kco-filter-cluster">Cluster</label>
                        <select id="kco-filter-cluster" class="form-control" <?= $activeId <= 0 ? 'disabled' : '' ?>>
                            <option value="">Semua Cluster</option>
                        </select>
                    </div>
                    <div class="kco-filter-group">
                        <label for="kco-filter-jalan">Jalan</label>
                        <select id="kco-filter-jalan" class="form-control" <?= $activeId <= 0 ? 'disabled' : '' ?>>
                            <option value="">Semua Jalan</option>
                        </select>
                    </div>
                    <div class="kco-filter-group kco-filter-group--date">
                        <label for="kco-filter-date-from">Dari Tanggal</label>
                        <input type="date" id="kco-filter-date-from" class="form-control" value="<?= esc($defaultDateFrom) ?>">
                    </div>
                    <div class="kco-filter-group kco-filter-group--date">
                        <label for="kco-filter-date-to">Sampai Tanggal</label>
                        <input type="date" id="kco-filter-date-to" class="form-control" value="<?= esc($defaultDateTo) ?>">
                    </div>
                    <div class="kco-filter-group kco-filter-group--coa">
                        <label for="kco-filter-coa">Akun COA</label>
                        <select id="kco-filter-coa" class="form-control">
                            <option value="">Semua Akun COA</option>
                        </select>
                    </div>
                    <div class="kco-filter-group">
                        <label for="kco-filter-target">Jenis Target</label>
                        <select id="kco-filter-target" class="form-control">
                            <option value="">Semua Target</option>
                            <?php foreach ($targetOptions as $opt): ?>
                                <option value="<?= esc($opt['value'] ?? '') ?>">
                                    <?= esc($opt['label'] ?? ($opt['value'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="kco-filter-group">
                        <label for="kco-filter-status">Status</label>
                        <select id="kco-filter-status" class="form-control">
                            <?php if ($statusOptions !== []): ?>
                                <?php foreach ($statusOptions as $opt): ?>
                                    <?php $sVal = (string) ($opt['value'] ?? ''); ?>
                                    <option value="<?= esc($sVal) ?>" <?= $sVal === 'paid' ? 'selected' : '' ?>>
                                        <?= esc($opt['label'] ?? $sVal) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="paid" selected>Paid (Aktif)</option>
                                <option value="void">Void (Dibatalkan)</option>
                                <option value="all">Semua Status</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="kco-filter-group kco-filter-group--search">
                        <label for="kco-filter-search">Pencarian</label>
                        <input type="text" id="kco-filter-search" class="form-control" placeholder="No. voucher, penerima, item, keterangan...">
                    </div>
                </div>
                <div class="kco-filter-actions">
                    <button type="submit" id="kco-btn-apply" class="btn btn-primary btn-sm">
                        <i class="fas fa-filter mr-25"></i>Terapkan
                    </button>
                    <button type="button" id="kco-btn-reset" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-undo mr-25"></i>Reset
                    </button>
                    <button type="button" id="kco-btn-refresh" class="btn btn-outline-primary btn-sm" title="Muat ulang data">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
            </form>

            <div id="kco-loading-bar" class="kco-loading-bar" hidden>
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                <span>Memuat daftar transaksi cashout...</span>
            </div>

            <div class="table-responsive kco-table-wrap">
                <table id="kco-table" class="table table-hover kco-table">
                    <thead>
                        <tr>
                            <th>Voucher &amp; Tanggal</th>
                            <th>Proyek &amp; Item</th>
                            <th>Akun COA</th>
                            <th>Target Alokasi</th>
                            <th>Penerima &amp; Keterangan</th>
                            <th>Sumber &amp; Bukti</th>
                            <th class="text-right">Total Nominal</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="kco-table-body"></tbody>
                </table>
            </div>

            <div id="kco-mobile-list" class="kco-mobile-list" aria-live="polite"></div>

            <div id="kco-empty-state" class="kco-empty-state" hidden></div>
        </div>
    </div>
</div>

<?= view('keuangan/cashout/partials/form_modal', [
    'proyekList' => $proyekList,
    'activeId'   => $activeId,
    'todayDate'  => $todayDate,
]) ?>

<?= view('keuangan/cashout/partials/detail_modal', [
    'canVoid'    => $canVoid,
    'canEditCoa' => $canEditCoa,
]) ?>

<?= view('keuangan/cashout/partials/edit_coa_modal', [
    'proyekList' => $proyekList,
]) ?>

<script src="<?= base_url('app-assets/vendors/js/vendors.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/extensions/sweetalert2.all.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/forms/select/select2.full.min.js') ?>"></script>
<script>
window.KEUANGAN_CASHOUT_CONFIG = <?= json_encode([
    'urls' => [
        'meta'           => base_url('api/keuangan/cashout-v2/meta'),
        'list'           => base_url('api/keuangan/cashout-v2/list'),
        'detail'         => base_url('api/keuangan/cashout-v2/detail'),
        'save'           => base_url('api/keuangan/cashout-v2/save'),
        'updateCoa'      => base_url('api/keuangan/cashout-v2/update-coa'),
        'void'           => base_url('api/keuangan/cashout-v2/void'),
        'kavlingOptions' => base_url('api/keuangan/cashout-v2/kavling-options'),
        'sumberList'     => base_url('api/keuangan/sumber-pembayaran/list'),
        'sumberDetail'   => base_url('api/keuangan/sumber-pembayaran/detail'),
        'sumberPage'     => base_url('keuangan/sumber-pembayaran'),
        'laporanPage'    => base_url('keuangan/laporan-cashout'),
    ],
    'csrfName'      => csrf_token(),
    'csrfHash'      => csrf_hash(),
    'activeProject' => $activeProject,
    'proyekList'    => $proyekList,
    'initialMeta'   => $metaData,
    'permissions'   => [
        'can_view'     => ! empty($permissions['can_view']),
        'can_create'   => $canCreate,
        'can_edit_coa' => $canEditCoa,
        'can_void'     => $canVoid,
        'can_manage'   => ! empty($permissions['can_manage']),
    ],
    'today'           => $todayDate,
    'defaultDateFrom' => $defaultDateFrom,
    'defaultDateTo'   => $defaultDateTo,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= base_url('assets/js/keuangan-cashout.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/keuangan-cashout.js') ?>"></script>

<?php
$metaData         = is_array($meta ?? null) ? $meta : [];
$proyekList       = is_array($metaData['proyek_list'] ?? null) ? $metaData['proyek_list'] : [];
$clusterOptions   = is_array($metaData['cluster_options'] ?? null) ? $metaData['cluster_options'] : [];
$jalanOptions     = is_array($metaData['jalan_options'] ?? null) ? $metaData['jalan_options'] : [];
$departemenList   = is_array($metaData['departemen_list'] ?? null) ? $metaData['departemen_list'] : [];
$statusOptions    = is_array($metaData['status_options'] ?? null) ? $metaData['status_options'] : [];
$activeProject    = $metaData['active_project'] ?? null;
$activeId         = (int) ($activeProject['id'] ?? ($active_project->id_proyek ?? 0));
$activeName       = (string) ($activeProject['name'] ?? ($active_project->nama_proyek ?? ''));
$permissions      = is_array($metaData['permissions'] ?? null) ? $metaData['permissions'] : [];
$canCreateCashout = ! empty($permissions['can_create_cashout']);
$todayDate        = date('Y-m-d');
$defaultDateFrom  = date('Y-m-01');
$defaultDateTo    = date('Y-m-t');
?>

<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/extensions/sweetalert2.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/keuangan-sumber-pembayaran.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/keuangan-sumber-pembayaran.css') ?>">

<div class="app-content content keuangan-sumber-page">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper">
        <div class="ksmb-page-header">
            <div>
                <h2 class="content-header-title mb-0"><?= esc($title ?? 'Pembayaran Departemen') ?></h2>
                <p class="ksmb-page-subtitle">
                    Daftar input pembayaran dari departemen lain sebagai referensi transaksi sebelum dibuatkan Cashout oleh Keuangan.
                </p>
            </div>
            <div class="ksmb-header-actions">
                <?php if ($canCreateCashout): ?>
                    <button type="button" class="btn btn-primary" id="ksmb-btn-batch-cashout" disabled>
                        <i class="fas fa-layer-group mr-50"></i>
                        <span>Buat Cashout dari Pilihan</span>
                        <span class="ksmb-batch-count" id="ksmb-batch-count" hidden>0</span>
                    </button>
                <?php endif; ?>
                <a href="<?= base_url('keuangan/cashout') ?>" class="btn btn-outline-primary" id="ksmb-link-cashout">
                    <i class="fas fa-cash-register mr-50"></i>Menu Cashout
                </a>
            </div>
        </div>

        <div class="ksmb-info-banner" role="note">
            <span class="ksmb-info-banner-icon" aria-hidden="true">
                <i class="fas fa-info-circle"></i>
            </span>
            <div class="ksmb-info-banner-text">
                <strong>Catatan Referensi Keuangan:</strong> Data yang diinput oleh departemen (seperti Produksi) pada halaman ini bersifat <em>read-only</em> dan <strong>belum dihitung sebagai pengeluaran kas</strong> sampai tim Keuangan membuat transaksi <strong>Cashout</strong>.
            </div>
        </div>

        <div id="ksmb-error-banner" class="alert alert-danger" role="alert" hidden></div>

        <!-- 4 KPI Summary Cards -->
        <div class="ksmb-kpi-grid">
            <div class="ksmb-kpi-card">
                <span class="ksmb-kpi-icon"><i class="fas fa-file-invoice-dollar"></i></span>
                <div class="ksmb-kpi-body">
                    <div class="ksmb-kpi-label">Total Input Departemen</div>
                    <div class="ksmb-kpi-value" id="ksmb-kpi-total-nominal">Rp 0</div>
                    <div class="ksmb-kpi-sub"><span id="ksmb-kpi-total-count">0</span> transaksi sumber</div>
                </div>
            </div>
            <div class="ksmb-kpi-card">
                <span class="ksmb-kpi-icon ksmb-kpi-icon--success"><i class="fas fa-check-double"></i></span>
                <div class="ksmb-kpi-body">
                    <div class="ksmb-kpi-label">Sudah Dicashout</div>
                    <div class="ksmb-kpi-value" id="ksmb-kpi-total-covered">Rp 0</div>
                    <div class="ksmb-kpi-sub">Total nominal tercover Cashout</div>
                </div>
            </div>
            <div class="ksmb-kpi-card">
                <span class="ksmb-kpi-icon ksmb-kpi-icon--warning"><i class="fas fa-hourglass-half"></i></span>
                <div class="ksmb-kpi-body">
                    <div class="ksmb-kpi-label">Sisa Belum Dicashout</div>
                    <div class="ksmb-kpi-value" id="ksmb-kpi-total-sisa">Rp 0</div>
                    <div class="ksmb-kpi-sub"><span id="ksmb-kpi-outstanding-count">0</span> item perlu proses</div>
                </div>
            </div>
            <div class="ksmb-kpi-card">
                <span class="ksmb-kpi-icon ksmb-kpi-icon--info"><i class="fas fa-chart-pie"></i></span>
                <div class="ksmb-kpi-body">
                    <div class="ksmb-kpi-label">Breakdown Status</div>
                    <div class="ksmb-kpi-status-row">
                        <span class="ksmb-kpi-pill ksmb-kpi-pill--danger">Belum: <strong id="ksmb-kpi-belum">0</strong></span>
                        <span class="ksmb-kpi-pill ksmb-kpi-pill--warning">Sebagian: <strong id="ksmb-kpi-sebagian">0</strong></span>
                        <span class="ksmb-kpi-pill ksmb-kpi-pill--success">Sudah: <strong id="ksmb-kpi-sudah">0</strong></span>
                    </div>
                    <div class="ksmb-kpi-sub" id="ksmb-kpi-project-label"><?= esc($activeName !== '' ? $activeName : 'Semua Proyek') ?></div>
                </div>
            </div>
        </div>

        <!-- Main Card: Filter + Table -->
        <div class="card ksmb-main-card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                <div>
                    <h4 class="card-title mb-0">Daftar Pembayaran Departemen</h4>
                    <small class="text-muted" id="ksmb-result-meta">Memuat data...</small>
                </div>
                <div class="ksmb-selection-summary" id="ksmb-selection-summary" hidden>
                    <span class="ksmb-selection-pill">
                        <i class="fas fa-check-square mr-25"></i>
                        <span id="ksmb-selection-text">0 item dipilih</span>
                    </span>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="ksmb-btn-clear-selection">
                        <i class="fas fa-times mr-25"></i>Batal Pilih
                    </button>
                </div>
            </div>

            <form id="ksmb-filter-form" class="ksmb-filter-bar">
                <div class="ksmb-date-presets" role="group" aria-label="Pintasan periode tanggal">
                    <span class="ksmb-date-presets-label"><i class="far fa-calendar-alt mr-25" aria-hidden="true"></i>Periode:</span>
                    <button type="button" class="ksmb-preset-btn" data-preset="7d" aria-pressed="false">7 Hari</button>
                    <button type="button" class="ksmb-preset-btn is-active" data-preset="1m" aria-pressed="true">1 Bulan</button>
                    <button type="button" class="ksmb-preset-btn" data-preset="ytd" aria-pressed="false">Tahun Berjalan</button>
                </div>
                <div class="ksmb-filter-fields">
                    <div class="ksmb-filter-group">
                        <label for="ksmb-filter-proyek">Proyek</label>
                        <select id="ksmb-filter-proyek" class="form-control">
                            <option value="">Semua Proyek</option>
                            <?php foreach ($proyekList as $proyek): ?>
                                <?php $pid = (int) ($proyek['id_proyek'] ?? 0); ?>
                                <option value="<?= $pid ?>" <?= $pid === $activeId ? 'selected' : '' ?>>
                                    <?= esc($proyek['nama_proyek'] ?? ('Proyek #' . $pid)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="ksmb-filter-group">
                        <label for="ksmb-filter-cluster">Cluster</label>
                        <select id="ksmb-filter-cluster" class="form-control" <?= $activeId <= 0 ? 'disabled' : '' ?>>
                            <option value="">Semua Cluster</option>
                        </select>
                    </div>
                    <div class="ksmb-filter-group">
                        <label for="ksmb-filter-jalan">Jalan</label>
                        <select id="ksmb-filter-jalan" class="form-control" <?= $activeId <= 0 ? 'disabled' : '' ?>>
                            <option value="">Semua Jalan</option>
                        </select>
                    </div>
                    <div class="ksmb-filter-group">
                        <label for="ksmb-filter-departemen">Departemen</label>
                        <select id="ksmb-filter-departemen" class="form-control">
                            <option value="">Semua Departemen</option>
                            <?php foreach ($departemenList as $dept): ?>
                                <option value="<?= esc($dept['code'] ?? '') ?>">
                                    <?= esc($dept['label'] ?? ($dept['code'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="ksmb-filter-group">
                        <label for="ksmb-filter-status">Status Cashout</label>
                        <select id="ksmb-filter-status" class="form-control">
                            <option value="">Semua Status</option>
                            <?php foreach ($statusOptions as $opt): ?>
                                <option value="<?= esc($opt['value'] ?? '') ?>">
                                    <?= esc($opt['label'] ?? ($opt['value'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="ksmb-filter-group ksmb-filter-group--date">
                        <label for="ksmb-filter-date-from">Dari Tanggal</label>
                        <input type="date" id="ksmb-filter-date-from" class="form-control" value="<?= esc($defaultDateFrom) ?>">
                    </div>
                    <div class="ksmb-filter-group ksmb-filter-group--date">
                        <label for="ksmb-filter-date-to">Sampai Tanggal</label>
                        <input type="date" id="ksmb-filter-date-to" class="form-control" value="<?= esc($defaultDateTo) ?>">
                    </div>
                    <div class="ksmb-filter-group ksmb-filter-group--search">
                        <label for="ksmb-filter-search">Pencarian</label>
                        <input type="text" id="ksmb-filter-search" class="form-control" placeholder="Item, kavling, konsumen, keterangan...">
                    </div>
                </div>
                <div class="ksmb-filter-actions">
                    <button type="submit" id="ksmb-btn-apply" class="btn btn-primary btn-sm">
                        <i class="fas fa-filter mr-25"></i>Terapkan
                    </button>
                    <button type="button" id="ksmb-btn-reset" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-undo mr-25"></i>Reset
                    </button>
                    <button type="button" id="ksmb-btn-refresh" class="btn btn-outline-primary btn-sm" title="Muat ulang data">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
            </form>

            <div id="ksmb-loading-bar" class="ksmb-loading-bar" hidden>
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                <span>Memuat data pembayaran departemen...</span>
            </div>

            <div class="table-responsive ksmb-table-wrap">
                <table id="ksmb-table" class="table table-hover ksmb-table">
                    <thead>
                        <tr>
                            <?php if ($canCreateCashout): ?>
                                <th class="text-center ksmb-col-check">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="ksmb-select-all" aria-label="Pilih semua baris yang tersedia">
                                        <label class="custom-control-label" for="ksmb-select-all"></label>
                                    </div>
                                </th>
                            <?php endif; ?>
                            <th>Tanggal</th>
                            <th>Departemen</th>
                            <th>Proyek &amp; Unit</th>
                            <th>Item &amp; Keterangan</th>
                            <th class="text-right">Nominal Input</th>
                            <th class="text-right">Sudah Dicashout</th>
                            <th class="text-right">Sisa</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="ksmb-table-body"></tbody>
                </table>
            </div>

            <div id="ksmb-mobile-list" class="ksmb-mobile-list" aria-live="polite"></div>

            <div id="ksmb-empty-state" class="ksmb-empty-state" hidden></div>
        </div>
    </div>
</div>

<!-- Modal Detail Sumber Pembayaran Departemen -->
<div class="modal fade" id="modal-sumber-detail" tabindex="-1" role="dialog" aria-labelledby="modal-sumber-detail-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-sumber-detail-title">
                    <span class="detail-title-icon" aria-hidden="true"><i class="fas fa-file-invoice-dollar"></i></span>
                    <span>
                        <span id="ksmb-detail-heading">Detail Pembayaran Departemen</span>
                        <small class="ksmb-modal-subtitle" id="ksmb-detail-subtitle">Rincian referensi sumber dan riwayat Cashout terkait</small>
                    </span>
                </h5>
                <div class="ksmb-modal-header-right">
                    <span id="ksmb-detail-status-badge"></span>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
            <div class="modal-body">
                <div id="ksmb-detail-loading" class="ksmb-loading-bar mb-1" hidden>
                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                    <span>Memuat detail sumber pembayaran...</span>
                </div>

                <div id="ksmb-detail-error" class="alert alert-danger" role="alert" hidden></div>

                <div id="ksmb-detail-content" hidden>
                    <div id="ksmb-detail-mismatch-alert" class="alert alert-warning ksmb-mismatch-alert" role="alert" hidden>
                        <i class="fas fa-exclamation-triangle mr-50"></i>
                        <div>
                            <strong>Perhatian Selisih Nominal Snapshot:</strong> Nominal sumber departemen saat ini berbeda dengan nominal snapshot saat transaksi Cashout sebelumnya dibuat. Harap tinjau riwayat Cashout di bawah ini sebelum membuat Cashout baru.
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Informasi Sumber Departemen</div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-row">
                                        <div class="info-label">Departemen &amp; Tipe Sumber</div>
                                        <div class="info-value" id="ksmb-detail-dept">-</div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Tanggal Pembayaran</div>
                                        <div class="info-value" id="ksmb-detail-tanggal">-</div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Proyek</div>
                                        <div class="info-value" id="ksmb-detail-proyek">-</div>
                                    </div>
                                    <div class="info-row mb-md-0">
                                        <div class="info-label">Kavling / Konsumen</div>
                                        <div class="info-value" id="ksmb-detail-kavling">-</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-row">
                                        <div class="info-label">Item Pembayaran</div>
                                        <div class="info-value" id="ksmb-detail-item">-</div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Diinput Oleh</div>
                                        <div class="info-value" id="ksmb-detail-creator">-</div>
                                    </div>
                                    <div class="info-row mb-0">
                                        <div class="info-label">Keterangan</div>
                                        <div class="info-value" id="ksmb-detail-keterangan">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Ringkasan Nominal &amp; Status Coverage</div>
                            </div>
                            <div class="ksmb-detail-stats">
                                <div class="ksmb-detail-stat">
                                    <div class="ksmb-detail-stat-label">Nominal Input Departemen</div>
                                    <div class="ksmb-detail-stat-value" id="ksmb-detail-nominal">Rp 0</div>
                                </div>
                                <div class="ksmb-detail-stat ksmb-detail-stat--success">
                                    <div class="ksmb-detail-stat-label">Sudah Dicashout</div>
                                    <div class="ksmb-detail-stat-value" id="ksmb-detail-covered">Rp 0</div>
                                </div>
                                <div class="ksmb-detail-stat ksmb-detail-stat--warning">
                                    <div class="ksmb-detail-stat-label">Sisa Belum Dicashout</div>
                                    <div class="ksmb-detail-stat-value" id="ksmb-detail-sisa">Rp 0</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-0">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Riwayat Cashout Terkait</div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover ksmb-linked-table" id="ksmb-detail-linked-table">
                                    <thead>
                                        <tr>
                                            <th>No. Voucher</th>
                                            <th>Tanggal Bayar</th>
                                            <th class="text-right">Nominal Dicover</th>
                                            <th class="text-right">Nominal Snapshot</th>
                                            <th class="text-center">Kesesuaian</th>
                                        </tr>
                                    </thead>
                                    <tbody id="ksmb-detail-linked-body"></tbody>
                                </table>
                            </div>
                            <div id="ksmb-detail-linked-empty" class="ksmb-linked-empty" hidden>
                                <i class="fas fa-receipt mr-50"></i>Belum ada transaksi Cashout yang terhubung ke item pembayaran ini.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <small class="text-muted">Sumber departemen bersifat read-only; perubahan nominal sumber dilakukan di modul departemen asal.</small>
                <div class="d-flex align-items-center" style="gap: .5rem;">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
                    <?php if ($canCreateCashout): ?>
                        <a href="<?= base_url('keuangan/cashout') ?>" class="btn btn-primary" id="ksmb-detail-btn-cashout" hidden>
                            <i class="fas fa-plus-circle mr-50"></i>Buat Cashout dari ini
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('app-assets/vendors/js/vendors.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/extensions/sweetalert2.all.min.js') ?>"></script>
<script>
window.KEUANGAN_SUMBER_CONFIG = <?= json_encode([
    'urls' => [
        'meta'    => base_url('api/keuangan/sumber-pembayaran/meta'),
        'list'    => base_url('api/keuangan/sumber-pembayaran/list'),
        'detail'  => base_url('api/keuangan/sumber-pembayaran/detail'),
        'cashout' => base_url('keuangan/cashout'),
    ],
    'csrfName'         => csrf_token(),
    'csrfHash'         => csrf_hash(),
    'activeProject'    => $activeProject,
    'proyekList'       => $proyekList,
    'clusterOptions'   => $clusterOptions,
    'jalanOptions'     => $jalanOptions,
    'departemenList'   => $departemenList,
    'statusOptions'    => $statusOptions,
    'canCreateCashout' => $canCreateCashout,
    'today'            => $todayDate,
    'defaultDateFrom'  => $defaultDateFrom,
    'defaultDateTo'    => $defaultDateTo,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= base_url('assets/js/keuangan-sumber-pembayaran.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/keuangan-sumber-pembayaran.js') ?>"></script>

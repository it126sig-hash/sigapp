<?php
$metaData         = is_array($meta ?? null) ? $meta : [];
$proyekList       = is_array($metaData['proyek_list'] ?? null) ? $metaData['proyek_list'] : [];
$coaOptions       = is_array($metaData['coa_options'] ?? null) ? $metaData['coa_options'] : [];
$clusterOptions   = is_array($metaData['cluster_options'] ?? null) ? $metaData['cluster_options'] : [];
$jalanOptions     = is_array($metaData['jalan_options'] ?? null) ? $metaData['jalan_options'] : [];
$departemenList   = is_array($metaData['departemen_list'] ?? null) ? $metaData['departemen_list'] : [];
$targetTypeOpts   = is_array($metaData['target_type_options'] ?? null) ? $metaData['target_type_options'] : [
    ['value' => 'all', 'label' => 'Semua Target'],
    ['value' => 'kavling', 'label' => 'Per Kavling'],
    ['value' => 'umum', 'label' => 'Biaya Umum Proyek'],
];
$belumStatusOpts  = is_array($metaData['belum_dicashout_status_options'] ?? null) ? $metaData['belum_dicashout_status_options'] : [
    ['value' => 'belum_tuntas', 'label' => 'Belum Tuntas (Belum & Sebagian)'],
    ['value' => 'belum_dicashout', 'label' => 'Belum Dicashout'],
    ['value' => 'sebagian', 'label' => 'Sebagian'],
    ['value' => 'all', 'label' => 'Semua Status'],
];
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
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/forms/select/select2.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/keuangan-laporan-cashout.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/keuangan-laporan-cashout.css') ?>">

<div class="app-content content keuangan-laporan-cashout-page">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper">
        <!-- Page Header -->
        <div class="klc-page-header">
            <div>
                <h2 class="content-header-title mb-0"><?= esc($title ?? 'Laporan Cashout') ?></h2>
                <p class="klc-page-subtitle">
                    Ringkasan realisasi Cashout per akun COA, perbandingan Biaya Kavling vs Biaya Umum, dan monitoring pembayaran departemen yang belum dicashout.
                </p>
            </div>
            <div class="klc-header-actions">
                <a href="<?= base_url('keuangan/cashout') ?>" class="btn btn-primary" id="klc-link-cashout">
                    <i class="fas fa-cash-register mr-50"></i>Menu Cashout
                </a>
                <a href="<?= base_url('keuangan/sumber-pembayaran') ?>" class="btn btn-outline-primary" id="klc-link-sumber">
                    <i class="fas fa-file-invoice-dollar mr-50"></i>Pembayaran Departemen
                </a>
                <a href="<?= base_url('cashout/kavling') ?>" class="btn btn-outline-secondary" id="klc-link-kavling">
                    <i class="fas fa-th-list mr-50"></i>Rekap per Kavling
                </a>
            </div>
        </div>

        <!-- Global Filter Bar -->
        <div class="card klc-global-filter-card">
            <div class="card-body">
                <form id="klc-global-filter-form" class="klc-global-filter-form">
                    <div class="klc-date-presets" role="group" aria-label="Pintasan periode tanggal">
                        <span class="klc-date-presets-label"><i class="far fa-calendar-alt mr-25" aria-hidden="true"></i>Periode:</span>
                        <button type="button" class="klc-preset-btn" data-preset="7d" aria-pressed="false">7 Hari</button>
                        <button type="button" class="klc-preset-btn is-active" data-preset="1m" aria-pressed="true">1 Bulan</button>
                        <button type="button" class="klc-preset-btn" data-preset="ytd" aria-pressed="false">Tahun Berjalan</button>
                    </div>
                    <div class="klc-filter-fields">
                        <div class="klc-filter-group klc-filter-group--proyek">
                            <label for="klc-filter-proyek">Proyek</label>
                            <select id="klc-filter-proyek" class="form-control">
                                <option value="">Semua Proyek</option>
                                <?php foreach ($proyekList as $proyek): ?>
                                    <?php $pid = (int) ($proyek['id_proyek'] ?? 0); ?>
                                    <option value="<?= $pid ?>" <?= $pid === $activeId ? 'selected' : '' ?>>
                                        <?= esc($proyek['nama_proyek'] ?? ('Proyek #' . $pid)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="klc-filter-group">
                            <label for="klc-filter-cluster">Cluster</label>
                            <select id="klc-filter-cluster" class="form-control" <?= $activeId <= 0 ? 'disabled' : '' ?>>
                                <option value="">Semua Cluster</option>
                                <?php if ($activeId > 0): ?>
                                    <?php foreach ($clusterOptions as $cl): ?>
                                        <option value="<?= (int) ($cl['id_cluster'] ?? 0) ?>">
                                            <?= esc($cl['nama_cluster'] ?? '') ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="klc-filter-group">
                            <label for="klc-filter-jalan">Jalan</label>
                            <select id="klc-filter-jalan" class="form-control" <?= $activeId <= 0 ? 'disabled' : '' ?>>
                                <option value="">Semua Jalan</option>
                                <?php if ($activeId > 0): ?>
                                    <?php foreach ($jalanOptions as $jl): ?>
                                        <option value="<?= (int) ($jl['id_jalan'] ?? 0) ?>">
                                            <?= esc($jl['nama_jalan'] ?? '') ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="klc-filter-group klc-filter-group--date">
                            <label for="klc-filter-date-from">Dari Tanggal</label>
                            <input type="date" id="klc-filter-date-from" class="form-control" value="<?= esc($defaultDateFrom) ?>">
                        </div>
                        <div class="klc-filter-group klc-filter-group--date">
                            <label for="klc-filter-date-to">Sampai Tanggal</label>
                            <input type="date" id="klc-filter-date-to" class="form-control" value="<?= esc($defaultDateTo) ?>">
                        </div>
                    </div>
                    <div class="klc-filter-actions">
                        <button type="submit" id="klc-btn-apply-global" class="btn btn-primary btn-sm">
                            <i class="fas fa-filter mr-25"></i>Terapkan
                        </button>
                        <button type="button" id="klc-btn-reset-global" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-undo mr-25"></i>Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div id="klc-error-banner" class="alert alert-danger" role="alert" hidden></div>

        <!-- Main Card with 3 Bootstrap Tabs -->
        <div class="card klc-main-card">
            <div class="klc-tabs-header">
                <ul class="nav nav-tabs klc-nav-tabs" id="klc-tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a class="nav-link active" id="klc-tab-coa" data-toggle="tab" href="#klc-pane-coa" data-tab-key="coa" role="tab" aria-controls="klc-pane-coa" aria-selected="true">
                            <i class="fas fa-sitemap"></i>
                            <span>Cashout per COA</span>
                            <span class="klc-tab-count" id="klc-tab-count-coa">0</span>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" id="klc-tab-kvu" data-toggle="tab" href="#klc-pane-kvu" data-tab-key="kvu" role="tab" aria-controls="klc-pane-kvu" aria-selected="false">
                            <i class="fas fa-balance-scale"></i>
                            <span>Biaya Kavling vs Biaya Umum</span>
                            <span class="klc-tab-count" id="klc-tab-count-kvu">0</span>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" id="klc-tab-belum" data-toggle="tab" href="#klc-pane-belum" data-tab-key="belum" role="tab" aria-controls="klc-pane-belum" aria-selected="false">
                            <i class="fas fa-hourglass-half"></i>
                            <span>Belum Dicashout ke Departemen</span>
                            <span class="klc-tab-count" id="klc-tab-count-belum">0</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="tab-content">
                <!-- TAB 1: Cashout per COA -->
                <div class="tab-pane fade show active" id="klc-pane-coa" role="tabpanel" aria-labelledby="klc-tab-coa">
                    <form id="klc-coa-filter-form" class="klc-subfilter-bar">
                        <div class="klc-filter-fields">
                            <div class="klc-filter-group">
                                <label for="klc-coa-target-type">Jenis Target</label>
                                <select id="klc-coa-target-type" class="form-control">
                                    <?php foreach ($targetTypeOpts as $opt): ?>
                                        <option value="<?= esc($opt['value'] ?? 'all') ?>">
                                            <?= esc($opt['label'] ?? ($opt['value'] ?? '')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="klc-filter-group klc-filter-group--proyek">
                                <label for="klc-coa-filter-id">Akun COA</label>
                                <select id="klc-coa-filter-id" class="form-control">
                                    <option value="">Semua Akun COA</option>
                                    <option value="none">Tanpa COA (Historis)</option>
                                    <?php foreach ($coaOptions as $coa): ?>
                                        <option value="<?= (int) ($coa['id'] ?? 0) ?>">
                                            <?= esc(($coa['no_akun'] ?? '') . ' - ' . ($coa['nama_akun'] ?? '')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="klc-filter-actions">
                            <button type="button" id="klc-coa-btn-refresh" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-sync-alt mr-25"></i>Refresh
                            </button>
                        </div>
                    </form>

                    <div id="klc-coa-loading" class="klc-loading-bar" hidden>
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        <span>Memuat laporan Cashout per COA...</span>
                    </div>

                    <div class="klc-pane-body">
                        <div class="klc-kpi-grid">
                            <div class="klc-kpi-card">
                                <span class="klc-kpi-icon"><i class="fas fa-sitemap"></i></span>
                                <div class="klc-kpi-body">
                                    <div class="klc-kpi-label">Jumlah Akun COA</div>
                                    <div class="klc-kpi-value" id="klc-coa-kpi-count">0</div>
                                    <div class="klc-kpi-sub" id="klc-coa-kpi-project"><?= esc($activeName !== '' ? $activeName : 'Semua Proyek') ?></div>
                                </div>
                            </div>
                            <div class="klc-kpi-card">
                                <span class="klc-kpi-icon klc-kpi-icon--info"><i class="fas fa-home"></i></span>
                                <div class="klc-kpi-body">
                                    <div class="klc-kpi-label">Total Biaya Kavling</div>
                                    <div class="klc-kpi-value" id="klc-coa-kpi-kavling">Rp 0</div>
                                    <div class="klc-kpi-sub">Alokasi per unit kavling</div>
                                </div>
                            </div>
                            <div class="klc-kpi-card">
                                <span class="klc-kpi-icon klc-kpi-icon--warning"><i class="fas fa-building"></i></span>
                                <div class="klc-kpi-body">
                                    <div class="klc-kpi-label">Total Biaya Umum</div>
                                    <div class="klc-kpi-value" id="klc-coa-kpi-umum">Rp 0</div>
                                    <div class="klc-kpi-sub">Operasional / non-kavling</div>
                                </div>
                            </div>
                            <div class="klc-kpi-card">
                                <span class="klc-kpi-icon klc-kpi-icon--success"><i class="fas fa-coins"></i></span>
                                <div class="klc-kpi-body">
                                    <div class="klc-kpi-label">Grand Total Cashout</div>
                                    <div class="klc-kpi-value" id="klc-coa-kpi-grand">Rp 0</div>
                                    <div class="klc-kpi-sub"><span id="klc-coa-kpi-trx">0</span> transaksi</div>
                                </div>
                            </div>
                        </div>

                        <div class="klc-table-card">
                            <div class="table-responsive">
                                <table id="klc-table-coa" class="table table-hover klc-table">
                                    <thead>
                                        <tr>
                                            <th>No. Akun</th>
                                            <th>Nama Akun &amp; Tipe</th>
                                            <th class="text-right">Transaksi</th>
                                            <th class="text-right">Biaya Kavling</th>
                                            <th class="text-right">Biaya Umum</th>
                                            <th class="text-right">Total</th>
                                            <th class="text-right">% dari Grand Total</th>
                                        </tr>
                                    </thead>
                                    <tbody id="klc-coa-tbody"></tbody>
                                    <tfoot id="klc-coa-tfoot" hidden>
                                        <tr>
                                            <td colspan="2">Total</td>
                                            <td class="text-right" id="klc-coa-foot-trx">0</td>
                                            <td class="text-right" id="klc-coa-foot-kavling">Rp 0</td>
                                            <td class="text-right" id="klc-coa-foot-umum">Rp 0</td>
                                            <td class="text-right" id="klc-coa-foot-total">Rp 0</td>
                                            <td class="text-right">100,00%</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div id="klc-coa-empty" class="klc-empty-state" hidden></div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: Biaya Kavling vs Biaya Umum -->
                <div class="tab-pane fade" id="klc-pane-kvu" role="tabpanel" aria-labelledby="klc-tab-kvu">
                    <form id="klc-kvu-filter-form" class="klc-subfilter-bar">
                        <div class="klc-filter-fields">
                            <div class="klc-filter-group klc-filter-group--search">
                                <label for="klc-kvu-search">Pencarian</label>
                                <input type="text" id="klc-kvu-search" class="form-control" placeholder="Kavling, konsumen, voucher, penerima, keterangan...">
                            </div>
                        </div>
                        <div class="klc-filter-actions">
                            <button type="submit" id="klc-kvu-btn-apply" class="btn btn-primary btn-sm">
                                <i class="fas fa-search mr-25"></i>Cari
                            </button>
                            <button type="button" id="klc-kvu-btn-refresh" class="btn btn-outline-primary btn-sm" title="Muat ulang">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                    </form>

                    <div id="klc-kvu-loading" class="klc-loading-bar" hidden>
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        <span>Memuat perbandingan Biaya Kavling vs Biaya Umum...</span>
                    </div>

                    <div class="klc-pane-body">
                        <div class="klc-kpi-grid klc-kpi-grid--3">
                            <div class="klc-kpi-card">
                                <span class="klc-kpi-icon klc-kpi-icon--info"><i class="fas fa-home"></i></span>
                                <div class="klc-kpi-body">
                                    <div class="klc-kpi-label">Total Biaya Kavling</div>
                                    <div class="klc-kpi-value" id="klc-kvu-kpi-kavling">Rp 0</div>
                                    <div class="klc-kpi-sub">
                                        <span id="klc-kvu-kpi-kavling-pct">0%</span> · <span id="klc-kvu-kpi-kavling-count">0</span> kavling
                                    </div>
                                </div>
                            </div>
                            <div class="klc-kpi-card">
                                <span class="klc-kpi-icon klc-kpi-icon--warning"><i class="fas fa-building"></i></span>
                                <div class="klc-kpi-body">
                                    <div class="klc-kpi-label">Total Biaya Umum</div>
                                    <div class="klc-kpi-value" id="klc-kvu-kpi-umum">Rp 0</div>
                                    <div class="klc-kpi-sub">
                                        <span id="klc-kvu-kpi-umum-pct">0%</span> · <span id="klc-kvu-kpi-umum-count">0</span> transaksi umum
                                    </div>
                                </div>
                            </div>
                            <div class="klc-kpi-card">
                                <span class="klc-kpi-icon klc-kpi-icon--success"><i class="fas fa-coins"></i></span>
                                <div class="klc-kpi-body">
                                    <div class="klc-kpi-label">Grand Total Cashout</div>
                                    <div class="klc-kpi-value" id="klc-kvu-kpi-grand">Rp 0</div>
                                    <div class="klc-kpi-sub">Akumulasi Biaya Kavling + Umum</div>
                                </div>
                            </div>
                        </div>

                        <!-- Banner Rekonsiliasi Ledger -->
                        <div id="klc-ledger-check" class="klc-ledger-banner" role="status">
                            <div class="klc-ledger-metrics">
                                <div>
                                    <span class="klc-ledger-metric-label">Grand Total Laporan</span>
                                    <span class="klc-ledger-metric-val" id="klc-ledger-grand">Rp 0</span>
                                </div>
                                <div>
                                    <span class="klc-ledger-metric-label">Total Ledger Cashout</span>
                                    <span class="klc-ledger-metric-val" id="klc-ledger-total">Rp 0</span>
                                </div>
                                <div>
                                    <span class="klc-ledger-metric-label">Selisih</span>
                                    <span class="klc-ledger-metric-val" id="klc-ledger-selisih">Rp 0</span>
                                </div>
                            </div>
                            <div>
                                <span class="klc-badge klc-badge--neutral" id="klc-ledger-badge">Menunggu data...</span>
                            </div>
                            <small class="klc-ledger-note" id="klc-ledger-note" hidden></small>
                        </div>

                        <!-- Section 1: Rekap Biaya per Kavling -->
                        <div class="divider divider-left mt-1 mb-1">
                            <div class="divider-text">Rekap Biaya per Kavling</div>
                        </div>

                        <div class="klc-table-card mb-2">
                            <div class="table-responsive">
                                <table id="klc-table-kvu-kavling" class="table table-hover klc-table">
                                    <thead>
                                        <tr>
                                            <th>Cluster / Jalan / No. Kavling</th>
                                            <th>Konsumen</th>
                                            <th class="text-right">Jumlah Transaksi</th>
                                            <th class="text-right">Total Nominal</th>
                                        </tr>
                                    </thead>
                                    <tbody id="klc-kvu-kavling-tbody"></tbody>
                                    <tfoot id="klc-kvu-kavling-tfoot" hidden>
                                        <tr>
                                            <td colspan="2">Total Biaya per Kavling</td>
                                            <td class="text-right" id="klc-kvu-kavling-foot-trx">0</td>
                                            <td class="text-right" id="klc-kvu-kavling-foot-total">Rp 0</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div id="klc-kvu-kavling-empty" class="klc-empty-state" hidden></div>
                        </div>

                        <!-- Section 2: Rincian Biaya Umum Proyek -->
                        <div class="divider divider-left mt-1 mb-1">
                            <div class="divider-text">Rincian Biaya Umum Proyek (Tanpa Kavling)</div>
                        </div>

                        <div class="klc-table-card">
                            <div class="table-responsive">
                                <table id="klc-table-kvu-umum" class="table table-hover klc-table">
                                    <thead>
                                        <tr>
                                            <th>No. Voucher</th>
                                            <th>Tanggal</th>
                                            <th>Proyek</th>
                                            <th>Item &amp; COA</th>
                                            <th>Penerima &amp; Keterangan</th>
                                            <th class="text-right">Nominal</th>
                                        </tr>
                                    </thead>
                                    <tbody id="klc-kvu-umum-tbody"></tbody>
                                    <tfoot id="klc-kvu-umum-tfoot" hidden>
                                        <tr>
                                            <td colspan="5">Total Biaya Umum Proyek</td>
                                            <td class="text-right" id="klc-kvu-umum-foot-total">Rp 0</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div id="klc-kvu-umum-empty" class="klc-empty-state" hidden></div>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: Belum Dicashout ke Departemen -->
                <div class="tab-pane fade" id="klc-pane-belum" role="tabpanel" aria-labelledby="klc-tab-belum">
                    <form id="klc-belum-filter-form" class="klc-subfilter-bar">
                        <div class="klc-filter-fields">
                            <div class="klc-filter-group">
                                <label for="klc-belum-departemen">Departemen</label>
                                <select id="klc-belum-departemen" class="form-control">
                                    <option value="">Semua Departemen</option>
                                    <?php foreach ($departemenList as $dept): ?>
                                        <option value="<?= esc($dept['code'] ?? '') ?>">
                                            <?= esc($dept['label'] ?? ($dept['code'] ?? '')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="klc-filter-group">
                                <label for="klc-belum-status">Status</label>
                                <select id="klc-belum-status" class="form-control">
                                    <?php foreach ($belumStatusOpts as $opt): ?>
                                        <?php $val = (string) ($opt['value'] ?? ''); ?>
                                        <option value="<?= esc($val) ?>" <?= $val === 'belum_tuntas' ? 'selected' : '' ?>>
                                            <?= esc($opt['label'] ?? $val) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="klc-filter-group klc-filter-group--search">
                                <label for="klc-belum-search">Pencarian</label>
                                <input type="text" id="klc-belum-search" class="form-control" placeholder="Item, kavling, konsumen, keterangan...">
                            </div>
                        </div>
                        <div class="klc-filter-actions">
                            <button type="submit" id="klc-belum-btn-apply" class="btn btn-primary btn-sm">
                                <i class="fas fa-search mr-25"></i>Cari
                            </button>
                            <button type="button" id="klc-belum-btn-refresh" class="btn btn-outline-primary btn-sm" title="Muat ulang">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                    </form>

                    <div id="klc-belum-loading" class="klc-loading-bar" hidden>
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        <span>Memuat daftar pembayaran departemen...</span>
                    </div>

                    <div class="klc-pane-body">
                        <div class="klc-kpi-grid">
                            <div class="klc-kpi-card">
                                <span class="klc-kpi-icon"><i class="fas fa-file-invoice-dollar"></i></span>
                                <div class="klc-kpi-body">
                                    <div class="klc-kpi-label">Total Input Departemen</div>
                                    <div class="klc-kpi-value" id="klc-belum-kpi-nominal">Rp 0</div>
                                    <div class="klc-kpi-sub"><span id="klc-belum-kpi-count">0</span> item tercatat</div>
                                </div>
                            </div>
                            <div class="klc-kpi-card">
                                <span class="klc-kpi-icon klc-kpi-icon--success"><i class="fas fa-check-double"></i></span>
                                <div class="klc-kpi-body">
                                    <div class="klc-kpi-label">Sudah Dicashout</div>
                                    <div class="klc-kpi-value" id="klc-belum-kpi-covered">Rp 0</div>
                                    <div class="klc-kpi-sub">Total nominal tercover</div>
                                </div>
                            </div>
                            <div class="klc-kpi-card">
                                <span class="klc-kpi-icon klc-kpi-icon--warning"><i class="fas fa-hourglass-half"></i></span>
                                <div class="klc-kpi-body">
                                    <div class="klc-kpi-label">Sisa Belum Dicashout</div>
                                    <div class="klc-kpi-value" id="klc-belum-kpi-sisa">Rp 0</div>
                                    <div class="klc-kpi-sub">Outstanding perlu Cashout</div>
                                </div>
                            </div>
                            <div class="klc-kpi-card">
                                <span class="klc-kpi-icon klc-kpi-icon--info"><i class="fas fa-layer-group"></i></span>
                                <div class="klc-kpi-body">
                                    <div class="klc-kpi-label">Jumlah Item</div>
                                    <div class="klc-kpi-status-row">
                                        <span class="klc-kpi-pill klc-kpi-pill--danger">Belum: <strong id="klc-belum-kpi-belum">0</strong></span>
                                        <span class="klc-kpi-pill klc-kpi-pill--warning">Sebagian: <strong id="klc-belum-kpi-sebagian">0</strong></span>
                                        <span class="klc-kpi-pill klc-kpi-pill--success">Sudah: <strong id="klc-belum-kpi-sudah">0</strong></span>
                                    </div>
                                    <div class="klc-kpi-sub" id="klc-belum-kpi-mode-label">Belum Tuntas</div>
                                </div>
                            </div>
                        </div>

                        <div class="klc-table-card">
                            <div class="table-responsive">
                                <table id="klc-table-belum" class="table table-hover klc-table">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Departemen</th>
                                            <th>Proyek &amp; Kavling/Konsumen</th>
                                            <th>Item &amp; Keterangan</th>
                                            <th class="text-right">Nominal Input</th>
                                            <th class="text-right">Sudah Dicover</th>
                                            <th class="text-right">Sisa</th>
                                            <th>Status</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="klc-belum-tbody"></tbody>
                                    <tfoot id="klc-belum-tfoot" hidden>
                                        <tr>
                                            <td colspan="4">Total</td>
                                            <td class="text-right" id="klc-belum-foot-nominal">Rp 0</td>
                                            <td class="text-right" id="klc-belum-foot-covered">Rp 0</td>
                                            <td class="text-right" id="klc-belum-foot-sisa">Rp 0</td>
                                            <td colspan="2"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div id="klc-belum-empty" class="klc-empty-state" hidden></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= view('keuangan/laporan_cashout/partials/transaksi_modal') ?>

<script src="<?= base_url('app-assets/vendors/js/vendors.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/extensions/sweetalert2.all.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/forms/select/select2.full.min.js') ?>"></script>
<script>
window.KEUANGAN_LAPORAN_CASHOUT_CONFIG = <?= json_encode([
    'urls' => [
        'meta'           => base_url('api/keuangan/laporan-cashout/meta'),
        'perCoa'         => base_url('api/keuangan/laporan-cashout/per-coa'),
        'kavlingVsUmum'  => base_url('api/keuangan/laporan-cashout/kavling-vs-umum'),
        'belumDicashout' => base_url('api/keuangan/laporan-cashout/belum-dicashout'),
        'transaksi'      => base_url('api/keuangan/laporan-cashout/transaksi'),
        'cashout'        => base_url('keuangan/cashout'),
    ],
    'csrfName'          => csrf_token(),
    'csrfHash'          => csrf_hash(),
    'activeProject'     => $activeProject,
    'proyekList'        => $proyekList,
    'coaOptions'        => $coaOptions,
    'clusterOptions'    => $clusterOptions,
    'jalanOptions'      => $jalanOptions,
    'departemenList'    => $departemenList,
    'canCreateCashout'  => $canCreateCashout,
    'today'             => $todayDate,
    'defaultDateFrom'   => $defaultDateFrom,
    'defaultDateTo'     => $defaultDateTo,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= base_url('assets/js/keuangan-laporan-cashout.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/keuangan-laporan-cashout.js') ?>"></script>

<?php
$metaData       = is_array($meta ?? null) ? $meta : [];
$activeProject  = $metaData['active_project'] ?? null;
$activeProyekId = isset($activeProject['id']) ? (int) $activeProject['id'] : ($activeProyek ? (int) $activeProyek->id_proyek : 0);
$activeProyekNm = (string) ($activeProject['name'] ?? ($activeProyek->nama_proyek ?? 'Semua Proyek'));
$proyekList     = $metaData['proyek_list'] ?? [];
$clusterOptions = $metaData['cluster_options'] ?? [];
$jalanOptions   = $metaData['jalan_options'] ?? [];
$statusOptions  = $metaData['status_options'] ?? [];
$permissions    = $metaData['permissions'] ?? ['can_view' => true, 'can_export' => true];
$canExport      = ! empty($permissions['can_export']);
?>
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/tables/datatable/dataTables.bootstrap4.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/tables/datatable/responsive.bootstrap4.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/extensions/sweetalert2.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/laporan-cash-in-out-kavling.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/laporan-cash-in-out-kavling.css') ?>">

<div class="app-content content kavling-cashflow-report-page">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>

    <section aria-label="Filter Laporan Summary Cash-In &amp; Cash-Out Kavling">
        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start kavling-cashflow-heading-row">
                    <div>
                        <div class="divider divider-left mb-50">
                            <div class="divider-text px-0"><?= esc($title ?? 'Summary Cash In & Out Kavling') ?></div>
                        </div>
                        <p class="kavling-cashflow-subtitle">
                            Ringkasan pemasukan aktual, pengeluaran proyek per sumber biaya, dan net cash flow tiap kavling.
                        </p>
                    </div>
                    <div class="kavling-cashflow-preset-group" role="group" aria-label="Preset periode cepat">
                        <button type="button" class="kavling-cashflow-preset-btn is-active" data-preset="all">Keseluruhan</button>
                        <button type="button" class="kavling-cashflow-preset-btn" data-preset="month">Bulan Ini</button>
                        <button type="button" class="kavling-cashflow-preset-btn" data-preset="year">Tahun Berjalan</button>
                    </div>
                </div>

                <div class="kavling-cashflow-filter-grid">
                    <div class="kavling-cashflow-filter-field">
                        <label for="filter_proyek">Proyek</label>
                        <select id="filter_proyek" class="form-control">
                            <option value="" <?= $activeProyekId <= 0 ? 'selected' : '' ?>>Semua Proyek</option>
                            <?php foreach ($proyekList as $proyek): ?>
                                <?php $pId = (int) ($proyek['id_proyek'] ?? 0); ?>
                                <option value="<?= $pId ?>" <?= $pId === $activeProyekId ? 'selected' : '' ?>>
                                    <?= esc($proyek['nama_proyek'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="kavling-cashflow-filter-field">
                        <label for="filter_cluster">Cluster</label>
                        <select id="filter_cluster" class="form-control">
                            <option value="">Semua Cluster</option>
                            <?php foreach ($clusterOptions as $cluster): ?>
                                <option value="<?= (int) ($cluster['id_cluster'] ?? 0) ?>" data-proyek="<?= (int) ($cluster['id_proyek'] ?? 0) ?>">
                                    <?= esc($cluster['nama_cluster'] ?? ('Cluster #' . ($cluster['id_cluster'] ?? ''))) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="kavling-cashflow-filter-field">
                        <label for="filter_jalan">Jalan / Blok</label>
                        <select id="filter_jalan" class="form-control">
                            <option value="">Semua Jalan</option>
                            <?php foreach ($jalanOptions as $jalan): ?>
                                <option value="<?= (int) ($jalan['id_jalan'] ?? 0) ?>" data-cluster="<?= (int) ($jalan['id_cluster'] ?? 0) ?>" data-proyek="<?= (int) ($jalan['id_proyek'] ?? 0) ?>">
                                    <?= esc($jalan['nama_jalan'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="kavling-cashflow-filter-field">
                        <label for="filter_status">Status Kavling / Cash Flow</label>
                        <select id="filter_status" class="form-control">
                            <?php foreach ($statusOptions as $opt): ?>
                                <option value="<?= esc($opt['value'] ?? 'all') ?>">
                                    <?= esc($opt['label'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="kavling-cashflow-filter-field">
                        <label for="filter_date_from">Dari Tanggal</label>
                        <input type="date" id="filter_date_from" class="form-control" value="">
                    </div>

                    <div class="kavling-cashflow-filter-field">
                        <label for="filter_date_to">Sampai Tanggal</label>
                        <input type="date" id="filter_date_to" class="form-control" value="">
                    </div>
                </div>

                <div class="kavling-cashflow-filter-actions">
                    <div id="kavling_cashflow_active_info" class="kavling-cashflow-active-meta">
                        Proyek: <strong><?= esc($activeProyekNm) ?></strong> &middot; Periode: <strong>Keseluruhan (All-Time)</strong>
                    </div>
                    <div class="kavling-cashflow-action-buttons">
                        <button type="button" id="btn_reset_filter" class="btn btn-outline-secondary">
                            <i class="fas fa-undo mr-25"></i>Reset
                        </button>
                        <button type="button" id="btn_apply_filter" class="btn btn-primary">
                            <i class="fas fa-filter mr-25"></i>Tampilkan
                        </button>
                        <?php if ($canExport): ?>
                            <button type="button" id="btn_export_excel" class="btn btn-outline-primary">
                                <i class="fas fa-file-excel mr-25"></i>Export Excel
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div id="kavling_cashflow_error" class="alert alert-danger" role="alert" hidden></div>

    <section aria-label="Ringkasan KPI Cash-In dan Cash-Out">
        <div class="kavling-cashflow-kpi-grid">
            <div class="kavling-cashflow-kpi-card">
                <div class="kavling-cashflow-kpi-head">
                    <span class="kavling-cashflow-kpi-label">Total Kavling</span>
                    <span class="kavling-cashflow-kpi-icon" aria-hidden="true"><i class="fas fa-home"></i></span>
                </div>
                <div id="kpi_total_kavling" class="kavling-cashflow-kpi-value">0</div>
                <div id="kpi_kavling_sub" class="kavling-cashflow-kpi-sub">Sesuai filter aktif</div>
            </div>

            <div class="kavling-cashflow-kpi-card is-cashin">
                <div class="kavling-cashflow-kpi-head">
                    <span class="kavling-cashflow-kpi-label">Total Cash-In</span>
                    <span class="kavling-cashflow-kpi-icon" aria-hidden="true"><i class="fas fa-arrow-down"></i></span>
                </div>
                <div id="kpi_total_cashin" class="kavling-cashflow-kpi-value">Rp 0</div>
                <div id="kpi_cashin_breakdown" class="kavling-cashflow-kpi-sub">Pembayaran: Rp 0 &middot; Akad: Rp 0 &middot; Dajam: Rp 0</div>
            </div>

            <div class="kavling-cashflow-kpi-card is-cashout">
                <div class="kavling-cashflow-kpi-head">
                    <span class="kavling-cashflow-kpi-label">Total Cash-Out</span>
                    <span class="kavling-cashflow-kpi-icon" aria-hidden="true"><i class="fas fa-arrow-up"></i></span>
                </div>
                <div id="kpi_total_cashout" class="kavling-cashflow-kpi-value">Rp 0</div>
                <div id="kpi_cashout_breakdown" class="kavling-cashflow-kpi-sub">Keu: Rp 0 &middot; Prod: Rp 0 &middot; Subkon: Rp 0 &middot; MGM: Rp 0 &middot; Pajak: Rp 0</div>
            </div>

            <div class="kavling-cashflow-kpi-card is-net">
                <div class="kavling-cashflow-kpi-head">
                    <span class="kavling-cashflow-kpi-label">Net Cash Flow</span>
                    <span class="kavling-cashflow-kpi-icon" aria-hidden="true"><i class="fas fa-balance-scale"></i></span>
                </div>
                <div id="kpi_net_cashflow" class="kavling-cashflow-kpi-value">Rp 0</div>
                <div id="kpi_net_sub" class="kavling-cashflow-kpi-sub">
                    <span id="kpi_net_status_badge" class="kc-badge kc-badge--neutral">Impas</span>
                </div>
            </div>
        </div>
    </section>

    <section aria-label="Tabel Summary Cash-In &amp; Cash-Out per Kavling">
        <div class="card">
            <div class="card-header kavling-cashflow-table-header">
                <div>
                    <h5 class="mb-25 font-weight-bold">Rincian Cash-In &amp; Cash-Out per Kavling</h5>
                    <small class="text-muted">Klik tombol <strong>Detail</strong> pada baris kavling untuk melihat rincian transaksi dan lampiran.</small>
                </div>
                <span id="kavling_cashflow_loading" class="kavling-cashflow-loading" hidden>
                    <span class="spinner-border spinner-border-sm mr-50" role="status" aria-hidden="true"></span>
                    Memuat data...
                </span>
            </div>
            <div class="card-datatable table-responsive kavling-cashflow-table-wrap">
                <table id="kavling_cashflow_table" class="table table-bordered table-hover mb-0 w-100">
                    <thead>
                        <tr>
                            <th rowspan="2">No</th>
                            <th rowspan="2">Kavling / Proyek</th>
                            <th rowspan="2">Konsumen / Status</th>
                            <th colspan="4" class="kc-group-cashin">Cash-In (Pemasukan)</th>
                            <th colspan="6" class="kc-group-cashout">Cash-Out (Pengeluaran)</th>
                            <th rowspan="2">Net Cash Flow</th>
                            <th rowspan="2">Aksi</th>
                        </tr>
                        <tr>
                            <th class="kc-sub-cashin">Pembayaran</th>
                            <th class="kc-sub-cashin">Akad / KPR</th>
                            <th class="kc-sub-cashin">Dajam</th>
                            <th class="kc-sub-cashin">Total Cash-In</th>
                            <th class="kc-sub-cashout">Keuangan</th>
                            <th class="kc-sub-cashout">Produksi</th>
                            <th class="kc-sub-cashout">Subkon</th>
                            <th class="kc-sub-cashout">MGM</th>
                            <th class="kc-sub-cashout">Pajak</th>
                            <th class="kc-sub-cashout">Total Cash-Out</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" class="text-left">GRAND TOTAL</td>
                            <td id="foot_total_kavling" class="text-left">0 Kavling</td>
                            <td id="foot_cashin_pembayaran" class="kc-col-num">Rp 0</td>
                            <td id="foot_cashin_akad" class="kc-col-num">Rp 0</td>
                            <td id="foot_cashin_dajam" class="kc-col-num">Rp 0</td>
                            <td id="foot_total_cashin" class="kc-col-num">Rp 0</td>
                            <td id="foot_cashout_keuangan" class="kc-col-num">Rp 0</td>
                            <td id="foot_cashout_produksi" class="kc-col-num">Rp 0</td>
                            <td id="foot_cashout_subkon" class="kc-col-num">Rp 0</td>
                            <td id="foot_cashout_mgm" class="kc-col-num">Rp 0</td>
                            <td id="foot_cashout_pajak" class="kc-col-num">Rp 0</td>
                            <td id="foot_total_cashout" class="kc-col-num">Rp 0</td>
                            <td id="foot_net_cashflow" class="kc-col-num">Rp 0</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </section>
</div>

<div class="modal fade" id="kavling_cashflow_detail_modal" tabindex="-1" role="dialog" aria-labelledby="detail_modal_title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="kc-detail-title-wrap">
                    <span class="detail-title-icon" aria-hidden="true"><i class="fas fa-file-invoice-dollar"></i></span>
                    <div>
                        <h5 class="modal-title" id="detail_modal_title">Detail Cash-In &amp; Cash-Out Kavling</h5>
                        <small id="detail_modal_subtitle" class="kc-detail-subtitle">Memuat informasi kavling...</small>
                    </div>
                </div>
                <div class="kc-detail-header-right">
                    <span id="detail_modal_status_badge" class="kc-badge kc-badge--neutral">Impas</span>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
            <div class="modal-body">
                <div id="detail_modal_loading" class="text-center py-3" hidden>
                    <div class="spinner-border text-primary mb-50" role="status"><span class="sr-only">Memuat...</span></div>
                    <div class="text-muted">Mengambil rincian transaksi kavling...</div>
                </div>

                <div id="detail_modal_error" class="alert alert-danger" role="alert" hidden></div>

                <div id="detail_modal_content" hidden>
                    <div class="card">
                        <div class="card-body">
                            <div class="divider divider-left">
                                <div class="divider-text">Informasi Kavling &amp; Ringkasan</div>
                            </div>
                            <div class="kc-info-grid">
                                <div class="info-row">
                                    <span class="info-label">Proyek</span>
                                    <span id="detail_info_proyek" class="info-value">-</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Cluster</span>
                                    <span id="detail_info_cluster" class="info-value">-</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Alamat Kavling</span>
                                    <span id="detail_info_alamat" class="info-value">-</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Tipe Rumah</span>
                                    <span id="detail_info_tipe" class="info-value">-</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Konsumen</span>
                                    <span id="detail_info_konsumen" class="info-value">-</span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Status Unit / Transaksi</span>
                                    <span id="detail_info_status" class="info-value">-</span>
                                </div>
                            </div>

                            <div class="kc-detail-summary-strip">
                                <div class="kc-detail-metric-box is-in">
                                    <div class="kc-detail-metric-label">Total Cash-In (<span id="detail_cashin_count">0</span> trx)</div>
                                    <div id="detail_summary_cashin" class="kc-detail-metric-val">Rp 0</div>
                                </div>
                                <div class="kc-detail-metric-box is-out">
                                    <div class="kc-detail-metric-label">Total Cash-Out (<span id="detail_cashout_count">0</span> trx)</div>
                                    <div id="detail_summary_cashout" class="kc-detail-metric-val">Rp 0</div>
                                </div>
                                <div class="kc-detail-metric-box is-net">
                                    <div class="kc-detail-metric-label">Net Cash Flow</div>
                                    <div id="detail_summary_net" class="kc-detail-metric-val">Rp 0</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-0">
                        <div class="card-body">
                            <ul class="nav nav-pills mb-1" id="detail_modal_tabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" id="detail_tab_cashin" data-toggle="pill" href="#pane_detail_cashin" role="tab" aria-controls="pane_detail_cashin" aria-selected="true">
                                        <i class="fas fa-arrow-down mr-25"></i>Rincian Cash-In (<span id="detail_tab_cashin_badge">0</span>)
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="detail_tab_cashout" data-toggle="pill" href="#pane_detail_cashout" role="tab" aria-controls="pane_detail_cashout" aria-selected="false">
                                        <i class="fas fa-arrow-up mr-25"></i>Rincian Cash-Out (<span id="detail_tab_cashout_badge">0</span>)
                                    </a>
                                </li>
                            </ul>

                            <div class="tab-content pt-50">
                                <div class="tab-pane fade show active" id="pane_detail_cashin" role="tabpanel" aria-labelledby="detail_tab_cashin">
                                    <div id="detail_cashin_chips" class="kc-breakdown-chips"></div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped mb-0 w-100 kc-detail-table" id="detail_cashin_table">
                                            <thead>
                                                <tr>
                                                    <th>Tanggal</th>
                                                    <th>Kategori</th>
                                                    <th>Label</th>
                                                    <th>Keterangan</th>
                                                    <th class="text-right">Nominal</th>
                                                </tr>
                                            </thead>
                                            <tbody id="detail_cashin_tbody"></tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="pane_detail_cashout" role="tabpanel" aria-labelledby="detail_tab_cashout">
                                    <div id="detail_cashout_chips" class="kc-breakdown-chips"></div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped mb-0 w-100 kc-detail-table" id="detail_cashout_table">
                                            <thead>
                                                <tr>
                                                    <th>Tanggal</th>
                                                    <th>Kategori / Dept</th>
                                                    <th>Item / COA</th>
                                                    <th>Voucher / Penerima</th>
                                                    <th>Keterangan</th>
                                                    <th class="text-right">Nominal</th>
                                                    <th class="text-center">Lampiran</th>
                                                </tr>
                                            </thead>
                                            <tbody id="detail_cashout_tbody"></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <small id="detail_modal_period_note" class="text-muted">Periode: Keseluruhan (All-Time)</small>
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('app-assets/vendors/js/vendors.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/extensions/sweetalert2.all.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/datatables.bootstrap4.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/dataTables.responsive.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/responsive.bootstrap4.js') ?>"></script>
<script>
window.KAVLING_CASHFLOW_REPORT = <?= json_encode([
    'metaUrl'        => base_url('api/laporan/cash-in-out-kavling/meta'),
    'summaryUrl'     => base_url('api/laporan/cash-in-out-kavling/summary'),
    'detailUrl'      => base_url('api/laporan/cash-in-out-kavling/detail'),
    'exportExcelUrl' => base_url('laporan/cash-in-out-kavling/export-excel'),
    'initialMeta'    => $metaData,
    'csrfName'       => csrf_token(),
    'csrfHash'       => csrf_hash(),
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= base_url('assets/js/laporan-cash-in-out-kavling.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/laporan-cash-in-out-kavling.js') ?>"></script>

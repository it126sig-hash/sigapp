<?php
$metaData         = is_array($meta ?? null) ? $meta : [];
$proyekList       = is_array($proyekList ?? null) ? $proyekList : ($metaData['proyek_list'] ?? []);
$clusterOptions   = is_array($metaData['cluster_options'] ?? null) ? $metaData['cluster_options'] : [];
$jalanOptions     = is_array($metaData['jalan_options'] ?? null) ? $metaData['jalan_options'] : [];
$statusPajakOpts  = is_array($metaData['status_pajak_options'] ?? null) ? $metaData['status_pajak_options'] : [];
$statusCoOpts     = is_array($metaData['status_cashout_options'] ?? null) ? $metaData['status_cashout_options'] : [];
$activeProject    = $metaData['active_project'] ?? null;
$activeId         = (int) ($activeProject['id'] ?? ($activeProyek->id_proyek ?? ($active_project->id_proyek ?? 0)));
$activeName       = (string) ($activeProject['name'] ?? ($activeProyek->nama_proyek ?? ($active_project->nama_proyek ?? '')));
$pphList          = is_array($pph ?? null) ? $pph : [];
$ppnList          = is_array($ppn ?? null) ? $ppn : [];
$canCreateCashout = (bool) ($canCreateCashout ?? ($metaData['permissions']['can_create_cashout'] ?? false));
$todayDate        = date('Y-m-d');
?>

<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/tables/datatable/dataTables.bootstrap4.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/tables/datatable/responsive.bootstrap4.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/forms/select/select2.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/extensions/sweetalert2.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/pajak.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/pajak.css') ?>">

<div class="app-content content pajak-page">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper">
        <div class="kpjk-page-header">
            <div>
                <h2 class="content-header-title mb-0"><?= esc($title ?? 'Kelola Pajak') ?></h2>
                <p class="kpjk-page-subtitle">
                    Monitoring &amp; pengelolaan PPh Final 4(2) dan PPN per kavling beserta integrasi pencatatan CashOut Keuangan.
                </p>
            </div>
            <div class="kpjk-header-actions">
                <?php if (!empty($canCreateCashout)): ?>
                    <a href="<?= base_url('keuangan/sumber-pembayaran') ?>" class="btn btn-outline-secondary" id="kpjk-link-sumber">
                        <i class="fas fa-file-invoice-dollar mr-50"></i>Pembayaran Departemen
                    </a>
                    <a href="<?= base_url('keuangan/cashout') ?>" class="btn btn-outline-primary" id="kpjk-link-cashout">
                        <i class="fas fa-cash-register mr-50"></i>Menu CashOut
                    </a>
                <?php endif; ?>
                <button type="button" class="btn btn-primary" id="kpjk-btn-refresh">
                    <i class="fas fa-sync-alt mr-50"></i>Refresh
                </button>
            </div>
        </div>

        <div id="kpjk-error-banner" class="alert alert-danger" role="alert" hidden></div>

        <!-- KPI Summary Cards -->
        <div class="kpjk-kpi-grid" id="kpjk-kpi-grid">
            <div class="kpjk-kpi-card">
                <span class="kpjk-kpi-icon"><i class="fas fa-home"></i></span>
                <div class="kpjk-kpi-body">
                    <div class="kpjk-kpi-label">Total Kavling &amp; Pajak</div>
                    <div class="kpjk-kpi-value" id="kpjk-kpi-total-kavling">0</div>
                    <div class="kpjk-kpi-sub"><strong id="kpjk-kpi-sudah-pajak">0</strong> kavling sudah input pajak</div>
                </div>
            </div>
            <div class="kpjk-kpi-card">
                <span class="kpjk-kpi-icon kpjk-kpi-icon--info"><i class="fas fa-percent"></i></span>
                <div class="kpjk-kpi-body">
                    <div class="kpjk-kpi-label">PPh Final 4(2)</div>
                    <div class="kpjk-kpi-value" id="kpjk-kpi-pph-terutang">Rp 0</div>
                    <div class="kpjk-kpi-sub">
                        Dibayar: <strong id="kpjk-kpi-pph-dibayar">Rp 0</strong> · Belum: <strong id="kpjk-kpi-pph-belum">Rp 0</strong>
                    </div>
                </div>
            </div>
            <div class="kpjk-kpi-card">
                <span class="kpjk-kpi-icon kpjk-kpi-icon--primary"><i class="fas fa-file-invoice"></i></span>
                <div class="kpjk-kpi-body">
                    <div class="kpjk-kpi-label">PPN</div>
                    <div class="kpjk-kpi-value" id="kpjk-kpi-ppn-terutang">Rp 0</div>
                    <div class="kpjk-kpi-sub">
                        Dibayar: <strong id="kpjk-kpi-ppn-dibayar">Rp 0</strong> · Belum: <strong id="kpjk-kpi-ppn-belum">Rp 0</strong>
                    </div>
                </div>
            </div>
            <div class="kpjk-kpi-card">
                <span class="kpjk-kpi-icon kpjk-kpi-icon--success"><i class="fas fa-check-double"></i></span>
                <div class="kpjk-kpi-body">
                    <div class="kpjk-kpi-label">Sudah Masuk CashOut</div>
                    <div class="kpjk-kpi-value" id="kpjk-kpi-sudah-cashout">Rp 0</div>
                    <div class="kpjk-kpi-sub" id="kpjk-kpi-project-label"><?= esc($activeName !== '' ? $activeName : 'Semua Proyek') ?></div>
                </div>
            </div>
            <div class="kpjk-kpi-card">
                <span class="kpjk-kpi-icon kpjk-kpi-icon--warning"><i class="fas fa-hourglass-half"></i></span>
                <div class="kpjk-kpi-body">
                    <div class="kpjk-kpi-label">Belum Masuk CashOut</div>
                    <div class="kpjk-kpi-value" id="kpjk-kpi-belum-cashout">Rp 0</div>
                    <div class="kpjk-kpi-sub"><strong id="kpjk-kpi-belum-cashout-count">0</strong> kavling perlu dicatat</div>
                </div>
            </div>
        </div>

        <!-- Main List Card -->
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                <div>
                    <h4 class="card-title mb-0">Daftar Pajak Kavling</h4>
                    <small class="text-muted" id="kpjk-result-meta">Memuat data pajak kavling...</small>
                </div>
            </div>

            <form id="kpjk-filter-form" class="kpjk-filter-bar">
                <div class="kpjk-filter-fields">
                    <div class="kpjk-filter-group">
                        <label for="kpjk-filter-proyek">Proyek</label>
                        <select id="kpjk-filter-proyek" class="form-control">
                            <option value="">Semua Proyek</option>
                            <?php foreach ($proyekList as $proyek): ?>
                                <?php $pid = (int) ($proyek['id_proyek'] ?? 0); ?>
                                <option value="<?= $pid ?>" <?= $pid === $activeId ? 'selected' : '' ?>>
                                    <?= esc($proyek['nama_proyek'] ?? ('Proyek #' . $pid)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="kpjk-filter-group">
                        <label for="kpjk-filter-cluster">Cluster</label>
                        <select id="kpjk-filter-cluster" class="form-control" <?= $activeId <= 0 ? 'disabled' : '' ?>>
                            <option value="">Semua Cluster</option>
                            <?php foreach ($clusterOptions as $cl): ?>
                                <option value="<?= (int) ($cl['id_cluster'] ?? 0) ?>">
                                    <?= esc($cl['nama_cluster'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="kpjk-filter-group">
                        <label for="kpjk-filter-jalan">Blok / Jalan</label>
                        <select id="kpjk-filter-jalan" class="form-control" <?= $activeId <= 0 ? 'disabled' : '' ?>>
                            <option value="">Semua Blok / Jalan</option>
                            <?php foreach ($jalanOptions as $jl): ?>
                                <option value="<?= (int) ($jl['id_jalan'] ?? 0) ?>" data-cluster="<?= (int) ($jl['id_cluster'] ?? 0) ?>">
                                    <?= esc($jl['nama_jalan'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="kpjk-filter-group">
                        <label for="kpjk-filter-status-pajak">Status Pajak</label>
                        <select id="kpjk-filter-status-pajak" class="form-control">
                            <?php if ($statusPajakOpts !== []): ?>
                                <?php foreach ($statusPajakOpts as $opt): ?>
                                    <option value="<?= esc($opt['value'] ?? 'all') ?>">
                                        <?= esc($opt['label'] ?? ($opt['value'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="all">Semua Status Pajak</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="kpjk-filter-group">
                        <label for="kpjk-filter-status-cashout">Status CashOut</label>
                        <select id="kpjk-filter-status-cashout" class="form-control">
                            <?php if ($statusCoOpts !== []): ?>
                                <?php foreach ($statusCoOpts as $opt): ?>
                                    <option value="<?= esc($opt['value'] ?? 'all') ?>">
                                        <?= esc($opt['label'] ?? ($opt['value'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="all">Semua Status CashOut</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="kpjk-filter-group kpjk-filter-group--search">
                        <label for="kpjk-filter-search">Pencarian</label>
                        <input type="text" id="kpjk-filter-search" class="form-control" placeholder="Kavling, konsumen, ID Billing, NTPN, Faktur, NOP...">
                    </div>
                </div>
                <div class="kpjk-filter-actions">
                    <button type="submit" id="kpjk-btn-apply" class="btn btn-primary btn-sm">
                        <i class="fas fa-filter mr-25"></i>Terapkan
                    </button>
                    <button type="button" id="kpjk-btn-reset" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-undo mr-25"></i>Reset
                    </button>
                </div>
            </form>

            <div id="kpjk-loading-bar" class="kpjk-loading-bar" hidden>
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                <span>Memuat data pajak kavling...</span>
            </div>

            <div class="card-datatable table-responsive kpjk-table-wrap">
                <table id="tbl-kelola-pajak" class="table table-hover table-striped mb-0 w-100">
                    <thead>
                        <tr>
                            <th>Kavling / Cluster / Tipe</th>
                            <th>Konsumen &amp; Harga Net</th>
                            <th>PPh Final 4(2)</th>
                            <th>PPN</th>
                            <th>Status CashOut</th>
                            <th class="text-center">Berkas</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Quick CashOut Pajak -->
<div class="modal fade" id="modal_pajak_cashout" tabindex="-1" role="dialog" aria-labelledby="modal_pajak_cashout_title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <form id="kpjk-cashout-form" class="modal-content" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="modal_pajak_cashout_title">
                    <span class="detail-title-icon" aria-hidden="true"><i class="fas fa-cash-register"></i></span>
                    <span>
                        <span id="kpjk-co-heading">Catat Pajak ke CashOut</span>
                        <small class="kpjk-modal-subtitle" id="kpjk-co-subtitle">Buat voucher pengeluaran CashOut V2 langsung dari data pajak kavling</small>
                    </span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <input type="hidden" id="kpjk-co-id-pajak" name="id_pajak" value="">
                <input type="hidden" id="kpjk-co-id-kavling" name="id_kavling" value="">
                <input type="hidden" id="kpjk-co-id-proyek" name="id_proyek" value="">

                <div id="kpjk-co-error" class="alert alert-danger" role="alert" hidden></div>

                <div class="card">
                    <div class="card-body">
                        <div class="divider divider-left mt-0">
                            <div class="divider-text">Ringkasan Kavling &amp; Konsumen</div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">Proyek / Cluster</div>
                                    <div class="info-value" id="kpjk-co-proyek-cluster">-</div>
                                </div>
                                <div class="info-row mb-md-0">
                                    <div class="info-label">Kavling</div>
                                    <div class="info-value" id="kpjk-co-kavling">-</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">Konsumen</div>
                                    <div class="info-value" id="kpjk-co-konsumen">-</div>
                                </div>
                                <div class="info-row mb-0">
                                    <div class="info-label">Harga Jual Net</div>
                                    <div class="info-value" id="kpjk-co-harga-net">Rp 0</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="divider divider-left mt-0">
                            <div class="divider-text">Jenis Pajak &amp; Sisa Kewajiban CashOut</div>
                        </div>
                        <div class="kpjk-tax-type-grid" id="kpjk-co-tax-options">
                            <label class="kpjk-tax-option" id="kpjk-co-opt-pph42">
                                <input type="radio" name="jenis_pajak" value="pph42" id="kpjk-co-radio-pph42">
                                <div class="kpjk-tax-option-title">
                                    <span>PPh Final 4(2)</span>
                                    <span id="kpjk-co-badge-pph42" class="kpjk-badge kpjk-badge--muted">-</span>
                                </div>
                                <div class="kpjk-tax-option-meta" id="kpjk-co-meta-pph42">Sisa: Rp 0</div>
                            </label>
                            <label class="kpjk-tax-option" id="kpjk-co-opt-ppn">
                                <input type="radio" name="jenis_pajak" value="ppn" id="kpjk-co-radio-ppn">
                                <div class="kpjk-tax-option-title">
                                    <span>PPN</span>
                                    <span id="kpjk-co-badge-ppn" class="kpjk-badge kpjk-badge--muted">-</span>
                                </div>
                                <div class="kpjk-tax-option-meta" id="kpjk-co-meta-ppn">Sisa: Rp 0</div>
                            </label>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="info-row mb-md-0">
                                    <div class="info-label">Nominal Pajak</div>
                                    <div class="info-value" id="kpjk-co-nominal-pajak">Rp 0</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-row mb-md-0">
                                    <div class="info-label">Sudah CashOut</div>
                                    <div class="info-value text-success" id="kpjk-co-covered-display">Rp 0</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-row mb-0">
                                    <div class="info-label">Sisa Belum CashOut</div>
                                    <div class="info-value text-primary" id="kpjk-co-sisa-display">Rp 0</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-0">
                    <div class="card-body">
                        <div class="divider divider-left mt-0">
                            <div class="divider-text">Detail Voucher CashOut</div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label for="kpjk-co-tanggal">Tanggal Bayar <span class="text-danger">*</span></label>
                                <input type="date" id="kpjk-co-tanggal" name="tanggal_bayar" class="form-control" value="<?= esc($todayDate) ?>" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="kpjk-co-nominal">Nominal CashOut <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="text" inputmode="decimal" id="kpjk-co-nominal" name="nominal" class="form-control text-right" placeholder="0" required>
                                </div>
                                <small class="form-text text-muted" id="kpjk-co-nominal-hint">Maksimal sisa pajak yang belum dicashout.</small>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="kpjk-co-item">Item CashOut</label>
                                <select id="kpjk-co-item" name="id_item_cashout" class="form-control">
                                    <option value="">-- Otomatis sesuai jenis pajak --</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="kpjk-co-coa">Akun COA Biaya Pajak <span class="text-danger">*</span></label>
                                <select id="kpjk-co-coa" name="id_coa" class="form-control" required>
                                    <option value="">-- Pilih Akun COA Biaya --</option>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="kpjk-co-coa-kas">Akun Kas / Bank <span class="text-muted font-weight-normal">(Opsional)</span></label>
                                <select id="kpjk-co-coa-kas" name="id_coa_kas" class="form-control">
                                    <option value="">-- Tidak ditentukan --</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-5">
                                <label for="kpjk-co-voucher">No. Voucher <span class="text-muted font-weight-normal">(Opsional)</span></label>
                                <input type="text" id="kpjk-co-voucher" name="no_voucher" class="form-control" maxlength="100" placeholder="Auto-generate jika dikosongkan">
                            </div>
                            <div class="form-group col-md-7">
                                <label for="kpjk-co-penerima">Penerima</label>
                                <input type="text" id="kpjk-co-penerima" name="penerima" class="form-control" maxlength="150" value="Kas Negara (DJP)" placeholder="Kas Negara (DJP)">
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            <label for="kpjk-co-keterangan">Keterangan <span class="text-muted font-weight-normal">(Opsional)</span></label>
                            <textarea id="kpjk-co-keterangan" name="keterangan" class="form-control" rows="2" placeholder="Catatan pembayaran pajak atau nomor NTPN/billing..."></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer justify-content-between">
                <small class="text-muted">Voucher akan langsung terhubung ke transaksi pajak kavling terkait.</small>
                <div class="d-flex align-items-center" style="gap: .5rem;">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="kpjk-co-submit">
                        <i class="fas fa-save mr-50"></i>Simpan CashOut Pajak
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="<?= base_url('app-assets/vendors/js/vendors.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/datatables.bootstrap4.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/dataTables.responsive.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/responsive.bootstrap4.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/pickers/flatpickr/flatpickr.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/extensions/sweetalert2.all.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/forms/select/select2.full.min.js') ?>"></script>
<script>
window.KELOLA_PAJAK_CONFIG = <?= json_encode([
    'urls' => [
        'meta'          => base_url('api/pajak/meta'),
        'list'          => base_url('api/pajak/list'),
        'getOne'        => base_url('api/pajak/get-one'),
        'save'          => base_url('api/pajak/save'),
        'createCashout' => base_url('api/pajak/create-cashout'),
        'cashoutPage'   => base_url('keuangan/cashout'),
    ],
    'baseUrl'          => base_url(),
    'csrfName'         => csrf_token(),
    'csrfHash'         => csrf_hash(),
    'activeProject'    => $activeProject,
    'proyekList'       => $proyekList,
    'tarif_pph'        => $metaData['tarif_pph'] ?? [],
    'tarif_ppn'        => $metaData['tarif_ppn'] ?? [],
    'pph'              => $pphList,
    'ppn'              => $ppnList,
    'initialMeta'      => $metaData,
    'canCreateCashout' => $canCreateCashout,
    'today'            => $todayDate,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.pph = window.KELOLA_PAJAK_CONFIG.pph;
window.ppn = window.KELOLA_PAJAK_CONFIG.ppn;
window.editdtt = window.editdtt || [];
if (typeof dt_proyek === 'undefined') {
    window.dt_proyek = {
        id_proyek: <?= (int) $activeId ?>,
        nama_proyek: <?= json_encode($activeName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    };
}
</script>
<?= view('siteplan/pajak', ['pph' => $pphList, 'ppn' => $ppnList]) ?>
<script src="<?= base_url('assets/js/pajak.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/pajak.js') ?>"></script>

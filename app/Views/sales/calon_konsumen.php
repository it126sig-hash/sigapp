<?php
$meta         = is_array($meta ?? null) ? $meta : [];
$proyekList   = is_array($proyek ?? null) ? $proyek : ($meta['projects'] ?? []);
$defaultScope = (string) ($meta['default_scope'] ?? 'all');
$openId       = (int) (service('request')->getGet('open') ?? 0);
$canManageAll = ! empty($meta['can_manage_all']);
?>
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/tables/datatable/dataTables.bootstrap4.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/tables/datatable/responsive.bootstrap4.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/forms/select/select2.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/extensions/sweetalert2.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/calon-konsumen.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/calon-konsumen.css') ?>">

<div class="app-content content calon-konsumen-page">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper">
        <div class="content-header row mb-1 align-items-center">
            <div class="content-header-left col-md-7 col-12">
                <h2 class="content-header-title mb-0"><?= esc($title ?? 'Calon Konsumen') ?></h2>
                <p class="ck-subtitle mb-0">
                    Kelola prospek calon konsumen, riwayat follow up sales, pengajuan tarik data ke MKDT, dan penarikan ke NUP / Isi Data Konsumen.
                </p>
            </div>
            <div class="content-header-right col-md-5 col-12 text-md-right mt-1 mt-md-0">
                <button type="button" class="btn btn-primary" id="btn-add-calon-konsumen">
                    <i class="fas fa-plus mr-50"></i>Tambah Calon Konsumen
                </button>
            </div>
        </div>

        <div class="content-body">
            <section id="ck-list-section">
                <div class="card">
                    <div class="card-header d-block">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-1" style="gap: .5rem;">
                            <h4 class="card-title mb-0">Daftar Calon Konsumen</h4>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="ck-btn-refresh" title="Muat ulang daftar">
                                <i class="fas fa-sync-alt mr-25"></i>Refresh
                            </button>
                        </div>

                        <div class="ck-filter-grid">
                            <div class="ck-filter-group">
                                <label for="ck-filter-proyek">Proyek</label>
                                <select id="ck-filter-proyek" class="form-control">
                                    <option value="">Semua Proyek</option>
                                    <?php foreach ($proyekList as $p): ?>
                                        <option value="<?= (int) $p['id_proyek'] ?>">
                                            <?= esc($p['nama_proyek'] ?? ('Proyek #' . $p['id_proyek'])) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="ck-filter-group">
                                <label for="ck-filter-scope">Tampilan</label>
                                <select id="ck-filter-scope" class="form-control">
                                    <option value="all" <?= $defaultScope === 'all' ? 'selected' : '' ?>>Semua Data</option>
                                    <option value="mine" <?= $defaultScope === 'mine' ? 'selected' : '' ?>>Inputan Saya</option>
                                </select>
                            </div>

                            <div class="ck-filter-group">
                                <label for="ck-filter-status">Status</label>
                                <select id="ck-filter-status" class="form-control">
                                    <option value="all" selected>Semua Status</option>
                                    <option value="follow_up">Follow Up</option>
                                    <option value="confirm">Confirm</option>
                                    <option value="batal">Batal</option>
                                </select>
                            </div>

                            <div class="ck-filter-group">
                                <label for="ck-filter-sumber">Sumber Sales</label>
                                <select id="ck-filter-sumber" class="form-control">
                                    <option value="all" selected>Semua Sumber</option>
                                    <option value="internal">Sales Internal</option>
                                    <option value="external">Sales External</option>
                                </select>
                            </div>

                            <div class="ck-filter-group ck-filter-group--search">
                                <label for="ck-filter-search">Cari Konsumen, Kontak, Kavling, atau Sales</label>
                                <div class="ck-search-wrap">
                                    <i class="fas fa-search ck-search-icon"></i>
                                    <input type="text" id="ck-filter-search" class="form-control" placeholder="Ketik kata kunci...">
                                    <button type="button" id="ck-search-clear" class="ck-search-clear d-none" aria-label="Hapus pencarian">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div id="ck-active-filters" class="ck-active-filters d-none" aria-live="polite"></div>
                    </div>

                    <div class="card-datatable table-responsive">
                        <table id="ck-table" class="table table-striped table-hover mb-0 w-100">
                            <thead>
                                <tr>
                                    <th class="text-left" style="width: 48px;">No</th>
                                    <th>Konsumen</th>
                                    <th>Minat Kavling</th>
                                    <th>Sales</th>
                                    <th>Status</th>
                                    <th>Catatan Terakhir</th>
                                    <th class="text-left">Aksi</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>

                        <div id="ck-mobile-list" aria-live="polite"></div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- ======================================================================
     MODAL 1: FORM TAMBAH / EDIT CALON KONSUMEN
     ====================================================================== -->
<div class="modal fade" id="modal-calon-konsumen-form" tabindex="-1" role="dialog" aria-labelledby="ck-form-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <form id="ck-form" class="modal-content" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="ck-form-modal-title">
                    <span class="ck-modal-title-icon"><i class="fas fa-user-plus"></i></span>
                    <span>
                        <span id="ck-form-title-text">Tambah Calon Konsumen</span>
                        <small class="d-block text-muted font-weight-normal" id="ck-form-subtitle-text">Input data prospek calon konsumen baru</small>
                    </span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="ck-form-id" name="id" value="">

                <div class="card">
                    <div class="card-body">
                        <div class="divider divider-left mt-0">
                            <div class="divider-text">Informasi Calon Konsumen</div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="ck-form-id-proyek">Proyek <span class="text-danger">*</span></label>
                                <select id="ck-form-id-proyek" name="id_proyek" class="form-control" required>
                                    <option value="">-- Pilih Proyek --</option>
                                    <?php foreach ($proyekList as $p): ?>
                                        <option value="<?= (int) $p['id_proyek'] ?>">
                                            <?= esc($p['nama_proyek'] ?? ('Proyek #' . $p['id_proyek'])) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="ck-form-status">Status Prospek <span class="text-danger">*</span></label>
                                <select id="ck-form-status" name="status" class="form-control" required>
                                    <option value="follow_up">Follow Up</option>
                                    <option value="confirm">Confirm</option>
                                    <option value="batal">Batal</option>
                                </select>
                                <small class="form-text text-muted d-none" id="ck-form-status-locked-hint">
                                    Status tidak dapat diubah karena data sudah ditarik ke transaksi.
                                </small>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="ck-form-nama-konsumen">Nama Calon Konsumen <span class="text-danger">*</span></label>
                                <input type="text" id="ck-form-nama-konsumen" name="nama_konsumen" class="form-control" placeholder="Masukkan nama lengkap calon konsumen..." required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="ck-form-kontak">No. Kontak / WhatsApp</label>
                                <input type="text" id="ck-form-kontak" name="kontak" class="form-control" placeholder="Contoh: 0812xxxxxxxx">
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            <label for="ck-form-alamat">Alamat</label>
                            <textarea id="ck-form-alamat" name="alamat" class="form-control" rows="2" placeholder="Alamat domisili calon konsumen (opsional)..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="divider divider-left mt-0">
                            <div class="divider-text">Minat Kavling &amp; Informasi Sales</div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="ck-form-id-kavling">Minat Kavling (Opsional)</label>
                                <select id="ck-form-id-kavling" name="id_kavling" class="form-control" style="width: 100%;">
                                    <option value="">-- Pilih Kavling (Opsional) --</option>
                                </select>
                                <small class="form-text text-muted">Pilih proyek terlebih dahulu untuk memuat daftar kavling.</small>
                            </div>

                            <div class="form-group col-md-6">
                                <label for="ck-form-sumber-sales">Sumber Sales</label>
                                <?php if ($canManageAll): ?>
                                    <select id="ck-form-sumber-sales" name="sumber_sales" class="form-control">
                                        <option value="internal">Sales Internal</option>
                                        <option value="external">Sales External</option>
                                    </select>
                                <?php else: ?>
                                    <input type="hidden" id="ck-form-sumber-sales" name="sumber_sales" value="external">
                                    <div class="form-control bg-light d-flex align-items-center">
                                        <span class="ck-badge ck-badge--sumber-external">Sales External</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-row align-items-end">
                            <div class="form-group col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-25">
                                    <label for="ck-form-sales-select" class="mb-0">Nama Sales (Master Sales)</label>
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="btn-ck-quick-add-sales" title="Tambah Master Sales Baru">
                                        <i class="fas fa-plus mr-25"></i>Tambah Sales
                                    </button>
                                </div>
                                <select id="ck-form-sales-select" class="form-control" style="width: 100%;">
                                    <option value=""></option>
                                </select>
                                <input type="hidden" id="ck-form-id-sales" name="id_sales" value="">
                                <input type="hidden" id="ck-form-nama-sales" name="nama_sales" value="">
                            </div>

                            <div class="form-group col-md-6">
                                <label for="ck-form-keterangan-sales">Keterangan Sales (cth: DEVOY)</label>
                                <input type="text" id="ck-form-keterangan-sales" name="keterangan_sales" class="form-control" placeholder="cth: DEVOY / nama koordinator / cabang">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-0" id="ck-form-initial-note-wrap">
                    <div class="card-body">
                        <div class="divider divider-left mt-0">
                            <div class="divider-text">Catatan Awal (Opsional)</div>
                        </div>
                        <div class="form-group mb-0">
                            <label for="ck-form-catatan">Catatan Follow Up Awal</label>
                            <textarea id="ck-form-catatan" name="catatan" class="form-control" rows="2" placeholder="Tuliskan hasil komunikasi awal dengan calon konsumen..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="ck-form-submit">
                    <i class="fas fa-save mr-50"></i>Simpan Data
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================================
     MODAL 2: DETAIL CALON KONSUMEN & CATATAN APPEND-ONLY
     ====================================================================== -->
<div class="modal fade" id="modal-calon-konsumen-detail" tabindex="-1" role="dialog" aria-labelledby="ck-detail-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ck-detail-title-wrap">
                    <span class="ck-modal-title-icon"><i class="fas fa-user-check"></i></span>
                    <span>
                        <span id="ck-detail-title">Detail Calon Konsumen</span>
                        <small class="d-block text-muted font-weight-normal" id="ck-detail-subtitle">Memuat informasi...</small>
                    </span>
                </h5>
                <div class="ck-modal-header-right">
                    <span class="ck-badge ck-badge--follow-up" id="ck-detail-status-badge">Follow Up</span>
                    <span class="ck-badge ck-badge--tarik-belum" id="ck-detail-tarik-badge">Belum Ditarik</span>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button>
                </div>
            </div>
            <div class="modal-body">
                <div id="ck-detail-loading" class="text-center py-3 d-none">
                    <div class="spinner-border text-primary" role="status"><span class="sr-only">Memuat...</span></div>
                </div>
                <div id="ck-detail-error" class="alert alert-danger d-none"></div>

                <div id="ck-detail-content">
                    <div class="card">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Profil &amp; Status Prospek</div>
                            </div>
                            <div id="ck-detail-info-grid"></div>
                            <div id="ck-detail-request-banner" class="mt-75 d-none"></div>
                        </div>
                    </div>

                    <div class="card" id="ck-detail-catatan-form-card">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Tambah Catatan Follow Up</div>
                            </div>
                            <form id="ck-catatan-form">
                                <div class="form-row">
                                    <div class="form-group col-md-8">
                                        <label for="ck-catatan-input">Catatan Baru <span class="text-danger">*</span></label>
                                        <textarea id="ck-catatan-input" class="form-control" rows="2" placeholder="Tuliskan progres follow up terbaru..." required></textarea>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label for="ck-catatan-kavling">Terkait Kavling (Opsional)</label>
                                        <select id="ck-catatan-kavling" class="form-control" style="width: 100%;">
                                            <option value="">Sesuai Minat Kavling</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <button type="submit" class="btn btn-primary btn-sm" id="ck-catatan-submit">
                                        <i class="fas fa-plus-circle mr-50"></i>Tambah Catatan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card mb-0">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Riwayat Catatan (<span id="ck-catatan-total">0</span>)</div>
                            </div>
                            <div id="ck-catatan-list"></div>
                            <div id="ck-catatan-pagination" class="d-flex flex-wrap justify-content-between align-items-center mt-1 pt-75 border-top d-none">
                                <small class="text-muted font-weight-bold" id="ck-catatan-page-info"></small>
                                <div class="btn-group btn-group-sm" id="ck-catatan-page-controls"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer flex-wrap justify-content-between">
                <div class="d-flex flex-wrap align-items-center" style="gap: .4rem;" id="ck-detail-actions-left"></div>
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================================
     MODAL 3: REQUEST TARIK DATA KE MKDT
     ====================================================================== -->
<div class="modal fade" id="modal-calon-konsumen-request" tabindex="-1" role="dialog" aria-labelledby="ck-req-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <form id="ck-request-form" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ck-req-title">
                    <span class="ck-modal-title-icon"><i class="fas fa-paper-plane"></i></span>
                    <span>
                        <span>Request Tarik Data ke MKDT</span>
                        <small class="d-block text-muted font-weight-normal" id="ck-req-subtitle">Ajukan penarikan calon konsumen</small>
                    </span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="ck-req-id-calon" value="">
                <div class="card">
                    <div class="card-body">
                        <div id="ck-req-konsumen-info" class="mb-1"></div>

                        <div class="divider divider-left">
                            <div class="divider-text">Tujuan Penarikan Data</div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="ck-req-target">Target Tujuan <span class="text-danger">*</span></label>
                                <select id="ck-req-target" name="target_tujuan" class="form-control" required>
                                    <option value="isi_data_konsumen">Isi Data Konsumen</option>
                                    <option value="nup">NUP</option>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="ck-req-kavling">Kavling Tujuan (Opsional)</label>
                                <select id="ck-req-kavling" name="id_kavling_tujuan" class="form-control" style="width: 100%;">
                                    <option value="">-- Pilih Kavling Tujuan --</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            <label for="ck-req-catatan">Catatan Request untuk MKDT (Opsional)</label>
                            <textarea id="ck-req-catatan" name="catatan_request" class="form-control" rows="3" placeholder="Contoh: Konsumen sudah DP booking / siap NUP..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="ck-req-submit">
                    <i class="fas fa-paper-plane mr-50"></i>Kirim Request
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================================
     MODAL 4: UBAH STATUS CEPAT
     ====================================================================== -->
<div class="modal fade" id="modal-calon-konsumen-status" tabindex="-1" role="dialog" aria-labelledby="ck-status-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="ck-status-form" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ck-status-modal-title">
                    <span class="ck-modal-title-icon"><i class="fas fa-exchange-alt"></i></span>
                    <span>Ubah Status Calon Konsumen</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="ck-status-id-calon" value="">
                <p class="mb-1">Konsumen: <strong id="ck-status-konsumen-name">-</strong></p>
                <div class="form-group mb-0">
                    <label for="ck-status-select">Pilih Status Baru <span class="text-danger">*</span></label>
                    <select id="ck-status-select" class="form-control" required>
                        <option value="follow_up">Follow Up</option>
                        <option value="confirm">Confirm</option>
                        <option value="batal">Batal</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="ck-status-submit">Simpan Status</button>
            </div>
        </form>
    </div>
</div>

<!-- Vendor JS -->
<script src="<?= base_url('app-assets/vendors/js/vendors.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/tables/datatable/datatables.bootstrap4.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/forms/select/select2.full.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/extensions/sweetalert2.all.min.js') ?>"></script>

<?php if (! defined('SIGAPP_SALES_SELECT2_JS_LOADED')): define('SIGAPP_SALES_SELECT2_JS_LOADED', true); ?>
<script src="<?= base_url('assets/js/sales/sales-select2-helper.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/sales/sales-select2-helper.js') ?>"></script>
<?php endif; ?>

<script>
    window.CALON_KONSUMEN_CONFIG = <?= json_encode([
        'baseUrl'  => rtrim(base_url(), '/'),
        'csrfName' => csrf_token(),
        'csrfHash' => csrf_hash(),
        'meta'     => $meta,
        'openId'   => $openId,
    ]) ?>;
</script>
<script src="<?= base_url('assets/js/sales/calon_konsumen.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/sales/calon_konsumen.js') ?>"></script>

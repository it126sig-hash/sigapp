<?php
$metaData      = is_array($meta ?? null) ? $meta : [];
$proyekList    = is_array($metaData['proyek_list'] ?? null) ? $metaData['proyek_list'] : [];
$activeProject = $metaData['active_project'] ?? null;
$activeId      = (int) ($activeProject['id'] ?? ($active_project->id_proyek ?? 0));
$activeName    = (string) ($activeProject['name'] ?? ($active_project->nama_proyek ?? ''));
$canManage     = ! empty($metaData['permissions']['can_manage']);
?>

<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/extensions/sweetalert2.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('app-assets/vendors/css/forms/select/select2.min.css') ?>">
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/keuangan-coa.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/keuangan-coa.css') ?>">

<div class="app-content content keuangan-coa-page">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper">
        <div class="kcoa-page-header">
            <div>
                <h2 class="content-header-title mb-0"><?= esc($title ?? 'Master COA') ?></h2>
                <p class="kcoa-page-subtitle">
                    Kelola struktur Chart of Accounts per proyek dan mapping akun default untuk item Cashout.
                </p>
            </div>
            <div class="kcoa-header-actions">
                <div class="kcoa-project-picker">
                    <label for="kcoa-proyek-select">Proyek</label>
                    <select id="kcoa-proyek-select" class="form-control">
                        <option value="">-- Pilih Proyek --</option>
                        <?php foreach ($proyekList as $proyek): ?>
                            <?php $pid = (int) ($proyek['id_proyek'] ?? 0); ?>
                            <option value="<?= $pid ?>" <?= $pid === $activeId ? 'selected' : '' ?>>
                                <?= esc($proyek['nama_proyek'] ?? ('Proyek #' . $pid)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($canManage): ?>
                    <button type="button" class="btn btn-outline-primary" id="kcoa-btn-import" <?= $activeId <= 0 ? 'disabled' : '' ?>>
                        <i class="fas fa-file-excel mr-50"></i>Import Excel COA
                    </button>
                    <button type="button" class="btn btn-primary" id="kcoa-btn-add" <?= $activeId <= 0 ? 'disabled' : '' ?>>
                        <i class="fas fa-plus mr-50"></i>Tambah Akun
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div id="kcoa-no-project" class="alert alert-warning" role="alert" <?= $activeId > 0 ? 'hidden' : '' ?>>
            <i class="fas fa-exclamation-triangle mr-50"></i>
            Pilih proyek terlebih dahulu untuk menampilkan dan mengelola Master COA.
        </div>

        <div id="kcoa-error-banner" class="alert alert-danger" role="alert" hidden></div>

        <section id="kcoa-main-section" <?= $activeId > 0 ? '' : 'hidden' ?>>
            <div class="kcoa-kpi-grid">
                <div class="kcoa-kpi-card">
                    <span class="kcoa-kpi-icon"><i class="fas fa-sitemap"></i></span>
                    <div>
                        <div class="kcoa-kpi-label">Total Akun</div>
                        <div class="kcoa-kpi-value" id="kcoa-kpi-total">0</div>
                        <div class="kcoa-kpi-sub" id="kcoa-kpi-project-label"><?= esc($activeName !== '' ? $activeName : 'Proyek aktif') ?></div>
                    </div>
                </div>
                <div class="kcoa-kpi-card">
                    <span class="kcoa-kpi-icon kcoa-kpi-icon--info"><i class="fas fa-folder-open"></i></span>
                    <div>
                        <div class="kcoa-kpi-label">Akun Header</div>
                        <div class="kcoa-kpi-value" id="kcoa-kpi-headers">0</div>
                        <div class="kcoa-kpi-sub">Kelompok induk</div>
                    </div>
                </div>
                <div class="kcoa-kpi-card">
                    <span class="kcoa-kpi-icon kcoa-kpi-icon--success"><i class="fas fa-file-invoice-dollar"></i></span>
                    <div>
                        <div class="kcoa-kpi-label">Akun Leaf (Posting)</div>
                        <div class="kcoa-kpi-value" id="kcoa-kpi-leaves">0</div>
                        <div class="kcoa-kpi-sub">Siap dipilih di Cashout</div>
                    </div>
                </div>
                <div class="kcoa-kpi-card">
                    <span class="kcoa-kpi-icon kcoa-kpi-icon--muted"><i class="fas fa-toggle-on"></i></span>
                    <div>
                        <div class="kcoa-kpi-label">Status Akun</div>
                        <div class="kcoa-kpi-value">
                            <span id="kcoa-kpi-active">0</span>
                            <small class="text-muted font-weight-normal">/ <span id="kcoa-kpi-inactive">0</span> nonaktif</small>
                        </div>
                        <div class="kcoa-kpi-sub">Aktif / Nonaktif</div>
                    </div>
                </div>
            </div>

            <div class="card kcoa-main-card">
                <div class="kcoa-tabs-header">
                    <ul class="nav nav-tabs kcoa-nav-tabs" id="kcoa-tabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <a class="nav-link active" id="kcoa-tab-list" data-toggle="tab" href="#kcoa-pane-list" role="tab" aria-controls="kcoa-pane-list" aria-selected="true">
                                <i class="fas fa-list-ul"></i>
                                <span>Daftar Akun COA</span>
                                <span class="kcoa-tab-count" id="kcoa-tab-count-list">0</span>
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link" id="kcoa-tab-mapping" data-toggle="tab" href="#kcoa-pane-mapping" role="tab" aria-controls="kcoa-pane-mapping" aria-selected="false">
                                <i class="fas fa-link"></i>
                                <span>Mapping Default Item Cashout</span>
                                <span class="kcoa-tab-count" id="kcoa-tab-count-mapping">0</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="tab-content">
                    <!-- TAB 1: Daftar Akun COA -->
                    <div class="tab-pane fade show active" id="kcoa-pane-list" role="tabpanel" aria-labelledby="kcoa-tab-list">
                        <div class="kcoa-filter-bar">
                            <div class="kcoa-filter-fields">
                                <div class="kcoa-filter-group kcoa-filter-group--search">
                                    <label for="kcoa-filter-search">Cari Akun</label>
                                    <input type="text" id="kcoa-filter-search" class="form-control" placeholder="No. akun, nama akun, atau tipe...">
                                </div>
                                <div class="kcoa-filter-group">
                                    <label for="kcoa-filter-active">Status Aktif</label>
                                    <select id="kcoa-filter-active" class="form-control">
                                        <option value="">Semua Status</option>
                                        <option value="1">Aktif</option>
                                        <option value="0">Nonaktif</option>
                                    </select>
                                </div>
                                <div class="kcoa-filter-group">
                                    <label for="kcoa-filter-header">Jenis Akun</label>
                                    <select id="kcoa-filter-header" class="form-control">
                                        <option value="">Semua Jenis</option>
                                        <option value="1">Header</option>
                                        <option value="0">Leaf (Posting)</option>
                                    </select>
                                </div>
                                <div class="kcoa-filter-group">
                                    <label for="kcoa-filter-tipe">Tipe Akun</label>
                                    <select id="kcoa-filter-tipe" class="form-control">
                                        <option value="">Semua Tipe</option>
                                    </select>
                                </div>
                            </div>
                            <div class="kcoa-filter-actions">
                                <button type="button" id="kcoa-btn-reset-filter" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-undo mr-25"></i>Reset
                                </button>
                                <button type="button" id="kcoa-btn-refresh" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-sync-alt mr-25"></i>Refresh
                                </button>
                            </div>
                        </div>

                        <div id="kcoa-loading-bar" class="kcoa-loading-bar" hidden>
                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                            <span>Memuat daftar akun COA...</span>
                        </div>

                        <div class="table-responsive kcoa-table-wrap">
                            <table id="kcoa-table" class="table table-hover kcoa-table">
                                <thead>
                                    <tr>
                                        <th>No. Akun</th>
                                        <th>Nama Akun</th>
                                        <th>Tipe Akun</th>
                                        <th>Jenis</th>
                                        <th>Status</th>
                                        <?php if ($canManage): ?>
                                            <th class="text-center">Aksi</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody id="kcoa-table-body"></tbody>
                            </table>
                        </div>

                        <div id="kcoa-empty-state" class="kcoa-empty-state" hidden></div>
                    </div>

                    <!-- TAB 2: Mapping Default COA per Item Cashout -->
                    <div class="tab-pane fade" id="kcoa-pane-mapping" role="tabpanel" aria-labelledby="kcoa-tab-mapping">
                        <div class="kcoa-mapping-info">
                            <div>
                                <div class="divider divider-left my-0">
                                    <div class="divider-text px-0">Default COA per Item Cashout</div>
                                </div>
                                <small class="text-muted">
                                    Pilih akun COA Leaf aktif sebagai default saat membuat transaksi Cashout untuk item terkait.
                                </small>
                            </div>
                            <div class="kcoa-mapping-search-wrap">
                                <input type="text" id="kcoa-mapping-search" class="form-control" placeholder="Cari item cashout...">
                            </div>
                        </div>

                        <div class="card-body pb-0 pt-1" id="kcoa-mapping-no-leaf" hidden>
                            <div class="alert alert-warning mb-0">
                                <i class="fas fa-info-circle mr-50"></i>
                                Proyek ini belum memiliki akun COA Leaf aktif. Tambahkan akun atau lakukan Import Excel COA terlebih dahulu sebelum melakukan mapping default.
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="kcoa-mapping-table" class="table table-hover kcoa-table kcoa-mapping-table">
                                <thead>
                                    <tr>
                                        <th style="width: 60px;">#</th>
                                        <th>Item Cashout</th>
                                        <th>COA Default Saat Ini</th>
                                        <th>Pilih Akun COA Leaf Aktif</th>
                                        <th class="text-center" style="width: 130px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="kcoa-mapping-body"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<!-- Modal Tambah / Edit Akun COA -->
<div class="modal fade" id="modal-coa-form" tabindex="-1" role="dialog" aria-labelledby="modal-coa-form-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-coa-form-title">
                    <span class="detail-title-icon" aria-hidden="true"><i class="fas fa-sitemap"></i></span>
                    <span>
                        <span id="modal-coa-form-heading">Tambah Akun COA</span>
                        <small class="kcoa-modal-subtitle" id="modal-coa-form-subtitle">Lengkapi detail akun pada proyek terpilih</small>
                    </span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="kcoa-form" novalidate>
                <div class="modal-body">
                    <div id="kcoa-form-error" class="alert alert-danger" role="alert" hidden></div>
                    <input type="hidden" id="kcoa-form-id" value="">

                    <div class="card">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Identitas Akun</div>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label for="kcoa-form-no-akun">No. Akun <span class="text-danger">*</span></label>
                                    <input type="text" id="kcoa-form-no-akun" class="form-control kcoa-code" maxlength="50" placeholder="cth. 5101-01" required>
                                </div>
                                <div class="form-group col-md-8">
                                    <label for="kcoa-form-nama-akun">Nama Akun <span class="text-danger">*</span></label>
                                    <input type="text" id="kcoa-form-nama-akun" class="form-control" maxlength="255" placeholder="cth. Biaya Pembangunan Unit" required>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-6 mb-md-0">
                                    <label for="kcoa-form-tipe-akun">Tipe Akun</label>
                                    <input type="text" id="kcoa-form-tipe-akun" class="form-control" list="kcoa-tipe-akun-list" maxlength="100" placeholder="cth. Beban / Harga Pokok Penjualan">
                                    <datalist id="kcoa-tipe-akun-list">
                                        <option value="Kas &amp; Bank">
                                        <option value="Piutang Usaha">
                                        <option value="Persediaan">
                                        <option value="Aset Lancar Lainnya">
                                        <option value="Aset Tetap">
                                        <option value="Hutang Usaha">
                                        <option value="Kewajiban Lancar Lainnya">
                                        <option value="Ekuitas">
                                        <option value="Pendapatan">
                                        <option value="Harga Pokok Penjualan">
                                        <option value="Beban">
                                        <option value="Beban Lainnya">
                                        <option value="Pendapatan Lainnya">
                                    </datalist>
                                </div>
                                <div class="form-group col-md-6 mb-0">
                                    <label for="kcoa-form-sort-order">Urutan Tampil</label>
                                    <input type="number" id="kcoa-form-sort-order" class="form-control" value="0" min="0" step="1">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Hierarki &amp; Status</div>
                            </div>
                            <div class="form-group">
                                <label for="kcoa-form-parent-id">Akun Induk (Parent)</label>
                                <select id="kcoa-form-parent-id" class="form-control">
                                    <option value="">-- Tanpa Induk (Root Level 0) --</option>
                                </select>
                                <small class="form-text text-muted">Level indentasi dihitung otomatis berdasarkan akun induk yang dipilih.</small>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-6 mb-md-0">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="kcoa-form-is-header">
                                        <label class="custom-control-label" for="kcoa-form-is-header">Akun Header (Induk)</label>
                                    </div>
                                    <small class="form-text text-muted">Akun header tidak dapat dipilih sebagai akun posting Cashout.</small>
                                </div>
                                <div class="form-group col-md-6 mb-0">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="kcoa-form-is-active" checked>
                                        <label class="custom-control-label" for="kcoa-form-is-active">Status Aktif</label>
                                    </div>
                                    <small class="form-text text-muted">Hanya akun aktif yang tersedia saat pengajuan Cashout.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="kcoa-btn-save-coa">
                        <i class="fas fa-save mr-50"></i>Simpan Akun
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Import Excel COA -->
<div class="modal fade" id="modal-coa-import" tabindex="-1" role="dialog" aria-labelledby="modal-coa-import-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-coa-import-title">
                    <span class="detail-title-icon" aria-hidden="true"><i class="fas fa-file-excel"></i></span>
                    <span>
                        Import Excel Master COA
                        <small class="kcoa-modal-subtitle">Target proyek: <strong id="kcoa-import-project-name"><?= esc($activeName) ?></strong></small>
                    </span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="card">
                    <div class="card-body">
                        <div class="divider divider-left mt-0">
                            <div class="divider-text">Langkah 1 — Pilih File Excel &amp; Validasi</div>
                        </div>

                        <div class="kcoa-format-box mb-1">
                            <strong>Format Excel yang Didukung:</strong>
                            <ul>
                                <li><strong>Export Daftar Akun Accurate</strong> (kolom bertingkat <code>No. Akun</code>, <code>Nama Akun</code>, <code>Tipe Akun</code>).</li>
                                <li><strong>Template 4 Kolom</strong> dengan header: <code>No. Akun</code>, <code>Nama Akun</code>, <code>Tipe Akun</code>, dan <code>Tingkat Indentasi</code> (0, 1, 2, ...).</li>
                                <li>Format file <code>.xlsx</code> atau <code>.xls</code> dengan ukuran maksimal 10 MB. Akun dengan nomor yang sama pada proyek ini akan diperbarui (upsert).</li>
                            </ul>
                        </div>

                        <input type="file" id="kcoa-import-file" class="d-none" accept=".xlsx,.xls">
                        <div id="kcoa-import-dropzone" class="bpb-dropzone kcoa-dropzone" role="button" tabindex="0" aria-label="Unggah file Excel COA (.xlsx atau .xls)">
                            <i class="fas fa-cloud-upload-alt" aria-hidden="true"></i>
                            <strong>Tarik file Excel COA ke sini atau klik untuk memilih</strong>
                            <small>Mendukung .xlsx / .xls · Maksimal 10 MB</small>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="kcoa-import-select-file-btn">Pilih File Excel</button>
                        </div>

                        <div id="kcoa-import-file-info" class="kcoa-selected-file-bar" hidden>
                            <div class="kcoa-selected-file-meta">
                                <i class="fas fa-file-excel text-success fa-lg"></i>
                                <div>
                                    <div class="kcoa-selected-file-name" id="kcoa-import-file-name"></div>
                                    <small class="text-muted" id="kcoa-import-file-size"></small>
                                </div>
                            </div>
                            <div class="d-flex align-items-center" style="gap: .45rem;">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="kcoa-import-clear-file">
                                    <i class="fas fa-times mr-25"></i>Ganti File
                                </button>
                                <button type="button" class="btn btn-sm btn-primary" id="kcoa-btn-import-preview">
                                    <i class="fas fa-search mr-25"></i>Preview &amp; Validasi
                                </button>
                            </div>
                        </div>

                        <div id="kcoa-import-error" class="alert alert-danger mt-1 mb-0" role="alert" hidden></div>
                    </div>
                </div>

                <div id="kcoa-import-result" hidden>
                    <div class="card">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Langkah 2 — Ringkasan Validasi &amp; Pratinjau</div>
                            </div>

                            <div class="kcoa-import-summary-grid">
                                <div class="kcoa-import-stat">
                                    <div class="kcoa-import-stat-label">Total Baris</div>
                                    <div class="kcoa-import-stat-value" id="kcoa-import-stat-total">0</div>
                                </div>
                                <div class="kcoa-import-stat kcoa-import-stat--success">
                                    <div class="kcoa-import-stat-label">Valid</div>
                                    <div class="kcoa-import-stat-value" id="kcoa-import-stat-valid">0</div>
                                </div>
                                <div class="kcoa-import-stat kcoa-import-stat--danger" id="kcoa-import-stat-error-wrap">
                                    <div class="kcoa-import-stat-label">Error</div>
                                    <div class="kcoa-import-stat-value" id="kcoa-import-stat-error">0</div>
                                </div>
                                <div class="kcoa-import-stat">
                                    <div class="kcoa-import-stat-label">Header</div>
                                    <div class="kcoa-import-stat-value" id="kcoa-import-stat-header">0</div>
                                </div>
                                <div class="kcoa-import-stat">
                                    <div class="kcoa-import-stat-label">Leaf (Posting)</div>
                                    <div class="kcoa-import-stat-value" id="kcoa-import-stat-leaf">0</div>
                                </div>
                            </div>

                            <div id="kcoa-import-errors-box" class="card kcoa-import-errors-card mb-1" hidden>
                                <div class="kcoa-import-errors-header">
                                    <i class="fas fa-exclamation-circle mr-50"></i>Ditemukan Error Validasi — Perbaiki file Excel sebelum menyimpan
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered mb-0">
                                        <thead>
                                            <tr>
                                                <th style="width: 90px;">Baris Excel</th>
                                                <th style="width: 140px;">No. Akun</th>
                                                <th style="width: 220px;">Nama Akun</th>
                                                <th>Pesan Error</th>
                                            </tr>
                                        </thead>
                                        <tbody id="kcoa-import-errors-body"></tbody>
                                    </table>
                                </div>
                            </div>

                            <div id="kcoa-import-preview-card">
                                <div class="kcoa-preview-scroll">
                                    <table class="table table-sm table-hover kcoa-preview-table" id="kcoa-import-preview-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 75px;">Baris</th>
                                                <th>No. Akun</th>
                                                <th>Nama Akun</th>
                                                <th>Tipe Akun</th>
                                                <th style="width: 75px;">Level</th>
                                                <th>Induk</th>
                                                <th style="width: 95px;">Jenis</th>
                                            </tr>
                                        </thead>
                                        <tbody id="kcoa-import-preview-body"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <small class="text-muted">Tombol simpan aktif jika seluruh baris valid tanpa error.</small>
                <div class="d-flex align-items-center" style="gap: .5rem;">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-primary" id="kcoa-btn-import-commit" disabled>
                        <i class="fas fa-check-circle mr-50"></i>Simpan Import ke Proyek
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('app-assets/vendors/js/vendors.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/extensions/sweetalert2.all.min.js') ?>"></script>
<script src="<?= base_url('app-assets/vendors/js/forms/select/select2.full.min.js') ?>"></script>
<script>
window.KEUANGAN_COA_CONFIG = <?= json_encode([
    'urls' => [
        'meta'            => base_url('api/keuangan/coa/meta'),
        'list'            => base_url('api/keuangan/coa/list'),
        'save'            => base_url('api/keuangan/coa/save'),
        'toggleActive'    => base_url('api/keuangan/coa/toggle-active'),
        'importPreview'   => base_url('api/keuangan/coa/import-preview'),
        'importCommit'    => base_url('api/keuangan/coa/import-commit'),
        'saveItemDefault' => base_url('api/keuangan/coa/item-default/save'),
    ],
    'csrfName'      => csrf_token(),
    'csrfHash'      => csrf_hash(),
    'activeProject' => $activeProject,
    'proyekList'    => $proyekList,
    'itemDefaults'  => $metaData['list_item_cashout'] ?? [],
    'canManage'     => $canManage,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= base_url('assets/js/keuangan-coa.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/keuangan-coa.js') ?>"></script>

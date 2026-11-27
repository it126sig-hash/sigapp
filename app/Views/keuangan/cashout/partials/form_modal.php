<?php
$proyekList  = is_array($proyekList ?? null) ? $proyekList : [];
$activeId    = (int) ($activeId ?? 0);
$todayDate   = (string) ($todayDate ?? date('Y-m-d'));
?>

<!-- Modal Form Input Cashout Multi-Kavling / Biaya Umum -->
<div class="modal fade" id="modal-cashout-form" tabindex="-1" role="dialog" aria-labelledby="kco-form-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <form class="modal-content" id="kco-form" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="kco-form-title">
                    <span class="detail-title-icon" aria-hidden="true"><i class="fas fa-cash-register"></i></span>
                    <span>
                        <span id="kco-form-heading">Input Transaksi Cashout</span>
                        <small class="kco-modal-subtitle" id="kco-form-subtitle">
                            Catat pengeluaran proyek dengan alokasi COA, multi-kavling / biaya umum, sumber departemen, dan lampiran bukti.
                        </small>
                    </span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                    <div id="kco-form-error" class="alert alert-danger" role="alert" hidden></div>
                    <div id="kco-form-prefill-info" class="alert alert-info" role="alert" hidden></div>

                    <!-- Bagian 1: Informasi Pengeluaran -->
                    <div class="card">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Bagian 1 — Informasi Pengeluaran</div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label for="kco-form-proyek">Proyek <span class="text-danger">*</span></label>
                                    <select id="kco-form-proyek" class="form-control" required>
                                        <option value="">-- Pilih Proyek --</option>
                                        <?php foreach ($proyekList as $proyek): ?>
                                            <?php $pid = (int) ($proyek['id_proyek'] ?? 0); ?>
                                            <option value="<?= $pid ?>" <?= $pid === $activeId ? 'selected' : '' ?>>
                                                <?= esc($proyek['nama_proyek'] ?? ('Proyek #' . $pid)) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="kco-form-tanggal">Tanggal Bayar <span class="text-danger">*</span></label>
                                    <input type="date" id="kco-form-tanggal" class="form-control" value="<?= esc($todayDate) ?>" required>
                                </div>
                                <div class="form-group col-md-5">
                                    <label for="kco-form-item">Item Pengeluaran <span class="text-danger">*</span></label>
                                    <select id="kco-form-item" class="form-control" required>
                                        <option value="">-- Pilih Item Pengeluaran --</option>
                                    </select>
                                    <small class="form-text text-muted">Jika item sudah dipetakan di Master COA, akun COA biaya akan terisi otomatis.</small>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="kco-form-coa">Akun COA Biaya <span class="text-danger">*</span></label>
                                    <select id="kco-form-coa" class="form-control" required>
                                        <option value="">-- Pilih Akun COA Biaya --</option>
                                    </select>
                                    <small id="kco-form-coa-hint" class="kco-coa-hint">Hanya akun COA Leaf aktif milik proyek terpilih yang dapat dipilih.</small>
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="kco-form-coa-kas">Akun Kas / Bank <span class="text-muted font-weight-normal">(Opsional)</span></label>
                                    <select id="kco-form-coa-kas" class="form-control">
                                        <option value="">-- Tidak ditentukan --</option>
                                    </select>
                                    <small class="form-text text-muted">Sumber kas/bank pencairan dana bila perlu dicatat pada jurnal kas.</small>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-4 mb-md-0">
                                    <label for="kco-form-penerima">Penerima / Vendor <span class="text-muted font-weight-normal">(Opsional)</span></label>
                                    <input type="text" id="kco-form-penerima" class="form-control" maxlength="150" placeholder="cth. PT Sinar Karya / Mandor Budi">
                                </div>
                                <div class="form-group col-md-4 mb-md-0">
                                    <label for="kco-form-total">Total Nominal Cashout <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">Rp</span>
                                        </div>
                                        <input type="text" inputmode="decimal" id="kco-form-total" class="form-control text-right kco-money" placeholder="0" required>
                                    </div>
                                    <small class="form-text text-muted">Nilai total transaksi yang dibayarkan (dalam Rupiah).</small>
                                </div>
                                <div class="form-group col-md-4 mb-0">
                                    <label for="kco-form-keterangan">Keterangan <span class="text-muted font-weight-normal">(Opsional)</span></label>
                                    <textarea id="kco-form-keterangan" class="form-control" rows="1" placeholder="Catatan pembayaran, termin, atau nomor referensi..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 2: Target Alokasi -->
                    <div class="card">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Bagian 2 — Target Alokasi (Multi-Kavling / Biaya Umum Proyek)</div>
                            </div>

                            <div class="form-row align-items-end mb-75">
                                <div class="form-group col-md-4 mb-md-0">
                                    <label for="kco-form-cluster">Filter Bantu: Cluster</label>
                                    <select id="kco-form-cluster" class="form-control">
                                        <option value="">Semua Cluster</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-4 mb-md-0">
                                    <label for="kco-form-jalan">Filter Bantu: Jalan / Blok</label>
                                    <select id="kco-form-jalan" class="form-control">
                                        <option value="">Semua Jalan</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-4 mb-0 text-md-right">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="kco-btn-clear-kavling">
                                        <i class="fas fa-eraser mr-25"></i>Kosongkan Kavling (Biaya Umum)
                                    </button>
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="d-flex flex-wrap align-items-center justify-content-between mb-25" style="gap: .5rem;">
                                    <label for="kco-form-kavling" class="mb-0">
                                        Pilih Kavling <span class="text-muted font-weight-normal">(Opsional — biarkan kosong untuk Biaya Umum Proyek)</span>
                                    </label>
                                    <span id="kco-kavling-loading" class="text-primary small" hidden>
                                        <span class="spinner-border spinner-border-sm mr-25" role="status" aria-hidden="true"></span>Memuat kavling...
                                    </span>
                                </div>
                                <select id="kco-form-kavling" class="form-control" multiple="multiple"></select>
                                <small class="form-text text-muted">
                                    Seluruh kavling pada proyek terpilih (baik yang sudah ada konsumen maupun yang belum memiliki konsumen) dapat dipilih.
                                </small>
                            </div>

                            <!-- 0 Kavling: Banner Biaya Umum -->
                            <div id="kco-umum-preview" class="kco-target-banner kco-target-banner--umum" role="status">
                                <i class="fas fa-building mt-25" aria-hidden="true"></i>
                                <div>
                                    <strong>Umum (tanpa kavling)</strong> — 100% total transaksi
                                    (<strong id="kco-umum-total-label">Rp 0</strong>) dicatat sebagai
                                    <strong>Biaya Umum Proyek</strong>.
                                </div>
                            </div>

                            <!-- 1 Kavling: Banner Alokasi Langsung -->
                            <div id="kco-single-preview" class="kco-target-banner kco-target-banner--single" role="status" hidden>
                                <i class="fas fa-home mt-25" aria-hidden="true"></i>
                                <div>
                                    <strong>Alokasi Langsung (1 Kavling)</strong> — 100% total transaksi
                                    (<strong id="kco-single-total-label">Rp 0</strong>) dialokasikan ke kavling
                                    <strong id="kco-single-kavling-label">-</strong>.
                                </div>
                            </div>

                            <!-- >= 2 Kavling: Kalkulator Bagi Rata / Manual -->
                            <div id="kco-multi-preview" hidden>
                                <div class="kco-alloc-toolbar">
                                    <div class="kco-alloc-mode-group">
                                        <span class="font-weight-bold text-dark small">Mode Alokasi Multi-Kavling:</span>
                                        <div class="custom-control custom-radio custom-control-inline mb-0">
                                            <input type="radio" id="kco-mode-auto" name="kco_alloc_mode" class="custom-control-input" value="auto_equal" checked>
                                            <label class="custom-control-label" for="kco-mode-auto">Bagi Rata Otomatis</label>
                                        </div>
                                        <div class="custom-control custom-radio custom-control-inline mb-0">
                                            <input type="radio" id="kco-mode-manual" name="kco_alloc_mode" class="custom-control-input" value="manual">
                                            <label class="custom-control-label" for="kco-mode-manual">Manual / Breakdown</label>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="kco-btn-fill-equal" hidden>
                                        <i class="fas fa-equals mr-25"></i>Isi Rata
                                    </button>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-sm table-hover kco-alloc-table" id="kco-alloc-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 48px;">#</th>
                                                <th>Kavling</th>
                                                <th>Cluster &amp; Konsumen</th>
                                                <th class="text-right" style="width: 220px;">Nominal Alokasi (Rp)</th>
                                            </tr>
                                        </thead>
                                        <tbody id="kco-alloc-body"></tbody>
                                    </table>
                                </div>

                                <div id="kco-diff-indicator" class="kco-diff-bar kco-diff-bar--valid" role="status">
                                    <span id="kco-diff-summary">Total Alokasi: Rp 0 dari Total Cashout: Rp 0</span>
                                    <span id="kco-diff-status">Selisih = Rp 0 (Seimbang)</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 3: Tautan Sumber Pembayaran Departemen -->
                    <div class="card">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Bagian 3 — Tautan Sumber Pembayaran Departemen (Opsional)</div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between mb-75" style="gap: .5rem;">
                                <small class="text-muted">
                                    Hubungkan transaksi Cashout ini ke input pembayaran dari departemen lain (misal Produksi atau Subkon / Kontraktor) bila dibayarkan sebagai realisasi kas.
                                </small>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="kco-btn-pick-source">
                                    <i class="fas fa-link mr-25"></i>Pilih dari Pembayaran Departemen
                                </button>
                            </div>

                            <!-- Inline Source Picker Panel -->
                            <div id="kco-source-picker-panel" class="kco-source-picker-panel" hidden>
                                <div class="kco-source-picker-head">
                                    <strong class="small text-dark">
                                        <i class="fas fa-search-dollar mr-25 text-primary"></i>
                                        Sumber Pembayaran Tersedia (Sisa &gt; Rp 0)
                                    </strong>
                                    <div class="d-flex align-items-center" style="gap: .45rem;">
                                        <input type="text" id="kco-source-picker-search" class="form-control form-control-sm" style="min-width: 220px;" placeholder="Cari item, SPK, subkon, kavling, keterangan...">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="kco-btn-close-picker">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                                <div id="kco-source-picker-loading" class="kco-loading-bar" hidden>
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                    <span>Memuat sumber pembayaran departemen...</span>
                                </div>
                                <div class="kco-source-picker-list">
                                    <table class="table table-sm table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>Tanggal</th>
                                                <th>Departemen</th>
                                                <th>Item &amp; Keterangan</th>
                                                <th>Kavling</th>
                                                <th class="text-right">Sisa</th>
                                                <th class="text-center" style="width: 110px;">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="kco-source-picker-body"></tbody>
                                    </table>
                                </div>
                            </div>

                            <div id="kco-sources-empty" class="kco-sources-empty">
                                <i class="fas fa-unlink mr-25"></i>
                                Belum ada sumber pembayaran departemen yang ditautkan. Kosongkan jika transaksi ini adalah pengeluaran langsung.
                            </div>

                            <div id="kco-sources-table-wrap" hidden>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover kco-sources-table" id="kco-sources-table">
                                        <thead>
                                            <tr>
                                                <th>Departemen</th>
                                                <th>Item &amp; Tanggal</th>
                                                <th>Kavling</th>
                                                <th class="text-right">Sisa Tersedia</th>
                                                <th class="text-right" style="width: 200px;">Nominal Dicover (Rp)</th>
                                                <th class="text-center" style="width: 65px;">Hapus</th>
                                            </tr>
                                        </thead>
                                        <tbody id="kco-sources-body"></tbody>
                                    </table>
                                </div>
                                <div id="kco-sources-summary" class="kco-sources-summary">
                                    <span>
                                        Total Dicover Sumber: <strong id="kco-sources-total-covered">Rp 0</strong>
                                        <span class="text-muted mx-50">|</span>
                                        Total Cashout: <strong id="kco-sources-total-cashout">Rp 0</strong>
                                    </span>
                                    <span id="kco-sources-warning" class="text-danger font-weight-bold" hidden></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 4: Lampiran Bukti -->
                    <div class="card mb-0">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Bagian 4 — Lampiran Bukti Pembayaran (Opsional)</div>
                            </div>

                            <input type="file" id="kco-form-lampiran" class="d-none" accept=".pdf,.jpg,.jpeg,.png,.webp">
                            <div id="kco-dropzone" class="bpb-dropzone" role="button" tabindex="0" aria-label="Unggah lampiran bukti cashout (PDF atau gambar)">
                                <i class="fas fa-cloud-upload-alt" aria-hidden="true"></i>
                                <strong>Tarik file bukti bayar ke sini atau klik untuk memilih</strong>
                                <small>Mendukung PDF, JPG, JPEG, PNG, atau WEBP · Maksimal 10 MB</small>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="kco-select-file-btn">Pilih File Lampiran</button>
                            </div>

                            <div id="kco-file-preview" class="kco-file-preview-bar" hidden>
                                <div class="kco-file-preview-meta">
                                    <img id="kco-file-thumb" class="kco-file-thumb" src="" alt="Preview lampiran" hidden>
                                    <span id="kco-file-icon" class="detail-title-icon"><i class="fas fa-file-alt"></i></span>
                                    <div>
                                        <div class="kco-file-name" id="kco-file-name"></div>
                                        <small class="text-muted" id="kco-file-size"></small>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger" id="kco-btn-remove-file">
                                    <i class="fas fa-trash-alt mr-25"></i>Hapus File
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer justify-content-between">
                    <small class="text-muted" id="kco-form-footer-note">
                        Pastikan Akun COA Biaya dan nominal alokasi sudah sesuai sebelum menyimpan.
                    </small>
                    <div class="d-flex align-items-center kco-form-footer-actions" style="gap: .5rem;">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="kco-btn-submit">
                            <i class="fas fa-save mr-50"></i>Simpan Cashout
                        </button>
                    </div>
                </div>
        </form>
    </div>
</div>

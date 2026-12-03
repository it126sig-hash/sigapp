<?php
$proyekList = is_array($proyekList ?? null) ? $proyekList : [];
?>

<!-- Modal Lengkapi / Edit Akun COA Cashout -->
<div class="modal fade" id="modal-cashout-edit-coa" tabindex="-1" role="dialog" aria-labelledby="kco-edit-coa-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <form class="modal-content" id="kco-edit-coa-form" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="kco-edit-coa-title">
                    <span class="detail-title-icon" aria-hidden="true"><i class="fas fa-tags"></i></span>
                    <span>
                        <span id="kco-edit-coa-heading">Lengkapi Akun COA</span>
                        <small class="kco-modal-subtitle" id="kco-edit-coa-subtitle">
                            Tetapkan atau koreksi akun COA biaya dan kas/bank tanpa mengubah nominal transaksi.
                        </small>
                    </span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div id="kco-edit-coa-error" class="alert alert-danger" role="alert" hidden></div>

                <div id="kco-edit-coa-loading" class="kco-loading-bar mb-1" hidden>
                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                    <span>Memuat daftar akun COA proyek...</span>
                </div>

                <!-- Card 1: Ringkasan Transaksi -->
                <div class="card">
                    <div class="card-body">
                        <div class="divider divider-left mt-0">
                            <div class="divider-text">Ringkasan Transaksi Cashout</div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">No. Voucher</div>
                                    <div class="info-value kco-code" id="kco-edit-coa-voucher">-</div>
                                </div>
                                <div class="info-row">
                                    <div class="info-label">Tanggal Bayar</div>
                                    <div class="info-value" id="kco-edit-coa-tanggal">-</div>
                                </div>
                                <div class="info-row mb-md-0">
                                    <div class="info-label">Item Pengeluaran</div>
                                    <div class="info-value" id="kco-edit-coa-item">-</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">Total Pengeluaran</div>
                                    <div class="info-value kco-money text-primary" id="kco-edit-coa-total">Rp 0</div>
                                </div>
                                <div class="info-row">
                                    <div class="info-label">Penerima / Vendor</div>
                                    <div class="info-value" id="kco-edit-coa-penerima">-</div>
                                </div>
                                <div class="info-row mb-0">
                                    <div class="info-label">Target Alokasi</div>
                                    <div class="info-value" id="kco-edit-coa-target">-</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Pilihan Proyek (jika kosong) & Akun COA -->
                <div class="card mb-0">
                    <div class="card-body">
                        <div class="divider divider-left mt-0">
                            <div class="divider-text">Pengaturan Akun COA</div>
                        </div>

                        <input type="hidden" id="kco-edit-coa-id" value="">

                        <div id="kco-edit-coa-proyek-static" class="info-row mb-1" hidden>
                            <div class="info-label">Proyek Transaksi</div>
                            <div class="info-value" id="kco-edit-coa-proyek-name">-</div>
                        </div>

                        <div id="kco-edit-coa-proyek-group" class="form-group" hidden>
                            <label for="kco-edit-coa-proyek">Proyek Transaksi <span class="text-danger">*</span></label>
                            <select id="kco-edit-coa-proyek" class="form-control">
                                <option value="">-- Pilih Proyek --</option>
                                <?php foreach ($proyekList as $proyek): ?>
                                    <?php $pid = (int) ($proyek['id_proyek'] ?? 0); ?>
                                    <?php if ($pid > 0): ?>
                                        <option value="<?= $pid ?>">
                                            <?= esc($proyek['nama_proyek'] ?? ('Proyek #' . $pid)) ?>
                                        </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">
                                Transaksi historis ini belum memiliki proyek. Pilih proyek terlebih dahulu agar daftar akun COA dapat dimuat.
                            </small>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6 mb-md-0">
                                <label for="kco-edit-coa-akun">Akun COA Biaya <span class="text-danger">*</span></label>
                                <select id="kco-edit-coa-akun" class="form-control" required>
                                    <option value="">-- Pilih Akun COA Biaya --</option>
                                </select>
                                <small id="kco-edit-coa-hint" class="kco-coa-hint">
                                    Hanya akun COA Leaf aktif milik proyek terkait yang dapat dipilih.
                                </small>
                            </div>
                            <div class="form-group col-md-6 mb-0">
                                <label for="kco-edit-coa-kas">Akun Kas / Bank <span class="text-muted font-weight-normal">(Opsional)</span></label>
                                <select id="kco-edit-coa-kas" class="form-control">
                                    <option value="">-- Tidak ditentukan --</option>
                                </select>
                                <small class="form-text text-muted">
                                    Opsional: sumber kas/bank pencairan dana transaksi ini.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer justify-content-between">
                <small class="text-muted">
                    Perubahan hanya memperbarui akun COA tanpa mengubah nominal, alokasi, maupun sumber pembayaran.
                </small>
                <div class="d-flex align-items-center kco-form-footer-actions" style="gap: .5rem;">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="kco-edit-coa-submit">
                        <i class="fas fa-save mr-50"></i>Simpan COA
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php
$canVoid    = ! empty($canVoid);
$canEditCoa = ! empty($canEditCoa);
?>

<!-- Modal Detail & Void Cashout -->
<div class="modal fade" id="modal-cashout-detail" tabindex="-1" role="dialog" aria-labelledby="kco-detail-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="kco-detail-title">
                    <span class="detail-title-icon" aria-hidden="true"><i class="fas fa-receipt"></i></span>
                    <span>
                        <span id="kco-detail-voucher">Detail Transaksi Cashout</span>
                        <small class="kco-modal-subtitle" id="kco-detail-subtitle">Rincian voucher, alokasi kavling/umum, dan tautan sumber</small>
                    </span>
                </h5>
                <div class="kco-modal-header-right">
                    <span id="kco-detail-status-badge"></span>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>

            <div class="modal-body">
                <div id="kco-detail-loading" class="kco-loading-bar mb-1" hidden>
                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                    <span>Memuat detail transaksi cashout...</span>
                </div>

                <div id="kco-detail-error" class="alert alert-danger" role="alert" hidden></div>

                <div id="kco-detail-content" hidden>
                    <div id="kco-detail-void-alert" class="alert alert-danger kco-void-alert" role="alert" hidden>
                        <i class="fas fa-ban mt-25" aria-hidden="true"></i>
                        <div>
                            <strong>Transaksi Dibatalkan (VOID)</strong>
                            <div id="kco-detail-void-reason" class="mt-25"></div>
                            <small id="kco-detail-void-meta" class="d-block mt-25"></small>
                        </div>
                    </div>

                    <!-- Card 1: Informasi Transaksi -->
                    <div class="card">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Informasi Transaksi</div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-row">
                                        <div class="info-label">No. Voucher</div>
                                        <div class="info-value kco-code" id="kco-detail-no-voucher">-</div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Tanggal Bayar</div>
                                        <div class="info-value" id="kco-detail-tanggal">-</div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Proyek</div>
                                        <div class="info-value" id="kco-detail-proyek">-</div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Item Pengeluaran</div>
                                        <div class="info-value" id="kco-detail-item">-</div>
                                    </div>
                                    <div class="info-row mb-md-0">
                                        <div class="info-label">Dibuat Oleh</div>
                                        <div class="info-value" id="kco-detail-creator">-</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-row">
                                        <div class="info-label">Akun COA Biaya</div>
                                        <div class="info-value" id="kco-detail-coa">-</div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Akun Kas / Bank</div>
                                        <div class="info-value" id="kco-detail-coa-kas">-</div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Penerima / Vendor</div>
                                        <div class="info-value" id="kco-detail-penerima">-</div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Total Pengeluaran</div>
                                        <div class="info-value kco-money text-primary" id="kco-detail-total">Rp 0</div>
                                    </div>
                                    <div class="info-row mb-0">
                                        <div class="info-label">Keterangan</div>
                                        <div class="info-value" id="kco-detail-keterangan">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: Rincian Alokasi -->
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex flex-wrap align-items-center justify-content-between mb-50" style="gap: .5rem;">
                                <div class="divider divider-left my-0 flex-grow-1">
                                    <div class="divider-text">Rincian Alokasi Target</div>
                                </div>
                                <span id="kco-detail-target-badge"></span>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm table-hover kco-detail-table" id="kco-detail-alloc-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 48px;">#</th>
                                            <th>Target / Kavling</th>
                                            <th>Cluster &amp; Konsumen</th>
                                            <th>Metode</th>
                                            <th class="text-right">Nominal Alokasi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="kco-detail-alloc-body"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: Tautan Sumber Pembayaran Departemen -->
                    <div class="card" id="kco-detail-sources-card">
                        <div class="card-body">
                            <div class="d-flex flex-wrap align-items-center justify-content-between mb-50" style="gap: .5rem;">
                                <div class="divider divider-left my-0 flex-grow-1">
                                    <div class="divider-text">Sumber Pembayaran Departemen Terkait</div>
                                </div>
                                <small class="text-muted">Total Dicover: <strong id="kco-detail-sources-total">Rp 0</strong></small>
                            </div>

                            <div class="table-responsive" id="kco-detail-sources-table-wrap">
                                <table class="table table-sm table-hover kco-detail-table" id="kco-detail-sources-table">
                                    <thead>
                                        <tr>
                                            <th>Departemen</th>
                                            <th>Item &amp; Tanggal</th>
                                            <th>Kavling</th>
                                            <th class="text-right">Dicover</th>
                                            <th class="text-right">Snapshot / Terkini</th>
                                        </tr>
                                    </thead>
                                    <tbody id="kco-detail-sources-body"></tbody>
                                </table>
                            </div>

                            <div id="kco-detail-sources-empty" class="text-muted small py-25" hidden>
                                Tidak ada tautan sumber pembayaran departemen pada transaksi ini.
                            </div>
                        </div>
                    </div>

                    <!-- Card 4: Lampiran Bukti -->
                    <div class="card mb-0" id="kco-detail-lampiran-card">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Lampiran Bukti Pembayaran</div>
                            </div>

                            <div id="kco-detail-lampiran-box" class="kco-lampiran-box" hidden>
                                <div class="d-flex align-items-center" style="gap: .65rem; min-width: 0;">
                                    <span class="detail-title-icon"><i class="fas fa-paperclip"></i></span>
                                    <div style="min-width: 0;">
                                        <div class="font-weight-bold text-dark" id="kco-detail-lampiran-name" style="overflow-wrap: anywhere;">-</div>
                                        <small class="text-muted">Akses aman melalui FileAccessService</small>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center" style="gap: .45rem;">
                                    <a href="#" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary" id="kco-detail-lampiran-view">
                                        <i class="fas fa-external-link-alt mr-25"></i>Lihat
                                    </a>
                                    <a href="#" class="btn btn-sm btn-primary" id="kco-detail-lampiran-download">
                                        <i class="fas fa-download mr-25"></i>Unduh
                                    </a>
                                </div>
                            </div>

                            <div id="kco-detail-lampiran-empty" class="text-muted small py-25">
                                Tidak ada lampiran bukti yang diunggah untuk transaksi ini.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer justify-content-between">
                <small class="text-muted">Transaksi yang di-void tidak dihitung dalam realisasi biaya proyek &amp; buku besar.</small>
                <div class="d-flex align-items-center" style="gap: .5rem;">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
                    <?php if ($canEditCoa): ?>
                        <button type="button" class="btn btn-primary" id="kco-detail-btn-edit-coa" hidden>
                            <i class="fas fa-tags mr-50"></i><span id="kco-detail-btn-edit-coa-label">Edit COA</span>
                        </button>
                    <?php endif; ?>
                    <?php if ($canVoid): ?>
                        <button type="button" class="btn btn-danger" id="kco-detail-btn-void" hidden>
                            <i class="fas fa-ban mr-50"></i>Void Cashout
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

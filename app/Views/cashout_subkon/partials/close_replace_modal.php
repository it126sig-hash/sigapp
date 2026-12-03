<div class="modal fade text-left" id="modal-subkon-close-replace" tabindex="-1" role="dialog"
    aria-labelledby="modal-subkon-close-replace-label" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-scrollable modal-xl" role="document">
        <form id="form-subkon-close-replace" class="modal-content" autocomplete="off" novalidate>
            <div class="modal-header">
                <div class="cos-cr-title-wrap">
                    <span class="cos-cr-title-icon" aria-hidden="true">
                        <i class="fas fa-exchange-alt" id="cr-header-icon"></i>
                    </span>
                    <div class="min-w-0">
                        <h5 class="modal-title mb-0" id="modal-subkon-close-replace-label">Hentikan / Ganti Subkontraktor</h5>
                        <small class="cos-cr-subtitle" id="cr-header-subtitle">Kelola penghentian kontrak atau peralihan pekerjaan ke subkon penerus</small>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body cos-cr-body">
                <input type="hidden" id="cr-old-contract-id" value="">

                <!-- Loading State -->
                <div id="cr-loading-state" class="card" hidden>
                    <div class="card-body text-center py-3 text-muted">
                        <i class="fas fa-spinner fa-spin mr-50"></i> Memuat detail kontrak SPK Subkon...
                    </div>
                </div>

                <!-- Error Banner -->
                <div id="cr-error-banner" class="alert alert-danger" role="alert" hidden></div>

                <div id="cr-main-content">
                    <!-- Ringkasan Kontrak Lama -->
                    <div class="card cos-cr-summary-card">
                        <div class="card-body">
                            <div class="divider divider-left mt-0">
                                <div class="divider-text">Ringkasan Kontrak Lama</div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 col-sm-6">
                                    <div class="info-row">
                                        <div class="info-label">No. SPK Lama</div>
                                        <div class="info-value cos-mono" id="cr-old-nomor-surat">-</div>
                                    </div>
                                </div>
                                <div class="col-md-4 col-sm-6">
                                    <div class="info-row">
                                        <div class="info-label">Subkon Lama</div>
                                        <div class="info-value" id="cr-old-subkon">-</div>
                                    </div>
                                </div>
                                <div class="col-md-4 col-12">
                                    <div class="info-row">
                                        <div class="info-label">Daftar Kavling</div>
                                        <div class="info-value" id="cr-old-kavlings">-</div>
                                    </div>
                                </div>
                                <div class="col-md-4 col-sm-6">
                                    <div class="info-row">
                                        <div class="info-label">Nilai Kontrak Awal</div>
                                        <div class="info-value" id="cr-old-total-nominal">Rp 0</div>
                                    </div>
                                </div>
                                <div class="col-md-4 col-sm-6">
                                    <div class="info-row">
                                        <div class="info-label">Sudah Dibayar</div>
                                        <div class="info-value text-success" id="cr-old-total-paid">Rp 0</div>
                                    </div>
                                </div>
                                <div class="col-md-4 col-12">
                                    <div class="info-row">
                                        <div class="info-label">Sisa Belum Dibayar</div>
                                        <div class="info-value text-warning" id="cr-old-total-remaining">Rp 0</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Prediksi Status Akhir Otomatis -->
                            <div id="cr-status-prediction" class="cos-cr-prediction mt-50" role="status">
                                <i class="fas fa-info-circle mr-50" aria-hidden="true"></i>
                                <span id="cr-status-prediction-text">Status akhir kontrak lama akan ditentukan otomatis berdasarkan realisasi pembayaran.</span>
                            </div>
                        </div>
                    </div>

                    <!-- Mode Switcher Pills -->
                    <div class="card cos-cr-tabs-card">
                        <div class="card-body">
                            <ul class="nav nav-pills cos-cr-mode-pills" id="cr-mode-pills" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" id="cr-tab-close" data-toggle="pill" href="#cr-pane-close"
                                        data-mode="close" role="tab" aria-controls="cr-pane-close" aria-selected="true">
                                        <i class="fas fa-ban mr-50" aria-hidden="true"></i>Hentikan / Void Kontrak
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="cr-tab-replace" data-toggle="pill" href="#cr-pane-replace"
                                        data-mode="replace" role="tab" aria-controls="cr-pane-replace" aria-selected="false">
                                        <i class="fas fa-exchange-alt mr-50" aria-hidden="true"></i>Ganti Subkon (Buat SPK Baru)
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="tab-content" id="cr-mode-tab-content">
                        <!-- MODE 1: Hentikan / Void Kontrak -->
                        <div class="tab-pane fade show active" id="cr-pane-close" role="tabpanel" aria-labelledby="cr-tab-close">
                            <div class="card mb-0">
                                <div class="card-body">
                                    <div class="divider divider-left mt-0">
                                        <div class="divider-text">Konfirmasi Penghentian / Void Kontrak</div>
                                    </div>
                                    <div class="cos-cr-callout cos-cr-callout--danger mb-1">
                                        <div class="font-weight-bold mb-25">
                                            <i class="fas fa-exclamation-triangle mr-50" aria-hidden="true"></i>Dampak Penutupan Kontrak
                                        </div>
                                        <ul class="mb-0 pl-1">
                                            <li>Seluruh termin yang <strong>belum dibayar</strong> akan diubah menjadi status <strong>Void / Dibatalkan</strong> dan tidak dapat dicairkan lagi.</li>
                                            <li>Termin yang sudah dibayar (penuh maupun parsial) tetap tersimpan sebagai riwayat pembayaran aktual.</li>
                                            <li>Seluruh <strong>kavling pada SPK ini akan terbuka kembali</strong> agar dapat dibuatkan SPK baru di kemudian hari.</li>
                                        </ul>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label for="cr-close-alasan">Alasan Penghentian / Pembatalan <span class="text-danger">*</span></label>
                                        <textarea id="cr-close-alasan" class="form-control" rows="3"
                                            placeholder="Tuliskan alasan penghentian atau pembatalan kontrak SPK secara jelas..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- MODE 2: Ganti Subkon di Tengah Pekerjaan -->
                        <div class="tab-pane fade" id="cr-pane-replace" role="tabpanel" aria-labelledby="cr-tab-replace">
                            <div class="card">
                                <div class="card-body">
                                    <div class="divider divider-left mt-0">
                                        <div class="divider-text">Alasan &amp; Kavling yang Dialihkan</div>
                                    </div>
                                    <div class="form-group">
                                        <label for="cr-replace-alasan">Alasan Ganti Subkon <span class="text-danger">*</span></label>
                                        <textarea id="cr-replace-alasan" class="form-control" rows="2"
                                            placeholder="Contoh: Progres subkon sebelumnya terhambat, pekerjaan dilanjutkan oleh subkon baru..."></textarea>
                                    </div>
                                    <div class="form-group mb-0">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-50" style="gap:.4rem;">
                                            <label class="mb-0">Kavling yang Dialihkan ke SPK Baru <span class="text-danger">*</span></label>
                                            <small class="text-muted" id="cr-replace-kavling-count">0 kavling dipilih</small>
                                        </div>
                                        <div id="cr-replace-kavling-list" class="cos-cr-kavling-grid"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-body">
                                    <div class="divider divider-left mt-0">
                                        <div class="divider-text">Data Subkon Baru &amp; Detail SPK Penerus</div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="cr-replace-id-subkon">Pilih Subkon Baru (atau ketik nama baru)</label>
                                                <select id="cr-replace-id-subkon" class="form-control" style="width:100%;"></select>
                                                <div class="cos-subkon-toolbar mt-50" id="cr-subkon-toolbar">
                                                    <span id="cr-subkon-mode-badge" class="cos-subkon-mode-badge is-new">Input Subkon Baru</span>
                                                    <div class="cos-subkon-toolbar-actions">
                                                        <button type="button" class="btn btn-outline-primary cos-subkon-btn" id="btn-cr-edit-subkon" hidden>
                                                            <i class="fas fa-pen mr-25" aria-hidden="true"></i>Edit Subkon
                                                        </button>
                                                        <button type="button" class="btn btn-outline-secondary cos-subkon-btn" id="btn-cr-cancel-edit-subkon" hidden>
                                                            <i class="fas fa-times mr-25" aria-hidden="true"></i>Batal Edit
                                                        </button>
                                                        <button type="button" class="btn btn-outline-primary cos-subkon-btn" id="btn-cr-new-subkon">
                                                            <i class="fas fa-plus mr-25" aria-hidden="true"></i>Tambah Subkon Baru
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="cr-replace-nama-subkon">Nama Subkon Baru <span class="text-danger">*</span></label>
                                                <input type="text" id="cr-replace-nama-subkon" class="form-control" placeholder="Nama lengkap / CV subkontraktor baru">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="cr-replace-hp1-subkon">No. HP Subkon Baru <span class="text-danger">*</span></label>
                                                <input type="text" id="cr-replace-hp1-subkon" class="form-control" placeholder="Contoh: 0812xxxxxxxx">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="cr-replace-alamat-subkon">Alamat Subkon Baru <span class="text-danger">*</span></label>
                                                <input type="text" id="cr-replace-alamat-subkon" class="form-control" placeholder="Alamat domisili / kantor subkon">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row mt-25">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="cr-replace-nomor-surat">No. SPK Baru <span class="text-danger">*</span></label>
                                                <input type="text" id="cr-replace-nomor-surat" class="form-control" placeholder="Contoh: SPK/2026/002">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="cr-replace-tanggal-surat">Tanggal SPK Baru <span class="text-danger">*</span></label>
                                                <input type="text" id="cr-replace-tanggal-surat" class="form-control" placeholder="Pilih tanggal SPK">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="cr-replace-total-nominal">Nilai Kontrak Baru (Rp) <span class="text-danger">*</span></label>
                                                <input type="text" id="cr-replace-total-nominal" class="form-control num" placeholder="0">
                                                <small class="form-text text-muted">Otomatis diisi dari sisa kontrak lama; dapat disesuaikan.</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-md-0">
                                                <label for="cr-replace-keterangan">Keterangan SPK Baru (Opsional)</label>
                                                <textarea id="cr-replace-keterangan" class="form-control" rows="3"
                                                    placeholder="Catatan tambahan terkait peralihan SPK..."></textarea>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-0">
                                                <label>File SPK Baru (Opsional)</label>
                                                <input type="file" id="cr-replace-file-surat" class="d-none"
                                                    accept="application/pdf,image/jpeg,image/png,image/webp,.doc,.docx">
                                                <div id="cr-replace-dropzone" class="bpb-dropzone cos-cr-dropzone" role="button" tabindex="0"
                                                    aria-label="Unggah file SPK baru: tarik file ke sini atau klik untuk memilih">
                                                    <i class="fa fa-cloud-upload-alt" aria-hidden="true"></i>
                                                    <strong>Tarik &amp; letakkan file SPK baru di sini</strong>
                                                    <small>PDF, JPG, PNG, WEBP, DOC/DOCX &middot; maks 10 MB (opsional)</small>
                                                </div>
                                                <div id="cr-replace-file-preview" class="cos-cr-file-preview mt-50" hidden></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card mb-0">
                                <div class="card-body">
                                    <div class="cos-termin-toolbar">
                                        <div class="divider divider-left mb-0 flex-grow-1">
                                            <div class="divider-text">Jadwal Termin SPK Baru</div>
                                        </div>
                                        <div class="cos-termin-toolbar-actions">
                                            <button type="button" class="btn btn-sm btn-outline-primary" id="cr-btn-preset-termin">
                                                <i class="fas fa-magic mr-25" aria-hidden="true"></i>Preset 6 Termin (20/20/20/20/15/5)
                                            </button>
                                            <button type="button" class="btn btn-sm btn-primary" id="cr-btn-add-termin">
                                                <i class="fas fa-plus mr-25" aria-hidden="true"></i>Tambah Termin
                                            </button>
                                        </div>
                                    </div>

                                    <div class="table-responsive mt-75">
                                        <table id="cr-replace-termin-table" class="table table-sm mb-0">
                                            <thead>
                                                <tr>
                                                    <th style="min-width: 190px;">Nama / Berita Acara</th>
                                                    <th style="width: 110px;">Persentase (%)</th>
                                                    <th style="min-width: 170px;">Nominal (Rp)</th>
                                                    <th style="width: 64px;" class="text-center">Hapus</th>
                                                </tr>
                                            </thead>
                                            <tbody id="cr-replace-termin-tbody"></tbody>
                                        </table>
                                    </div>

                                    <div id="cr-replace-termin-validation" class="cos-termin-validation-bar mt-75" aria-live="polite"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="cr-btn-submit">
                    <i class="fas fa-ban mr-50" aria-hidden="true"></i>Hentikan / Void Kontrak
                </button>
            </div>
        </form>
    </div>
</div>

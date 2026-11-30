<?php
$bfProyekId   = isset($data['proyek']->id_proyek) ? (int) $data['proyek']->id_proyek : 0;
$bfProyekNama = isset($data['proyek']->nama_proyek) ? (string) $data['proyek']->nama_proyek : '-';
?>
<div class="modal fade" id="modal-backfill-selesai" tabindex="-1" role="dialog" aria-labelledby="modal-backfill-selesai-label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-backfill-selesai-label">
                    <span class="bf-modal-title-icon"><i class="fas fa-check-double"></i></span>
                    <span>Tandai Selesai (Backfill)</span>
                    <span id="bf-modal-project-badge" class="bf-project-pill"><?= esc($bfProyekNama) ?></span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <input type="hidden" id="bf-id-proyek" value="<?= esc((string) $bfProyekId) ?>">

                <div class="card bf-card">
                    <div class="card-body">
                        <div class="divider divider-left">
                            <div class="divider-text">Kavling Terpilih</div>
                        </div>

                        <div class="bf-summary-bar">
                            <span id="bf-selected-count" class="bf-count-badge">
                                <i class="fas fa-th-large"></i> 0 Kavling Dipilih
                            </span>
                            <span class="bf-summary-hint">Gunakan Ctrl+Klik di kanvas untuk memilih banyak kavling sekaligus.</span>
                        </div>

                        <div id="bf-selected-list" class="bf-kavling-chips"></div>

                        <div id="bf-active-mkdt-warning" class="bf-warning-box" hidden>
                            <div class="bf-warning-title">
                                <i class="fas fa-info-circle mr-25"></i>Info Kavling Memiliki Konsumen / Transaksi MKDT Aktif
                            </div>
                            <div id="bf-active-mkdt-warning-text">
                                Kavling berikut memiliki konsumen/transaksi MKDT aktif. Jika ditandai selesai (backfill), data transaksi aslinya tetap tersimpan namun akan dikecualikan dari <strong>List Posisi Konsumen</strong>, <strong>Daftar Tagihan Belum Lunas</strong>, dan <strong>Laporan Hasil Akad</strong> selama flag backfill aktif:
                            </div>
                            <ul id="bf-active-mkdt-warning-list" class="bf-warning-list"></ul>
                        </div>
                    </div>
                </div>

                <div class="card bf-card">
                    <div class="card-body">
                        <div class="divider divider-left">
                            <div class="divider-text">Pengaturan Status Backfill</div>
                        </div>

                        <form id="form-backfill-selesai" novalidate>
                            <div class="form-group mb-1">
                                <label class="bf-field-label">1. Pilihan Aksi <span class="text-danger">*</span></label>
                                <div class="bf-option-grid" id="bf-action-options">
                                    <label class="bf-option-card is-selected" for="bf-action-set">
                                        <input type="radio" id="bf-action-set" name="bf_action" value="set" checked>
                                        <span class="bf-option-title"><i class="fas fa-check-circle"></i> Tandai Selesai (Backfill)</span>
                                        <span class="bf-option-desc">Tandai unit sebagai data historis sudah selesai/akad sebelum sistem berjalan.</span>
                                    </label>
                                    <label class="bf-option-card is-danger" for="bf-action-clear">
                                        <input type="radio" id="bf-action-clear" name="bf_action" value="clear">
                                        <span class="bf-option-title"><i class="fas fa-undo-alt"></i> Batalkan Flag Backfill</span>
                                        <span class="bf-option-desc">Hapus penanda backfill dan kembalikan tampilan kanvas ke status normal.</span>
                                    </label>
                                </div>
                            </div>

                            <div id="bf-set-fields">
                                <div class="form-group mb-1">
                                    <label class="bf-field-label">2. Jenis Akad <span class="text-danger">*</span></label>
                                    <div class="bf-option-grid" id="bf-jenis-options">
                                        <label class="bf-option-card" for="bf-jenis-subsidi">
                                            <input type="radio" id="bf-jenis-subsidi" name="bf_jenis_akad" value="subsidi">
                                            <span class="bf-option-title">
                                                <span class="bf-akad-dot is-subsidi"></span> Akad Subsidi
                                            </span>
                                            <span class="bf-option-desc">Tampilkan warna kanvas solid Akad Subsidi.</span>
                                        </label>
                                        <label class="bf-option-card" for="bf-jenis-komersil">
                                            <input type="radio" id="bf-jenis-komersil" name="bf_jenis_akad" value="komersil">
                                            <span class="bf-option-title">
                                                <span class="bf-akad-dot is-komersil"></span> Akad Komersil
                                            </span>
                                            <span class="bf-option-desc">Tampilkan warna kanvas solid Akad Komersil.</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 col-12 form-group mb-md-0">
                                        <label class="bf-field-label" for="bf-tahun">3. Tahun Akad (Opsional)</label>
                                        <input type="number" id="bf-tahun" name="backfill_tahun" class="form-control" min="1990" max="2100" step="1" placeholder="Contoh: 2023">
                                        <small class="bf-field-hint">Rentang tahun 1990 &ndash; 2100.</small>
                                    </div>
                                    <div class="col-md-8 col-12 form-group mb-0">
                                        <label class="bf-field-label" for="bf-catatan">4. Catatan (Opsional)</label>
                                        <input type="text" id="bf-catatan" name="backfill_catatan" class="form-control" maxlength="255" placeholder="Contoh: Akad lama sebelum implementasi SIGAPP">
                                        <small class="bf-field-hint">Maksimal 255 karakter.</small>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="button" id="btn-submit-backfill-selesai" class="btn btn-primary btn-sm">
                    <i class="fas fa-save mr-25"></i>Simpan Status Backfill
                </button>
            </div>
        </div>
    </div>
</div>

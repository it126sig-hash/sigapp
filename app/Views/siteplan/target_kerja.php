<div id="target-kerja-panel" class="tk-panel" hidden aria-label="Panel Target Kerja">
    <div class="tk-panel-header">
        <div class="tk-header-left">
            <button type="button" id="tk-btn-back" class="tk-icon-btn" hidden title="Kembali ke daftar" aria-label="Kembali ke daftar">
                <i class="fas fa-arrow-left"></i>
            </button>
            <span class="tk-header-icon" aria-hidden="true">
                <i class="fas fa-tasks"></i>
            </span>
            <h5 id="tk-panel-title" class="tk-panel-title mb-0">Target Kerja</h5>
        </div>
        <div class="tk-header-right">
            <button type="button" id="tk-canvas-active-pill" class="tk-canvas-pill" hidden title="Klik untuk bersihkan semua overlay kanvas Target Kerja">
                <span class="tk-canvas-pill-dot" aria-hidden="true"></span>
                <span id="tk-canvas-active-text">0/3 di kanvas</span>
            </button>
            <button type="button" id="tk-btn-close" class="tk-icon-btn tk-btn-close" title="Tutup Panel Target Kerja" aria-label="Tutup Panel Target Kerja">
                &times;
            </button>
        </div>
    </div>

    <!-- VIEW 1: LIST TARGET KERJA -->
    <div id="tk-view-list" class="tk-view tk-view-list">
        <div class="tk-list-top">
            <div class="tk-list-actions">
                <button type="button" id="tk-btn-add" class="btn btn-primary btn-sm btn-block tk-btn-add">
                    <i class="fas fa-plus mr-50"></i>
                    <span>Tambah Target</span>
                </button>
                <button type="button" id="tk-btn-refresh" class="btn btn-outline-secondary btn-sm tk-btn-refresh" title="Muat ulang daftar target" aria-label="Muat ulang daftar target">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>

            <div class="tk-tabs" role="tablist" aria-label="Filter status target kerja">
                <button type="button" class="tk-tab-btn is-active" data-status="aktif" role="tab" aria-selected="true">
                    <span>Aktif</span>
                    <span id="tk-count-aktif" class="tk-tab-badge">0</span>
                </button>
                <button type="button" class="tk-tab-btn" data-status="selesai" role="tab" aria-selected="false">
                    <span>Selesai</span>
                    <span id="tk-count-selesai" class="tk-tab-badge">0</span>
                </button>
                <button type="button" class="tk-tab-btn" data-status="batal" role="tab" aria-selected="false">
                    <span>Batal</span>
                    <span id="tk-count-batal" class="tk-tab-badge">0</span>
                </button>
            </div>

            <div class="tk-toolbar">
                <div class="tk-search-wrap">
                    <i class="fas fa-search tk-search-icon" aria-hidden="true"></i>
                    <input type="text" id="tk-search-input" class="form-control form-control-sm tk-search-input" placeholder="Cari nama target, pembuat, tanggal, kavling..." autocomplete="off">
                    <button type="button" id="tk-search-clear" class="tk-search-clear" hidden title="Hapus pencarian" aria-label="Hapus pencarian">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="tk-filter-row">
                    <div class="tk-filter-col">
                        <label for="tk-filter-urgensi" class="tk-filter-label">Urgensi</label>
                        <select id="tk-filter-urgensi" class="form-control form-control-sm tk-select">
                            <option value="">Semua Urgensi</option>
                            <option value="urgent">Urgent</option>
                            <option value="tinggi">Tinggi</option>
                            <option value="normal">Normal</option>
                            <option value="rendah">Rendah</option>
                        </select>
                    </div>
                    <div class="tk-filter-col">
                        <label for="tk-sort-select" class="tk-filter-label">Urutkan</label>
                        <select id="tk-sort-select" class="form-control form-control-sm tk-select">
                            <option value="deadline_asc">Deadline Terdekat</option>
                            <option value="updated_desc">Update Terakhir</option>
                            <option value="urgensi_desc">Urgensi Tertinggi</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div id="tk-list-container" class="tk-list-container" aria-live="polite">
            <div class="tk-empty-state">
                <i class="fas fa-tasks tk-empty-icon" aria-hidden="true"></i>
                <p class="tk-empty-title mb-25">Belum ada data Target Kerja</p>
                <p class="tk-empty-desc mb-0">Klik tombol + Tambah Target untuk membuat target kerja baru.</p>
            </div>
        </div>
    </div>

    <!-- VIEW 2: FORM TAMBAH / EDIT TARGET KERJA -->
    <div id="tk-view-form" class="tk-view tk-view-form" hidden>
        <form id="tk-form" class="tk-form" novalidate>
            <input type="hidden" id="tk-form-id" name="id" value="">

            <div class="tk-view-scroll">
                <div class="tk-section-card">
                    <div class="form-group mb-75">
                        <label for="tk-form-nama" class="tk-field-label">
                            Nama Target <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="tk-form-nama" name="nama_target" class="form-control form-control-sm" maxlength="255" placeholder="Contoh: Finishing Blok A1-A5" required>
                    </div>

                    <div class="tk-form-grid-2">
                        <div class="form-group mb-75">
                            <label for="tk-form-tanggal" class="tk-field-label">
                                Tanggal Target <span class="text-danger">*</span>
                            </label>
                            <input type="date" id="tk-form-tanggal" name="tanggal_target" class="form-control form-control-sm" required>
                        </div>

                        <div class="form-group mb-75">
                            <label for="tk-form-urgensi" class="tk-field-label">
                                Urgensi <span class="text-danger">*</span>
                            </label>
                            <select id="tk-form-urgensi" name="urgensi" class="form-control form-control-sm" required>
                                <option value="rendah">Rendah</option>
                                <option value="normal" selected>Normal</option>
                                <option value="tinggi">Tinggi</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>

                    <div id="tk-form-status-wrap" class="form-group mb-75" hidden>
                        <label for="tk-form-status" class="tk-field-label">Status Target</label>
                        <select id="tk-form-status" name="status" class="form-control form-control-sm">
                            <option value="aktif">Aktif</option>
                            <option value="selesai">Selesai</option>
                            <option value="batal">Batal</option>
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label for="tk-form-deskripsi" class="tk-field-label">Deskripsi / Catatan</label>
                        <textarea id="tk-form-deskripsi" name="deskripsi" class="form-control form-control-sm" rows="3" placeholder="Jelaskan lingkup pekerjaan, kendala, atau instruksi target..."></textarea>
                    </div>
                </div>

                <div class="divider divider-left">
                    <div class="divider-text">Kavling Target</div>
                </div>

                <div class="tk-section-card">
                    <button type="button" id="tk-btn-pick-canvas" class="btn btn-outline-primary btn-sm btn-block mb-75">
                        <i class="fas fa-mouse-pointer mr-50"></i>
                        <span>Pilih di Kanvas</span>
                    </button>

                    <div id="tk-canvas-pick-banner" class="tk-pick-banner" hidden>
                        <div class="tk-pick-banner-text">
                            <i class="fas fa-crosshairs mr-50"></i>
                            <span>Klik kavling langsung di kanvas siteplan untuk menambah/hapus pilihan.</span>
                        </div>
                        <button type="button" id="tk-btn-finish-pick-canvas" class="btn btn-primary btn-xs">
                            Selesai Pilih
                        </button>
                    </div>

                    <div class="form-group mb-75">
                        <label for="tk-form-kavling-select" class="tk-field-label">Daftar Kavling</label>
                        <select id="tk-form-kavling-select" class="form-control form-control-sm" multiple="multiple" data-placeholder="Pilih satu atau lebih kavling..."></select>
                    </div>

                    <div id="tk-form-kavling-chips" class="tk-chip-list">
                        <span class="tk-muted-hint">Belum ada kavling dipilih (target tetap dapat disimpan tanpa kavling).</span>
                    </div>
                </div>

                <div class="divider divider-left">
                    <div class="divider-text">Tag User / PIC</div>
                </div>

                <div class="tk-section-card">
                    <div class="form-group mb-0">
                        <label for="tk-form-pic-select" class="tk-field-label">User / PIC Terkait</label>
                        <select id="tk-form-pic-select" class="form-control form-control-sm" multiple="multiple" data-placeholder="Tag PIC atau anggota tim..."></select>
                    </div>
                </div>
            </div>

            <div class="tk-form-footer">
                <button type="button" id="tk-btn-cancel-form" class="btn btn-outline-secondary btn-sm">
                    Batal
                </button>
                <button type="submit" id="tk-btn-submit-form" class="btn btn-primary btn-sm">
                    <i class="fas fa-save mr-50"></i>
                    <span>Simpan Target</span>
                </button>
            </div>
        </form>
    </div>

    <!-- VIEW 3: DETAIL & KOMENTAR TARGET KERJA -->
    <div id="tk-view-detail" class="tk-view tk-view-detail" hidden>
        <div class="tk-view-scroll tk-detail-scroll">
            <div class="tk-detail-actionbar">
                <button type="button" id="tk-detail-btn-edit" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-edit mr-25"></i>Edit
                </button>
                <div id="tk-detail-status-actions" class="tk-detail-status-actions">
                    <button type="button" class="btn btn-outline-success btn-sm tk-status-quick-btn" data-next-status="selesai" title="Tandai Target Selesai">
                        <i class="fas fa-check mr-25"></i>Tandai Selesai
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-sm tk-status-quick-btn" data-next-status="batal" title="Batalkan Target Kerja">
                        <i class="fas fa-ban mr-25"></i>Batalkan
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm tk-status-quick-btn" data-next-status="aktif" title="Aktifkan Kembali Target Kerja" hidden>
                        <i class="fas fa-redo mr-25"></i>Aktifkan Kembali
                    </button>
                </div>
            </div>

            <div id="tk-detail-body" class="tk-detail-body">
                <div class="tk-empty-state">
                    <p class="tk-empty-desc mb-0">Memuat detail target kerja...</p>
                </div>
            </div>

            <div class="divider divider-left">
                <div class="divider-text">Diskusi &amp; Komentar</div>
            </div>

            <div id="tk-detail-comments" class="tk-detail-comments">
                <div class="tk-muted-hint">Belum ada komentar.</div>
            </div>
        </div>

        <form id="tk-comment-form" class="tk-comment-composer" novalidate>
            <div id="tk-comment-reply-banner" class="tk-reply-banner" hidden>
                <span id="tk-comment-reply-text" class="tk-reply-banner-text">Membalas komentar...</span>
                <button type="button" id="tk-comment-reply-cancel" class="tk-reply-cancel" title="Batal balas" aria-label="Batal balas">&times;</button>
            </div>
            <div class="form-group mb-50">
                <select id="tk-comment-tag-select" class="form-control form-control-sm" multiple="multiple" data-placeholder="Tag user di komentar (opsional)..."></select>
            </div>
            <div class="tk-comment-input-row">
                <textarea id="tk-comment-input" class="form-control form-control-sm tk-comment-input" rows="2" placeholder="Tulis komentar atau update progres..."></textarea>
                <button type="submit" id="tk-comment-submit" class="btn btn-primary btn-sm tk-comment-submit" title="Kirim komentar" aria-label="Kirim komentar">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<div id="tiket-masalah-panel" class="tm-panel" hidden aria-label="Panel Tiket Masalah">
    <div class="tm-panel-header">
        <div class="tm-header-left">
            <button type="button" id="tm-panel-btn-back" class="tm-panel-icon-btn" hidden title="Kembali ke daftar" aria-label="Kembali ke daftar">
                <i class="fas fa-arrow-left"></i>
            </button>
            <span class="tm-panel-header-icon" aria-hidden="true">
                <i class="fas fa-exclamation-triangle"></i>
            </span>
            <h5 id="tm-panel-title" class="tm-panel-title mb-0">Tiket Masalah</h5>
        </div>
        <div class="tm-header-right">
            <button type="button" id="tm-panel-btn-close" class="tm-panel-icon-btn tm-panel-btn-close" title="Tutup Panel Tiket Masalah" aria-label="Tutup Panel Tiket Masalah">
                &times;
            </button>
        </div>
    </div>

    <!-- VIEW 1: DAFTAR TIKET MASALAH -->
    <div id="tm-panel-view-list" class="tm-panel-view tm-panel-view-list">
        <div class="tm-panel-list-top">
            <div class="tm-panel-list-actions">
                <button type="button" id="tm-panel-btn-add" class="btn btn-primary btn-sm btn-block tm-panel-btn-add">
                    <i class="fas fa-plus mr-50"></i>
                    <span>Tambah Tiket Masalah</span>
                </button>
                <button type="button" id="tm-panel-btn-refresh" class="btn btn-outline-secondary btn-sm tm-panel-btn-refresh" title="Muat ulang daftar tiket masalah" aria-label="Muat ulang daftar tiket masalah">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>

            <div class="tm-panel-tabs" role="tablist" aria-label="Filter status tiket masalah">
                <button type="button" class="tm-panel-tab-btn is-active" data-status="active" role="tab" aria-selected="true">
                    <span>Aktif</span>
                    <span id="tm-panel-count-aktif" class="tm-panel-tab-badge">0</span>
                </button>
                <button type="button" class="tm-panel-tab-btn" data-status="selesai" role="tab" aria-selected="false">
                    <span>Selesai</span>
                    <span id="tm-panel-count-selesai" class="tm-panel-tab-badge">0</span>
                </button>
                <button type="button" class="tm-panel-tab-btn" data-status="batal" role="tab" aria-selected="false">
                    <span>Batal</span>
                    <span id="tm-panel-count-batal" class="tm-panel-tab-badge">0</span>
                </button>
                <button type="button" class="tm-panel-tab-btn" data-status="" role="tab" aria-selected="false">
                    <span>Semua</span>
                    <span id="tm-panel-count-semua" class="tm-panel-tab-badge">0</span>
                </button>
            </div>

            <div class="tm-panel-toolbar">
                <div class="tm-panel-search-wrap">
                    <i class="fas fa-search tm-panel-search-icon" aria-hidden="true"></i>
                    <input type="text" id="tm-panel-search-input" class="form-control form-control-sm tm-panel-search-input" placeholder="Cari keterangan, kavling, jalan, PIC..." autocomplete="off">
                    <button type="button" id="tm-panel-search-clear" class="tm-panel-search-clear" hidden title="Hapus pencarian" aria-label="Hapus pencarian">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="tm-panel-filter-row">
                    <div class="tm-panel-filter-col">
                        <label for="tm-panel-filter-prioritas" class="tm-panel-filter-label">Prioritas</label>
                        <select id="tm-panel-filter-prioritas" class="form-control form-control-sm tm-panel-select">
                            <option value="">Semua Prioritas</option>
                            <option value="urgent">Urgent</option>
                            <option value="medium">Medium</option>
                            <option value="normal">Normal</option>
                            <option value="low">Low</option>
                            <option value="laporan">Laporan</option>
                        </select>
                    </div>
                    <div class="tm-panel-filter-col tm-panel-total-col">
                        <span class="tm-panel-filter-label">Hasil</span>
                        <div id="tm-panel-total-info" class="tm-panel-total-pill">0 tiket</div>
                    </div>
                </div>
            </div>
        </div>

        <div id="tm-panel-list-container" class="tm-panel-list-container" aria-live="polite">
            <div id="tm-panel-list-items" class="tm-panel-list-items">
                <div class="tm-panel-empty-state">
                    <i class="fas fa-clipboard-list tm-panel-empty-icon" aria-hidden="true"></i>
                    <p class="tm-panel-empty-title mb-25">Memuat daftar tiket masalah...</p>
                    <p class="tm-panel-empty-desc mb-0">Menarik data tiket untuk proyek aktif.</p>
                </div>
            </div>

            <div id="tm-panel-load-more-wrap" class="tm-panel-load-more-wrap" hidden>
                <button type="button" id="tm-panel-btn-load-more" class="btn btn-outline-primary btn-sm btn-block tm-panel-btn-load-more">
                    <i class="fas fa-chevron-down mr-50"></i>
                    <span>Muat Lebih Banyak</span>
                </button>
            </div>
            <div id="tm-panel-scroll-sentinel" class="tm-panel-scroll-sentinel" aria-hidden="true"></div>
        </div>
    </div>

    <!-- VIEW 2: PILIH LOKASI TAMBAH TIKET MASALAH -->
    <div id="tm-panel-view-pick" class="tm-panel-view tm-panel-view-pick" hidden>
        <div class="tm-panel-view-scroll">
            <div class="divider divider-left mt-0">
                <div class="divider-text">Opsi 1: Pilih Kavling / Others</div>
            </div>

            <div class="tm-panel-section-card">
                <button type="button" id="tm-pick-btn-canvas" class="btn btn-outline-primary btn-sm btn-block mb-75" aria-pressed="false">
                    <i class="fas fa-mouse-pointer mr-50" aria-hidden="true"></i>
                    <span>Pilih Langsung di Kanvas</span>
                </button>
                <div id="tm-pick-canvas-banner" class="tm-panel-pick-preview mb-75" hidden>
                    <i class="fas fa-crosshairs mr-25" aria-hidden="true"></i>
                    Mode pilih kanvas aktif &mdash; klik langsung shape <strong>Kavling</strong> atau <strong>Others</strong> di peta siteplan.
                </div>

                <div class="tm-panel-ref-type-group" role="group" aria-label="Pilih jenis target lokasi">
                    <button type="button" class="tm-panel-ref-type-btn is-active" data-ref-type="kavling" aria-pressed="true">
                        <i class="fas fa-home mr-25" aria-hidden="true"></i>
                        <span>Kavling</span>
                    </button>
                    <button type="button" class="tm-panel-ref-type-btn" data-ref-type="others" aria-pressed="false">
                        <i class="fas fa-road mr-25" aria-hidden="true"></i>
                        <span>Others (Jalan / Fasos / Fasum)</span>
                    </button>
                </div>

                <div id="tm-pick-others-filter-wrap" class="form-group mb-75" hidden>
                    <label for="tm-pick-others-tipe" class="tm-panel-field-label">Kategori Others</label>
                    <select id="tm-pick-others-tipe" class="form-control form-control-sm tm-panel-select">
                        <option value="">Semua (Jalan, Fasos, Fasum)</option>
                        <option value="jalan">Jalan</option>
                        <option value="fasos">Fasos</option>
                        <option value="fasum">Fasum</option>
                    </select>
                </div>

                <div class="form-group mb-75">
                    <label for="tm-pick-item-select" id="tm-pick-item-label" class="tm-panel-field-label">Pilih Kavling</label>
                    <select id="tm-pick-item-select" class="form-control form-control-sm" data-placeholder="Cari dan pilih kavling..."></select>
                </div>

                <div id="tm-pick-preview-box" class="tm-panel-pick-preview" hidden></div>

                <button type="button" id="tm-pick-btn-confirm" class="btn btn-primary btn-sm btn-block tm-panel-btn-confirm" disabled>
                    <i class="fas fa-check mr-50"></i>
                    <span>OK &mdash; Lanjut Isi Form</span>
                </button>
            </div>

            <div class="divider divider-left">
                <div class="divider-text">Opsi 2: Tandai Lokasi Manual</div>
            </div>

            <div class="tm-panel-section-card">
                <p class="tm-panel-muted-hint mb-75">
                    Gunakan opsi ini jika area kendala belum terdaftar sebagai Kavling maupun Others. Anda akan diminta menandai titik poligon langsung di kanvas siteplan.
                </p>
                <button type="button" id="tm-pick-btn-manual" class="btn btn-outline-primary btn-sm btn-block">
                    <i class="fas fa-draw-polygon mr-50"></i>
                    <span>Tandai Lokasi Manual di Kanvas</span>
                </button>
            </div>
        </div>

        <div class="tm-panel-pick-footer">
            <button type="button" id="tm-pick-btn-cancel" class="btn btn-outline-secondary btn-sm">
                Kembali ke Daftar
            </button>
        </div>
    </div>
</div>

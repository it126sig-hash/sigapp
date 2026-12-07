<!-- modal detail kavling -->
<?php if (!defined('SIGAPP_SITEPLAN_CATATAN_CSS_LOADED')): define('SIGAPP_SITEPLAN_CATATAN_CSS_LOADED', true); ?>
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/siteplan-catatan.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/siteplan-catatan.css') ?>">
<?php endif; ?>
<div class="modal fade" id="modal_detail">
    <div class="modal-dialog modal-dialog-scrollable modal-xl">
        <div class="add-new-record modal-content pt-0">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Detail Kavling</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">x</button>
            </div>
            <div class="modal-body flex-grow-1" style="background-color:#eee">
                <form action=""></form>
                <div class="row detail-kavling-layout" id="fm-detail">
                    <div class="col-md-3 detail-kavling-sidebar">
                         <div class="card detail-hero-card">
                            <div class="card-body bg-primary text-light">
                                <div class="row">
                                    <div class="col-12">
                                        <p class="card-text label_alamat" id="detail_kavling_header"></p>
                                        <p class="mb-0 text-light"><strong>ID SIKUMABANG:</strong></p>
                                        <p class="card-text id_sikumbang mb-1"></p>
                                    </div>
                                    <div class="col-12">
                                        <div class="card detail-price-card">
                                            <div class="card-body">
                                                <h5><i class="fas fa-money-bill"></i> Harga Jual</h5>
                                                <div class="detail-price-toggle" data-toggle="collapse"
                                                    data-target="#detailHargaJualPricelist" aria-expanded="false"
                                                    aria-controls="detailHargaJualPricelist" role="button">
                                                    <span id="label-hargajual"></span>
                                                    <i class="fas fa-chevron-down detail-price-toggle-icon"></i>
                                                </div>
                                                <div class="collapse" id="detailHargaJualPricelist">
                                                    <div class="detail-price-list mt-2">
                                                        <div class="detail-price-item">
                                                            <span class="detail-price-label">Tanggal PriceList</span>
                                                            <input type="text"
                                                                class="detail-price-value flatpickr-human-friendly"
                                                                id="dt-pl_tgl_harga" disabled name="dt-pl_tgl_harga"
                                                                value="" readonly />
                                                        </div>
                                                        <div class="detail-price-item">
                                                            <span class="detail-price-label">Harga Jual</span>
                                                            <span class="detail-price-value" id="dt-pl_hargajual">-</span>
                                                        </div>
                                                        <div class="detail-price-item" id="hjdis-pl">
                                                            <span class="detail-price-label">Diskon Harga Jual</span>
                                                            <span class="detail-price-value"
                                                                id="dt-pl_harga_diskon_hargajual">-</span>
                                                        </div>
                                                        <div class="detail-price-item is-highlight">
                                                            <span class="detail-price-label">Harga Jual Net</span>
                                                            <span class="detail-price-value" id="dt-pl_hargajual_net">-</span>
                                                        </div>
                                                        <div class="detail-price-item">
                                                            <span class="detail-price-label">KPR</span>
                                                            <span class="detail-price-value" id="dt-pl_kpr">-</span>
                                                        </div>
                                                        <div class="detail-price-item">
                                                            <span class="detail-price-label">Uang Muka</span>
                                                            <span class="detail-price-value" id="dt-pl_uang_muka">-</span>
                                                        </div>
                                                        <div class="detail-price-item" id="umdis-pl">
                                                            <span class="detail-price-label">Diskon Uang Muka</span>
                                                            <span class="detail-price-value"
                                                                id="dt-pl_harga_diskon_uang_muka">-</span>
                                                        </div>
                                                        <div class="detail-price-item">
                                                            <span class="detail-price-label">Biaya Adm</span>
                                                            <span class="detail-price-value" id="dt-pl_biaya_adm">-</span>
                                                        </div>
                                                        <div class="detail-price-item">
                                                            <span class="detail-price-label">PPN</span>
                                                            <span class="detail-price-value" id="dt-pl_ppn">-</span>
                                                        </div>
                                                        <div class="detail-price-item">
                                                            <span class="detail-price-label">BPHTB</span>
                                                            <span class="detail-price-value" id="dt-pl_bphtb">-</span>
                                                        </div>
                                                        <div class="detail-price-item">
                                                            <span class="detail-price-label">Biaya Proses</span>
                                                            <span class="detail-price-value" id="dt-pl_biaya_proses">-</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="card detail-meta-card mb-0">
                                            <div class="card-body p-1">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <h6 class="mb-0"><span id="dt-is_kpr">-</span></h6>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <h6 class="mb-0">
                                                            <span id="dt-is_subsidi">-</span>
                                                        </h6>
                                                    </div>
                                                    <div class="col-12">
                                                        <h6 class="mb-0">
                                                            <strong>Promo: </strong>
                                                            <span id="dt-promo">-</span>
                                                        </h6>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <div class="card detail-consumer-card">
                            <div class="card-header">
                                <div class="divider divider-left pb-0">
                                    <div class="divider-text font-weight-bold"><strong><i class="fas fa-user"></i> Detail Konsumen</strong></div>
                                </div>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2">
                                        <div class="me-2">
                                            <b class="mb-0 d-block">No SPPTB</b>
                                            <span id="dt-no_spptb">-</span>
                                        </div>
                                    </li>
                                    <li class="mb-2">
                                        <div class="me-2">
                                            <b class="mb-0 d-block">Nama Konsumen</b>
                                            <span id="dt-nama_konsumen">-</span>
                                        </div>
                                    </li>
                                    <li class="mb-2">
                                        <div class="me-2">
                                            <b class="mb-0 d-block">Kode Referal</b>
                                            <div class="d-flex align-items-center">
                                                <span id="dt-kode_referal" class="detail-referral-code" onclick="copyReferralCode(this)" title="Klik untuk menyalin" data-toggle="tooltip">-</span>
                                                <button type="button" class="btn btn-outline-primary btn-sm ml-50 detail-referral-qr-btn" id="btn-detail-referral-qr" title="Generate QR Referal" disabled>
                                                    <i class="fas fa-qrcode"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </li>
                                </ul>
                                <button class="btn btn-outline-primary btn-block waves-effect detail-consumer-toggle"
                                    type="button" data-toggle="collapse" data-target="#detailConsumerMore"
                                    aria-expanded="false" aria-controls="detailConsumerMore">
                                    <span class="show-label">Tampilkan info lainnya</span>
                                    <span class="hide-label">Sembunyikan info lainnya</span>
                                    <i class="fas fa-chevron-down ml-1"></i>
                                </button>
                                <div class="collapse" id="detailConsumerMore">
                                    <ul class="list-unstyled mb-0 mt-1">
                                        <li class="mb-2">
                                            <div class="me-2">
                                                <b class="mb-0 d-block">Alamat Konsumen</b>
                                                <span id="dt-alamat_konsumen">-</span>
                                            </div>
                                        </li>
                                        <li class="mb-2">
                                            <div class="me-2">
                                                <b class="mb-0 d-block">NIK</b>
                                                <span id="dt-nik_konsumen">-</span>
                                            </div>
                                        </li>
                                        <li class="mb-2">
                                            <div class="me-2">
                                                <b class="mb-0 d-block">NPWP</b>
                                                <span id="dt-npwp_konsumen">-</span>
                                            </div>
                                        </li>
                                        <li class="mb-2">
                                            <div class="me-2">
                                                <b class="mb-0 d-block">Kontak Konsumen</b>
                                                <span id="dt-hp_konsumen">-</span>
                                            </div>
                                        </li>
                                        <li class="mb-2">
                                            <div class="me-2">
                                                <b class="mb-0 d-block">Email Konsumen</b>
                                                <span id="dt-email_konsumen">-</span>
                                            </div>
                                        </li>
                                        <li class="mb-2">
                                            <div class="me-2">
                                                <b class="mb-0 d-block">Sales</b>
                                                <span id="dt-sales">-</span>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-9 detail-kavling-content">
                        <div class="card detail-tabs-card">
                            <div class="card-body pb-0 pt-0">
                                <ul class="nav nav-pills flex-column flex-md-row mt-1 row-gap-2" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" id="dtt-summary-tab" data-toggle="tab"
                                            href="#dtt-summary" aria-controls="summary" role="tab"
                                            aria-selected="true">Ringkasan</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" id="dtt-hj-tab" data-toggle="tab" href="#dtt-hj"
                                            aria-controls="dj" role="tab" aria-selected="false">Keuangan</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" id="dt-stdetail-tab" data-toggle="tab" href="#dt-stdetail"
                                            aria-controls="dt-stdetail-dt" role="tab" aria-selected="false">Status &amp; Akad</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" id="dt-spesifikasi-tab" data-toggle="tab"
                                            href="#dt-spesifikasi" aria-controls="dt-spesifikasi" role="tab"
                                            aria-selected="false">Spesifikasi Teknis</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" id="dt-legal-tab" data-toggle="tab" href="#dt-legal"
                                            aria-controls="legal" role="tab" aria-selected="false">Legal &amp; Pajak</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" id="dt-produksi-tab" data-toggle="tab" href="#dt-produksi"
                                            aria-controls="produksi" role="tab" aria-selected="false">Bangunan</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" id="dt-riwayat-tab" data-toggle="tab" href="#dt-riwayat"
                                            aria-controls="dt-riwayat" role="tab" aria-selected="false">Riwayat Perubahan</a>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="card detail-panel-card">
                            <div class="card-body">
                                <div class="tab-content">
                                    <div class="tab-pane active" id="dtt-summary" aria-labelledby="dtt-summary-tab"
                                        role="tabpanel">
                                        <!-- Badge Info Data Backfill Selesai -->
                                        <div id="detail-backfill-badge" class="detail-backfill-badge mb-1" hidden>
                                            <div class="detail-backfill-badge-icon">
                                                <i class="fas fa-history"></i>
                                            </div>
                                            <div class="detail-backfill-badge-body">
                                                <div class="detail-backfill-badge-top">
                                                    <span class="detail-backfill-pill">
                                                        <i class="fas fa-check-circle mr-25"></i>Data Backfill Selesai
                                                    </span>
                                                    <span class="detail-backfill-akad-pill" id="dt-backfill_jenis_akad">-</span>
                                                    <span class="detail-backfill-year-pill" id="dt-backfill_tahun" hidden>-</span>
                                                </div>
                                                <div class="detail-backfill-catatan" id="dt-backfill_catatan" hidden></div>
                                                <div class="detail-backfill-meta" id="dt-backfill_meta"></div>
                                            </div>
                                        </div>

                                        <!-- Warning Banner (Perlu Perhatian) -->
                                        <div id="detail-summary-warning-container" class="detail-warning-banner d-none mb-1">
                                            <div class="detail-warning-header d-flex align-items-center mb-1">
                                                <i class="fas fa-exclamation-triangle text-warning mr-50"></i>
                                                <span class="detail-warning-title font-weight-bolder mr-75">PERLU PERHATIAN</span>
                                                <span class="badge badge-pill badge-light-warning" id="detail-warning-count">0 ITEM</span>
                                            </div>
                                            <div class="detail-warning-grid" id="detail-warning-items">
                                                <!-- Card Warning SP3K H-21 -->
                                                <div class="detail-warning-card d-none" id="warn-sp3k" role="button" title="Klik untuk lihat detail Status SP3K">
                                                    <div class="detail-warning-icon">
                                                        <i class="far fa-file-alt text-warning"></i>
                                                    </div>
                                                    <div class="detail-warning-body">
                                                        <div class="detail-warning-item-title font-weight-bold">SP3K mendekati kedaluwarsa</div>
                                                        <div class="detail-warning-item-sub text-muted" id="warn-sp3k-desc">Berlaku hingga -</div>
                                                    </div>
                                                    <i class="fas fa-chevron-right detail-warning-arrow ml-auto text-muted"></i>
                                                </div>
                                                <!-- Card Warning Tagihan Jatuh Tempo -->
                                                <div class="detail-warning-card d-none" id="warn-tagihan" role="button" title="Klik untuk lihat detail Tagihan">
                                                    <div class="detail-warning-icon">
                                                        <i class="far fa-clock text-warning"></i>
                                                    </div>
                                                    <div class="detail-warning-body">
                                                        <div class="detail-warning-item-title font-weight-bold">Tagihan jatuh tempo</div>
                                                        <div class="detail-warning-item-sub text-muted" id="warn-tagihan-desc">Terdapat tagihan yang telah jatuh tempo</div>
                                                    </div>
                                                    <i class="fas fa-chevron-right detail-warning-arrow ml-auto text-muted"></i>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Top Card: Status Konsumen -->
                                        <div class="card detail-summary-status-bar mb-1">
                                            <div class="card-body p-1">
                                                <div class="d-flex align-items-center flex-wrap flex-md-nowrap">
                                                    <div class="detail-summary-bar-icon mr-1">
                                                        <i class="far fa-file-alt"></i>
                                                    </div>
                                                    <div class="detail-summary-bar-cols d-flex flex-grow-1 justify-content-between align-items-center flex-wrap">
                                                        <div class="detail-summary-bar-col">
                                                            <span class="detail-info-label">Status Konsumen</span>
                                                            <div class="mt-25">
                                                                <span class="detail-status-badge badge-primary font-weight-bolder" id="s-status_konsumen_badge">-</span>
                                                                <div class="text-muted small mt-25 font-weight-normal" id="s-status_konsumen_tgl">-</div>
                                                            </div>
                                                        </div>
                                                        <div class="detail-summary-bar-col">
                                                            <span class="detail-info-label">Bank</span>
                                                            <span class="detail-info-value font-weight-bold mt-25" id="s-st_bank">-</span>
                                                        </div>
                                                        <div class="detail-summary-bar-col">
                                                            <span class="detail-info-label">Notaris</span>
                                                            <span class="detail-info-value font-weight-bold mt-25" id="s-notaris">-</span>
                                                        </div>
                                                        <div class="detail-summary-bar-col">
                                                            <span class="detail-info-label">SP3K Terbit</span>
                                                            <span class="detail-info-value font-weight-bold mt-25" id="s-st_sp3k_tgl">-</span>
                                                        </div>
                                                        <div class="detail-summary-bar-col">
                                                            <span class="detail-info-label">SP3K Kadaluarsa</span>
                                                            <span class="detail-info-value font-weight-bold mt-25" id="s-st_sp3k_tgl_exp">-</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Row Tengah: Ringkasan Keuangan & Progres Pembangunan -->
                                        <div class="row mb-1">
                                            <!-- Card Kiri: Ringkasan Keuangan -->
                                            <div class="col-md-6 mb-1 mb-md-0">
                                                <div class="card h-100 detail-summary-section-card">
                                                    <div class="card-body p-1 d-flex flex-column justify-content-between">
                                                        <div>
                                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                                <div class="d-flex align-items-center">
                                                                    <div class="detail-card-icon-pill mr-50 bg-light-primary text-primary">
                                                                        <i class="fas fa-wallet"></i>
                                                                    </div>
                                                                    <h5 class="mb-0 font-weight-bold">Ringkasan Keuangan</h5>
                                                                </div>
                                                                <a href="#" class="detail-see-more text-primary small font-weight-bold" onclick="$('#dt-tagihan-tab').tab('show'); return false;">
                                                                    Lihat Detail <i class="fas fa-chevron-right ml-25"></i>
                                                                </a>
                                                            </div>

                                                            <!-- Total Tagihan & Sudah Bayar -->
                                                            <div class="mb-1">
                                                                <div class="d-flex justify-content-between mb-25">
                                                                    <span class="detail-info-label">Total Tagihan</span>
                                                                    <span class="detail-info-label">Sudah Bayar</span>
                                                                </div>
                                                                <div class="d-flex justify-content-between align-items-baseline mb-50">
                                                                    <h4 class="mb-0 font-weight-bolder" id="s-keu_total_tagihan">Rp 0</h4>
                                                                    <h4 class="mb-0 font-weight-bolder text-success" id="s-keu_sudah_bayar">Rp 0</h4>
                                                                </div>
                                                                <div class="d-flex align-items-center">
                                                                    <div class="progress flex-grow-1 mr-1" style="height: 6px; border-radius: 4px;">
                                                                        <div class="progress-bar bg-success" id="s-keu_tagihan_bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                                                    </div>
                                                                    <span class="font-weight-bold small text-muted" id="s-keu_tagihan_pct">0%</span>
                                                                </div>
                                                            </div>

                                                            <!-- Total Hasil Akad -->
                                                            <div class="pt-50">
                                                                <span class="detail-info-label">Total Hasil Akad</span>
                                                                <h4 class="mb-50 font-weight-bolder" id="s-pa_total_hasil_akad_display">Rp 0</h4>
                                                                <div class="d-flex justify-content-between mb-50">
                                                                    <div>
                                                                        <span class="detail-dot bg-primary mr-50"></span>
                                                                        <span class="small text-muted">Sudah Cair</span>
                                                                        <div class="font-weight-bold" id="s-pa_sudah_cair_display">Rp 0</div>
                                                                    </div>
                                                                    <div class="text-right">
                                                                        <span class="detail-dot bg-secondary mr-50"></span>
                                                                        <span class="small text-muted">Belum Cair</span>
                                                                        <div class="font-weight-bold" id="s-pa_belum_cair_display">Rp 0</div>
                                                                    </div>
                                                                </div>
                                                                <div class="d-flex align-items-center">
                                                                    <div class="progress flex-grow-1" style="height: 6px; border-radius: 4px; display: flex;">
                                                                        <div class="progress-bar bg-primary" id="s-pa_cair_bar" style="width: 0%;"></div>
                                                                        <div class="progress-bar bg-transparent" id="s-pa_sisa_bar" style="width: 0%;"></div>
                                                                    </div>
                                                                </div>
                                                                <div class="d-flex justify-content-between small text-muted mt-25">
                                                                    <span id="s-pa_cair_pct">0%</span>
                                                                    <span class="text-secondary" id="s-pa_sisa_pct">0%</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Card Kanan: Progres Pembangunan -->
                                            <div class="col-md-6">
                                                <div class="card h-100 detail-summary-section-card">
                                                    <div class="card-body p-1 d-flex flex-column justify-content-between">
                                                        <div>
                                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                                <div class="d-flex align-items-center">
                                                                    <div class="detail-card-icon-pill mr-50 bg-light-primary text-primary">
                                                                        <i class="fas fa-home"></i>
                                                                    </div>
                                                                    <h5 class="mb-0 font-weight-bold">Progres Pembangunan</h5>
                                                                </div>
                                                                <a href="#" class="detail-see-more text-primary small font-weight-bold" onclick="$('#dt-produksi-tab').tab('show'); return false;">
                                                                    Lihat Detail <i class="fas fa-chevron-right ml-25"></i>
                                                                </a>
                                                            </div>

                                                            <!-- Progress Bangunan -->
                                                            <div class="mb-1">
                                                                <div class="d-flex justify-content-between mb-25">
                                                                    <span class="detail-info-label">Progress Bangunan</span>
                                                                    <h4 class="mb-0 font-weight-bolder text-primary" id="s-progress_bangunan_pct">0%</h4>
                                                                </div>
                                                                <div class="progress" style="height: 6px; border-radius: 4px;">
                                                                    <div class="progress-bar bg-primary" id="s-progress_bangunan_fill" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                                                </div>
                                                            </div>

                                                            <!-- Baris Tanggal: Turun, Mulai, Selesai -->
                                                            <div class="row text-center mb-1 py-50 bg-light rounded mx-0">
                                                                <div class="col-4 px-50">
                                                                    <div class="detail-info-label small">Turun</div>
                                                                    <div class="font-weight-bold small text-truncate" id="s-perintah_bangun_tgl">-</div>
                                                                </div>
                                                                <div class="col-4 px-50 border-left border-right">
                                                                    <div class="detail-info-label small">Mulai</div>
                                                                    <div class="font-weight-bold small text-truncate" id="s-tanggal_pembangunan">-</div>
                                                                </div>
                                                                <div class="col-4 px-50">
                                                                    <div class="detail-info-label small">Selesai</div>
                                                                    <div class="font-weight-bold small text-truncate" id="s-tanggal_selesai_pembangunan">-</div>
                                                                </div>
                                                            </div>

                                                            <!-- Site Amenities -->
                                                            <div class="d-flex justify-content-around text-center pt-25">
                                                                <div class="amenity-item">
                                                                    <div class="small text-muted mb-25">Saluran</div>
                                                                    <div id="amenity-saluran"><span class="text-muted font-weight-bold">-</span></div>
                                                                </div>
                                                                <div class="amenity-item">
                                                                    <div class="small text-muted mb-25">Air</div>
                                                                    <div id="amenity-air"><span class="text-muted font-weight-bold">-</span></div>
                                                                </div>
                                                                <div class="amenity-item">
                                                                    <div class="small text-muted mb-25">Listrik</div>
                                                                    <div id="amenity-listrik"><span class="text-muted font-weight-bold">-</span></div>
                                                                </div>
                                                                <div class="amenity-item">
                                                                    <div class="small text-muted mb-25">SLO</div>
                                                                    <div id="amenity-slo"><span class="text-muted font-weight-bold">-</span></div>
                                                                </div>
                                                                <div class="amenity-item">
                                                                    <div class="small text-muted mb-25">LPA</div>
                                                                    <div id="amenity-lpa"><span class="text-muted font-weight-bold">-</span></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Card Bawah: Timeline Aktivitas Kavling -->
                                        <div class="card detail-summary-section-card mb-1">
                                            <div class="card-body p-1">
                                                <div class="d-flex align-items-center mb-1">
                                                    <div class="detail-card-icon-pill mr-50 bg-light-primary text-primary">
                                                        <i class="far fa-clock"></i>
                                                    </div>
                                                    <h5 class="mb-0 font-weight-bold">Timeline Aktivitas Kavling</h5>
                                                </div>
                                                
                                                <div class="kavling-timeline-wrapper">
                                                    <div class="kavling-timeline" id="s-kavling-timeline">
                                                        <!-- Konten Timeline dirender via JavaScript -->
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Card Catatan Terakhir per Departemen & Riwayat Catatan -->
                                        <div class="card detail-summary-section-card scn-summary-card mb-0" id="dt-catatan-summary-card">
                                            <div class="card-body p-1">
                                                <div class="scn-card-header">
                                                    <div class="scn-card-title-wrap">
                                                        <div class="detail-card-icon-pill mr-25 bg-light-primary text-primary">
                                                            <i class="far fa-sticky-note"></i>
                                                        </div>
                                                        <h5 class="mb-0 font-weight-bold">Catatan Terakhir per Departemen</h5>
                                                        <span class="scn-count-pill" id="dt-catatan-dept-count">0/6</span>
                                                    </div>
                                                    <div class="scn-header-actions">
                                                        <button type="button" class="btn btn-primary btn-sm" id="dt-catatan-quick-add-toggle" hidden aria-expanded="false" aria-controls="dt-catatan-quick-add-panel">
                                                            <i class="fas fa-plus mr-25"></i><span>Tambah Catatan</span>
                                                        </button>
                                                        <button type="button" class="btn btn-outline-primary btn-sm" id="dt-catatan-history-toggle-btn" aria-expanded="false" aria-controls="dt-catatan-history-panel">
                                                            <i class="fas fa-history mr-25"></i><span>Riwayat Catatan</span>
                                                        </button>
                                                    </div>
                                                </div>

                                                <div class="scn-quick-add-panel" id="dt-catatan-quick-add-panel" hidden>
                                                    <div class="scn-quick-add-grid">
                                                        <div class="form-group mb-0">
                                                            <label for="dt-catatan-quick-dept">Departemen</label>
                                                            <select id="dt-catatan-quick-dept" class="form-control form-control-sm">
                                                                <option value="keuangan">Keuangan</option>
                                                                <option value="mkdt">MKDT</option>
                                                            </select>
                                                        </div>
                                                        <div class="form-group mb-0">
                                                            <label for="dt-catatan-quick-konteks">Konteks</label>
                                                            <select id="dt-catatan-quick-konteks" class="form-control form-control-sm">
                                                                <option value="umum">Umum</option>
                                                                <option value="status">Status</option>
                                                                <option value="tagihan">Tagihan</option>
                                                                <option value="akad">Akad / Pencairan</option>
                                                                <option value="progress">Progress</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="form-group mb-0">
                                                        <label for="dt-catatan-quick-input">Isi Catatan Baru</label>
                                                        <textarea id="dt-catatan-quick-input" class="form-control" rows="3" placeholder="Tulis catatan baru (append-only, tidak menimpa riwayat lama)..."></textarea>
                                                    </div>
                                                    <div class="scn-quick-add-actions">
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="dt-catatan-quick-cancel">Batal</button>
                                                        <button type="button" class="btn btn-primary btn-sm" id="dt-catatan-quick-submit">
                                                            <i class="fas fa-save mr-25"></i>Simpan Catatan
                                                        </button>
                                                    </div>
                                                </div>

                                                <div id="dt-catatan-empty-banner" class="scn-empty-banner" hidden>
                                                    <i class="far fa-comment-dots"></i>
                                                    <span>Belum ada catatan departemen untuk kavling ini.</span>
                                                </div>

                                                <div class="scn-latest-grid" id="dt-catatan-latest-grid">
                                                    <!-- Dirender via JavaScript -->
                                                </div>

                                                <div class="scn-history-panel" id="dt-catatan-history-panel" hidden>
                                                    <div class="divider divider-left mt-1 mb-75">
                                                        <div class="divider-text">Riwayat Catatan Kavling</div>
                                                    </div>
                                                    <div class="scn-history-toolbar">
                                                        <div class="scn-history-controls">
                                                            <select id="dt-catatan-history-dept-filter" class="form-control form-control-sm" aria-label="Filter departemen riwayat catatan">
                                                                <option value="">Semua Departemen</option>
                                                                <option value="produksi">Produksi</option>
                                                                <option value="keuangan">Keuangan</option>
                                                                <option value="mkdt">MKDT</option>
                                                                <option value="legal">Legal</option>
                                                                <option value="planning">Planning</option>
                                                                <option value="promosi">Promosi</option>
                                                            </select>
                                                            <button type="button" class="btn btn-outline-primary btn-sm" id="dt-catatan-history-refresh-btn" title="Muat ulang riwayat catatan">
                                                                <i class="fas fa-sync-alt"></i>
                                                            </button>
                                                        </div>
                                                        <span class="scn-history-total" id="dt-catatan-history-total">Memuat riwayat...</span>
                                                    </div>
                                                    <div class="scn-history-list" id="dt-catatan-history-list"></div>
                                                    <div class="scn-history-pagination" id="dt-catatan-history-pagination" hidden>
                                                        <span class="scn-history-page-info" id="dt-catatan-history-page-info"></span>
                                                        <div class="btn-group btn-group-sm" role="group" aria-label="Navigasi halaman riwayat catatan">
                                                            <button type="button" class="btn btn-outline-secondary" id="dt-catatan-history-prev">
                                                                <i class="fas fa-chevron-left mr-25"></i>Sebelumnya
                                                            </button>
                                                            <button type="button" class="btn btn-outline-secondary" id="dt-catatan-history-next">
                                                                Berikutnya<i class="fas fa-chevron-right ml-25"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Card Catatan Sales / Calon Konsumen -->
                                        <div class="card detail-summary-section-card scn-summary-card scn-sales-card mt-1 mb-0" id="dt-sales-notes-card">
                                            <div class="card-body p-1">
                                                <div class="scn-card-header">
                                                    <div class="scn-card-title-wrap">
                                                        <div class="detail-card-icon-pill mr-25 bg-light-primary text-primary">
                                                            <i class="fas fa-user-tag"></i>
                                                        </div>
                                                        <h5 class="mb-0 font-weight-bold">Catatan Sales / Calon Konsumen</h5>
                                                        <span class="scn-count-pill" id="dt-sales-notes-count">0</span>
                                                    </div>
                                                </div>
                                                <div id="dt-sales-notes-list" class="scn-sales-list">
                                                    <div class="scn-empty-banner mb-0">
                                                        <i class="far fa-comment-dots"></i>
                                                        <span>Belum ada catatan sales / calon konsumen untuk kavling ini.</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Hidden Shims untuk kompatibilitas script legacy -->
                                        <div class="d-none" id="detail-legacy-shims">
                                            <span id="s-status_mkdt">-</span>
                                            <span id="s-akad_indent_tgl">-</span>
                                            <span id="s-akad_tgl">-</span>
                                            <div id="s-referred_by_container">
                                                <span id="s-referred_by_kode">-</span>
                                                <span id="s-referred_by_nama">-</span>
                                            </div>
                                            <span id="s-progress_bangunan_text">-</span>
                                            <div id="s-progress_bangunan_bar"></div>
                                            <span id="s-st_saluran">-</span>
                                            <span id="s-st_air">-</span>
                                            <span id="s-st_jalan">-</span>
                                            <span id="s-slo">-</span>
                                            <span id="s-lpa">-</span>
                                            <canvas id="keuanganChart"></canvas>
                                            <div id="keuanganChart-empty"></div>
                                            <span id="s-total_dibayar">Rp 0</span>
                                            <span id="s-sisa_tagihan">Rp 0</span>
                                            <div id="s-jatuh-tempo-wrap"><div id="s-jatuh-tempo"></div></div>
                                            <div id="s-co"></div>
                                            <div id="s-hutang-subkon"></div>
                                            <canvas id="hasilAkadChart"></canvas>
                                            <div id="hasilAkadChart-empty"></div>
                                            <span id="s-pa_total_hasil_akad">-</span>
                                            <span id="s-pa_total_cair">-</span>
                                            <div id="s-pa-retensi"></div>
                                            <div id="s-pa-pengajuan-section"><div id="s-pa-pengajuan"></div></div>
                                        </div>
                                    </div>

                                    <div class="tab-pane" id="dtt-hj" aria-labelledby="dtt-hj-tab" role="tabpanel">
                                        <div class="detail-finance-overview" id="detailFinanceOverview">
                                            <div class="detail-tagihan-card" data-tagihan-card="semua">
                                                <input type="hidden" id="dt-total_tagihan_semua" name="dt-total_tagihan_semua">
                                                <input type="hidden" id="dt-sudah_bayar_semua" name="dt-sudah_bayar_semua">
                                                <div class="detail-tagihan-grid">
                                                    <div class="detail-tagihan-col-total">
                                                        <div class="detail-card-icon"><i class="fas fa-file-invoice-dollar"></i></div>
                                                        <div>
                                                            <div class="detail-tagihan-label">Total tagihan</div>
                                                            <div class="detail-tagihan-total" id="dt-total_tagihan_semua_text">Rp 0</div>
                                                        </div>
                                                    </div>
                                                    <div class="detail-tagihan-col-status">
                                                        <div class="detail-tagihan-side">
                                                            <div class="detail-tagihan-side-block">
                                                                <span class="detail-tagihan-side-label">Sudah dibayar</span>
                                                                <strong class="detail-tagihan-side-value" id="dt-sudah_bayar_semua_text">Rp 0</strong>
                                                            </div>
                                                            <span class="detail-status-badge badge-secondary" id="dt-tagihan-status-badge">Belum Lunas</span>
                                                        </div>
                                                        <div class="detail-tagihan-progress-wrap">
                                                            <div class="detail-progress-track">
                                                                <div class="detail-progress-fill is-empty" id="detail-tagihan-semua-bar"></div>
                                                            </div>
                                                            <div class="detail-tagihan-progress-labels d-none">
                                                                <span>0%</span>
                                                                <span id="dt-tagihan-percent-text">0% Paid</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="detail-mini-card">
                                                <div class="detail-mini-card-head">
                                                    <div class="detail-card-icon"><i class="fas fa-arrow-down"></i></div>
                                                    <div class="detail-mini-label mb-0">Cash in</div>
                                                </div>
                                                <div class="detail-mini-value detail-text-primary" id="dt-finance-income-total">Rp 0</div>
                                                <small class="text-muted" id="dt-finance-income-count">0 transaksi</small>
                                            </div>
                                            <div class="detail-mini-card">
                                                <div class="detail-mini-card-head">
                                                    <div class="detail-card-icon"><i class="fas fa-arrow-up"></i></div>
                                                    <div class="detail-mini-label mb-0">Cash out</div>
                                                </div>
                                                <div class="detail-mini-value detail-text-danger" id="dt-finance-expense-total">Rp 0</div>
                                                <small class="text-muted" id="dt-finance-expense-count">0 transaksi</small>
                                            </div>
                                        </div>

                                        <small id="last_update_keuangan" class="text-muted d-block mb-1"></small>

                                        <div class="detail-finance-layout" id="detailFinanceLayout">
                                            <div class="detail-finance-main">
                                                <div class="detail-finance-transactions">
                                                    <section class="card detail-summary-card detail-finance-table-card">
                                                        <div class="detail-finance-section-head">
                                                            <div class="detail-card-icon"><i class="fas fa-wallet"></i></div>
                                                            <div class="divider divider-left flex-grow-1 mb-0">
                                                                <div class="divider-text">Cash in</div>
                                                            </div>
                                                        </div>
                                                        <div class="table-responsive">
                                                            <table class="table table-sm mb-0" id="dt-finance-income-table">
                                                                <thead>
                                                                    <tr>
                                                                        <th>Tanggal</th>
                                                                        <th>Label</th>
                                                                        <th class="text-right">Nominal (Rp)</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody></tbody>
                                                            </table>
                                                        </div>
                                                        <div id="dt-finance-income-toggle-wrap" class="mt-75 d-none">
                                                            <button type="button" id="dt-finance-income-toggle-btn" class="btn btn-outline-secondary btn-block btn-sm detail-finance-expand-btn"></button>
                                                        </div>
                                                    </section>

                                                    <section class="card detail-summary-card detail-finance-table-card">
                                                        <div class="detail-finance-section-head">
                                                            <div class="detail-card-icon"><i class="fas fa-receipt"></i></div>
                                                            <div class="divider divider-left flex-grow-1 mb-0">
                                                                <div class="divider-text">Cash out</div>
                                                            </div>
                                                        </div>
                                                        <div class="table-responsive">
                                                            <table class="table table-sm mb-0" id="dt-finance-expense-table">
                                                                <thead>
                                                                    <tr>
                                                                        <th>Tanggal</th>
                                                                        <th>Item</th>
                                                                        <th class="text-right">Nominal (Rp)</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody></tbody>
                                                            </table>
                                                        </div>
                                                    </section>
                                                </div>
                                            </div>

                                            <aside class="detail-finance-pricing detail-price-comparison">
                                                <div class="card detail-summary-card">
                                                    <div class="detail-finance-section-head mb-50">
                                                        <div class="detail-card-icon"><i class="fas fa-tags"></i></div>
                                                        <div class="divider divider-left flex-grow-1 mb-0">
                                                            <div class="divider-text">Rincian harga jual</div>
                                                        </div>
                                                    </div>
                                                    <div class="detail-price-item">
                                                        <span class="detail-price-label">Tanggal pricelist</span>
                                                        <input type="text"
                                                            class="detail-price-value flatpickr-human-friendly"
                                                            id="dt-tgl_harga" disabled name="dt-tgl_harga" value=""
                                                            readonly />
                                                    </div>
                                                    <div class="detail-price-item">
                                                        <span class="detail-price-label">Harga jual</span>
                                                        <span class="detail-price-value" id="dt-hargajual">-</span>
                                                    </div>
                                                    <div class="detail-price-item" id="hjdis">
                                                        <span class="detail-price-label">Diskon harga jual</span>
                                                        <span class="detail-price-value" id="dt-harga_diskon_hargajual">-</span>
                                                    </div>
                                                    <div class="detail-price-item is-highlight">
                                                        <span class="detail-price-label">Harga jual net</span>
                                                        <span class="detail-price-value" id="dt-hargajual_net">-</span>
                                                    </div>
                                                    <div class="detail-price-item">
                                                        <span class="detail-price-label">KPR</span>
                                                        <span class="detail-price-value" id="dt-kpr">-</span>
                                                    </div>
                                                    <div class="detail-price-item">
                                                        <span class="detail-price-label">Uang muka</span>
                                                        <span class="detail-price-value" id="dt-uang_muka">-</span>
                                                    </div>
                                                    <div class="detail-price-item" id="umdis">
                                                        <span class="detail-price-label">Diskon uang muka</span>
                                                        <span class="detail-price-value" id="dt-harga_diskon_uang_muka">-</span>
                                                    </div>
                                                    <div class="detail-price-item">
                                                        <span class="detail-price-label">Biaya administrasi</span>
                                                        <span class="detail-price-value" id="dt-biaya_adm">-</span>
                                                    </div>
                                                    <div class="detail-price-item">
                                                        <span class="detail-price-label">PPN</span>
                                                        <span class="detail-price-value" id="dt-ppn">-</span>
                                                    </div>
                                                    <div class="detail-price-item">
                                                        <span class="detail-price-label">BPHTB</span>
                                                        <span class="detail-price-value" id="dt-bphtb">-</span>
                                                    </div>
                                                    <div class="detail-price-item">
                                                        <span class="detail-price-label">Biaya proses</span>
                                                        <span class="detail-price-value" id="dt-biaya_proses">-</span>
                                                    </div>
                                                </div>

                                                <div class="card detail-summary-card">
                                                    <div class="detail-finance-section-head mb-50">
                                                        <div class="detail-card-icon"><i class="fas fa-home"></i></div>
                                                        <div class="divider divider-left flex-grow-1 mb-0">
                                                            <div class="divider-text">KPR</div>
                                                        </div>
                                                    </div>
                                                    <div class="detail-price-item">
                                                        <span class="detail-price-label">KPR disetujui</span>
                                                        <span class="detail-price-value" id="dt-st_harga_kpr_acc">-</span>
                                                    </div>
                                                    <div class="detail-price-item">
                                                        <span class="detail-price-label">Turun KPR</span>
                                                        <span class="detail-price-value" id="dt-st_harga_penambahan_um">-</span>
                                                    </div>
                                                    <div class="detail-price-item">
                                                        <span class="detail-price-label">Kavling strategis</span>
                                                        <span class="detail-price-value" id="dt-st_harga_penambahan">-</span>
                                                    </div>
                                                    <div class="detail-price-item">
                                                        <span class="detail-price-label">Kelebihan tanah</span>
                                                        <span class="detail-price-value" id="dt-st_harga_penambahan_tanah">-</span>
                                                    </div>
                                                    <div class="form-group hidden">
                                                        <label for="dt-st_keterangan_harga_penambahan">Keterangan Penambahan Biaya</label>
                                                        <textarea readonly name="dt-st_keterangan_harga_penambahan"
                                                            id="dt-st_keterangan_harga_penambahan" class="form-control"
                                                            cols="30" rows="2"></textarea>
                                                    </div>
                                                </div>

                                                <div class="card detail-summary-card">
                                                    <div class="detail-finance-section-head mb-50">
                                                        <div class="detail-card-icon"><i class="fas fa-sticky-note"></i></div>
                                                        <div class="divider divider-left flex-grow-1 mb-0">
                                                            <div class="divider-text">Catatan Pricelist</div>
                                                        </div>
                                                    </div>
                                                    <div class="detail-note-content" id="dt-pl_keterangan">-</div>
                                                </div>

                                                <div class="card detail-summary-card mb-0">
                                                    <div class="detail-finance-section-head mb-50">
                                                        <div class="detail-card-icon"><i class="fas fa-folder-open"></i></div>
                                                        <div class="divider divider-left flex-grow-1 mb-0">
                                                            <div class="divider-text">Dokumen</div>
                                                        </div>
                                                    </div>
                                                    <div class="detail-document-list">
                                                        <a href="#" class="detail-document-item" id="dt-btn-ktp_here"
                                                            target="_blank">
                                                            <div class="detail-card-icon detail-document-icon"><i
                                                                    class="fas fa-id-card"></i></div>
                                                            <div class="detail-document-body">
                                                                <div class="detail-file-title">Kartu Tanda Penduduk</div>
                                                                <div class="detail-file-meta" id="dt-doc-ktp_name">-</div>
                                                            </div>
                                                            <i class="fas fa-download detail-document-arrow"></i>
                                                        </a>
                                                        <a href="#" class="detail-document-item" id="dt-btn-npwp_here"
                                                            target="_blank">
                                                            <div class="detail-card-icon detail-document-icon"><i
                                                                    class="fas fa-file-invoice"></i></div>
                                                            <div class="detail-document-body">
                                                                <div class="detail-file-title">NPWP</div>
                                                                <div class="detail-file-meta" id="dt-doc-npwp_name">-</div>
                                                            </div>
                                                            <i class="fas fa-download detail-document-arrow"></i>
                                                        </a>
                                                        <a href="#" class="detail-document-item" id="dt-btn-bl_here"
                                                            target="_blank">
                                                            <div class="detail-card-icon detail-document-icon"><i
                                                                    class="fas fa-file-archive"></i></div>
                                                            <div class="detail-document-body">
                                                                <div class="detail-file-title">Berkas Lainnya</div>
                                                                <div class="detail-file-meta" id="dt-doc-bl_name">-</div>
                                                            </div>
                                                            <i class="fas fa-download detail-document-arrow"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                            </aside>
                                        </div>
                                        <table id="dt-cashout-table" class="d-none"><tbody></tbody></table>
                                    </div>
                                    <div class="tab-pane" id="dt-stdetail" aria-labelledby="dt-stdetail-tab" role="tabpanel">
                                        <div class="detail-status-timeline" id="detailMkdtTimeline" aria-label="Tahapan status konsumen">
                                            <!-- Step 1: Booking -->
                                            <article class="detail-status-step-card detail-summary-card detail-status-card is-pending" data-status-stage="Booking">
                                                <span class="detail-status-marker" aria-label="Belum dimulai"><span>1</span></span>
                                                <div class="detail-status-step-content">
                                                    <div class="detail-status-step-header">
                                                        <div class="detail-status-card-header mb-0">
                                                            <div class="detail-card-icon"><i class="far fa-calendar-check"></i></div>
                                                            <div class="detail-status-card-title">Booking</div>
                                                            <div class="detail-status-card-toggle">
                                                                <select class="detail-info-value detail-status-pill-select" id="dt-status_mkdt" name="dt-status_mkdt" disabled>
                                                                    <option value="">-</option>
                                                                    <option value="Booking">Booking</option>
                                                                    <option value="Akad">Akad</option>
                                                                    <option value="Batal">Batal</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="detail-status-step-body">
                                                        <div class="detail-step-grid detail-step-grid-3">
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tanggal booking</span>
                                                                    <input type="text" id="dt-st_booking_tgl" name="dt-st_booking_tgl" class="detail-info-value flatpickr-human-friendly" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Booking fee</span>
                                                                    <input type="text" class="detail-info-value num" id="dt-st_booking_fee" name="dt-st_booking_fee" disabled />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">PPJB/AJB</span>
                                                                    <input type="text" class="detail-info-value" id="dt-is_ajb" name="dt-is_ajb" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Notaris</span>
                                                                    <input type="text" class="detail-info-value" id="dt-notaris" name="dt-notaris" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </article>

                                            <!-- Step 2: Wawancara -->
                                            <article class="detail-status-step-card detail-summary-card detail-status-card is-pending" data-status-stage="Wawancara">
                                                <span class="detail-status-marker" aria-label="Belum dimulai"><span>2</span></span>
                                                <div class="detail-status-step-content">
                                                    <div class="detail-status-step-header">
                                                        <div class="detail-status-card-header mb-0">
                                                            <div class="detail-card-icon"><i class="fas fa-comments"></i></div>
                                                            <div class="detail-status-card-title">Wawancara</div>
                                                            <div class="detail-status-card-toggle custom-control custom-switch">
                                                                <input type="checkbox" class="custom-control-input" id="dt-st_wawancara" name="dt-st_wawancara" value="1" disabled />
                                                                <label class="custom-control-label" for="dt-st_wawancara">Sudah</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="detail-status-step-body">
                                                        <div class="detail-step-grid detail-step-grid-2">
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Bank</span>
                                                                    <input type="text" id="dt-st_bank" name="dt-st_bank" class="detail-info-value" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tanggal wawancara</span>
                                                                    <input type="text" id="dt-st_wawancara_tgl" name="dt-st_wawancara_tgl" class="detail-info-value flatpickr-human-friendly" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </article>

                                            <!-- Step 3: SP3K -->
                                            <article class="detail-status-step-card detail-summary-card detail-status-card is-pending" data-status-stage="SP3K">
                                                <span class="detail-status-marker" aria-label="Belum dimulai"><span>3</span></span>
                                                <div class="detail-status-step-content">
                                                    <div class="detail-status-step-header">
                                                        <div class="detail-status-card-header mb-0">
                                                            <div class="detail-card-icon"><i class="fas fa-file-alt"></i></div>
                                                            <div class="detail-status-card-title">SP3K</div>
                                                            <div class="detail-status-card-toggle d-flex align-items-center" style="gap: .5rem;">
                                                                <span class="detail-status-badge badge-secondary" id="dt-sp3k-status-badge">-</span>
                                                                <div class="custom-control custom-switch">
                                                                    <input type="checkbox" class="custom-control-input" id="dt-sp3k" name="dt-sp3k" value="1" disabled />
                                                                    <label class="custom-control-label" for="dt-sp3k"></label>
                                                                </div>
                                                                <select class="detail-info-value hidden" id="dt-st_mkdt_keterangan" name="dt-st_mkdt_keterangan" disabled>
                                                                    <option value="">-</option>
                                                                    <option value="Disetujui">Disetujui</option>
                                                                    <option value="Ditolak">Ditolak</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="detail-status-step-body">
                                                        <div class="detail-step-grid detail-step-grid-3">
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">No SP3K</span>
                                                                    <input type="text" id="dt-st_sp3k_no" name="dt-st_sp3k_no" class="detail-info-value" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Pengajuan</span>
                                                                    <input type="text" id="dt-st_harga_kpr" name="dt-st_harga_kpr" class="detail-info-value num" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label detail-text-primary">Disetujui</span>
                                                                    <input type="text" id="dt-st_acc_harga_kpr" name="dt-st_acc_harga_kpr" class="detail-info-value detail-text-primary num" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Turun KPR</span>
                                                                    <input type="text" id="dt-st_harga_turun_kpr" name="dt-st_harga_turun_kpr" class="detail-info-value num" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tanggal terbit</span>
                                                                    <input type="text" id="dt-st_sp3k_tgl" name="dt-st_sp3k_tgl" class="detail-info-value flatpickr-human-friendly" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tanggal kedaluwarsa</span>
                                                                    <input type="text" id="dt-st_sp3k_tgl_exp" name="dt-st_sp3k_tgl_exp" class="detail-info-value flatpickr-human-friendly" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="mt-50">
                                                            <a href="" class="btn btn-outline-primary btn-sm detail-file-btn detail-step-file-btn" target="_blank" id="dt-st_list-upload_sp3k_file">
                                                                <i class="fas fa-eye mr-50"></i> Lihat file
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </article>

                                            <!-- Step 4: Perintah Bangun -->
                                            <article class="detail-status-step-card detail-summary-card detail-status-card is-pending" data-status-stage="Perintah Bangun">
                                                <span class="detail-status-marker" aria-label="Belum dimulai"><span>4</span></span>
                                                <div class="detail-status-step-content">
                                                    <div class="detail-status-step-header">
                                                        <div class="detail-status-card-header mb-0">
                                                            <div class="detail-card-icon"><i class="fas fa-hammer"></i></div>
                                                            <div class="detail-status-card-title">Perintah bangun</div>
                                                        </div>
                                                    </div>
                                                    <div class="detail-status-step-body">
                                                        <div class="detail-step-grid detail-step-grid-2">
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tanggal perintah</span>
                                                                    <input type="text" id="dt-st_perintah_bangun_tgl" name="dt-st_perintah_bangun_tgl" class="detail-info-value flatpickr-human-friendly" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Oleh</span>
                                                                    <input type="text" id="dt-st_perintah_bangun_oleh" name="dt-st_perintah_bangun_oleh" class="detail-info-value" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="mt-50">
                                                            <a href="#" class="btn btn-outline-primary btn-sm detail-file-btn detail-step-file-btn" target="_blank" id="dt-st_list-upload_perintah_bangun_file">
                                                                <i class="fas fa-file-alt mr-50"></i> Lihat file
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </article>

                                            <!-- Step 5: Akad Indent -->
                                            <article class="detail-status-step-card detail-summary-card detail-status-card is-pending" data-status-stage="Akad Indent">
                                                <span class="detail-status-marker" aria-label="Belum dimulai"><span>5</span></span>
                                                <div class="detail-status-step-content">
                                                    <div class="detail-status-step-header">
                                                        <div class="detail-status-card-header mb-0">
                                                            <div class="detail-card-icon"><i class="fas fa-file-signature"></i></div>
                                                            <div class="detail-status-card-title">Akad indent</div>
                                                            <div class="detail-status-card-toggle custom-control custom-switch">
                                                                <input type="checkbox" class="custom-control-input" id="dt-st_akad_indent" name="dt-st_akad_indent" value="1" disabled />
                                                                <label class="custom-control-label" for="dt-st_akad_indent"></label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="detail-status-step-body">
                                                        <div class="detail-step-grid detail-step-grid-2">
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tanggal akad indent</span>
                                                                    <input type="text" id="dt-st_akad_indent_tgl" name="dt-st_akad_indent_tgl" class="detail-info-value flatpickr-human-friendly" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </article>

                                            <!-- Step 6: Akad AJB -->
                                            <article class="detail-status-step-card detail-summary-card detail-status-card is-pending" data-status-stage="Akad AJB">
                                                <span class="detail-status-marker" aria-label="Belum dimulai"><span>6</span></span>
                                                <div class="detail-status-step-content">
                                                    <div class="detail-status-step-header">
                                                        <div class="detail-status-card-header mb-0">
                                                            <div class="detail-card-icon"><i class="fas fa-building"></i></div>
                                                            <div class="detail-status-card-title">Akad AJB</div>
                                                            <div class="detail-status-card-toggle custom-control custom-switch">
                                                                <input type="checkbox" class="custom-control-input" id="dt-st_akad" name="dt-st_akad" value="1" disabled />
                                                                <label class="custom-control-label" for="dt-st_akad"></label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="detail-status-step-body">
                                                        <div class="detail-step-grid detail-step-grid-3">
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tanggal akad (AJB)</span>
                                                                    <input type="text" id="dt-st_akad_tgl" name="dt-st_akad_tgl" class="detail-info-value flatpickr-human-friendly" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Rencana akad</span>
                                                                    <input type="text" id="dt-st_rencana_akad_tgl" name="dt-st_rencana_akad_tgl" class="detail-info-value flatpickr-human-friendly" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">No debitur</span>
                                                                    <input type="text" id="dt-st_debitur_no" name="dt-st_debitur_no" class="detail-info-value" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">No BAST</span>
                                                                    <input type="text" id="dt-st_bast_no" name="dt-st_bast_no" class="detail-info-value" placeholder="-" disabled />
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="mt-50">
                                                            <a href="" class="btn btn-outline-primary btn-sm detail-file-btn detail-step-file-btn" target="_blank" id="dt-st_list-upload_bast_file">
                                                                <i class="fas fa-shield-alt mr-50"></i> Lihat BAST
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </article>
                                        </div>
                                    </div>
                                    <div class="tab-pane" id="dt-legal" aria-labelledby="dt-legal-tab" role="tabpanel">
                                        <small id="last_update_legal" class="text-muted d-block mb-75"></small>
                                        <ul class="nav nav-pills detail-subtabs" id="detailLegalSubtabs" role="tablist">
                                            <li class="nav-item">
                                                <a class="nav-link active" id="detail-legal-sertifikat-tab" data-toggle="tab" href="#detail-legal-sertifikat-pane" role="tab" aria-controls="detail-legal-sertifikat-pane" aria-selected="true">Sertipikat &amp; PBB</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" id="detail-legal-pajak-tab" data-toggle="tab" href="#detail-legal-pajak-pane" role="tab" aria-controls="detail-legal-pajak-pane" aria-selected="false">BPHTB, PPH &amp; bukti bayar</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" id="detail-legal-akad-tab" data-toggle="tab" href="#detail-legal-akad-pane" role="tab" aria-controls="detail-legal-akad-pane" aria-selected="false">PBG &amp; AJB/PPJB</a>
                                            </li>
                                        </ul>

                                        <div class="tab-content detail-subtabs-content" id="detailLegalPanels">
                                            <!-- Sub-tab 1: Sertipikat & PBB -->
                                            <div class="tab-pane fade show active" id="detail-legal-sertifikat-pane" role="tabpanel" aria-labelledby="detail-legal-sertifikat-tab">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-file-contract"></i></div>
                                                                <div class="detail-status-card-title">Sertipikat</div>
                                                                <div class="detail-status-card-toggle">
                                                                    <span class="detail-status-badge badge-secondary" id="dt-sertifikat_is_split-badge">-</span>
                                                                </div>
                                                            </div>
                                                            <select name="dt-sertifikat_is_split" id="dt-sertifikat_is_split" class="hidden" disabled>
                                                                <option value="0">Tidak</option>
                                                                <option value="1">Ya</option>
                                                            </select>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">No HGB Induk/NIB</span>
                                                                    <input type="text" class="detail-info-value" id="dt-sertifikat_split_no_hgb_induk" name="dt-sertifikat_split_no_hgb_induk" readonly>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-clone"></i></div>
                                                                <div class="detail-status-card-title">Sertipikat split</div>
                                                            </div>
                                                            <div class="select-sertifikat_is_split">
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">No HGB</span>
                                                                        <input type="text" class="detail-info-value" id="dt-sertifikat_split_no_hgb" name="dt-sertifikat_split_no_hgb" readonly>
                                                                    </div>
                                                                </div>
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">Terbit</span>
                                                                        <input type="text" id="dt-sertifikat_split_tanggal_terbit" name="dt-sertifikat_split_tanggal_terbit" class="detail-info-value flatpickr-human-friendly" placeholder="-" readonly />
                                                                    </div>
                                                                    <div class="detail-info-col text-right">
                                                                        <span class="detail-info-label">Berakhir</span>
                                                                        <input type="text" id="dt-sertifikat_split_tanggal_berakhir" name="dt-sertifikat_split_tanggal_berakhir" class="detail-info-value detail-text-danger flatpickr-human-friendly" placeholder="-" readonly />
                                                                    </div>
                                                                </div>
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">NIB</span>
                                                                        <input type="text" class="detail-info-value" id="dt-sertifikat_split_nib" name="dt-sertifikat_split_nib" readonly>
                                                                    </div>
                                                                    <div class="detail-info-col text-right">
                                                                        <span class="detail-info-label">Luas tanah (m2)</span>
                                                                        <input type="text" class="detail-info-value" id="dt-sertifikat_split_luas_tanah" name="dt-sertifikat_split_luas_tanah" readonly>
                                                                    </div>
                                                                </div>
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">Tgl surat ukur</span>
                                                                        <input type="text" id="dt-sertifikat_split_tanggal_surat_ukur" name="dt-sertifikat_split_tanggal_surat_ukur" class="detail-info-value flatpickr-human-friendly" placeholder="-" readonly />
                                                                    </div>
                                                                    <div class="detail-info-col text-right">
                                                                        <span class="detail-info-label">No surat ukur</span>
                                                                        <input type="text" id="dt-sertifikat_split_no_surat_ukur" name="dt-sertifikat_split_no_surat_ukur" class="detail-info-value" placeholder="-" readonly />
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-exchange-alt"></i></div>
                                                                <div class="detail-status-card-title">Sertipikat balik nama</div>
                                                                <div class="detail-status-card-toggle">
                                                                    <span class="detail-status-badge badge-secondary" id="dt-sertifikat_is_balik_nama-badge">-</span>
                                                                </div>
                                                            </div>
                                                            <select name="dt-sertifikat_is_balik_nama" class="hidden" id="dt-sertifikat_is_balik_nama" disabled>
                                                                <option value="Belum">Belum</option>
                                                                <option value="Sudah">Sudah</option>
                                                            </select>
                                                            <div class="select-sertifikat_is_balik_nama">
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">Nama konsumen</span>
                                                                        <input type="text" readonly class="detail-info-value" id="dt-sertifikat_balik_nama" name="dt-sertifikat_balik_nama">
                                                                    </div>
                                                                </div>
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">NIB elektronik</span>
                                                                        <input type="text" class="detail-info-value" id="dt-sertifikat_nib_elektronik" name="dt-sertifikat_nib_elektronik" readonly>
                                                                    </div>
                                                                    <div class="detail-info-col text-right">
                                                                        <span class="detail-info-label">Tgl pengiriman</span>
                                                                        <input type="text" id="dt-sertifikat_balik_nama_tgl_pengiriman" name="dt-sertifikat_balik_nama_tgl_pengiriman" class="detail-info-value flatpickr-human-friendly" placeholder="-" readonly />
                                                                    </div>
                                                                </div>
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">Dikirim ke</span>
                                                                        <input type="text" class="detail-info-value" id="dt-sertifikat_balik_nama_ke" name="dt-sertifikat_balik_nama_ke" readonly>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-map-marked-alt"></i></div>
                                                                <div class="detail-status-card-title">Mutasi pecah PBB</div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">NOP PBB</span>
                                                                    <input type="text" class="detail-info-value" id="dt-pbb_pecah_nop" name="dt-pbb_pecah_nop" readonly>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Luas bumi</span>
                                                                    <input type="text" class="detail-info-value" id="dt-pbb_pecah_luas_bumi" name="dt-pbb_pecah_luas_bumi" readonly>
                                                                </div>
                                                                <div class="detail-info-col text-right">
                                                                    <span class="detail-info-label">NJOP bumi</span>
                                                                    <input type="text" class="detail-info-value num" id="dt-pbb_pecah_njop_bumi" name="dt-pbb_pecah_njop_bumi" readonly>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Luas bangunan</span>
                                                                    <input type="text" class="detail-info-value" id="dt-pbb_pecah_luas_bangunan" name="dt-pbb_pecah_luas_bangunan" readonly>
                                                                </div>
                                                                <div class="detail-info-col text-right">
                                                                    <span class="detail-info-label">NJOP bangunan</span>
                                                                    <input type="text" class="detail-info-value num" id="dt-pbb_pecah_njop_bangunan" name="dt-pbb_pecah_njop_bangunan" readonly>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tanggal bayar</span>
                                                                    <input type="text" id="dt-pbb_pecah_tanggal_bayar" name="dt-pbb_pecah_tanggal_bayar" class="detail-info-value flatpickr-human-friendly" placeholder="-" readonly />
                                                                </div>
                                                            </div>
                                                            <div class="detail-highlight-box mb-0">
                                                                <span class="detail-highlight-label">Jumlah tagihan</span>
                                                                <input type="text" class="detail-highlight-value num" id="dt-pbb_pecah_jumlah_tagihan" name="dt-pbb_pecah_jumlah_tagihan" readonly>
                                                            </div>
                                                        </div>

                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-edit"></i></div>
                                                                <div class="detail-status-card-title">Pembetulan PBB</div>
                                                                <div class="detail-status-card-toggle">
                                                                    <span class="detail-status-badge badge-secondary" id="dt-pbb_is_pembetulan-badge">-</span>
                                                                </div>
                                                            </div>
                                                            <select name="dt-pbb_is_pembetulan" id="dt-pbb_is_pembetulan" class="hidden" disabled>
                                                                <option value="Tidak">Tidak</option>
                                                                <option value="Iya">Iya</option>
                                                            </select>
                                                            <div id="select-pbb_is_pembetulan">
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">Tanggal pembetulan</span>
                                                                        <input type="text" id="dt-pbb_tgl_pembetulan" name="dt-pbb_tgl_pembetulan" class="detail-info-value flatpickr-human-friendly" placeholder="-" readonly />
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-exchange-alt"></i></div>
                                                                <div class="detail-status-card-title">Balik nama PBB</div>
                                                                <div class="detail-status-card-toggle">
                                                                    <span class="detail-status-badge badge-secondary" id="dt-pbb_is_balik_nama-badge">-</span>
                                                                </div>
                                                            </div>
                                                            <select name="dt-pbb_is_balik_nama" id="dt-pbb_is_balik_nama" class="hidden" disabled>
                                                                <option value="Belum">Belum</option>
                                                                <option value="Sudah">Sudah</option>
                                                            </select>
                                                            <div class="select-pbb_is_balik_nama">
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">Nama konsumen</span>
                                                                        <input type="text" readonly id="dt-pbb_balik_nama" class="detail-info-value" name="dt-pbb_balik_nama">
                                                                    </div>
                                                                </div>
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">Tgl pengiriman</span>
                                                                        <input type="text" id="dt-pbb_balik_nama_tgl_pengiriman" name="dt-pbb_balik_nama_tgl_pengiriman" class="detail-info-value flatpickr-human-friendly" placeholder="-" readonly />
                                                                    </div>
                                                                    <div class="detail-info-col text-right">
                                                                        <span class="detail-info-label">Dikirim ke</span>
                                                                        <input type="text" class="detail-info-value" id="dt-pbb_balik_nama_ke" name="dt-pbb_balik_nama_ke" readonly>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Sub-tab 2: BPHTB, PPH & bukti bayar -->
                                            <div class="tab-pane fade" id="detail-legal-pajak-pane" role="tabpanel" aria-labelledby="detail-legal-pajak-tab">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-check-circle"></i></div>
                                                                <div class="detail-status-card-title">Verifikasi BPHTB</div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tgl verifikasi</span>
                                                                    <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-bphtb_tanggal_verifikasi" name="dt-bphtb_tanggal_verifikasi" readonly>
                                                                </div>
                                                                <div class="detail-info-col text-right">
                                                                    <span class="detail-info-label">Jatuh tempo</span>
                                                                    <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-bphtb_jatuh_tempo" name="dt-bphtb_jatuh_tempo" readonly>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Perpanjangan jatuh tempo</span>
                                                                    <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-bphtb_perpanjang_jatuh_tempo" name="dt-bphtb_perpanjang_jatuh_tempo" readonly>
                                                                </div>
                                                                <div class="detail-info-col text-right">
                                                                    <span class="detail-info-label">Tgl pembayaran</span>
                                                                    <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-bphtb_tanggal_pembayaran" name="dt-bphtb_tanggal_pembayaran" readonly>
                                                                </div>
                                                            </div>
                                                            <div class="detail-highlight-box mb-0">
                                                                <span class="detail-highlight-label">Nominal disetujui</span>
                                                                <input type="text" readonly class="detail-highlight-value num" id="dt-bphtb_nominal_disetujui" name="dt-bphtb_nominal_disetujui">
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-stamp"></i></div>
                                                                <div class="detail-status-card-title">Validasi BPHTB</div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tgl validasi</span>
                                                                    <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-bphtb_tanggal_validasi" name="dt-bphtb_tanggal_validasi" readonly>
                                                                </div>
                                                                <div class="detail-info-col text-right">
                                                                    <span class="detail-info-label">No NTPD</span>
                                                                    <input type="text" class="detail-info-value" id="dt-bphtb_nominal_tervalidasi" name="dt-bphtb_nominal_tervalidasi" readonly>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-money-check-alt"></i></div>
                                                                <div class="detail-status-card-title">PPH</div>
                                                            </div>
                                                            <div class="detail-highlight-box">
                                                                <span class="detail-highlight-label">Nominal dibayar</span>
                                                                <input type="text" class="detail-highlight-value num" id="dt-pph_nominal_bayar" name="dt-pph_nominal_bayar" readonly>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tanggal bayar</span>
                                                                    <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-pph_tgl_bayar" name="dt-pph_tgl_bayar" readonly>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-clipboard-check"></i></div>
                                                                <div class="detail-status-card-title">Validasi PPH</div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Jenis validasi</span>
                                                                    <select class="detail-info-value" id="dt-pph_jenis_validasi" name="dt-pph_jenis_validasi" disabled>
                                                                        <option value=""></option>
                                                                        <option value="Offline">Offline</option>
                                                                        <option value="Online">Online</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="select-pph-validasi-offline hide">
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">Tanggal validasi</span>
                                                                        <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-pph_tanggal_validasi" name="dt-pph_tanggal_validasi" readonly>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="select-pph-validasi-online hide">
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">Tgl permohonan</span>
                                                                        <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-pph_tgl_permohonan" name="dt-pph_tgl_permohonan" readonly>
                                                                    </div>
                                                                    <div class="detail-info-col text-right">
                                                                        <span class="detail-info-label">Tgl selesai</span>
                                                                        <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-pph_tgl_selesai" name="dt-pph_tgl_selesai" readonly>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">NTPN</span>
                                                                    <input type="text" class="detail-info-value" id="dt-pph_ntpn" name="dt-pph_ntpn" readonly>
                                                                </div>
                                                                <div class="detail-info-col text-right">
                                                                    <span class="detail-info-label">No SKET</span>
                                                                    <input type="text" class="detail-info-value" id="dt-pph_no_sket" name="dt-pph_no_sket" readonly>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-12">
                                                        <div id="dt-pajak-summary-wrap" class="mb-1"></div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-file-invoice-dollar"></i></div>
                                                                <div class="detail-status-card-title">Bukti pembayaran PPH</div>
                                                            </div>
                                                            <div id="dt-file_pph42-here"></div>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-file-invoice"></i></div>
                                                                <div class="detail-status-card-title">Bukti pembayaran PPN</div>
                                                            </div>
                                                            <div id="dt-file_ppn-here"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Sub-tab 3: PBG & AJB/PPJB -->
                                            <div class="tab-pane fade" id="detail-legal-akad-pane" role="tabpanel" aria-labelledby="detail-legal-akad-tab">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-drafting-compass"></i></div>
                                                                <div class="detail-status-card-title">IMB/PBG</div>
                                                                <div class="detail-status-card-toggle">
                                                                    <span class="detail-status-badge badge-secondary" id="dt-pbg_status-badge">-</span>
                                                                </div>
                                                            </div>
                                                            <select id="dt-pbg_status" name="dt-pbg_status" class="hidden" disabled>
                                                                <option value="">-</option>
                                                                <option value="Proses">Proses</option>
                                                                <option value="Selesai">Selesai</option>
                                                                <option value="Terjadi Masalah">Terjadi Masalah</option>
                                                            </select>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">No IMB/PBG</span>
                                                                    <input type="text" class="detail-info-value" id="dt-pbg_no" name="dt-pbg_no" readonly>
                                                                </div>
                                                                <div class="detail-info-col text-right">
                                                                    <span class="detail-info-label">Tgl terbit</span>
                                                                    <input type="text" id="dt-pbg_tanggal_terbit" name="dt-pbg_tanggal_terbit" class="detail-info-value flatpickr-human-friendly" placeholder="-" readonly />
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tipe</span>
                                                                    <input type="text" id="dt-pbg_tipe" name="dt-pbg_tipe" class="detail-info-value" placeholder="-" readonly />
                                                                </div>
                                                            </div>
                                                            <div class="detail-section-divider">
                                                                <span class="detail-section-title detail-section-title-dot">Pengiriman</span>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Dikirim ke</span>
                                                                    <select name="dt-pbg_dikirim_ke" class="detail-info-value" id="dt-pbg_dikirim_ke" disabled>
                                                                        <option value="null"></option>
                                                                        <option value="Bank BTN">Bank BTN</option>
                                                                        <option value="Konsumen">Konsumen</option>
                                                                    </select>
                                                                </div>
                                                                <div class="detail-info-col text-right">
                                                                    <span class="detail-info-label">Tgl kirim</span>
                                                                    <input type="text" id="dt-pbg_tanggal_kirim" name="dt-pbg_tanggal_kirim" class="detail-info-value flatpickr-human-friendly" placeholder="-" readonly />
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-history"></i></div>
                                                                <div class="detail-status-card-title">Revisi IMB/PBG</div>
                                                                <div class="detail-status-card-toggle">
                                                                    <span class="detail-status-badge badge-secondary" id="dt-pbg_is_revisi-badge">-</span>
                                                                </div>
                                                            </div>
                                                            <select name="dt-pbg_is_revisi" class="hidden" id="dt-pbg_is_revisi" disabled>
                                                                <option value="Tidak">Tidak</option>
                                                                <option value="Ya">Ya</option>
                                                            </select>
                                                            <div class="select-pbg_is_revisi">
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">No IMB/PBG</span>
                                                                        <input type="text" class="detail-info-value" id="dt-pbg_no_revisi" name="dt-pbg_no_revisi" readonly>
                                                                    </div>
                                                                </div>
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">Tgl terbit</span>
                                                                        <input type="text" id="dt-pbg_tanggal_terbit_revisi" name="dt-pbg_tanggal_terbit_revisi" class="detail-info-value flatpickr-human-friendly" placeholder="-" readonly />
                                                                    </div>
                                                                    <div class="detail-info-col text-right">
                                                                        <span class="detail-info-label">Tipe</span>
                                                                        <input type="text" id="dt-pbg_tipe_revisi" name="dt-pbg_tipe_revisi" class="detail-info-value" placeholder="-" readonly />
                                                                    </div>
                                                                </div>
                                                                <div class="detail-info-row">
                                                                    <div class="detail-info-col">
                                                                        <span class="detail-info-label">Status</span>
                                                                        <select id="dt-pbg_status_revisi" name="dt-pbg_status_revisi" class="detail-info-value" disabled>
                                                                            <option value="">-</option>
                                                                            <option value="Proses">Proses</option>
                                                                            <option value="Selesai">Selesai</option>
                                                                            <option value="Terjadi Masalah">Terjadi Masalah</option>
                                                                        </select>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-file-alt"></i></div>
                                                                <div class="detail-status-card-title">PPJB</div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">No PPJB</span>
                                                                    <input type="text" class="detail-info-value" id="dt-ppjb_no" name="dt-ppjb_no" readonly>
                                                                </div>
                                                                <div class="detail-info-col text-right">
                                                                    <span class="detail-info-label">Tgl PPJB</span>
                                                                    <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-ppjb_tanggal" name="dt-ppjb_tanggal" readonly>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Notaris</span>
                                                                    <input type="text" class="detail-info-value" id="dt-ppjb_notaris" name="dt-ppjb_notaris" readonly>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-file-signature"></i></div>
                                                                <div class="detail-status-card-title">AJB</div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">No AJB</span>
                                                                    <input type="text" class="detail-info-value" id="dt-ajb_no" name="dt-ajb_no" readonly>
                                                                </div>
                                                                <div class="detail-info-col text-right">
                                                                    <span class="detail-info-label">Tgl AJB</span>
                                                                    <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-ajb_tanggal" name="dt-ajb_tanggal" readonly>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Notaris</span>
                                                                    <input type="text" class="detail-info-value" id="dt-ajb_notaris" name="dt-ajb_notaris" readonly>
                                                                </div>
                                                                <div class="detail-info-col text-right">
                                                                    <span class="detail-info-label">Dikirim ke</span>
                                                                    <input type="text" class="detail-info-value" id="dt-ajb_dikirim_ke" name="dt-ajb_dikirim_ke" readonly>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tgl dikirim</span>
                                                                    <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-ajb_tanggal_dikirim" name="dt-ajb_tanggal_dikirim" readonly>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane" id="dt-spesifikasi" aria-labelledby="dt-spesifikasi-tab"
                                        role="tabpanel">
                                        <div class="row">
                                            <!-- Kolom 1 (Sebelah Kiri): Informasi Tipe & Spesifikasi Teknis stacked -->
                                            <div class="col-lg-6 col-md-12 mb-1 mb-lg-0">
                                                <div class="detail-summary-card detail-status-card mb-1" id="dt-spesifikasi-summary">
                                                    <div class="detail-status-card-header">
                                                        <div class="detail-card-icon"><i class="fas fa-home"></i></div>
                                                        <div class="detail-status-card-title">Informasi tipe</div>
                                                    </div>
                                                    <div class="detail-spec-kv-list">
                                                        <div class="detail-spec-kv-row">
                                                            <span class="detail-spec-kv-label">Tipe</span>
                                                            <span class="detail-spec-kv-value" id="dt-spesifikasi-tipe">-</span>
                                                        </div>
                                                        <div class="detail-spec-kv-row">
                                                            <span class="detail-spec-kv-label">Luas bangunan</span>
                                                            <span class="detail-spec-kv-value" id="dt-spesifikasi-lb">-</span>
                                                        </div>
                                                        <div class="detail-spec-kv-row">
                                                            <span class="detail-spec-kv-label">Luas tanah</span>
                                                            <span class="detail-spec-kv-value" id="dt-spesifikasi-lt">-</span>
                                                        </div>
                                                        <div class="detail-spec-kv-row">
                                                            <span class="detail-spec-kv-label">Kamar tidur</span>
                                                            <span class="detail-spec-kv-value" id="dt-spesifikasi-kamar-tidur">-</span>
                                                        </div>
                                                        <div class="detail-spec-kv-row">
                                                            <span class="detail-spec-kv-label">Kamar mandi</span>
                                                            <span class="detail-spec-kv-value" id="dt-spesifikasi-kamar-mandi">-</span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="detail-summary-card detail-status-card mb-0" id="dt-spesifikasi-teknis">
                                                    <div class="detail-status-card-header">
                                                        <div class="detail-card-icon"><i class="fas fa-tools"></i></div>
                                                        <div class="detail-status-card-title">Spesifikasi teknis</div>
                                                    </div>
                                                    <div class="detail-spec-kv-list">
                                                        <div class="detail-spec-kv-row">
                                                            <span class="detail-spec-kv-label">Atap</span>
                                                            <span class="detail-spec-kv-value" id="dt-spesifikasi-atap">-</span>
                                                        </div>
                                                        <div class="detail-spec-kv-row">
                                                            <span class="detail-spec-kv-label">Dinding</span>
                                                            <span class="detail-spec-kv-value" id="dt-spesifikasi-dinding">-</span>
                                                        </div>
                                                        <div class="detail-spec-kv-row">
                                                            <span class="detail-spec-kv-label">Lantai</span>
                                                            <span class="detail-spec-kv-value" id="dt-spesifikasi-lantai">-</span>
                                                        </div>
                                                        <div class="detail-spec-kv-row">
                                                            <span class="detail-spec-kv-label">Pondasi</span>
                                                            <span class="detail-spec-kv-value" id="dt-spesifikasi-pondasi">-</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Kolom 2 (Sebelah Kanan): Gambar & denah -->
                                            <div class="col-lg-6 col-md-12">
                                                <div class="detail-summary-card detail-status-card h-100 mb-0">
                                                    <div class="detail-status-card-header">
                                                        <div class="detail-card-icon"><i class="fas fa-images"></i></div>
                                                        <div class="detail-status-card-title">Gambar &amp; denah</div>
                                                    </div>
                                                    <div class="detail-spec-images-list" id="dt-spesifikasi-files">
                                                        <div class="detail-spec-file-tile mb-1" id="dt-spesifikasi-gambar-tipe"></div>
                                                        <div class="detail-spec-file-tile" id="dt-spesifikasi-gambar-denah"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane" id="dt-produksi" aria-labelledby="dt-produksi-tab"
                                        role="tabpanel">
                                        <small id="last_update_produksi" class="text-muted d-block mb-75"></small>

                                        <div class="detail-production-dashboard">
                                            <div class="detail-progress-card">
                                                <div class="detail-mini-label"><i class="fas fa-chart-line text-primary mr-50"></i> Progres bangunan</div>
                                                <div class="detail-progress-number"><span id="dt-produksi-progress-summary">0</span>%</div>
                                                <div class="detail-progress-track mt-75">
                                                    <div class="detail-progress-fill is-empty" id="dt-produksi-progress-bar"></div>
                                                </div>
                                                <div class="detail-production-dates">
                                                    <span>Mulai <strong id="dt-produksi-tanggal-bangun">-</strong></span>
                                                    <span>Selesai <strong id="dt-produksi-tanggal-selesai">-</strong></span>
                                                </div>
                                            </div>
                                            <div class="detail-mini-card detail-production-utilities">
                                                <div class="detail-mini-label">Utilitas</div>
                                                <div class="detail-production-utility-row">
                                                    <span><i class="fas fa-bolt text-warning mr-50"></i>Listrik</span>
                                                    <strong id="dt-produksi-listrik-summary">-</strong>
                                                </div>
                                                <div class="detail-production-utility-row">
                                                    <span><i class="fas fa-tint text-info mr-50"></i>Air</span>
                                                    <strong id="dt-produksi-air-summary">-</strong>
                                                </div>
                                            </div>
                                        </div>

                                        <ul class="nav nav-pills detail-subtabs mt-1" id="detailProductionSubtabs" role="tablist">
                                            <li class="nav-item">
                                                <a class="nav-link active" id="dt-fm-prod-progress-tab" data-toggle="tab" href="#dt-fm-prod-progress" role="tab" aria-controls="dt-fm-prod-progress" aria-selected="true">Progres &amp; jadwal</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" id="dt-fm-prod-dokumentasi-tab" data-toggle="tab" href="#dt-fm-prod-dokumentasi" role="tab" aria-controls="dt-fm-prod-dokumentasi" aria-selected="false">Dokumentasi</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" id="dt-fm-prod-jalan-tab" data-toggle="tab" href="#dt-fm-prod-jalan" role="tab" aria-controls="dt-fm-prod-jalan" aria-selected="false">Jalan</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" id="dt-fm-prod-listrik-tab" data-toggle="tab" href="#dt-fm-prod-listrik" role="tab" aria-controls="dt-fm-prod-listrik" aria-selected="false">Listrik</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" id="dt-fm-prod-air-tab" data-toggle="tab" href="#dt-fm-prod-air" role="tab" aria-controls="dt-fm-prod-air" aria-selected="false">Air</a>
                                            </li>
                                        </ul>

                                        <div class="tab-content detail-subtabs-content" id="detailProductionPanels">
                                            <div class="tab-pane fade show active" id="dt-fm-prod-progress" aria-labelledby="dt-fm-prod-progress-tab" role="tabpanel">
                                                <div class="row">
                                                    <!-- Kolom Kiri: Pekerjaan selesai & LPA/Sumur bor -->
                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-tasks"></i></div>
                                                                <div class="detail-status-card-title">Pekerjaan selesai</div>
                                                                <div class="detail-status-card-toggle">
                                                                    <span class="detail-status-badge badge-secondary" id="dt-produksi-checklist-count">0 dari 9</span>
                                                                </div>
                                                            </div>
                                                            <div class="detail-prod-checklist">
                                                                <div class="detail-prod-check-item">
                                                                    <div class="custom-control custom-switch custom-control-inline">
                                                                        <input type="checkbox" value="1" class="custom-control-input cbp" id="dt-st_0" name="dt-st_0" disabled />
                                                                        <label class="custom-control-label" for="dt-st_0">Sampai sloof</label>
                                                                    </div>
                                                                </div>
                                                                <div class="detail-prod-check-item">
                                                                    <div class="custom-control custom-switch custom-control-inline">
                                                                        <input type="checkbox" value="1" class="custom-control-input cbp" id="dt-st_25" name="dt-st_25" disabled />
                                                                        <label class="custom-control-label" for="dt-st_25">Dinding sampai ringbalok</label>
                                                                    </div>
                                                                </div>
                                                                <div class="detail-prod-check-item">
                                                                    <div class="custom-control custom-switch custom-control-inline">
                                                                        <input type="checkbox" value="1" class="custom-control-input cbp" id="dt-st_50" name="dt-st_50" disabled />
                                                                        <label class="custom-control-label" for="dt-st_50">Dinding full, atap, plester dan aci</label>
                                                                    </div>
                                                                </div>
                                                                <div class="detail-prod-check-item">
                                                                    <div class="custom-control custom-switch custom-control-inline">
                                                                        <input type="checkbox" value="1" class="custom-control-input cbp" id="dt-st_75" name="dt-st_75" disabled />
                                                                        <label class="custom-control-label" for="dt-st_75">Plafon, keramik, dapur, kamar mandi dan cat</label>
                                                                    </div>
                                                                </div>
                                                                <div class="detail-prod-check-item">
                                                                    <div class="custom-control custom-switch custom-control-inline">
                                                                        <input type="checkbox" value="1" class="custom-control-input cbp" id="dt-st_100" name="dt-st_100" disabled />
                                                                        <label class="custom-control-label" for="dt-st_100">Kusen, pintu, jendela, kaca, halaman dan finishing</label>
                                                                    </div>
                                                                </div>
                                                                <div class="detail-prod-check-item">
                                                                    <div class="custom-control custom-switch custom-control-inline">
                                                                        <input type="checkbox" value="1" class="custom-control-input cbp" id="dt-st_saluran" name="dt-st_saluran" disabled />
                                                                        <label class="custom-control-label" for="dt-st_saluran">Saluran jalan</label>
                                                                    </div>
                                                                </div>
                                                                <div class="detail-prod-check-item">
                                                                    <div class="custom-control custom-switch custom-control-inline">
                                                                        <input type="checkbox" value="1" class="custom-control-input cbp" id="dt-st_jalan" name="dt-st_jalan" disabled />
                                                                        <label class="custom-control-label" for="dt-st_jalan">Listrik</label>
                                                                    </div>
                                                                </div>
                                                                <div class="detail-prod-check-item">
                                                                    <div class="custom-control custom-switch custom-control-inline">
                                                                        <input type="checkbox" value="1" class="custom-control-input cbp" id="dt-st_air" name="dt-st_air" disabled />
                                                                        <label class="custom-control-label" for="dt-st_air">Air</label>
                                                                    </div>
                                                                </div>
                                                                <div class="detail-prod-check-item">
                                                                    <div class="custom-control custom-switch custom-control-inline">
                                                                        <input type="checkbox" value="1" class="custom-control-input cbp" id="dt-slo" name="dt-slo" disabled />
                                                                        <label class="custom-control-label" for="dt-slo">SLO / NIDI</label>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-water"></i></div>
                                                                <div class="detail-status-card-title">LPA &amp; sumur bor</div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <div class="custom-control custom-switch custom-control-inline">
                                                                        <input type="checkbox" value="1" class="custom-control-input cbp" id="dt-lpa" name="dt-lpa" disabled />
                                                                        <label class="custom-control-label" for="dt-lpa">LPA</label>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tanggal LPA</span>
                                                                    <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-lpa_tanggal" name="dt-lpa_tanggal" disabled>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <div class="custom-control custom-switch custom-control-inline">
                                                                        <input type="checkbox" value="1" class="custom-control-input cbp" id="dt-sumurbor" name="dt-sumurbor" disabled />
                                                                        <label class="custom-control-label" for="dt-sumurbor">Sumur bor</label>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tanggal pemasangan</span>
                                                                    <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-sumurbor_tanggal" name="dt-sumurbor_tanggal" disabled>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Keterangan sumur bor</span>
                                                                    <textarea class="form-control form-control-sm mt-25" id="dt-sumurbor_keterangan" name="dt-sumurbor_keterangan" rows="2" placeholder="-" disabled></textarea>
                                                                    <small id="dt-last_update-sumurbor" class="text-muted d-block mt-25"></small>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Kolom Kanan: Jadwal pembangunan & Catatan -->
                                                    <div class="col-md-6">
                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="far fa-calendar-alt"></i></div>
                                                                <div class="detail-status-card-title">Jadwal pembangunan</div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Tanggal pembangunan</span>
                                                                    <input type="text" class="detail-info-value tanggal_pembangunan flatpickr-human-friendly tgl_bangun" id="dt-tanggal_pembangunan" name="dt-tanggal_pembangunan" disabled>
                                                                    <input type="text" class="hidden" id="dt-tanggal_pembangunan_old" name="dt-tanggal_pembangunan_old" disabled>
                                                                    <span class="text-muted d-block" id="dt-lu-tanggal_pembangunan"></span>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Rencana selesai</span>
                                                                    <input type="text" class="detail-info-value tanggal_rencana_selesai_pembangunan flatpickr-human-friendly tgl_bangun" id="dt-tanggal_rencana_selesai_pembangunan" name="dt-tanggal_rencana_selesai_pembangunan" disabled>
                                                                    <input type="text" class="hidden" id="dt-tanggal_rencana_selesai_pembangunan_old" name="dt-tanggal_rencana_selesai_pembangunan_old" disabled>
                                                                    <span class="text-muted d-block" id="dt-lu-tanggal_rencana_selesai_pembangunan"></span>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Selesai</span>
                                                                    <input type="text" class="detail-info-value flatpickr-human-friendly" id="dt-tanggal_selesai_pembangunan" name="dt-tanggal_selesai_pembangunan" disabled>
                                                                    <input type="text" class="hidden" id="dt-tanggal_selesai_pembangunan_old" name="dt-tanggal_selesai_pembangunan_old" disabled>
                                                                    <span class="text-muted d-block" id="dt-lu-tanggal_selesai_pembangunan"></span>
                                                                </div>
                                                            </div>

                                                            <div class="hidden">
                                                                <input type="text" class="form-control" id="dt-tanggal_pembangunan_oleh" disabled name="dt-tanggal_pembangunan_oleh">
                                                                <input type="text" class="form-control flatpickr-human-friendly" id="dt-tanggal_pembangunan_pada" disabled name="dt-tanggal_pembangunan_pada">
                                                                <input type="text" class="form-control" id="dt-tanggal_pembangunan_diubah_oleh" disabled name="dt-tanggal_pembangunan_diubah_oleh">
                                                                <input type="text" class="form-control flatpickr-human-friendly" id="dt-tanggal_pembangunan_diubah_pada" disabled name="dt-tanggal_pembangunan_diubah_pada">
                                                                <input type="text" class="form-control" id="dt-tanggal_selesai_pembangunan_oleh" disabled name="dt-tanggal_selesai_pembangunan_oleh">
                                                                <input type="text" class="form-control flatpickr-human-friendly" id="dt-tanggal_selesai_pembangunan_pada" disabled name="dt-tanggal_selesai_pembangunan_pada">
                                                                <input type="text" class="form-control" id="dt-tanggal_selesai_pembangunan_diubah_oleh" disabled name="dt-tanggal_selesai_pembangunan_diubah_oleh">
                                                                <input type="text" class="form-control flatpickr-human-friendly" id="dt-tanggal_selesai_pembangunan_diubah_pada" disabled name="dt-tanggal_selesai_pembangunan_diubah_pada">
                                                                <input type="range" value="0" id="dt-progres_bangunan" name="dt-progres_bangunan" step="1" disabled>
                                                                <span id="dt-t_progres_bangunan"></span>
                                                            </div>
                                                        </div>

                                                        <div class="detail-summary-card mb-1">
                                                            <div class="detail-status-card-header">
                                                                <div class="detail-card-icon"><i class="fas fa-sticky-note"></i></div>
                                                                <div class="detail-status-card-title">Catatan</div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">Keterangan pembangunan</span>
                                                                    <textarea class="form-control form-control-sm mt-25" id="dt-produksi_keterangan" name="dt-produksi_keterangan" rows="2" placeholder="-" disabled></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="detail-info-row">
                                                                <div class="detail-info-col">
                                                                    <span class="detail-info-label">RAB</span>
                                                                    <div id="dt-list_rab_dokumen" class="mt-25" style="display: flex; flex-wrap: wrap;"></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="tab-pane fade" id="dt-fm-prod-dokumentasi" aria-labelledby="dt-fm-prod-dokumentasi-tab" role="tabpanel">
                                                <div class="divider divider-left mt-1">
                                                    <div class="divider-text"><i class="fas fa-tools text-primary mr-50"></i> Foto Konstruksi</div>
                                                </div>
                                                <small class="text-muted d-block mb-1">(Jika Ada, Pembesian, Pondasi)</small>
                                                <div class="form-group foto-container">
                                                    <div id="dt-list_prod_foto_konstruksi" style="display: flex; flex-wrap: wrap;"></div>
                                                </div>

                                                <div class="divider divider-left mt-1">
                                                    <div class="divider-text"><i class="fas fa-home text-primary mr-50"></i> Foto Exterior</div>
                                                </div>
                                                <small class="text-muted d-block mb-1">Depan dan Belakang(min. 1 photo), foto memiliki titik koordinat</small>
                                                <div class="form-group foto-container">
                                                    <div id="dt-list_prod_foto_exterior" style="display: flex; flex-wrap: wrap;"></div>
                                                </div>

                                                <div class="divider divider-left mt-1">
                                                    <div class="divider-text"><i class="fas fa-couch text-primary mr-50"></i> Foto Interior</div>
                                                </div>
                                                <small class="text-muted d-block mb-1">kamar, dapur, toilet, dan ruang tengah (min. 1 photo), foto memiliki titik koordinat</small>
                                                <div class="form-group foto-container">
                                                    <div id="dt-list_prod_foto_interior" style="display: flex; flex-wrap: wrap;"></div>
                                                </div>
                                            </div>

                                            <div class="tab-pane fade" id="dt-fm-prod-jalan" aria-labelledby="dt-fm-prod-jalan-tab" role="tabpanel">
                                                <div class="divider divider-left mt-1">
                                                    <div class="divider-text"><i class="fas fa-road text-primary mr-50"></i> Foto Jalan</div>
                                                </div>
                                                <div class="form-group foto-container">
                                                    <div id="dt-list_jalan_foto" style="display: flex; flex-wrap: wrap;"></div>
                                                </div>
                                                <div class="divider divider-left mt-1">
                                                    <div class="divider-text"><i class="fas fa-road text-primary mr-50"></i> Foto Jalan Update</div>
                                                </div>
                                                <small class="text-muted d-block mb-1">Setelah Akad(Paving)</small>
                                                <div class="form-group foto-container">
                                                    <div id="dt-list_jalan_foto_update" style="display: flex; flex-wrap: wrap;"></div>
                                                </div>
                                            </div>

                                            <div class="tab-pane fade" id="dt-fm-prod-listrik" aria-labelledby="dt-fm-prod-listrik-tab" role="tabpanel">
                                                <div class="divider divider-left mt-1">
                                                    <div class="divider-text"><i class="fas fa-bolt text-warning mr-50"></i> Ketersediaan Listrik</div>
                                                </div>
                                                <div class="form-group">
                                                    <label>Jenis Sumber Listrik</label>
                                                    <select id="dt-listrik_jenis" name="dt-listrik_jenis" class="form-control" disabled>
                                                        <option value="PLN">PLN</option>
                                                        <option value="Disendiakan Pengembang">Disendiakan Pengembang (Dalam Pengajuan)</option>
                                                    </select>
                                                </div>
                                                <div id="dt-listrik-pln-input-form">
                                                    <div class="form-group">
                                                        <label>No ID Pelanggan/Nomor Meteran Listrik PLN</label>
                                                        <input type="text" class="form-control" id="dt-listrik_pln" name="dt-listrik_pln" disabled>
                                                    </div>
                                                    <div class="divider divider-left mt-1">
                                                        <div class="divider-text"><i class="fas fa-lightbulb text-warning mr-50"></i> Foto Ketersediaan Lampu Menyala</div>
                                                    </div>
                                                    <div class="form-group foto-container">
                                                        <div id="dt-list_listrik_pln_foto" style="display: flex; flex-wrap: wrap;"></div>
                                                    </div>
                                                </div>
                                                <div id="listrik_disediakan" class="hidden">
                                                    <div class="form-group">
                                                        <label>No Pengajuan Listrik PLN</label>
                                                        <input type="text" class="form-control" id="dt-listrik_disediakan_no" name="dt-listrik_disediakan_no" disabled>
                                                    </div>
                                                    <div class="form-group">
                                                        <label>Tanggal Pengajuan Listrik PLN</label>
                                                        <input type="text" class="form-control flatpickr-human-friendly" id="dt-listrik_disediakan_tanggal" name="dt-listrik_disediakan_tanggal" disabled>
                                                    </div>
                                                    <div class="divider divider-left mt-1">
                                                        <div class="divider-text"><i class="fas fa-file-upload text-primary mr-50"></i> Upload Bukti Pengajuan</div>
                                                    </div>
                                                    <div class="form-group foto-container">
                                                        <div id="dt-list_listrik_disediakan_dokumen" style="display: flex; flex-wrap: wrap;"></div>
                                                    </div>
                                                    <div class="divider divider-left mt-1">
                                                        <div class="divider-text"><i class="fas fa-lightbulb text-warning mr-50"></i> Foto Ketersediaan Lampu Menyala</div>
                                                    </div>
                                                    <div class="form-group foto-container">
                                                        <div id="dt-list_listrik_disediakan_foto" style="display: flex; flex-wrap: wrap;"></div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="tab-pane fade" id="dt-fm-prod-air" aria-labelledby="dt-fm-prod-air-tab" role="tabpanel">
                                                <div class="divider divider-left mt-1">
                                                    <div class="divider-text"><i class="fas fa-tint text-info mr-50"></i> Ketersediaan Air</div>
                                                </div>
                                                <div class="form-group">
                                                    <label>Jenis Sumber Air</label>
                                                    <select id="dt-air_jenis" name="dt-air_jenis" class="form-control" disabled>
                                                        <option value="Air Tanah">Air Tanah</option>
                                                        <option value="Komunal Warga">Komunal Warga</option>
                                                        <option value="PDAM">PDAM</option>
                                                    </select>
                                                </div>
                                                <div id="dt-air_tanah-input_form">
                                                    <div class="divider divider-left mt-1">
                                                        <div class="divider-text"><i class="fas fa-water text-info mr-50"></i> Foto Air Tanah</div>
                                                    </div>
                                                    <small class="text-muted d-block mb-1">Foto ketersediaan air bersih dengan air mengalir &amp; sumber air (min. 1 foto)</small>
                                                    <div class="form-group foto-container">
                                                        <div id="dt-list_air_tanah" style="display: flex; flex-wrap: wrap;"></div>
                                                    </div>
                                                </div>
                                                <div id="dt-air_komunal-input_form" class="hidden">
                                                    <div class="divider divider-left mt-1">
                                                        <div class="divider-text"><i class="fas fa-users text-info mr-50"></i> Foto Air Komunal</div>
                                                    </div>
                                                    <small class="text-muted d-block mb-1">Foto ketersediaan air bersih dengan air mengalir &amp; sumber air komunal bersama (min. 1 foto)</small>
                                                    <div class="form-group foto-container">
                                                        <div id="dt-list_air_komunal" style="display: flex; flex-wrap: wrap;"></div>
                                                    </div>
                                                </div>
                                                <div id="dt-air_pdam-input_form" class="hidden">
                                                    <div class="form-group">
                                                        <label>No Meteran Air PDAM</label>
                                                        <input type="text" class="form-control" id="dt-air_pdam_no" name="dt-air_pdam_no" disabled>
                                                    </div>
                                                    <div class="divider divider-left mt-1">
                                                        <div class="divider-text"><i class="fas fa-faucet text-info mr-50"></i> Foto Air PDAM</div>
                                                    </div>
                                                    <small class="text-muted d-block mb-1">Foto ketersediaan air bersih dengan air mengalir &amp; meteran air PDAM (min. 1 foto)</small>
                                                    <div class="form-group foto-container">
                                                        <div id="dt-list_air_pdam" style="display: flex; flex-wrap: wrap;"></div>
                                                    </div>
                                                </div>
                                                <div class="form-group">
                                                    <label>Deskripsi Unit (informasi keunggulan unit)</label>
                                                    <input type="text" class="form-control" id="dt-air_deskripsi_unit" name="dt-air_deskripsi_unit" disabled>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane" id="dt-riwayat" aria-labelledby="dt-riwayat-tab" role="tabpanel">
                                        <div class="detail-riwayat-toolbar d-flex flex-wrap align-items-center justify-content-between mb-1">
                                            <div class="d-flex align-items-center" style="gap: .65rem;">
                                                <div class="detail-card-icon"><i class="fas fa-history"></i></div>
                                                <div>
                                                    <h6 class="mb-0 font-weight-bold detail-riwayat-heading">Riwayat perubahan</h6>
                                                    <small class="text-muted" id="dt-riwayat-total-info">Memuat riwayat...</small>
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center mt-50 mt-sm-0" style="gap: .5rem;">
                                                <select id="dt-riwayat-module-filter" class="form-control form-control-sm" style="min-width: 170px;">
                                                    <option value="">Semua modul</option>
                                                    <option value="mkdt">MKDT / Kavling</option>
                                                    <option value="produksi">Produksi</option>
                                                    <option value="pencairan_akad">Pencairan Akad</option>
                                                    <option value="dana_jaminan">Dana Jaminan</option>
                                                    <option value="cashout_subkon">Cashout Subkon</option>
                                                    <option value="catatan">Catatan Kavling</option>
                                                </select>
                                                <button type="button" class="btn btn-outline-primary btn-sm" id="dt-riwayat-refresh-btn" title="Muat Ulang">
                                                    <i class="fas fa-sync-alt"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div id="dt-riwayat-timeline" class="detail-kavling-history-wrap">
                                            <div class="text-muted text-center py-2">Memuat riwayat...</div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>
                </div>

            </div>
            <div class="modal-footer">
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal_referral_qr" tabindex="-1" role="dialog" aria-labelledby="modalReferralQrLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content referral-qr-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="modalReferralQrLabel">QR Referal</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">x</button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 text-center">
                        <div class="referral-qr-preview">
                            <div id="referral_qr_loading" class="text-muted py-3">
                                <i class="fa fa-spinner fa-spin"></i> Membuat QR
                            </div>
                            <img id="referral_qr_img" class="img-fluid" alt="QR Referal" hidden>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="divider divider-left">
                            <div class="divider-text font-weight-bold">Detail Referal</div>
                        </div>
                        <div class="detail-info-row mb-1">
                            <div class="detail-info-col">
                                <span class="detail-info-label">Proyek</span>
                                <span class="detail-info-value" id="referral_qr_project">-</span>
                            </div>
                        </div>
                        <div class="detail-info-row mb-1">
                            <div class="detail-info-col">
                                <span class="detail-info-label">Kode Referal</span>
                                <span class="detail-info-value" id="referral_qr_code">-</span>
                            </div>
                        </div>
                        <div class="detail-info-row mb-1">
                            <div class="detail-info-col">
                                <span class="detail-info-label">Nama Konsumen</span>
                                <span class="detail-info-value" id="referral_qr_consumer">-</span>
                            </div>
                        </div>
                        <div class="detail-info-row mb-1">
                            <div class="detail-info-col">
                                <span class="detail-info-label">Link Landing Page</span>
                                <a href="javascript:void(0)" class="detail-info-value text-primary referral-qr-link" id="referral_qr_target_url" target="_blank" rel="noopener">-</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" id="btn-referral-qr-copy-link" disabled>
                    <i class="fas fa-copy mr-50"></i> Salin Link
                </button>
                <a class="btn btn-primary" id="btn-referral-qr-download" href="javascript:void(0)" download disabled>
                    <i class="fas fa-download mr-50"></i> Download QR
                </a>
            </div>
        </div>
    </div>
</div>

<!-- lightbox untuk gambar embed di catatan pricelist -->
<div class="modal fade" id="modal_image_lightbox" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-transparent border-0">
            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"
                style="position:absolute; top:-2rem; right:0;">×</button>
            <img id="modal_image_lightbox_img" src="" class="img-fluid mx-auto d-block" alt="">
        </div>
    </div>
</div>

<style>
.detail-referral-code {
    color: #2057a3;
    cursor: pointer;
    text-decoration: underline;
    word-break: break-word;
}

.detail-referral-qr-btn {
    border-color: #2057a3;
    color: #2057a3;
    flex: 0 0 auto;
}

.detail-referral-qr-btn:hover,
.detail-referral-qr-btn:focus {
    background-color: #2057a3;
    border-color: #2057a3;
    color: #fff;
}

.referral-qr-modal {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
}

.referral-qr-modal .modal-body {
    background-color: #f8fafc;
}

.referral-qr-preview {
    align-items: center;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    display: flex;
    justify-content: center;
    min-height: 360px;
    padding: 1rem;
}

.referral-qr-preview img {
    max-height: 520px;
}

.referral-qr-link {
    word-break: break-all;
}
</style>

<script>
window.SIGAPPReferralQr = window.SIGAPPReferralQr || {
    current: {}
};

function setReferralQrPayload(payload) {
    var kode = payload && payload.kode_referal ? String(payload.kode_referal) : '';
    window.SIGAPPReferralQr.current = $.extend({}, payload || {}, {
        kode_referal: kode
    });
    $("#btn-detail-referral-qr").prop("disabled", kode === '' || kode === '-');
}

function copyReferralCode(el) {
    var text = el.innerText;
    if (!text || text === '-') return;
    
    // Gunakan modern API (navigator.clipboard) dengan fallback ke execCommand jika gagal
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(function() {
            showToastSuccess(el);
        }, function(err) {
            fallbackCopy(text, el);
        });
    } else {
        fallbackCopy(text, el);
    }
}

function fallbackCopy(text, el) {
    var textArea = document.createElement("textarea");
    textArea.value = text;
    // Posisikan elemen agar tidak menggeser halaman
    textArea.style.top = "0";
    textArea.style.left = "0";
    textArea.style.position = "fixed";
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    try {
        var successful = document.execCommand('copy');
        if (successful) showToastSuccess(el);
    } catch (err) {
        console.error('Fallback: Oops, unable to copy', err);
    }
    document.body.removeChild(textArea);
}

function showToastSuccess(el) {
    // Ubah title sementara atau tampilkan toast
    var originalTitle = el.getAttribute('title');
    el.setAttribute('title', 'Tersalin!');
    $(el).tooltip('dispose').tooltip('show');
    setTimeout(function() {
        el.setAttribute('title', 'Klik untuk menyalin');
        $(el).tooltip('dispose').tooltip();
    }, 1500);
}

function copyReferralQrLink() {
    var link = $("#referral_qr_target_url").attr("href");
    if (!link || link === "javascript:void(0)") return;

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(link).then(function() {
            Swal.fire({ icon: 'success', title: 'Link tersalin', timer: 1200, showConfirmButton: false });
        });
        return;
    }

    fallbackCopy(link, document.getElementById("referral_qr_target_url"));
}

function openReferralQrModal(payload) {
    payload = payload || window.SIGAPPReferralQr.current || {};
    var kode = payload.kode_referal ? String(payload.kode_referal) : '';
    if (!kode || kode === '-') {
        return Swal.fire({ icon: 'warning', title: 'Kode referal belum tersedia', showConfirmButton: false, timer: 1400 });
    }

    $("#referral_qr_img").prop("hidden", true).attr("src", "");
    $("#referral_qr_loading").removeClass("text-danger").addClass("text-muted").html('<i class="fa fa-spinner fa-spin"></i> Membuat QR').show();
    $("#referral_qr_project, #referral_qr_code, #referral_qr_consumer").text("-");
    $("#referral_qr_target_url").attr("href", "javascript:void(0)").text("-");
    $("#btn-referral-qr-copy-link").prop("disabled", true);
    $("#btn-referral-qr-download").attr("href", "javascript:void(0)").removeAttr("download").addClass("disabled").prop("disabled", true);
    $("#modal_referral_qr").modal("show");

    $.ajax({
        url: base_url + "api/referral-qr/preview",
        type: "post",
        dataType: "json",
        data: {
            [csrfName]: csrfHash,
            kode_referal: kode,
            id_mkdt: payload.id_mkdt || "",
            id_proyek: payload.id_proyek || (typeof activeProyekId === "function" ? activeProyekId() : "")
        },
        success: function(res) {
            csrfHash = res.token || csrfHash;
            var data = res.data || {};
            $("#referral_qr_img").attr("src", data.image_data_url || "").prop("hidden", false);
            $("#referral_qr_loading").hide();
            $("#referral_qr_project").text(data.nama_proyek || "-");
            $("#referral_qr_code").text(data.kode_referal || "-");
            $("#referral_qr_consumer").text(data.nama_konsumen || "-");
            $("#referral_qr_target_url").attr("href", data.target_url || "javascript:void(0)").text(data.target_url || "-");
            $("#btn-referral-qr-copy-link").prop("disabled", !data.target_url);
            $("#btn-referral-qr-download")
                .attr("href", data.download_url || "javascript:void(0)")
                .attr("download", data.filename || "qr-referal.png")
                .toggleClass("disabled", !data.download_url)
                .prop("disabled", !data.download_url);
        },
        error: function(xhr) {
            var response = xhr.responseJSON || {};
            csrfHash = response.token || csrfHash;
            $("#referral_qr_loading").removeClass("text-muted").addClass("text-danger").text(response.messages || response.message || "Gagal membuat QR referal");
        }
    });
}

$(document).on("click", "#btn-detail-referral-qr", function() {
    openReferralQrModal(window.SIGAPPReferralQr.current);
});

$(document).on("click", ".js-referral-qr", function(e) {
    e.preventDefault();
    openReferralQrModal({
        kode_referal: $(this).data("kode-referal"),
        id_mkdt: $(this).data("id-mkdt"),
        id_proyek: $(this).data("id-proyek") || (typeof activeProyekId === "function" ? activeProyekId() : "")
    });
});

$(document).on("click", "#btn-referral-qr-copy-link", copyReferralQrLink);
</script>

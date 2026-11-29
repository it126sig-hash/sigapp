<?php if (empty($GLOBALS['sigapp_hasil_akad_css_loaded'])): $GLOBALS['sigapp_hasil_akad_css_loaded'] = true; ?>
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/hasil-akad.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/hasil-akad.css') ?>">
<?php endif; ?>

<!-- ################################## Pencairan Akad ##########################################-->
<div class="modal fade text-left" id="pencairan_akad_modal" role="dialog"
    aria-labelledby="pencairan_akad_modal_label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="pencairan_akad_modal_label">
                    <span class="detail-title-icon" aria-hidden="true">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </span>
                    <span>Pencairan Akad</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body keu-pa-body">
                <div class="keu-pa-layout">
                    <aside class="keu-pa-sidebar">
                        <div class="card">
                            <div class="card-body bg-primary text-light">
                                <p class="modal-title label_alamat" id="pa-label-alamat"></p>
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-body">
                                <div class="divider divider-left">
                                    <div class="divider-text">Info Akad</div>
                                </div>
                                <h6><i class="fas fa-users"></i> Konsumen</h6>
                                <h5><strong><span id="pa-label-konsumen">-</span></strong></h5>
                                <h6><i class="fas fa-check-circle"></i> Status</h6>
                                <h5 class="mb-0"><strong><span id="pa-status-mkdt">-</span></strong></h5>
                            </div>
                        </div>
                        <div class="card mb-0">
                            <div class="card-body pa-kpi-card">
                                <div class="d-flex align-items-start justify-content-between flex-wrap mb-1" style="gap:.6rem;">
                                    <div>
                                        <div class="d-flex align-items-center mb-50" style="gap:.6rem;">
                                            <div class="pa-kpi-icon bg-light-primary text-primary"><i class="fas fa-home"></i></div>
                                            <h6 class="mb-0 font-weight-bold">Ringkasan KPR</h6>
                                        </div>
                                        <span class="text-muted d-block" style="font-size:.76rem;">Plafon KPR Disetujui</span>
                                        <h3 class="text-primary font-weight-bolder mb-0" id="pa-acc-kpr-label">Rp 0</h3>
                                    </div>
                                    <div class="pa-kpi-bank-box" id="pa-bank-box" style="display:none;">
                                        <i class="fas fa-university text-primary"></i>
                                        <div>
                                            <span class="text-muted d-block" style="font-size:.66rem;">Bank Pemberi KPR</span>
                                            <strong id="pa-bank-label">-</strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="pa-kpi-item">
                                    <div class="d-flex align-items-center" style="gap:.65rem;">
                                        <div class="flex-grow-1 min-width-0">
                                            <div class="d-flex align-items-start justify-content-between" style="gap:.5rem;">
                                                <div>
                                                    <strong class="text-success d-block">Dana Sudah Cair</strong>
                                                    <span class="text-muted" style="font-size:.7rem;">Dana yang sudah dicairkan bank</span>
                                                </div>
                                                <div class="text-right">
                                                    <strong id="pa-total-cair-label">Rp 0</strong>
                                                    <span class="badge badge-pill badge-success ml-25" id="pa-total-cair-pct">0%</span>
                                                </div>
                                            </div>
                                            <div class="pa-kpi-progress mt-50"><div class="pa-kpi-progress-bar bg-success" id="pa-total-cair-bar"></div></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="pa-kpi-item">
                                    <div class="d-flex align-items-center" style="gap:.65rem;">
                                        <div class="flex-grow-1 min-width-0">
                                            <div class="d-flex align-items-start justify-content-between" style="gap:.5rem;">
                                                <div>
                                                    <strong class="text-warning d-block">Pengajuan Pencairan</strong>
                                                    <span class="text-muted" style="font-size:.7rem;">Dana yang sedang diajukan</span>
                                                </div>
                                                <div class="text-right">
                                                    <strong id="pa-total-pengajuan-label">Rp 0</strong>
                                                    <span class="badge badge-pill badge-warning ml-25" id="pa-total-pengajuan-pct">0%</span>
                                                </div>
                                            </div>
                                            <div class="pa-kpi-progress mt-50"><div class="pa-kpi-progress-bar bg-warning" id="pa-total-pengajuan-bar"></div></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="pa-kpi-item mb-0">
                                    <div class="d-flex align-items-center" style="gap:.65rem;">
                                        <div class="flex-grow-1 min-width-0">
                                            <div class="d-flex align-items-start justify-content-between" style="gap:.5rem;">
                                                <div>
                                                    <strong class="text-danger d-block">Sisa Dana Belum Cair</strong>
                                                    <span class="text-muted" style="font-size:.7rem;">Sisa dana yang belum dicairkan</span>
                                                </div>
                                                <div class="text-right">
                                                    <strong id="pa-sisa-hasil-akad-label">Rp 0</strong>
                                                    <span class="badge badge-pill badge-danger ml-25" id="pa-sisa-hasil-akad-pct">0%</span>
                                                </div>
                                            </div>
                                            <div class="pa-kpi-progress mt-50"><div class="pa-kpi-progress-bar bg-danger" id="pa-sisa-hasil-akad-bar"></div></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="pa-kpi-footer">
                                    <div class="row no-gutters">
                                        <div class="col-6 pa-kpi-footer-col">
                                            <div class="d-flex align-items-center" style="gap:.5rem;">
                                                <div class="pa-kpi-icon pa-kpi-icon-sm bg-light-info text-info"><i class="fas fa-file-invoice"></i></div>
                                                <strong>Dana Akad Bersih</strong>
                                            </div>
                                            <span class="text-muted d-block mt-50" style="font-size:.68rem;">Dana yang dapat dicairkan setelah dikurangi retensi</span>
                                            <strong class="text-info d-block mt-50" id="pa-hasil-akad-label" style="font-size:1.05rem;">Rp 0</strong>
                                        </div>
                                        <div class="col-6 pa-kpi-footer-col pa-kpi-footer-col-border">
                                            <div class="d-flex align-items-center" style="gap:.5rem;">
                                                <div class="pa-kpi-icon pa-kpi-icon-sm bg-light-primary text-primary"><i class="fas fa-lock"></i></div>
                                                <strong>Dana Retensi</strong>
                                            </div>
                                            <span class="text-muted d-block mt-50" style="font-size:.68rem;">Dana yang ditahan oleh bank dengan kondisi tertentu</span>
                                            <strong class="text-primary d-block mt-50" id="pa-total-retensi-label" style="font-size:1.05rem;">Rp 0</strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="pa-kpi-note">
                                    <i class="fas fa-info-circle mr-25"></i> Persentase dihitung berdasarkan Plafon KPR Disetujui.
                                </div>
                            </div>
                        </div>
                    </aside>
                    <section class="keu-pa-content">
                        <div class="card">
                            <div class="card-body pb-0">
                                <div class="pa-stepper mb-1" id="pa-workflow-stepper" role="navigation" aria-label="Alur 4 Langkah Hasil Akad">
                                    <button type="button" class="pa-step is-active" data-step="1" data-tab="#pa-retensi-tab">
                                        <span class="pa-step-num">1</span>
                                        <span class="pa-step-label">1. Retensi</span>
                                    </button>
                                    <span class="pa-step-sep" aria-hidden="true"><i class="fas fa-chevron-right"></i></span>
                                    <button type="button" class="pa-step is-pending" data-step="2" data-tab="#pa-tenor-tab">
                                        <span class="pa-step-num">2</span>
                                        <span class="pa-step-label">2. Termin</span>
                                    </button>
                                    <span class="pa-step-sep" aria-hidden="true"><i class="fas fa-chevron-right"></i></span>
                                    <button type="button" class="pa-step is-pending" data-step="3" data-tab="#pa-pengajuan-pencairan-tab" data-subaction="pengajuan">
                                        <span class="pa-step-num">3</span>
                                        <span class="pa-step-label">3. Pengajuan</span>
                                    </button>
                                    <span class="pa-step-sep" aria-hidden="true"><i class="fas fa-chevron-right"></i></span>
                                    <button type="button" class="pa-step is-pending" data-step="4" data-tab="#pa-pengajuan-pencairan-tab" data-subaction="pencairan">
                                        <span class="pa-step-num">4</span>
                                        <span class="pa-step-label">4. Pencairan</span>
                                    </button>
                                </div>
                                <ul class="nav nav-tabs mb-1" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" id="pa-retensi-tab" data-toggle="tab"
                                            href="#pa-retensi-pane" role="tab">Retensi</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" id="pa-tenor-tab" data-toggle="tab"
                                            href="#pa-tenor-pane" role="tab">Dana Akad Bersih</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" id="pa-pengajuan-pencairan-tab" data-toggle="tab"
                                            href="#pa-pengajuan-pencairan-pane" role="tab">Pengajuan &amp; Pencairan</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" id="pa-history-tab" data-toggle="tab"
                                            href="#pa-history-pane" role="tab" onclick="loadPencairanAkadHistory()">History</a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div class="tab-content">
                            <div class="tab-pane show active" id="pa-retensi-pane" role="tabpanel">
                                <div class="card mb-0">
                                    <div class="card-body">
                                        <div class="divider divider-left">
                                            <div class="divider-text">Item Retensi (Dana Jaminan Bank)</div>
                                        </div>
                                        <div class="form-row align-items-end mb-1">
                                            <div class="col-md-8">
                                                <label class="mb-25">Pilih Item Retensi</label>
                                                <select class="form-control form-control-sm" id="pa-retensi-picker"></select>
                                            </div>
                                            <div class="col-md-4">
                                                <button type="button" class="btn btn-outline-primary btn-sm btn-block" onclick="addPencairanAkadRetensiRow()">
                                                    <i class="fas fa-plus"></i> Tambah
                                                </button>
                                            </div>
                                        </div>
                                        <div class="table-responsive mb-1">
                                            <table class="table table-bordered table-striped mb-0" id="pa-retensi-table">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 25%;">Item Jaminan</th>
                                                        <th style="width: 25%;">Nominal</th>
                                                        <th style="width: 25%;">Catatan</th>
                                                        <th style="width: 13%;">Status</th>
                                                        <th style="width: 12%;" class="text-center">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="pa-retensi_here"></tbody>
                                            </table>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center justify-content-between mt-1" style="gap: .5rem;">
                                            <button type="button" class="btn btn-primary" id="pa-btn-save-retensi" onclick="savePencairanAkadRetensi(); return false;">
                                                <i class="fas fa-save mr-25"></i> Simpan Retensi
                                            </button>
                                            <button type="button" class="btn btn-outline-primary" id="pa-btn-next-to-tenor">
                                                Lanjut ke Langkah 2: Atur Termin <i class="fas fa-arrow-right ml-25"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="tab-pane" id="pa-tenor-pane" role="tabpanel">
                                <div class="card mb-0">
                                    <div class="card-body">
                                        <div class="divider divider-left">
                                            <div class="divider-text">Termin Pencairan Dana Akad Bersih (Preset 100%, 30/60/10, atau Manual)</div>
                                        </div>
                                        <div class="alert alert-light-primary py-1 mb-1" id="pa-tenor-sisa-box">
                                            Sisa Dana Akad Bersih: <strong id="pa-tenor-sisa-label">Rp 0</strong>
                                        </div>
                                        <div class="alert alert-warning py-1 mb-1" id="pa-tenor-mismatch-alert" style="display: none;">
                                            <i class="fas fa-exclamation-triangle mr-25"></i>
                                            <span id="pa-tenor-mismatch-text">Total termin melebihi Dana Akad Bersih saat ini.</span>
                                        </div>
                                        <div class="table-responsive mb-1">
                                            <table class="table table-bordered table-striped mb-0" id="pa-tenor-table">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 28%;">Nominal</th>
                                                        <th style="width: 32%;">Catatan</th>
                                                        <th style="width: 22%;">Status</th>
                                                        <th style="width: 18%;" class="text-center">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="pa-tenor_here"></tbody>
                                            </table>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center justify-content-between mt-1" style="gap: .5rem;">
                                            <div class="d-flex flex-wrap align-items-center" style="gap: .4rem;">
                                                <button type="button" class="btn btn-outline-primary btn-sm" id="pa-btn-preset-100" onclick="applyPencairanAkadTenorBreakdown('100')">
                                                    <i class="fas fa-check-circle mr-25"></i> Preset 100%
                                                </button>
                                                <button type="button" class="btn btn-outline-primary btn-sm" id="pa-btn-preset-306010" onclick="applyPencairanAkadTenorBreakdown('30-60-10')">
                                                    <i class="fas fa-layer-group mr-25"></i> Preset 30 / 60 / 10
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary btn-sm" id="pa-btn-add-tenor-manual" onclick="addPencairanAkadTenorRow()">
                                                    <i class="fas fa-plus mr-25"></i> Tambah Manual
                                                </button>
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center" style="gap: .4rem;">
                                                <button type="button" class="btn btn-primary btn-sm" id="pa-btn-save-tenor" onclick="savePencairanAkadTenor(); return false;">
                                                    <i class="fas fa-save mr-25"></i> Simpan
                                                </button>
                                                <button type="button" class="btn btn-outline-primary btn-sm" id="pa-btn-next-to-pengajuan">
                                                    Lanjut ke Pengajuan <i class="fas fa-arrow-right ml-25"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="tab-pane" id="pa-pengajuan-pencairan-pane" role="tabpanel">
                                <div class="card mb-0">
                                    <div class="card-body">
                                        <div class="d-flex flex-wrap" style="gap: .5rem;">
                                            <button type="button" class="btn btn-primary btn-sm" id="pa-btn-show-pengajuan">
                                                <i class="fas fa-paper-plane"></i> Buat Pengajuan Pencairan
                                            </button>
                                            <button type="button" class="btn btn-success btn-sm" id="pa-btn-show-pencairan">
                                                <i class="fas fa-money-bill"></i> Pencairan Dana
                                            </button>
                                        </div>

                                        <div class="position-relative mt-1" id="pa-pengajuan-form-wrap" style="display: none;">
                                            <button type="button" class="btn btn-sm btn-outline-secondary pa-form-close"
                                                data-target="#pa-pengajuan-form-wrap" style="position: absolute; top: 0; right: 0;">
                                                <i class="fas fa-times"></i> Tutup
                                            </button>
                                            <div class="divider divider-left">
                                                <div class="divider-text">Buat Pengajuan ke Bank</div>
                                            </div>
                                            <form id="form-pencairan-akad-pengajuan" enctype="multipart/form-data" autocomplete="off">
                                                <input type="hidden" id="pa-pengajuan-id_plan" name="id_plan" value="">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="divider divider-left">
                                                            <div class="divider-text">Pilih Item Pencairan</div>
                                                        </div>
                                                        <div id="pa-pengajuan-item_here"></div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label>Tanggal Pengajuan</label>
                                                            <input type="date" class="form-control" name="tanggal_pengajuan" required>
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Tanggal Rencana Cair (Opsional)</label>
                                                            <input type="date" class="form-control" name="tanggal_rencana_cair">
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Lampiran Surat (PDF/Gambar, opsional)</label>
                                                            <div class="dropzone pa-dropzone dropzone-lg custom-file" id="pa-dz-lampiran">
                                                                <input type="file" class="custom-file-input dz-input" id="pa-lampiran-input"
                                                                    name="lampiran_surat" accept="application/pdf,image/*">
                                                                <div class="dz-inner">
                                                                    <div class="dz-preview" id="pa-lampiran-preview"></div>
                                                                    <div class="dz-placeholder">
                                                                        <div class="h6 mb-1">Tarik &amp; letakkan file ke sini</div>
                                                                        <div class="text-muted small">atau klik / paste (Ctrl+V) — PDF/PNG/JPG</div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Catatan Pengajuan</label>
                                                            <textarea class="form-control" name="catatan" rows="2"></textarea>
                                                        </div>
                                                        <button type="submit" class="btn btn-primary mt-1">Simpan Pengajuan</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>

                                        <div class="position-relative mt-1" id="pa-pencairan-form-wrap" style="display: none;">
                                            <button type="button" class="btn btn-sm btn-outline-secondary pa-form-close"
                                                data-target="#pa-pencairan-form-wrap" style="position: absolute; top: 0; right: 0;">
                                                <i class="fas fa-times"></i> Tutup
                                            </button>
                                            <div class="divider divider-left">
                                                <div class="divider-text">Catat Pencairan (Partial Manual per Item)</div>
                                            </div>
                                            <div class="form-group">
                                                <label>Pilih Pengajuan</label>
                                                <select class="form-control" id="pa-cair-select_pengajuan" onchange="renderPencairanAkadCairForm()"></select>
                                            </div>
                                            <form id="form-pencairan-akad-cair" autocomplete="off">
                                                <input type="hidden" id="pa-cair-id_pengajuan" name="id_pengajuan" value="">
                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <div class="form-group">
                                                            <label>Tanggal Cair</label>
                                                            <input type="date" class="form-control" name="tanggal_cair" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-8">
                                                        <div class="form-group">
                                                            <label>Catatan</label>
                                                            <textarea class="form-control" name="catatan" rows="2" placeholder="Catatan pencairan..."></textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div id="pa-cair-detail_here"></div>
                                                <button type="submit" class="btn btn-primary mt-1">Simpan Pencairan</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <div class="card mb-0">
                                    <div class="card-body">
                                        <div class="divider divider-left">
                                            <div class="divider-text">Daftar Pengajuan</div>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered mb-0" id="tbl-pencairan-akad-pengajuan">
                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Tgl Pengajuan</th>
                                                        <th>Item Diajukan</th>
                                                        <th class="text-right">Total</th>
                                                        <th class="text-right">Cair</th>
                                                        <th>Status</th>
                                                        <th>Lampiran</th>
                                                        <th>PIC</th>
                                                        <th>Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="tab-pane" id="pa-history-pane" role="tabpanel">
                                <div class="card mb-0">
                                    <div class="card-body">
                                        <div class="divider divider-left">
                                            <div class="divider-text">History Pencairan Akad</div>
                                        </div>
                                        <div class="pa-history-timeline" id="pa-history_here"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
            <div class="modal-footer">
                <button type="reset" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

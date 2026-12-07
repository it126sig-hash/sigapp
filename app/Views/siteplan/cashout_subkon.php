<?php
if (empty($GLOBALS['__sigapp_cos_modal_rendered'])):
    $GLOBALS['__sigapp_cos_modal_rendered'] = true;
    $cosCssPath = FCPATH . 'assets/css/keuangan-cashout-subkon.css';
    $cosCssVersion = is_file($cosCssPath) ? filemtime($cosCssPath) : 1;
    $cosJsPath = FCPATH . 'assets/js/siteplan/cashout_subkon.js';
    $cosJsVersion = is_file($cosJsPath) ? filemtime($cosJsPath) : 1;
?>
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/keuangan-cashout-subkon.css') ?>?v=<?= $cosCssVersion ?>">

<div class="modal fade text-left" id="modal-cashout-subkon" tabindex="-1" role="dialog"
	aria-labelledby="modal-cashout-subkon-label" aria-hidden="true">
	<div class="modal-dialog modal-dialog-scrollable modal-xl" role="document">
		<form id="fm-cashout-subkon" class="add-new-record modal-content pt-0" autocomplete="off" novalidate>
			<div class="modal-header">
				<div class="cos-sk-header-title">
					<span class="cos-sk-title-icon" aria-hidden="true">
						<i class="fas fa-file-contract"></i>
					</span>
					<div class="min-w-0">
						<h5 class="modal-title mb-0" id="modal-cashout-subkon-label">SPK Sub-Konstruksi</h5>
						<small class="cos-sk-title-sub" id="cos-modal-header-subtitle">Kelola dokumen SPK, termin pembayaran, dan riwayat status</small>
					</div>
				</div>
				<div class="cos-sk-header-right">
					<span id="cos-modal-header-status-badge" class="cos-badge cos-contract-badge--0" hidden>Berjalan</span>
					<button type="button" class="close" data-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
			</div>
			<div class="modal-body flex-grow-1 cos-sk-body">
				<div class="cos-sk-layout">
					<aside class="cos-sk-sidebar">
						<div class="card cos-sk-hero">
							<div class="card-body bg-primary text-light">
								<p class="cos-sk-hero-label mb-0">Belum ada kavling dipilih</p>
							</div>
						</div>
						<div class="card">
							<div class="card-body">
								<div class="divider divider-left mt-0">
									<div class="divider-text">Subkontraktor</div>
								</div>
								<div class="form-group">
									<label for="fm-cashout-subkon-id_subkon">Pilih Subkon</label>
									<select class="form-control select2 fm-input" id="fm-cashout-subkon-id_subkon" name="id_subkon"></select>
									<div class="cos-subkon-toolbar mt-50" id="cos-subkon-toolbar">
										<span id="cos-subkon-mode-badge" class="cos-subkon-mode-badge is-new">Input Subkon Baru</span>
										<div class="cos-subkon-toolbar-actions">
											<button type="button" class="btn btn-outline-primary cos-subkon-btn" id="btn-cos-edit-subkon" hidden>
												<i class="fas fa-pen mr-25" aria-hidden="true"></i>Edit Subkon
											</button>
											<button type="button" class="btn btn-outline-secondary cos-subkon-btn" id="btn-cos-cancel-edit-subkon" hidden>
												<i class="fas fa-times mr-25" aria-hidden="true"></i>Batal Edit
											</button>
											<button type="button" class="btn btn-outline-primary cos-subkon-btn" id="btn-cos-new-subkon">
												<i class="fas fa-plus mr-25" aria-hidden="true"></i>Tambah Subkon Baru
											</button>
										</div>
									</div>
								</div>
								<div class="form-group">
									<label for="fm-cashout-subkon-nama_subkon">Nama Subkontraktor <span class="text-danger">*</span></label>
									<input type="text" class="form-control fm-input" id="fm-cashout-subkon-nama_subkon" name="nama_subkon">
								</div>
								<div class="form-group">
									<label for="fm-cashout-subkon-hp1_subkon">Kontak <span class="text-danger">*</span></label>
									<input type="text" class="form-control fm-input" id="fm-cashout-subkon-hp1_subkon" name="hp1_subkon">
								</div>
								<div class="form-group mb-0">
									<label for="fm-cashout-subkon-alamat_subkon">Alamat <span class="text-danger">*</span></label>
									<input type="text" class="form-control fm-input" id="fm-cashout-subkon-alamat_subkon" name="alamat_subkon">
								</div>
							</div>
						</div>
						<div class="card mb-0">
							<div class="card-body">
								<div class="divider divider-left mt-0">
									<div class="divider-text">Dokumen SPK</div>
								</div>
								<input type="file" class="d-none fm-input"
									accept="application/pdf,image/jpeg,image/png,image/webp,.doc,.docx"
									name="file_surat" id="fm-cashout-subkon-file_surat">
								<div class="bpb-dropzone cos-spk-dropzone" id="dz-spk" role="button" tabindex="0"
									aria-label="Unggah dokumen SPK: tarik file ke sini atau klik untuk memilih">
									<i class="fa fa-cloud-upload-alt" aria-hidden="true"></i>
									<strong>Tarik &amp; letakkan file SPK</strong>
									<small>PDF, JPG/PNG/WEBP, DOC/DOCX &middot; maks 10 MB</small>
								</div>
								<div id="prev_file_surat" class="cos-spk-file-preview mt-50" hidden></div>
								<div class="cos-spk-file-actions mt-75" id="cos-spk-existing-file-wrap">
									<a href="#" id="fm-cashout-subkon-file_surat-here" target="_blank" rel="noopener noreferrer"
										class="btn btn-outline-primary btn-sm flex-grow-1" hidden>
										<i class="fas fa-external-link-alt mr-25" aria-hidden="true"></i>Lihat File SPK
									</a>
									<a href="#" id="fm-cashout-subkon-file_surat-download" target="_blank" rel="noopener noreferrer"
										class="btn btn-outline-secondary btn-sm" title="Unduh File SPK" hidden>
										<i class="fas fa-download" aria-hidden="true"></i>
									</a>
									<div id="cos-spk-no-file-note" class="cos-spk-no-file-note w-100">
										<i class="far fa-file-alt mr-25" aria-hidden="true"></i>Belum ada dokumen SPK tersimpan
									</div>
								</div>
							</div>
						</div>
					</aside>
					<section class="cos-sk-content">
						<input type="hidden" id="fm-cashout-subkon-id_cashout_subkon" name="id_cashout_subkon">

						<!-- Banner Status Kontrak, Chain Link, & Switcher Kontrak Historis -->
						<div id="cos-contract-banner" class="card cos-contract-banner" hidden>
							<div class="card-body">
								<div class="cos-contract-banner-top">
									<div class="cos-contract-banner-meta">
										<span id="cos-banner-status-badge" class="cos-badge cos-contract-badge--0">Berjalan</span>
										<span id="cos-banner-closed-at" class="cos-banner-closed-at" hidden></span>
									</div>
									<div id="cos-contract-chain-links" class="cos-contract-chain-links" hidden></div>
								</div>
								<div id="cos-banner-closed-reason" class="cos-banner-closed-reason" hidden></div>
								<div id="cos-contract-switcher-wrap" class="cos-contract-switcher-wrap" hidden>
									<div class="cos-contract-switcher-label">
										<i class="fas fa-history mr-25" aria-hidden="true"></i>Riwayat Kontrak SPK pada Kavling Ini:
									</div>
									<div id="cos-contract-switcher-list" class="cos-contract-switcher-list" role="tablist" aria-label="Pilih kontrak historis"></div>
								</div>
							</div>
						</div>

						<div class="card cos-sk-tabs-card">
							<div class="card-body">
								<ul class="nav nav-pills cos-sk-tabs" id="cos-modal-tabs" role="tablist">
									<li class="nav-item">
										<a class="nav-link active" id="cos-tab-link-form" data-toggle="tab" href="#form" role="tab" aria-controls="form" aria-selected="true">
											<i class="fas fa-file-alt mr-25" aria-hidden="true"></i>Form SPK
										</a>
									</li>
									<li class="nav-item">
										<a class="nav-link" id="cos-tab-link-history" data-toggle="tab" href="#fm-cashout-subkon-status" role="tab" aria-controls="fm-cashout-subkon-status" aria-selected="false">
											<i class="fas fa-history mr-25" aria-hidden="true"></i>Riwayat Perubahan Status
										</a>
									</li>
								</ul>
							</div>
						</div>

						<div class="tab-content">
							<div class="tab-pane fade show active" id="form" role="tabpanel" aria-labelledby="cos-tab-link-form">
								<div class="card">
									<div class="card-body">
										<div class="divider divider-left mt-0">
											<div class="divider-text">Detail SPK</div>
										</div>
										<div class="row">
											<div class="col-md-6 col-lg-4">
												<div class="form-group">
													<label for="fm-cashout-subkon-id_kavling">Pilih Kavling</label>
													<select class="form-control select2 fm-input" multiple="multiple"
														id="fm-cashout-subkon-id_kavling" name="id_kavling[]"></select>
												</div>
											</div>
											<div class="col-md-6 col-lg-4">
												<div class="form-group">
													<label for="fm-cashout-subkon-nomor_surat">No. SPK</label>
													<input type="text" class="form-control fm-input" id="fm-cashout-subkon-nomor_surat" name="nomor_surat">
												</div>
											</div>
											<div class="col-md-6 col-lg-4">
												<div class="form-group">
													<label for="fm-cashout-subkon-tanggal_surat">Tanggal SPK</label>
													<input type="text" class="form-control flatpickr-human-friendly fm-input"
														id="fm-cashout-subkon-tanggal_surat" name="tanggal_surat" placeholder="-">
												</div>
											</div>
											<div class="col-md-6 col-lg-4">
												<div class="form-group">
													<label for="fm-cashout-subkon-total_nominal">Total Nilai Kontrak</label>
													<input type="text" class="form-control num fm-input" id="fm-cashout-subkon-total_nominal" name="total_nominal">
												</div>
											</div>
											<div class="col-md-6 col-lg-8">
												<div class="form-group mb-0">
													<label for="fm-cashout-subkon-keterangan_cashout_subkon">Keterangan</label>
													<input type="text" class="form-control fm-input"
														id="fm-cashout-subkon-keterangan_cashout_subkon" name="keterangan_cashout_subkon"
														placeholder="Keterangan SPK">
												</div>
											</div>
										</div>
									</div>
								</div>

								<div class="card mb-0">
									<div class="card-body">
										<div class="cos-termin-toolbar">
											<div class="divider divider-left mb-0 flex-grow-1">
												<div class="divider-text">Termin Pembayaran</div>
											</div>
											<div class="cos-termin-toolbar-actions" id="cos-termin-edit-toolbar" hidden>
												<button type="button" class="btn btn-sm btn-outline-primary" id="btn-cos-preset-termin">
													<i class="fas fa-magic mr-25" aria-hidden="true"></i>Preset 6 Termin (20/20/20/20/15/5)
												</button>
												<button type="button" class="btn btn-sm btn-primary" id="btn-cos-add-termin">
													<i class="fas fa-plus mr-25" aria-hidden="true"></i>Tambah Termin
												</button>
											</div>
										</div>
										<div class="table-responsive mt-75">
											<table id="fm-cashout-subkon-termin-table" class="table table-sm compact mb-0">
												<thead>
													<tr>
														<th style="min-width: 170px;">Termin / Berita Acara</th>
														<th style="width: 96px;">(%)</th>
														<th style="min-width: 145px;">Nominal</th>
														<th style="min-width: 130px;">Jatuh Tempo</th>
														<th style="min-width: 155px;">Status &amp; Referensi</th>
														<th style="min-width: 145px;">Keterangan</th>
														<th style="min-width: 150px;" class="text-right">Aksi</th>
													</tr>
												</thead>
												<tbody id="fm-cashout-subkon-termin"></tbody>
											</table>
										</div>
										<div id="cos-termin-validation-bar" class="cos-termin-validation-bar mt-75" aria-live="polite" hidden></div>
									</div>
								</div>
							</div>

							<div class="tab-pane fade" id="fm-cashout-subkon-status" role="tabpanel" aria-labelledby="cos-tab-link-history">
								<div class="card mb-0">
									<div class="card-body">
										<div class="divider divider-left mt-0">
											<div class="divider-text">Aktivitas Terbaru</div>
										</div>
										<div class="cos-sk-timeline" id="cashout-subkon-history-timeline">
											<div class="text-center text-muted py-3">
												<i class="fas fa-spinner fa-spin mr-1"></i> Memuat riwayat...
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</section>
				</div>
			</div>
			<div class="modal-footer cos-sk-footer">
				<div id="cos-modal-lifecycle-actions" class="cos-sk-footer-left" hidden>
					<button type="button" class="btn btn-outline-warning btn-sm" id="btn-modal-replace-subkon">
						<i class="fas fa-exchange-alt mr-25" aria-hidden="true"></i>Ganti Subkon
					</button>
					<button type="button" class="btn btn-outline-danger btn-sm" id="btn-modal-close-subkon">
						<i class="fas fa-ban mr-25" aria-hidden="true"></i>Hentikan / Void Kontrak
					</button>
				</div>
				<div class="cos-sk-footer-right">
					<button type="button" class="btn btn-primary data-submit" id="fm-cashout-subkon-submit">Simpan</button>
					<button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
				</div>
			</div>
		</form>
	</div>
</div>

<?= $this->include('cashout_subkon/partials/close_replace_modal') ?>

<script src="<?= base_url('assets/js/siteplan/cashout_subkon.js') ?>?v=<?= $cosJsVersion ?>"></script>
<?php endif; ?>

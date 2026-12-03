<link rel="stylesheet" href="<?= base_url('assets/css/produksi.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/produksi.css') ?>">
<?php if (!defined('SIGAPP_SITEPLAN_CATATAN_CSS_LOADED')): define('SIGAPP_SITEPLAN_CATATAN_CSS_LOADED', true); ?>
<link rel="stylesheet" href="<?= base_url('assets/css/siteplan-catatan.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/siteplan-catatan.css') ?>">
<?php endif; ?>
<div class="modal modal-slide-in fade text-left" id="modal_fothersproduksi" tabindex="-1" role="dialog"
	aria-labelledby="modal_fothersproduksi_title" aria-hidden="true">
	<div class="modal-dialog sidebar-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<div class="d-flex align-items-center" style="gap:.6rem;">
					<span class="prod-others-title-icon"><i class="fas fa-road"></i></span>
					<h5 class="modal-title mb-0" id="modal_fothersproduksi_title">Progress Jalan Produksi</h5>
				</div>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<form id="fm-fotherproduksi" enctype="multipart/form-data" class="add-new-record prod-others-form">
				<div class="modal-body">
					<input type="hidden" class="form-control id_kavling" name="id_kavling" value="" />
					<input type="hidden" class="form-control" id="fother_points" name="points" value="" />
					<input type="hidden" class="form-control" id="fother_id_produksi" name="id_produksi" value="" />
					<input type="hidden" id="f_progres_jalan" name="f_progres_jalan" value="0" />

					<!-- Ringkasan & Pemilih Jalan Planning (Mode Jalan) -->
					<div class="card mb-1 produksi-jalan-only" id="prod-jalan-picker-wrap">
						<div class="card-body">
							<div class="divider divider-left mt-0">
								<div class="divider-text">Jalan Planning</div>
							</div>
							<div class="form-group mb-1">
								<label for="prod-jalan-select">Pilih Jalan dari Planning</label>
								<select id="prod-jalan-select" class="form-control"></select>
							</div>
							<div id="prod-jalan-picker-empty" class="alert alert-info mb-0 d-none" role="alert">
								Pilih jalan Planning pada daftar di atas untuk melihat atau mengisi progres segmen A &rarr; B.
							</div>
							<div id="prod-jalan-summary-box">
								<p class="modal-title label_alamat mb-75" id="label_fothersproduksi"></p>
								<div class="prod-jalan-summary-grid">
									<div class="info-row mb-0">
										<div class="info-label">Luas Siteplan</div>
										<div class="info-value t_luas_planning">-</div>
									</div>
									<div class="info-row mb-0">
										<div class="info-label">Luas Sertifikat</div>
										<div class="info-value t_luas_legal">-</div>
									</div>
									<div class="info-row mb-0">
										<div class="info-label">Progres Total</div>
										<div class="info-value">
											<span class="badge prod-jalan-total-badge" id="prod-jalan-total-progres">0%</span>
										</div>
									</div>
									<div class="info-row mb-0">
										<div class="info-label">Arah Jalan Planning</div>
										<div class="info-value">
											<span class="prod-jalan-arah-badge is-fallback" id="prod-jalan-arah-status">Default sumbu</span>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>

					<!-- Ringkasan Fasilitas Non-Jalan (fasos/rth/fasum) -->
					<div class="card mb-1 produksi-nonjalan-only d-none" id="prod-nonjalan-summary-wrap">
						<div class="card-body">
							<p class="modal-title label_alamat mb-75" id="label_fothernonjalan_produksi"></p>
							<div class="row">
								<div class="col-md-6 mb-50 mb-md-0">
									<div class="info-row mb-0">
										<div class="info-label">Luas di Siteplan</div>
										<div class="info-value t_luas_planning">-</div>
									</div>
								</div>
								<div class="col-md-6">
									<div class="info-row mb-0">
										<div class="info-label">Luas di Sertifikat</div>
										<div class="info-value t_luas_legal">-</div>
									</div>
								</div>
							</div>
						</div>
					</div>

					<ul class="nav nav-tabs" role="tablist">
						<li class="nav-item">
							<a class="nav-link active" id="prod-jalan-progress-tab" data-toggle="tab"
								href="#prod-jalan-progress" role="tab" aria-selected="true">
								<i class="fas fa-tasks mr-50"></i>Progres
							</a>
						</li>
						<li class="nav-item produksi-jalan-only">
							<a class="nav-link" id="prod-jalan-history-tab" data-toggle="tab" href="#prod-jalan-history"
								role="tab" aria-selected="false">
								<i class="fas fa-history mr-50"></i>History
							</a>
						</li>
					</ul>

					<div class="tab-content">
						<div class="tab-pane active" id="prod-jalan-progress" aria-labelledby="prod-jalan-progress-tab" role="tabpanel">
							<!-- Daftar Segmen Jalan -->
							<div class="produksi-jalan-only" id="prod-jalan-segments-card">
								<div class="d-flex flex-wrap align-items-center justify-content-between mb-75" style="gap:.5rem;">
									<div class="divider divider-left flex-grow-1 mb-0 mt-0">
										<div class="divider-text">Daftar Segmen Jalan</div>
									</div>
									<button type="button" id="btn-prod-new-segment" class="btn btn-sm btn-outline-primary">
										<i class="fas fa-plus mr-25"></i>+ Segmen Baru
									</button>
								</div>
								<div id="prod-jalan-segment-list" class="mb-1"></div>
							</div>

							<!-- Form Segmen Titik A -> Titik B -->
							<div class="produksi-jalan-only" id="prod-jalan-segment-form-wrap">
								<div class="divider divider-left">
									<div class="divider-text" id="prod-seg-form-title">Tambah Segmen Baru (Titik A &rarr; Titik B)</div>
								</div>
								<input type="hidden" id="prod_seg_id" name="id_segmen" value="" />

								<div class="row">
									<div class="col-md-7">
										<div class="form-group">
											<label for="prod_seg_nama">Nama Segmen <span class="text-muted font-weight-normal">(Opsional)</span></label>
											<input type="text" class="form-control" id="prod_seg_nama" name="nama_segmen"
												maxlength="120" placeholder="Contoh: Segmen Awal Gerbang (otomatis jika kosong)" />
										</div>
									</div>
									<div class="col-md-5">
										<div class="form-group">
											<label for="slf_jenis">Jenis Pekerjaan</label>
											<select id="slf_jenis" name="jenis_pekerjaan" class="form-control">
												<option value="Basecourse">Basecourse</option>
												<option value="Paving">Paving</option>
											</select>
										</div>
									</div>
								</div>

								<div class="form-group prod-seg-slider-box">
									<div class="d-flex flex-wrap justify-content-between align-items-center mb-25" style="gap:.4rem;">
										<label class="mb-0">Rentang Segmen (Titik A &rarr; Titik B)</label>
										<button type="button" id="btn-prod-pick-canvas" class="btn btn-sm btn-outline-primary">
											<i class="fas fa-crosshairs mr-25"></i>Pilih di Kanvas
										</button>
									</div>
									<div class="d-flex flex-wrap justify-content-between align-items-center mb-50" style="gap:.35rem;">
										<small id="prod-seg-pick-hint" class="text-muted">Klik Titik A lalu Titik B pada jalan di kanvas atau geser slider</small>
										<small class="text-muted">Arah Planning (0% &rarr; 100%)</small>
									</div>

									<!-- Track Indikator Terpakai -->
									<div class="prod-seg-occupied-wrap mb-75">
										<div class="d-flex justify-content-between prod-seg-scale-label mb-25">
											<span>Segmen Terpakai</span>
											<span id="prod-seg-active-range-label">Belum dipilih</span>
										</div>
										<div id="prod-seg-occupied-track" class="prod-seg-occupied-track" aria-label="Indikator segmen terpakai"></div>
									</div>

									<!-- Dual-Handle noUiSlider -->
									<div class="px-50 pt-50 pb-75">
										<div id="prod-seg-range-slider" class="prod-seg-nouislider is-unselected"></div>
									</div>
									<div class="d-flex justify-content-between prod-seg-scale-ticks mb-75">
										<span>0% (Titik Awal)</span>
										<span>50%</span>
										<span>100% (Titik Akhir)</span>
									</div>

									<div class="row">
										<div class="col-6">
											<label for="prod_seg_titik_awal">Titik Awal A (%)</label>
											<div class="input-group input-group-sm">
												<input type="number" class="form-control" id="prod_seg_titik_awal" name="titik_awal"
													min="0" max="99" step="1" value="" placeholder="0-99" />
												<div class="input-group-append"><span class="input-group-text">%</span></div>
											</div>
										</div>
										<div class="col-6">
											<label for="prod_seg_titik_akhir">Titik Akhir B (%)</label>
											<div class="input-group input-group-sm">
												<input type="number" class="form-control" id="prod_seg_titik_akhir" name="titik_akhir"
													min="1" max="100" step="1" value="" placeholder="1-100" />
												<div class="input-group-append"><span class="input-group-text">%</span></div>
											</div>
										</div>
									</div>

									<div id="prod-seg-overlap-alert" class="alert alert-danger mt-75 mb-0 d-none" role="alert"></div>
								</div>

								<div class="form-group">
									<label for="prod_seg_progres">Progres Segmen</label>
									<div class="prod-seg-progress-box">
										<input type="range" class="form-control-range" min="0" max="100" step="1"
											id="prod_seg_progres" name="progres" value="0" />
										<span class="prod-seg-progress-value"><span class="r_seg_progres">0</span>%</span>
									</div>
								</div>
							</div>

							<div class="form-group">
								<label for="f_produksi_luas">Luas Dilapangan</label>
								<input type="text" class="form-control" id="f_produksi_luas" name="f_produksi_luas"
									placeholder="Luas jalan / area dilapangan" />
							</div>

							<div class="form-group">
								<label for="f_produksi_keterangan">Keterangan</label>
								<textarea class="form-control" id="f_produksi_keterangan" name="f_produksi_keterangan" rows="3"
									placeholder="Keterangan progres / kondisi lapangan"></textarea>
							</div>

							<button id="pindah_lokasi_btn_produksi" onclick="pindah_others_produksi()" type="button"
								class="btn btn-outline-primary btn-block waves-effect mb-1 produksi-nonjalan-only d-none">
								<i class="fas fa-map-marker-alt mr-50"></i>Pindah Lokasi
							</button>

							<div class="form-group mb-0 produksi-jalan-only">
								<label for="produksi_jalan_foto">Foto Kondisi Jalan Saat Ini</label>
								<div id="prod-jalan-dropzone" class="bpb-dropzone prod-jalan-dropzone" tabindex="0">
									<i class="fas fa-cloud-upload-alt mr-50"></i>
									<span id="label_produksi_jalan_foto">Klik atau seret foto ke sini (bisa lebih dari 1 foto)</span>
									<input type="file" class="prod-jalan-file-input" accept="image/*" multiple
										name="produksi_jalan_foto[]" id="produksi_jalan_foto" />
								</div>
								<div id="list_produksi_jalan_foto" class="mt-1"></div>
							</div>
						</div>
						<div class="tab-pane produksi-jalan-only" id="prod-jalan-history" aria-labelledby="prod-jalan-history-tab" role="tabpanel">
							<div class="d-flex flex-wrap align-items-center justify-content-between mb-75" style="gap:.5rem;">
								<div class="divider divider-left flex-grow-1 mb-0 mt-0">
									<div class="divider-text">Riwayat Progres Jalan</div>
								</div>
								<div style="min-width:210px;">
									<select id="prod-jalan-history-filter" class="form-control form-control-sm">
										<option value="">Semua Segmen</option>
									</select>
								</div>
							</div>
							<div id="produksi_jalan_history" class="pt-50"></div>
						</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" id="btn-prod-cancel-edit-segment" class="btn btn-outline-secondary mr-auto d-none">
						Batal Edit Segmen
					</button>
					<button type="button" id="save_fotherproduksi-btn" class="btn btn-primary data-submit mr-1"
						onclick="save_fotherproduksi()">Simpan</button>
					<button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
				</div>
			</form>
		</div>
	</div>
</div>
<div class="modal fade text-left" id="modal_divisi7" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-dialog-scrollable modal-xl">
		<div class="modal-content pt-0">
			<div class="modal-header">
				<h5 class="modal-title" id="exampleModalLabel"><i class="fas fa-hard-hat mr-50"></i>Produksi</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<form id="fm-produksi" enctype="multipart/form-data" class="add-new-record">

					<div class="produksi-modal-summary">
						<div>
							<p class="produksi-modal-title label_alamat" id="label_alamat7"></p>
						</div>
						<div class="produksi-modal-actions">
							<button id="produksi-edit-focus-btn" type="button"
								class="btn btn-outline-primary btn-block waves-effect"
								onclick="focusProduksiProgressForm()">
								<i class="fas fa-edit mr-50"></i>Ubah Data Produksi
							</button>
							<button id="download_gambar_kerja" type="button"
								class="btn btn-primary btn-block waves-effect">
								<i class="fas fa-download mr-50"></i>Unduh Gambar Kerja
							</button>
							<button id="btn-prod-open-catatan-batch" type="button"
								class="btn btn-outline-primary btn-block waves-effect">
								<i class="far fa-sticky-note mr-50"></i>Catatan Multi-Kavling
							</button>
							<a id="produksi-mobile-link" class="btn btn-outline-primary btn-block waves-effect mt-50"
								href="<?= base_url('siteplan/produksi-mobile') ?>">
								<i class="fas fa-mobile-alt mr-50"></i>Mode Mobile
							</a>
						</div>
					</div>

					<input type="hidden" class="form-control id_kavling" name="id_kavling" value="" />
					<input type="hidden" class="form-control" id="id_produksi" name="id_produksi" value="" />
					<ul class="nav nav-tabs" role="tablist">
						<li class="nav-item">
							<a class="nav-link active" id="fm-prod-progress-tab" data-toggle="tab"
								href="#fm-prod-progress" role="tab" aria-selected="true"><i class="fas fa-chart-line mr-50"></i>Progres</a>
						</li>
						<li class="nav-item">
							<a class="nav-link" id="fm-prod-dokumentasi-tab" data-toggle="tab"
								href="#fm-prod-dokumentasi" role="tab" aria-selected="true"><i class="fas fa-home mr-50"></i>Dokumentasi Bangunan</a>
						</li>
						<!-- <li class="nav-item">
							<a class="nav-link" id="fm-prod-slf-tab" data-toggle="tab" href="#fm-prod-slf" role="tab" aria-selected="true">SLF</a>
						</li> -->
						<li class="nav-item">
							<a class="nav-link" id="fm-prod-jalan-tab" data-toggle="tab" href="#fm-prod-jalan"
								role="tab" aria-selected="true"><i class="fas fa-road mr-50"></i>Jalan</a>
						</li>
						<li class="nav-item">
							<a class="nav-link" id="fm-prod-listrik-tab" data-toggle="tab" href="#fm-prod-listrik"
								role="tab" aria-selected="true"><i class="fas fa-bolt mr-50"></i>Listrik</a>
						</li>
						<li class="nav-item">
							<a class="nav-link" id="fm-prod-air-tab" data-toggle="tab" href="#fm-prod-air" role="tab"
								aria-selected="true"><i class="fas fa-tint mr-50"></i>Air</a>
						</li>
						<li class="nav-item">
							<a class="nav-link" id="fm-prod-history-tab" data-toggle="tab" href="#fm-prod-history"
								role="tab" aria-selected="false"><i class="fas fa-history mr-50"></i>Riwayat</a>
						</li>
					</ul>
					<div class="tab-content">
						<div class="tab-pane active" id="fm-prod-progress" aria-labelledby="fm-prod-progress-tab"
							role="tabpanel">
							<div id="produksi-progress-edit-area" class="produksi-progress-grid">
								<div class="produksi-compact-card">
									<div class="divider divider-left">
										<div class="divider-text"><i class="fas fa-hammer mr-50"></i>Progress Fisik</div>
									</div>
									<div class="produksi-checklist-grid">
									<div class="form-group">
										<div class="custom-control custom-switch custom-control-inline">
											<input type="checkbox" value="1" class="custom-control-input cbp" id="st_0"
												name="st_0" />
											<label class="custom-control-label" for="st_0">sd Sloof</label>
										</div>
									</div>
									<div class="form-group">
										<div class="custom-control custom-switch custom-control-inline">
											<input type="checkbox" value="1" class="custom-control-input cbp" id="st_25"
												name="st_25" />
											<label class="custom-control-label" for="st_25">Dinding sd Ringbalok</label>
										</div>
									</div>
									<div class="form-group">
										<div class="custom-control custom-switch custom-control-inline">
											<input type="checkbox" value="1" class="custom-control-input cbp" id="st_50"
												name="st_50" />
											<label class="custom-control-label" for="st_50">Dinding Full, Atap, PLester
												dan Aci</label>
										</div>
									</div>
									<div class="form-group">
										<div class="custom-control custom-switch custom-control-inline">
											<input type="checkbox" value="1" class="custom-control-input cbp" id="st_75"
												name="st_75" />
											<label class="custom-control-label" for="st_75">Plafon, Keramik, Dapur,
												Kamar Mandi dan Cat</label>
										</div>
									</div>
									<div class="form-group">
										<div class="custom-control custom-switch custom-control-inline">
											<input type="checkbox" value="1" class="custom-control-input cbp"
												id="st_100" name="st_100" />
											<label class="custom-control-label" for="st_100">Kusen, Pintu, Jendela,
												Kaca, Halaman dan Finishing</label>
										</div>
									</div>
									<div class="form-group">
										<div class="custom-control custom-switch custom-control-inline">
											<input type="checkbox" value="1" class="custom-control-input cbp"
												id="st_saluran" name="st_saluran" />
											<label class="custom-control-label" for="st_saluran">Saluran Jalan</label>
										</div>
									</div>
									<div class="form-group">
										<div class="custom-control custom-switch custom-control-inline">
											<input type="checkbox" value="1" class="custom-control-input cbp"
												id="st_jalan" name="st_jalan" />
											<label class="custom-control-label" for="st_jalan">Listrik</label>
										</div>
									</div>
									<div class="form-group">
										<div class="custom-control custom-switch custom-control-inline">
											<input type="checkbox" value="1" class="custom-control-input cbp"
												id="st_air" name="st_air" />
											<label class="custom-control-label" for="st_air">Air</label>
										</div>
									</div>
									<!-- <div class="af"> -->
									<div class="">
										<div class="form-group">
											<div class="custom-control custom-switch custom-control-inline">
												<input type="checkbox" value="1" class="custom-control-input cbp"
													id="slo" name="slo" />
												<label class="custom-control-label" for="slo">SLO / NIDI</label>
											</div>
										</div>
										<!-- <div class="form-group">
											<div class="custom-control custom-switch custom-control-inline">
												<input type="checkbox" value="1" class="custom-control-input cbp"
													id="bp" name="bp" />
												<label class="custom-control-label" for="bp">BP</label>
											</div>
										</div> -->

									</div>
									</div>

								</div>
								<div class="produksi-compact-card">
									<div class="divider divider-left">
										<div class="divider-text"><i class="fas fa-layer-group mr-50"></i>LPA</div>
									</div>
									<div class="form-group">
										<div class="custom-control custom-switch custom-control-inline">
											<input type="checkbox" value="1" class="custom-control-input cbp" id="lpa"
												name="lpa" />
											<label class="custom-control-label" for="lpa">LPA</label>
										</div>
									</div>
									<div class="form-group">
										<label>Tanggal LPA</label>
										<input type="text" class="form-control flatpickr-human-friendly"
											id="lpa_tanggal" name="lpa_tanggal">
									</div>
									<div class="divider divider-left">
										<div class="divider-text"><i class="fas fa-faucet mr-50"></i>Sumur Bor</div>
									</div>
									<div class="form-group">
										<div class="custom-control custom-switch custom-control-inline">
											<input type="checkbox" value="1" class="custom-control-input cbp" id="sumurbor"
												name="sumurbor" />
											<label class="custom-control-label" for="sumurbor">Sumur Bor</label>
										</div>
									</div>
									<div class="form-group">
										<label>Tanggal Pemasangan Sumur Bor</label>
										<input type="text" class="form-control flatpickr-human-friendly"
											id="sumurbor_tanggal" name="sumurbor_tanggal">
									</div>
									<div class="form-group">
										<label for="sumurbor_keterangan">Keterangan Sumur Bor</label>
										<textarea class="form-control" id="sumurbor_keterangan"
											name="sumurbor_keterangan" rows="3" placeholder="Keterangan"></textarea>

										<small id="last_update-sumurbor" class="text-muted"></small>
									</div>
								</div>

								<div class="produksi-compact-card">
									<div class="divider divider-left">
										<div class="divider-text"><i class="fas fa-clipboard-list mr-50"></i>Catatan Progres</div>
									</div>
									<div class="form-group">
										<label for="progres_bangunan">Progres Bangunan</label>
										<div class="produksi-range-box">
											<input type="range" class="form-control-range" value="0" id="progres_bangunan"
												name="progres_bangunan" step="1">
											<span class="produksi-range-value"><span id="t_progres_bangunan"></span>%</span>
										</div>
									</div>
									<input type="hidden" id="produksi_keterangan" name="produksi_keterangan" value="">
									<div class="prod-catatan-latest-box is-empty" id="prod-latest-note-box">
										Belum ada catatan produksi.
									</div>
									<div class="form-group mb-75">
										<label for="prod-catatan-baru">Tambah Catatan Baru</label>
										<textarea class="form-control" id="prod-catatan-baru" rows="3"
											placeholder="Tulis catatan baru (append-only, tidak menimpa riwayat lama)..."></textarea>
										<div class="prod-catatan-append-row">
											<small class="text-muted">Atau klik Simpan di bawah untuk update progres sekaligus.</small>
											<button type="button" class="btn btn-outline-primary btn-sm" id="btn-prod-append-catatan">
												<i class="fas fa-plus mr-25"></i>Tambah Catatan
											</button>
										</div>
									</div>
									<div class="divider divider-left mt-50 mb-50">
										<div class="divider-text">
											<i class="fas fa-comments mr-50"></i>Riwayat Catatan Produksi
											<span class="badge badge-light-primary ml-25" id="prod-catatan-history-total">0</span>
										</div>
									</div>
									<div id="prod-catatan-history-list" class="prod-catatan-history-list">
										<div class="text-muted small">Memuat riwayat catatan...</div>
									</div>
									<div id="prod-catatan-history-pagination" class="prod-catatan-pagination" hidden>
										<span class="small text-muted" id="prod-catatan-history-page-info"></span>
										<div class="btn-group btn-group-sm" role="group">
											<button type="button" class="btn btn-outline-secondary" id="prod-catatan-history-prev">Sebelumnya</button>
											<button type="button" class="btn btn-outline-secondary" id="prod-catatan-history-next">Berikutnya</button>
										</div>
									</div>

								</div>
								<div class="produksi-compact-card">
									<div class="divider divider-left">
										<div class="divider-text"><i class="fas fa-calendar-alt mr-50"></i>Tanggal Pembangunan Rumah</div>
									</div>

										<div class="form-group">
											<label>Tanggal Pembangunan</label>
											<input type="text" class="form-control tanggal_pembangunan flatpickr-human-friendly tgl_bangun"
												id="tanggal_pembangunan" name="tanggal_pembangunan">
											<input type="text" class="hidden" id="tanggal_pembangunan_old"
												name="tanggal_pembangunan_old">
										</div>
										<span class="text-muted produksi-date-meta" id="lu-tanggal_pembangunan"></span>

										<div class="form-group">
											<label>Tanggal Rencana Selesai Pembangunan</label>
											<input type="text" class="form-control tanggal_rencana_selesai_pembangunan flatpickr-human-friendly tgl_bangun"
												id="tanggal_rencana_selesai_pembangunan"
												name="tanggal_rencana_selesai_pembangunan">
											<input type="text" class="hidden" id="tanggal_rencana_selesai_pembangunan_old"
												name="tanggal_rencana_selesai_pembangunan_old">
										</div>
										<span class="text-muted produksi-date-meta" id="lu-tanggal_rencana_selesai_pembangunan"></span>


										<div class="form-group">
											<label>Tanggal Selesai Pembangunan</label>
											<input type="text" class="form-control flatpickr-human-friendly "
												id="tanggal_selesai_pembangunan" name="tanggal_selesai_pembangunan">
											<input type="text" class="hidden" id="tanggal_selesai_pembangunan_old"
												name="tanggal_selesai_pembangunan_old">
										</div>
										<span class="text-muted produksi-date-meta" id="lu-tanggal_selesai_pembangunan"></span>


										<div class="hidden">
											<div class="form-group">
												<label>Diinput oleh</label>
												<input type="text" class="form-control" id="tanggal_pembangunan_oleh" disabled
													name="tanggal_pembangunan_oleh">
											</div>
											<div class="form-group">
												<label>Diinput Pada</label>
												<input type="text" class="form-control flatpickr-human-friendly"
													id="tanggal_pembangunan_pada" disabled name="tanggal_pembangunan_pada">
											</div>
											<div class="form-group">
												<label>Diubah oleh</label>
												<input type="text" class="form-control" id="tanggal_pembangunan_diubah_oleh"
													disabled name="tanggal_pembangunan_diubah_oleh">
											</div>
											<div class="form-group">
												<label>Diubah Pada</label>
												<input type="text" class="form-control flatpickr-human-friendly"
													id="tanggal_pembangunan_diubah_pada" disabled
													name="tanggal_pembangunan_diubah_pada">
											</div>
											<div class="form-group">
												<label>Diinput oleh</label>
												<input type="text" class="form-control" id="tanggal_selesai_pembangunan_oleh"
													disabled name="tanggal_selesai_pembangunan_oleh">
											</div>
											<div class="form-group">
												<label>Diinput Pada</label>
												<input type="text" class="form-control flatpickr-human-friendly"
													id="tanggal_selesai_pembangunan_pada" disabled
													name="tanggal_selesai_pembangunan_pada">
											</div>
											<div class="form-group">
												<label>Diubah oleh</label>
												<input type="text" class="form-control"
													id="tanggal_selesai_pembangunan_diubah_oleh" disabled
													name="tanggal_selesai_pembangunan_diubah_oleh">
											</div>
											<div class="form-group">
												<label>Diubah Pada</label>
												<input type="text" class="form-control flatpickr-human-friendly"
													id="tanggal_selesai_pembangunan_diubah_pada" disabled
													name="tanggal_selesai_pembangunan_diubah_pada">
											</div>
										</div>
								</div>
							</div>



							<div class="form-group hidden" style="min-height:100px; height: auto;">
								<label>RAB</label>
								<div class="custom-file">
									<input type="file" class="custom-file-input" accept=".xls,.xlsx,.pdf"
										name="rab_dokumen[]" id="rab_dokumen"
										onchange="displayUploadedFiles(this, 'list_rab_dokumen')" />
									<label class="custom-file-label" id="label_rab_dokumen" for="rab_dokumen">Upload
										dokuemn RAB</label>
								</div>
								<div id="list_rab_dokumen" style="display: flex; flex-wrap: wrap;"></div>
							</div>
						</div>
						<div class="tab-pane" id="fm-prod-dokumentasi" aria-labelledby="fm-prod-dokumentasi-tab"
							role="tabpanel">
							<div class="form-group foto-container">
								<label class="foto-container-title" for="prod_foto_konstruksi">
									<span class="title-main">
										<i class="fas fa-tools title-icon mr-50"></i>Foto Konstruksi
									</span>
									<span class="title-subtitle">(Pembesian, Pondasi Sloof & Kolom Ringbalok, Pekerjaan Dinding, Pekerjaan Atap & Plafon)</span>
								</label>
								<div class="produksi-upload-action">
									<div>
										<strong class="d-block">Dokumentasi konstruksi</strong>
										<small class="text-muted">Tambah foto, pilih kategori pekerjaan, dan sistem akan menyimpan koordinat jika tersedia.</small>
									</div>
									<div class="produksi-upload-buttons">
										<button type="button" class="btn btn-primary btn-sm" onclick="triggerProduksiUpload('prod_foto_konstruksi')">
											<i class="fas fa-images mr-50"></i>Pilih Foto
										</button>
										<button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerProduksiUpload('prod_foto_konstruksi_camera')">
											<i class="fas fa-camera mr-50"></i>Ambil Kamera
										</button>
									</div>
									<div class="custom-file produksi-upload-hidden-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											name="prod_foto_konstruksi[]" id="prod_foto_konstruksi" multiple
											onchange="displayUploadedFiles(this, 'list_prod_foto_konstruksi')" />
										<label class="custom-file-label" id="label_prod_foto_konstruksi"
											for="prod_foto_konstruksi">Bisa Lebih dari 1 foto</label>
									</div>
									<div class="custom-file produksi-upload-hidden-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											id="prod_foto_konstruksi_camera" capture="environment"
											data-produksi-upload-target="prod_foto_konstruksi"
											onchange="displayUploadedFiles(this, 'list_prod_foto_konstruksi')" />
										<label class="custom-file-label" id="label_prod_foto_konstruksi_camera"
											for="prod_foto_konstruksi_camera">Ambil foto dari kamera</label>
									</div>
								</div>
								<div id="list_prod_foto_konstruksi" style="display: flex; flex-wrap: wrap;"></div>
							</div>
							<hr>
							<div class="form-group foto-container">
								<label class="foto-container-title" for="prod_foto_exterior">
									<span class="title-main">
										<i class="fas fa-home title-icon mr-50"></i>Foto Exterior
									</span>
									<span class="title-subtitle">(Depan dan Belakang, foto memiliki titik koordinat)</span>
								</label>
								<div class="custom-file">
									<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
										name="prod_foto_exterior[]" id="prod_foto_exterior" multiple
										onchange="displayUploadedFiles(this, 'list_prod_foto_exterior')" />
									<label class="custom-file-label" id="label_prod_foto_exterior"
										for="prod_foto_exterior">Bisa Lebih dari 1 foto</label>
								</div>
								<div class="produksi-camera-action">
									<button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerProduksiUpload('prod_foto_exterior_camera')">
										<i class="fas fa-camera mr-50"></i>Ambil Kamera
									</button>
								</div>
								<div class="custom-file produksi-upload-hidden-file">
									<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
										id="prod_foto_exterior_camera" capture="environment"
										data-produksi-upload-target="prod_foto_exterior"
										onchange="displayUploadedFiles(this, 'list_prod_foto_exterior')" />
									<label class="custom-file-label" for="prod_foto_exterior_camera">Ambil foto dari kamera</label>
								</div>
								<div id="list_prod_foto_exterior" style="display: flex; flex-wrap: wrap;"></div>
							</div>
							<hr>
							<div class="form-group foto-container">
								<label class="foto-container-title" for="prod_foto_interior">
									<span class="title-main">
										<i class="fas fa-couch title-icon mr-50"></i>Foto Interior
									</span>
									<span class="title-subtitle">(Kamar, dapur, toilet, ruang tengah, finishing cat kusen & pintu. Foto memiliki titik koordinat)</span>
								</label>
								<div class="custom-file">
									<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
										name="prod_foto_interior[]" id="prod_foto_interior" multiple
										onchange="displayUploadedFiles(this, 'list_prod_foto_interior')" />
									<label class="custom-file-label" id="label_prod_foto_interior"
										for="prod_foto_interior">Bisa Lebih dari 1 foto</label>

								</div>
								<div class="produksi-camera-action">
									<button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerProduksiUpload('prod_foto_interior_camera')">
										<i class="fas fa-camera mr-50"></i>Ambil Kamera
									</button>
								</div>
								<div class="custom-file produksi-upload-hidden-file">
									<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
										id="prod_foto_interior_camera" capture="environment"
										data-produksi-upload-target="prod_foto_interior"
										onchange="displayUploadedFiles(this, 'list_prod_foto_interior')" />
									<label class="custom-file-label" for="prod_foto_interior_camera">Ambil foto dari kamera</label>
								</div>
								<div id="list_prod_foto_interior" style="display: flex; flex-wrap: wrap;"></div>
							</div>

						</div>
						<!-- <div class="tab-pane" id="fm-prod-slf" aria-labelledby="fm-prod-slf-tab" role="tabpanel">
							<div class="divider divider-left">
								<div class="divider-text">Surat Pernyataan Laik Fungsi/Sertifikat Laik Fungsi (SLF)</div>
							</div>
							<div class="form-group">
								<label>Jenis Dokumen</label>
								<select id="slf_jenis" name="slf_jenis" class="form-control">
									<option value="SLF">SLF</option>
									<option value="Surat Pernyataan">Surat Pernyataan</option>
								</select>
							</div>
							<div id="slf-input-form">
								<div class="form-group">
									<label>No Surat Pernyataan Laik Fungsi/Sertifikat Laik Fungsi (sesuai dokumen)</label>
									<input type="text" class="form-control" id="slf_no" name="slf_no">
								</div>
								<div class="form-group">
									<label>Tanggal Surat Pernyataan Laik Fungsi/Sertifikat Laik Fungsi (sesuai dokumen)</label>
									<input type="text" class="form-control flatpickr-human-friendly" id="slf_tanggal" name="slf_tanggal">
								</div>
								<div class="form-group foto-container">
									<label for="label_slf_dokumen">Dokumen Surat Pernyataan Laik Fungsi/Sertifikat Laik Fungsi</label>
									<div class="custom-file">
										<input type="file" class="custom-file-input" accept="application/pdf" name="slf_dokumen[]" id="slf_dokumen" onchange="displayUploadedFiles(this, 'list_slf_dokumen')" />
										<label class="custom-file-label" id="label_slf_dokumen" for="slf_dokumen"></label>
									</div>
									<div id="list_slf_dokumen"></div>
								</div>
							</div>
							<div id="surat_pernyataan-input-form" class="hidden">
								<div class="form-group">
									<label>No Surat Pernyataan Laik Fungsi(sesuai dokumen)</label>
									<input type="text" class="form-control" id="surat_pernyataan_no" name="surat_pernyataan_no">
								</div>
								<div class="form-group">
									<label>NPWP Penertbit Surat Pernyataan Laik Fungsi (sesuai dokumen)</label>
									<input type="text" class="form-control" id="surat_pernyataan_npwp" name="surat_pernyataan_npwp">
								</div>
								<div class="form-group">
									<label>Nama Penertbit Surat Pernyataan Laik Fungsi (sesuai dokumen)</label>
									<input type="text" class="form-control" id="surat_pernyataan_nama" name="surat_pernyataan_nama">
								</div>
								<div class="form-group">
									<label>Tanggal Surat Pernyataan Laik Fungsi</label>
									<input type="text" class="form-control flatpickr-human-friendly" id="surat_pernyataan_tanggal" name="surat_pernyataan_tanggal">
								</div>
								<div class="form-group foto-container">
									<label for="label_surat_pernyataan_dokumen">Tanggal Surat Pernyataan Laik Fungsi</label>
									<div class="custom-file">
										<input type="file" class="custom-file-input" accept="application/pdf" name="surat_pernyataan_dokumen" id="surat_pernyataan_dokumen" onchange="displayUploadedFiles(this, 'list_surat_pernyataan_dokumen')" />
										<label class="custom-file-label" id="label_surat_pernyataan_dokumen" for="surat_pernyataan_dokumen"></label>

									</div>
									<div id="list_surat_pernyataan_dokumen" style="display: flex; flex-wrap: wrap;"></div>
								</div>
							</div>
						</div> -->
						<div class="tab-pane" id="fm-prod-jalan" aria-labelledby="fm-prod-jalan-tab" role="tabpanel">
							<div class="divider divider-left">
								<div class="divider-text"><i class="fas fa-images mr-50"></i>Foto Jalan</div>
							</div>
							<div>
								<div class="form-group foto-container">
									<label for="jalan_foto">Foto Jalan</label>
									<div class="custom-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											name="jalan_foto[]" id="jalan_foto"
											onchange="displayUploadedFiles(this, 'list_jalan_foto')" />
										<label class="custom-file-label" id="label_jalan_foto" for="jalan_foto"></label>
									</div>
									<div class="produksi-camera-action">
										<button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerProduksiUpload('jalan_foto_camera')">
											<i class="fas fa-camera mr-50"></i>Ambil Kamera
										</button>
									</div>
									<div class="custom-file produksi-upload-hidden-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											id="jalan_foto_camera" capture="environment"
											data-produksi-upload-target="jalan_foto"
											onchange="displayUploadedFiles(this, 'list_jalan_foto')" />
										<label class="custom-file-label" for="jalan_foto_camera">Ambil foto dari kamera</label>
									</div>
									<div id="list_jalan_foto" style="display: flex; flex-wrap: wrap;"></div>
								</div>
							</div>
							<div>
								<div class="form-group foto-container">
									<label for="jalan_foto_update">Foto Jalan Update/Setelah Akad(Paving)</label>
									<div class="custom-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											name="jalan_foto_update[]" id="jalan_foto_update"
											onchange="displayUploadedFiles(this, 'list_jalan_foto_update')" />
										<label class="custom-file-label" id="label_jalan_foto_update"
											for="jalan_foto_update"></label>
									</div>
									<div class="produksi-camera-action">
										<button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerProduksiUpload('jalan_foto_update_camera')">
											<i class="fas fa-camera mr-50"></i>Ambil Kamera
										</button>
									</div>
									<div class="custom-file produksi-upload-hidden-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											id="jalan_foto_update_camera" capture="environment"
											data-produksi-upload-target="jalan_foto_update"
											onchange="displayUploadedFiles(this, 'list_jalan_foto_update')" />
										<label class="custom-file-label" for="jalan_foto_update_camera">Ambil foto dari kamera</label>
									</div>
									<div id="list_jalan_foto_update" style="display: flex; flex-wrap: wrap;"></div>
								</div>
							</div>

						</div>
						<div class="tab-pane" id="fm-prod-listrik" aria-labelledby="fm-prod-listrik-tab"
							role="tabpanel">
							<div class="divider divider-left">
								<div class="divider-text"><i class="fas fa-bolt mr-50"></i>Ketersediaan Listrik</div>
							</div>
							<div class="form-group">
								<label>Jenis Sumber Listrik</label>
								<select id="listrik_jenis" name="listrik_jenis" class="form-control">
									<option value="PLN">PLN</option>
									<option value="Disendiakan Pengembang">Disendiakan Pengembang (Dalam Pengajuan)
									</option>
								</select>
							</div>
							<div id="listrik-pln-input-form">
								<div class="form-group">
									<label>No ID Pelanggan/Nomor Meteran Listrik PLN</label>
									<input type="text" class="form-control" id="listrik_pln" name="listrik_pln">
								</div>
								<div class="form-group foto-container">
									<label for="label_slf_dokumen">Foto Ketersediaan Lampu Menyala</label>
									<div class="custom-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											name="listrik_pln_foto[]" id="listrik_pln_foto"
											onchange="displayUploadedFiles(this, 'list_listrik_pln_foto')" />
										<label class="custom-file-label" id="label_slf_dokumen"
											for="slf_dokumen"></label>

									</div>
									<div class="produksi-camera-action">
										<button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerProduksiUpload('listrik_pln_foto_camera')">
											<i class="fas fa-camera mr-50"></i>Ambil Kamera
										</button>
									</div>
									<div class="custom-file produksi-upload-hidden-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											id="listrik_pln_foto_camera" capture="environment"
											data-produksi-upload-target="listrik_pln_foto"
											onchange="displayUploadedFiles(this, 'list_listrik_pln_foto')" />
										<label class="custom-file-label" for="listrik_pln_foto_camera">Ambil foto dari kamera</label>
									</div>
									<div id="list_listrik_pln_foto" style="display: flex; flex-wrap: wrap;"></div>
								</div>
							</div>
							<div id="listrik_disediakan" class="hidden">
								<div class="form-group">
									<label>No Pengajuan Listrik PLN</label>
									<input type="text" class="form-control" id="listrik_disediakan_no"
										name="listrik_disediakan_no">
								</div>
								<div class="form-group">
									<label>Tanggal Pengajuan Listrik PLN</label>
									<input type="text" class="form-control flatpickr-human-friendly"
										id="listrik_disediakan_tanggal" name="listrik_disediakan_tanggal">
								</div>
								<div class="form-group foto-container">
									<label for="label_listrik_disediakan_dokumen">Upload Bukti Pengajuan</label>
									<div class="custom-file">
										<input type="file" class="custom-file-input" accept="application/pdf"
											name="listrik_disediakan_dokumen" id="listrik_disediakan_dokumen"
											onchange="displayUploadedFiles(this, 'list_listrik_disediakan_dokumen')" />
										<label class="custom-file-label" id="label_listrik_disediakan_dokumen"
											for="listrik_disediakan_dokumen"></label>

									</div>
									<div id="list_listrik_disediakan_dokumen" style="display: flex; flex-wrap: wrap;">
									</div>
								</div>
								<div class="form-group foto-container">
									<label for="listrik_disediakan_foto">Foto Ketersediaan Lampu Menyala</label>
									<div class="custom-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											name="listrik_disediakan_foto" id="listrik_disediakan_foto"
											onchange="displayUploadedFiles(this, 'list_listrik_disediakan_foto')" />
										<label class="custom-file-label" id="label_listrik_disediakan_foto"
											for="listrik_disediakan_foto"></label>

									</div>
									<div class="produksi-camera-action">
										<button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerProduksiUpload('listrik_disediakan_foto_camera')">
											<i class="fas fa-camera mr-50"></i>Ambil Kamera
										</button>
									</div>
									<div class="custom-file produksi-upload-hidden-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											id="listrik_disediakan_foto_camera" capture="environment"
											data-produksi-upload-target="listrik_disediakan_foto"
											onchange="displayUploadedFiles(this, 'list_listrik_disediakan_foto')" />
										<label class="custom-file-label" for="listrik_disediakan_foto_camera">Ambil foto dari kamera</label>
									</div>
									<div id="list_listrik_disediakan_foto" style="display: flex; flex-wrap: wrap;">
									</div>
								</div>
							</div>
						</div>
						<div class="tab-pane" id="fm-prod-air" aria-labelledby="fm-prod-air-tab" role="tabpanel">
							<div class="divider divider-left">
								<div class="divider-text"><i class="fas fa-tint mr-50"></i>Ketersediaan Air</div>
							</div>
							<div class="form-group">
								<label>Jenis Sumber Air</label>
								<select id="air_jenis" name="air_jenis" class="form-control">
									<option value="Air Tanah">Air Tanah</option>
									<option value="Komunal Warga">Komunal Warga</option>
									<option value="PDAM">PDAM</option>
								</select>
							</div>
							<div id="air_tanah-input_form">
								<div class="form-group foto-container">
									<label for="air_tanah">Foto ketersediaan air bersih dengan air mengalir & sumber air
										(min. 1 foto)</label>
									<div class="custom-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*" name="air_tanah[]"
											id="air_tanah" multiple
											onchange="displayUploadedFiles(this, 'list_air_tanah')" />
										<label class="custom-file-label" id="label_air_tanah" for="air_tanah"></label>

									</div>
									<div class="produksi-camera-action">
										<button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerProduksiUpload('air_tanah_camera')">
											<i class="fas fa-camera mr-50"></i>Ambil Kamera
										</button>
									</div>
									<div class="custom-file produksi-upload-hidden-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											id="air_tanah_camera" capture="environment"
											data-produksi-upload-target="air_tanah"
											onchange="displayUploadedFiles(this, 'list_air_tanah')" />
										<label class="custom-file-label" for="air_tanah_camera">Ambil foto dari kamera</label>
									</div>
									<div id="list_air_tanah" style="display: flex; flex-wrap: wrap;"></div>
								</div>
							</div>
							<div id="air_komunal-input_form" class="hidden">
								<div class="form-group foto-container">
									<label for="air_komunal">Foto ketersediaan air bersih dengan air mengalir & sumber
										air komunal bersama (min. 1 foto)</label>
									<div class="custom-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											name="air_komunal[]" id="air_komunal" multiple
											onchange="displayUploadedFiles(this, 'list_air_komunal')" />
										<label class="custom-file-label" id="label_air_komunal"
											for="air_komunal"></label>

									</div>
									<div class="produksi-camera-action">
										<button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerProduksiUpload('air_komunal_camera')">
											<i class="fas fa-camera mr-50"></i>Ambil Kamera
										</button>
									</div>
									<div class="custom-file produksi-upload-hidden-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											id="air_komunal_camera" capture="environment"
											data-produksi-upload-target="air_komunal"
											onchange="displayUploadedFiles(this, 'list_air_komunal')" />
										<label class="custom-file-label" for="air_komunal_camera">Ambil foto dari kamera</label>
									</div>
									<div id="list_air_komunal" style="display: flex; flex-wrap: wrap;"></div>
								</div>
							</div>
							<div id="air_pdam-input_form" class="hidden">
								<div class="form-group">
									<label>No Meteran Air PDAM</label>
									<input type="text" class="form-control" id="air_pdam_no" name="air_pdam_no">
								</div>
								<div class="form-group foto-container">
									<label for="air_pdam">Foto ketersediaan air bersih dengan air mengalir & meteran air
										PDAM (min. 1 foto)</label>
									<div class="custom-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*" name="air_pdam[]"
											id="air_pdam" multiple
											onchange="displayUploadedFiles(this, 'list_air_pdam')" />
										<label class="custom-file-label" id="label_air_pdam" for="air_pdam"></label>

									</div>
									<div class="produksi-camera-action">
										<button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerProduksiUpload('air_pdam_camera')">
											<i class="fas fa-camera mr-50"></i>Ambil Kamera
										</button>
									</div>
									<div class="custom-file produksi-upload-hidden-file">
										<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
											id="air_pdam_camera" capture="environment"
											data-produksi-upload-target="air_pdam"
											onchange="displayUploadedFiles(this, 'list_air_pdam')" />
										<label class="custom-file-label" for="air_pdam_camera">Ambil foto dari kamera</label>
									</div>
									<div id="list_air_pdam" style="display: flex; flex-wrap: wrap;"></div>
								</div>
							</div>
							<div class="form-group">
								<label>Deskripsi Unit (informasi keunggulan unit)</label>
								<input type="text" class="form-control" id="air_deskripsi_unit"
									name="air_deskripsi_unit">
							</div>
						</div>
						<div class="tab-pane" id="fm-prod-history" aria-labelledby="fm-prod-history-tab" role="tabpanel">
							<div class="divider divider-left">
								<div class="divider-text"><i class="fas fa-history mr-50"></i>Riwayat Perubahan Produksi</div>
							</div>
							<div id="produksi-history-timeline" class="produksi-history-list">
								<div class="text-muted">Memuat riwayat...</div>
							</div>
						</div>
					</div>

					<div class="divider divider-left hidden">
						<div class="divider-text"><i class="fas fa-tasks mr-50"></i>Checklist</div>
					</div>
					<p>
						<button data-toggle="collapse" href="#collapseExample" type="button"
							class="btn btn-outline-primary btn-block waves-effect hidden">Tampilkan Checklist</button>
					</p>
					<div class="collapse" id="collapseExample">
						<small id="last_update_checklist_prod" class="text-muted"></small>
						<div class="card card-body">
							<?php
							$n = 1;
							foreach ($list as $l) {
								echo '
                                    <div class="divider divider-left">
                                        <div class="divider-text">' . $n . '.) ' . $l->nama_group . ' - ' . $l->nama_item . '</div>
                                    </div>
                                    <dl class="row">
                                        <dd class="col-sm-2">' . $l->nama_subitem . '</dd>
                                        <dd class="col-md-2">
                                            <div class="form-group">
                                                <div class="custom-control custom-switch custom-control-inline">
                                                    <input type="checkbox" value="1" class="custom-control-input" id="hasil_cek_t[' . $l->id_subitem . ']" name="hasil_cek_t[' . $l->id_subitem . ']"/>
                                                    <label class="custom-control-label" for="hasil_cek_t[' . $l->id_subitem . ']">Tes</label>
                                                </div>
                                            </div>
                                        </dd>
                                        <dd class="col-md-2">
                                            <div class="form-group">
                                                <div class="custom-control custom-switch custom-control-inline">
                                                    <input type="checkbox" value="1" class="custom-control-input" id="hasil_cek_f[' . $l->id_subitem . ']" name="hasil_cek_f[' . $l->id_subitem . ']"/>
                                                    <label class="custom-control-label" for="hasil_cek_f[' . $l->id_subitem . ']">Fungsi</label>
                                                </div>
                                            </div>
                                        </dd>
                                        <dd class="col-md-2">
                                            <div class="form-group">
                                                <div class="custom-control custom-switch custom-control-inline">
                                                    <input type="checkbox" value="1" class="custom-control-input" id="hasil_cek_v[' . $l->id_subitem . ']" name="hasil_cek_v[' . $l->id_subitem . ']"/>
                                                    <label class="custom-control-label" for="hasil_cek_v[' . $l->id_subitem . ']">Visual</label>
                                                </div>
                                            </div>
                                        </dd>
                                        <dd class="col-sm-4"><textarea placeholder="keterangan" type="text" class="form-control" id="keterangan_cek_produksi[' . $l->id_subitem . ']" name="keterangan_cek_produksi[' . $l->id_subitem . ']"></textarea></dd>
                                    </dl>
                                    ';
								$n++;
							}
							?>

						</div>
					</div>


				</form>
			</div>
			<div class="modal-footer flex-column align-items-stretch">
				<div id="produksi-upload-progress" class="w-100 mb-1" style="display: none;">
					<div class="d-flex justify-content-between align-items-center mb-50">
						<span id="produksi-upload-status" class="font-weight-bold text-primary font-small-3">
							<i class="fas fa-cloud-upload-alt mr-50"></i>Mengunggah berkas...
						</span>
						<span id="produksi-upload-percentage" class="font-weight-bold text-primary font-small-3">0%</span>
					</div>
					<div class="progress" style="height: 8px; border-radius: 4px; background: #e5eaf2; overflow: hidden;">
						<div id="produksi-upload-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
							role="progressbar" style="width: 0%; transition: width 0.2s ease;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
					</div>
					<small id="produksi-upload-hint" class="text-muted d-block mt-25 font-small-2">Sedang mengunggah berkas ke server...</small>
				</div>
				<div class="d-flex justify-content-end w-100">
					<button id="add-form-btn-produksi" class="btn btn-primary data-submit mr-1" onclick="save_produksi()"
						href="javascript:void(0)"><i class="fas fa-save mr-50"></i>Simpan</button>
					<button type="reset" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
				</div>
			</div>
		</div>
	</div>
</div>

<div class="modal fade" id="modal_komplain_produksi">
	<div class="modal-dialog modal-dialog-scrollable modal-xl">
		<form id="fm-komplain-produksi" class="add-new-record modal-content pt-0">
			<div class="modal-header mb-1">
				<h5 class="modal-title" id="exampleModalLabel">Komplain Kavling</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button>
			</div>
			<div class="modal-body flex-grow-1">
				<p class="modal-title label_alamat" id="label_alamat5"></p>
				<hr>
				<ul class="nav nav-tabs" role="tablist">
					<li class="nav-item">
						<a class="nav-link active" id="fmkp-komplain-tab" data-toggle="tab" href="#fmkp-komplain"
							aria-controls="fmkp-komplain" role="tab" aria-selected="true">Komplain</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" id="fmkp-ditangani-tab" data-toggle="tab" href="#fmkp-ditangani"
							aria-controls="fmkp-ditangani" role="tab" aria-selected="true">Tangani</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" id="fmkp-selesai-tab" data-toggle="tab" href="#fmkp-selesai"
							aria-controls="fmkp-ditangani" role="tab" aria-selected="true">Selesai</a>
					</li>
				</ul>

				<input type="hidden" class="form-control id_kavling" name="id_kavling" value="" />
				<input type="hidden" class="form-control" id="id_komplain" name="id_komplain" value="" />
				<small id="last_update_komplain_produksi" class="text-muted"></small>

				<div class="tab-content">
					<div class="tab-pane active" id="fmkp-komplain" aria-labelledby="fmkp-komplain-tab" role="tabpanel">
						<div class="row">
							<div class="col-sm-12 col-md-6 col-lg-6">
								<div class="form-group">
									<label for="username_komplain_oleh">Dikomplain Oleh</label>
									<input readonly type="text" class="form-control" id="username_komplain_oleh"
										name="username_komplain_oleh" />
								</div>
								<div class="form-group">
									<label for="komplain_tgl">Tanggal Komplain</label>
									<input disabled type="text" class="form-control flatpickr-human-friendly"
										id="komplain_tgl" name="komplain_tgl" />
								</div>
								<div class="form-group">
									<label for="keterangan_komplain">Keterangan Komplain</label>
									<textarea readonly class="form-control" id="keterangan_komplain"
										name="keterangan_komplain" rows="3" placeholder="Keterangan"></textarea>
								</div>
							</div>
							<div class="col-sm-12 col-md-6 col-lg-6">
								<button id="komplain_selesai_btn_produksi" type="button"
									class="btn btn-outline-success btn-block waves-effect hidden">Komplain
									Selesai</button>
								<h5>Foto Komplain</h5>
								<!-- -----------------------------------dikomplain--------------------------------------- -->
								<div id="controls_produksi_foto_komplain_sales" class="carousel slide">
									<div class="carousel-inner" id="foto_komplain_sales">
										<!-- Foto komplain belongs here -->
									</div>
									<a class="carousel-control-prev" href="#controls_produksi_foto_komplain_sales"
										role="button" data-slide="prev">
										<span class="carousel-control-prev-icon" aria-hidden="true"></span>
										<span class="sr-only">Previous</span>
									</a>
									<a class="carousel-control-next" href="#controls_produksi_foto_komplain_sales"
										role="button" data-slide="next">
										<span class="carousel-control-next-icon" aria-hidden="true"></span>
										<span class="sr-only">Next</span>
									</a>
								</div>

							</div>
						</div>
					</div>
					<div class="tab-pane" id="fmkp-ditangani" aria-labelledby="fmkp-ditangani-tab" role="tabpanel">
						<div class="row">
							<div class="col-sm-12 col-md-6 col-lg-6">
								<!-- ------------------------------terima komplain------------------------------ -->
								<div class="divider">
									<div class="divider-text">Terima Komplain</div>
								</div>
								<div class="form-group">
									<div class="custom-control custom-switch custom-control-inline">
										<input type="checkbox" value="1" class="custom-control-input"
											id="terima_komplain" name="terima_komplain" />
										<label class="custom-control-label" for="terima_komplain">Terima
											Komplain</label>
									</div>
								</div>
								<div id="terima_komplain_div" class="hidden ditangani_form">
									<div class="form-group">
										<label for="keterangan_ditangani">Keterangan</label>
										<textarea class="form-control" id="keterangan_ditangani"
											name="keterangan_ditangani" rows="3" placeholder="Keterangan"></textarea>
									</div>
								</div>
								<div class="hidden ditangani_form">
									<div class="form-group">
										<label for="username_ditangani_oleh">Komplain Diterima Oleh</label>
										<input disabled type="text" class="form-control" id="username_ditangani_oleh"
											name="username_ditangani_oleh" />
									</div>
									<div class="form-group">
										<label for="ditangani_tgl">Tanggal Komplain Diterima</label>
										<input disabled type="text" class="form-control flatpickr-human-friendly"
											id="ditangani_tgl" name="ditangani_tgl" />
									</div>
								</div>
							</div>
							<div class="col-sm-12 col-md-6 col-lg-6">
								<!-- ---------------------------------------- komplain diselesaikan ---------------------------->
								<div id="selesaikan_komplain_div" class="hidden">
									<div class="divider">
										<div class="divider-text">Selesaikan Komplain</div>
									</div>

									<div class="form-group">
										<div class="custom-control custom-switch custom-control-inline">
											<input type="checkbox" value="1" class="custom-control-input"
												id="is_selesai_produksi" name="is_selesai_produksi" />
											<label class="custom-control-label" for="is_selesai_produksi">Selesaikan
												Komplain</label>
										</div>
									</div>
									<div id="div_upload_komplain_produksi">
										<label for="upload_komplain_produksi">Foto Perbaikan</label>
										<div class="custom-file">
											<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
												name="upload_komplain_produksi[]" id="upload_komplain_produksi"
												multiple
												onchange="displayUploadedFiles(this, 'list_upload_komplain_produksi')" />
											<label class="custom-file-label" id="label_upload_komplain_produksi"
												for="upload_komplain_produksi">Bisa Lebih dari 1 foto</label>
										</div>
										<div class="produksi-camera-action">
											<button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerProduksiUpload('upload_komplain_produksi_camera')">
												<i class="fas fa-camera mr-50"></i>Ambil Kamera
											</button>
										</div>
										<div class="custom-file produksi-upload-hidden-file">
											<input type="file" class="custom-file-input produksi-photo-input" accept="image/*"
												id="upload_komplain_produksi_camera" capture="environment"
												data-produksi-upload-target="upload_komplain_produksi"
												onchange="displayUploadedFiles(this, 'list_upload_komplain_produksi')" />
											<label class="custom-file-label" for="upload_komplain_produksi_camera">Ambil foto dari kamera</label>
										</div>
										<div id="list_upload_komplain_produksi"></div>
									</div>
									<div class="form-group">
										<label for="selesai_keterangan_produksi">Keterangan </label>
										<textarea class="form-control" id="selesai_keterangan_produksi"
											name="selesai_keterangan_produksi" rows="3"
											placeholder="Keterangan"></textarea>
									</div>
									<div class="form-group">
										<label for="username_selesai_oleh_produksi">Diselesakan Oleh</label>
										<input disabled type="text" class="form-control"
											id="username_selesai_oleh_produksi" name="username_selesai_oleh_produksi" />
									</div>
									<div class="form-group">
										<label for="selesai_tgl_produksi">Tanggal Diselesaikan</label>
										<input disabled type="text" class="form-control flatpickr-human-friendly"
											id="selesai_tgl_produksi" name="selesai_tgl_produksi" />
									</div>
									<div id="controls_produksi_foto_komplain_produksi" class="carousel slide">
										<div class="carousel-inner" id="foto_komplain_produksi">
											<!-- Foto komplain belongs here -->
										</div>
										<a class="carousel-control-prev"
											href="#controls_produksi_foto_komplain_produksi" role="button"
											data-slide="prev">
											<span class="carousel-control-prev-icon" aria-hidden="true"></span>
											<span class="sr-only">Previous</span>
										</a>
										<a class="carousel-control-next"
											href="#controls_produksi_foto_komplain_produksi" role="button"
											data-slide="next">
											<span class="carousel-control-next-icon" aria-hidden="true"></span>
											<span class="sr-only">></span>
										</a>
									</div>
								</div>
							</div>
						</div>
					</div>
					<div class="tab-pane" id="fmkp-selesai" aria-labelledby="fmkp-selesai -tab" role="tabpanel">
						<div class="row">
							<div class="col-sm-12 col-md-6 col-lg-6">
								<!-- ---------------------------------------- komplain diselesaikan ---------------------------->
								<div id="komplain_selesai_sip" class="hidden">
									<div class="divider">
										<div class="divider-text">Komplain Selesai (sales)</div>
									</div>
									<div class="form-group">
										<label for="selesai_keterangan_sales">Keterangan </label>
										<textarea disabled class="form-control" id="selesai_keterangan_sales"
											name="selesai_keterangan_sales" rows="3"
											placeholder="Keterangan"></textarea>
									</div>
									<div class="form-group">
										<label for="username_selesai_oleh_sales">Diselesakan Oleh</label>
										<input disabled type="text" class="form-control"
											id="username_selesai_oleh_sales" name="username_selesai_oleh_sales" />
									</div>
									<div class="form-group">
										<label for="selesai_tgl_sales">Tanggal Diselesaikan</label>
										<input disabled type="text" class="form-control flatpickr-human-friendly"
											id="selesai_tgl_sales" name="selesai_tgl_sales" />
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="modal-footer">
				<a id="komplain-produksi-form-btn" class="btn btn-primary data-submit mr-1"
					onclick="save_komplain_produksi()" href="javascript:void(0)">Simpan</a>
				<button type="reset" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
			</div>
		</form>
	</div>
</div>


<div class="modal fade text-left" id="modal-pr_slf" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-dialog-scrollable modal-xl">
		<div class="modal-content pt-0">
			<div class="modal-header">
				<h5 class="modal-title" id="exampleModalLabel">Produksi</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body" style="background-color:ccc">
				<div class="card">
					<div class="card-body">
						<p class="modal-title label_alamat"></p>
					</div>
				</div>

				<form id="fm-pr_slf" enctype="multipart/form-data">
					<div class="card">
						<div class="card-body">
							<ul class="nav nav-pills flex-column flex-md-row mt-1 row-gap-2" role="tablist">
								<li class="nav-item">
									<a class="nav-link active" id="fm-pr_list_slf-tab" data-toggle="tab"
										href="#fm-pr_list_slf" role="tab" aria-selected="true">List SLF</a>
								</li>
								<li class="nav-item">
									<a class="nav-link" id="fm-pr_cr_slf-tab" data-toggle="tab" href="#fm-pr_cr_slf"
										role="tab" aria-selected="true">Buat SLF</a>
								</li>
							</ul>
						</div>
					</div>

					<div class="card">
						<div class="card-body">
							<div class="tab-content">
								<div class="tab-pane active" id="fm-pr_list_slf" aria-labelledby="fm-pr_list_slf-tab"
									role="tabpanel">
									<div class="table-responsive">
										<table class="table mb-0">
											<thead>
												<tr>
													<th width="10px">No</th>
													<th width="150px">No SLF</th>
													<th>Kavling</th>
													<th width="180px">File</th>
													<th width="150px">Oleh</th>
												</tr>
											</thead>
											<tbody id="tb-pr_lsit_slf-here">
											</tbody>

										</table>
									</div>

								</div>
								<div class="tab-pane" id="fm-pr_cr_slf" aria-labelledby="fm-pr_cr_slf-tab"
									role="tabpanel">
									<div class="row">


										<div class="col-md-4">
											<div class="divider">
												<div class="divider-text">SURAT PERNYATAAN PEMERIKSAAN KELAIKAN FUNGSI
													BANGUNAN GEDUNG</div>
											</div>
											<div class="form-group">
												<label>No Surat Pernyataan</label>
												<input type="text" class="form-control" id="fm-slf-no_slf" name="no_slf"
													placeholder="" required
													value="...../PROD-..../EX/BTN/DIR/...../<?= date('Y') ?>" />
											</div>
											<div class="form-group">
												<label>Tanggal</label>
												<input type="text" class="form-control flatpickr-human-friendly"
													id="fm-slf-tgl_slf" required name="tgl_slf" placeholder=""
													value="" />
											</div>
											<div class="divider">
												<div class="divider-text">Penyedia Jasa Pengawas/MK/Instansi Teksnis
													Pembina
													Penyelenggaraan Bangunan gedung</div>
											</div>
											<div class="form-group">
												<label>Nama Penanggung Jawab</label>
												<input type="text" required class="form-control"
													id="fm-slf-penanggungjawab" name="penanggungjawab" placeholder=""
													value="" />
											</div>
											<div class="form-group">
												<label>Nama Perusahaan/Instansi Teknis</label>
												<input type="text" required class="form-control" readonly
													id="fm-slf-nama_perusahaan" name="nama_perusahaan" placeholder=""
													value="" />
											</div>
											<div class="divider">
												<div class="divider-text">Bangunan Gedung</div>
											</div>
											<div class="form-group">
												<label>Funsgi Utama </label>
												<input type="text" class="form-control" id="fm-slf-fungsi_utama"
													name="fungsi_utama" required placeholder="" value="Rumah Tinggal" />
											</div>
											<div class="form-group">
												<label>Funsgi Tambahan </label>
												<input type="text" class="form-control" id="fm-slf-fungsi_tambahan"
													name="fungsi_tambahan" placeholder="" value="" />
											</div>
											<div class="form-group">
												<label>Jenis Bangunan </label>
												<input type="text" class="form-control" id="fm-slf-jenis_bangunan"
													name="jenis_bangunan" required placeholder=""
													value="Rumah Tinggal" />
											</div>
											<div class="form-group">
												<label>Nama Bangunan Gedung </label>
												<input type="text" class="form-control" id="fm-slf-nama_bangunan"
													name="nama_bangunan" placeholder="" value="" />
											</div>
											<div class="form-group">
												<label>No Pendaftaran Bangunan </label>
												<input type="text" class="form-control"
													id="fm-slf-nomor_pendaftaran_bangunan"
													name="nomor_pendaftaran_bangunan" placeholder="" value="" />
											</div>
										</div>
										<div class="col-md-4">
											<div class="divider">
												<div class="divider-text">Lokasi Bangunan Gedung</div>
											</div>
											<div class="form-group">
												<label>Kampung</label>
												<input type="text" readonly class="form-control" id="fm-slf-kampung"
													name="kampung" placeholder="" value="" />
											</div>
											<div class="form-group">
												<label>Kelurahan/desa</label>
												<input type="text" readonly class="form-control" id="fm-slf-kelurahan"
													name="kelurahan" placeholder="" value="" />
											</div>
											<div class="form-group">
												<label>Kecamatan</label>
												<input type="text" readonly class="form-control" id="fm-slf-kecamatan"
													name="kecamatan" placeholder="" value="" />
											</div>
											<div class="form-group">
												<label>Kabupaten/Kota</label>
												<input type="text" readonly class="form-control" id="fm-slf-kota"
													name="kota" placeholder="" value="" />
											</div>
											<div class="form-group">
												<label>Provinsi</label>
												<input type="text" readonly class="form-control" id="fm-slf-provinsi"
													name="provinsi" placeholder="" value="" />
											</div>
											<div class="form-group">
												<label>Alamat lokasi terletak di</label>
												<input type="text" readonly class="form-control" id="fm-slf-alamat"
													name="alamat" placeholder="" value="" />
											</div>
											<div class="divider">
												<div class="divider-text">Permohonan</div>
											</div>
											<div class="form-group">
												<label>No Penerbitan SLF</label>
												<input type="text" class="form-control" id="fm-slf-penerbitan_slf_no"
													required name="penerbitan_slf_no" placeholder="" value="" />
											</div>
											<div class="form-group">
												<label>Tanggal Penerbitan SLF</label>
												<input type="text" class="form-control flatpickr-human-friendly"
													id="fm-slf-penerbitan_slf_tgl" required name="penerbitan_slf_tgl"
													placeholder="" value="" />
											</div>
											<div class="form-group">
												<label>No Perpanjangan SLF</label>
												<input type="text" class="form-control" id="fm-slf-perpanjangan_slf_no"
													name="perpanjangan_slf_no" placeholder="" value="" />
											</div>
											<div class="form-group">
												<label>Tanggal Perpanjangan SLF</label>
												<input type="text" class="form-control flatpickr-human-friendly"
													id="fm-slf-perpanjangan_slf_tgl" name="perpanjangan_slf_tgl"
													placeholder="" value="" />
											</div>
											<div class="form-group">
												<label>Perpanjangan ke</label>
												<input type="text" class="form-control" id="fm-slf-perpanjangan_slf_ke"
													name="perpanjangan_slf_ke" placeholder="" value="" />
											</div>
										</div>

										<div class="col-md-4">
											<div class="form-group">
												<label>Persyaratan Administrasi</label>
												<input type="text" class="form-control"
													id="fm-slf-persyaratan_administrasi" name="persyaratan_administrasi"
													placeholder="" value="" />
											</div>
											<div class="divider">
												<div class="divider-text">Persyaratan Teknis</div>
											</div>
											<div class="form-group">
												<label>Fungsi Bangunan</label>
												<input type="text" class="form-control" id="fm-slf-fungsi_bangunan"
													name="fungsi_bangunan" placeholder="" value="Layak" />
											</div>
											<div class="form-group">
												<label>Peruntukan</label>
												<input type="text" class="form-control" id="fm-slf-fungsi_peruntukan"
													name="fungsi_peruntukan" placeholder="" value="Sesuai" />
											</div>
											<div class="form-group">
												<label>Tata Bangunan</label>
												<input type="text" class="form-control" id="fm-slf-fungsi_tata_bangunan"
													name="fungsi_tata_bangunan" placeholder="" value="Sesuai" />
											</div>
											<div class="form-group">
												<label>Kelaikan Fungsi Bangunan gedung dinyatakan</label>
												<select class="form-control" id="fm-slf-persyaratan_kelaikan"
													name="persyaratan_kelaikan">
													<option value="Laik fungsi seluruhnya">Laik fungsi seluruhnya
													</option>
													<option value="Laik fungsi sebagian">Laik fungsi sebagian</option>
												</select>
											</div>
											<div class="divider">
												<div class="divider-text">Pilih Kavling</div>
											</div>
											<select name="id_kavling[]" required class="form-control-sm select2"
												id="fm-slf-id_kavling" multiple="multiple"></select>
										</div>
									</div>



								</div>

							</div>
						</div>
					</div>


				</form>
			</div>
			<div class="modal-footer">
				<button id="btn-slf-simpan" class="btn btn-primary data-submit mr-1" onclick="simpan_slf()"
					href="javascript:void(0)">Simpan</button>
				<button type="reset" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
			</div>
		</div>
	</div>
</div>

<div class="modal fade text-left" id="modal-bayar_produksi-prod" tabindex="-1" role="dialog"
	aria-labelledby="modal-bayar_produksi-prod-label" aria-hidden="true">
	<div class="modal-dialog modal-dialog-scrollable modal-xl" role="document">
		<form id="fm-bayar_produksi-prod" class="add-new-record modal-content pt-0" autocomplete="off">
			<div class="modal-header">
				<h5 class="modal-title" id="modal-bayar_produksi-prod-label">Pembayaran Produksi</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body flex-grow-1 prod-bp-body">
				<div class="prod-bp-layout">
					<aside class="prod-bp-sidebar">
						<div class="card prod-bp-hero">
							<div class="card-body bg-primary text-light">
								<p class="modal-title label_alamat"></p>
							</div>
						</div>
						<div class="card">
							<div class="card-body">
								<div class="divider divider-left">
									<div class="divider-text">Info Konsumen</div>
								</div>
								<div class="card prod-bp-meta-card">
									<div class="card-body">
										<h6><i class="fas fa-users"></i> Konsumen</h6>
										<h5><strong><span id="fm-bp-label_konsumen">-</span></strong></h5>
										<h6><i class="fas fa-calendar"></i> Tanggal Booking</h6>
										<h5 class="mb-0"><strong><span id="fm-bp-label_tgl">-</span> (Rp. <span id="fm-bp-label_bookingfee">0</span>)</strong></h5>
									</div>
								</div>
							</div>
						</div>
					</aside>
					<section class="prod-bp-content">
						<input type="hidden" class="form-control" id="bayar_produksi-id_kavling" name="id_kavling">

						<div class="card">
							<div class="card-body">
								<div class="divider divider-left">
									<div class="divider-text">Form Pembayaran Produksi</div>
								</div>
								<div class="row">
									<div class="col-md-6 col-lg-3">
										<div class="form-group">
											<label for="bp-untuk_pembayaran">Untuk Pembayaran</label>
											<select name="bp-untuk_pembayaran" id="bp-untuk_pembayaran"
												class="form-control form-select"></select>
										</div>
									</div>
									<div class="col-md-6 col-lg-3">
										<div class="form-group">
											<label for="bp-tanggal_bayar">Tanggal Pembayaran</label>
											<input type="text" id="bp-tanggal_bayar" name="bp-tanggal_bayar"
												class="form-control flatpickr-human-friendly" placeholder="-" />
										</div>
									</div>
									<div class="col-md-6 col-lg-3">
										<div class="form-group">
											<label for="bp-nominal">Nominal Pembayaran</label>
											<input type="text" class="form-control num" id="bp-nominal" name="bp-nominal">
										</div>
									</div>
									<div class="col-md-6 col-lg-3">
										<div class="form-group mb-0">
											<label for="bp-keterangan">Keterangan Pembayaran</label>
											<textarea class="form-control" id="bp-keterangan" name="bp-keterangan"
												rows="3" placeholder="Keterangan"></textarea>
										</div>
									</div>
								</div>
							</div>
						</div>

						<div class="card mb-0">
							<div class="card-body">
								<div class="divider divider-left">
									<div class="divider-text">Riwayat Pembayaran Produksi</div>
								</div>
								<div class="table-responsive">
									<table id="bayar-produksi-table" class="datatables-basic table table-sm compact mb-0">
										<thead>
											<tr>
												<th width=""></th>
												<th width="20%">Item</th>
												<th width="20%">Tanggal Pembayaran</th>
												<th width="25%">Nominal</th>
												<th width="35%">Keterangan</th>
											</tr>
										</thead>
										<tbody></tbody>
									</table>
								</div>
							</div>
						</div>
					</section>
				</div>
			</div>
			<div class="modal-footer">
				<button id="add-form-btn-bayar_produksi" class="btn btn-primary data-submit mr-1"
					onclick="save_bayar_produksi(); return false;" href="javascript:void(0)">Simpan</button>
				<button type="reset" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
			</div>
		</form>
	</div>
</div>


<div class="modal fade text-left" id="modal-cashoutsubkon" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-dialog-scrollable modal-xl">
		<div class="modal-content pt-0">
			<div class="modal-header">
				<h5 class="modal-title" id="exampleModalLabel">Produksi</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div class="row">
					<div class="col-md-12">
						<div class="card">
							<div class="card-body bg-primary text-light">
								<p class="modal-title label_alamat"></p>
							</div>
						</div>
					</div>
					<div class="col-md-12">
						<div class="card">
							<div class="card-body pb-0 pt-0">
								<ul class="nav nav-pills flex-column flex-md-row mt-1 row-gap-2" role="tablist">
									<li class="nav-item">
										<a class="nav-link active" id="status-tab" data-toggle="tab" href="#status"
											aria-controls="detail_tagihan" role="tab" aria-selected="false">Status </a>
									</li>
								</ul>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="modal-footer">
				<button id="add-form-btn-produksi" class="btn btn-primary data-submit mr-1" onclick="save_produksi()"
					href="javascript:void(0)">Simpan</button>
				<button type="reset" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
			</div>
		</div>
	</div>
</div>

<div class="modal fade text-left" id="modal_produksi_catatan_batch" tabindex="-1" role="dialog" aria-labelledby="modalProduksiCatatanBatchLabel" aria-hidden="true">
	<div class="modal-dialog modal-dialog-scrollable" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="modalProduksiCatatanBatchLabel">
					<i class="far fa-sticky-note text-primary mr-50"></i>Catatan Produksi Multi-Kavling
				</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<form id="fm-produksi-catatan-batch">
				<div class="modal-body">
					<div class="card">
						<div class="card-body">
							<div class="d-flex flex-wrap align-items-center justify-content-between mb-75" style="gap:.5rem;">
								<div class="divider divider-left mb-0 mt-0">
									<div class="divider-text">Kavling Terpilih</div>
								</div>
								<span class="prod-batch-count-pill" id="prod-batch-selected-count">
									<i class="fas fa-th-large"></i> 0 Kavling Dipilih
								</span>
							</div>
							<div id="prod-batch-selected-chips" class="prod-batch-chips-wrap mb-1">
								<span class="text-muted small">Belum ada kavling dipilih.</span>
							</div>
							<div class="form-group mb-0">
								<label for="prod-batch-kavling-select">Pilih / Tambah Kavling</label>
								<select id="prod-batch-kavling-select" class="form-control" multiple="multiple"></select>
								<small class="form-text text-muted">Anda dapat memilih beberapa kavling sekaligus dari siteplan (Ctrl+Klik) atau mencari di sini.</small>
							</div>
						</div>
					</div>
					<div class="card mb-0">
						<div class="card-body">
							<div class="divider divider-left mt-0">
								<div class="divider-text">Catatan Produksi Baru</div>
							</div>
							<div class="form-group mb-0">
								<label for="prod-batch-catatan-input">Isi Catatan</label>
								<textarea class="form-control" id="prod-batch-catatan-input" rows="4"
									placeholder="Tulis catatan produksi yang akan dicatat untuk seluruh kavling terpilih..."></textarea>
							</div>
						</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
					<button type="submit" id="btn-submit-prod-catatan-batch" class="btn btn-primary">
						<i class="fas fa-save mr-50"></i>Simpan Catatan ke Semua Kavling
					</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script src="<?= base_url() ?>assets/js/siteplan/produksi.js?v=<?= filemtime(FCPATH.'assets/js/siteplan/produksi.js') ?>"></script>
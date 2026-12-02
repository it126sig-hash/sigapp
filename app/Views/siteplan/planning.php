<script>
    const pl_id_proyek = "<?= isset($data['proyek']->id_proyek) ? $data['proyek']->id_proyek : '' ?>";
    const pl_nama_proyek = "<?= isset($data['proyek']->nama_proyek) ? $data['proyek']->nama_proyek : '' ?>";
</script>
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/siteplan-planning.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/siteplan-planning.css') ?>">
<div class="modal modal-slide-in fade" id="modals-slide-in">
    <div class="modal-dialog sidebar-sm">
        <form id="fm-add_kavling" class="add-new-record modal-content pt-0">
            <button type="button" class="close" data-dismiss="modal" data-planning-cancel-edit
                aria-label="Close">×</button>
            <div class="modal-header mb-1">
                <h5 class="modal-title" id="exampleModalLabel">Tambah Data</h5>
            </div>
            <div class="modal-body flex-grow-1">
                <div class="form-group hidden">
                    <label class="form-label" for="basic-icon-default-fullname">Proyek</label>
                    <input type="hidden" class="form-control" id="planning_points" readonly name="points" value="" />
                    <input type="hidden" class="form-control" id="rotation" readonly name="rotation" value="" />
                    <input type="hidden" class="form-control id_kavling" readonly name="id_kavling" value="" />
                    <input type="hidden" class="form-control" id="nama_proyek" readonly name="nama_proyek"
                        placeholder="ASI" />
                    <input type="hidden" name="id_proyek" id="id_proyek">
                </div>
                <div class="form-group">
                    <label class="form-label" for="basic-icon-default-post">Jenis</label>
                    <select id="id_jenis" name="id_jenis" class="select2 id_jenis custom-select">
                        <option value=""> - </option>
                        <option value="kavling">Kavling</option>
                        <option value="jalan">Jalan</option>
                        <option value="fasos">Fasos</option>
                        <option value="rth">RTH</option>
                        <option value="ruko">RUKO</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="basic-icon-default-post">Cluster</label>
                    <select id="id_cluster" name="id_cluster" class="select2 id_cluster custom-select"></select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="basic-icon-default-post">Jalan</label>
                    <select disabled id="id_jalan" name="id_jalan" class="select id_jalan 2custom-select"></select>
                </div>
                <div class="form-group" id="simplify-rect-container" style="display:none; background: #f8f8f8; padding: 10px; border-radius: 4px; border: 1px solid #ddd;">
                    <label class="form-label font-weight-bold"><i class="fa fa-magic"></i> Perataan Bentuk Kavling</label>
                    <p class="small text-muted mb-1">Gunakan fitur ini untuk merapikan hasil seleksi magic wand menjadi kotak presisi (rect) dan menentukan arah depan kavling.</p>
                    <button type="button" id="btn-simplify-rect" class="btn btn-sm btn-outline-primary mb-1 w-100">Sederhanakan ke Rect</button>
                    
                    <div id="rotation-ui" class="mt-2" style="background: #f8f9fa; padding: 10px; border-radius: 5px; border: 1px solid #dee2e6;">
                        <label class="form-label mb-1">Arah Fasad (Depan):</label>
                        <div class="d-flex align-items-center">
                            <div style="width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; background: #e9ecef; border-radius: 50%; margin-right: 10px;">
                                <i id="rotation-icon" class="fa fa-arrow-right" style="font-size: 1.2rem; transform: rotate(0deg); transition: transform 0.3s;"></i>
                            </div>
                            <input type="number" id="ui-rotation" class="form-control form-control-sm mr-2" value="" placeholder="Derajat" style="width:80px; background-color: #fff;">
                            <button type="button" id="btn-ubah-fasad" class="btn btn-sm btn-outline-info"><i class="fa fa-location-arrow"></i> Ubah Arah Fasad</button>
                        </div>
                    </div>
                </div>
                <hr>
                <span>Luas di Lapangan : <br>
                    <span class='t_luas_produksi'></span>
                </span>
                <br>
                <br>
                <span>Luas di Sertifikat : <br>
                    <span class='t_luas_legal'></span>
                </span>
                <hr>
                <div class="form-group">
                    <label class="form-label" for="f_luas">Luas</label>
                    <input type="text" class="form-control" id="f_luas" name="f_luas" value="" placeholder="90" />
                </div>

                <!-- kavling -->
                <div id="div_kavling" class="h">
                    <div class="form-group">
                        <label class="form-label" for="basic-icon-default-fullname">No Rumah </label>
                        <input type="text" class="form-control" id="no_kavling" name="no_kavling" value=""
                            placeholder="31" />
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="id_tipe">Tipe <small class="text-muted">(Opsional)</small></label>
                        <select id="id_tipe" name="id_tipe" class="select2 id_tipe custom-select"></select>
                        <div id="planning-tipe-preview" class="planning-tipe-preview" hidden aria-live="polite"></div>
                        <div id="planning-batch-tipe-note" class="planning-batch-tipe-note" hidden>
                            <i class="fas fa-info-circle mr-25"></i>
                            <span>Perubahan tipe atau catatan tipe akan diterapkan ke seluruh kavling terpilih.</span>
                        </div>
                        <div id="div_tipe_manual" class="planning-tipe-manual-box">
                            <label class="form-label" for="tipe_manual">Rencana / Catatan Tipe Dipasarkan</label>
                            <input type="text" class="form-control" id="tipe_manual" name="tipe_manual" maxlength="255"
                                placeholder="Contoh: Rencana Tipe 45/90 atau Ruko 2 Lantai" />
                            <small class="planning-tipe-manual-help">
                                Hanya digunakan saat master Tipe belum dipilih (otomatis disembunyikan saat Tipe dipilih).
                            </small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="basic-icon-default-post">Kategori Kavling</label>
                        <select id="status_tanah" name="status_tanah" class="select2 custom-select"
                            placeholder="standar/kelebihan tanah">
                            <option value="Standar">Standar</option>
                            <option value="Kelebihan Tanah">Kelebihan Tanah</option>
                        </select>
                    </div>
                </div>

                <!-- Fasos -->
                <div id="div_fasos" class="h">
                    <div class="form-group">
                        <label for="f_nama">Nama</label>
                        <input type="text" class="form-control" id="f_nama" name="f_nama" value=""
                            placeholder="FASUM/SOS" />
                    </div>
                </div>

                <!-- luas -->
                <!-- <div class="div_luas" class="h">
                    </div> -->

                <!-- jalan -->
                <div id="div_jalan" class="h">
                    <div class="form-group">
                        <label for="f_planning_keterangan">Keterangan</label>
                        <textarea class="form-control" id="f_planning_keterangan" name="f_planning_keterangan" rows="3"
                            placeholder="Keterangan"></textarea>
                    </div>
                    <input type="hidden" id="planning_arah_points" name="arah_points" value="" />
                    <div id="planning-arah-jalan-box" class="planning-arah-jalan-box" hidden>
                        <div class="divider divider-left mb-75">
                            <div class="divider-text">Arah Jalan (Titik Awal &rarr; Akhir)</div>
                        </div>
                        <div class="planning-arah-status-row">
                            <span class="planning-arah-status-label">Status Arah:</span>
                            <span id="planning-arah-status" class="planning-arah-status-badge is-empty">Belum ditentukan</span>
                        </div>
                        <p class="planning-arah-help">
                            Tentukan arah progres jalan dari titik <strong>Awal (0%)</strong> menuju <strong>Akhir (100%)</strong> untuk pemetaan segmen produksi.
                        </p>
                        <div class="planning-arah-actions">
                            <button type="button" id="btn-planning-set-arah" class="btn btn-primary btn-sm planning-arah-btn-primary">
                                <i class="fas fa-route mr-25"></i>Tentukan Arah di Kanvas
                            </button>
                            <div class="planning-arah-secondary-actions">
                                <button type="button" id="btn-planning-auto-arah" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-magic mr-25"></i>Auto dari Poligon
                                </button>
                                <button type="button" id="btn-planning-reverse-arah" class="btn btn-outline-secondary btn-sm" disabled>
                                    <i class="fas fa-exchange-alt mr-25"></i>Balik Arah
                                </button>
                                <button type="button" id="btn-planning-reset-arah" class="btn btn-outline-danger btn-sm" disabled>
                                    <i class="fas fa-undo mr-25"></i>Reset
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <button id="pindah_lokasi_btn" onclick="pindah_kavling()" type="button"
                    class="btn btn-outline-primary btn-block waves-effect">Pindah Lokasi</button>



                <div class="form-group">
                    <label class="form-label" for="basic-icon-default-fullname">*catatan: gunakan titik koma ";" untuk
                        pemisah nomor rumah jika akan input rumah lebih dari 1 kavling sekaligus</label>
                </div>
            </div>
            <div class="planning-modal-actions">
                <button id="add-form-btn" type="button" class="btn btn-primary data-submit"
                    onclick="add_kavling()">Simpan</button>
                <button type="reset" class="btn btn-outline-secondary" data-dismiss="modal"
                    data-planning-cancel-edit>Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Lightbox Preview Gambar Master Tipe -->
<div class="modal fade" id="modal-planning-tipe-image" tabindex="-1" role="dialog"
    aria-labelledby="modal-planning-tipe-image-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-planning-tipe-image-title">
                    <span class="planning-lightbox-icon"><i class="fas fa-image"></i></span>
                    <span id="planning-tipe-image-title">Preview Gambar Tipe</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="planning-lightbox-stage">
                    <img id="planning-tipe-image-img" class="planning-lightbox-img" src="" alt="Preview Gambar Tipe">
                </div>
            </div>
            <div class="modal-footer">
                <a id="planning-tipe-image-newtab" href="#" target="_blank" rel="noopener noreferrer"
                    class="btn btn-primary btn-sm planning-lightbox-newtab">
                    <i class="fas fa-external-link-alt mr-25"></i>Buka Tab Baru
                </a>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/js/siteplan/planning.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/siteplan/planning.js') ?>"></script>

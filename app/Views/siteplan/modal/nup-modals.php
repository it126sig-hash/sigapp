<?php if (!defined('SIGAPP_SITEPLAN_NUP_CSS_LOADED')): define('SIGAPP_SITEPLAN_NUP_CSS_LOADED', true); ?>
<link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/siteplan-nup.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/siteplan-nup.css') ?>">
<?php endif; ?>

<!-- Modal Daftar NUP (Quick Access dari Siteplan & Posisi Konsumen) -->
<div class="modal fade text-left" id="modal-daftar-nup" tabindex="-1" role="dialog" aria-labelledby="modalDaftarNupLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center mb-0" id="modalDaftarNupLabel" style="gap:.65rem;">
          <span class="nup-title-icon"><i class="fas fa-list-ol"></i></span>
          <span>
            <span class="d-block font-weight-bold text-dark">Daftar Konsumen NUP</span>
            <small class="d-block text-muted font-weight-normal">Nomor Urut Pemesanan (konsumen booking belum memilih kavling)</small>
          </span>
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="card mb-0">
          <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-1" style="gap: .75rem;">
              <div class="input-group" style="max-width: 380px;">
                <div class="input-group-prepend">
                  <span class="input-group-text"><i class="fa fa-search"></i></span>
                </div>
                <input type="text" id="modal-nup-search" class="form-control" placeholder="Cari nama konsumen, NIK, HP, sales, catatan...">
                <div class="input-group-append">
                  <button type="button" class="btn btn-outline-primary" id="btn-refresh-modal-nup" onclick="window.SIGAPP_NUP && window.SIGAPP_NUP.reloadAll()" title="Refresh Data NUP">
                    <i class="fa fa-sync-alt"></i>
                  </button>
                </div>
              </div>
              <div class="d-flex align-items-center" style="gap: .5rem;">
                <?php if (in_groups(['1', '3', '4', '8'])): ?>
                  <button type="button" class="btn btn-primary btn-sm" onclick="window.SIGAPP_NUP && window.SIGAPP_NUP.openFormModal()">
                    <i class="fa fa-plus mr-25"></i> Input Konsumen NUP
                  </button>
                <?php endif; ?>
              </div>
            </div>

            <div class="table-responsive">
              <table class="table table-hover table-bordered compact mb-0" id="table-modal-daftar-nup">
                <thead>
                  <tr>
                    <th style="width: 44px;">No</th>
                    <th style="width: 105px;">No NUP</th>
                    <th style="width: 125px;">Aksi</th>
                    <th>Tgl Booking &amp; Sales</th>
                    <th>Konsumen</th>
                    <th>Total Sudah Bayar</th>
                    <th>Catatan NUP</th>
                    <th>Berkas</th>
                  </tr>
                </thead>
                <tbody id="tbody-modal-daftar-nup">
                  <tr>
                    <td colspan="8" class="text-center text-muted py-2">Memuat data NUP...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Form Input / Edit NUP -->
<div class="modal fade text-left" id="modal-form-nup" tabindex="-1" role="dialog" aria-labelledby="modalFormNupLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center mb-0" id="modalFormNupLabel" style="gap:.65rem;">
          <span class="nup-title-icon"><i class="fas fa-user-plus"></i></span>
          <span>
            <span class="d-block font-weight-bold text-dark" id="modal-form-nup-title">Input Konsumen NUP Baru</span>
            <small class="d-block text-muted font-weight-normal">Pencatatan data booking fee dan identitas konsumen NUP</small>
          </span>
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <form id="form-nup" enctype="multipart/form-data" onsubmit="return false;">
          <input type="hidden" name="id_mkdt" id="nup-id_mkdt" value="">
          <input type="hidden" name="id_konsumen" id="nup-id_konsumen" value="">
          <input type="hidden" name="id_proyek" id="nup-id_proyek" value="">
          <input type="hidden" name="id_calon_konsumen" id="nup-id_calon_konsumen" value="">

          <div class="alert alert-primary p-1 mb-1">
            <div class="d-flex align-items-center">
              <i class="fas fa-info-circle font-medium-3 mr-75"></i>
              <div>
                <strong>Status NUP (Nomor Urut Pemesanan):</strong> Konsumen sudah membayar <em>Booking Fee</em> pada proyek aktif namun belum memilih kavling spesifik. Pembayaran Booking Fee akan langsung tercatat di keuangan proyek.
              </div>
            </div>
          </div>

          <!-- Bagian 1: Data Booking NUP & Catatan -->
          <div class="card border mb-1">
            <div class="card-header bg-light py-75">
              <h5 class="card-title mb-0"><i class="fas fa-receipt text-primary mr-50"></i> 1. Data Booking Fee & Catatan NUP (Wajib)</h5>
            </div>
            <div class="card-body pt-1 pb-50">
              <div class="row">
                <div class="col-md-3 mb-1">
                  <label class="font-weight-bold" for="nup-no_nup">No NUP <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="nup-no_nup" name="no_nup" placeholder="Contoh: NUP-001, NUP-01" required>
                  <small class="text-muted">Diisi manual</small>
                </div>
                <div class="col-md-3 mb-1">
                  <label class="font-weight-bold" for="nup-booking_tgl">Tanggal Booking <span class="text-danger">*</span></label>
                  <input type="date" class="form-control" id="nup-booking_tgl" name="booking_tgl" required value="<?= date('Y-m-d') ?>">
                  <small class="text-muted" id="nup-booking-lock-hint" style="display:none;"></small>
                </div>
                <div class="col-md-3 mb-1">
                  <label class="font-weight-bold" for="nup-booking_fee">Nominal Booking Fee (Rp) <span class="text-danger">*</span></label>
                  <input type="text" class="form-control numeral-mask" id="nup-booking_fee" name="booking_fee" placeholder="Contoh: 1,000,000" required>
                </div>
                <div class="col-md-3 mb-1">
                  <label class="font-weight-bold" for="nup-file_nup">Lampiran Berkas NUP</label>
                  <div class="custom-file">
                    <input type="file" class="custom-file-input" id="nup-file_nup" name="file_nup" accept=".pdf,.jpg,.jpeg,.png">
                    <label class="custom-file-label" for="nup-file_nup">Pilih file...</label>
                  </div>
                  <div id="nup-preview-file_nup" class="mt-25"></div>
                </div>
                <div class="col-12 mb-1">
                  <label class="font-weight-bold" for="nup-catatan_nup">Catatan NUP <span class="text-danger">*</span></label>
                  <textarea class="form-control" id="nup-catatan_nup" name="catatan_nup" rows="2" placeholder="Masukkan catatan pemesanan NUP, preferensi blok/tipe rumah, atau keterangan booking..." required></textarea>
                </div>
              </div>
            </div>
          </div>

          <!-- Bagian 2: Data Identitas Konsumen & Lampiran KTP/NPWP -->
          <div class="card border mb-1">
            <div class="card-header bg-light py-75">
              <h5 class="card-title mb-0"><i class="fas fa-id-card text-primary mr-50"></i> 2. Identitas Konsumen & Dokumen (KTP / NPWP)</h5>
            </div>
            <div class="card-body pt-1 pb-50">
              <div class="row">
                <div class="col-md-4 mb-1">
                  <label class="font-weight-bold" for="nup-nama_konsumen">Nama Lengkap Konsumen <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="nup-nama_konsumen" name="nama_konsumen" placeholder="Nama sesuai KTP" required>
                </div>
                <div class="col-md-4 mb-1">
                  <label class="font-weight-bold" for="nup-nik_konsumen">NIK KTP</label>
                  <input type="text" class="form-control" id="nup-nik_konsumen" name="nik_konsumen" placeholder="16 digit NIK" maxlength="20">
                </div>
                <div class="col-md-4 mb-1">
                  <label class="font-weight-bold" for="nup-npwp_konsumen">NPWP</label>
                  <input type="text" class="form-control" id="nup-npwp_konsumen" name="npwp_konsumen" placeholder="Nomor NPWP" maxlength="25">
                </div>

                <div class="col-md-6 mb-1">
                  <label class="font-weight-bold" for="nup-hp_konsumen">No. HP / WhatsApp</label>
                  <input type="text" class="form-control" id="nup-hp_konsumen" name="hp_konsumen" placeholder="08xxxxxxxxxx atau 08xxx / 08xxx">
                </div>
                <div class="col-md-6 mb-1">
                  <label class="font-weight-bold" for="nup-email_konsumen">Email Konsumen</label>
                  <input type="email" class="form-control" id="nup-email_konsumen" name="email_konsumen" placeholder="nama@email.com">
                </div>
                <div class="col-md-6 mb-1">
                  <label class="font-weight-bold" for="nup-sales_select">Nama Sales / Marketing</label>
                  <div class="d-flex align-items-center" style="gap: .35rem;">
                    <div class="flex-grow-1" style="min-width: 0;">
                      <select class="form-control" id="nup-sales_select" name="nup-sales_select">
                        <option value=""></option>
                      </select>
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm text-nowrap" id="btn-nup-quick-add-sales" title="Tambah Master Sales Baru">
                      <i class="fa fa-plus mr-25"></i>Tambah Sales
                    </button>
                  </div>
                  <input type="hidden" id="nup-id_sales" name="id_sales" value="">
                  <input type="hidden" id="nup-sales" name="sales" value="">
                </div>
                <div class="col-md-6 mb-1">
                  <label class="font-weight-bold" for="nup-keterangan_sales">Keterangan Sales (cth: DEVOY)</label>
                  <input type="text" class="form-control" id="nup-keterangan_sales" name="keterangan_sales" placeholder="Keterangan Sales (cth: DEVOY)">
                </div>

                <div class="col-md-6 mb-1">
                  <label class="font-weight-bold" for="nup-alamat_konsumen">Alamat Sesuai KTP</label>
                  <textarea class="form-control" id="nup-alamat_konsumen" name="alamat_konsumen" rows="2" placeholder="Alamat lengkap sesuai KTP"></textarea>
                </div>
                <div class="col-md-6 mb-1">
                  <label class="font-weight-bold" for="nup-alamat_surat">Alamat Surat Menyurat / Domisili</label>
                  <textarea class="form-control" id="nup-alamat_surat" name="alamat_surat" rows="2" placeholder="Alamat domisili saat ini"></textarea>
                </div>

                <div class="col-md-4 mb-1">
                  <label class="font-weight-bold" for="nup-file_ktp">Lampiran File KTP</label>
                  <div class="custom-file">
                    <input type="file" class="custom-file-input" id="nup-file_ktp" name="file_ktp" accept=".pdf,.jpg,.jpeg,.png">
                    <label class="custom-file-label" for="nup-file_ktp">Pilih file KTP...</label>
                  </div>
                  <div id="nup-preview-file_ktp" class="mt-25"></div>
                </div>
                <div class="col-md-4 mb-1">
                  <label class="font-weight-bold" for="nup-file_npwp">Lampiran File NPWP</label>
                  <div class="custom-file">
                    <input type="file" class="custom-file-input" id="nup-file_npwp" name="file_npwp" accept=".pdf,.jpg,.jpeg,.png">
                    <label class="custom-file-label" for="nup-file_npwp">Pilih file NPWP...</label>
                  </div>
                  <div id="nup-preview-file_npwp" class="mt-25"></div>
                </div>
                <div class="col-md-4 mb-1">
                  <label class="font-weight-bold" for="nup-file_data_diri">Lampiran Data Diri Lainnya</label>
                  <div class="custom-file">
                    <input type="file" class="custom-file-input" id="nup-file_data_diri" name="file_data_diri" accept=".pdf,.jpg,.jpeg,.png">
                    <label class="custom-file-label" for="nup-file_data_diri">Pilih file...</label>
                  </div>
                  <div id="nup-preview-file_data_diri" class="mt-25"></div>
                </div>
              </div>
            </div>
          </div>

          <!-- Bagian 3: Pekerjaan & Data Pasangan -->
          <div class="card border mb-1">
            <div class="card-header bg-light py-75 d-flex justify-content-between align-items-center" data-toggle="collapse" data-target="#nup-collapse-extra" style="cursor:pointer;">
              <h5 class="card-title mb-0"><i class="fas fa-briefcase text-primary mr-50"></i> 3. Data Pekerjaan, Instansi & Pasangan (Klik untuk buka/tutup)</h5>
              <i class="fas fa-chevron-down"></i>
            </div>
            <div id="nup-collapse-extra" class="collapse show">
              <div class="card-body pt-1 pb-50">
                <div class="row">
                  <div class="col-md-3 mb-1">
                    <label for="nup-pekerjaan">Pekerjaan</label>
                    <select class="form-control" id="nup-pekerjaan" name="pekerjaan">
                      <option value="Pegawai">Pegawai</option>
                      <option value="Wiraswasta">Wiraswasta</option>
                      <option value="Profesional">Profesional</option>
                    </select>
                  </div>
                  <div class="col-md-3 mb-1">
                    <label for="nup-nama_instansi">Nama Instansi / Perusahaan</label>
                    <input type="text" class="form-control" id="nup-nama_instansi" name="nama_instansi">
                  </div>
                  <div class="col-md-3 mb-1">
                    <label for="nup-bidang_pekerjaan">Bidang Pekerjaan</label>
                    <input type="text" class="form-control" id="nup-bidang_pekerjaan" name="bidang_pekerjaan">
                  </div>
                  <div class="col-md-3 mb-1">
                    <label for="nup-lama_bekerja">Lama Bekerja</label>
                    <input type="text" class="form-control" id="nup-lama_bekerja" name="lama_bekerja">
                  </div>

                  <div class="col-md-4 mb-1">
                    <label for="nup-tel_instansi">No. Telp Instansi</label>
                    <input type="text" class="form-control" id="nup-tel_instansi" name="tel_instansi">
                  </div>
                  <div class="col-md-4 mb-1">
                    <label for="nup-email_instansi">Email Instansi</label>
                    <input type="email" class="form-control" id="nup-email_instansi" name="email_instansi">
                  </div>
                  <div class="col-md-4 mb-1">
                    <label for="nup-alamat_instansi">Alamat Instansi</label>
                    <input type="text" class="form-control" id="nup-alamat_instansi" name="alamat_instansi">
                  </div>

                  <div class="col-md-3 mb-1">
                    <label for="nup-status_pernikahan">Status Pernikahan</label>
                    <select class="form-control" id="nup-status_pernikahan" name="status_pernikahan">
                      <option value="Belum Menikah">Belum Menikah</option>
                      <option value="Menikah">Menikah</option>
                    </select>
                  </div>
                  <div class="col-md-3 mb-1">
                    <label for="nup-nama_pasangan">Nama Pasangan</label>
                    <input type="text" class="form-control" id="nup-nama_pasangan" name="nama_pasangan">
                  </div>
                  <div class="col-md-3 mb-1">
                    <label for="nup-nik_pasangan">NIK Pasangan</label>
                    <input type="text" class="form-control" id="nup-nik_pasangan" name="nik_pasangan">
                  </div>
                  <div class="col-md-3 mb-1">
                    <label for="nup-hp_pasangan">No. HP Pasangan</label>
                    <input type="text" class="form-control" id="nup-hp_pasangan" name="hp_pasangan">
                  </div>

                  <div class="col-md-4 mb-1">
                    <label for="nup-status_pekerjaan_pasangan">Pekerjaan Pasangan</label>
                    <select class="form-control" id="nup-status_pekerjaan_pasangan" name="status_pekerjaan_pasangan">
                      <option value="Tidak Bekerja">Tidak Bekerja</option>
                      <option value="Pegawai">Pegawai</option>
                      <option value="Wiraswasta">Wiraswasta</option>
                      <option value="Profesional">Profesional</option>
                    </select>
                  </div>
                  <div class="col-md-4 mb-1">
                    <label for="nup-instansi_pasangan">Instansi Pasangan</label>
                    <input type="text" class="form-control" id="nup-instansi_pasangan" name="instansi_pasangan">
                  </div>
                  <div class="col-md-4 mb-1">
                    <label for="nup-no_spptb">No. SPPTB (Jika sudah ada)</label>
                    <input type="text" class="form-control" id="nup-no_spptb" name="no_spptb">
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Bagian 4: Riwayat Kavling pada NUP ini -->
          <div class="card border mb-0" id="nup-form-history-card" style="display:none;">
            <div class="card-header bg-light py-75">
              <h5 class="card-title mb-0"><i class="fas fa-history text-primary mr-50"></i> Riwayat Kavling & Perpindahan</h5>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                  <thead class="thead-light">
                    <tr>
                      <th>No</th>
                      <th>Aksi</th>
                      <th>Dari Kavling</th>
                      <th>Ke Kavling</th>
                      <th>Sudah Bayar</th>
                      <th>Catatan & Berkas</th>
                      <th>Waktu / Oleh</th>
                    </tr>
                  </thead>
                  <tbody id="nup-form-history-tbody"></tbody>
                </table>
              </div>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="btn-submit-form-nup" onclick="window.SIGAPP_NUP && window.SIGAPP_NUP.submitForm()">
          <i class="fas fa-save mr-50"></i> Simpan Data NUP
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Batal NUP -->
<div class="modal fade text-left" id="modal-batal-nup" tabindex="-1" role="dialog" aria-labelledby="modalBatalNupLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center mb-0" id="modalBatalNupLabel" style="gap:.65rem;">
          <span class="nup-title-icon nup-title-icon-danger"><i class="fas fa-ban"></i></span>
          <span>
            <span class="d-block font-weight-bold text-dark">Batalkan Konsumen NUP</span>
            <small class="d-block text-muted font-weight-normal">Catat alasan pembatalan NUP, status pengembalian dana, dan lampiran surat batal</small>
          </span>
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <form id="form-batal-nup" enctype="multipart/form-data" onsubmit="return false;">
          <input type="hidden" name="id_mkdt" id="batal-nup-id_mkdt" value="">

          <div class="card mb-1">
            <div class="card-body py-75 px-1">
              <div class="row">
                <div class="col-md-4 mb-50 mb-md-0">
                  <div class="info-row mb-0">
                    <span class="info-label d-block">No NUP</span>
                    <span class="info-value text-primary" id="batal-nup-info-no_nup">-</span>
                  </div>
                </div>
                <div class="col-md-4 mb-50 mb-md-0">
                  <div class="info-row mb-0">
                    <span class="info-label d-block">Nama Konsumen</span>
                    <span class="info-value" id="batal-nup-info-konsumen">-</span>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="info-row mb-0">
                    <span class="info-label d-block">Total Sudah Bayar</span>
                    <span class="info-value text-success" id="batal-nup-info-bayar">Rp 0</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="card mb-0">
            <div class="card-body">
              <div class="divider divider-left mt-0">
                <div class="divider-text">Detail Pembatalan NUP</div>
              </div>

              <div class="form-group">
                <label class="font-weight-bold" for="batal-nup-keterangan_batal">Keterangan / Alasan Batal <span class="text-danger">*</span></label>
                <textarea class="form-control" id="batal-nup-keterangan_batal" name="keterangan_batal" rows="3" placeholder="Jelaskan alasan pembatalan NUP oleh konsumen atau internal..." required></textarea>
              </div>

              <div class="divider divider-left">
                <div class="divider-text">Pengembalian Dana ke Konsumen</div>
              </div>

              <div class="form-group">
                <label class="font-weight-bold d-block">Status Refund</label>
                <div class="nup-refund-group">
                  <div class="custom-control custom-radio">
                    <input type="radio" class="custom-control-input" id="batal-nup-perlu_refund_0" name="perlu_refund" value="0" checked>
                    <label class="custom-control-label font-weight-bold" for="batal-nup-perlu_refund_0">Tidak Perlu Refund</label>
                  </div>
                  <div class="custom-control custom-radio">
                    <input type="radio" class="custom-control-input" id="batal-nup-perlu_refund_1" name="perlu_refund" value="1">
                    <label class="custom-control-label font-weight-bold text-warning" for="batal-nup-perlu_refund_1">Perlu Refund</label>
                  </div>
                </div>
                <small class="text-muted">Status ini akan ditampilkan pada daftar Posisi Konsumen Batal.</small>
              </div>

              <div class="divider divider-left">
                <div class="divider-text">Lampiran Surat Batal (Opsional)</div>
              </div>

              <div class="form-group mb-0">
                <div class="nup-dropzone" id="batal-nup-dropzone">
                  <input type="file" class="nup-dropzone-input" id="batal-nup-surat_batal" name="surat_batal" accept=".pdf,.jpg,.jpeg,.png">
                  <div class="nup-dropzone-content">
                    <i class="fas fa-cloud-upload-alt nup-dropzone-icon"></i>
                    <div class="font-weight-bold">Klik atau seret file surat batal ke sini</div>
                    <small class="text-muted">Format: PDF, JPG, JPEG, PNG (Opsional)</small>
                  </div>
                </div>
                <div id="batal-nup-surat-preview" class="mt-75"></div>
              </div>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-danger" id="btn-submit-batal-nup" onclick="window.SIGAPP_NUP && window.SIGAPP_NUP.submitCancelNup()">
          <i class="fas fa-ban mr-50"></i> Batalkan NUP
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tarik Konsumen Aktif ke NUP -->
<div class="modal fade text-left" id="modal-tarik-nup" tabindex="-1" role="dialog" aria-labelledby="modalTarikNupLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center mb-0" id="modalTarikNupLabel" style="gap:.65rem;">
          <span class="nup-title-icon nup-title-icon-warning"><i class="fas fa-undo-alt"></i></span>
          <span>
            <span class="d-block font-weight-bold text-dark">Penarikan Konsumen Aktif ke Daftar NUP</span>
            <small class="d-block text-muted font-weight-normal">Kavling dikosongkan dan data pembayaran konsumen tetap tersimpan</small>
          </span>
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="card mb-0">
          <div class="card-body">
            <form id="form-tarik-nup" enctype="multipart/form-data" onsubmit="return false;">
              <input type="hidden" name="id_mkdt" id="tarik-nup-id_mkdt" value="">
              <input type="hidden" name="id_kavling" id="tarik-nup-id_kavling" value="">

              <div class="alert alert-warning p-1 mb-1">
                <div class="font-weight-bold mb-25"><i class="fas fa-exclamation-triangle mr-50"></i> Konsekuensi Penarikan ke NUP:</div>
                <ul class="mb-0 pl-1">
                  <li>Status konsumen dipindahkan ke <strong>Daftar NUP</strong> pada proyek ini.</li>
                  <li>Seluruh <strong>data konsumen, rincian harga, dan nominal yang sudah dibayar tetap tersimpan utuh</strong>.</li>
                  <li>Status kavling saat ini di Siteplan akan menjadi <strong>Kosong (Tanpa Konsumen)</strong> dan siap dipilih konsumen lain.</li>
                  <li>Riwayat kavling yang pernah dipilih konsumen ini akan tercatat otomatis.</li>
                </ul>
              </div>

              <div class="card bg-light border mb-1">
                <div class="card-body py-75 px-1">
                  <div class="row">
                    <div class="col-md-4">
                      <small class="text-muted d-block">Nama Konsumen</small>
                      <strong id="tarik-nup-info-konsumen">-</strong>
                    </div>
                    <div class="col-md-4">
                      <small class="text-muted d-block">Kavling Saat Ini</small>
                      <strong id="tarik-nup-info-kavling" class="text-primary">-</strong>
                    </div>
                    <div class="col-md-4">
                      <small class="text-muted d-block">Total Nominal Sudah Masuk</small>
                      <strong id="tarik-nup-info-bayar" class="text-success">Rp 0</strong>
                    </div>
                  </div>
                </div>
              </div>

              <div class="form-group">
                <label class="font-weight-bold" for="tarik-nup-no_nup">No NUP <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="tarik-nup-no_nup" name="no_nup" placeholder="Contoh: NUP-001, NUP-01" required>
                <small class="text-muted">Diisi manual</small>
              </div>

              <div class="form-group">
                <label class="font-weight-bold" for="tarik-nup-catatan">Catatan / Alasan Penarikan ke NUP <span class="text-danger">*</span></label>
                <textarea class="form-control" id="tarik-nup-catatan" name="catatan_nup" rows="3" placeholder="Jelaskan kendala teknis / alasan konsumen ditarik kembali ke NUP..." required></textarea>
              </div>

              <div class="form-group mb-0">
                <label class="font-weight-bold" for="tarik-nup-file">Lampiran Dokumen / Bukti Pendukung (Opsional)</label>
                <div class="custom-file">
                  <input type="file" class="custom-file-input" id="tarik-nup-file" name="file_nup" accept=".pdf,.jpg,.jpeg,.png">
                  <label class="custom-file-label" for="tarik-nup-file">Pilih file pendukung...</label>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-warning" id="btn-submit-tarik-nup" onclick="window.SIGAPP_NUP && window.SIGAPP_NUP.submitPullToNup()">
          <i class="fas fa-undo-alt mr-50"></i> Tarik ke NUP & Kosongkan Kavling
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Pilih Kavling Tujuan (Digunakan untuk Aktifkan NUP & Pindah Kavling) -->
<div class="modal fade text-left" id="modal-pilih-kavling-nup" tabindex="-1" role="dialog" aria-labelledby="modalPilihKavlingNupLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center mb-0" id="modalPilihKavlingNupLabel" style="gap:.65rem;">
          <span class="nup-title-icon"><i class="fas fa-exchange-alt"></i></span>
          <span>
            <span class="d-block font-weight-bold text-dark" id="pilih-kavling-modal-title">Pilih Kavling Tujuan</span>
            <small class="d-block text-muted font-weight-normal">Pilih unit kavling kosong untuk aktivasi NUP atau pindah kavling</small>
          </span>
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="card mb-0">
          <div class="card-body">
            <input type="hidden" id="pilih-kavling-mode" value="AKTIFKAN_NUP">
            <input type="hidden" id="pilih-kavling-id_mkdt" value="">
            <input type="hidden" id="pilih-kavling-from_id_kavling" value="">
            <input type="hidden" id="pilih-kavling-last_id_kavling" value="">

            <div class="alert alert-info p-1 mb-1" id="pilih-kavling-alert-desc">
              Pilih kavling tujuan yang masih kosong. Kavling yang sudah memiliki konsumen aktif ditampilkan <strong>berwarna merah dan tidak dapat dipilih</strong>. Setelah memilih kavling, form <strong>Isi Data Konsumen</strong> akan terbuka otomatis dengan seluruh data sebelumnya sudah terisi.
            </div>

            <div class="card bg-light border mb-1">
              <div class="card-body py-75 px-1">
                <div class="row">
                  <div class="col-md-4">
                    <small class="text-muted d-block">Nama Konsumen</small>
                    <strong id="pilih-kavling-info-konsumen">-</strong>
                  </div>
                  <div class="col-md-4">
                    <small class="text-muted d-block">Asal / Kavling Sebelumnya</small>
                    <strong id="pilih-kavling-info-asal">-</strong>
                  </div>
                  <div class="col-md-4">
                    <small class="text-muted d-block">Nominal Pembayaran Tersimpan</small>
                    <strong id="pilih-kavling-info-bayar" class="text-success">Rp 0</strong>
                  </div>
                </div>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group col-md-5">
                <label class="font-weight-bold" for="filter-kavling-hargajual-nup">Filter Status Harga Jual</label>
                <select id="filter-kavling-hargajual-nup" class="form-control">
                  <option value="sudah" selected>Sudah Diset Harga Jual (Siap Dipasarkan)</option>
                  <option value="semua">Semua Kavling (Sudah &amp; Belum Ada Harga)</option>
                  <option value="belum">Belum Diset Harga Jual</option>
                </select>
              </div>
              <div class="form-group col-md-7">
                <label class="font-weight-bold" for="select-target-kavling-nup">Pilih Kavling Tujuan (Nama Jalan &amp; No. Kavling) <span class="text-danger">*</span></label>
                <select id="select-target-kavling-nup" class="form-control" style="width: 100%;"></select>
              </div>
            </div>
            <div class="mb-1" style="margin-top: -0.5rem;">
              <small class="text-muted d-block">
                <span class="text-danger font-weight-bold"><i class="fa fa-circle"></i> Merah (Disabled):</span> Sudah ada konsumen aktif &nbsp;|&nbsp;
                <span class="text-success font-weight-bold"><i class="fa fa-circle"></i> Tersedia:</span> Kosong &amp; dapat dipilih &nbsp;|&nbsp;
                <span class="text-primary font-weight-bold"><i class="fa fa-tag"></i> Harga Jual:</span> Wajib diset untuk membuka Form Isi Data Konsumen
              </small>
            </div>

            <div class="form-group" id="group-pindah-kavling-surat">
              <label class="font-weight-bold" for="pindah-kavling-file">Lampiran Surat Pindah Kavling / Dokumen Pendukung</label>
              <div class="custom-file">
                <input type="file" class="custom-file-input" id="pindah-kavling-file" accept=".pdf,.jpg,.jpeg,.png">
                <label class="custom-file-label" for="pindah-kavling-file">Pilih file surat pindah...</label>
              </div>
              <small class="text-muted">File surat pindah akan otomatis disertakan saat Anda menyimpan Form Isi Data Konsumen.</small>
            </div>

            <div class="form-group mb-0">
              <label class="font-weight-bold" for="pindah-kavling-catatan">Catatan Pindah Kavling / Aktivasi NUP</label>
              <textarea class="form-control" id="pindah-kavling-catatan" rows="2" placeholder="Masukkan catatan perpindahan atau aktivasi kavling..."></textarea>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="btn-proceed-pilih-kavling" onclick="window.SIGAPP_NUP && window.SIGAPP_NUP.proceedToIsiDataKonsumen()">
          <i class="fas fa-arrow-right mr-50"></i> Lanjutkan ke Form Isi Data Konsumen
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Daftar Request Calon Konsumen (MKDT & Admin) -->
<div class="modal fade text-left" id="modal-request-calon-konsumen" tabindex="-1" role="dialog" aria-labelledby="modalRequestCalonKonsumenLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center mb-0" id="modalRequestCalonKonsumenLabel" style="gap:.65rem;">
          <span class="rck-title-icon"><i class="fas fa-user-clock"></i></span>
          <span>
            <span class="d-block font-weight-bold text-dark">Request Calon Konsumen</span>
            <small class="d-block text-muted font-weight-normal">Pengajuan penarikan calon konsumen dari Sales ke NUP / Data Konsumen</small>
          </span>
        </h5>
        <div class="d-flex align-items-center ml-auto" style="gap:.5rem;">
          <span id="modal-rck-pending-badge" class="badge badge-warning badge-pill">0 Pending</span>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
      </div>
      <div class="modal-body">
        <div class="card mb-0">
          <div class="card-body">
            <div class="divider divider-left mt-0">
              <div class="divider-text">Daftar Request Pending</div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-1" style="gap:.75rem;">
              <div class="input-group" style="max-width: 380px;">
                <div class="input-group-prepend">
                  <span class="input-group-text"><i class="fa fa-search"></i></span>
                </div>
                <input type="text" id="modal-rck-search" class="form-control" placeholder="Cari konsumen, kontak, sales, atau kavling...">
                <div class="input-group-append">
                  <button type="button" class="btn btn-outline-primary" id="btn-refresh-modal-rck" onclick="window.SIGAPP_NUP && window.SIGAPP_NUP.loadRequestCalonKonsumen()" title="Muat Ulang Request">
                    <i class="fa fa-sync-alt"></i>
                  </button>
                </div>
              </div>
              <small class="text-muted">Menampilkan hingga 50 pengajuan berstatus pending pada proyek aktif.</small>
            </div>

            <div class="table-responsive">
              <table class="table table-hover table-bordered compact mb-0" id="table-modal-request-calon-konsumen">
                <thead>
                  <tr>
                    <th class="text-left" style="width: 44px;">No</th>
                    <th class="text-left">Konsumen</th>
                    <th class="text-left">Sales &amp; Sumber</th>
                    <th class="text-left">Minat Kavling &amp; Tujuan</th>
                    <th class="text-left">Catatan Request</th>
                    <th class="text-left" style="min-width: 220px;">Aksi</th>
                  </tr>
                </thead>
                <tbody id="tbody-modal-request-calon-konsumen">
                  <tr>
                    <td colspan="6" class="text-center text-muted py-2">Memuat daftar request calon konsumen...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Sub-Modal Riwayat Catatan Sales pada Request Calon Konsumen -->
<div class="modal fade text-left" id="modal-rck-catatan-history" tabindex="-1" role="dialog" aria-labelledby="modalRckCatatanHistoryLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center mb-0" id="modalRckCatatanHistoryLabel" style="gap:.65rem;">
          <span class="rck-title-icon"><i class="fas fa-comments"></i></span>
          <span>
            <span class="d-block font-weight-bold text-dark">Riwayat Catatan Sales</span>
            <small class="d-block text-muted font-weight-normal" id="rck-history-subtitle">Kronologi catatan follow up calon konsumen</small>
          </span>
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="rck-history-summary">
          <div>
            <small class="text-muted d-block">Calon Konsumen</small>
            <strong id="rck-history-konsumen" class="text-dark">-</strong>
          </div>
          <span class="badge badge-light-primary" id="rck-history-total">0 Catatan</span>
        </div>

        <div id="rck-history-list" class="rck-history-timeline">
          <div class="text-center text-muted py-2">Memuat riwayat catatan sales...</div>
        </div>

        <div id="rck-history-pagination" class="d-none d-flex flex-wrap justify-content-between align-items-center mt-1 pt-1 border-top" style="gap:.5rem;">
          <small class="text-muted" id="rck-history-page-info"></small>
          <div class="btn-group btn-group-sm" role="group" aria-label="Paginasi riwayat catatan">
            <button type="button" class="btn btn-outline-secondary" id="rck-history-prev">&laquo; Prev</button>
            <button type="button" class="btn btn-outline-secondary" id="rck-history-next">Next &raquo;</button>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>
<?php if (!defined('SIGAPP_SALES_SELECT2_JS_LOADED')): define('SIGAPP_SALES_SELECT2_JS_LOADED', true); ?>
<script src="<?= base_url('assets/js/sales/sales-select2-helper.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/sales/sales-select2-helper.js') ?>"></script>
<?php endif; ?>

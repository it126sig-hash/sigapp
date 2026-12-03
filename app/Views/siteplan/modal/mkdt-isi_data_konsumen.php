<style>
    /* floating label */
    .floating-label {
        position: relative;
        margin-bottom: 1.5rem;
    }

    .floating-label input {
        padding: 1rem 0.75rem 0.25rem;
    }

    .floating-label-select label {
        top: -0.5rem !important;
        background: #fff;
        padding: 0 4px;
    }

    .floating-label label {
        position: absolute;
        top: 0.75rem;
        left: 0.75rem;
        color: #6c757d;
        font-size: 10px;
        pointer-events: none;
        transition: all 0.2s ease;
    }

    .floating-label input:focus+label,
    .floating-label input:not(:placeholder-shown)+label {
        top: -0.6rem;
        left: 0.7rem;
        font-size: 11px;
        color: #464646;
        background: #fff;
        padding: 0 4px;
    }

    /* Loading overlay and upload progress styles */
    #fm-idk_keu {
        position: relative;
    }

    .idk-loading-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.88);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 1070;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: inherit;
        transition: opacity 0.25s ease;
    }

    .dark-layout .idk-loading-overlay {
        background: rgba(22, 29, 49, 0.92);
        color: #d0d2d6;
    }

    .idk-loading-card {
        background: #ffffff;
        border: 1px solid #ebe9f1;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(34, 41, 47, 0.15);
        padding: 2rem 2.5rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        max-width: 440px;
        width: 90%;
    }

    .dark-layout .idk-loading-card {
        background: #283046;
        border-color: #3b4253;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
    }

    .idk-spinner {
        width: 3.2rem;
        height: 3.2rem;
        border-width: 0.28rem;
    }

    .idk-progress-wrapper {
        height: 10px;
        border-radius: 6px;
        background: #e9ecef;
        overflow: hidden;
        width: 100%;
        max-width: 340px;
    }

    .dark-layout .idk-progress-wrapper {
        background: #3b4253;
    }

    .btn-save-idk.disabled,
    .btn-save-idk:disabled {
        opacity: 0.65;
        cursor: not-allowed !important;
        pointer-events: none !important;
    }

    #modal-isi_data_konsumen .idk-pasangan-field:disabled,
    #modal-isi_data_konsumen .idk-pasangan-field[readonly] {
        background-color: #eef2f6;
        color: #6b7280;
        cursor: not-allowed;
    }

    .dark-layout #modal-isi_data_konsumen .idk-pasangan-field:disabled,
    .dark-layout #modal-isi_data_konsumen .idk-pasangan-field[readonly] {
        background-color: #232a3d;
        color: #82868b;
    }
</style>
<section class="isi_konsumen">
    <div class="modal fade" id="modal-isi_data_konsumen">
        <div class="modal-dialog modal-dialog-scrollable modal-xl" role="document">
            <form id="fm-idk_keu" class="add-new-record modal-content pt-0" enctype="multipart/form-data"
                autocomplete="off">
                <!-- Loading Overlay saat submit dan uploading dokumen -->
                <div id="idk-loading-overlay" class="idk-loading-overlay" style="display: none;">
                    <div class="idk-loading-card">
                        <div class="spinner-border text-primary idk-spinner mb-1" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                        <h5 class="idk-loading-title font-weight-bold mb-50">Menyimpan Data Konsumen</h5>
                        <div id="idk-loading-status" class="idk-loading-status font-small-3 text-muted mb-1">
                            <i class="fas fa-cloud-upload-alt mr-50 text-primary"></i>
                            <span id="idk-status-text">Sedang menyiapkan berkas dan data...</span>
                        </div>
                        <div class="progress idk-progress-wrapper mb-50">
                            <div id="idk-upload-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center w-100 mb-50" style="max-width: 340px;">
                            <small id="idk-file-info" class="text-muted font-small-2"></small>
                            <span id="idk-upload-percentage" class="font-weight-bold text-primary font-small-3">0%</span>
                        </div>
                        <small id="idk-upload-hint" class="text-muted font-small-2">Mohon jangan menutup jendela ini hingga proses selesai.</small>
                    </div>
                </div>
                <!-- <button type="button" class="close" data-dismiss="modal" aria-label="Close">Ã—</button> -->
                <div class="modal-header mb-1">
                    <h5 class="modal-title" id="exampleModalLabel">Isi Data Konsumen</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body flex-grow-1" style="background-color:#eee; overflow-y: auto;">
                    <div class="row idk-konsumen-layout">
                        <div class="col-md-3 idk-sidebar">
                            <div class="card idk-hero-card">
                                <div class="card-body bg-primary text-light">
                                    <p class="modal-title label_alamat"></p>
                                </div>
                            </div>
                            <div class="card">
                                <div class="col-12 pt-1">
                                    <div class="refresh_fmmkdt_div ">
                                        <button id="refresh-btn-idk_keu" type="button"
                                            class="btn btn-primary btn-block waves-effect">Tambah Konsumen
                                            Baru</button>
                                    </div>
                                    <div class="delete_kons_div" hidden>
                                        <button id="delete-btn-idk_keu" type="button"
                                            class="btn btn-outline-danger btn-block waves-effect"
                                            onclick="delete_kons(false)">Hapus Konsumen</button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="divider divider-left">
                                        <div class="divider-text font-weight-bold">Status Kavling</div>
                                    </div>
                                    <div class="form-group floating-label floating-label-select">
                                        <select required class="form-control tab1" id="idk-status_mkdt"
                                            name="dt-status_mkdt">
                                            <option value="">-</option>
                                            <option value="Booking">Booking</option>
                                            <option value="Akad">Akad</option>
                                            <option value="Batal">Batal</option>
                                        </select>
                                        <label for="idk-status_mkdt">Status Kavling</label>
                                    </div>

                                    <div id="idk-show_keterangan_batal" class="hidden">
                                        <div class="form-group">
                                            <label for="keterangan_batal">Keterangan Batal</label>
                                            <textarea class="form-control" id="idk-keterangan_batal"
                                                name="dt-keterangan_batal" rows="3" placeholder="Keterangan"></textarea>
                                        </div>
                                        <div class="form-group">
                                            <label>Status Refund</label>
                                            <div class="refund-status-card">
                                                <div class="custom-control custom-radio">
                                                    <input type="radio" class="custom-control-input"
                                                        id="idk-perlu_refund_0" name="dt-perlu_refund" value="0" checked>
                                                    <label class="custom-control-label" for="idk-perlu_refund_0">Tidak Perlu Refund</label>
                                                </div>
                                                <div class="custom-control custom-radio">
                                                    <input type="radio" class="custom-control-input"
                                                        id="idk-perlu_refund_1" name="dt-perlu_refund" value="1">
                                                    <label class="custom-control-label" for="idk-perlu_refund_1">Perlu Refund</label>
                                                </div>
                                                <small class="refund-status-note">Status ini akan tampil di list konsumen batal.</small>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>
                            <div id="div-hargajual">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="form-group">
                                            <div class="divider divider-left">
                                                <div class="divider-text font-weight-bold">Harga Jual
                                                    Pricelist
                                                </div>
                                            </div>
                                            <input type="text" readonly class="form-control num mk-fm"
                                                id="idk-mkdt_hargajual" name="idk-mkdt_hargajual" value="" />
                                            <span>Harga diinput oleh: <span id="idk-mkdt_hargajual_by"
                                                    style="font-weight:bold"></span>
                                                pada: <span id="idk-mkdt_hargajual_tgl"
                                                    style="font-weight:bold"></span></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <a href="" id="btn-print_spptb" target="_blank" class="btn btn-success col-12"><i
                                        class="fa fa-save"></i> Cetak SPPTB</a>
                            </div>
                            <div class="row" id="idk-diskresi_st">
                                <div style=" border: 1px solid red; background-color: red; border-radius: 10px 0px 0px 10px; color: white;"
                                    class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label" for="basic-icon-default-fullname"
                                            style="color:white">Diskresi harga</label>
                                        <input type="text" readonly class="form-control num" id="idk-diskresi_harga"
                                            name="mkdt_hargajual" value="" />
                                        <span>Diskresi diinput oleh: <span style="font-weight:bold"
                                                id="idk-diskresi_oleh"></span> pada: <span id="idk-diskresi_tgl"
                                                style="font-weight:bold"></span></span>

                                    </div>
                                </div>
                                <div class="col-md-6"
                                    style="border: 1px solid red; background-color: red; border-radius: 0px 10px 10px 0px; color: white;">
                                    <div class="form-group">
                                        <label class="form-label" for="basic-icon-default-fullname"
                                            style="color:white">Memo</label>
                                        <textarea name="idk-diskresi_memo" readonly id="idk-diskresi_memo"
                                            class="form-control" cols="30" rows="2"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-9 idk-main-content" id="tab-isi-konsumen">
                            <div class="card">
                                <div class="card-body pb-0 pt-0">
                                    <ul class="nav nav-tabs mb-1 mt-1" role="tablist">
                                        <li class="nav-item">
                                            <a class="nav-link locked active" id="idk_data_konsumen-tab"
                                                data-toggle="tab" href="#idk_data_konsumen"
                                                aria-controls="idk_data_konsumen" role="tab" aria-selected="true">1.
                                                Data Konsumen ></a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link locked" id="idk_biaya-tab" data-toggle="tab"
                                                href="#idk_biaya" aria-controls="idk_biaya" role="tab"
                                                aria-selected="true">2. Harga Jual
                                                ></a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link locked" id="idk_tagihan-tab" data-toggle="tab"
                                                href="#idk_tagihan" aria-controls="data_konsumen" role="tab"
                                                aria-selected="true">3. Tagihan</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" id="idk_arsip-tab" data-toggle="tab" href="#idk_arsip"
                                                aria-controls="idk_arsip" role="tab" aria-selected="true">SPPTB
                                                Ditandatangani</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" id="idk_riwayat-tab" data-toggle="tab"
                                                href="#idk_riwayat" aria-controls="idk_riwayat" role="tab"
                                                aria-selected="true">Riwayat Pindah
                                                Kavling/Ganti Nama</a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <div class="tab-content">
                                <div class="tab-pane show active" id="idk_data_konsumen"
                                    aria-labelledby="idk_data_konsumen-tab" role="tabpanel">
                                    <input type="hidden" class="form-control id_kavling" name="id_kavling" value="" />
                                    <input type="hidden" class="form-control" id="idk-id_mkdt" name="id_mkdt"
                                        value="" />
                                    <input type="hidden" class="form-control" id="idk-id_konsumen" name="id_konsumen"
                                        value="" />
                                    <input type="hidden" class="form-control" id="idk-id_calon_konsumen" name="id_calon_konsumen"
                                        value="" />

                                    <input type="hidden" class="form-control" id="idk-harga_akhir"
                                        name="idk-harga_akhir" value="" readonly />
                                    <input type="hidden" class="form-control" id="idk-hargajual" name="idk-hargajual"
                                        value="" readonly />
                                    <input type="hidden" class="form-control" id="idk-kpr" name="idk-kpr" value=""
                                        readonly />
                                    <input type="hidden" class="form-control" id="idk-uang_muka" name="mkdt-uang_muka"
                                        value="" readonly />
                                    <input type="hidden" class="form-control" id="idk-bphtb" name="idk-bphtb" value=""
                                        readonly />
                                    <input type="hidden" class="form-control" id="idk-biaya_adm" name="idk-biaya_adm"
                                        value="" readonly />
                                    <input type="hidden" class="form-control" id="idk-biaya_proses"
                                        name="idk-biaya_proses" value="" readonly />

                                    <input type="hidden" class="form-control" id="idk_data_baru" name="mkdt_data_baru"
                                        value="" />

                                    <div class="row align-items-stretch">
                                        <div class="col-sm-12 col-md-12 col-lg-12 text-center">
                                            <div class="card">
                                                <div class="card-header">
                                                    <h5 class="card-title">File Upload</h5>
                                                </div>
                                                <div class="card-body">
                                                    <div class="row">
                                                        <div class="col-md-4"> <!-- KTP -->
                                                            <div class="form-group">
                                                                <label class="font-weight-bold">KTP</label>
                                                                <div class="dropzone dropzone-lg custom-file"
                                                                    id="dz-ktp">
                                                                    <input type="file"
                                                                        class="custom-file-input dz-input"
                                                                        accept="image/*" name="file_ktp" id="file_ktp">
                                                                    <div class="dz-inner">
                                                                        <div class="dz-preview" id="prev_file_ktp">
                                                                        </div>
                                                                        <div class="dz-placeholder">
                                                                            <div class="h5 mb-1">Tarik & letakkan gambar
                                                                                ke sini</div>
                                                                            <div class="text-muted">atau klik untuk
                                                                                pilih file (PNG/JPG maks 5 MB)</div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <a href="" id="idk-file_ktp-here"
                                                                onclick="window.open(this.href, '_blank'); return false;"
                                                                class="w-100 btn btn-outline-primary">klik
                                                                untuk melihat file</a>
                                                            <button type="button" id="btn-ocr-ktp"
                                                                class="w-100 btn btn-outline-secondary btn-sm mt-1">
                                                                <i class="fa fa-search"></i> OCR KTP
                                                            </button>
                                                        </div>
                                                        <div class="col-md-4"> <!-- NPWP -->
                                                            <div class="form-group">
                                                                <label class="font-weight-bold">NPWP</label>
                                                                <div class="dropzone dropzone-lg custom-file"
                                                                    id="dz-npwp">
                                                                    <input type="file"
                                                                        class="custom-file-input dz-input"
                                                                        accept="image/*" name="file_npwp"
                                                                        id="file_npwp">
                                                                    <div class="dz-inner">
                                                                        <div class="dz-preview" id="prev_file_npwp">
                                                                        </div>
                                                                        <div class="dz-placeholder">
                                                                            <div class="h5 mb-1">Tarik & letakkan gambar
                                                                                ke sini</div>
                                                                            <div class="text-muted">atau klik (PNG/JPG
                                                                                maks 5 MB)</div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <a href="" id="idk-file_npwp-here"
                                                                onclick="window.open(this.href, '_blank'); return false;"
                                                                class=" btn btn-outline-primary w-100">klik untuk
                                                                melihat file</a>
                                                        </div>
                                                        <div class="col-md-4"> <!-- Data Diri (PDF) -->
                                                            <div class="form-group">
                                                                <label class="font-weight-bold">Data Diri (PDF)</label>
                                                                <div class="dropzone dropzone-lg custom-file"
                                                                    id="dz-data-diri">
                                                                    <input type="file"
                                                                        class="custom-file-input dz-input"
                                                                        accept="application/pdf" name="file_data_diri"
                                                                        id="file_data_diri">
                                                                    <div class="dz-inner">
                                                                        <div class="dz-preview"
                                                                            id="prev_file_data_diri"></div>
                                                                        <div class="dz-placeholder">
                                                                            <div class="h5 mb-1">Tarik & letakkan PDF ke
                                                                                sini</div>
                                                                            <div class="text-muted">atau klik (PDF maks
                                                                                10 MB)</div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <a href="" id="idk-file_data_diri-here"
                                                                class="btn btn-outline-primary w-100"
                                                                onclick="window.open(this.href, '_blank'); return false;">klik
                                                                untuk melihat file</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>



                                        </div>
                                        <div class="col-sm-12 col-md-12 col-lg-12">
                                            <div class="card">
                                                <div class="card-header">
                                                    <h5 class="card-title">Data Konsumen</h5>
                                                </div>
                                                <div class="card-body">
                                                    <div class="row">
                                                        <div class="col-md-3">
                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">Data Pribadi
                                                                </div>
                                                            </div>

                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1"
                                                                    id="st-mkdt-no_spptb" name="no_spptb" placeholder=" "
                                                                    required>
                                                                <label for="idk-no_spptb">No SPPTB</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1"
                                                                    id="idk-nama_konsumen" required name="nama_konsumen"
                                                                    placeholder=" ">
                                                                <label for="idk-nama_konsumen">Nama Konsumen</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1"
                                                                    id="idk-nik_konsumen" name="nik_konsumen"
                                                                    placeholder=" " required>
                                                                <label for="idk-nik_konsumen">No. KTP</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1"
                                                                    id="idk-alamat_konsumen" name="alamat_konsumen"
                                                                    placeholder=" ">
                                                                <label for="idk-alamat_konsumen">Alamat Konsumen</label>
                                                            </div>

                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1"
                                                                    id="idk-npwp_konsumen" name="npwp_konsumen"
                                                                    placeholder=" ">
                                                                <label for="idk-npwp_konsumen">NPWP</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1"
                                                                    id="idk-hp_konsumen" name="hp_konsumen"
                                                                    placeholder=" ">
                                                                <label for="idk-hp_konsumen">No. HP/telp</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1"
                                                                    id="idk-email_konsumen" name="email_konsumen"
                                                                    placeholder=" ">
                                                                <label for="idk-email_konsumen">Email Konsumen</label>
                                                            </div>
                                                            <div class="form-group hidden">
                                                                <label for="idk-status_konsumen">Status Konsumen</label>
                                                                <select class="form-control" id="idk-status_konsumen"
                                                                    name="status_konsumen">
                                                                    <option value="">-</option>
                                                                    <option value="Umum">Umum</option>
                                                                    <option value="TWP">TWP</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">Data Instansi
                                                                </div>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1"
                                                                    id="idk-nama_instansi" name="nama_instansi"
                                                                    placeholder=" " required>
                                                                <label for="idk-nama_instansi">Nama Instansi</label>
                                                            </div>

                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1"
                                                                    id="idk-alamat_instansi" name="alamat_instansi"
                                                                    placeholder=" ">
                                                                <label for="idk-alamat_instansi">Alamat Instansi</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1"
                                                                    id="idk-tel_instansi" name="tel_instansi"
                                                                    placeholder=" ">
                                                                <label for="idk-tel_instansi">No Hpt/telp
                                                                    Instansi</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1"
                                                                    id="idk-email_instansi" name="email_instansi"
                                                                    placeholder=" ">
                                                                <label for="idk-email_instansi">Email Instansi</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1"
                                                                    id="idk-alamat_surat" name="alamat_surat"
                                                                    placeholder=" ">
                                                                <label for="idk-alamat_surat">Alamat Surat</label>
                                                            </div>

                                                            <div
                                                                class="form-group floating-label floating-label-select">
                                                                <select required class="form-control" id="idk-pekerjaan"
                                                                    name="pekerjaan">
                                                                    <option value="Karyawan">Karyawan</option>
                                                                    <option value="Wirausaha">Wirausaha</option>
                                                                </select>
                                                                <label for="idk-pekerjaan">Pekerjaan</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" placeholder=" " class="form-control"
                                                                    id="idk-lama_bekerja" name="lama_bekerja">
                                                                <label for="idk-lama_bekerja">Lama Bekerja</label>
                                                            </div>
                                                            <div class="form-group floating-label">

                                                                <input type="text" placeholder=" " class="form-control"
                                                                    id="idk-bidang_pekerjaan" name="bidang_pekerjaan">
                                                                <label for="bidang_pekerjaan">Bidang Pekerjaan</label>
                                                            </div>


                                                        </div>
                                                        <div class="col-md-3">
                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">Status
                                                                    Pernikahan</div>
                                                            </div>

                                                            <div
                                                                class="form-group floating-label floating-label-select">
                                                                <select class="form-control gn tab1"
                                                                    id="idk-status_pernikahan" name="status_pernikahan">
                                                                    <option value="Belum Kawin">Belum Kawin</option>
                                                                    <option value="Kawin">Kawin</option>
                                                                    <option value="Cerai Mati">Cerai Mati</option>
                                                                    <option value="Cerai Hidup">Cerai Hidup</option>
                                                                </select>
                                                                <label for="idk-status_pernikahan">Status
                                                                    Pernikahan</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1 idk-pasangan-field"
                                                                    id="idk-nama_pasangan" name="nama_pasangan"
                                                                    placeholder=" ">
                                                                <label for="idk-nama_pasangan">Nama</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1 idk-pasangan-field"
                                                                    id="idk-nik_pasangan" name="nik_pasangan"
                                                                    placeholder=" ">
                                                                <label for="idk-nik_pasangan">No. KTP</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1 idk-pasangan-field"
                                                                    id="idk-hp_pasangan" name="hp_pasangan"
                                                                    placeholder=" ">
                                                                <label for="idk-hp_pasangan">No. HP/Telp</label>
                                                            </div>
                                                            <div
                                                                class="form-group floating-label floating-label-select">
                                                                <label for="idk-status_pekerjaan_pasangan">Status
                                                                    Pekerjaan</label>
                                                                <select required class="form-control idk-pasangan-field"
                                                                    id="idk-status_pekerjaan_pasangan"
                                                                    name="status_pekerjaan_pasangan">
                                                                    <option value="">Pilih Status</option>
                                                                    <option value="Bekerja">Bekerja</option>
                                                                    <option value="Tidak Bekerja">Tidak Bekerja</option>
                                                                    <option value="Ibu Rumah Tangga">Ibu Rumah Tangga
                                                                    </option>
                                                                </select>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control gn tab1 idk-pasangan-field"
                                                                    id="idk-instansi_pasangan" name="instansi_pasangan"
                                                                    placeholder=" ">
                                                                <label for="idk-instansi_pasangan">Instansi</label>
                                                            </div>

                                                        </div>

                                                        <div class="col-md-3">
                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">Sales & Promo
                                                                </div>
                                                            </div>
                                                            <div class="form-group floating-label floating-label-select">
                                                                <select class="form-control" id="idk-kode_referal" name="kode_referal">
                                                                    <option value=""></option>
                                                                </select>
                                                                <label for="idk-kode_referal">Kode Referal (Opsional)</label>
                                                            </div>
                                                            <div class="form-group floating-label floating-label-select mb-50">
                                                                <select class="form-control" id="idk-sales_select" name="idk-sales_select">
                                                                    <option value=""></option>
                                                                </select>
                                                                <input type="hidden" id="idk-sales" name="sales">
                                                                <input type="hidden" id="idk-id_sales" name="id_sales">
                                                                <label for="idk-sales_select">Sales External</label>
                                                            </div>
                                                            <div class="d-flex justify-content-end mb-1">
                                                                <button type="button" class="btn btn-outline-primary btn-sm" id="btn-idk-quick-add-sales" title="Tambah Master Sales Baru">
                                                                    <i class="fa fa-plus mr-25"></i>Tambah Sales
                                                                </button>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control" id="idk-keterangan_sales"
                                                                    name="keterangan_sales" placeholder=" ">
                                                                <label for="idk-keterangan_sales">Keterangan Sales (cth: DEVOY)</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control" id="idk-promo"
                                                                    name="promo" placeholder=" ">
                                                                <label for="idk-promo">Promo/Bonus/Hadiah</label>
                                                            </div>

                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">TUNAI/KPR
                                                                </div>
                                                            </div>

                                                            <div
                                                                class="form-group floating-label floating-label-select">
                                                                <select required class="form-control" id="idk-is_kpr"
                                                                    name="is_kpr" onchange="sum_mktotal()">
                                                                    <option value="0">TUNAI/CASH KERAS</option>
                                                                    <option value="2">TUNAI/CASH BERTAHAP</option>
                                                                    <option value="1">KPR</option>
                                                                </select>
                                                                <label for="idk-is_kpr">Tunai/KPR</label>
                                                            </div>
                                                            <div
                                                                class="form-group floating-label floating-label-select">
                                                                <select required class="form-control"
                                                                    id="idk-is_subsidi" name="is_subsidi">
                                                                    <option value="0">Non-Subsidi</option>
                                                                    <option value="1">Subsidi</option>
                                                                </select>
                                                                <label for="idk-is_subsidi">Subsidi/Non-Subsidi</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control"
                                                                    id="idk-jenis_subsidi" name="jenis_subsidi"
                                                                    placeholder=" ">
                                                                <label for="idk-jenis_subsidi">Jenis Subsidi</label>
                                                            </div>
                                                        </div>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>


                                    </div>

                                    <div class="sticky-button-wrapper">
                                        <div>
                                            <button type="reset" class="btn btn-outline-danger mr-1"
                                                data-dismiss="modal">X Tutup</button>
                                            <a class="btn btn-primary data-submit mr-1" href="javascript:void(0)"
                                                onclick="btnNext('#idk_biaya-tab')">
                                                Selanjutnya <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane" id="idk_biaya" aria-labelledby="idk_biaya-tab" role="tabpanel">
                                    <div class="row">
                                        <div class="col-sm-12 col-md-12 col-lg-12">
                                            <div class="card">
                                                <div class="card-header">
                                                    <h5 class="card-title">Detail Harga Jual</h5>
                                                </div>
                                                <div class="card-body">
                                                    <div class="row">
                                                        <div class="col-md-3">
                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">1. Booking
                                                                </div>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" required id="idk-booking_tgl"
                                                                    name="dt-booking_tgl"
                                                                    class="form-control flatpickr-human-friendly tab2"
                                                                    placeholder=" " />

                                                                <label for="idk-booking_tgl">Tanggal Booking</label>
                                                            </div>

                                                            <div class="form-group floating-label">
                                                                <input type="text" required
                                                                    class="form-control num tab2" disabled placeholder=" "
                                                                    id="idk-booking_fee" name="dt-booking_fee">
                                                                <label for="idk-booking_fee">Booking Fee</label>
                                                            </div>
                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">2. Harga Jual
                                                                </div>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text"
                                                                    class="form-control text-right mk-fm flatpickr-human-friendly"
                                                                    id="mk-tgl_harga" name="mk-tgl_harga" value=""
                                                                    readonly placeholder=" " />
                                                                <label class="form-label" for="mk-tgl_harga">Tanggal
                                                                    PriceList</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text"
                                                                    class="form-control num mk-fm hitung-tambah"
                                                                    id="mk-hargajual" name="mk-hargajual" value=""
                                                                    placeholder=" " />
                                                                <label class="form-label" for="mk-hargajual">Harga
                                                                    Jual</label>
                                                            </div>

                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control num mk-fm "
                                                                    id="mk-hargajual_net" name="mk-hargajual_net"
                                                                    value="" placeholder=" " />
                                                                <label class="form-label" for="mk-hargajual_net">Harga
                                                                    Jual
                                                                    Net</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control num mk-fm "
                                                                    id="mk-harga_net_ajb" name="mk-harga_net_ajb"
                                                                    value="" placeholder=" " />
                                                                <label class="form-label" for="mk-harga_net_ajb">Harga
                                                                    Net Sesuai
                                                                    AJB</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control num mk-fm"
                                                                    id="mk-kpr" name="mk-kpr" value=""
                                                                    placeholder=" " />
                                                                <label class="form-label"
                                                                    for="mk-kpr">KPR(Pengajuan)</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control num mk-fm"
                                                                    id="mk-uang_muka" name="mk-uang_muka" value=""
                                                                    placeholder=" " />
                                                                <label class="form-label" for="mk-uang_muka">Uang
                                                                    Muka</label>
                                                            </div>


                                                        </div>

                                                        <div class="col-md-3">

                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">3.
                                                                    Biaya-biaya</div>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text" class="form-control num mk-fm"
                                                                    id="mk-biaya_adm" name="mk-biaya_adm" value=""
                                                                    placeholder=" " />
                                                                <label class="form-label" for="mk-biaya_adm">Biaya
                                                                    Adm</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text"
                                                                    class="form-control num mk-fm totalbb" id="mk-ppn"
                                                                    name="mk-ppn" placeholder=" ">
                                                                <label for="mk-ppn">PPN</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text"
                                                                    class="form-control num mk-fm totalbb" id="mk-bphtb"
                                                                    name="mk-bphtb" value="" placeholder=" " />
                                                                <label class="form-label" for="mk-bphtb">BPHTB</label>
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <input type="text"
                                                                    class="form-control num mk-fm totalbb"
                                                                    id="mk-biaya_proses" name="mk-biaya_proses" value=""
                                                                    placeholder=" " />
                                                                <label class="form-label" for="mk-biaya_proses">Biaya
                                                                    Proses</label>
                                                            </div>
                                                            <!-- disembunyikan dulu karna masih belum tau bakal kepake atau engga -->
                                                            <div class="hidden">
                                                                <div class="form-group floating-label">
                                                                    <input type="text" class="form-control num mk-fm"
                                                                        id="mk-row" name="mk-row" value=""
                                                                        placeholder=" " />
                                                                    <label class="form-label" for="mk-row">ROW</label>
                                                                </div>
                                                                <div class="form-group floating-label">
                                                                    <input type="text"
                                                                        class="form-control mk-fm text-right"
                                                                        id="mk-tipe" name="mk-tipe" value=""
                                                                        placeholder=" " />
                                                                    <label class="form-label" for="mk-tipe">Tipe</label>
                                                                </div>
                                                                <div class="form-group floating-label">
                                                                    <input type="text" class="form-control num mk-fm"
                                                                        id="mk-lb" name="mk-lb" value=""
                                                                        placeholder=" " />
                                                                    <label class="form-label" for="mk-lb">LB</label>
                                                                </div>
                                                                <div class="form-group floating-label">
                                                                    <input type="text" class="form-control num mk-fm"
                                                                        id="mk-lt" name="mk-lt" value=""
                                                                        placeholder=" " />
                                                                    <label class="form-label" for="mk-lt">LT</label>
                                                                </div>

                                                            </div>
                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">4. Biaya
                                                                    Tambahan</div>
                                                            </div>
                                                            <div class="form-group">
                                                                <label for="total_biaya2">Biaya Kelebihan Tanah</label>
                                                                <input type="text" class="form-control num mk-fm"
                                                                    id="mk-harga_penambahan_tanah"
                                                                    name="mk-harga_penambahan_tanah">
                                                            </div>
                                                            <div class="form-group hidden">
                                                                <label for="total_biaya2">Keterangan Penambahan
                                                                    Biaya</label>
                                                                <textarea name="mk-keterangan_harga_penambahan"
                                                                    id="mk-keterangan_harga_penambahan"
                                                                    class="form-control mk-fm" cols="30"
                                                                    rows="2"></textarea>
                                                            </div>
                                                            <div class="form-group">
                                                                <label for="total_biaya2">Biaya Kavling
                                                                    Strategis</label>
                                                                <input type="text" class="form-control num mk-fm"
                                                                    id="mk-harga_penambahan" name="mk-harga_penambahan">
                                                            </div>

                                                        </div>

                                                        <div class="col-md-3">

                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">5. Potongan
                                                                </div>
                                                            </div>
                                                            <div class="form-group floating-label hidden" id="hjdis">
                                                                <input type="text" class="form-control num mk-fm"
                                                                    id="mk-diskon_harga_jual"
                                                                    name="mk-diskon_harga_jual" value=""
                                                                    placeholder=" " />
                                                                <label class="form-label"
                                                                    for="mk-diskon_harga_jual">Diskon Harga
                                                                    Jual</label>
                                                            </div>
                                                            <div class="form-group floating-label" id="umdis">
                                                                <input type="text" class="form-control num mk-fm"
                                                                    id="mk-diskon_uang_muka" name="mk-diskon_uang_muka"
                                                                    value="" placeholder=" " />
                                                                <label class="form-label"
                                                                    for="mk-diskon_uang_muka">Diskon</label>
                                                            </div>
                                                            <div class="form-group floating-label" id="sbumdis">
                                                                <input type="text" class="form-control num mk-fm"
                                                                    id="mk-harga_sbum" name="mk-harga_sbum" value=""
                                                                    placeholder=" " />
                                                                <label class="form-label" for="mk-sbum">SBUM</label>
                                                            </div>
                                                            <!-- <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">6. KPR Diseutjui</div>
                                                            </div>
                                                            <div class="form-group">
                                                                <label for="total_biaya2">KPR Disetujui</label>
                                                                <input readonly type="text" class="form-control num mk-fm"
                                                                    id="mk-harga_kpr_acc" name="mk-harga_kpr_acc">
                                                            </div>
                                                            <div class="form-group">
                                                                <label for="total_biaya2">Turun KPR</label>
                                                                <input readonly type="text" class="form-control num mk-fm"
                                                                    id="mk-harga_penambahan_um" name="mk-harga_penambahan_um">
                                                            </div> -->
                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">6.
                                                                    Catatan/Keterangan</div>
                                                            </div>
                                                            <div
                                                                class="form-group floating-label floating-label-select">
                                                                <textarea class="form-control" rows="4" id="idk-rincian"
                                                                    name=" "></textarea>
                                                                <label class="form-label" for="mk-lt">Keterangan</label>
                                                            </div>


                                                        </div>
                                                        <div class="col-md-3">
                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">7. Total
                                                                </div>
                                                            </div>
                                                            <div class="form-group floating-label floating-label-select">
                                                                <select required class="form-control tab1" id="idk-is_allin"
                                                                    name="idk-is_allin">
                                                                    <option value=0>Tidak</option>
                                                                    <option value=1>Ya</option>
                                                                </select>
                                                                <label for="idk-is_allin">Harga All In</label>
                                                            </div>
                                                            <div class="form-group hidden">
                                                                <label>Total Uang Muka + Biaya ADM</label>
                                                                <input readonly type="text" class="form-control num tum"
                                                                    id="mk-tum" name="mk-tum">
                                                            </div>
                                                            <div class="form-group hidden">
                                                                <label>Total Biaya-Biaya</label>
                                                                <input readonly type="text" class="form-control num tbb"
                                                                    id="mk-tbb" name="mk-tbb">
                                                            </div>
                                                            <div class="form-group floating-label">
                                                                <label>Uang Muka All In</label>
                                                                <input placeholder=" " type="text" required
                                                                    class="form-control num mk-fm" id="mk-harga_allin"
                                                                    name="mk-harga_allin">
                                                            </div>
                                                            <div class="form-group  floating-label">
                                                                <label>Grand Total</label>
                                                                <input readonly type="text" placeholder=" "
                                                                    class="form-control num tgt" id="mk-tgt"
                                                                    name="mk-tgt">
                                                            </div>

                                                        </div>

                                                    </div>
                                                </div>
                                            </div>

                                        </div>


                                    </div>
                                    <div class="sticky-button-wrapper">
                                        <div>
                                            <button type="reset" class="btn btn-outline-danger mr-1"
                                                data-dismiss="modal">Tutup</button>

                                            <a onclick="btnNext('#idk_data_konsumen-tab')"
                                                class="btn btn-secondary mr-1" href="javascript:void(0)"><i
                                                    class="fa fa-arrow-left" aria-hidden="true"></i> Sebelumnya</a>
                                            <a class="btn btn-primary data-submit mr-1" href="javascript:void(0)"
                                                onclick="btnNext('#idk_tagihan-tab')">
                                                Selanjutnya <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane" id="idk_tagihan" aria-labelledby="idk_tagihan-tab"
                                    role="tabpanel">
                                    <div class="row">
                                        <div class="col-sm-12 col-md-4 col-lg-4">
                                            <div class="row">
                                                <div class="col-sm-12 col-md-12 col-lg-12">
                                                    <div class="card">
                                                        <div class="card-header">
                                                            <h5 class="card-title">Buat Tagihan</h5>
                                                        </div>
                                                        <div class="card-body">
                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">Total Yang
                                                                    Harus Dibayar</div>
                                                            </div>
                                                            <div class="form-group">
                                                                <input readonly type="text" class="form-control num tgt"
                                                                    id="mk-total_tot" name="mk-total_tot">
                                                            </div>
                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">Total
                                                                    Sudah Dibayar (Keuangan)</div>
                                                            </div>
                                                            <div class="form-group">
                                                                <input readonly type="text" class="form-control num"
                                                                    id="idk-total_sudah_dibayar" name="idk-total_sudah_dibayar">
                                                            </div>
                                                            <div class="form-group" hidden>
                                                                <label for="mk-total_um">Total Uang Muka</label>
                                                                <input readonly type="text" class="form-control num tum"
                                                                    id="mk-total_um" name="mk-total_um">
                                                            </div>
                                                            <div class="form-group">
                                                                <label for="total_cicilan">Total Cicilan UM</label>
                                                                <input readonly type="hidden" class="form-control num"
                                                                    id="mk-total_cicilan_um" name="total_cicilan_um">
                                                            </div>
                                                            <input name="id_list_keu" id="id_list_keu"
                                                                class="form-control" type="hidden">
                                                            <input name="id_keuangan" id="id_keuangan"
                                                                class="form-control" type="hidden">
                                                            <div class="divider divider-left">
                                                                <div class="divider-text font-weight-bold">Buat Tagihan
                                                                </div>
                                                            </div>
                                                            <div
                                                                class="form-group floating-label floating-label-select">
                                                                <select class="form-control" required
                                                                    name="berita_acara" id="berita_acara">
                                                                    <option value="Angsuran">Angsuran</option>
                                                                    <option value="Uang Muka">Uang Muka</option>
                                                                    <option value="Biaya Administrasi">Biaya
                                                                        Administrasi</option>
                                                                    <option value="Turun KPR">Turun KPR</option>
                                                                    <option value="Biaya Kavling Strategis">Biaya
                                                                        Kavling Strategis
                                                                    </option>
                                                                    <option value="Biaya Kelebihan Tanah">Biaya
                                                                        Kelebihan Tanah
                                                                    </option>
                                                                    <option value="PPN">PPN</option>
                                                                    <option value="BPHTB">BPHTB</option>
                                                                    <option value="Biaya Proses">Biaya Proses</option>
                                                                    <option value="Diskon">Diskon</option>
                                                                </select>
                                                                <label>Untuk Tagihan</label>
                                                                <!-- <input required name="berita_acara" id="berita_acara"
                                                        class="form-control" type="text"> -->
                                                                <span class="help-block"></span>
                                                            </div>
                                                            <div class="form-group">
                                                                <label>Nominal</label>
                                                                <input name="nominal" id="nominal"
                                                                    onchange="sum_tg(this.value)"
                                                                    class="form-control num tg" type="text">
                                                                <span class="help-block"></span>
                                                            </div>
                                                            <div class="form-group">
                                                                <label>Tanggal Jatuh Tempo</label>
                                                                <input required name="jatuh_tempo_tgl"
                                                                    id="jatuh_tempo_tgl"
                                                                    class="form-control flatpickr-human-friendly"
                                                                    type="date">
                                                                <span class="help-block"></span>
                                                            </div>
                                                            <div id="cicilan_belong_here"></div>
                                                            <button id="tambah_list" type="button"
                                                                class="btn btn-outline-primary btn-block waves-effect"
                                                                onclick="tambah_()">+ Tagihan Angsuran</button>
                                                            <!-- <button id="hapus_list" type="button" class="btn btn-outline-danger btn-block waves-effect" onclick="hapus()">+ Hapus List</button> -->
                                                        </div>
                                                    </div>

                                                </div>
                                                <div class="col-sm-12 col-md-6 col-lg-6 " hidden>
                                                    <div class="card">
                                                        <div class="card-header">
                                                            <h5 class="card-title">Tagihan Biaya-biaya</h5>
                                                        </div>
                                                        <div class="card-body">
                                                            <div class="form-group">
                                                                <label for="mk-total_bb">Total Biaya-biaya</label>
                                                                <input readonly type="text" class="form-control num tbb"
                                                                    id="mk-total_bb" name="mk-total_bb">
                                                            </div>
                                                            <!-- <div class="form-group">
                                        <label for="total_cicilan">Total Cicilan UM</label> -->
                                                            <input readonly type="hidden" class="form-control num"
                                                                id="total_cicilan_bb" name="total_cicilan_bb">
                                                            <!-- </div> -->
                                                            <input name="id_list_keu_bb" id="id_list_keu_bb"
                                                                class="form-control" type="hidden">
                                                            <input name="id_keuangan_bb" id="id_keuangan_bb"
                                                                class="form-control" type="hidden">
                                                            <div class="form-group">
                                                                <label>Untuk Tagihan</label>
                                                                <select class="form-control" required
                                                                    name="berita_acara_bb" id="berita_acara_bb">
                                                                    <option value="PPN">PPN</option>
                                                                    <option value="BPHTB">BPHTB</option>
                                                                    <option value="Biaya Proses">Biaya Proses</option>
                                                                </select>

                                                                <!-- <input required name="berita_acara_bb" id="berita_acara_bb"
                                                        class="form-control" type="text"> -->
                                                                <span class="help-block"></span>
                                                            </div>
                                                            <div class="form-group">
                                                                <label>Nominal</label>
                                                                <input name="nominal_bb" id="nominal_bb"
                                                                    onchange="sum_tg(this.value, '_bb')"
                                                                    class="form-control num tg" type="text">
                                                                <span class="help-block"></span>
                                                            </div>
                                                            <div class="form-group">
                                                                <label>Tanggal Jatuh Tempo</label>
                                                                <input required name="jatuh_tempo_tgl_bb"
                                                                    id="jatuh_tempo_tgl_bb"
                                                                    class="form-control flatpickr-human-friendly"
                                                                    type="date">
                                                                <span class="help-block"></span>
                                                            </div>
                                                            <button id="tambah_list_bb" type="button"
                                                                class="btn btn-outline-primary btn-block waves-effect"
                                                                onclick="tambah_('_bb')">+ Tagihan Biaya-biaya</button>
                                                            <!-- <button id="hapus_list" type="button" class="btn btn-outline-danger btn-block waves-effect" onclick="hapus()">+ Hapus List</button> -->
                                                        </div>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-12 col-md-8 col-lg-8">

                                            <div class="card">
                                                <div class="card-header">
                                                    <h5 class="card-title">List Tagihan</h5>
                                                </div>
                                                <div class="card-body">
                                                    <div class="table-responsive">
                                                        <table id="list_kendaraan" class="table">
                                                            <thead class="thead-dark">
                                                                <tr>
                                                                    <th>Keterangan</th>
                                                                    <th>Jatuh Tempo</th>
                                                                    <th>Nominal</th>
                                                                    <th></th>
                                                                </tr>
                                                            </thead>
                                                            <tbody id="list_cicilan_here">
                                                                <tr>
                                                                    <td colspan="5" class="text-center">Tidak Ada Data
                                                                    </td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                        <!-- <button class="btn btn-sm btn-primary" onclick="addRow()">Tambah Baris</button> -->

                                                    </div>
                                                </div>
                                            </div>

                                        </div>

                                    </div>
                                    <div class="sticky-button-wrapper">
                                        <div class="idk-inline-upload-progress w-100 mb-1" style="display: none;">
                                            <div class="d-flex justify-content-between align-items-center mb-50">
                                                <span class="idk-inline-status font-weight-bold text-primary font-small-3">
                                                    <i class="fas fa-cloud-upload-alt mr-50"></i>Mengunggah berkas...
                                                </span>
                                                <span class="idk-inline-percentage font-weight-bold text-primary font-small-3">0%</span>
                                            </div>
                                            <div class="progress" style="height: 8px; border-radius: 4px; background: #e5eaf2; overflow: hidden;">
                                                <div class="idk-inline-bar progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                                    role="progressbar" style="width: 0%; transition: width 0.2s ease;"></div>
                                            </div>
                                            <small class="idk-inline-hint text-muted d-block mt-25 font-small-2">Sedang mengunggah dokumen & menyimpan data...</small>
                                        </div>
                                        <div>
                                            <button type="reset" class="btn btn-outline-danger mr-1"
                                                data-dismiss="modal">Tutup</button>

                                            <a onclick="btnNext('#idk_biaya-tab')" class="btn btn-secondary mr-1"
                                                href="javascript:void(0)"><i class="fa fa-arrow-left"
                                                    aria-hidden="true"></i> Sebelumnya</a>
                                            <button type="button" class="btn btn-success data-submit btn-save-idk mr-1"
                                                onclick="btnNext('save')">
                                                Simpan <i class="fa fa-save" aria-hidden="true"></i></button>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane" id="idk_arsip" aria-labelledby="idk_arsip-tab" role="tabpanel">
                                    <div class="row">
                                        <div class="col-sm-12 col-md-6 col-lg-6">
                                            <div class="card file-container">
                                                <div class="card-body">
                                                    <div class="form-group">
                                                        <label>File SPPTB Yang Sudah Ditandatangani</label>
                                                        <div class="custom-file">
                                                            <input type="file" class="custom-file-input"
                                                                accept="application/pdf" name="file_spptb"
                                                                id="idk_file_spptb" onchange="if(this.files &amp;&amp; this.files[0]) $('#label-idk_file_spptb').text(this.files[0].name);" />
                                                            <label class="custom-file-label text-truncate" id="label-idk_file_spptb"
                                                                for="idk_file_spptb">Upload SPPTB yang sudah
                                                                ditandatangani</label>
                                                        </div>
                                                        <div id="list-idk_file_spptb">
                                                        </div>
                                                    </div>
                                                    <div class="form-group">
                                                        <label>Lampiran Surat Kuasa SPPTB</label>
                                                        <div class="custom-file">
                                                            <input type="file" class="custom-file-input"
                                                                accept="application/pdf" name="file_surat_kuasa"
                                                                id="idk_file_surat_kuasa" onchange="if(this.files &amp;&amp; this.files[0]) $('#label-idk_file_surat_kuasa').text(this.files[0].name);" />
                                                            <label class="custom-file-label text-truncate"
                                                                id="label-idk_file_surat_kuasa"
                                                                for="idk_file_surat_kuasa">Upload Lampiran Surat Kuasa
                                                                SPPTB</label>
                                                        </div>
                                                        <div id="list-idk_lampiran">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-12 col-md-6 col-lg-6">
                                            <div class="card file-container">
                                                <div class="card-head">
                                                    <ul class="nav nav-tabs mb-1 mt-1" role="tablist">
                                                        <li class="nav-item">
                                                            <a class="nav-link active" id="spptb_ttd-tab"
                                                                data-toggle="tab" href="#spptb_ttd"
                                                                aria-controls="spptb_ttd" role="tab"
                                                                aria-selected="true">SPPTB Sudah Ditandatangan</a>
                                                        </li>
                                                        <li class="nav-item">
                                                            <a class="nav-link" id="spptb_riwayat-tab" data-toggle="tab"
                                                                href="#spptb_riwayat" aria-controls="spptb_riwayat"
                                                                role="tab" aria-selected="true">Riwayat Upload SPPTB</a>
                                                        </li>
                                                    </ul>
                                                </div>
                                                <div class="card-body">
                                                    <div class="tab-content">
                                                        <div class="tab-pane show active" id="spptb_ttd"
                                                            aria-labelledby="spptb_ttd-tab" role="tabpanel">
                                                            <div id="spptb_ttd_file"></div>
                                                        </div>
                                                        <div class="tab-pane" id="spptb_riwayat"
                                                            aria-labelledby="spptb_riwayat-tab" role="tabpanel">
                                                            <div class="table-responsive">
                                                                <table class="table mb-0">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>No</th>
                                                                            <th>File</th>
                                                                            <th>Oleh</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody id="spptb_ttd_file-here"></tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="sticky-button-wrapper">
                                        <div class="idk-inline-upload-progress w-100 mb-1" style="display: none;">
                                            <div class="d-flex justify-content-between align-items-center mb-50">
                                                <span class="idk-inline-status font-weight-bold text-primary font-small-3">
                                                    <i class="fas fa-cloud-upload-alt mr-50"></i>Mengunggah berkas...
                                                </span>
                                                <span class="idk-inline-percentage font-weight-bold text-primary font-small-3">0%</span>
                                            </div>
                                            <div class="progress" style="height: 8px; border-radius: 4px; background: #e5eaf2; overflow: hidden;">
                                                <div class="idk-inline-bar progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                                    role="progressbar" style="width: 0%; transition: width 0.2s ease;"></div>
                                            </div>
                                            <small class="idk-inline-hint text-muted d-block mt-25 font-small-2">Sedang mengunggah dokumen & menyimpan data...</small>
                                        </div>
                                        <div>
                                            <button type="reset" class="btn btn-outline-danger mr-1"
                                                data-dismiss="modal">Tutup</button>

                                            <a onclick="btnNext('#idk_tagihan-tab')" class="btn btn-secondary mr-1"
                                                href="javascript:void(0)"><i class="fa fa-arrow-left"
                                                    aria-hidden="true"></i> Sebelumnya</a>
                                            <button type="button" class="btn btn-success data-submit btn-save-idk mr-1"
                                                onclick="btnNext('save')">
                                                Simpan <i class="fa fa-save" aria-hidden="true"></i></button>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane" id="idk_riwayat" aria-labelledby="idk_riwayat-tab"
                                    role="tabpanel">
                                    <div class="row">
                                        <div class="col-sm-12 col-md-6 col-lg-6 d-none"
                                            id="idk-riwayat-ganti-nama-section">

                                            <div class="card file-container">
                                                <div class="card-body">
                                                    <button class="btn btn-outline-warning" id="btn-refresh-ganti_nama"
                                                        onclick="getRiwayatGantinama()">Muat Ulang Riwayat</button>
                                                    <div class="divider divider-left">
                                                        <div class="divider-text" id="idk-riwayat-ganti-nama-title">Riwayat Ganti Nama</div>
                                                    </div>
                                                    <div class="table-responsive">
                                                        <table class="table mb-0">
                                                            <thead>
                                                                <tr>
                                                                    <th>No</th>
                                                                    <th>Konsumen / SPPTB</th>
                                                                    <th>Oleh</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody id="riwayat_ganti_nama-here"></tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-12 col-md-6 col-lg-6">
                                            <div class="card file-container">
                                                <div class="card-body">
                                                    <button type="button" class="btn btn-outline-primary mb-25" id="btn-ganti_kavling"
                                                        onclick="openPindahKavlingModal()"><i class="fas fa-exchange-alt mr-25"></i> Pindah Kavling</button>
                                                    <button type="button" class="btn btn-outline-danger mb-25" id="btn-tarik_ke_nup"
                                                        onclick="openTarikKeNupModal()"><i class="fas fa-undo-alt mr-25"></i> Tarik ke NUP</button>
                                                    <button type="button" class="btn btn-outline-warning mb-25"
                                                        id="btn-refresh-ganti_kavling"
                                                        onclick="getRiwayatGantiKavling()">Muat Ulang Data </button>
                                                    <div class="divider">
                                                        <div class="divider-text">Riwayat Kavling & NUP </div>
                                                    </div>
                                                    <div class="table-responsive">
                                                        <table class="table mb-0">
                                                            <thead>
                                                                <tr>
                                                                    <th>No</th>
                                                                    <th>Aksi & Perpindahan Kavling</th>
                                                                    <th>Oleh</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody id="ganti_kavling-here"></tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="sticky-button-wrapper">
                                        <div class="idk-inline-upload-progress w-100 mb-1" style="display: none;">
                                            <div class="d-flex justify-content-between align-items-center mb-50">
                                                <span class="idk-inline-status font-weight-bold text-primary font-small-3">
                                                    <i class="fas fa-cloud-upload-alt mr-50"></i>Mengunggah berkas...
                                                </span>
                                                <span class="idk-inline-percentage font-weight-bold text-primary font-small-3">0%</span>
                                            </div>
                                            <div class="progress" style="height: 8px; border-radius: 4px; background: #e5eaf2; overflow: hidden;">
                                                <div class="idk-inline-bar progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                                    role="progressbar" style="width: 0%; transition: width 0.2s ease;"></div>
                                            </div>
                                            <small class="idk-inline-hint text-muted d-block mt-25 font-small-2">Sedang mengunggah dokumen & menyimpan data...</small>
                                        </div>
                                        <div>
                                            <button type="reset" class="btn btn-outline-danger mr-1"
                                                data-dismiss="modal">Tutup</button>

                                            <a onclick="btnNext('#idk_tagihan-tab')" class="btn btn-secondary mr-1"
                                                href="javascript:void(0)"><i class="fa fa-arrow-left"
                                                    aria-hidden="true"></i> Sebelumnya</a>
                                            <button type="button" class="btn btn-success data-submit btn-save-idk mr-1"
                                                onclick="btnNext('save')">
                                                Simpan <i class="fa fa-save" aria-hidden="true"></i></button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                    <br>
                </div>
                <!-- <div class="modal-footer">
                    <button type="reset" class="btn btn-outline-danger" data-dismiss="modal">Tutup</button>

                    <a id="prev-form-btn-idk_keu" onclick="btnPrev()" disabled="disabled" class="btn btn-secondary mr-1"
                        href="javascript:void(0)"><i class="fa fa-arrow-left" aria-hidden="true"></i> Sebelumnya</a>
                    <a id="add-form-btn-idk_keu" class="btn btn-primary data-submit mr-1" href="javascript:void(0)"
                        onclick="btnNext('#add-form-btn-idk_keu')">
                        Simpan <i class="fa fa-arrow-right" aria-hidden="true"></i></a>

                </div> -->
            </form>
        </div>
    </div>
</section>

<?php if (!defined('SIGAPP_SALES_SELECT2_JS_LOADED')): define('SIGAPP_SALES_SELECT2_JS_LOADED', true); ?>
<script src="<?= base_url('assets/js/sales/sales-select2-helper.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/sales/sales-select2-helper.js') ?>"></script>
<?php endif; ?>
<script>
    window.idkIsSubmitting = false;

    window.getIdkFilesInfo = function() {
        var fileInputs = [{
                id: "file_ktp",
                label: "KTP"
            },
            {
                id: "file_npwp",
                label: "NPWP"
            },
            {
                id: "file_data_diri",
                label: "Data Diri"
            },
            {
                id: "idk_file_spptb",
                label: "SPPTB"
            },
            {
                id: "idk_file_surat_kuasa",
                label: "Surat Kuasa"
            }
        ];
        var totalBytes = 0;
        var count = 0;
        var names = [];

        fileInputs.forEach(function(item) {
            var el = document.getElementById(item.id);
            if (el && el.files && el.files[0] && el.files[0].size > 0) {
                totalBytes += el.files[0].size;
                count++;
                names.push(item.label);
            }
        });

        var hasFiles = count > 0;
        var sizeStr = "";
        if (totalBytes > 0) {
            if (totalBytes >= 1024 * 1024) {
                sizeStr = (totalBytes / (1024 * 1024)).toFixed(1) + " MB";
            } else {
                sizeStr = Math.round(totalBytes / 1024) + " KB";
            }
        }

        return {
            hasFiles: hasFiles,
            count: count,
            totalBytes: totalBytes,
            text: hasFiles ? count + " berkas (" + names.join(", ") + ") • " + sizeStr : ""
        };
    };

    window.startIdkLoading = function(hasFiles, fileInfoText) {
        window.idkIsSubmitting = true;

        // 1. Disable all Simpan buttons & change text with spinner
        var $saveBtns = $("#modal-isi_data_konsumen .btn-save-idk, #add-form-btn-idk_keu");
        $saveBtns.prop("disabled", true)
            .addClass("disabled")
            .css("pointer-events", "none")
            .html('<i class="fa fa-spinner fa-spin mr-50"></i> Menyimpan...');

        // 2. Disable other buttons in modal (close, nav)
        $("#modal-isi_data_konsumen .sticky-button-wrapper button, #modal-isi_data_konsumen .sticky-button-wrapper a, #modal-isi_data_konsumen .close")
            .not(".btn-save-idk")
            .prop("disabled", true)
            .addClass("disabled")
            .css("pointer-events", "none");

        // 3. Reset progress bars
        $("#idk-upload-progress-bar, .idk-inline-bar")
            .css("width", "0%")
            .attr("aria-valuenow", 0);
        $("#idk-upload-percentage, .idk-inline-percentage").text("0%");

        // 4. Update status messages
        if (hasFiles) {
            $("#idk-status-text, .idk-inline-status").html('<i class="fas fa-cloud-upload-alt mr-50 text-primary"></i> Mengunggah dokumen & berkas...');
            $("#idk-file-info").text(fileInfoText || "Mengunggah berkas...");
            $("#idk-upload-hint, .idk-inline-hint").text("Sedang mengunggah dokumen ke server, mohon tunggu...");
        } else {
            $("#idk-status-text, .idk-inline-status").html('<i class="fas fa-save mr-50 text-primary"></i> Menyimpan data konsumen...');
            $("#idk-file-info").text("");
            $("#idk-upload-progress-bar, .idk-inline-bar").css("width", "60%").attr("aria-valuenow", 60);
            $("#idk-upload-percentage, .idk-inline-percentage").text("Memproses...");
            $("#idk-upload-hint, .idk-inline-hint").text("Sedang memproses data di server, mohon tunggu...");
        }

        // 5. Show inline progress & modal overlay
        $(".idk-inline-upload-progress").slideDown(200);
        $("#idk-loading-overlay").fadeIn(200);
    };

    window.updateIdkUploadProgress = function(percent, hasFiles) {
        percent = Math.min(100, Math.max(0, percent));
        if (hasFiles) {
            $("#idk-upload-progress-bar, .idk-inline-bar")
                .css("width", percent + "%")
                .attr("aria-valuenow", percent);
            $("#idk-upload-percentage, .idk-inline-percentage").text(percent + "%");

            if (percent < 100) {
                $("#idk-status-text, .idk-inline-status").html('<i class="fas fa-cloud-upload-alt mr-50 text-primary"></i> Mengunggah dokumen (' + percent + '%)...');
            } else {
                $("#idk-status-text, .idk-inline-status").html('<i class="fas fa-spinner fa-spin mr-50 text-primary"></i> Menyimpan data di server...');
                $("#idk-upload-hint, .idk-inline-hint").text("Dokumen selesai diunggah. Sedang mencatat ke database...");
            }
        }
    };

    window.stopIdkLoading = function() {
        window.idkIsSubmitting = false;

        // 1. Hide overlay & inline progress
        $("#idk-loading-overlay").fadeOut(200);
        $(".idk-inline-upload-progress").slideUp(200);

        // 2. Re-enable Simpan buttons & restore text
        var $saveBtns = $("#modal-isi_data_konsumen .btn-save-idk, #add-form-btn-idk_keu");
        $saveBtns.prop("disabled", false)
            .removeClass("disabled")
            .css("pointer-events", "")
            .html('Simpan <i class="fa fa-save" aria-hidden="true"></i>');

        // 3. Re-enable other modal buttons
        $("#modal-isi_data_konsumen .sticky-button-wrapper button, #modal-isi_data_konsumen .sticky-button-wrapper a, #modal-isi_data_konsumen .close")
            .prop("disabled", false)
            .removeClass("disabled")
            .css("pointer-events", "");
    };

    $(document).ready(function() {
        $("#modal-isi_data_konsumen").on("hidden.bs.modal", function() {
            stopIdkLoading();
        });
    });
</script>
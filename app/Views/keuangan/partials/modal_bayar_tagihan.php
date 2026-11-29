<?php if (empty($GLOBALS['__sigapp_tagihan_bayar_modal_css_loaded'])) : ?>
    <?php $GLOBALS['__sigapp_tagihan_bayar_modal_css_loaded'] = true; ?>
    <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/booking-fee.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/booking-fee.css') ?>">
    <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/tagihan-bayar-modal.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/tagihan-bayar-modal.css') ?>">
<?php endif; ?>

<!--#################################### Modal Keuangan #########################################-->
<div class="modal fade text-left" id="modal_divisi3">
    <div class="modal-dialog modal-dialog-scrollable modal-xl">
        <form id="fm-keuangan" class="add-new-record modal-content pt-0" autocomplete="off">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Bayar Tagihan</h5>
                <button type="button" class="close" data-dismiss="modal" id="close_modal_divisi3" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body flex-grow-1 keu-pay-body">
                <div class="keu-pay-layout">
                    <aside class="keu-pay-sidebar">
                        <div class="card keu-pay-hero">
                            <div class="card-body bg-primary text-light">
                                <div class="row">
                                    <div class="col-12">
                                        <p class="modal-title label_alamat"></p>
                                    </div>
                                    <div class="col-12">
                                        <div class="card keu-pay-meta-card">
                                            <div class="card-body">
                                                <h6><i class="fas fa-users"></i> <span>Konsumen</span></h6>
                                                <h5><strong><span id="fm-bayar-label_konsumen">-</span></strong></h5>
                                                <h6><i class="fas fa-calendar"></i> <span>Tanggal Booking</span></h6>
                                                <h5 class="mb-0"><strong><span id="fm-bayar-label_tgl">-</span> (Rp. <span id="fm-bayar-label_bookingfee">0</span>)</strong></h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-body">
                                <div class="divider divider-left">
                                    <div class="divider-text font-weight-bold">Harga & Detail Biaya MKDT</div>
                                </div>
                                <div id="fm-keu-biaya-mkdt">
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">Harga Jual</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_jual">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">Harga Jual Net</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_jual_net">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">Harga KPR</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_kpr">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">KPR ACC</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_kpr_acc">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">Uang Muka</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_uang_muka">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">Diskon UM</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_diskon_uang_muka">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">SBUM</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_sbum">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row is-total">
                                        <span class="keu-cost-label">Total UM</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="total_um">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">Administrasi</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_administrasi">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">BPHTB</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_bphtb">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">Biaya Proses</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_biaya_proses">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">PPN</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_ppn">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">Turun KPR</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_penambahan_um">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">Biaya Kavling Strategis</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_penambahan">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row">
                                        <span class="keu-cost-label">Biaya Kelebihan Tanah</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="harga_penambahan_tanah">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row is-total">
                                        <span class="keu-cost-label">Total Biaya Lain</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="total_biaya_lain">Rp. 0</span>
                                    </div>
                                    <div class="keu-cost-row is-total mb-0">
                                        <span class="keu-cost-label">Total Tercatat</span>
                                        <span class="keu-cost-value" data-biaya-mkdt="total_tercatat">Rp. 0</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </aside>
                    <section class="keu-pay-content">
                        <div class="card">
                            <div class="card-body pb-0 pt-0">
                                <input type="hidden" class="form-control" name="status_mkdt" id="status_mkdt" value="" />
                                <input type="hidden" class="form-control id_kavling" name="id_kavling" value="" />
                                <input type="hidden" class="form-control" id="id_mkdt" name="id_mkdt" value="" />
                                <input type="hidden" class="form-control" id="nama_konsumen" name="nama_konsumen" value="" />
                                <!-- <div class="hidden">
                                    <div class="form-group">
                                        <label for="booking_fee_paid">Sudah Bayar Booking Fee</label>
                                        <select class="form-control" id="booking_fee_paid" name="booking_fee_paid">
                                            <option value="0">Belum</option>
                                            <option value="1" selected>Sudah</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="keu_booking_fee">Booking Fee</label>
                                        <input type="text" id="keu_booking_fee" name="keu_booking_fee"
                                            class="form-control num" value="" />
                                    </div>
                                    <div class="form-group">
                                        <label for="keu_booking_tgl">Tanggal Bayar Booking Fee</label>
                                        <input type="text" id="keu_booking_tgl" name="keu_booking_tgl"
                                            class="form-control flatpickr-human-friendly" placeholder="-" />
                                    </div>
                                </div> -->

                                <ul class="nav nav-tabs mb-1 mt-1" role="tablist">
                                    <li class="nav-item active">
                                        <a class="nav-link" id="tagihan-tab" data-toggle="tab" href="#tagihan" aria-controls="home"
                                            role="tab" aria-selected="true">Tagihan</a>
                                    </li>
                                    <!-- <li class="nav-item">
                                        <a class="nav-link" id="bb-tab" data-toggle="tab" href="#bb" aria-controls="home" role="tab"
                                            aria-selected="true">Biaya-biaya</a>
                                    </li> -->
                                    <li class="nav-item">
                                        <a class="nav-link" id="log_pembayaran-tab" data-toggle="tab" href="#log_pembayaran"
                                            aria-controls="log_pembayaran" role="tab" aria-selected="false">Riwayat Pembayaran</a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div class="tab-content">
                            <div class="tab-pane active" id="tagihan" aria-labelledby="tagihan-tab" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-4 col-sm-12 col-lg-4">
                                        <div class="row hidden">
                                            <div class="col-9">
                                                <h5 class="text-primary">Tandai Sebagai Sudah Lunas</h5>
                                            </div>
                                            <div class="col-3">
                                                <div class="custom-control custom-switch custom-control-inline">
                                                    <input type="checkbox" class="custom-control-input cbp" id="is_lunas" name="is_lunas"
                                                        value="1" />
                                                    <label class="custom-control-label" for="is_lunas"></label>
                                                </div>
                                            </div>
                                        </div>

                                        <div id="keu-booking-fee-section"></div>

                                        <div id="keu-payment-summary-section"></div>
                                    </div>
                                    <div class="col-md-3 col-sm-12 col-lg-3" hidden>
                                        <div class="divider">
                                            <div class="divider-text">Total Uang Muka</div>
                                        </div>
                                        <div class="form-group">
                                            <label for="bt-total_biaya_um">Total Tagihan</label>
                                            <input readonly type="text" class="form-control num" id="bt-total_biaya_um"
                                                name="bt-total_biaya_um">
                                        </div>

                                        <hr>
                                        <div class="form-group">
                                            <label for="bt-sudah_bayar_um">Sudah Bayar</label>
                                            <input type="text" class="form-control num" readonly id="bt-sudah_bayar_um"
                                                name="bt-sudah_bayar_um">
                                        </div>
                                        <div class="form-group">
                                            <label for="bt-sisa_tagihan_um">Sisa Tagihan</label>
                                            <input type="text" class="form-control num" readonly id="bt-sisa_tagihan_um"
                                                name="bt-sisa_tagihan_um">
                                        </div>
                                        <div class="form-group">
                                            <label for="bt-persentase_bayar_tagihan_um">Persentase</label>
                                            <input type="text" class="form-control" style="text-align:right" readonly
                                                id="bt-persentase_bayar_tagihan_um" name="bt-persentase_bayar_tagihan_um">
                                        </div>
                                        <div id="hide_refund">
                                            <div class="divider">
                                                <div class="divider-text">Refund</div>
                                            </div>
                                            <div class="form-group">
                                                <div class="custom-control custom-switch custom-control-inline">
                                                    <input type="checkbox" class="custom-control-input cbp" id="refund_paid"
                                                        name="refund_paid" value="1" />
                                                    <label class="custom-control-label" for="refund_paid">Pembayaran
                                                        Selesai</label>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label for="keterangan_refund">Keterangan</label>
                                                <textarea class="form-control" id="keterangan_refund" name="keterangan_refund"
                                                    rows="3" placeholder="Keterangan"></textarea>
                                            </div>
                                            <div class="form-group">
                                                <label for="nominal_refund">Nominal</label>
                                                <input type="text" class="form-control num" id="nominal_refund"
                                                    name="nominal_refund">
                                            </div>
                                            <div class="form-group">
                                                <label for="tanggal_refund">Tanggal Refund</label>
                                                <input type="text" id="tanggal_refund" name="tanggal_refund"
                                                    class="form-control flatpickr-human-friendly" placeholder="-" />
                                            </div>
                                        </div>

                                    </div>
                                    <div class="col-md-8 col-sm-12 col-lg-8">
                                        <div class="row">
                                            <div class="col-12">
                                                <div class="card keu-pay-form-card">
                                                    <div class="card-body">
                                                        <div class="divider divider-left mt-0">
                                                            <div class="divider-text font-weight-bold">Form Bayar &amp; Pilih Tagihan</div>
                                                        </div>
                                                        <select multiple="multiple" name="bt-for[]" id="bt-for" class="d-none"></select>
                                                        <div class="row">
                                                            <div class="col-md-5 col-sm-12">
                                                                <div class="form-group">
                                                                    <label for="bt-tanggal_bayar_um">Tanggal Pembayaran <span class="text-danger">*</span></label>
                                                                    <input type="text" id="bt-tanggal_bayar_um" name="bt-tanggal_bayar_um"
                                                                        class="form-control flatpickr-human-friendly" placeholder="Pilih tanggal..." />
                                                                </div>
                                                            </div>
                                                            <div class="col-md-7 col-sm-12">
                                                                <div class="form-group">
                                                                    <label for="bt-bayar_tagihan_um">Nominal Pembayaran <span class="text-danger">*</span></label>
                                                                    <div class="input-group keu-pay-nominal-group">
                                                                        <div class="input-group-prepend">
                                                                            <span class="input-group-text">Rp</span>
                                                                        </div>
                                                                        <input type="text" class="form-control num text-right" id="bt-bayar_tagihan_um"
                                                                            name="bt-bayar_tagihan_um" placeholder="0" inputmode="decimal">
                                                                        <div class="input-group-append">
                                                                            <button type="button" class="btn btn-outline-primary" id="btn-keu-lunasi-sisa"
                                                                                title="Isi nominal sesuai seluruh sisa tagihan belum lunas">
                                                                                <i class="fas fa-check-double mr-25"></i>Lunasi Sisa
                                                                            </button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="divider divider-left">
                                                            <div class="divider-text font-weight-bold">Alokasi ke Daftar Tagihan</div>
                                                        </div>

                                                        <div id="keu-alloc-toolbar" class="keu-alloc-toolbar">
                                                            <div class="keu-alloc-toolbar-top">
                                                                <div class="keu-alloc-mode-wrap">
                                                                    <span id="keu-alloc-mode-badge" class="keu-status-pill is-auto">
                                                                        <i class="fas fa-magic mr-25"></i>Otomatis (Urut Jatuh Tempo)
                                                                    </span>
                                                                    <small id="keu-alloc-mode-hint" class="keu-alloc-mode-hint">
                                                                        Nominal otomatis dialokasikan berurutan dari jatuh tempo paling awal. Centang atau ubah nominal baris untuk prioritas manual.
                                                                    </small>
                                                                </div>
                                                                <div class="keu-alloc-actions">
                                                                    <button type="button" class="btn btn-sm btn-outline-primary d-none" id="btn-keu-alloc-remaining">
                                                                        <i class="fas fa-bolt mr-25"></i>Alokasikan Sisa
                                                                    </button>
                                                                    <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="btn-keu-reset-auto">
                                                                        <i class="fas fa-undo-alt mr-25"></i>Reset Otomatis
                                                                    </button>
                                                                </div>
                                                            </div>
                                                            <div class="keu-alloc-summary-bar">
                                                                <div class="keu-alloc-summary-item">
                                                                    <span>Teralokasi ke Tagihan</span>
                                                                    <strong id="keu-alloc-total-text">Rp 0</strong>
                                                                </div>
                                                                <div class="keu-alloc-summary-item">
                                                                    <span>Sisa Belum Teralokasi</span>
                                                                    <strong id="keu-alloc-remaining-text" class="is-ok">Rp 0</strong>
                                                                </div>
                                                            </div>
                                                            <div id="keu-alloc-inline-msg" class="keu-alloc-inline-msg d-none" role="alert"></div>
                                                        </div>

                                                        <div id="tb-data-tagihan" class="keu-alloc-list-wrap"></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="card">
                                                    <div class="card-body">
                                                        <div class="divider divider-left mt-0">
                                                            <div class="divider-text font-weight-bold">Alokasi Pos Biaya (Akuntansi MKDT)</div>
                                                        </div>
                                                        <div class="row">
                                                            <div class="col-12">
                                                                <div class="keu-pos-summary-box">
                                                                    <div class="row">
                                                                        <div class="col-4">
                                                                            <h5>Total harus Dialokasikan</h5>
                                                                        </div>
                                                                        <div class="col-8 text-right">
                                                                            <h5 class="text-success text-right"><strong id="fm-keu-total_dialokasi"></strong></h5>
                                                                        </div>
                                                                        <div class="col-4">
                                                                            <h5>Sisa Belum Dialokasi</h5>
                                                                        </div>
                                                                        <div class="col-8 text-right">
                                                                            <h5 class="text-danger text-right"><strong id="fm-keu-sisa_belum_dialokasi"></strong></h5>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-12">
                                                                <button class="btn btn-sm btn-outline-primary mb-1" id="btn-add-item-alokasi" type="button">
                                                                    <i class="fas fa-plus"></i> Tambah Item
                                                                </button>
                                                                <div class="table-responsive">
                                                                    <table class="table table-sm table-bordered">
                                                                        <thead>
                                                                            <tr>
                                                                                <th></th>
                                                                                <th>Item</th>
                                                                                <th>Nominal</th>
                                                                            </tr>
                                                                        </thead>
                                                                        <tbody id="tb-alokasi-dana">
                                                                        </tbody>
                                                                    </table>
                                                                </div>
                                                            </div>
                                                        </div>


                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card">
                                            <div class="card-body">
                                                <div class="hide_lunas">
                                                    <div class="form-group mb-0">
                                                        <label for="bt-berita_acara_um">Catatan</label>
                                                        <textarea class="form-control" id="bt-berita_acara_um" name="bt-berita_acara_um"
                                                            rows="3" placeholder="Keterangan"></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>

                            </div>

                            <div class="tab-pane" id="log_pembayaran" aria-labelledby="log_pembayaran-tab" role="tabpanel">
                                <div class="row">

                                    <div class="col-md-12 col-sm-12 col-lg-12">
                                        <div class="card">
                                            <div class="card-body">
                                                <div class="divider divider-left">
                                                    <div class="divider-text font-weight-bold">Riwayat Pembayaran</div>
                                                </div>
                                                <div class="table-responsive">
                                                    <table class="table mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th scope="col" class="text-nowrap">No</th>
                                                                <th scope="col" class="text-nowrap">Tanggal Bayar</th>
                                                                <th scope="col" class="text-nowrap">Nominal</th>
                                                                <th scope="col" class="text-nowrap">Berita Acara</th>
                                                                <th scope="col" class="text-nowrap">Oleh</th>
                                                                <th scope="col" class="text-nowrap"></th>
                                                            </tr>
                                                        </thead>
                                                        <tbody id="tb-data-log_pembayaran">
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                                <!-- <div class="col-md-12 col-sm-12 col-lg-12">
                                <div class="divider">
                                    <div class="divider-text">Riwayat Pembayaran Biaya-biaya</div>
                                    <div class="table-responsive">
                                        <table class="table mb-0">
                                            <thead>
                                                <tr>
                                                    <th scope="col" class="text-nowrap">No</th>
                                                    <th scope="col" class="text-nowrap">Tanggal Bayar</th>
                                                    <th scope="col" class="text-nowrap">Nominal</th>
                                                    <th scope="col" class="text-nowrap">Berita Acara</th>
                                                    <th scope="col" class="text-nowrap">Oleh</th>
                                                    <th scope="col" class="text-nowrap"></th>
                                                </tr>
                                            </thead>
                                            <tbody id="tb-data-log_pembayaran_bb">
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div> -->
                            </div>
                        </div>
                    </section>
                </div>
            </div>
            <div class="modal-footer">
                <button type="reset" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="add-form-btn-keuangan btn btn-primary data-submit mr-1"
                    onclick="save_keuangan(); return false;" href="javascript:void(0)">Simpan</button>
            </div>
        </form>
    </div>
</div>
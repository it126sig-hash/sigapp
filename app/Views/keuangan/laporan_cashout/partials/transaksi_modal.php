<!-- Modal Daftar Transaksi Cashout Berpaginasi (Drill-down Laporan) -->
<div class="modal fade" id="modal-laporan-cashout-list" tabindex="-1" role="dialog" aria-labelledby="klc-tx-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <span class="detail-title-icon" aria-hidden="true"><i class="fas fa-list-ul"></i></span>
                    <span class="klc-tx-title-wrap">
                        <span id="klc-tx-modal-title">Daftar Transaksi Cashout</span>
                        <small class="klc-tx-modal-subtitle" id="klc-tx-modal-subtitle">Memuat konteks filter...</small>
                    </span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <!-- Toolbar: Ringkasan Pill + Pencarian Cepat + Per Halaman -->
                <div class="card klc-tx-toolbar-card">
                    <div class="card-body">
                        <div class="klc-tx-toolbar">
                            <div class="klc-tx-summary-pills">
                                <span class="klc-tx-pill klc-tx-pill--count">
                                    <i class="fas fa-receipt" aria-hidden="true"></i>
                                    <span>Total Transaksi:</span>
                                    <strong id="klc-tx-summary-count">0</strong>
                                </span>
                                <span class="klc-tx-pill klc-tx-pill--nominal">
                                    <i class="fas fa-coins" aria-hidden="true"></i>
                                    <span>Total Nominal:</span>
                                    <strong id="klc-tx-summary-nominal">Rp 0</strong>
                                </span>
                            </div>

                            <form id="klc-tx-search-form" class="klc-tx-controls">
                                <div class="input-group input-group-sm klc-tx-search-group">
                                    <input type="text" id="klc-tx-search" class="form-control" placeholder="Cari voucher, item, penerima, keterangan...">
                                    <div class="input-group-append">
                                        <button type="submit" id="klc-tx-btn-search" class="btn btn-primary">
                                            <i class="fas fa-search mr-25" aria-hidden="true"></i>Cari
                                        </button>
                                    </div>
                                </div>
                                <div class="klc-tx-perpage-wrap">
                                    <label for="klc-tx-per-page" class="mb-0">Per halaman:</label>
                                    <select id="klc-tx-per-page" class="form-control form-control-sm">
                                        <option value="10" selected>10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                    </select>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div id="klc-tx-error" class="alert alert-danger" role="alert" hidden></div>

                <div class="card klc-tx-table-card mb-0">
                    <div id="klc-tx-loading" class="klc-tx-loading-bar" hidden>
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        <span>Memuat daftar transaksi Cashout...</span>
                    </div>

                    <div class="table-responsive" id="klc-tx-table-wrap">
                        <table id="klc-tx-table" class="table table-hover klc-tx-table">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 48px;">#</th>
                                    <th>No. Voucher &amp; Tanggal</th>
                                    <th>Item &amp; Akun COA</th>
                                    <th>Target / Kavling</th>
                                    <th>Penerima &amp; Keterangan</th>
                                    <th class="text-right">Nominal</th>
                                    <th class="text-center">Lampiran</th>
                                </tr>
                            </thead>
                            <tbody id="klc-tx-tbody"></tbody>
                        </table>
                    </div>

                    <div id="klc-tx-empty" class="klc-tx-empty-state" hidden></div>
                </div>
            </div>

            <div class="modal-footer klc-tx-modal-footer">
                <div class="klc-tx-page-info" id="klc-tx-page-info">Menampilkan 0 dari 0 transaksi</div>
                <div class="klc-tx-footer-right">
                    <nav aria-label="Navigasi halaman transaksi">
                        <ul class="pagination pagination-sm mb-0 klc-tx-pagination" id="klc-tx-pagination"></ul>
                    </nav>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

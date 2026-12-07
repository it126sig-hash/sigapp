<!DOCTYPE html>
<html>
<?php
if (! function_exists('format_tgl')) {
    function format_tgl($tgl)
    {
        if ($tgl == "" || $tgl == "0000-00-00" || $tgl == null) {
            return "-";
        }
        return date_format(date_create($tgl), "d-M-Y");
    }
}
?>

<head>
    <style>
        /* Pengaturan Halaman A4 Landscape untuk mPDF */
        body {
            font-family: Arial, sans-serif;
            font-size: 7pt;
            /* Ukuran font lebih kecil agar kolom muat */
            margin: 0;
            padding: 0;
        }

        h2 {
            text-align: center;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            /* Membantu menjaga lebar kolom tetap konsisten */
        }

        th,
        td {
            border: 0.5pt solid #000;
            padding: 5px 3px;
            text-align: left;
            word-wrap: break-word;
            /* Memastikan teks panjang tidak merusak tabel */
        }

        th {
            background-color: #f2f2f2;
            text-align: center;
            font-weight: bold;
            vertical-align: middle;
        }

        .center {
            text-align: center;
        }

        /* Mewarnai baris selang-seling agar mudah dibaca */
        tr:nth-child(even) {
            background-color: #fafafa;
        }
    </style>
</head>

<body>
    <?php
    $tgl = date('d F Y');
    $headerProyek = $nama_proyek ?? ($poskon[0]->nama_proyek ?? '');
    ?>
    <h2>List Konsumen <?= esc($status ?? 'Batal') ?><?= $headerProyek !== '' ? ' - ' . esc($headerProyek) : '' ?><br>
        <span style="font-size: 11pt;">Per <?= $tgl; ?></span>
    </h2>

    <table>
        <thead>
            <tr>
                <th rowspan="2" id="tb-NO">NO</th>
                <th colspan="2" id="tb-KAVLING">KAVLING</th>
                <th rowspan="2" id="tb-TYPE">TYPE</th>
                <th rowspan="2" id="tb-KET_BATAL">Keterangan Batal</th>
                <th rowspan="2" id="tb-STATUS_REFUND">Status Refund</th>
                <th rowspan="2">Nama Konsumen</th>
                <th rowspan="2">Tanggal Booking</th>
                <th rowspan="2">TUNAI/KPR</th>
                <th rowspan="2" id="tb-TOTAL_TAGIHAN">TOTAL TAGIHAN</th>
                <th rowspan="2" id="tb-SUDAH_BAYAR">SUDAH BAYAR</th>
                <th rowspan="2" id="tb-SISA_TAGIHAN">SISA TAGIHAN</th>
            </tr>
            <tr>
                <th id="tb-BLOK">BLOK</th>
                <th id="tb-NO_KAVLING">NO</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($poskon)): ?>
                <tr>
                    <td colspan="12" class="center">Tidak ada data sesuai filter</td>
                </tr>
            <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($poskon as $row): ?>
                    <?php
                    $amounts = \App\Services\Mkdt\PosisiKonsumenService::calculateBatalAmounts($row);
                    $isNup   = strcasecmp($amounts['jenis_batal'], 'NUP') === 0;
                    $total   = $amounts['total_tagihan'];
                    $bayar   = $amounts['sudah_bayar'];
                    $sisa    = $amounts['sisa_tagihan'];

                    $blokLabel      = $isNup ? 'NUP' : ($row->nama_jalan ?? '-');
                    $noKavlingLabel = $isNup
                        ? (! empty($row->no_nup) ? $row->no_nup : '-')
                        : ($row->no_kavling ?? '-');
                    $typeLabel      = $isNup ? '-' : ($row->id_tipe ?? $row->tipe_rumah ?? '-');

                    $tanggal_batal    = format_tgl($row->mkdt_batal_tgl ?? null);
                    $keterangan_batal = (string) ($row->keterangan_batal ?? '-');
                    $ketBatalHtml     = esc($keterangan_batal) . "<br><span style='color:#666;'>Dibatalkan pada: " . esc($tanggal_batal) . "</span>";
                    $status_refund    = ((int) ($row->perlu_refund ?? 0) === 1) ? 'Perlu Refund' : 'Tidak Perlu Refund';
                    $kpr              = ((int) ($row->is_kpr ?? 0) === 0) ? 'TUNAI' : 'KPR';
                    ?>
                    <tr>
                        <td class="center"><?= $no++; ?></td>
                        <td><?= esc((string) $blokLabel); ?></td>
                        <td class="center"><?= esc((string) $noKavlingLabel); ?></td>
                        <td class="center"><?= esc((string) $typeLabel); ?></td>
                        <td><?= $ketBatalHtml; ?></td>
                        <td class="center"><?= esc($status_refund); ?></td>
                        <td><?= esc((string) ($row->nama_konsumen ?? '-')); ?></td>
                        <td class="center"><?= (empty($row->booking_tgl) || $row->booking_tgl == "0000-00-00") ? "" : esc((string) $row->booking_tgl); ?></td>
                        <td class="center"><?= $kpr; ?></td>
                        <td class="center"><?= $total; ?></td>
                        <td class="center"><?= $bayar; ?></td>
                        <td class="center"><?= $sisa; ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>

        </tbody>
    </table>

</body>

</html>

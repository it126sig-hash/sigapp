<?php

namespace Tests\Unit\Keuangan;

use App\Repositories\Keuangan\KavlingCashflowReportRepository;
use App\Services\FileAccessService;
use App\Services\Keuangan\KavlingCashflowReportService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\Test\CIUnitTestCase;
use InvalidArgumentException;

final class KavlingCashflowReportServiceTest extends CIUnitTestCase
{
    public function testSummaryRecalculatesTotalsNetCashflowAndKpiFromRepository(): void
    {
        $repo = $this->createMock(KavlingCashflowReportRepository::class);
        $repo->expects($this->once())
            ->method('getSummary')
            ->with(
                [
                    'id_proyek'     => 5,
                    'id_cluster'    => null,
                    'id_jalan'      => null,
                    'status_filter' => 'all',
                    'date_from'     => '2026-01-01',
                    'date_to'       => '2026-12-31',
                    'search'        => '',
                ],
                [
                    'draw'      => 1,
                    'start'     => 0,
                    'length'    => 25,
                    'order_by'  => 'default',
                    'order_dir' => 'ASC',
                ]
            )
            ->willReturn([
                'recordsTotal'    => 2,
                'recordsFiltered' => 2,
                'kpi'             => [
                    'total_kavling'     => 2,
                    'cashin_pembayaran' => '35000000.00',
                    'cashin_akad'       => '150000000.00',
                    'cashin_dajam'      => '5000000.00',
                    'cashout_keuangan'  => '20000000.00',
                    'cashout_produksi'  => '80000000.00',
                    'cashout_subkon'    => '45000000.00',
                    'cashout_mgm'       => '2500000.00',
                    'cashout_pajak'     => '7500000.00',
                ],
                'rows' => [
                    [
                        'id_kavling'        => 101,
                        'id_proyek'         => 5,
                        'nama_proyek'       => 'Griya Harmoni',
                        'id_cluster'        => 10,
                        'nama_cluster'      => 'Cluster A',
                        'id_jalan'          => 20,
                        'nama_jalan'        => 'Jl. Anggrek',
                        'no_kavling'        => '1',
                        'tipe_rumah'        => '36/72',
                        'no_tipe_rumah'     => 'T36',
                        'id_mkdt'           => 99,
                        'status_mkdt'       => 'Akad',
                        'is_terjual'        => 1,
                        'nama_konsumen'     => 'Budi',
                        'cashin_pembayaran' => '35000000',
                        'cashin_akad'       => '150000000',
                        'cashin_dajam'      => '5000000',
                        'cashout_keuangan'  => '10000000',
                        'cashout_produksi'  => '50000000',
                        'cashout_subkon'    => '40000000',
                        'cashout_mgm'       => '2500000',
                        'cashout_pajak'     => '7500000',
                    ],
                    [
                        'id_kavling'        => 102,
                        'id_proyek'         => 5,
                        'nama_proyek'       => 'Griya Harmoni',
                        'id_cluster'        => 10,
                        'nama_cluster'      => 'Cluster A',
                        'id_jalan'          => 20,
                        'nama_jalan'        => 'Jl. Anggrek',
                        'no_kavling'        => '2',
                        'tipe_rumah'        => '36/72',
                        'no_tipe_rumah'     => 'T36',
                        'id_mkdt'           => null,
                        'status_mkdt'       => null,
                        'is_terjual'        => 0,
                        'nama_konsumen'     => '',
                        'cashin_pembayaran' => 0,
                        'cashin_akad'       => 0,
                        'cashin_dajam'      => 0,
                        'cashout_keuangan'  => '10000000',
                        'cashout_produksi'  => '30000000',
                        'cashout_subkon'    => '5000000',
                        'cashout_mgm'       => 0,
                        'cashout_pajak'     => 0,
                    ],
                ],
            ]);

        $service = $this->makeService($repo);
        $result  = $service->getSummary(
            ['id_proyek' => 5, 'date_from' => '2026-01-01', 'date_to' => '2026-12-31'],
            ['draw' => 1, 'start' => 0, 'length' => 25]
        );

        $this->assertSame(1, $result['draw']);
        $this->assertSame(2, $result['recordsTotal']);
        $this->assertSame(2, $result['recordsFiltered']);

        // KPI recalculated in backend
        $this->assertSame(190000000.0, $result['kpi']['total_cashin']);
        $this->assertSame(155000000.0, $result['kpi']['total_cashout']);
        $this->assertSame(35000000.0, $result['kpi']['net_cashflow']);

        // Row 1: Surplus & Terjual
        $row1 = $result['rows'][0];
        $this->assertSame('Jl. Anggrek No. 1', $row1['alamat_kavling']);
        $this->assertSame('Terjual', $row1['status_unit']);
        $this->assertSame(190000000.0, $row1['total_cashin']);
        $this->assertSame(110000000.0, $row1['total_cashout']);
        $this->assertSame(80000000.0, $row1['net_cashflow']);
        $this->assertSame('surplus', $row1['status_cashflow']);

        // Row 2: Defisit & Stock
        $row2 = $result['rows'][1];
        $this->assertSame('Stock', $row2['status_unit']);
        $this->assertSame('-', $row2['nama_konsumen']);
        $this->assertSame(0.0, $row2['total_cashin']);
        $this->assertSame(45000000.0, $row2['total_cashout']);
        $this->assertSame(-45000000.0, $row2['net_cashflow']);
        $this->assertSame('defisit', $row2['status_cashflow']);
    }

    public function testSummaryRejectsInvalidDateRange(): void
    {
        $service = $this->makeService($this->createMock(KavlingCashflowReportRepository::class));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tanggal awal tidak boleh lebih besar dari tanggal akhir.');

        $service->getSummary([
            'date_from' => '2026-12-31',
            'date_to'   => '2026-01-01',
        ]);
    }

    public function testSummaryRejectsInvalidDateFormat(): void
    {
        $service = $this->makeService($this->createMock(KavlingCashflowReportRepository::class));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Format tanggal awal tidak valid');

        $service->getSummary([
            'date_from' => '01-12-2026',
        ]);
    }

    public function testSummaryRejectsInvalidStatusFilter(): void
    {
        $service = $this->makeService($this->createMock(KavlingCashflowReportRepository::class));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Filter status kavling tidak valid.');

        $service->getSummary([
            'status_filter' => 'unknown_status',
        ]);
    }

    public function testSummaryNormalizesDataTablesOrderAndSearch(): void
    {
        $repo = $this->createMock(KavlingCashflowReportRepository::class);
        $repo->expects($this->once())
            ->method('getSummary')
            ->with(
                [
                    'id_proyek'     => null,
                    'id_cluster'    => 3,
                    'id_jalan'      => 7,
                    'status_filter' => 'surplus',
                    'date_from'     => '',
                    'date_to'       => '',
                    'search'        => 'Anggrek',
                ],
                [
                    'draw'      => 3,
                    'start'     => 0,
                    'length'    => 500,
                    'order_by'  => 'net_cashflow',
                    'order_dir' => 'DESC',
                ]
            )
            ->willReturn([
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'kpi'             => ['total_kavling' => 0],
                'rows'            => [],
            ]);

        $service = $this->makeService($repo);
        $result  = $service->getSummary(
            [
                'id_proyek'     => 0,
                'id_cluster'    => 3,
                'id_jalan'      => 7,
                'status_filter' => 'surplus',
            ],
            [
                'draw'    => 3,
                'start'   => -10,
                'length'  => 9999,
                'search'  => ['value' => ' Anggrek '],
                'columns' => [12 => ['data' => 'net_cashflow']],
                'order'   => [['column' => 12, 'dir' => 'desc']],
            ]
        );

        $this->assertSame(3, $result['draw']);
        $this->assertSame(0, $result['kpi']['total_kavling']);
    }

    public function testDetailRecalculatesBreakdownAndGeneratesSignedLampiranUrl(): void
    {
        $repo = $this->createMock(KavlingCashflowReportRepository::class);
        $repo->expects($this->once())
            ->method('getKavlingHeader')
            ->with(101)
            ->willReturn([
                'id_kavling'     => 101,
                'id_proyek'      => 5,
                'nama_proyek'    => 'Griya Harmoni',
                'id_cluster'     => 10,
                'nama_cluster'   => 'Cluster A',
                'id_jalan'       => 20,
                'nama_jalan'     => 'Jl. Anggrek',
                'no_kavling'     => '1',
                'tipe_rumah'     => '36/72',
                'no_tipe_rumah'  => 'T36',
                'id_mkdt'        => 99,
                'status_mkdt'    => 'Akad',
                'is_batal'       => 0,
                'nama_konsumen'  => 'Budi',
            ]);
        $repo->expects($this->once())
            ->method('getKavlingCashInDetails')
            ->with(101, '2026-01-01', '2026-12-31')
            ->willReturn([
                ['id' => 1, 'kategori' => 'pembayaran', 'nominal' => 15000000, 'tanggal_transaksi' => '2026-02-01', 'label' => 'Booking Fee', 'keterangan' => ''],
                ['id' => 2, 'kategori' => 'akad', 'nominal' => 120000000, 'tanggal_transaksi' => '2026-03-01', 'label' => 'Pencairan Akad', 'keterangan' => ''],
                ['id' => 3, 'kategori' => 'dajam', 'nominal' => 5000000, 'tanggal_transaksi' => '2026-03-05', 'label' => 'Dana Jaminan', 'keterangan' => ''],
            ]);
        $repo->expects($this->once())
            ->method('getKavlingCashOutDetails')
            ->with(101, '2026-01-01', '2026-12-31')
            ->willReturn([
                [
                    'kategori'          => 'keuangan',
                    'departemen'        => 'Keuangan',
                    'source_type'       => 'cashout_keuangan',
                    'id_cashout'        => 55,
                    'tanggal_transaksi' => '2026-02-10',
                    'item'              => 'Biaya Notaris',
                    'keterangan'        => 'AJB',
                    'nominal'           => 8000000,
                    'lampiran_path'     => 'cashout/55/nota.pdf',
                    'lampiran_name'     => 'nota.pdf',
                ],
                [
                    'kategori'          => 'produksi',
                    'departemen'        => 'Produksi',
                    'source_type'       => 'bayar_produksi',
                    'id_cashout'        => null,
                    'tanggal_transaksi' => '2026-02-20',
                    'item'              => 'Termin 1',
                    'keterangan'        => '',
                    'nominal'           => 40000000,
                    'lampiran_path'     => null,
                    'lampiran_name'     => null,
                ],
            ]);

        $fileAccess = $this->createMock(FileAccessService::class);
        $fileAccess->expects($this->exactly(2))
            ->method('signedUrl')
            ->willReturnCallback(static fn (string $source, int $id, int $ttl, ?string $variant, bool $download): string =>
                "https://sigapp.test/files/{$source}/{$id}?download=" . ($download ? '1' : '0')
            );

        $service = $this->makeService($repo, $fileAccess);
        $detail  = $service->getDetail(101, ['date_from' => '2026-01-01', 'date_to' => '2026-12-31'], 7);

        $this->assertSame('Jl. Anggrek No. 1', $detail['kavling']['alamat_kavling']);
        $this->assertSame(140000000.0, $detail['summary']['total_cashin']);
        $this->assertSame(48000000.0, $detail['summary']['total_cashout']);
        $this->assertSame(92000000.0, $detail['summary']['net_cashflow']);
        $this->assertSame('surplus', $detail['summary']['status_cashflow']);

        $this->assertTrue($detail['cash_out_rows'][0]['has_lampiran']);
        $this->assertSame('https://sigapp.test/files/cashout_lampiran/55?download=0', $detail['cash_out_rows'][0]['lampiran_url']);
        $this->assertSame('https://sigapp.test/files/cashout_lampiran/55?download=1', $detail['cash_out_rows'][0]['lampiran_download_url']);
        $this->assertArrayNotHasKey('lampiran_path', $detail['cash_out_rows'][0]);

        $this->assertFalse($detail['cash_out_rows'][1]['has_lampiran']);
        $this->assertNull($detail['cash_out_rows'][1]['lampiran_url']);
    }

    public function testExportExcelGeneratesValidXlsxPayload(): void
    {
        $repo = $this->createMock(KavlingCashflowReportRepository::class);
        $repo->expects($this->once())
            ->method('getExportRows')
            ->willReturn([
                [
                    'id_kavling'        => 101,
                    'id_proyek'         => 5,
                    'nama_proyek'       => 'Griya Harmoni',
                    'id_cluster'        => 10,
                    'nama_cluster'      => 'Cluster A',
                    'id_jalan'          => 20,
                    'nama_jalan'        => 'Jl. Anggrek',
                    'no_kavling'        => '1',
                    'tipe_rumah'        => '36/72',
                    'no_tipe_rumah'     => 'T36',
                    'id_mkdt'           => 99,
                    'status_mkdt'       => 'Akad',
                    'is_terjual'        => 1,
                    'nama_konsumen'     => 'Budi',
                    'cashin_pembayaran' => 15000000,
                    'cashin_akad'       => 100000000,
                    'cashin_dajam'      => 5000000,
                    'cashout_keuangan'  => 10000000,
                    'cashout_produksi'  => 40000000,
                    'cashout_subkon'    => 20000000,
                    'cashout_mgm'       => 2000000,
                    'cashout_pajak'     => 5000000,
                ],
            ]);

        $service = $this->makeService($repo);
        $export  = $service->exportExcel(['id_proyek' => 5]);

        $this->assertStringStartsWith('Summary_Cash_In_Out_Kavling_', $export['filename']);
        $this->assertStringEndsWith('.xlsx', $export['filename']);
        $this->assertStringStartsWith('PK', $export['content']);
    }

    private function makeService(
        KavlingCashflowReportRepository $repo,
        ?FileAccessService $fileAccess = null
    ): KavlingCashflowReportService {
        return new KavlingCashflowReportService(
            $repo,
            $this->createMock(ActiveProyekService::class),
            $this->createMock(MenuAccessService::class),
            $fileAccess ?? $this->createMock(FileAccessService::class)
        );
    }
}

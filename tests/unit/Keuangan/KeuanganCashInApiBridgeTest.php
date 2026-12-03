<?php

namespace Tests\Unit\Keuangan;

use App\Controllers\Api\Keuangan\PrintController;
use App\Repositories\BookingPaymentRepository;
use App\Repositories\Keuangan\PenagihanRepository;
use App\Services\FileAccessService;
use App\Services\Keuangan\PembayaranService;
use App\Services\Keuangan\PenagihanService;
use App\Services\Keuangan\PencairanAkadService;
use App\Services\Keuangan\PrintService;
use App\Services\KeuanganService as LegacyKeuanganService;
use App\Services\Notifikasi\NotifikasiService;
use App\Libraries\Mpdf_lib;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Services;

final class KeuanganCashInApiBridgeTest extends CIUnitTestCase
{
    private function makePrintController(
        ?PrintService $printService = null,
        ?PenagihanService $penagihanService = null,
        ?PencairanAkadService $pencairanAkadService = null,
        array $getParams = [],
        array $headers = []
    ): PrintController {
        $request = new IncomingRequest(new App(), new URI('http://localhost/api/keuangan/print'), 'php://input', new UserAgent());
        $request->setGlobal('get', $getParams);
        $request->setGlobal('post', []);
        foreach ($headers as $name => $value) {
            $request->setHeader($name, $value);
        }

        $response = Services::response(null, false);
        $logger = Services::logger();

        $controller = new PrintController(
            $printService ?? $this->createMock(PrintService::class),
            $penagihanService ?? $this->createMock(PenagihanService::class),
            $pencairanAkadService ?? $this->createMock(PencairanAkadService::class)
        );
        $controller->initController($request, $response, $logger);

        return $controller;
    }

    public function testPrintKuitansiReturns422JsonWhenIdMissing(): void
    {
        $controller = $this->makePrintController();
        $response = $controller->kuitansi();

        $this->assertSame(422, $response->getStatusCode());
        $payload = json_decode((string) $response->getBody(), true);
        $this->assertFalse($payload['success']);
        $this->assertArrayHasKey('errors', $payload);
        $this->assertArrayHasKey('id_pembayaran', $payload['errors']);
    }

    public function testPrintKuitansiReturns404JsonWhenPaymentNotFound(): void
    {
        $printService = $this->createMock(PrintService::class);
        $printService->expects($this->once())
            ->method('renderKuitansiBinary')
            ->with(999, null, null)
            ->willThrowException(new \DomainException('Pembayaran tidak ditemukan.'));

        $controller = $this->makePrintController($printService);
        $response = $controller->kuitansi(999);

        $this->assertSame(404, $response->getStatusCode());
        $payload = json_decode((string) $response->getBody(), true);
        $this->assertFalse($payload['success']);
        $this->assertSame('Pembayaran tidak ditemukan.', $payload['messages']);
    }

    public function testPrintKuitansiUmReturns403JsonForSeparateBookingPayment(): void
    {
        $printService = $this->createMock(PrintService::class);
        $printService->expects($this->once())
            ->method('renderKuitansiUmBinary')
            ->with(55, 10, null)
            ->willThrowException(new \DomainException('Pembayaran booking tersendiri tidak dapat dicetak sebagai kuitansi uang muka.'));

        $controller = $this->makePrintController($printService, null, null, ['id_mkdt' => '10']);
        $response = $controller->kuitansiUm(55);

        $this->assertSame(403, $response->getStatusCode());
        $payload = json_decode((string) $response->getBody(), true);
        $this->assertFalse($payload['success']);
        $this->assertStringContainsString('tidak dapat dicetak', $payload['messages']);
    }

    public function testPrintTagihanReturns422JsonWhenParamsMissing(): void
    {
        $controller = $this->makePrintController();
        $response = $controller->tagihan();

        $this->assertSame(422, $response->getStatusCode());
        $payload = json_decode((string) $response->getBody(), true);
        $this->assertFalse($payload['success']);
        $this->assertArrayHasKey('id', $payload['errors']);
    }

    public function testPrintPenagihanReturns422JsonWhenNoInvMissing(): void
    {
        $controller = $this->makePrintController();
        $response = $controller->penagihan();

        $this->assertSame(422, $response->getStatusCode());
        $payload = json_decode((string) $response->getBody(), true);
        $this->assertFalse($payload['success']);
        $this->assertArrayHasKey('no_inv', $payload['errors']);
    }

    public function testPrintPenagihanHandlesSlashSegmentsAndReturns404WhenNotFound(): void
    {
        $penagihanService = $this->createMock(PenagihanService::class);
        $penagihanService->expects($this->once())
            ->method('renderPenagihanBinary')
            ->with('INV/2026/11/0001')
            ->willReturn(null);

        $controller = $this->makePrintController(null, $penagihanService);
        $response = $controller->penagihan('INV', '2026', '11', '0001');

        $this->assertSame(404, $response->getStatusCode());
        $payload = json_decode((string) $response->getBody(), true);
        $this->assertFalse($payload['success']);
        $this->assertSame('Surat penagihan tidak ditemukan.', $payload['messages']);
    }

    public function testPrintPenagihanHandlesUrlEncodedNoInvAndReturnsPdfResponse(): void
    {
        $penagihanService = $this->createMock(PenagihanService::class);
        $penagihanService->expects($this->once())
            ->method('renderPenagihanBinary')
            ->with('INV/2026/11/0002')
            ->willReturn([
                'binary'   => '%PDF-1.4 MOCK-BINARY',
                'filename' => 'Tagihan_INV_2026_11_0002.pdf',
            ]);

        $controller = $this->makePrintController(null, $penagihanService);
        $response = $controller->penagihan('INV%2F2026%2F11%2F0002');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/pdf', $response->getHeaderLine('Content-Type'));
        $this->assertSame('inline; filename="Tagihan_INV_2026_11_0002.pdf"', $response->getHeaderLine('Content-Disposition'));
        $this->assertSame('%PDF-1.4 MOCK-BINARY', (string) $response->getBody());
    }

    public function testExportTemplateHasilAkadReturnsCsvWithTemplateColumns(): void
    {
        $pencairanAkadService = $this->createMock(PencairanAkadService::class);
        $pencairanAkadService->expects($this->once())
            ->method('exportTemplate')
            ->with(['id_kavling' => null, 'id_proyek' => 3])
            ->willReturn([
                [
                    'id_item'            => 101,
                    'id_kavling'         => 202,
                    'proyek'             => 'Blok A',
                    'no_kavling'         => 'A-01',
                    'nama_konsumen'      => 'Budi Santoso',
                    'acc_kpr'            => 150000000,
                    'total_retensi'      => 15000000,
                    'rencana_hasil_akad' => 135000000,
                    'jenis'              => 'retensi',
                    'nama_item'          => 'Retensi Listrik',
                    'nominal'            => 15000000,
                    'no_pengajuan'       => '',
                    'tanggal_pengajuan'  => '',
                    'tanggal_cair'       => '',
                    'nominal_cair'       => '',
                    'keterangan'         => '',
                ],
            ]);

        $controller = $this->makePrintController(null, null, $pencairanAkadService, [], ['X-Project-Id' => '3']);
        $response = $controller->exportTemplateHasilAkad();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text/csv; charset=utf-8', $response->getHeaderLine('Content-Type'));
        $this->assertSame('attachment; filename="template_pencairan_akad.csv"', $response->getHeaderLine('Content-Disposition'));

        $body = trim((string) $response->getBody());
        $lines = preg_split('/\r\n|\r|\n/', $body);
        $this->assertCount(2, $lines);

        $headerCols = str_getcsv($lines[0]);
        $this->assertSame(PencairanAkadService::templateColumns(), $headerCols);

        $rowCols = str_getcsv($lines[1]);
        $this->assertSame('101', $rowCols[0]);
        $this->assertSame('Budi Santoso', $rowCols[4]);
    }

    public function testPenagihanServiceSaveSudahDibayarRejectsInvalidArrayWith422AndErrors(): void
    {
        $service = new PenagihanService(
            $this->createMock(PenagihanRepository::class),
            $this->createMock(BookingPaymentRepository::class),
            $this->createMock(LegacyKeuanganService::class),
            $this->createMock(FileAccessService::class),
            $this->createMock(Mpdf_lib::class),
            $this->createMock(NotifikasiService::class)
        );

        $result = $service->saveSudahDibayar(['id_keuangan' => 0]);

        $this->assertFalse($result['success']);
        $this->assertSame(422, $result['_http_status']);
        $this->assertArrayHasKey('errors', $result);
        $this->assertArrayHasKey('id_keuangan', $result['errors']);
    }

    public function testPenagihanServiceSaveSudahDibayarAcceptsValidJsonArray(): void
    {
        $legacyKeuangan = $this->createMock(LegacyKeuanganService::class);
        $legacyKeuangan->expects($this->once())
            ->method('updateSudahDibayar')
            ->with($this->callback(static function ($wrappedRequest): bool {
                return is_object($wrappedRequest)
                    && method_exists($wrappedRequest, 'getPost')
                    && method_exists($wrappedRequest, 'getVar')
                    && $wrappedRequest->getPost('id_keuangan') === 77
                    && $wrappedRequest->getVar('sudah_dibayar') === 1;
            }))
            ->willReturn([
                'success'  => true,
                'messages' => 'Berhasil update',
            ]);

        $service = new PenagihanService(
            $this->createMock(PenagihanRepository::class),
            $this->createMock(BookingPaymentRepository::class),
            $legacyKeuangan,
            $this->createMock(FileAccessService::class),
            $this->createMock(Mpdf_lib::class),
            $this->createMock(NotifikasiService::class)
        );

        $result = $service->saveSudahDibayar([
            'id_keuangan'   => 77,
            'sudah_dibayar' => 1,
        ]);

        $this->assertTrue($result['success']);
        $this->assertSame('Berhasil update', $result['messages']);
    }

    public function testPembayaranServiceRbacGuardBlocksUnauthorizedMutationsAndProvidesHelpers(): void
    {
        $guardedService = new class () extends PembayaranService {
            public function __construct()
            {
                // Skip DB/repository wiring for pure RBAC guard & helper verification.
            }

            protected function checkMutationAuthorization(?int $idMkdt = null, ?int $idPembayaran = null): ?string
            {
                return 'Anda tidak memiliki izin untuk aksi pembayaran ini.';
            }

            public function parseNumericHelper($value): float
            {
                return $this->num($value);
            }
        };

        $simpanResult = $guardedService->simpan(['id_mkdt' => 12]);
        $this->assertFalse($simpanResult['status']);
        $this->assertSame(403, $simpanResult['http_status']);
        $this->assertSame('Anda tidak memiliki izin untuk aksi pembayaran ini.', $simpanResult['message']);

        $removeResult = $guardedService->removeLP(['id_pembayaran' => 34]);
        $this->assertFalse($removeResult['success']);
        $this->assertSame(403, $removeResult['http_status']);
        $this->assertSame('Anda tidak memiliki izin untuk aksi pembayaran ini.', $removeResult['messages']);

        $this->assertNull($guardedService->findProjectIdByMkdt(0));
        $this->assertNull($guardedService->findProjectIdByPembayaran(0));
        $this->assertSame(1500000.0, $guardedService->parseNumericHelper('1,500,000'));
        $this->assertSame(0.0, $guardedService->parseNumericHelper(''));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionCode(403);
        $guardedService->recalculateSummary(12);
    }
}

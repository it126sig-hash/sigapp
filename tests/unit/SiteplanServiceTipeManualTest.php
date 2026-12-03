<?php

use App\Enums\NotificationEvent;
use App\Repositories\KeuanganRepository;
use App\Repositories\Siteplan\OthersRepository;
use App\Repositories\Siteplan\SiteplanRepository;
use App\Repositories\Transaksi\KavlingRepository;
use App\Services\AuditTrail\HistoryService;
use App\Services\FileAccessService;
use App\Services\MkdtHistoryService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\SiteplanMenuService;
use App\Services\Siteplan\SiteplanService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class SiteplanServiceTipeManualTest extends CIUnitTestCase
{
    private function createService(
        SiteplanRepository $siteplanRepo,
        ?HistoryService $historyService = null,
        ?NotifikasiService $notifikasiService = null
    ): SiteplanService {
        return new SiteplanService(
            $siteplanRepo,
            $this->createMock(OthersRepository::class),
            $this->createMock(KavlingRepository::class),
            $this->createMock(KeuanganRepository::class),
            $this->createMock(ActiveProyekService::class),
            $this->createMock(FileAccessService::class),
            $this->createMock(MkdtHistoryService::class),
            $historyService ?? $this->createMock(HistoryService::class),
            $notifikasiService ?? $this->createMock(NotifikasiService::class),
            Database::connect(),
            \Config\Services::validation(null, false),
            $this->createMock(SiteplanMenuService::class)
        );
    }

    public function testAddKavlingWithEmptyIdTipeAndTipeManualPersistsTipeManualAndInformativeNotif(): void
    {
        $siteplanRepo = $this->createMock(SiteplanRepository::class);
        $siteplanRepo->expects($this->once())
            ->method('findDuplicateKavlingByJalan')
            ->with('A1', 5)
            ->willReturn(null);

        $capturedFields = null;
        $siteplanRepo->expects($this->once())
            ->method('insertKavling')
            ->willReturnCallback(static function (array $fields) use (&$capturedFields): int {
                $capturedFields = $fields;
                return 101;
            });

        $notifikasiService = $this->createMock(NotifikasiService::class);
        $capturedNotif     = null;
        $notifikasiService->expects($this->once())
            ->method('tambah_notif')
            ->willReturnCallback(static function (
                string $role,
                string $notif,
                int $userId,
                $refId,
                $extra,
                $event
            ) use (&$capturedNotif): void {
                $capturedNotif = [
                    'notif' => $notif,
                    'event' => $event,
                ];
            });

        $service = $this->createService($siteplanRepo, null, $notifikasiService);

        $result = $service->addKavlingOrOthers([
            'id_jenis'     => 'kavling',
            'id_jalan'     => '5',
            'nama_jalan'   => 'Jl. Anggrek',
            'id_tipe'      => '',
            'tipe_manual'  => '  Rencana Tipe 45/90  ',
            'no_kavling'   => 'A1',
            'points'       => '0,0;10,0;10,10',
            'f_luas'       => '90',
            'status_tanah' => 'Matang',
            'rotation'     => '',
            'tp-kavling'   => '',
        ], 7);

        $this->assertTrue($result['success']);
        $this->assertSame(101, $result['id']);
        $this->assertIsArray($capturedFields);
        $this->assertNull($capturedFields['id_tipe']);
        $this->assertSame('Rencana Tipe 45/90', $capturedFields['tipe_manual']);
        $this->assertNotNull($capturedNotif);
        $this->assertSame(NotificationEvent::KAVLING_ADDED, $capturedNotif['event']);
        $this->assertStringContainsString('No. A1', $capturedNotif['notif']);
        $this->assertStringContainsString('Belum ditetapkan (Rencana: Rencana Tipe 45/90)', $capturedNotif['notif']);
    }

    public function testAddKavlingWithMasterIdTipeForcesTipeManualNull(): void
    {
        $siteplanRepo = $this->createMock(SiteplanRepository::class);
        $siteplanRepo->expects($this->once())
            ->method('findDuplicateKavlingByJalan')
            ->with('B2', 8)
            ->willReturn(null);

        $capturedFields = null;
        $siteplanRepo->expects($this->once())
            ->method('insertKavling')
            ->willReturnCallback(static function (array $fields) use (&$capturedFields): int {
                $capturedFields = $fields;
                return 202;
            });

        $notifikasiService = $this->createMock(NotifikasiService::class);
        $capturedNotif     = null;
        $notifikasiService->expects($this->once())
            ->method('tambah_notif')
            ->willReturnCallback(static function ($role, $notif) use (&$capturedNotif): void {
                $capturedNotif = $notif;
            });

        $service = $this->createService($siteplanRepo, null, $notifikasiService);

        $result = $service->addKavlingOrOthers([
            'id_jenis'     => 'kavling',
            'id_jalan'     => '8',
            'nama_jalan'   => 'Jl. Melati',
            'id_tipe'      => '12',
            'tipe_manual'  => 'Harus terhapus',
            'no_kavling'   => 'B2',
            'points'       => '0,0;10,0;10,10',
            'tp-kavling'   => 'T36 / 36/72',
        ], 7);

        $this->assertTrue($result['success']);
        $this->assertIsArray($capturedFields);
        $this->assertSame(12, $capturedFields['id_tipe']);
        $this->assertNull($capturedFields['tipe_manual']);
        $this->assertStringContainsString('No. B2', (string) $capturedNotif);
        $this->assertStringContainsString('dengan tipe rumah T36 / 36/72', (string) $capturedNotif);
    }

    public function testAddKavlingWithEmptyIdTipeAndWhitespaceTipeManualPersistsBothNull(): void
    {
        $siteplanRepo = $this->createMock(SiteplanRepository::class);
        $siteplanRepo->expects($this->once())
            ->method('findDuplicateKavlingByJalan')
            ->with('C3', 9)
            ->willReturn(null);

        $capturedFields = null;
        $siteplanRepo->expects($this->once())
            ->method('insertKavling')
            ->willReturnCallback(static function (array $fields) use (&$capturedFields): int {
                $capturedFields = $fields;
                return 303;
            });

        $notifikasiService = $this->createMock(NotifikasiService::class);
        $capturedNotif     = null;
        $notifikasiService->expects($this->once())
            ->method('tambah_notif')
            ->willReturnCallback(static function ($role, $notif) use (&$capturedNotif): void {
                $capturedNotif = $notif;
            });

        $service = $this->createService($siteplanRepo, null, $notifikasiService);

        $result = $service->addKavlingOrOthers([
            'id_jenis'    => 'kavling',
            'id_jalan'    => '9',
            'nama_jalan'  => 'Jl. Kenanga',
            'id_tipe'     => '',
            'tipe_manual' => '   ',
            'no_kavling'  => 'C3',
            'points'      => '0,0;10,0;10,10',
        ], 7);

        $this->assertTrue($result['success']);
        $this->assertIsArray($capturedFields);
        $this->assertNull($capturedFields['id_tipe']);
        $this->assertNull($capturedFields['tipe_manual']);
        $this->assertStringContainsString('dengan tipe rumah Belum ditetapkan ', (string) $capturedNotif);
    }

    public function testEditKavlingBatchNormalizesTipeAndRejectsTipeManualOver255Chars(): void
    {
        $siteplanRepo = $this->createMock(SiteplanRepository::class);
        $siteplanRepo->expects($this->exactly(2))
            ->method('findKavlingsByIdsRaw')
            ->with(['1', '2'])
            ->willReturn([
                ['id_kavling' => '1', 'no_kavling' => 'A1', 'id_tipe' => null, 'tipe_manual' => 'Lama'],
                ['id_kavling' => '2', 'no_kavling' => 'A2', 'id_tipe' => null, 'tipe_manual' => 'Lama'],
            ]);

        $siteplanRepo->method('findDuplicateKavlingByJalan')->willReturn(null);

        $updatedCalls = [];
        $siteplanRepo->expects($this->exactly(2))
            ->method('updateKavling')
            ->willReturnCallback(static function (int $id, array $fields) use (&$updatedCalls): bool {
                $updatedCalls[$id] = $fields;
                return true;
            });

        $service = $this->createService($siteplanRepo);

        // Batch edit with id_tipe='' and valid tipe_manual
        $successResult = $service->editKavling([
            'id_kavling'   => '1;2;',
            'no_kavling'   => 'A1;A2;',
            'points'       => '0,0 1,1;2,2 3,3;',
            'id_jalan'     => '5',
            'id_tipe'      => '',
            'tipe_manual'  => 'Rencana Batch 54/105',
            'f_luas'       => '105',
            'status_tanah' => 'Matang',
            'rotation'     => '',
        ], 7);

        $this->assertTrue($successResult['success']);
        $this->assertCount(2, $updatedCalls);
        $this->assertNull($updatedCalls[1]['id_tipe']);
        $this->assertSame('Rencana Batch 54/105', $updatedCalls[1]['tipe_manual']);
        $this->assertNull($updatedCalls[2]['id_tipe']);
        $this->assertSame('Rencana Batch 54/105', $updatedCalls[2]['tipe_manual']);

        // Validation rejects tipe_manual > 255 characters
        $tooLong = str_repeat('X', 256);
        $failResult = $service->editKavling([
            'id_kavling'  => '1;2;',
            'no_kavling'  => 'A1;A2;',
            'points'      => '0,0 1,1;2,2 3,3;',
            'id_jalan'    => '5',
            'id_tipe'     => '',
            'tipe_manual' => $tooLong,
        ], 7);

        $this->assertFalse($failResult['success']);
        $this->assertStringContainsString('Rencana Tipe', (string) $failResult['messages']);
    }
}

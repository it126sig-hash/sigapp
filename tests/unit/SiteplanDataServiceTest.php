<?php

use App\Exceptions\ServiceException;
use App\Repositories\KeuanganRepository;
use App\Repositories\Siteplan\OthersRepository;
use App\Repositories\Siteplan\SiteplanRepository;
use App\Repositories\Siteplan\TargetSiteplanRepository;
use App\Repositories\Transaksi\KavlingRepository;
use App\Services\AuditTrail\HistoryService as AuditTrailHistoryService;
use App\Services\FileAccessService;
use App\Services\HistoryService;
use App\Services\MkdtHistoryService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\SiteplanMenuService;
use App\Services\Siteplan\SiteplanService;
use App\Services\Siteplan\SiteplanVisualStatusService;
use App\Services\Siteplan\TargetSiteplanService;
use App\Services\SiteplanDataService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class SiteplanDataServiceTest extends CIUnitTestCase
{
    public function testNormalizeIdListAcceptsLegacyScalarAndMultiClusterArray(): void
    {
        $this->assertSame([7], SiteplanDataService::normalizeIdList('7'));
        $this->assertSame([2, 7], SiteplanDataService::normalizeIdList(['2', 2, '0', '-1', 'abc', 7]));
        $this->assertSame([], SiteplanDataService::normalizeIdList(null));
    }

    /**
     * @dataProvider roleTargetProvider
     */
    public function testGetKavlingsAlwaysIncludesTargetKavlingAndTargetYears(int $idRole, ?string $rawYear, ?int $expectedYear): void
    {
        $kavlingRows = [
            (object) ['id_kavling' => 10, 'no_kavling' => 'A1'],
        ];
        $expectedTargetMap = [
            10 => [
                'id_target' => '5',
                'tahun_target' => '2026',
                'deskripsi' => 'Target 2026',
                'id_tipe' => 3,
                'tipe_manual' => null,
                'tipe_label' => 'T36 / 36/72',
                'target_is_subsidi' => 1,
            ],
        ];
        $expectedYears = [2027, 2026];

        $kavlingRepo = $this->createMock(KavlingRepository::class);
        $kavlingRepo->expects($this->once())
            ->method('getAll')
            ->with(12, null, null, $idRole, $this->isType('array'))
            ->willReturn($kavlingRows);

        $othersRepo = $this->createMock(OthersRepository::class);

        $visualService = $this->createMock(SiteplanVisualStatusService::class);
        if ($idRole === 0) {
            $visualService->expects($this->once())
                ->method('appendVisualRows')
                ->with($kavlingRows)
                ->willReturn($kavlingRows);
        } else {
            $visualService->expects($this->never())->method('appendVisualRows');
        }

        $targetService = $this->createMock(TargetSiteplanService::class);
        $targetService->expects($this->once())
            ->method('getKavlingTargetMap')
            ->with(12, $expectedYear)
            ->willReturn($expectedTargetMap);
        $targetService->expects($this->once())
            ->method('getAvailableYears')
            ->with(12)
            ->willReturn($expectedYears);

        $fileAccessService = $this->createMock(FileAccessService::class);

        $service = new SiteplanDataService(
            $kavlingRepo,
            $othersRepo,
            $visualService,
            $targetService,
            $fileAccessService
        );

        $params = [
            'id_proyek' => 12,
            'id_role' => $idRole,
        ];
        if ($rawYear !== null) {
            $params['tahun_target'] = $rawYear;
        }

        $result = $service->getKavlings($params);

        $this->assertSame($kavlingRows, $result['data']);
        $this->assertSame($expectedTargetMap, $result['target_kavling']);
        $this->assertSame($expectedYears, $result['target_years']);
    }

    public static function roleTargetProvider(): array
    {
        return [
            'composite role without year' => [0, null, null],
            'mkdt role with year' => [4, '2026', 2026],
            'legal role with invalid year' => [5, '0', null],
            'legacy target role' => [11, '2027', 2027],
        ];
    }

    public function testTargetRepositoryReturnsAvailableYearsAndTargetKavlingMapWithTipe(): void
    {
        $db = Database::connect();
        $db->query('DROP TABLE IF EXISTS db_target_siteplan_kavling');
        $db->query('DROP TABLE IF EXISTS db_target_siteplan');
        $db->query('DROP TABLE IF EXISTS db_tipe');

        $db->query('CREATE TABLE db_target_siteplan (
            id_target INTEGER PRIMARY KEY,
            id_proyek INTEGER,
            tahun_target INTEGER,
            deskripsi TEXT,
            status INTEGER,
            deleted_at TEXT NULL
        )');
        $db->query('CREATE TABLE db_target_siteplan_kavling (
            id_target_kavling INTEGER PRIMARY KEY,
            id_target INTEGER,
            id_kavling INTEGER,
            id_tipe INTEGER NULL,
            tipe_manual TEXT NULL
        )');
        $db->query('CREATE TABLE db_tipe (
            id_tipe INTEGER PRIMARY KEY,
            no_tipe_rumah TEXT NULL,
            tipe_rumah TEXT NULL,
            is_subsidi INTEGER NULL
        )');

        $db->table('tipe')->insertBatch([
            ['id_tipe' => 10, 'no_tipe_rumah' => 'T36', 'tipe_rumah' => '36/72', 'is_subsidi' => 1],
            ['id_tipe' => 11, 'no_tipe_rumah' => null, 'tipe_rumah' => '45/90', 'is_subsidi' => 0],
        ]);
        $db->table('target_siteplan')->insertBatch([
            ['id_target' => 1, 'id_proyek' => 9, 'tahun_target' => 2025, 'deskripsi' => 'Target 2025', 'status' => 1, 'deleted_at' => null],
            ['id_target' => 2, 'id_proyek' => 9, 'tahun_target' => 2027, 'deskripsi' => 'Target 2027', 'status' => 1, 'deleted_at' => null],
            ['id_target' => 3, 'id_proyek' => 9, 'tahun_target' => 2027, 'deskripsi' => 'Batch 2 2027', 'status' => 1, 'deleted_at' => null],
            ['id_target' => 4, 'id_proyek' => 9, 'tahun_target' => 2024, 'deskripsi' => 'Nonaktif', 'status' => 0, 'deleted_at' => null],
            ['id_target' => 5, 'id_proyek' => 9, 'tahun_target' => 2023, 'deskripsi' => 'Deleted', 'status' => 1, 'deleted_at' => '2026-01-01 00:00:00'],
            ['id_target' => 6, 'id_proyek' => 8, 'tahun_target' => 2028, 'deskripsi' => 'Proyek lain', 'status' => 1, 'deleted_at' => null],
        ]);
        $db->table('target_siteplan_kavling')->insertBatch([
            ['id_target_kavling' => 1, 'id_target' => 1, 'id_kavling' => 101, 'id_tipe' => 10, 'tipe_manual' => null],
            ['id_target_kavling' => 2, 'id_target' => 2, 'id_kavling' => 102, 'id_tipe' => null, 'tipe_manual' => 'Custom Corner 50/100'],
            ['id_target_kavling' => 3, 'id_target' => 3, 'id_kavling' => 103, 'id_tipe' => 11, 'tipe_manual' => null],
        ]);

        $historyService = $this->createMock(HistoryService::class);
        $repo = new TargetSiteplanRepository($db, $historyService);

        $this->assertSame([], $repo->getAvailableYears(0));
        $this->assertSame([2027, 2025], $repo->getAvailableYears(9));

        $allMap = $repo->getKavlingTargetMap(9);
        $this->assertArrayHasKey(101, $allMap);
        $this->assertArrayHasKey(102, $allMap);
        $this->assertArrayHasKey(103, $allMap);
        $this->assertSame('1', $allMap[101]['id_target']);
        $this->assertSame('2025', $allMap[101]['tahun_target']);
        $this->assertSame('Target 2025', $allMap[101]['deskripsi']);
        $this->assertSame(10, $allMap[101]['id_tipe']);
        $this->assertNull($allMap[101]['tipe_manual']);
        $this->assertSame('T36 / 36/72', $allMap[101]['tipe_label']);
        $this->assertSame(1, $allMap[101]['target_is_subsidi']);

        $this->assertNull($allMap[102]['id_tipe']);
        $this->assertSame('Custom Corner 50/100', $allMap[102]['tipe_manual']);
        $this->assertSame('Custom Corner 50/100', $allMap[102]['tipe_label']);
        $this->assertNull($allMap[102]['target_is_subsidi']);

        $this->assertSame('45/90', $allMap[103]['tipe_label']);
        $this->assertSame(0, $allMap[103]['target_is_subsidi']);

        $filtered2027 = $repo->getKavlingTargetMap(9, 2027);
        $this->assertArrayNotHasKey(101, $filtered2027);
        $this->assertArrayHasKey(102, $filtered2027);
        $this->assertArrayHasKey(103, $filtered2027);
    }

    public function testGetOthersAttachesSegmentsForListAndSingleDetail(): void
    {
        $jalanRow = (object) ['id' => 11, 'tipe' => 'jalan', 'nama' => 'Jl. Utama'];
        $fasumRow = (object) ['id' => 12, 'tipe' => 'fasum', 'nama' => 'Taman'];
        $seg1 = (object) ['id' => 101, 'id_others' => 11, 'nama_segmen' => 'Segmen A', 'titik_awal' => 0, 'titik_akhir' => 40, 'progres' => 100];
        $seg2 = (object) ['id' => 102, 'id_others' => 11, 'nama_segmen' => 'Segmen B', 'titik_awal' => 40, 'titik_akhir' => 80, 'progres' => 50];

        $othersRepo = $this->createMock(OthersRepository::class);
        $othersRepo->expects($this->exactly(2))
            ->method('getAll')
            ->willReturnOnConsecutiveCalls([$jalanRow, $fasumRow], [(object) ['id' => 11, 'tipe' => 'jalan', 'nama' => 'Jl. Utama']]);
        $othersRepo->expects($this->exactly(2))
            ->method('getSegmentsByOthersIds')
            ->willReturnMap([
                [[11, 12], [11 => [$seg1, $seg2]]],
                [[11], [11 => [$seg1, $seg2]]],
            ]);
        $othersRepo->expects($this->once())
            ->method('hasProgressHistory')
            ->willReturn(false);

        $service = new SiteplanDataService(
            $this->createMock(KavlingRepository::class),
            $othersRepo,
            $this->createMock(SiteplanVisualStatusService::class),
            $this->createMock(TargetSiteplanService::class),
            $this->createMock(FileAccessService::class)
        );

        $listResult = $service->getOthers(['id_proyek' => 5]);
        $this->assertCount(2, $listResult['data']);
        $this->assertSame([$seg1, $seg2], $listResult['data'][0]->segments);
        $this->assertSame([], $listResult['data'][1]->segments);

        $detailResult = $service->getOthers(['id_kavling' => 11]);
        $this->assertCount(1, $detailResult['data']);
        $this->assertSame([$seg1, $seg2], $detailResult['data'][0]->segments);
    }

    public function testOthersRepositoryGetSegmentsByOthersIdsRespectsGuardOrderAndSoftDeletes(): void
    {
        $db = Database::connect();
        $db->query('DROP TABLE IF EXISTS db_produksi_jalan_segmen');

        $repo = new OthersRepository($db);
        $this->assertSame([], $repo->getSegmentsByOthersIds([]));
        $this->assertSame([], $repo->getSegmentsByOthersIds([11]));

        $db->query('CREATE TABLE db_produksi_jalan_segmen (
            id INTEGER PRIMARY KEY,
            id_others INTEGER NOT NULL,
            nama_segmen TEXT NOT NULL,
            titik_awal INTEGER NOT NULL,
            titik_akhir INTEGER NOT NULL,
            progres INTEGER DEFAULT 0,
            jenis_pekerjaan TEXT DEFAULT "Basecourse",
            produksi_luas TEXT NULL,
            keterangan TEXT NULL,
            add_by INTEGER NULL,
            created_at TEXT NULL,
            edit_by INTEGER NULL,
            updated_at TEXT NULL,
            deleted_at TEXT NULL
        )');
        $db->resetDataCache();

        $db->table('produksi_jalan_segmen')->insertBatch([
            ['id' => 1, 'id_others' => 11, 'nama_segmen' => 'Akhir', 'titik_awal' => 40, 'titik_akhir' => 90, 'progres' => 50, 'deleted_at' => null],
            ['id' => 2, 'id_others' => 11, 'nama_segmen' => 'Awal', 'titik_awal' => 0, 'titik_akhir' => 40, 'progres' => 100, 'deleted_at' => null],
            ['id' => 3, 'id_others' => 11, 'nama_segmen' => 'Deleted', 'titik_awal' => 90, 'titik_akhir' => 100, 'progres' => 20, 'deleted_at' => '2026-12-01 00:00:00'],
            ['id' => 4, 'id_others' => 12, 'nama_segmen' => 'Jalan B', 'titik_awal' => 10, 'titik_akhir' => 30, 'progres' => 75, 'deleted_at' => null],
        ]);

        $map = $repo->getSegmentsByOthersIds([11, 12, 99]);
        $this->assertArrayHasKey(11, $map);
        $this->assertArrayHasKey(12, $map);
        $this->assertArrayNotHasKey(99, $map);
        $this->assertCount(2, $map[11]);
        $this->assertSame('Awal', $map[11][0]->nama_segmen);
        $this->assertSame('Akhir', $map[11][1]->nama_segmen);
        $this->assertCount(1, $map[12]);
        $this->assertSame('Jalan B', $map[12][0]->nama_segmen);
    }

    public function testSiteplanServiceNormalizesAndPersistsArahPointsOnInsertAndEditOthers(): void
    {
        $othersRepo = $this->createMock(OthersRepository::class);
        $insertedFields = null;
        $othersRepo->expects($this->once())
            ->method('insertOthers')
            ->willReturnCallback(static function (array $fields) use (&$insertedFields): int {
                $insertedFields = $fields;
                return 55;
            });

        $updatedPayloads = [];
        $othersRepo->method('findById')
            ->willReturn(['id' => 55, 'tipe' => 'jalan', 'arah_points' => '10,20,30,40']);
        $othersRepo->expects($this->exactly(2))
            ->method('updateOthers')
            ->willReturnCallback(static function (int $id, array $fields) use (&$updatedPayloads): bool {
                $updatedPayloads[] = $fields;
                return true;
            });

        $service = new SiteplanService(
            $this->createMock(SiteplanRepository::class),
            $othersRepo,
            $this->createMock(KavlingRepository::class),
            $this->createMock(KeuanganRepository::class),
            $this->createMock(ActiveProyekService::class),
            $this->createMock(FileAccessService::class),
            $this->createMock(MkdtHistoryService::class),
            $this->createMock(AuditTrailHistoryService::class),
            $this->createMock(NotifikasiService::class),
            Database::connect(),
            \Config\Services::validation(null, false),
            $this->createMock(SiteplanMenuService::class)
        );

        $insertRes = $service->addKavlingOrOthers([
            'id_jenis' => 'jalan',
            'id_jalan' => '3',
            'f_nama' => 'Jl. Mawar',
            'points' => '0,0,100,0,100,20,0,20;',
            'arah_points' => ' 10.5 , 20 ; 30 , 40.5 ; ',
        ], 9);
        $this->assertTrue($insertRes['success']);
        $this->assertSame('10.5,20,30,40.5', $insertedFields['arah_points']);

        // Flow pindah_kavling (tidak mengirim arah_points) tidak boleh menimpa arah_points lama
        $moveRes = $service->editOthers([
            'id_kavling' => 55,
            'id_jenis' => 'jalan',
            'id_jalan' => '3',
            'f_nama' => 'Jl. Mawar',
            'points' => '10,10,110,10,110,30,10,30;',
        ], 9);
        $this->assertTrue($moveRes['success']);
        $this->assertArrayNotHasKey('arah_points', $updatedPayloads[0]);

        // Mengirim arah_points kosong '' mengosongkan arah_points menjadi null
        $clearRes = $service->editOthers([
            'id_kavling' => 55,
            'id_jenis' => 'jalan',
            'id_jalan' => '3',
            'f_nama' => 'Jl. Mawar',
            'arah_points' => '  ; ',
        ], 9);
        $this->assertTrue($clearRes['success']);
        $this->assertArrayHasKey('arah_points', $updatedPayloads[1]);
        $this->assertNull($updatedPayloads[1]['arah_points']);

        // Format arah_points tidak valid melempar ServiceException 422
        $this->expectException(ServiceException::class);
        $this->expectExceptionCode(422);
        $service->editOthers([
            'id_kavling' => 55,
            'id_jenis' => 'jalan',
            'id_jalan' => '3',
            'arah_points' => '10,20,30',
        ], 9);
    }
}

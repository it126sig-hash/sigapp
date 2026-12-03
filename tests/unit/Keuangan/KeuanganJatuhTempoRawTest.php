<?php

namespace Tests\Unit\Keuangan;

use App\Controllers\Api\Keuangan\TagihanController;
use App\Repositories\Keuangan\KeuanganRepository;
use App\Services\Keuangan\KeuanganService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\ResultInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Services;

final class KeuanganJatuhTempoRawTest extends CIUnitTestCase
{
    private function makeController(
        KeuanganService $keuanganService,
        ?ActiveProyekService $activeProyekService = null,
        string $uri = 'http://localhost/api/tagihan/jatuh-tempo?format=raw',
        array $getParams = [],
        array $postParams = [],
        string $method = 'GET'
    ): TagihanController {
        $request = new IncomingRequest(new App(), new URI($uri), 'php://input', new UserAgent());
        $request->setMethod($method);
        $request->setGlobal('get', $getParams);
        $request->setGlobal('post', $postParams);
        $request->setGlobal('request', array_merge($getParams, $postParams));

        $response = Services::response(null, false);
        $logger = Services::logger();

        $controller = new TagihanController(
            $keuanganService,
            $activeProyekService ?? $this->createMock(ActiveProyekService::class)
        );
        $controller->initController($request, $response, $logger);

        return $controller;
    }

    private function sampleRows(): array
    {
        return [
            (object) [
                'id_keuangan' => 11,
                'id_mkdt' => 202,
                'id_kavling' => 52,
                'nama_konsumen' => 'Siti Aminah',
                'hp_konsumen' => '081200002222',
                'nama_proyek' => 'Grand Harmoni',
                'nama_cluster' => 'Cluster B',
                'nama_jalan' => 'Jl. Kenanga',
                'no_kavling' => 'B-02',
                'tipe_rumah' => '45/90',
                'status_mkdt' => 'Booking',
                'is_lunas' => 0,
                'berita_acara' => 'Uang Muka 2',
                'nominal' => '7500000',
                'jatuh_tempo_tgl' => '2026-12-06',
                'keterangan' => 'Cicilan kedua',
            ],
            (object) [
                'id_keuangan' => 10,
                'id_mkdt' => 101,
                'id_kavling' => 41,
                'nama_konsumen' => 'Budi Santoso',
                'hp_konsumen' => '081200001111',
                'nama_proyek' => 'Grand Harmoni',
                'nama_cluster' => 'Cluster A',
                'nama_jalan' => 'Jl. Melati',
                'no_kavling' => 'A-01',
                'tipe_rumah' => '36/72',
                'status_mkdt' => 'PPJB',
                'is_lunas' => 0,
                'berita_acara' => 'Uang Muka 1',
                'nominal' => '5000000',
                'jatuh_tempo_tgl' => '2026-12-01',
                'keterangan' => 'Jatuh tempo terlewat',
            ],
            (object) [
                'id_keuangan' => 12,
                'id_mkdt' => 101,
                'id_kavling' => 41,
                'nama_konsumen' => 'Budi Santoso',
                'hp_konsumen' => '081200001111',
                'nama_proyek' => 'Grand Harmoni',
                'nama_cluster' => 'Cluster A',
                'nama_jalan' => 'Jl. Melati',
                'no_kavling' => 'A-01',
                'tipe_rumah' => '36/72',
                'status_mkdt' => 'PPJB',
                'is_lunas' => 0,
                'berita_acara' => 'Biaya Proses',
                'nominal' => '2500000',
                'jatuh_tempo_tgl' => '2026-12-05',
                'keterangan' => 'Mendekati tempo',
            ],
            (object) [
                'id_keuangan' => 13,
                'id_mkdt' => 303,
                'id_kavling' => 63,
                'nama_konsumen' => 'Andi Wijaya',
                'hp_konsumen' => '081200003333',
                'nama_proyek' => 'Grand Harmoni',
                'nama_cluster' => 'Cluster C',
                'nama_jalan' => 'Jl. Anggrek',
                'no_kavling' => 'C-03',
                'tipe_rumah' => '',
                'status_mkdt' => 'Booking',
                'is_lunas' => 0,
                'berita_acara' => 'Booking Fee',
                'nominal' => '3000000',
                'jatuh_tempo_tgl' => '2026-11-28',
                'keterangan' => 'Segera lunasi',
            ],
        ];
    }

    public function testGetAllJatuhTempoRawGroupsSortsAndCalculatesMeta(): void
    {
        $repo = $this->createMock(KeuanganRepository::class);
        $repo->expects($this->once())
            ->method('getAllJatuhTempoRaw')
            ->with(3, '2026-12-10')
            ->willReturn($this->sampleRows());

        $service = new KeuanganService(null, $repo);
        $result = $service->getAllJatuhTempoRaw(3, ['page' => 1, 'per_page' => 2], '2026-12-03');

        $this->assertSame([
            'page' => 1,
            'per_page' => 2,
            'total' => 3,
            'total_pages' => 2,
            'total_tagihan' => 4,
            'total_overdue_units' => 2,
            'total_nominal' => 18000000.0,
        ], $result['meta']);

        $this->assertCount(2, $result['items']);

        // Sorted earliest_jatuh_tempo ASC: 303 (2026-11-28), then 101 (2026-12-01)
        $this->assertSame(303, $result['items'][0]['id_mkdt']);
        $this->assertSame('-', $result['items'][0]['tipe_rumah']);
        $this->assertSame(1, $result['items'][0]['overdue_count']);

        $unit101 = $result['items'][1];
        $this->assertSame(101, $unit101['id_mkdt']);
        $this->assertSame('36/72', $unit101['tipe_rumah']);
        $this->assertSame('2026-12-01', $unit101['earliest_jatuh_tempo']);
        $this->assertSame(1, $unit101['overdue_count']);
        $this->assertSame(7500000.0, $unit101['total_nominal']);
        $this->assertCount(2, $unit101['tagihan_list']);
        $this->assertTrue($unit101['tagihan_list'][0]['is_overdue']);
        $this->assertFalse($unit101['tagihan_list'][1]['is_overdue']);
    }

    public function testGetAllJatuhTempoRawFiltersByStatusTempoAndSearch(): void
    {
        $repo = $this->createMock(KeuanganRepository::class);
        $repo->expects($this->exactly(2))
            ->method('getAllJatuhTempoRaw')
            ->with(3, '2026-12-10')
            ->willReturn($this->sampleRows());

        $service = new KeuanganService(null, $repo);

        $upcoming = $service->getAllJatuhTempoRaw(3, ['status_tempo' => 'upcoming'], '2026-12-03');
        $this->assertSame(1, $upcoming['meta']['total']);
        $this->assertSame(0, $upcoming['meta']['total_overdue_units']);
        $this->assertSame(202, $upcoming['items'][0]['id_mkdt']);

        $searched = $service->getAllJatuhTempoRaw(3, ['search' => 'Biaya Proses'], '2026-12-03');
        $this->assertSame(1, $searched['meta']['total']);
        $this->assertSame(101, $searched['items'][0]['id_mkdt']);
        $this->assertCount(2, $searched['items'][0]['tagihan_list']);
    }

    public function testGetAllJatuhTempoRawReturnsEmptyWhenProyekMissing(): void
    {
        $repo = $this->createMock(KeuanganRepository::class);
        $repo->expects($this->never())->method('getAllJatuhTempoRaw');

        $service = new KeuanganService(null, $repo);
        $result = $service->getAllJatuhTempoRaw(null, ['page' => 0, 'per_page' => 250]);

        $this->assertSame([], $result['items']);
        $this->assertSame([
            'page' => 1,
            'per_page' => 100,
            'total' => 0,
            'total_pages' => 1,
            'total_tagihan' => 0,
            'total_overdue_units' => 0,
            'total_nominal' => 0.0,
        ], $result['meta']);
    }

    public function testControllerRawModeReturnsEnvelopeAndNonRawPreservesLegacyArray(): void
    {
        $expectedRaw = [
            'items' => [
                ['id_mkdt' => 101, 'nama_konsumen' => 'Budi Santoso'],
            ],
            'meta' => [
                'page' => 2,
                'per_page' => 5,
                'total' => 6,
                'total_pages' => 2,
                'total_tagihan' => 8,
                'total_overdue_units' => 3,
                'total_nominal' => 12000000.0,
            ],
        ];
        $legacyRows = [
            (object) ['id_mkdt' => 101, 'berita_acara' => 'Uang Muka 1'],
        ];

        $service = $this->createMock(KeuanganService::class);
        $service->expects($this->once())
            ->method('getAllJatuhTempoRaw')
            ->with(
                7,
                $this->callback(static fn (array $params): bool => ($params['search'] ?? '') === 'Budi'
                    && ($params['status_tempo'] ?? '') === 'overdue'
                    && (int) ($params['page'] ?? 0) === 2
                    && (int) ($params['per_page'] ?? 0) === 5)
            )
            ->willReturn($expectedRaw);

        $service->expects($this->once())
            ->method('getAllJatuhTempo')
            ->with(7)
            ->willReturn($legacyRows);

        $rawController = $this->makeController(
            $service,
            null,
            'http://localhost/api/tagihan/jatuh-tempo?format=raw',
            [
                'format' => 'raw',
                'id_proyek' => '7',
                'search' => 'Budi',
                'status_tempo' => 'overdue',
                'page' => '2',
                'per_page' => '5',
            ]
        );
        $rawResponse = $rawController->getAllJatuhTempo();
        $this->assertSame(200, $rawResponse->getStatusCode());

        $rawBody = json_decode((string) $rawResponse->getBody(), true);
        $this->assertTrue($rawBody['success']);
        $this->assertSame('Data jatuh tempo berhasil dimuat.', $rawBody['messages']);
        $this->assertEquals($expectedRaw, $rawBody['data']);

        $legacyController = $this->makeController(
            $service,
            null,
            'http://localhost/tagihan/jatuhtempo',
            [],
            ['id_proyek' => '7'],
            'POST'
        );
        $legacyResponse = $legacyController->getAllJatuhTempo();
        $this->assertSame(200, $legacyResponse->getStatusCode());

        $legacyBody = json_decode((string) $legacyResponse->getBody(), true);
        $this->assertIsArray($legacyBody);
        $this->assertArrayNotHasKey('success', $legacyBody);
        $this->assertSame(101, $legacyBody[0]['id_mkdt']);
    }

    public function testRepositoryGetAllJatuhTempoRawUsesLeftJoinHargaJualAndTipePriority(): void
    {
        $resultMock = $this->createMock(ResultInterface::class);
        $resultMock->expects($this->once())->method('getResult')->willReturn([]);

        $joins = [];
        $selectClause = '';

        $builder = $this->createMock(BaseBuilder::class);
        $builder->method('select')->willReturnCallback(static function (string $select) use (&$selectClause, $builder) {
            $selectClause = $select;
            return $builder;
        });
        $builder->method('join')->willReturnCallback(static function (string $table, string $cond, string $type = '') use (&$joins, $builder) {
            $joins[] = [$table, $cond, strtolower($type)];
            return $builder;
        });
        $builder->method('where')->willReturn($builder);
        $builder->method('groupStart')->willReturn($builder);
        $builder->method('orWhere')->willReturn($builder);
        $builder->method('groupEnd')->willReturn($builder);
        $builder->method('orderBy')->willReturn($builder);
        $builder->expects($this->once())->method('get')->willReturn($resultMock);

        $db = $this->createMock(BaseConnection::class);
        $db->expects($this->once())->method('table')->with('keuangan')->willReturn($builder);

        $repo = new KeuanganRepository($db);
        $this->assertSame([], $repo->getAllJatuhTempoRaw(3, '2026-12-10'));

        $this->assertStringContainsString('t_hj.tipe_rumah', $selectClause);
        $this->assertStringContainsString('t_k.tipe_rumah', $selectClause);
        $this->assertStringContainsString('k.tipe_manual', $selectClause);
        $this->assertContains(['hargajual hj', 'hj.id = k.harga_akhir', 'left'], $joins);
        $this->assertContains(['tipe t_hj', 'CAST(t_hj.id_tipe AS CHAR) = TRIM(hj.id_tipe)', 'left'], $joins);
        $this->assertContains(['tipe t_k', 't_k.id_tipe = k.id_tipe', 'left'], $joins);
    }
}

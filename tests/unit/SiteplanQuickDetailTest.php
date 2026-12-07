<?php

use App\Exceptions\ServiceException;
use App\Repositories\Keuangan\CashOutRepository;
use App\Repositories\Keuangan\Cashout\CashoutKavlingRepo;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\Pajak\PajakRepository;
use App\Repositories\Siteplan\SiteplanRepository;
use App\Services\FileAccessService;
use App\Services\PencairanAkadService;
use App\Services\Siteplan\SiteplanDetailService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class SiteplanQuickDetailTest extends CIUnitTestCase
{
    private BaseConnection $conn;
    private SiteplanRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->conn = Database::connect();
        $this->resetSchema();
        $this->repository = new SiteplanRepository($this->conn);
    }

    public function testGetQuickDetailThrows422ForInvalidKavlingId(): void
    {
        $service = $this->makeService();

        $this->expectException(ServiceException::class);
        $this->expectExceptionCode(422);

        $service->getQuickDetail(0);
    }

    public function testGetQuickDetailThrows404WhenKavlingNotFound(): void
    {
        $service = $this->makeService();

        $this->expectException(ServiceException::class);
        $this->expectExceptionCode(404);

        $service->getQuickDetail(99999);
    }

    public function testGetQuickDetailReturnsConsistentTagihanOverdueHasilAkadTargetAndTiket(): void
    {
        $this->seedCoreKavlingGraph();

        $this->conn->table('kavling')->insert([
            'id_kavling'          => 10,
            'id_jalan'            => 1,
            'id_tipe'             => 2,
            'tipe_manual'         => null,
            'no_kavling'          => 'A-12',
            'id_mkdt'             => 100,
            'id_produksi'         => 50,
            'luas_tanah'          => '84',
            'perintah_bangun'     => 1,
            'perintah_bangun_tgl' => '2026-02-01',
            'is_selesai_backfill' => 0,
            'backfill_jenis_akad' => null,
        ]);

        $this->conn->table('produksi')->insert([
            'id_produksi'                 => 50,
            'progres_bangunan'            => 65,
            'tanggal_pembangunan'         => '2026-02-10',
            'tanggal_selesai_pembangunan' => null,
            'tanggal_pembangunan_oleh'    => 1,
        ]);

        $this->conn->table('konsumen')->insert([
            'id_konsumen'   => 200,
            'nama_konsumen' => 'Siti Aminah',
        ]);

        $this->conn->table('mkdt')->insert([
            'id_mkdt'             => 100,
            'id_konsumen'         => 200,
            'is_batal'            => 0,
            'status_mkdt'         => 'Akad',
            'akad'                => 1,
            'akad_tgl'            => '2026-03-15',
            'akad_indent'         => 1,
            'is_lunas'            => 0,
            'is_kpr'              => 1,
            'harga_kpr'           => 200000000,
            'harga_kpr_acc'       => 190000000,
            'harga_penambahan_um' => 10000000,
            'harga_administrasi'  => 2500000,
        ]);

        // Total tagihan non-void = 20jt + 10jt + 5jt = 35jt (void 99jt ignored)
        $this->conn->table('keuangan')->insertBatch([
            [
                'id_keuangan'     => 1,
                'id_mkdt'         => 100,
                'kategori'        => 'UM',
                'berita_acara'    => 'Uang Muka 1',
                'nominal'         => 20000000,
                'jatuh_tempo_tgl' => '2025-01-10',
                'sudah_dibayar'   => 1,
                'is_void'         => 0,
            ],
            [
                'id_keuangan'     => 2,
                'id_mkdt'         => 100,
                'kategori'        => 'UM',
                'berita_acara'    => 'Uang Muka 2',
                'nominal'         => 10000000,
                'jatuh_tempo_tgl' => '2025-02-15',
                'sudah_dibayar'   => 0,
                'is_void'         => 0,
            ],
            [
                'id_keuangan'     => 3,
                'id_mkdt'         => 100,
                'kategori'        => 'BB',
                'berita_acara'    => 'BPHTB',
                'nominal'         => 5000000,
                'jatuh_tempo_tgl' => '2025-02-01',
                'sudah_dibayar'   => 0,
                'is_void'         => 0,
            ],
            [
                'id_keuangan'     => 4,
                'id_mkdt'         => 100,
                'kategori'        => 'UM',
                'berita_acara'    => 'Tagihan Void',
                'nominal'         => 99000000,
                'jatuh_tempo_tgl' => '2025-01-01',
                'sudah_dibayar'   => 0,
                'is_void'         => 1,
            ],
        ]);

        // Pembayaran non-booking, non-deleted = 21jt (Booking 2jt & deleted 5jt ignored)
        $this->conn->table('log_pembayaran')->insertBatch([
            ['id_pembayaran' => 1, 'id_mkdt' => 100, 'nominal' => 2000000, 'payment_type' => 'Booking', 'is_deleted' => 0],
            ['id_pembayaran' => 2, 'id_mkdt' => 100, 'nominal' => 21000000, 'payment_type' => 'Uang Muka', 'is_deleted' => 0],
            ['id_pembayaran' => 3, 'id_mkdt' => 100, 'nominal' => 5000000, 'payment_type' => 'Uang Muka', 'is_deleted' => 1],
        ]);

        // Pencairan akad: plan total_hasil_akad = 150jt, tenor cair = 75jt (50%), retensi cair 20jt harus diabaikan!
        $this->conn->table('pencairan_akad_plan')->insert([
            'id'               => 77,
            'id_mkdt'          => 100,
            'id_kavling'       => 10,
            'total_hasil_akad' => 150000000,
        ]);
        $this->conn->table('pencairan_akad_pengajuan')->insertBatch([
            [
                'id'                => 801,
                'id_plan'           => 77,
                'status'            => 'paid',
                'tanggal_pengajuan' => '2026-03-20',
                'total_pengajuan'   => 75000000,
                'total_cair'        => 75000000,
            ],
            [
                'id'                => 802,
                'id_plan'           => 77,
                'status'            => 'active',
                'tanggal_pengajuan' => '2026-04-05',
                'total_pengajuan'   => 75000000,
                'total_cair'        => 0,
            ],
            [
                'id'                => 803,
                'id_plan'           => 77,
                'status'            => 'void',
                'tanggal_pengajuan' => '2026-04-20',
                'total_pengajuan'   => 50000000,
                'total_cair'        => 50000000,
            ],
        ]);
        $this->conn->table('pencairan_akad_payment')->insertBatch([
            ['id' => 901, 'id_pengajuan' => 801, 'tanggal_cair' => '2026-03-25', 'total_cair' => 75000000],
            ['id' => 902, 'id_pengajuan' => 801, 'tanggal_cair' => '2026-04-10', 'total_cair' => 0], // voided payment
            ['id' => 903, 'id_pengajuan' => 803, 'tanggal_cair' => '2026-04-25', 'total_cair' => 50000000], // parent void
        ]);

        // Target kerja aktif + selesai + soft deleted
        $this->conn->table('target_kerja')->insertBatch([
            ['id' => 1, 'nama_target' => 'Pasang Listrik', 'tanggal_target' => '2026-05-10', 'urgensi' => 'normal', 'status' => 'aktif', 'deleted_at' => null],
            ['id' => 2, 'nama_target' => 'Cor Dak Teras', 'tanggal_target' => '2026-05-01', 'urgensi' => 'urgent', 'status' => 'aktif', 'deleted_at' => null],
            ['id' => 3, 'nama_target' => 'Sudah Selesai', 'tanggal_target' => '2026-04-01', 'urgensi' => 'urgent', 'status' => 'selesai', 'deleted_at' => null],
            ['id' => 4, 'nama_target' => 'Terhapus', 'tanggal_target' => '2026-04-01', 'urgensi' => 'urgent', 'status' => 'aktif', 'deleted_at' => '2026-04-02 00:00:00'],
        ]);
        $this->conn->table('target_kerja_kavling')->insertBatch([
            ['id_target_kerja' => 1, 'id_kavling' => 10],
            ['id_target_kerja' => 2, 'id_kavling' => 10],
            ['id_target_kerja' => 3, 'id_kavling' => 10],
            ['id_target_kerja' => 4, 'id_kavling' => 10],
        ]);

        // Tiket masalah: aktif (dibuat, proses) vs hold/selesai/batal + other ref_type
        $longHtml = '<p><strong>Keramik retak</strong> pada ruang tamu &amp; ' . str_repeat('perlu perbaikan segera ', 8) . '</p>';
        $this->conn->table('tiket_masalah')->insertBatch([
            ['id' => 11, 'ref_type' => 'kavling', 'ref_id' => 10, 'prioritas' => 'low', 'status' => 'dibuat', 'tanggal_masalah' => '2026-04-01', 'keterangan' => '<span>Cat pudar</span>'],
            ['id' => 12, 'ref_type' => 'kavling', 'ref_id' => 10, 'prioritas' => 'urgent', 'status' => 'proses', 'tanggal_masalah' => '2026-04-03', 'keterangan' => $longHtml],
            ['id' => 13, 'ref_type' => 'kavling', 'ref_id' => 10, 'prioritas' => 'urgent', 'status' => 'hold', 'tanggal_masalah' => '2026-04-04', 'keterangan' => 'Hold item'],
            ['id' => 14, 'ref_type' => 'kavling', 'ref_id' => 10, 'prioritas' => 'urgent', 'status' => 'selesai', 'tanggal_masalah' => '2026-04-05', 'keterangan' => 'Selesai item'],
            ['id' => 15, 'ref_type' => 'kavling', 'ref_id' => 10, 'prioritas' => 'urgent', 'status' => 'batal', 'tanggal_masalah' => '2026-04-06', 'keterangan' => 'Batal item'],
            ['id' => 16, 'ref_type' => 'others', 'ref_id' => 10, 'prioritas' => 'urgent', 'status' => 'dibuat', 'tanggal_masalah' => '2026-04-07', 'keterangan' => 'Fasum'],
        ]);

        $paStub = $this->createMock(PencairanAkadService::class);
        $paStub->expects($this->once())
            ->method('getData')
            ->with(100, 10)
            ->willReturn([
                'success' => true,
                'plan'    => (object) [
                    'id'               => 77,
                    'total_hasil_akad' => 150000000,
                ],
                'items'   => [
                    (object) ['id' => 1, 'jenis' => 'retensi', 'nominal' => 20000000, 'sudah_cair' => 20000000],
                    (object) ['id' => 2, 'jenis' => 'tenor', 'nominal' => 75000000, 'sudah_cair' => 75000000],
                    (object) ['id' => 3, 'jenis' => 'tenor', 'nominal' => 75000000, 'sudah_cair' => 0],
                ],
                'list_pengajuan' => [
                    [
                        'id'                => 801,
                        'status'            => 'paid',
                        'tanggal_pengajuan' => '2026-03-20',
                        'total_cair'        => 75000000,
                    ],
                    [
                        'id'                => 802,
                        'status'            => 'active',
                        'tanggal_pengajuan' => '2026-04-05',
                        'total_cair'        => 0,
                    ],
                    [
                        'id'                => 803,
                        'status'            => 'void',
                        'tanggal_pengajuan' => '2026-04-20',
                        'total_cair'        => 50000000,
                    ],
                ],
            ]);

        $service = $this->makeService($paStub);
        $result  = $service->getQuickDetail(10, 1);

        // Kavling header & status_info (akad=1 beats akad_indent=1 -> Akad AJB)
        $this->assertSame(10, $result['kavling']['id']);
        $this->assertSame('A-12', $result['kavling']['no_kavling']);
        $this->assertSame('Cluster Melati', $result['kavling']['nama_cluster']);
        $this->assertSame('Jl. Kenanga', $result['kavling']['nama_jalan']);
        $this->assertSame('T36 / 36/72', $result['kavling']['tipe_display']);
        $this->assertSame('36', $result['kavling']['lb']);
        $this->assertSame('72', $result['kavling']['lt']);
        $this->assertSame('84', $result['kavling']['luas_tanah']);
        $this->assertSame('Siti Aminah', $result['kavling']['nama_konsumen']);
        $this->assertSame('Akad AJB', $result['kavling']['status_info']['label']);
        $this->assertSame('success', $result['kavling']['status_info']['tone']);
        $this->assertFalse($result['kavling']['is_selesai_backfill']);

        // Bangunan
        $this->assertSame(65, $result['bangunan']['progress_persen']);
        $this->assertTrue($result['bangunan']['perintah_bangun']);
        $this->assertSame('2026-02-01', $result['bangunan']['perintah_bangun_tgl']);
        $this->assertSame('2026-02-10', $result['bangunan']['tanggal_pembangunan']);
        $this->assertNull($result['bangunan']['tanggal_selesai_pembangunan']);

        // Tagihan: total=35jt, sudah_bayar=21jt, sisa=14jt, total_efektif=35jt, persen=60
        $this->assertSame(35000000.0, $result['tagihan']['total_tagihan']);
        $this->assertSame(21000000.0, $result['tagihan']['sudah_bayar']);
        $this->assertSame(14000000.0, $result['tagihan']['sisa']);
        $this->assertSame(35000000.0, $result['tagihan']['total_efektif']);
        $this->assertSame(60, $result['tagihan']['persen']);
        $this->assertFalse($result['tagihan']['is_lunas']);
        $this->assertSame(2, $result['tagihan']['overdue_count']);
        $this->assertTrue($result['tagihan']['jatuh_tempo_is_overdue']);
        $this->assertSame('2025-02-01', $result['tagihan']['jatuh_tempo_terdekat_tgl']);
        $this->assertSame('BPHTB', $result['tagihan']['jatuh_tempo_berita_acara']);

        // Hasil Akad: hanya tenor (75jt / 150jt = 50%), retensi 20jt tidak ikut, active/partial diprioritaskan (2026-04-05)
        $this->assertSame(150000000.0, $result['hasil_akad']['total_hasil_akad']);
        $this->assertSame(75000000.0, $result['hasil_akad']['total_cair_tenor']);
        $this->assertSame(75000000.0, $result['hasil_akad']['sisa_cair']);
        $this->assertSame(50, $result['hasil_akad']['persen']);
        $this->assertSame('partial', $result['hasil_akad']['status_key']);
        $this->assertSame('2026-04-05', $result['hasil_akad']['tanggal_pengajuan']);
        $this->assertSame('2026-03-25', $result['hasil_akad']['tanggal_cair_terakhir']);

        // Target kerja: 2 aktif, urgent first
        $this->assertSame(2, $result['target_kerja']['count']);
        $this->assertSame(2, $result['target_kerja']['items'][0]['id']);
        $this->assertSame('urgent', $result['target_kerja']['items'][0]['urgensi']);
        $this->assertSame(1, $result['target_kerja']['items'][1]['id']);

        // Tag masalah: 2 aktif, urgent first, HTML stripped & <= 120 chars
        $this->assertSame(2, $result['tag_masalah']['active_count']);
        $this->assertSame('urgent', $result['tag_masalah']['highest_prioritas']);
        $this->assertSame(12, $result['tag_masalah']['items'][0]['id']);
        $this->assertStringNotContainsString('<p>', $result['tag_masalah']['items'][0]['keterangan_ringkas']);
        $this->assertStringNotContainsString('<strong>', $result['tag_masalah']['items'][0]['keterangan_ringkas']);
        $this->assertLessThanOrEqual(120, mb_strlen($result['tag_masalah']['items'][0]['keterangan_ringkas'], 'UTF-8'));
        $this->assertStringEndsWith('...', $result['tag_masalah']['items'][0]['keterangan_ringkas']);
    }

    public function testTagihanHandlesUpcomingDueDateAndOverpaymentEdgeCases(): void
    {
        $service = $this->makeService();
        $method  = new ReflectionMethod(SiteplanDetailService::class, 'buildQuickTagihanSummary');
        $method->setAccessible(true);

        // Case 1: Not overdue yet, upcoming due date exists
        $tgUpcoming = [
            (object) ['kategori' => 'UM', 'berita_acara' => 'Cicilan 2', 'nominal' => 5000000, 'jatuh_tempo_tgl' => '2026-12-20', 'sudah_dibayar' => 0, 'is_void' => 0],
            (object) ['kategori' => 'UM', 'berita_acara' => 'Cicilan 1', 'nominal' => 5000000, 'jatuh_tempo_tgl' => '2026-12-05', 'sudah_dibayar' => 0, 'is_void' => 0],
        ];
        $resUpcoming = $method->invoke($service, 1, null, $tgUpcoming, [], [], '2026-11-30');
        $this->assertSame(10000000.0, $resUpcoming['total_tagihan']);
        $this->assertSame(0.0, $resUpcoming['sudah_bayar']);
        $this->assertSame(0, $resUpcoming['persen']);
        $this->assertFalse($resUpcoming['is_lunas']);
        $this->assertSame(0, $resUpcoming['overdue_count']);
        $this->assertFalse($resUpcoming['jatuh_tempo_is_overdue']);
        $this->assertSame('2026-12-05', $resUpcoming['jatuh_tempo_terdekat_tgl']);
        $this->assertSame('Cicilan 1', $resUpcoming['jatuh_tempo_berita_acara']);

        // Case 2: Overpayment (sudah_bayar > total_tagihan) -> sisa=0, total_efektif=sudah_bayar, persen=100, is_lunas=true
        $tgPaid = [
            (object) ['kategori' => 'UM', 'berita_acara' => 'Uang Muka', 'nominal' => 10000000, 'jatuh_tempo_tgl' => '2026-01-01', 'sudah_dibayar' => 1, 'is_void' => 0],
        ];
        $sbPaid = [
            (object) ['id_pembayaran' => 1, 'nominal' => 12000000, 'payment_type' => 'Uang Muka'],
        ];
        $resPaid = $method->invoke($service, 1, null, $tgPaid, $sbPaid, [], '2026-11-30');
        $this->assertSame(10000000.0, $resPaid['total_tagihan']);
        $this->assertSame(12000000.0, $resPaid['sudah_bayar']);
        $this->assertSame(0.0, $resPaid['sisa']);
        $this->assertSame(12000000.0, $resPaid['total_efektif']);
        $this->assertSame(100, $resPaid['persen']);
        $this->assertTrue($resPaid['is_lunas']);
    }

    /**
     * @dataProvider statusInfoProvider
     */
    public function testResolveQuickStatusInfoHierarchy(?object $mkdt, bool $backfill, ?string $backfillJenis, string $expectedLabel, string $expectedTone): void
    {
        $service = $this->makeService();
        $method  = new ReflectionMethod(SiteplanDetailService::class, 'resolveQuickStatusInfo');
        $method->setAccessible(true);

        $info = $method->invoke($service, $mkdt, $backfill, $backfillJenis);

        $this->assertSame($expectedLabel, $info['label']);
        $this->assertSame($expectedTone, $info['tone']);
    }

    public static function statusInfoProvider(): array
    {
        return [
            'belum terjual'         => [null, false, null, 'Belum Terjual', 'secondary'],
            'backfill subsidi'      => [null, true, 'subsidi', 'Akad Subsidi (Backfill)', 'success'],
            'backfill komersil'     => [null, true, 'komersil', 'Akad Komersil (Backfill)', 'success'],
            'batal overrides akad'  => [(object) ['is_batal' => 1, 'akad' => 1], false, null, 'Batal', 'danger'],
            'akad ajb over indent'  => [(object) ['akad' => 1, 'akad_indent' => 1], false, null, 'Akad AJB', 'success'],
            'akad indent via ppjb'  => [(object) ['akad' => 0, 'is_ajb' => 'PPJB', 'sp3k' => 1], false, null, 'Akad Indent', 'primary'],
            'sp3k'                  => [(object) ['sp3k' => 1, 'wawancara' => 1], false, null, 'SP3K', 'info'],
            'wawancara'             => [(object) ['wawancara' => 1], false, null, 'Wawancara', 'warning'],
            'booking fallback'      => [(object) ['status_mkdt' => 'Booking'], false, null, 'Booking', 'primary'],
        ];
    }

    public function testResolveQuickTipeDisplayHandlesMasterAndManualTipe(): void
    {
        $service = $this->makeService();
        $method  = new ReflectionMethod(SiteplanDetailService::class, 'resolveQuickTipeDisplay');
        $method->setAccessible(true);

        $this->assertSame('T36 / 36/72', $method->invoke($service, (object) [
            'id_tipe' => 2, 'no_tipe_rumah' => 'T36', 'tipe_rumah' => '36/72', 'tipe_manual' => null,
        ]));
        $this->assertSame('Belum ditetapkan (Rencana: Hook 45/90)', $method->invoke($service, (object) [
            'id_tipe' => null, 'no_tipe_rumah' => null, 'tipe_rumah' => null, 'tipe_manual' => 'Hook 45/90',
        ]));
        $this->assertSame('Belum ditetapkan', $method->invoke($service, (object) [
            'id_tipe' => 0, 'no_tipe_rumah' => null, 'tipe_rumah' => null, 'tipe_manual' => null,
        ]));
    }

    private function makeService(?PencairanAkadService $pencairanAkadService = null): SiteplanDetailService
    {
        return new SiteplanDetailService(
            $this->repository,
            $this->createMock(CashOutRepository::class),
            $this->createMock(CashoutKavlingRepo::class),
            $pencairanAkadService ?? $this->createMock(PencairanAkadService::class),
            $this->createMock(FileAccessService::class),
            $this->createMock(PajakRepository::class),
            $this->createMock(CashoutSourceRepository::class)
        );
    }

    private function seedCoreKavlingGraph(): void
    {
        $this->conn->table('cluster')->insert([
            'id_cluster'   => 1,
            'id_proyek'    => 3,
            'nama_cluster' => 'Cluster Melati',
        ]);
        $this->conn->table('jalan')->insert([
            'id_jalan'   => 1,
            'id_cluster' => 1,
            'nama_jalan' => 'Jl. Kenanga',
        ]);
        $this->conn->table('tipe')->insert([
            'id_tipe'       => 2,
            'no_tipe_rumah' => 'T36',
            'tipe_rumah'    => '36/72',
            'lb'            => '36',
            'lt'            => '72',
        ]);
    }

    private function resetSchema(): void
    {
        $tables = [
            'db_tiket_masalah',
            'db_target_kerja_kavling',
            'db_target_kerja',
            'db_pencairan_akad_payment',
            'db_pencairan_akad_pengajuan',
            'db_pencairan_akad_plan',
            'db_mkdt_payment_summary',
            'db_log_pembayaran_detail',
            'db_keuangan_item_list',
            'db_log_pembayaran',
            'db_keuangan',
            'db_mkdt',
            'db_konsumen',
            'db_produksi',
            'db_kavling',
            'db_users',
            'db_tipe',
            'db_jalan',
            'db_cluster',
        ];

        foreach ($tables as $table) {
            $this->conn->query('DROP TABLE IF EXISTS ' . $table);
        }

        $this->conn->query('CREATE TABLE db_cluster (id_cluster INTEGER PRIMARY KEY, id_proyek INTEGER, nama_cluster TEXT)');
        $this->conn->query('CREATE TABLE db_jalan (id_jalan INTEGER PRIMARY KEY, id_cluster INTEGER, nama_jalan TEXT)');
        $this->conn->query('CREATE TABLE db_tipe (id_tipe INTEGER PRIMARY KEY, no_tipe_rumah TEXT NULL, tipe_rumah TEXT NULL, lb TEXT NULL, lt TEXT NULL)');
        $this->conn->query('CREATE TABLE db_users (id INTEGER PRIMARY KEY, username TEXT NULL)');
        $this->conn->query('CREATE TABLE db_konsumen (id_konsumen INTEGER PRIMARY KEY, nama_konsumen TEXT NULL)');
        $this->conn->query('CREATE TABLE db_produksi (
            id_produksi INTEGER PRIMARY KEY,
            progres_bangunan REAL NULL,
            tanggal_pembangunan TEXT NULL,
            tanggal_selesai_pembangunan TEXT NULL,
            tanggal_pembangunan_oleh INTEGER NULL,
            tanggal_pembangunan_diubah_oleh INTEGER NULL,
            tanggal_selesai_pembangunan_diubah_oleh INTEGER NULL
        )');
        $this->conn->query('CREATE TABLE db_kavling (
            id_kavling INTEGER PRIMARY KEY,
            id_jalan INTEGER,
            id_tipe INTEGER NULL,
            tipe_manual TEXT NULL,
            no_kavling TEXT,
            id_mkdt INTEGER NULL,
            id_produksi INTEGER NULL,
            luas_tanah TEXT NULL,
            perintah_bangun INTEGER NULL,
            perintah_bangun_tgl TEXT NULL,
            sumurbor INTEGER NULL,
            sumurbor_tanggal TEXT NULL,
            sumurbor_keterangan TEXT NULL,
            sumurbor_oleh INTEGER NULL,
            is_selesai_backfill INTEGER NULL,
            backfill_jenis_akad TEXT NULL
        )');
        $this->conn->query('CREATE TABLE db_mkdt (
            id_mkdt INTEGER PRIMARY KEY,
            id_konsumen INTEGER NULL,
            is_batal INTEGER NULL,
            status_mkdt TEXT NULL,
            booking_tgl TEXT NULL,
            wawancara INTEGER NULL,
            wawancara_tgl TEXT NULL,
            sp3k INTEGER NULL,
            sp3k_tgl TEXT NULL,
            akad_indent INTEGER NULL,
            akad_indent_tgl TEXT NULL,
            akad INTEGER NULL,
            akad_tgl TEXT NULL,
            rencana_akad_tgl TEXT NULL,
            mkdt_batal_tgl TEXT NULL,
            keuangan_batal_tgl TEXT NULL,
            updated_at TEXT NULL,
            is_ajb TEXT NULL,
            is_lunas INTEGER NULL,
            is_kpr INTEGER NULL,
            harga_kpr REAL NULL,
            harga_kpr_acc REAL NULL,
            harga_penambahan_um REAL NULL,
            harga_administrasi REAL NULL
        )');
        $this->conn->query('CREATE TABLE db_keuangan (
            id_keuangan INTEGER PRIMARY KEY,
            id_mkdt INTEGER,
            kategori TEXT NULL,
            berita_acara TEXT NULL,
            nominal REAL NULL,
            jatuh_tempo_tgl TEXT NULL,
            sudah_dibayar INTEGER NULL,
            is_void INTEGER NULL
        )');
        $this->conn->query('CREATE TABLE db_log_pembayaran (
            id_pembayaran INTEGER PRIMARY KEY,
            id_mkdt INTEGER,
            nominal REAL NULL,
            payment_type TEXT NULL,
            is_deleted INTEGER NULL
        )');
        $this->conn->query('CREATE TABLE db_keuangan_item_list (
            id_keuangan_item_list INTEGER PRIMARY KEY,
            item TEXT NULL,
            kategori TEXT NULL
        )');
        $this->conn->query('CREATE TABLE db_log_pembayaran_detail (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_pembayaran INTEGER,
            id_keuangan_item_list INTEGER,
            booking_is_installment INTEGER NULL,
            nominal REAL NULL
        )');
        $this->conn->query('CREATE TABLE db_mkdt_payment_summary (
            id_mkdt INTEGER PRIMARY KEY,
            total_um REAL NULL,
            total_adm REAL NULL,
            total_bb REAL NULL
        )');
        $this->conn->query('CREATE TABLE db_pencairan_akad_plan (
            id INTEGER PRIMARY KEY,
            id_mkdt INTEGER,
            id_kavling INTEGER,
            total_hasil_akad REAL NULL
        )');
        $this->conn->query('CREATE TABLE db_pencairan_akad_pengajuan (
            id INTEGER PRIMARY KEY,
            id_plan INTEGER,
            status TEXT NULL,
            tanggal_pengajuan TEXT NULL,
            total_pengajuan REAL NULL,
            total_cair REAL NULL
        )');
        $this->conn->query('CREATE TABLE db_pencairan_akad_payment (
            id INTEGER PRIMARY KEY,
            id_pengajuan INTEGER,
            tanggal_cair TEXT NULL,
            total_cair REAL NULL
        )');
        $this->conn->query('CREATE TABLE db_target_kerja (
            id INTEGER PRIMARY KEY,
            nama_target TEXT NULL,
            tanggal_target TEXT NULL,
            urgensi TEXT NULL,
            status TEXT NULL,
            deleted_at TEXT NULL
        )');
        $this->conn->query('CREATE TABLE db_target_kerja_kavling (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_target_kerja INTEGER,
            id_kavling INTEGER
        )');
        $this->conn->query('CREATE TABLE db_tiket_masalah (
            id INTEGER PRIMARY KEY,
            ref_type TEXT NULL,
            ref_id INTEGER NULL,
            prioritas TEXT NULL,
            status TEXT NULL,
            tanggal_masalah TEXT NULL,
            keterangan TEXT NULL
        )');
    }
}

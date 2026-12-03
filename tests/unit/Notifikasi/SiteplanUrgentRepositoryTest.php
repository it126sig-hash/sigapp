<?php

use App\Libraries\Mpdf_lib;
use App\Repositories\BookingPaymentRepository;
use App\Repositories\Keuangan\KeuanganRepository;
use App\Repositories\Keuangan\PenagihanRepository;
use App\Repositories\Siteplan\SiteplanUrgentRepository;
use App\Services\FileAccessService;
use App\Services\Keuangan\PenagihanService;
use App\Services\KeuanganService as LegacyKeuanganService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Siteplan\SiteplanUrgentService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class SiteplanUrgentRepositoryTest extends CIUnitTestCase
{
    protected $db;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db = Database::connect('tests', true);
        $this->recreateSchema(true);
        $this->seedLocationHierarchy();
    }

    protected function tearDown(): void
    {
        $this->db->close();
        parent::tearDown();
    }

    public function testMkdtDateAlertsExcludeAkadIndentBatalAndHistoricalMkdt(): void
    {
        $p = $this->db->getPrefix();
        $today = date('Y-m-d');
        $dueSoon = date('Y-m-d', strtotime('+3 days'));
        $limitDate = date('Y-m-d', strtotime('+7 days'));

        // Kavling 1: active mkdt=101 (eligible), historical mkdt=100 (k.id_mkdt != m.id_mkdt)
        $this->db->query("INSERT INTO {$p}konsumen (id_konsumen, nama_konsumen, hp_konsumen, alamat_konsumen) VALUES
            (1, 'Konsumen Eligible', '08111', 'Alamat 1'),
            (2, 'Konsumen Lama', '08112', 'Alamat 2'),
            (3, 'Konsumen Akad Flag', '08113', 'Alamat 3'),
            (4, 'Konsumen Akad Tgl', '08114', 'Alamat 4'),
            (5, 'Konsumen Indent Flag', '08115', 'Alamat 5'),
            (6, 'Konsumen Indent Tgl', '08116', 'Alamat 6'),
            (7, 'Konsumen PPJB', '08117', 'Alamat 7'),
            (8, 'Konsumen Status Akad', '08118', 'Alamat 8'),
            (9, 'Konsumen Status Batal', '08119', 'Alamat 9'),
            (10, 'Konsumen Is Batal', '08120', 'Alamat 10')");

        $this->db->query("INSERT INTO {$p}kavling (id_kavling, id_jalan, id_tipe, id_mkdt, no_kavling, harga_akhir) VALUES
            (1, 1, 1, 101, 'A-01', 1),
            (2, 1, 1, 103, 'A-02', 1),
            (3, 1, 1, 104, 'A-03', 1),
            (4, 1, 1, 105, 'A-04', 1),
            (5, 1, 1, 106, 'A-05', 1),
            (6, 1, 1, 107, 'A-06', 1),
            (7, 1, 1, 108, 'A-07', 1),
            (8, 1, 1, 109, 'A-08', 1),
            (9, 1, 1, 110, 'A-09', 1)");

        $this->db->query("INSERT INTO {$p}mkdt (
                id_mkdt, id_kavling, id_konsumen, id_proyek, status_mkdt,
                akad, akad_tgl, akad_indent, akad_indent_tgl, is_ajb, is_batal, is_lunas,
                sp3k_tgl_exp, rencana_akad_tgl
            ) VALUES
            (101, 1, 1, 1, 'Booking', 0, NULL, 0, NULL, NULL, 0, 0, '{$dueSoon}', '{$dueSoon}'),
            (100, 1, 2, 1, 'Booking', 0, NULL, 0, NULL, NULL, 0, 0, '{$dueSoon}', '{$dueSoon}'),
            (103, 2, 3, 1, 'Booking', 1, NULL, 0, NULL, NULL, 0, 0, '{$dueSoon}', '{$dueSoon}'),
            (104, 3, 4, 1, 'Booking', 0, '{$today}', 0, NULL, NULL, 0, 0, '{$dueSoon}', '{$dueSoon}'),
            (105, 4, 5, 1, 'Booking', 0, NULL, 1, NULL, NULL, 0, 0, '{$dueSoon}', '{$dueSoon}'),
            (106, 5, 6, 1, 'Booking', 0, NULL, 0, '{$today}', NULL, 0, 0, '{$dueSoon}', '{$dueSoon}'),
            (107, 6, 7, 1, 'Booking', 0, NULL, 0, NULL, 'PPJB', 0, 0, '{$dueSoon}', '{$dueSoon}'),
            (108, 7, 8, 1, 'Akad',    0, NULL, 0, NULL, NULL, 0, 0, '{$dueSoon}', '{$dueSoon}'),
            (109, 8, 9, 1, 'Batal',   0, NULL, 0, NULL, NULL, 0, 0, '{$dueSoon}', '{$dueSoon}'),
            (110, 9, 10, 1, 'Booking', 0, NULL, 0, NULL, NULL, 1, 0, '{$dueSoon}', '{$dueSoon}')");

        $repo = new SiteplanUrgentRepository($this->db);

        $this->assertSame(1, $repo->countMkdtDateAlerts('sp3k_tgl_exp', 1, null, $limitDate));
        $this->assertSame(1, $repo->countMkdtDateAlerts('rencana_akad_tgl', 1, null, $limitDate));

        $sp3kRows = $repo->getMkdtDateUrgent(1, 'sp3k_tgl_exp', $limitDate);
        $this->assertCount(1, $sp3kRows);
        $this->assertSame(101, (int) $sp3kRows[0]->id_mkdt);

        $akadRows = $repo->getMkdtDateUrgent(1, 'rencana_akad_tgl', $limitDate);
        $this->assertCount(1, $akadRows);
        $this->assertSame(101, (int) $akadRows[0]->id_mkdt);

        // Invalid field still returns safe empty results
        $this->assertSame(0, $repo->countMkdtDateAlerts('invalid_field', 1, null, $limitDate));
        $this->assertSame([], $repo->getMkdtDateUrgent(1, 'invalid_field', $limitDate));
    }

    public function testTagihanUrgentFiltersPaidVoidLunasBatalHistoricalAndHandlesPartialPayments(): void
    {
        $p = $this->db->getPrefix();
        $today = date('Y-m-d');
        $overdue = date('Y-m-d', strtotime('-5 days'));
        $dueSoon = date('Y-m-d', strtotime('+3 days'));
        $limitDate = date('Y-m-d', strtotime('+7 days'));

        $this->db->query("INSERT INTO {$p}konsumen (id_konsumen, nama_konsumen, hp_konsumen, alamat_konsumen) VALUES
            (1, 'Konsumen Aktif', '08111', 'Alamat 1'),
            (2, 'Konsumen Lama', '08112', 'Alamat 2'),
            (3, 'Konsumen Lunas', '08113', 'Alamat 3'),
            (4, 'Konsumen Is Batal', '08114', 'Alamat 4'),
            (5, 'Konsumen Status Batal', '08115', 'Alamat 5')");

        $this->db->query("INSERT INTO {$p}kavling (id_kavling, id_jalan, id_tipe, id_mkdt, no_kavling, harga_akhir) VALUES
            (1, 1, 1, 201, 'B-01', 1),
            (2, 1, 1, 202, 'B-02', 1),
            (3, 1, 1, 203, 'B-03', 1),
            (4, 1, 1, 204, 'B-04', 1)");

        $this->db->query("INSERT INTO {$p}mkdt (
                id_mkdt, id_kavling, id_konsumen, id_proyek, status_mkdt, is_batal, is_lunas
            ) VALUES
            (201, 1, 1, 1, 'Booking', 0, 0),
            (200, 1, 2, 1, 'Booking', 0, 0),
            (202, 2, 3, 1, 'Booking', 0, 1),
            (203, 3, 4, 1, 'Booking', 1, 0),
            (204, 4, 5, 1, 'Batal',   0, 0)");

        $this->db->query("INSERT INTO {$p}keuangan (
                id_keuangan, id_mkdt, berita_acara, jatuh_tempo_tgl, nominal, sudah_dibayar, is_void, status
            ) VALUES
            (1, 201, 'UM 1 Belum Bayar', '{$overdue}', 5000000, 0, 0, 'UM'),
            (2, 201, 'UM 2 Parsial', '{$dueSoon}', 4000000, 0, 0, 'UM'),
            (3, 201, 'UM 3 Full Alokasi', '{$overdue}', 3000000, 0, 0, 'UM'),
            (4, 201, 'UM 4 Sudah Dibayar', '{$overdue}', 2000000, 1, 0, 'UM'),
            (5, 201, 'UM 5 Void', '{$overdue}', 2000000, 0, 1, 'UM'),
            (6, 200, 'UM Historical MKDT', '{$overdue}', 2000000, 0, 0, 'UM'),
            (7, 202, 'UM MKDT Lunas', '{$overdue}', 2000000, 0, 0, 'UM'),
            (8, 203, 'UM MKDT Is Batal', '{$overdue}', 2000000, 0, 0, 'UM'),
            (9, 204, 'UM MKDT Status Batal', '{$overdue}', 2000000, 0, 0, 'UM')");

        $this->db->query("INSERT INTO {$p}log_pembayaran (id_pembayaran, id_mkdt, nominal, tanggal_bayar, is_deleted) VALUES
            (10, 201, 1500000, '{$today}', 0),
            (11, 201, 3000000, '{$today}', 0),
            (12, 201, 5000000, '{$today}', 1)");

        // Note: id_pembayaran=12 is soft-deleted (is_deleted=1), so its allocation for id_keuangan=1 must be ignored.
        $this->db->query("INSERT INTO {$p}log_pembayaran_tagihan (id, id_pembayaran, id_keuangan, id_mkdt, nominal_alokasi) VALUES
            (1, 10, 2, 201, 1500000),
            (2, 11, 3, 201, 3000000),
            (3, 12, 1, 201, 5000000)");

        $repo = new SiteplanUrgentRepository($this->db);

        $this->assertSame(1, $repo->countTagihanOverdue(1, $today));
        $this->assertSame(1, $repo->countTagihanDue(1, $today, $limitDate));

        $rows = $repo->getTagihanUrgent(1, $limitDate);
        $this->assertCount(2, $rows);
        $this->assertSame(1, (int) $rows[0]->id_keuangan);
        $this->assertSame(5000000.0, (float) $rows[0]->sisa_tagihan);
        $this->assertSame(2, (int) $rows[1]->id_keuangan);
        $this->assertSame(1500000.0, (float) $rows[1]->nominal_terbayar);
        $this->assertSame(2500000.0, (float) $rows[1]->sisa_tagihan);

        $serviceRepo = new class ($this->db) extends SiteplanUrgentRepository {
            public function getCashoutSubkonUrgent(int $idProyek, string $limitDate, int $groupId): array
            {
                return [];
            }
        };
        $service = new SiteplanUrgentService($serviceRepo);
        $summary = $service->getUrgentSummary(1, 3);

        $this->assertSame(2, $summary['total']);
        $this->assertCount(1, $summary['sections']['tagihan_overdue']['items']);
        $this->assertCount(1, $summary['sections']['tagihan_due']['items']);

        $dueItem = $summary['sections']['tagihan_due']['items'][0];
        $this->assertSame(2500000.0, $dueItem['sisa_tagihan']);
        $this->assertSame(1500000.0, $dueItem['nominal_terbayar']);
        $this->assertStringContainsString('Sisa Rp 2.500.000 (dari Rp 4.000.000)', $dueItem['description']);

        $keuRepo = new KeuanganRepository($this->db);
        $jatuhTempoRows = $keuRepo->getAllJatuhTempo(1);
        $jatuhTempoMkdtIds = array_map(static fn (object $row): int => (int) $row->id_mkdt, $jatuhTempoRows);
        $this->assertSame([201, 201, 201], $jatuhTempoMkdtIds);
    }

    public function testTagihanUrgentRemainsCompatibleWithoutAllocationTable(): void
    {
        $this->recreateSchema(false);
        $this->seedLocationHierarchy();

        $p = $this->db->getPrefix();
        $today = date('Y-m-d');
        $overdue = date('Y-m-d', strtotime('-2 days'));
        $limitDate = date('Y-m-d', strtotime('+7 days'));

        $this->db->query("INSERT INTO {$p}konsumen (id_konsumen, nama_konsumen, hp_konsumen, alamat_konsumen) VALUES
            (1, 'Konsumen Minimal', '08111', 'Alamat 1')");
        $this->db->query("INSERT INTO {$p}kavling (id_kavling, id_jalan, id_tipe, id_mkdt, no_kavling, harga_akhir) VALUES
            (1, 1, 1, 301, 'C-01', 1)");
        $this->db->query("INSERT INTO {$p}mkdt (id_mkdt, id_kavling, id_konsumen, id_proyek, status_mkdt, is_batal, is_lunas) VALUES
            (301, 1, 1, 1, 'Booking', 0, 0)");
        $this->db->query("INSERT INTO {$p}keuangan (id_keuangan, id_mkdt, berita_acara, jatuh_tempo_tgl, nominal, sudah_dibayar, is_void, status) VALUES
            (1, 301, 'UM Minimal', '{$overdue}', 3000000, 0, 0, 'UM')");

        $repo = new SiteplanUrgentRepository($this->db);

        $this->assertSame(1, $repo->countTagihanOverdue(1, $today));
        $rows = $repo->getTagihanUrgent(1, $limitDate);
        $this->assertCount(1, $rows);
        $this->assertSame(3000000.0, (float) $rows[0]->sisa_tagihan);
    }

    public function testLegacyPaymentSyncsAllocationAndSudahDibayarWhenBillIdsProvided(): void
    {
        $p = $this->db->getPrefix();
        $today = date('Y-m-d');
        $overdue = date('Y-m-d', strtotime('-2 days'));

        $this->db->query("INSERT INTO {$p}konsumen (id_konsumen, nama_konsumen, hp_konsumen, alamat_konsumen) VALUES
            (1, 'Konsumen Legacy', '08111', 'Alamat 1')");
        $this->db->query("INSERT INTO {$p}kavling (id_kavling, id_jalan, id_tipe, id_mkdt, no_kavling, harga_akhir) VALUES
            (1, 1, 1, 401, 'D-01', 1)");
        $this->db->query("INSERT INTO {$p}mkdt (id_mkdt, id_kavling, id_konsumen, id_proyek, status_mkdt, booking_paid, is_batal, is_lunas) VALUES
            (401, 1, 1, 1, 'Booking', 1, 0, 0)");
        $this->db->query("INSERT INTO {$p}keuangan (id_keuangan, id_mkdt, berita_acara, jatuh_tempo_tgl, nominal, sudah_dibayar, is_void, status) VALUES
            (11, 401, 'UM 1', '{$overdue}', 2000000, 0, 0, 'UM'),
            (12, 401, 'UM 2', '{$overdue}', 3000000, 0, 0, 'UM')");

        $legacyKeuangan = $this->createMock(LegacyKeuanganService::class);
        $legacyKeuangan->expects($this->once())
            ->method('synchronizeLunasStatus')
            ->with(401)
            ->willReturn(['is_lunas' => 0, 'changed' => false, 'total_tagihan' => 5000000.0, 'sudah_bayar' => 3500000.0]);

        $penagihanService = new PenagihanService(
            new PenagihanRepository($this->db),
            new BookingPaymentRepository($this->db),
            $legacyKeuangan,
            $this->createMock(FileAccessService::class),
            $this->createMock(Mpdf_lib::class),
            $this->createMock(NotifikasiService::class)
        );

        $result = $penagihanService->saveLegacyPayment([
            'id_kavling'         => 1,
            'id_mkdt'            => 401,
            'e'                  => '',
            'bt-berita_acara_um' => 'Bayar UM 1 + sebagian UM 2',
            'bt-bayar_tagihan_um'=> '3,500,000',
            'bt-tanggal_bayar_um'=> $today,
            'bt-for'             => ['11', '12'],
            'text_um'            => 'Uang Muka',
        ], 99);

        $this->assertTrue($result['success']);

        $keu11 = $this->db->table('keuangan')->where('id_keuangan', 11)->get()->getRow();
        $keu12 = $this->db->table('keuangan')->where('id_keuangan', 12)->get()->getRow();
        $this->assertSame(1, (int) $keu11->sudah_dibayar);
        $this->assertSame(0, (int) $keu12->sudah_dibayar);

        $urgentRepo = new SiteplanUrgentRepository($this->db);
        $urgentRows = $urgentRepo->getTagihanUrgent(1, date('Y-m-d', strtotime('+7 days')));
        $this->assertCount(1, $urgentRows);
        $this->assertSame(12, (int) $urgentRows[0]->id_keuangan);
        $this->assertSame(1500000.0, (float) $urgentRows[0]->sisa_tagihan);
    }

    public function testLegacyPaymentModeBbSyncsSudahDibayarWithoutAllocationTable(): void
    {
        $this->recreateSchema(false);
        $this->seedLocationHierarchy();

        $p = $this->db->getPrefix();
        $today = date('Y-m-d');
        $overdue = date('Y-m-d', strtotime('-2 days'));

        $this->db->query("INSERT INTO {$p}konsumen (id_konsumen, nama_konsumen, hp_konsumen, alamat_konsumen) VALUES
            (1, 'Konsumen BB', '08111', 'Alamat 1')");
        $this->db->query("INSERT INTO {$p}kavling (id_kavling, id_jalan, id_tipe, id_mkdt, no_kavling, harga_akhir) VALUES
            (1, 1, 1, 501, 'E-01', 1)");
        $this->db->query("INSERT INTO {$p}mkdt (id_mkdt, id_kavling, id_konsumen, id_proyek, status_mkdt, booking_paid, is_batal, is_lunas) VALUES
            (501, 1, 1, 1, 'Booking', 1, 0, 0)");
        $this->db->query("INSERT INTO {$p}keuangan (id_keuangan, id_mkdt, berita_acara, jatuh_tempo_tgl, nominal, sudah_dibayar, is_void, status) VALUES
            (21, 501, 'BB 1', '{$overdue}', 1000000, 0, 0, 'BB'),
            (22, 501, 'BB 2', '{$overdue}', 2000000, 0, 0, 'BB')");

        $legacyKeuangan = $this->createMock(LegacyKeuanganService::class);
        $legacyKeuangan->expects($this->once())
            ->method('synchronizeLunasStatus')
            ->with(501)
            ->willReturn(['is_lunas' => 0, 'changed' => false, 'total_tagihan' => 3000000.0, 'sudah_bayar' => 1500000.0]);

        $penagihanService = new PenagihanService(
            new PenagihanRepository($this->db),
            new BookingPaymentRepository($this->db),
            $legacyKeuangan,
            $this->createMock(FileAccessService::class),
            $this->createMock(Mpdf_lib::class),
            $this->createMock(NotifikasiService::class)
        );

        $result = $penagihanService->saveLegacyPayment([
            'id_kavling'          => 1,
            'id_mkdt'             => 501,
            'e'                   => 'bb',
            'bt-berita_acara_bb'  => 'Bayar BB 1 + parsial BB 2',
            'bt-bayar_tagihan_bb' => '1500000',
            'bt-tanggal_bayar_bb' => $today,
            'bt-for_bb'           => ['21', '22'],
            'text_bb'             => 'Biaya Tambahan',
        ], 99);

        $this->assertTrue($result['success']);

        $keu21 = $this->db->table('keuangan')->where('id_keuangan', 21)->get()->getRow();
        $keu22 = $this->db->table('keuangan')->where('id_keuangan', 22)->get()->getRow();
        $this->assertSame(1, (int) $keu21->sudah_dibayar);
        $this->assertSame(0, (int) $keu22->sudah_dibayar);
    }

    private function recreateSchema(bool $withAllocationTables): void
    {
        $p = $this->db->getPrefix();

        foreach ([
            'log_pembayaran_tagihan',
            'log_pembayaran',
            'keuangan',
            'mkdt',
            'kavling',
            'hargajual',
            'tipe',
            'jalan',
            'cluster',
            'proyek',
            'konsumen',
        ] as $table) {
            $this->db->query("DROP TABLE IF EXISTS {$p}{$table}");
        }

        $this->db->query("CREATE TABLE {$p}proyek (
            id_proyek INTEGER PRIMARY KEY,
            nama_proyek TEXT NOT NULL
        )");

        $this->db->query("CREATE TABLE {$p}cluster (
            id_cluster INTEGER PRIMARY KEY,
            id_proyek INTEGER NOT NULL,
            nama_cluster TEXT NOT NULL
        )");

        $this->db->query("CREATE TABLE {$p}jalan (
            id_jalan INTEGER PRIMARY KEY,
            id_cluster INTEGER NOT NULL,
            nama_jalan TEXT NOT NULL
        )");

        $this->db->query("CREATE TABLE {$p}tipe (
            id_tipe INTEGER PRIMARY KEY,
            no_tipe_rumah TEXT,
            tipe_rumah TEXT,
            id_gambar_kerja INTEGER
        )");

        $this->db->query("CREATE TABLE {$p}hargajual (
            id INTEGER PRIMARY KEY,
            id_tipe TEXT
        )");

        $this->db->query("CREATE TABLE {$p}konsumen (
            id_konsumen INTEGER PRIMARY KEY,
            nama_konsumen TEXT NOT NULL,
            hp_konsumen TEXT,
            alamat_konsumen TEXT
        )");

        $this->db->query("CREATE TABLE {$p}kavling (
            id_kavling INTEGER PRIMARY KEY,
            id_jalan INTEGER NOT NULL,
            id_tipe INTEGER,
            id_mkdt INTEGER,
            no_kavling TEXT NOT NULL,
            harga_akhir INTEGER
        )");

        $this->db->query("CREATE TABLE {$p}mkdt (
            id_mkdt INTEGER PRIMARY KEY,
            id_kavling INTEGER NOT NULL,
            id_konsumen INTEGER,
            id_proyek INTEGER,
            status_mkdt TEXT,
            booking_paid INTEGER DEFAULT 0,
            akad INTEGER DEFAULT 0,
            akad_tgl TEXT,
            akad_indent INTEGER DEFAULT 0,
            akad_indent_tgl TEXT,
            is_ajb TEXT,
            is_batal INTEGER DEFAULT 0,
            is_lunas INTEGER DEFAULT 0,
            sp3k_tgl_exp TEXT,
            rencana_akad_tgl TEXT,
            refund_paid INTEGER DEFAULT 0,
            refund REAL DEFAULT 0,
            refund_tgl TEXT,
            updated_at TEXT
        )");

        $this->db->query("CREATE TABLE {$p}keuangan (
            id_keuangan INTEGER PRIMARY KEY AUTOINCREMENT,
            id_mkdt INTEGER NOT NULL,
            berita_acara TEXT NOT NULL,
            jatuh_tempo_tgl TEXT,
            nominal REAL NOT NULL DEFAULT 0,
            keterangan TEXT,
            sudah_dibayar INTEGER NOT NULL DEFAULT 0,
            is_void INTEGER NOT NULL DEFAULT 0,
            status TEXT DEFAULT 'UM'
        )");

        $this->db->query("CREATE TABLE {$p}log_pembayaran (
            id_pembayaran INTEGER PRIMARY KEY AUTOINCREMENT,
            id_mkdt INTEGER NOT NULL,
            id_keuangan TEXT,
            nominal REAL NOT NULL DEFAULT 0,
            tanggal_bayar TEXT,
            payment_type TEXT,
            keterangan TEXT,
            is_deleted INTEGER NOT NULL DEFAULT 0,
            add_by INTEGER,
            edit_by INTEGER,
            created_at TEXT,
            updated_at TEXT
        )");

        if ($withAllocationTables) {
            $this->db->query("CREATE TABLE {$p}log_pembayaran_tagihan (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_pembayaran INTEGER NOT NULL,
                id_keuangan INTEGER NOT NULL,
                id_mkdt INTEGER NOT NULL,
                nominal_alokasi REAL NOT NULL DEFAULT 0,
                is_auto INTEGER NOT NULL DEFAULT 1,
                urutan INTEGER NOT NULL DEFAULT 1,
                add_by INTEGER,
                created_at TEXT,
                updated_at TEXT
            )");
        }

        $this->db->resetDataCache();
    }

    private function seedLocationHierarchy(): void
    {
        $p = $this->db->getPrefix();
        $this->db->query("INSERT INTO {$p}proyek (id_proyek, nama_proyek) VALUES (1, 'Proyek Uji')");
        $this->db->query("INSERT INTO {$p}cluster (id_cluster, id_proyek, nama_cluster) VALUES (1, 1, 'Cluster Melati')");
        $this->db->query("INSERT INTO {$p}jalan (id_jalan, id_cluster, nama_jalan) VALUES (1, 1, 'Jl. Mawar')");
        $this->db->query("INSERT INTO {$p}tipe (id_tipe, no_tipe_rumah, tipe_rumah) VALUES (1, '36', '36/72')");
        $this->db->query("INSERT INTO {$p}hargajual (id, id_tipe) VALUES (1, '36')");
    }
}

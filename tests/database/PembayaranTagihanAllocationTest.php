<?php

use App\Controllers\Api\Keuangan\PembayaranController;
use App\Database\Migrations\CreateLogPembayaranTagihanTable;
use App\Enums\NotificationEvent;
use App\Repositories\Keuangan\LogPembayaranTagihanRepository;
use App\Services\Keuangan\KeuanganService;
use App\Services\Keuangan\PembayaranService;
use App\Services\Keuangan\TagihanAllocationService;
use App\Services\Notifikasi\NotifikasiService;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Database;
use Config\Services;

require_once APPPATH . 'Database/Migrations/2026-11-29-000001_CreateLogPembayaranTagihanTable.php';

final class PembayaranTagihanAllocationTest extends CIUnitTestCase
{
    protected $db;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = Database::connect('tests', true);
        $p = $this->db->getPrefix();

        foreach ([
            'log_pembayaran_tagihan',
            'log_pembayaran_detail',
            'log_pembayaran',
            'finance_ledger',
            'mkdt_payment_summary',
            'mkdt_booking_payment',
            'keuangan_item_list',
            'keuangan',
            'mkdt',
            'kavling',
            'jalan',
            'cluster',
            'konsumen',
            'users',
        ] as $table) {
            $this->db->query("DROP TABLE IF EXISTS {$p}{$table}");
        }

        $this->db->query("CREATE TABLE {$p}users (
            id INTEGER PRIMARY KEY,
            username TEXT
        )");

        $this->db->query("CREATE TABLE {$p}konsumen (
            id_konsumen INTEGER PRIMARY KEY,
            nama_konsumen TEXT NOT NULL
        )");

        $this->db->query("CREATE TABLE {$p}cluster (
            id_cluster INTEGER PRIMARY KEY,
            id_proyek INTEGER NOT NULL,
            nama_cluster TEXT
        )");

        $this->db->query("CREATE TABLE {$p}jalan (
            id_jalan INTEGER PRIMARY KEY,
            id_cluster INTEGER NOT NULL,
            nama_jalan TEXT
        )");

        $this->db->query("CREATE TABLE {$p}kavling (
            id_kavling INTEGER PRIMARY KEY,
            id_jalan INTEGER NOT NULL,
            id_mkdt INTEGER,
            no_kavling TEXT NOT NULL
        )");

        $this->db->query("CREATE TABLE {$p}mkdt (
            id_mkdt INTEGER PRIMARY KEY,
            id_kavling INTEGER,
            id_konsumen INTEGER,
            id_proyek INTEGER,
            no_nup TEXT,
            booking_fee REAL DEFAULT 0,
            booking_tgl TEXT,
            status_mkdt TEXT DEFAULT 'Booking',
            is_batal INTEGER DEFAULT 0,
            refund_paid INTEGER DEFAULT 0,
            is_lunas INTEGER NOT NULL DEFAULT 0,
            harga_uang_muka REAL DEFAULT 0,
            harga_diskon_uang_muka REAL DEFAULT 0,
            harga_sbum REAL DEFAULT 0,
            harga_administrasi REAL DEFAULT 0,
            harga_bphtb REAL DEFAULT 0,
            harga_biaya_proses REAL DEFAULT 0,
            harga_ppn REAL DEFAULT 0,
            harga_penambahan REAL DEFAULT 0,
            harga_penambahan_tanah REAL DEFAULT 0,
            harga_penambahan_um REAL DEFAULT 0,
            harga_kpr REAL DEFAULT 0,
            harga_kpr_acc REAL DEFAULT 0,
            harga_allin REAL DEFAULT 0,
            is_allin INTEGER DEFAULT 0
        )");

        $this->db->query("CREATE TABLE {$p}keuangan (
            id_keuangan INTEGER PRIMARY KEY AUTOINCREMENT,
            id_mkdt INTEGER NOT NULL,
            berita_acara TEXT NOT NULL,
            jatuh_tempo_tgl TEXT NOT NULL,
            nominal REAL NOT NULL,
            keterangan TEXT,
            sudah_dibayar INTEGER NOT NULL DEFAULT 0,
            st TEXT,
            status TEXT DEFAULT 'UM',
            is_void INTEGER NOT NULL DEFAULT 0,
            void_reason TEXT,
            add_by INTEGER,
            edit_by INTEGER,
            created_at TEXT,
            updated_at TEXT
        )");

        $this->db->query("CREATE TABLE {$p}log_pembayaran (
            id_pembayaran INTEGER PRIMARY KEY AUTOINCREMENT,
            id_mkdt INTEGER NOT NULL,
            id_keuangan TEXT,
            nominal REAL NOT NULL,
            tanggal_bayar TEXT NOT NULL,
            payment_type TEXT,
            keterangan TEXT,
            st TEXT,
            is_deleted INTEGER NOT NULL DEFAULT 0,
            deleted_at TEXT,
            deleted_by INTEGER,
            add_by INTEGER,
            edit_by INTEGER,
            created_at TEXT,
            updated_at TEXT
        )");

        $this->db->query("CREATE TABLE {$p}log_pembayaran_detail (
            id_pembayaran_detail INTEGER PRIMARY KEY AUTOINCREMENT,
            id_pembayaran INTEGER NOT NULL,
            id_keuangan_item_list INTEGER NOT NULL,
            nominal REAL NOT NULL,
            booking_is_installment INTEGER NOT NULL DEFAULT 0,
            add_by INTEGER,
            edit_by INTEGER,
            created_at TEXT,
            updated_at TEXT
        )");

        $this->db->query("CREATE TABLE {$p}mkdt_booking_payment (
            id_mkdt INTEGER PRIMARY KEY,
            id_pembayaran INTEGER,
            verified_by INTEGER,
            verified_at TEXT,
            replaces_payment_ids TEXT,
            created_at TEXT,
            updated_at TEXT
        )");

        $this->db->query("CREATE TABLE {$p}mkdt_payment_summary (
            id_mkdt INTEGER PRIMARY KEY,
            total_um REAL DEFAULT 0,
            total_bb REAL DEFAULT 0,
            total_adm REAL DEFAULT 0,
            total_booking REAL DEFAULT 0,
            updated_at TEXT
        )");

        $this->db->query("CREATE TABLE {$p}finance_ledger (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            direction TEXT,
            source_type TEXT,
            source_id INTEGER,
            source_detail_id INTEGER,
            id_mkdt INTEGER,
            id_kavling INTEGER,
            id_proyek INTEGER,
            nominal REAL,
            tanggal_transaksi TEXT,
            label TEXT,
            keterangan TEXT,
            status TEXT,
            is_deleted INTEGER DEFAULT 0,
            deleted_at TEXT,
            deleted_by INTEGER,
            add_by INTEGER,
            created_at TEXT,
            edit_by INTEGER,
            updated_at TEXT
        )");

        $this->db->query("CREATE TABLE {$p}keuangan_item_list (
            id_keuangan_item_list INTEGER PRIMARY KEY,
            item TEXT NOT NULL,
            kategori TEXT NOT NULL,
            deleted_at TEXT
        )");

        $this->db->table('keuangan_item_list')->insertBatch([
            ['id_keuangan_item_list' => 1, 'item' => 'Booking', 'kategori' => 'BO'],
            ['id_keuangan_item_list' => 2, 'item' => 'Uang Muka', 'kategori' => 'UM'],
            ['id_keuangan_item_list' => 9, 'item' => 'Turun KPR', 'kategori' => 'BB'],
        ]);

        $this->db->resetDataCache();

        // Buat tabel log_pembayaran_tagihan lewat migration resmi
        $migration = new CreateLogPembayaranTagihanTable(Database::forge($this->db));
        $migration->up();
        $this->db->resetDataCache();
    }

    protected function tearDown(): void
    {
        $this->db->resetDataCache();
        parent::tearDown();
    }

    public function testAutoFifoAcrossMultipleInstallments(): void
    {
        $this->db->table('mkdt')->insert(['id_mkdt' => 1]);
        $this->db->table('keuangan')->insertBatch([
            ['id_keuangan' => 1, 'id_mkdt' => 1, 'berita_acara' => 'Angsuran 1', 'jatuh_tempo_tgl' => '2026-01-10', 'nominal' => 5000000, 'sudah_dibayar' => 0, 'is_void' => 0],
            ['id_keuangan' => 2, 'id_mkdt' => 1, 'berita_acara' => 'Angsuran 2', 'jatuh_tempo_tgl' => '2026-02-10', 'nominal' => 5000000, 'sudah_dibayar' => 0, 'is_void' => 0],
            ['id_keuangan' => 3, 'id_mkdt' => 1, 'berita_acara' => 'Angsuran 3', 'jatuh_tempo_tgl' => '2026-03-10', 'nominal' => 5000000, 'sudah_dibayar' => 0, 'is_void' => 0],
        ]);
        $this->db->table('log_pembayaran')->insert([
            'id_pembayaran' => 101,
            'id_mkdt'       => 1,
            'nominal'       => 8000000,
            'tanggal_bayar' => '2026-01-11',
            'payment_type'  => 'Uang Muka',
            'is_deleted'    => 0,
        ]);

        $service = new TagihanAllocationService($this->db);
        $allocations = $service->resolveAllocations(1, 8000000);

        $this->assertCount(2, $allocations);
        $this->assertSame(1, $allocations[0]['id_keuangan']);
        $this->assertSame(5000000.0, $allocations[0]['nominal_alokasi']);
        $this->assertSame(1, $allocations[0]['is_auto']);
        $this->assertSame(2, $allocations[1]['id_keuangan']);
        $this->assertSame(3000000.0, $allocations[1]['nominal_alokasi']);

        $service->persistAllocations(101, 1, $allocations, 7);

        $balances = $service->getTagihanWithBalances(1);
        $this->assertSame('lunas', $balances[0]['status_bayar']);
        $this->assertSame(1, $balances[0]['sudah_dibayar']);
        $this->assertSame(0.0, $balances[0]['sisa_tagihan']);

        $this->assertSame('parsial', $balances[1]['status_bayar']);
        $this->assertSame(0, $balances[1]['sudah_dibayar']);
        $this->assertSame(3000000.0, $balances[1]['nominal_terbayar']);
        $this->assertSame(2000000.0, $balances[1]['sisa_tagihan']);

        $this->assertSame('belum', $balances[2]['status_bayar']);
        $this->assertSame(0, $balances[2]['sudah_dibayar']);
        $this->assertSame(5000000.0, $balances[2]['sisa_tagihan']);
    }

    public function testPartialInstallmentsCompleteBillAndBatchQueries(): void
    {
        $this->db->table('mkdt')->insert(['id_mkdt' => 2]);
        $this->db->table('keuangan')->insert([
            'id_keuangan'     => 21,
            'id_mkdt'         => 2,
            'berita_acara'    => 'Angsuran 1',
            'jatuh_tempo_tgl' => '2026-01-15',
            'nominal'         => 3000000,
            'sudah_dibayar'   => 0,
            'is_void'         => 0,
        ]);
        $this->db->table('log_pembayaran')->insertBatch([
            ['id_pembayaran' => 201, 'id_mkdt' => 2, 'nominal' => 1000000, 'tanggal_bayar' => '2026-01-10', 'payment_type' => 'UM', 'is_deleted' => 0],
            ['id_pembayaran' => 202, 'id_mkdt' => 2, 'nominal' => 2000000, 'tanggal_bayar' => '2026-01-20', 'payment_type' => 'UM', 'is_deleted' => 0],
        ]);

        $service = new TagihanAllocationService($this->db);
        $repo = new LogPembayaranTagihanRepository($this->db);

        $a1 = $service->resolveAllocations(2, 1000000);
        $service->persistAllocations(201, 2, $a1, 1);

        $mid = $service->getTagihanWithBalances(2);
        $this->assertSame('parsial', $mid[0]['status_bayar']);
        $this->assertSame(0, $mid[0]['sudah_dibayar']);
        $this->assertSame(2000000.0, $mid[0]['sisa_tagihan']);

        $a2 = $service->resolveAllocations(2, 2000000);
        $service->persistAllocations(202, 2, $a2, 1);

        $final = $service->getTagihanWithBalances(2);
        $this->assertSame('lunas', $final[0]['status_bayar']);
        $this->assertSame(1, $final[0]['sudah_dibayar']);
        $this->assertSame(0.0, $final[0]['sisa_tagihan']);

        $paidBatch = $repo->getPaidByKeuanganIds([21, 999]);
        $this->assertSame([21 => 3000000.0], $paidBatch);

        $allocBatch = $repo->getAllocationsByPaymentIds([201, 202]);
        $this->assertCount(1, $allocBatch[201]);
        $this->assertSame('Angsuran 1', $allocBatch[201][0]['berita_acara']);
        $this->assertSame(1000000.0, $allocBatch[201][0]['nominal_alokasi']);
        $this->assertSame(2000000.0, $allocBatch[202][0]['nominal_alokasi']);
    }

    public function testManualOverridePrioritizesTurunKprWithSameDueDate(): void
    {
        $this->db->table('mkdt')->insert(['id_mkdt' => 3]);
        $this->db->table('keuangan')->insertBatch([
            ['id_keuangan' => 31, 'id_mkdt' => 3, 'berita_acara' => 'Angsuran 1', 'jatuh_tempo_tgl' => '2026-04-10', 'nominal' => 5000000, 'sudah_dibayar' => 0, 'is_void' => 0],
            ['id_keuangan' => 32, 'id_mkdt' => 3, 'berita_acara' => 'Turun KPR', 'jatuh_tempo_tgl' => '2026-04-10', 'nominal' => 3000000, 'sudah_dibayar' => 0, 'is_void' => 0],
        ]);
        $this->db->table('log_pembayaran')->insertBatch([
            ['id_pembayaran' => 301, 'id_mkdt' => 3, 'nominal' => 3000000, 'tanggal_bayar' => '2026-04-10', 'payment_type' => 'Turun KPR', 'is_deleted' => 0],
            ['id_pembayaran' => 302, 'id_mkdt' => 3, 'nominal' => 2000000, 'tanggal_bayar' => '2026-04-12', 'payment_type' => 'Uang Muka', 'is_deleted' => 0],
        ]);

        $service = new TagihanAllocationService($this->db);

        // Manual override memilih Turun KPR (id=32) meskipun Angsuran 1 (id=31) jatuh temponya sama & ID lebih kecil
        $manual = $service->resolveAllocations(
            3,
            3000000,
            [['id_keuangan' => 32, 'nominal_alokasi' => '3,000,000']],
            [],
            'manual'
        );

        $this->assertCount(1, $manual);
        $this->assertSame(32, $manual[0]['id_keuangan']);
        $this->assertSame('Turun KPR', $manual[0]['berita_acara']);
        $this->assertSame(3000000.0, $manual[0]['nominal_alokasi']);
        $this->assertSame(0, $manual[0]['is_auto']);

        $service->persistAllocations(301, 3, $manual, 5);

        $balances = $service->getTagihanWithBalances(3);
        $this->assertSame('belum', $balances[0]['status_bayar']);
        $this->assertSame(0, $balances[0]['sudah_dibayar']);
        $this->assertSame('lunas', $balances[1]['status_bayar']);
        $this->assertSame(1, $balances[1]['sudah_dibayar']);

        // Auto mode dengan preferredIds juga memprioritaskan preferred ID terlebih dahulu
        $autoPreferred = $service->resolveAllocations(3, 2000000, [], [32, 31], 'auto');
        $this->assertCount(1, $autoPreferred);
        $this->assertSame(31, $autoPreferred[0]['id_keuangan']);
        $this->assertSame(2000000.0, $autoPreferred[0]['nominal_alokasi']);
    }

    public function testValidationRejectsInvalidManualAndOverpaymentInputs(): void
    {
        $this->db->table('mkdt')->insertBatch([
            ['id_mkdt' => 4],
            ['id_mkdt' => 5],
        ]);
        $this->db->table('keuangan')->insertBatch([
            ['id_keuangan' => 41, 'id_mkdt' => 4, 'berita_acara' => 'Angsuran 1', 'jatuh_tempo_tgl' => '2026-05-01', 'nominal' => 2000000, 'sudah_dibayar' => 0, 'is_void' => 0],
            ['id_keuangan' => 42, 'id_mkdt' => 4, 'berita_acara' => 'Angsuran Void', 'jatuh_tempo_tgl' => '2026-05-02', 'nominal' => 2000000, 'sudah_dibayar' => 0, 'is_void' => 1],
            ['id_keuangan' => 51, 'id_mkdt' => 5, 'berita_acara' => 'Angsuran MKDT Lain', 'jatuh_tempo_tgl' => '2026-05-01', 'nominal' => 5000000, 'sudah_dibayar' => 0, 'is_void' => 0],
        ]);

        $service = new TagihanAllocationService($this->db);

        // 1. Nominal melebihi total sisa tagihan aktif
        try {
            $service->resolveAllocations(4, 2500000);
            $this->fail('Nominal melebihi sisa tagihan harus ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('melebihi total sisa tagihan', $e->getMessage());
        }

        // 2. Manual allocation duplikat
        try {
            $service->resolveAllocations(4, 1000000, [
                ['id_keuangan' => 41, 'nominal_alokasi' => 500000],
                ['id_keuangan' => 41, 'nominal_alokasi' => 500000],
            ], [], 'manual');
            $this->fail('Tagihan duplikat harus ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('lebih dari sekali', $e->getMessage());
        }

        // 3. Tagihan milik MKDT lain
        try {
            $service->resolveAllocations(4, 1000000, [
                ['id_keuangan' => 51, 'nominal_alokasi' => 1000000],
            ], [], 'manual');
            $this->fail('Tagihan MKDT lain harus ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('tidak ditemukan, sudah void, atau bukan milik', $e->getMessage());
        }

        // 4. Tagihan void
        try {
            $service->resolveAllocations(4, 1000000, [
                ['id_keuangan' => 42, 'nominal_alokasi' => 1000000],
            ], [], 'manual');
            $this->fail('Tagihan void harus ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('sudah void', $e->getMessage());
        }

        // 5. Total manual != nominal bayar
        try {
            $service->resolveAllocations(4, 1500000, [
                ['id_keuangan' => 41, 'nominal_alokasi' => 1000000],
            ], [], 'manual');
            $this->fail('Selisih total alokasi manual harus ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('harus sama dengan nominal pembayaran', $e->getMessage());
        }
    }

    public function testRemoveAllocationsRevertsSudahDibayarAndUnlocksKeuangan(): void
    {
        $this->db->table('mkdt')->insert(['id_mkdt' => 6]);
        $this->db->table('keuangan')->insert([
            'id_keuangan'     => 61,
            'id_mkdt'         => 6,
            'berita_acara'    => 'Angsuran 1',
            'jatuh_tempo_tgl' => '2026-06-01',
            'nominal'         => 4000000,
            'sudah_dibayar'   => 0,
            'is_void'         => 0,
        ]);
        $this->db->table('log_pembayaran')->insert([
            'id_pembayaran' => 601,
            'id_mkdt'       => 6,
            'nominal'       => 4000000,
            'tanggal_bayar' => '2026-06-01',
            'payment_type'  => 'Uang Muka',
            'is_deleted'    => 0,
        ]);

        $service = new TagihanAllocationService($this->db);

        // Sebelum ada alokasi, tagihan boleh diubah
        $service->assertKeuanganMutable(61);

        $allocs = $service->resolveAllocations(6, 4000000);
        $service->persistAllocations(601, 6, $allocs, 2);

        $paidRow = $this->db->table('keuangan')->where('id_keuangan', 61)->get()->getRowArray();
        $this->assertSame(1, (int) $paidRow['sudah_dibayar']);

        // Saat sudah punya alokasi aktif, edit/void harus ditolak
        try {
            $service->assertKeuanganMutable(61);
            $this->fail('Tagihan yang sudah punya alokasi aktif tidak boleh diubah/void.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('alokasi pembayaran aktif', $e->getMessage());
        }

        // Hapus alokasi saat pembayaran di-void/hapus
        $this->db->table('log_pembayaran')->where('id_pembayaran', 601)->update(['is_deleted' => 1]);
        $service->removeAllocationsByPembayaran(601, 6);

        $revertedRow = $this->db->table('keuangan')->where('id_keuangan', 61)->get()->getRowArray();
        $this->assertSame(0, (int) $revertedRow['sudah_dibayar']);

        $balances = $service->getTagihanWithBalances(6);
        $this->assertSame('belum', $balances[0]['status_bayar']);
        $this->assertSame(4000000.0, $balances[0]['sisa_tagihan']);

        // Sekarang boleh diubah/void kembali
        $service->assertKeuanganMutable(61);
    }

    public function testMigrationBackfillExcludesBoAndRefundAndIsIdempotentAndGuarded(): void
    {
        $p = $this->db->getPrefix();
        $this->db->query("DROP TABLE IF EXISTS {$p}log_pembayaran_tagihan");
        $this->db->resetDataCache();

        $this->db->table('mkdt')->insert(['id_mkdt' => 7]);
        $this->db->table('keuangan')->insertBatch([
            ['id_keuangan' => 701, 'id_mkdt' => 7, 'berita_acara' => 'Angsuran 1', 'jatuh_tempo_tgl' => '2026-01-10', 'nominal' => 5000000, 'sudah_dibayar' => 0, 'is_void' => 0],
            ['id_keuangan' => 702, 'id_mkdt' => 7, 'berita_acara' => 'Turun KPR', 'jatuh_tempo_tgl' => '2026-02-10', 'nominal' => 3000000, 'sudah_dibayar' => 0, 'is_void' => 0],
            ['id_keuangan' => 703, 'id_mkdt' => 7, 'berita_acara' => 'Angsuran 2', 'jatuh_tempo_tgl' => '2026-03-10', 'nominal' => 5000000, 'sudah_dibayar' => 1, 'is_void' => 0],
        ]);

        // Guard compatibility sebelum tabel log_pembayaran_tagihan ada
        $repo = new LogPembayaranTagihanRepository($this->db);
        $this->assertSame([], $repo->getPaidByKeuanganMapByMkdt(7));
        $this->assertSame([], $repo->getPaidByKeuanganIds([701, 702]));
        $this->assertSame([], $repo->getAllocationsByPaymentIds([7001]));
        $this->assertFalse($repo->hasAllocationsForKeuangan(701));
        $this->assertCount(3, $repo->getActiveTagihanByMkdt(7));

        // Seed pembayaran historis
        $this->db->table('log_pembayaran')->insertBatch([
            // Separate Booking (BO + booking_is_installment = 0) -> harus diabaikan
            ['id_pembayaran' => 7001, 'id_mkdt' => 7, 'id_keuangan' => '', 'nominal' => 1500000, 'tanggal_bayar' => '2026-01-01', 'payment_type' => 'Booking', 'is_deleted' => 0, 'add_by' => 1],
            // Legacy Booking tanpa detail -> harus diabaikan
            ['id_pembayaran' => 7002, 'id_mkdt' => 7, 'id_keuangan' => '', 'nominal' => 500000, 'tanggal_bayar' => '2026-01-02', 'payment_type' => 'Booking;', 'is_deleted' => 0, 'add_by' => 1],
            // Refund -> harus diabaikan
            ['id_pembayaran' => 7003, 'id_mkdt' => 7, 'id_keuangan' => '', 'nominal' => 1000000, 'tanggal_bayar' => '2026-01-03', 'payment_type' => 'Refund;', 'is_deleted' => 0, 'add_by' => 1],
            // Deleted -> harus diabaikan
            ['id_pembayaran' => 7004, 'id_mkdt' => 7, 'id_keuangan' => '', 'nominal' => 5000000, 'tanggal_bayar' => '2026-01-04', 'payment_type' => 'Uang Muka', 'is_deleted' => 1, 'add_by' => 1],
            // Promo Booking (BO + booking_is_installment = 1) tanpa id_keuangan -> masuk FIFO ke 701 (1jt)
            ['id_pembayaran' => 7005, 'id_mkdt' => 7, 'id_keuangan' => '', 'nominal' => 1000000, 'tanggal_bayar' => '2026-01-05', 'payment_type' => 'Booking', 'is_deleted' => 0, 'add_by' => 1],
            // Pembayaran spesifik ke 702; nominal 4jt -> 3jt ke 702 (lunas), sisa 1jt melimpah FIFO ke 701
            ['id_pembayaran' => 7006, 'id_mkdt' => 7, 'id_keuangan' => '702;', 'nominal' => 4000000, 'tanggal_bayar' => '2026-01-06', 'payment_type' => 'Turun KPR;', 'is_deleted' => 0, 'add_by' => 1],
            // Pembayaran FIFO 3jt tanpa id_keuangan -> menutup sisa 701 (total 701 menjadi 5jt = lunas)
            ['id_pembayaran' => 7007, 'id_mkdt' => 7, 'id_keuangan' => '', 'nominal' => 3000000, 'tanggal_bayar' => '2026-01-07', 'payment_type' => 'Uang Muka;', 'is_deleted' => 0, 'add_by' => 1],
        ]);
        $this->db->table('log_pembayaran_detail')->insertBatch([
            ['id_pembayaran_detail' => 1, 'id_pembayaran' => 7001, 'id_keuangan_item_list' => 1, 'nominal' => 1500000, 'booking_is_installment' => 0],
            ['id_pembayaran_detail' => 2, 'id_pembayaran' => 7005, 'id_keuangan_item_list' => 1, 'nominal' => 1000000, 'booking_is_installment' => 1],
            ['id_pembayaran_detail' => 3, 'id_pembayaran' => 7006, 'id_keuangan_item_list' => 9, 'nominal' => 4000000, 'booking_is_installment' => 0],
            ['id_pembayaran_detail' => 4, 'id_pembayaran' => 7007, 'id_keuangan_item_list' => 2, 'nominal' => 3000000, 'booking_is_installment' => 0],
        ]);

        // Jalankan migration up() dua kali untuk uji idempotensi
        $migration = new CreateLogPembayaranTagihanTable(Database::forge($this->db));
        $migration->up();
        $migration->up();
        $this->db->resetDataCache();

        $allocRows = $this->db->table('log_pembayaran_tagihan')
            ->orderBy('id_pembayaran', 'ASC')
            ->orderBy('urutan', 'ASC')
            ->get()
            ->getResultArray();

        $this->assertCount(4, $allocRows);

        // 7005 -> 701 (1jt, is_auto=1)
        $this->assertSame(7005, (int) $allocRows[0]['id_pembayaran']);
        $this->assertSame(701, (int) $allocRows[0]['id_keuangan']);
        $this->assertSame(1000000.0, (float) $allocRows[0]['nominal_alokasi']);
        $this->assertSame(1, (int) $allocRows[0]['is_auto']);

        // 7006 -> 702 (3jt, is_auto=0), overflow -> 701 (1jt, is_auto=0)
        $this->assertSame(7006, (int) $allocRows[1]['id_pembayaran']);
        $this->assertSame(702, (int) $allocRows[1]['id_keuangan']);
        $this->assertSame(3000000.0, (float) $allocRows[1]['nominal_alokasi']);
        $this->assertSame(0, (int) $allocRows[1]['is_auto']);

        $this->assertSame(7006, (int) $allocRows[2]['id_pembayaran']);
        $this->assertSame(701, (int) $allocRows[2]['id_keuangan']);
        $this->assertSame(1000000.0, (float) $allocRows[2]['nominal_alokasi']);

        // 7007 -> 701 (3jt, is_auto=1)
        $this->assertSame(7007, (int) $allocRows[3]['id_pembayaran']);
        $this->assertSame(701, (int) $allocRows[3]['id_keuangan']);
        $this->assertSame(3000000.0, (float) $allocRows[3]['nominal_alokasi']);
        $this->assertSame(1, (int) $allocRows[3]['is_auto']);

        // Sinkronisasi sudah_dibayar dua arah: 701 & 702 menjadi 1, 703 yang salah tercentang menjadi 0
        $keuanganRows = $this->db->table('keuangan')
            ->select('id_keuangan, sudah_dibayar')
            ->orderBy('id_keuangan', 'ASC')
            ->get()
            ->getResultArray();

        $this->assertEquals([
            ['id_keuangan' => 701, 'sudah_dibayar' => 1],
            ['id_keuangan' => 702, 'sudah_dibayar' => 1],
            ['id_keuangan' => 703, 'sudah_dibayar' => 0],
        ], $keuanganRows);

        $indexes = $this->db->getIndexData('log_pembayaran_tagihan');
        $this->assertArrayHasKey('uniq_lpt_pembayaran_keuangan', $indexes);
        $this->assertArrayHasKey('idx_lpt_mkdt_keuangan', $indexes);
    }

    public function testPembayaranServiceSimpanAutoFifoPartialAndRemoveLp(): void
    {
        $this->db->table('users')->insert(['id' => 1, 'username' => 'keuangan']);
        $this->db->table('mkdt')->insert([
            'id_mkdt'         => 10,
            'harga_uang_muka' => 15000000,
        ]);
        $this->db->table('keuangan')->insertBatch([
            ['id_keuangan' => 101, 'id_mkdt' => 10, 'berita_acara' => 'Angsuran 1', 'jatuh_tempo_tgl' => '2026-01-10', 'nominal' => 5000000, 'sudah_dibayar' => 0, 'status' => 'UM', 'is_void' => 0, 'add_by' => 1],
            ['id_keuangan' => 102, 'id_mkdt' => 10, 'berita_acara' => 'Angsuran 2', 'jatuh_tempo_tgl' => '2026-02-10', 'nominal' => 5000000, 'sudah_dibayar' => 0, 'status' => 'UM', 'is_void' => 0, 'add_by' => 1],
            ['id_keuangan' => 103, 'id_mkdt' => 10, 'berita_acara' => 'Angsuran 3', 'jatuh_tempo_tgl' => '2026-03-10', 'nominal' => 5000000, 'sudah_dibayar' => 0, 'status' => 'UM', 'is_void' => 0, 'add_by' => 1],
        ]);

        $pembayaranService = new PembayaranService(null, $this->db);
        $keuanganService = new KeuanganService($this->db);

        $saveResult = $pembayaranService->simpan([
            'id_mkdt'             => 10,
            'bt-bayar_tagihan_um' => '8,000,000',
            'bt-tanggal_bayar_um' => '2026-01-15',
            'bt-berita_acara_um'  => 'Pembayaran UM tahap 1',
            'nominal-2'           => '8,000,000',
            'allocation_mode'     => 'auto',
        ]);

        $this->assertTrue($saveResult['status']);
        $idPembayaran = (int) ($saveResult['id_pembayaran'] ?? 0);
        $this->assertGreaterThan(0, $idPembayaran);
        $this->assertCount(2, $saveResult['tagihan_allocations']);
        $this->assertSame(101, $saveResult['tagihan_allocations'][0]['id_keuangan']);
        $this->assertSame(5000000.0, $saveResult['tagihan_allocations'][0]['nominal_alokasi']);
        $this->assertSame(102, $saveResult['tagihan_allocations'][1]['id_keuangan']);
        $this->assertSame(3000000.0, $saveResult['tagihan_allocations'][1]['nominal_alokasi']);

        // Cek format ; -terminated di log_pembayaran untuk kompatibilitas PDF kuitansi
        $lpRow = $this->db->table('log_pembayaran')->where('id_pembayaran', $idPembayaran)->get()->getRowArray();
        $this->assertSame('101;102;', $lpRow['id_keuangan']);
        $this->assertSame('Angsuran 1;Angsuran 2;', $lpRow['payment_type']);

        // Cek status tagihan di KeuanganService::getTagihanById & getListTagihanDetail & getRiwayatBayarWithDetailById
        $tagihan = $keuanganService->getTagihanById(10);
        $this->assertCount(3, $tagihan);
        $this->assertSame(1, (int) $tagihan[0]->sudah_dibayar);
        $this->assertSame('lunas', $tagihan[0]->status_bayar);
        $this->assertSame(5000000.0, $tagihan[0]->nominal_terbayar);
        $this->assertSame(0.0, $tagihan[0]->sisa_tagihan);

        $this->assertSame(0, (int) $tagihan[1]->sudah_dibayar);
        $this->assertSame('parsial', $tagihan[1]->status_bayar);
        $this->assertSame(3000000.0, $tagihan[1]->nominal_terbayar);
        $this->assertSame(2000000.0, $tagihan[1]->sisa_tagihan);

        $this->assertSame(0, (int) $tagihan[2]->sudah_dibayar);
        $this->assertSame('belum', $tagihan[2]->status_bayar);
        $this->assertSame(0.0, $tagihan[2]->nominal_terbayar);
        $this->assertSame(5000000.0, $tagihan[2]->sisa_tagihan);

        $detailRows = $keuanganService->getListTagihanDetail(10);
        $this->assertSame('parsial', $detailRows[1]['status_bayar']);
        $this->assertSame(3000000.0, $detailRows[1]['nominal_terbayar']);
        $this->assertSame(2000000.0, $detailRows[1]['sisa_tagihan']);

        $riwayat = $keuanganService->getRiwayatBayarWithDetailById(10);
        $this->assertCount(1, $riwayat);
        $this->assertCount(2, $riwayat[0]->tagihan_allocations);
        $this->assertSame(101, $riwayat[0]->tagihan_allocations[0]['id_keuangan']);

        // Hapus log pembayaran -> alokasi dihapus dan sudah_dibayar tagihan 101 kembali 0
        $removeResult = $pembayaranService->removeLP(['id_pembayaran' => $idPembayaran]);
        $this->assertTrue($removeResult['success']);

        $revertedTagihan = $keuanganService->getTagihanById(10);
        $this->assertSame(0, (int) $revertedTagihan[0]->sudah_dibayar);
        $this->assertSame('belum', $revertedTagihan[0]->status_bayar);
        $this->assertSame(0.0, $revertedTagihan[0]->nominal_terbayar);
        $this->assertSame(5000000.0, $revertedTagihan[0]->sisa_tagihan);
    }

    public function testPembayaranServiceSimpanManualOverrideAndRejectsOverpayment(): void
    {
        $this->db->table('users')->insert(['id' => 1, 'username' => 'keuangan']);
        $this->db->table('mkdt')->insert([
            'id_mkdt'         => 11,
            'harga_uang_muka' => 5000000,
            'harga_kpr'       => 100000000,
            'harga_kpr_acc'   => 97000000,
        ]);
        $this->db->table('keuangan')->insertBatch([
            ['id_keuangan' => 111, 'id_mkdt' => 11, 'berita_acara' => 'Angsuran 1', 'jatuh_tempo_tgl' => '2026-04-10', 'nominal' => 5000000, 'sudah_dibayar' => 0, 'status' => 'UM', 'is_void' => 0, 'add_by' => 1],
            ['id_keuangan' => 112, 'id_mkdt' => 11, 'berita_acara' => 'Turun KPR', 'jatuh_tempo_tgl' => '2026-04-10', 'nominal' => 3000000, 'sudah_dibayar' => 0, 'status' => 'BB', 'is_void' => 0, 'add_by' => 1],
        ]);

        $pembayaranService = new PembayaranService(null, $this->db);

        // Manual override mendahulukan Turun KPR (id 112)
        $res = $pembayaranService->simpan([
            'id_mkdt'             => 11,
            'bt-bayar_tagihan_um' => '3,000,000',
            'bt-tanggal_bayar_um' => '2026-04-10',
            'bt-berita_acara_um'  => 'Pelunasan Turun KPR',
            'nominal-9'           => '3,000,000',
            'allocation_mode'     => 'manual',
            'tagihan_allocations' => json_encode([
                ['id_keuangan' => 112, 'nominal_alokasi' => 3000000],
            ]),
        ]);

        $this->assertTrue($res['status']);
        $this->assertCount(1, $res['tagihan_allocations']);
        $this->assertSame(112, $res['tagihan_allocations'][0]['id_keuangan']);
        $this->assertSame(0, $res['tagihan_allocations'][0]['is_auto']);

        $lp = $this->db->table('log_pembayaran')->where('id_pembayaran', $res['id_pembayaran'])->get()->getRowArray();
        $this->assertSame('112;', $lp['id_keuangan']);
        $this->assertSame('Turun KPR;', $lp['payment_type']);

        $row111 = $this->db->table('keuangan')->where('id_keuangan', 111)->get()->getRowArray();
        $row112 = $this->db->table('keuangan')->where('id_keuangan', 112)->get()->getRowArray();
        $this->assertSame(0, (int) $row111['sudah_dibayar']);
        $this->assertSame(1, (int) $row112['sudah_dibayar']);

        // Pembayaran melebihi total sisa (6jt > 5jt sisa) harus ditolak
        $overpay = $pembayaranService->simpan([
            'id_mkdt'             => 11,
            'bt-bayar_tagihan_um' => '6,000,000',
            'bt-tanggal_bayar_um' => '2026-04-12',
            'nominal-2'           => '6,000,000',
            'allocation_mode'     => 'auto',
        ]);
        $this->assertFalse($overpay['status']);
        $this->assertSame(422, $overpay['http_status']);
        $this->assertStringContainsString('melebihi', $overpay['message']);
    }

    public function testPembayaranControllerSaveRawFormatContract(): void
    {
        $this->db->table('users')->insert(['id' => 1, 'username' => 'keuangan']);
        $this->db->table('mkdt')->insert([
            'id_mkdt'         => 12,
            'harga_uang_muka' => 5000000,
        ]);
        $this->db->table('keuangan')->insert([
            'id_keuangan'     => 121,
            'id_mkdt'         => 12,
            'berita_acara'    => 'Angsuran 1',
            'jatuh_tempo_tgl' => '2026-05-01',
            'nominal'         => 5000000,
            'sudah_dibayar'   => 0,
            'status'          => 'UM',
            'is_void'         => 0,
            'add_by'          => 1,
        ]);

        $pembayaranService = new PembayaranService(null, $this->db);
        $keuanganService = new KeuanganService($this->db);

        $makeController = function (array $jsonBody) use ($pembayaranService, $keuanganService): PembayaranController {
            $request = new IncomingRequest(
                new App(),
                new URI('http://localhost/api/keuangan/pembayaran/save?format=raw'),
                'php://input',
                new UserAgent()
            );
            $request->setGlobal('get', ['format' => 'raw']);
            $request->setGlobal('post', []);
            $request->setHeader('Content-Type', 'application/json');
            $request->setBody(json_encode($jsonBody));

            $controller = new class ($pembayaranService, $keuanganService) extends PembayaranController {
                protected function authorizeMutation(?int $idMkdt = null, ?int $idPembayaran = null): ?\CodeIgniter\HTTP\ResponseInterface
                {
                    return null;
                }
            };
            $controller->initController($request, Services::response(null, false), Services::logger());

            return $controller;
        };

        // 1. Valid JSON request -> 200 dengan data.pembayaran & data.tagihan_allocations
        $okCtrl = $makeController([
            'id_mkdt'             => 12,
            'bt-bayar_tagihan_um' => 2500000,
            'bt-tanggal_bayar_um' => '2026-05-02',
            'bt-berita_acara_um'  => 'Parsial via API JSON',
            'nominal-2'           => 2500000,
            'allocation_mode'     => 'manual',
            'tagihan_allocations' => [
                ['id_keuangan' => 121, 'nominal_alokasi' => 2500000],
            ],
        ]);
        $okRes = $okCtrl->save();
        $this->assertSame(200, $okRes->getStatusCode());
        $okPayload = json_decode((string) $okRes->getBody(), true);
        $this->assertTrue($okPayload['success']);
        $this->assertArrayHasKey('pembayaran', $okPayload['data']);
        $this->assertArrayHasKey('tagihan_allocations', $okPayload['data']);
        $this->assertSame(121, $okPayload['data']['tagihan_allocations'][0]['id_keuangan']);
        $this->assertSame(2500000.0, (float) $okPayload['data']['tagihan_allocations'][0]['nominal_alokasi']);

        // 2. Invalid alokasi melebihi sisa -> 422 dengan { success: false, messages, data: null }
        $errCtrl = $makeController([
            'id_mkdt'             => 12,
            'bt-bayar_tagihan_um' => 3000000,
            'bt-tanggal_bayar_um' => '2026-05-03',
            'nominal-2'           => 3000000,
            'allocation_mode'     => 'manual',
            'tagihan_allocations' => [
                ['id_keuangan' => 121, 'nominal_alokasi' => 3000000],
            ],
        ]);
        $errRes = $errCtrl->save();
        $this->assertSame(422, $errRes->getStatusCode());
        $errPayload = json_decode((string) $errRes->getBody(), true);
        $this->assertFalse($errPayload['success']);
        $this->assertNull($errPayload['data']);
        $this->assertStringContainsString('melebihi', $errPayload['messages']);
    }

    public function testKeuanganServiceLifecycleGuardsBlockVoidDeleteAndSyncOnAllocatedBills(): void
    {
        $this->db->table('users')->insert(['id' => 1, 'username' => 'keuangan']);
        $this->db->table('mkdt')->insert([
            'id_mkdt'         => 13,
            'harga_uang_muka' => 8000000,
        ]);
        $this->db->table('keuangan')->insertBatch([
            ['id_keuangan' => 131, 'id_mkdt' => 13, 'berita_acara' => 'Angsuran 1', 'jatuh_tempo_tgl' => '2026-06-01', 'nominal' => 5000000, 'sudah_dibayar' => 0, 'status' => 'UM', 'is_void' => 0, 'add_by' => 1],
            ['id_keuangan' => 132, 'id_mkdt' => 13, 'berita_acara' => 'Angsuran 2', 'jatuh_tempo_tgl' => '2026-07-01', 'nominal' => 3000000, 'sudah_dibayar' => 0, 'status' => 'UM', 'is_void' => 0, 'add_by' => 1],
        ]);

        $pembayaranService = new PembayaranService(null, $this->db);
        $keuanganService = new KeuanganService($this->db);

        $pay = $pembayaranService->simpan([
            'id_mkdt'             => 13,
            'bt-bayar_tagihan_um' => '2,000,000',
            'bt-tanggal_bayar_um' => '2026-06-02',
            'nominal-2'           => '2,000,000',
            'allocation_mode'     => 'auto',
        ]);
        $this->assertTrue($pay['status']);

        // Tagihan 131 sudah teralokasi parsial -> void/delete/hapusTurunKPR harus ditolak
        $voidBlocked = $keuanganService->voidTagihan(131, 'Coba void', 1);
        $this->assertFalse($voidBlocked['success']);
        $this->assertStringContainsString('alokasi pembayaran aktif', $voidBlocked['message']);

        $deleteBlocked = $keuanganService->deleteTagihan(131, 1);
        $this->assertFalse($deleteBlocked['success']);
        $this->assertStringContainsString('alokasi pembayaran aktif', $deleteBlocked['message']);

        $kprDeleteBlocked = $keuanganService->hapusTurunKPR(131);
        $this->assertFalse($kprDeleteBlocked['success']);
        $this->assertStringContainsString('alokasi pembayaran aktif', $kprDeleteBlocked['message']);

        // syncTagihan yang mencoba menghapus 131 harus ditolak
        try {
            $keuanganService->syncTagihan(13, [
                'id_keuangan'     => [132],
                'berita_acara'    => ['Angsuran 2'],
                'jatuh_tempo_tgl' => ['2026-07-01'],
                'nominal'         => ['3,000,000'],
            ], 1);
            $this->fail('syncTagihan yang menghapus tagihan teralokasi harus ditolak.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('alokasi pembayaran aktif', $e->getMessage());
        }

        // Tagihan 132 belum teralokasi -> boleh di-void dan di-unvoid
        $voidOk = $keuanganService->voidTagihan(132, 'Diskon khusus', 1);
        $this->assertTrue($voidOk['success']);
        $unvoidOk = $keuanganService->unvoidTagihan(132, 1);
        $this->assertTrue($unvoidOk['success']);
    }

    public function testPembayaranServiceBackwardCompatWithoutAllocationTable(): void
    {
        $p = $this->db->getPrefix();
        $this->db->query("DROP TABLE IF EXISTS {$p}log_pembayaran_tagihan");
        $this->db->resetDataCache();

        $this->db->table('mkdt')->insert([
            'id_mkdt'         => 14,
            'harga_uang_muka' => 5000000,
        ]);
        $this->db->table('keuangan')->insert([
            'id_keuangan'     => 141,
            'id_mkdt'         => 14,
            'berita_acara'    => 'Angsuran 1',
            'jatuh_tempo_tgl' => '2026-08-01',
            'nominal'         => 5000000,
            'sudah_dibayar'   => 0,
            'status'          => 'UM',
            'is_void'         => 0,
        ]);

        $pembayaranService = new PembayaranService(null, $this->db);
        $res = $pembayaranService->simpan([
            'id_mkdt'             => 14,
            'bt-bayar_tagihan_um' => '5,000,000',
            'bt-tanggal_bayar_um' => '2026-08-02',
            'bt-for'              => ['141'],
            'text_um'             => 'Angsuran 1;',
            'nominal-2'           => '5,000,000',
        ]);

        $this->assertTrue($res['status']);
        $this->assertSame([], $res['tagihan_allocations']);
        $lp = $this->db->table('log_pembayaran')->where('id_pembayaran', $res['id_pembayaran'])->get()->getRowArray();
        $this->assertSame('141;', $lp['id_keuangan']);
        $this->assertSame('Angsuran 1;', $lp['payment_type']);
    }

    public function testPembayaranServiceSimpanDispatchesNotificationForKavlingPartialAndLunas(): void
    {
        $this->db->table('users')->insert(['id' => 1, 'username' => 'keuangan']);
        $this->db->table('konsumen')->insert(['id_konsumen' => 201, 'nama_konsumen' => 'Budi Santoso']);
        $this->db->table('cluster')->insert(['id_cluster' => 1, 'id_proyek' => 5, 'nama_cluster' => 'Cluster Melati']);
        $this->db->table('jalan')->insert(['id_jalan' => 10, 'id_cluster' => 1, 'nama_jalan' => 'Jl. Mawar']);
        $this->db->table('kavling')->insert(['id_kavling' => 42, 'id_jalan' => 10, 'id_mkdt' => 20, 'no_kavling' => 'A-01']);
        $this->db->table('mkdt')->insert([
            'id_mkdt'         => 20,
            'id_kavling'      => 42,
            'id_konsumen'     => 201,
            'id_proyek'       => 5,
            'harga_uang_muka' => 10000000,
        ]);
        $this->db->table('keuangan')->insertBatch([
            ['id_keuangan' => 201, 'id_mkdt' => 20, 'berita_acara' => 'Angsuran 1', 'jatuh_tempo_tgl' => '2026-09-01', 'nominal' => 5000000, 'sudah_dibayar' => 0, 'status' => 'UM', 'is_void' => 0, 'add_by' => 1],
            ['id_keuangan' => 202, 'id_mkdt' => 20, 'berita_acara' => 'Angsuran 2', 'jatuh_tempo_tgl' => '2026-10-01', 'nominal' => 5000000, 'sudah_dibayar' => 0, 'status' => 'UM', 'is_void' => 0, 'add_by' => 1],
        ]);

        $capturedCalls = [];
        $notifMock = $this->createMock(NotifikasiService::class);
        $notifMock->expects($this->exactly(2))
            ->method('tambah_notif')
            ->willReturnCallback(static function (
                $target,
                $notif,
                $addBy,
                $idKavling,
                $idKonsumen,
                $type = null,
                $idProyek = null,
                ?string $actionUrl = null,
                ?string $eventType = null
            ) use (&$capturedCalls): int {
                $capturedCalls[] = [
                    'target'      => $target,
                    'notif'       => $notif,
                    'add_by'      => $addBy,
                    'id_kavling'  => $idKavling,
                    'id_konsumen' => $idKonsumen,
                    'type'        => $type,
                    'id_proyek'   => $idProyek,
                    'action_url'  => $actionUrl,
                    'event_type'  => $eventType,
                ];
                return count($capturedCalls);
            });

        $pembayaranService = new PembayaranService(null, $this->db, $notifMock);

        // 1. Pembayaran parsial Rp 3.000.000 -> Sisa tagihan: Rp 7.000.000
        $partial = $pembayaranService->simpan([
            'id_mkdt'             => 20,
            'bt-bayar_tagihan_um' => '3,000,000',
            'bt-tanggal_bayar_um' => '2026-09-01',
            'bt-berita_acara_um'  => 'Pembayaran UM tahap 1',
            'nominal-2'           => '3,000,000',
            'allocation_mode'     => 'auto',
        ]);
        $this->assertTrue($partial['status']);

        // 2. Pelunasan sisa Rp 7.000.000 -> Status: Lunas
        $lunas = $pembayaranService->simpan([
            'id_mkdt'             => 20,
            'bt-bayar_tagihan_um' => '7,000,000',
            'bt-tanggal_bayar_um' => '2026-09-05',
            'bt-berita_acara_um'  => 'Pelunasan UM',
            'nominal-2'           => '7,000,000',
            'allocation_mode'     => 'auto',
        ]);
        $this->assertTrue($lunas['status']);

        $this->assertCount(2, $capturedCalls);

        $call1 = $capturedCalls[0];
        $this->assertSame('4;9', $call1['target']);
        $this->assertSame(NotificationEvent::PEMBAYARAN_TAGIHAN, $call1['type']);
        $this->assertSame(NotificationEvent::PEMBAYARAN_TAGIHAN, $call1['event_type']);
        $this->assertSame(42, $call1['id_kavling']);
        $this->assertSame(201, $call1['id_konsumen']);
        $this->assertSame(5, $call1['id_proyek']);
        $this->assertSame('siteplan/view?id_kavling=42&tab=tagihan', $call1['action_url']);
        $this->assertStringContainsString('Kavling Jl. Mawar No. A-01', $call1['notif']);
        $this->assertStringContainsString('(Budi Santoso)', $call1['notif']);
        $this->assertStringContainsString('Rp 3.000.000', $call1['notif']);
        $this->assertStringContainsString('Angsuran 1 (Rp 3.000.000)', $call1['notif']);
        $this->assertStringContainsString('Sisa tagihan: Rp 7.000.000', $call1['notif']);

        $call2 = $capturedCalls[1];
        $this->assertSame('4;9', $call2['target']);
        $this->assertSame(NotificationEvent::PEMBAYARAN_TAGIHAN, $call2['type']);
        $this->assertSame(NotificationEvent::PEMBAYARAN_TAGIHAN, $call2['event_type']);
        $this->assertSame(42, $call2['id_kavling']);
        $this->assertSame(201, $call2['id_konsumen']);
        $this->assertSame(5, $call2['id_proyek']);
        $this->assertSame('siteplan/view?id_kavling=42&tab=tagihan', $call2['action_url']);
        $this->assertStringContainsString('Kavling Jl. Mawar No. A-01', $call2['notif']);
        $this->assertStringContainsString('(Budi Santoso)', $call2['notif']);
        $this->assertStringContainsString('Rp 7.000.000', $call2['notif']);
        $this->assertStringContainsString('Angsuran 1 (Rp 2.000.000), Angsuran 2 (Rp 5.000.000)', $call2['notif']);
        $this->assertStringContainsString('Status: Lunas', $call2['notif']);
    }

    public function testPembayaranServiceSimpanDispatchesNotificationForNupWithoutKavling(): void
    {
        $this->db->table('users')->insert(['id' => 1, 'username' => 'keuangan']);
        $this->db->table('konsumen')->insert(['id_konsumen' => 202, 'nama_konsumen' => 'Siti Aminah']);
        $this->db->table('mkdt')->insert([
            'id_mkdt'         => 21,
            'id_kavling'      => null,
            'id_konsumen'     => 202,
            'id_proyek'       => 6,
            'no_nup'          => 'NUP-2026-009',
            'harga_uang_muka' => 5000000,
        ]);
        $this->db->table('keuangan')->insert([
            'id_keuangan'     => 211,
            'id_mkdt'         => 21,
            'berita_acara'    => 'DP NUP 1',
            'jatuh_tempo_tgl' => '2026-09-10',
            'nominal'         => 5000000,
            'sudah_dibayar'   => 0,
            'status'          => 'UM',
            'is_void'         => 0,
            'add_by'          => 1,
        ]);

        $captured = null;
        $notifMock = $this->createMock(NotifikasiService::class);
        $notifMock->expects($this->once())
            ->method('tambah_notif')
            ->willReturnCallback(static function (
                $target,
                $notif,
                $addBy,
                $idKavling,
                $idKonsumen,
                $type = null,
                $idProyek = null,
                ?string $actionUrl = null,
                ?string $eventType = null
            ) use (&$captured): int {
                $captured = [
                    'target'      => $target,
                    'notif'       => $notif,
                    'add_by'      => $addBy,
                    'id_kavling'  => $idKavling,
                    'id_konsumen' => $idKonsumen,
                    'type'        => $type,
                    'id_proyek'   => $idProyek,
                    'action_url'  => $actionUrl,
                    'event_type'  => $eventType,
                ];
                return 1;
            });

        $pembayaranService = new PembayaranService(null, $this->db, $notifMock);
        $res = $pembayaranService->simpan([
            'id_mkdt'             => 21,
            'bt-bayar_tagihan_um' => '2,500,000',
            'bt-tanggal_bayar_um' => '2026-09-10',
            'bt-berita_acara_um'  => 'Cicilan NUP',
            'nominal-2'           => '2,500,000',
            'allocation_mode'     => 'auto',
        ]);

        $this->assertTrue($res['status']);
        $this->assertNotNull($captured);
        $this->assertSame('4;9', $captured['target']);
        $this->assertNull($captured['id_kavling']);
        $this->assertSame(202, $captured['id_konsumen']);
        $this->assertSame(6, $captured['id_proyek']);
        $this->assertSame(NotificationEvent::PEMBAYARAN_TAGIHAN, $captured['type']);
        $this->assertSame(NotificationEvent::PEMBAYARAN_TAGIHAN, $captured['event_type']);
        $this->assertSame('list-kavling', $captured['action_url']);
        $this->assertStringContainsString('NUP NUP-2026-009', $captured['notif']);
        $this->assertStringContainsString('(Siti Aminah)', $captured['notif']);
        $this->assertStringContainsString('Rp 2.500.000', $captured['notif']);
        $this->assertStringContainsString('DP NUP 1 (Rp 2.500.000)', $captured['notif']);
        $this->assertStringContainsString('Sisa tagihan: Rp 2.500.000', $captured['notif']);
    }

    public function testPembayaranServiceSimpanIsNonBlockingWhenNotificationThrows(): void
    {
        $this->db->table('users')->insert(['id' => 1, 'username' => 'keuangan']);
        $this->db->table('konsumen')->insert(['id_konsumen' => 203, 'nama_konsumen' => 'Andi Wijaya']);
        $this->db->table('cluster')->insert(['id_cluster' => 2, 'id_proyek' => 7, 'nama_cluster' => 'Cluster Anggrek']);
        $this->db->table('jalan')->insert(['id_jalan' => 20, 'id_cluster' => 2, 'nama_jalan' => 'Jl. Kenanga']);
        $this->db->table('kavling')->insert(['id_kavling' => 55, 'id_jalan' => 20, 'id_mkdt' => 22, 'no_kavling' => 'B-07']);
        $this->db->table('mkdt')->insert([
            'id_mkdt'         => 22,
            'id_kavling'      => 55,
            'id_konsumen'     => 203,
            'id_proyek'       => 7,
            'harga_uang_muka' => 4000000,
        ]);
        $this->db->table('keuangan')->insert([
            'id_keuangan'     => 221,
            'id_mkdt'         => 22,
            'berita_acara'    => 'Angsuran 1',
            'jatuh_tempo_tgl' => '2026-09-15',
            'nominal'         => 4000000,
            'sudah_dibayar'   => 0,
            'status'          => 'UM',
            'is_void'         => 0,
            'add_by'          => 1,
        ]);

        $notifMock = $this->createMock(NotifikasiService::class);
        $notifMock->expects($this->once())
            ->method('tambah_notif')
            ->willThrowException(new \RuntimeException('Simulasi kegagalan layanan notifikasi'));

        $pembayaranService = new PembayaranService(null, $this->db, $notifMock);
        $res = $pembayaranService->simpan([
            'id_mkdt'             => 22,
            'bt-bayar_tagihan_um' => '4,000,000',
            'bt-tanggal_bayar_um' => '2026-09-15',
            'bt-berita_acara_um'  => 'Pembayaran lunas',
            'nominal-2'           => '4,000,000',
            'allocation_mode'     => 'auto',
        ]);

        $this->assertTrue($res['status']);
        $idPembayaran = (int) ($res['id_pembayaran'] ?? 0);
        $this->assertGreaterThan(0, $idPembayaran);

        $lpRow = $this->db->table('log_pembayaran')->where('id_pembayaran', $idPembayaran)->get()->getRowArray();
        $this->assertNotNull($lpRow);
        $this->assertSame(4000000.0, (float) $lpRow['nominal']);

        $allocRows = $this->db->table('log_pembayaran_tagihan')->where('id_pembayaran', $idPembayaran)->get()->getResultArray();
        $this->assertCount(1, $allocRows);
        $this->assertSame(221, (int) $allocRows[0]['id_keuangan']);
        $this->assertSame(4000000.0, (float) $allocRows[0]['nominal_alokasi']);

        $keuRow = $this->db->table('keuangan')->where('id_keuangan', 221)->get()->getRowArray();
        $this->assertSame(1, (int) $keuRow['sudah_dibayar']);
    }
}

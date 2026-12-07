<?php

use App\Services\Transaksi\TransaksiService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class TransaksiDuplicateGuardTest extends CIUnitTestCase
{
    protected $db;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db = Database::connect('tests', true);
        $prefix = $this->db->getPrefix();

        $tables = [
            'keuangan',
            'referrals',
            'list_bank',
            'users',
            'mkdt',
            'konsumen',
            'kavling',
            'hargajual',
            'tipe',
            'jalan',
            'cluster',
            'proyek',
        ];
        foreach ($tables as $table) {
            $this->db->query("DROP TABLE IF EXISTS {$prefix}{$table}");
        }

        $this->db->query("CREATE TABLE {$prefix}proyek (
            id_proyek INTEGER PRIMARY KEY AUTOINCREMENT,
            nama_proyek TEXT,
            alamat_proyek TEXT,
            kelurahan TEXT,
            kecamatan TEXT,
            kota TEXT,
            provinsi TEXT,
            nama_pt TEXT
        )");

        $this->db->query("CREATE TABLE {$prefix}cluster (
            id_cluster INTEGER PRIMARY KEY AUTOINCREMENT,
            id_proyek INTEGER NOT NULL,
            nama_cluster TEXT
        )");

        $this->db->query("CREATE TABLE {$prefix}jalan (
            id_jalan INTEGER PRIMARY KEY AUTOINCREMENT,
            id_cluster INTEGER NOT NULL,
            nama_jalan TEXT
        )");

        $this->db->query("CREATE TABLE {$prefix}tipe (
            id_tipe INTEGER PRIMARY KEY AUTOINCREMENT,
            no_tipe_rumah TEXT,
            tipe_rumah TEXT,
            lb REAL,
            lt REAL
        )");

        $this->db->query("CREATE TABLE {$prefix}hargajual (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            hargajual REAL,
            lt REAL,
            id_tipe INTEGER
        )");

        $this->db->query("CREATE TABLE {$prefix}kavling (
            id_kavling INTEGER PRIMARY KEY AUTOINCREMENT,
            id_jalan INTEGER NOT NULL,
            id_tipe INTEGER,
            no_kavling TEXT,
            id_mkdt INTEGER,
            harga_akhir INTEGER,
            status_tanah TEXT,
            luas_tanah REAL,
            edit_by INTEGER,
            created_at TEXT,
            updated_at TEXT
        )");

        $this->db->query("CREATE TABLE {$prefix}konsumen (
            id_konsumen INTEGER PRIMARY KEY AUTOINCREMENT,
            no_spptb TEXT,
            kode_referal TEXT,
            nama_konsumen TEXT,
            nik TEXT,
            alamat_konsumen TEXT,
            npwp TEXT,
            hp_konsumen TEXT,
            email_konsumen TEXT,
            file_ktp TEXT,
            file_npwp TEXT,
            file_data_diri TEXT,
            nama_instansi TEXT,
            alamat_instansi TEXT,
            tel_instansi TEXT,
            email_instansi TEXT,
            alamat_surat TEXT,
            pekerjaan TEXT,
            lama_bekerja TEXT,
            bidang_pekerjaan TEXT,
            status_pernikahan TEXT,
            nama_pasangan TEXT,
            nik_pasangan TEXT,
            hp_pasangan TEXT,
            status_pekerjaan_pasangan TEXT,
            instansi_pasangan TEXT,
            sales TEXT,
            keterangan_sales TEXT,
            id_sales INTEGER,
            id_kavling INTEGER,
            status_konsumen TEXT,
            status TEXT,
            uniq_id TEXT,
            add_by INTEGER,
            edit_by INTEGER,
            created_at TEXT,
            updated_at TEXT
        )");

        $this->db->query("CREATE TABLE {$prefix}mkdt (
            id_mkdt INTEGER PRIMARY KEY AUTOINCREMENT,
            id_konsumen INTEGER NOT NULL,
            id_kavling INTEGER NOT NULL,
            id_proyek INTEGER,
            id_hargajual INTEGER,
            id_bank INTEGER,
            status_mkdt TEXT,
            is_batal INTEGER DEFAULT 0,
            is_ganti_nama TEXT,
            is_ganti_kavling TEXT,
            booking_fee REAL DEFAULT 0,
            booking_tgl TEXT,
            harga_jual REAL DEFAULT 0,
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
            is_allin INTEGER DEFAULT 0,
            is_kpr INTEGER DEFAULT 0,
            keuangan_saved_by INTEGER,
            perintah_bangun INTEGER DEFAULT 0,
            perintah_bangun_file TEXT,
            file_spptb TEXT,
            file_surat_kuasa TEXT,
            sp3k_file TEXT,
            bast_file TEXT,
            surat_batal TEXT,
            file_nup TEXT,
            file_surat_pindah TEXT,
            last_id_kavling INTEGER,
            catatan_nup TEXT,
            uniq_id TEXT,
            add_by INTEGER,
            edit_by INTEGER,
            created_at TEXT,
            updated_at TEXT
        )");

        $this->db->query("CREATE TABLE {$prefix}users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT
        )");

        $this->db->query("CREATE TABLE {$prefix}list_bank (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            bank TEXT
        )");

        $this->db->query("CREATE TABLE {$prefix}referrals (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_konsumen_referrer INTEGER,
            id_mkdt_referred INTEGER
        )");

        $this->db->query("CREATE TABLE {$prefix}keuangan (
            id_keuangan INTEGER PRIMARY KEY AUTOINCREMENT,
            id_mkdt INTEGER NOT NULL,
            berita_acara TEXT,
            jatuh_tempo_tgl TEXT,
            nominal REAL NOT NULL DEFAULT 0,
            status TEXT,
            is_void INTEGER DEFAULT 0,
            add_by INTEGER,
            edit_by INTEGER,
            created_at TEXT,
            updated_at TEXT
        )");

        $this->db->table('proyek')->insert(['id_proyek' => 1, 'nama_proyek' => 'Proyek Uji']);
        $this->db->table('cluster')->insert(['id_cluster' => 1, 'id_proyek' => 1, 'nama_cluster' => 'Cluster A']);
        $this->db->table('jalan')->insert(['id_jalan' => 1, 'id_cluster' => 1, 'nama_jalan' => 'Jl. Mawar']);
        $this->db->table('kavling')->insert([
            'id_kavling' => 30,
            'id_jalan'   => 1,
            'no_kavling' => 'A-01',
            'id_mkdt'    => null,
        ]);
    }

    public function testDoubleSaveWithDataBaruRejectsSecondInsert(): void
    {
        $service = $this->createService();

        $first = $service->saveTransaksi(
            $this->konsumenPayload(30, 'Konsumen Pertama'),
            $this->mkdtPayload(30),
            $this->umPayload(),
            [],
            ['is_data_baru' => true, 'actor_id' => 99]
        );

        $this->assertTrue($first['success'], $first['messages'] ?? '');
        $firstIdMkdt = (int) $first['id_mkdt'];
        $this->assertGreaterThan(0, $firstIdMkdt);
        $this->assertSame(
            $firstIdMkdt,
            (int) $this->db->table('kavling')->where('id_kavling', 30)->get()->getRow()->id_mkdt
        );

        $second = $service->saveTransaksi(
            $this->konsumenPayload(30, 'Konsumen Kedua'),
            $this->mkdtPayload(30),
            $this->umPayload(),
            [],
            ['is_data_baru' => true, 'actor_id' => 99]
        );

        $this->assertFalse($second['success']);
        $this->assertStringContainsString('Kavling tujuan masih terisi', $second['messages']);
        $this->assertSame(1, $this->db->table('mkdt')->where('id_kavling', 30)->countAllResults());
    }

    public function testStaleNullKavlingPointerStillBlocksActiveOccupant(): void
    {
        $service = $this->createService();

        $this->db->table('konsumen')->insert([
            'id_konsumen'   => 10,
            'nama_konsumen' => 'Konsumen Eksisting',
            'status'        => 'Normal',
        ]);
        $this->db->table('mkdt')->insert([
            'id_mkdt'     => 20,
            'id_konsumen' => 10,
            'id_kavling'  => 30,
            'status_mkdt' => 'Booking',
            'is_batal'    => 0,
        ]);
        $this->db->table('kavling')->where('id_kavling', 30)->update(['id_mkdt' => null]);

        $result = $service->saveTransaksi(
            $this->konsumenPayload(30, 'Konsumen Penyusup'),
            $this->mkdtPayload(),
            $this->umPayload(),
            [],
            ['is_data_baru' => true, 'actor_id' => 99]
        );

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Kavling tujuan masih terisi', $result['messages']);
        $this->assertSame(1, $this->db->table('mkdt')->where('id_kavling', 30)->countAllResults());
    }

    public function testHistoricalOrInactiveOccupantsAllowNewBooking(): void
    {
        $service = $this->createService();

        $cases = [
            'is_batal_flag' => [
                'mkdt'          => ['status_mkdt' => 'Booking', 'is_batal' => 1],
                'kavling_id_mk' => true,
            ],
            'status_batal' => [
                'mkdt'          => ['status_mkdt' => 'Batal', 'is_batal' => 0],
                'kavling_id_mk' => true,
            ],
            'status_nup' => [
                'mkdt'          => ['status_mkdt' => 'NUP', 'is_batal' => 0],
                'kavling_id_mk' => true,
            ],
            'ganti_nama_history' => [
                'mkdt'          => ['status_mkdt' => 'Booking', 'is_batal' => 0, 'is_ganti_nama' => 'Ganti Nama'],
                'kavling_id_mk' => false,
            ],
            'ganti_kavling_history' => [
                'mkdt'          => ['status_mkdt' => 'Booking', 'is_batal' => 0, 'is_ganti_kavling' => 'Ganti Kavling'],
                'kavling_id_mk' => false,
            ],
        ];

        foreach ($cases as $label => $case) {
            $this->db->table('keuangan')->truncate();
            $this->db->table('mkdt')->truncate();
            $this->db->table('konsumen')->truncate();

            $this->db->table('konsumen')->insert([
                'nama_konsumen' => 'Konsumen Lama ' . $label,
                'status'        => 'Normal',
            ]);
            $oldKonsumenId = (int) $this->db->insertID();

            $this->db->table('mkdt')->insert(array_merge([
                'id_konsumen' => $oldKonsumenId,
                'id_kavling'  => 30,
            ], $case['mkdt']));
            $oldMkdtId = (int) $this->db->insertID();

            $this->db->table('kavling')->where('id_kavling', 30)->update([
                'id_mkdt' => $case['kavling_id_mk'] ? $oldMkdtId : null,
            ]);

            $result = $service->saveTransaksi(
                $this->konsumenPayload(30, 'Konsumen Baru ' . $label),
                $this->mkdtPayload(),
                $this->umPayload(),
                [],
                ['is_data_baru' => true, 'actor_id' => 99]
            );

            $this->assertTrue($result['success'], $label . ': ' . ($result['messages'] ?? ''));
            $this->assertNotSame($oldMkdtId, (int) $result['id_mkdt']);
            $this->assertSame(
                (int) $result['id_mkdt'],
                (int) $this->db->table('kavling')->where('id_kavling', 30)->get()->getRow()->id_mkdt
            );
        }
    }

    public function testEditingExistingMkdtOnSameKavlingRemainsAllowed(): void
    {
        $service = $this->createService();

        $first = $service->saveTransaksi(
            $this->konsumenPayload(30, 'Konsumen Awal'),
            $this->mkdtPayload(),
            $this->umPayload(),
            [],
            ['is_data_baru' => true, 'actor_id' => 99]
        );
        $this->assertTrue($first['success'], $first['messages'] ?? '');

        $idMkdt = (int) $first['id_mkdt'];
        $idKonsumen = (int) $first['id_konsumen'];

        $updated = $service->saveTransaksi(
            array_merge($this->konsumenPayload(30, 'Konsumen Diperbarui'), ['id_mkdt' => $idMkdt]),
            $this->mkdtPayload(),
            $this->umPayload(),
            [],
            ['is_data_baru' => false, 'id_konsumen' => $idKonsumen, 'actor_id' => 99]
        );

        $this->assertTrue($updated['success'], $updated['messages'] ?? '');
        $this->assertSame($idMkdt, (int) $updated['id_mkdt']);
        $this->assertSame(1, $this->db->table('mkdt')->where('id_kavling', 30)->countAllResults());
        $this->assertSame(
            'Konsumen Diperbarui',
            $this->db->table('konsumen')->where('id_konsumen', $idKonsumen)->get()->getRow()->nama_konsumen
        );
    }

    public function testDirectCreateOrUpdateRejectsOccupiedKavling(): void
    {
        $service = $this->createService();

        $this->db->table('konsumen')->insert([
            'id_konsumen'   => 10,
            'nama_konsumen' => 'Konsumen Aktif',
            'status'        => 'Normal',
        ]);
        $this->db->table('mkdt')->insert([
            'id_mkdt'     => 20,
            'id_konsumen' => 10,
            'id_kavling'  => 30,
            'status_mkdt' => 'Booking',
            'is_batal'    => 0,
        ]);
        $this->db->table('kavling')->where('id_kavling', 30)->update(['id_mkdt' => 20]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Kavling tujuan masih terisi oleh konsumen aktif lain.');

        try {
            $service->createOrUpdate(null, [
                'id_konsumen' => 11,
                'id_kavling'  => 30,
                'status_mkdt' => 'Booking',
            ], [
                'id_kavling' => 30,
                'actor_id'   => 99,
            ]);
        } finally {
            $this->assertSame(1, $this->db->table('mkdt')->where('id_kavling', 30)->countAllResults());
        }
    }

    private function createService(): TransaksiService
    {
        $service = new TransaksiService($this->db);

        $this->setProperty($service, 'referralService', new class {
            public function generateKodeReferal(): string { return 'REF001'; }
            public function syncReferralForMkdt(): array { return ['success' => true, 'activated_bonus_ids' => []]; }
            public function checkAndActivateBonuses(): array { return []; }
            public function notifyMgmBonusEligible(): void {}
        });

        $this->setProperty($service, 'notif', new class {
            public function tambah_notif(): bool { return true; }
        });

        $this->setProperty($service, 'bookingPaymentService', new class extends \App\Services\BookingPaymentService {
            public function __construct() {}
            public function getBooking(int $idMkdt): array { return ['nominal_mkdt' => 0.0, 'tanggal_mkdt' => null]; }
            public function assertEditable(int $idMkdt, float $nominal, ?string $tanggal): void {}
            public function synchronize(int $idMkdt, ?int $actorId = null): array { return []; }
        });

        $this->setProperty($service, 'keuanganService', new class {
            public function syncTagihan(int $idMkdt, array $um, int $actorId): void {}
        });

        $this->setProperty($service, 'mkdtHistoryService', new class {
            public function buildKonsumenSummary(): string { return 'Summary'; }
            public function log(): bool { return true; }
        });

        return $service;
    }

    private function konsumenPayload(int $idKavling, string $nama): array
    {
        return [
            'id_kavling'      => $idKavling,
            'nama_konsumen'   => $nama,
            'nik'             => '',
            'status_konsumen' => 'Normal',
        ];
    }

    private function mkdtPayload(int $idKavling = 30): array
    {
        return [
            'id_kavling'             => $idKavling,
            'status_mkdt'            => 'Booking',
            'booking_fee'            => 0,
            'harga_uang_muka'        => 0,
            'harga_diskon_uang_muka' => 0,
            'harga_sbum'             => 0,
            'harga_administrasi'     => 0,
            'harga_bphtb'            => 0,
            'harga_biaya_proses'     => 0,
            'harga_ppn'              => 0,
            'harga_penambahan'       => 0,
            'harga_penambahan_tanah' => 0,
            'harga_penambahan_um'    => 0,
            'harga_kpr'              => 0,
            'harga_kpr_acc'          => 0,
            'harga_allin'            => 0,
            'is_allin'               => 0,
        ];
    }

    private function umPayload(): array
    {
        return [
            'berita_acara'    => [],
            'jatuh_tempo_tgl' => [],
            'nominal'         => [],
        ];
    }

    private function setProperty(object $target, string $name, mixed $value): void
    {
        $property = new ReflectionProperty($target, $name);
        $property->setValue($target, $value);
    }
}

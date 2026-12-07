<?php

use App\Data\NotificationAudience;
use App\Data\NotificationData;
use App\Enums\NotificationEvent;
use App\Exceptions\ServiceException;
use App\Repositories\Siteplan\TargetKerjaRepository;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Siteplan\TargetKerjaService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class TargetKerjaServiceTest extends CIUnitTestCase
{
    private BaseConnection $conn;
    private TargetKerjaService $service;

    /** @var array<int, array{data: NotificationData, audience: NotificationAudience}> */
    private array $capturedNotifications = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->conn                  = Database::connect();
        $this->capturedNotifications = [];
        $this->resetSchema();
        $this->seedFixtures();

        $captured  = &$this->capturedNotifications;
        $notifStub = new class ($captured) extends NotifikasiService {
            private array $captured;

            public function __construct(array &$captured)
            {
                $this->captured = &$captured;
            }

            public function create(NotificationData $data, NotificationAudience $audience): int
            {
                $this->captured[] = [
                    'data'     => $data,
                    'audience' => $audience,
                ];

                return count($this->captured);
            }
        };

        $repository    = new TargetKerjaRepository($this->conn);
        $this->service = new TargetKerjaService($repository, $notifStub, $this->conn);
    }

    public function testCreateWithZeroKavlingsAllowedAndReturnsHydratedDetail(): void
    {
        $created = $this->service->save([
            'id_proyek'      => 1,
            'nama_target'    => 'Persiapan Berkas Umum Cluster A',
            'deskripsi'      => 'Koordinasi legal dan keuangan tanpa kavling spesifik',
            'tanggal_target' => '2026-12-10',
            'urgensi'        => 'normal',
            'kavling_ids'    => [],
            'pic_user_ids'   => [],
        ], 10);

        $this->assertGreaterThan(0, $created['id']);
        $this->assertSame(1, $created['id_proyek']);
        $this->assertSame('Persiapan Berkas Umum Cluster A', $created['nama_target']);
        $this->assertSame('2026-12-10', $created['tanggal_target']);
        $this->assertSame('normal', $created['urgensi']);
        $this->assertSame('aktif', $created['status']);
        $this->assertSame(0, $created['kavling_count']);
        $this->assertSame([], $created['kavlings']);
        $this->assertSame([], $created['pics']);
        $this->assertSame('Budi Pembuat', $created['creator_name']);
        $this->assertSame('budi', $created['creator_username']);
        $this->assertSame('MKDT', $created['creator_role']);
        $this->assertSame([], $created['comments']);
        $this->assertCount(0, $this->capturedNotifications);
    }

    public function testCreateWithMultipleKavlingsAndPicsTriggersAssignNotificationExcludingActor(): void
    {
        $created = $this->service->save([
            'id_proyek'      => 1,
            'nama_target'    => 'Finishing Unit Blok A',
            'deskripsi'      => 'Pastikan progres serah terima',
            'tanggal_target' => '2026-12-15',
            'urgensi'        => 'urgent',
            'kavling_ids'    => [101, 102],
            'pic_user_ids'   => [10, 11, 12], // 10 = actor, 11 & 12 = PIC lain
        ], 10);

        $this->assertSame(2, $created['kavling_count']);
        $this->assertCount(2, $created['kavlings']);
        $this->assertSame([101, 102], array_column($created['kavlings'], 'id_kavling'));
        $this->assertSame('[[0,0],[10,0],[10,10]]', $created['kavlings'][0]['points']);
        $this->assertCount(3, $created['pics']);

        // Notifikasi hanya dikirim ke PIC selain actor (11 dan 12)
        $this->assertCount(1, $this->capturedNotifications);
        $notif = $this->capturedNotifications[0];
        $this->assertSame(NotificationEvent::TARGET_KERJA_ASSIGN, $notif['data']->eventType);
        $this->assertSame(NotificationEvent::TARGET_KERJA_ASSIGN, $notif['data']->type);
        $this->assertSame(1, $notif['data']->idProyek);
        $this->assertSame('siteplan/view?target_kerja=' . $created['id'], $notif['data']->actionUrl);
        $this->assertSame([11, 12], $notif['audience']->userIds());
    }

    public function testEditTargetOnlyNotifiesNewlyAddedPics(): void
    {
        $created = $this->service->save([
            'id_proyek'      => 1,
            'nama_target'    => 'Cek Legalitas Kavling',
            'tanggal_target' => '2026-12-20',
            'urgensi'        => 'tinggi',
            'kavling_ids'    => [101],
            'pic_user_ids'   => [11],
        ], 10);

        $this->assertCount(1, $this->capturedNotifications);
        $this->assertSame([11], $this->capturedNotifications[0]['audience']->userIds());

        // Edit: tetap pertahankan PIC 11, tambah PIC 12 (dan 10 sebagai actor)
        $updated = $this->service->save([
            'id'             => $created['id'],
            'id_proyek'      => 1,
            'nama_target'    => 'Cek Legalitas Kavling Revisi',
            'tanggal_target' => '2026-12-22',
            'urgensi'        => 'urgent',
            'kavling_ids'    => [101, 102],
            'pic_user_ids'   => [11, 12, 10],
        ], 10);

        $this->assertSame('Cek Legalitas Kavling Revisi', $updated['nama_target']);
        $this->assertSame(2, $updated['kavling_count']);
        $this->assertCount(2, $this->capturedNotifications);

        // Hanya PIC 12 yang baru ditambahkan yang mendapat notifikasi (11 sudah lama, 10 actor sendiri)
        $secondNotif = $this->capturedNotifications[1];
        $this->assertSame(NotificationEvent::TARGET_KERJA_ASSIGN, $secondNotif['data']->eventType);
        $this->assertSame([12], $secondNotif['audience']->userIds());

        // Edit tanpa PIC baru -> tidak kirim notifikasi baru
        $this->service->save([
            'id'             => $created['id'],
            'id_proyek'      => 1,
            'nama_target'    => 'Cek Legalitas Kavling Final',
            'tanggal_target' => '2026-12-22',
            'urgensi'        => 'normal',
            'kavling_ids'    => [101],
            'pic_user_ids'   => [11, 12],
        ], 10);

        $this->assertCount(2, $this->capturedNotifications);
    }

    public function testValidationRejectsInvalidInputsAndForeignKavling(): void
    {
        // Nama kosong
        try {
            $this->service->save([
                'id_proyek'      => 1,
                'nama_target'    => '   ',
                'tanggal_target' => '2026-12-10',
                'urgensi'        => 'normal',
            ], 10);
            $this->fail('Seharusnya menolak nama_target kosong');
        } catch (ServiceException $e) {
            $this->assertSame(422, $e->getStatusCode());
            $this->assertArrayHasKey('nama_target', $e->getErrors());
        }

        // Tanggal tidak valid
        try {
            $this->service->save([
                'id_proyek'      => 1,
                'nama_target'    => 'Target Tanggal Salah',
                'tanggal_target' => '2026-02-30',
                'urgensi'        => 'normal',
            ], 10);
            $this->fail('Seharusnya menolak tanggal_target tidak valid');
        } catch (ServiceException $e) {
            $this->assertSame(422, $e->getStatusCode());
            $this->assertArrayHasKey('tanggal_target', $e->getErrors());
        }

        // Urgensi tidak valid
        try {
            $this->service->save([
                'id_proyek'      => 1,
                'nama_target'    => 'Target Urgensi Salah',
                'tanggal_target' => '2026-12-10',
                'urgensi'        => 'super_kritis',
            ], 10);
            $this->fail('Seharusnya menolak urgensi tidak valid');
        } catch (ServiceException $e) {
            $this->assertSame(422, $e->getStatusCode());
            $this->assertArrayHasKey('urgensi', $e->getErrors());
        }

        // Status tidak valid
        try {
            $this->service->save([
                'id_proyek'      => 1,
                'nama_target'    => 'Target Status Salah',
                'tanggal_target' => '2026-12-10',
                'urgensi'        => 'normal',
                'status'         => 'pending',
            ], 10);
            $this->fail('Seharusnya menolak status tidak valid');
        } catch (ServiceException $e) {
            $this->assertSame(422, $e->getStatusCode());
            $this->assertArrayHasKey('status', $e->getErrors());
        }

        // Kavling milik proyek lain (id_kavling = 201 milik proyek 2)
        try {
            $this->service->save([
                'id_proyek'      => 1,
                'nama_target'    => 'Target Kavling Asing',
                'tanggal_target' => '2026-12-10',
                'urgensi'        => 'normal',
                'kavling_ids'    => [101, 201],
            ], 10);
            $this->fail('Seharusnya menolak kavling dari proyek lain');
        } catch (ServiceException $e) {
            $this->assertSame(422, $e->getStatusCode());
            $this->assertArrayHasKey('kavling_ids', $e->getErrors());
        }
    }

    public function testUpdateStatusRecordsAutomaticCommentLogAndNotifiesCreatorAndPics(): void
    {
        $created = $this->service->save([
            'id_proyek'      => 1,
            'nama_target'    => 'Target Penyelesaian Akad',
            'tanggal_target' => '2026-12-05',
            'urgensi'        => 'tinggi',
            'kavling_ids'    => [101],
            'pic_user_ids'   => [11, 12],
        ], 10);

        $this->capturedNotifications = [];

        // Actor = 11 (salah satu PIC) mengubah status ke selesai dengan catatan
        $updated = $this->service->updateStatus(
            $created['id'],
            1,
            'selesai',
            'Seluruh berkas akad sudah tuntas',
            11
        );

        $this->assertSame('selesai', $updated['status']);
        $this->assertSame(1, $updated['comment_count']);
        $this->assertCount(1, $updated['comments']);
        $this->assertSame(
            'Mengubah status menjadi Selesai: Seluruh berkas akad sudah tuntas',
            $updated['comments'][0]['komentar']
        );
        $this->assertSame(11, $updated['comments'][0]['user_id']);

        // Notifikasi dikirim ke creator (10) + PIC lain (12), tanpa actor (11)
        $this->assertCount(1, $this->capturedNotifications);
        $notif = $this->capturedNotifications[0];
        $this->assertSame(NotificationEvent::TARGET_KERJA_KOMENTAR, $notif['data']->eventType);
        $this->assertSame('siteplan/view?target_kerja=' . $created['id'], $notif['data']->actionUrl);
        $recipients = $notif['audience']->userIds();
        sort($recipients);
        $this->assertSame([10, 12], $recipients);

        // Status tidak valid ditolak
        $this->expectException(ServiceException::class);
        $this->service->updateStatus($created['id'], 1, 'arsip', null, 11);
    }

    public function testAddCommentNotifiesTaggedUsersCreatorAndPicsExcludingActor(): void
    {
        $created = $this->service->save([
            'id_proyek'      => 1,
            'nama_target'    => 'Follow Up Infrastruktur',
            'tanggal_target' => '2026-12-18',
            'urgensi'        => 'normal',
            'kavling_ids'    => [101],
            'pic_user_ids'   => [11],
        ], 10);

        $this->capturedNotifications = [];

        // Actor = 11 menambahkan komentar sambil tag user 13 (bukan PIC/creator) dan dirinya sendiri (11)
        $res1 = $this->service->addComment($created['id'], 1, [
            'komentar'        => 'Mohon @dina bantu cek drainase di depan A1',
            'tagged_user_ids' => [13, 11],
        ], 11);

        $this->assertNotNull($res1['comment']);
        $this->assertSame('Mohon @dina bantu cek drainase di depan A1', $res1['comment']['komentar']);
        $this->assertSame([13, 11], $res1['comment']['tagged_user_ids']);
        $this->assertCount(2, $res1['comment']['tagged_users']);
        $this->assertSame(1, $res1['target']['comment_count']);

        // Notifikasi ke gabungan tagged (13) + creator (10) + PIC (11) minus actor (11) = [10, 13]
        $this->assertCount(1, $this->capturedNotifications);
        $notif1 = $this->capturedNotifications[0];
        $this->assertSame(NotificationEvent::TARGET_KERJA_KOMENTAR, $notif1['data']->eventType);
        $this->assertSame('siteplan/view?target_kerja=' . $created['id'], $notif1['data']->actionUrl);
        $recipients1 = $notif1['audience']->userIds();
        sort($recipients1);
        $this->assertSame([10, 13], $recipients1);

        // Balas komentar (parent_id valid) oleh user 13 (tagged user) -> notif ke creator (10) + PIC (11), tanpa 13
        $parentId = (int) $res1['comment']['id'];
        $res2     = $this->service->addComment($created['id'], 1, [
            'parent_id'       => $parentId,
            'komentar'        => 'Siap, segera dicek sore ini.',
            'tagged_user_ids' => [12],
        ], 13);

        $this->assertSame($parentId, $res2['comment']['parent_id']);
        $this->assertSame(2, $res2['target']['comment_count']);
        $this->assertCount(2, $this->capturedNotifications);
        $recipients2 = $this->capturedNotifications[1]['audience']->userIds();
        sort($recipients2);
        $this->assertSame([10, 11, 12], $recipients2);
    }

    public function testListFiltersSearchSortAndMeta(): void
    {
        $t1 = $this->service->save([
            'id_proyek'      => 1,
            'nama_target'    => 'Target Paling Cepat',
            'tanggal_target' => '2026-12-02',
            'urgensi'        => 'rendah',
            'kavling_ids'    => [101],
        ], 10);

        $t2 = $this->service->save([
            'id_proyek'      => 1,
            'nama_target'    => 'Target Darurat Blok A2',
            'tanggal_target' => '2026-12-12',
            'urgensi'        => 'urgent',
            'kavling_ids'    => [102],
        ], 11);

        $this->service->updateStatus($t1['id'], 1, 'selesai', null, 10);

        $listAktif = $this->service->list(1, ['status' => 'aktif']);
        $this->assertSame(['aktif' => 1, 'selesai' => 1, 'batal' => 0], $listAktif['counts']);
        $this->assertCount(1, $listAktif['items']);
        $this->assertSame($t2['id'], $listAktif['items'][0]['id']);

        // Search by no_kavling (A2)
        $searchKavling = $this->service->list(1, ['status' => 'aktif', 'q' => 'A2']);
        $this->assertCount(1, $searchKavling['items']);
        $this->assertSame($t2['id'], $searchKavling['items'][0]['id']);

        // Meta response
        $meta = $this->service->getMeta(1);
        $this->assertSame(3, $meta['max_canvas_overlays']);
        $this->assertCount(4, $meta['urgensi_options']);
        $this->assertCount(3, $meta['status_options']);
        $this->assertCount(4, $meta['users']); // 4 user aktif, user 14 tidak aktif
        $this->assertCount(2, $meta['kavlings']); // hanya kavling proyek 1 (101, 102)
    }

    private function resetSchema(): void
    {
        $tables = [
            'db_target_kerja_komentar',
            'db_target_kerja_pic',
            'db_target_kerja_kavling',
            'db_target_kerja',
            'db_config_shape',
            'db_kavling',
            'db_jalan',
            'db_cluster',
            'db_auth_groups_users',
            'db_auth_groups',
            'db_users',
        ];

        foreach ($tables as $table) {
            $this->conn->query("DROP TABLE IF EXISTS {$table}");
        }

        $this->conn->query('CREATE TABLE db_users (
            id INTEGER PRIMARY KEY,
            username TEXT,
            name TEXT NULL,
            active INTEGER DEFAULT 1,
            deleted_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_auth_groups (
            id INTEGER PRIMARY KEY,
            name TEXT
        )');

        $this->conn->query('CREATE TABLE db_auth_groups_users (
            group_id INTEGER,
            user_id INTEGER
        )');

        $this->conn->query('CREATE TABLE db_cluster (
            id_cluster INTEGER PRIMARY KEY,
            id_proyek INTEGER,
            nama_cluster TEXT
        )');

        $this->conn->query('CREATE TABLE db_jalan (
            id_jalan INTEGER PRIMARY KEY,
            id_cluster INTEGER,
            nama_jalan TEXT
        )');

        $this->conn->query('CREATE TABLE db_kavling (
            id_kavling INTEGER PRIMARY KEY,
            id_jalan INTEGER,
            no_kavling TEXT,
            points TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_config_shape (
            config_name TEXT PRIMARY KEY,
            fill TEXT NULL,
            stroke TEXT NULL,
            strokeWidth INTEGER DEFAULT 0,
            dashed TEXT NULL,
            keterangan TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_target_kerja (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_proyek INTEGER NOT NULL,
            nama_target TEXT NOT NULL,
            deskripsi TEXT NULL,
            tanggal_target TEXT NOT NULL,
            urgensi TEXT DEFAULT "normal",
            status TEXT DEFAULT "aktif",
            created_by INTEGER NOT NULL,
            updated_by INTEGER NULL,
            created_at TEXT NULL,
            updated_at TEXT NULL,
            deleted_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_target_kerja_kavling (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_target_kerja INTEGER NOT NULL,
            id_kavling INTEGER NOT NULL,
            created_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_target_kerja_pic (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_target_kerja INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            created_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_target_kerja_komentar (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_target_kerja INTEGER NOT NULL,
            parent_id INTEGER NULL,
            user_id INTEGER NOT NULL,
            komentar TEXT NOT NULL,
            tagged_user_ids TEXT NULL,
            created_at TEXT NULL,
            updated_at TEXT NULL,
            deleted_at TEXT NULL
        )');

        $this->conn->resetDataCache();
    }

    private function seedFixtures(): void
    {
        $this->conn->table('users')->insertBatch([
            ['id' => 10, 'username' => 'budi', 'name' => 'Budi Pembuat', 'active' => 1, 'deleted_at' => null],
            ['id' => 11, 'username' => 'andi', 'name' => 'Andi Produksi', 'active' => 1, 'deleted_at' => null],
            ['id' => 12, 'username' => 'citra', 'name' => 'Citra Legal', 'active' => 1, 'deleted_at' => null],
            ['id' => 13, 'username' => 'dina', 'name' => 'Dina Planning', 'active' => 1, 'deleted_at' => null],
            ['id' => 14, 'username' => 'nonaktif', 'name' => 'User Nonaktif', 'active' => 0, 'deleted_at' => null],
        ]);

        $this->conn->table('auth_groups')->insertBatch([
            ['id' => 4, 'name' => 'MKDT'],
            ['id' => 5, 'name' => 'Legal'],
            ['id' => 6, 'name' => 'Planning'],
            ['id' => 7, 'name' => 'Produksi'],
        ]);

        $this->conn->table('auth_groups_users')->insertBatch([
            ['group_id' => 4, 'user_id' => 10],
            ['group_id' => 7, 'user_id' => 11],
            ['group_id' => 5, 'user_id' => 12],
            ['group_id' => 6, 'user_id' => 13],
        ]);

        $this->conn->table('cluster')->insertBatch([
            ['id_cluster' => 1, 'id_proyek' => 1, 'nama_cluster' => 'Cluster A'],
            ['id_cluster' => 2, 'id_proyek' => 2, 'nama_cluster' => 'Cluster Proyek 2'],
        ]);

        $this->conn->table('jalan')->insertBatch([
            ['id_jalan' => 1, 'id_cluster' => 1, 'nama_jalan' => 'Jl. Mawar'],
            ['id_jalan' => 2, 'id_cluster' => 2, 'nama_jalan' => 'Jl. Melati'],
        ]);

        $this->conn->table('kavling')->insertBatch([
            ['id_kavling' => 101, 'id_jalan' => 1, 'no_kavling' => 'A1', 'points' => '[[0,0],[10,0],[10,10]]'],
            ['id_kavling' => 102, 'id_jalan' => 1, 'no_kavling' => 'A2', 'points' => '[[10,0],[20,0],[20,10]]'],
            ['id_kavling' => 201, 'id_jalan' => 2, 'no_kavling' => 'B1', 'points' => '[[0,0],[5,0],[5,5]]'],
        ]);

        $this->conn->table('config_shape')->insertBatch([
            ['config_name' => 'Target Kerja Rendah', 'fill' => '#10b981', 'stroke' => '#10b981', 'strokeWidth' => 3, 'dashed' => ''],
            ['config_name' => 'Target Kerja Normal', 'fill' => '#2563eb', 'stroke' => '#2563eb', 'strokeWidth' => 3, 'dashed' => ''],
            ['config_name' => 'Target Kerja Tinggi', 'fill' => '#f97316', 'stroke' => '#f97316', 'strokeWidth' => 3, 'dashed' => ''],
            ['config_name' => 'Target Kerja Urgent', 'fill' => '#ea5455', 'stroke' => '#ea5455', 'strokeWidth' => 3, 'dashed' => ''],
        ]);
    }
}

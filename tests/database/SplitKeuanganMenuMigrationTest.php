<?php

require_once APPPATH . 'Database/Migrations/2026-11-26-000003_SplitKeuanganMenuCashInOut.php';

use App\Database\Migrations\SplitKeuanganMenuCashInOut;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class SplitKeuanganMenuMigrationTest extends CIUnitTestCase
{
    private BaseConnection $testDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDb = Database::connect([
            'DBDriver'    => 'SQLite3',
            'database'    => ':memory:',
            'DBPrefix'    => '',
            'DBDebug'     => true,
            'foreignKeys' => false,
        ], false);

        $this->createSchema();
        $this->seedBaselineFixture();
    }

    protected function tearDown(): void
    {
        $this->testDb->close();
        parent::tearDown();
    }

    public function testUpSplitsKeuanganMenuIntoCashInAndCashOutAndSyncsAccess(): void
    {
        $migration = new SplitKeuanganMenuCashInOut(Database::forge($this->testDb));
        $migration->up();

        // 1. Parent lama (id=20) menjadi Keuangan Cash In
        $cashIn = $this->getMenuById(20);
        $this->assertNotNull($cashIn);
        $this->assertSame('Keuangan Cash In', $cashIn['name']);
        $this->assertSame('keuangan-cash-in', $cashIn['slug']);
        $this->assertSame('arrow-down-circle', $cashIn['icon']);
        $this->assertSame(0, (int) $cashIn['parent_id']);
        $this->assertSame(20, (int) $cashIn['sort_order']);

        // 2. Parent baru Keuangan Cash Out dibuat tepat di bawahnya
        $cashOut = $this->getMenuBySlug('keuangan-cash-out');
        $this->assertNotNull($cashOut);
        $cashOutId = (int) $cashOut['id'];
        $this->assertSame('Keuangan Cash Out', $cashOut['name']);
        $this->assertSame('#', $cashOut['url']);
        $this->assertSame('arrow-up-circle', $cashOut['icon']);
        $this->assertSame(0, (int) $cashOut['parent_id']);
        $this->assertSame(1, (int) $cashOut['is_active']);
        $this->assertSame(21, (int) $cashOut['sort_order']);

        // 3. Root menu setelahnya bergeser +1, sebelumnya tetap
        $this->assertSame(1, (int) $this->getMenuById(1)['sort_order']);
        $this->assertSame(22, (int) $this->getMenuById(21)['sort_order']);
        $this->assertSame(23, (int) $this->getMenuById(22)['sort_order']);

        // 4. 3 submenu Cash In tetap di parent 20; 6 submenu Cash Out pindah ke parent Cash Out
        foreach ([101, 102, 103] as $cashInChildId) {
            $this->assertSame(20, (int) $this->getMenuById($cashInChildId)['parent_id']);
        }
        foreach ([201, 202, 203, 204, 205, 206] as $cashOutChildId) {
            $this->assertSame($cashOutId, (int) $this->getMenuById($cashOutChildId)['parent_id']);
        }

        // 5. menu_roles untuk Keuangan Cash Out hanya berisi grup yang punya akses ke minimal 1 child Cash Out
        $cashOutGroups = $this->getMenuRoleGroupIds($cashOutId);
        $this->assertSame([1, 2, 3, 6], $cashOutGroups);
        $this->assertNotContains(4, $cashOutGroups); // MKDT
        $this->assertNotContains(9, $cashOutGroups); // Umum/Sales/Pajak

        // 6. Sinkronisasi menu_user_access
        $this->assertSame('deny', $this->getUserAccessType(12, $cashOutId));  // deny parent 20, tanpa allow child Cash Out
        $this->assertNull($this->getUserAccessType(13, $cashOutId));          // deny parent 20, tapi punya explicit allow child 203 -> tidak diblokir
        $this->assertSame('allow', $this->getUserAccessType(14, $cashOutId)); // allow parent 20 + akses role child 202
        $this->assertNull($this->getUserAccessType(15, $cashOutId));          // allow parent 20 tanpa akses child Cash Out

        // 7. Verifikasi MenuAccessService::getMenuTreeForUser() & canAccessUrl()
        $menuAccess = $this->createMenuAccessService();

        // User 10 (Keuangan): melihat kedua parent (Cash In: 3 child, Cash Out: 6 child)
        $keuanganTree = $menuAccess->getMenuTreeForUser(10);
        $keuanganParents = $this->indexTreeByName($keuanganTree);
        $this->assertArrayHasKey('Keuangan Cash In', $keuanganParents);
        $this->assertArrayHasKey('Keuangan Cash Out', $keuanganParents);
        $this->assertCount(3, $keuanganParents['Keuangan Cash In']->children);
        $this->assertCount(6, $keuanganParents['Keuangan Cash Out']->children);
        $this->assertTrue($menuAccess->canAccessUrl(10, 'tagihan/list'));
        $this->assertTrue($menuAccess->canAccessUrl(10, 'keuangan/cashout'));

        // User 11 (MKDT): hanya melihat Keuangan Cash In, tidak melihat Keuangan Cash Out
        $mkdtTree = $menuAccess->getMenuTreeForUser(11);
        $mkdtParents = $this->indexTreeByName($mkdtTree);
        $this->assertArrayHasKey('Keuangan Cash In', $mkdtParents);
        $this->assertArrayNotHasKey('Keuangan Cash Out', $mkdtParents);
        $this->assertCount(3, $mkdtParents['Keuangan Cash In']->children);
        $this->assertTrue($menuAccess->canAccessUrl(11, 'tagihan/list'));
        $this->assertFalse($menuAccess->canAccessUrl(11, 'keuangan/cashout'));

        // User 13 (MKDT dengan deny parent 20 + explicit allow child 203): includeAncestors() membuka Keuangan Cash Out
        $overrideTree = $menuAccess->getMenuTreeForUser(13);
        $overrideParents = $this->indexTreeByName($overrideTree);
        $this->assertArrayNotHasKey('Keuangan Cash In', $overrideParents);
        $this->assertArrayHasKey('Keuangan Cash Out', $overrideParents);
        $this->assertCount(1, $overrideParents['Keuangan Cash Out']->children);
        $this->assertSame('keuangan/cashout', $overrideParents['Keuangan Cash Out']->children[0]->url);
        $this->assertFalse($menuAccess->canAccessUrl(13, 'tagihan/list'));
        $this->assertTrue($menuAccess->canAccessUrl(13, 'keuangan/cashout'));
    }

    public function testUpIsIdempotentWhenRunMultipleTimes(): void
    {
        $migration = new SplitKeuanganMenuCashInOut(Database::forge($this->testDb));
        $migration->up();

        $firstCashOut = $this->getMenuBySlug('keuangan-cash-out');
        $this->assertNotNull($firstCashOut);
        $firstCashOutId = (int) $firstCashOut['id'];
        $firstRoleCount = $this->testDb->table('menu_roles')->where('id_menu', $firstCashOutId)->countAllResults();
        $firstOverrideCount = $this->testDb->table('menu_user_access')->where('id_menu', $firstCashOutId)->countAllResults();

        // Jalankan up() kedua kali
        $migration->up();

        $cashOutRows = $this->testDb->table('menus')
            ->where('slug', 'keuangan-cash-out')
            ->get()
            ->getResultArray();
        $this->assertCount(1, $cashOutRows);
        $this->assertSame($firstCashOutId, (int) $cashOutRows[0]['id']);

        // sort_order tidak bergeser dua kali
        $this->assertSame(20, (int) $this->getMenuById(20)['sort_order']);
        $this->assertSame(21, (int) $cashOutRows[0]['sort_order']);
        $this->assertSame(22, (int) $this->getMenuById(21)['sort_order']);
        $this->assertSame(23, (int) $this->getMenuById(22)['sort_order']);

        // Tidak ada duplikasi menu_roles maupun menu_user_access
        $this->assertSame($firstRoleCount, $this->testDb->table('menu_roles')->where('id_menu', $firstCashOutId)->countAllResults());
        $this->assertSame($firstOverrideCount, $this->testDb->table('menu_user_access')->where('id_menu', $firstCashOutId)->countAllResults());
    }

    public function testDownRestoresOriginalKeuanganMenuAndAllowsCleanReMigration(): void
    {
        $migration = new SplitKeuanganMenuCashInOut(Database::forge($this->testDb));
        $migration->up();

        $cashOut = $this->getMenuBySlug('keuangan-cash-out');
        $this->assertNotNull($cashOut);
        $cashOutId = (int) $cashOut['id'];

        // Jalankan rollback down()
        $migration->down();

        // 1. 6 submenu Cash Out kembali ke parent_id = 20
        foreach ([201, 202, 203, 204, 205, 206] as $cashOutChildId) {
            $this->assertSame(20, (int) $this->getMenuById($cashOutChildId)['parent_id']);
        }

        // 2. Parent id=20 kembali seperti semula
        $legacyParent = $this->getMenuById(20);
        $this->assertNotNull($legacyParent);
        $this->assertSame('Keuangan', $legacyParent['name']);
        $this->assertNull($legacyParent['slug']);
        $this->assertSame('dollar-sign', $legacyParent['icon']);
        $this->assertSame(20, (int) $legacyParent['sort_order']);

        // 3. Parent Keuangan Cash Out & relasinya terhapus
        $this->assertNull($this->getMenuById($cashOutId));
        $this->assertNull($this->getMenuBySlug('keuangan-cash-out'));
        $this->assertSame(0, $this->testDb->table('menu_roles')->where('id_menu', $cashOutId)->countAllResults());
        $this->assertSame(0, $this->testDb->table('menu_user_access')->where('id_menu', $cashOutId)->countAllResults());

        // 4. sort_order root menu kembali seperti semula
        $this->assertSame(1, (int) $this->getMenuById(1)['sort_order']);
        $this->assertSame(21, (int) $this->getMenuById(21)['sort_order']);
        $this->assertSame(22, (int) $this->getMenuById(22)['sort_order']);

        // 5. Re-run up() setelah down() berjalan bersih
        $migration->up();

        $reMigratedCashIn = $this->getMenuById(20);
        $reMigratedCashOut = $this->getMenuBySlug('keuangan-cash-out');
        $this->assertNotNull($reMigratedCashOut);
        $reMigratedCashOutId = (int) $reMigratedCashOut['id'];

        $this->assertSame('Keuangan Cash In', $reMigratedCashIn['name']);
        $this->assertSame(21, (int) $reMigratedCashOut['sort_order']);
        $this->assertSame(22, (int) $this->getMenuById(21)['sort_order']);
        $this->assertSame(23, (int) $this->getMenuById(22)['sort_order']);
        foreach ([201, 202, 203, 204, 205, 206] as $cashOutChildId) {
            $this->assertSame($reMigratedCashOutId, (int) $this->getMenuById($cashOutChildId)['parent_id']);
        }
        $this->assertSame([1, 2, 3, 6], $this->getMenuRoleGroupIds($reMigratedCashOutId));
    }

    public function testFallbackParentLookupAndFallbackGroupsWhenChildRolesMissing(): void
    {
        // Ubah nama parent 20 agar memaksa fallback via CASHIN_FALLBACK_URLS
        $this->testDb->table('menus')
            ->where('id', 20)
            ->update(['name' => 'Finance Legacy']);

        // Kosongkan menu_roles agar memaksa fallback FALLBACK_CASHOUT_GROUPS = [1, 3]
        $this->testDb->table('menu_roles')->truncate();

        $migration = new SplitKeuanganMenuCashInOut(Database::forge($this->testDb));
        $migration->up();

        $cashIn = $this->getMenuById(20);
        $cashOut = $this->getMenuBySlug('keuangan-cash-out');

        $this->assertNotNull($cashOut);
        $this->assertSame('Keuangan Cash In', $cashIn['name']);
        $this->assertSame([1, 3], $this->getMenuRoleGroupIds((int) $cashOut['id']));
    }

    private function createSchema(): void
    {
        $this->testDb->query(<<<'SQL'
            CREATE TABLE menus (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                url TEXT NULL,
                icon TEXT NULL,
                slug TEXT NULL,
                parent_id INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                sort_order INTEGER NOT NULL DEFAULT 0,
                date_add TEXT NULL,
                date_edit TEXT NULL
            )
            SQL);

        $this->testDb->query(<<<'SQL'
            CREATE TABLE menu_roles (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_groups INTEGER NOT NULL,
                id_menu INTEGER NOT NULL,
                created_at TEXT NULL,
                updated_at TEXT NULL,
                UNIQUE(id_groups, id_menu)
            )
            SQL);

        $this->testDb->query(<<<'SQL'
            CREATE TABLE menu_user_access (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_user INTEGER NOT NULL,
                id_menu INTEGER NOT NULL,
                access_type TEXT NOT NULL,
                created_at TEXT NULL,
                updated_at TEXT NULL,
                UNIQUE(id_user, id_menu)
            )
            SQL);

        $this->testDb->query(<<<'SQL'
            CREATE TABLE auth_groups_users (
                group_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL
            )
            SQL);
    }

    private function seedBaselineFixture(): void
    {
        $now = '2026-11-26 10:00:00';

        // Root menus
        $menus = [
            ['id' => 1,  'name' => 'Dashboard', 'url' => 'dashboard', 'icon' => 'home',        'slug' => 'dashboard', 'parent_id' => 0, 'is_active' => 1, 'sort_order' => 1],
            ['id' => 20, 'name' => 'Keuangan',  'url' => '#',         'icon' => 'dollar-sign', 'slug' => null,        'parent_id' => 0, 'is_active' => 1, 'sort_order' => 20],
            ['id' => 21, 'name' => 'Legal',     'url' => '#',         'icon' => 'file-text',   'slug' => 'legal',     'parent_id' => 0, 'is_active' => 1, 'sort_order' => 21],
            ['id' => 22, 'name' => 'Produksi',  'url' => '#',         'icon' => 'tool',        'slug' => 'produksi',  'parent_id' => 0, 'is_active' => 1, 'sort_order' => 22],

            // 3 submenu Cash In
            ['id' => 101, 'name' => 'Tagihan',       'url' => 'tagihan/list',             'icon' => 'circle', 'slug' => 'tagihan-list',       'parent_id' => 20, 'is_active' => 1, 'sort_order' => 1],
            ['id' => 102, 'name' => 'Hasil Akad',    'url' => 'keuangan/hasil-akad/list', 'icon' => 'circle', 'slug' => 'hasil-akad-list',    'parent_id' => 20, 'is_active' => 1, 'sort_order' => 2],
            ['id' => 103, 'name' => 'Riwayat Bayar', 'url' => 'riwayat-bayar',            'icon' => 'circle', 'slug' => 'riwayat-bayar',      'parent_id' => 20, 'is_active' => 1, 'sort_order' => 3],

            // 6 submenu Cash Out
            ['id' => 201, 'name' => 'Cashout Kavling',       'url' => 'cashout/kavling',            'icon' => 'circle', 'slug' => 'cashout-kavling',            'parent_id' => 20, 'is_active' => 1, 'sort_order' => 4],
            ['id' => 202, 'name' => 'Cashout Subkon',        'url' => 'cashout/subkon',             'icon' => 'circle', 'slug' => 'cashout-subkon',             'parent_id' => 20, 'is_active' => 1, 'sort_order' => 5],
            ['id' => 203, 'name' => 'Cashout',               'url' => 'keuangan/cashout',           'icon' => 'circle', 'slug' => 'keuangan-cashout',           'parent_id' => 20, 'is_active' => 1, 'sort_order' => 6],
            ['id' => 204, 'name' => 'Pembayaran Departemen', 'url' => 'keuangan/sumber-pembayaran', 'icon' => 'circle', 'slug' => 'keuangan-sumber-pembayaran', 'parent_id' => 20, 'is_active' => 1, 'sort_order' => 7],
            ['id' => 205, 'name' => 'Master COA',            'url' => 'keuangan/coa',               'icon' => 'circle', 'slug' => 'keuangan-coa',               'parent_id' => 20, 'is_active' => 1, 'sort_order' => 8],
            ['id' => 206, 'name' => 'Laporan Cashout',       'url' => 'keuangan/laporan-cashout',   'icon' => 'circle', 'slug' => 'keuangan-laporan-cashout',   'parent_id' => 20, 'is_active' => 1, 'sort_order' => 9],
        ];

        foreach ($menus as $menu) {
            $this->testDb->table('menus')->insert(array_merge($menu, [
                'date_add'  => $now,
                'date_edit' => $now,
            ]));
        }

        // menu_roles: Admin(1), Direksi(2), Keuangan(3), MKDT(4), Produksi(6), Umum/Sales/Pajak(9)
        $roleMatrix = [
            1 => [1, 20, 101, 102, 103, 201, 202, 203, 204, 205, 206],
            2 => [1, 20, 101, 102, 103, 201, 202],
            3 => [1, 20, 101, 102, 103, 201, 202, 203, 204, 205, 206],
            4 => [1, 20, 101, 102, 103],
            6 => [1, 20, 202],
            9 => [1, 20, 103],
        ];

        foreach ($roleMatrix as $groupId => $menuIds) {
            foreach ($menuIds as $menuId) {
                $this->testDb->table('menu_roles')->insert([
                    'id_groups'  => $groupId,
                    'id_menu'    => $menuId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Users & groups
        $userGroups = [
            ['user_id' => 10, 'group_id' => 3], // Keuangan
            ['user_id' => 11, 'group_id' => 4], // MKDT
            ['user_id' => 12, 'group_id' => 3], // Keuangan (akan diberi deny parent 20)
            ['user_id' => 13, 'group_id' => 4], // MKDT (deny parent 20 + allow child 203)
            ['user_id' => 14, 'group_id' => 6], // Produksi (allow parent 20 + punya role child 202)
            ['user_id' => 15, 'group_id' => 4], // MKDT (allow parent 20, tidak punya akses child Cash Out)
        ];

        foreach ($userGroups as $ug) {
            $this->testDb->table('auth_groups_users')->insert($ug);
        }

        // menu_user_access overrides
        $overrides = [
            ['id_user' => 12, 'id_menu' => 20,  'access_type' => 'deny'],
            ['id_user' => 13, 'id_menu' => 20,  'access_type' => 'deny'],
            ['id_user' => 13, 'id_menu' => 203, 'access_type' => 'allow'],
            ['id_user' => 14, 'id_menu' => 20,  'access_type' => 'allow'],
            ['id_user' => 15, 'id_menu' => 20,  'access_type' => 'allow'],
        ];

        foreach ($overrides as $ov) {
            $this->testDb->table('menu_user_access')->insert(array_merge($ov, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    private function createMenuAccessService(): MenuAccessService
    {
        $db = $this->testDb;

        return new class ($db) extends MenuAccessService {
            public function __construct(BaseConnection $db)
            {
                $this->db = $db;
            }
        };
    }

    private function getMenuById(int $id): ?array
    {
        $row = $this->testDb->table('menus')->where('id', $id)->get()->getRowArray();

        return $row ?: null;
    }

    private function getMenuBySlug(string $slug): ?array
    {
        $row = $this->testDb->table('menus')->where('slug', $slug)->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * @return int[]
     */
    private function getMenuRoleGroupIds(int $menuId): array
    {
        $rows = $this->testDb->table('menu_roles')
            ->select('id_groups')
            ->where('id_menu', $menuId)
            ->orderBy('id_groups', 'ASC')
            ->get()
            ->getResultArray();

        return array_map(static fn (array $row): int => (int) $row['id_groups'], $rows);
    }

    private function getUserAccessType(int $userId, int $menuId): ?string
    {
        $row = $this->testDb->table('menu_user_access')
            ->select('access_type')
            ->where('id_user', $userId)
            ->where('id_menu', $menuId)
            ->get()
            ->getRowArray();

        return $row ? (string) $row['access_type'] : null;
    }

    /**
     * @param object[] $tree
     * @return array<string, object>
     */
    private function indexTreeByName(array $tree): array
    {
        $indexed = [];
        foreach ($tree as $node) {
            $indexed[(string) $node->name] = $node;
        }

        return $indexed;
    }
}

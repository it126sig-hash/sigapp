<?php

require_once APPPATH . 'Database/Migrations/2026-11-28-000001_AddKelolaPajakMenuAndSiteplanRole10.php';
require_once APPPATH . 'Database/Migrations/2026-11-28-000002_PromotePajakTopLevelMenu.php';

use App\Database\Migrations\AddKelolaPajakMenuAndSiteplanRole10;
use App\Database\Migrations\PromotePajakTopLevelMenu;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class PajakMenuPromotionTest extends CIUnitTestCase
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

    public function testUpPromotesPajakToTopLevelAndPrunesEmptyCashOutParentForRole10(): void
    {
        $migration = new PromotePajakTopLevelMenu(Database::forge($this->testDb));
        $migration->up();

        // 1. Menu Pajak (id=64) menjadi top-level mandiri
        $pajakMenu = $this->getMenuById(64);
        $this->assertNotNull($pajakMenu);
        $this->assertSame(0, (int) $pajakMenu['parent_id']);
        $this->assertSame('Pajak', $pajakMenu['name']);
        $this->assertSame('pajak', $pajakMenu['url']);
        $this->assertSame('pajak', $pajakMenu['slug']);
        $this->assertSame('percent', $pajakMenu['icon']);
        $this->assertSame(1, (int) $pajakMenu['is_active']);
        $this->assertSame(22, (int) $pajakMenu['sort_order']);

        // Root menu setelahnya bergeser +1 tanpa bentrok
        $this->assertSame(21, (int) $this->getMenuById(63)['sort_order']);
        $this->assertSame(23, (int) $this->getMenuById(38)['sort_order']);
        $this->assertSame(24, (int) $this->getMenuById(52)['sort_order']);

        // 2. menu_roles untuk Pajak mencakup Role 1, 3, dan 10
        $this->assertSame([1, 3, 10], $this->getMenuRoleGroupIds(64));

        // 3. Role 10 dihapus dari parent Keuangan Cash Out (id=63) karena tidak ada submenu aktif lain
        $cashOutGroups = $this->getMenuRoleGroupIds(63);
        $this->assertSame([1, 3], $cashOutGroups);
        $this->assertNotContains(10, $cashOutGroups);

        // 4. Verifikasi MenuAccessService untuk Role 1, 3, dan 10
        $menuAccess = $this->createMenuAccessService();

        // Role 1 (Admin) - User 101
        $adminParents = $this->indexTreeByName($menuAccess->getMenuTreeForUser(101));
        $this->assertArrayHasKey('Pajak', $adminParents);
        $this->assertArrayHasKey('Keuangan Cash Out', $adminParents);
        $this->assertSame('pajak', $adminParents['Pajak']->url);
        $this->assertTrue($menuAccess->canAccessUrl(101, 'pajak'));

        // Role 3 (Keuangan) - User 103
        $keuanganParents = $this->indexTreeByName($menuAccess->getMenuTreeForUser(103));
        $this->assertArrayHasKey('Pajak', $keuanganParents);
        $this->assertArrayHasKey('Keuangan Cash Out', $keuanganParents);
        $this->assertCount(1, $keuanganParents['Keuangan Cash Out']->children); // Cashout Kavling tetap ada
        $this->assertTrue($menuAccess->canAccessUrl(103, 'pajak'));

        // Role 10 (Pajak) - User 110: melihat Pajak top-level, TIDAK melihat Keuangan Cash Out kosong
        $pajakParents = $this->indexTreeByName($menuAccess->getMenuTreeForUser(110));
        $this->assertArrayHasKey('Pajak', $pajakParents);
        $this->assertCount(0, $pajakParents['Pajak']->children);
        $this->assertArrayNotHasKey('Keuangan Cash Out', $pajakParents);
        $this->assertTrue($menuAccess->canAccessUrl(110, 'pajak'));
        $this->assertFalse($menuAccess->canAccessUrl(110, 'keuangan/pajak'));

        // Role 4 (MKDT) - User 104: tidak punya akses menu Pajak
        $mkdtParents = $this->indexTreeByName($menuAccess->getMenuTreeForUser(104));
        $this->assertArrayNotHasKey('Pajak', $mkdtParents);
        $this->assertFalse($menuAccess->canAccessUrl(104, 'pajak'));
    }

    public function testUpIsIdempotentWhenRunMultipleTimes(): void
    {
        $migration = new PromotePajakTopLevelMenu(Database::forge($this->testDb));
        $migration->up();
        $migration->up();

        $pajakRows = $this->testDb->table('menus')->where('slug', 'pajak')->get()->getResultArray();
        $this->assertCount(1, $pajakRows);
        $this->assertSame(64, (int) $pajakRows[0]['id']);
        $this->assertSame(22, (int) $pajakRows[0]['sort_order']);

        // sort_order root lain tidak bergeser dua kali
        $this->assertSame(23, (int) $this->getMenuById(38)['sort_order']);
        $this->assertSame(24, (int) $this->getMenuById(52)['sort_order']);

        // Tidak ada duplikasi menu_roles
        $this->assertSame([1, 3, 10], $this->getMenuRoleGroupIds(64));
        $this->assertSame([1, 3], $this->getMenuRoleGroupIds(63));
    }

    public function testDownRestoresLegacySubmenuAndCleanReMigration(): void
    {
        $migration = new PromotePajakTopLevelMenu(Database::forge($this->testDb));
        $migration->up();
        $migration->down();

        $restored = $this->getMenuById(64);
        $this->assertNotNull($restored);
        $this->assertSame(63, (int) $restored['parent_id']);
        $this->assertSame('Kelola Pajak', $restored['name']);
        $this->assertSame('keuangan/pajak', $restored['url']);
        $this->assertSame('keuangan-pajak', $restored['slug']);
        $this->assertSame('circle', $restored['icon']);

        // sort_order root kembali seperti semula
        $this->assertSame(22, (int) $this->getMenuById(38)['sort_order']);
        $this->assertSame(23, (int) $this->getMenuById(52)['sort_order']);

        // Role 10 kembali mendapat akses parent Keuangan Cash Out (id=63)
        $this->assertSame([1, 3, 10], $this->getMenuRoleGroupIds(63));
        $this->assertSame([1, 3, 10], $this->getMenuRoleGroupIds(64));

        // Re-run up()
        $migration->up();
        $rePromoted = $this->getMenuById(64);
        $this->assertSame(0, (int) $rePromoted['parent_id']);
        $this->assertSame('pajak', $rePromoted['url']);
        $this->assertSame([1, 3], $this->getMenuRoleGroupIds(63));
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
        $now = '2026-11-28 08:48:35';

        $menus = [
            ['id' => 1,  'name' => 'Home',                  'url' => '/',               'icon' => 'home',              'slug' => null,                'parent_id' => 0,  'is_active' => 1, 'sort_order' => 1],
            ['id' => 20, 'name' => 'Keuangan Cash In',      'url' => '#',               'icon' => 'arrow-down-circle', 'slug' => 'keuangan-cash-in',  'parent_id' => 0,  'is_active' => 1, 'sort_order' => 20],
            ['id' => 63, 'name' => 'Keuangan Cash Out',     'url' => '#',               'icon' => 'arrow-up-circle',   'slug' => 'keuangan-cash-out', 'parent_id' => 0,  'is_active' => 1, 'sort_order' => 21],
            ['id' => 38, 'name' => 'Tiket Masalah',         'url' => 'tiket-masalah',   'icon' => 'alert-circle',      'slug' => 'tiket-masalah',     'parent_id' => 0,  'is_active' => 1, 'sort_order' => 22],
            ['id' => 52, 'name' => 'Permohonan & Approval', 'url' => 'permohonan',      'icon' => 'check-square',      'slug' => 'permohonan',        'parent_id' => 0,  'is_active' => 1, 'sort_order' => 23],
            ['id' => 37, 'name' => 'Cashout Kavling',       'url' => 'cashout/kavling', 'icon' => 'circle',            'slug' => 'cashout-kavling',   'parent_id' => 63, 'is_active' => 1, 'sort_order' => 3],
        ];

        foreach ($menus as $menu) {
            $this->testDb->table('menus')->insert(array_merge($menu, [
                'date_add'  => $now,
                'date_edit' => $now,
            ]));
        }

        // Seed menu_roles awal sebelum AddKelolaPajakMenuAndSiteplanRole10
        foreach ([1, 3] as $groupId) {
            foreach ([1, 20, 63, 37] as $menuId) {
                $this->testDb->table('menu_roles')->insert([
                    'id_groups'  => $groupId,
                    'id_menu'    => $menuId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Jalankan Fase A migration untuk membuat row Kelola Pajak (id=64) dan mapping Role 10 ke parent 63
        $faseA = new AddKelolaPajakMenuAndSiteplanRole10(Database::forge($this->testDb));
        $faseA->up();

        // Users & groups
        $userGroups = [
            ['user_id' => 101, 'group_id' => 1],  // Admin
            ['user_id' => 103, 'group_id' => 3],  // Keuangan
            ['user_id' => 104, 'group_id' => 4],  // MKDT
            ['user_id' => 110, 'group_id' => 10], // Pajak
        ];

        foreach ($userGroups as $ug) {
            $this->testDb->table('auth_groups_users')->insert($ug);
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

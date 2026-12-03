<?php

use App\Database\Migrations\CreateNotificationEventTypesTable;
use App\Database\Migrations\CreateUserNotificationPreferencesTable;
use App\Database\Seeds\NotificationEventTypeSeeder;
use App\Enums\NotificationEvent;
use App\Services\Notifikasi\NotificationPreferenceService;
use App\Support\NotificationTaxonomy;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

require_once APPPATH . 'Database/Migrations/2026-09-06-143326_CreateNotificationEventTypesTable.php';
require_once APPPATH . 'Database/Migrations/2026-09-06-143326_CreateUserNotificationPreferencesTable.php';

final class PembayaranTagihanNotificationTest extends CIUnitTestCase
{
    private ?BaseConnection $memoryDb = null;

    protected function tearDown(): void
    {
        if ($this->memoryDb !== null) {
            $this->memoryDb->close();
            $this->memoryDb = null;
        }

        parent::tearDown();
    }

    public function testNotificationEventConstantAndRegistryList(): void
    {
        $this->assertSame('pembayaran_tagihan', NotificationEvent::PEMBAYARAN_TAGIHAN);
        $this->assertContains(NotificationEvent::PEMBAYARAN_TAGIHAN, NotificationEvent::all());
        $this->assertSame(
            NotificationEvent::PEMBAYARAN_TAGIHAN,
            NotificationEvent::fromLegacyType('pembayaran_tagihan')
        );
    }

    public function testNotificationTaxonomyResolvesKavlingAndNupPayloads(): void
    {
        $kavlingResolved = NotificationTaxonomy::resolve([
            'type'        => NotificationEvent::PEMBAYARAN_TAGIHAN,
            'event_type'  => NotificationEvent::PEMBAYARAN_TAGIHAN,
            'action_url'  => 'siteplan/view?id_kavling=42&tab=tagihan',
            'notif'       => 'Pembayaran Rp 5.000.000 untuk Kavling Jl. Mawar No. A-01 (Budi Santoso) berhasil disimpan [Angsuran 1 (Rp 5.000.000)]. Status: Lunas',
            'id_kavling'  => 42,
            'id_konsumen' => 10,
            'id_proyek'   => 1,
        ]);

        $this->assertSame(NotificationEvent::PEMBAYARAN_TAGIHAN, $kavlingResolved['event_type']);
        $this->assertSame('keuangan', $kavlingResolved['category']);
        $this->assertSame(NotificationTaxonomy::INTENT_OPERATIONAL_INFO, $kavlingResolved['intent']);
        $this->assertSame('keuangan', $kavlingResolved['target_module']);
        $this->assertSame(42, $kavlingResolved['ref_id']);
        $this->assertSame([
            'path'  => '/siteplan',
            'query' => [
                'tab'        => 'keuangan',
                'id_kavling' => '42',
            ],
        ], $kavlingResolved['spa_route']);

        $nupResolved = NotificationTaxonomy::resolve([
            'type'        => NotificationEvent::PEMBAYARAN_TAGIHAN,
            'event_type'  => NotificationEvent::PEMBAYARAN_TAGIHAN,
            'action_url'  => 'list-kavling',
            'notif'       => 'Pembayaran Rp 2.500.000 untuk NUP NUP-2026-009 (Siti Aminah) berhasil disimpan [DP NUP 1 (Rp 2.500.000)]. Sisa tagihan: Rp 2.500.000',
            'id_kavling'  => null,
            'id_konsumen' => 11,
            'id_proyek'   => 1,
        ]);

        $this->assertSame(NotificationEvent::PEMBAYARAN_TAGIHAN, $nupResolved['event_type']);
        $this->assertSame('keuangan', $nupResolved['category']);
        $this->assertSame(NotificationTaxonomy::INTENT_OPERATIONAL_INFO, $nupResolved['intent']);
        $this->assertSame('keuangan', $nupResolved['target_module']);
        $this->assertSame(11, $nupResolved['ref_id']);
        $this->assertSame([
            'path'  => '/list-kavling',
            'query' => [],
        ], $nupResolved['spa_route']);
    }

    public function testSeederAndPreferenceServiceDefaultsAndGroupOptIn(): void
    {
        $this->memoryDb = Database::connect([
            'DBDriver'    => 'SQLite3',
            'database'    => ':memory:',
            'DBPrefix'    => '',
            'DBDebug'     => true,
            'foreignKeys' => false,
        ], false);

        $forge = Database::forge($this->memoryDb);
        (new CreateNotificationEventTypesTable($forge))->up();
        (new CreateUserNotificationPreferencesTable($forge))->up();

        $this->memoryDb->query('CREATE TABLE auth_groups_users (
            group_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL
        )');

        $this->memoryDb->resetDataCache();

        (new NotificationEventTypeSeeder(new Database(), $this->memoryDb))->run();

        $eventRow = $this->memoryDb->table('notification_event_types')
            ->where('event_type', NotificationEvent::PEMBAYARAN_TAGIHAN)
            ->get()
            ->getRowArray();

        $this->assertNotNull($eventRow);
        $this->assertSame('keuangan', $eventRow['category']);
        $this->assertSame(1, (int) $eventRow['default_in_app']);
        $this->assertSame(1, (int) $eventRow['default_email']);
        $this->assertSame(1, (int) $eventRow['default_web_push']);
        $this->assertSame(0, (int) $eventRow['is_mandatory']);
        $this->assertSame('4;9', $eventRow['relevant_groups']);

        $this->memoryDb->table('auth_groups_users')->insertBatch([
            ['user_id' => 104, 'group_id' => 4], // MKDT
            ['user_id' => 109, 'group_id' => 9], // Direksi
            ['user_id' => 103, 'group_id' => 3], // Keuangan (di luar '4;9')
        ]);

        $prefService = new NotificationPreferenceService($this->memoryDb);

        $findPref = static function (array $prefs, string $eventType): array {
            foreach ($prefs as $item) {
                if (($item['event_type'] ?? null) === $eventType) {
                    return $item;
                }
            }
            throw new RuntimeException('Event preference not found: ' . $eventType);
        };

        $mkdtPref = $findPref($prefService->getUserPreferences(104), NotificationEvent::PEMBAYARAN_TAGIHAN);
        $this->assertTrue($mkdtPref['in_app']);
        $this->assertTrue($mkdtPref['email']);
        $this->assertTrue($mkdtPref['web_push']);
        $this->assertFalse($mkdtPref['is_mandatory']);
        $this->assertSame('4;9', $mkdtPref['relevant_groups']);

        $direksiPref = $findPref($prefService->getUserPreferences(109), NotificationEvent::PEMBAYARAN_TAGIHAN);
        $this->assertTrue($direksiPref['in_app']);
        $this->assertTrue($direksiPref['email']);
        $this->assertTrue($direksiPref['web_push']);

        $keuanganDefaultPref = $findPref($prefService->getUserPreferences(103), NotificationEvent::PEMBAYARAN_TAGIHAN);
        $this->assertFalse($keuanganDefaultPref['in_app']);
        $this->assertFalse($keuanganDefaultPref['email']);
        $this->assertFalse($keuanganDefaultPref['web_push']);

        // Opt-in eksplisit oleh user group 3 (Keuangan)
        $prefService->savePreferences(103, [
            NotificationEvent::PEMBAYARAN_TAGIHAN => [
                'in_app'   => true,
                'email'    => false,
                'web_push' => true,
            ],
        ]);

        $keuanganOptInPref = $findPref($prefService->getUserPreferences(103), NotificationEvent::PEMBAYARAN_TAGIHAN);
        $this->assertTrue($keuanganOptInPref['in_app']);
        $this->assertFalse($keuanganOptInPref['email']);
        $this->assertTrue($keuanganOptInPref['web_push']);
    }
}

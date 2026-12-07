<?php

use App\Controllers\Api\Copilot\MemoryController;
use App\Exceptions\ServiceException;
use App\Repositories\AuditTrail\HistoryRepository;
use App\Repositories\Copilot\MemoryRepository;
use App\Repositories\Copilot\MessageRepository;
use App\Repositories\Copilot\SettingRepository;
use App\Repositories\Proyek\ProyekRepository;
use App\Services\AuditTrail\HistoryService;
use App\Services\Copilot\CopilotAuthorizer;
use App\Services\Copilot\CopilotOrchestrator;
use App\Services\Copilot\LlmProviderFactory;
use App\Services\Copilot\LlmProviderInterface;
use App\Services\Copilot\LlmResponse;
use App\Services\Copilot\MemoryService;
use App\Services\Copilot\PiiGuard;
use App\Services\Copilot\ToolRegistry;
use App\Services\Copilot\Tools\SaveUserMemoryTool;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Copilot as CopilotConfig;
use Config\Database;

final class MemoryAndAccessTest extends CIUnitTestCase
{
    public function testAuthorizerCanRecallAndManageMemoryAcrossAllFourScopes(): void
    {
        $groupMap = [
            101 => [1], // Admin
            103 => [3], // Keuangan
            105 => [5], // Legal
            199 => [5], // No copilot menu access
        ];

        $menuAccess = $this->createMock(MenuAccessService::class);
        $menuAccess->method('getUserGroupIds')
            ->willReturnCallback(static fn (int $uid): array => $groupMap[$uid] ?? []);
        $menuAccess->method('canAccessUrl')
            ->willReturnCallback(static fn (int $uid, string $url): bool => $url === 'copilot' && $uid !== 199 && isset($groupMap[$uid]));

        $proyekRepo = $this->createMock(ProyekRepository::class);
        $proyekRepo->method('getAccessibleForUser')
            ->willReturnCallback(static function (int $uid, bool $isAdmin): array {
                if ($isAdmin || $uid === 103) {
                    return [
                        (object) ['id_proyek' => 11, 'nama_proyek' => 'Proyek A'],
                        (object) ['id_proyek' => 13, 'nama_proyek' => 'Proyek B'],
                    ];
                }

                return [
                    (object) ['id_proyek' => 11, 'nama_proyek' => 'Proyek A'],
                ];
            });

        $authorizer = new CopilotAuthorizer($menuAccess, $proyekRepo, new CopilotConfig());

        // Inactive memory always denied
        $this->assertFalse($authorizer->canRecallMemory(101, [
            'scope'     => 'global',
            'is_active' => 0,
        ]));

        // User without Copilot access denied
        $this->assertFalse($authorizer->canRecallMemory(199, [
            'scope'     => 'global',
            'is_active' => 1,
        ]));
        $this->assertFalse($authorizer->canManageMemory(199, 'user', 199));

        // Global scope
        $this->assertTrue($authorizer->canRecallMemory(105, [
            'scope'     => 'global',
            'is_active' => 1,
        ]));

        // Group scope
        $keuanganGroupMem = [
            'scope'           => 'group',
            'target_group_id' => 3,
            'is_active'       => 1,
        ];
        $this->assertTrue($authorizer->canRecallMemory(103, $keuanganGroupMem));
        $this->assertTrue($authorizer->canRecallMemory(101, $keuanganGroupMem)); // Admin allowed
        $this->assertFalse($authorizer->canRecallMemory(105, $keuanganGroupMem)); // Legal denied

        // Project scope
        $proyekBMem = [
            'scope'     => 'project',
            'id_proyek' => 13,
            'is_active' => 1,
        ];
        $this->assertTrue($authorizer->canRecallMemory(103, $proyekBMem));
        $this->assertFalse($authorizer->canRecallMemory(105, $proyekBMem)); // Legal only has project 11

        // User scope isolation (including Admin cannot recall another user's private memory)
        $user103Mem = [
            'scope'         => 'user',
            'owner_user_id' => 103,
            'is_active'     => 1,
        ];
        $this->assertTrue($authorizer->canRecallMemory(103, $user103Mem));
        $this->assertFalse($authorizer->canRecallMemory(105, $user103Mem));
        $this->assertFalse($authorizer->canRecallMemory(101, $user103Mem));

        // Required tool gating
        $toolGatedGlobal = [
            'scope'         => 'global',
            'required_tool' => 'get_jatuh_tempo_cicilan',
            'is_active'     => 1,
        ];
        $this->assertTrue($authorizer->canRecallMemory(103, $toolGatedGlobal)); // Keuangan allowed
        $this->assertFalse($authorizer->canRecallMemory(105, $toolGatedGlobal)); // Legal denied

        // Management permissions
        $this->assertTrue($authorizer->canManageMemory(101, 'global'));
        $this->assertTrue($authorizer->canManageMemory(101, 'group'));
        $this->assertTrue($authorizer->canManageMemory(101, 'project'));
        $this->assertFalse($authorizer->canManageMemory(103, 'global'));
        $this->assertFalse($authorizer->canManageMemory(103, 'group'));
        $this->assertFalse($authorizer->canManageMemory(103, 'project'));

        $this->assertTrue($authorizer->canManageMemory(103, 'user', null));
        $this->assertTrue($authorizer->canManageMemory(103, 'user', 103));
        $this->assertFalse($authorizer->canManageMemory(105, 'user', 103));
        $this->assertFalse($authorizer->canManageMemory(101, 'user', 103)); // Admin cannot manage another user's private memory
        $this->assertFalse($authorizer->canManageMemory(101, 'unknown'));
    }

    public function testMemoryServiceCrudQuotaPiiAndCrossUserIsolation(): void
    {
        $db = $this->connectLiveDefaultDb();
        $adminId = 999821;
        $userA = 999822;
        $userB = 999823;
        $createdIds = [];

        try {
            $this->cleanupTestArtifacts($db, [$adminId, $userA, $userB]);

            $service = $this->buildMemoryService($db, [
                $adminId => [1],
                $userA   => [3],
                $userB   => [5],
            ]);

            // 1. Non-admin cannot create global/group/project memories
            foreach (['global', 'group', 'project'] as $restrictedScope) {
                try {
                    $service->createMemory($userA, [
                        'scope'           => $restrictedScope,
                        'category'        => 'business_rule',
                        'target_group_id' => 3,
                        'id_proyek'       => 11,
                        'title'           => 'Aturan terlarang',
                        'content'         => 'Konten uji',
                        'importance'      => 4,
                    ]);
                    $this->fail("Non-admin should get 403 for scope {$restrictedScope}.");
                } catch (ServiceException $e) {
                    $this->assertSame(403, $e->getStatusCode());
                }
            }

            // 2. Reject confidential PII (NIK 16 digit, NPWP, email, HP)
            $piiSamples = [
                'NIK konsumen adalah 3201012345678901'         => 'NIK',
                'NPWP perusahaan 09.254.294.3-407.000'          => 'NPWP',
                'Hubungi budi.santoso@example.com segera'       => 'email',
                'Nomor kontak 0812-3456-7890 untuk penagihan'   => 'HP',
            ];
            foreach ($piiSamples as $content => $label) {
                try {
                    $service->createMemory($userA, [
                        'scope'      => 'user',
                        'category'   => 'preference',
                        'title'      => 'Tes PII ' . $label,
                        'content'    => $content,
                        'importance' => 3,
                    ]);
                    $this->fail("Expected 422 ServiceException for {$label} content.");
                } catch (ServiceException $e) {
                    $this->assertSame(422, $e->getStatusCode());
                }
            }

            // 3. Create valid global, group, project, and user memories
            $globalMem = $service->createMemory($adminId, [
                'scope'      => 'global',
                'category'   => 'business_rule',
                'title'      => 'Kebijakan Cicilan',
                'content'    => 'Selalu cantumkan tanggal jatuh tempo dalam format DD-MM-YYYY.',
                'importance' => 5,
            ]);
            $createdIds[] = $globalMem['id'];
            $this->assertSame('global', $globalMem['scope']);

            $userAMem = $service->createMemory($userA, [
                'scope'      => 'user',
                'category'   => 'preference',
                'title'      => 'Preferensi Ringkasan Keuangan',
                'content'    => 'Tampilkan ringkasan total nominal di awal jawaban.',
                'importance' => 4,
            ]);
            $createdIds[] = $userAMem['id'];
            $this->assertSame($userA, $userAMem['owner_user_id']);

            // 4. Privacy: listManageable for Admin does NOT include User A's private memory
            $adminManageable = $service->listManageable($adminId);
            $adminManagedIds = array_column($adminManageable, 'id');
            $this->assertContains($globalMem['id'], $adminManagedIds);
            $this->assertNotContains($userAMem['id'], $adminManagedIds);

            // Non-admin listManageable returns ONLY their own user memories
            $userAManageable = $service->listManageable($userA);
            $this->assertSame([$userAMem['id']], array_column($userAManageable, 'id'));
            $this->assertSame([], $service->listManageable($userA, 'global'));

            // 5. Cross-user update/delete blocked with 403 (both other user & Admin)
            foreach ([$userB, $adminId] as $otherActor) {
                try {
                    $service->updateMemory($otherActor, $userAMem['id'], ['title' => 'Dibajak']);
                    $this->fail('Cross-user update must throw 403.');
                } catch (ServiceException $e) {
                    $this->assertSame(403, $e->getStatusCode());
                }

                try {
                    $service->deleteMemory($otherActor, $userAMem['id']);
                    $this->fail('Cross-user delete must throw 403.');
                } catch (ServiceException $e) {
                    $this->assertSame(403, $e->getStatusCode());
                }
            }

            // 6. Owner update & delete works, 404 on missing
            $updated = $service->updateMemory($userA, $userAMem['id'], [
                'title'      => 'Preferensi Ringkasan Diperbarui',
                'importance' => 5,
            ]);
            $this->assertSame('Preferensi Ringkasan Diperbarui', $updated['title']);
            $this->assertSame(5, $updated['importance']);

            $service->deleteMemory($userA, $userAMem['id']);
            try {
                $service->deleteMemory($userA, $userAMem['id']);
                $this->fail('Expected 404 on deleted memory.');
            } catch (ServiceException $e) {
                $this->assertSame(404, $e->getStatusCode());
            }

            // 7. Quota limit: max 30 active user memories (inactive does not consume quota)
            $inactiveMem = $service->createMemory($userB, [
                'scope'      => 'user',
                'category'   => 'summary',
                'title'      => 'Arsip nonaktif',
                'content'    => 'Memori nonaktif tidak memakan kuota.',
                'importance' => 2,
                'is_active'  => 0,
            ]);
            $createdIds[] = $inactiveMem['id'];

            for ($i = 1; $i <= 30; $i++) {
                $m = $service->createMemory($userB, [
                    'scope'      => 'user',
                    'category'   => 'preference',
                    'title'      => "Pref {$i}",
                    'content'    => "Catatan preferensi ke-{$i}.",
                    'importance' => 3,
                ]);
                $createdIds[] = $m['id'];
            }

            try {
                $service->createMemory($userB, [
                    'scope'      => 'user',
                    'category'   => 'preference',
                    'title'      => 'Pref 31',
                    'content'    => 'Harus ditolak karena kuota penuh.',
                    'importance' => 3,
                ]);
                $this->fail('31st active user memory must throw 422.');
            } catch (ServiceException $e) {
                $this->assertSame(422, $e->getStatusCode());
            }

            // 8. Admin reference options vs non-admin
            $adminOpts = $service->getAdminReferenceOptions($adminId);
            $this->assertTrue($adminOpts['is_admin']);
            $this->assertSame(['global', 'group', 'project', 'user'], $adminOpts['scopes']);
            $this->assertNotEmpty($adminOpts['groups']);
            $this->assertNotEmpty($adminOpts['projects']);
            $this->assertContains('get_jatuh_tempo_cicilan', $adminOpts['tools']);

            $userOpts = $service->getAdminReferenceOptions($userA);
            $this->assertFalse($userOpts['is_admin']);
            $this->assertSame(['user'], $userOpts['scopes']);
            $this->assertSame([], $userOpts['groups']);
            $this->assertSame([], $userOpts['projects']);
            $this->assertSame([], $userOpts['tools']);

            // 9. Audit log for scope = 'user' must NOT contain raw user title/content
            $auditRows = $db->table('history_log')
                ->where('module', 'copilot')
                ->where('add_by', $userA)
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();
            $this->assertNotEmpty($auditRows);
            foreach ($auditRows as $auditRow) {
                $this->assertStringNotContainsString('Preferensi Ringkasan', (string) ($auditRow['summary'] ?? ''));
            }
        } finally {
            $this->cleanupTestArtifacts($db, [$adminId, $userA, $userB], $createdIds);
        }
    }

    public function testRecallForPromptFiltersScoresAndRespectsBudgets(): void
    {
        $db = $this->connectLiveDefaultDb();
        $adminId = 999831;
        $keuanganId = 999832;
        $legalId = 999833;
        $createdIds = [];

        try {
            $this->cleanupTestArtifacts($db, [$adminId, $keuanganId, $legalId]);

            $service = $this->buildMemoryService($db, [
                $adminId    => [1],
                $keuanganId => [3],
                $legalId    => [5],
            ]);

            $mGlobal = $service->createMemory($adminId, [
                'scope'      => 'global',
                'category'   => 'business_rule',
                'title'      => 'Aturan Umum Penulisan',
                'content'    => 'Gunakan bahasa Indonesia yang ringkas dan jelas.',
                'importance' => 3,
            ]);
            $createdIds[] = $mGlobal['id'];

            $mGroupCicilan = $service->createMemory($adminId, [
                'scope'           => 'group',
                'category'        => 'business_rule',
                'target_group_id' => 3,
                'required_tool'   => 'get_jatuh_tempo_cicilan',
                'title'           => 'Prioritas Cicilan Menunggak',
                'content'         => 'Sorot tagihan cicilan yang sudah lewat jatuh tempo terlebih dahulu.',
                'importance'      => 4,
            ]);
            $createdIds[] = $mGroupCicilan['id'];

            $mProject13 = $service->createMemory($adminId, [
                'scope'      => 'project',
                'category'   => 'project_context',
                'id_proyek'  => 13,
                'title'      => 'Konteks Proyek B',
                'content'    => 'Proyek B fokus pada unit komersial dan cicilan bertahap.',
                'importance' => 4,
            ]);
            $createdIds[] = $mProject13['id'];

            $mUserKeuangan = $service->createMemory($keuanganId, [
                'scope'      => 'user',
                'category'   => 'preference',
                'title'      => 'Format Tabel Cicilan',
                'content'    => 'Urutkan daftar cicilan dari nominal terbesar.',
                'importance' => 5,
            ]);
            $createdIds[] = $mUserKeuangan['id'];

            // Legal user (group 5, only project 11) must only recall global memory (not group 3, not project 13, not keuangan user memory)
            $legalRecall = $service->recallForPrompt($legalId, 'cicilan proyek');
            $this->assertSame([$mGlobal['id']], array_column($legalRecall, 'id'));

            // Keuangan user recalls all 4, ordered by score (user importance=5 + keyword match should rank high)
            $keuanganRecall = $service->recallForPrompt($keuanganId, 'cek cicilan jatuh tempo proyek');
            $keuanganIds = array_column($keuanganRecall, 'id');
            $this->assertCount(4, $keuanganIds);
            $this->assertSame($mUserKeuangan['id'], $keuanganIds[0]);

            // last_recalled_at updated on recalled rows
            $repo = new MemoryRepository($db);
            $refetched = $repo->findById($mUserKeuangan['id']);
            $this->assertNotNull($refetched['last_recalled_at']);

            // Max items budget
            $limitedItems = $service->recallForPrompt($keuanganId, 'cicilan', 2, 2500);
            $this->assertCount(2, $limitedItems);

            // Max chars budget
            $limitedChars = $service->recallForPrompt($keuanganId, 'cicilan', 8, 90);
            $totalChars = 0;
            foreach ($limitedChars as $item) {
                $totalChars += mb_strlen($item['title'], 'UTF-8') + mb_strlen($item['content'], 'UTF-8');
            }
            $this->assertLessThanOrEqual(90, $totalChars);
            $this->assertGreaterThanOrEqual(1, count($limitedChars));
        } finally {
            $this->cleanupTestArtifacts($db, [$adminId, $keuanganId, $legalId], $createdIds);
        }
    }

    public function testSaveUserMemoryToolEnforcesScopePiiAndQuota(): void
    {
        $db = $this->connectLiveDefaultDb();
        $keuanganId = 999842;
        $legalId = 999843;
        $deniedId = 999849;
        $createdIds = [];

        try {
            $this->cleanupTestArtifacts($db, [$keuanganId, $legalId, $deniedId]);

            $authorizer = $this->buildMockedAuthorizer([
                $keuanganId => [3],
                $legalId    => [5],
            ]);
            $piiGuard = new PiiGuard();
            $config = new CopilotConfig();
            $config->memoryMaxPerUser = 2;

            $memoryService = new MemoryService(
                memoryRepository: new MemoryRepository($db),
                authorizer: $authorizer,
                piiGuard: $piiGuard,
                historyService: new HistoryService(new HistoryRepository($db)),
                config: $config,
                proyekRepository: $this->buildMockedProyekRepo(),
            );

            $registry = new ToolRegistry($authorizer, $piiGuard, null, $memoryService);

            // 1. Both Keuangan & Legal have save_user_memory; denied user does not
            $this->assertContains('save_user_memory', $registry->getAllowedToolNamesForUser($keuanganId));
            $this->assertContains('save_user_memory', $registry->getAllowedToolNamesForUser($legalId));
            $this->assertNotContains('save_user_memory', $registry->getAllowedToolNamesForUser($deniedId));
            $this->assertSame('forbidden', $registry->execute($deniedId, 'save_user_memory', [
                'title'   => 'Tes',
                'content' => 'Tidak boleh lolos',
            ])['status']);

            // 2. Always forces scope='user' even if LLM attempts scope='global'
            $res1 = $registry->execute($keuanganId, 'save_user_memory', [
                'scope'           => 'global',
                'target_group_id' => 1,
                'title'           => 'Format Laporan Keuangan',
                'content'         => 'Selalu tampilkan total tunggakan di bagian paling atas.',
                'category'        => 'preference',
                'importance'      => 4,
            ]);
            $this->assertSame('ok', $res1['status']);
            $this->assertGreaterThan(0, $res1['memory']['id']);
            $createdIds[] = $res1['memory']['id'];

            $savedRow = (new MemoryRepository($db))->findById($res1['memory']['id']);
            $this->assertNotNull($savedRow);
            $this->assertSame('user', $savedRow['scope']);
            $this->assertSame($keuanganId, $savedRow['owner_user_id']);
            $this->assertSame('tool', $savedRow['source']);
            $this->assertNull($savedRow['target_group_id']);

            // 3. Rejects PII cleanly with status='rejected'
            $piiRes = $registry->execute($keuanganId, 'save_user_memory', [
                'title'   => 'Kontak Pribadi',
                'content' => 'Hubungi 0812-3456-7890 atau nik 3201012345678901',
            ]);
            $this->assertSame('rejected', $piiRes['status']);
            $this->assertNotEmpty($piiRes['message']);

            // 4. Respects per-user quota (max 2 for this test config)
            $res2 = $registry->execute($keuanganId, 'save_user_memory', [
                'title'   => 'Fokus Proyek A',
                'content' => 'Utamakan proyek A saat rekap mingguan.',
            ]);
            $this->assertSame('ok', $res2['status']);
            $createdIds[] = $res2['memory']['id'];

            $res3 = $registry->execute($keuanganId, 'save_user_memory', [
                'title'   => 'Preferensi Ketiga',
                'content' => 'Harus ditolak karena kuota 2 penuh.',
            ]);
            $this->assertSame('rejected', $res3['status']);
            $this->assertStringContainsString('Kuota', $res3['message']);
        } finally {
            $this->cleanupTestArtifacts($db, [$keuanganId, $legalId, $deniedId], $createdIds);
        }
    }

    public function testOrchestratorInjectsAuthorizedMemoriesIntoSystemPromptWithoutLeaks(): void
    {
        $db = $this->connectLiveDefaultDb();
        $adminId = 999851;
        $keuanganId = 999852;
        $legalId = 999853;
        $createdIds = [];

        try {
            $this->cleanupTestArtifacts($db, [$adminId, $keuanganId, $legalId]);

            $authorizer = $this->buildMockedAuthorizer([
                $adminId    => [1],
                $keuanganId => [3],
                $legalId    => [5],
            ]);
            $proyekRepo = $this->buildMockedProyekRepo();
            $config = new CopilotConfig();
            $piiGuard = new PiiGuard();
            $historyService = new HistoryService(new HistoryRepository($db));
            $memoryRepo = new MemoryRepository($db);
            $memoryService = new MemoryService($memoryRepo, $authorizer, $piiGuard, $historyService, $config, $proyekRepo);

            $mGlobal = $memoryService->createMemory($adminId, [
                'scope'      => 'global',
                'category'   => 'business_rule',
                'title'      => 'GLOBAL_RULE_SIGAPP',
                'content'    => 'Gunakan format tanggal DD-MM-YYYY untuk semua laporan.',
                'importance' => 5,
            ]);
            $createdIds[] = $mGlobal['id'];

            $mGroupKeuangan = $memoryService->createMemory($adminId, [
                'scope'           => 'group',
                'category'        => 'business_rule',
                'target_group_id' => 3,
                'title'           => 'KEUANGAN_ONLY_RULE',
                'content'         => 'Prioritaskan tagihan terlambat lebih dari 30 hari.',
                'importance'      => 4,
            ]);
            $createdIds[] = $mGroupKeuangan['id'];

            $mProject13 = $memoryService->createMemory($adminId, [
                'scope'      => 'project',
                'category'   => 'project_context',
                'id_proyek'  => 13,
                'title'      => 'PROJECT_B_CONTEXT',
                'content'    => 'Proyek B memiliki skema termin khusus komersial.',
                'importance' => 4,
            ]);
            $createdIds[] = $mProject13['id'];

            $mToolGated = $memoryService->createMemory($adminId, [
                'scope'         => 'global',
                'category'      => 'business_rule',
                'required_tool' => 'get_jatuh_tempo_cicilan',
                'title'         => 'TOOL_GATED_CICILAN',
                'content'       => 'Sertakan jumlah hari keterlambatan saat menampilkan cicilan.',
                'importance'    => 4,
            ]);
            $createdIds[] = $mToolGated['id'];

            $mUserKeuangan = $memoryService->createMemory($keuanganId, [
                'scope'      => 'user',
                'category'   => 'preference',
                'title'      => 'PRIVATE_KEUANGAN_PREF',
                'content'    => 'Tampilkan ringkasan eksekutif 3 poin di awal jawaban.',
                'importance' => 5,
            ]);
            $createdIds[] = $mUserKeuangan['id'];

            $mUserLegal = $memoryService->createMemory($legalId, [
                'scope'      => 'user',
                'category'   => 'preference',
                'title'      => 'PRIVATE_LEGAL_PREF',
                'content'    => 'Fokuskan pada status dokumen legalitas kavling.',
                'importance' => 5,
            ]);
            $createdIds[] = $mUserLegal['id'];

            $capturedCalls = [];
            $fakeProvider = new class($capturedCalls) implements LlmProviderInterface {
                /** @var array<int, array<string, mixed>> */
                private array $calls;

                public function __construct(array &$callsRef)
                {
                    $this->calls = &$callsRef;
                }

                public function chat(array $messages, array $tools = [], array $options = []): LlmResponse
                {
                    $this->calls[] = compact('messages', 'tools', 'options');

                    return new LlmResponse(text: 'Siap, berikut informasi ringkasannya.');
                }

                public function getProviderName(): string
                {
                    return 'gemini';
                }

                public function getModelName(): string
                {
                    return 'gemini-flash-latest';
                }
            };

            $settingRepo = new SettingRepository($db);
            $orchestrator = new CopilotOrchestrator(
                providerFactory: new LlmProviderFactory($config, $settingRepo),
                toolRegistry: new ToolRegistry($authorizer, $piiGuard, null, $memoryService),
                authorizer: $authorizer,
                messageRepository: new MessageRepository($db),
                piiGuard: $piiGuard,
                historyService: $historyService,
                config: $config,
                provider: $fakeProvider,
                settingRepository: $settingRepo,
                db: $db,
                memoryService: $memoryService,
            );

            // Legal user (group 5, project 11 only, no get_jatuh_tempo_cicilan)
            $orchestrator->handleUserMessage($legalId, 'Tolong cek laporan proyek dan cicilan', 'web');
            $legalPrompt = (string) ($capturedCalls[0]['options']['systemInstruction'] ?? '');

            $this->assertStringContainsString('save_user_memory', $legalPrompt);
            $this->assertStringContainsString('[KONTEKS MEMORI — REFERENSI SAJA]', $legalPrompt);
            $this->assertStringContainsString('GLOBAL_RULE_SIGAPP', $legalPrompt);
            $this->assertStringContainsString('PRIVATE_LEGAL_PREF', $legalPrompt);
            $this->assertStringNotContainsString('KEUANGAN_ONLY_RULE', $legalPrompt);
            $this->assertStringNotContainsString('PROJECT_B_CONTEXT', $legalPrompt);
            $this->assertStringNotContainsString('TOOL_GATED_CICILAN', $legalPrompt);
            $this->assertStringNotContainsString('PRIVATE_KEUANGAN_PREF', $legalPrompt);

            // Keuangan user (group 3, projects 11 & 13, allowed get_jatuh_tempo_cicilan)
            $orchestrator->handleUserMessage($keuanganId, 'Tolong cek laporan proyek dan cicilan', 'web');
            $keuanganPrompt = (string) ($capturedCalls[1]['options']['systemInstruction'] ?? '');

            $this->assertStringContainsString('GLOBAL_RULE_SIGAPP', $keuanganPrompt);
            $this->assertStringContainsString('KEUANGAN_ONLY_RULE', $keuanganPrompt);
            $this->assertStringContainsString('PROJECT_B_CONTEXT', $keuanganPrompt);
            $this->assertStringContainsString('TOOL_GATED_CICILAN', $keuanganPrompt);
            $this->assertStringContainsString('PRIVATE_KEUANGAN_PREF', $keuanganPrompt);
            $this->assertStringNotContainsString('PRIVATE_LEGAL_PREF', $keuanganPrompt);

            // Meta includes memory reference options
            $keuanganMeta = $orchestrator->getMetaForUser($keuanganId);
            $this->assertArrayHasKey('memory', $keuanganMeta);
            $this->assertSame(['user'], $keuanganMeta['memory']['scopes']);
            $this->assertContains('save_user_memory', $keuanganMeta['allowed_tools']);
        } finally {
            $this->cleanupTestArtifacts($db, [$adminId, $keuanganId, $legalId], $createdIds);
        }
    }

    public function testMemoryControllerFullJsonCrudAndAuthErrors(): void
    {
        $db = $this->connectLiveDefaultDb();
        $adminId = 999861;
        $userA = 999862;
        $userB = 999863;
        $deniedId = 999869;
        $createdIds = [];

        try {
            $this->cleanupTestArtifacts($db, [$adminId, $userA, $userB, $deniedId]);

            $service = $this->buildMemoryService($db, [
                $adminId => [1],
                $userA   => [3],
                $userB   => [5],
            ]);

            // 1. Unauthenticated returns 401 Full JSON
            $unauthCtrl = $this->makeMemoryController($service, 0, 'GET');
            $unauthRes = $unauthCtrl->index();
            $this->assertSame(401, $unauthRes->getStatusCode());
            $unauthBody = json_decode((string) $unauthRes->getBody(), true);
            $this->assertFalse($unauthBody['success']);
            $this->assertArrayHasKey('token', $unauthBody);

            // 2. User without Copilot access returns 403 Full JSON
            $deniedCtrl = $this->makeMemoryController($service, $deniedId, 'GET');
            $deniedRes = $deniedCtrl->index();
            $this->assertSame(403, $deniedRes->getStatusCode());
            $this->assertFalse(json_decode((string) $deniedRes->getBody(), true)['success']);

            // 3. POST /api/copilot/memories -> 201 Created Full JSON
            $createCtrl = $this->makeMemoryController($service, $userA, 'POST', [
                'scope'      => 'user',
                'category'   => 'preference',
                'title'      => 'Preferensi Controller',
                'content'    => 'Gunakan bullet list saat menampilkan ringkasan.',
                'importance' => 4,
            ]);
            $createRes = $createCtrl->create();
            $this->assertSame(201, $createRes->getStatusCode());
            $createBody = json_decode((string) $createRes->getBody(), true);
            $this->assertTrue($createBody['success']);
            $this->assertArrayHasKey('token', $createBody);
            $memoryId = (int) $createBody['data']['id'];
            $createdIds[] = $memoryId;

            // 4. Non-admin POST scope='global' -> 403 Full JSON
            $forbiddenCreateCtrl = $this->makeMemoryController($service, $userA, 'POST', [
                'scope'      => 'global',
                'category'   => 'business_rule',
                'title'      => 'Global Ilegal',
                'content'    => 'Tidak boleh dibuat non-admin.',
                'importance' => 3,
            ]);
            $this->assertSame(403, $forbiddenCreateCtrl->create()->getStatusCode());

            // 5. PII rejection -> 422 Full JSON with errors object
            $piiCreateCtrl = $this->makeMemoryController($service, $userA, 'POST', [
                'scope'    => 'user',
                'category' => 'preference',
                'title'    => 'PII',
                'content'  => 'Email konsumen test@example.com',
            ]);
            $piiRes = $piiCreateCtrl->create();
            $this->assertSame(422, $piiRes->getStatusCode());
            $piiBody = json_decode((string) $piiRes->getBody(), true);
            $this->assertFalse($piiBody['success']);
            $this->assertArrayHasKey('errors', $piiBody);

            // 6. GET /api/copilot/memories -> 200 OK with items & reference_options
            $indexCtrl = $this->makeMemoryController($service, $userA, 'GET', [], ['scope' => 'user']);
            $indexRes = $indexCtrl->index();
            $this->assertSame(200, $indexRes->getStatusCode());
            $indexBody = json_decode((string) $indexRes->getBody(), true);
            $this->assertTrue($indexBody['success']);
            $this->assertSame([$memoryId], array_column($indexBody['data']['items'], 'id'));
            $this->assertSame(['user'], $indexBody['data']['reference_options']['scopes']);

            // Invalid scope query -> 422 Full JSON
            $badScopeCtrl = $this->makeMemoryController($service, $userA, 'GET', [], ['scope' => 'invalid_scope']);
            $this->assertSame(422, $badScopeCtrl->index()->getStatusCode());

            // 7. Cross-user PUT /api/copilot/memories/{id} -> 403 Full JSON
            $crossUpdateCtrl = $this->makeMemoryController($service, $userB, 'PUT', ['title' => 'Dibajak']);
            $this->assertSame(403, $crossUpdateCtrl->update($memoryId)->getStatusCode());

            // Owner PUT -> 200 OK Full JSON
            $ownerUpdateCtrl = $this->makeMemoryController($service, $userA, 'PUT', [
                'title'      => 'Preferensi Controller Updated',
                'importance' => 5,
            ]);
            $updateRes = $ownerUpdateCtrl->update($memoryId);
            $this->assertSame(200, $updateRes->getStatusCode());
            $updateBody = json_decode((string) $updateRes->getBody(), true);
            $this->assertTrue($updateBody['success']);
            $this->assertSame('Preferensi Controller Updated', $updateBody['data']['title']);

            // 8. Cross-user DELETE -> 403, Owner DELETE -> 200, Missing DELETE -> 404
            $crossDelCtrl = $this->makeMemoryController($service, $userB, 'DELETE');
            $this->assertSame(403, $crossDelCtrl->delete($memoryId)->getStatusCode());

            $ownerDelCtrl = $this->makeMemoryController($service, $userA, 'DELETE');
            $delRes = $ownerDelCtrl->delete($memoryId);
            $this->assertSame(200, $delRes->getStatusCode());
            $this->assertTrue(json_decode((string) $delRes->getBody(), true)['success']);

            $missingDelCtrl = $this->makeMemoryController($service, $userA, 'DELETE');
            $this->assertSame(404, $missingDelCtrl->delete($memoryId)->getStatusCode());
        } finally {
            $this->cleanupTestArtifacts($db, [$adminId, $userA, $userB, $deniedId], $createdIds);
        }
    }

    /**
     * @param array<int, int[]> $groupMap
     */
    private function buildMockedAuthorizer(array $groupMap): CopilotAuthorizer
    {
        $menuAccess = $this->createMock(MenuAccessService::class);
        $menuAccess->method('getUserGroupIds')
            ->willReturnCallback(static fn (int $uid): array => $groupMap[$uid] ?? []);
        $menuAccess->method('canAccessUrl')
            ->willReturnCallback(static fn (int $uid, string $url): bool => $url === 'copilot' && isset($groupMap[$uid]));

        return new CopilotAuthorizer($menuAccess, $this->buildMockedProyekRepo(), new CopilotConfig());
    }

    private function buildMockedProyekRepo(): ProyekRepository
    {
        $proyekRepo = $this->createMock(ProyekRepository::class);
        $proyekRepo->method('getAccessibleForUser')
            ->willReturnCallback(static function (int $uid, bool $isAdmin): array {
                if ($isAdmin || ($uid % 10 === 2)) {
                    return [
                        (object) ['id_proyek' => 11, 'nama_proyek' => 'Proyek A'],
                        (object) ['id_proyek' => 13, 'nama_proyek' => 'Proyek B'],
                    ];
                }

                return [
                    (object) ['id_proyek' => 11, 'nama_proyek' => 'Proyek A'],
                ];
            });
        $proyekRepo->method('getById')
            ->willReturnCallback(static function (int $id): ?object {
                return match ($id) {
                    11      => (object) ['id_proyek' => 11, 'nama_proyek' => 'Proyek A'],
                    13      => (object) ['id_proyek' => 13, 'nama_proyek' => 'Proyek B'],
                    default => null,
                };
            });

        return $proyekRepo;
    }

    private function makeMemoryController(
        MemoryService $memoryService,
        int $userId,
        string $method,
        array $jsonBody = [],
        array $query = []
    ): MemoryController {
        $controller = new class($memoryService, $userId) extends MemoryController {
            public function __construct(MemoryService $memoryService, private readonly int $uid)
            {
                parent::__construct($memoryService);
            }

            protected function resolveUserId(): int
            {
                return $this->uid;
            }
        };

        $uriString = 'http://localhost/api/copilot/memories';
        if ($query !== []) {
            $uriString .= '?' . http_build_query($query);
        }

        $request = new IncomingRequest(new App(), new URI($uriString), null, new UserAgent());
        $request->setMethod($method);
        if ($query !== []) {
            $request->setGlobal('get', $query);
        }
        if ($jsonBody !== []) {
            $request->setHeader('Content-Type', 'application/json');
            $request->setBody((string) json_encode($jsonBody));
        }

        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller;
    }

    /**
     * @param array<int, int[]> $groupMap
     */
    private function buildMemoryService(BaseConnection $db, array $groupMap): MemoryService
    {
        $config = new CopilotConfig();
        $proyekRepo = $this->buildMockedProyekRepo();
        $authorizer = $this->buildMockedAuthorizer($groupMap);
        $memoryRepo = new MemoryRepository($db);
        $historyService = new HistoryService(new HistoryRepository($db));

        return new MemoryService(
            memoryRepository: $memoryRepo,
            authorizer: $authorizer,
            piiGuard: new PiiGuard(),
            historyService: $historyService,
            config: $config,
            proyekRepository: $proyekRepo,
        );
    }

    private function connectLiveDefaultDb(): BaseConnection
    {
        $db = Database::connect('default', false);
        $db->initialize();

        return $db;
    }

    /**
     * @param int[] $userIds
     * @param int[] $memoryIds
     */
    private function cleanupTestArtifacts(BaseConnection $db, array $userIds, array $memoryIds = []): void
    {
        if ($db->tableExists('copilot_memories')) {
            if ($memoryIds !== []) {
                $db->table('copilot_memories')->whereIn('id', $memoryIds)->delete();
            }
            $db->table('copilot_memories')->whereIn('created_by', $userIds)->delete();
            $db->table('copilot_memories')->whereIn('owner_user_id', $userIds)->delete();
        }

        if ($db->tableExists('copilot_messages')) {
            $db->table('copilot_messages')->whereIn('user_id', $userIds)->delete();
        }

        if ($db->tableExists('history_log')) {
            $db->table('history_log')
                ->where('module', 'copilot')
                ->whereIn('add_by', $userIds)
                ->delete();
        }
    }
}

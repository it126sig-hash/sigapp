<?php

namespace App\Services\Copilot;

use App\Exceptions\ServiceException;
use App\Repositories\Copilot\MemoryRepository;
use App\Repositories\Proyek\ProyekRepository;
use App\Services\AuditTrail\HistoryService;
use Config\Copilot as CopilotConfig;

class MemoryService
{
    private const MAX_TITLE_LENGTH = 100;
    private const RECALL_CANDIDATE_LIMIT = 40;

    private const SCOPE_PRIORITIES = [
        'global'  => 4,
        'group'   => 3,
        'project' => 2,
        'user'    => 1,
    ];

    private MemoryRepository $memoryRepository;
    private CopilotAuthorizer $authorizer;
    private PiiGuard $piiGuard;
    private HistoryService $historyService;
    private CopilotConfig $config;
    private ProyekRepository $proyekRepository;

    public function __construct(
        ?MemoryRepository $memoryRepository = null,
        ?CopilotAuthorizer $authorizer = null,
        ?PiiGuard $piiGuard = null,
        ?HistoryService $historyService = null,
        ?CopilotConfig $config = null,
        ?ProyekRepository $proyekRepository = null,
    ) {
        $this->config = $config ?? config('Copilot');
        $this->proyekRepository = $proyekRepository ?? new ProyekRepository();
        $this->memoryRepository = $memoryRepository ?? new MemoryRepository();
        $this->authorizer = $authorizer ?? new CopilotAuthorizer(null, $this->proyekRepository, $this->config);
        $this->piiGuard = $piiGuard ?? new PiiGuard();
        $this->historyService = $historyService ?? new HistoryService();
    }

    /**
     * Recall memori relevan & terotorisasi untuk disisipkan ke system prompt Copilot.
     *
     * @return array<int, array<string, mixed>>
     */
    public function recallForPrompt(
        int $userId,
        string $userQuery = '',
        ?int $maxItems = null,
        ?int $maxChars = null
    ): array {
        if ($userId <= 0 || ! $this->authorizer->canAccessCopilot($userId)) {
            return [];
        }

        $itemLimit = $maxItems !== null ? max(0, $maxItems) : max(0, $this->config->memoryMaxRecallItems);
        $charLimit = $maxChars !== null ? max(0, $maxChars) : max(0, $this->config->memoryMaxRecallChars);
        if ($itemLimit === 0 || $charLimit === 0) {
            return [];
        }

        $isAdmin = $this->authorizer->isAdmin($userId);
        $userGroupIds = $this->authorizer->getUserGroupIds($userId);
        $accessibleProjectIds = array_column($this->authorizer->getAccessibleProjects($userId), 'id_proyek');
        $allowedTools = $this->resolveAllowedToolNames($userId);

        $candidates = $this->memoryRepository->findRecallCandidates(
            $userId,
            $userGroupIds,
            $accessibleProjectIds,
            $allowedTools,
            $isAdmin,
            self::RECALL_CANDIDATE_LIMIT
        );

        if ($candidates === []) {
            return [];
        }

        $queryTokens = $this->extractQueryTokens($userQuery);
        $scored = [];

        foreach ($candidates as $row) {
            if (! $this->authorizer->canRecallMemory($userId, $row)) {
                continue;
            }

            $safeTitle = trim($this->piiGuard->redactText((string) ($row['title'] ?? ''))['text']);
            $safeContent = trim($this->piiGuard->redactText((string) ($row['content'] ?? ''))['text']);
            if ($safeTitle === '' && $safeContent === '') {
                continue;
            }

            $importance = (int) ($row['importance'] ?? 3);
            $scope = (string) ($row['scope'] ?? 'user');
            $scopePriority = self::SCOPE_PRIORITIES[$scope] ?? 0;
            $keywordScore = $this->computeKeywordMatchBonus($queryTokens, $safeTitle, $safeContent);
            $totalScore = ($importance * 10) + $keywordScore + $scopePriority;

            $row['title'] = $safeTitle;
            $row['content'] = $safeContent;

            $scored[] = [
                'row'            => $row,
                'score'          => $totalScore,
                'importance'     => $importance,
                'scope_priority' => $scopePriority,
                'id'             => (int) ($row['id'] ?? 0),
            ];
        }

        if ($scored === []) {
            return [];
        }

        usort($scored, static function (array $a, array $b): int {
            return [$b['score'], $b['importance'], $b['scope_priority'], $b['id']]
                <=> [$a['score'], $a['importance'], $a['scope_priority'], $a['id']];
        });

        $selected = [];
        $recalledIds = [];
        $usedChars = 0;

        foreach ($scored as $entry) {
            if (count($selected) >= $itemLimit) {
                break;
            }

            $row = $entry['row'];
            $entryChars = mb_strlen((string) $row['title'], 'UTF-8') + mb_strlen((string) $row['content'], 'UTF-8');
            if ($entryChars === 0 || ($usedChars + $entryChars) > $charLimit) {
                continue;
            }

            $usedChars += $entryChars;
            $selected[] = $row;
            if ((int) ($row['id'] ?? 0) > 0) {
                $recalledIds[] = (int) $row['id'];
            }
        }

        if ($recalledIds !== []) {
            try {
                $this->memoryRepository->touchRecalledAt($recalledIds, date('Y-m-d H:i:s'));
            } catch (\Throwable $e) {
                log_message('warning', 'MemoryService::touchRecalledAt failed: ' . $e->getMessage());
            }
        }

        return $selected;
    }

    /**
     * Ambil daftar memori yang dapat dikelola user saat ini.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws ServiceException
     */
    public function listManageable(int $userId, ?string $scopeFilter = null): array
    {
        $this->assertCanAccessCopilot($userId);

        $normalizedFilter = $scopeFilter !== null ? strtolower(trim($scopeFilter)) : null;
        if ($normalizedFilter === '') {
            $normalizedFilter = null;
        }

        if ($normalizedFilter !== null && ! in_array($normalizedFilter, $this->config->memoryAllowedScopes, true)) {
            throw new ServiceException('Filter scope memori tidak valid.', 422, [
                'scope' => 'Filter scope memori tidak valid.',
            ]);
        }

        return $this->memoryRepository->findManageableForUser(
            $userId,
            $this->authorizer->isAdmin($userId),
            $normalizedFilter
        );
    }

    /**
     * Buat memori baru dengan validasi RBAC scope, kuota, dan PII guard.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     *
     * @throws ServiceException
     */
    public function createMemory(int $actorUserId, array $input, string $source = 'manual'): array
    {
        $this->assertCanAccessCopilot($actorUserId);

        $scope = strtolower(trim((string) ($input['scope'] ?? '')));
        if (! in_array($scope, $this->config->memoryAllowedScopes, true)) {
            throw new ServiceException('Scope memori tidak valid.', 422, [
                'scope' => 'Scope memori harus salah satu dari: ' . implode(', ', $this->config->memoryAllowedScopes) . '.',
            ]);
        }

        $ownerUserId = $scope === 'user' ? $actorUserId : null;
        if (! $this->authorizer->canManageMemory($actorUserId, $scope, $ownerUserId)) {
            throw new ServiceException('Anda tidak memiliki izin mengelola memori pada scope ini.', 403);
        }

        $payload = $this->validateAndBuildPayload($actorUserId, $input, $scope, $source, null);

        if ($scope === 'user' && (int) $payload['is_active'] === 1) {
            $currentCount = $this->memoryRepository->countActiveByOwner($actorUserId);
            if ($currentCount >= $this->config->memoryMaxPerUser) {
                throw new ServiceException(
                    sprintf('Kuota memori pribadi maksimal %d item aktif telah tercapai.', $this->config->memoryMaxPerUser),
                    422,
                    ['scope' => sprintf('Maksimal %d memori pribadi aktif per pengguna.', $this->config->memoryMaxPerUser)]
                );
            }
        }

        $now = date('Y-m-d H:i:s');
        $payload['created_by'] = $actorUserId;
        $payload['updated_by'] = $actorUserId;
        $payload['created_at'] = $now;
        $payload['updated_at'] = $now;

        $newId = $this->memoryRepository->insert($payload);
        if ($newId <= 0) {
            throw new ServiceException('Gagal menyimpan memori Copilot.', 500);
        }

        $created = $this->memoryRepository->findById($newId) ?? array_merge(['id' => $newId], $payload);

        $this->recordMemoryAudit($actorUserId, 'memory_create', $created);

        return $created;
    }

    /**
     * Perbarui memori yang ada dengan validasi eksistensi, ownership, kuota, dan PII guard.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     *
     * @throws ServiceException
     */
    public function updateMemory(int $actorUserId, int $memoryId, array $input): array
    {
        $this->assertCanAccessCopilot($actorUserId);

        $existing = $this->memoryRepository->findById($memoryId);
        if ($existing === null) {
            throw new ServiceException('Memori tidak ditemukan.', 404);
        }

        $existingScope = (string) ($existing['scope'] ?? '');
        $existingOwner = $existing['owner_user_id'] !== null ? (int) $existing['owner_user_id'] : null;

        if (! $this->authorizer->canManageMemory($actorUserId, $existingScope, $existingOwner)) {
            throw new ServiceException('Anda tidak memiliki izin mengubah memori ini.', 403);
        }

        $targetScope = array_key_exists('scope', $input)
            ? strtolower(trim((string) $input['scope']))
            : $existingScope;

        if (! in_array($targetScope, $this->config->memoryAllowedScopes, true)) {
            throw new ServiceException('Scope memori tidak valid.', 422, [
                'scope' => 'Scope memori harus salah satu dari: ' . implode(', ', $this->config->memoryAllowedScopes) . '.',
            ]);
        }

        $targetOwner = $targetScope === 'user' ? ($existingOwner ?? $actorUserId) : null;
        if (! $this->authorizer->canManageMemory($actorUserId, $targetScope, $targetOwner)) {
            throw new ServiceException('Anda tidak memiliki izin memindahkan memori ke scope ini.', 403);
        }

        $source = (string) ($existing['source'] ?? 'manual');
        $payload = $this->validateAndBuildPayload($actorUserId, $input, $targetScope, $source, $existing);

        $wasActiveUserMemory = ($existingScope === 'user' && (int) ($existing['is_active'] ?? 0) === 1);
        $becomesActiveUserMemory = ($targetScope === 'user' && (int) $payload['is_active'] === 1);

        if (! $wasActiveUserMemory && $becomesActiveUserMemory && $targetOwner !== null) {
            $currentCount = $this->memoryRepository->countActiveByOwner($targetOwner);
            if ($currentCount >= $this->config->memoryMaxPerUser) {
                throw new ServiceException(
                    sprintf('Kuota memori pribadi maksimal %d item aktif telah tercapai.', $this->config->memoryMaxPerUser),
                    422,
                    ['scope' => sprintf('Maksimal %d memori pribadi aktif per pengguna.', $this->config->memoryMaxPerUser)]
                );
            }
        }

        $payload['updated_by'] = $actorUserId;
        $payload['updated_at'] = date('Y-m-d H:i:s');

        $this->memoryRepository->updateById($memoryId, $payload);

        $updated = $this->memoryRepository->findById($memoryId) ?? array_merge($existing, $payload);

        $this->recordMemoryAudit($actorUserId, 'memory_update', $updated);

        return $updated;
    }

    /**
     * Hapus memori dengan validasi eksistensi dan ownership.
     *
     * @throws ServiceException
     */
    public function deleteMemory(int $actorUserId, int $memoryId): void
    {
        $this->assertCanAccessCopilot($actorUserId);

        $existing = $this->memoryRepository->findById($memoryId);
        if ($existing === null) {
            throw new ServiceException('Memori tidak ditemukan.', 404);
        }

        $scope = (string) ($existing['scope'] ?? '');
        $ownerUserId = $existing['owner_user_id'] !== null ? (int) $existing['owner_user_id'] : null;

        if (! $this->authorizer->canManageMemory($actorUserId, $scope, $ownerUserId)) {
            throw new ServiceException('Anda tidak memiliki izin menghapus memori ini.', 403);
        }

        $this->memoryRepository->deleteById($memoryId);

        $this->recordMemoryAudit($actorUserId, 'memory_delete', $existing);
    }

    /**
     * Mengembalikan opsi referensi form/filter memori sesuai hak akses user.
     *
     * @return array<string, mixed>
     *
     * @throws ServiceException
     */
    public function getAdminReferenceOptions(int $actorUserId): array
    {
        $this->assertCanAccessCopilot($actorUserId);

        $limits = [
            'max_per_user'       => $this->config->memoryMaxPerUser,
            'max_content_length' => $this->config->memoryMaxContentLength,
            'max_title_length'   => self::MAX_TITLE_LENGTH,
        ];

        if (! $this->authorizer->isAdmin($actorUserId)) {
            return [
                'is_admin'   => false,
                'scopes'     => ['user'],
                'categories' => $this->config->memoryAllowedCategories,
                'groups'     => [],
                'projects'   => [],
                'tools'      => [],
                'limits'     => $limits,
            ];
        }

        $projects = $this->authorizer->getAccessibleProjects($actorUserId);

        return [
            'is_admin'   => true,
            'scopes'     => $this->config->memoryAllowedScopes,
            'categories' => $this->config->memoryAllowedCategories,
            'groups'     => $this->memoryRepository->getAuthGroups(),
            'projects'   => $projects,
            'tools'      => array_keys($this->config->toolAllowedGroupIds),
            'limits'     => $limits,
        ];
    }

    /**
     * @throws ServiceException
     */
    private function assertCanAccessCopilot(int $userId): void
    {
        if ($userId <= 0 || ! $this->authorizer->canAccessCopilot($userId)) {
            throw new ServiceException('Anda tidak memiliki akses ke fitur AI Copilot.', 403);
        }
    }

    /**
     * @param array<string, mixed>      $input
     * @param array<string, mixed>|null $existing
     * @return array<string, mixed>
     *
     * @throws ServiceException
     */
    private function validateAndBuildPayload(
        int $actorUserId,
        array $input,
        string $scope,
        string $source,
        ?array $existing
    ): array {
        $errors = [];

        $category = array_key_exists('category', $input)
            ? strtolower(trim((string) $input['category']))
            : strtolower(trim((string) ($existing['category'] ?? '')));

        if (! in_array($category, $this->config->memoryAllowedCategories, true)) {
            $errors['category'] = 'Kategori memori harus salah satu dari: ' . implode(', ', $this->config->memoryAllowedCategories) . '.';
        }

        $title = array_key_exists('title', $input)
            ? trim((string) $input['title'])
            : trim((string) ($existing['title'] ?? ''));

        if ($title === '') {
            $errors['title'] = 'Judul memori wajib diisi.';
        } elseif (mb_strlen($title, 'UTF-8') > self::MAX_TITLE_LENGTH) {
            $errors['title'] = 'Judul memori maksimal ' . self::MAX_TITLE_LENGTH . ' karakter.';
        }

        $content = array_key_exists('content', $input)
            ? trim((string) $input['content'])
            : trim((string) ($existing['content'] ?? ''));

        if ($content === '') {
            $errors['content'] = 'Konten memori wajib diisi.';
        } elseif (mb_strlen($content, 'UTF-8') > $this->config->memoryMaxContentLength) {
            $errors['content'] = 'Konten memori maksimal ' . $this->config->memoryMaxContentLength . ' karakter.';
        }

        $rawImportance = array_key_exists('importance', $input)
            ? $input['importance']
            : ($existing['importance'] ?? 3);

        $importance = filter_var($rawImportance, FILTER_VALIDATE_INT);
        if ($importance === false || $importance < 1 || $importance > 5) {
            $errors['importance'] = 'Tingkat prioritas (importance) harus antara 1 sampai 5.';
        }

        $targetGroupId = null;
        if ($scope === 'group') {
            $rawGroupId = array_key_exists('target_group_id', $input)
                ? $input['target_group_id']
                : ($existing['target_group_id'] ?? null);
            $parsedGroupId = (int) $rawGroupId;

            if ($parsedGroupId <= 0 || ! $this->groupExists($parsedGroupId)) {
                $errors['target_group_id'] = 'Grup target wajib dipilih dan harus terdaftar.';
            } else {
                $targetGroupId = $parsedGroupId;
            }
        }

        $idProyek = null;
        if ($scope === 'project') {
            $rawProyekId = array_key_exists('id_proyek', $input)
                ? $input['id_proyek']
                : ($existing['id_proyek'] ?? null);
            $parsedProyekId = (int) $rawProyekId;

            if ($parsedProyekId <= 0 || $this->proyekRepository->getById($parsedProyekId) === null) {
                $errors['id_proyek'] = 'Proyek target wajib dipilih dan harus terdaftar.';
            } else {
                $idProyek = $parsedProyekId;
            }
        }

        $requiredTool = null;
        $rawTool = array_key_exists('required_tool', $input)
            ? $input['required_tool']
            : ($existing['required_tool'] ?? null);
        $trimmedTool = $rawTool !== null ? trim((string) $rawTool) : '';
        if ($trimmedTool !== '') {
            if (! array_key_exists($trimmedTool, $this->config->toolAllowedGroupIds)) {
                $errors['required_tool'] = 'Tool prasyarat tidak terdaftar pada konfigurasi Copilot.';
            } else {
                $requiredTool = $trimmedTool;
            }
        }

        if ($errors !== []) {
            throw new ServiceException((string) reset($errors), 422, $errors);
        }

        $this->assertNoConfidentialPii($title, $content);

        $isActive = array_key_exists('is_active', $input)
            ? (filter_var($input['is_active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0)
            : (int) ($existing['is_active'] ?? 1);

        $cleanSource = trim($source);
        if ($cleanSource === '') {
            $cleanSource = 'manual';
        }
        $cleanSource = substr($cleanSource, 0, 20);

        $ownerUserId = $scope === 'user'
            ? (int) ($existing['owner_user_id'] ?? $actorUserId)
            : null;

        return [
            'scope'           => $scope,
            'category'        => $category,
            'owner_user_id'   => $ownerUserId,
            'target_group_id' => $targetGroupId,
            'id_proyek'       => $idProyek,
            'required_tool'   => $requiredTool,
            'title'           => $title,
            'content'         => $content,
            'importance'      => (int) $importance,
            'source'          => $cleanSource,
            'is_active'       => $isActive,
        ];
    }

    /**
     * Tolak konten memori jika mengandung NIK/KK/NPWP, email, atau nomor telepon/HP.
     *
     * @throws ServiceException
     */
    private function assertNoConfidentialPii(string $title, string $content): void
    {
        $titleRedacted = $this->piiGuard->redactText($title);
        $contentRedacted = $this->piiGuard->redactText($content);

        if ($titleRedacted['redacted'] || $contentRedacted['redacted']) {
            throw new ServiceException(
                'Konten memori tidak boleh mengandung data konfidensial (NIK/KK/NPWP).',
                422,
                ['content' => 'Konten memori tidak boleh mengandung data konfidensial (NIK/KK/NPWP).']
            );
        }

        $combined = $title . "\n" . $content;
        $hasEmail = preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $combined) === 1;
        $hasMobile = preg_match('/(?<!\d)(?:\+62|62|0)8\d{1,3}[\s\-]?\d{3,4}[\s\-]?\d{3,5}(?!\d)/', $combined) === 1;
        $hasLandline = preg_match('/(?<!\d)(?:\+62|0)\d{2,3}[\s\-]\d{6,8}(?!\d)/', $combined) === 1;

        if ($hasEmail || $hasMobile || $hasLandline) {
            throw new ServiceException(
                'Konten memori tidak boleh mengandung data konfidensial (email atau nomor telepon/HP).',
                422,
                ['content' => 'Konten memori tidak boleh mengandung data konfidensial (email atau nomor telepon/HP).']
            );
        }
    }

    private function groupExists(int $groupId): bool
    {
        $groups = $this->memoryRepository->getAuthGroups();
        foreach ($groups as $group) {
            if ((int) ($group['id'] ?? 0) === $groupId) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return string[]
     */
    private function resolveAllowedToolNames(int $userId): array
    {
        $allowed = [];
        foreach (array_keys($this->config->toolAllowedGroupIds) as $toolName) {
            if ($this->authorizer->canUseTool($userId, $toolName)) {
                $allowed[] = $toolName;
            }
        }

        return $allowed;
    }

    /**
     * @return string[]
     */
    private function extractQueryTokens(string $userQuery): array
    {
        $normalized = mb_strtolower(trim($userQuery), 'UTF-8');
        if ($normalized === '') {
            return [];
        }

        $parts = preg_split('/[^\p{L}\p{N}]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);
        if (! is_array($parts)) {
            return [];
        }

        $tokens = [];
        foreach ($parts as $part) {
            if (mb_strlen($part, 'UTF-8') >= 3) {
                $tokens[$part] = true;
            }
        }

        return array_keys($tokens);
    }

    /**
     * @param string[] $tokens
     */
    private function computeKeywordMatchBonus(array $tokens, string $title, string $content): int
    {
        if ($tokens === []) {
            return 0;
        }

        $titleLower = mb_strtolower($title, 'UTF-8');
        $contentLower = mb_strtolower($content, 'UTF-8');
        $bonus = 0;

        foreach ($tokens as $token) {
            if (str_contains($titleLower, $token)) {
                $bonus += 8;
            } elseif (str_contains($contentLower, $token)) {
                $bonus += 4;
            }
        }

        return $bonus;
    }

    /**
     * @param array<string, mixed> $memory
     */
    private function recordMemoryAudit(int $actorUserId, string $action, array $memory): void
    {
        $scope = (string) ($memory['scope'] ?? '');
        $memoryId = (int) ($memory['id'] ?? 0);
        $isPrivateUserScope = ($scope === 'user');

        $summary = $isPrivateUserScope
            ? sprintf('Memori pribadi Copilot #%d (%s)', $memoryId, $action)
            : sprintf('Memori Copilot #%d [%s] (%s): %s', $memoryId, $scope, $action, (string) ($memory['title'] ?? ''));

        $metadata = [
            'memory_id'       => $memoryId,
            'scope'           => $scope,
            'category'        => (string) ($memory['category'] ?? ''),
            'target_group_id' => $memory['target_group_id'] ?? null,
            'id_proyek'       => $memory['id_proyek'] ?? null,
            'required_tool'   => $memory['required_tool'] ?? null,
            'is_active'       => (int) ($memory['is_active'] ?? 1),
        ];

        $this->historyService->log('copilot', [
            'action'         => $action,
            'reference_type' => 'copilot_memory',
            'reference_id'   => $memoryId > 0 ? $memoryId : null,
            'id_proyek'      => $memory['id_proyek'] ?? null,
            'summary'        => $summary,
            'metadata'       => $metadata,
            'add_by'         => $actorUserId,
        ]);
    }
}

<?php

namespace App\Repositories\Copilot;

use CodeIgniter\Database\BaseConnection;

class MemoryRepository
{
    private const SELECT_COLUMNS = 'id, scope, category, owner_user_id, target_group_id, id_proyek, required_tool, title, content, importance, source, is_active, last_recalled_at, created_by, updated_by, created_at, updated_at';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Ambil kandidat memori aktif yang memenuhi filter scope, group, proyek, dan required_tool.
     *
     * @param int[]    $userGroupIds
     * @param int[]    $accessibleProjectIds
     * @param string[] $allowedTools
     * @return array<int, array<string, mixed>>
     */
    public function findRecallCandidates(
        int $userId,
        array $userGroupIds,
        array $accessibleProjectIds,
        array $allowedTools,
        bool $isAdmin,
        int $limit = 40
    ): array {
        if ($userId <= 0 || $limit <= 0 || ! $this->db->tableExists('copilot_memories')) {
            return [];
        }

        $groupIds = array_values(array_unique(array_filter(array_map('intval', $userGroupIds), static fn (int $id): bool => $id > 0)));
        $projectIds = array_values(array_unique(array_filter(array_map('intval', $accessibleProjectIds), static fn (int $id): bool => $id > 0)));
        $tools = array_values(array_unique(array_filter(array_map(static fn ($t): string => trim((string) $t), $allowedTools), static fn (string $t): bool => $t !== '')));

        $builder = $this->db->table('copilot_memories')
            ->select(self::SELECT_COLUMNS)
            ->where('is_active', 1);

        $builder->groupStart()
            ->where('required_tool IS NULL', null, false)
            ->orWhere('required_tool', '');
        if ($tools !== []) {
            $builder->orWhereIn('required_tool', $tools);
        }
        $builder->groupEnd();

        $builder->groupStart()
            ->where('scope', 'global');

        if ($isAdmin) {
            $builder->orWhere('scope', 'group');
        } elseif ($groupIds !== []) {
            $builder->orGroupStart()
                ->where('scope', 'group')
                ->whereIn('target_group_id', $groupIds)
                ->groupEnd();
        }

        if ($projectIds !== []) {
            $builder->orGroupStart()
                ->where('scope', 'project')
                ->whereIn('id_proyek', $projectIds)
                ->groupEnd();
        }

        $builder->orGroupStart()
            ->where('scope', 'user')
            ->where('owner_user_id', $userId)
            ->groupEnd();

        $builder->groupEnd();

        $rows = $builder
            ->orderBy('importance', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        return array_map([$this, 'normalizeRow'], $rows);
    }

    /**
     * Ambil daftar memori yang boleh dikelola user.
     * Privasi antar user: scope `user` milik user lain tidak pernah dikembalikan, termasuk untuk Admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findManageableForUser(int $userId, bool $isAdmin, ?string $scopeFilter = null): array
    {
        if ($userId <= 0 || ! $this->db->tableExists('copilot_memories')) {
            return [];
        }

        $normalizedFilter = $scopeFilter !== null ? strtolower(trim($scopeFilter)) : null;
        if ($normalizedFilter === '') {
            $normalizedFilter = null;
        }

        $builder = $this->db->table('copilot_memories')
            ->select(self::SELECT_COLUMNS);

        if ($isAdmin) {
            if ($normalizedFilter === 'user') {
                $builder->where('scope', 'user')
                    ->where('owner_user_id', $userId);
            } elseif ($normalizedFilter !== null) {
                if (! in_array($normalizedFilter, ['global', 'group', 'project'], true)) {
                    return [];
                }
                $builder->where('scope', $normalizedFilter);
            } else {
                $builder->groupStart()
                    ->whereIn('scope', ['global', 'group', 'project'])
                    ->orGroupStart()
                        ->where('scope', 'user')
                        ->where('owner_user_id', $userId)
                    ->groupEnd()
                    ->groupEnd();
            }
        } else {
            if ($normalizedFilter !== null && $normalizedFilter !== 'user') {
                return [];
            }

            $builder->where('scope', 'user')
                ->where('owner_user_id', $userId);
        }

        $rows = $builder
            ->orderBy('is_active', 'DESC')
            ->orderBy('importance', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        return array_map([$this, 'normalizeRow'], $rows);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        if ($id <= 0 || ! $this->db->tableExists('copilot_memories')) {
            return null;
        }

        $row = $this->db->table('copilot_memories')
            ->select(self::SELECT_COLUMNS)
            ->where('id', $id)
            ->get()
            ->getRowArray();

        return is_array($row) ? $this->normalizeRow($row) : null;
    }

    public function countActiveByOwner(int $userId): int
    {
        if ($userId <= 0 || ! $this->db->tableExists('copilot_memories')) {
            return 0;
        }

        return (int) $this->db->table('copilot_memories')
            ->where('scope', 'user')
            ->where('owner_user_id', $userId)
            ->where('is_active', 1)
            ->countAllResults();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insert(array $data): int
    {
        if (! $this->db->tableExists('copilot_memories')) {
            return 0;
        }

        $this->db->table('copilot_memories')->insert($data);

        return (int) $this->db->insertID();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateById(int $id, array $data): bool
    {
        if ($id <= 0 || $data === [] || ! $this->db->tableExists('copilot_memories')) {
            return false;
        }

        return (bool) $this->db->table('copilot_memories')
            ->where('id', $id)
            ->update($data);
    }

    public function deleteById(int $id): bool
    {
        if ($id <= 0 || ! $this->db->tableExists('copilot_memories')) {
            return false;
        }

        $this->db->table('copilot_memories')
            ->where('id', $id)
            ->delete();

        return $this->db->affectedRows() > 0;
    }

    /**
     * @param int[] $ids
     */
    public function touchRecalledAt(array $ids, string $timestamp): void
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($cleanIds === [] || ! $this->db->tableExists('copilot_memories')) {
            return;
        }

        $this->db->table('copilot_memories')
            ->whereIn('id', $cleanIds)
            ->update(['last_recalled_at' => $timestamp]);
    }

    /**
     * Ambil daftar grup dari `auth_groups` untuk opsi form Admin.
     *
     * @return array<int, array{id: int, name: string, description: string}>
     */
    public function getAuthGroups(): array
    {
        if (! $this->db->tableExists('auth_groups')) {
            return [];
        }

        $rows = $this->db->table('auth_groups')
            ->select('id, name, description')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return array_map(static fn (array $row): array => [
            'id'          => (int) ($row['id'] ?? 0),
            'name'        => (string) ($row['name'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
        ], $rows);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row): array
    {
        return [
            'id'               => (int) ($row['id'] ?? 0),
            'scope'            => (string) ($row['scope'] ?? ''),
            'category'         => (string) ($row['category'] ?? ''),
            'owner_user_id'    => $row['owner_user_id'] !== null ? (int) $row['owner_user_id'] : null,
            'target_group_id'  => $row['target_group_id'] !== null ? (int) $row['target_group_id'] : null,
            'id_proyek'        => $row['id_proyek'] !== null ? (int) $row['id_proyek'] : null,
            'required_tool'    => ($row['required_tool'] !== null && trim((string) $row['required_tool']) !== '') ? trim((string) $row['required_tool']) : null,
            'title'            => (string) ($row['title'] ?? ''),
            'content'          => (string) ($row['content'] ?? ''),
            'importance'       => (int) ($row['importance'] ?? 3),
            'source'           => (string) ($row['source'] ?? 'manual'),
            'is_active'        => (int) ($row['is_active'] ?? 0),
            'last_recalled_at' => $row['last_recalled_at'] !== null ? (string) $row['last_recalled_at'] : null,
            'created_by'       => $row['created_by'] !== null ? (int) $row['created_by'] : null,
            'updated_by'       => $row['updated_by'] !== null ? (int) $row['updated_by'] : null,
            'created_at'       => $row['created_at'] !== null ? (string) $row['created_at'] : null,
            'updated_at'       => $row['updated_at'] !== null ? (string) $row['updated_at'] : null,
        ];
    }
}

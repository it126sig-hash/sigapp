<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\Migration;

class CleanupDuplicateMkdtGroupA extends Migration
{
    private const ARCHIVE_TABLE = 'mkdt_duplicate_cleanup_archive';
    private const BATCH_KEY     = 'cleanup_duplicate_mkdt_group_a_2026_11_30';

    /**
     * Target duplicate MKDT Group A records to remove while preserving their active pair.
     * Note: Record 154 is intentionally excluded.
     *
     * @var list<array{target_mkdt:int, pair_mkdt:int, id_kavling:int, target_konsumen:int}>
     */
    private const TARGETS = [
        [
            'target_mkdt'     => 446,
            'pair_mkdt'       => 447,
            'id_kavling'      => 851,
            'target_konsumen' => 487,
        ],
        [
            'target_mkdt'     => 449,
            'pair_mkdt'       => 450,
            'id_kavling'      => 852,
            'target_konsumen' => 490,
        ],
        [
            'target_mkdt'     => 318,
            'pair_mkdt'       => 319,
            'id_kavling'      => 445,
            'target_konsumen' => 359,
        ],
        [
            'target_mkdt'     => 71,
            'pair_mkdt'       => 72,
            'id_kavling'      => 152,
            'target_konsumen' => 70,
        ],
    ];

    /**
     * Reverse deletion order for full archive restoration in down().
     *
     * @var list<string>
     */
    private const RESTORE_ORDER = [
        'konsumen',
        'notification',
        'mkdt',
        'booking_fee_migration_log',
        'history_log',
        'mkdt_change_history',
        'mkdt_kavling_history',
        'file_spptb',
        'keuangan',
        'mkdt_payment_summary',
        'log_pembayaran',
        'mkdt_booking_payment',
        'finance_ledger',
        'log_pembayaran_detail',
        'log_pembayaran_tagihan',
    ];

    public function up()
    {
        $this->createArchiveTable();

        if (! $this->db->tableExists('mkdt')) {
            log_message('info', '[CleanupDuplicateMkdtGroupA] Skip up(): table mkdt does not exist.');

            return;
        }

        $this->db->transException(true);
        $this->db->transStart();

        try {
            $now            = date('Y-m-d H:i:s');
            $deletedTargets = [];
            $archivedCounts = [];

            foreach (self::TARGETS as $target) {
                $targetId   = $target['target_mkdt'];
                $pairId     = $target['pair_mkdt'];
                $kavlingId  = $target['id_kavling'];
                $konsumenId = $target['target_konsumen'];

                $targetRow = $this->db->table('mkdt')
                    ->where('id_mkdt', $targetId)
                    ->get()
                    ->getRowArray();

                if ($targetRow === null) {
                    log_message('info', sprintf(
                        '[CleanupDuplicateMkdtGroupA] Skip id_mkdt=%d: row not found (already cleaned).',
                        $targetId
                    ));
                    continue;
                }

                if (! $this->passesPreconditions($targetRow, $target)) {
                    continue;
                }

                $paymentIds = $this->collectPaymentIds($targetId);

                // 1. log_pembayaran_tagihan
                $this->archiveAndDelete('log_pembayaran_tagihan', 'id', static function (BaseBuilder $builder) use ($targetId, $paymentIds): void {
                    $builder->groupStart()->where('id_mkdt', $targetId);
                    if ($paymentIds !== []) {
                        $builder->orWhereIn('id_pembayaran', $paymentIds);
                    }
                    $builder->groupEnd();
                }, $now, $archivedCounts);

                // 2. log_pembayaran_detail (MUST be archived & deleted BEFORE log_pembayaran due to ON DELETE CASCADE)
                if ($paymentIds !== []) {
                    $this->archiveAndDelete('log_pembayaran_detail', 'id_pembayaran_detail', static function (BaseBuilder $builder) use ($paymentIds): void {
                        $builder->whereIn('id_pembayaran', $paymentIds);
                    }, $now, $archivedCounts);
                }

                // 3. finance_ledger
                $this->archiveAndDelete('finance_ledger', 'id', static function (BaseBuilder $builder) use ($targetId, $paymentIds): void {
                    $builder->groupStart()->where('id_mkdt', $targetId);
                    if ($paymentIds !== []) {
                        $builder->orGroupStart()
                            ->where('source_type', 'log_pembayaran')
                            ->whereIn('source_id', $paymentIds)
                            ->groupEnd();
                    }
                    $builder->groupEnd();
                }, $now, $archivedCounts);

                // 4. mkdt_booking_payment
                $this->archiveAndDelete('mkdt_booking_payment', 'id_mkdt', static function (BaseBuilder $builder) use ($targetId, $paymentIds): void {
                    $builder->groupStart()->where('id_mkdt', $targetId);
                    if ($paymentIds !== []) {
                        $builder->orWhereIn('id_pembayaran', $paymentIds);
                    }
                    $builder->groupEnd();
                }, $now, $archivedCounts);

                // 5. log_pembayaran
                $this->archiveAndDelete('log_pembayaran', 'id_pembayaran', static function (BaseBuilder $builder) use ($targetId): void {
                    $builder->where('id_mkdt', $targetId);
                }, $now, $archivedCounts);

                // 6. mkdt_payment_summary
                $this->archiveAndDelete('mkdt_payment_summary', 'id_mkdt', static function (BaseBuilder $builder) use ($targetId): void {
                    $builder->where('id_mkdt', $targetId);
                }, $now, $archivedCounts);

                // 7. keuangan
                $this->archiveAndDelete('keuangan', 'id_keuangan', static function (BaseBuilder $builder) use ($targetId): void {
                    $builder->where('id_mkdt', $targetId);
                }, $now, $archivedCounts);

                // 8. file_spptb
                $this->archiveAndDelete('file_spptb', 'id', static function (BaseBuilder $builder) use ($targetId): void {
                    $builder->where('id_mkdt', $targetId);
                }, $now, $archivedCounts);

                // 9. mkdt_kavling_history
                $this->archiveAndDelete('mkdt_kavling_history', 'id', static function (BaseBuilder $builder) use ($targetId): void {
                    $builder->where('id_mkdt', $targetId);
                }, $now, $archivedCounts);

                // 10. mkdt_change_history
                $this->archiveAndDelete('mkdt_change_history', 'id', static function (BaseBuilder $builder) use ($targetId): void {
                    $builder->where('id_mkdt', $targetId);
                }, $now, $archivedCounts);

                // 11. history_log
                $this->archiveAndDelete('history_log', 'id', static function (BaseBuilder $builder) use ($targetId): void {
                    $builder->where('reference_type', 'mkdt')
                        ->where('reference_id', $targetId);
                }, $now, $archivedCounts);

                // 12. booking_fee_migration_log
                $this->archiveAndDelete('booking_fee_migration_log', 'id', static function (BaseBuilder $builder) use ($targetId, $paymentIds): void {
                    $builder->groupStart()->where('id_mkdt', $targetId);
                    if ($paymentIds !== []) {
                        $builder->orWhereIn('id_pembayaran', $paymentIds);
                    }
                    $builder->groupEnd();
                }, $now, $archivedCounts);

                // 13. mkdt
                $this->archiveAndDelete('mkdt', 'id_mkdt', static function (BaseBuilder $builder) use ($targetId): void {
                    $builder->where('id_mkdt', $targetId);
                }, $now, $archivedCounts);

                // 14. Orphaned konsumen & its notifications
                if ($this->isKonsumenOrphan($konsumenId)) {
                    $this->archiveAndDelete('notification', 'id', static function (BaseBuilder $builder) use ($konsumenId): void {
                        $builder->where('id_konsumen', $konsumenId);
                    }, $now, $archivedCounts);

                    $this->archiveAndDelete('konsumen', 'id_konsumen', static function (BaseBuilder $builder) use ($konsumenId): void {
                        $builder->where('id_konsumen', $konsumenId);
                    }, $now, $archivedCounts);
                }

                $deletedTargets[] = $target;
            }

            $this->assertPostCleanupInvariants($deletedTargets);

            $this->db->transComplete();

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Transaction failed during CleanupDuplicateMkdtGroupA::up().');
            }

            log_message('info', '[CleanupDuplicateMkdtGroupA] Completed up(). Archived counts: ' . json_encode($archivedCounts));
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function down()
    {
        if (! $this->db->tableExists(self::ARCHIVE_TABLE)) {
            return;
        }

        $this->db->transException(true);
        $this->db->transStart();

        try {
            $archives = $this->db->table(self::ARCHIVE_TABLE)
                ->where('batch_key', self::BATCH_KEY)
                ->where('restored_at', null)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            if ($archives === []) {
                $this->db->transComplete();
                log_message('info', '[CleanupDuplicateMkdtGroupA] Skip down(): no active archive rows to restore.');

                return;
            }

            $grouped = [];
            foreach ($archives as $archive) {
                $grouped[$archive['table_name']][] = $archive;
            }

            $restoredCounts = [];

            foreach (self::RESTORE_ORDER as $table) {
                if (empty($grouped[$table]) || ! $this->db->tableExists($table)) {
                    continue;
                }

                $restored = 0;
                foreach ($grouped[$table] as $archive) {
                    $pkColumn = $archive['pk_column'];
                    $row      = json_decode((string) $archive['row_json'], true, 512, JSON_THROW_ON_ERROR);

                    if (! is_array($row) || ! array_key_exists($pkColumn, $row)) {
                        throw new \RuntimeException(sprintf(
                            'Invalid archive payload id=%s for table=%s.',
                            (string) $archive['id'],
                            $table
                        ));
                    }

                    $exists = $this->db->table($table)
                        ->where($pkColumn, $row[$pkColumn])
                        ->countAllResults();

                    if ($exists === 0) {
                        $this->db->table($table)->insert($row);
                        $restored++;
                    }
                }

                $restoredCounts[$table] = $restored;
            }

            $archiveIds = array_column($archives, 'id');
            $this->db->table(self::ARCHIVE_TABLE)
                ->whereIn('id', $archiveIds)
                ->update(['restored_at' => date('Y-m-d H:i:s')]);

            $this->db->transComplete();

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Transaction failed during CleanupDuplicateMkdtGroupA::down().');
            }

            log_message('info', '[CleanupDuplicateMkdtGroupA] Completed down(). Restored counts: ' . json_encode($restoredCounts));
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function createArchiveTable(): void
    {
        if ($this->db->tableExists(self::ARCHIVE_TABLE)) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'batch_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
            ],
            'table_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
            ],
            'pk_column' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
            ],
            'pk_value' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
            ],
            'row_json' => [
                'type' => 'LONGTEXT',
                'null' => false,
            ],
            'restored_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['batch_key', 'restored_at']);
        $this->forge->createTable(self::ARCHIVE_TABLE, true);
    }

    /**
     * @param array<string, mixed>                                                        $targetRow
     * @param array{target_mkdt:int, pair_mkdt:int, id_kavling:int, target_konsumen:int} $target
     */
    private function passesPreconditions(array $targetRow, array $target): bool
    {
        $targetId   = $target['target_mkdt'];
        $pairId     = $target['pair_mkdt'];
        $kavlingId  = $target['id_kavling'];
        $konsumenId = $target['target_konsumen'];

        if (
            (int) ($targetRow['id_kavling'] ?? 0) !== $kavlingId
            || (int) ($targetRow['id_konsumen'] ?? 0) !== $konsumenId
            || (int) ($targetRow['is_batal'] ?? 0) !== 0
        ) {
            log_message('warning', sprintf(
                '[CleanupDuplicateMkdtGroupA] Skip id_mkdt=%d: target precondition failed (kavling=%s, konsumen=%s, is_batal=%s).',
                $targetId,
                (string) ($targetRow['id_kavling'] ?? 'null'),
                (string) ($targetRow['id_konsumen'] ?? 'null'),
                (string) ($targetRow['is_batal'] ?? 'null')
            ));

            return false;
        }

        $pairRow = $this->db->table('mkdt')
            ->where('id_mkdt', $pairId)
            ->get()
            ->getRowArray();

        if (
            $pairRow === null
            || (int) ($pairRow['id_kavling'] ?? 0) !== $kavlingId
            || (int) ($pairRow['is_batal'] ?? 0) !== 0
        ) {
            log_message('warning', sprintf(
                '[CleanupDuplicateMkdtGroupA] Skip id_mkdt=%d: pair id_mkdt=%d missing, cancelled, or on different kavling.',
                $targetId,
                $pairId
            ));

            return false;
        }

        if (! $this->db->tableExists('kavling')) {
            log_message('warning', sprintf(
                '[CleanupDuplicateMkdtGroupA] Skip id_mkdt=%d: table kavling does not exist.',
                $targetId
            ));

            return false;
        }

        $kavlingRow = $this->db->table('kavling')
            ->where('id_kavling', $kavlingId)
            ->get()
            ->getRowArray();

        if ($kavlingRow === null || (int) ($kavlingRow['id_mkdt'] ?? 0) === $targetId || (int) ($kavlingRow['id_mkdt'] ?? 0) !== $pairId) {
            log_message('warning', sprintf(
                '[CleanupDuplicateMkdtGroupA] Skip id_mkdt=%d: kavling id=%d points to id_mkdt=%s instead of pair=%d.',
                $targetId,
                $kavlingId,
                (string) ($kavlingRow['id_mkdt'] ?? 'null'),
                $pairId
            ));

            return false;
        }

        return true;
    }

    /**
     * @return list<int>
     */
    private function collectPaymentIds(int $targetId): array
    {
        if (! $this->db->tableExists('log_pembayaran')) {
            return [];
        }

        $rows = $this->db->table('log_pembayaran')
            ->select('id_pembayaran')
            ->where('id_mkdt', $targetId)
            ->orderBy('id_pembayaran', 'ASC')
            ->get()
            ->getResultArray();

        return array_values(array_map(
            static fn (array $row): int => (int) $row['id_pembayaran'],
            $rows
        ));
    }

    /**
     * @param callable(BaseBuilder): void $applyWhere
     * @param array<string, int>          $archivedCounts
     */
    private function archiveAndDelete(
        string $table,
        string $pkColumn,
        callable $applyWhere,
        string $now,
        array &$archivedCounts
    ): void {
        if (! $this->db->tableExists($table)) {
            return;
        }

        $builder = $this->db->table($table);
        $applyWhere($builder);
        $rows = $builder->orderBy($pkColumn, 'ASC')->get()->getResultArray();

        if ($rows === []) {
            return;
        }

        $archiveRows = [];
        $pkValues    = [];

        foreach ($rows as $row) {
            $pkValue       = $row[$pkColumn];
            $pkValues[]    = $pkValue;
            $archiveRows[] = [
                'batch_key'   => self::BATCH_KEY,
                'table_name'  => $table,
                'pk_column'   => $pkColumn,
                'pk_value'    => (string) $pkValue,
                'row_json'    => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'restored_at' => null,
                'created_at'  => $now,
            ];
        }

        $this->db->table(self::ARCHIVE_TABLE)->insertBatch($archiveRows);
        $this->db->table($table)->whereIn($pkColumn, $pkValues)->delete();

        $archivedCounts[$table] = ($archivedCounts[$table] ?? 0) + count($rows);
    }

    private function isKonsumenOrphan(int $konsumenId): bool
    {
        $refs = 0;

        if ($this->db->tableExists('mkdt')) {
            $refs += $this->db->table('mkdt')
                ->where('id_konsumen', $konsumenId)
                ->countAllResults();
        }

        if ($this->db->tableExists('invoice_log')) {
            $refs += $this->db->table('invoice_log')
                ->where('id_konsumen', $konsumenId)
                ->countAllResults();
        }

        if ($this->db->tableExists('mkdt_kavling_history')) {
            $refs += $this->db->table('mkdt_kavling_history')
                ->where('id_konsumen', $konsumenId)
                ->countAllResults();
        }

        return $refs === 0;
    }

    /**
     * @param list<array{target_mkdt:int, pair_mkdt:int, id_kavling:int, target_konsumen:int}> $deletedTargets
     */
    private function assertPostCleanupInvariants(array $deletedTargets): void
    {
        foreach ($deletedTargets as $target) {
            $targetId  = $target['target_mkdt'];
            $pairId    = $target['pair_mkdt'];
            $kavlingId = $target['id_kavling'];

            $targetCount = $this->db->table('mkdt')
                ->where('id_mkdt', $targetId)
                ->countAllResults();

            if ($targetCount !== 0) {
                throw new \RuntimeException(sprintf(
                    'Invariant violation: target id_mkdt=%d still exists after cleanup.',
                    $targetId
                ));
            }

            $pairCount = $this->db->table('mkdt')
                ->where('id_mkdt', $pairId)
                ->countAllResults();

            if ($pairCount !== 1) {
                throw new \RuntimeException(sprintf(
                    'Invariant violation: pair id_mkdt=%d missing after cleanup of target=%d.',
                    $pairId,
                    $targetId
                ));
            }

            $kavlingRow = $this->db->table('kavling')
                ->select('id_mkdt')
                ->where('id_kavling', $kavlingId)
                ->get()
                ->getRowArray();

            if ($kavlingRow === null || (int) ($kavlingRow['id_mkdt'] ?? 0) !== $pairId) {
                throw new \RuntimeException(sprintf(
                    'Invariant violation: kavling id=%d does not point to pair id_mkdt=%d.',
                    $kavlingId,
                    $pairId
                ));
            }
        }
    }
}

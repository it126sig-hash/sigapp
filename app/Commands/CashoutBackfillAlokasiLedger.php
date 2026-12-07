<?php

namespace App\Commands;

use App\Repositories\Keuangan\FinanceLedgerRepository;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;

class CashoutBackfillAlokasiLedger extends BaseCommand
{
    protected $group = 'Keuangan';

    protected $name = 'cashout:backfill-alokasi-ledger';

    protected $description = 'Backfill cashout header (id_proyek, total, status, no_voucher), cashout_alokasi, and finance_ledger (cashout_alokasi + historical id_proyek).';

    protected $usage = 'cashout:backfill-alokasi-ledger [--dry-run]';

    protected $options = [
        '--dry-run' => 'Simulate backfill and report counts without mutating the database.',
    ];

    public function run(array $params)
    {
        $dryRun = (bool) CLI::getOption('dry-run');
        $db     = \Config\Database::connect();

        foreach (['cashout', 'cashout_alokasi', 'finance_ledger'] as $requiredTable) {
            if (! $db->tableExists($requiredTable)) {
                CLI::error("Table {$requiredTable} does not exist. Run migrations first.");
                return;
            }
        }

        $rows = $db->table('cashout c')
            ->select('
                c.*,
                lc.item AS item_name,
                cl.id_proyek AS resolved_id_proyek
            ')
            ->join('list_cashout lc', 'lc.id = c.id_item_cashout', 'left')
            ->join('kavling k', 'k.id_kavling = c.id_kavling', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->orderBy('COALESCE(c.tanggal_bayar, c.created_at)', 'ASC', false)
            ->orderBy('c.id', 'ASC')
            ->get()
            ->getResult();

        $ledgerRepo                    = new FinanceLedgerRepository($db);
        $maxSeqByPrefix                = [];
        $totalProcessed                = 0;
        $headersUpdated                = 0;
        $vouchersGenerated             = 0;
        $allocationsCreated            = 0;
        $ledgerUpserted                = 0;
        $historicalLedgerProyekUpdated = 0;

        $inTransaction = false;
        if (! $dryRun) {
            $db->transStart();
            $inTransaction = true;
        }

        try {
            $now = date('Y-m-d H:i:s');

            foreach ($rows as $row) {
                $totalProcessed++;
                $headerUpdate = [];

                $idKavling = $row->id_kavling !== null && (int) $row->id_kavling > 0
                    ? (int) $row->id_kavling
                    : null;

                $currentProyek = $row->id_proyek !== null && (int) $row->id_proyek > 0
                    ? (int) $row->id_proyek
                    : null;
                $resolvedProyek = $row->resolved_id_proyek !== null && (int) $row->resolved_id_proyek > 0
                    ? (int) $row->resolved_id_proyek
                    : null;

                $targetProyek = $currentProyek;
                if ($targetProyek === null && $idKavling !== null && $resolvedProyek !== null) {
                    $targetProyek              = $resolvedProyek;
                    $headerUpdate['id_proyek'] = $targetProyek;
                }

                $nominal      = round($this->parseNumeric($row->nominal ?? 0), 2);
                $currentTotal = round($this->parseNumeric($row->total ?? 0), 2);
                $targetTotal  = $currentTotal;
                if ($currentTotal === 0.0 && $nominal > 0.0) {
                    $targetTotal           = $nominal;
                    $headerUpdate['total'] = $targetTotal;
                }

                $isDeleted     = (int) ($row->is_deleted ?? 0) === 1;
                $currentStatus = trim((string) ($row->status ?? ''));
                $targetStatus  = $currentStatus;
                if ($isDeleted) {
                    if ($currentStatus !== 'void') {
                        $targetStatus           = 'void';
                        $headerUpdate['status'] = 'void';
                    }
                } elseif ($currentStatus === '') {
                    $targetStatus           = 'paid';
                    $headerUpdate['status'] = 'paid';
                }
                $isVoid = $isDeleted || $targetStatus === 'void';

                $currentVoucher = trim((string) ($row->no_voucher ?? ''));
                if ($currentVoucher === '') {
                    $headerUpdate['no_voucher'] = $this->generateNextVoucherNumber($db, $row, $maxSeqByPrefix);
                    $vouchersGenerated++;
                }

                if ($headerUpdate !== []) {
                    $headersUpdated++;
                    if (! $dryRun) {
                        $db->table('cashout')
                            ->where('id', (int) $row->id)
                            ->update($headerUpdate);
                    }
                }

                $existingAllocations = $db->table('cashout_alokasi')
                    ->where('id_cashout', (int) $row->id)
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();

                if ($existingAllocations === []) {
                    $allocCreatedAt = $this->validDateTime($row->created_at ?? null) ?? $now;
                    $allocUpdatedAt = $this->validDateTime($row->updated_at ?? null) ?? $allocCreatedAt;
                    $allocPayload   = [
                        'id_cashout'      => (int) $row->id,
                        'target_type'     => $idKavling !== null ? 'kavling' : 'umum',
                        'id_kavling'      => $idKavling,
                        'nominal'         => $targetTotal,
                        'allocation_type' => $idKavling !== null ? 'direct' : 'umum',
                        'created_at'      => $allocCreatedAt,
                        'updated_at'      => $allocUpdatedAt,
                    ];
                    $allocationsCreated++;

                    if ($dryRun) {
                        $existingAllocations = [array_merge(['id' => 0], $allocPayload)];
                    } else {
                        $db->table('cashout_alokasi')->insert($allocPayload);
                        $allocPayload['id']    = (int) $db->insertID();
                        $existingAllocations   = [$allocPayload];
                    }
                }

                $itemName  = trim((string) ($row->item_name ?? ''));
                $label     = 'Cashout Keuangan' . ($itemName !== '' ? ' - ' . $itemName : '');
                $createdAt = $this->validDateTime($row->created_at ?? null) ?? $now;
                $updatedAt = $this->validDateTime($row->updated_at ?? null) ?? $createdAt;
                $addBy     = ! empty($row->add_by) ? (int) $row->add_by : null;
                $editBy    = ! empty($row->edit_by) ? (int) $row->edit_by : $addBy;

                $deletedAt = null;
                $deletedBy = null;
                if ($isVoid) {
                    $deletedAt = $this->validDateTime($row->void_at ?? null)
                        ?? $this->validDateTime($row->deleted_at ?? null)
                        ?? $now;
                    $deletedBy = ! empty($row->void_by)
                        ? (int) $row->void_by
                        : (! empty($row->deleted_by) ? (int) $row->deleted_by : null);
                }

                foreach ($existingAllocations as $alokasi) {
                    $ledgerPayload = [
                        'direction'         => 'expense',
                        'source_type'       => 'cashout_alokasi',
                        'source_id'         => (int) $alokasi['id'],
                        'source_detail_id'  => (int) $row->id,
                        'id_mkdt'           => null,
                        'id_kavling'        => ! empty($alokasi['id_kavling']) ? (int) $alokasi['id_kavling'] : null,
                        'id_proyek'         => $targetProyek,
                        'nominal'           => round($this->parseNumeric($alokasi['nominal'] ?? 0), 2),
                        'tanggal_transaksi' => $this->validDate($row->tanggal_bayar ?? null),
                        'label'             => $label,
                        'keterangan'        => $row->keterangan ?? null,
                        'status'            => $isVoid ? 'void' : 'active',
                        'is_deleted'        => $isVoid ? 1 : 0,
                        'deleted_at'        => $deletedAt,
                        'deleted_by'        => $deletedBy,
                        'add_by'            => $addBy,
                        'created_at'        => $createdAt,
                        'edit_by'           => $editBy,
                        'updated_at'        => $updatedAt,
                    ];

                    if (! $dryRun) {
                        $ledgerRepo->upsertBySource($ledgerPayload);
                    }
                    $ledgerUpserted++;
                }
            }

            if ($dryRun) {
                $historicalCountRow = $db->query('
                    SELECT COUNT(*) AS total
                    FROM finance_ledger fl
                    INNER JOIN kavling k ON k.id_kavling = fl.id_kavling
                    INNER JOIN jalan j ON j.id_jalan = k.id_jalan
                    INNER JOIN cluster cl ON cl.id_cluster = j.id_cluster
                    WHERE fl.id_proyek IS NULL
                      AND fl.id_kavling IS NOT NULL
                      AND cl.id_proyek IS NOT NULL
                ')->getRow();
                $historicalLedgerProyekUpdated = (int) ($historicalCountRow->total ?? 0);
            } else {
                $db->query('
                    UPDATE finance_ledger fl
                    INNER JOIN kavling k ON k.id_kavling = fl.id_kavling
                    INNER JOIN jalan j ON j.id_jalan = k.id_jalan
                    INNER JOIN cluster cl ON cl.id_cluster = j.id_cluster
                    SET fl.id_proyek = cl.id_proyek
                    WHERE fl.id_proyek IS NULL
                      AND fl.id_kavling IS NOT NULL
                      AND cl.id_proyek IS NOT NULL
                ');
                $historicalLedgerProyekUpdated = (int) $db->affectedRows();

                $db->transComplete();
                if ($db->transStatus() === false) {
                    throw new \RuntimeException('Transaksi database gagal saat backfill cashout.');
                }
            }
        } catch (\Throwable $e) {
            if ($inTransaction) {
                $db->transRollback();
            }
            CLI::error('Backfill gagal: ' . $e->getMessage());
            return;
        }

        $prefixLabel = $dryRun ? '[DRY-RUN] ' : '';
        $color       = $dryRun ? 'yellow' : 'green';

        CLI::write($prefixLabel . 'Ringkasan Backfill Cashout & Finance Ledger:', $color);
        CLI::write("  - Total cashout diproses              : {$totalProcessed}");
        CLI::write("  - Header cashout diupdate             : {$headersUpdated} (voucher baru: {$vouchersGenerated})");
        CLI::write("  - Baris cashout_alokasi dibuat        : {$allocationsCreated}");
        CLI::write("  - Baris finance_ledger di-upsert      : {$ledgerUpserted}");
        CLI::write("  - Baris ledger historis diisi proyek  : {$historicalLedgerProyekUpdated}");
    }

    /**
     * @param array<string, int> $maxSeqByPrefix
     */
    private function generateNextVoucherNumber(BaseConnection $db, object $row, array &$maxSeqByPrefix): string
    {
        [$year, $month] = $this->resolveYearMonth($row);
        $prefix         = "CO/{$year}/{$month}/";

        if (! isset($maxSeqByPrefix[$prefix])) {
            $existingVouchers = $db->table('cashout')
                ->select('no_voucher')
                ->like('no_voucher', $prefix, 'after')
                ->get()
                ->getResultArray();

            $max     = 0;
            $pattern = '/^' . preg_quote($prefix, '/') . '(\d+)$/';
            foreach ($existingVouchers as $voucherRow) {
                $code = (string) ($voucherRow['no_voucher'] ?? '');
                if (preg_match($pattern, $code, $matches)) {
                    $seq = (int) $matches[1];
                    if ($seq > $max) {
                        $max = $seq;
                    }
                }
            }

            $maxSeqByPrefix[$prefix] = $max;
        }

        $maxSeqByPrefix[$prefix]++;

        return $prefix . str_pad((string) $maxSeqByPrefix[$prefix], 4, '0', STR_PAD_LEFT);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveYearMonth(object $row): array
    {
        $validDate = $this->validDate($row->tanggal_bayar ?? null);
        if ($validDate !== null) {
            return [substr($validDate, 0, 4), substr($validDate, 5, 2)];
        }

        $validCreatedAt = $this->validDateTime($row->created_at ?? null);
        if ($validCreatedAt !== null) {
            return [substr($validCreatedAt, 0, 4), substr($validCreatedAt, 5, 2)];
        }

        return [date('Y'), date('m')];
    }

    private function validDate($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d', substr($value, 0, 10));
        if (! $date || $date->format('Y-m-d') !== substr($value, 0, 10)) {
            return null;
        }

        return $date->format('Y-m-d');
    }

    private function validDateTime($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $value);
        if ($dt && $dt->format('Y-m-d H:i:s') === $value) {
            return $value;
        }

        $dateOnly = $this->validDate($value);
        if ($dateOnly !== null) {
            return $dateOnly . ' 00:00:00';
        }

        return null;
    }

    private function parseNumeric($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        return (float) str_replace(',', '', (string) $value);
    }
}

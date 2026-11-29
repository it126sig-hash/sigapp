<?php

namespace App\Services\Mkdt;

use App\Repositories\BookingPaymentRepository;
use CodeIgniter\Database\BaseConnection;

/**
 * Single source of truth for MKDT contract targets and Finance allocations.
 */
class MkdtFinancialBreakdownService
{
    public const TARGET_FIELDS = [
        'harga_uang_muka',
        'harga_diskon_uang_muka',
        'harga_sbum',
        'harga_administrasi',
        'harga_bphtb',
        'harga_biaya_proses',
        'harga_ppn',
        'harga_penambahan',
        'harga_penambahan_tanah',
        'harga_penambahan_um',
        'harga_kpr',
        'harga_kpr_acc',
        'harga_allin',
        'is_allin',
    ];

    public function __construct(private readonly ?BaseConnection $db = null)
    {
    }

    public function targets(array|object $mkdt): array
    {
        $row = (array) $mkdt;
        $rawUm = $this->number($row, 'harga_uang_muka')
            - $this->number($row, 'harga_diskon_uang_muka')
            - $this->number($row, 'harga_sbum');
        $um = max(0.0, $rawUm);
        $adm = max(0.0, $this->number($row, 'harga_administrasi'));
        $turunKpr = $this->validTurunKpr($row);
        $components = [
            'Uang Muka' => $um,
            'Biaya Administrasi' => $adm,
            'BPHTB' => max(0.0, $this->number($row, 'harga_bphtb')),
            'Biaya Proses' => max(0.0, $this->number($row, 'harga_biaya_proses')),
            'PPN' => max(0.0, $this->number($row, 'harga_ppn')),
            'Kavling Strategis' => max(0.0, $this->number($row, 'harga_penambahan')),
            'Kelebihan Tanah' => max(0.0, $this->number($row, 'harga_penambahan_tanah')),
            'Turun KPR' => $turunKpr,
        ];
        $bb = array_sum(array_slice($components, 2));

        return [
            'um' => $um,
            'um_raw' => $rawUm,
            'um_surplus' => max(0.0, -$rawUm),
            'adm' => $adm,
            'bb' => $bb,
            'total' => max(0.0, $rawUm + $adm + $bb),
            'components' => $components,
        ];
    }

    public function validTurunKpr(array|object $mkdt): float
    {
        $row = (array) $mkdt;
        $acc = $this->number($row, 'harga_kpr_acc');
        return $acc > 0 ? max($this->number($row, 'harga_kpr') - $acc, 0.0) : 0.0;
    }

    /** @return array{label:string,status:string,percentage:?int} */
    public function progress(float $target, float $paid): array
    {
        if ($target <= 0 && $paid > 0) {
            return ['label' => 'Perlu Rekonsiliasi', 'status' => 'reconcile', 'percentage' => null];
        }
        if ($target <= 0) {
            return ['label' => '0%', 'status' => 'normal', 'percentage' => 0];
        }

        $percentage = (int) round(($paid / $target) * 100);
        return [
            'label' => $percentage . '%',
            'status' => $percentage > 100 ? 'overpaid' : 'normal',
            'percentage' => $percentage,
        ];
    }

    /** @return array{label:string,status:string,percentage:?int} */
    public function umProgress(float $rawUm, float $paidUm): array
    {
        if ($rawUm <= 0.0001) {
            if ($paidUm > 0.01) {
                return ['label' => 'Perlu Rekonsiliasi', 'status' => 'reconcile', 'percentage' => null];
            }

            return ['label' => '100%', 'status' => 'normal', 'percentage' => 100];
        }

        return $this->progress($rawUm, $paidUm);
    }

    /**
     * Hitung progress posisi konsumen (Tunai vs KPR) termasuk kompensasi surplus UM minus ke ADM/BB.
     *
     * @return array{
     *   tunai:?array{label:string,status:string,percentage:?int},
     *   um:?array{label:string,status:string,percentage:?int},
     *   adm:?array{label:string,status:string,percentage:?int},
     *   bb:?array{label:string,status:string,percentage:?int}
     * }
     */
    public function posisiKonsumenProgress(array|object $row): array
    {
        $r = (array) $row;
        $hasUm = array_key_exists('um_raw', $r) || array_key_exists('um', $r);
        $targets = (!$hasUm || !array_key_exists('adm', $r) || !array_key_exists('bb', $r))
            ? $this->targets($r)
            : null;

        $rawUm = array_key_exists('um_raw', $r)
            ? (float) $r['um_raw']
            : (array_key_exists('um', $r) ? (float) $r['um'] : $targets['um_raw']);
        $admTarget = max(0.0, array_key_exists('adm', $r) ? (float) $r['adm'] : $targets['adm']);
        $bbTarget = max(0.0, array_key_exists('bb', $r) ? (float) $r['bb'] : $targets['bb']);

        $paidUm = (float) ($r['total_um'] ?? 0);
        $paidAdm = (float) ($r['total_adm'] ?? 0);
        $paidBb = (float) ($r['total_bb'] ?? 0);

        if ((int) ($r['is_kpr'] ?? 0) === 0) {
            $netTarget = max(0.0, $rawUm + $admTarget + $bbTarget);
            $totalPaid = $paidUm + $paidAdm + $paidBb;
            if ($netTarget <= 0.0001) {
                $tunai = $totalPaid > 0.01
                    ? ['label' => 'Perlu Rekonsiliasi', 'status' => 'reconcile', 'percentage' => null]
                    : ['label' => '100%', 'status' => 'normal', 'percentage' => 100];
            } else {
                $tunai = $this->progress($netTarget, $totalPaid);
            }

            return ['tunai' => $tunai, 'um' => null, 'adm' => null, 'bb' => null];
        }

        $umProg = $this->umProgress($rawUm, $paidUm);
        $surplus = max(0.0, -$rawUm);
        $admGap = max(0.0, $admTarget - $paidAdm);
        $bbGap = max(0.0, $bbTarget - $paidBb);
        $admCredit = 0.0;
        $bbCredit = 0.0;

        if ($surplus > 0.0001) {
            if (($admGap + $bbGap) <= $surplus + 0.0001) {
                $admCredit = $admGap;
                $bbCredit = $bbGap;
            } else {
                $remaining = $surplus;
                if ($paidAdm > 0.01 && $admGap > 0) {
                    $take = min($remaining, $admGap);
                    $admCredit += $take;
                    $remaining -= $take;
                }
                if ($paidBb > 0.01 && $bbGap > 0) {
                    $take = min($remaining, $bbGap);
                    $bbCredit += $take;
                    $remaining -= $take;
                }
            }
        }

        return [
            'tunai' => null,
            'um' => $umProg,
            'adm' => $this->progress($admTarget, $paidAdm + $admCredit),
            'bb' => $this->progress($bbTarget, $paidBb + $bbCredit),
        ];
    }

    public function hasFinancialChanges(?object $old, array $new): bool
    {
        if ($old === null) {
            return true;
        }
        foreach (self::TARGET_FIELDS as $field) {
            if (!array_key_exists($field, $new)) {
                continue;
            }
            if (round((float) ($old->{$field} ?? 0), 2) !== round((float) $new[$field], 2)) {
                return true;
            }
        }
        return false;
    }

    public function validateContractAndSchedule(array $mkdt, array $schedules): void
    {
        $targets = $this->targets($mkdt);
        $isAllIn = (int) ($mkdt['is_allin'] ?? 0) === 1;
        $expected = $isAllIn
            ? max(0, (float) ($mkdt['harga_allin'] ?? 0))
            : $targets['total'];

        $scheduleTotal = 0.0;
        $nominals = isset($schedules['nominal']) && is_array($schedules['nominal'])
            ? $schedules['nominal']
            : array_map(static fn (array $row) => $row['nominal'] ?? 0, $schedules);
        foreach ($nominals as $nominal) {
            $scheduleTotal += max(0, (float) str_replace(',', '', (string) $nominal));
        }
        if (abs($scheduleTotal - $expected) > 0.01) {
            throw new \DomainException($isAllIn
                ? 'Total tagihan harus sama dengan harga all in.'
                : 'Total tagihan harus sama dengan total komponen efektif MKDT.');
        }
    }

    public function validatePaymentAllocation(int $idMkdt, array $allocations, float $headerNominal): array
    {
        $db = $this->requireDb();
        if ($headerNominal <= 0 || $allocations === []) {
            throw new \DomainException('Nominal pembayaran dan breakdown wajib lebih dari 0.');
        }

        $sum = array_sum(array_map(static fn (array $row): float => (float) ($row['nominal'] ?? 0), $allocations));
        if (abs($sum - $headerNominal) > 0.01) {
            throw new \DomainException('Jumlah breakdown harus sama dengan nominal pembayaran.');
        }

        $repo = new BookingPaymentRepository($db);
        $mkdt = $repo->mkdt($idMkdt, true);
        $targets = $this->targets($mkdt);
        $installment = $repo->installmentSummary($idMkdt);
        if ($headerNominal - (float) $installment['sisa_tagihan'] > 0.01) {
            throw new \DomainException('Nominal pembayaran melebihi sisa tagihan.');
        }

        $masterRows = $db->table('keuangan_item_list')
            ->where('deleted_at', null)->get()->getResultArray();
        $masters = [];
        foreach ($masterRows as $row) {
            $masters[(int) $row['id_keuangan_item_list']] = $row;
        }

        $paid = $this->paidByEffectiveItem($idMkdt, $masters);
        $incoming = [];
        $discrepancies = [];
        foreach ($allocations as $allocation) {
            $id = (int) ($allocation['id'] ?? 0);
            $nominal = (float) ($allocation['nominal'] ?? 0);
            if ($nominal <= 0 || !isset($masters[$id])) {
                throw new \DomainException('Breakdown pembayaran memuat item yang tidak dikenal atau nominal tidak valid.');
            }
            $key = $this->effectiveTargetKey($masters[$id]);
            if ($key === null) {
                $discrepancies[] = "Item {$masters[$id]['item']} tidak dikenali target MKDT-nya.";
                continue;
            }
            $incoming[$key] = ($incoming[$key] ?? 0) + $nominal;
        }

        foreach ($incoming as $key => $nominal) {
            $target = (float) ($targets['components'][$key] ?? 0);
            $remaining = $target - (float) ($paid[$key] ?? 0);
            if ($target <= 0) {
                $discrepancies[] = "Target MKDT untuk {$key} belum tersedia (Rp 0), tapi ada pembayaran.";
            } elseif ($nominal - $remaining > 0.01) {
                $discrepancies[] = "Pembayaran {$key} melebihi sisa target MKDT.";
            }
        }
        
        return $discrepancies;
    }

    private function paidByEffectiveItem(int $idMkdt, array $masters): array
    {
        $db = $this->requireDb();
        $rows = $db->table('log_pembayaran_detail lpd')
            ->select('lpd.id_keuangan_item_list, lpd.booking_is_installment, SUM(lpd.nominal) AS nominal', false)
            ->join('log_pembayaran lp', 'lp.id_pembayaran = lpd.id_pembayaran')
            ->where('lp.id_mkdt', $idMkdt)->where('lp.is_deleted', 0)
            ->where("LOWER(REPLACE(TRIM(COALESCE(lp.payment_type,'')), ';', '')) != 'refund'", null, false)
            ->groupBy('lpd.id_keuangan_item_list, lpd.booking_is_installment')
            ->get()->getResultArray();

        $paid = [];
        foreach ($rows as $row) {
            $id = (int) $row['id_keuangan_item_list'];
            if (!isset($masters[$id])) {
                continue;
            }
            if (($masters[$id]['kategori'] ?? '') === 'BO' && (int) $row['booking_is_installment'] === 0) {
                continue;
            }
            $key = (($masters[$id]['kategori'] ?? '') === 'BO')
                ? 'Uang Muka'
                : $this->effectiveTargetKey($masters[$id]);
            if ($key !== null) {
                $paid[$key] = ($paid[$key] ?? 0) + (float) $row['nominal'];
            }
        }
        return $paid;
    }

    private function effectiveTargetKey(array $master): ?string
    {
        $category = strtoupper(trim((string) ($master['kategori'] ?? '')));
        if ($category === 'BO' || $category === 'UM') {
            return 'Uang Muka';
        }
        if ($category === 'ADM') {
            return 'Biaya Administrasi';
        }
        if ($category !== 'BB') {
            return null;
        }

        $normalized = strtolower(preg_replace('/[^a-z0-9]+/i', ' ', (string) ($master['item'] ?? '')));
        foreach ([
            'bphtb' => 'BPHTB',
            'proses' => 'Biaya Proses',
            'ppn' => 'PPN',
            'strategis' => 'Kavling Strategis',
            'kelebihan' => 'Kelebihan Tanah',
            'turun kpr' => 'Turun KPR',
        ] as $needle => $key) {
            if (str_contains($normalized, $needle)) {
                return $key;
            }
        }
        return null;
    }

    private function number(array $row, string $field): float
    {
        return (float) ($row[$field] ?? 0);
    }

    private function requireDb(): BaseConnection
    {
        if ($this->db === null) {
            throw new \LogicException('Database connection diperlukan untuk validasi pembayaran.');
        }
        return $this->db;
    }
}

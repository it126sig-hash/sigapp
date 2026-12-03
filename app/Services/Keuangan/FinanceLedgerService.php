<?php

namespace App\Services\Keuangan;

use App\Repositories\Keuangan\FinanceLedgerRepository;
use CodeIgniter\Database\BaseConnection;

class FinanceLedgerService
{
    public const DIRECTION_INCOME = 'income';
    public const DIRECTION_EXPENSE = 'expense';
    public const SOURCE_LOG_PEMBAYARAN = 'log_pembayaran';
    public const SOURCE_DANA_JAMINAN = 'dana_jaminan';
    public const SOURCE_BANK_KPR_DISBURSEMENT = 'bank_kpr_disbursement';
    public const SOURCE_CASHOUT_SUBKON_ALLOCATION = 'cashout_subkon_allocation';
    public const SOURCE_CASHOUT_ALOKASI = 'cashout_alokasi';
    public const SOURCE_BAYAR_PRODUKSI = 'bayar_produksi';
    public const SOURCE_PAJAK_PPH42 = 'pajak_pph42';
    public const SOURCE_PAJAK_PPN = 'pajak_ppn';
    public const SOURCE_PENCAIRAN_AKAD_PAYMENT_DETAIL = 'pencairan_akad_payment_detail';

    protected FinanceLedgerRepository $ledgerRepo;
    protected $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
        $this->ledgerRepo = new FinanceLedgerRepository($this->db);
    }

    public function recordIncomeFromLogPembayaran(int $idPembayaran, ?int $actorId = null): int
    {
        $payment = $this->getLogPembayaran($idPembayaran);
        if (!$payment) {
            throw new \RuntimeException('Log pembayaran tidak ditemukan');
        }

        if ((int) ($payment->is_deleted ?? 0) === 1) {
            $this->voidByLogPembayaran($idPembayaran, $actorId);
            return 0;
        }

        if ($this->num($payment->nominal ?? 0) <= 0) {
            $this->voidByLogPembayaran($idPembayaran, $actorId);
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $createdAt = $payment->created_at ?: $now;
        $addBy = $payment->add_by ?: $actorId;
        $editBy = $actorId ?: ($payment->edit_by ?: $addBy);

        return $this->ledgerRepo->upsertBySource([
            'direction' => self::DIRECTION_INCOME,
            'source_type' => self::SOURCE_LOG_PEMBAYARAN,
            'source_id' => (int) $payment->id_pembayaran,
            'source_detail_id' => null,
            'id_mkdt' => $payment->id_mkdt ? (int) $payment->id_mkdt : null,
            'id_kavling' => $payment->id_kavling ? (int) $payment->id_kavling : null,
            'nominal' => $this->num($payment->nominal ?? 0),
            'tanggal_transaksi' => $payment->tanggal_bayar ?: null,
            'label' => $payment->payment_type ?: 'Pembayaran',
            'keterangan' => $payment->keterangan,
            'status' => 'active',
            'is_deleted' => 0,
            'deleted_at' => null,
            'deleted_by' => null,
            'add_by' => $addBy,
            'created_at' => $createdAt,
            'edit_by' => $editBy,
            'updated_at' => $payment->updated_at ?: $now,
        ]);
    }

    public function voidByLogPembayaran(int $idPembayaran, ?int $actorId = null): bool
    {
        return $this->ledgerRepo->voidBySource(self::SOURCE_LOG_PEMBAYARAN, $idPembayaran, $actorId);
    }

    public function recordIncomeFromDanaJaminan(int $idDanaAkad, int $idMkdt, ?int $actorId = null): int
    {
        $row = $this->getDanaJaminan($idDanaAkad);
        if (! $row) {
            throw new \RuntimeException('Data dana jaminan tidak ditemukan');
        }

        if ((int) ($row->sudah_cair ?? 0) !== 1) {
            $this->voidByDanaJaminan($idDanaAkad, $actorId);
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $createdAt = $row->cair_created_at ?: ($row->created_at ?: $now);
        $addBy = $row->cair_oleh ?: ($row->add_by ?: $actorId);
        $editBy = $actorId ?: ($row->edit_by ?: $addBy);
        $label = 'Dana Jaminan';
        if (! empty($row->nama_jaminan)) {
            $label .= ' - ' . $row->nama_jaminan;
        }

        return $this->ledgerRepo->upsertBySource([
            'direction' => self::DIRECTION_INCOME,
            'source_type' => self::SOURCE_DANA_JAMINAN,
            'source_id' => (int) $row->id,
            'source_detail_id' => null,
            'id_mkdt' => $idMkdt,
            'id_kavling' => $row->id_kavling ? (int) $row->id_kavling : null,
            'nominal' => $this->num($row->nominal_cair ?? 0),
            'tanggal_transaksi' => $row->tgl_cair ?: null,
            'label' => $label,
            'keterangan' => $row->keterangan,
            'status' => 'active',
            'is_deleted' => 0,
            'deleted_at' => null,
            'deleted_by' => null,
            'add_by' => $addBy,
            'created_at' => $createdAt,
            'edit_by' => $editBy,
            'updated_at' => $row->updated_at ?: $now,
        ]);
    }

    public function voidByDanaJaminan(int $idDanaAkad, ?int $actorId = null): bool
    {
        return $this->ledgerRepo->voidBySource(self::SOURCE_DANA_JAMINAN, $idDanaAkad, $actorId);
    }

    public function recordIncomeFromBankKprDisbursement(int $idDisbursement, ?int $actorId = null): int
    {
        $row = $this->getBankKprDisbursement($idDisbursement);
        if (! $row) {
            throw new \RuntimeException('Data pencairan bank KPR tidak ditemukan');
        }

        if (($row->status ?? '') !== 'cair') {
            $this->voidByBankKprDisbursement($idDisbursement, $actorId);
            return 0;
        }

        $nominal = $this->num($row->nominal_cair ?? 0);
        if ($nominal <= 0) {
            $this->voidByBankKprDisbursement($idDisbursement, $actorId);
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $createdAt = $row->created_at ?: $now;
        $addBy = $row->add_by ?: $actorId;
        $editBy = $actorId ?: ($row->edit_by ?: $addBy);
        $label = 'Pencairan Bank KPR';
        if (! empty($row->bank)) {
            $label .= ' - ' . $row->bank;
        }

        $description = [];
        if (! empty($row->no_referensi)) {
            $description[] = 'Ref: ' . $row->no_referensi;
        }
        if (! empty($row->rekening_tujuan)) {
            $description[] = 'Rek: ' . $row->rekening_tujuan;
        }
        if (! empty($row->keterangan)) {
            $description[] = $row->keterangan;
        }

        return $this->ledgerRepo->upsertBySource([
            'direction' => self::DIRECTION_INCOME,
            'source_type' => self::SOURCE_BANK_KPR_DISBURSEMENT,
            'source_id' => (int) $row->id,
            'source_detail_id' => null,
            'id_mkdt' => $row->id_mkdt ? (int) $row->id_mkdt : null,
            'id_kavling' => $row->id_kavling ? (int) $row->id_kavling : null,
            'nominal' => $nominal,
            'tanggal_transaksi' => $this->validLedgerDate($row->tanggal_cair ?? null),
            'label' => $label,
            'keterangan' => implode(' | ', $description),
            'status' => 'active',
            'is_deleted' => 0,
            'deleted_at' => null,
            'deleted_by' => null,
            'add_by' => $addBy,
            'created_at' => $createdAt,
            'edit_by' => $editBy,
            'updated_at' => $row->updated_at ?: $now,
        ]);
    }

    public function voidByBankKprDisbursement(int $idDisbursement, ?int $actorId = null): bool
    {
        return $this->ledgerRepo->voidBySource(self::SOURCE_BANK_KPR_DISBURSEMENT, $idDisbursement, $actorId);
    }

    public function recordIncomeFromPencairanAkadPaymentDetail(int $idPaymentDetail, ?int $actorId = null): int
    {
        $row = $this->getPencairanAkadPaymentDetail($idPaymentDetail);
        if (! $row) {
            throw new \RuntimeException('Detail pembayaran pencairan akad tidak ditemukan');
        }

        $nominal = $this->num($row->nominal_cair ?? 0);
        if ($nominal <= 0) {
            $this->voidByPencairanAkadPaymentDetail($idPaymentDetail, $actorId);
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $addBy = $row->payment_add_by ?: $actorId;
        $editBy = $actorId ?: $addBy;
        $label = 'Pencairan Akad';
        if (! empty($row->jenis)) {
            $label .= ' - ' . ucfirst($row->jenis);
        }

        return $this->ledgerRepo->upsertBySource([
            'direction' => self::DIRECTION_INCOME,
            'source_type' => self::SOURCE_PENCAIRAN_AKAD_PAYMENT_DETAIL,
            'source_id' => (int) $row->id,
            'source_detail_id' => null,
            'id_mkdt' => $row->id_mkdt ? (int) $row->id_mkdt : null,
            'id_kavling' => $row->id_kavling ? (int) $row->id_kavling : null,
            'nominal' => $nominal,
            'tanggal_transaksi' => $this->validLedgerDate($row->tanggal_cair ?? null),
            'label' => $label,
            'keterangan' => $row->catatan ?? null,
            'status' => 'active',
            'is_deleted' => 0,
            'deleted_at' => null,
            'deleted_by' => null,
            'add_by' => $addBy,
            'created_at' => $row->payment_created_at ?: $now,
            'edit_by' => $editBy,
            'updated_at' => $now,
        ]);
    }

    public function voidByPencairanAkadPaymentDetail(int $idPaymentDetail, ?int $actorId = null): bool
    {
        return $this->ledgerRepo->voidBySource(self::SOURCE_PENCAIRAN_AKAD_PAYMENT_DETAIL, $idPaymentDetail, $actorId);
    }

    public function recordExpenseFromCashoutSubkonDetail(int $idCashoutSubkonDetail, ?int $actorId = null): array
    {
        $detail = $this->getCashoutSubkonDetail($idCashoutSubkonDetail);
        if (!$detail) {
            throw new \RuntimeException('Detail cashout subkon tidak ditemukan');
        }

        $allocations = $this->getCashoutSubkonAllocations($idCashoutSubkonDetail);
        if (empty($allocations)) {
            throw new \RuntimeException('Allocation cashout subkon belum tersedia');
        }

        if ((int) ($detail->status ?? 0) !== 4 || (int) ($detail->is_paid ?? 0) !== 1) {
            foreach ($allocations as $allocation) {
                $this->ledgerRepo->voidBySource(
                    self::SOURCE_CASHOUT_SUBKON_ALLOCATION,
                    (int) $allocation->id_cashout_subkon_detail_allocation,
                    $actorId
                );
            }

            return [];
        }

        $now = date('Y-m-d H:i:s');
        $createdAt = $detail->cek_created_at ?: $now;
        $addBy = $detail->cek_add_by ?: $actorId;
        $editBy = $actorId ?: $addBy;
        $label = 'Cashout Subkon';
        if (!empty($detail->berita_acara)) {
            $label .= ' - ' . $detail->berita_acara;
        }

        $ids = [];
        foreach ($allocations as $allocation) {
            $ids[] = $this->ledgerRepo->upsertBySource([
                'direction' => self::DIRECTION_EXPENSE,
                'source_type' => self::SOURCE_CASHOUT_SUBKON_ALLOCATION,
                'source_id' => (int) $allocation->id_cashout_subkon_detail_allocation,
                'source_detail_id' => (int) $detail->id_cashout_subkon_detail,
                'id_mkdt' => null,
                'id_kavling' => $allocation->id_kavling ? (int) $allocation->id_kavling : null,
                'nominal' => $this->num($allocation->nominal ?? 0),
                'tanggal_transaksi' => $detail->cek_tgl ?: null,
                'label' => $label,
                'keterangan' => $this->cashoutSubkonExpenseDescription($detail),
                'status' => 'active',
                'is_deleted' => 0,
                'deleted_at' => null,
                'deleted_by' => null,
                'add_by' => $addBy,
                'created_at' => $createdAt,
                'edit_by' => $editBy,
                'updated_at' => $now,
            ]);
        }

        return $ids;
    }

    public function recordExpenseFromBayarProduksi(int $idBayarProduksi, ?int $actorId = null): int
    {
        $row = $this->getBayarProduksi($idBayarProduksi);
        if (!$row) {
            throw new \RuntimeException('Pembayaran produksi tidak ditemukan');
        }

        $now = date('Y-m-d H:i:s');
        $createdAt = $row->created_at ?: $now;
        $addBy = $row->add_by ?: $actorId;
        $editBy = $actorId ?: ($row->edit_by ?: $addBy);
        $label = 'Pembayaran Produksi';
        if (!empty($row->item)) {
            $label .= ' - ' . $row->item;
        }

        return $this->ledgerRepo->upsertBySource([
            'direction' => self::DIRECTION_EXPENSE,
            'source_type' => self::SOURCE_BAYAR_PRODUKSI,
            'source_id' => (int) $row->id,
            'source_detail_id' => $row->id_item_produksi ? (int) $row->id_item_produksi : null,
            'id_mkdt' => $row->id_mkdt ? (int) $row->id_mkdt : null,
            'id_kavling' => $row->id_kavling ? (int) $row->id_kavling : null,
            'nominal' => $this->num($row->nominal ?? 0),
            'tanggal_transaksi' => $row->tanggal_bayar ?: null,
            'label' => $label,
            'keterangan' => $row->keterangan,
            'status' => 'active',
            'is_deleted' => 0,
            'deleted_at' => null,
            'deleted_by' => null,
            'add_by' => $addBy,
            'created_at' => $createdAt,
            'edit_by' => $editBy,
            'updated_at' => $row->updated_at ?: $now,
        ]);
    }

    public function voidByBayarProduksi(int $idBayarProduksi, ?int $actorId = null): bool
    {
        return $this->ledgerRepo->voidBySource(self::SOURCE_BAYAR_PRODUKSI, $idBayarProduksi, $actorId);
    }

    public function recordExpenseFromCashout(int $idCashout, ?int $actorId = null): array
    {
        $cashout = $this->getCashout($idCashout);
        if (! $cashout) {
            throw new \RuntimeException('Data cashout tidak ditemukan');
        }

        if ((string) ($cashout->status ?? '') === 'void' || (int) ($cashout->is_deleted ?? 0) === 1) {
            $this->voidByCashout($idCashout, $actorId);
            return [];
        }

        $allocations = $this->getCashoutAllocations($idCashout);
        if (empty($allocations)) {
            throw new \RuntimeException('Alokasi cashout belum tersedia');
        }

        $now = date('Y-m-d H:i:s');
        $createdAt = $cashout->created_at ?: $now;
        $addBy = $cashout->add_by ? (int) $cashout->add_by : $actorId;
        $editBy = $actorId ?: ($cashout->edit_by ? (int) $cashout->edit_by : $addBy);
        $itemName = trim((string) ($cashout->item ?? ''));
        $label = 'Cashout Keuangan' . ($itemName !== '' ? ' - ' . $itemName : '');
        $idProyek = ! empty($cashout->id_proyek) ? (int) $cashout->id_proyek : null;

        $ids = [];
        foreach ($allocations as $alloc) {
            $ids[] = $this->ledgerRepo->upsertBySource([
                'direction'         => self::DIRECTION_EXPENSE,
                'source_type'       => self::SOURCE_CASHOUT_ALOKASI,
                'source_id'         => (int) $alloc->id,
                'source_detail_id'  => (int) $cashout->id,
                'id_mkdt'           => null,
                'id_kavling'        => ! empty($alloc->id_kavling) ? (int) $alloc->id_kavling : null,
                'id_proyek'         => $idProyek,
                'nominal'           => round($this->num($alloc->nominal ?? 0), 2),
                'tanggal_transaksi' => $this->validLedgerDate($cashout->tanggal_bayar ?? null),
                'label'             => $label,
                'keterangan'        => $cashout->keterangan ?? null,
                'status'            => 'active',
                'is_deleted'        => 0,
                'deleted_at'        => null,
                'deleted_by'        => null,
                'add_by'            => $addBy,
                'created_at'        => $createdAt,
                'edit_by'           => $editBy,
                'updated_at'        => $cashout->updated_at ?: $now,
            ]);
        }

        return $ids;
    }

    public function voidByCashout(int $idCashout, ?int $actorId = null): bool
    {
        if ($idCashout <= 0) {
            return true;
        }

        $allocations = $this->getCashoutAllocations($idCashout);
        foreach ($allocations as $alloc) {
            $this->ledgerRepo->voidBySource(self::SOURCE_CASHOUT_ALOKASI, (int) $alloc->id, $actorId);
        }

        $this->ledgerRepo->voidBySourceDetail(self::SOURCE_CASHOUT_ALOKASI, $idCashout, $actorId);

        return true;
    }

    public function syncExpensesFromPajak(int $idPajak, ?int $actorId = null): array
    {
        $row = $this->getPajak($idPajak);
        if (!$row) {
            throw new \RuntimeException('Data pajak tidak ditemukan');
        }

        return [
            'pph42' => $this->syncPajakExpense($row, self::SOURCE_PAJAK_PPH42, $actorId),
            'ppn' => $this->syncPajakExpense($row, self::SOURCE_PAJAK_PPN, $actorId),
        ];
    }

    public function getTotalIncome(array $filters = []): float
    {
        return $this->ledgerRepo->sumIncome($filters);
    }

    public function getTotalExpense(array $filters = []): float
    {
        return $this->ledgerRepo->sumExpense($filters);
    }

    public function getTotalIncomeByMkdt(int $idMkdt): float
    {
        return $this->getTotalIncome(['id_mkdt' => $idMkdt]);
    }

    public function getTotalIncomeByKavling(int $idKavling): float
    {
        return $this->getTotalIncome(['id_kavling' => $idKavling]);
    }

    public function getTotalIncomeByDateRange(string $dateFrom, string $dateTo): float
    {
        return $this->getTotalIncome([
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]);
    }

    protected function getLogPembayaran(int $idPembayaran): ?object
    {
        return $this->db->table('log_pembayaran lp')
            ->select('lp.*, mkdt.id_kavling')
            ->join('mkdt', 'mkdt.id_mkdt = lp.id_mkdt', 'left')
            ->where('lp.id_pembayaran', $idPembayaran)
            ->get()
            ->getRow();
    }

    protected function getDanaJaminan(int $idDanaAkad): ?object
    {
        return $this->db->table('dana_akad da')
            ->select('da.*, ld.nama_jaminan')
            ->join('list_dajam ld', 'ld.id = da.id_list_dajam', 'left')
            ->where('da.id', $idDanaAkad)
            ->get()
            ->getRow();
    }

    protected function getBankKprDisbursement(int $idDisbursement): ?object
    {
        if (! $this->db->tableExists('bank_kpr_disbursement')) {
            return null;
        }

        return $this->db->table('bank_kpr_disbursement bkd')
            ->select('bkd.*, lb.bank')
            ->join('list_bank lb', 'lb.id = bkd.id_bank', 'left')
            ->where('bkd.id', $idDisbursement)
            ->where('bkd.deleted_at', null)
            ->get()
            ->getRow();
    }

    protected function getPencairanAkadPaymentDetail(int $idPaymentDetail): ?object
    {
        return $this->db->table('pencairan_akad_payment_detail pd')
            ->select('
                pd.*,
                pi.jenis,
                pi.id_plan,
                pp.id_mkdt,
                pp.id_kavling,
                pay.tanggal_cair,
                pay.catatan,
                pay.add_by as payment_add_by,
                pay.created_at as payment_created_at
            ')
            ->join('pencairan_akad_pengajuan_detail pgd', 'pgd.id = pd.id_pengajuan_detail', 'left')
            ->join('pencairan_akad_item pi', 'pi.id = pgd.id_item', 'left')
            ->join('pencairan_akad_plan pp', 'pp.id = pi.id_plan', 'left')
            ->join('pencairan_akad_payment pay', 'pay.id = pd.id_payment', 'left')
            ->where('pd.id', $idPaymentDetail)
            ->get()
            ->getRow();
    }

    protected function getCashoutSubkonDetail(int $idCashoutSubkonDetail): ?object
    {
        return $this->db->table('cashout_subkon_detail csd')
            ->select('
                csd.*,
                cs.nomor_surat,
                cs.tanggal_surat,
                s.nama_subkon
            ')
            ->join('cashout_subkon cs', 'cs.id_cashout_subkon = csd.id_cashout_subkon', 'left')
            ->join('subkon s', 's.id = cs.id_subkon', 'left')
            ->where('csd.id_cashout_subkon_detail', $idCashoutSubkonDetail)
            ->get()
            ->getRow();
    }

    protected function getCashoutSubkonAllocations(int $idCashoutSubkonDetail): array
    {
        if (!$this->db->tableExists('cashout_subkon_detail_allocation')) {
            return [];
        }

        return $this->db->table('cashout_subkon_detail_allocation')
            ->where('id_cashout_subkon_detail', $idCashoutSubkonDetail)
            ->orderBy('id_kavling', 'ASC')
            ->get()
            ->getResult();
    }

    protected function getCashout(int $idCashout): ?object
    {
        if ($idCashout <= 0) {
            return null;
        }

        return $this->db->table('cashout c')
            ->select('c.*, lc.item')
            ->join('list_cashout lc', 'lc.id = c.id_item_cashout', 'left')
            ->where('c.id', $idCashout)
            ->get()
            ->getRow() ?: null;
    }

    protected function getCashoutAllocations(int $idCashout): array
    {
        if ($idCashout <= 0 || ! $this->db->tableExists('cashout_alokasi')) {
            return [];
        }

        return $this->db->table('cashout_alokasi')
            ->where('id_cashout', $idCashout)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResult();
    }

    protected function getBayarProduksi(int $idBayarProduksi): ?object
    {
        return $this->db->table('bayar_produksi bp')
            ->select('bp.*, lbp.item, kavling.id_mkdt')
            ->join('list_bayar_produksi lbp', 'lbp.id = bp.id_item_produksi', 'left')
            ->join('kavling', 'kavling.id_kavling = bp.id_kavling', 'left')
            ->where('bp.id', $idBayarProduksi)
            ->get()
            ->getRow();
    }

    protected function getPajak(int $idPajak): ?object
    {
        return $this->db->table('pajak p')
            ->select('p.*, kavling.id_kavling, cluster.id_proyek')
            ->join('kavling', 'kavling.id_pajak = p.id', 'left')
            ->join('jalan', 'jalan.id_jalan = kavling.id_jalan', 'left')
            ->join('cluster', 'cluster.id_cluster = jalan.id_cluster', 'left')
            ->where('p.id', $idPajak)
            ->get()
            ->getRow();
    }

    protected function syncPajakExpense(object $row, string $sourceType, ?int $actorId = null): int
    {
        $isPph42  = $sourceType === self::SOURCE_PAJAK_PPH42;
        $nominal  = $this->num($isPph42 ? ($row->pph42_nilai ?? 0) : ($row->ppn_nilai ?? 0));
        $tglBayar = $this->validLedgerDate($isPph42 ? ($row->pph42_tgl_bayar ?? null) : ($row->ppn_tgl_bayar ?? null));

        if ($nominal <= 0 || $tglBayar === null || $this->isPajakCoveredByPaidCashout($sourceType, (int) $row->id)) {
            $this->ledgerRepo->voidBySource($sourceType, (int) $row->id, $actorId);
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $createdAt = $row->created_at ?: $now;
        $addBy = $row->add_by ?: $actorId;
        $editBy = $actorId ?: ($row->edit_by ?: $addBy);

        return $this->ledgerRepo->upsertBySource([
            'direction' => self::DIRECTION_EXPENSE,
            'source_type' => $sourceType,
            'source_id' => (int) $row->id,
            'source_detail_id' => null,
            'id_mkdt' => $row->id_mkdt ? (int) $row->id_mkdt : null,
            'id_kavling' => $row->id_kavling ? (int) $row->id_kavling : null,
            'id_proyek' => ! empty($row->id_proyek) ? (int) $row->id_proyek : null,
            'nominal' => $nominal,
            'tanggal_transaksi' => $tglBayar,
            'label' => $isPph42 ? 'Pajak PPh4(2)' : 'Pajak PPN',
            'keterangan' => $this->pajakExpenseDescription($row, $isPph42),
            'status' => 'active',
            'is_deleted' => 0,
            'deleted_at' => null,
            'deleted_by' => null,
            'add_by' => $addBy,
            'created_at' => $createdAt,
            'edit_by' => $editBy,
            'updated_at' => $row->updated_at ?: $now,
        ]);
    }

    protected function isPajakCoveredByPaidCashout(string $sourceType, int $idPajak): bool
    {
        if ($idPajak <= 0 || ! $this->db->tableExists('cashout_source') || ! $this->db->tableExists('cashout')) {
            return false;
        }

        $count = $this->db->table('cashout_source cs')
            ->join('cashout c', 'c.id = cs.id_cashout')
            ->where('cs.source_type', $sourceType)
            ->where('cs.source_id', $idPajak)
            ->where('c.status', 'paid')
            ->where('c.is_deleted', 0)
            ->countAllResults();

        return $count > 0;
    }

    protected function cashoutSubkonExpenseDescription(object $detail): string
    {
        $parts = [];
        if (!empty($detail->nama_subkon)) {
            $parts[] = 'Subkon: ' . $detail->nama_subkon;
        }
        if (!empty($detail->nomor_surat)) {
            $parts[] = 'No SPK: ' . $detail->nomor_surat;
        }
        if (!empty($detail->cek_no)) {
            $parts[] = 'No Cek: ' . $detail->cek_no;
        }

        return implode(' | ', $parts);
    }

    protected function pajakExpenseDescription(object $row, bool $isPph42): string
    {
        $parts = [];

        if ($isPph42) {
            if (!empty($row->pph42_id_billing)) {
                $parts[] = 'ID Billing: ' . $row->pph42_id_billing;
            }
            if (!empty($row->pph42_ntpn)) {
                $parts[] = 'NTPN: ' . $row->pph42_ntpn;
            }
            if (!empty($row->pph42_keterangan)) {
                $parts[] = $row->pph42_keterangan;
            }
        } else {
            if (!empty($row->ppn_id_billing)) {
                $parts[] = 'ID Billing: ' . $row->ppn_id_billing;
            }
            if (!empty($row->ppn_ntpn)) {
                $parts[] = 'NTPN: ' . $row->ppn_ntpn;
            }
            if (!empty($row->ppn_no_faktur)) {
                $parts[] = 'No Faktur: ' . $row->ppn_no_faktur;
            }
            if (!empty($row->ppn_keterangan)) {
                $parts[] = $row->ppn_keterangan;
            }
        }

        return implode(' | ', $parts);
    }

    protected function validLedgerDate($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0000-00-00') {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $value;
    }

    protected function num($value): float
    {
        if ($value === null || $value === '') {
            return 0;
        }

        return (float) str_replace(',', '', (string) $value);
    }
}

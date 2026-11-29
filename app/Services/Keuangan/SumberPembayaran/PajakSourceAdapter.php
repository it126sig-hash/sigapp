<?php

namespace App\Services\Keuangan\SumberPembayaran;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;

class PajakSourceAdapter implements SourceAdapterInterface
{
    public const SOURCE_TYPE_PPH42 = 'pajak_pph42';
    public const SOURCE_TYPE_PPN   = 'pajak_ppn';
    public const DEPARTMENT_CODE   = 'pajak';
    public const DEPARTMENT_LABEL  = 'Pajak';
    public const DEFAULT_PENERIMA  = 'Kas Negara (DJP)';

    private BaseConnection $db;
    private string $sourceType;
    private bool $suggestedItemLoaded = false;
    private ?int $suggestedItemCashoutId = null;

    public function __construct(?BaseConnection $db = null, string $sourceType = self::SOURCE_TYPE_PPH42)
    {
        if (! in_array($sourceType, [self::SOURCE_TYPE_PPH42, self::SOURCE_TYPE_PPN], true)) {
            throw new InvalidArgumentException("Tipe sumber pajak tidak valid: {$sourceType}");
        }

        $this->db         = $db ?? \Config\Database::connect();
        $this->sourceType = $sourceType;
    }

    public function getSourceType(): string
    {
        return $this->sourceType;
    }

    public function getDepartmentCode(): string
    {
        return self::DEPARTMENT_CODE;
    }

    public function getDepartmentLabel(): string
    {
        return self::DEPARTMENT_LABEL;
    }

    public function getSourceLabel(): string
    {
        return $this->isPph42() ? 'Pajak - PPh Final 4(2)' : 'Pajak - PPN';
    }

    public function fetchList(array $filters = []): array
    {
        if (! $this->hasRequiredTables()) {
            return [];
        }

        $nilaiCol = $this->nilaiColumn();
        $dateExpr = $this->buildDateExpression();
        $builder  = $this->buildBaseQuery();

        $builder->where("COALESCE(p.{$nilaiCol}, 0) >", 0, false);

        $idProyek = isset($filters['id_proyek']) && $filters['id_proyek'] !== '' ? (int) $filters['id_proyek'] : 0;
        if ($idProyek > 0) {
            $builder->where('cl.id_proyek', $idProyek);
        }

        $idCluster = isset($filters['id_cluster']) && $filters['id_cluster'] !== '' ? (int) $filters['id_cluster'] : 0;
        if ($idCluster > 0) {
            $builder->where('cl.id_cluster', $idCluster);
        }

        $idJalan = isset($filters['id_jalan']) && $filters['id_jalan'] !== '' ? (int) $filters['id_jalan'] : 0;
        if ($idJalan > 0) {
            $builder->where('j.id_jalan', $idJalan);
        }

        $idKavling = isset($filters['id_kavling']) && $filters['id_kavling'] !== '' ? (int) $filters['id_kavling'] : 0;
        if ($idKavling > 0) {
            $builder->where('k.id_kavling', $idKavling);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $builder->where("{$dateExpr} >= " . $this->db->escape($dateFrom), null, false);
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $builder->where("{$dateExpr} <= " . $this->db->escape($dateTo), null, false);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('j.nama_jalan', $search)
                ->orLike('k.no_kavling', $search)
                ->orLike('cl.nama_cluster', $search)
                ->orLike('kon.nama_konsumen', $search);

            if ($this->isPph42()) {
                $builder
                    ->orLike('p.pph42_id_billing', $search)
                    ->orLike('p.pph42_ntpn', $search)
                    ->orLike('p.pph42_keterangan', $search);
            } else {
                $builder
                    ->orLike('p.ppn_id_billing', $search)
                    ->orLike('p.ppn_ntpn', $search)
                    ->orLike('p.ppn_no_faktur', $search)
                    ->orLike('p.ppn_keterangan', $search);
            }

            $builder->groupEnd();
        }

        $rows = $builder
            ->orderBy($dateExpr, 'DESC', false)
            ->orderBy('p.id', 'DESC')
            ->get()
            ->getResultArray();

        return array_map([$this, 'formatRow'], $rows);
    }

    public function findOne(int $sourceId): ?array
    {
        if ($sourceId <= 0 || ! $this->hasRequiredTables()) {
            return null;
        }

        $row = $this->buildBaseQuery()
            ->where('p.id', $sourceId)
            ->get()
            ->getRowArray();

        return $row ? $this->formatRow($row) : null;
    }

    public function findMany(array $sourceIds): array
    {
        if (! $this->hasRequiredTables()) {
            return [];
        }

        $ids = array_values(array_unique(array_filter(
            array_map('intval', $sourceIds),
            static fn (int $id): bool => $id > 0
        )));
        if ($ids === []) {
            return [];
        }

        $rows = $this->buildBaseQuery()
            ->whereIn('p.id', $ids)
            ->get()
            ->getResultArray();

        $mapped = [];
        foreach ($rows as $row) {
            $formatted = $this->formatRow($row);
            $mapped[$formatted['source_id']] = $formatted;
        }

        return $mapped;
    }

    private function buildBaseQuery(): BaseBuilder
    {
        $select = [
            'p.id AS source_id',
            'p.id_mkdt',
            'p.pph42_nilai',
            'p.pph42_id_billing',
            'p.pph42_ntpn',
            'p.pph42_tgl_bayar',
            'p.pph42_keterangan',
            'p.ppn_nilai',
            'p.ppn_id_billing',
            'p.ppn_ntpn',
            'p.ppn_tgl_bayar',
            'p.ppn_no_faktur',
            'p.ppn_keterangan',
            'p.created_at',
            'p.updated_at',
            'k.id_kavling',
            'k.no_kavling',
            'j.id_jalan',
            'j.nama_jalan',
            'cl.id_cluster',
            'cl.nama_cluster',
            'cl.id_proyek',
            'pr.nama_proyek',
            'kon.nama_konsumen',
        ];

        $builder = $this->db->table('pajak p')
            ->join('kavling k', 'k.id_pajak = p.id', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->join('proyek pr', 'pr.id_proyek = cl.id_proyek', 'left')
            ->join('mkdt m', 'm.id_mkdt = COALESCE(k.id_mkdt, p.id_mkdt)', 'left', false)
            ->join('konsumen kon', 'kon.id_konsumen = m.id_konsumen', 'left');

        if ($this->db->tableExists('users')) {
            $select[] = "COALESCE(NULLIF(u.name, ''), u.username) AS created_by_name";
            $builder->join('users u', 'u.id = COALESCE(p.edit_by, p.add_by)', 'left', false);
        }

        return $builder->select($select, false);
    }

    private function formatRow(array $row): array
    {
        $isPph42   = $this->isPph42();
        $namaJalan = trim((string) ($row['nama_jalan'] ?? ''));
        $noKavling = trim((string) ($row['no_kavling'] ?? ''));

        if ($namaJalan !== '' && $noKavling !== '') {
            $kavlingLabel = "{$namaJalan} No {$noKavling}";
        } elseif ($namaJalan !== '') {
            $kavlingLabel = $namaJalan;
        } elseif ($noKavling !== '') {
            $kavlingLabel = "No {$noKavling}";
        } else {
            $kavlingLabel = '';
        }

        $namaKonsumen = $this->nullableString($row['nama_konsumen'] ?? null);
        $nominal      = round((float) ($isPph42 ? ($row['pph42_nilai'] ?? 0) : ($row['ppn_nilai'] ?? 0)), 2);
        $idBilling    = $this->nullableString($isPph42 ? ($row['pph42_id_billing'] ?? null) : ($row['ppn_id_billing'] ?? null));
        $ntpn         = $this->nullableString($isPph42 ? ($row['pph42_ntpn'] ?? null) : ($row['ppn_ntpn'] ?? null));
        $noFaktur     = $isPph42 ? null : $this->nullableString($row['ppn_no_faktur'] ?? null);
        $tglBayar     = $this->nullableDate($isPph42 ? ($row['pph42_tgl_bayar'] ?? null) : ($row['ppn_tgl_bayar'] ?? null));
        $rawKet       = $this->nullableString($isPph42 ? ($row['pph42_keterangan'] ?? null) : ($row['ppn_keterangan'] ?? null));

        $tanggal = $tglBayar
            ?? $this->datePart($row['updated_at'] ?? null)
            ?? $this->datePart($row['created_at'] ?? null);

        $prefixLabel = $isPph42 ? 'PPh Final 4(2)' : 'PPN';
        $labelTarget = $kavlingLabel;
        if ($namaKonsumen !== null) {
            $labelTarget = $labelTarget !== '' ? "{$labelTarget} ({$namaKonsumen})" : $namaKonsumen;
        }
        $itemLabel = $labelTarget !== '' ? "{$prefixLabel} - {$labelTarget}" : $prefixLabel;

        $refParts = [];
        if ($noFaktur !== null) {
            $refParts[] = 'Faktur: ' . $noFaktur;
        }
        if ($idBilling !== null) {
            $refParts[] = 'Billing: ' . $idBilling;
        }
        if ($ntpn !== null) {
            $refParts[] = 'NTPN: ' . $ntpn;
        }
        $referensi = implode(' | ', $refParts);

        $ketParts = $refParts;
        if ($rawKet !== null) {
            $ketParts[] = $rawKet;
        }
        $keterangan = $ketParts !== [] ? implode(' | ', $ketParts) : null;

        return [
            'source_type'               => $this->sourceType,
            'source_id'                 => (int) ($row['source_id'] ?? 0),
            'departemen_code'           => self::DEPARTMENT_CODE,
            'departemen_label'          => self::DEPARTMENT_LABEL,
            'department_code'           => self::DEPARTMENT_CODE,
            'department_label'          => self::DEPARTMENT_LABEL,
            'jenis_pajak'               => $isPph42 ? 'pph42' : 'ppn',
            'id_proyek'                 => isset($row['id_proyek']) && $row['id_proyek'] !== null ? (int) $row['id_proyek'] : null,
            'nama_proyek'               => $this->nullableString($row['nama_proyek'] ?? null),
            'id_cluster'                => isset($row['id_cluster']) && $row['id_cluster'] !== null ? (int) $row['id_cluster'] : null,
            'nama_cluster'              => $this->nullableString($row['nama_cluster'] ?? null),
            'id_jalan'                  => isset($row['id_jalan']) && $row['id_jalan'] !== null ? (int) $row['id_jalan'] : null,
            'nama_jalan'                => $this->nullableString($namaJalan),
            'id_kavling'                => isset($row['id_kavling']) && $row['id_kavling'] !== null ? (int) $row['id_kavling'] : null,
            'kavling_label'             => $kavlingLabel,
            'nama_konsumen'             => $namaKonsumen,
            'tanggal'                   => $tanggal,
            'tanggal_sumber'            => $tanggal,
            'tgl_bayar'                 => $tglBayar,
            'item_label'                => $itemLabel,
            'referensi'                 => $referensi,
            'nominal'                   => $nominal,
            'nominal_sumber'            => $nominal,
            'id_billing'                => $idBilling,
            'ntpn'                      => $ntpn,
            'no_faktur'                 => $noFaktur,
            'penerima'                  => self::DEFAULT_PENERIMA,
            'keterangan'                => $keterangan,
            'suggested_item_cashout_id' => $this->resolveSuggestedItemCashoutId(),
            'is_multi_kavling'          => false,
            'kavling_count'             => isset($row['id_kavling']) && (int) $row['id_kavling'] > 0 ? 1 : 0,
            'can_select_single_kavling' => true,
            'created_by_name'           => $this->nullableString($row['created_by_name'] ?? null),
            'created_at'                => $this->nullableString($row['created_at'] ?? null),
        ];
    }

    private function resolveSuggestedItemCashoutId(): ?int
    {
        if ($this->suggestedItemLoaded) {
            return $this->suggestedItemCashoutId;
        }

        $this->suggestedItemLoaded = true;
        if (! $this->db->tableExists('list_cashout')) {
            return null;
        }

        $targetLower = $this->isPph42() ? 'pph final 4(2)' : 'ppn';
        $row = $this->db->table('list_cashout')
            ->select('id')
            ->where("LOWER(TRIM(item)) = " . $this->db->escape($targetLower), null, false)
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        $this->suggestedItemCashoutId = $row && isset($row['id']) ? (int) $row['id'] : null;

        return $this->suggestedItemCashoutId;
    }

    private function isPph42(): bool
    {
        return $this->sourceType === self::SOURCE_TYPE_PPH42;
    }

    private function nilaiColumn(): string
    {
        return $this->isPph42() ? 'pph42_nilai' : 'ppn_nilai';
    }

    private function buildDateExpression(): string
    {
        $tglCol   = $this->isPph42() ? 'pph42_tgl_bayar' : 'ppn_tgl_bayar';
        $isSqlite = strtolower((string) ($this->db->DBDriver ?? '')) === 'sqlite3';

        if ($isSqlite) {
            return "COALESCE(NULLIF(NULLIF(p.{$tglCol}, ''), '0000-00-00'), substr(p.updated_at, 1, 10), substr(p.created_at, 1, 10))";
        }

        return "COALESCE(p.{$tglCol}, DATE(p.updated_at), DATE(p.created_at))";
    }

    private function hasRequiredTables(): bool
    {
        return $this->db->tableExists('pajak')
            && $this->db->tableExists('kavling')
            && $this->db->tableExists('jalan')
            && $this->db->tableExists('cluster')
            && $this->db->tableExists('proyek');
    }

    private function datePart(mixed $value): ?string
    {
        $str = $this->nullableString($value);
        if ($str === null || strlen($str) < 10) {
            return null;
        }

        return $this->nullableDate(substr($str, 0, 10));
    }

    private function nullableDate(mixed $value): ?string
    {
        $str = $this->nullableString($value);
        if ($str === null || $str === '0000-00-00') {
            return null;
        }

        return $str;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);

        return $str === '' ? null : $str;
    }
}

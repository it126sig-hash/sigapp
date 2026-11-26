<?php

namespace App\Services\Keuangan\SumberPembayaran;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseBuilder;

class ProduksiSourceAdapter implements SourceAdapterInterface
{
    public const SOURCE_TYPE      = 'bayar_produksi';
    public const DEPARTMENT_CODE  = 'produksi';
    public const DEPARTMENT_LABEL = 'Produksi';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function getSourceType(): string
    {
        return self::SOURCE_TYPE;
    }

    public function getDepartmentCode(): string
    {
        return self::DEPARTMENT_CODE;
    }

    public function getDepartmentLabel(): string
    {
        return self::DEPARTMENT_LABEL;
    }

    public function fetchList(array $filters = []): array
    {
        $builder = $this->buildBaseQuery();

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
            $builder->where('bp.id_kavling', $idKavling);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $builder->where('bp.tanggal_bayar >=', $dateFrom);
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $builder->where('bp.tanggal_bayar <=', $dateTo);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('lbp.item', $search)
                ->orLike('j.nama_jalan', $search)
                ->orLike('k.no_kavling', $search)
                ->orLike('kon.nama_konsumen', $search)
                ->orLike('bp.keterangan', $search)
                ->groupEnd();
        }

        $rows = $builder
            ->orderBy('bp.tanggal_bayar', 'DESC')
            ->orderBy('bp.id', 'DESC')
            ->get()
            ->getResultArray();

        return array_map([$this, 'formatRow'], $rows);
    }

    public function findOne(int $sourceId): ?array
    {
        if ($sourceId <= 0) {
            return null;
        }

        $row = $this->buildBaseQuery()
            ->where('bp.id', $sourceId)
            ->get()
            ->getRowArray();

        return $row ? $this->formatRow($row) : null;
    }

    public function findMany(array $sourceIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $sourceIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $rows = $this->buildBaseQuery()
            ->whereIn('bp.id', $ids)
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
        return $this->db->table('bayar_produksi bp')
            ->select([
                'bp.id AS source_id',
                'bp.id_kavling',
                'bp.nominal',
                'bp.tanggal_bayar',
                'bp.keterangan',
                'bp.created_at',
                'lbp.item AS item_label',
                'k.no_kavling',
                'j.id_jalan',
                'j.nama_jalan',
                'cl.id_cluster',
                'cl.nama_cluster',
                'cl.id_proyek',
                'p.nama_proyek',
                'kon.nama_konsumen',
                "COALESCE(NULLIF(u.name, ''), u.username) AS created_by_name",
            ], false)
            ->join('list_bayar_produksi lbp', 'lbp.id = bp.id_item_produksi', 'left')
            ->join('kavling k', 'k.id_kavling = bp.id_kavling', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek', 'left')
            ->join('mkdt m', 'm.id_mkdt = k.id_mkdt', 'left')
            ->join('konsumen kon', 'kon.id_konsumen = m.id_konsumen', 'left')
            ->join('users u', 'u.id = bp.add_by', 'left');
    }

    private function formatRow(array $row): array
    {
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

        return [
            'source_type'     => self::SOURCE_TYPE,
            'source_id'       => (int) ($row['source_id'] ?? 0),
            'departemen_code' => self::DEPARTMENT_CODE,
            'departemen_label'=> self::DEPARTMENT_LABEL,
            'id_proyek'       => isset($row['id_proyek']) && $row['id_proyek'] !== null ? (int) $row['id_proyek'] : null,
            'nama_proyek'     => $this->nullableString($row['nama_proyek'] ?? null),
            'id_cluster'      => isset($row['id_cluster']) && $row['id_cluster'] !== null ? (int) $row['id_cluster'] : null,
            'nama_cluster'    => $this->nullableString($row['nama_cluster'] ?? null),
            'id_jalan'        => isset($row['id_jalan']) && $row['id_jalan'] !== null ? (int) $row['id_jalan'] : null,
            'nama_jalan'      => $this->nullableString($namaJalan),
            'id_kavling'      => isset($row['id_kavling']) && $row['id_kavling'] !== null ? (int) $row['id_kavling'] : null,
            'kavling_label'   => $kavlingLabel,
            'nama_konsumen'   => $this->nullableString($row['nama_konsumen'] ?? null),
            'tanggal'         => $this->nullableString($row['tanggal_bayar'] ?? null),
            'item_label'      => (string) ($row['item_label'] ?? ''),
            'nominal'         => round((float) ($row['nominal'] ?? 0), 2),
            'keterangan'      => $this->nullableString($row['keterangan'] ?? null),
            'created_by_name' => $this->nullableString($row['created_by_name'] ?? null),
            'created_at'      => $this->nullableString($row['created_at'] ?? null),
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = (string) $value;

        return $str === '' ? null : $str;
    }
}

<?php

namespace App\Services\Keuangan;

use App\Repositories\Keuangan\KavlingCashflowReportRepository;
use App\Services\FileAccessService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;
use DateTimeImmutable;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class KavlingCashflowReportService
{
    public const MENU_URL = 'laporan/cash-in-out-kavling';

    public const STATUS_OPTIONS = [
        'all'             => 'Semua Kavling',
        'has_transaction' => 'Ada Mutasi Cash-In / Cash-Out',
        'terjual'         => 'Terjual',
        'stock'           => 'Stock / Belum Terjual',
        'surplus'         => 'Surplus (Cash-In > Cash-Out)',
        'defisit'         => 'Defisit (Cash-Out > Cash-In)',
    ];

    private KavlingCashflowReportRepository $repository;
    private ?ActiveProyekService $activeProyekService;
    private ?MenuAccessService $menuAccessService;
    private ?FileAccessService $fileAccessService;

    public function __construct(
        ?KavlingCashflowReportRepository $repository = null,
        ?ActiveProyekService $activeProyekService = null,
        ?MenuAccessService $menuAccessService = null,
        ?FileAccessService $fileAccessService = null
    ) {
        $this->repository          = $repository ?? new KavlingCashflowReportRepository();
        $this->activeProyekService = $activeProyekService;
        $this->menuAccessService   = $menuAccessService;
        $this->fileAccessService   = $fileAccessService;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMetaPayload(?int $idProyek = null): array
    {
        $proyekRows = $this->repository->getProyekList();
        $proyekList = array_map(static fn (object $row): array => [
            'id_proyek'     => (int) $row->id_proyek,
            'nama_proyek'   => (string) ($row->nama_proyek ?? ''),
            'kode_keuangan' => (string) ($row->kode_keuangan ?? ''),
        ], $proyekRows);

        $activeProject = null;
        if ($idProyek !== null && $idProyek > 0) {
            foreach ($proyekList as $item) {
                if ($item['id_proyek'] === $idProyek) {
                    $activeProject = [
                        'id'   => $item['id_proyek'],
                        'name' => $item['nama_proyek'],
                    ];
                    break;
                }
            }
        } elseif ($idProyek === null) {
            $activeObj = $this->getActiveProyekService()->resolveAndGet();
            if ($activeObj) {
                $activeProject = [
                    'id'   => (int) $activeObj->id_proyek,
                    'name' => (string) ($activeObj->nama_proyek ?? ''),
                ];
            }
        }

        $effectiveProyekId = $idProyek === 0 ? null : (isset($activeProject['id']) ? (int) $activeProject['id'] : null);
        $clusterJalan      = $this->repository->getClusterJalanOptions($effectiveProyekId);

        $userId  = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        $canView = false;
        if ($userId > 0) {
            $menuAccess = $this->getMenuAccessService();
            $isAdmin    = in_array(1, $menuAccess->getUserGroupIds($userId), true);
            $canView    = $isAdmin || $menuAccess->canAccessUrl($userId, self::MENU_URL);
        }

        $statusOptions = [];
        foreach (self::STATUS_OPTIONS as $value => $label) {
            $statusOptions[] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        return [
            'active_project'  => $activeProject,
            'proyek_list'     => $proyekList,
            'cluster_options' => $clusterJalan['clusters'],
            'jalan_options'   => $clusterJalan['jalan'],
            'status_options'  => $statusOptions,
            'permissions'     => [
                'can_view'   => $canView,
                'can_export' => $canView,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $pagination
     * @return array<string, mixed>
     */
    public function getSummary(array $filters = [], array $pagination = []): array
    {
        $normalizedFilters    = $this->normalizeFilters($filters, $pagination);
        $normalizedPagination = $this->normalizePagination($pagination);

        $raw  = $this->repository->getSummary($normalizedFilters, $normalizedPagination);
        $rows = array_map(fn (array $row): array => $this->formatSummaryRow($row), $raw['rows'] ?? []);
        $kpi  = $this->recalculateKpi($raw['kpi'] ?? [], count($rows));

        return [
            'draw'            => $normalizedPagination['draw'],
            'recordsTotal'    => (int) ($raw['recordsTotal'] ?? 0),
            'recordsFiltered' => (int) ($raw['recordsFiltered'] ?? 0),
            'kpi'             => $kpi,
            'rows'            => $rows,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getDetail(int $idKavling, array $filters = [], ?int $actorId = null): array
    {
        if ($idKavling <= 0) {
            throw new InvalidArgumentException('ID Kavling tidak valid.');
        }

        [$dateFrom, $dateTo] = $this->validateDateRange(
            trim((string) ($filters['date_from'] ?? '')),
            trim((string) ($filters['date_to'] ?? ''))
        );

        $kavling = $this->repository->getKavlingHeader($idKavling);
        if ($kavling === null) {
            throw new InvalidArgumentException('Data kavling tidak ditemukan.');
        }

        $rawCashIn  = $this->repository->getKavlingCashInDetails($idKavling, $dateFrom, $dateTo);
        $rawCashOut = $this->repository->getKavlingCashOutDetails($idKavling, $dateFrom, $dateTo);

        $cashinPembayaran = 0.0;
        $cashinAkad       = 0.0;
        $cashinDajam      = 0.0;
        $cashInRows       = [];

        foreach ($rawCashIn as $item) {
            $nominal = round($this->cleanNumeric($item['nominal'] ?? 0), 2);
            $kat     = (string) ($item['kategori'] ?? 'pembayaran');

            if ($kat === 'akad') {
                $cashinAkad = round($cashinAkad + $nominal, 2);
            } elseif ($kat === 'dajam') {
                $cashinDajam = round($cashinDajam + $nominal, 2);
            } else {
                $cashinPembayaran = round($cashinPembayaran + $nominal, 2);
            }

            $item['nominal'] = $nominal;
            $cashInRows[]    = $item;
        }

        $cashoutKeuangan = 0.0;
        $cashoutProduksi = 0.0;
        $cashoutSubkon   = 0.0;
        $cashoutMgm      = 0.0;
        $cashoutPajak    = 0.0;
        $cashOutRows     = [];

        foreach ($rawCashOut as $item) {
            $nominal = round($this->cleanNumeric($item['nominal'] ?? 0), 2);
            $kat     = (string) ($item['kategori'] ?? 'keuangan');

            switch ($kat) {
                case 'produksi':
                    $cashoutProduksi = round($cashoutProduksi + $nominal, 2);
                    break;
                case 'subkon':
                    $cashoutSubkon = round($cashoutSubkon + $nominal, 2);
                    break;
                case 'mgm':
                    $cashoutMgm = round($cashoutMgm + $nominal, 2);
                    break;
                case 'pajak':
                    $cashoutPajak = round($cashoutPajak + $nominal, 2);
                    break;
                default:
                    $cashoutKeuangan = round($cashoutKeuangan + $nominal, 2);
                    break;
            }

            $idCashout    = (int) ($item['id_cashout'] ?? 0);
            $hasLampiran  = $idCashout > 0 && ! empty($item['lampiran_path']);
            $lampiranUrl  = null;
            $downloadUrl  = null;
            if ($hasLampiran) {
                $lampiranUrl = $this->buildSignedLampiranUrl($idCashout, false, $actorId);
                $downloadUrl = $this->buildSignedLampiranUrl($idCashout, true, $actorId);
            }

            unset($item['lampiran_path']);
            $item['nominal']               = $nominal;
            $item['has_lampiran']          = $hasLampiran;
            $item['lampiran_url']          = $lampiranUrl;
            $item['lampiran_download_url'] = $downloadUrl;
            $cashOutRows[]                 = $item;
        }

        $totalCashin  = round($cashinPembayaran + $cashinAkad + $cashinDajam, 2);
        $totalCashout = round($cashoutKeuangan + $cashoutProduksi + $cashoutSubkon + $cashoutMgm + $cashoutPajak, 2);
        $netCashflow  = round($totalCashin - $totalCashout, 2);

        $isTerjual = ! empty($kavling['id_mkdt'])
            && (int) ($kavling['is_batal'] ?? 0) === 0
            && (string) ($kavling['status_mkdt'] ?? '') !== 'Batal';

        return [
            'kavling' => [
                'id_kavling'     => (int) $kavling['id_kavling'],
                'id_proyek'      => (int) ($kavling['id_proyek'] ?? 0),
                'nama_proyek'    => (string) ($kavling['nama_proyek'] ?? ''),
                'id_cluster'     => (int) ($kavling['id_cluster'] ?? 0),
                'nama_cluster'   => (string) ($kavling['nama_cluster'] ?? ''),
                'id_jalan'       => (int) ($kavling['id_jalan'] ?? 0),
                'nama_jalan'     => (string) ($kavling['nama_jalan'] ?? ''),
                'no_kavling'     => (string) ($kavling['no_kavling'] ?? ''),
                'alamat_kavling' => $this->formatAlamatKavling($kavling['nama_jalan'] ?? '', $kavling['no_kavling'] ?? ''),
                'tipe_rumah'     => (string) ($kavling['tipe_rumah'] ?? ''),
                'no_tipe_rumah'  => (string) ($kavling['no_tipe_rumah'] ?? ''),
                'id_mkdt'        => ! empty($kavling['id_mkdt']) ? (int) $kavling['id_mkdt'] : null,
                'status_mkdt'    => $kavling['status_mkdt'] !== null ? (string) $kavling['status_mkdt'] : null,
                'status_unit'    => $isTerjual ? 'Terjual' : 'Stock',
                'is_terjual'     => $isTerjual,
                'nama_konsumen'  => trim((string) ($kavling['nama_konsumen'] ?? '')) ?: '-',
            ],
            'summary' => [
                'cashin_pembayaran' => $cashinPembayaran,
                'cashin_akad'       => $cashinAkad,
                'cashin_dajam'      => $cashinDajam,
                'total_cashin'      => $totalCashin,
                'cashout_keuangan'  => $cashoutKeuangan,
                'cashout_produksi'  => $cashoutProduksi,
                'cashout_subkon'    => $cashoutSubkon,
                'cashout_mgm'       => $cashoutMgm,
                'cashout_pajak'     => $cashoutPajak,
                'total_cashout'     => $totalCashout,
                'net_cashflow'      => $netCashflow,
                'status_cashflow'   => $this->resolveCashflowStatus($netCashflow),
                'cashin_count'      => count($cashInRows),
                'cashout_count'     => count($cashOutRows),
            ],
            'cash_in_rows'  => $cashInRows,
            'cash_out_rows' => $cashOutRows,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{filename: string, content: string}
     */
    public function exportExcel(array $filters = []): array
    {
        $normalizedFilters = $this->normalizeFilters($filters);
        $rawRows           = $this->repository->getExportRows($normalizedFilters, $filters);

        $rows             = [];
        $cashinPembayaran = 0.0;
        $cashinAkad       = 0.0;
        $cashinDajam      = 0.0;
        $cashoutKeuangan  = 0.0;
        $cashoutProduksi  = 0.0;
        $cashoutSubkon    = 0.0;
        $cashoutMgm       = 0.0;
        $cashoutPajak     = 0.0;

        foreach ($rawRows as $rawRow) {
            $row = $this->formatSummaryRow($rawRow);
            $rows[] = $row;

            $cashinPembayaran = round($cashinPembayaran + $row['cashin_pembayaran'], 2);
            $cashinAkad       = round($cashinAkad + $row['cashin_akad'], 2);
            $cashinDajam      = round($cashinDajam + $row['cashin_dajam'], 2);
            $cashoutKeuangan  = round($cashoutKeuangan + $row['cashout_keuangan'], 2);
            $cashoutProduksi  = round($cashoutProduksi + $row['cashout_produksi'], 2);
            $cashoutSubkon    = round($cashoutSubkon + $row['cashout_subkon'], 2);
            $cashoutMgm       = round($cashoutMgm + $row['cashout_mgm'], 2);
            $cashoutPajak     = round($cashoutPajak + $row['cashout_pajak'], 2);
        }

        $totalCashin  = round($cashinPembayaran + $cashinAkad + $cashinDajam, 2);
        $totalCashout = round($cashoutKeuangan + $cashoutProduksi + $cashoutSubkon + $cashoutMgm + $cashoutPajak, 2);
        $netCashflow  = round($totalCashin - $totalCashout, 2);

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Summary Cash In Out');

        $sheet->setCellValue('A1', 'LAPORAN SUMMARY CASH-IN & CASH-OUT PER KAVLING');
        $sheet->mergeCells('A1:Q1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $periodeText = ($normalizedFilters['date_from'] !== '' || $normalizedFilters['date_to'] !== '')
            ? ($normalizedFilters['date_from'] ?: 'Awal') . ' s/d ' . ($normalizedFilters['date_to'] ?: 'Sekarang')
            : 'Keseluruhan (All-Time)';
        $statusLabel = self::STATUS_OPTIONS[$normalizedFilters['status_filter']] ?? 'Semua Kavling';
        $sheet->setCellValue('A2', 'Periode: ' . $periodeText . ' | Status: ' . $statusLabel . ' | Dicetak: ' . date('d-m-Y H:i'));
        $sheet->mergeCells('A2:Q2');

        $sheet->setCellValue(
            'A3',
            sprintf(
                'Total Kavling: %d | Total Cash-In: Rp %s | Total Cash-Out: Rp %s | Net Cash Flow: Rp %s',
                count($rows),
                number_format($totalCashin, 0, ',', '.'),
                number_format($totalCashout, 0, ',', '.'),
                number_format($netCashflow, 0, ',', '.')
            )
        );
        $sheet->mergeCells('A3:Q3');
        $sheet->getStyle('A3')->getFont()->setBold(true);

        $headers = [
            'No',
            'Proyek',
            'Cluster',
            'Alamat Kavling',
            'Konsumen',
            'Status Unit',
            'Pembayaran Konsumen',
            'Pencairan Akad / KPR',
            'Dana Jaminan',
            'Total Cash-In',
            'Cashout Keuangan',
            'Pembayaran Produksi',
            'Cashout Subkon',
            'MGM',
            'Pajak',
            'Total Cash-Out',
            'Net Cash Flow',
        ];

        $headerRowIndex = 5;
        $sheet->fromArray($headers, null, 'A' . $headerRowIndex);
        $sheet->getStyle('A5:Q5')->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '2057A3'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $rowIndex = 6;
        $no       = 1;
        foreach ($rows as $row) {
            $sheet->fromArray([
                $no++,
                $row['nama_proyek'],
                $row['nama_cluster'] !== '' ? $row['nama_cluster'] : '-',
                $row['alamat_kavling'],
                $row['nama_konsumen'],
                $row['status_unit'],
                $row['cashin_pembayaran'],
                $row['cashin_akad'],
                $row['cashin_dajam'],
                $row['total_cashin'],
                $row['cashout_keuangan'],
                $row['cashout_produksi'],
                $row['cashout_subkon'],
                $row['cashout_mgm'],
                $row['cashout_pajak'],
                $row['total_cashout'],
                $row['net_cashflow'],
            ], null, 'A' . $rowIndex);
            $rowIndex++;
        }

        $totalRowIndex = $rowIndex;
        $sheet->fromArray([
            '',
            'GRAND TOTAL',
            '',
            count($rows) . ' Kavling',
            '',
            '',
            $cashinPembayaran,
            $cashinAkad,
            $cashinDajam,
            $totalCashin,
            $cashoutKeuangan,
            $cashoutProduksi,
            $cashoutSubkon,
            $cashoutMgm,
            $cashoutPajak,
            $totalCashout,
            $netCashflow,
        ], null, 'A' . $totalRowIndex);

        $sheet->getStyle("A{$totalRowIndex}:Q{$totalRowIndex}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'EEF3FB'],
            ],
            'borders' => [
                'top'    => ['borderStyle' => Border::BORDER_THIN],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE],
            ],
        ]);

        $sheet->getStyle("G6:Q{$totalRowIndex}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("A5:Q{$totalRowIndex}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach (range('A', 'Q') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        ob_start();
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        $content = (string) ob_get_clean();

        return [
            'filename' => 'Summary_Cash_In_Out_Kavling_' . date('Ymd_His') . '.xlsx',
            'content'  => $content,
        ];
    }

    public function cleanNumeric(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }
        if (! is_string($value)) {
            return 0.0;
        }

        $cleaned = preg_replace('/[^\d.,-]/', '', trim($value));
        if ($cleaned === null || $cleaned === '') {
            return 0.0;
        }

        if (str_contains($cleaned, ',') && str_contains($cleaned, '.')) {
            if (strrpos($cleaned, ',') > strrpos($cleaned, '.')) {
                $cleaned = str_replace('.', '', $cleaned);
                $cleaned = str_replace(',', '.', $cleaned);
            } else {
                $cleaned = str_replace(',', '', $cleaned);
            }
        } elseif (str_contains($cleaned, ',')) {
            $parts = explode(',', $cleaned);
            if (count($parts) === 2 && strlen($parts[1]) <= 2) {
                $cleaned = str_replace(',', '.', $cleaned);
            } else {
                $cleaned = str_replace(',', '', $cleaned);
            }
        }

        return is_numeric($cleaned) ? (float) $cleaned : 0.0;
    }

    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $pagination
     * @return array<string, mixed>
     */
    private function normalizeFilters(array $filters, array $pagination = []): array
    {
        $statusRaw = strtolower(trim((string) ($filters['status_filter'] ?? 'all')));
        if ($statusRaw === '') {
            $statusRaw = 'all';
        }
        if (! array_key_exists($statusRaw, self::STATUS_OPTIONS)) {
            throw new InvalidArgumentException('Filter status kavling tidak valid.');
        }

        [$dateFrom, $dateTo] = $this->validateDateRange(
            trim((string) ($filters['date_from'] ?? '')),
            trim((string) ($filters['date_to'] ?? ''))
        );

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search === '' && isset($pagination['search']['value'])) {
            $search = trim((string) $pagination['search']['value']);
        }

        return [
            'id_proyek'     => $this->positiveIntOrNull($filters['id_proyek'] ?? null),
            'id_cluster'    => $this->positiveIntOrNull($filters['id_cluster'] ?? null),
            'id_jalan'      => $this->positiveIntOrNull($filters['id_jalan'] ?? null),
            'status_filter' => $statusRaw,
            'date_from'     => $dateFrom,
            'date_to'       => $dateTo,
            'search'        => $search,
        ];
    }

    /**
     * @param array<string, mixed> $pagination
     * @return array<string, mixed>
     */
    private function normalizePagination(array $pagination): array
    {
        $length = isset($pagination['length']) ? (int) $pagination['length'] : 25;
        if ($length === -1) {
            $length = 500;
        } elseif ($length < 1) {
            $length = 25;
        } else {
            $length = min($length, 500);
        }

        $orderBy  = trim((string) ($pagination['order_by'] ?? ''));
        $orderDir = strtolower(trim((string) ($pagination['order_dir'] ?? '')));

        if ($orderBy === '' && isset($pagination['order'][0]['column'])) {
            $colIdx  = (int) $pagination['order'][0]['column'];
            $colData = $pagination['columns'][$colIdx]['data']
                ?? $pagination['columns'][$colIdx]['name']
                ?? '';
            $orderBy = trim((string) $colData);
        }
        if ($orderDir === '' && isset($pagination['order'][0]['dir'])) {
            $orderDir = strtolower(trim((string) $pagination['order'][0]['dir']));
        }

        return [
            'draw'      => max(0, (int) ($pagination['draw'] ?? 0)),
            'start'     => max(0, (int) ($pagination['start'] ?? 0)),
            'length'    => $length,
            'order_by'  => $orderBy !== '' ? $orderBy : 'default',
            'order_dir' => $orderDir === 'desc' ? 'DESC' : 'ASC',
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function validateDateRange(string $dateFrom, string $dateTo): array
    {
        if ($dateFrom !== '' && ! $this->isValidIsoDate($dateFrom)) {
            throw new InvalidArgumentException('Format tanggal awal tidak valid (gunakan YYYY-MM-DD).');
        }
        if ($dateTo !== '' && ! $this->isValidIsoDate($dateTo)) {
            throw new InvalidArgumentException('Format tanggal akhir tidak valid (gunakan YYYY-MM-DD).');
        }
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            throw new InvalidArgumentException('Tanggal awal tidak boleh lebih besar dari tanggal akhir.');
        }

        return [$dateFrom, $dateTo];
    }

    private function isValidIsoDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatSummaryRow(array $row): array
    {
        $cashinPembayaran = round($this->cleanNumeric($row['cashin_pembayaran'] ?? 0), 2);
        $cashinAkad       = round($this->cleanNumeric($row['cashin_akad'] ?? 0), 2);
        $cashinDajam      = round($this->cleanNumeric($row['cashin_dajam'] ?? 0), 2);
        $totalCashin      = round($cashinPembayaran + $cashinAkad + $cashinDajam, 2);

        $cashoutKeuangan = round($this->cleanNumeric($row['cashout_keuangan'] ?? 0), 2);
        $cashoutProduksi = round($this->cleanNumeric($row['cashout_produksi'] ?? 0), 2);
        $cashoutSubkon   = round($this->cleanNumeric($row['cashout_subkon'] ?? 0), 2);
        $cashoutMgm      = round($this->cleanNumeric($row['cashout_mgm'] ?? 0), 2);
        $cashoutPajak    = round($this->cleanNumeric($row['cashout_pajak'] ?? 0), 2);
        $totalCashout    = round($cashoutKeuangan + $cashoutProduksi + $cashoutSubkon + $cashoutMgm + $cashoutPajak, 2);

        $netCashflow = round($totalCashin - $totalCashout, 2);
        $isTerjual   = (int) ($row['is_terjual'] ?? 0) === 1;

        return [
            'id_kavling'        => (int) ($row['id_kavling'] ?? 0),
            'id_proyek'         => (int) ($row['id_proyek'] ?? 0),
            'nama_proyek'       => (string) ($row['nama_proyek'] ?? ''),
            'id_cluster'        => (int) ($row['id_cluster'] ?? 0),
            'nama_cluster'      => (string) ($row['nama_cluster'] ?? ''),
            'id_jalan'          => (int) ($row['id_jalan'] ?? 0),
            'nama_jalan'        => (string) ($row['nama_jalan'] ?? ''),
            'no_kavling'        => (string) ($row['no_kavling'] ?? ''),
            'alamat_kavling'    => $this->formatAlamatKavling($row['nama_jalan'] ?? '', $row['no_kavling'] ?? ''),
            'tipe_rumah'        => (string) ($row['tipe_rumah'] ?? ''),
            'no_tipe_rumah'     => (string) ($row['no_tipe_rumah'] ?? ''),
            'id_mkdt'           => ! empty($row['id_mkdt']) ? (int) $row['id_mkdt'] : null,
            'status_mkdt'       => isset($row['status_mkdt']) && $row['status_mkdt'] !== '' ? (string) $row['status_mkdt'] : null,
            'status_unit'       => $isTerjual ? 'Terjual' : 'Stock',
            'is_terjual'        => $isTerjual,
            'nama_konsumen'     => trim((string) ($row['nama_konsumen'] ?? '')) ?: '-',
            'cashin_pembayaran' => $cashinPembayaran,
            'cashin_akad'       => $cashinAkad,
            'cashin_dajam'      => $cashinDajam,
            'total_cashin'      => $totalCashin,
            'cashout_keuangan'  => $cashoutKeuangan,
            'cashout_produksi'  => $cashoutProduksi,
            'cashout_subkon'    => $cashoutSubkon,
            'cashout_mgm'       => $cashoutMgm,
            'cashout_pajak'     => $cashoutPajak,
            'total_cashout'     => $totalCashout,
            'net_cashflow'      => $netCashflow,
            'status_cashflow'   => $this->resolveCashflowStatus($netCashflow),
        ];
    }

    /**
     * @param array<string, mixed> $rawKpi
     * @return array<string, int|float>
     */
    private function recalculateKpi(array $rawKpi, int $fallbackCount): array
    {
        $cashinPembayaran = round($this->cleanNumeric($rawKpi['cashin_pembayaran'] ?? 0), 2);
        $cashinAkad       = round($this->cleanNumeric($rawKpi['cashin_akad'] ?? 0), 2);
        $cashinDajam      = round($this->cleanNumeric($rawKpi['cashin_dajam'] ?? 0), 2);
        $totalCashin      = round($cashinPembayaran + $cashinAkad + $cashinDajam, 2);

        $cashoutKeuangan = round($this->cleanNumeric($rawKpi['cashout_keuangan'] ?? 0), 2);
        $cashoutProduksi = round($this->cleanNumeric($rawKpi['cashout_produksi'] ?? 0), 2);
        $cashoutSubkon   = round($this->cleanNumeric($rawKpi['cashout_subkon'] ?? 0), 2);
        $cashoutMgm      = round($this->cleanNumeric($rawKpi['cashout_mgm'] ?? 0), 2);
        $cashoutPajak    = round($this->cleanNumeric($rawKpi['cashout_pajak'] ?? 0), 2);
        $totalCashout    = round($cashoutKeuangan + $cashoutProduksi + $cashoutSubkon + $cashoutMgm + $cashoutPajak, 2);

        return [
            'total_kavling'     => isset($rawKpi['total_kavling']) ? (int) $rawKpi['total_kavling'] : $fallbackCount,
            'cashin_pembayaran' => $cashinPembayaran,
            'cashin_akad'       => $cashinAkad,
            'cashin_dajam'      => $cashinDajam,
            'total_cashin'      => $totalCashin,
            'cashout_keuangan'  => $cashoutKeuangan,
            'cashout_produksi'  => $cashoutProduksi,
            'cashout_subkon'    => $cashoutSubkon,
            'cashout_mgm'       => $cashoutMgm,
            'cashout_pajak'     => $cashoutPajak,
            'total_cashout'     => $totalCashout,
            'net_cashflow'      => round($totalCashin - $totalCashout, 2),
        ];
    }

    private function formatAlamatKavling(string $namaJalan, string $noKavling): string
    {
        $jalan = trim($namaJalan);
        $no    = trim($noKavling);

        if ($jalan !== '' && $no !== '') {
            return $jalan . ' No. ' . $no;
        }
        if ($no !== '') {
            return 'No. ' . $no;
        }

        return $jalan !== '' ? $jalan : '-';
    }

    private function resolveCashflowStatus(float $netCashflow): string
    {
        if ($netCashflow > 0) {
            return 'surplus';
        }
        if ($netCashflow < 0) {
            return 'defisit';
        }

        return 'impas';
    }

    private function positiveIntOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }
        $int = (int) $value;

        return $int > 0 ? $int : null;
    }

    private function buildSignedLampiranUrl(int $idCashout, bool $download = false, ?int $actorId = null): string
    {
        if (! function_exists('site_url')) {
            helper('url');
        }

        return $this->getFileAccessService()->signedUrl('cashout_lampiran', $idCashout, 3600, null, $download, $actorId);
    }

    private function getActiveProyekService(): ActiveProyekService
    {
        if ($this->activeProyekService === null) {
            $this->activeProyekService = new ActiveProyekService();
        }

        return $this->activeProyekService;
    }

    private function getMenuAccessService(): MenuAccessService
    {
        if ($this->menuAccessService === null) {
            $this->menuAccessService = new MenuAccessService();
        }

        return $this->menuAccessService;
    }

    private function getFileAccessService(): FileAccessService
    {
        if ($this->fileAccessService === null) {
            $this->fileAccessService = new FileAccessService();
        }

        return $this->fileAccessService;
    }
}

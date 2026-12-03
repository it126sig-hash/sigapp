<?php

namespace App\Services\Pajak;

use App\Enums\NotificationEvent;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\Keuangan\CoaRepository;
use App\Repositories\Pajak\PajakRepository;
use App\Services\FileAccessService;
use App\Services\Keuangan\CashOutService;
use App\Services\Keuangan\FinanceLedgerService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;

class PajakService
{
    public const SOURCE_TYPE_PPH42         = 'pajak_pph42';
    public const SOURCE_TYPE_PPN           = 'pajak_ppn';
    public const DEFAULT_PENERIMA          = 'Kas Negara (DJP)';
    public const ALLOWED_FILE_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];
    public const MAX_FILE_SIZE_BYTES     = 10485760; // 10 MB
    private const MAX_NOMINAL_VALUE      = 9999999999.0; // Sesuai kolom decimal(10,0)
    private const FLOAT_EPSILON          = 0.005;

    protected PajakRepository $repo;
    protected FileAccessService $fileAccessService;
    protected FinanceLedgerService $financeLedgerService;
    protected NotifikasiService $notif;
    protected ActiveProyekService $activeProyekService;
    protected BaseConnection $db;
    protected ?CashoutSourceRepository $sourceRepo = null;
    protected ?CoaRepository $coaRepo = null;
    protected ?CashOutService $cashOutService = null;

    public function __construct(
        ?PajakRepository $repo = null,
        ?FileAccessService $fileAccessService = null,
        ?FinanceLedgerService $financeLedgerService = null,
        ?NotifikasiService $notif = null,
        ?ActiveProyekService $activeProyekService = null,
        ?BaseConnection $db = null,
        ?CashoutSourceRepository $sourceRepo = null,
        ?CoaRepository $coaRepo = null,
        ?CashOutService $cashOutService = null
    ) {
        $this->db = $db ?? db_connect();
        $this->repo = $repo ?? new PajakRepository($this->db);
        $this->fileAccessService = $fileAccessService ?? new FileAccessService($this->db);
        $this->financeLedgerService = $financeLedgerService ?? new FinanceLedgerService($this->db);
        $this->notif = $notif ?? new NotifikasiService();
        $this->activeProyekService = $activeProyekService ?? new ActiveProyekService();
        $this->sourceRepo = $sourceRepo;
        $this->coaRepo = $coaRepo;
        $this->cashOutService = $cashOutService;
    }

    public function getMetaPayload(?int $activeProjectId = null): array
    {
        $proyekList = $this->repo->getProyekList();

        $activeProject = null;
        if ($activeProjectId !== null && $activeProjectId > 0) {
            foreach ($proyekList as $pItem) {
                if ((int) $pItem['id_proyek'] === $activeProjectId) {
                    $activeProject = [
                        'id'   => (int) $pItem['id_proyek'],
                        'name' => (string) $pItem['nama_proyek'],
                    ];
                    break;
                }
            }
        }

        if ($activeProject === null) {
            $activeProyek = $this->activeProyekService->resolveAndGet($activeProjectId);
            if ($activeProyek) {
                $activeProject = [
                    'id'   => (int) $activeProyek->id_proyek,
                    'name' => (string) ($activeProyek->nama_proyek ?? ''),
                ];
            }
        }

        $effectiveProyekId = (int) ($activeProject['id'] ?? 0);
        $clusterOptions    = $effectiveProyekId > 0 ? $this->repo->getClustersByProyek($effectiveProyekId) : [];
        $jalanOptions      = $effectiveProyekId > 0 ? $this->repo->getJalanByProyek($effectiveProyekId) : [];

        $canManagePajak   = $this->currentUserInGroups([1, 3, 10]);
        $canCreateCashout = $this->currentUserInGroups([1, 3]);

        $defaultCashoutItems = $this->repo->getDefaultPajakCashoutItems();
        $coaOptions          = [];
        $coaKasOptions       = [];

        if ($canCreateCashout && $effectiveProyekId > 0 && $this->db->tableExists('coa')) {
            $coaRepo  = $this->getCoaRepository();
            $leafRows = $coaRepo->getActiveLeafOptions($effectiveProyekId);

            $coaOptions = array_map(static fn (object $row): array => [
                'id'               => (int) $row->id,
                'id_proyek'        => (int) $row->id_proyek,
                'no_akun'          => (string) $row->no_akun,
                'nama_akun'        => (string) $row->nama_akun,
                'tipe_akun'        => $row->tipe_akun !== null ? (string) $row->tipe_akun : null,
                'parent_id'        => $row->parent_id !== null ? (int) $row->parent_id : null,
                'parent_no_akun'   => isset($row->parent_no_akun) && $row->parent_no_akun !== null ? (string) $row->parent_no_akun : null,
                'parent_nama_akun' => isset($row->parent_nama_akun) && $row->parent_nama_akun !== null ? (string) $row->parent_nama_akun : null,
                'level'            => (int) ($row->level ?? 0),
            ], $leafRows);

            $coaKasOptions = array_values(array_filter($coaOptions, static function (array $coa): bool {
                $haystack = strtolower((string) ($coa['tipe_akun'] ?? '') . ' ' . (string) ($coa['nama_akun'] ?? ''));

                return str_contains($haystack, 'kas') || str_contains($haystack, 'bank');
            }));
            if ($coaKasOptions === []) {
                $coaKasOptions = $coaOptions;
            }

            if ($this->db->tableExists('coa_item_default')) {
                foreach (['pph42', 'ppn'] as $key) {
                    if (is_array($defaultCashoutItems[$key] ?? null) && ! empty($defaultCashoutItems[$key]['id'])) {
                        $defCoa = $coaRepo->getDefaultCoaForItem($effectiveProyekId, (int) $defaultCashoutItems[$key]['id']);
                        $defaultCashoutItems[$key]['default_id_coa'] = $defCoa ? (int) $defCoa->id : null;
                    }
                }
            }
        }

        return [
            'active_project'        => $activeProject,
            'proyek_list'           => $proyekList,
            'cluster_options'       => $clusterOptions,
            'jalan_options'         => $jalanOptions,
            'tarif_pph'             => $this->repo->getTarifPph(),
            'tarif_ppn'             => $this->repo->getTarifPpn(),
            'default_cashout_items' => $defaultCashoutItems,
            'coa_options'           => $coaOptions,
            'coa_kas_options'       => $coaKasOptions,
            'status_pajak_options'  => [
                ['value' => 'all', 'label' => 'Semua Status Pajak'],
                ['value' => 'belum_input', 'label' => 'Belum Input Pajak'],
                ['value' => 'pph_belum_bayar', 'label' => 'PPh 4(2) Belum Bayar'],
                ['value' => 'pph_dibayar', 'label' => 'PPh 4(2) Dibayar'],
                ['value' => 'ppn_belum_bayar', 'label' => 'PPN Belum Bayar'],
                ['value' => 'ppn_dibayar', 'label' => 'PPN Dibayar'],
                ['value' => 'selesai', 'label' => 'Selesai (PPh & PPN Dibayar)'],
            ],
            'status_cashout_options' => [
                ['value' => 'all', 'label' => 'Semua Status CashOut'],
                ['value' => 'belum_cashout', 'label' => 'Belum CashOut'],
                ['value' => 'sebagian', 'label' => 'Sebagian CashOut'],
                ['value' => 'lunas_cashout', 'label' => 'Lunas CashOut'],
            ],
            'file_categories' => [
                ['key' => 'pph42_ebilling', 'id_group' => 10, 'kategori' => 9,  'label' => 'E-billing PPh 4(2)'],
                ['key' => 'pph42_bpn',      'id_group' => 10, 'kategori' => 10, 'label' => 'Bukti Penerimaan Negara (BPN) PPh 4(2)'],
                ['key' => 'ppn_ebilling',   'id_group' => 10, 'kategori' => 11, 'label' => 'E-billing PPN'],
                ['key' => 'ppn_bpn',        'id_group' => 10, 'kategori' => 12, 'label' => 'Bukti Penerimaan Negara (BPN) PPN'],
                ['key' => 'ppn_faktur',     'id_group' => 10, 'kategori' => 13, 'label' => 'Faktur Pajak PPN'],
            ],
            'permissions' => [
                'can_view'           => true,
                'can_manage'         => $canManagePajak,
                'can_manage_pajak'   => $canManagePajak,
                'can_create_cashout' => $canCreateCashout,
            ],
        ];
    }

    public function getKelolaPajakMeta(?int $proyekId = null): array
    {
        return $this->getMetaPayload($proyekId);
    }

    /**
     * Daftar tarif pajak aktif (`pph` dan `ppn`) untuk konsumsi lintas modul.
     *
     * @return array{pph: array<int, array<string, mixed>>, ppn: array<int, array<string, mixed>>}
     */
    public function getTarifList(): array
    {
        return [
            'pph' => $this->repo->getTarifPph(),
            'ppn' => $this->repo->getTarifPpn(),
        ];
    }

    /**
     * Daftar kavling + KPI ringkasan untuk halaman khusus Kelola Pajak (`RAW_JSON_READY`).
     * Mendukung pagination opsional (`page`, `per_page`, atau `paginate`); jika tidak dikirim,
     * seluruh baris dikembalikan untuk kompatibilitas view legacy (`pajak.js`).
     *
     * @param array<string, mixed> $filters
     * @return array{
     *   rows: array<int, array<string, mixed>>,
     *   summary: array<string, int|float>,
     *   pagination?: array{page: int, per_page: int, total: int, total_pages: int}
     * }
     */
    public function getKelolaPajakList(array $filters = []): array
    {
        $rows = $this->repo->getKelolaPajakRows($filters);

        $totalKavling        = count($rows);
        $sudahAdaPajak       = 0;
        $pph42Terutang       = 0.0;
        $pph42Dibayar        = 0.0;
        $pph42BelumBayar     = 0.0;
        $ppnTerutang         = 0.0;
        $ppnDibayar          = 0.0;
        $ppnBelumBayar       = 0.0;
        $sudahCashoutNominal = 0.0;
        $belumCashoutNominal = 0.0;
        $belumCashoutCount   = 0;

        foreach ($rows as $row) {
            if (! empty($row['has_pajak'])) {
                $sudahAdaPajak++;
            }

            $pphNilai  = round((float) ($row['pph42']['nilai'] ?? 0), 2);
            $pphStatus = (string) ($row['pph42']['status'] ?? 'belum_input');
            $pph42Terutang = round($pph42Terutang + $pphNilai, 2);
            if ($pphStatus === 'dibayar') {
                $pph42Dibayar = round($pph42Dibayar + $pphNilai, 2);
            } elseif ($pphStatus === 'belum_bayar') {
                $pph42BelumBayar = round($pph42BelumBayar + $pphNilai, 2);
            }

            $ppnNilai  = round((float) ($row['ppn']['nilai'] ?? 0), 2);
            $ppnStatus = (string) ($row['ppn']['status'] ?? 'belum_input');
            $ppnTerutang = round($ppnTerutang + $ppnNilai, 2);
            if ($ppnStatus === 'dibayar') {
                $ppnDibayar = round($ppnDibayar + $ppnNilai, 2);
            } elseif ($ppnStatus === 'belum_bayar') {
                $ppnBelumBayar = round($ppnBelumBayar + $ppnNilai, 2);
            }

            $covered = round((float) ($row['cashout']['total_covered'] ?? 0), 2);
            $sisa    = round((float) ($row['cashout']['total_sisa'] ?? 0), 2);
            $sudahCashoutNominal = round($sudahCashoutNominal + $covered, 2);
            $belumCashoutNominal = round($belumCashoutNominal + $sisa, 2);
            if ($sisa > 0.004) {
                $belumCashoutCount++;
            }
        }

        $summary = [
            'total_kavling'         => $totalKavling,
            'sudah_ada_pajak'       => $sudahAdaPajak,
            'pph42_terutang'        => $pph42Terutang,
            'pph42_dibayar'         => $pph42Dibayar,
            'pph42_belum_bayar'     => $pph42BelumBayar,
            'ppn_terutang'          => $ppnTerutang,
            'ppn_dibayar'           => $ppnDibayar,
            'ppn_belum_bayar'       => $ppnBelumBayar,
            'sudah_cashout_nominal' => $sudahCashoutNominal,
            'belum_cashout_nominal' => $belumCashoutNominal,
            'belum_cashout_count'   => $belumCashoutCount,
        ];

        $hasPage     = array_key_exists('page', $filters) && $filters['page'] !== '' && $filters['page'] !== null;
        $hasPerPage  = array_key_exists('per_page', $filters) && $filters['per_page'] !== '' && $filters['per_page'] !== null;
        $isPaginated = $hasPage || $hasPerPage || ! empty($filters['paginate']);

        if (! $isPaginated) {
            return [
                'rows'    => $rows,
                'summary' => $summary,
            ];
        }

        $page       = $hasPage ? max(1, (int) $filters['page']) : 1;
        $perPage    = $hasPerPage ? max(1, min(100, (int) $filters['per_page'])) : 25;
        $totalPages = $totalKavling > 0 ? (int) ceil($totalKavling / $perPage) : 0;
        $offset     = ($page - 1) * $perPage;
        $pagedRows  = array_values(array_slice($rows, $offset, $perPage));

        return [
            'rows'       => $pagedRows,
            'summary'    => $summary,
            'pagination' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $totalKavling,
                'total_pages' => $totalPages,
            ],
        ];
    }

    public function getPajakData(int $idKavling, ?int $actorId = null): ?object
    {
        return $this->getOneBundle($idKavling, $actorId);
    }

    public function getKavlingDetailBundle(int $idKavling, ?int $actorId = null): ?object
    {
        return $this->getOneBundle($idKavling, $actorId);
    }

    public function getOneBundle(int $idKavling, ?int $actorId = null): ?object
    {
        if ($idKavling <= 0) {
            return null;
        }

        $bundle = $this->repo->getPajakBundleByKavling($idKavling);
        $data = $bundle['pajak'] ?? null;

        if (! $data) {
            return null;
        }

        $uid = $actorId ?: (function_exists('user_id') && user_id() ? (int) user_id() : 0);

        $data->file_ajb = $this->mapFileUrls($bundle['file_ajb'] ?? [], $uid);
        $data->file = $this->mapFileUrls($bundle['file'] ?? [], $uid);
        $data->file_ppn = $this->mapFileUrls($bundle['file_ppn'] ?? [], $uid);

        $idPajak = ! empty($data->id) ? (int) $data->id : 0;
        $data->cashout = $this->buildCashoutStatusForPajakRow(
            $idPajak,
            round((float) ($data->pph42_nilai ?? 0), 2),
            round((float) ($data->ppn_nilai ?? 0), 2)
        );

        return $data;
    }

    /**
     * Buat voucher CashOut V2 langsung dari data Pajak (shortcut "Catat ke CashOut").
     *
     * @param array<string, mixed> $postData
     * @return array<string, mixed>
     */
    public function createCashoutFromPajak(array $postData, int $actorId): array
    {
        $idPajak    = (int) ($postData['id_pajak'] ?? 0);
        $jenisPajak = strtolower(trim((string) ($postData['jenis_pajak'] ?? '')));

        if ($idPajak <= 0) {
            return [
                'success'     => false,
                'status_code' => 422,
                'messages'    => 'ID pajak wajib diisi dan valid.',
            ];
        }

        if (! in_array($jenisPajak, ['pph42', 'ppn'], true)) {
            return [
                'success'     => false,
                'status_code' => 422,
                'messages'    => 'Jenis pajak tidak valid (gunakan pph42 atau ppn).',
            ];
        }

        try {
            $tanggalBayar = $this->normalizeDate($postData['tanggal_bayar'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return [
                'success'     => false,
                'status_code' => 422,
                'messages'    => $e->getMessage(),
            ];
        }

        if ($tanggalBayar === null) {
            return [
                'success'     => false,
                'status_code' => 422,
                'messages'    => 'Tanggal pembayaran wajib diisi (YYYY-MM-DD).',
            ];
        }

        $nominal = round($this->cleanNumeric($postData['nominal'] ?? null), 2);
        if ($nominal <= 0) {
            return [
                'success'     => false,
                'status_code' => 422,
                'messages'    => 'Nominal CashOut pajak harus lebih dari 0.',
            ];
        }

        $idCoa = (int) ($postData['id_coa'] ?? 0);
        if ($idCoa <= 0) {
            return [
                'success'     => false,
                'status_code' => 422,
                'messages'    => 'Akun COA biaya pajak wajib dipilih.',
            ];
        }

        $pajakRow = $this->repo->getPajakWithKavlingById($idPajak);
        if (! $pajakRow) {
            return [
                'success'     => false,
                'status_code' => 404,
                'messages'    => 'Data pajak tidak ditemukan.',
            ];
        }

        $idKavling = ! empty($pajakRow->id_kavling) ? (int) $pajakRow->id_kavling : 0;
        $idProyek  = ! empty($pajakRow->id_proyek) ? (int) $pajakRow->id_proyek : 0;
        if ($idKavling <= 0 || $idProyek <= 0) {
            return [
                'success'     => false,
                'status_code' => 422,
                'messages'    => 'Data pajak belum terhubung ke kavling/proyek yang valid.',
            ];
        }

        $isPph42    = $jenisPajak === 'pph42';
        $sourceType = $isPph42 ? self::SOURCE_TYPE_PPH42 : self::SOURCE_TYPE_PPN;
        $labelJenis = $isPph42 ? 'PPh Final 4(2)' : 'PPN';
        $taxNominal = round((float) ($isPph42 ? ($pajakRow->pph42_nilai ?? 0) : ($pajakRow->ppn_nilai ?? 0)), 2);

        if ($taxNominal <= 0) {
            return [
                'success'     => false,
                'status_code' => 422,
                'messages'    => "Nominal {$labelJenis} belum diisi pada data pajak kavling ini.",
            ];
        }

        $coveredMap     = $this->getCashoutSourceRepository()->getCoveredSummaryBySources($sourceType, [$idPajak]);
        $alreadyCovered = round((float) ($coveredMap[$idPajak]['total_covered'] ?? 0), 2);
        $sisaNominal    = max(0.0, round($taxNominal - $alreadyCovered, 2));

        if ($sisaNominal <= 0.004) {
            return [
                'success'     => false,
                'status_code' => 422,
                'messages'    => "Pembayaran {$labelJenis} untuk kavling ini sudah lunas dicatat di CashOut.",
            ];
        }

        if ($nominal > $sisaNominal + self::FLOAT_EPSILON) {
            $sisaFmt = 'Rp ' . number_format($sisaNominal, 0, ',', '.');

            return [
                'success'     => false,
                'status_code' => 422,
                'messages'    => "Nominal melebihi sisa {$labelJenis} yang belum dicatat CashOut ({$sisaFmt}).",
            ];
        }

        $idItemCashout = $this->normalizeNullableInt($postData['id_item_cashout'] ?? null);
        if ($idItemCashout === null) {
            $defaultItems  = $this->repo->getDefaultPajakCashoutItems();
            $idItemCashout = $isPph42
                ? (int) ($defaultItems['pph42']['id'] ?? 0)
                : (int) ($defaultItems['ppn']['id'] ?? 0);
        }

        if ($idItemCashout <= 0) {
            return [
                'success'     => false,
                'status_code' => 422,
                'messages'    => "Item master CashOut untuk {$labelJenis} tidak ditemukan.",
            ];
        }

        $idCoaKas   = $this->normalizeNullableInt($postData['id_coa_kas'] ?? null);
        $noVoucher  = $this->normalizeNullableString($postData['no_voucher'] ?? null);
        $penerima   = $this->normalizeNullableString($postData['penerima'] ?? null) ?? self::DEFAULT_PENERIMA;
        $keterangan = $this->normalizeNullableString($postData['keterangan'] ?? null);

        if ($keterangan === null) {
            $namaJalan    = trim((string) ($pajakRow->nama_jalan ?? ''));
            $noKavling    = trim((string) ($pajakRow->no_kavling ?? ''));
            $kavlingLabel = trim($namaJalan . ($noKavling !== '' ? " No {$noKavling}" : ''));
            $refParts     = ["{$labelJenis}" . ($kavlingLabel !== '' ? " - {$kavlingLabel}" : '')];

            if ($isPph42) {
                if (! empty($pajakRow->pph42_id_billing)) {
                    $refParts[] = 'Billing: ' . trim((string) $pajakRow->pph42_id_billing);
                }
                if (! empty($pajakRow->pph42_ntpn)) {
                    $refParts[] = 'NTPN: ' . trim((string) $pajakRow->pph42_ntpn);
                }
            } else {
                if (! empty($pajakRow->ppn_no_faktur)) {
                    $refParts[] = 'Faktur: ' . trim((string) $pajakRow->ppn_no_faktur);
                }
                if (! empty($pajakRow->ppn_id_billing)) {
                    $refParts[] = 'Billing: ' . trim((string) $pajakRow->ppn_id_billing);
                }
                if (! empty($pajakRow->ppn_ntpn)) {
                    $refParts[] = 'NTPN: ' . trim((string) $pajakRow->ppn_ntpn);
                }
            }

            $keterangan = implode(' | ', $refParts);
        }

        $cashoutPayload = [
            'id_proyek'       => $idProyek,
            'id_item_cashout' => $idItemCashout,
            'tanggal_bayar'   => $tanggalBayar,
            'total'           => $nominal,
            'nominal'         => $nominal,
            'id_coa'          => $idCoa,
            'id_coa_kas'      => $idCoaKas,
            'penerima'        => $penerima,
            'keterangan'      => $keterangan,
            'target_type'     => 'kavling',
            'id_kavling'      => $idKavling,
            'allocation_mode' => 'direct',
            'sources'         => [[
                'source_type'     => $sourceType,
                'source_id'       => $idPajak,
                'nominal_covered' => $nominal,
            ]],
        ];

        if ($noVoucher !== null) {
            $cashoutPayload['no_voucher'] = $noVoucher;
        }

        $saveResult = $this->getCashOutService()->saveCashOutV2($cashoutPayload, null, $actorId);
        if (! ($saveResult['success'] ?? false)) {
            return [
                'success'     => false,
                'status_code' => (int) ($saveResult['status_code'] ?? 422),
                'messages'    => (string) ($saveResult['messages'] ?? 'Gagal membuat voucher CashOut pajak.'),
            ];
        }

        // Sinkronkan tanggal bayar pajak bila sebelumnya masih kosong agar konsisten dengan voucher CashOut
        $tglBayarSynced = false;
        $tglCol         = $isPph42 ? 'pph42_tgl_bayar' : 'ppn_tgl_bayar';
        $currentTgl     = trim((string) ($pajakRow->{$tglCol} ?? ''));
        if ($currentTgl === '' || $currentTgl === '0000-00-00') {
            $synced = $this->repo->updateTglBayarIfEmpty(
                $idPajak,
                $tglCol,
                $tanggalBayar,
                $actorId > 0 ? $actorId : null
            );
            if ($synced) {
                $this->financeLedgerService->syncExpensesFromPajak($idPajak, $actorId > 0 ? $actorId : null);
                $tglBayarSynced = true;
            }
        }

        return [
            'success'     => true,
            'status_code' => 201,
            'messages'    => "Voucher CashOut {$labelJenis} berhasil dibuat.",
            'data'        => [
                'cashout'          => $saveResult['data'] ?? null,
                'id_pajak'         => $idPajak,
                'id_kavling'       => $idKavling,
                'jenis_pajak'      => $jenisPajak,
                'source_type'      => $sourceType,
                'tgl_bayar_synced' => $tglBayarSynced,
            ],
        ];
    }

    public function savePajakData(array $postData, array $uploadedFiles, int $actorId): array
    {
        $idKavling = (int) ($postData['id_kavling'] ?? 0);
        if ($idKavling <= 0) {
            return [
                'success'  => false,
                'messages' => 'ID kavling tidak valid.',
            ];
        }

        $existingBundle = $this->repo->getPajakBundleByKavling($idKavling);
        $kavlingContext = $existingBundle['pajak'] ?? null;
        if (! $kavlingContext) {
            return [
                'success'  => false,
                'messages' => 'Data kavling tidak ditemukan.',
            ];
        }

        try {
            $pph42TglBayar = $this->normalizeDate($postData['pph42_tgl_bayar'] ?? null);
            $ppnTglBayar   = $this->normalizeDate($postData['ppn_tgl_bayar'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return [
                'success'  => false,
                'messages' => $e->getMessage(),
            ];
        }

        $idMkdt     = $this->normalizeNullableInt($postData['id_mkdt'] ?? null);
        $pph42Tarif = $this->normalizeNullableInt($postData['pph42_tarif'] ?? null);
        $ppnTarif   = $this->normalizeNullableInt($postData['ppn_tarif'] ?? null);

        $tarifPphMap = $this->indexTarifById($this->repo->getTarifPph());
        $tarifPpnMap = $this->indexTarifById($this->repo->getTarifPpn());

        if ($pph42Tarif !== null && ! isset($tarifPphMap[$pph42Tarif])) {
            return [
                'success'  => false,
                'messages' => 'Tarif PPh 4(2) tidak valid.',
            ];
        }

        if ($ppnTarif !== null && ! isset($tarifPpnMap[$ppnTarif])) {
            return [
                'success'  => false,
                'messages' => 'Tarif PPN tidak valid.',
            ];
        }

        $hargaJualNet = max(0.0, (float) ($kavlingContext->harga_jual_net ?? 0));
        $hargaPpnDb   = max(0.0, (float) ($kavlingContext->harga_ppn ?? 0));

        $pph42NilaiRaw      = $postData['pph42_nilai'] ?? null;
        $isPph42NilaiEmpty  = $pph42NilaiRaw === null || trim((string) $pph42NilaiRaw) === '';
        if ($isPph42NilaiEmpty && $pph42Tarif !== null && $hargaJualNet > 0) {
            $pph42Nilai = round($hargaJualNet * ((float) ($tarifPphMap[$pph42Tarif]['besar'] ?? 0) / 100));
        } else {
            $pph42Nilai = $this->cleanNumeric($pph42NilaiRaw);
        }

        $ppnNilaiRaw      = $postData['ppn_nilai'] ?? null;
        $isPpnNilaiEmpty  = $ppnNilaiRaw === null || trim((string) $ppnNilaiRaw) === '';
        if ($isPpnNilaiEmpty && $ppnTarif !== null) {
            if ($hargaPpnDb > 0) {
                $ppnNilai = round($hargaPpnDb);
            } elseif ($hargaJualNet > 0) {
                $ppnNilai = round($hargaJualNet * ((float) ($tarifPpnMap[$ppnTarif]['besar'] ?? 0) / 100));
            } else {
                $ppnNilai = 0.0;
            }
        } else {
            $ppnNilai = $this->cleanNumeric($ppnNilaiRaw);
        }

        if ($pph42Nilai < 0 || $ppnNilai < 0) {
            return [
                'success'  => false,
                'messages' => 'Nominal PPh 4(2) dan PPN tidak boleh bernilai negatif.',
            ];
        }

        if ($pph42Nilai > self::MAX_NOMINAL_VALUE || $ppnNilai > self::MAX_NOMINAL_VALUE) {
            return [
                'success'  => false,
                'messages' => 'Nominal pajak melebihi batas maksimum yang diizinkan.',
            ];
        }

        $pph42Nilai = round($pph42Nilai);
        $ppnNilai   = round($ppnNilai);

        $fields = [
            'id_mkdt'          => $idMkdt,
            'pph42_tarif'      => $pph42Tarif,
            'pph42_nilai'      => $pph42Nilai,
            'pph42_id_billing' => $this->normalizeNullableString($postData['pph42_id_billing'] ?? null),
            'pph42_ntpn'       => $this->normalizeNullableString($postData['pph42_ntpn'] ?? null),
            'pph42_tgl_bayar'  => $pph42TglBayar,
            'pph42_keterangan' => $this->normalizeNullableString($postData['pph42_keterangan'] ?? null),
            'ppn_tarif'        => $ppnTarif,
            'ppn_nilai'        => $ppnNilai,
            'ppn_id_billing'   => $this->normalizeNullableString($postData['ppn_id_billing'] ?? null),
            'ppn_ntpn'         => $this->normalizeNullableString($postData['ppn_ntpn'] ?? null),
            'ppn_tgl_bayar'    => $ppnTglBayar,
            'ppn_keterangan'   => $this->normalizeNullableString($postData['ppn_keterangan'] ?? null),
            'ppn_no_faktur'    => $this->normalizeNullableString($postData['ppn_no_faktur'] ?? null),
        ];

        $requestedIdPajak = $this->normalizeNullableInt($postData['id'] ?? null) ?? 0;
        $linkedIdPajak    = $this->normalizeNullableInt($kavlingContext->id ?? null) ?? 0;
        $resolvedIdPajak  = 0;

        if ($requestedIdPajak > 0 && $this->repo->find($requestedIdPajak)) {
            $resolvedIdPajak = $requestedIdPajak;
        } elseif ($linkedIdPajak > 0 && $this->repo->find($linkedIdPajak)) {
            $resolvedIdPajak = $linkedIdPajak;
        }

        $isNew   = $resolvedIdPajak <= 0;
        $idPajak = $resolvedIdPajak;

        $fileConfigs = [
            ['input' => 'pph42_file-bpn',      'kategori' => 10, 'default_key' => 'pph42_kategori-bpn',      'ket_key' => 'pph42_file_keterangan-bpn'],
            ['input' => 'pph42_file-ebilling', 'kategori' => 9,  'default_key' => 'pph42_kategori-ebilling', 'ket_key' => 'pph42_file_keterangan-ebilling'],
            ['input' => 'ppn_file-bpn',        'kategori' => 12, 'default_key' => 'ppn_kategori-bpn',        'ket_key' => 'ppn_file_keterangan-bpn'],
            ['input' => 'ppn_file-faktur',     'kategori' => 13, 'default_key' => 'ppn_kategori-faktur',     'ket_key' => 'ppn_file_keterangan-faktur'],
            ['input' => 'ppn_file-ebilling',   'kategori' => 11, 'default_key' => 'ppn_kategori-ebilling',   'ket_key' => 'ppn_file_keterangan-ebilling'],
        ];

        $writtenFiles = [];
        $this->db->transBegin();

        try {
            foreach ($fileConfigs as $cfg) {
                $file = $uploadedFiles[$cfg['input']] ?? null;
                if ($file instanceof UploadedFile) {
                    $writtenPath = $this->storePajakFile(
                        $file,
                        $idKavling,
                        $cfg['kategori'],
                        $postData[$cfg['default_key']] ?? null,
                        $postData[$cfg['ket_key']] ?? null,
                        $actorId
                    );
                    if ($writtenPath !== null) {
                        $writtenFiles[] = $writtenPath;
                    }
                }
            }

            if ($isNew) {
                $idPajak = $this->insertPajak($fields, $idKavling, $actorId);
            } else {
                $this->updatePajak($idPajak, $fields, $actorId, $idKavling);
            }

            $this->financeLedgerService->syncExpensesFromPajak($idPajak, $actorId);

            if ($pph42Nilai > 0 && ! empty($pph42TglBayar)) {
                $notif = $isNew ? 'Melakukan pembayaran PPH42' : 'Melakukan perubahan pembayaran/detail pada PPH42';
                $this->notif->tambah_notif(
                    '3;5',
                    $notif,
                    $actorId,
                    $idKavling,
                    0,
                    NotificationEvent::PAJAK_PPH,
                    null,
                    'siteplan/view?id_kavling=' . $idKavling . '&tab=legal'
                );
            }

            if ($ppnNilai > 0 && ! empty($ppnTglBayar)) {
                $notif = $isNew ? 'Melakukan pembayaran PPN' : 'Melakukan perubahan pembayaran/detail pada PPN';
                $this->notif->tambah_notif(
                    '3;5',
                    $notif,
                    $actorId,
                    $idKavling,
                    0,
                    NotificationEvent::PAJAK_PPN,
                    null,
                    'siteplan/view?id_kavling=' . $idKavling . '&tab=legal'
                );
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Transaksi pajak gagal disimpan!');
            }

            $this->db->transCommit();

            return [
                'success'  => true,
                'messages' => $isNew ? 'Data berhasil diinput' : 'Data berhasil diubah',
                'data'     => [
                    'id'         => $idPajak,
                    'id_kavling' => $idKavling,
                    'is_new'     => $isNew,
                ],
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            $this->cleanupWrittenFiles($writtenFiles);
            log_message('error', 'Gagal menyimpan pajak: ' . $e->getMessage());

            return [
                'success'  => false,
                'messages' => $e->getMessage(),
            ];
        }
    }

    public function insertPajak(array $fields, int $idKavling, int $actorId): int
    {
        $fields['add_by'] = $actorId;
        $fields['created_at'] = date('Y-m-d H:i:s');

        $idPajak = $this->repo->insert($fields);
        if (! $idPajak) {
            throw new \RuntimeException('Kesalahan saat mengisi data!');
        }

        if (! $this->repo->linkKavling($idKavling, (int) $idPajak)) {
            throw new \RuntimeException('Kesalahan saat menghubungkan data pajak ke kavling!');
        }

        return (int) $idPajak;
    }

    public function updatePajak(int $idPajak, array $fields, int $actorId, ?int $idKavling = null): bool
    {
        if ($idPajak <= 0 || ! $this->repo->find($idPajak)) {
            throw new \RuntimeException('Data pajak tidak ditemukan.');
        }

        $fields['edit_by'] = $actorId;
        $fields['updated_at'] = date('Y-m-d H:i:s');

        if (! $this->repo->update($idPajak, $fields)) {
            throw new \RuntimeException('Kesalahan saat merubah data!');
        }

        if ($idKavling !== null && $idKavling > 0) {
            if (! $this->repo->linkKavling($idKavling, $idPajak)) {
                throw new \RuntimeException('Kesalahan saat menautkan data pajak ke kavling!');
            }
        }

        return true;
    }

    protected function storePajakFile(
        UploadedFile $file,
        int $idKavling,
        int $kategori,
        ?string $defaultFilename,
        ?string $keterangan,
        int $actorId
    ): ?string {
        if ($file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (! $file->isValid() || $file->hasMoved()) {
            throw new \RuntimeException('Berkas unggahan tidak valid: ' . $file->getErrorString());
        }

        $size = (int) $file->getSize();
        if ($size <= 0) {
            return null;
        }

        if ($size > self::MAX_FILE_SIZE_BYTES) {
            throw new \RuntimeException('Ukuran berkas melebihi batas maksimum 10 MB.');
        }

        $clientExt = strtolower(trim((string) $file->getClientExtension()));
        $guessedExt = strtolower(trim((string) ($file->guessExtension() ?? '')));

        if ($clientExt === '' || ! in_array($clientExt, self::ALLOWED_FILE_EXTENSIONS, true)) {
            throw new \RuntimeException('Format berkas tidak didukung. Hanya PDF, JPG, JPEG, atau PNG yang diperbolehkan.');
        }

        if ($guessedExt !== '' && ! in_array($guessedExt, self::ALLOWED_FILE_EXTENSIONS, true)) {
            throw new \RuntimeException('Tipe konten berkas tidak valid. Hanya PDF, JPG, JPEG, atau PNG yang diperbolehkan.');
        }

        $name = $file->getRandomName();
        $lok = 'uploads/l/' . date('Ymd') . '/';

        $logicalPath = $this->fileAccessService->storeAs($file, $lok, $name);
        $physicalPath = $this->fileAccessService->privatePath($logicalPath);

        $this->repo->insertFileUpload([
            'id_kavling'       => $idKavling,
            'id_group'         => 10,
            'lokasi'           => $logicalPath,
            'file_name'        => $file->getClientName(),
            'kategori'         => $kategori,
            'default_filename' => $defaultFilename,
            'keterangan'       => $this->normalizeNullableString($keterangan),
            'upload_at'        => date('Y-m-d H:i:s'),
            'upload_by'        => $actorId,
        ]);

        return $physicalPath;
    }

    protected function mapFileUrls(array $rows, int $uid): array
    {
        if ($uid > 0) {
            return $this->fileAccessService->addSignedAccessUrlsToRows($rows, 'file_upload', 'id', 3600, $uid);
        }

        return $this->fileAccessService->addAccessUrlsToRows($rows, 'file_upload');
    }

    /**
     * Membersihkan input nominal menjadi float akurat untuk format ribuan ID (`1.500.000`,
     * `1.500.000,50`), format US (`1,500,000.50`), maupun float standar (`1500000.50`).
     */
    public function cleanNumeric(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (! is_string($value)) {
            return 0.0;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return 0.0;
        }

        $cleaned = preg_replace('/[^\d.,-]/', '', $trimmed);
        if ($cleaned === null || $cleaned === '' || $cleaned === '-') {
            return 0.0;
        }

        $hasComma = str_contains($cleaned, ',');
        $hasDot   = str_contains($cleaned, '.');

        if ($hasComma && $hasDot) {
            if (strrpos($cleaned, ',') > strrpos($cleaned, '.')) {
                // Format Indonesia: 1.500.000,50
                $cleaned = str_replace('.', '', $cleaned);
                $cleaned = str_replace(',', '.', $cleaned);
            } else {
                // Format US: 1,500,000.50
                $cleaned = str_replace(',', '', $cleaned);
            }
        } elseif ($hasDot) {
            $dotCount = substr_count($cleaned, '.');
            if ($dotCount > 1 || preg_match('/^-?\d{1,3}\.\d{3}$/', $cleaned) === 1) {
                // Format ribuan Indonesia tanpa desimal: 1.500.000 atau 1.500
                $cleaned = str_replace('.', '', $cleaned);
            }
            // Selain itu biarkan sebagai desimal titik (mis. 1500000.50, 12.5)
        } elseif ($hasComma) {
            $commaCount = substr_count($cleaned, ',');
            if ($commaCount > 1 || preg_match('/^-?\d{1,3},\d{3}$/', $cleaned) === 1) {
                // Format ribuan US tanpa desimal: 1,500,000 atau 1,500
                $cleaned = str_replace(',', '', $cleaned);
            } else {
                // Format desimal koma Indonesia: 1500000,50 atau 12,75
                $cleaned = str_replace(',', '.', $cleaned);
            }
        }

        return is_numeric($cleaned) ? (float) $cleaned : 0.0;
    }

    /**
     * Normalisasi input tanggal kosong atau '0000-00-00' menjadi null.
     *
     * @throws \InvalidArgumentException jika format tanggal tidak valid (bukan YYYY-MM-DD).
     */
    public function normalizeDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '' || $trimmed === '0000-00-00') {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d', $trimmed);
        if ($date === false || $date->format('Y-m-d') !== $trimmed) {
            throw new \InvalidArgumentException('Format tanggal tidak valid. Gunakan format YYYY-MM-DD.');
        }

        return $trimmed;
    }

    /**
     * Normalisasi foreign key / tarif integer positif menjadi int|null.
     */
    public function normalizeNullableInt(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $value = trim($value);
            if ($value === '') {
                return null;
            }
        }

        if (! is_numeric($value)) {
            return null;
        }

        $intVal = (int) $value;

        return $intVal > 0 ? $intVal : null;
    }

    public function normalizeNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function indexTarifById(array $rows): array
    {
        $indexed = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $indexed[$id] = $row;
            }
        }

        return $indexed;
    }

    /**
     * @param string[] $filePaths
     */
    private function cleanupWrittenFiles(array $filePaths): void
    {
        foreach ($filePaths as $path) {
            if ($path !== '' && is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCashoutStatusForPajakRow(int $idPajak, float $pph42Nilai, float $ppnNilai): array
    {
        $pph42Summary = null;
        $ppnSummary   = null;

        if ($idPajak > 0 && $this->db->tableExists('cashout_source') && $this->db->tableExists('cashout')) {
            $sourceRepo   = $this->getCashoutSourceRepository();
            $pph42Map     = $sourceRepo->getCoveredSummaryBySources(self::SOURCE_TYPE_PPH42, [$idPajak]);
            $ppnMap       = $sourceRepo->getCoveredSummaryBySources(self::SOURCE_TYPE_PPN, [$idPajak]);
            $pph42Summary = $pph42Map[$idPajak] ?? null;
            $ppnSummary   = $ppnMap[$idPajak] ?? null;
        }

        $format = static function (float $nominal, ?array $summary): array {
            $covered = round((float) ($summary['total_covered'] ?? 0), 2);
            $sisa    = max(0.0, round($nominal - $covered, 2));

            if ($nominal <= 0) {
                $status = 'tidak_ada';
            } elseif ($covered <= 0.004) {
                $status = 'belum_cashout';
            } elseif ($sisa > 0.004) {
                $status = 'sebagian';
            } else {
                $status = 'lunas_cashout';
            }

            $linked = array_map(static fn (array $lc): array => [
                'id_cashout'      => (int) ($lc['id_cashout'] ?? 0),
                'no_voucher'      => $lc['no_voucher'] ?? null,
                'tanggal_bayar'   => $lc['tanggal_bayar'] ?? null,
                'nominal_covered' => round((float) ($lc['nominal_covered'] ?? 0), 2),
            ], $summary['linked_cashouts'] ?? []);

            return [
                'nominal'         => round($nominal, 2),
                'covered'         => $covered,
                'sisa'            => $sisa,
                'status'          => $status,
                'linked_cashouts' => $linked,
            ];
        };

        return [
            'pph42' => $format($pph42Nilai, $pph42Summary),
            'ppn'   => $format($ppnNilai, $ppnSummary),
        ];
    }

    /**
     * @param int[] $allowedGroups
     */
    private function currentUserInGroups(array $allowedGroups): bool
    {
        if (! function_exists('in_groups') && function_exists('helper')) {
            try {
                helper('auth');
            } catch (\Throwable) {
                // ignore in unit test isolation
            }
        }

        $stringGroups = array_map('strval', $allowedGroups);
        if (function_exists('in_groups') && in_groups($stringGroups)) {
            return true;
        }

        $uid = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        if ($uid > 0) {
            try {
                $groupIds = (new MenuAccessService())->getUserGroupIds($uid);
                if (array_intersect($allowedGroups, $groupIds) !== []) {
                    return true;
                }
            } catch (\Throwable) {
                return false;
            }
        }

        return false;
    }

    private function getCashoutSourceRepository(): CashoutSourceRepository
    {
        return $this->sourceRepo ??= new CashoutSourceRepository($this->db);
    }

    private function getCoaRepository(): CoaRepository
    {
        return $this->coaRepo ??= new CoaRepository($this->db);
    }

    private function getCashOutService(): CashOutService
    {
        return $this->cashOutService ??= new CashOutService(
            null,
            null,
            $this->db,
            $this->notif,
            null,
            $this->getCashoutSourceRepository(),
            $this->getCoaRepository(),
            $this->financeLedgerService,
            null,
            $this->fileAccessService,
            $this->activeProyekService
        );
    }
}

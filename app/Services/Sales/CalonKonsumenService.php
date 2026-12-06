<?php

namespace App\Services\Sales;

use App\Exceptions\ServiceException;
use App\Repositories\Sales\CalonKonsumenRepository;
use App\Repositories\SalesExternal\SalesExternalRepository;
use App\Services\FileAccessService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\Database\BaseConnection;

class CalonKonsumenService
{
    public const ALLOWED_STATUS = ['follow_up', 'confirm', 'batal'];
    public const ALLOWED_SUMBER = ['internal', 'external'];
    public const ALLOWED_TARGET = ['nup', 'isi_data_konsumen'];

    public const STATUS_LABELS = [
        'follow_up' => 'Follow Up',
        'confirm'   => 'Confirm',
        'batal'     => 'Batal',
    ];

    public const SUMBER_LABELS = [
        'internal' => 'Sales Internal',
        'external' => 'Sales External',
    ];

    public const TARIK_STATUS_LABELS = [
        'belum'            => 'Belum Ditarik',
        'diajukan'         => 'Request Diajukan',
        'ditarik_nup'      => 'Sudah Ditarik (NUP)',
        'ditarik_konsumen' => 'Sudah Ditarik (Konsumen)',
    ];

    protected BaseConnection $db;
    protected CalonKonsumenRepository $repo;
    protected SalesExternalRepository $salesRepo;
    protected ActiveProyekService $activeProyekService;
    protected FileAccessService $fileAccessService;

    public function __construct(
        ?BaseConnection $db = null,
        ?CalonKonsumenRepository $repo = null,
        ?SalesExternalRepository $salesRepo = null,
        ?ActiveProyekService $activeProyekService = null,
        ?FileAccessService $fileAccessService = null
    ) {
        $this->db                  = $db ?? db_connect();
        $this->repo                = $repo ?? new CalonKonsumenRepository($this->db);
        $this->salesRepo           = $salesRepo ?? new SalesExternalRepository($this->db);
        $this->activeProyekService = $activeProyekService ?? new ActiveProyekService();
        $this->fileAccessService   = $fileAccessService ?? new FileAccessService($this->db);
    }

    public function resolveUserContext(int $userId): array
    {
        $groupIds        = $this->repo->getUserGroupIds($userId);
        $isAdmin         = in_array(1, $groupIds, true);
        $isMkdt          = in_array(4, $groupIds, true);
        $isSalesInternal = in_array(8, $groupIds, true);
        $isSalesExternal = in_array(12, $groupIds, true);

        $canManageAll    = $isAdmin || $isMkdt || $isSalesInternal;
        $canTarik        = $isAdmin || $isMkdt;
        $canRequestTarik = $isAdmin || $isSalesInternal || $isSalesExternal;
        $canAccessPage   = $canManageAll || $isSalesExternal;
        $defaultScope    = ($isSalesExternal && ! $canManageAll) ? 'mine' : 'all';

        $projects              = $this->repo->getAccessibleProjects($userId, $isAdmin);
        $accessibleProjectIds  = array_values(array_map(
            static fn (array $p): int => (int) $p['id_proyek'],
            $projects
        ));

        return [
            'user_id'                => $userId,
            'group_ids'              => $groupIds,
            'is_admin'               => $isAdmin,
            'is_mkdt'                => $isMkdt,
            'is_sales_internal'      => $isSalesInternal,
            'is_sales_external'      => $isSalesExternal,
            'can_manage_all'         => $canManageAll,
            'can_tarik'              => $canTarik,
            'can_request_tarik'      => $canRequestTarik,
            'can_access_page'        => $canAccessPage,
            'default_scope'          => $defaultScope,
            'projects'               => $projects,
            'accessible_project_ids' => $accessibleProjectIds,
        ];
    }

    public function getMeta(int $userId): array
    {
        $ctx            = $this->resolveUserContext($userId);
        $activeProyekId = $this->activeProyekService->getActiveId();
        if ($activeProyekId && ! $ctx['is_admin'] && ! in_array($activeProyekId, $ctx['accessible_project_ids'], true)) {
            $activeProyekId = null;
        }
        if ($activeProyekId === null && ! empty($ctx['projects'])) {
            $activeProyekId = (int) $ctx['projects'][0]['id_proyek'];
        }

        $projects = array_map(function (array $project): array {
            $idProyek = (int) ($project['id_proyek'] ?? 0);
            $logoPath = isset($project['logo']) ? (string) $project['logo'] : null;

            return [
                'id_proyek'          => $idProyek,
                'nama_proyek'        => (string) ($project['nama_proyek'] ?? ''),
                'logo_thumbnail_url' => $this->buildProyekLogoThumbnailUrl($idProyek, $logoPath),
            ];
        }, $ctx['projects']);

        return [
            'projects'          => $projects,
            'active_proyek_id'  => $activeProyekId,
            'is_sales_external' => $ctx['is_sales_external'],
            'is_sales_internal' => $ctx['is_sales_internal'],
            'is_mkdt'           => $ctx['is_mkdt'],
            'is_admin'          => $ctx['is_admin'],
            'default_scope'     => $ctx['default_scope'],
            'can_tarik'         => $ctx['can_tarik'],
            'can_request_tarik' => $ctx['can_request_tarik'],
            'can_manage_all'    => $ctx['can_manage_all'],
            'status_options'    => [
                ['value' => 'follow_up', 'label' => 'Follow Up'],
                ['value' => 'confirm', 'label' => 'Confirm'],
                ['value' => 'batal', 'label' => 'Batal'],
            ],
            'sumber_sales_options' => [
                ['value' => 'internal', 'label' => 'Sales Internal'],
                ['value' => 'external', 'label' => 'Sales External'],
            ],
            'target_tujuan_options' => [
                ['value' => 'nup', 'label' => 'NUP'],
                ['value' => 'isi_data_konsumen', 'label' => 'Isi Data Konsumen'],
            ],
            'permissions' => [
                'is_admin'          => $ctx['is_admin'],
                'is_mkdt'           => $ctx['is_mkdt'],
                'is_sales_internal' => $ctx['is_sales_internal'],
                'is_sales_external' => $ctx['is_sales_external'],
                'can_tarik'         => $ctx['can_tarik'],
                'can_request_tarik' => $ctx['can_request_tarik'],
                'can_manage_all'    => $ctx['can_manage_all'],
                'can_create'        => $ctx['can_access_page'],
            ],
        ];
    }

    /**
     * @throws ServiceException
     */
    public function getList(int $userId, array $params): array
    {
        $ctx = $this->resolveUserContext($userId);
        if (! $ctx['can_access_page']) {
            throw new ServiceException('Anda tidak memiliki hak akses ke modul Calon Konsumen.', 403);
        }

        $searchRaw = $params['search'] ?? '';
        $search    = is_array($searchRaw)
            ? trim((string) ($searchRaw['value'] ?? ''))
            : trim((string) $searchRaw);

        $scopeParam = strtolower(trim((string) ($params['scope'] ?? '')));
        $scope      = in_array($scopeParam, ['mine', 'all'], true) ? $scopeParam : $ctx['default_scope'];

        $hasPage    = isset($params['page']) && $params['page'] !== '' && $params['page'] !== null;
        $hasPerPage = isset($params['per_page']) && $params['per_page'] !== '' && $params['per_page'] !== null;
        $isRaw      = ! empty($params['raw_format']);
        $draw       = max(1, (int) ($params['draw'] ?? 1));

        if ($hasPage || $hasPerPage || $isRaw) {
            if ($hasPage || $hasPerPage || ! isset($params['start'])) {
                $page    = max(1, (int) ($params['page'] ?? 1));
                $perPage = max(1, min(100, (int) ($params['per_page'] ?? ($params['length'] ?? 25))));
                $start   = ($page - 1) * $perPage;
                $length  = $perPage;
            } else {
                $rawLength = (int) ($params['length'] ?? 25);
                $perPage   = $rawLength > 0 ? max(1, min(100, $rawLength)) : 25;
                $start     = max(0, (int) $params['start']);
                $length    = $perPage;
                $page      = (int) floor($start / $perPage) + 1;
            }
        } else {
            $start   = max(0, (int) ($params['start'] ?? 0));
            $length  = (int) ($params['length'] ?? 25);
            $perPage = $length > 0 ? max(1, min(100, $length)) : 25;
            $page    = $perPage > 0 ? ((int) floor($start / $perPage) + 1) : 1;
        }

        $rawProyek = ! empty($params['id_proyek']) ? (int) $params['id_proyek'] : null;
        if ($rawProyek !== null && ! $ctx['is_admin'] && ! in_array($rawProyek, $ctx['accessible_project_ids'], true)) {
            return [
                'draw'            => $draw,
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => [],
                'meta'            => [
                    'page'            => $page,
                    'per_page'        => $perPage,
                    'total'           => 0,
                    'last_page'       => 1,
                    'draw'            => $draw,
                    'recordsTotal'    => 0,
                    'recordsFiltered' => 0,
                ],
            ];
        }

        $result = $this->repo->getDatatableList([
            'draw'                   => $draw,
            'start'                  => $start,
            'length'                 => $length,
            'id_proyek'              => $rawProyek,
            'status'                 => trim((string) ($params['status'] ?? 'all')),
            'sumber_sales'           => trim((string) ($params['sumber_sales'] ?? 'all')),
            'tarik_status'           => trim((string) ($params['tarik_status'] ?? 'all')),
            'scope'                  => $scope,
            'search'                 => $search,
            'user_id'                => $userId,
            'is_admin'               => $ctx['is_admin'],
            'accessible_project_ids' => $ctx['accessible_project_ids'],
        ]);

        $items           = array_map(fn (array $row): array => $this->formatListRow($row, $ctx), $result['rows']);
        $recordsTotal    = (int) $result['recordsTotal'];
        $recordsFiltered = (int) $result['recordsFiltered'];
        $lastPage        = max(1, (int) ceil($recordsFiltered / $perPage));

        return [
            'draw'            => $result['draw'],
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $items,
            'meta'            => [
                'page'            => $page,
                'per_page'        => $perPage,
                'total'           => $recordsFiltered,
                'last_page'       => $lastPage,
                'draw'            => $result['draw'],
                'recordsTotal'    => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
            ],
        ];
    }

    /**
     * @throws ServiceException
     */
    public function getDetail(int $id, int $userId): array
    {
        if ($id <= 0) {
            throw new ServiceException('ID calon konsumen tidak valid.', 422);
        }

        $ctx = $this->resolveUserContext($userId);
        if (! $ctx['can_access_page']) {
            throw new ServiceException('Anda tidak memiliki hak akses ke modul Calon Konsumen.', 403);
        }

        $row = $this->repo->findDetailById($id);
        if (! $row) {
            throw new ServiceException('Data calon konsumen tidak ditemukan.', 404);
        }

        $this->assertCanViewRow($row, $ctx);

        $catatanLogs   = array_map([$this, 'formatCatatanRow'], $this->repo->getAllCatatan($id));
        $latestRequest = $this->formatRequestRow($this->repo->getLatestRequestByCalon($id));

        $formatted = $this->formatListRow($row, $ctx);
        $formatted['ditarik_by_name'] = (string) ($row['ditarik_by_name'] ?? '-');
        $formatted['catatan_logs']    = $catatanLogs;
        $formatted['latest_request']  = $latestRequest;
        $formatted['latest_catatan']  = $catatanLogs[0]['catatan'] ?? null;
        $formatted['latest_catatan_at'] = $catatanLogs[0]['created_at'] ?? null;

        return $formatted;
    }

    /**
     * @throws ServiceException
     */
    public function save(array $payload, int $userId): array
    {
        $ctx = $this->resolveUserContext($userId);
        if (! $ctx['can_access_page']) {
            throw new ServiceException('Anda tidak memiliki hak akses untuk menyimpan calon konsumen.', 403);
        }

        $id           = ! empty($payload['id']) ? (int) $payload['id'] : 0;
        $idProyek     = ! empty($payload['id_proyek']) ? (int) $payload['id_proyek'] : 0;
        $namaKonsumen = trim((string) ($payload['nama_konsumen'] ?? ''));
        $alamat       = trim((string) ($payload['alamat'] ?? ''));
        $kontak       = trim((string) ($payload['kontak'] ?? ''));
        $idKavling    = ! empty($payload['id_kavling']) ? (int) $payload['id_kavling'] : null;
        $idSales      = ! empty($payload['id_sales']) ? (int) $payload['id_sales'] : null;
        $namaSales    = trim((string) ($payload['nama_sales'] ?? ''));
        $ketSales     = trim((string) ($payload['keterangan_sales'] ?? ''));
        $status       = strtolower(trim((string) ($payload['status'] ?? 'follow_up')));
        $initialNote  = trim((string) ($payload['catatan'] ?? ''));

        $errors = [];
        if ($idProyek <= 0) {
            $errors['id_proyek'] = 'Proyek wajib dipilih.';
        }
        if ($namaKonsumen === '') {
            $errors['nama_konsumen'] = 'Nama calon konsumen wajib diisi.';
        }
        if ($status === '') {
            $status = 'follow_up';
        }
        if (! in_array($status, self::ALLOWED_STATUS, true)) {
            $errors['status'] = 'Status tidak valid (follow_up, confirm, batal).';
        }
        if ($errors !== []) {
            throw new ServiceException('Validasi data calon konsumen gagal.', 422, $errors);
        }

        if (! $ctx['is_admin'] && ! in_array($idProyek, $ctx['accessible_project_ids'], true)) {
            throw new ServiceException('Anda tidak memiliki akses ke proyek yang dipilih.', 403);
        }

        if ($idKavling !== null && $idKavling > 0) {
            $kav = $this->repo->findKavlingInProyek($idKavling, $idProyek);
            if (! $kav) {
                throw new ServiceException('Kavling yang dipilih tidak ditemukan pada proyek ini.', 422, [
                    'id_kavling' => 'Kavling tidak sesuai dengan proyek yang dipilih.',
                ]);
            }
        } else {
            $idKavling = null;
        }

        if ($idSales !== null && $idSales > 0) {
            $masterSales = $this->salesRepo->getSalesById($idSales);
            if (! $masterSales) {
                throw new ServiceException('Data sales yang dipilih tidak ditemukan.', 422, [
                    'id_sales' => 'Master sales tidak ditemukan.',
                ]);
            }
            if ($namaSales === '') {
                $namaSales = (string) ($masterSales->nama ?? '');
            }
        } else {
            $idSales = null;
        }

        $requestedSumber = strtolower(trim((string) ($payload['sumber_sales'] ?? '')));
        $now             = date('Y-m-d H:i:s');

        $this->db->transStart();

        try {
            $existing = null;
            if ($id > 0) {
                $existing = $this->repo->findRawById($id, true);
                if (! $existing) {
                    throw new ServiceException('Data calon konsumen tidak ditemukan.', 404);
                }

                $this->assertCanModifyRow($existing, $ctx);

                $isPulled = in_array((string) ($existing['tarik_status'] ?? 'belum'), ['ditarik_nup', 'ditarik_konsumen'], true);
                if ($isPulled && $status !== (string) $existing['status']) {
                    throw new ServiceException('Status calon konsumen yang sudah ditarik ke transaksi tidak dapat diubah.', 422);
                }

                $sumberSales = (string) ($existing['sumber_sales'] ?? 'internal');
                if ($ctx['can_manage_all'] && in_array($requestedSumber, self::ALLOWED_SUMBER, true)) {
                    $sumberSales = $requestedSumber;
                }

                $updateData = [
                    'id_proyek'        => $idProyek,
                    'nama_konsumen'    => $namaKonsumen,
                    'alamat'           => $alamat !== '' ? $alamat : null,
                    'kontak'           => $kontak !== '' ? $kontak : null,
                    'id_kavling'       => $idKavling,
                    'id_sales'         => $idSales,
                    'nama_sales'       => $namaSales !== '' ? $namaSales : null,
                    'keterangan_sales' => $ketSales !== '' ? $ketSales : null,
                    'sumber_sales'     => $sumberSales,
                    'status'           => $status,
                    'updated_by'       => $userId,
                ];

                $this->repo->updateCalonKonsumen($id, $updateData);
                $savedId = $id;
            } else {
                // Tentukan sumber_sales: jika group 12 dan bukan admin/mkdt/internal -> external; else internal (admin/mkdt/internal boleh override)
                if ($ctx['is_sales_external'] && ! $ctx['can_manage_all']) {
                    $sumberSales = 'external';
                } elseif (in_array($requestedSumber, self::ALLOWED_SUMBER, true)) {
                    $sumberSales = $requestedSumber;
                } else {
                    $sumberSales = 'internal';
                }

                $insertData = [
                    'id_proyek'        => $idProyek,
                    'nama_konsumen'    => $namaKonsumen,
                    'alamat'           => $alamat !== '' ? $alamat : null,
                    'kontak'           => $kontak !== '' ? $kontak : null,
                    'id_kavling'       => $idKavling,
                    'id_sales'         => $idSales,
                    'nama_sales'       => $namaSales !== '' ? $namaSales : null,
                    'keterangan_sales' => $ketSales !== '' ? $ketSales : null,
                    'sumber_sales'     => $sumberSales,
                    'status'           => $status,
                    'tarik_status'     => 'belum',
                    'created_by'       => $userId,
                    'updated_by'       => $userId,
                ];

                $savedId = $this->repo->insertCalonKonsumen($insertData);
                if ($savedId <= 0) {
                    throw new ServiceException('Gagal menyimpan data calon konsumen.', 500);
                }

                if ($initialNote !== '') {
                    $this->repo->insertCatatanLog([
                        'id_calon_konsumen' => $savedId,
                        'id_proyek'         => $idProyek,
                        'id_kavling'        => $idKavling,
                        'sumber_sales'      => $sumberSales,
                        'catatan'           => $initialNote,
                        'add_by'            => $userId,
                        'created_at'        => $now,
                    ]);
                }
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                throw new ServiceException('Transaksi database gagal saat menyimpan calon konsumen.', 500);
            }

            return $this->getDetail($savedId, $userId);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            if ($e instanceof ServiceException) {
                throw $e;
            }
            throw new ServiceException($e->getMessage(), 500, [], $e);
        }
    }

    /**
     * @throws ServiceException
     */
    public function updateStatus(int $id, string $status, int $userId): array
    {
        $ctx = $this->resolveUserContext($userId);
        if (! $ctx['can_access_page']) {
            throw new ServiceException('Anda tidak memiliki hak akses untuk mengubah status calon konsumen.', 403);
        }

        $status = strtolower(trim($status));
        if (! in_array($status, self::ALLOWED_STATUS, true)) {
            throw new ServiceException('Status tidak valid.', 422, [
                'status' => 'Pilih status: follow_up, confirm, atau batal.',
            ]);
        }

        $existing = $this->repo->findRawById($id, false);
        if (! $existing) {
            throw new ServiceException('Data calon konsumen tidak ditemukan.', 404);
        }

        $this->assertCanModifyRow($existing, $ctx);

        if (in_array((string) ($existing['tarik_status'] ?? 'belum'), ['ditarik_nup', 'ditarik_konsumen'], true) && $status !== (string) $existing['status']) {
            throw new ServiceException('Data yang sudah ditarik ke transaksi tidak dapat diubah statusnya.', 422);
        }

        $this->repo->updateCalonKonsumen($id, [
            'status'     => $status,
            'updated_by' => $userId,
        ]);

        return $this->getDetail($id, $userId);
    }

    /**
     * @throws ServiceException
     */
    public function getCatatan(int $id, int $userId, int $page = 1, int $perPage = 20): array
    {
        if ($id <= 0) {
            throw new ServiceException('ID calon konsumen tidak valid.', 422);
        }

        $ctx = $this->resolveUserContext($userId);
        if (! $ctx['can_access_page']) {
            throw new ServiceException('Anda tidak memiliki hak akses ke modul Calon Konsumen.', 403);
        }

        $existing = $this->repo->findRawById($id, false);
        if (! $existing) {
            throw new ServiceException('Data calon konsumen tidak ditemukan.', 404);
        }

        $this->assertCanViewRow($existing, $ctx);

        $res   = $this->repo->getCatatanPaginated($id, $page, $perPage);
        $items = array_map([$this, 'formatCatatanRow'], $res['items']);
        $total = (int) $res['total'];
        $limit = (int) $res['per_page'];

        return [
            'id_calon_konsumen' => $id,
            'items'             => $items,
            'meta'              => [
                'page'        => (int) $res['page'],
                'per_page'    => $limit,
                'total'       => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $limit) : 0,
            ],
        ];
    }

    /**
     * @throws ServiceException
     */
    public function appendCatatan(int $id, string $catatan, int $userId, ?int $idKavling = null): array
    {
        $ctx = $this->resolveUserContext($userId);
        if (! $ctx['can_access_page']) {
            throw new ServiceException('Anda tidak memiliki hak akses untuk menambahkan catatan.', 403);
        }

        $cleanCatatan = trim($catatan);
        if ($cleanCatatan === '') {
            throw new ServiceException('Catatan wajib diisi.', 422, [
                'catatan' => 'Catatan tidak boleh kosong.',
            ]);
        }

        $existing = $this->repo->findRawById($id, false);
        if (! $existing) {
            throw new ServiceException('Data calon konsumen tidak ditemukan.', 404);
        }

        $this->assertCanModifyRow($existing, $ctx);

        $idProyek          = (int) ($existing['id_proyek'] ?? 0);
        $effectiveKavling  = ($idKavling !== null && $idKavling > 0)
            ? $idKavling
            : (! empty($existing['id_kavling']) ? (int) $existing['id_kavling'] : null);

        if ($effectiveKavling !== null && $effectiveKavling > 0) {
            $kav = $this->repo->findKavlingInProyek($effectiveKavling, $idProyek);
            if (! $kav) {
                $effectiveKavling = ! empty($existing['id_kavling']) ? (int) $existing['id_kavling'] : null;
            }
        }

        $sumberSales = ($ctx['is_sales_external'] && ! $ctx['can_manage_all'])
            ? 'external'
            : (string) ($existing['sumber_sales'] ?? 'internal');

        $now   = date('Y-m-d H:i:s');
        $logId = $this->repo->insertCatatanLog([
            'id_calon_konsumen' => $id,
            'id_proyek'         => $idProyek,
            'id_kavling'        => $effectiveKavling,
            'sumber_sales'      => $sumberSales,
            'catatan'           => $cleanCatatan,
            'add_by'            => $userId,
            'created_at'        => $now,
        ]);

        if ($logId <= 0) {
            throw new ServiceException('Gagal menyimpan catatan calon konsumen.', 500);
        }

        $allNotes = $this->repo->getAllCatatan($id);
        $created  = null;
        foreach ($allNotes as $note) {
            if ((int) $note['id'] === $logId) {
                $created = $this->formatCatatanRow($note);
                break;
            }
        }

        return [
            'item'          => $created ?? [
                'id'                => $logId,
                'id_calon_konsumen' => $id,
                'id_proyek'         => $idProyek,
                'id_kavling'        => $effectiveKavling,
                'sumber_sales'      => $sumberSales,
                'catatan'           => $cleanCatatan,
                'add_by'            => $userId,
                'add_by_name'       => 'User',
                'created_at'        => $now,
            ],
            'catatan_count' => count($allNotes),
        ];
    }

    /**
     * @throws ServiceException
     */
    public function requestTarik(int $id, array $payload, int $userId): array
    {
        $ctx = $this->resolveUserContext($userId);
        if (! $ctx['can_request_tarik'] && ! $ctx['can_manage_all']) {
            throw new ServiceException('Anda tidak memiliki hak akses untuk mengajukan request tarik data.', 403);
        }

        $targetTujuan = strtolower(trim((string) ($payload['target_tujuan'] ?? 'isi_data_konsumen')));
        if (! in_array($targetTujuan, self::ALLOWED_TARGET, true)) {
            throw new ServiceException('Target tujuan tarik data tidak valid.', 422, [
                'target_tujuan' => 'Target tujuan harus nup atau isi_data_konsumen.',
            ]);
        }

        $idKavlingTujuan = ! empty($payload['id_kavling_tujuan']) ? (int) $payload['id_kavling_tujuan'] : null;
        $catatanRequest  = trim((string) ($payload['catatan_request'] ?? ''));

        $this->db->transStart();

        try {
            $existing = $this->repo->findRawById($id, true);
            if (! $existing) {
                throw new ServiceException('Data calon konsumen tidak ditemukan.', 404);
            }

            $this->assertCanModifyRow($existing, $ctx);

            if ((string) ($existing['status'] ?? '') !== 'confirm') {
                throw new ServiceException('Hanya calon konsumen berstatus Confirm yang dapat diajukan tarik data.', 422);
            }

            $tarikStatus = (string) ($existing['tarik_status'] ?? 'belum');
            if (in_array($tarikStatus, ['ditarik_nup', 'ditarik_konsumen'], true)) {
                throw new ServiceException('Calon konsumen ini sudah ditarik ke transaksi.', 422);
            }

            $pending = $this->repo->findPendingRequest($id);
            if ($pending) {
                throw new ServiceException('Sudah ada request tarik data yang sedang menunggu respon MKDT.', 422);
            }

            $idProyek = (int) ($existing['id_proyek'] ?? 0);
            if ($idKavlingTujuan !== null && $idKavlingTujuan > 0) {
                if (! $this->repo->findKavlingInProyek($idKavlingTujuan, $idProyek)) {
                    throw new ServiceException('Kavling tujuan tidak ditemukan pada proyek ini.', 422, [
                        'id_kavling_tujuan' => 'Kavling tujuan tidak valid.',
                    ]);
                }
            } else {
                $idKavlingTujuan = ! empty($existing['id_kavling']) ? (int) $existing['id_kavling'] : null;
            }

            $requestId = $this->repo->insertRequest([
                'id_calon_konsumen' => $id,
                'id_proyek'         => $idProyek,
                'target_tujuan'     => $targetTujuan,
                'id_kavling_tujuan' => $idKavlingTujuan,
                'catatan_request'   => $catatanRequest !== '' ? $catatanRequest : null,
                'status'            => 'pending',
                'requested_by'      => $userId,
            ]);

            if ($requestId <= 0) {
                throw new ServiceException('Gagal membuat request tarik data.', 500);
            }

            if ($tarikStatus === 'belum') {
                $this->repo->updateCalonKonsumen($id, [
                    'tarik_status' => 'diajukan',
                    'updated_by'   => $userId,
                ]);
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                throw new ServiceException('Transaksi database gagal saat mengajukan request tarik data.', 500);
            }

            return $this->getDetail($id, $userId);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            if ($e instanceof ServiceException) {
                throw $e;
            }
            throw new ServiceException($e->getMessage(), 500, [], $e);
        }
    }

    /**
     * @throws ServiceException
     */
    public function respondRequest(int $idRequest, array $payload, int $userId): array
    {
        $ctx = $this->resolveUserContext($userId);
        if (! $ctx['can_tarik']) {
            throw new ServiceException('Hanya Admin atau MKDT yang dapat merespon request tarik data.', 403);
        }

        $action       = strtolower(trim((string) ($payload['action'] ?? '')));
        $catatanRespon = trim((string) ($payload['catatan_respon'] ?? ''));

        if (! in_array($action, ['approve', 'reject'], true)) {
            throw new ServiceException('Aksi respon tidak valid.', 422, [
                'action' => 'Aksi harus approve atau reject.',
            ]);
        }

        $this->db->transStart();

        try {
            $req = $this->repo->findRequestById($idRequest, true);
            if (! $req) {
                throw new ServiceException('Request tarik data tidak ditemukan.', 404);
            }

            if ((string) ($req['status'] ?? '') !== 'pending') {
                throw new ServiceException('Request ini sudah direspon sebelumnya.', 422);
            }

            $idProyek = (int) ($req['id_proyek'] ?? 0);
            if (! $ctx['is_admin'] && $idProyek > 0 && ! in_array($idProyek, $ctx['accessible_project_ids'], true)) {
                throw new ServiceException('Anda tidak memiliki akses ke proyek request ini.', 403);
            }

            $idCalon = (int) ($req['id_calon_konsumen'] ?? 0);
            $calon   = $this->repo->findRawById($idCalon, true);
            if (! $calon) {
                throw new ServiceException('Data calon konsumen terkait tidak ditemukan.', 404);
            }

            $now       = date('Y-m-d H:i:s');
            $newStatus = $action === 'approve' ? 'approved' : 'rejected';

            $this->repo->updateRequest($idRequest, [
                'status'         => $newStatus,
                'responded_by'   => $userId,
                'responded_at'   => $now,
                'catatan_respon' => $catatanRespon !== '' ? $catatanRespon : null,
            ]);

            if ($action === 'reject' && (string) ($calon['tarik_status'] ?? '') === 'diajukan') {
                $this->repo->updateCalonKonsumen($idCalon, [
                    'tarik_status' => 'belum',
                    'updated_by'   => $userId,
                ]);
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                throw new ServiceException('Transaksi database gagal saat merespon request.', 500);
            }

            $detail       = $this->getDetail($idCalon, $userId);
            $targetTujuan = (string) ($req['target_tujuan'] ?? 'isi_data_konsumen');
            $kavTujuan    = ! empty($req['id_kavling_tujuan'])
                ? (int) $req['id_kavling_tujuan']
                : (! empty($calon['id_kavling']) ? (int) $calon['id_kavling'] : null);

            $tarikUrl = '/siteplan/view?id_proyek=' . $idProyek
                . '&tarik_calon_konsumen=' . $idCalon
                . '&target=' . urlencode($targetTujuan)
                . ($kavTujuan ? '&id_kavling=' . $kavTujuan : '');

            return [
                'id_request'        => $idRequest,
                'id_calon_konsumen' => $idCalon,
                'status'            => $newStatus,
                'target_tujuan'     => $targetTujuan,
                'tarik_url'         => $action === 'approve' ? $tarikUrl : null,
                'calon_konsumen'    => $detail,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            if ($e instanceof ServiceException) {
                throw $e;
            }
            throw new ServiceException($e->getMessage(), 500, [], $e);
        }
    }

    /**
     * @throws ServiceException
     */
    public function getKavlingOptions(int $idProyek, ?string $search, int $userId): array
    {
        $ctx = $this->resolveUserContext($userId);
        if (! $ctx['can_access_page']) {
            throw new ServiceException('Anda tidak memiliki hak akses ke modul Calon Konsumen.', 403);
        }

        if ($idProyek <= 0) {
            return [];
        }

        if (! $ctx['is_admin'] && ! in_array($idProyek, $ctx['accessible_project_ids'], true)) {
            throw new ServiceException('Anda tidak memiliki akses ke proyek yang dipilih.', 403);
        }

        return $this->repo->getKavlingOptions($idProyek, $search);
    }

    /**
     * Menandai calon konsumen sudah ditarik ke NUP atau Isi Data Konsumen.
     * Dipanggil di dalam transaksi DB milik NupService::saveNup() atau TransaksiService::saveTransaksi()
     * sehingga TIDAK membuka transaksi baru.
     */
    public function markPulled(int $idCalonKonsumen, string $targetMode, int $idMkdt, int $actorId): void
    {
        if ($idCalonKonsumen <= 0 || $idMkdt <= 0 || ! $this->repo->hasTables()) {
            return;
        }

        $row = $this->repo->findRawById($idCalonKonsumen, true);
        if (! $row) {
            return;
        }

        $now         = date('Y-m-d H:i:s');
        $tarikStatus = $targetMode === 'nup' ? 'ditarik_nup' : 'ditarik_konsumen';

        $this->repo->updateCalonKonsumen($idCalonKonsumen, [
            'tarik_status'    => $tarikStatus,
            'id_mkdt_terkait' => $idMkdt,
            'ditarik_at'      => $now,
            'ditarik_by'      => $actorId > 0 ? $actorId : null,
            'updated_by'      => $actorId > 0 ? $actorId : null,
        ]);

        $label = $targetMode === 'nup' ? 'NUP' : 'Isi Data Konsumen';
        $this->repo->approvePendingRequestsByCalon(
            $idCalonKonsumen,
            $actorId,
            $now,
            "Disetujui otomatis saat data ditarik ke {$label}"
        );
    }

    /**
     * Mengambil riwayat catatan sales (calon konsumen) terkait kavling & MKDT untuk Modal Detail Kavling.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSalesNotesByKavlingAndMkdt(int $idKavling, ?int $idMkdt = null): array
    {
        $rows = $this->repo->getSalesNotesByKavlingAndMkdt($idKavling, $idMkdt);

        return array_map(static function (array $row): array {
            $sumber = (string) ($row['sumber_sales'] ?? 'internal');
            $status = (string) ($row['status'] ?? 'follow_up');

            return [
                'id'                => (int) ($row['id'] ?? 0),
                'id_calon_konsumen' => (int) ($row['id_calon_konsumen'] ?? 0),
                'nama_konsumen'     => (string) ($row['nama_konsumen'] ?? ''),
                'status'            => $status,
                'status_label'      => self::STATUS_LABELS[$status] ?? ucfirst($status),
                'sumber_sales'      => $sumber,
                'sumber_label'      => self::SUMBER_LABELS[$sumber] ?? ucfirst($sumber),
                'nama_sales'        => (string) ($row['nama_sales'] ?? '-'),
                'keterangan_sales'  => (string) ($row['keterangan_sales'] ?? ''),
                'catatan'           => (string) ($row['catatan'] ?? ''),
                'add_by_name'       => (string) ($row['add_by_name'] ?? 'User'),
                'created_at'        => (string) ($row['created_at'] ?? ''),
            ];
        }, $rows);
    }

    /**
     * @throws ServiceException
     */
    private function assertCanViewRow(array $row, array $ctx): void
    {
        if (! empty($ctx['is_admin'])) {
            return;
        }

        $idProyek = (int) ($row['id_proyek'] ?? 0);
        if (in_array($idProyek, $ctx['accessible_project_ids'] ?? [], true)) {
            return;
        }

        if ((int) ($row['created_by'] ?? 0) === (int) ($ctx['user_id'] ?? 0)) {
            return;
        }

        throw new ServiceException('Anda tidak memiliki akses ke data calon konsumen proyek ini.', 403);
    }

    /**
     * @throws ServiceException
     */
    private function assertCanModifyRow(array $row, array $ctx): void
    {
        $this->assertCanViewRow($row, $ctx);

        if (! empty($ctx['can_manage_all'])) {
            return;
        }

        if (! empty($ctx['is_sales_external']) && (int) ($row['created_by'] ?? 0) !== (int) ($ctx['user_id'] ?? 0)) {
            throw new ServiceException('Sales External hanya dapat mengubah atau mengajukan data calon konsumen yang diinput sendiri.', 403);
        }
    }

    private function buildProyekLogoThumbnailUrl(int $idProyek, ?string $logoPath): ?string
    {
        if ($idProyek <= 0 || trim((string) $logoPath) === '') {
            return null;
        }

        return $this->fileAccessService->thumbnailUrl('proyek_logo', $idProyek)
            . '?w=64&h=64&v=' . substr(sha1((string) $logoPath), 0, 12);
    }

    private function formatListRow(array $row, array $ctx): array
    {
        $id           = (int) ($row['id'] ?? 0);
        $idProyek     = (int) ($row['id_proyek'] ?? 0);
        $userId       = (int) ($ctx['user_id'] ?? 0);
        $isOwner      = (int) ($row['created_by'] ?? 0) === $userId;
        $canModify    = ! empty($ctx['can_manage_all']) || (! empty($ctx['is_sales_external']) && $isOwner);
        $status       = (string) ($row['status'] ?? 'follow_up');
        $sumber       = (string) ($row['sumber_sales'] ?? 'internal');
        $tarikStatus  = (string) ($row['tarik_status'] ?? 'belum');
        $isPulled     = in_array($tarikStatus, ['ditarik_nup', 'ditarik_konsumen'], true);

        $namaJalan = trim((string) ($row['nama_jalan'] ?? ''));
        $noKavling = trim((string) ($row['no_kavling'] ?? ''));
        $namaKavling = (! empty($row['id_kavling']) && ($namaJalan !== '' || $noKavling !== ''))
            ? trim(($namaJalan !== '' ? $namaJalan : 'Kavling') . ' - ' . ($noKavling !== '' ? $noKavling : '-'))
            : null;

        $latestRequest = null;
        if (! empty($row['latest_request_id'])) {
            $tujuanJalan   = trim((string) ($row['latest_request_nama_jalan'] ?? ''));
            $tujuanKavling = trim((string) ($row['latest_request_no_kavling'] ?? ''));
            $namaKavlingTujuan = (! empty($row['latest_request_kavling_tujuan']) && ($tujuanJalan !== '' || $tujuanKavling !== ''))
                ? trim(($tujuanJalan !== '' ? $tujuanJalan : 'Kavling') . ' - ' . ($tujuanKavling !== '' ? $tujuanKavling : '-'))
                : null;
            $namaClusterTujuan = ! empty($row['latest_request_nama_cluster'])
                ? (string) $row['latest_request_nama_cluster']
                : null;

            $latestRequest = [
                'id'                  => (int) $row['latest_request_id'],
                'status'              => (string) ($row['latest_request_status'] ?? 'pending'),
                'target_tujuan'       => (string) ($row['latest_request_target'] ?? 'isi_data_konsumen'),
                'id_kavling_tujuan'   => ! empty($row['latest_request_kavling_tujuan']) ? (int) $row['latest_request_kavling_tujuan'] : null,
                'tujuan_nama_jalan'   => (! empty($row['latest_request_kavling_tujuan']) && $tujuanJalan !== '') ? $tujuanJalan : null,
                'tujuan_no_kavling'   => (! empty($row['latest_request_kavling_tujuan']) && $tujuanKavling !== '') ? $tujuanKavling : null,
                'nama_kavling_tujuan' => $namaKavlingTujuan,
                'nama_cluster_tujuan' => $namaClusterTujuan,
                'catatan_request'     => $row['latest_request_catatan'] ?? null,
                'catatan_respon'      => $row['latest_request_respon'] ?? null,
                'created_at'          => $row['latest_request_created_at'] ?? null,
                'responded_at'        => $row['latest_request_responded_at'] ?? null,
            ];
        }

        $hasPendingRequest = $latestRequest !== null && $latestRequest['status'] === 'pending';

        return [
            'id'                 => $id,
            'id_proyek'          => $idProyek,
            'nama_proyek'        => (string) ($row['nama_proyek'] ?? '-'),
            'proyek_logo_url'    => $this->buildProyekLogoThumbnailUrl($idProyek, $row['proyek_logo'] ?? null),
            'nama_konsumen'      => (string) ($row['nama_konsumen'] ?? ''),
            'alamat'             => $row['alamat'] ?? null,
            'kontak'             => $row['kontak'] ?? null,
            'id_kavling'         => ! empty($row['id_kavling']) ? (int) $row['id_kavling'] : null,
            'nama_jalan'         => (! empty($row['id_kavling']) && $namaJalan !== '') ? $namaJalan : null,
            'no_kavling'         => (! empty($row['id_kavling']) && $noKavling !== '') ? $noKavling : null,
            'nama_kavling'       => $namaKavling,
            'nama_cluster'       => ! empty($row['nama_cluster']) ? (string) $row['nama_cluster'] : null,
            'id_sales'           => ! empty($row['id_sales']) ? (int) $row['id_sales'] : null,
            'nama_sales'         => $row['master_sales_nama'] ?? ($row['nama_sales'] ?? null),
            'nama_sales_display' => (string) ($row['nama_sales_display'] ?? '-'),
            'keterangan_sales'   => $row['keterangan_sales'] ?? null,
            'sumber_sales'       => $sumber,
            'sumber_sales_label' => self::SUMBER_LABELS[$sumber] ?? ucfirst($sumber),
            'status'             => $status,
            'status_label'       => self::STATUS_LABELS[$status] ?? ucfirst($status),
            'tarik_status'       => $tarikStatus,
            'tarik_status_label' => self::TARIK_STATUS_LABELS[$tarikStatus] ?? ucfirst($tarikStatus),
            'id_mkdt_terkait'    => ! empty($row['id_mkdt_terkait']) ? (int) $row['id_mkdt_terkait'] : null,
            'mkdt_no_nup'        => $row['mkdt_no_nup'] ?? null,
            'mkdt_status'        => $row['mkdt_status'] ?? null,
            'ditarik_at'         => $row['ditarik_at'] ?? null,
            'ditarik_by'         => ! empty($row['ditarik_by']) ? (int) $row['ditarik_by'] : null,
            'created_by'         => ! empty($row['created_by']) ? (int) $row['created_by'] : null,
            'created_by_name'    => (string) ($row['created_by_name'] ?? '-'),
            'created_at'         => $row['created_at'] ?? null,
            'updated_at'         => $row['updated_at'] ?? null,
            'latest_catatan'     => $row['latest_catatan'] ?? null,
            'latest_catatan_at'  => $row['latest_catatan_at'] ?? null,
            'catatan_count'      => (int) ($row['catatan_count'] ?? 0),
            'latest_request'     => $latestRequest,
            'permissions'        => [
                'can_edit'            => $canModify,
                'can_change_status'   => $canModify && ! $isPulled,
                'can_add_catatan'     => $canModify,
                'can_request_tarik'   => $canModify && (! empty($ctx['can_request_tarik']) || ! empty($ctx['can_manage_all'])) && $status === 'confirm' && ! $isPulled && ! $hasPendingRequest,
                'can_tarik'           => ! empty($ctx['can_tarik']) && $status === 'confirm' && ! $isPulled,
                'can_respond_request' => ! empty($ctx['can_tarik']) && $hasPendingRequest,
            ],
        ];
    }

    private function formatCatatanRow(array $row): array
    {
        $jalan = trim((string) ($row['nama_jalan'] ?? ''));
        $no    = trim((string) ($row['no_kavling'] ?? ''));

        return [
            'id'                => (int) ($row['id'] ?? 0),
            'id_calon_konsumen' => (int) ($row['id_calon_konsumen'] ?? 0),
            'id_proyek'         => (int) ($row['id_proyek'] ?? 0),
            'id_kavling'        => ! empty($row['id_kavling']) ? (int) $row['id_kavling'] : null,
            'nama_jalan'        => (! empty($row['id_kavling']) && $jalan !== '') ? $jalan : null,
            'no_kavling'        => (! empty($row['id_kavling']) && $no !== '') ? $no : null,
            'nama_kavling'      => (! empty($row['id_kavling']) && ($jalan !== '' || $no !== '')) ? trim($jalan . ' - ' . $no) : null,
            'sumber_sales'      => (string) ($row['sumber_sales'] ?? 'internal'),
            'catatan'           => (string) ($row['catatan'] ?? ''),
            'add_by'            => (int) ($row['add_by'] ?? 0),
            'add_by_name'       => (string) ($row['add_by_name'] ?? 'User'),
            'created_at'        => (string) ($row['created_at'] ?? ''),
        ];
    }

    private function formatRequestRow(?array $row): ?array
    {
        if (! $row) {
            return null;
        }

        $jalan = trim((string) ($row['kavling_tujuan_jalan'] ?? ''));
        $no    = trim((string) ($row['kavling_tujuan_no'] ?? ''));

        return [
            'id'                   => (int) ($row['id'] ?? 0),
            'id_calon_konsumen'    => (int) ($row['id_calon_konsumen'] ?? 0),
            'id_proyek'            => (int) ($row['id_proyek'] ?? 0),
            'target_tujuan'        => (string) ($row['target_tujuan'] ?? 'isi_data_konsumen'),
            'id_kavling_tujuan'    => ! empty($row['id_kavling_tujuan']) ? (int) $row['id_kavling_tujuan'] : null,
            'tujuan_nama_jalan'    => (! empty($row['id_kavling_tujuan']) && $jalan !== '') ? $jalan : null,
            'tujuan_no_kavling'    => (! empty($row['id_kavling_tujuan']) && $no !== '') ? $no : null,
            'nama_kavling_tujuan'  => (! empty($row['id_kavling_tujuan']) && ($jalan !== '' || $no !== '')) ? trim($jalan . ' - ' . $no) : null,
            'catatan_request'      => $row['catatan_request'] ?? null,
            'status'               => (string) ($row['status'] ?? 'pending'),
            'requested_by'         => (int) ($row['requested_by'] ?? 0),
            'requested_by_name'    => (string) ($row['requested_by_name'] ?? '-'),
            'responded_by'         => ! empty($row['responded_by']) ? (int) $row['responded_by'] : null,
            'responded_by_name'    => (string) ($row['responded_by_name'] ?? '-'),
            'responded_at'         => $row['responded_at'] ?? null,
            'catatan_respon'       => $row['catatan_respon'] ?? null,
            'created_at'           => $row['created_at'] ?? null,
        ];
    }
}

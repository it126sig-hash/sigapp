<?php

namespace App\Services\Mkdt;

use App\Repositories\Mkdt\PosisiKonsumenRepository;
use App\Services\FileAccessService;
use App\Services\PrintService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\SiteplanMenuService;
use Hermawan\DataTables\DataTable;

class PosisiKonsumenService
{
    protected $db;
    protected $posisiKonsumenRepo;
    protected FileAccessService $fileAccessService;
    protected SiteplanMenuService $siteplanMenuService;
    protected MkdtFinancialBreakdownService $financialBreakdownService;
    protected ?ActiveProyekService $activeProyekService;
    protected ?PrintService $printService;
    protected ?array $actionMenuItems = null;
    protected int $actionMenuRoleId = 0;

    public function __construct(
        ?PosisiKonsumenRepository $posisiKonsumenRepo = null,
        ?ActiveProyekService $activeProyekService = null,
        ?PrintService $printService = null
    ) {
        $this->db = \Config\Database::connect();
        $this->posisiKonsumenRepo = $posisiKonsumenRepo ?? new PosisiKonsumenRepository();
        $this->fileAccessService = new FileAccessService();
        $this->siteplanMenuService = new SiteplanMenuService();
        $this->financialBreakdownService = new MkdtFinancialBreakdownService();
        $this->activeProyekService = $activeProyekService;
        $this->printService = $printService;
    }

    protected function getActiveProyekService(): ActiveProyekService
    {
        if ($this->activeProyekService === null) {
            $this->activeProyekService = new ActiveProyekService();
        }

        return $this->activeProyekService;
    }

    protected function getPrintService(): PrintService
    {
        if ($this->printService === null) {
            $this->printService = new PrintService();
        }

        return $this->printService;
    }

    /**
     * Susun data halaman Web index() dan metadata /api/mkdt/posisi-konsumen/meta.
     *
     * @param array<int|string, mixed> $userGroups
     * @return array<string, mixed>
     */
    public function getIndexData(?string $status, int $userId, array $userGroups, ?int $idProyek = null): array
    {
        $normalizedStatus = ($status !== null && trim($status) !== '') ? trim($status) : null;

        $viewContent = 'kavling/list-kavling';
        if ($normalizedStatus === 'akad') {
            $viewContent = 'kavling/list-kavling-akad';
        } elseif ($normalizedStatus === 'batal') {
            $viewContent = 'kavling/list-kavling-batal';
        }

        $roleId = $this->resolveRoleIdFromGroups($userGroups);
        if ($roleId <= 0) {
            $roleId = $this->resolveCurrentRoleId();
        }
        $isAdmin = $this->hasAnyGroup($userGroups, ['1']) || $roleId === 1;

        $proyek = null;
        if ($idProyek !== null && $idProyek > 0) {
            if ($isAdmin || $userId <= 0 || $this->getActiveProyekService()->userCanAccess($idProyek, $userId)) {
                $proyek = $this->posisiKonsumenRepo->getProyekById($idProyek);
            }
        }
        if (!$proyek) {
            $proyek = $this->getActiveProyekService()->resolveAndGet();
        }
        if (!$proyek) {
            $proyek = $this->posisiKonsumenRepo->getFirstProyek();
        }

        $activeProyekId = $proyek ? (int) ($proyek->id_proyek ?? 0) : null;
        $clusters       = $activeProyekId ? $this->posisiKonsumenRepo->getClustersByProyek($activeProyekId) : [];
        $jalans         = $activeProyekId ? $this->posisiKonsumenRepo->getJalansByProyek($activeProyekId) : [];
        $actionItems    = $this->siteplanMenuService->getActionItemsForList($roleId);

        $pph   = $this->posisiKonsumenRepo->getPphList();
        $ppn   = $this->posisiKonsumenRepo->getPpnList();
        $liKeu = $this->posisiKonsumenRepo->getLiKeu();
        $conf  = $this->posisiKonsumenRepo->getConfigShapeMap();

        $isProjectGroup = $this->hasAnyGroup($userGroups, ['1', '7', '8']);
        $isLegalGroup   = $this->hasAnyGroup($userGroups, ['5']);

        $viewData = [
            'pph'        => $pph,
            'ppn'        => $ppn,
            'controller' => 'PosisiKonsumen',
            'title'      => 'Posisi Konsumen ' . ($normalizedStatus ?? ''),
            'proyek'     => $proyek,
            'li_keu'     => json_encode($liKeu),
            'conf'       => json_encode($conf),
        ];

        $hasAkses = [
            'proyek' => false,
            'legal'  => false,
        ];

        if ($proyek && $isProjectGroup) {
            $hasAkses['proyek'] = $this->userHasProjectAccess($proyek, $userId);
            $tanggalPembangunanAkses = $this->posisiKonsumenRepo->getHakAksesByUser($userId);
            $hasUpdateAccess = array_values(array_filter($tanggalPembangunanAkses, static function ($item) {
                return ($item->nama_akses ?? '') === 'update_tanggal_pembangunan';
            }));
            $hasAkses['update_tanggal_pembangunan'] = count($hasUpdateAccess) > 0;
        } elseif ($proyek && $isLegalGroup) {
            $hasAkses['legal'] = $this->userHasProjectAccess($proyek, $userId);
        }

        $viewData['has_akses'] = $hasAkses;

        $permissions = [
            'role_id'            => $roleId,
            'is_admin'           => $isAdmin,
            'can_tambah'         => count($actionItems) > 0 || $isAdmin,
            'can_nup'            => $this->hasAnyGroup($userGroups, ['1', '3', '4', '8']),
            'can_export'         => true,
            'can_pindah_kavling' => $this->hasAnyGroup($userGroups, ['1', '4']),
            'can_tarik_nup'      => $this->hasAnyGroup($userGroups, ['1', '4']),
        ];

        return [
            'content' => $viewContent,
            'data'    => $viewData,
            'meta'    => [
                'proyek'              => $proyek,
                'active_proyek_id'    => $activeProyekId,
                'clusters'            => $clusters,
                'jalans'              => $jalans,
                'action_items'        => $actionItems,
                'permissions'         => $permissions,
                'pph'                 => $pph,
                'ppn'                 => $ppn,
                'li_keu'              => $liKeu,
                'conf'                => $conf,
                'has_akses'           => $hasAkses,
                'status_options'      => [
                    ['value' => 'aktif', 'label' => 'Aktif / Booking'],
                    ['value' => 'akad', 'label' => 'Akad'],
                    ['value' => 'batal', 'label' => 'Batal'],
                ],
                'status_kavling_options' => [
                    ['value' => 'semua', 'label' => 'Semua Status'],
                    ['value' => 'aktif', 'label' => 'Kavling Aktif'],
                    ['value' => 'indent', 'label' => 'Akad Indent'],
                    ['value' => 'akad', 'label' => 'Akad AJB'],
                    ['value' => 'ajb_indent', 'label' => 'Akad AJB & Indent'],
                ],
                'bulan_field_options' => [
                    ['value' => 'booking', 'label' => 'Tanggal Booking'],
                    ['value' => 'indent', 'label' => 'Tanggal Akad Indent'],
                    ['value' => 'akad', 'label' => 'Tanggal Akad'],
                ],
                'jenis_batal_options' => [
                    ['value' => '', 'label' => 'Semua Status'],
                    ['value' => 'NUP', 'label' => 'NUP'],
                    ['value' => 'Kavling', 'label' => 'Kavling'],
                ],
                'status_refund_options' => [
                    ['value' => '', 'label' => 'Semua'],
                    ['value' => '1', 'label' => 'Perlu Refund'],
                    ['value' => '0', 'label' => 'Tidak Perlu Refund'],
                ],
            ],
        ];
    }

    public function userHasProjectAccess(?object $proyek, int $userId): bool
    {
        if (!$proyek || !isset($proyek->id_users) || $proyek->id_users === null || $proyek->id_users === '') {
            return false;
        }

        $allowedUserIds = array_filter(array_map('trim', explode(',', (string) $proyek->id_users)));

        return in_array((string) $userId, $allowedUserIds, true);
    }

    /**
     * @param array<int|string, mixed> $userGroups
     * @param array<int, string>       $targets
     */
    private function hasAnyGroup(array $userGroups, array $targets): bool
    {
        $isList = array_is_list($userGroups);

        foreach ($userGroups as $key => $value) {
            if (in_array((string) $value, $targets, true)) {
                return true;
            }
            if (!$isList && is_int($key) && in_array((string) $key, $targets, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int|string, mixed> $userGroups
     */
    private function resolveRoleIdFromGroups(array $userGroups): int
    {
        $isList = array_is_list($userGroups);

        foreach ($userGroups as $key => $value) {
            if (is_numeric($value) && (int) $value > 0) {
                return (int) $value;
            }
            if (!$isList && is_int($key) && $key > 0) {
                return $key;
            }
        }

        return 0;
    }

    private function resolveCurrentRoleId(): int
    {
        if (!function_exists('user') || !user()) {
            return 0;
        }

        foreach (user()->getRoles() as $roleId => $roleName) {
            return (int) $roleId;
        }

        return 0;
    }

    private function getActionMenuItems(): array
    {
        if ($this->actionMenuItems === null) {
            $this->actionMenuRoleId = $this->resolveCurrentRoleId();
            $this->actionMenuItems = $this->siteplanMenuService->getActionItemsForList($this->actionMenuRoleId);
        }

        return $this->actionMenuItems;
    }

    private function normalizeNullableId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $id = (int) $value;

        return $id > 0 ? $id : null;
    }

    private function normalizeTipeManual(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function resolveRowStatusKavling(object $row, bool $isBatal = false): string
    {
        if (
            $isBatal
            || strtolower(trim((string) ($row->status_mkdt ?? ''))) === 'batal'
            || (int) ($row->is_batal ?? 0) === 1
        ) {
            return 'batal';
        }
        if ((int) ($row->akad ?? 0) === 1) {
            return 'akad';
        }
        if ((int) ($row->akad_indent ?? 0) === 1) {
            return 'indent';
        }

        return 'aktif';
    }

    private function buildPoskonRowPayload(object $row): array
    {
        return [
            'id_kavling'    => $this->normalizeNullableId($row->id_kavling ?? null),
            'id_mkdt'       => $this->normalizeNullableId($row->id_mkdt ?? null),
            'id_keuangan'   => $this->normalizeNullableId($row->id_keuangan ?? null),
            'id_legal'      => $this->normalizeNullableId($row->id_legal ?? null),
            'id_produksi'   => $this->normalizeNullableId($row->id_produksi ?? null),
            'id_hargajual'  => $this->normalizeNullableId($row->id_hargajual ?? null),
            'status_mkdt'   => (string) ($row->status_mkdt ?? ''),
            'nama_cluster'  => (string) ($row->nama_cluster ?? ''),
            'nama_jalan'    => $row->nama_jalan ?? '',
            'no_kavling'    => $row->no_kavling ?? '',
            'no_tipe_rumah' => $row->no_tipe_rumah ?? '',
            'tipe_rumah'    => $row->tipe_rumah ?? '',
            'tipe_manual'   => $this->normalizeTipeManual($row->tipe_manual ?? null),
            'harga_akhir'   => $row->harga_akhir ?? null,
            'kode_referal'  => $row->kode_referal ?? '',
            'id_proyek'     => $this->normalizeNullableId($row->id_proyek ?? null),
            'nama_proyek'   => $row->nama_proyek ?? '',
            'uadd_by'       => $row->uadd_by ?? '',
        ];
    }

    private function renderPoskonActionHtml(object $row): string
    {
        $idKavling = (int) ($row->id_kavling ?? 0);
        if ($idKavling <= 0) {
            return '';
        }

        $rowEncoded = rawurlencode(json_encode($this->buildPoskonRowPayload($row), JSON_UNESCAPED_UNICODE));
        $menuItems = $this->getActionMenuItems();
        $menuHtml = '';
        $lastGroup = null;

        foreach ($menuItems as $item) {
            if ($this->actionMenuRoleId === 1 && !empty($item['group_label']) && $item['group_label'] !== $lastGroup) {
                $lastGroup = $item['group_label'];
                $menuHtml .= '<div class="dropdown-header">' . esc($lastGroup) . '</div>';
            }

            $icon = !empty($item['icon'])
                ? '<i class="' . esc($item['icon']) . '"></i> '
                : '';
            $onclick = rawurlencode((string) ($item['onclick'] ?? ''));
            $menuHtml .= '<button type="button" class="dropdown-item poskon-menu-action" data-onclick="' . esc($onclick) . '" data-row="' . esc($rowEncoded) . '" data-group="' . esc((string) ($item['id_group'] ?? '')) . '">'
                . $icon . esc($item['label'] ?? '')
                . '</button>';
        }

        $dropdown = $menuHtml !== ''
            ? '<div class="btn-group ml-50">'
                . '<button type="button" class="btn btn-outline-primary btn-sm dropdown-toggle poskon-action-menu-btn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Menu Aksi" aria-label="Menu Aksi"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></button>'
                . '<div class="dropdown-menu dropdown-menu-right">' . $menuHtml . '</div>'
                . '</div>'
            : '';

        return '<div class="btn-group poskon-action-cell" style="white-space:nowrap">'
            . '<button type="button" class="btn btn-info btn-sm poskon-detail-btn" data-row="' . esc($rowEncoded) . '" title="Lihat Detail">'
            . '<i class="fa fa-eye"></i></button>'
            . $dropdown
            . '</div>';
    }

    private function renderReferralQrHtml(object $row): string
    {
        $kodeReferal = trim((string) ($row->kode_referal ?? ''));
        if ($kodeReferal === '') {
            return '-';
        }

        return '<a href="javascript:void(0)" class="text-primary font-weight-bold js-referral-qr"'
            . ' data-kode-referal="' . esc($kodeReferal) . '"'
            . ' data-id-mkdt="' . esc((string) ($row->id_mkdt ?? '')) . '"'
            . ' data-id-proyek="' . esc((string) ($row->id_proyek ?? '')) . '"'
            . ' title="Generate QR Referal">'
            . '<i class="fas fa-qrcode mr-50"></i>' . esc($kodeReferal)
            . '</a>';
    }

    private function renderPercentageLabel(string $label, ?int $percentage, bool $colorize = false): string
    {
        $escapedLabel = esc($label);
        if (!$colorize || $percentage === null) {
            return $escapedLabel;
        }
        if ($percentage === 100) {
            return '<span class="text-success font-weight-bold">' . $escapedLabel . '</span>';
        }
        if ($percentage > 0 && $percentage < 100) {
            return '<span class="text-warning poskon-progress-partial font-weight-bold">' . $escapedLabel . '</span>';
        }

        return $escapedLabel;
    }

    private function renderProgressArray(array $progress, bool $colorize = false): string
    {
        if (($progress['status'] ?? '') === 'reconcile') {
            return '<span class="badge badge-warning text-wrap">Perlu Rekonsiliasi</span>';
        }
        if (($progress['status'] ?? '') === 'overpaid') {
            return '<span class="badge badge-warning" title="Pembayaran melebihi target MKDT">'
                . esc($progress['label']) . '</span>';
        }
        return $this->renderPercentageLabel($progress['label'], $progress['percentage'] ?? null, $colorize);
    }

    private function renderProgress(float $target, float $paid, bool $colorize = false): string
    {
        return $this->renderProgressArray(
            $this->financialBreakdownService->progress($target, $paid),
            $colorize
        );
    }

    /**
     * Raw DataTables payload bebas HTML untuk ?format=raw (aktif/akad).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function getRawDataTables(array $params, ?string $status = null): array
    {
        $draw       = (int) ($params['draw'] ?? 1);
        $repoResult = $this->posisiKonsumenRepo->getRawDataTables($params, $status);
        $rowNumber  = max(0, (int) ($repoResult['start'] ?? $params['start'] ?? 0));

        $items = [];
        foreach ($repoResult['rows'] as $row) {
            $hasAjb    = !empty($row->akad_tgl) && $row->akad_tgl !== '0000-00-00';
            $hasIndent = !empty($row->akad_indent_tgl) && $row->akad_indent_tgl !== '0000-00-00';
            $akadLabel = '-';
            $akadType  = null;
            if ($hasAjb) {
                $akadLabel = 'AJB: ' . $this->format_tgl($row->akad_tgl);
                $akadType  = 'ajb';
            } elseif ($hasIndent) {
                $akadLabel = 'Indent: ' . $this->format_tgl($row->akad_indent_tgl);
                $akadType  = 'indent';
            }

            $isKpr = (int) ($row->is_kpr ?? 0);
            $um    = (float) ($row->um ?? 0);
            $umRaw = (float) ($row->um_raw ?? $row->um ?? 0);
            $adm   = (float) ($row->adm ?? 0);
            $bb    = (float) ($row->bb ?? 0);
            $totUm = (float) ($row->total_um ?? 0);
            $totAdm = (float) ($row->total_adm ?? 0);
            $totBb = (float) ($row->total_bb ?? 0);
            $prog  = $this->financialBreakdownService->posisiKonsumenProgress($row);

            $items[] = [
                'no'                       => ++$rowNumber,
                'id_kavling'               => (int) ($row->id_kavling ?? 0),
                'id_mkdt'                  => $this->normalizeNullableId($row->id_mkdt ?? null),
                'id_keuangan'              => $this->normalizeNullableId($row->id_keuangan ?? null),
                'id_legal'                 => $this->normalizeNullableId($row->id_legal ?? null),
                'id_produksi'              => $this->normalizeNullableId($row->id_produksi ?? null),
                'id_hargajual'             => $this->normalizeNullableId($row->id_hargajual ?? null),
                'id_proyek'                => $this->normalizeNullableId($row->id_proyek ?? null),
                'nama_proyek'              => (string) ($row->nama_proyek ?? ''),
                'id_cluster'               => $this->normalizeNullableId($row->id_cluster ?? null),
                'nama_cluster'             => (string) ($row->nama_cluster ?? ''),
                'id_jalan'                 => $this->normalizeNullableId($row->id_jalan ?? null),
                'nama_jalan'               => (string) ($row->nama_jalan ?? ''),
                'no_kavling'               => (string) ($row->no_kavling ?? ''),
                'id_tipe'                  => $row->id_tipe ?? null,
                'tipe_rumah'               => (string) ($row->tipe_rumah ?? ''),
                'no_tipe_rumah'            => (string) ($row->no_tipe_rumah ?? ''),
                'tipe_manual'              => $this->normalizeTipeManual($row->tipe_manual ?? null),
                'status_mkdt'              => (string) ($row->status_mkdt ?? ''),
                'status_kavling'           => $this->resolveRowStatusKavling($row),
                'lb'                       => $row->lb !== null ? (float) $row->lb : null,
                'lt'                       => $row->lt !== null ? (float) $row->lt : null,
                'harga_akhir'              => $row->harga_akhir !== null ? (float) $row->harga_akhir : null,
                'nama_konsumen'            => (string) ($row->nama_konsumen ?? ''),
                'kode_referal'             => (string) ($row->kode_referal ?? ''),
                'sales'                    => (string) ($row->sales ?? ''),
                'booking_tgl'              => $row->booking_tgl ?? null,
                'booking_tgl_formatted'    => $this->format_tgl($row->booking_tgl ?? null),
                'wawancara_tgl'            => $row->wawancara_tgl ?? null,
                'wawancara_tgl_formatted'  => $this->format_tgl($row->wawancara_tgl ?? null),
                'akad'                     => (int) ($row->akad ?? 0),
                'akad_indent'              => (int) ($row->akad_indent ?? 0),
                'akad_tgl'                 => $row->akad_tgl ?? null,
                'akad_indent_tgl'          => $row->akad_indent_tgl ?? null,
                'akad_type'                => $akadType,
                'akad_label'               => $akadLabel,
                'is_kpr'                   => $isKpr,
                'jenis_pembayaran'         => $isKpr === 1 ? 'KPR' : 'TUNAI',
                'bank'                     => (string) ($row->bank ?? ''),
                'keterangan'               => (string) ($row->keterangan ?? ''),
                'sp3k_tgl'                 => $row->sp3k_tgl ?? null,
                'sp3k_tgl_formatted'       => $this->format_tgl($row->sp3k_tgl ?? null),
                'sp3k_tgl_exp'             => $row->sp3k_tgl_exp ?? null,
                'sp3k_tgl_exp_formatted'   => $this->format_tgl($row->sp3k_tgl_exp ?? null),
                'sikasep'                  => (string) ($row->sikasep ?? ''),
                'tunai_progress'           => $prog['tunai'],
                'um_progress'              => $prog['um'],
                'adm_progress'             => $prog['adm'],
                'bb_progress'              => $prog['bb'],
                'um'                       => $um,
                'um_raw'                   => $umRaw,
                'adm'                      => $adm,
                'bb'                       => $bb,
                'total_um'                 => $totUm,
                'total_adm'                => $totAdm,
                'total_bb'                 => $totBb,
                'progres_bangunan'         => (int) ($row->progres_bangunan ?? 0),
                'lpa'                      => (int) ($row->lpa ?? 0),
                'lpa_tanggal'              => $row->lpa_tanggal ?? null,
                'st_listrik'               => (int) ($row->st_listrik ?? 0),
                'sertifikat_split_no_hgb'  => (string) ($row->sertifikat_split_no_hgb ?? ''),
                'sertifikat_split_nib'     => (string) ($row->sertifikat_split_nib ?? ''),
                'pbg_no'                   => (string) ($row->pbg_no ?? ''),
                'pbb_pecah_nop'            => (string) ($row->pbb_pecah_nop ?? ''),
                'sikumbang'                => (string) ($row->sikumbang ?? ''),
                'keterangan_status'        => (string) ($row->keterangan_status ?: '-'),
                'uadd_by'                  => (string) ($row->uadd_by ?? ''),
                'uedit_by'                 => (string) ($row->uedit_by ?? ''),
                'row_payload'              => $this->buildPoskonRowPayload($row),
            ];
        }

        return [
            'draw'            => $draw,
            'recordsTotal'    => $repoResult['recordsTotal'],
            'recordsFiltered' => $repoResult['recordsFiltered'],
            'items'           => $items,
            'data'            => $items,
            'meta'            => $this->buildPaginationMeta($repoResult, $params),
        ];
    }

    /**
     * Hitung total tagihan, sudah bayar (termasuk total_booking/booking_fee untuk NUP),
     * dan sisa tagihan untuk baris posisi konsumen batal.
     *
     * @return array{jenis_batal: string, total_booking: float, total_tagihan: float, sudah_bayar: float, sisa_tagihan: float}
     */
    public static function calculateBatalAmounts(object $row): array
    {
        $idKavling  = (int) ($row->id_kavling ?? 0);
        $jenisBatal = trim((string) ($row->jenis_batal ?? ''));
        if ($jenisBatal === '') {
            $jenisBatal = $idKavling <= 0 ? 'NUP' : 'Kavling';
        }

        $isNup        = strcasecmp($jenisBatal, 'NUP') === 0;
        $totalBooking = (float) ($row->total_booking ?? 0);
        if ($totalBooking <= 0 && $isNup) {
            $totalBooking = (float) ($row->booking_fee ?? 0);
        }

        $totalTagihan = max(0.0, (float) ($row->um_raw ?? $row->um ?? 0) + (float) ($row->adm ?? 0) + (float) ($row->bb ?? 0));
        $sudahBayar   = (float) ($row->total_um ?? 0) + (float) ($row->total_adm ?? 0) + (float) ($row->total_bb ?? 0)
            + ($isNup ? $totalBooking : 0.0);

        return [
            'jenis_batal'   => $jenisBatal,
            'total_booking' => $totalBooking,
            'total_tagihan' => $totalTagihan,
            'sudah_bayar'   => $sudahBayar,
            'sisa_tagihan'  => $totalTagihan - $sudahBayar,
        ];
    }

    /**
     * Raw DataTables payload bebas HTML untuk ?format=raw (batal).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function getRawDataTablesBatal(array $params): array
    {
        $draw       = (int) ($params['draw'] ?? 1);
        $repoResult = $this->posisiKonsumenRepo->getRawDataTablesBatal($params);
        $rowNumber  = max(0, (int) ($repoResult['start'] ?? $params['start'] ?? 0));

        $items = [];
        foreach ($repoResult['rows'] as $row) {
            $isKpr       = (int) ($row->is_kpr ?? 0);
            $perluRefund = (int) ($row->perlu_refund ?? 0);
            $amounts     = self::calculateBatalAmounts($row);

            $items[] = [
                'no'                      => ++$rowNumber,
                'id_kavling'              => (int) ($row->id_kavling ?? 0),
                'id_mkdt'                 => $this->normalizeNullableId($row->id_mkdt ?? null),
                'id_proyek'               => $this->normalizeNullableId($row->id_proyek ?? null),
                'id_cluster'              => $this->normalizeNullableId($row->id_cluster ?? null),
                'nama_cluster'            => (string) ($row->nama_cluster ?? ''),
                'id_jalan'                => $this->normalizeNullableId($row->id_jalan ?? null),
                'jenis_batal'             => $amounts['jenis_batal'],
                'no_nup'                  => (string) ($row->no_nup ?? ''),
                'nama_proyek'             => (string) ($row->nama_proyek ?? ''),
                'nama_jalan'              => (string) ($row->nama_jalan ?? ''),
                'no_kavling'              => (string) ($row->no_kavling ?? ''),
                'id_tipe'                 => $row->id_tipe ?? null,
                'tipe_rumah'              => (string) ($row->tipe_rumah ?? ''),
                'no_tipe_rumah'           => (string) ($row->no_tipe_rumah ?? ''),
                'tipe_manual'             => $this->normalizeTipeManual($row->tipe_manual ?? null),
                'status_mkdt'             => (string) ($row->status_mkdt ?? 'Batal'),
                'status_kavling'          => $this->resolveRowStatusKavling($row, true),
                'nama_konsumen'           => (string) ($row->nama_konsumen ?? ''),
                'booking_tgl'             => $row->booking_tgl ?? null,
                'booking_tgl_formatted'   => $this->format_tgl($row->booking_tgl ?? null),
                'is_kpr'                  => $isKpr,
                'jenis_pembayaran'        => $isKpr === 1 ? 'KPR' : 'TUNAI',
                'keterangan_batal'        => (string) ($row->keterangan_batal ?? ''),
                'mkdt_batal_tgl'          => $row->mkdt_batal_tgl ?? null,
                'tanggal_batal_formatted' => $this->format_tgl($row->mkdt_batal_tgl ?? null),
                'nama_pembatal'           => (string) ($row->nama_pembatal ?? '-'),
                'perlu_refund'            => $perluRefund,
                'perlu_refund_label'      => $perluRefund === 1 ? 'Perlu Refund' : 'Tidak Perlu Refund',
                'booking_fee'             => (float) ($row->booking_fee ?? 0),
                'total_booking'           => $amounts['total_booking'],
                'total_tagihan'           => $amounts['total_tagihan'],
                'sudah_bayar'             => $amounts['sudah_bayar'],
                'sisa_tagihan'            => $amounts['sisa_tagihan'],
                'uadd_by'                 => (string) ($row->uadd_by ?? ''),
                'uedit_by'                => (string) ($row->uedit_by ?? ''),
                'row_payload'             => $this->buildPoskonRowPayload($row),
            ];
        }

        return [
            'draw'            => $draw,
            'recordsTotal'    => $repoResult['recordsTotal'],
            'recordsFiltered' => $repoResult['recordsFiltered'],
            'items'           => $items,
            'data'            => $items,
            'meta'            => $this->buildPaginationMeta($repoResult, $params),
        ];
    }

    /**
     * @param array<string, mixed> $repoResult
     * @param array<string, mixed> $params
     * @return array{page: int, per_page: int, total: int, last_page: int}
     */
    private function buildPaginationMeta(array $repoResult, array $params): array
    {
        $total   = max(0, (int) ($repoResult['recordsFiltered'] ?? 0));
        $perPage = (int) ($repoResult['per_page'] ?? ($params['per_page'] ?? $params['length'] ?? 10));
        if ($perPage <= 0) {
            $perPage = $total > 0 ? $total : 10;
        }

        $page     = max(1, (int) ($repoResult['page'] ?? ($params['page'] ?? 1)));
        $lastPage = max(1, (int) ceil($total / $perPage));

        return [
            'page'      => $page,
            'per_page'  => $perPage,
            'total'     => $total,
            'last_page' => $lastPage,
        ];
    }

    /**
     * Ekspor data Posisi Konsumen ke PDF/XLSX dan catat riwayat export.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function exportPoskon(string $tipe, string $status, array $filters, int $userId): array
    {
        $idProyek  = $filters['id_proyek'] ?? null;
        $idCluster = $filters['id_cluster'] ?? null;
        $idJalan   = $filters['id_jalan'] ?? null;

        $safeToken     = $this->sanitizeExportToken((string) ($filters['export_token'] ?? ''));
        $progressToken = $safeToken !== '' ? $safeToken : null;

        if ($idProyek === null || $idProyek === '' || (int) $idProyek <= 0) {
            self::writeExportProgress($progressToken, 100, 'error', 'Tidak ada proyek yang dipilih', true);

            return [
                'status'  => 'error',
                'message' => 'Tidak ada proyek yang dipilih',
            ];
        }

        $idCluster = ($idCluster !== null && $idCluster !== '') ? $idCluster : null;
        $idJalan   = ($idJalan !== null && $idJalan !== '') ? $idJalan : null;

        $exportFilters               = $filters;
        $exportFilters['id_proyek']  = $idProyek;
        $exportFilters['id_cluster'] = $idCluster;
        $exportFilters['id_jalan']   = $idJalan;
        unset($exportFilters['export_token']);

        $normalizedTipe = strtolower(trim($tipe)) === 'pdf' ? 'pdf' : 'xlsx';
        $printService   = $this->getPrintService();

        self::writeExportProgress($progressToken, 5, 'init', 'Menyiapkan data export...', false);

        try {
            if ($normalizedTipe === 'pdf') {
                $response = $printService->exportPoskonPdf($idProyek, $idCluster, $idJalan, $status, $exportFilters, $progressToken);
            } else {
                $response = $printService->exportPoskonXlsx($idProyek, $idCluster, $idJalan, $status, $exportFilters, $progressToken);
            }
        } catch (\Throwable $e) {
            self::writeExportProgress($progressToken, 100, 'error', 'Gagal memproses export.', true);
            throw $e;
        }

        if (!empty($response['status']) && $response['status'] == true) {
            self::writeExportProgress($progressToken, 95, 'saving_history', 'Menyimpan riwayat export...', false);

            $data = [
                'id_proyek'  => $idProyek,
                'status'     => $status,
                'path'       => $response['path'],
                'filename'   => $response['filename'],
                'randomName' => $response['randomName'],
                'tipe_file'  => $normalizedTipe,
                'export_tgl' => date('Y-m-d H:i:s'),
                'export_by'  => $userId,
            ];
            $this->insertRiwayatExport($data);

            self::writeExportProgress($progressToken, 100, 'done', 'Export selesai.', true);
        } else {
            self::writeExportProgress(
                $progressToken,
                100,
                'error',
                (string) ($response['message'] ?? 'Export posisi konsumen gagal'),
                true
            );
        }

        return $response;
    }

    public function sanitizeExportToken(string $token): string
    {
        return self::sanitizeTokenValue($token);
    }

    /**
     * Ambil progress export non-blocking dari file cache (tanpa PHP Session lock).
     *
     * @return array{token: string, percent: int, stage: string, message: string, done: bool}
     */
    public function getExportProgress(string $token): array
    {
        $safeToken = self::sanitizeTokenValue($token);
        $default   = [
            'token'   => $safeToken,
            'percent' => 5,
            'stage'   => 'init',
            'message' => 'Menyiapkan data export...',
            'done'    => false,
        ];

        if ($safeToken === '') {
            return $default;
        }

        $path = self::getExportProgressFilePath($safeToken);
        if (!is_file($path)) {
            return $default;
        }

        $raw = @file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            return $default;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $default;
        }

        return [
            'token'   => $safeToken,
            'percent' => max(0, min(100, (int) ($decoded['percent'] ?? 5))),
            'stage'   => (string) ($decoded['stage'] ?? 'init'),
            'message' => (string) ($decoded['message'] ?? 'Menyiapkan data export...'),
            'done'    => (bool) ($decoded['done'] ?? false),
        ];
    }

    public static function writeExportProgress(
        ?string $token,
        int $percent,
        string $stage,
        string $message,
        bool $done = false
    ): void {
        if ($token === null) {
            return;
        }

        $safeToken = self::sanitizeTokenValue($token);
        if ($safeToken === '') {
            return;
        }

        $path = self::getExportProgressFilePath($safeToken);
        $dir  = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $payload = json_encode([
            'token'      => $safeToken,
            'percent'    => max(0, min(100, $percent)),
            'stage'      => $stage,
            'message'    => $message,
            'done'       => $done,
            'updated_at' => time(),
        ], JSON_UNESCAPED_UNICODE);

        if ($payload === false) {
            return;
        }

        $tmpPath = $path . '.tmp.' . str_replace('.', '', uniqid('', true));
        if (@file_put_contents($tmpPath, $payload, LOCK_EX) !== false) {
            if (@rename($tmpPath, $path)) {
                return;
            }
            @unlink($tmpPath);
        }

        @file_put_contents($path, $payload, LOCK_EX);
    }

    private static function sanitizeTokenValue(string $token): string
    {
        $sanitized = (string) preg_replace('/[^a-zA-Z0-9_-]/', '', $token);

        return substr($sanitized, 0, 128);
    }

    private static function getExportProgressFilePath(string $safeToken): string
    {
        return rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'export_progress_' . $safeToken . '.json';
    }

    public function getDataTable($request, $status = null)
    {
        $rawStatusKavling         = $request->getVar('status_kavling');
        $hasExplicitStatusKavling = $rawStatusKavling !== null
            && is_scalar($rawStatusKavling)
            && trim((string) $rawStatusKavling) !== '';
        $rawAkad                  = $request->getVar('akad');
        $rawAkadIndent            = $request->getVar('akad_indent');
        $hasLegacyAkadParams      = ($rawAkad !== null && $rawAkad !== '')
            || ($rawAkadIndent !== null && $rawAkadIndent !== '');
        $isLegacyAkadRoute        = !$hasExplicitStatusKavling
            && $status !== null
            && strtolower(trim((string) $status)) === 'akad';
        $useStatusKavlingFilter   = $hasExplicitStatusKavling || (!$isLegacyAkadRoute && !$hasLegacyAkadParams);

        if ($useStatusKavlingFilter) {
            $statusKavling = $this->posisiKonsumenRepo->normalizeStatusKavling(
                $hasExplicitStatusKavling ? (string) $rawStatusKavling : null
            );
            $builder = $this->posisiKonsumenRepo->getBaseQuery(null);
            $this->posisiKonsumenRepo->applyStatusKavlingFilter($builder, $statusKavling);
        } else {
            $status = $status ?? "Booking";
            if (strtolower((string) $status) === 'aktif' || $status === '') {
                $status = 'Booking';
            } elseif (strtolower((string) $status) === 'akad') {
                $status = 'Akad';
            }

            $builder = $this->posisiKonsumenRepo->getBaseQuery($status);
        }

        $rowNumber = (int) $request->getVar('start');
        if ($request->getVar('id_proyek'))
            $builder->where('proyek.id_proyek', $request->getVar('id_proyek'));
        if ($request->getVar('id_cluster'))
            $builder->where('cluster.id_cluster', $request->getVar('id_cluster'));
        if ($request->getVar('id_jalan'))
            $builder->where('jalan.id_jalan', $request->getVar('id_jalan'));

        if ($request->getVar('sp3k') != "")
            $builder->where('mkdt.sp3k', $request->getVar('sp3k'));
        if ($request->getVar('wawancara') != "")
            $builder->where('mkdt.wawancara', $request->getVar('wawancara'));

        if (!$useStatusKavlingFilter) {
            if ($rawAkad !== null && $rawAkad !== '')
                $builder->where('mkdt.akad', $rawAkad);
            if ($rawAkadIndent !== null && $rawAkadIndent !== '') {
                $builder->where('mkdt.akad_indent', $rawAkadIndent);
                if ((int) $rawAkadIndent === 1 && ($rawAkad === null || $rawAkad === '')) {
                    $builder->where('mkdt.akad', 0);
                }
            }
        }

        $bulan = $request->getVar('bulan');
        $tahun = $request->getVar('tahun');
        if ($bulan != "" || $tahun != "") {
            $bulanField = $request->getVar('bulan_field');
            if ($bulanField === 'akad') {
                $col = 'mkdt.akad_tgl';
            } elseif ($bulanField === 'indent') {
                $col = 'mkdt.akad_indent_tgl';
            } else {
                $col = 'mkdt.booking_tgl';
            }
            if ($bulan != "")
                $builder->where("MONTH($col)", $bulan);
            if ($tahun != "")
                $builder->where("YEAR($col)", $tahun);
        }

        $progressByRow = [];
        $getRowProgress = function (object $v) use (&$progressByRow): array {
            $key = spl_object_id($v);
            if (!isset($progressByRow[$key])) {
                $progressByRow[$key] = $this->financialBreakdownService->posisiKonsumenProgress($v);
            }

            return $progressByRow[$key];
        };

        return DataTable::of($builder)
            ->setSearchableColumns([
                'kavling.id_kavling',
                'jalan.nama_jalan',
                'kavling.no_kavling',
                'hargajual.id_tipe',
                'konsumen.nama_konsumen',
                'konsumen.kode_referal',
                'konsumen.sales',
                'mkdt.booking_tgl',
                'mkdt.wawancara_tgl',
                'mkdt.akad_tgl',
                'mkdt.akad_indent_tgl',
                'mkdt.is_kpr',
                'list_bank.bank',
                'mkdt.keterangan',
                'mkdt.sp3k_tgl',
                'mkdt.sp3k_tgl_exp',
                'produksi.progres_bangunan',
                'produksi.lpa',
                'produksi.st_jalan',
                'legal.sertifikat_split_no_hgb',
                'legal.sertifikat_split_nib',
                'legal.pbg_no',
                'legal.pbb_pecah_nop',
                'mkdt.keterangan_status',
            ])
            ->edit('id_kavling', function ($v) use (&$rowNumber) {
                return ++$rowNumber;
            })
            ->edit('nama_jalan', function ($v) {
                $html = esc($v->nama_jalan);
                $isAkadIndent = (int) ($v->akad_indent ?? 0) === 1;
                $isAkadAjb    = (int) ($v->akad ?? 0) === 1;
                if ($isAkadIndent && !$isAkadAjb) {
                    $html .= '<div class="mt-25"><span class="badge badge-primary poskon-akad-indent">Akad Indent</span></div>';
                }
                return $html;
            })
            ->edit('nama_konsumen', function ($v) {
                return '<div>' . esc($v->nama_konsumen ?: '-') . '</div>'
                    . '<div class="mt-25 poskon-referral">' . $this->renderReferralQrHtml($v) . '</div>';
            })
            ->edit('booking_tgl', function ($value) {
                return $this->format_tgl($value->booking_tgl);
            })
            ->edit('wawancara_tgl', function ($value) {
                return $this->format_tgl($value->wawancara_tgl);
            })
            ->edit('akad_tgl', function ($value) {
                $hasAjb = !empty($value->akad_tgl) && $value->akad_tgl !== '0000-00-00';
                if ($hasAjb) {
                    $tglAjb = $this->format_tgl($value->akad_tgl);
                    return '<span class="badge badge-light-success text-nowrap">AJB: ' . esc($tglAjb) . '</span>';
                }

                $hasIndent = !empty($value->akad_indent_tgl) && $value->akad_indent_tgl !== '0000-00-00';
                if ($hasIndent) {
                    $tglIndent = $this->format_tgl($value->akad_indent_tgl);
                    return '<span class="badge badge-light-primary text-nowrap">Indent: ' . esc($tglIndent) . '</span>';
                }

                return '-';
            })
            ->edit('sp3k_tgl', function ($value) {
                return $this->format_tgl($value->sp3k_tgl);
            })
            ->edit('sp3k_tgl_exp', function ($value) {
                return $this->format_tgl($value->sp3k_tgl_exp);
            })
            ->edit('progres_bangunan', function ($v) {
                $percentage = (int) ($v->progres_bangunan ?? 0);
                return $this->renderPercentageLabel($percentage . '%', $percentage, true);
            })
            ->edit('is_kpr', function ($value) {
                return $this->is_active($value->is_kpr, 'KPR', 'TUNAI');
            })
            ->edit('lpa', function ($v) {
                if ($v->lpa == 1) {
                    return '<i class="fa fa-solid fa-check"></i><br>';
                }
                return '';
            })
            ->edit('st_listrik', function ($v) {
                if ($v->st_listrik == 1) {
                    return '<i class="fa fa-solid fa-check"></i><br>';
                }
                return '';
            })
            ->edit('tunai', function ($v) use ($getRowProgress) {
                $prog = $getRowProgress($v);
                if ($prog['tunai'] === null) {
                    return '-';
                }

                return $this->renderProgressArray($prog['tunai']);
            })
            ->edit('um', function ($v) use ($getRowProgress) {
                $prog = $getRowProgress($v);
                if ($prog['um'] === null) {
                    return '-';
                }

                return $this->renderProgressArray($prog['um'], true);
            })
            ->edit('adm', function ($v) use ($getRowProgress) {
                $prog = $getRowProgress($v);
                if ($prog['adm'] === null) {
                    return '-';
                }

                return $this->renderProgressArray($prog['adm'], true);
            })
            ->edit('bb', function ($v) use ($getRowProgress) {
                $prog = $getRowProgress($v);
                if ($prog['bb'] === null) {
                    return '-';
                }

                return $this->renderProgressArray($prog['bb'], true);
            })
            ->edit('action', function ($value) {
                return $this->renderPoskonActionHtml($value);
            })
            ->hide('kode_referal')
            ->hide('um_raw')
            ->edit('keterangan_status', function ($v) {
                return $v->keterangan_status ?: '-';
            })
            ->toJson();
    }
    function getDataTablesBatal($request)
    {
        $builder = $this->posisiKonsumenRepo->getQueryBatal();
        $this->posisiKonsumenRepo->applyBatalFilters($builder, [
            'id_proyek'       => $request->getVar('id_proyek'),
            'id_cluster'      => $request->getVar('id_cluster'),
            'id_jalan'        => $request->getVar('id_jalan'),
            'jenis_batal'     => $request->getVar('jenis_batal'),
            'status_refund'   => $request->getVar('status_refund'),
            'periode_booking' => $request->getVar('periode_booking'),
            'periode_batal'   => $request->getVar('periode_batal'),
        ]);

        return DataTable::of($builder)
            ->setSearchableColumns([
                'jalan.nama_jalan',
                'kavling.no_kavling',
                'mkdt.no_nup',
                'tipe.tipe_rumah',
                'mkdt.keterangan_batal',
                'konsumen.nama_konsumen',
                'mkdt.booking_tgl',
                'mkdt.is_kpr',
            ])
            ->addNumbering('no')
            ->edit('nama_jalan', function ($value) {
                $isNup = strcasecmp((string) ($value->jenis_batal ?? ''), 'NUP') === 0
                    || (int) ($value->id_kavling ?? 0) <= 0;
                if ($isNup) {
                    return '<span class="badge badge-info">NUP</span>';
                }

                return esc((string) ($value->nama_jalan ?? '-'));
            })
            ->edit('no_kavling', function ($value) {
                $isNup = strcasecmp((string) ($value->jenis_batal ?? ''), 'NUP') === 0
                    || (int) ($value->id_kavling ?? 0) <= 0;
                if ($isNup) {
                    $noNup = trim((string) ($value->no_nup ?? ''));
                    return esc($noNup !== '' ? $noNup : '-');
                }

                return esc((string) ($value->no_kavling ?? '-'));
            })
            ->edit('tipe_rumah', function ($value) {
                $tipe = trim((string) ($value->tipe_rumah ?? ''));
                return esc($tipe !== '' ? $tipe : '-');
            })
            ->edit('booking_tgl', function ($value) {
                return $this->format_tgl($value->booking_tgl);
            })
            ->edit('is_kpr', function ($value) {
                return $this->is_active($value->is_kpr, 'KPR', 'TUNAI');
            })
            ->edit('keterangan_batal', function ($value) {
                return $value->keterangan_batal;
            })
            ->edit('tanggal_batal', function ($value) {
                $tanggal_batal = $this->format_tgl($value->mkdt_batal_tgl);
                $oleh = $value->nama_pembatal ?? '-';
                return $tanggal_batal . "<br><span class='text-muted'>Oleh: " . $oleh . "</span>";
            })
            ->edit('perlu_refund', function ($value) {
                if ((int) ($value->perlu_refund ?? 0) === 1) {
                    return '<span class="badge badge-warning">Perlu Refund</span>';
                }
                return '<span class="badge badge-secondary">Tidak Perlu Refund</span>';
            })
            ->edit('total_tagihan', function ($v) {
                $amounts = self::calculateBatalAmounts($v);
                return number_format($amounts['total_tagihan']);
            })
            ->edit('sudah_bayar', function ($v) {
                $amounts = self::calculateBatalAmounts($v);
                return number_format($amounts['sudah_bayar']);
            })
            ->edit('sisa_tagihan', function ($v) {
                $amounts = self::calculateBatalAmounts($v);
                return number_format($amounts['sisa_tagihan']);
            })
            ->edit('action', function ($value) {
                return $this->renderPoskonActionHtml($value);
            })
            ->hide('um_raw')
            ->hide('id_tipe')
            ->toJson();
    }

    function getRiwayatExport($id_proyek, $status)
    {
        $rows = $this->posisiKonsumenRepo->getRiwayatExport($id_proyek, $status);

        foreach ($rows as $row) {
            $randomName = $row->randomName ?? $row->randomname ?? '';
            if ($randomName === '' || empty($row->path)) {
                continue;
            }

            $logicalPath = rtrim((string) $row->path, '/') . '/' . $randomName;

            try {
                $row->download_url = $this->fileAccessService->pathUrl('poskon_export', $logicalPath, true);
                $row->access_url = $this->fileAccessService->pathUrl('poskon_export', $logicalPath, false);
            } catch (\Throwable $e) {
                $row->download_url = '';
                $row->access_url = '';
            }
        }

        return $rows;
    }
    function insertRiwayatExport($data)
    {
        return $this->posisiKonsumenRepo->insertRiwayatExport($data);
    }
    protected function num($d)
    {
        $d = str_replace(',', "", $d);
        return $d;
    }
    function format_tgl($tgl)
    {
        if ($tgl == "" || $tgl == "0000-00-00" || $tgl == null)
            return "-";
        return date_format(date_create($tgl), "d-M-Y");
    }
    function is_active($id, $texts, $textf)
    {
        $r = '<span class="btn btn-primary btn-sm" text-capitalized="">' . $textf . '</span>';
        if ($id == "1")
            $r = '<span class="btn btn-success btn-sm" text-capitalized="">' . $texts . '</span>';
        return $r;
    }
}

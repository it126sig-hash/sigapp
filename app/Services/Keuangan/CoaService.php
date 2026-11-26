<?php

namespace App\Services\Keuangan;

use App\Exceptions\ServiceException;
use App\Repositories\Keuangan\CoaRepository;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use Throwable;

class CoaService
{
    private CoaRepository $coaRepository;
    private ?ActiveProyekService $activeProyekService;
    private ?MenuAccessService $menuAccessService;

    public function __construct(
        ?CoaRepository $coaRepository = null,
        ?ActiveProyekService $activeProyekService = null,
        ?MenuAccessService $menuAccessService = null
    ) {
        $this->coaRepository       = $coaRepository ?? new CoaRepository();
        $this->activeProyekService = $activeProyekService;
        $this->menuAccessService   = $menuAccessService;
    }

    public function getMetaPayload(?int $idProyek = null): array
    {
        $proyekRows = $this->coaRepository->getProyekList();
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
        }

        if ($activeProject === null) {
            $activeObj = $this->getActiveProyekService()->resolveAndGet();
            if ($activeObj) {
                $activeProject = [
                    'id'   => (int) $activeObj->id_proyek,
                    'name' => (string) ($activeObj->nama_proyek ?? ''),
                ];
            }
        }

        $effectiveProyekId = (int) ($activeProject['id'] ?? 0);
        $itemDefaults      = $this->formatItemDefaults($this->coaRepository->getItemDefaults($effectiveProyekId));

        $userId   = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        $groupIds = $userId > 0 ? $this->getMenuAccessService()->getUserGroupIds($userId) : [];
        $canManage = in_array(1, $groupIds, true) || in_array(3, $groupIds, true);

        return [
            'active_project'    => $activeProject,
            'proyek_list'       => $proyekList,
            'list_item_cashout' => $itemDefaults,
            'permissions'       => [
                'can_manage' => $canManage,
            ],
        ];
    }

    public function listCoa(int $idProyek, array $filters = []): array
    {
        if ($idProyek <= 0) {
            throw new ServiceException('Proyek wajib dipilih.', 422);
        }

        $filteredRows = $this->coaRepository->getByProject($idProyek, $filters);
        $allRows      = $filters === [] ? $filteredRows : $this->coaRepository->getByProject($idProyek, []);
        $leafRows     = $this->coaRepository->getActiveLeafOptions($idProyek);
        $itemDefaults = $this->coaRepository->getItemDefaults($idProyek);

        $headers  = 0;
        $leaves   = 0;
        $active   = 0;
        $inactive = 0;

        foreach ($allRows as $row) {
            if ((int) ($row->is_header ?? 0) === 1) {
                $headers++;
            } else {
                $leaves++;
            }

            if ((int) ($row->is_active ?? 0) === 1) {
                $active++;
            } else {
                $inactive++;
            }
        }

        return [
            'rows'          => array_map([$this, 'formatCoaRow'], $filteredRows),
            'leaf_options'  => array_map([$this, 'formatLeafOption'], $leafRows),
            'item_defaults' => $this->formatItemDefaults($itemDefaults),
            'summary'       => [
                'total'    => count($allRows),
                'headers'  => $headers,
                'leaves'   => $leaves,
                'active'   => $active,
                'inactive' => $inactive,
            ],
        ];
    }

    public function saveCoa(array $input, int $actorId): array
    {
        $id        = isset($input['id']) && $input['id'] !== '' ? (int) $input['id'] : 0;
        $idProyek  = (int) ($input['id_proyek'] ?? 0);
        $noAkun    = trim((string) ($input['no_akun'] ?? ''));
        $namaAkun  = trim((string) ($input['nama_akun'] ?? ''));
        $tipeAkun  = trim((string) ($input['tipe_akun'] ?? ''));
        $parentId  = isset($input['parent_id']) && $input['parent_id'] !== '' && (int) $input['parent_id'] > 0
            ? (int) $input['parent_id']
            : null;
        $isHeader  = isset($input['is_header']) ? ((int) $input['is_header'] === 1 ? 1 : 0) : 0;
        $isActive  = isset($input['is_active']) ? ((int) $input['is_active'] === 1 ? 1 : 0) : 1;
        $sortOrder = isset($input['sort_order']) && $input['sort_order'] !== '' ? (int) $input['sort_order'] : 0;

        if ($idProyek <= 0 || ! $this->coaRepository->proyekExists($idProyek)) {
            throw new ServiceException('Proyek tidak valid.', 422);
        }
        if ($noAkun === '') {
            throw new ServiceException('Nomor akun wajib diisi.', 422);
        }
        if (mb_strlen($noAkun) > 50) {
            throw new ServiceException('Nomor akun maksimal 50 karakter.', 422);
        }
        if ($namaAkun === '') {
            throw new ServiceException('Nama akun wajib diisi.', 422);
        }
        if (mb_strlen($namaAkun) > 255) {
            throw new ServiceException('Nama akun maksimal 255 karakter.', 422);
        }

        $existing = null;
        if ($id > 0) {
            $existing = $this->coaRepository->findById($id);
            if (! $existing) {
                throw new ServiceException('Akun COA tidak ditemukan.', 404);
            }
            if ((int) $existing->id_proyek !== $idProyek) {
                throw new ServiceException('Akun COA tidak boleh dipindahkan ke proyek lain.', 422);
            }
            if ($isHeader === 0 && $this->coaRepository->hasChildren($id)) {
                $isHeader = 1;
            }
        }

        $duplicate = $this->coaRepository->findByProjectAndNoAkun($idProyek, $noAkun);
        if ($duplicate && (int) $duplicate->id !== $id) {
            throw new ServiceException("Nomor akun '{$noAkun}' sudah digunakan pada proyek ini.", 422);
        }

        $parent = null;
        $level  = 0;
        if ($parentId !== null) {
            if ($id > 0 && $parentId === $id) {
                throw new ServiceException('Akun tidak boleh menjadi induk dari dirinya sendiri.', 422);
            }

            $parent = $this->coaRepository->findById($parentId);
            if (! $parent || (int) $parent->id_proyek !== $idProyek) {
                throw new ServiceException('Akun induk tidak valid atau bukan milik proyek yang sama.', 422);
            }

            if ($id > 0) {
                $this->assertNoCycle($id, $parent);
            }

            $level = (int) $parent->level + 1;
        }

        $now = date('Y-m-d H:i:s');
        $db  = $this->coaRepository->getDb();
        $db->transStart();

        try {
            $payload = [
                'id_proyek'  => $idProyek,
                'no_akun'    => $noAkun,
                'nama_akun'  => $namaAkun,
                'tipe_akun'  => $tipeAkun !== '' ? $tipeAkun : null,
                'parent_id'  => $parentId,
                'level'      => $level,
                'is_header'  => $isHeader,
                'is_active'  => $isActive,
                'sort_order' => $sortOrder,
                'edit_by'    => $actorId > 0 ? $actorId : null,
                'updated_at' => $now,
            ];

            if ($id > 0) {
                $this->coaRepository->updateCoa($id, $payload);
                $savedId = $id;
                $this->syncDescendantLevels($savedId, $level, $now);
            } else {
                $payload['add_by']     = $actorId > 0 ? $actorId : null;
                $payload['created_at'] = $now;
                $savedId               = $this->coaRepository->insertCoa($payload);
            }

            if ($parent !== null && (int) $parent->is_header === 0) {
                $this->coaRepository->updateCoa((int) $parent->id, [
                    'is_header'  => 1,
                    'edit_by'    => $actorId > 0 ? $actorId : null,
                    'updated_at' => $now,
                ]);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new ServiceException('Gagal menyimpan akun COA ke database.', 500);
            }

            $saved = $this->coaRepository->findById($savedId);

            return $saved ? $this->formatCoaRow($saved) : array_merge($payload, ['id' => $savedId]);
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    public function toggleActive(int $id, int $actorId): array
    {
        $existing = $this->coaRepository->findById($id);
        if (! $existing) {
            throw new ServiceException('Akun COA tidak ditemukan.', 404);
        }

        $newStatus = ((int) $existing->is_active === 1) ? 0 : 1;
        $this->coaRepository->updateCoa($id, [
            'is_active'  => $newStatus,
            'edit_by'    => $actorId > 0 ? $actorId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $updated = $this->coaRepository->findById($id);

        return $updated ? $this->formatCoaRow($updated) : ['id' => $id, 'is_active' => $newStatus];
    }

    public function saveItemDefault(int $idProyek, int $idItemCashout, ?int $idCoa): array
    {
        if ($idProyek <= 0 || ! $this->coaRepository->proyekExists($idProyek)) {
            throw new ServiceException('Proyek tidak valid.', 422);
        }
        if ($idItemCashout <= 0 || ! $this->coaRepository->itemCashoutExists($idItemCashout)) {
            throw new ServiceException('Item cashout tidak ditemukan.', 404);
        }

        $coa = null;
        if ($idCoa !== null) {
            $coa = $this->coaRepository->findById($idCoa);
            if (! $coa) {
                throw new ServiceException('Akun COA tidak ditemukan.', 404);
            }
            if ((int) $coa->id_proyek !== $idProyek) {
                throw new ServiceException('Akun COA bukan milik proyek yang dipilih.', 422);
            }
            if ((int) $coa->is_active !== 1) {
                throw new ServiceException('Akun COA yang dipilih sedang nonaktif.', 422);
            }
            if ((int) $coa->is_header === 1) {
                throw new ServiceException('Akun header tidak boleh dijadikan default item cashout. Pilih akun detail (leaf).', 422);
            }
        }

        $this->coaRepository->upsertItemDefault($idProyek, $idItemCashout, $idCoa);

        return [
            'id_proyek'       => $idProyek,
            'id_item_cashout' => $idItemCashout,
            'id_coa'          => $idCoa,
            'no_akun'         => $coa ? (string) $coa->no_akun : null,
            'nama_akun'       => $coa ? (string) $coa->nama_akun : null,
        ];
    }

    public function parseExcelFile(string $filePath): array
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw new ServiceException('File Excel tidak ditemukan atau tidak dapat dibaca.', 422);
        }

        try {
            $spreadsheet = IOFactory::load($filePath);
        } catch (Throwable $e) {
            throw new ServiceException('File Excel tidak valid atau rusak: ' . $e->getMessage(), 422, [], $e);
        }

        $sheet           = $spreadsheet->getActiveSheet();
        $highestRow      = (int) $sheet->getHighestDataRow();
        $highestColIndex = Coordinate::columnIndexFromString((string) $sheet->getHighestDataColumn());

        $headerMeta = $this->detectExcelHeader($sheet, $highestRow, $highestColIndex);
        if ($headerMeta === null) {
            throw new ServiceException(
                'Header tabel COA tidak ditemukan pada 15 baris pertama. Pastikan terdapat kolom "No. Akun" dan "Nama Akun".',
                422
            );
        }

        $headerRow      = $headerMeta['header_row'];
        $noAkunStartCol = $headerMeta['no_akun_col'];
        $namaAkunCol    = $headerMeta['nama_akun_col'];
        $tipeAkunCol    = $headerMeta['tipe_akun_col'];
        $indentCol      = $headerMeta['indent_col'];

        if ($namaAkunCol <= $noAkunStartCol) {
            throw new ServiceException('Posisi kolom "Nama Akun" harus berada setelah kolom "No. Akun".', 422);
        }

        $rows           = [];
        $errors         = [];
        $seenNoAkun     = [];
        $stack          = [];
        $parentSet      = [];
        $hasPrevValid   = false;
        $prevValidLevel = 0;
        $sortOrder      = 0;

        for ($r = $headerRow + 1; $r <= $highestRow; $r++) {
            $noAkun         = '';
            $foundNoAkunCol = null;

            for ($c = $noAkunStartCol; $c < $namaAkunCol; $c++) {
                $val = $this->readCellString($sheet, $c, $r);
                if ($val !== '') {
                    $noAkun         = $val;
                    $foundNoAkunCol = $c;
                    break;
                }
            }

            $namaAkun = $this->readCellString($sheet, $namaAkunCol, $r);
            $tipeAkun = $tipeAkunCol !== null ? $this->readCellString($sheet, $tipeAkunCol, $r) : '';

            if ($noAkun === '' && $namaAkun === '') {
                continue;
            }

            // Lewati baris header berulang akibat page-break export Accurate
            if ($this->isNoAkunHeader($noAkun) && $this->isNamaAkunHeader($namaAkun)) {
                continue;
            }

            $rowErrors = [];
            $level     = 0;

            if ($indentCol !== null) {
                $rawIndent = $sheet->getCell([$indentCol, $r])->getValue();
                $rawStr    = trim($this->normalizeCellScalar($rawIndent));
                if ($rawStr !== '') {
                    if (is_numeric($rawStr)) {
                        $level = (int) $rawStr;
                    } else {
                        $rowErrors[] = "Nilai Tingkat Indentasi '{$rawStr}' bukan angka";
                    }
                } else {
                    $level = $foundNoAkunCol !== null ? ($foundNoAkunCol - $noAkunStartCol) : 0;
                }
            } else {
                $level = $foundNoAkunCol !== null ? ($foundNoAkunCol - $noAkunStartCol) : 0;
            }

            if ($noAkun === '') {
                $rowErrors[] = 'No. Akun wajib diisi';
            }
            if ($namaAkun === '') {
                $rowErrors[] = 'Nama Akun wajib diisi';
            }

            $noAkunKey = mb_strtolower($noAkun);
            if ($noAkun !== '' && isset($seenNoAkun[$noAkunKey])) {
                $rowErrors[] = "Duplikat No. Akun '{$noAkun}' (sudah muncul di baris {$seenNoAkun[$noAkunKey]})";
            }

            if ($rowErrors === []) {
                if ($level < 0) {
                    $rowErrors[] = "Tingkat indentasi tidak boleh negatif ({$level})";
                } elseif (! $hasPrevValid && $level > 0) {
                    $rowErrors[] = "Baris akun pertama harus berada pada level 0 (ditemukan level {$level})";
                } elseif ($hasPrevValid && $level > $prevValidLevel + 1) {
                    $rowErrors[] = "Indentasi loncat dari level {$prevValidLevel} ke level {$level}";
                }
            }

            if ($rowErrors !== []) {
                $errors[] = [
                    'row'       => $r,
                    'no_akun'   => $noAkun,
                    'nama_akun' => $namaAkun,
                    'message'   => implode('; ', $rowErrors),
                ];
                continue;
            }

            $seenNoAkun[$noAkunKey] = $r;
            $parentNoAkun           = ($level > 0) ? ($stack[$level - 1] ?? null) : null;

            foreach (array_keys($stack) as $lvlKey) {
                if ($lvlKey >= $level) {
                    unset($stack[$lvlKey]);
                }
            }
            $stack[$level] = $noAkun;

            $hasPrevValid   = true;
            $prevValidLevel = $level;

            if ($parentNoAkun !== null) {
                $parentSet[$parentNoAkun] = true;
            }

            $sortOrder++;
            $rows[] = [
                'row'            => $r,
                'no_akun'        => $noAkun,
                'nama_akun'      => $namaAkun,
                'tipe_akun'      => $tipeAkun !== '' ? $tipeAkun : null,
                'level'          => $level,
                'parent_no_akun' => $parentNoAkun,
                'is_header'      => 0,
                'sort_order'     => $sortOrder,
            ];
        }

        $headerCount = 0;
        $leafCount   = 0;
        foreach ($rows as &$row) {
            $isHeader         = isset($parentSet[$row['no_akun']]) ? 1 : 0;
            $row['is_header'] = $isHeader;
            if ($isHeader === 1) {
                $headerCount++;
            } else {
                $leafCount++;
            }
        }
        unset($row);

        $validRows = count($rows);
        $errorRows = count($errors);

        return [
            'rows'    => $rows,
            'errors'  => $errors,
            'summary' => [
                'total_rows'   => $validRows + $errorRows,
                'valid_rows'   => $validRows,
                'error_rows'   => $errorRows,
                'header_count' => $headerCount,
                'leaf_count'   => $leafCount,
            ],
        ];
    }

    public function commitImport(int $idProyek, string $filePath, int $actorId): array
    {
        if ($idProyek <= 0 || ! $this->coaRepository->proyekExists($idProyek)) {
            throw new ServiceException('Proyek tidak valid.', 422);
        }

        $parsed = $this->parseExcelFile($filePath);
        if (! empty($parsed['errors']) || empty($parsed['rows'])) {
            throw new ServiceException(
                'Import dibatalkan karena terdapat error validasi atau file tidak berisi data akun.',
                422,
                ['rows' => $parsed['errors']]
            );
        }

        $now        = date('Y-m-d H:i:s');
        $inserted   = 0;
        $updated    = 0;
        $noAkunToId = [];

        $db = $this->coaRepository->getDb();
        $db->transStart();

        try {
            // Pass 1: upsert akun dan kumpulkan mapping no_akun -> id
            foreach ($parsed['rows'] as $row) {
                $existing = $this->coaRepository->findByProjectAndNoAkun($idProyek, $row['no_akun']);
                $payload  = [
                    'id_proyek'  => $idProyek,
                    'no_akun'    => $row['no_akun'],
                    'nama_akun'  => $row['nama_akun'],
                    'tipe_akun'  => $row['tipe_akun'],
                    'level'      => (int) $row['level'],
                    'is_header'  => (int) $row['is_header'],
                    'is_active'  => 1,
                    'sort_order' => (int) $row['sort_order'],
                    'edit_by'    => $actorId > 0 ? $actorId : null,
                    'updated_at' => $now,
                ];

                if ($existing) {
                    $id = (int) $existing->id;
                    $this->coaRepository->updateCoa($id, $payload);
                    $updated++;
                } else {
                    $payload['parent_id']  = null;
                    $payload['add_by']     = $actorId > 0 ? $actorId : null;
                    $payload['created_at'] = $now;
                    $id                    = $this->coaRepository->insertCoa($payload);
                    $inserted++;
                }

                $noAkunToId[$row['no_akun']] = $id;
            }

            // Pass 2: selesaikan relasi parent_id
            foreach ($parsed['rows'] as $row) {
                $id           = $noAkunToId[$row['no_akun']];
                $parentNoAkun = $row['parent_no_akun'];
                $parentId     = ($parentNoAkun !== null && isset($noAkunToId[$parentNoAkun]))
                    ? $noAkunToId[$parentNoAkun]
                    : null;

                $this->coaRepository->updateCoa($id, [
                    'parent_id' => $parentId,
                ]);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new ServiceException('Gagal menyimpan data import COA ke database.', 500);
            }

            return [
                'inserted' => $inserted,
                'updated'  => $updated,
                'total'    => $inserted + $updated,
                'summary'  => $parsed['summary'],
            ];
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    private function detectExcelHeader($sheet, int $highestRow, int $highestColIndex): ?array
    {
        $maxScanRow = min(15, $highestRow);

        for ($r = 1; $r <= $maxScanRow; $r++) {
            $noAkunCol   = null;
            $namaAkunCol = null;
            $tipeAkunCol = null;
            $indentCol   = null;

            for ($c = 1; $c <= $highestColIndex; $c++) {
                $cellVal = $this->readCellString($sheet, $c, $r);
                if ($cellVal === '') {
                    continue;
                }

                if ($noAkunCol === null && $this->isNoAkunHeader($cellVal)) {
                    $noAkunCol = $c;
                } elseif ($namaAkunCol === null && $this->isNamaAkunHeader($cellVal)) {
                    $namaAkunCol = $c;
                } elseif ($tipeAkunCol === null && $this->isTipeAkunHeader($cellVal)) {
                    $tipeAkunCol = $c;
                } elseif ($indentCol === null && $this->isIndentHeader($cellVal)) {
                    $indentCol = $c;
                }
            }

            if ($noAkunCol !== null && $namaAkunCol !== null) {
                return [
                    'header_row'    => $r,
                    'no_akun_col'   => $noAkunCol,
                    'nama_akun_col' => $namaAkunCol,
                    'tipe_akun_col' => $tipeAkunCol,
                    'indent_col'    => $indentCol,
                ];
            }
        }

        return null;
    }

    private function readCellString($sheet, int $col, int $row): string
    {
        $value = $sheet->getCell([$col, $row])->getValue();

        return trim($this->normalizeCellScalar($value));
    }

    private function normalizeCellScalar(mixed $value): string
    {
        if ($value instanceof RichText) {
            return $value->getPlainText();
        }
        if ($value === null) {
            return '';
        }

        return (string) $value;
    }

    private function isNoAkunHeader(string $value): bool
    {
        return (bool) preg_match('/^no\.?[\s_]*akun$/i', trim($value));
    }

    private function isNamaAkunHeader(string $value): bool
    {
        return (bool) preg_match('/^nama[\s_]*akun$/i', trim($value));
    }

    private function isTipeAkunHeader(string $value): bool
    {
        return (bool) preg_match('/^(tipe[\s_]*akun|tipe)$/i', trim($value));
    }

    private function isIndentHeader(string $value): bool
    {
        return (bool) preg_match('/^(tingkat[\s_]*indentasi|indentasi|level)$/i', trim($value));
    }

    private function assertNoCycle(int $nodeId, object $parent): void
    {
        $visited = [$nodeId => true];
        $current = $parent;

        while ($current !== null) {
            $currentId = (int) $current->id;
            if (isset($visited[$currentId])) {
                throw new ServiceException('Relasi akun induk menimbulkan siklus (circular reference).', 422);
            }
            $visited[$currentId] = true;

            $nextParentId = isset($current->parent_id) && $current->parent_id !== null
                ? (int) $current->parent_id
                : 0;
            $current = $nextParentId > 0 ? $this->coaRepository->findById($nextParentId) : null;
        }
    }

    private function syncDescendantLevels(int $parentId, int $parentLevel, string $now): void
    {
        $children = $this->coaRepository->getChildrenByParent($parentId);
        foreach ($children as $child) {
            $childId    = (int) $child->id;
            $childLevel = $parentLevel + 1;
            if ((int) $child->level !== $childLevel) {
                $this->coaRepository->updateCoa($childId, [
                    'level'      => $childLevel,
                    'updated_at' => $now,
                ]);
            }
            $this->syncDescendantLevels($childId, $childLevel, $now);
        }
    }

    private function formatCoaRow(object $row): array
    {
        return [
            'id'               => (int) $row->id,
            'id_proyek'        => (int) $row->id_proyek,
            'no_akun'          => (string) $row->no_akun,
            'nama_akun'        => (string) $row->nama_akun,
            'tipe_akun'        => $row->tipe_akun !== null ? (string) $row->tipe_akun : null,
            'parent_id'        => $row->parent_id !== null ? (int) $row->parent_id : null,
            'parent_no_akun'   => isset($row->parent_no_akun) && $row->parent_no_akun !== null ? (string) $row->parent_no_akun : null,
            'parent_nama_akun' => isset($row->parent_nama_akun) && $row->parent_nama_akun !== null ? (string) $row->parent_nama_akun : null,
            'level'            => (int) ($row->level ?? 0),
            'is_header'        => (int) ($row->is_header ?? 0),
            'is_active'        => (int) ($row->is_active ?? 1),
            'sort_order'       => (int) ($row->sort_order ?? 0),
        ];
    }

    private function formatLeafOption(object $row): array
    {
        return [
            'id'               => (int) $row->id,
            'id_proyek'        => (int) $row->id_proyek,
            'no_akun'          => (string) $row->no_akun,
            'nama_akun'        => (string) $row->nama_akun,
            'tipe_akun'        => $row->tipe_akun !== null ? (string) $row->tipe_akun : null,
            'parent_id'        => $row->parent_id !== null ? (int) $row->parent_id : null,
            'parent_no_akun'   => isset($row->parent_no_akun) && $row->parent_no_akun !== null ? (string) $row->parent_no_akun : null,
            'parent_nama_akun' => isset($row->parent_nama_akun) && $row->parent_nama_akun !== null ? (string) $row->parent_nama_akun : null,
            'level'            => (int) ($row->level ?? 0),
        ];
    }

    private function formatItemDefaults(array $rows): array
    {
        return array_map(static fn (object $row): array => [
            'id_item_cashout' => (int) $row->id_item_cashout,
            'nama_item'       => (string) ($row->nama_item ?? ''),
            'sort'            => isset($row->sort) ? (int) $row->sort : null,
            'id_default'      => isset($row->id_default) && $row->id_default !== null ? (int) $row->id_default : null,
            'id_coa'          => isset($row->id_coa) && $row->id_coa !== null ? (int) $row->id_coa : null,
            'no_akun'         => isset($row->no_akun) && $row->no_akun !== null ? (string) $row->no_akun : null,
            'nama_akun'       => isset($row->nama_akun) && $row->nama_akun !== null ? (string) $row->nama_akun : null,
            'tipe_akun'       => isset($row->tipe_akun) && $row->tipe_akun !== null ? (string) $row->tipe_akun : null,
            'coa_is_active'   => isset($row->coa_is_active) && $row->coa_is_active !== null ? (int) $row->coa_is_active : null,
        ], $rows);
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
}

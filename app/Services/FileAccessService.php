<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Files\File;
use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

class FileAccessService
{
    private const PRIVATE_DIR = 'protected_uploads';

    private array $sourceRoles = [
        /*
        role id: 
        1: Admin
        2: Umum
        3: Keungan
        4: MKDT
        5: Legal
        6: Planning
        7: Produksi
        8: Sales & Promotion
        9: Direksi
        10: Pajak
        */

        'file_produksi'     => [1, 2,  3, 4, 5, 6, 7, 8, 9, 10],
        'gambar_kerja'      => [1, 2,  3, 4, 5, 6, 7, 8, 9, 10],
        'siteplan_upload'   => [1, 2,  2, 3, 4, 5, 6, 7, 8, 9, 10],
        'file_spptb'        => [1, 2,  3, 4, 9],
        'pencairan_jaminan' => [1, 2,  3, 9],
        'bank_kpr_disbursement' => [1, 2,  3, 9],
        'pencairan_akad'    => [1, 2,  3, 9],
        'mgm_bonus_file'    => [1, 3, 8, 9],
        'file_hargajual'    => [1, 2,  3, 4, 9],
        'cashout_subkon'    => [1, 2,  3, 7, 9],
        'cashout_lampiran'  => [1, 2,  3, 9],
        'kavling_perintah_bangun' => [1, 2,  4, 7, 9],
        'mkdt_perintah'     => [1, 2,  4, 7, 9],
        'mkdt_file_spptb'   => [1, 2,  3, 4, 9],
        'mkdt_sp3k'         => [1, 2,  3, 4, 9],
        'mkdt_bast'         => [1, 2,  3, 4, 9],
        'mkdt_surat_batal'  => [1, 2,  3, 4, 5, 8, 9],
        'mkdt_file_nup'     => [1, 2,  3, 4, 5, 8, 9],
        'mkdt_surat_pindah' => [1, 2,  3, 4, 5, 8, 9],
        'mkdt_kavling_history' => [1, 2, 3, 4, 5, 8, 9],
        'konsumen_ktp'      => [1, 2,  3, 4, 5, 8, 9],
        'konsumen_npwp'     => [1, 2,  3, 4, 5, 8, 9],
        'konsumen_data'     => [1, 2,  3, 4, 5, 8, 9],
        'si'                => [1, 2,  4, 7, 9],
        'produksi_jalan_progress' => [1, 2,  3, 4, 5, 6, 7, 8, 9, 10],
        'profile_photo'     => [1, 2,  3, 4, 5, 6, 7, 8, 9, 10],
        'poskon_export'     => [1, 2,  3, 4, 5, 6, 7, 8, 9, 10],
        'tiket_masalah'     => [1, 2,  3, 4, 5, 6, 7, 8, 9, 10],
        'bpb_file'          => [1, 2,  3, 4, 5, 6, 7, 8, 9, 10],
        'kop_surat'         => [1, 2,  3, 4, 5, 6, 7, 8, 9, 10],
    ];

    private array $projectAssetRoles = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10];

    private $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function store(UploadedFile $file, string $logicalDir): string
    {
        $logicalDir = rtrim($this->normalizeLogicalPath($logicalDir), '/') . '/';
        $targetDir = $this->privateRoot() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $logicalDir);

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        return $logicalDir . $newName;
    }

    public function storeAs(UploadedFile $file, string $logicalDir, string $fileName): string
    {
        $logicalDir = rtrim($this->normalizeLogicalPath($logicalDir), '/') . '/';
        $targetDir = $this->privateRoot() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $logicalDir);

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $file->move($targetDir, $fileName);

        return $logicalDir . $fileName;
    }

    public function privatePath(string $logicalPath): string
    {
        $logicalPath = $this->normalizeLogicalPath($logicalPath);
        return $this->privateRoot() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $logicalPath);
    }

    public function existingPath(?string $logicalPath): ?string
    {
        if ($logicalPath === null || trim($logicalPath) === '') {
            return null;
        }

        try {
            return $this->findExistingPath($logicalPath);
        } catch (RuntimeException) {
            return null;
        }
    }

    public function signingKey(): string
    {
        $key = config('Encryption')->key ?? '';
        if (str_starts_with($key, 'hex2bin:')) {
            $key = hex2bin(substr($key, 8));
        } elseif (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        if (empty($key)) {
            $key = getenv('encryption.key') ?: '';
            if (str_starts_with($key, 'hex2bin:')) {
                $key = hex2bin(substr($key, 8));
            } elseif (str_starts_with($key, 'base64:')) {
                $key = base64_decode(substr($key, 7));
            }
        }

        return !empty($key) ? $key : 'sigapp_file_access_fallback_secret_32b!';
    }

    public function generateSignature(string $source, string|int $identifier, ?string $variant, int $expires, int $userId): string
    {
        $payload = implode('|', [$source, (string) $identifier, (string) ($variant ?? ''), $expires, $userId]);
        return hash_hmac('sha256', $payload, $this->signingKey());
    }

    public function verifySignature(string $source, string|int $identifier, ?string $variant, int $expires, int $userId, string $signature): bool
    {
        if (time() > $expires || $userId <= 0 || trim($signature) === '') {
            return false;
        }

        $expected = $this->generateSignature($source, $identifier, $variant, $expires, $userId);
        return hash_equals($expected, $signature);
    }

    public function verifyRequestSignature($request): bool
    {
        $expires = (int) $request->getGet('expires');
        $uid = (int) $request->getGet('uid');
        $sig = trim((string) $request->getGet('sig'));

        if ($expires <= 0 || $uid <= 0 || $sig === '' || time() > $expires) {
            return false;
        }

        $path = trim($request->getUri()->getPath(), '/');
        $parts = explode('/', $path);
        $filesIdx = array_search('files', $parts);
        if ($filesIdx === false || !isset($parts[$filesIdx + 1])) {
            return false;
        }

        $source = $parts[$filesIdx + 1];
        $third = $parts[$filesIdx + 2] ?? null;
        $fourth = $parts[$filesIdx + 3] ?? null;

        if ($third === 'path') {
            $identifier = (string) $request->getGet('path');
            $variant = ($fourth === 'thumbnail') ? 'thumb' : null;
        } elseif (is_numeric($third)) {
            $identifier = (int) $third;
            $variant = ($fourth === 'thumbnail' || $request->getGet('variant') === 'thumb') ? 'thumb' : ($request->getGet('variant') ?: null);
        } else {
            return false;
        }

        return $this->verifySignature($source, $identifier, $variant, $expires, $uid, $sig);
    }

    public function signedUrl(string $source, int $id, int|bool $expiresIn = 3600, ?string $variant = null, bool $download = false, ?int $userId = null): string
    {
        if (is_bool($expiresIn)) {
            $download  = $expiresIn;
            $expiresIn = 3600;
        }

        $uid = $userId ?: (function_exists('user_id') && user_id() ? (int) user_id() : 0);
        $expires = time() + max(60, $expiresIn);
        $sig = $this->generateSignature($source, $id, $variant, $expires, $uid);

        $url = site_url('files/' . rawurlencode($source) . '/' . $id);
        if ($variant === 'thumbnail' || $variant === 'thumb') {
            $url .= '/thumbnail';
        }

        $params = [
            'expires' => $expires,
            'uid'     => $uid,
            'sig'     => $sig,
        ];
        if ($variant && !in_array($variant, ['thumbnail', 'thumb'], true)) {
            $params['variant'] = $variant;
        }
        if ($download) {
            $params['download'] = 1;
        }

        return $url . '?' . http_build_query($params);
    }

    public function signedThumbnailUrl(string $source, int $id, int $expiresIn = 3600, ?int $userId = null): string
    {
        return $this->signedUrl($source, $id, $expiresIn, 'thumb', false, $userId);
    }

    public function signedPathUrl(string $source, string $logicalPath, int $expiresIn = 3600, bool $thumbnail = false, bool $download = false, ?int $userId = null): string
    {
        $token = $this->encodePathToken($this->normalizeLogicalPath($logicalPath));
        $uid = $userId ?: (function_exists('user_id') && user_id() ? (int) user_id() : 0);
        $expires = time() + max(60, $expiresIn);
        $variant = $thumbnail ? 'thumb' : null;
        $sig = $this->generateSignature($source, $token, $variant, $expires, $uid);

        $url = site_url('files/' . rawurlencode($source) . '/path' . ($thumbnail ? '/thumbnail' : ''));
        $params = [
            'path'    => $token,
            'expires' => $expires,
            'uid'     => $uid,
            'sig'     => $sig,
        ];
        if ($download) {
            $params['download'] = 1;
        }

        return $url . '?' . http_build_query($params);
    }

    public function accessUrl(string $source, int $id, bool $download = false): string
    {
        $url = site_url('files/' . rawurlencode($source) . '/' . $id);
        return $download ? $url . '?download=1' : $url;
    }

    public function versionedAccessUrl(string $source, int $id, ?string $logicalPath, bool $download = false): string
    {
        $url = $this->accessUrl($source, $id);
        $path = $this->existingPath($logicalPath);

        if ($path) {
            $size = (int) (filesize($path) ?: 0);
            $modifiedAt = (int) (filemtime($path) ?: 0);
            $version = substr(sha1($this->normalizeLogicalPath($logicalPath) . '|' . $size . '|' . $modifiedAt), 0, 16);
            $url .= '?v=' . rawurlencode($version);
        }

        if ($download) {
            $url .= str_contains($url, '?') ? '&download=1' : '?download=1';
        }

        return $url;
    }

    public function thumbnailUrl(string $source, int $id): string
    {
        return site_url('files/' . rawurlencode($source) . '/' . $id . '/thumbnail');
    }

    public function pathUrl(string $source, string $logicalPath, bool $download = false): string
    {
        $token = $this->encodePathToken($this->normalizeLogicalPath($logicalPath));
        $url = site_url('files/' . rawurlencode($source) . '/path?path=' . rawurlencode($token));
        return $download ? $url . '&download=1' : $url;
    }

    public function pathThumbnailUrl(string $source, string $logicalPath): string
    {
        $token = $this->encodePathToken($this->normalizeLogicalPath($logicalPath));
        return site_url('files/' . rawurlencode($source) . '/path/thumbnail?path=' . rawurlencode($token));
    }

    public function resolve(string $source, int $id, bool $thumbnail = false, ?int $signedUserId = null): array
    {
        $file = $this->resolveMetadata($source, $id, $thumbnail, $signedUserId);

        return $this->resolveFile($file, $signedUserId);
    }

    public function resolvePath(string $source, string $pathToken, ?int $signedUserId = null): array
    {
        $logicalPath = $this->decodePathToken($pathToken);
        $file = $this->fileMeta(
            $logicalPath,
            basename($logicalPath),
            $this->sourceRoles[$source] ?? [],
            (object) ['logical_path' => $logicalPath]
        );

        return $this->resolveFile($file, $signedUserId);
    }

    private function resolveFile(array $file, ?int $signedUserId = null): array
    {
        $authorized = false;
        if ($signedUserId !== null && $signedUserId > 0) {
            $authorized = $this->canAccessForUser($signedUserId, $file['roles']);
        } else {
            $authorized = $this->canAccess($file['roles']);
        }

        if (!$authorized) {
            throw new RuntimeException('FORBIDDEN');
        }

        $path = $this->findExistingPath($file['logical_path']);
        if (!$path) {
            throw new RuntimeException('NOT_FOUND');
        }

        $file['absolute_path'] = $path;
        $file['mime_type'] = $this->detectMimeType($path);

        return $file;
    }

    public function normalizeLogicalPath(?string $path): string
    {
        $path = trim((string) $path);
        $path = str_replace('\\', '/', $path);
        $path = preg_replace('#^https?://[^/]+/#i', '', $path);
        $path = preg_replace('#^public/#', '', $path);
        $path = ltrim($path, '/');

        if ($path === '' || str_contains($path, "\0") || str_contains($path, '..') || preg_match('#^[A-Za-z]:#', $path)) {
            throw new RuntimeException('INVALID_PATH');
        }

        return $path;
    }

    public function migratePublicFile(string $logicalPath, bool $move = false): bool
    {
        $logicalPath = $this->normalizeLogicalPath($logicalPath);
        $source = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $logicalPath);
        $target = $this->privatePath($logicalPath);

        if (!is_file($source)) {
            return false;
        }

        $targetDir = dirname($target);
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        return $move ? rename($source, $target) : copy($source, $target);
    }

    public function addAccessUrlsToRows(array $rows, string $source, string $idField = 'id'): array
    {
        foreach ($rows as $index => $row) {
            $rows[$index] = $this->addAccessUrlsToRow($row, $source, $idField);
        }

        return $rows;
    }

    public function addAccessUrlsToRow(mixed $row, string $source, string $idField = 'id'): mixed
    {
        $id = is_array($row) ? ($row[$idField] ?? null) : ($row->{$idField} ?? null);
        if (!$id) {
            return $row;
        }

        $intId          = (int) $id;
        $accessUrl      = $this->accessUrl($source, $intId);
        $downloadUrl    = $this->accessUrl($source, $intId, true);
        $signedUrl      = $this->signedUrl($source, $intId, 3600, null, false);
        $signedDownload = $this->signedUrl($source, $intId, 3600, null, true);

        if (is_array($row)) {
            $row['access_url']          = $accessUrl;
            $row['download_url']        = $downloadUrl;
            $row['signed_url']          = $signedUrl;
            $row['signed_download_url'] = $signedDownload;
            if ($source === 'file_produksi') {
                $row['thumbnail_url']        = $this->thumbnailUrl($source, $intId);
                $row['signed_thumbnail_url'] = $this->signedThumbnailUrl($source, $intId);
            }
        } elseif (is_object($row)) {
            $row->access_url          = $accessUrl;
            $row->download_url        = $downloadUrl;
            $row->signed_url          = $signedUrl;
            $row->signed_download_url = $signedDownload;
            if ($source === 'file_produksi') {
                $row->thumbnail_url        = $this->thumbnailUrl($source, $intId);
                $row->signed_thumbnail_url = $this->signedThumbnailUrl($source, $intId);
            }
        }

        return $row;
    }

    public function addSignedAccessUrlsToRows(array $rows, string $source, string $idField = 'id', int $expiresIn = 3600, ?int $userId = null): array
    {
        foreach ($rows as $row) {
            $id = is_array($row) ? ($row[$idField] ?? null) : ($row->{$idField} ?? null);
            if (!$id) {
                continue;
            }

            $signedAccess = $this->signedUrl($source, (int) $id, $expiresIn, null, false, $userId);
            $signedDownload = $this->signedUrl($source, (int) $id, $expiresIn, null, true, $userId);

            if (is_array($row)) {
                $row['access_url'] = $signedAccess;
                $row['download_url'] = $signedDownload;
                if ($source === 'file_produksi') {
                    $row['thumbnail_url'] = $this->signedThumbnailUrl($source, (int) $id, $expiresIn, $userId);
                }
            } else {
                $row->access_url = $signedAccess;
                $row->download_url = $signedDownload;
                if ($source === 'file_produksi') {
                    $row->thumbnail_url = $this->signedThumbnailUrl($source, (int) $id, $expiresIn, $userId);
                }
            }
        }

        return $rows;
    }

    public function pathUrlsFromDelimitedString(
        ?string $paths,
        string $source,
        bool $signed = false,
        ?int $userId = null,
        int $expiresIn = 3600
    ): array {
        $resolvedUid = $signed ? $this->resolveSigningUserId($userId) : 0;
        $urls = [];
        foreach (explode(';', (string) $paths) as $path) {
            $path = trim($path);
            if ($path === '') {
                continue;
            }

            try {
                $urls[] = ($signed && $resolvedUid > 0)
                    ? $this->signedPathUrl($source, $path, $expiresIn, false, false, $resolvedUid)
                    : $this->pathUrl($source, $path);
            } catch (RuntimeException) {
                continue;
            }
        }

        return $urls;
    }

    private function resolveSigningUserId(?int $userId = null): int
    {
        if ($userId !== null && $userId > 0) {
            return $userId;
        }

        if (function_exists('user_id')) {
            try {
                $uid = (int) (user_id() ?? 0);
                if ($uid > 0) {
                    return $uid;
                }
            } catch (\Throwable) {
                // Fallback to session in isolated contexts
            }
        }

        if (function_exists('session')) {
            try {
                $uid = (int) (session()->get('logged_in') ?? 0);
                if ($uid > 0) {
                    return $uid;
                }
            } catch (\Throwable) {
                // Ignore in CLI / isolated contexts without session
            }
        }

        return 0;
    }

    private function resolveMetadata(string $source, int $id, bool $thumbnail, ?int $signedUserId = null): array
    {
        switch ($source) {
            case 'file_upload':
                $row = $this->db->table('file_upload')->where('id', $id)->get()->getRow();
                $this->assertRow($row);
                $roles = ((int) $row->id_group === 10) ? [1, 3, 9, 10] : [1, 5, 9];
                return $this->fileMeta($row->lokasi, $row->file_name ?: $row->default_filename, $roles, $row);

            case 'file_produksi':
                $row = $this->db->table('file_produksi')->where('id', $id)->get()->getRow();
                $this->assertRow($row);
                $path = rtrim((string) $row->lokasi, '/') . '/' . ($thumbnail ? 'thumbnails/' : '') . $row->file_name;
                return $this->fileMeta($path, $this->buildProduksiFileName($row), $this->sourceRoles[$source], $row);

            case 'gambar_kerja':
                $row = $this->db->table('gambar_kerja')->where('id_gambar_kerja', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->lokasi, $row->default_filename, $this->sourceRoles[$source], $row);

            case 'siteplan_upload':
                $row = $this->db->table('siteplan_upload')->where('id', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->location, $row->file_name, $this->sourceRoles[$source], $row);

            case 'proyek_siteplan':
            case 'proyek_logo':
            case 'proyek_logo_pt':
                $field = ['proyek_siteplan' => 'siteplan', 'proyek_logo' => 'logo', 'proyek_logo_pt' => 'logo_pt'][$source];
                $row = $this->db->table('proyek')->select("id_proyek, {$field}")->where('id_proyek', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->{$field}, basename((string) $row->{$field}), $this->projectAssetRoles, $row);

            case 'file_spptb':
                $row = $this->db->table('file_spptb')->where('id', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->lokasi, basename((string) $row->lokasi), $this->sourceRoles[$source], $row);

            case 'pencairan_jaminan':
                $row = $this->db->table('riwayat_pencairan_jaminan')->where('id', $id)->get()->getRow();
                $this->assertRow($row);
                $path = $row->surat_path ?? ($row->file_path ?? null);
                return $this->fileMeta($path, basename((string) $path), $this->sourceRoles[$source], $row);

            case 'bank_kpr_disbursement':
                $row = $this->db->table('bank_kpr_disbursement')
                    ->where('id', $id)
                    ->where('deleted_at', null)
                    ->get()
                    ->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->file_bukti, basename((string) $row->file_bukti), $this->sourceRoles[$source], $row);

            case 'pencairan_akad':
                $row = $this->db->table('pencairan_akad_pengajuan')->where('id', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->lampiran_surat, basename((string) $row->lampiran_surat), $this->sourceRoles[$source], $row);

            case 'file_hargajual':
                $row = $this->db->table('file_hargajual')->where('id_filehj', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta(rtrim((string) $row->lokasi, '/') . '/' . $row->file_name, $row->default_filename ?: $row->file_name, $this->sourceRoles[$source], $row);

            case 'cashout_subkon':
                $row = $this->db->table('cashout_subkon')->where('id_cashout_subkon', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->file_surat, basename((string) $row->file_surat), $this->sourceRoles[$source], $row);

            case 'cashout_lampiran':
                $row = $this->db->table('cashout')
                    ->select('id, lampiran_path, lampiran_name')
                    ->where('id', $id)
                    ->get()
                    ->getRow();
                $this->assertRow($row);
                if (trim((string) ($row->lampiran_path ?? '')) === '') {
                    throw new RuntimeException('NOT_FOUND');
                }
                return $this->fileMeta(
                    $row->lampiran_path,
                    $row->lampiran_name ?: basename((string) $row->lampiran_path),
                    $this->sourceRoles[$source],
                    $row
                );

            case 'kavling_perintah_bangun':
                $row = $this->db->table('kavling')->select('id_kavling, perintah_bangun_file')->where('id_kavling', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->perintah_bangun_file, basename((string) $row->perintah_bangun_file), $this->sourceRoles[$source], $row);

            case 'mkdt_perintah':
            case 'mkdt_file_spptb':
            case 'mkdt_sp3k':
            case 'mkdt_bast':
            case 'mkdt_surat_batal':
            case 'mkdt_file_nup':
            case 'mkdt_surat_pindah':
                $field = [
                    'mkdt_perintah'     => 'perintah_bangun_file',
                    'mkdt_file_spptb'   => 'file_spptb',
                    'mkdt_sp3k'         => 'sp3k_file',
                    'mkdt_bast'         => 'bast_file',
                    'mkdt_surat_batal'  => 'surat_batal',
                    'mkdt_file_nup'     => 'file_nup',
                    'mkdt_surat_pindah' => 'file_surat_pindah',
                ][$source];
                $row = $this->db->table('mkdt')->select("id_mkdt, {$field}")->where('id_mkdt', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->{$field}, basename((string) $row->{$field}), $this->sourceRoles[$source], $row);

            case 'mkdt_kavling_history':
                $row = $this->db->table('mkdt_kavling_history')->select('id, file_lampiran')->where('id', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->file_lampiran, basename((string) $row->file_lampiran), $this->sourceRoles[$source], $row);

            case 'konsumen_ktp':
            case 'konsumen_npwp':
            case 'konsumen_data':
                $field = [
                    'konsumen_ktp'  => 'file_ktp',
                    'konsumen_npwp' => 'file_npwp',
                    'konsumen_data' => 'file_data_diri',
                ][$source];
                $row = $this->db->table('konsumen')->select("id_konsumen, {$field}")->where('id_konsumen', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->{$field}, basename((string) $row->{$field}), $this->sourceRoles[$source], $row);

            case 'si':
                $row = $this->db->table('si')->select('id, file')->where('id', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->file, basename((string) $row->file), $this->sourceRoles[$source], $row);

            case 'tiket_masalah':
                $row = $this->db->table('tiket_masalah_foto')->where('id', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->file_path, basename((string) $row->file_name), $this->sourceRoles[$source], $row);

            case 'bpb_file':
                $row = $this->db->table('bpb_files f')
                    ->select('f.*, b.status AS bpb_status, b.applicant_user_id')
                    ->join('bpb_requests b', 'b.id=f.bpb_id')
                    ->where('f.id', $id)->get()->getRow();
                $this->assertRow($row);
                $effectiveUserId = ($signedUserId !== null && $signedUserId > 0)
                    ? $signedUserId
                    : (function_exists('user_id') ? (int) user_id() : 0);
                if ($row->bpb_status === 'draft' && $effectiveUserId !== (int) $row->applicant_user_id) {
                    throw new RuntimeException('FORBIDDEN');
                }
                return $this->fileMeta($row->logical_path, $row->original_name, $this->sourceRoles[$source], $row);

            case 'kop_surat':
            case 'kopsurat':
                $row = $this->db->table('kopsurat')->where('id', $id)->get()->getRow();
                $this->assertRow($row);
                return $this->fileMeta($row->lokasi, basename((string) $row->lokasi), $this->sourceRoles['kop_surat'], $row);

            case 'profile_photo':
                $row = $this->db->table('users')->select('id, profile_photo')->where('id', $id)->get()->getRow();
                $this->assertRow($row);
                if (trim((string) ($row->profile_photo ?? '')) === '') {
                    throw new RuntimeException('NOT_FOUND');
                }
                return $this->fileMeta($row->profile_photo, basename((string) $row->profile_photo), $this->sourceRoles[$source], $row);
        }

        throw new RuntimeException('NOT_FOUND');
    }

    private function buildProduksiFileName(object $row): string
    {
        $ext = pathinfo((string) $row->file_name, PATHINFO_EXTENSION);

        $kavling = $row->id_kavling
            ? $this->db->table('kavling')
            ->select('jalan.nama_jalan, kavling.no_kavling')
            ->join('jalan', 'jalan.id_jalan = kavling.id_jalan')
            ->where('kavling.id_kavling', $row->id_kavling)
            ->get()->getRow()
            : null;

        if (!$kavling) {
            return $row->file_name;
        }

        $label = trim($kavling->nama_jalan . ' No ' . $kavling->no_kavling
            . (($row->file_keterangan ?? '') !== '' ? ' - ' . $row->file_keterangan : ''));

        $label = preg_replace('/[\\/:*?"<>|]/', '-', $label);

        return $label . ($ext !== '' ? '.' . $ext : '');
    }

    private function fileMeta(?string $logicalPath, ?string $fileName, array $roles, object $record): array
    {
        return [
            'logical_path' => $this->normalizeLogicalPath($logicalPath),
            'file_name'    => $fileName ?: basename((string) $logicalPath),
            'roles'        => $roles,
            'record'       => $record,
        ];
    }

    private function assertRow($row): void
    {
        if (!$row) {
            throw new RuntimeException('NOT_FOUND');
        }
    }

    private function findExistingPath(string $logicalPath): ?string
    {
        $logicalPath = $this->normalizeLogicalPath($logicalPath);
        $candidates = [
            $this->privatePath($logicalPath),
            FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $logicalPath),
            ROOTPATH . str_replace('/', DIRECTORY_SEPARATOR, $logicalPath),
        ];

        foreach ($candidates as $path) {
            if ($this->isInsideAllowedRoot($path) && is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    public function getUserRoles(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $rows = $this->db->table('auth_groups_users')
            ->select('group_id')
            ->where('user_id', $userId)
            ->get()
            ->getResultArray();

        return array_map('intval', array_column($rows, 'group_id'));
    }

    public function canAccessForUser(int $userId, array $allowedRoles): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $userRoles = $this->getUserRoles($userId);
        return count(array_intersect($userRoles, $allowedRoles)) > 0;
    }

    private function canAccess(array $allowedRoles): bool
    {
        if (!function_exists('logged_in') || !logged_in()) {
            return false;
        }

        $roles = user() ? array_map('intval', array_keys(user()->getRoles())) : [];
        return count(array_intersect($roles, $allowedRoles)) > 0;
    }

    private function detectMimeType(string $path): string
    {
        $file = new File($path);
        return $file->getMimeType() ?: 'application/octet-stream';
    }

    private function privateRoot(): string
    {
        return rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . self::PRIVATE_DIR;
    }

    private function isInsideAllowedRoot(string $path): bool
    {
        $fullPath = realpath($path) ?: $path;
        $allowedRoots = [
            realpath($this->privateRoot()) ?: $this->privateRoot(),
            realpath(FCPATH) ?: FCPATH,
            realpath(ROOTPATH . 'writable') ?: ROOTPATH . 'writable',
        ];

        foreach ($allowedRoots as $root) {
            if (str_starts_with($fullPath, rtrim($root, DIRECTORY_SEPARATOR))) {
                return true;
            }
        }

        return false;
    }

    private function encodePathToken(string $logicalPath): string
    {
        return rtrim(strtr(base64_encode($logicalPath), '+/', '-_'), '=');
    }

    private function decodePathToken(string $token): string
    {
        $decoded = base64_decode(strtr($token, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('INVALID_PATH');
        }

        return $this->normalizeLogicalPath($decoded);
    }
}

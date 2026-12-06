<?php

namespace App\Services\UserManagement;

use App\Repositories\UserManagement\KaryawanRepository;
use App\Repositories\UserManagement\PenggunaRepository;
use CodeIgniter\Database\BaseConnection;

class KaryawanService
{
    protected KaryawanRepository $karyawanRepo;
    protected PenggunaRepository $penggunaRepo;
    protected BaseConnection $db;
    protected $validation;

    public function __construct()
    {
        $this->karyawanRepo = new KaryawanRepository();
        $this->penggunaRepo = new PenggunaRepository();
        $this->db           = \Config\Database::connect();
        $this->validation   = \Config\Services::validation();
    }

    /**
     * Data untuk view master/karyawan.
     */
    public function getIndexData(): array
    {
        return [
            'divisi'     => $this->karyawanRepo->getDivisiList(),
            'level'      => $this->karyawanRepo->getLevelList(),
            'controller' => 'karyawan',
            'title'      => 'Karyawan',
        ];
    }

    /**
     * Metadata referensi dan hak akses untuk endpoint GET /api/karyawan/meta.
     */
    public function getMetaData(): array
    {
        return [
            'divisi_options' => $this->karyawanRepo->getNormalizedDivisiOptions(),
            'level_options'  => $this->karyawanRepo->getNormalizedLevelOptions(),
            'status_options' => [
                ['value' => 1, 'label' => 'Aktif'],
                ['value' => 0, 'label' => 'Tidak Aktif'],
            ],
            'permissions' => [
                'can_manage' => true,
            ],
        ];
    }

    /**
     * Daftar karyawan terpaginasi + filter untuk endpoint ?format=raw.
     */
    public function getRawList(array $params = []): array
    {
        $filters = [
            'search'    => trim((string) ($params['search'] ?? '')),
            'id_divisi' => $params['id_divisi'] ?? null,
            'id_level'  => $params['id_level'] ?? null,
            'status'    => $params['status'] ?? null,
        ];
        $page    = max(1, (int) ($params['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($params['per_page'] ?? 25)));

        return $this->karyawanRepo->getPaginatedRaw($filters, $page, $perPage);
    }

    /**
     * Mengambil dan memformat data untuk DataTables karyawan.
     */
    public function getDatatable(): array
    {
        $result = $this->karyawanRepo->getAll();
        $data   = [];

        foreach ($result as $key => $value) {
            $st = ((int) $value->status === 1) ? 1 : 0;

            $ops = '<div class="btn-group">';
            $ops .= ' <button type="button" class="btn btn-sm btn-info" onclick="edit(\'' . esc($value->nik, 'js') . '\')"><i class="fa fa-edit"></i></button>';

            if ($st === 1) {
                $status = '<span class="badge badge-pill badge-light-primary mr-1">Aktif</span>';
                $ops .= ' <button type="button" class="btn btn-sm btn-danger" onclick="remove(\'' . esc($value->nik, 'js') . '\', ' . $st . ')"><i class="fa fa-times"></i></button>';
            } else {
                $status = '<span class="badge badge-pill badge-light-warning mr-1">Tidak Aktif</span>';
                $ops .= ' <button type="button" class="btn btn-sm btn-success" onclick="remove(\'' . esc($value->nik, 'js') . '\', ' . $st . ')"><i class="fa fa-check"></i></button>';
            }
            $ops .= '</div>';

            $data[$key] = [
                $value->nik,
                $value->nama_karyawan,
                $value->divisi,
                $value->level,
                $status,
                $ops,
            ];
        }

        return [
            'data'  => $data,
            'token' => csrf_hash(),
        ];
    }

    /**
     * Mengambil data single karyawan by NIK.
     */
    public function getOne(string $nik): ?object
    {
        $karyawan = $this->karyawanRepo->findByNik($nik);
        if ($karyawan) {
            $karyawan->token = csrf_hash();
        }
        return $karyawan;
    }

    /**
     * Mengambil detail single karyawan terstruktur untuk endpoint ?format=raw.
     */
    public function getOneRaw(string $nik): ?array
    {
        $karyawan = $this->karyawanRepo->findDetailByNik($nik);
        if (! $karyawan) {
            return null;
        }

        return $this->karyawanRepo->formatRawRow($karyawan);
    }

    /**
     * Tambah karyawan baru.
     */
    public function addKaryawan(array $postData, bool $raw = false): array
    {
        $fields = $this->extractPayloadFields($postData);
        $errors = $this->validatePayload($fields, $raw);

        if ($errors !== []) {
            return $this->validationFailureResponse($errors, $raw);
        }

        $existing = $this->karyawanRepo->findByNik($fields['nik']);
        if ($existing) {
            return $this->validationFailureResponse(['nik' => 'NIK sudah digunakan'], $raw);
        }

        $dbFields = $this->normalizeDbFields($fields);
        $inserted = $this->karyawanRepo->insert($dbFields);

        if ($raw) {
            if (! $inserted) {
                return [
                    'success'  => false,
                    'status'   => 500,
                    'messages' => 'Gagal menambahkan data karyawan',
                ];
            }

            return [
                'success'  => true,
                'created'  => true,
                'messages' => 'Data karyawan berhasil ditambahkan',
                'data'     => $this->getOneRaw($dbFields['nik']),
            ];
        }

        return [
            'success'  => $inserted,
            'messages' => $inserted ? 'Data karyawan berhasil ditambahkan' : 'Gagal menambahkan data karyawan',
            'token'    => csrf_hash(),
        ];
    }

    /**
     * Edit karyawan dengan sinkronisasi atomik ke akun user (jika tertaut).
     */
    public function editKaryawan(array $postData, bool $raw = false): array
    {
        $nik = trim((string) ($postData['nik'] ?? ''));
        if ($nik === '') {
            if ($raw) {
                return $this->validationFailureResponse(['nik' => 'NIK tidak valid'], true);
            }

            return [
                'success'  => false,
                'messages' => 'NIK tidak valid',
                'token'    => csrf_hash(),
            ];
        }

        $karyawan = $this->karyawanRepo->findByNik($nik);
        if (!$karyawan) {
            if ($raw) {
                return [
                    'success'  => false,
                    'status'   => 404,
                    'messages' => 'Data karyawan tidak ditemukan',
                ];
            }

            return [
                'success'  => false,
                'messages' => 'Data karyawan tidak ditemukan',
                'token'    => csrf_hash(),
            ];
        }

        $fields        = $this->extractPayloadFields($postData);
        $fields['nik'] = $nik;
        $errors        = $this->validatePayload($fields, $raw);

        if ($errors !== []) {
            return $this->validationFailureResponse($errors, $raw);
        }

        $dbFields = $this->normalizeDbFields($fields);

        $this->db->transStart();
        try {
            $this->karyawanRepo->update($nik, $dbFields);

            // Sinkronisasi ke akun user jika karyawan sudah memiliki id_user
            if (!empty($karyawan->id_user)) {
                $userId = (int) $karyawan->id_user;
                $this->penggunaRepo->updateUser($userId, [
                    'name'       => $dbFields['nama_karyawan'],
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

                if (!empty($dbFields['id_divisi'])) {
                    $this->penggunaRepo->syncGroup($userId, (int) $dbFields['id_divisi']);
                }
                if (!empty($dbFields['id_level'])) {
                    $this->penggunaRepo->syncPermission($userId, (int) $dbFields['id_level']);
                }
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                if ($raw) {
                    return [
                        'success'  => false,
                        'status'   => 500,
                        'messages' => 'Gagal memperbarui karyawan (transaksi database gagal)',
                    ];
                }

                return [
                    'success'  => false,
                    'messages' => 'Gagal memperbarui karyawan (transaksi database gagal)',
                    'token'    => csrf_hash(),
                ];
            }

            if ($raw) {
                return [
                    'success'  => true,
                    'messages' => 'Data karyawan berhasil diperbarui',
                    'data'     => $this->getOneRaw($nik),
                ];
            }

            return [
                'success'  => true,
                'messages' => 'Data karyawan berhasil diperbarui',
                'token'    => csrf_hash(),
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            if ($raw) {
                return [
                    'success'  => false,
                    'status'   => 500,
                    'messages' => 'Terjadi kesalahan: ' . $e->getMessage(),
                ];
            }

            return [
                'success'  => false,
                'messages' => 'Terjadi kesalahan: ' . $e->getMessage(),
                'token'    => csrf_hash(),
            ];
        }
    }

    /**
     * Toggle status aktif/nonaktif karyawan.
     */
    public function toggleStatus(string $nik, ?int $currentStatus = null, bool $raw = false): array
    {
        $nik = trim($nik);
        if ($raw) {
            if ($nik === '') {
                return $this->validationFailureResponse(['nik' => 'NIK wajib diisi'], true);
            }

            $karyawan = $this->karyawanRepo->findByNik($nik);
            if (! $karyawan) {
                return [
                    'success'  => false,
                    'status'   => 404,
                    'messages' => 'Data karyawan tidak ditemukan',
                ];
            }

            $effectiveCurrent = $currentStatus !== null
                ? (((int) $currentStatus === 1) ? 1 : 0)
                : (((int) ($karyawan->status ?? 0) === 1) ? 1 : 0);
            $newStatus = ($effectiveCurrent === 1) ? 0 : 1;
            $updated   = $this->karyawanRepo->toggleStatus($nik, $newStatus);

            if (! $updated) {
                return [
                    'success'  => false,
                    'status'   => 500,
                    'messages' => 'Gagal mengubah status karyawan',
                ];
            }

            return [
                'success'  => true,
                'messages' => 'Status karyawan berhasil diubah',
                'data'     => $this->getOneRaw($nik),
            ];
        }

        $newStatus = (($currentStatus ?? 0) === 1) ? 0 : 1;
        $updated   = $this->karyawanRepo->toggleStatus($nik, $newStatus);

        return [
            'success'  => $updated,
            'messages' => $updated ? 'Status karyawan berhasil diubah' : 'Gagal mengubah status karyawan',
            'token'    => csrf_hash(),
        ];
    }

    private function extractPayloadFields(array $postData): array
    {
        return [
            'nik'           => trim((string) ($postData['nik'] ?? '')),
            'nama_karyawan' => trim((string) ($postData['nama_karyawan'] ?? '')),
            'id_divisi'     => ($postData['id_divisi'] ?? '') === '' ? null : $postData['id_divisi'],
            'id_level'      => ($postData['id_level'] ?? '') === '' ? null : $postData['id_level'],
            'status'        => ($postData['status'] ?? '') === '' ? 1 : $postData['status'],
        ];
    }

    private function validatePayload(array $fields, bool $raw): array
    {
        $this->validation->reset();
        $this->validation->setRules([
            'nik'           => ['label' => 'NIK', 'rules' => 'required|max_length[255]'],
            'nama_karyawan' => ['label' => 'Nama karyawan', 'rules' => 'required|max_length[255]'],
            'id_divisi'     => ['label' => 'Divisi', 'rules' => $raw ? 'permit_empty|is_natural_no_zero' : 'permit_empty|max_length[255]'],
            'id_level'      => ['label' => 'Level', 'rules' => $raw ? 'permit_empty|is_natural_no_zero' : 'permit_empty|max_length[255]'],
            'status'        => ['label' => 'Status', 'rules' => $raw ? 'permit_empty|in_list[0,1]' : 'permit_empty|max_length[255]'],
        ]);

        if (! $this->validation->run($fields)) {
            return $this->validation->getErrors();
        }

        return [];
    }

    private function normalizeDbFields(array $fields): array
    {
        return [
            'nik'           => $fields['nik'],
            'nama_karyawan' => $fields['nama_karyawan'],
            'id_divisi'     => $fields['id_divisi'] !== null ? (int) $fields['id_divisi'] : null,
            'id_level'      => $fields['id_level'] !== null ? (int) $fields['id_level'] : null,
            'status'        => ((int) $fields['status'] === 0) ? 0 : 1,
        ];
    }

    private function validationFailureResponse(array $errors, bool $raw): array
    {
        if ($raw) {
            return [
                'success'  => false,
                'status'   => 422,
                'messages' => 'Validasi data karyawan gagal.',
                'errors'   => $errors,
            ];
        }

        return [
            'success'  => false,
            'messages' => $errors,
            'token'    => csrf_hash(),
        ];
    }
}

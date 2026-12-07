<?php

namespace App\Services\UserManagement;

use App\Repositories\UserManagement\KaryawanRepository;
use App\Repositories\UserManagement\PenggunaRepository;
use CodeIgniter\Database\BaseConnection;
use Myth\Auth\Password;

class PenggunaService
{
    protected PenggunaRepository $penggunaRepo;
    protected KaryawanRepository $karyawanRepo;
    protected BaseConnection $db;
    protected $validation;

    public function __construct()
    {
        $this->penggunaRepo = new PenggunaRepository();
        $this->karyawanRepo = new KaryawanRepository();
        $this->db           = \Config\Database::connect();
        $this->validation   = \Config\Services::validation();
    }

    /**
     * Metadata referensi dan hak akses untuk endpoint GET /api/pengguna/meta.
     */
    public function getMetaData(?int $userId = null): array
    {
        $divisiOptions = $this->karyawanRepo->getNormalizedDivisiOptions();
        $levelOptions  = $this->karyawanRepo->getNormalizedLevelOptions();

        $divisiMap = [];
        foreach ($divisiOptions as $opt) {
            $divisiMap[(int) ($opt['id'] ?? 0)] = (string) ($opt['name'] ?? '');
        }

        $levelMap = [];
        foreach ($levelOptions as $opt) {
            $levelMap[(int) ($opt['id'] ?? 0)] = (string) ($opt['name'] ?? '');
        }

        $unlinked = array_values(array_map(static function (object $row) use ($divisiMap, $levelMap): array {
            $divisiId = ($row->id_divisi !== null && $row->id_divisi !== '') ? (int) $row->id_divisi : null;
            $levelId  = ($row->id_level !== null && $row->id_level !== '') ? (int) $row->id_level : null;
            $status   = ((int) ($row->status ?? 0) === 1) ? 1 : 0;

            return [
                'nik'           => (string) ($row->nik ?? ''),
                'nama_karyawan' => (string) ($row->nama_karyawan ?? ''),
                'id_divisi'     => $divisiId,
                'id_level'      => $levelId,
                'divisi'        => ($divisiId !== null && isset($divisiMap[$divisiId]) && $divisiMap[$divisiId] !== '') ? $divisiMap[$divisiId] : null,
                'level'         => ($levelId !== null && isset($levelMap[$levelId]) && $levelMap[$levelId] !== '') ? $levelMap[$levelId] : null,
                'status'        => $status,
                'status_label'  => $status === 1 ? 'Aktif' : 'Tidak Aktif',
            ];
        }, $this->karyawanRepo->getUnlinkedKaryawan()));

        $canManageDevices = false;
        if ($userId !== null && $userId > 0) {
            try {
                $canManageDevices = service('authorization')->hasPermission('auth.devices.manage', $userId) === true;
            } catch (\Throwable) {
                $canManageDevices = false;
            }
        }

        return [
            'unlinked_karyawan' => $unlinked,
            'divisi_options'    => $divisiOptions,
            'level_options'     => $levelOptions,
            'status_options'    => [
                ['value' => 1, 'label' => 'Aktif'],
                ['value' => 0, 'label' => 'Tidak Aktif'],
            ],
            'permissions' => [
                'can_manage'         => true,
                'can_manage_devices' => $canManageDevices,
            ],
        ];
    }

    /**
     * Daftar pengguna terpaginasi + filter aman untuk endpoint ?format=raw.
     */
    public function getRawList(array $params = []): array
    {
        $filters = [
            'search'    => trim((string) ($params['search'] ?? '')),
            'id_divisi' => $params['id_divisi'] ?? null,
            'id_level'  => $params['id_level'] ?? null,
            'active'    => $params['active'] ?? ($params['status'] ?? null),
        ];
        $page    = max(1, (int) ($params['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($params['per_page'] ?? 25)));

        return $this->penggunaRepo->getPaginatedRaw($filters, $page, $perPage);
    }

    /**
     * Data untuk view user/setuser.
     */
    public function getSetuserData(): array
    {
        return [
            'karyawan'   => $this->karyawanRepo->getUnlinkedKaryawan(),
            'controller' => 'pengguna',
            'title'      => 'Data Pengguna',
        ];
    }

    /**
     * Mengambil dan memformat data untuk DataTables.
     */
    public function getDatatable(): array
    {
        $users = $this->penggunaRepo->getAll();
        $data  = [];

        foreach ($users as $key => $value) {
            $st = ((int) $value->active === 1) ? 1 : 0;

            $ops = '<div class="btn-group">';
            $ops .= '<button type="button" class="btn btn-sm btn-warning" onclick="manageDevices(' . (int) $value->id . ')" title="Kelola sesi perangkat"><i class="fa fa-laptop"></i></button>';
            $ops .= ' <button type="button" class="btn btn-sm btn-info" onclick="edit(' . (int) $value->id . ')"><i class="fa fa-edit"></i></button>';

            if ($st === 1) {
                $status = '<span class="badge badge-pill badge-light-primary mr-1">Aktif</span>';
                $ops .= ' <button type="button" class="btn btn-sm btn-danger" onclick="remove(' . (int) $value->id . ', ' . $st . ', \'' . esc($value->username, 'js') . '\')"><i class="fa fa-times"></i></button>';
            } else {
                $status = '<span class="badge badge-pill badge-light-warning mr-1">Tidak Aktif</span>';
                $ops .= ' <button type="button" class="btn btn-sm btn-success" onclick="remove(' . (int) $value->id . ', ' . $st . ', \'' . esc($value->username, 'js') . '\')"><i class="fa fa-check"></i></button>';
            }
            $ops .= '</div>';

            $data[$key] = [
                $value->id,
                $value->username,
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
     * Mengambil detail single user.
     */
    public function getOne(int $id): ?object
    {
        $user = $this->penggunaRepo->findById($id);
        if ($user) {
            $user->token = csrf_hash();
        }
        return $user;
    }

    /**
     * Mengambil detail single user terstruktur dengan whitelist kolom aman untuk endpoint ?format=raw.
     */
    public function getOneRaw(int $id): ?array
    {
        $user = $this->penggunaRepo->findSafeById($id);
        if (! $user) {
            return null;
        }

        return $this->penggunaRepo->formatRawRow($user);
    }

    /**
     * Tambah user baru dengan transaksi atomik multi-tabel.
     */
    public function addUser(array $postData, bool $raw = false): array
    {
        $nik = trim((string) ($postData['nik'] ?? ''));
        if ($nik === '') {
            return $this->validationFailureResponse(['nik' => 'Pilih karyawan terlebih dahulu'], $raw);
        }

        $karyawan = $this->karyawanRepo->findByNik($nik);
        if (!$karyawan) {
            if ($raw) {
                return $this->validationFailureResponse(['nik' => 'Data karyawan tidak ditemukan'], true, 'Data karyawan tidak ditemukan');
            }

            return [
                'success'  => false,
                'messages' => 'Data karyawan tidak ditemukan',
                'token'    => csrf_hash(),
            ];
        }

        if (! empty($karyawan->id_user) && (int) $karyawan->id_user > 0) {
            return $this->validationFailureResponse(
                ['nik' => 'Karyawan sudah tertaut ke akun pengguna lain'],
                $raw,
                'Karyawan sudah tertaut ke akun pengguna lain.'
            );
        }

        $rules = [
            'username' => [
                'rules'  => 'required|min_length[4]|max_length[20]|is_unique[users.username]',
                'errors' => [
                    'required'  => 'Username harus diisi',
                    'min_length'=> 'Username minimal 4 karakter',
                    'max_length'=> 'Username maksimal 20 karakter',
                    'is_unique' => 'Username sudah digunakan sebelumnya',
                ],
            ],
            'email' => [
                'rules'  => $raw ? 'required|valid_email|is_unique[users.email]' : 'permit_empty|valid_email|is_unique[users.email]',
                'errors' => [
                    'required'    => 'Email harus diisi',
                    'valid_email' => 'Format email tidak valid',
                    'is_unique'   => 'Email sudah digunakan sebelumnya',
                ],
            ],
            'password' => [
                'rules'  => 'required|min_length[4]|max_length[50]',
                'errors' => [
                    'required'  => 'Password harus diisi',
                    'min_length'=> 'Password minimal 4 karakter',
                    'max_length'=> 'Password maksimal 50 karakter',
                ],
            ],
        ];

        if ($raw) {
            $rules['active'] = [
                'rules'  => 'permit_empty|in_list[0,1]',
                'errors' => [
                    'in_list' => 'Status aktif harus bernilai 0 atau 1',
                ],
            ];
        }

        $rawActive = $postData['active'] ?? 1;
        $fields = [
            'username'   => trim((string) ($postData['username'] ?? '')),
            'email'      => trim((string) ($postData['email'] ?? '')),
            'password'   => (string) ($postData['password'] ?? ''),
            'name'       => $karyawan->nama_karyawan ?? '',
            'active'     => $raw ? ($rawActive === '' ? 1 : $rawActive) : (int) $rawActive,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $this->validation->reset();
        $this->validation->setRules($rules);
        if (!$this->validation->run($fields)) {
            return $this->validationFailureResponse($this->validation->getErrors(), $raw);
        }

        $fields['active']        = ((int) $fields['active'] === 0) ? 0 : 1;
        $fields['password_hash'] = Password::hash($fields['password']);
        unset($fields['password']);

        // Transaksi Atomik Multi-Tabel
        $this->db->transStart();
        try {
            $userId = $this->penggunaRepo->insertUser($fields);
            if ($userId <= 0) {
                $modelErrors = $this->penggunaRepo->getLastErrors();
                $this->db->transRollback();
                if ($modelErrors !== []) {
                    return $this->validationFailureResponse($modelErrors, $raw);
                }

                return $this->failureResponse('Gagal menyimpan data pengguna', 500, $raw);
            }

            $this->karyawanRepo->linkUser($nik, $userId);

            if (!empty($karyawan->id_divisi)) {
                $this->penggunaRepo->syncGroup($userId, (int) $karyawan->id_divisi);
            }
            if (!empty($karyawan->id_level)) {
                $this->penggunaRepo->syncPermission($userId, (int) $karyawan->id_level);
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return $this->failureResponse('Gagal menyimpan data pengguna (transaksi database gagal)', 500, $raw);
            }

            if ($raw) {
                return [
                    'success'  => true,
                    'created'  => true,
                    'messages' => 'Data pengguna berhasil ditambahkan',
                    'data'     => $this->getOneRaw($userId),
                ];
            }

            return [
                'success'  => true,
                'messages' => 'Data pengguna berhasil ditambahkan',
                'token'    => csrf_hash(),
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->failureResponse('Terjadi kesalahan: ' . $e->getMessage(), 500, $raw);
        }
    }

    /**
     * Edit user dengan transaksi atomik multi-tabel.
     */
    public function editUser(array $postData, bool $raw = false): array
    {
        $id = (int) ($postData['id'] ?? $postData['id_user'] ?? 0);
        if ($id <= 0) {
            if ($raw) {
                return $this->validationFailureResponse(['id' => 'ID pengguna tidak valid'], true, 'ID pengguna tidak valid');
            }

            return [
                'success'  => false,
                'messages' => 'ID pengguna tidak valid',
                'token'    => csrf_hash(),
            ];
        }

        $currentUser = $this->penggunaRepo->findRawUser($id);
        if (!$currentUser) {
            if ($raw) {
                return [
                    'success'  => false,
                    'status'   => 404,
                    'messages' => 'Pengguna tidak ditemukan',
                ];
            }

            return [
                'success'  => false,
                'messages' => 'Pengguna tidak ditemukan',
                'token'    => csrf_hash(),
            ];
        }

        $hasUsername = array_key_exists('username', $postData);
        $hasEmail    = array_key_exists('email', $postData);
        $hasActive   = array_key_exists('active', $postData) && $postData['active'] !== '' && $postData['active'] !== null;

        $username = trim((string) ($postData['username'] ?? ''));
        $email    = trim((string) ($postData['email'] ?? ''));
        $password = (string) ($postData['password'] ?? '');

        $fields = [
            'active'     => $raw
                ? ($hasActive ? $postData['active'] : (((int) ($currentUser->active ?? 1) === 1) ? 1 : 0))
                : (int) ($postData['active'] ?? 1),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $rules = [
            'id' => ['rules' => 'required|integer'],
        ];

        if ($raw && $hasActive) {
            $rules['active'] = [
                'rules'  => 'in_list[0,1]',
                'errors' => [
                    'in_list' => 'Status aktif harus bernilai 0 atau 1',
                ],
            ];
        }

        if (($raw && $hasUsername && $username === '') || ($username !== '' && $username !== $currentUser->username)) {
            $fields['username'] = $username;
            $rules['username']  = [
                'rules'  => "required|min_length[4]|max_length[20]|is_unique[users.username,id,{$id}]",
                'errors' => [
                    'required'  => 'Username harus diisi',
                    'min_length'=> 'Username minimal 4 karakter',
                    'max_length'=> 'Username maksimal 20 karakter',
                    'is_unique' => 'Username sudah digunakan sebelumnya',
                ],
            ];
        }

        if (($raw && $hasEmail && $email === '') || ($email !== '' && $email !== $currentUser->email)) {
            $fields['email'] = $email;
            $rules['email']  = [
                'rules'  => "required|valid_email|is_unique[users.email,id,{$id}]",
                'errors' => [
                    'required'   => 'Email harus diisi',
                    'valid_email'=> 'Format email tidak valid',
                    'is_unique'  => 'Email sudah digunakan sebelumnya',
                ],
            ];
        }

        if ($password !== '') {
            $fields['password'] = $password;
            $rules['password']  = [
                'rules'  => 'min_length[4]|max_length[50]',
                'errors' => [
                    'min_length'=> 'Password minimal 4 karakter',
                    'max_length'=> 'Password maksimal 50 karakter',
                ],
            ];
        }

        $dataToValidate = array_merge(['id' => $id], $fields);
        $this->validation->reset();
        $this->validation->setRules($rules);
        if (!$this->validation->run($dataToValidate)) {
            return $this->validationFailureResponse($this->validation->getErrors(), $raw);
        }

        $fields['active'] = ((int) $fields['active'] === 0) ? 0 : 1;
        if ($password !== '') {
            $fields['password_hash'] = Password::hash($password);
            unset($fields['password']);
        }

        $nik = trim((string) ($postData['nik'] ?? ''));
        $karyawan = null;
        if ($nik !== '') {
            $candidate = $this->karyawanRepo->findByNik($nik);
            if ($candidate && (empty($candidate->id_user) || (int) $candidate->id_user === $id)) {
                $karyawan = $candidate;
            }
        }
        if (! $karyawan) {
            $karyawan = $this->karyawanRepo->findByUserId($id);
        }
        if ($karyawan && !empty($karyawan->nama_karyawan)) {
            $fields['name'] = $karyawan->nama_karyawan;
        }

        $this->db->transStart();
        try {
            $updated = $this->penggunaRepo->updateUser($id, $fields);
            if (! $updated) {
                $modelErrors = $this->penggunaRepo->getLastErrors();
                $this->db->transRollback();
                if ($modelErrors !== []) {
                    return $this->validationFailureResponse($modelErrors, $raw);
                }

                return $this->failureResponse('Gagal memperbarui pengguna', 500, $raw);
            }

            if ($karyawan) {
                if (!empty($karyawan->id_divisi)) {
                    $this->penggunaRepo->syncGroup($id, (int) $karyawan->id_divisi);
                }
                if (!empty($karyawan->id_level)) {
                    $this->penggunaRepo->syncPermission($id, (int) $karyawan->id_level);
                }
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return $this->failureResponse('Gagal memperbarui pengguna (transaksi database gagal)', 500, $raw);
            }

            if ($raw) {
                return [
                    'success'  => true,
                    'messages' => 'Data pengguna berhasil diperbarui',
                    'data'     => $this->getOneRaw($id),
                ];
            }

            return [
                'success'  => true,
                'messages' => 'Data pengguna berhasil diperbarui',
                'token'    => csrf_hash(),
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->failureResponse('Terjadi kesalahan: ' . $e->getMessage(), 500, $raw);
        }
    }

    /**
     * Mengubah status aktif/nonaktif user.
     */
    public function toggleStatus(int $id, ?int $currentStatus = null, bool $raw = false): array
    {
        if ($raw) {
            if ($id <= 0) {
                return $this->validationFailureResponse(['id' => 'ID pengguna wajib diisi'], true, 'ID pengguna wajib diisi');
            }

            $user = $this->penggunaRepo->findSafeById($id);
            if (! $user) {
                return [
                    'success'  => false,
                    'status'   => 404,
                    'messages' => 'Pengguna tidak ditemukan',
                ];
            }

            $effectiveCurrent = $currentStatus !== null
                ? (((int) $currentStatus === 1) ? 1 : 0)
                : (((int) ($user->active ?? 0) === 1) ? 1 : 0);
            $newStatus = ($effectiveCurrent === 1) ? 0 : 1;
            $updated   = $this->penggunaRepo->toggleActive($id, $newStatus);

            if (! $updated) {
                return $this->failureResponse('Gagal mengubah status pengguna', 500, true);
            }

            return [
                'success'  => true,
                'messages' => $newStatus === 1 ? 'Pengguna berhasil diaktifkan' : 'Pengguna berhasil dinonaktifkan',
                'data'     => $this->getOneRaw($id),
            ];
        }

        $newStatus = (($currentStatus ?? 0) === 1) ? 0 : 1;
        $updated   = $this->penggunaRepo->toggleActive($id, $newStatus);

        return [
            'success'  => $updated,
            'messages' => $updated ? 'Status pengguna berhasil diubah' : 'Gagal mengubah status pengguna',
            'token'    => csrf_hash(),
        ];
    }

    private function validationFailureResponse(array $errors, bool $raw, string $message = 'Validasi data pengguna gagal.'): array
    {
        if ($raw) {
            return [
                'success'  => false,
                'status'   => 422,
                'messages' => $message,
                'errors'   => $errors,
            ];
        }

        return [
            'success'  => false,
            'messages' => $errors,
            'token'    => csrf_hash(),
        ];
    }

    private function failureResponse(string $message, int $status, bool $raw): array
    {
        if ($raw) {
            return [
                'success'  => false,
                'status'   => $status,
                'messages' => $message,
            ];
        }

        return [
            'success'  => false,
            'messages' => $message,
            'token'    => csrf_hash(),
        ];
    }
}

<?php

namespace App\Services\Keuangan;

use App\Models\KeuanganModel;
use CodeIgniter\Database\BaseConnection;
use App\Repositories\Keuangan\KeuanganRepository;
use App\Repositories\Keuangan\LogPembayaranRepository;
use App\Repositories\Keuangan\LogPembayaranTagihanRepository;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Mkdt\MkdtSettlementService;
use App\Repositories\Transaksi\KavlingRepository;
use App\Repositories\Transaksi\HargaJualRepository;
use App\Repositories\Transaksi\TransaksiRepository;
use App\Repositories\Keuangan\SpptbRepository;
use App\Services\Mkdt\KonsumenService;
use App\Services\StorageService;
use App\Services\Transaksi\TransaksiService;
use App\Models\MkdtModel;
use Hermawan\DataTables\DataTable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use App\Services\Bpb\ProfileSignatureService;
use App\Services\Bpb\BpbFileService;
use Myth\Auth\Password;


class KeuanganService
{
    protected $model;
    protected $keuRepo;
    protected $pembayaranRepo;
    protected $db;
    protected $mkdtModel;
    protected $notif;
    protected MkdtSettlementService $settlementService;
    protected SpptbRepository $spptbRepo;
    protected KonsumenService $konsumenService;
    protected StorageService $storageService;
    protected BookingPaymentService $bookingService;
    protected TagihanAllocationService $tagihanAllocationService;
    protected ?TransaksiService $mkdtService = null;

    public function __construct(?BaseConnection $db = null, ?KeuanganRepository $keuRepo = null)
    {
        $this->db = $db ?? \Config\Database::connect();
        $this->model = $db !== null ? new KeuanganModel($this->db) : model(KeuanganModel::class);
        $this->pembayaranRepo = new LogPembayaranRepository($this->db);
        // $this->mkdtService = new TransaksiService();
        $this->mkdtModel = new MkdtModel($this->db);
        $this->keuRepo = $keuRepo ?? new KeuanganRepository($this->db);
        $this->settlementService = new MkdtSettlementService($this->db);
        $this->spptbRepo = new SpptbRepository($this->db);
        $this->konsumenService = new KonsumenService();
        $this->storageService = new StorageService();
        $this->bookingService = new BookingPaymentService($this->db);
        $this->tagihanAllocationService = new TagihanAllocationService($this->db);

        $this->notif = new NotifikasiService();
    }

    protected function getTagihanAllocationService(): TagihanAllocationService
    {
        if (! isset($this->tagihanAllocationService)) {
            $this->tagihanAllocationService = new TagihanAllocationService($this->db);
        }

        return $this->tagihanAllocationService;
    }

    protected function getLogPembayaranTagihanRepo(): LogPembayaranTagihanRepository
    {
        return new LogPembayaranTagihanRepository($this->db);
    }

    /**
     * Hitung nominal_terbayar, sisa_tagihan, status_bayar, dan sudah_dibayar secara konsisten.
     *
     * @return array{nominal_terbayar: float, sisa_tagihan: float, status_bayar: string, sudah_dibayar: int}
     */
    private function computeTagihanBalance(float $nominal, int $isVoid, int $rawSudahDibayar, float $paid): array
    {
        $nominal = round($nominal, 2);
        $nominalTerbayar = $isVoid === 1 ? 0.0 : round($paid, 2);
        $sisaTagihan = $isVoid === 1 ? 0.0 : round(max(0.0, $nominal - $nominalTerbayar), 2);
        $sudahDibayar = ($isVoid === 0 && $nominal > 0 && $nominalTerbayar >= $nominal - 0.01)
            ? 1
            : $rawSudahDibayar;

        if ($isVoid === 1) {
            $statusBayar = 'void';
        } elseif ($sisaTagihan <= 0.01 || ($nominal > 0 && $nominalTerbayar >= $nominal - 0.01)) {
            $statusBayar = 'lunas';
        } elseif ($nominalTerbayar > 0.009) {
            $statusBayar = 'parsial';
        } else {
            $statusBayar = 'belum';
        }

        return [
            'nominal_terbayar' => $nominalTerbayar,
            'sisa_tagihan'     => $sisaTagihan,
            'status_bayar'     => $statusBayar,
            'sudah_dibayar'    => $sudahDibayar,
        ];
    }

    public function simpanIsiTagihan($request, int $actorId): array
    {
        $response = [
            'token' => csrf_hash(),
            'success' => false,
            'messages' => 'Terjadi kesalahan saat melakukan perubahan data',
        ];

        $idMkdt = (int) $request->getPost('mk-id_mkdt');
        if ($idMkdt <= 0) {
            $response['messages'] = 'Data MKDT tidak valid';
            return $response;
        }

        $existing = $this->db->table('keuangan')
            ->where('id_mkdt', $idMkdt)
            ->get()
            ->getResult();

        if ($this->hasPaidTagihan($idMkdt, $existing)) {
            $response['messages'] = 'Sudah ada pembayaran. Tidak bisa merubah detail biaya/tagihan';
            return $response;
        }

        $db = $this->db;
        $db->transException(true);

        try {
            $db->transStart();

            if (! $this->mkdtModel->update($idMkdt, $this->buildMkdtTagihanPayload($request))) {
                throw new \RuntimeException('Gagal memperbarui detail biaya');
            }

            if ($this->hasRequestArray($request, 'berita_acara')) {
                $this->syncTagihanStatus($idMkdt, 'UM', $this->buildTagihanRows($request, '', 'UM'), $actorId);
            }

            if ($this->hasRequestArray($request, 'berita_acara_bb')) {
                $this->syncTagihanStatus($idMkdt, 'BB', $this->buildTagihanRows($request, '_bb', 'BB'), $actorId);
            }

            $this->getTagihanAllocationService()->syncSudahDibayar($idMkdt);
            $this->settlementService->synchronize($idMkdt);

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal');
            }

            return [
                'token' => csrf_hash(),
                'success' => true,
                'messages' => 'Data berhasil diperbaharui',
            ];
        } catch (\Throwable $e) {
            try {
                $db->transRollback();
            } catch (\Throwable $rollback) {
            }

            log_message('error', '[KeuanganService::simpanIsiTagihan] {message}', ['message' => $e->getMessage()]);
            $response['messages'] = 'Gagal menyimpan data: ' . $e->getMessage();
            return $response;
        }
    }

    public function simpanDanaAkad($request, int $actorId): array
    {
        $response = [
            'token' => csrf_hash(),
            'success' => false,
            'messages' => 'Terjadi kesalahan saat melakukan perubahan data',
        ];

        $idMkdt = (int) $request->getVar('id_mkdt');
        $idKavling = (int) $request->getVar('id_kavling');
        $idDajam = $request->getVar('id_dajam');

        if ($idMkdt <= 0 || $idKavling <= 0 || ! is_array($idDajam)) {
            $response['messages'] = 'Data dana akad tidak lengkap';
            return $response;
        }

        $db = $this->db;
        $db->transException(true);

        try {
            $db->transStart();

            if (! $this->mkdtModel->update($idMkdt, ['dajam_selesai' => $request->getVar('dajam_selesai') ? 1 : 0])) {
                throw new \RuntimeException('Gagal memperbarui status dana akad');
            }

            foreach ($idDajam as $key => $row) {
                if (! is_array($row)) {
                    continue;
                }

                $payload = [
                    'id_kavling' => $idKavling,
                    'id_list_dajam' => $row['id_list_dajam'] ?? null,
                    'nominal' => $this->num($row['nominal'] ?? 0),
                ];

                if (! empty($row['sudah_cair'])) {
                    $payload += [
                        'sudah_cair' => 1,
                        'tgl_cair' => $row['tgl_cair'] ?? null,
                        'keterangan' => $row['keterangan'] ?? null,
                        'cair_oleh' => $actorId,
                        'cair_created_at' => date('Y-m-d H:i:s'),
                        'nominal_cair' => $this->num($row['nominal_cair'] ?? 0),
                    ];
                } else {
                    $payload += [
                        'sudah_cair' => 0,
                        'tgl_cair' => null,
                        'keterangan' => null,
                        'cair_oleh' => null,
                        'cair_created_at' => null,
                        'nominal_cair' => null,
                    ];
                }

                if (strpos((string) $key, 'n') === false) {
                    $payload['id'] = $key;
                    $payload['edit_by'] = $actorId;
                    $payload['updated_at'] = date('Y-m-d H:i:s');
                    $saved = $db->table('dana_akad')->where('id', $key)->update($payload);
                } else {
                    $payload['id'] = null;
                    $payload['add_by'] = $actorId;
                    $payload['created_at'] = date('Y-m-d H:i:s');
                    $saved = $db->table('dana_akad')->insert($payload);
                }

                if (! $saved) {
                    throw new \RuntimeException('Gagal menyimpan detail dana akad');
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal');
            }

            return [
                'token' => csrf_hash(),
                'success' => true,
                'messages' => 'Data berhasil diperbaharui',
            ];
        } catch (\Throwable $e) {
            try {
                $db->transRollback();
            } catch (\Throwable $rollback) {
            }

            log_message('error', '[KeuanganService::simpanDanaAkad] {message}', ['message' => $e->getMessage()]);
            $response['messages'] = 'Gagal menyimpan dana akad: ' . $e->getMessage();
            return $response;
        }
    }

    public function simpanInvoice($request, int $actorId): array
    {
        $response = [
            'token' => csrf_hash(),
            'success' => false,
            'messages' => 'Terjadi kesalahan saat menyimpan invoice',
        ];

        if (! $request->getVar('no_inv') || ! $request->getVar('id_mkdt') || ! $request->getVar('id_konsumen') || ! $request->getVar('id_kavling')) {
            $response['messages'] = 'Data invoice tidak lengkap';
            return $response;
        }

        $db = $this->db;
        $db->transException(true);

        try {
            $db->transStart();

            $saved = $db->table('invoice_log')->insert([
                'no_inv' => $request->getVar('no_inv'),
                'id_mkdt' => $request->getVar('id_mkdt'),
                'id_konsumen' => $request->getVar('id_konsumen'),
                'id_kavling' => $request->getVar('id_kavling'),
                'id_kopsurat' => $request->getVar('id_kopsurat'),
                'tanggal_invoice' => $request->getVar('tanggal_invoice'),
                'tanggal_jatuh_tempo' => $request->getVar('tanggal_jatuh_tempo'),
                'tagihan' => $request->getVar('tagihan'),
                'terms' => $request->getVar('terms'),
                'add_by' => $actorId,
                'date_add' => date('Y-m-d H:i:s'),
            ]);

            if (! $saved) {
                throw new \RuntimeException('Gagal menambahkan invoice');
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal');
            }

            return [
                'token' => csrf_hash(),
                'success' => true,
                'messages' => 'Data berhasil ditambahkan',
            ];
        } catch (\Throwable $e) {
            try {
                $db->transRollback();
            } catch (\Throwable $rollback) {
            }

            log_message('error', '[KeuanganService::simpanInvoice] {message}', ['message' => $e->getMessage()]);
            $response['messages'] = 'Gagal menyimpan invoice: ' . $e->getMessage();
            return $response;
        }
    }

    public function updateSudahDibayar($request): array
    {
        $response = [
            'token' => csrf_hash(),
            'success' => false,
            'messages' => 'Terjadi kesalahan saat melakukan perubahan data',
        ];

        $idKeuangan = (int) $request->getVar('id_keuangan');
        if ($idKeuangan <= 0) {
            $response['messages'] = 'Data tagihan tidak valid';
            return $response;
        }

        $db = $this->db;
        $db->transException(true);

        try {
            $db->transStart();

            if (! $this->model->update($idKeuangan, ['sudah_dibayar' => $request->getVar('sb') ? 1 : 0])) {
                throw new \RuntimeException('Gagal memperbarui status tagihan');
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal');
            }

            return [
                'token' => csrf_hash(),
                'success' => true,
                'messages' => 'Data berhasil diperbaharui',
            ];
        } catch (\Throwable $e) {
            try {
                $db->transRollback();
            } catch (\Throwable $rollback) {
            }

            log_message('error', '[KeuanganService::updateSudahDibayar] {message}', ['message' => $e->getMessage()]);
            $response['messages'] = 'Gagal memperbarui status tagihan: ' . $e->getMessage();
            return $response;
        }
    }

    /**
     * Sinkronisasi tagihan UM & BB:
     * - Update jika id_keuangan ada
     * - Insert jika id_keuangan kosong
     * - Hapus yang tidak lagi dikirim
     */
    public function syncTagihan(int $idMkdt, array $um, int $actorId): void
    {
        // Ambil existing ids di DB (kecualikan yang sudah di-void supaya tidak ikut ter-hard-delete karena tidak dikirim ulang)
        $existing = $this->db->table('keuangan')->select('id_keuangan')->where('id_mkdt', $idMkdt)->where('is_void', 0)->get()->getResultArray();
        $existingIds = array_map(fn($r) => (int) $r['id_keuangan'], $existing);

        $incomingIds = [];

        // UM
        $lenUM = max(count($um['berita_acara']), count($um['jatuh_tempo_tgl']), count($um['nominal']));
        $x = 1;
        for ($i = 0; $i < $lenUM; $i++) {
            $angsuran = $um['berita_acara'][$i];

            if ($angsuran === "Angsuran") {
                $angsuran = "Angsuran {$x}";
                $x++;
            }
            $payload = [
                'berita_acara' => $angsuran,
                'jatuh_tempo_tgl' => $um['jatuh_tempo_tgl'][$i] ?? null,
                'nominal' => $this->num($um['nominal'][$i] ?? null),
                'status' => 'UM',
                'id_mkdt' => $idMkdt,
            ];
            $id = (int) ($um['id_keuangan'][$i] ?? 0);

            // var_dump($payload);die();

            if ($id > 0) {
                $payload['edit_by'] = $actorId;
                $this->model->update($id, $payload);
                $incomingIds[] = $id;
            } else {
                $payload['add_by'] = $actorId;
                $payload['edit_by'] = $actorId;
                $this->model->insert($payload);
                $incomingIds[] = (int) $this->model->getInsertID();
            }
        }

        // BB
        // $lenBB = max(count($bb['berita_acara']), count($bb['jatuh_tempo_tgl']), count($bb['nominal']));
        // for ($i=0; $i<$lenBB; $i++) {
        //     $payload = [
        //         'berita_acara'   => $bb['berita_acara'][$i] ?? null,
        //         'jatuh_tempo_tgl'=> $bb['jatuh_tempo_tgl'][$i] ?? null,
        //         'nominal'        => $this->num($bb['nominal'][$i] ?? null),
        //         'status'         => 'BB',
        //         'id_mkdt'        => $idMkdt,
        //     ];
        //     $id = (int) ($bb['id_keuangan'][$i] ?? 0);

        //     if ($id > 0) {
        //         $payload['edit_by'] = $actorId;
        //         $this->model->update($id, $payload);
        //         $incomingIds[] = $id;
        //     } else {
        //         $payload['add_by']  = $actorId;
        //         $payload['edit_by'] = $actorId;
        //         $this->model->insert($payload);
        //         $incomingIds[] = (int) $this->model->getInsertID();
        //     }
        // }

        // Hapus yang tidak dikirim lagi
        $toDelete = array_diff($existingIds, $incomingIds);
        if (!empty($toDelete)) {
            foreach ($toDelete as $deleteId) {
                $this->getTagihanAllocationService()->assertKeuanganMutable((int) $deleteId);
            }
            $this->model->whereIn('id_keuangan', $toDelete)->delete();
        }

        $this->getTagihanAllocationService()->syncSudahDibayar($idMkdt);
        $this->settlementService->synchronize($idMkdt);
    }

    public function synchronizeLunasStatus(int $idMkdt): array
    {
        return $this->settlementService->synchronize($idMkdt);
    }
    public function getListTagihan($request, $status = null)
    {
        $status = $status ?? "Booking";
        $builder = $this->keuRepo->getBelumLunasQuery($status);
        $id_proyek = resolve_active_proyek_id($request->getVar('id_proyek'));
        if ($id_proyek)
            $builder->where('p.id_proyek', $id_proyek);
        if ($request->getVar('id_cluster'))
            $builder->where('cl.id_cluster', $request->getVar('id_cluster'));
        if ($request->getVar('id_jalan'))
            $builder->where('j.id_jalan', $request->getVar('id_jalan'));

        $isKpr = $request->getVar('is_kpr');
        if ($isKpr !== null && $isKpr !== '') {
            $builder->where('m.is_kpr', $isKpr);
        }

        $bookingRange = $request->getVar('booking_tgl_range');
        if (!empty($bookingRange)) {
            $dates = explode(' to ', $bookingRange);
            if (count($dates) === 2) {
                $builder->where('m.booking_tgl >=', $dates[0]);
                $builder->where('m.booking_tgl <=', $dates[1]);
            } else if (count($dates) === 1) {
                $builder->where('m.booking_tgl', $dates[0]);
            }
        }

        $jatuhTempoRange = $request->getVar('jatuh_tempo_tgl_range');
        if (!empty($jatuhTempoRange)) {
            $dates = explode(' to ', $jatuhTempoRange);
            if (count($dates) === 2) {
                $builder->where('keuangan.jatuh_tempo_tgl >=', $dates[0]);
                $builder->where('keuangan.jatuh_tempo_tgl <=', $dates[1]);
            } else if (count($dates) === 1) {
                $builder->where('keuangan.jatuh_tempo_tgl', $dates[0]);
            }
        }


        $this->ensureDataTableRequestDefaults($request);

        return DataTable::of($builder)
            ->addSearchableColumns('nama_konsumen', 'no_kavling')
            ->add('Aksi', function ($value) {
                if (function_exists('in_groups') && !in_groups(['1', '3'])) {
                    return '-';
                }
                $sh = json_encode([
                    'data' => [
                        'id_mkdt' => $value->id_mkdt,
                        'nama_proyek' => $value->nama_proyek,
                        'nama_jalan' => $value->nama_jalan,
                        'no_kavling' => $value->no_kavling,
                    ],
                    'data2' => [
                        'no_tipe_rumah' => $value->no_tipe_rumah,
                        'tipe_rumah' => $value->id_tipe,
                    ]
                ]);
                return '<button class="btn btn-outline-primary btn-sm" onclick="open_keuangan(' .  htmlspecialchars($sh, ENT_QUOTES, 'UTF-8') . ', 3, 0)"><i class="fas fa-receipt"></i> Bayar</button>';
            }, 'first')
            ->addNumbering('no')
            ->edit('booking_tgl', function ($value) {
                return $this->format_tgl($value->booking_tgl);
            })
            ->edit('jatuh_tempo_tgl', function ($value) {
                return $this->format_tgl($value->jatuh_tempo_tgl);
            })
            ->edit('is_kpr', function ($value) {
                return $this->is_active($value->is_kpr, 'KPR', 'TUNAI');
            })
            ->edit('nominal', function ($v) {
                return number_format($v->nominal);
            })
            ->edit('total_tagihan', function ($v) {
                return number_format($v->um + $v->adm + $v->bb);
            })
            ->edit('sudah_bayar', function ($v) {
                return number_format($v->total_um + $v->total_adm + $v->total_bb);
            })
            ->edit('sisa_tagihan', function ($v) {
                $tot = $v->um + $v->adm + $v->bb;
                $sb = $v->total_um + $v->total_adm + $v->total_bb;
                return number_format($tot - $sb);
            })
            // ->edit('action', function ($value) {
            //     return '
            //     <div class="btn-group">
            //     <button class="btn btn-primary btn-sm" onclick="openDetail(' . $value->id_mkdt . ')"><i class="fa fa-eye"></i></button>
            //     <button class="btn btn-warning btn-sm" onclick="openEdit(' . $value->id_mkdt . ')"><i class="fa fa-edit"></i></button>
            //     </div>';
            // })
            ->toJson();
    }
    
    public function getListTagihanJatuhTempoGrouped($request)
    {
        $builder = $this->keuRepo->getBelumLunasGroupedQuery();
        
        $today = date('Y-m-d');
        $builder->where('keu_agg.jatuh_tempo_tgl <=', $today);

        $id_proyek = resolve_active_proyek_id($request->getVar('id_proyek'));
        if ($id_proyek)
            $builder->where('p.id_proyek', $id_proyek);
        if ($request->getVar('id_cluster'))
            $builder->where('cl.id_cluster', $request->getVar('id_cluster'));
        if ($request->getVar('id_jalan'))
            $builder->where('j.id_jalan', $request->getVar('id_jalan'));

        $isKpr = $request->getVar('is_kpr');
        if ($isKpr !== null && $isKpr !== '') {
            $builder->where('m.is_kpr', $isKpr);
        }

        $bookingRange = $request->getVar('booking_tgl_range');
        if (!empty($bookingRange)) {
            $dates = explode(' to ', $bookingRange);
            if (count($dates) === 2) {
                $builder->where('m.booking_tgl >=', $dates[0]);
                $builder->where('m.booking_tgl <=', $dates[1]);
            } else if (count($dates) === 1) {
                $builder->where('m.booking_tgl', $dates[0]);
            }
        }

        $jatuhTempoRange = $request->getVar('jatuh_tempo_tgl_range');
        if (!empty($jatuhTempoRange)) {
            $dates = explode(' to ', $jatuhTempoRange);
            if (count($dates) === 2) {
                $builder->where('keu_agg.jatuh_tempo_tgl >=', $dates[0]);
                $builder->where('keu_agg.jatuh_tempo_tgl <=', $dates[1]);
            } else if (count($dates) === 1) {
                $builder->where('keu_agg.jatuh_tempo_tgl', $dates[0]);
            }
        }

        $this->ensureDataTableRequestDefaults($request);

        return DataTable::of($builder)
            ->setSearchableColumns(['c.nama_konsumen', 'k.no_kavling', 'j.nama_jalan'])
            ->add('Aksi', function ($value) {
                if (function_exists('in_groups') && !in_groups(['1', '3'])) {
                    return '-';
                }
                $sh = json_encode([
                    'data' => [
                        'id_mkdt'     => $value->id_mkdt,
                        'nama_proyek' => $value->nama_proyek,
                        'nama_jalan'  => $value->nama_jalan,
                        'no_kavling'  => $value->no_kavling,
                    ],
                    'data2' => [
                        'no_tipe_rumah' => $value->no_tipe_rumah,
                        'tipe_rumah'    => $value->tipe_pricelist,
                    ]
                ]);
                return '<button type="button" class="btn btn-primary btn-sm" onclick="open_keuangan(' . htmlspecialchars($sh, ENT_QUOTES, 'UTF-8') . ', 3, 0)"><i class="fas fa-receipt mr-25"></i> Bayar</button>';
            }, 'first')
            ->addNumbering('no')
            ->edit('booking_tgl', function ($value) {
                return $this->format_tgl($value->booking_tgl);
            })
            // NOTE: Do NOT edit jatuh_tempo_tgl here so the frontend can parse Y-m-d
            ->edit('is_kpr', function ($value) {
                return $this->is_active($value->is_kpr, 'KPR', 'TUNAI');
            })
            ->edit('total_tagihan', function ($v) {
                return number_format((float) $v->total_tagihan);
            })
            ->edit('sudah_bayar', function ($v) {
                return number_format((float) $v->sudah_bayar);
            })
            ->edit('sisa_tagihan', function ($v) {
                $value = number_format((float) $v->sisa_tagihan);
                if ((int) ($v->perlu_rekonsiliasi ?? 0) === 1) {
                    $value .= ' <span class="badge badge-warning">Perlu rekonsiliasi</span>';
                }
                return $value;
            })
            ->toJson(true);
    }

    public function getListTagihanGrouped($request)
    {
        $status_lunas = $request->getVar('status_lunas');
        
        if ($status_lunas === 'all') {
            $builder = $this->keuRepo->getAllGroupedQuery();
        } else if ($status_lunas === 'jatuh_tempo') {
            $builder = $this->keuRepo->getBelumLunasGroupedQuery();
            $builder->where('keu_agg.jatuh_tempo_tgl <=', date('Y-m-d'));
        } else {
            // default to belum lunas (0)
            $builder = $this->keuRepo->getBelumLunasGroupedQuery();
        }

        $id_proyek = resolve_active_proyek_id($request->getVar('id_proyek'));
        if ($id_proyek)
            $builder->where('p.id_proyek', $id_proyek);
        if ($request->getVar('id_cluster'))
            $builder->where('cl.id_cluster', $request->getVar('id_cluster'));
        if ($request->getVar('id_jalan'))
            $builder->where('j.id_jalan', $request->getVar('id_jalan'));

        $isKpr = $request->getVar('is_kpr');
        if ($isKpr !== null && $isKpr !== '') {
            $builder->where('m.is_kpr', $isKpr);
        }

        $bookingRange = $request->getVar('booking_tgl_range');
        if (!empty($bookingRange)) {
            $dates = explode(' to ', $bookingRange);
            if (count($dates) === 2) {
                $builder->where('m.booking_tgl >=', $dates[0]);
                $builder->where('m.booking_tgl <=', $dates[1]);
            } else if (count($dates) === 1) {
                $builder->where('m.booking_tgl', $dates[0]);
            }
        }

        $jatuhTempoRange = $request->getVar('jatuh_tempo_tgl_range');
        if (!empty($jatuhTempoRange)) {
            $dates = explode(' to ', $jatuhTempoRange);
            if (count($dates) === 2) {
                $builder->where('keu_agg.jatuh_tempo_tgl >=', $dates[0]);
                $builder->where('keu_agg.jatuh_tempo_tgl <=', $dates[1]);
            } else if (count($dates) === 1) {
                $builder->where('keu_agg.jatuh_tempo_tgl', $dates[0]);
            }
        }

        $this->ensureDataTableRequestDefaults($request);

        return DataTable::of($builder)
            ->setSearchableColumns(['c.nama_konsumen', 'k.no_kavling', 'j.nama_jalan'])
            ->add('Aksi', function ($value) {
                if (function_exists('in_groups') && !in_groups(['1', '3'])) {
                    return '-';
                }
                $sh = json_encode([
                    'data' => [
                        'id_mkdt'     => $value->id_mkdt,
                        'nama_proyek' => $value->nama_proyek,
                        'nama_jalan'  => $value->nama_jalan,
                        'no_kavling'  => $value->no_kavling,
                    ],
                    'data2' => [
                        'no_tipe_rumah' => $value->no_tipe_rumah,
                        'tipe_rumah'    => $value->tipe_pricelist,
                    ]
                ]);
                return '<button type="button" class="btn btn-primary btn-sm" onclick="open_keuangan(' . htmlspecialchars($sh, ENT_QUOTES, 'UTF-8') . ', 3, 0)"><i class="fas fa-receipt mr-25"></i> Bayar</button>';
            }, 'first')
            ->addNumbering('no')
            ->edit('booking_tgl', function ($value) {
                return $this->format_tgl($value->booking_tgl);
            })
            ->add('jatuh_tempo_tgl_raw', function ($value) {
                return $value->jatuh_tempo_tgl;
            })
            ->edit('jatuh_tempo_tgl', function ($value) {
                if (!$value->jatuh_tempo_tgl) return '-';
                
                $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                $ts = strtotime($value->jatuh_tempo_tgl);
                $dateStr = date('d', $ts) . ' ' . $months[date('n', $ts) - 1] . ' ' . date('Y', $ts);
                
                $today = new \DateTime(date('Y-m-d'));
                $jtDate = new \DateTime($value->jatuh_tempo_tgl);
                
                $diff = $today->diff($jtDate);
                $diffDays = (int) $diff->format('%r%a'); // positive if jtDate > today, negative if today > jtDate
                
                $sisa = $value->jumlah_tagihan ?? 0;
                
                if ($diffDays >= 0) {
                    return '<div class="d-flex flex-column">
                                <span class="">' . $dateStr . '</span>
                                <span class="text-muted font-small-2">Sisa ' . $sisa . ' Tagihan</span>
                            </div>';
                } else {
                    $telat = abs($diffDays);
                    return '<div class="d-flex flex-column">
                                <span class="">' . $dateStr . '</span>
                                <span class="text-danger font-small-2 font-weight-bold">Sisa ' . $sisa . ' Tagihan terlambat ' . $telat . ' hari</span>
                            </div>';
                }
            })
            ->edit('is_kpr', function ($value) {
                return $this->is_active($value->is_kpr, 'KPR', 'TUNAI');
            })
            ->edit('total_tagihan', function ($v) {
                return number_format((float) $v->total_tagihan);
            })
            ->edit('sudah_bayar', function ($v) {
                return number_format((float) $v->sudah_bayar);
            })
            ->edit('sisa_tagihan', function ($v) {
                $value = number_format((float) $v->sisa_tagihan);
                if ((int) ($v->perlu_rekonsiliasi ?? 0) === 1) {
                    $value .= ' <span class="badge badge-warning">Perlu rekonsiliasi</span>';
                }
                return $value;
            })
            ->toJson(true);
    }

    
    public function getListTagihanJatuhTempoDetail(int $idMkdt): array
    {
        return $this->formatTagihanDetailRows($this->keuRepo->getListTagihanJatuhTempoDetailById($idMkdt));
    }

    public function getListTagihanDetail(int $idMkdt, $statusLunas = null): array
    {
        $data = $statusLunas === 'jatuh_tempo'
            ? $this->keuRepo->getListTagihanJatuhTempoDetailById($idMkdt)
            : $this->keuRepo->getListTagihanDetailById($idMkdt);

        return $this->formatTagihanDetailRows($data);
    }

    /**
     * @param array<int, object> $rows
     * @return array<int, array<string, mixed>>
     */
    private function formatTagihanDetailRows(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $ids = array_map(static fn ($row): int => (int) ($row->id_keuangan ?? 0), $rows);
        $paidMap = $this->getLogPembayaranTagihanRepo()->getPaidByKeuanganIds($ids);

        return array_map(function ($row) use ($paidMap): array {
            $idKeuangan = (int) ($row->id_keuangan ?? 0);
            $nominal = (float) ($row->nominal ?? 0);
            $isVoid = (int) ($row->is_void ?? 0);
            $rawSudahDibayar = (int) ($row->sudah_dibayar ?? 0);
            $paid = (float) ($paidMap[$idKeuangan] ?? 0.0);
            $balance = $this->computeTagihanBalance($nominal, $isVoid, $rawSudahDibayar, $paid);

            return [
                'id_keuangan'      => $idKeuangan,
                'berita_acara'     => $row->berita_acara ?? '',
                'jatuh_tempo_tgl'  => $row->jatuh_tempo_tgl ?? null,
                'nominal'          => $nominal,
                'nominal_terbayar' => $balance['nominal_terbayar'],
                'sisa_tagihan'     => $balance['sisa_tagihan'],
                'status_bayar'     => $balance['status_bayar'],
                'sudah_dibayar'    => $balance['sudah_dibayar'],
                'status'           => $row->status ?? '',
                'is_void'          => $isVoid,
                'void_reason'      => $row->void_reason ?? '',
            ];
        }, $rows);
    }

    public function getTagihanById($id_mkdt, $isTurunKPR = false)
    {
        $rows = $this->keuRepo->getTagihanById($id_mkdt, $isTurunKPR);
        if (! is_array($rows) || $rows === []) {
            return $rows;
        }

        $ids = array_map(static fn ($row): int => (int) ($row->id_keuangan ?? 0), $rows);
        $paidMap = $this->getLogPembayaranTagihanRepo()->getPaidByKeuanganIds($ids);

        foreach ($rows as $row) {
            $idKeuangan = (int) ($row->id_keuangan ?? 0);
            $nominal = (float) ($row->nominal ?? 0);
            $isVoid = (int) ($row->is_void ?? 0);
            $rawSudahDibayar = (int) ($row->sudah_dibayar ?? 0);
            $paid = (float) ($paidMap[$idKeuangan] ?? 0.0);
            $balance = $this->computeTagihanBalance($nominal, $isVoid, $rawSudahDibayar, $paid);

            $row->nominal_terbayar = $balance['nominal_terbayar'];
            $row->sisa_tagihan = $balance['sisa_tagihan'];
            $row->status_bayar = $balance['status_bayar'];
            $row->sudah_dibayar = $balance['sudah_dibayar'];
        }

        return $rows;
    }
    public function getRiwayatBayarById($id_mkdt)
    {
        return $this->pembayaranRepo->getRiwayatBayarById($id_mkdt);
    }
    public function getTotalBayarById($id_mkdt): float
    {
        return $this->pembayaranRepo->getTotalBayarByIdMkdt($id_mkdt);
    }
    public function getPaidItemSummaryById($id_mkdt): array
    {
        return $this->pembayaranRepo->getPaidItemSummaryByIdMkdt($id_mkdt);
    }
    function getRiwayatBayarWithDetailById($id_mkdt)
    {
        $log = $this->pembayaranRepo->getRiwayatBayarById($id_mkdt);
        $detailRows = $this->pembayaranRepo->getDetailRiwayatBayarByIdMkdt($id_mkdt);
        $detailByPayment = [];

        foreach ($detailRows as $detail) {
            $detailByPayment[$detail['id_pembayaran']][] = $detail;
        }

        $paymentIds = array_map(static fn ($row): int => (int) ($row->id_pembayaran ?? 0), $log);
        $allocationsByPayment = $this->getLogPembayaranTagihanRepo()->getAllocationsByPaymentIds($paymentIds);

        foreach ($log as $key => $value) {
            $pid = (int) ($value->id_pembayaran ?? 0);
            $log[$key]->detail = $detailByPayment[$pid] ?? [];
            $log[$key]->tagihan_allocations = $allocationsByPayment[$pid] ?? [];
        }
        return $log;
    }
    function getRiwayatBayar($request)
    {
        $id_proyek = resolve_active_proyek_id($request->getVar('id_proyek'));
        $id_cluster = $request->getVar('id_cluster');
        $id_jalan = $request->getVar('id_jalan');
        if ($id_proyek == null) {
            return json_encode(['draw' => intval($request->getVar('draw')), 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }
        $builder = $this->pembayaranRepo->getRiwayatBayarQuery($id_proyek, $id_cluster, $id_jalan);
        $this->ensureDataTableRequestDefaults($request);

        return DataTable::of($builder)
            ->setSearchableColumns(['c.nama_konsumen', 'k.no_kavling', 'j.nama_jalan', 'lp.payment_type', 'u.username'])
            ->toJson(true);
    }

    public function getListRiwayatSurat($request)
    {
        $id_proyek = resolve_active_proyek_id($request->getVar('id_proyek'));
        if ($id_proyek == null) {
            return json_encode(['draw' => intval($request->getVar('draw')), 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }

        $builder = $this->db->table('invoice_log i')
            ->select('
                i.no_inv,
                i.nomor_surat,
                i.id_mkdt,
                i.id_kavling,
                i.id_konsumen,
                i.id_kopsurat,
                i.tanggal_invoice,
                i.tanggal_jatuh_tempo,
                i.status_tagihan,
                i.is_signed_direktur,
                i.signed_at,
                i.signed_by,
                i.date_add,
                i.date_edit,
                i.tanggal_ubah_status,
                i.keterangan_status,
                i.tagihan,
                COALESCE(c.nama_konsumen, "") AS nama_konsumen,
                COALESCE(k.no_kavling, "") AS no_kavling,
                COALESCE(j.nama_jalan, "") AS nama_jalan,
                COALESCE(cl.nama_cluster, "") AS nama_cluster,
                COALESCE(u.nama_karyawan, usr.username, "") AS pembuat
            ', false)
            ->join('mkdt m', 'm.id_mkdt = i.id_mkdt', 'left')
            ->join('konsumen c', 'c.id_konsumen = COALESCE(i.id_konsumen, m.id_konsumen)', 'left')
            ->join('kavling k', 'k.id_kavling = COALESCE(i.id_kavling, m.id_kavling)', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->join('karyawan u', 'u.id_user = i.add_by', 'left')
            ->join('users usr', 'usr.id = i.add_by', 'left')
            ->where('cl.id_proyek', $id_proyek);

        $id_cluster = $request->getVar('id_cluster');
        if (!empty($id_cluster)) {
            $builder->where('cl.id_cluster', $id_cluster);
        }
        $id_jalan = $request->getVar('id_jalan');
        if (!empty($id_jalan)) {
            $builder->where('j.id_jalan', $id_jalan);
        }

        $builder->orderBy('COALESCE(i.tanggal_ubah_status, i.date_edit, i.date_add)', 'DESC', false);

        $this->ensureDataTableRequestDefaults($request);

        return DataTable::of($builder)
            ->setSearchableColumns(['i.no_inv', 'i.nomor_surat', 'c.nama_konsumen', 'k.no_kavling', 'j.nama_jalan'])
            ->toJson(true);
    }

    function getAllJatuhTempo($id_proyek)
    {
        $q = $this->keuRepo->getAllJatuhTempo($id_proyek);

        return $q;
    }

    private function buildMkdtTagihanPayload($request): array
    {
        $tglHarga = $request->getVar('mk-tgl_harga');

        return [
            'id_hargajual' => $request->getVar('mk-id'),
            'tgl_harga' => $tglHarga ? date('Y-m-d', strtotime($tglHarga)) : null,
            'harga_jual' => $this->num($request->getVar('mk-hargajual')),
            'harga_kpr' => $this->num($request->getVar('mk-kpr')),
            'harga_diskon_harga_jual' => $this->num($request->getVar('mk-diskon_harga_jual')),
            'harga_diskon_uang_muka' => $this->num($request->getVar('mk-diskon_uang_muka')),
            'harga_administrasi' => $this->num($request->getVar('mk-biaya_adm')),
            'harga_ppn' => $this->num($request->getVar('mk-harga_ppn')),
            'harga_bphtb' => $this->num($request->getVar('mk-bphtb')),
            'harga_biaya_proses' => $this->num($request->getVar('mk-biaya_proses')),
            'harga_penambahan' => $this->num($request->getVar('mk-harga_penambahan')),
            'harga_penambahan_tanah' => $this->num($request->getVar('mk-harga_penambahan_tanah')),
            'keterangan_penambahan_biaya' => $this->num($request->getVar('mk-keterangan_harga_penambahan')),
        ];
    }

    private function buildTagihanRows($request, string $suffix, string $status): array
    {
        $beritaAcara = $this->requestArray($request, 'berita_acara' . $suffix);
        $jatuhTempo = $this->requestArray($request, 'jatuh_tempo_tgl' . $suffix);
        $nominal = $this->requestArray($request, 'nominal' . $suffix);
        $idKeuangan = $this->requestArray($request, $suffix === '_bb' ? 'id_keuangan_bb' : 'id_keuangan');

        $rows = [];
        $length = max(count($beritaAcara), count($jatuhTempo), count($nominal), count($idKeuangan));

        for ($i = 0; $i < $length; $i++) {
            $ba = $beritaAcara[$i] ?? null;
            $jt = $jatuhTempo[$i] ?? null;
            $nm = $nominal[$i] ?? null;
            $id = $idKeuangan[$i] ?? null;

            if ($ba === null && $jt === null && $nm === null && $id === null) {
                continue;
            }

            $rows[] = [
                'id_keuangan' => $id,
                'berita_acara' => $ba,
                'jatuh_tempo_tgl' => $jt,
                'nominal' => $this->num($nm),
                'status' => $status,
            ];
        }

        return $rows;
    }

    private function syncTagihanStatus(int $idMkdt, string $status, array $rows, int $actorId): void
    {
        $incomingIds = [];

        foreach ($rows as $row) {
            $payload = [
                'berita_acara' => $row['berita_acara'],
                'jatuh_tempo_tgl' => $row['jatuh_tempo_tgl'],
                'nominal' => $row['nominal'],
                'status' => $status,
                'id_mkdt' => $idMkdt,
                'edit_by' => $actorId,
            ];

            $idKeuangan = (int) ($row['id_keuangan'] ?? 0);
            if ($idKeuangan > 0) {
                if (! $this->model->update($idKeuangan, $payload)) {
                    throw new \RuntimeException('Gagal memperbarui tagihan');
                }

                $incomingIds[] = $idKeuangan;
                continue;
            }

            $payload['add_by'] = $actorId;
            $insertId = $this->model->insert($payload);
            if (! $insertId) {
                throw new \RuntimeException('Gagal menambahkan tagihan');
            }

            $incomingIds[] = (int) $insertId;
        }

        $existingIds = array_map(
            static fn($row) => (int) $row['id_keuangan'],
            $this->db->table('keuangan')
                ->select('id_keuangan')
                ->where('id_mkdt', $idMkdt)
                ->where('status', $status)
                ->get()
                ->getResultArray()
        );

        $deleteIds = array_diff($existingIds, $incomingIds);
        if ($deleteIds !== []) {
            foreach ($deleteIds as $deleteId) {
                $this->getTagihanAllocationService()->assertKeuanganMutable((int) $deleteId);
            }
            if (! $this->model->whereIn('id_keuangan', $deleteIds)->delete()) {
                throw new \RuntimeException('Gagal menghapus tagihan lama');
            }
        }

        $this->getTagihanAllocationService()->syncSudahDibayar($idMkdt);
    }

    private function hasPaidTagihan(int $idMkdt, array $existingTagihan): bool
    {
        $existingIds = array_map(
            static fn($row) => (string) $row->id_keuangan,
            $existingTagihan
        );

        if ($existingIds === []) {
            return false;
        }

        $logs = $this->db->table('log_pembayaran')
            ->select('id_keuangan')
            ->where('id_mkdt', $idMkdt)
            ->get()
            ->getResult();

        foreach ($logs as $log) {
            $paidIds = preg_split('/[;,]+/', (string) $log->id_keuangan, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($paidIds as $paidId) {
                if (in_array(trim($paidId), $existingIds, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Hapus permanen satu tagihan.
     */
    public function deleteTagihan(int $idKeuangan, int $actorId): array
    {
        $row = $this->model->find($idKeuangan);
        if (! $row) {
            return ['success' => false, 'message' => 'Tagihan tidak ditemukan'];
        }
        if ((int) $row->is_void === 1) {
            return ['success' => false, 'message' => 'Tagihan sudah di-void'];
        }

        try {
            $this->getTagihanAllocationService()->assertKeuanganMutable($idKeuangan);
        } catch (\DomainException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }

        $this->db->transException(true)->transBegin();
        try {
            if (! $this->model->delete($idKeuangan)) {
                throw new \RuntimeException('Gagal menghapus tagihan');
            }
            $this->settlementService->synchronize((int) $row->id_mkdt);
            $this->db->transCommit();

            return ['success' => true, 'message' => 'Tagihan berhasil dihapus'];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', '[KeuanganService::deleteTagihan] {message}', ['message' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Gagal menghapus tagihan'];
        }
    }

    /**
     * Void satu tagihan: data tetap ada untuk riwayat/audit, tapi ditandai
     * is_void sehingga dikecualikan dari semua perhitungan total tagihan.
     */
    public function voidTagihan(int $idKeuangan, string $reason, int $actorId): array
    {
        $row = $this->model->find($idKeuangan);
        if (! $row) {
            return ['success' => false, 'message' => 'Tagihan tidak ditemukan'];
        }
        if ((int) $row->is_void === 1) {
            return ['success' => false, 'message' => 'Tagihan sudah di-void'];
        }
        if (trim($reason) === '') {
            return ['success' => false, 'message' => 'Alasan void wajib diisi'];
        }

        try {
            $this->getTagihanAllocationService()->assertKeuanganMutable($idKeuangan);
        } catch (\DomainException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }

        $this->db->transException(true)->transBegin();
        try {
            if (! $this->model->update($idKeuangan, [
                'is_void'     => 1,
                'void_reason' => $reason,
                'edit_by'     => $actorId,
            ])) {
                throw new \RuntimeException('Gagal melakukan void tagihan');
            }
            $this->settlementService->synchronize((int) $row->id_mkdt);
            $this->db->transCommit();

            return ['success' => true, 'message' => 'Tagihan berhasil di-void'];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', '[KeuanganService::voidTagihan] {message}', ['message' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Gagal melakukan void tagihan'];
        }
    }

    /**
     * Batalkan void: tagihan aktif kembali dan dihitung lagi di total.
     */
    public function unvoidTagihan(int $idKeuangan, int $actorId): array
    {
        $row = $this->model->find($idKeuangan);
        if (! $row) {
            return ['success' => false, 'message' => 'Tagihan tidak ditemukan'];
        }
        if ((int) $row->is_void !== 1) {
            return ['success' => false, 'message' => 'Tagihan tidak dalam status void'];
        }

        $this->db->transException(true)->transBegin();
        try {
            if (! $this->model->update($idKeuangan, [
                'is_void'     => 0,
                'void_reason' => null,
                'edit_by'     => $actorId,
            ])) {
                throw new \RuntimeException('Gagal membatalkan void tagihan');
            }
            $this->getTagihanAllocationService()->syncSudahDibayar((int) $row->id_mkdt);
            $this->settlementService->synchronize((int) $row->id_mkdt);
            $this->db->transCommit();

            return ['success' => true, 'message' => 'Void tagihan berhasil dibatalkan'];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', '[KeuanganService::unvoidTagihan] {message}', ['message' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Gagal membatalkan void tagihan'];
        }
    }

    private function hasRequestArray($request, string $name): bool
    {
        return $request->getVar($name . '[]') !== null || $request->getVar($name) !== null;
    }

    private function requestArray($request, string $name): array
    {
        $value = $request->getVar($name . '[]');
        if ($value === null) {
            $value = $request->getVar($name);
        }

        if ($value === null) {
            return [];
        }

        return is_array($value) ? array_values($value) : [$value];
    }

    private function num($v)
    {
        // if ($v === null || $v === '')
        //     return null;
        // $v = (string) $v;
        // $v = str_replace(',', "", $v);
        // return (int) round((float) $v);
        if ($v === null || $v === '') {
            return 0;
        }

        $v = str_replace(',', "", $v);
        return $v;
    }
    function insert($data)
    {
        return $this->model->insert($data);
    }
    function delete($id)
    {
        return $this->model->delete($id);
    }

    function hapusTurunKPR($id)
    {
        $db = $this->db;
        $row = $this->model->find($id);
        if (! $row) {
            return ['success' => false, 'message' => 'Tagihan Turun KPR tidak ditemukan.', 'deletedId' => $id];
        }

        try {
            $this->getTagihanAllocationService()->assertKeuanganMutable((int) $id);
        } catch (\DomainException $e) {
            return ['success' => false, 'message' => $e->getMessage(), 'deletedId' => $id];
        }

        try {
            $db->transException(true)->transBegin();

            $deleted = $this->delete($id);
            if (!$deleted) {
                throw new \RuntimeException('Gagal menghapus tagihan Turun KPR.');
            }

            $this->settlementService->synchronize((int) $row->id_mkdt);
            $db->transCommit();

            $resp = ['success' => true, 'message' => 'Berhasil menghapus tagihan Turun KPR.', 'deletedId' => $id];
            return $resp;
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[haputurunkpr] Exception: {msg}', ['msg' => $e->getMessage()]);
            $resp = ['success' => false, 'message' => 'Terjadi kesalahan tak terduga.', 'deletedId' => $id];
            return $resp;
        }
    }
    function tambahTurunKPR($data)
    {
        $data = (object) $data;
        $resp = ['token' => csrf_hash()];
        $id_mkdt = $data->id_mkdt;
        $id_kavling = $data->id_kavling;
        $id_konsumen = $data->id_konsumen;
        $harga_kpr_acc = $this->num($data->acc_harga_kpr);
        $harga_kpr = $this->num($data->harga_kpr);
        $nominal = $this->num($data->nominal);
        $jatuh_tempo_tgl = $data->jatuh_tempo;
        $berita_acara = $data->berita_acara;
        $actorId = function_exists('user_id') ? user_id() : null;
        $kpr = [
            'berita_acara' => $berita_acara,
            'jatuh_tempo_tgl' => $jatuh_tempo_tgl,
            'nominal' => $nominal,
            'status' => "BB",
            'add_by' => $actorId,
            'id_mkdt' => $id_mkdt,
        ];
        $db = $this->db;

        $db->transException(true);

        try {
            if ($this->hasTurunKPR($id_mkdt)) {
                return [
                    'token' => csrf_hash(),
                    'success' => false,
                    'messages' => 'Tagihan Turun KPR sudah ada ',
                ];
            }

            $db->transBegin();

            $insert = $this->insert($kpr);
            if (! $insert) {
                throw new \RuntimeException('Gagal menambahkan tagihan Turun KPR');
            }

            $pesanNotif = "Menabahkan tagihan untuk Turun KPR";
            $data = [
                'harga_kpr' => $harga_kpr,
                'harga_kpr_acc' => $harga_kpr_acc,
                'harga_penambahan_um' => $nominal,
            ];
            if (! $this->mkdtModel->update(['id_mkdt' => $id_mkdt], $data)) {
                throw new \RuntimeException('Gagal memperbarui nilai Turun KPR');
            }

            $this->getTagihanAllocationService()->syncSudahDibayar((int) $id_mkdt);
            $this->settlementService->synchronize((int) $id_mkdt);

            $this->notif->tambah_notif("3;4;9", $pesanNotif, $actorId, $id_kavling, $id_konsumen, \App\Enums\NotificationEvent::TAGIHAN_KPR, null, "siteplan/view?id_kavling=" . $id_kavling . "&tab=keuangan");

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal');
            }
            $db->transCommit();

            $resp['data'] = [
                'add_by' => $actorId,
                'berita_acara' => $berita_acara,
                "jatuh_tempo_tgl" => $jatuh_tempo_tgl,
                "id_keuangan" => $this->model->getInsertID()
            ];
            $resp['success'] = true;
            $resp['messages'] = "Taihan KPR Berhasil ditambahkan";

            return $resp;
        } catch (\Throwable $e) {
            try {
                $db->transRollback();
            } catch (\Throwable $rollback) {
            }
            return [
                'token' => csrf_hash(),
                'success' => false,
                'messages' => 'Gagal menyimpan data: ' . $e->getMessage(),
            ];
        }
    }
    public function hasTurunKPR(int $id_mkdt): bool
    {
        return $this->model
            ->where('id_mkdt', $id_mkdt)
            ->where('berita_acara', 'Turun KPR')
            ->countAllResults() > 0;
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

    public function exportExcelTagihan($request)
    {
        $status_lunas = $request->getVar('status_lunas');
        $today = date('Y-m-d');
        
        if ($status_lunas === 'all') {
            $builder = $this->keuRepo->getAllGroupedQuery();
        } else if ($status_lunas === 'jatuh_tempo') {
            $builder = $this->keuRepo->getBelumLunasGroupedQuery();
            $builder->where('keu_agg.jatuh_tempo_tgl <=', date('Y-m-d'));
        } else {
            // default to belum lunas (0)
            $builder = $this->keuRepo->getBelumLunasGroupedQuery();
        }

        $id_proyek = resolve_active_proyek_id($request->getVar('id_proyek'));
        if ($id_proyek)
            $builder->where('p.id_proyek', $id_proyek);
        if ($request->getVar('id_cluster'))
            $builder->where('cl.id_cluster', $request->getVar('id_cluster'));
        if ($request->getVar('id_jalan'))
            $builder->where('j.id_jalan', $request->getVar('id_jalan'));

        $isKpr = $request->getVar('is_kpr');
        if ($isKpr !== null && $isKpr !== '') {
            $builder->where('m.is_kpr', $isKpr);
        }

        $bookingRange = $request->getVar('booking_tgl_range');
        if (!empty($bookingRange)) {
            $dates = explode(' to ', $bookingRange);
            if (count($dates) === 2) {
                $builder->where('m.booking_tgl >=', $dates[0]);
                $builder->where('m.booking_tgl <=', $dates[1]);
            } else if (count($dates) === 1) {
                $builder->where('m.booking_tgl', $dates[0]);
            }
        }

        $jatuhTempoRange = $request->getVar('jatuh_tempo_tgl_range');
        if (!empty($jatuhTempoRange)) {
            $dates = explode(' to ', $jatuhTempoRange);
            if (count($dates) === 2) {
                $builder->where('keu_agg.jatuh_tempo_tgl >=', $dates[0]);
                $builder->where('keu_agg.jatuh_tempo_tgl <=', $dates[1]);
            } else if (count($dates) === 1) {
                $builder->where('keu_agg.jatuh_tempo_tgl', $dates[0]);
            }
        }

        $searchValue = $request->getVar('search_value');
        if (!empty($searchValue)) {
            $builder->groupStart()
                ->like('c.nama_konsumen', $searchValue)
                ->orLike('k.no_kavling', $searchValue)
                ->orLike('j.nama_jalan', $searchValue)
                ->groupEnd();
        }

        $builder->orderBy('keu_agg.jatuh_tempo_tgl', 'ASC');
        $rekapData = $builder->get()->getResult();

        $spreadsheet = new Spreadsheet();
        
        // =====================================
        // SHEET 1: REKAP
        // =====================================
        $sheetRekap = $spreadsheet->getActiveSheet();
        $sheetRekap->setTitle('REKAP');

        $headersRekap = ['NO', 'KONSUMEN', 'BLOK / UNIT', 'NO KAVLING', 'TYPE', 'TUNAI/KPR', 'JATUH TEMPO TERDEKAT', 'KETERLAMBATAN (HARI)', 'TOTAL TAGIHAN', 'SUDAH BAYAR', 'SISA TAGIHAN', 'JUMLAH ITEM'];
        
        // Add headers
        $col = 'A';
        foreach ($headersRekap as $h) {
            $sheetRekap->setCellValue($col . '1', $h);
            $col++;
        }

        // Add Data
        $rowNum = 2;
        $no = 1;
        $mkdtIds = [];
        foreach ($rekapData as $row) {
            $mkdtIds[] = $row->id_mkdt;

            $diffTime = strtotime($today) - strtotime($row->jatuh_tempo_tgl);
            $diffDays = floor($diffTime / (60 * 60 * 24));
            
            $sheetRekap->setCellValue('A' . $rowNum, $no++);
            $sheetRekap->setCellValue('B' . $rowNum, $row->nama_konsumen);
            $sheetRekap->setCellValue('C' . $rowNum, $row->nama_jalan);
            $sheetRekap->setCellValueExplicit('D' . $rowNum, $row->no_kavling, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheetRekap->setCellValueExplicit('E' . $rowNum, $row->tipe_pricelist, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheetRekap->setCellValue('F' . $rowNum, $row->is_kpr === '1' || $row->is_kpr === 'KPR' ? 'KPR' : 'TUNAI');
            
            // Excel date formatting
            $excelDate = \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(strtotime($row->jatuh_tempo_tgl));
            $sheetRekap->setCellValue('G' . $rowNum, $excelDate);
            $sheetRekap->getStyle('G' . $rowNum)->getNumberFormat()->setFormatCode('dd-mmm-yyyy');

            $sheetRekap->setCellValue('H' . $rowNum, $diffDays);
            
            $sheetRekap->setCellValue('I' . $rowNum, (float)$row->total_tagihan);
            $sheetRekap->setCellValue('J' . $rowNum, (float)$row->sudah_bayar);
            $sheetRekap->setCellValue('K' . $rowNum, (float)$row->sisa_tagihan);
            
            $sheetRekap->getStyle('I'.$rowNum.':K'.$rowNum)->getNumberFormat()->setFormatCode('#,##0');
            
            $sheetRekap->setCellValue('L' . $rowNum, (int)$row->jumlah_tagihan);
            
            $rowNum++;
        }
        
        // Add Total Row
        if ($rowNum > 2) {
            $sheetRekap->setCellValue('A' . $rowNum, 'TOTAL');
            $sheetRekap->mergeCells('A' . $rowNum . ':H' . $rowNum);
            $sheetRekap->getStyle('A' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheetRekap->setCellValue('I' . $rowNum, '=SUM(I2:I' . ($rowNum - 1) . ')');
            $sheetRekap->setCellValue('J' . $rowNum, '=SUM(J2:J' . ($rowNum - 1) . ')');
            $sheetRekap->setCellValue('K' . $rowNum, '=SUM(K2:K' . ($rowNum - 1) . ')');
            $sheetRekap->getStyle('A' . $rowNum . ':L' . $rowNum)->getFont()->setBold(true);
            $sheetRekap->getStyle('I' . $rowNum . ':K' . $rowNum)->getNumberFormat()->setFormatCode('#,##0');
        }
        
        // Header styling
        $lastColRekap = chr(ord('A') + count($headersRekap) - 1);
        $sheetRekap->getStyle('A1:' . $lastColRekap . '1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2057a3']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        
        foreach (range('A', $lastColRekap) as $c) {
            $sheetRekap->getColumnDimension($c)->setAutoSize(true);
        }
        $sheetRekap->freezePane('A2');

        // =====================================
        // SHEET 2: DETAIL
        // =====================================
        $sheetDetail = $spreadsheet->createSheet();
        $sheetDetail->setTitle('DETAIL');

        $headersDetail = ['NO', 'KONSUMEN', 'BLOK / UNIT', 'NO KAVLING', 'TYPE', 'TUNAI/KPR', 'BERITA ACARA', 'JATUH TEMPO', 'KETERLAMBATAN (HARI)', 'STATUS', 'NOMINAL', 'PEMBAYARAN', 'STATUS PEMBAYARAN'];
        
        $col = 'A';
        foreach ($headersDetail as $h) {
            $sheetDetail->setCellValue($col . '1', $h);
            $col++;
        }

        if (!empty($mkdtIds)) {
            $detailData = $this->keuRepo->select([
                'keuangan.id_keuangan', 'keuangan.id_mkdt', 'keuangan.berita_acara', 'keuangan.jatuh_tempo_tgl',
                'keuangan.nominal', 'keuangan.sudah_dibayar', 'keuangan.status', 'keuangan.is_void'
            ])
            ->whereIn('keuangan.id_mkdt', $mkdtIds)
            ->where('keuangan.sudah_dibayar', 0)
            ->where('keuangan.jatuh_tempo_tgl <=', $today)
            ->orderBy('keuangan.jatuh_tempo_tgl', 'ASC')
            ->findAll();

            $detailIds = array_map(static fn ($d): int => (int) ($d->id_keuangan ?? 0), $detailData);
            $paidMap = $this->getLogPembayaranTagihanRepo()->getPaidByKeuanganIds($detailIds);

            // Group detail by mkdt
            $groupedDetail = [];
            foreach ($detailData as $d) {
                $groupedDetail[$d->id_mkdt][] = $d;
            }

            $rowNumD = 2;
            $noD = 1;
            foreach ($rekapData as $parent) {
                if (isset($groupedDetail[$parent->id_mkdt])) {
                    foreach ($groupedDetail[$parent->id_mkdt] as $child) {
                        $diffTimeD = strtotime($today) - strtotime($child->jatuh_tempo_tgl);
                        $diffDaysD = floor($diffTimeD / (60 * 60 * 24));

                        $idKeuChild = (int) ($child->id_keuangan ?? 0);
                        $nominalChild = (float) ($child->nominal ?? 0);
                        $actualPaid = $child->is_void == 1
                            ? 0.0
                            : (float) ($paidMap[$idKeuChild] ?? ($child->sudah_dibayar == 1 ? $nominalChild : 0.0));

                        $statusPembayaran = 'BELUM LUNAS';
                        if ($child->is_void == 1) {
                            $statusPembayaran = 'VOID';
                        } elseif ($child->sudah_dibayar == 1 || ($nominalChild > 0 && $actualPaid >= $nominalChild - 0.01)) {
                            $statusPembayaran = 'LUNAS';
                        } elseif ($actualPaid > 0.009) {
                            $statusPembayaran = 'PARSIAL';
                        }

                        $sheetDetail->setCellValue('A' . $rowNumD, $noD++);
                        $sheetDetail->setCellValue('B' . $rowNumD, $parent->nama_konsumen);
                        $sheetDetail->setCellValue('C' . $rowNumD, $parent->nama_jalan);
                        $sheetDetail->setCellValueExplicit('D' . $rowNumD, $parent->no_kavling, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                        $sheetDetail->setCellValueExplicit('E' . $rowNumD, $parent->tipe_pricelist, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                        $sheetDetail->setCellValue('F' . $rowNumD, $parent->is_kpr === '1' || $parent->is_kpr === 'KPR' ? 'KPR' : 'TUNAI');
                        
                        $sheetDetail->setCellValue('G' . $rowNumD, $child->berita_acara);
                        
                        $excelDateD = \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(strtotime($child->jatuh_tempo_tgl));
                        $sheetDetail->setCellValue('H' . $rowNumD, $excelDateD);
                        $sheetDetail->getStyle('H' . $rowNumD)->getNumberFormat()->setFormatCode('dd-mmm-yyyy');
                        
                        $sheetDetail->setCellValue('I' . $rowNumD, $diffDaysD);
                        $sheetDetail->setCellValue('J' . $rowNumD, $child->status);
                        
                        $sheetDetail->setCellValue('K' . $rowNumD, $nominalChild);
                        $sheetDetail->setCellValue('L' . $rowNumD, $actualPaid);
                        
                        $sheetDetail->getStyle('K'.$rowNumD.':L'.$rowNumD)->getNumberFormat()->setFormatCode('#,##0');
                        
                        $sheetDetail->setCellValue('M' . $rowNumD, $statusPembayaran);
                        
                        $rowNumD++;
                    }
                }
            }
        }

        $lastColDetail = chr(ord('A') + count($headersDetail) - 1);
        $sheetDetail->getStyle('A1:' . $lastColDetail . '1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2057a3']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        foreach (range('A', $lastColDetail) as $c) {
            $sheetDetail->getColumnDimension($c)->setAutoSize(true);
        }
        $sheetDetail->freezePane('A2');
        
        $spreadsheet->setActiveSheetIndex(0);

        ob_start();
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        $xlsData = ob_get_contents();
        ob_end_clean();

        return [
            'status' => true,
            'file'   => "data:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet;base64," . base64_encode($xlsData)
        ];
    }


    // ---- Fitur Penagihan Baru ----
    
    public function getRiwayatTagihan($request): array
    {
        $id_mkdt = $request->getVar('id_mkdt');
        $no_inv = $request->getVar('no_inv');
        
        $builder = $this->db->table('invoice_log i')
            ->select('i.*, u.nama_karyawan as pembuat')
            ->join('karyawan u', 'u.id_user = i.add_by', 'left');
            
        if (!empty($no_inv)) {
            $builder->where('i.no_inv', $no_inv);
        } else if (!empty($id_mkdt)) {
            $builder->where('i.id_mkdt', $id_mkdt);
        }
        
        $riwayat = $builder->orderBy('i.date_add', 'DESC')
            ->get()->getResultArray();
            
        foreach ($riwayat as &$r) {
            $logs = $this->db->table('invoice_status_log l')
                ->select('l.*, k.nama_karyawan as pembuat')
                ->join('karyawan k', 'k.id_user = l.add_by', 'left')
                ->where('l.no_inv', $r['no_inv'])
                ->orderBy('l.date_add', 'ASC')
                ->orderBy('l.id', 'ASC')
                ->get()->getResultArray();

            $hasDibuat = false;
            foreach ($logs as $lg) {
                if (strtolower($lg['status']) === 'dibuat') {
                    $hasDibuat = true;
                    break;
                }
            }

            if (! $hasDibuat && ! empty($r['no_inv'])) {
                array_unshift($logs, [
                    'id' => 0,
                    'no_inv' => $r['no_inv'],
                    'status' => 'dibuat',
                    'tanggal' => $r['tanggal_invoice'] ?: date('Y-m-d', strtotime($r['date_add'])),
                    'keterangan' => 'Surat penagihan berhasil dibuat.',
                    'add_by' => $r['add_by'],
                    'date_add' => $r['date_add'],
                    'pembuat' => $r['pembuat'] ?: '-'
                ]);
            }

            $r['lifecycle'] = $logs;
        }
            
        return [
            'token' => csrf_hash(),
            'success' => true,
            'data' => $riwayat
        ];
    }
    
    public function simpanPenagihan($request, int $actorId): array
    {
        $response = [
            'token' => csrf_hash(),
            'success' => false,
            'messages' => 'Terjadi kesalahan saat menyimpan invoice',
        ];

        if (function_exists('in_groups') && ! in_groups(['1', '3'])) {
            $response['messages'] = 'Akses ditolak. Hanya user Keuangan yang berhak membuat surat tagihan.';
            return $response;
        }

        $id_mkdt = $request->getVar('id_mkdt');
        $id_konsumen = $request->getVar('id_konsumen');
        $id_kavling = $request->getVar('id_kavling');
        $id_kopsurat = $request->getVar('id_kopsurat');
        $tanggal_invoice = $request->getVar('tanggal_invoice');
        $tanggal_jatuh_tempo = $request->getVar('tanggal_jatuh_tempo');
        $terms = $request->getVar('terms');
        $tagihan = $request->getVar('tagihan'); // JSON array of items

        // Pastikan id_konsumen dan id_kavling selalu valid dengan auto-lookup dari mkdt jika kosong
        if (empty($id_konsumen) || empty($id_kavling)) {
            $mkdtRow = $this->db->table('mkdt')->where('id_mkdt', $id_mkdt)->get()->getRow();
            if ($mkdtRow) {
                if (empty($id_konsumen)) $id_konsumen = $mkdtRow->id_konsumen;
                if (empty($id_kavling)) $id_kavling = $mkdtRow->id_kavling;
            }
        }
        
        // Signature & input verification are removed
        $nomor_surat = $request->getVar('nomor_surat');
        $status_tagihan = $request->getVar('status_tagihan') ?? 'draft'; // draft or publish
        $no_inv = $request->getVar('no_inv'); // if editing
        
        if (empty($id_mkdt)) {
            $response['messages'] = 'Data transaksi/konsumen (MKDT) tidak ditemukan.';
            return $response;
        }

        // 1. Validasi Kop Surat
        if (empty($id_kopsurat)) {
            $response['messages'] = 'Silakan pilih Kop Surat terlebih dahulu.';
            return $response;
        }

        $kop = $this->db->table('kopsurat')->where('id', $id_kopsurat)->get()->getRow();
        if (!$kop) {
            $response['messages'] = 'Kop Surat yang dipilih tidak valid atau sudah dihapus.';
            return $response;
        }

        // 2. Validasi Item Tagihan
        if (empty($tagihan) || $tagihan === '[]') {
            $response['messages'] = 'Tidak ada item tagihan untuk dibuatkan invoice.';
            return $response;
        }
        
        // 3. Validasi Nomor Surat (Wajib Beda Jika Publish)
        if (empty($nomor_surat) || trim((string)$nomor_surat) === '') {
            $response['messages'] = 'Nomor Surat wajib diisi.';
            return $response;
        }
        
        if ($status_tagihan === 'publish') {
            $cekQuery = $this->db->table('invoice_log i')
                ->select('i.no_inv, i.nomor_surat, COALESCE(ks.nama_konsumen, mks.nama_konsumen) as nama_konsumen, COALESCE(kv.no_kavling, mkv.no_kavling) as no_kavling, COALESCE(j.nama_jalan, mj.nama_jalan) as nama_jalan, COALESCE(p.nama_proyek, mp.nama_proyek) as nama_proyek')
                ->join('konsumen ks', 'ks.id_konsumen = i.id_konsumen', 'left')
                ->join('kavling kv', 'kv.id_kavling = i.id_kavling', 'left')
                ->join('jalan j', 'j.id_jalan = kv.id_jalan', 'left')
                ->join('cluster c', 'c.id_cluster = j.id_cluster', 'left')
                ->join('proyek p', 'p.id_proyek = c.id_proyek', 'left')
                ->join('mkdt m', 'm.id_mkdt = i.id_mkdt', 'left')
                ->join('konsumen mks', 'mks.id_konsumen = m.id_konsumen', 'left')
                ->join('kavling mkv', 'mkv.id_kavling = m.id_kavling', 'left')
                ->join('jalan mj', 'mj.id_jalan = mkv.id_jalan', 'left')
                ->join('cluster mc', 'mc.id_cluster = mj.id_cluster', 'left')
                ->join('proyek mp', 'mp.id_proyek = mc.id_proyek', 'left')
                ->where('i.nomor_surat', trim((string)$nomor_surat))
                ->where('i.status_tagihan !=', 'draft')
                ->where('i.status_tagihan !=', 'batal');
            if (!empty($no_inv)) {
                $cekQuery->where('i.no_inv !=', $no_inv);
            }
            $cekDuplikat = $cekQuery->get()->getRow();
                
            if ($cekDuplikat) {
                $konsumenInfo = !empty($cekDuplikat->nama_konsumen) ? $cekDuplikat->nama_konsumen : 'Konsumen lain';
                $kavlingParts = [];
                if (!empty($cekDuplikat->nama_proyek)) $kavlingParts[] = $cekDuplikat->nama_proyek;
                if (!empty($cekDuplikat->nama_jalan)) $kavlingParts[] = $cekDuplikat->nama_jalan;
                if (!empty($cekDuplikat->no_kavling)) $kavlingParts[] = 'No. ' . $cekDuplikat->no_kavling;
                $kavlingInfo = !empty($kavlingParts) ? implode(' - ', $kavlingParts) : 'Kavling lain';

                $response['messages'] = "Nomor Surat ini sudah digunakan untuk tagihan konsumen {$konsumenInfo} ({$kavlingInfo}). Silakan gunakan nomor surat yang lain.";
                return $response;
            }
        }
        
        // Cek Invoice Lama jika Edit
        $isEdit = false;
        if (!empty($no_inv)) {
            $oldInv = $this->db->table('invoice_log')->where('no_inv', $no_inv)->get()->getRow();
            if ($oldInv && $oldInv->status_tagihan === 'draft') {
                $isEdit = true;
            } else if ($oldInv) {
                $response['messages'] = 'Hanya tagihan berstatus DRAFT yang dapat diedit.';
                return $response;
            }
        }

        if (!$isEdit) {
            // Generate No Invoice auto
            $y = date('Y');
            $m = date('m');
            $prefix = "INV/$y/$m/";
            
            $lastInv = $this->db->table('invoice_log')
                ->where("no_inv LIKE '$prefix%'")
                ->orderBy('no_inv', 'DESC')
                ->get()->getRow();
                
            if ($lastInv) {
                $lastNum = (int) substr($lastInv->no_inv, -4);
                $newNum = str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);
            } else {
                $newNum = '0001';
            }
            $no_inv = $prefix . $newNum;
        }

        $db = $this->db;
        $db->transException(true);

        try {
            $db->transStart();

            $saveData = [
                'nomor_surat' => trim((string)$nomor_surat),
                'id_mkdt' => $id_mkdt,
                'id_konsumen' => $id_konsumen,
                'id_kavling' => $id_kavling,
                'id_kopsurat' => $id_kopsurat,
                'tanggal_invoice' => $tanggal_invoice,
                'tanggal_jatuh_tempo' => $tanggal_jatuh_tempo,
                'tagihan' => $tagihan,
                'terms' => $terms,
                'status_tagihan' => $status_tagihan,
                'edit_by' => $actorId,
                'date_edit' => date('Y-m-d H:i:s'),
            ];

            if ($isEdit) {
                $saved = $db->table('invoice_log')->where('no_inv', $no_inv)->update($saveData);
            } else {
                $saveData['no_inv'] = $no_inv;
                $saveData['add_by'] = $actorId;
                $saveData['date_add'] = date('Y-m-d H:i:s');
                $saved = $db->table('invoice_log')->insert($saveData);
            }

            if (! $saved) {
                throw new \RuntimeException('Gagal menyimpan invoice');
            }
            
            $db->table('invoice_status_log')->insert([
                'no_inv' => $no_inv,
                'status' => $status_tagihan,
                'tanggal' => date('Y-m-d'),
                'keterangan' => 'Surat penagihan ' . ($isEdit ? 'diedit' : 'dibuat') . ' sebagai ' . strtoupper($status_tagihan) . '.',
                'add_by' => $actorId,
                'date_add' => date('Y-m-d H:i:s')
            ]);

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal');
            }

            return [
                'token' => csrf_hash(),
                'success' => true,
                'messages' => 'Tagihan berhasil ' . ($isEdit ? 'diperbarui' : 'dibuat'),
            ];
        } catch (\Throwable $e) {
            try {
                $db->transRollback();
            } catch (\Throwable $rollbackError) {
                // Ignore rollback error
            }
            $response['messages'] = $e->getMessage();
            return $response;
        }
    }
    
    public function updateStatusPenagihan($request, int $actorId): array
    {
        $response = [
            'token' => csrf_hash(),
            'success' => false,
            'messages' => 'Terjadi kesalahan',
        ];

        if (function_exists('in_groups') && ! in_groups(['1', '3'])) {
            $response['messages'] = 'Akses ditolak. Hanya user Keuangan yang berhak mengubah status surat tagihan.';
            return $response;
        }

        $no_inv = $request->getVar('no_inv');
        $status_tagihan = $request->getVar('status_tagihan');
        $tanggal_ubah_status = $request->getVar('tanggal_ubah_status');
        $keterangan_status = $request->getVar('keterangan_status');
        
        if (empty($no_inv) || empty($status_tagihan)) {
            $response['messages'] = 'Data tidak lengkap';
            return $response;
        }

        $nomor_surat = $request->getVar('nomor_surat');
        
        $updateData = [
            'status_tagihan' => $status_tagihan,
            'tanggal_ubah_status' => $tanggal_ubah_status,
            'keterangan_status' => $keterangan_status,
            'date_edit' => date('Y-m-d H:i:s'),
            'edit_by' => $actorId
        ];
        
        if ($status_tagihan === 'publish') {
            if (empty($nomor_surat) || trim((string)$nomor_surat) === '') {
                $response['messages'] = 'Nomor Surat wajib diisi saat Publish.';
                return $response;
            }
            
            // Cek duplikat
            $cekDuplikat = $this->db->table('invoice_log i')
                ->select('i.no_inv, i.nomor_surat, COALESCE(ks.nama_konsumen, mks.nama_konsumen) as nama_konsumen, COALESCE(kv.no_kavling, mkv.no_kavling) as no_kavling, COALESCE(j.nama_jalan, mj.nama_jalan) as nama_jalan, COALESCE(p.nama_proyek, mp.nama_proyek) as nama_proyek')
                ->join('konsumen ks', 'ks.id_konsumen = i.id_konsumen', 'left')
                ->join('kavling kv', 'kv.id_kavling = i.id_kavling', 'left')
                ->join('jalan j', 'j.id_jalan = kv.id_jalan', 'left')
                ->join('cluster c', 'c.id_cluster = j.id_cluster', 'left')
                ->join('proyek p', 'p.id_proyek = c.id_proyek', 'left')
                ->join('mkdt m', 'm.id_mkdt = i.id_mkdt', 'left')
                ->join('konsumen mks', 'mks.id_konsumen = m.id_konsumen', 'left')
                ->join('kavling mkv', 'mkv.id_kavling = m.id_kavling', 'left')
                ->join('jalan mj', 'mj.id_jalan = mkv.id_jalan', 'left')
                ->join('cluster mc', 'mc.id_cluster = mj.id_cluster', 'left')
                ->join('proyek mp', 'mp.id_proyek = mc.id_proyek', 'left')
                ->where('i.nomor_surat', trim((string)$nomor_surat))
                ->where('i.no_inv !=', $no_inv)
                ->where('i.status_tagihan !=', 'draft')
                ->where('i.status_tagihan !=', 'batal')
                ->get()->getRow();
                
            if ($cekDuplikat) {
                $konsumenInfo = !empty($cekDuplikat->nama_konsumen) ? $cekDuplikat->nama_konsumen : 'Konsumen lain';
                $kavlingParts = [];
                if (!empty($cekDuplikat->nama_proyek)) $kavlingParts[] = $cekDuplikat->nama_proyek;
                if (!empty($cekDuplikat->nama_jalan)) $kavlingParts[] = $cekDuplikat->nama_jalan;
                if (!empty($cekDuplikat->no_kavling)) $kavlingParts[] = 'No. ' . $cekDuplikat->no_kavling;
                $kavlingInfo = !empty($kavlingParts) ? implode(' - ', $kavlingParts) : 'Kavling lain';

                $response['messages'] = "Nomor Surat ini sudah digunakan untuk tagihan konsumen {$konsumenInfo} ({$kavlingInfo}). Silakan gunakan nomor surat yang lain.";
                return $response;
            }
            $updateData['nomor_surat'] = trim((string)$nomor_surat);
        }

        $this->db->table('invoice_log')
            ->where('no_inv', $no_inv)
            ->update($updateData);
            
        $this->db->table('invoice_status_log')->insert([
            'no_inv' => $no_inv,
            'status' => $status_tagihan,
            'tanggal' => $tanggal_ubah_status,
            'keterangan' => $keterangan_status,
            'add_by' => $actorId,
            'date_add' => date('Y-m-d H:i:s')
        ]);
            
        return [
            'token' => csrf_hash(),
            'success' => true,
            'messages' => 'Status berhasil diubah',
        ];
    }
    
    public function getListItemKeuangan(): array
    {
        return $this->keuRepo->getLIKeu();
    }

    /**
     * Ambil opsi cluster dan jalan untuk proyek aktif (filter cascading Cluster -> Jalan).
     *
     * @return array{clusters: array<int, array<string, mixed>>, jalan: array<int, array<string, mixed>>}
     */
    public function getClusterJalanOptions(?int $idProyek): array
    {
        if ($idProyek === null || $idProyek <= 0) {
            return [
                'clusters' => [],
                'jalan' => [],
            ];
        }

        return $this->keuRepo->getClusterJalanOptions($idProyek);
    }

    public function getTagihanBundle(int $idMkdt, bool $includeLog = true): array
    {
        $mkdt = $this->enrichMkdtKavlingInfo($this->konsumenService->getKonsumenTransaksi($idMkdt), $idMkdt);
        $tagihan = $this->getTagihanById($idMkdt);
        $logPembayaran = $includeLog ? $this->getRiwayatBayarWithDetailById($idMkdt) : [];
        $booking = $this->bookingService->getBooking($idMkdt);
        $angsuran = $this->bookingService->getInstallment($idMkdt);

        return [
            'mkdt' => $mkdt,
            'biaya_mkdt' => $this->formatBiayaMkdt($mkdt),
            'tagihan' => $tagihan,
            'total_sudah_bayar' => $angsuran['sudah_bayar'],
            'item_sudah_bayar' => $angsuran['items'],
            'total_item_sudah_bayar' => $angsuran['sudah_bayar'],
            'log_pembayaran' => $logPembayaran,
            'booking' => $booking,
            'angsuran' => $angsuran,
        ];
    }

    /**
     * Perkaya objek/array mkdt secara additive dengan metadata kavling (jalan, no kavling, cluster, tipe rumah).
     */
    private function enrichMkdtKavlingInfo(mixed $mkdt, int $idMkdt): mixed
    {
        if (! is_object($mkdt) && ! is_array($mkdt)) {
            return $mkdt;
        }

        $isObject = is_object($mkdt);
        $idKavling = $isObject ? (int) ($mkdt->id_kavling ?? 0) : (int) ($mkdt['id_kavling'] ?? 0);

        $builder = $this->db->table('kavling k')
            ->select('
                k.id_kavling,
                COALESCE(k.no_kavling, "") AS no_kavling,
                COALESCE(j.nama_jalan, "") AS nama_jalan,
                COALESCE(cl.nama_cluster, "") AS nama_cluster,
                hj.id_tipe AS tipe_pricelist,
                COALESCE(
                    NULLIF(TRIM(t_hj.tipe_rumah), ""),
                    NULLIF(TRIM(hj.id_tipe), ""),
                    NULLIF(TRIM(tipe.tipe_rumah), ""),
                    NULLIF(TRIM(k.tipe_manual), ""),
                    ""
                ) AS tipe_rumah
            ', false)
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->join('hargajual hj', 'hj.id = k.harga_akhir', 'left')
            ->join('tipe t_hj', 'CAST(t_hj.id_tipe AS CHAR) = TRIM(hj.id_tipe)', 'left', false)
            ->join('tipe', 'tipe.id_tipe = k.id_tipe', 'left');

        if ($idKavling > 0) {
            $builder->groupStart()
                ->where('k.id_kavling', $idKavling)
                ->orWhere('k.id_mkdt', $idMkdt)
                ->groupEnd()
                ->orderBy('CASE WHEN k.id_kavling = ' . $idKavling . ' THEN 0 ELSE 1 END', 'ASC', false);
        } else {
            $builder->where('k.id_mkdt', $idMkdt);
        }

        $kavlingInfo = $builder->limit(1)->get()->getRowArray() ?? [];

        $defaults = [
            'nama_jalan' => (string) ($kavlingInfo['nama_jalan'] ?? ''),
            'no_kavling' => (string) ($kavlingInfo['no_kavling'] ?? ''),
            'nama_cluster' => (string) ($kavlingInfo['nama_cluster'] ?? ''),
            'tipe_pricelist' => $kavlingInfo['tipe_pricelist'] ?? null,
            'tipe_rumah' => (string) ($kavlingInfo['tipe_rumah'] ?? ''),
        ];

        foreach ($defaults as $field => $fallbackValue) {
            $current = $isObject ? ($mkdt->{$field} ?? null) : ($mkdt[$field] ?? null);
            $isEmpty = $current === null || (is_string($current) && trim($current) === '');
            if ($isEmpty) {
                if ($isObject) {
                    $mkdt->{$field} = $fallbackValue;
                } else {
                    $mkdt[$field] = $fallbackValue;
                }
            }
        }

        return $mkdt;
    }

    public function formatBiayaMkdt($mkdt): array
    {
        $num = static fn ($value): float => (float) ($value ?? 0);

        if (! $mkdt) {
            return [];
        }

        $hargaUangMuka = $num($mkdt->harga_uang_muka ?? 0);
        $diskonUangMuka = $num($mkdt->harga_diskon_uang_muka ?? 0);
        $sbum = $num($mkdt->harga_sbum ?? 0);
        $administrasi = $num($mkdt->harga_administrasi ?? 0);
        $bphtb = $num($mkdt->harga_bphtb ?? 0);
        $biayaProses = $num($mkdt->harga_biaya_proses ?? 0);
        $ppn = $num($mkdt->harga_ppn ?? 0);
        $penambahanUm = $num($mkdt->harga_penambahan_um ?? 0);
        $penambahan = $num($mkdt->harga_penambahan ?? 0);
        $penambahanTanah = $num($mkdt->harga_penambahan_tanah ?? 0);

        $totalUm = $hargaUangMuka - $diskonUangMuka - $sbum;
        $totalBiayaLain = $administrasi + $bphtb + $biayaProses + $ppn + $penambahanUm + $penambahan + $penambahanTanah;

        return [
            'harga_jual' => $num($mkdt->harga_jual ?? 0),
            'harga_jual_net' => $num($mkdt->harga_jual_net ?? 0),
            'harga_kpr' => $num($mkdt->harga_kpr ?? 0),
            'harga_kpr_acc' => $num($mkdt->harga_kpr_acc ?? 0),
            'harga_uang_muka' => $hargaUangMuka,
            'harga_diskon_uang_muka' => $diskonUangMuka,
            'harga_sbum' => $sbum,
            'harga_administrasi' => $administrasi,
            'harga_bphtb' => $bphtb,
            'harga_biaya_proses' => $biayaProses,
            'harga_ppn' => $ppn,
            'harga_penambahan_um' => $penambahanUm,
            'harga_penambahan' => $penambahan,
            'harga_penambahan_tanah' => $penambahanTanah,
            'total_um' => $totalUm,
            'total_biaya_lain' => $totalBiayaLain,
            'total_tercatat' => $totalUm + $totalBiayaLain,
        ];
    }

    public function saveTagihan($request, int $actorId): array
    {
        $resp = ['token' => csrf_hash()];

        $idKavling = trim((string) $request->getVar('id_kavling'));
        $isGantiNama = trim((string) $request->getVar('is_ganti_nama'));
        $idMkdtOld = $request->getVar('id_mkdt_old');
        $idKonsumenOld = $request->getVar('id_konsumen_old');
        $isDataBaru = (int) ($request->getVar('mkdt_data_baru') ?? 0) === 1;

        $kons = [
            'id_kavling' => $idKavling,
            'id_mkdt' => $request->getPost('id_mkdt') ?: null,
            'no_spptb' => trim((string) $request->getPost('no_spptb')),
            'nama_konsumen' => trim((string) $request->getPost('nama_konsumen')),
            'nik' => trim((string) $request->getPost('nik_konsumen')),
            'alamat_konsumen' => trim((string) $request->getPost('alamat_konsumen')),
            'npwp' => trim((string) $request->getPost('npwp_konsumen')),
            'hp_konsumen' => trim((string) $request->getPost('hp_konsumen')),
            'status_konsumen' => trim((string) $request->getPost('status_konsumen')),
            'email_konsumen' => trim((string) $request->getPost('email_konsumen')),
            'nama_instansi' => trim((string) $request->getPost('nama_instansi')),
            'alamat_instansi' => trim((string) $request->getPost('alamat_instansi')),
            'tel_instansi' => trim((string) $request->getPost('tel_instansi')),
            'email_instansi' => trim((string) $request->getPost('email_instansi')),
            'alamat_surat' => trim((string) $request->getPost('alamat_surat')),
            'jenis_pekerjaan' => trim((string) $request->getPost('jenis_pekerjaan')),
            'lama_bekerja' => trim((string) $request->getPost('lama_bekerja')),
            'bidang_pekerjaan' => trim((string) $request->getPost('bidang_pekerjaan')),
            'status_pernikahan' => trim((string) $request->getPost('status_pernikahan')),
            'nama_pasangan' => trim((string) $request->getPost('nama_pasangan')),
            'nik_pasangan' => trim((string) $request->getPost('nik_pasangan')),
            'hp_pasangan' => trim((string) $request->getPost('hp_pasangan')),
            'status_pekerjaan_pasangan' => trim((string) $request->getPost('status_pekerjaan_pasangan')),
            'instansi_pasangan' => trim((string) $request->getPost('instansi_pasangan')),
            'sales' => trim((string) $request->getPost('sales')),
            'add_by' => $actorId,
            'edit_by' => $actorId,
        ];

        if ($isDataBaru) {
            $kons['id_mkdt'] = null;
        }

        $statusMkdt = trim((string) $request->getPost('dt-status_mkdt'));
        if ($statusMkdt === 'Batal') {
            $kons['keterangan'] = trim((string) $request->getVar('dt-keterangan_batal'));
        }
        $perluRefund = $statusMkdt === 'Batal'
            ? (int) (($request->getPost('dt-perlu_refund') ?? $request->getPost('dt_perlu_refund') ?? 0) == 1)
            : 0;

        $idKonsumen = $request->getPost('id_konsumen') ?: null;

        $mk = [
            'id_mkdt' => $kons['id_mkdt'],
            'id_konsumen' => null,
            'status_mkdt' => $statusMkdt,
            'id_hargajual' => $request->getPost('idk-harga_akhir'),
            'tgl_harga' => $request->getPost('mk-tgl_harga') ?: null,
            'harga_uang_muka' => (float) $this->num($request->getPost('mk-uang_muka')),
            'harga_jual' => (float) $this->num($request->getPost('mk-hargajual')),
            'harga_jual_net' => (float) $this->num($request->getPost('mk-hargajual_net')),
            'harga_administrasi' => (float) $this->num($request->getPost('mk-biaya_adm')),
            'harga_bphtb' => (float) $this->num($request->getPost('mk-bphtb')),
            'harga_biaya_proses' => (float) $this->num($request->getPost('mk-biaya_proses')),
            'harga_kpr' => (float) $this->num($request->getPost('mk-kpr')),
            'harga_ppn' => (float) $this->num($request->getPost('mk-ppn')),
            'harga_penambahan' => (float) $this->num($request->getPost('mk-harga_penambahan')),
            'harga_penambahan_tanah' => (float) $this->num($request->getPost('mk-harga_penambahan_tanah')),
            'harga_sbum' => (float) $this->num($request->getPost('mk-harga_sbum')),
            'promo' => trim((string) $request->getPost('promo')),
            'rincian' => $request->getPost('rincian'),
            'jenis_subsidi' => $request->getPost('jenis_subsidi'),
            'is_kpr' => $request->getPost('is_kpr'),
            'is_subsidi' => $request->getPost('is_subsidi'),
            'booking_fee' => (float) $this->num($request->getPost('dt-booking_fee')),
            'booking_tgl' => $request->getPost('dt-booking_tgl'),
            'perlu_refund' => $perluRefund,
            'keuangan_saved_by' => $actorId,
            'id_kavling' => $idKavling,
        ];

        $um = [
            'id_keuangan' => (array) $request->getVar('id_keuangan'),
            'berita_acara' => (array) $request->getVar('berita_acara'),
            'jatuh_tempo_tgl' => (array) $request->getVar('jatuh_tempo_tgl'),
            'nominal' => (array) $request->getVar('nominal'),
        ];

        if (! $idKavling) {
            return [
                'token' => csrf_hash(),
                'success' => false,
                'messages' => 'id_kavling wajib diisi',
            ];
        }
        if (! $kons['nama_konsumen']) {
            return [
                'token' => csrf_hash(),
                'success' => false,
                'messages' => 'Nama konsumen wajib diisi',
            ];
        }

        $db = $this->db;
        $db->transException(true);

        try {
            $db->transStart();

            $idKonsumen = $this->konsumenService->upsert($idKonsumen ? (int) $idKonsumen : null, $kons);
            if (! $idKonsumen) {
                throw new \RuntimeException('Gagal menyimpan data konsumen.');
            }

            $mk['id_konsumen'] = $idKonsumen;
            $mkResult = $this->getTransaksiService()->createOrUpdate(
                $kons['id_mkdt'] ? (int) $kons['id_mkdt'] : null,
                $mk,
                [
                    'is_ganti_nama' => $isGantiNama === 'Ganti Nama',
                    'is_ganti_kavling' => $isGantiNama === 'Ganti Kavling',
                    'id_mkdt_old' => $idMkdtOld,
                    'id_konsumen_old' => $idKonsumenOld,
                    'nama_konsumen' => $kons['nama_konsumen'],
                    'id_kavling' => $idKavling,
                    'actor_id' => $actorId,
                ]
            );

            $idMkdt = (int) $mkResult['id_mkdt'];
            $uniqId = $mkResult['uniq_id'] ?? null;

            $this->syncTagihan($idMkdt, $um, $actorId);

            $spptbFile = $request->getFile('file_spptb');
            $suratKuasa = $request->getFile('file_surat_kuasa');

            if ($spptbFile && $spptbFile->isValid() && ! $spptbFile->hasMoved()) {
                $pathSpptb = $this->storageService->store($spptbFile, 'uploads/spptb/' . date('Ymd'));
                $this->spptbRepo->insertFile($idMkdt, $pathSpptb, $actorId);
            }

            if ($suratKuasa && $suratKuasa->isValid() && ! $suratKuasa->hasMoved()) {
                $pathKuasa = $this->storageService->store($suratKuasa, 'uploads/spptb/lampiran/' . date('Ymd'));
                $this->spptbRepo->insertFile($idMkdt, $pathKuasa, $actorId);
            }

            $pesanNotif = $kons['id_mkdt']
                ? ('Melakukan perubahan data konsumen : ' . $kons['nama_konsumen'])
                : ('Booking kavling atas nama : ' . $kons['nama_konsumen']);

            $this->notif->tambah_notif(
                '3;4;9',
                $pesanNotif,
                $actorId,
                $idKavling,
                $idKonsumen,
                $kons['id_mkdt'] ? \App\Enums\NotificationEvent::DATA_KONSUMEN_UPDATE : \App\Enums\NotificationEvent::BOOKING_BARU,
                null,
                'siteplan/view?id_kavling=' . $idKavling . '&tab=konsumen'
            );

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal');
            }

            $resp['success'] = true;
            $resp['messages'] = $kons['id_mkdt'] ? 'Data berhasil diperbaharui' : 'Data berhasil ditambah';
            $resp['id_mkdt'] = $idMkdt;
            $resp['id_konsumen'] = $idKonsumen;
            $resp['uniq_id'] = $uniqId;
            return $resp;
        } catch (\Throwable $e) {
            if ($db->transStatus() !== false) {
                $db->transRollback();
            }
            return [
                'token' => csrf_hash(),
                'success' => false,
                'messages' => 'Gagal menyimpan data: ' . $e->getMessage(),
            ];
        }
    }

    public function getJatuhTempoByProyek(?int $idProyek = null): array
    {
        return $this->keuRepo->getJatuhTempoByProyek($idProyek);
    }

    public function getAllJatuhTempoRaw(?int $idProyek, array $params = [], ?string $today = null): array
    {
        $searchParam = $params['search'] ?? '';
        $search = is_array($searchParam)
            ? trim((string) ($searchParam['value'] ?? ''))
            : trim((string) $searchParam);

        $statusTempo = strtolower(trim((string) ($params['status_tempo'] ?? 'all')));
        if (! in_array($statusTempo, ['all', 'overdue', 'upcoming'], true)) {
            $statusTempo = 'all';
        }

        $page = (int) ($params['page'] ?? 1);
        if ($page < 1) {
            $page = 1;
        }

        $perPage = (int) ($params['per_page'] ?? 10);
        if ($perPage < 1) {
            $perPage = 10;
        }
        $perPage = min($perPage, 100);

        if ($idProyek === null || $idProyek <= 0) {
            return [
                'items' => [],
                'meta' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => 0,
                    'total_pages' => 1,
                    'total_tagihan' => 0,
                    'total_overdue_units' => 0,
                    'total_nominal' => 0.0,
                ],
            ];
        }

        $todayYmd = $today !== null && trim($today) !== ''
            ? substr(trim($today), 0, 10)
            : date('Y-m-d');
        $cutoffDate = date('Y-m-d', strtotime($todayYmd . ' +7 days'));

        $rows = $this->keuRepo->getAllJatuhTempoRaw($idProyek, $cutoffDate);
        $grouped = [];

        foreach ($rows as $row) {
            $r = is_array($row) ? (object) $row : $row;
            $idMkdt = (int) ($r->id_mkdt ?? 0);
            if ($idMkdt <= 0) {
                continue;
            }

            $jtRaw = trim((string) ($r->jatuh_tempo_tgl ?? ''));
            $jtYmd = $jtRaw !== '' ? substr($jtRaw, 0, 10) : '';
            $isOverdue = ($jtYmd !== '' && $jtYmd < $todayYmd);
            $nominal = (float) ($r->nominal ?? 0);

            if (! isset($grouped[$idMkdt])) {
                $tipeRumah = trim((string) ($r->tipe_rumah ?? ''));
                $grouped[$idMkdt] = [
                    'id_mkdt' => $idMkdt,
                    'id_kavling' => (int) ($r->id_kavling ?? 0),
                    'nama_konsumen' => (string) ($r->nama_konsumen ?? ''),
                    'hp_konsumen' => (string) ($r->hp_konsumen ?? ''),
                    'nama_proyek' => (string) ($r->nama_proyek ?? ''),
                    'nama_cluster' => (string) ($r->nama_cluster ?? ''),
                    'nama_jalan' => (string) ($r->nama_jalan ?? ''),
                    'no_kavling' => (string) ($r->no_kavling ?? ''),
                    'tipe_rumah' => $tipeRumah !== '' ? $tipeRumah : '-',
                    'status_mkdt' => (string) ($r->status_mkdt ?? ''),
                    'is_lunas' => (int) ($r->is_lunas ?? 0),
                    'earliest_jatuh_tempo' => $jtYmd !== '' ? $jtYmd : null,
                    'overdue_count' => 0,
                    'total_nominal' => 0.0,
                    'tagihan_list' => [],
                ];
            }

            if ($jtYmd !== '' && ($grouped[$idMkdt]['earliest_jatuh_tempo'] === null || $jtYmd < $grouped[$idMkdt]['earliest_jatuh_tempo'])) {
                $grouped[$idMkdt]['earliest_jatuh_tempo'] = $jtYmd;
            }

            if ($isOverdue) {
                $grouped[$idMkdt]['overdue_count']++;
            }

            $grouped[$idMkdt]['total_nominal'] += $nominal;
            $grouped[$idMkdt]['tagihan_list'][] = [
                'berita_acara' => (string) ($r->berita_acara ?? ''),
                'nominal' => $nominal,
                'jatuh_tempo_tgl' => $jtYmd !== '' ? $jtYmd : null,
                'keterangan' => (string) ($r->keterangan ?? ''),
                'is_overdue' => $isOverdue,
            ];
        }

        $units = array_values($grouped);

        foreach ($units as &$unit) {
            usort($unit['tagihan_list'], static function (array $a, array $b): int {
                $da = $a['jatuh_tempo_tgl'] ?? '9999-12-31';
                $db = $b['jatuh_tempo_tgl'] ?? '9999-12-31';
                return strcmp((string) $da, (string) $db);
            });
        }
        unset($unit);

        usort($units, static function (array $a, array $b): int {
            $da = $a['earliest_jatuh_tempo'] ?? '9999-12-31';
            $db = $b['earliest_jatuh_tempo'] ?? '9999-12-31';
            $cmp = strcmp((string) $da, (string) $db);
            if ($cmp !== 0) {
                return $cmp;
            }
            return $a['id_mkdt'] <=> $b['id_mkdt'];
        });

        $filtered = array_values(array_filter($units, static function (array $unit) use ($search, $statusTempo): bool {
            if ($statusTempo === 'overdue' && $unit['overdue_count'] <= 0) {
                return false;
            }
            if ($statusTempo === 'upcoming' && $unit['overdue_count'] > 0) {
                return false;
            }
            if ($search === '') {
                return true;
            }

            $haystacks = [
                $unit['nama_konsumen'],
                $unit['nama_jalan'],
                $unit['no_kavling'],
                trim($unit['nama_jalan'] . ' ' . $unit['no_kavling']),
                $unit['nama_cluster'],
                $unit['tipe_rumah'],
            ];
            foreach ($unit['tagihan_list'] as $tagihan) {
                $haystacks[] = $tagihan['berita_acara'];
                $haystacks[] = $tagihan['keterangan'];
            }

            foreach ($haystacks as $value) {
                if ($value !== '' && mb_stripos((string) $value, $search) !== false) {
                    return true;
                }
            }

            return false;
        }));

        $total = count($filtered);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $totalTagihan = 0;
        $totalOverdueUnits = 0;
        $totalNominal = 0.0;

        foreach ($filtered as $unit) {
            $totalTagihan += count($unit['tagihan_list']);
            if ($unit['overdue_count'] > 0) {
                $totalOverdueUnits++;
            }
            $totalNominal += $unit['total_nominal'];
        }

        $offset = ($page - 1) * $perPage;
        $items = array_slice($filtered, $offset, $perPage);

        return [
            'items' => $items,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
                'total_tagihan' => $totalTagihan,
                'total_overdue_units' => $totalOverdueUnits,
                'total_nominal' => $totalNominal,
            ],
        ];
    }

    public function getListTagihanRaw($request, $status = null, ?array $input = null): array
    {
        $params = $this->readRawInput($request, $input);
        $status = $status ?? 'Booking';
        $builder = $this->keuRepo->getBelumLunasQuery($status);
        $this->applyTagihanFilters($builder, $request, 'keuangan.jatuh_tempo_tgl', $params);

        $paged = $this->paginateRawBuilder($builder, $request, ['c.nama_konsumen', 'k.no_kavling'], $params);
        $canManage = function_exists('in_groups') && in_groups(['1', '3']);

        $items = array_map(static function ($row) use ($canManage): array {
            $tot = (float) ($row->um ?? 0) + (float) ($row->adm ?? 0) + (float) ($row->bb ?? 0);
            $sb = (float) ($row->total_um ?? 0) + (float) ($row->total_adm ?? 0) + (float) ($row->total_bb ?? 0);

            return [
                'id_mkdt' => (int) ($row->id_mkdt ?? 0),
                'id_kavling' => (int) ($row->id_kavling ?? 0),
                'id_konsumen' => (int) ($row->id_konsumen ?? 0),
                'nama_proyek' => (string) ($row->nama_proyek ?? ''),
                'nama_cluster' => (string) ($row->nama_cluster ?? ''),
                'nama_jalan' => (string) ($row->nama_jalan ?? ''),
                'no_kavling' => (string) ($row->no_kavling ?? ''),
                'id_tipe' => $row->id_tipe ?? null,
                'no_tipe_rumah' => (string) ($row->no_tipe_rumah ?? ''),
                'tipe_rumah' => (string) ($row->tipe_rumah ?? ''),
                'nama_konsumen' => (string) ($row->nama_konsumen ?? ''),
                'alamat_konsumen' => (string) ($row->alamat_konsumen ?? ''),
                'hp_konsumen' => (string) ($row->hp_konsumen ?? ''),
                'booking_tgl' => $row->booking_tgl ?? null,
                'jatuh_tempo_tgl' => $row->jatuh_tempo_tgl ?? null,
                'is_kpr' => (int) ($row->is_kpr ?? 0),
                'jenis_pembayaran' => ((int) ($row->is_kpr ?? 0)) === 1 ? 'KPR' : 'TUNAI',
                'berita_acara' => (string) ($row->berita_acara ?? ''),
                'keterangan' => (string) ($row->keterangan ?? ''),
                'nominal' => (float) ($row->nominal ?? 0),
                'total_tagihan' => $tot,
                'sudah_bayar' => $sb,
                'sisa_tagihan' => $tot - $sb,
                'permissions' => ['can_pay' => $canManage],
            ];
        }, $paged['rows']);

        return ['items' => $items, 'meta' => $paged['meta']];
    }

    public function getListTagihanGroupedRaw($request, ?array $input = null): array
    {
        $params = $this->readRawInput($request, $input);
        $statusLunas = $params['status_lunas'] ?? null;
        if ($statusLunas === 'all') {
            $builder = $this->keuRepo->getAllGroupedQuery();
        } elseif ($statusLunas === 'jatuh_tempo') {
            $builder = $this->keuRepo->getBelumLunasGroupedQuery();
            $builder->where('keu_agg.jatuh_tempo_tgl <=', date('Y-m-d'));
        } else {
            $builder = $this->keuRepo->getBelumLunasGroupedQuery();
        }

        $this->applyTagihanFilters($builder, $request, 'keu_agg.jatuh_tempo_tgl', $params);

        $paged = $this->paginateRawBuilder($builder, $request, ['c.nama_konsumen', 'k.no_kavling', 'j.nama_jalan'], $params);
        $canManage = function_exists('in_groups') && in_groups(['1', '3']);
        $today = new \DateTime(date('Y-m-d'));

        $items = array_map(static function ($row) use ($canManage, $today): array {
            $jtRaw = $row->jatuh_tempo_tgl ?? null;
            $overdueDays = 0;
            if (! empty($jtRaw)) {
                $jtDate = new \DateTime((string) $jtRaw);
                $diffDays = (int) $today->diff($jtDate)->format('%r%a');
                if ($diffDays < 0) {
                    $overdueDays = abs($diffDays);
                }
            }

            return [
                'id_mkdt' => (int) ($row->id_mkdt ?? 0),
                'id_kavling' => (int) ($row->id_kavling ?? 0),
                'id_konsumen' => (int) ($row->id_konsumen ?? 0),
                'nama_proyek' => (string) ($row->nama_proyek ?? ''),
                'nama_cluster' => (string) ($row->nama_cluster ?? ''),
                'nama_jalan' => (string) ($row->nama_jalan ?? ''),
                'no_kavling' => (string) ($row->no_kavling ?? ''),
                'tipe_pricelist' => $row->tipe_pricelist ?? null,
                'no_tipe_rumah' => (string) ($row->no_tipe_rumah ?? ''),
                'tipe_rumah' => (string) ($row->tipe_rumah ?? ''),
                'nama_konsumen' => (string) ($row->nama_konsumen ?? ''),
                'booking_tgl' => $row->booking_tgl ?? null,
                'jatuh_tempo_tgl' => $jtRaw,
                'jumlah_tagihan' => (int) ($row->jumlah_tagihan ?? 0),
                'is_overdue' => $overdueDays > 0,
                'overdue_days' => $overdueDays,
                'is_kpr' => (int) ($row->is_kpr ?? 0),
                'jenis_pembayaran' => ((int) ($row->is_kpr ?? 0)) === 1 ? 'KPR' : 'TUNAI',
                'total_tagihan' => (float) ($row->total_tagihan ?? 0),
                'sudah_bayar' => (float) ($row->sudah_bayar ?? 0),
                'sisa_tagihan' => (float) ($row->sisa_tagihan ?? 0),
                'perlu_rekonsiliasi' => (int) ($row->perlu_rekonsiliasi ?? 0) === 1,
                'permissions' => ['can_pay' => $canManage],
            ];
        }, $paged['rows']);

        return ['items' => $items, 'meta' => $paged['meta']];
    }

    public function getRiwayatBayarRaw($request, ?array $input = null): array
    {
        $params = $this->readRawInput($request, $input);
        $idProyek = resolve_active_proyek_id($params['id_proyek'] ?? null);
        if ($idProyek === null) {
            return [
                'items' => [],
                'meta' => ['page' => 1, 'per_page' => 25, 'total' => 0],
            ];
        }

        $builder = $this->pembayaranRepo->getRiwayatBayarRawQuery(
            $idProyek,
            $params['id_cluster'] ?? null,
            $params['id_jalan'] ?? null,
            $params['tanggal_mulai'] ?? null,
            $params['tanggal_selesai'] ?? null
        );

        $paged = $this->paginateRawBuilder($builder, $request, ['c.nama_konsumen', 'k.no_kavling', 'j.nama_jalan', 'lp.payment_type', 'u.username'], $params);
        $paymentIds = array_map(static fn ($row): int => (int) ($row->id_pembayaran ?? 0), $paged['rows']);
        $detailsByPayment = $this->pembayaranRepo->getDetailsByPaymentIds($paymentIds);
        $allocationsByPayment = $this->getLogPembayaranTagihanRepo()->getAllocationsByPaymentIds($paymentIds);
        $canManage = function_exists('in_groups') && in_groups(['1', '3']);

        $items = array_map(static function ($row) use ($detailsByPayment, $allocationsByPayment, $canManage): array {
            $idPembayaran = (int) ($row->id_pembayaran ?? 0);

            return [
                'id_pembayaran' => $idPembayaran,
                'id_mkdt' => (int) ($row->id_mkdt ?? 0),
                'id_kavling' => (int) ($row->id_kavling ?? 0),
                'id_proyek' => $row->id_proyek !== null ? (int) $row->id_proyek : null,
                'nama_konsumen' => (string) ($row->nama_konsumen ?? ''),
                'nama_cluster' => (string) ($row->nama_cluster ?? ''),
                'nama_jalan' => (string) ($row->nama_jalan ?? ''),
                'no_kavling' => (string) ($row->no_kavling ?? ''),
                'tipe_pricelist' => $row->tipe_pricelist ?? null,
                'tipe_rumah' => (string) ($row->tipe_rumah ?? ''),
                'nominal' => (float) ($row->nominal ?? 0),
                'tanggal_bayar' => $row->tanggal_bayar ?? null,
                'payment_type' => (string) ($row->payment_type ?? ''),
                'keterangan' => (string) ($row->keterangan ?? ''),
                'detail_items' => $detailsByPayment[$idPembayaran] ?? [],
                'tagihan_allocations' => $allocationsByPayment[$idPembayaran] ?? [],
                'detail_items_text' => (string) ($row->detail_items ?? ''),
                'username' => (string) ($row->username ?? ''),
                'created_at' => $row->created_at ?? null,
                'permissions' => [
                    'can_print' => true,
                    'can_delete' => $canManage,
                ],
            ];
        }, $paged['rows']);

        return ['items' => $items, 'meta' => $paged['meta']];
    }

    public function getListRiwayatSuratRaw($request, ?array $input = null): array
    {
        $params = $this->readRawInput($request, $input);
        $idProyek = resolve_active_proyek_id($params['id_proyek'] ?? null);
        if ($idProyek === null) {
            return [
                'items' => [],
                'meta' => ['page' => 1, 'per_page' => 25, 'total' => 0],
            ];
        }

        $builder = $this->keuRepo->getRiwayatSuratQuery(
            (int) $idProyek,
            $params['id_cluster'] ?? null,
            $params['id_jalan'] ?? null,
            $params['status_tagihan'] ?? null
        );

        $paged = $this->paginateRawBuilder($builder, $request, ['i.no_inv', 'i.nomor_surat', 'c.nama_konsumen', 'k.no_kavling', 'j.nama_jalan'], $params);
        $items = array_map(function ($row): array {
            $noInv = (string) ($row->no_inv ?? '');
            $signedStatus = (int) ($row->is_signed_direktur ?? 0);
            $tagihanNominal = $this->calculateInvoiceTagihanNominal($row->tagihan ?? null);

            return [
                'no_inv' => $noInv,
                'nomor_surat' => (string) ($row->nomor_surat ?? ''),
                'id_mkdt' => $row->id_mkdt !== null ? (int) $row->id_mkdt : null,
                'id_kavling' => $row->id_kavling !== null ? (int) $row->id_kavling : null,
                'id_konsumen' => $row->id_konsumen !== null ? (int) $row->id_konsumen : null,
                'id_kopsurat' => $row->id_kopsurat !== null ? (int) $row->id_kopsurat : null,
                'tanggal_invoice' => $row->tanggal_invoice ?? null,
                'tanggal_jatuh_tempo' => $row->tanggal_jatuh_tempo ?? null,
                'status_tagihan' => (string) ($row->status_tagihan ?? ''),
                'is_signed_direktur' => $signedStatus === 1,
                'is_signed_direktur_status' => $signedStatus,
                'signed_at' => $row->signed_at ?? null,
                'signed_by' => $row->signed_by !== null ? (int) $row->signed_by : null,
                'date_add' => $row->date_add ?? null,
                'date_edit' => $row->date_edit ?? null,
                'tanggal_ubah_status' => $row->tanggal_ubah_status ?? null,
                'keterangan_status' => (string) ($row->keterangan_status ?? ''),
                'tagihan' => $row->tagihan ?? null,
                'tagihan_nominal' => $tagihanNominal,
                'total_nominal' => $tagihanNominal,
                'download_api_url' => $noInv !== '' ? '/api/keuangan/print/penagihan/' . rawurlencode($noInv) : null,
                'nama_konsumen' => (string) ($row->nama_konsumen ?? ''),
                'no_kavling' => (string) ($row->no_kavling ?? ''),
                'nama_jalan' => (string) ($row->nama_jalan ?? ''),
                'nama_cluster' => (string) ($row->nama_cluster ?? ''),
                'tipe_pricelist' => $row->tipe_pricelist ?? null,
                'tipe_rumah' => (string) ($row->tipe_rumah ?? ''),
                'pembuat' => (string) ($row->pembuat ?? ''),
            ];
        }, $paged['rows']);

        return ['items' => $items, 'meta' => $paged['meta']];
    }

    private function readRawInput($request, ?array $input = null): array
    {
        if (is_array($input)) {
            return $input;
        }

        if (! is_object($request)) {
            return [];
        }

        $query = method_exists($request, 'getGet') ? $request->getGet() : [];
        $query = is_array($query) ? $query : [];

        $post = method_exists($request, 'getPost') ? $request->getPost() : [];
        $post = is_array($post) ? $post : [];

        $json = [];
        if (method_exists($request, 'getHeaderLine')) {
            $contentType = strtolower((string) $request->getHeaderLine('Content-Type'));
            if (str_contains($contentType, 'application/json')) {
                try {
                    $decoded = method_exists($request, 'getJSON') ? $request->getJSON(true) : null;
                    if (is_array($decoded)) {
                        $json = $decoded;
                    }
                } catch (\Throwable) {
                    if (method_exists($request, 'getBody')) {
                        $decoded = json_decode((string) $request->getBody(), true);
                        if (is_array($decoded)) {
                            $json = $decoded;
                        }
                    }
                }
            }
        }

        return array_merge($query, $post, $json);
    }

    private function calculateInvoiceTagihanNominal(mixed $rawTagihan): float
    {
        if ($rawTagihan === null || $rawTagihan === '') {
            return 0.0;
        }

        $decoded = null;
        if (is_array($rawTagihan)) {
            $decoded = $rawTagihan;
        } elseif (is_string($rawTagihan)) {
            $normalized = trim(str_replace('&quot;', '"', $rawTagihan));
            if ($normalized !== '' && (str_starts_with($normalized, '[') || str_starts_with($normalized, '{'))) {
                $parsed = json_decode($normalized, true);
                if (is_array($parsed)) {
                    $decoded = $parsed;
                }
            } elseif ($normalized !== '' && preg_match('/Total\s+Tagihan<\/t[hd]>\s*<t[hd][^>]*>([^<]+)<\/t[hd]>/i', $normalized, $matches)) {
                $clean = preg_replace('/[^\d.-]/', '', str_replace(',', '', trim($matches[1])));
                return is_numeric($clean) ? (float) $clean : 0.0;
            }
        }

        if (! is_array($decoded)) {
            return 0.0;
        }

        $total = 0.0;
        foreach ($decoded as $item) {
            if (! is_array($item)) {
                continue;
            }
            $val = $item['nominal'] ?? 0;
            if (is_string($val)) {
                $val = str_replace(',', '', trim($val));
            }
            if (is_numeric($val)) {
                $total += (float) $val;
            }
        }

        return $total;
    }

    private function applyTagihanFilters($builder, $request, string $jtColumn, ?array $params = null): void
    {
        $params = $this->readRawInput($request, $params);
        $idProyek = resolve_active_proyek_id($params['id_proyek'] ?? null);
        if ($idProyek) {
            $builder->where('p.id_proyek', $idProyek);
        }
        if (! empty($params['id_cluster'])) {
            $builder->where('cl.id_cluster', $params['id_cluster']);
        }
        if (! empty($params['id_jalan'])) {
            $builder->where('j.id_jalan', $params['id_jalan']);
        }

        $isKpr = $params['is_kpr'] ?? null;
        if ($isKpr !== null && $isKpr !== '') {
            $builder->where('m.is_kpr', $isKpr);
        }

        $bookingRange = $params['booking_tgl_range'] ?? null;
        if (! empty($bookingRange)) {
            $dates = explode(' to ', (string) $bookingRange);
            if (count($dates) === 2) {
                $builder->where('m.booking_tgl >=', $dates[0]);
                $builder->where('m.booking_tgl <=', $dates[1]);
            } elseif (count($dates) === 1) {
                $builder->where('m.booking_tgl', $dates[0]);
            }
        }

        $jatuhTempoRange = $params['jatuh_tempo_tgl_range'] ?? null;
        if (! empty($jatuhTempoRange)) {
            $dates = explode(' to ', (string) $jatuhTempoRange);
            if (count($dates) === 2) {
                $builder->where($jtColumn . ' >=', $dates[0]);
                $builder->where($jtColumn . ' <=', $dates[1]);
            } elseif (count($dates) === 1) {
                $builder->where($jtColumn, $dates[0]);
            }
        }
    }

    private function paginateRawBuilder($builder, $request, array $searchColumns, ?array $params = null): array
    {
        $params = $this->readRawInput($request, $params);
        $searchParam = $params['search'] ?? null;
        $searchValue = is_array($searchParam)
            ? trim((string) ($searchParam['value'] ?? ''))
            : trim((string) ($searchParam ?? $params['search_value'] ?? ''));

        if ($searchValue !== '' && $searchColumns !== []) {
            $builder->groupStart();
            foreach ($searchColumns as $index => $column) {
                if ($index === 0) {
                    $builder->like($column, $searchValue);
                } else {
                    $builder->orLike($column, $searchValue);
                }
            }
            $builder->groupEnd();
        }

        $perPage = (int) ($params['per_page'] ?? $params['length'] ?? 25);
        if ($perPage <= 0) {
            $perPage = 25;
        }
        $perPage = min($perPage, 200);

        $page = (int) ($params['page'] ?? 0);
        if ($page <= 0) {
            $start = max(0, (int) ($params['start'] ?? 0));
            $page = (int) floor($start / $perPage) + 1;
        } else {
            $start = ($page - 1) * $perPage;
        }

        $total = $builder->countAllResults(false);
        $rows = $builder->limit($perPage, $start)->get()->getResult();

        return [
            'rows' => $rows,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
            ],
        ];
    }

    /**
     * Ensure DataTables query keys (columns, search) exist as safe arrays
     * when endpoints are called without a standard DataTables payload.
     */
    private function ensureDataTableRequestDefaults($request): void
    {
        $targets = [];
        if (is_object($request)) {
            $targets[] = $request;
        }

        $serviceRequest = \Config\Services::request();
        if (is_object($serviceRequest) && $serviceRequest !== $request) {
            $targets[] = $serviceRequest;
        }

        foreach ($targets as $target) {
            if (! method_exists($target, 'getGet') || ! method_exists($target, 'setGlobal')) {
                continue;
            }

            $get = $target->getGet();
            $get = is_array($get) ? $get : [];
            $post = method_exists($target, 'getPost') ? $target->getPost() : [];
            $post = is_array($post) ? $post : [];

            $varColumns = method_exists($target, 'getVar') ? $target->getVar('columns') : null;
            $rawColumns = method_exists($target, 'getGetPost')
                ? $target->getGetPost('columns')
                : ($get['columns'] ?? $post['columns'] ?? null);

            if (! is_array($rawColumns)) {
                $fallbackColumns = is_array($varColumns) ? $varColumns : [];
                $get['columns'] = $fallbackColumns;
                if (array_key_exists('columns', $post)) {
                    $post['columns'] = $fallbackColumns;
                }
            }

            $varSearch = method_exists($target, 'getVar') ? $target->getVar('search') : null;
            $rawSearch = method_exists($target, 'getGetPost')
                ? $target->getGetPost('search')
                : ($get['search'] ?? $post['search'] ?? null);

            if (! is_array($rawSearch) || ! array_key_exists('value', $rawSearch)) {
                $safeSearch = (is_array($varSearch) && array_key_exists('value', $varSearch))
                    ? $varSearch
                    : ['value' => is_string($varSearch) ? $varSearch : ''];
                $get['search'] = $safeSearch;
                if (array_key_exists('search', $post)) {
                    $post['search'] = $safeSearch;
                }
            }

            $target->setGlobal('get', $get);
            if (method_exists($target, 'getPost')) {
                $target->setGlobal('post', $post);
            }
        }
    }

    public function setTanggalKirim($no_inv): void
    {
        $inv = $this->db->table('invoice_log')->select('tanggal_kirim')->where('no_inv', $no_inv)->get()->getRow();
        if ($inv && empty($inv->tanggal_kirim)) {
            $this->db->table('invoice_log')->where('no_inv', $no_inv)->update(['tanggal_kirim' => date('Y-m-d H:i:s')]);
        }
    }
}
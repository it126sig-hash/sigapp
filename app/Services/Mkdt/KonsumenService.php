<?php

namespace App\Services\Mkdt;

use App\Models\KonsumenModel;
use App\Repositories\Mkdt\KonsumenRepository;
use App\Repositories\KavlingRepository;
use App\Repositories\Transaksi\KavlingRepository as CanonicalKavlingRepository;

class KonsumenService
{
    protected $model;
    protected $konsRepo;
    protected $kavlingRepo;

    public function __construct(
        ?KonsumenModel $model = null,
        ?KonsumenRepository $konsRepo = null,
        ?CanonicalKavlingRepository $kavlingRepo = null
    ) {
        $this->model       = $model ?? model(KonsumenModel::class);
        $this->konsRepo    = $konsRepo ?? new KonsumenRepository();
        $this->kavlingRepo = $kavlingRepo ?? new KavlingRepository();
    }

    /**
     * @return int id_konsumen
     */
    public function upsert(?int $idKonsumen, array $data): ?int
    {
        if (empty($idKonsumen)) {
            if (!$this->model->insert($data)) return null;
            return (int) $this->model->getInsertID();
        }
        if (!$this->model->update($idKonsumen, $data)) return null;
        return (int) $idKonsumen;
    }

    public function getKonsumenTransaksi($id_mkdt, $select = [])
    {
        if (empty($id_mkdt) || (int) $id_mkdt <= 0) {
            return null;
        }

        return $this->konsRepo->getKonsumenTransaksi((int) $id_mkdt, $select);
    }

    public function getByIDKavling($id_kavling)
    {
        if (empty($id_kavling) || (int) $id_kavling <= 0) {
            return null;
        }

        $kaVling = $this->kavlingRepo->getKavlingById((int) $id_kavling);
        if ($kaVling && ! empty($kaVling->id_mkdt)) {
            $konsumen = $this->getKonsumenTransaksi((int) $kaVling->id_mkdt, ['konsumen.nama_konsumen', 'mkdt.booking_tgl', 'harga_jual']);
            return $konsumen;
        }
        return null;
    }
}

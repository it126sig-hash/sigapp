<?php

namespace App\Models;

use CodeIgniter\Model;

class ProduksiJalanSegmenModel extends Model
{
    protected $table          = 'produksi_jalan_segmen';
    protected $primaryKey     = 'id';
    protected $returnType     = 'object';
    protected $useSoftDeletes = true;
    protected $allowedFields  = [
        'id_others',
        'nama_segmen',
        'titik_awal',
        'titik_akhir',
        'progres',
        'jenis_pekerjaan',
        'produksi_luas',
        'keterangan',
        'add_by',
        'edit_by',
    ];
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';
    protected $deletedField   = 'deleted_at';
    protected $skipValidation = true;
}

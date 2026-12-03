<?php

namespace App\Models;

use CodeIgniter\Model;

class CalonKonsumenModel extends Model
{
    protected $table            = 'calon_konsumen';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $dateFormat       = 'datetime';
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';

    protected $allowedFields = [
        'id_proyek',
        'nama_konsumen',
        'alamat',
        'kontak',
        'id_kavling',
        'id_sales',
        'nama_sales',
        'keterangan_sales',
        'sumber_sales',
        'status',
        'tarik_status',
        'id_mkdt_terkait',
        'ditarik_at',
        'ditarik_by',
        'created_by',
        'updated_by',
    ];
}

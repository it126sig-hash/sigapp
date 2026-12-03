<?php

namespace App\Models;

use CodeIgniter\Model;

class CalonKonsumenCatatanLogModel extends Model
{
    protected $table            = 'calon_konsumen_catatan_log';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'id_calon_konsumen',
        'id_proyek',
        'id_kavling',
        'sumber_sales',
        'catatan',
        'add_by',
        'created_at',
    ];
}

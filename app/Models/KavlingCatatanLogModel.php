<?php

namespace App\Models;

use CodeIgniter\Model;

class KavlingCatatanLogModel extends Model
{
    protected $table            = 'kavling_catatan_log';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_proyek',
        'id_kavling',
        'id_mkdt',
        'departemen',
        'konteks',
        'catatan',
        'batch_uuid',
        'add_by',
        'created_at',
    ];

    protected $useTimestamps = false;
}

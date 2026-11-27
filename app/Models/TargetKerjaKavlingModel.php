<?php

namespace App\Models;

use CodeIgniter\Model;

class TargetKerjaKavlingModel extends Model
{
    protected $table            = 'target_kerja_kavling';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_target_kerja',
        'id_kavling',
        'created_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}

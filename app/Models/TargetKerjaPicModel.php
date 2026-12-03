<?php

namespace App\Models;

use CodeIgniter\Model;

class TargetKerjaPicModel extends Model
{
    protected $table            = 'target_kerja_pic';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_target_kerja',
        'user_id',
        'created_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}

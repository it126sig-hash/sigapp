<?php

namespace App\Models;

use CodeIgniter\Model;

class TargetKerjaKomentarModel extends Model
{
    protected $table            = 'target_kerja_komentar';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $allowedFields    = [
        'id_target_kerja',
        'parent_id',
        'user_id',
        'komentar',
        'tagged_user_ids',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';
}

<?php

namespace App\Models;

use CodeIgniter\Model;

class CalonKonsumenRequestModel extends Model
{
    protected $table            = 'calon_konsumen_requests';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $dateFormat       = 'datetime';
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'id_calon_konsumen',
        'id_proyek',
        'target_tujuan',
        'id_kavling_tujuan',
        'catatan_request',
        'status',
        'requested_by',
        'responded_by',
        'responded_at',
        'catatan_respon',
    ];
}

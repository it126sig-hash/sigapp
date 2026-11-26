<?php

namespace App\Models;

use CodeIgniter\Model;

class CashoutSourceModel extends Model
{
    protected $table            = 'cashout_source';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_cashout',
        'source_type',
        'source_id',
        'nominal_covered',
        'nominal_snapshot',
        'id_spp',
        'add_by',
        'created_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}

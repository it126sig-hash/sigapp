<?php

namespace App\Models;

use CodeIgniter\Model;

class CashoutAlokasiModel extends Model
{
    protected $table            = 'cashout_alokasi';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_cashout',
        'target_type',
        'id_kavling',
        'nominal',
        'allocation_type',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}

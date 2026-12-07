<?php

namespace App\Models;

use CodeIgniter\Model;

class CoaItemDefaultModel extends Model
{
    protected $table            = 'coa_item_default';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_proyek',
        'id_item_cashout',
        'id_coa',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}

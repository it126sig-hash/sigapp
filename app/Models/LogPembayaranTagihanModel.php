<?php

namespace App\Models;

use CodeIgniter\Model;

class LogPembayaranTagihanModel extends Model
{
    protected $table            = 'log_pembayaran_tagihan';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pembayaran',
        'id_keuangan',
        'id_mkdt',
        'nominal_alokasi',
        'is_auto',
        'urutan',
        'add_by',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}

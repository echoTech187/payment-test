<?php

namespace App\Models;

use CodeIgniter\Model;

class TransactionModel extends Model
{
    protected $table            = 'transactions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'transaction_id', 'merchant_id', 'order_id', 'amount', 
        'currency', 'status', 'created_at', 'paid_at'
    ];
}

<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;
use App\Models\TransactionModel;

class Transactions extends BaseController
{
    use ResponseTrait;

    public function create()
    {
        $json = $this->request->getJSON();

        if (!$json) {
            return $this->failValidationErrors('Invalid JSON');
        }

        $merchantId = $json->merchant_id ?? null;
        $orderId = $json->order_id ?? null;
        $amount = $json->amount ?? 0;
        $currency = $json->currency ?? 'IDR';

        if (!$merchantId || !$orderId) {
            return $this->failValidationErrors('merchant_id and order_id are required');
        }

        if ($amount <= 0) {
            return $this->failValidationErrors('amount must be greater than 0');
        }

        $transactionModel = new TransactionModel();
        
        $transactionId = 'TXN' . strtoupper(uniqid());

        $data = [
            'transaction_id' => $transactionId,
            'merchant_id'    => $merchantId,
            'order_id'       => $orderId,
            'amount'         => $amount,
            'currency'       => $currency,
            'status'         => 'PENDING'
        ];

        try {
            $db = \Config\Database::connect();
            $transactionModel->insert($data);
            
            // Basic Logging
            log_message('info', "Transaction created: {$transactionId} for Order: {$orderId}");

            return $this->respond([
                'transaction_id' => $transactionId,
                'status'         => 'PENDING'
            ], 201);
            
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException $e) {
            // Check for duplicate entry which is error code 1062 in MySQL
            if (strpos($e->getMessage(), 'Duplicate entry') !== false || strpos($e->getMessage(), '1062') !== false) {
                // Return existing transaction
                $existing = $transactionModel->where([
                    'merchant_id' => $merchantId, 
                    'order_id' => $orderId
                ])->first();

                if ($existing) {
                    return $this->respond([
                        'transaction_id' => $existing['transaction_id'],
                        'status'         => $existing['status'],
                        'message'        => 'Duplicate order_id detected'
                    ], 200);
                }
            }
            
            log_message('error', "Transaction creation failed: " . $e->getMessage());
            return $this->failServerError('Database error occurred');
        } catch (\Exception $e) {
            log_message('error', "Transaction creation failed: " . $e->getMessage());
            return $this->failServerError('An error occurred');
        }
    }

    public function status($transactionId)
    {
        $transactionModel = new TransactionModel();
        $transaction = $transactionModel->where('transaction_id', $transactionId)->first();

        if (!$transaction) {
            return $this->failNotFound('Transaction not found');
        }
        
        // Return without the internal PK
        return $this->respond([
            'transaction_id' => $transaction['transaction_id'],
            'merchant_id'    => $transaction['merchant_id'],
            'order_id'       => $transaction['order_id'],
            'amount'         => (int) $transaction['amount'],
            'currency'       => $transaction['currency'],
            'status'         => $transaction['status'],
            'created_at'     => $transaction['created_at'],
            'paid_at'        => $transaction['paid_at']
        ]);
    }
}

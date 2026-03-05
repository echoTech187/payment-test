<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;
use App\Models\PaymentModel;

class Payments extends BaseController
{
    use ResponseTrait;

    public function process()
    {
        $json = $this->request->getJSON();

        if (!$json) {
            return $this->failValidationErrors('Invalid JSON');
        }

        $transactionId = $json->transaction_id ?? null;
        $paymentMethod = $json->payment_method ?? null;

        if (!$transactionId || !$paymentMethod) {
            return $this->failValidationErrors('transaction_id and payment_method are required');
        }

        $db = \Config\Database::connect();
        
        try {
            $db->transException(true)->transStart();
            
            // Concurrency handling: lock the row FOR UPDATE
            $transaction = $db->query(
                "SELECT * FROM transactions WHERE transaction_id = ? FOR UPDATE", 
                [$transactionId]
            )->getRowArray();

            if (!$transaction) {
                $db->transRollback();
                return $this->failNotFound('Transaction not found');
            }

            if ($transaction['status'] !== 'PENDING') {
                $db->transRollback();
                return $this->respond([
                    'transaction_id' => $transactionId,
                    'message'        => 'Transaction already processed or failed',
                    'status'         => $transaction['status']
                ], 400); // Bad Request
            }

            // Bonus: Payment Failure Simulation
            if ($paymentMethod === 'FAILED_TEST') {
                $db->table('transactions')
                   ->where('transaction_id', $transactionId)
                   ->update(['status' => 'FAILED']);
                   
                $db->transComplete();
                
                log_message('info', "Payment failed for transaction: {$transactionId}");
                
                return $this->respond([
                    'transaction_id' => $transactionId,
                    'status'         => 'FAILED'
                ]);
            }

            $now = date('Y-m-d H:i:s');

            // Update transaction
            $db->table('transactions')
               ->where('transaction_id', $transactionId)
               ->update([
                   'status'  => 'SUCCESS',
                   'paid_at' => $now
               ]);

            // Insert into payments table
            $paymentModel = new PaymentModel();
            $paymentModel->insert([
                'transaction_id' => $transactionId,
                'payment_method' => $paymentMethod,
                'paid_at'        => $now
            ]);

            $db->transComplete();
            
            log_message('info', "Payment successful for transaction: {$transactionId}");

            return $this->respond([
                'transaction_id' => $transactionId,
                'status'         => 'SUCCESS'
            ]);

        } catch (\CodeIgniter\Database\Exceptions\DatabaseException $e) {
            $db->transRollback();
            log_message('error', "Payment processing failed for {$transactionId} : " . $e->getMessage());
            return $this->failServerError('Database error occurred');
        } catch (\Exception $e) {
            if (isset($db)) {
                $db->transRollback();
            }
            log_message('error', "Payment processing error for {$transactionId} : " . $e->getMessage());
            return $this->failServerError('An error occurred processing the payment');
        }
    }
}

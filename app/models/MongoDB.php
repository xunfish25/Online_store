<?php

class PaymentMongoDB {
    private $client;
    private $database;
    private $collection;
    private $available;
    
    public function __construct() {
        // Check if MongoDB extension is available
        if (!extension_loaded('mongodb')) {
            $this->available = false;
            return;
        }
        
        // Check if composer autoload is available
        if (!file_exists(__DIR__ . '/../../vendor/autoload.php')) {
            $this->available = false;
            return;
        }
        
        try {
            require_once __DIR__ . '/../../vendor/autoload.php';
            
            // MongoDB connection configuration
            $host = 'localhost';
            $port = 27017;
            $dbName = 'online_store_payments';
            
            // Create MongoDB client using full namespace
            $this->client = new MongoDB\Client("mongodb://{$host}:{$port}");
            $this->database = $this->client->selectDatabase($dbName);
            $this->collection = $this->database->selectCollection('payments');
            
            // Test connection
            $this->client->listDatabases();
            $this->available = true;
            
        } catch (Exception $e) {
            $this->available = false;
            // Log error but don't throw exception to allow graceful fallback
            error_log("MongoDB connection failed: " . $e->getMessage());
        }
    }
    
    /**
     * Store payment record in MongoDB
     */
    public function storePayment($paymentData) {
        if (!$this->available) {
            return ['success' => false, 'message' => 'MongoDB not available'];
        }
        
        try {
            $document = [
                'order_id' => $paymentData['order_id'],
                'payment_method' => $paymentData['payment_method'],
                'amount' => $paymentData['amount'],
                'currency' => $paymentData['currency'] ?? 'PHP',
                'status' => $paymentData['status'] ?? 'pending',
                'payment_reference' => $paymentData['payment_reference'] ?? null,
                'paymongo_data' => $paymentData['paymongo_data'] ?? [],
                'customer_info' => $paymentData['customer_info'] ?? [],
                'created_at' => new MongoDB\BSON\UTCDateTime(),
                'updated_at' => new MongoDB\BSON\UTCDateTime()
            ];
            
            $result = $this->collection->insertOne($document);
            
            return [
                'success' => true,
                'payment_id' => $result->getInsertedId()->__toString(),
                'message' => 'Payment record stored successfully'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to store payment: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Update payment status
     */
    public function updatePaymentStatus($paymentId, $status, $paymongoData = []) {
        if (!$this->available) {
            return ['success' => false, 'message' => 'MongoDB not available'];
        }
        
        try {
            $updateData = [
                '$set' => [
                    'status' => $status,
                    'updated_at' => new MongoDB\BSON\UTCDateTime()
                ]
            ];
            
            if (!empty($paymongoData)) {
                $updateData['$set']['paymongo_data'] = $paymongoData;
            }
            
            $result = $this->collection->updateOne(
                ['_id' => new MongoDB\BSON\ObjectId($paymentId)],
                $updateData
            );
            
            return [
                'success' => $result->getModifiedCount() > 0,
                'message' => $result->getModifiedCount() > 0 ? 'Payment updated successfully' : 'No changes made'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to update payment: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get payment by order ID
     */
    public function getPaymentByOrderId($orderId) {
        if (!$this->available) {
            return ['success' => false, 'message' => 'MongoDB not available'];
        }
        
        try {
            $payment = $this->collection->findOne(['order_id' => (int)$orderId]);
            
            if ($payment) {
                // Convert BSON to array
                $paymentArray = $payment->getArrayCopy();
                $paymentArray['_id'] = $payment['_id']->__toString();
                
                // Convert UTCDateTime to readable format
                if (isset($paymentArray['created_at'])) {
                    $paymentArray['created_at'] = $paymentArray['created_at']->toDateTime()->format('Y-m-d H:i:s');
                }
                if (isset($paymentArray['updated_at'])) {
                    $paymentArray['updated_at'] = $paymentArray['updated_at']->toDateTime()->format('Y-m-d H:i:s');
                }
                
                return [
                    'success' => true,
                    'payment' => $paymentArray
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Payment not found'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to get payment: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get all payments with pagination
     */
    public function getAllPayments($limit = 20, $offset = 0, $status = null) {
        if (!$this->available) {
            return ['success' => false, 'message' => 'MongoDB not available'];
        }
        
        try {
            $filter = [];
            if ($status) {
                $filter['status'] = $status;
            }
            
            $options = [
                'limit' => $limit,
                'skip' => $offset,
                'sort' => ['created_at' => -1]
            ];
            
            $payments = $this->collection->find($filter, $options)->toArray();
            
            $paymentsArray = [];
            foreach ($payments as $payment) {
                $paymentArray = $payment->getArrayCopy();
                $paymentArray['_id'] = $payment['_id']->__toString();
                
                // Convert UTCDateTime to readable format
                if (isset($paymentArray['created_at'])) {
                    $paymentArray['created_at'] = $paymentArray['created_at']->toDateTime()->format('Y-m-d H:i:s');
                }
                if (isset($paymentArray['updated_at'])) {
                    $paymentArray['updated_at'] = $paymentArray['updated_at']->toDateTime()->format('Y-m-d H:i:s');
                }
                
                $paymentsArray[] = $paymentArray;
            }
            
            return [
                'success' => true,
                'payments' => $paymentsArray,
                'total' => $this->collection->countDocuments($filter)
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to get payments: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get payment statistics
     */
    public function getPaymentStats() {
        if (!$this->available) {
            return ['success' => false, 'message' => 'MongoDB not available'];
        }
        
        try {
            $pipeline = [
                [
                    '$group' => [
                        '_id' => '$status',
                        'count' => ['$sum' => 1],
                        'total_amount' => ['$sum' => '$amount']
                    ]
                ]
            ];
            
            $stats = $this->collection->aggregate($pipeline)->toArray();
            
            $result = [];
            foreach ($stats as $stat) {
                $result[$stat['_id']] = [
                    'count' => $stat['count'],
                    'total_amount' => $stat['total_amount']
                ];
            }
            
            return [
                'success' => true,
                'stats' => $result
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to get payment stats: ' . $e->getMessage()
            ];
        }
    }
}
?>

<?php
include_once __DIR__ . '/../models/MongoDB.php';

class PaymentController {
    private $mongodb;
    
    public function __construct() {
        try {
            $this->mongodb = new PaymentMongoDB();
        } catch (Exception $e) {
            die("MongoDB connection failed: " . $e->getMessage());
        }
    }
    
    public function index() {
        $page = isset($_GET['page_num']) ? (int)$_GET['page_num'] : 1;
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $status = $_GET['status'] ?? '';
        
        $result = $this->mongodb->getAllPayments($limit, $offset, $status);
        
        if ($result['success']) {
            $payments = $result['payments'];
            $total = $result['total'];
            $total_pages = ceil($total / $limit);
            
            include __DIR__ . '/../views/payments/index.php';
        } else {
            $_SESSION['error'] = $result['message'];
            include __DIR__ . '/../views/payments/error.php';
        }
    }
    
    public function view($payment_id) {
        $result = $this->mongodb->getPaymentByOrderId($payment_id);
        
        if ($result['success']) {
            $payment = $result['payment'];
            include __DIR__ . '/../views/payments/view.php';
        } else {
            $_SESSION['error'] = $result['message'];
            header('Location: ' . SITE_URL . '?page=payments');
            exit;
        }
    }
    
    public function stats() {
        $result = $this->mongodb->getPaymentStats();
        
        if ($result['success']) {
            $stats = $result['stats'];
            include __DIR__ . '/../views/payments/stats.php';
        } else {
            $_SESSION['error'] = $result['message'];
            header('Location: ' . SITE_URL . '?page=payments');
            exit;
        }
    }
    
    public function updateStatus() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit;
        }
        
        $payment_id = $_POST['payment_id'] ?? '';
        $status = $_POST['status'] ?? '';
        
        if (empty($payment_id) || empty($status)) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        }
        
        $result = $this->mongodb->updatePaymentStatus($payment_id, $status);
        
        echo json_encode($result);
        exit;
    }
}
?>

<?php
include_once __DIR__ . '/../models/Order.php';
include_once __DIR__ . '/../models/User.php';

class OrderController {
    private $conn;
    private $order;
    private $user;
    
    public function __construct($conn) {
        $this->conn = $conn;
        $this->order = new Order($conn);
        $this->user = new User($conn);
    }
    
    public function index() {
        if (!isLoggedIn()) {
            $_SESSION['error'] = 'Please login to view orders';
            header('Location: ' . SITE_URL . '?page=login');
            exit;
        }
        
        $user = getCurrentUser();
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;
        
        $orders = $this->order->getUserOrders($user['id'], $limit, $offset);
        
        // Get total orders for pagination
        $total_orders_result = $this->conn->query("SELECT COUNT(*) as count FROM orders WHERE user_id = " . $user['id']);
        $total_orders = $total_orders_result->fetch_assoc()['count'];
        $total_pages = ceil($total_orders / $limit);
        
        include __DIR__ . '/../views/orders/index.php';
    }
    
    public function show($id) {
        if (!isLoggedIn()) {
            $_SESSION['error'] = 'Please login to view order details';
            header('Location: ' . SITE_URL . '?page=login');
            exit;
        }
        
        $user = getCurrentUser();
        $order = $this->order->getById($id);
        
        if (!$order || $order['user_id'] != $user['id']) {
            http_response_code(404);
            include __DIR__ . '/../views/errors/404.php';
            return;
        }
        
        $order_items = $this->order->getOrderItems($id);
        
        include __DIR__ . '/../views/orders/show.php';
    }
    
    public function adminIndex() {
        if (!isLoggedIn()) {
            header('Location: ' . SITE_URL . '?page=login');
            exit;
        }
        
        // Check if user is admin (you can implement role-based access)
        $user = getCurrentUser();
        if ($user['email'] !== 'admin@example.com') { // Simple admin check
            $_SESSION['error'] = 'Access denied';
            header('Location: ' . SITE_URL . '?page=home');
            exit;
        }
        
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $status = $_GET['status'] ?? '';
        
        if ($status) {
            $orders = $this->order->getOrdersByStatus($status);
        } else {
            $orders = $this->order->getAllOrders($limit, $offset);
        }
        
        $total_orders = $this->order->getTotalOrders();
        $total_pages = ceil($total_orders / $limit);
        $total_revenue = $this->order->getTotalRevenue();
        
        include __DIR__ . '/../views/orders/admin.php';
    }
    
    public function adminShow($id) {
        if (!isLoggedIn()) {
            header('Location: ' . SITE_URL . '?page=login');
            exit;
        }
        
        $user = getCurrentUser();
        if ($user['email'] !== 'admin@example.com') {
            $_SESSION['error'] = 'Access denied';
            header('Location: ' . SITE_URL . '?page=home');
            exit;
        }
        
        $order = $this->order->getById($id);
        
        if (!$order) {
            http_response_code(404);
            include __DIR__ . '/../views/errors/404.php';
            return;
        }
        
        $order_items = $this->order->getOrderItems($id);
        $customer = $this->user->getUserById($order['user_id']);
        
        include __DIR__ . '/../views/orders/admin_show.php';
    }
    
    public function updateStatus() {
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Please login']);
            exit;
        }
        
        $user = getCurrentUser();
        if ($user['email'] !== 'admin@example.com') {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit;
        }
        
        $order_id = $_POST['order_id'] ?? 0;
        $status = $_POST['status'] ?? '';
        $payment_reference = $_POST['payment_reference'] ?? null;
        
        if ($order_id > 0 && in_array($status, ['pending', 'paid', 'failed'])) {
            if ($this->order->updatePaymentStatus($order_id, $status, $payment_reference)) {
                echo json_encode(['success' => true, 'message' => 'Order status updated']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update order status']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid data']);
        }
        exit;
    }
    
    public function cancel($id) {
        if (!isLoggedIn()) {
            header('Location: ' . SITE_URL . '?page=login');
            exit;
        }
        
        $user = getCurrentUser();
        $order = $this->order->getById($id);
        
        if (!$order || $order['user_id'] != $user['id']) {
            http_response_code(404);
            include __DIR__ . '/../views/errors/404.php';
            return;
        }
        
        // Only allow cancellation of pending orders
        if ($order['payment_status'] !== 'pending') {
            $_SESSION['error'] = 'This order cannot be cancelled';
            header('Location: ' . SITE_URL . '?page=orders');
            exit;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($this->order->updatePaymentStatus($id, 'failed')) {
                $_SESSION['success'] = 'Order cancelled successfully';
            } else {
                $_SESSION['error'] = 'Failed to cancel order';
            }
            header('Location: ' . SITE_URL . '?page=orders');
            exit;
        }
        
        include __DIR__ . '/../views/orders/cancel.php';
    }
    
    public function invoice($id) {
        if (!isLoggedIn()) {
            header('Location: ' . SITE_URL . '?page=login');
            exit;
        }
        
        $user = getCurrentUser();
        $order = $this->order->getById($id);
        
        if (!$order || $order['user_id'] != $user['id']) {
            http_response_code(404);
            include __DIR__ . '/../views/errors/404.php';
            return;
        }
        
        $order_items = $this->order->getOrderItems($id);
        $customer = $this->user->getUserById($order['user_id']);
        
        include __DIR__ . '/../views/orders/invoice.php';
    }
    
    public function receipt($id) {
        if (!isLoggedIn()) {
            header('Location: ' . SITE_URL . '?page=login');
            exit;
        }
        
        $user = getCurrentUser();
        $order = $this->order->getById($id);
        
        if (!$order || $order['user_id'] != $user['id']) {
            http_response_code(404);
            include __DIR__ . '/../views/errors/404.php';
            return;
        }
        
        // Only show receipt for paid orders
        if ($order['payment_status'] !== 'paid') {
            $_SESSION['error'] = 'Receipt not available for this order';
            header('Location: ' . SITE_URL . '?page=orders');
            exit;
        }
        
        $order_items = $this->order->getOrderItems($id);
        
        include __DIR__ . '/../views/orders/receipt.php';
    }
    
    public function track($id) {
        $order = $this->order->getById($id);
        
        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            exit;
        }
        
        // Simple tracking status based on payment status
        $tracking_status = [
            'pending' => [
                'status' => 'Processing',
                'message' => 'Your order is being processed',
                'progress' => 25
            ],
            'paid' => [
                'status' => 'Confirmed',
                'message' => 'Payment confirmed, preparing for shipment',
                'progress' => 50
            ],
            'shipped' => [
                'status' => 'Shipped',
                'message' => 'Your order has been shipped',
                'progress' => 75
            ],
            'delivered' => [
                'status' => 'Delivered',
                'message' => 'Your order has been delivered',
                'progress' => 100
            ]
        ];
        
        $current_status = $tracking_status[$order['payment_status']] ?? $tracking_status['pending'];
        
        echo json_encode([
            'success' => true,
            'order' => $order,
            'tracking' => $current_status
        ]);
        exit;
    }
    
    public function dashboard() {
        if (!isLoggedIn()) {
            header('Location: ' . SITE_URL . '?page=login');
            exit;
        }
        
        $user = getCurrentUser();
        if ($user['email'] !== 'admin@example.com') {
            $_SESSION['error'] = 'Access denied';
            header('Location: ' . SITE_URL . '?page=home');
            exit;
        }
        
        // Dashboard statistics
        $total_orders = $this->order->getTotalOrders();
        $total_revenue = $this->order->getTotalRevenue();
        $recent_orders = $this->order->getRecentOrders(5);
        
        // Orders by status
        $pending_orders = $this->order->getOrdersByStatus('pending')->num_rows;
        $paid_orders = $this->order->getOrdersByStatus('paid')->num_rows;
        $failed_orders = $this->order->getOrdersByStatus('failed')->num_rows;
        
        include __DIR__ . '/../views/orders/dashboard.php';
    }
}
?>
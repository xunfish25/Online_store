<?php
// Include configuration
require_once 'config/config.php';

// Simple routing system
$page = $_GET['page'] ?? 'home';
$action = $_GET['action'] ?? '';

// Load controllers
require_once 'app/controllers/ProductController.php';
require_once 'app/controllers/CartController.php';
require_once 'app/controllers/CheckoutController.php';
require_once 'app/controllers/OrderController.php';
require_once 'app/controllers/PaymentController.php';

// Initialize controllers
$productController = new ProductController($conn);
$cartController = new CartController($conn);
$checkoutController = new CheckoutController($conn);
$orderController = new OrderController($conn);
$paymentController = new PaymentController();

// Handle AJAX requests
if ($action === 'ajax_add_to_cart') {
    $cartController->ajaxAdd();
    exit;
} elseif ($action === 'ajax_update_cart') {
    $cartController->ajaxUpdate();
    exit;
} elseif ($action === 'ajax_order_track') {
    $orderController->track($_GET['order_id'] ?? 0);
    exit;
}

// Route requests
switch ($page) {
    case 'home':
        $productController->featured();
        break;
        
    case 'products':
        $productController->index();
        break;
        
    case 'product':
        $product_id = $_GET['id'] ?? 0;
        $productController->show($product_id);
        break;
        
    case 'cart':
        $cartController->index();
        break;
        
    case 'cart_add':
        $cartController->add();
        break;
        
    case 'cart_remove':
        $cartController->remove();
        break;
        
    case 'cart_update':
        $cartController->update();
        break;
        
    case 'cart_clear':
        $cartController->clear();
        break;
        
    case 'checkout':
        $checkoutController->index();
        break;
        
    case 'process_payment':
        $checkoutController->process();
        break;
        
    case 'payment_callback':
        $checkoutController->paymentCallback();
        break;
        
    case 'payment_success':
        $checkoutController->paymentSuccess();
        break;
        
    case 'payment_failed':
        $checkoutController->paymentFailed();
        break;
        
    case 'payments':
        $paymentController->index();
        break;
        
    case 'payment_view':
        $paymentController->view($_GET['id'] ?? 0);
        break;
        
    case 'payment_stats':
        $paymentController->stats();
        break;
        
    case 'update_payment_status':
        $paymentController->updateStatus();
        break;
        
    case 'orders':
        $orderController->index();
        break;
        
    case 'order':
        $order_id = $_GET['id'] ?? 0;
        $orderController->show($order_id);
        break;
        
    case 'order_cancel':
        $order_id = $_GET['id'] ?? 0;
        $orderController->cancel($order_id);
        break;
        
    case 'order_invoice':
        $order_id = $_GET['id'] ?? 0;
        $orderController->invoice($order_id);
        break;
        
    case 'order_receipt':
        $order_id = $_GET['id'] ?? 0;
        $orderController->receipt($order_id);
        break;
        
    case 'admin_orders':
        $orderController->adminIndex();
        break;
        
    case 'admin_order':
        $order_id = $_GET['id'] ?? 0;
        $orderController->adminShow($order_id);
        break;
        
    case 'admin_dashboard':
        $orderController->dashboard();
        break;
        
    case 'webhook':
        $checkoutController->webhook();
        break;
        
    default:
        // Show home page with featured products
        $productController->featured();
        break;
}

// Close database connection
$conn->close();
?>

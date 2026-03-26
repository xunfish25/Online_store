<?php
// Simple checkout processor that creates order and redirects to PayMongo
require_once 'config/config.php';
require_once 'app/models/Cart.php';
require_once 'app/models/Order.php';

// Initialize models
$cart = new Cart($conn);
$order = new Order($conn);

echo "<h1>Processing Payment...</h1>";

// Check if cart has items
if ($cart->isEmpty()) {
    $_SESSION['error'] = "Your cart is empty!";
    header('Location: ?page=cart');
    exit;
}

// Get cart details
$cart_items = $cart->getCartItems();
$grand_total = $cart->getGrandTotal();

// Create order
$user_id = $_SESSION['user_id'] ?? 0; // Guest user if not logged in
$order_result = $order->create($user_id, $cart_items, $grand_total, 'paymongo_test_link');

if ($order_result['success']) {
    $order_id = $order_result['order_id'];
    
    // Update payment status to pending
    $order->updatePaymentStatus($order_id, 'pending', 'paymongo_test_link');
    
    // Clear cart after order creation
    $cart->clear();
    
    // Store order ID in session for potential callback handling
    $_SESSION['last_order_id'] = $order_id;
    
    // Redirect to PayMongo
    header('Location: https://pm.link/org-p8AovarnFGZQmVomi24zGLjm/test/WEANwK4');
    exit;
    
} else {
    $_SESSION['error'] = "Failed to create order: " . $order_result['message'];
    header('Location: ?page=checkout');
    exit;
}
?>

<?php
include_once __DIR__ . '/../models/Cart.php';
include_once __DIR__ . '/../models/Order.php';
include_once __DIR__ . '/../models/PayMongo.php';
include_once __DIR__ . '/../models/MongoDB.php';

class CheckoutController {
    private $conn;
    private $cart;
    private $order;
    private $paymongo;
    private $mongodb;
    
    public function __construct($conn) {
        $this->conn = $conn;
        $this->cart = new Cart($conn);
        $this->order = new Order($conn);
        $this->paymongo = new PayMongo();
        
        try {
            $this->mongodb = new PaymentMongoDB();
        } catch (Exception $e) {
            // Log MongoDB error but continue without it
            error_log("MongoDB connection failed: " . $e->getMessage());
            $this->mongodb = null;
        }
    }
    
    public function index() {
        if ($this->cart->isEmpty()) {
            $_SESSION['error'] = 'Your cart is empty';
            header('Location: ' . SITE_URL . '?page=cart');
            exit;
        }
        
        // Guest checkout - no login required
        $cart_items = $this->cart->getCartItems();
        $subtotal = $this->cart->getSubtotal();
        $shipping_fee = $this->cart->getShippingFee();
        $grand_total = $this->cart->getGrandTotal();
        
        include __DIR__ . '/../views/checkout/checkout.php';
    }
    
    public function process() {
        if ($this->cart->isEmpty()) {
            echo json_encode(['success' => false, 'message' => 'Your cart is empty']);
            exit;
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit;
        }
        
        $payment_method = $_POST['payment_method'] ?? '';
        $cart_items = $this->cart->getCartItems();
        $grand_total = $this->cart->getGrandTotal();
        
        // Debug logging
        error_log("Payment processing started - Method: " . $payment_method . ", Total: " . $grand_total);
        
        // For guest checkout, create a temporary user or use guest ID
        $user_id = isLoggedIn() ? getCurrentUser()['id'] : 0;
        
        // Create order first
        $order_result = $this->order->create($user_id, $cart_items, $grand_total);
        
        if (!$order_result['success']) {
            error_log("Order creation failed: " . print_r($order_result, true));
            echo json_encode(['success' => false, 'message' => 'Failed to create order']);
            exit;
        }
        
        $order_id = $order_result['order_id'];
        error_log("Order created with ID: " . $order_id);
        
        // Process payment based on method
        switch ($payment_method) {
            case 'gcash':
                error_log("Processing GCash payment for order " . $order_id);
                $this->processGCashPayment($order_id, $grand_total);
                break;
            case 'card':
                error_log("Processing Card payment for order " . $order_id);
                $this->processCardPayment($order_id, $grand_total, $_POST);
                break;
            case 'payment_link':
                error_log("Processing Payment Link for order " . $order_id);
                $this->processPaymentLink($order_id, $grand_total);
                break;
            default:
                error_log("Invalid payment method: " . $payment_method);
                echo json_encode(['success' => false, 'message' => 'Invalid payment method']);
                exit;
        }
    }
    
    private function processGCashPayment($order_id, $amount) {
        $description = "Order #{$order_id} - Art Gallery Store";
        $redirect_url = SITE_URL . "?page=payment_callback&order_id={$order_id}";
        
        $result = $this->paymongo->createGCashPayment($amount, $description, $redirect_url);
        
        if ($result['success']) {
            $source_id = $result['data']['data']['id'];
            
            // Update order with payment reference
            $this->order->updatePaymentStatus($order_id, 'pending', $source_id);
            
            // Store payment in MongoDB
            if ($this->mongodb) {
                $paymentData = [
                    'order_id' => $order_id,
                    'payment_method' => 'gcash',
                    'amount' => $amount,
                    'currency' => 'PHP',
                    'status' => 'pending',
                    'payment_reference' => $source_id,
                    'paymongo_data' => $result['data'],
                    'customer_info' => [
                        'user_id' => isLoggedIn() ? getCurrentUser()['id'] : 0,
                        'session_id' => session_id()
                    ]
                ];
                
                $this->mongodb->storePayment($paymentData);
            }
            
            echo json_encode([
                'success' => true,
                'redirect_url' => $result['data']['data']['attributes']['redirect']['checkout_url'],
                'order_id' => $order_id
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create GCash payment: ' . $result['error']]);
        }
        exit;
    }
    
    private function processCardPayment($order_id, $amount, $card_data) {
        $card_number = $card_data['card_number'] ?? '';
        $exp_month = $card_data['exp_month'] ?? '';
        $exp_year = $card_data['exp_year'] ?? '';
        $cvc = $card_data['cvc'] ?? '';
        $name = $card_data['card_name'] ?? '';
        
        // Validate card
        $errors = $this->paymongo->validateCard($card_number, $exp_month, $exp_year, $cvc);
        if (!empty($errors)) {
            echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
            exit;
        }
        
        // Create card token
        $token_result = $this->paymongo->createCardToken($card_number, $exp_month, $exp_year, $cvc, $name);
        
        if (!$token_result['success']) {
            echo json_encode(['success' => false, 'message' => 'Failed to create card token: ' . $token_result['error']]);
            exit;
        }
        
        $card_token = $token_result['data']['data']['id'];
        $description = "Order #{$order_id} - Art Gallery Store";
        
        // Process payment
        $payment_result = $this->paymongo->createCardPayment($amount, $description, $card_token);
        
        if ($payment_result['success']) {
            $payment_id = $payment_result['data']['data']['id'];
            $payment_status = $payment_result['data']['data']['attributes']['status'];
            
            // Update order
            $this->order->updatePaymentStatus($order_id, $payment_status, $payment_id);
            
            // Store payment in MongoDB
            if ($this->mongodb) {
                $paymentData = [
                    'order_id' => $order_id,
                    'payment_method' => 'card',
                    'amount' => $amount,
                    'currency' => 'PHP',
                    'status' => $payment_status,
                    'payment_reference' => $payment_id,
                    'paymongo_data' => $payment_result['data'],
                    'customer_info' => [
                        'user_id' => isLoggedIn() ? getCurrentUser()['id'] : 0,
                        'session_id' => session_id(),
                        'card_last4' => substr($card_number, -4)
                    ]
                ];
                
                $this->mongodb->storePayment($paymentData);
            }
            
            if ($payment_status === 'paid') {
                // Clear cart
                $this->cart->clear();
                
                echo json_encode([
                    'success' => true,
                    'status' => 'paid',
                    'order_id' => $order_id,
                    'redirect_url' => SITE_URL . "?page=order_success&order_id={$order_id}"
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'status' => $payment_status,
                    'order_id' => $order_id,
                    'message' => 'Payment is being processed'
                ]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Payment failed: ' . $payment_result['error']]);
        }
        exit;
    }
    
    private function processPaymentLink($order_id, $amount) {
        $description = "Order #{$order_id} - Art Gallery Store";
        $redirect_url = SITE_URL . "?page=order_success&order_id={$order_id}";
        
        $result = $this->paymongo->createPaymentLink($amount, $description, $redirect_url);
        
        if ($result['success']) {
            $link_id = $result['data']['data']['id'];
            $checkout_url = $result['data']['data']['attributes']['checkout_url'];
            
            // Update order with payment reference
            $this->order->updatePaymentStatus($order_id, 'pending', $link_id);
            
            // Store payment in MongoDB
            if ($this->mongodb) {
                $paymentData = [
                    'order_id' => $order_id,
                    'payment_method' => 'payment_link',
                    'amount' => $amount,
                    'currency' => 'PHP',
                    'status' => 'pending',
                    'payment_reference' => $link_id,
                    'paymongo_data' => $result['data'],
                    'customer_info' => [
                        'user_id' => isLoggedIn() ? getCurrentUser()['id'] : 0,
                        'session_id' => session_id()
                    ]
                ];
                
                $this->mongodb->storePayment($paymentData);
            }
            
            echo json_encode([
                'success' => true,
                'redirect_url' => $checkout_url,
                'order_id' => $order_id
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create payment link: ' . $result['error']]);
        }
        exit;
    }
    
    public function paymentCallback() {
        $order_id = $_GET['order_id'] ?? 0;
        $status = $_GET['status'] ?? '';
        
        if ($order_id > 0) {
            $order = $this->order->getById($order_id);
            
            if ($order && $order['payment_reference']) {
                // Check payment status from PayMongo
                $payment_result = $this->paymongo->getSourceStatus($order['payment_reference']);
                
                if ($payment_result['success']) {
                    $payment_status = $payment_result['data']['data']['attributes']['status'];
                    
                    // Update order status
                    $this->order->updatePaymentStatus($order_id, $payment_status);
                    
                    if ($payment_status === 'paid' || $payment_status === 'succeeded') {
                        $this->cart->clear();
                        $_SESSION['success'] = 'Payment successful! Your order has been placed.';
                        header('Location: ' . SITE_URL . "?page=order_success&order_id={$order_id}");
                    } else {
                        $_SESSION['error'] = 'Payment failed or was cancelled.';
                        header('Location: ' . SITE_URL . "?page=checkout");
                    }
                    exit;
                }
            }
        }
        
        $_SESSION['error'] = 'Invalid payment callback';
        header('Location: ' . SITE_URL . "?page=checkout");
        exit;
    }
    
    public function paymentSuccess() {
        $order_id = $_GET['order_id'] ?? 0;
        
        if ($order_id > 0) {
            $order = $this->order->getById($order_id);
            
            if ($order) {
                // Clear cart if payment was successful
                if ($order['payment_status'] === 'paid') {
                    $this->cart->clear();
                }
                
                include __DIR__ . '/../views/checkout/success.php';
                return;
            }
        }
        
        header('Location: ' . SITE_URL . '?page=home');
        exit;
    }
    
    public function paymentFailed() {
        $order_id = $_GET['order_id'] ?? 0;
        
        if ($order_id > 0) {
            $order = $this->order->getById($order_id);
            
            if ($order) {
                include __DIR__ . '/../views/checkout/failed.php';
                return;
            }
        }
        
        header('Location: ' . SITE_URL . '?page=checkout');
        exit;
    }
    
    public function webhook() {
        // Handle PayMongo webhooks
        $payload = file_get_contents('php://input');
        $signature = $_SERVER['HTTP_PAYMONGO_SIGNATURE'] ?? '';
        
        // Verify webhook signature (implement signature verification)
        // For now, we'll process the webhook
        
        $data = json_decode($payload, true);
        
        if (isset($data['data']['type'])) {
            $event_type = $data['data']['type'];
            $payment_data = $data['data']['attributes'];
            
            // Handle different event types
            switch ($event_type) {
                case 'source.chargeable':
                    // GCash payment is ready to be charged
                    $this->handleChargeablePayment($payment_data);
                    break;
                case 'payment.paid':
                    // Payment was successful
                    $this->handlePaidPayment($payment_data);
                    break;
                case 'payment.failed':
                    // Payment failed
                    $this->handleFailedPayment($payment_data);
                    break;
            }
        }
        
        http_response_code(200);
        echo 'Webhook received';
    }
    
    private function handleChargeablePayment($payment_data) {
        // Process chargeable payment (GCash)
        $source_id = $payment_data['source']['id'];
        
        // Find order with this payment reference
        // Implementation depends on your order tracking
    }
    
    private function handlePaidPayment($payment_data) {
        // Update order status to paid
        $payment_id = $payment_data['id'];
        
        // Find and update order
        // Implementation depends on your order tracking
    }
    
    private function handleFailedPayment($payment_data) {
        // Update order status to failed
        $payment_id = $payment_data['id'];
        
        // Find and update order
        // Implementation depends on your order tracking
    }
}
?>
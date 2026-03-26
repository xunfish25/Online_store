
<?php
include_once __DIR__ . '/../models/Cart.php';
include_once __DIR__ . '/../models/Product.php';

class CartController {
    private $conn;
    private $cart;
    private $product;
    
    public function __construct($conn) {
        $this->conn = $conn;
        $this->cart = new Cart($conn);
        $this->product = new Product($conn);
    }
    
    public function index() {
        $cart_items = $this->cart->getCartItems();
        $subtotal = $this->cart->getSubtotal();
        $shipping_fee = $this->cart->getShippingFee();
        $grand_total = $this->cart->getGrandTotal();
        
        include __DIR__ . '/../views/cart/cart.php';
    }
    
    public function add() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . SITE_URL . '?page=products');
            exit;
        }
        
        $product_id = $_POST['product_id'] ?? 0;
        $quantity = $_POST['quantity'] ?? 1;
        
        // Validate product exists
        $product = $this->product->getById($product_id);
        if (!$product) {
            $_SESSION['error'] = 'Product not found';
            header('Location: ' . SITE_URL . '?page=products');
            exit;
        }
        
        // Validate quantity
        if ($quantity < 1) {
            $quantity = 1;
        }
        
        $result = $this->cart->add($product_id, $quantity);
        
        if ($result['success']) {
            $_SESSION['success'] = $result['message'];
        } else {
            $_SESSION['error'] = $result['message'];
        }
        
        // Redirect based on where user came from
        $redirect = $_POST['redirect'] ?? $_SERVER['HTTP_REFERER'] ?? SITE_URL . '?page=products';
        header('Location: ' . $redirect);
        exit;
    }
    
    public function remove() {
        $product_id = $_GET['product_id'] ?? 0;
        
        if ($product_id > 0) {
            $result = $this->cart->remove($product_id);
            
            if ($result['success']) {
                $_SESSION['success'] = $result['message'];
            } else {
                $_SESSION['error'] = $result['message'];
            }
        }
        
        header('Location: ' . SITE_URL . '?page=cart');
        exit;
    }
    
    public function update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . SITE_URL . '?page=cart');
            exit;
        }
        
        $product_id = $_POST['product_id'] ?? 0;
        $quantity = $_POST['quantity'] ?? 1;
        
        if ($product_id > 0) {
            $result = $this->cart->update($product_id, $quantity);
            
            if ($result['success']) {
                $_SESSION['success'] = $result['message'];
            } else {
                $_SESSION['error'] = $result['message'];
            }
        }
        
        header('Location: ' . SITE_URL . '?page=cart');
        exit;
    }
    
    public function clear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $this->cart->clear();
            
            if ($result['success']) {
                $_SESSION['success'] = $result['message'];
            } else {
                $_SESSION['error'] = $result['message'];
            }
        }
        
        header('Location: ' . SITE_URL . '?page=cart');
        exit;
    }
    
    public function ajaxAdd() {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit;
        }
        
        $product_id = $_POST['product_id'] ?? 0;
        $quantity = $_POST['quantity'] ?? 1;
        
        // Validate product exists
        $product = $this->product->getById($product_id);
        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }
        
        $result = $this->cart->add($product_id, $quantity);
        
        if ($result['success']) {
            echo json_encode([
                'success' => true,
                'message' => $result['message'],
                'cart_count' => $this->cart->getItemCount(),
                'cart_total' => number_format($this->cart->getTotal(), 2)
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => $result['message']]);
        }
        exit;
    }
    
    public function ajaxUpdate() {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit;
        }
        
        $product_id = $_POST['product_id'] ?? 0;
        $quantity = $_POST['quantity'] ?? 1;
        
        if ($product_id > 0) {
            $result = $this->cart->update($product_id, $quantity);
            
            if ($result['success']) {
                echo json_encode([
                    'success' => true,
                    'message' => $result['message'],
                    'cart_count' => $this->cart->getItemCount(),
                    'cart_subtotal' => number_format($this->cart->getSubtotal(), 2),
                    'cart_shipping' => number_format($this->cart->getShippingFee(), 2),
                    'cart_total' => number_format($this->cart->getGrandTotal(), 2)
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => $result['message']]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid product']);
        }
        exit;
    }
    
    public function sidebar() {
        // For AJAX cart sidebar
        $cart_items = $this->cart->getCartItems();
        $cart_count = $this->cart->getItemCount();
        $cart_total = $this->cart->getGrandTotal();
        
        include __DIR__ . '/../views/cart/sidebar.php';
    }
    
    public function checkout() {
        if ($this->cart->isEmpty()) {
            $_SESSION['error'] = 'Your cart is empty';
            header('Location: ' . SITE_URL . '?page=cart');
            exit;
        }
        
        if (!isLoggedIn()) {
            $_SESSION['error'] = 'Please login to checkout';
            $_SESSION['redirect_after_login'] = SITE_URL . '?page=checkout';
            header('Location: ' . SITE_URL . '?page=login');
            exit;
        }
        
        header('Location: ' . SITE_URL . '?page=checkout');
        exit;
    }
}
?>

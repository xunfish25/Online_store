<?php
class Cart {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function add($product_id, $quantity = 1) {
        // Get product details
        $stmt = $this->conn->prepare("SELECT id, name, price, image FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'Product not found'];
        }
        
        $product = $result->fetch_assoc();
        
        // Check if product already in cart
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$product_id] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image'],
                'quantity' => $quantity
            ];
        }
        
        return ['success' => true, 'message' => 'Product added to cart'];
    }
    
    public function remove($product_id) {
        if (isset($_SESSION['cart'][$product_id])) {
            unset($_SESSION['cart'][$product_id]);
            return ['success' => true, 'message' => 'Product removed from cart'];
        }
        return ['success' => false, 'message' => 'Product not in cart'];
    }
    
    public function update($product_id, $quantity) {
        if ($quantity <= 0) {
            return $this->remove($product_id);
        }
        
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity'] = $quantity;
            return ['success' => true, 'message' => 'Cart updated'];
        }
        return ['success' => false, 'message' => 'Product not in cart'];
    }
    
    public function getCart() {
        return $_SESSION['cart'] ?? [];
    }
    
    public function getCartItems() {
        $cart_items = [];
        foreach ($_SESSION['cart'] as $item) {
            $cart_items[] = $item;
        }
        return $cart_items;
    }
    
    public function getTotal() {
        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        return $total;
    }
    
    public function getItemCount() {
        $count = 0;
        foreach ($_SESSION['cart'] as $item) {
            $count += $item['quantity'];
        }
        return $count;
    }
    
    public function clear() {
        $_SESSION['cart'] = [];
        return ['success' => true, 'message' => 'Cart cleared'];
    }
    
    public function isEmpty() {
        return empty($_SESSION['cart']);
    }
    
    public function getSubtotal() {
        return $this->getTotal();
    }
    
    public function getShippingFee() {
        // Fixed shipping fee or calculate based on items
        return $this->isEmpty() ? 0 : 50; // PHP 50 shipping fee
    }
    
    public function getGrandTotal() {
        return $this->getSubtotal() + $this->getShippingFee();
    }
}
?>
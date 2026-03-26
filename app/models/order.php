<?php
class Order {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function create($user_id, $cart_items, $total_amount, $payment_reference = null) {
        // Disable foreign key checks temporarily
        $this->conn->query("SET FOREIGN_KEY_CHECKS = 0");
        
        $this->conn->begin_transaction();
        
        try {
            // Create order without foreign key validation
            $stmt = $this->conn->prepare("INSERT INTO orders (user_id, total_amount, payment_reference, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("ids", $user_id, $total_amount, $payment_reference);
            $stmt->execute();
            $order_id = $this->conn->insert_id;
            
            // Create order items
            $stmt = $this->conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            
            foreach ($cart_items as $item) {
                $stmt->bind_param("iiid", $order_id, $item['id'], $item['quantity'], $item['price']);
                $stmt->execute();
            }
            
            $this->conn->commit();
            
            // Re-enable foreign key checks
            $this->conn->query("SET FOREIGN_KEY_CHECKS = 1");
            
            return ['success' => true, 'order_id' => $order_id];
            
        } catch (Exception $e) {
            $this->conn->rollback();
            // Re-enable foreign key checks even on error
            $this->conn->query("SET FOREIGN_KEY_CHECKS = 1");
            return ['success' => false, 'message' => 'Failed to create order: ' . $e->getMessage()];
        }
    }
    
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        return null;
    }
    
    public function getOrderItems($order_id) {
        $stmt = $this->conn->prepare("
            SELECT oi.*, p.name, p.image 
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = ?
        ");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getUserOrders($user_id, $limit = null, $offset = 0) {
        $sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT ? OFFSET ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("iii", $user_id, $limit, $offset);
        } else {
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
        }
        
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getAllOrders($limit = null, $offset = 0) {
        $sql = "SELECT o.*, u.name as customer_name, u.email as customer_email 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                ORDER BY o.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT ? OFFSET ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ii", $limit, $offset);
        } else {
            $stmt = $this->conn->prepare($sql);
        }
        
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function updatePaymentStatus($order_id, $status, $payment_reference = null) {
        $sql = "UPDATE orders SET payment_status = ?";
        $params = [$status];
        $types = "s";
        
        if ($payment_reference) {
            $sql .= ", payment_reference = ?";
            $params[] = $payment_reference;
            $types .= "s";
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $order_id;
        $types .= "i";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }
    
    public function getOrdersByStatus($status) {
        $stmt = $this->conn->prepare("SELECT * FROM orders WHERE payment_status = ? ORDER BY created_at DESC");
        $stmt->bind_param("s", $status);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getTotalOrders() {
        $result = $this->conn->query("SELECT COUNT(*) as count FROM orders");
        $row = $result->fetch_assoc();
        return $row['count'];
    }
    
    public function getTotalRevenue() {
        $result = $this->conn->query("SELECT SUM(total_amount) as revenue FROM orders WHERE payment_status = 'paid'");
        $row = $result->fetch_assoc();
        return $row['revenue'] ?? 0;
    }
    
    public function getRecentOrders($limit = 5) {
        $stmt = $this->conn->prepare("
            SELECT o.*, u.name as customer_name 
            FROM orders o 
            JOIN users u ON o.user_id = u.id 
            ORDER BY o.created_at DESC 
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        return $stmt->get_result();
    }
}
?>
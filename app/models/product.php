<?php
class Product {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function getAll($limit = null, $offset = 0) {
        $sql = "SELECT * FROM products ORDER BY id DESC";
        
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
    
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        return null;
    }
    
    public function create($name, $description, $price, $image) {
        $stmt = $this->conn->prepare("INSERT INTO products (name, description, price, image) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssds", $name, $description, $price, $image);
        
        if ($stmt->execute()) {
            return ['success' => true, 'product_id' => $this->conn->insert_id];
        } else {
            return ['success' => false, 'message' => 'Failed to create product'];
        }
    }
    
    public function update($id, $name, $description, $price, $image = null) {
        if ($image) {
            $stmt = $this->conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, image = ? WHERE id = ?");
            $stmt->bind_param("ssdsi", $name, $description, $price, $image, $id);
        } else {
            $stmt = $this->conn->prepare("UPDATE products SET name = ?, description = ?, price = ? WHERE id = ?");
            $stmt->bind_param("ssdi", $name, $description, $price, $id);
        }
        
        return $stmt->execute();
    }
    
    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
    
    public function search($query) {
        $search_term = "%{$query}%";
        $stmt = $this->conn->prepare("SELECT * FROM products WHERE name LIKE ? OR description LIKE ? ORDER BY name");
        $stmt->bind_param("ss", $search_term, $search_term);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getByPriceRange($min_price, $max_price) {
        $stmt = $this->conn->prepare("SELECT * FROM products WHERE price BETWEEN ? AND ? ORDER BY price");
        $stmt->bind_param("dd", $min_price, $max_price);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getFeatured($limit = 6) {
        $stmt = $this->conn->prepare("SELECT * FROM products ORDER BY price DESC LIMIT ?");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function getTotalCount() {
        $result = $this->conn->query("SELECT COUNT(*) as count FROM products");
        $row = $result->fetch_assoc();
        return $row['count'];
    }
}
?>
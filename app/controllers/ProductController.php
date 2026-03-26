<?php
include_once __DIR__ . '/../models/Product.php';
include_once __DIR__ . '/../models/Cart.php';

class ProductController {
    private $conn;
    private $product;
    private $cart;
    
    public function __construct($conn) {
        $this->conn = $conn;
        $this->product = new Product($conn);
        $this->cart = new Cart($conn);
    }
    
    public function index() {
        $current_page = isset($_GET['page_num']) ? (int)$_GET['page_num'] : 1;
        $limit = 12;
        $offset = ($current_page - 1) * $limit;
        
        $search = $_GET['search'] ?? '';
        $min_price = $_GET['min_price'] ?? '';
        $max_price = $_GET['max_price'] ?? '';
        
        if ($search) {
            $products = $this->product->search($search);
        } elseif ($min_price && $max_price) {
            $products = $this->product->getByPriceRange($min_price, $max_price);
        } else {
            $products = $this->product->getAll($limit, $offset);
        }
        
        $total_products = $this->product->getTotalCount();
        $total_pages = ceil($total_products / $limit);
        
        // Make database connection available to view
        global $conn;
        
        include __DIR__ . '/../views/products/index.php';
    }
    
    public function show($id) {
        $product = $this->product->getById($id);
        
        if (!$product) {
            http_response_code(404);
            include __DIR__ . '/../views/errors/404.php';
            return;
        }
        
        // Get related products
        $related = $this->product->getFeatured(4);
        
        include __DIR__ . '/../views/products/show.php';
    }
    
    public function create() {
        if (!isLoggedIn()) {
            header('Location: ' . SITE_URL . '?page=login');
            exit;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            $price = $_POST['price'] ?? 0;
            $image = $this->handleImageUpload();
            
            $result = $this->product->create($name, $description, $price, $image);
            
            if ($result['success']) {
                $_SESSION['success'] = 'Product created successfully';
                header('Location: ' . SITE_URL . '?page=products');
                exit;
            } else {
                $_SESSION['error'] = $result['message'];
            }
        }
        
        include __DIR__ . '/../views/products/create.php';
    }
    
    public function edit($id) {
        if (!isLoggedIn()) {
            header('Location: ' . SITE_URL . '?page=login');
            exit;
        }
        
        $product = $this->product->getById($id);
        
        if (!$product) {
            http_response_code(404);
            include __DIR__ . '/../views/errors/404.php';
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            $price = $_POST['price'] ?? 0;
            
            $image = $this->handleImageUpload();
            if (!$image) {
                $image = $product['image']; // Keep existing image
            }
            
            if ($this->product->update($id, $name, $description, $price, $image)) {
                $_SESSION['success'] = 'Product updated successfully';
                header('Location: ' . SITE_URL . '?page=products');
                exit;
            } else {
                $_SESSION['error'] = 'Failed to update product';
            }
        }
        
        include __DIR__ . '/../views/products/edit.php';
    }
    
    public function delete($id) {
        if (!isLoggedIn()) {
            header('Location: ' . SITE_URL . '?page=login');
            exit;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($this->product->delete($id)) {
                $_SESSION['success'] = 'Product deleted successfully';
            } else {
                $_SESSION['error'] = 'Failed to delete product';
            }
            header('Location: ' . SITE_URL . '?page=products');
            exit;
        }
        
        $product = $this->product->getById($id);
        if ($product) {
            include __DIR__ . '/../views/products/delete.php';
        } else {
            http_response_code(404);
            include __DIR__ . '/../views/errors/404.php';
        }
    }
    
    public function addToCart($product_id) {
        $quantity = $_POST['quantity'] ?? 1;
        $result = $this->cart->add($product_id, $quantity);
        
        if ($result['success']) {
            $_SESSION['success'] = $result['message'];
        } else {
            $_SESSION['error'] = $result['message'];
        }
        
        header('Location: ' . $_SERVER['HTTP_REFERER'] ?? SITE_URL . '?page=products');
        exit;
    }
    
    public function featured() {
        $products = $this->product->getFeatured(6);
        
        // Make database connection available to view
        global $conn;
        
        include __DIR__ . '/../views/products/featured.php';
    }
    
    private function handleImageUpload() {
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/products/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_name = time() . '_' . basename($_FILES['image']['name']);
            $target_path = $upload_dir . $file_name;
            
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
            $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            if (in_array($file_extension, $allowed_types)) {
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                    return 'assets/images/products/' . $file_name;
                }
            }
        }
        return null;
    }
}
?>
<?php
session_start();

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'online_store');

// Database Connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// PayMongo Configuration
define('PAYMONGO_SECRET', 'your_test_key'); // Test key
define('PAYMONGO_PUBLIC', 'your_public_key'); // Test public key
define('PAYMONGO_API_URL', 'https://api.paymongo.com/v1');

// Site Configuration
define('SITE_NAME', 'Art Gallery Store');
define('SITE_URL', 'http://localhost/online_store');
define('CURRENCY', 'PHP');

// Start cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// User session check
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUser() {
    if (isLoggedIn()) {
        global $conn;
        $user_id = $_SESSION['user_id'];
        $result = $conn->query("SELECT * FROM users WHERE id = $user_id");
        return $result->fetch_assoc();
    }
    return null;
}
?>
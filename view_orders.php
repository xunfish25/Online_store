<?php
// View orders in database
require_once 'config/config.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Order Status - " . SITE_NAME . "</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; text-align: center; margin-bottom: 30px; }
        h2 { color: #667eea; margin-top: 30px; margin-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #667eea; color: white; font-weight: bold; }
        tr:hover { background: #f8f9ff; }
        .status-pending { color: #ffc107; font-weight: bold; }
        .status-paid { color: #28a745; font-weight: bold; }
        .status-failed { color: #dc3545; font-weight: bold; }
        .btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn:hover { background: #5a6fd8; }
        .summary { background: #e8f5e8; padding: 15px; border-radius: 5px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>📊 Order Management Dashboard</h1>";

// Check orders table
echo "<h2>📦 Orders</h2>";
$result = $conn->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 20");

if ($result && $result->num_rows > 0) {
    echo "<table>
        <tr>
            <th>Order ID</th>
            <th>User ID</th>
            <th>Total Amount</th>
            <th>Payment Status</th>
            <th>Payment Reference</th>
            <th>Created At</th>
        </tr>";
    
    while ($row = $result->fetch_assoc()) {
        $status_class = 'status-' . $row['payment_status'];
        echo "<tr>
            <td><strong>#{$row['id']}</strong></td>
            <td>" . ($row['user_id'] == 0 ? 'Guest' : 'User ' . $row['user_id']) . "</td>
            <td>₱" . number_format($row['total_amount'], 2) . "</td>
            <td><span class='$status_class'>" . ucfirst($row['payment_status']) . "</span></td>
            <td>" . ($row['payment_reference'] ? substr($row['payment_reference'], 0, 20) . '...' : 'N/A') . "</td>
            <td>" . date('M j, Y H:i', strtotime($row['created_at'])) . "</td>
        </tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: #dc3545;'>❌ No orders found in database</p>";
}

// Check order_items table
echo "<h2>🛍️ Order Items</h2>";
$result = $conn->query("SELECT oi.*, o.created_at FROM order_items oi JOIN orders o ON oi.order_id = o.id ORDER BY oi.id DESC LIMIT 20");

if ($result && $result->num_rows > 0) {
    echo "<table>
        <tr>
            <th>Item ID</th>
            <th>Order ID</th>
            <th>Product ID</th>
            <th>Quantity</th>
            <th>Price</th>
            <th>Order Date</th>
        </tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>
            <td>{$row['id']}</td>
            <td><strong>#{$row['order_id']}</strong></td>
            <td>{$row['product_id']}</td>
            <td>{$row['quantity']}</td>
            <td>₱" . number_format($row['price'], 2) . "</td>
            <td>" . date('M j, Y H:i', strtotime($row['created_at'])) . "</td>
        </tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: #dc3545;'>❌ No order items found in database</p>";
}

// Summary statistics
echo "<div class='summary'>";
echo "<h2>📈 Summary Statistics</h2>";

$total_orders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'pending'")->fetch_assoc()['count'];
$paid_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'paid'")->fetch_assoc()['count'];
$failed_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'failed'")->fetch_assoc()['count'];
$total_revenue = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'paid'")->fetch_assoc()['total'];

echo "<p><strong>Total Orders:</strong> $total_orders</p>";
echo "<p><strong>Pending Orders:</strong> <span class='status-pending'>$pending_orders</span></p>";
echo "<p><strong>Paid Orders:</strong> <span class='status-paid'>$paid_orders</span></p>";
echo "<p><strong>Failed Orders:</strong> <span class='status-failed'>$failed_orders</span></p>";
echo "<p><strong>Total Revenue:</strong> ₱" . number_format($total_revenue, 2) . "</p>";
echo "</div>";

echo "<div style='text-align: center; margin-top: 30px;'>";
echo "<a href='?page=checkout' class='btn'>🛒 Go to Checkout</a>";
echo "<a href='?page=home' class='btn'>🏠 Back to Store</a>";
echo "<a href='view_orders.php' class='btn'>🔄 Refresh</a>";
echo "</div>";

echo "</div>
</body>
</html>";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Payment Successful</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Arial', sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 0; margin-bottom: 30px; }
        .nav { display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 24px; font-weight: bold; }
        .nav-links a { color: white; text-decoration: none; margin-left: 20px; padding: 8px 16px; border-radius: 5px; transition: background 0.3s; }
        .nav-links a:hover { background: rgba(255,255,255,0.2); }
        .success-container { background: white; border-radius: 10px; padding: 40px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success-icon { font-size: 64px; color: #28a745; margin-bottom: 20px; }
        .success-title { font-size: 32px; color: #28a745; margin-bottom: 20px; }
        .success-message { font-size: 18px; color: #666; margin-bottom: 30px; }
        .order-details { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px; text-align: left; }
        .order-details h3 { margin-bottom: 15px; color: #333; }
        .order-detail { display: flex; justify-content: space-between; margin-bottom: 10px; }
        .btn { display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 10px; transition: background 0.3s; }
        .btn:hover { background: #5a6fd8; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="nav">
                <div class="logo"><?php echo SITE_NAME; ?></div>
                <div class="nav-links">
                    <a href="?page=home">Home</a>
                    <a href="?page=products">All Products</a>
                    <a href="?page=cart">Cart</a>
                    <?php if (isLoggedIn()): ?>
                        <a href="?page=orders">My Orders</a>
                        <a href="?page=logout">Logout</a>
                    <?php else: ?>
                        <a href="?page=login">Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="success-container">
            <div class="success-icon">✅</div>
            <h1 class="success-title">Payment Successful!</h1>
            <p class="success-message">
                Thank you for your purchase. Your order has been successfully placed and is being processed.
            </p>

            <?php if (isset($order)): ?>
                <div class="order-details">
                    <h3>Order Details</h3>
                    <div class="order-detail">
                        <span>Order ID:</span>
                        <span>#<?php echo $order['id']; ?></span>
                    </div>
                    <div class="order-detail">
                        <span>Payment Status:</span>
                        <span style="color: #28a745; font-weight: bold;"><?php echo ucfirst($order['payment_status']); ?></span>
                    </div>
                    <div class="order-detail">
                        <span>Total Amount:</span>
                        <span>₱<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                    <div class="order-detail">
                        <span>Order Date:</span>
                        <span><?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <div>
                <a href="?page=orders" class="btn">View My Orders</a>
                <a href="?page=products" class="btn btn-secondary">Continue Shopping</a>
            </div>
        </div>
    </div>
</body>
</html>

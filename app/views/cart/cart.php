<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Shopping Cart</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Arial', sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 0; margin-bottom: 30px; }
        .nav { display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 24px; font-weight: bold; }
        .nav-links a { color: white; text-decoration: none; margin-left: 20px; padding: 8px 16px; border-radius: 5px; transition: background 0.3s; }
        .nav-links a:hover { background: rgba(255,255,255,0.2); }
        .page-title { text-align: center; font-size: 36px; margin-bottom: 40px; color: #333; }
        .cart-container { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; }
        .cart-items { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .cart-summary { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); height: fit-content; }
        .cart-item { display: flex; gap: 20px; padding: 20px 0; border-bottom: 1px solid #eee; }
        .cart-item:last-child { border-bottom: none; }
        .item-image { width: 100px; height: 100px; background: linear-gradient(45deg, #f093fb 0%, #f5576c 100%); border-radius: 5px; display: flex; align-items: center; justify-content: center; color: white; }
        .item-details { flex: 1; }
        .item-name { font-size: 18px; font-weight: bold; margin-bottom: 5px; }
        .item-price { color: #ff6b6b; font-weight: bold; }
        .item-quantity { display: flex; align-items: center; gap: 10px; margin-top: 10px; }
        .quantity-input { width: 60px; padding: 5px; border: 1px solid #ddd; border-radius: 5px; text-align: center; }
        .remove-btn { color: #dc3545; text-decoration: none; font-size: 14px; }
        .remove-btn:hover { text-decoration: underline; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 15px; }
        .summary-row.total { font-size: 20px; font-weight: bold; border-top: 2px solid #eee; padding-top: 15px; }
        .checkout-btn { width: 100%; padding: 15px; background: #28a745; color: white; border: none; border-radius: 5px; font-size: 18px; cursor: pointer; transition: background 0.3s; }
        .checkout-btn:hover { background: #218838; }
        .continue-shopping { text-align: center; margin-top: 20px; }
        .continue-shopping a { color: #667eea; text-decoration: none; }
        .continue-shopping a:hover { text-decoration: underline; }
        .alert { padding: 15px; margin: 20px 0; border-radius: 5px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .empty-cart { text-align: center; padding: 60px 20px; }
        .empty-cart h2 { color: #666; margin-bottom: 20px; }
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
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <h1 class="page-title">Shopping Cart</h1>

        <?php if (!empty($cart_items)): ?>
            <div class="cart-container">
                <div class="cart-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item">
                            <div class="item-image">
                                <?php if ($item['image']): ?>
                                    <img src="<?php echo $item['image']; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 5px;">
                                <?php else: ?>
                                    Art
                                <?php endif; ?>
                            </div>
                            <div class="item-details">
                                <h3 class="item-name"><?php echo htmlspecialchars($item['name']); ?></h3>
                                <div class="item-price">₱<?php echo number_format($item['price'], 2); ?></div>
                                <div class="item-quantity">
                                    <form method="POST" action="?page=cart_update" style="display: flex; align-items: center; gap: 10px;">
                                        <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                        <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" class="quantity-input">
                                        <button type="submit" style="padding: 5px 10px; background: #667eea; color: white; border: none; border-radius: 3px; cursor: pointer;">Update</button>
                                    </form>
                                    <a href="?page=cart_remove&product_id=<?php echo $item['id']; ?>" class="remove-btn" onclick="return confirm('Remove this item?')">Remove</a>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 18px; font-weight: bold;">₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary">
                    <h3 style="margin-bottom: 20px;">Order Summary</h3>
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>₱<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping:</span>
                        <span>₱<?php echo number_format($shipping_fee, 2); ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total:</span>
                        <span>₱<?php echo number_format($grand_total, 2); ?></span>
                    </div>
                    
                    <a href="?page=checkout" class="checkout-btn" style="display: block; text-align: center; text-decoration: none; margin-top: 20px;">Proceed to Checkout</a>
                    
                    <div class="continue-shopping">
                        <a href="?page=products">← Continue Shopping</a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-cart">
                <h2>Your cart is empty</h2>
                <p style="color: #666; margin-bottom: 30px;">Looks like you haven't added any artworks to your cart yet.</p>
                <a href="?page=products" class="btn" style="display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;">Browse Artworks</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Art Gallery Store</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Arial', sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 0; margin-bottom: 30px; }
        .nav { display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 24px; font-weight: bold; }
        .nav-links a { color: white; text-decoration: none; margin-left: 20px; padding: 8px 16px; border-radius: 5px; transition: background 0.3s; }
        .nav-links a:hover { background: rgba(255,255,255,0.2); }
        .hero { text-align: center; padding: 60px 0; }
        .hero h1 { font-size: 48px; margin-bottom: 20px; }
        .hero p { font-size: 20px; margin-bottom: 30px; opacity: 0.9; }
        .btn { display: inline-block; padding: 12px 24px; background: #ff6b6b; color: white; text-decoration: none; border-radius: 5px; transition: background 0.3s; }
        .btn:hover { background: #ff5252; }
        .products { margin-top: 50px; }
        .section-title { text-align: center; font-size: 36px; margin-bottom: 40px; color: #333; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; }
        .product-card { background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.1); transition: transform 0.3s; }
        .product-card:hover { transform: translateY(-5px); }
        .product-image { height: 200px; background: linear-gradient(45deg, #f093fb 0%, #f5576c 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 18px; }
        .product-info { padding: 20px; }
        .product-name { font-size: 20px; font-weight: bold; margin-bottom: 10px; }
        .product-price { color: #ff6b6b; font-size: 24px; font-weight: bold; margin-bottom: 15px; }
        .product-description { color: #666; margin-bottom: 20px; }
        .add-to-cart { width: 100%; padding: 12px; background: #4CAF50; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; transition: background 0.3s; }
        .add-to-cart:hover { background: #45a049; }
        .alert { padding: 15px; margin: 20px 0; border-radius: 5px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .cart-badge { background: #ff6b6b; color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px; }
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
                    <a href="?page=cart">Cart <span class="cart-badge" id="cart-count"><?php 
                        $cart = new Cart($conn);
                        echo $cart->getItemCount(); 
                    ?></span></a>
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

        <div class="hero">
            <h1>Welcome to Art Gallery Store</h1>
            <p>Discover beautiful hand-painted artworks for your home and office</p>
            <a href="?page=products" class="btn">Browse All Products</a>
        </div>

        <div class="products">
            <h2 class="section-title">Featured Artworks</h2>
            
            <?php if ($products && $products->num_rows > 0): ?>
                <div class="product-grid">
                    <?php while ($product = $products->fetch_assoc()): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php if ($product['image']): ?>
                                    <img src="<?php echo $product['image']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                    Art Image
                                <?php endif; ?>
                            </div>
                            <div class="product-info">
                                <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                                <div class="product-price">₱<?php echo number_format($product['price'], 2); ?></div>
                                <p class="product-description"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?></p>
                                <form method="POST" action="?page=cart_add" style="display: flex; gap: 10px;">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <input type="number" name="quantity" value="1" min="1" style="width: 80px; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                                    <button type="submit" class="add-to-cart">Add to Cart</button>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #666;">No products available at the moment.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Update cart count
        function updateCartCount() {
            const cartCount = document.getElementById('cart-count');
            if (cartCount) {
                // Get cart count from session
                <?php 
                $cart = new Cart($conn);
                $cart_count = $cart->getItemCount();
                ?>
                cartCount.textContent = '<?php echo $cart_count; ?>';
            }
        }
        
        // Update cart count on page load
        updateCartCount();
    </script>
</body>
</html>

 <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - All Products</title>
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
        .filters { background: white; padding: 20px; border-radius: 10px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .filter-form { display: flex; gap: 15px; align-items: center; flex-wrap: wrap; }
        .filter-form input, .filter-form select { padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .filter-form button { padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer; }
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
        .pagination { display: flex; justify-content: center; gap: 10px; margin-top: 40px; }
        .pagination a { padding: 10px 15px; background: white; border: 1px solid #ddd; text-decoration: none; border-radius: 5px; }
        .pagination a.active { background: #667eea; color: white; }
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
                    <a href="?page=cart">Cart <span class="cart-badge"><?php 
                        // Debug: Check if session exists
                        if (!isset($_SESSION['cart'])) {
                            $_SESSION['cart'] = [];
                        }
                        
                        $cart = new Cart($conn);
                        $cart_count = $cart->getItemCount();
                        
                        // Debug output
                        echo "<!-- Cart session: " . print_r($_SESSION['cart'], true) . " -->";
                        echo "<!-- Cart count: " . $cart_count . " -->";
                        
                        echo $cart_count; 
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

        <h1 class="page-title">All Products</h1>

        <div class="filters">
            <form class="filter-form" method="GET">
                <input type="hidden" name="page" value="products">
                <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                <input type="number" name="min_price" placeholder="Min Price" value="<?php echo htmlspecialchars($_GET['min_price'] ?? ''); ?>">
                <input type="number" name="max_price" placeholder="Max Price" value="<?php echo htmlspecialchars($_GET['max_price'] ?? ''); ?>">
                <button type="submit">Filter</button>
                <a href="?page=products" style="text-decoration: none; color: #667eea;">Clear</a>
            </form>
        </div>
        
        <?php if ($products && $products->num_rows > 0): ?>
            <div class="product-grid">
                <?php while($p = $products->fetch_assoc()): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <?php if ($p['image']): ?>
                                <img src="<?php echo $p['image']; ?>" alt="<?php echo htmlspecialchars($p['name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                Product Image
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <h3 class="product-name"><?php echo htmlspecialchars($p['name']); ?></h3>
                            <div class="product-price">₱<?php echo number_format($p['price'], 2); ?></div>
                            <p class="product-description"><?php echo htmlspecialchars(substr($p['description'], 0, 150)) . '...'; ?></p>
                            <form method="POST" action="?page=cart_add" style="display: flex; gap: 10px;">
                                <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                <input type="number" name="quantity" value="1" min="1" style="width: 80px; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                                <button type="submit" class="add-to-cart">Add to Cart</button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p style="text-align: center; color: #666;">No products found matching your criteria.</p>
        <?php endif; ?>
    </div>
</body>
</html>
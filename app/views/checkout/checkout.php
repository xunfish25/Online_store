<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Checkout</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Arial', sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 0; margin-bottom: 30px; }
        .nav { display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 24px; font-weight: bold; }
        .nav-links a { color: white; text-decoration: none; margin-left: 20px; padding: 8px 16px; border-radius: 5px; transition: background 0.3s; }
        .nav-links a:hover { background: rgba(255,255,255,0.2); }
        .page-title { text-align: center; font-size: 36px; margin-bottom: 40px; color: #333; }
        .checkout-container { background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .order-summary { margin-bottom: 30px; }
        .order-item { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eee; }
        .order-item:last-child { border-bottom: none; }
        .payment-methods { margin-top: 30px; }
        .payment-option { display: block; width: 100%; padding: 15px; margin-bottom: 15px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer; transition: all 0.3s; }
        .payment-option:hover { border-color: #667eea; background: #f8f9ff; }
        .payment-option.selected { border-color: #667eea; background: #f8f9ff; }
        .payment-option input[type="radio"] { margin-right: 10px; }
        .payment-label { display: flex; align-items: center; font-size: 16px; }
        .payment-icon { margin-right: 10px; font-size: 20px; }
        .card-form { display: none; margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .checkout-btn { width: 100%; padding: 15px; background: #28a745; color: white; border: none; border-radius: 5px; font-size: 18px; cursor: pointer; transition: background 0.3s; }
        .checkout-btn:hover { background: #218838; }
        .checkout-btn:disabled { background: #ccc; cursor: not-allowed; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
        .summary-row.total { font-size: 20px; font-weight: bold; border-top: 2px solid #eee; padding-top: 10px; }
        .alert { padding: 15px; margin: 20px 0; border-radius: 5px; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .loading { display: none; text-align: center; padding: 20px; }
        .spinner { border: 4px solid #f3f3f3f; border-top: 4px solid #667eea; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin: 0 auto; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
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
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <h1 class="page-title">Checkout</h1>

        <div class="checkout-container">
            <div class="order-summary">
                <h3>Order Summary</h3>
                <?php foreach ($cart_items as $item): ?>
                    <div class="order-item">
                        <span><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['quantity']; ?></span>
                        <span>₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                    </div>
                <?php endforeach; ?>
                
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
            </div>

            <form id="checkout-form">
                <div class="payment-methods">
                    <h3>Payment Method</h3>
                    
                    <label class="payment-option">
                        <div class="payment-label">
                            <input type="radio" name="payment_method" value="gcash" required>
                            <span class="payment-icon">📱</span>
                            <span>GCash - Mobile Wallet</span>
                        </div>
                    </label>

                    <label class="payment-option">
                        <div class="payment-label">
                            <input type="radio" name="payment_method" value="card" id="card-payment">
                            <span class="payment-icon">💳</span>
                            <span>Credit/Debit Card</span>
                        </div>
                    </label>
                </div>

                <div id="card-form" class="card-form">
                    <h4>Card Details</h4>
                    <div class="form-group">
                        <label for="card_name">Cardholder Name</label>
                        <input type="text" id="card_name" name="card_name" required>
                    </div>
                    <div class="form-group">
                        <label for="card_number">Card Number</label>
                        <input type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="exp_month">Expiry Month</label>
                            <input type="text" id="exp_month" name="exp_month" placeholder="MM" required>
                        </div>
                        <div class="form-group">
                            <label for="exp_year">Expiry Year</label>
                            <input type="text" id="exp_year" name="exp_year" placeholder="YY" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="cvc">CVC</label>
                        <input type="text" id="cvc" name="cvc" placeholder="123" required>
                    </div>
                </div>

                <button type="button" class="checkout-btn" id="pay-btn" onclick="goToPayMongo()">
                    Pay ₱<?php echo number_format($grand_total, 2); ?>
                </button>
            </form>

            <div class="loading" id="loading">
                <div class="spinner"></div>
                <p>Processing payment...</p>
            </div>
        </div>
    </div>

    <script>
        // Create order and redirect to PayMongo
        function goToPayMongo() {
            const loading = document.getElementById('loading');
            const payBtn = document.getElementById('pay-btn');
            
            loading.style.display = 'block';
            payBtn.disabled = true;
            
            // Redirect to order creation and PayMongo
            window.location.href = 'process_checkout_payment.php';
        }

        // Payment method selection
        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const cardForm = document.getElementById('card-form');
                if (this.value === 'card') {
                    cardForm.style.display = 'block';
                } else {
                    cardForm.style.display = 'none';
                }
            });
        });

        // Style selected payment option
        document.querySelectorAll('.payment-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('selected'));
                this.classList.add('selected');
            });
        });
    </script>
</body>
</html>
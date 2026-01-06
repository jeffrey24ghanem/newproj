<?php
session_start();

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Connect to DB
$con = new mysqli('localhost', 'root', 'Dq1w2e3r4', 'qresto_db');

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_quantity'])) {
        $item_id = (int)$_POST['item_id'];
        $new_quantity = (int)$_POST['quantity'];
        
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['id'] == $item_id) {
                if ($new_quantity <= 0) {
                    // Remove item
                    $_SESSION['cart'] = array_filter($_SESSION['cart'], function($i) use ($item_id) {
                        return $i['id'] != $item_id;
                    });
                } else {
                    $item['quantity'] = $new_quantity;
                }
                break;
            }
        }
    } elseif (isset($_POST['remove_item'])) {
        $item_id = $_POST['item_id'];
        $_SESSION['cart'] = array_filter($_SESSION['cart'], function($item) use ($item_id) {
            return $item['id'] != $item_id;
        });
    } elseif (isset($_POST['clear_cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Refresh page
    header("Location: cart.php");
    exit();
}

// Calculate cart totals
$cart_total = 0;
$cart_count = 0;
$tax_rate = 0.10; // 10% tax
$service_fee = $cart_total * 0.05; // 5% service fee

foreach ($_SESSION['cart'] as $item) {
    $cart_total += $item['price'] * $item['quantity'];
    $cart_count += $item['quantity'];
}

$tax_amount = $cart_total * $tax_rate;
$grand_total = $cart_total + $tax_amount + $service_fee;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart - Qresto</title>
    <style>
        :root {
            --primary: #4F46E5;
            --primary-dark: #4338CA;
            --secondary: #10B981;
            --danger: #EF4444;
            --dark: #1F2937;
            --light: #F9FAFB;
            --gray: #6B7280;
            --border: #E5E7EB;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        body {
            background: #f8fafc;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        /* Header */
        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 30px 0;
            margin-bottom: 30px;
            border-bottom: 2px solid var(--border);
        }
        
        .header-left h1 {
            font-size: 36px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .header-left p {
            color: var(--gray);
            font-size: 16px;
        }
        
        .cart-stats {
            display: flex;
            gap: 20px;
        }
        
        .stat-item {
            text-align: right;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
        }
        
        .stat-label {
            font-size: 14px;
            color: var(--gray);
        }
        
        /* Cart Items */
        .cart-items-container {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }
        
        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr 150px 150px 100px;
            gap: 20px;
            align-items: center;
            padding: 25px 30px;
            border-bottom: 1px solid var(--border);
            transition: all 0.3s ease;
        }
        
        .cart-item:hover {
            background: var(--light);
        }
        
        .item-image {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
        }
        
        .item-info h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .item-price {
            color: var(--primary);
            font-weight: 700;
            font-size: 16px;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quantity-btn {
            width: 36px;
            height: 36px;
            border: 2px solid var(--border);
            background: white;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 18px;
            color: var(--gray);
            transition: all 0.2s;
        }
        
        .quantity-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }
        
        .quantity-input {
            width: 60px;
            height: 36px;
            border: 2px solid var(--border);
            border-radius: 8px;
            text-align: center;
            font-weight: 600;
            color: var(--dark);
        }
        
        .item-total {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
            text-align: center;
        }
        
        .remove-btn {
            background: var(--danger);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .remove-btn:hover {
            background: #DC2626;
            transform: scale(1.05);
        }
        
        /* Summary */
        .cart-summary {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .summary-row.total {
            border-bottom: none;
            border-top: 2px solid var(--border);
            margin-top: 10px;
            padding-top: 20px;
        }
        
        .summary-label {
            color: var(--gray);
        }
        
        .summary-value {
            font-weight: 600;
            color: var(--dark);
        }
        
        .total .summary-value {
            font-size: 28px;
            font-weight: 800;
            color: var(--primary);
        }
        
        /* Actions */
        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 20px;
            margin-top: 30px;
        }
        
        .action-btn {
            padding: 18px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        
        .btn-secondary:hover {
            background: var(--light);
            transform: translateY(-2px);
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
            border: none;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.3);
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
            border: none;
        }
        
        .btn-danger:hover {
            background: #DC2626;
            transform: translateY(-2px);
        }
        
        /* Empty State */
        .empty-cart {
            text-align: center;
            padding: 80px 20px;
        }
        
        .empty-icon {
            font-size: 80px;
            color: var(--gray);
            opacity: 0.3;
            margin-bottom: 20px;
        }
        
        .empty-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }
        
        .empty-description {
            color: var(--gray);
            margin-bottom: 30px;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="cart-header">
            <div class="header-left">
                <h1>My Shopping Cart</h1>
                <p>Table <?php echo $_SESSION['table_number'] ?? 'Not Set'; ?></p>
            </div>
            
            <div class="cart-stats">
                <div class="stat-item">
                    <div class="stat-value"><?php echo $cart_count; ?></div>
                    <div class="stat-label">Items</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value">$<?php echo number_format($cart_total, 2); ?></div>
                    <div class="stat-label">Subtotal</div>
                </div>
            </div>
        </div>
        
        <?php if (empty($_SESSION['cart'])): ?>
            <!-- Empty Cart -->
            <div class="empty-cart">
                <div class="empty-icon">🛒</div>
                <h2 class="empty-title">Your cart is empty</h2>
                <p class="empty-description">
                    Looks like you haven't added any items to your cart yet. Browse our menu and add some delicious items!
                </p>
                <a href="menu.php" class="action-btn btn-primary" style="max-width: 300px; margin: 0 auto;">
                    <span>Browse Menu</span>
                    <span>→</span>
                </a>
            </div>
        <?php else: ?>
            <!-- Cart Items -->
            <div class="cart-items-container">
                <?php foreach ($_SESSION['cart'] as $item): 
                    $item_total = $item['price'] * $item['quantity'];
                ?>
                <div class="cart-item">
                    <div class="item-image">
                        <?php 
                        $emoji = match(true) {
                            strpos(strtolower($item['name']), 'salad') !== false => '🥗',
                            strpos(strtolower($item['name']), 'cake') !== false => '🍰',
                            strpos(strtolower($item['name']), 'drink') !== false => '🥤',
                            strpos(strtolower($item['name']), 'juice') !== false => '🥤',
                            strpos(strtolower($item['name']), 'bread') !== false => '🍞',
                            default => '🍽️'
                        };
                        echo $emoji;
                        ?>
                    </div>
                    
                    <div class="item-info">
                        <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                        <div class="item-price">$<?php echo number_format($item['price'], 2); ?> each</div>
                    </div>
                    
                    <div class="quantity-controls">
                        <form method="POST" style="display: flex; align-items: center; gap: 10px;">
                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                            <button type="button" class="quantity-btn minus" onclick="updateQuantity(this, -1)">−</button>
                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                   min="1" max="20" class="quantity-input" readonly>
                            <button type="button" class="quantity-btn plus" onclick="updateQuantity(this, 1)">+</button>
                        </form>
                    </div>
                    
                    <div class="item-total">
                        $<?php echo number_format($item_total, 2); ?>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                        <button type="submit" name="remove_item" class="remove-btn">Remove</button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Summary -->
            <div class="cart-summary">
                <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 25px;">Order Summary</h2>
                
                <div class="summary-row">
                    <span class="summary-label">Subtotal (<?php echo $cart_count; ?> items)</span>
                    <span class="summary-value">$<?php echo number_format($cart_total, 2); ?></span>
                </div>
                
                <div class="summary-row">
                    <span class="summary-label">Tax (10%)</span>
                    <span class="summary-value">$<?php echo number_format($tax_amount, 2); ?></span>
                </div>
                
                <div class="summary-row">
                    <span class="summary-label">Service Fee</span>
                    <span class="summary-value">$<?php echo number_format($service_fee, 2); ?></span>
                </div>
                
                <div class="summary-row total">
                    <span class="summary-label">Total</span>
                    <span class="summary-value">$<?php echo number_format($grand_total, 2); ?></span>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <form method="POST">
                        <button type="submit" name="clear_cart" class="action-btn btn-danger" 
                                onclick="return confirm('Clear entire cart?')">
                            <span>Clear Cart</span>
                        </button>
                    </form>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <a href="menu.php" class="action-btn btn-secondary">
                            <span>Continue Shopping</span>
                        </a>
                        <a href="place_order.php" class="action-btn btn-primary">
                            <span>Place Order</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function updateQuantity(btn, change) {
            const form = btn.closest('form');
            const input = form.querySelector('.quantity-input');
            let current = parseInt(input.value);
            let newValue = current + change;
            
            if (newValue >= 1 && newValue <= 20) {
                input.value = newValue;
                
                // Submit the form
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'update_quantity';
                hiddenInput.value = '1';
                form.appendChild(hiddenInput);
                
                setTimeout(() => {
                    form.submit();
                }, 300);
            }
        }
        
        // Animate cart items
        document.addEventListener('DOMContentLoaded', function() {
            const cartItems = document.querySelectorAll('.cart-item');
            cartItems.forEach((item, index) => {
                item.style.opacity = '0';
                item.style.transform = 'translateX(20px)';
                
                setTimeout(() => {
                    item.style.transition = 'all 0.5s ease';
                    item.style.opacity = '1';
                    item.style.transform = 'translateX(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>
<?php if (isset($con)) $con->close(); ?>
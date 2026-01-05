<?php
session_start();
$_SESSION['branch_id'] = 1;
// Check if user has dining session
if (!isset($_SESSION['user_id']) || !isset($_SESSION['branch_id'])) {
    header("Location: home.php");
    exit();
}

// Initialize cart in session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Connect to DB
$con = new mysqli('localhost', 'root', 'Dq1w2e3r4', 'qresto_db');
$branch_id = $_SESSION['branch_id'];

// Get menu categories
$categories_query = "SELECT category_id, name FROM menu_category WHERE branch_id = $branch_id ORDER BY name";
$categories_result = $con->query($categories_query);

// Handle Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $item_id = (int)$_POST['item_id'];
    $item_name = $_POST['item_name'];
    $price = (float)$_POST['price'];
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    
    // Check if item already in cart
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['id'] == $item_id) {
            $item['quantity'] += $quantity;
            $found = true;
            break;
        }
    }
    
    // If not found, add new item
    if (!$found) {
        $_SESSION['cart'][] = [
            'id' => $item_id,
            'name' => $item_name,
            'price' => $price,
            'quantity' => $quantity
        ];
    }
    
    // Show success notification
    $notification = "Added $item_name to cart!";
}

// Get all menu items
$items_query = "SELECT mi.item_id, mi.name, mi.description, mi.price, mc.name as category 
               FROM menu_item mi 
               JOIN menu_category mc ON mi.category_id = mc.category_id 
               WHERE mc.branch_id = $branch_id 
               ORDER BY mi.name";
$items_result = $con->query($items_query);

// Calculate cart total
$cart_total = 0;
$cart_count = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_total += $item['price'] * $item['quantity'];
    $cart_count += $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Qresto</title>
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
        }
        
        /* Header */
        .menu-header {
            background: white;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 100;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
            text-decoration: none;
        }
        
        .cart-indicator {
            display: flex;
            align-items: center;
            gap: 12px;
            background: var(--primary);
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .cart-indicator:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.3);
        }
        
        /* Notification */
        .notification {
            position: fixed;
            top: 100px;
            right: 40px;
            background: var(--secondary);
            color: white;
            padding: 16px 24px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 1000;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        /* Main Container */
        .menu-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px;
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 40px;
        }
        
        /* Sidebar */
        .sidebar {
            position: sticky;
            top: 120px;
            height: fit-content;
        }
        
        .category-list {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }
        
        .category-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 12px;
            text-decoration: none;
            color: var(--gray);
            margin-bottom: 8px;
            transition: all 0.3s ease;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            font-size: 16px;
            cursor: pointer;
        }
        
        .category-item:hover {
            background: var(--light);
            color: var(--primary);
        }
        
        .category-item.active {
            background: var(--primary);
            color: white;
            font-weight: 600;
        }
        
        .category-icon {
            font-size: 20px;
        }
        
        /* Menu Grid */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 30px;
        }
        
        .menu-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
        }
        
        .menu-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        
        .menu-image {
            height: 200px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 80px;
            color: white;
        }
        
        .menu-content {
            padding: 24px;
        }
        
        .menu-header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }
        
        .menu-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .menu-price {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
            white-space: nowrap;
        }
        
        .menu-description {
            color: var(--gray);
            line-height: 1.6;
            margin-bottom: 20px;
            font-size: 15px;
        }
        
        .menu-category {
            display: inline-block;
            padding: 6px 12px;
            background: var(--light);
            color: var(--primary);
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 16px;
        }
        
        .add-to-cart-form {
            display: flex;
            gap: 12px;
            align-items: center;
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            border: 2px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
            flex-shrink: 0;
        }
        
        .quantity-btn {
            width: 40px;
            height: 48px;
            background: var(--light);
            border: none;
            font-size: 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
        }
        
        .quantity-input {
            width: 50px;
            height: 48px;
            border: none;
            text-align: center;
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .add-cart-btn {
            flex: 1;
            background: var(--primary);
            color: white;
            border: none;
            padding: 0 24px;
            height: 48px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .add-cart-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .view-details-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            margin-top: 16px;
            padding: 8px 0;
        }
        
        /* Cart Sidebar */
        .cart-sidebar {
            position: fixed;
            top: 0;
            right: -400px;
            width: 400px;
            height: 100vh;
            background: white;
            box-shadow: -10px 0 40px rgba(0, 0, 0, 0.1);
            transition: right 0.3s ease;
            z-index: 1000;
            display: flex;
            flex-direction: column;
        }
        
        .cart-sidebar.open {
            right: 0;
        }
        
        .cart-header {
            padding: 30px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .cart-items {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
        }
        
        .cart-item {
            display: flex;
            gap: 16px;
            padding: 20px;
            background: var(--light);
            border-radius: 12px;
            margin-bottom: 12px;
        }
        
        .cart-item-image {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }
        
        .cart-item-details {
            flex: 1;
        }
        
        .cart-item-name {
            font-weight: 600;
            margin-bottom: 4px;
        }
        
        .cart-item-price {
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .cart-item-quantity {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .cart-total {
            padding: 30px;
            border-top: 1px solid var(--border);
            background: white;
        }
        
        .cart-total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }
        
        .cart-total-label {
            color: var(--gray);
        }
        
        .cart-total-amount {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
        }
        
        .checkout-btn {
            width: 100%;
            padding: 18px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
        }
        
        .checkout-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .empty-cart {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="menu-header">
        <a href="home.php" class="logo">
            <span>←</span>
            <span>Qresto Menu</span>
        </a>
        
        <a href="#" class="cart-indicator" onclick="toggleCart()">
            <span>🛒</span>
            <span>Cart (<?php echo $cart_count; ?>)</span>
            <span>•</span>
            <span>$<?php echo number_format($cart_total, 2); ?></span>
        </a>
    </div>
    
    <!-- Notification -->
    <?php if (isset($notification)): ?>
    <div class="notification" id="notification">
        <span>✅</span>
        <span><?php echo $notification; ?></span>
    </div>
    <script>
        setTimeout(() => {
            document.getElementById('notification').style.display = 'none';
        }, 3000);
    </script>
    <?php endif; ?>
    
    <!-- Main Content -->
    <div class="menu-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="category-list">
                <button class="category-item active" onclick="filterCategory('all')">
                    <span class="category-icon">🍽️</span>
                    <span>All Items</span>
                </button>
                <?php 
                $categories_result->data_seek(0); // Reset pointer
                while ($cat = $categories_result->fetch_assoc()): 
                    $icon = match(strtolower($cat['name'])) {
                        'appetizers' => '🥗',
                        'main course' => '🍖',
                        'desserts' => '🍰',
                        'drinks' => '🥤',
                        default => '🍽️'
                    };
                ?>
                <button class="category-item" onclick="filterCategory(<?php echo $cat['category_id']; ?>)">
                    <span class="category-icon"><?php echo $icon; ?></span>
                    <span><?php echo htmlspecialchars($cat['name']); ?></span>
                </button>
                <?php endwhile; ?>
            </div>
        </div>
        
        <!-- Menu Grid -->
        <div class="menu-grid" id="menu-grid">
            <?php while ($item = $items_result->fetch_assoc()): ?>
            <div class="menu-card" data-category="<?php echo $item['category']; ?>">
                <div class="menu-image">
                    <?php 
                    $emoji = match(strtolower($item['category'])) {
                        'appetizers' => '🥗',
                        'main course' => '🍖',
                        'desserts' => '🍰',
                        'drinks' => '🥤',
                        default => '🍽️'
                    };
                    echo $emoji;
                    ?>
                </div>
                <div class="menu-content">
                    <div class="menu-header-row">
                        <div>
                            <h3 class="menu-title"><?php echo htmlspecialchars($item['name']); ?></h3>
                            <span class="menu-category"><?php echo htmlspecialchars($item['category']); ?></span>
                        </div>
                        <div class="menu-price">$<?php echo number_format($item['price'], 2); ?></div>
                    </div>
                    
                    <p class="menu-description">
                        <?php echo htmlspecialchars($item['description'] ?: 'Delicious dish prepared with fresh ingredients.'); ?>
                    </p>
                    
                    <form method="POST" class="add-to-cart-form">
                        <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                        <input type="hidden" name="item_name" value="<?php echo htmlspecialchars($item['name']); ?>">
                        <input type="hidden" name="price" value="<?php echo $item['price']; ?>">
                        
                        <div class="quantity-selector">
                            <button type="button" class="quantity-btn minus" onclick="decrementQuantity(this)">−</button>
                            <input type="number" name="quantity" value="1" min="1" max="10" class="quantity-input" readonly>
                            <button type="button" class="quantity-btn plus" onclick="incrementQuantity(this)">+</button>
                        </div>
                        
                        <button type="submit" name="add_to_cart" class="add-cart-btn">
                            <span>Add to Cart</span>
                            <span>+</span>
                        </button>
                    </form>
                    
                    <a href="view_item.php?id=<?php echo $item['item_id']; ?>" class="view-details-btn">
                        <span>View Details</span>
                        <span>→</span>
                    </a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    
    <!-- Cart Sidebar -->
    <div class="cart-sidebar" id="cart-sidebar">
        <div class="cart-header">
            <h2 style="font-size: 24px; font-weight: 700;">Your Cart</h2>
            <button onclick="toggleCart()" style="background: none; border: none; font-size: 24px; cursor: pointer;">×</button>
        </div>
        
        <div class="cart-items">
            <?php if (empty($_SESSION['cart'])): ?>
                <div class="empty-cart">
                    <div style="font-size: 60px; margin-bottom: 20px;">🛒</div>
                    <p style="font-size: 18px; margin-bottom: 10px;">Your cart is empty</p>
                    <p style="color: var(--gray);">Add some delicious items from our menu!</p>
                </div>
            <?php else: ?>
                <?php foreach ($_SESSION['cart'] as $item): ?>
                <div class="cart-item">
                    <div class="cart-item-image">
                        <?php 
                        $emoji = match(true) {
                            strpos(strtolower($item['name']), 'salad') !== false => '🥗',
                            strpos(strtolower($item['name']), 'cake') !== false => '🍰',
                            strpos(strtolower($item['name']), 'drink') !== false => '🥤',
                            strpos(strtolower($item['name']), 'juice') !== false => '🥤',
                            default => '🍽️'
                        };
                        echo $emoji;
                        ?>
                    </div>
                    <div class="cart-item-details">
                        <div class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                        <div class="cart-item-price">$<?php echo number_format($item['price'], 2); ?> each</div>
                        <div class="cart-item-quantity">
                            <span>Quantity: <?php echo $item['quantity']; ?></span>
                            <span>•</span>
                            <span style="font-weight: 600;">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($_SESSION['cart'])): ?>
        <div class="cart-total">
            <div class="cart-total-row">
                <span class="cart-total-label">Subtotal</span>
                <span>$<?php echo number_format($cart_total, 2); ?></span>
            </div>
            <div class="cart-total-row">
                <span class="cart-total-label">Tax (10%)</span>
                <span>$<?php echo number_format($cart_total * 0.10, 2); ?></span>
            </div>
            <div class="cart-total-row">
                <span class="cart-total-label">Service Fee</span>
                <span>$2.00</span>
            </div>
            <div class="cart-total-row" style="margin-top: 20px; padding-top: 20px; border-top: 2px solid var(--border);">
                <span class="cart-total-label">Total</span>
                <span class="cart-total-amount">$<?php echo number_format($cart_total * 1.10 + 2, 2); ?></span>
            </div>
            
            <a href="cart.php">
                <button class="checkout-btn">Proceed to Checkout</button>
            </a>
            
            <a href="place_order.php" style="display: block; margin-top: 10px;">
                <button class="checkout-btn" style="background: var(--secondary);">Place Order Now</button>
            </a>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Cart functionality
        function toggleCart() {
            const sidebar = document.getElementById('cart-sidebar');
            sidebar.classList.toggle('open');
        }
        
        // Quantity selector
        function incrementQuantity(btn) {
            const input = btn.parentElement.querySelector('.quantity-input');
            if (parseInt(input.value) < 10) {
                input.value = parseInt(input.value) + 1;
            }
        }
        
        function decrementQuantity(btn) {
            const input = btn.parentElement.querySelector('.quantity-input');
            if (parseInt(input.value) > 1) {
                input.value = parseInt(input.value) - 1;
            }
        }
        
        // Category filtering
        function filterCategory(categoryId) {
            const items = document.querySelectorAll('.menu-card');
            const buttons = document.querySelectorAll('.category-item');
            
            // Update active button
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            // Filter items
            items.forEach(item => {
                if (categoryId === 'all') {
                    item.style.display = 'block';
                } else {
                    const itemCategory = item.getAttribute('data-category').toLowerCase();
                    const targetCategory = event.target.textContent.toLowerCase().trim();
                    item.style.display = itemCategory.includes(targetCategory) ? 'block' : 'none';
                }
            });
            
            // Animate filtered items
            setTimeout(() => {
                items.forEach((item, index) => {
                    if (item.style.display === 'block') {
                        item.style.opacity = '0';
                        item.style.transform = 'translateY(20px)';
                        
                        setTimeout(() => {
                            item.style.transition = 'all 0.5s ease';
                            item.style.opacity = '1';
                            item.style.transform = 'translateY(0)';
                        }, index * 50);
                    }
                });
            }, 10);
        }
        
        // Close cart when clicking outside
        document.addEventListener('click', (e) => {
            const sidebar = document.getElementById('cart-sidebar');
            const cartBtn = document.querySelector('.cart-indicator');
            
            if (sidebar.classList.contains('open') && 
                !sidebar.contains(e.target) && 
                !cartBtn.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    </script>
</body>
</html>
<?php $con->close(); ?>
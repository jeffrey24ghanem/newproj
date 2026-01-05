<?php
session_start();
$_SESSION['branch_id'] = 1;
$_SESSION['table_id'] = 1;
if (!isset($_SESSION['user_id']) || !isset($_SESSION['branch_id']) || !isset($_SESSION['table_id'])) {
    header("Location: home.php");
    exit();
}

if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

// Connect to DB
$con = new mysqli('localhost', 'root', 'Dq1w2e3r4', 'qresto_db');

$user_id = $_SESSION['user_id'];
$branch_id = $_SESSION['branch_id'];
$table_id = $_SESSION['table_id'];

// Calculate total
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Start transaction
$con->begin_transaction();

try {
    // 1. Insert into 'order' table (with backticks because order is reserved word)
    $order_query = "INSERT INTO `order` (branch_id, table_id, user_id, total_amount, status_id, created_at) 
                    VALUES ($branch_id, $table_id, $user_id, $total, 1, NOW())";
    
    if (!$con->query($order_query)) {
        throw new Exception("Failed to create order: " . $con->error);
    }
    
    $order_id = $con->insert_id;
    
    // 2. Insert into order_item table
    foreach ($_SESSION['cart'] as $item) {
        $item_query = "INSERT INTO order_item (order_id, item_id, quantity, price) 
                       VALUES ($order_id, {$item['id']}, {$item['quantity']}, {$item['price']})";
        
        if (!$con->query($item_query)) {
            throw new Exception("Failed to add order item: " . $con->error);
        }
    }
    
    // 3. Clear cart
    $_SESSION['cart'] = [];
    
    // 4. Commit transaction
    $con->commit();
    
    $success = true;
    $message = "Order #$order_id placed successfully!";
    
} catch (Exception $e) {
    $con->rollback();
    $success = false;
    $message = "Error: " . $e->getMessage();
}

$con->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - Qresto</title>
    <style>
        :root {
            --primary: #4F46E5;
            --primary-dark: #4338CA;
            --secondary: #10B981;
            --danger: #EF4444;
        }
        
        body { 
            font-family: 'Segoe UI', system-ui; 
            padding: 40px; 
            text-align: center; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .container { 
            max-width: 500px; 
            background: white; 
            padding: 50px; 
            border-radius: 24px; 
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.2); 
        }
        
        .success { 
            color: var(--secondary); 
            font-size: 80px; 
            margin-bottom: 20px; 
            animation: bounce 1s infinite alternate;
        }
        
        .error { 
            color: var(--danger); 
            font-size: 80px; 
            margin-bottom: 20px; 
        }
        
        @keyframes bounce {
            from { transform: translateY(0); }
            to { transform: translateY(-20px); }
        }
        
        .btn { 
            display: inline-block; 
            padding: 15px 35px; 
            margin: 10px; 
            background: var(--primary); 
            color: white; 
            text-decoration: none; 
            border-radius: 12px; 
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.3);
        }
        
        h1 {
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 20px;
            color: #1F2937;
        }
        
        p {
            font-size: 18px;
            color: #6B7280;
            margin-bottom: 30px;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($success): ?>
            <div class="success">✅</div>
            <h1>Order Placed Successfully!</h1>
            <p><?php echo $message; ?></p>
            <p><strong>Total:</strong> $<?php echo number_format($total, 2); ?></p>
            <p style="font-size: 16px; background: #F0F9FF; padding: 15px; border-radius: 10px; margin: 25px 0;">
                Your order has been sent to the kitchen. Estimated preparation time: <strong>15-20 minutes</strong>.
            </p>
            <div style="margin-top: 30px;">
                <a href="order_status.php" class="btn">Track Order</a>
                <a href="menu.php" class="btn" style="background: var(--secondary);">Order More</a>
            </div>
        <?php else: ?>
            <div class="error">❌</div>
            <h1>Order Failed</h1>
            <p><?php echo $message; ?></p>
            <a href="cart.php" class="btn" style="background: var(--danger);">Back to Cart</a>
        <?php endif; ?>
    </div>
</body>
</html>
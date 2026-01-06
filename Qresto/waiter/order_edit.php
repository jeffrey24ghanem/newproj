<?php
// ============================================
// EDIT ORDER - WITH PROPER AUTHENTICATION
// ============================================

session_start();

// Database connection
$con = mysqli_connect('localhost', 'root', '', 'qresto_db');
if (!$con) {
    die("Database connection failed!");
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if user is waiter
$query = "SELECT u.*, rt.name as role_name FROM user u JOIN role_type rt ON u.role_type_id = rt.role_type_id WHERE u.user_id = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user || $user['role_name'] !== 'waiter') {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Access Denied</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 50px; text-align: center; }
            .error-box { background: #ffebee; padding: 30px; border-radius: 10px; max-width: 500px; margin: 0 auto; }
        </style>
    </head>
    <body>
        <div class="error-box">
            <h2>⛔ Access Denied</h2>
            <p>Only waiters can access this page.</p>
            <p><a href="../login.php">Login as Waiter</a> | <a href="dashboard.php">Go to Dashboard</a></p>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Get order_id from URL
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
if ($order_id === 0) {
    header('Location: table_orders.php');
    exit();
}

// Get order details
$order_query = "SELECT o.*, os.name as status_name, rt.table_number, b.name as branch_name 
                FROM `order` o 
                JOIN order_status os ON o.status_id = os.status_id 
                JOIN restaurant_table rt ON o.table_id = rt.table_id 
                JOIN branch b ON rt.branch_id = b.branch_id 
                WHERE o.order_id = ? AND o.user_id = ?";
$stmt = mysqli_prepare($con, $order_query);
mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$order_result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($order_result);

if (!$order) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Order Not Found</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 50px; text-align: center; }
            .error-box { background: #ffebee; padding: 30px; border-radius: 10px; max-width: 500px; margin: 0 auto; }
        </style>
    </head>
    <body>
        <div class="error-box">
            <h2>❌ Order Not Found</h2>
            <p>This order doesn't exist or you don't have permission to access it.</p>
            <p><a href="table_orders.php">Go to Orders</a></p>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Get order items
$items_query = "SELECT oi.*, mi.name as item_name, mi.price as original_price 
                FROM order_item oi 
                JOIN menu_item mi ON oi.item_id = mi.item_id 
                WHERE oi.order_id = ?";
$stmt = mysqli_prepare($con, $items_query);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$items_result = mysqli_stmt_get_result($stmt);

// Get available menu items
$menu_query = "SELECT mi.*, mc.name as category_name 
               FROM menu_item mi 
               JOIN menu_category mc ON mi.category_id = mc.category_id 
               ORDER BY mc.name, mi.name";
$menu_result = mysqli_query($con, $menu_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Order - Qresto</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fb;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #667eea;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            display: inline-block;
            border: none;
            cursor: pointer;
            font-weight: 600;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .order-info {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .info-item {
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .info-label {
            font-weight: 600;
            color: #333;
        }
        
        .info-value {
            color: #666;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-preparing { background: #cce5ff; color: #004085; }
        .status-ready { background: #d4edda; color: #155724; }
        
        .items-section {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .items-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            color: #667eea;
            font-weight: 600;
        }
        
        .items-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .items-table tr:hover {
            background: #f8f9fa;
        }
        
        .add-item-form {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 14px;
        }
        
        .btn-danger {
            background: #dc3545;
        }
        
        .total-section {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: right;
            font-size: 1.2em;
            font-weight: bold;
            color: #333;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .items-table {
                font-size: 14px;
            }
            
            .items-table th, .items-table td {
                padding: 10px;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-edit"></i> Edit Order #<?php echo $order_id; ?></h1>
            <div>
                <a href="table_orders.php?table_id=<?php echo $order['table_id']; ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Orders
                </a>
            </div>
        </div>

        <!-- Order Information -->
        <div class="order-info">
            <h3>Order Information</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Table</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['table_number']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Branch</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['branch_name']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Created</div>
                    <div class="info-value"><?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Status</div>
                    <div class="info-value">
                        <span class="status-badge status-<?php echo strtolower($order['status_name']); ?>">
                            <?php echo ucfirst($order['status_name']); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($order['customer_notes'])): ?>
            <div style="margin-top: 15px; padding: 15px; background: #fff3cd; border-radius: 8px;">
                <strong>Customer Notes:</strong> <?php echo htmlspecialchars($order['customer_notes']); ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Current Items -->
        <div class="items-section">
            <h3>Order Items</h3>
            <?php if (mysqli_num_rows($items_result) > 0): ?>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $order_total = 0;
                    while($item = mysqli_fetch_assoc($items_result)): 
                        $item_total = $item['price'] * $item['quantity'];
                        $order_total += $item_total;
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                            <?php if (!empty($item['special_instructions'])): ?>
                            <br><small style="color: #666;"><?php echo htmlspecialchars($item['special_instructions']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>$<?php echo number_format($item['price'], 2); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td>$<?php echo number_format($item_total, 2); ?></td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="order_item_id" value="<?php echo $item['order_item_id']; ?>">
                                <button type="submit" name="remove_item" class="btn btn-danger btn-sm">
                                    <i class="fas fa-trash"></i> Remove
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div style="text-align: center; padding: 30px; color: #666;">
                <i class="fas fa-shopping-cart" style="font-size: 3em; color: #dee2e6;"></i>
                <p>No items in this order yet. Add items below.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Add Item Form -->
        <div class="add-item-form">
            <h3>Add New Item</h3>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="item_id">Menu Item</label>
                        <select id="item_id" name="item_id" required>
                            <option value="">Select an item...</option>
                            <?php while($menu_item = mysqli_fetch_assoc($menu_result)): ?>
                            <option value="<?php echo $menu_item['item_id']; ?>" data-price="<?php echo $menu_item['price']; ?>">
                                <?php echo htmlspecialchars($menu_item['category_name']); ?> - 
                                <?php echo htmlspecialchars($menu_item['name']); ?> 
                                ($<?php echo number_format($menu_item['price'], 2); ?>)
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="quantity">Quantity</label>
                        <input type="number" id="quantity" name="quantity" min="1" max="10" value="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="special_instructions">Special Instructions</label>
                        <input type="text" id="special_instructions" name="special_instructions" 
                               placeholder="e.g., no onions, extra sauce">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="add_item" class="btn btn-success">
                        <i class="fas fa-plus"></i> Add to Order
                    </button>
                    
                    <?php if (strtolower($order['status_name']) === 'ready'): ?>
                    <button type="submit" name="mark_served" class="btn">
                        <i class="fas fa-check"></i> Mark as Served
                    </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Order Total -->
        <div class="total-section">
            Order Total: $<?php echo number_format($order_total, 2); ?>
        </div>
    </div>

    <script>
        // Update order total in database
        document.addEventListener('DOMContentLoaded', function() {
            // Update order total when items change
            const orderTotal = <?php echo $order_total; ?>;
            if (orderTotal > 0) {
                // You could send an AJAX request here to update the order total in database
                console.log('Order total: $' + orderTotal.toFixed(2));
            }
        });
    </script>
</body>
</html>

<?php
mysqli_close($con);
?>
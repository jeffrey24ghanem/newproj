<?php
// ============================================
// TABLE ORDERS - WITH PROPER AUTHENTICATION
// ============================================

session_start();

// Database connection
$con = mysqli_connect('localhost', 'root', 'Dq1w2e3r4', 'qresto_db');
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

// Get table_id from URL
$table_id = isset($_GET['table_id']) ? intval($_GET['table_id']) : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';

// If table_id provided, get table details
if ($table_id > 0) {
    $table_query = "SELECT rt.*, b.name as branch_name 
                    FROM restaurant_table rt 
                    JOIN branch b ON rt.branch_id = b.branch_id 
                    WHERE rt.table_id = ?";
    $stmt = mysqli_prepare($con, $table_query);
    mysqli_stmt_bind_param($stmt, "i", $table_id);
    mysqli_stmt_execute($stmt);
    $table_result = mysqli_stmt_get_result($stmt);
    $table = mysqli_fetch_assoc($table_result);
}

// Handle new order creation
if ($action === 'new' && $table_id > 0 && $table) {
    // Create new order
    $order_query = "INSERT INTO `order` (branch_id, table_id, user_id, status_id, created_at) 
                    VALUES (?, ?, ?, 1, NOW())";
    $stmt = mysqli_prepare($con, $order_query);
    mysqli_stmt_bind_param($stmt, "iii", $table['branch_id'], $table_id, $user_id);
    mysqli_stmt_execute($stmt);
    $new_order_id = mysqli_insert_id($con);
    
    if ($new_order_id) {
        header("Location: order_edit.php?order_id=$new_order_id");
        exit();
    }
}

// Get orders for this table
if ($table_id > 0) {
    $orders_query = "SELECT o.*, os.name as status_name 
                     FROM `order` o 
                     JOIN order_status os ON o.status_id = os.status_id 
                     WHERE o.table_id = ? 
                     ORDER BY o.created_at DESC";
    $stmt = mysqli_prepare($con, $orders_query);
    mysqli_stmt_bind_param($stmt, "i", $table_id);
    mysqli_stmt_execute($stmt);
    $orders_result = mysqli_stmt_get_result($stmt);
} else {
    // Get all waiter's orders
    $orders_query = "SELECT o.*, os.name as status_name, rt.table_number 
                     FROM `order` o 
                     JOIN order_status os ON o.status_id = os.status_id 
                     JOIN restaurant_table rt ON o.table_id = rt.table_id 
                     WHERE o.user_id = ? 
                     ORDER BY o.created_at DESC";
    $stmt = mysqli_prepare($con, $orders_query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $orders_result = mysqli_stmt_get_result($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Table Orders - Qresto</title>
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
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .table-info {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .order-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .order-card:hover {
            transform: translateY(-5px);
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .order-id {
            font-size: 1.2em;
            font-weight: bold;
            color: #333;
        }
        
        .order-time {
            color: #666;
            font-size: 0.9em;
        }
        
        .order-details {
            margin: 15px 0;
        }
        
        .order-details p {
            margin: 5px 0;
            color: #555;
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
        .status-completed { background: #d1ecf1; color: #0c5460; }
        
        .order-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
        }
        
        .no-orders {
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .no-orders i {
            font-size: 4em;
            color: #dee2e6;
            margin-bottom: 15px;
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
            
            .orders-grid {
                grid-template-columns: 1fr;
            }
            
            .order-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                text-align: center;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div>
                <h1>
                    <i class="fas fa-clipboard-list"></i>
                    <?php if ($table_id > 0 && $table): ?>
                    Orders for Table <?php echo htmlspecialchars($table['table_number']); ?>
                    <?php else: ?>
                    My Orders
                    <?php endif; ?>
                </h1>
            </div>
            <div>
                <a href="/waiter/waiter/dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Dashboard
                </a>
                <?php if ($table_id > 0 && $table): ?>
                <a href="?table_id=<?php echo $table_id; ?>&action=new" class="btn btn-success">
                    <i class="fas fa-plus"></i> New Order
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Table Info (if specific table) -->
        <?php if ($table_id > 0 && $table): ?>
        <div class="table-info">
            <h3>Table Information</h3>
            <p><strong>Table:</strong> <?php echo htmlspecialchars($table['table_number']); ?></p>
            <p><strong>Branch:</strong> <?php echo htmlspecialchars($table['branch_name']); ?></p>
            <p><strong>Capacity:</strong> <?php echo $table['capacity']; ?> persons</p>
            <p><strong>Location:</strong> <?php echo htmlspecialchars($table['location_description'] ?? 'Main area'); ?></p>
        </div>
        <?php endif; ?>

        <!-- Orders List -->
        <?php if (mysqli_num_rows($orders_result) > 0): ?>
        <div class="orders-grid">
            <?php while($order = mysqli_fetch_assoc($orders_result)): 
                // Get item count for this order
                $items_query = "SELECT COUNT(*) as item_count, SUM(price * quantity) as items_total 
                                FROM order_item WHERE order_id = ?";
                $stmt = mysqli_prepare($con, $items_query);
                mysqli_stmt_bind_param($stmt, "i", $order['order_id']);
                mysqli_stmt_execute($stmt);
                $items_result = mysqli_stmt_get_result($stmt);
                $items = mysqli_fetch_assoc($items_result);
            ?>
            <div class="order-card">
                <div class="order-header">
                    <div class="order-id">Order #<?php echo $order['order_id']; ?></div>
                    <div class="order-time"><?php echo date('H:i', strtotime($order['created_at'])); ?></div>
                </div>
                
                <div class="order-details">
                    <?php if (!$table_id): ?>
                    <p><strong>Table:</strong> <?php echo htmlspecialchars($order['table_number'] ?? 'N/A'); ?></p>
                    <?php endif; ?>
                    <p><strong>Items:</strong> <?php echo $items['item_count'] ?? 0; ?></p>
                    <p><strong>Total:</strong> $<?php echo number_format($order['total_amount'] ?? ($items['items_total'] ?? 0), 2); ?></p>
                    <p><strong>Status:</strong> 
                        <span class="status-badge status-<?php echo strtolower($order['status_name']); ?>">
                            <?php echo ucfirst($order['status_name']); ?>
                        </span>
                    </p>
                </div>
                
                <div class="order-actions">
                    <a href="order_edit.php?order_id=<?php echo $order['order_id']; ?>" class="btn">
                        <i class="fas fa-edit"></i> View/Edit
                    </a>
                    
                    <?php if (strtolower($order['status_name']) === 'ready'): ?>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                        <button type="submit" name="mark_served" class="btn btn-success">
                            <i class="fas fa-check"></i> Mark Served
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="no-orders">
            <i class="fas fa-inbox"></i>
            <h3>No Orders Found</h3>
            <p>
                <?php if ($table_id > 0): ?>
                No orders for this table yet. Create the first order!
                <?php else: ?>
                You haven't taken any orders yet.
                <?php endif; ?>
            </p>
            <?php if ($table_id > 0 && $table): ?>
            <a href="?table_id=<?php echo $table_id; ?>&action=new" class="btn" style="margin-top: 15px;">
                <i class="fas fa-plus"></i> Create First Order
            </a>
            <?php else: ?>
            <a href="scan_table.php" class="btn" style="margin-top: 15px;">
                <i class="fas fa-qrcode"></i> Scan a Table
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>

<?php
mysqli_close($con);
?>
<?php
// ============================================
// WAITER DASHBOARD - COMPATIBLE WITH YOUR DB
// ============================================

// Start session
session_start();

// Database connection
$con = mysqli_connect('localhost', 'root', 'Dq1w2e3r4', 'qresto_db');
if (!$con) {
    die("<h2>Database Error</h2><p>Connect to phpMyAdmin and create 'qresto_db' database first.</p>");
}

// Check login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user with role
$query = "SELECT u.*, rt.name as role_name 
          FROM user u 
          JOIN role_type rt ON u.role_type_id = rt.role_type_id 
          WHERE u.user_id = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    session_destroy();
    header('Location: ../login.php');
    exit();
}

// Check if user is waiter (role_type_id = 3)
if ($user['role_name'] !== 'waiter') {
    // Offer to change role
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Fix Role - Qresto</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 40px; background: #f8f9fa; }
            .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            h2 { color: #333; margin-bottom: 20px; }
            .btn { display: inline-block; padding: 10px 20px; margin: 10px 5px; text-decoration: none; border-radius: 5px; font-weight: bold; }
            .btn-primary { background: #007bff; color: white; }
            .btn-success { background: #28a745; color: white; }
            .alert { padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class="container">
            <h2>🔧 Role Configuration Required</h2>
            
            <div class="alert">
                <p>You are currently logged in as: <strong><?php echo htmlspecialchars($user['role_name']); ?></strong></p>
                <p>To access the waiter dashboard, your account needs to be set as a waiter.</p>
            </div>
            
            <form method="POST">
                <button type="submit" name="make_waiter" class="btn btn-success">
                    <i class="fas fa-user-check"></i> Make Me a Waiter
                </button>
                <a href="/access/landing-page/login/logout.php" class="btn btn-primary">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </form>
            
            <?php
            // Handle role change
            if (isset($_POST['make_waiter'])) {
                // Update user role to waiter (role_type_id = 3)
                mysqli_query($con, "UPDATE user SET role_type_id = 3 WHERE user_id = $user_id");
                
                echo "<div style='background:#d4edda; padding:15px; border-radius:5px; margin-top:20px;'>
                        <p>✅ Your role has been changed to waiter! Redirecting...</p>
                      </div>";
                echo "<script>
                        setTimeout(function() {
                            window.location.href = 'dashboard.php';
                        }, 1500);
                      </script>";
            }
            ?>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// ============================================
// USER IS A WAITER - SHOW DASHBOARD
// ============================================

// Get waiter statistics
// Note: Your 'order' table doesn't have 'status' column, it has status_id
// We need to join with order_status table

// 1. Today's orders count
$today_orders_query = "SELECT COUNT(*) as count 
                       FROM `order` o 
                       WHERE o.user_id = $user_id 
                       AND DATE(o.created_at) = CURDATE()";
$today_orders_result = mysqli_query($con, $today_orders_query);
$today_orders = mysqli_fetch_assoc($today_orders_result)['count'] ?? 0;

// 2. Today's sales
$today_sales_query = "SELECT COALESCE(SUM(o.total_amount), 0) as total 
                      FROM `order` o 
                      WHERE o.user_id = $user_id 
                      AND DATE(o.created_at) = CURDATE()";
$today_sales_result = mysqli_query($con, $today_sales_query);
$today_sales = mysqli_fetch_assoc($today_sales_result)['total'] ?? 0;

// 3. Active orders (assuming status_id 1 = pending, 2 = preparing based on common setup)
// First, check what status IDs exist
$status_check = mysqli_query($con, "SELECT * FROM order_status");
$active_status_ids = [];
while ($status = mysqli_fetch_assoc($status_check)) {
    // Assuming pending/preparing statuses
    if (in_array(strtolower($status['name']), ['pending', 'preparing', 'processing'])) {
        $active_status_ids[] = $status['status_id'];
    }
}

// If no statuses found, use default IDs 1 and 2
if (empty($active_status_ids)) {
    $active_status_ids = [1, 2];
}

$active_status_string = implode(',', $active_status_ids);
$active_orders_query = "SELECT COUNT(*) as count 
                        FROM `order` o 
                        WHERE o.user_id = $user_id 
                        AND o.status_id IN ($active_status_string)";
$active_orders_result = mysqli_query($con, $active_orders_query);
$active_orders = mysqli_fetch_assoc($active_orders_result)['count'] ?? 0;

// Get recent orders with status name
$recent_orders_query = "SELECT 
    o.order_id, 
    o.created_at, 
    o.total_amount, 
    os.name as status_name,
    rt.table_number as table_code
FROM `order` o
LEFT JOIN order_status os ON o.status_id = os.status_id
LEFT JOIN restaurant_table rt ON o.table_id = rt.table_id
WHERE o.user_id = $user_id
ORDER BY o.created_at DESC
LIMIT 5";

$recent_orders = mysqli_query($con, $recent_orders_query);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waiter Dashboard - Qresto</title>
    <style>
        /* Simple Dashboard Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .dashboard-container {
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
        
        .user-info {
            text-align: right;
        }
        
        .user-info strong {
            display: block;
            font-size: 1.2em;
            color: #333;
        }
        
        .user-info small {
            color: #666;
        }
        
        .logout-btn {
            background: #ff6b6b;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 0.9em;
            margin-top: 5px;
            display: inline-block;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 2.5em;
            color: #667eea;
            margin-bottom: 15px;
        }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #333;
            margin: 10px 0;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .action-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }
        
        .action-icon {
            font-size: 3em;
            color: #667eea;
            margin-bottom: 15px;
        }
        
        .action-card h3 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .action-card p {
            color: #666;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        
        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .recent-orders {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .recent-orders h2 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
        }
        
        .orders-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .orders-table th {
            text-align: left;
            padding: 15px;
            background: #f8f9fa;
            color: #667eea;
            font-weight: 600;
        }
        
        .orders-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .orders-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-ready { background: #d4edda; color: #155724; }
        .status-completed { background: #d1ecf1; color: #0c5460; }
        
        .no-orders {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        .no-orders i {
            font-size: 4em;
            color: #dee2e6;
            margin-bottom: 15px;
        }
        
        .footer {
            text-align: center;
            padding: 20px;
            color: white;
            margin-top: 30px;
            font-size: 0.9em;
        }
        
        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }
            
            .header {
                flex-direction: column;
                text-align: center;
            }
            
            .user-info {
                text-align: center;
                margin-top: 15px;
            }
            
            .stats-grid,
            .actions-grid {
                grid-template-columns: 1fr;
            }
            
            .orders-table {
                font-size: 0.9em;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="header">
            <div>
                <h1 style="color: #667eea; margin-bottom: 5px;">
                    <i class="fas fa-concierge-bell"></i> Waiter Dashboard
                </h1>
                <p style="color: #666;">Manage your tables and orders efficiently</p>
            </div>
            
            <div class="user-info">
                <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                <small><?php echo htmlspecialchars($user['email']); ?></small><br>
                <a href="/access/landing-page/login/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="stat-number"><?php echo $today_orders; ?></div>
                <div class="stat-label">Today's Orders</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-number">$<?php echo number_format($today_sales, 2); ?></div>
                <div class="stat-label">Today's Sales</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?php echo $active_orders; ?></div>
                <div class="stat-label">Active Orders</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="actions-grid">
            <div class="action-card">
                <div class="action-icon">
                    <i class="fas fa-qrcode"></i>
                </div>
                <h3>Scan Table QR</h3>
                <p>Scan customer's table QR code to access their table and take orders</p>
                <a href="scan_table.php" class="btn">Scan QR Code</a>
            </div>
            
            <div class="action-card">
                <div class="action-icon">
                    <i class="fas fa-clipboard-check"></i>
                </div>
                <h3>View Active Orders</h3>
                <p>Check all active orders, update status, and manage order flow</p>
                <a href="table_orders.php" class="btn">View Orders</a>
            </div>
            
            <div class="action-card">
                <div class="action-icon">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <h3>Create New Order</h3>
                <p>Manually create a new order for a table without scanning QR</p>
                <a href="scan_table.php?action=new" class="btn">New Order</a>
            </div>
            
            <div class="action-card">
                <div class="action-icon">
                    <i class="fas fa-utensils"></i>
                </div>
                <h3>Kitchen Display</h3>
                <p>View kitchen tickets and order preparation status</p>
                <a href="../waiter/kitchen/tickets.php" class="btn btn-secondary">View Kitchen</a>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="recent-orders">
            <h2><i class="fas fa-history"></i> Recent Orders</h2>
            
            <?php if (mysqli_num_rows($recent_orders) > 0): ?>
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Table</th>
                        <th>Time</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($order = mysqli_fetch_assoc($recent_orders)): ?>
                    <tr>
                        <td>#<?php echo $order['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($order['table_code'] ?? 'N/A'); ?></td>
                        <td><?php echo date('H:i', strtotime($order['created_at'])); ?></td>
                        <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                        <td>
                            <?php 
                            // Determine CSS class based on status name
                            $status_class = 'status-' . strtolower(str_replace(' ', '-', $order['status_name']));
                            ?>
                            <span class="status-badge <?php echo $status_class; ?>">
                                <?php echo ucfirst($order['status_name']); ?>
                            </span>
                        </td>
                        <td>
                            <a href="order_edit.php?order_id=<?php echo $order['order_id']; ?>" class="btn" style="padding: 8px 15px; font-size: 0.9em;">
                                <i class="fas fa-eye"></i> View
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-orders">
                <i class="fas fa-inbox"></i>
                <h3>No Orders Yet</h3>
                <p>Start by scanning a table QR code to take your first order!</p>
                <a href="scan_table.php" class="btn" style="margin-top: 15px;">
                    <i class="fas fa-qrcode"></i> Scan First Table
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>Qresto Waiter System &copy; <?php echo date('Y'); ?> | Restaurant Management Platform</p>
            <p style="margin-top: 5px; font-size: 0.8em; opacity: 0.8;">
                <i class="fas fa-info-circle"></i> Need help? Contact your restaurant manager
            </p>
        </div>
    </div>

    <script>
        // Simple animation for stat cards
        document.addEventListener('DOMContentLoaded', function() {
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.animationDelay = (index * 0.1) + 's';
                card.classList.add('animate__animated', 'animate__fadeInUp');
            });
            
            // Auto-refresh every 30 seconds
            setTimeout(function() {
                window.location.reload();
            }, 30000);
        });
    </script>
</body>
</html>

<?php
mysqli_close($con);
?>
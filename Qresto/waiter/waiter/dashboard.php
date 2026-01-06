<?php
/**
 * /waiter/dashboard.php - Waiter Dashboard (Dev3)
 * 
 * Entry point for waiter system
 * Shows statistics and recent orders
 */

include_once "../system/auth.php";
//require_waiter();
include_once "../system/waiter.php";
include_once "../system/utils.php";
$_SESSION['staff_id']=9;
// Get branch_id from session (set during login)
$branch_id = $_SESSION['branch_id'] ?? 1;
$staff_id = $_SESSION['staff_id'] ?? null;
$display_name = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'Waiter';

// Get statistics
$stats = get_order_stats($branch_id, $staff_id);

// Get recent orders
$recent_orders = get_recent_orders($branch_id, 10);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Qresto Waiter</title>
    <link rel="stylesheet" href="../assets/css/waiter.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/nav.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Dashboard</h1>
            <p>Welcome back, <?php echo clean($display_name); ?>!</p>
        </div>
        
        <?php flash_message(); ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-value"><?php echo $stats['total_today']; ?></div>
                <div class="stat-label">Orders Today</div>
            </div>
            
            <div class="stat-card stat-active">
                <div class="stat-icon">🔥</div>
                <div class="stat-value"><?php echo $stats['active']; ?></div>
                <div class="stat-label">Active Orders</div>
            </div>
            
            <div class="stat-card stat-mine">
                <div class="stat-icon">👤</div>
                <div class="stat-value"><?php echo $stats['my_orders']; ?></div>
                <div class="stat-label">My Orders Today</div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Quick Actions</h3>
            </div>
            <div class="card-body">
                <div class="quick-actions">
                    <a href="scan_table.php" class="btn btn-primary btn-lg">
                        📱 Scan Table QR
                    </a>
                    <a href="table_orders.php" class="btn btn-success btn-lg">
                        📋 View All Tables
                    </a>
                    <a href="../kitchen/tickets.php" class="btn btn-warning btn-lg">
                        🍳 Kitchen Display
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Recent Orders -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Recent Orders</h3>
            </div>
            <div class="card-body">
                <?php if ($recent_orders->num_rows === 0): ?>
                    <p class="text-muted">No orders found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Table</th>
                                    <th>Customer</th>
                                    <th>Waiter</th>
                                    <th>Status</th>
                                    <th>Total</th>
                                    <th>Time</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($order = $recent_orders->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong>#<?php echo $order['order_id']; ?></strong></td>
                                        <td><?php echo clean($order['table_code'] ?? 'N/A'); ?></td>
                                        <td><?php echo clean($order['customer_name'] ?: 'Walk-in'); ?></td>
                                        <td><?php echo clean($order['waiter_name'] ?: 'N/A'); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $order['order_status']; ?>">
                                                <?php echo ucfirst($order['order_status']); ?>
                                            </span>
                                        </td>
                                        <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td><?php echo date('H:i', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <a href="order_details.php?id=<?php echo $order['order_id']; ?>" 
                                               class="btn btn-sm btn-primary">View</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/waiter.js"></script>
</body>
</html>

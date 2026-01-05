<?php
/**
 * /waiter/table_orders.php - Table Order Management (Dev3)
 * 
 * View and manage orders for a specific table
 * Place new orders on behalf of customers
 * 
 * Uses Dev4 functions: get_table(), get_all_menu_items()
 */

include_once "../system/auth.php";
require_waiter();
include_once "../system/waiter.php";
include_once "../system/utils.php";

$branch_id = $_SESSION['branch_id'] ?? 1;
$staff_id = $_SESSION['staff_id'];

$table_id = isset($_GET['table_id']) ? (int)$_GET['table_id'] : null;
$show_all = !$table_id;

// Get table info if specific table selected - uses Dev4's get_table()
$table = null;
if ($table_id) {
    $table = get_table($table_id);
    if (!$table) {
        set_flash('Table not found');
        redirect('scan_table.php');
    }
}

// Get orders
if ($table_id) {
    $orders_result = get_orders_by_table($table_id);
} else {
    $orders_result = get_active_orders($branch_id);
}

// Convert to array for easier handling
$orders = [];
while ($row = $orders_result->fetch_assoc()) {
    $orders[] = $row;
}

// Get order items
$order_items = [];
if (!empty($orders)) {
    $order_ids = array_column($orders, 'order_id');
    $order_items = get_items_for_orders($order_ids);
}

// Get menu items for new order form
$menu_items_result = get_all_menu_items($branch_id);
$menu_items = [];
while ($item = $menu_items_result->fetch_assoc()) {
    $menu_items[] = $item;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $table ? clean($table['table_code']) . ' Orders' : 'All Active Orders'; ?> - Qresto</title>
    <link rel="stylesheet" href="../assets/css/waiter.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/nav.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <div class="page-header-content">
                <div>
                    <h1><?php echo $table ? clean($table['table_code']) . ' Orders' : 'All Active Orders'; ?></h1>
                    <?php if ($table): ?>
                        <p>Capacity: <?php echo $table['capacity']; ?> seats</p>
                    <?php endif; ?>
                </div>
                <div class="page-actions">
                    <?php if ($table_id): ?>
                        <a href="table_orders.php" class="btn btn-secondary">View All Tables</a>
                        <button onclick="showNewOrderForm()" class="btn btn-success">+ New Order</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <?php flash_message(); ?>
        
        <?php if ($table_id): ?>
            <!-- New Order Form (Hidden by default) -->
            <div id="newOrderForm" class="card" style="display: none;">
                <div class="card-header">
                    <h3 class="card-title">New Order for <?php echo clean($table['table_code']); ?></h3>
                    <button onclick="hideNewOrderForm()" class="btn btn-sm btn-secondary">✕ Close</button>
                </div>
                <div class="card-body">
                    <form method="POST" action="process_order.php" id="orderForm">
                        <input type="hidden" name="table_id" value="<?php echo $table_id; ?>">
                        
                        <div class="form-group">
                            <label class="form-label">Customer Name (Optional)</label>
                            <input type="text" name="customer_name" class="form-control" 
                                   placeholder="Enter customer name">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Select Items</label>
                            <?php if (empty($menu_items)): ?>
                                <p class="text-muted">No menu items available. Please contact the administrator.</p>
                            <?php else: ?>
                                <div class="menu-items-grid">
                                    <?php foreach ($menu_items as $item): ?>
                                        <div class="menu-item-card">
                                            <label class="menu-item-label">
                                                <input type="checkbox" name="items[]" value="<?php echo $item['item_id']; ?>">
                                                <div class="menu-item-info">
                                                    <span class="menu-item-name"><?php echo clean($item['name']); ?></span>
                                                    <span class="menu-item-category"><?php echo clean($item['category_name']); ?></span>
                                                    <span class="menu-item-price">$<?php echo number_format($item['price'], 2); ?></span>
                                                </div>
                                            </label>
                                            <div class="menu-item-options">
                                                <div class="qty-group">
                                                    <label>Qty:</label>
                                                    <input type="number" name="quantities[<?php echo $item['item_id']; ?>]" 
                                                           value="1" min="1" max="20" class="qty-input">
                                                </div>
                                                <div class="instructions-group">
                                                    <input type="text" name="instructions[<?php echo $item['item_id']; ?>]" 
                                                           placeholder="Special instructions" class="form-control form-control-sm">
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-success btn-lg">Place Order</button>
                            <button type="button" onclick="hideNewOrderForm()" class="btn btn-secondary">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Orders List -->
        <?php if (empty($orders)): ?>
            <div class="card">
                <div class="card-body text-center">
                    <div class="empty-state">
                        <span class="empty-icon">📋</span>
                        <p>No <?php echo $show_all ? 'active' : ''; ?> orders found<?php echo $table ? ' for ' . clean($table['table_code']) : ''; ?>.</p>
                        <?php if ($table_id): ?>
                            <button onclick="showNewOrderForm()" class="btn btn-success">Place First Order</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="card order-card">
                    <div class="card-header order-header">
                        <div class="order-info">
                            <h3 class="order-number">Order #<?php echo $order['order_id']; ?></h3>
                            <span class="order-table"><?php echo clean($order['table_code'] ?? 'N/A'); ?></span>
                            <span class="order-customer">
                                <?php echo clean($order['customer_name'] ?: 'Walk-in Customer'); ?>
                            </span>
                            <span class="order-waiter">
                                Waiter: <?php echo clean($order['waiter_name'] ?: 'N/A'); ?>
                            </span>
                            <span class="order-time">
                                <?php echo date('M j, H:i', strtotime($order['created_at'])); ?>
                            </span>
                        </div>
                        <div class="order-status-info">
                            <span class="badge badge-<?php echo $order['order_status']; ?> badge-lg">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                            <div class="order-total">
                                $<?php echo number_format($order['total_amount'], 2); ?>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (isset($order_items[$order['order_id']])): ?>
                        <div class="card-body">
                            <table class="table table-items">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Qty</th>
                                        <th>Price</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Notes</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($order_items[$order['order_id']] as $item): ?>
                                        <tr>
                                            <td><?php echo clean($item['menu_item_name']); ?></td>
                                            <td><?php echo $item['quantity']; ?></td>
                                            <td>$<?php echo number_format($item['price'], 2); ?></td>
                                            <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo $item['item_status'] ?? 'pending'; ?>">
                                                    <?php echo ucfirst($item['item_status'] ?? 'pending'); ?>
                                                </span>
                                            </td>
                                            <td class="text-muted">
                                                <?php echo clean($item['special_instructions'] ?? '-'); ?>
                                            </td>
                                            <td>
                                                <?php if (!in_array($item['item_status'] ?? 'pending', ['cancelled', 'served'])): ?>
                                                    <button class="btn btn-sm btn-success" 
                                                            onclick="updateItemStatus(<?php echo $item['order_item_id']; ?>, 'served')">
                                                        Served
                                                    </button>
                                                    <button class="btn btn-sm btn-danger" 
                                                            onclick="cancelItem(<?php echo $item['order_item_id']; ?>)">
                                                        Cancel
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-footer order-actions">
                        <div>
                            <?php if (!in_array($order['order_status'], ['served', 'cancelled'])): ?>
                                <a href="order_details.php?id=<?php echo $order['order_id']; ?>" 
                                   class="btn btn-primary">View Details</a>
                            <?php endif; ?>
                        </div>
                        <div>
                            <?php if ($order['order_status'] === 'ready'): ?>
                                <button class="btn btn-success" 
                                        onclick="markOrderServed(<?php echo $order['order_id']; ?>)">
                                    ✓ Mark as Served
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <script src="../assets/js/waiter.js"></script>
    <script>
        function showNewOrderForm() {
            document.getElementById('newOrderForm').style.display = 'block';
            document.getElementById('newOrderForm').scrollIntoView({ behavior: 'smooth' });
        }
        
        function hideNewOrderForm() {
            document.getElementById('newOrderForm').style.display = 'none';
        }
    </script>
</body>
</html>
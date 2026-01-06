<?php
/**
 * /waiter/order_details.php - Order Details (Dev3)
 * 
 * View and edit order details
 * Add items, update status, modify customer info
 * 
 * Uses Dev4 functions: get_menu_item()
 */

include_once "../system/auth.php";
require_waiter();
include_once "../system/waiter.php";
include_once "../system/utils.php";

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    set_flash('Invalid order');
    redirect('dashboard.php');
}

$branch_id = $_SESSION['branch_id'] ?? 1;

// Get order details
$order = get_order($order_id);

if (!$order) {
    set_flash('Order not found');
    redirect('dashboard.php');
}

// Get order items
$order_items_result = get_order_items($order_id);
$order_items = [];
while ($item = $order_items_result->fetch_assoc()) {
    $order_items[] = $item;
}

// Get menu items for adding new items
$menu_items_result = get_all_menu_items($branch_id);
$menu_items = [];
while ($item = $menu_items_result->fetch_assoc()) {
    $menu_items[] = $item;
}

// Handle form submissions
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'update_status':
            $new_status = clean($_POST['order_status'] ?? '');
            if (update_order_status($order_id, $new_status)) {
                // Update kitchen ticket if needed
                if ($new_status === 'ready') {
                    global $con;
                    $stmt = $con->prepare("UPDATE KITCHEN_TICKET SET ticket_status = 'ready', completed_at = NOW() WHERE order_id = ?");
                    $stmt->bind_param("i", $order_id);
                    $stmt->execute();
                }
                $success = 'Order status updated successfully';
            } else {
                $error = 'Failed to update order status';
            }
            break;

        case 'update_customer':
            $customer_name = clean($_POST['customer_name'] ?? '');
            if (update_order_customer($order_id, $customer_name ?: null)) {
                $success = 'Customer information updated';
            } else {
                $error = 'Failed to update customer information';
            }
            break;
            
        case 'add_item':
            $item_id = (int)($_POST['item_id'] ?? 0);
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));
            $special_instructions = clean($_POST['instructions'] ?? '');
            
            // Uses Dev4's get_menu_item()
            $menu_item = get_menu_item($item_id);
            if ($menu_item) {
                $unit_price = (float)$menu_item['price'];
                if (add_order_item($order_id, $item_id, $quantity, $unit_price, $special_instructions ?: null)) {
                    update_order_total($order_id);
                    $success = 'Item added successfully';
                } else {
                    $error = 'Failed to add item';
                }
            } else {
                $error = 'Invalid menu item';
            }
            break;
    }
    
    // Refresh order data
    $order = get_order($order_id);
    $order_items_result = get_order_items($order_id);
    $order_items = [];
    while ($item = $order_items_result->fetch_assoc()) {
        $order_items[] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo $order['order_id']; ?> Details - Qresto</title>
    <link rel="stylesheet" href="../assets/css/waiter.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/nav.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <div class="page-header-content">
                <div>
                    <h1>Order #<?php echo $order['order_id']; ?></h1>
                    <p><?php echo clean($order['table_code'] ?? 'N/A'); ?></p>
                </div>
                <div class="page-actions">
                    <a href="table_orders.php?table_id=<?php echo $order['table_id']; ?>" class="btn btn-secondary">
                        ← Back to <?php echo clean($order['table_code'] ?? 'Table'); ?>
                    </a>
                </div>
            </div>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Order Information -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Order Information</h3>
            </div>
            <div class="card-body">
                <div class="order-info-grid">
                    <div class="info-item">
                        <label>Table:</label>
                        <span><?php echo clean($order['table_code'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Waiter:</label>
                        <span><?php echo clean($order['waiter_name'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Created:</label>
                        <span><?php echo date('M j, Y H:i', strtotime($order['created_at'])); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Total:</label>
                        <span class="order-total-value">$<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                </div>
                
                <div class="edit-forms">
                    <!-- Update Customer -->
                    <form method="POST" class="inline-form">
                        <input type="hidden" name="action" value="update_customer">
                        <div class="form-group">
                            <label class="form-label">Customer Name</label>
                            <div class="input-group">
                                <input type="text" name="customer_name" class="form-control" 
                                       value="<?php echo clean($order['customer_name'] ?? ''); ?>" 
                                       placeholder="Enter customer name">
                                <button type="submit" class="btn btn-primary">Update</button>
                            </div>
                        </div>
                    </form>
                    
                    <!-- Update Status -->
                    <form method="POST" class="inline-form">
                        <input type="hidden" name="action" value="update_status">
                        <div class="form-group">
                            <label class="form-label">Order Status</label>
                            <div class="input-group">
                                <select name="order_status" class="form-control">
                                    <option value="pending" <?php echo $order['order_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="confirmed" <?php echo $order['order_status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="preparing" <?php echo $order['order_status'] === 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                                    <option value="ready" <?php echo $order['order_status'] === 'ready' ? 'selected' : ''; ?>>Ready</option>
                                    <option value="served" <?php echo $order['order_status'] === 'served' ? 'selected' : ''; ?>>Served</option>
                                    <option value="cancelled" <?php echo $order['order_status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                                <button type="submit" class="btn btn-warning">Update</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Order Items -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Order Items</h3>
            </div>
            <div class="card-body">
                <?php if (empty($order_items)): ?>
                    <p class="text-muted">No items in this order.</p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Unit Price</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Notes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order_items as $item): ?>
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
                                    <td class="text-muted"><?php echo clean($item['special_instructions'] ?? '-'); ?></td>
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
                <?php endif; ?>
            </div>
        </div>

        <!-- Add New Item -->
        <?php if (!in_array($order['order_status'], ['served', 'cancelled'])): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Add New Item</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="add_item">
                        
                        <div class="add-item-form">
                            <div class="form-group">
                                <label class="form-label">Menu Item</label>
                                <select name="item_id" class="form-control" required>
                                    <option value="">Select an item...</option>
                                    <?php foreach ($menu_items as $item): ?>
                                        <option value="<?php echo $item['item_id']; ?>">
                                            <?php echo clean($item['name']); ?> 
                                            (<?php echo clean($item['category_name']); ?>) - 
                                            $<?php echo number_format($item['price'], 2); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Quantity</label>
                                <input type="number" name="quantity" class="form-control" value="1" min="1" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Special Instructions</label>
                                <input type="text" name="instructions" class="form-control" placeholder="Optional">
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-success">Add Item</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="../assets/js/waiter.js"></script>
</body>
</html>

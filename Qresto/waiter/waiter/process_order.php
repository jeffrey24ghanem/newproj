<?php
/**
 * /waiter/process_order.php - Process New Order (Dev3)
 * 
 * Handles order creation from waiter
 * Creates ORDER, ORDER_ITEM, and KITCHEN_TICKET
 * 
 * Uses Dev4 functions: get_table(), get_menu_item()
 */

include_once "../system/auth.php";
require_waiter();
include_once "../system/waiter.php";
include_once "../system/utils.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}

$table_id = (int)($_POST['table_id'] ?? 0);
$customer_name = clean($_POST['customer_name'] ?? '');
$selected_items = $_POST['items'] ?? [];
$quantities = $_POST['quantities'] ?? [];
$instructions = $_POST['instructions'] ?? [];

$staff_id = $_SESSION['staff_id'];
$branch_id = $_SESSION['branch_id'] ?? 1;

// Validate table - uses Dev4's get_table()
$table = get_table($table_id);
if (!$table) {
    set_flash('Invalid table selected');
    redirect('scan_table.php');
}

// Validate items
if (empty($selected_items)) {
    set_flash('Please select at least one item');
    redirect("table_orders.php?table_id=$table_id");
}

// Calculate total and prepare items
$total_amount = 0;
$items_to_add = [];

foreach ($selected_items as $item_id) {
    $item_id = (int)$item_id;
    // Uses Dev4's get_menu_item()
    $menu_item = get_menu_item($item_id);
    
    if (!$menu_item) continue;
    
    $quantity = max(1, (int)($quantities[$item_id] ?? 1));
    $unit_price = (float)$menu_item['price'];
    $item_total = $unit_price * $quantity;
    $special_instructions = clean($instructions[$item_id] ?? '');
    
    $items_to_add[] = [
        'item_id' => $item_id,
        'quantity' => $quantity,
        'unit_price' => $unit_price,
        'total_price' => $item_total,
        'special_instructions' => $special_instructions ?: null
    ];
    
    $total_amount += $item_total;
}

if (empty($items_to_add)) {
    set_flash('No valid items selected');
    redirect("table_orders.php?table_id=$table_id");
}

// Create order
$order_id = create_order($branch_id, $table_id, $staff_id, $customer_name ?: null, $total_amount);

if (!$order_id) {
    set_flash('Failed to create order. Please try again.');
    redirect("table_orders.php?table_id=$table_id");
}

// Add order items
foreach ($items_to_add as $item) {
    add_order_item(
        $order_id,
        $item['item_id'],
        $item['quantity'],
        $item['unit_price'],
        $item['special_instructions']
    );
}

// Create kitchen ticket
create_kitchen_ticket($order_id, $table_id, 'normal');

set_flash('Order #' . $order_id . ' placed successfully!');
redirect("table_orders.php?table_id=$table_id");
?>
<?php
// Add item to cart (stored in session)
include_once '../system/auth.php';
require_customer();

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$data = json_decode(file_get_contents('php://input'), true);

$item_id = $data['item_id'];
$item_name = $data['item_name'];
$price = $data['price'];
$quantity = $data['quantity'];

// Check if item already in cart
$found = false;
foreach ($_SESSION['cart'] as &$item) {
    if ($item['item_id'] == $item_id) {
        $item['quantity'] += $quantity;
        $found = true;
        break;
    }
}

// If not found, add new item
if (!$found) {
    $_SESSION['cart'][] = [
        'item_id' => $item_id,
        'name' => $item_name,
        'price' => $price,
        'quantity' => $quantity
    ];
}

header('Content-Type: application/json');
echo json_encode(['success' => true]);
?>
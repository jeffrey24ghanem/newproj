<?php
// Get current cart
include_once '../system/auth.php';
require_customer();

$cart = $_SESSION['cart'] ?? [];

header('Content-Type: application/json');
echo json_encode([
    'items' => $cart,
    'count' => count($cart)
]);
?>
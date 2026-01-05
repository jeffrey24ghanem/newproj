<?php
session_start();
include_once '../system/db.php';

$branch_id = $_SESSION['branch_id'] ?? 1;
$category_id = $_GET['category_id'] ?? 'all';

if ($category_id === 'all') {
    // Get all items for this branch
    $query = "SELECT mi.item_id, mi.name, mi.description, mi.price
              FROM menu_item mi
              JOIN menu_category mc ON mi.category_id = mc.category_id
              WHERE mc.branch_id = ?
              ORDER BY mi.name";
    $stmt = $con->prepare($query);
    $stmt->bind_param("i", $branch_id);
} else {
    // Get items for specific category
    $query = "SELECT mi.item_id, mi.name, mi.description, mi.price
              FROM menu_item mi
              WHERE mi.category_id = ?
              ORDER BY mi.name";
    $stmt = $con->prepare($query);
    $stmt->bind_param("i", $category_id);
}

$stmt->execute();
$result = $stmt->get_result();

$items = [];
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

header('Content-Type: application/json');
echo json_encode($items);
?>
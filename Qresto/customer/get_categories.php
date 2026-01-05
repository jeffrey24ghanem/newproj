<?php
session_start();
include_once '../system/db.php';

$branch_id = $_SESSION['branch_id'] ?? 1; // Default to branch 1 for testing

$query = "SELECT category_id, name FROM menu_category WHERE branch_id = ? ORDER BY name";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$result = $stmt->get_result();

$categories = [];
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

header('Content-Type: application/json');
echo json_encode($categories);
?>
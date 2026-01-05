<?php
require_once '../config/database.php';
checkLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$order_id = (int)($input['order_id'] ?? 0);
$status = $input['status'] ?? '';

$valid_statuses = ['pending', 'confirmed', 'preparing', 'ready', 'served', 'cancelled'];

if (!$order_id || !in_array($status, $valid_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Update order status
    $query = "UPDATE ORDER_HEADER SET order_status = ?, updated_at = CURRENT_TIMESTAMP WHERE order_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$status, $order_id]);
    
    // Update kitchen ticket status based on order status
    if ($status === 'preparing') {
        $query = "UPDATE KITCHEN_TICKET SET ticket_status = 'preparing', started_at = CURRENT_TIMESTAMP WHERE order_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$order_id]);
    } elseif ($status === 'ready') {
        $query = "UPDATE KITCHEN_TICKET SET ticket_status = 'ready', completed_at = CURRENT_TIMESTAMP WHERE order_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$order_id]);
    } elseif ($status === 'served') {
        $query = "UPDATE KITCHEN_TICKET SET ticket_status = 'served' WHERE order_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$order_id]);
        
        // Mark all items as served
        $query = "UPDATE ORDER_ITEM SET item_status = 'served' WHERE order_id = ? AND item_status != 'cancelled'";
        $stmt = $db->prepare($query);
        $stmt->execute([$order_id]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Order status updated successfully']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
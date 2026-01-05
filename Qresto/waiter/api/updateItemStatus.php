<?php
require_once '../config/database.php';
checkLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$item_id = (int)($input['item_id'] ?? 0);
$status = $input['status'] ?? '';

$valid_statuses = ['pending', 'preparing', 'ready', 'served', 'cancelled'];

if (!$item_id || !in_array($status, $valid_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Update item status
    $query = "UPDATE ORDER_ITEM SET item_status = ? WHERE item_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$status, $item_id]);
    
    // Get order_id for this item
    $query = "SELECT order_id FROM ORDER_ITEM WHERE item_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$item_id]);
    $order_id = $stmt->fetch(PDO::FETCH_ASSOC)['order_id'];
    
    // Update order total if item was cancelled
    if ($status === 'cancelled') {
        $query = "UPDATE ORDER_HEADER SET total_amount = (
                    SELECT COALESCE(SUM(total_price), 0) FROM ORDER_ITEM 
                    WHERE order_id = ? AND item_status != 'cancelled'
                  ) WHERE order_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$order_id, $order_id]);
    }
    
    // Check if all items are served to update order status
    if ($status === 'served') {
        $query = "SELECT COUNT(*) as total, 
                         SUM(CASE WHEN item_status = 'served' THEN 1 ELSE 0 END) as served
                  FROM ORDER_ITEM 
                  WHERE order_id = ? AND item_status != 'cancelled'";
        $stmt = $db->prepare($query);
        $stmt->execute([$order_id]);
        $counts = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($counts['total'] == $counts['served']) {
            $query = "UPDATE ORDER_HEADER SET order_status = 'served' WHERE order_id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$order_id]);
            
            $query = "UPDATE KITCHEN_TICKET SET ticket_status = 'served' WHERE order_id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$order_id]);
        }
    }
    
    echo json_encode(['success' => true, 'message' => 'Item status updated successfully']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
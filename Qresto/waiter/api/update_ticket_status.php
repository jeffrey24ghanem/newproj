<?php
/**
 * /api/update_ticket_status.php - Update Kitchen Ticket Status API (Dev3)
 */

include_once "../system/session.php";
include_once "../system/db.php";
include_once "../system/waiter.php";

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$ticket_id = (int)($input['ticket_id'] ?? 0);
$status = $input['status'] ?? '';

if (!$ticket_id || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

// Get ticket to find order_id
$ticket = get_ticket($ticket_id);
if (!$ticket) {
    echo json_encode(['success' => false, 'message' => 'Ticket not found']);
    exit();
}

$order_id = $ticket['order_id'];

if (update_ticket_status($ticket_id, $status)) {
    // Update corresponding order status
    $order_status_map = [
        'new' => 'confirmed',
        'preparing' => 'preparing',
        'ready' => 'ready',
        'served' => 'served'
    ];
    
    if (isset($order_status_map[$status])) {
        update_order_status($order_id, $order_status_map[$status]);
        
        // If marking as ready, update all items to ready status
        if ($status === 'ready') {
            global $con;
            $stmt = $con->prepare("UPDATE ORDER_ITEM SET item_status = 'ready' WHERE order_id = ? AND item_status NOT IN ('cancelled', 'served')");
            $stmt->bind_param("i", $order_id);
            $stmt->execute();
        }
    }
    
    echo json_encode(['success' => true, 'message' => 'Ticket status updated']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update ticket status']);
}
?>
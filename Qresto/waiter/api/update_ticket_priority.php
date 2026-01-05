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

<?php
/**
 * /api/update_ticket_priority.php - Update Kitchen Ticket Priority API (Dev3)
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
$priority = $input['priority'] ?? '';

if (!$ticket_id || empty($priority)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

if (update_ticket_priority($ticket_id, $priority)) {
    echo json_encode(['success' => true, 'message' => 'Ticket priority updated']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update ticket priority']);
}
?>
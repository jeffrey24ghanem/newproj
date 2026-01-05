<?php
session_start();
include_once("db.php");

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])){
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['booking_id'])) {
    echo json_encode(['success' => false, 'message' => 'No booking ID']);
    exit();
}

$booking_id = intval($data['booking_id']);
$user_id = $_SESSION['user_id'];

// Delete booking only if it belongs to the logged-in user
$stmt = $conn->prepare("DELETE FROM bookings WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $booking_id, $user_id);
$success = $stmt->execute();

if($success) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>

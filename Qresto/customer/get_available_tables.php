<?php
session_start();

require_once '../system/db.php';

header('Content-Type: application/json');

$branchId = intval($_GET['branch_id'] ?? 0);
$reservationTime = $_GET['reservation_time'] ?? '';

if ($branchId === 0 || $reservationTime === '') {
    echo json_encode(['success' => false, 'message' => 'Missing branch or datetime']);
    exit;
}

// Determine reservation datetime column name
$resColumn = 'reservation_time';
$colCheck = $con->query("SHOW COLUMNS FROM reservation LIKE 'reservation_time'");
if (!$colCheck || $colCheck->num_rows === 0) {
    $altCheck = $con->query("SHOW COLUMNS FROM reservation LIKE 'reservation_datetime'");
    if ($altCheck && $altCheck->num_rows > 0) {
        $resColumn = 'reservation_datetime';
    }
}

// Fetch tables for branch (restaurant_table.venue_id stores branch_id in this schema)
$tables = [];

$stmt = $con->prepare("SELECT table_id, table_number, capacity, location_description, is_active FROM restaurant_table WHERE venue_id = ?");
$stmt->bind_param('i', $branchId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $tables[] = $row;
}
$stmt->close();

// Check availability per table (simple ±90 minutes conflict)
$availability = [];
$checkSql = "
    SELECT COUNT(*) AS conflicts
    FROM reservation
    WHERE table_id = ?
      AND ABS(TIMESTAMPDIFF(MINUTE, {$resColumn}, ?)) < 90
      AND status != 'cancelled'
";
$checkStmt = $con->prepare($checkSql);

foreach ($tables as $t) {
    $checkStmt->bind_param('is', $t['table_id'], $reservationTime);
    $checkStmt->execute();
    $conf = $checkStmt->get_result()->fetch_assoc();
    $isAvailable = ($conf && intval($conf['conflicts']) > 0) ? false : true;
    $availability[] = [
        'table_id' => $t['table_id'],
        'label' => $t['table_number'],
        'capacity' => $t['capacity'],
        'area' => $t['location_description'],
        'is_available' => $isAvailable,
        'is_active' => (bool)$t['is_active'],
    ];
}
$checkStmt->close();

echo json_encode(['success' => true, 'tables' => $availability]);
?>

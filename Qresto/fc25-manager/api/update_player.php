<?php
require_once '../includes/functions.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$playerId = isset($_POST['player_id']) ? (int)$_POST['player_id'] : 0;

if (!$playerId) {
    echo json_encode(['success' => false, 'message' => 'Invalid player ID']);
    exit;
}

$activeSave = getActiveSave();
if (!$activeSave) {
    echo json_encode(['success' => false, 'message' => 'No active save']);
    exit;
}

use FC25Manager\Player\PlayerRepository;

$playerRepo = new PlayerRepository();
$player = $playerRepo->findById($playerId);

if (!$player || $player['save_id'] != $activeSave['save_id']) {
    echo json_encode(['success' => false, 'message' => 'Player not found']);
    exit;
}

// Get update data
$nationality = isset($_POST['nationality']) ? sanitize($_POST['nationality']) : null;
$value = isset($_POST['value']) ? (float)$_POST['value'] : null;
$wage = isset($_POST['wage']) ? (float)$_POST['wage'] : null;
$jerseyNumber = isset($_POST['jersey_number']) ? (int)$_POST['jersey_number'] : null;

// Build update query
$db = getDB();
$updates = [];
$params = [];

if ($nationality !== null) {
    $updates[] = "nationality = ?";
    $params[] = $nationality;
}

if ($value !== null) {
    $updates[] = "value = ?";
    $params[] = $value;
}

if ($wage !== null) {
    $updates[] = "wage = ?";
    $params[] = $wage;
}

if ($jerseyNumber !== null) {
    $updates[] = "jersey_number = ?";
    $params[] = $jerseyNumber;
}

if (empty($updates)) {
    echo json_encode(['success' => false, 'message' => 'No fields to update']);
    exit;
}

$params[] = $playerId;

$sql = "UPDATE players SET " . implode(', ', $updates) . " WHERE player_id = ?";
$stmt = $db->prepare($sql);

try {
    $stmt->execute($params);
    echo json_encode(['success' => true, 'message' => 'Player updated successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

<?php
require_once '../includes/functions.php';
requireLogin();

header('Content-Type: application/json');

$playerId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$playerId) {
    echo json_encode(['error' => 'Invalid player ID']);
    exit;
}

$activeSave = getActiveSave();
if (!$activeSave) {
    echo json_encode(['error' => 'No active save']);
    exit;
}

use FC25Manager\Player\PlayerRepository;

$playerRepo = new PlayerRepository();
$player = $playerRepo->findById($playerId);

if (!$player || $player['save_id'] != $activeSave['save_id']) {
    echo json_encode(['error' => 'Player not found']);
    exit;
}

echo json_encode($player);

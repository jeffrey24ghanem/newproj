<?php
// api/delete_trophy.php
require_once '../includes/functions.php';
requireLogin();

header('Content-Type: application/json');

$activeSave = getActiveSave();
if (!$activeSave) {
    echo json_encode(['success' => false, 'message' => 'No active save found']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$trophyId = isset($_POST['trophy_id']) ? (int)$_POST['trophy_id'] : 0;

if (!$trophyId) {
    echo json_encode(['success' => false, 'message' => 'Invalid trophy ID']);
    exit;
}

use FC25Manager\Achievement\TrophyRepository;

$trophyRepo = new TrophyRepository();

if ($trophyRepo->deleteTrophy($trophyId, $activeSave['save_id'])) {
    echo json_encode(['success' => true, 'message' => 'Trophy deleted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete trophy']);
}

<?php
require_once '../includes/functions.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!isset($input['tactics'])) {
    echo json_encode(['success' => false, 'message' => 'No tactics data']);
    exit;
}

try {
    $db = getDB();
    $save = getActiveSave();
    $save_id = $save['save_id'];
    
    // Get next match ID (context)
    $stmt = $db->prepare("SELECT match_id FROM matches WHERE save_id = ? AND result = 'pending' ORDER BY match_date ASC LIMIT 1");
    $stmt->execute([$save_id]);
    $match_id = $stmt->fetchColumn();
    
    if (!$match_id) {
        // Fallback or create temp context? For now just exit
        echo json_encode(['success' => false, 'message' => 'No active match context']);
        exit;
    }

    $db->beginTransaction();

    // 1. Clear current lineup for this match (or reset coords)
    // We want to keep bench players, but update starting 11
    // Simplification: Mark all as bench first?
    $stmt = $db->prepare("UPDATE match_lineups SET lineup_type = 'bench', tactic_x = NULL, tactic_y = NULL WHERE match_id = ?");
    $stmt->execute([$match_id]);

    // 2. Insert/Update Tactic Players
    $stmt_insert = $db->prepare("
        INSERT INTO match_lineups (match_id, player_id, lineup_type, tactic_x, tactic_y) 
        VALUES (?, ?, 'starting', ?, ?)
        ON DUPLICATE KEY UPDATE lineup_type = 'starting', tactic_x = VALUES(tactic_x), tactic_y = VALUES(tactic_y)
    ");

    foreach ($input['tactics'] as $p) {
        $stmt_insert->execute([
            $match_id,
            $p['id'],
            $p['x'], // tactic_x
            $p['y']  // tactic_y
        ]);
    }

    $db->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

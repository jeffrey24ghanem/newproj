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
if (!isset($input['match_id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing match ID']);
    exit;
}

try {
    $db = getDB();
    $save = getActiveSave();
    
    $match_id = (int)$input['match_id'];
    $team_score = (int)$input['team_score'];
    $opponent_score = (int)$input['opponent_score'];
    
    // Calculate result
    $result = getMatchResult($team_score, $opponent_score);
    
    $db->beginTransaction();

    // 1. Update Match Score & Result
    $stmt = $db->prepare("
        UPDATE matches 
        SET team_score = ?, opponent_score = ?, result = ? 
        WHERE match_id = ? AND save_id = ?
    ");
    $stmt->execute([$team_score, $opponent_score, $result, $match_id, $save['save_id']]);

    // 2. (Optional) Process Events if sent? 
    // For now, Live Match just sends final score. 
    // Future: Parse $input['events'] to save individual goal logs/cards.

    // 3. Record History Snapshot
    // This updates the form history for players involved in the match
    // recordFormHistory($save['save_id'], $match_id); 
    // Note: recordFormHistory might need lineup data. 
    // If lineup was saved in War Room, we have it.
    
    // Trigger form update logic (simplistic version)
    // In a full app, we would process match ratings here.
    
    $db->commit();
    
    echo json_encode(['success' => true, 'message' => 'Match finished successfully']);

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

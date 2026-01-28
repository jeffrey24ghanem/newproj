<?php
require_once '../includes/functions.php';
requireLogin();

header('Content-Type: application/json');

$activeSave = getActiveSave();
if (!$activeSave) {
    echo json_encode(['success' => false, 'message' => 'No active save']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$matchId = $_POST['match_id'] ?? null;
if (!$matchId) {
    echo json_encode(['success' => false, 'message' => 'Match ID required']);
    exit;
}

try {
    $db = getDB();
    
    // Verify match belongs to user's save
    $stmt = $db->prepare("SELECT save_id FROM matches WHERE match_id = ?");
    $stmt->execute([$matchId]);
    $match = $stmt->fetch();
    
    if (!$match || $match['save_id'] != $activeSave['save_id']) {
        echo json_encode(['success' => false, 'message' => 'Match not found or access denied']);
        exit;
    }
    
    // Update match details
    $stmt = $db->prepare("
        UPDATE matches SET
            match_date = ?,
            is_home = ?,
            result = ?,
            team_score = ?,
            opponent_score = ?,
            possession = ?,
            shots = ?,
            shots_on_target = ?,
            pass_accuracy = ?,
            tackles = ?,
            fouls = ?,
            corners = ?,
            offsides = ?
        WHERE match_id = ?
    ");
    
    $stmt->execute([
        $_POST['match_date'] ?? null,
        $_POST['is_home'] ?? null,
        $_POST['result'] ?? 'pending',
        $_POST['team_score'] ?? 0,
        $_POST['opponent_score'] ?? 0,
        !empty($_POST['possession']) ? $_POST['possession'] : null,
        !empty($_POST['shots']) ? $_POST['shots'] : null,
        !empty($_POST['shots_on_target']) ? $_POST['shots_on_target'] : null,
        !empty($_POST['pass_accuracy']) ? $_POST['pass_accuracy'] : null,
        !empty($_POST['tackles']) ? $_POST['tackles'] : null,
        !empty($_POST['fouls']) ? $_POST['fouls'] : null,
        !empty($_POST['corners']) ? $_POST['corners'] : null,
        !empty($_POST['offsides']) ? $_POST['offsides'] : null,
        $matchId
    ]);
    
    // Redirect back to edit page with success message
    header('Location: ../pages/edit_match_details.php?match_id=' . $matchId . '&success=1');
    exit;
    
} catch (PDOException $e) {
    error_log("Match update error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
}

<?php
require_once '../includes/functions.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$save = getActiveSave();
if (!$save) {
    echo json_encode(['success' => false, 'message' => 'No active career save found.']);
    exit;
}

$db = getDB();
$save_id = $save['save_id'];

try {
    $db->beginTransaction();

    // 1. Gather current season stats for history
    $season_stats = getSeasonStats($save_id);
    
    // 2. Detect Trophies
    $trophies = [];
    // If win percentage is high and goal diff is positive, let's assume a trophy for now
    // (In a real system we'd check league standings, but here we can use performance as proxy)
    $total_m = $season_stats['overall']['total_matches'];
    $wins = $season_stats['overall']['wins'];
    if ($total_m >= 10) {
        $win_rate = ($wins / $total_m) * 100;
        if ($win_rate >= 80) $trophies[] = ['type' => 'League Title', 'icon' => '🏆'];
        elseif ($win_rate >= 60) $trophies[] = ['type' => 'Domestic Cup', 'icon' => '🥇'];
    }

    $stats_json = json_encode($season_stats);
    $trophies_json = json_encode($trophies);
    $season_label = $save['season'];

    // 3. Insert into career_history
    $stmt = $db->prepare("INSERT INTO career_history (save_id, season_label, stats_json, trophies_won) VALUES (?, ?, ?, ?)");
    $stmt->execute([$save_id, $season_label, $stats_json, $trophies_json]);

    // 3. Reset player seasonal stats
    $stmt = $db->prepare("
        UPDATE players 
        SET games_played = 0, 
            goals = 0, 
            assists = 0, 
            clean_sheets = 0, 
            yellow_cards = 0, 
            red_cards = 0, 
            total_minutes = 0, 
            average_rating = 0.0,
            form_rating = 7.0
        WHERE save_id = ?
    ");
    $stmt->execute([$save_id]);

    // 4. Clear matches and performances (or we could keep them and add a season_id column, but per request we "reset")
    // To be safer and keep history for the career summary page (which calculates from matches),
    // we should ideally add a season column to matches. 
    // But for a simple "reset", we archive and clear.
    
    // Let's archive matches by simply deleting them as they are now captured in stats_json
    // $stmt = $db->prepare("DELETE FROM matches WHERE save_id = ?"); 
    // Actually, the user asked to "capture as a million dollar system" and "logic in pagination... specially in matches".
    // If we delete matches, we lose the long list. 
    // BETTER LOGIC: Add a `season_label` or `is_archived` to matches.
    
    // Let's check if we should add a season column to matches for better long-term history
    $stmt = $db->prepare("UPDATE matches SET notes = CONCAT('[Archived ', ?, '] ', COALESCE(notes, '')) WHERE save_id = ? AND (notes NOT LIKE '[Archived%')");
    $stmt->execute([$season_label, $save_id]);

    // 5. Update season in career_saves
    $current_season = $save['season'];
    $parts = explode('/', $current_season);
    if (count($parts) == 2) {
        $year1 = (int)$parts[0];
        $year2 = (int)$parts[1];
        $next_season = ($year1 + 1) . '/' . ($year2 + 1);
    } else {
        $next_season = (date('Y')) . '/' . (date('Y') + 1);
    }

    $stmt = $db->prepare("UPDATE career_saves SET season = ? WHERE save_id = ?");
    $stmt->execute([$next_season, $save_id]);

    $db->commit();
    echo json_encode(['success' => true, 'message' => "Season $season_label finalized. Welcome to $next_season!", 'next_season' => $next_season]);

} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => 'Failed to reset season: ' . $e->getMessage()]);
}

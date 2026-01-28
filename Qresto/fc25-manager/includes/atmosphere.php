<?php
/**
 * Atmosphere Engine
 * Determines the 'Mood' of the application based on game state.
 * Returns CSS classes and variables to inject into the <body>
 */

function getAtmosphere($save_id) {
    if (!$save_id) return '';

    $db = getDB();
    
    // 1. Check for Match Day (Next match is today)
    $today = date('Y-m-d');
    $stmt = $db->prepare("
        SELECT COUNT(*) 
        FROM matches 
        WHERE save_id = ? AND result = 'pending' AND DATE(match_date) = ?
    ");
    $stmt->execute([$save_id, $today]);
    $is_matchday = $stmt->fetchColumn() > 0;

    if ($is_matchday) {
        return 'theme-matchday';
    }

    // 2. Check Recent Form (Last 3 matches)
    $stmt = $db->prepare("
        SELECT result 
        FROM matches 
        WHERE save_id = ? AND result != 'pending' 
        ORDER BY match_date DESC 
        LIMIT 3
    ");
    $stmt->execute([$save_id]);
    $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Crisis: 3 Losses OR (Board Confidence < 40 - requires board confidence logic, for now just losses)
    $losses = 0;
    $wins = 0;
    foreach ($results as $r) {
        if ($r === 'loss') $losses++;
        if ($r === 'win') $wins++;
    }

    if ($losses >= 3) return 'theme-crisis';
    if ($wins >= 3) return 'theme-victory';

    return ''; // Default neutral
}
?>

<?php
// Force Data Script
require_once 'includes/functions.php';
require_once 'includes/narrative.php';

$db = getDB();
$save_id = 1; // Default

echo "Forcing data for Save ID: $save_id\n";

// 1. Force a Headline
$stmt = $db->prepare("INSERT INTO news_headlines (save_id, headline_text, news_type, sentiment, created_at) VALUES (?, ?, 'board', 'positive', NOW())");
$stmt->execute([$save_id, "SYSTEM UPGRADE COMPLETE: Immersion Protocols Active."]);
echo "Inserted Test Headline.\n";

// 2. Force Match Day (Theme Change)
// First clear any pending matches to avoid duplicates
$db->exec("DELETE FROM matches WHERE save_id = $save_id AND result = 'pending' AND opponent = 'Debug FC'");

// Insert match for TODAY
$db->exec("INSERT INTO matches (save_id, opponent, match_date, result, competition_id, home_away) VALUES ($save_id, 'Debug FC', NOW(), 'pending', 1, 'home')");
echo "Inserted Match Day Fixture (vs Debug FC).\n";

echo "Done. Please refresh the dashboard.\n";
?>

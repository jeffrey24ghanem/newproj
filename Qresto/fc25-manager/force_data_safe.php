<?php
// Safe Force Data
require_once 'includes/functions.php';

$db = getDB();
$save_id = 1;
$today = date('Y-m-d H:i:s'); // Use full timestamp for now, match_date is likely datetime?

echo "Setting up Match Day for $today...\n";

// 1. Clear old pending 'Debug FC' matches
$db->exec("DELETE FROM matches WHERE opponent = 'Debug FC'");

// 2. Insert fresh
$stmt = $db->prepare("INSERT INTO matches (save_id, opponent, match_date, result, competition_id, home_away, team_score, opponent_score) VALUES (?, 'Debug FC', ?, 'pending', 1, 'home', 0, 0)");
$stmt->execute([$save_id, $today]);

// 3. Ensure a headline exists
$db->exec("INSERT INTO news_headlines (save_id, headline_text, news_type, sentiment, created_at) VALUES ($save_id, 'FORCE DATA: Ticker Test Active', 'board', 'neutral', NOW())");

echo "Data Injected. Match Day Count: " . $db->query("SELECT COUNT(*) FROM matches WHERE DATE(match_date) = CURDATE()")->fetchColumn() . "\n";
?>

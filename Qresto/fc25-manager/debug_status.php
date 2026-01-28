<?php
require_once 'includes/functions.php';

echo "=== DEBUG DIAGNOSTIC ===\n";

$db = getDB();

// 1. List Saves
echo "\n[SAVES]\n";
$stmt = $db->query("SELECT save_id, user_id, club_id, is_active FROM career_saves");
$saves = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($saves as $s) {
    echo "Save ID: {$s['save_id']} | User: {$s['user_id']} | Active: {$s['is_active']}\n";
}

// 2. List Headlines
echo "\n[HEADLINES]\n";
$stmt = $db->query("SELECT * FROM news_headlines ORDER BY created_at DESC LIMIT 5");
$headlines = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (empty($headlines)) echo "No headlines found.\n";
foreach ($headlines as $h) {
    echo "ID: {$h['headline_id']} | Save: {$h['save_id']} | Text: {$h['headline_text']}\n";
}

// 3. List Today's Matches
echo "\n[MATCHES TODAY]\n";
$stmt = $db->query("SELECT * FROM matches WHERE DATE(match_date) = CURRENT_DATE()");
$matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (empty($matches)) echo "No matches today.\n";
foreach ($matches as $m) {
    echo "Match ID: {$m['match_id']} | Save: {$m['save_id']} | Opponent: {$m['opponent']} | Result: {$m['result']}\n";
}

echo "\n=== END ===\n";
?>

<?php
// Verification Script for Phase 1
require_once 'includes/functions.php';
require_once 'includes/atmosphere.php';
require_once 'includes/narrative.php';

echo "PHASE 1 VERIFICATION\n";
echo "====================\n";

$db = getDB();
$save_id = 1; // Assuming save 1 exists

// 1. Test Narrative Engine
echo "\n[Test 1] Generating Headlines...\n";
generateHeadline($save_id, 'match_result', ['result' => 'win', 'opponent' => 'Test FC', 'club_name' => 'My Club']);
generateHeadline($save_id, 'match_result', ['result' => 'loss', 'opponent' => 'Rival Utd', 'club_name' => 'My Club']);
echo "Generated 2 headlines.\n";

$headlines = getLatestHeadlines($save_id, 2);
foreach($headlines as $h) {
    echo "- [" . $h['sentiment'] . "] " . $h['headline_text'] . "\n";
}

if (count($headlines) >= 2) echo "✅ Narrative Engine Works.\n";
else echo "❌ Narrative Engine Failed.\n";

// 2. Test Atmosphere Engine
echo "\n[Test 2] Atmosphere Logic...\n";
$mood = getAtmosphere($save_id);
echo "Current Mood Class: '" . $mood . "'\n";

// Simulate Match Day
echo "Simulating Match Day...\n";
$db->exec("INSERT INTO matches (save_id, opponent, match_date, result, competition_id) VALUES ($save_id, 'Test Opponent', NOW(), 'pending', 1)");
$mood = getAtmosphere($save_id);
echo "Mood on Match Day: '" . $mood . "'\n";
if ($mood === 'theme-matchday') echo "✅ Match Day Theme Triggered.\n";
else echo "❌ Match Day Theme Failed.\n";

// Cleanup
$db->exec("DELETE FROM matches WHERE opponent = 'Test Opponent'");

echo "\nVerification Complete.\n";
?>

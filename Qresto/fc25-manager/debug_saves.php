<?php
require_once 'includes/functions.php';
$db = getDB();

echo "=== Career Saves ===\n";
$stmt = $db->query("SELECT save_id, manager_name, club_id, created_at FROM career_saves");
$saves = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($saves);

echo "\n=== Inactive Players per Save ===\n";
$stmt = $db->query("SELECT save_id, COUNT(*) as count FROM players WHERE is_active = 0 GROUP BY save_id");
$counts = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($counts);

echo "\n=== Sample Inactive Player ===\n";
$stmt = $db->query("SELECT player_name, save_id FROM players WHERE is_active = 0 LIMIT 1");
print_r($stmt->fetch(PDO::FETCH_ASSOC));
?>

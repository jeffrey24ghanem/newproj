<?php
require_once 'includes/functions.php';
$db = getDB();
try {
    $stmt = $db->query("SELECT player_id, potential_rating, wage FROM players LIMIT 1");
    echo "Columns exist.\n";
} catch (PDOException $e) {
    echo "Error querying columns: " . $e->getMessage() . "\n";
}
?>

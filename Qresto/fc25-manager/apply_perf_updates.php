<?php
require_once 'includes/functions.php';
$db = getDB();

try {
    // Check if columns already exist
    $players_cols = $db->query("SHOW COLUMNS FROM players LIKE 'manager_trust'")->fetch();
    if (!$players_cols) {
        $db->exec("ALTER TABLE `players` ADD COLUMN `manager_trust` DECIMAL(3,1) DEFAULT 5.0 AFTER `average_rating` ");
        echo "Added manager_trust to players table.<br>";
    }

    $perf_cols = $db->query("SHOW COLUMNS FROM player_performances LIKE 'post_match_verdict'")->fetch();
    if (!$perf_cols) {
        $db->exec("ALTER TABLE `player_performances` ADD COLUMN `post_match_verdict` TEXT AFTER `red_card` ");
        echo "Added post_match_verdict to player_performances table.<br>";
    }

    echo "Database updates completed successfully!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

<?php
require_once 'includes/functions.php';

$db = getDB();

$queries = [
    "ALTER TABLE players ADD COLUMN potential_rating INT DEFAULT NULL AFTER overall_rating",
    "ALTER TABLE players ADD COLUMN weekly_wage DECIMAL(10,2) DEFAULT 0.00 AFTER contract_type",
    "ALTER TABLE transfer_targets ADD COLUMN potential_rating INT DEFAULT NULL AFTER overall_rating"
];

foreach ($queries as $query) {
    try {
        $db->exec($query);
        echo "Successfully executed: $query\n";
    } catch (PDOException $e) {
        // Ignore if column already exists
        if ($e->getCode() == '42S21') {
            echo "Skipped (already exists): $query\n";
        } else {
            echo "Error executing $query: " . $e->getMessage() . "\n";
        }
    }
}
?>

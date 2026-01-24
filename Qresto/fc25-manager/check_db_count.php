<?php
require_once 'includes/functions.php';
$db = getDB();
try {
    $stmt = $db->query("SELECT COUNT(*) FROM players WHERE is_active = 0");
    $count = $stmt->fetchColumn();
    echo "Inactive Players Count: " . $count . "\n";
    
    if ($count > 0) {
        $stmt = $db->query("SELECT player_name, overall_rating, wage FROM players WHERE is_active = 0 LIMIT 3");
        $sample = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Sample Data:\n";
        print_r($sample);
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

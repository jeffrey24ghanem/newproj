<?php
// Utility to apply migration v6
require_once 'includes/functions.php';

echo "Starting Migration V6 (Narrative Engine)...\n";

try {
    $db = getDB();
    $sql = file_get_contents('databases/migration_v6_narrative.sql');
    
    // Split by semicolon
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $stmt_sql) {
        if (empty($stmt_sql)) continue;
        try {
            $db->exec($stmt_sql);
            echo "Executed: " . substr($stmt_sql, 0, 50) . "...\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false || strpos($e->getMessage(), 'already exists') !== false) {
                 echo "Skipping existing: " . substr($stmt_sql, 0, 30) . "...\n";
            } else {
                 echo "ERROR: " . $e->getMessage() . "\n";
            }
        }
    }
    echo "Migration V6 Complete.\n";
    
} catch (Exception $e) {
    echo "FATAL ERROR: " . $e->getMessage() . "\n";
}
?>

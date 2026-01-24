<?php
// Utility to apply migrations using existing config
require_once 'includes/functions.php';

echo "Starting Migration...\n";

try {
    $db = getDB();
    $sql = file_get_contents('databases/migration_v5_potential.sql');
    
    // Split by semicolon to handle multiple statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $stmt_sql) {
        if (empty($stmt_sql)) continue;
        try {
            $db->exec($stmt_sql);
            echo "Executed: " . substr($stmt_sql, 0, 50) . "...\n";
        } catch (PDOException $e) {
            // Ignore duplicate column errors, print others
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                echo "Skipping duplicate column: " . substr($stmt_sql, 0, 30) . "...\n";
            } else {
                echo "ERROR executing: " . substr($stmt_sql, 0, 50) . "... -> " . $e->getMessage() . "\n";
            }
        }
    }
    echo "Migration Check Complete.\n";
    
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>

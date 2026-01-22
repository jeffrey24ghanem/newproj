<?php
require_once 'includes/functions.php';

try {
    $db = getDB();
    $sql = file_get_contents('databases/schema_updates_v3.sql');
    
    // Split by semicolons to execute multiple queries (basic parser)
    // Note: detailed stored procedures might break this simple split, but for this schema it's fine.
    $queries = explode(';', $sql);
    
    foreach ($queries as $query) {
        $query = trim($query);
        if (!empty($query)) {
            try {
                $db->exec($query);
                echo "Executed: " . substr($query, 0, 50) . "...<br>";
            } catch (PDOException $e) {
                // Ignore "Column already exists" errors for idempotency
                if (strpos($e->getMessage(), "Duplicate column name") !== false) {
                    echo "Skipped (Column exists): " . substr($query, 0, 50) . "...<br>";
                } else {
                    echo "<span style='color:red'>Error: " . $e->getMessage() . "</span><br>";
                }
            }
        }
    }
    
    echo "<h1>Schema Update V3 Complete!</h1>";
    
} catch (Exception $e) {
    echo "Critical Error: " . $e->getMessage();
}
?>

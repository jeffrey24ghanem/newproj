<?php
/**
 * Apply Security Migration v7
 */
require_once __DIR__ . '/config/bootstrap.php';

use FC25Manager\Database\Connection;

$db = Connection::getInstance()->getConnection();

try {
    echo "Applying security migration v7...\n";
    
    $sql = file_get_contents(__DIR__ . '/databases/migration_v7_security.sql');
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (empty($statement) || strpos($statement, '--') === 0) {
            continue;
        }
        
        $db->exec($statement);
        echo ".";
    }
    
    echo "\n✓ Security migration completed successfully!\n";
    echo "✓ login_attempts table created\n";
    echo "✓ remember_tokens table created\n";
    echo "✓ users table updated for password hashing\n";
    
} catch (\PDOException $e) {
    echo "\n✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

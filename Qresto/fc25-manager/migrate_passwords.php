<?php
/**
 * Hash Existing Passwords
 * Run this ONCE to migrate existing plain-text passwords to bcrypt
 */
require_once __DIR__ . '/config/bootstrap.php';

use FC25Manager\Database\Connection;

$db = Connection::getInstance()->getConnection();

try {
    echo "Migrating existing passwords to bcrypt...\n";
    
    // Fetch all users
    $stmt = $db->query("SELECT user_id, password_hash FROM users");
    $users = $stmt->fetchAll();
    
    $migrated = 0;
    foreach ($users as $user) {
        // Check if password is already hashed (bcrypt starts with $2y$)
        if (strpos($user['password_hash'], '$2y$') === 0) {
            echo "User ID {$user['user_id']}: Already hashed\n";
            continue;
        }
        
        // Hash the plain-text password
        $hashedPassword = password_hash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        
        // Update database
        $updateStmt = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        $updateStmt->execute([$hashedPassword, $user['user_id']]);
        
        echo "User ID {$user['user_id']}: Migrated\n";
        $migrated++;
    }
    
    echo "\n✓ Password migration completed!\n";
    echo "✓ {$migrated} passwords hashed with bcrypt\n";
    
} catch (\PDOException $e) {
    echo "\n✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

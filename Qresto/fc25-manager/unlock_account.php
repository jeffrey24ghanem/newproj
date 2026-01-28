<?php
/**
 * Clear Rate Limiting - Unlock Account
 */
require_once __DIR__ . '/config/bootstrap.php';

use FC25Manager\Database\Connection;

$db = Connection::getInstance()->getConnection();

// Clear all failed login attempts
$stmt = $db->query("DELETE FROM login_attempts");
$cleared = $stmt->rowCount();

echo "✓ Cleared {$cleared} failed login attempts\n";
echo "✓ You can now try logging in again\n";
echo "✓ You have 5 fresh attempts\n";

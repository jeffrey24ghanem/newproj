<?php
/**
 * Password Reset Utility
 * Safely reset your password without losing data
 */
require_once __DIR__ . '/config/bootstrap.php';

use FC25Manager\Database\Connection;

$db = Connection::getInstance()->getConnection();

echo "=== FC25 Manager Password Reset ===\n\n";

// List all users
echo "Available users:\n";
$stmt = $db->query("SELECT user_id, username, email FROM users ORDER BY user_id");
$users = $stmt->fetchAll();

foreach ($users as $user) {
    echo "  [{$user['user_id']}] {$user['username']} ({$user['email']})\n";
}

echo "\n";
echo "Enter user ID to reset password: ";
$userId = trim(fgets(STDIN));

if (!is_numeric($userId)) {
    die("Invalid user ID\n");
}

// Verify user exists
$stmt = $db->prepare("SELECT username FROM users WHERE user_id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    die("User not found\n");
}

echo "Resetting password for: {$user['username']}\n";
echo "Enter new password: ";
$password = trim(fgets(STDIN));

if (strlen($password) < 6) {
    die("Password must be at least 6 characters\n");
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);

// Update database
$stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
$stmt->execute([$hashedPassword, $userId]);

echo "\n✓ Password reset successfully!\n";
echo "✓ You can now login with your new password\n";
echo "✓ All your data is safe and intact\n";

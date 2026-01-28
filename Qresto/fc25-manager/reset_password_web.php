<?php
/**
 * Quick Password Reset via Browser
 * Navigate to this file to reset your password
 */
require_once __DIR__ . '/config/bootstrap.php';

use FC25Manager\Database\Connection;

$db = Connection::getInstance()->getConnection();
$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)$_POST['user_id'];
    $newPassword = $_POST['new_password'];
    
    if (strlen($newPassword) < 6) {
        $message = 'Password must be at least 6 characters';
    } else {
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        
        $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        $stmt->execute([$hashedPassword, $userId]);
        
        $success = true;
        $message = 'Password reset successfully! You can now login.';
    }
}

// Get all users
$stmt = $db->query("SELECT user_id, username, email FROM users ORDER BY user_id");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Password Reset - FC25 Manager</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 500px;
            margin: 50px auto;
            padding: 20px;
            background: #0a0a0f;
            color: #fff;
        }
        .container {
            background: rgba(255,255,255,0.05);
            padding: 30px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        h1 {
            color: #7c3aed;
            margin-top: 0;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        select, input {
            width: 100%;
            padding: 12px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 8px;
            color: #fff;
            font-size: 14px;
        }
        button {
            width: 100%;
            padding: 14px;
            background: #7c3aed;
            border: none;
            border-radius: 8px;
            color: #fff;
            font-weight: bold;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background: #6d28d9;
        }
        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .success {
            background: rgba(16, 185, 129, 0.2);
            border: 1px solid #10b981;
        }
        .error {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid #ef4444;
        }
        .warning {
            background: rgba(245, 158, 11, 0.2);
            border: 1px solid #f59e0b;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Password Reset</h1>
        
        <?php if ($message): ?>
            <div class="message <?= $success ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <a href="index.php" style="display: block; text-align: center; color: #7c3aed; text-decoration: none; font-weight: bold;">
                ← Back to Login
            </a>
        <?php else: ?>
            <div class="warning">
                ⚠️ <strong>Important:</strong> This will reset your password. All your data will remain safe.
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label>Select User:</label>
                    <select name="user_id" required>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= $user['user_id'] ?>">
                                <?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($user['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>New Password (min 6 characters):</label>
                    <input type="password" name="new_password" required minlength="6" placeholder="Enter new password">
                </div>
                
                <button type="submit">Reset Password</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>

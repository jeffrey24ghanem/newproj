<?php
/**
 * /waiter/includes/header.php - Common Header (Dev3)
 * 
 * Uses Dev1's /logout.php for logout functionality
 */
?>
<header class="header">
    <div class="header-content">
        <div class="logo">
            <a href="/Qresto/waiter/dashboard.php">🍽️ Qresto</a>
        </div>
        <div class="user-info">
            <span class="user-name"><?php echo clean($_SESSION['full_name'] ?? $_SESSION['name'] ?? 'Staff'); ?></span>
            <span class="user-role badge badge-<?php echo $_SESSION['role'] ?? 'waiter'; ?>">
                <?php echo ucfirst($_SESSION['role'] ?? 'Waiter'); ?>
            </span>
            <a href="/access/landing-page/login/logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>
</header>
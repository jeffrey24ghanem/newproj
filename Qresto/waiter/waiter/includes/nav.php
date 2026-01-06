<?php
/**
 * /waiter/includes/nav.php - Navigation Menu (Dev3)
 */
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="nav">
    <ul class="nav-links">
        <li>
            <a href="/waiter/dashboard.php" 
               class="<?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                📊 Dashboard
            </a>
        </li>
        <li>
            <a href="/waiter/scan_table.php" 
               class="<?php echo $current_page === 'scan_table.php' ? 'active' : ''; ?>">
                📱 Scan Table
            </a>
        </li>
        <li>
            <a href="/waiter/table_orders.php" 
               class="<?php echo $current_page === 'table_orders.php' ? 'active' : ''; ?>">
                📋 Table Orders
            </a>
        </li>
        <li>
            <a href="/waiter/kitchen/tickets.php" 
               class="<?php echo $current_page === 'kitchen_status.php' ? 'active' : ''; ?>">
                🍳 Kitchen Status
            </a>
        </li>
    </ul>
</nav>

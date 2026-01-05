<?php
/**
 * /kitchen/tickets.php - Kitchen Display System (Dev3)
 * 
 * Real-time kitchen ticket display
 * Shows active orders with priority management
 */

include_once "../system/session.php";
include_once "../system/db.php";
include_once "../system/waiter.php";
include_once "../system/utils.php";

// Kitchen display can be accessed by kitchen staff or waiters
$branch_id = $_SESSION['branch_id'] ?? 1;

// Get active tickets
$tickets_result = get_active_tickets($branch_id);
$tickets = [];
while ($row = $tickets_result->fetch_assoc()) {
    $tickets[] = $row;
}

// Get ticket items
$ticket_items = [];
if (!empty($tickets)) {
    $order_ids = array_column($tickets, 'order_id');
    $ticket_items = get_items_for_orders($order_ids);
}

// Get statistics
$stats = get_ticket_stats($branch_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitchen Display - Qresto</title>
    <link rel="stylesheet" href="../assets/css/kitchen.css">
</head>
<body class="kitchen-body">
    <header class="kitchen-header">
        <div class="kitchen-header-content">
            <h1>🍳 Kitchen Display System</h1>
            <div class="kitchen-stats">
                <div class="stat-item stat-new">
                    <span class="stat-value" id="newCount"><?php echo $stats['new']; ?></span>
                    <span class="stat-label">New</span>
                </div>
                <div class="stat-item stat-preparing">
                    <span class="stat-value" id="preparingCount"><?php echo $stats['preparing']; ?></span>
                    <span class="stat-label">Preparing</span>
                </div>
                <div class="stat-item stat-ready">
                    <span class="stat-value" id="readyCount"><?php echo $stats['ready']; ?></span>
                    <span class="stat-label">Ready</span>
                </div>
                <div class="stat-item stat-total">
                    <span class="stat-value"><?php echo $stats['total']; ?></span>
                    <span class="stat-label">Total Active</span>
                </div>
            </div>
        </div>
    </header>
    
    <div class="auto-refresh-indicator">
        🔄 Auto-refresh: <span id="refreshTimer">30</span>s
    </div>
    
    <main class="kitchen-main">
        <?php if (empty($tickets)): ?>
            <div class="empty-kitchen">
                <span class="empty-icon">🎉</span>
                <h2>All caught up!</h2>
                <p>No active orders in the kitchen.</p>
            </div>
        <?php else: ?>
            <div class="tickets-grid">
                <?php foreach ($tickets as $ticket): ?>
                    <?php
                    $time_elapsed = time() - strtotime($ticket['created_at']);
                    $minutes_elapsed = floor($time_elapsed / 60);
                    $is_overdue = $minutes_elapsed > ($ticket['estimated_time'] ?? 15);
                    ?>
                    
                    <div class="ticket-card priority-<?php echo $ticket['priority']; ?> status-<?php echo $ticket['ticket_status']; ?>">
                        <div class="ticket-header">
                            <div class="ticket-info">
                                <span class="ticket-number">Order #<?php echo $ticket['order_id']; ?></span>
                                <span class="ticket-table"><?php echo clean($ticket['table_code']); ?></span>
                            </div>
                            <div class="ticket-timer <?php echo $is_overdue ? 'overdue' : ''; ?>">
                                <?php echo $minutes_elapsed; ?>m
                                <?php if ($is_overdue): ?>
                                    <span class="overdue-text">(+<?php echo $minutes_elapsed - ($ticket['estimated_time'] ?? 15); ?>m)</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="ticket-meta">
                            <?php if ($ticket['customer_name']): ?>
                                <span>👤 <?php echo clean($ticket['customer_name']); ?></span>
                            <?php endif; ?>
                            <span>🧑‍🍳 <?php echo clean($ticket['waiter_name'] ?: 'N/A'); ?></span>
                            <span class="ticket-priority priority-<?php echo $ticket['priority']; ?>">
                                <?php echo strtoupper($ticket['priority']); ?>
                            </span>
                        </div>
                        
                        <?php if (isset($ticket_items[$ticket['order_id']])): ?>
                            <div class="ticket-items">
                                <?php foreach ($ticket_items[$ticket['order_id']] as $item): ?>
                                    <?php if (($item['item_status'] ?? 'pending') !== 'cancelled'): ?>
                                        <div class="ticket-item">
                                            <div class="item-main">
                                                <span class="item-qty">×<?php echo $item['quantity']; ?></span>
                                                <span class="item-name"><?php echo clean($item['menu_item_name']); ?></span>
                                            </div>
                                            <?php if (!empty($item['special_instructions'])): ?>
                                                <div class="item-note">
                                                    📝 <?php echo clean($item['special_instructions']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="ticket-actions">
                            <?php if ($ticket['ticket_status'] === 'new'): ?>
                                <button class="btn-kitchen btn-start" 
                                        onclick="updateTicketStatus(<?php echo $ticket['ticket_id']; ?>, 'preparing')">
                                    🔥 Start Cooking
                                </button>
                            <?php elseif ($ticket['ticket_status'] === 'preparing'): ?>
                                <button class="btn-kitchen btn-ready" 
                                        onclick="updateTicketStatus(<?php echo $ticket['ticket_id']; ?>, 'ready')">
                                    ✅ Mark Ready
                                </button>
                            <?php elseif ($ticket['ticket_status'] === 'ready'): ?>
                                <div class="ready-banner">
                                    🍽️ READY FOR PICKUP
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($ticket['priority'] !== 'urgent' && $ticket['ticket_status'] !== 'ready'): ?>
                                <button class="btn-kitchen btn-rush" 
                                        onclick="updateTicketPriority(<?php echo $ticket['ticket_id']; ?>, 'urgent')">
                                    🚨 Rush
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
    
    <script src="../assets/js/kitchen.js"></script>
</body>
</html>
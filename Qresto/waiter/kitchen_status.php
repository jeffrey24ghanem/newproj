<?php
/**
 * /waiter/kitchen_status.php - Kitchen Status View (Dev3)
 * 
 * Waiter view of kitchen ticket status
 * Shows active orders and their preparation status
 * Allows waiters to see when orders are ready for pickup
 */

session_start();

include_once "../waiter/system/auth.php";
require_waiter();
include_once "../waiter/system/waiter.php";
include_once "../system/utils.php";

$branch_id = $_SESSION['branch_id'] ?? 1;
$staff_id = $_SESSION['staff_id'] ?? null;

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

// Separate tickets by status for better organization
$ready_tickets = array_filter($tickets, fn($t) => $t['ticket_status'] === 'ready');
$preparing_tickets = array_filter($tickets, fn($t) => $t['ticket_status'] === 'preparing');
$new_tickets = array_filter($tickets, fn($t) => $t['ticket_status'] === 'new');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitchen Status - Qresto</title>
    <link rel="stylesheet" href="../assets/css/waiter.css">
    <style>
        .kitchen-status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        .status-section {
            margin-bottom: 2rem;
        }
        .status-section h2 {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #eee;
        }
        .status-section.ready h2 { border-color: #28a745; color: #28a745; }
        .status-section.preparing h2 { border-color: #ffc107; color: #856404; }
        .status-section.new h2 { border-color: #17a2b8; color: #17a2b8; }
        .ticket-card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: transform 0.2s;
        }
        .ticket-card:hover { transform: translateY(-2px); }
        .ticket-card.ready { border-left: 4px solid #28a745; }
        .ticket-card.preparing { border-left: 4px solid #ffc107; }
        .ticket-card.new { border-left: 4px solid #17a2b8; }
        
        .ticket-header {
            padding: 1rem;
            background: #f8f9fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .ticket-order { font-weight: bold; font-size: 1.1rem; }
        .ticket-table { 
            background: #007bff; 
            color: #fff; 
            padding: 0.25rem 0.5rem; 
            border-radius: 4px;
            font-size: 0.9rem;
        }
        .ticket-time {
            font-size: 0.85rem;
            color: #666;
        }
        .ticket-time.overdue { color: #dc3545; font-weight: bold; }
        
        .ticket-body { padding: 1rem; }
        .ticket-items { margin-bottom: 1rem; }
        .ticket-item {
            display: flex;
            gap: 0.5rem;
            padding: 0.25rem 0;
            border-bottom: 1px dashed #eee;
        }
        .ticket-item:last-child { border-bottom: none; }
        .item-qty { 
            font-weight: bold; 
            color: #007bff;
            min-width: 30px;
        }
        .item-note {
            font-size: 0.8rem;
            color: #856404;
            background: #fff3cd;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            margin-top: 0.25rem;
        }
        
        .ticket-footer {
            padding: 0.75rem 1rem;
            background: #f8f9fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .ticket-status {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .ticket-status.ready { background: #d4edda; color: #155724; }
        .ticket-status.preparing { background: #fff3cd; color: #856404; }
        .ticket-status.new { background: #d1ecf1; color: #0c5460; }
        
        .btn-pickup {
            background: #28a745;
            color: #fff;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
        }
        .btn-pickup:hover { background: #218838; }
        
        .stats-bar {
            display: flex;
            gap: 1.5rem;
            padding: 1rem;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }
        .stat-item {
            text-align: center;
        }
        .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
        }
        .stat-label {
            font-size: 0.85rem;
            color: #666;
        }
        .stat-ready .stat-value { color: #28a745; }
        .stat-preparing .stat-value { color: #ffc107; }
        .stat-new .stat-value { color: #17a2b8; }
        
        .empty-section {
            text-align: center;
            padding: 2rem;
            color: #666;
        }
        .auto-refresh {
            font-size: 0.85rem;
            color: #666;
            text-align: right;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/nav.php'; ?>

    <div class="container">
        <div class="page-header">
            <div class="page-header-content">
                <div>
                    <h1>🍳 Kitchen Status</h1>
                    <p>Track order preparation in real-time</p>
                </div>
                <div class="page-actions">
                    <a href="/Qresto/kitchen/tickets.php" class="btn btn-secondary" target="_blank">
                        Open Full Kitchen Display →
                    </a>
                </div>
            </div>
        </div>
        
        <div class="auto-refresh">
            🔄 Auto-refresh: <span id="refreshTimer">30</span>s
        </div>
        
        <!-- Stats Bar -->
        <div class="stats-bar">
            <div class="stat-item stat-ready">
                <div class="stat-value" id="readyCount"><?php echo $stats['ready']; ?></div>
                <div class="stat-label">Ready for Pickup</div>
            </div>
            <div class="stat-item stat-preparing">
                <div class="stat-value" id="preparingCount"><?php echo $stats['preparing']; ?></div>
                <div class="stat-label">Preparing</div>
            </div>
            <div class="stat-item stat-new">
                <div class="stat-value" id="newCount"><?php echo $stats['new']; ?></div>
                <div class="stat-label">In Queue</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total Active</div>
            </div>
        </div>
        
        <?php if (empty($tickets)): ?>
            <div class="card">
                <div class="card-body empty-section">
                    <span style="font-size: 3rem;">🎉</span>
                    <h2>All caught up!</h2>
                    <p>No active orders in the kitchen right now.</p>
                </div>
            </div>
        <?php else: ?>

            <!-- Ready for Pickup -->
            <?php if (!empty($ready_tickets)): ?>
                <div class="status-section ready">
                    <h2>✅ Ready for Pickup (<?php echo count($ready_tickets); ?>)</h2>
                    <div class="kitchen-status-grid">
                        <?php foreach ($ready_tickets as $ticket): ?>
                            <?php echo render_ticket_card($ticket, $ticket_items); ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Currently Preparing -->
            <?php if (!empty($preparing_tickets)): ?>
                <div class="status-section preparing">
                    <h2>🔥 Currently Preparing (<?php echo count($preparing_tickets); ?>)</h2>
                    <div class="kitchen-status-grid">
                        <?php foreach ($preparing_tickets as $ticket): ?>
                            <?php echo render_ticket_card($ticket, $ticket_items); ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- In Queue -->
            <?php if (!empty($new_tickets)): ?>
                <div class="status-section new">
                    <h2>📋 In Queue (<?php echo count($new_tickets); ?>)</h2>
                    <div class="kitchen-status-grid">
                        <?php foreach ($new_tickets as $ticket): ?>
                            <?php echo render_ticket_card($ticket, $ticket_items); ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <script src="../assets/js/waiter.js"></script>
    <script>
        // Auto-refresh timer
        let refreshTime = 30;
        const timerEl = document.getElementById('refreshTimer');
        
        setInterval(() => {
            refreshTime--;
            if (timerEl) timerEl.textContent = refreshTime;
            if (refreshTime <= 0) {
                location.reload();
            }
        }, 1000);
        
        // Mark ticket as served (picked up)
        function markServed(ticketId, orderId) {
            if (!confirm('Mark this order as served?')) return;
            
            fetch('/Qresto/api/update_ticket_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ticket_id: ticketId, status: 'served' })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Also update order status
                    return fetch('/Qresto/api/update_order_status.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ order_id: orderId, status: 'served' })
                    });
                }
            })
            .then(() => location.reload())
            .catch(err => console.error('Error:', err));
        }
    </script>
</body>
</html>

<?php
/**
 * Helper function to render a ticket card
 */
function render_ticket_card($ticket, $ticket_items) {
    $time_elapsed = time() - strtotime($ticket['created_at']);
    $minutes_elapsed = floor($time_elapsed / 60);
    $is_overdue = $minutes_elapsed > ($ticket['estimated_time'] ?? 15);
    $status = $ticket['ticket_status'];
    
    ob_start();
    ?>
    <div class="ticket-card <?php echo $status; ?>">
        <div class="ticket-header">
            <div>
                <span class="ticket-order">Order #<?php echo $ticket['order_id']; ?></span>
                <span class="ticket-table"><?php echo clean($ticket['table_code']); ?></span>
            </div>
            <div class="ticket-time <?php echo $is_overdue ? 'overdue' : ''; ?>">
                <?php echo $minutes_elapsed; ?>m ago
                <?php if ($is_overdue): ?>
                    ⚠️
                <?php endif; ?>
            </div>
        </div>
        
        <div class="ticket-body">
            <?php if ($ticket['customer_name']): ?>
                <div style="margin-bottom: 0.5rem; color: #666;">
                    👤 <?php echo clean($ticket['customer_name']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($ticket_items[$ticket['order_id']])): ?>
                <div class="ticket-items">
                    <?php foreach ($ticket_items[$ticket['order_id']] as $item): ?>
                        <?php if (($item['item_status'] ?? 'pending') !== 'cancelled'): ?>
                            <div class="ticket-item">
                                <span class="item-qty">×<?php echo $item['quantity']; ?></span>
                                <span><?php echo clean($item['menu_item_name']); ?></span>
                            </div>
                            <?php if (!empty($item['special_instructions'])): ?>
                                <div class="item-note">📝 <?php echo clean($item['special_instructions']); ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="ticket-footer">
            <span class="ticket-status <?php echo $status; ?>">
                <?php 
                    echo match($status) {
                        'ready' => '✅ READY',
                        'preparing' => '🔥 Preparing',
                        'new' => '📋 Queued',
                        default => ucfirst($status)
                    };
                ?>
            </span>
            <?php if ($status === 'ready'): ?>
                <button class="btn-pickup" onclick="markServed(<?php echo $ticket['ticket_id']; ?>, <?php echo $ticket['order_id']; ?>)">
                    🍽️ Picked Up
                </button>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
?>

<?php
// ============================================
// KITCHEN TICKETS - STANDALONE VERSION
// No dependencies on Dev4's system files
// ============================================

// 1. Start session
session_start();

// 2. Database connection
$con = mysqli_connect('localhost', 'root', 'Dq1w2e3r4', 'qresto_db');
if (!$con) {
    die("Database connection failed!");
}

// 3. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// 4. Get user role DIRECTLY from database (no function needed)
$role_query = "SELECT rt.name as role_name 
               FROM user u 
               JOIN role_type rt ON u.role_type_id = rt.role_type_id 
               WHERE u.user_id = ?";
$stmt = mysqli_prepare($con, $role_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$role_result = mysqli_stmt_get_result($stmt);
$user_role_row = mysqli_fetch_assoc($role_result);
$user_role = $user_role_row['role_name'] ?? null;

// 5. Check if user has permission to view kitchen
$allowed_roles = ['kitchen', 'waiter', 'restaurant_owner', 'admin'];
if (!in_array($user_role, $allowed_roles)) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Access Denied</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 50px; text-align: center; }
            .error-box { 
                background: #ffebee; 
                padding: 30px; 
                border-radius: 10px; 
                max-width: 500px; 
                margin: 0 auto;
                border: 2px solid #f44336;
            }
            .btn {
                display: inline-block;
                background: #2196f3;
                color: white;
                padding: 10px 20px;
                text-decoration: none;
                border-radius: 5px;
                margin: 10px;
            }
        </style>
    </head>
    <body>
        <div class="error-box">
            <h2>⛔ Kitchen Access Denied</h2>
            <p>Your role: <strong><?php echo htmlspecialchars($user_role ?? 'Not found'); ?></strong></p>
            <p>Only kitchen staff, waiters, and owners can access the kitchen display.</p>
            <a href="/Qresto/waiter/dashboard.php" class="btn">Go to Waiter Dashboard</a>
            <a href="/Qresto/access/landing-page/login/logout.php" class="btn">Login with Different Account</a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// 6. If we get here, user has permission - show kitchen display
// [REST OF YOUR EXISTING KITCHEN CODE GOES HERE]
// Just copy everything from your original kitchen/tickets.php 
// starting from where it shows the HTML/KDS display

// For example, if your original file had this structure:
// 1. PHP authentication (we just replaced above)
// 2. HTML/KDS display (keep this part)

// Let me show what the continuation should look like:
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitchen Display System - Qresto</title>
    <style>
        /* YOUR EXISTING CSS STYLES - DON'T CHANGE */
        body {
            font-family: Arial, sans-serif;
            background: #1a1a2e;
            color: white;
            margin: 0;
            padding: 20px;
        }
        
        .header {
            background: #16213e;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 2px solid #0f3460;
        }
        
        .header h1 {
            color: #00b4d8;
            margin: 0;
        }
        
        .user-info {
            color: #90e0ef;
            margin-top: 10px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: #16213e;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 2px solid #0f3460;
        }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #00b4d8;
            margin: 10px 0;
        }
        
        /* ... rest of your existing CSS ... */
    </style>
</head>
<body>
    <div class="header">
        <h1>👨‍🍳 Kitchen Display System</h1>
        <div class="user-info">
            Logged in as: <strong><?php echo htmlspecialchars($user_role); ?></strong>
            | <a href="/waiter/waiter/dashboard.php" style="color: #00b4d8;">Waiter Dashboard</a>
            | <a href="/access/landing-page/login/logout.php" style="color: #ef476f;">Logout</a>
        </div>
    </div>
    
    <!-- YOUR EXISTING KITCHEN DISPLAY CONTENT HERE -->
    <?php
    // Get kitchen statistics
    $stats_query = "SELECT 
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
        COUNT(CASE WHEN status = 'preparing' THEN 1 END) as preparing,
        COUNT(CASE WHEN status = 'ready' THEN 1 END) as ready
    FROM kitchen_ticket 
    WHERE DATE(created_at) = CURDATE()";
    
    $stats_result = mysqli_query($con, $stats_query);
    $stats = mysqli_fetch_assoc($stats_result);
    ?>
    
    <div class="stats">
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['pending'] ?? 0; ?></div>
            <div>Pending Tickets</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['preparing'] ?? 0; ?></div>
            <div>In Progress</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['ready'] ?? 0; ?></div>
            <div>Ready for Pickup</div>
        </div>
    </div>
    
    <div style="background: #16213e; padding: 20px; border-radius: 10px; border: 2px solid #0f3460;">
        <h2 style="color: #00b4d8; margin-top: 0;">Active Tickets</h2>
        
        <?php
        // Get active tickets
        $tickets_query = "SELECT * FROM kitchen_ticket 
                         WHERE status IN ('pending', 'preparing') 
                         ORDER BY 
                             CASE priority
                                 WHEN 'high' THEN 1
                                 WHEN 'medium' THEN 2
                                 WHEN 'low' THEN 3
                             END,
                             created_at ASC";
        
        $tickets_result = mysqli_query($con, $tickets_query);
        
        if (mysqli_num_rows($tickets_result) > 0):
        ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 15px; margin-top: 15px;">
            <?php while($ticket = mysqli_fetch_assoc($tickets_result)): ?>
            <div style="background: #0f3460; padding: 15px; border-radius: 8px; border-left: 5px solid 
                <?php echo $ticket['priority'] === 'high' ? '#ef476f' : ($ticket['priority'] === 'medium' ? '#ffd166' : '#118ab2'); ?>;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <strong style="color: #00b4d8;">Ticket #<?php echo $ticket['ticket_id']; ?></strong>
                    <span style="background: 
                        <?php echo $ticket['priority'] === 'high' ? '#ef476f' : ($ticket['priority'] === 'medium' ? '#ffd166' : '#118ab2'); ?>; 
                        color: <?php echo $ticket['priority'] === 'medium' ? '#333' : 'white'; ?>; 
                        padding: 3px 8px; border-radius: 10px; font-size: 0.8em;">
                        <?php echo ucfirst($ticket['priority']); ?>
                    </span>
                </div>
                
                <h3 style="margin: 10px 0; color: white;"><?php echo htmlspecialchars($ticket['item_name']); ?></h3>
                
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; margin: 10px 0;">
                    <div>Table: <?php echo htmlspecialchars($ticket['table_code']); ?></div>
                    <div>Qty: <?php echo $ticket['quantity']; ?></div>
                    <div>Order: #<?php echo $ticket['order_id']; ?></div>
                    <div>Status: <?php echo ucfirst($ticket['status']); ?></div>
                </div>
                
                <?php if (!empty($ticket['special_instructions'])): ?>
                <div style="background: #16213e; padding: 8px; border-radius: 5px; margin: 10px 0; font-size: 0.9em;">
                    <strong>Instructions:</strong> <?php echo htmlspecialchars($ticket['special_instructions']); ?>
                </div>
                <?php endif; ?>
                
                <div style="display: flex; gap: 10px; margin-top: 15px;">
                    <form method="POST" style="flex: 1;">
                        <input type="hidden" name="ticket_id" value="<?php echo $ticket['ticket_id']; ?>">
                        <?php if ($ticket['status'] === 'pending'): ?>
                        <button type="submit" name="mark_preparing" style="
                            background: #06d6a0; color: #333; border: none; padding: 8px; 
                            border-radius: 5px; width: 100%; cursor: pointer; font-weight: bold;">
                            Start Preparing
                        </button>
                        <?php elseif ($ticket['status'] === 'preparing'): ?>
                        <button type="submit" name="mark_ready" style="
                            background: #118ab2; color: white; border: none; padding: 8px; 
                            border-radius: 5px; width: 100%; cursor: pointer; font-weight: bold;">
                            Mark as Ready
                        </button>
                        <?php endif; ?>
                    </form>
                    
                    <form method="POST" style="flex: 1;">
                        <input type="hidden" name="ticket_id" value="<?php echo $ticket['ticket_id']; ?>">
                        <select name="priority" onchange="this.form.submit()" style="
                            width: 100%; padding: 8px; border-radius: 5px; background: #16213e; 
                            color: white; border: 1px solid #00b4d8;">
                            <option value="low" <?php echo $ticket['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                            <option value="medium" <?php echo $ticket['priority'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="high" <?php echo $ticket['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                        </select>
                        <input type="hidden" name="update_priority">
                    </form>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 40px; color: #90e0ef;">
            <div style="font-size: 3em;">🎉</div>
            <h3>All Caught Up!</h3>
            <p>No pending tickets in the kitchen.</p>
        </div>
        <?php endif; ?>
    </div>
    
    <div style="margin-top: 30px; text-align: center; color: #90e0ef; font-size: 0.9em;">
        <p>Kitchen Display System | Auto-refreshes every 30 seconds</p>
        <p><a href="/waiter/waiter/dashboard.php" style="color: #00b4d8;">← Back to Waiter Dashboard</a></p>
    </div>
    
    <script>
        // Auto-refresh every 30 seconds
        setTimeout(function() {
            window.location.reload();
        }, 30000);
    </script>
</body>
</html>

<?php
// Close database connection
mysqli_close($con);
?>
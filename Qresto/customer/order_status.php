<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: home.php");
    exit();
}

// Connect to DB
$con = new mysqli('localhost', 'root', 'Dq1w2e3r4', 'qresto_db');

$user_id = $_SESSION['user_id'];

// Get user's orders
$orders_query = "SELECT o.order_id, o.total_amount, o.created_at, o.table_id, rt.table_number, os.name as status 
                 FROM `order` o 
                 join restaurant_table rt on o.table_id = rt.table_id
                 LEFT JOIN order_status os ON o.status_id = os.status_id 
                 WHERE o.user_id = $user_id 
                 ORDER BY o.created_at DESC 
                 LIMIT 10";
$orders_result = $con->query($orders_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Status - Qresto</title>
    <style>
        :root {
            --primary: #4F46E5;
            --primary-dark: #4338CA;
            --secondary: #10B981;
            --warning: #F59E0B;
            --dark: #1F2937;
            --light: #F9FAFB;
            --gray: #6B7280;
            --border: #E5E7EB;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        body {
            background: #f8fafc;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        /* Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 30px 0;
            margin-bottom: 40px;
        }
        
        .page-title {
            font-size: 36px;
            font-weight: 800;
            color: var(--dark);
        }
        
        .back-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            background: white;
            color: var(--primary);
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }
        
        /* Orders */
        .order-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border-left: 6px solid var(--primary);
        }
        
        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.1);
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--border);
        }
        
        .order-info h3 {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .order-info small {
            color: var(--gray);
            font-size: 14px;
        }
        
        .status-badge {
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-pending { background: linear-gradient(135deg, #F59E0B 0%, #FBBF24 100%); color: white; }
        .status-preparing { background: linear-gradient(135deg, #3B82F6 0%, #60A5FA 100%); color: white; }
        .status-ready { background: linear-gradient(135deg, #10B981 0%, #34D399 100%); color: white; }
        .status-served { background: linear-gradient(135deg, #6B7280 0%, #9CA3AF 100%); color: white; }
        
        .order-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .detail-item {
            padding: 15px;
            background: var(--light);
            border-radius: 12px;
        }
        
        .detail-label {
            font-size: 12px;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
        }
        
        .view-details-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            margin-top: 20px;
            transition: all 0.3s ease;
        }
        
        .view-details-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.3);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
        }
        
        .empty-icon {
            font-size: 80px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .empty-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }
        
        .empty-description {
            color: var(--gray);
            margin-bottom: 30px;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .order-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 16px 32px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <h1 class="page-title">My Orders</h1>
            <a href="home.php" class="back-btn">
                <span>←</span>
                <span>Back to Dashboard</span>
            </a>
        </div>
        
        <?php if ($orders_result->num_rows > 0): ?>
            <?php while ($order = $orders_result->fetch_assoc()): 
                // Map status to CSS class
                $status_class = match(strtolower($order['status'])) {
                    'pending' => 'status-pending',
                    'preparing' => 'status-preparing',
                    'ready' => 'status-ready',
                    'served' => 'status-served',
                    default => 'status-pending'
                };
            ?>
            <div class="order-card">
                <div class="order-header">
                    <div class="order-info">
                        <h3>Order #<?php echo $order['order_id']; ?></h3>
                        <small>Placed on <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></small>
                    </div>
                    <div class="status-badge <?php echo $status_class; ?>">
                        <?php echo ucfirst($order['status']); ?>
                    </div>
                </div>
                
                <div class="order-details">
                    <div class="detail-item">
                        <div class="detail-label">Total Amount</div>
                        <div class="detail-value">$<?php echo number_format($order['total_amount'], 2); ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">Order ID</div>
                        <div class="detail-value">#<?php echo $order['order_id']; ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">Status</div>
                        <div class="detail-value"><?php echo ucfirst($order['status']); ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">Table</div>
                        <div class="detail-value"><?php echo $order['table_number']; ?></div>
                    </div>
                </div>
                
                <a href="#" class="view-details-btn">
                    <span>View Order Details</span>
                    <span>→</span>
                </a>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">📦</div>
                <h2 class="empty-title">No Orders Yet</h2>
                <p class="empty-description">
                    You haven't placed any orders yet. Browse our menu and place your first order to get started!
                </p>
                <a href="menu.php" class="order-btn">
                    <span>Browse Menu</span>
                    <span>→</span>
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Add animations
        document.addEventListener('DOMContentLoaded', function() {
            const orderCards = document.querySelectorAll('.order-card');
            orderCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>
<?php $con->close(); ?>
<?php
session_start();  
// Set default session data for testing
// if (!isset($_SESSION['user_id'])) {
//     $_SESSION['user_id'] = 1;
//     $_SESSION['user_name'] = 'John Customer';
//     $_SESSION['role'] = 'customer';
//     $_SESSION['table_id'] = 1;
//     $_SESSION['table_number'] = 'T-05';
//     $_SESSION['branch_id'] = 1;
// }
if(!isset($_SESSION['table_id']) && isset($_GET['table_id'])){
$_SESSION['table_id'] = $_GET['table_id']; 
}// Ensure table_id is set for testing
// Connect to DB
$con = new mysqli('localhost', 'root', 'Dq1w2e3r4', 'qresto_db');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Qresto</title>
    <style>
        :root {
            --primary: #4F46E5;
            --primary-dark: #4338CA;
            --secondary: #10B981;
            --danger: #EF4444;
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 30px 0;
            margin-bottom: 40px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 32px;
            font-weight: 800;
            color: white;
            text-decoration: none;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
            color: white;
        }
        
        .user-avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 600;
            color: var(--primary);
        }
        
        /* Welcome Card */
        .welcome-card {
            background: white;
            border-radius: 24px;
            padding: 40px;
            margin-bottom: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
        }
        
        .welcome-title {
            font-size: 36px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }
        
        .welcome-subtitle {
            font-size: 18px;
            color: var(--gray);
            margin-bottom: 30px;
        }
        
        .table-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 50px;
            font-weight: 600;
            margin-top: 10px;
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        
        .dashboard-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            text-decoration: none;
            color: var(--dark);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        .dashboard-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.12);
            border-color: var(--primary);
        }
        
        .card-icon {
            font-size: 48px;
            margin-bottom: 20px;
            color: var(--primary);
        }
        
        .card-title {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .card-description {
            color: var(--gray);
            line-height: 1.6;
            margin-bottom: 20px;
            flex-grow: 1;
        }
        
        .card-cta {
            color: var(--primary);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: auto;
        }
        
        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 40px;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 20px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary);
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 14px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <a href="home.php" class="logo">
                <span style="font-size: 40px;">🍽️</span>
                <span>Qresto</span>
            </a>
            
            <div class="user-info">
                <div style="text-align: right;">
                    <div style="font-weight: 600; font-size: 18px;"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                    <div style="font-size: 14px; opacity: 0.9;">Customer</div>
                </div>
                <div class="user-avatar">
                    <a href="profile.php"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></a>
                </div>
            </div>
        </div>
        
        <!-- Welcome Card -->
        <div class="welcome-card">
            <h1 class="welcome-title">Welcome back, <?php echo explode(' ', $_SESSION['user_name'])[0]; ?>! 👋</h1>
            <p class="welcome-subtitle">Ready to explore our delicious menu and place your order?</p>
            
            <div class="table-badge">
                <span>📍</span>
                <span>Table <?php if(isset($_SESSION['table_number'])) echo $_SESSION['table_number']; ?></span>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="stats-grid">
            <?php
            // Fetch stats from database
            $user_id = $_SESSION['user_id'];
            
            // Initialize stats
            $active_orders = 0;
            $total_spent = 0;
            $loyalty_points = 0;
            $reservations = 0;
                $user_id = intval($user_id);
            if ($con && !$con->connect_error) {
                // Check if 'order' table exists
                $table_check = $con->query("SHOW TABLES LIKE 'order'");
                if ($table_check->num_rows > 0) {
                      
                    // Get active orders from 'order' table
                    $order_query = "SELECT COUNT(*) as count FROM `order` WHERE user_id = $user_id AND status_id != 4"; // status_id 4 = served
                    $result = $con->query($order_query);
                    if ($result) $active_orders = $result->fetch_assoc()['count'];
                    
                    // Get total spent from 'order' table
                    $spent_query = "SELECT SUM(total_amount) as total FROM `order` WHERE user_id = $user_id";
                    $result = $con->query($spent_query);
                    if ($result) {
                        $total = $result->fetch_assoc()['total'];
                        $total_spent = $total ? number_format($total, 2) : '0.00';
                        // Calculate loyalty points (1 point per $10)
                        $loyalty_points = floor(($total ?: 0) / 10);
                    }
                }
                
                // Check if 'reservation' table exists
                $table_check = $con->query("SHOW TABLES LIKE 'reservation'");
                if ($table_check->num_rows > 0) {
                    // Get reservations
                    $res_query = "SELECT COUNT(*) as count FROM reservation WHERE user_id = $user_id";
                    $result = $con->query($res_query);
                    if ($result) $reservations = $result->fetch_assoc()['count'];
                }
            }
            ?>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $active_orders; ?></div>
                <div class="stat-label">Active Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">$<?php echo $total_spent; ?></div>
                <div class="stat-label">Total Spent</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $loyalty_points; ?></div>
                <div class="stat-label">Loyalty Points</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $reservations; ?></div>
                <div class="stat-label">Reservations</div>
            </div>
        </div>
        
        <!-- Dashboard Grid -->
        <div class="dashboard-grid">
            <a href="../customer/menu.php" class="dashboard-card">
                <div class="card-icon">📱</div>
                <h3 class="card-title">Browse Menu</h3>
                <p class="card-description">Explore our delicious dishes, appetizers, desserts, and drinks with detailed descriptions and images.</p>
                <div class="card-cta">
                    <span>Start Ordering</span>
                    <span>→</span>
                </div>
            </a>
            
            <a href="cart.php" class="dashboard-card">
                <div class="card-icon">🛒</div>
                <h3 class="card-title">My Cart</h3>
                <p class="card-description">Review your selected items, adjust quantities, and proceed to checkout when ready.</p>
                <div class="card-cta">
                    <span>View Cart</span>
                    <span>→</span>
                </div>
            </a>
            
            <a href="order_status.php" class="dashboard-card">
                <div class="card-icon">📊</div>
                <h3 class="card-title">Track Orders</h3>
                <p class="card-description">Monitor your order status in real-time from kitchen preparation to table delivery.</p>
                <div class="card-cta">
                    <span>Track Now</span>
                    <span>→</span>
                </div>
            </a>
            
            <a href="bill.php" class="dashboard-card">
                <div class="card-icon">💰</div>
                <h3 class="card-title">Pay Bill</h3>
                <p class="card-description">View your current bill, add tips, and make secure payments directly from your table.</p>
                <div class="card-cta">
                    <span>View Bill</span>
                    <span>→</span>
                </div>
            </a>
            
            <a href="profile.php" class="dashboard-card">
                <div class="card-icon">👤</div>
                <h3 class="card-title">My Profile</h3>
                <p class="card-description">Manage your account details, preferences, and saved payment methods.</p>
                <div class="card-cta">
                    <span>Edit Profile</span>
                    <span>→</span>
                </div>
            </a>
            
            <a href="loyalty.php" class="dashboard-card">
                <div class="card-icon">⭐</div>
                <h3 class="card-title">Loyalty Rewards</h3>
                <p class="card-description">Earn points with every order and redeem them for exclusive discounts and rewards.</p>
                <div class="card-cta">
                    <span>View Rewards</span>
                    <span>→</span>
                </div>
            </a>
        </div>
    </div>
    
    <script>
        // Add interactive animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate cards on load
            const cards = document.querySelectorAll('.dashboard-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
            
            // Add hover effects
            cards.forEach(card => {
                card.addEventListener('mouseenter', () => {
                    card.style.transform = 'translateY(-10px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', () => {
                    card.style.transform = 'translateY(0) scale(1)';
                });
            });
        });
    </script>
</body>
</html>
<?php if (isset($con)) $con->close(); ?>
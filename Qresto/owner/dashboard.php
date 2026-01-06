<?php 
include_once "../system/auth.php";
require_owner();
include_once "../system/utils.php";
include_once "../system/owner.php";
$context = load_owner_branch_context($_SESSION['user_id']);

if (!$context) {
    die("No venue or branch assigned to this owner.");
}

$_SESSION['venue_id']  = $context['venue_id'];
$_SESSION['branch_id'] = $context['branch_id'];
$_SESSION['branch_name'] = $context['branch_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard - Qresto</title>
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
        
        .logout-btn {
            background: var(--danger);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .logout-btn:hover {
            background: #DC2626;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(239, 68, 68, 0.3);
        }
        
        /* Welcome Section */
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
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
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
        
        /* Footer */
        .footer {
            text-align: center;
            color: white;
            margin-top: 60px;
            padding: 20px;
            opacity: 0.8;
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .dashboard-card {
            animation: fadeIn 0.6s ease;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <a href="dashboard.php" class="logo">
                <span style="font-size: 40px;">🍽️</span>
                <span>Qresto Admin</span>
            </a>
            
            <a href="../access/landing-page/login/logout.php" class="logout-btn">
                <span>🚪</span>
                <span>Logout</span>
            </a>
        </div>
        
        <!-- Welcome Card -->
        <div class="welcome-card">
           <h1 class="welcome-title">
    Welcome, <?= htmlspecialchars($_SESSION['branch_name']) ?> 👋
</h1>

            <p class="welcome-subtitle">Manage your restaurant, staff, menu, tables, reservations, and analytics from one dashboard.</p>
        </div>
        
        <!-- Dashboard Grid -->
        <div class="dashboard-grid">
            <a href="manage_menu.php" class="dashboard-card">
                <div class="card-icon">📋</div>
                <h3 class="card-title">Menu Management</h3>
                <p class="card-description">Edit menu items, prices, descriptions, and availability for your restaurant.</p>
                <div class="card-cta">
                    <span>Manage Menu</span>
                    <span>→</span>
                </div>
            </a>
            
            <a href="manage_categories.php" class="dashboard-card">
                <div class="card-icon">🏷️</div>
                <h3 class="card-title">Categories</h3>
                <p class="card-description">Add or edit item categories to organize your menu effectively.</p>
                <div class="card-cta">
                    <span>Manage Categories</span>
                    <span>→</span>
                </div>
            </a>
            
            <a href="manage_tables.php" class="dashboard-card">
                <div class="card-icon">🪑</div>
                <h3 class="card-title">Tables</h3>
                <p class="card-description">Manage restaurant tables and generate QR codes for customer ordering.</p>
                <div class="card-cta">
                    <span>Manage Tables</span>
                    <span>→</span>
                </div>
            </a>
            
            <a href="manage_reservation.php" class="dashboard-card">
                <div class="card-icon">📅</div>
                <h3 class="card-title">Reservations</h3>
                <p class="card-description">View and manage customer reservations and seating arrangements.</p>
                <div class="card-cta">
                    <span>View Reservations</span>
                    <span>→</span>
                </div>
            </a>
            
            <a href="manage_staff.php" class="dashboard-card">
                <div class="card-icon">👥</div>
                <h3 class="card-title">Staff Management</h3>
                <p class="card-description">Add or remove staff members and manage their roles and permissions.</p>
                <div class="card-cta">
                    <span>Manage Staff</span>
                    <span>→</span>
                </div>
            </a>
            
            <a href="loyalty_settings.php" class="dashboard-card">
                <div class="card-icon">⭐</div>
                <h3 class="card-title">Loyalty Settings</h3>
                <p class="card-description">Configure loyalty points, promotions, and customer rewards program.</p>
                <div class="card-cta">
                    <span>Configure Loyalty</span>
                    <span>→</span>
                </div>
            </a>
            
            <a href="analytics.php" class="dashboard-card">
                <div class="card-icon">📊</div>
                <h3 class="card-title">Analytics</h3>
                <p class="card-description">View sales data, customer insights, and business performance metrics.</p>
                <div class="card-cta">
                    <span>View Analytics</span>
                    <span>→</span>
                </div>
            </a>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <small>&copy; <?php echo date("Y"); ?> Qresto - Restaurant Management System</small>
        </div>
    </div>
    
    <script>
        // Add animations
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.dashboard-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.animationDelay = (index * 0.1) + 's';
                
                setTimeout(() => {
                    card.style.animation = 'fadeIn 0.5s ease forwards';
                }, index * 100);
            });
        });
    </script>
</body>
</html>
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: home.php");
    exit();
}

// Connect to DB
$con = new mysqli('localhost', 'root', 'Dq1w2e3r4', 'qresto_db');

$user_id = $_SESSION['user_id'];

// Get user data
$user_query = "SELECT u.*, rt.name as role_name 
               FROM user u 
               LEFT JOIN role_type rt ON u.role_type_id = rt.role_type_id 
               WHERE u.user_id = $user_id";
$user_result = $con->query($user_query);
$user_data = $user_result->fetch_assoc();

// Get user stats
$stats_query = "SELECT 
                COUNT(*) as total_orders,
                SUM(total_amount) as total_spent,
                MAX(created_at) as last_order
                FROM `order` WHERE user_id = $user_id";
$stats_result = $con->query($stats_query);
$stats = $stats_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Qresto</title>
    <style>
        :root {
            --primary: #4F46E5;
            --primary-dark: #4338CA;
            --secondary: #10B981;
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
            max-width: 1200px;
            margin: 0 auto;
        }
        
        /* Header */
        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 30px 0;
            margin-bottom: 40px;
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
        
        .header-title {
            font-size: 36px;
            font-weight: 800;
            color: var(--dark);
        }
        
        /* Profile Card */
        .profile-card {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            margin-bottom: 40px;
        }
        
        .profile-banner {
            height: 200px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
        }
        
        .profile-avatar {
            position: absolute;
            bottom: -50px;
            left: 50px;
            width: 150px;
            height: 150px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 60px;
            font-weight: 700;
            color: var(--primary);
            border: 6px solid white;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .profile-info {
            padding: 70px 50px 50px;
        }
        
        .profile-name {
            font-size: 42px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 10px;
        }
        
        .profile-role {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 20px;
            background: var(--light);
            color: var(--primary);
            border-radius: 50px;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 30px;
        }
        
        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 40px 0;
        }
        
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border);
        }
        
        .stat-icon {
            font-size: 32px;
            margin-bottom: 15px;
            color: var(--primary);
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 14px;
        }
        
        /* Sections */
        .profile-sections {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        
        .section-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .info-grid {
            display: grid;
            gap: 20px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .info-label {
            color: var(--gray);
            font-weight: 500;
        }
        
        .info-value {
            font-weight: 600;
            color: var(--dark);
        }
        
        .edit-btn {
            padding: 8px 20px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .edit-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        /* Preferences */
        .preference-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 30px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 22px;
            width: 22px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: var(--primary);
        }
        
        input:checked + .slider:before {
            transform: translateX(30px);
        }
        
        /* Actions */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 40px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
            border: none;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.3);
        }
        
        .btn-outline {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        
        .btn-outline:hover {
            background: var(--light);
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: #EF4444;
            color: white;
            border: none;
        }
        
        .btn-danger:hover {
            background: #DC2626;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="profile-header">
            <a href="home.php" class="back-btn">
                <span>←</span>
                <span>Back to Dashboard</span>
            </a>
            
            <h1 class="header-title">My Profile</h1>
            
            <div style="width: 150px;"></div> <!-- Spacer -->
        </div>
        
        <!-- Profile Card -->
        <div class="profile-card">
            <div class="profile-banner"></div>
            
            <div class="profile-avatar">
                <?php echo strtoupper(substr($user_data['name'], 0, 1)); ?>
            </div>
            
            <div class="profile-info">
                <h1 class="profile-name"><?php echo htmlspecialchars($user_data['name']); ?></h1>
                
                <div class="profile-role">
                    <span>👤</span>
                    <span><?php echo ucfirst($user_data['role_name']); ?></span>
                </div>
                
                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">📊</div>
                        <div class="stat-value"><?php echo $stats['total_orders'] ?? 0; ?></div>
                        <div class="stat-label">Total Orders</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">💰</div>
                        <div class="stat-value">$<?php echo number_format($stats['total_spent'] ?? 0, 2); ?></div>
                        <div class="stat-label">Total Spent</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">⭐</div>
                        <div class="stat-value"><?php echo floor(($stats['total_spent'] ?? 0) / 10); ?></div>
                        <div class="stat-label">Loyalty Points</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">📅</div>
                        <div class="stat-value">
                            <?php echo $stats['last_order'] ? date('M j', strtotime($stats['last_order'])) : 'N/A'; ?>
                        </div>
                        <div class="stat-label">Last Order</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Profile Sections -->
        <div class="profile-sections">
            <!-- Personal Information -->
            <div class="section-card">
                <h2 class="section-title">
                    <span>👤</span>
                    <span>Personal Information</span>
                </h2>
                
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Full Name</span>
                        <span class="info-value"><?php echo htmlspecialchars($user_data['name']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Email Address</span>
                        <span class="info-value"><?php echo htmlspecialchars($user_data['email']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Phone Number</span>
                        <span class="info-value"><?php echo $user_data['phone'] ? htmlspecialchars($user_data['phone']) : 'Not set'; ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Date of Birth</span>
                        <span class="info-value"><?php echo $user_data['dateofbirth'] ? date('F j, Y', strtotime($user_data['dateofbirth'])) : 'Not set'; ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Account Type</span>
                        <span class="info-value"><?php echo ucfirst($user_data['role_name']); ?></span>
                    </div>
                </div>
                
                <button class="edit-btn" style="margin-top: 20px;" onclick="editPersonalInfo()">
                    Edit Information
                </button>
            </div>
            
            <!-- Account Settings -->
            <div class="section-card">
                <h2 class="section-title">
                    <span>⚙️</span>
                    <span>Account Settings</span>
                </h2>
                
                <div class="info-grid">
                    <div class="preference-item">
                        <div>
                            <div style="font-weight: 600; margin-bottom: 5px;">Email Notifications</div>
                            <div style="font-size: 14px; color: var(--gray);">Receive order updates via email</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <div class="preference-item">
                        <div>
                            <div style="font-weight: 600; margin-bottom: 5px;">SMS Notifications</div>
                            <div style="font-size: 14px; color: var(--gray);">Receive order updates via SMS</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox">
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <div class="preference-item">
                        <div>
                            <div style="font-weight: 600; margin-bottom: 5px">Auto-Add Tips</div>
                            <div style="font-size: 14px; color: var(--gray);">Automatically add 15% tip to bills</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <div class="preference-item">
                        <div>
                            <div style="font-weight: 600; margin-bottom: 5px;">Dietary Preferences</div>
                            <div style="font-size: 14px; color: var(--gray);">Show vegetarian options first</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" >
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="home.php" class="action-btn btn-outline">
                <span>←</span>
                <span>Back to Home</span>
            </a>
            
            <a class="action-btn btn-primary" href="/access/landing-page/forgotPass/forgot-pass.html">
                <span>🔒</span>
                <span>Change Password</span>
            </a>
            <button class="action-btn btn-outline" onclick="updatePaymentMethods()">
                <span>💳</span>
                <span>Payment Methods</span>
            </button>
            
            <a class="action-btn btn-danger" href="../access/landing-page/login/logout.php">
                <span>🚪</span>
                <span>Log Out</span>
            </a>
        </div>
    </div>
    
    <script>
        function editPersonalInfo() {
            alert('Profile editing feature is currently under development.\nContact restaurant staff to update your information.');
        }
        
        function changePassword() {
            const newPassword = prompt('Enter new password:');
            if (newPassword && newPassword.length >= 6) {
                const confirmPassword = prompt('Confirm new password:');
                if (newPassword === confirmPassword) {
                    alert('✅ Password changed successfully!');
                } else {
                    alert('❌ Passwords do not match.');
                }
            } else if (newPassword) {
                alert('❌ Password must be at least 6 characters.');
            }
        }
        
        function updatePaymentMethods() {
            alert('Payment methods management is coming soon!');
        }
        
        function logout() {
            if (confirm('Are you sure you want to log out?')) {
                window.location.href = '/Qresto/logout.php';
            }
        }
        
        // Add animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate profile card
            const profileCard = document.querySelector('.profile-card');
            profileCard.style.opacity = '0';
            profileCard.style.transform = 'translateY(30px)';
            
            setTimeout(() => {
                profileCard.style.transition = 'all 0.8s ease';
                profileCard.style.opacity = '1';
                profileCard.style.transform = 'translateY(0)';
            }, 100);
            
            // Animate section cards
            const sectionCards = document.querySelectorAll('.section-card');
            sectionCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 300 + (index * 100));
            });
            
            // Animate stats
            const stats = document.querySelectorAll('.stat-value');
            stats.forEach((stat, index) => {
                const originalText = stat.textContent;
                stat.textContent = '0';
                
                setTimeout(() => {
                    let counter = 0;
                    const target = parseFloat(originalText.replace(/[^0-9.]/g, '')) || 0;
                    const isCurrency = originalText.includes('$');
                    const increment = target / 30;
                    
                    const updateCounter = () => {
                        counter += increment;
                        if (counter < target) {
                            stat.textContent = isCurrency ? '$' + Math.round(counter).toLocaleString()
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: home.php");
    exit();
}

// Connect to DB
$con = new mysqli('localhost', 'root', 'Dq1w2e3r4', 'qresto_db');

$user_id = $_SESSION['user_id'];

// Calculate loyalty points from order history
$points_query = "SELECT SUM(total_amount) as total_spent FROM `order` WHERE user_id = $user_id";
$points_result = $con->query($points_query);
$spent_data = $points_result->fetch_assoc();
$total_spent = $spent_data['total_spent'] ?? 0;

// 1 point per $10 spent
$points = floor($total_spent / 10);
$next_reward = 100; // Points needed for next reward
$progress = ($points % $next_reward) / $next_reward * 100;

// Get recent orders for points history
$history_query = "SELECT order_id, total_amount, created_at FROM `order` 
                  WHERE user_id = $user_id 
                  ORDER BY created_at DESC 
                  LIMIT 5";
$history_result = $con->query($history_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loyalty Rewards - Qresto</title>
    <style>
        :root {
            --primary: #4F46E5;
            --primary-dark: #4338CA;
            --secondary: #10B981;
            --gold: #F59E0B;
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
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            padding: 20px;
            color: white;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        /* Header */
        .loyalty-header {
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
            background: rgba(255, 255, 255, 0.1);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .header-title {
            font-size: 32px;
            font-weight: 800;
            text-align: center;
        }
        
        /* Points Card */
        .points-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 50px;
            margin-bottom: 40px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .points-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #F59E0B, #FBBF24, #FCD34D);
        }
        
        .points-display {
            font-size: 120px;
            font-weight: 800;
            background: linear-gradient(135deg, #F59E0B 0%, #FBBF24 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 20px 0;
            line-height: 1;
        }
        
        .points-label {
            font-size: 18px;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 30px;
        }
        
        /* Progress Bar */
        .progress-container {
            max-width: 600px;
            margin: 30px auto;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .progress-bar {
            height: 12px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 6px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #F59E0B, #FBBF24);
            border-radius: 6px;
            width: <?php echo $progress; ?>%;
            transition: width 1s ease;
        }
        
        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 40px 0;
        }
        
        .stat-item {
            background: rgba(255, 255, 255, 0.05);
            padding: 25px;
            border-radius: 16px;
            text-align: center;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--gold);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
        }
        
        /* Rewards */
        .rewards-section {
            margin: 60px 0;
        }
        
        .section-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .rewards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .reward-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }
        
        .reward-card:hover {
            transform: translateY(-10px);
            background: rgba(255, 255, 255, 0.15);
            border-color: var(--gold);
        }
        
        .reward-icon {
            font-size: 48px;
            margin-bottom: 20px;
            color: var(--gold);
        }
        
        .reward-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .reward-description {
            color: rgba(255, 255, 255, 0.7);
            line-height: 1.6;
            margin-bottom: 20px;
            font-size: 15px;
        }
        
        .reward-points {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: rgba(245, 158, 11, 0.2);
            color: var(--gold);
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
        }
        
        .redeem-btn {
            display: block;
            width: 100%;
            padding: 14px;
            background: var(--gold);
            color: var(--dark);
            border: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            margin-top: 20px;
            transition: all 0.3s ease;
        }
        
        .redeem-btn:hover:not(:disabled) {
            background: #FBBF24;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(245, 158, 11, 0.3);
        }
        
        .redeem-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* History */
        .history-section {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            margin-top: 40px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .history-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .history-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .history-item:last-child {
            border-bottom: none;
        }
        
        .history-info h4 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .history-date {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.6);
        }
        
        .history-points {
            text-align: right;
        }
        
        .points-earned {
            font-size: 18px;
            font-weight: 700;
            color: var(--gold);
        }
        
        .order-amount {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.6);
        }
        
        /* Tier Badge */
        .tier-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 20px;
            background: rgba(245, 158, 11, 0.2);
            border: 2px solid var(--gold);
            border-radius: 50px;
            margin-top: 20px;
        }
        
        .tier-icon {
            font-size: 20px;
            color: var(--gold);
        }
        
        .tier-name {
            font-weight: 600;
            color: var(--gold);
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="loyalty-header">
            <a href="home.php" class="back-btn">
                <span>←</span>
                <span>Back to Dashboard</span>
            </a>
            
            <h1 class="header-title">Loyalty Rewards</h1>
            
            <div class="tier-badge">
                <span class="tier-icon">⭐</span>
                <span class="tier-name">Silver Member</span>
            </div>
        </div>
        
        <!-- Points Card -->
        <div class="points-card">
            <div class="points-display"><?php echo $points; ?></div>
            <div class="points-label">LOYALTY POINTS EARNED</div>
            
            <div class="progress-container">
                <div class="progress-label">
                    <span>Current: <?php echo $points % $next_reward; ?> points</span>
                    <span>Next Reward: <?php echo $next_reward; ?> points</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill"></div>
                </div>
            </div>
            
            <div style="margin-top: 30px; font-size: 16px; color: rgba(255, 255, 255, 0.7);">
                <?php echo $next_reward - ($points % $next_reward); ?> more points until your next reward!
            </div>
        </div>
        
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-value">$<?php echo number_format($total_spent, 2); ?></div>
                <div class="stat-label">Total Spent</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo floor($total_spent / 10); ?></div>
                <div class="stat-label">Points Earned</div>
            </div>
            <div class="stat-item">
                <div class="stat-value">0</div>
                <div class="stat-label">Rewards Claimed</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo $points >= 500 ? 'Gold' : ($points >= 200 ? 'Silver' : 'Bronze'); ?></div>
                <div class="stat-label">Current Tier</div>
            </div>
        </div>
        
        <!-- Rewards -->
        <div class="rewards-section">
            <h2 class="section-title">Available Rewards</h2>
            
            <div class="rewards-grid">
                <!-- Reward 1 -->
                <div class="reward-card">
                    <div class="reward-icon">🥗</div>
                    <h3 class="reward-title">Free Appetizer</h3>
                    <p class="reward-description">Redeem for any appetizer from our menu. Perfect way to start your meal!</p>
                    <div class="reward-points">
                        <span>⭐</span>
                        <span>100 Points</span>
                    </div>
                    <button class="redeem-btn" onclick="redeemReward(100, 'Free Appetizer')" <?php echo $points >= 100 ? '' : 'disabled'; ?>>
                        <?php echo $points >= 100 ? 'Redeem Now' : 'Need ' . (100 - $points) . ' more points'; ?>
                    </button>
                </div>
                
                <!-- Reward 2 -->
                <div class="reward-card">
                    <div class="reward-icon">🎂</div>
                    <h3 class="reward-title">Free Dessert</h3>
                    <p class="reward-description">Indulge in any dessert of your choice. The perfect sweet ending!</p>
                    <div class="reward-points">
                        <span>⭐</span>
                        <span>150 Points</span>
                    </div>
                    <button class="redeem-btn" onclick="redeemReward(150, 'Free Dessert')" <?php echo $points >= 150 ? '' : 'disabled'; ?>>
                        <?php echo $points >= 150 ? 'Redeem Now' : 'Need ' . (150 - $points) . ' more points'; ?>
                    </button>
                </div>
                
                <!-- Reward 3 -->
                <div class="reward-card">
                    <div class="reward-icon">💰</div>
                    <h3 class="reward-title">15% Discount</h3>
                    <p class="reward-description">Get 15% off your entire bill. Great for your next visit!</p>
                    <div class="reward-points">
                        <span>⭐</span>
                        <span>250 Points</span>
                    </div>
                    <button class="redeem-btn" onclick="redeemReward(250, '15% Discount')" <?php echo $points >= 250 ? '' : 'disabled'; ?>>
                        <?php echo $points >= 250 ? 'Redeem Now' : 'Need ' . (250 - $points) . ' more points'; ?>
                    </button>
                </div>
                
                <!-- Reward 4 -->
                <div class="reward-card">
                    <div class="reward-icon">🥂</div>
                    <h3 class="reward-title">Free Drink</h3>
                    <p class="reward-description">Enjoy any non-alcoholic beverage on us. Stay refreshed!</p>
                    <div class="reward-points">
                        <span>⭐</span>
                        <span>80 Points</span>
                    </div>
                    <button class="redeem-btn" onclick="redeemReward(80, 'Free Drink')" <?php echo $points >= 80 ? '' : 'disabled'; ?>>
                        <?php echo $points >= 80 ? 'Redeem Now' : 'Need ' . (80 - $points) . ' more points'; ?>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Points History -->
        <div class="history-section">
            <h2 class="history-title">
                <span>📊</span>
                <span>Points History</span>
            </h2>
            
            <?php if ($history_result->num_rows > 0): ?>
                <?php while ($order = $history_result->fetch_assoc()): 
                    $order_points = floor($order['total_amount'] / 10);
                ?>
                <div class="history-item">
                    <div class="history-info">
                        <h4>Order #<?php echo $order['order_id']; ?></h4>
                        <div class="history-date"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></div>
                    </div>
                    <div class="history-points">
                        <div class="points-earned">+<?php echo $order_points; ?> points</div>
                        <div class="order-amount">$<?php echo number_format($order['total_amount'], 2); ?> spent</div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 40px 20px; color: rgba(255, 255, 255, 0.6);">
                    <div style="font-size: 48px; margin-bottom: 20px;">📊</div>
                    <p>No order history yet</p>
                    <p style="font-size: 14px; margin-top: 10px;">Place your first order to start earning points!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function redeemReward(pointsNeeded, rewardName) {
            if (confirm(`Redeem ${pointsNeeded} points for ${rewardName}?`)) {
                // Show loading state
                const btn = event.target;
                const originalText = btn.innerHTML;
                btn.innerHTML = 'Processing...';
                btn.disabled = true;
                
                // Simulate API call
                setTimeout(() => {
                    alert(`✅ ${rewardName} has been claimed!\nYour reward will be applied on your next visit.`);
                    btn.innerHTML = originalText;
                    btn.disabled = true;
                    btn.innerHTML = 'Redeemed!';
                    btn.style.background = '#10B981';
                }, 1000);
            }
        }
        
        // Animate progress bar
        document.addEventListener('DOMContentLoaded', function() {
            const progressFill = document.querySelector('.progress-fill');
            const computedStyle = getComputedStyle(progressFill);
            const width = parseFloat(computedStyle.width);
            
            progressFill.style.width = '0';
            setTimeout(() => {
                progressFill.style.transition = 'width 2s ease';
                progressFill.style.width = width + '%';
            }, 500);
            
            // Animate reward cards
            const cards = document.querySelectorAll('.reward-card');
            cards.forEach((card, index) => {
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
<?php if (isset($con)) $con->close(); ?>
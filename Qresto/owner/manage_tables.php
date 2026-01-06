<?php
include_once("../system/auth.php");
require_owner();
include_once("../system/owner.php");
include_once("../system/utils.php");
$context = load_owner_branch_context($_SESSION['user_id']);

if (!$context) {
    die("No venue or branch assigned to this owner.");
}

$_SESSION['venue_id']  = $context['venue_id'];
$_SESSION['branch_id'] = $context['branch_id'];
$_SESSION['branch_name'] = $context['branch_name'];
$venue_id = $_SESSION['venue_id'];
$branch_id = $_SESSION['branch_id'];

if($_SERVER['REQUEST_METHOD']=="POST" && isset($_POST['add_table'])){
$code=clean($_POST['table_code']);
$capacity=intval($_POST['capacity']);
if($code&&$capacity>0){
    add_table($branch_id,$code,$capacity);
    set_flash("Table added successfully");
    redirect("manage_tables.php");
}
}
$tables=get_tables($branch_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tables - Qresto</title>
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
            margin-bottom: 30px;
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
        
        .back-btn {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }
        
        .back-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }
        
        /* Main Card */
        .main-card {
            background: white;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Flash Message */
        .flash-message {
            background: var(--secondary);
            color: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            font-weight: 600;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        /* Add Table Form */
        .add-form {
            background: var(--light);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 40px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 2fr 2fr 1fr;
            gap: 15px;
            align-items: end;
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-input {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 16px;
            height: 46px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(79, 70, 229, 0.3);
        }
        
        /* Tables Grid */
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .table-card {
            background: white;
            border: 2px solid var(--border);
            border-radius: 16px;
            padding: 25px;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .table-card:hover {
            border-color: var(--primary);
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .table-name {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
        }
        
        .table-badge {
            background: var(--primary);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .table-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .detail-item {
            text-align: center;
            padding: 10px;
            background: var(--light);
            border-radius: 10px;
        }
        
        .detail-label {
            font-size: 12px;
            color: var(--gray);
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .table-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-secondary {
            background: var(--light);
            color: var(--dark);
            border: 1px solid var(--border);
            flex: 1;
            text-align: center;
            padding: 10px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .btn-secondary:hover {
            background: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
            grid-column: 1 / -1;
        }
        
        .empty-state h3 {
            margin-bottom: 10px;
            color: var(--dark);
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <a href="dashboard.php" class="back-btn">
                ← Back to Dashboard
            </a>
            <a href="dashboard.php" class="logo">
                <span style="font-size: 40px;">🪑</span>
                <span>Qresto Tables</span>
            </a>
        </div>
        
        <!-- Main Card -->
        <div class="main-card">
            <div class="card-header">
                <span>📋</span>
                <span>Tables Management</span>
            </div>
            
            <?php if(isset($_SESSION['flash'])): ?>
                <div class="flash-message">
                    <?php 
                    echo htmlspecialchars($_SESSION['flash']);
                    unset($_SESSION['flash']);
                    ?>
                </div>
            <?php endif; ?>
            
            <!-- Add Table Form -->
            <div class="add-form">
                <h3 style="margin-bottom: 20px; color: var(--dark); font-size: 20px;">
                    <span>➕</span>
                    <span>Add New Table</span>
                </h3>
                <form method="POST" class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Table Code</label>
                        <input type="text" name="table_code" class="form-input" 
                               placeholder="Ex: T-01, T-02" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Capacity</label>
                        <input type="number" name="capacity" class="form-input" 
                               placeholder="Number of seats" min="1" required>
                    </div>
                    <div class="form-group">
                        <button name="add_table" class="btn btn-primary">
                            <span>➕</span>
                            <span>Add Table</span>
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Tables Grid -->
            <h3 style="font-size: 22px; font-weight: 600; color: var(--dark); margin-top: 40px; margin-bottom: 20px;">
                <span>📊</span>
                <span>Existing Tables</span>
            </h3>
            
            <?php if($tables && $tables->num_rows > 0): ?>
            <div class="tables-grid">
                <?php while($t = $tables->fetch_assoc()): ?>
                <div class="table-card">
                    <div class="table-header">
                        <div class="table-name"><?= htmlspecialchars($t['table_number']); ?></div>
                        <div class="table-badge">Table</div>
                    </div>
                    
                    <div class="table-details">
                        <div class="detail-item">
                            <div class="detail-label">Capacity</div>
                            <div class="detail-value"><?= $t['capacity']; ?> seats</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Status</div>
                            <div class="detail-value" style="color: var(--secondary);">Available</div>
                        </div>
                    </div>
                    
                    <div class="table-actions">
                        <a href="generate_qr.php?table_id=<?= $t['table_id'] ?>" 
                           class="btn-secondary">
                            <span>📱</span>
                            <span>Generate QR</span>
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
                <div class="empty-state">
                    <h3>🪑 No Tables Found</h3>
                    <p>Add your first table using the form above.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Add animations for table cards
        document.addEventListener('DOMContentLoaded', function() {
            const tableCards = document.querySelectorAll('.table-card');
            tableCards.forEach((card, index) => {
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
<?php
// ============================================
// SCAN TABLE QR - WITH PROPER AUTHENTICATION
// ============================================

session_start();

// Database connection
$con = mysqli_connect('localhost', 'root', 'Dq1w2e3r4', 'qresto_db');
if (!$con) {
    die("Database connection failed!");
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if user is waiter
$query = "SELECT u.*, rt.name as role_name FROM user u JOIN role_type rt ON u.role_type_id = rt.role_type_id WHERE u.user_id = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user || $user['role_name'] !== 'waiter') {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Access Denied</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 50px; text-align: center; }
            .error-box { background: #ffebee; padding: 30px; border-radius: 10px; max-width: 500px; margin: 0 auto; }
        </style>
    </head>
    <body>
        <div class="error-box">
            <h2>⛔ Access Denied</h2>
            <p>Only waiters can access this page.</p>
            <p><a href="../login.php">Login as Waiter</a> | <a href="dashboard.php">Go to Dashboard</a></p>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Get waiter's tables
$tables_query = "SELECT rt.*, b.name as branch_name
                 FROM restaurant_table rt 
                 JOIN branch b ON rt.venue_id = b.branch_id 
                 WHERE rt.is_active = 1 
                 ORDER BY rt.table_number";
$tables_result = mysqli_query($con, $tables_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan Table QR - Qresto</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #667eea;
        }
        
        .back-btn {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
        }
        
        .scanner-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .scanner-box {
            max-width: 500px;
            margin: 0 auto;
            padding: 20px;
            border: 2px dashed #667eea;
            border-radius: 10px;
            background: #f8f9fa;
        }
        
        .manual-entry {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
        }
        
        .form-group input:focus, .form-group select:focus {
            border-color: #667eea;
            outline: none;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .table-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .table-card:hover {
            transform: translateY(-5px);
        }
        
        .table-card h3 {
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .table-info {
            margin: 15px 0;
            color: #666;
        }
        
        .qr-code {
            text-align: center;
            margin: 15px 0;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .table-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn-sm {
            padding: 8px 15px;
            font-size: 14px;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .tables-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-qrcode"></i> Scan Table QR Code</h1>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <!-- QR Scanner Section -->
        <div class="scanner-section">
            <h2><i class="fas fa-camera"></i> Scan QR Code</h2>
            <p>Point your camera at the table's QR code to scan it</p>
            
            <div class="scanner-box">
                <div id="qr-reader" style="width: 100%;"></div>
                <p style="margin-top: 15px; color: #666; font-size: 14px;">
                    <i class="fas fa-info-circle"></i> Allow camera access to scan QR codes
                </p>
            </div>
            
            <script src="https://unpkg.com/html5-qrcode"></script>
            <script>
                function onScanSuccess(decodedText, decodedResult) {
                    // QR code scanned successfully
                    alert("Table scanned: " + decodedText);
                    // Extract table ID from URL
                    const url = new URL(decodedText);
                    const tableId = url.searchParams.get('table');
                    if (tableId) {
                        window.location.href = `table_orders.php?table_id=${tableId}`;
                    }
                }
                
                // Initialize scanner
                const html5QrCode = new Html5Qrcode("qr-reader");
                html5QrCode.start(
                    { facingMode: "environment" },
                    {
                        fps: 10,
                        qrbox: { width: 250, height: 250 }
                    },
                    onScanSuccess
                );
            </script>
        </div>

        <!-- Manual Entry Section -->
        <div class="manual-entry">
            <h2><i class="fas fa-keyboard"></i> Manual Table Entry</h2>
            <p>Enter table details manually if QR scanning is not available</p>
            
            <form method="POST" action="table_orders.php">
                <div class="form-group">
                    <label for="table_id">Select Table:</label>
                    <select id="table_id" name="table_id" required>
                        <option value="">Choose a table...</option>
                        <?php while($table = mysqli_fetch_assoc($tables_result)): ?>
                        <option value="<?php echo $table['table_id']; ?>">
                            Table <?php echo htmlspecialchars($table['table_number']); ?> 
                            (<?php echo htmlspecialchars($table['branch_name']); ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn">
                    <i class="fas fa-arrow-right"></i> Go to Table
                </button>
            </form>
        </div>

        <!-- Available Tables -->
        <div class="manual-entry">
            <h2><i class="fas fa-list"></i> Available Tables</h2>
            <p>Select a table directly from the list below</p>
            
            <?php
            // Reset pointer
            mysqli_data_seek($tables_result, 0);
            ?>
            
            <div class="tables-grid">
                <?php while($table = mysqli_fetch_assoc($tables_result)): ?>
                <div class="table-card">
                    <h3>Table <?php echo htmlspecialchars($table['table_number']); ?></h3>
                    <div class="table-info">
                        <p><i class="fas fa-store"></i> <?php echo htmlspecialchars($table['branch_name']); ?></p>
                        <p><i class="fas fa-users"></i> Capacity: <?php echo $table['capacity']; ?> persons</p>
                        <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($table['location_description'] ?? 'Main area'); ?></p>
                    </div>
                    
                   
                    
                    <div class="table-actions">
                        <a href="table_orders.php?table_id=<?php echo $table['table_id']; ?>" class="btn btn-sm">
                            <i class="fas fa-eye"></i> View Orders
                        </a>
                        <a href="table_orders.php?table_id=<?php echo $table['table_id']; ?>&action=new" class="btn btn-sm btn-success">
                            <i class="fas fa-plus"></i> New Order
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</body>
</html>

<?php
mysqli_close($con);
?>
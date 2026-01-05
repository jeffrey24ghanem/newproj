<?php
include_once("../system/auth.php");
require_owner();
include_once("../system/owner.php");
include_once("../system/utils.php");
include_once("../assets/qr/phpqrcode/phpqrcode.php");

$table_id=intval($_GET['table_id']??0);
$table=get_table($table_id);
if(!$table){
    set_flash("Table not found");
    redirect("manage_tables.php");
}
$qr_value="http://localhost/Qresto/qr_entry.php?table=".$table['table_id'];
$qr_file="../assets/qr/table_".$table['table_id'].".png";

QRcode::png($qr_value,$qr_file,QR_ECLEVEL_L,5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Table QR - Qresto</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .qr-container {
            background: white;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 500px;
            width: 100%;
        }
        
        .qr-header {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .table-info {
            background: var(--light);
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 30px;
        }
        
        .table-label {
            font-size: 16px;
            color: var(--gray);
            margin-bottom: 5px;
        }
        
        .table-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
        }
        
        .qr-image {
            width: 250px;
            height: 250px;
            border: 15px solid white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin: 20px auto;
            background: white;
        }
        
        .qr-image img {
            width: 100%;
            height: 100%;
            display: block;
        }
        
        .qr-instructions {
            background: var(--light);
            border-radius: 12px;
            padding: 20px;
            margin: 30px 0;
            text-align: left;
        }
        
        .qr-instructions h4 {
            color: var(--dark);
            margin-bottom: 10px;
            font-size: 18px;
        }
        
        .qr-instructions ul {
            padding-left: 20px;
            color: var(--gray);
        }
        
        .qr-instructions li {
            margin-bottom: 8px;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }
        
        .btn {
            padding: 12px 24px;
            border-radius: 12px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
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
        
        .btn-secondary {
            background: var(--light);
            color: var(--dark);
            border: 1px solid var(--border);
        }
        
        .btn-secondary:hover {
            background: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .download-btn {
            background: var(--secondary);
            color: white;
        }
        
        .download-btn:hover {
            background: #0DA675;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(16, 185, 129, 0.3);
        }
    </style>
</head>
<body>
    <div class="qr-container">
        <h1 class="qr-header">
            <span>📱</span>
            <span>Table QR Code</span>
        </h1>
        
        <div class="table-info">
            <div class="table-label">Table</div>
            <div class="table-value"><?= htmlspecialchars($table['table_number']) ?></div>
        </div>
        
        <div class="qr-image">
            <img src="<?= $qr_file . '?t=' . time(); ?>" alt="QR Code for Table <?= htmlspecialchars($table['table_number']) ?>">
        </div>
        
        <div class="qr-instructions">
            <h4>📋 How to use this QR code:</h4>
            <ul>
                <li>Print and place this QR code on the table</li>
                <li>Customers scan it with their phone camera</li>
                <li>They'll be directed to your restaurant menu</li>
                <li>Orders go directly to your kitchen system</li>
            </ul>
        </div>
        
        <div class="action-buttons">
            <a href="<?= $qr_file; ?>" download="QR_Table_<?= htmlspecialchars($table['table_number']) ?>.png" class="btn download-btn">
                <span>⬇️</span>
                <span>Download QR</span>
            </a>
            <a href="manage_tables.php" class="btn btn-secondary">
                <span>←</span>
                <span>Back to Tables</span>
            </a>
        </div>
    </div>
</body>
</html>
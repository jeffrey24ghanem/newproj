<?php
include_once("../system/auth.php");
require_owner();
include_once("../system/owner.php");
include_once("../system/utils.php");

$page_title = "Reservations Management";
$context = load_owner_branch_context($_SESSION['user_id']);

if (!$context) {
    die("No venue or branch assigned to this owner.");
}

$_SESSION['venue_id']  = $context['venue_id'];
$_SESSION['branch_id'] = $context['branch_id'];
$_SESSION['branch_name'] = $context['branch_name'];
$venue_id = $_SESSION['venue_id'];
$branch_id = $_SESSION['branch_id'];

if(isset($_GET['id'], $_GET['action'])){
    $res_id = intval($_GET['id']);
    $action = $_GET['action'];

    if(in_array($action, ['confirmed', 'cancelled'])){
        update_reservation_status($res_id, $action);
        set_flash("Reservation updated successfully");
        redirect("manage_reservation.php");
    }
}

$reservations = get_reservations_by_venue($branch_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservations - Qresto</title>

    <!-- SAME STYLE BLOCK AS TABLES PAGE -->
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
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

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
            gap: 10px;
            align-items: center;
        }

        .flash-message {
            background: var(--secondary);
            color: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            font-weight: 600;
        }

        .reservations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
        }

        .reservation-card {
            border: 2px solid var(--border);
            border-radius: 16px;
            padding: 25px;
            transition: all 0.3s ease;
        }

        .reservation-card:hover {
            border-color: var(--primary);
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
        }

        .res-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--dark);
        }

        .res-info {
            font-size: 14px;
            color: var(--gray);
            margin-bottom: 6px;
        }

        .badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            color: white;
        }

        .pending { background: var(--warning); }
        .confirmed { background: var(--secondary); }
        .cancelled { background: var(--danger); }

        .actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn {
            flex: 1;
            text-align: center;
            padding: 10px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-confirm {
            background: var(--primary);
            color: white;
        }

        .btn-cancel {
            background: var(--danger);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            opacity: 0.9;
        }

        .empty-state {
            text-align: center;
            padding: 60px;
            color: var(--gray);
        }
    </style>
</head>

<body>
<div class="container">

    <!-- Header -->
    <div class="header">
        <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
        <a href="dashboard.php" class="logo">📅 Qresto Reservations</a>
    </div>

    <!-- Main Card -->
    <div class="main-card">
        <div class="card-header">📋 Reservations Management</div>

        <?php if(isset($_SESSION['flash'])): ?>
            <div class="flash-message">
                <?= htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?>
            </div>
        <?php endif; ?>

        <?php if($reservations && $reservations->num_rows > 0): ?>
        <div class="reservations-grid">

            <?php while($res = $reservations->fetch_assoc()): ?>
                <div class="reservation-card">
                    <div class="res-title">
                        <?= htmlspecialchars($res['customer_name']); ?>
                    </div>

                    <div class="res-info">🪑 Table: <?= $res['table_number']; ?></div>
                    <div class="res-info">⏰ <?= date("d M Y H:i", strtotime($res['reservation_datetime'])); ?></div>

                    <div style="margin-top:10px;">
                        <span class="badge <?= $res['status']; ?>">
                            <?= ucfirst($res['status']); ?>
                        </span>
                    </div>

                    <?php if($res['status'] === 'pending'): ?>
                    <div class="actions">
                        <a href="?id=<?= $res['reservation_id']; ?>&action=confirmed" class="btn btn-confirm">Confirm</a>
                        <a href="?id=<?= $res['reservation_id']; ?>&action=cancelled" class="btn btn-cancel">Cancel</a>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>

        </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>No Reservations</h3>
                <p>Reservations will appear here once customers start booking 📅</p>
            </div>
        <?php endif; ?>

    </div>
</div>
</body>
</html>

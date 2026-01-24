<?php
require_once '../includes/functions.php';
requireLogin();

$save = getActiveSave();
if (!$save) {
    header('Location: club_selection.php');
    exit;
}

// Mock Financial Data (or fetch from DB if I had added the table, 
// for now relying on save table fields and some calculated metrics)
$wage_budget = $save['wage_budget'] > 0 ? $save['wage_budget'] : 2500000; // Default 2.5M
$transfer_budget = $save['transfer_budget'] > 0 ? $save['transfer_budget'] : 50000000; // Default 50M

// Calculate actual wage bill
// Calculate actual wage bill from Active Squad
$db = getDB();
$stmt = $db->prepare("SELECT wage FROM players WHERE save_id = ? AND is_active = 1");
$stmt->execute([$save['save_id']]);
$players_wages = $stmt->fetchAll(PDO::FETCH_COLUMN);

$current_wage_bill = 0;
foreach ($players_wages as $w) {
    if ($w) {
        $current_wage_bill += parseCurrency($w);
    }
}

// Fallback if no players (new save)
if ($current_wage_bill == 0) $current_wage_bill = 150000; // Minimal baseline

// Projections
$revenue = 120000000; // 120M
$expenses = $current_wage_bill * 52; // Annualized
$profit = $revenue - $expenses;
$ffp_status = $profit > 0 ? 'COMPLIANT' : 'AT RISK';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finance & FFP - <?= htmlspecialchars($save['club_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>

        <main class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1 class="page-title">Financial Stronghold</h1>
                    <p class="page-subtitle">FFP Compliance & Budget Management</p>
                </div>

                <div class="alert <?= $ffp_status == 'COMPLIANT' ? 'alert-success' : 'alert-error' ?>">
                    <strong>FFP STATUS: <?= $ffp_status ?></strong>
                    <span> Projected profit of <?= formatCurrency($profit) ?> this season.</span>
                </div>

                <div class="stats-grid grid-2 mb-4">
                    <div class="stat-card glass-panel">
                        <h3 class="stat-label">Wage Control</h3>
                        <div class="flex-between" style="margin-bottom: 8px;">
                            <span>Current Bill</span>
                            <span style="font-weight: 800;"><?= formatCurrency($current_wage_bill) ?> / wk</span>
                        </div>
                        <div class="flex-between" style="margin-bottom: 16px;">
                            <span>Budget</span>
                            <span style="font-weight: 800; color: var(--text-muted);"><?= formatCurrency($wage_budget) ?> / wk</span>
                        </div>
                        <div class="pot-bar">
                            <div class="pot-fill" style="width: <?= ($current_wage_bill / $wage_budget) * 100 ?>%; background: <?= ($current_wage_bill / $wage_budget) > 0.9 ? 'var(--danger)' : 'var(--success)' ?>;"></div>
                        </div>
                    </div>

                    <div class="stat-card glass-panel">
                        <h3 class="stat-label">Transfer War Chest</h3>
                         <div style="font-size: 2.5rem; font-weight: 900; color: var(--secondary-color); margin-bottom: 8px;">
                            <?= formatCurrency($transfer_budget) ?>
                         </div>
                         <div style="font-size: 0.8rem; color: var(--text-muted);">Available for immediate investment</div>
                    </div>
                </div>

                <!-- Breakdown Chart -->
                <div class="glass-panel" style="padding: 24px;">
                    <h3 class="stat-label">Revenue vs Expenses</h3>
                    <div style="height: 300px;">
                        <canvas id="financeChart"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        const ctx = document.getElementById('financeChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Match Results', 'Sponsorship', 'Broadcast', 'Player Wages', 'Operations'],
                datasets: [{
                    label: 'Financials',
                    data: [15000000, 45000000, 60000000, -<?= $expenses ?>, -10000000],
                    backgroundColor: [
                        '#10b981', '#10b981', '#10b981', '#ef4444', '#ef4444'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        grid: { color: 'rgba(255,255,255,0.05)' },
                        ticks: { color: '#94a3b8' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#94a3b8' }
                    }
                }
            }
        });
    </script>
</body>
</html>

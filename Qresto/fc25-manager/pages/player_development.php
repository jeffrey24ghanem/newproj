<?php
require_once '../includes/functions.php';
requireLogin();

$activeSave = getActiveSave();
if (!$activeSave) {
    header('Location: ../index.php');
    exit;
}

use FC25Manager\Player\DevelopmentService;
use FC25Manager\Player\PlayerRepository;

$devService = new DevelopmentService();
$playerRepo = new PlayerRepository();

// Get young prospects
$prospects = $devService->getYoungProspects($activeSave['save_id'], 20);

// Get active loans
$loans = $devService->getActiveLoans($activeSave['save_id']);

$pageTitle = 'Player Development';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .dev-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 24px;
            margin-top: 24px;
        }
        
        .dev-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 24px;
            transition: all 0.3s ease;
        }
        
        .dev-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 30px rgba(124, 58, 237, 0.3);
        }
        
        .player-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
        }
        
        .player-info h3 {
            font-size: 20px;
            font-weight: 700;
            color: white;
            margin: 0 0 4px 0;
        }
        
        .player-meta {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.6);
        }
        
        .rating-badge {
            font-size: 32px;
            font-weight: 900;
            background: linear-gradient(135deg, #7c3aed, #10b981);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .growth-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin: 16px 0;
        }
        
        .stat-item {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 8px;
            padding: 12px;
        }
        
        .stat-label {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.6);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }
        
        .stat-value {
            font-size: 18px;
            font-weight: 700;
            color: white;
        }
        
        .growth-bar {
            width: 100%;
            height: 8px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
            overflow: hidden;
            margin-top: 12px;
        }
        
        .growth-fill {
            height: 100%;
            background: linear-gradient(90deg, #7c3aed, #10b981);
            border-radius: 4px;
            transition: width 0.5s ease;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
            margin-top: 12px;
        }
        
        .status-rapid { background: linear-gradient(135deg, #10b981, #059669); color: white; }
        .status-developing { background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; }
        .status-improving { background: linear-gradient(135deg, #f59e0b, #d97706); color: white; }
        .status-peak { background: linear-gradient(135deg, #8b5cf6, #7c3aed); color: white; }
        .status-declining { background: linear-gradient(135deg, #ef4444, #dc2626); color: white; }
        
        .loan-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .loan-table th,
        .loan-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .loan-table th {
            background: rgba(124, 58, 237, 0.2);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.8);
        }
        
        .loan-table td {
            color: white;
        }
        
        @media (max-width: 768px) {
            .dev-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="dashboard">
        <div class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1>🎓 Player Development Tracker</h1>
                    <p>Monitor your young prospects and their growth potential</p>
                </div>
                
                <!-- Young Prospects Section -->
                <div style="margin-bottom: 40px;">
                    <h2 style="color: white; margin: 0 0 20px 0;">⭐ Top Young Prospects (Under 23)</h2>
                    
                    <?php if (empty($prospects)): ?>
                        <div class="empty-state">
                            <p>No young prospects found in your squad</p>
                        </div>
                    <?php else: ?>
                        <div class="dev-grid">
                            <?php foreach ($prospects as $player): 
                                $prediction = $devService->predictGrowth($player);
                                $training = $devService->suggestTrainingFocus($player);
                                $growthPercent = min(100, (($prediction['current_rating'] - 60) / 40) * 100);
                            ?>
                                <div class="dev-card">
                                    <div class="player-header">
                                        <div class="player-info">
                                            <h3><?= htmlspecialchars($player['player_name']) ?></h3>
                                            <div class="player-meta">
                                                <?= $player['position'] ?> • <?= $player['age'] ?> years old
                                            </div>
                                        </div>
                                        <div class="rating-badge"><?= $player['overall_rating'] ?></div>
                                    </div>
                                    
                                    <div class="growth-stats">
                                        <div class="stat-item">
                                            <div class="stat-label">Potential</div>
                                            <div class="stat-value"><?= $prediction['potential_rating'] ?></div>
                                        </div>
                                        <div class="stat-item">
                                            <div class="stat-label">Next Season</div>
                                            <div class="stat-value"><?= $prediction['predicted_next_season'] ?></div>
                                        </div>
                                        <div class="stat-item">
                                            <div class="stat-label">Peak Age</div>
                                            <div class="stat-value"><?= $prediction['peak_age'] ?></div>
                                        </div>
                                        <div class="stat-item">
                                            <div class="stat-label">Years to Peak</div>
                                            <div class="stat-value"><?= $prediction['years_to_peak'] ?></div>
                                        </div>
                                    </div>
                                    
                                    <div class="growth-bar">
                                        <div class="growth-fill" style="width: <?= $growthPercent ?>%"></div>
                                    </div>
                                    
                                    <div style="margin-top: 16px;">
                                        <div style="font-size: 13px; color: rgba(255, 255, 255, 0.7); margin-bottom: 8px;">
                                            <strong>Training Focus:</strong> <?= $training['recommended_focus'] ?>
                                        </div>
                                        <div style="font-size: 13px; color: rgba(255, 255, 255, 0.7);">
                                            <strong>Position Priority:</strong> <?= $training['position_priority'] ?>
                                        </div>
                                    </div>
                                    
                                    <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $prediction['status'])) ?>">
                                        <?= $prediction['status'] ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Active Loans Section -->
                <?php if (!empty($loans)): ?>
                    <div>
                        <h2 style="color: white; margin: 0 0 20px 0;">🔄 Active Loans</h2>
                        <div style="background: rgba(255, 255, 255, 0.05); border-radius: 16px; padding: 24px;">
                            <table class="loan-table">
                                <thead>
                                    <tr>
                                        <th>Player</th>
                                        <th>Position</th>
                                        <th>Loan Club</th>
                                        <th>End Date</th>
                                        <th>Apps</th>
                                        <th>Goals</th>
                                        <th>Assists</th>
                                        <th>Avg Rating</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($loans as $loan): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($loan['player_name']) ?></td>
                                            <td><?= $loan['position'] ?></td>
                                            <td><?= htmlspecialchars($loan['loan_club']) ?></td>
                                            <td><?= date('M d, Y', strtotime($loan['end_date'])) ?></td>
                                            <td><?= $loan['appearances'] ?></td>
                                            <td><?= $loan['goals'] ?></td>
                                            <td><?= $loan['assists'] ?></td>
                                            <td><?= $loan['avg_rating'] ? number_format($loan['avg_rating'], 2) : '-' ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>

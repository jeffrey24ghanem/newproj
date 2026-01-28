<?php
require_once '../includes/functions.php';
requireLogin();

$activeSave = getActiveSave();
if (!$activeSave) {
    header('Location: ../index.php');
    exit;
}

// Get player ID from URL
$playerId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$playerId) {
    header('Location: squad.php');
    exit;
}

// Initialize services
use FC25Manager\Player\PlayerRepository;
use FC25Manager\Analytics\PlayerAnalytics;

$playerRepo = new PlayerRepository();
$analytics = new PlayerAnalytics();

// Get player data
$player = $playerRepo->findById($playerId);

if (!$player || $player['save_id'] != $activeSave['save_id']) {
    header('Location: squad.php');
    exit;
}

// Get analytics data
$performanceTrend = $analytics->getPerformanceTrend($playerId, 10);
$formHistory = $analytics->getFormHistory($playerId);
$milestones = $analytics->getMilestones($playerId);

// Calculate per-game stats
$gamesPlayed = max($player['games_played'], 1);
$goalsPerGame = round($player['goals'] / $gamesPlayed, 2);
$assistsPerGame = round($player['assists'] / $gamesPlayed, 2);
$minutesPerGame = round(($player['minutes_played'] ?? $player['total_minutes'] ?? 0) / $gamesPlayed, 0);

$pageTitle = $player['player_name'] . ' - Player Profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/mobile.css">
    <link rel="stylesheet" href="../assets/css/responsive-tables.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .player-profile {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .profile-header {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.2), rgba(16, 185, 129, 0.2));
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 30px;
            animation: slideInDown 0.6s ease-out;
        }

        .player-avatar {
            position: relative;
            width: 150px;
            height: 150px;
            background: linear-gradient(135deg, #7c3aed, #10b981);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 40px rgba(124, 58, 237, 0.4);
        }

        .overall-badge {
            font-size: 48px;
            font-weight: 900;
            color: white;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .player-info {
            flex: 1;
        }

        .player-info h1 {
            font-size: 42px;
            font-weight: 900;
            margin: 0 0 10px 0;
            background: linear-gradient(135deg, #7c3aed, #10b981);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .player-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .player-meta span {
            background: rgba(255, 255, 255, 0.1);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
            animation: fadeInUp 0.6s ease-out 0.2s both;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(124, 58, 237, 0.5);
            box-shadow: 0 10px 30px rgba(124, 58, 237, 0.2);
        }

        .stat-label {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.6);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .stat-value {
            font-size: 36px;
            font-weight: 900;
            background: linear-gradient(135deg, #7c3aed, #10b981);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .chart-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            animation: fadeInUp 0.6s ease-out 0.4s both;
        }

        .chart-card h3 {
            font-size: 24px;
            font-weight: 700;
            margin: 0 0 20px 0;
            color: white;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        .milestones-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .milestone-card {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.2), rgba(16, 185, 129, 0.2));
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
        }

        .milestone-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(124, 58, 237, 0.3);
        }

        .milestone-icon {
            font-size: 40px;
        }

        .milestone-info h4 {
            margin: 0 0 5px 0;
            font-size: 18px;
            font-weight: 700;
        }

        .milestone-info p {
            margin: 0;
            font-size: 14px;
            color: rgba(255, 255, 255, 0.7);
        }

        .match-history-table {
            width: 100%;
            border-collapse: collapse;
        }

        .match-history-table th,
        .match-history-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .match-history-table th {
            background: rgba(124, 58, 237, 0.2);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 1px;
        }

        .match-history-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .rating-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 14px;
        }

        .rating-excellent {
            background: rgba(16, 185, 129, 0.3);
            color: #10b981;
            border: 1px solid #10b981;
        }

        .rating-good {
            background: rgba(124, 58, 237, 0.3);
            color: #7c3aed;
            border: 1px solid #7c3aed;
        }

        .rating-average {
            background: rgba(251, 191, 36, 0.3);
            color: #fbbf24;
            border: 1px solid #fbbf24;
        }

        .rating-poor {
            background: rgba(239, 68, 68, 0.3);
            color: #ef4444;
            border: 1px solid #ef4444;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.1);
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .back-button:hover {
            background: rgba(124, 58, 237, 0.3);
            transform: translateX(-5px);
        }

        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
                padding: 30px 20px;
            }

            .player-info h1 {
                font-size: 32px;
            }

            .player-meta {
                justify-content: center;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .chart-container {
                height: 250px;
            }
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>

        <main class="main-content">
            <div class="content-inner">
                <a href="squad.php" class="back-button">
                    <span>←</span>
                    <span>Back to Squad</span>
                </a>

                <!-- Profile Header -->
                <div class="profile-header">
                    <div class="player-avatar">
                        <div class="overall-badge"><?= $player['overall_rating'] ?></div>
                    </div>
                    <div class="player-info">
                        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
                            <h1><?= htmlspecialchars($player['player_name']) ?></h1>
                            <button onclick="openPlayerEditModal(<?= $playerId ?>)" class="btn btn-secondary" style="font-size: 14px; padding: 8px 16px;">
                                ✏️ Edit Info
                            </button>
                        </div>
                        <div class="player-meta">
                            <span><?= htmlspecialchars($player['position']) ?></span>
                            <span><?= $player['age'] ?> years old</span>
                            <span><?= htmlspecialchars($player['nationality'] ?? 'Unknown') ?></span>
                            <span>Value: $<?= number_format($player['value'] ?? 0, 1) ?>M</span>
                        </div>
                    </div>
                </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Season Rating</div>
                <div class="stat-value"><?= number_format($player['average_rating'], 1) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Current Form</div>
                <div class="stat-value"><?= number_format($player['form_rating'], 1) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Goals</div>
                <div class="stat-value"><?= $player['goals'] ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Assists</div>
                <div class="stat-value"><?= $player['assists'] ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Matches</div>
                <div class="stat-value"><?= $player['games_played'] ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Goals/Game</div>
                <div class="stat-value"><?= $goalsPerGame ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Assists/Game</div>
                <div class="stat-value"><?= $assistsPerGame ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Minutes/Game</div>
                <div class="stat-value"><?= $minutesPerGame ?></div>
            </div>
        </div>

        <!-- Milestones -->
        <?php if (!empty($milestones)): ?>
        <div class="chart-card">
            <h3>🏆 Career Milestones</h3>
            <div class="milestones-grid">
                <?php foreach ($milestones as $milestone): ?>
                <div class="milestone-card">
                    <div class="milestone-icon"><?= $milestone['icon'] ?></div>
                    <div class="milestone-info">
                        <h4><?= htmlspecialchars($milestone['title']) ?></h4>
                        <p><?= htmlspecialchars($milestone['desc']) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Performance Trend Chart -->
        <?php if (!empty($performanceTrend)): ?>
        <div class="chart-card">
            <h3>📈 Performance Trend (Last 10 Matches)</h3>
            <div class="chart-container">
                <canvas id="performanceChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- Match History -->
        <?php if (!empty($performanceTrend)): ?>
        <div class="chart-card">
            <h3>📋 Recent Match Performances</h3>
            <div class="table-container">
                <table class="match-history-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Opponent</th>
                            <th>Result</th>
                            <th>Rating</th>
                            <th>Goals</th>
                            <th>Assists</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_reverse($performanceTrend) as $match): ?>
                        <tr>
                            <td><?= date('M d, Y', strtotime($match['match_date'])) ?></td>
                            <td><?= htmlspecialchars($match['opponent']) ?></td>
                            <td><?= htmlspecialchars($match['result']) ?></td>
                            <td>
                                <?php
                                $rating = $match['match_rating'];
                                $ratingClass = 'rating-poor';
                                if ($rating >= 8.0) $ratingClass = 'rating-excellent';
                                elseif ($rating >= 7.0) $ratingClass = 'rating-good';
                                elseif ($rating >= 6.0) $ratingClass = 'rating-average';
                                ?>
                                <span class="rating-badge <?= $ratingClass ?>">
                                    <?= number_format($rating, 1) ?>
                                </span>
                            </td>
                            <td><?= $match['goals'] ?></td>
                            <td><?= $match['assists'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../assets/js/mobile.js"></script>
    <script src="../assets/js/player-charts.js"></script>
    <script src="../assets/js/player-edit.js"></script>
    <script>
        // Initialize performance chart
        <?php if (!empty($performanceTrend)): ?>
        const performanceData = {
            matches: <?= json_encode(array_map(function($m) {
                return [
                    'opponent' => $m['opponent'],
                    'rating' => (float)$m['match_rating'],
                    'date' => $m['match_date']
                ];
            }, $performanceTrend)) ?>
        };

        createPerformanceTrendChart('performanceChart', performanceData.matches);
        <?php endif; ?>
    </script>
</body>
</html>

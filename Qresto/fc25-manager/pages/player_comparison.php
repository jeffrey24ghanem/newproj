<?php
require_once '../includes/functions.php';
requireLogin();

$activeSave = getActiveSave();
if (!$activeSave) {
    header('Location: ../index.php');
    exit;
}

// Initialize services
use FC25Manager\Player\PlayerRepository;
use FC25Manager\Analytics\PlayerAnalytics;

$playerRepo = new PlayerRepository();
$analytics = new PlayerAnalytics();

// Get all squad players for selection
$squadPlayers = $playerRepo->findBySaveId($activeSave['save_id']);

// Get selected player IDs
$selectedIds = isset($_GET['players']) ? array_map('intval', explode(',', $_GET['players'])) : [];
$selectedIds = array_filter($selectedIds);

// Get comparison data if players selected
$comparisonData = [];
if (!empty($selectedIds) && count($selectedIds) >= 2 && count($selectedIds) <= 4) {
    $comparisonData = $analytics->comparePlayers($selectedIds);
}

$pageTitle = 'Player Comparison';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/mobile.css">
    <link rel="stylesheet" href="../assets/css/responsive-tables.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .comparison-container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 20px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 40px;
            animation: fadeInDown 0.6s ease-out;
        }

        .page-header h1 {
            font-size: 48px;
            font-weight: 900;
            background: linear-gradient(135deg, #7c3aed, #10b981);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0 0 10px 0;
        }

        .page-header p {
            font-size: 18px;
            color: rgba(255, 255, 255, 0.7);
        }

        .selection-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            animation: fadeInUp 0.6s ease-out 0.2s both;
        }

        .selection-card h3 {
            font-size: 24px;
            font-weight: 700;
            margin: 0 0 20px 0;
        }

        .player-selector {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .player-checkbox {
            position: relative;
        }

        .player-checkbox input[type="checkbox"] {
            position: absolute;
            opacity: 0;
        }

        .player-checkbox label {
            display: block;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .player-checkbox input:checked + label {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.3), rgba(16, 185, 129, 0.3));
            border-color: #7c3aed;
            box-shadow: 0 5px 20px rgba(124, 58, 237, 0.3);
        }

        .player-checkbox label:hover {
            border-color: rgba(124, 58, 237, 0.5);
            transform: translateY(-2px);
        }

        .player-label-content {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .player-overall {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #7c3aed, #10b981);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 16px;
        }

        .player-details {
            flex: 1;
        }

        .player-name {
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 3px;
        }

        .player-position {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.6);
        }

        .compare-button {
            background: linear-gradient(135deg, #7c3aed, #10b981);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .compare-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(124, 58, 237, 0.4);
        }

        .compare-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .comparison-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
            animation: fadeInUp 0.6s ease-out 0.4s both;
        }

        .player-card {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.2), rgba(16, 185, 129, 0.2));
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
        }

        .player-card-header {
            margin-bottom: 20px;
        }

        .player-card-overall {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #7c3aed, #10b981);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: 900;
            margin: 0 auto 15px;
            box-shadow: 0 10px 30px rgba(124, 58, 237, 0.4);
        }

        .player-card h3 {
            font-size: 24px;
            font-weight: 700;
            margin: 0 0 5px 0;
        }

        .player-card-position {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.6);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .player-stats {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .stat-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .stat-row:last-child {
            border-bottom: none;
        }

        .stat-row-label {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.7);
        }

        .stat-row-value {
            font-size: 18px;
            font-weight: 700;
            color: white;
        }

        .radar-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            animation: fadeInUp 0.6s ease-out 0.6s both;
        }

        .radar-card h3 {
            font-size: 24px;
            font-weight: 700;
            margin: 0 0 20px 0;
            text-align: center;
        }

        .radar-container {
            position: relative;
            height: 500px;
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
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

        .info-message {
            background: rgba(124, 58, 237, 0.2);
            border: 1px solid rgba(124, 58, 237, 0.5);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 36px;
            }

            .player-selector {
                grid-template-columns: repeat(2, 1fr);
            }

            .comparison-grid {
                grid-template-columns: 1fr;
            }

            .radar-container {
                height: 300px;
            }
        }

        @keyframes fadeInDown {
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

                <div class="page-header">
                    <h1>⚖️ Player Comparison</h1>
                    <p>Select 2-4 players to compare their statistics and performance</p>
                </div>

        <!-- Player Selection -->
        <div class="selection-card">
            <h3>Select Players (2-4)</h3>
            <form id="comparisonForm" method="GET">
                <div class="player-selector">
                    <?php foreach ($squadPlayers as $player): ?>
                    <div class="player-checkbox">
                        <input 
                            type="checkbox" 
                            name="player_ids[]" 
                            value="<?= $player['player_id'] ?>"
                            id="player_<?= $player['player_id'] ?>"
                            <?= in_array($player['player_id'], $selectedIds) ? 'checked' : '' ?>
                            onchange="updateSelection()"
                        >
                        <label for="player_<?= $player['player_id'] ?>">
                            <div class="player-label-content">
                                <div class="player-overall"><?= $player['overall_rating'] ?></div>
                                <div class="player-details">
                                    <div class="player-name"><?= htmlspecialchars($player['player_name']) ?></div>
                                    <div class="player-position"><?= htmlspecialchars($player['position']) ?></div>
                                </div>
                            </div>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div style="text-align: center;">
                    <button type="submit" class="compare-button" id="compareBtn" disabled>
                        Compare Players
                    </button>
                </div>
            </form>
        </div>

        <?php if (empty($comparisonData) && !empty($selectedIds)): ?>
        <div class="info-message">
            Please select between 2 and 4 players to compare.
        </div>
        <?php endif; ?>

        <?php if (!empty($comparisonData)): ?>
        <!-- Comparison Grid -->
        <div class="comparison-grid">
            <?php foreach ($comparisonData as $player): ?>
            <div class="player-card">
                <div class="player-card-header">
                    <div class="player-card-overall"><?= $player['overall_rating'] ?></div>
                    <h3><?= htmlspecialchars($player['player_name']) ?></h3>
                    <div class="player-card-position"><?= htmlspecialchars($player['position']) ?></div>
                </div>
                <div class="player-stats">
                    <div class="stat-row">
                        <span class="stat-row-label">Season Rating</span>
                        <span class="stat-row-value"><?= number_format($player['average_rating'], 1) ?></span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-row-label">Current Form</span>
                        <span class="stat-row-value"><?= number_format($player['form_rating'], 1) ?></span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-row-label">Goals</span>
                        <span class="stat-row-value"><?= $player['goals'] ?></span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-row-label">Assists</span>
                        <span class="stat-row-value"><?= $player['assists'] ?></span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-row-label">Matches</span>
                        <span class="stat-row-value"><?= $player['games_played'] ?></span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-row-label">Goals/Game</span>
                        <span class="stat-row-value"><?= number_format($player['goals_per_game'], 2) ?></span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-row-label">Assists/Game</span>
                        <span class="stat-row-value"><?= number_format($player['assists_per_game'], 2) ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Radar Chart -->
        <div class="radar-card">
            <h3>📊 Performance Comparison</h3>
            <div class="radar-container">
                <canvas id="comparisonRadar"></canvas>
            </div>
        </div>
        <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../assets/js/mobile.js"></script>
    <script src="../assets/js/player-charts.js"></script>
    <script>
        function updateSelection() {
            const checkboxes = document.querySelectorAll('input[name="player_ids[]"]:checked');
            const compareBtn = document.getElementById('compareBtn');
            const count = checkboxes.length;
            
            compareBtn.disabled = count < 2 || count > 4;
            
            // Disable unchecked boxes if 4 are selected
            if (count >= 4) {
                document.querySelectorAll('input[name="player_ids[]"]:not(:checked)').forEach(cb => {
                    cb.disabled = true;
                    cb.parentElement.querySelector('label').style.opacity = '0.5';
                });
            } else {
                document.querySelectorAll('input[name="player_ids[]"]').forEach(cb => {
                    cb.disabled = false;
                    cb.parentElement.querySelector('label').style.opacity = '1';
                });
            }
        }

        document.getElementById('comparisonForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const checkboxes = document.querySelectorAll('input[name="player_ids[]"]:checked');
            const playerIds = Array.from(checkboxes).map(cb => cb.value);
            window.location.href = '?players=' + playerIds.join(',');
        });

        // Initialize selection state
        updateSelection();

        // Create radar chart if comparison data exists
        <?php if (!empty($comparisonData)): ?>
        const comparisonPlayers = <?= json_encode(array_map(function($p) {
            return [
                'player_name' => $p['player_name'],
                'overall_rating' => (float)$p['overall_rating'],
                'average_rating' => (float)$p['average_rating'],
                'form_rating' => (float)$p['form_rating'],
                'goals_per_game' => (float)$p['goals_per_game'],
                'assists_per_game' => (float)$p['assists_per_game']
            ];
        }, $comparisonData)) ?>;

        createComparisonRadarChart('comparisonRadar', comparisonPlayers);
        <?php endif; ?>
    </script>
</body>
</html>

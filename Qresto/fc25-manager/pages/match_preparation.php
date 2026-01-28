<?php
require_once '../includes/functions.php';
requireLogin();

$activeSave = getActiveSave();
if (!$activeSave) {
    header('Location: ../index.php');
    exit;
}

use FC25Manager\Match\PreparationService;
use FC25Manager\Match\MatchRepository;

$prepService = new PreparationService();
$matchRepo = new MatchRepository();

// Get upcoming matches
$upcomingMatches = $matchRepo->findUpcoming($activeSave['save_id'], 5);

// Get selected match preparation
$selectedMatchId = $_GET['match_id'] ?? ($upcomingMatches[0]['match_id'] ?? null);
$preparation = null;

if ($selectedMatchId) {
    $preparation = $prepService->getMatchPreparation($selectedMatchId, $activeSave['save_id']);
}

$pageTitle = 'Match Preparation';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .prep-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 24px;
            margin-top: 24px;
        }
        
        .matches-sidebar {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            padding: 20px;
            height: fit-content;
        }
        
        .match-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .match-card:hover, .match-card.active {
            background: rgba(124, 58, 237, 0.2);
            border-color: #7c3aed;
            transform: translateX(4px);
        }
        
        .match-opponent {
            font-size: 16px;
            font-weight: 700;
            color: white;
            margin-bottom: 4px;
        }
        
        .match-date {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.6);
        }
        
        .prep-main {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }
        
        .prep-section {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 24px;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: white;
            margin: 0 0 20px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .opposition-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .stat-box {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
            padding: 16px;
        }
        
        .stat-label {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.6);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 900;
            background: linear-gradient(135deg, #7c3aed, #10b981);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .tactical-advice {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.1), rgba(16, 185, 129, 0.1));
            border: 1px solid rgba(124, 58, 237, 0.3);
            border-radius: 12px;
            padding: 20px;
            margin-top: 16px;
        }
        
        .advice-item {
            display: flex;
            align-items: start;
            gap: 12px;
            margin-bottom: 12px;
        }
        
        .advice-item:last-child {
            margin-bottom: 0;
        }
        
        .advice-icon {
            font-size: 20px;
            flex-shrink: 0;
        }
        
        .advice-text {
            color: white;
            line-height: 1.6;
        }
        
        .lineup-grid {
            display: grid;
            grid-template-columns: repeat(11, 1fr);
            gap: 12px;
            margin-top: 20px;
        }
        
        .lineup-player {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 12px;
            text-align: center;
        }
        
        .lineup-position {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.6);
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        
        .lineup-name {
            font-size: 13px;
            font-weight: 700;
            color: white;
            margin-bottom: 4px;
        }
        
        .lineup-rating {
            font-size: 16px;
            font-weight: 900;
            background: linear-gradient(135deg, #7c3aed, #10b981);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .fitness-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .fitness-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 8px;
        }
        
        .fitness-bar {
            width: 100px;
            height: 8px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
            overflow: hidden;
        }
        
        .fitness-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        
        .fitness-critical { background: linear-gradient(90deg, #ef4444, #dc2626); }
        .fitness-warning { background: linear-gradient(90deg, #f59e0b, #d97706); }
        .fitness-good { background: linear-gradient(90deg, #10b981, #059669); }
        
        .referee-card {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .referee-icon {
            font-size: 48px;
        }
        
        .referee-info h3 {
            font-size: 20px;
            font-weight: 700;
            color: white;
            margin: 0 0 8px 0;
        }
        
        .referee-stats {
            display: flex;
            gap: 16px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.7);
        }
        
        @media (max-width: 1024px) {
            .prep-container {
                grid-template-columns: 1fr;
            }
            
            .lineup-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>
        
        <main class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1>⚔️ Match Preparation Hub</h1>
                    <p>Prepare for your upcoming matches with tactical insights and lineup suggestions</p>
                </div>
                
                <?php if (empty($upcomingMatches)): ?>
                    <div class="empty-state">
                        <p>No upcoming matches scheduled</p>
                    </div>
                <?php else: ?>
                    <div class="prep-container">
                        <!-- Sidebar: Upcoming Matches -->
                        <div class="matches-sidebar">
                            <h3 style="color: white; margin: 0 0 16px 0;">Upcoming Matches</h3>
                            <?php foreach ($upcomingMatches as $match): ?>
                                <div class="match-card <?= $match['match_id'] == $selectedMatchId ? 'active' : '' ?>" 
                                     onclick="window.location.href='?match_id=<?= $match['match_id'] ?>'">
                                    <div class="match-opponent"><?= htmlspecialchars($match['opponent']) ?></div>
                                    <div class="match-date">
                                        <?= date('M d, Y', strtotime($match['match_date'])) ?>
                                        • <?= $match['is_home'] ? 'Home' : 'Away' ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Main Content -->
                        <div class="prep-main">
                            <?php if ($preparation && !isset($preparation['error'])): ?>
                                <?php $match = $preparation['match']; ?>
                                <?php $opposition = $preparation['opposition']; ?>
                                <?php $referee = $preparation['referee']; ?>
                                <?php $lineup = $preparation['suggested_lineup']; ?>
                                <?php $advice = $preparation['tactical_advice']; ?>
                                <?php $fitness = $preparation['fitness_report']; ?>
                                
                                <!-- Opposition Dossier -->
                                <?php if ($opposition): ?>
                                    <div class="prep-section">
                                        <h2 class="section-title">🎯 Opposition Dossier</h2>
                                        <div class="opposition-grid">
                                            <div class="stat-box">
                                                <div class="stat-label">Team</div>
                                                <div class="stat-value"><?= htmlspecialchars($opposition['team_name']) ?></div>
                                            </div>
                                            <div class="stat-box">
                                                <div class="stat-label">Formation</div>
                                                <div class="stat-value"><?= htmlspecialchars($opposition['preferred_formation']) ?></div>
                                            </div>
                                            <div class="stat-box">
                                                <div class="stat-label">Tactical Style</div>
                                                <div class="stat-value" style="font-size: 18px;"><?= ucfirst($opposition['tactical_style']) ?></div>
                                            </div>
                                            <div class="stat-box">
                                                <div class="stat-label">Key Player</div>
                                                <div class="stat-value" style="font-size: 18px;"><?= htmlspecialchars($opposition['key_player']) ?></div>
                                            </div>
                                        </div>
                                        
                                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
                                            <div>
                                                <h4 style="color: #10b981; margin: 0 0 12px 0;">💪 Strengths</h4>
                                                <p style="color: rgba(255, 255, 255, 0.8); line-height: 1.6;">
                                                    <?= htmlspecialchars($opposition['strengths']) ?>
                                                </p>
                                            </div>
                                            <div>
                                                <h4 style="color: #ef4444; margin: 0 0 12px 0;">⚠️ Weaknesses</h4>
                                                <p style="color: rgba(255, 255, 255, 0.8); line-height: 1.6;">
                                                    <?= htmlspecialchars($opposition['weaknesses']) ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Tactical Advice -->
                                <div class="prep-section">
                                    <h2 class="section-title">🧠 Tactical Recommendations</h2>
                                    <div class="tactical-advice">
                                        <div class="advice-item">
                                            <span class="advice-icon">📋</span>
                                            <div class="advice-text">
                                                <strong>Recommended Formation:</strong> <?= $advice['formation'] ?>
                                            </div>
                                        </div>
                                        <div class="advice-item">
                                            <span class="advice-icon">⚡</span>
                                            <div class="advice-text">
                                                <strong>Mentality:</strong> <?= $advice['mentality'] ?>
                                            </div>
                                        </div>
                                        <?php foreach ($advice['instructions'] as $instruction): ?>
                                            <div class="advice-item">
                                                <span class="advice-icon">✓</span>
                                                <div class="advice-text"><?= htmlspecialchars($instruction) ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <!-- Suggested Lineup -->
                                <div class="prep-section">
                                    <h2 class="section-title">👥 Suggested Lineup (<?= $advice['formation'] ?? 'Custom' ?>)</h2>
                                    <div class="lineup-grid">
                                        <?php
                                        // Define standard sort order for pitch display
                                        $sortOrder = [
                                            'GK' => 1,
                                            'RWB' => 2, 'RB' => 3, 'CB' => 4, 'CB1' => 5, 'CB2' => 6, 'CB3' => 7, 'LB' => 8, 'LWB' => 9,
                                            'CDM' => 10, 'CDM1' => 11, 'CDM2' => 12, 
                                            'RM' => 13, 'CM' => 14, 'CM1' => 15, 'CM2' => 16, 'LM' => 17,
                                            'CAM' => 18, 'RW' => 19, 'CF' => 20, 'ST' => 21, 'ST1' => 22, 'ST2' => 23, 'LW' => 24
                                        ];

                                        // Filter out bench and sort keys
                                        $pitchPlayers = array_filter($lineup, fn($k) => $k !== 'bench', ARRAY_FILTER_USE_KEY);
                                        uksort($pitchPlayers, function($a, $b) use ($sortOrder) {
                                            $valA = $sortOrder[$a] ?? 99;
                                            $valB = $sortOrder[$b] ?? 99;
                                            return $valA <=> $valB;
                                        });

                                        foreach ($pitchPlayers as $pos => $player):
                                        ?>
                                            <div class="lineup-player">
                                                <div class="lineup-position"><?= $pos ?></div>
                                                <?php if ($player): ?>
                                                    <div class="lineup-name"><?= htmlspecialchars(substr($player['player_name'], 0, 15)) ?></div>
                                                    <div class="lineup-rating"><?= $player['overall_rating'] ?></div>
                                                <?php else: ?>
                                                    <div class="lineup-name" style="color: rgba(255,255,255,0.3);">-</div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <!-- Fitness Report -->
                                <div class="prep-section">
                                    <h2 class="section-title">💪 Fitness Report</h2>
                                    
                                    <?php if (!empty($fitness['critical'])): ?>
                                        <h4 style="color: #ef4444; margin: 0 0 12px 0;">🚨 Critical (< 70%)</h4>
                                        <div class="fitness-list">
                                            <?php foreach ($fitness['critical'] as $player): ?>
                                                <div class="fitness-item">
                                                    <span style="color: white;"><?= htmlspecialchars($player['player_name']) ?></span>
                                                    <div class="fitness-bar">
                                                        <div class="fitness-fill fitness-critical" style="width: <?= $player['fitness'] ?? 100 ?>%"></div>
                                                    </div>
                                                    <span style="color: #ef4444; font-weight: 700;"><?= $player['fitness'] ?? 100 ?>%</span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($fitness['warning'])): ?>
                                        <h4 style="color: #f59e0b; margin: 20px 0 12px 0;">⚠️ Warning (70-85%)</h4>
                                        <div class="fitness-list">
                                            <?php foreach (array_slice($fitness['warning'], 0, 5) as $player): ?>
                                                <div class="fitness-item">
                                                    <span style="color: white;"><?= htmlspecialchars($player['player_name']) ?></span>
                                                    <div class="fitness-bar">
                                                        <div class="fitness-fill fitness-warning" style="width: <?= $player['fitness'] ?? 100 ?>%"></div>
                                                    </div>
                                                    <span style="color: #f59e0b; font-weight: 700;"><?= $player['fitness'] ?? 100 ?>%</span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Referee Profile -->
                                <?php if ($referee): ?>
                                    <div class="prep-section">
                                        <h2 class="section-title">👨‍⚖️ Referee Profile</h2>
                                        <div class="referee-card">
                                            <div class="referee-icon">🟨</div>
                                            <div class="referee-info">
                                                <h3><?= htmlspecialchars($referee['referee_name']) ?></h3>
                                                <div class="referee-stats">
                                                    <span>Strictness: <?= $referee['strictness_rating'] ?>/10</span>
                                                    <span>Avg Cards: <?= $referee['avg_cards_per_game'] ?></span>
                                                    <span>Tendency: <?= ucfirst($referee['penalty_tendency']) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>

<?php
require_once '../includes/functions.php';
requireLogin();

$save = getActiveSave();
if (!$save) {
    header('Location: club_selection.php');
    exit;
}

$db = getDB();
$season_stats = getSeasonStats($save['save_id']);
$squad_contribution = getSquadContributionStats($save['save_id']);
$positional_scoring = getPositionalScoring($save['save_id']);

// Top performers Leaderboard
$stmt = $db->prepare("
    SELECT player_name, position, games_played, total_minutes, goals, assists, average_rating, form_rating, yellow_cards, red_cards
    FROM players
    WHERE save_id = ? AND is_active = 1 AND games_played > 0
    ORDER BY goals DESC, assists DESC, average_rating DESC
    LIMIT 15
");
$stmt->execute([$save['save_id']]);
$all_performers = $stmt->fetchAll();

// Competition breakdown
$stmt = $db->prepare("
    SELECT c.competition_name,
           COUNT(*) as matches,
           SUM(CASE WHEN m.result = 'win' THEN 1 ELSE 0 END) as wins,
           SUM(CASE WHEN m.result = 'draw' THEN 1 ELSE 0 END) as draws,
           SUM(CASE WHEN m.result = 'loss' THEN 1 ELSE 0 END) as losses,
           SUM(m.team_score) as gf,
           SUM(m.opponent_score) as ga
    FROM matches m
    JOIN competitions c ON m.competition_id = c.competition_id
    WHERE m.save_id = ? AND m.result != 'pending'
    GROUP BY c.competition_id
");
$stmt->execute([$save['save_id']]);
$comp_breakdown = $stmt->fetchAll();

// Narrative Logic
$narratives = [];
$total_m = $season_stats['overall']['total_matches'] ?? 0;
if ($total_m >= 3) {
    $win_rate = ($season_stats['overall']['wins'] / $total_m) * 100;
    if ($win_rate > 70) $narratives[] = "🏆 <strong>Dominant Force:</strong> The team is in exceptional form, sweeping through competitions.";
    elseif ($win_rate < 30) $narratives[] = "⚠️ <strong>Crisis Mode:</strong> Results are critically low. Tactical intervention required.";
    
    // Fortress check
    if (isset($season_stats['venues']['Home'])) {
        $home_matches = $season_stats['venues']['Home']['total_matches'];
        $home_wins = $season_stats['venues']['Home']['wins'];
        $home_win_rate = ($home_wins / $home_matches) * 100;
        if ($home_win_rate > 80) $narratives[] = "🏰 <strong>Home Fortress:</strong> Your stadium has become a nightmare for visiting teams.";
    }
    
    // Defensive check
    $ga_pg = $season_stats['overall']['goals_against'] / $total_m;
    if ($ga_pg < 0.8) $narratives[] = "🛡️ <strong>Iron Defense:</strong> Very few teams are finding a way through your backline.";
    elseif ($ga_pg > 1.8) $narratives[] = "🩹 <strong>Leaky Defense:</strong> The team is conceding too many goals; focus on defensive drills.";
} else {
    $narratives[] = "📋 Season is in its early stages. Data patterns are still emerging.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Hub - <?= htmlspecialchars($save['club_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .analytics-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 32px;
        }
        .momentum-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 32px;
            padding: 16px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 20px;
            border: 1px solid var(--card-border);
            width: fit-content;
        }
        .momentum-dot {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            font-weight: 900;
            color: #fff;
            transition: var(--transition-bounce);
        }
        .momentum-dot:hover {
            transform: translateY(-4px);
            filter: brightness(1.2);
        }
        .dot-win { background: var(--success); box-shadow: 0 0 15px rgba(16, 185, 129, 0.2); }
        .dot-draw { background: var(--text-muted); }
        .dot-loss { background: var(--danger); box-shadow: 0 0 15px rgba(239, 68, 68, 0.2); }

        .venue-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 32px;
        }
        .venue-card {
            padding: 24px;
            border-radius: 20px;
        }
        .usage-radar {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .usage-row {
            display: grid;
            grid-template-columns: 1fr 120px 50px;
            align-items: center;
            gap: 16px;
        }
        .narrative-box {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.1) 0%, rgba(0, 0, 0, 0.2) 100%);
            border: 1px solid rgba(124, 58, 237, 0.2);
            border-radius: 24px;
            padding: 32px;
            margin-bottom: 48px;
            position: relative;
            overflow: hidden;
        }
        .narrative-box::after {
            content: 'BRIEFING';
            position: absolute;
            right: -10px;
            bottom: -10px;
            font-size: 4rem;
            font-weight: 900;
            opacity: 0.03;
            letter-spacing: -0.05em;
        }
        @media (max-width: 1200px) {
            .analytics-container { grid-template-columns: 1fr; }
            .venue-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>

        <main class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1 class="page-title">Analytics Hub</h1>
                    <p class="page-subtitle">Strategic season intelligence & team performance</p>
                </div>

            <?php if ($total_m > 0): ?>
                
                <div class="narrative-box animate-fade-in">
                    <h3 style="margin-bottom: 16px; color: var(--primary-light); font-size: 1.25rem;">🕵️ Manager's Briefing</h3>
                    <?php foreach ($narratives as $nar): ?>
                        <div class="narrative-item" style="margin-bottom: 12px; opacity: 0.9;"><?= $nar ?></div>
                    <?php endforeach; ?>
                </div>

                <!-- Main Grid -->
                <div class="analytics-container">
                    
                    <!-- Left Column: Primary Stats & Trends -->
                    <div class="analytics-left">
                        
                        <h3 class="mb-2" style="font-size: 0.8rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.1em;">Form Momentum (Last 10)</h3>
                        <div class="momentum-bar">
                            <?php if (!empty($season_stats['momentum'])): ?>
                                <?php foreach ($season_stats['momentum'] as $res): ?>
                                    <div class="momentum-dot dot-<?= $res ?>" title="<?= ucfirst($res) ?>">
                                        <?= strtoupper(substr($res, 0, 1)) ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span style="color: var(--text-secondary); font-size: 0.8rem;">Awaiting first fixture...</span>
                            <?php endif; ?>
                        </div>

                        <div class="stats-grid mb-4">
                            <div class="stat-card">
                                <h4 class="stat-label">Win Percentage</h4>
                                <div class="stat-value" style="color: var(--primary-light);">
                                    <?= round(($season_stats['overall']['wins'] / $total_m) * 100, 1) ?>%
                                </div>
                            </div>
                            <div class="stat-card">
                                <h4 class="stat-label">Clean Sheets</h4>
                                <div class="stat-value"><?= $season_stats['overall']['clean_sheets'] ?></div>
                            </div>
                            <div class="stat-card">
                                <h4 class="stat-label">Season Rating</h4>
                                <div class="stat-value"><?= number_format($season_stats['squad']['avg_season_rating'], 1) ?></div>
                            </div>
                            <div class="stat-card">
                                <h4 class="stat-label">Goal Difference</h4>
                                <div class="stat-value" style="color: <?= ($season_stats['overall']['goals_for'] - $season_stats['overall']['goals_against']) >= 0 ? 'var(--success)' : 'var(--danger)' ?>">
                                    <?= ($season_stats['overall']['goals_for'] - $season_stats['overall']['goals_against']) >= 0 ? '+' : '' ?><?= $season_stats['overall']['goals_for'] - $season_stats['overall']['goals_against'] ?>
                                </div>
                            </div>
                        </div>

                        <div class="venue-grid">
                            <?php foreach (['Home', 'Away'] as $v): $data = $season_stats['venues'][$v] ?? ['total_matches'=>0,'wins'=>0,'goals_for'=>0,'goals_against'=>0]; ?>
                                <div class="venue-card glass-panel">
                                    <div class="flex-between mb-2">
                                        <h4 style="color: var(--primary-light);"><?= $v ?> Performance</h4>
                                        <span class="badge"><?= $data['total_matches'] ?> MP</span>
                                    </div>
                                    <div class="flex-between" style="font-size: 0.85rem; padding: 4px 0;">
                                        <span style="color: var(--text-muted);">Win Rate</span>
                                        <span style="font-weight: 800;"><?= $data['total_matches'] > 0 ? round(($data['wins']/$data['total_matches'])*100) : 0 ?>%</span>
                                    </div>
                                    <div class="flex-between" style="font-size: 0.85rem; padding: 4px 0;">
                                        <span style="color: var(--text-muted);">Avg GF</span>
                                        <span style="font-weight: 800;"><?= $data['total_matches'] > 0 ? number_format($data['goals_for']/$data['total_matches'], 1) : 0 ?></span>
                                    </div>
                                    <div class="flex-between" style="font-size: 0.85rem; padding: 4px 0;">
                                        <span style="color: var(--text-muted);">Avg GA</span>
                                        <span style="font-weight: 800; color: var(--danger);"><?= $data['total_matches'] > 0 ? number_format($data['goals_against']/$data['total_matches'], 1) : 0 ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="glass-panel" style="padding: 32px;">
                            <h3 class="mb-4">Elite Performer Leaderboard</h3>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Player</th>
                                            <th>Pos</th>
                                            <th>G</th>
                                            <th>A</th>
                                            <th>Mins</th>
                                            <th>Rating</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($all_performers)): ?>
                                            <?php foreach ($all_performers as $p): ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($p['player_name']) ?></strong></td>
                                                    <td><span class="badge" style="background: rgba(255,255,255,0.05);"><?= $p['position'] ?></span></td>
                                                    <td style="color: var(--primary-light); font-weight: 800;"><?= $p['goals'] ?></td>
                                                    <td style="font-weight: 700;"><?= $p['assists'] ?></td>
                                                    <td style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;"><?= $p['total_minutes'] ?>'</td>
                                                    <td>
                                                        <span class="badge" style="background: <?= $p['average_rating'] >= 7.5 ? 'var(--success)' : ($p['average_rating'] >= 6.5 ? 'var(--primary-color)' : 'rgba(255,255,255,0.1)') ?>; font-weight: 900;">
                                                            <?= number_format($p['average_rating'] ?? 0, 1) ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="6" class="text-center">No player stats found.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Context & Nudges -->
                    <div class="analytics-right">
                        
                        <!-- Positional Contribution -->
                        <div class="glass-panel mb-4" style="padding: 24px;">
                            <h3 class="mb-3" style="font-size: 1.1rem;">Positional Impact</h3>
                            <?php if (!empty($positional_scoring)): ?>
                                <?php foreach ($positional_scoring as $ps): ?>
                                    <div style="margin-bottom: 20px;">
                                        <div class="flex-between" style="font-size: 0.85rem; margin-bottom: 6px;">
                                            <span style="font-weight: 700; color: var(--text-secondary);"><?= $ps['position_group'] ?></span>
                                            <span style="font-weight: 900; color: #fff;"><?= $ps['total_goals'] ?> G</span>
                                        </div>
                                        <div style="height: 6px; background: rgba(255,255,255,0.05); border-radius: 3px; overflow: hidden;">
                                            <div style="width: <?= ($season_stats['overall']['goals_for'] > 0 ? ($ps['total_goals'] / $season_stats['overall']['goals_for']) * 100 : 0) ?>%; height: 100%; background: var(--primary-light); box-shadow: 0 0 10px var(--primary-light);"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Squad Utilization -->
                        <div class="glass-panel mb-4" style="padding: 24px;">
                            <h3 class="mb-3" style="font-size: 1.1rem;">Minutes Managed</h3>
                            <div class="usage-radar">
                                <?php if (!empty($squad_contribution['players'])): ?>
                                    <?php 
                                    $top_used = array_slice($squad_contribution['players'], 0, 6);
                                    foreach ($top_used as $p): 
                                    ?>
                                        <div class="usage-row">
                                            <span style="font-size: 0.75rem; font-weight: 700; color: #fff; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= $p['player_name'] ?></span>
                                            <div style="height: 4px; background: rgba(255,255,255,0.05); border-radius: 2px; overflow: hidden;">
                                                <div style="width: <?= $p['usage_pct'] ?>%; height: 100%; background: <?= $p['usage_pct'] > 85 ? 'var(--danger)' : ($p['usage_pct'] > 60 ? 'var(--success)' : 'var(--primary-color)') ?>;"></div>
                                            </div>
                                            <span style="text-align: right; font-size: 0.75rem; font-weight: 800; color: var(--text-muted);"><?= $p['usage_pct'] ?>%</span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Strategic Alerts -->
                        <div class="glass-panel" style="padding: 24px;">
                            <h3 class="mb-3" style="font-size: 1.1rem;">Scouting Nudges</h3>
                            <?php 
                            $alerts = 0;
                            if ($total_m > 0 && $season_stats['overall']['goals_for'] < $total_m): $alerts++; ?>
                                <div class="badge" style="background: rgba(124, 58, 237, 0.1); color: var(--primary-light); width: 100%; padding: 12px; margin-bottom: 12px; border: 1px solid rgba(124, 58, 237, 0.2); white-space: normal; text-align: left;">
                                    🎯 <strong>Low-Fire Attack:</strong> Scoring below 1.0 GPG. clinical ST required.
                                </div>
                            <?php endif; ?>
                            <?php if ($total_m > 0 && $ga_pg > 1.5): $alerts++; ?>
                                <div class="badge" style="background: rgba(239, 68, 68, 0.1); color: var(--danger); width: 100%; padding: 12px; margin-bottom: 12px; border: 1px solid rgba(239, 68, 68, 0.2); white-space: normal; text-align: left;">
                                    🛑 <strong>Leaky Backline:</strong> Conceding 1.5+ GPG. Center Back priority.
                                </div>
                            <?php endif; ?>
                            <?php if ($alerts === 0): ?>
                                <div class="badge" style="background: rgba(16, 185, 129, 0.1); color: var(--success); width: 100%; padding: 12px; border: 1px solid rgba(16, 185, 129, 0.2); white-space: normal; text-align: left;">
                                    ✅ <strong>Squad Balanced:</strong> Analytics suggest optimal structure.
                                </div>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>

            <?php else: ?>
                <div class="glass-panel" style="padding: 64px; text-align: center;">
                    <h2 style="margin-bottom: 16px;">Awaiting Seasonal Data</h2>
                    <p style="color: var(--text-secondary);">Start recording matches to unlock tactical analytics.</p>
                </div>
            <?php endif; ?>

            </div>
        </main>
    </div>
</body>
</html>

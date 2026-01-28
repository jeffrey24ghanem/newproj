<?php
require_once '../includes/functions.php';
require_once '../includes/atmosphere.php';
require_once '../includes/narrative.php';
requireLogin();

$save = getActiveSave();
if (!$save) {
    header('Location: club_selection.php');
    exit;
}

$stats = getDashboardStats($save['save_id']);
$season_stats = getSeasonStats($save['save_id']);
$recent_matches = getMatches($save['save_id'], 5);
$headlines = getLatestHeadlines($save['save_id'], 5);
$mood_class = getAtmosphere($save['save_id']);

// Set club colors as CSS variables
$primary_color = $save['primary_color'];
$secondary_color = $save['secondary_color'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($save['club_name']) ?> - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --primary-color: <?= $primary_color ?>;
            --secondary-color: <?= $secondary_color ?>;
        }
    </style>
</head>
<body class="<?= $mood_class ?>">
    <!-- News Ticker -->
    <div class="news-ticker-container">
        <div class="ticker-label">BREAKING</div>
        <div class="ticker-wrap">
            <div class="ticker-move">
                <?php foreach($headlines as $h): ?>
                    <div class="ticker-item">
                        <span class="sentiment-<?= $h['sentiment'] ?>">●</span> 
                        <?= htmlspecialchars($h['headline_text']) ?>
                        <span style="opacity: 0.5; margin-left: 8px;">[<?= date('H:i', strtotime($h['created_at'])) ?>]</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1 class="page-title">Operational Core</h1>
                    <p class="page-subtitle">Strategic season intelligence & club overview</p>
                </div>

            <?php
            // Fetch Strategic Data
            $next_match = getNextMatch($save['save_id']);
            $confidence = getBoardConfidence($save['save_id']);
            $trends = getPlayerTrends($save['save_id']);
            $depth_warnings = getDepthWarnings($save['save_id']);
            $home_away = getHomeAwayStats($save['save_id']);
            ?>

            <!-- STRATEGIC OVERVIEW ROW -->
            <div class="stats-grid">
                
                <!-- 1. Next Match Intelligence -->
                <div class="stat-card animate-fade-in">
                    <div class="flex-between mb-4">
                        <h3 class="stat-label">Next Encounter</h3>
                        <a href="live_match.php" class="badge badge-soft-primary" style="text-decoration: none; display: flex; align-items: center; gap: 6px;">
                            <span style="width: 8px; height: 8px; background: var(--danger); border-radius: 50%; display: inline-block; box-shadow: 0 0 10px var(--danger);"></span>
                            GO LIVE
                        </a>
                    </div>
                    <?php if ($next_match): ?>
                        <div class="flex-between" style="padding: 20px 0;">
                            <div class="text-center">
                                <div class="match-hero-icon">🛡️</div>
                                <div class="font-bold" style="font-size: 1.1rem;"><?= htmlspecialchars($save['club_name']) ?></div>
                            </div>
                            <div class="text-center" style="position: relative; padding: 0 30px;">
                                <div class="stat-subtext"><?= strtoupper(date('M d | H:i', strtotime($next_match['match_date']))) ?></div>
                                <div class="match-verses">VS</div>
                                <div class="stat-micro-label"><?= strtoupper(htmlspecialchars($next_match['competition_name'])) ?></div>
                            </div>
                            <div class="text-center">
                                <div class="match-hero-icon">⚔️</div>
                                <div class="font-bold" style="font-size: 1.1rem;"><?= htmlspecialchars($next_match['opponent']) ?></div>
                            </div>
                        </div>
                        
                        <div style="margin-top: 20px; border-top: 1px solid var(--card-border); padding-top: 20px; display: flex; gap: 24px;">
                            <div style="flex: 1;">
                                <div class="stat-micro-label">Energy & Rest</div>
                                <div class="font-black" style="color: <?= $next_match['days_rest'] < 4 ? 'var(--danger)' : 'var(--success)' ?>">
                                    <?= $next_match['days_rest'] ?> DAYS GAP
                                </div>
                            </div>
                            <div style="flex: 1;">
                                <div class="stat-micro-label">Recent H2H</div>
                                <div style="display: flex; gap: 4px;">
                                    <?php if (empty($next_match['h2h'])): ?>
                                        <span class="text-muted" style="font-size: 0.8rem;">No History</span>
                                    <?php else: ?>
                                        <?php foreach ($next_match['h2h'] as $h): ?>
                                            <span class="badge badge-<?= $h['result'] ?> h2h-badge">
                                                <?= strtoupper(substr($h['result'], 0, 1)) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted" style="padding: 40px;">No upcoming fixtures detected. Time to scout?</div>
                    <?php endif; ?>
                </div>

                <!-- 2. Board Confidence -->
                <div class="stat-card animate-fade-in text-center">
                    <h3 class="stat-label">Board Trust</h3>
                    
                    <div style="position: relative; width: 140px; height: 70px; margin: 24px auto; overflow: hidden;">
                        <div style="position: absolute; top: 0; left: 0; width: 140px; height: 140px; border-radius: 50%; border: 12px solid rgba(255,255,255,0.05); box-sizing: border-box;"></div>
                        <?php 
                            $deg = ($confidence / 100) * 180; 
                            $color = $confidence > 80 ? 'var(--success)' : ($confidence > 50 ? 'var(--warning)' : 'var(--danger)');
                        ?>
                        <div style="position: absolute; top: 0; left: 0; width: 140px; height: 140px; border-radius: 50%; border: 12px solid transparent; border-top-color: <?= $color ?>; border-right-color: <?= $color ?>; transform: rotate(<?= $deg - 45 ?>deg); box-sizing: border-box; transition: transform 1.5s cubic-bezier(0.34, 1.56, 0.64, 1);"></div>
                        <div class="font-black" style="position: absolute; bottom: 0; width: 100%; text-align: center; font-size: 1.75rem; color: <?= $color ?>;"><?= $confidence ?>%</div>
                    </div>
                    
                    <div class="font-black" style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em;">
                        <?= $confidence > 80 ? 'UNTOUCHABLE' : ($confidence > 50 ? 'SECURE' : 'CRITICAL') ?>
                    </div>
                </div>

                <!-- 3. Positional Depth -->
                <div class="stat-card animate-fade-in">
                    <h3 class="stat-label">Squad Intelligence</h3>
                    <?php if (empty($depth_warnings)): ?>
                         <div class="text-center" style="padding: 24px;">
                            <div style="font-size: 2.5rem; margin-bottom: 12px;">💎</div>
                            <div class="font-black text-success" style="font-size: 0.8rem; text-transform: uppercase;">Balanced</div>
                            <div class="text-muted" style="font-size: 0.75rem; margin-top: 4px;">Minimal risks found.</div>
                         </div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 8px;">
                            <?php foreach (array_slice($depth_warnings, 0, 2) as $w): ?>
                                <div style="background: rgba(239, 68, 68, 0.05); border: 1px solid rgba(239, 68, 68, 0.1); border-left: 4px solid var(--danger); padding: 12px; border-radius: 12px;">
                                    <div class="flex-between">
                                        <span class="font-black" style="font-size: 0.8rem;"><?= $w['pos'] ?></span>
                                        <span class="badge badge-loss" style="font-size: 0.6rem;">LOW DEPTH</span>
                                    </div>
                                    <div class="text-secondary" style="font-size: 0.7rem; margin-top: 4px;">Found: <strong><?= $w['count'] ?></strong> / Target: <?= $w['needed'] ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- PLAYER INTELLIGENCE: HOT & COLD -->
            <div class="stats-grid" style="grid-template-columns: 1fr 1fr; margin-bottom: 32px; gap: 24px;">
                <!-- Hot List -->
                <div class="stat-card glass-panel animate-fade-in" style="border-top: 4px solid #ef4444;">
                    <div class="flex-between mb-4">
                        <h3 class="stat-label" style="color: #ef4444; margin: 0;">🔥 ELITE PERFORMANCE</h3>
                        <span class="badge" style="background: rgba(239, 68, 68, 0.1); color: #f87171;">HOT STREAK</span>
                    </div>
                    <?php if (empty($trends['hot'])): ?>
                        <div class="text-center text-muted" style="padding: 40px;">No players meeting elite criteria.</div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <?php foreach ($trends['hot'] as $p): ?>
                                <div class="flex-between" style="padding: 12px; background: rgba(255,255,255,0.02); border-radius: 12px; border: 1px solid rgba(255,255,255,0.03);">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div style="width: 32px; height: 32px; background: rgba(239, 68, 68, 0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #ef4444; font-size: 0.7rem;"><?= $p['position'] ?></div>
                                        <div style="font-weight: 700; font-size: 0.9rem;"><?= htmlspecialchars($p['player_name']) ?></div>
                                    </div>
                                    <div style="font-weight: 900; color: #10b981; font-size: 1.1rem;"><?= number_format($p['recent_avg'], 1) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Cold List -->
                <div class="stat-card glass-panel animate-fade-in" style="border-top: 4px solid #3b82f6;">
                    <div class="flex-between mb-4">
                        <h3 class="stat-label" style="color: #3b82f6; margin: 0;">❄️ TACTICAL ATTRITION</h3>
                        <span class="badge" style="background: rgba(59, 130, 246, 0.1); color: #60a5fa;">COLD STREAK</span>
                    </div>
                    <?php if (empty($trends['cold'])): ?>
                        <div class="text-center text-muted" style="padding: 40px;">Squad maintaining stable output.</div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <?php foreach ($trends['cold'] as $p): ?>
                                <div class="flex-between" style="padding: 12px; background: rgba(255,255,255,0.02); border-radius: 12px; border: 1px solid rgba(255,255,255,0.03);">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div style="width: 32px; height: 32px; background: rgba(59, 130, 246, 0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #3b82f6; font-size: 0.7rem;"><?= $p['position'] ?></div>
                                        <div style="font-weight: 700; font-size: 0.9rem;"><?= htmlspecialchars($p['player_name']) ?></div>
                                    </div>
                                    <div style="font-weight: 900; color: #ef4444; font-size: 1.1rem;"><?= number_format($p['recent_avg'], 1) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- HOME vs AWAY PERF -->
            <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 32px; gap: 20px;">
                 <div class="stat-card glass-panel animate-fade-in">
                    <div style="font-size: 0.65rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 8px;">FORTRESS INDEX</div>
                    <div style="font-size: 1.5rem; font-weight: 900; color: #fff;">
                        <?= $home_away['home']['played'] > 0 ? round(($home_away['home']['wins'] / $home_away['home']['played']) * 100) : 0 ?>% <span style="font-size: 0.8rem; color: var(--success);">HOME</span>
                    </div>
                 </div>
                 <div class="stat-card glass-panel animate-fade-in">
                    <div style="font-size: 0.65rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 8px;">VOYAGE EFFICIENCY</div>
                    <div style="font-size: 1.5rem; font-weight: 900; color: #fff;">
                        <?= $home_away['away']['played'] > 0 ? round(($home_away['away']['wins'] / $home_away['away']['played']) * 100) : 0 ?>% <span style="font-size: 0.8rem; color: var(--primary-light);">AWAY</span>
                    </div>
                 </div>
                 <div class="stat-card glass-panel animate-fade-in">
                    <div style="font-size: 0.65rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 8px;">DOMESTIC GOALS</div>
                    <div class="stat-value" style="font-size: 1.5rem; font-weight: 900;"><?= $home_away['home']['goals_for'] ?></div>
                 </div>
                  <div class="stat-card glass-panel animate-fade-in">
                    <div style="font-size: 0.65rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 8px;">EXPEDITION GOALS</div>
                    <div class="stat-value" style="font-size: 1.5rem; font-weight: 900;"><?= $home_away['away']['goals_for'] ?></div>
                 </div>
            </div>

                <!-- Quick Actions -->
            <div class="mt-4" style="display: flex; gap: 1rem; flex-wrap: wrap; margin-bottom: 2rem;">
                <a href="squad.php" class="btn btn-primary">Manage Squad</a>
                <a href="matches.php" class="btn btn-secondary">Add Match</a>
                <a href="transfers.php" class="btn btn-info">Scout Players</a>
            </div>

            <!-- Charts Row -->
            <div class="stats-grid" style="grid-template-columns: 1fr 1fr; margin-bottom: 2rem;">
                <div class="stat-card">
                    <canvas id="formDistributionChart"></canvas>
                </div>
                <div class="stat-card">
                    <canvas id="goalContributionChart"></canvas>
                </div>
            </div>

            <?php
            // Prepare data for charts
            // 1. Form Distribution
            $form_sql = "SELECT 
                SUM(CASE WHEN form_rating < 6.0 THEN 1 ELSE 0 END) as bad,
                SUM(CASE WHEN form_rating >= 6.0 AND form_rating < 7.0 THEN 1 ELSE 0 END) as average,
                SUM(CASE WHEN form_rating >= 7.0 AND form_rating < 8.0 THEN 1 ELSE 0 END) as good,
                SUM(CASE WHEN form_rating >= 8.0 THEN 1 ELSE 0 END) as excellent
                FROM players WHERE save_id = ? AND is_active = 1";
            $stmt = getDB()->prepare($form_sql);
            $stmt->execute([$save['save_id']]);
            $form_counts = $stmt->fetch(PDO::FETCH_NUM);

            // 2. Goal Contributions
            $contrib_sql = "SELECT player_name, goals as y, assists as x 
                           FROM players 
                           WHERE save_id = ? AND is_active = 1 AND (goals > 0 OR assists > 0)
                           ORDER BY goals DESC, assists DESC LIMIT 20";
            $stmt = getDB()->prepare($contrib_sql);
            $stmt->execute([$save['save_id']]);
            $contributions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            ?>

            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script src="../assets/js/charts.js"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    initDashboardCharts({
                        playerForms: <?= json_encode($form_counts) ?>,
                        goalContributions: <?= json_encode($contributions) ?>
                    });
                });
            </script>

            <!-- SEASON OVERVIEW & SCORERS -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 32px; margin-bottom: 32px;">
                <?php if ($season_stats['overall']['total_matches'] > 0): ?>
                    <div class="glass-panel animate-fade-in" style="padding: 24px;">
                        <h3 style="margin: 0 0 20px 0; font-size: 1.1rem; font-weight: 800; color: var(--primary-light); text-transform: uppercase; letter-spacing: 0.1em;">Campaign Statistics</h3>
                        <table class="table" style="margin-top: 0;">
                            <thead>
                                <tr style="background: rgba(255,255,255,0.03);">
                                    <th style="font-size: 0.7rem; font-weight: 800; padding: 12px;">P</th>
                                    <th style="font-size: 0.7rem; font-weight: 800; padding: 12px; color: var(--success);">W</th>
                                    <th style="font-size: 0.7rem; font-weight: 800; padding: 12px; color: var(--warning);">D</th>
                                    <th style="font-size: 0.7rem; font-weight: 800; padding: 12px; color: var(--danger);">L</th>
                                    <th style="font-size: 0.7rem; font-weight: 800; padding: 12px;">GF</th>
                                    <th style="font-size: 0.7rem; font-weight: 800; padding: 12px;">GA</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr style="border: none;">
                                    <td style="font-weight: 900; font-size: 1.25rem; padding: 20px 12px;"><?= $season_stats['overall']['total_matches'] ?></td>
                                    <td style="font-weight: 900; font-size: 1.25rem; color: var(--success); padding: 20px 12px;"><?= $season_stats['overall']['wins'] ?></td>
                                    <td style="font-weight: 900; font-size: 1.25rem; color: var(--warning); padding: 20px 12px;"><?= $season_stats['overall']['draws'] ?></td>
                                    <td style="font-weight: 900; font-size: 1.25rem; color: var(--danger); padding: 20px 12px;"><?= $season_stats['overall']['losses'] ?></td>
                                    <td style="font-weight: 900; font-size: 1.25rem; padding: 20px 12px;"><?= $season_stats['overall']['goals_for'] ?></td>
                                    <td style="font-weight: 900; font-size: 1.25rem; padding: 20px 12px;"><?= $season_stats['overall']['goals_against'] ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if (!empty($season_stats['top_scorers'])): ?>
                    <div class="glass-panel animate-fade-in" style="padding: 24px;">
                        <h3 style="margin: 0 0 20px 0; font-size: 1.1rem; font-weight: 800; color: var(--secondary-color); text-transform: uppercase; letter-spacing: 0.1em;">Elite Striking Force</h3>
                        <table class="table" style="margin-top: 0;">
                            <thead>
                                <tr style="background: rgba(255,255,255,0.03);">
                                    <th style="font-size: 0.7rem; font-weight: 800; padding: 12px;">OPERATIVE</th>
                                    <th style="font-size: 0.7rem; font-weight: 800; padding: 12px; text-align: center;">G</th>
                                    <th style="font-size: 0.7rem; font-weight: 800; padding: 12px; text-align: center;">A</th>
                                    <th style="font-size: 0.7rem; font-weight: 800; padding: 12px; text-align: center;">M</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($season_stats['top_scorers'], 0, 4) as $scorer): ?>
                                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.03);">
                                        <td style="font-weight: 700; padding: 12px;"><?= htmlspecialchars($scorer['player_name']) ?></td>
                                        <td style="font-weight: 900; text-align: center; color: var(--secondary-color); font-size: 1.1rem;"><?= $scorer['goals'] ?></td>
                                        <td style="font-weight: 800; text-align: center; color: var(--text-muted);"><?= $scorer['assists'] ?></td>
                                        <td style="font-weight: 700; text-align: center; color: var(--text-muted); font-size: 0.8rem;"><?= $scorer['games_played'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Matches -->
            <?php if (!empty($recent_matches)): ?>
                <div class="glass-panel animate-fade-in" style="padding: 24px; margin-bottom: 40px;">
                    <h3 style="margin: 0 0 20px 0; font-size: 1.1rem; font-weight: 800; color: #fff; text-transform: uppercase; letter-spacing: 0.1em;">Operational Log: Recent Fixtures</h3>
                    <table class="table" style="margin-top: 0;">
                        <thead>
                            <tr style="background: rgba(255,255,255,0.03);">
                                <th style="font-size: 0.7rem; font-weight: 800; padding: 16px;">DATE</th>
                                <th style="font-size: 0.7rem; font-weight: 800; padding: 16px;">COMPETITION</th>
                                <th style="font-size: 0.7rem; font-weight: 800; padding: 16px;">TARGET</th>
                                <th style="font-size: 0.7rem; font-weight: 800; padding: 16px; text-align: center;">SCORE</th>
                                <th style="font-size: 0.7rem; font-weight: 800; padding: 16px; text-align: right;">OUTCOME</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_matches as $match): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.03);">
                                    <td style="font-weight: 700; color: var(--text-muted); font-size: 0.8rem;"><?= date('M d, Y', strtotime($match['match_date'])) ?></td>
                                    <td style="font-weight: 800; font-size: 0.75rem; color: var(--primary-light);"><?= strtoupper(htmlspecialchars($match['competition_name'])) ?></td>
                                    <td style="font-weight: 800;"><?= $match['home_away'] == 'home' ? '<span style="opacity:0.5;">VS</span>' : '<span style="opacity:0.5;">@</span>' ?> <?= htmlspecialchars($match['opponent']) ?></td>
                                    <td style="text-align: center; font-weight: 900; font-size: 1.1rem;">
                                        <?php if ($match['result'] != 'pending'): ?>
                                            <?= $match['team_score'] ?> - <?= $match['opponent_score'] ?>
                                        <?php else: ?>
                                            <span style="opacity: 0.3;">TBD</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <?php if ($match['result'] != 'pending'): ?>
                                            <span class="badge badge-<?= $match['result'] ?>" style="min-width: 80px; text-align: center; font-weight: 900;">
                                                <?= strtoupper($match['result']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge" style="background: rgba(255,255,255,0.05); min-width: 80px; text-align: center; font-weight: 700;">PENDING</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>


            </div>
        </main>
    </div>
    <?php include '../includes/ticker.php'; ?>
</body>
</html>
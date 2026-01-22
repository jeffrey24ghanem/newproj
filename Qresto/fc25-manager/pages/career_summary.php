<?php
require_once '../includes/functions.php';
requireLogin();

$save = getActiveSave();
if (!$save) {
    header('Location: club_selection.php');
    exit;
}

$history = getCareerHistory($save['save_id']);
$records = getCareerRecords($save['save_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Career Legend - <?= htmlspecialchars($save['club_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .legend-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
            margin-bottom: 48px;
        }
        .record-card {
            padding: 32px;
            position: relative;
            overflow: hidden;
            border-left: 4px solid var(--primary-light);
        }
        .record-card::after {
            content: 'RECORD';
            position: absolute;
            right: -10px;
            bottom: -10px;
            font-size: 3rem;
            font-weight: 900;
            opacity: 0.03;
            letter-spacing: -0.05em;
        }
        .trophy-case {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 24px;
            margin-bottom: 48px;
        }
        .trophy-card {
            text-align: center;
            padding: 32px 20px;
            transition: var(--transition-bounce);
        }
        .trophy-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
        }
        .trophy-icon {
            font-size: 3rem;
            margin-bottom: 16px;
            filter: drop-shadow(0 0 15px rgba(255, 215, 0, 0.3));
        }
        .history-timeline {
            position: relative;
            padding-left: 32px;
            border-left: 1px solid var(--card-border);
        }
        .history-item {
            position: relative;
            margin-bottom: 48px;
        }
        .history-item::before {
            content: '';
            position: absolute;
            left: -37px;
            top: 0;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--primary-light);
            box-shadow: 0 0 10px var(--primary-light);
            border: 2px solid var(--bg-dark);
        }
        @media (max-width: 900px) {
            .legend-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>

        <main class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1 class="page-title">Career Legend</h1>
                    <p class="page-subtitle">Historical records and seasonal milestones</p>
                </div>

                <!-- All-Time Records -->
                <h2 class="mb-4" style="font-size: 0.8rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.15em;">Operational Benchmarks</h2>
                <div class="legend-grid">
                    <div class="record-card glass-panel animate-fade-in">
                        <div class="stat-label mb-1">ALL-TIME TOP SCORER</div>
                        <?php if ($records['top_scorer']): ?>
                            <div style="font-size: 2rem; font-weight: 900; color: var(--primary-light);"><?= htmlspecialchars($records['top_scorer']['player_name']) ?></div>
                            <div style="font-weight: 800; font-size: 0.9rem; opacity: 0.7;"><?= $records['top_scorer']['goals'] ?> TOTAL GOALS</div>
                        <?php else: ?>
                            <div class="text-muted">Awaiting first goal...</div>
                        <?php endif; ?>
                    </div>

                    <div class="record-card glass-panel animate-fade-in" style="border-left-color: var(--secondary-color);">
                        <div class="stat-label mb-1">BIGGEST VICTORY</div>
                        <?php if ($records['biggest_win']): ?>
                            <div style="font-size: 2rem; font-weight: 900; color: var(--secondary-color);"><?= $records['biggest_win']['team_score'] ?>-<?= $records['biggest_win']['opponent_score'] ?></div>
                            <div style="font-weight: 800; font-size: 0.9rem; opacity: 0.7;">VS <?= htmlspecialchars($records['biggest_win']['opponent']) ?></div>
                        <?php else: ?>
                            <div class="text-muted">No wins recorded.</div>
                        <?php endif; ?>
                    </div>

                    <div class="record-card glass-panel animate-fade-in" style="border-left-color: var(--accent-color);">
                        <div class="stat-label mb-1">MOST APPEARANCES</div>
                        <?php if ($records['most_apps']): ?>
                            <div style="font-size: 2rem; font-weight: 900; color: var(--accent-color);"><?= htmlspecialchars($records['most_apps']['player_name']) ?></div>
                            <div style="font-weight: 800; font-size: 0.9rem; opacity: 0.7;"><?= $records['most_apps']['games_played'] ?> OPERATIONS</div>
                        <?php else: ?>
                            <div class="text-muted">No squad data.</div>
                        <?php endif; ?>
                    </div>

                    <div class="record-card glass-panel animate-fade-in" style="border-left-color: var(--text-muted);">
                        <div class="stat-label mb-1">BIGGEST DEFEAT</div>
                        <?php if ($records['biggest_defeat']): ?>
                            <div style="font-size: 2rem; font-weight: 900; color: var(--text-muted);"><?= $records['biggest_defeat']['team_score'] ?>-<?= $records['biggest_defeat']['opponent_score'] ?></div>
                            <div style="font-weight: 800; font-size: 0.9rem; opacity: 0.7;">VS <?= htmlspecialchars($records['biggest_defeat']['opponent']) ?></div>
                        <?php else: ?>
                            <div class="text-muted">Invincible so far.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Trophy Case (Placeholder logic for now as database doesn't track specific competitions won yet) -->
                <h2 class="mb-4" style="font-size: 0.8rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.15em;">Honours Cabinet</h2>
                <div class="trophy-case">
                    <!-- This section will be populated dynamically as seasons are reset -->
                     <div class="glass-panel trophy-card" style="opacity: 0.3;">
                         <div class="trophy-icon">🏆</div>
                         <h3 style="font-size: 0.9rem;">LEAGUE TITLE</h3>
                         <div style="font-size: 0.7rem; font-weight: 700; color: var(--text-muted);">AWAITING FIRST HONOUR</div>
                     </div>
                     <div class="glass-panel trophy-card" style="opacity: 0.3;">
                         <div class="trophy-icon">🥇</div>
                         <h3 style="font-size: 0.9rem;">DOMESTIC CUP</h3>
                         <div style="font-size: 0.7rem; font-weight: 700; color: var(--text-muted);">AWAITING FIRST HONOUR</div>
                     </div>
                     <div class="glass-panel trophy-card" style="opacity: 0.3;">
                         <div class="trophy-icon">✨</div>
                         <h3 style="font-size: 0.9rem;">CONTINENTAL</h3>
                         <div style="font-size: 0.7rem; font-weight: 700; color: var(--text-muted);">AWAITING FIRST HONOUR</div>
                     </div>
                </div>

                <!-- Seasonal History -->
                <h2 class="mb-4" style="font-size: 0.8rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.15em;">Historical Timeline</h2>
                <?php if (empty($history)): ?>
                    <div class="glass-panel" style="padding: 48px; text-align: center;">
                        <h3 class="mb-2">Legacies are built over time</h3>
                        <p style="color: var(--text-secondary);">Complete your first season to see it archived here.</p>
                    </div>
                <?php else: ?>
                    <div class="history-timeline">
                        <?php foreach ($history as $item): 
                            $stats = json_decode($item['stats_json'], true);
                        ?>
                            <div class="history-item glass-panel" style="padding: 32px;">
                                <div class="flex-between mb-4">
                                    <div>
                                        <div style="font-size: 0.75rem; font-weight: 800; color: var(--primary-light); text-transform: uppercase;">SEASON ARCHIVE</div>
                                        <h3 style="font-size: 1.75rem; font-weight: 900; margin: 4px 0;"><?= htmlspecialchars($item['season_label']) ?></h3>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-size: 1.5rem; font-weight: 900; color: #fff;"><?= $stats['wins'] ?>-<?= $stats['draws'] ?>-<?= $stats['losses'] ?></div>
                                        <div style="font-size: 0.7rem; font-weight: 700; color: var(--text-muted);">W / D / L</div>
                                    </div>
                                </div>
                                <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); gap: 16px;">
                                    <div>
                                        <div class="stat-label" style="font-size: 0.6rem;">CLEAN SHEETS</div>
                                        <div style="font-weight: 800;"><?= $stats['clean_sheets'] ?></div>
                                    </div>
                                    <div>
                                        <div class="stat-label" style="font-size: 0.6rem;">GOALS FOR</div>
                                        <div style="font-weight: 800;"><?= $stats['goals_for'] ?></div>
                                    </div>
                                    <div>
                                        <div class="stat-label" style="font-size: 0.6rem;">GOALS AGAINST</div>
                                        <div style="font-weight: 800;"><?= $stats['goals_against'] ?></div>
                                    </div>
                                    <div>
                                        <div class="stat-label" style="font-size: 0.6rem;">AVG RATING</div>
                                        <div style="font-weight: 800; color: var(--secondary-color);"><?= number_format($stats['avg_rating'], 2) ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </div>
        </main>
    </div>
</body>
</html>

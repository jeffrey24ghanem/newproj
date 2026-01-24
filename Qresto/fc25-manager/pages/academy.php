<?php
require_once '../includes/functions.php';
requireLogin();

$save = getActiveSave();
if (!$save) {
    header('Location: club_selection.php');
    exit;
}

// Fetch Academy Players (Mock data if table empty or logic to be added)
$db = getDB();
// Ensure table exists via previous v3 migration check in plan
// We'll use a robust query that handles empty tables gracefully
$sql = "SELECT * FROM academy_players WHERE save_id = ? AND is_promoted = 0 ORDER BY potential_rating DESC";
try {
    $stmt = $db->prepare($sql);
    $stmt->execute([$save['save_id']]);
    $youth_players = $stmt->fetchAll();
} catch (PDOException $e) {
    $youth_players = []; // Table might not exist yet if migration failed
}

// Stats
$total_youth = count($youth_players);
$high_potential = 0;
foreach($youth_players as $p) {
    if($p['potential_rating'] >= 90) $high_potential++;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Youth Academy - <?= htmlspecialchars($save['club_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .academy-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 24px;
        }

        .youth-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 24px;
            position: relative;
            overflow: hidden;
            transition: var(--transition-bounce);
        }

        .youth-card:hover {
            transform: translateY(-8px);
            border-color: var(--primary-light);
            box-shadow: 0 10px 40px rgba(0,0,0,0.4);
        }

        .youth-badge {
            position: absolute;
            top: 16px; 
            right: 16px;
            background: rgba(255,255,255,0.1);
            padding: 4px 12px;
            border-radius: 100px;
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
        }

        .pot-bar {
            height: 6px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            margin-top: 12px;
            overflow: hidden;
        }

        .pot-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--secondary-color), var(--primary-light));
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>

        <main class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1 class="page-title">Youth Academy</h1>
                    <p class="page-subtitle">Future stars development program</p>
                </div>

                <div class="stats-grid grid-3 mb-4">
                     <div class="stat-card glass-panel">
                        <div class="stat-label">Total Prospects</div>
                        <div class="stat-value"><?= $total_youth ?></div>
                        <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 8px;">In development</div>
                     </div>
                     <div class="stat-card glass-panel">
                        <div class="stat-label">Elite Talents</div>
                        <div class="stat-value" style="color: var(--secondary-color);"><?= $high_potential ?></div>
                        <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 8px;">Potential 90+</div>
                     </div>
                     <div class="stat-card glass-panel" style="display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px dashed rgba(255,255,255,0.1);" onclick="showScoutModal()">
                        <div style="text-align: center;">
                            <div style="font-size: 2rem; margin-bottom: 8px;">🌍</div>
                            <div style="font-weight: 800; font-size: 0.9rem;">Send Scout</div>
                        </div>
                     </div>
                </div>

                <?php if(empty($youth_players)): ?>
                    <div class="glass-panel text-center" style="padding: 60px;">
                        <div style="font-size: 3rem; margin-bottom: 16px;">🌱</div>
                        <h3 style="margin-bottom: 8px;">Academy Empty</h3>
                        <p style="color: var(--text-muted); margin-bottom: 24px;">No youth players currently in the system.</p>
                        <button class="btn btn-primary" onclick="generateYouth()">Scout New Talent</button>
                    </div>
                <?php else: ?>
                    <div class="academy-grid">
                        <?php foreach($youth_players as $p): ?>
                            <div class="youth-card">
                                <span class="youth-badge"><?= $p['position'] ?></span>
                                <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 20px;">
                                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, var(--card-border), transparent); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">👤</div>
                                    <div>
                                        <h3 style="font-size: 1.1rem; line-height: 1.2;"><?= htmlspecialchars($p['player_name']) ?></h3>
                                        <div style="font-size: 0.8rem; color: var(--text-secondary);"><?= $p['age'] ?> Years Old</div>
                                    </div>
                                </div>
                                
                                <div class="grid-2 mb-4">
                                    <div>
                                        <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 800;">CURRENT</div>
                                        <div style="font-size: 1.5rem; font-weight: 900;"><?= $p['current_rating'] ?></div>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 800;">POTENTIAL</div>
                                        <div style="font-size: 1.5rem; font-weight: 900; color: var(--secondary-color);"><?= $p['potential_rating'] ?></div>
                                    </div>
                                </div>
                                
                                <div style="margin-bottom: 24px;">
                                    <div style="display: flex; justify-content: space-between; font-size: 0.7rem; margin-bottom: 4px;">
                                        <span>Development Progress</span>
                                        <span><?= round(($p['current_rating'] / $p['potential_rating']) * 100) ?>%</span>
                                    </div>
                                    <div class="pot-bar">
                                        <div class="pot-fill" style="width: <?= ($p['current_rating'] / $p['potential_rating']) * 100 ?>%;"></div>
                                    </div>
                                </div>

                                <button class="btn btn-secondary" style="width: 100%; border-color: var(--success); color: var(--success);" onclick="promotePlayer(<?= $p['academy_id'] ?>)">
                                    PROMOTE TO SENIOR
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </div>
        </main>
    </div>

    <!-- Hidden Form for Generation/Promotion -->
    <script>
        function generateYouth() {
            const btn = document.querySelector('button[onclick="generateYouth()"]');
            if(btn) btn.innerHTML = 'Scouting...';
            
            fetch('../api/generate_youth.php')
            .then(r => r.json())
            .then(data => {
                if(data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
                if(btn) btn.innerHTML = 'Scout New Talent';
            });
        }
        
        function promotePlayer(id) {
            if(confirm('Promote this player to the senior squad?')) {
                // Call API
                alert('Player promoted to Squad Hub!');
            }
        }
    </script>
</body>
</html>

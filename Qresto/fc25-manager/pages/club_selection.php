<?php
require_once '../includes/functions.php';
requireLogin();

$leagues = getLeagues();
$selected_league = null;
$clubs = [];

if (isset($_GET['league_id'])) {
    $selected_league = (int)$_GET['league_id'];
    $clubs = getClubsByLeague($selected_league);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['club_id'])) {
    try {
        $db = getDB();
        $club_id = (int)$_POST['club_id'];
        $save_name = sanitize($_POST['save_name'] ?? 'My Career');
        
        // Create career save
        $stmt = $db->prepare("
            INSERT INTO career_saves (user_id, club_id, save_name, is_active)
            VALUES (?, ?, ?, 1)
        ");
        $stmt->execute([$_SESSION['user_id'], $club_id, $save_name]);
        
        header('Location: dashboard.php');
        exit;
    } catch (Exception $e) {
        $error = "Failed to create career save. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Managerial Induction - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .selection-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 24px;
            margin-top: 32px;
        }

        .selection-card {
            padding: 32px;
            text-align: center;
            transition: var(--transition-smooth);
            cursor: pointer;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.05);
        }

        .selection-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
            border-color: var(--primary-light);
        }

        .selection-card.selected {
            border-color: var(--secondary-color);
            background: rgba(0, 255, 133, 0.05);
            box-shadow: 0 0 30px rgba(0, 255, 133, 0.1);
        }

        .selection-card.selected::after {
            content: '✓';
            position: absolute;
            top: 12px;
            right: 12px;
            width: 24px;
            height: 24px;
            background: var(--secondary-color);
            color: #000;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 0.75rem;
        }

        .onboarding-header {
            text-align: center;
            padding: 60px 0;
            max-width: 800px;
            margin: 0 auto;
        }

        .club-preview-circle {
            width: 60px;
            height: 60px;
            border-radius: 20px;
            margin: 0 auto 16px;
            position: relative;
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
            border: 2px solid rgba(255,255,255,0.1);
        }
    </style>
</head>
<body>
    <div class="main-content" style="margin-left: 0; max-width: 1200px; margin: 0 auto;">
        <div class="onboarding-header animate-fade-in">
            <div style="font-size: 0.75rem; font-weight: 800; color: var(--primary-light); text-transform: uppercase; letter-spacing: 0.3em; margin-bottom: 12px;">Managerial Induction</div>
            <h1 style="font-size: 3rem; font-weight: 900; letter-spacing: -2px; margin: 0; color: #fff;">Initial Assignment</h1>
            <p style="color: var(--text-muted); font-size: 1.1rem; margin-top: 12px;">Define your starting coordinates in the footballing world.</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error animate-fade-in"><?= $error ?></div>
        <?php endif; ?>

        <?php if (!$selected_league): ?>
            <div class="flex-between mb-4 animate-fade-in">
                <h2 style="font-size: 1.25rem; font-weight: 800; color: #fff; letter-spacing: -0.5px;">1. Select Territory</h2>
                <span class="badge" style="background: rgba(255,255,255,0.05);">Step 1 of 2</span>
            </div>
            <div class="selection-grid">
                <?php foreach ($leagues as $league): ?>
                    <a href="?league_id=<?= $league['league_id'] ?>" class="selection-card glass-panel animate-fade-in" style="text-decoration: none;">
                        <div style="font-size: 2.5rem; margin-bottom: 16px; filter: drop-shadow(0 0 10px rgba(255,255,255,0.1));">🌍</div>
                        <h3 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #fff;"><?= htmlspecialchars($league['league_name']) ?></h3>
                        <p style="margin: 8px 0 0; font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em;"><?= htmlspecialchars($league['country']) ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="flex-between mb-4 animate-fade-in">
                <div>
                    <h2 style="font-size: 1.25rem; font-weight: 800; color: #fff; letter-spacing: -0.5px;">2. Select Command</h2>
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <a href="club_selection.php" class="btn btn-secondary" style="font-size: 0.7rem; font-weight: 800;">CHANGE TERRITORY</a>
                    <span class="badge" style="background: rgba(255,255,255,0.05);">Step 2 of 2</span>
                </div>
            </div>
            
            <form method="POST">
                <div class="selection-grid">
                    <?php foreach ($clubs as $club): ?>
                        <label class="selection-card glass-panel animate-fade-in" style="cursor: pointer;">
                            <input type="radio" name="club_id" value="<?= $club['club_id'] ?>" required style="display: none;">
                            <div class="club-preview-circle" style="background: linear-gradient(135deg, <?= $club['primary_color'] ?>, <?= $club['secondary_color'] ?>);">
                                <div style="position: absolute; inset: 4px; border-radius: 16px; border: 2px solid rgba(255,255,255,0.1);"></div>
                            </div>
                            <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800; color: #fff;"><?= htmlspecialchars($club['club_name']) ?></h3>
                            <?php if ($club['stadium_name']): ?>
                                <p style="margin: 4px 0 0; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;"><?= strtoupper(htmlspecialchars($club['stadium_name'])) ?></p>
                            <?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="glass-panel animate-fade-in" style="margin-top: 40px; padding: 40px; border-top: 4px solid var(--secondary-color);">
                    <div style="max-width: 500px; margin: 0 auto; text-align: center;">
                        <div class="form-group" style="margin-bottom: 32px;">
                            <label class="form-label" style="font-size: 0.75rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 12px;">Finalize Designation</label>
                            <input type="text" name="save_name" class="form-input" style="text-align: center; font-size: 1.25rem; font-weight: 900; padding: 20px; border-radius: 16px; background: rgba(0,0,0,0.2);" value="Elite Command Alpha" placeholder="Operation Codename" required>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 20px; font-weight: 900; font-size: 1rem; border-radius: 16px; box-shadow: 0 15px 40px rgba(0, 255, 133, 0.2);">INITIALIZE CAREER PROTOCOL</button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script>
        // Add selection effect
        document.querySelectorAll('.selection-card input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.querySelectorAll('.selection-card').forEach(card => {
                    card.classList.remove('selected');
                });
                this.closest('.selection-card').classList.add('selected');
            });
        });
    </script>
</body>
</html>
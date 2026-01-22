<?php
require_once '../includes/functions.php';
requireLogin();

$save = getActiveSave(); // Current active save for sidebar colors/info
$user = getCurrentUser();
$db = getDB();

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Switch Active Save
    if (isset($_POST['action']) && $_POST['action'] === 'switch_save') {
        $new_save_id = (int)$_POST['save_id'];
        $stmt = $db->prepare("UPDATE career_saves SET is_active = 0 WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $stmt = $db->prepare("UPDATE career_saves SET is_active = 1 WHERE save_id = ? AND user_id = ?");
        if ($stmt->execute([$new_save_id, $_SESSION['user_id']])) {
            $_SESSION['success'] = "Switched command to " . sanitize($_POST['save_name']) . "!";
        }
        header('Location: dashboard.php');
        exit;
    }

    // 2. Rename Career Save
    if (isset($_POST['action']) && $_POST['action'] === 'rename_save') {
        $save_id = (int)$_POST['save_id'];
        $new_name = sanitize($_POST['new_name']);
        $stmt = $db->prepare("UPDATE career_saves SET save_name = ? WHERE save_id = ? AND user_id = ?");
        if ($stmt->execute([$new_name, $save_id, $_SESSION['user_id']])) {
            $_SESSION['success'] = "Career reassigned as: $new_name";
        }
        header('Location: settings.php');
        exit;
    }

    // 3. Delete Career Save
    if (isset($_POST['action']) && $_POST['action'] === 'delete_save') {
        $save_id = (int)$_POST['save_id'];
        $stmt = $db->prepare("SELECT COUNT(*) FROM career_saves WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        if ($stmt->fetchColumn() > 1) {
            $stmt = $db->prepare("DELETE FROM career_saves WHERE save_id = ? AND user_id = ?");
            if ($stmt->execute([$save_id, $_SESSION['user_id']])) {
                $_SESSION['success'] = "Archive purged. Career data deleted.";
                // Activate another if active was deleted
                $stmt = $db->prepare("SELECT save_id FROM career_saves WHERE user_id = ? AND is_active = 1");
                $stmt->execute([$_SESSION['user_id']]);
                if (!$stmt->fetch()) {
                    $stmt = $db->prepare("UPDATE career_saves SET is_active = 1 WHERE user_id = ? LIMIT 1");
                    $stmt->execute([$_SESSION['user_id']]);
                }
            }
        } else {
            $_SESSION['error'] = "Protocol Error: Cannot delete your final remaining career save.";
        }
        header('Location: settings.php');
        exit;
    }

    // 4. Update Account
    if (isset($_POST['action']) && $_POST['action'] === 'update_account') {
        $new_username = sanitize($_POST['username']);
        $new_email = sanitize($_POST['email']);
        // Simplified update (password would need hashing and old pass verification in production)
        $stmt = $db->prepare("UPDATE users SET username = ?, email = ? WHERE user_id = ?");
        if ($stmt->execute([$new_username, $new_email, $_SESSION['user_id']])) {
            $_SESSION['success'] = "Manager profile synchronized.";
        }
        header('Location: settings.php');
        exit;
    }
}

// Get all saves with summary stats
$stmt = $db->prepare("
    SELECT 
        cs.*, 
        c.club_name, 
        l.league_name, 
        c.primary_color, 
        c.secondary_color,
        (SELECT COUNT(*) FROM matches m WHERE m.save_id = cs.save_id) as matches_played,
        (SELECT COUNT(*) FROM matches m WHERE m.save_id = cs.save_id AND m.result = 'win') as wins,
        (SELECT player_name FROM players p WHERE p.save_id = cs.save_id ORDER BY goals DESC LIMIT 1) as top_scorer
    FROM career_saves cs
    JOIN clubs c ON cs.club_id = c.club_id
    JOIN leagues l ON c.league_id = l.league_id
    WHERE cs.user_id = ?
    ORDER BY cs.is_active DESC, cs.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$all_saves = $stmt->fetchAll();

// Calculate next season for the active save
$next_season_calc = 'Next Season';
if ($save) {
    $parts = explode('/', $save['season']);
    if (count($parts) == 2) {
        $next_season_calc = ($parts[0] + 1) . '/' . ($parts[1] + 1);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Settings - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --primary-color: <?= $save ? $save['primary_color'] : '#1a1a2e' ?>;
            --secondary-color: <?= $save ? $save['secondary_color'] : '#00ff85' ?>;
        }

        .manager-header {
            padding: 40px;
            border-radius: 24px;
            margin-bottom: 40px;
            display: flex;
            align-items: center;
            gap: 32px;
            position: relative;
            overflow: hidden;
        }

        .manager-avatar {
            width: 100px;
            height: 100px;
            background: var(--primary-color);
            border-radius: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: #fff;
            font-weight: 900;
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
            border: 2px solid rgba(255,255,255,0.1);
        }

        .saves-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 24px;
        }

        .command-card {
            border-radius: 24px;
            overflow: hidden;
            transition: var(--transition-smooth);
            position: relative;
        }

        .command-card.active {
            border: 1px solid rgba(124, 58, 237, 0.3);
            box-shadow: 0 0 30px rgba(124, 58, 237, 0.1);
        }

        .command-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
        }

        .card-accent {
            height: 4px;
            width: 100%;
        }

        .progression-bar {
            height: 6px;
            background: rgba(255,255,255,0.05);
            border-radius: 3px;
            margin: 20px 0;
            overflow: hidden;
        }

        .progression-fill {
            height: 100%;
            background: var(--primary-light);
            box-shadow: 0 0 10px var(--primary-light);
        }

        .card-actions {
            background: rgba(0,0,0,0.1);
            padding: 16px 24px;
            display: flex;
            gap: 12px;
            border-top: 1px solid rgba(255,255,255,0.03);
        }

        .stat-mini-val {
            font-weight: 900;
            color: #fff;
            font-size: 1.25rem;
            letter-spacing: -0.5px;
        }

        .badge-command {
            position: absolute;
            top: 24px;
            right: 24px;
            padding: 4px 12px;
            background: var(--primary-light);
            color: #fff;
            font-weight: 900;
            font-size: 0.65rem;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }
        </style>
</head>
<body>
    <div class="dashboard">
        <?php if ($save) include '../includes/navbar.php'; ?>

        <main class="main-content" style="<?= !$save ? 'margin-left: 0; max-width: 1100px; margin: 0 auto;' : '' ?>">
            <div class="content-inner">
                <div class="page-header">
                    <h1 class="page-title">Command Center</h1>
                    <p class="page-subtitle">Governance over your football empire & career archives</p>
                </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error"><?= $_SESSION['error'] ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Profile Header -->
            <div class="manager-header glass-panel animate-fade-in">
                <div class="manager-avatar"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
                <div style="flex:1;">
                    <div style="font-size: 0.75rem; font-weight: 800; color: var(--primary-light); text-transform: uppercase; letter-spacing: 0.15em; margin-bottom: 4px;">Verified Manager</div>
                    <h2 style="margin:0; font-size: 2.2rem; font-weight: 900; color: #fff; letter-spacing: -1px;"><?= htmlspecialchars($user['username']) ?></h2>
                    <div style="display: flex; gap: 24px; margin-top: 16px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 1rem;">💼</span>
                            <span style="font-size: 0.85rem; font-weight: 700; color: var(--text-muted);"><?= count($all_saves) ?> CAREERS FOUND</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 1rem;">📅</span>
                            <span style="font-size: 0.85rem; font-weight: 700; color: var(--text-muted);">MEMBER SINCE <?= (!empty($user['created_at']) && $user['created_at'] !== '0000-00-00 00:00:00') ? strtoupper(date('M Y', strtotime($user['created_at']))) : 'NEW MANAGER' ?></span>
                        </div>
                    </div>
                </div>
                <button onclick="document.getElementById('accountModal').classList.add('active')" class="btn btn-secondary" style="padding: 12px 24px; font-weight: 800; font-size: 0.75rem;">EDIT PROFILE</button>
            </div>

            <!-- Global Actions -->
            <div style="margin-bottom: 40px; display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px;">
                <div class="glass-panel animate-fade-in" style="padding: 32px; border-left: 4px solid var(--secondary-color);">
                    <div class="flex-between">
                        <div>
                            <h3 style="margin:0; font-size: 1.4rem; font-weight: 900; color: #fff;">SEASON FINALIZATION</h3>
                            <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 4px;">Archive current stats and proceed to <?= $next_season_calc ?>.</p>
                        </div>
                        <button onclick="triggerNewSeason()" class="btn btn-secondary" style="border-color: var(--secondary-color); color: var(--secondary-color); font-weight: 900;">START NEW SEASON</button>
                    </div>
                </div>

                <div class="glass-panel animate-fade-in" style="padding: 32px; border-left: 4px solid var(--primary-light);">
                    <div class="flex-between">
                        <div>
                            <h3 style="margin:0; font-size: 1.4rem; font-weight: 900; color: #fff;">EXPAND OPERATIONS</h3>
                            <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 4px;">Initialize a completely new managerial career.</p>
                        </div>
                        <a href="club_selection.php" class="btn btn-primary" style="font-weight: 900;">CREATE NEW CAREER</a>
                    </div>
                </div>
            </div>

            <div class="section-header flex-between">
                <h2 class="section-title">Career Archives</h2>
                <span class="badge" style="background: rgba(255,255,255,0.05);"><?= count($all_saves) ?> SAVES</span>
            </div>

            <div class="saves-grid">
                <?php foreach ($all_saves as $cs): 
                    $win_rate = $cs['matches_played'] > 0 ? round(($cs['wins'] / $cs['matches_played']) * 100) : 0;
                    $progress = min(($cs['matches_played'] / 50) * 100, 100); 
                ?>
                    <div class="command-card glass-panel animate-fade-in <?= $cs['is_active'] ? 'active' : '' ?>">
                        <div class="card-accent" style="background: <?= $cs['primary_color'] ?>"></div>
                        
                        <?php if ($cs['is_active']): ?>
                            <div class="badge-command">ACTIVE COMMAND</div>
                        <?php endif; ?>

                        <div style="padding: 32px;">
                            <div class="flex-between" style="align-items: flex-start;">
                                <div>
                                    <div style="font-size: 0.7rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 2px;">Career ID: #<?= $cs['save_id'] ?></div>
                                    <h3 style="margin: 0; font-size: 1.5rem; font-weight: 900; color: #fff; letter-spacing: -0.5px;"><?= htmlspecialchars($cs['save_name']) ?></h3>
                                </div>
                                <div style="font-weight: 900; color: var(--primary-light); font-size: 1.1rem;">S<?= $cs['season'] ?></div>
                            </div>
                            
                            <div style="margin-top: 16px; padding: 12px; border-radius: 12px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.03);">
                                <div style="color: <?= $cs['secondary_color'] ?>; font-weight: 800; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em;"><?= htmlspecialchars($cs['club_name']) ?></div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 2px;"><?= htmlspecialchars($cs['league_name']) ?></div>
                            </div>

                            <div class="stats-row flex-between" style="margin-top: 24px;">
                                <div class="stat-mini">
                                    <div class="stat-mini-val"><?= $cs['matches_played'] ?></div>
                                    <div style="font-size: 0.65rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Matches</div>
                                </div>
                                <div class="stat-mini">
                                    <div class="stat-mini-val"><?= $win_rate ?>%</div>
                                    <div style="font-size: 0.65rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Win Rate</div>
                                </div>
                                <div class="stat-mini" style="text-align: right;">
                                    <div class="stat-mini-val" style="font-size: 1rem;"><?= $cs['top_scorer'] ?: '---' ?></div>
                                    <div style="font-size: 0.65rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Top Scorer</div>
                                </div>
                            </div>

                            <div class="progression-bar">
                                <div class="progression-fill" style="width: <?= $progress ?>%; background: <?= $cs['secondary_color'] ?>; box-shadow: 0 0 10px <?= $cs['secondary_color'] ?>;"></div>
                            </div>
                        </div>

                        <div class="card-actions">
                            <?php if (!$cs['is_active']): ?>
                                <form method="POST" style="flex: 2;">
                                    <input type="hidden" name="action" value="switch_save">
                                    <input type="hidden" name="save_id" value="<?= $cs['save_id'] ?>">
                                    <input type="hidden" name="save_name" value="<?= htmlspecialchars($cs['save_name']) ?>">
                                    <button type="submit" class="btn btn-primary" style="width: 100%; font-size: 0.7rem; font-weight: 800; padding: 10px;">REASSIGN COMMAND</button>
                                </form>
                            <?php else: ?>
                                <a href="dashboard.php" class="btn btn-primary" style="flex: 2; text-decoration: none; text-align: center; font-size: 0.7rem; font-weight: 800; padding: 10px;">RESUME ARCHIVE</a>
                            <?php endif; ?>
                            
                            <button onclick="openRenameModal(<?= $cs['save_id'] ?>, '<?= addslashes($cs['save_name']) ?>')" class="btn btn-secondary" style="flex: 1; font-size: 0.7rem; font-weight: 800;">RENAME</button>
                            
                            <?php if (count($all_saves) > 1): ?>
                                <form method="POST" onsubmit="return confirm('WARNING: ARCHIVE DELETION IS IRREVERSIBLE. Proceed?');" style="display:flex;">
                                    <input type="hidden" name="action" value="delete_save">
                                    <input type="hidden" name="save_id" value="<?= $cs['save_id'] ?>">
                                    <button type="submit" class="btn btn-secondary" style="width: 38px; height: 38px; padding: 0; color: var(--danger);">✕</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Security & Logout -->
            <div class="mt-5" style="border-top: 1px solid var(--glass-border); padding-top: 30px; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3 style="margin:0;">System Access</h3>
                    <p style="color: var(--text-secondary); font-size: 0.85rem;">Last authorized access: <?= date('Y-m-d H:i') ?></p>
                </div>
                <a href="../api/logout.php" class="btn btn-danger" onclick="return confirm('Terminate session and logout?');">
                    Logout Safely
                </a>
            </div>
            </div>
        </main>
    </div>

    <!-- Rename Modal -->
    <div id="renameModal" class="modal">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h2>Reassign Career</h2>
                <button class="modal-close" onclick="closeModals()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="rename_save">
                <input type="hidden" name="save_id" id="rename_save_id">
                <div class="form-group">
                    <label class="form-label">New Designation</label>
                    <input type="text" name="new_name" id="rename_input" class="form-input" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Apply Update</button>
            </form>
        </div>
    </div>

    <!-- Account Modal -->
    <div id="accountModal" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2>Manager Profile Settings</h2>
                <button class="modal-close" onclick="closeModals()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_account">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-input" value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-input" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
                <div class="alert alert-info" style="font-size: 0.8rem;">
                    🔒 Password updates are restricted to the main terminal login for security.
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Synchronize Profile</button>
            </form>
        </div>
    </div>

    <script>
        function openRenameModal(id, currentName) {
            document.getElementById('rename_save_id').value = id;
            document.getElementById('rename_input').value = currentName;
            document.getElementById('renameModal').classList.add('active');
        }
        function closeModals() {
            document.querySelectorAll('.modal').forEach(m => m.classList.remove('active'));
        }
        async function triggerNewSeason() {
            if (!confirm("CRITICAL PROTOCOL: finalizing this season will archive all current match data and reset player seasonal stats. Proceed to <?= $next_season_calc ?>?")) return;
            
            try {
                const response = await fetch('../api/reset_season.php', { method: 'POST' });
                const data = await response.json();
                
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Command Failed: ' + data.message);
                }
            } catch (error) {
                alert('Connection Error: Protocol interrupted.');
            }
        }
        window.onclick = function(e) { if (e.target.classList.contains('modal')) closeModals(); }
    </script>
</body>
</html>
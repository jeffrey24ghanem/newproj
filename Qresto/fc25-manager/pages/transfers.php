<?php
require_once '../includes/functions.php';
requireLogin();

$save = getActiveSave();
if (!$save) {
    header('Location: club_selection.php');
    exit;
}

$db = getDB();
$scout_intel = getScoutingIntelligence($save['save_id']);
$season_stats = getSeasonStats($save['save_id']);

// Handle transfer operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_target') {
        $player_name = sanitize($_POST['player_name']);
        $current_club = sanitize($_POST['current_club'] ?? '');
        $position = sanitize($_POST['position']);
        $age = isset($_POST['age']) && $_POST['age'] !== '' ? (int)$_POST['age'] : null;
        $overall = isset($_POST['overall']) && $_POST['overall'] !== '' ? (int)$_POST['overall'] : null;
        $potential = isset($_POST['potential']) && $_POST['potential'] !== '' ? (int)$_POST['potential'] : null;
        $value = isset($_POST['value']) && $_POST['value'] !== '' ? (float)$_POST['value'] : null;
        $priority = sanitize($_POST['priority']);
        $notes = sanitize($_POST['notes'] ?? '');
        
        $stmt = $db->prepare("
            INSERT INTO transfer_targets (save_id, player_name, current_club, position, age, overall_rating, potential_rating, estimated_value, priority, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        if ($stmt->execute([$save['save_id'], $player_name, $current_club, $position, $age, $overall, $potential, $value, $priority, $notes])) {
            $_SESSION['success'] = "Transfer target added to scouting list!";
        }
        header('Location: transfers.php');
        exit;
    }
    
    if (isset($_POST['action']) && $_POST['action'] === 'complete_transfer') {
        $target_id = (int)$_POST['target_id'];
        $transfer_type = sanitize($_POST['transfer_type']);
        $fee = (float)$_POST['transfer_fee'];
        $wage = (float)$_POST['wage'];
        $notes = sanitize($_POST['transfer_notes'] ?? '');
        
        // Get target details
        $stmt = $db->prepare("SELECT * FROM transfer_targets WHERE target_id = ?");
        $stmt->execute([$target_id]);
        $target = $stmt->fetch();
        
        if ($target && $transfer_type == 'in') {
            // Add to squad
            $form = 7.0;
            $pot = $target['potential_rating'] ?? $target['overall_rating'];
            $bench_score = calculateBenchScore($target['overall_rating'], $form);
            
            $stmt = $db->prepare("
                INSERT INTO players (save_id, player_name, position, age, overall_rating, potential_rating, contract_type, weekly_wage, form_rating, bench_score)
                VALUES (?, ?, ?, ?, ?, ?, 'rotation', ?, ?, ?)
            ");
            $stmt->execute([$save['save_id'], $target['player_name'], $target['position'], $target['age'], $target['overall_rating'], $pot, $wage, $form, $bench_score]);
        }
        
        // Record in history
        $stmt = $db->prepare("
            INSERT INTO transfer_history (save_id, player_name, transfer_type, from_club, to_club, transfer_fee, wage, transfer_date, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), ?)
        ");
        $from = $transfer_type == 'in' ? $target['current_club'] : $save['club_name'];
        $to = $transfer_type == 'in' ? $save['club_name'] : ($_POST['to_club'] ?? 'Undefined');
        $stmt->execute([$save['save_id'], $target['player_name'], $transfer_type, $from, $to, $fee, $wage, $notes]);
        
        // Update target status
        $stmt = $db->prepare("UPDATE transfer_targets SET status = 'completed' WHERE target_id = ?");
        $stmt->execute([$target_id]);
        
        $_SESSION['success'] = "Transfer finalized! Squad updated.";
        header('Location: transfers.php');
        exit;
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete_target') {
        $target_id = (int)$_POST['target_id'];
        $stmt = $db->prepare("DELETE FROM transfer_targets WHERE target_id = ? AND save_id = ?");
        $stmt->execute([$target_id, $save['save_id']]);
        $_SESSION['success'] = "Target removed!";
        header('Location: transfers.php');
        exit;
    }
}

// Get active targets
$stmt = $db->prepare("
    SELECT * FROM transfer_targets 
    WHERE save_id = ? AND status != 'completed'
    ORDER BY 
        CASE priority 
            WHEN 'high' THEN 1 
            WHEN 'medium' THEN 2 
            ELSE 3 
        END,
        created_at DESC
");
$stmt->execute([$save['save_id']]);
$targets = $stmt->fetchAll();

// Get transfer history
$stmt = $db->prepare("
    SELECT * FROM transfer_history
    WHERE save_id = ?
    ORDER BY transfer_date DESC
    LIMIT 10
");
$stmt->execute([$save['save_id']]);
$history = $stmt->fetchAll();

// Handle Search
$search_results = [];
if (isset($_GET['search_query']) || isset($_GET['search_pos'])) {
    $s_query = sanitize($_GET['search_query'] ?? '');
    $s_pos = sanitize($_GET['search_pos'] ?? '');
    
    // Global Search (ignore save_id for inactive/imported players to ensure they are found)
    $sql = "SELECT * FROM players WHERE is_active = 0";
    $params = []; // No save_id param needed for global pool
    
    if ($s_query) {
        $sql .= " AND player_name LIKE ?";
        $params[] = "%$s_query%";
    }
    if ($s_pos) {
        $sql .= " AND position = ?";
        $params[] = $s_pos;
    }
    
    // Group by name to avoid duplicates if multiple saves have imports
    $sql .= " GROUP BY player_name ORDER BY overall_rating DESC LIMIT 50";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $search_results = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Strategy Hub - <?= htmlspecialchars($save['club_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --primary-color: <?= $save['primary_color'] ?>;
            --secondary-color: <?= $save['secondary_color'] ?>;
        }

        .scouting-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 24px;
            margin-top: 32px;
        }

        .scout-card {
            border-radius: 20px;
            overflow: hidden;
            transition: var(--transition-smooth);
            position: relative;
        }

        .scout-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
            border-color: rgba(255,255,255,0.1);
        }

        .ovr-pot-bar {
            height: 6px;
            background: rgba(255,255,255,0.05);
            border-radius: 3px;
            margin: 12px 0;
            position: relative;
            overflow: hidden;
        }

        .ovr-fill {
            height: 100%;
            background: var(--secondary-color);
            position: absolute;
            left: 0; top: 0; z-index: 2;
            box-shadow: 0 0 10px var(--secondary-color);
        }

        .pot-fill {
            height: 100%;
            background: rgba(124, 58, 237, 0.3);
            position: absolute;
            left: 0; top: 0; z-index: 1;
        }

        .intel-header {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }

        .intel-box {
            padding: 24px;
            border-radius: 20px;
            position: relative;
            overflow: hidden;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div class="flex-between">
                    <div>
                        <h1 class="page-title">Recruitment Hub</h1>
                        <p class="page-subtitle">Strategic scouting and transfer management</p>
                    </div>
                    <button onclick="showAddTargetModal()" class="btn btn-primary">+ New Scouting Assignment</button>
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <!-- Strategy Dashboard -->
            <div class="intel-header">
                <div class="stat-card glass-panel animate-fade-in <?= !empty($scout_intel['critical_needs']) ? '' : '' ?>" style="<?= !empty($scout_intel['critical_needs']) ? 'border-color: rgba(239, 68, 68, 0.2);' : '' ?>">
                    <div class="stat-label">Squad Vulnerability</div>
                    <div class="stat-value" style="font-size: 1.1rem; color: <?= !empty($scout_intel['critical_needs']) ? 'var(--danger)' : 'var(--success)' ?>">
                        <?= !empty($scout_intel['critical_needs']) ? 'LOW DEPTH: ' . strtoupper(implode(', ', $scout_intel['critical_needs'])) : 'MAXIMUM DEPTH' ?>
                    </div>
                    <div class="stat-change" style="font-size: 0.7rem;"><?= !empty($scout_intel['critical_needs']) ? 'IMMEDIATE FOCUS REQUIRED' : 'SQUAD BALANCED' ?></div>
                </div>
                <div class="stat-card glass-panel animate-fade-in">
                    <div class="stat-label">Active Targets</div>
                    <div class="stat-value"><?= count($targets) ?></div>
                    <div class="stat-change" style="font-size: 0.7rem;">SCOUTING REPORTS</div>
                </div>
                <div class="stat-card glass-panel animate-fade-in">
                    <div class="stat-label">Financial Outlook</div>
                    <div class="stat-value" style="font-size: 1.1rem; color: var(--primary-light);">PROSPEROUS</div>
                    <div class="stat-change" style="font-size: 0.7rem;">TRANSFER BUDGET OPTIMAL</div>
                </div>
            </div>

            <!-- Search Section -->
            <div class="glass-panel" style="padding: 24px; margin-bottom: 32px;">
                <form method="GET" class="flex-between" style="gap: 16px; align-items: flex-end;">
                    <div class="form-group" style="flex: 1; margin:0;">
                         <label class="form-label">Search Database</label>
                        <input type="text" name="search_query" class="form-input" placeholder="Player name..." value="<?= htmlspecialchars($_GET['search_query'] ?? '') ?>">
                    </div>
                    <div class="form-group" style="width: 150px; margin:0;">
                        <label class="form-label">Position</label>
                        <select name="search_pos" class="form-select">
                            <option value="">Any</option>
                            <option value="GK" <?= ($_GET['search_pos']??'')=='GK'?'selected':'' ?>>GK</option>
                            <option value="CB" <?= ($_GET['search_pos']??'')=='CB'?'selected':'' ?>>CB</option>
                            <option value="CDM" <?= ($_GET['search_pos']??'')=='CDM'?'selected':'' ?>>CDM</option>
                            <option value="CM" <?= ($_GET['search_pos']??'')=='CM'?'selected':'' ?>>CM</option>
                            <option value="CAM" <?= ($_GET['search_pos']??'')=='CAM'?'selected':'' ?>>CAM</option>
                            <option value="ST" <?= ($_GET['search_pos']??'')=='ST'?'selected':'' ?>>ST</option>
                            <option value="LW" <?= ($_GET['search_pos']??'')=='LW'?'selected':'' ?>>LW</option>
                            <option value="RW" <?= ($_GET['search_pos']??'')=='RW'?'selected':'' ?>>RW</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="height: 48px;">Search</button>
                    <a href="transfers.php" class="btn btn-secondary" style="height: 48px; line-height: 48px;">Clear</a>
                </form>

                <?php if (!empty($search_results)): ?>
                    <div class="table-container mt-4">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Pos</th>
                                    <th>Age</th>
                                    <th>OVR</th>
                                    <th>POT</th>
                                    <th>Value</th>
                                    <th>Wage</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($search_results as $p): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($p['player_name']) ?></strong></td>
                                        <td><span class="badge badge-rotation"><?= $p['position'] ?></span></td>
                                        <td><?= $p['age'] ?></td>
                                        <td style="font-weight:bold; color: var(--secondary-color);"><?= $p['overall_rating'] ?></td>
                                        <td style="color: #a78bfa;"><?= $p['potential_rating'] ?></td>
                                        <td><?= $p['market_value'] ?></td>
                                        <td><?= $p['wage'] ?></td>
                                        <td>
                                            <form method="POST">
                                                <input type="hidden" name="action" value="add_target">
                                                <input type="hidden" name="player_name" value="<?= htmlspecialchars($p['player_name']) ?>">
                                                <input type="hidden" name="position" value="<?= $p['position'] ?>">
                                                <input type="hidden" name="age" value="<?= $p['age'] ?>">
                                                <input type="hidden" name="overall" value="<?= $p['overall_rating'] ?>">
                                                <input type="hidden" name="potential" value="<?= $p['potential_rating'] ?>">
                                                <input type="hidden" name="value" value="<?= parseCurrency($p['market_value']) ?>">
                                                <input type="hidden" name="priority" value="medium">
                                                <input type="hidden" name="notes" value="Scouted via database search.">
                                                <button type="submit" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.8rem;">Shortlist</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php elseif (isset($_GET['search_query'])): ?>
                    <p class="mt-4 text-center" style="color: var(--text-muted);">No players found matching criteria.</p>
                <?php endif; ?>
            </div>

            <h2 class="mb-3">Scouting Shortlist</h2>
            <?php if (!empty($targets)): ?>
                <div class="scouting-grid">
                    <?php foreach ($targets as $target): 
                        $scoring = getTargetScoring($target);
                        $pos_group = 'Other';
                        if ($target['position'] == 'GK') $pos_group = 'Goalkeepers';
                        elseif (in_array($target['position'], ['LB', 'CB', 'RB'])) $pos_group = 'Defenders';
                        elseif (in_array($target['position'], ['CDM', 'CM', 'CAM'])) $pos_group = 'Midfielders';
                        elseif (in_array($target['position'], ['LW', 'RW', 'ST'])) $pos_group = 'Attackers';
                        
                        $is_critical = in_array($pos_group, $scout_intel['critical_needs']);
                    ?>
                        <div class="scout-card glass-panel animate-fade-in">
                            <div style="padding: 24px; border-bottom: 1px solid rgba(255,255,255,0.03); display: flex; justify-content: space-between; align-items: flex-start;">
                                <div>
                                    <h3 style="margin:0; font-size: 1.25rem; font-weight: 800; color: #fff; letter-spacing: -0.5px;"><?= htmlspecialchars($target['player_name']) ?></h3>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; margin-top: 4px;">
                                        <?= $target['position'] ?> <span style="margin: 0 4px; opacity: 0.3;">/</span> <?= htmlspecialchars($target['current_club'] ?? 'Free Agent') ?>
                                    </div>
                                </div>
                                <span class="badge" style="background: rgba(124, 58, 237, 0.1); color: var(--primary-light); border: 1px solid rgba(124, 58, 237, 0.2); font-size: 0.7rem; font-weight: 800;"><?= strtoupper($scoring['verdict']) ?></span>
                            </div>
                            
                            <div style="padding: 24px;">
                                <?php if ($is_critical): ?>
                                    <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: var(--danger); padding: 6px 12px; border-radius: 8px; font-size: 0.65rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 16px; display: inline-block;">⚠️ Critical Need</div>
                                <?php endif; ?>

                                <div class="flex-between" style="font-size: 0.75rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 8px;">
                                    <span>Analysis Rating</span>
                                    <span style="color: #fff;"><?= $target['overall_rating'] ?? '?' ?> <span style="opacity: 0.3;">/</span> <?= $target['potential_rating'] ?? '?' ?></span>
                                </div>
                                
                                <div class="ovr-pot-bar">
                                    <div class="ovr-fill" style="width: <?= $target['overall_rating'] ?? 0 ?>%;"></div>
                                    <div class="pot-fill" style="width: <?= $target['potential_rating'] ?? 0 ?>%;"></div>
                                </div>

                                <div class="flex-between mt-4">
                                    <div style="font-weight: 900; font-size: 1.4rem; color: #fff; letter-spacing: -0.5px;"><?= $target['estimated_value'] ? formatCurrency($target['estimated_value']) : '???' ?></div>
                                    <div style="font-size: 0.8rem; color: var(--text-muted); font-weight: 700;"><?= $target['age'] ?? '??' ?> <span style="font-weight: 400; opacity: 0.5;">YRS</span></div>
                                </div>

                                <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 16px; line-height: 1.6; font-style: italic; min-height: 40px;">
                                    <?= $target['notes'] ? '"' . htmlspecialchars($target['notes']) . '"' : 'Scouting department still drafting evaluation notes.' ?>
                                </div>
                            </div>

                            <div style="padding: 16px 24px; background: rgba(0,0,0,0.1); display: flex; gap: 12px;">
                                <?php if ($target['overall_rating']): ?>
                                    <button onclick="showCompleteTransferModal(<?= $target['target_id'] ?>, '<?= addslashes($target['player_name']) ?>')" class="btn btn-primary" style="flex:1; padding: 10px; font-size: 0.75rem; font-weight: 800;">SIGN PLAYER</button>
                                <?php else: ?>
                                    <button class="btn btn-secondary" style="flex:1; opacity: 0.5; cursor: not-allowed; font-size: 0.75rem;">SCOUT PENDING</button>
                                <?php endif; ?>
                                
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Remove target?');">
                                    <input type="hidden" name="action" value="delete_target">
                                    <input type="hidden" name="target_id" value="<?= $target['target_id'] ?>">
                                    <button type="submit" class="btn btn-secondary" style="width: 38px; height: 38px; padding: 0; color: var(--danger);">✕</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info" style="margin-top: 20px;">Your scouting board is currently empty.</div>
            <?php endif; ?>

            <!-- Transfer Log -->
            <?php if (!empty($history)): ?>
                <h2 class="mt-5 mb-2">Club Recruitment Log</h2>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Player</th>
                                <th>Type</th>
                                <th>Context</th>
                                <th>Fee</th>
                                <th>Wage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $transfer): ?>
                                <tr>
                                    <td><?= date('M d', strtotime($transfer['transfer_date'])) ?></td>
                                    <td><strong><?= htmlspecialchars($transfer['player_name']) ?></strong></td>
                                    <td>
                                        <span class="badge badge-<?= in_array($transfer['transfer_type'], ['in', 'loan_in']) ? 'success' : 'danger' ?>">
                                            <?= strtoupper(str_replace('_', ' ', $transfer['transfer_type'])) ?>
                                        </span>
                                    </td>
                                    <td style="font-size: 0.85rem; color: var(--text-secondary);">
                                        <?= htmlspecialchars($transfer['transfer_type'] == 'in' ? 'From ' . ($transfer['from_club'] ?: 'Free Agency') : 'To ' . ($transfer['to_club'] ?: 'Undefined')) ?>
                                    </td>
                                    <td style="font-weight: bold; color: var(--secondary-color);"><?= formatCurrency($transfer['transfer_fee']) ?></td>
                                    <td><?= formatCurrency($transfer['wage']) ?>/w</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Modals -->
    <div id="addTargetModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">New Scouting Assignment</h2>
                <button class="modal-close" onclick="closeModals()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_target">
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Player Name *</label>
                        <input type="text" name="player_name" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Current Club</label>
                        <input type="text" name="current_club" class="form-input">
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Position *</label>
                        <select name="position" class="form-select" required>
                            <option value="GK">GK</option>
                            <optgroup label="Defense">
                                <option value="CB">CB</option><option value="LB">LB</option><option value="RB">RB</option>
                            </optgroup>
                            <optgroup label="Midfield">
                                <option value="CDM">CDM</option><option value="CM">CM</option><option value="CAM">CAM</option>
                            </optgroup>
                            <optgroup label="Attack">
                                <option value="LW">LW</option><option value="RW">RW</option><option value="ST">ST</option>
                            </optgroup>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Age</label>
                        <input type="number" name="age" class="form-input" min="15" max="45">
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label">OVR</label>
                        <input type="number" name="overall" class="form-input" min="1" max="99">
                    </div>
                    <div class="form-group">
                        <label class="form-label">POT</label>
                        <input type="number" name="potential" class="form-input" min="1" max="99">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Value (£)</label>
                        <input type="number" name="value" class="form-input">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Priority</label>
                    <select name="priority" class="form-select">
                        <option value="high">High - Essential signing</option>
                        <option value="medium" selected>Medium - Normal scouting</option>
                        <option value="low">Low - Watch list</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Scout Observations</label>
                    <textarea name="notes" class="form-textarea" placeholder="Key strengths, weaknesses, or character traits..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Finalize Report</button>
            </form>
        </div>
    </div>

    <div id="completeTransferModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Finalize Acquisition</h2>
                <button class="modal-close" onclick="closeModals()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="complete_transfer">
                <input type="hidden" name="target_id" id="complete_target_id">
                <h3 id="complete_player_name" style="text-align:center; color: var(--secondary-color);"></h3>

                <div class="form-group">
                    <label class="form-label">Transfer Type</label>
                    <select name="transfer_type" class="form-select" required>
                        <option value="in">Permanent Transfer</option>
                        <option value="loan_in">Loan (In)</option>
                    </select>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Fee (£)</label>
                        <input type="number" name="transfer_fee" class="form-input" value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Wage (£)</label>
                        <input type="number" name="wage" class="form-input" value="0">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Contract Clauses / Notes</label>
                    <textarea name="transfer_notes" class="form-textarea"></textarea>
                </div>

                <button type="submit" class="btn btn-success" style="width: 100%;">Complete Signing</button>
            </form>
        </div>
    </div>

    <script>
        function showAddTargetModal() { document.getElementById('addTargetModal').classList.add('active'); }
        function showCompleteTransferModal(id, name) {
            document.getElementById('complete_target_id').value = id;
            document.getElementById('complete_player_name').textContent = name;
            document.getElementById('completeTransferModal').classList.add('active');
        }
        function closeModals() { document.querySelectorAll('.modal').forEach(m => m.classList.remove('active')); }
        window.onclick = function(e) { if (e.target.classList.contains('modal')) closeModals(); }
    </script>
</body>
</html>
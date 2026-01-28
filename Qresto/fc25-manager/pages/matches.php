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

$db = getDB();

// Get club's league to show appropriate competitions
$stmt = $db->prepare("SELECT league_id FROM clubs WHERE club_id = ?");
$stmt->execute([$save['club_id']]);
$league_id = $stmt->fetchColumn();
$competitions = getCompetitionsByLeague($league_id);

// Handle match operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_match') {
        $competition_id = (int)$_POST['competition_id'];
        $opponent = sanitize($_POST['opponent']);
        $match_date = sanitize($_POST['match_date']);
        $home_away = sanitize($_POST['home_away']);
        $difficulty = (int)$_POST['difficulty_rating'];
        $importance = sanitize($_POST['importance']);
        
        $team_score = isset($_POST['team_score']) && $_POST['team_score'] !== '' ? (int)$_POST['team_score'] : null;
        $opponent_score = isset($_POST['opponent_score']) && $_POST['opponent_score'] !== '' ? (int)$_POST['opponent_score'] : null;
        $match_week = isset($_POST['match_week']) && $_POST['match_week'] !== '' ? (int)$_POST['match_week'] : null;
        $match_round = sanitize($_POST['match_round'] ?? ''); // New Phase field
        $notes = sanitize($_POST['notes'] ?? '');
        
        $result = 'pending';
        if ($team_score !== null && $opponent_score !== null) {
            $result = getMatchResult($team_score, $opponent_score);
        }
        
        $stmt = $db->prepare("
            INSERT INTO matches (save_id, competition_id, opponent, match_date, home_away, 
                               team_score, opponent_score, result, match_week, match_round, notes,
                               difficulty_rating, importance)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$save['save_id'], $competition_id, $opponent, $match_date, $home_away, 
                           $team_score, $opponent_score, $result, $match_week, $match_round, $notes,
                           $difficulty, $importance])) {
            
            // If result is final immediately (e.g. past match), generate narrative
            if ($result !== 'pending') {
                 generateHeadline($save['save_id'], 'match_result', [
                    'result' => $result,
                    'opponent' => $opponent,
                    'club_name' => $save['club_name']
                ]);
            }
            $_SESSION['success'] = "Match added successfully!";
        } else {
            $_SESSION['error'] = "Failed to add match.";
        }
        header('Location: matches.php');
        exit;
    }
    
    if (isset($_POST['action']) && $_POST['action'] === 'update_score') {
        $match_id = (int)$_POST['match_id'];
        $team_score = (int)$_POST['team_score'];
        $opponent_score = (int)$_POST['opponent_score'];
        $tactic_tag = sanitize($_POST['tactic_tag'] ?? '');
        $result = getMatchResult($team_score, $opponent_score);
        
        // Fetch Opponent Name for context
        $stmt = $db->prepare("SELECT opponent FROM matches WHERE match_id = ?");
        $stmt->execute([$match_id]);
        $opponent_name = $stmt->fetchColumn();

        $stmt = $db->prepare("
            UPDATE matches 
            SET team_score = ?, opponent_score = ?, result = ?, tactic_tag = ?
            WHERE match_id = ? AND save_id = ?
        ");
        
        if ($stmt->execute([$team_score, $opponent_score, $result, $tactic_tag, $match_id, $save['save_id']])) {
            // Also update form history
            recordFormHistory($save['save_id'], $match_id);
            
            // Generate Narrative
            generateHeadline($save['save_id'], 'match_result', [
                'result' => $result,
                'opponent' => $opponent_name,
                'club_name' => $save['club_name']
            ]);

            $_SESSION['success'] = "Match score and analysis updated!";
        }
        header('Location: matches.php');
        exit;
    }
    
    if (isset($_POST['action']) && $_POST['action'] === 'delete_match') {
        $match_id = (int)$_POST['match_id'];
        $stmt = $db->prepare("DELETE FROM matches WHERE match_id = ? AND save_id = ?");
        if ($stmt->execute([$match_id, $save['save_id']])) {
            $_SESSION['success'] = "Match deleted.";
        }
        header('Location: matches.php');
        exit;
    }
}

// Pagination Logic
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$filter = $_GET['filter'] ?? 'all';
$total_matches = countMatches($save['save_id']);
$total_pages = ceil($total_matches / $per_page);

// Fetch only what we need for the current page
$matches = getMatches($save['save_id'], $per_page, $offset);

if ($filter !== 'all') {
    // Note: Filtering after pagination is tricky. 
    // For a "million dollar" experience, we'd ideally filter in SQL.
    // However, let's keep the logic consistent for now but improve the UI.
    $matches = array_filter($matches, function($m) use ($filter) {
        if ($filter === 'league') return stripos($m['competition_type'], 'league') !== false;
        if ($filter === 'cup') return stripos($m['competition_type'], 'cup') !== false;
        if ($filter === 'continental') {
            return stripos($m['competition_type'], 'continental') !== false 
                || stripos($m['competition_type'], 'international') !== false 
                || stripos($m['competition_name'], 'champions') !== false
                || stripos($m['competition_name'], 'europa') !== false;
        }
        return true;
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Matches - <?= htmlspecialchars($save['club_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .filter-tabs {
            display: flex;
            gap: 12px;
            margin-bottom: 32px;
            padding: 8px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 16px;
            width: fit-content;
        }
        .filter-tab {
            padding: 10px 20px;
            border-radius: 12px;
            cursor: pointer;
            text-decoration: none;
            color: var(--text-secondary);
            font-weight: 700;
            font-size: 0.85rem;
            transition: var(--transition-bounce);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .filter-tab:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.05);
        }
        .filter-tab.active {
            background: #fff;
            color: #000;
            box-shadow: 0 8px 20px rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>

        <main class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <div class="flex-between">
                        <div>
                            <h1 class="page-title">Combat Log</h1>
                            <p class="page-subtitle">Fixture intelligence & historical results</p>
                        </div>
                        <button onclick="showAddMatchModal()" class="btn btn-primary animate-pulse-glow">+ ADD FIXTURE</button>
                    </div>
                </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <div class="filter-tabs">
                <a href="?filter=all" class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">All Matches</a>
                <a href="?filter=league" class="filter-tab <?= $filter === 'league' ? 'active' : '' ?>">League</a>
                <a href="?filter=cup" class="filter-tab <?= $filter === 'cup' ? 'active' : '' ?>">Domestic Cup</a>
                <a href="?filter=continental" class="filter-tab <?= $filter === 'continental' ? 'active' : '' ?>">Continental</a>
            </div>

            <!-- Export Button -->
            <div style="display: flex; justify-content: flex-end; margin-bottom: 20px;">
                <a href="../api/export_csv_preview.php?type=matches" class="btn btn-secondary" style="font-size: 0.9rem; padding: 10px 20px;">
                    📊 Export Matches (CSV)
                </a>
            </div>

            <?php if (!empty($matches)): ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Competition</th>
                                <th>Opponent</th>
                                <th>Venue</th>
                                <th>Score</th>
                                <th>Result</th>
                                <th>Key Insight</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($matches as $match): 
                                $is_congested = getFixtureCongestion($save['save_id'], $match['match_date']);
                                $form_guide = getMatchFormGuide($save['save_id'], $match['match_date']);
                                $motm = ($match['result'] != 'pending') ? getMotM($match['match_id']) : null;
                                
                                // Defensive checks for optional columns
                                $difficulty = $match['difficulty_rating'] ?? 3;
                                $importance = $match['importance'] ?? 'Regular';
                                $tactic_tag = $match['tactic_tag'] ?? null;
                                $match_round = $match['match_round'] ?? null;
                            ?>
                                <tr class="animate-fade-in">
                                    <td>
                                        <div style="font-weight: 800; color: #fff; font-size: 1.1rem;"><?= date('M d', strtotime($match['match_date'])) ?></div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em;"><?= date('l', strtotime($match['match_date'])) ?></div>
                                        <?php if ($is_congested): ?>
                                            <div style="margin-top: 8px;">
                                                <span class="badge" style="background: rgba(239, 68, 68, 0.1); color: var(--danger); font-size: 0.65rem; border: 1px solid rgba(239, 68, 68, 0.2);">⚠️ CONGESTION</span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: var(--text-primary); display: flex; align-items: center; gap: 8px;">
                                            <?= htmlspecialchars($match['competition_name']) ?>
                                            <?php if ($match_round): ?>
                                                <span class="badge" style="background: rgba(255,255,255,0.05); color: var(--text-secondary);"><?= htmlspecialchars($match_round) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($match['match_week']): ?>
                                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 2px;">MATCHWEEK <?= $match['match_week'] ?></div>
                                        <?php endif; ?>
                                        <?php if ($importance && $importance != 'Regular'): ?>
                                            <div style="margin-top: 6px;">
                                                <span class="badge" style="background: rgba(244, 63, 94, 0.1); color: var(--accent-color); font-size: 0.65rem; border: 1px solid rgba(244, 63, 94, 0.2);"><?= strtoupper($importance) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="font-weight: 900; font-size: 1.25rem; color: #fff; letter-spacing: -1px;"><?= htmlspecialchars($match['opponent']) ?></div>
                                        <div style="display: flex; align-items: center; gap: 12px; margin-top: 6px;">
                                            <div class="star-rating" style="display: flex; gap: 2px;">
                                                <?php for($i=0; $i<$difficulty; $i++) echo '★'; ?>
                                                <?php for($i=$difficulty; $i<5; $i++) echo '<span style="opacity:0.1">★</span>'; ?>
                                            </div>
                                            <div class="form-dots">
                                                <?php foreach($form_guide as $res): ?>
                                                    <span style="width: 8px; height: 8px; border-radius: 50%; background: <?= $res == 'win' ? 'var(--success)' : ($res == 'loss' ? 'var(--danger)' : 'var(--text-muted)') ?>; box-shadow: 0 0 5px <?= $res == 'win' ? 'var(--success)' : ($res == 'loss' ? 'var(--danger)' : 'transparent') ?>;"></span>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: rgba(255,255,255,0.05); color: var(--text-secondary); text-transform: uppercase; font-size: 0.65rem; padding: 4px 10px;">
                                            <?= $match['home_away'] == 'home' ? '🏠 Home' : '✈️ Away' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($match['result'] != 'pending'): ?>
                                            <div style="font-weight: 900; font-size: 1.75rem; color: #fff; letter-spacing: 2px;">
                                                <?= $match['team_score'] ?> - <?= $match['opponent_score'] ?>
                                            </div>
                                        <?php else: ?>
                                            <button onclick="showUpdateScoreModal(<?= $match['match_id'] ?>, '<?= htmlspecialchars($match['opponent']) ?>')" class="btn btn-primary" style="padding: 8px 16px; font-size: 0.75rem;">REPORT</button>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($match['result'] != 'pending'): ?>
                                            <span class="badge badge-<?= $match['result'] ?>" style="font-weight: 900; letter-spacing: 1px; padding: 6px 12px;"><?= strtoupper($match['result']) ?></span>
                                        <?php else: ?>
                                            <span class="badge" style="background: rgba(255,255,255,0.05); color: var(--text-muted); font-weight: 800;">PENDING</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($motm): ?>
                                            <div class="glass-panel" style="display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; border-radius: 12px; border: 1px solid rgba(255,215,0,0.15);">
                                                <span style="font-size: 1rem;">🏆</span>
                                                <div>
                                                    <div style="font-size: 0.75rem; font-weight: 900; color: #fff; line-height: 1;"><?= strtoupper(htmlspecialchars($motm['player_name'])) ?></div>
                                                    <div style="font-size: 0.6rem; font-weight: 800; color: #ffd700; margin-top: 2px;">MOTM: <?= number_format($motm['match_rating'], 1) ?></div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($tactic_tag)): ?>
                                            <div style="margin-top: 8px;">
                                                <span style="font-size: 0.65rem; color: var(--primary-light); font-weight: 900; text-transform: uppercase; letter-spacing: 0.1em;">#<?= htmlspecialchars($tactic_tag) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 8px;">
                                            <?php if ($match['result'] != 'pending'): ?>
                                                <a href="performance.php?match_id=<?= $match['match_id'] ?>" class="btn btn-secondary" style="padding: 8px; width: 32px; height: 32px; font-size: 0.8rem;" title="Performance Analysis">📊</a>
                                            <?php endif; ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Archive/Delete this fixture?');">
                                                <input type="hidden" name="action" value="delete_match">
                                                <input type="hidden" name="match_id" value="<?= $match['match_id'] ?>">
                                                <button type="submit" class="btn btn-secondary" style="padding: 8px; width: 32px; height: 32px; color: var(--danger);">✕</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination-container mt-5">
                        <div class="flex-between">
                            <p class="text-muted" style="font-size: 0.8rem; font-weight: 700;">SHOWING PAGE <?= $page ?> OF <?= $total_pages ?></p>
                            <div class="pagination-controls" style="display: flex; gap: 8px;">
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <a href="?page=<?= $i ?>&filter=<?= $filter ?>" class="btn <?= $i === $page ? 'btn-primary' : 'btn-secondary' ?>" style="min-width: 40px; text-align: center; padding: 8px 12px; font-weight: 900;"><?= $i ?></a>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                <!-- Pagination UI -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>&filter=<?= $filter ?>" class="page-link">&laquo;</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                <a href="?page=<?= $i ?>&filter=<?= $filter ?>" class="page-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                <span class="page-link" style="background: transparent; border: none;">...</span>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?= $page + 1 ?>&filter=<?= $filter ?>" class="page-link">&raquo;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center mt-4" style="padding: 60px 20px; background: var(--bg-light); border-radius: 12px;">
                    <h2>No Matches Found</h2>
                    <p style="color: var(--text-secondary); margin: 20px 0;">Try changing filters or add a new match.</p>
                    <button onclick="showAddMatchModal()" class="btn btn-primary">Add Match</button>
                </div>
            <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Add Match Modal -->
    <div id="addMatchModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Add New Fixture</h2>
                <button class="modal-close" onclick="closeModals()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_match">
                
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Competition</label>
                        <select name="competition_id" class="form-select" required>
                            <?php foreach ($competitions as $comp): ?>
                                <option value="<?= $comp['competition_id'] ?>"><?= htmlspecialchars($comp['competition_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phase / Round</label>
                        <select name="match_round" class="form-select">
                            <option value="">Regular Season</option>
                            <option value="Group Stage">Group Stage</option>
                            <option value="Round of 16">Round of 16</option>
                            <option value="Quarter Final">Quarter Final</option>
                            <option value="Semi Final">Semi Final</option>
                            <option value="Final">Final</option>
                            <option value="Play-offs">Play-offs</option>
                            <option value="Pre-Season">Pre-Season</option>
                        </select>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Opponent</label>
                        <input type="text" name="opponent" class="form-input" required placeholder="e.g. Arsenal">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Difficulty (1-5)</label>
                        <select name="difficulty_rating" class="form-select">
                            <option value="1">★ Easy</option>
                            <option value="2">★★ Moderate</option>
                            <option value="3" selected>★★★ Average</option>
                            <option value="4">★★★★ Hard</option>
                            <option value="5">★★★★★ Elite</option>
                        </select>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Date</label>
                        <input type="date" name="match_date" class="form-input" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Venue</label>
                        <select name="home_away" class="form-select" required>
                            <option value="home">Home</option>
                            <option value="away">Away</option>
                            <option value="neutral">Neutral</option>
                        </select>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Match Week</label>
                        <input type="number" name="match_week" class="form-input" min="1" max="50" placeholder="#">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Importance</label>
                        <select name="importance" class="form-select">
                            <option value="Regular">Regular</option>
                            <option value="Derby">Derby / Rivalry</option>
                            <option value="Cup Final">Cup Final</option>
                            <option value="Title Decider">Title Decider</option>
                            <option value="Promotion">Promotion Battle</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-textarea" placeholder="Pre-match thoughts..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Add Match</button>
            </form>
        </div>
    </div>

    <!-- Update Score Modal -->
    <div id="updateScoreModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Post-Match Report</h2>
                <button class="modal-close" onclick="closeModals()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_score">
                <input type="hidden" name="match_id" id="update_match_id">
                
                <div class="text-center mb-4">
                    <h3 id="update_opponent_name" style="margin: 0; color: var(--text-primary);"></h3>
                    <p style="color: var(--text-secondary); font-size: 0.9em;">Enter final score</p>
                </div>

                <div class="grid-2" style="gap: 20px;">
                    <div class="form-group text-center">
                        <label class="form-label"><?= htmlspecialchars($save['club_name']) ?></label>
                        <input type="number" name="team_score" class="form-input" min="0" required style="font-size: 1.5em; text-align: center;">
                    </div>
                    <div class="form-group text-center">
                        <label class="form-label">Opponent</label>
                        <input type="number" name="opponent_score" class="form-input" min="0" required style="font-size: 1.5em; text-align: center;">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Tactical Tag (One Word Summary)</label>
                    <input type="text" name="tactic_tag" class="form-input" placeholder="e.g. Domination, Lucky, CounterAttack, BusParked">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Finalize Result</button>
            </form>
        </div>
    </div>

    <script>
        function showAddMatchModal() {
            document.getElementById('addMatchModal').classList.add('active');
        }
        
        function showUpdateScoreModal(matchId, opponent) {
            document.getElementById('update_match_id').value = matchId;
            document.getElementById('update_opponent_name').textContent = 'vs ' + opponent;
            document.getElementById('updateScoreModal').classList.add('active');
        }
        
        function closeModals() {
            document.querySelectorAll('.modal').forEach(m => m.classList.remove('active'));
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                closeModals();
            }
        }
    </script>
    <script src="../assets/js/export-feedback.js"></script>
</body>
</html>
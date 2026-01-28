<?php
require_once '../includes/functions.php';
requireLogin();

$activeSave = getActiveSave();
if (!$activeSave) {
    header('Location: ../index.php');
    exit;
}

use FC25Manager\Match\MatchRepository;

$matchRepo = new MatchRepository();

// Get match ID from URL
$matchId = $_GET['match_id'] ?? null;
$match = null;

if ($matchId) {
    $match = $matchRepo->findById($matchId);
    if (!$match || $match['save_id'] != $activeSave['save_id']) {
        die('Match not found or access denied');
    }
}

// Get all matches for dropdown
$allMatches = $matchRepo->findBySaveId($activeSave['save_id']);

$pageTitle = 'Edit Match Details';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .editor-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 24px;
        }
        
        .match-selector {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 24px;
        }
        
        .match-selector select {
            width: 100%;
            padding: 12px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            color: white;
            font-size: 16px;
        }
        
        .editor-form {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 32px;
        }
        
        .form-section {
            margin-bottom: 32px;
        }
        
        .form-section h3 {
            font-size: 20px;
            font-weight: 700;
            color: white;
            margin: 0 0 20px 0;
            padding-bottom: 12px;
            border-bottom: 2px solid rgba(124, 58, 237, 0.5);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-group label {
            font-size: 14px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.8);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-group input,
        .form-group select {
            padding: 12px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            color: white;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #7c3aed;
            background: rgba(124, 58, 237, 0.1);
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #7c3aed, #10b981);
            color: white;
            padding: 16px 32px;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 24px;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(124, 58, 237, 0.4);
        }
        
        .success-message {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(16, 185, 129, 0.1));
            border: 1px solid #10b981;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 24px;
            color: #10b981;
            font-weight: 600;
            text-align: center;
        }
        
        .info-box {
            background: rgba(59, 130, 246, 0.1);
            border: 1px solid rgba(59, 130, 246, 0.3);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 24px;
            color: rgba(255, 255, 255, 0.8);
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="dashboard">
        <div class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1>📝 Edit Match Details</h1>
                    <p>Add missing statistics and venue information for your matches</p>
                </div>
                
                <div class="editor-container">
                    <!-- Match Selector -->
                    <div class="match-selector">
                        <h3 style="color: white; margin: 0 0 16px 0;">Select Match to Edit</h3>
                        <select id="matchSelector" onchange="window.location.href='?match_id=' + this.value">
                            <option value="">-- Select a Match --</option>
                            <?php foreach ($allMatches as $m): ?>
                                <option value="<?= $m['match_id'] ?>" <?= $matchId == $m['match_id'] ? 'selected' : '' ?>>
                                    <?= date('M d, Y', strtotime($m['match_date'])) ?> - 
                                    <?= htmlspecialchars($m['opponent']) ?> 
                                    <?php if ($m['result']): ?>
                                        (<?= strtoupper($m['result']) ?>)
                                    <?php else: ?>
                                        (Pending)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($match): ?>
                        <div class="info-box">
                            <strong>💡 Tip:</strong> Fill in as much detail as possible. Fields marked N/A in exports can be filled here. Leave blank if data is not available.
                        </div>
                        
                        <form class="editor-form" method="POST" action="../api/update_match_details.php">
                            <input type="hidden" name="match_id" value="<?= $match['match_id'] ?>">
                            
                            <!-- Basic Info -->
                            <div class="form-section">
                                <h3>⚽ Basic Information</h3>
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label>Opponent</label>
                                        <input type="text" name="opponent" value="<?= htmlspecialchars($match['opponent']) ?>" readonly>
                                    </div>
                                    <div class="form-group">
                                        <label>Match Date</label>
                                        <input type="date" name="match_date" value="<?= date('Y-m-d', strtotime($match['match_date'])) ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Venue (Home/Away)</label>
                                        <select name="is_home" required>
                                            <option value="">-- Select --</option>
                                            <option value="1" <?= ($match['is_home'] ?? null) === 1 ? 'selected' : '' ?>>Home</option>
                                            <option value="0" <?= ($match['is_home'] ?? null) === 0 ? 'selected' : '' ?>>Away</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Result</label>
                                        <select name="result">
                                            <option value="pending" <?= $match['result'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                            <option value="win" <?= $match['result'] == 'win' ? 'selected' : '' ?>>Win</option>
                                            <option value="draw" <?= $match['result'] == 'draw' ? 'selected' : '' ?>>Draw</option>
                                            <option value="loss" <?= $match['result'] == 'loss' ? 'selected' : '' ?>>Loss</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Score -->
                            <div class="form-section">
                                <h3>🎯 Score</h3>
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label>Your Goals</label>
                                        <input type="number" name="team_score" value="<?= $match['team_score'] ?? 0 ?>" min="0" max="20">
                                    </div>
                                    <div class="form-group">
                                        <label>Opponent Goals</label>
                                        <input type="number" name="opponent_score" value="<?= $match['opponent_score'] ?? 0 ?>" min="0" max="20">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Match Statistics -->
                            <div class="form-section">
                                <h3>📊 Match Statistics</h3>
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label>Possession (%)</label>
                                        <input type="number" name="possession" value="<?= $match['possession'] ?? '' ?>" min="0" max="100" step="1" placeholder="e.g., 65">
                                    </div>
                                    <div class="form-group">
                                        <label>Total Shots</label>
                                        <input type="number" name="shots" value="<?= $match['shots'] ?? '' ?>" min="0" max="50" placeholder="e.g., 15">
                                    </div>
                                    <div class="form-group">
                                        <label>Shots on Target</label>
                                        <input type="number" name="shots_on_target" value="<?= $match['shots_on_target'] ?? '' ?>" min="0" max="50" placeholder="e.g., 8">
                                    </div>
                                    <div class="form-group">
                                        <label>Pass Accuracy (%)</label>
                                        <input type="number" name="pass_accuracy" value="<?= $match['pass_accuracy'] ?? '' ?>" min="0" max="100" step="1" placeholder="e.g., 87">
                                    </div>
                                    <div class="form-group">
                                        <label>Tackles</label>
                                        <input type="number" name="tackles" value="<?= $match['tackles'] ?? '' ?>" min="0" max="100" placeholder="e.g., 18">
                                    </div>
                                    <div class="form-group">
                                        <label>Fouls Committed</label>
                                        <input type="number" name="fouls" value="<?= $match['fouls'] ?? '' ?>" min="0" max="50" placeholder="e.g., 12">
                                    </div>
                                    <div class="form-group">
                                        <label>Corners</label>
                                        <input type="number" name="corners" value="<?= $match['corners'] ?? '' ?>" min="0" max="30" placeholder="e.g., 6">
                                    </div>
                                    <div class="form-group">
                                        <label>Offsides</label>
                                        <input type="number" name="offsides" value="<?= $match['offsides'] ?? '' ?>" min="0" max="20" placeholder="e.g., 3">
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn-submit">💾 Save Match Details</button>
                        </form>
                    <?php else: ?>
                        <div class="info-box" style="text-align: center; padding: 40px;">
                            <p style="font-size: 18px; margin: 0;">Please select a match from the dropdown above to edit its details.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

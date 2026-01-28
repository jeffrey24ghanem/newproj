<?php
// pages/trophy_cabinet.php
require_once '../includes/functions.php';
requireLogin();

$activeSave = getActiveSave();
if (!$activeSave) {
    header('Location: ../index.php');
    exit;
}

use FC25Manager\Achievement\TrophyRepository;
use FC25Manager\Achievement\AchievementEngine;

$trophyRepo = new TrophyRepository();
$engine = new AchievementEngine();
$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['competition'])) {
    $competition = $_POST['competition'] ?? '';
    $type = $_POST['type'] ?? '';
    $season = (int)($_POST['season'] ?? 1);
    
    if ($competition && $type) {
        if ($trophyRepo->addTrophy($activeSave['save_id'], $competition, $type, $season)) {
            $message = "🏆 Trophy added to cabinet!";
            // Trigger achievement check
            $engine->checkAllAchievements($activeSave['save_id']);
        } else {
            $message = "❌ Error adding trophy.";
        }
    }
}

$trophies = $trophyRepo->getTrophies($activeSave['save_id']);

include '../includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Trophy Cabinet - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .trophy-container {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
            margin-top: 20px;
        }
        .add-trophy-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            padding: 24px;
            height: fit-content;
        }
        .trophy-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
        }
        .trophy-item {
            background: linear-gradient(135deg, rgba(255,215,0,0.1), rgba(255,255,255,0.05));
            border: 1px solid rgba(255,215,0,0.3);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: transform 0.3s ease;
        }
        .trophy-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(255,215,0,0.1);
        }
        .trophy-icon {
            font-size: 48px;
            margin-bottom: 10px;
            display: block;
        }
        .trophy-name {
            font-weight: bold;
            color: #ffd700;
            margin-bottom: 5px;
            font-size: 18px;
        }
        .trophy-season {
            color: rgba(255,255,255,0.6);
            font-size: 14px;
        }
        .trophy-delete-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(239, 68, 68, 0.8);
            color: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: all 0.3s ease;
        }
        .trophy-item:hover .trophy-delete-btn {
            opacity: 1;
        }
        .trophy-delete-btn:hover {
            background: rgba(239, 68, 68, 1);
            transform: scale(1.1);
        }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 8px; color: #ccc; }
        .form-control {
            width: 100%;
            padding: 12px;
            background: rgba(0,0,0,0.2);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 8px;
            color: white;
        }
        .btn-gold {
            background: linear-gradient(135deg, #ffd700, #b8860b);
            color: black;
            font-weight: bold;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <div class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1>🏆 Trophy Cabinet</h1>
                    <p>Record your career triumphs and silverware</p>
                </div>
                
                <?php if ($message): ?>
                    <div style="background: rgba(16, 185, 129, 0.2); padding: 15px; border-radius: 8px; margin-bottom: 20px; color: #10b981;">
                        <?= $message ?>
                    </div>
                <?php endif; ?>
                
                <div class="trophy-container">
                    <!-- Cabinet Display -->
                    <div class="cabinet-display">
                        <h2 class="section-title">Your Collection</h2>
                        <?php if (empty($trophies)): ?>
                            <div class="empty-state">
                                <span style="font-size: 40px;">🕸️</span>
                                <p>No trophies yet. Keep pushing!</p>
                            </div>
                        <?php else: ?>
                            <div class="trophy-grid">
                                <?php foreach ($trophies as $trophy): ?>
                                    <div class="trophy-item" style="position: relative;">
                                        <button class="trophy-delete-btn" onclick="deleteTrophy(<?= $trophy['trophy_id'] ?>)" title="Delete Trophy">
                                            ×
                                        </button>
                                        <div class="trophy-icon">
                                            <?= 
                                            $trophy['trophy_type'] === 'cup_european' ? '🌍' : 
                                            ($trophy['trophy_type'] === 'league' ? '🏆' : '🏺') 
                                            ?>
                                        </div>
                                        <div class="trophy-name"><?= htmlspecialchars($trophy['competition_name']) ?></div>
                                        <div class="trophy-season">Season <?= $trophy['season_year'] ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Add Trophy Form -->
                    <div class="add-trophy-card">
                        <h3>➕ Add New Trophy</h3>
                        <form method="POST">
                            <div class="form-group">
                                <label>Competition Name</label>
                                <input type="text" name="competition" class="form-control" placeholder="e.g. Premier League" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Trophy Type</label>
                                <select name="type" class="form-control" required>
                                    <option value="league">League Title</option>
                                    <option value="cup_domestic">Domestic Cup (FA Cup, etc.)</option>
                                    <option value="cup_european">European Cup (UCL, UEL)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Season Year</label>
                                <input type="number" name="season" class="form-control" value="1" min="1" max="15">
                            </div>
                            
                            <button type="submit" class="btn-gold">Add to Cabinet</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    function deleteTrophy(trophyId) {
        if (!confirm('Are you sure you want to delete this trophy? This action cannot be undone.')) {
            return;
        }
        
        const formData = new FormData();
        formData.append('trophy_id', trophyId);
        
        fetch('../api/delete_trophy.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Reload the page to show updated trophy list
                window.location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to delete trophy. Please try again.');
        });
    }
    </script>
</body>
</html>

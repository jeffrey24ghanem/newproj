<?php
require_once '../includes/functions.php';
requireLogin();

$activeSave = getActiveSave();
if (!$activeSave) {
    header('Location: ../index.php');
    exit;
}

use FC25Manager\Achievement\AchievementEngine;
use FC25Manager\Achievement\AchievementRepository;

$achievementRepo = new AchievementRepository();
$achievementEngine = new AchievementEngine();

// Check for new achievements
$newlyUnlocked = $achievementEngine->checkAllAchievements($activeSave['save_id']);

// Get all achievements with user progress
$achievements = $achievementRepo->getUserAchievements($activeSave['save_id']);

// Get stats
$unlockedCount = $achievementRepo->getUnlockedCount($activeSave['save_id']);
$totalPoints = $achievementRepo->getTotalPoints($activeSave['save_id']);
$totalAchievements = count($achievements);

// Group by category
$grouped = [];
foreach ($achievements as $achievement) {
    $category = $achievement['category'];
    if (!isset($grouped[$category])) {
        $grouped[$category] = [];
    }
    $grouped[$category][] = $achievement;
}

$pageTitle = 'Achievements';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .achievement-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 24px 0;
        }
        
        .stat-card {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.2), rgba(16, 185, 129, 0.2));
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 24px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 48px;
            font-weight: 900;
            background: linear-gradient(135deg, #7c3aed, #10b981);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 8px;
        }
        
        .stat-label {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.7);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .category-section {
            margin-bottom: 40px;
        }
        
        .category-title {
            font-size: 24px;
            font-weight: 700;
            color: white;
            margin: 0 0 20px 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .achievement-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 16px;
        }
        
        .achievement-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            display: flex;
            gap: 16px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .achievement-card.unlocked {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.15), rgba(16, 185, 129, 0.15));
            border-color: rgba(124, 58, 237, 0.5);
        }
        
        .achievement-card.locked {
            opacity: 0.5;
        }
        
        .achievement-icon {
            font-size: 48px;
            flex-shrink: 0;
        }
        
        .achievement-info {
            flex: 1;
        }
        
        .achievement-name {
            font-size: 16px;
            font-weight: 700;
            color: white;
            margin: 0 0 4px 0;
        }
        
        .achievement-desc {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 8px;
        }
        
        .achievement-meta {
            display: flex;
            gap: 12px;
            font-size: 12px;
        }
        
        .rarity-badge {
            padding: 2px 8px;
            border-radius: 8px;
            font-weight: 700;
            text-transform: uppercase;
        }
        
        .rarity-common { background: #6b7280; color: white; }
        .rarity-rare { background: #3b82f6; color: white; }
        .rarity-epic { background: #8b5cf6; color: white; }
        .rarity-legendary { background: linear-gradient(135deg, #f59e0b, #dc2626); color: white; }
        
        .points-badge {
            color: #10b981;
            font-weight: 700;
        }
        
        .unlocked-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
        }
        
        @media (max-width: 768px) {
            .achievement-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="dashboard">
        <div class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1>🏆 Achievements</h1>
                    <p>Track your career milestones and unlock rewards</p>
                </div>
                
                <!-- Stats Overview -->
                <div class="achievement-stats">
                    <div class="stat-card">
                        <div class="stat-number"><?= $unlockedCount ?>/<?= $totalAchievements ?></div>
                        <div class="stat-label">Unlocked</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $totalPoints ?></div>
                        <div class="stat-label">Total Points</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= round(($unlockedCount / max($totalAchievements, 1)) * 100) ?>%</div>
                        <div class="stat-label">Completion</div>
                    </div>
                </div>
                
                <!-- Achievements by Category -->
                <?php foreach ($grouped as $category => $categoryAchievements): ?>
                    <div class="category-section">
                        <h2 class="category-title">
                            <?= ucfirst($category) ?> Achievements
                            <span style="font-size: 14px; color: rgba(255, 255, 255, 0.6);">
                                (<?= count(array_filter($categoryAchievements, fn($a) => $a['unlocked'])) ?>/<?= count($categoryAchievements) ?>)
                            </span>
                        </h2>
                        
                        <div class="achievement-grid">
                            <?php foreach ($categoryAchievements as $achievement): ?>
                                <div class="achievement-card <?= $achievement['unlocked'] ? 'unlocked' : 'locked' ?>">
                                    <?php if ($achievement['unlocked']): ?>
                                        <div class="unlocked-badge">✓ Unlocked</div>
                                    <?php endif; ?>
                                    
                                    <div class="achievement-icon"><?= $achievement['icon'] ?></div>
                                    <div class="achievement-info">
                                        <h3 class="achievement-name"><?= htmlspecialchars($achievement['name']) ?></h3>
                                        <p class="achievement-desc"><?= htmlspecialchars($achievement['description']) ?></p>
                                        <div class="achievement-meta">
                                            <span class="rarity-badge rarity-<?= $achievement['rarity'] ?>">
                                                <?= ucfirst($achievement['rarity']) ?>
                                            </span>
                                            <span class="points-badge">+<?= $achievement['points'] ?> pts</span>
                                            <?php if ($achievement['unlocked'] && $achievement['unlocked_at']): ?>
                                                <span style="color: rgba(255, 255, 255, 0.5);">
                                                    <?= date('M d, Y', strtotime($achievement['unlocked_at'])) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>
</html>

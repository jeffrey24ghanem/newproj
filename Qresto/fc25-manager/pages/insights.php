<?php
require_once '../includes/functions.php';
requireLogin();

$activeSave = getActiveSave();
if (!$activeSave) {
    header('Location: ../index.php');
    exit;
}

require_once '../src/Settings/SettingsRepository.php'; // Ensure repo loaded
require_once '../src/Insights/GeminiService.php';      // Ensure service loaded
require_once '../src/Insights/InsightEngine.php';

use FC25Manager\Insights\InsightEngine;

$engine = new InsightEngine($_SESSION['user_id']);
$insights = [];
$isAiLoading = false;
$aiError = '';

// Check if AI generation is requested
$focus = $_POST['focus'] ?? 'general';
if (isset($_POST['generate_ai'])) {
    $isAiLoading = true;
    $insights = $engine->generateAiAnalysis($activeSave['save_id'], $focus);
    $isAiLoading = false;
}

include '../includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AI Insights - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .insights-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 24px;
            margin-top: 24px;
        }
        
        .insight-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            padding: 24px;
            border-left: 4px solid #7c3aed;
            transition: transform 0.3s ease;
            animation: fadeIn 0.5s ease-out;
        }
        
        .insight-card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.08);
        }
        
        .insight-card.priority-10, .insight-card.priority-9 { border-left-color: #ef4444; background: linear-gradient(90deg, rgba(239, 68, 68, 0.1), transparent); }
        .insight-card.priority-8, .insight-card.priority-7 { border-left-color: #f59e0b; }
        .insight-card.type-transfer { border-left-color: #10b981; }
        .insight-card.type-training { border-left-color: #3b82f6; }
        
        .insight-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }
        
        .insight-icon {
            font-size: 24px;
            background: rgba(255,255,255,0.1);
            padding: 8px;
            border-radius: 8px;
        }
        
        .insight-title {
            font-size: 18px;
            font-weight: 700;
            color: white;
        }
        
        .insight-message {
            color: rgba(255,255,255,0.8);
            margin-bottom: 12px;
            line-height: 1.5;
        }
        
        .insight-recommendation {
            background: rgba(0,0,0,0.2);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-style: italic;
            color: #fbbf24;
        }
        
        .btn-action {
            display: inline-block;
            background: white;
            color: black;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            transition: opacity 0.2s;
        }
        
        .btn-action:hover { opacity: 0.9; }
        
        .ai-controls {
            background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%);
            padding: 24px;
            border-radius: 12px;
            margin-bottom: 30px;
        }
        
        .ai-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        
        .btn-generate {
            background: white;
            color: #4f46e5;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: transform 0.2s;
        }
        
        .btn-generate:hover { transform: scale(1.05); }
        
        .topic-selector {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .topic-btn {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            padding: 10px 20px;
            border-radius: 30px;
            color: white;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.2s;
        }
        
        .topic-btn:hover { background: rgba(255,255,255,0.2); }
        
        .topic-btn input { display: none; }
        .topic-btn:has(input:checked) {
            background: white;
            color: #4f46e5;
            font-weight: bold;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .loader {
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top: 3px solid white;
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="dashboard">
        <div class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1>🧠 AI Assistant (Gemini Powered)</h1>
                    <p>Live analysis of your squad and form using Google's Gemini AI</p>
                </div>
                
                <form method="POST" class="ai-controls">
                    <div class="ai-header-row">
                        <div style="flex: 1;">
                            <h3 style="margin: 0; color: white;">What should I analyze?</h3>
                            <p style="margin: 4px 0 0 0; font-size: 13px; color: rgba(255,255,255,0.8);">Select a topic to focus the AI's response</p>
                        </div>
                        <button type="submit" name="generate_ai" class="btn-generate">
                            <?php if ($isAiLoading): ?>
                                <div class="loader"></div> Thinking...
                            <?php else: ?>
                                ⚡ Ask Gemini
                            <?php endif; ?>
                        </button>
                    </div>
                    
                    <div class="topic-selector">
                        <label class="topic-btn">
                            <input type="radio" name="focus" value="general" <?= $focus === 'general' ? 'checked' : '' ?>>
                            🌎 General Audit
                        </label>
                        <label class="topic-btn">
                            <input type="radio" name="focus" value="tactical" <?= $focus === 'tactical' ? 'checked' : '' ?>>
                            🛡️ Tactical Fix
                        </label>
                        <label class="topic-btn">
                            <input type="radio" name="focus" value="transfer" <?= $focus === 'transfer' ? 'checked' : '' ?>>
                            💰 Transfer Targets
                        </label>
                        <label class="topic-btn">
                            <input type="radio" name="focus" value="training" <?= $focus === 'training' ? 'checked' : '' ?>>
                            💪 Development & Training
                        </label>
                    </div>
                </form>
                
                <?php if (empty($insights) && !isset($_POST['generate_ai'])): ?>
                    <div style="text-align: center; padding: 40px; color: rgba(255,255,255,0.4);">
                        <p>Click "Ask Gemini" to generate a live report.</p>
                        <p style="font-size: 12px;">Ensure your API Key is set in Settings > AI Config</p>
                    </div>
                <?php elseif (empty($insights)): ?>
                     <div style="text-align: center; padding: 40px; color: rgba(255,255,255,0.4);">
                        <p>No insights returned. Try playing more matches or check API quota.</p>
                     </div>
                <?php else: ?>
                    <div class="insights-grid">
                        <?php foreach ($insights as $insight): ?>
                            <div class="insight-card priority-<?= $insight['priority'] ?? 5 ?> type-<?= $insight['type'] ?? 'general' ?>">
                                <div class="insight-header">
                                    <span class="insight-icon"><?= $insight['icon'] ?? '💡' ?></span>
                                    <div class="insight-title"><?= htmlspecialchars($insight['title'] ?? 'Insight') ?></div>
                                </div>
                                
                                <div class="insight-message">
                                    <?= htmlspecialchars($insight['message'] ?? '') ?>
                                </div>
                                
                                <?php if (!empty($insight['recommendation'])): ?>
                                <div class="insight-recommendation">
                                    "<?= htmlspecialchars($insight['recommendation']) ?>"
                                </div>
                                <?php endif; ?>
                                
                                <a href="<?= htmlspecialchars($insight['action_url'] ?? '#') ?>" class="btn-action">
                                    <?= htmlspecialchars($insight['action_label'] ?? 'View') ?> →
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>

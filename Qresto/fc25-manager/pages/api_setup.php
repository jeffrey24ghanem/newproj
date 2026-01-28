<?php
// pages/api_setup.php
require_once '../includes/functions.php';
requireLogin();

require_once '../src/Settings/SettingsRepository.php';
require_once '../src/Insights/GeminiService.php';

use FC25Manager\Settings\SettingsRepository;
use FC25Manager\Insights\GeminiService;

$userId = $_SESSION['user_id'];
$repo = new SettingsRepository();
$message = '';
$error = '';
$detectedModels = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $apiKey = trim($_POST['api_key']);
    $model = trim($_POST['model']);
    
    if (empty($apiKey)) {
        $error = "API Key cannot be empty.";
    } else {
        if ($repo->set($userId, 'gemini_api_key', $apiKey) && $repo->set($userId, 'gemini_model', $model)) {
            $message = "✅ Settings saved successfully!";
        } else {
            $error = "Failed to save settings.";
        }
    }
}

$currentKey = $repo->getGeminiKey($userId);
$currentModel = $repo->getGeminiModel($userId);

// Mask the key for display
$displayKey = $currentKey ? str_repeat('*', 8) . substr($currentKey, -4) : '';

// Detect available models if key is present
if ($currentKey) {
    try {
        $service = new GeminiService($userId);
        $detectedModels = $service->listModels();
    } catch (Exception $e) {
        $error = "Could not verify key: " . $e->getMessage();
    }
}

include '../includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AI Setup - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .setup-container {
            max-width: 600px;
            margin: 40px auto;
            background: rgba(255, 255, 255, 0.05);
            padding: 30px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #ccc; font-weight: bold; }
        .form-control {
            width: 100%;
            padding: 12px;
            background: rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 8px;
            color: white;
            font-family: monospace;
        }
        .btn-save {
            background: linear-gradient(135deg, #7c3aed, #4f46e5);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
        }
        .success-box { background: rgba(16, 185, 129, 0.2); color: #10b981; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .error-box { background: rgba(239, 68, 68, 0.2); color: #ef4444; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; margin-left: 8px; }
        .badge-success { background: rgba(16, 185, 129, 0.2); color: #10b981; }
    </style>
</head>
<body>
    <div class="dashboard">
        <div class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1>🤖 AI Configuration</h1>
                    <p>Connect your account to Google Gemini for smart analysis</p>
                </div>
                
                <div class="setup-container">
                    <?php if ($message): ?>
                        <div class="success-box"><?= $message ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="error-box"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label>Gemini API Key</label>
                            <input type="text" name="api_key" class="form-control" 
                                   placeholder="AIzaSy..." 
                                   value="<?= $currentKey ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Model Selection 
                                <?php if (!empty($detectedModels) && !isset($detectedModels['error'])): ?>
                                    <span class="badge badge-success">Key Verified</span>
                                <?php endif; ?>
                            </label>
                            <select name="model" class="form-control">
                                <!-- Recommended Defaults -->
                                <optgroup label="Recommended">
                                    <option value="gemini-1.5-flash" <?= $currentModel === 'gemini-1.5-flash' ? 'selected' : '' ?>>Gemini 1.5 Flash</option>
                                    <option value="gemini-pro" <?= $currentModel === 'gemini-pro' ? 'selected' : '' ?>>Gemini Pro</option>
                                </optgroup>
                                
                                <!-- Detected Models -->
                                <?php if (!empty($detectedModels) && !isset($detectedModels['error'])): ?>
                                    <optgroup label="Available for your Key">
                                        <?php foreach ($detectedModels as $m): ?>
                                            <option value="<?= $m ?>" <?= $currentModel === $m ? 'selected' : '' ?>>
                                                <?= $m ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endif; ?>
                            </select>
                            <div class="help-text" style="margin-top: 8px; font-size: 13px; color: #aaa;">
                                If "Recommended" models fail, check the "Available" list.
                            </div>
                        </div>
                        
                        <?php if (isset($detectedModels['error'])): ?>
                            <div style="font-size: 12px; color: #ef4444; margin-bottom: 15px;">
                                Setup Error: <?= $detectedModels['error'] ?>
                            </div>
                        <?php endif; ?>
                        
                        <button type="submit" class="btn-save">Save Configuration</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

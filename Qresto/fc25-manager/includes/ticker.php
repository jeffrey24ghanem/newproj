<?php
// Ticker Data Fetch
$db = getDB();
$ticker_items = [];

// Get Active Save Context
$ticker_save = getActiveSave();
$ticker_save_id = $ticker_save['save_id'] ?? 0;

if ($ticker_save_id) {
    // 1. Last Match Result
    $stmt = $db->prepare("SELECT result, opponent, team_score, opponent_score FROM matches WHERE save_id = ? AND result != 'pending' ORDER BY match_date DESC LIMIT 1");
    $stmt->execute([$ticker_save_id]);
    $last = $stmt->fetch();
    if ($last) {
        $ticker_items[] = "RESULT: " . strtoupper($last['result']) . " vs " . $last['opponent'] . " (" . $last['team_score'] . "-" . $last['opponent_score'] . ")";
    }

    // 2. Next Match
    $stmt = $db->prepare("SELECT opponent, match_date FROM matches WHERE save_id = ? AND result = 'pending' ORDER BY match_date ASC LIMIT 1");
    $stmt->execute([$ticker_save_id]);
    $next = $stmt->fetch();
    if ($next) {
        $ticker_items[] = "UPCOMING: vs " . $next['opponent'] . " (" . date('M d', strtotime($next['match_date'])) . ")";
    }
    
    // 3. Board Confidence
    $confidence = getBoardConfidence($ticker_save_id);
    if ($confidence < 60) {
        $ticker_items[] = "BOARD ALERT: Confidence Low (" . $confidence . "%)";
    }
}

// Fallback if empty (e.g. new save)
if (empty($ticker_items)) {
    $ticker_items[] = "Welcome to FC25 Manager Hub";
    $ticker_items[] = "Prepare for the upcoming season";
}




?>
<style>
    .live-ticker {
        position: fixed;
        bottom: 0;
        left: 280px; /* Sidebar width */
        right: 0;
        height: 36px;
        background: rgba(0,0,0,0.9);
        border-top: 1px solid var(--card-border);
        display: flex;
        align-items: center;
        overflow: hidden;
        z-index: 100;
        backdrop-filter: blur(10px);
    }
    
    .ticker-label {
        background: var(--primary-color);
        color: #fff;
        font-size: 0.7rem;
        font-weight: 800;
        padding: 0 16px;
        height: 100%;
        display: flex;
        align-items: center;
        text-transform: uppercase;
        z-index: 2;
    }
    
    .ticker-content {
        display: flex;
        animation: ticker 30s linear infinite;
        white-space: nowrap;
        padding-left: 100%; /* Start off screen */
    }
    
    .ticker-item {
        margin-right: 60px;
        font-size: 0.8rem;
        color: var(--text-primary);
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .ticker-item::before {
        content: '●';
        color: var(--secondary-color);
        font-size: 0.6rem;
    }
    
    @keyframes ticker {
        0% { transform: translateX(0); }
        100% { transform: translateX(-100%); }
    }
    
    @media (max-width: 1024px) {
        .live-ticker { left: 80px; }
    }
</style>

<div class="live-ticker">
    <div class="ticker-label">Live Feed</div>
    <div class="ticker-content">
        <?php foreach ($ticker_items as $item): ?>
            <div class="ticker-item"><?= htmlspecialchars($item) ?></div>
        <?php endforeach; ?>
    </div>
</div>

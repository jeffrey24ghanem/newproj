<?php
/**
 * Narrative Engine
 * Generates immersive headlines based on game events.
 */

function generateHeadline($save_id, $type, $context_data = []) {
    $db = getDB();
    $headline = "";
    $sentiment = "neutral";

    // Templates
    $templates = [
        'win' => [
            "Victory! %club% secures specific 3 points against %opponent%.",
            "%club% marches on with dominant display.",
            "Fans delighted as %club% outclasses %opponent%."
        ],
        'loss' => [
            "Defeat for %club% questions tactical approach.",
            "%opponent% proves too strong for stuck %club%.",
            "Crisis looms? %club% falls short again."
        ],
        'draw' => [
            "Stalemate: %club% and %opponent% share the spoils.",
            "Frustration for %club% in tight 0-0 draw.", // Generic
            "%club% held to a draw by resilient %opponent%."
        ]
    ];

    if ($type === 'match_result') {
        $result = $context_data['result']; // win, loss, draw
        $opponent = $context_data['opponent'];
        $club_name = $context_data['club_name'];
        
        $pool = $templates[$result] ?? $templates['draw'];
        $template = $pool[array_rand($pool)];
        
        $headline = str_replace(
            ['%club%', '%opponent%'], 
            [$club_name, $opponent], 
            $template
        );
        $sentiment = $result === 'win' ? 'positive' : ($result === 'loss' ? 'negative' : 'neutral');
    }

    if (!empty($headline)) {
        $stmt = $db->prepare("INSERT INTO news_headlines (save_id, headline_text, news_type, sentiment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$save_id, $headline, 'match', $sentiment]);
    }
}

function getLatestHeadlines($save_id, $limit = 5) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM news_headlines WHERE save_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([$save_id, $limit]);
    return $stmt->fetchAll();
}
?>

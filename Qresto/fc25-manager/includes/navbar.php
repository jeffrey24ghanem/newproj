<?php
// Function to determine active class
function isPageActive($pageName) {
    if (basename($_SERVER['PHP_SELF']) == $pageName) {
        return 'active';
    }
    return '';
}

// Navigation Configuration with Categories
$navMenu = [
    'Main' => [
        ['label' => 'Dashboard',    'url' => 'dashboard.php',      'icon' => '📊'],
        ['label' => 'Social Hub',   'url' => 'share_lineup.php',   'icon' => '📸'],
        ['label' => 'Season Recap', 'url' => 'share_season.php',   'icon' => '🖼️'],
    ],
    'Squad Management' => [
        ['label' => 'Squad',        'url' => 'squad.php',          'icon' => '👥'],
        ['label' => 'Lineup',       'url' => 'lineup.php',         'icon' => '📋'],
        ['label' => 'Development',  'url' => 'player_development.php', 'icon' => '🎓'],
        ['label' => 'Academy',      'url' => 'academy.php',        'icon' => '🏫'],
        ['label' => 'Transfers',    'url' => 'transfers.php',      'icon' => '🔄'],
    ],
    'Match Day' => [
        ['label' => 'Matches',      'url' => 'matches.php',        'icon' => '⚽'],
        ['label' => 'Match Prep',   'url' => 'match_preparation.php', 'icon' => '⚔️'],
        ['label' => 'Edit Match',   'url' => 'edit_match_details.php', 'icon' => '📝'],
        ['label' => 'Trophy Cabinet', 'url' => 'trophy_cabinet.php', 'icon' => '🏆'],
        ['label' => 'Pitch View',   'url' => 'pitch_view.php',     'icon' => '🏟️'],
        ['label' => 'War Room',     'url' => 'war_room.php',       'icon' => '💼'],
        ['label' => 'Live Command', 'url' => 'live_match.php',     'icon' => '🔴'],
    ],
    'Analytics' => [
        ['label' => 'Performance',  'url' => 'performance.php',    'icon' => '📈'],
        ['label' => 'Statistics',   'url' => 'stats.php',          'icon' => '📑'],
        ['label' => 'Compare Players', 'url' => 'player_comparison.php', 'icon' => '⚖️'],
        ['label' => 'Career Legend','url' => 'career_summary.php', 'icon' => '🏆'],
        ['label' => 'Achievements', 'url' => 'achievements.php',   'icon' => '🎖️'],
        ['label' => 'AI Assistant', 'url' => 'insights.php',       'icon' => '✨'],
    ],
    'Club Operations' => [
        ['label' => 'Finance',      'url' => 'finance.php',        'icon' => '💰'],
        ['label' => 'Import Data',  'url' => 'import.php',         'icon' => '📥'],
    ],
    'Settings' => [
        ['label' => 'AI Config',    'url' => 'api_setup.php',      'icon' => '🤖'],
        ['label' => 'Account',      'url' => 'settings.php',       'icon' => '⚙️'],
    ]
];
?>
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="club-name text-gradient"><?= htmlspecialchars($save['club_name'] ?? 'FC Manager') ?></div>
                <div class="season-info" style="margin-bottom: 0;"><?= htmlspecialchars($save['season'] ?? 'Season 1') ?></div>
            </div>

            <nav style="flex: 1; overflow-y: auto; padding-right: 8px;">
                <ul class="nav-menu">
                    <?php foreach ($navMenu as $category => $items): ?>
                        <?php if ($category !== 'Main'): ?>
                            <li class="nav-category"><?= $category ?></li>
                        <?php endif; ?>
                        
                        <?php foreach ($items as $item): ?>
                            <li class="nav-item">
                                <a href="<?= $item['url'] ?>" class="nav-link <?= isPageActive($item['url']) ?>">
                                    <span class="nav-icon"><?= $item['icon'] ?></span>
                                    <span><?= $item['label'] ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                        
                        <!-- Spacer between groups -->
                        <li style="height: 12px;"></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
            
            <div style="margin-top: auto; padding-top: 20px; border-top: 1px solid var(--card-border);">
                <a href="../api/logout.php" class="nav-link" style="color: var(--danger);">
                    <span class="nav-icon">🚪</span>
                    <span>Logout</span>
                </a>
            </div>
        </aside>
        
        <!-- Page Loader Activation -->
        <script src="../assets/js/loader.js"></script>

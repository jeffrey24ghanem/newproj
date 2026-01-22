<?php
// Function to determine active class
function isPageActive($pageName) {
    if (basename($_SERVER['PHP_SELF']) == $pageName) {
        // Special case for dashboard.php if checking root or other aliases, but for now exact match is fine
        return 'active';
    }
    return '';
}
?>
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="club-name text-gradient"><?= htmlspecialchars($save['club_name']) ?></div>
                <div class="season-info"><?= htmlspecialchars($save['season']) ?></div>
            </div>

            <nav>
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="dashboard.php" class="nav-link <?= isPageActive('dashboard.php') ?>">
                            <span class="nav-icon">📊</span>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="squad.php" class="nav-link <?= isPageActive('squad.php') ?>">
                            <span class="nav-icon">👥</span>
                            <span>Squad</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="matches.php" class="nav-link <?= isPageActive('matches.php') ?>">
                            <span class="nav-icon">⚽</span>
                            <span>Matches</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="lineup.php" class="nav-link <?= isPageActive('lineup.php') ?>">
                            <span class="nav-icon">📋</span>
                            <span>Lineup</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="performance.php" class="nav-link <?= isPageActive('performance.php') ?>">
                            <span class="nav-icon">📈</span>
                            <span>Performance</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="stats.php" class="nav-link <?= isPageActive('stats.php') ?>">
                            <span class="nav-icon">📑</span>
                            <span>Statistics</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="career_summary.php" class="nav-link <?= isPageActive('career_summary.php') ?>">
                            <span class="nav-icon">🏆</span>
                            <span>Career Legend</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="transfers.php" class="nav-link <?= isPageActive('transfers.php') ?>">
                            <span class="nav-icon">🔄</span>
                            <span>Transfers</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="settings.php" class="nav-link <?= isPageActive('settings.php') ?>">
                            <span class="nav-icon">⚙️</span>
                            <span>Settings</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>
        
        <!-- Page Loader Activation -->
        <script src="../assets/js/loader.js"></script>


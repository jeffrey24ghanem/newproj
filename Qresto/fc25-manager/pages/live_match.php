<?php
require_once '../includes/functions.php';
requireLogin();

$save = getActiveSave();
if (!$save) {
    header('Location: club_selection.php');
    exit;
}

// Get the match ID from query or default to next pending
$match_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$match_id) {
    // Find next pending
    $next = getNextMatch($save['save_id']);
    if ($next && $next['result'] == 'pending') {
        $match = $next;
        $match_id = $match['match_id'];
    } else {
        // No pending match found
        header('Location: matches.php');
        exit;
    }
} else {
    // Get specific match
    // Simplified query for now
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM matches WHERE match_id = ? AND save_id = ?");
    $stmt->execute([$match_id, $save['save_id']]);
    $match = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$match) {
        die("Match not found.");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Command | <?= htmlspecialchars($match['opponent']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .live-grid {
            display: grid;
            grid-template-columns: 1fr 3fr 1fr;
            gap: 24px;
            height: calc(100vh - 140px);
        }
        
        /* Central Scoreboard */
        .scoreboard {
            background: var(--bg-surface);
            border: 1px solid var(--card-border);
            border-radius: 24px;
            padding: 40px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .timer-display {
            font-size: 6rem;
            font-weight: 900;
            font-variant-numeric: tabular-nums;
            line-height: 1;
            margin: 20px 0;
            color: #fff;
            text-shadow: 0 0 30px rgba(255,255,255,0.2);
        }

        .score-display {
            display: flex;
            align-items: center;
            gap: 40px;
            font-size: 4rem;
            font-weight: 900;
        }

        .team-name {
            font-size: 1.5rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }

        /* Control Panel */
        .controls {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-top: 40px;
            width: 100%;
        }

        .event-btn {
            padding: 24px;
            border-radius: 16px;
            border: 1px solid var(--card-border);
            background: rgba(255,255,255,0.05);
            color: #fff;
            font-weight: 800;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .event-btn:hover {
            transform: translateY(-4px);
            background: rgba(255,255,255,0.1);
        }

        .btn-goal { background: rgba(16, 185, 129, 0.1); border-color: rgba(16, 185, 129, 0.3); color: var(--success); }
        .btn-goal:hover { background: rgba(16, 185, 129, 0.2); box-shadow: 0 0 20px rgba(16, 185, 129, 0.2); }

        .btn-card { background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.3); color: var(--danger); }
        .btn-card:hover { background: rgba(239, 68, 68, 0.2); }
        
        /* Log Feed */
        .log-feed {
            background: rgba(0,0,0,0.3);
            border-radius: 16px;
            padding: 16px;
            overflow-y: auto;
            flex: 1;
            width: 100%;
            margin-top: 24px;
            border: 1px solid var(--card-border);
        }

        .log-item {
            display: flex;
            gap: 12px;
            padding: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            animation: slideInLeft 0.3s ease;
        }
        
        .log-time {
            font-weight: 900;
            color: var(--primary-light);
            min-width: 40px;
        }

        /* Sidebar stats */
        .match-stats {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 24px;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>
        
        <main class="main-content">
            <div class="content-inner">
                <div class="page-header flex-between">
                    <div>
                        <h1 class="page-title">Live Command</h1>
                        <p class="page-subtitle">Matchday Operations vs <?= htmlspecialchars($match['opponent']) ?></p>
                    </div>
                    <div style="display: flex; gap: 12px;">
                        <button id="startTimerBtn" class="btn btn-primary">Start Match</button>
                        <button id="pauseTimerBtn" class="btn btn-secondary" style="display: none;">Pause</button>
                    </div>
                </div>

                <div class="live-grid">
                    <!-- Left: Quick Stats / Formation -->
                    <div class="match-stats">
                        <h3 class="stat-label">Match Context</h3>
                        <div class="stat-card" style="margin-bottom: 20px;">
                            <div class="stat-micro-label">Competition</div>
                            <div class="font-bold"><?= $match['competition_name'] ?? 'League' ?></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-micro-label">Venue</div>
                            <div class="font-bold"><?= ucwords($match['home_away']) ?></div>
                        </div>
                    </div>

                    <!-- Center: Scoreboard & Controls -->
                    <div class="scoreboard">
                        <div class="score-display">
                            <div class="text-center">
                                <div class="team-name" style="margin-bottom: 8px;"><?= htmlspecialchars($save['club_name']) ?></div>
                                <div id="scoreHome" style="font-size: 5rem; line-height: 1;">0</div>
                            </div>
                            <div style="font-size: 2rem; opacity: 0.5;">-</div>
                            <div class="text-center">
                                <div class="team-name" style="margin-bottom: 8px;"><?= htmlspecialchars($match['opponent']) ?></div>
                                <div id="scoreAway" style="font-size: 5rem; line-height: 1;">0</div>
                            </div>
                        </div>

                        <div class="timer-display" id="matchTimer">00:00</div>
                        <div id="matchStatus" class="badge badge-soft-primary" style="font-size: 1rem; margin-bottom: 20px;">PRE-MATCH</div>

                        <div class="controls">
                            <button class="event-btn btn-goal" onclick="logEvent('goal_for')">
                                ⚽ GOAL (US)
                            </button>
                            <button class="event-btn" onclick="logEvent('goal_against')" style="border-color: #fff;">
                                🥅 GOAL (THEM)
                            </button>
                            <button class="event-btn btn-card" onclick="logEvent('card')">
                                🟨 CARD
                            </button>
                            <button class="event-btn" onclick="logEvent('sub')">
                                🔄 SUB
                            </button>
                        </div>
                        
                        <div class="log-feed" id="eventLog">
                            <!-- Logs go here -->
                        </div>
                    </div>

                    <!-- Right: Quick Actions -->
                    <div>
                        <button onclick="finishMatch()" class="btn btn-primary" style="width: 100%; margin-bottom: 16px; background: var(--success); color: #fff; border: none;">
                            Finalize Result
                        </button>
                        <button onclick="location.href='dashboard.php'" class="btn btn-secondary" style="width: 100%;">
                            Abort / Exit
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Live Match Logic -->
    <script>
        // Init state
        let time = 0;
        let isRunning = false;
        let scoreFor = 0;
        let scoreAgainst = 0;
        let timerInterval;

        const timerDisplay = document.getElementById('matchTimer');
        const startBtn = document.getElementById('startTimerBtn');
        const pauseBtn = document.getElementById('pauseTimerBtn');
        const statusBadge = document.getElementById('matchStatus');
        
        // Timer Logic
        function updateTimer() {
            const mins = Math.floor(time / 60);
            const secs = time % 60;
            timerDisplay.innerText = `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
        }

        startBtn.addEventListener('click', () => {
            if (isRunning) return;
            isRunning = true;
            statusBadge.innerText = 'LIVE';
            statusBadge.style.color = 'var(--success)';
            startBtn.style.display = 'none';
            pauseBtn.style.display = 'inline-block';
            
            timerInterval = setInterval(() => {
                time++;
                updateTimer();
                if (time >= 45 * 60 && time < 45 * 60 + 10) { // HT Pause (fuzzy check due to speed)
                    pauseMatch('HALF TIME');
                    // Reset or Continue? Usually manual resume for 2nd half. 
                    // Let's cap it at 45:00 exactly if needed, but time++ might overshoot slightly.
                    // Better: check if time >= 45*60 and was < last tick.
                }
                if (time >= 90 * 60) { // FT Pause
                    pauseMatch('FULL TIME');
                }
            }, 133); // FC 25 Scale: 6 real mins = 45 game mins (Ratio 7.5x) -> 1000ms / 7.5 = ~133ms per game-second
        });

        pauseBtn.addEventListener('click', () => {
            pauseMatch('PAUSED');
        });

        function pauseMatch(status) {
            isRunning = false;
            clearInterval(timerInterval);
            statusBadge.innerText = status;
            statusBadge.style.color = 'var(--warning)';
            startBtn.style.display = 'inline-block';
            startBtn.innerText = 'Resume';
            pauseBtn.style.display = 'none';
        }

        // Event Logging
        window.logEvent = function(type) {
            if (!isRunning && type !== 'sub') { // specific rule? meh
               // alert('Start timer first!');
               // Let's allow logging even if paused (VAR check etc)
            }

            const mins = Math.floor(time / 60);
            const timestamp = `${mins}'`;
            
            if (type === 'goal_for') {
                scoreFor++;
                document.getElementById('scoreHome').innerText = scoreFor;
                addLog(timestamp, '⚽ GOAL! We scored!', 'success');
            } else if (type === 'goal_against') {
                scoreAgainst++;
                document.getElementById('scoreAway').innerText = scoreAgainst;
                addLog(timestamp, '🥅 Opponent Goal.', 'danger');
            } else if (type === 'card') {
                addLog(timestamp, '🟨 Card issued', 'warning');
            } else {
                addLog(timestamp, '🔄 Substitution made', 'muted');
            }
        }

        function addLog(time, text, colorClass) {
            const log = document.getElementById('eventLog');
            const div = document.createElement('div');
            div.className = `log-item`;
            div.innerHTML = `
                <span class="log-time">${time}</span>
                <span class="text-${colorClass}" style="font-weight: 700;">${text}</span>
            `;
            log.prepend(div);
        }

        window.finishMatch = function() {
            if (!confirm('End match and save result?')) return;
            
            const matchId = <?= $match['match_id'] ?>;
            
            // Visual feedback
            const btn = document.querySelector('button[onclick="finishMatch()"]');
            const originalText = btn.innerText;
            btn.innerText = 'Runing Post-Match Protocol...';
            btn.disabled = true;

            fetch('../api/finish_match.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    match_id: matchId,
                    team_score: scoreFor,
                    opponent_score: scoreAgainst
                    // Future: events array
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert(`Match Finalized: ${scoreFor} - ${scoreAgainst}`);
                    window.location.href = 'matches.php';
                } else {
                    alert('Error: ' + data.message);
                    btn.innerText = originalText;
                    btn.disabled = false;
                }
            })
            .catch(err => {
                console.error(err);
                alert('Connection Error');
                btn.innerText = originalText;
                btn.disabled = false;
            });
        }

    </script>
</body>
</html>

/**
 * War Room Controller
 * Bridges the UI (Sidebar Drag & Drop) with the TacticsBoard (Canvas)
 */

document.addEventListener('DOMContentLoaded', () => {
    // Initialize Board
    const board = new TacticsBoard('tacticsBoard', 'pitchArea');
    const draggables = document.querySelectorAll('.player-card-mini');
    const saveBanner = document.getElementById('saveBanner');

    // Resize Observer to keep board sharp
    new ResizeObserver(() => board.resize()).observe(document.getElementById('pitchArea'));

    // --- Sidebar Drag Logic ---
    draggables.forEach(card => {
        card.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('text/plain', JSON.stringify({
                id: card.dataset.id,
                name: card.dataset.name,
                pos: card.dataset.pos,
                ovr: card.dataset.ovr,
                number: '?' // Default, can be enhanced
            }));
            card.classList.add('dragging');
        });

        card.addEventListener('dragend', () => {
            card.classList.remove('dragging');
        });

        // Click to Select for Analysis
        card.addEventListener('click', () => {
            selectPlayer({
                name: card.dataset.name,
                pos: card.dataset.pos,
                ovr: card.dataset.ovr
            });
        });
    });

    // --- Drop Zone Logic (Canvas) ---
    const dropZone = document.getElementById('tacticsBoard');

    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault(); // Allow drop
    });

    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        const data = JSON.parse(e.dataTransfer.getData('text/plain'));

        // Calculate Drop Position as Percentage
        const rect = dropZone.getBoundingClientRect();
        const xPct = ((e.clientX - rect.left) / rect.width) * 100;
        const yPct = ((e.clientY - rect.top) / rect.height) * 100;

        // Check availability
        if (board.players.length >= 11) {
            alert('Max 11 players allowed!');
            return;
        }

        // Check duplicates
        if (board.players.find(p => p.id === data.id)) {
            // Move existing?
            const p = board.players.find(p => p.id === data.id);
            // We need to update the player in the board instance. 
            // Since board.players is array of objects, we can just update it, 
            // but board methods operate on pixels. 
            // Let's re-add logic or update.
            // For simplicity, remove and re-add.
            board.players = board.players.filter(p => p.id !== data.id);
        }

        // Add to Board
        board.addPlayer({
            ...data,
            tactic_x: xPct,
            tactic_y: yPct
        });

        board.draw();
        updateStats();
    });

    // Handle "Formation Change" callback from Board (dragging inside canvas)
    board.onFormationChange = (formation) => {
        // Just trigger stats update or auto-save if needed
        updateStats();
    };

    // --- Analysis Logic ---
    function selectPlayer(data) {
        const box = document.getElementById('suggestionBox');
        let suitability = getSuitability(data.pos);

        box.innerHTML = `
            <div style="text-align: center; width: 100%;">
                <div style="font-size: 1.5rem; margin-bottom: 4px; color: #fff;">${data.name}</div>
                <div style="font-size: 0.9rem; color: var(--secondary-color); font-weight: 800; margin-bottom: 8px;">
                    ${data.pos} | ${data.ovr} OVR
                </div>
                <div style="font-size: 0.8rem; padding: 4px 12px; background: rgba(255,255,255,0.1); border-radius: 12px; display: inline-block;">
                    Role: ${suitability}
                </div>
            </div>
        `;
    }

    function getSuitability(pos) {
        if (['GK'].includes(pos)) return 'Goalkeeper';
        if (['CB', 'LB', 'RB', 'LWB', 'RWB'].includes(pos)) return 'Defense';
        if (['CDM', 'CM', 'CAM', 'RM', 'LM'].includes(pos)) return 'Midfield';
        return 'Attack';
    }

    function updateStats() {
        const playersOnPitch = board.players;
        const totalPitch = playersOnPitch.reduce((sum, p) => sum + parseInt(p.ovr || 0), 0);
        const avg = playersOnPitch.length > 0 ? (totalPitch / playersOnPitch.length).toFixed(1) : 0;

        document.getElementById('avgRating').innerText = avg;
        document.getElementById('formationLabel').innerText = detectFormation(playersOnPitch);

        // --- Calculate Bench Score ---
        // 1. Get all available players from the sidebar DOM
        const allCards = document.querySelectorAll('.player-card-mini');
        let benchTotal = 0;
        let benchCount = 0;

        allCards.forEach(card => {
            const id = card.dataset.id;
            // If player is NOT on the pitch, they are on the bench
            if (!playersOnPitch.find(p => p.id === id)) {
                benchTotal += parseInt(card.dataset.ovr || 0);
                benchCount++;
            }
        });

        // Simple Bench Score metric: Average of bench * (depth factor)
        // Or just the raw total to indicate strength depth
        const benchScore = benchCount > 0 ? (benchTotal / benchCount).toFixed(1) : 0;

        // Let's display "Avg (Count)" or just Total Strength
        // The user asked for "players bench score", assuming OVR avg or similar
        document.getElementById('benchScore').innerText = `${benchScore} (${benchCount})`;
    }

    function detectFormation(players) {
        // Simple logic based on y-coordinates (Def/Mid/Att)
        // This is a naive implementation 
        let def = 0, mid = 0, att = 0;
        players.forEach(p => {
            // Y is 0 (top) to H (bottom). Usually GK is top or bottom depending on view. 
            // Assuming Top=GK (0% y)
            // Let's use normalized Y (0-100)
            const y = (p.y / board.height) * 100;
            if (y < 20) return; // GK area
            if (y < 45) def++;
            else if (y < 70) mid++;
            else att++;
        });
        return `${def}-${mid}-${att}`;
    }

    // --- Global Actions ---
    window.saveTactics = function () {
        if (board.players.length === 0) {
            alert("No players on the pitch!");
            return;
        }

        const btn = document.getElementById('saveBtn');
        btn.innerHTML = '<span>⏳ Saving...</span>';

        // Prepare data for backend
        const tacticsData = board.exportFormation();

        fetch('../api/save_tactics.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ tactics: tacticsData })
        })
            .then(r => r.json())
            .then(data => {
                btn.innerHTML = '<span>💾 Confirm Deployment</span>';
                if (data.success) {
                    saveBanner.classList.add('visible');
                    setTimeout(() => saveBanner.classList.remove('visible'), 3000);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(err => {
                console.error(err);
                btn.innerHTML = '<span>💾 Retry</span>';
                alert('Connection Error');
            });
    };

    window.clearPitch = function () {
        if (confirm('Clear the tactical board?')) {
            board.clearPlayers();
            board.draw();
            updateStats();
        }
    };

    // Load existing lineup if any (Optional - requires API endpoint)
    // fetch('../api/get_current_lineup.php')...
});

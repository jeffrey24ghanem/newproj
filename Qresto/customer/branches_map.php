<?php
session_start();
if(isset($_POST['table_id'])){
    require_once '../system/db.php';
    $sql="SELECT table_number,venue_id FROM restaurant_table WHERE table_id=".$_POST['table_id'];
    $result=$con->query($sql);
    if($result && $result->num_rows>0){
        $row=$result->fetch_assoc();
        $_SESSION['table_number']=$row['table_number'];
        $_SESSION['branch_id']=$row['venue_id'];
    }
    header('Location: /customer/home.php?table_number='.$_SESSION['table_number'].'&table_id='.$_POST['table_id'].'&reservation_time='.$_POST['reservation_time']);
}

require_once '../system/db.php';

// Require login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../access/landing-page/login/login.html');
    exit();
}

$error = '';
$success = '';

// Detect reservation datetime column
$resColumn = 'reservation_time';
$colCheck = $con->query("SHOW COLUMNS FROM reservation LIKE 'reservation_time'");
if (!$colCheck || $colCheck->num_rows === 0) {
    $altCheck = $con->query("SHOW COLUMNS FROM reservation LIKE 'reservation_datetime'");
    if ($altCheck && $altCheck->num_rows > 0) {
        $resColumn = 'reservation_datetime';
    }
}

// Handle reservation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $branchId = intval($_POST['branch_id'] ?? 0);
    $reservationTime = $_POST['reservation_time'] ?? '';
    $tableId = intval($_POST['table_id'] ?? 0);
    $userId = intval($_SESSION['user_id']);

    if ($branchId === 0 || $reservationTime === '' || $tableId === 0) {
        $error = 'Please choose a branch, date/time, and table.';
    } else {
        // Validate table belongs to branch and is available
        $tableStmt = $con->prepare("SELECT table_id FROM restaurant_table WHERE table_id = ? AND venue_id = ?");
        $tableStmt->bind_param('ii', $tableId, $branchId);
        $tableStmt->execute();
        $tableRes = $tableStmt->get_result(); 
        if ($tableRes->num_rows === 0) {
            $error = 'Invalid table selection for this branch.';
        } else {
            // Check conflict ±90 minutes
            $confStmt = $con->prepare("
                SELECT COUNT(*) AS conflicts
                FROM reservation
                WHERE table_id = ?
                  AND ABS(TIMESTAMPDIFF(MINUTE, {$resColumn}, ?)) < 90
                  AND status != 'cancelled'
            ");
            $confStmt->bind_param('is', $tableId, $reservationTime);
            $confStmt->execute();
            $conf = $confStmt->get_result()->fetch_assoc();
            if ($conf && intval($conf['conflicts']) > 0) {
                $error = 'Selected table is not available at that time.';
            } else {
                $stmt = $con->prepare("INSERT INTO reservation (user_id, branch_id, table_id, {$resColumn}, number_of_people, status) VALUES (?, ?, ?, ?, NULL, 'pending')");
                $stmt->bind_param('iiis', $userId, $branchId, $tableId, $reservationTime);
                if ($stmt->execute()) {
                    $success = 'Reservation submitted! We will confirm shortly.';
                } else {
                    $error = 'Failed to save reservation. Please try again.';
                }
                $stmt->close();
            }
            $confStmt->close();
        }
        $tableStmt->close();
    }
}

// Fetch branches with coordinates
$branches = [];
$query = "
    SELECT b.branch_id, b.name, b.contact_phone, b.number_of_tables, b.latitude, b.longitude, b.address_label, b.country_city, c.name AS city_name
    FROM branch b
    LEFT JOIN city c ON b.city_id = c.city_id
    WHERE b.latitude IS NOT NULL AND b.longitude IS NOT NULL
";
$res = $con->query($query);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $branches[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find a Branch - Qresto</title>
    <link rel="stylesheet" href="/assets/dist/leaflet.css">
    <style>
        /* Your existing CSS kept exactly as is */
        :root {
            --primary: #1d4ed8;
            --primary-dark: #1e3a8a;
            --border: #e5e7eb;
            --gray: #6b7280;
            --muted: #9ca3af;
            --available: #10b981;
            --unavailable: #ef4444;
            --panel-bg: linear-gradient(135deg, #e8f0ff 0%, #d6e8ff 100%);
        }
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background:#f5f7fb; }
        .page { max-width: 1280px; margin: 0 auto; padding: 28px; }
        .header { text-align: center; margin-bottom: 18px; }
        .header h1 { color: #1f2937; margin-bottom: 6px; font-size: 28px; }
        .header p { color: #4b5563; }
        .flash { padding: 12px 14px; border-radius: 10px; margin-bottom: 12px; }
        .flash.error { background: rgba(239,68,68,0.12); color: #b91c1c; border:1px solid rgba(239,68,68,0.25);}
        .flash.success { background: rgba(34,197,94,0.12); color: #166534; border:1px solid rgba(34,197,94,0.25);}
        .layout { display: grid; grid-template-columns: 2fr 1fr; gap: 18px; align-items: start; }
        #map { height: 600px; border-radius: 14px; border: 1px solid var(--border); box-shadow:0 18px 40px rgba(0,0,0,0.08); }
        .panel { background: #fff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 0; box-shadow: 0 18px 40px rgba(0,0,0,0.08); overflow: hidden; }
        .branch-hero { background: var(--panel-bg); padding: 16px; }
        .branch-hero h3 { margin:0; font-size:18px; color:#0f172a; }
        .branch-hero .meta { color:#0f172a; font-size:14px; margin-top:4px; }
        .branch-hero .stats { color:#0f172a; font-size:14px; margin-top:6px; }
        .reserve-card { padding:16px; }
        .reserve-card h3 { margin:0 0 10px; color:#0f172a; }
        label { display:block; margin-top:10px; color:#374151; font-weight:600; font-size:14px; }
        input, select { width:100%; padding:10px 12px; border:1px solid var(--border); border-radius:10px; font-size:14px; background:#fff; }
        input:focus, select:focus { outline:none; border-color: var(--primary); box-shadow:0 0 0 2px rgba(37,99,235,0.15); }
        .btn { width:100%; margin-top:14px; padding:13px; background: linear-gradient(90deg, #1e3a8a, #2563eb); color:#fff; border:none; border-radius:10px; font-weight:700; cursor:pointer; box-shadow:0 12px 20px rgba(37,99,235,0.25); }
        .btn:disabled { opacity:0.6; cursor:not-allowed; box-shadow:none; }
        .tables-grid { display:grid; grid-template-columns: 1fr; gap:10px; margin-top:12px; }
        .table-card { border:1px solid var(--border); border-radius:12px; padding:12px; background:#fff; box-shadow:0 8px 16px rgba(0,0,0,0.05); transition:.2s; cursor:pointer; }
        .table-card.unavailable { opacity:0.45; cursor:not-allowed; }
        .table-card.selected { border-color: var(--primary); box-shadow:0 12px 24px rgba(37,99,235,0.18); }
        .table-title { font-weight:700; color:#0f172a; font-size:16px; }
        .table-meta { color: var(--gray); font-size:13px; margin-top:4px; }
        .badge { display:inline-block; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:600; margin-top:8px; }
        .badge.available { background: rgba(16,185,129,0.12); color:#0f9a68; }
        .badge.unavailable { background: rgba(239,68,68,0.12); color:#b91c1c; }
        .hint { color: var(--muted); font-size: 13px; margin-top: 8px; }
        @media (max-width: 1024px) { .layout { grid-template-columns: 1fr; } #map { height: 420px; } }
    </style>
</head>
<body>
    <div class="page">
        <div class="header">
            <h1>Find a Qresto Branch</h1>
            <p>Pick a location, view details, and submit a reservation request.</p>
        </div>

        <?php if ($error): ?>
            <div class="flash error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="flash success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div class="layout">
            <div id="map"></div>
            <div class="panel">
                <div class="branch-hero" id="branchHero">
                    <h3 id="heroName">Select a branch</h3>
                    <div class="meta" id="heroCity"></div>
                    <div class="meta" id="heroPhone"></div>
                    <div class="stats" id="heroTables"></div>
                </div>
                <div class="reserve-card">
                    <h3>Reserve</h3>
                    <form  method="POST" id="reserveForm">
                        <input type="hidden" name="branch_id" id="branch_id" value="">
                        <input type="hidden" name="table_id" id="table_id" value="">
                        <label for="reservation_time">Date &amp; Time</label>
                        <input type="datetime-local" name="reservation_time" id="reservation_time" required>

                        <div style="margin-top:12px;">
                            <strong>Available Tables</strong>
                            <div class="hint">Select date &amp; time to see availability.</div>
                            <div id="tablesContainer" class="tables-grid" style="margin-top:8px;"></div>
                            <div id="tablesMessage" class="hint" style="display:none;"></div>
                        </div>

                        <button type="submit" class="btn" id="reserveBtn" disabled>Submit Reservation</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="/assets/dist/leaflet.js"></script>
    <script>
        const branches = <?php echo json_encode($branches); ?>;
        const map = L.map('map').setView([33.8938, 35.5018], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
        let selectedMarker = null;
        let selectedTableId = null;
        let selectedBranch = null;
        const markers = [];

        function selectBranch(id) {
            const branch = branches.find(b => String(b.branch_id) === String(id));
            if (!branch) return;

            document.getElementById('branch_id').value = id;
            selectedBranch = branch;
            selectedTableId = null;
            document.getElementById('table_id').value = '';
            renderTablesMessage('Select date & time to see availability.');
            document.getElementById('reserveBtn').disabled = true;
            updateHero();

            // Highlight selected marker
            markers.forEach(m => m.setIcon(defaultIcon));
            if (selectedMarker) selectedMarker.setIcon(defaultIcon);
            selectedMarker = markers.find(m => m.branch_id == id);
            if (selectedMarker) selectedMarker.setIcon(selectedIcon);

            fetchTables();
        }

        function updateHero() {
            const nameEl = document.getElementById('heroName');
            const cityEl = document.getElementById('heroCity');
            const phoneEl = document.getElementById('heroPhone');
            const tablesEl = document.getElementById('heroTables');

            if (!selectedBranch) {
                nameEl.textContent = 'Select a branch';
                cityEl.textContent = '';
                phoneEl.textContent = '';
                tablesEl.textContent = '';
                return;
            }
            nameEl.textContent = selectedBranch.name || 'Branch';
            cityEl.textContent = selectedBranch.city_name || '';
            phoneEl.textContent = selectedBranch.contact_phone || '';
            tablesEl.textContent = selectedBranch.number_of_tables ? `Tables: ${selectedBranch.number_of_tables}` : '';
        }

        const defaultIcon = L.icon({ iconUrl: '/assets/dist/images/marker-icon.png', iconSize: [25, 41], iconAnchor: [12, 41] });
        const selectedIcon = L.icon({ iconUrl: '/assets/dist/images/marker-icon.png', iconSize: [30, 46], iconAnchor: [15, 46] });

        // Add all branch markers
        branches.forEach(b => {
            if (!b.latitude || !b.longitude) return;
            const marker = L.marker([b.latitude, b.longitude], { icon: defaultIcon }).addTo(map);
            marker.bindPopup(`<strong>${b.name}</strong><br>${b.city_name || ''}`);
            marker.branch_id = b.branch_id;
            marker.on('click', () => selectBranch(b.branch_id));
            markers.push(marker);
        });

        async function fetchTables() {
            const branchId = document.getElementById('branch_id').value;
            const dt = document.getElementById('reservation_time').value;
            const container = document.getElementById('tablesContainer');
            container.innerHTML = '';

            if (!branchId) {
                renderTablesMessage('Select a branch to see tables.');
                return;
            }
            if (!dt) {
                renderTablesMessage('Select date & time to see availability.');
                return;
            }

            renderTablesMessage('Loading tables...');
            try {
                const resp = await fetch(`get_available_tables.php?branch_id=${encodeURIComponent(branchId)}&reservation_time=${encodeURIComponent(dt)}`);
                const data = await resp.json();
                if (!data.success) {
                    renderTablesMessage(data.message || 'Failed to load tables.');
                    return;
                }
                const tables = data.tables || [];
                if (tables.length === 0) {
                    renderTablesMessage('No tables found for this branch.');
                    return;
                }
                let hasAvailable = false;
                container.innerHTML = tables.map(t => {
                    const available = t.is_available && t.is_active;
                    if (available) hasAvailable = true;
                    return `
                        <div class="table-card ${available ? '' : 'unavailable'}" data-id="${t.table_id}" data-available="${available}">
                            <div class="table-title">Table ${t.label || t.table_id}</div>
                            <div class="table-meta">Capacity: ${t.capacity || 'N/A'} persons</div>
                            ${t.area ? `<div class="table-meta">Area: ${t.area}</div>` : ''}
                            <span class="badge ${available ? 'available' : 'unavailable'}">
                                ${available ? 'Available' : 'Not available'}
                            </span>
                        </div>
                    `;
                }).join('');
                renderTablesMessage(hasAvailable ? '' : 'No tables available at this time.');

                document.querySelectorAll('.table-card').forEach(card => {
                    const available = card.dataset.available === 'true';
                    if (!available) return;
                    card.addEventListener('click', () => {
                        document.querySelectorAll('.table-card').forEach(c => c.classList.remove('selected'));
                        card.classList.add('selected');
                        selectedTableId = card.dataset.id;
                        document.getElementById('table_id').value = selectedTableId;
                        toggleReserveButton();
                    });
                });
                toggleReserveButton();
            } catch (e) {
                renderTablesMessage('Error loading tables.');
                console.error(e);
            }
        }

        function renderTablesMessage(msg) {
            const msgEl = document.getElementById('tablesMessage');
            msgEl.style.display = msg ? 'block' : 'none';
            msgEl.textContent = msg || '';
        }

        function toggleReserveButton() {
            const dt = document.getElementById('reservation_time').value;
            const tableId = document.getElementById('table_id').value;
            document.getElementById('reserveBtn').disabled = !(dt && tableId);
        }

        document.getElementById('reservation_time').addEventListener('change', fetchTables);

        // // Auto-select first branch visually
        // if (branches.length > 0) {
        //     selectBranch(branches[0].branch_id);
        // }
    </script>
</body>
</html>

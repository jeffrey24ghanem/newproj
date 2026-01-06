<?php
session_start();
require_once '../../../system/db.php';

// Hardcoded server-side passcode for owner registrations
$OWNER_PASSCODE = 'OWNER-ACCESS-2026';

$error = '';
$passcodeVerified = isset($_SESSION['owner_passcode_ok']) && $_SESSION['owner_passcode_ok'] === true;

// Load cities for dropdown
$cities = [];
$cityResult = $con->query("SELECT city_id, name FROM city ORDER BY name ASC");
if ($cityResult) {
    while ($row = $cityResult->fetch_assoc()) {
        $cities[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stage = $_POST['stage'] ?? '';

    if ($stage === 'passcode') {
        $inputPasscode = trim($_POST['owner_passcode'] ?? '');
        if (hash_equals($OWNER_PASSCODE, $inputPasscode)) {
            $_SESSION['owner_passcode_ok'] = true;
            $passcodeVerified = true;
        } else {
            $_SESSION['owner_passcode_ok'] = false;
            $error = 'Invalid owner passcode.';
        }
    } elseif ($stage === 'register' && $passcodeVerified) {
        $firstName = trim($_POST['firstName'] ?? '');
        $lastName = trim($_POST['lastName'] ?? '');
        $fullName = trim($firstName . ' ' . $lastName);
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirmPassword'] ?? '';
        $dob = $_POST['dob'] ?? '';

        // Branch fields
        $branchName = trim($_POST['branchName'] ?? '');
        $contactPhone = trim($_POST['branchPhone'] ?? '');
        $numberOfTables = intval($_POST['number_of_tables'] ?? 0);
        $cityId = intval($_POST['city_id'] ?? 0);
        $location = trim($_POST['address'] ?? '');
        $countryCity = trim($_POST['state'] ?? '');
        $latitude = $_POST['latitude'] ?? '';
        $longitude = $_POST['longitude'] ?? '';
        $addressLabel = trim($_POST['address_label'] ?? $location);
        $mapPin = trim($_POST['map_pin'] ?? '');

        if ($fullName === '' || $email === '' || $phone === '' || $password === '' || $confirmPassword === '' || $branchName === '' || $cityId === 0) {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            // Duplicate email check
            $stmt = $con->prepare('SELECT user_id FROM user WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error = 'An account with that email already exists.';
            }
            $stmt->close();
        }

        if ($error === '') {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $con->begin_transaction();

                // Insert owner user
                $userStmt = $con->prepare('INSERT INTO user (name, email, password_hash, phone, dateofbirth, role_type_id) VALUES (?, ?, ?, ?, ?, 2)');
                $userStmt->bind_param('sssss', $fullName, $email, $password_hash, $phone, $dob);
                if (!$userStmt->execute()) {
                    throw new Exception('Failed to create owner account.');
                }
                $ownerUserId = $userStmt->insert_id;
                $userStmt->close();

                // Optional: minimal venue for compatibility
                $venueId = null;
                $venueStmt = $con->prepare('INSERT INTO venue (name, user_id, cuisine_type, description, logo) VALUES (?, ?, ?, ?, ?)');
                $cuisineType = null;
                $venueDescription = null;
                $logo = null;
                $venueStmt->bind_param('sisss', $branchName, $ownerUserId, $cuisineType, $venueDescription, $logo);
                if (!$venueStmt->execute()) {
                    throw new Exception('Failed to create venue.');
                }
                $venueId = $venueStmt->insert_id;
                $venueStmt->close();

                // Insert branch with map + city info
                $branchStmt = $con->prepare('INSERT INTO branch (venue_id, name, location, city_id, number_of_tables, contact_phone, map_pin, country_city, latitude, longitude, address_label) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $latVal = $latitude !== '' ? $latitude : null;
                $lngVal = $longitude !== '' ? $longitude : null;
                $branchStmt->bind_param(
                    'issiisssdds',
                    $venueId,
                    $branchName,
                    $location,
                    $cityId,
                    $numberOfTables,
                    $contactPhone,
                    $mapPin,
                    $countryCity,
                    $latVal,
                    $lngVal,
                    $addressLabel
                );
                if (!$branchStmt->execute()) {
                    throw new Exception('Failed to create branch.');
                }
                $branchStmt->close();

                $con->commit();
                unset($_SESSION['owner_passcode_ok']);

                // Redirect owner to login to sign in
                header('Location: ../login/login.html');
                exit();
            } catch (Exception $e) {
                $con->rollback();
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register as Restaurant Owner - Qresto</title>
    <link rel="stylesheet" href="register.css">
    <link rel="stylesheet" href="/assets/dist/leaflet.css">
</head>
<style>
    body {
        background: #f5f7fb;
        color: #1f2937;
        font-family: 'Segoe UI', system-ui, sans-serif;
    }
    .container {
        max-width: 1200px;
    }
    .page-shell {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        box-shadow: 0 12px 40px rgba(0,0,0,0.12);
        overflow: hidden;
    }
    .header {
        background: #d7722c;
        padding: 18px 16px 14px;
        text-align: center;
    }
    .header h1 {
        margin: 0;
        color: #ffffff;
        font-size: 20px;
        letter-spacing: 0.3px;
    }
    .header p {
        margin: 4px 0 0;
        color: #fef3e6;
        font-size: 13px;
    }
    .form-container {
        background: #ffffff;
        border: none;
        padding: 18px;
    }
    a { text-decoration: none; }
    .social-login {
        text-align: center;
        color: #4b5563;
        font-size: 14px;
    }
    .social-login a {
        color: #2563eb;
        text-decoration: none;
        font-weight: 600;
        transition: color 0.3s ease;
    }
    .social-login a:hover { color: #1d4ed8; cursor: pointer; }
    .error-banner {
        background: rgba(255, 0, 0, 0.15);
        color: #ff6b6b;
        padding: 10px;
        border-radius: 6px;
        margin-bottom: 12px;
    }
    .panel {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(480px, 1fr));
        gap: 18px;
    }
    .card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 18px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    }
    .card h3 {
        margin: 0 0 14px;
        color: #1d4ed8;
        font-size: 18px;
        letter-spacing: 0.2px;
    }
    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 12px 14px;
    }
    .form-group label {
        color: #374151;
        font-size: 13px;
    }
    .form-group input,
    .form-group select,
    .form-group textarea {
        background: #ffffff;
        border: 1px solid #d1d5db;
        color: #111827;
        height: 44px;
        border-radius: 8px;
        padding-left: 12px;
    }
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
    }
    .btn-submit {
        background: linear-gradient(90deg, #1d4ed8, #2563eb);
        border: none;
        height: 46px;
        font-weight: 700;
        letter-spacing: 0.2px;
        color: #fff;
    }
    .btn-submit:hover {
        background: linear-gradient(90deg, #1e40af, #1d4ed8);
    }
    .btn-secondary {
        background: linear-gradient(90deg, #10b981, #0d9467);
        border: none;
        color: #fff;
        padding: 12px 14px;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
    }
    .btn-secondary:hover { opacity: 0.95; }
    /* Map search bar styling */
    .map-search {
        position: absolute;
        top: 12px;
        left: 12px;
        right: 12px;
        z-index: 500;
    }
    .map-search input {
        width: 100%;
        height: 38px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        padding: 0 10px;
        background: rgba(255,255,255,0.9);
        color: #111827;
    }
</style>
<body>
    <div class="container">
        <div class="page-shell">
            <div class="header">
                <h1>Qresto</h1>
                <p>Register as Restaurant Owner</p>
            </div>
            <div class="form-container">
            <?php if ($error): ?>
                <div class="error-banner"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (!$passcodeVerified): ?>
                <form action="owner_register.php" method="POST" id="passcodeForm">
                    <input type="hidden" name="stage" value="passcode">
                    <div class="form-group">
                        <label for="owner_passcode">Owner Passcode</label>
                        <input type="password" id="owner_passcode" name="owner_passcode" placeholder="Enter owner passcode" required>
                    </div>
                    <button type="submit" class="btn-submit">CONTINUE</button>
                    <a href="register.html" class="btn-back"><span>←</span> Back to Role Selection</a>
                </form>
            <?php else: ?>
                <form action="owner_register.php" method="POST" id="ownerForm">
                    <input type="hidden" name="stage" value="register">
                    <div class="panel">
                        <div class="card">
                            <h3>Owner Information</h3>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="firstName">First Name</label>
                                    <input type="text" id="firstName" name="firstName" placeholder="First Name" value="<?php echo htmlspecialchars($_POST['firstName'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="lastName">Last Name</label>
                                    <input type="text" id="lastName" name="lastName" placeholder="Last Name" value="<?php echo htmlspecialchars($_POST['lastName'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" id="email" name="email" placeholder="dine@email.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="password">Password</label>
                                    <input type="password" id="password" name="password" placeholder="Create a secure password" required>
                                </div>
                                <div class="form-group">
                                    <label for="phone">Phone Number</label>
                                    <input type="tel" id="phone" name="phone" placeholder="+961 0 000 000" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="confirmPassword">Confirm Password</label>
                                    <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Re-enter your password" required>
                                </div>
                                <div class="form-group">
                                    <label for="address">Address</label>
                                    <input type="text" id="address" name="address" placeholder="123 Main St." value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="city_id">City</label>
                                    <select id="city_id" name="city_id" required>
                                        <option value="">Select a city</option>
                                        <?php foreach ($cities as $city): ?>
                                            <option value="<?php echo $city['city_id']; ?>" <?php echo isset($_POST['city_id']) && $_POST['city_id'] == $city['city_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($city['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="state">State / Region</label>
                                    <input type="text" id="state" name="state" placeholder="State / Region" value="<?php echo htmlspecialchars($_POST['state'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <h3>Branch Information</h3>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="branchName">Restaurant / Branch Name</label>
                                    <input type="text" id="branchName" name="branchName" placeholder="Branch name" value="<?php echo htmlspecialchars($_POST['branchName'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="cuisineType">Cuisine Type</label>
                                    <input type="text" id="cuisineType" name="cuisineType" placeholder="e.g., Italian" value="<?php echo htmlspecialchars($_POST['cuisineType'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="branchPhone">Branch Phone Number</label>
                                    <input type="tel" id="branchPhone" name="branchPhone" placeholder="+961 0 000 000" value="<?php echo htmlspecialchars($_POST['branchPhone'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="number_of_tables">Number of Tables</label>
                                    <input type="number" min="0" id="number_of_tables" name="number_of_tables" placeholder="e.g., 10" value="<?php echo htmlspecialchars($_POST['number_of_tables'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="card" style="margin-top:14px;">
                                <h3 style="margin-bottom:8px;">Branch Location</h3>
                                <p style="font-size:13px;color:#c9b098;margin-bottom:8px;">Click the map to drop a pin. Drag the pin to adjust.</p>
                                <div style="position:relative;">
                                    <div class="map-search">
                                        <input type="text" placeholder="Search by name or address (visual only)" aria-label="Search location">
                                    </div>
                                    <div id="map" style="height:360px;border-radius:12px;overflow:hidden;border:1px solid rgba(255,255,255,.12);"></div>
                                </div>
                                <div class="form-group" style="margin-top:10px;">
                                    <label for="address_label">Address label (optional)</label>
                                    <input type="text" id="address_label" name="address_label" placeholder="e.g., Near main square" value="<?php echo htmlspecialchars($_POST['address_label'] ?? ''); ?>">
                                </div>
                                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                                    <div style="flex:1;min-width:140px;">
                                        <label style="font-size:12px;color:#c9b098;">Latitude</label>
                                        <input type="text" id="lat_display" readonly>
                                    </div>
                                    <div style="flex:1;min-width:140px;">
                                        <label style="font-size:12px;color:#c9b098;">Longitude</label>
                                        <input type="text" id="lng_display" readonly>
                                    </div>
                                    <button type="button" id="useLocationBtn" class="btn-secondary" style="flex:1;min-width:160px;">Use my location</button>
                                </div>
                                <input type="hidden" name="latitude" id="latitude" value="<?php echo htmlspecialchars($_POST['latitude'] ?? ''); ?>">
                                <input type="hidden" name="longitude" id="longitude" value="<?php echo htmlspecialchars($_POST['longitude'] ?? ''); ?>">
                                <input type="hidden" name="map_pin" id="map_pin" value="<?php echo htmlspecialchars($_POST['map_pin'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" style="width:100%;margin-top:16px;">REGISTER NOW</button>
                    <div class="social-login" style="margin-top:10px;">Already have an account? <a href="../login/login.html">Login here</a></div>
                </form>
            <?php endif; ?>
            </div>
        </div>
    </div>
    <script>
        // Basic password match check on the client to reduce form churn
        const ownerForm = document.getElementById('ownerForm');
        if (ownerForm) {
            ownerForm.addEventListener('submit', function(e) {
                const pwd = document.getElementById('password').value;
                const confirmPwd = document.getElementById('confirmPassword').value;
                if (pwd !== confirmPwd) {
                    e.preventDefault();
                    alert('Passwords do not match. Please re-enter.');
                }
            });
        }
    </script>
    <script src="/assets/dist/leaflet.js"></script>

    <script>
        (function() {
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const mapPinInput = document.getElementById('map_pin');
            const latDisplay = document.getElementById('lat_display');
            const lngDisplay = document.getElementById('lng_display');
            const useLocationBtn = document.getElementById('useLocationBtn');

            const defaultLat = parseFloat(latInput.value) || 33.8938;
            const defaultLng = parseFloat(lngInput.value) || 35.5018;

            const map = L.map('map').setView([defaultLat, defaultLng], 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);

            let marker = null;

            function sync(lat, lng) {
                const latFixed = Number(lat).toFixed(7);
                const lngFixed = Number(lng).toFixed(7);
                latInput.value = latFixed;
                lngInput.value = lngFixed;
                mapPinInput.value = `${latFixed},${lngFixed}`;
                if (latDisplay) latDisplay.value = latFixed;
                if (lngDisplay) lngDisplay.value = lngFixed;
            }

            function setPoint(lat, lng) {
                if (!marker) {
                    marker = L.marker([lat, lng], { draggable:true }).addTo(map);
                    marker.on('dragend', () => {
                        const p = marker.getLatLng();
                        sync(p.lat, p.lng);
                    });
                } else {
                    marker.setLatLng([lat, lng]);
                }
                sync(lat, lng);
            }

            map.on('click', (e) => setPoint(e.latlng.lat, e.latlng.lng));

            // Initialize marker if we already have coords
            if (latInput.value && lngInput.value) {
                setPoint(parseFloat(latInput.value), parseFloat(lngInput.value));
            } else {
                // set display to defaults
                sync(defaultLat, defaultLng);
            }

            if (useLocationBtn) {
                useLocationBtn.addEventListener('click', () => {
                    if (!navigator.geolocation) {
                        alert('Geolocation is not supported by your browser.');
                        return;
                    }
                    navigator.geolocation.getCurrentPosition((pos) => {
                        const { latitude, longitude } = pos.coords;
                        map.setView([latitude, longitude], 15);
                        setPoint(latitude, longitude);
                    }, () => {
                        alert('Unable to retrieve your location.');
                    });
                });
            }
        })();
    </script>
</body>
</html>

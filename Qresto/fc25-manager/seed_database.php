<?php
require_once 'includes/functions.php';
require_once 'utils/csv_importer.php';

// Mock session for CLI or direct run
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = getDB();

// Get the first active save ID
$stmt = $db->query("SELECT save_id FROM career_saves ORDER BY save_id DESC LIMIT 1");
$save_id = $stmt->fetchColumn();

if (!$save_id) {
    echo "No career save found. Please create a save first.\n";
    exit;
}

// Check if we already have data FOR THIS SAVE
$stmt = $db->prepare("SELECT COUNT(*) FROM players WHERE save_id = ? AND is_active = 0");
$stmt->execute([$save_id]);
$count = $stmt->fetchColumn();

if ($count > 0) {
    echo "Save $save_id already contains $count inactive players. Skipping import.\n";
    exit;
}

echo "Importing CSV for Save ID: $save_id...\n";
$csv_path = __DIR__ . '/docs/new-players-data-full.csv';

$result = importPlayersFromCSV($csv_path, $save_id);

if ($result['success']) {
    echo "Successfully imported " . $result['count'] . " players.\n";
} else {
    echo "Error: " . $result['error'] . "\n";
}
?>

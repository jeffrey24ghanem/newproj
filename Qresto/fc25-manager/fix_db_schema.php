<?php
require_once __DIR__ . '/includes/functions.php';

$db = getDB();

function checkTableStructure($tableName) {
    global $db;
    echo "Checking table: $tableName\n";
    try {
        $stmt = $db->query("DESCRIBE $tableName");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "Columns found: " . implode(", ", $columns) . "\n";
        
        if (!in_array('league', $columns)) {
            echo "❌ 'league' column MISSING!\n";
            return false;
        } else {
            echo "✅ 'league' column exists.\n";
            return true;
        }
    } catch (PDOException $e) {
        echo "Error checking table: " . $e->getMessage() . "\n";
        return false;
    }
    echo "\n";
}

echo "<pre>";
$refereesOk = checkTableStructure('referees');
$oppositionOk = checkTableStructure('opposition_profiles');

if (!$refereesOk) {
    echo "Fixing 'referees' table...\n";
    try {
        $db->exec("ALTER TABLE referees ADD COLUMN league VARCHAR(50) NOT NULL DEFAULT 'Premier League' AFTER referee_name");
        $db->exec("CREATE INDEX idx_league ON referees(league)");
        echo "✅ Fixed 'referees' table.\n";
    } catch (PDOException $e) {
        echo "Failed to fix referees: " . $e->getMessage() . "\n";
    }
}

if (!$oppositionOk) {
    echo "Fixing 'opposition_profiles' table...\n";
    try {
        $db->exec("ALTER TABLE opposition_profiles ADD COLUMN league VARCHAR(50) NOT NULL DEFAULT 'Premier League' AFTER team_name");
        $db->exec("CREATE INDEX idx_league ON opposition_profiles(league)");
        echo "✅ Fixed 'opposition_profiles' table.\n";
    } catch (PDOException $e) {
        echo "Failed to fix opposition_profiles: " . $e->getMessage() . "\n";
    }
}

echo "Done.</pre>";

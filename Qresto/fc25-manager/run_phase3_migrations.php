<?php
/**
 * Database Migration Runner for Phase 3
 * Run this file once to create all Phase 3 tables
 */

require_once __DIR__ . '/includes/functions.php';

echo "=== FC25 Manager - Phase 3 Database Migration ===\n\n";

$db = getDB();

// Migration files to run
$migrations = [
    'migration_v10_match_preparation.sql' => 'Match Preparation Hub (Opposition & Referees)',
    'migration_v11_player_development.sql' => 'Player Development Tracker',
    'migration_v12_achievements.sql' => 'Achievement System'
];

$success = 0;
$failed = 0;

foreach ($migrations as $file => $description) {
    $filepath = __DIR__ . '/database/' . $file;
    
    echo "Running: $description\n";
    echo "File: $file\n";
    
    if (!file_exists($filepath)) {
        echo "❌ ERROR: File not found!\n\n";
        $failed++;
        continue;
    }
    
    try {
        $sql = file_get_contents($filepath);
        
        // Split by semicolons to execute multiple statements
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            fn($s) => !empty($s) && !preg_match('/^--/', $s)
        );
        
        foreach ($statements as $statement) {
            if (empty($statement)) continue;
            $db->exec($statement);
        }
        
        echo "✅ SUCCESS: Migration completed\n\n";
        $success++;
        
    } catch (PDOException $e) {
        // Check if error is "table already exists"
        if (strpos($e->getMessage(), '1050') !== false) {
            echo "⚠️  WARNING: Tables already exist (skipping)\n\n";
            $success++;
        } else {
            echo "❌ ERROR: " . $e->getMessage() . "\n\n";
            $failed++;
        }
    }
}

echo "=== Migration Summary ===\n";
echo "✅ Successful: $success\n";
echo "❌ Failed: $failed\n\n";

if ($failed === 0) {
    echo "🎉 All migrations completed successfully!\n";
    echo "You can now use:\n";
    echo "  - Match Preparation Hub (Match Day → Match Prep)\n";
    echo "  - Player Development Tracker (Squad Management → Development)\n";
    echo "  - Achievement System (Analytics → Achievements)\n";
} else {
    echo "⚠️  Some migrations failed. Please check the errors above.\n";
}

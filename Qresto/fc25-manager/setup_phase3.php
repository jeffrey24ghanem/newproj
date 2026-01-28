<?php
/**
 * ONE-CLICK PHASE 3 SETUP
 * This script will automatically create all Phase 3 database tables and populate data
 */

require_once __DIR__ . '/includes/functions.php';

// Set content type to HTML for better display
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Phase 3 Setup - FC25 Manager</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            padding: 40px;
            margin: 0;
        }
        .container { 
            max-width: 900px; 
            margin: 0 auto; 
            background: rgba(255,255,255,0.05);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        h1 { 
            color: #10b981; 
            text-align: center;
            font-size: 36px;
            margin-bottom: 10px;
        }
        .subtitle {
            text-align: center;
            color: rgba(255,255,255,0.7);
            margin-bottom: 40px;
        }
        .step { 
            background: rgba(255,255,255,0.08); 
            padding: 20px; 
            margin: 15px 0; 
            border-radius: 12px;
            border-left: 4px solid #7c3aed;
        }
        .success { 
            color: #10b981; 
            font-weight: bold;
            border-left-color: #10b981;
        }
        .error { 
            color: #ef4444; 
            font-weight: bold;
            border-left-color: #ef4444;
        }
        .warning { 
            color: #f59e0b; 
            border-left-color: #f59e0b;
        }
        .summary {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.2), rgba(16, 185, 129, 0.2));
            padding: 30px;
            border-radius: 16px;
            margin-top: 30px;
            text-align: center;
        }
        .summary h2 {
            margin-top: 0;
            color: #10b981;
        }
        code {
            background: rgba(0,0,0,0.3);
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
        }
        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #7c3aed, #10b981);
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            margin: 10px 5px;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>🚀 Phase 3 Database Setup</h1>
    <p class="subtitle">Automatic installation of all Phase 3 features</p>

<?php

$db = getDB();
$success = 0;
$failed = 0;
$warnings = 0;

// Migration steps in correct order
$migrations = [
    // Step 1: Create base tables
    [
        'name' => 'Opposition Profiles Table',
        'file' => 'migration_v10_part1_tables.sql',
        'critical' => true
    ],
    [
        'name' => 'Referees Table',
        'file' => 'migration_v10_part2_referees.sql',
        'critical' => true
    ],
    [
        'name' => 'Match Preparation Table',
        'file' => 'migration_v10_part3_match_prep.sql',
        'critical' => true
    ],
    [
        'name' => 'Player Development Tables',
        'file' => 'migration_v11_player_development.sql',
        'critical' => true
    ],
    [
        'name' => 'Achievement System Tables',
        'file' => 'migration_v12_achievements.sql',
        'critical' => true
    ],
    [
        'name' => 'Match Statistics Columns',
        'file' => 'migration_v13_match_details.sql',
        'critical' => true
    ],
    // Step 2: Populate data
    [
        'name' => 'Team & Referee Data (70+ teams, 25 referees)',
        'file' => 'migration_v10_match_preparation.sql',
        'critical' => false
    ]
];

foreach ($migrations as $index => $migration) {
    $stepNum = $index + 1;
    $filepath = __DIR__ . '/database/' . $migration['file'];
    
    echo "<div class='step'>";
    echo "<strong>Step {$stepNum}:</strong> {$migration['name']}<br>";
    echo "<small>File: <code>{$migration['file']}</code></small><br><br>";
    
    if (!file_exists($filepath)) {
        echo "<span class='error'>❌ ERROR: File not found!</span>";
        $failed++;
        echo "</div>";
        continue;
    }
    
    try {
        $sql = file_get_contents($filepath);
        
        // Execute the SQL
        $db->exec($sql);
        
        echo "<span class='success'>✅ SUCCESS</span>";
        $success++;
        
    } catch (PDOException $e) {
        $errorMsg = $e->getMessage();
        
        // Check if it's just "already exists" - that's OK
        if (strpos($errorMsg, '1050') !== false || strpos($errorMsg, 'already exists') !== false) {
            echo "<span class='warning'>⚠️ Already exists (skipped)</span>";
            $warnings++;
            $success++; // Count as success
        } 
        // Check for duplicate entry - also OK
        else if (strpos($errorMsg, '1062') !== false || strpos($errorMsg, 'Duplicate entry') !== false) {
            echo "<span class='warning'>⚠️ Data already populated (skipped)</span>";
            $warnings++;
            $success++; // Count as success
        }
        // Real error
        else {
            echo "<span class='error'>❌ ERROR: " . htmlspecialchars($errorMsg) . "</span>";
            if ($migration['critical']) {
                $failed++;
            } else {
                $warnings++;
            }
        }
    }
    
    echo "</div>";
    flush();
}

// Summary
echo "<div class='summary'>";
echo "<h2>📊 Setup Summary</h2>";
echo "<p style='font-size: 24px; margin: 20px 0;'>";
echo "<span style='color: #10b981;'>✅ {$success} Successful</span> | ";
echo "<span style='color: #f59e0b;'>⚠️ {$warnings} Warnings</span> | ";
echo "<span style='color: #ef4444;'>❌ {$failed} Failed</span>";
echo "</p>";

if ($failed === 0) {
    echo "<h3 style='color: #10b981;'>🎉 Setup Complete!</h3>";
    echo "<p>All Phase 3 features are now ready to use:</p>";
    echo "<ul style='text-align: left; display: inline-block;'>";
    echo "<li><strong>Match Preparation Hub</strong> - Match Day → Match Prep</li>";
    echo "<li><strong>Player Development</strong> - Squad Management → Development</li>";
    echo "<li><strong>Achievement System</strong> - Analytics → Achievements</li>";
    echo "<li><strong>Match Details Editor</strong> - Match Day → Edit Match</li>";
    echo "</ul>";
    echo "<br><br>";
    echo "<a href='pages/match_preparation.php' class='btn'>🎯 Try Match Prep</a>";
    echo "<a href='pages/achievements.php' class='btn'>🏆 View Achievements</a>";
    echo "<a href='pages/edit_match_details.php' class='btn'>📝 Edit Matches</a>";
} else {
    echo "<h3 style='color: #ef4444;'>⚠️ Some Steps Failed</h3>";
    echo "<p>Please check the errors above and try running the failed migrations manually in phpMyAdmin.</p>";
    echo "<a href='QUICK_SETUP.md' class='btn'>📖 View Manual Setup Guide</a>";
}

echo "</div>";

?>

</div>
</body>
</html>

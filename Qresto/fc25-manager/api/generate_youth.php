<?php
require_once '../includes/functions.php';
header('Content-Type: application/json');
requireLogin();

$save = getActiveSave();
if (!$save) {
    echo json_encode(['success' => false, 'message' => 'No active save.']);
    exit;
}

$db = getDB();

// Scouting Logic: Generate 1-3 players
$count = rand(1, 3);
$generated = [];

for ($i = 0; $i < $count; $i++) {
    // Random Generation
    $names = ['Liam', 'Noah', 'Elias', 'Matteo', 'Lucas', 'Leo', 'Gabriel', 'Arthur', 'Theo', 'Milan'];
    $surnames = ['Smith', 'Silva', 'Rossi', 'Muller', 'Dubois', 'Hernandez', 'Garcia', 'Kovacic', 'Popov', 'Santos'];
    
    $name = $names[array_rand($names)] . ' ' . $surnames[array_rand($surnames)];
    $positions = ['GK', 'CB', 'LB', 'RB', 'CDM', 'CM', 'CAM', 'RW', 'LW', 'ST'];
    $pos = $positions[array_rand($positions)];
    
    $age = rand(15, 17);
    
    // Weighted Potential (Scouts find gems rarely)
    // 60% chance: 70-80 POT
    // 30% chance: 80-88 POT
    // 10% chance: 88-94 POT
    $roll = rand(1, 100);
    if ($roll > 90) {
        $pot = rand(88, 94);
    } elseif ($roll > 60) {
        $pot = rand(80, 87);
    } else {
        $pot = rand(70, 79);
    }
    
    // Current is usually much lower than potential
    $ovr = rand(45, 60);
    
    $sql = "INSERT INTO academy_players (save_id, player_name, position, age, current_rating, potential_rating, wage_demand) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        $save['save_id'],
        $name,
        $pos,
        $age,
        $ovr,
        $pot,
        500 // Base wage demand
    ]);
    
    $generated[] = ['name' => $name, 'pot' => $pot];
}

echo json_encode([
    'success' => true, 
    'message' => "Scout returned with " . count($generated) . " new prospect(s).",
    'data' => $generated
]);
?>

<?php
require_once __DIR__ . '/../includes/functions.php';

function importPlayersFromCSV($filepath, $save_id) {
    if (!file_exists($filepath)) {
        return ['success' => false, 'error' => 'File not found'];
    }

    $handle = fopen($filepath, "r");
    if ($handle === FALSE) {
        return ['success' => false, 'error' => 'Cannot open file'];
    }

    $db = getDB();
    $count = 0;
    
    // Get headers to map columns
    $headers = fgetcsv($handle, 1000, ",");
    // Normalize headers: lowercase, trim
    $headers = array_map(function($h) { return trim(strtolower($h)); }, $headers);

    $sql = "INSERT INTO players (save_id, player_name, position, age, overall_rating, potential_rating, market_value, wage, contract_type, form_rating, is_active) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)";
    $stmt = $db->prepare($sql);

    while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
        // Map data using headers or assume specific order
        if(count($headers) === count($row)) {
             $data = array_combine($headers, $row);
        } else {
             continue; // Skip malformed rows
        }

        // Defaults & CSV Mapping
        $name = $data['name'] ?? $data['player_name'] ?? 'Unknown';
        $pos = $data['best_position'] ?? $data['position'] ?? 'CM'; // best_position is better
        $age = 20; // CSV doesn't have age directly? It has 'dob'.
        if(isset($data['dob'])) {
             $dob = new DateTime($data['dob']);
             $now = new DateTime();
             $age = $now->diff($dob)->y;
        }

        $ovr = $data['overall_rating'] ?? 60;
        $pot = $data['potential'] ?? $ovr;
        $val = $data['value'] ?? '€0';
        $wage = $data['wage'] ?? '€0';
        
        $contract = 'rotation';
        $form = 6.0;

        try {
            $stmt->execute([
                $save_id,
                $name,
                $pos,
                (int)$age,
                (int)$ovr,
                (int)$pot,
                $val,
                $wage,
                $contract,
                (float)$form
            ]);
            $count++;
        } catch (Exception $e) {
            // Skip invalid rows
            continue;
        }
    }

    fclose($handle);
    return ['success' => true, 'count' => $count];
}
?>

<?php
require_once '../includes/functions.php';
requireLogin();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext === 'csv') {
            require_once '../utils/csv_importer.php';
            $result = importPlayersFromCSV($file['tmp_name'], getActiveSave()['save_id']);
            if ($result['success']) {
                $message = '<div class="alert alert-success">Import Successful! Imported: ' . $result['count'] . ' players.</div>';
            } else {
                $message = '<div class="alert alert-error">Import Failed: ' . $result['error'] . '</div>';
            }
        } else {
            $message = '<div class="alert alert-error">Invalid file format. Please upload a .csv file.</div>';
        }
    } else {
        $message = '<div class="alert alert-error">Upload error. Code: ' . $file['error'] . '</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Import - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>

        <main class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1 class="page-title">Data Ingestion</h1>
                    <p class="page-subtitle">Bulk import player data via CSV</p>
                </div>

                <?= $message ?>

                <div class="stat-card glass-panel" style="max-width: 600px; margin: 0 auto;">
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="form-group mb-4">
                            <label class="form-label">Select CSV File</label>
                            <div style="border: 2px dashed rgba(255,255,255,0.1); padding: 40px; text-align: center; border-radius: 12px; position: relative;">
                                <input type="file" name="csv_file" accept=".csv" required 
                                       style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer;">
                                <div style="font-size: 2rem; margin-bottom: 12px;">📁</div>
                                <div>Click or Drag CSV here</div>
                            </div>
                        </div>

                        <div class="alert" style="background: rgba(124, 58, 237, 0.05); border: 1px solid rgba(124, 58, 237, 0.1);">
                            <strong>Format Guide:</strong><br>
                            player_name, position, age, overall_rating, contract_type, form_rating...
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;">START IMPORT</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>

<?php
include_once("system/owner.php");
require_owner();
include_once("system/owner.php");
include_once("system/utils.php");
$venue_id=1;

if($_SERVER['REQUEST_METHOD']=="POST" && isset($_POST['add_table'])){
$code=clean($_POST['table_code']);
$capacity=intval($_POST['capacity']);
if($code&&$capacity>0){
    add_table($venue_id,$code,$capacity);
    set_flash("Table added successfully");
    redirect("manage_tables.php");
}
}
$tables=get_tables($venue_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tables -  Qresto</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark px-3">
        <a href="dashboard.php" class="navbar-brand">← Dashboard</a>
        <span class="navbar-text text-white">Tables Management</span>
    </nav>
    <div class="container my-4">
        <?php flash_message(); ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header">Add New Table</div>
            <div class="card-body">
                <form method="POST" class="row g-2">
                    <div class="col-md-5">
                        <input type="text" name="table_code" class="form-control" placeholder="Table Code" required>
                    </div>
                    <div class="col-md-4">
                        <input type="number" name="capacity" class="form-control" placeholder="Capacity" required>
                    </div>
                    <div class="col-md-3">
                        <button name="add_table" class="btn btn-primary w-100">Add Table</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="card shadow-sm">
            <div class="card-header">Existing Tables</div>
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>Table Code</th>
                        <th>Capacity</th>
                        <th>QR</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($t=$tables->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($t['table_code']); ?></td>
                            <td><?= $t['capacity']; ?></td>
                            <td>
                                <a href="generate_qr.php?id=<?= $t['table_id'] ?>" class="btn btn-sm btn-secondary">Generate QR</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                </tbody>
                </table>
            </div>
        </div>
</body>
</html>
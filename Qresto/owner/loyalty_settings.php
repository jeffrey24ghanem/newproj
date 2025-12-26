<?php 
include_once("../system/auth.php");
require_owner();
include_once("../system/owner.php");
include_once("../system/utils.php");
$venue_id=1;

if($_SERVER['REQUEST_METHOD']==='POST'){
    $points=floatval($_POST['points_per_dollar']);
    $min=intval($_POST['min_redeem']);
    $active=isset($_POST['is_active'])?1:0;
    save_loyalty_rule($venue_id,$points,$min,$active);
    set_flash("Loyalty settings updated");
    redirect("loyalty_settings.php");
}

$rules=get_loyalty_rules($venue_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loyalty Settings</title>
    <link rel="stylesheet" href="../assets/css/style.css">
     <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark px-3">
        <a href="dashboard.php" class="navbar-brand">← Dashboard</a>
        <span class="navbar-text text-white">Loyalty  Settings</span>
    </nav>
    <div class="container my-4">
        <?php flash_message(); ?>
        <div class="card shadow-sm">
            <div class="card-header">Configure Loyalty Rules</div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="number" class="form-label">Points per $1 spent</label>
                        <input id="number" type="number" step="0.1" name="points_per_dollar" value="<?= $rules['points_per_dollar']??1; ?>" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="min" class="form-label">Minimum points to redeem</label>
                        <input id="min" type="number" name="min_redeem" value="<?= $rules['min_redeem_points']?? 50 ?>" class="form-control" required>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="is_active" class="form-check-input" <?= (!empty($rules)&& $rules['is_active']) ?'checked':''; ?> >
                        <label class="form-check-label" required>Enable Loyalty Program</label>
                    </div>
                    <button class="btn btn-success">Save Settings</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
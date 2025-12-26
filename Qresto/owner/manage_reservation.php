<?php 
include_once("../system/auth.php");
require_owner();
include_once("../system/owner.php");
include_once("../system/utils.php");

$venue_id=1;
if(isset($_GET['id'], $_GET['action'])){
$res_id=intval($_GET['id']);
$action=$_GET['action'];
if(in_array($action,['confirmed','cancelled'])){
    update_reservation_status($res_id,$action);
    set_flash("Reservation updated");
    redirect("manage_reservation.php");
}
}
$reservations=get_reservations_by_venue($venue_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reservations</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark px-3">
    <a href="dashboard.php" class="navbar-brand">← Dashboard</a>
    <span class="navbar-text text-white">Reservation Management</span>
</nav>
<div class="container my-4">
<?php flash_message();?>
<div class="card shadow-sm">
    <div class="card-header">upcoming reservations</div>
    <table class="table table-stripped mb-0">
        <thead>
            <tr>
                <th>Customer</th>
                <th>Email</th>
                <th>Date & Time</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while($r=$reservations->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($r['full_name']); ?></td>
                    <td><?= htmlspecialchars($r['email']); ?></td>
                    <td><?= date("d M Y - H:i",strtotime($r['scheduled_at'])) ?></td>
                    <td>
                        <span class="badge bg-<?= match($r['status']){
                            'pending'=>'warning',
                            'confirmed'=>'success',
                            'cancelled'=>'danger',
                            'late'=>'secondary',
                            default=>'light'};?>"><?= ucfirst($r['status']) ?>
                            </span>
                    </td>
                    <td>
                        <?php if ($r['status']==='pending'): ?>
                            <a href="?id=<?=$r['reservation_id'];  ?>&action=confirmed" class="btn btn-sm btn-success">confirmed</a>
                            <a href="?id=<?= $r['reservation_id']; ?>&action=cancelled"class="btn btn-sm btn-danger">cancel</a>
                        <?php else: ?>
                            -
                            <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
</div>
</body>
</html>
<?php
include_once("../system/auth.php");
require_owner();
include_once("../system/owner.php");
include_once("../system/utils.php");
$venue_id=1;

if($_SERVER['REQUEST_METHOD']=="POST" && isset($_POST['add_staff'])){
    $email=clean($_POST['email']);
    $role=intval($_POST['staff_role']);
    $user=get_user_by_email($email);
    if($user){
        add_staff($user['user_id'],$venue_id,$role);
        set_flash("Staff member added successfully");
        redirect("manage_staff.php");
    }else{
        set_flash("User with this email does not exist");
    }
}

if(isset($_GET['toggle'])){
    $staff_id=intval($_GET['toggle']);
    $status=intval($_GET['status']);
    update_staff_status($staff_id,$status);
    redirect("manage_staff.php");
}

$staff=get_staff_by_venue($venue_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff-Qresto</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark px-3">
        <a href="dashboard.php" class="navbar-brand">← Dashboard</a>
        <span class="navbar-text text-white">Staff Management</span>
    </nav>
    <div class="container my-4">
        <?php flash_message();?>
        <div class="card shadow-sm mb-4">
            <div class="card-header">Add Staff Member</div>
            <div class="card-body">
                <form method="POST" class="row g-2">
                    <div class="col-md-5">
                        <input type="email" name="email" class="form-control" placeholder="User Email" required>
                    </div>
                    <div class="col-md-4">
                        <select name="staff_role" class="form-select" required>
                            <option value="">Select Role</option>
                            <option value="1">Waiter</option>
                            <option value="2">Chef</option>
                            <option value="3">Manager</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button name="add_staff" class="btn btn-primary w-100">Add Staff</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="card shadow-sm">
            <div class="card-header">Current Staff</div>
            <table class="table table-stripped mb-0">
                  <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                  </thead>
                <tbody>
                    <?php while ($s = $staff->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($s['full_name']); ?></td>
                <td><?= htmlspecialchars($s['email']); ?></td>
                <td>
                    <?= match($s['staff_role']) {
                        1 => 'Waiter',
                        2 => 'Kitchen',
                        3 => 'Manager',
                        default => 'Unknown'
                    }; ?>
                </td>
                <td><?= $s['is_active'] ? 'Active' : 'Inactive'; ?></td>
                <td>
                    <?php if ($s['is_active']): ?>
                        <a href="?toggle=<?= $s['staff_id']; ?>&status=0" class="btn btn-sm btn-warning">Deactivate</a>
                    <?php else: ?>
                        <a href="?toggle=<?= $s['staff_id']; ?>&status=1" class="btn btn-sm btn-success">Activate</a>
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
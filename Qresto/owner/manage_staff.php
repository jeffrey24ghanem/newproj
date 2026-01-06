<?php
include_once("../system/auth.php");
require_owner();
include_once("../system/owner.php");
include_once("../system/utils.php");

$context = load_owner_branch_context($_SESSION['user_id']);

if (!$context) {
    die("No venue or branch assigned to this owner.");
}

$_SESSION['venue_id']  = $context['venue_id'];
$_SESSION['branch_id'] = $context['branch_id'];
$_SESSION['branch_name'] = $context['branch_name'];
$venue_id = $_SESSION['venue_id'];
$branch_id = $_SESSION['branch_id'];

/* ================= CREATE STAFF ACCOUNT ================= */
if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['add_staff'])) {

    $first_name = clean($_POST['first_name']);
    $last_name  = clean($_POST['last_name']);
    $email      = clean($_POST['email']);
    $phone      = clean($_POST['phone']);
    $role       = clean($_POST['role']);
    $username   = clean($_POST['username']);
    $password   = $_POST['password'];

    if ($first_name && $last_name && $email && $role && $username && $password) {

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        /* ===== CREATE USER (LOGIN ACCOUNT) ===== */
        $role_map = [
            'owner'   => 1,
            'manager' => 2,
            'waiter'  => 3,
            'chef'    => 4,
            'cashier' => 5
        ];
        $role_type_id = $role_map[$role] ?? 3;

        $stmt = $con->prepare("
            INSERT INTO user (name, email, password_hash, phone, role_type_id)
            VALUES (?, ?, ?, ?, ?)
        ");
        $full_name = $first_name . ' ' . $last_name;
        $stmt->bind_param("ssssi", $full_name, $email, $password_hash, $phone, $role_type_id);

        if ($stmt->execute()) {

            /* ===== CREATE STAFF RECORD ===== */
            $stmt = $con->prepare("
                INSERT INTO staff
                (branch_id, first_name, last_name, email, phone, role, username, password, status, hire_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', CURDATE())
            ");
            $stmt->bind_param(
                "isssssss",
                $branch_id,
                $first_name,
                $last_name,
                $email,
                $phone,
                $role,
                $username,
                $password_hash
            );
            $stmt->execute();

            set_flash("Staff account created successfully. Credentials can now be shared.");
        } else {
            set_flash("Failed to create staff account. Email may already exist.");
        }

        redirect("manage_staff.php");
    }
}

/* ================= TOGGLE STATUS ================= */
if (isset($_GET['toggle'], $_GET['status'])) {
    $staff_id = intval($_GET['toggle']);
    $status   = clean($_GET['status']);
    $stmt = $con->prepare("UPDATE staff SET status=? WHERE staff_id=?");
    $stmt->bind_param("si", $status, $staff_id);
    $stmt->execute();
    redirect("manage_staff.php");
}

/* ================= FETCH STAFF ================= */
$staff = $con->query("
    SELECT * FROM staff
    WHERE branch_id = $branch_id
    ORDER BY created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Staff - Qresto</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
/* ===== SAME DESIGN – UNTOUCHED ===== */
:root {
    --primary:#4F46E5;--primary-dark:#4338CA;--secondary:#10B981;
    --danger:#EF4444;--warning:#F59E0B;--dark:#1F2937;
    --light:#F9FAFB;--gray:#6B7280;--border:#E5E7EB;
}
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',system-ui}
body{background:linear-gradient(135deg,#667eea,#764ba2);min-height:100vh;padding:20px}
.container{max-width:1400px;margin:auto}
.header{display:flex;justify-content:space-between;align-items:center;padding:30px 0}
.logo{font-size:32px;font-weight:800;color:#fff;text-decoration:none}
.back-btn{background:rgba(255,255,255,.1);color:#fff;padding:12px 24px;border-radius:12px;text-decoration:none;font-weight:600}
.main-card{background:#fff;border-radius:24px;padding:40px;box-shadow:0 20px 60px rgba(0,0,0,.1)}
.card-header{font-size:28px;font-weight:700;margin-bottom:30px}
.flash-message{background:var(--secondary);color:#fff;padding:15px;border-radius:12px;margin-bottom:30px}
.add-form{background:var(--light);border-radius:16px;padding:25px;margin-bottom:40px}
.form-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:15px}
.form-input,.form-select{padding:12px;border:2px solid var(--border);border-radius:10px}
.btn-primary{background:var(--primary);color:#fff;border:none;border-radius:10px;padding:12px;font-weight:600}
.staff-table{width:100%;border-collapse:collapse}
.staff-table th,.staff-table td{padding:18px;border-bottom:1px solid var(--border)}
.status-badge{padding:8px 16px;border-radius:50px;color:#fff;font-weight:600}
.active{background:linear-gradient(135deg,#10B981,#34D399)}
.inactive{background:linear-gradient(135deg,#6B7280,#9CA3AF)}
.btn-warning{background:var(--warning);color:#fff;padding:8px 14px;border-radius:8px;text-decoration:none}
.btn-success{background:var(--secondary);color:#fff;padding:8px 14px;border-radius:8px;text-decoration:none}
</style>
</head>

<body>
<div class="container">

<div class="header">
<a href="dashboard.php" class="back-btn">← Back</a>
<a href="dashboard.php" class="logo">👥 Qresto Staff</a>
</div>

<div class="main-card">
<div class="card-header">👔 Staff Management</div>

<?php if(isset($_SESSION['flash'])): ?>
<div class="flash-message"><?= $_SESSION['flash']; unset($_SESSION['flash']); ?></div>
<?php endif; ?>

<div class="add-form">
<h3>➕ Create Staff Account</h3>
<form method="POST" class="form-grid">
<input name="first_name" class="form-input" placeholder="First Name" required>
<input name="last_name" class="form-input" placeholder="Last Name" required>
<input name="email" class="form-input" placeholder="Email" required>
<input name="phone" class="form-input" placeholder="Phone">
<select name="role" class="form-select" required>
<option value="">Role</option>
<option value="waiter">Waiter</option>
<option value="chef">Chef</option>
<option value="manager">Manager</option>
<option value="cashier">Cashier</option>
</select>
<input name="username" class="form-input" placeholder="Username" required>
<input name="password" class="form-input" placeholder="Temporary Password" required>
<button name="add_staff" class="btn-primary">Create Account</button>
</form>
</div>

<table class="staff-table">
<thead>
<tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr>
</thead>
<tbody>
<?php while($s=$staff->fetch_assoc()): ?>
<tr>
<td><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></td>
<td><?= htmlspecialchars($s['email']) ?></td>
<td><?= ucfirst($s['role']) ?></td>
<td><span class="status-badge <?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span></td>
<td>
<?php if($s['status']==='active'): ?>
<a href="?toggle=<?= $s['staff_id'] ?>&status=inactive" class="btn-warning">Deactivate</a>
<?php else: ?>
<a href="?toggle=<?= $s['staff_id'] ?>&status=active" class="btn-success">Activate</a>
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

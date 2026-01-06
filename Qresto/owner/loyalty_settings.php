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

/* ================= HANDLE SAVE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $points_per_dollar = floatval($_POST['points_per_dollar']);
    $min_redeem        = intval($_POST['min_redeem']);
    $is_active         = isset($_POST['is_active']) ? 1 : 0;

    save_loyalty_rule(
        $branch_id,
        $points_per_dollar,
        $min_redeem,
        $is_active
    );

    set_flash("Loyalty settings updated successfully");
    redirect("loyalty_settings.php");
}

/* ================= LOAD CURRENT RULE ================= */
$result = get_loyalty_rules($branch_id);
$rules  = $result && $result->num_rows > 0
    ? $result->fetch_assoc()
    : [
        'points_per_dollar' => 1.00,
        'min_redeem_points' => 50,
        'is_active'         => 1
    ];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Loyalty Settings - Qresto</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
/* ================= SAME DESIGN SYSTEM ================= */
:root{
    --primary:#4F46E5;
    --primary-dark:#4338CA;
    --secondary:#10B981;
    --dark:#1F2937;
    --light:#F9FAFB;
    --gray:#6B7280;
    --border:#E5E7EB;
}
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',system-ui;}
body{
    background:linear-gradient(135deg,#667eea,#764ba2);
    min-height:100vh;
    padding:20px;
}
.container{max-width:1000px;margin:auto;}
.header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:30px 0;
}
.logo{
    color:#fff;
    font-size:32px;
    font-weight:800;
    text-decoration:none;
    display:flex;
    gap:10px;
    align-items:center;
}
.back-btn{
    background:rgba(255,255,255,.1);
    padding:12px 24px;
    border-radius:12px;
    color:#fff;
    text-decoration:none;
    font-weight:600;
}
.back-btn:hover{background:rgba(255,255,255,.2);}
.main-card{
    background:#fff;
    border-radius:24px;
    padding:40px;
    box-shadow:0 20px 60px rgba(0,0,0,.1);
}
.card-header{
    font-size:26px;
    font-weight:700;
    margin-bottom:25px;
    display:flex;
    gap:10px;
}
.flash{
    background:var(--secondary);
    color:#fff;
    padding:14px 20px;
    border-radius:12px;
    margin-bottom:25px;
    font-weight:600;
}
.form-group{margin-bottom:22px;}
.form-label{
    font-weight:600;
    margin-bottom:8px;
    display:block;
}
.form-input{
    width:100%;
    padding:14px;
    border-radius:12px;
    border:2px solid var(--border);
    font-size:16px;
}
.form-input:focus{
    outline:none;
    border-color:var(--primary);
}
.checkbox{
    display:flex;
    gap:10px;
    align-items:center;
    background:var(--light);
    padding:15px;
    border-radius:12px;
}
.submit-btn{
    margin-top:25px;
    width:100%;
    padding:16px;
    font-size:18px;
    border:none;
    border-radius:14px;
    background:linear-gradient(135deg,var(--primary),var(--primary-dark));
    color:#fff;
    font-weight:700;
    cursor:pointer;
}
.submit-btn:hover{
    transform:translateY(-2px);
    box-shadow:0 10px 20px rgba(79,70,229,.3);
}
.info-grid{
    margin-top:40px;
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
}
.info-card{
    background:var(--light);
    padding:20px;
    border-radius:16px;
    text-align:center;
}
</style>
</head>

<body>
<div class="container">

    <div class="header">
        <a href="dashboard.php" class="back-btn">← Back</a>
        <a class="logo">⭐ Qresto Loyalty</a>
    </div>

    <div class="main-card">
        <div class="card-header">
            ⚙️ Loyalty Program Settings
        </div>

        <?php if(isset($_SESSION['flash'])): ?>
            <div class="flash">
                <?= htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label class="form-label">Points per $1 spent</label>
                <input
                    type="number"
                    step="0.01"
                    name="points_per_dollar"
                    class="form-input"
                    value="<?= htmlspecialchars($rules['points_per_dollar']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label">Minimum points to redeem</label>
                <input
                    type="number"
                    name="min_redeem"
                    class="form-input"
                    value="<?= htmlspecialchars($rules['min_redeem_points']) ?>"
                    required
                >
            </div>

            <div class="checkbox">
                <input
                    type="checkbox"
                    name="is_active"
                    <?= $rules['is_active'] ? 'checked' : '' ?>
                >
                <strong>Enable loyalty program</strong>
            </div>

            <button class="submit-btn">💾 Save Loyalty Settings</button>
        </form>

        <div class="info-grid">
            <div class="info-card">🎯 Boost repeat customers</div>
            <div class="info-card">📈 Increase average order value</div>
            <div class="info-card">🤝 Stronger customer loyalty</div>
        </div>
    </div>
</div>
</body>
</html>

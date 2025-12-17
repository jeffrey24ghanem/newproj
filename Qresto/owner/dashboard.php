<?php 
include_once "../system/auth.php";
// require_owner();
include_once "../system/utils.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

</head>
<body  class="bg-light">
    <nav class="navbar navbar-dark bg-dark  px-3">
<span class="navbar-brand">Qresto Admin Panel</span>
<a href="../logout.php" class="btn btn-danger btn-sm">Logout</a>
    </nav>
    <div class="mb-4">
        <h2 class="fw-bold">Welcome,<?php $OWNER ?></h2>
        <p class="text-muted">Manage your restaurant, staff, menu, tables, reservations, and analytics.</p>
    </div>
    <div class="row g-4">
        <div class="col-md-4">
            <a href="manage_menu.php" class="text-decoration-none">
              <div class="card shadow-sm dashboard-card">
                <div class="card-body text-center">
                    <h5 class="card-title">Menu Management</h5>
                    <p class="text-muted">Edit menu items,prices, and availability.</p>
                </div>
              </div>  
            </a>
        </div>
        <div class="col-md-4">
            <a href="manage_categories.php" class="text-decoration-none">
                <div class="card shadow-sm dashboard-card">
                    <div class="card-body text-center">
                        <h5 class="card-title">Categories</h5>
                        <p class="text-muted">Add or edit the item categories</p>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="manage_tables.php" class="text-decoration-none">
                <div class="card shadow-sm dashboard-card">
                    <div class="card-body text-center">
                        <h5 class="card-title">Tables</h5>
                        <p class="text-muted">Manages tables & generate QR codes</p>
                    </div> 
            </div>
            </a>
            </div>

        <div class="col-md-4">
            <a href="manage_reservations.php" class="text-decoration-none">
                <div class="card shadow-sm dashboard-card">
                    <div class="card-body text-center">
                        <h5 class="card-title">Reservations</h5>
                        <p class="text-muted">View and manage reservations</p>
                        </div>
                        </div>
            </a>
            </div>
            <div class="col-md-4">
            <a href="staff_management.php" class="text-decoration-none">
                <div class="card shadow-sm dashboard-card">
                    <div class="card-body text-center">
                        <h5 class="card-title">Staff Management</h5>
                        <p class="text-muted">Add or remove staff members</p>
                    </div>
                </div>
            </a>
            </div>
        <div class="col-md-4">
            <a href="loyalty_settings.php" class="text-decoration-none">
                <div class="card shadow-sm dashboard-card">
                    <div class="card-body text-center">
                        <h5 class="card-title">Loyalty Settings</h5>
                        <p class="text-muted">Control loyalty points & promotions</p>
                    </div>
                </div>
            </a>
            </div>
            <div class="col-md-4">
            <a href="analytics.php" class="text-decoration-none">
                <div class="card shadow-sm dashboard-card">
                    <div class="card-body text-center">
                        <h5 class="card-title">Analytics</h5>
                        <p class="text-muted">View sales and customer insights</p>
                        </div>
                        </div>
                        </a>
                        </div>
    </div>
    <footer class="text-center text-muted py-3">
        <small>&copy;<?php echo date("Y");?>Qresto</small>
    </footer>
</body>
</html>
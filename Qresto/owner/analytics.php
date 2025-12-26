<?php 
include_once("../system/auth.php");
require_owner();
include_once("../system/owner.php");
$venue_id=1;
$revenue=get_total_revenue($venue_id);
$totalOrders=get_total_orders($venue_id);
$reservations=get_total_reservations($venue_id);
$loyalUsers=get_loyal_customer_count($venue_id);

$topItems=get_top_items($venue_id,5);
$itemNames=[];
$itemQtys=[];
while($row=$topItems->fetch_assoc()){
    $itemNames[]=$row['name'];
    $itemQtys[]=$row['qty'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark px-3">
    <a href="dashboard.php" class="navbar-brand">← Dashboard</a>
    <span class="navbar-text text-white">Analytics Dashboard</span>
</nav>
<div class="container my-4">
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Total revenue</h6>
                    <h3>$<?= number_format($revenue, 2) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm text-center"></div>
                <div class="card-body">
                    <h6>Total Orders</h6>
                    <h3><?= $totalOrders ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Reservations</h6>
                    <h3><?= $reservations ?></h3>
                </div>
            </div>
    </div>
        <div class="col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <h6>Loyal Customers</h6>
                    <h3><?= $loyalUsers ?></h3>
                </div>
            </div>
        </div>
</div>
<div class="row g-4">
    <div class="col-md-8">
       <div class="card shadow-sm">
            <div class="card-header">Top Selling Items</div>
            <div class="card-body">
                <canvas id="topItemsChart"></canvas>
            </div>
       </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header">Orders vs Reservations</div>
            <div class="card-body">
                <canvas id="ordersChart"></canvas>
                </div>
        </div>
    </div>
    </div>
</div>
<script>
    const topItemsChart=new Chart(document.getElementByid('topItemsChart'),
    {
        type: 'bar',
        data:{
            labels:<?= json_encode($itemNames) ?>,
            datasets:[{
                label: 'Quantity Sold',
                data:<?= json_encode($itemQtys) ?>,
                backgroundColor: '#0d6efd'
            }]
        },
        options:{
            responsive:true,
            Plugin:{
                Legend:{
                    display:false
                }
            }
        }
    });
const ordersChart=new Chart(
    document.getElementById('ordersChart'),
    {
        type:'doughnut',
        data: {
            labels:['orders','reservations'],
            datasets:[{
                data: [<?= $totalOrders ?>,<?= $reservations ?>],
                backgroundColor:['#198754','#ffc107']
            }]
        },
        options:{
            responsive:true,
        }
    }
);
</script>
</body>
</html>
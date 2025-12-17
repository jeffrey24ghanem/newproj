<?php
include_once("../system/auth.php");
require_owner();
include_once("../system/owner.php");
include_once("../system/utils.php");
include_once("../system/qrcode_lib.php");

$table_id=intval($_GET['table_id']??0);
$table=get_table($table_id);
if(!$table){
    set_flash("Table not found");
    redirect("manage_tables.php");
}
$qr_value="http://localhost/Qresto/qr_entry.php?table=".$table['table_id'];
$qr_file="../assets/qr/table_".$table['table_id'].".png";

QRcode::png($qr_value,$qr_file,QR_ECLEVEL_L,5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Table QR</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light text-center">
    <h3>QR Code for Table <?= htmlspecialchars($table['table_code']) ?></h3>
    <img src="<?= $qr_file; ?>" alt="QR Code">
    <p class="mt-3">
        <a href="manage_tables.php" class="btn btn-secondary">← Back</a>
    </p>
</body>
</html>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($page_title)) {
    $page_title = "Qresto Owner Panel";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($page_title) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Prime CSS -->
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="container">

    <h1 class="page-title"><?= htmlspecialchars($page_title) ?></h1>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="flash flash-success">
            <?= $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="flash flash-error">
            <?= $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
</div> <!-- container -->

</body>
</html>

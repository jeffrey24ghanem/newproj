<?php
session_start();

// If user clicked confirm logout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Clear session data
    $_SESSION = [];

    // Destroy session
    session_destroy();

    // Regenerate session ID (security)
    session_regenerate_id(true);

    // Redirect to login page
    header("Location: /access/landing-page/landing/landing.html");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Logout</title>
    <style>
        body {
            margin: 0;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Arial, sans-serif;
            background: #f8f9fa;
        }

        .logout-box {
            background: #ffffff;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            width: 320px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .logout-box h2 {
            margin-bottom: 10px;
            color: #333;
        }

        .logout-box p {
            margin-bottom: 25px;
            color: #666;
            font-size: 14px;
        }

        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            margin: 5px;
        }

        .btn-logout {
            background: #ff6b6b;
            color: #fff;
        }

        .btn-logout:hover {
            background: #fa5252;
        }

        .btn-cancel {
            background: #dee2e6;
            color: #333;
        }

        .btn-cancel:hover {
            background: #ced4da;
        }
    </style>
</head>
<body>

<div class="logout-box">
    <h2>Log out</h2>
    <p>Are you sure you want to log out?</p>

    <form method="POST">
        <button type="submit" class="btn btn-logout">Yes, Logout</button>
        <button type="button" class="btn btn-cancel" onclick="history.back()">Cancel</button>
    </form>
</div>

</body>
</html>

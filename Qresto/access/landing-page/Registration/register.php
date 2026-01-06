<?php
session_start();
require_once '../../../system/db.php';

// Only allow this page when explicitly in customer mode
$mode = $_GET['type'] ?? '';
if ($mode !== 'customer') {
    header('Location: register.html');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $dob = $_POST['dob'] ?? '';

    if ($name === '' || $email === '' || $password === '' || $phone === '' || $dob === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } else {
        // Check for duplicate email
        $stmt = $con->prepare('SELECT user_id FROM user WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = 'An account with that email already exists.';
        }
        $stmt->close();
    }

    if ($error === '') {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $con->prepare('INSERT INTO user (name, email, password_hash, phone, dateofbirth, role_type_id) VALUES (?, ?, ?, ?, ?, 1)');
        $stmt->bind_param('sssss', $name, $email, $password_hash, $phone, $dob);

        if ($stmt->execute()) {
            $stmt->close();
            // Redirect customers to login after successful registration
            header('Location: ../login/login.html');
            exit();
        } else {
            $error = 'Failed to create account. Please try again.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Qresto</title>
    <link rel="stylesheet" href="register.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Qresto</h1>
            <p>Register as Customer</p>
        </div>

        <div class="form-container">
            <?php if ($error): ?>
                <div class="error-banner" style="background: rgba(255,0,0,0.15); color: #ff6b6b; padding: 10px; border-radius: 6px; margin-bottom: 12px;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form action="register.php?type=customer" method="POST" id="registrationForm">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" placeholder="Enter your full name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="your.email@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Create a secure password" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" placeholder="+961 0 000 000" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="dob">Date of Birth</label>
                    <input type="date" id="dob" name="dob" value="<?php echo htmlspecialchars($_POST['dob'] ?? ''); ?>" required>
                </div>

                <button type="submit" class="btn-submit">CREATE ACCOUNT</button>

                <button type="button" class="btn-guest" onclick="window.location.href='/customer/home.php?guest=true'">
                    CONTINUE AS A GUEST
                </button>

                <div class="divider">
                    <span>or</span>
                </div>

                <div class="social-login">
                    Already have an account? <a href="../login/login.html">Sign In</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

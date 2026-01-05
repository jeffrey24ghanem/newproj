<?php
// forgot_password.php
session_start();
header('Content-Type: application/json');

// -------------------------------------------------
// Include database connection
// -------------------------------------------------
require_once '../../../system/db.php';

// -------------------------------------------------
// Include email sending function
// -------------------------------------------------
require_once 'send_email.php';

// -------------------------------------------------
// Get action
// -------------------------------------------------
$action = $_POST['action'] ?? '';

// =================================================
// STEP 1: Validate email / username
// =================================================
if ($action === 'validate_fetcher') {

    $fetcher = trim($_POST['fetcher'] ?? '');

    if ($fetcher === '') {
        echo json_encode(['success' => false, 'message' => 'Please enter email or username']);
        exit();
    }

    $stmt = $con->prepare("SELECT user_id, email, name FROM user WHERE email = ? OR name = ?");
    $stmt->bind_param("ss", $fetcher, $fetcher);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Account not found',
            'not_found' => true
        ]);
        $stmt->close();
        exit();
    }

    $user = $result->fetch_assoc();
    $stmt->close();

    // Generate 6-digit code
    $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    // Store in session
    $_SESSION['reset_user_id'] = $user['user_id'];
    $_SESSION['reset_email'] = $user['email'];
    $_SESSION['reset_code'] = $code;
    $_SESSION['code_attempts'] = 0;
    $_SESSION['code_verified'] = false;

    // Send email
    $email_sent = sendVerificationEmail($user['email'], $code);

    if ($email_sent) {
        echo json_encode([
            'success' => true,
            'message' => 'Verification code sent to your email',
            'email' => maskEmail($user['email'])
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to send email. Please try again later.'
        ]);
    }
    exit();
}

// =================================================
// STEP 2: Validate verification code
// =================================================
if ($action === 'validate_code') {

    $code = trim($_POST['code'] ?? '');

    if (!isset($_SESSION['reset_code'])) {
        echo json_encode(['success' => false, 'message' => 'Session expired. Please start over.']);
        exit();
    }

    if (empty($code)) {
        echo json_encode(['success' => false, 'message' => 'Please enter the verification code']);
        exit();
    }

    // Increment attempts
    $_SESSION['code_attempts']++;

    // Check if code matches
    if ($code === $_SESSION['reset_code']) {
        $_SESSION['code_verified'] = true;
        echo json_encode(['success' => true, 'message' => 'Code verified successfully']);
        exit();
    }

    // Code is incorrect
    $remaining = 3 - $_SESSION['code_attempts'];

    if ($remaining <= 0) {
        // Max attempts reached - destroy session
        unset($_SESSION['reset_code']);
        unset($_SESSION['reset_user_id']);
        unset($_SESSION['reset_email']);
        unset($_SESSION['code_attempts']);
        unset($_SESSION['code_verified']);
        
        echo json_encode([
            'success' => false,
            'message' => 'Too many incorrect attempts. Please start over.',
            'blocked' => true
        ]);
        exit();
    }

    echo json_encode([
        'success' => false,
        'message' => "Incorrect code. $remaining attempts remaining.",
        'attempts_remaining' => $remaining
    ]);
    exit();
}

// =================================================
// STEP 3: Reset password
// =================================================
if ($action === 'reset_password') {

    if (!isset($_SESSION['code_verified']) || $_SESSION['code_verified'] !== true) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized. Please verify your code first.']);
        exit();
    }

    $passA = $_POST['passA'] ?? '';
    $passB = $_POST['passB'] ?? '';

    if (empty($passA) || empty($passB)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in both password fields']);
        exit();
    }

    if ($passA !== $passB) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
        exit();
    }

    if (strlen($passA) < 8) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
        exit();
    }

    // Hash password
    $hash = password_hash($passA, PASSWORD_BCRYPT);

    // Update in database
    $stmt = $con->prepare("UPDATE user SET password_hash = ? WHERE user_id = ?");
    $stmt->bind_param("si", $hash, $_SESSION['reset_user_id']);

    if ($stmt->execute()) {
        // Clear all reset session data
        unset($_SESSION['reset_code']);
        unset($_SESSION['reset_user_id']);
        unset($_SESSION['reset_email']);
        unset($_SESSION['code_attempts']);
        unset($_SESSION['code_verified']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Password reset successful! Redirecting to login...',
            'redirect' => '/landing-page/login/login.html'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update password. Please try again.']);
    }
    
    $stmt->close();
    exit();
}

// =================================================
// STEP 4: Resend code
// =================================================
if ($action === 'resend_code') {

    if (!isset($_SESSION['reset_user_id']) || !isset($_SESSION['reset_email'])) {
        echo json_encode(['success' => false, 'message' => 'Session expired. Please start over.']);
        exit();
    }

    // Generate new code
    $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    // Update session
    $_SESSION['reset_code'] = $code;
    $_SESSION['code_attempts'] = 0;

    // Send new email
    $email_sent = sendVerificationEmail($_SESSION['reset_email'], $code);

    if ($email_sent) {
        echo json_encode([
            'success' => true,
            'message' => 'New verification code sent to your email'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to send email. Please try again.'
        ]);
    }
    exit();
}

// -------------------------------------------------
// Invalid action
// -------------------------------------------------
echo json_encode(['success' => false, 'message' => 'Invalid action']);
$con->close();

// -------------------------------------------------
// Helper function to mask email
// -------------------------------------------------
function maskEmail($email) {
    $parts = explode('@', $email);
    if (count($parts) !== 2) return $email;
    
    $name = $parts[0];
    $domain = $parts[1];
    
    if (strlen($name) <= 2) {
        return $name . '@' . $domain;
    }
    
    $masked_name = substr($name, 0, 2) . str_repeat('*', strlen($name) - 2);
    return $masked_name . '@' . $domain;
}
?>
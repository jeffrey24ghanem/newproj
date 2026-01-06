<?php
// forgot_password.php
session_start();
header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

/**
 * Send JSON and exit
 */
function json_exit(array $payload, int $httpCode = 200): void {
    if (!headers_sent()) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($payload);
    exit();
}

/**
 * Only crash the request on serious errors, NOT warnings/notices.
 * Your old handler was causing 500 for small warnings.
 */
set_error_handler(function ($severity, $message, $file, $line) {
    error_log("Forgot password PHP: [$severity] $message in $file:$line");

    // Hard-fail only on severe types
    $fatalish = [E_USER_ERROR, E_RECOVERABLE_ERROR, E_CORE_ERROR, E_COMPILE_ERROR];
    if (in_array($severity, $fatalish, true)) {
        json_exit(['success' => false, 'message' => 'Server error. Please try again.'], 500);
    }

    // Swallow warnings/notices so they don't break the JSON API
    return true;
});

/**
 * Shutdown handler: only respond on true fatal errors
 */
register_shutdown_function(function () {
    $error = error_get_last();
    if (!$error) return;

    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
    if (!in_array($error['type'], $fatalTypes, true)) return;

    error_log("Forgot password FATAL: {$error['message']} in {$error['file']}:{$error['line']}");

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again.']);
});

// -------------------------------------------------
// Include database connection
// -------------------------------------------------
require_once '../../../system/db.php';

// If db.php uses $conn instead of $con, this prevents crashes
if (!isset($con) && isset($conn)) {
    $con = $conn;
}
if (!isset($con) || !($con instanceof mysqli)) {
    json_exit(['success' => false, 'message' => 'Database connection not available.'], 500);
}

// -------------------------------------------------
// Include email sending function
// -------------------------------------------------
require_once 'send_email.php';

function maskEmail(string $email): string {
    $parts = explode('@', $email);
    if (count($parts) !== 2) return $email;

    [$name, $domain] = $parts;

    if (strlen($name) <= 2) return $name . '@' . $domain;

    return substr($name, 0, 2) . str_repeat('*', strlen($name) - 2) . '@' . $domain;
}

try {
    $action = $_POST['action'] ?? '';
    if ($action === '') {
        json_exit(['success' => false, 'message' => 'Invalid action'], 400);
    }

    // =================================================
    // STEP 1: Validate email / username
    // =================================================
    if ($action === 'validate_fetcher') {
        $fetcher = trim($_POST['fetcher'] ?? '');
        if ($fetcher === '') {
            json_exit(['success' => false, 'message' => 'Please enter email or username'], 400);
        }

        // Backticks: safer for table name `user`
        $stmt = $con->prepare("SELECT user_id, email, name FROM `user` WHERE email = ? OR name = ?");
        if (!$stmt) {
            error_log("Prepare failed: " . $con->error);
            json_exit(['success' => false, 'message' => 'Server error. Please try again.'], 500);
        }

        $stmt->bind_param("ss", $fetcher, $fetcher);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $stmt->close();
            json_exit([
                'success' => false,
                'message' => 'Account not found',
                'not_found' => true
            ]);
        }

        $user = $result->fetch_assoc();
        $stmt->close();

        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $_SESSION['reset_user_id'] = (int)$user['user_id'];
        $_SESSION['reset_email'] = $user['email'];
        $_SESSION['reset_code'] = $code;
        $_SESSION['code_attempts'] = 0;
        $_SESSION['code_verified'] = false;

        $email_sent = false;
        if (function_exists('sendVerificationEmail')) {
            $email_sent = sendVerificationEmail($user['email'], $code);
        } else {
            error_log("sendVerificationEmail() not found (send_email.php issue).");
        }

        if (!$email_sent) {
            error_log('Forgot password: email send failed for ' . $user['email']);
        }

        // IMPORTANT: remove code in production
        json_exit([
            'success' => true,
            'message' => $email_sent ? 'Verification code sent to your email' : 'Verification code generated (email delivery failed)',
            'email'   => maskEmail($user['email'])
            // 'code' => $code // enable only while testing locally
        ]);
    }

    // =================================================
    // STEP 2: Validate verification code
    // =================================================
    if ($action === 'validate_code') {
        $code = trim($_POST['code'] ?? '');

        if (!isset($_SESSION['reset_code'])) {
            json_exit(['success' => false, 'message' => 'Session expired. Please start over.'], 400);
        }

        if ($code === '') {
            json_exit(['success' => false, 'message' => 'Please enter the verification code'], 400);
        }

        $_SESSION['code_attempts'] = ($_SESSION['code_attempts'] ?? 0) + 1;

        if (hash_equals($_SESSION['reset_code'], $code)) {
            $_SESSION['code_verified'] = true;
            json_exit(['success' => true, 'message' => 'Code verified successfully']);
        }

        $remaining = 3 - (int)$_SESSION['code_attempts'];

        if ($remaining <= 0) {
            unset($_SESSION['reset_code'], $_SESSION['reset_user_id'], $_SESSION['reset_email'], $_SESSION['code_attempts'], $_SESSION['code_verified']);
            json_exit([
                'success' => false,
                'message' => 'Too many incorrect attempts. Please start over.',
                'blocked' => true
            ], 400);
        }

        json_exit([
            'success' => false,
            'message' => "Incorrect code. $remaining attempts remaining.",
            'attempts_remaining' => $remaining
        ], 400);
    }

    // =================================================
    // STEP 3: Reset password
    // =================================================
    if ($action === 'reset_password') {
        if (empty($_SESSION['code_verified']) || $_SESSION['code_verified'] !== true) {
            json_exit(['success' => false, 'message' => 'Unauthorized. Please verify your code first.'], 403);
        }

        $passA = (string)($_POST['passA'] ?? '');
        $passB = (string)($_POST['passB'] ?? '');

        if ($passA === '' || $passB === '') {
            json_exit(['success' => false, 'message' => 'Please fill in both password fields'], 400);
        }

        if ($passA !== $passB) {
            json_exit(['success' => false, 'message' => 'Passwords do not match'], 400);
        }

        if (strlen($passA) < 8) {
            json_exit(['success' => false, 'message' => 'Password must be at least 8 characters'], 400);
        }

        $hash = password_hash($passA, PASSWORD_BCRYPT);

        $stmt = $con->prepare("UPDATE `user` SET password_hash = ? WHERE user_id = ?");
        if (!$stmt) {
            error_log("Prepare failed: " . $con->error);
            json_exit(['success' => false, 'message' => 'Server error. Please try again.'], 500);
        }

        $uid = (int)$_SESSION['reset_user_id'];
        $stmt->bind_param("si", $hash, $uid);

        if ($stmt->execute()) {
            unset($_SESSION['reset_code'], $_SESSION['reset_user_id'], $_SESSION['reset_email'], $_SESSION['code_attempts'], $_SESSION['code_verified']);
            $stmt->close();

            json_exit([
                'success' => true,
                'message' => 'Password reset successful! Redirecting to login...',
                'redirect' => '/access/landing-page/login/login.html'
            ]);
        }

        $stmt->close();
        json_exit(['success' => false, 'message' => 'Failed to update password. Please try again.'], 500);
    }

    // =================================================
    // STEP 4: Resend code
    // =================================================
    if ($action === 'resend_code') {
        if (empty($_SESSION['reset_user_id']) || empty($_SESSION['reset_email'])) {
            json_exit(['success' => false, 'message' => 'Session expired. Please start over.'], 400);
        }

        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $_SESSION['reset_code'] = $code;
        $_SESSION['code_attempts'] = 0;

        $email_sent = sendVerificationEmail($_SESSION['reset_email'], $code);

        if ($email_sent) {
            json_exit(['success' => true, 'message' => 'New verification code sent to your email']);
        }

        json_exit(['success' => false, 'message' => 'Failed to send email. Please try again.'], 500);
    }

    json_exit(['success' => false, 'message' => 'Invalid action'], 400);

} catch (Throwable $th) {
    error_log('Forgot password exception: ' . $th->getMessage());
    json_exit(['success' => false, 'message' => 'Server error. Please try again.'], 500);
}

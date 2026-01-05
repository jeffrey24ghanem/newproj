<?php
// ----------------------------
// Include database conection
// ----------------------------
require_once '../../../system/db.php';

// User info
$emailOrUsername = 'bob kanso'; // replace with user email or username
$newPassword = '00112233';       // replace with the password you just reset

// Get the hash from DB
$stmt = $con->prepare("SELECT password_hash FROM user WHERE email = ? OR name = ?");
$stmt->bind_param("ss", $emailOrUsername, $emailOrUsername);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $hash = $row['password_hash'];

    // Verify
    if (password_verify($newPassword, $hash)) {
        echo "Password was successfully updated!";
    } else {
        echo "Password does NOT match. Update may have failed.";
    }
} else {
    echo "User not found.";
}

$stmt->close();
$con->close();
?>

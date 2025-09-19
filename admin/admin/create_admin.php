<?php
require_once 'config/database.php';

// Generate proper bcrypt hash for password 'admin'
$password = 'admin';
$hash = password_hash($password, PASSWORD_BCRYPT);

// Update or create admin user
$email = 'admin@gmail.com';
$username = 'admin';
$full_name = 'System Admin';

// First try to update existing user
$sql = "UPDATE users SET password = ?, username = ?, full_name = ?, is_admin = TRUE WHERE email = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ssss", $hash, $username, $full_name, $email);
mysqli_stmt_execute($stmt);

// If no user was updated, create new one
if (mysqli_affected_rows($conn) == 0) {
    $sql = "INSERT INTO users (username, email, password, full_name, is_admin) VALUES (?, ?, ?, ?, TRUE)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssss", $username, $email, $hash, $full_name);
    mysqli_stmt_execute($stmt);
}

echo "Admin user updated successfully!<br>";
echo "You can now login with:<br>";
echo "Email: admin@gmail.com<br>";
echo "Password: admin";

mysqli_close($conn);
?> 
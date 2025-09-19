<?php
require_once 'config/database.php';

// First, let's check if we can connect to the database
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Delete any existing admin users
$delete_sql = "DELETE FROM users WHERE is_admin = TRUE";
mysqli_query($conn, $delete_sql);

// Create new admin user with new credentials
$password = 'admin';
$hash = password_hash($password, PASSWORD_BCRYPT);
$username = 'admin';
$email = 'admin@gmail.com';
$full_name = 'System Admin';

$sql = "INSERT INTO users (username, email, password, full_name, is_admin) VALUES (?, ?, ?, ?, TRUE)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ssss", $username, $email, $hash, $full_name);

if (mysqli_stmt_execute($stmt)) {
    echo "Admin user updated successfully!<br>";
    echo "New credentials:<br>";
    echo "Email: admin@gmail.com<br>";
    echo "Password: admin<br>";
    
    // Verify the update
    $verify_sql = "SELECT * FROM users WHERE email = ? AND is_admin = TRUE";
    $verify_stmt = mysqli_prepare($conn, $verify_sql);
    mysqli_stmt_bind_param($verify_stmt, "s", $email);
    mysqli_stmt_execute($verify_stmt);
    $result = mysqli_stmt_get_result($verify_stmt);
    
    if ($user = mysqli_fetch_assoc($result)) {
        echo "<br>Verification successful!<br>";
        echo "User ID: " . $user['id'] . "<br>";
        echo "Username: " . $user['username'] . "<br>";
        echo "Is Admin: Yes<br>";
    }
} else {
    echo "Failed to update admin user: " . mysqli_error($conn);
}

mysqli_close($conn);
?> 
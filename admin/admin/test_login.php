<?php
require_once 'config/database.php';

// First, let's check if we can connect to the database
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Delete existing admin user to start fresh
$delete_sql = "DELETE FROM users WHERE email = 'admin@gmail.com'";
mysqli_query($conn, $delete_sql);

// Create new admin user with a simple password hash
$password = 'admin';
$hash = password_hash($password, PASSWORD_BCRYPT);
$username = 'admin';
$email = 'admin@gmail.com';
$full_name = 'System Admin';

$sql = "INSERT INTO users (username, email, password, full_name, is_admin) VALUES (?, ?, ?, ?, TRUE)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ssss", $username, $email, $hash, $full_name);

if (mysqli_stmt_execute($stmt)) {
    echo "Admin user created successfully!<br>";
    echo "Email: admin@gmail.com<br>";
    echo "Password: admin<br>";
    echo "Hash: " . $hash . "<br><br>";
    
    // Now test the login
    $test_sql = "SELECT * FROM users WHERE email = ?";
    $test_stmt = mysqli_prepare($conn, $test_sql);
    mysqli_stmt_bind_param($test_stmt, "s", $email);
    mysqli_stmt_execute($test_stmt);
    $result = mysqli_stmt_get_result($test_stmt);
    $user = mysqli_fetch_assoc($result);
    
    if ($user && password_verify($password, $user['password'])) {
        echo "Login test successful!<br>";
        echo "User ID: " . $user['id'] . "<br>";
        echo "Is Admin: " . ($user['is_admin'] ? 'Yes' : 'No') . "<br>";
    } else {
        echo "Login test failed!<br>";
        if (!$user) {
            echo "User not found in database<br>";
        } else {
            echo "Password verification failed<br>";
        }
    }
} else {
    echo "Failed to create admin user: " . mysqli_error($conn);
}

mysqli_close($conn);
?> 
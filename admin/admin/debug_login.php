<?php
require_once 'config/database.php';

// Check if admin user exists
$email = 'admin@gmail.com';
$sql = "SELECT * FROM users WHERE email = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

echo "<h2>Debug Information</h2>";

if ($user) {
    echo "Admin user found:<br>";
    echo "ID: " . $user['id'] . "<br>";
    echo "Username: " . $user['username'] . "<br>";
    echo "Email: " . $user['email'] . "<br>";
    echo "Is Admin: " . ($user['is_admin'] ? 'Yes' : 'No') . "<br>";
    echo "Password Hash: " . $user['password'] . "<br>";
    
    // Test password verification
    $test_password = 'admin';
    if (password_verify($test_password, $user['password'])) {
        echo "<br>Password verification successful!<br>";
    } else {
        echo "<br>Password verification failed!<br>";
        
        // Create new hash and update
        $new_hash = password_hash($test_password, PASSWORD_BCRYPT);
        $update_sql = "UPDATE users SET password = ? WHERE email = ?";
        $update_stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "ss", $new_hash, $email);
        
        if (mysqli_stmt_execute($update_stmt)) {
            echo "Updated password hash successfully!<br>";
            echo "New hash: " . $new_hash . "<br>";
        } else {
            echo "Failed to update password hash: " . mysqli_error($conn) . "<br>";
        }
    }
} else {
    echo "Admin user not found! Creating new admin user...<br>";
    
    // Create new admin user
    $password = 'admin';
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $username = 'admin';
    $full_name = 'System Admin';
    
    $insert_sql = "INSERT INTO users (username, email, password, full_name, is_admin) VALUES (?, ?, ?, ?, TRUE)";
    $insert_stmt = mysqli_prepare($conn, $insert_sql);
    mysqli_stmt_bind_param($insert_stmt, "ssss", $username, $email, $hash, $full_name);
    
    if (mysqli_stmt_execute($insert_stmt)) {
        echo "Created new admin user successfully!<br>";
        echo "Email: admin@gmail.com<br>";
        echo "Password: admin<br>";
        echo "Hash: " . $hash . "<br>";
    } else {
        echo "Failed to create admin user: " . mysqli_error($conn) . "<br>";
    }
}

mysqli_close($conn);
?> 
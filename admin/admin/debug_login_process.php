<?php
require_once 'config/database.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Login Process Debug</h2>";

// 1. Check database connection
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
echo "Database connection successful<br><br>";

// 2. Check if users table exists
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
if (mysqli_num_rows($table_check) == 0) {
    die("Users table does not exist!<br>");
}
echo "Users table exists<br><br>";

// 3. Check table structure
$structure = mysqli_query($conn, "DESCRIBE users");
echo "Table structure:<br>";
while ($row = mysqli_fetch_assoc($structure)) {
    echo $row['Field'] . " - " . $row['Type'] . "<br>";
}
echo "<br>";

// 4. Delete and recreate admin user
echo "Recreating admin user...<br>";
mysqli_query($conn, "DELETE FROM users WHERE email = 'admin@gmail.com'");

$password = 'admin';
$hash = password_hash($password, PASSWORD_BCRYPT);
$username = 'admin';
$email = 'admin@gmail.com';
$full_name = 'System Admin';

$sql = "INSERT INTO users (username, email, password, full_name, is_admin) VALUES (?, ?, ?, ?, TRUE)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ssss", $username, $email, $hash, $full_name);

if (mysqli_stmt_execute($stmt)) {
    echo "Admin user created successfully<br>";
    echo "Email: admin@gmail.com<br>";
    echo "Password: admin<br>";
    echo "Hash: " . $hash . "<br><br>";
    
    // 5. Test login process
    echo "Testing login process...<br>";
    
    // Simulate login attempt
    $test_sql = "SELECT * FROM users WHERE email = ?";
    $test_stmt = mysqli_prepare($conn, $test_sql);
    mysqli_stmt_bind_param($test_stmt, "s", $email);
    mysqli_stmt_execute($test_stmt);
    $result = mysqli_stmt_get_result($test_stmt);
    $user = mysqli_fetch_assoc($result);
    
    if ($user) {
        echo "User found in database<br>";
        echo "Stored hash: " . $user['password'] . "<br>";
        
        if (password_verify($password, $user['password'])) {
            echo "Password verification successful!<br>";
            echo "User ID: " . $user['id'] . "<br>";
            echo "Is Admin: " . ($user['is_admin'] ? 'Yes' : 'No') . "<br>";
        } else {
            echo "Password verification failed!<br>";
            echo "Trying to verify with raw password...<br>";
            if ($password === $user['password']) {
                echo "Raw password matches! The hash might be incorrect.<br>";
            } else {
                echo "Raw password doesn't match either.<br>";
            }
        }
    } else {
        echo "User not found in database!<br>";
    }
} else {
    echo "Failed to create admin user: " . mysqli_error($conn) . "<br>";
}

// 6. Show all users in database
echo "<br>All users in database:<br>";
$all_users = mysqli_query($conn, "SELECT id, username, email, is_admin FROM users");
while ($row = mysqli_fetch_assoc($all_users)) {
    echo "ID: " . $row['id'] . " | Username: " . $row['username'] . " | Email: " . $row['email'] . " | Admin: " . ($row['is_admin'] ? 'Yes' : 'No') . "<br>";
}

mysqli_close($conn);
?> 
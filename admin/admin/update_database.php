<?php
require_once 'config/database.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Update</h2>";

// Read and execute the SQL file
$sql = file_get_contents('database/update_users_table.sql');

// Execute each statement separately
$statements = explode(';', $sql);
foreach ($statements as $statement) {
    $statement = trim($statement);
    if (!empty($statement)) {
        if (!mysqli_query($conn, $statement)) {
            echo "Error executing statement: " . mysqli_error($conn) . "<br>";
            echo "Statement: " . $statement . "<br>";
        }
    }
}

// Now verify the changes
$result = mysqli_query($conn, "SELECT * FROM users WHERE is_admin = TRUE");
if ($user = mysqli_fetch_assoc($result)) {
    echo "<br>Admin user verified:<br>";
    echo "Username: " . $user['username'] . "<br>";
    echo "Email: " . $user['email'] . "<br>";
    echo "Is Admin: Yes<br>";
} else {
    echo "<br>No admin user found! Creating one...<br>";
    
    // Create admin user
    $sql = "INSERT INTO users (username, email, password, full_name, is_admin) 
            VALUES ('admin', 'admin@gmail.com', 'admin', 'System Admin', TRUE)";
    
    if (mysqli_query($conn, $sql)) {
        echo "Admin user created successfully!<br>";
    } else {
        echo "Error creating admin user: " . mysqli_error($conn) . "<br>";
    }
}

mysqli_close($conn);
?> 
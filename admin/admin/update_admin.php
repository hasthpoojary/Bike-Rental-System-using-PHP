<?php
require_once 'config/database.php';

// Read the SQL file
$sql = file_get_contents('database/update_admin.sql');

// Execute the SQL
if (mysqli_multi_query($conn, $sql)) {
    echo "Admin user updated successfully!<br>";
    echo "You can now login with:<br>";
    echo "Email: admin@gmail.com<br>";
    echo "Password: admin";
} else {
    echo "Error updating admin user: " . mysqli_error($conn);
}

mysqli_close($conn);
?> 
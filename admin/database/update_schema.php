<?php
require_once __DIR__ . '/../config/database.php';

// Read and execute the SQL file
$sql = file_get_contents(__DIR__ . '/add_payment_columns.sql');

// Split the SQL file into individual statements
$statements = array_filter(array_map('trim', explode(';', $sql)));

// Execute each statement
foreach ($statements as $statement) {
    if (!empty($statement)) {
        if (!mysqli_query($conn, $statement)) {
            die("Error executing statement: " . mysqli_error($conn) . "\nStatement: " . $statement);
        }
    }
}

echo "Database schema updated successfully!\n"; 
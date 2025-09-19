<?php
require_once __DIR__ . '/../config/database.php';

// Read and execute the sample data SQL file
$sql_file = __DIR__ . '/../database/sample_data.sql';
$sql = file_get_contents($sql_file);

if ($sql === false) {
    die("Failed to read sample data SQL file\n");
}

// Split SQL into individual statements
$statements = array_filter(array_map('trim', explode(';', $sql)));

// Execute each statement
foreach ($statements as $statement) {
    if (empty($statement)) continue;
    
    if (mysqli_query($conn, $statement)) {
        echo "Executed: " . substr($statement, 0, 50) . "...\n";
    } else {
        echo "Error executing statement: " . mysqli_error($conn) . "\n";
    }
}

echo "Sample data import complete!\n"; 
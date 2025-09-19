<?php
// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';

// Create connection without database
$conn = new mysqli($host, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "Connected to MySQL server successfully\n";

// Import the complete setup SQL file
$sql_file = 'database/complete_setup.sql';

if (!file_exists($sql_file)) {
    die("Error: SQL file not found at $sql_file\n");
}

echo "Reading SQL file...\n";
$sql = file_get_contents($sql_file);

// Split SQL file into individual queries
$queries = explode(';', $sql);

echo "Executing SQL queries...\n";
foreach ($queries as $query) {
    $query = trim($query);
    if (!empty($query)) {
        if ($conn->query($query) === TRUE) {
            echo "Query executed successfully\n";
        } else {
            echo "Error executing query: " . $conn->error . "\n";
            echo "Query: " . $query . "\n";
        }
    }
}

$conn->close();
echo "\nDatabase setup completed successfully!\n";
echo "You can now access the application at: http://localhost/cursor/admin/\n";
?> 
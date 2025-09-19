<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bike_rental');

// Error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // Create connection with proper error handling
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
    
    if (!$conn) {
        throw new Exception("Connection failed: " . mysqli_connect_error() . " (Error code: " . mysqli_connect_errno() . ")");
    }

    // Create database if not exists
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
    if (!mysqli_query($conn, $sql)) {
        throw new Exception("Error creating database: " . mysqli_error($conn) . " (Error code: " . mysqli_errno($conn) . ")");
    }

    // Select database
    if (!mysqli_select_db($conn, DB_NAME)) {
        throw new Exception("Error selecting database: " . mysqli_error($conn) . " (Error code: " . mysqli_errno($conn) . ")");
    }

    // Set charset to utf8mb4
    if (!mysqli_set_charset($conn, "utf8mb4")) {
        throw new Exception("Error setting charset: " . mysqli_error($conn) . " (Error code: " . mysqli_errno($conn) . ")");
    }

} catch (Exception $e) {
    // During development, show detailed error
    die("Database Error: " . $e->getMessage());
    
    // In production, use this instead:
    // error_log($e->getMessage());
    // die("Database connection error. Please try again later.");
}

// Function to safely close the database connection
function closeConnection() {
    global $conn;
    if ($conn) {
        mysqli_close($conn);
    }
}

// Register shutdown function to ensure connection is closed
register_shutdown_function('closeConnection');
?> 
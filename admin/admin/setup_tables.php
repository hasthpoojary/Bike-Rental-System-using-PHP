<?php
require_once '../config/database.php';

// Create bike_categories table if not exists
$sql = "CREATE TABLE IF NOT EXISTS bike_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
mysqli_query($conn, $sql);

// Create bikes table if not exists
$sql = "CREATE TABLE IF NOT EXISTS bikes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category_id INT,
    description TEXT,
    image VARCHAR(255),
    status ENUM('available', 'unavailable') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES bike_categories(id) ON DELETE SET NULL
)";
mysqli_query($conn, $sql);

// Add some default categories if none exist
$sql = "SELECT COUNT(*) as count FROM bike_categories";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);

if ($row['count'] == 0) {
    $categories = [
        ['Mountain Bikes', 'Off-road bikes for rough terrain'],
        ['Road Bikes', 'Bikes designed for speed on paved roads'],
        ['Hybrid Bikes', 'Versatile bikes for various terrains']
    ];
    
    $stmt = mysqli_prepare($conn, "INSERT INTO bike_categories (name, description) VALUES (?, ?)");
    foreach ($categories as $category) {
        mysqli_stmt_bind_param($stmt, "ss", $category[0], $category[1]);
        mysqli_stmt_execute($stmt);
    }
}

echo "Database tables have been set up successfully!";
?> 
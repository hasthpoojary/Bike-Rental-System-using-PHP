<?php
require_once '../config/database.php';

// Array of bikes to add
$bikes = [
    [
        'name' => 'PULSAR',
        'image' => 'PULSAR.jpg',
        'category_id' => 1, // Assuming 1 is the ID for Motorcycles
        'description' => 'Bajaj Pulsar - A powerful and stylish motorcycle'
    ],
    [
        'name' => 'RX100',
        'image' => 'YAMAHA100.jpg',
        'category_id' => 1,
        'description' => 'Yamaha RX100 - Classic two-stroke motorcycle'
    ],
    [
        'name' => 'ACTIVA',
        'image' => 'ACTIVA.jpg',
        'category_id' => 2, // Assuming 2 is the ID for Scooters
        'description' => 'Honda Activa - Popular automatic scooter'
    ],
    [
        'name' => 'JUPITER',
        'image' => 'JUPITER.jpg',
        'category_id' => 2,
        'description' => 'TVS Jupiter - Comfortable and practical scooter'
    ],
    [
        'name' => 'APACHE-RTR',
        'image' => 'APACHE.jpg',
        'category_id' => 1,
        'description' => 'TVS Apache RTR - Sporty motorcycle with racing DNA'
    ],
    [
        'name' => 'VESPA',
        'image' => 'VESPA.jpg',
        'category_id' => 2,
        'description' => 'Vespa - Iconic Italian scooter'
    ],
    [
        'name' => 'KTM',
        'image' => 'KTM.jpg',
        'category_id' => 1,
        'description' => 'KTM - High-performance sports motorcycle'
    ],
    [
        'name' => 'PLEASURE',
        'image' => 'PLEASURE.jpg',
        'category_id' => 2,
        'description' => 'Hero Pleasure - Stylish and efficient scooter'
    ],
    [
        'name' => 'YAMAHA-RAY',
        'image' => 'YAMAHARAY.jpg',
        'category_id' => 2,
        'description' => 'Yamaha Ray - Modern and compact scooter'
    ],
    [
        'name' => 'HERO-HONDA',
        'image' => 'HEROHONDA.jpg',
        'category_id' => 1,
        'description' => 'Hero Honda - Reliable and fuel-efficient motorcycle'
    ]
];

// First, ensure we have the necessary categories
$categories = [
    ['name' => 'Motorcycles', 'description' => 'Two-wheeled motorized vehicles'],
    ['name' => 'Scooters', 'description' => 'Automatic two-wheeled vehicles']
];

// Add categories if they don't exist
foreach ($categories as $category) {
    $sql = "INSERT IGNORE INTO bike_categories (name, description) VALUES (?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $category['name'], $category['description']);
    mysqli_stmt_execute($stmt);
}

// Get category IDs
$category_ids = [];
$result = mysqli_query($conn, "SELECT name, id FROM bike_categories");
while ($row = mysqli_fetch_assoc($result)) {
    $category_ids[$row['name']] = $row['id'];
}

// Add bikes
foreach ($bikes as $bike) {
    // Check if bike already exists
    $sql = "SELECT id FROM bikes WHERE name = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $bike['name']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) == 0) {
        // Bike doesn't exist, add it
        $sql = "INSERT INTO bikes (name, category_id, description, image, status) VALUES (?, ?, ?, ?, 'available')";
        $stmt = mysqli_prepare($conn, $sql);
        $category_id = $bike['category_id'];
        $image = $bike['image'];
        mysqli_stmt_bind_param($stmt, "siss", $bike['name'], $category_id, $bike['description'], $image);
        
        if (mysqli_stmt_execute($stmt)) {
            echo "Added bike: " . $bike['name'] . "\n";
        } else {
            echo "Error adding bike: " . $bike['name'] . " - " . mysqli_error($conn) . "\n";
        }
    } else {
        echo "Bike already exists: " . $bike['name'] . "\n";
    }
}

echo "Bike addition completed!\n";
?> 
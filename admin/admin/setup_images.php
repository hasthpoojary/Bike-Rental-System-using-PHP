<?php
// Create uploads directory if it doesn't exist
$upload_dir = 'uploads/bikes';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Base64 encoded 1x1 pixel transparent GIF
$placeholder = base64_decode('R0lGODlhAQABAIAAAP///wAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw==');

// List of bike images
$bikes = [
    // Mountain Bikes
    'trek_mountain_pro.jpg',
    'giant_talon.jpg',
    'specialized_rockhopper.jpg',
    'cannondale_trail.jpg',
    
    // Hybrid/Commuter Bikes
    'trek_fx_2.jpg',
    'giant_escape.jpg',
    'specialized_crosstrail.jpg',
    'cannondale_quick.jpg',
    
    // Road Bikes
    'trek_domane.jpg',
    'giant_defy.jpg',
    'specialized_allez.jpg',
    'cannondale_synapse.jpg',
    
    // Racing Bikes
    'trek_madone.jpg',
    'giant_tcr.jpg',
    'specialized_tarmac.jpg'
];

// Create each bike image
foreach ($bikes as $bike) {
    $image_path = $upload_dir . '/' . $bike;
    if (file_exists($image_path)) {
        unlink($image_path);
    }
    file_put_contents($image_path, $placeholder);
    echo "Created: $bike\n";
}

echo "Image setup completed successfully!\n";

// Now let's update the database to use relative paths
require_once 'config/database.php';

$sql = "UPDATE bikes SET image = CONCAT('uploads/bikes/', CASE 
    WHEN name LIKE '%Trek%' THEN LOWER(REPLACE(REPLACE(name, ' ', '_'), '-', '_')) 
    WHEN name LIKE '%Giant%' THEN LOWER(REPLACE(REPLACE(name, ' ', '_'), '-', '_'))
    WHEN name LIKE '%Specialized%' THEN LOWER(REPLACE(REPLACE(name, ' ', '_'), '-', '_'))
    WHEN name LIKE '%Cannondale%' THEN LOWER(REPLACE(REPLACE(name, ' ', '_'), '-', '_'))
    ELSE LOWER(REPLACE(REPLACE(name, ' ', '_'), '-', '_'))
    END, '.jpg')";

if ($conn->query($sql) === TRUE) {
    echo "Database updated successfully!\n";
} else {
    echo "Error updating database: " . $conn->error . "\n";
}

$conn->close();
?> 
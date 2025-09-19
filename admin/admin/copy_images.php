<?php
// Source directory containing the original images
$source_dir = 'C:/xampp/htdocs/temp/final/Bike-Rental-System-main/PHP/img/PROJECT/';

// Destination directory for the images
$dest_dir = __DIR__ . '/../uploads/bikes/';

// List of images to copy
$images = [
    'PULSAR.jpg',
    'YAMAHA100.jpg',
    'ACTIVA.jpg',
    'JUPITER.jpg',
    'APACHE.jpg',
    'VESPA.jpg',
    'KTM.jpg',
    'PLEASURE.jpg',
    'YAMAHARAY.jpg',
    'HEROHONDA.jpg'
];

// Create destination directory if it doesn't exist
if (!file_exists($dest_dir)) {
    mkdir($dest_dir, 0777, true);
}

// Copy each image
foreach ($images as $image) {
    $source = $source_dir . $image;
    $dest = $dest_dir . $image;
    
    if (file_exists($source)) {
        if (copy($source, $dest)) {
            echo "Copied: $image<br>";
        } else {
            echo "Failed to copy: $image<br>";
        }
    } else {
        echo "Source file not found: $image<br>";
    }
}

echo "Image copying completed!<br>";
?> 
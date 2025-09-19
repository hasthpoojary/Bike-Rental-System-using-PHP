<?php
session_start();

// Create uploads directory if it doesn't exist
$upload_dir = 'uploads/bikes';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$allowed_types = ['image/jpeg'];
$max_size = 5 * 1024 * 1024; // 5MB

$success = [];
$errors = [];

foreach ($_FILES as $bike_name => $file) {
    if ($file['error'] === UPLOAD_ERR_OK) {
        // Validate file type
        if (!in_array($file['type'], $allowed_types)) {
            $errors[] = "$bike_name: Only JPG images are allowed.";
            continue;
        }
        
        // Validate file size
        if ($file['size'] > $max_size) {
            $errors[] = "$bike_name: File size must be less than 5MB.";
            continue;
        }
        
        // Create safe filename
        $filename = strtolower(str_replace(' ', '_', $bike_name)) . '.jpg';
        $destination = $upload_dir . '/' . $filename;
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            $success[] = "$bike_name uploaded successfully.";
            
            // Update database
            require_once 'config/database.php';
            $image_path = 'uploads/bikes/' . $filename;
            $sql = "UPDATE bikes SET image = ? WHERE LOWER(REPLACE(name, ' ', '_')) = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('ss', $image_path, str_replace('.jpg', '', $filename));
            $stmt->execute();
            $stmt->close();
        } else {
            $errors[] = "$bike_name: Failed to save file.";
        }
    } else if ($file['error'] !== UPLOAD_ERR_NO_FILE) {
        $errors[] = "$bike_name: Upload failed with error code " . $file['error'];
    }
}

// Store messages in session
if (!empty($success)) {
    $_SESSION['success'] = $success;
}
if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
}

// Redirect back to upload form
header('Location: upload_bike_images.html');
exit;
?> 
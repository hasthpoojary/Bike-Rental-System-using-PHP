<?php
// Check PHP version
if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    die('PHP version 7.4.0 or higher is required.');
}

// Check required extensions
$required_extensions = ['mysqli', 'pdo', 'json', 'session'];
$missing_extensions = [];

foreach ($required_extensions as $ext) {
    if (!extension_loaded($ext)) {
        $missing_extensions[] = $ext;
    }
}

if (!empty($missing_extensions)) {
    die('Missing required PHP extensions: ' . implode(', ', $missing_extensions));
}

// Check if database configuration exists
if (!file_exists('config/database.php')) {
    die('Database configuration file not found. Please create config/database.php');
}

// Try to connect to database
require_once 'config/database.php';

try {
    $conn->ping();
    echo "Database connection successful!\n";
} catch (Exception $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// Check if tables exist
$required_tables = ['users', 'categories', 'bikes', 'bookings', 'maintenance_logs'];
$missing_tables = [];

foreach ($required_tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows === 0) {
        $missing_tables[] = $table;
    }
}

if (!empty($missing_tables)) {
    die('Missing required tables: ' . implode(', ', $missing_tables) . 
        "\nPlease import the database schema from database/schema.sql");
}

// Check if sample data exists
$result = $conn->query("SELECT COUNT(*) as count FROM bikes");
$row = $result->fetch_assoc();

if ($row['count'] === 0) {
    echo "No sample data found. Would you like to import sample data? (y/n): ";
    $handle = fopen("php://stdin", "r");
    $line = fgets($handle);
    if (trim($line) === 'y') {
        $sql = file_get_contents('database/sample_data.sql');
        if ($conn->multi_query($sql)) {
            echo "Sample data imported successfully!\n";
        } else {
            echo "Error importing sample data: " . $conn->error . "\n";
        }
    }
}

// Check file permissions
$required_directories = ['uploads', 'uploads/bikes'];
foreach ($required_directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
        echo "Created directory: $dir\n";
    }
    if (!is_writable($dir)) {
        echo "Warning: Directory $dir is not writable\n";
    }
}

echo "\nSetup completed successfully!\n";
echo "You can now access the application at: http://localhost/cursor/admin/\n";
?> 
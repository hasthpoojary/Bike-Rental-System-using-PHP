<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Function to generate random date within a range
function random_date($start_date, $end_date) {
    $start_timestamp = strtotime($start_date);
    $end_timestamp = strtotime($end_date);
    $random_timestamp = rand($start_timestamp, $end_timestamp);
    return date('Y-m-d H:i:s', $random_timestamp);
}

// Function to calculate total amount
function calculate_total_amount($start_time, $end_time, $hourly_rate, $daily_rate) {
    $hours = (strtotime($end_time) - strtotime($start_time)) / 3600;
    $days = floor($hours / 24);
    $remaining_hours = $hours % 24;
    
    $total = ($days * $daily_rate) + ($remaining_hours * $hourly_rate);
    return round($total, 2);
}

// Get all bikes and their categories
$sql = "SELECT b.*, c.hourly_rate, c.daily_rate 
        FROM bikes b 
        JOIN bike_categories c ON b.category_id = c.id";
$result = mysqli_query($conn, $sql);
$bikes = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Get all users
$sql = "SELECT id FROM users WHERE role = 'user'";
$result = mysqli_query($conn, $sql);
$users = mysqli_fetch_all($result, MYSQLI_ASSOC);

if (empty($users)) {
    die("No users found in the database. Please create some users first.\n");
}

// Generate random bookings
$num_bookings = 50; // Number of bookings to generate
$start_date = date('Y-m-d', strtotime('-30 days')); // Start from 30 days ago
$end_date = date('Y-m-d', strtotime('+30 days')); // Up to 30 days in the future

$booking_statuses = ['pending', 'confirmed', 'completed', 'cancelled'];
$status_weights = [20, 40, 30, 10]; // Probability weights for each status

echo "Generating {$num_bookings} test bookings...\n";

for ($i = 0; $i < $num_bookings; $i++) {
    // Select random bike and user
    $bike = $bikes[array_rand($bikes)];
    $user = $users[array_rand($users)];
    
    // Generate random start and end times
    $start_time = random_date($start_date, $end_date);
    $end_time = date('Y-m-d H:i:s', strtotime($start_time . ' + ' . rand(1, 72) . ' hours'));
    
    // Calculate total amount
    $total_amount = calculate_total_amount($start_time, $end_time, $bike['hourly_rate'], $bike['daily_rate']);
    
    // Select random status based on weights
    $status_index = 0;
    $random = rand(1, 100);
    $cumulative_weight = 0;
    foreach ($status_weights as $index => $weight) {
        $cumulative_weight += $weight;
        if ($random <= $cumulative_weight) {
            $status_index = $index;
            break;
        }
    }
    $status = $booking_statuses[$status_index];
    
    // Insert booking
    $sql = "INSERT INTO bookings (user_id, bike_id, start_time, end_time, total_amount, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iissds", 
        $user['id'],
        $bike['id'],
        $start_time,
        $end_time,
        $total_amount,
        $status
    );
    
    if (mysqli_stmt_execute($stmt)) {
        echo "Created booking #" . mysqli_insert_id($conn) . " for " . $bike['name'] . "\n";
        
        // Update bike status if booking is confirmed or completed
        if ($status == 'confirmed' || $status == 'completed') {
            $sql = "UPDATE bikes SET status = 'rented' WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $bike['id']);
            mysqli_stmt_execute($stmt);
        }
    } else {
        echo "Failed to create booking: " . mysqli_error($conn) . "\n";
    }
}

echo "Test bookings generation complete!\n"; 
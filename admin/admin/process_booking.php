<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/FareCalculator.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please login to make a booking";
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $user_id = $_SESSION['user_id'];
    $bike_id = filter_input(INPUT_POST, 'bike_id', FILTER_VALIDATE_INT);
    $pickup_location = filter_input(INPUT_POST, 'pickup_location', FILTER_SANITIZE_STRING);
    $dropoff_location = filter_input(INPUT_POST, 'dropoff_location', FILTER_SANITIZE_STRING);
    $start_time = filter_input(INPUT_POST, 'start_time', FILTER_SANITIZE_STRING);
    $end_time = filter_input(INPUT_POST, 'end_time', FILTER_SANITIZE_STRING);
    $total_amount = filter_input(INPUT_POST, 'total_amount', FILTER_VALIDATE_FLOAT);

    // Validate input
    if (!$bike_id || !$pickup_location || !$dropoff_location || !$start_time || !$end_time || !$total_amount) {
        $_SESSION['error_message'] = "All fields are required";
        header("Location: index.php");
        exit();
    }

    // Calculate duration
    $start_datetime = new DateTime($start_time);
    $end_datetime = new DateTime($end_time);
    $interval = $start_datetime->diff($end_datetime);
    
    $duration_hours = ($interval->days * 24) + $interval->h + ($interval->i / 60);
    $duration_days = ceil($duration_hours / 24);

    // Start transaction
    mysqli_begin_transaction($conn);

    try {
        // Check if bike is available for the selected time period
        $stmt = mysqli_prepare($conn, "SELECT id FROM bookings WHERE bike_id = ? AND status != 'cancelled' 
                               AND ((start_time BETWEEN ? AND ?) 
                               OR (end_time BETWEEN ? AND ?) 
                               OR (start_time <= ? AND end_time >= ?))");
        
        mysqli_stmt_bind_param($stmt, "issssss", $bike_id, $start_time, $end_time, $start_time, $end_time, $start_time, $end_time);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            throw new Exception("This bike is not available for the selected time period");
        }

        // Create booking with status 'pending'
        $stmt = mysqli_prepare($conn, "INSERT INTO bookings (user_id, bike_id, pickup_location, dropoff_location, 
                               start_time, end_time, total_amount, duration_hours, duration_days, status, payment_status) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending')");
        
        mysqli_stmt_bind_param($stmt, "iissssddd", $user_id, $bike_id, $pickup_location, $dropoff_location, $start_time, $end_time, $total_amount, $duration_hours, $duration_days);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to create booking");
        }

        $booking_id = mysqli_insert_id($conn);

        // Store booking details in session for payment page
        $_SESSION['booking_details'] = [
            'booking_id' => $booking_id,
            'bike_id' => $bike_id,
            'pickup_location' => $pickup_location,
            'dropoff_location' => $dropoff_location,
            'start_time' => $start_time,
            'end_time' => $end_time,
            'duration_hours' => $duration_hours,
            'duration_days' => $duration_days,
            'total_amount' => $total_amount
        ];

        // Commit transaction
        mysqli_commit($conn);

        // Redirect to payment page
        header("Location: process_payment.php");
        exit();

    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($conn);
        $_SESSION['error_message'] = $e->getMessage();
        header("Location: index.php");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?> 
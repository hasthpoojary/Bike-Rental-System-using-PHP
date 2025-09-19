<?php
// Function to sanitize user input
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Function to check if user is admin
function is_admin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

// Function to calculate rental price
function calculate_rental_price($start_time, $end_time, $hourly_rate, $daily_rate) {
    $start = new DateTime($start_time);
    $end = new DateTime($end_time);
    $interval = $start->diff($end);
    
    $hours = $interval->h + ($interval->days * 24);
    
    if ($hours <= 24) {
        return $hours * $hourly_rate;
    } else {
        $days = ceil($hours / 24);
        return $days * $daily_rate;
    }
}

// Function to get user's bookings
function get_user_bookings($user_id) {
    global $conn;
    
    $sql = "SELECT b.*, bk.name as bike_name, bk.image as image_url, c.name as category_name,
            p.name as payment_method, p.id as payment_method_id
            FROM bookings b 
            JOIN bikes bk ON b.bike_id = bk.id 
            JOIN bike_categories c ON bk.category_id = c.id
            LEFT JOIN payment_methods p ON b.payment_method_id = p.id
            WHERE b.user_id = ? 
            ORDER BY b.created_at DESC";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $bookings = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Ensure payment-related fields have default values if NULL
        $row['payment_method'] = $row['payment_method'] ?? 'Not selected';
        $row['payment_status'] = $row['payment_status'] ?? 'pending';
        $row['payment_date'] = $row['payment_date'] ?? null;
        $bookings[] = $row;
    }
    
    return $bookings;
}

// Function to get bike details
function get_bike_details($bike_id) {
    global $conn;
    $sql = "SELECT b.*, c.name as category_name, c.hourly_rate, c.daily_rate 
            FROM bikes b 
            JOIN bike_categories c ON b.category_id = c.id 
            WHERE b.id = ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $bike_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    return mysqli_fetch_assoc($result);
}

// Function to check if bike is available for booking
function is_bike_available($bike_id, $start_time, $end_time) {
    global $conn;
    $sql = "SELECT COUNT(*) as count 
            FROM bookings 
            WHERE bike_id = ? 
            AND status != 'cancelled' 
            AND ((start_time <= ? AND end_time >= ?) 
            OR (start_time <= ? AND end_time >= ?) 
            OR (start_time >= ? AND end_time <= ?))";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "issssss", $bike_id, $end_time, $end_time, $start_time, $start_time, $start_time, $end_time);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    
    return $row['count'] == 0;
}

// Function to create a new booking
function create_booking($user_id, $bike_id, $start_time, $end_time, $total_amount, $pickup_location, $dropoff_location) {
    global $conn;
    
    // Calculate duration
    $start = new DateTime($start_time);
    $end = new DateTime($end_time);
    $interval = $start->diff($end);
    $duration_hours = $interval->h + ($interval->days * 24);
    $duration_days = $interval->days;
    
    $sql = "INSERT INTO bookings (user_id, bike_id, start_time, end_time, total_amount, 
            pickup_location, dropoff_location, duration_hours, duration_days, status, payment_status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending')";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iissdssdi", $user_id, $bike_id, $start_time, $end_time, 
                          $total_amount, $pickup_location, $dropoff_location, $duration_hours, $duration_days);
    
    if (mysqli_stmt_execute($stmt)) {
        return mysqli_insert_id($conn);
    }
    return false;
}

// Function to update booking payment
function update_booking_payment($booking_id, $payment_method_id, $payment_id = null) {
    global $conn;
    
    mysqli_begin_transaction($conn);
    try {
        // Update booking payment details
        $sql = "UPDATE bookings SET 
                payment_method_id = ?,
                payment_status = 'completed',
                payment_id = ?,
                payment_date = CURRENT_TIMESTAMP,
                status = 'confirmed'
                WHERE id = ?";
        
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "isi", $payment_method_id, $payment_id, $booking_id);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to update booking payment");
        }
        
        // Get bike_id for the booking
        $sql = "SELECT bike_id FROM bookings WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $booking_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $booking = mysqli_fetch_assoc($result);
        
        // Update bike status
        if (!update_bike_status($booking['bike_id'], 'rented')) {
            throw new Exception("Failed to update bike status");
        }
        
        mysqli_commit($conn);
        return true;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return false;
    }
}

// Function to get payment methods
function get_payment_methods() {
    global $conn;
    $sql = "SELECT * FROM payment_methods WHERE is_active = TRUE";
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Function to update bike status
function update_bike_status($bike_id, $status) {
    global $conn;
    $sql = "UPDATE bikes SET status = ? WHERE id = ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "si", $status, $bike_id);
    
    return mysqli_stmt_execute($stmt);
}

// Function to get all bikes for admin
function get_all_bikes() {
    global $conn;
    $sql = "SELECT b.*, c.name as category_name 
            FROM bikes b 
            JOIN bike_categories c ON b.category_id = c.id 
            ORDER BY b.id DESC";
    
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Function to get all bookings for admin
function get_all_bookings() {
    global $conn;
    $sql = "SELECT b.*, u.username, u.email, bk.name as bike_name 
            FROM bookings b 
            JOIN users u ON b.user_id = u.id 
            JOIN bikes bk ON b.bike_id = bk.id 
            ORDER BY b.created_at DESC";
    
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Function to update booking status
function update_booking_status($booking_id, $status) {
    global $conn;
    $sql = "UPDATE bookings SET status = ? WHERE id = ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "si", $status, $booking_id);
    
    return mysqli_stmt_execute($stmt);
}
?> 
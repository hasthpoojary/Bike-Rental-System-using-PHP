<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    header('Location: login.php');
    exit();
}

// Check if payment was successful
if (!isset($_SESSION['payment_success']) || !isset($_SESSION['booking_details'])) {
    header('Location: index.php');
    exit();
}

$booking = $_SESSION['booking_details'];

// Get booking details
$stmt = mysqli_prepare($conn, "SELECT b.*, p.name as payment_method, p.description as payment_description 
                              FROM bookings b 
                              LEFT JOIN payment_methods p ON b.payment_method_id = p.id 
                              WHERE b.id = ?");
mysqli_stmt_bind_param($stmt, "i", $booking['booking_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$booking_details = mysqli_fetch_assoc($result);

// Format duration
$duration_display = '';
$duration_hours = floatval($booking_details['duration_hours']);
$duration_days = floor($duration_hours / 24);
$remaining_hours = $duration_hours % 24;

if ($duration_days > 0) {
    $duration_display .= $duration_days . ' day' . ($duration_days > 1 ? 's' : '');
}
if ($remaining_hours > 0) {
    if ($duration_days > 0) {
        $duration_display .= ' and ';
    }
    $duration_display .= number_format($remaining_hours, 1) . ' hour' . ($remaining_hours != 1 ? 's' : '');
}

// Clear session data
unset($_SESSION['payment_success']);
unset($_SESSION['booking_details']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed - Bike Rental System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .success-container {
            max-width: 800px;
            margin: 100px auto;
            padding: 2rem;
            text-align: center;
        }
        
        .success-icon {
            font-size: 4rem;
            color: #28a745;
            margin-bottom: 1rem;
        }
        
        .success-message {
            font-size: 1.5rem;
            color: #28a745;
            margin-bottom: 2rem;
        }
        
        .booking-details {
            background: var(--white);
            padding: 2rem;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            text-align: left;
        }
        
        .booking-details h2 {
            margin-bottom: 1.5rem;
            color: var(--primary-color);
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .detail-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .payment-info {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            margin-top: 1rem;
        }
        
        .upi-details {
            background: #e8f5e9;
            padding: 1rem;
            border-radius: 5px;
            margin-top: 1rem;
        }
        
        .upi-details p {
            margin: 0.5rem 0;
        }
        
        .upi-id {
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }
        
        .action-buttons .btn {
            min-width: 200px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="navbar">
            <a href="index.php" class="logo">BikeRental</a>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="bikes.php">Bikes</a>
                <a href="bookings.php">My Bookings</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <div class="success-container">
        <div class="success-icon">✓</div>
        <div class="success-message">Booking Confirmed Successfully!</div>
        
        <div class="booking-details">
            <h2>Booking Details</h2>
            
            <div class="detail-item">
                <span>Booking ID:</span>
                <span>#<?php echo $booking_details['id']; ?></span>
            </div>
            
            <div class="detail-item">
                <span>Duration:</span>
                <span><?php echo $duration_display; ?></span>
            </div>
            
            <div class="detail-item">
                <span>Total Amount:</span>
                <span>$<?php echo number_format($booking_details['total_amount'], 2); ?></span>
            </div>
            
            <div class="detail-item">
                <span>Payment Method:</span>
                <span><?php echo htmlspecialchars($booking_details['payment_method']); ?></span>
            </div>
            
            <?php if ($booking_details['payment_method'] === 'PayPal' && isset($_SESSION['upi_id'])): ?>
            <div class="upi-details">
                <h3>UPI Payment Details</h3>
                <p>Your payment has been processed successfully using UPI.</p>
                <p>UPI ID used: <span class="upi-id"><?php echo htmlspecialchars($_SESSION['upi_id']); ?></span></p>
                <p>Please keep this UPI ID for your records.</p>
            </div>
            <?php endif; ?>
            
            <div class="detail-item">
                <span>Pickup Location:</span>
                <span><?php echo htmlspecialchars($booking_details['pickup_location']); ?></span>
            </div>
            
            <div class="detail-item">
                <span>Dropoff Location:</span>
                <span><?php echo htmlspecialchars($booking_details['dropoff_location']); ?></span>
            </div>
            
            <div class="detail-item">
                <span>Start Time:</span>
                <span><?php echo date('F j, Y, g:i a', strtotime($booking_details['start_time'])); ?></span>
            </div>
            
            <div class="detail-item">
                <span>End Time:</span>
                <span><?php echo date('F j, Y, g:i a', strtotime($booking_details['end_time'])); ?></span>
            </div>
        </div>
        
        <div class="action-buttons">
            <a href="bookings.php" class="btn btn-primary">View My Bookings</a>
            <a href="index.php" class="btn btn-secondary">Return to Home</a>
        </div>
    </div>
</body>
</html>
<?php
// Clear UPI ID from session
unset($_SESSION['upi_id']);
?> 
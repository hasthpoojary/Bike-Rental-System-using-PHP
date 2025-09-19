<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    header('Location: login.php');
    exit();
}

// Get user's bookings
$user_id = $_SESSION['user_id'];
$bookings = get_user_bookings($user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Bike Rental System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .bookings-container {
            max-width: 1000px;
            margin: 100px auto;
            padding: 2rem;
        }
        
        .bookings-header {
            background: var(--white);
            padding: 2rem;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }
        
        .booking-card {
            background: var(--white);
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
            display: flex;
            gap: 2rem;
            align-items: flex-start;
        }
        
        .booking-image {
            width: 200px;
            height: 150px;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .booking-info {
            flex: 1;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        .booking-info h3 {
            grid-column: 1 / -1;
            margin-bottom: 0.5rem;
            color: var(--primary-color);
        }
        
        .booking-info p {
            margin: 0;
            font-size: 0.9rem;
        }
        
        .booking-status {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
            margin-left: 1rem;
            align-self: flex-start;
        }
        
        .status-pending {
            background: #ffd700;
            color: #000;
        }
        
        .status-confirmed {
            background: #28a745;
            color: white;
        }
        
        .status-completed {
            background: #17a2b8;
            color: white;
        }
        
        .status-cancelled {
            background: #dc3545;
            color: white;
        }
        
        .payment-status {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-left: 0.5rem;
        }
        
        .payment-pending {
            background: #ffd700;
            color: #000;
        }
        
        .payment-completed {
            background: #28a745;
            color: white;
        }
        
        .payment-failed {
            background: #dc3545;
            color: white;
        }
        
        .payment-refunded {
            background: #6c757d;
            color: white;
        }
        
        .no-bookings {
            text-align: center;
            padding: 3rem;
            background: var(--white);
            border-radius: 10px;
            box-shadow: var(--shadow);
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
                <a href="bookings.php" class="active">My Bookings</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <div class="bookings-container">
        <div class="bookings-header">
            <h1>My Bookings</h1>
        </div>
        
        <?php if (empty($bookings)): ?>
            <div class="no-bookings">
                <h2>No Bookings Found</h2>
                <p>You haven't made any bookings yet.</p>
                <a href="bikes.php" class="btn btn-primary">Browse Bikes</a>
            </div>
        <?php else: ?>
            <?php foreach($bookings as $booking): ?>
                <div class="booking-card">
                    <img src="<?php echo !empty($booking['image_url']) ? htmlspecialchars($booking['image_url']) : 'assets/images/default-bike.jpg'; ?>" 
                         alt="<?php echo htmlspecialchars($booking['bike_name']); ?>" 
                         class="booking-image"
                         onerror="this.src='assets/images/default-bike.jpg'">
                    <div class="booking-info">
                        <h3>
                            <?php echo htmlspecialchars($booking['bike_name']); ?>
                            <span class="booking-status status-<?php echo strtolower($booking['status']); ?>">
                                <?php echo ucfirst($booking['status']); ?>
                            </span>
                            <?php if ($booking['payment_status']): ?>
                                <span class="payment-status payment-<?php echo strtolower($booking['payment_status']); ?>">
                                    <?php echo ucfirst($booking['payment_status']); ?>
                                </span>
                            <?php endif; ?>
                        </h3>
                        <p><strong>Category:</strong> <?php echo htmlspecialchars($booking['category_name']); ?></p>
                        <p><strong>Start Time:</strong> <?php echo date('M d, Y H:i', strtotime($booking['start_time'])); ?></p>
                        <p><strong>End Time:</strong> <?php echo date('M d, Y H:i', strtotime($booking['end_time'])); ?></p>
                        <p><strong>Duration:</strong> 
                            <?php 
                            $duration_string = '';
                            if ($booking['duration_days'] > 0) {
                                $duration_string .= $booking['duration_days'] . ' day' . ($booking['duration_days'] > 1 ? 's' : '');
                            }
                            if ($booking['duration_hours'] % 24 > 0) {
                                if ($duration_string) $duration_string .= ' and ';
                                $remaining_hours = $booking['duration_hours'] % 24;
                                $duration_string .= number_format($remaining_hours, 1) . ' hour' . ($remaining_hours != 1 ? 's' : '');
                            }
                            echo $duration_string;
                            ?>
                        </p>
                        <p><strong>Total Amount:</strong> $<?php echo number_format($booking['total_amount'], 2); ?></p>
                        <p><strong>Pickup Location:</strong> <?php echo htmlspecialchars($booking['pickup_location']); ?></p>
                        <p><strong>Drop-off Location:</strong> <?php echo htmlspecialchars($booking['dropoff_location']); ?></p>
                        <?php if (isset($booking['payment_method']) && $booking['payment_method']): ?>
                            <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($booking['payment_method']); ?></p>
                            <p><strong>Payment Date:</strong> <?php echo isset($booking['payment_date']) && $booking['payment_date'] ? date('M d, Y H:i', strtotime($booking['payment_date'])) : 'N/A'; ?></p>
                        <?php else: ?>
                            <p><strong>Payment Method:</strong> Not selected</p>
                            <p><strong>Payment Status:</strong> Pending</p>
                        <?php endif; ?>
                        <p><strong>Booking Date:</strong> <?php echo date('M d, Y H:i', strtotime($booking['created_at'])); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html> 
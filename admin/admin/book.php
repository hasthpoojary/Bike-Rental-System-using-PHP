<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/FareCalculator.php';

// Check if user is logged in
if (!is_logged_in()) {
    header('Location: login.php');
    exit();
}

$bike_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$bike_id) {
    header('Location: index.php');
    exit();
}

// Get bike details
$stmt = mysqli_prepare($conn, "SELECT b.*, c.name as category_name, c.hourly_rate, c.daily_rate 
                       FROM bikes b 
                       JOIN bike_categories c ON b.category_id = c.id 
                       WHERE b.id = ?");
mysqli_stmt_bind_param($stmt, "i", $bike_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$bike = mysqli_fetch_assoc($result);

if (!$bike) {
    header('Location: index.php');
    exit();
}

// Get available locations
$locations = [
    'Main Branch' => '123 Main Street, City Center',
    'North Branch' => '456 North Avenue, North District',
    'South Branch' => '789 South Road, South District',
    'East Branch' => '321 East Boulevard, East District',
    'West Branch' => '654 West Street, West District'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Bike - Bike Rental System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .booking-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: var(--white);
            border-radius: 10px;
            box-shadow: var(--shadow);
        }
        
        .bike-details {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .bike-image {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 10px;
        }
        
        .booking-form {
            display: grid;
            gap: 1.5rem;
        }
        
        .form-group {
            display: grid;
            gap: 0.5rem;
        }
        
        .duration-display {
            background: var(--light-gray);
            padding: 1rem;
            border-radius: 5px;
            margin-top: 1rem;
        }
        
        .fare-estimate {
            background: var(--primary-color);
            color: white;
            padding: 1rem;
            border-radius: 5px;
            margin-top: 1rem;
            display: none;
        }
    </style>
</head>
<body>
    <div class="booking-container">
        <h1>Book Bike</h1>
        
        <div class="bike-details">
            <img src="<?php echo !empty($bike['image_url']) ? htmlspecialchars($bike['image_url']) : 'assets/images/default-bike.jpg'; ?>" 
                 alt="<?php echo htmlspecialchars($bike['name']); ?>" 
                 class="bike-image"
                 onerror="this.src='assets/images/default-bike.jpg'">
            
            <div>
                <h2><?php echo htmlspecialchars($bike['name']); ?></h2>
                <p><strong>Category:</strong> <?php echo htmlspecialchars($bike['category_name']); ?></p>
                <p><strong>Hourly Rate:</strong> $<?php echo number_format($bike['hourly_rate'], 2); ?></p>
                <p><strong>Daily Rate:</strong> $<?php echo number_format($bike['daily_rate'], 2); ?></p>
            </div>
        </div>
        
        <form action="process_booking.php" method="POST" class="booking-form" id="bookingForm">
            <input type="hidden" name="bike_id" value="<?php echo $bike_id; ?>">
            <input type="hidden" name="total_amount" id="total_amount" value="0">
            
            <div class="form-group">
                <label for="pickup_location">Pickup Location</label>
                <select name="pickup_location" id="pickup_location" required>
                    <option value="">Select Pickup Location</option>
                    <?php foreach ($locations as $name => $address): ?>
                    <option value="<?php echo htmlspecialchars($name); ?>">
                        <?php echo htmlspecialchars($name); ?> - <?php echo htmlspecialchars($address); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="dropoff_location">Drop-off Location</label>
                <select name="dropoff_location" id="dropoff_location" required>
                    <option value="">Select Drop-off Location</option>
                    <?php foreach ($locations as $name => $address): ?>
                    <option value="<?php echo htmlspecialchars($name); ?>">
                        <?php echo htmlspecialchars($name); ?> - <?php echo htmlspecialchars($address); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="start_time">Start Time</label>
                <input type="datetime-local" name="start_time" id="start_time" required min="<?php echo date('Y-m-d\TH:i'); ?>">
            </div>
            
            <div class="form-group">
                <label for="end_time">End Time</label>
                <input type="datetime-local" name="end_time" id="end_time" required>
            </div>
            
            <div class="duration-display" id="durationDisplay">
                <h3>Rental Duration</h3>
                <p id="durationText"></p>
            </div>
            
            <div class="fare-estimate" id="fareEstimate">
                <h3>Estimated Fare</h3>
                <p id="fareText"></p>
            </div>
            
            <button type="submit" class="btn btn-primary">Confirm Booking</button>
        </form>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const startTimeInput = document.getElementById('start_time');
            const endTimeInput = document.getElementById('end_time');
            const durationDisplay = document.getElementById('durationDisplay');
            const durationText = document.getElementById('durationText');
            const fareEstimate = document.getElementById('fareEstimate');
            const fareText = document.getElementById('fareText');
            const totalAmountInput = document.getElementById('total_amount');
            const bookingForm = document.getElementById('bookingForm');
            
            const hourlyRate = <?php echo $bike['hourly_rate']; ?>;
            const dailyRate = <?php echo $bike['daily_rate']; ?>;
            
            function updateDuration() {
                const start = new Date(startTimeInput.value);
                const end = new Date(endTimeInput.value);
                
                if (start && end && end > start) {
                    const diff = end - start;
                    const hours = diff / (1000 * 60 * 60);
                    const days = Math.floor(hours / 24);
                    const remainingHours = hours % 24;
                    
                    let durationString = '';
                    if (days > 0) {
                        durationString += ${days} day${days > 1 ? 's' : ''};
                    }
                    if (remainingHours > 0) {
                        if (durationString) durationString += ' and ';
                        durationString += ${remainingHours.toFixed(1)} hour${remainingHours !== 1 ? 's' : ''};
                    }
                    
                    durationText.textContent = durationString;
                    durationDisplay.style.display = 'block';
                    
                    // Calculate and display fare estimate
                    let estimatedFare = 0;
                    
                    if (days > 0) {
                        estimatedFare += days * dailyRate;
                    }
                    if (remainingHours > 0) {
                        estimatedFare += remainingHours * hourlyRate;
                    }
                    
                    fareText.textContent = $${estimatedFare.toFixed(2)};
                    fareEstimate.style.display = 'block';
                    
                    // Update hidden total amount input
                    totalAmountInput.value = estimatedFare.toFixed(2);
                } else {
                    durationDisplay.style.display = 'none';
                    fareEstimate.style.display = 'none';
                    totalAmountInput.value = '0';
                }
            }
            
            startTimeInput.addEventListener('change', updateDuration);
            endTimeInput.addEventListener('change', updateDuration);
            
            // Form validation
            bookingForm.addEventListener('submit', function(e) {
                if (!startTimeInput.value || !endTimeInput.value) {
                    e.preventDefault();
                    alert('Please select both start and end times');
                    return;
                }
                
                const start = new Date(startTimeInput.value);
                const end = new Date(endTimeInput.value);
                
                if (end <= start) {
                    e.preventDefault();
                    alert('End time must be after start time');
                    return;
                }
                
                if (totalAmountInput.value === '0') {
                    e.preventDefault();
                    alert('Please select valid booking times to calculate the fare');
                    return;
                }
            });
        });
    </script>
</body>
</html>
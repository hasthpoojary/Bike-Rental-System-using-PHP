<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    header('Location: login.php');
    exit();
}

// Check if booking exists
if (!isset($_SESSION['booking_details'])) {
    header('Location: index.php');
    exit();
}

$booking = $_SESSION['booking_details'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_method_id = filter_input(INPUT_POST, 'payment_method', FILTER_VALIDATE_INT);
    $upi_id = filter_input(INPUT_POST, 'upi_id', FILTER_SANITIZE_STRING);
    $card_number = filter_input(INPUT_POST, 'card_number', FILTER_SANITIZE_STRING);
    $card_expiry = filter_input(INPUT_POST, 'card_expiry', FILTER_SANITIZE_STRING);
    $card_cvv = filter_input(INPUT_POST, 'card_cvv', FILTER_SANITIZE_STRING);
    
    if (!$payment_method_id) {
        $error = "Please select a payment method";
    } else {
        // Get payment method details
        $stmt = mysqli_prepare($conn, "SELECT name FROM payment_methods WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $payment_method_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $payment_method = mysqli_fetch_assoc($result);
        
        if ($payment_method) {
            // Validate payment method specific fields
            if ($payment_method['name'] === 'PayPal') {
                if (empty($upi_id)) {
                    $error = "Please enter your UPI ID";
                } else {
                    // Validate UPI ID format
                    if (!preg_match('/^[a-zA-Z0-9._-]+@[a-zA-Z]{3,}$/', $upi_id)) {
                        $error = "Please enter a valid UPI ID (e.g., name@bank)";
                    }
                }
            } elseif ($payment_method['name'] === 'Credit Card') {
                if (empty($card_number) || empty($card_expiry) || empty($card_cvv)) {
                    $error = "Please fill in all credit card details";
                } else {
                    // Validate expiry date (MM/YY format)
                    if (!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $card_expiry)) {
                        $error = "Please enter a valid expiry date (MM/YY)";
                    }
                    // Validate CVV (3 or 4 digits)
                    if (!preg_match('/^\d{3,4}$/', $card_cvv)) {
                        $error = "Please enter a valid CVV";
                    }
                }
            }
            
            if (empty($error)) {
                // Start transaction
                mysqli_begin_transaction($conn);
                
                try {
                    // Set payment status based on payment method
                    $payment_status = ($payment_method['name'] === 'Cash on Delivery' || $payment_method['name'] === 'Bank Transfer') ? 'pending' : 'completed';
                    
                    // Generate payment ID based on method
                    $payment_id = null;
                    if ($payment_method['name'] === 'PayPal') {
                        $payment_id = $upi_id;
                    } elseif ($payment_method['name'] === 'Credit Card') {
                        // Store only last 4 digits of card number
                        $payment_id = 'CARD-' . substr(str_replace(' ', '', $card_number), -4);
                        // Set payment status to completed for credit card
                        $payment_status = 'completed';
                    } elseif ($payment_method['name'] === 'Cash on Delivery') {
                        $payment_id = 'COD-' . $booking['booking_id'];
                    }
                    
                    // Update booking with payment method
                    $stmt = mysqli_prepare($conn, "UPDATE bookings SET 
                            payment_method_id = ?,
                            payment_status = ?,
                            payment_date = CASE WHEN ? = 'completed' THEN NOW() ELSE NULL END,
                            payment_id = ?,
                            status = 'confirmed'
                            WHERE id = ?");
                    
                    mysqli_stmt_bind_param($stmt, "isssi", $payment_method_id, $payment_status, $payment_status, $payment_id, $booking['booking_id']);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        // Update bike status to rented
                        $stmt = mysqli_prepare($conn, "UPDATE bikes SET status = 'rented' WHERE id = (SELECT bike_id FROM bookings WHERE id = ?)");
                        mysqli_stmt_bind_param($stmt, "i", $booking['booking_id']);
                        mysqli_stmt_execute($stmt);
                        
                        // Commit transaction
                        mysqli_commit($conn);
                        
                        // Set success message based on payment method
                        if ($payment_method['name'] === 'PayPal') {
                            $success = "UPI payment successful! Your booking has been confirmed.";
                            $_SESSION['upi_id'] = $upi_id;
                        } elseif ($payment_method['name'] === 'Credit Card') {
                            $success = "Credit card payment successful! Your booking has been confirmed.";
                            $_SESSION['card_last4'] = substr(str_replace(' ', '', $card_number), -4);
                            $_SESSION['payment_method'] = 'Credit Card';
                            $_SESSION['payment_status'] = 'completed';
                        } elseif ($payment_method['name'] === 'Cash on Delivery') {
                            $success = "Booking confirmed! Please bring the exact amount of $" . number_format($booking['total_amount'], 2) . " when picking up the bike.";
                            $_SESSION['payment_method'] = 'Cash on Delivery';
                            $_SESSION['payment_amount'] = $booking['total_amount'];
                            $_SESSION['payment_status'] = 'pending';
                        } else {
                            $success = "Booking confirmed successfully!";
                        }
                        
                        // Store success flag and booking details in session
                        $_SESSION['payment_success'] = true;
                        $_SESSION['booking_id'] = $booking['booking_id'];
                        $_SESSION['total_amount'] = $booking['total_amount'];
                        
                        // Redirect to success page after 2 seconds
                        header("refresh:2;url=booking_success.php");
                        exit();
                    } else {
                        throw new Exception("Failed to update booking");
                    }
                } catch (Exception $e) {
                    // Rollback transaction on error
                    mysqli_rollback($conn);
                    $error = "Failed to process payment. Please try again.";
                }
            }
        } else {
            $error = "Invalid payment method selected.";
        }
    }
}

// Get available payment methods
$stmt = mysqli_prepare($conn, "SELECT * FROM payment_methods WHERE is_active = TRUE");
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$payment_methods = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Calculate duration in hours
$start_time = new DateTime($booking['start_time']);
$end_time = new DateTime($booking['end_time']);
$duration = $end_time->diff($start_time);
$duration_hours = $duration->h + ($duration->days * 24);
$duration_days = floor($duration_hours / 24);
$remaining_hours = $duration_hours % 24;

// Format duration display
$duration_display = '';
if ($duration_days > 0) {
    $duration_display .= $duration_days . ' day' . ($duration_days > 1 ? 's' : '');
}
if ($remaining_hours > 0) {
    if ($duration_days > 0) {
        $duration_display .= ' and ';
    }
    $duration_display .= number_format($remaining_hours, 1) . ' hour' . ($remaining_hours != 1 ? 's' : '');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Bike Rental System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .payment-container {
            max-width: 800px;
            margin: 100px auto;
            padding: 2rem;
        }
        
        .payment-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .payment-method {
            background: var(--white);
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: var(--shadow);
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .payment-method:hover {
            transform: translateY(-5px);
        }
        
        .payment-method.selected {
            border: 2px solid var(--primary-color);
        }
        
        .payment-method h3 {
            margin-bottom: 0.5rem;
        }
        
        .payment-method p {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .payment-summary {
            background: var(--white);
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }
        
        .payment-summary h2 {
            margin-bottom: 1rem;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .summary-total {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
            border-top: 1px solid var(--border-color);
            padding-top: 1rem;
            margin-top: 1rem;
        }
        
        .error-message {
            color: #dc3545;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .success-message {
            color: #28a745;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .payment-input {
            margin-top: 1rem;
            display: none;
        }
        
        .payment-method.selected .payment-input {
            display: block;
        }
        
        .payment-input input {
            width: 100%;
            padding: 0.5rem;
            margin-top: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: 5px;
        }
        
        .card-inputs {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 1rem;
        }
        
        .upi-hint {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 0.5rem;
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

    <div class="payment-container">
        <div class="payment-header">
            <h1>Complete Your Payment</h1>
            <p>Select your preferred payment method</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" id="paymentForm" onsubmit="return validatePayment()">
            <div class="payment-methods">
                <?php foreach ($payment_methods as $method): ?>
                    <div class="payment-method" onclick="selectPaymentMethod(<?php echo $method['id']; ?>, '<?php echo $method['name']; ?>')">
                        <input type="radio" name="payment_method" value="<?php echo $method['id']; ?>" style="display: none;">
                        <h3><?php echo htmlspecialchars($method['name']); ?></h3>
                        <p><?php echo htmlspecialchars($method['description']); ?></p>
                        
                        <?php if ($method['name'] === 'PayPal'): ?>
                            <div class="payment-input">
                                <label for="upi_id">Enter your UPI ID:</label>
                                <input type="text" name="upi_id" id="upi_id" placeholder="example@bank" pattern="[a-zA-Z0-9._-]+@[a-zA-Z]{3,}" title="Please enter a valid UPI ID (e.g., name@bank)" required>
                                <small class="upi-hint">Format: name@bank (e.g., john@icici)</small>
                            </div>
                        <?php elseif ($method['name'] === 'Credit Card'): ?>
                            <div class="payment-input">
                                <label for="card_number">Card Number:</label>
                                <input type="text" name="card_number" id="card_number" placeholder="Enter card number" required>
                                
                                <div class="card-inputs">
                                    <div>
                                        <label for="card_expiry">Expiry Date:</label>
                                        <input type="text" name="card_expiry" id="card_expiry" placeholder="MM/YY" pattern="(0[1-9]|1[0-2])\/([0-9]{2})" title="Please enter a valid expiry date (MM/YY)" required>
                                    </div>
                                    <div>
                                        <label for="card_cvv">CVV:</label>
                                        <input type="text" name="card_cvv" id="card_cvv" placeholder="123" pattern="\d{3,4}" title="Please enter a valid CVV" required>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="payment-summary">
                <h2>Payment Summary</h2>
                <div class="summary-item">
                    <span>Booking ID:</span>
                    <span>#<?php echo $booking['booking_id']; ?></span>
                </div>
                <div class="summary-item">
                    <span>Duration:</span>
                    <span><?php echo $duration_display; ?></span>
                </div>
                <div class="summary-item summary-total">
                    <span>Total Amount:</span>
                    <span>$<?php echo number_format($booking['total_amount'], 2); ?></span>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Complete Payment</button>
        </form>
    </div>

    <script>
        function selectPaymentMethod(id, method) {
            // Remove selected class from all methods
            document.querySelectorAll('.payment-method').forEach(method => {
                method.classList.remove('selected');
            });
            
            // Add selected class to clicked method
            event.currentTarget.classList.add('selected');
            
            // Set radio button value
            document.querySelector(`input[name="payment_method"][value="${id}"]`).checked = true;
        }
        
        function validatePayment() {
            const selectedMethod = document.querySelector('input[name="payment_method"]:checked');
            if (selectedMethod) {
                const methodName = document.querySelector(`.payment-method input[value="${selectedMethod.value}"]`).closest('.payment-method').querySelector('h3').textContent;
                
                if (methodName === 'PayPal') {
                    const upiInput = document.getElementById('upi_id');
                    const upiPattern = /^[a-zA-Z0-9._-]+@[a-zA-Z]{3,}$/;
                    
                    if (!upiPattern.test(upiInput.value)) {
                        alert('Please enter a valid UPI ID (e.g., name@bank)');
                        upiInput.focus();
                        return false;
                    }
                } else if (methodName === 'Credit Card') {
                    const cardExpiry = document.getElementById('card_expiry');
                    const cardCvv = document.getElementById('card_cvv');
                    
                    // Validate expiry date
                    if (!/^(0[1-9]|1[0-2])\/([0-9]{2})$/.test(cardExpiry.value)) {
                        alert('Please enter a valid expiry date (MM/YY)');
                        cardExpiry.focus();
                        return false;
                    }
                    
                    // Validate CVV
                    if (!/^\d{3,4}$/.test(cardCvv.value)) {
                        alert('Please enter a valid CVV');
                        cardCvv.focus();
                        return false;
                    }
                }
            }
            return true;
        }
        
        // Format card number with spaces
        document.getElementById('card_number')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s/g, '');
            let formatted = '';
            for (let i = 0; i < value.length; i++) {
                if (i > 0 && i % 2 === 0) formatted += ' ';
                formatted += value[i];
            }
            e.target.value = formatted;
        });
        
        // Format expiry date
        document.getElementById('card_expiry')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 2) {
                value = value.substr(0, 2) + '/' + value.substr(2, 2);
            }
            e.target.value = value;
        });
    </script>
</body>
</html> 
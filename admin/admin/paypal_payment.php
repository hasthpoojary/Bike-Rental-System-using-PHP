<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'config/paypal.php';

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
    if (isset($_POST['create_order'])) {
        // Create PayPal order
        $order = createPayPalOrder(
            $booking['total_amount'],
            "Bike Rental Booking #" . $booking['booking_id']
        );
        
        if ($order && isset($order->id)) {
            // Store order ID in session
            $_SESSION['paypal_order_id'] = $order->id;
            
            // Return order ID to client
            echo json_encode(['order_id' => $order->id]);
            exit;
        } else {
            $error = "Failed to create PayPal order";
        }
    } elseif (isset($_POST['capture_order'])) {
        $order_id = $_POST['order_id'];
        
        // Capture PayPal payment
        $capture = capturePayPalPayment($order_id);
        
        if ($capture && isset($capture->status) && $capture->status === 'COMPLETED') {
            // Start transaction
            mysqli_begin_transaction($conn);
            
            try {
                // Get PayPal payment method ID
                $stmt = mysqli_prepare($conn, "SELECT id FROM payment_methods WHERE name = 'PayPal'");
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $payment_method = mysqli_fetch_assoc($result);
                
                if ($payment_method) {
                    // Update booking with payment method
                    $stmt = mysqli_prepare($conn, "UPDATE bookings SET 
                            payment_method_id = ?,
                            payment_status = 'completed',
                            payment_date = NOW(),
                            payment_id = ?,
                            status = 'confirmed'
                            WHERE id = ?");
                    
                    mysqli_stmt_bind_param($stmt, "isi", $payment_method['id'], $order_id, $booking['booking_id']);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        // Update bike status to rented
                        $stmt = mysqli_prepare($conn, "UPDATE bikes SET status = 'rented' WHERE id = (SELECT bike_id FROM bookings WHERE id = ?)");
                        mysqli_stmt_bind_param($stmt, "i", $booking['booking_id']);
                        mysqli_stmt_execute($stmt);
                        
                        // Commit transaction
                        mysqli_commit($conn);
                        
                        // Store success flag in session
                        $_SESSION['payment_success'] = true;
                        
                        // Return success response
                        echo json_encode(['success' => true]);
                        exit;
                    }
                }
                
                throw new Exception("Failed to update booking");
            } catch (Exception $e) {
                // Rollback transaction on error
                mysqli_rollback($conn);
                echo json_encode(['error' => "Failed to process payment"]);
                exit;
            }
        } else {
            echo json_encode(['error' => "Failed to capture payment"]);
            exit;
        }
    }
}

// If we get here, there was an error
echo json_encode(['error' => $error ?: "An unknown error occurred"]);
exit;
?> 
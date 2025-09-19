<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

// Handle admin actions
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'bulk_update_status':
                if (isset($_POST['bike_ids']) && isset($_POST['status'])) {
                    $bike_ids = $_POST['bike_ids'];
                    $status = $_POST['status'];
                    
                    $sql = "UPDATE bikes SET status = ? WHERE id IN (" . implode(',', array_fill(0, count($bike_ids), '?')) . ")";
                    $stmt = mysqli_prepare($conn, $sql);
                    $types = 's' . str_repeat('i', count($bike_ids));
                    $params = array_merge([$status], $bike_ids);
                    mysqli_stmt_bind_param($stmt, $types, ...$params);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $success = 'Bike statuses updated successfully';
                    } else {
                        $error = 'Failed to update bike statuses';
                    }
                }
                break;
                
            case 'generate_report':
                $report_type = $_POST['report_type'];
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'];
                
                // Generate report data
                switch ($report_type) {
                    case 'revenue':
                        $sql = "SELECT 
                                DATE(created_at) as date,
                                COUNT(*) as total_bookings,
                                SUM(total_amount) as total_revenue,
                                AVG(total_amount) as average_revenue
                                FROM bookings 
                                WHERE created_at BETWEEN ? AND ?
                                GROUP BY DATE(created_at)
                                ORDER BY date";
                        break;
                        
                    case 'popular_bikes':
                        $sql = "SELECT 
                                b.name as bike_name,
                                COUNT(*) as booking_count,
                                SUM(bk.total_amount) as total_revenue
                                FROM bikes b
                                JOIN bookings bk ON b.id = bk.bike_id
                                WHERE bk.created_at BETWEEN ? AND ?
                                GROUP BY b.id
                                ORDER BY booking_count DESC";
                        break;
                        
                    case 'user_activity':
                        $sql = "SELECT 
                                u.username,
                                COUNT(*) as booking_count,
                                SUM(bk.total_amount) as total_spent
                                FROM users u
                                JOIN bookings bk ON u.id = bk.user_id
                                WHERE bk.created_at BETWEEN ? AND ?
                                GROUP BY u.id
                                ORDER BY booking_count DESC";
                        break;
                }
                
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
                mysqli_stmt_execute($stmt);
                $report_data = mysqli_stmt_get_result($stmt)->fetch_all(MYSQLI_ASSOC);
                
                // Generate CSV file
                $filename = $report_type . '_report_' . date('Y-m-d') . '.csv';
                header('Content-Type: text/csv');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                
                $output = fopen('php://output', 'w');
                if (!empty($report_data)) {
                    fputcsv($output, array_keys($report_data[0]));
                    foreach ($report_data as $row) {
                        fputcsv($output, $row);
                    }
                }
                fclose($output);
                exit;
                
            case 'maintenance_schedule':
                $bike_id = $_POST['bike_id'];
                $maintenance_date = $_POST['maintenance_date'];
                $notes = sanitize_input($_POST['notes']);
                
                $sql = "INSERT INTO maintenance_schedule (bike_id, scheduled_date, notes, status) 
                        VALUES (?, ?, ?, 'scheduled')";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "iss", $bike_id, $maintenance_date, $notes);
                
                if (mysqli_stmt_execute($stmt)) {
                    // Update bike status to maintenance
                    $sql = "UPDATE bikes SET status = 'maintenance' WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $bike_id);
                    mysqli_stmt_execute($stmt);
                    
                    $success = 'Maintenance scheduled successfully';
                } else {
                    $error = 'Failed to schedule maintenance';
                }
                break;
                
            case 'update_pricing':
                $category_id = $_POST['category_id'];
                $hourly_rate = $_POST['hourly_rate'];
                $daily_rate = $_POST['daily_rate'];
                
                $sql = "UPDATE bike_categories SET hourly_rate = ?, daily_rate = ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ddi", $hourly_rate, $daily_rate, $category_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Pricing updated successfully';
                } else {
                    $error = 'Failed to update pricing';
                }
                break;
            
            case 'delete_user':
                $id = (int)$_GET['id'];
                
                // Start transaction
                mysqli_begin_transaction($conn);
                
                try {
                    // Check if user has any bookings
                    $sql = "SELECT COUNT(*) as count FROM bookings WHERE user_id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $row = mysqli_fetch_assoc($result);
                    
                    if ($row['count'] > 0) {
                        throw new Exception('Cannot delete user with existing bookings');
                    }
                    
                    // Delete user's reviews
                    $sql = "DELETE FROM reviews WHERE user_id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);
                    
                    // Delete user's notifications
                    $sql = "DELETE FROM notifications WHERE user_id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);
                    
                    // Delete user's saved bikes
                    $sql = "DELETE FROM saved_bikes WHERE user_id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);
                    
                    // Finally, delete the user
                    $sql = "DELETE FROM users WHERE id = ? AND is_admin = FALSE";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Failed to delete user');
                    }
                    
                    // If everything is successful, commit the transaction
                    mysqli_commit($conn);
                    $_SESSION['success'] = 'User deleted successfully';
                    
                } catch (Exception $e) {
                    // If there's an error, rollback the transaction
                    mysqli_rollback($conn);
                    $_SESSION['error'] = $e->getMessage();
                }
                
                // Redirect back to users page
                header('Location: users.php');
                exit();
                break;
            
            case 'add_bike':
                $name = sanitize_input($_POST['name']);
                $category_id = (int)$_POST['category_id'];
                $description = sanitize_input($_POST['description']);
                $status = 'available';
                
                // Handle image upload
                $image_path = '';
                if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                    $max_size = 2 * 1024 * 1024; // 2MB
                    
                    if (!in_array($_FILES['image']['type'], $allowed_types)) {
                        $_SESSION['error'] = 'Invalid file type. Only JPG, PNG and GIF are allowed.';
                        header('Location: bikes.php');
                        exit();
                    }
                    
                    if ($_FILES['image']['size'] > $max_size) {
                        $_SESSION['error'] = 'File size too large. Maximum size is 2MB.';
                        header('Location: bikes.php');
                        exit();
                    }
                    
                    $upload_dir = '../uploads/bikes/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $filename = uniqid() . '_' . basename($_FILES['image']['name']);
                    $image_path = 'uploads/bikes/' . $filename;
                    
                    if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
                        $_SESSION['error'] = 'Failed to upload image.';
                        header('Location: bikes.php');
                        exit();
                    }
                }
                
                $sql = "INSERT INTO bikes (name, category_id, description, status, image) VALUES (?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "sisss", $name, $category_id, $description, $status, $image_path);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = 'Bike added successfully';
                } else {
                    $_SESSION['error'] = 'Failed to add bike';
                }
                
                header('Location: bikes.php');
                exit();
                break;
            
            case 'edit_bike':
                $id = (int)$_POST['id'];
                $name = sanitize_input($_POST['name']);
                $category_id = (int)$_POST['category_id'];
                $description = sanitize_input($_POST['description']);
                $status = sanitize_input($_POST['status']);
                
                // Validate status
                if (!in_array($status, ['available', 'unavailable'])) {
                    $_SESSION['error'] = 'Invalid status value';
                    header('Location: bikes.php');
                    exit();
                }
                
                // Start transaction
                mysqli_begin_transaction($conn);
                
                try {
                    // Get current bike data
                    $sql = "SELECT image FROM bikes WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $bike = mysqli_fetch_assoc($result);
                    
                    if (!$bike) {
                        throw new Exception('Bike not found');
                    }
                    
                    $image_path = $bike['image'];
                    
                    // Handle new image upload if provided
                    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                        $max_size = 2 * 1024 * 1024; // 2MB
                        
                        if (!in_array($_FILES['image']['type'], $allowed_types)) {
                            throw new Exception('Invalid file type. Only JPG, PNG and GIF are allowed.');
                        }
                        
                        if ($_FILES['image']['size'] > $max_size) {
                            throw new Exception('File size too large. Maximum size is 2MB.');
                        }
                        
                        $upload_dir = '../uploads/bikes/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        // Delete old image if exists
                        if (!empty($bike['image']) && file_exists('../' . $bike['image'])) {
                            unlink('../' . $bike['image']);
                        }
                        
                        $filename = uniqid() . '_' . basename($_FILES['image']['name']);
                        $image_path = 'uploads/bikes/' . $filename;
                        
                        if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
                            throw new Exception('Failed to upload image.');
                        }
                    }
                    
                    // Update bike details
                    $sql = "UPDATE bikes SET name = ?, category_id = ?, description = ?, status = ?, image = ? WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "sisssi", $name, $category_id, $description, $status, $image_path, $id);
                    
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Failed to update bike details');
                    }
                    
                    mysqli_commit($conn);
                    $_SESSION['success'] = 'Bike updated successfully';
                    
                } catch (Exception $e) {
                    mysqli_rollback($conn);
                    $_SESSION['error'] = $e->getMessage();
                }
                
                header('Location: bikes.php');
                exit();
                break;
            
            case 'delete_bike':
                $id = (int)$_GET['id'];
                
                // Start transaction
                mysqli_begin_transaction($conn);
                
                try {
                    // Check if bike has any bookings
                    $sql = "SELECT COUNT(*) as count FROM bookings WHERE bike_id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $row = mysqli_fetch_assoc($result);
                    
                    if ($row['count'] > 0) {
                        throw new Exception('Cannot delete bike with existing bookings');
                    }
                    
                    // Get bike image before deletion
                    $sql = "SELECT image FROM bikes WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $bike = mysqli_fetch_assoc($result);
                    
                    // Delete the bike
                    $sql = "DELETE FROM bikes WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Failed to delete bike');
                    }
                    
                    // Delete bike image if exists
                    if (!empty($bike['image']) && file_exists('../' . $bike['image'])) {
                        unlink('../' . $bike['image']);
                    }
                    
                    // If everything is successful, commit the transaction
                    mysqli_commit($conn);
                    $_SESSION['success'] = 'Bike deleted successfully';
                    
                } catch (Exception $e) {
                    // If there's an error, rollback the transaction
                    mysqli_rollback($conn);
                    $_SESSION['error'] = $e->getMessage();
                }
                
                header('Location: bikes.php');
                exit();
                break;
            
            case 'add_category':
                $name = $_POST['name'];
                $description = $_POST['description'];
                
                $sql = "INSERT INTO bike_categories (name, description) VALUES (?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ss", $name, $description);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = 'Category added successfully';
                } else {
                    $_SESSION['error'] = 'Failed to add category';
                }
                
                header('Location: categories.php');
                exit();
                break;
            
            case 'edit_category':
                $id = $_POST['id'];
                $name = $_POST['name'];
                $description = $_POST['description'];
                
                $sql = "UPDATE bike_categories SET name = ?, description = ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ssi", $name, $description, $id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = 'Category updated successfully';
                } else {
                    $_SESSION['error'] = 'Failed to update category';
                }
                
                header('Location: categories.php');
                exit();
                break;
            
            case 'delete_category':
                $id = (int)$_GET['id'];
                
                // Check if category has any bikes
                $sql = "SELECT COUNT(*) as count FROM bikes WHERE category_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $row = mysqli_fetch_assoc($result);
                
                if ($row['count'] > 0) {
                    $_SESSION['error'] = 'Cannot delete category with associated bikes';
                } else {
                    $sql = "DELETE FROM bike_categories WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $_SESSION['success'] = 'Category deleted successfully';
                    } else {
                        $_SESSION['error'] = 'Failed to delete category';
                    }
                }
                
                header('Location: categories.php');
                exit();
                break;
            
            case 'update_booking_status':
                $booking_id = $_POST['booking_id'];
                $status = $_POST['status'];
                
                $sql = "UPDATE bookings SET status = ? WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "si", $status, $booking_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = 'Booking status updated successfully';
                } else {
                    $_SESSION['error'] = 'Failed to update booking status';
                }
                
                header('Location: bookings.php');
                exit();
                break;
            
            case 'upload_bike_image':
                $bike_id = $_POST['bike_id'];
                
                // Handle image upload
                if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                    $upload_dir = '../uploads/bikes/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    // Get current bike details
                    $sql = "SELECT image FROM bikes WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $bike_id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $bike = mysqli_fetch_assoc($result);
                    
                    // Delete old image if exists
                    if (!empty($bike['image']) && file_exists('../' . $bike['image'])) {
                        unlink('../' . $bike['image']);
                    }
                    
                    $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                    $new_filename = uniqid() . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                        $image = 'uploads/bikes/' . $new_filename;
                        
                        // Update bike image in database
                        $sql = "UPDATE bikes SET image = ? WHERE id = ?";
                        $stmt = mysqli_prepare($conn, $sql);
                        mysqli_stmt_bind_param($stmt, "si", $image, $bike_id);
                        
                        if (mysqli_stmt_execute($stmt)) {
                            $_SESSION['success'] = 'Bike image uploaded successfully';
                        } else {
                            $_SESSION['error'] = 'Failed to update bike image in database';
                        }
                    } else {
                        $_SESSION['error'] = 'Failed to upload image';
                    }
                } else {
                    $_SESSION['error'] = 'No image selected or upload error';
                }
                
                header('Location: upload_bike_image.php');
                exit();
                break;
            
            case 'update_bike_image':
                $bike_id = $_POST['bike_id'];
                
                // Handle image upload
                if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                    $upload_dir = '../uploads/bikes/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    // Validate file type
                    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                    $file_type = $_FILES['image']['type'];
                    if (!in_array($file_type, $allowed_types)) {
                        $_SESSION['error'] = 'Invalid file type. Only JPG, PNG and GIF are allowed.';
                        header('Location: manage_bike_images.php');
                        exit();
                    }
                    
                    // Validate file size (2MB max)
                    if ($_FILES['image']['size'] > 2 * 1024 * 1024) {
                        $_SESSION['error'] = 'File size too large. Maximum size is 2MB.';
                        header('Location: manage_bike_images.php');
                        exit();
                    }
                    
                    // Get current bike details
                    $sql = "SELECT image FROM bikes WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $bike_id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $bike = mysqli_fetch_assoc($result);
                    
                    // Delete old image if exists
                    if (!empty($bike['image']) && file_exists('../' . $bike['image'])) {
                        unlink('../' . $bike['image']);
                    }
                    
                    $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                    $new_filename = uniqid() . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                        $image = 'uploads/bikes/' . $new_filename;
                        
                        // Update bike image in database
                        $sql = "UPDATE bikes SET image = ? WHERE id = ?";
                        $stmt = mysqli_prepare($conn, $sql);
                        mysqli_stmt_bind_param($stmt, "si", $image, $bike_id);
                        
                        if (mysqli_stmt_execute($stmt)) {
                            $_SESSION['success'] = 'Bike image updated successfully';
                        } else {
                            $_SESSION['error'] = 'Failed to update bike image in database';
                        }
                    } else {
                        $_SESSION['error'] = 'Failed to upload image';
                    }
                } else {
                    $_SESSION['error'] = 'No image selected or upload error';
                }
                
                header('Location: manage_bike_images.php');
                exit();
                break;
        }
    }
}

// Get all bikes
$sql = "SELECT b.*, c.name as category_name 
        FROM bikes b 
        JOIN bike_categories c ON b.category_id = c.id 
        ORDER BY b.name";
$result = mysqli_query($conn, $sql);
$bikes = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Get all categories
$sql = "SELECT * FROM bike_categories ORDER BY name";
$result = mysqli_query($conn, $sql);
$categories = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Get maintenance schedule
$sql = "SELECT m.*, b.name as bike_name 
        FROM maintenance_schedule m 
        JOIN bikes b ON m.bike_id = b.id 
        WHERE m.status = 'scheduled' 
        ORDER BY m.scheduled_date";
$result = mysqli_query($conn, $sql);
$maintenance_schedule = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Actions - Bike Rental System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .action-section {
            background: var(--white);
            padding: 2rem;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }
        
        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .action-card {
            background: var(--light-gray);
            padding: 1.5rem;
            border-radius: 10px;
        }
        
        .success-message {
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .error-message {
            color: #dc3545;
            margin-bottom: 1rem;
        }
        
        .maintenance-list {
            margin-top: 1rem;
        }
        
        .maintenance-item {
            background: var(--light-gray);
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <h2>Admin Panel</h2>
            <nav>
                <ul>
                    <li><a href="index.php">Dashboard</a></li>
                    <li><a href="bikes.php">Manage Bikes</a></li>
                    <li><a href="bookings.php">Manage Bookings</a></li>
                    <li><a href="users.php">Manage Users</a></li>
                    <li><a href="categories.php">Manage Categories</a></li>
                    <li><a href="actions.php">Admin Actions</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <h1>Admin Actions</h1>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="success-message"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="error-message"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="action-grid">
                <!-- Bulk Bike Status Update -->
                <div class="action-section">
                    <h2>Bulk Bike Status Update</h2>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="bulk_update_status">
                        
                        <div class="form-group">
                            <label>Select Bikes</label>
                            <?php foreach($bikes as $bike): ?>
                                <div>
                                    <input type="checkbox" name="bike_ids[]" value="<?php echo $bike['id']; ?>">
                                    <?php echo htmlspecialchars($bike['name']); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="status">New Status</label>
                            <select id="status" name="status" class="form-control" required>
                                <option value="available">Available</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="rented">Rented</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </form>
                </div>
                
                <!-- Generate Reports -->
                <div class="action-section">
                    <h2>Generate Reports</h2>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="generate_report">
                        
                        <div class="form-group">
                            <label for="report_type">Report Type</label>
                            <select id="report_type" name="report_type" class="form-control" required>
                                <option value="revenue">Revenue Report</option>
                                <option value="popular_bikes">Popular Bikes</option>
                                <option value="user_activity">User Activity</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="start_date">Start Date</label>
                            <input type="date" id="start_date" name="start_date" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="end_date">End Date</label>
                            <input type="date" id="end_date" name="end_date" class="form-control" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Generate Report</button>
                    </form>
                </div>
                
                <!-- Schedule Maintenance -->
                <div class="action-section">
                    <h2>Schedule Maintenance</h2>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="maintenance_schedule">
                        
                        <div class="form-group">
                            <label for="bike_id">Select Bike</label>
                            <select id="bike_id" name="bike_id" class="form-control" required>
                                <?php foreach($bikes as $bike): ?>
                                    <option value="<?php echo $bike['id']; ?>">
                                        <?php echo htmlspecialchars($bike['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="maintenance_date">Maintenance Date</label>
                            <input type="datetime-local" id="maintenance_date" name="maintenance_date" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <textarea id="notes" name="notes" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Schedule Maintenance</button>
                    </form>
                </div>
                
                <!-- Update Pricing -->
                <div class="action-section">
                    <h2>Update Category Pricing</h2>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_pricing">
                        
                        <div class="form-group">
                            <label for="category_id">Select Category</label>
                            <select id="category_id" name="category_id" class="form-control" required>
                                <?php foreach($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="hourly_rate">Hourly Rate ($)</label>
                            <input type="number" id="hourly_rate" name="hourly_rate" class="form-control" step="0.01" min="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="daily_rate">Daily Rate ($)</label>
                            <input type="number" id="daily_rate" name="daily_rate" class="form-control" step="0.01" min="0" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Update Pricing</button>
                    </form>
                </div>
            </div>
            
            <!-- Maintenance Schedule -->
            <div class="action-section">
                <h2>Upcoming Maintenance</h2>
                <div class="maintenance-list">
                    <?php if (empty($maintenance_schedule)): ?>
                        <p>No maintenance scheduled.</p>
                    <?php else: ?>
                        <?php foreach($maintenance_schedule as $maintenance): ?>
                            <div class="maintenance-item">
                                <h3><?php echo htmlspecialchars($maintenance['bike_name']); ?></h3>
                                <p><strong>Date:</strong> <?php echo date('M d, Y H:i', strtotime($maintenance['scheduled_date'])); ?></p>
                                <p><strong>Notes:</strong> <?php echo htmlspecialchars($maintenance['notes']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add any JavaScript functionality here
    </script>
</body>
</html> 
<?php
require_once 'auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

// Get all bikes with their categories
$sql = "SELECT b.*, c.name as category_name 
        FROM bikes b 
        LEFT JOIN bike_categories c ON b.category_id = c.id 
        ORDER BY b.name";
$result = mysqli_query($conn, $sql);
$bikes = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bike Images - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: #343a40;
            color: white;
            padding: 20px;
        }
        .sidebar a {
            color: white;
            text-decoration: none;
            display: block;
            padding: 10px;
            margin: 5px 0;
        }
        .sidebar a:hover {
            background: #495057;
        }
        .main-content {
            padding: 20px;
        }
        .bike-card {
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
        }
        .bike-image {
            width: 200px;
            height: 200px;
            object-fit: cover;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .bike-image-preview {
            width: 200px;
            height: 200px;
            object-fit: cover;
            border-radius: 5px;
            margin-top: 10px;
            display: none;
        }
        .bike-info {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar">
                <h3 class="mb-4">Admin Panel</h3>
                <a href="index.php">Dashboard</a>
                <a href="bikes.php">Manage Bikes</a>
                <a href="bookings.php">Manage Bookings</a>
                <a href="users.php">Manage Users</a>
                <a href="categories.php">Manage Categories</a>
                <a href="../logout.php">Logout</a>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Manage Bike Images</h2>
                    <a href="bikes.php" class="btn btn-secondary">Back to Bikes</a>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php 
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php 
                        echo $_SESSION['error'];
                        unset($_SESSION['error']);
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <?php foreach ($bikes as $bike): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="bike-card">
                            <div class="bike-info">
                                <h5><?php echo htmlspecialchars($bike['name']); ?></h5>
                                <p class="text-muted">Category: <?php echo htmlspecialchars($bike['category_name'] ?? 'Uncategorized'); ?></p>
                            </div>
                            
                            <div class="current-image mb-3">
                                <label class="form-label">Current Image:</label>
                                <?php if (!empty($bike['image'])): ?>
                                    <img src="../<?php echo htmlspecialchars($bike['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($bike['name']); ?>" 
                                         class="bike-image">
                                <?php else: ?>
                                    <img src="../assets/images/placeholder.jpg" 
                                         alt="No image" 
                                         class="bike-image">
                                <?php endif; ?>
                            </div>

                            <form action="actions.php" method="POST" enctype="multipart/form-data" class="update-image-form">
                                <input type="hidden" name="action" value="update_bike_image">
                                <input type="hidden" name="bike_id" value="<?php echo $bike['id']; ?>">
                                
                                <div class="mb-3">
                                    <label for="image_<?php echo $bike['id']; ?>" class="form-label">New Image:</label>
                                    <input type="file" class="form-control" 
                                           id="image_<?php echo $bike['id']; ?>" 
                                           name="image" 
                                           accept="image/*"
                                           onchange="previewImage(this, 'preview_<?php echo $bike['id']; ?>')">
                                    <small class="text-muted">Recommended size: 800x600 pixels. Max file size: 2MB</small>
                                </div>

                                <div class="image-preview mb-3">
                                    <img id="preview_<?php echo $bike['id']; ?>" 
                                         class="bike-image-preview" 
                                         alt="Preview">
                                </div>

                                <button type="submit" class="btn btn-primary">Update Image</button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewImage(input, previewId) {
            const preview = document.getElementById(previewId);
            preview.style.display = 'none';
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html> 
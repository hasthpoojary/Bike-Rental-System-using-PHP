<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Get featured bikes
$stmt = $conn->prepare("SELECT b.*, c.name as category_name 
                       FROM bikes b 
                       JOIN categories c ON b.category_id = c.id 
                       WHERE b.status = 'available' 
                       ORDER BY b.id DESC LIMIT 6");
$stmt->execute();
$featured_bikes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bike Rental System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="header">
        <nav class="navbar">
            <a href="index.php" class="logo">BikeRental</a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="bikes.php">Bikes</a></li>
                <?php if (is_logged_in()): ?>
                    <li><a href="profile.php">My Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <section class="hero">
        <h1 class="hero-title">Rent Your Perfect Ride</h1>
        <p class="hero-text">Choose from our wide selection of high-quality bikes for your next adventure</p>
        <a href="bikes.php" class="btn btn-primary">Browse Bikes</a>
    </section>

    <section class="features">
        <div class="grid grid-3">
            <div class="feature-card">
                <i class="fas fa-bicycle feature-icon"></i>
                <h3>Quality Bikes</h3>
                <p>Well-maintained bikes for every type of rider</p>
            </div>
            <div class="feature-card">
                <i class="fas fa-map-marker-alt feature-icon"></i>
                <h3>Multiple Locations</h3>
                <p>Pick up and drop off at convenient locations</p>
            </div>
            <div class="feature-card">
                <i class="fas fa-clock feature-icon"></i>
                <h3>Flexible Rental</h3>
                <p>Rent by hour or day, whatever suits your needs</p>
            </div>
        </div>
    </section>

    <section class="featured-bikes">
        <div class="container">
            <h2 class="section-title">Featured Bikes</h2>
            <div class="grid grid-3">
                <?php foreach ($featured_bikes as $bike): ?>
                <div class="card animate-fade-in">
                    <img src="<?php echo htmlspecialchars($bike['image']); ?>" alt="<?php echo htmlspecialchars($bike['name']); ?>" class="card-img">
                    <div class="card-body">
                        <h3 class="card-title"><?php echo htmlspecialchars($bike['name']); ?></h3>
                        <p class="card-text"><?php echo htmlspecialchars($bike['category_name']); ?></p>
                        <div class="card-details">
                            <p><i class="fas fa-tachometer-alt"></i> <?php echo number_format($bike['mileage'], 1); ?> km</p>
                            <p><i class="fas fa-star"></i> <?php echo ucfirst($bike['condition_rating']); ?></p>
                        </div>
                        <div class="card-price">
                            <p><strong>Hourly:</strong> $<?php echo number_format($bike['hourly_rate'], 2); ?></p>
                            <p><strong>Daily:</strong> $<?php echo number_format($bike['daily_rate'], 2); ?></p>
                        </div>
                        <a href="book.php?id=<?php echo $bike['id']; ?>" class="btn btn-primary">Book Now</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="cta">
        <div class="container">
            <h2>Ready to Ride?</h2>
            <p>Join our community of bike enthusiasts today</p>
            <?php if (!is_logged_in()): ?>
            <a href="register.php" class="btn btn-primary">Get Started</a>
            <?php else: ?>
            <a href="bikes.php" class="btn btn-primary">Browse Bikes</a>
            <?php endif; ?>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="grid grid-4">
                <div class="footer-section">
                    <h3>BikeRental</h3>
                    <p>Your trusted partner for bike rentals</p>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="bikes.php">Bikes</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Contact Us</h3>
                    <p><i class="fas fa-phone"></i> (123) 456-7890</p>
                    <p><i class="fas fa-envelope"></i> info@bikerental.com</p>
                </div>
                <div class="footer-section">
                    <h3>Follow Us</h3>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> BikeRental. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html> 
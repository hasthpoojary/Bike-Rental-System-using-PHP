-- Create database
CREATE DATABASE IF NOT EXISTS bike_rental;
USE bike_rental;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_admin BOOLEAN DEFAULT FALSE
);

-- Bike categories table
CREATE TABLE IF NOT EXISTS bike_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    hourly_rate DECIMAL(10,2) NOT NULL,
    daily_rate DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bikes table
CREATE TABLE IF NOT EXISTS bikes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    status ENUM('available', 'rented', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES bike_categories(id)
);

-- Payment methods table
CREATE TABLE IF NOT EXISTS payment_methods (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    bike_id INT,
    pickup_location VARCHAR(100) NOT NULL,
    dropoff_location VARCHAR(100) NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    duration_hours DECIMAL(10,2) NOT NULL,
    duration_days INT NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    payment_method_id INT,
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    payment_id VARCHAR(100),
    payment_date TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (bike_id) REFERENCES bikes(id),
    FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id)
);

-- Insert default admin user
INSERT INTO users (username, email, password, full_name, is_admin) 
VALUES ('admin', 'admin@gmail.com', 'admin', 'System Admin', TRUE);

-- Insert sample bike categories
INSERT INTO bike_categories (name, description, hourly_rate, daily_rate) VALUES
('Mountain Bike', 'Perfect for off-road adventures', 5.00, 40.00),
('Road Bike', 'Ideal for city commuting', 4.00, 35.00),
('Electric Bike', 'Powered assistance for longer rides', 7.00, 60.00),
('Kids Bike', 'Safe and fun for children', 3.00, 25.00);

-- Insert sample bikes
INSERT INTO bikes (category_id, name, description, image) VALUES
(1, 'Mountain Pro X1', 'Professional grade mountain bike', 'assets/images/bikes/mountain1.jpg'),
(1, 'Mountain Pro X2', 'Advanced mountain bike', 'assets/images/bikes/mountain2.jpg'),
(2, 'City Cruiser', 'Comfortable city bike', 'assets/images/bikes/city1.jpg'),
(2, 'Speed Master', 'Fast road bike', 'assets/images/bikes/road1.jpg'),
(3, 'E-Bike Deluxe', 'Premium electric bike', 'assets/images/bikes/electric1.jpg'),
(3, 'E-Bike Sport', 'Sport electric bike', 'assets/images/bikes/electric2.jpg'),
(4, 'Kids Explorer', 'Safe kids bike', 'assets/images/bikes/kids1.jpg'),
(4, 'Kids Adventure', 'Fun kids bike', 'assets/images/bikes/kids2.jpg');

-- Insert default payment methods
INSERT INTO payment_methods (name, description, is_active) VALUES
('Cash', 'Pay in cash when picking up the bike', TRUE),
('PayPal', 'Pay securely using PayPal or UPI ID', TRUE),
('Bank Transfer', 'Direct bank transfer', TRUE);

-- Add payment_method_id column to bookings table if it doesn't exist
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS payment_method_id INT,
ADD FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id);

-- Add payment_id column to bookings table if it doesn't exist
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS payment_id VARCHAR(255);

-- Add payment_status column to bookings table if it doesn't exist
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS payment_status ENUM('pending', 'completed', 'failed') DEFAULT 'pending';

-- Add payment_date column to bookings table if it doesn't exist
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS payment_date DATETIME; 
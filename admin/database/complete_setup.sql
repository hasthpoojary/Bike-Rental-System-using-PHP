-- Drop database if exists and create new one
DROP DATABASE IF EXISTS bike_rental;
CREATE DATABASE bike_rental;
USE bike_rental;

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create bikes table
CREATE TABLE IF NOT EXISTS bikes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    category_id INT,
    description TEXT,
    image VARCHAR(255),
    status ENUM('available', 'rented', 'maintenance') DEFAULT 'available',
    hourly_rate DECIMAL(10,2) NOT NULL,
    daily_rate DECIMAL(10,2) NOT NULL,
    mileage DECIMAL(10,2) DEFAULT 0,
    registration_year INT,
    last_service_date DATE,
    condition_rating ENUM('excellent', 'good', 'fair', 'poor') DEFAULT 'good',
    frame_size VARCHAR(20),
    color VARCHAR(50),
    serial_number VARCHAR(50),
    purchase_date DATE,
    purchase_price DECIMAL(10,2),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Create bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    bike_id INT,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('confirmed', 'confirmed', 'completed', 'cancelled') DEFAULT confirmed,
    pickup_location VARCHAR(255),
    dropoff_location VARCHAR(255),
    duration_hours DECIMAL(10,2),
    duration_days DECIMAL(10,5),
    distance_km DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (bike_id) REFERENCES bikes(id)
);

-- Create maintenance_logs table
CREATE TABLE IF NOT EXISTS maintenance_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    bike_id INT,
    maintenance_date DATE NOT NULL,
    description TEXT NOT NULL,
    cost DECIMAL(10,2),
    technician VARCHAR(100),
    next_service_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bike_id) REFERENCES bikes(id)
);

-- Insert default admin user
INSERT INTO users (username, password, email, role) VALUES 
('admin', '$2y$10$8K1p/a0dR1xqM8K3qX5K3.9Z5X5X5X5X5X5X5X5X5X5X5X5X5X5', 'admin@example.com', 'admin');

-- Insert bike categories
INSERT INTO categories (name, description) VALUES
('Mountain Bikes', 'Durable bikes designed for off-road trails and rough terrain'),
('Road Bikes', 'Lightweight bikes optimized for speed on paved roads'),
('Hybrid Bikes', 'Versatile bikes suitable for both city and light trail riding'),
('Electric Bikes', 'Power-assisted bikes for easier riding and longer distances'),
('Kids Bikes', 'Smaller bikes designed specifically for children');

-- Insert sample bikes
INSERT INTO bikes (name, category_id, description, image, status, hourly_rate, daily_rate, mileage, registration_year, last_service_date, condition_rating, frame_size, color, serial_number, purchase_date, purchase_price) VALUES
-- Mountain Bikes
('Trek Mountain Pro', 1, 'Professional grade mountain bike with full suspension', 'uploads/bikes/trek_mountain_pro.jpg', 'available', 15.00, 75.00, 500.00, 2022, '2023-12-01', 'excellent', 'L', 'Black', 'MTB2022001', '2022-01-15', 1200.00),
('Giant Talon 29er', 1, '29-inch wheels for better trail control', 'uploads/bikes/giant_talon.jpg', 'available', 14.00, 70.00, 350.00, 2023, '2023-11-15', 'excellent', 'M', 'Blue', 'MTB2023002', '2023-02-01', 1100.00),
('Specialized Rockhopper', 1, 'Entry-level mountain bike with great features', 'uploads/bikes/specialized_rockhopper.jpg', 'available', 12.00, 60.00, 200.00, 2023, '2023-12-15', 'good', 'S', 'Green', 'MTB2023003', '2023-03-01', 800.00),

-- Road Bikes
('Giant Road Elite', 2, 'Lightweight carbon frame road bike', 'uploads/bikes/giant_road_elite.jpg', 'available', 12.00, 60.00, 300.00, 2023, '2023-11-15', 'excellent', 'M', 'Red', 'RDB2023001', '2023-02-01', 1500.00),
('Trek Domane AL', 2, 'Aluminum frame road bike with endurance geometry', 'uploads/bikes/trek_domane.jpg', 'available', 11.00, 55.00, 250.00, 2023, '2023-10-01', 'excellent', 'L', 'White', 'RDB2023002', '2023-01-15', 1200.00),
('Cannondale Synapse', 2, 'Comfort-focused road bike with disc brakes', 'uploads/bikes/cannondale_synapse.jpg', 'available', 13.00, 65.00, 180.00, 2023, '2023-12-01', 'excellent', 'M', 'Black', 'RDB2023003', '2023-03-15', 1300.00),

-- Hybrid Bikes
('Specialized Hybrid', 3, 'Comfortable hybrid bike for city commuting', 'uploads/bikes/specialized_hybrid.jpg', 'available', 10.00, 50.00, 200.00, 2022, '2023-10-01', 'good', 'M', 'Blue', 'HYB2022001', '2022-03-15', 800.00),
('Trek FX 3', 3, 'Sport hybrid with lightweight aluminum frame', 'uploads/bikes/trek_fx3.jpg', 'available', 11.00, 55.00, 150.00, 2023, '2023-11-01', 'excellent', 'L', 'Silver', 'HYB2023002', '2023-02-15', 900.00),
('Giant Escape 2', 3, 'Versatile hybrid with disc brakes', 'uploads/bikes/giant_escape.jpg', 'available', 9.00, 45.00, 100.00, 2023, '2023-12-01', 'good', 'M', 'Gray', 'HYB2023003', '2023-01-01', 750.00),

-- Electric Bikes
('Bosch E-Bike', 4, 'Electric bike with 250W motor', 'uploads/bikes/bosch_ebike.jpg', 'available', 20.00, 100.00, 150.00, 2023, '2023-12-15', 'excellent', 'L', 'White', 'ELE2023001', '2023-01-01', 2000.00),
('Trek Powerfly', 4, 'Electric mountain bike with 500W motor', 'uploads/bikes/trek_powerfly.jpg', 'available', 25.00, 125.00, 200.00, 2023, '2023-11-15', 'excellent', 'L', 'Black', 'ELE2023002', '2023-02-01', 2500.00),
('Specialized Turbo', 4, 'Premium electric bike with 350W motor', 'uploads/bikes/specialized_turbo.jpg', 'available', 22.00, 110.00, 180.00, 2023, '2023-12-01', 'excellent', 'M', 'Blue', 'ELE2023003', '2023-03-01', 2200.00),

-- Kids Bikes
('Trek Kids 20"', 5, 'Perfect first bike for children', 'uploads/bikes/trek_kids.jpg', 'available', 5.00, 25.00, 50.00, 2023, '2023-11-01', 'excellent', 'S', 'Green', 'KID2023001', '2023-03-01', 400.00),
('Giant Kids 24"', 5, 'Larger kids bike for older children', 'uploads/bikes/giant_kids.jpg', 'available', 6.00, 30.00, 30.00, 2023, '2023-12-01', 'excellent', 'M', 'Red', 'KID2023002', '2023-02-15', 450.00),
('Specialized Kids 16"', 5, 'Small bike for younger children', 'uploads/bikes/specialized_kids.jpg', 'available', 4.00, 20.00, 20.00, 2023, '2023-11-15', 'excellent', 'XS', 'Blue', 'KID2023003', '2023-01-01', 350.00);

-- Insert sample maintenance logs
INSERT INTO maintenance_logs (bike_id, maintenance_date, description, cost, technician, next_service_date) VALUES
(1, '2023-12-01', 'Regular service and brake adjustment', 50.00, 'John Smith', '2024-03-01'),
(2, '2023-11-15', 'Chain replacement and gear adjustment', 75.00, 'Mike Johnson', '2024-02-15'),
(3, '2023-10-01', 'Tire replacement and general checkup', 40.00, 'Sarah Wilson', '2024-01-01'),
(4, '2023-12-15', 'Battery check and motor service', 100.00, 'David Brown', '2024-03-15'),
(5, '2023-11-01', 'Safety check and adjustment', 30.00, 'Lisa Anderson', '2024-02-01');

-- Create indexes for better performance
CREATE INDEX idx_bikes_status ON bikes(status);
CREATE INDEX idx_bookings_status ON bookings(status);
CREATE INDEX idx_bookings_dates ON bookings(start_time, end_time);
CREATE INDEX idx_maintenance_dates ON maintenance_logs(maintenance_date, next_service_date); 
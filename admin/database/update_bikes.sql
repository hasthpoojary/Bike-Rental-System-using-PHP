-- Add new fields to bikes table
ALTER TABLE bikes
ADD COLUMN mileage DECIMAL(10,2) DEFAULT 0.00,
ADD COLUMN registration_year YEAR,
ADD COLUMN last_service_date DATE,
ADD COLUMN condition_rating ENUM('excellent', 'good', 'fair', 'poor') DEFAULT 'good',
ADD COLUMN frame_size VARCHAR(20),
ADD COLUMN color VARCHAR(50),
ADD COLUMN serial_number VARCHAR(50) UNIQUE,
ADD COLUMN purchase_date DATE,
ADD COLUMN purchase_price DECIMAL(10,2),
ADD COLUMN notes TEXT; 
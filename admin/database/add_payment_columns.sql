USE bike_rental;

-- Add payment-related columns if they don't exist
ALTER TABLE bookings 
ADD COLUMN IF NOT EXISTS payment_method_id INT,
ADD COLUMN IF NOT EXISTS payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
ADD COLUMN IF NOT EXISTS payment_id VARCHAR(100),
ADD COLUMN IF NOT EXISTS payment_date TIMESTAMP NULL,
ADD FOREIGN KEY IF NOT EXISTS (payment_method_id) REFERENCES payment_methods(id); 
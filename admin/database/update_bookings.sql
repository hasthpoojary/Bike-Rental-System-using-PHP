-- Add location and duration tracking to bookings table
ALTER TABLE bookings
ADD COLUMN pickup_location VARCHAR(255) NOT NULL AFTER bike_id,
ADD COLUMN dropoff_location VARCHAR(255) NOT NULL AFTER pickup_location,
ADD COLUMN duration_hours DECIMAL(10,2) NOT NULL AFTER dropoff_location,
ADD COLUMN duration_days INT NOT NULL DEFAULT 0 AFTER duration_hours,
ADD COLUMN distance_km DECIMAL(10,2) DEFAULT NULL AFTER duration_days;

-- Add index for location-based queries
CREATE INDEX idx_pickup_location ON bookings(pickup_location);
CREATE INDEX idx_dropoff_location ON bookings(dropoff_location); 
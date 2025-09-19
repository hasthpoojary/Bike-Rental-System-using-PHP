-- Update admin user with proper password hash
-- Password is 'admin'
UPDATE users 
SET password = '$2y$10$YourNewHashHere'
WHERE email = 'admin@gmail.com';

-- If admin user doesn't exist, create it
INSERT INTO users (username, email, password, full_name, is_admin)
SELECT 'admin', 'admin@gmail.com', '$2y$10$YourNewHashHere', 'System Admin', TRUE
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@gmail.com'); 
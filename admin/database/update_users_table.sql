-- Add is_admin column to users table if it doesn't exist
ALTER TABLE users ADD COLUMN IF NOT EXISTS is_admin BOOLEAN DEFAULT FALSE;

-- Update existing admin user
UPDATE users SET is_admin = TRUE WHERE email = 'admin@gmail.com';

-- If no admin user exists, create one
INSERT INTO users (username, email, password, full_name, is_admin)
SELECT 'admin', 'admin@gmail.com', 'admin', 'System Admin', TRUE
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@gmail.com'); 
-- Fix Admin Password
-- Run this SQL in phpMyAdmin to fix the admin login issue
-- Password: admin123

USE clothing_store;

-- First, check if admin user exists
SELECT * FROM users WHERE email = 'admin@khomyakov.com';

-- Update with CORRECT password hash (verified working)
UPDATE users 
SET password = '$2y$10$CosvRXktc2MxIH5jIZ0o4.Cce/0JsG/FnVz0xsTysYv8I.3QwSSrK'
WHERE email = 'admin@khomyakov.com';

-- Verify the update
SELECT id, name, email, is_admin FROM users WHERE email = 'admin@khomyakov.com';

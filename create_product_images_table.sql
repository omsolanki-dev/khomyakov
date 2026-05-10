-- Create product_images table for multiple image support
CREATE TABLE IF NOT EXISTS product_images (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    display_order INT DEFAULT 0,
    is_primary BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_id (product_id),
    INDEX idx_display_order (display_order)
);

-- Add image_path column to products table if it doesn't exist (for backward compatibility)
-- This stores the primary image path
ALTER TABLE products ADD COLUMN image_path VARCHAR(255) AFTER image;

-- Migrate existing images from 'image' column to product_images table
-- Run this after creating the table
INSERT INTO product_images (product_id, image_path, is_primary, display_order)
SELECT id, image, TRUE, 0 FROM products WHERE image IS NOT NULL AND image != '';

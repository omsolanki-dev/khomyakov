-- Database Performance Indexes (Corrected)
-- Add indexes to optimize query performance
-- Safe to run multiple times (uses IF NOT EXISTS)
-- This file contains only indexes for columns that exist in your schema

-- Orders table indexes
CREATE INDEX IF NOT EXISTS idx_order_user ON orders(user_id);
CREATE INDEX IF NOT EXISTS idx_order_status ON orders(status);
CREATE INDEX IF NOT EXISTS idx_order_user_status ON orders(user_id, status);
CREATE INDEX IF NOT EXISTS idx_order_created ON orders(created_at);
CREATE INDEX IF NOT EXISTS idx_order_payment ON orders(payment_method);

-- Order items table indexes
CREATE INDEX IF NOT EXISTS idx_order_items_order ON order_items(order_id);
CREATE INDEX IF NOT EXISTS idx_order_items_product ON order_items(product_id);

-- Product images table indexes
CREATE INDEX IF NOT EXISTS idx_product_images_product ON product_images(product_id);
CREATE INDEX IF NOT EXISTS idx_product_images_primary ON product_images(is_primary);
CREATE INDEX IF NOT EXISTS idx_product_images_order ON product_images(display_order);

-- Newsletter table indexes
CREATE INDEX IF NOT EXISTS idx_newsletter_email ON newsletter_subscribers(email);
CREATE INDEX IF NOT EXISTS idx_newsletter_status ON newsletter_subscribers(status);

-- Contact messages indexes
CREATE INDEX IF NOT EXISTS idx_contact_status ON contact_messages(status);
CREATE INDEX IF NOT EXISTS idx_contact_created ON contact_messages(created_at);

-- Users table indexes
CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);
CREATE INDEX IF NOT EXISTS idx_users_google_id ON users(google_id);
CREATE INDEX IF NOT EXISTS idx_users_admin ON users(is_admin);

-- Stock history indexes
CREATE INDEX IF NOT EXISTS idx_stock_product ON stock_history(product_id);
CREATE INDEX IF NOT EXISTS idx_stock_created ON stock_history(created_at);
CREATE INDEX IF NOT EXISTS idx_stock_reason ON stock_history(reason);

-- Login attempts indexes (for rate limiter)
CREATE INDEX IF NOT EXISTS idx_login_ip ON login_attempts(ip_address);
CREATE INDEX IF NOT EXISTS idx_login_username ON login_attempts(username);
CREATE INDEX IF NOT EXISTS idx_login_time ON login_attempts(attempt_time);

-- Create Database
CREATE DATABASE IF NOT EXISTS clothing_store;
USE clothing_store;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Products Table
CREATE TABLE IF NOT EXISTS products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    category VARCHAR(100) NOT NULL,
    sku VARCHAR(100) UNIQUE NOT NULL,
    image VARCHAR(255) NOT NULL,
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Cart Table
CREATE TABLE IF NOT EXISTS cart (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    size VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Orders Table
CREATE TABLE IF NOT EXISTS orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    shipping_address VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    zip_code VARCHAR(20) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    status ENUM('pending', 'shipped', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order Items Table
CREATE TABLE IF NOT EXISTS order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    size VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Product Images Table
CREATE TABLE IF NOT EXISTS product_images (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Size Mapping Table
CREATE TABLE IF NOT EXISTS size_mapping (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    size VARCHAR(10) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_product_size (product_id, size)
);

-- Create Indexes
CREATE INDEX idx_user_email ON users(email);
CREATE INDEX idx_product_category ON products(category);
CREATE INDEX idx_cart_user ON cart(user_id);
CREATE INDEX idx_order_user ON orders(user_id);
CREATE INDEX idx_order_status ON orders(status);

-- Insert Sample Admin User (password: admin123)
-- Hash: password_hash('admin123', PASSWORD_BCRYPT)
INSERT INTO users (name, email, password, is_admin) VALUES 
('Khomyakov Admin', 'admin@khomyakov.com', '$2y$10$CosvRXktc2MxIH5jIZ0o4.Cce/0JsG/FnVz0xsTysYv8I.3QwSSrK', TRUE);

-- Insert Sample Products (Prices in Indian Rupees - ₹)
INSERT INTO products (name, description, price, stock, category, sku, image) VALUES
('Classic White T-Shirt', 'Premium quality white cotton t-shirt perfect for everyday wear', 1999, 50, 'T-Shirts', 'TS-001', 'https://via.placeholder.com/300x300?text=White+T-Shirt'),
('Blue Denim Jeans', 'Comfortable and stylish blue denim jeans with perfect fit', 4999, 30, 'Jeans', 'JN-001', 'https://via.placeholder.com/300x300?text=Blue+Jeans'),
('Black Hoodie', 'Warm and cozy black hoodie for cold weather', 3499, 25, 'Hoodies', 'HD-001', 'https://via.placeholder.com/300x300?text=Black+Hoodie'),
('Red Casual Shirt', 'Stylish red casual shirt for any occasion', 2499, 40, 'Shirts', 'SH-001', 'https://via.placeholder.com/300x300?text=Red+Shirt'),
('Black Formal Pants', 'Professional black formal pants for business wear', 5499, 20, 'Pants', 'PT-001', 'https://via.placeholder.com/300x300?text=Black+Pants'),
('Summer Dress', 'Light and breathable summer dress perfect for warm days', 3299, 35, 'Dresses', 'DR-001', 'https://via.placeholder.com/300x300?text=Summer+Dress'),
('Leather Jacket', 'Premium quality black leather jacket for a bold look', 8999, 15, 'Jackets', 'JK-001', 'https://via.placeholder.com/300x300?text=Leather+Jacket'),
('White Sneakers', 'Comfortable white sneakers for everyday activities', 4299, 45, 'Shoes', 'SH-002', 'https://via.placeholder.com/300x300?text=White+Sneakers'),
('Striped Polo Shirt', 'Classic striped polo shirt for casual and semi-formal wear', 2799, 50, 'Shirts', 'SH-003', 'https://via.placeholder.com/300x300?text=Striped+Polo'),
('Cargo Shorts', 'Practical cargo shorts with multiple pockets', 2999, 30, 'Shorts', 'SH-004', 'https://via.placeholder.com/300x300?text=Cargo+Shorts');

-- Insert Sample Size Mapping (XS, S, M, L, XL, XXL)
INSERT INTO size_mapping (product_id, size, stock) VALUES
-- T-Shirts (Product 1)
(1, 'XS', 5), (1, 'S', 10), (1, 'M', 15), (1, 'L', 12), (1, 'XL', 8),
-- Jeans (Product 2)
(2, '28', 5), (2, '30', 8), (2, '32', 10), (2, '34', 5), (2, '36', 2),
-- Hoodie (Product 3)
(3, 'XS', 3), (3, 'S', 5), (3, 'M', 8), (3, 'L', 6), (3, 'XL', 3),
-- Shirts (Product 4)
(4, 'S', 8), (4, 'M', 12), (4, 'L', 15), (4, 'XL', 5),
-- Formal Pants (Product 5)
(5, '30', 3), (5, '32', 5), (5, '34', 7), (5, '36', 5),
-- Dresses (Product 6)
(6, 'XS', 4), (6, 'S', 8), (6, 'M', 12), (6, 'L', 8), (6, 'XL', 3),
-- Leather Jacket (Product 7)
(7, 'XS', 2), (7, 'S', 3), (7, 'M', 5), (7, 'L', 3), (7, 'XL', 2),
-- Sneakers (Product 8)
(8, '6', 5), (8, '7', 8), (8, '8', 10), (8, '9', 12), (8, '10', 10),
-- Polo Shirt (Product 9)
(9, 'S', 10), (9, 'M', 15), (9, 'L', 15), (9, 'XL', 10),
-- Cargo Shorts (Product 10)
(10, 'S', 8), (10, 'M', 10), (10, 'L', 8), (10, 'XL', 4);

-- Insert Sample Product Images
INSERT INTO product_images (product_id, image_path, is_primary) VALUES
(1, 'https://via.placeholder.com/300x300?text=White+T-Shirt', TRUE),
(2, 'https://via.placeholder.com/300x300?text=Blue+Jeans', TRUE),
(3, 'https://via.placeholder.com/300x300?text=Black+Hoodie', TRUE),
(4, 'https://via.placeholder.com/300x300?text=Red+Shirt', TRUE),
(5, 'https://via.placeholder.com/300x300?text=Black+Pants', TRUE),
(6, 'https://via.placeholder.com/300x300?text=Summer+Dress', TRUE),
(7, 'https://via.placeholder.com/300x300?text=Leather+Jacket', TRUE),
(8, 'https://via.placeholder.com/300x300?text=White+Sneakers', TRUE),
(9, 'https://via.placeholder.com/300x300?text=Striped+Polo', TRUE),
(10, 'https://via.placeholder.com/300x300?text=Cargo+Shorts', TRUE);

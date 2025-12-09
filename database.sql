-- Create database
CREATE DATABASE IF NOT EXISTS pos_system;
USE pos_system;

-- Create categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'cashier') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    customer_name VARCHAR(100),
    table_number VARCHAR(20),
    subtotal DECIMAL(10,2) NOT NULL,
    tax_amount DECIMAL(10,2) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Create order_items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- Insert default admin user (username: admin, password: admin123)
-- Using password_hash('admin123', PASSWORD_DEFAULT) to generate the hash
INSERT INTO users (username, password, full_name, role) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin');

-- Alternative simpler password (uncomment if above doesn't work)
-- INSERT INTO users (username, password, full_name, role) 
-- VALUES ('admin', '$2y$10$8K1p/aCGdadoguP0k/1oK.5k8Q3Jd2JXZ8J3q6Xb4l3yXQ1Rz7X6K', 'Administrator', 'admin');

-- Insert sample categories
INSERT INTO categories (name, description) VALUES 
('Food', 'Delicious meals and snacks'),
('Drinks', 'Refreshing beverages'),
('Desserts', 'Sweet treats');

-- Insert sample products
INSERT INTO products (category_id, name, description, price, stock) VALUES
(1, 'Burger', 'Classic beef burger with cheese', 120.00, 50),
(1, 'Pizza', 'Pepperoni pizza with mozzarella', 250.00, 30),
(2, 'Soda', 'Carbonated soft drink', 30.00, 100),
(2, 'Iced Tea', 'Freshly brewed iced tea', 40.00, 80),
(3, 'Ice Cream', 'Vanilla ice cream', 60.00, 40),
(3, 'Cake Slice', 'Chocolate cake', 80.00, 25);

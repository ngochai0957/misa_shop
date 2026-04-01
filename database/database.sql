CREATE DATABASE IF NOT EXISTS misa_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE misa_shop;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NULL,
    phone VARCHAR(20) UNIQUE NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    email VARCHAR(100) NOT NULL UNIQUE,
    google_id VARCHAR(150) UNIQUE NULL,
    avatar VARCHAR(255) NULL,
    gender ENUM('male', 'female', 'other') NULL,
    dob DATE NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    otp_code VARCHAR(10) NULL,
    otp_expires_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS user_addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    receiver_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    full_address TEXT NOT NULL,
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT
);

CREATE TABLE IF NOT EXISTS page_views (
    view_date DATE PRIMARY KEY,
    views INT DEFAULT 1
);


CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending_payment', 'shipping', 'completed', 'cancelled', 'returned') DEFAULT 'pending_payment',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Dữ liệu mẫu ban đầu
INSERT INTO categories (name, description) VALUES 
('Áo thun', 'Các loại áo thun thời trang'),
('Quần Jean', 'Quần Jean nam nữ'),
('Áo khoác', 'Áo khoác mùa đông và mùa hè')
ON DUPLICATE KEY UPDATE name=name;

-- Mật khẩu mặc định là 123456 (được hash bởi bcrypt: '$2y$10$wT/S1H.YV7yPZ/nO5.MvG.qYnZg8GtjSXZ814u1H1Zq2M38lP/o3C')
-- INSERT IGNORE INTO users (username, password, full_name, email, role) VALUES 
-- ('admin', '$2y$10$wT/S1H.YV7yPZ/nO5.MvG.qYnZg8GtjSXZ814u1H1Zq2M38lP/o3C', 'Quản trị viên', 'admin@misashop.com', 'admin');

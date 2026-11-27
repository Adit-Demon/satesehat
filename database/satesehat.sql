CREATE DATABASE IF NOT EXISTS satesehat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE satesehat;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price INT UNSIGNED NOT NULL,
    description TEXT NULL,
    image VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(30) NOT NULL UNIQUE,
    customer_name VARCHAR(100) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    delivery_point VARCHAR(100) NOT NULL,
    delivery_detail VARCHAR(255) NULL,
    payment_method VARCHAR(50) NOT NULL,
    total_amount INT UNSIGNED NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Baru',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    qty INT UNSIGNED NOT NULL,
    unit_price INT UNSIGNED NOT NULL,
    subtotal INT UNSIGNED NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS feedbacks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Diperbarui: hapus tabel lama dan seed data berurut jika dijalankan ulang
SET FOREIGN_KEY_CHECKS = 0;
DELETE FROM order_items;
DELETE FROM feedbacks;
DELETE FROM orders;
DELETE FROM products;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO products (name, price, description, image) VALUES
('Original', 14500, 'Campuran pepaya, melon, semangka, buah naga, dan nanas segar.', 'original.svg'),
('Rujak', 15500, 'Buah segar dengan saus rujak manis-pedas khas SATESEHAT.', 'rujak.svg'),
('Saus Keju', 20500, 'Buah segar dengan saus keju creamy yang gurih dan lezat.', 'saus-keju.svg');

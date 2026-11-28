-- Jalankan SQL ini pada database MySQL/MariaDB yang sudah dibuat oleh provider.
-- Jangan sertakan CREATE DATABASE atau USE bila provider membatasi hak database.

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price INT UNSIGNED NOT NULL,
    description TEXT NULL,
    image VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS app_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin','staff','kasir') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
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
    payment_status VARCHAR(20) NOT NULL DEFAULT 'Belum Dibayar',
    handled_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    idempotency_key VARCHAR(100) NULL,
    UNIQUE KEY uq_orders_idempotency (idempotency_key),
    FOREIGN KEY (handled_by) REFERENCES app_users(id) ON DELETE SET NULL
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

CREATE TABLE IF NOT EXISTS activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    username VARCHAR(50) NULL,
    action VARCHAR(100) NOT NULL,
    entity VARCHAR(50) NULL,
    entity_id VARCHAR(50) NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES app_users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO products (name, price, description, image)
SELECT 'Original', 14500, 'Campuran pepaya, melon, semangka, buah naga, dan nanas segar.', 'original.svg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Original');

INSERT INTO products (name, price, description, image)
SELECT 'Rujak', 15500, 'Buah segar dengan saus rujak manis-pedas khas SATESEHAT.', 'rujak.svg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Rujak');

INSERT INTO products (name, price, description, image)
SELECT 'Saus Keju', 20500, 'Buah segar dengan saus keju creamy yang gurih dan lezat.', 'saus-keju.svg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Saus Keju');

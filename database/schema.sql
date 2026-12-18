-- PaliRoots database schema
-- Import in phpMyAdmin (Import tab) or run:  mysql -u root < database/schema.sql

CREATE DATABASE IF NOT EXISTS paliroots CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE paliroots;

CREATE TABLE IF NOT EXISTS users (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email             VARCHAR(190) NOT NULL UNIQUE,
    password          VARCHAR(255) NOT NULL,
    role              ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    is_verified       TINYINT(1) NOT NULL DEFAULT 0,
    verify_code       VARCHAR(255) NULL,          -- stored hashed
    verify_expires_at DATETIME NULL,
    verify_attempts   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Products added from the admin dashboard (the built-in collection lives in includes/catalog.php)
CREATE TABLE IF NOT EXISTS products (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(190) NOT NULL,
    sku         VARCHAR(64) NULL,
    description TEXT NULL,
    price       DECIMAL(10,2) NOT NULL,
    stock       INT NOT NULL DEFAULT 0,
    status      ENUM('in_stock','low_stock','sold_out') NOT NULL DEFAULT 'in_stock',
    image       VARCHAR(255) NULL,
    images      TEXT NULL,      -- JSON array of image paths
    sizes       TEXT NULL,      -- JSON array, e.g. ["S","M","L"]
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number   VARCHAR(32) NOT NULL UNIQUE,
    user_id        INT UNSIGNED NULL,
    email          VARCHAR(190) NOT NULL,
    first_name     VARCHAR(100) NOT NULL,
    last_name      VARCHAR(100) NOT NULL,
    phone          VARCHAR(40)  NULL,
    address        VARCHAR(255) NOT NULL,
    apartment      VARCHAR(255) NULL,
    city           VARCHAR(100) NOT NULL,
    postal_code    VARCHAR(20)  NOT NULL,
    country        VARCHAR(2)   NOT NULL,
    payment_method ENUM('card','paypal','cod') NOT NULL,
    promo_code     VARCHAR(32)  NULL,
    subtotal       DECIMAL(10,2) NOT NULL,
    discount       DECIMAL(10,2) NOT NULL DEFAULT 0,
    shipping       DECIMAL(10,2) NOT NULL,
    total          DECIMAL(10,2) NOT NULL,
    status         ENUM('pending','processing','shipped','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_orders_email (email),
    KEY idx_orders_user (user_id),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id     INT UNSIGNED NOT NULL,
    product_id   INT UNSIGNED NULL,      -- set for admin (database) products
    catalog_id   VARCHAR(64)  NULL,      -- set for built-in catalog products
    product_name VARCHAR(190) NOT NULL,
    product_sku  VARCHAR(64)  NULL,
    image        VARCHAR(255) NULL,
    size         VARCHAR(20)  NULL,
    color        VARCHAR(40)  NULL,
    quantity     INT UNSIGNED NOT NULL,
    price        DECIMAL(10,2) NOT NULL,
    subtotal     DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_items_order   FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customers (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(190) NOT NULL UNIQUE,
    first_name   VARCHAR(100) NULL,
    last_name    VARCHAR(100) NULL,
    phone        VARCHAR(40)  NULL,
    total_orders INT UNSIGNED NOT NULL DEFAULT 0,
    total_spent  DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
-- Smart P2P Rental Marketplace - Database Schema
-- =========================================================

CREATE DATABASE IF NOT EXISTS rental_marketplace CHARACTER
SET
    utf8mb4 COLLATE utf8mb4_unicode_ci;

USE rental_marketplace;

-- ---------------------------------------------------------
-- USERS
-- ---------------------------------------------------------
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(191) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    is_banned TINYINT (1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- ITEMS
-- ---------------------------------------------------------
CREATE TABLE items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    category VARCHAR(80) NOT NULL,
    keywords VARCHAR(255) DEFAULT NULL,
    daily_price DECIMAL(10, 2) NOT NULL,
    discount_percentage DECIMAL(5, 2) NOT NULL DEFAULT 0,
    damage_cost DECIMAL(10, 2) NOT NULL DEFAULT 0,
    image_path VARCHAR(255) DEFAULT NULL,
    status ENUM(
        'available',
        'rented',
        'unavailable'
    ) NOT NULL DEFAULT 'available',
    is_verified TINYINT (1) NOT NULL DEFAULT 0,
    is_removed TINYINT (1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_items_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE CASCADE,
    INDEX idx_category (category),
    INDEX idx_status (status),
    FULLTEXT INDEX idx_search (title, keywords)
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- RENTAL REQUESTS
-- ---------------------------------------------------------
CREATE TABLE rental_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    requester_id INT UNSIGNED NOT NULL,
    owner_id INT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM(
        'pending',
        'accepted',
        'completed',
        'rejected'
    ) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_req_item FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE,
    CONSTRAINT fk_req_requester FOREIGN KEY (requester_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_req_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE CASCADE,
    INDEX idx_status (status)
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- ITEM IMAGES (multi-image gallery support)
-- ---------------------------------------------------------
CREATE TABLE item_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_img_item FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE,
    INDEX idx_item_sort (item_id, sort_order)
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- REVIEWS
-- ---------------------------------------------------------
CREATE TABLE reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    reviewer_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rev_item FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE,
    CONSTRAINT fk_rev_user FOREIGN KEY (reviewer_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Seed an admin account (password: Admin@123 -- CHANGE AFTER FIRST LOGIN)
-- Hash below corresponds to "Admin@123" using PHP password_hash (bcrypt).
-- Generate your own with: php -r "echo password_hash('Admin@123', PASSWORD_DEFAULT);"
-- ---------------------------------------------------------
-- INSERT INTO users (email, password_hash, name, role) VALUES
-- ('admin@example.com', '$2y$10$REPLACE_WITH_REAL_HASH', 'Site Admin', 'admin');
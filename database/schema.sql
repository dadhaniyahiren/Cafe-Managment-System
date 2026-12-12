-- Cafe Management System Database Schema
-- MySQL 8.0+ Compatible

CREATE DATABASE IF NOT EXISTS `cafe_management` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cafe_management`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) UNIQUE NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `email` VARCHAR(100) UNIQUE NOT NULL,
  `role` ENUM('admin', 'staff', 'customer') NOT NULL DEFAULT 'customer',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `remember_token` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_username` (`username`),
  INDEX `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Customers Table
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(15) UNIQUE NOT NULL,
  `email` VARCHAR(100) NULL,
  `address` TEXT NULL,
  `member_since` DATE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_customers_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Employees Table
CREATE TABLE IF NOT EXISTS `employees` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `name` VARCHAR(100) NOT NULL,
  `role` VARCHAR(50) NOT NULL,
  `salary` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `phone` VARCHAR(15) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `joining_date` DATE NOT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_employees_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Menu Table
CREATE TABLE IF NOT EXISTS `menu` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `description` TEXT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `image_url` VARCHAR(255) NULL,
  `is_available` BOOLEAN NOT NULL DEFAULT TRUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_menu_category` (`category`),
  INDEX `idx_menu_availability` (`is_available`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tables Table
CREATE TABLE IF NOT EXISTS `tables` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `table_number` VARCHAR(20) UNIQUE NOT NULL,
  `capacity` INT NOT NULL DEFAULT 2,
  `location` VARCHAR(50) NOT NULL DEFAULT 'Indoor',
  `status` ENUM('available', 'occupied', 'reserved', 'cleaning') NOT NULL DEFAULT 'available',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_tables_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Orders Table
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_number` VARCHAR(50) UNIQUE NOT NULL,
  `customer_id` INT NULL,
  `table_id` INT NULL,
  `order_type` ENUM('dine_in', 'takeaway') NOT NULL DEFAULT 'dine_in',
  `user_id` INT NOT NULL, -- User/Staff who recorded it, or Customer's user_id
  `status` ENUM('pending', 'preparing', 'served', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `gst_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `grand_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  FOREIGN KEY (`table_id`) REFERENCES `tables` (`id`) ON DELETE SET NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  INDEX `idx_orders_status` (`status`),
  INDEX `idx_orders_number` (`order_number`),
  INDEX `idx_orders_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Order Items Table
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `menu_item_id` INT NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `price` DECIMAL(10,2) NOT NULL,
  `notes` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`menu_item_id`) REFERENCES `menu` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Payments Table
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `payment_method` ENUM('cash', 'card', 'razorpay', 'upi') NOT NULL DEFAULT 'cash',
  `payment_status` ENUM('pending', 'completed', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
  `transaction_id` VARCHAR(100) NULL,
  `razorpay_order_id` VARCHAR(100) NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  INDEX `idx_payments_status` (`payment_status`),
  INDEX `idx_payments_txn` (`transaction_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Settings Table
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT PRIMARY KEY DEFAULT 1,
  `cafe_name` VARCHAR(100) NOT NULL DEFAULT 'CORNER',
  `cafe_email` VARCHAR(100) NOT NULL DEFAULT 'contact@cornercafe.example',
  `cafe_phone` VARCHAR(15) NOT NULL DEFAULT '0000000000',
  `cafe_address` TEXT NOT NULL,
  `gst_percentage` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
  `logo_path` VARCHAR(255) NULL,
  `razorpay_key_id` VARCHAR(100) NULL,
  `razorpay_key_secret` VARCHAR(100) NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- SEED DATA
-- ==========================================

-- Insert Default Cafe Settings (Configure Razorpay keys via Admin Settings or environment)
INSERT INTO `settings` (`id`, `cafe_name`, `cafe_email`, `cafe_phone`, `cafe_address`, `gst_percentage`, `currency`, `logo_path`, `razorpay_key_id`, `razorpay_key_secret`)
VALUES (1, 'CORNER', 'contact@cornercafe.example', '0000000000', '123 Cafe Street, City', 5.00, 'INR', NULL, NULL, NULL)
ON DUPLICATE KEY UPDATE `cafe_name`=VALUES(`cafe_name`);

-- Insert Default Users
-- Run install.php or fix_passwords.php to generate secure bcrypt hashes for your local setup.
INSERT INTO `users` (`id`, `username`, `password_hash`, `email`, `role`, `status`)
VALUES 
(1, 'admin@cornercafe.example', '$2y$10$REPLACE_WITH_GENERATED_BCRYPT_HASH_000000000000000000', 'admin@cornercafe.example', 'admin', 'active'),
(2, 'staff@cornercafe.example', '$2y$10$REPLACE_WITH_GENERATED_BCRYPT_HASH_000000000000000000', 'staff@cornercafe.example', 'staff', 'active')
ON DUPLICATE KEY UPDATE `username`=VALUES(`username`), `email`=VALUES(`email`), `password_hash`=VALUES(`password_hash`);

-- Insert Default Employees
INSERT INTO `employees` (`user_id`, `name`, `role`, `salary`, `phone`, `email`, `joining_date`, `status`)
VALUES 
(1, 'Alice Manager', 'Manager', 45000.00, '9999999991', 'admin@cornercafe.example', '2026-01-01', 'active'),
(2, 'Bob Barista', 'Barista', 25000.00, '9999999992', 'staff@cornercafe.example', '2026-02-15', 'active')
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`), `email`=VALUES(`email`);

-- Insert Default Tables
INSERT INTO `tables` (`table_number`, `capacity`, `location`, `status`)
VALUES 
('T1', 2, 'Indoor', 'available'),
('T2', 4, 'Indoor', 'available'),
('T3', 4, 'Indoor', 'available'),
('T4', 6, 'Outdoor', 'available'),
('T5', 2, 'Outdoor', 'available'),
('T6', 4, 'Rooftop', 'available'),
('T7', 6, 'Rooftop', 'available')
ON DUPLICATE KEY UPDATE `table_number`=VALUES(`table_number`);

-- Insert Default Menu Items
INSERT INTO `menu` (`name`, `category`, `description`, `price`, `is_available`)
VALUES 
('Espresso', 'Beverages', 'Rich and bold double shot of espresso.', 120.00, TRUE),
('Cappuccino', 'Beverages', 'Espresso with steamed milk and thick layer of foam.', 150.00, TRUE),
('Cafe Latte', 'Beverages', 'Mild espresso with steamed milk.', 160.00, TRUE),
('Iced Americano', 'Beverages', 'Double espresso shot over ice with water.', 130.00, TRUE),
('Chocolate Croissant', 'Desserts', 'Flaky pastry filled with dark chocolate.', 90.00, TRUE),
('Blueberry Cheesecake', 'Desserts', 'Creamy cheesecake topped with blueberry compote.', 180.00, TRUE),
('Club Sandwich', 'Snacks', 'Toasted bread with lettuce, tomato, cheese, and grilled veggies.', 140.00, TRUE),
('French Fries', 'Snacks', 'Crispy golden fries served with garlic aioli.', 100.00, TRUE),
('Margherita Pizza', 'Main Course', 'Classic pizza topped with fresh mozzarella and basil.', 250.00, TRUE),
('Penne Arrabbiata', 'Main Course', 'Pasta in a spicy red tomato sauce with olives and capers.', 220.00, TRUE)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

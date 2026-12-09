-- =====================================================================
-- Ishan Kirana — General Store Management and Online Ordering System
-- Database Schema and Initial Seed Data
-- Target Database: MySQL 8.0+ / MariaDB 10.4+
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `ishan_kirana` 
    DEFAULT CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE `ishan_kirana`;

-- 1. Users Table (Customer & Admin roles)
DROP TABLE IF EXISTS `feedback`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `carts`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `offers`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `phone` VARCHAR(20) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `address` TEXT NULL,
    `city` VARCHAR(50) DEFAULT 'Lucknow',
    `pincode` VARCHAR(10) DEFAULT '226001',
    `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Categories Table
CREATE TABLE `categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category_name` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `icon` VARCHAR(50) DEFAULT 'bi-basket',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Products Table
CREATE TABLE `products` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT UNSIGNED NOT NULL,
    `product_name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `price` DECIMAL(10, 2) NOT NULL CHECK (`price` >= 0),
    `stock_quantity` INT NOT NULL DEFAULT 0 CHECK (`stock_quantity` >= 0),
    `min_stock_threshold` INT NOT NULL DEFAULT 10,
    `image` VARCHAR(255) DEFAULT 'default-product.svg',
    `unit` VARCHAR(50) NOT NULL DEFAULT '1 kg',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX `idx_products_cat` (`category_id`),
    INDEX `idx_products_active` (`is_active`),
    INDEX `idx_products_name` (`product_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Shopping Carts Table
CREATE TABLE `carts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Cart Items Table
CREATE TABLE `cart_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `cart_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1 CHECK (`quantity` > 0),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_cart_product` (`cart_id`, `product_id`),
    FOREIGN KEY (`cart_id`) REFERENCES `carts`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Orders Table
CREATE TABLE `orders` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `order_number` VARCHAR(30) NOT NULL UNIQUE,
    `total_amount` DECIMAL(10, 2) NOT NULL CHECK (`total_amount` >= 0),
    `discount_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `final_amount` DECIMAL(10, 2) NOT NULL CHECK (`final_amount` >= 0),
    `delivery_address` TEXT NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `customer_notes` TEXT NULL,
    `payment_method` ENUM('COD', 'Online-Pending') NOT NULL DEFAULT 'COD',
    `payment_status` ENUM('Pending', 'Paid', 'Refunded') NOT NULL DEFAULT 'Pending',
    `order_status` ENUM('Pending', 'Confirmed', 'Processing', 'Ready for Delivery', 'Delivered', 'Cancelled') NOT NULL DEFAULT 'Pending',
    `cancellation_reason` TEXT NULL,
    `cancelled_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT,
    INDEX `idx_orders_user` (`user_id`),
    INDEX `idx_orders_status` (`order_status`),
    INDEX `idx_orders_num` (`order_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Order Items Table (Historical Snapshot)
CREATE TABLE `order_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NULL,
    `product_name` VARCHAR(150) NOT NULL,
    `quantity` INT UNSIGNED NOT NULL CHECK (`quantity` > 0),
    `unit_price` DECIMAL(10, 2) NOT NULL CHECK (`unit_price` >= 0),
    `subtotal` DECIMAL(10, 2) NOT NULL CHECK (`subtotal` >= 0),
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Offers / Discount Coupons Table
CREATE TABLE `offers` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `coupon_code` VARCHAR(30) NOT NULL UNIQUE,
    `title` VARCHAR(120) NOT NULL,
    `description` TEXT NULL,
    `discount_type` ENUM('percentage', 'fixed') NOT NULL DEFAULT 'percentage',
    `discount_value` DECIMAL(10, 2) NOT NULL CHECK (`discount_value` > 0),
    `min_order_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Feedback and Reviews Table
CREATE TABLE `feedback` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NULL,
    `order_id` INT UNSIGNED NULL,
    `rating` TINYINT UNSIGNED NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
    `comments` TEXT NOT NULL,
    `status` ENUM('approved', 'pending', 'rejected') NOT NULL DEFAULT 'approved',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- SEED DATA
-- =====================================================================

-- Default Users:
-- Admin:    admin@ishankirana.com    | Password: Admin@123
-- Customer: customer@gmail.com       | Password: Customer@123
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `address`, `city`, `pincode`, `role`, `status`) VALUES
(1, 'Ishan Sharma (Owner)', 'admin@ishankirana.com', '9876543210', '$2y$10$OsR7iWtqF5Hho72PNXsGWOIcjYzxPG12jY2qkrfNlB/biRqZblBme', 'Shop No. 12, Main Market, Aliganj', 'Lucknow', '226024', 'admin', 'active'),
(2, 'Aarav Gupta', 'customer@gmail.com', '9812345678', '$2y$10$vSJiiiYg.FCeSygr4w/xfOp.MkB6SlWoI8M7UjjbH4Xe6Tv0w565m', 'Flat 402, Shivalik Enclave, Gomti Nagar', 'Lucknow', '226010', 'customer', 'active'),
(3, 'Priya Verma', 'priya@gmail.com', '9823456789', '$2y$10$vSJiiiYg.FCeSygr4w/xfOp.MkB6SlWoI8M7UjjbH4Xe6Tv0w565m', 'House 18, Sector B, Indira Nagar', 'Lucknow', '226016', 'customer', 'active');

-- Categories
INSERT INTO `categories` (`id`, `category_name`, `description`, `icon`, `is_active`) VALUES
(1, 'Grains, Atta & Dals', 'Premium Chakki Atta, Basmati Rice, Toor Dal, Moong Dal, and Pulses', 'bi-grain', 1),
(2, 'Cooking Oils & Ghee', 'Pure Mustard Oil, Refined Oil, Desi Ghee, Olive Oil', 'bi-droplet-half', 1),
(3, 'Spices & Masalas', 'Whole spices, powdered masalas, salt, turmeric, and blends', 'bi-fire', 1),
(4, 'Dairy & Breakfast', 'Fresh milk, butter, paneer, curd, bread, oats, and cereals', 'bi-egg-fried', 1),
(5, 'Snacks & Beverages', 'Biscuits, namkeen, premium tea, coffee, juices, and cold drinks', 'bi-cup-hot', 1),
(6, 'Personal & Home Care', 'Soaps, detergents, cleaners, toothpaste, and household essentials', 'bi-shield-check', 1);

-- Products
INSERT INTO `products` (`id`, `category_id`, `product_name`, `description`, `price`, `stock_quantity`, `min_stock_threshold`, `image`, `unit`, `is_active`) VALUES
-- Category 1: Grains, Atta & Dals
(1, 1, 'Aashirvaad Shudh Chakki Atta', '100% pure whole wheat flour processed with traditional stone chakki.', 420.00, 45, 10, 'atta.jpg', '10 kg', 1),
(2, 1, 'India Gate Basmati Rice Feast Rozzana', 'Aromatic long-grain basmati rice suitable for everyday dishes and biryani.', 115.00, 30, 8, 'rice.jpg', '1 kg', 1),
(3, 1, 'Tata Sampann Unpolished Toor Dal', 'Rich in natural protein, unpolished to retain authentic nutritional value.', 165.00, 25, 10, 'dal.jpg', '1 kg', 1),
(4, 1, 'Organic Moong Dal Dhuli', 'Nutritious split yellow moong lentils, quick to cook and light on digestion.', 140.00, 18, 5, 'dal.jpg', '1 kg', 1),
(5, 1, 'Fortune Besan (Gram Flour)', '100% chana dal flour milled finely for delicious pakoras and sweets.', 75.00, 6, 10, 'besan.jpg', '1 kg', 1), -- Low stock sample

-- Category 2: Cooking Oils & Ghee
(6, 2, 'Fortune Premium Kachi Ghani Mustard Oil', 'Traditional cold-pressed mustard oil with pungent aroma and rich flavor.', 155.00, 40, 10, 'oil.jpg', '1 L Pouch', 1),
(7, 2, 'Amul Pure Desi Ghee (Tin)', 'Pure clarified cow and buffalo milk ghee, staple for festive cooking and rotis.', 620.00, 14, 5, 'ghee.jpg', '1 L Tin', 1),
(8, 2, 'Saffola Gold Pro Healthy Refined Oil', 'Dual-seed blend of rice bran and sunflower oil for hearth-friendly diets.', 180.00, 8, 10, 'oil.jpg', '1 L Bottle', 1), -- Low stock sample

-- Category 3: Spices & Masalas
(9, 3, 'Catch Turmeric Powder (Haldi)', 'Vibrant golden turmeric with high curcumin content and natural aroma.', 45.00, 50, 15, 'spices.jpg', '200 g', 1),
(10, 3, 'MDH Deggi Mirch (Chilli Powder)', 'Blend of selected red chillies imparting natural red color and mild heat.', 92.00, 35, 10, 'spices.jpg', '100 g', 1),
(11, 3, 'Tata Salt Vacuum Evaporated Iodized', 'The country’s trusted iodized salt for optimal family health and iodine balance.', 28.00, 120, 25, 'salt.jpg', '1 kg', 1),
(12, 3, 'Everest Garam Masala', 'Aromatic bouquet of 13 roasted spices ground together for authentic Indian curry.', 88.00, 4, 10, 'spices.jpg', '100 g', 1), -- Critical Low Stock sample

-- Category 4: Dairy & Breakfast
(13, 4, 'Amul Butter Pasteurised', 'Smooth salted creamy butter made from pure milk fat.', 56.00, 60, 15, 'butter.jpg', '100 g', 1),
(14, 4, 'Kellogg’s Corn Flakes Original', 'Crispy toasted golden corn flakes loaded with essential vitamins and iron.', 195.00, 20, 5, 'cereal.jpg', '475 g', 1),
(15, 4, 'Quaker Rolled White Oats', '100% natural wholegrain oats supporting cholesterol management.', 110.00, 5, 8, 'cereal.jpg', '1 kg', 1), -- Low stock sample

-- Category 5: Snacks & Beverages
(16, 5, 'Tata Tea Gold Leaf & Dust Blend', 'Handpicked Assam teas with gently rolled aromatic long leaves for tea lovers.', 340.00, 30, 10, 'tea.jpg', '500 g', 1),
(17, 5, 'Nescafe Classic Instant Coffee', 'Rich 100% pure soluble coffee granules for refreshing mornings.', 190.00, 22, 6, 'coffee.jpg', '100 g Jar', 1),
(18, 5, 'Parle-G Gold Glucose Biscuits', 'Classic sweet glucose biscuits packed with energy for chai dipping.', 30.00, 80, 20, 'biscuits.jpg', '300 g', 1),
(19, 5, 'Haldiram’s Bhujia Sev', 'Crispy and spicy tepary bean and chickpea noodle snack seasoned with spices.', 115.00, 40, 10, 'snack.jpg', '400 g', 1),

-- Category 6: Personal & Home Care
(20, 6, 'Surf Excel Easy Wash Detergent Powder', 'Superior stain-removal power engineered for front, top, and hand washing.', 145.00, 35, 10, 'detergent.jpg', '1 kg', 1),
(21, 6, 'Dettol Original Bathing Soap (Pack of 4)', 'Trusted germ protection soap keeping family refreshed and hygienic.', 160.00, 25, 8, 'soap.jpg', '4 x 125 g', 1),
(22, 6, 'Vim Lemon Dishwash Bar (Pack of 3)', 'Power of 100 lemons tackling greasiest kadhais and utensils effortlessly.', 45.00, 50, 15, 'cleaning.jpg', '3 x 135 g', 1);

-- Offers
INSERT INTO `offers` (`id`, `coupon_code`, `title`, `description`, `discount_type`, `discount_value`, `min_order_amount`, `start_date`, `end_date`, `is_active`) VALUES
(1, 'WELCOME50', 'Flat ₹50 Welcome Discount', 'Get ₹50 off on your first grocery basket above ₹499.', 'fixed', 50.00, 499.00, '2026-01-01', '2027-12-31', 1),
(2, 'KIRANA10', '10% Family Savings', 'Save 10% on grocery orders above ₹999. Max discount ₹150.', 'percentage', 10.00, 999.00, '2026-01-01', '2027-12-31', 1),
(3, 'FESTIVE100', 'Bumper ₹100 Off', 'Enjoy ₹100 flat discount on monthly rations exceeding ₹1999.', 'fixed', 100.00, 1999.00, '2026-01-01', '2027-12-31', 1);

-- Sample Initial Orders
INSERT INTO `orders` (`id`, `user_id`, `order_number`, `total_amount`, `discount_amount`, `final_amount`, `delivery_address`, `phone`, `customer_notes`, `payment_method`, `payment_status`, `order_status`, `created_at`) VALUES
(1, 2, 'ORD-20261015-1001', 1210.00, 50.00, 1160.00, 'Flat 402, Shivalik Enclave, Gomti Nagar, Lucknow', '9812345678', 'Please ring bell twice upon arrival', 'COD', 'Paid', 'Delivered', '2026-10-15 11:30:00'),
(2, 3, 'ORD-20261016-1002', 775.00, 0.00, 775.00, 'House 18, Sector B, Indira Nagar, Lucknow', '9823456789', 'Keep with security if unavailable', 'COD', 'Pending', 'Processing', '2026-10-16 14:15:00'),
(3, 2, 'ORD-20261017-1003', 420.00, 0.00, 420.00, 'Flat 402, Shivalik Enclave, Gomti Nagar, Lucknow', '9812345678', NULL, 'COD', 'Pending', 'Pending', '2026-10-17 09:45:00');

-- Sample Order Items
INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 'Aashirvaad Shudh Chakki Atta', 2, 420.00, 840.00),
(1, 6, 'Fortune Premium Kachi Ghani Mustard Oil', 1, 155.00, 155.00),
(1, 11, 'Tata Salt Vacuum Evaporated Iodized', 2, 28.00, 56.00),
(1, 16, 'Tata Tea Gold Leaf & Dust Blend', 1, 159.00, 159.00),
(2, 7, 'Amul Pure Desi Ghee (Tin)', 1, 620.00, 620.00),
(2, 6, 'Fortune Premium Kachi Ghani Mustard Oil', 1, 155.00, 155.00),
(3, 1, 'Aashirvaad Shudh Chakki Atta', 1, 420.00, 420.00);

-- Sample Feedback
INSERT INTO `feedback` (`id`, `user_id`, `product_id`, `order_id`, `rating`, `comments`, `status`, `created_at`) VALUES
(1, 2, 1, 1, 5, 'The Aashirvaad Atta was fresh and rotis turned out super soft! Fast delivery from Ishan Kirana.', 'approved', '2026-10-15 18:20:00'),
(2, 2, 6, 1, 5, 'Pure mustard oil aroma. Really happy with the pricing compared to local supermarkets.', 'approved', '2026-10-15 18:22:00'),
(3, 3, 7, 2, 4, 'Authentic Amul Ghee aroma and well packed. Will definitely order monthly kirana here.', 'approved', '2026-10-16 19:10:00');

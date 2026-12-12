<?php
/**
 * Cafe Management System - Database Installer & Auto-Seeder
 */

require_once __DIR__ . '/includes/config/config.php';

$installed = false;
$error = '';
$steps = [];

if (isset($_POST['install'])) {
    try {
        // 1. Establish connection to MySQL server without database first
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $steps[] = "Connected to MySQL server successfully.";

        // 2. Create database
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `" . DB_NAME . "`");
        $steps[] = "Database '" . DB_NAME . "' verified/created.";

        // 3. Create Tables
        
        // Users Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $steps[] = "Created 'users' table.";

        // Customers Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `customers` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $steps[] = "Created 'customers' table.";

        // Employees Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `employees` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $steps[] = "Created 'employees' table.";

        // Menu Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `menu` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $steps[] = "Created 'menu' table.";

        // Tables Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `tables` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `table_number` VARCHAR(20) UNIQUE NOT NULL,
          `capacity` INT NOT NULL DEFAULT 2,
          `location` VARCHAR(50) NOT NULL DEFAULT 'Indoor',
          `status` ENUM('available', 'occupied', 'reserved', 'cleaning') NOT NULL DEFAULT 'available',
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          INDEX `idx_tables_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $steps[] = "Created 'tables' table.";

        // Orders Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `orders` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `order_number` VARCHAR(50) UNIQUE NOT NULL,
          `customer_id` INT NULL,
          `table_id` INT NULL,
          `order_type` ENUM('dine_in', 'takeaway') NOT NULL DEFAULT 'dine_in',
          `user_id` INT NOT NULL,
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $steps[] = "Created 'orders' table.";

        // Order Items Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `order_items` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `order_id` INT NOT NULL,
          `menu_item_id` INT NOT NULL,
          `quantity` INT NOT NULL DEFAULT 1,
          `price` DECIMAL(10,2) NOT NULL,
          `notes` VARCHAR(255) NULL,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
          FOREIGN KEY (`menu_item_id`) REFERENCES `menu` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $steps[] = "Created 'order_items' table.";

        // Payments Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `payments` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $steps[] = "Created 'payments' table.";

        // Settings Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `settings` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $steps[] = "Created 'settings' table.";

        // 4. Seeding Defaults
        
        // Cafe Settings
        $setCheck = $pdo->query("SELECT id FROM settings WHERE id = 1");
        if (!$setCheck->fetch()) {
            $rzpKeyId = getenv('RAZORPAY_KEY_ID') ?: null;
            $rzpKeySecret = getenv('RAZORPAY_KEY_SECRET') ?: null;
            $insSet = $pdo->prepare("INSERT INTO `settings` (`id`, `cafe_name`, `cafe_email`, `cafe_phone`, `cafe_address`, `gst_percentage`, `currency`, `razorpay_key_id`, `razorpay_key_secret`) 
                        VALUES (1, 'CORNER', 'contact@cornercafe.example', '0000000000', '123 Cafe Street, City', 5.00, 'INR', :kid, :ksec)");
            $insSet->execute(['kid' => $rzpKeyId, 'ksec' => $rzpKeySecret]);
            $steps[] = "Seeded default settings. Configure Razorpay keys in Settings if needed.";
        }

        // Users & Hashing Passwords dynamically on this machine
        $userCheck = $pdo->query("SELECT id FROM users LIMIT 1");
        if (!$userCheck->fetch()) {
            $adminEmail = getenv('CAFE_ADMIN_EMAIL') ?: 'admin@cornercafe.example';
            $adminPass  = getenv('CAFE_ADMIN_PASSWORD') ?: 'ChangeMeAdmin@123';
            $staffEmail = getenv('CAFE_STAFF_EMAIL') ?: 'staff@cornercafe.example';
            $staffPass  = getenv('CAFE_STAFF_PASSWORD') ?: 'ChangeMeStaff@123';

            $adminHash = password_hash($adminPass, PASSWORD_BCRYPT);
            $staffHash = password_hash($staffPass, PASSWORD_BCRYPT);

            $insU = $pdo->prepare("INSERT INTO users (id, username, password_hash, email, role, status) VALUES (:id, :uname, :hash, :email, :role, 'active')");
            
            $insU->execute(['id' => 1, 'uname' => $adminEmail, 'hash' => $adminHash, 'email' => $adminEmail, 'role' => 'admin']);
            $insU->execute(['id' => 2, 'uname' => $staffEmail, 'hash' => $staffHash, 'email' => $staffEmail, 'role' => 'staff']);

            // Seed Employees
            $insEmp = $pdo->prepare("INSERT INTO employees (id, user_id, name, role, salary, phone, email, joining_date, status) 
                        VALUES (1, 1, 'Alice Manager', 'Manager', 45000.00, '9999999991', :adminEmail, '2026-01-01', 'active'),
                               (2, 2, 'Bob Barista', 'Barista', 25000.00, '9999999992', :staffEmail, '2026-02-15', 'active')");
            $insEmp->execute(['adminEmail' => $adminEmail, 'staffEmail' => $staffEmail]);
            
            $steps[] = "Seeded default users and staff profiles with valid hashed passwords.";
        }

        // Tables seeding
        $tabCheck = $pdo->query("SELECT id FROM tables LIMIT 1");
        if (!$tabCheck->fetch()) {
            $pdo->exec("INSERT INTO `tables` (`table_number`, `capacity`, `location`, `status`) VALUES 
                       ('T1', 2, 'Indoor', 'available'),
                       ('T2', 4, 'Indoor', 'available'),
                       ('T3', 4, 'Indoor', 'available'),
                       ('T4', 6, 'Outdoor', 'available'),
                       ('T5', 2, 'Outdoor', 'available'),
                       ('T6', 4, 'Rooftop', 'available'),
                       ('T7', 6, 'Rooftop', 'available')");
            $steps[] = "Seeded visual dining tables grid.";
        }

        // Menu seeding
        $menuCheck = $pdo->query("SELECT id FROM menu LIMIT 1");
        if (!$menuCheck->fetch()) {
            $pdo->exec("INSERT INTO `menu` (`name`, `category`, `description`, `price`, `is_available`) VALUES 
                       ('Espresso', 'Beverages', 'Rich and bold double shot of espresso.', 120.00, TRUE),
                       ('Cappuccino', 'Beverages', 'Espresso with steamed milk and thick layer of foam.', 150.00, TRUE),
                       ('Cafe Latte', 'Beverages', 'Mild espresso with steamed milk.', 160.00, TRUE),
                       ('Iced Americano', 'Beverages', 'Double espresso shot over ice with water.', 130.00, TRUE),
                       ('Chocolate Croissant', 'Desserts', 'Flaky pastry filled with dark chocolate.', 90.00, TRUE),
                       ('Blueberry Cheesecake', 'Desserts', 'Creamy cheesecake topped with blueberry compote.', 180.00, TRUE),
                       ('Club Sandwich', 'Snacks', 'Toasted bread with lettuce, tomato, cheese, and grilled veggies.', 140.00, TRUE),
                       ('French Fries', 'Snacks', 'Crispy golden fries served with garlic aioli.', 100.00, TRUE),
                       ('Margherita Pizza', 'Main Course', 'Classic pizza topped with fresh mozzarella and basil.', 250.00, TRUE),
                       ('Penne Arrabbiata', 'Main Course', 'Pasta in a spicy red tomato sauce with olives and capers.', 220.00, TRUE)");
            $steps[] = "Seeded menu categories.";
        }

        $installed = true;

    } catch (PDOException $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - Cafe Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }
        .setup-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            width: 100%;
            max-width: 500px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }
    </style>
</head>
<body>
    <div class="setup-card">
        <div class="text-center mb-4">
            <i class="fas fa-database fa-3x text-primary mb-3"></i>
            <h3>Database Setup Installer</h3>
            <p class="text-muted small">Configure and seed tables with dynamically hashed passwords automatically.</p>
        </div>

        <?php if ($installed): ?>
            <div class="alert alert-success border-0 bg-success bg-opacity-25 text-success-light p-3 rounded mb-4">
                <i class="fas fa-check-circle me-2 text-success"></i><strong>Installation Successful!</strong>
                <ul class="small mt-2 mb-0">
                    <?php foreach ($steps as $step): ?>
                        <li><?php echo htmlspecialchars($step); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <div class="bg-light bg-opacity-10 p-3 rounded mb-4 small text-secondary">
                <strong>Next Step:</strong><br>
                Sign in with your configured admin/staff account (or set <code>CAFE_ADMIN_EMAIL</code> / <code>CAFE_ADMIN_PASSWORD</code> environment variables before installing) and update your password immediately.
            </div>

            <a href="login.php" class="btn btn-primary w-100 py-2 fw-bold">Proceed to Sign In</a>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="alert alert-danger border-0 bg-danger bg-opacity-25 text-danger-light p-3 rounded mb-4">
                    <i class="fas fa-exclamation-circle me-2 text-danger"></i><strong>Setup Failed:</strong><br>
                    <span class="small"><?php echo htmlspecialchars($error); ?></span>
                </div>
                <div class="small text-muted mb-4">
                    <strong>Checklist:</strong><br>
                    1. Is MySQL server running in XAMPP?<br>
                    2. Check connection values in <code>includes/config/config.php</code>.
                </div>
            <?php endif; ?>

            <form action="install.php" method="POST">
                <button type="submit" name="install" class="btn btn-primary w-100 py-3 fw-bold">
                    <i class="fas fa-play me-2"></i>BUILD & SEED DATABASE
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>

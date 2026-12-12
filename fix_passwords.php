<?php
/**
 * Database Password Fixer Utility
 */

require_once __DIR__ . '/includes/config/config.php';
require_once __DIR__ . '/includes/database/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    $adminEmail = getenv('CAFE_ADMIN_EMAIL') ?: 'admin@cornercafe.example';
    $adminPass  = getenv('CAFE_ADMIN_PASSWORD') ?: 'ChangeMeAdmin@123';
    $staffEmail = getenv('CAFE_STAFF_EMAIL') ?: 'staff@cornercafe.example';
    $staffPass  = getenv('CAFE_STAFF_PASSWORD') ?: 'ChangeMeStaff@123';

    // Generate valid hashes using PHP's native password_hash
    $adminHash = password_hash($adminPass, PASSWORD_BCRYPT);
    $staffHash = password_hash($staffPass, PASSWORD_BCRYPT);
    
    // Update Admin
    $updAdmin = $db->prepare("UPDATE users SET username = :uname, email = :email, password_hash = :hash, status = 'active' WHERE role = 'admin' OR id = 1");
    $updAdmin->execute(['uname' => $adminEmail, 'email' => $adminEmail, 'hash' => $adminHash]);
    
    // Update Staff
    $updStaff = $db->prepare("UPDATE users SET username = :uname, email = :email, password_hash = :hash, status = 'active' WHERE role = 'staff' OR id = 2");
    $updStaff->execute(['uname' => $staffEmail, 'email' => $staffEmail, 'hash' => $staffHash]);
    
    // Remove Default Customer user
    $delCust = $db->prepare("DELETE FROM users WHERE username = 'customer' AND role = 'customer'");
    $delCust->execute();

    // Update Employee Emails for seeded profiles
    $updEmpAdmin = $db->prepare("UPDATE employees SET email = :email WHERE user_id = 1");
    $updEmpAdmin->execute(['email' => $adminEmail]);
    $updEmpStaff = $db->prepare("UPDATE employees SET email = :email WHERE user_id = 2");
    $updEmpStaff->execute(['email' => $staffEmail]);
    
    echo "<!DOCTYPE html><html><head><title>Passwords Fixed</title><link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'></head><body class='bg-light'><div class='container py-5 text-center'><div class='card p-5 shadow-sm border-0 mx-auto' style='max-width: 500px;'><h3 class='text-success mb-3'>Passwords Reset Successful!</h3><p class='lead'>The login passwords and IDs have been updated with freshly generated hashes on your server.</p><p class='small text-muted mb-4'>Please delete <code>fix_passwords.php</code> or update your passwords immediately after signing in.</p><a href='login.php' class='btn btn-primary'>Go to Login</a></div></div></body></html>";

} catch (Exception $e) {
    echo "<!DOCTYPE html><html><head><title>Reset Error</title><link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'></head><body class='bg-light'><div class='container py-5 text-center'><div class='card p-5 shadow-sm border-0 mx-auto' style='max-width: 500px;'><h3 class='text-danger mb-3'>Database Error</h3><p class='lead'>" . htmlspecialchars($e->getMessage()) . "</p><p class='small text-muted'>Please verify that you have run <strong>install.php</strong> first to set up the database tables.</p></div></div></body></html>";
}

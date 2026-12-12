<?php
/**
 * Quick Utility Script to Configure Razorpay Keys
 */

require_once __DIR__ . '/includes/config/config.php';
require_once __DIR__ . '/includes/database/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    $razorpayKeyId = getenv('RAZORPAY_KEY_ID') ?: '';
    $razorpayKeySecret = getenv('RAZORPAY_KEY_SECRET') ?: '';

    if (empty($razorpayKeyId) || empty($razorpayKeySecret)) {
        throw new Exception('Please set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET environment variables, or configure them directly from Admin Settings.');
    }

    // Check if settings record exists
    $stmt = $db->query("SELECT id FROM settings WHERE id = 1 LIMIT 1");
    $settings = $stmt->fetch();

    if ($settings) {
        // Update
        $upd = $db->prepare("
            UPDATE settings 
            SET razorpay_key_id = :kid, razorpay_key_secret = :ksec 
            WHERE id = 1
        ");
        $upd->execute([
            'kid' => $razorpayKeyId,
            'ksec' => $razorpayKeySecret
        ]);
        $message = "Database settings table updated successfully with your Razorpay keys!";
    } else {
        // Insert
        $ins = $db->prepare("
            INSERT INTO settings (id, cafe_name, cafe_email, cafe_phone, cafe_address, gst_percentage, currency, razorpay_key_id, razorpay_key_secret)
            VALUES (1, 'CORNER', 'contact@cornercafe.example', '0000000000', '123 Cafe Street, City', 5.00, 'INR', :kid, :ksec)
        ");
        $ins->execute([
            'kid' => $razorpayKeyId,
            'ksec' => $razorpayKeySecret
        ]);
        $message = "Inserted new settings record and configured Razorpay keys!";
    }

    // Delete setup_keys.php for security reasons after it is executed
    // unlink(__FILE__);
    
    echo "<!DOCTYPE html><html><head><title>Setup Success</title><link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'></head><body class='bg-light'><div class='container py-5 text-center'><div class='card p-5 shadow-sm border-0 mx-auto' style='max-width: 500px;'><h3 class='text-success mb-3'>Success!</h3><p class='lead'>$message</p><a href='login.php' class='btn btn-primary'>Proceed to Login</a></div></div></body></html>";

} catch (Exception $e) {
    echo "<!DOCTYPE html><html><head><title>Setup Error</title><link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'></head><body class='bg-light'><div class='container py-5 text-center'><div class='card p-5 shadow-sm border-0 mx-auto' style='max-width: 500px;'><h3 class='text-danger mb-3'>Database Error</h3><p class='lead'>" . htmlspecialchars($e->getMessage()) . "</p><p class='small text-muted'>Please verify that you have run <strong>install.php</strong> first to set up the tables.</p></div></div></body></html>";
}

<?php
/**
 * Razorpay Payment Signature Verification
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/database/Database.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    jsonResponse(false, 'Session expired. Please log in again.', [], 401);
}

$db = Database::getInstance()->getConnection();
$action = $_GET['action'] ?? '';

// Check for recording client-reported failures
if ($action === 'failed') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $errorDescription = sanitize($_POST['error_description'] ?? 'Unknown Error');
    $paymentId = sanitize($_POST['error_payment_id'] ?? '');

    if ($orderId > 0) {
        try {
            // Update payment transaction as failed
            $upd = $db->prepare("
                UPDATE payments 
                SET payment_status = 'failed', transaction_id = :pay_id 
                WHERE order_id = :oid AND payment_method = 'razorpay'
            ");
            $upd->execute([
                'pay_id' => $paymentId ?: null,
                'oid' => $orderId
            ]);
            
            // Optionally update order status to preparing or cancel it? 
            // Better to keep it pending so they can retry payment from billing.
            jsonResponse(true, 'Payment failure logged.');
        } catch (PDOException $e) {
            jsonResponse(false, $e->getMessage(), [], 500);
        }
    }
    jsonResponse(false, 'Invalid order details.');
}

// Verify payment signature (Success Case)
$csrfToken = $_POST['csrf_token'] ?? '';
if (!verify_csrf_token($csrfToken)) {
    jsonResponse(false, 'Invalid security token.');
}

$orderId = (int)($_POST['order_id'] ?? 0);
$razorpayPaymentId = sanitize($_POST['razorpay_payment_id'] ?? '');
$razorpayOrderId = sanitize($_POST['razorpay_order_id'] ?? '');
$razorpaySignature = sanitize($_POST['razorpay_signature'] ?? '');

if (empty($razorpayPaymentId) || empty($razorpayOrderId) || empty($razorpaySignature) || $orderId <= 0) {
    jsonResponse(false, 'Missing payment arguments.');
}

try {
    // 1. Fetch Razorpay secret keys from settings
    $setStmt = $db->query("SELECT razorpay_key_secret FROM settings WHERE id = 1 LIMIT 1");
    $settings = $setStmt->fetch();
    $keySecret = $settings['razorpay_key_secret'] ?? '';

    if (empty($keySecret)) {
        throw new Exception("Razorpay API credentials not configured.");
    }

    // 2. Perform signature validation
    // generated_signature = hmac_sha256(order_id + "|" + payment_id, secret)
    $payload = $razorpayOrderId . '|' . $razorpayPaymentId;
    $expectedSignature = hash_hmac('sha256', $payload, $keySecret);

    if (hash_equals($expectedSignature, $razorpaySignature)) {
        $db->beginTransaction();

        // 3. Confirm order details
        $orderStmt = $db->prepare("SELECT table_id FROM orders WHERE id = :id LIMIT 1");
        $orderStmt->execute(['id' => $orderId]);
        $order = $orderStmt->fetch();

        if (!$order) {
            throw new Exception("Associated order record not found.");
        }

        // 4. Update payment details
        $updPay = $db->prepare("
            UPDATE payments 
            SET payment_status = 'completed', transaction_id = :tx_id 
            WHERE order_id = :oid AND razorpay_order_id = :rz_oid
        ");
        $updPay->execute([
            'tx_id' => $razorpayPaymentId,
            'oid' => $orderId,
            'rz_oid' => $razorpayOrderId
        ]);

        // 5. Update order status to completed
        $updOrder = $db->prepare("UPDATE orders SET status = 'completed' WHERE id = :id");
        $updOrder->execute(['id' => $orderId]);

        // 6. Release Table if table is linked
        if ($order['table_id']) {
            $updTable = $db->prepare("UPDATE tables SET status = 'available' WHERE id = :tid");
            $updTable->execute(['tid' => $order['table_id']]);
        }

        $db->commit();
        jsonResponse(true, 'Payment verified successfully and order completed.');
    } else {
        // Log payment failed
        $updPay = $db->prepare("
            UPDATE payments 
            SET payment_status = 'failed', transaction_id = :tx_id 
            WHERE order_id = :oid
        ");
        $updPay->execute([
            'tx_id' => $razorpayPaymentId,
            'oid' => $orderId
        ]);
        
        jsonResponse(false, 'Signature verification failed. Potential tampering detected.');
    }
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    jsonResponse(false, $e->getMessage(), [], 500);
}

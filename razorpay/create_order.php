<?php
/**
 * Razorpay Order API Wrapper using native cURL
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

$orderId = (int)($_GET['order_id'] ?? 0);
if ($orderId <= 0) {
    jsonResponse(false, 'Invalid Order ID.');
}

try {
    // 1. Fetch Razorpay configuration keys from settings
    $setStmt = $db->query("SELECT cafe_name, razorpay_key_id, razorpay_key_secret FROM settings WHERE id = 1 LIMIT 1");
    $settings = $setStmt->fetch();

    $keyId = $settings['razorpay_key_id'] ?? '';
    $keySecret = $settings['razorpay_key_secret'] ?? '';

    if (empty($keyId) || empty($keySecret)) {
        jsonResponse(false, 'Razorpay keys not configured. Please configure them in settings.', [], 400);
    }

    // 2. Fetch Order details
    $orderStmt = $db->prepare("
        SELECT o.*, c.name as customer_name, c.phone as customer_phone, c.email as customer_email
        FROM orders o
        LEFT JOIN customers c ON o.customer_id = c.id
        WHERE o.id = :id LIMIT 1
    ");
    $orderStmt->execute(['id' => $orderId]);
    $order = $orderStmt->fetch();

    if (!$order) {
        jsonResponse(false, 'Order not found.');
    }

    // 3. Make cURL request to Razorpay to generate order
    $amountInPaise = round((float)$order['grand_total'] * 100);
    $receipt = $order['order_number'];

    $postData = json_encode([
        'amount' => $amountInPaise,
        'currency' => 'INR',
        'receipt' => $receipt,
        'payment_capture' => 1 // auto-capture
    ]);

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_USERPWD, $keyId . ':' . $keySecret);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    // Disable SSL verification strictly for local development if needed, but keeping it standard
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        throw new Exception("cURL Connection Error: " . $curlError);
    }

    $responseData = json_decode($response, true);

    if ($httpCode !== 200) {
        $errorMessage = $responseData['error']['description'] ?? 'Razorpay API returned HTTP code ' . $httpCode;
        throw new Exception($errorMessage);
    }

    $razorpayOrderId = $responseData['id'];

    // 4. Record transaction in pending state inside payments log
    // Clean old payments to prevent duplicates
    $del = $db->prepare("DELETE FROM payments WHERE order_id = :oid");
    $del->execute(['oid' => $orderId]);

    $insPay = $db->prepare("
        INSERT INTO payments (order_id, payment_method, payment_status, razorpay_order_id, amount)
        VALUES (:oid, 'razorpay', 'pending', :rzp_oid, :amt)
    ");
    $insPay->execute([
        'oid' => $orderId,
        'rzp_oid' => $razorpayOrderId,
        'amt' => $order['grand_total']
    ]);

    jsonResponse(true, 'Razorpay order generated.', [
        'razorpay_key' => $keyId,
        'amount' => $amountInPaise,
        'razorpay_order_id' => $razorpayOrderId,
        'cafe_name' => $settings['cafe_name'],
        'customer_name' => $order['customer_name'] ?? '',
        'customer_email' => $order['customer_email'] ?? '',
        'customer_phone' => $order['customer_phone'] ?? ''
    ]);

} catch (Exception $e) {
    jsonResponse(false, $e->getMessage(), [], 500);
}

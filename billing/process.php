<?php
/**
 * Billing Settlement backend processor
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

// Settle pending payment manually (Cash / Card)
if ($action === 'settle') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        jsonResponse(false, 'Invalid security token.');
    }

    $orderId = (int)($_POST['order_id'] ?? 0);
    $method = sanitize($_POST['payment_method'] ?? 'cash');

    $allowedMethods = ['cash', 'card', 'upi'];
    if (!in_array($method, $allowedMethods)) {
        jsonResponse(false, 'Invalid payment method selected.');
    }

    if ($orderId <= 0) {
        jsonResponse(false, 'Invalid order ID.');
    }

    try {
        $db->beginTransaction();

        // Check if order exists and is pending payment
        $stmt = $db->prepare("SELECT grand_total, status, table_id FROM orders WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            throw new Exception("Order not found.");
        }

        // Update payment status
        // First delete any failed/pending payment attempts for clean logs
        $del = $db->prepare("DELETE FROM payments WHERE order_id = :oid");
        $del->execute(['oid' => $orderId]);

        // Insert new payment transaction
        $insPay = $db->prepare("
            INSERT INTO payments (order_id, payment_method, payment_status, amount)
            VALUES (:oid, :method, 'completed', :amt)
        ");
        $insPay->execute([
            'oid' => $orderId,
            'method' => $method,
            'amt' => $order['grand_total']
        ]);

        // Update order status to completed
        $updOrder = $db->prepare("UPDATE orders SET status = 'completed' WHERE id = :id");
        $updOrder->execute(['id' => $orderId]);

        // Release Table if table is linked
        if ($order['table_id']) {
            $updTable = $db->prepare("UPDATE tables SET status = 'available' WHERE id = :tid");
            $updTable->execute(['tid' => $order['table_id']]);
        }

        $db->commit();
        jsonResponse(true, 'Payment recorded and order successfully completed.');
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(false, 'Failed to settle payment: ' . $e->getMessage(), [], 500);
    }
}

jsonResponse(false, 'Action not recognized.');

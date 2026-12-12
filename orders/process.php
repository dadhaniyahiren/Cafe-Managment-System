<?php
/**
 * Orders management backend processor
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

// Fetch active tables and available menu items for POS
if ($action === 'pos_data') {
    try {
        // Fetch menu items
        $menuStmt = $db->query("SELECT id, name, category, price, image_url FROM menu WHERE is_available = TRUE ORDER BY name");
        $menu = $menuStmt->fetchAll();

        // Fetch active tables
        $tableStmt = $db->query("SELECT id, table_number, status FROM tables ORDER BY LENGTH(table_number), table_number");
        $tables = $tableStmt->fetchAll();

        // Fetch customers for search
        $custStmt = $db->query("SELECT id, name, phone FROM customers ORDER BY name");
        $customers = $custStmt->fetchAll();

        // Fetch tax setting
        $taxStmt = $db->query("SELECT gst_percentage FROM settings WHERE id = 1");
        $tax = (float)($taxStmt->fetch()['gst_percentage'] ?? DEFAULT_TAX_PERCENTAGE);

        jsonResponse(true, 'POS data loaded.', [
            'menu' => $menu,
            'tables' => $tables,
            'customers' => $customers,
            'gst_percentage' => $tax
        ]);
    } catch (PDOException $e) {
        jsonResponse(false, 'Database Error: ' . $e->getMessage(), [], 500);
    }
}

// Save New Order
if ($action === 'create') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        jsonResponse(false, 'Invalid security token.');
    }

    $customerId = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
    $orderType = sanitize($_POST['order_type'] ?? 'dine_in');
    $tableId = ($orderType === 'takeaway') ? null : (!empty($_POST['table_id']) ? (int)$_POST['table_id'] : null);
    $paymentMethod = sanitize($_POST['payment_method'] ?? 'cash');
    $discountAmount = (float)($_POST['discount_amount'] ?? 0.00);
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Cart is sent as a JSON string
    $cartJson = $_POST['cart'] ?? '[]';
    $cart = json_decode($cartJson, true);

    if (empty($cart)) {
        jsonResponse(false, 'Cannot place order with an empty cart.');
    }

    try {
        $db->beginTransaction();

        // Calculate Totals on Server Side to avoid Client manipulation
        $subtotal = 0.00;
        $orderItemsToInsert = [];

        foreach ($cart as $item) {
            $menuId = (int)$item['id'];
            $qty = (int)$item['quantity'];
            $itemNotes = sanitize($item['notes'] ?? '');

            if ($qty <= 0) continue;

            // Fetch item price from DB
            $itemStmt = $db->prepare("SELECT price, name FROM menu WHERE id = :id AND is_available = TRUE LIMIT 1");
            $itemStmt->execute(['id' => $menuId]);
            $menuItem = $itemStmt->fetch();

            if (!$menuItem) {
                throw new Exception("Menu item '" . ($item['name'] ?? 'ID: '.$menuId) . "' is no longer available.");
            }

            $price = (float)$menuItem['price'];
            $itemSubtotal = $price * $qty;
            $subtotal += $itemSubtotal;

            $orderItemsToInsert[] = [
                'menu_item_id' => $menuId,
                'quantity' => $qty,
                'price' => $price,
                'notes' => $itemNotes
            ];
        }

        if (empty($orderItemsToInsert)) {
            throw new Exception("No valid items in cart.");
        }

        // Get Cafe tax rate
        $setStmt = $db->query("SELECT gst_percentage FROM settings WHERE id = 1 LIMIT 1");
        $gstRate = (float)($setStmt->fetch()['gst_percentage'] ?? DEFAULT_TAX_PERCENTAGE);

        // Adjust totals
        $taxableAmount = $subtotal - $discountAmount;
        if ($taxableAmount < 0) $taxableAmount = 0.00;
        
        $gstAmount = round($taxableAmount * ($gstRate / 100), 2);
        $grandTotal = $taxableAmount + $gstAmount;

        // Generate unique order number (e.g. ORD-20260720-XYZ)
        $orderDate = date('Ymd');
        $randomSuffix = strtoupper(substr(uniqid(), -5));
        $orderNumber = "ORD-" . $orderDate . "-" . $randomSuffix;

        // Insert Order Record
        // Set initial status: Completed if Cash, Pending if Razorpay
        $initialStatus = ($paymentMethod === 'razorpay') ? 'pending' : 'completed';
        
        $insOrder = $db->prepare("
            INSERT INTO orders (order_number, customer_id, table_id, order_type, user_id, status, total_amount, discount_amount, gst_amount, grand_total, notes)
            VALUES (:num, :cid, :tid, :type, :uid, :status, :total, :discount, :gst, :grand, :notes)
        ");
        $insOrder->execute([
            'num' => $orderNumber,
            'cid' => $customerId,
            'tid' => $tableId,
            'type' => $orderType,
            'uid' => $_SESSION['user_id'],
            'status' => $initialStatus,
            'total' => $subtotal,
            'discount' => $discountAmount,
            'gst' => $gstAmount,
            'grand' => $grandTotal,
            'notes' => $notes
        ]);

        $orderId = $db->lastInsertId();

        // Insert Order Items
        $insItem = $db->prepare("
            INSERT INTO order_items (order_id, menu_item_id, quantity, price, notes)
            VALUES (:oid, :mid, :qty, :price, :notes)
        ");
        foreach ($orderItemsToInsert as $insData) {
            $insItem->execute([
                'oid' => $orderId,
                'mid' => $insData['menu_item_id'],
                'qty' => $insData['quantity'],
                'price' => $insData['price'],
                'notes' => $insData['notes']
            ]);
        }

        // If table is selected, mark it as 'occupied'
        if ($tableId) {
            $updTable = $db->prepare("UPDATE tables SET status = 'occupied' WHERE id = :tid");
            $updTable->execute(['tid' => $tableId]);
        }

        // Insert Payment transaction if Cash/Card immediately
        if ($paymentMethod !== 'razorpay') {
            $insPay = $db->prepare("
                INSERT INTO payments (order_id, payment_method, payment_status, amount)
                VALUES (:oid, :method, 'completed', :amt)
            ");
            $insPay->execute([
                'oid' => $orderId,
                'method' => $paymentMethod,
                'amt' => $grandTotal
            ]);
            
            $db->commit();
            jsonResponse(true, 'Order placed and paid successfully.', ['order_id' => $orderId]);
        } else {
            // Commit database order state first (as pending)
            $db->commit();
            // Pass order details to create Razorpay payment order
            jsonResponse(true, 'Order registered. Proceeding to Razorpay checkout.', [
                'order_id' => $orderId,
                'grand_total' => $grandTotal,
                'order_number' => $orderNumber
            ]);
        }
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(false, 'Failed to create order: ' . $e->getMessage(), [], 500);
    }
}

// Update Order Status
if ($action === 'update_status') {
    $id = (int)($_POST['id'] ?? 0);
    $status = sanitize($_POST['status'] ?? '');
    
    $allowedStatuses = ['pending', 'preparing', 'served', 'completed', 'cancelled'];
    if (!in_array($status, $allowedStatuses)) {
        jsonResponse(false, 'Invalid status update option.');
    }

    try {
        $db->beginTransaction();
        
        // Fetch order details
        $orderStmt = $db->prepare("SELECT table_id, status FROM orders WHERE id = :id LIMIT 1");
        $orderStmt->execute(['id' => $id]);
        $order = $orderStmt->fetch();
        
        if (!$order) {
            throw new Exception("Order not found.");
        }

        // Update status
        $stmt = $db->prepare("UPDATE orders SET status = :status WHERE id = :id");
        $stmt->execute(['status' => $status, 'id' => $id]);

        // Release Table if order is completed or cancelled
        if ($order['table_id'] && ($status === 'completed' || $status === 'cancelled')) {
            $updTable = $db->prepare("UPDATE tables SET status = 'available' WHERE id = :tid");
            $updTable->execute(['tid' => $order['table_id']]);
        }

        // Cancel Payment Transaction if order is cancelled
        if ($status === 'cancelled') {
            $updPay = $db->prepare("UPDATE payments SET payment_status = 'failed' WHERE order_id = :oid");
            $updPay->execute(['oid' => $id]);
        }

        $db->commit();
        jsonResponse(true, 'Order status updated to ' . ucfirst($status) . '.');
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(false, 'Database Error: ' . $e->getMessage(), [], 500);
    }
}

// List all active and past orders (DataTable support)
if ($action === 'list') {
    try {
        $stmt = $db->query("
            SELECT o.*, c.name as customer_name, t.table_number, u.username as staff_name
            FROM orders o
            LEFT JOIN customers c ON o.customer_id = c.id
            LEFT JOIN tables t ON o.table_id = t.id
            LEFT JOIN users u ON o.user_id = u.id
            ORDER BY o.created_at DESC
        ");
        $orders = $stmt->fetchAll();
        jsonResponse(true, 'Orders retrieved.', $orders);
    } catch (PDOException $e) {
        jsonResponse(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}

jsonResponse(false, 'Action not recognized.');

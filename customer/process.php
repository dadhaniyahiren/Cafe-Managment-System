<?php
/**
 * Customer Self-Ordering backend processor
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/database/Database.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireCustomer(); // STRICT CUSTOMER VERIFICATION

$db = Database::getInstance()->getConnection();
$action = $_GET['action'] ?? '';

// Load Storefront menu and settings
if ($action === 'storefront_data') {
    try {
        // Fetch menu items that are available
        $menuStmt = $db->query("SELECT id, name, category, price, image_url, description FROM menu WHERE is_available = TRUE ORDER BY category, name");
        $menu = $menuStmt->fetchAll();

        // Fetch tables that are available for reservation/sitting
        $tableStmt = $db->query("SELECT id, table_number, capacity FROM tables WHERE status = 'available' ORDER BY LENGTH(table_number), table_number");
        $tables = $tableStmt->fetchAll();

        // Fetch tax setting
        $taxStmt = $db->query("SELECT gst_percentage FROM settings WHERE id = 1");
        $tax = (float)($taxStmt->fetch()['gst_percentage'] ?? DEFAULT_TAX_PERCENTAGE);

        jsonResponse(true, 'Storefront data loaded.', [
            'menu' => $menu,
            'tables' => $tables,
            'gst_percentage' => $tax
        ]);
    } catch (PDOException $e) {
        jsonResponse(false, 'Database Error: ' . $e->getMessage(), [], 500);
    }
}

// Customer Self-Order Placement
if ($action === 'create_order') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        jsonResponse(false, 'Invalid security token.');
    }

    $customerId = $_SESSION['customer_id'] ?? 0;
    if ($customerId <= 0) {
        jsonResponse(false, 'Customer session profile not found.');
    }

    $orderType = sanitize($_POST['order_type'] ?? 'dine_in');
    $tableId = ($orderType === 'takeaway') ? null : (!empty($_POST['table_id']) ? (int)$_POST['table_id'] : null);
    $paymentMethod = sanitize($_POST['payment_method'] ?? 'cash');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Cart is sent as a JSON string
    $cartJson = $_POST['cart'] ?? '[]';
    $cart = json_decode($cartJson, true);

    if (empty($cart)) {
        jsonResponse(false, 'Cannot place order with an empty cart.');
    }

    try {
        $db->beginTransaction();

        // Verify table is available if selected
        if ($tableId) {
            $tCheck = $db->prepare("SELECT status FROM tables WHERE id = :tid FOR UPDATE");
            $tCheck->execute(['tid' => $tableId]);
            $table = $tCheck->fetch();
            if (!$table || $table['status'] !== 'available') {
                throw new Exception("The selected table is no longer available.");
            }
        }

        // Calculate Totals on Server Side (Customer cannot input custom discounts!)
        $subtotal = 0.00;
        $orderItemsToInsert = [];

        foreach ($cart as $item) {
            $menuId = (int)$item['id'];
            $qty = (int)$item['quantity'];
            $itemNotes = sanitize($item['notes'] ?? '');

            if ($qty <= 0) continue;

            $itemStmt = $db->prepare("SELECT price FROM menu WHERE id = :id AND is_available = TRUE LIMIT 1");
            $itemStmt->execute(['id' => $menuId]);
            $menuItem = $itemStmt->fetch();

            if (!$menuItem) {
                throw new Exception("Menu item is no longer available.");
            }

            $price = (float)$menuItem['price'];
            $subtotal += $price * $qty;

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

        // Customer self-ordering has NO custom discount override!
        $discountAmount = 0.00;
        $gstAmount = round($subtotal * ($gstRate / 100), 2);
        $grandTotal = $subtotal + $gstAmount;

        // Generate unique order number
        $orderDate = date('Ymd');
        $randomSuffix = strtoupper(substr(uniqid(), -5));
        $orderNumber = "ORD-" . $orderDate . "-" . $randomSuffix;

        // Insert Order Record (Always starts as pending kitchen review/payment)
        $insOrder = $db->prepare("
            INSERT INTO orders (order_number, customer_id, table_id, order_type, user_id, status, total_amount, discount_amount, gst_amount, grand_total, notes)
            VALUES (:num, :cid, :tid, :type, :uid, 'pending', :total, :discount, :gst, :grand, :notes)
        ");
        $insOrder->execute([
            'num' => $orderNumber,
            'cid' => $customerId,
            'tid' => $tableId,
            'type' => $orderType,
            'uid' => $_SESSION['user_id'], // customer's login ID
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

        // If table is selected, temporarily reserve/occupy it
        if ($tableId) {
            $updTable = $db->prepare("UPDATE tables SET status = 'reserved' WHERE id = :tid");
            $updTable->execute(['tid' => $tableId]);
        }

        // Settle payment transaction immediately if cash ("pay at counter") in pending state
        if ($paymentMethod === 'cash') {
            $insPay = $db->prepare("
                INSERT INTO payments (order_id, payment_method, payment_status, amount)
                VALUES (:oid, 'cash', 'pending', :amt)
            ");
            $insPay->execute([
                'oid' => $orderId,
                'amt' => $grandTotal
            ]);
            
            $db->commit();
            jsonResponse(true, 'Order placed successfully! Please settle bill at the counter.', ['order_id' => $orderId]);
        } else {
            $db->commit();
            // Proceed to Razorpay checkout flow
            jsonResponse(true, 'Order registered. Proceeding to Razorpay checkout.', [
                'order_id' => $orderId,
                'grand_total' => $grandTotal,
                'order_number' => $orderNumber
            ]);
        }
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(false, 'Failed to place order: ' . $e->getMessage(), [], 500);
    }
}

// Update Profile
if ($action === 'update_profile') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        jsonResponse(false, 'Invalid security token.');
    }

    $customerId = $_SESSION['customer_id'] ?? 0;
    if ($customerId <= 0) {
        jsonResponse(false, 'Customer session not found.');
    }

    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $address = sanitize($_POST['address'] ?? '');

    if (empty($name) || empty($phone) || empty($email)) {
        jsonResponse(false, 'Name, Phone, and Email are required.');
    }
    if (!validate_phone($phone)) {
        jsonResponse(false, 'Please enter a valid 10-digit mobile number.');
    }
    if (!validate_email($email)) {
        jsonResponse(false, 'Please enter a valid email address.');
    }

    try {
        $db->beginTransaction();

        // Check duplicate phone in other customer records
        $chkStmt = $db->prepare("SELECT id FROM customers WHERE phone = :phone AND id != :cid LIMIT 1");
        $chkStmt->execute(['phone' => $phone, 'cid' => $customerId]);
        if ($chkStmt->fetch()) {
            throw new Exception("Phone number is already associated with another customer.");
        }

        // Update customer profile
        $updCust = $db->prepare("
            UPDATE customers 
            SET name = :name, phone = :phone, email = :email, address = :address 
            WHERE id = :cid
        ");
        $updCust->execute([
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'address' => $address ?: null,
            'cid' => $customerId
        ]);

        // Update email in users table
        $updUser = $db->prepare("UPDATE users SET email = :email WHERE id = :uid");
        $updUser->execute(['email' => $email, 'uid' => $_SESSION['user_id']]);

        $db->commit();
        jsonResponse(true, 'Profile details updated successfully.');
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(false, $e->getMessage(), [], 500);
    }
}

jsonResponse(false, 'Action not recognized.');

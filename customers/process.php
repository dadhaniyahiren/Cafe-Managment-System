<?php
/**
 * Customer management backend processor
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

if ($action === 'list') {
    try {
        $stmt = $db->query("SELECT * FROM customers ORDER BY name");
        $customers = $stmt->fetchAll();
        jsonResponse(true, 'Customers list retrieved.', $customers);
    } catch (PDOException $e) {
        jsonResponse(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}

if ($action === 'get') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(false, 'Invalid customer ID.');
    }
    try {
        $stmt = $db->prepare("SELECT * FROM customers WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $customer = $stmt->fetch();
        if ($customer) {
            // Fetch order history summary
            $histStmt = $db->prepare("SELECT COUNT(*) as total_orders, SUM(grand_total) as total_spent FROM orders WHERE customer_id = :cid AND status = 'completed'");
            $histStmt->execute(['cid' => $id]);
            $history = $histStmt->fetch();
            $customer['total_orders'] = (int)($history['total_orders'] ?? 0);
            $customer['total_spent'] = (float)($history['total_spent'] ?? 0.00);

            jsonResponse(true, 'Customer details retrieved.', $customer);
        }
        jsonResponse(false, 'Customer not found.');
    } catch (PDOException $e) {
        jsonResponse(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}

if ($action === 'save') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        jsonResponse(false, 'Invalid security token.');
    }

    $id = (int)($_POST['id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $memberSince = sanitize($_POST['member_since'] ?? '');

    // Validation
    if (empty($name)) {
        jsonResponse(false, 'Customer name is required.');
    }
    if (empty($phone)) {
        jsonResponse(false, 'Phone number is required.');
    }
    if (!validate_phone($phone)) {
        jsonResponse(false, 'Please enter a valid 10-digit phone number.');
    }
    if (!empty($email) && !validate_email($email)) {
        jsonResponse(false, 'Please enter a valid email address.');
    }
    if (empty($memberSince)) {
        $memberSince = date('Y-m-d');
    }

    try {
        // Check for duplicate phone
        $dupStmt = $db->prepare("SELECT id FROM customers WHERE phone = :phone AND id != :id LIMIT 1");
        $dupStmt->execute(['phone' => $phone, 'id' => $id]);
        if ($dupStmt->fetch()) {
            jsonResponse(false, 'A customer with this phone number already exists.');
        }

        if ($id > 0) {
            // Update
            $stmt = $db->prepare("UPDATE customers SET name = :name, phone = :phone, email = :email, address = :address, member_since = :member_since WHERE id = :id");
            $stmt->execute([
                'name' => $name,
                'phone' => $phone,
                'email' => $email ?: null,
                'address' => $address ?: null,
                'member_since' => $memberSince,
                'id' => $id
            ]);
            jsonResponse(true, 'Customer updated successfully.');
        } else {
            // Create
            $stmt = $db->prepare("INSERT INTO customers (name, phone, email, address, member_since) VALUES (:name, :phone, :email, :address, :member_since)");
            $stmt->execute([
                'name' => $name,
                'phone' => $phone,
                'email' => $email ?: null,
                'address' => $address ?: null,
                'member_since' => $memberSince
            ]);
            jsonResponse(true, 'Customer registered successfully.');
        }
    } catch (PDOException $e) {
        jsonResponse(false, 'Database Error: ' . $e->getMessage(), [], 500);
    }
}

if ($action === 'delete') {
    // Check if user is admin (only admin can delete customers to preserve integrity)
    if (!$auth->isAdmin()) {
        jsonResponse(false, 'Unauthorized. Admin privileges required to delete customer profiles.', [], 403);
    }

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(false, 'Invalid customer ID.');
    }

    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        jsonResponse(false, 'Invalid security token.');
    }

    try {
        $stmt = $db->prepare("DELETE FROM customers WHERE id = :id");
        $stmt->execute(['id' => $id]);
        jsonResponse(true, 'Customer profile deleted successfully.');
    } catch (PDOException $e) {
        jsonResponse(false, 'Cannot delete customer. They have order transaction histories.', [], 500);
    }
}

jsonResponse(false, 'Action not recognized.');

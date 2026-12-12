<?php
/**
 * Table management backend processor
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
        $stmt = $db->query("SELECT * FROM tables ORDER BY LENGTH(table_number), table_number");
        $tables = $stmt->fetchAll();
        jsonResponse(true, 'Tables retrieved.', $tables);
    } catch (PDOException $e) {
        jsonResponse(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}

if ($action === 'get') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(false, 'Invalid table ID.');
    }
    try {
        $stmt = $db->prepare("SELECT * FROM tables WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $table = $stmt->fetch();
        if ($table) {
            jsonResponse(true, 'Table details retrieved.', $table);
        }
        jsonResponse(false, 'Table not found.');
    } catch (PDOException $e) {
        jsonResponse(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}

// Save table (Admin only)
if ($action === 'save') {
    if (!$auth->isAdmin()) {
        jsonResponse(false, 'Unauthorized. Admin privileges required.', [], 403);
    }

    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        jsonResponse(false, 'Invalid security token.');
    }

    $id = (int)($_POST['id'] ?? 0);
    $tableNumber = sanitize($_POST['table_number'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 2);
    $location = sanitize($_POST['location'] ?? 'Indoor');
    $status = sanitize($_POST['status'] ?? 'available');

    if (empty($tableNumber)) {
        jsonResponse(false, 'Table number/label is required.');
    }
    if ($capacity <= 0) {
        jsonResponse(false, 'Capacity must be at least 1.');
    }

    try {
        // Check duplication
        $dupStmt = $db->prepare("SELECT id FROM tables WHERE table_number = :num AND id != :id LIMIT 1");
        $dupStmt->execute(['num' => $tableNumber, 'id' => $id]);
        if ($dupStmt->fetch()) {
            jsonResponse(false, 'Table number already exists.');
        }

        if ($id > 0) {
            $stmt = $db->prepare("UPDATE tables SET table_number = :num, capacity = :cap, location = :loc, status = :status WHERE id = :id");
            $stmt->execute([
                'num' => $tableNumber,
                'cap' => $capacity,
                'loc' => $location,
                'status' => $status,
                'id' => $id
            ]);
            jsonResponse(true, 'Table updated successfully.');
        } else {
            $stmt = $db->prepare("INSERT INTO tables (table_number, capacity, location, status) VALUES (:num, :cap, :loc, :status)");
            $stmt->execute([
                'num' => $tableNumber,
                'cap' => $capacity,
                'loc' => $location,
                'status' => $status
            ]);
            jsonResponse(true, 'Table added successfully.');
        }
    } catch (PDOException $e) {
        jsonResponse(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}

// Update Status quick action (Available to staff and admin)
if ($action === 'update_status') {
    $id = (int)($_POST['id'] ?? 0);
    $status = sanitize($_POST['status'] ?? '');
    
    $allowedStatuses = ['available', 'occupied', 'reserved', 'cleaning'];
    if (!in_array($status, $allowedStatuses)) {
        jsonResponse(false, 'Invalid table status.');
    }

    try {
        $stmt = $db->prepare("UPDATE tables SET status = :status WHERE id = :id");
        $stmt->execute(['status' => $status, 'id' => $id]);
        jsonResponse(true, 'Table status updated to ' . ucfirst($status) . '.');
    } catch (PDOException $e) {
        jsonResponse(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}

// Delete table (Admin only)
if ($action === 'delete') {
    if (!$auth->isAdmin()) {
        jsonResponse(false, 'Unauthorized. Admin privileges required.', [], 403);
    }

    $id = (int)($_POST['id'] ?? 0);
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        jsonResponse(false, 'Invalid security token.');
    }

    try {
        $stmt = $db->prepare("DELETE FROM tables WHERE id = :id");
        $stmt->execute(['id' => $id]);
        jsonResponse(true, 'Table deleted successfully.');
    } catch (PDOException $e) {
        jsonResponse(false, 'Cannot delete table. It is associated with orders.', [], 500);
    }
}

jsonResponse(false, 'Action not recognized.');

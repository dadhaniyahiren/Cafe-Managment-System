<?php
/**
 * Employee management backend processor (Admin only)
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/database/Database.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireAdmin(); // STRICT AUTHORIZATION

$db = Database::getInstance()->getConnection();
$action = $_GET['action'] ?? '';

if ($action === 'list') {
    try {
        $stmt = $db->query("
            SELECT e.*, u.username as linked_username 
            FROM employees e 
            LEFT JOIN users u ON e.user_id = u.id 
            ORDER BY e.name
        ");
        $employees = $stmt->fetchAll();
        jsonResponse(true, 'Employees retrieved.', $employees);
    } catch (PDOException $e) {
        jsonResponse(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}

if ($action === 'get') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(false, 'Invalid employee ID.');
    }
    try {
        $stmt = $db->prepare("
            SELECT e.*, u.username as linked_username, u.email as user_email
            FROM employees e 
            LEFT JOIN users u ON e.user_id = u.id 
            WHERE e.id = :id LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $employee = $stmt->fetch();
        if ($employee) {
            jsonResponse(true, 'Employee details retrieved.', $employee);
        }
        jsonResponse(false, 'Employee not found.');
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
    $role = sanitize($_POST['role'] ?? '');
    $salary = (float)($_POST['salary'] ?? 0.00);
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $joiningDate = sanitize($_POST['joining_date'] ?? '');
    $status = sanitize($_POST['status'] ?? 'active');

    // User Account details if checked
    $createAccount = isset($_POST['create_account']);
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $userRole = sanitize($_POST['user_role'] ?? 'staff');

    // Validation
    if (empty($name)) {
        jsonResponse(false, 'Full name is required.');
    }
    if (empty($role)) {
        jsonResponse(false, 'Role is required.');
    }
    if ($salary <= 0) {
        jsonResponse(false, 'Salary must be greater than zero.');
    }
    if (!validate_phone($phone)) {
        jsonResponse(false, 'Please enter a valid 10-digit phone number.');
    }
    if (!validate_email($email)) {
        jsonResponse(false, 'Please enter a valid email address.');
    }
    if (empty($joiningDate)) {
        $joiningDate = date('Y-m-d');
    }

    try {
        $db->beginTransaction();

        $userId = null;

        // If create account is checked, handle User details
        if ($createAccount && $id === 0) { // Account creation allowed only during initial registration
            if (empty($username) || empty($password)) {
                throw new Exception("Username and password are required for login credentials.");
            }

            // Check duplicate username
            $dupUser = $db->prepare("SELECT id FROM users WHERE username = :name LIMIT 1");
            $dupUser->execute(['name' => $username]);
            if ($dupUser->fetch()) {
                throw new Exception("Username already exists.");
            }

            // Create User Record
            $passHash = password_hash($password, PASSWORD_BCRYPT);
            $insUser = $db->prepare("
                INSERT INTO users (username, password_hash, email, role, status)
                VALUES (:uname, :pass, :email, :role, :status)
            ");
            $insUser->execute([
                'uname' => $username,
                'pass' => $passHash,
                'email' => $email,
                'role' => $userRole,
                'status' => $status
            ]);
            $userId = $db->lastInsertId();
        }

        if ($id > 0) {
            // Update Employee details
            // Fetch employee first to check for existing linked user
            $empStmt = $db->prepare("SELECT user_id FROM employees WHERE id = :id LIMIT 1");
            $empStmt->execute(['id' => $id]);
            $existingEmp = $empStmt->fetch();
            
            $stmt = $db->prepare("
                UPDATE employees 
                SET name = :name, role = :role, salary = :salary, phone = :phone, email = :email, joining_date = :joining, status = :status 
                WHERE id = :id
            ");
            $stmt->execute([
                'name' => $name,
                'role' => $role,
                'salary' => $salary,
                'phone' => $phone,
                'email' => $email,
                'joining' => $joiningDate,
                'status' => $status,
                'id' => $id
            ]);

            // Sync status of linked user
            if ($existingEmp && $existingEmp['user_id']) {
                $updUser = $db->prepare("UPDATE users SET status = :status WHERE id = :uid");
                $updUser->execute(['status' => $status, 'uid' => $existingEmp['user_id']]);
            }

            $db->commit();
            jsonResponse(true, 'Employee profile updated successfully.');
        } else {
            // Create Employee profile
            $stmt = $db->prepare("
                INSERT INTO employees (user_id, name, role, salary, phone, email, joining_date, status)
                VALUES (:uid, :name, :role, :salary, :phone, :email, :joining, :status)
            ");
            $stmt->execute([
                'uid' => $userId,
                'name' => $name,
                'role' => $role,
                'salary' => $salary,
                'phone' => $phone,
                'email' => $email,
                'joining' => $joiningDate,
                'status' => $status
            ]);

            $db->commit();
            jsonResponse(true, 'Employee registered successfully.');
        }
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(false, $e->getMessage(), [], 500);
    }
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        jsonResponse(false, 'Invalid security token.');
    }

    try {
        $db->beginTransaction();

        // Get linked user ID
        $empStmt = $db->prepare("SELECT user_id FROM employees WHERE id = :id LIMIT 1");
        $empStmt->execute(['id' => $id]);
        $emp = $empStmt->fetch();

        if ($emp) {
            // Delete employee
            $delEmp = $db->prepare("DELETE FROM employees WHERE id = :id");
            $delEmp->execute(['id' => $id]);

            // Delete associated user record if exists
            if ($emp['user_id']) {
                $delUser = $db->prepare("DELETE FROM users WHERE id = :uid");
                $delUser->execute(['uid' => $emp['user_id']]);
            }

            $db->commit();
            jsonResponse(true, 'Employee and login credentials deleted.');
        }
        jsonResponse(false, 'Employee profile not found.');
    } catch (PDOException $e) {
        $db->rollBack();
        jsonResponse(false, 'Cannot delete employee. Records are linked in database transactions.', [], 500);
    }
}

jsonResponse(false, 'Action not recognized.');

<?php
/**
 * Menu management backend processor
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

// Handle Read operations (Available for all staff/admins)
if ($action === 'list') {
    try {
        $stmt = $db->query("SELECT * FROM menu ORDER BY category, name");
        $items = $stmt->fetchAll();
        jsonResponse(true, 'Menu items retrieved.', $items);
    } catch (PDOException $e) {
        jsonResponse(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}

if ($action === 'get') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(false, 'Invalid item ID.');
    }
    try {
        $stmt = $db->prepare("SELECT * FROM menu WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $item = $stmt->fetch();
        if ($item) {
            jsonResponse(true, 'Item retrieved.', $item);
        }
        jsonResponse(false, 'Item not found.');
    } catch (PDOException $e) {
        jsonResponse(false, 'Database error: ' . $e->getMessage(), [], 500);
    }
}

// Write actions (Admin Only)
if (!$auth->isAdmin()) {
    jsonResponse(false, 'Unauthorized. Admin privilege required.', [], 403);
}

if ($action === 'save') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        jsonResponse(false, 'Invalid security token.');
    }

    $id = (int)($_POST['id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $category = sanitize($_POST['category'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0.00);
    $isAvailable = isset($_POST['is_available']) ? 1 : 0;

    // Validation
    if (empty($name)) {
        jsonResponse(false, 'Name is required.');
    }
    if (empty($category)) {
        jsonResponse(false, 'Category is required.');
    }
    if ($price <= 0) {
        jsonResponse(false, 'Price must be greater than zero.');
    }

    // Handle Image Upload
    $imageUrl = $_POST['existing_image'] ?? '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['image']['tmp_name'];
        $fileName = $_FILES['image']['name'];
        $fileSize = $_FILES['image']['size'];
        $fileType = $_FILES['image']['type'];
        
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            if ($fileSize < 2 * 1024 * 1024) { // 2MB Limit
                $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                
                $uploadFileDir = dirname(__DIR__) . '/assets/uploads/';
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }
                
                $dest_path = $uploadFileDir . $newFileName;
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $imageUrl = 'assets/uploads/' . $newFileName;
                    
                    // Delete old image if it exists and is different
                    if (!empty($_POST['existing_image']) && file_exists(dirname(__DIR__) . '/' . $_POST['existing_image'])) {
                        unlink(dirname(__DIR__) . '/' . $_POST['existing_image']);
                    }
                } else {
                    jsonResponse(false, 'Error moving the uploaded file.');
                }
            } else {
                jsonResponse(false, 'Upload failed. Image size must be less than 2MB.');
            }
        } else {
            jsonResponse(false, 'Upload failed. Allowed extensions: ' . implode(',', $allowedExtensions));
        }
    }

    try {
        if ($id > 0) {
            // Update
            $stmt = $db->prepare("UPDATE menu SET name = :name, category = :category, description = :description, price = :price, image_url = :image_url, is_available = :is_available WHERE id = :id");
            $stmt->execute([
                'name' => $name,
                'category' => $category,
                'description' => $description,
                'price' => $price,
                'image_url' => $imageUrl ?: null,
                'is_available' => $isAvailable,
                'id' => $id
            ]);
            jsonResponse(true, 'Menu item updated successfully.');
        } else {
            // Create
            $stmt = $db->prepare("INSERT INTO menu (name, category, description, price, image_url, is_available) VALUES (:name, :category, :description, :price, :image_url, :is_available)");
            $stmt->execute([
                'name' => $name,
                'category' => $category,
                'description' => $description,
                'price' => $price,
                'image_url' => $imageUrl ?: null,
                'is_available' => $isAvailable
            ]);
            jsonResponse(true, 'Menu item added successfully.');
        }
    } catch (PDOException $e) {
        jsonResponse(false, 'Database Error: ' . $e->getMessage(), [], 500);
    }
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(false, 'Invalid item ID.');
    }
    
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        jsonResponse(false, 'Invalid security token.');
    }

    try {
        // Fetch item first to delete image file
        $stmt = $db->prepare("SELECT image_url FROM menu WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $item = $stmt->fetch();
        
        if ($item) {
            if (!empty($item['image_url']) && file_exists(dirname(__DIR__) . '/' . $item['image_url'])) {
                unlink(dirname(__DIR__) . '/' . $item['image_url']);
            }
            
            $del = $db->prepare("DELETE FROM menu WHERE id = :id");
            $del->execute(['id' => $id]);
            jsonResponse(true, 'Menu item deleted successfully.');
        }
        jsonResponse(false, 'Menu item not found.');
    } catch (PDOException $e) {
        jsonResponse(false, 'Cannot delete item. It may be linked to active orders.', [], 500);
    }
}

jsonResponse(false, 'Action not recognized.');

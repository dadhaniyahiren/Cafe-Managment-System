<?php
/**
 * Customer Self-Service Receipt View - Isolated & Secure
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/database/Database.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

$currentUser = $auth->currentUser();
if ($currentUser['role'] !== 'customer') {
    header('Location: ' . BASE_URL . '/billing/invoice.php?id=' . ($_GET['id'] ?? 0));
    exit();
}

$db = Database::getInstance()->getConnection();
$orderId = (int)($_GET['id'] ?? 0);
if ($orderId <= 0) {
    die("Invalid Receipt ID.");
}

// Fetch Order Details and verify it belongs to this customer
$stmt = $db->prepare("
    SELECT o.*, c.name as customer_name, c.phone as customer_phone, c.email as customer_email, c.address as customer_address, t.table_number, u.username as staff_name, c.user_id as customer_uid
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN tables t ON o.table_id = t.id
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.id = :id LIMIT 1
");
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    die("Receipt not found.");
}

// Security Check: Customer can only view their own receipts
if ($order['customer_uid'] != $currentUser['id']) {
    die("Access Denied. You can only view your own receipts.");
}

// Fetch Order Items
$itemStmt = $db->prepare("
    SELECT oi.*, m.name as item_name
    FROM order_items oi
    JOIN menu m ON oi.menu_item_id = m.id
    WHERE oi.order_id = :oid
");
$itemStmt->execute(['oid' => $orderId]);
$items = $itemStmt->fetchAll();

// Fetch Payment Details
$payStmt = $db->prepare("SELECT * FROM payments WHERE order_id = :oid ORDER BY id DESC LIMIT 1");
$payStmt->execute(['oid' => $orderId]);
$payment = $payStmt->fetch();

// Fetch System Settings
$settingsStmt = $db->query("SELECT * FROM settings LIMIT 1");
$settings = $settingsStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt <?php echo e($order['order_number']); ?> - CORNER</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom Style CSS -->
    <link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background-color: #0c0c0c;
            color: #f5f5f7;
            padding: 50px 0;
        }
        .receipt-card {
            background-color: #121212;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 0;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }
        .receipt-header {
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 25px;
            margin-bottom: 30px;
        }
        @media print {
            body {
                background-color: #ffffff;
                color: #000000;
                padding: 0;
            }
            .receipt-card {
                border: none;
                box-shadow: none;
                padding: 0;
                background-color: #ffffff;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <div class="container" style="max-width: 800px;">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <a href="orders.php" class="btn btn-outline-secondary py-2 px-3 fw-bold">
                <i class="fas fa-arrow-left me-2"></i>Back to My Orders
            </a>
            <button class="btn btn-primary py-2 px-4 fw-bold" onclick="window.print()">
                <i class="fas fa-print me-2"></i>Print Receipt
            </button>
        </div>

        <div class="receipt-card">
            <!-- Header -->
            <div class="receipt-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h3 class="fw-bold mb-1 text-uppercase text-primary" style="font-family: 'Bebas Neue', sans-serif !important; font-size: 2.5rem; letter-spacing: 1px;">
                        <i class="fas fa-mug-hot me-2"></i>CORNER
                    </h3>
                    <p class="text-secondary small mb-0 serif-italic">Cosmic Cafe Experience</p>
                </div>
                <div class="text-md-end">
                    <h5 class="fw-bold mb-1" style="font-family: 'Bebas Neue', sans-serif !important; font-size: 1.5rem;">RECEIPT</h5>
                    <p class="text-secondary small mb-0">Invoice No: <strong class="text-white"><?php echo e($order['order_number']); ?></strong></p>
                    <p class="text-secondary small mb-0">Date: <?php echo $order['created_at']; ?></p>
                </div>
            </div>

            <!-- Details metadata -->
            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <span class="text-secondary small text-uppercase fw-bold d-block mb-2">Billed To</span>
                    <h5 class="fw-bold mb-1 text-white"><?php echo e($order['customer_name'] ?? 'Guest Customer'); ?></h5>
                    <p class="text-secondary small mb-0">Phone: <?php echo e($order['customer_phone'] ?? 'N/A'); ?></p>
                    <p class="text-secondary small mb-0">Email: <?php echo e($order['customer_email'] ?? 'N/A'); ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <span class="text-secondary small text-uppercase fw-bold d-block mb-2">Service Info</span>
                    <p class="text-secondary small mb-1">Order Option: <strong class="text-white"><?php echo $order['order_type'] === 'takeaway' ? 'Takeaway (For Home)' : 'Dine-in (At Table ' . e($order['table_number']) . ')'; ?></strong></p>
                    <p class="text-secondary small mb-0">Payment Method: <span class="text-uppercase text-white"><?php echo e($order['payment_method'] ?? 'cash'); ?></span></p>
                    <p class="text-secondary small mb-0">
                        Payment Status: 
                        <?php
                        $payStatus = $payment['payment_status'] ?? 'pending';
                        $badgeClass = 'bg-warning text-dark';
                        if ($payStatus === 'completed' || $payStatus === 'paid') {
                            $badgeClass = 'bg-success';
                            $payStatus = 'Paid';
                        } elseif ($payStatus === 'failed') {
                            $badgeClass = 'bg-danger';
                        }
                        ?>
                        <span class="badge <?php echo $badgeClass; ?> text-capitalize">
                            <?php echo $payStatus; ?>
                        </span>
                    </p>
                </div>
            </div>

            <!-- Receipt Items Grid -->
            <div class="table-responsive mb-4">
                <table class="table align-middle">
                    <thead>
                        <tr class="text-secondary text-uppercase small fw-bold">
                            <th class="ps-0" style="width: 50px;">#</th>
                            <th>Menu Item</th>
                            <th class="text-end">Unit Price</th>
                            <th class="text-center" style="width: 80px;">Qty</th>
                            <th class="text-end pe-0" style="width: 120px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $idx => $item): ?>
                            <tr>
                                <td class="ps-0 text-secondary"><?php echo $idx + 1; ?></td>
                                <td>
                                    <div class="fw-bold text-white"><?php echo e($item['item_name']); ?></div>
                                    <?php if (!empty($item['notes'])): ?>
                                        <div class="small text-secondary italic">Note: <?php echo e($item['notes']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">₹ <?php echo number_format($item['price'], 2); ?></td>
                                <td class="text-center"><?php echo $item['quantity']; ?></td>
                                <td class="text-end pe-0 fw-bold">₹ <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Computations Summary -->
            <div class="row justify-content-end">
                <div class="col-md-5">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary small">Subtotal</span>
                        <span class="fw-bold">₹ <?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary small">GST (5%)</span>
                        <span class="fw-bold">₹ <?php echo number_format($order['gst_amount'], 2); ?></span>
                    </div>
                    <hr class="my-2 border-secondary opacity-15">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold fs-6">Grand Total</span>
                        <span class="fw-bold text-primary fs-4">₹ <?php echo number_format($order['grand_total'], 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>

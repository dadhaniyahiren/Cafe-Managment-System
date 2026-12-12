<?php
/**
 * Printable & Downloadable Invoice View
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/database/Database.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireLogin();

$auth = new Auth();
$db = Database::getInstance()->getConnection();

$orderId = (int)($_GET['id'] ?? 0);
if ($orderId <= 0) {
    die("Invalid Order ID.");
}

// Fetch Order Details
$stmt = $db->prepare("
    SELECT o.*, c.name as customer_name, c.phone as customer_phone, c.email as customer_email, c.address as customer_address, t.table_number, u.username as staff_name
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN tables t ON o.table_id = t.id
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.id = :id LIMIT 1
");
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    die("Order not found.");
}

$currentUser = $auth->currentUser();
if ($currentUser && $currentUser['role'] === 'customer') {
    header('Location: ' . BASE_URL . '/customer/receipt.php?id=' . $orderId);
    exit();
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

// Fetch Cafe Settings
$setStmt = $db->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
$settings = $setStmt->fetch();

$pageTitle = "Invoice " . $order['order_number'];
include dirname(__DIR__) . '/includes/layouts/header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 no-print">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <a href="<?php echo BASE_URL; ?>/orders/index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Back to Orders
                </a>
            </div>
            <div>
                <button type="button" class="btn btn-primary me-2" onclick="window.print()">
                    <i class="fas fa-print me-1"></i> Print Invoice
                </button>
            </div>
        </div>
    </div>

    <!-- Print area block -->
    <div class="card shadow-sm" id="invoice-print-area">
        <div class="card-body p-5">
            <!-- Header Header -->
            <div class="row mb-4 align-items-center">
                <div class="col-sm-6">
                    <div class="d-flex align-items-center mb-3">
                        <i class="fas fa-mug-hot fa-3x text-primary me-3"></i>
                        <div>
                            <h3 class="fw-bold mb-0 text-dark"><?php echo e($settings['cafe_name']); ?></h3>
                            <span class="text-secondary small">Cosmic Cafe Experience</span>
                        </div>
                    </div>
                    <p class="text-secondary small mb-0">
                        <strong>Address:</strong> <?php echo nl2br(e($settings['cafe_address'])); ?><br>
                        <strong>Phone:</strong> <?php echo e($settings['cafe_phone']); ?> | 
                        <strong>Email:</strong> <?php echo e($settings['cafe_email']); ?>
                    </p>
                </div>
                <div class="col-sm-6 text-sm-end mt-4 mt-sm-0">
                    <h3 class="text-muted text-uppercase mb-2" style="letter-spacing: 1px;">INVOICE</h3>
                    <div class="text-secondary small">
                        <strong>Invoice No:</strong> <span class="fw-bold text-dark"><?php echo e($order['order_number']); ?></span><br>
                        <strong>Date:</strong> <?php echo e($order['created_at']); ?><br>
                        <strong>Server:</strong> <?php echo e($order['staff_name'] ?: 'System'); ?><br>
                        <strong>Order Option:</strong> <span class="fw-bold text-dark"><?php echo $order['order_type'] === 'takeaway' ? 'Takeaway (For Home)' : 'Dine-in (At Table ' . e($order['table_number']) . ')'; ?></span>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <!-- Customer & Payment Metadata -->
            <div class="row mb-5">
                <div class="col-sm-6">
                    <h6 class="text-muted text-uppercase small fw-bold mb-3">Billed To</h6>
                    <div class="text-secondary small">
                        <h5 class="fw-bold text-dark mb-1"><?php echo e($order['customer_name'] ?? 'Walk-in Customer'); ?></h5>
                        <?php if ($order['customer_phone']): ?>
                            <strong>Phone:</strong> <?php echo e($order['customer_phone']); ?><br>
                        <?php endif; ?>
                        <?php if ($order['customer_email']): ?>
                            <strong>Email:</strong> <?php echo e($order['customer_email']); ?><br>
                        <?php endif; ?>
                        <?php if ($order['customer_address']): ?>
                            <strong>Address:</strong> <?php echo e($order['customer_address']); ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-sm-6 text-sm-end mt-4 mt-sm-0">
                    <h6 class="text-muted text-uppercase small fw-bold mb-3">Payment Info</h6>
                    <div class="text-secondary small">
                        <strong>Payment Status:</strong> 
                        <?php
                        $payStatus = $payment['payment_status'] ?? 'pending';
                        $badgeClass = 'bg-warning text-dark';
                        if ($payStatus === 'completed') $badgeClass = 'bg-success';
                        elseif ($payStatus === 'failed') $badgeClass = 'bg-danger';
                        elseif ($payStatus === 'refunded') $badgeClass = 'bg-secondary';
                        ?>
                        <span class="badge <?php echo $badgeClass; ?> text-capitalize"><?php echo $payStatus; ?></span><br>
                        
                        <strong>Method:</strong> <span class="text-capitalize"><?php echo e($payment['payment_method'] ?? 'N/A'); ?></span><br>
                        
                        <?php if (!empty($payment['transaction_id'])): ?>
                            <strong>Transaction ID:</strong> <span class="text-dark font-monospace"><?php echo e($payment['transaction_id']); ?></span><br>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Items Table -->
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr class="table-light">
                            <th class="text-center" style="width: 50px;">#</th>
                            <th>Menu Item</th>
                            <th class="text-end" style="width: 120px;">Unit Price</th>
                            <th class="text-center" style="width: 80px;">Qty</th>
                            <th class="text-end" style="width: 140px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $idx = 1;
                        $calcSubtotal = 0.00;
                        foreach ($items as $item): 
                            $lineTotal = $item['price'] * $item['quantity'];
                            $calcSubtotal += $lineTotal;
                        ?>
                            <tr>
                                <td class="text-center"><?php echo $idx++; ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?php echo e($item['item_name']); ?></div>
                                    <?php if ($item['notes']): ?>
                                        <small class="text-secondary italic">Note: <?php echo e($item['notes']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end"><?php echo format_price($item['price']); ?></td>
                                <td class="text-center"><?php echo $item['quantity']; ?></td>
                                <td class="text-end fw-bold"><?php echo format_price($lineTotal); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Calculation Columns -->
            <div class="row justify-content-end">
                <div class="col-sm-6 col-md-5 text-end">
                    <table class="table table-sm table-borderless">
                        <tr>
                            <td class="text-secondary text-end">Subtotal:</td>
                            <td class="fw-bold text-dark w-50"><?php echo format_price($order['total_amount']); ?></td>
                        </tr>
                        <?php if ($order['discount_amount'] > 0): ?>
                            <tr>
                                <td class="text-secondary text-end">Discount:</td>
                                <td class="fw-bold text-danger">- <?php echo format_price($order['discount_amount']); ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td class="text-secondary text-end">GST (<?php echo (float)$settings['gst_percentage']; ?>%):</td>
                            <td class="fw-bold text-dark"><?php echo format_price($order['gst_amount']); ?></td>
                        </tr>
                        <tr class="border-top">
                            <td class="fw-bold fs-5 text-end py-3">Grand Total:</td>
                            <td class="fw-bold fs-5 text-primary py-3"><?php echo format_price($order['grand_total']); ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <hr class="my-4">

            <!-- Footer Message & Payment Reference QR -->
            <div class="row align-items-center">
                <div class="col-sm-8 text-center text-sm-start">
                    <p class="mb-1 fw-bold text-dark">Thank you for dining with us!</p>
                    <p class="text-secondary small mb-0">Invoice generated electronically. Please scan the QR reference code on the right for payment or feedback records.</p>
                </div>
                <div class="col-sm-4 text-center text-sm-end mt-3 mt-sm-0">
                    <!-- Dynamic UPI / Reference QR code placeholder using quickchart api -->
                    <?php 
                    $qrText = "upi://pay?pa=cafe@upi&pn=" . urlencode($settings['cafe_name']) . "&am=" . $order['grand_total'] . "&tr=" . $order['order_number'] . "&cu=INR";
                    $qrUrl = "https://quickchart.io/qr?text=" . urlencode($qrText) . "&size=100&margin=0";
                    ?>
                    <img src="<?php echo $qrUrl; ?>" alt="Payment QR" class="img-thumbnail" style="width: 100px; height: 100px;">
                    <div class="text-muted small mt-1">Scan to Pay Reference</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Settlement action triggers (visible only if payment status is pending) -->
    <?php if ($payStatus === 'pending' || !$payment): ?>
    <div class="card mt-4 shadow-sm border-warning no-print">
        <div class="card-header bg-warning text-dark py-3">
            <i class="fas fa-exclamation-triangle me-2"></i><strong>Payment Required</strong>
        </div>
        <div class="card-body p-4">
            <p class="text-secondary">This order is placed but payment is currently in pending status. Select a payment option below to resolve the bill balance.</p>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-success px-4" onclick="settleBill('cash')">
                    <i class="fas fa-money-bill-wave me-2"></i>Settle with Cash
                </button>
                <button type="button" class="btn btn-info text-white px-4" onclick="settleBill('card')">
                    <i class="fas fa-credit-card me-2"></i>Settle with Card
                </button>
                <button type="button" class="btn btn-primary px-4" onclick="settleBillRazorpay()">
                    <i class="fab fa-cc-amazon-pay me-2"></i>Settle with Razorpay
                </button>
            </div>
            
            <form id="settlementForm" class="d-none">
                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            </form>
        </div>
    </div>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
    function settleBill(method) {
        Swal.fire({
            title: 'Confirm Payment',
            text: `Mark this bill as fully settled using ${method.toUpperCase()}?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, settle'
        }).then((result) => {
            if (result.isConfirmed) {
                showSpinner();
                const formData = new FormData();
                formData.append('order_id', <?php echo $order['id']; ?>);
                formData.append('payment_method', method);
                formData.append('csrf_token', getCsrfToken());

                fetch('process.php?action=settle', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json())
                .then(data => {
                    hideSpinner();
                    if (data.success) {
                        Swal.fire('Settled!', data.message, 'success').then(() => {
                            window.location.reload();
                        });
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(() => {
                    hideSpinner();
                    Swal.fire('Error', 'Failed to submit billing settlement.', 'error');
                });
            }
        });
    }

    function settleBillRazorpay() {
        const orderData = {
            order_id: <?php echo $order['id']; ?>,
            grand_total: <?php echo $order['grand_total']; ?>,
            order_number: "<?php echo $order['order_number']; ?>"
        };
        initiateRazorpayPayment(orderData);
    }
    
    // Fallbacks from POS scripts
    function initiateRazorpayPayment(orderData) {
        showSpinner();
        fetch(`../razorpay/create_order.php?order_id=${orderData.order_id}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            hideSpinner();
            if (data.success) {
                const options = {
                    key: data.data.razorpay_key,
                    amount: data.data.amount,
                    currency: "INR",
                    name: data.data.cafe_name,
                    description: `Bill Payment - ${orderData.order_number}`,
                    order_id: data.data.razorpay_order_id,
                    handler: function (response) {
                        verifyRazorpayPayment(response, orderData.order_id);
                    },
                    prefill: {
                        name: "<?php echo e($order['customer_name'] ?? 'Walk-in'); ?>",
                        email: "<?php echo e($order['customer_email'] ?? 'customer@example.com'); ?>",
                        contact: "<?php echo e($order['customer_phone'] ?? ''); ?>"
                    },
                    theme: { color: "#6366f1" },
                    modal: {
                        ondismiss: function () {
                            Swal.fire('Payment Cancelled', 'Razorpay transaction was closed.', 'warning');
                        }
                    }
                };
                const rzp = new Razorpay(options);
                rzp.open();
            } else {
                Swal.fire('Configuration missing', data.message, 'error');
            }
        });
    }

    function verifyRazorpayPayment(response, orderId) {
        showSpinner();
        const formData = new FormData();
        formData.append('order_id', orderId);
        formData.append('razorpay_payment_id', response.razorpay_payment_id);
        formData.append('razorpay_order_id', response.razorpay_order_id);
        formData.append('razorpay_signature', response.razorpay_signature);
        formData.append('csrf_token', getCsrfToken());

        fetch('../razorpay/verify.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            hideSpinner();
            if (data.success) {
                Swal.fire('Payment Successful!', data.message, 'success').then(() => {
                    window.location.reload();
                });
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        });
    }
    </script>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__) . '/includes/layouts/footer.php'; ?>

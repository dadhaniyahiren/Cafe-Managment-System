<?php
/**
 * Customer Self Order History and Live Tracking
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/database/Database.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireCustomer(); // STRICT VERIFICATION

$auth = new Auth();
$currentUser = $auth->currentUser();
$customerId = $_SESSION['customer_id'] ?? 0;

$db = Database::getInstance()->getConnection();

try {
    // 1. Fetch Active Orders (pending, preparing, served)
    $actStmt = $db->prepare("
        SELECT o.*, t.table_number, p.payment_status, p.payment_method
        FROM orders o
        LEFT JOIN tables t ON o.table_id = t.id
        LEFT JOIN payments p ON p.order_id = o.id
        WHERE o.customer_id = :cid AND o.status IN ('pending', 'preparing', 'served')
        ORDER BY o.created_at DESC
    ");
    $actStmt->execute(['cid' => $customerId]);
    $activeOrders = $actStmt->fetchAll();

    // 2. Fetch Past Orders (completed, cancelled)
    $pastStmt = $db->prepare("
        SELECT o.*, t.table_number, p.payment_status, p.payment_method
        FROM orders o
        LEFT JOIN tables t ON o.table_id = t.id
        LEFT JOIN payments p ON p.order_id = o.id
        WHERE o.customer_id = :cid AND o.status IN ('completed', 'cancelled')
        ORDER BY o.created_at DESC
    ");
    $pastStmt->execute(['cid' => $customerId]);
    $pastOrders = $pastStmt->fetchAll();

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - CORNER</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Style CSS -->
    <link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>/assets/css/dashboard.css" rel="stylesheet">
    <style>
        .store-nav {
            background-color: var(--bg-secondary);
            border-bottom: 1px solid var(--border-color);
        }
        .progress-tracker {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            margin: 30px 0;
            padding: 0 10px;
        }
        .progress-tracker::before {
            content: '';
            position: absolute;
            height: 4px;
            background-color: var(--border-color);
            width: 100%;
            top: 50%;
            left: 0;
            transform: translateY(-50%);
            z-index: 1;
        }
        .progress-step {
            z-index: 2;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--bg-primary);
            border: 3px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .progress-step.active {
            border-color: var(--primary-color);
            background-color: var(--primary-color);
            color: #ffffff;
            box-shadow: 0 0 0 5px rgba(99, 102, 241, 0.2);
        }
        .progress-step.completed {
            border-color: #10b981;
            background-color: #10b981;
            color: #ffffff;
        }
        .progress-label {
            font-size: 0.75rem;
            color: var(--text-secondary);
            text-align: center;
            margin-top: 8px;
            font-weight: 500;
        }
        .progress-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
    </style>
</head>
<body>

    <div id="loader-wrapper">
        <div class="cup-loader-container">
            <div class="coffee-cup">
                <div class="cup-liquid-wrapper">
                    <div class="coffee-liquid"></div>
                </div>
            </div>
            <div class="loader-text">Loading CORNER...</div>
        </div>
        <div class="loader-progress-bar-container">
            <div class="loader-progress-bar"></div>
        </div>
        <div class="loader-progress-text-container">
            <span class="loader-progress-text">0</span>
        </div>
    </div>

    <!-- Top Navigation Header -->
    <nav class="navbar navbar-expand-lg store-nav py-3 shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-dark d-flex align-items-center" href="index.php">
                <div class="logo-steam-cup">
                    <div class="steam-container">
                        <div class="steam-line steam-1"></div>
                        <div class="steam-line steam-2"></div>
                        <div class="steam-line steam-3"></div>
                    </div>
                    <div class="logo-cup">
                        <div class="logo-handle"></div>
                    </div>
                </div>
                <span>CORNER</span>
            </a>
            
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#storeNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="storeNavbar">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1 gap-lg-3">
                    <li class="nav-item">
                        <a class="nav-link fw-bold text-secondary" href="index.php"><i class="fas fa-utensils me-1"></i>Order Food</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-bold text-primary" href="orders.php"><i class="fas fa-history me-1"></i>My Orders</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-bold text-secondary" href="profile.php"><i class="fas fa-user-circle me-1"></i>My Profile</a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-3">
                    <button type="button" id="theme-toggle" class="theme-toggle-btn" title="Toggle theme">
                        <i class="fas fa-moon"></i>
                    </button>
                    <a href="../logout.php" class="btn btn-outline-danger btn-sm"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container py-5">
        <div class="mb-4">
            <h3 class="fw-bold text-dark">Order Tracker</h3>
            <p class="text-secondary small">Follow active orders cooking states, and view previous invoice files.</p>
        </div>

        <!-- 1. ACTIVE ORDERS SECTION -->
        <h5 class="fw-bold mb-3 text-dark"><i class="fas fa-spinner fa-spin text-primary me-2"></i>Active Kitchen Orders</h5>
        <div class="row g-4 mb-5">
            <?php if (empty($activeOrders)): ?>
                <div class="col-12">
                    <div class="card p-5 text-center text-secondary shadow-sm">
                        <i class="fas fa-pizza-slice fa-3x mb-3 text-muted"></i>
                        <h5>No Active Orders</h5>
                        <p class="small mb-3">You don't have any meals cooking in the kitchen right now.</p>
                        <a href="index.php" class="btn btn-primary btn-sm px-4 mx-auto rounded-pill">Browse Food Menu</a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($activeOrders as $order): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-light py-3 border-0 d-flex justify-content-between align-items-center">
                                <span class="fw-bold font-monospace"><?php echo e($order['order_number']); ?></span>
                                <span class="badge bg-primary"><?php echo $order['order_type'] === 'takeaway' ? 'Takeaway (For Home)' : 'Dine-in (Table '.$order['table_number'].')'; ?></span>
                            </div>
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-secondary small">Grand Total:</span>
                                    <span class="fw-bold text-primary"><?php echo format_price($order['grand_total']); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-4">
                                    <span class="text-secondary small">Payment Status:</span>
                                    <?php 
                                    $pStatus = $order['payment_status'] ?? 'pending';
                                    $pColor = $pStatus === 'completed' ? 'text-success' : 'text-warning';
                                    ?>
                                    <span class="fw-bold <?php echo $pColor; ?> text-capitalize small"><?php echo $pStatus; ?></span>
                                </div>

                                <!-- Progress Tracker -->
                                <div class="progress-tracker">
                                    <!-- Pending Step -->
                                    <div class="progress-container">
                                        <div class="progress-step <?php echo $order['status'] === 'pending' ? 'active' : 'completed'; ?>">
                                            <i class="fas fa-receipt text-xs"></i>
                                        </div>
                                        <span class="progress-label">Pending</span>
                                    </div>
                                    <!-- Preparing Step -->
                                    <div class="progress-container">
                                        <div class="progress-step <?php echo $order['status'] === 'preparing' ? 'active' : ($order['status'] !== 'pending' ? 'completed' : ''); ?>">
                                            <i class="fas fa-fire-burner text-xs"></i>
                                        </div>
                                        <span class="progress-label">Cooking</span>
                                    </div>
                                    <!-- Served Step -->
                                    <div class="progress-container">
                                        <div class="progress-step <?php echo $order['status'] === 'served' ? 'active' : ''; ?>">
                                            <i class="fas fa-bell text-xs"></i>
                                        </div>
                                        <span class="progress-label">Served</span>
                                    </div>
                                </div>

                                <div class="mt-4 pt-2 d-grid gap-2">
                                    <?php if ($pStatus === 'pending'): ?>
                                        <button type="button" class="btn btn-warning btn-sm text-dark fw-bold" onclick="payOnlineNow(<?php echo $order['id']; ?>, <?php echo $order['grand_total']; ?>, '<?php echo $order['order_number']; ?>')">
                                            <i class="fab fa-cc-amazon-pay me-1"></i>Pay Bill Online
                                        </button>
                                    <?php endif; ?>
                                     <a href="receipt.php?id=<?php echo $order['id']; ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-file-invoice me-1"></i>View Digital Bill</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- 2. PAST COMPLETED ORDERS SECTION -->
        <h5 class="fw-bold mb-3 text-dark"><i class="fas fa-folder-open text-secondary me-2"></i>Past Order History</h5>
        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date & Time</th>
                                <th>Table</th>
                                <th>Grand Total</th>
                                <th>Payment Method</th>
                                <th>Status</th>
                                <th style="width: 130px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pastOrders)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-secondary">No transaction logs available.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pastOrders as $past): ?>
                                    <tr>
                                        <td class="fw-bold font-monospace"><?php echo e($past['order_number']); ?></td>
                                        <td class="small text-secondary"><?php echo $past['created_at']; ?></td>
                                        <td><?php echo $past['order_type'] === 'takeaway' ? 'Takeaway (For Home)' : 'Dine-in (Table '.$past['table_number'].')'; ?></td>
                                        <td class="fw-bold text-primary"><?php echo format_price($past['grand_total']); ?></td>
                                        <td class="text-capitalize small"><?php echo e($past['payment_method'] ?? 'cash'); ?></td>
                                        <td>
                                            <span class="badge <?php echo $past['status'] === 'completed' ? 'bg-success' : 'bg-danger'; ?>">
                                                <?php echo ucfirst($past['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="receipt.php?id=<?php echo $past['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-file-invoice me-1"></i>Receipt</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Settle Payment CSRF guard -->
    <input type="hidden" id="ordersCsrf" value="<?php echo generate_csrf_token(); ?>">

    <!-- Razorpay Checkout JS -->
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>

    <!-- Core Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>

    <!-- Online Settle Script -->
    <script>
    function payOnlineNow(orderId, grandTotal, orderNumber) {
        showSpinner();
        fetch(`../razorpay/create_order.php?order_id=${orderId}`, {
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
                    description: `Active Bill Payment - ${orderNumber}`,
                    order_id: data.data.razorpay_order_id,
                    handler: function (response) {
                        verifyOnlinePayment(response, orderId);
                    },
                    prefill: {
                        name: data.data.customer_name || "",
                        email: data.data.customer_email || "",
                        contact: data.data.customer_phone || ""
                    },
                    theme: { color: "#6366f1" },
                    modal: {
                        ondismiss: function () {
                            Swal.fire('Payment Cancelled', 'Razorpay window closed.', 'warning');
                        }
                    }
                };
                const rzp = new Razorpay(options);
                rzp.open();
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        });
    }

    function verifyOnlinePayment(response, orderId) {
        showSpinner();
        const formData = new FormData();
        formData.append('order_id', orderId);
        formData.append('razorpay_payment_id', response.razorpay_payment_id);
        formData.append('razorpay_order_id', response.razorpay_order_id);
        formData.append('razorpay_signature', response.razorpay_signature);
        formData.append('csrf_token', document.getElementById("ordersCsrf").value);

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
</body>
</html>

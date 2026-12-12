<?php
/**
 * Customer Profile Settings and Loyalty Stats
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/database/Database.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireCustomer(); // STRICT SECURITY GUARD

$auth = new Auth();
$currentUser = $auth->currentUser();
$customerId = $_SESSION['customer_id'] ?? 0;

$db = Database::getInstance()->getConnection();

try {
    // 1. Fetch detailed customer loyalty metadata
    $stmt = $db->prepare("SELECT * FROM customers WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $customerId]);
    $customer = $stmt->fetch();

    if (!$customer) {
        die("Customer profile details not found in registry.");
    }

    // 2. Tally total metrics
    $histStmt = $db->prepare("
        SELECT COUNT(*) as total_orders, SUM(grand_total) as total_spent 
        FROM orders 
        WHERE customer_id = :cid AND status = 'completed'
    ");
    $histStmt->execute(['cid' => $customerId]);
    $metrics = $histStmt->fetch();
    $totalOrders = (int)($metrics['total_orders'] ?? 0);
    $totalSpent = (float)($metrics['total_spent'] ?? 0.00);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - CORNER</title>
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

    <!-- Navigation Header -->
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
                        <a class="nav-link fw-bold text-secondary" href="orders.php"><i class="fas fa-history me-1"></i>My Orders</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-bold text-primary" href="profile.php"><i class="fas fa-user-circle me-1"></i>My Profile</a>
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

    <!-- Main Container -->
    <div class="container py-5">
        <div class="mb-4">
            <h3 class="fw-bold text-dark">Profile Settings</h3>
            <p class="text-secondary small">Update your membership card contact details and track loyalty spend logs.</p>
        </div>

        <div class="row g-4">
            <!-- Loyalty Metrics sidecard -->
            <div class="col-lg-4">
                <div class="card shadow-sm text-center p-4">
                    <div class="avatar bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px; font-size: 1.8rem; font-weight: 600;">
                        <?php echo strtoupper(substr($customer['name'], 0, 1)); ?>
                    </div>
                    <h5 class="fw-bold mb-1 text-dark"><?php echo e($customer['name']); ?></h5>
                    <p class="text-secondary small mb-3">Member Since: <?php echo e($customer['member_since']); ?></p>

                    <hr class="my-3">

                    <div class="row text-center g-2">
                        <div class="col-6">
                            <div class="p-2 border rounded" style="background-color: var(--bg-primary); border-color: var(--border-color);">
                                <h6 class="text-muted small mb-1">Orders Cooked</h6>
                                <span class="fs-5 fw-bold text-primary"><?php echo $totalOrders; ?></span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 border rounded" style="background-color: var(--bg-primary); border-color: var(--border-color);">
                                <h6 class="text-muted small mb-1">Total Spent</h6>
                                <span class="fs-5 fw-bold text-success">₹ <?php echo number_format($totalSpent, 2); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Profile Info editcard -->
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header">Contact Information</div>
                    <div class="card-body p-4">
                        <form id="profileForm" class="needs-validation" novalidate>
                            <?php echo csrf_field(); ?>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="name" name="name" required value="<?php echo e($customer['name']); ?>">
                                    <div class="invalid-feedback">Full name is required.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" required pattern="[6-9][0-9]{9}" value="<?php echo e($customer['phone']); ?>">
                                    <div class="invalid-feedback">Please enter a valid 10-digit number.</div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" required value="<?php echo e($customer['email'] ?: $currentUser['email']); ?>">
                                <div class="invalid-feedback">Please enter a valid email.</div>
                            </div>

                            <div class="mb-4">
                                <label for="address" class="form-label">Default Table / Physical Address</label>
                                <textarea class="form-control" id="address" name="address" rows="3" placeholder="Appt / Street details"><?php echo e($customer['address'] ?? ''); ?></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary px-4">Update Profile</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Core Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>

    <!-- Form update script -->
    <script>
    $(document).ready(function () {
        const form = document.getElementById("profileForm");
        form.addEventListener("submit", function (e) {
            e.preventDefault();
            if (!form.checkValidity()) {
                form.classList.add("was-validated");
                return;
            }

            const formData = new FormData(form);
            showSpinner();

            fetch('process.php?action=update_profile', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                hideSpinner();
                if (data.success) {
                    Swal.fire('Success', data.message, 'success').then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(() => {
                hideSpinner();
                Swal.fire('Error', 'Failed to update profile info.', 'error');
            });
        });
    });
    </script>
</body>
</html>

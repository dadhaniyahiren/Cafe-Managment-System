<?php
/**
 * Global Settings Management Panel (Admin only)
 */

require_once dirname(__DIR__) . '/includes/config/config.php';
require_once dirname(__DIR__) . '/includes/database/Database.php';
require_once dirname(__DIR__) . '/includes/helpers/utils.php';
require_once dirname(__DIR__) . '/includes/auth/Auth.php';
require_once dirname(__DIR__) . '/includes/middleware/AuthMiddleware.php';

$authMiddleware = new AuthMiddleware();
$authMiddleware->requireAdmin(); // RESTRICTED ACCESS

$db = Database::getInstance()->getConnection();
$auth = new Auth();

$successMsg = '';
$errorMsg = '';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrfToken)) {
        $errorMsg = 'Invalid security token.';
    } elseif ($action === 'save_general') {
        $cafeName = sanitize($_POST['cafe_name'] ?? '');
        $cafeEmail = sanitize($_POST['cafe_email'] ?? '');
        $cafePhone = sanitize($_POST['cafe_phone'] ?? '');
        $cafeAddress = sanitize($_POST['cafe_address'] ?? '');
        $gstPercentage = (float)($_POST['gst_percentage'] ?? 5.00);
        $currency = sanitize($_POST['currency'] ?? 'INR');

        if (empty($cafeName) || empty($cafeEmail) || empty($cafePhone) || empty($cafeAddress)) {
            $errorMsg = 'All general fields are required.';
        } else {
            try {
                $stmt = $db->prepare("
                    UPDATE settings 
                    SET cafe_name = :name, cafe_email = :email, cafe_phone = :phone, cafe_address = :address, gst_percentage = :gst, currency = :curr 
                    WHERE id = 1
                ");
                $stmt->execute([
                    'name' => $cafeName,
                    'email' => $cafeEmail,
                    'phone' => $cafePhone,
                    'address' => $cafeAddress,
                    'gst' => $gstPercentage,
                    'curr' => $currency
                ]);
                $successMsg = 'General configuration saved successfully.';
            } catch (PDOException $e) {
                $errorMsg = 'Database error: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'save_razorpay') {
        $keyId = sanitize($_POST['razorpay_key_id'] ?? '');
        $keySecret = sanitize($_POST['razorpay_key_secret'] ?? '');

        try {
            $stmt = $db->prepare("
                UPDATE settings 
                SET razorpay_key_id = :kid, razorpay_key_secret = :ksec 
                WHERE id = 1
            ");
            $stmt->execute([
                'kid' => $keyId ?: null,
                'ksec' => $keySecret ?: null
            ]);
            $successMsg = 'Razorpay credentials saved successfully.';
        } catch (PDOException $e) {
            $errorMsg = 'Database error: ' . $e->getMessage();
        }
    } elseif ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $errorMsg = 'Please fill in all password fields.';
        } elseif ($newPassword !== $confirmPassword) {
            $errorMsg = 'New passwords do not match.';
        } else {
            try {
                // Fetch current user hash
                $userStmt = $db->prepare("SELECT password_hash FROM users WHERE id = :id LIMIT 1");
                $userStmt->execute(['id' => $_SESSION['user_id']]);
                $user = $userStmt->fetch();

                if ($user && password_verify($currentPassword, $user['password_hash'])) {
                    $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
                    $upd = $db->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
                    $upd->execute(['hash' => $newHash, 'id' => $_SESSION['user_id']]);
                    $successMsg = 'Password updated successfully.';
                } else {
                    $errorMsg = 'Current password is incorrect.';
                }
            } catch (PDOException $e) {
                $errorMsg = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Retrieve current configurations
try {
    $stmt = $db->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
    $settings = $stmt->fetch();
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

$pageTitle = "System Configuration";
include dirname(__DIR__) . '/includes/layouts/header.php';
?>

<div class="container-fluid px-0">
    <div class="mb-4">
        <h4 class="text-dark mb-0">Settings Dashboard</h4>
        <p class="text-secondary small">Update system preferences, configure payment gateways, and change passwords.</p>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo e($successMsg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($errorMsg): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo e($errorMsg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Sidebar layout tabs -->
        <div class="col-md-3">
            <div class="list-group shadow-sm mb-4" id="settings-list-tab" role="tablist" style="border-radius: var(--border-radius); overflow: hidden; border: 1px solid var(--border-color);">
                <a class="list-group-item list-group-item-action active py-3 px-4 border-0" id="list-general-list" data-bs-toggle="list" href="#list-general" role="tab">
                    <i class="fas fa-store me-2 text-primary"></i>Cafe Profile
                </a>
                <a class="list-group-item list-group-item-action py-3 px-4 border-0" id="list-razorpay-list" data-bs-toggle="list" href="#list-razorpay" role="tab">
                    <i class="fab fa-cc-amazon-pay me-2 text-success"></i>Razorpay Gateway
                </a>
                <a class="list-group-item list-group-item-action py-3 px-4 border-0" id="list-security-list" data-bs-toggle="list" href="#list-security" role="tab">
                    <i class="fas fa-shield-alt me-2 text-danger"></i>Security Admin
                </a>
            </div>
        </div>

        <!-- Contents Panel -->
        <div class="col-md-9">
            <div class="tab-content" id="nav-tabContent">
                <!-- Cafe Profile Tab -->
                <div class="tab-pane fade show active" id="list-general" role="tabpanel" aria-labelledby="list-general-list">
                    <div class="card shadow-sm">
                        <div class="card-header">General Information</div>
                        <div class="card-body">
                            <form action="index.php" method="POST" class="needs-validation" novalidate>
                                <input type="hidden" name="action" value="save_general">
                                <?php echo csrf_field(); ?>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="cafe_name" class="form-label">Cafe Name</label>
                                        <input type="text" class="form-control" id="cafe_name" name="cafe_name" required value="<?php echo e($settings['cafe_name']); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="cafe_phone" class="form-label">Phone Number</label>
                                        <input type="text" class="form-control" id="cafe_phone" name="cafe_phone" required value="<?php echo e($settings['cafe_phone']); ?>">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="cafe_email" class="form-label">Business Email</label>
                                        <input type="email" class="form-control" id="cafe_email" name="cafe_email" required value="<?php echo e($settings['cafe_email']); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="currency" class="form-label">Currency Symbol</label>
                                        <input type="text" class="form-control" id="currency" name="currency" required value="<?php echo e($settings['currency']); ?>">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="gst_percentage" class="form-label">GST Tax Percentage (%)</label>
                                        <input type="number" step="0.01" min="0" class="form-control" id="gst_percentage" name="gst_percentage" required value="<?php echo e($settings['gst_percentage']); ?>">
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label for="cafe_address" class="form-label">Physical Address</label>
                                    <textarea class="form-control" id="cafe_address" name="cafe_address" rows="3" required><?php echo e($settings['cafe_address']); ?></textarea>
                                </div>

                                <button type="submit" class="btn btn-primary px-4">Save Changes</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Razorpay Gateway Tab -->
                <div class="tab-pane fade" id="list-razorpay" role="tabpanel" aria-labelledby="list-razorpay-list">
                    <div class="card shadow-sm">
                        <div class="card-header">Razorpay Checkout Config</div>
                        <div class="card-body">
                            <form action="index.php" method="POST" class="needs-validation" novalidate>
                                <input type="hidden" name="action" value="save_razorpay">
                                <?php echo csrf_field(); ?>

                                <div class="mb-3">
                                    <label for="razorpay_key_id" class="form-label">Razorpay API Key ID</label>
                                    <input type="text" class="form-control font-monospace" id="razorpay_key_id" name="razorpay_key_id" placeholder="rzp_test_..." value="<?php echo e($settings['razorpay_key_id'] ?? ''); ?>">
                                </div>

                                <div class="mb-4">
                                    <label for="razorpay_key_secret" class="form-label">Razorpay API Secret Key</label>
                                    <input type="password" class="form-control font-monospace" id="razorpay_key_secret" name="razorpay_key_secret" placeholder="••••••••••••••••••••••••" value="<?php echo e($settings['razorpay_key_secret'] ?? ''); ?>">
                                    <div class="form-text text-muted">Keep this secret safe. Keys are used to verify client transactions securely.</div>
                                </div>

                                <button type="submit" class="btn btn-primary px-4">Save Keys</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Security Tab -->
                <div class="tab-pane fade" id="list-security" role="tabpanel" aria-labelledby="list-security-list">
                    <div class="card shadow-sm">
                        <div class="card-header">Change Credentials</div>
                        <div class="card-body">
                            <form action="index.php" method="POST" class="needs-validation" novalidate>
                                <input type="hidden" name="action" value="change_password">
                                <?php echo csrf_field(); ?>

                                <div class="mb-3">
                                    <label for="current_password" class="form-label">Current Password</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                </div>

                                <div class="mb-3">
                                    <label for="new_password" class="form-label">New Password</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
                                    <div class="form-text text-muted">Minimum 6 characters.</div>
                                </div>

                                <div class="mb-4">
                                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>

                                <button type="submit" class="btn btn-primary px-4">Update Password</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Validate inputs dynamically
(function () {
    'use strict'
    var forms = document.querySelectorAll('.needs-validation')
    Array.prototype.slice.call(forms)
        .forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!form.checkValidity()) {
                    event.preventDefault()
                    event.stopPropagation()
                }
                form.classList.add('was-validated')
            }, false)
        })
})()
</script>

<?php include dirname(__DIR__) . '/includes/layouts/footer.php'; ?>

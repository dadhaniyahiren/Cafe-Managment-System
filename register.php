<?php
/**
 * Customer Self-Registration Page - Luxury Dark Aesthetic
 */

require_once __DIR__ . '/includes/config/config.php';
require_once __DIR__ . '/includes/database/Database.php';
require_once __DIR__ . '/includes/helpers/utils.php';
require_once __DIR__ . '/includes/auth/Auth.php';

$auth = new Auth();

// If already logged in, redirect based on role
if ($auth->isLoggedIn()) {
    $user = $auth->currentUser();
    if ($user && $user['role'] === 'customer') {
        header('Location: ' . BASE_URL . '/customer/index.php');
    } else {
        header('Location: ' . BASE_URL . '/dashboard/index.php');
    }
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $username = $email; // Email is used as the username
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrfToken)) {
        $error = 'Invalid security token. Please try again.';
    } elseif (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!validate_phone($phone)) {
        $error = 'Please enter a valid 10-digit mobile number.';
    } elseif (!validate_email($email)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $db = Database::getInstance()->getConnection();
        try {
            $db->beginTransaction();

            // 1. Check if Email already exists
            $userCheck = $db->prepare("SELECT id FROM users WHERE username = :uname OR email = :email LIMIT 1");
            $userCheck->execute(['uname' => $username, 'email' => $email]);
            if ($userCheck->fetch()) {
                throw new Exception("Email address already registered.");
            }

            $phoneCheck = $db->prepare("SELECT id FROM customers WHERE phone = :phone LIMIT 1");
            $phoneCheck->execute(['phone' => $phone]);
            if ($phoneCheck->fetch()) {
                throw new Exception("Phone number already associated with an account.");
            }

            // 2. Create User login record
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            $insUser = $db->prepare("
                INSERT INTO users (username, password_hash, email, role, status)
                VALUES (:uname, :pass, :email, 'customer', 'active')
            ");
            $insUser->execute([
                'uname' => $username,
                'pass' => $passwordHash,
                'email' => $email
            ]);
            $userId = $db->lastInsertId();

            // 3. Create linked Customer profile record
            $insCust = $db->prepare("
                INSERT INTO customers (user_id, name, phone, email, address, member_since)
                VALUES (:uid, :name, :phone, :email, :address, :since)
            ");
            $insCust->execute([
                'uid' => $userId,
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
                'address' => $address ?: null,
                'since' => date('Y-m-d')
            ]);

            $db->commit();
            
            // 4. Log user in and redirect
            if ($auth->login($username, $password)) {
                set_flash_message('success', 'Registration successful! Welcome to CORNER.');
                header('Location: ' . BASE_URL . '/customer/index.php');
                exit();
            } else {
                $success = 'Account created successfully! Please sign in.';
            }

        } catch (Exception $e) {
            $db->rollBack();
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership Sign Up - CORNER</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom Style CSS -->
    <link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background-color: #0c0c0c;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 40px 0;
        }
        .login-card {
            background-color: #121212;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 0;
            padding: 50px 40px;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }
        .login-header h2 {
            font-family: 'Bebas Neue', sans-serif !important;
            font-size: 3.25rem;
            letter-spacing: 1px;
            margin-bottom: 8px;
            color: #ffffff;
        }
        .input-group-text {
            background-color: #181818;
            border-color: rgba(255, 255, 255, 0.12);
            color: #777777;
            border-radius: 0;
        }
        .form-control {
            border-radius: 0;
        }
        .alert-custom {
            background-color: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #ef4444;
            padding: 12px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="text-center mb-5">
            <div class="mb-3 text-primary" style="font-size: 2.5rem;"><i class="fas fa-user-plus"></i></div>
            <h2 class="text-uppercase">Create Account</h2>
            <p class="text-secondary small">Join CORNER Membership Program</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert-custom">
                <i class="fas fa-exclamation-circle me-2"></i>
                <span><?php echo e($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success border-0 rounded-0 py-3 mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <span><?php echo e($success); ?></span>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST" class="needs-validation" novalidate>
            <?php echo csrf_field(); ?>
            
            <div class="mb-4">
                <label for="name" class="form-label text-secondary small text-uppercase fw-bold">Full Name *</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" class="form-control" id="name" name="name" placeholder="John Doe" required autocomplete="name">
                </div>
            </div>

            <div class="mb-4">
                <label for="email" class="form-label text-secondary small text-uppercase fw-bold">Email Address *</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" class="form-control" id="email" name="email" placeholder="name@domain.com" required autocomplete="email">
                </div>
            </div>

            <div class="mb-4">
                <label for="phone" class="form-label text-secondary small text-uppercase fw-bold">Mobile Number *</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-phone"></i></span>
                    <input type="tel" class="form-control" id="phone" name="phone" placeholder="10-digit number" required autocomplete="tel">
                </div>
            </div>

            <div class="mb-4">
                <label for="address" class="form-label text-secondary small text-uppercase fw-bold">Delivery Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                    <input type="text" class="form-control" id="address" name="address" placeholder="Optional" autocomplete="street-address">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-4">
                    <label for="password" class="form-label text-secondary small text-uppercase fw-bold">Password *</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Min 6 chars" required autocomplete="new-password">
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <label for="confirm_password" class="form-label text-secondary small text-uppercase fw-bold">Confirm *</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-shield-alt"></i></span>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Re-type password" required autocomplete="new-password">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-3 fw-bold text-uppercase mt-2" style="letter-spacing: 1px;">Sign Up</button>
        </form>

        <div class="text-center small mt-4 text-secondary">
            Already have an account? <a href="login.php" class="text-primary fw-bold text-decoration-none ms-1">Sign In instead</a>
        </div>
    </div>

    <script>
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
</body>
</html>

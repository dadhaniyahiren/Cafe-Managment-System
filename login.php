<?php
/**
 * Customer Login Page - Luxury Dark Aesthetic
 */

require_once __DIR__ . '/includes/config/config.php';
require_once __DIR__ . '/includes/auth/Auth.php';
require_once __DIR__ . '/includes/helpers/utils.php';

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

// Handle Login Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $csrfToken = $_POST['csrf_token'] ?? '';
    $rememberMe = isset($_POST['remember_me']);

    if (!verify_csrf_token($csrfToken)) {
        $error = 'Invalid security token. Please try again.';
    } elseif (empty($username) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        if ($auth->login($username, $password, $rememberMe)) {
            $user = $auth->currentUser();
            if ($user && $user['role'] === 'customer') {
                set_flash_message('success', 'Welcome back, ' . $username . '!');
                header('Location: ' . BASE_URL . '/customer/index.php');
                exit();
            } else {
                // Deny login, log out immediately
                $auth->logout();
                $error = 'Access Denied. Please use the Admin or Staff login portals.';
            }
        } else {
            $error = 'Invalid username or password, or account is disabled.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - CORNER</title>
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
        }
        .login-card {
            background-color: #121212;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 0;
            padding: 50px 40px;
            max-width: 440px;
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
            <div class="mb-3 text-primary" style="font-size: 2.5rem;"><i class="fas fa-mug-hot"></i></div>
            <h2 class="text-uppercase">CORNER</h2>
            <p class="text-secondary small">Customer Membership Gateway</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert-custom">
                <i class="fas fa-exclamation-circle me-2"></i>
                <span><?php echo e($error); ?></span>
            </div>
        <?php endif; ?>

        <?php 
        $flashSuccess = get_flash_message('success');
        if ($flashSuccess): ?>
            <div class="alert alert-success border-0 rounded-0 py-3" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <span><?php echo e($flashSuccess); ?></span>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" class="needs-validation" novalidate>
            <?php echo csrf_field(); ?>
            
            <div class="mb-4">
                <label for="username" class="form-label text-secondary small text-uppercase fw-bold">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" class="form-control" id="username" name="username" placeholder="name@domain.com" required autocomplete="email">
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label text-secondary small text-uppercase fw-bold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4 small text-secondary">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember_me" name="remember_me" style="border-radius: 0;">
                    <label class="form-check-label" for="remember_me">Keep me logged in</label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-3 fw-bold text-uppercase" style="letter-spacing: 1px;">Sign In</button>
        </form>

        <div class="text-center small mt-4 text-secondary">
            New to CORNER? <a href="register.php" class="text-primary fw-bold text-decoration-none ms-1">Create Membership</a>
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

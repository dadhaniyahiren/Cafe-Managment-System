<?php
/**
 * Shared Header Layout
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/database/Database.php';
require_once dirname(__DIR__) . '/helpers/utils.php';
require_once dirname(__DIR__) . '/auth/Auth.php';

$auth = new Auth();
$currentUser = $auth->currentUser();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? e($pageTitle) . ' - CORNER' : 'CORNER'; ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>/assets/css/dashboard.css" rel="stylesheet">
    
    <?php if (isset($extraCss)): ?>
        <?php foreach ($extraCss as $cssFile): ?>
            <link href="<?php echo BASE_URL; ?>/assets/css/<?php echo $cssFile; ?>" rel="stylesheet">
        <?php endforeach; ?>
    <?php endif; ?>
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

    <div id="wrapper">
        <!-- Sidebar -->
        <?php include __DIR__ . '/sidebar.php'; ?>

        <!-- Content Area -->
        <div id="content">
            <!-- Top Navbar -->
            <nav class="navbar navbar-expand-lg top-navbar">
                <div class="container-fluid">
                    <button type="button" id="sidebarCollapse" class="btn btn-outline-primary me-3">
                        <i class="fas fa-align-left"></i>
                    </button>
                    
                    <!-- Breadcrumbs -->
                    <span class="navbar-brand mb-0 h1 d-none d-md-inline-block text-secondary fs-5">
                        <?php echo isset($pageTitle) ? e($pageTitle) : 'Dashboard'; ?>
                    </span>

                    <div class="ms-auto d-flex align-items-center">
                        <!-- Theme Toggle -->
                        <button type="button" id="theme-toggle" class="theme-toggle-btn me-3" title="Toggle theme">
                            <i class="fas fa-moon"></i>
                        </button>
                        
                        <!-- User Dropdown -->
                        <div class="dropdown">
                            <button class="btn btn-link text-decoration-none dropdown-toggle text-dark d-flex align-items-center" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 35px; height: 35px; font-weight: 600;">
                                    <?php echo strtoupper(substr($currentUser['username'] ?? 'U', 0, 1)); ?>
                                </div>
                                <span class="d-none d-sm-inline text-secondary font-weight-500">
                                    <?php echo e($currentUser['username'] ?? 'User'); ?> 
                                    <span class="badge bg-secondary ms-1 fs-9"><?php echo e($currentUser['role'] ?? 'staff'); ?></span>
                                </span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm" aria-labelledby="userMenu">
                                <li><a class="dropdown-menu-item dropdown-item py-2" href="<?php echo BASE_URL; ?>/settings/index.php"><i class="fas fa-cog me-2"></i> Settings</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-menu-item dropdown-item text-danger py-2" href="<?php echo BASE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>

            <div class="main-content">
                <!-- Flash messages display -->
                <?php display_flash_messages(); ?>

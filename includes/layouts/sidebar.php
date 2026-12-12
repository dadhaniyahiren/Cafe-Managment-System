<?php
/**
 * Shared Sidebar Navigation Layout
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/auth/Auth.php';

$auth = new Auth();
$isAdmin = $auth->isAdmin();
?>
<nav id="sidebar">
    <div class="sidebar-header d-flex align-items-center justify-content-between">
        <a href="<?php echo BASE_URL; ?>/dashboard/index.php" class="sidebar-logo d-flex align-items-center">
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
    </div>

    <ul class="list-unstyled components">
        <li class="<?php echo is_active_page('/dashboard/'); ?>">
            <a href="<?php echo BASE_URL; ?>/dashboard/index.php">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>
        </li>
        
        <li class="<?php echo is_active_page('/orders/create.php'); ?>">
            <a href="<?php echo BASE_URL; ?>/orders/create.php">
                <i class="fas fa-cash-register"></i> POS Screen
            </a>
        </li>
        
        <li class="<?php echo is_active_page('/orders/index.php'); ?>">
            <a href="<?php echo BASE_URL; ?>/orders/index.php">
                <i class="fas fa-shopping-basket"></i> Order History
            </a>
        </li>

        <li class="<?php echo is_active_page('/menu/'); ?>">
            <a href="<?php echo BASE_URL; ?>/menu/index.php">
                <i class="fas fa-utensils"></i> Menu Items
            </a>
        </li>

        <li class="<?php echo is_active_page('/customers/'); ?>">
            <a href="<?php echo BASE_URL; ?>/customers/index.php">
                <i class="fas fa-users"></i> Customers
            </a>
        </li>

        <li class="<?php echo is_active_page('/tables/'); ?>">
            <a href="<?php echo BASE_URL; ?>/tables/index.php">
                <i class="fas fa-chair"></i> Tables Grid
            </a>
        </li>

        <li class="<?php echo is_active_page('/reports/'); ?>">
            <a href="<?php echo BASE_URL; ?>/reports/index.php">
                <i class="fas fa-file-invoice-dollar"></i> Reports
            </a>
        </li>

        <?php if ($isAdmin): ?>
            <li class="<?php echo is_active_page('/employees/'); ?>">
                <a href="<?php echo BASE_URL; ?>/employees/index.php">
                    <i class="fas fa-user-tie"></i> Employees
                </a>
            </li>
            
            <li class="<?php echo is_active_page('/settings/'); ?>">
                <a href="<?php echo BASE_URL; ?>/settings/index.php">
                    <i class="fas fa-sliders-h"></i> Settings
                </a>
            </li>
        <?php endif; ?>
        
        <li class="mt-4">
            <a href="<?php echo BASE_URL; ?>/logout.php" class="text-danger">
                <i class="fas fa-sign-out-alt text-danger"></i> Logout
            </a>
        </li>
    </ul>
</nav>

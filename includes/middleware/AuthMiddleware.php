<?php
/**
 * Authentication and Authorization Middleware
 */

require_once dirname(__DIR__) . '/auth/Auth.php';
require_once dirname(__DIR__) . '/helpers/utils.php';

class AuthMiddleware {
    private Auth $auth;

    public function __construct() {
        $this->auth = new Auth();
    }

    /**
     * Require that user is logged in
     */
    public function requireLogin(): void {
        if (!$this->auth->isLoggedIn()) {
            if (is_ajax()) {
                jsonResponse(false, 'Unauthorized access. Please login.', [], 401);
            }
            set_flash_message('error', 'Please login to access this page.');
            header('Location: ' . BASE_URL . '/login.php');
            exit();
        }
    }

    /**
     * Require admin privilege
     */
    public function requireAdmin(): void {
        $this->requireLogin();
        if (!$this->auth->isAdmin()) {
            if (is_ajax()) {
                jsonResponse(false, 'Forbidden. Admin privileges required.', [], 403);
            }
            // Load 403 Page
            $this->showForbiddenPage();
            exit();
        }
    }

    /**
     * Require staff privilege
     */
    public function requireStaff(): void {
        $this->requireLogin();
        if (!$this->auth->isStaff() && !$this->auth->isAdmin()) {
            if (is_ajax()) {
                jsonResponse(false, 'Forbidden. Access restricted.', [], 403);
            }
            $this->showForbiddenPage();
            exit();
        }
    }

    /**
     * Require customer privilege
     */
    public function requireCustomer(): void {
        $this->requireLogin();
        if (!$this->auth->isCustomer()) {
            if (is_ajax()) {
                jsonResponse(false, 'Forbidden. Customer access required.', [], 403);
            }
            $this->showForbiddenPage();
            exit();
        }
    }

    /**
     * Show custom 403 Forbidden page
     */
    private function showForbiddenPage(): void {
        http_response_code(403);
        
        $backUrl = $this->auth->isCustomer() ? BASE_URL . '/customer/index.php' : BASE_URL . '/dashboard/index.php';
        
        // Define paths
        $headerPath = dirname(__DIR__) . '/layouts/header.php';
        $footerPath = dirname(__DIR__) . '/layouts/footer.php';
        
        // Check if layout files exist to show structured UI
        if (file_exists($headerPath) && file_exists($footerPath)) {
            $pageTitle = "403 Forbidden";
            include $headerPath;
            ?>
            <div class="container-fluid px-4 py-5 text-center">
                <div class="py-5">
                    <i class="fas fa-exclamation-triangle fa-5x text-danger mb-4"></i>
                    <h1 class="display-5 fw-bold text-dark">403 - Access Forbidden</h1>
                    <div class="col-lg-6 mx-auto">
                        <p class="lead mb-4 text-secondary">You do not have the required privileges to access this resource.</p>
                        <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                            <a href="<?php echo $backUrl; ?>" class="btn btn-primary btn-lg px-4 gap-3">Return Home</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            include $footerPath;
        } else {
            // Fallback plain page
            echo "<!DOCTYPE html><html><head><title>403 Forbidden</title><link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'></head><body class='bg-light'><div class='container text-center py-5'><h1 class='display-1 text-danger'>403</h1><h2>Access Denied</h2><p>You don't have permission to view this page.</p><a href='".$backUrl."' class='btn btn-primary'>Return Home</a></div></body></html>";
        }
    }
}

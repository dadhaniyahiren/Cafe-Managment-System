<?php
/**
 * Authentication management class
 */

require_once dirname(__DIR__) . '/database/Database.php';
require_once dirname(__DIR__) . '/helpers/utils.php';

class Auth {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Login user
     */
    public function login(string $username, string $password, bool $rememberMe = false): bool {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = :username OR email = :email LIMIT 1");
        $stmt->execute(['username' => $username, 'email' => $username]);
        $user = $stmt->fetch();

        if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['last_activity'] = time();

            if ($user['role'] === 'customer') {
                $cStmt = $this->db->prepare("SELECT id FROM customers WHERE user_id = :uid LIMIT 1");
                $cStmt->execute(['uid' => $user['id']]);
                $cust = $cStmt->fetch();
                if ($cust) {
                    $_SESSION['customer_id'] = $cust['id'];
                }
            }

            if ($rememberMe) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                
                // Store in database
                $upd = $this->db->prepare("UPDATE users SET remember_token = :token WHERE id = :id");
                $upd->execute(['token' => $tokenHash, 'id' => $user['id']]);

                // Store token in cookie (30 days expiry)
                $cookieValue = $user['id'] . ':' . $token;
                setcookie(
                    'remember_me', 
                    $cookieValue, 
                    time() + (30 * 24 * 60 * 60), 
                    BASE_URL ?: '/', 
                    '', 
                    isset($_SERVER['HTTPS']), 
                    true
                );
            }

            return true;
        }

        return false;
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn(): bool {
        // If session is set, check for inactivity timeout (e.g. 2 hours)
        if (isset($_SESSION['user_id'])) {
            $timeout = 2 * 60 * 60; // 2 hours
            if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
                $this->logout();
                return false;
            }
            $_SESSION['last_activity'] = time();
            return true;
        }

        // Try remember me cookie
        if (isset($_COOKIE['remember_me'])) {
            $parts = explode(':', $_COOKIE['remember_me']);
            if (count($parts) === 2) {
                $userId = (int)$parts[0];
                $token = $parts[1];
                $tokenHash = hash('sha256', $token);

                $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id AND status = 'active' LIMIT 1");
                $stmt->execute(['id' => $userId]);
                $user = $stmt->fetch();

                if ($user && $user['remember_token'] && hash_equals($user['remember_token'], $tokenHash)) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['last_activity'] = time();

                    if ($user['role'] === 'customer') {
                        $cStmt = $this->db->prepare("SELECT id FROM customers WHERE user_id = :uid LIMIT 1");
                        $cStmt->execute(['uid' => $user['id']]);
                        $cust = $cStmt->fetch();
                        if ($cust) {
                            $_SESSION['customer_id'] = $cust['id'];
                        }
                    }

                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Get currently logged-in user details
     */
    public function currentUser(): ?array {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $stmt = $this->db->prepare("SELECT id, username, email, role, status, created_at FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $_SESSION['user_id']]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Check if user has specific role
     */
    public function hasRole(string $role): bool {
        return $this->isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === $role;
    }

    /**
     * Check if Admin
     */
    public function isAdmin(): bool {
        return $this->hasRole('admin');
    }

    /**
     * Check if Staff
     */
    public function isStaff(): bool {
        return $this->hasRole('staff');
    }

    /**
     * Check if Customer
     */
    public function isCustomer(): bool {
        return $this->hasRole('customer');
    }

    /**
     * Logout
     */
    public function logout(): void {
        if (isset($_SESSION['user_id'])) {
            // Clear token in database
            $upd = $this->db->prepare("UPDATE users SET remember_token = NULL WHERE id = :id");
            $upd->execute(['id' => $_SESSION['user_id']]);
        }

        // Clear session array
        $_SESSION = [];

        // Destroy session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), 
                '', 
                time() - 42000,
                $params["path"], 
                $params["domain"],
                $params["secure"], 
                $params["httponly"]
            );
        }

        // Clear remember_me cookie
        if (isset($_COOKIE['remember_me'])) {
            setcookie(
                'remember_me', 
                '', 
                time() - 3600, 
                BASE_URL ?: '/', 
                '', 
                isset($_SERVER['HTTPS']), 
                true
            );
        }

        // Destroy session
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}

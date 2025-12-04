<?php 
/**
 * Security Utilities
 */

require_once __DIR__ . '/../config/config.php';

class Security {
    
    /**
     * Hash password using bcrypt
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
    }
    
    /**
     * Verify password
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Generate random token
     */
    public static function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    /**
     * Encrypt sensitive data using AES-256-CBC
     * Output format: base64(encrypted::iv)
     */
    public static function encrypt($data) {
        $key = hash('sha256', ENCRYPTION_KEY);
        $ivLength = openssl_cipher_iv_length('aes-256-cbc');
        $iv = openssl_random_pseudo_bytes($ivLength);

        $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);

        return base64_encode($encrypted . '::' . $iv);
    }
    
    /**
     * Decrypt sensitive data
     * SAFE: Handles corrupted data automatically!
     */
    public static function decrypt($data) {
        $key = hash('sha256', ENCRYPTION_KEY);

        if (empty($data)) {
            return null;
        }

        // BASE64 decode safely
        $decoded = base64_decode($data, true);
        if ($decoded === false) {
            return null; // corrupted base64
        }

        // Split encrypted and IV
        $parts = explode('::', $decoded, 2);

        if (count($parts) !== 2 || empty($parts[1])) {
            // Missing IV → old/corrupted encrypted value
            return null;
        }

        list($encryptedData, $iv) = $parts;

        if (empty($iv)) {
            return null; 
        }

        $decrypted = openssl_decrypt($encryptedData, 'aes-256-cbc', $key, 0, $iv);
        
        if ($decrypted === false) {
            return null;
        }

        return $decrypted;
    }
    
    /**
     * Sanitize input
     */
    public static function sanitize($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }
    
    /**
     * Validate email
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    /**
     * Start secure session
     */
    public static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_secure', COOKIE_SECURE ? 1 : 0);
            ini_set('session.cookie_samesite', COOKIE_SAMESITE);
            
            session_name(SESSION_NAME);
            session_start();
            
            if (!isset($_SESSION['created'])) {
                $_SESSION['created'] = time();
            } else if (time() - $_SESSION['created'] > 1800) {
                session_regenerate_id(true);
                $_SESSION['created'] = time();
            }
        }
    }
    
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        self::startSession();
        return isset($_SESSION['user_id']) && isset($_SESSION['logged_in']);
    }
    
    /**
     * Check if user is admin
     */
    public static function isAdmin() {
        self::startSession();
        return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
    }
    
    /**
     * Require login
     */
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header('Location: /cardswaphubs/login.php');
            exit;
        }
    }
    
    /**
     * Require admin
     */
    public static function requireAdmin() {
        self::requireLogin();
        if (!self::isAdmin()) {
            header('Location: /cardswaphubs/dashboard.php');
            exit;
        }
    }
    
    /**
     * Get CSRF token
     */
    public static function getCSRFToken() {
        self::startSession();
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = self::generateToken();
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verify CSRF token
     */
    public static function verifyCSRFToken($token) {
        self::startSession();
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        self::startSession();
        $_SESSION = array();
        
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        session_destroy();
    }
    
    /**
     * Fraud checks — left untouched
     */
    public static function checkSuspiciousActivity($userId, $activityType, $details = []) {
        $db = Database::getInstance()->getConnection();
        
        if ($activityType === 'failed_login') {
            $stmt = $db->prepare("SELECT failed_login_attempts FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if ($user && $user['failed_login_attempts'] >= 5) {
                self::createFraudAlert($userId, 'multiple_failed_logins', 'User has multiple failed login attempts', 'high');
                return true;
            }
        }
        
        if ($activityType === 'withdrawal') {
            $stmt = $db->prepare("
                SELECT COUNT(*) as count, SUM(amount) as total 
                FROM withdrawals 
                WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            if ($result && $result['count'] > 5) {
                self::createFraudAlert($userId, 'unusual_withdrawal_activity', 'Multiple withdrawal requests in 24 hours', 'medium');
                return true;
            }
        }
        
        return false;
    }
    
    private static function createFraudAlert($userId, $type, $description, $severity = 'medium') {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO fraud_alerts (user_id, alert_type, description, severity) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $type, $description, $severity]);
    }
}


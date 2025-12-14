<?php
// Database configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'creativesaudi');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Site configuration
define('SITE_NAME', 'CreativeSaudi');
define('SITE_URL', getenv('SITE_URL') ?: 'http://localhost/creativesaudi-php');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection function
function getDB() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            die("Database connection failed. Please try again later.");
        }
    }
    
    return $pdo;
}

// Helper function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user']);
}

// Helper function to get current user
function getCurrentUser($refresh = false) {
    if (!isLoggedIn()) {
        return null;
    }
    
    if ($refresh) {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user']['id']]);
            $user = $stmt->fetch();
            if ($user) {
                $_SESSION['user'] = $user;
            }
        } catch (Exception $e) {
            error_log("Failed to refresh user session: " . $e->getMessage());
        }
    }
    
    return $_SESSION['user'];
}

// Helper function to redirect
function redirect($path) {
    header("Location: " . SITE_URL . "/" . $path);
    exit;
}

// Helper function to get language
function getCurrentLanguage() {
    return $_SESSION['lang'] ?? 'ar';
}

// Helper function to set language
function setLanguage($lang) {
    $_SESSION['lang'] = in_array($lang, ['ar', 'en']) ? $lang : 'ar';
}



// Notification helper function
function addNotification($orderId, $type, $userId) {
    $db = getDB();
    $message = t('notifications.message.' . $type, ['orderId' => $orderId]);
    
    try {
        $stmt = $db->prepare("
            INSERT INTO notifications (userId, orderId, type, message)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $orderId, $type, $message]);
    } catch (Exception $e) {
        error_log("Failed to add notification: " . $e->getMessage());
    }
}

function getUnreadNotificationsCount() {
    if (!isLoggedIn()) {
        return 0;
    }
    
    $db = getDB();
    $user = getCurrentUser();
    
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM notifications WHERE userId = ? AND isRead = 0
        ");
        $stmt->execute([$user['id']]);
        return $stmt->fetchColumn();
    } catch (Exception $e) {
        error_log("Failed to get notification count: " . $e->getMessage());
        return 0;
    }
}

// Rating helper function
function getDesignerRating($designerId) {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            SELECT AVG(rating) FROM ratings WHERE designerId = ?
        ");
        $stmt->execute([$designerId]);
        $avg = $stmt->fetchColumn();
        return $avg ? round($avg, 1) : 0;
    } catch (Exception $e) {
        error_log("Failed to get designer rating: " . $e->getMessage());
        return 0;
    }
}

// Include translations
require_once 'translations.php';



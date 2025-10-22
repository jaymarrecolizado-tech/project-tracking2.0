<?php
/**
 * Configuration file with environment variable support
 * Copy .env.example to .env and configure your settings
 */

// Load environment variables if .env file exists
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        list($key, $value) = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value, '"\'');
    }
}

// Application settings
define('APP_NAME', $_ENV['APP_NAME'] ?? 'DICT Project Tracking');
define('APP_VERSION', $_ENV['APP_VERSION'] ?? '2.0');
define('SITE_URL', $_ENV['SITE_URL'] ?? 'http://localhost/new-pt');

// Database connection
$db_host = $_ENV['DB_HOST'] ?? 'localhost';
$db_user = $_ENV['DB_USER'] ?? 'root';
$db_pass = $_ENV['DB_PASS'] ?? '';
$db_name = $_ENV['DB_NAME'] ?? 'new_projt_db';

// Session configuration
if (session_status() == PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', $_ENV['SESSION_LIFETIME'] ?? 3600);
    session_set_cookie_params($_ENV['SESSION_LIFETIME'] ?? 3600);
}

// Database connection class for better error handling
class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct($host, $user, $pass, $name) {
        try {
            $this->conn = new mysqli($host, $user, $pass);
            
            if ($this->conn->connect_error) {
                throw new Exception("Connection failed: " . $this->conn->connect_error);
            }
            
            $this->conn->set_charset("utf8mb4");
            
            // Create database if it doesn't exist
            $sql = "CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            if (!$this->conn->query($sql)) {
                throw new Exception("Error creating database: " . $this->conn->error);
            }
            
            $this->conn->select_db($name);
            
        } catch (Exception $e) {
            error_log($e->getMessage());
            die("Database connection error. Please check configuration.");
        }
    }
    
    public static function getInstance($host, $user, $pass, $name) {
        if (self::$instance === null) {
            self::$instance = new self($host, $user, $pass, $name);
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
}

// Get database connection
$db = Database::getInstance($db_host, $db_user, $db_pass, $db_name);
$conn = $db->getConnection();

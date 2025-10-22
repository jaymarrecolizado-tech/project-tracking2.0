<?php
// Application settings
define('APP_NAME', 'DICT Project Tracking');
define('APP_VERSION', '2.0');
define('SITE_URL', 'http://localhost/new-pt');

// Database connection
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'new_projt_db';

// Session lifetime (in seconds)
// Only set session parameters if session hasn't started yet
if (session_status() == PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', 3600);
    session_set_cookie_params(3600);
}

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS $db_name";
if ($conn->query($sql) === TRUE) {
    // Select the database
    $conn->select_db($db_name);
} else {
    die("Error creating database: " . $conn->error);
}
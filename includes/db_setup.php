<?php
// Define setup mode to prevent database connection in config.php
define('SETUP_MODE', true);

// Database setup script
require_once 'config.php';

// SQL to create database if it doesn't exist
$sql_create_db = "CREATE DATABASE IF NOT EXISTS dict_projects_db";

// Connect to MySQL without selecting a database
$conn_setup = new mysqli($db_host, $db_user, $db_pass);

// Check connection
if ($conn_setup->connect_error) {
    die("Connection failed: " . $conn_setup->connect_error);
}

// Create database
if ($conn_setup->query($sql_create_db) === TRUE) {
    echo "Database created successfully or already exists<br>";
} else {
    echo "Error creating database: " . $conn_setup->error . "<br>";
}

// Select the database
$conn_setup->select_db($db_name);

// Create tables
$tables = [
    // Projects table
    "CREATE TABLE IF NOT EXISTS `dict_projects` (
        `project_id` int(11) NOT NULL AUTO_INCREMENT,
        `project_name` varchar(255) NOT NULL,
        `project_description` text,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`project_id`)
    )",
    
    // Provinces table
    "CREATE TABLE IF NOT EXISTS `provinces` (
        `province_id` int(11) NOT NULL AUTO_INCREMENT,
        `province_name` varchar(255) NOT NULL,
        PRIMARY KEY (`province_id`)
    )",
    
    // Municipalities table
    "CREATE TABLE IF NOT EXISTS `municipalities` (
        `municipality_id` int(11) NOT NULL AUTO_INCREMENT,
        `municipality_name` varchar(255) NOT NULL,
        `province_id` int(11) NOT NULL,
        PRIMARY KEY (`municipality_id`),
        KEY `province_id` (`province_id`),
        CONSTRAINT `municipalities_ibfk_1` FOREIGN KEY (`province_id`) REFERENCES `provinces` (`province_id`)
    )",
    
    // Implementation table
    "CREATE TABLE IF NOT EXISTS `implementation` (
        `implementation_id` int(11) NOT NULL AUTO_INCREMENT,
        `project_id` int(11) NOT NULL,
        `municipality_id` int(11) NOT NULL,
        `implementation_date` date NOT NULL,
        `latitude` decimal(10,8) NOT NULL,
        `longitude` decimal(11,8) NOT NULL,
        `status` enum('Ongoing','Completed','Cancelled') NOT NULL DEFAULT 'Ongoing',
        `remarks` text,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`implementation_id`),
        KEY `project_id` (`project_id`),
        KEY `municipality_id` (`municipality_id`),
        CONSTRAINT `implementation_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `dict_projects` (`project_id`),
        CONSTRAINT `implementation_ibfk_2` FOREIGN KEY (`municipality_id`) REFERENCES `municipalities` (`municipality_id`)
    )",
    
    // Users table
    "CREATE TABLE IF NOT EXISTS `users` (
        `user_id` int(11) NOT NULL AUTO_INCREMENT,
        `username` varchar(50) NOT NULL,
        `password` varchar(255) NOT NULL,
        `email` varchar(100) NOT NULL,
        `full_name` varchar(100) NOT NULL,
        `role` enum('admin','user') NOT NULL DEFAULT 'user',
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`user_id`),
        UNIQUE KEY `username` (`username`),
        UNIQUE KEY `email` (`email`)
    )"
];

// Execute each table creation query
foreach ($tables as $sql) {
    if ($conn_setup->query($sql) === TRUE) {
        echo "Table created successfully<br>";
    } else {
        echo "Error creating table: " . $conn_setup->error . "<br>";
    }
}

// Insert sample data if tables are empty
// Check if provinces table is empty
$result = $conn_setup->query("SELECT COUNT(*) as count FROM provinces");
if ($result === false) {
    echo "Error checking provinces count: " . $conn_setup->error . "<br>";
    $row = ['count' => 0];
} else {
    $row = $result->fetch_assoc();
}
if (!isset($row['count']) || (int)$row['count'] == 0) {
    // Insert sample provinces
    $provinces = [
        "INSERT INTO provinces (province_name) VALUES ('Ilocos Norte')",
        "INSERT INTO provinces (province_name) VALUES ('Ilocos Sur')",
        "INSERT INTO provinces (province_name) VALUES ('La Union')",
        "INSERT INTO provinces (province_name) VALUES ('Pangasinan')"
    ];
    
    foreach ($provinces as $sql) {
        if ($conn_setup->query($sql) === TRUE) {
            echo "Province added<br>";
        } else {
            echo "Error adding province: " . $conn_setup->error . "<br>";
        }
    }
}

// Check if municipalities table is empty
$result = $conn_setup->query("SELECT COUNT(*) as count FROM municipalities");
if ($result === false) {
    echo "Error checking municipalities count: " . $conn_setup->error . "<br>";
    $row = ['count' => 0];
} else {
    $row = $result->fetch_assoc();
}
if (!isset($row['count']) || (int)$row['count'] == 0) {
    // Insert sample municipalities
    $municipalities = [
        "INSERT INTO municipalities (municipality_name, province_id) VALUES ('Laoag City', 1)",
        "INSERT INTO municipalities (municipality_name, province_id) VALUES ('Batac City', 1)",
        "INSERT INTO municipalities (municipality_name, province_id) VALUES ('Vigan City', 2)",
        "INSERT INTO municipalities (municipality_name, province_id) VALUES ('Candon City', 2)",
        "INSERT INTO municipalities (municipality_name, province_id) VALUES ('San Fernando City', 3)",
        "INSERT INTO municipalities (municipality_name, province_id) VALUES ('Bauang', 3)",
        "INSERT INTO municipalities (municipality_name, province_id) VALUES ('Dagupan City', 4)",
        "INSERT INTO municipalities (municipality_name, province_id) VALUES ('Lingayen', 4)"
    ];
    
    foreach ($municipalities as $sql) {
        if ($conn_setup->query($sql) === TRUE) {
            echo "Municipality added<br>";
        } else {
            echo "Error adding municipality: " . $conn_setup->error . "<br>";
        }
    }
}

// Check if projects table is empty
$result = $conn_setup->query("SELECT COUNT(*) as count FROM dict_projects");
if ($result === false) {
    echo "Error checking projects count: " . $conn_setup->error . "<br>";
    $row = ['count' => 0];
} else {
    $row = $result->fetch_assoc();
}
if (!isset($row['count']) || (int)$row['count'] == 0) {
    // Insert sample projects
    $projects = [
        "INSERT INTO dict_projects (project_name, project_description) VALUES ('Free Wi-Fi for All', 'Providing free internet access in public places')",
        "INSERT INTO dict_projects (project_name, project_description) VALUES ('Digital Literacy Training', 'Training program for basic digital skills')",
        "INSERT INTO dict_projects (project_name, project_description) VALUES ('Tech4ED', 'Technology for Education, Employment, Entrepreneurs, and Economic Development')"
    ];
    
    foreach ($projects as $sql) {
        if ($conn_setup->query($sql) === TRUE) {
            echo "Project added<br>";
        } else {
            echo "Error adding project: " . $conn_setup->error . "<br>";
        }
    }
}

// Check if users table is empty
$result = $conn_setup->query("SELECT COUNT(*) as count FROM users");
$row = $result->fetch_assoc();
if ($row['count'] == 0) {
    // Insert default admin user (password: admin123)
    $default_password = password_hash('admin123', PASSWORD_DEFAULT);
    $sql = "INSERT INTO users (username, password, email, full_name, role) 
            VALUES ('admin', '$default_password', 'admin@dict.gov.ph', 'System Administrator', 'admin')";
    
    if ($conn_setup->query($sql) === TRUE) {
        echo "Default admin user created<br>";
    } else {
        echo "Error creating admin user: " . $conn_setup->error . "<br>";
    }
}

echo "<p>Database setup completed. <a href='../index.php'>Go to homepage</a></p>";

// Close connection
$conn_setup->close();
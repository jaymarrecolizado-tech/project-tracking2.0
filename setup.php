<?php
// Include configuration
require_once 'includes/config.php';

// Note: Tables are already created via database_schema_new.sql
// This setup file now only handles sample data insertion
echo "<h3>Database Setup - Using new_projt_db schema</h3>";
echo "<p>Tables should already exist. Checking for sample data...</p>";

$tables = []; // No table creation needed

// Tables already created by schema file

// Insert sample data if tables are empty
// Check if provinces table is empty
$result = $conn->query("SELECT COUNT(*) as count FROM provinces");
$row = $result->fetch_assoc();
if ($row['count'] == 0) {
    // Insert sample provinces
    $provinces = [
        "INSERT INTO provinces (province_name) VALUES ('Ilocos Norte')",
        "INSERT INTO provinces (province_name) VALUES ('Ilocos Sur')",
        "INSERT INTO provinces (province_name) VALUES ('La Union')",
        "INSERT INTO provinces (province_name) VALUES ('Pangasinan')"
    ];
    
    foreach ($provinces as $sql) {
        if ($conn->query($sql) === TRUE) {
            echo "Province added<br>";
        } else {
            echo "Error adding province: " . $conn->error . "<br>";
        }
    }
}

// Check if municipalities table is empty
$result = $conn->query("SELECT COUNT(*) as count FROM municipalities");
if ($result === false) {
    echo "Error checking municipalities count: " . $conn->error . "<br>";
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
        if ($conn->query($sql) === TRUE) {
            echo "Municipality added<br>";
        } else {
            echo "Error adding municipality: " . $conn->error . "<br>";
        }
    }
}

// Check if projects table is empty
$result = $conn->query("SELECT COUNT(*) as count FROM projects");
if ($result === false) {
    echo "Error checking projects count: " . $conn->error . "<br>";
    $row = ['count' => 0];
} else {
    $row = $result->fetch_assoc();
}
if (!isset($row['count']) || (int)$row['count'] == 0) {
    // Insert sample projects
    $projects = [
        "INSERT INTO projects (project_code, project_name, project_description, project_category) VALUES ('FW001', 'Free Wi-Fi for All', 'Providing free internet access in public places', 'Connectivity')",
        "INSERT INTO projects (project_code, project_name, project_description, project_category) VALUES ('DLT001', 'Digital Literacy Training', 'Training program for basic digital skills', 'Training')",
        "INSERT INTO projects (project_code, project_name, project_description, project_category) VALUES ('T4ED001', 'Tech4ED', 'Technology for Education, Employment, Entrepreneurs, and Economic Development', 'Infrastructure')"
    ];
    
    foreach ($projects as $sql) {
        if ($conn->query($sql) === TRUE) {
            echo "Project added<br>";
        } else {
            echo "Error adding project: " . $conn->error . "<br>";
        }
    }
}

// Check if users table is empty
$result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($result === false) {
    echo "Error checking users count: " . $conn->error . "<br>";
    $row = ['count' => 0];
} else {
    $row = $result->fetch_assoc();
}
if (!isset($row['count']) || (int)$row['count'] == 0) {
    // Insert default admin user (password: admin123)
    $default_password = password_hash('admin123', PASSWORD_DEFAULT);
    $sql = "INSERT INTO users (username, password, email, full_name, role) 
            VALUES ('admin', '$default_password', 'admin@dict.gov.ph', 'System Administrator', 'admin')";
    
    if ($conn->query($sql) === TRUE) {
        echo "Default admin user created<br>";
    } else {
        echo "Error creating admin user: " . $conn->error . "<br>";
    }
}

echo "<p>Database setup completed. <a href='index.php'>Go to homepage</a></p>";
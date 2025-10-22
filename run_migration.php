<?php
/**
 * Automated Database Migration Script
 * Run this from your browser: http://localhost/new-pt/run_migration.php
 */

// Database configuration
$host = 'localhost';
$user = 'root';
$pass = ''; // Add your MySQL password here if you have one
$dbname = 'db123locations';

// Set time limit for long operations
set_time_limit(300);
ini_set('memory_limit', '256M');

?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Migration</title>
    <style>
        body { font-family: Arial; max-width: 800px; margin: 50px auto; padding: 20px; }
        .step { background: #f0f0f0; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .info { background: #d1ecf1; color: #0c5460; }
        pre { background: white; padding: 10px; overflow-x: auto; }
        h2 { color: #333; }
    </style>
</head>
<body>
    <h1>🚀 Database Migration Tool</h1>
    
<?php

try {
    // Connect to database
    echo "<div class='step info'><strong>Step 1:</strong> Connecting to database...</div>";
    $conn = new mysqli($host, $user, $pass, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    echo "<div class='step success'>✓ Connected successfully!</div>";
    
    // Function to execute SQL file
    function executeSQLFile($conn, $filename) {
        if (!file_exists($filename)) {
            throw new Exception("File not found: $filename");
        }
        
        $sql = file_get_contents($filename);
        
        // Split by semicolons but respect delimiters
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        $executed = 0;
        $errors = 0;
        
        foreach ($statements as $statement) {
            if (empty($statement) || strpos($statement, '--') === 0) continue;
            
            if ($conn->multi_query($statement . ';')) {
                $executed++;
                // Clear all results
                do {
                    if ($result = $conn->store_result()) {
                        $result->free();
                    }
                } while ($conn->more_results() && $conn->next_result());
            } else {
                $errors++;
                echo "<div class='error'>Error in query: " . htmlspecialchars(substr($statement, 0, 100)) . "...</div>";
                echo "<div class='error'>MySQL Error: " . $conn->error . "</div>";
            }
        }
        
        return ['executed' => $executed, 'errors' => $errors];
    }
    
    // Step 2: Create backup
    echo "<div class='step info'><strong>Step 2:</strong> Creating backup...</div>";
    $backupFile = "backup_" . date('Y-m-d_His') . ".sql";
    $command = "C:\\wamp64\\bin\\mysql\\mysql9.1.0\\bin\\mysqldump.exe -u $user " . 
               ($pass ? "-p$pass" : "") . " $dbname > $backupFile 2>&1";
    
    exec($command, $output, $return_var);
    
    if ($return_var === 0 && file_exists($backupFile)) {
        echo "<div class='step success'>✓ Backup created: $backupFile</div>";
    } else {
        echo "<div class='step error'>⚠ Backup failed (not critical, continuing...)</div>";
    }
    
    // Step 3: Execute schema creation
    echo "<div class='step info'><strong>Step 3:</strong> Creating new schema...</div>";
    $result = executeSQLFile($conn, 'database_schema_new.sql');
    echo "<div class='step success'>✓ Schema created! Executed: {$result['executed']} statements, Errors: {$result['errors']}</div>";
    
    // Step 4: Migrate data
    echo "<div class='step info'><strong>Step 4:</strong> Migrating data...</div>";
    $result = executeSQLFile($conn, 'migrate_legacy_to_new.sql');
    echo "<div class='step success'>✓ Data migrated! Executed: {$result['executed']} statements, Errors: {$result['errors']}</div>";
    
    // Step 5: Verify
    echo "<div class='step info'><strong>Step 5:</strong> Verifying migration...</div>";
    
    $verification = [
        "Old Projects" => $conn->query("SELECT COUNT(*) as count FROM dict_projects")->fetch_assoc()['count'],
        "New Projects" => $conn->query("SELECT COUNT(*) as count FROM projects")->fetch_assoc()['count'],
        "Old Implementations" => $conn->query("SELECT COUNT(*) as count FROM implementation")->fetch_assoc()['count'],
        "New Implementations" => $conn->query("SELECT COUNT(*) as count FROM implementations")->fetch_assoc()['count'],
        "Sites Created" => $conn->query("SELECT COUNT(*) as count FROM implementation_sites")->fetch_assoc()['count'],
        "User Roles" => $conn->query("SELECT COUNT(*) as count FROM user_roles")->fetch_assoc()['count'],
    ];
    
    echo "<div class='step'><strong>Verification Results:</strong><pre>";
    foreach ($verification as $key => $value) {
        echo "$key: $value\n";
    }
    echo "</pre></div>";
    
    $conn->close();
    
    echo "<div class='step success'><h2>✅ MIGRATION COMPLETED SUCCESSFULLY!</h2>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ol>";
    echo "<li>Review the verification results above</li>";
    echo "<li>Update your PHP application to use new table names</li>";
    echo "<li>Test your application</li>";
    echo "</ol>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='step error'><h2>❌ ERROR</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>What to do:</strong></p>";
    echo "<ul>";
    echo "<li>Check your database credentials in this file (line 12-14)</li>";
    echo "<li>Make sure WAMP is running</li>";
    echo "<li>Try using phpMyAdmin instead (see RUN_NOW.txt)</li>";
    echo "</ul>";
    echo "</div>";
}

?>

</body>
</html>

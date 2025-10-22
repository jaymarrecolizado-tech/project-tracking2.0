<?php
require_once 'includes/config.php';

echo "Updating status column to support all status values...\n";

// Update the status column to support all the status values used in the application
$sql = "ALTER TABLE implementation MODIFY COLUMN status ENUM('Planned', 'Ongoing', 'Completed', 'Delayed', 'Cancelled') NOT NULL DEFAULT 'Ongoing'";

if ($conn->query($sql) === TRUE) {
    echo "Status column updated successfully!\n";
} else {
    echo "Error updating status column: " . $conn->error . "\n";
}

// Now update any existing records with 'Cancelled' status to 'Completed' if needed
$update_sql = "UPDATE implementation SET status = 'Completed' WHERE status = 'Cancelled'";
if ($conn->query($update_sql) === TRUE) {
    echo "Updated existing status values successfully!\n";
} else {
    echo "Error updating existing status values: " . $conn->error . "\n";
}

$conn->close();
?>
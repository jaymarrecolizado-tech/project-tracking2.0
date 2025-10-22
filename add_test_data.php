<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Add sample implementation data
$implementations_data = [
    ['project_id' => 1, 'municipality_id' => 1, 'implementation_date' => '2024-01-15', 'latitude' => 18.1955, 'longitude' => 120.5936, 'status' => 'Completed', 'remarks' => 'Successfully implemented Free Wi-Fi in Laoag City Hall'],
    ['project_id' => 2, 'municipality_id' => 2, 'implementation_date' => '2024-02-20', 'latitude' => 18.0559, 'longitude' => 120.5664, 'status' => 'Ongoing', 'remarks' => 'Digital literacy training ongoing at Batac City'],
    ['project_id' => 3, 'municipality_id' => 3, 'implementation_date' => '2024-03-10', 'latitude' => 17.5750, 'longitude' => 120.3833, 'status' => 'Delayed', 'remarks' => 'Tech4ED program delayed due to equipment issues'],
    ['project_id' => 1, 'municipality_id' => 4, 'implementation_date' => '2024-04-05', 'latitude' => 17.6158, 'longitude' => 120.4214, 'status' => 'Planned', 'remarks' => 'Free Wi-Fi installation planned for Candon City']
];

echo "Adding test implementation data...\n";

foreach ($implementations_data as $data) {
    if (addImplementationData($conn, $data)) {
        echo "Added implementation for project {$data['project_id']} in municipality {$data['municipality_id']}\n";
    } else {
        echo "Failed to add implementation: " . $conn->error . "\n";
    }
}

echo "Test data insertion completed!\n";
?>
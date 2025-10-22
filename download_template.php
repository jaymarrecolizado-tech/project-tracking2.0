<?php
session_start();
require_once 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=implementation_template.csv');

// Create file pointer
$output = fopen('php://output', 'w');

// Add BOM for Excel UTF-8 support
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Add header row
fputcsv($output, [
    'project_name',
    'province_name', 
    'municipality_name',
    'implementation_date',
    'latitude',
    'longitude',
    'status',
    'remarks',
    'site_name'
]);

// Add sample rows
fputcsv($output, [
    'Sample Project Name',
    'Ilocos Norte',
    'Laoag City',
    '2025-01-15',
    '18.1969',
    '120.5937',
    'Ongoing',
    'Sample implementation remarks',
    'Municipal Hall'
]);

fputcsv($output, [
    'Sample Project Name',
    'Ilocos Sur',
    'Vigan City',
    '2025-02-20',
    '17.5747',
    '120.3869',
    'Planned',
    'Another sample entry',
    'Vigan Elementary School'
]);

fclose($output);
exit;

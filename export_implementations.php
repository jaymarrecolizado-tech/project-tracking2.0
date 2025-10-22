<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get all implementations
$implementations = getAllImplementations($conn);

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=implementations_export_' . date('Y-m-d') . '.csv');

// Create file pointer
$output = fopen('php://output', 'w');

// Add BOM for Excel UTF-8 support
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Add header row
fputcsv($output, [
    'Implementation ID',
    'Project Name',
    'Province',
    'Municipality',
    'Site Name',
    'Implementation Date',
    'Latitude',
    'Longitude',
    'Status',
    'Remarks'
]);

// Add data rows
foreach ($implementations as $impl) {
    fputcsv($output, [
        $impl['implementation_id'],
        $impl['project_name'],
        $impl['province_name'],
        $impl['municipality_name'],
        $impl['site_name'] ?? '',
        $impl['implementation_date'],
        $impl['latitude'],
        $impl['longitude'],
        $impl['status'],
        $impl['remarks']
    ]);
}

fclose($output);
exit;

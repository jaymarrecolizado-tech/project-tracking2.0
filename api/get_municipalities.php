<?php
// Include configuration and functions
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if province_id is provided
if (!isset($_GET['province_id']) || empty($_GET['province_id'])) {
    echo json_encode(['error' => 'Province ID is required']);
    exit;
}

$province_id = intval($_GET['province_id']);

// Get municipalities for the province
$municipalities = getMunicipalitiesByProvince($conn, $province_id);

// Return as JSON
echo json_encode($municipalities);
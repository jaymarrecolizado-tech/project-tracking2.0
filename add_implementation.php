<?php
// Start session
session_start();

// Include configuration and functions
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get projects and provinces for the form
$projects = getProjects($conn);
$provinces = getProvinces($conn);

$success_message = '';
$error_message = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $project_id = $_POST['project_id'] ?? '';
    $province_id = $_POST['province_id'] ?? '';
    $municipality_id = $_POST['municipality_id'] ?? '';
    $implementation_date = $_POST['implementation_date'] ?? '';
    $latitude = $_POST['latitude'] ?? '';
    $longitude = $_POST['longitude'] ?? '';
    $status = $_POST['status'] ?? 'Ongoing';
    $remarks = $_POST['remarks'] ?? '';
    $site_name = $_POST['site_name'] ?? '';
    
    // Validate inputs
    if (empty($project_id) || empty($municipality_id) || empty($implementation_date) || 
        empty($latitude) || empty($longitude)) {
        $error_message = 'Please fill in all required fields';
    } else {
        // Add implementation with site name
        $data = [
            'project_id' => (int)$project_id,
            'municipality_id' => (int)$municipality_id,
            'implementation_date' => $implementation_date,
            'latitude' => (float)$latitude,
            'longitude' => (float)$longitude,
            'status' => $status,
            'remarks' => $remarks,
            'site_name' => !empty($site_name) ? $site_name : 'Site ' . uniqid(),
            'site_type' => 'Other'
        ];
        if (addImplementationData($conn, $data)) {
            $success_message = 'Implementation added successfully';
            // Reset form
            $project_id = $province_id = $municipality_id = $implementation_date = '';
            $latitude = $longitude = $remarks = $site_name = '';
            $status = 'Ongoing';
        } else {
            $error_message = 'Error adding implementation: ' . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Implementation - <?php echo APP_NAME; ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.3/dist/leaflet.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Navigation Bar -->
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Add Implementation</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="implementations.php" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-list"></i> All Implementations
                        </a>
                    </div>
                </div>
                
                <?php if (!empty($success_message)): ?>
                <div class="alert alert-success" role="alert">
                    <?php echo $success_message; ?>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger" role="alert">
                    <?php echo $error_message; ?>
                </div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Implementation Details</h6>
                            </div>
                            <div class="card-body">
                                <form method="post" action="">
                                    <div class="mb-3">
                                        <label for="project_id" class="form-label">Project <span class="text-danger">*</span></label>
                                        <select class="form-select" id="project_id" name="project_id" required>
                                            <option value="">Select Project</option>
                                            <?php foreach ($projects as $project): ?>
                                            <option value="<?php echo $project['project_id']; ?>" <?php echo (isset($project_id) && $project_id == $project['project_id']) ? 'selected' : ''; ?>>
                                                <?php echo $project['project_name']; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="province_id" class="form-label">Province <span class="text-danger">*</span></label>
                                        <select class="form-select" id="province_id" name="province_id" required>
                                            <option value="">Select Province</option>
                                            <?php foreach ($provinces as $province): ?>
                                            <option value="<?php echo $province['province_id']; ?>" <?php echo (isset($province_id) && $province_id == $province['province_id']) ? 'selected' : ''; ?>>
                                                <?php echo $province['province_name']; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="municipality_id" class="form-label">Municipality <span class="text-danger">*</span></label>
                                        <select class="form-select" id="municipality_id" name="municipality_id" required>
                                            <option value="">Select Municipality</option>
                                            <!-- Will be populated via AJAX -->
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="site_name" class="form-label">Site Name</label>
                                        <input type="text" class="form-control" id="site_name" name="site_name" value="<?php echo $site_name ?? ''; ?>" placeholder="e.g., Municipal Hall, School Name">
                                        <div class="form-text">Optional: Name or description of the implementation site</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="implementation_date" class="form-label">Implementation Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="implementation_date" name="implementation_date" value="<?php echo $implementation_date ?? ''; ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status">
                                            <option value="Planned" <?php echo (isset($status) && $status == 'Planned') ? 'selected' : ''; ?>>Planned</option>
                                            <option value="Ongoing" <?php echo (isset($status) && $status == 'Ongoing') ? 'selected' : ''; ?>>Ongoing</option>
                                            <option value="Completed" <?php echo (isset($status) && $status == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                                            <option value="Delayed" <?php echo (isset($status) && $status == 'Delayed') ? 'selected' : ''; ?>>Delayed</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="remarks" class="form-label">Remarks</label>
                                        <textarea class="form-control" id="remarks" name="remarks" rows="3"><?php echo $remarks ?? ''; ?></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Location <span class="text-danger">*</span></label>
                                        <div class="input-group mb-3">
                                            <span class="input-group-text">Latitude</span>
                                            <input type="text" class="form-control" id="latitude" name="latitude" value="<?php echo $latitude ?? ''; ?>" required>
                                            <span class="input-group-text">Longitude</span>
                                            <input type="text" class="form-control" id="longitude" name="longitude" value="<?php echo $longitude ?? ''; ?>" required>
                                        </div>
                                        <div class="form-text">Click on the map to set coordinates</div>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i> Save Implementation
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Location Map</h6>
                            </div>
                            <div class="card-body">
                                <div id="map" style="height: 400px;"></div>
                                <div class="mt-2 small text-muted">
                                    Click on the map to set the implementation location coordinates
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        // Initialize map
        var map = L.map('map').setView([16.6022, 120.3074], 8); // Center on Ilocos Region
        var marker;
        
        // Add OpenStreetMap tile layer
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);
        
        // Handle map click to set marker and update coordinates
        map.on('click', function(e) {
            // Update form fields
            document.getElementById('latitude').value = e.latlng.lat.toFixed(8);
            document.getElementById('longitude').value = e.latlng.lng.toFixed(8);
            
            // Update or add marker
            if (marker) {
                marker.setLatLng(e.latlng);
            } else {
                marker = L.marker(e.latlng).addTo(map);
            }
        });
        
        // Load municipalities when province is selected
        $('#province_id').change(function() {
            var province_id = $(this).val();
            if (province_id) {
                $.ajax({
                    url: 'api/get_municipalities.php',
                    type: 'GET',
                    data: { province_id: province_id },
                    dataType: 'json',
                    success: function(data) {
                        var options = '<option value="">Select Municipality</option>';
                        $.each(data, function(index, municipality) {
                            options += '<option value="' + municipality.municipality_id + '">' + 
                                       municipality.municipality_name + '</option>';
                        });
                        $('#municipality_id').html(options);
                    },
                    error: function() {
                        alert('Error loading municipalities');
                    }
                });
            } else {
                $('#municipality_id').html('<option value="">Select Municipality</option>');
            }
        });
        
        // Set initial marker if coordinates are provided
        $(document).ready(function() {
            var lat = $('#latitude').val();
            var lng = $('#longitude').val();
            
            if (lat && lng) {
                var latlng = L.latLng(lat, lng);
                marker = L.marker(latlng).addTo(map);
                map.setView(latlng, 10);
            }
            
            // Load municipalities if province is already selected
            if ($('#province_id').val()) {
                $('#province_id').trigger('change');
            }
        });
    </script>
</body>
</html>
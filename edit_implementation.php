<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: implementations.php');
    exit;
}

$implementation_id = $_GET['id'];
$implementation = getImplementationById($conn, $implementation_id);

if (!$implementation) {
    header('Location: implementations.php');
    exit;
}

// Get municipality details to find province_id
$stmt = $conn->prepare("SELECT province_id FROM municipalities WHERE municipality_id = ?");
$stmt->bind_param("i", $implementation['municipality_id']);
$stmt->execute();
$muni_result = $stmt->get_result();
$muni_data = $muni_result->fetch_assoc();
$province_id = $muni_data['province_id'];

// Get projects, provinces, and municipalities
$projects = getProjects($conn);
$provinces = getProvinces($conn);
$municipalities = getMunicipalitiesByProvinceId($conn, $province_id);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_id = $_POST['project_id'];
    $province_id = $_POST['province_id'];
    $municipality_id = $_POST['municipality_id'];
    $implementation_date = $_POST['implementation_date'];
    $status = $_POST['status'];
    $remarks = $_POST['remarks'];
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];
    $site_name = $_POST['site_name'] ?? '';
    
    // Validate inputs
    $errors = [];
    
    if (empty($project_id)) {
        $errors[] = 'Project is required';
    }
    
    if (empty($province_id)) {
        $errors[] = 'Province is required';
    }
    
    if (empty($municipality_id)) {
        $errors[] = 'Municipality is required';
    }
    
    if (empty($implementation_date)) {
        $errors[] = 'Implementation date is required';
    }
    
    if (empty($latitude) || empty($longitude)) {
        $errors[] = 'Location coordinates are required';
    }
    
    // If no errors, update implementation
    if (empty($errors)) {
        $data = [
            'project_id' => (int)$project_id,
            'municipality_id' => (int)$municipality_id,
            'implementation_date' => $implementation_date,
            'latitude' => (float)$latitude,
            'longitude' => (float)$longitude,
            'status' => $status,
            'remarks' => $remarks,
            'site_name' => !empty($site_name) ? $site_name : $implementation['site_name'],
            'site_type' => 'Other'
        ];
        
        $result = updateImplementationData($conn, $implementation_id, $data);
        
        if ($result) {
            header('Location: implementations.php?success=Implementation updated successfully');
            exit;
        } else {
            $errors[] = 'Failed to update implementation';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Implementation - <?php echo APP_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.3/dist/leaflet.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="content">
            <!-- Navbar -->
            <?php include 'includes/navbar.php'; ?>
            
            <!-- Page Content -->
            <div class="container-fluid p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-edit me-2"></i> Edit Implementation</h2>
                    <a href="implementations.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i> Back to Implementations
                    </a>
                </div>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <div class="card shadow-sm">
                    <div class="card-body">
                        <form method="post">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="project_id" class="form-label">Project</label>
                                    <select class="form-select" id="project_id" name="project_id" required>
                                        <option value="">Select Project</option>
                                        <?php foreach ($projects as $project): ?>
                                            <option value="<?php echo $project['project_id']; ?>" <?php echo ($project['project_id'] == $implementation['project_id']) ? 'selected' : ''; ?>>
                                                <?php echo $project['project_name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="implementation_date" class="form-label">Implementation Date</label>
                                    <input type="date" class="form-control" id="implementation_date" name="implementation_date" value="<?php echo $implementation['implementation_date']; ?>" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="site_name" class="form-label">Site Name</label>
                                    <input type="text" class="form-control" id="site_name" name="site_name" value="<?php echo htmlspecialchars($implementation['site_name'] ?? ''); ?>" placeholder="e.g., Municipal Hall">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="province_id" class="form-label">Province</label>
                                    <select class="form-select" id="province_id" name="province_id" required>
                                        <option value="">Select Province</option>
                                        <?php foreach ($provinces as $province): ?>
                                            <option value="<?php echo $province['province_id']; ?>" <?php echo ($province['province_id'] == $province_id) ? 'selected' : ''; ?>>
                                                <?php echo $province['province_name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row">
                                
                                <div class="col-md-6 mb-3">
                                    <label for="municipality_id" class="form-label">Municipality</label>
                                    <select class="form-select" id="municipality_id" name="municipality_id" required>
                                        <option value="">Select Municipality</option>
                                        <?php foreach ($municipalities as $municipality): ?>
                                            <option value="<?php echo $municipality['municipality_id']; ?>" <?php echo ($municipality['municipality_id'] == $implementation['municipality_id']) ? 'selected' : ''; ?>>
                                                <?php echo $municipality['municipality_name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="Planned" <?php echo ($implementation['status'] == 'Planned') ? 'selected' : ''; ?>>Planned</option>
                                        <option value="Ongoing" <?php echo ($implementation['status'] == 'Ongoing') ? 'selected' : ''; ?>>Ongoing</option>
                                        <option value="Completed" <?php echo ($implementation['status'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                                        <option value="Delayed" <?php echo ($implementation['status'] == 'Delayed') ? 'selected' : ''; ?>>Delayed</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="remarks" class="form-label">Remarks</label>
                                    <textarea class="form-control" id="remarks" name="remarks" rows="3"><?php echo $implementation['remarks']; ?></textarea>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Location</label>
                                <div id="map" style="height: 400px;"></div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="latitude" class="form-label">Latitude</label>
                                    <input type="text" class="form-control" id="latitude" name="latitude" value="<?php echo $implementation['latitude']; ?>" required readonly>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="longitude" class="form-label">Longitude</label>
                                    <input type="text" class="form-control" id="longitude" name="longitude" value="<?php echo $implementation['longitude']; ?>" required readonly>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="implementations.php" class="btn btn-secondary me-md-2">Cancel</a>
                                <button type="submit" class="btn btn-primary">Update Implementation</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize map
            var map = L.map('map').setView([<?php echo $implementation['latitude']; ?>, <?php echo $implementation['longitude']; ?>], 13);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
            
            // Add marker
            var marker = L.marker([<?php echo $implementation['latitude']; ?>, <?php echo $implementation['longitude']; ?>], {
                draggable: true
            }).addTo(map);
            
            // Update coordinates when marker is dragged
            marker.on('dragend', function(event) {
                var position = marker.getLatLng();
                $('#latitude').val(position.lat.toFixed(8));
                $('#longitude').val(position.lng.toFixed(8));
            });
            
            // Handle province change
            $('#province_id').change(function() {
                var province_id = $(this).val();
                
                if (province_id) {
                    // Get municipalities for selected province
                    $.ajax({
                        url: 'api/get_municipalities.php',
                        type: 'GET',
                        data: { province_id: province_id },
                        dataType: 'json',
                        success: function(data) {
                            var options = '<option value="">Select Municipality</option>';
                            
                            $.each(data, function(index, municipality) {
                                options += '<option value="' + municipality.municipality_id + '">' + municipality.municipality_name + '</option>';
                            });
                            
                            $('#municipality_id').html(options);
                        }
                    });
                } else {
                    $('#municipality_id').html('<option value="">Select Municipality</option>');
                }
            });
        });
    </script>
</body>
</html>
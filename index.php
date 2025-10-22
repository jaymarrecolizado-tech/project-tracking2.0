<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get all projects
$projects = getAllProjects($conn);

// Get all implementations with related data
$implementations = getAllImplementations($conn);

// Get all provinces for filter
$provinces = getAllProvinces($conn);

// Generate project colors
$project_colors = generateProjectColors($projects);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Tracking Dashboard</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="export_implementations.php" class="btn btn-sm btn-outline-success">
                                <i class="fas fa-file-export"></i> Export
                            </a>
                            <a href="import_implementations.php" class="btn btn-sm btn-outline-info">
                                <i class="fas fa-file-import"></i> Import
                            </a>
                        </div>
                        <div class="btn-group me-2">
                            <a href="add_implementation.php" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-plus"></i> Add Implementation
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Summary Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <h5 class="card-title">Total Projects</h5>
                                <h2 class="card-text"><?php echo count($projects); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <h5 class="card-title">Completed</h5>
                                <h2 class="card-text"><?php echo countImplementationsByStatus($implementations, 'Completed'); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <h5 class="card-title">Ongoing</h5>
                                <h2 class="card-text"><?php echo countImplementationsByStatus($implementations, 'Ongoing'); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-danger">
                            <div class="card-body">
                                <h5 class="card-title">Delayed</h5>
                                <h2 class="card-text"><?php echo countImplementationsByStatus($implementations, 'Delayed'); ?></h2>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Filters</h5>
                    </div>
                    <div class="card-body">
                        <form id="filterForm" class="row g-3">
                            <div class="col-md-3">
                                <label for="projectFilter" class="form-label">Project</label>
                                <select class="form-select" id="projectFilter">
                                    <option value="">All Projects</option>
                                    <?php foreach ($projects as $project): ?>
                                    <option value="<?php echo $project['project_id']; ?>"><?php echo $project['project_name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="provinceFilter" class="form-label">Province</label>
                                <select class="form-select" id="provinceFilter">
                                    <option value="">All Provinces</option>
                                    <?php foreach ($provinces as $province): ?>
                                    <option value="<?php echo $province['province_id']; ?>"><?php echo $province['province_name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="municipalityFilter" class="form-label">Municipality</label>
                                <select class="form-select" id="municipalityFilter">
                                    <option value="">All Municipalities</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="statusFilter" class="form-label">Status</label>
                                <select class="form-select" id="statusFilter">
                                    <option value="">All Status</option>
                                    <option value="Planned">Planned</option>
                                    <option value="Ongoing">Ongoing</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Delayed">Delayed</option>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Map -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Project Implementation Map</h5>
                    </div>
                    <div class="card-body">
                        <div id="map" style="height: 500px;"></div>
                    </div>
                </div>
                
                <!-- Recent Implementations -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5>Recent Implementations</h5>
                        <a href="implementations.php" class="btn btn-sm btn-outline-secondary">View All</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Project</th>
                                        <th>Location</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $recentImplementations = array_slice($implementations, 0, 5);
                                    foreach ($recentImplementations as $impl): 
                                    ?>
                                    <tr>
                                        <td><?php echo $impl['project_name']; ?></td>
                                        <td><?php echo $impl['municipality_name'] . ', ' . $impl['province_name']; ?></td>
                                        <td><?php echo $impl['implementation_date']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo getStatusBadgeClass($impl['status']); ?>">
                                                <?php echo $impl['status']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="view_implementation.php?id=<?php echo $impl['implementation_id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="edit_implementation.php?id=<?php echo $impl['implementation_id']; ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Convert PHP array to JavaScript
        const implementations = <?php echo json_encode($implementations); ?>;
        const projectColors = <?php echo json_encode($project_colors); ?>;
        
        // Initialize map
        const map = L.map('map').setView([17.0, 121.0], 7); // Center on Philippines
        
        // Add tile layer
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);
        
        // Helper to create a colored marker per project
        function createColoredMarker(impl) {
            const color = projectColors[String(impl.project_id)] || '#3388ff';
            return L.circleMarker([impl.latitude, impl.longitude], {
                radius: 8,
                color: color,
                fillColor: color,
                fillOpacity: 0.9,
                weight: 2
            })
            .addTo(map)
            .bindPopup(`
                <strong>${impl.project_name}</strong><br>
                Location: ${impl.municipality_name}, ${impl.province_name}<br>
                Date: ${impl.implementation_date}<br>
                Status: ${impl.status}<br>
                ${impl.remarks ? 'Remarks: ' + impl.remarks : ''}
            `);
        }
        
        // Add markers for each implementation
        implementations.forEach(impl => {
            createColoredMarker(impl);
        });
        
        // Handle province-municipality filter relationship
        document.getElementById('provinceFilter').addEventListener('change', function() {
            const provinceId = this.value;
            const municipalitySelect = document.getElementById('municipalityFilter');
            
            // Clear current options
            municipalitySelect.innerHTML = '<option value="">All Municipalities</option>';
            
            if (provinceId) {
                // Fetch municipalities for the selected province
                fetch(`api/get_municipalities.php?province_id=${provinceId}`)
                    .then(response => response.json())
                    .then(data => {
                        data.forEach(municipality => {
                            const option = document.createElement('option');
                            option.value = municipality.municipality_id;
                            option.textContent = municipality.municipality_name;
                            municipalitySelect.appendChild(option);
                        });
                    });
            }
        });
        
        // Handle filter changes
        const filterForm = document.getElementById('filterForm');
        filterForm.addEventListener('change', function() {
            const projectId = document.getElementById('projectFilter').value;
            const provinceId = document.getElementById('provinceFilter').value;
            const municipalityId = document.getElementById('municipalityFilter').value;
            const status = document.getElementById('statusFilter').value;
            
            // Filter implementations based on selected criteria
            const filteredImplementations = implementations.filter(impl => {
                return (!projectId || impl.project_id == projectId) &&
                       (!provinceId || impl.province_id == provinceId) &&
                       (!municipalityId || impl.municipality_id == municipalityId) &&
                       (!status || impl.status == status);
            });
            
            // Clear existing markers
            map.eachLayer(layer => {
                if (layer instanceof L.Marker || layer instanceof L.CircleMarker) {
                    map.removeLayer(layer);
                }
            });
            
            // Add filtered markers
            filteredImplementations.forEach(impl => {
                createColoredMarker(impl);
            });
        });
    </script>
</body>
</html>
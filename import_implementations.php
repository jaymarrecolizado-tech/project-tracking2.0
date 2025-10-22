<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$success_message = '';
$error_message = '';
$import_results = [];

// Process CSV/Excel upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['import_file'])) {
    $file = $_FILES['import_file'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_ext, ['csv', 'txt'])) {
            $handle = fopen($file['tmp_name'], 'r');
            
            // Skip header row
            $header = fgetcsv($handle);
            
            $success_count = 0;
            $error_count = 0;
            
            while (($data = fgetcsv($handle)) !== FALSE) {
                // Expected format: project_name, province_name, municipality_name, implementation_date, latitude, longitude, status, remarks, site_name
                if (count($data) >= 7) {
                    // Get IDs from names
                    $project_id = getProjectIdByName($conn, trim($data[0]));
                    $province_id = getProvinceIdByName($conn, trim($data[1]));
                    $municipality_id = getMunicipalityIdByName($conn, trim($data[2]));
                    
                    if ($project_id && $municipality_id) {
                        $implementation_data = [
                            'project_id' => $project_id,
                            'municipality_id' => $municipality_id,
                            'implementation_date' => trim($data[3]),
                            'latitude' => floatval($data[4]),
                            'longitude' => floatval($data[5]),
                            'status' => trim($data[6]) ?: 'Ongoing',
                            'remarks' => isset($data[7]) ? trim($data[7]) : '',
                            'site_name' => isset($data[8]) && !empty(trim($data[8])) ? trim($data[8]) : 'Site ' . uniqid(),
                            'site_type' => 'Other'
                        ];
                        
                        if (addImplementationData($conn, $implementation_data)) {
                            $success_count++;
                        } else {
                            $error_count++;
                            $import_results[] = "Failed to import: {$data[0]} - {$data[2]}";
                        }
                    } else {
                        $error_count++;
                        $import_results[] = "Invalid data: {$data[0]} - {$data[2]} (Project or Municipality not found)";
                    }
                }
            }
            
            fclose($handle);
            
            $success_message = "Import completed: $success_count successful, $error_count failed";
        } else {
            $error_message = 'Please upload a CSV file';
        }
    } else {
        $error_message = 'File upload error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Implementations - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="fas fa-file-import me-2"></i>Import Implementations</h1>
                </div>
                
                <?php if (!empty($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($import_results)): ?>
                <div class="alert alert-warning">
                    <h6>Import Errors:</h6>
                    <ul class="mb-0">
                        <?php foreach ($import_results as $result): ?>
                        <li><?php echo htmlspecialchars($result); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-8">
                        <div class="card shadow mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-upload me-2"></i>Upload CSV File</h5>
                            </div>
                            <div class="card-body">
                                <form method="post" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <label for="import_file" class="form-label">Select CSV File</label>
                                        <input class="form-control" type="file" id="import_file" name="import_file" accept=".csv,.txt" required>
                                        <div class="form-text">Upload a CSV file with implementation data</div>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <h6><i class="fas fa-info-circle me-2"></i>CSV Format Requirements:</h6>
                                        <p class="mb-2">Your CSV file should have the following columns (with header row):</p>
                                        <ol class="mb-0">
                                            <li><strong>project_name</strong> - Exact project name from database</li>
                                            <li><strong>province_name</strong> - Province name</li>
                                            <li><strong>municipality_name</strong> - Municipality name</li>
                                            <li><strong>implementation_date</strong> - Date (YYYY-MM-DD format)</li>
                                            <li><strong>latitude</strong> - Latitude coordinate</li>
                                            <li><strong>longitude</strong> - Longitude coordinate</li>
                                            <li><strong>status</strong> - Planned, Ongoing, Completed, or Delayed</li>
                                            <li><strong>remarks</strong> - Optional notes</li>
                                            <li><strong>site_name</strong> - Optional site name (e.g., "Municipal Hall")</li>
                                        </ol>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="fas fa-file-import me-2"></i>Import Data
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card shadow mb-4">
                            <div class="card-header bg-success text-white">
                                <h6 class="mb-0"><i class="fas fa-download me-2"></i>Download Template</h6>
                            </div>
                            <div class="card-body">
                                <p>Download a CSV template to ensure proper formatting:</p>
                                <a href="download_template.php" class="btn btn-success w-100">
                                    <i class="fas fa-file-csv me-2"></i>Download CSV Template
                                </a>
                            </div>
                        </div>
                        
                        <div class="card shadow">
                            <div class="card-header bg-warning">
                                <h6 class="mb-0"><i class="fas fa-list me-2"></i>Available Data</h6>
                            </div>
                            <div class="card-body">
                                <p><strong>Projects:</strong></p>
                                <ul class="small">
                                    <?php 
                                    $projects = getAllProjects($conn);
                                    foreach (array_slice($projects, 0, 5) as $project): 
                                    ?>
                                    <li><?php echo $project['project_name']; ?></li>
                                    <?php endforeach; ?>
                                    <?php if (count($projects) > 5): ?>
                                    <li class="text-muted">... and <?php echo count($projects) - 5; ?> more</li>
                                    <?php endif; ?>
                                </ul>
                                <a href="projects.php" class="btn btn-sm btn-outline-secondary">View All Projects</a>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

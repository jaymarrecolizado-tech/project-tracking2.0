<?php
/**
 * Helper functions for the Project Tracking System
 */

// Generate time-based password
function generateTimeBasedPassword() {
    $now = new DateTime();
    
    // Get current hour (24-hour format) and minute
    $hour = $now->format('H');
    $minute = $now->format('i');
    
    // Create base string (format: HHMM)
    $time_str = $hour . $minute;
    
    // Create a simple algorithm for the password
    $dynamic_password = "dict{$time_str}r2";
    
    return $dynamic_password;
}

// Get user by username
function getUserByUsername($conn, $username) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        return $result->fetch_assoc();
    }
    
    return null;
}

// Get all projects
function getAllProjects($conn) {
    $result = $conn->query("SELECT * FROM projects ORDER BY project_name");
    $projects = [];
    
    if ($result === false) {
        error_log("getAllProjects query error: " . $conn->error);
        return $projects;
    }
    
    while ($row = $result->fetch_assoc()) {
        $projects[] = $row;
    }
    
    return $projects;
}

// Compatibility alias used by some pages
function getProjects($conn) {
    return getAllProjects($conn);
}

// Get all provinces
function getAllProvinces($conn) {
    $result = $conn->query("SELECT * FROM provinces ORDER BY province_name");
    $provinces = [];
    
    if ($result === false) {
        error_log("getAllProvinces query error: " . $conn->error);
        return $provinces;
    }
    
    while ($row = $result->fetch_assoc()) {
        $provinces[] = $row;
    }
    
    return $provinces;
}

// Compatibility alias used by some pages
function getProvinces($conn) {
    return getAllProvinces($conn);
}

// Get municipalities by province
function getMunicipalitiesByProvince($conn, $province_id) {
    $stmt = $conn->prepare("SELECT * FROM municipalities WHERE province_id = ? ORDER BY municipality_name");
    $stmt->bind_param("i", $province_id);
    if (!$stmt->execute()) {
        error_log("getMunicipalitiesByProvince execute error: " . $stmt->error);
        return [];
    }
    $result = $stmt->get_result();
    $municipalities = [];
    
    if (!$result) {
        error_log("getMunicipalitiesByProvince get_result error: " . $stmt->error);
        return $municipalities;
    }
    
    while ($row = $result->fetch_assoc()) {
        $municipalities[] = $row;
    }
    
    return $municipalities;
}

// Compatibility alias used by some pages
function getMunicipalitiesByProvinceId($conn, $province_id) {
    return getMunicipalitiesByProvince($conn, $province_id);
}

// Get all implementations with related data
function getAllImplementations($conn) {
    $query = "
        SELECT im.implementation_id, pr.project_id, pr.project_name, 
               pv.province_name, m.municipality_name, 
               DATE_FORMAT(im.implementation_date, '%Y-%m-%d') as implementation_date,
               s.latitude, s.longitude, 
               im.status, im.remarks,
               pv.province_id, m.municipality_id, s.site_id, s.site_name
        FROM implementations im
        JOIN projects pr ON im.project_id = pr.project_id
        JOIN implementation_sites s ON im.site_id = s.site_id
        JOIN municipalities m ON s.municipality_id = m.municipality_id
        JOIN provinces pv ON m.province_id = pv.province_id
        ORDER BY im.implementation_date DESC
    ";
    
    $result = $conn->query($query);
    $implementations = [];
    
    if ($result === false) {
        error_log("getAllImplementations query error: " . $conn->error);
        return $implementations;
    }
    
    while ($row = $result->fetch_assoc()) {
        $implementations[] = $row;
    }
    
    return $implementations;
}

// Compatibility alias used by some pages
function getImplementations($conn) {
    return getAllImplementations($conn);
}

// Get implementation by ID
function getImplementationById($conn, $implementation_id) {
    $stmt = $conn->prepare("
        SELECT im.*, pr.project_name, pv.province_name, m.municipality_name,
               s.site_id, s.site_name, s.latitude, s.longitude, s.site_type
        FROM implementations im
        JOIN projects pr ON im.project_id = pr.project_id
        JOIN implementation_sites s ON im.site_id = s.site_id
        JOIN municipalities m ON s.municipality_id = m.municipality_id
        JOIN provinces pv ON m.province_id = pv.province_id
        WHERE im.implementation_id = ?
    ");
    $stmt->bind_param("i", $implementation_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        return $result->fetch_assoc();
    }
    
    return null;
}

// Add new implementation
function addImplementationData($conn, $data) {
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // First, find or create a site
        $site_id = findOrCreateSite($conn, [
            'municipality_id' => $data['municipality_id'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'site_name' => $data['site_name'] ?? 'Site ' . uniqid(),
            'site_type' => $data['site_type'] ?? 'Other'
        ]);
        
        // Then create the implementation
        $stmt = $conn->prepare("
            INSERT INTO implementations 
            (project_id, site_id, implementation_date, status, remarks)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            "iisss", 
            $data['project_id'], 
            $site_id, 
            $data['implementation_date'], 
            $data['status'], 
            $data['remarks']
        );
        
        $result = $stmt->execute();
        $conn->commit();
        return $result;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("addImplementationData error: " . $e->getMessage());
        return false;
    }
}

// Helper function to find or create a site
function findOrCreateSite($conn, $data) {
    // Try to find existing site with same coordinates
    $stmt = $conn->prepare("
        SELECT site_id FROM implementation_sites 
        WHERE municipality_id = ? 
        AND ABS(latitude - ?) < 0.0001 
        AND ABS(longitude - ?) < 0.0001
        LIMIT 1
    ");
    $stmt->bind_param("idd", $data['municipality_id'], $data['latitude'], $data['longitude']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        return $row['site_id'];
    }
    
    // Create new site
    $stmt = $conn->prepare("
        INSERT INTO implementation_sites 
        (site_name, site_type, municipality_id, latitude, longitude)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "ssidd", 
        $data['site_name'], 
        $data['site_type'], 
        $data['municipality_id'], 
        $data['latitude'], 
        $data['longitude']
    );
    
    if ($stmt->execute()) {
        return $conn->insert_id;
    }
    
    throw new Exception("Failed to create site");
}

// Backward-compatible signature used by some pages
function addImplementation($conn, $project_id, $municipality_id, $implementation_date, $latitude, $longitude, $status, $remarks) {
    $data = [
        'project_id' => (int)$project_id,
        'municipality_id' => (int)$municipality_id,
        'implementation_date' => $implementation_date,
        'latitude' => (float)$latitude,
        'longitude' => (float)$longitude,
        'status' => $status,
        'remarks' => $remarks,
        'site_name' => 'Site ' . uniqid(),
        'site_type' => 'Other'
    ];
    return addImplementationData($conn, $data);
}

// Update implementation
function updateImplementationData($conn, $implementation_id, $data) {
    $conn->begin_transaction();
    
    try {
        // Get current implementation to find site_id
        $current = getImplementationById($conn, $implementation_id);
        if (!$current) {
            throw new Exception("Implementation not found");
        }
        
        // Update or create new site if coordinates changed
        if (isset($data['latitude']) && isset($data['longitude'])) {
            $site_id = findOrCreateSite($conn, [
                'municipality_id' => $data['municipality_id'] ?? $current['municipality_id'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'site_name' => $data['site_name'] ?? $current['site_name'],
                'site_type' => $data['site_type'] ?? $current['site_type']
            ]);
        } else {
            $site_id = $current['site_id'];
        }
        
        // Update implementation
        $stmt = $conn->prepare("
            UPDATE implementations 
            SET project_id = ?, site_id = ?, implementation_date = ?, status = ?, remarks = ?
            WHERE implementation_id = ?
        ");
        
        $stmt->bind_param(
            "iisssi", 
            $data['project_id'], 
            $site_id,
            $data['implementation_date'], 
            $data['status'], 
            $data['remarks'],
            $implementation_id
        );
        
        $result = $stmt->execute();
        $conn->commit();
        return $result;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("updateImplementationData error: " . $e->getMessage());
        return false;
    }
}

// Backward-compatible signature used by some pages
function updateImplementation($conn, $implementation_id, $project_id, $municipality_id, $implementation_date, $latitude, $longitude, $status, $remarks) {
    $data = [
        'project_id' => (int)$project_id,
        'municipality_id' => (int)$municipality_id,
        'implementation_date' => $implementation_date,
        'latitude' => (float)$latitude,
        'longitude' => (float)$longitude,
        'status' => $status,
        'remarks' => $remarks
    ];
    return updateImplementationData($conn, $implementation_id, $data);
}

// Delete implementation
function deleteImplementation($conn, $implementation_id) {
    $stmt = $conn->prepare("DELETE FROM implementations WHERE implementation_id = ?");
    $stmt->bind_param("i", $implementation_id);
    return $stmt->execute();
}

// Count implementations by status
function countImplementationsByStatus($implementations, $status) {
    $count = 0;
    
    foreach ($implementations as $impl) {
        if ($impl['status'] === $status) {
            $count++;
        }
    }
    
    return $count;
}

// Generate distinct colors for projects
function generateProjectColors($projects) {
    // Predefined colors for better visibility on the map
    $colors = [
        '#FF0000', '#00FF00', '#0000FF', '#FFA500', 
        '#800080', '#008080', '#FFD700', '#FF69B4',
        '#4B0082', '#006400', '#8B0000', '#483D8B'
    ];
    
    $project_colors = [];
    
    foreach ($projects as $index => $project) {
        $color_index = $index % count($colors);
        $project_colors[$project['project_id']] = $colors[$color_index];
    }
    
    return $project_colors;
}

// Get appropriate badge class for status
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'Completed':
            return 'success';
        case 'Ongoing':
            return 'warning';
        case 'Planned':
            return 'primary';
        case 'Delayed':
            return 'danger';
        default:
            return 'secondary';
    }
}

// Get project ID by name
function getProjectIdByName($conn, $project_name) {
    $stmt = $conn->prepare("SELECT project_id FROM projects WHERE project_name = ?");
    $stmt->bind_param("s", $project_name);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        return $row['project_id'];
    }
    return null;
}

// Get province ID by name
function getProvinceIdByName($conn, $province_name) {
    $stmt = $conn->prepare("SELECT province_id FROM provinces WHERE province_name = ?");
    $stmt->bind_param("s", $province_name);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        return $row['province_id'];
    }
    return null;
}

// Get municipality ID by name
function getMunicipalityIdByName($conn, $municipality_name) {
    $stmt = $conn->prepare("SELECT municipality_id FROM municipalities WHERE municipality_name = ?");
    $stmt->bind_param("s", $municipality_name);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        return $row['municipality_id'];
    }
    return null;
}

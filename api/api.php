<?php
/**
 * Unified GPS Tracking API
 * Handles all location tracking and user management functions
 * Usage: api.php?action=ACTION_NAME&parameter=value
 */

// Disable error display for API
error_reporting(0);
ini_set('display_errors', 0);

// Set JSON header FIRST thing
header('Content-Type: application/json');

// Include config
require_once '../include/config.php';

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

// For POST requests with JSON body
$input = json_decode(file_get_contents('php://input'), true);
if (!$input && $method === 'POST') {
    $input = $_POST;
}

// Main router
try {
    switch ($action) {
        case 'save_location':
            saveLocation($method, $input);
            break;
        case 'get_all_users':
            getAllUsers();
            break;
        case 'get_user_location':
            getUserLocation();
            break;
        case 'get_user_stats':
            getUserStats();
            break;
        case 'get_location_history':
            getLocationHistory();
            break;
        case 'delete_location':
            deleteLocation();
            break;
        case 'delete_user_locations':
            deleteUserLocations();
            break;
        case 'get_tracker_page':
            getTrackerPage();
            break;
        default:
            echo json_encode([
                'success' => false, 
                'error' => 'Invalid action. Available actions: save_location, get_all_users, get_user_location, get_user_stats, get_location_history, delete_location, delete_user_locations, get_tracker_page'
            ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

/**
 * Save user location
 */
function saveLocation($method, $input) {
    // Check authentication
    if (!isUserLoggedIn() && !isAdminLoggedIn()) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized - Please login first']);
        return;
    }
    
    if ($method !== 'POST') {
        echo json_encode(['error' => 'Only POST method allowed']);
        return;
    }
    
    // Get user ID from session
    $user_id = isUserLoggedIn() ? $_SESSION['user_id'] : $_SESSION['admin_id'];
    
    // Validate required fields
    if (!isset($input['latitude']) || !isset($input['longitude'])) {
        echo json_encode(['error' => 'Latitude and longitude are required']);
        return;
    }
    
    try {
        global $conn;
        
        $stmt = $conn->prepare("
            INSERT INTO locations (user_id, latitude, longitude, accuracy, speed, heading, location_time) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $latitude = floatval($input['latitude']);
        $longitude = floatval($input['longitude']);
        $accuracy = isset($input['accuracy']) ? intval($input['accuracy']) : null;
        $speed = isset($input['speed']) ? floatval($input['speed']) : null;
        $heading = isset($input['heading']) ? floatval($input['heading']) : null;
        
        $stmt->execute([$user_id, $latitude, $longitude, $accuracy, $speed, $heading]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Location saved successfully',
            'location_id' => $conn->lastInsertId(),
            'user_id' => $user_id
        ]);
        
    } catch(PDOException $e) {
        error_log("Database error in save_location: " . $e->getMessage());
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Get all users (admin only)
 */
function getAllUsers() {
    // Only admin can see all users
    if (!isAdminLoggedIn()) {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized - Admin access only']);
        return;
    }
    
    try {
        global $conn;
        
        $stmt = $conn->prepare("
            SELECT 
                u.id, 
                u.username, 
                u.email, 
                u.full_name, 
                u.status,
                u.created_at,
                l.latitude, 
                l.longitude, 
                l.accuracy,
                l.speed,
                l.location_time as last_location_time,
                TIMESTAMPDIFF(MINUTE, l.location_time, NOW()) as minutes_ago
            FROM users u
            LEFT JOIN locations l ON u.id = l.user_id
            LEFT JOIN (
                SELECT user_id, MAX(location_time) as max_time
                FROM locations
                GROUP BY user_id
            ) latest ON u.id = latest.user_id AND l.location_time = latest.max_time
            WHERE u.status = 'active'
            ORDER BY u.username ASC
        ");
        
        $stmt->execute();
        $users = $stmt->fetchAll();
        
        // Process the data for better readability
        foreach ($users as &$user) {
            if ($user['latitude']) $user['latitude'] = floatval($user['latitude']);
            if ($user['longitude']) $user['longitude'] = floatval($user['longitude']);
            $user['is_active'] = ($user['minutes_ago'] !== null && $user['minutes_ago'] <= 5);
            $user['has_location'] = ($user['latitude'] !== null && $user['longitude'] !== null);
            
            if ($user['last_location_time']) {
                $user['last_seen_human'] = time_elapsed_string($user['last_location_time']);
            } else {
                $user['last_seen_human'] = 'Never';
            }
        }
        
        echo json_encode([
            'success' => true, 
            'users' => $users,
            'total' => count($users),
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
    } catch(PDOException $e) {
        error_log("Database error in get_all_users: " . $e->getMessage());
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Get single user location
 */
function getUserLocation() {
    // Check authentication
    if (!isUserLoggedIn() && !isAdminLoggedIn()) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized - Please login first']);
        return;
    }
    
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;
    
    if (!$user_id) {
        echo json_encode(['error' => 'User ID is required']);
        return;
    }
    
    // Users can only see their own location unless they're admin
    if (!isAdminLoggedIn() && $user_id != $_SESSION['user_id']) {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized - You can only view your own location']);
        return;
    }
    
    try {
        global $conn;
        
        $stmt = $conn->prepare("
            SELECT 
                latitude, 
                longitude, 
                accuracy, 
                speed, 
                heading,
                location_time,
                TIMESTAMPDIFF(MINUTE, location_time, NOW()) as minutes_ago
            FROM locations 
            WHERE user_id = ? 
            ORDER BY location_time DESC 
            LIMIT 1
        ");
        
        $stmt->execute([$user_id]);
        $location = $stmt->fetch();
        
        if ($location) {
            $location['latitude'] = floatval($location['latitude']);
            $location['longitude'] = floatval($location['longitude']);
            $location['is_recent'] = ($location['minutes_ago'] <= 5);
            
            echo json_encode([
                'success' => true, 
                'location' => $location,
                'has_location' => true
            ]);
        } else {
            echo json_encode([
                'success' => true, 
                'has_location' => false,
                'message' => 'No location data available for this user'
            ]);
        }
        
    } catch(PDOException $e) {
        error_log("Database error in get_user_location: " . $e->getMessage());
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Get user statistics
 */
function getUserStats() {
    // Check authentication
    if (!isUserLoggedIn() && !isAdminLoggedIn()) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized - Please login first']);
        return;
    }
    
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;
    
    if (!$user_id) {
        // If no user_id specified, get stats for current user
        $user_id = isUserLoggedIn() ? $_SESSION['user_id'] : $_SESSION['admin_id'];
    }
    
    // Permission check
    if (!isAdminLoggedIn() && $user_id != $_SESSION['user_id']) {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized']);
        return;
    }
    
    try {
        global $conn;
        
        $stats = [];
        
        // Total locations count
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM locations WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats['total_locations'] = intval($stmt->fetch()['total']);
        
        // First location date
        $stmt = $conn->prepare("SELECT MIN(location_time) as first_date FROM locations WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats['first_tracked'] = $stmt->fetch()['first_date'];
        
        // Last 24 hours activity
        $stmt = $conn->prepare("
            SELECT COUNT(*) as last_24h 
            FROM locations 
            WHERE user_id = ? AND location_time >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        $stmt->execute([$user_id]);
        $stats['last_24h'] = intval($stmt->fetch()['last_24h']);
        
        // Average accuracy
        $stmt = $conn->prepare("
            SELECT AVG(accuracy) as avg_accuracy 
            FROM locations 
            WHERE user_id = ? AND accuracy IS NOT NULL
        ");
        $stmt->execute([$user_id]);
        $stats['avg_accuracy'] = round($stmt->fetch()['avg_accuracy'], 2);
        
        // Most active hour
        $stmt = $conn->prepare("
            SELECT HOUR(location_time) as hour, COUNT(*) as count
            FROM locations
            WHERE user_id = ?
            GROUP BY HOUR(location_time)
            ORDER BY count DESC
            LIMIT 1
        ");
        $stmt->execute([$user_id]);
        $active_hour = $stmt->fetch();
        $stats['most_active_hour'] = $active_hour ? intval($active_hour['hour']) : null;
        
        echo json_encode([
            'success' => true,
            'user_id' => $user_id,
            'stats' => $stats
        ]);
        
    } catch(PDOException $e) {
        error_log("Database error in get_user_stats: " . $e->getMessage());
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Get location history
 */
function getLocationHistory() {
    // Check authentication
    if (!isUserLoggedIn() && !isAdminLoggedIn()) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized - Please login first']);
        return;
    }
    
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
    $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
    
    // Limit maximum records
    if ($limit > 200) $limit = 200;
    
    if (!$user_id) {
        echo json_encode(['error' => 'User ID is required']);
        return;
    }
    
    // Users can only see their own history unless they're admin
    if (!isAdminLoggedIn() && $user_id != $_SESSION['user_id']) {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized - You can only view your own history']);
        return;
    }
    
    try {
        global $conn;
        
        // Get location history with pagination
        $stmt = $conn->prepare("
            SELECT 
                id,
                latitude, 
                longitude, 
                accuracy, 
                speed, 
                heading,
                location_time,
                DATE_FORMAT(location_time, '%Y-%m-%d %H:%i:%s') as formatted_time
            FROM locations 
            WHERE user_id = ? 
            ORDER BY location_time DESC 
            LIMIT ? OFFSET ?
        ");
        
        $stmt->bindParam(1, $user_id, PDO::PARAM_INT);
        $stmt->bindParam(2, $limit, PDO::PARAM_INT);
        $stmt->bindParam(3, $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $locations = $stmt->fetchAll();
        
        // Convert decimal values to float
        foreach ($locations as &$loc) {
            $loc['latitude'] = floatval($loc['latitude']);
            $loc['longitude'] = floatval($loc['longitude']);
            if ($loc['accuracy']) $loc['accuracy'] = intval($loc['accuracy']);
            if ($loc['speed']) $loc['speed'] = floatval($loc['speed']);
        }
        
        // Get total count for pagination
        $countStmt = $conn->prepare("SELECT COUNT(*) as total FROM locations WHERE user_id = ?");
        $countStmt->execute([$user_id]);
        $total = $countStmt->fetch()['total'];
        
        echo json_encode([
            'success' => true,
            'locations' => $locations,
            'total' => intval($total),
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => ($offset + $limit) < $total
        ]);
        
    } catch(PDOException $e) {
        error_log("Database error in get_location_history: " . $e->getMessage());
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Delete single location
 */
function deleteLocation() {
    // Only admin can delete locations
    if (!isAdminLoggedIn()) {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized - Admin access only']);
        return;
    }
    
    $location_id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id']) ? intval($_POST['id']) : 0);
    
    if (!$location_id) {
        echo json_encode(['error' => 'Location ID is required']);
        return;
    }
    
    try {
        global $conn;
        
        $stmt = $conn->prepare("DELETE FROM locations WHERE id = ?");
        $stmt->execute([$location_id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Location deleted successfully'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Location not found'
            ]);
        }
        
    } catch(PDOException $e) {
        error_log("Database error in delete_location: " . $e->getMessage());
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Delete all locations for a user
 */
function deleteUserLocations() {
    // Only admin can delete user locations
    if (!isAdminLoggedIn()) {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized - Admin access only']);
        return;
    }
    
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : (isset($_POST['user_id']) ? intval($_POST['user_id']) : 0);
    
    if (!$user_id) {
        echo json_encode(['error' => 'User ID is required']);
        return;
    }
    
    try {
        global $conn;
        
        $stmt = $conn->prepare("DELETE FROM locations WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Deleted ' . $stmt->rowCount() . ' locations for user',
            'deleted_count' => $stmt->rowCount()
        ]);
        
    } catch(PDOException $e) {
        error_log("Database error in delete_user_locations: " . $e->getMessage());
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

/**
 * Get the tracker page HTML (for embedding)
 */
function getTrackerPage() {
    // Check if user is logged in
    if (!isUserLoggedIn() && !isAdminLoggedIn()) {
        echo json_encode(['error' => 'Unauthorized']);
        return;
    }
    
    // Return the tracker HTML content
    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>GPS Tracker</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <style>
            #map { height: 400px; width: 100%; }
            .btn { padding: 10px; margin: 5px; cursor: pointer; }
            .btn-primary { background: #3498db; color: white; }
            .btn-success { background: #2ecc71; color: white; }
            .btn-danger { background: #e74c3c; color: white; }
        </style>
    </head>
    <body>
        <div id="map"></div>
        <div style="text-align: center; padding: 10px;">
            <button class="btn btn-primary" onclick="getLocation()">Get Location</button>
            <button class="btn btn-success" onclick="startTracking()">Start Tracking</button>
            <button class="btn btn-danger" onclick="stopTracking()">Stop Tracking</button>
        </div>
        <div id="status" style="text-align: center; padding: 10px;"></div>
        
        <script>
            let map;
            let marker;
            let trackingInterval;
            let isTracking = false;
            const userId = <?php echo isUserLoggedIn() ? $_SESSION['user_id'] : $_SESSION['admin_id']; ?>;
            
            function initMap() {
                map = L.map('map').setView([14.5995, 120.9842], 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
            }
            
            function updateStatus(msg) {
                document.getElementById('status').innerHTML = msg;
            }
            
            function saveLocation(position) {
                fetch('api.php?action=save_location', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude,
                        accuracy: position.coords.accuracy,
                        speed: position.coords.speed
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateStatus('Location saved at ' + new Date().toLocaleTimeString());
                    }
                });
            }
            
            function getLocation() {
                navigator.geolocation.getCurrentPosition(position => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    map.setView([lat, lng], 15);
                    if (marker) marker.setLatLng([lat, lng]);
                    else marker = L.marker([lat, lng]).addTo(map);
                    updateStatus(`Location: ${lat.toFixed(6)}, ${lng.toFixed(6)}`);
                });
            }
            
            function startTracking() {
                if (trackingInterval) clearInterval(trackingInterval);
                isTracking = true;
                updateStatus('Tracking started - every 5 seconds');
                
                navigator.geolocation.getCurrentPosition(pos => saveLocation(pos));
                trackingInterval = setInterval(() => {
                    navigator.geolocation.getCurrentPosition(pos => saveLocation(pos));
                }, 5000);
            }
            
            function stopTracking() {
                if (trackingInterval) clearInterval(trackingInterval);
                isTracking = false;
                updateStatus('Tracking stopped');
            }
            
            window.onload = initMap;
        </script>
    </body>
    </html>
    <?php
    $html = ob_get_clean();
    echo json_encode(['success' => true, 'html' => $html]);
}

/**
 * Helper function to format time elapsed
 */
function time_elapsed_string($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}
?>
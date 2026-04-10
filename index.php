<?php
require_once 'include/config.php';  // Changed from '../include/config.php'

// Check if user is logged in
$isLoggedIn = isUserLoggedIn() || isAdminLoggedIn();
$user_type = getCurrentUserType();
$username = '';
$user_id = '';

if ($isLoggedIn) {
    if (isUserLoggedIn()) {
        $username = $_SESSION['user_username'];
        $user_id = $_SESSION['user_id'];
    } else {
        $username = $_SESSION['admin_username'];
        $user_id = $_SESSION['admin_id'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GPS Tracking System - Home</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="./assets/index.css" />
    
</head>
<body>
    <?php if($isLoggedIn): ?>
    <div class="user-panel">
        <p>Welcome, <strong><?php echo htmlspecialchars($username); ?></strong> (<?php echo $user_type; ?>)</p>
        <a href="gps_tracker.php" class="btn btn-primary btn-small">📍 Go to Tracker</a>
        <?php if($user_type == 'admin'): ?>
            <a href="admin/admin_dashboard.php" class="btn btn-success btn-small">👥 Admin Panel</a>
        <?php endif; ?>
        <a href="logout.php" class="btn btn-outline btn-small" style="border-color: #e74c3c; color: #e74c3c;">Logout</a>
    </div>
    <?php endif; ?>
    
    <div class="hero">
        <h1>📍 GPS Tracking System</h1>
        <p>Real-time location tracking for individuals and teams</p>
        <?php if(!$isLoggedIn): ?>
            <div>
                <a href="auth/user_login.php" class="btn btn-primary">User Login</a>
                <a href="auth/admin_login.php" class="btn btn-outline">Admin Login</a>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="features">
        <h2>✨ Features</h2>
        <div class="feature-grid">
            <div class="feature-card">
                <div class="feature-icon">📍</div>
                <h3>Real-time Tracking</h3>
                <p>Track live locations with automatic updates every 5 seconds</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>Location History</h3>
                <p>View complete location history with timestamps and accuracy data</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">👥</div>
                <h3>Multi-User Support</h3>
                <p>Admin dashboard to track all users on a single map</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🔒</div>
                <h3>Secure Access</h3>
                <p>Role-based access control for admins and regular users</p>
            </div>
        </div>
    </div>
    
    <div class="map-preview">
        <h2>🗺️ Live Map Preview</h2>
        <div id="previewMap"></div>
        <p style="text-align: center; margin-top: 20px; color: #666;">
            <a href="gps_tracker.php" class="btn btn-primary">Launch Full Tracker →</a>
        </p>
    </div>
    
    <div class="footer">
        <p>&copy; 2024 GPS Tracking System. All rights reserved.</p>
        <p style="margin-top: 10px; font-size: 12px;">Powered by PHP, MySQL, and Leaflet.js</p>
    </div>

    <script>
        let previewMap;
        
        // Initialize preview map
        function initPreviewMap() {
            previewMap = L.map('previewMap').setView([14.5995, 120.9842], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(previewMap);
            
            // Try to get user's location for preview
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(position => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    previewMap.setView([lat, lng], 14);
                    L.marker([lat, lng]).addTo(previewMap)
                        .bindPopup('Your location').openPopup();
                });
            }
        }
        
        window.onload = initPreviewMap;
    </script>
</body>
</html>
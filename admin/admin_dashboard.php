<?php
require_once '../include/config.php';
requireAdminLogin(); // Make sure admin is logged in

$page_title = "Admin GPS Dashboard";

// Check if there are any locations in database
global $conn;
$checkLocations = $conn->query("SELECT COUNT(*) as count FROM locations");
$locCount = $checkLocations->fetch()['count'];

// Get user count
$userCheck = $conn->query("SELECT COUNT(*) as total FROM users WHERE status = 'active'");
$userCount = $userCheck->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        
        /* Header Styles */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header h1 { font-size: 1.5em; }
        .header h1 i { margin-right: 10px; }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            transition: all 0.3s;
        }
        .logout-btn:hover { background: rgba(255,255,255,0.3); }
        
        /* Alert Banner */
        .alert {
            padding: 12px 20px;
            margin: 10px 20px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .alert-warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
        }
        .alert-info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .close-alert {
            cursor: pointer;
            font-size: 20px;
            font-weight: bold;
        }
        
        /* Container */
        .container { display: flex; height: calc(100vh - 70px); }
        
        /* Sidebar */
        .sidebar {
            width: 380px;
            background: white;
            border-right: 1px solid #e0e0e0;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }
        
        /* Stats Panel */
        .stats-panel {
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .stat-box {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 15px;
        }
        .stat-item {
            background: rgba(255,255,255,0.2);
            padding: 10px;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .stat-item:hover {
            background: rgba(255,255,255,0.3);
            transform: scale(1.05);
        }
        .stat-number {
            font-size: 24px;
            font-weight: bold;
        }
        .stat-label {
            font-size: 11px;
            margin-top: 5px;
            opacity: 0.9;
        }
        
        /* Control Panel */
        .control-panel {
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        .control-panel h3 {
            margin-bottom: 15px;
            color: #333;
        }
        .btn {
            padding: 10px 15px;
            margin: 5px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #3498db;
            color: white;
        }
        .btn-primary:hover { background: #2980b9; transform: translateY(-2px); }
        .btn-success {
            background: #2ecc71;
            color: white;
        }
        .btn-success:hover { background: #27ae60; transform: translateY(-2px); }
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        .btn-danger:hover { background: #c0392b; transform: translateY(-2px); }
        .btn-warning {
            background: #f39c12;
            color: white;
        }
        .btn-warning:hover { background: #e67e22; transform: translateY(-2px); }
        
        /* User List */
        .user-list-panel {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
        }
        .user-list-panel h3 {
            margin-bottom: 15px;
            color: #333;
        }
        .search-box {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .user-item {
            background: #f8f9fa;
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            border-left: 3px solid #3498db;
        }
        .user-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        .user-item.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-left-color: white;
        }
        .user-name {
            font-weight: bold;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .user-location {
            font-size: 11px;
            margin-top: 5px;
            color: #666;
            font-family: monospace;
        }
        .user-time {
            font-size: 10px;
            margin-top: 3px;
            color: #999;
        }
        .user-item.active .user-location,
        .user-item.active .user-time {
            color: rgba(255,255,255,0.8);
        }
        .status-badge {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 8px;
        }
        .status-active { background: #2ecc71; box-shadow: 0 0 5px #2ecc71; }
        .status-inactive { background: #e74c3c; }
        .location-badge {
            font-size: 10px;
            background: #3498db;
            color: white;
            padding: 2px 6px;
            border-radius: 10px;
        }
        
        /* Map */
        .map-container { flex: 1; position: relative; }
        #map { height: 100%; width: 100%; }
        
        /* Status Bar */
        .status-bar {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(0,0,0,0.85);
            color: white;
            padding: 10px 18px;
            border-radius: 25px;
            font-size: 12px;
            z-index: 1000;
            font-family: monospace;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 0;
            width: 90%;
            max-width: 600px;
            border-radius: 12px;
            max-height: 80%;
            overflow: hidden;
            animation: slideDown 0.3s;
        }
        @keyframes slideDown {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .modal-header h3 { margin: 0; }
        .close {
            cursor: pointer;
            font-size: 28px;
            font-weight: bold;
            color: white;
            opacity: 0.8;
        }
        .close:hover { opacity: 1; }
        .modal-body {
            padding: 20px;
            max-height: 500px;
            overflow-y: auto;
        }
        .history-item {
            padding: 12px;
            border-bottom: 1px solid #eee;
            transition: background 0.2s;
        }
        .history-item:hover {
            background: #f8f9fa;
        }
        .history-time {
            font-weight: bold;
            color: #667eea;
            font-size: 13px;
        }
        .history-coords {
            font-family: monospace;
            font-size: 12px;
            margin-top: 5px;
            color: #666;
        }
        .history-details {
            font-size: 11px;
            color: #999;
            margin-top: 3px;
        }
        
        /* Loading Spinner */
        .loading {
            text-align: center;
            padding: 20px;
            color: #999;
        }
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar { width: 300px; }
            .stat-number { font-size: 18px; }
            .stat-label { font-size: 10px; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>
            <i>📍</i> GPS Tracking System - Admin Dashboard
        </h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <!-- Alert Banner for No Data -->
    <?php if ($locCount == 0): ?>
    <div class="alert alert-warning" id="warningAlert">
        <span>⚠️ <strong>No location data found!</strong> Please have users start tracking their location using the GPS tracker at <strong>http://localhost/gps/gps_tracker.php</strong></span>
        <span class="close-alert" onclick="document.getElementById('warningAlert').style.display='none';">&times;</span>
    </div>
    <?php elseif ($userCount > 0 && $locCount > 0): ?>
    <div class="alert alert-success" id="successAlert">
        <span>✅ <strong>System Active!</strong> Tracking <?php echo $userCount; ?> users with <?php echo $locCount; ?> location records.</span>
        <span class="close-alert" onclick="document.getElementById('successAlert').style.display='none';">&times;</span>
    </div>
    <?php endif; ?>
    
    <div class="container">
        <div class="sidebar">
            <div class="stats-panel">
                <h3>📊 Live Statistics</h3>
                <div class="stat-box">
                    <div class="stat-item" onclick="refreshData()">
                        <div class="stat-number" id="totalUsers">0</div>
                        <div class="stat-label">Total Users</div>
                    </div>
                    <div class="stat-item" onclick="filterActiveUsers()">
                        <div class="stat-number" id="activeUsers">0</div>
                        <div class="stat-label">Active Now</div>
                    </div>
                    <div class="stat-item" onclick="filterUsersWithLocation()">
                        <div class="stat-number" id="trackingUsers">0</div>
                        <div class="stat-label">With Location</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number" id="lastUpdate">-</div>
                        <div class="stat-label">Last Update</div>
                    </div>
                </div>
            </div>
            
            <div class="control-panel">
                <h3>🎮 Map Controls</h3>
                <button class="btn btn-primary" onclick="refreshData()">🔄 Refresh Data</button>
                <button class="btn btn-success" onclick="zoomToAllUsers()">🌍 Zoom to All</button>
                <button class="btn btn-warning" onclick="showAllUsers()">👥 Show All Users</button>
                <button class="btn btn-danger" onclick="clearMarkers()">🗑️ Clear Markers</button>
            </div>
            
            <div class="user-list-panel">
                <h3>👥 Users List 
                    <span style="font-size: 12px; color: #666;" id="filterStatus"></span>
                </h3>
                <input type="text" class="search-box" id="searchUser" placeholder="🔍 Search users by name or email..." onkeyup="filterUsers()">
                <div id="userList">
                    <div class="loading">
                        <div class="spinner"></div>
                        Loading users...
                    </div>
                </div>
            </div>
        </div>
        
        <div class="map-container">
            <div id="map"></div>
        </div>
    </div>
    
    <div id="statusBar" class="status-bar">✅ Ready - Admin Dashboard Active</div>
    
    <!-- History Modal -->
    <div id="historyModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📍 Location History</h3>
                <span class="close" onclick="closeHistory()">&times;</span>
            </div>
            <div class="modal-body" id="historyContent">
                <div class="loading">Loading history...</div>
            </div>
        </div>
    </div>

    <script>
    let map;
    let userMarkers = {};
    let usersData = [];
    let refreshInterval;
    let currentFilter = 'all';
    let selectedUserId = null;
    const apiUrl = '../api/api.php';  // ← FIXED: Go up one level to find api folder
    
    // Initialize map
    function initMap() {
        map = L.map('map').setView([14.5995, 120.9842], 12);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);
    }
    
    // Load all users with their locations using unified API
    function loadUsers() {
        updateStatus('🔄 Loading users data...');
        
        fetch(`${apiUrl}?action=get_all_users`, {
            credentials: 'same-origin',
            headers: { 
                'Cache-Control': 'no-cache',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                usersData = data.users;
                updateStats(usersData);
                displayUserList(usersData);
                updateUserMarkers(usersData);
                updateStatus(`✅ Loaded ${usersData.length} users at ${new Date().toLocaleTimeString()}`);
            } else {
                updateStatus('❌ Error: ' + (data.error || 'Unknown error'));
                document.getElementById('userList').innerHTML = '<p style="text-align: center; padding: 20px; color: red;">Error loading users: ' + (data.error || 'Unknown') + '</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            updateStatus('❌ Network error: ' + error.message);
            document.getElementById('userList').innerHTML = '<p style="text-align: center; padding: 20px; color: red;">Network error: ' + error.message + '</p>';
        });
    }
    
    // Update statistics
    function updateStats(users) {
        const total = users.length;
        const usersWithLocation = users.filter(u => u.has_location === true || (u.latitude && u.longitude)).length;
        const fiveMinutesAgo = new Date(Date.now() - 5 * 60000);
        const activeUsers = users.filter(u => {
            if (u.last_location_time) {
                const lastTime = new Date(u.last_location_time);
                return lastTime > fiveMinutesAgo;
            }
            return false;
        }).length;
        
        document.getElementById('totalUsers').innerText = total;
        document.getElementById('trackingUsers').innerText = usersWithLocation;
        document.getElementById('activeUsers').innerText = activeUsers;
        document.getElementById('lastUpdate').innerText = new Date().toLocaleTimeString();
    }
    
    // Display user list
    function displayUserList(users) {
        const userListDiv = document.getElementById('userList');
        const searchTerm = document.getElementById('searchUser')?.value.toLowerCase() || '';
        
        let filteredUsers = users;
        
        // Apply search filter
        if (searchTerm) {
            filteredUsers = users.filter(user => 
                user.username.toLowerCase().includes(searchTerm) || 
                (user.full_name && user.full_name.toLowerCase().includes(searchTerm)) ||
                (user.email && user.email.toLowerCase().includes(searchTerm))
            );
        }
        
        // Apply status filter
        if (currentFilter === 'active') {
            const fiveMinutesAgo = new Date(Date.now() - 5 * 60000);
            filteredUsers = filteredUsers.filter(u => {
                if (u.last_location_time) {
                    const lastTime = new Date(u.last_location_time);
                    return lastTime > fiveMinutesAgo;
                }
                return false;
            });
        } else if (currentFilter === 'withlocation') {
            filteredUsers = filteredUsers.filter(u => u.has_location === true || (u.latitude && u.longitude));
        }
        
        if (!filteredUsers || filteredUsers.length === 0) {
            userListDiv.innerHTML = '<p style="text-align: center; padding: 20px; color: #999;">No users found</p>';
            return;
        }
        
        let html = '';
        filteredUsers.forEach(user => {
            const hasLocation = user.has_location === true || (user.latitude && user.longitude);
            const lastLocation = hasLocation ? 
                `${parseFloat(user.latitude).toFixed(6)}, ${parseFloat(user.longitude).toFixed(6)}` : 'No location yet';
            const lastTime = user.last_location_time ? 
                new Date(user.last_location_time).toLocaleString() : 'Never';
            const isActive = user.last_location_time && (new Date() - new Date(user.last_location_time)) < 300000;
            const isSelected = selectedUserId === user.id;
            
            html += `
                <div class="user-item ${isSelected ? 'active' : ''}" onclick="focusOnUser(${user.id}, ${user.latitude || 0}, ${user.longitude || 0})">
                    <div class="user-name">
                        <span>
                            <span class="status-badge ${isActive ? 'status-active' : 'status-inactive'}"></span>
                            ${escapeHtml(user.username)}
                        </span>
                        ${hasLocation ? '<span class="location-badge">📍 Live</span>' : ''}
                    </div>
                    <div class="user-location">📍 ${lastLocation}</div>
                    <div class="user-time">🕐 ${lastTime}</div>
                </div>
            `;
        });
        
        userListDiv.innerHTML = html;
    }
    
    // Update markers on map
    function updateUserMarkers(users) {
        // Clear existing markers
        Object.values(userMarkers).forEach(marker => {
            map.removeLayer(marker);
        });
        userMarkers = {};
        
        let markerCount = 0;
        
        users.forEach(user => {
            if (user.latitude && user.longitude) {
                const isActive = user.last_location_time && (new Date() - new Date(user.last_location_time)) < 300000;
                const markerColor = isActive ? '#2ecc71' : '#e74c3c';
                const markerSize = isActive ? 14 : 10;
                
                // Create custom icon
                const customIcon = L.divIcon({
                    html: `<div style="
                        background-color: ${markerColor}; 
                        width: ${markerSize}px; 
                        height: ${markerSize}px; 
                        border-radius: 50%; 
                        border: 2px solid white; 
                        box-shadow: 0 0 5px rgba(0,0,0,0.5);
                        cursor: pointer;
                    "></div>`,
                    iconSize: [16, 16],
                    className: 'custom-marker'
                });
                
                const marker = L.marker([parseFloat(user.latitude), parseFloat(user.longitude)], {
                    icon: customIcon
                }).addTo(map)
                .bindPopup(`
                    <div style="min-width: 200px;">
                        <strong style="font-size: 14px;">👤 ${escapeHtml(user.username)}</strong><br>
                        <hr style="margin: 5px 0;">
                        📍 ${parseFloat(user.latitude).toFixed(6)}, ${parseFloat(user.longitude).toFixed(6)}<br>
                        🕐 ${user.last_location_time ? new Date(user.last_location_time).toLocaleString() : 'Never'}<br>
                        ${user.accuracy ? `🎯 Accuracy: ${Math.round(user.accuracy)}m<br>` : ''}
                        ${user.speed ? `⚡ Speed: ${(user.speed * 3.6).toFixed(1)} km/h<br>` : ''}
                        <hr style="margin: 5px 0;">
                        <button onclick="viewHistory(${user.id})" style="
                            width: 100%; 
                            padding: 5px; 
                            background: #667eea; 
                            color: white; 
                            border: none; 
                            border-radius: 3px; 
                            cursor: pointer;
                            margin-top: 5px;
                        ">
                            📜 View Full History
                        </button>
                    </div>
                `);
                
                marker.on('click', () => {
                    selectedUserId = user.id;
                    displayUserList(usersData);
                });
                
                userMarkers[user.id] = marker;
                markerCount++;
            }
        });
        
        if (markerCount > 0) {
            updateStatus(`📍 Displaying ${markerCount} user locations on map`);
        } else {
            updateStatus(`⚠️ No user locations to display. Ask users to start tracking!`);
        }
    }
    
    // Focus on specific user
    function focusOnUser(userId, lat, lng) {
        selectedUserId = userId;
        
        if (lat && lng && lat !== 0 && lng !== 0) {
            map.setView([parseFloat(lat), parseFloat(lng)], 16);
            if (userMarkers[userId]) {
                userMarkers[userId].openPopup();
            }
            updateStatus(`🎯 Focusing on user ID: ${userId}`);
            displayUserList(usersData);
        } else {
            updateStatus('⚠️ This user has no location data yet');
            loadUserLastLocation(userId);
        }
    }
    
    // Load single user's last location
    function loadUserLastLocation(userId) {
        fetch(`${apiUrl}?action=get_user_location&user_id=${userId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.has_location && data.location) {
                    const lat = data.location.latitude;
                    const lng = data.location.longitude;
                    map.setView([lat, lng], 16);
                    
                    const tempMarker = L.marker([lat, lng]).addTo(map)
                        .bindPopup(`User location loaded`).openPopup();
                    
                    setTimeout(() => {
                        map.removeLayer(tempMarker);
                    }, 3000);
                    
                    updateStatus(`📍 Found location for user`);
                } else {
                    alert('This user has not shared their location yet. They need to use the GPS tracker first.');
                }
            })
            .catch(error => {
                console.error('Error loading user location:', error);
            });
    }
    
    // View location history
    function viewHistory(userId) {
        updateStatus(`📜 Loading history for user...`);
        
        const user = usersData.find(u => u.id == userId);
        const userName = user ? user.username : 'User';
        
        const modal = document.getElementById('historyModal');
        const content = document.getElementById('historyContent');
        content.innerHTML = '<div class="loading"><div class="spinner"></div>Loading history...</div>';
        modal.style.display = 'block';
        
        fetch(`${apiUrl}?action=get_location_history&user_id=${userId}&limit=50`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.locations && data.locations.length > 0) {
                    let html = `<h4 style="margin-bottom: 15px;">📍 Location History for <strong>${escapeHtml(userName)}</strong></h4>`;
                    html += `<p style="margin-bottom: 15px; color: #666;">Total records: ${data.total} | Showing last ${data.locations.length}</p>`;
                    
                    data.locations.forEach(loc => {
                        const date = new Date(loc.location_time);
                        html += `
                            <div class="history-item" onclick="jumpToLocation(${loc.latitude}, ${loc.longitude})" style="cursor: pointer;">
                                <div class="history-time">📅 ${date.toLocaleString()}</div>
                                <div class="history-coords">📍 ${parseFloat(loc.latitude).toFixed(6)}, ${parseFloat(loc.longitude).toFixed(6)}</div>
                                <div class="history-details">
                                    🎯 Accuracy: ${loc.accuracy ? Math.round(loc.accuracy) + 'm' : 'N/A'}
                                    ${loc.speed ? ` | ⚡ Speed: ${(loc.speed * 3.6).toFixed(1)} km/h` : ''}
                                </div>
                            </div>
                        `;
                    });
                    
                    content.innerHTML = html;
                    updateStatus(`✅ Loaded ${data.locations.length} location records`);
                } else {
                    content.innerHTML = `
                        <div style="text-align: center; padding: 40px;">
                            <div style="font-size: 48px; margin-bottom: 10px;">📍</div>
                            <h3>No Location History</h3>
                            <p style="color: #666; margin-top: 10px;">This user hasn't shared any location yet.</p>
                            <p style="color: #999; font-size: 12px; margin-top: 10px;">Ask them to use the GPS tracker and click "Start Tracking"</p>
                        </div>
                    `;
                    updateStatus('⚠️ No location history found for this user');
                }
            })
            .catch(error => {
                content.innerHTML = `<div style="text-align: center; padding: 40px; color: red;">Error loading history: ${error.message}</div>`;
                updateStatus('❌ Error loading history');
            });
    }
    
    // Jump to location from history
    function jumpToLocation(lat, lng) {
        map.setView([parseFloat(lat), parseFloat(lng)], 16);
        closeHistory();
        updateStatus(`🎯 Jumped to location: ${lat}, ${lng}`);
    }
    
    // Filter functions
    function filterActiveUsers() {
        currentFilter = currentFilter === 'active' ? 'all' : 'active';
        displayUserList(usersData);
        updateStatus(currentFilter === 'active' ? '📊 Showing active users only' : '📊 Showing all users');
    }
    
    function filterUsersWithLocation() {
        currentFilter = currentFilter === 'withlocation' ? 'all' : 'withlocation';
        displayUserList(usersData);
        updateStatus(currentFilter === 'withlocation' ? '📍 Showing users with location only' : '📍 Showing all users');
    }
    
    function showAllUsers() {
        currentFilter = 'all';
        displayUserList(usersData);
        updateStatus('👥 Showing all users');
    }
    
    function filterUsers() {
        displayUserList(usersData);
    }
    
    function zoomToAllUsers() {
        const usersWithLocation = usersData.filter(u => u.latitude && u.longitude);
        if (usersWithLocation.length === 0) {
            updateStatus('⚠️ No users with location data to zoom to');
            alert('No users have shared their location yet. Ask users to start tracking!');
            return;
        }
        
        const bounds = [];
        usersWithLocation.forEach(user => {
            bounds.push([parseFloat(user.latitude), parseFloat(user.longitude)]);
        });
        
        if (bounds.length > 0) {
            map.fitBounds(bounds);
            updateStatus(`🌍 Zoomed to show ${bounds.length} users on map`);
        }
    }
    
    function clearMarkers() {
        Object.values(userMarkers).forEach(marker => {
            map.removeLayer(marker);
        });
        userMarkers = {};
        updateStatus('🗑️ Markers cleared from map');
        
        setTimeout(() => {
            updateUserMarkers(usersData);
            updateStatus('🔄 Markers reloaded');
        }, 1000);
    }
    
    function refreshData() {
        loadUsers();
    }
    
    function closeHistory() {
        document.getElementById('historyModal').style.display = 'none';
    }
    
    function updateStatus(message) {
        const statusDiv = document.getElementById('statusBar');
        statusDiv.innerHTML = message;
        setTimeout(() => {
            if (statusDiv.innerHTML === message) {
                statusDiv.innerHTML = '✅ Ready - Admin Dashboard Active';
            }
        }, 4000);
    }
    
    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }
    
    // Initialize
    window.onload = () => {
        initMap();
        loadUsers();
        refreshInterval = setInterval(() => loadUsers(), 15000);
    };
    
    window.onbeforeunload = () => {
        if (refreshInterval) clearInterval(refreshInterval);
    };
    
    window.onclick = function(event) {
        const modal = document.getElementById('historyModal');
        if (event.target == modal) modal.style.display = 'none';
    }
</script>
</body>
</html>
<?php
require_once 'include/config.php';

// Check if user is logged in
if (!isUserLoggedIn() && !isAdminLoggedIn()) {
    header("Location: auth/user_login.php");
    exit();
}

$current_user_id = isUserLoggedIn() ? $_SESSION['user_id'] : $_SESSION['admin_id'];
$user_type = getCurrentUserType();
$username = isUserLoggedIn() ? $_SESSION['user_username'] : $_SESSION['admin_username'];
$fullname = isUserLoggedIn() ? ($_SESSION['user_fullname'] ?? $username) : $username;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>GPS Tracker - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>
    :root {
        --forest-deep: #1b4332;
        --forest-mid: #2d6a4f;
        --forest-light: #52b788;
        --forest-soft: #d8f3dc;
        --accent-wood: #7a5c43;
        --glass-bg: rgba(255, 255, 255, 0.9);
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }
    
    body { 
        font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; 
        background-color: var(--forest-soft); 
        overflow: hidden; 
    }

    /* Forest Gradient Header */
    .header {
        background: linear-gradient(135deg, var(--forest-deep) 0%, var(--forest-mid) 100%);
        color: #f1f8f1;
        padding: 12px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        position: relative;
        z-index: 100;
    }

    .header h2 { font-size: 1.2em; font-weight: 600; letter-spacing: 0.5px; }
    .header h2 i { margin-right: 8px; color: var(--forest-light); }

    .user-info { display: flex; align-items: center; gap: 15px; }
    
    .badge {
        background: var(--forest-light);
        color: var(--forest-deep);
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: bold;
        text-transform: uppercase;
    }

    .logout-btn {
        background: rgba(255,255,255,0.15);
        color: white;
        padding: 6px 14px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 12px;
        transition: all 0.3s;
        border: 1px solid rgba(255,255,255,0.2);
    }
    .logout-btn:hover { background: #e74c3c; border-color: #e74c3c; }

    /* Main Layout */
    .main-container {
        display: flex;
        height: calc(100vh - 52px);
    }

    /* Control Panel */
    .control-panel {
        width: 330px;
        background: #f0f7f4;
        border-right: 1px solid #cde0d5;
        display: flex;
        flex-direction: column;
        overflow-y: auto;
        padding-top: 10px;
    }

    /* Forest Themed Cards */
    .status-card, .info-card, .history-list {
        background: white;
        margin: 10px 15px;
        padding: 18px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(27, 67, 50, 0.08);
        border: 1px solid #e2ece6;
    }

    .status-card h3, .info-card h3 {
        font-size: 13px;
        color: var(--forest-mid);
        margin-bottom: 12px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    /* Buttons: Forest Palette */
    .button-group {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin: 15px;
    }

    .btn {
        padding: 10px;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .btn-primary { background: var(--forest-mid); color: white; } /* Locate */
    .btn-success { background: var(--forest-light); color: var(--forest-deep); } /* Start */
    .btn-danger { background: #b0413e; color: white; } /* Stop */
    .btn-warning { background: var(--accent-wood); color: white; } /* Center */

    .btn:hover { transform: translateY(-2px); filter: brightness(1.1); box-shadow: 0 4px 8px rgba(0,0,0,0.1); }

    /* Indicators & History */
    .status-dot.active { background: var(--forest-light); box-shadow: 0 0 8px var(--forest-light); }
    
    .history-header {
        background: var(--forest-mid);
        color: white;
        padding: 10px 15px;
        font-weight: 600;
        border-radius: 12px 12px 0 0;
    }

    .history-item:hover { background: var(--forest-soft); }
    .history-time { color: var(--forest-mid); }

    /* Map Area */
    .map-container { flex: 1; border-left: 2px solid #fff; }
    #map { height: 100%; width: 100%; }

    /* System Status Bar */
    .status-bar {
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: var(--forest-deep);
        color: white;
        padding: 8px 18px;
        border-radius: 30px;
        font-size: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }

    @media (max-width: 768px) {
        .control-panel { width: 260px; }
    }
</style>
</head>
<body>
    <div class="header">
        <h2>
            <i>📍</i> GPS Live Tracker
        </h2>
        <div class="user-info">
            <span class="badge"><?php echo ucfirst($user_type); ?></span>
            <span><?php echo htmlspecialchars($username); ?></span>
            <a href="../auth/user_logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="main-container">
        <div class="control-panel">
            <!-- Status Card -->
            <div class="status-card">
                <h3>📡 Tracking Status</h3>
                <div class="status-indicator">
                    <div class="status-dot" id="statusDot"></div>
                    <span class="status-text" id="statusText">Stopped</span>
                </div>
                <div class="location-info" id="locationInfo">
                    <div>📍 No location yet</div>
                </div>
            </div>
            
            <!-- Button Group -->
            <div class="button-group">
                <button class="btn btn-primary" onclick="getMyLocation()">📍 Get Location</button>
                <button class="btn btn-success" onclick="startTracking()">▶ Start</button>
                <button class="btn btn-danger" onclick="stopTracking()">⏸ Stop</button>
                <button class="btn btn-warning" onclick="centerOnMe()">🎯 Center</button>
            </div>
            
            <!-- Stats Card -->
            <div class="info-card">
                <h3>📊 Session Stats</h3>
                <div class="info-row">
                    <span class="info-label">Locations Saved:</span>
                    <span class="info-value" id="locationCount">0</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tracking Time:</span>
                    <span class="info-value" id="trackingTime">00:00:00</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Accuracy:</span>
                    <span class="info-value" id="accuracyValue">-</span>
                </div>
            </div>
            
            <!-- History List -->
            <div class="history-list">
                <div class="history-header">📜 Recent Locations</div>
                <div class="history-items" id="historyList">
                    <div style="padding: 15px; text-align: center; color: #999;">No history yet</div>
                </div>
            </div>
        </div>
        
        <div class="map-container">
            <div id="map"></div>
        </div>
    </div>
    
    <div id="statusBar" class="status-bar">Ready</div>

    <script>
        let map;
        let currentMarker = null;
        let trackingInterval = null;
        let isTracking = false;
        let locationHistory = [];
        let locationCount = 0;
        let trackingStartTime = null;
        let trackingTimerInterval = null;
        
        const currentUserId = <?php echo $current_user_id; ?>;
        const userType = '<?php echo $user_type; ?>';
        const apiUrl = 'api/api.php';
        
        // Initialize map
        function initMap() {
            map = L.map('map').setView([14.5995, 120.9842], 13);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(map);
        }
        
        // Get current location
        function getMyLocation() {
            if (!navigator.geolocation) {
                updateStatus('Geolocation not supported');
                return;
            }
            
            updateStatus('Getting your location...');
            
            navigator.geolocation.getCurrentPosition(
                position => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    const accuracy = position.coords.accuracy;
                    
                    updateMapPosition(lat, lng);
                    updateLocationDisplay(lat, lng, accuracy);
                    updateStatus(`Location: ${lat.toFixed(6)}, ${lng.toFixed(6)}`);
                    
                    if (isTracking) {
                        saveLocation(position);
                    }
                },
                error => {
                    let errorMsg = 'Error: ';
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMsg += 'Location permission denied. Please allow location access.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMsg += 'Location unavailable. Check your GPS.';
                            break;
                        case error.TIMEOUT:
                            errorMsg += 'Location request timeout. Try again.';
                            break;
                        default:
                            errorMsg += error.message;
                    }
                    updateStatus(errorMsg);
                    console.error('Geolocation error:', error);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        }
        
        // Update map position
        function updateMapPosition(lat, lng) {
            map.setView([lat, lng], 16);
            
            if (currentMarker) {
                currentMarker.setLatLng([lat, lng]);
            } else {
                currentMarker = L.marker([lat, lng]).addTo(map)
                    .bindPopup('<b>You are here</b>').openPopup();
            }
        }
        
        // Update location display
        function updateLocationDisplay(lat, lng, accuracy) {
            const locationInfo = document.getElementById('locationInfo');
            locationInfo.innerHTML = `
                <div>📍 Current Location</div>
                <div class="coord">Lat: ${lat.toFixed(6)}<br>Lng: ${lng.toFixed(6)}</div>
                <div style="margin-top: 5px;">🎯 Accuracy: ${Math.round(accuracy)}m</div>
            `;
            document.getElementById('accuracyValue').innerHTML = `${Math.round(accuracy)}m`;
        }
        
        // Save location to server using unified API
        function saveLocation(position) {
            const data = {
                latitude: position.coords.latitude,
                longitude: position.coords.longitude,
                accuracy: position.coords.accuracy,
                speed: position.coords.speed,
                heading: position.coords.heading
            };
            
            console.log('Saving location:', data);
            
            fetch(`${apiUrl}?action=save_location`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify(data)
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                return response.json();
            })
            .then(result => {
                console.log('Save response:', result);
                if (result.success) {
                    locationCount++;
                    document.getElementById('locationCount').innerHTML = locationCount;
                    addToHistory(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
                    updateStatus(`✅ Location saved at ${new Date().toLocaleTimeString()}`);
                } else {
                    console.error('Save error:', result);
                    updateStatus('❌ Error saving location: ' + (result.error || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Network error:', error);
                updateStatus('❌ Network error: ' + error.message);
            });
        }
        
        // Add to history display
        function addToHistory(lat, lng, accuracy) {
            const time = new Date().toLocaleTimeString();
            locationHistory.unshift({ time, lat, lng, accuracy });
            
            // Keep only last 10
            if (locationHistory.length > 10) locationHistory.pop();
            
            const historyDiv = document.getElementById('historyList');
            if (locationHistory.length === 0) {
                historyDiv.innerHTML = '<div style="padding: 15px; text-align: center; color: #999;">No history yet</div>';
                return;
            }
            
            let html = '';
            locationHistory.forEach(item => {
                html += `
                    <div class="history-item" onclick="jumpToLocation(${item.lat}, ${item.lng})">
                        <div class="history-time">🕐 ${item.time}</div>
                        <div class="history-coord">📍 ${item.lat.toFixed(6)}, ${item.lng.toFixed(6)}</div>
                        <div class="history-coord">🎯 ${Math.round(item.accuracy)}m</div>
                    </div>
                `;
            });
            historyDiv.innerHTML = html;
        }
        
        // Jump to location from history
        function jumpToLocation(lat, lng) {
            map.setView([lat, lng], 16);
            if (currentMarker) {
                currentMarker.setLatLng([lat, lng]);
            }
            updateStatus(`Jumped to saved location`);
        }
        
        // Start continuous tracking
        function startTracking() {
            if (trackingInterval) {
                clearInterval(trackingInterval);
            }
            
            isTracking = true;
            trackingStartTime = Date.now();
            startTrackingTimer();
            
            document.getElementById('statusDot').className = 'status-dot active';
            document.getElementById('statusText').innerHTML = 'Tracking Active';
            updateStatus('Tracking started - saving every 5 seconds');
            
            // Get location immediately
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    position => {
                        saveLocation(position);
                        updateMapPosition(position.coords.latitude, position.coords.longitude);
                        updateLocationDisplay(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
                    },
                    error => {
                        updateStatus('Initial location error: ' + error.message);
                    }
                );
            }
            
            // Then every 5 seconds
            trackingInterval = setInterval(() => {
                if (navigator.geolocation && isTracking) {
                    navigator.geolocation.getCurrentPosition(
                        position => {
                            saveLocation(position);
                            updateMapPosition(position.coords.latitude, position.coords.longitude);
                            updateLocationDisplay(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
                        },
                        error => {
                            updateStatus('Location error: ' + error.message);
                        },
                        { enableHighAccuracy: true, timeout: 10000 }
                    );
                }
            }, 5000);
        }
        
        // Stop tracking
        function stopTracking() {
            if (trackingInterval) {
                clearInterval(trackingInterval);
                trackingInterval = null;
            }
            if (trackingTimerInterval) {
                clearInterval(trackingTimerInterval);
                trackingTimerInterval = null;
            }
            
            isTracking = false;
            document.getElementById('statusDot').className = 'status-dot inactive';
            document.getElementById('statusText').innerHTML = 'Stopped';
            updateStatus('Tracking stopped');
        }
        
        // Start tracking timer
        function startTrackingTimer() {
            if (trackingTimerInterval) clearInterval(trackingTimerInterval);
            
            trackingTimerInterval = setInterval(() => {
                if (isTracking && trackingStartTime) {
                    const elapsed = Math.floor((Date.now() - trackingStartTime) / 1000);
                    const hours = Math.floor(elapsed / 3600);
                    const minutes = Math.floor((elapsed % 3600) / 60);
                    const seconds = elapsed % 60;
                    document.getElementById('trackingTime').innerHTML = 
                        `${hours.toString().padStart(2,'0')}:${minutes.toString().padStart(2,'0')}:${seconds.toString().padStart(2,'0')}`;
                }
            }, 1000);
        }
        
        // Center map on current location
        function centerOnMe() {
            if (currentMarker) {
                const pos = currentMarker.getLatLng();
                map.setView(pos, 16);
                updateStatus('Centered on your location');
            } else {
                getMyLocation();
            }
        }
        
        // Update status message
        function updateStatus(message) {
            const statusDiv = document.getElementById('statusBar');
            statusDiv.innerHTML = message;
            setTimeout(() => {
                if (statusDiv.innerHTML === message) {
                    statusDiv.innerHTML = 'Ready';
                }
            }, 3000);
        }
        
        // Load previous locations from database using unified API
        function loadPreviousLocations() {
            console.log('Loading history for user:', currentUserId);
            
            fetch(`${apiUrl}?action=get_location_history&user_id=${currentUserId}&limit=10`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('History data:', data);
                    if (data.success && data.locations && data.locations.length > 0) {
                        // Clear existing history
                        locationHistory = [];
                        
                        // Add locations in reverse order to show oldest first
                        data.locations.slice().reverse().forEach(loc => {
                            addToHistory(loc.latitude, loc.longitude, loc.accuracy);
                        });
                        
                        locationCount = data.total;
                        document.getElementById('locationCount').innerHTML = locationCount;
                        
                        // Center on last location (most recent)
                        const lastLoc = data.locations[0];
                        if (lastLoc) {
                            updateMapPosition(lastLoc.latitude, lastLoc.longitude);
                            updateStatus(`Loaded ${data.locations.length} previous locations`);
                        }
                    } else {
                        console.log('No previous locations found');
                        updateStatus('No previous locations found. Start tracking to save locations.');
                    }
                })
                .catch(error => {
                    console.error('Error loading history:', error);
                    updateStatus('Could not load previous locations');
                });
        }
        
        // Initialize on page load
        window.onload = () => {
            initMap();
            getMyLocation();
            loadPreviousLocations();
        };
        
        // Cleanup on page unload
        window.onbeforeunload = () => {
            if (trackingInterval) {
                clearInterval(trackingInterval);
            }
            if (trackingTimerInterval) {
                clearInterval(trackingTimerInterval);
            }
        };
    </script>
</body>
</html>
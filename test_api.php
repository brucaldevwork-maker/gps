test.php<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

require_once '../../include/config.php';

// Test if config loaded
if (!isset($conn)) {
    echo json_encode(['error' => 'Config not loaded properly']);
    exit;
}

// Test database connection
try {
    $stmt = $conn->query("SELECT 1 as test");
    $result = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'message' => 'API is working',
        'database' => 'Connected',
        'session' => $_SESSION ?? ['No session'],
        'is_admin' => isAdminLoggedIn()
    ]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
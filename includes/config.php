<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'grade_management_db');

function getDBConnection() {
    static $conn;
    if (!$conn) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('Database connection failed: ' . $conn->connect_error);
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isApiRequest() {
    return strpos($_SERVER['PHP_SELF'], '/api/') !== false;
}

function requireLogin() {
    if (!isLoggedIn()) {
        if (isApiRequest()) {
            sendJSON(['success' => false, 'message' => 'Unauthorized. Please log in.'], 401);
        } else {
            header('Location: login.php');
            exit();
        }
    }
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        if (isApiRequest()) {
            sendJSON(['success' => false, 'message' => 'Access denied. Admin only.'], 403);
        } else {
            header('Location: dashboard.php');
            exit();
        }
    }
}

function sanitize($input) {
    if (is_array($input)) return array_map('sanitize', $input);
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function sendJSON($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

function logActivity($userId, $action, $description = '') {
    $conn = getDBConnection();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $stmt = $conn->prepare(
        "INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)"
    );
    if ($stmt) {
        $stmt->bind_param("isss", $userId, $action, $description, $ip);
        $stmt->execute();
    }
}

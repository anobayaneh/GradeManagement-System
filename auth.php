<?php
require_once 'includes/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'login') {
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            sendJSON(['success' => false, 'message' => 'Username and password are required.']);
        }

        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id, username, password, full_name, email, role, is_active FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user || !password_verify($password, $user['password'])) {
            sendJSON(['success' => false, 'message' => 'Invalid username or password.']);
        }

        if (!$user['is_active']) {
            sendJSON(['success' => false, 'message' => 'Your account has been deactivated. Contact the administrator.']);
        }

        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['email']     = $user['email'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['login_time']= time();

        logActivity($user['id'], 'LOGIN', "Logged in as {$user['full_name']} ({$user['role']})");

        sendJSON([
            'success'  => true,
            'message'  => 'Login successful!',
            'role'     => $user['role'],
            'redirect' => 'dashboard.php'
        ]);
    }

    if ($action === 'logout') {
        if (isLoggedIn()) {
            logActivity($_SESSION['user_id'], 'LOGOUT', "Logged out: {$_SESSION['full_name']}");
        }
        session_destroy();
        sendJSON(['success' => true, 'redirect' => 'index.php']);
    }

    if ($action === 'change_password') {
        requireLogin();
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (empty($current) || empty($new) || empty($confirm)) {
            sendJSON(['success' => false, 'message' => 'All fields are required.']);
        }
        if ($new !== $confirm) {
            sendJSON(['success' => false, 'message' => 'New passwords do not match.']);
        }
        if (strlen($new) < 6) {
            sendJSON(['success' => false, 'message' => 'Password must be at least 6 characters.']);
        }

        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!password_verify($current, $user['password'])) {
            sendJSON(['success' => false, 'message' => 'Current password is incorrect.']);
        }

        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed, $_SESSION['user_id']);
        $stmt->execute();

        logActivity($_SESSION['user_id'], 'CHANGE_PASSWORD', 'Password changed successfully');
        sendJSON(['success' => true, 'message' => 'Password changed successfully!']);
    }
}

// Default — redirect to login
header('Location: index.php');
exit();

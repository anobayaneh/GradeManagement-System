<?php
require_once '../includes/config.php';
requireLogin();

$conn   = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($method === 'GET') {
    if ($action === 'list') {
        requireAdmin();
        $result = $conn->query("SELECT id, username, full_name, email, role, is_active, created_at FROM users ORDER BY role ASC, full_name ASC");
        sendJSON(['success' => true, 'data' => $result->fetch_all(MYSQLI_ASSOC)]);
    }
    if ($action === 'teachers') {
        $result = $conn->query("SELECT id, full_name, email FROM users WHERE role = 'teacher' AND is_active = 1 ORDER BY full_name ASC");
        sendJSON(['success' => true, 'data' => $result->fetch_all(MYSQLI_ASSOC)]);
    }
    if ($action === 'school_years') {
        $result = $conn->query("SELECT * FROM school_years ORDER BY year_label DESC, FIELD(semester,'1st Semester','2nd Semester','Summer')");
        sendJSON(['success' => true, 'data' => $result->fetch_all(MYSQLI_ASSOC)]);
    }
    if ($action === 'profile') {
        $stmt = $conn->prepare("SELECT id, username, full_name, email, role, profile_image, created_at FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        sendJSON(['success' => true, 'data' => $row]);
    }
    if ($action === 'activity_logs') {
        if (isAdmin()) {
            $sql    = "SELECT al.*, u.full_name, u.username FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT 100";
            $result = $conn->query($sql);
        } else {
            $stmt = $conn->prepare("SELECT al.*, u.full_name, u.username FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id WHERE al.user_id = ? ORDER BY al.created_at DESC LIMIT 50");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
        }
        sendJSON(['success' => true, 'data' => $result->fetch_all(MYSQLI_ASSOC)]);
    }
    if ($action === 'get_settings') {
        // Ensure system_settings table exists and has a row
        $conn->query("CREATE TABLE IF NOT EXISTS system_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            passing_grade DECIMAL(5,2) NOT NULL DEFAULT 75.00,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        $r = $conn->query("SELECT * FROM system_settings LIMIT 1");
        if ($r->num_rows === 0) {
            $conn->query("INSERT INTO system_settings (passing_grade) VALUES (75.00)");
            $r = $conn->query("SELECT * FROM system_settings LIMIT 1");
        }
        sendJSON(['success' => true, 'data' => $r->fetch_assoc()]);
    }
}

if ($method === 'POST') {
    if ($action === 'create') {
        requireAdmin();
        $username  = sanitize($_POST['username'] ?? '');
        $password  = $_POST['password'] ?? '';
        $full_name = sanitize($_POST['full_name'] ?? '');
        $email     = sanitize($_POST['email'] ?? '');
        $role      = sanitize($_POST['role'] ?? 'teacher');

        if (empty($username) || empty($password) || empty($full_name) || empty($email))
            sendJSON(['success' => false, 'message' => 'All fields are required.']);

        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0)
            sendJSON(['success' => false, 'message' => 'Username or email already exists.']);

        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt   = $conn->prepare("INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $username, $hashed, $full_name, $email, $role);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'ADD_USER', "Added user: $full_name ($role)");
            sendJSON(['success' => true, 'message' => 'User created successfully!', 'id' => $conn->insert_id]);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to create user: ' . $conn->error]);
        }
    }

    if ($action === 'update') {
        requireAdmin();
        $id        = intval($_POST['id'] ?? 0);
        $full_name = sanitize($_POST['full_name'] ?? '');
        $email     = sanitize($_POST['email'] ?? '');
        $role      = sanitize($_POST['role'] ?? 'teacher');
        $is_active = intval($_POST['is_active'] ?? 1);

        if (empty($full_name) || empty($email))
            sendJSON(['success' => false, 'message' => 'Full name and email are required.']);

        // Check email uniqueness (exclude self)
        $chk = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $chk->bind_param("si", $email, $id);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0)
            sendJSON(['success' => false, 'message' => 'Email already used by another user.']);

        $stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, role=?, is_active=? WHERE id=?");
        $stmt->bind_param("sssii", $full_name, $email, $role, $is_active, $id);
        $ok = $stmt->execute();

        $newpw = $_POST['new_password'] ?? '';
        if (!empty($newpw) && strlen($newpw) >= 6) {
            $hashed = password_hash($newpw, PASSWORD_DEFAULT);
            $stmt2  = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $stmt2->bind_param("si", $hashed, $id);
            $stmt2->execute();
        }

        if ($ok) {
            logActivity($_SESSION['user_id'], 'UPDATE_USER', "Updated user: $full_name ($role)");
            sendJSON(['success' => true, 'message' => 'User updated successfully!']);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to update user: ' . $conn->error]);
        }
    }

    if ($action === 'delete') {
        requireAdmin();
        $id = intval($_POST['id'] ?? 0);
        if ($id === $_SESSION['user_id'])
            sendJSON(['success' => false, 'message' => 'You cannot deactivate your own account.']);
        $nr = $conn->query("SELECT full_name, role FROM users WHERE id=$id");
        $nrow = $nr ? $nr->fetch_assoc() : null;
        $delLabel = $nrow ? "{$nrow['full_name']} ({$nrow['role']})" : "ID: $id";
        $stmt = $conn->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'DELETE_USER', "Deactivated user: $delLabel");
            sendJSON(['success' => true, 'message' => 'User deactivated successfully!']);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to deactivate user.']);
        }
    }

    if ($action === 'remove_profile_photo') {
        // Delete the file from disk if exists
        $r = $conn->prepare("SELECT profile_image FROM users WHERE id=?");
        $r->bind_param("i", $_SESSION['user_id']);
        $r->execute();
        $row = $r->get_result()->fetch_assoc();
        if ($row && $row['profile_image']) {
            $filePath = '../' . $row['profile_image'];
            if (file_exists($filePath)) unlink($filePath);
        }
        $stmt = $conn->prepare("UPDATE users SET profile_image=NULL WHERE id=?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $_SESSION['profile_image'] = null;
        sendJSON(['success' => true, 'message' => 'Profile photo removed.']);
    }

    if ($action === 'upload_profile_photo') {
        if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            sendJSON(['success' => false, 'message' => 'No file uploaded or upload error.']);
        }
        $file = $_FILES['photo'];
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($file['type'], $allowed)) {
            sendJSON(['success' => false, 'message' => 'Only JPG, PNG, GIF, WEBP images are allowed.']);
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            sendJSON(['success' => false, 'message' => 'Image must be under 2MB.']);
        }
        $uploadDir = '../uploads/profiles/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'user_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
        $dest = $uploadDir . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            sendJSON(['success' => false, 'message' => 'Failed to save image.']);
        }
        $photoUrl = 'uploads/profiles/' . $filename;
        $stmt = $conn->prepare("UPDATE users SET profile_image=? WHERE id=?");
        $stmt->bind_param("si", $photoUrl, $_SESSION['user_id']);
        $stmt->execute();
        $_SESSION['profile_image'] = $photoUrl;
        sendJSON(['success' => true, 'photo_url' => $photoUrl, 'message' => 'Profile photo updated!']);
    }

    if ($action === 'update_profile') {
        $full_name = sanitize($_POST['full_name'] ?? '');
        $email     = sanitize($_POST['email'] ?? '');
        $stmt = $conn->prepare("UPDATE users SET full_name=?, email=? WHERE id=?");
        $stmt->bind_param("ssi", $full_name, $email, $_SESSION['user_id']);
        if ($stmt->execute()) {
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email']     = $email;
            sendJSON(['success' => true, 'message' => 'Profile updated successfully!']);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to update profile.']);
        }
    }

    if ($action === 'create_school_year') {
        requireAdmin();
        $year_label = sanitize($_POST['year_label'] ?? '');
        $semester   = sanitize($_POST['semester'] ?? '');
        $is_active  = intval($_POST['is_active'] ?? 0);
        if (empty($year_label) || empty($semester))
            sendJSON(['success' => false, 'message' => 'Year label and semester are required.']);
        // Check duplicate
        $chk = $conn->prepare("SELECT id FROM school_years WHERE year_label = ? AND semester = ?");
        $chk->bind_param("ss", $year_label, $semester);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0)
            sendJSON(['success' => false, 'message' => 'This school year/semester already exists.']);
        if ($is_active) {
            $conn->query("UPDATE school_years SET is_active = 0");
        }
        $stmt = $conn->prepare("INSERT INTO school_years (year_label, semester, is_active) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $year_label, $semester, $is_active);
        if ($stmt->execute()) sendJSON(['success' => true, 'message' => 'School year added!', 'id' => $conn->insert_id]);
        else sendJSON(['success' => false, 'message' => 'Failed to add school year: ' . $conn->error]);
    }

    if ($action === 'set_active_sy') {
        requireAdmin();
        $id = intval($_POST['id'] ?? 0);
        $conn->query("UPDATE school_years SET is_active = 0");
        $stmt = $conn->prepare("UPDATE school_years SET is_active = 1 WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $r = $conn->prepare("SELECT year_label, semester FROM school_years WHERE id = ?");
            $r->bind_param("i", $id);
            $r->execute();
            $sy = $r->get_result()->fetch_assoc();
            $label = $sy ? $sy['year_label'] . ' ' . $sy['semester'] : '';
            logActivity($_SESSION['user_id'], 'SET_ACTIVE_SY', "Set active school year to: $label");
            sendJSON(['success' => true, 'message' => 'Active school year updated!', 'label' => $label]);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to update.']);
        }
    }

    if ($action === 'update_school_year') {
        requireAdmin();
        $id         = intval($_POST['id'] ?? 0);
        $year_label = sanitize($_POST['year_label'] ?? '');
        $semester   = sanitize($_POST['semester'] ?? '');
        $is_active  = intval($_POST['is_active'] ?? 0);
        if (!$id || empty($year_label) || empty($semester))
            sendJSON(['success' => false, 'message' => 'Invalid data.']);
        // If setting active, deactivate all others first
        if ($is_active) {
            $conn->query("UPDATE school_years SET is_active = 0");
        }
        $stmt = $conn->prepare("UPDATE school_years SET year_label = ?, semester = ?, is_active = ? WHERE id = ?");
        $stmt->bind_param("ssii", $year_label, $semester, $is_active, $id);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'UPDATE_SCHOOL_YEAR', "Updated school year ID: $id to $year_label $semester" . ($is_active ? ' (set active)' : ''));
            sendJSON(['success' => true, 'message' => 'School year updated!']);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to update: ' . $conn->error]);
        }
    }

    if ($action === 'deactivate_sy') {
        requireAdmin();
        $id = intval($_POST['id'] ?? 0);
        $stmt = $conn->prepare("UPDATE school_years SET is_active = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $r = $conn->prepare("SELECT year_label, semester FROM school_years WHERE id = ?");
            $r->bind_param("i", $id);
            $r->execute();
            $sy = $r->get_result()->fetch_assoc();
            $label = $sy ? $sy['year_label'] . ' ' . $sy['semester'] : '';
            logActivity($_SESSION['user_id'], 'DEACTIVATE_SY', "Deactivated school year ID: $id ($label)");
            sendJSON(['success' => true, 'message' => 'School year set to inactive.', 'label' => '']);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to update.']);
        }
    }

    if ($action === 'update_settings') {
        requireAdmin();
        $passing_grade = floatval($_POST['passing_grade'] ?? 75);
        if ($passing_grade < 50 || $passing_grade > 100)
            sendJSON(['success' => false, 'message' => 'Passing grade must be between 50 and 100.']);

        // Ensure table exists
        $conn->query("CREATE TABLE IF NOT EXISTS system_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            passing_grade DECIMAL(5,2) NOT NULL DEFAULT 75.00,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        $r = $conn->query("SELECT id FROM system_settings LIMIT 1");
        if ($r->num_rows === 0) {
            $conn->query("INSERT INTO system_settings (passing_grade) VALUES ($passing_grade)");
        } else {
            $conn->query("UPDATE system_settings SET passing_grade = $passing_grade");
        }

        // Recompute all grades with the new passing grade
        $allGrades = $conn->query("SELECT id, prelim, midterm, pre_final, final_grade FROM grades");
        $updated = 0;
        while ($g = $allGrades->fetch_assoc()) {
            $components = array_filter([$g['prelim'], $g['midterm'], $g['pre_final'], $g['final_grade']], fn($v) => $v !== null);
            if (count($components) > 0) {
                $computed = round(array_sum($components) / count($components), 2);
                $remarks  = $computed >= $passing_grade ? 'Passed' : 'Failed';
                $stmt = $conn->prepare("UPDATE grades SET computed_grade=?, remarks=? WHERE id=?");
                $stmt->bind_param("dsi", $computed, $remarks, $g['id']);
                $stmt->execute();
                $updated++;
            }
        }

        logActivity($_SESSION['user_id'], 'UPDATE_SETTINGS', "Updated passing grade to $passing_grade, recomputed $updated grade records");
        sendJSON(['success' => true, 'message' => "Settings saved! Recomputed $updated grade records."]);
    }
}
?>

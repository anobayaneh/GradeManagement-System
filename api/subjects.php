<?php
require_once '../includes/config.php';
requireLogin();

$conn = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($method === 'GET') {
    if ($action === 'list') {
        $search = sanitize($_GET['search'] ?? '');
        $school_year_id = intval($_GET['school_year_id'] ?? 0);

        $sql = "SELECT s.*, u.full_name as teacher_name, sy.year_label, sy.semester,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.subject_id = s.id AND e.school_year_id = s.school_year_id) as enrolled_count
                FROM subjects s
                LEFT JOIN users u ON s.teacher_id = u.id
                LEFT JOIN school_years sy ON s.school_year_id = sy.id
                WHERE 1=1";
        $params = [];
        $types = '';

        if (!isAdmin()) {
            // Teachers see ALL their subjects (all school years) so grade entry works
            $sql .= " AND s.teacher_id = ?";
            $params[] = $_SESSION['user_id'];
            $types .= 'i';
        }

        if (!empty($search)) {
            $sql .= " AND (s.subject_name LIKE ? OR s.subject_code LIKE ?)";
            $term = "%$search%";
            $params = array_merge($params, [$term, $term]);
            $types .= 'ss';
        }

        if ($school_year_id > 0) {
            // Filter by specific school year - show all subjects for that year
            $sql .= " AND s.school_year_id = ?";
            $params[] = $school_year_id;
            $types .= 'i';
        } else {
            // No school year filter on subjects.php listing: show active subjects only from active SY
            // But for grade entry (no explicit SY set), show from active SY
            $sql .= " AND s.is_active = 1";
        }

        $sql .= " ORDER BY s.is_active DESC, s.subject_name ASC";

        $stmt = $conn->prepare($sql);
        if (!empty($params)) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        sendJSON(['success' => true, 'data' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
    }

    if ($action === 'get') {
        $id = intval($_GET['id'] ?? 0);
        $stmt = $conn->prepare("SELECT s.*, u.full_name as teacher_name FROM subjects s LEFT JOIN users u ON s.teacher_id = u.id WHERE s.id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        sendJSON(['success' => true, 'data' => $stmt->get_result()->fetch_assoc()]);
    }
}

if ($method === 'POST') {
    if ($action === 'create') {
        requireAdmin();
        $data = [
            'subject_code' => sanitize($_POST['subject_code'] ?? ''),
            'subject_name' => sanitize($_POST['subject_name'] ?? ''),
            'units' => intval($_POST['units'] ?? 3),
            'description' => sanitize($_POST['description'] ?? ''),
            'teacher_id' => intval($_POST['teacher_id'] ?? 0) ?: null,
            'school_year_id' => intval($_POST['school_year_id'] ?? 0) ?: null,
        ];

        if (empty($data['subject_code']) || empty($data['subject_name'])) {
            sendJSON(['success' => false, 'message' => 'Subject Code and Name are required.']);
        }

        $check = $conn->prepare("SELECT id FROM subjects WHERE subject_code = ?");
        $check->bind_param("s", $data['subject_code']);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            sendJSON(['success' => false, 'message' => 'Subject code already exists.']);
        }

        $stmt = $conn->prepare("INSERT INTO subjects (subject_code, subject_name, units, description, teacher_id, school_year_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssissi", $data['subject_code'], $data['subject_name'], $data['units'], $data['description'], $data['teacher_id'], $data['school_year_id']);

        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'ADD_SUBJECT', "Added subject: {$data['subject_name']}");
            sendJSON(['success' => true, 'message' => 'Subject created successfully!', 'id' => $conn->insert_id]);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to create subject: ' . $conn->error]);
        }
    }

    if ($action === 'update') {
        requireAdmin();
        $id = intval($_POST['id'] ?? 0);
        $data = [
            'subject_name' => sanitize($_POST['subject_name'] ?? ''),
            'units' => intval($_POST['units'] ?? 3),
            'description' => sanitize($_POST['description'] ?? ''),
            'teacher_id' => intval($_POST['teacher_id'] ?? 0) ?: null,
            'school_year_id' => intval($_POST['school_year_id'] ?? 0) ?: null,
            'is_active' => intval($_POST['is_active'] ?? 1),
        ];

        $stmt = $conn->prepare("UPDATE subjects SET subject_name=?, units=?, description=?, teacher_id=?, school_year_id=?, is_active=? WHERE id=?");
        $stmt->bind_param("sissiii", $data['subject_name'], $data['units'], $data['description'], $data['teacher_id'], $data['school_year_id'], $data['is_active'], $id);

        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'UPDATE_SUBJECT', "Updated subject: {$data['subject_name']} (ID: $id)");
            sendJSON(['success' => true, 'message' => 'Subject updated successfully!']);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to update subject: ' . $conn->error]);
        }
    }

    if ($action === 'delete') {
        requireAdmin();
        $id = intval($_POST['id'] ?? 0);
        $nr = $conn->query("SELECT subject_code, subject_name FROM subjects WHERE id=$id");
        $nrow = $nr ? $nr->fetch_assoc() : null;
        $subLabel = $nrow ? "{$nrow['subject_code']} - {$nrow['subject_name']}" : "ID: $id";
        $stmt = $conn->prepare("UPDATE subjects SET is_active = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'DELETE_SUBJECT', "Deactivated subject: $subLabel");
            sendJSON(['success' => true, 'message' => 'Subject deactivated successfully!']);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to deactivate subject.']);
        }
    }

    if ($action === 'enroll') {
        requireAdmin();
        $student_id = intval($_POST['student_id'] ?? 0);
        $subject_id = intval($_POST['subject_id'] ?? 0);
        $school_year_id = intval($_POST['school_year_id'] ?? 0);

        $check = $conn->prepare("SELECT id FROM enrollments WHERE student_id = ? AND subject_id = ? AND school_year_id = ?");
        $check->bind_param("iii", $student_id, $subject_id, $school_year_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            sendJSON(['success' => false, 'message' => 'Student is already enrolled in this subject.']);
        }

        $stmt = $conn->prepare("INSERT INTO enrollments (student_id, subject_id, school_year_id) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $student_id, $subject_id, $school_year_id);
        if ($stmt->execute()) {
            // Get names for detailed log
            $sr = $conn->query("SELECT CONCAT(s.last_name,', ',s.first_name) as sname, sub.subject_code, sub.subject_name, sy.year_label, sy.semester FROM students s, subjects sub, school_years sy WHERE s.id=$student_id AND sub.id=$subject_id AND sy.id=$school_year_id");
            $srow = $sr ? $sr->fetch_assoc() : null;
            $sname = $srow['sname'] ?? "Student #$student_id";
            $scode = $srow ? "{$srow['subject_code']} - {$srow['subject_name']}" : "Subject #$subject_id";
            $syLabel = $srow ? " ({$srow['year_label']} {$srow['semester']})" : '';
            logActivity($_SESSION['user_id'], 'ENROLL_STUDENT', "Enrolled $sname in $scode$syLabel");
            sendJSON(['success' => true, 'message' => 'Student enrolled successfully!']);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to enroll student.']);
        }
    }

    if ($action === 'unenroll') {
        requireAdmin();
        $student_id = intval($_POST['student_id'] ?? 0);
        $subject_id = intval($_POST['subject_id'] ?? 0);
        $school_year_id = intval($_POST['school_year_id'] ?? 0);
        // Get names before deletion
        $sr = $conn->query("SELECT CONCAT(s.last_name,', ',s.first_name) as sname, sub.subject_code, sub.subject_name FROM students s, subjects sub WHERE s.id=$student_id AND sub.id=$subject_id");
        $srow = $sr ? $sr->fetch_assoc() : null;
        $sname = $srow['sname'] ?? "Student #$student_id";
        $scode = $srow ? "{$srow['subject_code']} - {$srow['subject_name']}" : "Subject #$subject_id";
        $stmt = $conn->prepare("DELETE FROM enrollments WHERE student_id = ? AND subject_id = ? AND school_year_id = ?");
        $stmt->bind_param("iii", $student_id, $subject_id, $school_year_id);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'UNENROLL_STUDENT', "Removed $sname from $scode");
            sendJSON(['success' => true, 'message' => 'Student removed from subject.']);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to remove student.']);
        }
    }
}

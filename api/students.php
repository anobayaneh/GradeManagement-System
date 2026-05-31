<?php
require_once '../includes/config.php';
requireLogin();

$conn = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// GET requests
if ($method === 'GET') {
    if ($action === 'list') {
        $search = sanitize($_GET['search'] ?? '');
        $year_level = sanitize($_GET['year_level'] ?? '');
        $section = sanitize($_GET['section'] ?? '');
        $school_year_id = intval($_GET['school_year_id'] ?? 0);
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = intval($_GET['limit'] ?? 20);
        $offset = ($page - 1) * $limit;

        $where = ["s.is_active = 1"];
        $params = [];
        $types = '';

        // Teacher: ALWAYS only see students enrolled in their subjects
        if (!isAdmin()) {
            $teacher_id = $_SESSION['user_id'];
            if ($school_year_id > 0) {
                $where[] = "s.id IN (SELECT DISTINCT e.student_id FROM enrollments e JOIN subjects sub ON e.subject_id = sub.id WHERE e.school_year_id = ? AND sub.teacher_id = ?)";
                $params[] = $school_year_id;
                $params[] = $teacher_id;
                $types .= 'ii';
            } else {
                $where[] = "s.id IN (SELECT DISTINCT e.student_id FROM enrollments e JOIN subjects sub ON e.subject_id = sub.id WHERE sub.teacher_id = ?)";
                $params[] = $teacher_id;
                $types .= 'i';
            }
        } elseif ($school_year_id > 0) {
            // Admin with SY filter: only enrolled students
            $where[] = "s.id IN (SELECT DISTINCT e.student_id FROM enrollments e WHERE e.school_year_id = ?)";
            $params[] = $school_year_id;
            $types .= 'i';
        }

        if (!empty($search)) {
            $where[] = "(s.first_name LIKE ? OR s.last_name LIKE ? OR s.student_id LIKE ? OR s.email LIKE ?)";
            $term = "%$search%";
            $params = array_merge($params, [$term, $term, $term, $term]);
            $types .= 'ssss';
        }
        if (!empty($year_level)) {
            $where[] = "s.year_level = ?";
            $params[] = $year_level;
            $types .= 's';
        }
        if (!empty($section)) {
            $where[] = "s.section LIKE ?";
            $params[] = "%$section%";
            $types .= 's';
        }

        $whereSQL = implode(' AND ', $where);

        // Count
        $countSQL = "SELECT COUNT(*) as total FROM students s WHERE $whereSQL";
        $countStmt = $conn->prepare($countSQL);
        if (!empty($params)) $countStmt->bind_param($types, ...$params);
        $countStmt->execute();
        $total = $countStmt->get_result()->fetch_assoc()['total'];

        // Fetch
        // enrolled_subjects: if filtering by SY, count only that SY's enrollments; otherwise count all
        $enr_subq = $school_year_id > 0
            ? "(SELECT COUNT(*) FROM enrollments e WHERE e.student_id = s.id AND e.school_year_id = {$school_year_id}) as enrolled_subjects"
            : "(SELECT COUNT(*) FROM enrollments e WHERE e.student_id = s.id) as enrolled_subjects";
        $sql = "SELECT s.*, 
                    {$enr_subq}
                FROM students s 
                WHERE $whereSQL 
                ORDER BY s.last_name ASC, s.first_name ASC
                LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        sendJSON([
            'success' => true,
            'data' => $students,
            'total' => $total,
            'pages' => ceil($total / $limit),
            'current_page' => $page
        ]);
    }

    if ($action === 'get') {
        $id = intval($_GET['id'] ?? 0);
        $stmt = $conn->prepare("SELECT * FROM students WHERE id = ? AND is_active = 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();
        if (!$student) sendJSON(['success' => false, 'message' => 'Student not found.'], 404);
        sendJSON(['success' => true, 'data' => $student]);
    }

    if ($action === 'grades') {
        $id = intval($_GET['id'] ?? 0);
        $school_year_id = intval($_GET['school_year_id'] ?? 0);

        $sql = "SELECT g.*, s.subject_code, s.subject_name, s.units,
                    sy.year_label, sy.semester,
                    u.full_name as encoded_by_name
                FROM grades g
                JOIN subjects s ON g.subject_id = s.id
                JOIN school_years sy ON g.school_year_id = sy.id
                LEFT JOIN users u ON g.encoded_by = u.id
                WHERE g.student_id = ?";
        $params = [$id];
        $types = 'i';

        if ($school_year_id > 0) {
            $sql .= " AND g.school_year_id = ?";
            $params[] = $school_year_id;
            $types .= 'i';
        }
        $sql .= " ORDER BY sy.year_label DESC, s.subject_name ASC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $grades = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        sendJSON(['success' => true, 'data' => $grades]);
    }
}

// POST requests
if ($method === 'POST') {
    if ($action === 'create') {
        $data = [
            'student_id' => sanitize($_POST['student_id'] ?? ''),
            'first_name' => sanitize($_POST['first_name'] ?? ''),
            'last_name' => sanitize($_POST['last_name'] ?? ''),
            'middle_name' => sanitize($_POST['middle_name'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'contact_number' => sanitize($_POST['contact_number'] ?? ''),
            'section' => sanitize($_POST['section'] ?? ''),
            'year_level' => sanitize($_POST['year_level'] ?? '1st Year'),
            'gender' => sanitize($_POST['gender'] ?? 'Male'),
            'address' => sanitize($_POST['address'] ?? ''),
            'date_of_birth' => sanitize($_POST['date_of_birth'] ?? ''),
        ];

        if (empty($data['student_id']) || empty($data['first_name']) || empty($data['last_name'])) {
            sendJSON(['success' => false, 'message' => 'Student ID, First Name, and Last Name are required.']);
        }

        // Check duplicate student ID
        $check = $conn->prepare("SELECT id FROM students WHERE student_id = ?");
        $check->bind_param("s", $data['student_id']);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            sendJSON(['success' => false, 'message' => 'Student ID already exists.']);
        }

        $dob = !empty($data['date_of_birth']) ? $data['date_of_birth'] : null;
        $stmt = $conn->prepare("INSERT INTO students (student_id, first_name, last_name, middle_name, email, contact_number, section, year_level, gender, address, date_of_birth) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssssss", $data['student_id'], $data['first_name'], $data['last_name'], $data['middle_name'], $data['email'], $data['contact_number'], $data['section'], $data['year_level'], $data['gender'], $data['address'], $dob);

        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'ADD_STUDENT', "Added student: {$data['first_name']} {$data['last_name']}");
            sendJSON(['success' => true, 'message' => 'Student added successfully!', 'id' => $conn->insert_id]);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to add student.']);
        }
    }

    if ($action === 'update') {
        $id = intval($_POST['id'] ?? 0);
        $data = [
            'first_name' => sanitize($_POST['first_name'] ?? ''),
            'last_name' => sanitize($_POST['last_name'] ?? ''),
            'middle_name' => sanitize($_POST['middle_name'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'contact_number' => sanitize($_POST['contact_number'] ?? ''),
            'section' => sanitize($_POST['section'] ?? ''),
            'year_level' => sanitize($_POST['year_level'] ?? '1st Year'),
            'gender' => sanitize($_POST['gender'] ?? 'Male'),
            'address' => sanitize($_POST['address'] ?? ''),
            'date_of_birth' => sanitize($_POST['date_of_birth'] ?? ''),
        ];

        $dob = !empty($data['date_of_birth']) ? $data['date_of_birth'] : null;
        $stmt = $conn->prepare("UPDATE students SET first_name=?, last_name=?, middle_name=?, email=?, contact_number=?, section=?, year_level=?, gender=?, address=?, date_of_birth=? WHERE id=?");
        $stmt->bind_param("ssssssssssi", $data['first_name'], $data['last_name'], $data['middle_name'], $data['email'], $data['contact_number'], $data['section'], $data['year_level'], $data['gender'], $data['address'], $dob, $id);

        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'UPDATE_STUDENT', "Updated student: {$data['last_name']}, {$data['first_name']} (ID: $id)");
            sendJSON(['success' => true, 'message' => 'Student updated successfully!']);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to update student.']);
        }
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        // Get student name before deleting
        $nr = $conn->prepare("SELECT last_name, first_name, student_id FROM students WHERE id=?");
        $nr->bind_param("i", $id);
        $nr->execute();
        $nrow = $nr->get_result()->fetch_assoc();
        $delName = $nrow ? "{$nrow['last_name']}, {$nrow['first_name']} ({$nrow['student_id']})" : "ID: $id";
        // Soft delete
        $stmt = $conn->prepare("UPDATE students SET is_active = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'DELETE_STUDENT', "Removed student: $delName");
            sendJSON(['success' => true, 'message' => 'Student deleted successfully!']);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to delete student.']);
        }
    }
}
?>
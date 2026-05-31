<?php
require_once '../includes/config.php';
requireLogin();

$conn = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($method === 'GET') {
    if ($action === 'list') {
        $subject_id = intval($_GET['subject_id'] ?? 0);
        $school_year_id = intval($_GET['school_year_id'] ?? 0);
        $search = sanitize($_GET['search'] ?? '');

        if (!$subject_id) {
            sendJSON(['success' => false, 'message' => 'Subject is required.']);
        }

        $sql = "SELECT g.*, 
                    s.id as student_id, s.first_name, s.last_name, s.student_id as stud_no, s.section, s.year_level,
                    sub.subject_name, sub.subject_code,
                    e.school_year_id as enrollment_sy_id,
                    sy.year_label, sy.semester,
                    u.full_name as encoded_by_name
                FROM enrollments e
                LEFT JOIN students s ON e.student_id = s.id
                LEFT JOIN grades g ON g.student_id = e.student_id AND g.subject_id = e.subject_id AND g.school_year_id = e.school_year_id
                LEFT JOIN subjects sub ON e.subject_id = sub.id
                LEFT JOIN school_years sy ON e.school_year_id = sy.id
                LEFT JOIN users u ON g.encoded_by = u.id
                WHERE e.subject_id = ? AND s.is_active = 1";
        $params = [$subject_id];
        $types = 'i';

        if ($school_year_id > 0) {
            $sql .= " AND e.school_year_id = ?";
            $params[] = $school_year_id;
            $types .= 'i';
        }

        if (!empty($search)) {
            $sql .= " AND (s.first_name LIKE ? OR s.last_name LIKE ? OR s.student_id LIKE ?)";
            $term = "%$search%";
            $params = array_merge($params, [$term, $term, $term]);
            $types .= 'sss';
        }

        // Teacher can only see their own subjects
        if (!isAdmin()) {
            $sql .= " AND sub.teacher_id = ?";
            $params[] = $_SESSION['user_id'];
            $types .= 'i';
        }

        $sql .= " ORDER BY sy.year_label ASC, s.last_name ASC, s.first_name ASC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        // Normalize: ensure school_year_id is set from enrollment if grade row is missing it
        foreach ($rows as &$row) {
            if (empty($row['school_year_id'])) {
                $row['school_year_id'] = $row['enrollment_sy_id'];
            }
        }
        sendJSON(['success' => true, 'data' => $rows]);
    }

    if ($action === 'summary') {
        $school_year_id = intval($_GET['school_year_id'] ?? 0);
        $section = sanitize($_GET['section'] ?? '');
        $all_years = ($school_year_id === 0); // 0 means all school years

        // Total subjects (enrolled) — all years or specific SY
        if ($all_years) {
            $r = $conn->query("SELECT COUNT(DISTINCT subject_id) as total FROM enrollments");
        } else {
            $stmt_total_subj = $conn->prepare("SELECT COUNT(DISTINCT e.subject_id) as total FROM enrollments e WHERE e.school_year_id = ?");
            $stmt_total_subj->bind_param("i", $school_year_id);
            $stmt_total_subj->execute();
            $r = $stmt_total_subj->get_result();
        }
        $total_subjects = $r->fetch_assoc()['total'] ?? 0;

        // Get subjects that have at least one graded entry
        if ($all_years) {
            $r2 = $conn->query("SELECT COUNT(DISTINCT subject_id) as graded FROM grades WHERE computed_grade IS NOT NULL");
        } else {
            $stmt_graded_subj = $conn->prepare("SELECT COUNT(DISTINCT g.subject_id) as graded FROM grades g WHERE g.school_year_id = ? AND g.computed_grade IS NOT NULL");
            $stmt_graded_subj->bind_param("i", $school_year_id);
            $stmt_graded_subj->execute();
            $r2 = $stmt_graded_subj->get_result();
        }
        $graded_subjects = $r2->fetch_assoc()['graded'] ?? 0;

        $sum_teacher_id = !isAdmin() ? $_SESSION['user_id'] : 0;
        if ($sum_teacher_id) {
            if ($all_years) {
                $sql = "SELECT s.id, s.student_id as stud_no, s.first_name, s.last_name, s.section, s.year_level,
                            COUNT(DISTINCT g.id) as graded_subjects,
                            COUNT(DISTINCT e2.subject_id) as total_enrolled_subjects,
                            AVG(g.computed_grade) as gwa,
                            SUM(CASE WHEN g.remarks = 'Passed' THEN 1 ELSE 0 END) as passed,
                            SUM(CASE WHEN g.remarks = 'Failed' THEN 1 ELSE 0 END) as failed
                        FROM students s
                        JOIN enrollments e ON e.student_id = s.id
                        JOIN subjects sub ON sub.id = e.subject_id AND sub.teacher_id = ?
                        LEFT JOIN grades g ON s.id = g.student_id AND g.subject_id = sub.id
                        LEFT JOIN enrollments e2 ON e2.student_id = s.id AND e2.subject_id = sub.id
                        WHERE s.is_active = 1";
                $params = [$sum_teacher_id];
                $types = 'i';
            } else {
                $sql = "SELECT s.id, s.student_id as stud_no, s.first_name, s.last_name, s.section, s.year_level,
                            COUNT(DISTINCT g.id) as graded_subjects,
                            COUNT(DISTINCT e2.subject_id) as total_enrolled_subjects,
                            AVG(g.computed_grade) as gwa,
                            SUM(CASE WHEN g.remarks = 'Passed' THEN 1 ELSE 0 END) as passed,
                            SUM(CASE WHEN g.remarks = 'Failed' THEN 1 ELSE 0 END) as failed
                        FROM students s
                        JOIN enrollments e ON e.student_id = s.id AND e.school_year_id = ?
                        JOIN subjects sub ON sub.id = e.subject_id AND sub.teacher_id = ?
                        LEFT JOIN grades g ON s.id = g.student_id AND g.subject_id = sub.id AND g.school_year_id = ?
                        LEFT JOIN enrollments e2 ON e2.student_id = s.id AND e2.school_year_id = ? AND e2.subject_id = sub.id
                        WHERE s.is_active = 1";
                $params = [$school_year_id, $sum_teacher_id, $school_year_id, $school_year_id];
                $types = 'iiii';
            }
        } else {
            if ($all_years) {
                $sql = "SELECT s.id, s.student_id as stud_no, s.first_name, s.last_name, s.section, s.year_level,
                            COUNT(DISTINCT CASE WHEN g.computed_grade IS NOT NULL THEN g.id END) as graded_subjects,
                            (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = s.id) as total_enrolled_subjects,
                            AVG(CASE WHEN g.computed_grade IS NOT NULL THEN g.computed_grade END) as gwa,
                            SUM(CASE WHEN g.remarks = 'Passed' THEN 1 ELSE 0 END) as passed,
                            SUM(CASE WHEN g.remarks = 'Failed' THEN 1 ELSE 0 END) as failed
                        FROM students s
                        LEFT JOIN grades g ON s.id = g.student_id
                        WHERE s.is_active = 1
                        AND EXISTS (SELECT 1 FROM enrollments e WHERE e.student_id = s.id)";
                $params = [];
                $types = '';
            } else {
                $sql = "SELECT s.id, s.student_id as stud_no, s.first_name, s.last_name, s.section, s.year_level,
                            COUNT(CASE WHEN g.computed_grade IS NOT NULL THEN 1 END) as graded_subjects,
                            (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = s.id AND e.school_year_id = ?) as total_enrolled_subjects,
                            AVG(CASE WHEN g.computed_grade IS NOT NULL THEN g.computed_grade END) as gwa,
                            SUM(CASE WHEN g.remarks = 'Passed' THEN 1 ELSE 0 END) as passed,
                            SUM(CASE WHEN g.remarks = 'Failed' THEN 1 ELSE 0 END) as failed
                        FROM students s
                        JOIN enrollments enr ON enr.student_id = s.id AND enr.school_year_id = ?
                        LEFT JOIN grades g ON s.id = g.student_id AND g.school_year_id = ?
                        WHERE s.is_active = 1";
                $params = [$school_year_id, $school_year_id, $school_year_id];
                $types = 'iii';
            }
        }

        if (!empty($section)) {
            $sql .= " AND s.section LIKE ?";
            $params[] = "%$section%";
            $types .= 's';
        }

        $sql .= " GROUP BY s.id ORDER BY s.last_name, s.first_name";
        $stmt = $conn->prepare($sql);
        if (!empty($params)) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        sendJSON([
            'success' => true,
            'data' => $students,
            'total_subjects' => (int)$total_subjects,
            'graded_subjects' => (int)$graded_subjects,
            'ungraded_subjects' => (int)($total_subjects - $graded_subjects)
        ]);
    }

    if ($action === 'search_students') {
        $q = sanitize($_GET['q'] ?? '');
        if (strlen($q) < 2) { sendJSON(['success' => true, 'data' => []]); }
        $like = "%$q%";

        if (isAdmin()) {
            $stmt = $conn->prepare(
                "SELECT id, student_id, first_name, last_name, section, year_level
                 FROM students
                 WHERE is_active = 1 AND (student_id LIKE ? OR first_name LIKE ? OR last_name LIKE ?
                   OR CONCAT(first_name,' ',last_name) LIKE ? OR CONCAT(last_name,', ',first_name) LIKE ?)
                 ORDER BY last_name, first_name LIMIT 10"
            );
            $stmt->bind_param("sssss", $like, $like, $like, $like, $like);
        } else {
            // Teachers can only search students enrolled in their subjects
            $teacher_id = $_SESSION['user_id'];
            $stmt = $conn->prepare(
                "SELECT DISTINCT s.id, s.student_id, s.first_name, s.last_name, s.section, s.year_level
                 FROM students s
                 JOIN enrollments e ON e.student_id = s.id
                 JOIN subjects sub ON sub.id = e.subject_id AND sub.teacher_id = ?
                 WHERE s.is_active = 1 AND (s.student_id LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ?
                   OR CONCAT(s.first_name,' ',s.last_name) LIKE ? OR CONCAT(s.last_name,', ',s.first_name) LIKE ?)
                 ORDER BY s.last_name, s.first_name LIMIT 10"
            );
            $stmt->bind_param("isssss", $teacher_id, $like, $like, $like, $like, $like);
        }
        $stmt->execute();
        sendJSON(['success' => true, 'data' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
    }

    if ($action === 'student_grades') {
        // Used by reports.php to show detailed grades of a student
        $student_id = intval($_GET['student_id'] ?? 0);
        $school_year_id = intval($_GET['school_year_id'] ?? 0);
        $teacher_id = !isAdmin() ? $_SESSION['user_id'] : 0;

        if ($school_year_id > 0) {
            if ($teacher_id) {
                // Teacher: only show grades for subjects they teach
                $stmt = $conn->prepare(
                    "SELECT g.*, sub.subject_code, sub.subject_name, sub.units, sy.year_label, sy.semester
                     FROM grades g
                     JOIN subjects sub ON g.subject_id = sub.id AND sub.teacher_id = ?
                     JOIN school_years sy ON g.school_year_id = sy.id
                     WHERE g.student_id = ? AND g.school_year_id = ?
                     ORDER BY sy.year_label ASC, FIELD(sy.semester,'1st Semester','2nd Semester','Summer'), sub.subject_name ASC"
                );
                $stmt->bind_param("iii", $teacher_id, $student_id, $school_year_id);
            } else {
                $stmt = $conn->prepare(
                    "SELECT g.*, sub.subject_code, sub.subject_name, sub.units, sy.year_label, sy.semester
                     FROM grades g
                     JOIN subjects sub ON g.subject_id = sub.id
                     JOIN school_years sy ON g.school_year_id = sy.id
                     WHERE g.student_id = ? AND g.school_year_id = ?
                     ORDER BY sy.year_label ASC, FIELD(sy.semester,'1st Semester','2nd Semester','Summer'), sub.subject_name ASC"
                );
                $stmt->bind_param("ii", $student_id, $school_year_id);
            }
        } else {
            // No school_year_id = return all grades across all school years
            if ($teacher_id) {
                $stmt = $conn->prepare(
                    "SELECT g.*, sub.subject_code, sub.subject_name, sub.units, sy.year_label, sy.semester
                     FROM grades g
                     JOIN subjects sub ON g.subject_id = sub.id AND sub.teacher_id = ?
                     JOIN school_years sy ON g.school_year_id = sy.id
                     WHERE g.student_id = ?
                     ORDER BY sy.year_label ASC, FIELD(sy.semester,'1st Semester','2nd Semester','Summer'), sub.subject_name ASC"
                );
                $stmt->bind_param("ii", $teacher_id, $student_id);
            } else {
                $stmt = $conn->prepare(
                    "SELECT g.*, sub.subject_code, sub.subject_name, sub.units, sy.year_label, sy.semester
                     FROM grades g
                     JOIN subjects sub ON g.subject_id = sub.id
                     JOIN school_years sy ON g.school_year_id = sy.id
                     WHERE g.student_id = ?
                     ORDER BY sy.year_label ASC, FIELD(sy.semester,'1st Semester','2nd Semester','Summer'), sub.subject_name ASC"
                );
                $stmt->bind_param("i", $student_id);
            }
        }
        $stmt->execute();
        sendJSON(['success' => true, 'data' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
    }

    // student_detail: returns ALL enrolled subjects for a student (with grades if they exist, NULL if not)
    // This gives the full picture: graded + ungraded subjects across all or a specific SY
    if ($action === 'student_detail') {
        $student_id = intval($_GET['student_id'] ?? 0);
        $school_year_id = intval($_GET['school_year_id'] ?? 0);

        if ($school_year_id > 0) {
            $stmt = $conn->prepare(
                "SELECT e.id as enrollment_id, sub.id as subject_id, sub.subject_code, sub.subject_name, sub.units,
                        sy.id as school_year_id, sy.year_label, sy.semester,
                        g.prelim, g.midterm, g.pre_final, g.final_grade, g.computed_grade, g.remarks
                 FROM enrollments e
                 JOIN subjects sub ON sub.id = e.subject_id
                 JOIN school_years sy ON sy.id = e.school_year_id
                 LEFT JOIN grades g ON g.student_id = e.student_id AND g.subject_id = e.subject_id AND g.school_year_id = e.school_year_id
                 WHERE e.student_id = ? AND e.school_year_id = ?
                 ORDER BY sy.year_label ASC, FIELD(sy.semester,'1st Semester','2nd Semester','Summer'), sub.subject_name ASC"
            );
            $stmt->bind_param("ii", $student_id, $school_year_id);
        } else {
            // All school years
            $stmt = $conn->prepare(
                "SELECT e.id as enrollment_id, sub.id as subject_id, sub.subject_code, sub.subject_name, sub.units,
                        sy.id as school_year_id, sy.year_label, sy.semester,
                        g.prelim, g.midterm, g.pre_final, g.final_grade, g.computed_grade, g.remarks
                 FROM enrollments e
                 JOIN subjects sub ON sub.id = e.subject_id
                 JOIN school_years sy ON sy.id = e.school_year_id
                 LEFT JOIN grades g ON g.student_id = e.student_id AND g.subject_id = e.subject_id AND g.school_year_id = e.school_year_id
                 WHERE e.student_id = ?
                 ORDER BY sy.year_label ASC, FIELD(sy.semester,'1st Semester','2nd Semester','Summer'), sub.subject_name ASC"
            );
            $stmt->bind_param("i", $student_id);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        sendJSON(['success' => true, 'data' => $rows]);
    }

    if ($action === 'report') {
        $student_id = intval($_GET['student_id'] ?? 0);
        $school_year_id = intval($_GET['school_year_id'] ?? 0);

        $stmt = $conn->prepare("SELECT s.*, sy.year_label, sy.semester FROM students s, school_years sy WHERE s.id = ? AND sy.id = ?");
        $stmt->bind_param("ii", $student_id, $school_year_id);
        $stmt->execute();
        $info = $stmt->get_result()->fetch_assoc();

        $stmt2 = $conn->prepare("SELECT g.*, sub.subject_code, sub.subject_name, sub.units FROM grades g JOIN subjects sub ON g.subject_id = sub.id WHERE g.student_id = ? AND g.school_year_id = ?");
        $stmt2->bind_param("ii", $student_id, $school_year_id);
        $stmt2->execute();
        $grades = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

        sendJSON(['success' => true, 'student' => $info, 'grades' => $grades]);
    }

    if ($action === 'stats') {
        $school_year_id = intval($_GET['school_year_id'] ?? 0);
        $active_sy_label = '';
        if (!$school_year_id) {
            $r = $conn->query("SELECT id, year_label, semester FROM school_years WHERE is_active = 1 LIMIT 1");
            $sy = $r->fetch_assoc();
            $school_year_id = $sy['id'] ?? 0;
            if ($sy) $active_sy_label = $sy['year_label'] . ' — ' . $sy['semester'];
        } else {
            $r = $conn->prepare("SELECT year_label, semester FROM school_years WHERE id = ?");
            $r->bind_param("i", $school_year_id);
            $r->execute();
            $sy = $r->get_result()->fetch_assoc();
            if ($sy) $active_sy_label = $sy['year_label'] . ' — ' . $sy['semester'];
        }

        $stats = [];
        $stats['active_sy_label'] = $active_sy_label;
        $teacher_id = !isAdmin() ? $_SESSION['user_id'] : 0;

        if ($teacher_id && $school_year_id) {
            // Teacher: count only students enrolled in their subjects this SY
            $stmt = $conn->prepare("SELECT COUNT(DISTINCT e.student_id) as c FROM enrollments e JOIN subjects sub ON sub.id = e.subject_id WHERE sub.teacher_id = ? AND e.school_year_id = ?");
            $stmt->bind_param("ii", $teacher_id, $school_year_id);
            $stmt->execute();
            $stats['total_students'] = $stmt->get_result()->fetch_assoc()['c'];
        } else {
            // Admin: count distinct students enrolled in the active school year
            if ($school_year_id) {
                $stmt = $conn->prepare("SELECT COUNT(DISTINCT e.student_id) as c FROM enrollments e JOIN students s ON s.id = e.student_id WHERE e.school_year_id = ? AND s.is_active = 1");
                $stmt->bind_param("i", $school_year_id);
                $stmt->execute();
                $stats['total_students'] = $stmt->get_result()->fetch_assoc()['c'];
            } else {
                $r = $conn->query("SELECT COUNT(*) as c FROM students WHERE is_active = 1");
                $stats['total_students'] = $r->fetch_assoc()['c'];
            }
        }

        // Total subjects for the active school year (teacher sees only own)
        if ($school_year_id) {
            if ($teacher_id) {
                $stmt = $conn->prepare("SELECT COUNT(*) as c FROM subjects WHERE school_year_id = ? AND is_active = 1 AND teacher_id = ?");
                $stmt->bind_param("ii", $school_year_id, $teacher_id);
            } else {
                $stmt = $conn->prepare("SELECT COUNT(*) as c FROM subjects WHERE school_year_id = ? AND is_active = 1");
                $stmt->bind_param("i", $school_year_id);
            }
            $stmt->execute();
            $stats['total_subjects'] = $stmt->get_result()->fetch_assoc()['c'];
        } else {
            $r = $conn->query("SELECT COUNT(*) as c FROM subjects WHERE is_active = 1");
            $stats['total_subjects'] = $r->fetch_assoc()['c'];
        }

        if ($school_year_id) {
            if ($teacher_id) {
                $stmt = $conn->prepare("SELECT COUNT(*) as c FROM grades g JOIN subjects sub ON sub.id = g.subject_id WHERE g.school_year_id = ? AND g.computed_grade IS NOT NULL AND sub.teacher_id = ?");
                $stmt->bind_param("ii", $school_year_id, $teacher_id);
            } else {
                $stmt = $conn->prepare("SELECT COUNT(*) as c FROM grades WHERE school_year_id = ? AND computed_grade IS NOT NULL");
                $stmt->bind_param("i", $school_year_id);
            }
            $stmt->execute();
            $stats['graded_entries'] = $stmt->get_result()->fetch_assoc()['c'];

            // Fetch passing grade setting
            $pg_row2 = ($conn->query("SHOW TABLES LIKE 'system_settings'") && $conn->query("SHOW TABLES LIKE 'system_settings'")->num_rows > 0)
                ? $conn->query("SELECT passing_grade FROM system_settings LIMIT 1")->fetch_assoc()
                : null;
            $passing_grade_val = $pg_row2 ? floatval($pg_row2['passing_grade']) : 75.0;

            if ($teacher_id) {
                $stmt = $conn->prepare("SELECT COUNT(*) as c FROM grades g JOIN subjects sub ON sub.id = g.subject_id WHERE g.school_year_id = ? AND g.computed_grade IS NOT NULL AND g.computed_grade >= ? AND sub.teacher_id = ?");
                $stmt->bind_param("idi", $school_year_id, $passing_grade_val, $teacher_id);
            } else {
                $stmt = $conn->prepare("SELECT COUNT(*) as c FROM grades WHERE school_year_id = ? AND computed_grade IS NOT NULL AND computed_grade >= ?");
                $stmt->bind_param("id", $school_year_id, $passing_grade_val);
            }
            $stmt->execute();
            $stats['passed'] = $stmt->get_result()->fetch_assoc()['c'];

            if ($teacher_id) {
                $stmt = $conn->prepare("SELECT COUNT(*) as c FROM grades g JOIN subjects sub ON sub.id = g.subject_id WHERE g.school_year_id = ? AND g.computed_grade IS NOT NULL AND g.computed_grade < ? AND sub.teacher_id = ?");
                $stmt->bind_param("idi", $school_year_id, $passing_grade_val, $teacher_id);
            } else {
                $stmt = $conn->prepare("SELECT COUNT(*) as c FROM grades WHERE school_year_id = ? AND computed_grade IS NOT NULL AND computed_grade < ?");
                $stmt->bind_param("id", $school_year_id, $passing_grade_val);
            }
            $stmt->execute();
            $stats['failed'] = $stmt->get_result()->fetch_assoc()['c'];

            if ($teacher_id) {
                $stmt = $conn->prepare("SELECT AVG(g.computed_grade) as avg_grade FROM grades g JOIN subjects sub ON sub.id = g.subject_id WHERE g.school_year_id = ? AND g.computed_grade IS NOT NULL AND sub.teacher_id = ?");
                $stmt->bind_param("ii", $school_year_id, $teacher_id);
            } else {
                $stmt = $conn->prepare("SELECT AVG(computed_grade) as avg_grade FROM grades WHERE school_year_id = ? AND computed_grade IS NOT NULL");
                $stmt->bind_param("i", $school_year_id);
            }
            $stmt->execute();
            $stats['avg_grade'] = round($stmt->get_result()->fetch_assoc()['avg_grade'] ?? 0, 2);
        } else {
            $stats['graded_entries'] = 0;
            $stats['passed'] = 0;
            $stats['failed'] = 0;
            $stats['avg_grade'] = 0;
        }

        $r = $conn->query("SELECT COUNT(*) as c FROM users WHERE role = 'teacher' AND is_active = 1");
        $stats['total_teachers'] = $r->fetch_assoc()['c'];

        sendJSON(['success' => true, 'data' => $stats]);
    }

    // ── Top students ──────────────────────────────────────────────
    if ($action === 'top_students') {
        $sy_id   = intval($_GET['school_year_id'] ?? 0);
        $section = $_GET['section'] ?? '';
        $subject_id = intval($_GET['subject_id'] ?? 0);
        $limit   = intval($_GET['limit'] ?? 10);
        $top_teacher_id = !isAdmin() ? $_SESSION['user_id'] : 0;

        if (!$sy_id) {
            $r = $conn->query("SELECT id FROM school_years WHERE is_active = 1 LIMIT 1");
            $sy_id = ($r && $r->num_rows) ? intval($r->fetch_assoc()['id']) : 0;
        }

        $where = ["g.school_year_id = $sy_id", "g.computed_grade IS NOT NULL"];
        if ($section) $where[] = "s.section = '" . $conn->real_escape_string($section) . "'";
        if ($subject_id) $where[] = "g.subject_id = $subject_id";
        if ($top_teacher_id) $where[] = "sub.teacher_id = $top_teacher_id";

        $sql = "SELECT s.id, s.student_id, CONCAT(s.first_name,' ',s.last_name) AS full_name,
                       s.section, s.year_level,
                       ROUND(AVG(g.computed_grade),2) AS gwa,
                       COUNT(g.id) AS subjects_count
                FROM students s
                JOIN grades g ON g.student_id = s.id
                JOIN subjects sub ON sub.id = g.subject_id
                WHERE " . implode(' AND ', $where) . "
                GROUP BY s.id
                ORDER BY gwa DESC
                LIMIT $limit";
        $res = $conn->query($sql);
        $rows = [];
        $rank = 1;
        while ($row = $res->fetch_assoc()) { $row['rank'] = $rank++; $rows[] = $row; }
        sendJSON(['success' => true, 'data' => $rows]);
    }

    // ── At-risk students ──────────────────────────────────────────
    if ($action === 'at_risk') {
        $sy_id = intval($_GET['school_year_id'] ?? 0);
        if (!$sy_id) {
            $r = $conn->query("SELECT id FROM school_years WHERE is_active = 1 LIMIT 1");
            $sy_id = ($r && $r->num_rows) ? intval($r->fetch_assoc()['id']) : 0;
        }
        $pg_row = $conn->query("SELECT passing_grade FROM system_settings LIMIT 1")->fetch_assoc();
        $passing_grade = $pg_row ? floatval($pg_row['passing_grade']) : 75.0;

        $ar_teacher_id = !isAdmin() ? $_SESSION['user_id'] : 0;
        if ($ar_teacher_id) {
            $stmt = $conn->prepare(
                "SELECT s.id, s.student_id, CONCAT(s.first_name,' ',s.last_name) AS full_name,
                        s.section, s.year_level,
                        ROUND(AVG(g.computed_grade),2) AS gwa,
                        SUM(CASE WHEN g.computed_grade < ? THEN 1 ELSE 0 END) AS failed_subjects
                 FROM students s
                 JOIN grades g ON g.student_id = s.id
                 JOIN subjects sub ON sub.id = g.subject_id
                 WHERE g.school_year_id = ? AND g.computed_grade IS NOT NULL AND sub.teacher_id = ?
                 GROUP BY s.id
                 HAVING gwa < ?
                 ORDER BY gwa ASC
                 LIMIT 20"
            );
            $stmt->bind_param("diid", $passing_grade, $sy_id, $ar_teacher_id, $passing_grade);
        } else {
            $stmt = $conn->prepare(
                "SELECT s.id, s.student_id, CONCAT(s.first_name,' ',s.last_name) AS full_name,
                        s.section, s.year_level,
                        ROUND(AVG(g.computed_grade),2) AS gwa,
                        SUM(CASE WHEN g.computed_grade < ? THEN 1 ELSE 0 END) AS failed_subjects
                 FROM students s
                 JOIN grades g ON g.student_id = s.id
                 WHERE g.school_year_id = ? AND g.computed_grade IS NOT NULL
                 GROUP BY s.id
                 HAVING gwa < ?
                 ORDER BY gwa ASC
                 LIMIT 20"
            );
            $stmt->bind_param("did", $passing_grade, $sy_id, $passing_grade);
        }
        $stmt->execute();
        sendJSON(['success' => true, 'data' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
    }

    // ── Grade distribution ────────────────────────────────────────
    if ($action === 'grade_distribution') {
        $sy_id = intval($_GET['school_year_id'] ?? 0);
        if (!$sy_id) {
            $r = $conn->query("SELECT id FROM school_years WHERE is_active = 1 LIMIT 1");
            $sy_id = ($r && $r->num_rows) ? intval($r->fetch_assoc()['id']) : 0;
        }
        if (!$sy_id) { sendJSON(['success'=>true,'data'=>[]]); }

        // Per-student GWA then bucket
        $dist_teacher_id = !isAdmin() ? $_SESSION['user_id'] : 0;
        if ($dist_teacher_id) {
            $sql = "SELECT
                SUM(CASE WHEN gwa >= 90 THEN 1 ELSE 0 END) AS r90,
                SUM(CASE WHEN gwa >= 85 AND gwa < 90 THEN 1 ELSE 0 END) AS r85,
                SUM(CASE WHEN gwa >= 80 AND gwa < 85 THEN 1 ELSE 0 END) AS r80,
                SUM(CASE WHEN gwa >= 75 AND gwa < 80 THEN 1 ELSE 0 END) AS r75,
                SUM(CASE WHEN gwa < 75 THEN 1 ELSE 0 END) AS rbelow
              FROM (
                SELECT AVG(g.computed_grade) AS gwa
                FROM grades g JOIN subjects sub ON sub.id = g.subject_id
                WHERE g.school_year_id = $sy_id AND g.computed_grade IS NOT NULL AND sub.teacher_id = $dist_teacher_id
                GROUP BY g.student_id
              ) t";
        } else {
            $sql = "SELECT
                SUM(CASE WHEN gwa >= 90 THEN 1 ELSE 0 END) AS r90,
                SUM(CASE WHEN gwa >= 85 AND gwa < 90 THEN 1 ELSE 0 END) AS r85,
                SUM(CASE WHEN gwa >= 80 AND gwa < 85 THEN 1 ELSE 0 END) AS r80,
                SUM(CASE WHEN gwa >= 75 AND gwa < 80 THEN 1 ELSE 0 END) AS r75,
                SUM(CASE WHEN gwa < 75 THEN 1 ELSE 0 END) AS rbelow
              FROM (
                SELECT AVG(computed_grade) AS gwa
                FROM grades
                WHERE school_year_id = $sy_id AND computed_grade IS NOT NULL
                GROUP BY student_id
              ) t";
        }
        $row = $conn->query($sql)->fetch_assoc();
        sendJSON(['success' => true, 'data' => [
            ['range'=>'90–100',   'students'=>intval($row['r90'])],
            ['range'=>'85–89',    'students'=>intval($row['r85'])],
            ['range'=>'80–84',    'students'=>intval($row['r80'])],
            ['range'=>'75–79',    'students'=>intval($row['r75'])],
            ['range'=>'Below 75', 'students'=>intval($row['rbelow'])],
        ]]);
    }

    // ── Teacher subjects ──────────────────────────────────────────
    if ($action === 'teacher_subjects') {
        $teacher_id = intval($_GET['teacher_id'] ?? 0);
        if (!$teacher_id) sendJSON(['success'=>false,'message'=>'Teacher ID required.']);
        $stmt = $conn->prepare(
            "SELECT s.id, s.subject_code, s.subject_name, s.units,
                    sy.year_label, sy.semester,
                    (SELECT section FROM students st
                     JOIN enrollments e ON e.student_id=st.id
                     WHERE e.subject_id=s.id AND e.school_year_id=s.school_year_id
                     LIMIT 1) AS sample_section,
                    COUNT(DISTINCT e.student_id) AS enrolled_count
             FROM subjects s
             JOIN school_years sy ON sy.id = s.school_year_id
             LEFT JOIN enrollments e ON e.subject_id = s.id AND e.school_year_id = s.school_year_id
             WHERE s.teacher_id = ?
             GROUP BY s.id
             ORDER BY sy.year_label DESC, sy.semester, s.subject_code"
        );
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        sendJSON(['success'=>true,'data'=>$stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
    }
}

if ($method === 'POST') {
    if ($action === 'save') {
        if (isAdmin()) sendJSON(['success' => false, 'message' => 'Admins cannot edit grades. Only teachers can encode grades.']);
        $student_id = intval($_POST['student_id'] ?? 0);
        $subject_id = intval($_POST['subject_id'] ?? 0);
        $school_year_id = intval($_POST['school_year_id'] ?? 0);
        $prelim = (($_POST['prelim'] ?? '') !== '') ? floatval($_POST['prelim']) : null;
        $midterm = (($_POST['midterm'] ?? '') !== '') ? floatval($_POST['midterm']) : null;
        $pre_final = (($_POST['pre_final'] ?? '') !== '') ? floatval($_POST['pre_final']) : null;
        $final_grade = (($_POST['final_grade'] ?? '') !== '') ? floatval($_POST['final_grade']) : null;

        foreach ([$prelim, $midterm, $pre_final, $final_grade] as $g) {
            if ($g !== null && ($g < 0 || $g > 100)) {
                sendJSON(['success' => false, 'message' => 'Grades must be between 0 and 100.']);
            }
        }

        $components = array_filter([$prelim, $midterm, $pre_final, $final_grade], fn($v) => $v !== null);
        $computed = count($components) > 0 ? array_sum($components) / count($components) : null;
        $computed = $computed !== null ? round($computed, 2) : null;

        $tbl_chk = $conn->query("SHOW TABLES LIKE 'system_settings'");
        $pg_row = ($tbl_chk && $tbl_chk->num_rows > 0) ? $conn->query("SELECT passing_grade FROM system_settings LIMIT 1")->fetch_assoc() : null;
        $passing_grade = $pg_row ? floatval($pg_row['passing_grade']) : 75.0;
        $remarks = $computed !== null ? ($computed >= $passing_grade ? 'Passed' : 'Failed') : 'No Grade';

        $check = $conn->prepare("SELECT id FROM grades WHERE student_id = ? AND subject_id = ? AND school_year_id = ?");
        $check->bind_param("iii", $student_id, $subject_id, $school_year_id);
        $check->execute();
        $existing = $check->get_result()->fetch_assoc();

        if ($existing) {
            $stmt = $conn->prepare("UPDATE grades SET prelim=?, midterm=?, pre_final=?, final_grade=?, computed_grade=?, remarks=?, encoded_by=? WHERE id=?");
            $stmt->bind_param("ddddssii", $prelim, $midterm, $pre_final, $final_grade, $computed, $remarks, $_SESSION['user_id'], $existing['id']);
        } else {
            $stmt = $conn->prepare("INSERT INTO grades (student_id, subject_id, school_year_id, prelim, midterm, pre_final, final_grade, computed_grade, remarks, encoded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iiidddddsi", $student_id, $subject_id, $school_year_id, $prelim, $midterm, $pre_final, $final_grade, $computed, $remarks, $_SESSION['user_id']);
        }

        if ($stmt->execute()) {
            // Fetch names for detailed log
            $nameRow = $conn->query("SELECT CONCAT(s.last_name, ', ', s.first_name) as sname, sub.subject_code, sub.subject_name, sy.year_label, sy.semester FROM students s, subjects sub, school_years sy WHERE s.id=$student_id AND sub.id=$subject_id AND sy.id=$school_year_id")->fetch_assoc();
            $sname = $nameRow['sname'] ?? "Student #$student_id";
            $scode = $nameRow ? $nameRow['subject_code'].' - '.$nameRow['subject_name'] : "Subject #$subject_id";
            $syLabel = $nameRow ? $nameRow['year_label'].' '.$nameRow['semester'] : '';
            logActivity($_SESSION['user_id'], 'SAVE_GRADE', "Saved grade for $sname in $scode" . ($syLabel ? " ($syLabel)" : ''));
            sendJSON(['success' => true, 'message' => 'Grade saved successfully!', 'computed' => $computed, 'remarks' => $remarks]);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to save grade: ' . $conn->error]);
        }
    }

    if ($action === 'save_bulk') {
        if (isAdmin()) sendJSON(['success' => false, 'message' => 'Admins cannot edit grades. Only teachers can encode grades.']);
        $grades = json_decode(file_get_contents('php://input'), true);
        if (!is_array($grades)) {
            sendJSON(['success' => false, 'message' => 'Invalid data format.']);
        }

        $tbl_chk2 = $conn->query("SHOW TABLES LIKE 'system_settings'");
        $pg_bulk = ($tbl_chk2 && $tbl_chk2->num_rows > 0) ? $conn->query("SELECT passing_grade FROM system_settings LIMIT 1")->fetch_assoc() : null;
        $passing_grade = $pg_bulk ? floatval($pg_bulk['passing_grade']) : 75.0;

        $saved = 0;
        foreach ($grades as $grade) {
            $student_id = intval($grade['student_id'] ?? 0);
            $subject_id = intval($grade['subject_id'] ?? 0);
            $school_year_id = intval($grade['school_year_id'] ?? 0);
            $prelim = isset($grade['prelim']) && $grade['prelim'] !== '' ? floatval($grade['prelim']) : null;
            $midterm = isset($grade['midterm']) && $grade['midterm'] !== '' ? floatval($grade['midterm']) : null;
            $pre_final = isset($grade['pre_final']) && $grade['pre_final'] !== '' ? floatval($grade['pre_final']) : null;
            $final_grade = isset($grade['final_grade']) && $grade['final_grade'] !== '' ? floatval($grade['final_grade']) : null;

            $components = array_filter([$prelim, $midterm, $pre_final, $final_grade], fn($v) => $v !== null);
            $computed = count($components) > 0 ? round(array_sum($components) / count($components), 2) : null;
            $remarks = $computed !== null ? ($computed >= $passing_grade ? 'Passed' : 'Failed') : 'No Grade';

            $check = $conn->prepare("SELECT id FROM grades WHERE student_id = ? AND subject_id = ? AND school_year_id = ?");
            $check->bind_param("iii", $student_id, $subject_id, $school_year_id);
            $check->execute();
            $existing = $check->get_result()->fetch_assoc();

            if ($existing) {
                $stmt = $conn->prepare("UPDATE grades SET prelim=?, midterm=?, pre_final=?, final_grade=?, computed_grade=?, remarks=?, encoded_by=? WHERE id=?");
                $stmt->bind_param("ddddssii", $prelim, $midterm, $pre_final, $final_grade, $computed, $remarks, $_SESSION['user_id'], $existing['id']);
            } else {
                $stmt = $conn->prepare("INSERT INTO grades (student_id, subject_id, school_year_id, prelim, midterm, pre_final, final_grade, computed_grade, remarks, encoded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iiidddddsi", $student_id, $subject_id, $school_year_id, $prelim, $midterm, $pre_final, $final_grade, $computed, $remarks, $_SESSION['user_id']);
            }
            if ($stmt->execute()) $saved++;
        }

        $logSubject = '';
        if (!empty($grades)) {
            $firstSubj = intval($grades[0]['subject_id'] ?? 0);
            $firstSY = intval($grades[0]['school_year_id'] ?? 0);
            if ($firstSubj) {
                $sr = $conn->query("SELECT subject_code, subject_name FROM subjects WHERE id=$firstSubj");
                $srow = $sr ? $sr->fetch_assoc() : null;
                if ($srow) $logSubject = ' for '.$srow['subject_code'].' - '.$srow['subject_name'];
            }
        }
        logActivity($_SESSION['user_id'], 'BULK_SAVE_GRADES', "Bulk saved $saved grade records$logSubject");
        sendJSON(['success' => true, 'message' => "$saved grades saved successfully!", 'saved' => $saved]);
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM grades WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'DELETE_GRADE', "Deleted grade ID: $id");
            sendJSON(['success' => true, 'message' => 'Grade deleted successfully!']);
        } else {
            sendJSON(['success' => false, 'message' => 'Failed to delete grade.']);
        }
    }
}

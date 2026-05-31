<?php
require_once __DIR__ . '/config.php';
requireLogin();

$conn = getDBConnection();

$sy_result = $conn->query("SELECT * FROM school_years WHERE is_active = 1 LIMIT 1");
$active_sy = $sy_result->fetch_assoc();
// Default label: 2025-2026 2nd Semester
$sy_label  = $active_sy ? $active_sy['year_label'] . ' — ' . $active_sy['semester'] : 'No Active School Year';

$current_page = basename($_SERVER['PHP_SELF']);

$name_parts = explode(' ', trim($_SESSION['full_name']));
$user_initials = strtoupper(substr($name_parts[0], 0, 1));
if (count($name_parts) > 1) {
    $user_initials .= strtoupper(substr(end($name_parts), 0, 1));
}
// Load profile image from DB if not in session
if (!isset($_SESSION['profile_image'])) {
    $pi_stmt = $conn->prepare("SELECT profile_image FROM users WHERE id = ?");
    $pi_stmt->bind_param("i", $_SESSION['user_id']);
    $pi_stmt->execute();
    $pi_row = $pi_stmt->get_result()->fetch_assoc();
    $_SESSION['profile_image'] = $pi_row['profile_image'] ?? null;
}
$profile_image = $_SESSION['profile_image'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title ?? 'Dashboard') ?> — GradeSync</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="main.css">
<?= $extra_head ?? '' ?>
</head>
<body>
<div class="app-layout">

<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon"><i class="fas fa-graduation-cap"></i></div>
    <div class="logo-text">Grade<span>Sync</span></div>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-section-label">Overview</div>
    <a href="dashboard.php" class="nav-item <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
      <i class="fas fa-th-large"></i> Dashboard
    </a>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-section-label">Academic</div>
    <a href="students.php" class="nav-item <?= $current_page === 'students.php' ? 'active' : '' ?>">
      <i class="fas fa-user-graduate"></i> Students
    </a>
    <a href="subjects.php" class="nav-item <?= $current_page === 'subjects.php' ? 'active' : '' ?>">
      <i class="fas fa-book-open"></i> Subjects
    </a>
    <a href="grades.php" class="nav-item <?= $current_page === 'grades.php' ? 'active' : '' ?>">
      <i class="fas fa-star-half-alt"></i> Grade Entry
    </a>
    <a href="reports.php" class="nav-item <?= $current_page === 'reports.php' ? 'active' : '' ?>">
      <i class="fas fa-chart-bar"></i> Reports
    </a>
  </div>

  <?php if (isAdmin()): ?>
  <div class="sidebar-section">
    <div class="sidebar-section-label">Administration</div>
    <a href="users.php" class="nav-item <?= $current_page === 'users.php' ? 'active' : '' ?>">
      <i class="fas fa-users-cog"></i> User Management
    </a>
    <a href="settings.php" class="nav-item <?= $current_page === 'settings.php' ? 'active' : '' ?>">
      <i class="fas fa-sliders-h"></i> Settings
    </a>
  </div>
  <?php endif; ?>

  <div class="sidebar-section">
    <div class="sidebar-section-label">Account</div>
    <a href="profile.php" class="nav-item <?= $current_page === 'profile.php' ? 'active' : '' ?>">
      <i class="fas fa-user-circle"></i> My Profile
    </a>
  </div>

  <div class="sidebar-footer">
    <div class="user-mini">
      <div class="avatar-sm"><?php if ($profile_image): ?><img src="<?= htmlspecialchars($profile_image) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%"><?php else: ?><?= htmlspecialchars($user_initials) ?><?php endif; ?></div>
      <div class="user-mini-info">
        <div class="user-mini-name"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
        <div class="user-mini-role"><?= htmlspecialchars(ucfirst($_SESSION['role'])) ?></div>
      </div>
    </div>
    <button class="nav-item" onclick="logout()" style="color:var(--danger)">
      <i class="fas fa-sign-out-alt"></i> Sign Out
    </button>
  </div>
</aside>

<main class="main-content">
  <div class="topbar">
    <div class="topbar-left">
      <button class="topbar-btn" onclick="toggleSidebar()" id="menuBtn">
        <i class="fas fa-bars"></i>
      </button>
      <div>
        <div class="page-title"><?= htmlspecialchars($page_title ?? 'Dashboard') ?></div>
        <div class="page-breadcrumb"><?= htmlspecialchars($breadcrumb ?? 'GradeSync') ?></div>
      </div>
    </div>
    <div class="topbar-right">
      <div class="school-year-badge">
        <i class="fas fa-calendar-alt" style="margin-right:6px"></i>
        <?= htmlspecialchars($sy_label) ?>
      </div>
      <button class="topbar-btn" title="Profile" onclick="window.location='profile.php'" style="overflow:hidden;padding:0;width:36px;height:36px;border-radius:50%">
        <?php if ($profile_image): ?>
          <img src="<?= htmlspecialchars($profile_image) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
        <?php else: ?>
          <i class="fas fa-user"></i>
        <?php endif; ?>
      </button>
    </div>
  </div>
  <div class="page-content">

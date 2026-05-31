<?php
/**
 * GradeSync - First-Time Setup Script
 * Run this ONCE in your browser after importing database.sql
 * URL: http://localhost/grademanagement/setup.php
 * DELETE THIS FILE after running it!
 */

require_once 'includes/config.php';

$conn = getDBConnection();

// Check if already set up
$check = $conn->query("SELECT password FROM users WHERE username='admin' LIMIT 1");
$row = $check->fetch_assoc();
if ($row && $row['password'] !== 'SETUP_REQUIRED') {
    die('<div style="font-family:sans-serif;padding:40px;background:#1a1a2e;color:#00d4aa;text-align:center">
        <h2>✅ Setup Already Complete</h2>
        <p style="color:#aaa">Passwords are already configured. You can delete this file.</p>
        <p><a href="index.php" style="color:#00d4aa">→ Go to Login</a></p>
    </div>');
}

// Generate hashes
$adminHash   = password_hash('Admin@123',   PASSWORD_BCRYPT);
$teacherHash = password_hash('Teacher@123', PASSWORD_BCRYPT);

// Update all users
$conn->query("UPDATE users SET password = '$adminHash'   WHERE username = 'admin'");
$conn->query("UPDATE users SET password = '$teacherHash' WHERE username = 'msantos'");
$conn->query("UPDATE users SET password = '$teacherHash' WHERE username = 'jdelacruz'");
$conn->query("UPDATE users SET password = '$teacherHash' WHERE username = 'rreyes'");
$conn->query("UPDATE users SET password = '$teacherHash' WHERE username = 'lvillanueva'");

$affected = $conn->affected_rows;

?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>GradeSync Setup</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', sans-serif; background: #0f1729; color: #e2e8f0; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
  .card { background: #1e2d4a; border-radius: 16px; padding: 40px; max-width: 520px; width: 100%; border: 1px solid #2a3f6a; }
  h1 { color: #00d4aa; font-size: 24px; margin-bottom: 8px; }
  .subtitle { color: #64748b; font-size: 14px; margin-bottom: 28px; }
  .success-icon { font-size: 48px; margin-bottom: 16px; }
  .creds { background: #0f1729; border-radius: 10px; padding: 16px; margin: 20px 0; }
  .creds h3 { color: #64748b; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px; }
  .cred-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #1e2d4a; }
  .cred-row:last-child { border-bottom: none; }
  .cred-label { color: #94a3b8; font-size: 13px; }
  .cred-val { color: #00d4aa; font-weight: 600; font-size: 13px; font-family: monospace; }
  .role-badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; }
  .badge-admin { background: rgba(239,68,68,0.2); color: #ef4444; }
  .badge-teacher { background: rgba(0,212,170,0.2); color: #00d4aa; }
  .warn { background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); border-radius: 8px; padding: 12px 16px; font-size: 13px; color: #f87171; margin: 16px 0; }
  .btn { display: inline-block; background: #00d4aa; color: #0f1729; font-weight: 700; padding: 12px 28px; border-radius: 8px; text-decoration: none; font-size: 15px; margin-top: 8px; }
  .btn:hover { background: #00b894; }
</style>
</head>
<body>
<div class="card">
  <div class="success-icon">✅</div>
  <h1>Setup Complete!</h1>
  <p class="subtitle">GradeSync has been configured successfully. All passwords have been set.</p>

  <div class="creds">
    <h3>Login Credentials</h3>
    <div class="cred-row">
      <span class="cred-label">Admin Username</span>
      <span class="cred-val">admin</span>
    </div>
    <div class="cred-row">
      <span class="cred-label">Admin Password</span>
      <span class="cred-val">Admin@123</span>
    </div>
    <div class="cred-row">
      <span class="cred-label">Admin Role</span>
      <span class="role-badge badge-admin">Admin</span>
    </div>
    <div style="margin-top:12px"></div>
    <div class="cred-row">
      <span class="cred-label">Teacher Usernames</span>
      <span class="cred-val">msantos / jdelacruz / rreyes / lvillanueva</span>
    </div>
    <div class="cred-row">
      <span class="cred-label">Teacher Password</span>
      <span class="cred-val">Teacher@123</span>
    </div>
    <div class="cred-row">
      <span class="cred-label">Teacher Role</span>
      <span class="role-badge badge-teacher">Teacher</span>
    </div>
  </div>

  <div class="warn">⚠️ <strong>Important:</strong> Delete this file (setup.php) after logging in for security.</div>

  <a href="index.php" class="btn">→ Go to Login</a>
</div>
</body>
</html>

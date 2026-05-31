<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>GradeSync — Online Grade Management System</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,300&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --navy: #0d1b2a; --navy-mid: #1a2d42; --navy-light: #243b55;
    --teal: #00c9a7; --teal-dark: #00a88c;
    --gold: #f5c842; --white: #ffffff; --text-muted: #8fa3bc;
    --danger: #ff5c5c;
  }
  html, body { height: 100%; font-family: 'DM Sans', sans-serif; background: var(--navy); overflow: hidden; }
  .login-bg {
    position: fixed; inset: 0;
    background: radial-gradient(ellipse at 20% 50%, #1a3a5c 0%, transparent 50%),
                radial-gradient(ellipse at 80% 20%, #0a4a3a 0%, transparent 40%),
                radial-gradient(ellipse at 70% 80%, #1a1a4a 0%, transparent 40%),
                var(--navy);
    z-index: 0;
  }
  .grid-overlay {
    position: fixed; inset: 0; z-index: 1;
    background-image:
      linear-gradient(rgba(0,201,167,0.04) 1px, transparent 1px),
      linear-gradient(90deg, rgba(0,201,167,0.04) 1px, transparent 1px);
    background-size: 60px 60px;
  }
  .floating-orbs { position: fixed; inset: 0; z-index: 1; overflow: hidden; pointer-events: none; }
  .orb { position: absolute; border-radius: 50%; filter: blur(60px); opacity: 0.15; animation: floatOrb 8s ease-in-out infinite; }
  .orb-1 { width: 300px; height: 300px; background: var(--teal); top: -100px; left: -100px; }
  .orb-2 { width: 200px; height: 200px; background: var(--gold); bottom: -80px; right: 100px; animation-delay: 3s; }
  .orb-3 { width: 150px; height: 150px; background: #5c8fff; top: 50%; right: -50px; animation-delay: 5s; }
  @keyframes floatOrb {
    0%, 100% { transform: translateY(0px) scale(1); }
    50% { transform: translateY(-30px) scale(1.05); }
  }
  .login-wrap { position: relative; z-index: 10; display: flex; height: 100vh; align-items: center; justify-content: center; }
  .login-card {
    width: 420px;
    background: rgba(26, 45, 66, 0.8);
    border: 1px solid rgba(0,201,167,0.2);
    border-radius: 24px; padding: 48px 40px;
    backdrop-filter: blur(20px);
    box-shadow: 0 32px 80px rgba(0,0,0,0.5), inset 0 1px 0 rgba(255,255,255,0.05);
    animation: cardSlideIn 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
  }
  @keyframes cardSlideIn {
    from { opacity: 0; transform: translateY(30px) scale(0.95); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
  }
  .logo-area { text-align: center; margin-bottom: 36px; }
  .logo-icon {
    width: 64px; height: 64px;
    background: linear-gradient(135deg, var(--teal), var(--teal-dark));
    border-radius: 18px; display: inline-flex; align-items: center; justify-content: center;
    margin-bottom: 16px; box-shadow: 0 8px 32px rgba(0,201,167,0.3);
  }
  .logo-icon i { color: white; font-size: 28px; }
  .logo-title { font-family: 'DM Serif Display', serif; font-size: 28px; color: var(--white); letter-spacing: -0.5px; }
  .logo-title span { color: var(--teal); }
  .logo-sub { color: var(--text-muted); font-size: 13px; margin-top: 4px; letter-spacing: 0.5px; }
  .form-group { margin-bottom: 20px; }
  .form-label { display: block; font-size: 12px; font-weight: 600; color: var(--text-muted); letter-spacing: 1px; text-transform: uppercase; margin-bottom: 8px; }
  .input-wrap { position: relative; }
  .input-wrap .fi { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 14px; z-index: 1; transition: color 0.2s; pointer-events: none; }
  .form-input {
    width: 100%; padding: 13px 14px 13px 42px;
    background: rgba(255,255,255,0.05); border: 1.5px solid rgba(255,255,255,0.08);
    border-radius: 12px; color: var(--white); font-size: 15px;
    font-family: 'DM Sans', sans-serif; transition: all 0.2s; outline: none;
  }
  .form-input:focus { border-color: var(--teal); background: rgba(0,201,167,0.06); box-shadow: 0 0 0 3px rgba(0,201,167,0.12); }
  .form-input:focus ~ .fi { color: var(--teal); }
  .toggle-pass { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); cursor: pointer; font-size: 14px; transition: color 0.2s; background: none; border: none; }
  .toggle-pass:hover { color: var(--white); }
  .btn-login {
    width: 100%; padding: 14px;
    background: linear-gradient(135deg, var(--teal), var(--teal-dark));
    border: none; border-radius: 12px; color: white; font-size: 15px; font-weight: 600;
    font-family: 'DM Sans', sans-serif; cursor: pointer; margin-top: 8px; transition: all 0.2s;
    box-shadow: 0 4px 20px rgba(0,201,167,0.3); display: flex; align-items: center; justify-content: center; gap: 8px;
  }
  .btn-login:hover { transform: translateY(-1px); box-shadow: 0 8px 28px rgba(0,201,167,0.4); }
  .btn-login:active { transform: translateY(0); }
  .btn-login.loading { opacity: 0.8; pointer-events: none; }
  .alert { padding: 12px 16px; border-radius: 10px; font-size: 13px; margin-bottom: 20px; display: none; align-items: center; gap: 8px; }
  .alert.error  { background: rgba(255,92,92,0.15); border: 1px solid rgba(255,92,92,0.3); color: #ff8f8f; }
  .alert.success{ background: rgba(0,201,167,0.15); border: 1px solid rgba(0,201,167,0.3); color: var(--teal); }
  .alert.show   { display: flex; }
  .demo-creds { margin-top: 24px; padding: 16px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 12px; }
  .demo-title { font-size: 11px; font-weight: 600; color: var(--text-muted); letter-spacing: 1px; text-transform: uppercase; margin-bottom: 10px; }
  .demo-row { display: flex; justify-content: space-between; align-items: center; font-size: 12px; padding: 4px 0; }
  .demo-row span:first-child { color: var(--text-muted); }
  .demo-row span.cred { color: var(--white); font-weight: 500; }
  .demo-row button { background: none; border: none; color: var(--teal); font-size: 11px; cursor: pointer; padding: 2px 8px; border-radius: 4px; font-family: 'DM Sans', sans-serif; }
  .demo-row button:hover { background: rgba(0,201,167,0.1); }
  .footer-note { text-align: center; margin-top: 24px; font-size: 12px; color: var(--text-muted); }
</style>
</head>
<body>
<div class="login-bg"></div>
<div class="grid-overlay"></div>
<div class="floating-orbs">
  <div class="orb orb-1"></div><div class="orb orb-2"></div><div class="orb orb-3"></div>
</div>
<div class="login-wrap">
  <div class="login-card">
    <div class="logo-area">
      <div class="logo-icon"><i class="fas fa-graduation-cap"></i></div>
      <div class="logo-title">Grade<span>Sync</span></div>
      <div class="logo-sub">Online Grade Management System</div>
    </div>
    <div class="alert error" id="alertBox">
      <i class="fas fa-exclamation-circle"></i><span id="alertMsg"></span>
    </div>
    <div class="form-group">
      <label class="form-label">Username or Email</label>
      <div class="input-wrap">
        <input type="text" class="form-input" id="username" placeholder="Enter your username" autocomplete="username">
        <i class="fas fa-user fi"></i>
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Password</label>
      <div class="input-wrap">
        <input type="password" class="form-input" id="password" placeholder="Enter your password" autocomplete="current-password">
        <i class="fas fa-lock fi"></i>
        <button type="button" class="toggle-pass" onclick="togglePass()">
          <i class="fas fa-eye" id="eyeIcon"></i>
        </button>
      </div>
    </div>
    <button class="btn-login" id="loginBtn" onclick="handleLogin()">
      <i class="fas fa-sign-in-alt"></i> Sign In
    </button>
    <div class="demo-creds">
      <div class="demo-title"><i class="fas fa-key" style="margin-right:5px;color:var(--gold)"></i>Demo Credentials</div>
      <div class="demo-row">
        <span><i class="fas fa-shield-alt" style="color:var(--gold);margin-right:5px"></i>Admin</span>
        <span class="cred">admin / Admin@123</span>
        <button onclick="fillCreds('admin','Admin@123')">Use</button>
      </div>
      <div style="font-size:10px;color:var(--text-muted);letter-spacing:0.5px;text-transform:uppercase;margin:8px 0 4px;font-weight:600">Teachers (all use: Teacher@123)</div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:4px">
        <div class="demo-row" style="padding:3px 0"><span class="cred" style="font-size:12px">msantos</span><button onclick="fillCreds('msantos','Teacher@123')" style="font-size:10px;padding:1px 6px">Use</button></div>
        <div class="demo-row" style="padding:3px 0"><span class="cred" style="font-size:12px">jdelacruz</span><button onclick="fillCreds('jdelacruz','Teacher@123')" style="font-size:10px;padding:1px 6px">Use</button></div>
        <div class="demo-row" style="padding:3px 0"><span class="cred" style="font-size:12px">rreyes</span><button onclick="fillCreds('rreyes','Teacher@123')" style="font-size:10px;padding:1px 6px">Use</button></div>
        <div class="demo-row" style="padding:3px 0"><span class="cred" style="font-size:12px">lvillanueva</span><button onclick="fillCreds('lvillanueva','Teacher@123')" style="font-size:10px;padding:1px 6px">Use</button></div>
        <div class="demo-row" style="padding:3px 0"><span class="cred" style="font-size:12px">acabrera</span><button onclick="fillCreds('acabrera','Teacher@123')" style="font-size:10px;padding:1px 6px">Use</button></div>
        <div class="demo-row" style="padding:3px 0"><span class="cred" style="font-size:12px">sdelrosario</span><button onclick="fillCreds('sdelrosario','Teacher@123')" style="font-size:10px;padding:1px 6px">Use</button></div>
      </div>
    </div>
    <div class="footer-note">Developed by &bull; Kurt Alfred Yumang  &bull; (BSIT - A607)</div>
  </div>
</div>
<script>
function togglePass() {
  const p = document.getElementById('password');
  const i = document.getElementById('eyeIcon');
  p.type = p.type === 'password' ? 'text' : 'password';
  i.className = p.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}
function fillCreds(u, p) {
  document.getElementById('username').value = u;
  document.getElementById('password').value = p;
}
function showAlert(msg, type = 'error') {
  const box = document.getElementById('alertBox');
  box.className = `alert ${type} show`;
  document.getElementById('alertMsg').textContent = msg;
}
function handleLogin() {
  const username = document.getElementById('username').value.trim();
  const password = document.getElementById('password').value;
  if (!username || !password) { showAlert('Please enter username and password.'); return; }
  const btn = document.getElementById('loginBtn');
  btn.classList.add('loading');
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing in...';
  const fd = new FormData();
  fd.append('action','login'); fd.append('username',username); fd.append('password',password);
  fetch('auth.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showAlert('Login successful! Redirecting...', 'success');
        setTimeout(() => window.location.href = 'dashboard.php', 800);
      } else {
        showAlert(data.message);
        btn.classList.remove('loading');
        btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Sign In';
      }
    })
    .catch(() => {
      showAlert('Connection error. Please try again.');
      btn.classList.remove('loading');
      btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Sign In';
    });
}
document.addEventListener('keydown', e => { if (e.key === 'Enter') handleLogin(); });
</script>
</body>
</html>

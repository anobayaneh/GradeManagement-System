  </div><!-- end page-content -->
  <div style="text-align:center;padding:10px 0 4px;font-size:11px;color:var(--text-muted);opacity:0.6;letter-spacing:0.3px">
    Developed by <strong style="color:var(--teal)">Kurt Alfred Yumang</strong> &mdash; BSIT A607
  </div>
</main>
</div><!-- end app-layout -->

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Confirm Modal -->
<div class="modal-overlay" id="confirmModal">
  <div class="modal" style="width:420px">
    <div class="modal-header">
      <div class="modal-title" id="confirmTitle">Confirm Action</div>
      <button class="modal-close" onclick="closeConfirm()"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <p id="confirmMsg" style="color:var(--text-main);line-height:1.6"></p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeConfirm()">Cancel</button>
      <button class="btn btn-danger" id="confirmOkBtn" onclick="confirmOk()">Confirm</button>
    </div>
  </div>
</div>

<script>
// === TOAST NOTIFICATIONS ===
function showToast(message, type = 'success', duration = 3500) {
  const container = document.getElementById('toastContainer');
  const icons = { success: 'fa-check-circle', error: 'fa-exclamation-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `<div class="toast-icon"><i class="fas ${icons[type]||'fa-bell'}"></i></div><div>${message}</div>`;
  container.appendChild(toast);
  setTimeout(() => {
    toast.classList.add('hide');
    setTimeout(() => toast.remove(), 300);
  }, duration);
}

// === MODAL UTILITIES ===
function openModal(id) {
  document.getElementById(id).classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeModal(id) {
  document.getElementById(id).classList.remove('open');
  document.body.style.overflow = '';
}
document.querySelectorAll('.modal-overlay').forEach(m => {
  m.addEventListener('click', e => { if (e.target === m) closeModal(m.id); });
});

// === CONFIRM DIALOG ===
let _confirmCallback = null;
function showConfirm(title, msg, callback, btnLabel = 'Delete', btnClass = 'btn-danger') {
  document.getElementById('confirmTitle').textContent = title;
  document.getElementById('confirmMsg').textContent = msg;
  const btn = document.getElementById('confirmOkBtn');
  btn.textContent = btnLabel;
  btn.className = `btn ${btnClass}`;
  _confirmCallback = callback;
  openModal('confirmModal');
}
function closeConfirm() { closeModal('confirmModal'); _confirmCallback = null; }
function confirmOk()    { if (_confirmCallback) _confirmCallback(); closeConfirm(); }

// === SIDEBAR TOGGLE ===
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
}

// === LOGOUT ===
function logout() {
  const fd = new FormData();
  fd.append('action', 'logout');
  fetch('auth.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(d => { window.location.href = d.redirect || 'index.php'; })
    .catch(() => { window.location.href = 'index.php'; });
}

// === GRADE HELPERS ===
function fmtGrade(val) {
  if (val === null || val === undefined || val === '') return '—';
  return parseFloat(val).toFixed(2);
}
function gradeClass(val) {
  if (val === null || val === '') return '';
  return parseFloat(val) >= 75 ? 'text-teal' : 'text-danger';
}

// === FETCH HELPER ===
async function apiFetch(url, options = {}) {
  try {
    const res = await fetch(url, options);
    const data = await res.json();
    return data;
  } catch (e) {
    console.error('API Error:', e);
    return { success: false, message: 'Network error. Please try again.' };
  }
}

// Close modal on Escape
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(m => {
      m.classList.remove('open');
      document.body.style.overflow = '';
    });
  }
});
</script>
<?= $extra_js ?? '' ?>
</body>
</html>

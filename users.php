<?php
$page_title = 'User Management';
$breadcrumb = 'Manage Admin & Teacher Accounts';
require_once 'includes/header.php';
requireAdmin();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px">
  <div class="search-bar">
    <i class="fas fa-search"></i>
    <input type="text" id="searchInput" placeholder="Search users..." oninput="debounceSearch()">
  </div>
  <button class="btn btn-primary" onclick="openUserModal()">
    <i class="fas fa-user-plus"></i> Add User
  </button>
</div>

<div class="table-card">
  <div class="table-header">
    <div class="table-title"><i class="fas fa-users-cog" style="color:var(--teal);margin-right:8px"></i>System Users</div>
    <span id="totalCount" class="text-muted" style="font-size:13px"></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th class="sortable" onclick="sortUsers('full_name')" style="cursor:pointer">Name <span id="usort-full_name" class="sort-icon">↓</span></th>
          <th class="sortable" onclick="sortUsers('username')" style="cursor:pointer">Username <span id="usort-username" class="sort-icon">↕</span></th>
          <th>Email</th>
          <th class="sortable" onclick="sortUsers('role')" style="cursor:pointer">Role <span id="usort-role" class="sort-icon">↕</span></th>
          <th>Status</th>
          <th>Created</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="usersBody">
        <tr class="loading-row"><td colspan="8"><div class="spinner"></div></td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Teacher Subjects Modal -->
<div class="modal-overlay" id="tsModal">
  <div class="modal" style="max-width:700px">
    <div class="modal-header">
      <div class="modal-title" id="tsModalTitle">Subjects Handled</div>
      <button class="modal-close" onclick="closeModal('tsModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body" style="padding:0">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Code</th><th>Subject Name</th><th>School Year / Sem</th><th>Section</th><th>Enrolled</th></tr></thead>
          <tbody id="tsBody"><tr class="loading-row"><td colspan="5"><div class="spinner"></div></td></tr></tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('tsModal')">Close</button>
    </div>
  </div>
</div>

<!-- Add/Edit User Modal -->
<div class="modal-overlay" id="userModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="userModalTitle">Add User</div>
      <button class="modal-close" onclick="closeModal('userModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="userId">
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label required">Full Name</label>
          <input type="text" class="form-input" id="fFullName" placeholder="Full name">
        </div>
        <div class="form-group">
          <label class="form-label required">Username</label>
          <input type="text" class="form-input" id="fUsername" placeholder="Username" autocomplete="off">
        </div>
        <div class="form-group">
          <label class="form-label required">Email</label>
          <input type="email" class="form-input" id="fEmail" placeholder="Email address">
        </div>
        <div class="form-group">
          <label class="form-label">Role</label>
          <select class="form-select" id="fRole">
            <option value="teacher">Teacher</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div class="form-group" id="passwordGroup">
          <label class="form-label required" id="passwordLabel">Password</label>
          <input type="password" class="form-input" id="fPassword" placeholder="Password (min 6 chars)" autocomplete="new-password">
        </div>
        <div class="form-group" id="activeGroup" style="display:none">
          <label class="form-label">Status</label>
          <select class="form-select" id="fActive">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('userModal')">Cancel</button>
      <button class="btn btn-primary" id="saveUserBtn" onclick="saveUser()">
        <i class="fas fa-save"></i> Save User
      </button>
    </div>
  </div>
</div>

<style>
.sort-icon { font-size:11px; color:var(--text-muted); margin-left:4px; }
th.sortable { cursor:pointer; user-select:none; }
th.sortable:hover { background:rgba(255,255,255,0.04); }
@media(max-width:768px){
  table th:nth-child(3),table td:nth-child(3),
  table th:nth-child(7),table td:nth-child(7){ display:none; }
  .search-bar,.btn{ width:100%;box-sizing:border-box; }
  div[style*="justify-content:space-between"]{ flex-direction:column; }
}
@media(max-width:480px){
  table th:nth-child(4),table td:nth-child(4){ display:none; }
}
</style>

<?php
$extra_js = <<<'JS'
<script>
let searchTimer;
let allUsers = [];
let sortCol = 'full_name';
let sortDir = 'asc';

function debounceSearch() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => renderUsers(), 300);
}

async function loadUsers() {
  document.getElementById('usersBody').innerHTML = '<tr class="loading-row"><td colspan="8"><div class="spinner"></div></td></tr>';
  const data = await apiFetch('api/users.php?action=list');
  if (!data.success) { showToast(data.message,'error'); return; }
  allUsers = data.data;
  renderUsers();
}

function sortUsers(col) {
  if (sortCol === col) sortDir = sortDir === 'asc' ? 'desc' : 'asc';
  else { sortCol = col; sortDir = 'asc'; }
  document.querySelectorAll('.sort-icon').forEach(el => el.textContent = '↕');
  const icon = document.getElementById('usort-' + col);
  if (icon) icon.textContent = sortDir === 'asc' ? '↑' : '↓';
  renderUsers();
}

function renderUsers() {
  const search = document.getElementById('searchInput').value.toLowerCase();
  let filtered = allUsers.filter(u =>
    u.full_name.toLowerCase().includes(search) ||
    u.username.toLowerCase().includes(search) ||
    u.email.toLowerCase().includes(search)
  );
  filtered.sort((a, b) => {
    let av = String(a[sortCol] ?? '').toLowerCase();
    let bv = String(b[sortCol] ?? '').toLowerCase();
    return sortDir === 'asc' ? av.localeCompare(bv) : bv.localeCompare(av);
  });

  document.getElementById('totalCount').textContent = `${filtered.length} user(s)`;
  const tbody = document.getElementById('usersBody');
  if (!filtered.length) {
    tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i class="fas fa-users-cog"></i><p>No users found</p></div></td></tr>';
    return;
  }
  tbody.innerHTML = filtered.map((u, i) => {
    const d = new Date(u.created_at);
    const date = d.toLocaleDateString('en-PH',{year:'numeric',month:'short',day:'numeric'});
    return `<tr>
      <td class="text-muted" style="font-size:12px">${i+1}</td>
      <td><div class="fw-600">${u.full_name}</div></td>
      <td><span class="text-teal fw-600" style="font-size:13px">${u.username}</span></td>
      <td class="text-muted" style="font-size:13px">${u.email}</td>
      <td><span class="badge ${u.role==='admin'?'badge-gold':'badge-info'}">${u.role==='admin'?'<i class="fas fa-shield-alt"></i> Admin':'<i class="fas fa-chalkboard-teacher"></i> Teacher'}</span></td>
      <td><span class="badge ${u.is_active?'badge-success':'badge-danger'}">${u.is_active?'Active':'Inactive'}</span></td>
      <td class="text-muted" style="font-size:12px">${date}</td>
      <td>
        <div style="display:flex;gap:6px">
          <button class="btn btn-sm btn-secondary btn-icon" onclick="editUser(${u.id})" title="Edit"><i class="fas fa-edit"></i></button>
          ${u.role==="teacher" ? `<button class="btn btn-sm btn-secondary btn-icon" onclick="viewTeacherSubjects(${u.id},'${u.full_name.replace(/'/g,String.fromCharCode(92)+String.fromCharCode(39))}')" title="Subjects Handled" style="color:var(--teal)"><i class="fas fa-book-open"></i></button>` : ''}
          <button class="btn btn-sm btn-danger btn-icon" onclick="deleteUser(${u.id},'${u.full_name.replace(/'/g,String.fromCharCode(92)+String.fromCharCode(39))}')" title="Deactivate"><i class="fas fa-user-slash"></i></button>
        </div>
      </td>
    </tr>`;
  }).join('');
}

function openUserModal() {
  document.getElementById('userId').value = '';
  document.getElementById('fFullName').value = '';
  document.getElementById('fUsername').value = '';
  document.getElementById('fUsername').disabled = false;
  document.getElementById('fEmail').value = '';
  document.getElementById('fRole').value = 'teacher';
  document.getElementById('fPassword').value = '';
  document.getElementById('passwordLabel').textContent = 'Password *';
  document.getElementById('activeGroup').style.display = 'none';
  document.getElementById('passwordGroup').style.display = '';
  document.getElementById('userModalTitle').textContent = 'Add User';
  openModal('userModal');
}

function editUser(id) {
  // Convert id to number for strict comparison
  const u = allUsers.find(u => parseInt(u.id) === parseInt(id));
  if (!u) { showToast('User not found.', 'error'); return; }
  document.getElementById('userId').value   = u.id;
  document.getElementById('fFullName').value= u.full_name;
  document.getElementById('fUsername').value= u.username;
  document.getElementById('fUsername').disabled = true;
  document.getElementById('fEmail').value   = u.email;
  document.getElementById('fRole').value    = u.role;
  document.getElementById('fPassword').value= '';
  document.getElementById('passwordLabel').textContent = 'New Password (leave blank to keep)';
  document.getElementById('activeGroup').style.display = '';
  document.getElementById('fActive').value  = u.is_active;
  document.getElementById('userModalTitle').textContent = 'Edit User';
  openModal('userModal');
}

async function saveUser() {
  const id  = document.getElementById('userId').value;
  const btn = document.getElementById('saveUserBtn');
  const fd  = new FormData();

  const fullName = document.getElementById('fFullName').value.trim();
  const email    = document.getElementById('fEmail').value.trim();
  if (!fullName || !email) { showToast('Full name and email are required.', 'error'); return; }

  fd.append('action', id ? 'update' : 'create');
  if (id) {
    fd.append('id',        id);
    fd.append('is_active', document.getElementById('fActive').value);
    const pw = document.getElementById('fPassword').value;
    if (pw) fd.append('new_password', pw);
  } else {
    const pw = document.getElementById('fPassword').value;
    if (!pw || pw.length < 6) { showToast('Password must be at least 6 characters.', 'error'); return; }
    fd.append('password',  pw);
  }
  fd.append('full_name', fullName);
  fd.append('username',  document.getElementById('fUsername').value.trim());
  fd.append('email',     email);
  fd.append('role',      document.getElementById('fRole').value);

  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
  const data = await apiFetch('api/users.php', { method:'POST', body:fd });
  btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Save User';

  if (data.success) { showToast(data.message,'success'); closeModal('userModal'); loadUsers(); }
  else showToast(data.message,'error');
}

function deleteUser(id, name) {
  showConfirm('Deactivate User', `Deactivate user "${name}"? They won't be able to log in.`, async () => {
    const fd = new FormData();
    fd.append('action','delete'); fd.append('id', id);
    const data = await apiFetch('api/users.php', { method:'POST', body:fd });
    showToast(data.message, data.success?'success':'error');
    if (data.success) loadUsers();
  });
}

loadUsers();

async function viewTeacherSubjects(id, name) {
  document.getElementById('tsModalTitle').textContent = name + ' — Subjects Handled';
  document.getElementById('tsBody').innerHTML = '<tr class="loading-row"><td colspan="5"><div class="spinner"></div></td></tr>';
  openModal('tsModal');
  const data = await apiFetch(`api/grades.php?action=teacher_subjects&teacher_id=${id}`);
  const tbody = document.getElementById('tsBody');
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:24px;color:var(--text-muted)">No subjects assigned to this teacher.</td></tr>';
    return;
  }
  tbody.innerHTML = data.data.map(s => `<tr>
    <td><span class="fw-600">${s.subject_code}</span></td>
    <td>${s.subject_name}</td>
    <td class="text-muted">${s.year_label} — ${s.semester}</td>
    <td class="text-muted">${s.sample_section||'—'}</td>
    <td style="text-align:center"><span class="badge badge-info">${s.enrolled_count} students</span></td>
  </tr>`).join('');
}
</script>
JS;
require_once 'includes/footer.php';
?>

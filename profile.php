<?php
$page_title = 'My Profile';
$breadcrumb = 'Account Settings';
require_once 'includes/header.php';
?>

<div style="display:grid;grid-template-columns:340px 1fr;gap:24px" class="profile-grid">
  <!-- Profile Card -->
  <div class="table-card" style="height:fit-content">
    <div style="text-align:center;padding:32px 20px">
      <div id="profileAvatarWrap" style="position:relative;display:inline-block;margin-bottom:20px">
        <div id="profileAvatarCircle" style="width:90px;height:90px;background:linear-gradient(135deg,var(--teal),var(--teal-dark));border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:32px;font-weight:700;color:white;box-shadow:0 8px 24px rgba(0,201,167,0.3);overflow:hidden">
          <?php if ($_SESSION['profile_image']): ?>
            <img src="<?= htmlspecialchars($_SESSION['profile_image']) ?>" style="width:90px;height:90px;object-fit:cover;border-radius:50%">
          <?php else: ?>
            <?= strtoupper(substr($_SESSION['full_name'],0,1)) ?>
          <?php endif; ?>
        </div>
        <label for="photoUpload" title="Change profile photo" style="position:absolute;bottom:0;right:0;background:var(--teal);border-radius:50%;width:26px;height:26px;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 2px 6px rgba(0,0,0,0.4)">
          <i class="fas fa-camera" style="font-size:11px;color:white"></i>
        </label>
        <input type="file" id="photoUpload" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none" onchange="uploadProfilePhoto(this)">
        <button id="removePhotoBtn" onclick="removeProfilePhoto()" title="Remove profile photo" style="display:<?= $_SESSION['profile_image'] ? 'flex' : 'none' ?>;position:absolute;top:0;right:0;background:var(--danger);border:none;border-radius:50%;width:22px;height:22px;cursor:pointer;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(0,0,0,0.4);padding:0">
          <i class="fas fa-times" style="font-size:9px;color:white"></i>
        </button>
      </div>
      <div style="font-size:20px;font-weight:700;color:var(--white);margin-bottom:6px"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
      <div><span class="badge <?= isAdmin() ? 'badge-gold' : 'badge-info' ?>" style="font-size:13px;padding:5px 14px">
        <?= isAdmin() ? '<i class="fas fa-shield-alt"></i> Admin' : '<i class="fas fa-chalkboard-teacher"></i> Teacher' ?>
      </span></div>
      <div class="text-muted" style="margin-top:12px;font-size:13px"><i class="fas fa-envelope" style="margin-right:6px"></i><?= htmlspecialchars($_SESSION['email']) ?></div>
      <div class="text-muted" style="margin-top:6px;font-size:13px"><i class="fas fa-user" style="margin-right:6px"></i>@<?= htmlspecialchars($_SESSION['username']) ?></div>
    </div>
    <div style="border-top:1px solid var(--border);padding:16px 20px">
      <div id="profileLoaded"></div>
    </div>
  </div>

  <!-- Right Side -->
  <div style="display:flex;flex-direction:column;gap:20px">
    <!-- Account Info -->
    <div class="table-card">
      <div class="table-header">
        <div class="table-title"><i class="fas fa-user-edit" style="color:var(--teal);margin-right:8px"></i>Account Information</div>
        <button class="btn btn-sm btn-secondary" onclick="toggleEdit()" id="editBtn"><i class="fas fa-edit"></i> Edit</button>
      </div>
      <div style="padding:20px">
        <div class="form-grid" id="profileForm" style="pointer-events:none;opacity:0.7">
          <div class="form-group">
            <label class="form-label">Full Name</label>
            <input type="text" class="form-input" id="pFullName" value="<?= htmlspecialchars($_SESSION['full_name']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" class="form-input" id="pEmail" value="<?= htmlspecialchars($_SESSION['email']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Username</label>
            <input type="text" class="form-input" id="pUsername" value="<?= htmlspecialchars($_SESSION['username']) ?>" disabled style="opacity:0.5">
          </div>
          <div class="form-group">
            <label class="form-label">Role</label>
            <input type="text" class="form-input" value="<?= htmlspecialchars(ucfirst($_SESSION['role'])) ?>" disabled style="opacity:0.5">
          </div>
        </div>
        <div id="saveProfileArea" style="display:none;margin-top:8px">
          <button class="btn btn-primary" onclick="saveProfile()"><i class="fas fa-save"></i> Save Changes</button>
          <button class="btn btn-secondary" onclick="cancelEdit()" style="margin-left:8px">Cancel</button>
        </div>
      </div>
    </div>

    <!-- Change Password -->
    <div class="table-card">
      <div class="table-header">
        <div class="table-title"><i class="fas fa-key" style="color:var(--gold);margin-right:8px"></i>Change Password</div>
      </div>
      <div style="padding:20px">
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Current Password</label>
            <input type="password" class="form-input" id="curPw" placeholder="Current password">
          </div>
          <div class="form-group">
            <label class="form-label">New Password</label>
            <input type="password" class="form-input" id="newPw" placeholder="New password (min 6 chars)">
          </div>
          <div class="form-group">
            <label class="form-label">Confirm New Password</label>
            <input type="password" class="form-input" id="conPw" placeholder="Confirm new password">
          </div>
        </div>
        <button class="btn btn-primary" onclick="changePassword()" style="margin-top:8px">
          <i class="fas fa-lock"></i> Update Password
        </button>
      </div>
    </div>
  </div>
</div>

<style>
@media (max-width:900px) { .profile-grid { grid-template-columns: 1fr !important; } }
</style>

<?php
$extra_js = <<<'JS'
<script>
let editMode = false;

async function loadProfile() {
  const data = await apiFetch('api/users.php?action=profile');
  if (data.success && data.data) {
    const d = new Date(data.data.created_at);
    const since = d.toLocaleDateString('en-PH',{year:'numeric',month:'long',day:'numeric'});
    document.getElementById('profileLoaded').innerHTML = `
      <div style="font-size:12px;color:var(--text-muted);text-align:center">
        Member since ${since}
      </div>`;
    // Load profile photo if exists
    if (data.data.profile_image) {
      renderProfileAvatar(data.data.profile_image);
    }  }
}

function renderProfileAvatar(imgSrc) {
  const circle = document.getElementById('profileAvatarCircle');
  const removeBtn = document.getElementById('removePhotoBtn');
  if (!circle) return;
  if (imgSrc) {
    circle.innerHTML = `<img src="${imgSrc}" style="width:90px;height:90px;object-fit:cover;border-radius:50%">`;
    if (removeBtn) removeBtn.style.display = 'flex';
  } else {
    circle.innerHTML = `<?= strtoupper(substr($_SESSION['full_name'],0,1)) ?>`;
    if (removeBtn) removeBtn.style.display = 'none';
  }
  // Also update topbar button
  const topBtn = document.querySelector('.topbar-btn[title="Profile"]');
  if (topBtn) {
    if (imgSrc) topBtn.innerHTML = `<img src="${imgSrc}" style="width:28px;height:28px;object-fit:cover;border-radius:50%">`;
    else topBtn.innerHTML = `<i class="fas fa-user"></i>`;
  }
  // Update sidebar avatar
  const sideAvatar = document.querySelector('.avatar-sm');
  if (sideAvatar) {
    if (imgSrc) sideAvatar.innerHTML = `<img src="${imgSrc}" style="width:100%;height:100%;object-fit:cover;border-radius:50%">`;
    else sideAvatar.innerHTML = `<?= strtoupper(substr($_SESSION['full_name'],0,1)) ?>`;
  }
}

async function removeProfilePhoto() {
  if (!confirm('Remove your profile photo?')) return;
  const fd = new FormData();
  fd.append('action', 'remove_profile_photo');
  showToast('Removing photo...', 'info');
  const data = await apiFetch('api/users.php', { method: 'POST', body: fd });
  if (data.success) {
    showToast('Profile photo removed.', 'success');
    renderProfileAvatar(null);
  } else {
    showToast(data.message || 'Failed to remove photo.', 'error');
  }
}

async function uploadProfilePhoto(input) {
  if (!input.files || !input.files[0]) return;
  const file = input.files[0];
  if (file.size > 2 * 1024 * 1024) { showToast('Image must be under 2MB.', 'error'); return; }

  const fd = new FormData();
  fd.append('action', 'upload_profile_photo');
  fd.append('photo', file);
  showToast('Uploading photo...', 'info');
  const data = await apiFetch('api/users.php', { method: 'POST', body: fd });
  if (data.success) {
    showToast('Profile photo updated!', 'success');
    renderProfileAvatar(data.photo_url);
  } else {
    showToast(data.message || 'Upload failed.', 'error');
  }
}

function toggleEdit() {
  editMode = !editMode;
  const form = document.getElementById('profileForm');
  const saveArea = document.getElementById('saveProfileArea');
  form.style.pointerEvents = editMode ? 'auto' : 'none';
  form.style.opacity = editMode ? '1' : '0.7';
  saveArea.style.display = editMode ? '' : 'none';
  document.getElementById('editBtn').innerHTML = editMode ? '<i class="fas fa-times"></i> Cancel' : '<i class="fas fa-edit"></i> Edit';
}

function cancelEdit() {
  editMode = false;
  document.getElementById('profileForm').style.pointerEvents = 'none';
  document.getElementById('profileForm').style.opacity = '0.7';
  document.getElementById('saveProfileArea').style.display = 'none';
  document.getElementById('editBtn').innerHTML = '<i class="fas fa-edit"></i> Edit';
}

async function saveProfile() {
  const fd = new FormData();
  fd.append('action','update_profile');
  fd.append('full_name', document.getElementById('pFullName').value);
  fd.append('email',     document.getElementById('pEmail').value);
  const data = await apiFetch('api/users.php', { method:'POST', body:fd });
  if (data.success) { showToast(data.message,'success'); cancelEdit(); }
  else showToast(data.message,'error');
}

async function changePassword() {
  const cur = document.getElementById('curPw').value;
  const nw  = document.getElementById('newPw').value;
  const con = document.getElementById('conPw').value;
  if (!cur||!nw||!con) { showToast('All password fields are required.','warning'); return; }
  if (nw !== con) { showToast('New passwords do not match.','error'); return; }
  if (nw.length < 6) { showToast('Password must be at least 6 characters.','error'); return; }
  const fd = new FormData();
  fd.append('action','change_password');
  fd.append('current_password', cur);
  fd.append('new_password', nw);
  fd.append('confirm_password', con);
  const data = await apiFetch('auth.php', { method:'POST', body:fd });
  if (data.success) {
    showToast(data.message,'success');
    document.getElementById('curPw').value = '';
    document.getElementById('newPw').value  = '';
    document.getElementById('conPw').value  = '';
  } else {
    showToast(data.message,'error');
  }
}

loadProfile();
</script>
JS;
require_once 'includes/footer.php';
?>

<?php
$page_title = 'Settings';
$breadcrumb = 'System Configuration';
require_once 'includes/header.php';
requireAdmin();
?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px" class="settings-grid">
  <!-- School Years -->
  <div class="table-card">
    <div class="table-header">
      <div class="table-title"><i class="fas fa-calendar-alt" style="color:var(--teal);margin-right:8px"></i>School Years</div>
      <button class="btn btn-sm btn-primary" onclick="openSYModal()"><i class="fas fa-plus"></i> Add</button>
    </div>
    <div id="syList"><div style="padding:20px;text-align:center"><div class="spinner"></div></div></div>
  </div>

  <!-- System Info -->
  <div class="table-card" style="height:fit-content">
    <div class="table-header">
      <div class="table-title"><i class="fas fa-info-circle" style="color:var(--blue);margin-right:8px"></i>System Information</div>
      <button class="btn btn-sm btn-secondary" onclick="openSettingsModal()"><i class="fas fa-edit"></i> Edit</button>
    </div>
    <div style="padding:20px">
      <div style="display:flex;flex-direction:column;gap:16px">
        <div style="display:flex;justify-content:space-between;padding:12px;background:rgba(255,255,255,0.03);border-radius:8px">
          <span class="text-muted">System</span><span class="fw-600">GradeSync v1.0</span>
        </div>
        <div style="display:flex;justify-content:space-between;padding:12px;background:rgba(255,255,255,0.03);border-radius:8px">
          <span class="text-muted">Passing Grade</span><span class="fw-600 text-teal" id="displayPassingGrade">75.00</span>
        </div>
        <div style="display:flex;justify-content:space-between;padding:12px;background:rgba(255,255,255,0.03);border-radius:8px">
          <span class="text-muted">Grade Formula</span><span class="fw-600">Average of Components</span>
        </div>
        <div style="display:flex;justify-content:space-between;padding:12px;background:rgba(255,255,255,0.03);border-radius:8px">
          <span class="text-muted">Components</span><span class="fw-600">Prelim, Midterm, Pre-Final, Final</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Activity Logs -->
  <div class="table-card" style="grid-column:1/-1">
    <div class="table-header">
      <div class="table-title"><i class="fas fa-history" style="color:var(--gold);margin-right:8px"></i>Activity Logs</div>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>User</th><th>Action</th><th>Description</th><th>IP</th><th>Time</th></tr></thead>
        <tbody id="logsBody"><tr class="loading-row"><td colspan="5"><div class="spinner"></div></td></tr></tbody>
      </table>
    </div>
  </div>
</div>

<!-- School Year Modal (Add) -->
<div class="modal-overlay" id="syModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="syModalTitle">Add School Year</div>
      <button class="modal-close" onclick="closeModal('syModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label required">Year Label</label>
        <input type="text" class="form-input" id="syYear" placeholder="e.g. 2025-2026">
      </div>
      <div class="form-group">
        <label class="form-label required">Semester</label>
        <select class="form-select" id="sySemester">
          <option>1st Semester</option>
          <option>2nd Semester</option>
          <option>Summer</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Set as Active?</label>
        <select class="form-select" id="syActive">
          <option value="0">No</option>
          <option value="1">Yes (deactivates current)</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('syModal')">Cancel</button>
      <button class="btn btn-primary" onclick="saveSY()"><i class="fas fa-save"></i> Save</button>
    </div>
  </div>
</div>

<!-- System Settings Modal -->
<div class="modal-overlay" id="settingsModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Edit System Settings</div>
      <button class="modal-close" onclick="closeModal('settingsModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label required">Passing Grade</label>
        <input type="number" class="form-input" id="fPassingGrade" value="75" min="50" max="100" step="0.01" placeholder="e.g. 75">
        <div class="text-muted" style="font-size:12px;margin-top:6px">
          <i class="fas fa-info-circle"></i> Changing this will automatically recompute all existing grades and remarks.
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('settingsModal')">Cancel</button>
      <button class="btn btn-primary" id="saveSettingsBtn" onclick="saveSettings()"><i class="fas fa-save"></i> Save & Recompute</button>
    </div>
  </div>
</div>

<style>
@media (max-width:900px) { .settings-grid { grid-template-columns: 1fr !important; } }
.sy-row { display:flex; justify-content:space-between; align-items:center; padding:14px 20px; border-bottom:1px solid var(--border); flex-wrap:wrap; gap:10px; }
.sy-row:last-child { border-bottom:none; }
.sy-row > div:first-child { flex:1; min-width:160px; }
.sy-row > div:last-child { flex-shrink:0; }
@media(max-width:600px){ .sy-row { flex-direction:column; align-items:flex-start; } .sy-row > div:last-child { width:100%; } }
</style>

<?php
$extra_js = <<<'JS'
<script>
async function loadSchoolYears() {
  const data = await apiFetch('api/users.php?action=school_years');
  const list = document.getElementById('syList');
  if (!data.success || !data.data.length) {
    list.innerHTML = '<div style="padding:20px;text-align:center;color:var(--text-muted)">No school years added yet.</div>';
    return;
  }
  list.innerHTML = data.data.map(sy => `
    <div class="sy-row">
      <div>
        <div class="fw-600">${sy.year_label} <span class="text-muted">—</span> ${sy.semester}</div>
        <div class="text-muted" style="font-size:11px;margin-top:2px">
          ${sy.is_active ? '✓ Currently active — shown in header &amp; grade entry defaults' : 'Inactive — data is still accessible when selected'}
        </div>
      </div>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <span class="badge ${sy.is_active?'badge-success':'badge-muted'} sy-badge" data-id="${sy.id}"><i class="fas fa-circle" style="font-size:7px;margin-right:3px"></i>${sy.is_active?'Active':'Inactive'}</span>
        ${!sy.is_active
          ? `<button class="btn btn-sm btn-primary" onclick="setActiveSY(${sy.id})" title="Set as active school year" style="font-size:11px"><i class="fas fa-toggle-off"></i> Set Active</button>`
          : `<button class="btn btn-sm btn-secondary" onclick="deactivateSY(${sy.id})" style="color:var(--warning);border-color:rgba(255,159,67,0.3);font-size:11px" title="Set to inactive"><i class="fas fa-toggle-on" style="color:var(--warning)"></i> Set Inactive</button>`
        }
        <button class="btn btn-sm btn-secondary btn-icon" onclick="editSY(${sy.id},'${sy.year_label}','${sy.semester}',${sy.is_active})" title="Edit"><i class="fas fa-edit"></i></button>
      </div>
    </div>`).join('');
}

async function loadSettings() {
  const data = await apiFetch('api/users.php?action=get_settings');
  if (data.success) {
    document.getElementById('displayPassingGrade').textContent = parseFloat(data.data.passing_grade).toFixed(2);
    document.getElementById('fPassingGrade').value = parseFloat(data.data.passing_grade).toFixed(2);
  }
}

async function loadLogs() {
  const data = await apiFetch('api/users.php?action=activity_logs');
  const tbody = document.getElementById('logsBody');
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:24px;color:var(--text-muted)">No activity logs yet.</td></tr>';
    return;
  }
  const actionColors = { LOGIN:'var(--teal)', LOGOUT:'var(--text-muted)', ADD_STUDENT:'var(--blue)', UPDATE_STUDENT:'var(--gold)', DELETE_STUDENT:'var(--danger)', SAVE_GRADE:'var(--purple)', BULK_SAVE_GRADES:'var(--purple)', ADD_USER:'var(--blue)', DELETE_USER:'var(--danger)', CHANGE_PASSWORD:'var(--warning)', UPDATE_SETTINGS:'var(--gold)', ENROLL_STUDENT:'var(--blue)' };
  tbody.innerHTML = data.data.map(a => {
    const d   = new Date(a.created_at);
    const t   = d.toLocaleString('en-PH',{month:'short',day:'numeric',year:'numeric',hour:'2-digit',minute:'2-digit'});
    const col = actionColors[a.action] || 'var(--text-muted)';
    return `<tr>
      <td class="fw-600" style="font-size:13px">${a.full_name||'System'}</td>
      <td><span style="color:${col};font-size:12px;font-weight:600">${a.action.replace(/_/g,' ')}</span></td>
      <td class="text-muted" style="font-size:12px">${a.description||'—'}</td>
      <td class="text-muted" style="font-size:12px">${a.ip_address||'—'}</td>
      <td class="text-muted" style="font-size:12px">${t}</td>
    </tr>`;
  }).join('');
}

function openSYModal() {
  document.getElementById('syYear').value = '';
  document.getElementById('sySemester').value = '1st Semester';
  document.getElementById('syActive').value = '0';
  document.getElementById('syModalTitle').textContent = 'Add School Year';
  openModal('syModal');
}

// Edit school year - reuse add modal
let editingSYId = null;
function editSY(id, yearLabel, semester, isActive) {
  editingSYId = id;
  document.getElementById('syYear').value = yearLabel;
  document.getElementById('sySemester').value = semester;
  document.getElementById('syActive').value = isActive ? '1' : '0';
  document.getElementById('syModalTitle').textContent = 'Edit School Year';
  openModal('syModal');
}

async function saveSY() {
  const yearLabel = document.getElementById('syYear').value.trim();
  const semester  = document.getElementById('sySemester').value;
  const isActive  = document.getElementById('syActive').value;

  if (!yearLabel) { showToast('Year label is required.', 'error'); return; }

  const fd = new FormData();

  if (editingSYId) {
    // Update existing school year
    fd.append('action', 'update_school_year');
    fd.append('id', editingSYId);
    fd.append('year_label', yearLabel);
    fd.append('semester', semester);
    fd.append('is_active', isActive);
    const data = await apiFetch('api/users.php', { method:'POST', body:fd });
    showToast(data.message || 'Updated!', data.success ? 'success' : 'error');
    if (data.success) { closeModal('syModal'); editingSYId = null; loadSchoolYears(); }
  } else {
    fd.append('action', 'create_school_year');
    fd.append('year_label', yearLabel);
    fd.append('semester',   semester);
    fd.append('is_active',  isActive);
    const data = await apiFetch('api/users.php', { method:'POST', body:fd });
    if (data.success) { showToast(data.message,'success'); closeModal('syModal'); editingSYId = null; loadSchoolYears(); }
    else showToast(data.message,'error');
  }
}

async function setActiveSY(id) {
  const fd = new FormData();
  fd.append('action','set_active_sy'); fd.append('id', id);
  const data = await apiFetch('api/users.php', { method:'POST', body:fd });
  showToast(data.message, data.success?'success':'error');
  if (data.success) {
    if (data.label) {
      const badge = document.querySelector('.school-year-badge');
      if (badge) badge.innerHTML = `<i class="fas fa-calendar-alt" style="margin-right:6px"></i>${data.label}`;
    }
    await loadSchoolYears();
  }
}

async function deactivateSY(id) {
  if (!confirm('Set this school year to Inactive? The header will show "No Active School Year" until another is activated.')) return;
  const fd = new FormData();
  fd.append('action','deactivate_sy'); fd.append('id', id);
  const data = await apiFetch('api/users.php', { method:'POST', body:fd });
  showToast(data.message, data.success?'success':'error');
  if (data.success) {
    // Update header badge
    const badge = document.querySelector('.school-year-badge');
    if (badge) badge.innerHTML = `<i class="fas fa-calendar-alt" style="margin-right:6px"></i>No Active School Year`;
    await loadSchoolYears();
  }
}

function openSettingsModal() {
  openModal('settingsModal');
}

async function saveSettings() {
  const pg  = document.getElementById('fPassingGrade').value;
  const btn = document.getElementById('saveSettingsBtn');
  if (!pg || parseFloat(pg) < 50 || parseFloat(pg) > 100) {
    showToast('Passing grade must be between 50 and 100.', 'error');
    return;
  }

  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

  const fd = new FormData();
  fd.append('action', 'update_settings');
  fd.append('passing_grade', pg);
  const data = await apiFetch('api/users.php', { method:'POST', body:fd });

  btn.disabled = false;
  btn.innerHTML = '<i class="fas fa-save"></i> Save & Recompute';

  if (data.success) {
    showToast(data.message, 'success');
    closeModal('settingsModal');
    document.getElementById('displayPassingGrade').textContent = parseFloat(pg).toFixed(2);
    loadLogs();
  } else {
    showToast(data.message, 'error');
  }
}

loadSchoolYears();
loadSettings();
loadLogs();
</script>
JS;
require_once 'includes/footer.php';
?>

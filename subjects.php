<?php
$page_title = 'Subjects';
$breadcrumb = 'Subject Management';
require_once 'includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px">
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <div class="search-bar">
      <i class="fas fa-search"></i>
      <input type="text" id="searchInput" placeholder="Search subjects..." oninput="debounceSearch()">
    </div>
    <select class="filter-select" id="syFilter" onchange="loadSubjects()" style="min-width:200px">
      <option value="">All School Years</option>
    </select>
  </div>
  <?php if (isAdmin()): ?>
  <button class="btn btn-primary" onclick="openSubjectModal()">
    <i class="fas fa-plus"></i> Add Subject
  </button>
  <?php endif; ?>
</div>

<div class="table-card">
  <div class="table-header">
    <div class="table-title"><i class="fas fa-book-open" style="color:var(--teal);margin-right:8px"></i>Subject List</div>
    <span id="totalCount" class="text-muted" style="font-size:13px"></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th class="sortable" onclick="sortTable('subject_code')" style="cursor:pointer">Code <span id="sort-subject_code" class="sort-icon">↕</span></th>
          <th class="sortable" onclick="sortTable('subject_name')" style="cursor:pointer">Subject Name <span id="sort-subject_name" class="sort-icon">↕</span></th>
          <th>Units</th>
          <th class="sortable" onclick="sortTable('teacher_name')" style="cursor:pointer">Teacher <span id="sort-teacher_name" class="sort-icon">↕</span></th>
          <th>School Year</th>
          <th class="sortable" onclick="sortTable('enrolled_count')" style="cursor:pointer">Students <span id="sort-enrolled_count" class="sort-icon">↕</span></th>
          <th>Status</th>
          <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
        </tr>
      </thead>
      <tbody id="subjectsBody">
        <tr class="loading-row"><td colspan="9"><div class="spinner"></div></td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="subjectModal">
  <div class="modal modal-lg">
    <div class="modal-header">
      <div class="modal-title" id="subjectModalTitle">Add Subject</div>
      <button class="modal-close" onclick="closeModal('subjectModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="subjectId">
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label required">Subject Code</label>
          <input type="text" class="form-input" id="fCode" placeholder="e.g. CS101">
        </div>
        <div class="form-group">
          <label class="form-label required">Subject Name</label>
          <input type="text" class="form-input" id="fName" placeholder="e.g. Introduction to Computing">
        </div>
        <div class="form-group">
          <label class="form-label">Units</label>
          <input type="number" class="form-input" id="fUnits" value="3" min="1" max="6">
        </div>
        <div class="form-group">
          <label class="form-label">Assign Teacher</label>
          <select class="form-select" id="fTeacher">
            <option value="">-- Unassigned --</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">School Year</label>
          <select class="form-select" id="fSchoolYear">
            <option value="">-- Select --</option>
          </select>
        </div>
        <div class="form-group" id="fStatusGroup" style="display:none">
          <label class="form-label">Status</label>
          <select class="form-select" id="fIsActive">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
        <div class="form-group full-col">
          <label class="form-label">Description</label>
          <textarea class="form-textarea" id="fDesc" placeholder="Subject description (optional)"></textarea>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('subjectModal')">Cancel</button>
      <button class="btn btn-primary" id="saveSubjectBtn" onclick="saveSubject()">
        <i class="fas fa-save"></i> Save Subject
      </button>
    </div>
  </div>
</div>

<!-- Enroll Students Modal (Admin only) -->
<?php if (isAdmin()): ?>
<div class="modal-overlay" id="enrollModal">
  <div class="modal modal-lg">
    <div class="modal-header">
      <div class="modal-title" id="enrollModalTitle">Enroll Students</div>
      <button class="modal-close" onclick="closeModal('enrollModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <div id="enrollSubjectInfo" style="background:rgba(20,184,166,0.08);border:1px solid rgba(20,184,166,0.2);border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:13px;color:var(--teal)"></div>
      <div class="form-group">
        <label class="form-label">Search Student to Enroll</label>
        <div class="search-bar" style="width:100%;margin-bottom:12px">
          <i class="fas fa-search"></i>
          <input type="text" id="enrollStudentSearch" placeholder="Type name or student ID..." oninput="searchStudentsToEnroll()">
        </div>
        <div id="enrollStudentResults" style="max-height:200px;overflow-y:auto;margin-bottom:16px"></div>
      </div>
      <div>
        <label class="form-label" style="margin-bottom:8px">Currently Enrolled Students</label>
        <div id="enrolledList" style="max-height:200px;overflow-y:auto"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('enrollModal')">Close</button>
    </div>
  </div>
</div>
<?php endif; ?>

<style>
.sort-icon { font-size:11px; color:var(--text-muted); margin-left:4px; }
.sortable:hover { background:rgba(255,255,255,0.04); }
@media(max-width:768px){
  table th:nth-child(5),table td:nth-child(5){ display:none; }
  div[style*="justify-content:space-between"]{ flex-direction:column;align-items:stretch; }
  div[style*="display:flex"][style*="gap:10px"]{ flex-direction:column; }
  .filter-select,.search-bar,.btn{ width:100%!important;min-width:unset!important;box-sizing:border-box; }
}
@media(max-width:480px){
  table th:nth-child(4),table td:nth-child(4){ display:none; }
}
</style>

<?php
$isAdmin_js = isAdmin() ? 'true' : 'false';
$extra_head = '<script>window._isAdmin=' . $isAdmin_js . ';</script>';
$extra_js = <<<'JS'
<script>
let searchTimer;
let subjectsData = [];
let sortCol = 'subject_name';
let sortDir = 'asc';

function debounceSearch() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadSubjects(), 350);
}

async function loadSchoolYears() {
  const data = await apiFetch('api/users.php?action=school_years');
  const sel1 = document.getElementById('syFilter');
  const sel2 = document.getElementById('fSchoolYear');
  let defaultId = '';
  if (data.success && data.data.length > 0) {
    // Priority: 2025-2026 2nd Semester > active SY > most recent
    const target2526 = data.data.find(sy => sy.year_label === '2025-2026' && sy.semester === '2nd Semester');
    const activeSY = data.data.find(sy => sy.is_active);
    const sorted = [...data.data].sort((a, b) => b.id - a.id);
    defaultId = (target2526 ? target2526.id : (activeSY ? activeSY.id : (sorted[0]?.id || '')));

    // sel1: filter dropdown — has "All School Years" first, then each SY+semester
    data.data.forEach(sy => {
      const statusTag = sy.is_active ? ' ✓ Active' : '';
      const label = `${sy.year_label} — ${sy.semester}${statusTag}`;
      const opt1 = document.createElement('option');
      opt1.value = sy.id; opt1.textContent = label;
      sel1.appendChild(opt1);

      // sel2: form dropdown for assigning a subject to a SY
      const opt2 = document.createElement('option');
      opt2.value = sy.id; opt2.textContent = label;
      if (sy.id == defaultId) opt2.selected = true;
      sel2.appendChild(opt2);
    });
    // Default filter to current SY (2025-2026 or active)
    if (defaultId) sel1.value = defaultId;
  }
}

async function loadTeachers() {
  const data = await apiFetch('api/users.php?action=teachers');
  const sel = document.getElementById('fTeacher');
  if (data.success) {
    data.data.forEach(t => {
      const opt = document.createElement('option');
      opt.value = t.id; opt.textContent = t.full_name;
      sel.appendChild(opt);
    });
  }
}

async function loadSubjects() {
  const search = document.getElementById('searchInput').value;
  const syId   = document.getElementById('syFilter').value;
  const params = new URLSearchParams({ action: 'list', search });
  if (syId) params.set('school_year_id', syId);
  document.getElementById('subjectsBody').innerHTML = '<tr class="loading-row"><td colspan="9"><div class="spinner"></div></td></tr>';
  const data = await apiFetch(`api/subjects.php?${params}`);
  if (!data.success) { showToast(data.message,'error'); return; }
  subjectsData = data.data;
  renderSubjects();
}

function sortTable(col) {
  if (sortCol === col) { sortDir = sortDir === 'asc' ? 'desc' : 'asc'; }
  else { sortCol = col; sortDir = 'asc'; }
  // Update icons
  document.querySelectorAll('.sort-icon').forEach(el => el.textContent = '↕');
  const icon = document.getElementById('sort-' + col);
  if (icon) icon.textContent = sortDir === 'asc' ? '↑' : '↓';
  renderSubjects();
}

function renderSubjects() {
  const sorted = [...subjectsData].sort((a, b) => {
    let av = a[sortCol] ?? '', bv = b[sortCol] ?? '';
    if (typeof av === 'number' || !isNaN(parseFloat(av))) {
      av = parseFloat(av) || 0; bv = parseFloat(bv) || 0;
      return sortDir === 'asc' ? av - bv : bv - av;
    }
    av = String(av).toLowerCase(); bv = String(bv).toLowerCase();
    return sortDir === 'asc' ? av.localeCompare(bv) : bv.localeCompare(av);
  });

  document.getElementById('totalCount').textContent = `${sorted.length} subject(s)`;
  const tbody = document.getElementById('subjectsBody');
  const isAdm = window._isAdmin;

  if (!sorted.length) {
    tbody.innerHTML = `<tr><td colspan="9"><div class="empty-state"><i class="fas fa-book-open"></i><p>No subjects found</p></div></td></tr>`;
    return;
  }
  tbody.innerHTML = sorted.map((s, i) => `
    <tr>
      <td class="text-muted" style="font-size:12px">${i+1}</td>
      <td><span class="fw-600 text-teal">${s.subject_code}</span></td>
      <td><div class="fw-600">${s.subject_name}</div>${s.description?`<div class="text-muted" style="font-size:12px">${s.description.substring(0,50)}${s.description.length>50?'...':''}</div>`:''}</td>
      <td style="text-align:center">${s.units} unit${s.units>1?'s':''}</td>
      <td>${s.teacher_name || '<span class="text-muted">Unassigned</span>'}</td>
      <td class="text-muted" style="font-size:12px">${s.year_label ? s.year_label+' '+s.semester : '—'}</td>
      <td style="text-align:center"><span class="badge badge-muted">${s.enrolled_count}</span></td>
      <td><span class="badge ${s.is_active?'badge-success':'badge-danger'}">${s.is_active?'Active':'Inactive'}</span></td>
      ${isAdm ? `<td>
        <div style="display:flex;gap:6px;flex-wrap:wrap">
          <button class="btn btn-sm btn-secondary btn-icon" onclick="editSubject(${s.id})" title="Edit"><i class="fas fa-edit"></i></button>
          <button class="btn btn-sm btn-primary btn-icon" onclick="openEnrollModal(${s.id},'${s.subject_code} — ${s.subject_name.replace(/'/g,"\\'")}',${s.school_year_id||0})" title="Enroll Students"><i class="fas fa-user-plus"></i></button>
          <button class="btn btn-sm btn-danger btn-icon" onclick="deleteSubject(${s.id},'${s.subject_name.replace(/'/g,"\\'")}','${s.is_active}')" title="${s.is_active?'Deactivate':'Delete'}"><i class="fas fa-${s.is_active?'ban':'trash'}"></i></button>
        </div>
      </td>` : ''}
    </tr>`).join('');
}

function openSubjectModal() {
  document.getElementById('subjectId').value = '';
  document.getElementById('fCode').value = '';
  document.getElementById('fCode').disabled = false;
  document.getElementById('fName').value = '';
  document.getElementById('fUnits').value = 3;
  document.getElementById('fDesc').value = '';
  document.getElementById('fTeacher').value = '';
  document.getElementById('fStatusGroup').style.display = 'none';
  document.getElementById('subjectModalTitle').textContent = 'Add Subject';
  openModal('subjectModal');
}

async function editSubject(id) {
  const data = await apiFetch(`api/subjects.php?action=get&id=${id}`);
  if (!data.success || !data.data) { showToast('Failed to load subject.','error'); return; }
  const s = data.data;
  document.getElementById('subjectId').value  = s.id;
  document.getElementById('fCode').value      = s.subject_code;
  document.getElementById('fCode').disabled   = true;
  document.getElementById('fName').value      = s.subject_name;
  document.getElementById('fUnits').value     = s.units;
  document.getElementById('fDesc').value      = s.description || '';
  document.getElementById('fTeacher').value   = s.teacher_id || '';
  document.getElementById('fSchoolYear').value= s.school_year_id || '';
  document.getElementById('fIsActive').value  = s.is_active;
  document.getElementById('fStatusGroup').style.display = '';
  document.getElementById('subjectModalTitle').textContent = 'Edit Subject';
  openModal('subjectModal');
}

async function saveSubject() {
  const id  = document.getElementById('subjectId').value;
  const btn = document.getElementById('saveSubjectBtn');
  const fd  = new FormData();
  fd.append('action', id ? 'update' : 'create');
  if (id) { fd.append('id', id); fd.append('is_active', document.getElementById('fIsActive').value); }
  fd.append('subject_code',  document.getElementById('fCode').value.trim());
  fd.append('subject_name',  document.getElementById('fName').value.trim());
  fd.append('units',         document.getElementById('fUnits').value);
  fd.append('description',   document.getElementById('fDesc').value);
  fd.append('teacher_id',    document.getElementById('fTeacher').value);
  fd.append('school_year_id',document.getElementById('fSchoolYear').value);

  if (!fd.get('subject_code') || !fd.get('subject_name')) {
    showToast('Subject Code and Name are required.', 'error');
    return;
  }

  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
  const data = await apiFetch('api/subjects.php', { method: 'POST', body: fd });
  btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Save Subject';
  if (data.success) { showToast(data.message,'success'); closeModal('subjectModal'); loadSubjects(); }
  else showToast(data.message,'error');
}

function deleteSubject(id, name, isActive) {
  const msg = isActive == '1'
    ? `Deactivate "${name}"? It will still be visible but marked as Inactive.`
    : `Permanently remove "${name}" from active list?`;
  showConfirm('Deactivate Subject', msg, async () => {
    const fd = new FormData();
    fd.append('action','delete'); fd.append('id', id);
    const data = await apiFetch('api/subjects.php', { method:'POST', body:fd });
    showToast(data.message, data.success?'success':'error');
    if (data.success) loadSubjects();
  });
}

// ===== ENROLLMENT MANAGEMENT =====
let enrollSubjectId = null;
let enrollSchoolYearId = null;
let enrollSearchTimer;

function openEnrollModal(subjectId, subjectLabel, syId) {
  enrollSubjectId = subjectId;
  enrollSchoolYearId = syId;
  document.getElementById('enrollModalTitle').textContent = 'Enroll Students';
  document.getElementById('enrollSubjectInfo').textContent = '📚 ' + subjectLabel;
  document.getElementById('enrollStudentSearch').value = '';
  document.getElementById('enrollStudentResults').innerHTML = '';
  loadEnrolledStudents();
  openModal('enrollModal');
}

async function loadEnrolledStudents() {
  const list = document.getElementById('enrolledList');
  list.innerHTML = '<div style="text-align:center;padding:20px"><div class="spinner"></div></div>';
  const data = await apiFetch(`api/grades.php?action=list&subject_id=${enrollSubjectId}&school_year_id=${enrollSchoolYearId}&search=`);
  if (!data.success || data.data.length === 0) {
    list.innerHTML = '<p class="text-muted" style="padding:8px;font-size:13px;text-align:center">No students enrolled yet.</p>';
    return;
  }
  list.innerHTML = data.data.map(s => `
    <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 12px;border-radius:8px;background:rgba(255,255,255,0.03);margin-bottom:4px">
      <div>
        <div class="fw-600" style="font-size:13px">${s.last_name}, ${s.first_name}</div>
        <div class="text-muted" style="font-size:12px">${s.stud_no} • ${s.section || '—'}</div>
      </div>
      <button class="btn btn-sm btn-danger btn-icon" onclick="unenrollStudent(${s.student_id},'${s.last_name}, ${s.first_name}')" title="Remove enrollment"><i class="fas fa-user-minus"></i></button>
    </div>`).join('');
}

async function unenrollStudent(studentId, name) {
  if (!confirm(`Remove ${name} from this subject?`)) return;
  const fd = new FormData();
  fd.append('action', 'unenroll');
  fd.append('student_id', studentId);
  fd.append('subject_id', enrollSubjectId);
  fd.append('school_year_id', enrollSchoolYearId);
  const data = await apiFetch('api/subjects.php', { method: 'POST', body: fd });
  showToast(data.message, data.success ? 'success' : 'error');
  if (data.success) { loadEnrolledStudents(); loadSubjects(); }
}

function searchStudentsToEnroll() {
  clearTimeout(enrollSearchTimer);
  enrollSearchTimer = setTimeout(async () => {
    const search = document.getElementById('enrollStudentSearch').value;
    if (search.length < 2) { document.getElementById('enrollStudentResults').innerHTML = ''; return; }
    const data = await apiFetch(`api/students.php?action=list&search=${encodeURIComponent(search)}&limit=10`);
    const res = document.getElementById('enrollStudentResults');
    if (!data.success || data.data.length === 0) {
      res.innerHTML = '<p class="text-muted" style="padding:8px;font-size:13px">No students found.</p>';
      return;
    }
    res.innerHTML = data.data.map(s => `
      <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;border-radius:8px;background:rgba(255,255,255,0.04);margin-bottom:6px">
        <div>
          <div class="fw-600">${s.last_name}, ${s.first_name}</div>
          <div class="text-muted" style="font-size:12px">${s.student_id} • ${s.year_level} • ${s.section||'—'}</div>
        </div>
        <button class="btn btn-sm btn-primary" onclick="enrollStudentToSubject(${s.id},'${s.last_name}, ${s.first_name}')">
          <i class="fas fa-user-plus"></i> Enroll
        </button>
      </div>`).join('');
  }, 300);
}

async function enrollStudentToSubject(studentId, name) {
  const fd = new FormData();
  fd.append('action', 'enroll');
  fd.append('student_id', studentId);
  fd.append('subject_id', enrollSubjectId);
  fd.append('school_year_id', enrollSchoolYearId);
  const data = await apiFetch('api/subjects.php', { method: 'POST', body: fd });
  showToast(data.message, data.success ? 'success' : 'error');
  if (data.success) {
    document.getElementById('enrollStudentSearch').value = '';
    document.getElementById('enrollStudentResults').innerHTML = '';
    loadEnrolledStudents();
    loadSubjects();
  }
}

async function init() {
  await loadSchoolYears();
  await Promise.all([loadSubjects(), loadTeachers()]);
}
init();
</script>
JS;
require_once 'includes/footer.php';
?>

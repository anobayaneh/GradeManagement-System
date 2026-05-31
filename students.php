<?php
$page_title = 'Students';
$breadcrumb = 'Student Records Management';
require_once 'includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px">
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <div class="search-bar">
      <i class="fas fa-search"></i>
      <input type="text" id="searchInput" placeholder="Search students..." oninput="debounceSearch()">
    </div>
    <select class="filter-select" id="syFilter" onchange="loadStudents()" style="min-width:220px">
      <option value="all">All School Years</option>
    </select>
    <select class="filter-select" id="yearFilter" onchange="loadStudents()">
      <option value="">All Year Levels</option>
      <option>1st Year</option><option>2nd Year</option><option>3rd Year</option>
      <option>4th Year</option><option>5th Year</option>
    </select>
    <div class="search-bar" style="min-width:160px">
      <i class="fas fa-layer-group"></i>
      <input type="text" id="sectionFilter" placeholder="Filter by section..." oninput="debounceSearch()">
    </div>
  </div>
  <?php if (isAdmin()): ?>
  <button class="btn btn-primary" onclick="openStudentModal()">
    <i class="fas fa-user-plus"></i> Add Student
  </button>
  <?php endif; ?>
</div>

<div class="table-card">
  <div class="table-header">
    <div class="table-title"><i class="fas fa-user-graduate" style="color:var(--teal);margin-right:8px"></i>Student Records</div>
    <div style="display:flex;align-items:center;gap:8px">
      <span id="totalCount" class="text-muted" style="font-size:13px"></span>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th class="sortable" onclick="sortStudents('student_id')" style="cursor:pointer">Student ID <span id="ssort-student_id" class="sort-icon">↕</span></th>
          <th class="sortable" onclick="sortStudents('last_name')" style="cursor:pointer">Name <span id="ssort-last_name" class="sort-icon">↓</span></th>
          <th>Email</th>
          <th class="sortable" onclick="sortStudents('year_level')" style="cursor:pointer">Year / Section <span id="ssort-year_level" class="sort-icon">↕</span></th>
          <th class="sortable" onclick="sortStudents('section')" style="cursor:pointer">Section <span id="ssort-section" class="sort-icon">↕</span></th>
          <th>Gender</th><th>Subjects</th><th>Actions</th>
        </tr>
      </thead>
      <tbody id="studentsBody">
        <tr class="loading-row"><td colspan="9"><div class="spinner"></div></td></tr>
      </tbody>
    </table>
  </div>
  <div class="pagination" id="pagination"></div>
</div>

<!-- Add/Edit Student Modal -->
<div class="modal-overlay" id="studentModal">
  <div class="modal modal-lg">
    <div class="modal-header">
      <div class="modal-title" id="studentModalTitle">Add New Student</div>
      <button class="modal-close" onclick="closeModal('studentModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="studentId">
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label required">Student ID</label>
          <input type="text" class="form-input" id="fStudentId" placeholder="e.g. 2025-0001">
        </div>
        <div class="form-group">
          <label class="form-label required">First Name</label>
          <input type="text" class="form-input" id="fFirstName" placeholder="First name">
        </div>
        <div class="form-group">
          <label class="form-label required">Last Name</label>
          <input type="text" class="form-input" id="fLastName" placeholder="Last name">
        </div>
        <div class="form-group">
          <label class="form-label">Middle Name</label>
          <input type="text" class="form-input" id="fMiddleName" placeholder="Middle name">
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" class="form-input" id="fEmail" placeholder="student@email.com">
        </div>
        <div class="form-group">
          <label class="form-label">Contact Number</label>
          <input type="text" class="form-input" id="fContact" placeholder="09XX-XXX-XXXX">
        </div>
        <div class="form-group">
          <label class="form-label">Year Level</label>
          <select class="form-select" id="fYearLevel">
            <option>1st Year</option><option>2nd Year</option><option>3rd Year</option>
            <option>4th Year</option><option>5th Year</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Section</label>
          <input type="text" class="form-input" id="fSection" placeholder="e.g. BSCS-1A">
        </div>
        <div class="form-group">
          <label class="form-label">Gender</label>
          <select class="form-select" id="fGender">
            <option>Male</option><option>Female</option><option>Other</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Date of Birth</label>
          <input type="date" class="form-input" id="fDob">
        </div>
        <div class="form-group full-col">
          <label class="form-label">Address</label>
          <textarea class="form-textarea" id="fAddress" placeholder="Full address"></textarea>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('studentModal')">Cancel</button>
      <button class="btn btn-primary" id="saveStudentBtn" onclick="saveStudent()">
        <i class="fas fa-save"></i> Save Student
      </button>
    </div>
  </div>
</div>

<!-- View Student Grades Modal -->
<div class="modal-overlay" id="gradesModal">
  <div class="modal modal-xl">
    <div class="modal-header">
      <div class="modal-title" id="gradesModalTitle">Student Grades</div>
      <button class="modal-close" onclick="closeModal('gradesModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <div id="gradesContent"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('gradesModal')">Close</button>
    </div>
  </div>
</div>

<?php
$isAdminJS = isAdmin() ? 'true' : 'false';
$extra_js = <<<'JS'
<style>
.sort-icon { font-size:11px; color:var(--text-muted); margin-left:4px; }
th.sortable { cursor:pointer; user-select:none; }
th.sortable:hover { background:rgba(255,255,255,0.04); }
@media(max-width:768px){
  table th:nth-child(4),table td:nth-child(4),
  table th:nth-child(7),table td:nth-child(7){ display:none; }
  div[style*="justify-content:space-between"]{ flex-direction:column;align-items:stretch; }
  div[style*="display:flex"][style*="gap:10px"]{ flex-direction:column; }
  .filter-select,.search-bar,.btn{ width:100%!important;min-width:unset!important;box-sizing:border-box; }
}
@media(max-width:480px){
  table th:nth-child(6),table td:nth-child(6){ display:none; }
}
</style>
JS;
$extra_js .= "<script>\nconst userIsAdmin = $isAdminJS;\n";
$extra_js .= <<<'JS'
let currentPage = 1;
let searchTimer;
let studentsData = [];
let sortCol = 'last_name';
let sortDir = 'asc';

async function loadSYFilter() {
  const data = await apiFetch('api/users.php?action=school_years');
  const sel = document.getElementById('syFilter');
  // Clear existing options except "All School Years"
  while (sel.options.length > 1) sel.remove(1);
  if (data.success && data.data.length > 0) {
    data.data.forEach(sy => {
      const opt = document.createElement('option');
      opt.value = sy.id;
      opt.textContent = `${sy.year_label} — ${sy.semester}${sy.is_active?' (Active)':''}`;
      sel.appendChild(opt);
    });
    // Default to "All School Years" so all SY data is visible
    sel.value = 'all';
  }
  loadStudents();
}

function debounceSearch() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => { currentPage = 1; loadStudents(); }, 400);
}

function sortStudents(col) {
  if (sortCol === col) sortDir = sortDir === 'asc' ? 'desc' : 'asc';
  else { sortCol = col; sortDir = 'asc'; }
  document.querySelectorAll('.sort-icon').forEach(el => el.textContent = '↕');
  const icon = document.getElementById('ssort-' + col);
  if (icon) icon.textContent = sortDir === 'asc' ? '↑' : '↓';
  renderStudents();
}

async function loadStudents() {
  const search = document.getElementById('searchInput').value;
  const year = document.getElementById('yearFilter').value;
  const section = document.getElementById('sectionFilter').value;
  const syVal = document.getElementById('syFilter').value;
  const params = new URLSearchParams({ action: 'list', search, year_level: year, section, page: currentPage, limit: 100 });
  // 'all' or '' means no SY filter; a numeric ID filters by that SY
  if (syVal && syVal !== 'all') params.set('school_year_id', syVal);

  document.getElementById('studentsBody').innerHTML = '<tr class="loading-row"><td colspan="9"><div class="spinner"></div></td></tr>';
  const data = await apiFetch(`api/students.php?${params}`);
  
  if (!data.success) { showToast(data.message, 'error'); return; }
  studentsData = data.data;
  document.getElementById('totalCount').textContent = `${data.total} student(s) found`;
  renderStudents();
  renderPagination(data.current_page, data.pages);
}

function renderStudents() {
  const sorted = [...studentsData].sort((a, b) => {
    let av = String(a[sortCol] ?? '').toLowerCase();
    let bv = String(b[sortCol] ?? '').toLowerCase();
    return sortDir === 'asc' ? av.localeCompare(bv) : bv.localeCompare(av);
  });

  const tbody = document.getElementById('studentsBody');
  if (sorted.length === 0) {
    tbody.innerHTML = '<tr><td colspan="9"><div class="empty-state"><i class="fas fa-user-graduate"></i><p>No students found</p></div></td></tr>';
    return;
  }

  tbody.innerHTML = sorted.map((s, i) => `
    <tr>
      <td class="text-muted" style="font-size:12px">${i+1}</td>
      <td><span class="fw-600 text-teal" style="font-size:13px">${s.student_id}</span></td>
      <td>
        <div class="fw-600">${s.last_name}, ${s.first_name}${s.middle_name ? ' '+s.middle_name.charAt(0)+'.' : ''}</div>
      </td>
      <td class="text-muted" style="font-size:12px">${s.email || '—'}</td>
      <td><div style="font-size:13px">${s.year_level}</div></td>
      <td><div class="text-muted" style="font-size:12px">${s.section || '—'}</div></td>
      <td><span class="badge ${s.gender==='Female'?'badge-purple':'badge-info'}">${s.gender}</span></td>
      <td><span class="badge badge-muted">${s.enrolled_subjects} subj.</span></td>
      <td>
        <div style="display:flex;gap:6px">
          <button class="btn btn-sm btn-secondary btn-icon" onclick="viewGrades(${s.id}, '${s.last_name}, ${s.first_name}')" title="View Grades"><i class="fas fa-chart-bar"></i></button>
          ${userIsAdmin ? `
          <button class="btn btn-sm btn-secondary btn-icon" onclick="editStudent(${s.id})" title="Edit"><i class="fas fa-edit"></i></button>
          <button class="btn btn-sm btn-danger btn-icon" onclick="deleteStudent(${s.id}, '${s.last_name}, ${s.first_name}')" title="Delete"><i class="fas fa-trash"></i></button>
          ` : ''}
        </div>
      </td>
    </tr>`).join('');
}

function renderPagination(current, total) {
  if (total <= 1) { document.getElementById('pagination').innerHTML = ''; return; }
  let html = `<span class="page-info">Page ${current} of ${total}</span>`;
  html += `<button class="page-btn" onclick="goPage(${current-1})" ${current===1?'disabled':''}><i class="fas fa-chevron-left"></i></button>`;
  for (let p = Math.max(1,current-2); p <= Math.min(total,current+2); p++) {
    html += `<button class="page-btn ${p===current?'active':''}" onclick="goPage(${p})">${p}</button>`;
  }
  html += `<button class="page-btn" onclick="goPage(${current+1})" ${current===total?'disabled':''}><i class="fas fa-chevron-right"></i></button>`;
  document.getElementById('pagination').innerHTML = html;
}

function goPage(p) { currentPage = p; loadStudents(); }

function openStudentModal(data = null) {
  document.getElementById('studentId').value = '';
  document.getElementById('fStudentId').value = '';
  document.getElementById('fStudentId').disabled = false;
  document.getElementById('fFirstName').value = '';
  document.getElementById('fLastName').value = '';
  document.getElementById('fMiddleName').value = '';
  document.getElementById('fEmail').value = '';
  document.getElementById('fContact').value = '';
  document.getElementById('fYearLevel').value = '1st Year';
  document.getElementById('fSection').value = '';
  document.getElementById('fGender').value = 'Male';
  document.getElementById('fDob').value = '';
  document.getElementById('fAddress').value = '';
  document.getElementById('studentModalTitle').textContent = 'Add New Student';
  openModal('studentModal');
}

async function editStudent(id) {
  const data = await apiFetch(`api/students.php?action=get&id=${id}`);
  if (!data.success) { showToast(data.message, 'error'); return; }
  const s = data.data;
  document.getElementById('studentId').value = s.id;
  document.getElementById('fStudentId').value = s.student_id;
  document.getElementById('fStudentId').disabled = true;
  document.getElementById('fFirstName').value = s.first_name;
  document.getElementById('fLastName').value = s.last_name;
  document.getElementById('fMiddleName').value = s.middle_name || '';
  document.getElementById('fEmail').value = s.email || '';
  document.getElementById('fContact').value = s.contact_number || '';
  document.getElementById('fYearLevel').value = s.year_level;
  document.getElementById('fSection').value = s.section || '';
  document.getElementById('fGender').value = s.gender;
  document.getElementById('fDob').value = s.date_of_birth || '';
  document.getElementById('fAddress').value = s.address || '';
  document.getElementById('studentModalTitle').textContent = 'Edit Student';
  openModal('studentModal');
}

async function saveStudent() {
  const id = document.getElementById('studentId').value;
  const btn = document.getElementById('saveStudentBtn');

  const fd = new FormData();
  fd.append('action', id ? 'update' : 'create');
  if (id) fd.append('id', id);
  fd.append('student_id', document.getElementById('fStudentId').value);
  fd.append('first_name', document.getElementById('fFirstName').value);
  fd.append('last_name', document.getElementById('fLastName').value);
  fd.append('middle_name', document.getElementById('fMiddleName').value);
  fd.append('email', document.getElementById('fEmail').value);
  fd.append('contact_number', document.getElementById('fContact').value);
  fd.append('year_level', document.getElementById('fYearLevel').value);
  fd.append('section', document.getElementById('fSection').value);
  fd.append('gender', document.getElementById('fGender').value);
  fd.append('date_of_birth', document.getElementById('fDob').value);
  fd.append('address', document.getElementById('fAddress').value);

  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
  const data = await apiFetch('api/students.php', { method: 'POST', body: fd });
  btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Save Student';

  if (data.success) {
    showToast(data.message, 'success');
    closeModal('studentModal');
    loadStudents();
  } else {
    showToast(data.message, 'error');
  }
}

function deleteStudent(id, name) {
  showConfirm('Delete Student', `Are you sure you want to delete "${name}"? This will also remove all their grade records.`, async () => {
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);
    const data = await apiFetch('api/students.php', { method: 'POST', body: fd });
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) loadStudents();
  });
}

async function viewGrades(studentId, name) {
  document.getElementById('gradesModalTitle').textContent = `Grades — ${name}`;
  document.getElementById('gradesContent').innerHTML = '<div style="text-align:center;padding:40px"><div class="spinner"></div></div>';
  openModal('gradesModal');

  const data = await apiFetch(`api/students.php?action=grades&id=${studentId}`);
  if (!data.success || data.data.length === 0) {
    document.getElementById('gradesContent').innerHTML = '<div class="empty-state"><i class="fas fa-star-half-alt"></i><p>No grades found for this student</p></div>';
    return;
  }

  // Group by school year
  const grouped = {};
  data.data.forEach(g => {
    const key = `${g.year_label} — ${g.semester}`;
    if (!grouped[key]) grouped[key] = [];
    grouped[key].push(g);
  });

  let html = '';
  for (const [sy, grades] of Object.entries(grouped)) {
    const gwa = grades.filter(g=>g.computed_grade).reduce((s,g)=>s+parseFloat(g.computed_grade),0)/grades.filter(g=>g.computed_grade).length;
    html += `<div style="margin-bottom:24px">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
        <h4 style="color:var(--white);font-size:15px">${sy}</h4>
        ${gwa ? `<span class="badge badge-success">GWA: ${gwa.toFixed(2)}</span>` : ''}
      </div>
      <table style="width:100%;border-collapse:collapse">
        <thead><tr style="background:rgba(255,255,255,0.03)">
          <th style="padding:10px 14px;text-align:left;font-size:11px;color:var(--text-muted);letter-spacing:1px;text-transform:uppercase;border-bottom:1px solid var(--border)">Subject</th>
          <th style="padding:10px 14px;text-align:center;font-size:11px;color:var(--text-muted);letter-spacing:1px;text-transform:uppercase;border-bottom:1px solid var(--border)">Prelim</th>
          <th style="padding:10px 14px;text-align:center;font-size:11px;color:var(--text-muted);letter-spacing:1px;text-transform:uppercase;border-bottom:1px solid var(--border)">Midterm</th>
          <th style="padding:10px 14px;text-align:center;font-size:11px;color:var(--text-muted);letter-spacing:1px;text-transform:uppercase;border-bottom:1px solid var(--border)">Pre-Final</th>
          <th style="padding:10px 14px;text-align:center;font-size:11px;color:var(--text-muted);letter-spacing:1px;text-transform:uppercase;border-bottom:1px solid var(--border)">Final</th>
          <th style="padding:10px 14px;text-align:center;font-size:11px;color:var(--text-muted);letter-spacing:1px;text-transform:uppercase;border-bottom:1px solid var(--border)">Grade</th>
          <th style="padding:10px 14px;text-align:center;font-size:11px;color:var(--text-muted);letter-spacing:1px;text-transform:uppercase;border-bottom:1px solid var(--border)">Remarks</th>
        </tr></thead>
        <tbody>`;
    grades.forEach(g => {
      const remarkBadge = g.remarks === 'Passed' ? 'badge-success' : (g.remarks === 'Failed' ? 'badge-danger' : 'badge-muted');
      html += `<tr>
        <td style="padding:12px 14px;border-bottom:1px solid rgba(255,255,255,0.03)">
          <div style="font-weight:600;font-size:13px">${g.subject_code}</div>
          <div style="color:var(--text-muted);font-size:12px">${g.subject_name}</div>
        </td>
        <td style="padding:12px 14px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.03)">${fmtGrade(g.prelim)}</td>
        <td style="padding:12px 14px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.03)">${fmtGrade(g.midterm)}</td>
        <td style="padding:12px 14px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.03)">${fmtGrade(g.pre_final)}</td>
        <td style="padding:12px 14px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.03)">${fmtGrade(g.final_grade)}</td>
        <td style="padding:12px 14px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.03)">
          <span class="${gradeClass(g.computed_grade)}" style="font-weight:700">${fmtGrade(g.computed_grade)}</span>
        </td>
        <td style="padding:12px 14px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.03)">
          <span class="badge ${remarkBadge}">${g.remarks || 'No Grade'}</span>
        </td>
      </tr>`;
    });
    html += '</tbody></table></div>';
  }
  document.getElementById('gradesContent').innerHTML = html;
}

loadSYFilter();
</script>
JS;
require_once 'includes/footer.php';
?>
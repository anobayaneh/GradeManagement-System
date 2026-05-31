<?php
$page_title = 'Grade Entry';
$breadcrumb = 'Encode & Manage Student Grades';

require_once 'includes/header.php';

$isAdmin_js = isAdmin() ? 'true' : 'false';
$extra_head = '<script>window._isAdmin=' . $isAdmin_js . ';</script>';
?>

<div class="filters-row" style="display:flex;gap:16px;margin-bottom:20px;flex-wrap:wrap;align-items:flex-end">
  <div>
    <label class="form-label" style="margin-bottom:6px">School Year</label>
    <select class="filter-select" id="schoolYearSelect" onchange="loadSubjectsForGrades()" style="min-width:200px">
      <option value="">Loading...</option>
    </select>
  </div>
  <div>
    <label class="form-label" style="margin-bottom:6px">Subject</label>
    <select class="filter-select" id="subjectSelect" onchange="loadGrades()" style="min-width:240px">
      <option value="">-- Select Subject --</option>
    </select>
  </div>
  <div>
    <label class="form-label" style="margin-bottom:6px">Section</label>
    <select class="filter-select" id="sectionFilter" onchange="loadGrades()" style="min-width:140px">
      <option value="">All Sections</option>
    </select>
  </div>
  <div class="search-bar">
    <i class="fas fa-search"></i>
    <input type="text" id="gradeSearch" placeholder="Search student..." oninput="loadGrades()">
  </div>
  <?php if (!isAdmin()): ?>
  <button class="btn btn-primary" onclick="saveAllGrades()" id="saveAllBtn" disabled>
    <i class="fas fa-save"></i> Save All Grades
  </button>
  <?php endif; ?>
  <?php if (isAdmin()): ?>
  
  <?php endif; ?>
</div>

<!-- Info bar -->
<div id="subjectInfo" style="display:none;background:var(--navy-card);border:1px solid var(--border);border-radius:12px;padding:14px 20px;margin-bottom:16px">
  <div style="display:flex;gap:24px;flex-wrap:wrap">
    <div><span class="text-muted" style="font-size:12px">Subject</span><br><span class="fw-600" id="infoSubject">—</span></div>
    <div><span class="text-muted" style="font-size:12px">Units</span><br><span class="fw-600" id="infoUnits">—</span></div>
    <div><span class="text-muted" style="font-size:12px">Teacher</span><br><span class="fw-600" id="infoTeacher">—</span></div>
    <div><span class="text-muted" style="font-size:12px">Students Enrolled</span><br><span class="fw-600" id="infoCount">—</span></div>
    <div><span class="text-muted" style="font-size:12px">Passing Rate</span><br><span class="fw-600 text-teal" id="infoPassRate">—</span></div>
  </div>
</div>

<?php if (isAdmin()): ?>
<div style="background:rgba(245,200,66,0.08);border:1px solid rgba(245,200,66,0.3);border-radius:10px;padding:10px 16px;margin-bottom:16px;display:flex;align-items:center;gap:10px;font-size:13px;color:var(--gold)">
  <i class="fas fa-lock"></i>
  <span>Admin view is <strong>read-only</strong>. Only teachers can encode and edit grades.</span>
</div>
<?php endif; ?>

<div class="table-card">
  <div class="table-header">
    <div class="table-title"><i class="fas fa-star-half-alt" style="color:var(--gold);margin-right:8px"></i>Grade Encoding Sheet</div>
    <div style="display:flex;gap:8px;align-items:center">
      <span class="badge badge-success"><i class="fas fa-circle" style="font-size:8px"></i> ≥75 Passed</span>
      <span class="badge badge-danger"><i class="fas fa-circle" style="font-size:8px"></i> &lt;75 Failed</span>
    </div>
  </div>
  <div id="gradeTableWrap">
    <div class="empty-state">
      <i class="fas fa-book-open" style="color:var(--text-muted)"></i>
      <p>Loading grade entry...</p>
    </div>
  </div>
</div>

<?php if (isAdmin()): ?>
<!-- Enroll Student Modal (Admin only) -->
<div class="modal-overlay" id="enrollModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Enroll Student to Subject</div>
      <button class="modal-close" onclick="closeModal('enrollModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">Search Student</label>
        <div class="search-bar" style="width:100%;margin-bottom:12px">
          <i class="fas fa-search"></i>
          <input type="text" id="enrollSearch" placeholder="Type name or student ID..." oninput="searchForEnroll()">
        </div>
        <div id="enrollResults" style="max-height:250px;overflow-y:auto"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('enrollModal')">Cancel</button>
    </div>
  </div>
</div>
<?php endif; ?>

<style>
.sort-icon { font-size:11px; color:var(--text-muted); margin-left:4px; }
th.sortable { cursor:pointer; user-select:none; }
th.sortable:hover { background:rgba(255,255,255,0.04); }
input[readonly].grade-input,
input[disabled].grade-input { background:rgba(255,255,255,0.03); color:var(--text-muted); cursor:not-allowed; pointer-events:none; user-select:none; }
@media(max-width:768px){
  div[style*="display:flex"][style*="margin-bottom:20px"]{ flex-direction:column;align-items:stretch; }
  .filter-select,.search-bar,.btn{ width:100%!important;min-width:unset!important;box-sizing:border-box; }
  .grade-input{ width:56px!important; }
  table th:nth-child(4),table td:nth-child(4){ display:none; }
}
@media(max-width:480px){
  .grade-input{ width:48px!important;font-size:11px; }
  table th:nth-child(10),table td:nth-child(10){ display:none; }
}
</style>

<?php
$extra_js = <<<'JS'
<script>
let gradesData = [];
let sortCol = 'last_name';
let sortDir = 'asc';
const isAdmin = window._isAdmin;

function gradeClass(g) {
  if (g === null || g === undefined || g === '') return 'text-muted';
  return parseFloat(g) >= (window.passingGrade||75) ? 'text-teal' : 'text-danger';
}
function fmtGrade(g) {
  if (g === null || g === undefined || g === '') return '—';
  return parseFloat(g).toFixed(2);
}

// Load school years and default to active SY
async function loadSchoolYears() {
  const data = await apiFetch('api/users.php?action=school_years');
  const sel = document.getElementById('schoolYearSelect');
  sel.innerHTML = '<option value="">-- All School Years --</option>';
  let defaultId = '';
  if (data.success && data.data.length > 0) {
    data.data.forEach(sy => {
      const opt = document.createElement('option');
      opt.value = sy.id;
      const statusBadge = sy.is_active ? ' ✓ Active' : ' (Inactive)';
      opt.textContent = `${sy.year_label} — ${sy.semester}${statusBadge}`;
      sel.appendChild(opt);
      if (sy.is_active) defaultId = sy.id;
    });
    if (defaultId) sel.value = defaultId;
    else if (sel.options.length > 1) sel.value = sel.options[1].value;
  }
  return defaultId;
}

async function loadSubjectsForGrades() {
  const syId = document.getElementById('schoolYearSelect').value;
  const subjectSel = document.getElementById('subjectSelect');
  subjectSel.innerHTML = '<option value="">-- All Subjects --</option>';

  const url = syId ? `api/subjects.php?action=list&school_year_id=${syId}` : `api/subjects.php?action=list`;
  const data = await apiFetch(url);

  if (data.success && data.data.length > 0) {
    data.data.forEach(s => {
      const opt = document.createElement('option');
      opt.value = s.id;
      opt.textContent = `${s.subject_code} — ${s.subject_name} (${s.enrolled_count} students)${!s.is_active ? ' (Inactive)' : ''}`;
      opt.dataset.name    = s.subject_name;
      opt.dataset.units   = s.units;
      opt.dataset.teacher = s.teacher_name || 'Unassigned';
      subjectSel.appendChild(opt);
    });
    // Auto-select first subject for teachers so they can immediately encode
    if (!isAdmin && subjectSel.options.length > 1) {
      subjectSel.selectedIndex = 1;
    }
  }
  await loadGrades();
}

function clearGradeTable(msg) {
  msg = msg || 'Select a subject to begin encoding grades';
  document.getElementById('gradeTableWrap').innerHTML =
    `<div class="empty-state"><i class="fas fa-book-open" style="color:var(--text-muted)"></i><p>${msg}</p></div>`;
  const saveBtn = document.getElementById('saveAllBtn');
  if (saveBtn) saveBtn.disabled = true;
  if (isAdmin) { const eb = document.getElementById('enrollBtn'); if (eb) eb.disabled = true; }
  document.getElementById('subjectInfo').style.display = 'none';
}

async function loadGrades() {
  const syId      = document.getElementById('schoolYearSelect').value;
  const subjectId = document.getElementById('subjectSelect').value;
  const search    = document.getElementById('gradeSearch').value;
  const sectionSel = document.getElementById('sectionFilter');
  const sectionVal = sectionSel ? sectionSel.value : '';
  const wrap      = document.getElementById('gradeTableWrap');
  const saveBtn   = document.getElementById('saveAllBtn');
  const enrollBtn = document.getElementById('enrollBtn');

  if (!subjectId) {
    // Show all grades summary across subjects
    await loadAllSubjectsGrades(syId, search, sectionVal);
    return;
  }

  const sel = document.getElementById('subjectSelect');
  const opt = sel.options[sel.selectedIndex];
  document.getElementById('infoSubject').textContent = opt.dataset.name    || '—';
  document.getElementById('infoUnits').textContent   = (opt.dataset.units  || '—') + ' units';
  document.getElementById('infoTeacher').textContent = opt.dataset.teacher || '—';
  document.getElementById('subjectInfo').style.display = 'block';

  wrap.innerHTML = '<div style="text-align:center;padding:40px"><div class="spinner"></div></div>';

  const params = new URLSearchParams({ action: 'list', subject_id: subjectId, search });
  if (syId) params.set('school_year_id', syId);
  const data   = await apiFetch(`api/grades.php?${params}`);

  if (!data.success) {
    wrap.innerHTML = `<div class="empty-state"><i class="fas fa-exclamation-circle" style="color:var(--danger)"></i><p>${data.message}</p></div>`;
    return;
  }
  gradesData = data.data;

  if (saveBtn) saveBtn.disabled = false;
  if (enrollBtn) enrollBtn.disabled = false;

  // Populate section filter from data
  if (sectionSel) {
    const sections = [...new Set(data.data.map(g => g.section).filter(Boolean))].sort();
    const curVal = sectionSel.value;
    sectionSel.innerHTML = '<option value="">All Sections</option>';
    sections.forEach(sec => {
      const o = document.createElement('option');
      o.value = sec; o.textContent = sec;
      sectionSel.appendChild(o);
    });
    if (curVal && sections.includes(curVal)) sectionSel.value = curVal;
  }

  // Filter by section
  let filtered = data.data;
  if (sectionVal) filtered = filtered.filter(g => g.section === sectionVal);

  if (data.data.length === 0) {
    wrap.innerHTML = '<div class="empty-state"><i class="fas fa-user-graduate"></i><p>No students enrolled in this subject.' + (isAdmin ? ' Use "Enroll Student" to add students.' : '') + '</p></div>';
    document.getElementById('infoCount').textContent   = '0';
    document.getElementById('infoPassRate').textContent = '—';
    return;
  }

  const total  = filtered.length;
  const graded = filtered.filter(g => g.computed_grade !== null).length;
  const passed = filtered.filter(g => g.remarks === 'Passed').length;
  document.getElementById('infoCount').textContent   = total;
  document.getElementById('infoPassRate').textContent = graded > 0 ? Math.round(passed / graded * 100) + '%' : '—';

  renderGradeTable(filtered);
}

async function loadAllSubjectsGrades(syId, search, sectionVal) {
  const wrap = document.getElementById('gradeTableWrap');
  const saveBtn = document.getElementById('saveAllBtn');
  const enrollBtn = document.getElementById('enrollBtn');
  document.getElementById('subjectInfo').style.display = 'none';
  if (saveBtn) saveBtn.disabled = true;
  if (enrollBtn) enrollBtn.disabled = true;

  if (!syId) {
    wrap.innerHTML = '<div class="empty-state"><i class="fas fa-calendar-alt" style="color:var(--text-muted)"></i><p>Please select a school year to view grades.</p></div>';
    return;
  }

  wrap.innerHTML = '<div style="text-align:center;padding:40px"><div class="spinner"></div></div>';

  // Fetch all subjects for this SY — always pass school_year_id
  const url = `api/subjects.php?action=list&school_year_id=${syId}`;
  const subData = await apiFetch(url);
  if (!subData.success || !subData.data.length) {
    wrap.innerHTML = '<div class="empty-state"><i class="fas fa-book-open" style="color:var(--text-muted)"></i><p>No subjects found for this school year.</p></div>';
    return;
  }

  // Fetch grades for each subject and merge
  let allRows = [];
  for (const subj of subData.data) {
    const params = new URLSearchParams({ action: 'list', subject_id: subj.id });
    if (syId) params.set('school_year_id', syId);
    if (search) params.set('search', search);
    const gData = await apiFetch(`api/grades.php?${params}`);
    if (gData.success && gData.data.length) {
      gData.data.forEach(g => {
        g._subject_code = subj.subject_code;
        g._subject_name = subj.subject_name;
      });
      allRows = allRows.concat(gData.data);
    }
  }

  // Filter by section
  if (sectionVal) allRows = allRows.filter(g => g.section === sectionVal);
  // Filter by search (client side if not already done)
  if (search) {
    const q = search.toLowerCase();
    allRows = allRows.filter(g =>
      (g.first_name + ' ' + g.last_name).toLowerCase().includes(q) ||
      (g.stud_no || '').toLowerCase().includes(q)
    );
  }

  // Populate section filter
  const sectionSel = document.getElementById('sectionFilter');
  if (sectionSel) {
    const sections = [...new Set(allRows.map(g => g.section).filter(Boolean))].sort();
    const curVal = sectionSel.value;
    sectionSel.innerHTML = '<option value="">All Sections</option>';
    sections.forEach(sec => {
      const o = document.createElement('option');
      o.value = sec; o.textContent = sec;
      sectionSel.appendChild(o);
    });
    if (curVal && sections.includes(curVal)) sectionSel.value = curVal;
  }

  if (!allRows.length) {
    wrap.innerHTML = '<div class="empty-state"><i class="fas fa-star-half-alt"></i><p>No grade entries found.</p></div>';
    return;
  }

  // Render read-only summary table
  let html = `<div class="table-wrap"><table>
    <thead><tr>
      <th>#</th>
      <th>Student ID</th>
      <th>Name</th>
      <th>Section</th>
      <th>Subject</th>
      <th style="text-align:center">Prelim</th>
      <th style="text-align:center">Midterm</th>
      <th style="text-align:center">Pre-Final</th>
      <th style="text-align:center">Final</th>
      <th style="text-align:center">Grade</th>
      <th style="text-align:center">Remarks</th>
    </tr></thead><tbody>`;

  allRows.forEach((g, i) => {
    const gc = gradeClass(g.computed_grade);
    const rc = g.remarks === 'Passed' ? 'badge-success' : (g.remarks === 'Failed' ? 'badge-danger' : 'badge-muted');
    html += `<tr>
      <td class="text-muted" style="font-size:12px">${i + 1}</td>
      <td><span class="text-teal fw-600" style="font-size:13px">${g.stud_no}</span></td>
      <td class="fw-600">${g.last_name}, ${g.first_name}</td>
      <td class="text-muted" style="font-size:12px">${g.section || '—'}</td>
      <td style="font-size:12px"><span class="text-muted">${g._subject_code}</span> ${g._subject_name.substring(0,22)}</td>
      <td style="text-align:center;color:var(--text-muted)">${g.prelim ?? '—'}</td>
      <td style="text-align:center;color:var(--text-muted)">${g.midterm ?? '—'}</td>
      <td style="text-align:center;color:var(--text-muted)">${g.pre_final ?? '—'}</td>
      <td style="text-align:center;color:var(--text-muted)">${g.final_grade ?? '—'}</td>
      <td style="text-align:center"><span class="${gc}" style="font-weight:700;font-size:15px">${fmtGrade(g.computed_grade)}</span></td>
      <td style="text-align:center"><span class="badge ${rc}">${g.remarks || 'No Grade'}</span></td>
    </tr>`;
  });
  html += '</tbody></table></div>';
  wrap.innerHTML = html;
}

function renderGradeTable(rows) {
  const sorted = [...rows].sort((a, b) => {
    let av = a[sortCol] ?? '', bv = b[sortCol] ?? '';
    if (!isNaN(parseFloat(av)) && sortCol !== 'stud_no' && sortCol !== 'last_name') {
      av = parseFloat(av) || 0; bv = parseFloat(bv) || 0;
      return sortDir === 'asc' ? av - bv : bv - av;
    }
    av = String(av).toLowerCase(); bv = String(bv).toLowerCase();
    return sortDir === 'asc' ? av.localeCompare(bv) : bv.localeCompare(av);
  });

  let html = `<div class="table-wrap"><table>
    <thead><tr>
      <th>#</th>
      <th class="sortable" onclick="gradeSort('stud_no')">Student ID <span id="gsort-stud_no" class="sort-icon">↕</span></th>
      <th class="sortable" onclick="gradeSort('last_name')">Name <span id="gsort-last_name" class="sort-icon">↓</span></th>
      <th class="sortable" onclick="gradeSort('section')">Section <span id="gsort-section" class="sort-icon">↕</span></th>
      <th style="text-align:center">Prelim</th>
      <th style="text-align:center">Midterm</th>
      <th style="text-align:center">Pre-Final</th>
      <th style="text-align:center">Final</th>
      <th class="sortable" style="text-align:center;min-width:80px" onclick="gradeSort('computed_grade')">Grade <span id="gsort-computed_grade" class="sort-icon">↕</span></th>
      <th style="text-align:center">Remarks</th>
      <th>Actions</th>
    </tr></thead><tbody>`;

  sorted.forEach((g, i) => {
    const gc           = gradeClass(g.computed_grade);
    const remarksClass = g.remarks === 'Passed' ? 'badge-success' : (g.remarks === 'Failed' ? 'badge-danger' : 'badge-muted');
    // For admin: show plain text spans (truly non-editable). For teachers: show editable inputs.
    const fv = (val) => val !== null && val !== undefined && val !== '' ? parseFloat(val).toFixed(2) : '—';
   const gradeCell = (field, val) => `
<td style="text-align:center">
    <input
        type="number"
        class="grade-input"
        data-field="${field}"
        data-sid="${g.student_id}"
        value="${val ?? ''}"
        min="0"
        max="100"
        step="0.01"
        onchange="updateRow(this)"
        placeholder="—"
        ${isAdmin ? 'disabled' : ''}
    >
</td>`;
    html += `<tr id="row-${g.student_id}">
      <td class="text-muted" style="font-size:12px">${i + 1}</td>
      <td><span class="text-teal fw-600" style="font-size:13px">${g.stud_no}</span></td>
      <td class="fw-600">${g.last_name}, ${g.first_name}</td>
      <td class="text-muted" style="font-size:12px">${g.section || '—'}</td>
      ${gradeCell('prelim', g.prelim)}
      ${gradeCell('midterm', g.midterm)}
      ${gradeCell('pre_final', g.pre_final)}
      ${gradeCell('final_grade', g.final_grade)}
      <td style="text-align:center">
        <span id="grade-${g.student_id}" class="${gc}" style="font-weight:700;font-size:15px">${fmtGrade(g.computed_grade)}</span>
      </td>
      <td style="text-align:center"><span class="badge ${remarksClass}" id="remark-${g.student_id}">${g.remarks || 'No Grade'}</span></td>
      <td>
        ${!isAdmin ? `<button class="btn btn-sm btn-primary btn-icon" onclick="saveOneGrade(${g.student_id})" title="Save this row"><i class="fas fa-save"></i></button>` : '<span class="text-muted" style="font-size:11px">View only</span>'}
      </td>
    </tr>`;
  });

  html += '</tbody></table></div>';
  document.getElementById('gradeTableWrap').innerHTML = html;
  const icon = document.getElementById('gsort-' + sortCol);
  if (icon) icon.textContent = sortDir === 'asc' ? '↓' : '↑';
}

function gradeSort(col) {
  if (sortCol === col) sortDir = sortDir === 'asc' ? 'desc' : 'asc';
  else { sortCol = col; sortDir = 'asc'; }
  // Re-filter then render
  const sectionSel = document.getElementById('sectionFilter');
  const sectionVal = sectionSel ? sectionSel.value : '';
  let filtered = sectionVal ? gradesData.filter(g => g.section === sectionVal) : gradesData;
  renderGradeTable(filtered);
}

function updateRow(input) {
  if (isAdmin) { input.value = input.defaultValue; showToast('Admin view is read-only. Only teachers can encode grades.', 'warning'); return; }
  const sid    = input.dataset.sid;
  const row    = document.getElementById(`row-${sid}`);
  const inputs = row.querySelectorAll('.grade-input');
  const vals   = [];
  inputs.forEach(i => { if (i.value !== '') vals.push(parseFloat(i.value)); });

  if (vals.length > 0) {
    const avg     = vals.reduce((a, b) => a + b, 0) / vals.length;
    const grade   = Math.round(avg * 100) / 100;
    const passingGrade = window.passingGrade || 75;
    const gradeEl  = document.getElementById(`grade-${sid}`);
    const remarkEl = document.getElementById(`remark-${sid}`);
    gradeEl.textContent  = grade.toFixed(2);
    gradeEl.className    = grade >= passingGrade ? 'text-teal' : 'text-danger';
    gradeEl.style.fontWeight = '700';
    gradeEl.style.fontSize   = '15px';
    remarkEl.textContent = grade >= passingGrade ? 'Passed' : 'Failed';
    remarkEl.className   = `badge ${grade >= passingGrade ? 'badge-success' : 'badge-danger'}`;
  }
}

async function saveOneGrade(studentId) {
  if (isAdmin) { showToast('Admin view is read-only. Only teachers can encode grades.', 'warning'); return; }
  const syId      = document.getElementById('schoolYearSelect').value;
  const subjectId = document.getElementById('subjectSelect').value;
  const row       = document.getElementById(`row-${studentId}`);
  const inputs    = row.querySelectorAll('.grade-input');

  // If no SY selected, get it from the grade data
  const gradeRow = gradesData.find(g => String(g.student_id) === String(studentId));
  const effectiveSyId = syId || (gradeRow && gradeRow.school_year_id) || '';

  if (!effectiveSyId) { showToast('Cannot determine school year for this grade.', 'error'); return; }

  const fd = new FormData();
  fd.append('action', 'save');
  fd.append('student_id', studentId);
  fd.append('subject_id', subjectId);
  fd.append('school_year_id', effectiveSyId);
  inputs.forEach(i => fd.append(i.dataset.field, i.value));

  const data = await apiFetch('api/grades.php', { method: 'POST', body: fd });
  showToast(data.message, data.success ? 'success' : 'error');
}

async function saveAllGrades() {
  const syId      = document.getElementById('schoolYearSelect').value;
  const subjectId = document.getElementById('subjectSelect').value;
  if (!subjectId) { showToast('Select a subject first.', 'warning'); return; }

  const rows   = document.querySelectorAll('[id^="row-"]');
  const grades = [];
  rows.forEach(row => {
    const sid    = row.id.replace('row-', '');
    const inputs = row.querySelectorAll('.grade-input');
    // Use SY from dropdown; if blank (all years), get from grade data
    const gradeRow = gradesData.find(g => String(g.student_id) === String(sid));
    const effectiveSyId = syId || (gradeRow && gradeRow.school_year_id) || '';
    const entry  = { student_id: sid, subject_id: subjectId, school_year_id: effectiveSyId };
    inputs.forEach(i => entry[i.dataset.field] = i.value);
    grades.push(entry);
  });

  const btn = document.getElementById('saveAllBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

  const data = await apiFetch('api/grades.php?action=save_bulk', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(grades)
  });

  btn.disabled = false;
  btn.innerHTML = '<i class="fas fa-save"></i> Save All Grades';
  showToast(data.message, data.success ? 'success' : 'error');
  if (data.success) loadGrades();
}

function addStudentToSubject() {
  if (!isAdmin) return;
  document.getElementById('enrollSearch').value = '';
  document.getElementById('enrollResults').innerHTML = '';
  openModal('enrollModal');
}

let enrollTimer;
async function searchForEnroll() {
  clearTimeout(enrollTimer);
  enrollTimer = setTimeout(async () => {
    const search = document.getElementById('enrollSearch').value;
    if (search.length < 2) { document.getElementById('enrollResults').innerHTML = ''; return; }
    const data = await apiFetch(`api/students.php?action=list&search=${encodeURIComponent(search)}&limit=10`);
    const res  = document.getElementById('enrollResults');
    if (!data.success || data.data.length === 0) {
      res.innerHTML = '<p class="text-muted" style="padding:8px;font-size:13px">No students found</p>';
      return;
    }
    res.innerHTML = data.data.map(s => `
      <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;border-radius:8px;background:rgba(255,255,255,0.04);margin-bottom:6px">
        <div>
          <div class="fw-600">${s.last_name}, ${s.first_name}</div>
          <div class="text-muted" style="font-size:12px">${s.student_id} • ${s.year_level}</div>
        </div>
        <button class="btn btn-sm btn-primary" onclick="enrollStudent(${s.id}, '${s.last_name}, ${s.first_name}')">Enroll</button>
      </div>`).join('');
  }, 300);
}

async function enrollStudent(studentId, name) {
  const syId      = document.getElementById('schoolYearSelect').value;
  const subjectId = document.getElementById('subjectSelect').value;

  const fd = new FormData();
  fd.append('action', 'enroll');
  fd.append('student_id', studentId);
  fd.append('subject_id', subjectId);
  fd.append('school_year_id', syId);

  const data = await apiFetch('api/subjects.php', { method: 'POST', body: fd });
  showToast(data.message, data.success ? 'success' : 'error');
  if (data.success) { closeModal('enrollModal'); loadGrades(); }
}

// Load passing grade setting
async function loadPassingGrade() {
  try {
    const data = await apiFetch('api/users.php?action=get_settings');
    if (data.success) window.passingGrade = parseFloat(data.data.passing_grade) || 75;
  } catch(e) { window.passingGrade = 75; }
}

async function init() {
  await Promise.all([loadPassingGrade()]);
  await loadSchoolYears();
  await loadSubjectsForGrades();
}
init();
</script>
JS;
require_once 'includes/footer.php';
?>

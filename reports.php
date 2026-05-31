<?php
$page_title = 'Reports';
$breadcrumb = 'Grade Reports';
require_once 'includes/header.php';
?>

<!-- ===== MAIN REPORTS: Grade Summary ===== -->
<div style="display:flex;gap:16px;margin-bottom:20px;flex-wrap:wrap;align-items:flex-end">
  <div>
    <label class="form-label" style="margin-bottom:6px">School Year</label>
    <select class="filter-select" id="schoolYearSelect" onchange="loadReport()" style="min-width:200px">
      <option value="0">All School Years</option>
    </select>
  </div>
  <button class="btn btn-secondary" onclick="openPrintModal()">
    <i class="fas fa-print"></i> Print Grade Report
  </button>
</div>

<!-- Stats Row -->
<div class="stat-grid" id="reportStats" style="display:none;margin-bottom:20px">
  <div class="stat-card" style="--accent:var(--teal)">
    <div class="stat-label">Total Students</div>
    <div class="stat-value" id="rStatStudents">0</div>
    <div class="stat-icon" style="color:var(--teal)"><i class="fas fa-user-graduate"></i></div>
  </div>
  <div class="stat-card" style="--accent:var(--success)">
    <div class="stat-label">Grades Encoded</div>
    <div class="stat-value text-teal" id="rStatGraded" style="font-size:20px">0</div>
    <div class="stat-sub" id="rStatGradedSub" style="font-size:11px;color:var(--text-muted);margin-top:2px">of enrolled subjects</div>
    <div class="stat-icon" style="color:var(--success)"><i class="fas fa-star-half-alt"></i></div>
  </div>
  <div class="stat-card" style="--accent:var(--gold)">
    <div class="stat-label">School GWA</div>
    <div class="stat-value" id="rStatGwa">—</div>
    <div class="stat-icon" style="color:var(--gold)"><i class="fas fa-chart-line"></i></div>
  </div>
  <div class="stat-card" style="--accent:var(--danger)">
    <div class="stat-label">Pass Rate</div>
    <div class="stat-value" id="rStatPass">—</div>
    <div class="stat-icon" style="color:var(--danger)"><i class="fas fa-check-circle"></i></div>
  </div>
</div>

<div class="table-card" id="reportTableCard">
  <div class="table-header">
    <div class="table-title"><i class="fas fa-chart-bar" style="color:var(--gold);margin-right:8px"></i>Grade Summary Report</div>
    <span id="reportSortInfo" class="text-muted" style="font-size:12px"></span>
  </div>
  <div id="reportContent">
    <div class="empty-state"><i class="fas fa-chart-bar"></i><p>Select a school year to generate the report</p></div>
  </div>
</div>

<!-- ===== PRINT GRADE REPORT MODAL ===== -->
<div class="modal-overlay" id="printGradeModal">
  <div class="modal modal-xl">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-print" style="color:var(--teal);margin-right:8px"></i>Print Grade Report</div>
      <button class="modal-close" onclick="closeModal('printGradeModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <!-- Step 1: Select filters -->
      <div id="printStep1">
        <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:20px">
          <div style="flex:1;min-width:220px">
            <label class="form-label">School Year / Semester</label>
            <select class="filter-select" id="printSYSelect" onchange="loadPrintSchoolYear()" style="width:100%">
              <option value="">Select School Year</option>
              <option value="all">All School Years &amp; Semesters</option>
            </select>
          </div>
        </div>
        <div style="margin-bottom:20px">
          <label class="form-label">Search Student (Name or ID)</label>
          <div class="search-bar" style="width:100%;position:relative">
            <i class="fas fa-search"></i>
            <input type="text" id="printStudentSearch" placeholder="Type name or school ID..." oninput="debounceStudentSearch()" autocomplete="off">
          </div>
          <div id="studentDropdown" style="display:none;background:var(--navy-card);border:1px solid var(--border);border-radius:8px;max-height:220px;overflow-y:auto;margin-top:4px;z-index:999;position:relative"></div>
        </div>
        <div id="selectedStudentBadge" style="display:none;background:rgba(0,210,200,0.08);border:1px solid var(--teal);border-radius:8px;padding:12px 16px;display:none;align-items:center;gap:12px;margin-bottom:20px">
          <i class="fas fa-user-graduate" style="color:var(--teal);font-size:18px"></i>
          <div>
            <div style="font-weight:700;font-size:14px" id="selStudentName"></div>
            <div style="font-size:12px;color:var(--text-muted)" id="selStudentInfo"></div>
          </div>
          <button class="btn btn-sm btn-secondary" style="margin-left:auto" onclick="clearSelectedStudent()"><i class="fas fa-times"></i></button>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('printGradeModal')">Cancel</button>
      <button class="btn btn-primary" id="btnGeneratePrint" onclick="generatePrintReport()" disabled>
        <i class="fas fa-print"></i> Generate & Print
      </button>
    </div>
  </div>
</div>

<!-- ===== PRINTABLE REPORT (hidden, shown on print) ===== -->
<div id="printableReport" style="display:none">
  <div id="printReportContent"></div>
</div>

<!-- Student Grades Detail Modal -->
<div class="modal-overlay" id="studentGradesModal">
  <div class="modal modal-xl">
    <div class="modal-header">
      <div class="modal-title" id="studentGradesTitle">Student Grades</div>
      <button class="modal-close" onclick="closeModal('studentGradesModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <div id="studentGradesContent"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('studentGradesModal')">Close</button>
    </div>
  </div>
</div>

<style>
@media print {
  body * { visibility: hidden !important; }
  #printableReport, #printableReport * { visibility: visible !important; }
  #printableReport {
    display: block !important;
    position: fixed;
    top: 0; left: 0;
    width: 100%;
    background: white;
    color: black;
    padding: 24px;
    z-index: 99999;
  }
  .print-header { text-align:center; margin-bottom:20px; }
  .print-school { font-size:18px; font-weight:700; }
  .print-title { font-size:15px; font-weight:600; margin-top:4px; }
  .print-sub { font-size:12px; margin-top:2px; color:#555; }
  .print-info-grid { display:flex; gap:24px; border:1px solid #ccc; border-radius:8px; padding:12px 16px; margin-bottom:16px; }
  .print-info-item { flex:1; }
  .print-info-label { font-size:10px; text-transform:uppercase; color:#888; letter-spacing:0.5px; }
  .print-info-value { font-size:13px; font-weight:600; }
  .print-table { width:100%; border-collapse:collapse; font-size:12px; }
  .print-table th { background:#f0f0f0; padding:8px 10px; text-align:left; border:1px solid #ccc; font-size:11px; text-transform:uppercase; }
  .print-table td { padding:7px 10px; border:1px solid #ddd; }
  .print-table tr:nth-child(even) td { background:#fafafa; }
  .print-summary { display:flex; gap:16px; margin-bottom:16px; }
  .print-sum-box { flex:1; border:1px solid #ccc; border-radius:6px; padding:10px; text-align:center; }
  .print-sum-val { font-size:22px; font-weight:700; }
  .print-sum-label { font-size:11px; color:#888; }
  .print-footer { margin-top:24px; display:flex; justify-content:space-between; font-size:11px; color:#888; }
  .print-sig { text-align:center; }
  .print-sig-line { border-top:1px solid #333; padding-top:4px; margin-top:24px; width:160px; margin-left:auto; margin-right:auto; font-size:11px; }
}
.sort-icon { font-size:11px; color:var(--text-muted); margin-left:4px; }
.sortable { cursor:pointer; user-select:none; }
.sortable:hover { background:rgba(255,255,255,0.04); }
.student-result-item { padding:10px 14px; cursor:pointer; border-bottom:1px solid rgba(255,255,255,0.04); display:flex; align-items:center; gap:10px; }
.student-result-item:hover { background:rgba(0,210,200,0.08); }
.student-result-item:last-child { border-bottom:none; }
@media(max-width:768px){
  div[style*="display:flex"][style*="margin-bottom:20px"]{ flex-direction:column;align-items:stretch; }
  .filter-select,.search-bar,.btn{ width:100%!important;min-width:unset!important;box-sizing:border-box; }
  table th:nth-child(7),table td:nth-child(7),
  table th:nth-child(8),table td:nth-child(8){ display:none; }
}
</style>

<?php
$extra_js = <<<'JS'
<script>
let filterTimer, searchTimer;
let reportData = [];
let rSortCol = 'last_name';
let rSortDir = 'asc';
let currentSYId = '';
let allSchoolYears = [];
// Print state
let selectedStudent = null;
let printSYId = null;

// ===== MAIN REPORT =====
function rSortTable(col) {
  if (rSortCol === col) rSortDir = rSortDir === 'asc' ? 'desc' : 'asc';
  else { rSortCol = col; rSortDir = 'asc'; }
  document.querySelectorAll('.rsort-icon').forEach(el => el.textContent = '↕');
  const icon = document.getElementById('rsort-' + col);
  if (icon) icon.textContent = rSortDir === 'asc' ? '↑' : '↓';
  renderReportTable(reportData);
}

async function loadSchoolYears() {
  const data = await apiFetch('api/users.php?action=school_years');
  const sel = document.getElementById('schoolYearSelect');
  const pSel = document.getElementById('printSYSelect');
  if (data.success) {
    allSchoolYears = data.data;
    // Default main report to "All School Years" (value=0)
    let printDefaultId = '';
    const active = data.data.find(sy => sy.is_active);
    if (active) printDefaultId = String(active.id);

    data.data.forEach(sy => {
      const label = `${sy.year_label} — ${sy.semester}${sy.is_active?' (Active)':''}`;
      const opt = document.createElement('option');
      opt.value = sy.id;
      opt.textContent = label;
      sel.appendChild(opt);

      const opt2 = document.createElement('option');
      opt2.value = sy.id;
      opt2.textContent = label;
      if (String(sy.id) == printDefaultId) opt2.selected = true;
      pSel.appendChild(opt2);
    });
    // Main report defaults to "All School Years"
    sel.value = '0';
    loadReport();
  }
}

async function loadReport() {
  const syId    = document.getElementById('schoolYearSelect').value;
  const content = document.getElementById('reportContent');
  currentSYId = syId;
  content.innerHTML = '<div style="text-align:center;padding:40px"><div class="spinner"></div></div>';
  // syId '0' means all school years; pass school_year_id=0 to API
  const params = new URLSearchParams({ action:'summary', school_year_id: syId || '0' });
  const data   = await apiFetch(`api/grades.php?${params}`);
  if (!data.success) { showToast(data.message,'error'); return; }

  reportData = data.data;
  const students = data.data;
  const withGrades = students.filter(s => s.graded_subjects > 0);
  const gwas = withGrades.filter(s => s.gwa).map(s => parseFloat(s.gwa));
  const schoolGwa = gwas.length ? (gwas.reduce((a,b)=>a+b,0)/gwas.length).toFixed(2) : '—';
  const totalPassed = students.reduce((s,x)=>s+parseInt(x.passed||0),0);
  const totalFailed = students.reduce((s,x)=>s+parseInt(x.failed||0),0);
  const passRate = (totalPassed+totalFailed) > 0 ? Math.round(totalPassed/(totalPassed+totalFailed)*100)+'%' : '—';

  // Graded subjects: sum of all graded subjects across all students / total enrolled subjects
  const totalGradedSubj = students.reduce((s,x)=>s+parseInt(x.graded_subjects||0),0);
  const totalEnrolledSubj = students.reduce((s,x)=>s+parseInt(x.total_enrolled_subjects||0),0);
  const gradedLabel = `${totalGradedSubj} / ${totalEnrolledSubj}`;

  document.getElementById('rStatStudents').textContent = students.length;
  document.getElementById('rStatGraded').textContent   = `${totalGradedSubj} / ${totalEnrolledSubj}`;
  document.getElementById('rStatGradedSub').textContent = `grades encoded out of enrolled subjects`;
  document.getElementById('rStatGwa').textContent      = schoolGwa !== '—' ? schoolGwa : '—';
  document.getElementById('rStatPass').textContent     = passRate;
  document.getElementById('reportStats').style.display = '';

  if (!students.length) {
    content.innerHTML = '<div class="empty-state"><i class="fas fa-user-graduate"></i><p>No student records found</p></div>';
    return;
  }
  renderReportTable(reportData);
}

function renderReportTable(students) {
  const sorted = [...students].sort((a, b) => {
    let av = a[rSortCol] ?? '', bv = b[rSortCol] ?? '';
    if (['gwa','graded_subjects','passed','failed','total_enrolled_subjects'].includes(rSortCol)) {
      av = parseFloat(av)||0; bv = parseFloat(bv)||0;
      return rSortDir === 'asc' ? av-bv : bv-av;
    }
    av = String(av).toLowerCase(); bv = String(bv).toLowerCase();
    return rSortDir === 'asc' ? av.localeCompare(bv) : bv.localeCompare(av);
  });

  const content = document.getElementById('reportContent');
  content.innerHTML = `<div class="table-wrap"><table>
    <thead><tr>
      <th>#</th>
      <th class="sortable" onclick="rSortTable('stud_no')">Student ID <span id="rsort-stud_no" class="rsort-icon sort-icon">↕</span></th>
      <th class="sortable" onclick="rSortTable('last_name')">Name <span id="rsort-last_name" class="rsort-icon sort-icon">${rSortCol==='last_name'?(rSortDir==='asc'?'↑':'↓'):'↕'}</span></th>
      <th class="sortable" onclick="rSortTable('year_level')">Year / Section <span id="rsort-year_level" class="rsort-icon sort-icon">↕</span></th>
      <th class="sortable" style="text-align:center" onclick="rSortTable('graded_subjects')">Graded <span id="rsort-graded_subjects" class="rsort-icon sort-icon">↕</span></th>
      <th class="sortable" style="text-align:center" onclick="rSortTable('gwa')">GWA <span id="rsort-gwa" class="rsort-icon sort-icon">↕</span></th>
      <th class="sortable" style="text-align:center" onclick="rSortTable('passed')">Passed <span id="rsort-passed" class="rsort-icon sort-icon">↕</span></th>
      <th class="sortable" style="text-align:center" onclick="rSortTable('failed')">Failed <span id="rsort-failed" class="rsort-icon sort-icon">↕</span></th>
      <th style="text-align:center">Standing</th>
      <th style="text-align:center">Details</th>
    </tr></thead>
    <tbody>${sorted.map((s,i) => {
      const gwa = s.gwa ? parseFloat(s.gwa).toFixed(2) : '—';
      const standing = !s.graded_subjects ? '<span class="badge badge-muted">No Grades</span>'
        : (parseInt(s.failed||0) > 0 ? '<span class="badge badge-danger">Has Failed</span>'
        : '<span class="badge badge-success">All Passed</span>');
      return `<tr>
        <td class="text-muted" style="font-size:12px">${i+1}</td>
        <td><span class="text-teal fw-600" style="font-size:13px">${s.stud_no}</span></td>
        <td class="fw-600">${s.last_name}, ${s.first_name}</td>
        <td class="text-muted" style="font-size:12px">${s.year_level} ${s.section||''}</td>
        <td style="text-align:center"><span class="text-teal">${s.graded_subjects||0}</span> <span class="text-muted" style="font-size:11px">/ ${s.total_enrolled_subjects||0}</span></td>
        <td style="text-align:center"><span class="${s.gwa&&parseFloat(s.gwa)>=75?'text-teal':'text-danger'}" style="font-weight:700">${gwa}</span></td>
        <td style="text-align:center"><span class="text-teal fw-600">${s.passed||0}</span></td>
        <td style="text-align:center"><span class="text-danger fw-600">${s.failed||0}</span></td>
        <td style="text-align:center">${standing}</td>
        <td style="text-align:center">
          <button class="btn btn-sm btn-secondary btn-icon" onclick="viewStudentGrades(${s.id},'${(s.last_name+', '+s.first_name).replace(/'/g,"\\'")}')" title="View Grades"><i class="fas fa-chart-bar"></i></button>
        </td>
      </tr>`;
    }).join('')}</tbody>
  </table></div>`;
  const icon = document.getElementById('rsort-'+rSortCol);
  if (icon) icon.textContent = rSortDir==='asc'?'↑':'↓';
}

async function viewStudentGrades(studentId, name) {
  document.getElementById('studentGradesTitle').textContent = `Grade Details — ${name}`;
  document.getElementById('studentGradesContent').innerHTML = '<div style="text-align:center;padding:40px"><div class="spinner"></div></div>';
  openModal('studentGradesModal');
  // Use student_detail to get ALL enrolled subjects (with or without grades)
  const syParam = currentSYId && currentSYId !== '0' ? currentSYId : '0';
  const data = await apiFetch(`api/grades.php?action=student_detail&student_id=${studentId}&school_year_id=${syParam}`);
  if (!data.success || data.data.length === 0) {
    document.getElementById('studentGradesContent').innerHTML = '<div class="empty-state"><i class="fas fa-star-half-alt"></i><p>No enrollment records found for this student.</p></div>';
    return;
  }
  document.getElementById('studentGradesContent').innerHTML = buildGradesHTML(data.data, currentSYId === '0' || !currentSYId);
}

function buildGradesHTML(rows, groupBySY) {
  if (!rows || rows.length === 0) return '<div class="empty-state"><i class="fas fa-star-half-alt"></i><p>No records found.</p></div>';
  const graded = rows.filter(g => g.computed_grade != null);
  const gwa = graded.length ? (graded.reduce((s,g) => s + parseFloat(g.computed_grade), 0) / graded.length) : null;
  const passed = rows.filter(g => g.remarks === 'Passed').length;
  const failed = rows.filter(g => g.remarks === 'Failed').length;
  const noGrade = rows.filter(g => !g.computed_grade).length;
  const totalUnits = rows.reduce((s,g) => s + (parseFloat(g.units)||0), 0);

  let html = '<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px">';
  html += '<div style="background:rgba(255,255,255,0.04);border-radius:10px;padding:12px 18px;flex:1;min-width:90px;text-align:center"><div class="text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">Total Enrolled</div><div style="font-size:24px;font-weight:700">' + rows.length + '</div><div class="text-muted" style="font-size:11px">' + totalUnits + ' units</div></div>';
  html += '<div style="background:rgba(255,255,255,0.04);border-radius:10px;padding:12px 18px;flex:1;min-width:90px;text-align:center"><div class="text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">GWA</div><div style="font-size:24px;font-weight:700;color:' + (gwa ? 'var(--teal)' : 'var(--text-muted)') + '">' + (gwa ? gwa.toFixed(2) : '—') + '</div><div class="text-muted" style="font-size:11px">' + graded.length + ' graded / ' + rows.length + ' subjects</div></div>';
  html += '<div style="background:rgba(0,210,200,0.07);border:1px solid rgba(0,210,200,0.2);border-radius:10px;padding:12px 18px;flex:1;min-width:90px;text-align:center"><div class="text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">Passed</div><div style="font-size:24px;font-weight:700;color:var(--teal)">' + passed + '</div></div>';
  html += '<div style="background:rgba(239,68,68,0.07);border:1px solid rgba(239,68,68,0.2);border-radius:10px;padding:12px 18px;flex:1;min-width:90px;text-align:center"><div class="text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">Failed</div><div style="font-size:24px;font-weight:700;color:var(--danger)">' + failed + '</div></div>';
  html += '<div style="background:rgba(255,255,255,0.04);border-radius:10px;padding:12px 18px;flex:1;min-width:90px;text-align:center"><div class="text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">No Grade Yet</div><div style="font-size:24px;font-weight:700;color:var(--text-muted)">' + noGrade + '</div></div>';
  html += '</div>';

  const TH = 'padding:9px 12px;font-size:11px;color:var(--text-muted);letter-spacing:.8px;text-transform:uppercase;border-bottom:1px solid var(--border);white-space:nowrap';
  const THC = TH + ';text-align:center';

  function renderRows(items) {
    let t = '';
    items.forEach((g, i) => {
      const hasGrade = g.computed_grade != null;
      const gc = hasGrade ? (parseFloat(g.computed_grade) >= (window.passingGrade||75) ? 'var(--teal)' : 'var(--danger)') : 'var(--text-muted)';
      const rb = g.remarks === 'Passed' ? 'badge-success' : (g.remarks === 'Failed' ? 'badge-danger' : 'badge-muted');
      const rText = g.remarks || (hasGrade ? 'Graded' : 'No Grade');
      const fmt = v => v != null ? parseFloat(v).toFixed(2) : '<span style="color:var(--text-muted)">—</span>';
      t += `<tr>
        <td style="padding:9px 12px;font-size:12px;color:var(--text-muted);border-bottom:1px solid rgba(255,255,255,0.04)">${i+1}</td>
        <td style="padding:9px 12px;border-bottom:1px solid rgba(255,255,255,0.04)"><span style="font-weight:700;font-size:13px;color:var(--teal)">${g.subject_code}</span></td>
        <td style="padding:9px 12px;border-bottom:1px solid rgba(255,255,255,0.04);font-size:13px">${g.subject_name}</td>
        <td style="padding:9px 12px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.04);font-size:12px;color:var(--text-muted)">${g.units}</td>
        <td style="padding:9px 12px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.04)">${fmt(g.prelim)}</td>
        <td style="padding:9px 12px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.04)">${fmt(g.midterm)}</td>
        <td style="padding:9px 12px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.04)">${fmt(g.pre_final)}</td>
        <td style="padding:9px 12px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.04)">${fmt(g.final_grade)}</td>
        <td style="padding:9px 12px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.04)"><span style="font-size:15px;font-weight:700;color:${gc}">${hasGrade ? parseFloat(g.computed_grade).toFixed(2) : '—'}</span></td>
        <td style="padding:9px 12px;text-align:center;border-bottom:1px solid rgba(255,255,255,0.04)"><span class="badge ${rb}">${rText}</span></td>
      </tr>`;
    });
    return t;
  }

  function tableWrap(items) {
    return `<div class="table-wrap"><table style="width:100%;border-collapse:collapse">
      <thead><tr style="background:rgba(255,255,255,0.02)">
        <th style="${TH}">#</th>
        <th style="${TH}">Code</th>
        <th style="${TH}">Subject Name</th>
        <th style="${THC}">Units</th>
        <th style="${THC}">Prelim</th>
        <th style="${THC}">Midterm</th>
        <th style="${THC}">Pre-Final</th>
        <th style="${THC}">Final</th>
        <th style="${THC}">Grade</th>
        <th style="${THC}">Remarks</th>
      </tr></thead>
      <tbody>${renderRows(items)}</tbody>
    </table></div>`;
  }

  if (groupBySY) {
    const groupOrder = [];
    const grouped = {};
    rows.forEach(g => {
      const key = String(g.school_year_id);
      if (!grouped[key]) { grouped[key] = { label: g.year_label, sem: g.semester, items: [] }; groupOrder.push(key); }
      grouped[key].items.push(g);
    });
    groupOrder.forEach(key => {
      const grp = grouped[key];
      const grpGraded = grp.items.filter(g => g.computed_grade != null).length;
      html += `<div style="margin-bottom:24px">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;padding:8px 14px;background:rgba(0,210,200,0.07);border-left:3px solid var(--teal);border-radius:0 8px 8px 0">
          <i class="fas fa-calendar-alt" style="color:var(--teal);font-size:13px"></i>
          <span style="font-weight:700;font-size:14px">${grp.label} — ${grp.sem}</span>
          <span class="text-muted" style="font-size:12px;margin-left:auto">${grpGraded} graded / ${grp.items.length} subjects</span>
        </div>
        ${tableWrap(grp.items)}
      </div>`;
    });
  } else {
    html += tableWrap(rows);
  }
  return html;
}

// ===== PRINT MODAL =====
function openPrintModal() {
  selectedStudent = null;
  // Default print modal to active SY
  const active = allSchoolYears.find(sy => sy.is_active);
  if (active) {
    document.getElementById('printSYSelect').value = active.id;
    printSYId = String(active.id);
  } else if (allSchoolYears.length > 0) {
    document.getElementById('printSYSelect').value = allSchoolYears[0].id;
    printSYId = String(allSchoolYears[0].id);
  } else {
    printSYId = null;
    document.getElementById('printSYSelect').value = '';
  }
  document.getElementById('printStudentSearch').value = '';
  document.getElementById('studentDropdown').style.display = 'none';
  document.getElementById('selectedStudentBadge').style.display = 'none';
  document.getElementById('btnGeneratePrint').disabled = true;
  openModal('printGradeModal');
}

function loadPrintSchoolYear() {
  const val = document.getElementById('printSYSelect').value;
  printSYId = val || null;
  checkPrintReady();
}

function checkPrintReady() {
  const ready = selectedStudent && printSYId;
  document.getElementById('btnGeneratePrint').disabled = !ready;
}

function debounceStudentSearch() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(doStudentSearch, 300);
}

async function doStudentSearch() {
  const q = document.getElementById('printStudentSearch').value.trim();
  const dd = document.getElementById('studentDropdown');
  if (q.length < 2) { dd.style.display = 'none'; return; }
  const data = await apiFetch(`api/grades.php?action=search_students&q=${encodeURIComponent(q)}`);
  if (!data.success || !data.data.length) {
    dd.innerHTML = '<div style="padding:12px 16px;color:var(--text-muted);font-size:13px">No students found</div>';
    dd.style.display = 'block';
    return;
  }
  dd.innerHTML = data.data.map(s => `
    <div class="student-result-item" onclick="selectStudent(${JSON.stringify(s).replace(/"/g,'&quot;')})">
      <i class="fas fa-user-graduate" style="color:var(--teal);font-size:15px"></i>
      <div>
        <div style="font-weight:600;font-size:13px">${s.last_name}, ${s.first_name}</div>
        <div style="font-size:12px;color:var(--text-muted)">${s.student_id} &bull; ${s.year_level} &bull; ${s.section||'—'}</div>
      </div>
    </div>`).join('');
  dd.style.display = 'block';
}

function selectStudent(s) {
  selectedStudent = s;
  document.getElementById('printStudentSearch').value = '';
  document.getElementById('studentDropdown').style.display = 'none';
  const badge = document.getElementById('selectedStudentBadge');
  badge.style.display = 'flex';
  document.getElementById('selStudentName').textContent = `${s.last_name}, ${s.first_name}`;
  document.getElementById('selStudentInfo').textContent = `${s.student_id} · ${s.year_level} · ${s.section||'—'}`;
  checkPrintReady();
}

function clearSelectedStudent() {
  selectedStudent = null;
  document.getElementById('selectedStudentBadge').style.display = 'none';
  checkPrintReady();
}

async function generatePrintReport() {
  if (!selectedStudent || !printSYId) return;
  const btn = document.getElementById('btnGeneratePrint');
  btn.disabled = true;
  btn.innerHTML = '<div class="spinner" style="width:16px;height:16px;border-width:2px;display:inline-block;vertical-align:middle;margin-right:8px"></div> Loading...';

  const syRes = await apiFetch('api/users.php?action=school_years');
  const allSY = syRes.data || [];

  let allGrades = [];
  let syLabel = '';

  if (printSYId === 'all') {
    syLabel = 'All School Years & Semesters';
    // Use student_detail to get ALL enrolled subjects (graded + ungraded) across all school years
    const res = await apiFetch(`api/grades.php?action=student_detail&student_id=${selectedStudent.id}&school_year_id=0`);
    if (res.success && res.data) {
      allGrades = res.data;
    }
  } else {
    // Use student_detail to get ALL enrolled subjects (graded + ungraded) for this SY
    const res = await apiFetch(`api/grades.php?action=student_detail&student_id=${selectedStudent.id}&school_year_id=${printSYId}`);
    const sy = allSY.find(s => String(s.id) == printSYId) || {};
    syLabel = sy.year_label ? `${sy.year_label} — ${sy.semester}` : '';
    if (res.success) {
      allGrades = (res.data || []);
    }
  }

  btn.disabled = false;
  btn.innerHTML = '<i class="fas fa-print"></i> Generate & Print';

  const grades = allGrades;
  const graded = grades.filter(g => g.computed_grade);
  const gwa = graded.length ? (graded.reduce((s, g) => s + parseFloat(g.computed_grade), 0) / graded.length) : null;
  const passed = grades.filter(g => g.remarks === 'Passed').length;
  const failed = grades.filter(g => g.remarks === 'Failed').length;
  const standing = failed > 0 ? 'Has Failed Subject(s)' : (passed > 0 ? 'Good Standing' : 'No Grades Recorded');

  let rows = '';
  if (printSYId === 'all') {
    // Group by school_year_id (which is in each grade row from the API)
    const groupOrder = [];
    const grouped = {};
    grades.forEach(g => {
      // Use school_year_id as key; fall back to year_label+semester combo
      const key = g.school_year_id ? String(g.school_year_id) : `${g.year_label}_${g.semester}`;
      if (!grouped[key]) {
        grouped[key] = { label: g.year_label || '', sem: g.semester || '', items: [] };
        groupOrder.push(key);
      }
      grouped[key].items.push(g);
    });
    if (groupOrder.length === 0) {
      rows = `<tr><td colspan="9" style="text-align:center;padding:20px;color:#888">No grades recorded.</td></tr>`;
    } else {
      groupOrder.forEach(key => {
        const group = grouped[key];
        rows += `<tr><td colspan="9" style="background:#e8f5f4;font-weight:700;font-size:12px;padding:7px 10px;color:#0f766e;border:1px solid #ccc">
          &#128197; ${group.label} — ${group.sem}
        </td></tr>`;
        group.items.forEach(g => {
          const prelim    = g.prelim      != null ? parseFloat(g.prelim).toFixed(2)      : '—';
          const midterm   = g.midterm     != null ? parseFloat(g.midterm).toFixed(2)     : '—';
          const prefinal  = g.pre_final   != null ? parseFloat(g.pre_final).toFixed(2)   : '—';
          const final_g   = g.final_grade != null ? parseFloat(g.final_grade).toFixed(2) : '—';
          const computed  = g.computed_grade != null ? parseFloat(g.computed_grade).toFixed(2) : '—';
          rows += `<tr>
            <td>${g.subject_code}</td>
            <td>${g.subject_name}</td>
            <td>${g.units}</td>
            <td style="text-align:center">${prelim}</td>
            <td style="text-align:center">${midterm}</td>
            <td style="text-align:center">${prefinal}</td>
            <td style="text-align:center">${final_g}</td>
            <td style="text-align:center;font-weight:700">${computed}</td>
            <td style="text-align:center">${g.remarks || 'No Grade'}</td>
          </tr>`;
        });
      });
    }
  } else {
    rows = grades.length ? grades.map(g => {
      const prelim    = g.prelim      != null ? parseFloat(g.prelim).toFixed(2)      : '—';
      const midterm   = g.midterm     != null ? parseFloat(g.midterm).toFixed(2)     : '—';
      const prefinal  = g.pre_final   != null ? parseFloat(g.pre_final).toFixed(2)   : '—';
      const final_g   = g.final_grade != null ? parseFloat(g.final_grade).toFixed(2) : '—';
      const computed  = g.computed_grade != null ? parseFloat(g.computed_grade).toFixed(2) : '—';
      return `<tr>
        <td>${g.subject_code}</td>
        <td>${g.subject_name}</td>
        <td>${g.units}</td>
        <td style="text-align:center">${prelim}</td>
        <td style="text-align:center">${midterm}</td>
        <td style="text-align:center">${prefinal}</td>
        <td style="text-align:center">${final_g}</td>
        <td style="text-align:center;font-weight:700">${computed}</td>
        <td style="text-align:center">${g.remarks || 'No Grade'}</td>
      </tr>`;
    }).join('') :
      `<tr><td colspan="9" style="text-align:center;padding:20px;color:#888">No grades recorded for this school year.</td></tr>`;
  }

  const now = new Date().toLocaleDateString('en-PH', { year: 'numeric', month: 'long', day: 'numeric' });
  document.getElementById('printReportContent').innerHTML = `
    <div class="print-header">
      <div class="print-school">STI College</div>
      <div class="print-title">Official Grade Report</div>
      <div class="print-sub">${syLabel}</div>
    </div>
    <div class="print-info-grid">
      <div class="print-info-item">
        <div class="print-info-label">Student Name</div>
        <div class="print-info-value">${selectedStudent.last_name}, ${selectedStudent.first_name}</div>
      </div>
      <div class="print-info-item">
        <div class="print-info-label">School ID</div>
        <div class="print-info-value">${selectedStudent.student_id}</div>
      </div>
      <div class="print-info-item">
        <div class="print-info-label">Year Level</div>
        <div class="print-info-value">${selectedStudent.year_level}</div>
      </div>
      <div class="print-info-item">
        <div class="print-info-label">Section</div>
        <div class="print-info-value">${selectedStudent.section || '—'}</div>
      </div>
    </div>
    <div class="print-summary">
      <div class="print-sum-box">
        <div class="print-sum-val">${grades.length}</div>
        <div class="print-sum-label">Total Subjects</div>
      </div>
      <div class="print-sum-box">
        <div class="print-sum-val">${gwa ? gwa.toFixed(2) : '—'}</div>
        <div class="print-sum-label">General Weighted Average</div>
      </div>
      <div class="print-sum-box">
        <div class="print-sum-val">${passed}</div>
        <div class="print-sum-label">Subjects Passed</div>
      </div>
      <div class="print-sum-box">
        <div class="print-sum-val">${failed}</div>
        <div class="print-sum-label">Subjects Failed</div>
      </div>
      <div class="print-sum-box">
        <div class="print-sum-val" style="font-size:14px">${standing}</div>
        <div class="print-sum-label">Academic Standing</div>
      </div>
    </div>
    <table class="print-table">
      <thead><tr>
        <th>Code</th><th>Subject</th><th>Units</th>
        <th>Prelim</th><th>Midterm</th><th>Pre-Final</th><th>Final</th>
        <th>Grade</th><th>Remarks</th>
      </tr></thead>
      <tbody>${rows}</tbody>
    </table>
    <div class="print-footer">
      <div>Date Printed: ${now}</div>
      <div class="print-sig">
        <div class="print-sig-line">Registrar's Signature / Date</div>
      </div>
    </div>`;

  document.getElementById('printableReport').style.display = 'block';
  closeModal('printGradeModal');
  setTimeout(() => {
    window.print();
    document.getElementById('printableReport').style.display = 'none';
  }, 300);
}

// Hide dropdown when clicking outside
document.addEventListener('click', e => {
  const dd = document.getElementById('studentDropdown');
  if (dd && !dd.contains(e.target) && e.target.id !== 'printStudentSearch') {
    dd.style.display = 'none';
  }
});

loadSchoolYears();
</script>
JS;
require_once 'includes/footer.php';
?>

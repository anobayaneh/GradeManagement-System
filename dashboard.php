<?php
$page_title = 'Dashboard';
$breadcrumb = 'Overview & Statistics';
require_once 'includes/header.php';
?>

<!-- School Year Context Banner -->
<div id="syBanner" style="background:rgba(20,184,166,0.1);border:1px solid rgba(20,184,166,0.3);border-radius:10px;padding:10px 16px;margin-bottom:18px;align-items:center;gap:10px;font-size:13px;display:none">
  <i class="fas fa-calendar-alt" style="color:var(--teal)"></i>
  <span>Current Active Semester: <strong id="syBannerLabel" style="color:var(--teal)">—</strong></span>
</div>

<div class="stat-grid" id="statsGrid">
  <div class="stat-card" style="--accent:var(--teal)" title="Total active students enrolled in the system">
    <div class="stat-label">Total Students</div>
    <div class="stat-value" id="statStudents">—</div>
    <div class="stat-sub" id="statStudentsSub">Active students</div>
    <div class="stat-icon" style="color:var(--teal)"><i class="fas fa-user-graduate"></i></div>
  </div>
  <div class="stat-card" style="--accent:var(--blue)" title="Subjects active in the current semester">
    <div class="stat-label">Subjects</div>
    <div class="stat-value" id="statSubjects">—</div>
    <div class="stat-sub">Active this semester</div>
    <div class="stat-icon" style="color:var(--blue)"><i class="fas fa-book-open"></i></div>
  </div>
  <div class="stat-card" style="--accent:var(--gold)" title="Number of grade entries with a computed grade for the active school year">
    <div class="stat-label">Graded Entries</div>
    <div class="stat-value" id="statGraded">—</div>
    <div class="stat-sub">This semester</div>
    <div class="stat-icon" style="color:var(--gold)"><i class="fas fa-star-half-alt"></i></div>
  </div>
  <div class="stat-card" style="--accent:var(--success)" id="passedCard">
    <div class="stat-label">Passed</div>
    <div class="stat-value text-teal" id="statPassed">—</div>
    <div class="stat-sub" id="passedSub">Grade entries passing</div>
    <div class="stat-icon" style="color:var(--success)"><i class="fas fa-check-circle"></i></div>
  </div>
  <div class="stat-card" style="--accent:var(--danger)" id="failedCard">
    <div class="stat-label">Failed</div>
    <div class="stat-value text-danger" id="statFailed">—</div>
    <div class="stat-sub" id="failedSub">Grade entries failing</div>
    <div class="stat-icon" style="color:var(--danger)"><i class="fas fa-times-circle"></i></div>
  </div>
  <div class="stat-card" style="--accent:var(--purple)" title="School-wide grade weighted average for this semester">
    <div class="stat-label">Average Grade</div>
    <div class="stat-value" id="statAvg">—</div>
    <div class="stat-sub">School-wide GWA</div>
    <div class="stat-icon" style="color:var(--purple)"><i class="fas fa-chart-line"></i></div>
  </div>
  <?php if (isAdmin()): ?>
  <div class="stat-card" style="--accent:var(--warning)" title="Active faculty members">
    <div class="stat-label">Teachers</div>
    <div class="stat-value" id="statTeachers">—</div>
    <div class="stat-sub">Active faculty</div>
    <div class="stat-icon" style="color:var(--warning)"><i class="fas fa-chalkboard-teacher"></i></div>
  </div>
  <?php endif; ?>
</div>



<!-- Quick Actions -->
<div class="quick-actions">
  <?php if (isAdmin()): ?>
  <a href="students.php" class="btn btn-secondary"><i class="fas fa-user-plus"></i> Add Student</a>
  <?php endif; ?>
  <a href="grades.php" class="btn btn-primary"><i class="fas fa-edit"></i> Encode Grades</a>
  <a href="reports.php" class="btn btn-secondary"><i class="fas fa-chart-bar"></i> View Reports</a>
  <?php if (isAdmin()): ?>
  <a href="subjects.php" class="btn btn-secondary"><i class="fas fa-book-plus"></i> Add Subject</a>
  <?php endif; ?>
  <button class="btn btn-secondary" onclick="openPrintReport()"><i class="fas fa-print"></i> Print Grade Report</button>
</div>

<!-- Main Dashboard Grid -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px" class="dash-grid">

  <!-- Top 10 Students -->
  <div class="table-card dash-card">
    <div class="table-header dash-card-header" style="flex-wrap:wrap;gap:8px;cursor:pointer" onclick="toggleDashCard(this)">
      <div class="table-title"><i class="fas fa-trophy" style="color:var(--gold);margin-right:8px"></i>Top Performing Students</div>
      <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
        <select class="form-select" id="topSection" style="font-size:11px;padding:4px 8px;height:28px;min-width:90px" onchange="loadTopStudents()" onclick="event.stopPropagation()">
          <option value="">All Sections</option>
        </select>
        <select class="form-select" id="topSubject" style="font-size:11px;padding:4px 8px;height:28px;min-width:110px" onchange="loadTopStudents()" onclick="event.stopPropagation()">
          <option value="">All Subjects</option>
        </select>
        <i class="fas fa-chevron-down dash-chevron" style="color:var(--text-muted);transition:transform 0.2s"></i>
      </div>
    </div>
    <div class="dash-card-body">
    <div class="table-wrap">
      <table>
        <thead><tr><th style="width:40px">Rank</th><th>Student</th><th>Section</th><th>GWA</th></tr></thead>
        <tbody id="topStudentsBody">
          <tr class="loading-row"><td colspan="4"><div class="spinner"></div></td></tr>
        </tbody>
      </table>
    </div>
    </div>
  </div>

  <!-- At-Risk Students -->
  <div class="table-card dash-card">
    <div class="table-header dash-card-header" style="cursor:pointer" onclick="toggleDashCard(this)">
      <div class="table-title"><i class="fas fa-exclamation-triangle" style="color:var(--danger);margin-right:8px"></i>At-Risk Students <span style="font-size:11px;color:var(--text-muted);font-weight:400">Below Passing</span></div>
      <i class="fas fa-chevron-down dash-chevron" style="color:var(--text-muted);transition:transform 0.2s"></i>
    </div>
    <div class="dash-card-body">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Student</th><th>Section</th><th>GWA</th><th>Failed Subj.</th></tr></thead>
        <tbody id="atRiskBody">
          <tr class="loading-row"><td colspan="4"><div class="spinner"></div></td></tr>
        </tbody>
      </table>
    </div>
    </div>
  </div>

</div>

<!-- Grade Distribution + Recent -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px" class="dash-grid">

  <!-- Grade Distribution Table -->
  <div class="table-card dash-card">
    <div class="table-header dash-card-header" style="cursor:pointer" onclick="toggleDashCard(this)">
      <div class="table-title"><i class="fas fa-chart-bar" style="color:var(--blue);margin-right:8px"></i>Grade Distribution</div>
      <i class="fas fa-chevron-down dash-chevron" style="color:var(--text-muted);transition:transform 0.2s"></i>
    </div>
    <div class="dash-card-body">
    <div id="gradeDistWrap" style="padding:16px">
      <div style="text-align:center"><div class="spinner"></div></div>
    </div>
    </div>
  </div>

  <!-- Recent Students -->
  <div class="table-card dash-card">
    <div class="table-header dash-card-header" style="cursor:pointer" onclick="toggleDashCard(this)">
      <div class="table-title"><i class="fas fa-user-graduate" style="color:var(--teal);margin-right:8px"></i>Recent Students</div>
      <div style="display:flex;align-items:center;gap:8px">
        <?php if (isAdmin()): ?>
        <a href="students.php" class="btn btn-sm btn-secondary" onclick="event.stopPropagation()">View All</a>
        <?php endif; ?>
        <i class="fas fa-chevron-down dash-chevron" style="color:var(--text-muted);transition:transform 0.2s"></i>
      </div>
    </div>
    <div class="dash-card-body">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Student</th><th>ID</th><th>Year / Section</th></tr></thead>
        <tbody id="recentStudents">
          <tr class="loading-row"><td colspan="3"><div class="spinner"></div></td></tr>
        </tbody>
      </table>
    </div>
    </div>
  </div>

</div>

<!-- Recent Activity -->
<div class="table-card dash-card">
  <div class="table-header dash-card-header" style="cursor:pointer" onclick="toggleDashCard(this)">
    <div class="table-title"><i class="fas fa-history" style="color:var(--gold);margin-right:8px"></i>Recent Activity</div>
    <i class="fas fa-chevron-down dash-chevron" style="color:var(--text-muted);transition:transform 0.2s"></i>
  </div>
  <div class="dash-card-body">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Action</th><th>User</th><th>Description</th><th>Time</th></tr></thead>
      <tbody id="recentActivity">
        <tr class="loading-row"><td colspan="4"><div class="spinner"></div></td></tr>
      </tbody>
    </table>
  </div>
  </div>
</div>

<!-- Print Report Modal -->
<div class="modal-overlay" id="printModal">
  <div class="modal" style="max-width:500px">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-print" style="margin-right:8px"></i>Print Grade Report</div>
      <button class="modal-close" onclick="closeModal('printModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">School Year / Semester</label>
        <select class="form-select" id="printSY"></select>
      </div>
      <div class="form-group">
        <label class="form-label">Report Type</label>
        <select class="form-select" id="printType">
          <option value="summary">Summary Report (Stats + Distribution + Top Students)</option>
          <option value="full">Full Grade Report (All Students)</option>
          <option value="atrisk">At-Risk Students Report</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Section Filter (optional)</label>
        <select class="form-select" id="printSection">
          <option value="">All Sections</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('printModal')">Cancel</button>
      <button class="btn btn-primary" onclick="generatePrintReport()"><i class="fas fa-print"></i> Generate & Print</button>
    </div>
  </div>
</div>

<style>
@media (max-width:900px) { .dash-grid { grid-template-columns: 1fr !important; } }
.dash-card-header { border-bottom: 1px solid var(--border); transition: border-color 0.15s; }
.dash-card-header.collapsed { border-bottom: none; }
.dash-card-header:hover { background: rgba(255,255,255,0.03); }
.dash-card-body { overflow: hidden; transition: max-height 0.28s cubic-bezier(0.4,0,0.2,1), opacity 0.22s ease; max-height: 2000px; opacity: 1; }
.dash-card-body.collapsed { max-height: 0 !important; opacity: 0; pointer-events: none; }
.dash-card.card-collapsed { overflow: hidden; }
.dash-card.card-collapsed .dash-card-header { border-bottom: none; }
.stat-card[onclick] { cursor: pointer; }
.stat-card[onclick]:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(0,0,0,0.3); }
.rank-badge { display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;font-size:11px;font-weight:700 }
.rank-1 { background:rgba(245,200,66,0.25);color:var(--gold) }
.rank-2 { background:rgba(148,163,184,0.2);color:#94a3b8 }
.rank-3 { background:rgba(205,127,50,0.2);color:#cd7f32 }
.rank-other { background:rgba(255,255,255,0.06);color:var(--text-muted) }
.dist-bar { height:8px;border-radius:4px;background:rgba(20,184,166,0.7);transition:width 0.6s ease }
.dist-row { display:flex;align-items:center;gap:12px;padding:8px 0;border-bottom:1px solid var(--border) }
.dist-row:last-child { border-bottom:none }
.dist-range { min-width:70px;font-size:12px;font-weight:600 }
.dist-bar-wrap { flex:1;background:rgba(255,255,255,0.05);border-radius:4px;overflow:hidden }
.dist-count { min-width:30px;text-align:right;font-size:12px;color:var(--text-muted) }
</style>

<?php
$extra_js = <<<'JS'
<script>
let chartInstance = null;

function toggleDashCard(headerEl) {
  const card = headerEl.closest('.dash-card');
  const body = card.querySelector('.dash-card-body');
  const chevron = headerEl.querySelector('.dash-chevron');
  const isOpen = !card.classList.contains('card-collapsed');
  if (isOpen) {
    body.classList.add('collapsed');
    card.classList.add('card-collapsed');
    headerEl.classList.add('collapsed');
    if (chevron) chevron.style.transform = 'rotate(-90deg)';
  } else {
    body.classList.remove('collapsed');
    card.classList.remove('card-collapsed');
    headerEl.classList.remove('collapsed');
    if (chevron) chevron.style.transform = 'rotate(0deg)';
  }
}
let statsData = null;
let allSections = [];
let allSYOptions = [];

async function loadStats() {
  const data = await apiFetch('api/grades.php?action=stats');
  if (data.success) {
    const s = data.data;
    statsData = s;
    document.getElementById('statStudents').textContent = s.total_students;
    document.getElementById('statSubjects').textContent = s.total_subjects;
    document.getElementById('statGraded').textContent   = s.graded_entries ?? '0';
    document.getElementById('statPassed').textContent   = s.passed ?? '0';
    document.getElementById('statFailed').textContent   = s.failed ?? '0';
    document.getElementById('statAvg').textContent      = s.avg_grade ? s.avg_grade + '%' : '—';
    const t = document.getElementById('statTeachers');
    if (t) t.textContent = s.total_teachers;

    const total = parseInt(s.graded_entries) || 0;
    if (total > 0) {
      const passedPct = Math.round(parseInt(s.passed) / total * 100);
      const failedPct = Math.round(parseInt(s.failed) / total * 100);
      document.getElementById('passedSub').textContent = `${passedPct}% of graded entries`;
      document.getElementById('failedSub').textContent = `${failedPct}% of graded entries`;
    }

    if (s.active_sy_label) {
      const banner = document.getElementById('syBanner');
      document.getElementById('syBannerLabel').textContent = s.active_sy_label;
      banner.style.display = 'flex';
    }
  }
}

async function loadSections() {
  const data = await apiFetch('api/students.php?action=list&limit=200');
  if (data.success) {
    const secs = [...new Set(data.data.map(s => s.section).filter(Boolean))].sort();
    allSections = secs;
    const sel = document.getElementById('topSection');
    secs.forEach(s => { const o = document.createElement('option'); o.value = s; o.textContent = s; sel.appendChild(o); });
    const pSel = document.getElementById('printSection');
    secs.forEach(s => { const o = document.createElement('option'); o.value = s; o.textContent = s; pSel.appendChild(o); });
  }
}

async function loadSubjectOptions() {
  const data = await apiFetch('api/subjects.php?action=list');
  if (data.success) {
    const sel = document.getElementById('topSubject');
    data.data.forEach(s => {
      const o = document.createElement('option');
      o.value = s.id;
      o.textContent = s.subject_code + ' — ' + s.subject_name.substring(0, 20);
      sel.appendChild(o);
    });
  }
}

async function loadTopStudents() {
  const section = document.getElementById('topSection').value;
  const subjectId = document.getElementById('topSubject').value;
  let url = 'api/grades.php?action=top_students&limit=10';
  if (section) url += '&section=' + encodeURIComponent(section);
  if (subjectId) url += '&subject_id=' + subjectId;

  const tbody = document.getElementById('topStudentsBody');
  tbody.innerHTML = '<tr class="loading-row"><td colspan="4"><div class="spinner"></div></td></tr>';
  const data = await apiFetch(url);
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:20px;color:var(--text-muted)">No graded students found</td></tr>';
    return;
  }
  const medals = ['🥇','🥈','🥉'];
  tbody.innerHTML = data.data.map((s, i) => {
    const rankClass = i < 3 ? `rank-${i+1}` : 'rank-other';
    const medal = medals[i] || '';
    const gwaColor = s.gwa >= 90 ? 'var(--gold)' : s.gwa >= 85 ? 'var(--teal)' : s.gwa >= 75 ? 'var(--blue)' : 'var(--danger)';
    return `<tr>
      <td><span class="rank-badge ${rankClass}">${medal || s.rank}</span></td>
      <td><span class="fw-600">${s.full_name}</span></td>
      <td class="text-muted" style="font-size:12px">${s.section || '—'}</td>
      <td><span style="color:${gwaColor};font-weight:700">${s.gwa}%</span></td>
    </tr>`;
  }).join('');
}

async function loadAtRisk() {
  const tbody = document.getElementById('atRiskBody');
  const data = await apiFetch('api/grades.php?action=at_risk');
  if (!data.success || !data.data.length) {
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:20px;color:var(--text-muted)"><i class="fas fa-check-circle" style="color:var(--teal);margin-right:6px"></i>No at-risk students</td></tr>';
    return;
  }
  tbody.innerHTML = data.data.map(s => `<tr>
    <td><span class="fw-600">${s.full_name}</span><div class="text-muted" style="font-size:11px">${s.student_id}</div></td>
    <td class="text-muted" style="font-size:12px">${s.section || '—'}</td>
    <td><span style="color:var(--danger);font-weight:700">${s.gwa}%</span></td>
    <td><span class="badge badge-danger">${s.failed_subjects} subj.</span></td>
  </tr>`).join('');
}

async function loadGradeDistribution() {
  const wrap = document.getElementById('gradeDistWrap');
  const data = await apiFetch('api/grades.php?action=grade_distribution');
  if (!data.success || !data.data.length) {
    wrap.innerHTML = '<div style="text-align:center;padding:20px;color:var(--text-muted)">No grade data yet</div>';
    return;
  }
  const maxVal = Math.max(...data.data.map(d => d.students), 1);
  const colors = ['#f5c842','#14b8a6','#4f8ef7','#a78bfa','#ef4444'];
  wrap.innerHTML = data.data.map((d, i) => {
    const pct = Math.round((d.students / maxVal) * 100);
    return `<div class="dist-row">
      <div class="dist-range">${d.range}</div>
      <div class="dist-bar-wrap"><div class="dist-bar" style="width:${pct}%;background:${colors[i]}"></div></div>
      <div class="dist-count">${d.students}</div>
    </div>`;
  }).join('');
}

async function loadRecentStudents() {
  const data  = await apiFetch('api/students.php?action=list&limit=7');
  const tbody = document.getElementById('recentStudents');
  if (data.success && data.data.length > 0) {
    tbody.innerHTML = data.data.map(s => `
      <tr>
        <td><span class="fw-600">${s.last_name}, ${s.first_name}</span></td>
        <td><span class="text-muted">${s.student_id}</span></td>
        <td>${s.year_level || '—'} <span class="text-muted" style="font-size:12px">${s.section || ''}</span></td>
      </tr>`).join('');
  } else {
    tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:24px">No students found</td></tr>';
  }
}

async function loadActivity() {
  const data  = await apiFetch('api/users.php?action=activity_logs');
  const tbody = document.getElementById('recentActivity');
  if (data.success && data.data.length > 0) {
    tbody.innerHTML = data.data.slice(0, 8).map(a => {
      const d    = new Date(a.created_at);
      const time = d.toLocaleString('en-PH', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
      const actionColors = {
        LOGIN: 'var(--teal)', LOGOUT: 'var(--text-muted)',
        ADD_STUDENT: 'var(--blue)', UPDATE_STUDENT: 'var(--gold)', DELETE_STUDENT: 'var(--danger)',
        SAVE_GRADE: 'var(--purple)', BULK_SAVE_GRADES: 'var(--purple)', ADD_SUBJECT: 'var(--blue)'
      };
      const color = actionColors[a.action] || 'var(--text-muted)';
      return `<tr>
        <td><span style="color:${color};font-size:12px;font-weight:600">${a.action.replace(/_/g,' ')}</span></td>
        <td><span class="text-muted">${a.full_name || 'System'}</span></td>
        <td class="text-muted" style="font-size:12px">${a.description || '—'}</td>
        <td><span class="text-muted" style="font-size:12px">${time}</span></td>
      </tr>`;
    }).join('');
  } else {
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:24px">No activity yet</td></tr>';
  }
}

async function openPrintReport() {
  // Load school years into select
  const data = await apiFetch('api/users.php?action=school_years');
  const sel = document.getElementById('printSY');
  sel.innerHTML = '';
  if (data.success) {
    let defaultId = null;
    data.data.forEach(sy => {
      if (sy.is_active) defaultId = sy.id;
      if (sy.year_label === '2025-2026' && sy.semester === '2nd Semester') defaultId = sy.id;
    });
    data.data.forEach(sy => {
      const o = document.createElement('option');
      o.value = sy.id;
      o.textContent = sy.year_label + ' — ' + sy.semester + (sy.is_active ? ' (Active)' : '');
      if (sy.id == defaultId) o.selected = true;
      sel.appendChild(o);
    });
  }
  openModal('printModal');
}

async function generatePrintReport() {
  const syId = document.getElementById('printSY').value;
  const type = document.getElementById('printType').value;
  const section = document.getElementById('printSection').value;

  // Fetch SY label
  const syData = await apiFetch('api/users.php?action=school_years');
  const sy = syData.data?.find(s => s.id == syId);
  const syLabel = sy ? sy.year_label + ' — ' + sy.semester : '';

  // Fetch stats
  const stats = await apiFetch(`api/grades.php?action=stats&school_year_id=${syId}`);
  const s = stats.data || {};

  let topRows = '', distRows = '', atRiskRows = '', fullGradeRows = '';

  if (type === 'summary' || type === 'full') {
    const topData = await apiFetch(`api/grades.php?action=top_students&school_year_id=${syId}&limit=10${section?'&section='+encodeURIComponent(section):''}`);
    const medals = ['🥇','🥈','🥉'];
    topRows = (topData.data||[]).map((st, i) => `
      <tr>
        <td style="text-align:center">${medals[i]||st.rank}</td>
        <td>${st.full_name}</td>
        <td>${st.section||'—'}</td>
        <td style="text-align:center;font-weight:bold;color:${st.gwa>=90?'#b45309':st.gwa>=85?'#0f766e':'#1d4ed8'}">${st.gwa}%</td>
      </tr>`).join('');

    const distData = await apiFetch(`api/grades.php?action=grade_distribution&school_year_id=${syId}`);
    distRows = (distData.data||[]).map(d => `
      <tr>
        <td>${d.range}</td>
        <td style="text-align:center">${d.students}</td>
      </tr>`).join('');
  }

  if (type === 'atrisk' || type === 'summary') {
    const arData = await apiFetch(`api/grades.php?action=at_risk&school_year_id=${syId}`);
    atRiskRows = (arData.data||[]).map(st => `
      <tr>
        <td>${st.full_name}</td>
        <td>${st.section||'—'}</td>
        <td style="text-align:center;color:#dc2626;font-weight:bold">${st.gwa}%</td>
        <td style="text-align:center">${st.failed_subjects}</td>
      </tr>`).join('') || '<tr><td colspan="4" style="text-align:center;color:#666">No at-risk students</td></tr>';
  }

  if (type === 'full') {
    const grData = await apiFetch(`api/grades.php?action=stats&school_year_id=${syId}`);
    // Get all students with grades
    const allTop = await apiFetch(`api/grades.php?action=top_students&school_year_id=${syId}&limit=100${section?'&section='+encodeURIComponent(section):''}`);
    fullGradeRows = (allTop.data||[]).map((st, i) => `
      <tr>
        <td style="text-align:center">${i+1}</td>
        <td>${st.full_name}</td>
        <td>${st.student_id||'—'}</td>
        <td>${st.section||'—'}</td>
        <td style="text-align:center;font-weight:bold">${st.gwa}%</td>
        <td style="text-align:center;color:${st.gwa>=75?'#0f766e':'#dc2626'}">${st.gwa>=75?'PASSED':'FAILED'}</td>
      </tr>`).join('');
  }

  const now = new Date().toLocaleString('en-PH',{year:'numeric',month:'long',day:'numeric',hour:'2-digit',minute:'2-digit'});
  const sectionLabel = section ? `<br><strong>Section:</strong> ${section}` : '';

  const html = `<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Grade Report — ${syLabel}</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', Arial, sans-serif; color: #1e293b; background: white; padding: 0; }
  .page { max-width: 900px; margin: 0 auto; padding: 40px; }
  .school-header { text-align:center; border-bottom: 3px solid #0f766e; padding-bottom: 20px; margin-bottom: 24px; }
  .school-name { font-size: 22px; font-weight: 800; color: #0f766e; letter-spacing: 1px; }
  .report-title { font-size: 16px; font-weight: 600; color: #334155; margin-top: 4px; }
  .report-meta { font-size: 12px; color: #64748b; margin-top: 6px; }
  .section-title { font-size: 14px; font-weight: 700; color: #0f766e; text-transform: uppercase; letter-spacing: 0.5px; margin: 20px 0 10px; border-left: 4px solid #0f766e; padding-left: 10px; }
  .stat-row { display: flex; gap: 16px; margin-bottom: 16px; flex-wrap: wrap; }
  .stat-box { flex: 1; min-width: 120px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 16px; text-align: center; }
  .stat-box .val { font-size: 24px; font-weight: 800; color: #0f766e; }
  .stat-box .lbl { font-size: 11px; color: #64748b; margin-top: 2px; }
  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  th { background: #0f766e; color: white; padding: 8px 12px; text-align: left; font-size: 12px; }
  td { padding: 7px 12px; border-bottom: 1px solid #e2e8f0; }
  tr:last-child td { border-bottom: none; }
  tr:nth-child(even) td { background: #f8fafc; }
  .footer { margin-top: 32px; padding-top: 16px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; font-size: 11px; color: #94a3b8; }
  @media print {
    body { padding: 0; }
    .page { padding: 20px; }
    .no-print { display: none !important; }
  }
</style>
</head>
<body>
<div class="page">
  <div class="school-header">
    <div class="school-name">🎓 GradeSync — Grade Management System</div>
    <div class="report-title">Official Grade Report</div>
    <div class="report-meta"><strong>School Year / Semester:</strong> ${syLabel}${sectionLabel}<br>Generated: ${now}</div>
  </div>

  ${type !== 'atrisk' ? `
  <div class="section-title">Summary Statistics</div>
  <div class="stat-row">
    <div class="stat-box"><div class="val">${s.total_students||0}</div><div class="lbl">Total Students</div></div>
    <div class="stat-box"><div class="val">${s.graded_entries||0}</div><div class="lbl">Graded Entries</div></div>
    <div class="stat-box"><div class="val" style="color:#0f766e">${s.passed||0}</div><div class="lbl">Passed</div></div>
    <div class="stat-box"><div class="val" style="color:#dc2626">${s.failed||0}</div><div class="lbl">Failed</div></div>
    <div class="stat-box"><div class="val" style="color:#7c3aed">${s.avg_grade||'—'}%</div><div class="lbl">Avg GWA</div></div>
  </div>` : ''}

  ${type === 'summary' || type === 'full' ? `
  <div class="section-title">Grade Distribution</div>
  <table>
    <thead><tr><th>Grade Range</th><th>Number of Students</th></tr></thead>
    <tbody>${distRows}</tbody>
  </table>

  <div class="section-title" style="margin-top:20px">Top 10 Performing Students</div>
  <table>
    <thead><tr><th>Rank</th><th>Student Name</th><th>Section</th><th>GWA</th></tr></thead>
    <tbody>${topRows || '<tr><td colspan="4" style="text-align:center;color:#666">No data</td></tr>'}</tbody>
  </table>` : ''}

  ${type === 'summary' || type === 'atrisk' ? `
  <div class="section-title" style="margin-top:20px">At-Risk Students (Below Passing Grade)</div>
  <table>
    <thead><tr><th>Student Name</th><th>Section</th><th>GWA</th><th>Failed Subjects</th></tr></thead>
    <tbody>${atRiskRows}</tbody>
  </table>` : ''}

  ${type === 'full' ? `
  <div class="section-title" style="margin-top:20px">Full Grade Report — All Students</div>
  <table>
    <thead><tr><th>#</th><th>Student Name</th><th>Student ID</th><th>Section</th><th>GWA</th><th>Remarks</th></tr></thead>
    <tbody>${fullGradeRows || '<tr><td colspan="6" style="text-align:center;color:#666">No graded entries</td></tr>'}</tbody>
  </table>` : ''}

  <div class="footer">
    <span>GradeSync v1.0 — Confidential</span>
    <span>Printed: ${now}</span>
  </div>
</div>
<script>window.onload = function() { window.print(); }<\/script>
</body></html>`;

  const win = window.open('', '_blank');
  win.document.write(html);
  win.document.close();
  closeModal('printModal');
}

// Init
loadStats();
loadSections();
loadSubjectOptions();
loadTopStudents();
loadAtRisk();
loadGradeDistribution();
loadRecentStudents();
loadActivity();
</script>
JS;
require_once 'includes/footer.php';
?>

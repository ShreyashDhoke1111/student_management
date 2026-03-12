<?php
// ============================================================
//  index.php — Advanced Dashboard
// ============================================================
require_once 'auth.php';
require_once 'db.php';

// Fetch all students + course list for filter
$sql    = "SELECT * FROM students ORDER BY id DESC";
$result = $conn->query($sql);
$total  = $result->num_rows;

$courses_res = $conn->query("SELECT DISTINCT course FROM students ORDER BY course");
$course_list = [];
while ($c = $courses_res->fetch_assoc()) $course_list[] = $c['course'];
$courses_count = count($course_list);

// Flash messages
$success = $_SESSION['success'] ?? '';
$error   = $_SESSION['error']   ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Student Management System</title>
  <link rel="stylesheet" href="css/style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎓</text></svg>">
  <style>
    .role-badge {
      display:inline-flex; align-items:center; gap:4px;
      background: <?= is_admin() ? 'rgba(99,102,241,.2)' : 'rgba(6,182,212,.2)' ?>;
      border: 1px solid <?= is_admin() ? 'rgba(99,102,241,.4)' : 'rgba(6,182,212,.4)' ?>;
      color: <?= is_admin() ? '#a5b4fc' : '#67e8f9' ?>;
      border-radius: 20px; padding: .2rem .75rem; font-size:.73rem; font-weight:700;
    }
    .search-filter-bar { display:flex; flex-wrap:wrap; gap:.75rem; align-items:center; margin-bottom:1.25rem; }
    .filter-select {
      background: rgba(255,255,255,.06); border:1px solid var(--border);
      border-radius:var(--radius-sm); color:var(--text-primary);
      font-family:'Inter',sans-serif; font-size:.85rem; padding:.55rem 1rem;
      outline:none; cursor:pointer; min-width:180px;
    }
    .filter-select option { background:#0f172a; }
    #no-results { text-align:center; padding:3rem 1rem; color:var(--text-muted); display:none; }
    #no-results .icon { font-size:2.5rem; margin-bottom:.5rem; }
    #result-count { font-size:.78rem; color:var(--text-muted); }
  </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="sms-navbar">
  <span class="brand-icon">🎓</span>
  <a href="index.php" class="brand">StudentMS</a>
  <div style="margin-left:auto; display:flex; align-items:center; gap:.85rem;">
    <span class="role-badge"><?= is_admin() ? '👑 Admin' : '👨‍🏫 Teacher' ?></span>
    <span style="font-size:.82rem; color:var(--text-muted);">
      <strong style="color:var(--text-primary);"><?= htmlspecialchars($auth_name) ?></strong>
    </span>
    <a href="logout.php" class="btn-sms btn-secondary-sms" style="padding:.35rem .9rem;font-size:.8rem;">🚪 Logout</a>
  </div>
</nav>

<!-- HERO -->
<div class="page-hero">
  <h1>Student Management System</h1>
  <p>Welcome back, <strong><?= htmlspecialchars($auth_name) ?></strong>! Here's your student overview.</p>
</div>

<div class="container">

  <!-- STATS -->
  <div class="stat-grid">
    <div class="stat-box">
      <div class="num"><?= $total ?></div>
      <div class="label">Total Students</div>
    </div>
    <div class="stat-box">
      <div class="num"><?= $courses_count ?></div>
      <div class="label">Courses</div>
    </div>
    <div class="stat-box">
      <div class="num"><?= is_admin() ? '👑' : '👁' ?></div>
      <div class="label"><?= is_admin() ? 'Admin Mode' : 'View Mode' ?></div>
    </div>
  </div>

  <!-- ALERTS -->
  <?php if ($success): ?>
    <div class="alert-sms alert-success-sms" id="flash-msg">✅ <?= htmlspecialchars($success) ?></div>
  <?php elseif ($error): ?>
    <div class="alert-sms alert-danger-sms" id="flash-msg">❌ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="glass-card">
    <!-- TITLE BAR -->
    <div class="page-title-bar">
      <div>
        <h2>📋 All Students</h2>
        <div class="subtitle" id="result-count"><?= $total ?> record<?= $total !== 1 ? 's' : '' ?> found</div>
      </div>
      <?php if (is_admin()): ?>
      <a href="add.php" class="btn-sms btn-primary-sms">＋ Add New Student</a>
      <?php endif; ?>
    </div>

    <!-- SEARCH & FILTER -->
    <div class="search-filter-bar">
      <div class="search-wrap" style="flex:1; min-width:220px; max-width:360px; position:relative;">
        <span style="position:absolute; left:10px; top:11px;">🔍</span>
        <input type="text" id="search-input" class="form-control-sms" style="padding-left:35px;"
               placeholder="Search by name, email or phone…" oninput="filterTable()" autocomplete="off">
      </div>
      <select id="course-filter" class="filter-select" onchange="filterTable()">
        <option value="">All Courses</option>
        <?php foreach ($course_list as $c): ?>
        <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
        <?php endforeach; ?>
      </select>
      <button onclick="clearFilters()" class="btn-sms btn-secondary-sms" style="padding:.5rem 1rem;">✕ Clear</button>
    </div>

    <!-- TABLE -->
    <?php if ($total > 0): ?>
    <div class="sms-table-wrap">
      <table class="sms-table" id="students-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Student</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Course</th>
            <th>Enrolled</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $i = 1; while ($row = $result->fetch_assoc()): ?>
          <tr class="student-row"
              data-name="<?= strtolower(htmlspecialchars($row['name'])) ?>"
              data-email="<?= strtolower(htmlspecialchars($row['email'])) ?>"
              data-phone="<?= htmlspecialchars($row['phone']) ?>"
              data-course="<?= htmlspecialchars($row['course']) ?>">
            <td style="color:var(--text-muted); font-size:.8rem;" class="row-num"><?= $i++ ?></td>
            <td>
              <div class="name-cell">
                <div class="avatar"><?= strtoupper(mb_substr($row['name'], 0, 1)) ?></div>
                <div>
                  <a href="student_profile.php?id=<?= $row['id'] ?>"
                     style="font-weight:600; color:var(--text-primary); text-decoration:none;"
                     onmouseover="this.style.color='#a5b4fc'" onmouseout="this.style.color='var(--text-primary)'">
                    <?= htmlspecialchars($row['name']) ?>
                  </a>
                  <div style="font-size:.75rem; color:var(--text-muted);">ID: <?= $row['id'] ?></div>
                </div>
              </div>
            </td>
            <td style="color:var(--text-muted);"><?= htmlspecialchars($row['email']) ?></td>
            <td><?= htmlspecialchars($row['phone']) ?></td>
            <td><span class="badge-course"><?= htmlspecialchars($row['course']) ?></span></td>
            <td style="color:var(--text-muted); font-size:.82rem;"><?= date('d M Y', strtotime($row['enrollment_date'])) ?></td>
            <td>
              <div class="d-flex gap-2 align-center">
                <a href="student_profile.php?id=<?= $row['id'] ?>" class="btn-sms btn-edit-sms"
                   style="background:rgba(6,182,212,.12); color:#67e8f9; border-color:rgba(6,182,212,.25);">👁️ View</a>
                <?php if (is_admin()): ?>
                <a href="edit.php?id=<?= $row['id'] ?>" class="btn-sms btn-edit-sms">✏️ Edit</a>
                <a href="delete.php?id=<?= $row['id'] ?>"
                   class="btn-sms btn-delete-sms"
                   onclick="return confirm('Delete student \'<?= addslashes(htmlspecialchars($row['name'])) ?>\'? This cannot be undone.');">🗑️ Del</a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <div id="no-results">
      <div class="icon">🔍</div>
      <p style="font-weight:600; color:var(--text-primary);">No students found</p>
      <p style="font-size:.84rem;">Try a different search term or clear the filter.</p>
    </div>

    <?php else: ?>
    <div class="empty-state">
      <div class="icon">🎒</div>
      <h3>No students yet</h3>
      <?php if (is_admin()): ?>
      <p>Click <strong>Add New Student</strong> to get started.</p>
      <?php else: ?>
      <p>No students have been added yet. Contact your admin.</p>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<footer class="sms-footer">&copy; <?= date('Y') ?> Student Management System</footer>

<script>
  setTimeout(() => { let f = document.getElementById('flash-msg'); if(f) f.remove(); }, 4000);

  function filterTable() {
    const q = document.getElementById('search-input').value.toLowerCase().trim();
    const course = document.getElementById('course-filter').value;
    const rows = document.querySelectorAll('.student-row');
    let visible = 0, idx = 1;

    rows.forEach(row => {
      const { name, email, phone, course: rc } = row.dataset;
      const matchSearch = !q || name.includes(q) || email.includes(q) || phone.includes(q);
      const matchCourse = !course || rc === course;

      if (matchSearch && matchCourse) {
        row.style.display = '';
        row.querySelector('.row-num').textContent = idx++;
        visible++;
      } else {
        row.style.display = 'none';
      }
    });
    document.getElementById('no-results').style.display = visible === 0 ? '' : 'none';
    document.getElementById('result-count').textContent = visible + ' records found';
  }

  function clearFilters() {
    document.getElementById('search-input').value = '';
    document.getElementById('course-filter').value = '';
    filterTable();
  }
</script>
</body>
</html>

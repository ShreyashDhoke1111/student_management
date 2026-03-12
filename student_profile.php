<?php
// ============================================================
//  student_profile.php — Full Academic Profile
// ============================================================
require_once 'auth.php';
require_once 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: index.php'); exit; }

// 1. Fetch Student Details
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) { header('Location: index.php'); exit; }

// 2. Fetch Marks Summary
$marks_query = $conn->prepare("SELECT subject_name, marks_obtained, max_marks, exam_type, exam_date FROM marks WHERE student_id = ? ORDER BY exam_date DESC");
$marks_query->bind_param('i', $id);
$marks_query->execute();
$marks_res = $marks_query->get_result();
$marks_query->close();

$total_obtained = 0; $total_max = 0; $marks_list = [];
while ($m = $marks_res->fetch_assoc()) {
    $marks_list[] = $m;
    $total_obtained += $m['marks_obtained'];
    $total_max += $m['max_marks'];
}
$percentage = $total_max > 0 ? ($total_obtained / $total_max) * 100 : 0;

function getGrade($pct) {
    if ($pct >= 90) return ['A+', '#10b981'];
    if ($pct >= 80) return ['A',  '#34d399'];
    if ($pct >= 70) return ['B',  '#60a5fa'];
    if ($pct >= 60) return ['C',  '#fbbf24'];
    if ($pct >= 50) return ['D',  '#f97316'];
    return ['F', '#ef4444'];
}
list($grade, $gradeColor) = $total_max > 0 ? getGrade($percentage) : ['N/A', '#94a3b8'];

// 3. Fetch Attendance Summary
$att_query = $conn->prepare("SELECT status, COUNT(*) as count FROM attendance WHERE student_id = ? GROUP BY status");
$att_query->bind_param('i', $id);
$att_query->execute();
$att_res = $att_query->get_result();
$att_query->close();

$att_stats = ['Present' => 0, 'Absent' => 0, 'Late' => 0];
$total_days = 0;
while ($a = $att_res->fetch_assoc()) {
    $att_stats[$a['status']] = $a['count'];
    $total_days += $a['count'];
}
$att_rate = $total_days > 0 ? round(($att_stats['Present'] / $total_days) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($student['name']) ?> — Profile</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .profile-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 1.5rem; }
    @media (max-width: 768px) { .profile-grid { grid-template-columns: 1fr; } }
    
    .card-header { font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem; border-bottom: 1px solid var(--border); padding-bottom: .5rem; }
    
    .info-list { list-style: none; padding: 0; }
    .info-list li { margin-bottom: .75rem; display: flex; flex-direction: column; }
    .info-lbl { font-size: .75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: .05em; font-weight: 600; }
    .info-val { font-size: .95rem; font-weight: 500; }

    .grade-circle { width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.2rem; font-weight: 800; color: #fff; box-shadow: 0 4px 20px rgba(0,0,0,0.3); margin: 0 auto 1rem; }
    
    .progress-bar-bg { background: rgba(255,255,255,.1); border-radius: 10px; height: 12px; width: 100%; overflow: hidden; margin-top: .5rem; }
    .progress-bar-fill { height: 100%; transition: width 1s ease-in-out; }
  </style>
</head>
<body>

<nav class="sms-navbar">
  <span class="brand-icon">🎓</span>
  <a href="index.php" class="brand">StudentMS</a>
</nav>

<div class="container">
  <div class="d-flex justify-content-between align-center" style="margin-bottom:1.5rem;">
    <a href="index.php" class="back-link" style="margin:0;">← Back</a>
    <?php if (is_admin()): ?>
    <div class="d-flex gap-2">
      <a href="marks.php?id=<?= $id ?>" class="btn-sms btn-secondary-sms">📝 Manage Marks</a>
      <a href="attendance.php?id=<?= $id ?>" class="btn-sms btn-secondary-sms">📅 Manage Attendance</a>
      <a href="edit.php?id=<?= $id ?>" class="btn-sms btn-primary-sms">✏️ Edit</a>
    </div>
    <?php endif; ?>
  </div>

  <div class="profile-grid">
    <!-- Left Col: Personal Info & Grade -->
    <div>
      <div class="glass-card text-center" style="margin-bottom:1.5rem;">
        <div class="avatar" style="width:100px; height:100px; font-size:3rem; margin:0 auto 1rem;">
          <?= strtoupper(mb_substr($student['name'], 0, 1)) ?>
        </div>
        <h2 style="margin-bottom:.25rem;"><?= htmlspecialchars($student['name']) ?></h2>
        <div class="badge-course" style="margin-bottom:1.5rem;"><?= htmlspecialchars($student['course']) ?></div>
        
        <ul class="info-list text-left" style="background:rgba(0,0,0,.2); padding:1rem; border-radius:8px;">
          <li><span class="info-lbl">Student ID</span><span class="info-val">#<?= $student['id'] ?></span></li>
          <li><span class="info-lbl">Email</span><span class="info-val"><?= htmlspecialchars($student['email']) ?></span></li>
          <li><span class="info-lbl">Phone</span><span class="info-val"><?= htmlspecialchars($student['phone']) ?></span></li>
          <li><span class="info-lbl">Enrolled</span><span class="info-val"><?= date('F j, Y', strtotime($student['enrollment_date'])) ?></span></li>
        </ul>
      </div>

      <div class="glass-card text-center">
        <h3 class="card-header">Academic Grade</h3>
        <div class="grade-circle" style="background: <?= $gradeColor ?>;"><?= $grade ?></div>
        <div style="font-size:1.5rem; font-weight:700;"><?= number_format($percentage, 1) ?>%</div>
        <div style="font-size:.8rem; color:var(--text-muted); margin-top:.25rem;">Overall Performance</div>
      </div>
    </div>

    <!-- Right Col: Attendance & Marks Table -->
    <div>
      <!-- Attendance Overview -->
      <div class="glass-card" style="margin-bottom:1.5rem;">
        <h3 class="card-header">Attendance Overview</h3>
        <div class="d-flex" style="gap:2rem; align-items:center; margin-bottom:1rem;">
          <div style="flex:1;">
            <div class="d-flex" style="justify-content:space-between; font-weight:600;">
              <span>Attendance Rate</span>
              <span><?= $att_rate ?>%</span>
            </div>
            <div class="progress-bar-bg">
              <div class="progress-bar-fill" style="width: <?= $att_rate ?>%; background: <?= $att_rate >= 75 ? '#10b981' : ($att_rate >= 60 ? '#f59e0b' : '#ef4444') ?>;"></div>
            </div>
          </div>
          <div style="display:flex; gap:1rem; text-align:center;">
            <div><div style="font-size:1.5rem; font-weight:700; color:#10b981;"><?= $att_stats['Present'] ?></div><div style="font-size:.7rem; color:var(--text-muted);">Present</div></div>
            <div><div style="font-size:1.5rem; font-weight:700; color:#ef4444;"><?= $att_stats['Absent'] ?></div><div style="font-size:.7rem; color:var(--text-muted);">Absent</div></div>
            <div><div style="font-size:1.5rem; font-weight:700; color:#f59e0b;"><?= $att_stats['Late'] ?></div><div style="font-size:.7rem; color:var(--text-muted);">Late</div></div>
          </div>
        </div>
      </div>

      <!-- Marks History -->
      <div class="glass-card">
        <h3 class="card-header">Recent Exam Marks</h3>
        <?php if (empty($marks_list)): ?>
          <p style="color:var(--text-muted); text-align:center; padding:1.5rem 0;">No marks recorded yet.</p>
        <?php else: ?>
          <div class="sms-table-wrap">
            <table class="sms-table">
              <thead><tr><th>Exam</th><th>Subject</th><th>Score</th><th>%</th></tr></thead>
              <tbody>
                <?php foreach ($marks_list as $m): 
                  $p = ($m['marks_obtained'] / $m['max_marks']) * 100;
                ?>
                <tr>
                  <td>
                    <div style="font-weight:600;"><?= htmlspecialchars($m['exam_type']) ?></div>
                    <div style="font-size:.75rem; color:var(--text-muted);"><?= date('M j, Y', strtotime($m['exam_date'])) ?></div>
                  </td>
                  <td><?= htmlspecialchars($m['subject_name']) ?></td>
                  <td style="font-weight:600;"><?= $m['marks_obtained'] + 0 ?> / <?= $m['max_marks'] + 0 ?></td>
                  <td>
                    <span style="color: <?= $p >= 75 ? '#10b981' : ($p >= 50 ? '#fbbf24' : '#ef4444') ?>; font-weight:600;">
                      <?= number_format($p, 1) ?>%
                    </span>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div><!-- /profile-grid -->

</div>
</body>
</html>

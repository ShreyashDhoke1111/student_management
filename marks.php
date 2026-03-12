<?php
// ============================================================
//  marks.php — Manage Student Marks (Admin)
// ============================================================
require_once 'auth.php';
require_admin();
require_once 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: index.php'); exit; }

$stmt = $conn->prepare("SELECT id, name, course FROM students WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$student) { header('Location: index.php'); exit; }

$success = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_mark') {
    $subject = trim($_POST['subject_name'] ?? '');
    $obtained = (float)($_POST['marks_obtained'] ?? 0);
    $max = (float)($_POST['max_marks'] ?? 100);
    $type = trim($_POST['exam_type'] ?? '');
    $date = trim($_POST['exam_date'] ?? date('Y-m-d'));

    if (empty($subject) || empty($type)) {
        $error = "Subject Name and Exam Type are required.";
    } elseif ($obtained > $max || $obtained < 0 || $max <= 0) {
        $error = "Invalid marks values (Must be 0 <= Obtained <= Max, Max > 0).";
    } else {
        $ins = $conn->prepare("INSERT INTO marks (student_id, subject_name, marks_obtained, max_marks, exam_type, exam_date) VALUES (?, ?, ?, ?, ?, ?)");
        $ins->bind_param('isddss', $id, $subject, $obtained, $max, $type, $date);
        
        if ($ins->execute()) {
            $success = "Marks added for $subject ($type)!";
        } else {
            $error = "Database Error: " . $conn->error;
        }
        $ins->close();
    }
}

// Fetch all marks
$m_res = $conn->query("SELECT * FROM marks WHERE student_id = $id ORDER BY exam_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Marks — <?= htmlspecialchars($student['name']) ?></title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="sms-navbar"><span class="brand-icon">🎓</span><a href="index.php" class="brand">StudentMS</a></nav>

<div class="page-hero">
  <h1>Manage Marks</h1>
  <p>Academic record for <strong><?= htmlspecialchars($student['name']) ?></strong></p>
</div>

<div class="container" style="max-width:800px;">
  <a href="student_profile.php?id=<?= $id ?>" class="back-link">← Back to Profile</a>

  <?php if ($success): ?> <div class="alert-sms alert-success-sms">✅ <?= $success ?></div> <?php endif; ?>
  <?php if ($error): ?> <div class="alert-sms alert-danger-sms">❌ <?= $error ?></div> <?php endif; ?>

  <div class="glass-card" style="margin-bottom:2rem;">
    <h3 style="margin-bottom:1rem; border-bottom:1px solid var(--border); padding-bottom:.5rem;">➕ Add New Mark Record</h3>
    <form action="marks.php?id=<?= $id ?>" method="POST">
      <input type="hidden" name="action" value="add_mark">
      
      <div class="form-row">
        <div class="form-group">
          <label class="form-label-sms">Subject Name</label>
          <input type="text" name="subject_name" class="form-control-sms" placeholder="e.g. Mathematics" required>
        </div>
        <div class="form-group">
          <label class="form-label-sms">Exam Type</label>
          <input type="text" name="exam_type" class="form-control-sms" placeholder="e.g. Midterms, Finals" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label-sms">Marks Obtained</label>
          <input type="number" step="0.5" name="marks_obtained" class="form-control-sms" required>
        </div>
        <div class="form-group">
          <label class="form-label-sms">Maximum Marks</label>
          <input type="number" step="0.5" name="max_marks" class="form-control-sms" value="100" required>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label-sms">Exam Date</label>
        <input type="date" name="exam_date" class="form-control-sms" value="<?= date('Y-m-d') ?>" required>
      </div>
      <button type="submit" class="btn-sms btn-primary-sms">💾 Save Mark Record</button>
    </form>
  </div>

  <div class="glass-card">
    <h3 style="margin-bottom:1rem;">Subject Marks History</h3>
    <?php if ($m_res->num_rows > 0): ?>
    <div class="sms-table-wrap">
      <table class="sms-table">
        <thead><tr><th>Date</th><th>Exam Type</th><th>Subject</th><th>Score</th><th>%</th></tr></thead>
        <tbody>
          <?php while ($m = $m_res->fetch_assoc()): 
            $p = ($m['marks_obtained'] / $m['max_marks']) * 100;
          ?>
          <tr>
            <td><?= date('d M Y', strtotime($m['exam_date'])) ?></td>
            <td><strong style="color:var(--text-primary);"><?= htmlspecialchars($m['exam_type']) ?></strong></td>
            <td><?= htmlspecialchars($m['subject_name']) ?></td>
            <td style="font-weight:600;"><?= $m['marks_obtained'] + 0 ?> / <?= $m['max_marks'] + 0 ?></td>
            <td style="color: <?= $p >= 75 ? '#10b981' : ($p >= 50 ? '#fbbf24' : '#ef4444') ?>; font-weight:700;">
              <?= number_format($p, 1) ?>%
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <p style="color:var(--text-muted); text-align:center; padding:1rem;">No records found.</p>
    <?php endif; ?>
  </div>
</div>
</body>
</html>

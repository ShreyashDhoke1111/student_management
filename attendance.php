<?php
// ============================================================
//  attendance.php — Manage Student Attendance (Admin)
// ============================================================
require_once 'auth.php';
require_admin();
require_once 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: index.php'); exit; }

$stmt = $conn->prepare("SELECT id, name FROM students WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$student) { header('Location: index.php'); exit; }

$success = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_attendance') {
    $date = $_POST['attendance_date'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'Present';

    if (in_array($status, ['Present', 'Absent', 'Late'])) {
        // ON DUPLICATE KEY UPDATE helps overwrite existing attendance for that specific day
        $ins = $conn->prepare("INSERT INTO attendance (student_id, attendance_date, status) VALUES (?, ?, ?) 
                               ON DUPLICATE KEY UPDATE status = VALUES(status)");
        $ins->bind_param('iss', $id, $date, $status);
        
        if ($ins->execute()) {
            $success = "Attendance marked as '$status' for " . date('d M Y', strtotime($date));
        } else {
            $error = "Database Error: " . $conn->error;
        }
        $ins->close();
    } else {
        $error = "Invalid status selected.";
    }
}

// Fetch history
$att_res = $conn->query("SELECT * FROM attendance WHERE student_id = $id ORDER BY attendance_date DESC LIMIT 30");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Attendance — <?= htmlspecialchars($student['name']) ?></title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="sms-navbar"><span class="brand-icon">🎓</span><a href="index.php" class="brand">StudentMS</a></nav>

<div class="page-hero">
  <h1>Manage Attendance</h1>
  <p>Track presence for <strong><?= htmlspecialchars($student['name']) ?></strong></p>
</div>

<div class="container" style="max-width:800px;">
  <a href="student_profile.php?id=<?= $id ?>" class="back-link">← Back to Profile</a>

  <?php if ($success): ?> <div class="alert-sms alert-success-sms">✅ <?= $success ?></div> <?php endif; ?>
  <?php if ($error): ?> <div class="alert-sms alert-danger-sms">❌ <?= $error ?></div> <?php endif; ?>

  <div class="glass-card" style="margin-bottom:2rem;">
    <h3 style="margin-bottom:1rem; border-bottom:1px solid var(--border); padding-bottom:.5rem;">📅 Mark Daily Attendance</h3>
    <form action="attendance.php?id=<?= $id ?>" method="POST" class="d-flex gap-2 align-center" style="flex-wrap:wrap;">
      <input type="hidden" name="action" value="add_attendance">
      
      <div style="flex:1; min-width:200px;">
        <label class="form-label-sms">Select Date</label>
        <input type="date" name="attendance_date" class="form-control-sms" value="<?= date('Y-m-d') ?>" required>
      </div>

      <div style="flex:1; min-width:200px;">
        <label class="form-label-sms">Status</label>
        <select name="status" class="form-control-sms">
          <option value="Present" style="color:black;">🟢 Present</option>
          <option value="Absent" style="color:black;">🔴 Absent</option>
          <option value="Late" style="color:black;">🟡 Late</option>
        </select>
      </div>

      <div style="margin-top:1.6rem;">
        <button type="submit" class="btn-sms btn-primary-sms" style="padding: .75rem 1.5rem;">Save Record</button>
      </div>
    </form>
    <p style="font-size:.75rem; color:var(--text-muted); margin-top:.75rem;">
      * Marking a date that already exists will automatically overwrite the old status.
    </p>
  </div>

  <div class="glass-card">
    <h3 style="margin-bottom:1rem;">Last 30 Days Record</h3>
    <?php if ($att_res->num_rows > 0): ?>
    <div class="sms-table-wrap">
      <table class="sms-table">
        <thead><tr><th>Date</th><th>Status</th><th>Recorded On</th></tr></thead>
        <tbody>
          <?php while ($r = $att_res->fetch_assoc()): 
            $c = $r['status'] == 'Present' ? '#10b981' : ($r['status'] == 'Late' ? '#f59e0b' : '#ef4444');
          ?>
          <tr>
            <td style="font-weight:600;"><?= date('l, d M Y', strtotime($r['attendance_date'])) ?></td>
            <td>
              <span style="display:inline-block; padding: .25rem .75rem; border-radius:20px; font-size:.8rem; font-weight:700; background: <?= $c ?>33; color: <?= $c ?>; border: 1px solid <?= $c ?>66;">
                <?= $r['status'] ?>
              </span>
            </td>
            <td style="font-size:.8rem; color:var(--text-muted);"><?= date('d M H:i', strtotime($r['recorded_at'])) ?></td>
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

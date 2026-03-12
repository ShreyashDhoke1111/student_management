<?php
// ============================================================
//  edit.php — Edit Student (Admin)
// ============================================================
require_once 'auth.php';
require_admin();
require_once 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: index.php'); exit; }

$stmt = $conn->prepare("SELECT * FROM students WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) { header('Location: index.php'); exit; }

$errors = [];
$data   = $student;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['name']            = trim($_POST['name'] ?? '');
    $data['email']           = trim($_POST['email'] ?? '');
    $data['phone']           = trim($_POST['phone'] ?? '');
    $data['course']          = trim($_POST['course'] ?? '');
    $data['enrollment_date'] = trim($_POST['enrollment_date'] ?? '');

    if (empty($data['name']))  $errors[] = 'Full name is required.';
    if (empty($data['email'])) $errors[] = 'Email address is required.';
    if (empty($data['phone'])) $errors[] = 'Phone number is required.';
    if (empty($data['course']))$errors[] = 'Course name is required.';

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE students SET name=?, email=?, phone=?, course=?, enrollment_date=? WHERE id=?");
        $stmt->bind_param('sssssi', $data['name'], $data['email'], $data['phone'], $data['course'], $data['enrollment_date'], $id);

        if ($stmt->execute()) {
            $_SESSION['success'] = "Student '{$data['name']}' updated!";
            header('Location: index.php');
            exit;
        } else {
            if ($conn->errno === 1062) $errors[] = 'Another student with this email already exists.';
            else $errors[] = 'Database error: ' . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Student — StudentMS</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav class="sms-navbar">
  <span class="brand-icon">🎓</span>
  <a href="index.php" class="brand">StudentMS</a>
</nav>

<div class="page-hero">
  <h1>Edit Student</h1>
  <p>Update details for <strong><?= htmlspecialchars($student['name']) ?></strong>.</p>
</div>

<div class="container" style="max-width:700px;">
  <a href="index.php" class="back-link">← Back to Students</a>

  <?php if (!empty($errors)): ?>
    <div class="alert-sms alert-danger-sms" style="flex-direction:column; align-items:flex-start;">
      <strong>❌ Please fix the following:</strong>
      <ul style="margin:6px 0 0 1.2rem;">
        <?php foreach ($errors as $e): ?> <li><?= htmlspecialchars($e) ?></li> <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="glass-card">
    <div class="d-flex align-center gap-2" style="margin-bottom:1.5rem; padding-bottom:1.25rem; border-bottom:1px solid var(--border);">
      <div class="avatar" style="width:48px;height:48px;font-size:1.1rem;"><?= strtoupper(mb_substr($student['name'], 0, 1)) ?></div>
      <div>
        <div style="font-weight:700;"><?= htmlspecialchars($student['name']) ?></div>
        <div style="font-size:.78rem; color:var(--text-muted);">ID: #<?= $student['id'] ?> &nbsp;·&nbsp; Editing</div>
      </div>
    </div>

    <form action="edit.php?id=<?= $id ?>" method="POST" novalidate>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label-sms">Full Name *</label>
          <input type="text" name="name" class="form-control-sms" value="<?= htmlspecialchars($data['name']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label-sms">Email Address *</label>
          <input type="email" name="email" class="form-control-sms" value="<?= htmlspecialchars($data['email']) ?>" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label-sms">Phone Number *</label>
          <input type="tel" name="phone" class="form-control-sms" value="<?= htmlspecialchars($data['phone']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label-sms">Enrollment Date *</label>
          <input type="date" name="enrollment_date" class="form-control-sms" value="<?= htmlspecialchars($data['enrollment_date']) ?>" required>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label-sms">Course / Program *</label>
        <input type="text" name="course" class="form-control-sms" value="<?= htmlspecialchars($data['course']) ?>" required>
      </div>

      <div class="d-flex gap-2" style="margin-top:1rem;">
        <button type="submit" class="btn-sms btn-primary-sms">💾 Save Changes</button>
        <a href="index.php" class="btn-sms btn-secondary-sms">Cancel</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>

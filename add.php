<?php
// ============================================================
//  add.php — Add New Student (Admin)
// ============================================================
require_once 'auth.php';
require_admin(); // Security Guard
require_once 'db.php';

$errors = [];
$data   = ['name'=>'','email'=>'','phone'=>'','course'=>'','enrollment_date'=>date('Y-m-d')];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['name']            = trim($_POST['name'] ?? '');
    $data['email']           = trim($_POST['email'] ?? '');
    $data['phone']           = trim($_POST['phone'] ?? '');
    $data['course']          = trim($_POST['course'] ?? '');
    $data['enrollment_date'] = trim($_POST['enrollment_date'] ?? '');

    if (empty($data['name']))  $errors[] = 'Full name is required.';
    if (empty($data['email'])) $errors[] = 'Email address is required.';
    elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';
    if (empty($data['phone'])) $errors[] = 'Phone number is required.';
    if (empty($data['course']))$errors[] = 'Course name is required.';

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO students (name, email, phone, course, enrollment_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('sssss', $data['name'], $data['email'], $data['phone'], $data['course'], $data['enrollment_date']);

        if ($stmt->execute()) {
            $_SESSION['success'] = "Student '{$data['name']}' added successfully!";
            header('Location: index.php');
            exit;
        } else {
            if ($conn->errno === 1062) $errors[] = 'A student with this email already exists.';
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
  <title>Add Student — StudentMS</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav class="sms-navbar">
  <span class="brand-icon">🎓</span>
  <a href="index.php" class="brand">StudentMS</a>
  <div style="margin-left:auto;">
    <span style="font-size:.8rem; color:var(--text-muted);">👑 <strong style="color:var(--text-primary);"><?= htmlspecialchars($auth_name) ?></strong></span>
  </div>
</nav>

<div class="page-hero">
  <h1>Add New Student</h1>
  <p>Fill in the details below to register a new student securely.</p>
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
    <form action="add.php" method="POST" novalidate>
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
        <button type="submit" class="btn-sms btn-primary-sms">🎓 Add Student</button>
        <a href="index.php" class="btn-sms btn-secondary-sms">Cancel</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>

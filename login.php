<?php
// ============================================================
//  login.php — Login Page (Admin & Teacher)
// ============================================================
session_start();

// Already logged in → go home
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'db.php';

$error   = '';
$msg     = '';

if (isset($_GET['msg']) && $_GET['msg'] === 'loggedout') {
    $msg = 'You have been logged out successfully.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $res  = $stmt->get_result();
        $user = $res->fetch_assoc();
        $stmt->close();

        // Plaintext check
        if ($user && $password === $user['password']) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];
            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid username or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — StudentMS</title>
  <meta name="description" content="Login to Student Management System as Admin or Teacher.">
  <link rel="stylesheet" href="css/style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎓</text></svg>">
  <style>
    .login-wrap {
      min-height: 100vh;
      display: flex; align-items: center; justify-content: center;
      padding: 2rem 1rem;
    }
    .login-box {
      width: 100%; max-width: 420px;
    }
    .login-logo {
      text-align: center; margin-bottom: 2rem;
    }
    .login-logo .icon { font-size: 3.5rem; display: block; margin-bottom: .5rem; }
    .login-logo h1 {
      font-size: 1.8rem; font-weight: 800;
      background: linear-gradient(135deg, #f0f4ff, #67e8f9);
      -webkit-background-clip: text; background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    .login-logo p { color: var(--text-muted); font-size: .88rem; margin-top: .25rem; }

    .role-pills {
      display: flex; gap: .75rem; margin-bottom: 1.5rem;
    }
    .role-pill {
      flex: 1; text-align: center;
      background: var(--bg-card); border: 1px solid var(--border);
      border-radius: var(--radius-sm); padding: .7rem .5rem; cursor: pointer;
      transition: border-color var(--transition), background var(--transition);
    }
    .role-pill:hover { border-color: var(--accent); background: rgba(99,102,241,.12); }
    .role-pill .emoji { font-size: 1.5rem; display: block; margin-bottom: .3rem; }
    .role-pill .name { font-size: .78rem; font-weight: 600; color: var(--text-muted); }
    .role-pill .cred { font-size: .7rem; color: rgba(148,163,184,.6); margin-top: 2px; }

    .divider {
      display: flex; align-items: center; gap: .75rem;
      margin: 1.25rem 0; color: var(--text-muted); font-size: .78rem;
    }
    .divider::before, .divider::after {
      content: ''; flex: 1; height: 1px; background: var(--border);
    }

    .input-icon-wrap { position: relative; }
    .input-icon-wrap .field-icon {
      position: absolute; left: .9rem; top: 50%; transform: translateY(-50%);
      font-size: .9rem; color: var(--text-muted); pointer-events: none;
    }
    .input-icon-wrap .form-control-sms { padding-left: 2.4rem; }

    .toggle-pass {
      position: absolute; right: .9rem; top: 50%; transform: translateY(-50%);
      cursor: pointer; color: var(--text-muted); font-size: .85rem;
      background: none; border: none; transition: color var(--transition);
    }
    .toggle-pass:hover { color: var(--text-primary); }

    .btn-login {
      width: 100%;
      background: linear-gradient(135deg, var(--accent), var(--accent-2));
      color: #fff; border: none; border-radius: var(--radius-sm);
      font-family: 'Inter', sans-serif; font-size: 1rem; font-weight: 700;
      padding: .8rem; cursor: pointer; letter-spacing: .02em;
      box-shadow: 0 4px 20px rgba(99,102,241,.4);
      transition: transform var(--transition), filter var(--transition), box-shadow var(--transition);
    }
    .btn-login:hover {
      transform: translateY(-2px); filter: brightness(1.12);
      box-shadow: 0 8px 28px rgba(99,102,241,.5);
    }
    .btn-login:active { transform: translateY(0); }
  </style>
</head>
<body>
<div class="login-wrap">
  <div class="login-box">
    <!-- Logo -->
    <div class="login-logo">
      <span class="icon">🎓</span>
      <h1>StudentMS</h1>
      <p>Secure Academic Portal</p>
    </div>

    <!-- Quick Fill Role Pills -->
    <div class="role-pills">
      <div class="role-pill" onclick="fillCreds('admin','admin123')">
        <span class="emoji">👑</span>
        <div class="name">Admin</div>
        <div class="cred">Full Access</div>
      </div>
      <div class="role-pill" onclick="fillCreds('teacher','teacher123')">
        <span class="emoji">👨‍🏫</span>
        <div class="name">Teacher</div>
        <div class="cred">View Only</div>
      </div>
    </div>

    <!-- Success / Logout message -->
    <?php if ($msg): ?>
      <div class="alert-sms alert-success-sms" style="margin-bottom:1rem;">✅ <?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- Error message -->
    <?php if ($error): ?>
      <div class="alert-sms alert-danger-sms" style="margin-bottom:1rem;">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="divider">or login manually</div>

    <!-- Login Form -->
    <div class="glass-card">
      <form action="login.php" method="POST" id="login-form">
        <div class="form-group">
          <label class="form-label-sms" for="username">Username</label>
          <div class="input-icon-wrap">
            <span class="field-icon">👤</span>
            <input type="text" id="username" name="username" class="form-control-sms"
                   placeholder="Enter username"
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label-sms" for="password">Password</label>
          <div class="input-icon-wrap">
            <span class="field-icon">🔑</span>
            <input type="password" id="password" name="password" class="form-control-sms"
                   placeholder="Enter password" required>
            <button type="button" class="toggle-pass" onclick="togglePass()" title="Show/Hide password">👁️</button>
          </div>
        </div>
        <button type="submit" class="btn-login" id="btn-login">🔐 Login</button>
      </form>
    </div>

    <p style="text-align:center; margin-top:1.5rem; color:var(--text-muted); font-size:.8rem;">
      &copy; <?= date('Y') ?> StudentMS &nbsp;·&nbsp; Secure Login
    </p>
  </div>
</div>

<script>
  function fillCreds(user, pass) {
    document.getElementById('username').value = user;
    document.getElementById('password').value = pass;
    document.getElementById('login-form').requestSubmit();
  }
  function togglePass() {
    const p = document.getElementById('password');
    p.type = p.type === 'password' ? 'text' : 'password';
  }
</script>
</body>
</html>

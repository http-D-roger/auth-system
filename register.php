<?php
require_once 'config/functions.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? 'pages/admin.php' : 'pages/user.php');
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $name     = sanitize($_POST['name'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($password) || empty($confirm)) {
        $error = 'Please fill in all fields.';
    } elseif (strlen($name) < 2) {
        $error = 'Name must be at least 2 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $result = registerUser($name, $email, $password);
        if ($result['status'] === 'success') {
            redirect('index.php?registered=1');
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — AuthSystem</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --bg: #0A0A0F;
    --panel: #111118;
    --border: rgba(255,255,255,0.07);
    --accent: #6EE7B7;
    --accent2: #3B82F6;
    --error: #FF6B6B;
    --text: #F0F0F5;
    --muted: #6B6B80;
    --input-bg: rgba(255,255,255,0.04);
  }

  body {
    min-height: 100vh;
    background: var(--bg);
    font-family: 'DM Sans', sans-serif;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text);
    overflow: hidden;
    position: relative;
    padding: 24px;
  }

  body::before {
    content: '';
    position: fixed;
    width: 500px; height: 500px;
    background: radial-gradient(circle, rgba(59,130,246,0.12) 0%, transparent 70%);
    top: -100px; right: -100px;
    border-radius: 50%;
    animation: float1 9s ease-in-out infinite;
    pointer-events: none;
  }
  body::after {
    content: '';
    position: fixed;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(110,231,183,0.08) 0%, transparent 70%);
    bottom: -100px; left: -100px;
    border-radius: 50%;
    animation: float2 11s ease-in-out infinite;
    pointer-events: none;
  }
  @keyframes float1 { 0%,100%{transform:translate(0,0)} 50%{transform:translate(-20px,20px)} }
  @keyframes float2 { 0%,100%{transform:translate(0,0)} 50%{transform:translate(20px,-20px)} }

  .card {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 24px;
    padding: 44px;
    width: 100%;
    max-width: 460px;
    position: relative;
    z-index: 1;
    animation: slideUp 0.6s cubic-bezier(0.16,1,0.3,1);
  }
  @keyframes slideUp {
    from { opacity:0; transform: translateY(30px); }
    to   { opacity:1; transform: translateY(0); }
  }

  .logo {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 32px;
  }
  .logo-mark {
    width: 36px; height: 36px;
    background: linear-gradient(135deg, var(--accent2), #8B5CF6);
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-family: 'Syne', sans-serif;
    font-weight: 800; font-size: 16px; color: #fff;
  }
  .logo-name { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 18px; }

  h1 {
    font-family: 'Syne', sans-serif;
    font-weight: 800; font-size: 28px;
    letter-spacing: -0.8px; margin-bottom: 6px;
  }
  .subtitle { color: var(--muted); font-size: 14px; margin-bottom: 28px; }

  .alert {
    padding: 12px 16px; border-radius: 10px;
    font-size: 13.5px; margin-bottom: 20px;
    animation: fadeIn 0.3s ease;
  }
  @keyframes fadeIn { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:translateY(0)} }
  .alert-error { background: rgba(255,107,107,0.12); border:1px solid rgba(255,107,107,0.25); color:#FF9999; }

  .row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }

  .field { margin-bottom: 16px; }
  label {
    display: block; font-size: 12px; font-weight: 500;
    color: var(--muted); margin-bottom: 7px;
    text-transform: uppercase; letter-spacing: 0.5px;
  }
  input[type="email"], input[type="password"], input[type="text"] {
    width: 100%;
    background: var(--input-bg);
    border: 1px solid var(--border);
    border-radius: 10px; padding: 13px 16px;
    color: var(--text);
    font-family: 'DM Sans', sans-serif; font-size: 15px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
  }
  input:focus {
    border-color: var(--accent2);
    box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
  }
  input::placeholder { color: var(--muted); }

  .password-hint {
    font-size: 11.5px; color: var(--muted);
    margin-top: 5px; line-height: 1.5;
  }

  .strength-bar {
    height: 3px; background: var(--border);
    border-radius: 2px; margin-top: 8px; overflow: hidden;
  }
  .strength-fill {
    height: 100%; border-radius: 2px;
    transition: width 0.3s, background 0.3s;
    width: 0%;
  }

  .btn {
    width: 100%; padding: 14px;
    border-radius: 10px; border: none;
    font-family: 'Syne', sans-serif;
    font-weight: 700; font-size: 15px;
    cursor: pointer;
    transition: transform 0.15s, box-shadow 0.15s;
    margin-top: 8px;
  }
  .btn-primary {
    background: linear-gradient(135deg, var(--accent2), #8B5CF6);
    color: #fff; letter-spacing: 0.3px;
  }
  .btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 24px rgba(59,130,246,0.35);
  }

  .divider {
    display: flex; align-items: center; gap: 12px;
    margin: 22px 0; color: var(--muted); font-size: 12px;
  }
  .divider::before, .divider::after {
    content: ''; flex: 1; height: 1px; background: var(--border);
  }

  .footer-text { text-align: center; font-size: 14px; color: var(--muted); }
  .footer-text a { color: var(--accent); text-decoration: none; font-weight: 500; }
  .footer-text a:hover { text-decoration: underline; }

  @media (max-width: 500px) {
    .card { padding: 32px 24px; }
    .row { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>
<div class="card">
  <div class="logo">
    <div class="logo-mark">A</div>
    <span class="logo-name">AuthSystem</span>
  </div>

  <h1>Create account</h1>
  <p class="subtitle">Join thousands of users today</p>

  <?php if ($error): ?>
    <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="register.php">
    <div class="field">
      <label>Full Name</label>
      <input type="text" name="name" placeholder="John Doe"
             value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
    </div>
    <div class="field">
      <label>Email Address</label>
      <input type="email" name="email" placeholder="you@example.com"
             value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
    </div>
    <div class="field">
      <label>Password</label>
      <input type="password" name="password" id="password" placeholder="Min. 8 characters" required>
      <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
      <p class="password-hint">Must have 8+ chars, 1 uppercase & 1 number</p>
    </div>
    <div class="field">
      <label>Confirm Password</label>
      <input type="password" name="confirm_password" placeholder="Repeat password" required>
    </div>
    <button type="submit" name="register" class="btn btn-primary">Create Account →</button>
  </form>

  <div class="divider">or</div>

  <p class="footer-text">
    Already have an account? <a href="index.php">Sign in</a>
  </p>
</div>

<script>
const pw = document.getElementById('password');
const fill = document.getElementById('strengthFill');

pw.addEventListener('input', () => {
  const val = pw.value;
  let strength = 0;
  if (val.length >= 8) strength++;
  if (/[A-Z]/.test(val)) strength++;
  if (/[0-9]/.test(val)) strength++;
  if (/[^A-Za-z0-9]/.test(val)) strength++;
  const colors = ['#FF6B6B','#FBBF24','#34D399','#6EE7B7'];
  const widths  = ['25%','50%','75%','100%'];
  fill.style.width      = strength > 0 ? widths[strength-1] : '0%';
  fill.style.background = strength > 0 ? colors[strength-1] : 'transparent';
});
</script>
</body>
</html>

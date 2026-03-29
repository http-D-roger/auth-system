<?php
require_once 'config/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(isAdmin() ? 'pages/admin.php' : 'pages/user.php');
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $result = loginUser($email, $password);
        if ($result['status'] === 'success') {
            redirect($result['role'] === 'admin' ? 'pages/admin.php' : 'pages/user.php');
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
<title>Login — AuthSystem</title>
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
  }

  /* Animated background orbs */
  body::before {
    content: '';
    position: fixed;
    width: 500px; height: 500px;
    background: radial-gradient(circle, rgba(110,231,183,0.12) 0%, transparent 70%);
    top: -150px; left: -150px;
    border-radius: 50%;
    animation: float1 8s ease-in-out infinite;
    pointer-events: none;
  }
  body::after {
    content: '';
    position: fixed;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(59,130,246,0.10) 0%, transparent 70%);
    bottom: -100px; right: -100px;
    border-radius: 50%;
    animation: float2 10s ease-in-out infinite;
    pointer-events: none;
  }

  @keyframes float1 { 0%,100%{transform:translate(0,0)} 50%{transform:translate(30px,30px)} }
  @keyframes float2 { 0%,100%{transform:translate(0,0)} 50%{transform:translate(-20px,-20px)} }

  .card {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 24px;
    padding: 48px 44px;
    width: 100%;
    max-width: 440px;
    position: relative;
    z-index: 1;
    animation: slideUp 0.6s cubic-bezier(0.16,1,0.3,1);
    backdrop-filter: blur(20px);
  }

  @keyframes slideUp {
    from { opacity:0; transform: translateY(30px); }
    to   { opacity:1; transform: translateY(0); }
  }

  .logo {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 36px;
  }
  .logo-mark {
    width: 36px; height: 36px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-family: 'Syne', sans-serif;
    font-weight: 800;
    font-size: 16px;
    color: #000;
  }
  .logo-name {
    font-family: 'Syne', sans-serif;
    font-weight: 700;
    font-size: 18px;
    letter-spacing: -0.3px;
  }

  h1 {
    font-family: 'Syne', sans-serif;
    font-weight: 800;
    font-size: 30px;
    letter-spacing: -1px;
    margin-bottom: 6px;
    line-height: 1.1;
  }
  .subtitle {
    color: var(--muted);
    font-size: 14px;
    margin-bottom: 32px;
  }

  .alert {
    padding: 12px 16px;
    border-radius: 10px;
    font-size: 13.5px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
    animation: fadeIn 0.3s ease;
  }
  @keyframes fadeIn { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:translateY(0)} }
  .alert-error   { background: rgba(255,107,107,0.12); border:1px solid rgba(255,107,107,0.25); color:#FF9999; }
  .alert-success { background: rgba(110,231,183,0.10); border:1px solid rgba(110,231,183,0.25); color:var(--accent); }

  .field {
    margin-bottom: 18px;
  }
  label {
    display: block;
    font-size: 12.5px;
    font-weight: 500;
    color: var(--muted);
    margin-bottom: 7px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }
  input[type="email"],
  input[type="password"],
  input[type="text"] {
    width: 100%;
    background: var(--input-bg);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 13px 16px;
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    font-size: 15px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
  }
  input:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(110,231,183,0.12);
  }
  input::placeholder { color: var(--muted); }

  .btn {
    width: 100%;
    padding: 14px;
    border-radius: 10px;
    border: none;
    font-family: 'Syne', sans-serif;
    font-weight: 700;
    font-size: 15px;
    cursor: pointer;
    transition: transform 0.15s, box-shadow 0.15s;
    margin-top: 6px;
  }
  .btn-primary {
    background: linear-gradient(135deg, var(--accent), #34D399);
    color: #0A0A0F;
    letter-spacing: 0.3px;
  }
  .btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 24px rgba(110,231,183,0.3);
  }
  .btn-primary:active { transform: translateY(0); }

  .divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 24px 0;
    color: var(--muted);
    font-size: 12px;
  }
  .divider::before, .divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
  }

  .footer-text {
    text-align: center;
    font-size: 14px;
    color: var(--muted);
  }
  .footer-text a {
    color: var(--accent);
    text-decoration: none;
    font-weight: 500;
  }
  .footer-text a:hover { text-decoration: underline; }

  .demo-box {
    background: rgba(59,130,246,0.07);
    border: 1px solid rgba(59,130,246,0.2);
    border-radius: 10px;
    padding: 12px 14px;
    margin-bottom: 22px;
    font-size: 12.5px;
    color: #93C5FD;
    line-height: 1.7;
  }
  .demo-box strong { color: #BFDBFE; }
</style>
</head>
<body>
<div class="card">
  <div class="logo">
    <div class="logo-mark">A</div>
    <span class="logo-name">AuthSystem</span>
  </div>

  <h1>Welcome back</h1>
  <p class="subtitle">Sign in to your account to continue</p>

  <?php if ($error): ?>
    <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?php if (isset($_GET['registered'])): ?>
    <div class="alert alert-success">✓ Account created! You can now log in.</div>
  <?php endif; ?>
  <?php if (isset($_GET['logout'])): ?>
    <div class="alert alert-success">✓ You've been logged out successfully.</div>
  <?php endif; ?>

  <div class="demo-box">
    <strong>Demo Credentials</strong><br>
    Admin — admin@example.com / Admin@1234<br>
    Register a new user account below ↓
  </div>

  <form method="POST" action="index.php">
    <div class="field">
      <label>Email Address</label>
      <input type="email" name="email" placeholder="you@example.com"
             value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
    </div>
    <div class="field">
      <label>Password</label>
      <input type="password" name="password" placeholder="Enter your password" required>
    </div>
    <button type="submit" name="login" class="btn btn-primary">Sign In →</button>
  </form>

  <div class="divider">or</div>

  <p class="footer-text">
    Don't have an account? <a href="register.php">Create one</a>
  </p>
</div>
</body>
</html>

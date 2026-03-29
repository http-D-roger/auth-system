<?php
require_once '../config/functions.php';

// Only logged-in non-admin users
if (!isLoggedIn()) redirect('../index.php');
if (isAdmin())     redirect('admin.php');

$user   = getUserById($_SESSION['user_id']);
$color  = getAvatarColor($user['avatar'] ?? 1);
$init   = getInitials($user['name']);
$joined = date('F j, Y', strtotime($user['created_at']));
$last   = $user['last_login'] ? date('M j, Y g:i A', strtotime($user['last_login'])) : 'First visit';

// Handle logout
if (isset($_GET['logout'])) logoutUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — <?= htmlspecialchars($user['name']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin:0; padding:0; }

  :root {
    --bg: #0A0A0F;
    --surface: #111118;
    --surface2: #18181F;
    --border: rgba(255,255,255,0.07);
    --accent: #6EE7B7;
    --accent2: #3B82F6;
    --text: #F0F0F5;
    --muted: #6B6B80;
    --user-color: <?= $color ?>;
  }

  body {
    min-height: 100vh;
    background: var(--bg);
    font-family: 'DM Sans', sans-serif;
    color: var(--text);
  }

  /* Sidebar */
  .sidebar {
    position: fixed;
    left: 0; top: 0; bottom: 0;
    width: 260px;
    background: var(--surface);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    padding: 28px 20px;
    z-index: 100;
  }

  .logo {
    display: flex; align-items: center; gap: 10px;
    margin-bottom: 40px; padding: 0 8px;
  }
  .logo-mark {
    width: 34px; height: 34px;
    background: linear-gradient(135deg, var(--accent), #34D399);
    border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    font-family: 'Syne', sans-serif;
    font-weight: 800; font-size: 15px; color: #000;
  }
  .logo-name { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 16px; }

  nav { flex: 1; }
  .nav-section { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; padding: 0 8px; }
  .nav-item {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 12px; border-radius: 10px;
    font-size: 14px; font-weight: 500; color: var(--muted);
    cursor: pointer; transition: all 0.2s;
    text-decoration: none;
    margin-bottom: 2px;
  }
  .nav-item:hover  { background: var(--surface2); color: var(--text); }
  .nav-item.active { background: rgba(110,231,183,0.1); color: var(--accent); }
  .nav-icon { font-size: 16px; width: 20px; text-align: center; }

  .user-profile {
    border-top: 1px solid var(--border);
    padding-top: 20px;
    display: flex; align-items: center; gap: 10px;
  }
  .avatar {
    width: 38px; height: 38px; border-radius: 50%;
    background: var(--user-color);
    display: flex; align-items: center; justify-content: center;
    font-family: 'Syne', sans-serif;
    font-weight: 700; font-size: 13px; color: #000;
    flex-shrink: 0;
  }
  .user-info { flex: 1; min-width: 0; }
  .user-name { font-size: 13.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .user-role { font-size: 11px; color: var(--muted); }
  .logout-btn {
    background: none; border: none;
    color: var(--muted); cursor: pointer; font-size: 16px;
    padding: 4px; border-radius: 6px;
    transition: color 0.2s;
    flex-shrink: 0;
  }
  .logout-btn:hover { color: #FF6B6B; }

  /* Main */
  .main {
    margin-left: 260px;
    padding: 40px 48px;
    min-height: 100vh;
  }

  .topbar {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 40px;
  }
  .page-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 26px; }
  .greeting { color: var(--muted); font-size: 14px; margin-top: 3px; }

  .badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 12px; border-radius: 20px;
    font-size: 12px; font-weight: 600;
    background: rgba(110,231,183,0.1);
    border: 1px solid rgba(110,231,183,0.2);
    color: var(--accent);
  }
  .badge::before { content: '●'; font-size: 8px; }

  /* Stats grid */
  .stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 32px;
  }
  .stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 24px;
    transition: transform 0.2s;
  }
  .stat-card:hover { transform: translateY(-2px); }
  .stat-label { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px; }
  .stat-value { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 26px; }
  .stat-sub { font-size: 12px; color: var(--muted); margin-top: 4px; }
  .stat-icon { font-size: 28px; margin-bottom: 12px; }

  /* Profile card */
  .profile-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 32px;
    margin-bottom: 24px;
    display: flex; align-items: center; gap: 28px;
  }
  .profile-avatar {
    width: 80px; height: 80px; border-radius: 50%;
    background: var(--user-color);
    display: flex; align-items: center; justify-content: center;
    font-family: 'Syne', sans-serif;
    font-weight: 800; font-size: 28px; color: #000;
    flex-shrink: 0;
    box-shadow: 0 0 0 4px rgba(255,255,255,0.05);
  }
  .profile-info h2 { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 22px; }
  .profile-email { color: var(--muted); font-size: 14px; margin-top: 4px; }
  .profile-meta { display: flex; gap: 24px; margin-top: 14px; }
  .profile-meta-item { font-size: 13px; color: var(--muted); }
  .profile-meta-item strong { display: block; color: var(--text); font-size: 14px; margin-bottom: 2px; }

  /* Info grid */
  .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
  .info-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 24px;
  }
  .info-card h3 { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 16px; margin-bottom: 16px; }
  .info-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--border); font-size: 14px; }
  .info-row:last-child { border-bottom: none; }
  .info-row-label { color: var(--muted); }
  .info-row-value { font-weight: 500; }

  /* Welcome banner */
  .welcome-banner {
    background: linear-gradient(135deg, rgba(110,231,183,0.08), rgba(59,130,246,0.08));
    border: 1px solid rgba(110,231,183,0.15);
    border-radius: 16px;
    padding: 24px 28px;
    margin-bottom: 24px;
    display: flex; align-items: center; gap: 16px;
  }
  .welcome-icon { font-size: 36px; }
  .welcome-text h3 { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 17px; margin-bottom: 4px; }
  .welcome-text p { color: var(--muted); font-size: 13.5px; }

  @media (max-width: 900px) {
    .sidebar { display: none; }
    .main { margin-left: 0; padding: 24px 20px; }
    .stats { grid-template-columns: 1fr 1fr; }
    .info-grid { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<aside class="sidebar">
  <div class="logo">
    <div class="logo-mark">A</div>
    <span class="logo-name">AuthSystem</span>
  </div>

  <nav>
    <div class="nav-section">Menu</div>
    <a class="nav-item active" href="#">
      <span class="nav-icon">⊞</span> Dashboard
    </a>
    <a class="nav-item" href="#">
      <span class="nav-icon">👤</span> Profile
    </a>
    <a class="nav-item" href="#">
      <span class="nav-icon">🔒</span> Security
    </a>
    <a class="nav-item" href="#">
      <span class="nav-icon">🔔</span> Notifications
    </a>
    <a class="nav-item" href="#">
      <span class="nav-icon">⚙</span> Settings
    </a>
  </nav>

  <div class="user-profile">
    <div class="avatar"><?= $init ?></div>
    <div class="user-info">
      <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
      <div class="user-role">User</div>
    </div>
    <button class="logout-btn" onclick="location.href='user.php?logout=1'" title="Logout">⏻</button>
  </div>
</aside>

<main class="main">
  <div class="topbar">
    <div>
      <div class="page-title">Dashboard</div>
      <div class="greeting">Good to see you, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?>!</div>
    </div>
    <div class="badge">User Account</div>
  </div>

  <div class="welcome-banner">
    <div class="welcome-icon">👋</div>
    <div class="welcome-text">
      <h3>Welcome to your dashboard, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?>!</h3>
      <p>Your account is active. Here's an overview of your account information and activity.</p>
    </div>
  </div>

  <div class="stats">
    <div class="stat-card">
      <div class="stat-icon">📅</div>
      <div class="stat-label">Member Since</div>
      <div class="stat-value"><?= date('Y', strtotime($user['created_at'])) ?></div>
      <div class="stat-sub"><?= $joined ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🔐</div>
      <div class="stat-label">Account Status</div>
      <div class="stat-value" style="color:var(--accent);font-size:18px">Active</div>
      <div class="stat-sub">Fully verified</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🕐</div>
      <div class="stat-label">Last Login</div>
      <div class="stat-value" style="font-size:16px"><?= date('M j', strtotime($user['last_login'] ?? 'now')) ?></div>
      <div class="stat-sub"><?= $last ?></div>
    </div>
  </div>

  <div class="profile-card">
    <div class="profile-avatar"><?= $init ?></div>
    <div class="profile-info">
      <h2><?= htmlspecialchars($user['name']) ?></h2>
      <div class="profile-email">📧 <?= htmlspecialchars($user['email']) ?></div>
      <div class="profile-meta">
        <div class="profile-meta-item">
          <strong>Role</strong>User
        </div>
        <div class="profile-meta-item">
          <strong>ID</strong>#<?= str_pad($user['id'], 5, '0', STR_PAD_LEFT) ?>
        </div>
        <div class="profile-meta-item">
          <strong>Joined</strong><?= $joined ?>
        </div>
      </div>
    </div>
  </div>

  <div class="info-grid">
    <div class="info-card">
      <h3>Account Details</h3>
      <div class="info-row">
        <span class="info-row-label">Full Name</span>
        <span class="info-row-value"><?= htmlspecialchars($user['name']) ?></span>
      </div>
      <div class="info-row">
        <span class="info-row-label">Email</span>
        <span class="info-row-value"><?= htmlspecialchars($user['email']) ?></span>
      </div>
      <div class="info-row">
        <span class="info-row-label">Role</span>
        <span class="info-row-value">Standard User</span>
      </div>
      <div class="info-row">
        <span class="info-row-label">User ID</span>
        <span class="info-row-value">#<?= str_pad($user['id'], 5, '0', STR_PAD_LEFT) ?></span>
      </div>
    </div>

    <div class="info-card">
      <h3>Activity</h3>
      <div class="info-row">
        <span class="info-row-label">Account Created</span>
        <span class="info-row-value"><?= $joined ?></span>
      </div>
      <div class="info-row">
        <span class="info-row-label">Last Login</span>
        <span class="info-row-value"><?= $last ?></span>
      </div>
      <div class="info-row">
        <span class="info-row-label">Status</span>
        <span class="info-row-value" style="color:var(--accent)">● Active</span>
      </div>
      <div class="info-row">
        <span class="info-row-label">2FA</span>
        <span class="info-row-value" style="color:var(--muted)">Not enabled</span>
      </div>
    </div>
  </div>
</main>

</body>
</html>

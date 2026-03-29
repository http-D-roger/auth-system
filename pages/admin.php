<?php
require_once '../config/functions.php';

// Only admin access
if (!isLoggedIn()) redirect('../index.php');
if (!isAdmin())    redirect('user.php');

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    deleteUser((int)$_GET['delete']);
    redirect('admin.php?deleted=1');
}

// Handle logout
if (isset($_GET['logout'])) logoutUser();

$admin   = getUserById($_SESSION['user_id']);
$users   = getAllUsers();
$total   = count($users);
$admins  = count(array_filter($users, fn($u) => $u['role'] === 'admin'));
$regular = $total - $admins;
$init    = getInitials($admin['name']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel — AuthSystem</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin:0; padding:0; }

  :root {
    --bg: #080810;
    --surface: #0F0F1A;
    --surface2: #16162A;
    --border: rgba(255,255,255,0.07);
    --accent: #A78BFA;
    --accent2: #F472B6;
    --green: #6EE7B7;
    --text: #F0F0F5;
    --muted: #6B6B80;
  }

  body {
    min-height: 100vh;
    background: var(--bg);
    font-family: 'DM Sans', sans-serif;
    color: var(--text);
  }

  /* Sidebar */
  .sidebar {
    position: fixed; left:0; top:0; bottom:0; width:260px;
    background: var(--surface);
    border-right: 1px solid var(--border);
    display: flex; flex-direction: column;
    padding: 28px 20px; z-index: 100;
  }

  .logo {
    display: flex; align-items: center; gap: 10px;
    margin-bottom: 36px; padding: 0 8px;
  }
  .logo-mark {
    width: 34px; height: 34px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    font-family: 'Syne', sans-serif; font-weight: 800; font-size: 15px; color: #fff;
  }
  .logo-name { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 16px; }

  .admin-badge {
    display: inline-flex; align-items: center; gap: 5px;
    background: rgba(167,139,250,0.1);
    border: 1px solid rgba(167,139,250,0.2);
    border-radius: 6px; padding: 4px 10px; font-size: 11px;
    color: var(--accent); font-weight: 600; margin-bottom: 28px; margin-left: 8px;
  }

  nav { flex: 1; }
  .nav-section { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; padding: 0 8px; }
  .nav-item {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 12px; border-radius: 10px;
    font-size: 14px; font-weight: 500; color: var(--muted);
    cursor: pointer; transition: all 0.2s;
    text-decoration: none; margin-bottom: 2px;
  }
  .nav-item:hover  { background: var(--surface2); color: var(--text); }
  .nav-item.active { background: rgba(167,139,250,0.1); color: var(--accent); }
  .nav-icon { font-size: 16px; width: 20px; text-align: center; }

  .user-profile {
    border-top: 1px solid var(--border);
    padding-top: 20px;
    display: flex; align-items: center; gap: 10px;
  }
  .avatar {
    width: 38px; height: 38px; border-radius: 50%;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    display: flex; align-items: center; justify-content: center;
    font-family: 'Syne', sans-serif; font-weight: 700; font-size: 13px; color: #fff;
    flex-shrink: 0;
  }
  .user-info { flex: 1; min-width: 0; }
  .user-name { font-size: 13.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .user-role { font-size: 11px; color: var(--accent); }
  .logout-btn {
    background: none; border: none; color: var(--muted);
    cursor: pointer; font-size: 16px; padding: 4px;
    border-radius: 6px; transition: color 0.2s; flex-shrink: 0;
  }
  .logout-btn:hover { color: #FF6B6B; }

  /* Main */
  .main { margin-left: 260px; padding: 40px 48px; }

  .topbar {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 36px;
  }
  .page-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 26px; }
  .page-sub { color: var(--muted); font-size: 14px; margin-top: 3px; }

  .alert {
    padding: 12px 16px; border-radius: 10px; font-size: 13.5px;
    margin-bottom: 24px; animation: fadeIn 0.3s ease;
    display: flex; align-items: center; gap: 8px;
  }
  @keyframes fadeIn { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:translateY(0)} }
  .alert-success { background: rgba(110,231,183,0.1); border:1px solid rgba(110,231,183,0.2); color:var(--green); }

  /* Stats */
  .stats {
    display: grid; grid-template-columns: repeat(4, 1fr);
    gap: 18px; margin-bottom: 32px;
  }
  .stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px; padding: 22px;
    transition: transform 0.2s, border-color 0.2s;
  }
  .stat-card:hover { transform: translateY(-2px); border-color: rgba(167,139,250,0.2); }
  .stat-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
  .stat-icon { font-size: 22px; }
  .stat-label { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.5px; }
  .stat-value { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 32px; }
  .stat-change { font-size: 12px; color: var(--green); margin-top: 4px; }

  /* Table section */
  .section-header {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 16px;
  }
  .section-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 18px; }

  .search-box {
    display: flex; align-items: center; gap: 8px;
    background: var(--surface); border: 1px solid var(--border);
    border-radius: 10px; padding: 9px 14px;
  }
  .search-box input {
    background: none; border: none; color: var(--text);
    font-family: 'DM Sans', sans-serif; font-size: 14px;
    outline: none; width: 200px;
  }
  .search-box input::placeholder { color: var(--muted); }

  .table-wrap {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    overflow: hidden;
  }
  table { width: 100%; border-collapse: collapse; }
  thead { background: var(--surface2); }
  th {
    padding: 14px 20px; text-align: left;
    font-size: 11.5px; font-weight: 600;
    color: var(--muted); text-transform: uppercase; letter-spacing: 0.5px;
  }
  td {
    padding: 16px 20px;
    font-size: 14px;
    border-top: 1px solid var(--border);
  }
  tr:hover td { background: rgba(255,255,255,0.02); }

  .user-cell { display: flex; align-items: center; gap: 12px; }
  .table-avatar {
    width: 36px; height: 36px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-family: 'Syne', sans-serif; font-weight: 700; font-size: 12px;
    flex-shrink: 0;
  }
  .table-user-name  { font-weight: 500; font-size: 14px; }
  .table-user-email { font-size: 12px; color: var(--muted); margin-top: 2px; }

  .role-badge {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 10px; border-radius: 20px;
    font-size: 12px; font-weight: 600;
  }
  .role-admin { background: rgba(167,139,250,0.12); border:1px solid rgba(167,139,250,0.25); color: var(--accent); }
  .role-user  { background: rgba(110,231,183,0.08); border:1px solid rgba(110,231,183,0.2); color: var(--green); }

  .delete-btn {
    background: rgba(255,107,107,0.08);
    border: 1px solid rgba(255,107,107,0.2);
    border-radius: 8px; padding: 6px 14px;
    color: #FF9999; font-family: 'DM Sans', sans-serif;
    font-size: 13px; cursor: pointer;
    transition: all 0.2s;
  }
  .delete-btn:hover {
    background: rgba(255,107,107,0.18);
    border-color: rgba(255,107,107,0.4);
  }
  .delete-btn:disabled {
    opacity: 0.3; cursor: not-allowed;
  }

  .empty-row td {
    text-align: center; color: var(--muted);
    padding: 40px; font-size: 15px;
  }

  @media (max-width: 1100px) {
    .stats { grid-template-columns: repeat(2,1fr); }
  }
  @media (max-width: 900px) {
    .sidebar { display: none; }
    .main { margin-left: 0; padding: 24px 16px; }
    .stats { grid-template-columns: repeat(2,1fr); }
  }
</style>
</head>
<body>

<aside class="sidebar">
  <div class="logo">
    <div class="logo-mark">A</div>
    <span class="logo-name">AuthSystem</span>
  </div>
  <div class="admin-badge">⚡ Admin Panel</div>

  <nav>
    <div class="nav-section">Management</div>
    <a class="nav-item active" href="#">
      <span class="nav-icon">⊞</span> Overview
    </a>
    <a class="nav-item" href="#">
      <span class="nav-icon">👥</span> Users
    </a>
    <a class="nav-item" href="#">
      <span class="nav-icon">📊</span> Analytics
    </a>
    <a class="nav-item" href="#">
      <span class="nav-icon">🛡</span> Security
    </a>
    <div class="nav-section" style="margin-top:20px">System</div>
    <a class="nav-item" href="#">
      <span class="nav-icon">⚙</span> Settings
    </a>
    <a class="nav-item" href="#">
      <span class="nav-icon">📋</span> Logs
    </a>
  </nav>

  <div class="user-profile">
    <div class="avatar"><?= $init ?></div>
    <div class="user-info">
      <div class="user-name"><?= htmlspecialchars($admin['name']) ?></div>
      <div class="user-role">Administrator</div>
    </div>
    <button class="logout-btn" onclick="location.href='admin.php?logout=1'" title="Logout">⏻</button>
  </div>
</aside>

<main class="main">
  <div class="topbar">
    <div>
      <div class="page-title">Admin Dashboard</div>
      <div class="page-sub">Manage users and system settings</div>
    </div>
  </div>

  <?php if (isset($_GET['deleted'])): ?>
    <div class="alert alert-success">✓ User deleted successfully.</div>
  <?php endif; ?>

  <div class="stats">
    <div class="stat-card">
      <div class="stat-top">
        <div class="stat-label">Total Users</div>
        <div class="stat-icon">👥</div>
      </div>
      <div class="stat-value"><?= $total ?></div>
      <div class="stat-change">↑ All accounts</div>
    </div>
    <div class="stat-card">
      <div class="stat-top">
        <div class="stat-label">Regular Users</div>
        <div class="stat-icon">👤</div>
      </div>
      <div class="stat-value"><?= $regular ?></div>
      <div class="stat-change">Standard accounts</div>
    </div>
    <div class="stat-card">
      <div class="stat-top">
        <div class="stat-label">Admins</div>
        <div class="stat-icon">⚡</div>
      </div>
      <div class="stat-value"><?= $admins ?></div>
      <div class="stat-change">Full access</div>
    </div>
    <div class="stat-card">
      <div class="stat-top">
        <div class="stat-label">Active Now</div>
        <div class="stat-icon">🟢</div>
      </div>
      <div class="stat-value">1</div>
      <div class="stat-change">You're online</div>
    </div>
  </div>

  <div class="section-header">
    <div class="section-title">All Users</div>
    <div class="search-box">
      <span>🔍</span>
      <input type="text" id="searchInput" placeholder="Search users..." oninput="filterTable()">
    </div>
  </div>

  <div class="table-wrap">
    <table id="userTable">
      <thead>
        <tr>
          <th>User</th>
          <th>Role</th>
          <th>Joined</th>
          <th>Last Login</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($users)): ?>
          <tr class="empty-row"><td colspan="5">No users found</td></tr>
        <?php else: ?>
          <?php foreach ($users as $u):
            $uColor = getAvatarColor($u['avatar'] ?? 1);
            $uInit  = getInitials($u['name']);
            $joined = date('M j, Y', strtotime($u['created_at']));
            $login  = $u['last_login'] ? date('M j, Y', strtotime($u['last_login'])) : '—';
            $isMe   = $u['id'] == $_SESSION['user_id'];
          ?>
          <tr>
            <td>
              <div class="user-cell">
                <div class="table-avatar" style="background:<?= $uColor ?>;color:<?= (in_array($uColor, ['#FFEAA7','#F7DC6F','#98D8C8','#96CEB4'])) ? '#000' : '#000' ?>">
                  <?= $uInit ?>
                </div>
                <div>
                  <div class="table-user-name"><?= htmlspecialchars($u['name']) ?> <?= $isMe ? '<span style="color:var(--muted);font-size:11px">(you)</span>' : '' ?></div>
                  <div class="table-user-email"><?= htmlspecialchars($u['email']) ?></div>
                </div>
              </div>
            </td>
            <td>
              <span class="role-badge <?= $u['role'] === 'admin' ? 'role-admin' : 'role-user' ?>">
                <?= $u['role'] === 'admin' ? '⚡ Admin' : '👤 User' ?>
              </span>
            </td>
            <td><?= $joined ?></td>
            <td><?= $login ?></td>
            <td>
              <?php if ($u['role'] !== 'admin'): ?>
                <button class="delete-btn"
                  onclick="confirmDelete(<?= $u['id'] ?>, '<?= htmlspecialchars(addslashes($u['name'])) ?>')">
                  Delete
                </button>
              <?php else: ?>
                <button class="delete-btn" disabled>Protected</button>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>

<script>
function filterTable() {
  const q = document.getElementById('searchInput').value.toLowerCase();
  document.querySelectorAll('#userTable tbody tr').forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}

function confirmDelete(id, name) {
  if (confirm(`Delete user "${name}"?\n\nThis action cannot be undone.`)) {
    location.href = 'admin.php?delete=' + id;
  }
}
</script>

</body>
</html>

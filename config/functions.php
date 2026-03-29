<?php
require_once __DIR__ . '/db.php';

// ─── Sanitize input ───────────────────────────────────────────
function sanitize($data) {
    global $conn;
    return htmlspecialchars(strip_tags(trim($conn->real_escape_string($data))));
}

// ─── Check if user is logged in ──────────────────────────────
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// ─── Check if user is admin ──────────────────────────────────
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// ─── Redirect helper ─────────────────────────────────────────
function redirect($url) {
    header("Location: $url");
    exit();
}

// ─── Register new user ───────────────────────────────────────
function registerUser($name, $email, $password) {
    global $conn;

    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        return ['status' => 'error', 'message' => 'Email already registered.'];
    }
    $stmt->close();

    // Hash password
    $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    // Random avatar color index
    $avatar = rand(1, 8);

    // Insert user
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, avatar) VALUES (?, ?, ?, 'user', ?)");
    $stmt->bind_param("sssi", $name, $email, $hashed, $avatar);

    if ($stmt->execute()) {
        $stmt->close();
        return ['status' => 'success', 'message' => 'Account created! Please log in.'];
    }

    $stmt->close();
    return ['status' => 'error', 'message' => 'Registration failed. Try again.'];
}

// ─── Login user ───────────────────────────────────────────────
function loginUser($email, $password) {
    global $conn;

    $stmt = $conn->prepare("SELECT id, name, email, password, role, avatar FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        return ['status' => 'error', 'message' => 'Invalid email or password.'];
    }

    $user = $result->fetch_assoc();
    $stmt->close();

    if (!password_verify($password, $user['password'])) {
        return ['status' => 'error', 'message' => 'Invalid email or password.'];
    }

    // Update last login
    $upd = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $upd->bind_param("i", $user['id']);
    $upd->execute();
    $upd->close();

    // Set session
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email']= $user['email'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['avatar']    = $user['avatar'];

    return ['status' => 'success', 'role' => $user['role']];
}

// ─── Logout ───────────────────────────────────────────────────
function logoutUser() {
    session_unset();
    session_destroy();
    redirect('../index.php');
}

// ─── Get all users (admin) ────────────────────────────────────
function getAllUsers() {
    global $conn;
    $result = $conn->query("SELECT id, name, email, role, avatar, created_at, last_login FROM users ORDER BY created_at DESC");
    return $result->fetch_all(MYSQLI_ASSOC);
}

// ─── Get user by ID ───────────────────────────────────────────
function getUserById($id) {
    global $conn;
    $stmt = $conn->prepare("SELECT id, name, email, role, avatar, created_at, last_login FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// ─── Delete user (admin) ──────────────────────────────────────
function deleteUser($id) {
    global $conn;
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->affected_rows > 0;
}

// ─── Avatar colors ────────────────────────────────────────────
function getAvatarColor($index) {
    $colors = ['#FF6B6B','#4ECDC4','#45B7D1','#96CEB4','#FFEAA7','#DDA0DD','#98D8C8','#F7DC6F'];
    return $colors[($index - 1) % count($colors)] ?? '#4ECDC4';
}

// ─── Get initials ─────────────────────────────────────────────
function getInitials($name) {
    $parts = explode(' ', trim($name));
    if (count($parts) >= 2) return strtoupper($parts[0][0] . $parts[1][0]);
    return strtoupper(substr($name, 0, 2));
}
?>

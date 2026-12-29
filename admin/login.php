<?php
require_once __DIR__ . '/../config/db.php';

// If already logged in as admin or lab assistant, redirect to admin dashboard
if (isset($_SESSION['user'])) {
    if (in_array($_SESSION['user']['role'] ?? '', ['admin', 'lab_assistant'], true)) {
        header('Location: index.php');
        exit;
    } else {
        // Logged in as student; redirect to student dashboard
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }
}

// Remember me cookie auto-login
if (!isset($_SESSION['user']) && isset($_COOKIE['clms_admin_id'])) {
    $adminCookieId = (int)$_COOKIE['clms_admin_id'];
    if ($adminCookieId > 0) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND role IN ('admin', 'lab_assistant') AND status = 'active' LIMIT 1");
        $stmt->bind_param('i', $adminCookieId);
        $stmt->execute();
        $cookieUser = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($cookieUser) {
            $_SESSION['user'] = $cookieUser;
            $_SESSION['user']['full_name'] = $cookieUser['name'];
            $_SESSION['user_id']   = $cookieUser['id'];
            $_SESSION['user_role'] = $cookieUser['role'];
            $_SESSION['user_name'] = $cookieUser['name'];
            header('Location: index.php');
            exit;
        }
    }
}

// Handle login submission
$loginError = '';
$username   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $remember = !empty($_POST['remember']);

    if (empty($username) || empty($password)) {
        $loginError = 'Please enter your administrator email/username and password.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE (email = ? OR roll_number = ?) AND status = 'active' LIMIT 1");
        $stmt->bind_param('ss', $username, $username);
        $stmt->execute();
        $res = $stmt->get_result();
        $userRow = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$userRow) {
            $loginError = 'No active administrator or staff account found with those credentials.';
        } elseif (!in_array($userRow['role'], ['admin', 'lab_assistant'], true)) {
            // Role restriction guard
            $loginError = 'Access restricted: This portal is reserved for Administrators and Lab Assistants. Students please sign in through the Student Portal.';
        } elseif (password_verify($password, $userRow['password'])) {
            // Establish session
            $_SESSION['user'] = $userRow;
            $_SESSION['user']['full_name'] = $userRow['name'];
            $_SESSION['user_id']   = $userRow['id'];
            $_SESSION['user_role'] = $userRow['role'];
            $_SESSION['user_name'] = $userRow['name'];

            // Handle Remember Me Cookie
            if ($remember) {
                setcookie('clms_admin_id', (string)$userRow['id'], [
                    'expires'  => time() + (86400 * 30),
                    'path'     => '/',
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
            } else {
                setcookie('clms_admin_id', '', time() - 3600, '/');
            }

            header('Location: index.php');
            exit;
        } else {
            $loginError = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin & Staff Login | MMC Computer Lab</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin-root.css">
    <link rel="stylesheet" href="assets/css/admin-login.css">
</head>
<body>

<div class="admin-login-wrapper">

    <div class="admin-login-card">

        <div class="admin-login-brand">
            <div class="admin-brand-icon-box">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <h2>Mahendra Multiple Campus</h2>
            <p>Computer Laboratory Management System</p>
            <span class="admin-chip"><i class="fa-solid fa-shield-halved"></i> Staff & Admin Portal</span>
        </div>

        <?php if ($loginError): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= e($loginError) ?></span>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" autocomplete="off">

            <div class="form-group">
                <label class="form-label" for="username">Email / Username</label>
                <div class="form-input-wrap">
                    <i class="fa-regular fa-envelope input-icon"></i>
                    <input type="text"
                           id="username"
                           name="username"
                           class="form-input"
                           placeholder="admin@mmc.edu.np"
                           value="<?= e($username) ?>"
                           required
                           autofocus>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <div class="form-input-wrap">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-input"
                           placeholder="Enter admin password"
                           required>
                    <button type="button" class="form-toggle-eye" id="togglePassword" title="Show / Hide password">
                        <i class="fa-regular fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <div class="form-options">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember" value="1" checked>
                    <span>Remember me on this device</span>
                </label>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In to Admin Panel
            </button>

        </form>

        <div class="portal-switch">
            Are you a student? 
            <a href="<?= BASE_URL ?>login.php">
                <i class="fa-solid fa-arrow-left"></i> Go to Student Login
            </a>
        </div>

    </div>

</div>

    <script src="assets/js/admin-login.js"></script>

</body>
</html>

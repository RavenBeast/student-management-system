<?php
require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/token_auth.php';

// Redirect if already logged in
$user = getAuthUser();
if ($user) {
    if ($user['user_type'] === 'admin') header("Location: ../admin/dashboard.php");
    else header("Location: ../student/dashboard.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = strtolower(trim($_POST['email'] ?? ''));  // FIX: never htmlspecialchars email
    $password = $_POST['password'] ?? '';
    $role     = cleanInput($_POST['role'] ?? '');

    if (empty($email) || empty($password) || empty($role)) {
        $message = showError("All fields are required.");
    } else {
        if ($role === "admin") {
            $stmt = mysqli_prepare($conn, "SELECT * FROM admins WHERE username=?");
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) == 1) {
                $admin = mysqli_fetch_assoc($result);
                if (password_verify($password, $admin['password'])) {
                  if (createAuthToken($admin['id'], 'admin')) {
                    header("Location: ../admin/dashboard.php");
                    exit;
                  } else {
                    $message = showError("Server error creating session. Please try again later.");
                  }
                }
            }
            $message = showError("Invalid username or password.");
        }

        if ($role === "student") {
            $stmt = mysqli_prepare($conn, "SELECT * FROM students WHERE email=? OR username=? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "ss", $email, $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) == 1) {
                $student = mysqli_fetch_assoc($result);
                if (password_verify($password, $student['password'])) {
                    if ($student['status'] !== 'Active') {
                        $message = showError("Your account is inactive. Contact admin.");
                    } else {
                        if (createAuthToken($student['id'], 'student')) {
                          header("Location: ../student/dashboard.php");
                          exit;
                        } else {
                          $message = showError("Server error creating session. Please try again later.");
                        }
                    }
                }
            }
            if (empty($message)) $message = showError("Invalid email or password.");
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — Student Portal</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  .auth-form label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.875rem; }
  .auth-form .form-group { margin-bottom: 16px; }
  .auth-form .btn { width: 100%; justify-content: center; padding: 11px; font-size: 0.95rem; }
  .auth-form select { width: 100%; }
  .auth-links { text-align: center; margin-top: 14px; }
  .auth-links a { color: var(--primary); font-size: 0.85rem; text-decoration: none; }
  .auth-links a:hover { text-decoration: underline; }
  .divider { border: none; border-top: 1px solid var(--border); margin: 18px 0; }
  .register-prompt {
    text-align: center; margin-top: 16px;
    padding: 12px; background: #f0f9ff;
    border-radius: 8px; border: 1px solid #bae6fd;
    font-size: 0.85rem; color: var(--muted);
  }
  .register-prompt a { color: var(--primary); font-weight: 600; text-decoration: none; }
  .register-prompt a:hover { text-decoration: underline; }
</style>
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card">
    <div class="brand">
      <h2>🎓 Student Portal</h2>
      <p>Sign in to your account</p>
    </div>

    <?= $message ?>

    <form method="POST" class="auth-form">
      <div class="form-group">
        <label>Login as</label>
        <select name="role" required>
          <option value="">— Select Role —</option>
          <option value="admin"   <?= ($_POST['role'] ?? '') === 'admin'   ? 'selected' : '' ?>>Admin</option>
          <option value="student" <?= ($_POST['role'] ?? '') === 'student' ? 'selected' : '' ?>>Student</option>
        </select>
      </div>
      <div class="form-group">
        <label>Username / Email</label>
        <input type="text" name="email" placeholder="Enter username or email"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Enter password" required>
      </div>
      <button type="submit" class="btn btn-primary">Sign In</button>
    </form>

    <div class="auth-links">
      <a href="forgot_password.php">Forgot Password?</a>
    </div>

    <hr class="divider">

    <div class="register-prompt">
      New student? <a href="register.php">Create an account →</a>
    </div>
  </div>
</div>
</body>
</html>

<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';

$message = '';
$showForm = false;
$token = $_GET['token'] ?? $_POST['token'] ?? '';

if (empty($token)) {
    $message = showError('Invalid or missing token.');
} else {
  $row = validatePasswordResetToken($token);

  // Debug: log token validation details to help diagnose expiry issues
  $dbgPath = __DIR__ . '/../includes/password_reset_debug.log';
  $dbgEntry = '[' . date('c') . '] token=' . $token . ' valid=' . ($row ? 'yes' : 'no') . "\n";
  if ($row) {
    $dbgEntry .= 'email=' . ($row['email'] ?? '') . ' expires_at=' . ($row['expires_at'] ?? '') . "\n";
  }
  file_put_contents($dbgPath, $dbgEntry, FILE_APPEND);

  if (!$row) {
    $message = showError('Token is invalid or has expired.');
  } else {
    $showForm = true;
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $showForm) {
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    if (strlen($password) < 6) {
        $message = showError('Password must be at least 6 characters.');
    } elseif ($password !== $password2) {
        $message = showError('Passwords do not match.');
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $email = $row['email'];
        $update = mysqli_prepare($conn, "UPDATE students SET password=? WHERE email=?");
        mysqli_stmt_bind_param($update, "ss", $hash, $email);
        mysqli_stmt_execute($update);
        consumePasswordResetToken($token);
        $message = showSuccess('✅ Password updated successfully! <a href="login.php">Sign in now →</a>');
        $showForm = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reset Password</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  .auth-form .btn { width:100%; }
  .auth-form input { width:100%; padding:9px; margin-bottom:12px; }
</style>
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card" style="max-width:440px;">
    <div class="brand">
      <h2>Reset Password</h2>
      <p>Set a new password for your account</p>
    </div>

    <?= $message ?>

    <?php if ($showForm): ?>
    <form method="POST" class="auth-form">
      <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
      <div class="form-group">
        <label>New Password</label>
        <input type="password" name="password" required minlength="6" autofocus>
      </div>
      <div class="form-group">
        <label>Confirm New Password</label>
        <input type="password" name="password2" required minlength="6">
      </div>
      <button type="submit" class="btn btn-primary">Update Password</button>
    </form>
    <?php endif; ?>

    <div class="auth-links"><a href="login.php">← Back to Login</a></div>
  </div>
</div>
</body>
</html>

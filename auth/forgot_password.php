<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';

$message = "";
$email   = "";
$step = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $step = $_POST['step'] ?? '1';
  if ($step == '1') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $message = showError("Please enter a valid email address.");
    } else {
      // create and send OTP
      $otp = createPasswordResetOTP($email);
      if ($otp) {
        $subject = 'Your password reset code';
        $body = "<p>Your password reset code is <strong>$otp</strong>. It expires in 10 minutes.</p>"
              . "<p>If you didn't request this, ignore this email.</p>";
        send_smtp_mail($email, $subject, $body);
      }
      $message = showSuccess('If an active account exists for that email, an OTP has been sent.');
      $step = 2;
    }
  } elseif ($step == '2') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $otp = trim($_POST['otp'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (empty($email) || empty($otp)) {
      $message = showError('Please provide email and OTP.');
      $step = 2;
    } elseif (!validatePasswordResetOTP($email, $otp)) {
      $message = showError('Invalid or expired OTP.');
      $step = 2;
    } elseif (strlen($password) < 6) {
      $message = showError('Password must be at least 6 characters.');
      $step = 2;
    } elseif ($password !== $password2) {
      $message = showError('Passwords do not match.');
      $step = 2;
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $update = mysqli_prepare($conn, "UPDATE students SET password=? WHERE email=?");
      mysqli_stmt_bind_param($update, "ss", $hash, $email);
      mysqli_stmt_execute($update);
      consumePasswordResetOTP($email, $otp);
      $message = showSuccess("✅ Password updated successfully! <a href='login.php'>Sign in now →</a>");
      $step = 1;
      $email = '';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password — Student Portal</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  .auth-form .btn     { width: 100%; justify-content: center; padding: 11px; font-size: 0.95rem; }
  .auth-form .form-group { margin-bottom: 16px; }
  .auth-form label    { display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.875rem; }
  .auth-form input, .auth-form select {
    width: 100%; padding: 9px 12px;
    border: 1px solid var(--border);
    border-radius: 7px; font-size: 0.9rem;
  }
  .auth-form input:focus { outline: none; border-color: var(--primary); }
  .auth-links { text-align: center; margin-top: 14px; }
  .auth-links a { color: var(--primary); font-size: 0.85rem; text-decoration: none; }
  .auth-links a:hover { text-decoration: underline; }
  .step-indicator {
    display: flex; gap: 0; margin-bottom: 24px; border-radius: 8px; overflow: hidden;
    border: 1px solid var(--border);
  }
  .step-indicator .step {
    flex: 1; padding: 8px 4px; text-align: center;
    font-size: 0.75rem; font-weight: 600; color: var(--muted);
    background: #f8fafc;
  }
  .step-indicator .step.active { background: var(--primary); color: #fff; }
  .step-indicator .step.done   { background: #dcfce7; color: #15803d; }
  .question-box {
    background: #eef2ff; border: 1px solid #c7d2fe;
    border-radius: 8px; padding: 12px 14px;
    font-size: 0.9rem; color: #3730a3;
    margin-bottom: 14px; font-weight: 500;
  }
  .form-hint { font-size: 0.78rem; color: var(--muted); font-weight: 400; }
</style>
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card" style="max-width:440px;">
    <div class="brand">
        <h2>🔑 Forgot Password</h2>
        <p>Enter your registered email to receive a password reset link</p>
      </div>

    <?= $message ?>

    <?php if ($step == 1): ?>
    <form method="POST" class="auth-form">
      <input type="hidden" name="step" value="1">
      <div class="form-group">
        <label>Registered Email Address</label>
        <input type="email" name="email" placeholder="your@email.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
      </div>
      <button type="submit" class="btn btn-primary">Send OTP →</button>
    </form>
    <?php elseif ($step == 2): ?>
    <form method="POST" class="auth-form">
      <input type="hidden" name="step" value="2">
      <div class="form-group">
        <label>Registered Email Address</label>
        <input type="email" name="email" placeholder="your@email.com"
               value="<?= htmlspecialchars($email) ?>" required>
      </div>
      <div class="form-group">
        <label>Enter OTP</label>
        <input type="text" name="otp" placeholder="6-digit code" required autofocus>
      </div>
      <div class="form-group">
        <label>New Password</label>
        <input type="password" name="password" required minlength="6">
      </div>
      <div class="form-group">
        <label>Confirm New Password</label>
        <input type="password" name="password2" required minlength="6">
      </div>
      <button type="submit" class="btn btn-primary">Update Password</button>
    </form>
    <?php endif; ?>

    <div class="auth-links">
      <a href="login.php">← Back to Login</a>
    </div>
  </div>
</div>
</body>
</html>

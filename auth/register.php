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
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $full_name         = cleanInput($_POST['full_name']         ?? '');
    $username          = strtolower(trim($_POST['username']     ?? ''));
    $email             = strtolower(trim($_POST['email']        ?? ''));  // FIX: never htmlspecialchars email
    $password          = $_POST['password']                     ?? '';
    $confirm_password  = $_POST['confirm_password']             ?? '';
    $phone             = cleanInput($_POST['phone']             ?? '');
    $gender            = cleanInput($_POST['gender']            ?? '');
    $course            = cleanInput($_POST['course']            ?? '');
    $dob               = cleanInput($_POST['dob']               ?? '');
    $address           = cleanInput($_POST['address']           ?? '');

    // Validation
    if (empty($full_name))                                     $errors[] = "Full name is required.";
    if (empty($username))                                      $errors[] = "Username is required.";
    elseif (!preg_match('/^[a-z0-9_]{3,30}$/', $username))    $errors[] = "Username must be 3–30 characters: letters, numbers, underscores only.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "A valid email address is required.";
    if (strlen($password) < 6)                                 $errors[] = "Password must be at least 6 characters.";
    if ($password !== $confirm_password)                       $errors[] = "Passwords do not match.";
    if (empty($phone) || strlen($phone) < 7)                   $errors[] = "A valid phone number is required.";
    if (empty($gender))                                        $errors[] = "Gender is required.";
    if (empty($course))                                        $errors[] = "Course is required.";
    if (empty($dob))                                           $errors[] = "Date of birth is required.";
    if (empty($address))                                       $errors[] = "Address is required.";

    // Duplicate username check
    if (empty($errors)) {
        $check = mysqli_prepare($conn, "SELECT id FROM students WHERE username=?");
        mysqli_stmt_bind_param($check, "s", $username);
        mysqli_stmt_execute($check);
        if (mysqli_num_rows(mysqli_stmt_get_result($check)) > 0) {
            $errors[] = "This username is already taken. Please choose another.";
        }
    }

    // Duplicate email check
    if (empty($errors)) {
        $check = mysqli_prepare($conn, "SELECT id FROM students WHERE email=?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        if (mysqli_num_rows(mysqli_stmt_get_result($check)) > 0) {
            $errors[] = "An account with this email already exists.";
        }
    }

    // Profile image upload (optional)
    $imageName = "";
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] != 4) {
        $validation = validateImage($_FILES['profile_image']);
        if ($validation !== true) {
            $errors[] = $validation;
        } else {
            $ext       = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            $imageName = "student_" . time() . "_" . rand(100, 999) . "." . $ext;
            move_uploaded_file($_FILES['profile_image']['tmp_name'], "../uploads/" . $imageName);
        }
    }

    if (empty($errors)) {
        $hash          = password_hash($password, PASSWORD_DEFAULT);
        $status        = 'Active';

        $stmt = mysqli_prepare($conn,
            "INSERT INTO students
               (full_name, username, email, password, phone, gender, course, dob, address, status, profile_image)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)"
        );
        mysqli_stmt_bind_param($stmt, "sssssssssss",
            $full_name, $username, $email, $hash, $phone, $gender, $course,
            $dob, $address, $status, $imageName
        );
        mysqli_stmt_execute($stmt);
        $new_id = mysqli_insert_id($conn);

        // Auto-login after registration
        if (createAuthToken($new_id, 'student')) {
          header("Location: ../student/dashboard.php");
          exit;
        } else {
          $message = showError("Account created but failed to start session. Please sign in.");
        }
    } else {
        $message = showError("<ul style='margin:0;padding-left:18px'><li>" . implode("</li><li>", $errors) . "</li></ul>");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Registration — Student Portal</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  .register-wrapper {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
    padding: 30px 16px;
  }
  .register-card {
    background: #fff;
    border-radius: 16px;
    padding: 40px;
    width: 100%;
    max-width: 700px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.15);
  }
  .register-card .brand { text-align: center; margin-bottom: 28px; }
  .register-card .brand h2 { font-size: 1.6rem; color: var(--primary); font-weight: 700; }
  .register-card .brand p  { color: var(--muted); font-size: 0.9rem; margin-top: 4px; }
  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
  .form-group { display: flex; flex-direction: column; gap: 5px; }
  .form-group label { font-size: 0.875rem; font-weight: 600; color: var(--text); }
  .form-group input,
  .form-group select,
  .form-group textarea {
    padding: 9px 12px;
    border: 1px solid var(--border);
    border-radius: 7px;
    font-size: 0.9rem;
    color: var(--text);
    background: #fafafa;
    transition: border-color 0.2s;
    width: 100%;
  }
  .form-group input:focus,
  .form-group select:focus,
  .form-group textarea:focus {
    outline: none;
    border-color: var(--primary);
    background: #fff;
  }
  .form-group textarea { min-height: 80px; resize: vertical; }
  .span2 { grid-column: span 2; }
  .section-divider {
    grid-column: span 2;
    border: none;
    border-top: 1px solid var(--border);
    margin: 8px 0 4px;
  }
  .section-label {
    grid-column: span 2;
    font-size: 0.78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: var(--primary);
    margin-bottom: -4px;
  }
  .form-hint { font-size: 0.78rem; color: var(--muted); font-weight: 400; }
  .btn-register {
    width: 100%;
    padding: 12px;
    font-size: 0.95rem;
    background: var(--primary);
    color: #fff;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    transition: background 0.2s;
    margin-top: 6px;
  }
  .btn-register:hover { background: var(--primary-dark); }
  .auth-links { text-align: center; margin-top: 14px; }
  .auth-links a { color: var(--primary); font-size: 0.85rem; text-decoration: none; }
  .auth-links a:hover { text-decoration: underline; }
  .error { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px; font-size: 0.88rem; }
  @media (max-width: 600px) {
    .form-grid { grid-template-columns: 1fr; }
    .span2, .section-divider, .section-label { grid-column: span 1; }
    .register-card { padding: 28px 20px; }
  }
</style>
</head>
<body>
<div class="register-wrapper">
  <div class="register-card">
    <div class="brand">
      <h2>🎓 Student Registration</h2>
      <p>Create your student portal account</p>
    </div>

    <?= $message ?>

    <form method="POST" enctype="multipart/form-data">
      <div class="form-grid">

        <!-- ── Personal Info ── -->
        <div class="section-label">Personal Information</div>

        <div class="form-group">
          <label>Full Name *</label>
          <input type="text" name="full_name" placeholder="e.g. Arjun Kumar"
                 value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label>Username * <span class="form-hint">(letters, numbers, underscores · 3–30 chars)</span></label>
          <input type="text" name="username" placeholder="e.g. arjun_kumar"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                 pattern="[a-zA-Z0-9_]{3,30}" required>
        </div>

        <div class="form-group">
          <label>Email Address *</label>
          <input type="email" name="email" placeholder="your@email.com"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label>Phone Number *</label>
          <input type="tel" name="phone" placeholder="e.g. 9876543210"
                 value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label>Gender *</label>
          <select name="gender" required>
            <option value="">— Select Gender —</option>
            <option value="Male"   <?= ($_POST['gender'] ?? '') === 'Male'   ? 'selected' : '' ?>>Male</option>
            <option value="Female" <?= ($_POST['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
            <option value="Other"  <?= ($_POST['gender'] ?? '') === 'Other'  ? 'selected' : '' ?>>Other</option>
          </select>
        </div>

        <div class="form-group">
          <label>Date of Birth *</label>
          <input type="date" name="dob" value="<?= htmlspecialchars($_POST['dob'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label>Course / Program *</label>
          <input type="text" name="course" placeholder="e.g. B.Tech Computer Science"
                 value="<?= htmlspecialchars($_POST['course'] ?? '') ?>" required>
        </div>

        <div class="form-group span2">
          <label>Address *</label>
          <textarea name="address" placeholder="Your full address" required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
        </div>

        <div class="form-group span2">
          <label>Profile Photo <span class="form-hint">(optional · jpg, jpeg, png · max 5MB)</span></label>
          <input type="file" name="profile_image" accept=".jpg,.jpeg,.png">
        </div>

        <!-- ── Account Security ── -->
        <hr class="section-divider">
        <div class="section-label">Account & Security</div>

        <div class="form-group">
          <label>Password * <span class="form-hint">(min 6 characters)</span></label>
          <input type="password" name="password" placeholder="Create a password" required minlength="6">
        </div>

        <div class="form-group">
          <label>Confirm Password *</label>
          <input type="password" name="confirm_password" placeholder="Repeat password" required minlength="6">
        </div>

      </div><!-- form-grid -->

      <button type="submit" class="btn-register">🎓 Create My Account</button>
    </form>

    <div class="auth-links">
      Already have an account? <a href="login.php">Sign in here</a>
    </div>
  </div>
</div>
</body>
</html>

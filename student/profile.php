<?php
require_once '../includes/student_auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/token_auth.php';

$student = getCurrentStudent();
if (!$student) { header("Location: ../auth/login.php"); exit; }

$message = "";
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $full_name = cleanInput($_POST['full_name'] ?? '');
    $username  = strtolower(trim($_POST['username'] ?? ''));
    $email     = strtolower(trim($_POST['email']    ?? ''));
    $phone     = cleanInput($_POST['phone']   ?? '');
    $gender    = cleanInput($_POST['gender']  ?? '');
    $course    = cleanInput($_POST['course']  ?? '');
    $dob       = cleanInput($_POST['dob']     ?? '');
    $address   = cleanInput($_POST['address'] ?? '');

    if (empty($full_name)) $errors[] = "Full name is required.";
    if (empty($username))                                   $errors[] = "Username is required.";
    elseif (!preg_match('/^[a-z0-9_]{3,30}$/', $username))  $errors[] = "Username must be 3–30 characters: letters, numbers, underscores only.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "A valid email address is required.";
    if (empty($phone) || strlen($phone) < 7) $errors[] = "Valid phone number is required.";
    if (empty($gender)) $errors[] = "Gender is required.";
    if (empty($course)) $errors[] = "Course is required.";
    if (empty($dob))    $errors[] = "Date of birth is required.";
    if (empty($address)) $errors[] = "Address is required.";

    // Duplicate username check (excluding self)
    if (empty($errors) && $username !== $student['username']) {
        $check = mysqli_prepare($conn, "SELECT id FROM students WHERE username=? AND id<>?");
        mysqli_stmt_bind_param($check, "si", $username, $student['id']);
        mysqli_stmt_execute($check);
        if (mysqli_num_rows(mysqli_stmt_get_result($check)) > 0) {
            $errors[] = "This username is already taken. Please choose another.";
        }
    }

    // Duplicate email check (excluding self)
    if (empty($errors) && $email !== $student['email']) {
        $check = mysqli_prepare($conn, "SELECT id FROM students WHERE email=? AND id<>?");
        mysqli_stmt_bind_param($check, "si", $email, $student['id']);
        mysqli_stmt_execute($check);
        if (mysqli_num_rows(mysqli_stmt_get_result($check)) > 0) {
            $errors[] = "An account with this email already exists.";
        }
    }

    $imageName = $student['profile_image'];
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] != 4) {
        $validation = validateImage($_FILES['profile_image']);
        if ($validation !== true) {
            $errors[] = $validation;
        } else {
            if (!empty($student['profile_image'])) {
                $old = "../uploads/" . $student['profile_image'];
                if (file_exists($old)) unlink($old);
            }
            $ext       = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            $imageName = "student_" . time() . "_" . rand(100, 999) . "." . $ext;
            move_uploaded_file($_FILES['profile_image']['tmp_name'], "../uploads/" . $imageName);
        }
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn,
            "UPDATE students SET full_name=?, username=?, email=?, phone=?, gender=?, course=?, dob=?, address=?, profile_image=? WHERE id=?"
        );
        mysqli_stmt_bind_param($stmt, "sssssssssi",
            $full_name, $username, $email, $phone, $gender, $course, $dob, $address, $imageName, $student['id']
        );
        mysqli_stmt_execute($stmt);
        $message = showSuccess("✅ Profile updated successfully!");
        $student  = getCurrentStudent();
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
<title>My Profile</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="sidebar-brand">
      <h3>🎓 Student Portal</h3>
      <span>Student Panel</span>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-label">My Account</div>
      <a href="dashboard.php"><span class="icon">🏠</span> Dashboard</a>
      <a href="profile.php" class="active"><span class="icon">👤</span> My Profile</a>
      <a href="announcements.php"><span class="icon">📢</span> Announcements</a>
    </nav>
    <div class="sidebar-footer">
      <a href="../auth/logout.php">🚪 Logout</a>
    </div>
  </aside>

  <div class="main-content">
    <div class="topbar">
      <h4>My Profile</h4>
      <div class="user-badge">
        <div class="avatar"><?= strtoupper(substr($student['full_name'],0,1)) ?></div>
        <?= htmlspecialchars($student['full_name']) ?>
      </div>
    </div>

    <div class="page-body">
      <?= $message ?>

      <div style="display:grid;grid-template-columns:260px 1fr;gap:20px;align-items:start;">

        <!-- Sidebar card -->
        <div class="card" style="text-align:center;padding:24px 16px;">
          <?php if (!empty($student['profile_image'])): ?>
            <img src="../uploads/<?= htmlspecialchars($student['profile_image']) ?>"
                 style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);margin-bottom:12px;">
          <?php else: ?>
            <div class="profile-avatar-big" style="margin-bottom:12px;">
              <?= strtoupper(substr($student['full_name'],0,1)) ?>
            </div>
          <?php endif; ?>
          <h3 style="font-size:1rem;margin-bottom:4px;"><?= htmlspecialchars($student['full_name']) ?></h3>
          <p style="color:var(--muted);font-size:0.82rem;"><?= htmlspecialchars($student['email']) ?></p>
          <span class="badge <?= $student['status']==='Active' ? 'badge-success' : 'badge-danger' ?>" style="margin-top:8px;font-size:0.8rem;">
            <?= htmlspecialchars($student['status']) ?>
          </span>
          <hr style="margin:16px 0;border:none;border-top:1px solid var(--border);">
          <div style="font-size:0.82rem;color:var(--muted);text-align:left;">
            <p><strong>Course:</strong> <?= htmlspecialchars($student['course']) ?></p>
            <p style="margin-top:6px;"><strong>Gender:</strong> <?= htmlspecialchars($student['gender']) ?></p>
            <p style="margin-top:6px;"><strong>DOB:</strong> <?= htmlspecialchars($student['dob']) ?></p>
          </div>
        </div>

        <!-- Edit form -->
        <div class="card">
          <div class="card-header"><h5>✏️ Update My Profile</h5></div>
          <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
              <div class="form-grid">
                <div class="form-group">
                  <label>Full Name *</label>
                  <input type="text" name="full_name"
                         value="<?= htmlspecialchars($_POST['full_name'] ?? $student['full_name']) ?>" required>
                </div>
                <div class="form-group">
                  <label>Username * <span class="form-hint">(letters, numbers, underscores · 3–30 chars)</span></label>
                  <input type="text" name="username"
                         value="<?= htmlspecialchars($_POST['username'] ?? $student['username']) ?>"
                         pattern="[a-zA-Z0-9_]{3,30}" required>
                </div>
                <div class="form-group">
                  <label>Email Address *</label>
                  <input type="email" name="email"
                         value="<?= htmlspecialchars($_POST['email'] ?? $student['email']) ?>" required>
                </div>
                <div class="form-group">
                  <label>Phone Number *</label>
                  <input type="tel" name="phone"
                         value="<?= htmlspecialchars($_POST['phone'] ?? $student['phone']) ?>"
                         placeholder="Your phone number" required>
                </div>
                <div class="form-group">
                  <label>Gender *</label>
                  <select name="gender" required>
                    <option value="">— Select —</option>
                    <?php $g = $_POST['gender'] ?? $student['gender']; ?>
                    <option value="Male"   <?= $g === 'Male'   ? 'selected' : '' ?>>Male</option>
                    <option value="Female" <?= $g === 'Female' ? 'selected' : '' ?>>Female</option>
                    <option value="Other"  <?= $g === 'Other'  ? 'selected' : '' ?>>Other</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Date of Birth *</label>
                  <input type="date" name="dob"
                         value="<?= htmlspecialchars($_POST['dob'] ?? $student['dob']) ?>" required>
                </div>
                <div class="form-group">
                  <label>Course / Program *</label>
                  <input type="text" name="course"
                         value="<?= htmlspecialchars($_POST['course'] ?? $student['course']) ?>" required>
                </div>
                <div class="form-group">
                  <label>Profile Image <span class="form-hint">(jpg, jpeg, png)</span></label>
                  <input type="file" name="profile_image" accept=".jpg,.jpeg,.png">
                </div>
                <div class="form-group span2">
                  <label>Address *</label>
                  <textarea name="address" required><?= htmlspecialchars($_POST['address'] ?? $student['address']) ?></textarea>
                </div>
              </div>
              <p class="form-hint" style="margin-top:10px;">Status: <strong><?= htmlspecialchars($student['status']) ?></strong> (managed by admin) &nbsp;·&nbsp; Need to change your password? Use <a href="../auth/forgot_password.php">Forgot Password</a>.</p>
              <div style="margin-top:20px;display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
              </div>
            </form>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
</body>
</html>

<?php
require_once '../includes/admin_auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/token_auth.php';

$admin   = getCurrentAdmin();
$message = "";
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $full_name         = cleanInput($_POST['full_name']         ?? '');
    $email             = cleanInput($_POST['email']             ?? '');
    $password          = $_POST['password']                     ?? '';
    $phone             = cleanInput($_POST['phone']             ?? '');
    $gender            = cleanInput($_POST['gender']            ?? '');
    $course            = cleanInput($_POST['course']            ?? '');
    $dob               = cleanInput($_POST['dob']               ?? '');
    $address           = cleanInput($_POST['address']           ?? '');
    $status            = cleanInput($_POST['status']            ?? '');

    // Validation
    if (empty($full_name))                                          $errors[] = "Full name is required.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
    if (strlen($password) < 6)                                      $errors[] = "Password must be at least 6 characters.";
    if (empty($phone) || strlen($phone) < 7)                        $errors[] = "Valid phone number is required.";
    if (empty($gender))                                             $errors[] = "Gender is required.";
    if (empty($course))                                             $errors[] = "Course is required.";
    if (empty($dob))                                                $errors[] = "Date of birth is required.";
    if (empty($address))                                            $errors[] = "Address is required.";
    if (empty($status))                                             $errors[] = "Status is required.";

    // Duplicate email check
    if (empty($errors)) {
        $check = mysqli_prepare($conn, "SELECT id FROM students WHERE email=?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        if (mysqli_num_rows(mysqli_stmt_get_result($check)) > 0) {
            $errors[] = "Email already exists.";
        }
    }

    // File upload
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
        $hash        = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn,
            "INSERT INTO students (full_name, email, password, phone, gender, course, dob, address, status, profile_image)
             VALUES (?,?,?,?,?,?,?,?,?,?)"
        );
        mysqli_stmt_bind_param($stmt, "ssssssssss",
            $full_name, $email, $hash, $phone, $gender, $course,
            $dob, $address, $status, $imageName
        );
        mysqli_stmt_execute($stmt);
        $message = showSuccess("✅ Student <strong>" . htmlspecialchars($full_name) . "</strong> added successfully!");
        $_POST = [];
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
<title>Add Student</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

  <div class="topbar">
    <h4>Add New Student</h4>
    <div class="user-badge">
      <div class="avatar"><?= strtoupper(substr($admin['username'] ?? 'A', 0, 1)) ?></div>
      <?= htmlspecialchars($admin['username'] ?? 'Admin') ?>
    </div>
  </div>

  <div class="page-body">

    <?= $message ?>

    <div class="card">
      <div class="card-header">
        <h5>➕ Student Information</h5>
        <a href="students.php" class="btn btn-sm btn-secondary">← Back to List</a>
      </div>
      <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
          <div class="form-grid">

            <div class="form-group">
              <label>Full Name *</label>
              <input type="text" name="full_name" placeholder="e.g. Arjun Kumar"
                     value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
            </div>

            <div class="form-group">
              <label>Email Address *</label>
              <input type="email" name="email" placeholder="student@example.com"
                     value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>

            <div class="form-group">
              <label>Password * <span class="form-hint">(min 6 chars)</span></label>
              <input type="password" name="password" placeholder="Set password" required minlength="6">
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
              <label>Course *</label>
              <input type="text" name="course" placeholder="e.g. B.Tech Computer Science"
                     value="<?= htmlspecialchars($_POST['course'] ?? '') ?>" required>
            </div>

            <div class="form-group">
              <label>Date of Birth *</label>
              <input type="date" name="dob" value="<?= htmlspecialchars($_POST['dob'] ?? '') ?>" required>
            </div>

            <div class="form-group">
              <label>Status *</label>
              <select name="status" required>
                <option value="">— Select Status —</option>
                <option value="Active"   <?= ($_POST['status'] ?? '') === 'Active'   ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= ($_POST['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
              </select>
            </div>

            <div class="form-group span2">
              <label>Address *</label>
              <textarea name="address" required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
            </div>

            <div class="form-group span2">
              <label>Profile Image <span class="form-hint">(jpg, jpeg, png — max 5MB)</span></label>
              <input type="file" name="profile_image" accept=".jpg,.jpeg,.png">
            </div>

          </div><!-- form-grid -->

          <div style="margin-top:22px; display:flex; gap:10px;">
            <button type="submit" class="btn btn-primary">💾 Add Student</button>
            <a href="students.php" class="btn btn-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>

  </div>
<?php include '../includes/admin_sidebar_close.php'; ?>

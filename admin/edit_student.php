<?php
require_once '../includes/admin_auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/token_auth.php';

$admin = getCurrentAdmin();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: students.php"); exit;
}
$id = intval($_GET['id']);

$stmt = mysqli_prepare($conn, "SELECT * FROM students WHERE id=?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$student) { header("Location: students.php"); exit; }

$message = "";
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $full_name         = cleanInput($_POST['full_name']         ?? '');
    $phone             = cleanInput($_POST['phone']             ?? '');
    $gender            = cleanInput($_POST['gender']            ?? '');
    $course            = cleanInput($_POST['course']            ?? '');
    $dob               = cleanInput($_POST['dob']               ?? '');
    $address           = cleanInput($_POST['address']           ?? '');
    $status            = cleanInput($_POST['status']            ?? '');

    if (empty($full_name)) $errors[] = "Full name is required.";
    if (empty($phone))     $errors[] = "Phone number is required.";
    if (empty($gender))    $errors[] = "Gender is required.";
    if (empty($course))    $errors[] = "Course is required.";
    if (empty($dob))       $errors[] = "Date of birth is required.";
    if (empty($address))   $errors[] = "Address is required.";
    if (empty($status))    $errors[] = "Status is required.";

    // Handle image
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
        $update = mysqli_prepare($conn,
            "UPDATE students SET full_name=?, phone=?, gender=?, course=?, dob=?, address=?, status=?, profile_image=? WHERE id=?"
        );
        mysqli_stmt_bind_param($update, "ssssssssi",
            $full_name, $phone, $gender, $course, $dob, $address, $status, $imageName, $id
        );
        mysqli_stmt_execute($update);
        $message = showSuccess("✅ Student updated successfully!");
        // Refresh student data
        $stmt2 = mysqli_prepare($conn, "SELECT * FROM students WHERE id=?");
        mysqli_stmt_bind_param($stmt2, "i", $id);
        mysqli_stmt_execute($stmt2);
        $student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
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
<title>Edit Student</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

  <div class="topbar">
    <h4>Edit Student</h4>
    <div class="user-badge">
      <div class="avatar"><?= strtoupper(substr($admin['username'] ?? 'A', 0, 1)) ?></div>
      <?= htmlspecialchars($admin['username'] ?? 'Admin') ?>
    </div>
  </div>

  <div class="page-body">

    <?= $message ?>

    <div class="card">
      <div class="card-header">
        <h5>✏️ Edit: <?= htmlspecialchars($student['full_name']) ?></h5>
        <a href="students.php" class="btn btn-sm btn-secondary">← Back to List</a>
      </div>
      <div class="card-body">

        <?php if (!empty($student['profile_image'])): ?>
        <div class="profile-img-wrap">
          <img src="../uploads/<?= htmlspecialchars($student['profile_image']) ?>" alt="Profile">
          <p style="font-size:0.8rem;color:#64748b;margin-top:6px;">Current profile photo</p>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
          <div class="form-grid">

            <div class="form-group">
              <label>Full Name *</label>
              <input type="text" name="full_name"
                     value="<?= htmlspecialchars($student['full_name']) ?>" required>
            </div>

            <div class="form-group">
              <label>Email (read-only)</label>
              <input type="email" value="<?= htmlspecialchars($student['email']) ?>" disabled>
            </div>

            <div class="form-group">
              <label>Phone Number *</label>
              <input type="tel" name="phone"
                     value="<?= htmlspecialchars($student['phone']) ?>" required>
            </div>

            <div class="form-group">
              <label>Gender *</label>
              <select name="gender" required>
                <option value="">— Select —</option>
                <option value="Male"   <?= $student['gender'] === 'Male'   ? 'selected' : '' ?>>Male</option>
                <option value="Female" <?= $student['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                <option value="Other"  <?= $student['gender'] === 'Other'  ? 'selected' : '' ?>>Other</option>
              </select>
            </div>

            <div class="form-group">
              <label>Course *</label>
              <input type="text" name="course"
                     value="<?= htmlspecialchars($student['course']) ?>" required>
            </div>

            <div class="form-group">
              <label>Date of Birth *</label>
              <input type="date" name="dob"
                     value="<?= htmlspecialchars($student['dob']) ?>" required>
            </div>

            <div class="form-group">
              <label>Status *</label>
              <select name="status" required>
                <option value="Active"   <?= $student['status'] === 'Active'   ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= $student['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
              </select>
            </div>

            <div class="form-group">
              <label>Replace Profile Image <span class="form-hint">(leave blank to keep current)</span></label>
              <input type="file" name="profile_image" accept=".jpg,.jpeg,.png">
            </div>

            <div class="form-group span2">
              <label>Address *</label>
              <textarea name="address" required><?= htmlspecialchars($student['address']) ?></textarea>
            </div>

          </div><!-- form-grid -->

          <div style="margin-top:22px;display:flex;gap:10px;">
            <button type="submit" class="btn btn-warning">💾 Update Student</button>
            <a href="view_student.php?id=<?= $id ?>" class="btn btn-info">View Profile</a>
            <a href="students.php" class="btn btn-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>

  </div>
<?php include '../includes/admin_sidebar_close.php'; ?>

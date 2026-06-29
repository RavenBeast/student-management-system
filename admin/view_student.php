<?php
require_once '../includes/admin_auth.php';
require_once '../includes/db.php';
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Student</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.info-row { display:flex; padding: 10px 0; border-bottom: 1px solid var(--border); font-size: 0.9rem; }
.info-row:last-child { border-bottom: none; }
.info-label { width: 160px; font-weight: 600; color: var(--muted); flex-shrink: 0; }
.info-value { color: var(--text); }
</style>
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

  <div class="topbar">
    <h4>Student Profile</h4>
    <div class="user-badge">
      <div class="avatar"><?= strtoupper(substr($admin['username'] ?? 'A', 0, 1)) ?></div>
      <?= htmlspecialchars($admin['username'] ?? 'Admin') ?>
    </div>
  </div>

  <div class="page-body">
    <div style="display:grid;grid-template-columns:280px 1fr;gap:20px;align-items:start;">

      <!-- Left: Photo + quick info -->
      <div class="card" style="text-align:center;padding:28px 20px;">
        <?php if (!empty($student['profile_image'])): ?>
          <img src="../uploads/<?= htmlspecialchars($student['profile_image']) ?>"
               style="width:110px;height:110px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);margin-bottom:14px;">
        <?php else: ?>
          <div class="profile-avatar-big"><?= strtoupper(substr($student['full_name'],0,1)) ?></div>
        <?php endif; ?>
        <h3 style="font-size:1.1rem;margin-bottom:4px;"><?= htmlspecialchars($student['full_name']) ?></h3>
        <p style="color:var(--muted);font-size:0.85rem;margin-bottom:10px;"><?= htmlspecialchars($student['course']) ?></p>
        <span class="badge <?= $student['status']==='Active' ? 'badge-success' : 'badge-danger' ?>" style="font-size:0.85rem;">
          <?= htmlspecialchars($student['status']) ?>
        </span>
        <hr style="margin:18px 0;border:none;border-top:1px solid var(--border);">
        <div style="display:flex;flex-direction:column;gap:8px;">
          <a href="edit_student.php?id=<?= $student['id'] ?>" class="btn btn-warning" style="justify-content:center;">✏️ Edit Student</a>
          <a href="delete_student.php?id=<?= $student['id'] ?>"
             class="btn btn-danger" style="justify-content:center;"
             onclick="return confirm('Delete this student permanently?')">🗑️ Delete</a>
          <a href="students.php" class="btn btn-secondary" style="justify-content:center;">← Back</a>
        </div>
      </div>

      <!-- Right: Details -->
      <div class="card">
        <div class="card-header"><h5>📋 Student Details</h5></div>
        <div class="card-body">
          <div class="info-row"><span class="info-label">Student ID</span><span class="info-value">#<?= $student['id'] ?></span></div>
          <div class="info-row"><span class="info-label">Full Name</span><span class="info-value"><?= htmlspecialchars($student['full_name']) ?></span></div>
          <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?= htmlspecialchars($student['email']) ?></span></div>
          <div class="info-row"><span class="info-label">Phone</span><span class="info-value"><?= htmlspecialchars($student['phone']) ?></span></div>
          <div class="info-row"><span class="info-label">Gender</span><span class="info-value"><?= htmlspecialchars($student['gender']) ?></span></div>
          <div class="info-row"><span class="info-label">Course</span><span class="info-value"><?= htmlspecialchars($student['course']) ?></span></div>
          <div class="info-row"><span class="info-label">Date of Birth</span><span class="info-value"><?= htmlspecialchars($student['dob']) ?></span></div>
          <div class="info-row"><span class="info-label">Address</span><span class="info-value"><?= nl2br(htmlspecialchars($student['address'])) ?></span></div>
          <div class="info-row"><span class="info-label">Status</span>
            <span class="info-value">
              <span class="badge <?= $student['status']==='Active' ? 'badge-success' : 'badge-danger' ?>"><?= htmlspecialchars($student['status']) ?></span>
            </span>
          </div>
          <div class="info-row"><span class="info-label">Registered At</span><span class="info-value"><?= htmlspecialchars($student['created_at']) ?></span></div>
        </div>
      </div>

    </div>
  </div>
<?php include '../includes/admin_sidebar_close.php'; ?>

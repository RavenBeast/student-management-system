<?php
require_once '../includes/admin_auth.php';
require_once '../includes/db.php';
require_once '../includes/token_auth.php';

$admin = getCurrentAdmin();

$totalStudents    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) total FROM students"))['total'];
$activeStudents   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) total FROM students WHERE status='Active'"))['total'];
$inactiveStudents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) total FROM students WHERE status='Inactive'"))['total'];
$latestStudents   = mysqli_query($conn, "SELECT * FROM students ORDER BY id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

  <div class="topbar">
    <h4>Dashboard</h4>
    <div class="user-badge">
      <div class="avatar"><?= strtoupper(substr($admin['username'] ?? 'A', 0, 1)) ?></div>
      <?= htmlspecialchars($admin['username'] ?? 'Admin') ?>
    </div>
  </div>

  <div class="page-body">

    <!-- Stats -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon blue">🎓</div>
        <div class="stat-info">
          <p>Total Students</p>
          <h3><?= $totalStudents ?></h3>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">✅</div>
        <div class="stat-info">
          <p>Active Students</p>
          <h3><?= $activeStudents ?></h3>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon red">⛔</div>
        <div class="stat-info">
          <p>Inactive Students</p>
          <h3><?= $inactiveStudents ?></h3>
        </div>
      </div>
    </div>

    <!-- Latest Students Table -->
    <div class="card">
      <div class="card-header">
        <h5>📋 Recently Added Students</h5>
        <a href="students.php" class="btn btn-sm btn-primary">View All</a>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Student</th>
              <th>Email</th>
              <th>Course</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($s = mysqli_fetch_assoc($latestStudents)): ?>
            <tr>
              <td><?= $s['id'] ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:8px;">
                  <?php if (!empty($s['profile_image'])): ?>
                    <img src="../uploads/<?= htmlspecialchars($s['profile_image']) ?>" class="avatar-sm" alt="">
                  <?php else: ?>
                    <span class="avatar-placeholder"><?= strtoupper(substr($s['full_name'],0,1)) ?></span>
                  <?php endif; ?>
                  <?= htmlspecialchars($s['full_name']) ?>
                </div>
              </td>
              <td><?= htmlspecialchars($s['email']) ?></td>
              <td><?= htmlspecialchars($s['course']) ?></td>
              <td>
                <span class="badge <?= $s['status'] === 'Active' ? 'badge-success' : 'badge-danger' ?>">
                  <?= htmlspecialchars($s['status']) ?>
                </span>
              </td>
              <td>
                <a href="view_student.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-info">View</a>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div><!-- page-body -->

<?php include '../includes/admin_sidebar_close.php'; ?>

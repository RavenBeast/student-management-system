<?php
require_once '../includes/student_auth.php';
require_once '../includes/token_auth.php';

$student = getCurrentStudent();
if (!$student) { header("Location: ../auth/login.php"); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard</title>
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
      <a href="dashboard.php" class="active"><span class="icon">🏠</span> Dashboard</a>
      <a href="profile.php"><span class="icon">👤</span> My Profile</a>
      <a href="announcements.php"><span class="icon">📢</span> Announcements</a>
    </nav>
    <div class="sidebar-footer">
      <a href="../auth/logout.php">🚪 Logout</a>
    </div>
  </aside>

  <div class="main-content">
    <div class="topbar">
      <h4>Student Dashboard</h4>
      <div class="user-badge">
        <?php if (!empty($student['profile_image'])): ?>
          <img src="../uploads/<?= htmlspecialchars($student['profile_image']) ?>"
               style="width:28px;height:28px;border-radius:50%;object-fit:cover;">
        <?php else: ?>
          <div class="avatar"><?= strtoupper(substr($student['full_name'],0,1)) ?></div>
        <?php endif; ?>
        <?= htmlspecialchars($student['full_name']) ?>
      </div>
    </div>

    <div class="page-body">

      <!-- Welcome Banner -->
      <div style="background:linear-gradient(135deg,#4f46e5,#7c3aed);border-radius:12px;padding:28px 32px;color:#fff;margin-bottom:24px;">
        <h2 style="margin-bottom:4px;">Welcome back, <?= htmlspecialchars(explode(' ', $student['full_name'])[0]) ?>! 👋</h2>
        <p style="opacity:0.85;font-size:0.9rem;">Here's a summary of your profile and enrollment status.</p>
      </div>

      <!-- Info Cards -->
      <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));">
        <div class="stat-card">
          <div class="stat-icon blue">📚</div>
          <div class="stat-info">
            <p>Course</p>
            <h3 style="font-size:1rem;line-height:1.3;"><?= htmlspecialchars($student['course']) ?></h3>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon <?= $student['status']==='Active' ? 'green' : 'red' ?>">
            <?= $student['status']==='Active' ? '✅' : '⛔' ?>
          </div>
          <div class="stat-info">
            <p>Account Status</p>
            <h3 style="font-size:1rem;"><?= htmlspecialchars($student['status']) ?></h3>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon purple">👤</div>
          <div class="stat-info">
            <p>Gender</p>
            <h3 style="font-size:1rem;"><?= htmlspecialchars($student['gender']) ?></h3>
          </div>
        </div>
      </div>

      <!-- Profile Card -->
      <div class="card">
        <div class="card-header">
          <h5>My Profile Summary</h5>
          <a href="profile.php" class="btn btn-sm btn-primary">✏️ Edit Profile</a>
        </div>
        <div class="card-body" style="display:flex;gap:28px;align-items:flex-start;">
          <?php if (!empty($student['profile_image'])): ?>
            <img src="../uploads/<?= htmlspecialchars($student['profile_image']) ?>"
                 style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);flex-shrink:0;">
          <?php else: ?>
            <div class="profile-avatar-big" style="width:90px;height:90px;font-size:2rem;flex-shrink:0;margin:0;">
              <?= strtoupper(substr($student['full_name'],0,1)) ?>
            </div>
          <?php endif; ?>
          <div style="flex:1;">
            <p><strong>Email:</strong> <?= htmlspecialchars($student['email']) ?></p>
            <p style="margin-top:8px;"><strong>Phone:</strong> <?= htmlspecialchars($student['phone'] ?: '—') ?></p>
            <p style="margin-top:8px;"><strong>Date of Birth:</strong> <?= htmlspecialchars($student['dob'] ?: '—') ?></p>
            <p style="margin-top:8px;"><strong>Address:</strong> <?= nl2br(htmlspecialchars($student['address'] ?: '—')) ?></p>
          </div>
        </div>
      </div>

    </div>
  </div><!-- main-content -->
</div><!-- layout -->
</body>
</html>

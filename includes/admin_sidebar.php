<?php
// Admin sidebar — include after admin_auth
$currentFile = basename($_SERVER['PHP_SELF']);
?>
<div class="layout">
<aside class="sidebar">
  <div class="sidebar-brand">
    <h3>🎓 Student Portal</h3>
    <span>Admin Panel</span>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-label">Main</div>
    <a href="dashboard.php" class="<?= $currentFile === 'dashboard.php' ? 'active' : '' ?>">
      <span class="icon">📊</span> Dashboard
    </a>
    <a href="students.php" class="<?= $currentFile === 'students.php' ? 'active' : '' ?>">
      <span class="icon">👥</span> All Students
    </a>
    <a href="add_student.php" class="<?= $currentFile === 'add_student.php' ? 'active' : '' ?>">
      <span class="icon">➕</span> Add Student
    </a>
    <div class="nav-label" style="margin-top:12px;">Communication</div>
    <a href="announcements.php" class="<?= $currentFile === 'announcements.php' ? 'active' : '' ?>">
      <span class="icon">📢</span> Announcements
    </a>
  </nav>
  <div class="sidebar-footer">
    <a href="../auth/logout.php">🚪 Logout</a>
  </div>
</aside>
<div class="main-content">

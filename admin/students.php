<?php
require_once '../includes/admin_auth.php';
require_once '../includes/db.php';
require_once '../includes/token_auth.php';

$admin  = getCurrentAdmin();
$search = "";

if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $search = trim($_GET['search']);
    $like   = "%" . $search . "%";
    $stmt   = mysqli_prepare($conn,
        "SELECT * FROM students WHERE full_name LIKE ? OR email LIKE ? ORDER BY id DESC"
    );
    mysqli_stmt_bind_param($stmt, "ss", $like, $like);
    mysqli_stmt_execute($stmt);
    $students = mysqli_stmt_get_result($stmt);
} else {
    $students = mysqli_query($conn, "SELECT * FROM students ORDER BY id DESC");
}
$total = mysqli_num_rows($students);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>All Students</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

  <div class="topbar">
    <h4>Students</h4>
    <div class="user-badge">
      <div class="avatar"><?= strtoupper(substr($admin['username'] ?? 'A', 0, 1)) ?></div>
      <?= htmlspecialchars($admin['username'] ?? 'Admin') ?>
    </div>
  </div>

  <div class="page-body">
    <div class="card">
      <div class="card-header">
        <h5>👥 All Students <span style="font-weight:400;color:var(--muted);font-size:0.85rem;">(<?= $total ?> found)</span></h5>
        <div style="display:flex;gap:10px;align-items:center;">
          <!-- Search -->
          <form method="GET" class="search-bar">
            <input type="text" name="search"
                   placeholder="Search by name or email"
                   value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-sm btn-secondary">🔍 Search</button>
            <?php if ($search): ?>
              <a href="students.php" class="btn btn-sm btn-secondary">✕ Clear</a>
            <?php endif; ?>
          </form>
          <a href="add_student.php" class="btn btn-sm btn-primary">➕ Add Student</a>
        </div>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Student</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Course</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($total === 0): ?>
              <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px;">No students found.</td></tr>
            <?php else: ?>
            <?php while ($row = mysqli_fetch_assoc($students)): ?>
            <tr>
              <td><?= $row['id'] ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <?php if (!empty($row['profile_image'])): ?>
                    <img src="../uploads/<?= htmlspecialchars($row['profile_image']) ?>" class="avatar-sm" alt="">
                  <?php else: ?>
                    <span class="avatar-placeholder"><?= strtoupper(substr($row['full_name'],0,1)) ?></span>
                  <?php endif; ?>
                  <div>
                    <strong><?= htmlspecialchars($row['full_name']) ?></strong>
                    <div style="font-size:0.78rem;color:var(--muted);"><?= htmlspecialchars($row['gender']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= htmlspecialchars($row['email']) ?></td>
              <td><?= htmlspecialchars($row['phone']) ?></td>
              <td><?= htmlspecialchars($row['course']) ?></td>
              <td>
                <span class="badge <?= $row['status']==='Active' ? 'badge-success' : 'badge-danger' ?>">
                  <?= htmlspecialchars($row['status']) ?>
                </span>
              </td>
              <td>
                <div style="display:flex;gap:5px;">
                  <a href="view_student.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info">👁 View</a>
                  <a href="edit_student.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">✏️ Edit</a>
                  <a href="delete_student.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger"
                     onclick="return confirm('Delete <?= htmlspecialchars(addslashes($row['full_name'])) ?>?')">🗑️</a>
                </div>
              </td>
            </tr>
            <?php endwhile; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php include '../includes/admin_sidebar_close.php'; ?>

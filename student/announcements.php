<?php
require_once '../includes/student_auth.php';
require_once '../includes/db.php';
require_once '../includes/token_auth.php';

$student = getCurrentStudent();
if (!$student) { header("Location: ../auth/login.php"); exit; }

$student_id = (int)$student['id'];

// Fetch announcements visible to this student:
// either target='all' or target='specific' and they're a recipient,
// and not past their expiry date
$announcements = mysqli_query($conn,
  "SELECT a.*, adm.username AS admin_name
   FROM announcements a
   LEFT JOIN admins adm ON adm.id = a.admin_id
   WHERE (a.target = 'all'
      OR (a.target = 'specific' AND EXISTS (
            SELECT 1 FROM announcement_recipients ar
            WHERE ar.announcement_id = a.id AND ar.student_id = $student_id
          )))
     AND (a.expiry_date IS NULL OR a.expiry_date >= CURDATE())
   ORDER BY a.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Announcements — Student</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.ann-grid { display:grid; gap:16px; }

.ann-card {
  background:#fff;
  border:1px solid #e5e7eb;
  border-radius:12px;
  padding:20px 24px;
  transition:box-shadow .15s;
}
.ann-card:hover { box-shadow:0 4px 16px rgba(0,0,0,.08); }

.ann-title { font-size:1.05rem; font-weight:600; color:#111827; margin:0 0 4px; }
.ann-meta  { font-size:.78rem; color:#6b7280; margin-bottom:10px; }
.ann-body  { font-size:.9rem; color:#374151; line-height:1.65; }

.badge-priority-Normal    { background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0; }
.badge-priority-Important { background:#fefce8; color:#92400e; border:1px solid #fde68a; }
.badge-priority-Urgent    { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }

.priority-badge {
  display:inline-block; font-size:.72rem; padding:2px 10px;
  border-radius:999px; font-weight:500;
}
.personal-badge {
  display:inline-flex; align-items:center; gap:4px;
  font-size:.72rem; padding:2px 10px; border-radius:999px;
  background:#ede9fe; color:#5b21b6; border:1px solid #ddd6fe; font-weight:500;
}

/* Filter pills */
.filter-bar { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px; }
.filter-pill {
  padding:6px 16px; border-radius:999px; border:1px solid #d1d5db;
  background:#fff; color:#374151; cursor:pointer; font-size:.85rem;
  transition:all .15s;
}
.filter-pill.active, .filter-pill:hover {
  background:#4f46e5; color:#fff; border-color:#4f46e5;
}

.date-filter-bar {
  display:flex; align-items:center; gap:8px; margin-bottom:20px;
  font-size:.85rem; color:#374151; flex-wrap:wrap;
}
.date-filter-bar input[type=date] {
  padding:6px 10px; border:1px solid #d1d5db; border-radius:8px; font-size:.85rem;
}
.btn-clear-date {
  background:none; border:1px solid #d1d5db; border-radius:8px;
  padding:6px 12px; font-size:.82rem; color:#6b7280; cursor:pointer;
}
.btn-clear-date:hover { background:#f3f4f6; }

/* Empty */
.empty-state { text-align:center; padding:60px 20px; color:#6b7280; }
.empty-state .emoji { font-size:3rem; display:block; margin-bottom:12px; }
</style>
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
      <a href="profile.php"><span class="icon">👤</span> My Profile</a>
      <a href="announcements.php" class="active"><span class="icon">📢</span> Announcements</a>
    </nav>
    <div class="sidebar-footer">
      <a href="../auth/logout.php">🚪 Logout</a>
    </div>
  </aside>

  <div class="main-content">
    <div class="topbar">
      <h4>📢 Announcements</h4>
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

      <?php
        // Gather all into array to allow client-side filtering + count
        $all = [];
        while ($r = mysqli_fetch_assoc($announcements)) $all[] = $r;
        $total    = count($all);
        $personal = array_filter($all, fn($a) => $a['target'] === 'specific');
        $urgent   = array_filter($all, fn($a) => $a['priority'] === 'Urgent');
      ?>

      <!-- Header info -->
      <div style="margin-bottom:20px;">
        <h5 style="margin:0 0 4px; color:#111827;">Your Announcements</h5>
        <p style="margin:0; font-size:.82rem; color:#6b7280;">
          <?= $total ?> announcement(s) — <?= count($personal) ?> personal, <?= count($urgent) ?> urgent
        </p>
      </div>

      <!-- Filter pills -->
      <div class="filter-bar">
        <button class="filter-pill active" onclick="filterAnn('all', this)">All (<?= $total ?>)</button>
        <button class="filter-pill" onclick="filterAnn('urgent', this)">🔴 Urgent (<?= count($urgent) ?>)</button>
        <button class="filter-pill" onclick="filterAnn('important', this)">🟡 Important</button>
        <button class="filter-pill" onclick="filterAnn('personal', this)">🎯 Personal (<?= count($personal) ?>)</button>
        <button class="filter-pill" onclick="filterAnn('general', this)">🌐 General</button>
      </div>

      <!-- Date filter -->
      <div class="date-filter-bar">
        <label>📅 Posted between:</label>
        <input type="date" id="dateFrom" onchange="applyFilters()">
        <span>and</span>
        <input type="date" id="dateTo" onchange="applyFilters()">
        <button type="button" class="btn-clear-date" onclick="clearDateFilter()">Clear dates</button>
      </div>

      <!-- Announcement cards -->
      <div class="ann-grid" id="annGrid">
        <?php if ($total === 0): ?>
          <div class="card">
            <div class="empty-state">
              <span class="emoji">📭</span>
              <p>No announcements yet. Check back later!</p>
            </div>
          </div>
        <?php else: ?>
          <?php foreach ($all as $ann):
            $priorityColors = [
              'Normal'    => '#15803d',
              'Important' => '#92400e',
              'Urgent'    => '#b91c1c',
            ];
            $leftColor = $priorityColors[$ann['priority']] ?? '#15803d';
            $createdDate = date('Y-m-d', strtotime($ann['created_at']));
          ?>
            <div class="ann-card"
                 data-priority="<?= strtolower($ann['priority']) ?>"
                 data-target="<?= $ann['target'] ?>"
                 data-created="<?= $createdDate ?>"
                 style="border-left:4px solid <?= $leftColor ?>;">
              <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                <div>
                  <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                    <h5 class="ann-title"><?= htmlspecialchars($ann['title']) ?></h5>
                    <span class="priority-badge badge-priority-<?= $ann['priority'] ?>">
                      <?= $ann['priority'] ?>
                    </span>
                    <?php if ($ann['target'] === 'specific'): ?>
                      <span class="personal-badge">🎯 Personal</span>
                    <?php endif; ?>
                  </div>
                  <div class="ann-meta">
                    📅 <?= date('M j, Y  ·  g:i A', strtotime($ann['created_at'])) ?>
                    &nbsp;·&nbsp; From: <?= htmlspecialchars($ann['admin_name']) ?>
                    <?php if (!empty($ann['expiry_date'])): ?>
                      &nbsp;·&nbsp; ⏳ Available until <?= date('M j, Y', strtotime($ann['expiry_date'])) ?>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <p class="ann-body"><?= nl2br(htmlspecialchars($ann['body'])) ?></p>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </div><!-- page-body -->
  </div><!-- main-content -->
</div><!-- layout -->

<script>
let currentType = 'all';

function filterAnn(type, pill) {
  // Update active pill
  document.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active'));
  pill.classList.add('active');
  currentType = type;
  applyFilters();
}

function applyFilters() {
  const from = document.getElementById('dateFrom').value;
  const to   = document.getElementById('dateTo').value;

  document.querySelectorAll('#annGrid .ann-card').forEach(card => {
    const priority = card.dataset.priority;
    const target   = card.dataset.target;
    const created  = card.dataset.created;

    let typeMatch = false;
    if (currentType === 'all')             typeMatch = true;
    else if (currentType === 'urgent')     typeMatch = priority === 'urgent';
    else if (currentType === 'important')  typeMatch = priority === 'important';
    else if (currentType === 'personal')   typeMatch = target   === 'specific';
    else if (currentType === 'general')    typeMatch = target   === 'all';

    let dateMatch = true;
    if (from && created < from) dateMatch = false;
    if (to   && created > to)   dateMatch = false;

    card.style.display = (typeMatch && dateMatch) ? '' : 'none';
  });
}

function clearDateFilter() {
  document.getElementById('dateFrom').value = '';
  document.getElementById('dateTo').value = '';
  applyFilters();
}
</script>
</body>
</html>

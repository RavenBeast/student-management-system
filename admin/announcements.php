<?php
require_once '../includes/admin_auth.php';
require_once '../includes/db.php';
require_once '../includes/token_auth.php';
require_once '../includes/functions.php';

$admin = getCurrentAdmin();

$message = '';
$messageType = '';

// ── Handle POST: create announcement ──────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $title    = cleanInput($_POST['title'] ?? '');
    $body     = cleanInput($_POST['body']  ?? '');
    $priority = in_array($_POST['priority'] ?? '', ['Normal','Important','Urgent']) ? $_POST['priority'] : 'Normal';
    $target   = ($_POST['target'] ?? '') === 'specific' ? 'specific' : 'all';
    $recipients = $_POST['recipients'] ?? [];

    $expiry_date = trim($_POST['expiry_date'] ?? '');
    $expiry_date = $expiry_date !== '' ? $expiry_date : null;

    if ($title === '' || $body === '') {
        $message = 'Title and message are required.';
        $messageType = 'error';
    } elseif ($target === 'specific' && empty($recipients)) {
        $message = 'Please select at least one student for a targeted announcement.';
        $messageType = 'error';
    } elseif ($expiry_date !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry_date)) {
        $message = 'Please provide a valid expiry date.';
        $messageType = 'error';
    } elseif ($expiry_date !== null && $expiry_date < date('Y-m-d')) {
        $message = 'Expiry date cannot be in the past.';
        $messageType = 'error';
    } else {
        $stmt = mysqli_prepare($conn,
            "INSERT INTO announcements (admin_id, title, body, priority, target, expiry_date) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'isssss', $admin['id'], $title, $body, $priority, $target, $expiry_date);
        if (mysqli_stmt_execute($stmt)) {
            $ann_id = mysqli_insert_id($conn);
            if ($target === 'specific') {
                $ins = mysqli_prepare($conn,
                    "INSERT IGNORE INTO announcement_recipients (announcement_id, student_id) VALUES (?, ?)");
                foreach ($recipients as $sid) {
                    $sid = (int)$sid;
                    mysqli_stmt_bind_param($ins, 'ii', $ann_id, $sid);
                    mysqli_stmt_execute($ins);
                }
            }
            $message = 'Announcement created successfully!';
            $messageType = 'success';
        } else {
            $message = 'Failed to create announcement. Please try again.';
            $messageType = 'error';
        }
    }
}

// ── Handle POST: delete announcement ──────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $del_id = (int)($_POST['ann_id'] ?? 0);
    if ($del_id > 0) {
        mysqli_query($conn, "DELETE FROM announcement_recipients WHERE announcement_id = $del_id");
        mysqli_query($conn, "DELETE FROM announcements WHERE id = $del_id");
        $message = 'Announcement deleted.';
        $messageType = 'success';
    }
}

// ── Fetch all announcements (newest first) ─────────────────────
$announcements = mysqli_query($conn,
    "SELECT a.*, adm.username AS admin_name,
            COUNT(ar.student_id) AS recipient_count
     FROM announcements a
     LEFT JOIN admins adm ON adm.id = a.admin_id
     LEFT JOIN announcement_recipients ar ON ar.announcement_id = a.id
     GROUP BY a.id
     ORDER BY a.created_at DESC");

// ── Fetch all active students for recipient selector ───────────
$students = mysqli_query($conn,
    "SELECT id, full_name, course FROM students WHERE status='Active' ORDER BY full_name ASC");
$studentList = [];
while ($s = mysqli_fetch_assoc($students)) {
    $studentList[] = $s;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Announcements — Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
/* ── Announcement-specific styles ────────────────────────────── */
.ann-grid { display:grid; gap:16px; }

.ann-card {
  background:#fff;
  border:1px solid #e5e7eb;
  border-radius:12px;
  padding:20px 24px;
  position:relative;
  transition:box-shadow .15s;
}
.ann-card:hover { box-shadow:0 4px 16px rgba(0,0,0,.08); }

.ann-card-header {
  display:flex;
  align-items:flex-start;
  justify-content:space-between;
  gap:12px;
  margin-bottom:10px;
}
.ann-title { font-size:1.05rem; font-weight:600; color:#111827; margin:0; }
.ann-meta  { font-size:.78rem; color:#6b7280; margin-top:4px; }
.ann-body  { font-size:.9rem; color:#374151; line-height:1.6; margin:10px 0; }

.badge-priority-Normal    { background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0; }
.badge-priority-Important { background:#fefce8; color:#92400e; border:1px solid #fde68a; }
.badge-priority-Urgent    { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }

.badge-target {
  display:inline-flex; align-items:center; gap:4px;
  font-size:.75rem; padding:2px 10px; border-radius:999px;
  border:1px solid #e5e7eb; background:#f9fafb; color:#374151;
}

.ann-actions { display:flex; gap:8px; flex-shrink:0; }

/* Modal */
.modal-backdrop {
  display:none; position:fixed; inset:0;
  background:rgba(0,0,0,.45); z-index:1000;
  align-items:center; justify-content:center;
}
.modal-backdrop.open { display:flex; }
.modal {
  background:#fff; border-radius:16px;
  width:min(640px,95vw); max-height:90vh;
  overflow-y:auto; padding:32px;
  box-shadow:0 20px 60px rgba(0,0,0,.2);
}
.modal-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
.modal-header h4 { margin:0; font-size:1.15rem; }
.modal-close { background:none; border:none; font-size:1.4rem; cursor:pointer; color:#6b7280; line-height:1; }

/* Student checkbox list */
.student-search-wrap { position:relative; margin-bottom:8px; }
.student-search-wrap input {
  width:100%; padding:8px 12px 8px 36px;
  border:1px solid #d1d5db; border-radius:8px;
  font-size:.9rem; box-sizing:border-box;
}
.student-search-wrap .search-icon {
  position:absolute; left:10px; top:50%; transform:translateY(-50%);
  font-size:.9rem; color:#9ca3af;
}
.student-check-list {
  max-height:220px; overflow-y:auto;
  border:1px solid #e5e7eb; border-radius:8px;
  padding:8px;
}
.student-check-item {
  display:flex; align-items:center; gap:10px;
  padding:6px 8px; border-radius:6px; cursor:pointer;
  transition:background .1s;
}
.student-check-item:hover { background:#f3f4f6; }
.student-check-item input[type=checkbox] { accent-color:#4f46e5; width:16px; height:16px; }
.student-check-item label { cursor:pointer; font-size:.88rem; color:#374151; flex:1; }
.student-check-item .course-tag { font-size:.75rem; color:#6b7280; }

.select-all-bar {
  display:flex; gap:10px; margin-bottom:6px; font-size:.82rem;
}
.select-all-bar a { color:#4f46e5; cursor:pointer; text-decoration:none; }
.select-all-bar a:hover { text-decoration:underline; }

/* Empty state */
.empty-state {
  text-align:center; padding:60px 20px; color:#6b7280;
}
.empty-state .emoji { font-size:3rem; display:block; margin-bottom:12px; }

/* Form helpers */
.form-group { margin-bottom:18px; }
.form-label { display:block; font-size:.85rem; font-weight:500; margin-bottom:6px; color:#374151; }
.form-control {
  width:100%; padding:9px 12px;
  border:1px solid #d1d5db; border-radius:8px;
  font-size:.9rem; box-sizing:border-box;
  font-family:inherit;
}
.form-control:focus { outline:none; border-color:#4f46e5; box-shadow:0 0 0 3px rgba(79,70,229,.12); }
textarea.form-control { resize:vertical; min-height:110px; }

.target-toggle {
  display:flex; gap:0; border:1px solid #d1d5db; border-radius:8px; overflow:hidden; width:fit-content;
}
.target-toggle label {
  padding:8px 20px; cursor:pointer; font-size:.88rem; transition:all .15s;
  color:#374151; user-select:none;
}
.target-toggle input[type=radio] { display:none; }
.target-toggle input[type=radio]:checked + label {
  background:#4f46e5; color:#fff; font-weight:500;
}

.modal-footer { display:flex; justify-content:flex-end; gap:10px; margin-top:24px; padding-top:16px; border-top:1px solid #f3f4f6; }

/* Recipient chips */
.recipient-chips { display:flex; flex-wrap:wrap; gap:6px; margin-top:6px; }
.chip {
  font-size:.75rem; padding:2px 10px; border-radius:999px;
  background:#ede9fe; color:#5b21b6; border:1px solid #ddd6fe;
}

/* Filter bar */
.filter-bar { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:14px; align-items:center; }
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

.badge-expired {
  display:inline-flex; align-items:center; gap:4px;
  font-size:.75rem; padding:2px 10px; border-radius:999px;
  background:#f3f4f6; color:#6b7280; border:1px solid #e5e7eb;
}
.ann-card.is-expired { opacity:.65; }
</style>
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

  <div class="topbar">
    <h4>📢 Announcements</h4>
    <div class="user-badge">
      <div class="avatar"><?= strtoupper(substr($admin['username'] ?? 'A', 0, 1)) ?></div>
      <?= htmlspecialchars($admin['username'] ?? 'Admin') ?>
    </div>
  </div>

  <div class="page-body">

    <?php if ($message): ?>
      <div class="<?= $messageType === 'success' ? 'success' : 'error' ?>" style="margin-bottom:16px;">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <!-- Top bar -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
      <div>
        <h5 style="margin:0; color:#111827;">All Announcements</h5>
        <p style="margin:2px 0 0; font-size:.82rem; color:#6b7280;">
          <?= mysqli_num_rows($announcements) ?> announcement(s) total
        </p>
      </div>
      <button class="btn btn-primary" onclick="openModal()">➕ New Announcement</button>
    </div>

    <!-- Filters -->
    <div class="filter-bar">
      <button class="filter-pill active" onclick="filterByStatus('all', this)">All</button>
      <button class="filter-pill" onclick="filterByStatus('active', this)">🟢 Active</button>
      <button class="filter-pill" onclick="filterByStatus('expired', this)">⏰ Expired</button>
    </div>
    <div class="date-filter-bar">
      <label>📅 Posted between:</label>
      <input type="date" id="dateFrom" onchange="applyFilters()">
      <span>and</span>
      <input type="date" id="dateTo" onchange="applyFilters()">
      <button type="button" class="btn-clear-date" onclick="clearDateFilter()">Clear dates</button>
      <span id="filterCount" style="color:#6b7280;"></span>
    </div>

    <!-- Announcements list -->
    <div class="ann-grid" id="annGrid">
      <?php if (mysqli_num_rows($announcements) === 0): ?>
        <div class="card">
          <div class="empty-state">
            <span class="emoji">📭</span>
            <p>No announcements yet. Create your first one!</p>
          </div>
        </div>
      <?php else: ?>
        <?php while ($ann = mysqli_fetch_assoc($announcements)): ?>
          <?php
            $priorityColors = [
              'Normal'    => ['#f0fdf4','#15803d','#bbf7d0'],
              'Important' => ['#fefce8','#92400e','#fde68a'],
              'Urgent'    => ['#fef2f2','#b91c1c','#fecaca'],
            ];
            $pc = $priorityColors[$ann['priority']] ?? $priorityColors['Normal'];
            $isExpired   = !empty($ann['expiry_date']) && $ann['expiry_date'] < date('Y-m-d');
            $createdDate = date('Y-m-d', strtotime($ann['created_at']));
          ?>
          <div class="ann-card <?= $isExpired ? 'is-expired' : '' ?>"
               data-status="<?= $isExpired ? 'expired' : 'active' ?>"
               data-created="<?= $createdDate ?>"
               style="border-left:4px solid <?= $pc[1] ?>;">
            <div class="ann-card-header">
              <div style="flex:1; min-width:0;">
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                  <h5 class="ann-title"><?= htmlspecialchars($ann['title']) ?></h5>
                  <span class="badge badge-priority-<?= $ann['priority'] ?>"
                        style="font-size:.72rem; padding:2px 10px; border-radius:999px;">
                    <?= $ann['priority'] ?>
                  </span>
                  <span class="badge-target">
                    <?= $ann['target'] === 'all' ? '🌐 All Students' : '🎯 ' . $ann['recipient_count'] . ' Student(s)' ?>
                  </span>
                  <?php if ($isExpired): ?>
                    <span class="badge-expired">⏰ Expired</span>
                  <?php endif; ?>
                </div>
                <div class="ann-meta">
                  📅 Posted <?= date('M j, Y • g:i A', strtotime($ann['created_at'])) ?>
                  &nbsp;·&nbsp; 👤 <?= htmlspecialchars($ann['admin_name']) ?>
                  <?php if (!empty($ann['expiry_date'])): ?>
                    &nbsp;·&nbsp; ⏳ <?= $isExpired ? 'Expired' : 'Expires' ?> <?= date('M j, Y', strtotime($ann['expiry_date'])) ?>
                  <?php endif; ?>
                </div>
              </div>
              <div class="ann-actions">
                <form method="POST" onsubmit="return confirm('Delete this announcement?');" style="display:inline;">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="ann_id" value="<?= $ann['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-danger">🗑 Delete</button>
                </form>
              </div>
            </div>
            <p class="ann-body"><?= nl2br(htmlspecialchars($ann['body'])) ?></p>

            <?php if ($ann['target'] === 'specific'): ?>
              <?php
                $recs = mysqli_query($conn,
                  "SELECT s.full_name FROM students s
                   JOIN announcement_recipients ar ON ar.student_id = s.id
                   WHERE ar.announcement_id = {$ann['id']}
                   ORDER BY s.full_name LIMIT 10");
              ?>
              <div class="recipient-chips">
                <?php while ($r = mysqli_fetch_assoc($recs)): ?>
                  <span class="chip"><?= htmlspecialchars($r['full_name']) ?></span>
                <?php endwhile; ?>
                <?php if ($ann['recipient_count'] > 10): ?>
                  <span class="chip" style="background:#f3f4f6;color:#6b7280;border-color:#e5e7eb;">
                    +<?= $ann['recipient_count'] - 10 ?> more
                  </span>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endwhile; ?>
      <?php endif; ?>
    </div>
  </div><!-- page-body -->

<?php include '../includes/admin_sidebar_close.php'; ?>

<!-- ── Create Announcement Modal ───────────────────────────── -->
<div class="modal-backdrop" id="annModal">
  <div class="modal">
    <div class="modal-header">
      <h4>📢 New Announcement</h4>
      <button class="modal-close" onclick="closeModal()">×</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="create">

      <div class="form-group">
        <label class="form-label">Title <span style="color:#ef4444;">*</span></label>
        <input type="text" name="title" class="form-control" placeholder="Announcement title…" required maxlength="255">
      </div>

      <div class="form-group">
        <label class="form-label">Message <span style="color:#ef4444;">*</span></label>
        <textarea name="body" class="form-control" placeholder="Write your announcement here…" required></textarea>
      </div>

      <div class="form-group">
        <label class="form-label">Priority</label>
        <select name="priority" class="form-control">
          <option value="Normal">🟢 Normal</option>
          <option value="Important">🟡 Important</option>
          <option value="Urgent">🔴 Urgent</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Expiry Date <span style="color:#9ca3af; font-weight:400;">(optional)</span></label>
        <input type="date" name="expiry_date" class="form-control" min="<?= date('Y-m-d') ?>">
        <p style="font-size:.78rem; color:#9ca3af; margin:6px 0 0;">Leave blank for no expiry. After this date the announcement is hidden from students and marked Expired here.</p>
      </div>

      <div class="form-group">
        <label class="form-label">Audience</label>
        <div class="target-toggle">
          <input type="radio" name="target" id="t-all" value="all" checked onchange="toggleRecipients(this)">
          <label for="t-all">🌐 All Students</label>
          <input type="radio" name="target" id="t-specific" value="specific" onchange="toggleRecipients(this)">
          <label for="t-specific">🎯 Specific Students</label>
        </div>
      </div>

      <!-- Specific student selector -->
      <div class="form-group" id="recipientSection" style="display:none;">
        <label class="form-label">Select Students</label>
        <div class="student-search-wrap">
          <span class="search-icon">🔍</span>
          <input type="text" id="studentSearch" placeholder="Search by name or course…" oninput="filterStudents()">
        </div>
        <div class="select-all-bar">
          <a onclick="selectAll()">Select all</a>
          <span style="color:#d1d5db;">|</span>
          <a onclick="clearAll()">Clear all</a>
        </div>
        <div class="student-check-list" id="studentCheckList">
          <?php foreach ($studentList as $s): ?>
            <div class="student-check-item" data-name="<?= strtolower(htmlspecialchars($s['full_name'])) ?>" data-course="<?= strtolower(htmlspecialchars($s['course'])) ?>">
              <input type="checkbox" name="recipients[]" value="<?= $s['id'] ?>" id="st_<?= $s['id'] ?>">
              <label for="st_<?= $s['id'] ?>">
                <?= htmlspecialchars($s['full_name']) ?>
                <span class="course-tag">&nbsp;·&nbsp;<?= htmlspecialchars($s['course']) ?></span>
              </label>
            </div>
          <?php endforeach; ?>
          <?php if (empty($studentList)): ?>
            <p style="text-align:center; color:#9ca3af; padding:16px 0; font-size:.85rem;">No active students found.</p>
          <?php endif; ?>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
        <button type="submit" class="btn btn-primary">📤 Publish Announcement</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal()  { document.getElementById('annModal').classList.add('open'); }
function closeModal() { document.getElementById('annModal').classList.remove('open'); }

// Close on backdrop click
document.getElementById('annModal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});

function toggleRecipients(el) {
  document.getElementById('recipientSection').style.display =
    el.value === 'specific' ? 'block' : 'none';
}

function filterStudents() {
  const q = document.getElementById('studentSearch').value.toLowerCase();
  document.querySelectorAll('#studentCheckList .student-check-item').forEach(item => {
    const match = item.dataset.name.includes(q) || item.dataset.course.includes(q);
    item.style.display = match ? '' : 'none';
  });
}

let currentStatus = 'all';

function filterByStatus(status, pill) {
  document.querySelectorAll('.filter-bar .filter-pill').forEach(p => p.classList.remove('active'));
  pill.classList.add('active');
  currentStatus = status;
  applyFilters();
}

function applyFilters() {
  const from = document.getElementById('dateFrom').value;
  const to   = document.getElementById('dateTo').value;
  let visible = 0;

  document.querySelectorAll('#annGrid .ann-card').forEach(card => {
    const status  = card.dataset.status;
    const created = card.dataset.created;

    let statusMatch = (currentStatus === 'all') || (status === currentStatus);
    let dateMatch = true;
    if (from && created < from) dateMatch = false;
    if (to   && created > to)   dateMatch = false;

    const show = statusMatch && dateMatch;
    card.style.display = show ? '' : 'none';
    if (show) visible++;
  });

  const countEl = document.getElementById('filterCount');
  const total = document.querySelectorAll('#annGrid .ann-card').length;
  countEl.textContent = (from || to || currentStatus !== 'all') ? `Showing ${visible} of ${total}` : '';
}

function clearDateFilter() {
  document.getElementById('dateFrom').value = '';
  document.getElementById('dateTo').value = '';
  applyFilters();
}

function selectAll() {
  document.querySelectorAll('#studentCheckList input[type=checkbox]').forEach(cb => {
    if (cb.closest('.student-check-item').style.display !== 'none') cb.checked = true;
  });
}

function clearAll() {
  document.querySelectorAll('#studentCheckList input[type=checkbox]').forEach(cb => cb.checked = false);
}

// Re-open modal with error if validation failed server-side
<?php if ($messageType === 'error' && isset($_POST['action']) && $_POST['action'] === 'create'): ?>
window.addEventListener('load', () => openModal());
<?php endif; ?>
</script>
</body>
</html>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$me = me();

$success = $error = '';

// ── ADD circular ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_circular'])) {
    $title   = trim($_POST['title']   ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($title) || empty($message)) {
        $error = "Title and message are required.";
    } else {
        $s = $conn->prepare(
            "INSERT INTO circulars (title, message, created_by) VALUES (?, ?, ?)"
        );
        $s->bind_param("ssi", $title, $message, $me['user_id']);
        if ($s->execute()) $success = "Circular published successfully.";
        else $error = "Failed to publish circular.";
        $s->close();
    }
}

// ── DELETE circular ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_circular'])) {
    $id = (int)$_POST['delete_circular'];
    $s  = $conn->prepare("DELETE FROM circulars WHERE circular_id = ?");
    $s->bind_param("i", $id); $s->execute(); $s->close();
    $success = "Circular deleted.";
}

// ── Fetch circulars ────────────────────────────────────────
$circulars = $conn->query(
    "SELECT c.circular_id, c.title, c.message, c.created_at,
            u.name AS created_by_name
     FROM circulars c
     JOIN users u ON c.created_by = u.user_id
     ORDER BY c.created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Circulars — CattleCare Admin</title>
    <link rel="stylesheet" href="/cattlev2/css/admin.css">
    <style>
        .circular-item {
            border: 1px solid #e4ede4;
            border-radius: 14px;
            padding: 20px 22px;
            margin-bottom: 16px;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,.04);
            transition: box-shadow .2s;
        }
        .circular-item:hover { box-shadow: 0 4px 16px rgba(45,106,53,.1); }
        .circular-title {
            font-size: 1rem;
            font-weight: 700;
            color: #1e5c23;
            margin-bottom: 8px;
        }
        .circular-body {
            font-size: 0.875rem;
            color: #4a6650;
            line-height: 1.7;
            margin-bottom: 12px;
        }
        .circular-meta {
            font-size: 0.75rem;
            color: #b0c4b1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }
    </style>
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>Circulars</h1>
            <div class="tb-right">
                <button class="btn btn-primary btn-sm" onclick="openModal('addCircularModal')">
                    ➕ New Circular
                </button>
            </div>
        </div>
        <div class="page-content">

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($circulars->num_rows === 0): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <div class="empty-icon">📢</div>
                            <p>No circulars published yet. Create the first one!</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php while ($c = $circulars->fetch_assoc()): ?>
                    <div class="circular-item">
                        <div class="circular-title">📢 <?= htmlspecialchars($c['title']) ?></div>
                        <div class="circular-body"><?= nl2br(htmlspecialchars($c['message'])) ?></div>
                        <div class="circular-meta">
                            <span>
                                👤 <?= htmlspecialchars($c['created_by_name']) ?>
                                &nbsp;•&nbsp;
                                📅 <?= date('d M Y, h:i A', strtotime($c['created_at'])) ?>
                            </span>
                            <form method="post"
                                  onsubmit="return confirm('Delete this circular?')"
                                  style="display:inline">
                                <input type="hidden" name="delete_circular"
                                       value="<?= $c['circular_id'] ?>">
                                <button class="btn btn-danger btn-sm">🗑 Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- ── New Circular Modal ── -->
<div class="modal-overlay" id="addCircularModal">
    <div class="modal wide">
        <div class="modal-header">
            <h3>📢 Publish New Circular</h3>
            <button class="modal-close" onclick="closeModal('addCircularModal')">✕</button>
        </div>
        <form method="post">
            <input type="hidden" name="add_circular" value="1">
            <div class="form-group">
                <label>Title *</label>
                <input type="text" name="title"
                       placeholder="e.g. FMD Outbreak Alert"
                       required>
            </div>
            <div class="form-group">
                <label>Message *</label>
                <textarea name="message" rows="5"
                          placeholder="Write the circular content here..."
                          style="border-radius:14px"
                          required></textarea>
            </div>
            <div style="display:flex;gap:10px;margin-top:6px;">
                <button type="submit" class="btn btn-primary">Publish</button>
                <button type="button" class="btn btn-secondary"
                        onclick="closeModal('addCircularModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(function(el) {
    el.addEventListener('click', function(e) { if (e.target === el) el.classList.remove('open'); });
});
<?php if ($error && isset($_POST['add_circular'])): ?>
    openModal('addCircularModal');
<?php endif; ?>
</script>
</body>
</html>
<?php $conn->close(); ?>

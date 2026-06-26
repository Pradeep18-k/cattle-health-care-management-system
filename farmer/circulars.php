<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('owner');

$circulars = $conn->query(
    "SELECT c.circular_id, c.title, c.message, c.created_at,
            u.name AS created_by
     FROM circulars c
     JOIN users u ON c.created_by = u.user_id
     ORDER BY c.created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Circulars — Farmer Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/farmer.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_farmer.php'; ?>
    <div class="main">
        <div class="topbar"><h1>Circulars & Announcements</h1></div>
        <div class="page-content">

            <?php if ($circulars->num_rows === 0): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <div class="empty-icon">📢</div>
                            <p>No circulars published yet. Check back later.</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    📋 <?= $circulars->num_rows ?> announcement(s) from the administration.
                </div>
                <?php while ($c = $circulars->fetch_assoc()): ?>
                    <div class="circular-item">
                        <div class="circular-title">📢 <?= htmlspecialchars($c['title']) ?></div>
                        <div class="circular-body">
                            <?= nl2br(htmlspecialchars($c['message'])) ?>
                        </div>
                        <div class="circular-meta">
                            👤 Posted by <?= htmlspecialchars($c['created_by']) ?>
                            &nbsp;•&nbsp;
                            📅 <?= date('d M Y, h:i A', strtotime($c['created_at'])) ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>

        </div>
    </div>
</div>
</body>
</html>
<?php $conn->close(); ?>

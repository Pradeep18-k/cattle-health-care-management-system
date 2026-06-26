<?php
//session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('vet');
$me = me();
$vet_id = $me['role_id'];
if (!$vet_id) {
    $vet_id = (int) $me['user_id'];
    $_SESSION['role_id'] = $vet_id;
}

// Stats
$s1 = $conn->prepare("SELECT COUNT(*) FROM diagnosis_requests WHERE vet_id=? AND status='Pending'");
$s1->bind_param("i",$vet_id); $s1->execute(); $s1->bind_result($pending); $s1->fetch(); $s1->close();

$s2 = $conn->prepare("SELECT COUNT(*) FROM diagnosis_requests WHERE vet_id=? AND status='Visit Clinic'");
$s2->bind_param("i",$vet_id); $s2->execute(); $s2->bind_result($visit); $s2->fetch(); $s2->close();

$s3 = $conn->prepare("SELECT COUNT(*) FROM diagnosis_requests WHERE vet_id=? AND status='In Treatment'");
$s3->bind_param("i",$vet_id); $s3->execute(); $s3->bind_result($treating); $s3->fetch(); $s3->close();

$s4 = $conn->prepare("SELECT COUNT(*) FROM diagnosis_requests WHERE vet_id=? AND status='Resolved'");
$s4->bind_param("i",$vet_id); $s4->execute(); $s4->bind_result($resolved); $s4->fetch(); $s4->close();

// Recent pending
$recent = $conn->prepare(
    "SELECT dr.request_id, dr.severity, dr.status, dr.created_at,
            c.tag_number AS cattle_name,
            u.name AS owner_name
     FROM diagnosis_requests dr
     JOIN cattle c ON dr.cattle_id = c.cattle_id
     JOIN users u ON dr.owner_id = u.user_id AND u.role = 'owner'
     WHERE dr.vet_id = ? AND dr.status IN ('Pending','Visit Clinic')
     ORDER BY FIELD(dr.status,'Visit Clinic','Pending'), dr.created_at ASC
     LIMIT 6"
);
$recent->bind_param("i",$vet_id); $recent->execute();
$recent_res = $recent->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Vet Dashboard - CattleCare</title>
    <link rel="stylesheet" href="/cattlev2/css/vet.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_vet.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>Vet Dashboard</h1>
            <div class="tb-right">
                <span class="greeting">👋 Welcome, Dr. <?= htmlspecialchars($me['name']) ?></span>
            </div>
        </div>
        <div class="page-content">

            <?php if ($pending > 0): ?>
                <div class="alert alert-warning">
                    ⏳ You have <strong><?= $pending ?> pending</strong> symptom request(s) waiting for your review.
                    <a href="<?= htmlspecialchars(route_url('vet/pending_requests')) ?>" style="margin-left:10px;font-weight:600;color:#92400e;">Review Now →</a>
                </div>
            <?php endif; ?>
            <?php if ($visit > 0): ?>
                <div class="alert alert-danger">
                    🚨 <strong><?= $visit ?> severe case(s)</strong> marked as Visit Clinic — follow up with farmers.
                </div>
            <?php endif; ?>

            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-icon si-amber">⏳</div>
                    <div class="stat-info"><div class="val"><?= $pending ?></div><div class="lbl">Pending</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-red">🚨</div>
                    <div class="stat-info"><div class="val"><?= $visit ?></div><div class="lbl">Visit Clinic</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-blue">💊</div>
                    <div class="stat-info"><div class="val"><?= $treating ?></div><div class="lbl">In Treatment</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-green">✅</div>
                    <div class="stat-info"><div class="val"><?= $resolved ?></div><div class="lbl">Resolved</div></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>⏳ Requests Needing Attention</h3>
                    <a href="<?= htmlspecialchars(route_url('vet/pending_requests')) ?>" class="btn btn-secondary btn-sm">View All Pending</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Cattle</th><th>Owner</th><th>Severity</th><th>Status</th><th>Received</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                        <?php if ($recent_res->num_rows === 0): ?>
                            <tr><td colspan="6">
                                <div class="empty-state"><div class="empty-icon">✅</div><p>No pending requests. All caught up!</p></div>
                            </td></tr>
                        <?php else: ?>
                            <?php while ($r = $recent_res->fetch_assoc()):
                                $scls = match($r['status']) {'Pending'=>'badge-pending','Visit Clinic'=>'badge-visit',default=>'badge-treating'};
                                $sevcls = match($r['severity']) {'Mild'=>'badge-mild','Moderate'=>'badge-moderate',default=>'badge-severe'};
                            ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($r['cattle_name'] ?? '') ?></strong></td>
                                    <td><?= htmlspecialchars($r['owner_name'] ?? '') ?></td>
                                    <td><span class="badge <?= $sevcls ?>"><?= $r['severity'] ?></span></td>
                                    <td><span class="badge <?= $scls ?>"><?= $r['status'] ?></span></td>
                                    <td style="font-size:.8rem"><?= date('d M Y h:i A', strtotime($r['created_at'])) ?></td>
                                    <td><a href="<?= htmlspecialchars(route_url('vet/review_request')) ?>&amp;id=<?= $r['request_id'] ?>" class="btn btn-primary btn-sm">Review</a></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
<?php $conn->close(); ?>

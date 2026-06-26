<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('vet');
$me = me();
$vet_id = $me['role_id'];
if (!$vet_id) {
    $vet_id = (int) $me['user_id'];
    $_SESSION['role_id'] = $vet_id;
}

$filter = $_GET['status'] ?? 'all';
$resolved_msg = isset($_GET['resolved']) ? true : false;

if ($filter !== 'all') {
    $stmt = $conn->prepare(
        "SELECT dr.request_id, dr.severity, dr.status, dr.created_at, dr.updated_at,
                c.tag_number AS cattle_name,
                u.name AS owner_name
         FROM diagnosis_requests dr
         JOIN cattle c ON dr.cattle_id=c.cattle_id
         JOIN users u ON dr.owner_id = u.user_id AND u.role = 'owner'
         WHERE dr.vet_id=? AND dr.status=?
         ORDER BY dr.updated_at DESC"
    );
    $stmt->bind_param("is",$vet_id,$filter);
} else {
    $stmt = $conn->prepare(
        "SELECT dr.request_id, dr.severity, dr.status, dr.created_at, dr.updated_at,
                c.tag_number AS cattle_name,
                u.name AS owner_name
         FROM diagnosis_requests dr
         JOIN cattle c ON dr.cattle_id=c.cattle_id
         JOIN users u ON dr.owner_id = u.user_id AND u.role = 'owner'
         WHERE dr.vet_id=?
         ORDER BY dr.updated_at DESC"
    );
    $stmt->bind_param("i",$vet_id);
}
$stmt->execute();
$res = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Requests - Vet Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/vet.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_vet.php'; ?>
    <div class="main">
        <div class="topbar"><h1>All Requests</h1></div>
        <div class="page-content">

            <?php if ($resolved_msg): ?>
                <div class="alert alert-success">✅ Request marked as resolved. Cattle status updated to Healthy.</div>
            <?php endif; ?>

            <!-- Filter tabs -->
            <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
                <?php foreach(['all'=>'All','Pending'=>'⏳ Pending','In Treatment'=>'💊 In Treatment','Visit Clinic'=>'🏥 Visit Clinic','Resolved'=>'✅ Resolved'] as $val=>$label): ?>
                    <a href="<?= htmlspecialchars(route_url('vet/all_requests', ['status' => $val])) ?>"
                       class="btn <?= $filter===$val ? 'btn-primary' : 'btn-secondary' ?> btn-sm">
                        <?= $label ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>📋 Requests</h3>
                    <span style="font-size:.8rem;color:#8ab48e"><?= $res->num_rows ?> records</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Cattle</th><th>Owner</th><th>Severity</th><th>Status</th><th>Reported</th><th>Updated</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                        <?php if ($res->num_rows === 0): ?>
                            <tr><td colspan="7"><div class="empty-state"><div class="empty-icon">📋</div><p>No requests found.</p></div></td></tr>
                        <?php else: ?>
                            <?php while ($r = $res->fetch_assoc()):
                                $st = $r['status'];
                                $st_cls = match($st) { 'Pending'=>'badge-pending','Visit Clinic'=>'badge-visit','In Treatment'=>'badge-treatment',default=>'badge-resolved' };
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($r['cattle_name'] ?? '') ?></strong></td>
                                <td><?= htmlspecialchars($r['owner_name'] ?? '') ?></td>
                                <td><span class="badge badge-<?= strtolower($r['severity']) ?>"><?= $r['severity'] ?></span></td>
                                <td><span class="badge <?= $st_cls ?>"><?= $st ?></span></td>
                                <td style="font-size:.8rem"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                                <td style="font-size:.8rem"><?= date('d M Y', strtotime($r['updated_at'])) ?></td>
                                <td>
                                    <?php if ($st !== 'Resolved'): ?>
                                        <a href="<?= htmlspecialchars(route_url('vet/review_request')) ?>&amp;id=<?= $r['request_id'] ?>" class="btn btn-primary btn-sm">Review</a>
                                    <?php else: ?>
                                        <span style="font-size:.75rem;color:#b0c4b1">Resolved</span>
                                    <?php endif; ?>
                                </td>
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

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('owner');
$me = me();
$owner_id = $me['role_id'];
if (!$owner_id) {
    $owner_id = (int) $me['user_id'];
    $_SESSION['role_id'] = $owner_id;
}

$requests = $conn->prepare(
    "SELECT dr.request_id, dr.severity, dr.status, dr.notes, dr.vet_response, dr.created_at, dr.updated_at,
            c.tag_number AS cattle_name,
            u.name AS vet_name, d.clinic_name
     FROM diagnosis_requests dr
     JOIN cattle c ON dr.cattle_id = c.cattle_id
     JOIN users u ON dr.vet_id = u.user_id AND u.role = 'vet'
     LEFT JOIN doctors d ON d.user_id = u.user_id
     WHERE dr.owner_id = ?
     ORDER BY dr.created_at DESC"
);
$requests->bind_param("i", $owner_id);
$requests->execute();
$res = $requests->get_result();

$symp_map = [];
$sq = $conn->prepare(
    "SELECT rs.request_id, s.symptom_name
     FROM request_symptoms rs
     JOIN symptoms s ON rs.symptom_id = s.symptom_id
     JOIN diagnosis_requests dr ON rs.request_id = dr.request_id
     WHERE dr.owner_id = ?"
);
$sq->bind_param("i", $owner_id);
$sq->execute();
$sq_res = $sq->get_result();
while ($row = $sq_res->fetch_assoc()) {
    $symp_map[$row['request_id']][] = $row['symptom_name'];
}

$treat_map = [];
$tq = $conn->prepare(
    "SELECT t.*, dr.request_id
     FROM treatment t
     JOIN diagnosis_requests dr ON t.request_id = dr.request_id
     WHERE dr.owner_id = ?
       AND t.request_id IS NOT NULL"
);
$tq->bind_param("i", $owner_id);
$tq->execute();
$tq_res = $tq->get_result();
while ($row = $tq_res->fetch_assoc()) {
    $treat_map[$row['request_id']][] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Requests - Farmer Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/farmer.css">
    <style>
        .req-card { border:1px solid #e4ede4; border-radius:16px; overflow:hidden; margin-bottom:20px; background:#fff; box-shadow:0 2px 10px rgba(0,0,0,.05); }
        .req-header { padding:16px 20px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; }
        .req-header.pending { background:#fffbeb; border-bottom:1px solid #fde68a; }
        .req-header.visit { background:#fee2e2; border-bottom:1px solid #fca5a5; }
        .req-header.treating { background:#e3f2fd; border-bottom:1px solid #90caf9; }
        .req-header.resolved { background:#e8f5e9; border-bottom:1px solid #a5d6a7; }
        .req-body { padding:18px 20px; }
        .sym-tag { display:inline-block; background:#e8f5e9; color:#1e5c23; padding:3px 10px; border-radius:20px; font-size:.75rem; margin:2px; }
        .treat-row { display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px; padding:10px 0; border-bottom:1px solid #f0f5f0; font-size:.85rem; }
        .treat-row:last-child { border-bottom:none; }
        .status-badge { padding:4px 14px; border-radius:20px; font-size:.75rem; font-weight:700; text-transform:uppercase; }
        .sb-pending { background:#fff8e1; color:#d97706; border:1px solid #fde68a; }
        .sb-visit { background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; }
        .sb-treating { background:#e3f2fd; color:#1565c0; border:1px solid #90caf9; }
        .sb-resolved { background:#e8f5e9; color:#1e5c23; border:1px solid #a5d6a7; }
        .sev-mild { color:#2d6a35; font-weight:600; }
        .sev-mod { color:#d97706; font-weight:600; }
        .sev-severe { color:#dc2626; font-weight:600; }
    </style>
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_farmer.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>My Symptom Reports</h1>
            <div class="tb-right">
                <a href="<?= htmlspecialchars(route_url('farmer/report_symptoms')) ?>" class="btn btn-primary btn-sm">+ New Report</a>
            </div>
        </div>
        <div class="page-content">

            <?php if ($res->num_rows === 0): ?>
                <div class="card"><div class="card-body">
                    <div class="empty-state">
                        <div class="empty-icon">REQ</div>
                        <p>No symptom reports yet. <a href="<?= htmlspecialchars(route_url('farmer/report_symptoms')) ?>">Report symptoms</a></p>
                    </div>
                </div></div>
            <?php else: ?>
                <?php while ($r = $res->fetch_assoc()): ?>
                    <?php
                    $hcls = match($r['status']) { 'Pending' => 'pending', 'Visit Clinic' => 'visit', 'In Treatment' => 'treating', default => 'resolved' };
                    $scls = match($r['status']) { 'Pending' => 'sb-pending', 'Visit Clinic' => 'sb-visit', 'In Treatment' => 'sb-treating', default => 'sb-resolved' };
                    $sevcls = match($r['severity']) { 'Mild' => 'sev-mild', 'Moderate' => 'sev-mod', default => 'sev-severe' };
                    $syms = $symp_map[$r['request_id']] ?? [];
                    $treats = $treat_map[$r['request_id']] ?? [];
                    ?>
                    <div class="req-card">
                        <div class="req-header <?= $hcls ?>">
                            <div>
                                <strong style="font-size:.95rem;color:#1e5c23;">
                                    <?= htmlspecialchars($r['cattle_name'] ?? '') ?>
                                </strong>
                                <div style="font-size:.78rem;color:#8ab48e;margin-top:3px;">
                                    Dr. <?= htmlspecialchars($r['vet_name']) ?>
                                    <?= $r['clinic_name'] ? ' - ' . htmlspecialchars($r['clinic_name']) : '' ?>
                                    &nbsp;|&nbsp; <?= date('d M Y, h:i A', strtotime($r['created_at'])) ?>
                                </div>
                            </div>
                            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                <span class="<?= $sevcls ?>">Severity: <?= htmlspecialchars($r['severity']) ?></span>
                                <span class="status-badge <?= $scls ?>"><?= htmlspecialchars($r['status']) ?></span>
                            </div>
                        </div>

                        <div class="req-body">
                            <div style="margin-bottom:12px;">
                                <strong style="font-size:.8rem;color:#5a7a5e;text-transform:uppercase;letter-spacing:.05em;">Reported Symptoms</strong>
                                <div style="margin-top:6px;">
                                    <?php if (empty($syms)): ?>
                                        <span style="color:#b0c4b1;font-size:.82rem;">None recorded</span>
                                    <?php else: ?>
                                        <?php foreach ($syms as $sym): ?>
                                            <span class="sym-tag"><?= htmlspecialchars($sym) ?></span>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ($r['notes']): ?>
                                <div style="margin-bottom:12px;padding:10px 14px;background:#f5faf5;border-radius:10px;font-size:.85rem;color:#4a6650;">
                                    <strong>Your notes:</strong> <?= htmlspecialchars($r['notes']) ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($r['status'] === 'Visit Clinic'): ?>
                                <div style="padding:12px 16px;background:#fee2e2;border-radius:10px;color:#991b1b;font-size:.875rem;margin-bottom:12px;">
                                    <strong>Visit Clinic Required:</strong>
                                    <?= $r['vet_response'] ? htmlspecialchars($r['vet_response']) : 'Your vet has determined that your cattle needs an in-person clinic visit.' ?>
                                </div>
                            <?php elseif ($r['vet_response']): ?>
                                <div style="padding:12px 16px;background:#e3f2fd;border-radius:10px;color:#1565c0;font-size:.875rem;margin-bottom:12px;">
                                    <strong>Vet Response:</strong> <?= htmlspecialchars($r['vet_response']) ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($treats)): ?>
                                <div>
                                    <strong style="font-size:.8rem;color:#5a7a5e;text-transform:uppercase;letter-spacing:.05em;">Treatment Prescribed</strong>
                                    <div style="margin-top:8px;border:1px solid #e4ede4;border-radius:10px;overflow:hidden;">
                                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0;background:#f5faf5;padding:8px 14px;">
                                            <span style="font-size:.72rem;font-weight:700;color:#5a7a5e;text-transform:uppercase;">Medicine</span>
                                            <span style="font-size:.72rem;font-weight:700;color:#5a7a5e;text-transform:uppercase;">Dosage</span>
                                            <span style="font-size:.72rem;font-weight:700;color:#5a7a5e;text-transform:uppercase;">Duration</span>
                                        </div>
                                        <?php foreach ($treats as $t): ?>
                                            <div class="treat-row" style="padding:10px 14px;">
                                                <span style="font-weight:600;color:#1e5c23;"><?= htmlspecialchars($t['medicine_name']) ?></span>
                                                <span style="color:#4a6650;"><?= htmlspecialchars($t['dosage'] ?? '---') ?></span>
                                                <span style="color:#4a6650;"><?= htmlspecialchars($t['duration'] ?? '---') ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php elseif ($r['status'] === 'Pending'): ?>
                                <div style="padding:10px 14px;background:#fff8e1;border-radius:10px;font-size:.85rem;color:#92400e;">
                                    Waiting for vet to review your report.
                                </div>
                            <?php endif; ?>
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

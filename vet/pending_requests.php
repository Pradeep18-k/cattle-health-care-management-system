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
 
$requests = $conn->prepare(
    "SELECT dr.request_id, dr.severity, dr.status, dr.notes, dr.created_at,
            c.tag_number AS cattle_name, c.breed,
            u.name AS owner_name
     FROM diagnosis_requests dr
     JOIN cattle c ON dr.cattle_id = c.cattle_id
     JOIN users u ON dr.owner_id = u.user_id AND u.role = 'owner'
     WHERE dr.vet_id = ? AND dr.status IN ('Pending','Visit Clinic')
     ORDER BY FIELD(dr.status,'Visit Clinic','Pending'),
              dr.severity = 'Severe' DESC,
              dr.created_at ASC"
);
$requests->bind_param("i", $vet_id);
$requests->execute();
$res = $requests->get_result();
 
// Symptom map
$symp_map = [];
$sq = $conn->prepare(
    "SELECT rs.request_id, s.symptom_name
     FROM request_symptoms rs
     JOIN symptoms s              ON rs.symptom_id = s.symptom_id
     JOIN diagnosis_requests dr   ON rs.request_id  = dr.request_id
     WHERE dr.vet_id = ?"
);
$sq->bind_param("i", $vet_id);
$sq->execute();
$sq_res = $sq->get_result();
while ($row = $sq_res->fetch_assoc()) {
    $symp_map[$row['request_id']][] = $row['symptom_name'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pending Requests — Vet Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/vet.css">
    <style>
        .sym-tag {
            display: inline-block;
            background: #e8f5e9;
            color: #1e5c23;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: .72rem;
            font-weight: 600;
            margin: 2px;
        }
    </style>
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_vet.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>Pending Requests</h1>
            <div class="tb-right">
                <span style="font-size:.82rem;color:#8ab48e;">
                    <?= $res->num_rows ?> request(s) awaiting review
                </span>
            </div>
        </div>
        <div class="page-content">
 
            <?php if ($res->num_rows === 0): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <div class="empty-icon">✅</div>
                            <p>No pending requests. All caught up!</p>
                        </div>
                    </div>
                </div>
 
            <?php else: ?>
 
                <div class="alert alert-info" style="margin-bottom:20px;">
                    📋 Requests are sorted by severity — <strong>Severe first</strong>.
                    Click <strong>Review &amp; Respond</strong> to add treatment or advise clinic visit.
                </div>
 
                <?php while ($r = $res->fetch_assoc()):
                    $scls   = $r['status'] === 'Visit Clinic' ? 'badge-visit' : 'badge-pending';
                    $sevcls = match($r['severity']) {
                        'Mild'     => 'badge-mild',
                        'Moderate' => 'badge-moderate',
                        default    => 'badge-severe'
                    };
                    $syms   = $symp_map[$r['request_id']] ?? [];
                    $border = match($r['severity']) {
                        'Severe'   => 'border-left:4px solid #dc2626;',
                        'Moderate' => 'border-left:4px solid #d97706;',
                        default    => 'border-left:4px solid #2d6a35;'
                    };
                    $tag_number  = $r['tag_number']   ?? '';
                    $cattle_name = $r['cattle_name']  ?? '';
                    $owner_name  = $r['owner_name']   ?? '';
                    $breed       = $r['breed']        ?? '---';
                ?>
                    <div class="card" style="<?= $border ?>">
                        <div class="card-header">
                            <div>
                                <h3>
                                    🐄 <?= htmlspecialchars($tag_number) ?>
                                    <?= !empty($cattle_name) ? '(' . htmlspecialchars($cattle_name) . ')' : '' ?>
                                </h3>
                                <div style="font-size:.8rem;color:#8ab48e;margin-top:3px;
                                            display:flex;gap:12px;flex-wrap:wrap;">
                                    <span>👤 Owner: <?= htmlspecialchars($owner_name) ?></span>
                                    <span>🐄 Breed: <?= htmlspecialchars($breed) ?></span>
                                    <span>📅 <?= date('d M Y h:i A', strtotime($r['created_at'])) ?></span>
                                </div>
                            </div>
                            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                <span class="badge <?= $sevcls ?>">
                                    <?= $r['severity'] === 'Severe'   ? '🚨 ' : '' ?>
                                    <?= $r['severity'] === 'Moderate' ? '😟 ' : '' ?>
                                    <?= $r['severity'] === 'Mild'     ? '😐 ' : '' ?>
                                    <?= htmlspecialchars($r['severity']) ?>
                                </span>
                                <span class="badge <?= $scls ?>">
                                    <?= htmlspecialchars($r['status']) ?>
                                </span>
                                <a href="<?= htmlspecialchars(route_url('vet/review_request')) ?>&amp;id=<?= $r['request_id'] ?>"
                                   class="btn btn-primary btn-sm">
                                    Review &amp; Respond
                                </a>
                            </div>
                        </div>
 
                        <div class="card-body" style="padding:16px 22px;">
                            <strong style="font-size:.78rem;color:#5a7a5e;
                                           text-transform:uppercase;letter-spacing:.05em;">
                                Reported Symptoms
                            </strong>
                            <div style="margin-top:6px;">
                                <?php if (empty($syms)): ?>
                                    <span style="font-size:.82rem;color:#b0c4b1;">
                                        No symptoms recorded.
                                    </span>
                                <?php else: ?>
                                    <?php foreach ($syms as $sym): ?>
                                        <span class="sym-tag">
                                            <?= htmlspecialchars($sym) ?>
                                        </span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
 
                            <?php if (!empty($r['notes'])): ?>
                                <div style="margin-top:12px;padding:10px 14px;
                                            background:#f5f9ff;border-radius:10px;
                                            font-size:.85rem;color:#4a6650;">
                                    <strong>Owner notes:</strong>
                                    <?= htmlspecialchars($r['notes']) ?>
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

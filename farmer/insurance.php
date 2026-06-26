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

$conn->query("UPDATE cattle_insurance SET status='Expired' WHERE status='Active' AND end_date < CURDATE()");

// ── Fetch insurance for my cattle ─────────────────────────
$ins = $conn->prepare(
    "SELECT ci.insurance_id, ci.policy_number, ci.provider_name,
            ci.insured_amount, ci.start_date, ci.end_date, ci.status,
            c.tag_number, c.name AS cattle_name, c.breed
     FROM cattle_insurance ci
     JOIN cattle c ON ci.cattle_id = c.cattle_id
     WHERE c.owner_id = ?
     ORDER BY ci.status ASC, ci.end_date DESC"
);
$ins->bind_param("i", $owner_id);
$ins->execute();
$res = $ins->get_result();

// Stats
$active  = 0; $expired = 0; $claimed = 0; $total_insured = 0;
$ins2 = $conn->prepare(
    "SELECT ci.status, ci.insured_amount
     FROM cattle_insurance ci
     JOIN cattle c ON ci.cattle_id = c.cattle_id
     WHERE c.owner_id = ?"
);
$ins2->bind_param("i", $owner_id); $ins2->execute();
$ins2_res = $ins2->get_result();
while ($r = $ins2_res->fetch_assoc()) {
    if ($r['status'] === 'Active')   { $active++;  $total_insured += $r['insured_amount']; }
    if ($r['status'] === 'Expired')  $expired++;
    if ($r['status'] === 'Claimed')  $claimed++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Insurance — Farmer Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/farmer.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_farmer.php'; ?>
    <div class="main">
        <div class="topbar"><h1>Cattle Insurance</h1></div>
        <div class="page-content">

            <!-- Stats -->
            <div class="stat-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px;">
                <div class="stat-card">
                    <div class="stat-icon si-green">🛡️</div>
                    <div class="stat-info">
                        <div class="val"><?= $active ?></div>
                        <div class="lbl">Active Policies</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-red">⏰</div>
                    <div class="stat-info">
                        <div class="val"><?= $expired ?></div>
                        <div class="lbl">Expired</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-amber">📋</div>
                    <div class="stat-info">
                        <div class="val"><?= $claimed ?></div>
                        <div class="lbl">Claimed</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-blue">💰</div>
                    <div class="stat-info">
                        <div class="val">₹<?= number_format($total_insured) ?></div>
                        <div class="lbl">Total Insured</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>🛡️ Insurance Policies</h3>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Cattle</th>
                                <th>Policy No.</th>
                                <th>Provider</th>
                                <th>Insured Amount</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($res->num_rows === 0): ?>
                            <tr><td colspan="8">
                                <div class="empty-state">
                                    <div class="empty-icon">🛡️</div>
                                    <p>No insurance policies found for your cattle.</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php $i = 1; while ($r = $res->fetch_assoc()):
                                $expiring = false;
                                if ($r['status'] === 'Active') {
                                    $diff = (strtotime($r['end_date']) - time()) / 86400;
                                    $expiring = $diff <= 30 && $diff >= 0;
                                }
                                $status_label = $expiring ? 'Expiring' : $r['status'];
                                $cls = match($status_label) {
                                    'Active'   => 'badge-active',
                                    'Expiring' => 'badge-expiring',
                                    'Expired'  => 'badge-expired',
                                    default    => 'badge-claimed'
                                };
                            ?>
                                <tr <?= $expiring ? "style='background:#fffbeb;'" : '' ?>>
                                    <td><?= $i++ ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($r['tag_number']) ?></strong>
                                        <?php if ($r['cattle_name']): ?>
                                            <br><small style="color:#8ab48e">
                                                <?= htmlspecialchars($r['cattle_name']) ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td><code style="font-size:.8rem;">
                                        <?= htmlspecialchars($r['policy_number']) ?>
                                    </code></td>
                                    <td><?= htmlspecialchars($r['provider_name']) ?></td>
                                    <td>₹<?= number_format($r['insured_amount'], 2) ?></td>
                                    <td><?= date('d M Y', strtotime($r['start_date'])) ?></td>
                                    <td>
                                        <?= date('d M Y', strtotime($r['end_date'])) ?>
                                        <?php if ($expiring): ?>
                                            <br><small style="color:#d97706;font-weight:600;">
                                                ⚠️ Expiring soon
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?= $cls ?>"><?= $status_label ?></span></td>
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

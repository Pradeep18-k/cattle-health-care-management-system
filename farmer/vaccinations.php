<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/vaccination_helpers.php';
require_role('owner');
$me = me();
$owner_id = $me['role_id'];
if (!$owner_id) {
    $owner_id = (int) $me['user_id'];
    $_SESSION['role_id'] = $owner_id;
}

// ── Fetch vaccinations for my cattle ──────────────────────
$vaccs = $conn->prepare(
    "SELECT cv.vaccination_id, v.vaccine_name, cv.vaccination_date, cv.vaccine_price,
            c.tag_number, c.name AS cattle_name, c.breed
     FROM cattle_vaccination cv
     JOIN vaccines v ON cv.vaccine_id = v.vaccine_id
     JOIN cattle c ON cv.cattle_id = c.cattle_id
     WHERE c.owner_id = ?
     ORDER BY cv.vaccination_date DESC"
);
$vaccs->bind_param("i", $owner_id);
$vaccs->execute();
$res = $vaccs->get_result();

// Total vaccination spend
$spend_q = $conn->prepare(
    "SELECT SUM(cv.vaccine_price)
     FROM cattle_vaccination cv
     JOIN cattle c ON cv.cattle_id = c.cattle_id
     WHERE c.owner_id = ?"
);
$spend_q->bind_param("i", $owner_id); $spend_q->execute();
$spend_q->bind_result($total_spend); $spend_q->fetch(); $spend_q->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Vaccinations — Farmer Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/farmer.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_farmer.php'; ?>
    <div class="main">
        <div class="topbar"><h1>Vaccinations</h1></div>
        <div class="page-content">

            <!-- Summary -->
            <div class="stat-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;">
                <div class="stat-card">
                    <div class="stat-icon si-blue">💉</div>
                    <div class="stat-info">
                        <div class="val"><?= $res->num_rows ?></div>
                        <div class="lbl">Total Records</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-amber">💰</div>
                    <div class="stat-info">
                        <div class="val">₹<?= number_format($total_spend ?? 0) ?></div>
                        <div class="lbl">Total Spent</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>💉 Vaccination History</h3>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Cattle Tag</th>
                                <th>Name</th>
                                <th>Breed</th>
                                <th>Vaccine</th>
                                <th>Date</th>
                                <th>Next Vaccine Date</th>
                                <th>Price (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($res->num_rows === 0): ?>
                            <tr><td colspan="8">
                                <div class="empty-state">
                                    <div class="empty-icon">💉</div>
                                    <p>No vaccination records for your cattle yet.</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php $i = 1; $res->data_seek(0); while ($r = $res->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><strong><?= htmlspecialchars($r['tag_number'] ?? '-') ?></strong></td>
                                    <td><?= htmlspecialchars($r['cattle_name'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($r['breed'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($r['vaccine_name'] ?? '-') ?></td>
                                    <td><?= date('d M Y', strtotime($r['vaccination_date'])) ?></td>
                                    <td><?= htmlspecialchars(format_next_vaccination_date($r['vaccination_date'])) ?></td>
                                    <td>₹<?= number_format($r['vaccine_price'], 2) ?></td>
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

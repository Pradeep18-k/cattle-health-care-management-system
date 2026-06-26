<?php
//session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('owner');
$me = me();

// Resolve owner_id
$owner_id = $me['role_id'];
if (!$owner_id) {
    $owner_id = (int) $me['user_id'];
    $_SESSION['role_id'] = $owner_id;
}

// ── Stats ──────────────────────────────────────────────────
$s1 = $conn->prepare("SELECT COUNT(*) FROM cattle WHERE owner_id = ?");
$s1->bind_param("i", $owner_id); $s1->execute();
$s1->bind_result($total_cattle); $s1->fetch(); $s1->close();

$s2 = $conn->prepare("SELECT COUNT(*) FROM cattle WHERE owner_id = ? AND status = 'Healthy'");
$s2->bind_param("i", $owner_id); $s2->execute();
$s2->bind_result($healthy); $s2->fetch(); $s2->close();

$s3 = $conn->prepare("SELECT COUNT(*) FROM cattle WHERE owner_id = ? AND status IN ('Sick','Under Treatment')");
$s3->bind_param("i", $owner_id); $s3->execute();
$s3->bind_result($sick); $s3->fetch(); $s3->close();

$s4 = $conn->prepare(
    "SELECT COUNT(*) FROM diagnosis d
     JOIN cattle c ON d.cattle_id = c.cattle_id
     WHERE c.owner_id = ?"
);
$s4->bind_param("i", $owner_id); $s4->execute();
$s4->bind_result($total_diag); $s4->fetch(); $s4->close();

$s5 = $conn->prepare(
    "SELECT COUNT(*) FROM cattle_vaccination cv
     JOIN cattle c ON cv.cattle_id = c.cattle_id
     WHERE c.owner_id = ?"
);
$s5->bind_param("i", $owner_id); $s5->execute();
$s5->bind_result($total_vacc); $s5->fetch(); $s5->close();

// ── My cattle (status sorted) ──────────────────────────────
$my_cattle = $conn->prepare(
    "SELECT cattle_id, tag_number, breed, gender, status
     FROM cattle WHERE owner_id = ?
     ORDER BY FIELD(status,'Sick','Under Treatment','Healthy','Deceased')
     LIMIT 6"
);
$my_cattle->bind_param("i", $owner_id);
$my_cattle->execute();
$cattle_res = $my_cattle->get_result();

// ── Recent diagnosis for my cattle ────────────────────────
$recent_diag = $conn->prepare(
    "SELECT d.disease_name, d.diagnosis_date, d.diagnosis_charges,
            c.tag_number AS cattle_name,
            u.name AS vet_name
     FROM diagnosis d
     JOIN cattle c ON d.cattle_id = c.cattle_id
     JOIN users u ON d.vet_id = u.user_id AND u.role = 'vet'
     WHERE c.owner_id = ?
     ORDER BY d.diagnosis_date DESC LIMIT 5"
);
$recent_diag->bind_param("i", $owner_id);
$recent_diag->execute();
$diag_res = $recent_diag->get_result();

// ── Latest circulars ───────────────────────────────────────
$circulars = $conn->query(
    "SELECT title, message, created_at FROM circulars
     ORDER BY created_at DESC LIMIT 2"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Farmer Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/farmer.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_farmer.php'; ?>

    <div class="main">
        <div class="topbar">
            <h1>My Farm Dashboard</h1>
            <div class="tb-right">
                <span class="greeting">👋 Welcome, <?= htmlspecialchars($me['name']) ?></span>
                <a href="<?= htmlspecialchars(route_url('farmer/add_cattle')) ?>" class="btn btn-primary btn-sm">
                    ➕ Add Cattle
                </a>
            </div>
        </div>s

        <div class="page-content">

            <!-- ── Sick cattle alert ── -->
            <?php if ($sick > 0): ?>
                <div class="alert alert-warning" style="margin-bottom:20px;">
                    ⚠️ <strong><?= $sick ?> cattle</strong> currently need veterinary attention.
                    <a href="<?= htmlspecialchars(route_url('farmer/my_cattle')) ?>"
                       style="margin-left:10px;font-weight:600;color:#92400e;">
                        View →
                    </a>
                </div>
            <?php endif; ?>

            <!-- ── Stat Cards ── -->
            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-icon si-green">🐄</div>
                    <div class="stat-info">
                        <div class="val"><?= $total_cattle ?></div>
                        <div class="lbl">My Cattle</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-green">✅</div>
                    <div class="stat-info">
                        <div class="val"><?= $healthy ?></div>
                        <div class="lbl">Healthy</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-red">🤒</div>
                    <div class="stat-info">
                        <div class="val"><?= $sick ?></div>
                        <div class="lbl">Sick / Treatment</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-amber">🩺</div>
                    <div class="stat-info">
                        <div class="val"><?= $total_diag ?></div>
                        <div class="lbl">Diagnoses</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-blue">💉</div>
                    <div class="stat-info">
                        <div class="val"><?= $total_vacc ?></div>
                        <div class="lbl">Vaccinations</div>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;">

                <!-- ── My Cattle ── -->
                <div class="card">
                    <div class="card-header">
                        <h3>🐄 My Herd</h3>
                        <a href="<?= htmlspecialchars(route_url('farmer/my_cattle')) ?>"
                           class="btn btn-secondary btn-sm">View All</a>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tag</th>
                                    <th>Name</th>
                                    <th>Breed</th>
                                    <th>Gender</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($cattle_res->num_rows === 0): ?>
                                <tr><td colspan="5">
                                    <div class="empty-state">
                                        <div class="empty-icon">🐄</div>
                                        <p>No cattle yet.
                                            <a href="<?= htmlspecialchars(route_url('farmer/add_cattle')) ?>">
                                                Add your first →
                                            </a>
                                        </p>
                                    </div>
                                </td></tr>
                            <?php else: ?>
                                <?php while ($c = $cattle_res->fetch_assoc()):
                                    $cls = match($c['status']) {
                                        'Healthy'          => 'badge-healthy',
                                        'Sick'             => 'badge-sick',
                                        'Under Treatment'  => 'badge-treatment',
                                        default            => 'badge-deceased'
                                    };
                                ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($c['tag_number']) ?></strong></td>
                                        <td><?= htmlspecialchars($c['name'] ?? '—') ?></td>
                                        <td><?= htmlspecialchars($c['breed'] ?? '—') ?></td>
                                        <td><?= $c['gender'] ?></td>
                                        <td>
                                            <span class="badge <?= $cls ?>">
                                                <?= $c['status'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ── Latest Circulars ── -->
                <div class="card">
                    <div class="card-header">
                        <h3>📢 Circulars</h3>
                        <a href="<?= htmlspecialchars(route_url('farmer/circulars')) ?>"
                           class="btn btn-secondary btn-sm">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if ($circulars->num_rows === 0): ?>
                            <div class="empty-state">
                                <div class="empty-icon">📢</div>
                                <p>No circulars yet.</p>
                            </div>
                        <?php else: ?>
                            <?php while ($c = $circulars->fetch_assoc()): ?>
                                <div class="circular-item">
                                    <div class="circular-title">
                                        <?= htmlspecialchars($c['title']) ?>
                                    </div>
                                    <div class="circular-body">
                                        <?= nl2br(htmlspecialchars(
                                            strlen($c['message']) > 120
                                                ? substr($c['message'], 0, 120) . '...'
                                                : $c['message']
                                        )) ?>
                                    </div>
                                    <div class="circular-meta">
                                        📅 <?= date('d M Y', strtotime($c['created_at'])) ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- ── Recent Diagnosis ── -->
            <div class="card">
                <div class="card-header">
                    <h3>🩺 Recent Diagnoses</h3>
                    <a href="<?= htmlspecialchars(route_url('farmer/diagnosis')) ?>"
                       class="btn btn-secondary btn-sm">View All</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Cattle</th>
                                <th>Disease</th>
                                <th>Vet</th>
                                <th>Charges</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($diag_res->num_rows === 0): ?>
                            <tr><td colspan="5">
                                <div class="empty-state">
                                    <div class="empty-icon">🩺</div>
                                    <p>No diagnosis records yet.</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php while ($d = $diag_res->fetch_assoc()): ?>
                                <tr>
                                    <td><?= date('d M Y', strtotime($d['diagnosis_date'])) ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($d['tag_number']) ?></strong>
                                        <?php if ($d['cattle_name']): ?>
                                            <br><small style="color:#8ab48e">
                                                <?= htmlspecialchars($d['cattle_name']) ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($d['disease_name']) ?></td>
                                    <td>Dr. <?= htmlspecialchars($d['vet_name']) ?></td>
                                    <td>₹<?= number_format($d['diagnosis_charges']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div><!-- /page-content -->
    </div><!-- /main -->
</div><!-- /layout -->
</body>
</html>
<?php $conn->close(); ?>

<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user_approval.php';

require_role('admin');
ensure_user_approval_schema($conn);

$me = me();

$total_users = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$total_vets = $conn->query("SELECT COUNT(*) FROM users WHERE role='vet' AND approval_status='approved'")->fetch_row()[0];
$total_owners = $conn->query("SELECT COUNT(*) FROM users WHERE role='owner' AND approval_status='approved'")->fetch_row()[0];
$pending_registrations = $conn->query("SELECT COUNT(*) FROM users WHERE role IN ('vet','owner') AND approval_status='pending'")->fetch_row()[0];
$total_cattle = $conn->query("SELECT COUNT(*) FROM cattle")->fetch_row()[0];
$sick_cattle = $conn->query("SELECT COUNT(*) FROM cattle WHERE status IN ('Sick','Under Treatment')")->fetch_row()[0];
$total_diag = $conn->query("SELECT COUNT(*) FROM diagnosis")->fetch_row()[0];

$recent_users = $conn->query(
    "SELECT user_id, name, email, role, approval_status, created_at
     FROM users
     ORDER BY created_at DESC
     LIMIT 5"
);

$recent_diag = $conn->query(
    "SELECT d.diagnosis_id, d.disease_name, d.diagnosis_date,
            c.tag_number, u.name AS vet_name
     FROM diagnosis d
     JOIN cattle c ON d.cattle_id = c.cattle_id
     JOIN users u ON d.vet_id = u.user_id AND u.role = 'vet'
     ORDER BY d.diagnosis_date DESC
     LIMIT 5"
);

$recent_vacc = $conn->query(
    "SELECT v.vaccine_name, cv.vaccination_date, cv.vaccine_price,
            c.tag_number, u.name AS owner_name
     FROM cattle_vaccination cv
     JOIN vaccines v ON cv.vaccine_id = v.vaccine_id
     JOIN cattle c ON cv.cattle_id = c.cattle_id
     JOIN users u ON c.owner_id = u.user_id AND u.role = 'owner'
     ORDER BY cv.vaccination_date DESC
     LIMIT 5"
);

function dashboard_approval_badge(string $role, ?string $status): string
{
    if ($role === 'admin') {
        return 'badge-approved';
    }

    return match ((string) $status) {
        'pending' => 'badge-pending',
        'rejected' => 'badge-rejected',
        default => 'badge-approved',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CattleCare</title>
    <link rel="stylesheet" href="/cattlev2/css/admin.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>

    <div class="main">
        <div class="topbar">
            <h1>Dashboard</h1>
            <div class="tb-right">
                <span class="greeting">Welcome back, <?= htmlspecialchars($me['name']) ?></span>
            </div>
        </div>

        <div class="page-content">
            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-icon si-blue">&#128101;</div>
                    <div class="stat-info">
                        <div class="val"><?= $total_users ?></div>
                        <div class="lbl">Total Users</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-green">&#129658;</div>
                    <div class="stat-info">
                        <div class="val"><?= $total_vets ?></div>
                        <div class="lbl">Approved Vets</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-purple">&#127806;</div>
                    <div class="stat-info">
                        <div class="val"><?= $total_owners ?></div>
                        <div class="lbl">Approved Farmers</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-amber">&#9203;</div>
                    <div class="stat-info">
                        <div class="val"><?= $pending_registrations ?></div>
                        <div class="lbl">Pending Approvals</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-green">&#128004;</div>
                    <div class="stat-info">
                        <div class="val"><?= $total_cattle ?></div>
                        <div class="lbl">Total Cattle</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-red">&#9888;&#65039;</div>
                    <div class="stat-info">
                        <div class="val"><?= $sick_cattle ?></div>
                        <div class="lbl">Sick Cattle</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-amber">&#128203;</div>
                    <div class="stat-info">
                        <div class="val"><?= $total_diag ?></div>
                        <div class="lbl">Diagnoses</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Recent Users</h3>
                    <a href="<?= htmlspecialchars(route_url('admin/users')) ?>" class="btn btn-secondary btn-sm">View All</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th></tr>
                        </thead>
                        <tbody>
                        <?php if (!$recent_users || $recent_users->num_rows === 0): ?>
                            <tr><td colspan="5">
                                <div class="empty-state">
                                    <div class="empty-icon">Users</div><p>No users found.</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php while ($r = $recent_users->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($r['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($r['email']) ?></td>
                                    <td>
                                        <span class="badge badge-<?= htmlspecialchars($r['role']) ?>">
                                            <?= htmlspecialchars(ucfirst($r['role'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= dashboard_approval_badge((string) $r['role'], $r['approval_status'] ?? null) ?>">
                                            <?= htmlspecialchars(ucfirst($r['role'] === 'admin' ? 'approved' : (string) ($r['approval_status'] ?? 'approved'))) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
                <div class="card">
                    <div class="card-header">
                        <h3>Recent Diagnoses</h3>
                        <a href="<?= htmlspecialchars(route_url('admin/diagnosis')) ?>" class="btn btn-secondary btn-sm">View All</a>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Cattle</th><th>Disease</th><th>Vet</th><th>Date</th></tr>
                            </thead>
                            <tbody>
                            <?php if (!$recent_diag || $recent_diag->num_rows === 0): ?>
                                <tr><td colspan="4">
                                    <div class="empty-state">
                                        <div class="empty-icon">Diag</div><p>No diagnoses yet.</p>
                                    </div>
                                </td></tr>
                            <?php else: ?>
                                <?php while ($r = $recent_diag->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($r['tag_number']) ?></strong></td>
                                        <td><?= htmlspecialchars($r['disease_name']) ?></td>
                                        <td><?= htmlspecialchars($r['vet_name']) ?></td>
                                        <td><?= date('d M Y', strtotime($r['diagnosis_date'])) ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Recent Vaccinations</h3>
                        <a href="<?= htmlspecialchars(route_url('admin/vaccinations')) ?>" class="btn btn-secondary btn-sm">View All</a>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Cattle</th><th>Vaccine</th><th>Date</th><th>Price</th></tr>
                            </thead>
                            <tbody>
                            <?php if (!$recent_vacc || $recent_vacc->num_rows === 0): ?>
                                <tr><td colspan="4">
                                    <div class="empty-state">
                                        <div class="empty-icon">Vacc</div><p>No vaccinations yet.</p>
                                    </div>
                                </td></tr>
                            <?php else: ?>
                                <?php while ($r = $recent_vacc->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($r['tag_number']) ?></strong></td>
                                        <td><?= htmlspecialchars($r['vaccine_name']) ?></td>
                                        <td><?= date('d M Y', strtotime($r['vaccination_date'])) ?></td>
                                        <td>Rs. <?= number_format((float) $r['vaccine_price'], 2) ?></td>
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
</div>
</body>
</html>
<?php $conn->close(); ?>

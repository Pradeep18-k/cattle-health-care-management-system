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

function cattle_age_label(?string $dob): string
{
    if (!$dob) {
        return '-';
    }

    $birthDate = DateTimeImmutable::createFromFormat('Y-m-d', $dob);
    $errors = DateTimeImmutable::getLastErrors();

    if (!$birthDate || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        return '-';
    }

    $today = new DateTimeImmutable('today');

    if ($birthDate > $today) {
        return '-';
    }

    $age = $birthDate->diff($today);

    if ($age->y > 0) {
        return $age->y . ' yr' . ($age->y === 1 ? '' : 's')
            . ($age->m > 0 ? ' ' . $age->m . ' mo' . ($age->m === 1 ? '' : 's') : '');
    }

    if ($age->m > 0) {
        return $age->m . ' mo' . ($age->m === 1 ? '' : 's');
    }

    return '< 1 mo';
}

$success = $error = '';

// ── UPDATE status ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $cid    = (int)$_POST['cattle_id'];
    $status = $_POST['status'] ?? '';
    $allowed = ['Healthy','Sick','Under Treatment','Deceased'];
    if (in_array($status, $allowed)) {
        $s = $conn->prepare("UPDATE cattle SET status=? WHERE cattle_id=? AND owner_id=?");
        $s->bind_param("sii", $status, $cid, $owner_id);
        $s->execute() ? $success = "Status updated." : $error = "Update failed.";
        $s->close();
    }
}

// ── DELETE cattle ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_cattle'])) {
    $cid = (int)$_POST['cattle_id'];
    $s   = $conn->prepare("DELETE FROM cattle WHERE cattle_id=? AND owner_id=?");
    $s->bind_param("ii", $cid, $owner_id);
    $s->execute() ? $success = "Cattle removed." : $error = "Delete failed.";
    $s->close();
}

// ── Fetch my cattle ────────────────────────────────────────
$cattle = $conn->prepare(
    "SELECT cattle_id, tag_number, name, breed, gender, dob, weight_kg, status
     FROM cattle WHERE owner_id = ?
     ORDER BY FIELD(status,'Sick','Under Treatment','Healthy','Deceased'), tag_number"
);
$cattle->bind_param("i", $owner_id);
$cattle->execute();
$res = $cattle->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Cattle — Farmer Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/farmer.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_farmer.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>My Cattle</h1>
            <div class="tb-right">
                <a href="<?= htmlspecialchars(route_url('farmer/add_cattle')) ?>" class="btn btn-primary btn-sm">
                    ➕ Add Cattle
                </a>
            </div>
        </div>
        <div class="page-content">

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h3>🐄 My Herd Registry</h3>
                    <span style="font-size:.8rem;color:#8ab48e">
                        <?= $res->num_rows ?> cattle registered
                    </span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tag No.</th>
                                <th>Name</th>
                                <th>Breed</th>
                                <th>Gender</th>
                                <th>DOB</th>
                                <th>Weight (kg)</th>
                                <th>Age</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($res->num_rows === 0): ?>
                            <tr><td colspan="10">
                                <div class="empty-state">
                                    <div class="empty-icon">🐄</div>
                                    <p>No cattle registered yet.
                                        <a href="<?= htmlspecialchars(route_url('farmer/add_cattle')) ?>">
                                            Add your first cattle →
                                        </a>
                                    </p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php $i=1; while ($c = $res->fetch_assoc()):
                                $cls = match($c['status']) {
                                    'Healthy'         => 'badge-healthy',
                                    'Sick'            => 'badge-sick',
                                    'Under Treatment' => 'badge-treatment',
                                    default           => 'badge-deceased'
                                };
                            ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><strong><?= htmlspecialchars($c['tag_number']) ?></strong></td>
                                    <td><?= htmlspecialchars($c['name'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($c['breed'] ?? '—') ?></td>
                                    <td><?= $c['gender'] ?></td>
                                    <td><?= $c['dob'] ? date('d M Y', strtotime($c['dob'])) : '—' ?></td>
                                    <td><?= $c['weight_kg'] ? $c['weight_kg'].' kg' : '—' ?></td>
                                    <td><?= htmlspecialchars(cattle_age_label($c['dob'])) ?></td>
                                    <td><span class="badge <?= $cls ?>"><?= $c['status'] ?></span></td>
                                    <td>
                                        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                            <a href="<?= htmlspecialchars(route_url('farmer/add_cattle', ['id' => $c['cattle_id']])) ?>"
                                               class="btn btn-warning btn-sm">Edit</a>
                                            <!-- Update status inline -->
                                            <form method="post" style="display:flex;gap:4px;align-items:center;">
                                                <input type="hidden" name="cattle_id"
                                                       value="<?= $c['cattle_id'] ?>">
                                                <select name="status"
                                                        style="padding:5px 8px;border-radius:20px;
                                                               border:1px solid #d8edda;
                                                               font-size:.75rem;background:#f5faf5;
                                                               color:#2d6a35;outline:none;">
                                                    <?php foreach(['Healthy','Sick','Under Treatment','Deceased'] as $st): ?>
                                                        <option <?= $c['status']===$st?'selected':'' ?>>
                                                            <?= $st ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button name="update_status" value="1"
                                                        class="btn btn-secondary btn-sm">Save</button>
                                            </form>
                                            <!-- Delete -->
                                            <form method="post"
                                                  onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($c['tag_number'])) ?>? This will also remove all health records.')">
                                                <input type="hidden" name="cattle_id"
                                                       value="<?= $c['cattle_id'] ?>">
                                                <button name="delete_cattle" value="1"
                                                        class="btn btn-danger btn-sm">🗑</button>
                                            </form>
                                        </div>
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

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user_approval.php';

require_role('admin');
ensure_user_approval_schema($conn);

$me = me();
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_id'])) {
        $approve_id = (int) ($_POST['approve_id'] ?? 0);

        $stmt = $conn->prepare(
            "UPDATE users
             SET approval_status = 'approved',
                 approved_at = NOW(),
                 rejected_at = NULL
             WHERE user_id = ? AND role IN ('vet', 'owner')"
        );
        $stmt->bind_param('i', $approve_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $success = 'Registration approved successfully.';
        } else {
            $error = 'Could not approve this registration request.';
        }
        $stmt->close();

    } elseif (isset($_POST['reject_id'])) {
        $reject_id = (int) ($_POST['reject_id'] ?? 0);

        $stmt = $conn->prepare(
            "UPDATE users
             SET approval_status = 'rejected',
                 rejected_at = NOW()
             WHERE user_id = ? AND role IN ('vet', 'owner')"
        );
        $stmt->bind_param('i', $reject_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $success = 'Registration rejected successfully.';
        } else {
            $error = 'Could not reject this registration request.';
        }
        $stmt->close();

    } elseif (isset($_POST['delete_id'])) {
        $delete_id = (int) ($_POST['delete_id'] ?? 0);

        if ($delete_id === (int) ($me['user_id'] ?? 0)) {
            $error = 'You cannot delete your own account.';
        } else {
            $stmt = $conn->prepare('DELETE FROM users WHERE user_id = ?');
            $stmt->bind_param('i', $delete_id);

            if ($stmt->execute()) {
                $success = 'User deleted successfully.';
            } else {
                $error = 'Failed to delete user.';
            }
            $stmt->close();
        }
    }
}

$pending_users = $conn->query(
    "SELECT u.user_id, u.name, u.email, u.phone, u.role, u.approval_status, u.created_at,
            d.clinic_name,
            f.farm_name, f.address AS farm_address, f.district, f.taluk
     FROM users u
     LEFT JOIN doctors d ON d.user_id = u.user_id
     LEFT JOIN farmers f ON f.user_id = u.user_id
     WHERE u.role IN ('vet', 'owner') AND u.approval_status = 'pending'
     ORDER BY u.created_at DESC"
);

$users = $conn->query(
    "SELECT u.user_id, u.name, u.email, u.phone, u.role, u.approval_status, u.created_at,
            d.clinic_name,
            f.farm_name, f.address AS farm_address, f.district, f.taluk
     FROM users u
     LEFT JOIN doctors d ON d.user_id = u.user_id
     LEFT JOIN farmers f ON f.user_id = u.user_id
     ORDER BY u.created_at DESC"
);

function approval_badge_class(string $status): string
{
    return match ($status) {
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
    <title>Manage Users - CattleCare Admin</title>
    <link rel="stylesheet" href="/cattlev2/css/admin.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>Manage Users</h1>
        </div>
        <div class="page-content">

            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h3>Pending Registration Requests</h3>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Details</th>
                                <th>Requested</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$pending_users || $pending_users->num_rows === 0): ?>
                            <tr><td colspan="7">
                                <div class="empty-state">
                                    <div class="empty-icon">OK</div><p>No pending registration requests.</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php while ($r = $pending_users->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($r['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($r['email']) ?></td>
                                    <td><?= htmlspecialchars($r['phone'] ?? '-') ?></td>
                                    <td>
                                        <span class="badge badge-<?= htmlspecialchars($r['role']) ?>">
                                            <?= htmlspecialchars(ucfirst($r['role'])) ?>
                                        </span>
                                    </td>
                                    <td style="font-size:.8rem;color:#8ab48e;">
                                        <?php if ($r['role'] === 'vet'): ?>
                                            Clinic: <?= htmlspecialchars($r['clinic_name'] ?? '-') ?>
                                        <?php else: ?>
                                            Farm: <?= htmlspecialchars($r['farm_name'] ?? '-') ?><br>
                                            Address: <?= htmlspecialchars($r['farm_address'] ?? '-') ?><br>
                                            Area: <?= htmlspecialchars(trim(($r['district'] ?? '') . (($r['taluk'] ?? '') !== '' ? ' / ' . $r['taluk'] : '')) ?: 'Location not set') ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                                    <td>
                                        <div class="action-row">
                                            <form method="post">
                                                <input type="hidden" name="approve_id" value="<?= (int) $r['user_id'] ?>">
                                                <button class="btn btn-primary btn-sm" type="submit">Approve</button>
                                            </form>
                                            <form method="post" onsubmit="return confirm('Reject this registration request?')">
                                                <input type="hidden" name="reject_id" value="<?= (int) $r['user_id'] ?>">
                                                <button class="btn btn-warning btn-sm" type="submit">Reject</button>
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

            <div class="card">
                <div class="card-header">
                    <h3>All Registered Users</h3>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Details</th>
                                <th>Joined</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$users || $users->num_rows === 0): ?>
                            <tr><td colspan="9">
                                <div class="empty-state">
                                    <div class="empty-icon">Users</div><p>No users found.</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php $i = 1; while ($r = $users->fetch_assoc()): ?>
                                <?php
                                $approval_status = $r['role'] === 'admin'
                                    ? 'approved'
                                    : (string) ($r['approval_status'] ?? 'approved');
                                ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><strong><?= htmlspecialchars($r['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($r['email']) ?></td>
                                    <td><?= htmlspecialchars($r['phone'] ?? '-') ?></td>
                                    <td>
                                        <span class="badge badge-<?= htmlspecialchars($r['role']) ?>">
                                            <?= htmlspecialchars(ucfirst($r['role'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= approval_badge_class($approval_status) ?>">
                                            <?= htmlspecialchars(ucfirst($approval_status)) ?>
                                        </span>
                                    </td>
                                    <td style="font-size:.8rem;color:#8ab48e;">
                                        <?php if ($r['role'] === 'vet'): ?>
                                            Clinic: <?= htmlspecialchars($r['clinic_name'] ?? '-') ?>
                                        <?php elseif ($r['role'] === 'owner'): ?>
                                            Farm: <?= htmlspecialchars($r['farm_name'] ?? '-') ?><br>
                                            Address: <?= htmlspecialchars($r['farm_address'] ?? '-') ?><br>
                                            Area: <?= htmlspecialchars(trim(($r['district'] ?? '') . (($r['taluk'] ?? '') !== '' ? ' / ' . $r['taluk'] : '')) ?: 'Location not set') ?>
                                        <?php else: ?>
                                            System Admin
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                                    <td>
                                        <?php if ((int) $r['user_id'] !== (int) ($me['user_id'] ?? 0)): ?>
                                            <div class="action-row">
                                                <?php if ($r['role'] !== 'admin' && $approval_status !== 'approved'): ?>
                                                    <form method="post">
                                                        <input type="hidden" name="approve_id" value="<?= (int) $r['user_id'] ?>">
                                                        <button class="btn btn-primary btn-sm" type="submit">Approve</button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if ($r['role'] !== 'admin' && $approval_status !== 'rejected'): ?>
                                                    <form method="post" onsubmit="return confirm('Reject this registration request?')">
                                                        <input type="hidden" name="reject_id" value="<?= (int) $r['user_id'] ?>">
                                                        <button class="btn btn-warning btn-sm" type="submit">Reject</button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="post" onsubmit="return confirm('Delete this user? This will also remove their cattle and records.')">
                                                    <input type="hidden" name="delete_id" value="<?= (int) $r['user_id'] ?>">
                                                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span style="font-size:.75rem;color:#b0c4b1;">You</span>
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

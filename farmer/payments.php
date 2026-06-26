<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('owner');

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function payment_status_badge(string $status): string
{
    return match ($status) {
        'paid' => 'badge-paid',
        'failed' => 'badge-failed',
        default => 'badge-pending',
    };
}

function payment_status_label(?string $status, ?string $method): string
{
    $status = $status ?: 'pending';
    $method = $method ?: 'online';

    if ($status === 'pending' && $method === 'cash') {
        return 'Cash Pending';
    }

    if ($status === 'paid' && $method === 'cash') {
        return 'Paid (Cash)';
    }

    if ($status === 'failed' && $method === 'cash') {
        return 'Cash Rejected';
    }

    return ucfirst($status);
}

$me = me();
$owner_id = (int) ($me['role_id'] ?? 0);
if (!$owner_id) {
    $owner_id = (int) $me['user_id'];
    $_SESSION['role_id'] = $owner_id;
}

$message = trim($_GET['message'] ?? '');

$stmt = $conn->prepare(
    "SELECT
        d.diagnosis_id,
        d.disease_name,
        d.diagnosis_date,
        d.diagnosis_charges,
        c.tag_number,
        u.name AS vet_name,
        d2.clinic_name,
        p.payment_id,
        p.status AS payment_status,
        p.payment_method,
        p.razorpay_payment_id,
        p.paid_at,
        d2.razorpay_account_id,
        d2.payment_account_status AS account_status
     FROM diagnosis d
     JOIN cattle c ON d.cattle_id = c.cattle_id
     JOIN users u ON d.vet_id = u.user_id AND u.role = 'vet'
     LEFT JOIN doctors d2 ON d2.user_id = u.user_id
     LEFT JOIN payments p ON p.diagnosis_id = d.diagnosis_id
     WHERE c.owner_id = ? AND d.diagnosis_charges > 0
     ORDER BY d.diagnosis_date DESC, d.diagnosis_id DESC"
);
$stmt->bind_param('i', $owner_id);
$stmt->execute();
$res = $stmt->get_result();

$paid_total = 0.0;
$pending_total = 0.0;
$rows = [];
while ($row = $res->fetch_assoc()) {
    $status = $row['payment_status'] ?: 'pending';
    if ($status === 'paid') {
        $paid_total += (float) $row['diagnosis_charges'];
    } else {
        $pending_total += (float) $row['diagnosis_charges'];
    }
    $rows[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payments - Farmer Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/farmer.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_farmer.php'; ?>

    <div class="main">
        <div class="topbar"><h1>Payments</h1></div>
        <div class="page-content">
            <?php if ($message !== ''): ?>
                <div class="alert alert-info"><?= h($message) ?></div>
            <?php endif; ?>

            <div class="stat-grid" style="grid-template-columns:repeat(2, minmax(180px, 1fr));">
                <div class="stat-card">
                    <div class="stat-icon si-green">Rs</div>
                    <div class="stat-info">
                        <div class="val">Rs. <?= number_format($paid_total, 2) ?></div>
                        <div class="lbl">Paid</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-amber">Due</div>
                    <div class="stat-info">
                        <div class="val">Rs. <?= number_format($pending_total, 2) ?></div>
                        <div class="lbl">Pending</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3>Consultation Invoices</h3></div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Cattle</th>
                                <th>Doctor</th>
                                <th>Diagnosis</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="8">
                                <div class="empty-state">
                                    <div class="empty-icon">Rs</div>
                                    <p>No payable consultation invoices yet.</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php $i = 1; foreach ($rows as $row):
                                $status = $row['payment_status'] ?: 'pending';
                                $method = $row['payment_method'] ?: 'online';
                                $badge = payment_status_badge($status);
                            ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><?= h(date('d M Y', strtotime($row['diagnosis_date']))) ?></td>
                                    <td><strong><?= h($row['tag_number']) ?></strong></td>
                                    <td>
                                        Dr. <?= h($row['vet_name']) ?>
                                        <?php if (!empty($row['clinic_name'])): ?>
                                            <br><small><?= h($row['clinic_name']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= h($row['disease_name']) ?></td>
                                    <td>Rs. <?= number_format((float) $row['diagnosis_charges'], 2) ?></td>
                                    <td>
                                        <span class="badge <?= h($badge) ?>"><?= h(payment_status_label($status, $method)) ?></span>
                                        <br><small><?= h(ucfirst($method)) ?></small>
                                        <?php if ($row['razorpay_payment_id']): ?>
                                            <br><small><?= h($row['razorpay_payment_id']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($status === 'paid'): ?>
                                            <span class="muted-action">Paid <?= $row['paid_at'] ? h(date('d M Y', strtotime($row['paid_at']))) : '' ?></span>
                                        <?php else: ?>
                                            <a class="btn btn-primary btn-sm"
                                               href="<?= h(route_url('farmer/pay_invoice', ['id' => $row['diagnosis_id']])) ?>">
                                                View Options
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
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

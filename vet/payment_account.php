<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/razorpay.php';

require_role('vet');

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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
$vet_id = (int) ($me['role_id'] ?? 0);
if (!$vet_id) {
    $vet_id = (int) $me['user_id'];
    $_SESSION['role_id'] = $vet_id;
}

$success = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['approve_cash_payment'])) {
    $payment_id = (int) ($_POST['payment_id'] ?? 0);

    if ($payment_id <= 0) {
        $error = 'Invalid cash payment selected.';
    } else {
        $approve = $conn->prepare(
            "UPDATE payments
             SET status = 'paid',
                 paid_at = NOW(),
                 failure_reason = NULL
             WHERE payment_id = ?
               AND vet_id = ?
               AND payment_method = 'cash'
               AND status = 'pending'"
        );
        $approve->bind_param('ii', $payment_id, $vet_id);
        $approve->execute();

        if ($approve->affected_rows > 0) {
            $success = 'Cash payment approved successfully.';
        } else {
            $error = 'Cash payment could not be approved. It may already be processed.';
        }

        $approve->close();
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['save_account'])) {
    $account_name = trim($_POST['account_name'] ?? '');
    $razorpay_account_id = trim($_POST['razorpay_account_id'] ?? '');
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($razorpay_account_id === '') {
        $error = 'Razorpay linked account ID is required.';
    } elseif (!preg_match('/^acc_[A-Za-z0-9]+$/', $razorpay_account_id)) {
        $error = 'Enter a valid Razorpay linked account ID, for example acc_XXXXXXXX.';
    } else {
        $account_check = $conn->prepare(
            "SELECT user_id
             FROM doctors
             WHERE razorpay_account_id = ?
               AND user_id <> ?
             LIMIT 1"
        );
        $account_check->bind_param('si', $razorpay_account_id, $vet_id);
        $account_check->execute();
        $account_check->store_result();

        if ($account_check->num_rows > 0) {
            $error = 'This Razorpay account ID is already assigned to another doctor.';
        }

        $account_check->close();
    }

    if ($error === '') {
        $stmt = $conn->prepare(
            "UPDATE doctors
             SET razorpay_account_id = ?,
                 payment_account_name = ?,
                 payment_account_status = ?,
                 payment_account_updated_at = NOW()
             WHERE user_id = ?"
        );
        $stmt->bind_param('sssi', $razorpay_account_id, $account_name, $status, $vet_id);

        if ($stmt->execute()) {
            $success = 'Razorpay account details saved.';
        } elseif ($conn->errno === 1062) {
            $error = 'This Razorpay account ID is already assigned to another doctor.';
        } else {
            $error = 'Failed to save Razorpay account details.';
        }

        $stmt->close();
    }
}

$account = null;
$account_stmt = $conn->prepare(
    "SELECT payment_account_name AS account_name,
            razorpay_account_id,
            payment_account_status AS status,
            payment_account_updated_at AS updated_at
     FROM doctors
     WHERE user_id = ?"
);
$account_stmt->bind_param('i', $vet_id);
$account_stmt->execute();
$account = $account_stmt->get_result()->fetch_assoc() ?: null;
$account_stmt->close();

$payments = $conn->prepare(
    "SELECT
        d.diagnosis_id,
        d.disease_name,
        d.diagnosis_date,
        d.diagnosis_charges,
        c.tag_number,
        u.name AS owner_name,
        p.status AS payment_status,
        p.payment_method,
        p.payment_id,
        p.razorpay_payment_id,
        p.razorpay_transfer_id,
        p.paid_at,
        p.amount
     FROM diagnosis d
     JOIN cattle c ON d.cattle_id = c.cattle_id
     JOIN users u ON c.owner_id = u.user_id AND u.role = 'owner'
     LEFT JOIN payments p ON p.diagnosis_id = d.diagnosis_id
     WHERE d.vet_id = ? AND d.diagnosis_charges > 0
     ORDER BY d.diagnosis_date DESC, d.diagnosis_id DESC"
);
$payments->bind_param('i', $vet_id);
$payments->execute();
$payment_res = $payments->get_result();

$paid_total = 0.0;
$pending_total = 0.0;
$summary = $conn->prepare(
    "SELECT COALESCE(p.status, 'pending') AS status, COALESCE(p.amount, d.diagnosis_charges) AS amount
     FROM diagnosis d
     JOIN cattle c ON d.cattle_id = c.cattle_id
     LEFT JOIN payments p ON p.diagnosis_id = d.diagnosis_id
     WHERE d.vet_id = ? AND d.diagnosis_charges > 0"
);
$summary->bind_param('i', $vet_id);
$summary->execute();
$summary_res = $summary->get_result();
while ($row = $summary_res->fetch_assoc()) {
    if ($row['status'] === 'paid') {
        $paid_total += (float) $row['amount'];
    } else {
        $pending_total += (float) $row['amount'];
    }
}
$summary->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payments - Vet Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/vet.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_vet.php'; ?>

    <div class="main">
        <div class="topbar"><h1>Payments</h1></div>
        <div class="page-content">
            <?php if ($success): ?>
                <div class="alert alert-success"><?= h($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= h($error) ?></div>
            <?php endif; ?>
            <?php if (!razorpay_is_configured()): ?>
                <div class="alert alert-warning">
                    Razorpay platform API keys are not configured. Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET before live checkout.
                </div>
            <?php endif; ?>

            <div class="stat-grid">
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
                <div class="card-header"><h3>Razorpay Linked Account</h3></div>
                <div class="card-body">
                    <div class="alert alert-info" style="max-width:720px;margin-bottom:18px;">
                        Auto-settlement works only when your Razorpay primary account has Route enabled for the linked account below. If Route is unavailable, farmers can still pay, but settlement to you must be handled manually.
                    </div>
                    <form method="post" style="max-width:720px;">
                        <input type="hidden" name="save_account" value="1">

                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Account Label</label>
                                <input type="text" name="account_name" maxlength="100"
                                       value="<?= h($account['account_name'] ?? '') ?>"
                                       placeholder="Clinic or doctor payout account">
                            </div>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status">
                                    <option value="active" <?= (($account['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= (($account['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Razorpay Linked Account ID *</label>
                            <input type="text" name="razorpay_account_id" maxlength="80" required
                                   value="<?= h($account['razorpay_account_id'] ?? '') ?>"
                                   placeholder="acc_XXXXXXXXXXXXXX">
                            <small class="form-help">Use the linked account ID created in Razorpay Route for this doctor.</small>
                        </div>

                        <button type="submit" class="btn btn-primary">Save Account</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3>Consultation Payments</h3></div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Cattle</th>
                                <th>Farmer</th>
                                <th>Diagnosis</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Transaction</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($payment_res->num_rows === 0): ?>
                            <tr><td colspan="10">No consultation charges added yet.</td></tr>
                        <?php else: ?>
                            <?php $i = 1; while ($row = $payment_res->fetch_assoc()):
                                $status = $row['payment_status'] ?: 'pending';
                                $method = $row['payment_method'] ?: 'online';
                                $badge = match ($status) {
                                    'paid' => 'badge-resolved',
                                    'failed' => 'badge-visit',
                                    default => 'badge-pending',
                                };
                            ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><?= h(date('d M Y', strtotime($row['diagnosis_date']))) ?></td>
                                    <td><strong><?= h($row['tag_number']) ?></strong></td>
                                    <td><?= h($row['owner_name']) ?></td>
                                    <td><?= h($row['disease_name']) ?></td>
                                    <td>Rs. <?= number_format((float) ($row['amount'] ?: $row['diagnosis_charges']), 2) ?></td>
                                    <td><?= h(ucfirst($method)) ?></td>
                                    <td><span class="badge <?= h($badge) ?>"><?= h(payment_status_label($status, $method)) ?></span></td>
                                    <td>
                                        <?php if ($method === 'cash'): ?>
                                            <?= $status === 'paid' ? 'Approved offline' : 'Awaiting doctor approval' ?>
                                        <?php else: ?>
                                            <?= $row['razorpay_payment_id'] ? h($row['razorpay_payment_id']) : '-' ?>
                                        <?php endif; ?>
                                        <?php if ($status === 'paid' && empty($row['razorpay_transfer_id'])): ?>
                                            <br><small>Manual settlement</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($method === 'cash' && $status === 'pending'): ?>
                                            <form method="post">
                                                <input type="hidden" name="payment_id" value="<?= (int) $row['payment_id'] ?>">
                                                <button type="submit" name="approve_cash_payment" value="1" class="btn btn-primary btn-sm">
                                                    Approve Cash
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            -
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

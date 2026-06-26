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

$diagnoses = $conn->prepare(
    "SELECT d.diagnosis_id, d.request_id, d.cattle_id, d.disease_name, d.diagnosis_date, d.diagnosis_charges,
            c.tag_number, c.name AS cattle_name, c.breed, c.status,
            u.name AS vet_name, dp.clinic_name,
            p.status AS payment_status,
            p.payment_method,
            dp.razorpay_account_id,
            dp.payment_account_status
     FROM diagnosis d
     JOIN cattle c ON d.cattle_id = c.cattle_id
     JOIN users u ON d.vet_id = u.user_id AND u.role = 'vet'
     LEFT JOIN doctors dp ON dp.user_id = u.user_id
     LEFT JOIN payments p ON p.diagnosis_id = d.diagnosis_id
     WHERE c.owner_id = ?
     ORDER BY d.diagnosis_date DESC"
);
$diagnoses->bind_param("i", $owner_id);
$diagnoses->execute();
$diag_res = $diagnoses->get_result();

$treat_map = [];
$treat_q = $conn->prepare(
    "SELECT t.*, d.diagnosis_id
     FROM treatment t
     JOIN diagnosis d ON t.diagnosis_id = d.diagnosis_id
     JOIN cattle c ON d.cattle_id = c.cattle_id
     WHERE c.owner_id = ?"
);
$treat_q->bind_param("i", $owner_id);
$treat_q->execute();
$treat_res = $treat_q->get_result();
while ($row = $treat_res->fetch_assoc()) {
    $treat_map[$row['diagnosis_id']][] = $row;
}

$symp_map = [];
$symp_q = $conn->prepare(
    "SELECT d.diagnosis_id, s.symptom_name
     FROM diagnosis d
     JOIN request_symptoms rs ON d.request_id = rs.request_id
     JOIN symptoms s ON rs.symptom_id = s.symptom_id
     JOIN cattle c ON d.cattle_id = c.cattle_id
     WHERE c.owner_id = ?
       AND d.request_id IS NOT NULL"
);
$symp_q->bind_param("i", $owner_id);
$symp_q->execute();
$symp_res = $symp_q->get_result();
while ($row = $symp_res->fetch_assoc()) {
    $symp_map[$row['diagnosis_id']][] = $row['symptom_name'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Diagnosis - Farmer Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/farmer.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_farmer.php'; ?>
    <div class="main">
        <div class="topbar"><h1>Diagnosis & Treatment</h1></div>
        <div class="page-content">

            <?php if ($diag_res->num_rows === 0): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <div class="empty-icon">DX</div>
                            <p>No diagnosis records for your cattle yet.</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php while ($d = $diag_res->fetch_assoc()): ?>
                    <?php
                    $cls = match($d['status']) {
                        'Healthy' => 'badge-healthy',
                        'Sick' => 'badge-sick',
                        'Under Treatment' => 'badge-treatment',
                        default => 'badge-deceased'
                    };
                    $symptoms = $symp_map[$d['diagnosis_id'] ?? 0] ?? [];
                    $payment_status = $d['payment_status'] ?: 'pending';
                    $payment_method = $d['payment_method'] ?: 'online';
                    $payment_badge = match($payment_status) {
                        'paid' => 'badge-paid',
                        'failed' => 'badge-failed',
                        default => 'badge-pending'
                    };
                    ?>
                    <div class="card">
                        <div class="card-header">
                            <div>
                                <h3><?= htmlspecialchars($d['disease_name']) ?></h3>
                                <div style="font-size:.8rem;color:#8ab48e;margin-top:4px;display:flex;flex-wrap:wrap;gap:12px;">
                                    <span><?= htmlspecialchars($d['tag_number']) ?><?= $d['cattle_name'] ? ' (' . htmlspecialchars($d['cattle_name']) . ')' : '' ?></span>
                                    <span>Dr. <?= htmlspecialchars($d['vet_name']) ?></span>
                                    <span><?= htmlspecialchars($d['clinic_name'] ?? '') ?></span>
                                    <span><?= date('d M Y', strtotime($d['diagnosis_date'])) ?></span>
                                    <span>Rs. <?= number_format((float) $d['diagnosis_charges'], 2) ?></span>
                                    <?php if ((float) $d['diagnosis_charges'] > 0): ?>
                                        <span><span class="badge <?= $payment_badge ?>"><?= htmlspecialchars(payment_status_label($payment_status, $payment_method)) ?></span></span>
                                    <?php endif; ?>
                                    <span><span class="badge <?= $cls ?>"><?= htmlspecialchars($d['status']) ?></span></span>
                                </div>
                                <?php if ((float) $d['diagnosis_charges'] > 0 && $payment_status !== 'paid'): ?>
                                    <div style="margin-top:10px;">
                                        <a class="btn btn-primary btn-sm" href="<?= htmlspecialchars(route_url('farmer/pay_invoice', ['id' => $d['diagnosis_id']])) ?>">
                                            View Payment Options
                                        </a>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($symptoms)): ?>
                                    <div style="margin-top:6px;font-size:.78rem;color:#5a7a5e;">
                                        <strong>Symptoms:</strong>
                                        <?php foreach ($symptoms as $sym): ?>
                                            <span style="background:#e8f5e9;padding:2px 8px;border-radius:20px;margin:2px;display:inline-block;font-size:.72rem;">
                                                <?= htmlspecialchars($sym) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php $treats = $treat_map[$d['diagnosis_id']] ?? []; ?>
                        <?php if (empty($treats)): ?>
                            <div style="padding:16px 22px;font-size:.85rem;color:#b0c4b1;">
                                No treatments recorded for this diagnosis.
                            </div>
                        <?php else: ?>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Medicine</th>
                                            <th>Dosage</th>
                                            <th>Duration</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php $i = 1; foreach ($treats as $t): ?>
                                        <tr>
                                            <td><?= $i++ ?></td>
                                            <td><strong><?= htmlspecialchars($t['medicine_name']) ?></strong></td>
                                            <td><?= htmlspecialchars($t['dosage'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($t['duration'] ?? '-') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>

        </div>
    </div>
</div>
</body>
</html>
<?php $conn->close(); ?>

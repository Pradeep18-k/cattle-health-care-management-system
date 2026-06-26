<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('vet');

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function policy_status(?array $policy): array
{
    if (!$policy || empty($policy['insurance_id'])) {
        return ['label' => 'Not insured', 'class' => 'badge-pending', 'renewable' => false];
    }

    if (($policy['status'] ?? '') === 'Claimed') {
        return ['label' => 'Claimed', 'class' => 'badge-visit', 'renewable' => false];
    }

    $today = new DateTimeImmutable('today');
    $end = DateTimeImmutable::createFromFormat('Y-m-d', (string) $policy['end_date']);

    if ($end && $end < $today) {
        return ['label' => 'Expired', 'class' => 'badge-visit', 'renewable' => true];
    }

    if ($end && (int) $today->diff($end)->format('%r%a') <= 30) {
        return ['label' => 'Expiring', 'class' => 'badge-pending', 'renewable' => false];
    }

    return ['label' => 'Active', 'class' => 'badge-resolved', 'renewable' => false];
}

function format_date(?string $date): string
{
    return $date ? date('d M Y', strtotime($date)) : '-';
}

$success = '';
$error = '';
$today = date('Y-m-d');
$default_end = (new DateTimeImmutable('+1 year'))->format('Y-m-d');

$conn->query("UPDATE cattle_insurance SET status='Expired' WHERE status='Active' AND end_date < CURDATE()");

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['save_insurance'])) {
    $mode = ($_POST['insurance_mode'] ?? 'add') === 'renew' ? 'renew' : 'add';
    $cattle_id = (int) ($_POST['cattle_id'] ?? 0);
    $policy_number = trim($_POST['policy_number'] ?? '');
    $provider_name = trim($_POST['provider_name'] ?? '');
    $insured_amount = (float) ($_POST['insured_amount'] ?? 0);
    $start_date = trim($_POST['start_date'] ?? '');
    $end_date = trim($_POST['end_date'] ?? '');

    if (!$cattle_id || $policy_number === '' || $provider_name === '' || $insured_amount <= 0 || $start_date === '' || $end_date === '') {
        $error = 'Cattle, policy number, provider, insured amount, start date, and end date are required.';
    } elseif (strtotime($end_date) < strtotime($start_date)) {
        $error = 'End date cannot be earlier than the start date.';
    } else {
        $cattle_check = $conn->prepare(
            "SELECT c.cattle_id
             FROM cattle c
             WHERE c.cattle_id = ?
             LIMIT 1"
        );
        $cattle_check->bind_param('i', $cattle_id);
        $cattle_check->execute();
        $cattle_check->store_result();

        if ($cattle_check->num_rows === 0) {
            $error = 'Invalid cattle selected.';
        }

        $cattle_check->close();
    }

    if ($error === '') {
        $latest = null;
        $latest_stmt = $conn->prepare(
            "SELECT insurance_id, status, end_date
             FROM cattle_insurance
             WHERE cattle_id = ?
             ORDER BY end_date DESC, insurance_id DESC
             LIMIT 1"
        );
        $latest_stmt->bind_param('i', $cattle_id);
        $latest_stmt->execute();
        $latest_res = $latest_stmt->get_result();
        if ($latest_res) {
            $latest = $latest_res->fetch_assoc() ?: null;
        }
        $latest_stmt->close();

        $latest_status = policy_status($latest);

        if ($mode === 'renew' && !$latest_status['renewable']) {
            $error = 'Only expired policies can be renewed.';
        } elseif ($mode === 'add' && in_array($latest_status['label'], ['Active', 'Expiring'], true)) {
            $error = 'This cattle already has an active policy. Renewal is available after it expires.';
        }
    }

    if ($error === '') {
        $status = strtotime($end_date) < strtotime($today) ? 'Expired' : 'Active';
        $insert = $conn->prepare(
            "INSERT INTO cattle_insurance
                (cattle_id, policy_number, provider_name, insured_amount, start_date, end_date, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $insert->bind_param('issdsss', $cattle_id, $policy_number, $provider_name, $insured_amount, $start_date, $end_date, $status);

        if ($insert->execute()) {
            $success = $mode === 'renew' ? 'Insurance policy renewed.' : 'Insurance policy added.';
        } elseif ($conn->errno === 1062) {
            $error = 'That policy number already exists.';
        } else {
            $error = 'Failed to save insurance policy.';
        }

        $insert->close();
    }
}

$owners = [];
$owner_query = $conn->query(
    "SELECT
        u.user_id AS owner_id,
        f.farm_name,
        u.name AS owner_name,
        u.phone AS owner_phone,
        c.cattle_id,
        c.tag_number,
        c.name AS cattle_name,
        c.breed,
        c.gender,
        c.status AS cattle_status,
        ci.insurance_id,
        ci.policy_number,
        ci.provider_name,
        ci.insured_amount,
        ci.start_date,
        ci.end_date,
        ci.status AS insurance_status
     FROM users u
     JOIN farmers f ON f.user_id = u.user_id
     JOIN cattle c ON c.owner_id = u.user_id
     LEFT JOIN cattle_insurance ci ON ci.cattle_id = c.cattle_id
     WHERE u.role = 'owner'
     ORDER BY u.name, c.tag_number, ci.end_date DESC, ci.insurance_id DESC"
);

while ($row = $owner_query->fetch_assoc()) {
    $owner_id = (int) $row['owner_id'];
    $cattle_id = (int) $row['cattle_id'];

    if (!isset($owners[$owner_id])) {
        $owners[$owner_id] = [
            'name' => $row['owner_name'],
            'farm_name' => $row['farm_name'],
            'phone' => $row['owner_phone'],
            'cattle' => [],
        ];
    }

    if (!isset($owners[$owner_id]['cattle'][$cattle_id])) {
        $owners[$owner_id]['cattle'][$cattle_id] = [
            'cattle_id' => $cattle_id,
            'tag_number' => $row['tag_number'],
            'name' => $row['cattle_name'],
            'breed' => $row['breed'],
            'gender' => $row['gender'],
            'cattle_status' => $row['cattle_status'],
            'policy' => null,
        ];
    }

    if (!empty($row['insurance_id']) && $owners[$owner_id]['cattle'][$cattle_id]['policy'] === null) {
        $owners[$owner_id]['cattle'][$cattle_id]['policy'] = [
            'insurance_id' => $row['insurance_id'],
            'policy_number' => $row['policy_number'],
            'provider_name' => $row['provider_name'],
            'insured_amount' => $row['insured_amount'],
            'start_date' => $row['start_date'],
            'end_date' => $row['end_date'],
            'status' => $row['insurance_status'],
        ];
    }
}

$stats = [
    'active' => 0,
    'expiring' => 0,
    'expired' => 0,
    'uninsured' => 0,
];

foreach ($owners as $owner) {
    foreach ($owner['cattle'] as $cattle) {
        $status = policy_status($cattle['policy']);
        if ($status['label'] === 'Active') {
            $stats['active']++;
        } elseif ($status['label'] === 'Expiring') {
            $stats['expiring']++;
        } elseif ($status['label'] === 'Expired') {
            $stats['expired']++;
        } elseif ($status['label'] === 'Not insured') {
            $stats['uninsured']++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Insurance - CattleCare Vet</title>
    <link rel="stylesheet" href="/cattlev2/css/vet.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_vet.php'; ?>

    <div class="main">
        <div class="topbar">
            <h1>Cattle Insurance</h1>
            <button class="btn btn-primary btn-sm js-insurance-modal" type="button"
                    data-mode="add" data-cattle-id="" data-cattle-label="">
                + Add Insurance
            </button>
        </div>

        <div class="page-content">
            <?php if ($success): ?>
                <div class="alert alert-success"><?= h($success) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= h($error) ?></div>
            <?php endif; ?>

            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-icon si-green">A</div>
                    <div class="stat-info">
                        <div class="val"><?= $stats['active'] ?></div>
                        <div class="lbl">Active</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-amber">E</div>
                    <div class="stat-info">
                        <div class="val"><?= $stats['expiring'] ?></div>
                        <div class="lbl">Expiring</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-red">X</div>
                    <div class="stat-info">
                        <div class="val"><?= $stats['expired'] ?></div>
                        <div class="lbl">Expired</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon si-blue">N</div>
                    <div class="stat-info">
                        <div class="val"><?= $stats['uninsured'] ?></div>
                        <div class="lbl">Not Insured</div>
                    </div>
                </div>
            </div>

            <?php if (empty($owners)): ?>
                <div class="card">
                    <div class="empty-state">
                        <div class="empty-icon">i</div>
                        <p>No cattle found.</p>
                    </div>
                </div>
            <?php endif; ?>

            <?php foreach ($owners as $owner): ?>
                <section class="owner-insurance">
                    <div class="owner-insurance-head">
                        <div>
                            <h2><?= h($owner['name']) ?></h2>
                            <p>
                                <?= h($owner['farm_name'] ?: 'Farm not specified') ?>
                                <?php if (!empty($owner['phone'])): ?>
                                    <span>| <?= h($owner['phone']) ?></span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <span class="owner-cattle-count"><?= count($owner['cattle']) ?> cattle</span>
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Cattle</th>
                                    <th>Breed</th>
                                    <th>Policy</th>
                                    <th>Provider</th>
                                    <th>Amount</th>
                                    <th>Valid Until</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($owner['cattle'] as $cattle):
                                $policy = $cattle['policy'];
                                $status = policy_status($policy);
                                $cattle_label = trim($cattle['tag_number'] . ' - ' . ($cattle['name'] ?: 'Unnamed'));
                            ?>
                                <tr>
                                    <td>
                                        <strong><?= h($cattle['tag_number']) ?></strong>
                                        <br><small><?= h($cattle['name'] ?: '-') ?> | <?= h($cattle['gender']) ?></small>
                                    </td>
                                    <td><?= h($cattle['breed'] ?: '-') ?></td>
                                    <td><?= $policy ? h($policy['policy_number']) : '-' ?></td>
                                    <td><?= $policy ? h($policy['provider_name']) : '-' ?></td>
                                    <td><?= $policy ? 'Rs. ' . number_format((float) $policy['insured_amount'], 2) : '-' ?></td>
                                    <td><?= $policy ? h(format_date($policy['end_date'])) : '-' ?></td>
                                    <td><span class="badge <?= h($status['class']) ?>"><?= h($status['label']) ?></span></td>
                                    <td>
                                        <?php if ($status['renewable']): ?>
                                            <button class="btn btn-warning btn-sm js-insurance-modal" type="button"
                                                    data-mode="renew"
                                                    data-cattle-id="<?= $cattle['cattle_id'] ?>"
                                                    data-cattle-label="<?= h($cattle_label) ?>">
                                                Renew
                                            </button>
                                        <?php elseif ($status['label'] === 'Not insured'): ?>
                                            <button class="btn btn-secondary btn-sm js-insurance-modal" type="button"
                                                    data-mode="add"
                                                    data-cattle-id="<?= $cattle['cattle_id'] ?>"
                                                    data-cattle-label="<?= h($cattle_label) ?>">
                                                Add
                                            </button>
                                        <?php else: ?>
                                            <span class="muted-action">No action</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="modal-overlay" id="insuranceModal">
    <div class="modal wide">
        <div class="modal-header">
            <h3 id="insuranceModalTitle">Add Insurance</h3>
            <button class="modal-close" type="button" onclick="closeModal('insuranceModal')">x</button>
        </div>

        <form method="post" id="insuranceForm">
            <input type="hidden" name="save_insurance" value="1">
            <input type="hidden" name="insurance_mode" id="insuranceMode" value="add">

            <div class="form-group">
                <label>Select Cattle *</label>
                <select name="cattle_id" id="insuranceCattleSelect" required>
                    <option value="">Choose cattle</option>
                    <?php foreach ($owners as $owner): ?>
                        <?php foreach ($owner['cattle'] as $cattle): ?>
                            <option value="<?= $cattle['cattle_id'] ?>">
                                <?= h($cattle['tag_number'] . ' - ' . ($cattle['name'] ?: 'Unnamed') . ' (Owner: ' . $owner['name'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </select>
                <small class="form-help" id="selectedCattleHelp"></small>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label>Policy Number *</label>
                    <input type="text" name="policy_number" maxlength="50" required>
                </div>
                <div class="form-group">
                    <label>Provider *</label>
                    <input type="text" name="provider_name" maxlength="100" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label>Insured Amount *</label>
                    <input type="number" name="insured_amount" min="1" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Start Date *</label>
                    <input type="date" name="start_date" value="<?= h($today) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label>End Date *</label>
                <input type="date" name="end_date" value="<?= h($default_end) ?>" required>
            </div>

            <button type="submit" class="btn btn-primary">Save Insurance</button>
        </form>
    </div>
</div>

<script>
function openModal(id) {
    document.getElementById(id).classList.add('open');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('open');
}

function openInsuranceModal(mode, cattleId, cattleLabel) {
    var form = document.getElementById('insuranceForm');
    var modalTitle = document.getElementById('insuranceModalTitle');
    var modeInput = document.getElementById('insuranceMode');
    var cattleSelect = document.getElementById('insuranceCattleSelect');
    var helper = document.getElementById('selectedCattleHelp');

    if (form) {
        form.reset();
    }

    modeInput.value = mode === 'renew' ? 'renew' : 'add';
    modalTitle.textContent = mode === 'renew' ? 'Renew Insurance' : 'Add Insurance';
    cattleSelect.value = cattleId || '';
    helper.textContent = cattleLabel ? cattleLabel : '';

    openModal('insuranceModal');
}

document.querySelectorAll('.js-insurance-modal').forEach(function (button) {
    button.addEventListener('click', function () {
        openInsuranceModal(
            button.dataset.mode || 'add',
            button.dataset.cattleId || '',
            button.dataset.cattleLabel || ''
        );
    });
});
</script>
</body>
</html>
<?php $conn->close(); ?>

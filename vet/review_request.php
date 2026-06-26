<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('vet');

$me = me();
$vet_id = (int) ($me['role_id'] ?? 0);
if (!$vet_id) {
    $vet_id = (int) $me['user_id'];
    $_SESSION['role_id'] = $vet_id;
}

$request_id = (int) ($_GET['id'] ?? 0);
if ($request_id <= 0) {
    redirect_to_route('vet/pending_requests');
}

$success = '';
$error = '';

$request_stmt = $conn->prepare(
    "SELECT dr.*, c.tag_number, c.name AS cattle_name, c.breed, c.cattle_id,
            u.name AS owner_name
     FROM diagnosis_requests dr
     JOIN cattle c ON dr.cattle_id = c.cattle_id
     JOIN users u ON dr.owner_id = u.user_id AND u.role = 'owner'
     WHERE dr.request_id = ? AND dr.vet_id = ?"
);
$request_stmt->bind_param('ii', $request_id, $vet_id);
$request_stmt->execute();
$req = $request_stmt->get_result()->fetch_assoc();
$request_stmt->close();

if (!$req) {
    redirect_to_route('vet/pending_requests');
}

$symptoms = [];
$symptom_stmt = $conn->prepare(
    "SELECT s.symptom_name
     FROM request_symptoms rs
     JOIN symptoms s ON rs.symptom_id = s.symptom_id
     WHERE rs.request_id = ?
     ORDER BY s.symptom_name"
);
$symptom_stmt->bind_param('i', $request_id);
$symptom_stmt->execute();
$symptom_res = $symptom_stmt->get_result();
while ($row = $symptom_res->fetch_assoc()) {
    $symptoms[] = $row['symptom_name'];
}
$symptom_stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_visit'])) {
    $vet_response = trim($_POST['vet_response'] ?? '');

    $conn->begin_transaction();
    try {
        $update = $conn->prepare(
            "UPDATE diagnosis_requests
             SET status = 'Visit Clinic', vet_response = ?
             WHERE request_id = ? AND vet_id = ?"
        );
        $update->bind_param('sii', $vet_response, $request_id, $vet_id);
        $update->execute();
        $update->close();

        $disease = 'Clinic Visit Required';
        if (!empty($symptoms)) {
            $disease .= ': ' . implode(', ', $symptoms);
        }

        $insert = $conn->prepare(
            "INSERT INTO diagnosis
                (request_id, cattle_id, vet_id, disease_name, diagnosis_date, diagnosis_charges)
             VALUES (?, ?, ?, ?, CURDATE(), 0)"
        );
        $insert->bind_param('iiis', $request_id, $req['cattle_id'], $vet_id, $disease);
        $insert->execute();
        $insert->close();

        $conn->commit();
        $success = 'Owner has been advised to visit the clinic.';
    } catch (Exception $e) {
        $conn->rollback();
        $error = 'Failed to update this request.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_treatment'])) {
    $medicines = $_POST['medicine_name'] ?? [];
    $dosages = $_POST['dosage'] ?? [];
    $durations = $_POST['duration'] ?? [];
    $vet_response = trim($_POST['vet_response'] ?? '');
    $disease_name = trim($_POST['disease_name'] ?? 'General Diagnosis');
    $charges = (float) ($_POST['charges'] ?? 0);

    if (empty($medicines) || trim((string) ($medicines[0] ?? '')) === '') {
        $error = 'Please add at least one medicine.';
    } else {
        $conn->begin_transaction();
        try {
            $update_request = $conn->prepare(
                "UPDATE diagnosis_requests
                 SET status = 'In Treatment', vet_response = ?
                 WHERE request_id = ? AND vet_id = ?"
            );
            $update_request->bind_param('sii', $vet_response, $request_id, $vet_id);
            $update_request->execute();
            $update_request->close();

            $update_cattle = $conn->prepare("UPDATE cattle SET status = 'Under Treatment' WHERE cattle_id = ?");
            $update_cattle->bind_param('i', $req['cattle_id']);
            $update_cattle->execute();
            $update_cattle->close();

            $insert_diag = $conn->prepare(
                "INSERT INTO diagnosis
                    (request_id, cattle_id, vet_id, disease_name, diagnosis_date, diagnosis_charges)
                 VALUES (?, ?, ?, ?, CURDATE(), ?)"
            );
            $insert_diag->bind_param('iiisd', $request_id, $req['cattle_id'], $vet_id, $disease_name, $charges);
            $insert_diag->execute();
            $diagnosis_id = $conn->insert_id;
            $insert_diag->close();

            $insert_treatment = $conn->prepare(
                "INSERT INTO treatment
                    (diagnosis_id, request_id, medicine_name, dosage, duration)
                 VALUES (?, ?, ?, ?, ?)"
            );
            foreach ($medicines as $i => $medicine) {
                $medicine = trim((string) $medicine);
                if ($medicine === '') {
                    continue;
                }
                $dosage = trim((string) ($dosages[$i] ?? ''));
                $duration = trim((string) ($durations[$i] ?? ''));
                $insert_treatment->bind_param('iisss', $diagnosis_id, $request_id, $medicine, $dosage, $duration);
                $insert_treatment->execute();
            }
            $insert_treatment->close();

            $conn->commit();
            $success = 'Treatment added and owner notified.';
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Failed to save treatment.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_resolve'])) {
    $conn->begin_transaction();
    try {
        $update_request = $conn->prepare(
            "UPDATE diagnosis_requests
             SET status = 'Resolved'
             WHERE request_id = ? AND vet_id = ?"
        );
        $update_request->bind_param('ii', $request_id, $vet_id);
        $update_request->execute();
        $update_request->close();

        $update_cattle = $conn->prepare("UPDATE cattle SET status = 'Healthy' WHERE cattle_id = ?");
        $update_cattle->bind_param('i', $req['cattle_id']);
        $update_cattle->execute();
        $update_cattle->close();

        $conn->commit();
        redirect_to_route('vet/all_requests', ['resolved' => 1]);
    } catch (Exception $e) {
        $conn->rollback();
        $error = 'Failed to mark this request as resolved.';
    }
}

$status_stmt = $conn->prepare("SELECT status, vet_response FROM diagnosis_requests WHERE request_id = ?");
$status_stmt->bind_param('i', $request_id);
$status_stmt->execute();
$status_stmt->bind_result($current_status, $current_response);
$status_stmt->fetch();
$status_stmt->close();
$req['status'] = $current_status;
$req['vet_response'] = $current_response;

$treatments = [];
$treatment_stmt = $conn->prepare(
    "SELECT medicine_name, dosage, duration
     FROM treatment
     WHERE request_id = ?
     ORDER BY treatment_id ASC"
);
$treatment_stmt->bind_param('i', $request_id);
$treatment_stmt->execute();
$treatment_res = $treatment_stmt->get_result();
while ($row = $treatment_res->fetch_assoc()) {
    $treatments[] = $row;
}
$treatment_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Review Request - Vet Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/vet.css">
    <style>
        .detail-card { background:#f5faf5; border:1px solid #d8edda; border-radius:14px; padding:18px 20px; margin-bottom:16px; }
        .detail-card h4 { font-size:.85rem; font-weight:700; color:#1e5c23; text-transform:uppercase; letter-spacing:.05em; margin-bottom:10px; }
        .symptom-tag { display:inline-block; background:#e8f5e9; color:#1e5c23; padding:3px 10px; border-radius:20px; font-size:.72rem; margin:2px; }
        .medicine-row { display:grid; grid-template-columns:2fr 1fr 1fr auto; gap:10px; align-items:center; margin-bottom:10px; }
        .medicine-row input { padding:10px 14px; background:#f5faf5; border:1.5px solid #d8edda; border-radius:50px; font-family:'Poppins', sans-serif; font-size:.85rem; outline:none; width:100%; }
        .remove-med { background:#fee2e2; border:none; color:#dc2626; width:32px; height:32px; border-radius:50%; cursor:pointer; }
        .action-section { border:2px dashed #d8edda; border-radius:14px; padding:22px; margin-bottom:20px; }
        .treat-section { border-color:#90caf9; background:#f0f7ff; }
        .visit-section { border-color:#f48fb1; background:#fff5f7; }
        .resolve-section { border-color:#a5d6a7; background:#f1faf2; }
    </style>
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_vet.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>Review Request</h1>
            <div class="tb-right">
                <a href="<?= htmlspecialchars(route_url('vet/pending_requests')) ?>" class="btn btn-secondary btn-sm">Back</a>
            </div>
        </div>
        <div class="page-content">

            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;">
                <div class="card">
                    <div class="card-header"><h3>Request Details</h3></div>
                    <div class="card-body">
                        <div class="detail-card">
                            <h4>Cattle Information</h4>
                            <p style="font-size:.875rem;color:#2d3a2e;line-height:1.9;">
                                <strong>Tag:</strong> <?= htmlspecialchars($req['tag_number'] ?? '') ?><br>
                                <strong>Name:</strong> <?= htmlspecialchars($req['cattle_name'] ?? '-') ?><br>
                                <strong>Breed:</strong> <?= htmlspecialchars($req['breed'] ?? '-') ?><br>
                                <strong>Owner:</strong> <?= htmlspecialchars($req['owner_name'] ?? '') ?>
                            </p>
                        </div>

                        <div class="detail-card">
                            <h4>Reported Symptoms</h4>
                            <?php if (empty($symptoms)): ?>
                                <span style="font-size:.82rem;color:#b0c4b1;">No symptoms recorded.</span>
                            <?php else: ?>
                                <?php foreach ($symptoms as $symptom): ?>
                                    <span class="symptom-tag"><?= htmlspecialchars($symptom) ?></span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div class="detail-card">
                            <h4>Severity and Notes</h4>
                            <span class="badge badge-<?= strtolower((string) ($req['severity'] ?? '')) ?>"><?= htmlspecialchars($req['severity'] ?? '') ?></span>
                            <?php if (!empty($req['notes'])): ?>
                                <p style="font-size:.85rem;color:#5a7a5e;margin-top:8px;"><?= nl2br(htmlspecialchars($req['notes'])) ?></p>
                            <?php endif; ?>
                            <p style="font-size:.75rem;color:#b0c4b1;margin-top:8px;">
                                Reported: <?= date('d M Y, h:i A', strtotime($req['created_at'])) ?>
                            </p>
                        </div>

                        <div>
                            <span style="font-size:.8rem;font-weight:600;color:#5a7a5e;">Current Status:</span>
                            <span class="badge badge-<?= strtolower(str_replace(' ', '', (string) ($req['status'] ?? ''))) ?>" style="margin-left:8px;">
                                <?= htmlspecialchars($req['status'] ?? '') ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3>Treatments Added</h3></div>
                    <div class="card-body">
                        <?php if (empty($treatments)): ?>
                            <div class="empty-state" style="padding:20px;">
                                <div class="empty-icon">RX</div>
                                <p>No treatments added yet.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($treatments as $t): ?>
                                <div style="background:#f5faf5;border:1px solid #d8edda;border-radius:10px;padding:12px 14px;margin-bottom:10px;">
                                    <strong><?= htmlspecialchars($t['medicine_name']) ?></strong><br>
                                    <span style="font-size:.8rem;color:#8ab48e;">
                                        Dosage: <?= htmlspecialchars($t['dosage'] ?? '-') ?>
                                        &nbsp;|&nbsp;
                                        Duration: <?= htmlspecialchars($t['duration'] ?? '-') ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if (!empty($req['vet_response'])): ?>
                            <div style="background:#e8f5e9;border:1px solid #a5d6a7;border-radius:10px;padding:12px 14px;margin-top:10px;">
                                <span style="font-size:.72rem;font-weight:700;color:#2d6a35;text-transform:uppercase;">Your Response:</span><br>
                                <span style="font-size:.85rem;color:#1e5c23;"><?= nl2br(htmlspecialchars($req['vet_response'])) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if (in_array($req['status'], ['Pending', 'In Treatment'], true)): ?>
                <div class="action-section treat-section">
                    <h3 style="font-size:1rem;font-weight:700;color:#1e40af;margin-bottom:16px;">Add Treatment</h3>
                    <form method="post">
                        <input type="hidden" name="add_treatment" value="1">
                        <div class="form-row-2" style="margin-bottom:16px;">
                            <div class="form-group">
                                <label>Disease / Diagnosis Name</label>
                                <input type="text" name="disease_name" placeholder="e.g. Mastitis" required>
                            </div>
                            <div class="form-group">
                                <label>Diagnosis Charges (Rs.)</label>
                                <input type="number" name="charges" step="0.01" min="0" placeholder="0.00" value="0">
                            </div>
                        </div>

                        <label style="font-size:.75rem;font-weight:600;color:#5a7a5e;text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:10px;">
                            Medicines *
                        </label>
                        <div id="medicineList">
                            <div class="medicine-row">
                                <input type="text" name="medicine_name[]" placeholder="Medicine name *" required>
                                <input type="text" name="dosage[]" placeholder="Dosage">
                                <input type="text" name="duration[]" placeholder="Duration">
                                <button type="button" class="remove-med" style="opacity:.3;cursor:default" onclick="removeMed(this)">X</button>
                            </div>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="addMed()" style="margin:8px 0 16px;">Add Medicine</button>

                        <div class="form-group">
                            <label>Notes / Instructions for Owner</label>
                            <textarea name="vet_response" rows="3" placeholder="e.g. Administer morning and evening with food..." style="border-radius:14px"></textarea>
                        </div>
                        <button type="submit" class="btn btn-info" style="margin-top:4px;">Save Treatment and Notify Owner</button>
                    </form>
                </div>

                <div class="action-section visit-section">
                    <h3 style="font-size:1rem;font-weight:700;color:#b71c1c;margin-bottom:16px;">Advise Clinic Visit</h3>
                    <form method="post">
                        <input type="hidden" name="action_visit" value="1">
                        <div class="form-group">
                            <label>Message to Owner *</label>
                            <textarea name="vet_response" rows="3" placeholder="Explain why a clinic visit is needed..." style="border-radius:14px" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger" onclick="return confirm('Mark this case as requiring clinic visit?')">
                            Advise Clinic Visit
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if (in_array($req['status'], ['In Treatment', 'Visit Clinic'], true)): ?>
                <div class="action-section resolve-section">
                    <h3 style="font-size:1rem;font-weight:700;color:#1e5c23;margin-bottom:12px;">Mark as Resolved</h3>
                    <p style="font-size:.85rem;color:#5a7a5e;margin-bottom:14px;">
                        Mark this case as resolved once the cattle has recovered. The cattle status will be updated to Healthy.
                    </p>
                    <form method="post">
                        <input type="hidden" name="action_resolve" value="1">
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Mark as resolved? Cattle will be set to Healthy.')">
                            Mark Resolved
                        </button>
                    </form>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
function addMed() {
    var row = document.createElement('div');
    row.className = 'medicine-row';
    row.innerHTML =
        '<input type="text" name="medicine_name[]" placeholder="Medicine name *" required>' +
        '<input type="text" name="dosage[]" placeholder="Dosage">' +
        '<input type="text" name="duration[]" placeholder="Duration">' +
        '<button type="button" class="remove-med" onclick="removeMed(this)">X</button>';
    document.getElementById('medicineList').appendChild(row);
}

function removeMed(button) {
    var rows = document.querySelectorAll('.medicine-row');
    if (rows.length > 1) {
        button.parentElement.remove();
    }
}
</script>
</body>
</html>
<?php $conn->close(); ?>

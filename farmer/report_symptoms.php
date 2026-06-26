<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/doctor_assignment.php';
require_role('owner');

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$me = me();
$owner_id = $me['role_id'];
if (!$owner_id) {
    $owner_id = (int) $me['user_id'];
    $_SESSION['role_id'] = $owner_id;
}

$success = '';
$error = '';

$owner_stmt = $conn->prepare(
    "SELECT farm_name, address, district, taluk
     FROM farmers
     WHERE user_id = ?"
);
$owner_stmt->bind_param("i", $owner_id);
$owner_stmt->execute();
$owner = $owner_stmt->get_result()->fetch_assoc() ?: [
    'farm_name' => '',
    'address' => '',
    'district' => '',
    'taluk' => '',
];
$owner_stmt->close();

$district = trim($owner['district'] ?? '');
$taluk = trim($owner['taluk'] ?? '');
$selected_cattle_id = 0;
$selected_severity = '';
$selected_symptoms = [];
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_cattle_id = (int) ($_POST['cattle_id'] ?? 0);
    $selected_severity = trim($_POST['severity'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $taluk = trim($_POST['taluk'] ?? '');
    $selected_symptoms = array_map('intval', $_POST['symptoms'] ?? []);

    if (!$selected_cattle_id || empty($selected_severity) || empty($selected_symptoms)) {
        $error = "Please select cattle, severity, and at least one symptom.";
    } elseif ($district === '') {
        $error = "Please enter your district so the correct doctor can be assigned.";
    } elseif (!in_array($selected_severity, ['Mild', 'Moderate', 'Severe'], true)) {
        $error = "Invalid severity.";
    } else {
        $assigned_vet = find_assigned_vet_for_area($conn, $district, $taluk);

        if (!$assigned_vet) {
            $error = "No doctor is assigned for this district or taluk yet. Please contact admin.";
        } else {
            $chk = $conn->prepare("SELECT cattle_id FROM cattle WHERE cattle_id=? AND owner_id=?");
            $chk->bind_param("ii", $selected_cattle_id, $owner_id);
            $chk->execute();
            $chk->store_result();

            if ($chk->num_rows === 0) {
                $error = "Invalid cattle selected.";
            } else {
                $conn->begin_transaction();

                try {
                    $save_location = $conn->prepare(
                        "UPDATE farmers
                         SET district=?, taluk=?
                         WHERE user_id=?"
                    );
                    $save_location->bind_param("ssi", $district, $taluk, $owner_id);
                    if (!$save_location->execute()) {
                        throw new Exception("Owner location update failed.");
                    }
                    $save_location->close();

                    $vet_id = (int) $assigned_vet['vet_id'];
                    $init_status = ($selected_severity === 'Severe') ? 'Visit Clinic' : 'Pending';

                    $insert_request = $conn->prepare(
                        "INSERT INTO diagnosis_requests (cattle_id, owner_id, vet_id, severity, notes, status)
                         VALUES (?, ?, ?, ?, ?, ?)"
                    );
                    $insert_request->bind_param(
                        "iiisss",
                        $selected_cattle_id,
                        $owner_id,
                        $vet_id,
                        $selected_severity,
                        $notes,
                        $init_status
                    );
                    if (!$insert_request->execute()) {
                        throw new Exception("Request insert failed.");
                    }
                    $request_id = $conn->insert_id;
                    $insert_request->close();

                    $insert_symptom = $conn->prepare(
                        "INSERT INTO request_symptoms (request_id, symptom_id) VALUES (?, ?)"
                    );
                    foreach ($selected_symptoms as $symptom_id) {
                        if ($symptom_id > 0) {
                            $insert_symptom->bind_param("ii", $request_id, $symptom_id);
                            $insert_symptom->execute();
                        }
                    }
                    $insert_symptom->close();

                    $cattle_status = ($selected_severity === 'Severe') ? 'Sick' : 'Under Treatment';
                    $update_cattle = $conn->prepare("UPDATE cattle SET status=? WHERE cattle_id=?");
                    $update_cattle->bind_param("si", $cattle_status, $selected_cattle_id);
                    $update_cattle->execute();
                    $update_cattle->close();

                    $conn->commit();
                    $owner['district'] = $district;
                    $owner['taluk'] = $taluk;
                    $success = ($selected_severity === 'Severe')
                        ? "Severe case reported. Please visit the clinic immediately. Your assigned doctor has been notified."
                        : "Symptoms reported successfully. Your assigned doctor will review and add treatment soon.";
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = "Submission failed. Please try again.";
                }
            }

            $chk->close();
        }
    }
}

$assigned_vet = find_assigned_vet_for_area($conn, $district, $taluk);

$cattle_list = $conn->prepare(
    "SELECT cattle_id, tag_number, name, breed
     FROM cattle
     WHERE owner_id=? AND status!='Deceased'
     ORDER BY tag_number"
);
$cattle_list->bind_param("i", $owner_id);
$cattle_list->execute();
$cattle_res = $cattle_list->get_result();

$symptoms = $conn->query("SELECT symptom_id, symptom_name FROM symptoms ORDER BY symptom_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Report Symptoms - Farmer Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/farmer.css">
    <style>
        .symptom-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(170px,1fr)); gap:10px; margin-top:8px; }
        .symptom-item { display:flex; align-items:center; gap:10px; padding:11px 14px; background:#f5faf5; border:1.5px solid #d8edda; border-radius:50px; cursor:pointer; transition:all .18s; user-select:none; }
        .symptom-item:hover { background:#e8f5e9; border-color:#4caf50; }
        .symptom-item.checked { background:#e8f5e9; border-color:#2d6a35; box-shadow:0 0 0 2px rgba(45,106,53,.15); }
        .symptom-item input[type="checkbox"] { width:16px; height:16px; accent-color:#2d6a35; cursor:pointer; flex-shrink:0; }
        .symptom-item label { font-size:.85rem; font-weight:500; color:#3d5440; cursor:pointer; margin:0; }
        .severity-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; margin-top:8px; }
        .sev-opt { position:relative; }
        .sev-opt input { position:absolute; opacity:0; width:0; height:0; }
        .sev-lbl { display:flex; flex-direction:column; align-items:center; gap:6px; padding:16px 12px; border:2px solid #d8edda; border-radius:14px; cursor:pointer; transition:all .18s; background:#f5faf5; text-align:center; }
        .sev-lbl .ico { font-size:1.4rem; }
        .sev-lbl .nm { font-size:.82rem; font-weight:700; color:#5a7a5e; }
        .sev-lbl .ds { font-size:.72rem; color:#8ab48e; line-height:1.3; }
        .sev-opt input:checked + .sev-lbl { box-shadow:0 0 0 3px rgba(45,106,53,.2); }
        .sev-mild input:checked + .sev-lbl { border-color:#2d6a35; background:#e8f5e9; }
        .sev-mod input:checked + .sev-lbl { border-color:#d97706; background:#fffbeb; }
        .sev-severe input:checked + .sev-lbl { border-color:#dc2626; background:#fee2e2; }
        .severe-warn { display:none; padding:14px 16px; background:#fee2e2; border:1.5px solid #fca5a5; border-radius:12px; color:#991b1b; font-size:.875rem; margin-top:12px; font-weight:500; gap:10px; align-items:flex-start; }
        .severe-warn.show { display:flex; }
        .doctor-card { margin-top:8px; padding:16px 18px; border-radius:14px; border:1px solid #d8edda; background:#f5faf5; min-height:90px; }
        .doctor-card strong { color:#1e5c23; }
        .doctor-note { margin-top:6px; font-size:.8rem; color:#5a7a5e; line-height:1.5; }
    </style>
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_farmer.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>Report Symptoms</h1>
            <div class="tb-right">
                <a href="<?= h(route_url('farmer/my_requests')) ?>" class="btn btn-secondary btn-sm">My Requests</a>
            </div>
        </div>
        <div class="page-content">

            <?php if ($success): ?>
                <div class="alert alert-success"><?= h($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= h($error) ?></div>
            <?php endif; ?>

            <div class="card" style="max-width:900px;">
                <div class="card-header"><h3>Report Cattle Symptoms</h3></div>
                <div class="card-body">
                    <form method="post" id="symptomForm">

                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Select Cattle *</label>
                                <select name="cattle_id" required>
                                    <option value="">-- Choose cattle --</option>
                                    <?php while ($c = $cattle_res->fetch_assoc()): ?>
                                        <?php $label = $c['tag_number'] . (!empty($c['name']) ? ' - ' . $c['name'] : '') . (!empty($c['breed']) ? ' (' . $c['breed'] . ')' : ''); ?>
                                        <option value="<?= (int) $c['cattle_id'] ?>" <?= $selected_cattle_id === (int) $c['cattle_id'] ? 'selected' : '' ?>>
                                            <?= h($label) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>District *</label>
                                <input type="text" name="district" value="<?= h($district) ?>" placeholder="Enter your district" required>
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Taluk</label>
                                <input type="text" name="taluk" value="<?= h($taluk) ?>" placeholder="Enter your taluk">
                            </div>
                            <div class="form-group">
                                <label>Assigned Doctor</label>
                                <div class="doctor-card">
                                    <?php if ($assigned_vet): ?>
                                        <strong>Dr. <?= h($assigned_vet['vet_name']) ?></strong>
                                        <?php if (!empty($assigned_vet['clinic_name'])): ?>
                                            <div><?= h($assigned_vet['clinic_name']) ?></div>
                                        <?php endif; ?>
                                        <div class="doctor-note">
                                            <?php if (($assigned_vet['taluk'] ?? '') !== ''): ?>
                                                Taluk-specific assignment for <?= h($assigned_vet['district']) ?> / <?= h($assigned_vet['taluk']) ?>.
                                            <?php else: ?>
                                                District default assignment for <?= h($assigned_vet['district']) ?>.
                                            <?php endif; ?>
                                            Payments will follow this doctor automatically.
                                        </div>
                                    <?php else: ?>
                                        <strong>No doctor mapped yet</strong>
                                        <div class="doctor-note">After admin maps a doctor for this district or taluk, all requests and payments will go to that doctor automatically.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Overall Severity *</label>
                            <div class="severity-grid">
                                <div class="sev-opt sev-mild">
                                    <input type="radio" name="severity" value="Mild" id="sev_mild" onchange="checkSeverity()" <?= $selected_severity === 'Mild' ? 'checked' : '' ?>>
                                    <label class="sev-lbl" for="sev_mild">
                                        <span class="ico">1</span>
                                        <span class="nm">Mild</span>
                                        <span class="ds">Minor symptoms, cattle still active</span>
                                    </label>
                                </div>
                                <div class="sev-opt sev-mod">
                                    <input type="radio" name="severity" value="Moderate" id="sev_mod" onchange="checkSeverity()" <?= $selected_severity === 'Moderate' ? 'checked' : '' ?>>
                                    <label class="sev-lbl" for="sev_mod">
                                        <span class="ico">2</span>
                                        <span class="nm">Moderate</span>
                                        <span class="ds">Noticeable illness, needs attention</span>
                                    </label>
                                </div>
                                <div class="sev-opt sev-severe">
                                    <input type="radio" name="severity" value="Severe" id="sev_severe" onchange="checkSeverity()" <?= $selected_severity === 'Severe' ? 'checked' : '' ?>>
                                    <label class="sev-lbl" for="sev_severe">
                                        <span class="ico">3</span>
                                        <span class="nm">Severe</span>
                                        <span class="ds">Critical condition, urgent care needed</span>
                                    </label>
                                </div>
                            </div>
                            <div class="severe-warn" id="severeWarn">
                                <span style="font-size:1.2rem">!</span>
                                <div><strong>Severe condition.</strong> Please visit the clinic as soon as possible. The assigned doctor will also see this request immediately.</div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Observed Symptoms * <span style="font-weight:400;color:#8ab48e;">(select all that apply)</span></label>
                            <?php if ($symptoms->num_rows === 0): ?>
                                <div class="alert alert-warning">No symptoms in system. Ask admin to add symptoms first.</div>
                            <?php else: ?>
                                <div class="symptom-grid">
                                    <?php while ($s = $symptoms->fetch_assoc()): ?>
                                        <?php $is_checked = in_array((int) $s['symptom_id'], $selected_symptoms, true); ?>
                                        <div class="symptom-item<?= $is_checked ? ' checked' : '' ?>" id="si_<?= (int) $s['symptom_id'] ?>" onclick="toggleSym(<?= (int) $s['symptom_id'] ?>)">
                                            <input type="checkbox" name="symptoms[]" value="<?= (int) $s['symptom_id'] ?>" id="sym_<?= (int) $s['symptom_id'] ?>" onclick="event.stopPropagation()" onchange="updateSym(<?= (int) $s['symptom_id'] ?>)" <?= $is_checked ? 'checked' : '' ?>>
                                            <label for="sym_<?= (int) $s['symptom_id'] ?>"><?= h($s['symptom_name']) ?></label>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label>Additional Notes</label>
                            <textarea name="notes" placeholder="Describe when symptoms started, eating habits, behavior changes..."><?= h($notes) ?></textarea>
                        </div>

                        <div style="display:flex;gap:10px;margin-top:4px;">
                            <button type="submit" class="btn btn-primary">Submit Report</button>
                            <a href="<?= h(route_url('farmer/dashboard')) ?>" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function toggleSym(id) {
    var cb = document.getElementById('sym_' + id);
    cb.checked = !cb.checked;
    document.getElementById('si_' + id).classList.toggle('checked', cb.checked);
}

function updateSym(id) {
    var cb = document.getElementById('sym_' + id);
    document.getElementById('si_' + id).classList.toggle('checked', cb.checked);
}

function checkSeverity() {
    var value = document.querySelector('input[name="severity"]:checked')?.value;
    document.getElementById('severeWarn').classList.toggle('show', value === 'Severe');
}

document.getElementById('symptomForm').addEventListener('submit', function (e) {
    if (!document.querySelectorAll('input[name="symptoms[]"]:checked').length) {
        e.preventDefault();
        alert('Please select at least one symptom.');
    }
    if (!document.querySelector('input[name="severity"]:checked')) {
        e.preventDefault();
        alert('Please select severity.');
    }
});

checkSeverity();
</script>
</body>
</html>
<?php
$cattle_list->close();
$conn->close();
?>

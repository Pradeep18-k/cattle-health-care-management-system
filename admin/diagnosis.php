<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$success = $error = '';

// ── DELETE diagnosis ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_diag'])) {
    $id = (int)$_POST['delete_diag'];
    $s  = $conn->prepare("DELETE FROM diagnosis WHERE diagnosis_id = ?");
    $s->bind_param("i", $id); $s->execute(); $s->close();
    $success = "Diagnosis and its treatments deleted.";
}

// ── DELETE treatment ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_treat'])) {
    $id = (int)$_POST['delete_treat'];
    $s  = $conn->prepare("DELETE FROM treatment WHERE treatment_id = ?");
    $s->bind_param("i", $id); $s->execute(); $s->close();
    $success = "Treatment record deleted.";
}

// ── ADD treatment to existing diagnosis ───────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_treatment'])) {
    $diag_id      = (int)$_POST['diagnosis_id'];
    $medicine     = trim($_POST['medicine_name'] ?? '');
    $dosage       = trim($_POST['dosage']        ?? '');
    $duration     = trim($_POST['duration']      ?? '');

    if (!$diag_id || empty($medicine)) {
        $error = "Diagnosis and medicine name are required.";
    } else {
        $s = $conn->prepare(
            "INSERT INTO treatment (diagnosis_id, medicine_name, dosage, duration)
             VALUES (?, ?, ?, ?)"
        );
        $s->bind_param("isss", $diag_id, $medicine, $dosage, $duration);
        if ($s->execute()) $success = "Treatment added successfully.";
        else $error = "Failed to add treatment.";
        $s->close();
    }
}

// ── Fetch all diagnosis with treatments ───────────────────
$diagnoses = $conn->query(
    "SELECT d.diagnosis_id, d.disease_name, d.diagnosis_date, d.diagnosis_charges,
            c.tag_number, c.breed,
            u.name  AS vet_name,
            uo.name AS owner_name
     FROM diagnosis d
     JOIN cattle c  ON d.cattle_id = c.cattle_id
     JOIN users uo  ON c.owner_id  = uo.user_id AND uo.role = 'owner'
     JOIN users u   ON d.vet_id    = u.user_id AND u.role = 'vet'
     ORDER BY d.diagnosis_date DESC"
);

// Build treatment map
$treat_map = [];
$treats = $conn->query(
    "SELECT t.*, d.diagnosis_id FROM treatment t
     JOIN diagnosis d ON t.diagnosis_id = d.diagnosis_id"
);
while ($t = $treats->fetch_assoc()) {
    $treat_map[$t['diagnosis_id']][] = $t;
}

// Diagnosis list for add-treatment modal dropdown
$diag_list = $conn->query(
    "SELECT d.diagnosis_id, d.disease_name, c.tag_number
     FROM diagnosis d JOIN cattle c ON d.cattle_id=c.cattle_id
     ORDER BY d.diagnosis_date DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Diagnosis & Treatment — CattleCare Admin</title>
    <link rel="stylesheet" href="/cattlev2/css/admin.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>Diagnosis & Treatment</h1>
            <div class="tb-right">
                <button class="btn btn-primary btn-sm" onclick="openModal('addTreatModal')">
                    ➕ Add Treatment
                </button>
            </div>
        </div>
        <div class="page-content">

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($diagnoses->num_rows === 0): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <div class="empty-icon">🩺</div>
                            <p>No diagnosis records found.</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php while ($d = $diagnoses->fetch_assoc()): ?>
                    <div class="card">
                        <div class="card-header">
                            <div>
                                <h3>🩺 <?= htmlspecialchars($d['disease_name']) ?></h3>
                                <div style="font-size:.8rem;color:#8ab48e;margin-top:3px;">
                                    🐄 <?= htmlspecialchars($d['tag_number']) ?>
                                    (<?= htmlspecialchars($d['breed'] ?? '—') ?>)
                                    &nbsp;|&nbsp; 👤 Owner: <?= htmlspecialchars($d['owner_name']) ?>
                                    &nbsp;|&nbsp; 🩺 Vet: <?= htmlspecialchars($d['vet_name']) ?>
                                    &nbsp;|&nbsp; 📅 <?= date('d M Y', strtotime($d['diagnosis_date'])) ?>
                                    &nbsp;|&nbsp; 💰 ₹<?= number_format($d['diagnosis_charges']) ?>
                                </div>
                            </div>
                            <form method="post"
                                  onsubmit="return confirm('Delete this diagnosis and all its treatments?')">
                                <input type="hidden" name="delete_diag" value="<?= $d['diagnosis_id'] ?>">
                                <button class="btn btn-danger btn-sm">🗑 Delete</button>
                            </form>
                        </div>

                        <!-- Treatments for this diagnosis -->
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Medicine</th>
                                        <th>Dosage</th>
                                        <th>Duration</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php
                                $treats_for = $treat_map[$d['diagnosis_id']] ?? [];
                                if (empty($treats_for)):
                                ?>
                                    <tr>
                                        <td colspan="5" style="text-align:center;color:#b0c4b1;padding:16px;">
                                            No treatments added yet.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $ti = 1; foreach ($treats_for as $t): ?>
                                        <tr>
                                            <td><?= $ti++ ?></td>
                                            <td><strong><?= htmlspecialchars($t['medicine_name']) ?></strong></td>
                                            <td><?= htmlspecialchars($t['dosage'] ?? '—') ?></td>
                                            <td><?= htmlspecialchars($t['duration'] ?? '—') ?></td>
                                            <td>
                                                <form method="post"
                                                      onsubmit="return confirm('Delete this treatment?')"
                                                      style="display:inline">
                                                    <input type="hidden" name="delete_treat"
                                                           value="<?= $t['treatment_id'] ?>">
                                                    <button class="btn btn-danger btn-sm">🗑</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- ── Add Treatment Modal ── -->
<div class="modal-overlay" id="addTreatModal">
    <div class="modal">
        <div class="modal-header">
            <h3>💊 Add Treatment</h3>
            <button class="modal-close" onclick="closeModal('addTreatModal')">✕</button>
        </div>
        <form method="post">
            <input type="hidden" name="add_treatment" value="1">
            <div class="form-group">
                <label>Select Diagnosis *</label>
                <select name="diagnosis_id" required>
                    <option value="">— Choose diagnosis —</option>
                    <?php
                    $diag_list->data_seek(0);
                    while ($dl = $diag_list->fetch_assoc()):
                    ?>
                        <option value="<?= $dl['diagnosis_id'] ?>">
                            <?= htmlspecialchars($dl['tag_number'] . ' — ' . $dl['disease_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Medicine Name *</label>
                <input type="text" name="medicine_name" placeholder="e.g. Amoxicillin" required>
            </div>
            <div class="form-row-2">
                <div class="form-group">
                    <label>Dosage</label>
                    <input type="text" name="dosage" placeholder="e.g. 2g twice daily">
                </div>
                <div class="form-group">
                    <label>Duration</label>
                    <input type="text" name="duration" placeholder="e.g. 5 days">
                </div>
            </div>
            <div style="display:flex;gap:10px;margin-top:6px;">
                <button type="submit" class="btn btn-primary">Add Treatment</button>
                <button type="button" class="btn btn-secondary"
                        onclick="closeModal('addTreatModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
// Close on overlay click
document.querySelectorAll('.modal-overlay').forEach(function(el) {
    el.addEventListener('click', function(e) {
        if (e.target === el) el.classList.remove('open');
    });
});
<?php if ($error && isset($_POST['add_treatment'])): ?>
    openModal('addTreatModal');
<?php endif; ?>
</script>
</body>
</html>
<?php $conn->close(); ?>

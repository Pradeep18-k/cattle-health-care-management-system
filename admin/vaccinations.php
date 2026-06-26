<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/vaccination_helpers.php';
require_role('admin');

$success = '';
$error = '';

// Handle vaccine management
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_vaccine'])) {
    $vaccine_name = trim($_POST['vaccine_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $standard_price = trim($_POST['standard_price'] ?? '0');

    if ($vaccine_name === '') {
        $error = 'Vaccine name is required.';
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO vaccines (vaccine_name, description, standard_price, is_active)
             VALUES (?, ?, ?, 1)"
        );
        $stmt->bind_param('ssd', $vaccine_name, $description, $standard_price);
        if ($stmt->execute()) {
            $success = 'Vaccine added successfully.';
        } else {
            $error = 'Vaccine name must be unique or another error occurred.';
        }
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_vaccine'])) {
    $vaccine_id = (int) ($_POST['toggle_vaccine'] ?? 0);
    $stmt = $conn->prepare("UPDATE vaccines SET is_active = NOT is_active WHERE vaccine_id = ?");
    $stmt->bind_param('i', $vaccine_id);
    $stmt->execute();
    $stmt->close();
    $success = 'Vaccine status updated.';
}

// Handle vaccination records
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_vacc'])) {
    $cattle_id = (int) ($_POST['cattle_id'] ?? 0);
    $vaccine_id = (int) ($_POST['vaccine_id'] ?? 0);
    $vacc_date = trim($_POST['vaccination_date'] ?? '');
    $price = trim($_POST['vaccine_price'] ?? '0');

    if (!$cattle_id || !$vaccine_id || $vacc_date === '') {
        $error = 'Cattle, vaccine, and date are required.';
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO cattle_vaccination
                (cattle_id, cattle_tag_number, vaccine_id, vaccine_name, vaccination_date, vaccine_price)
             VALUES (?, (SELECT tag_number FROM cattle WHERE cattle_id = ?), ?, (SELECT vaccine_name FROM vaccines WHERE vaccine_id = ?), ?, ?)"
        );
        $stmt->bind_param('iiiisd', $cattle_id, $cattle_id, $vaccine_id, $vaccine_id, $vacc_date, $price);
        if ($stmt->execute()) {
            $success = 'Vaccination record added.';
        } else {
            $error = 'Failed to add vaccination record.';
        }
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_vacc'])) {
    $vaccination_id = (int) ($_POST['vaccination_id'] ?? 0);
    $cattle_id = (int) ($_POST['cattle_id'] ?? 0);
    $vaccine_id = (int) ($_POST['vaccine_id'] ?? 0);
    $vacc_date = trim($_POST['vaccination_date'] ?? '');
    $price = trim($_POST['vaccine_price'] ?? '0');

    if (!$vaccination_id || !$cattle_id || !$vaccine_id || $vacc_date === '') {
        $error = 'Cattle, vaccine, and date are required.';
    } else {
        $stmt = $conn->prepare(
            "UPDATE cattle_vaccination
             SET cattle_id = ?,
                 cattle_tag_number = (SELECT tag_number FROM cattle WHERE cattle_id = ?),
                 vaccine_id = ?,
                 vaccine_name = (SELECT vaccine_name FROM vaccines WHERE vaccine_id = ?),
                 vaccination_date = ?,
                 vaccine_price = ?
             WHERE vaccination_id = ?"
        );
        $stmt->bind_param('iiiisdi', $cattle_id, $cattle_id, $vaccine_id, $vaccine_id, $vacc_date, $price, $vaccination_id);
        if ($stmt->execute()) {
            $success = 'Vaccination record updated.';
        } else {
            $error = 'Failed to update vaccination record.';
        }
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_vacc'])) {
    $id = (int) ($_POST['delete_vacc'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM cattle_vaccination WHERE vaccination_id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    $success = 'Vaccination record deleted.';
}

// Fetch data
$vaccs = $conn->query(
    "SELECT cv.vaccination_id, cv.cattle_id, cv.vaccine_id,
            v.vaccine_name, cv.vaccination_date, cv.vaccine_price,
            c.tag_number, c.breed,
            u.name AS owner_name
     FROM cattle_vaccination cv
     JOIN vaccines v ON cv.vaccine_id = v.vaccine_id
     JOIN cattle c ON cv.cattle_id = c.cattle_id
     JOIN users u ON c.owner_id = u.user_id AND u.role = 'owner'
     ORDER BY cv.vaccination_date DESC"
);

$cattle_list = $conn->query(
    "SELECT c.cattle_id, c.tag_number, c.breed, u.name AS owner
     FROM cattle c
     JOIN users u ON c.owner_id = u.user_id AND u.role = 'owner'
     ORDER BY c.tag_number"
);

$vaccines_list = $conn->query(
    "SELECT vaccine_id, vaccine_name, standard_price, is_active
     FROM vaccines
     ORDER BY vaccine_name ASC"
);

$active_vaccines = $conn->query(
    "SELECT vaccine_id, vaccine_name, standard_price
     FROM vaccines
     WHERE is_active = 1
     ORDER BY vaccine_name ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Vaccinations - CattleCare Admin</title>
    <link rel="stylesheet" href="/cattlev2/css/admin.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>Vaccinations</h1>
            <div class="tb-right">
                <button class="btn btn-info btn-sm" onclick="openModal('vaccineListModal')" style="margin-right:8px;">📋 Manage Vaccines</button>
                <button class="btn btn-primary btn-sm" onclick="openModal('addVaccModal')">Add Vaccination</button>
            </div>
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
                    <h3>All Vaccination Records</h3>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Cattle Tag</th>
                                <th>Breed</th>
                                <th>Owner</th>
                                <th>Vaccine</th>
                                <th>Date</th>
                                <th>Next Vaccine Date</th>
                                <th>Price (Rs.)</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($vaccs->num_rows === 0): ?>
                            <tr><td colspan="9">
                                <div class="empty-state">
                                    <div class="empty-icon">VAC</div>
                                    <p>No vaccination records yet.</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                        <?php $i = 1; while ($row = $vaccs->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><strong><?= htmlspecialchars($row['tag_number']) ?></strong></td>
                                    <td><?= htmlspecialchars($row['breed'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($row['owner_name']) ?></td>
                                    <td><?= htmlspecialchars($row['vaccine_name']) ?></td>
                                    <td><?= date('d M Y', strtotime($row['vaccination_date'])) ?></td>
                                    <td><?= htmlspecialchars(format_next_vaccination_date($row['vaccination_date'])) ?></td>
                                    <td>Rs. <?= number_format((float) $row['vaccine_price'], 2) ?></td>
                                    <td>
                                        <div class="action-row">
                                            <button
                                                type="button"
                                                class="btn btn-secondary btn-sm"
                                                onclick="openEditVaccModal(this)"
                                                data-vaccination-id="<?= (int) $row['vaccination_id'] ?>"
                                                data-cattle-id="<?= (int) $row['cattle_id'] ?>"
                                                data-vaccine-id="<?= (int) $row['vaccine_id'] ?>"
                                                data-vaccination-date="<?= htmlspecialchars($row['vaccination_date'], ENT_QUOTES) ?>"
                                                data-vaccine-price="<?= htmlspecialchars((string) $row['vaccine_price'], ENT_QUOTES) ?>"
                                            >Edit</button>
                                            <form method="post" onsubmit="return confirm('Delete this vaccination record?')" style="display:inline">
                                                <input type="hidden" name="delete_vacc" value="<?= (int) $row['vaccination_id'] ?>">
                                                <button class="btn btn-danger btn-sm">Delete</button>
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

<!-- Modal: Manage Vaccines -->
<div class="modal-overlay" id="vaccineListModal">
    <div class="modal" style="max-width:600px;">
        <div class="modal-header">
            <h3>Manage Vaccines</h3>
            <button class="modal-close" onclick="closeModal('vaccineListModal')">X</button>
        </div>
        <div class="modal-content" style="max-height:400px;overflow-y:auto;padding:20px;">
            <table style="width:100%;font-size:0.9em;">
                <thead>
                    <tr>
                        <th>Vaccine Name</th>
                        <th>Standard Price</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $vaccines_list->data_seek(0); while ($v = $vaccines_list->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($v['vaccine_name']) ?></td>
                            <td>Rs. <?= number_format((float) $v['standard_price'], 2) ?></td>
                            <td>
                                <span style="padding:4px 8px;border-radius:4px;font-size:0.85em;<?php
                                    if ($v['is_active']) {
                                        echo 'background:#d4edda;color:#155724;';
                                    } else {
                                        echo 'background:#f8d7da;color:#721c24;';
                                    }
                                ?>">
                                    <?= $v['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="toggle_vaccine" value="<?= (int) $v['vaccine_id'] ?>">
                                    <button type="submit" class="btn <?= $v['is_active'] ? 'btn-warning' : 'btn-success' ?> btn-sm">
                                        <?= $v['is_active'] ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <hr style="margin:20px 0;">

            <h4>Add New Vaccine</h4>
            <form method="post">
                <input type="hidden" name="add_vaccine" value="1">

                <div class="form-group">
                    <label>Vaccine Name *</label>
                    <input type="text" name="vaccine_name" placeholder="e.g. FMD Vaccine" required>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" placeholder="Optional description" rows="2" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;font-family:inherit;"></textarea>
                </div>

                <div class="form-group">
                    <label>Standard Price (Rs.)</label>
                    <input type="number" name="standard_price" step="0.01" min="0" placeholder="0.00" value="0">
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;">Add Vaccine</button>
            </form>
        </div>
    </div>
</div>

<div class="modal-overlay" id="addVaccModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Add Vaccination Record</h3>
            <button class="modal-close" onclick="closeModal('addVaccModal')">X</button>
        </div>
        <form method="post">
            <input type="hidden" name="add_vacc" value="1">

            <div class="form-group">
                <label>Select Cattle *</label>
                <select name="cattle_id" required>
                    <option value="">Choose cattle</option>
                    <?php $cattle_list->data_seek(0); while ($c = $cattle_list->fetch_assoc()): ?>
                        <option value="<?= (int) $c['cattle_id'] ?>">
                            <?= htmlspecialchars($c['tag_number'] . ' - ' . ($c['breed'] ?? '') . ' (Owner: ' . $c['owner'] . ')') ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Vaccine *</label>
                <select name="vaccine_id" id="vaccineSelect" required onchange="fillPriceFromVaccine()">
                    <option value="">Choose vaccine</option>
                    <?php $active_vaccines->data_seek(0); while ($v = $active_vaccines->fetch_assoc()): ?>
                        <option value="<?= (int) $v['vaccine_id'] ?>" data-price="<?= (float) $v['standard_price'] ?>">
                            <?= htmlspecialchars($v['vaccine_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <small style="color:#8ab48e;">Only active vaccines can be selected.</small>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label>Vaccination Date *</label>
                    <input type="date" name="vaccination_date" id="vaccinationDateInput" value="<?= date('Y-m-d') ?>" required>
                    <small style="color:#8ab48e;">Next vaccine date: <strong id="nextVaccinationDate">-</strong></small>
                </div>
                <div class="form-group">
                    <label>Price (Rs.)</label>
                    <input type="number" name="vaccine_price" id="vaccinePriceInput" step="0.01" min="0" placeholder="0.00" value="0">
                </div>
            </div>

            <div style="display:flex;gap:10px;margin-top:6px;">
                <button type="submit" class="btn btn-primary">Add Record</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('addVaccModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="editVaccModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Vaccination Record</h3>
            <button class="modal-close" onclick="closeModal('editVaccModal')">X</button>
        </div>
        <form method="post">
            <input type="hidden" name="edit_vacc" value="1">
            <input type="hidden" name="vaccination_id" id="editVaccinationId">

            <div class="form-group">
                <label>Select Cattle *</label>
                <select name="cattle_id" id="editCattleSelect" required>
                    <option value="">Choose cattle</option>
                    <?php $cattle_list->data_seek(0); while ($c = $cattle_list->fetch_assoc()): ?>
                        <option value="<?= (int) $c['cattle_id'] ?>">
                            <?= htmlspecialchars($c['tag_number'] . ' - ' . ($c['breed'] ?? '') . ' (Owner: ' . $c['owner'] . ')') ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Vaccine *</label>
                <select name="vaccine_id" id="editVaccineSelect" required onchange="fillPriceFromSelect('editVaccineSelect', 'editVaccinePriceInput')">
                    <option value="">Choose vaccine</option>
                    <?php $vaccines_list->data_seek(0); while ($v = $vaccines_list->fetch_assoc()): ?>
                        <option value="<?= (int) $v['vaccine_id'] ?>" data-price="<?= (float) $v['standard_price'] ?>">
                            <?= htmlspecialchars($v['vaccine_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label>Vaccination Date *</label>
                    <input type="date" name="vaccination_date" id="editVaccinationDateInput" required>
                    <small style="color:#8ab48e;">Next vaccine date: <strong id="editNextVaccinationDate">-</strong></small>
                </div>
                <div class="form-group">
                    <label>Price (Rs.)</label>
                    <input type="number" name="vaccine_price" id="editVaccinePriceInput" step="0.01" min="0" placeholder="0.00" value="0">
                </div>
            </div>

            <div style="display:flex;gap:10px;margin-top:6px;">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('editVaccModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(function(el) {
    el.addEventListener('click', function(e) {
        if (e.target === el) el.classList.remove('open');
    });
});

function fillPriceFromSelect(selectId, inputId) {
    var select = document.getElementById(selectId);
    var option = select.options[select.selectedIndex];
    var price = option.getAttribute('data-price');
    if (price) {
        document.getElementById(inputId).value = Number(price).toFixed(2);
    }
}

function fillPriceFromVaccine() {
    fillPriceFromSelect('vaccineSelect', 'vaccinePriceInput');
}

function formatDateForDisplay(date) {
    return date.toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    });
}

function updateNextVaccinationDate(inputId, outputId) {
    var input = document.getElementById(inputId);
    var output = document.getElementById(outputId);

    if (!input.value) {
        output.textContent = '-';
        return;
    }

    var date = new Date(input.value + 'T00:00:00');
    if (Number.isNaN(date.getTime())) {
        output.textContent = '-';
        return;
    }

    date.setMonth(date.getMonth() + 6);
    output.textContent = formatDateForDisplay(date);
}

function openEditVaccModal(button) {
    document.getElementById('editVaccinationId').value = button.dataset.vaccinationId;
    document.getElementById('editCattleSelect').value = button.dataset.cattleId;
    document.getElementById('editVaccineSelect').value = button.dataset.vaccineId;
    document.getElementById('editVaccinationDateInput').value = button.dataset.vaccinationDate;
    document.getElementById('editVaccinePriceInput').value = Number(button.dataset.vaccinePrice || 0).toFixed(2);
    updateNextVaccinationDate('editVaccinationDateInput', 'editNextVaccinationDate');
    openModal('editVaccModal');
}

document.getElementById('vaccinationDateInput').addEventListener('input', function() {
    updateNextVaccinationDate('vaccinationDateInput', 'nextVaccinationDate');
});
document.getElementById('editVaccinationDateInput').addEventListener('input', function() {
    updateNextVaccinationDate('editVaccinationDateInput', 'editNextVaccinationDate');
});
updateNextVaccinationDate('vaccinationDateInput', 'nextVaccinationDate');
</script>
</body>
</html>
<?php $conn->close(); ?>

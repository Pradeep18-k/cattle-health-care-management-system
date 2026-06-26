<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/vaccination_helpers.php';
require_role('vet');

$success = '';
$error = '';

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
            $error = 'Failed to add vaccination.';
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

$vaccs = $conn->query(
    "SELECT cv.vaccination_id, v.vaccine_name, cv.vaccination_date, cv.vaccine_price,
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
    <title>Vaccinations - CattleCare Vet</title>
    <link rel="stylesheet" href="/cattlev2/css/vet.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_vet.php'; ?>

    <div class="main">
        <div class="topbar">
            <h1>Vaccinations</h1>
            <button class="btn btn-primary btn-sm" onclick="openModal('addVaccModal')">Add Vaccination</button>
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
                            <tr><td colspan="9">No records found</td></tr>
                        <?php else: ?>
                            <?php $i = 1; while ($row = $vaccs->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><?= htmlspecialchars($row['tag_number']) ?></td>
                                    <td><?= htmlspecialchars($row['breed'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($row['owner_name']) ?></td>
                                    <td><?= htmlspecialchars($row['vaccine_name']) ?></td>
                                    <td><?= date('d M Y', strtotime($row['vaccination_date'])) ?></td>
                                    <td><?= htmlspecialchars(format_next_vaccination_date($row['vaccination_date'])) ?></td>
                                    <td>Rs. <?= number_format((float) $row['vaccine_price'], 2) ?></td>
                                    <td>
                                        <form method="post" onsubmit="return confirm('Delete this vaccination record?')">
                                            <input type="hidden" name="delete_vacc" value="<?= (int) $row['vaccination_id'] ?>">
                                            <button class="btn btn-danger btn-sm">Delete</button>
                                        </form>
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

<div class="modal-overlay" id="addVaccModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Add Vaccination</h3>
            <button onclick="closeModal('addVaccModal')">X</button>
        </div>

        <form method="post">
            <input type="hidden" name="add_vacc" value="1">

            <div class="form-group">
                <label>Select Cattle *</label>
                <select name="cattle_id" required>
                    <option value="">Choose cattle</option>
                    <?php while ($c = $cattle_list->fetch_assoc()): ?>
                        <option value="<?= (int) $c['cattle_id'] ?>">
                            <?= htmlspecialchars($c['tag_number'] . ' (' . $c['owner'] . ')') ?>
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
                <small style="color:#8ab48e;">Only active vaccines are available for selection.</small>
            </div>

            <div class="form-group">
                <label>Date *</label>
                <input type="date" name="vaccination_date" id="vaccinationDateInput" value="<?= date('Y-m-d') ?>" required>
                <small style="color:#8ab48e;">
                    Next vaccine date: <strong id="nextVaccinationDate">-</strong>
                </small>
            </div>

            <div class="form-group">
                <label>Price</label>
                <input type="number" id="vaccinePriceInput" name="vaccine_price" step="0.01" min="0" value="0">
            </div>

            <button type="submit" class="btn btn-primary">Add</button>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

function fillPriceFromVaccine() {
    var select = document.getElementById('vaccineSelect');
    var option = select.options[select.selectedIndex];
    var price = option.getAttribute('data-price');
    if (price) {
        document.getElementById('vaccinePriceInput').value = Number(price).toFixed(2);
    }
}

function formatDateForDisplay(date) {
    return date.toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    });
}

function updateNextVaccinationDate() {
    var input = document.getElementById('vaccinationDateInput');
    var output = document.getElementById('nextVaccinationDate');
    var value = input.value;

    if (!value) {
        output.textContent = '-';
        return;
    }

    var date = new Date(value + 'T00:00:00');
    if (Number.isNaN(date.getTime())) {
        output.textContent = '-';
        return;
    }

    date.setMonth(date.getMonth() + 6);
    output.textContent = formatDateForDisplay(date);
}

document.getElementById('vaccinationDateInput').addEventListener('input', updateNextVaccinationDate);
updateNextVaccinationDate();
</script>
</body>
</html>
<?php $conn->close(); ?>

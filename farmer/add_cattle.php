<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('owner');
$me = me();
$owner_id = $me['role_id'];
if (!$owner_id) {
    $owner_id = (int) $me['user_id'];
    $_SESSION['role_id'] = $owner_id;
}

$success = $error = '';
$f = ['tag_number'=>'','name'=>'','breed'=>'','gender'=>'','dob'=>'','weight_kg'=>''];
$edit_id = max(0, (int)($_GET['id'] ?? 0));
$is_edit = $edit_id > 0;

if ($is_edit) {
    $existing = $conn->prepare(
        "SELECT tag_number, name, breed, gender, dob, weight_kg
         FROM cattle
         WHERE cattle_id=? AND owner_id=?
         LIMIT 1"
    );
    $existing->bind_param("ii", $edit_id, $owner_id);
    $existing->execute();
    $row = $existing->get_result()->fetch_assoc();
    $existing->close();

    if ($row) {
        foreach ($f as $key => $_) {
            $f[$key] = (string)($row[$key] ?? '');
        }
    } else {
        $is_edit = false;
        $edit_id = 0;
        $error = "Cattle record not found.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f['tag_number'] = trim($_POST['tag_number'] ?? '');
    $f['name']       = trim($_POST['name']       ?? '');
    $f['breed']      = trim($_POST['breed']      ?? '');
    $f['gender']     = trim($_POST['gender']     ?? '');
    $f['dob']        = trim($_POST['dob']        ?? '');
    $f['weight_kg']  = trim($_POST['weight_kg']  ?? '');

    $dobDate = null;
    $dobInvalid = false;

    if (!empty($f['dob'])) {
        $parsedDob = DateTimeImmutable::createFromFormat('Y-m-d', $f['dob']);
        $dobErrors = DateTimeImmutable::getLastErrors();
        $dobInvalid = !$parsedDob
            || ($dobErrors && ($dobErrors['warning_count'] > 0 || $dobErrors['error_count'] > 0))
            || $parsedDob->format('Y-m-d') !== $f['dob'];
        $dobDate = $parsedDob ?: null;
    }

    if (empty($f['tag_number']) || empty($f['gender'])) {
        $error = "Tag number and gender are required.";
    } elseif ($dobInvalid) {
        $error = "Please enter a valid date of birth.";
    } elseif ($dobDate && $dobDate > new DateTimeImmutable('today')) {
        $error = "Date of birth cannot be in the future.";
    } elseif ($f['weight_kg'] !== '' && (!is_numeric($f['weight_kg']) || (float)$f['weight_kg'] < 0)) {
        $error = "Weight must be a positive number.";
    } else {
        // Check duplicate tag
        if ($is_edit) {
            $chk = $conn->prepare("SELECT cattle_id FROM cattle WHERE tag_number=? AND cattle_id<>? LIMIT 1");
            $chk->bind_param("si", $f['tag_number'], $edit_id);
        } else {
            $chk = $conn->prepare("SELECT cattle_id FROM cattle WHERE tag_number=? LIMIT 1");
            $chk->bind_param("s", $f['tag_number']);
        }
        $chk->execute();
        $chk->store_result();
        if ($chk->num_rows > 0) {
            $error = "A cattle with this tag number already exists.";
        } else {
            $dob    = !empty($f['dob'])       ? $f['dob']              : null;
            $weight = !empty($f['weight_kg']) ? (float)$f['weight_kg'] : null;
            $breed  = !empty($f['breed'])     ? $f['breed']            : null;
            $name   = !empty($f['name'])      ? $f['name']             : null;

            if ($is_edit) {
                $s = $conn->prepare(
                    "UPDATE cattle
                     SET tag_number=?, name=?, breed=?, gender=?, dob=?, weight_kg=?
                     WHERE cattle_id=? AND owner_id=?"
                );
                $s->bind_param(
                    "sssssdii",
                    $f['tag_number'], $name, $breed, $f['gender'], $dob, $weight,
                    $edit_id, $owner_id
                );
                if ($s->execute()) {
                    $success = "Cattle '{$f['tag_number']}' updated successfully.";
                } else {
                    $error = "Failed to update cattle.";
                }
            } else {
                $s = $conn->prepare(
                    "INSERT INTO cattle (owner_id, tag_number, name, breed, gender, dob, weight_kg)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $s->bind_param("isssssd",
                    $owner_id, $f['tag_number'], $name, $breed,
                    $f['gender'], $dob, $weight
                );
                if ($s->execute()) {
                    $success = "Cattle '{$f['tag_number']}'" . ($name ? " ($name)" : '') . " registered successfully!";
                    $f = array_fill_keys(array_keys($f), '');
                } else {
                    $error = "Failed to register cattle.";
                }
            }
            $s->close();
        }
        $chk->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Cattle — Farmer Portal</title>
    <link rel="stylesheet" href="/cattlev2/css/farmer.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_farmer.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1><?= $is_edit ? 'Edit Cattle' : 'Register New Cattle' ?></h1>
        </div>
        <div class="page-content">
            <div class="card" style="max-width:640px;">
                <div class="card-header">
                    <?php if ($is_edit): ?>
                        <h3>Edit Cattle Details</h3>
                    <?php else: ?>
                    <h3>🐄 New Cattle Registration</h3>
                    <?php endif; ?>
                </div>
                <div class="card-body">

                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            ✅ <?= htmlspecialchars($success) ?>
                            <a href="<?= htmlspecialchars($is_edit ? route_url('farmer/my_cattle') : route_url('farmer/add_cattle')) ?>"
                               style="margin-left:8px;font-weight:600;">
                                <?php if ($is_edit): ?>Back to list<?php else: ?>
                                Add another →
                                <?php endif; ?>
                            </a>
                        </div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Tag / ID Number *</label>
                                <input type="text" name="tag_number"
                                       placeholder="e.g. TG-005"
                                       value="<?= htmlspecialchars($f['tag_number']) ?>"
                                       required>
                            </div>
                            <div class="form-group">
                                <label>Cattle Name</label>
                                <input type="text" name="name"
                                       placeholder="e.g. Lakshmi, Ganga"
                                       value="<?= htmlspecialchars($f['name']) ?>">
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Breed</label>
                                <input type="text" name="breed"
                                       placeholder="e.g. Gir, HF Cross, Sahiwal"
                                       value="<?= htmlspecialchars($f['breed']) ?>">
                            </div>
                            <div class="form-group">
                                <label>Gender *</label>
                                <select name="gender" required>
                                    <option value="">— Select —</option>
                                    <option value="Female" <?= $f['gender']==='Female'?'selected':'' ?>>
                                        Female
                                    </option>
                                    <option value="Male" <?= $f['gender']==='Male'?'selected':'' ?>>
                                        Male
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Date of Birth</label>
                                <input type="date" name="dob"
                                       id="dob"
                                       max="<?= date('Y-m-d') ?>"
                                       value="<?= htmlspecialchars($f['dob']) ?>">
                                <div class="form-help">Age: <span id="cattleAge">-</span></div>
                            </div>
                            <div class="form-group">
                                <label>Weight (kg)</label>
                                <input type="number" name="weight_kg"
                                       step="0.01" min="0"
                                       placeholder="e.g. 380.50"
                                       value="<?= htmlspecialchars($f['weight_kg']) ?>">
                            </div>
                        </div>

                        <div style="display:flex;gap:10px;margin-top:6px;">
                            <button type="submit" class="btn btn-primary">
                                <?= $is_edit ? 'Save Changes' : 'Register Cattle' ?>
                            </button>
                            <a href="<?= htmlspecialchars(route_url('farmer/my_cattle')) ?>"
                               class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function cattleAgeLabel(dobValue) {
    if (!dobValue) return '-';

    var birthDate = new Date(dobValue + 'T00:00:00');
    var today = new Date();
    today.setHours(0, 0, 0, 0);

    if (Number.isNaN(birthDate.getTime()) || birthDate > today) return '-';

    var years = today.getFullYear() - birthDate.getFullYear();
    var months = today.getMonth() - birthDate.getMonth();
    var days = today.getDate() - birthDate.getDate();

    if (days < 0) months -= 1;
    if (months < 0) {
        years -= 1;
        months += 12;
    }

    if (years > 0) {
        return years + ' yr' + (years === 1 ? '' : 's') +
            (months > 0 ? ' ' + months + ' mo' + (months === 1 ? '' : 's') : '');
    }

    if (months > 0) {
        return months + ' mo' + (months === 1 ? '' : 's');
    }

    return '< 1 mo';
}

var dobInput = document.getElementById('dob');
var ageOutput = document.getElementById('cattleAge');

function updateCattleAge() {
    ageOutput.textContent = cattleAgeLabel(dobInput.value);
}

dobInput.addEventListener('input', updateCattleAge);
updateCattleAge();
</script>
</body>
</html>
<?php $conn->close(); ?>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/doctor_assignment.php';
require_role('admin');

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_assignment_id'])) {
    $assignment_id = (int) ($_POST['delete_assignment_id'] ?? 0);

    if ($assignment_id > 0) {
        $delete = $conn->prepare("DELETE FROM doctor_area_assignments WHERE assignment_id = ?");
        $delete->bind_param('i', $assignment_id);
        if ($delete->execute()) {
            $success = 'Area-doctor assignment removed.';
        } else {
            $error = 'Failed to remove assignment.';
        }
        $delete->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_assignment'])) {
    $district = trim($_POST['district'] ?? '');
    $taluk = trim($_POST['taluk'] ?? '');
    $vet_id = (int) ($_POST['vet_id'] ?? 0);
    $district_normalized = normalize_area_name($district);
    $taluk_normalized = normalize_area_name($taluk);

    if ($district === '') {
        $error = 'District is required.';
    } elseif ($vet_id <= 0) {
        $error = 'Please select a doctor.';
    } else {
        $vet_check = $conn->prepare(
            "SELECT user_id
             FROM users
             WHERE user_id = ? AND role = 'vet'"
        );
        $vet_check->bind_param('i', $vet_id);
        $vet_check->execute();
        $vet_check->store_result();

        if ($vet_check->num_rows === 0) {
            $error = 'Selected doctor was not found.';
        } else {
            $existing = $conn->prepare(
                "SELECT assignment_id
                 FROM doctor_area_assignments
                 WHERE district_normalized = ? AND taluk_normalized = ?"
            );
            $existing->bind_param('ss', $district_normalized, $taluk_normalized);
            $existing->execute();
            $existing_row = $existing->get_result()->fetch_assoc();
            $existing->close();

            if ($existing_row) {
                $assignment_id = (int) $existing_row['assignment_id'];
                $update = $conn->prepare(
                    "UPDATE doctor_area_assignments
                     SET district = ?, taluk = ?, vet_id = ?
                     WHERE assignment_id = ?"
                );
                $update->bind_param('ssii', $district, $taluk, $vet_id, $assignment_id);
                if ($update->execute()) {
                    $success = 'Area-doctor assignment updated.';
                } else {
                    $error = 'Failed to update assignment.';
                }
                $update->close();
            } else {
                $insert = $conn->prepare(
                    "INSERT INTO doctor_area_assignments
                        (district, taluk, district_normalized, taluk_normalized, vet_id)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $insert->bind_param('ssssi', $district, $taluk, $district_normalized, $taluk_normalized, $vet_id);
                if ($insert->execute()) {
                    $success = 'Area-doctor assignment created.';
                } else {
                    $error = 'Failed to create assignment.';
                }
                $insert->close();
            }
        }

        $vet_check->close();
    }
}

$vets = $conn->query(
    "SELECT u.user_id AS vet_id, u.name, d.clinic_name
     FROM users u
     LEFT JOIN doctors d ON d.user_id = u.user_id
     WHERE u.role = 'vet'
     ORDER BY name"
);

$assignments = $conn->query(
    "SELECT daa.assignment_id,
            daa.district,
            daa.taluk,
            daa.updated_at,
            u.name AS vet_name,
            d.clinic_name,
            CASE
                WHEN daa.taluk_normalized <> '' THEN (
                    SELECT COUNT(*)
                    FROM farmers f
                    WHERE LOWER(TRIM(f.district)) COLLATE utf8mb4_unicode_ci = daa.district_normalized
                      AND LOWER(TRIM(f.taluk)) COLLATE utf8mb4_unicode_ci = daa.taluk_normalized
                )
                ELSE (
                    SELECT COUNT(*)
                    FROM farmers f
                    WHERE LOWER(TRIM(f.district)) COLLATE utf8mb4_unicode_ci = daa.district_normalized
                )
            END AS owner_count
     FROM doctor_area_assignments daa
     JOIN users u ON daa.vet_id = u.user_id
     LEFT JOIN doctors d ON d.user_id = u.user_id
     WHERE u.role = 'vet'
     ORDER BY daa.district, daa.taluk, u.name"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Area Doctors - CattleCare Admin</title>
    <link rel="stylesheet" href="/cattlev2/css/admin.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>Area Doctors</h1>
        </div>
        <div class="page-content">
            <?php if ($success): ?>
                <div class="alert alert-success"><?= h($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= h($error) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h3>Assign One Doctor Per District or Taluk</h3>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        Leave taluk empty to make the selected doctor the default for the whole district. Taluk-specific assignments override the district default.
                    </div>
                    <form method="post">
                        <div class="form-row-2">
                            <div class="form-group">
                                <label>District *</label>
                                <input type="text" name="district" placeholder="Example: Mysuru" required>
                            </div>
                            <div class="form-group">
                                <label>Taluk</label>
                                <input type="text" name="taluk" placeholder="Example: Hunsur">
                            </div>
                        </div>
                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Doctor *</label>
                                <select name="vet_id" required>
                                    <option value="">-- Select doctor --</option>
                                    <?php while ($vet = $vets->fetch_assoc()): ?>
                                        <option value="<?= (int) $vet['vet_id'] ?>">
                                            Dr. <?= h($vet['name']) ?><?= $vet['clinic_name'] ? ' - ' . h($vet['clinic_name']) : '' ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Policy</label>
                                <input type="text" value="One area maps to one doctor" disabled>
                            </div>
                        </div>
                        <button type="submit" name="save_assignment" value="1" class="btn btn-primary">Save Assignment</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Current Area Mapping</h3>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>District</th>
                                <th>Taluk</th>
                                <th>Doctor</th>
                                <th>Owners Covered</th>
                                <th>Updated</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($assignments->num_rows === 0): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <div class="empty-icon">MAP</div>
                                        <p>No area-doctor assignments yet.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $i = 1; while ($row = $assignments->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><strong><?= h($row['district']) ?></strong></td>
                                    <td>
                                        <?php if ($row['taluk'] !== ''): ?>
                                            <?= h($row['taluk']) ?>
                                        <?php else: ?>
                                            <span class="badge badge-active">District Default</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        Dr. <?= h($row['vet_name']) ?>
                                        <?php if (!empty($row['clinic_name'])): ?>
                                            <br><small><?= h($row['clinic_name']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= (int) $row['owner_count'] ?></td>
                                    <td><?= h(date('d M Y', strtotime($row['updated_at']))) ?></td>
                                    <td>
                                        <form method="post" onsubmit="return confirm('Remove this area-doctor assignment?')">
                                            <input type="hidden" name="delete_assignment_id" value="<?= (int) $row['assignment_id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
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
</body>
</html>
<?php $conn->close(); ?>

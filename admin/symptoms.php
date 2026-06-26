<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_symptom'])) {
    $name = trim($_POST['symptom_name'] ?? '');

    if ($name === '') {
        $error = 'Symptom name is required.';
    } else {
        $chk = $conn->prepare("SELECT symptom_id FROM symptoms WHERE symptom_name = ?");
        $chk->bind_param('s', $name);
        $chk->execute();
        $chk->store_result();

        if ($chk->num_rows > 0) {
            $error = 'This symptom already exists.';
        } else {
            $stmt = $conn->prepare("INSERT INTO symptoms (symptom_name) VALUES (?)");
            $stmt->bind_param('s', $name);
            if ($stmt->execute()) {
                $success = "Symptom '{$name}' added successfully.";
            } else {
                $error = 'Failed to add symptom.';
            }
            $stmt->close();
        }

        $chk->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_symptom'])) {
    $id = (int) ($_POST['delete_symptom'] ?? 0);

    $chk = $conn->prepare("SELECT request_id FROM request_symptoms WHERE symptom_id = ? LIMIT 1");
    $chk->bind_param('i', $id);
    $chk->execute();
    $chk->store_result();

    if ($chk->num_rows > 0) {
        $error = 'Cannot delete this symptom because it is linked to request records.';
    } else {
        $stmt = $conn->prepare("DELETE FROM symptoms WHERE symptom_id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $success = 'Symptom deleted.';
    }

    $chk->close();
}

$symptoms = $conn->query(
    "SELECT s.symptom_id, s.symptom_name,
            COUNT(rs.request_id) AS usage_count
     FROM symptoms s
     LEFT JOIN request_symptoms rs ON s.symptom_id = rs.symptom_id
     GROUP BY s.symptom_id, s.symptom_name
     ORDER BY s.symptom_name ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Symptoms - CattleCare Admin</title>
    <link rel="stylesheet" href="/cattlev2/css/admin.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
    <div class="main">
        <div class="topbar">
            <h1>Symptoms Master List</h1>
            <div class="tb-right">
                <button class="btn btn-primary btn-sm" onclick="openModal('addSymptomModal')">
                    Add Symptom
                </button>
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
                    <h3>All Symptoms</h3>
                    <span style="font-size:.8rem;color:#8ab48e;">
                        <?= $symptoms->num_rows ?> symptoms registered
                    </span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Symptom Name</th>
                                <th>Used in Requests</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($symptoms->num_rows === 0): ?>
                            <tr><td colspan="4">
                                <div class="empty-state">
                                    <div class="empty-icon">SYM</div>
                                    <p>No symptoms added yet.</p>
                                </div>
                            </td></tr>
                        <?php else: ?>
                            <?php $i = 1; while ($row = $symptoms->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><strong><?= htmlspecialchars($row['symptom_name']) ?></strong></td>
                                    <td>
                                        <?php if ((int) $row['usage_count'] > 0): ?>
                                            <span class="badge badge-vet">
                                                <?= (int) $row['usage_count'] ?> request(s)
                                            </span>
                                        <?php else: ?>
                                            <span style="color:#b0c4b1;font-size:.8rem;">Not used</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ((int) $row['usage_count'] === 0): ?>
                                            <form method="post"
                                                  onsubmit="return confirm('Delete symptom: <?= htmlspecialchars(addslashes($row['symptom_name'])) ?>?')"
                                                  style="display:inline">
                                                <input type="hidden" name="delete_symptom" value="<?= (int) $row['symptom_id'] ?>">
                                                <button class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="font-size:.75rem;color:#b0c4b1;">In use</span>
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

<div class="modal-overlay" id="addSymptomModal">
    <div class="modal" style="max-width:380px">
        <div class="modal-header">
            <h3>Add Symptom</h3>
            <button class="modal-close" onclick="closeModal('addSymptomModal')">X</button>
        </div>
        <form method="post">
            <input type="hidden" name="add_symptom" value="1">
            <div class="form-group">
                <label>Symptom Name *</label>
                <input type="text" name="symptom_name" placeholder="e.g. Fever, Lameness, Bloating" required autofocus>
            </div>
            <div style="display:flex;gap:10px;margin-top:6px;">
                <button type="submit" class="btn btn-primary">Add Symptom</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('addSymptomModal')">Cancel</button>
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
<?php if ($error && isset($_POST['add_symptom'])): ?>
openModal('addSymptomModal');
<?php endif; ?>
</script>
</body>
</html>
<?php $conn->close(); ?>

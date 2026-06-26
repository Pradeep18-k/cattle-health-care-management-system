<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('vet');
$me = me();
$vet_id = $me['role_id'];
if (!$vet_id) { $vet_id = (int) $me['user_id']; $_SESSION['role_id'] = $vet_id; }
$diag = $conn->prepare("SELECT d.*,c.tag_number,c.name AS cname,u.name AS oname FROM diagnosis d JOIN cattle c ON d.cattle_id=c.cattle_id JOIN users u ON c.owner_id=u.user_id AND u.role='owner' WHERE d.vet_id=? ORDER BY d.diagnosis_date DESC");
$diag->bind_param("i",$vet_id); $diag->execute(); $res=$diag->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>My Diagnoses - Vet Portal</title><link rel="stylesheet" href="/cattlev2/css/vet.css"></head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_vet.php'; ?>
    <div class="main">
        <div class="topbar"><h1>My Diagnoses</h1></div>
        <div class="page-content">
            <div class="card">
                <div class="card-header"><h3>🩺 All Diagnoses I Filed</h3></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Date</th><th>Cattle</th><th>Owner</th><th>Disease</th><th>Charges</th></tr></thead>
                        <tbody>
                        <?php if($res->num_rows===0): ?>
                            <tr><td colspan="5"><div class="empty-state"><div class="empty-icon">🩺</div><p>No diagnoses yet.</p></div></td></tr>
                        <?php else: while($r=$res->fetch_assoc()): ?>
                            <tr>
                                <td><?=date('d M Y',strtotime($r['diagnosis_date']))?></td>
                                <td><strong><?=htmlspecialchars($r['tag_number'])?></strong><?=$r['cname']?'<br><small style="color:#8ab48e">'.htmlspecialchars($r['cname']).'</small>':''?></td>
                                <td><?=htmlspecialchars($r['oname'])?></td>
                                <td><?=htmlspecialchars($r['disease_name'])?></td>
                                <td>₹<?=number_format($r['diagnosis_charges'])?></td>
                            </tr>
                        <?php endwhile; endif; ?>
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

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('vet');
$cattle = $conn->query("SELECT c.cattle_id,c.tag_number,c.name,c.breed,c.gender,c.status,u.name AS owner FROM cattle c JOIN users u ON c.owner_id=u.user_id AND u.role='owner' ORDER BY FIELD(c.status,'Sick','Under Treatment','Healthy','Deceased')");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>All Cattle - Vet Portal</title><link rel="stylesheet" href="/cattlev2/css/vet.css"></head>
<body>
<div class="layout">
    <?php include __DIR__ . '/../includes/sidebar_vet.php'; ?>
    <div class="main">
        <div class="topbar"><h1>All Cattle</h1></div>
        <div class="page-content">
            <div class="card">
                <div class="card-header"><h3>🐄 Livestock Registry</h3></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>#</th><th>Tag</th><th>Name</th><th>Breed</th><th>Gender</th><th>Owner</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        <?php $i=1; while($c=$cattle->fetch_assoc()):
                            $cls=match($c['status']){'Healthy'=>'badge-resolved','Sick'=>'badge-visit','Under Treatment'=>'badge-treatment',default=>''}; ?>
                            <tr>
                                <td><?=$i++?></td>
                                <td><strong><?=htmlspecialchars($c['tag_number'])?></strong></td>
                                <td><?=htmlspecialchars($c['name']??'--')?></td>
                                <td><?=htmlspecialchars($c['breed']??'--')?></td>
                                <td><?=$c['gender']?></td>
                                <td><?=htmlspecialchars($c['owner'])?></td>
                                <td><span class="badge <?=$cls?>"><?=$c['status']?></span></td>
                                <td><a href="<?= htmlspecialchars(route_url('vet/pending_requests')) ?>" class="btn btn-secondary btn-sm">View Requests</a></td>
                            </tr>
                        <?php endwhile; ?>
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

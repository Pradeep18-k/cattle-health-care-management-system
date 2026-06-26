<?php
$cur = current_route();
$vet_id = $_SESSION['role_id'] ?? 0;

// Count pending requests assigned to this vet
$pending_count = 0;
if ($vet_id && isset($conn)) {
    $pc = $conn->prepare("SELECT COUNT(*) FROM diagnosis_requests WHERE vet_id=? AND status='Pending'");
    $pc->bind_param("i",$vet_id); $pc->execute(); $pc->bind_result($pending_count); $pc->fetch(); $pc->close();
}
?>
<aside class="sidebar">
    <div class="sb-logo">
        <div class="logo-icon">🩺</div>
        <div class="logo-text">
            <h2>CattleCare</h2>
            <span>Vet Portal</span>
        </div>
    </div>
    <div class="sb-user">
        <div class="u-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
        <div class="u-role">Veterinarian</div>
    </div>
    <nav class="sb-nav">
        <div class="nav-section">Overview</div>
        <a href="<?= htmlspecialchars(route_url('vet/dashboard')) ?>" class="<?= $cur==='vet/dashboard'?'active':'' ?>">
            <span class="nav-icon">📊</span> Dashboard
        </a>
        <div class="nav-section">Requests</div>
        <a href="<?= htmlspecialchars(route_url('vet/pending_requests')) ?>" class="<?= $cur==='vet/pending_requests'?'active':'' ?>">
            <span class="nav-icon">⏳</span> Pending Requests
            <?php if ($pending_count > 0): ?>
                <span class="nb"><?= $pending_count ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= htmlspecialchars(route_url('vet/vaccinations')) ?>"
           class="<?= $cur==='vet/vaccinations' ? 'active':'' ?>">
            <span class="nav-icon">💉</span> Vaccinations
        </a>
        <a href="<?= htmlspecialchars(route_url('vet/insurance')) ?>"
           class="<?= $cur==='vet/insurance' ? 'active':'' ?>">
            <span class="nav-icon">🛡️</span> Insurance
        </a>
        <a href="<?= htmlspecialchars(route_url('vet/payment_account')) ?>"
           class="<?= $cur==='vet/payment_account' ? 'active':'' ?>">
            <span class="nav-icon">💳</span> Payments
        </a>
        <a href="<?= htmlspecialchars(route_url('vet/all_requests')) ?>" class="<?= $cur==='vet/all_requests'?'active':'' ?>">
            <span class="nav-icon">📋</span> All Requests
        </a>
        <div class="nav-section">Cattle</div>
        <a href="<?= htmlspecialchars(route_url('vet/cattle')) ?>" class="<?= $cur==='vet/cattle'?'active':'' ?>">
            <span class="nav-icon">🐄</span> All Cattle
        </a>
    </nav>
    <div class="sb-footer">
        <a href="<?= htmlspecialchars(route_url('logout')) ?>">🚪 Sign Out</a>
    </div>
</aside>

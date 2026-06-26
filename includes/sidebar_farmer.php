<?php
$cur = current_route();
?>
<aside class="sidebar">
    <div class="sb-logo">
        <div class="logo-icon">🐄</div>
        <div class="logo-text"><h2>CattleCare</h2><span>Farmer Portal</span></div>
    </div>
    <div class="sb-user">
        <div class="u-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
        <div class="u-role">Farmer / Owner</div>
    </div>
    <nav class="sb-nav">
        <div class="nav-section">Overview</div>
        <a href="<?= htmlspecialchars(route_url('farmer/dashboard')) ?>" class="<?= $cur==='farmer/dashboard'?'active':'' ?>">
            <span class="nav-icon">📊</span> Dashboard
        </a>

        <div class="nav-section">My Herd</div>
        <a href="<?= htmlspecialchars(route_url('farmer/my_cattle')) ?>" class="<?= $cur==='farmer/my_cattle'?'active':'' ?>">
            <span class="nav-icon">🐄</span> My Cattle
        </a>
        <a href="<?= htmlspecialchars(route_url('farmer/add_cattle')) ?>" class="<?= $cur==='farmer/add_cattle'?'active':'' ?>">
            <span class="nav-icon">➕</span> Add Cattle
        </a>

        <div class="nav-section">Health</div>
        <a href="<?= htmlspecialchars(route_url('farmer/report_symptoms')) ?>" class="<?= $cur==='farmer/report_symptoms'?'active':'' ?>">
            <span class="nav-icon">🚨</span> Report Symptoms
        </a>
        <a href="<?= htmlspecialchars(route_url('farmer/my_requests')) ?>" class="<?= $cur==='farmer/my_requests'?'active':'' ?>">
            <span class="nav-icon">📋</span> My Requests
        </a>
        <a href="<?= htmlspecialchars(route_url('farmer/diagnosis')) ?>" class="<?= $cur==='farmer/diagnosis'?'active':'' ?>">
            <span class="nav-icon">🩺</span> Diagnosis History
        </a>
        <a href="<?= htmlspecialchars(route_url('farmer/payments')) ?>" class="<?= in_array($cur, ['farmer/payments','farmer/pay_invoice'], true)?'active':'' ?>">
            <span class="nav-icon">💳</span> Payments
        </a>
        <a href="<?= htmlspecialchars(route_url('farmer/vaccinations')) ?>" class="<?= $cur==='farmer/vaccinations'?'active':'' ?>">
            <span class="nav-icon">💉</span> Vaccinations
        </a>
        <a href="<?= htmlspecialchars(route_url('farmer/insurance')) ?>" class="<?= $cur==='farmer/insurance'?'active':'' ?>">
            <span class="nav-icon">🛡️</span> Insurance
        </a>

        <div class="nav-section">Updates</div>
        <a href="<?= htmlspecialchars(route_url('farmer/circulars')) ?>" class="<?= $cur==='farmer/circulars'?'active':'' ?>">
            <span class="nav-icon">📢</span> Circulars
        </a>
    </nav>
    <div class="sb-footer">
        <a href="<?= htmlspecialchars(route_url('logout')) ?>">🚪 Sign Out</a>
    </div>
</aside>

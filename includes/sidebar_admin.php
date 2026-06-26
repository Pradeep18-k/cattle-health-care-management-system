<?php
$cur = current_route();
$pending_registration_count = 0;

if (isset($conn)) {
    require_once __DIR__ . '/user_approval.php';
    ensure_user_approval_schema($conn);

    $pending_query = $conn->query(
        "SELECT COUNT(*)
         FROM users
         WHERE role IN ('vet', 'owner') AND approval_status = 'pending'"
    );

    if ($pending_query instanceof mysqli_result) {
        $pending_registration_count = (int) ($pending_query->fetch_row()[0] ?? 0);
        $pending_query->close();
    }
}
?>
<aside class="sidebar">
    <div class="sb-logo">
        <div class="logo-icon">CC</div>
        <div class="logo-text">
            <h2>CattleCare</h2>
            <span>Admin Panel</span>
        </div>
    </div>

    <div class="sb-user">
        <div class="u-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
        <div class="u-role">Administrator</div>
    </div>

    <nav class="sb-nav">
        <div class="nav-section">Overview</div>
        <a href="<?= htmlspecialchars(route_url('admin/dashboard')) ?>"
           class="<?= $cur === 'admin/dashboard' ? 'active' : '' ?>">
            <span class="nav-icon">DB</span>
            <span class="nav-label">Dashboard</span>
        </a>

        <div class="nav-section">Management</div>
        <a href="<?= htmlspecialchars(route_url('admin/users')) ?>"
           class="<?= $cur === 'admin/users' ? 'active' : '' ?>">
            <span class="nav-icon">US</span>
            <span class="nav-label">Users</span>
            <?php if ($pending_registration_count > 0): ?>
                <span class="nb"><?= $pending_registration_count ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= htmlspecialchars(route_url('admin/doctor_assignments')) ?>"
           class="<?= $cur === 'admin/doctor_assignments' ? 'active' : '' ?>">
            <span class="nav-icon">AD</span>
            <span class="nav-label">Area Doctors</span>
        </a>
        <a href="<?= htmlspecialchars(route_url('admin/diagnosis')) ?>"
           class="<?= $cur === 'admin/diagnosis' ? 'active' : '' ?>">
            <span class="nav-icon">DX</span>
            <span class="nav-label">Diagnosis &amp; Treatment</span>
        </a>
        <a href="<?= htmlspecialchars(route_url('admin/vaccinations')) ?>"
           class="<?= $cur === 'admin/vaccinations' ? 'active' : '' ?>">
            <span class="nav-icon">VC</span>
            <span class="nav-label">Vaccinations</span>
        </a>
        <a href="<?= htmlspecialchars(route_url('admin/symptoms')) ?>"
           class="<?= $cur === 'admin/symptoms' ? 'active' : '' ?>">
            <span class="nav-icon">SY</span>
            <span class="nav-label">Symptoms</span>
        </a>

        <div class="nav-section">Communication</div>
        <a href="<?= htmlspecialchars(route_url('admin/circulars')) ?>"
           class="<?= $cur === 'admin/circulars' ? 'active' : '' ?>">
            <span class="nav-icon">CR</span>
            <span class="nav-label">Circulars</span>
        </a>
    </nav>

    <div class="sb-footer">
        <a href="<?= htmlspecialchars(route_url('logout')) ?>">Sign Out</a>
    </div>
</aside>

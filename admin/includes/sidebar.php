<?php
$menu = [
    'dashboard'   => ['index.php', 'fa-table-cells-large', 'Dashboard', false],
    'computers'   => ['computers.php', 'fa-desktop', 'Computer Management', false],
    'labs'        => ['labs.php', 'fa-flask', 'Lab Management', false],
    'reports'     => ['fault-reports.php', 'fa-shield-halved', 'Fault Reports', true],
    'maintenance' => ['maintenance.php', 'fa-screwdriver-wrench', 'Maintenance', false],
    'users'       => ['users.php', 'fa-user-group', 'User Management', false],
    'analytics'     => ['analytics.php', 'fa-chart-column', 'Reports & Analytics', false],
    'notifications' => ['notifications.php', 'fa-bullhorn', 'Announcements', false],
    'settings'      => ['settings.php', 'fa-gear', 'Settings', false],
];
?>
<aside class="admin-sidebar" id="adminSidebar">

    <div class="admin-brand">
        <div class="admin-brand-emblem">
            <i class="fa-solid fa-graduation-cap"></i>
        </div>
        <div class="admin-brand-text">Mahendra Multiple Campus</div>
    </div>

    <nav class="admin-nav">
        <?php foreach ($menu as $key => $item): ?>
            <a href="<?= $base . $item[0] ?>" class="admin-nav-item <?= $activePage === $key ? 'active' : '' ?>">
                <i class="fa-solid <?= $item[1] ?>"></i>
                <span><?= $item[2] ?></span>
                <?php if ($item[3] && $pendingReports > 0): ?>
                    <span class="admin-nav-badge"><?= $pendingReports ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>

        <div class="admin-nav-divider"></div>
        <a href="<?= $base ?>logout.php" class="admin-nav-item admin-nav-logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>
    </nav>

    <div class="sidebar-system-note">
        <p class="sidebar-note-title">Mahendra Multiple Campus</p>
        <p>Computer Lab System</p>
    </div>

</aside>

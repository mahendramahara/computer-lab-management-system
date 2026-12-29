<?php
require_once __DIR__ . '/includes/auth.php';

$base       = '';
$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

require_once __DIR__ . '/includes/header.php';

$statusLabels = [
    'pending'      => 'Pending',
    'under_review' => 'Under Review',
    'in_progress'  => 'In Progress',
    'resolved'     => 'Resolved',
    'rejected'     => 'Rejected',
];

$statusBadges = [
    'pending'      => 'warning',
    'under_review' => 'purple',
    'in_progress'  => 'primary',
    'resolved'     => 'success',
    'rejected'     => 'danger',
];

function timeAgo(string $date): string {
    $diff = time() - strtotime($date);
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hr ago';
    return floor($diff / 86400) . 'd ago';
}

$counts     = ['available' => 0, 'in_use' => 0, 'under_maintenance' => 0, 'out_of_service' => 0];
$labs       = [];
$faults     = [];
$records    = [];
$activities = [];

try {
    foreach ($conn->query("SELECT status, COUNT(*) AS total FROM computers GROUP BY status") as $row) {
        $counts[$row['status']] = (int) $row['total'];
    }

    $labs = $conn->query("SELECT * FROM v_lab_availability ORDER BY lab_name")->fetch_all(MYSQLI_ASSOC);

    $faults = $conn->query(
        "SELECT r.id, r.issue_title, r.status, r.reported_at, c.computer_code, u.name
         FROM fault_reports r
         JOIN computers c ON c.id = r.computer_id
         JOIN users u ON u.id = r.user_id
         ORDER BY r.reported_at DESC
         LIMIT 5"
    )->fetch_all(MYSQLI_ASSOC);

    $records = $conn->query(
        "SELECT m.id, m.component, m.maintenance_type, m.maintenance_date, m.repair_description,
                c.computer_code, t.name AS technician
         FROM maintenance_records m
         JOIN computers c ON c.id = m.computer_id
         LEFT JOIN users t ON t.id = m.technician_id
         ORDER BY m.maintenance_date DESC, m.id DESC
         LIMIT 5"
    )->fetch_all(MYSQLI_ASSOC);

    $activities = $conn->query(
        "SELECT h.status, h.note, h.created_at, u.name, c.computer_code
         FROM report_status_history h
         JOIN fault_reports r ON r.id = h.fault_report_id
         JOIN computers c ON c.id = r.computer_id
         LEFT JOIN users u ON u.id = h.changed_by
         ORDER BY h.created_at DESC
         LIMIT 5"
    )->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) {
    // Keep empty defaults if any table query fails
}

$totalComputers  = array_sum($counts);
$pctAvailable    = $totalComputers > 0 ? round(($counts['available'] / $totalComputers) * 100) : 0;
$pctMaintenance  = $totalComputers > 0 ? round(($counts['under_maintenance'] / $totalComputers) * 100) : 0;
$pctOutOfService = $totalComputers > 0 ? max(0, 100 - $pctAvailable - $pctMaintenance) : 0;

$stopGreen  = $pctAvailable;
$stopOrange = $stopGreen + $pctMaintenance;
$donutGrad  = $totalComputers > 0
    ? "var(--success) 0% {$stopGreen}%, var(--warning) {$stopGreen}% {$stopOrange}%, var(--danger) {$stopOrange}% 100%"
    : "var(--border) 0% 100%";
?>

<section class="admin-welcome-banner">
    <div class="banner-content">
        <h2>Welcome Back, <?= htmlspecialchars($adminName) ?></h2>
        <p>Overview of campus computer labs, fault reports, and maintenance.</p>
    </div>
</section>

<section class="stat-cards-grid">
    <div class="stat-card">
        <div class="stat-card-main">
            <div class="stat-icon-box stat-icon-primary"><i class="fa-solid fa-desktop"></i></div>
            <div>
                <span class="stat-label">Total Computers</span>
                <strong class="stat-number"><?= $totalComputers ?></strong>
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-main">
            <div class="stat-icon-box stat-icon-success"><i class="fa-solid fa-circle-check"></i></div>
            <div>
                <span class="stat-label">Available</span>
                <strong class="stat-number"><?= $counts['available'] ?></strong>
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-main">
            <div class="stat-icon-box stat-icon-warning"><i class="fa-solid fa-screwdriver-wrench"></i></div>
            <div>
                <span class="stat-label">Under Maintenance</span>
                <strong class="stat-number"><?= $counts['under_maintenance'] ?></strong>
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-main">
            <div class="stat-icon-box stat-icon-danger"><i class="fa-solid fa-circle-exclamation"></i></div>
            <div>
                <span class="stat-label">Out of Service</span>
                <strong class="stat-number"><?= $counts['out_of_service'] ?></strong>
            </div>
        </div>
    </div>
</section>

<section class="dashboard-row-middle">
    <div class="dashboard-card">
        <div class="card-header-flex">
            <div class="card-title-group">
                <i class="fa-solid fa-chart-pie card-title-icon"></i>
                <span class="card-title-text">Computer Status Overview</span>
            </div>
            <a href="computers.php" class="card-link-action">Manage Computers</a>
        </div>

        <div class="donut-chart-layout">
            <div class="donut-chart-graphic" style="background: conic-gradient(<?= $donutGrad ?>)">
                <div class="donut-center-circle">
                    <strong><?= $totalComputers ?></strong>
                    <small>Total</small>
                </div>
            </div>

            <ul class="donut-legend-list">
                <li>
                    <span class="legend-dot dot-success"></span>
                    <span>Available</span>
                    <span class="legend-val"><?= $counts['available'] ?> (<?= $pctAvailable ?>%)</span>
                </li>
                <li>
                    <span class="legend-dot dot-warning"></span>
                    <span>Under Maintenance</span>
                    <span class="legend-val"><?= $counts['under_maintenance'] ?> (<?= $pctMaintenance ?>%)</span>
                </li>
                <li>
                    <span class="legend-dot dot-danger"></span>
                    <span>Out of Service</span>
                    <span class="legend-val"><?= $counts['out_of_service'] ?> (<?= $pctOutOfService ?>%)</span>
                </li>
            </ul>
        </div>
    </div>

    <div class="quick-actions-card">
        <div class="card-header-flex">
            <div class="card-title-group">
                <i class="fa-solid fa-bolt card-title-icon"></i>
                <span class="card-title-text">Quick Actions</span>
            </div>
        </div>
        <div class="quick-btn-group">
            <a href="computers.php" class="quick-action-btn">
                <i class="fa-solid fa-plus"></i> Manage Computers
            </a>
            <a href="maintenance.php" class="quick-action-btn">
                <i class="fa-solid fa-screwdriver-wrench"></i> Log Maintenance
            </a>
            <a href="fault-reports.php" class="quick-action-btn">
                <i class="fa-solid fa-clipboard-list"></i> Review Fault Reports
            </a>
            <a href="notifications.php" class="quick-action-btn">
                <i class="fa-solid fa-bullhorn"></i> Post Announcement
            </a>
        </div>
    </div>
</section>

<section class="dashboard-row-tables">
    <div class="dashboard-card">
        <div class="card-header-flex">
            <div class="card-title-group">
                <i class="fa-solid fa-bullhorn card-title-icon"></i>
                <span class="card-title-text">Recent Fault Reports</span>
            </div>
            <a href="fault-reports.php" class="card-link-action">View All</a>
        </div>

        <div class="table-wrapper">
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Computer</th>
                        <th>Issue</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($faults)): ?>
                        <tr><td colspan="5" class="empty-cell">No fault reports logged yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($faults as $fault): ?>
                        <?php
                        $st = $fault['status'];
                        $badgeClass = $statusBadges[$st] ?? 'primary';
                        $label      = $statusLabels[$st] ?? ucfirst($st);
                        ?>
                        <tr>
                            <td><strong>#FR-<?= str_pad($fault['id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                            <td><?= htmlspecialchars($fault['computer_code']) ?></td>
                            <td><span class="truncate-cell" title="<?= htmlspecialchars($fault['issue_title']) ?>"><?= htmlspecialchars($fault['issue_title']) ?></span></td>
                            <td><span class="badge badge-<?= $badgeClass ?>"><?= $label ?></span></td>
                            <td class="text-muted"><?= date('M d, Y', strtotime($fault['reported_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="dashboard-card">
        <div class="card-header-flex">
            <div class="card-title-group">
                <i class="fa-solid fa-screwdriver-wrench card-title-icon"></i>
                <span class="card-title-text">Maintenance Records</span>
            </div>
            <a href="maintenance.php" class="card-link-action">View All</a>
        </div>

        <div class="table-wrapper">
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Computer</th>
                        <th>Action</th>
                        <th>Technician</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr><td colspan="5" class="empty-cell">No maintenance records logged yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($records as $rec): ?>
                        <?php
                        $actionText = !empty($rec['repair_description'])
                            ? $rec['repair_description']
                            : ucfirst($rec['component'] ?? 'System') . ' ' . ucfirst($rec['maintenance_type'] ?? 'Repair');
                        ?>
                        <tr>
                            <td><strong>#MN-<?= str_pad($rec['id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
                            <td><?= htmlspecialchars($rec['computer_code']) ?></td>
                            <td><span class="truncate-cell" title="<?= htmlspecialchars($actionText) ?>"><?= htmlspecialchars($actionText) ?></span></td>
                            <td><?= htmlspecialchars($rec['technician'] ?: 'Unassigned') ?></td>
                            <td class="text-muted"><?= date('M d, Y', strtotime($rec['maintenance_date'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="dashboard-row-bottom">
    <div class="dashboard-card">
        <div class="card-header-flex">
            <div class="card-title-group">
                <i class="fa-solid fa-building card-title-icon"></i>
                <span class="card-title-text">Lab Availability</span>
            </div>
            <a href="labs.php" class="card-link-action">View Labs</a>
        </div>

        <div class="lab-dist-grid">
            <?php if (empty($labs)): ?>
                <p class="empty-text">No labs found.</p>
            <?php endif; ?>
            <?php foreach ($labs as $idx => $lab): ?>
                <?php
                $tot = (int) $lab['total_computers'];
                $avl = (int) $lab['available_computers'];
                $pct = $tot > 0 ? round(($avl / $tot) * 100) : 0;
                $barClass = ($idx === 0) ? 'bar-green' : 'bar-blue';
                ?>
                <div class="lab-dist-item">
                    <div class="lab-dist-head">
                        <i class="fa-solid fa-desktop lab-item-icon"></i>
                        <div class="lab-item-meta">
                            <strong><?= htmlspecialchars($lab['lab_name']) ?></strong>
                            <span><?= $tot ?> Total</span>
                        </div>
                    </div>
                    <div class="lab-available-label"><?= $avl ?> Available</div>
                    <div class="lab-progress-bar">
                        <span class="progress-fill <?= $barClass ?>" style="width: <?= $pct ?>%;"></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="dashboard-card">
        <div class="card-header-flex">
            <div class="card-title-group">
                <i class="fa-solid fa-clock-rotate-left card-title-icon"></i>
                <span class="card-title-text">Recent Activity</span>
            </div>
            <a href="fault-reports.php" class="card-link-action">View All</a>
        </div>

        <ul class="activity-feed-list">
            <?php if (empty($activities)): ?>
                <li class="empty-text">No recent activity recorded.</li>
            <?php endif; ?>
            <?php foreach ($activities as $act): ?>
                <?php
                $dotClass = match ($act['status']) {
                    'resolved' => 'dot-blue',
                    'rejected' => 'dot-red',
                    default    => 'dot-orange',
                };
                $actor = $act['name'] ?: 'System';
                $label = $statusLabels[$act['status']] ?? ucfirst($act['status']);
                ?>
                <li class="activity-feed-item">
                    <span class="activity-dot <?= $dotClass ?>"></span>
                    <p class="activity-text">
                        <strong><?= htmlspecialchars($actor) ?></strong> marked
                        <strong><?= htmlspecialchars($act['computer_code']) ?></strong>
                        as <?= htmlspecialchars($label) ?>
                    </p>
                    <small class="activity-time"><?= timeAgo($act['created_at']) ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="dashboard-card">
        <div class="bca-card-media">
            <img src="assets/images/lab-operations-banner.jpg" alt="Computer Lab" class="bca-card-img" loading="lazy">
        </div>
        <div class="bca-project-meta">
            <span>Mahendra Multiple Campus</span>
            <span>BCA 2024 Batch</span>
        </div>
        <h4 class="bca-project-title">Computer Lab Project</h4>
        <p class="bca-project-desc">Tracks campus computers, student fault reports, lab availability, and maintenance history.</p>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

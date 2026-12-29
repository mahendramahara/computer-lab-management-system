<?php
require_once __DIR__ . '/includes/auth.php';

$base       = '';
$pageTitle  = 'Reports & Analytics';
$activePage = 'analytics';

require_once __DIR__ . '/includes/header.php';

$statusLabels = [
    'pending'      => 'Pending',
    'under_review' => 'Under Review',
    'in_progress'  => 'In Progress',
    'resolved'     => 'Resolved',
    'rejected'     => 'Rejected',
];

$totalReports  = 0;
$statusCounts  = ['pending' => 0, 'under_review' => 0, 'in_progress' => 0, 'resolved' => 0, 'rejected' => 0];
$topComponents = [];
$labStats      = [];

try {
    foreach ($conn->query("SELECT status, COUNT(*) AS cnt FROM fault_reports GROUP BY status") as $row) {
        if (isset($statusCounts[$row['status']])) {
            $statusCounts[$row['status']] = (int) $row['cnt'];
        }
    }
    $totalReports = array_sum($statusCounts);

    $topComponents = $conn->query(
        "SELECT component, COUNT(*) AS cnt
         FROM fault_reports
         GROUP BY component
         ORDER BY cnt DESC
         LIMIT 4"
    )->fetch_all(MYSQLI_ASSOC);

    $labStats = $conn->query(
        "SELECT l.lab_name,
                COUNT(c.id) AS real_total,
                COALESCE(SUM(c.status = 'available'), 0) AS available_count,
                COALESCE(SUM(c.status = 'under_maintenance'), 0) AS maint_count
         FROM labs l
         LEFT JOIN computers c ON c.lab_id = l.id
         GROUP BY l.id
         ORDER BY l.lab_name"
    )->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) {
    // Keep empty defaults if query fails
}

// Build conic gradient stops for Top Issues donut from real rows
$palette = ['var(--primary)', 'var(--info)', 'var(--warning)', 'var(--danger)'];
$stops   = [];
$cursor  = 0;
if ($totalReports > 0 && !empty($topComponents)) {
    foreach ($topComponents as $i => $row) {
        $pct  = round(($row['cnt'] / $totalReports) * 100);
        $next = ($i === count($topComponents) - 1) ? 100 : min(100, $cursor + $pct);
        $stops[] = $palette[$i % count($palette)] . " {$cursor}% {$next}%";
        $cursor = $next;
    }
}
$issueGrad = !empty($stops) ? implode(', ', $stops) : 'var(--border) 0% 100%';
?>

<div class="computers-head">
    <div>
        <h2>Reports & Analytics</h2>
        <small><a href="index.php">Dashboard</a> &gt; Reports</small>
    </div>
    <button type="button" class="btn btn-light" onclick="window.print()">
        <i class="fa-solid fa-print"></i> Print Report
    </button>
</div>

<div class="dashboard-row-tables">
    <!-- Reports by Status (Real Counts) -->
    <div class="dashboard-card">
        <div class="card-header-flex">
            <span class="card-title-text">Fault Reports by Status</span>
            <small><?= $totalReports ?> total</small>
        </div>

        <ul class="donut-legend-list">
            <?php foreach ($statusLabels as $key => $label): ?>
                <?php
                $count = $statusCounts[$key];
                $pct   = $totalReports > 0 ? round(($count / $totalReports) * 100) : 0;
                $barClass = $key === 'resolved' ? 'bar-green' : 'bar-blue';
                ?>
                <li style="display: block;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                        <span><?= $label ?></span>
                        <strong><?= $count ?> (<?= $pct ?>%)</strong>
                    </div>
                    <div class="lab-progress-bar">
                        <span class="progress-fill <?= $barClass ?>" style="width: <?= $pct ?>%;"></span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- Top Reported Components (Real Counts) -->
    <div class="dashboard-card">
        <div class="card-header-flex">
            <span class="card-title-text">Top Reported Components</span>
        </div>

        <?php if (empty($topComponents)): ?>
            <p class="empty-text">No fault reports yet.</p>
        <?php else: ?>
            <div class="donut-chart-layout">
                <div class="donut-chart-graphic" style="background: conic-gradient(<?= $issueGrad ?>);">
                    <div class="donut-center-circle">
                        <strong><?= $totalReports ?></strong>
                        <small>Reports</small>
                    </div>
                </div>

                <ul class="donut-legend-list">
                    <?php foreach ($topComponents as $i => $row): ?>
                        <?php $pct = $totalReports > 0 ? round(($row['cnt'] / $totalReports) * 100) : 0; ?>
                        <li>
                            <span class="legend-dot" style="background: <?= $palette[$i % count($palette)] ?>;"></span>
                            <span><?= ucfirst(htmlspecialchars($row['component'])) ?></span>
                            <span class="legend-val"><?= (int) $row['cnt'] ?> (<?= $pct ?>%)</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Lab Utilization Table -->
<div class="card">
    <div class="card-title">
        <span><i class="fa-solid fa-building"></i> Lab Utilization & Health</span>
    </div>
    <div class="table-wrap">
        <table class="dashboard-table">
            <thead>
                <tr>
                    <th>Laboratory</th>
                    <th class="text-center">Total PCs</th>
                    <th class="text-center">Available</th>
                    <th class="text-center">Maintenance</th>
                    <th style="width: 190px;">Operational Rate</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($labStats)): ?>
                    <tr><td colspan="5" class="empty-cell">No labs found.</td></tr>
                <?php endif; ?>
                <?php foreach ($labStats as $l): ?>
                    <?php
                    $tot = max(1, (int) $l['real_total']);
                    $avl = (int) $l['available_count'];
                    $pct = (int) $l['real_total'] > 0 ? round(($avl / $tot) * 100) : 0;
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($l['lab_name']) ?></strong></td>
                        <td class="text-center"><strong><?= (int) $l['real_total'] ?></strong></td>
                        <td class="text-center text-success"><strong><?= $avl ?></strong></td>
                        <td class="text-center text-warning"><?= (int) $l['maint_count'] ?></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <div class="lab-progress-bar" style="flex: 1;">
                                    <span class="progress-fill bar-green" style="width: <?= $pct ?>%;"></span>
                                </div>
                                <strong><?= $pct ?>%</strong>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

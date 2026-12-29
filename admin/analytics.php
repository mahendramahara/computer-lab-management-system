<?php
require_once __DIR__ . '/includes/auth.php';

$base       = '';
$pageTitle  = 'Reports & Summary';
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
         ORDER BY cnt DESC"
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
?>

<div class="computers-head">
    <div>
        <h2>Reports & Summary</h2>
        <small><a href="index.php">Dashboard</a> &gt; Reports</small>
    </div>
    <button type="button" class="btn btn-light" onclick="window.print()">
        <i class="fa-solid fa-print"></i> Print Report
    </button>
</div>

<!-- Simple Stat Number Summary -->
<div class="stat-cards-grid stat-cards-3">
    <div class="stat-card">
        <div class="stat-card-main">
            <div class="stat-icon-box stat-icon-primary"><i class="fa-solid fa-clipboard-list"></i></div>
            <div>
                <span class="stat-label">Total Fault Reports</span>
                <strong class="stat-number"><?= $totalReports ?></strong>
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-main">
            <div class="stat-icon-box stat-icon-warning"><i class="fa-solid fa-hourglass-half"></i></div>
            <div>
                <span class="stat-label">Open Reports</span>
                <strong class="stat-number"><?= $statusCounts['pending'] + $statusCounts['under_review'] + $statusCounts['in_progress'] ?></strong>
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-main">
            <div class="stat-icon-box stat-icon-success"><i class="fa-solid fa-circle-check"></i></div>
            <div>
                <span class="stat-label">Resolved Reports</span>
                <strong class="stat-number"><?= $statusCounts['resolved'] ?></strong>
            </div>
        </div>
    </div>
</div>

<div class="dashboard-row-tables">
    <!-- Reports by Status (Numbers List) -->
    <div class="dashboard-card">
        <div class="card-header-flex">
            <span class="card-title-text">Fault Reports by Status</span>
            <small><?= $totalReports ?> total</small>
        </div>

        <ul class="summary-list">
            <?php foreach ($statusLabels as $key => $label): ?>
                <?php
                $count = $statusCounts[$key];
                $pct   = $totalReports > 0 ? round(($count / $totalReports) * 100) : 0;
                ?>
                <li class="summary-row">
                    <span><?= $label ?></span>
                    <span><strong><?= $count ?></strong> <small>(<?= $pct ?>%)</small></span>
                </li>
            <?php endforeach; ?>
            <li class="summary-row summary-total">
                <span>Total Reports</span>
                <span><strong><?= $totalReports ?></strong> <small>(<?= $totalReports > 0 ? 100 : 0 ?>%)</small></span>
            </li>
        </ul>
    </div>

    <!-- Reported Components (Same Row-wise Summary) -->
    <div class="dashboard-card">
        <div class="card-header-flex">
            <span class="card-title-text">Reported Components</span>
            <small><?= $totalReports ?> total</small>
        </div>

        <?php if (empty($topComponents)): ?>
            <p class="empty-text">No fault reports yet.</p>
        <?php else: ?>
            <ul class="summary-list">
                <?php foreach ($topComponents as $row): ?>
                    <?php $pct = $totalReports > 0 ? round(($row['cnt'] / $totalReports) * 100) : 0; ?>
                    <li class="summary-row">
                        <span><?= ucfirst(htmlspecialchars($row['component'])) ?></span>
                        <span><strong><?= (int) $row['cnt'] ?></strong> <small>(<?= $pct ?>%)</small></span>
                    </li>
                <?php endforeach; ?>
                <li class="summary-row summary-total">
                    <span>Total Reports</span>
                    <span><strong><?= $totalReports ?></strong> <small>(<?= $totalReports > 0 ? 100 : 0 ?>%)</small></span>
                </li>
            </ul>
        <?php endif; ?>
    </div>
</div>

<!-- Lab Utilization Table (Numbers Only) -->
<div class="card">
    <div class="card-title">
        <span><i class="fa-solid fa-building"></i> Lab Utilization Summary</span>
    </div>
    <div class="table-wrap">
        <table class="dashboard-table">
            <thead>
                <tr>
                    <th>Laboratory</th>
                    <th class="text-center">Total PCs</th>
                    <th class="text-center">Available</th>
                    <th class="text-center">Maintenance</th>
                    <th class="text-center">Available %</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($labStats)): ?>
                    <tr><td colspan="5" class="empty-cell">No labs found.</td></tr>
                <?php endif; ?>
                <?php foreach ($labStats as $l): ?>
                    <?php
                    $tot = (int) $l['real_total'];
                    $avl = (int) $l['available_count'];
                    $pct = $tot > 0 ? round(($avl / $tot) * 100) : 0;
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($l['lab_name']) ?></strong></td>
                        <td class="text-center"><strong><?= $tot ?></strong></td>
                        <td class="text-center text-success"><strong><?= $avl ?></strong></td>
                        <td class="text-center text-warning"><?= (int) $l['maint_count'] ?></td>
                        <td class="text-center"><strong><?= $pct ?>%</strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

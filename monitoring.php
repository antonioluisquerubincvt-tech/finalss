<?php
require_once 'core/auth.php';
requireRole(['environmental_officer', 'barangay_official', 'admin']);
require_once 'core/dbConfig.php';
require_once 'core/models.php';
$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');
$validDateRange = $startDate !== '' && $endDate !== ''
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)
    && checkdate((int) substr($startDate, 5, 2), (int) substr($startDate, 8, 2), (int) substr($startDate, 0, 4))
    && checkdate((int) substr($endDate, 5, 2), (int) substr($endDate, 8, 2), (int) substr($endDate, 0, 4))
    && $startDate <= $endDate;
$filterDates = $validDateRange ? [$startDate, $endDate] : [null, null];
$analytics = getAnalytics($pdo, $filterDates[0], $filterDates[1]);
$reports = getAllReports($pdo, $filterDates[0], $filterDates[1]);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Monitoring</title><link rel="stylesheet" href="styles.css"></head><body>
<?php require 'core/nav.php'; ?>
<main class="app-shell">
<section class="page-heading"><div><p class="eyebrow">Environmental records</p><h1>Monitoring and recurring concerns</h1></div></section>
<section class="panel"><h2>Filter monitoring period</h2>
<?php if (($startDate !== '' || $endDate !== '') && !$validDateRange): ?><p class="notice error">Choose a valid start and end date; the start date must not be later than the end date.</p><?php endif; ?>
<form class="stacked-form" method="GET"><div class="field-row"><label>From<input type="date" name="start_date" value="<?php echo htmlspecialchars($validDateRange ? $startDate : ''); ?>" required></label><label>To<input type="date" name="end_date" value="<?php echo htmlspecialchars($validDateRange ? $endDate : ''); ?>" required></label></div><button class="button primary" type="submit">Apply date range</button> <a href="monitoring.php">Clear filter</a></form>
</section>
<section class="stat-grid"><article><span>Submitted reports</span><strong><?php echo $analytics['total']; ?></strong></article><article><span>Pending review</span><strong><?php echo $analytics['Pending']; ?></strong></article><article><span>In progress</span><strong><?php echo $analytics['In Progress'] + $analytics['Assigned']; ?></strong></article><article><span>Reports completed</span><strong><?php echo $analytics['Completed']; ?></strong></article><article><span>Active tasks</span><strong><?php echo $analytics['active_tasks']; ?></strong></article><article><span>Completed cleanup tasks</span><strong><?php echo $analytics['completed_tasks']; ?></strong></article></section>
<section class="dashboard-grid">
<article class="panel"><div class="panel-heading"><h2>Recurring report locations</h2></div><div class="hotspot-list">
<?php foreach ($analytics['hotspots'] as $hotspot): ?><article><div><h3><?php echo htmlspecialchars($hotspot['location']); ?></h3><p><?php echo (int) $hotspot['reports']; ?> report<?php echo $hotspot['reports'] == 1 ? '' : 's'; ?></p></div><span><?php echo (int) $hotspot['reports']; ?></span></article><?php endforeach; ?>
<?php if (!$analytics['hotspots']): ?><p class="empty-state">No location data yet.</p><?php endif; ?>
</div></article>
<article class="panel"><div class="panel-heading"><h2>Monitoring records</h2></div><div class="table-wrap"><table><thead><tr><th>Area</th><th>Concern</th><th>Status</th><th>Date</th></tr></thead><tbody><?php foreach ($reports as $report): ?><tr><td><?php echo htmlspecialchars($report['location']); ?></td><td><?php echo htmlspecialchars($report['waste_type']); ?></td><td><span class="status <?php echo strtolower(str_replace(' ', '-', $report['status'])); ?>"><?php echo htmlspecialchars($report['status']); ?></span></td><td><?php echo date('M j, Y', strtotime($report['created_at'])); ?></td></tr><?php endforeach; ?></tbody></table></div></article>
</section>
</main></body></html>

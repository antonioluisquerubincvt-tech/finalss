<?php
require_once 'core/auth.php';
requireLogin();
require_once 'core/dbConfig.php';
require_once 'core/models.php';
$role = currentRole();
$analytics = getAnalytics($pdo);
$announcements = getAnnouncements($pdo);
$schedules = getSchedules($pdo);
$residentReports = $role === 'resident' ? getResidentReports($pdo, currentUserId()) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<?php require 'core/nav.php'; ?>
<main class="app-shell">
    <section class="page-heading">
        <div><h1><?php
            echo match ($role) {
                'resident' => 'My waste reports',
                'barangay_staff' => 'Report verification desk',
                'barangay_official' => 'Barangay operations overview',
                'cleanup_personnel' => 'My cleanup assignments',
                'environmental_officer' => 'Environmental monitoring',
                'admin' => 'System administration',
                default => 'Waste monitoring dashboard'
            };
        ?></h1></div>
        <?php if ($role === 'resident'): ?><a class="button primary" href="#report-form">Report a problem</a><?php endif; ?>
        <?php if (in_array($role, ['barangay_staff', 'barangay_official', 'admin'], true)): ?><a class="button primary" href="admin.php">Review reports</a><?php endif; ?>
        <?php if ($role === 'cleanup_personnel'): ?><a class="button primary" href="tasks.php">Open my tasks</a><?php endif; ?>
        <?php if ($role === 'environmental_officer'): ?><a class="button primary" href="monitoring.php">Open monitoring</a><?php endif; ?>
    </section>

    <?php if (in_array($role, ['barangay_staff', 'barangay_official', 'environmental_officer', 'admin'], true)): ?>
    <section class="stat-grid" aria-label="Waste report statistics">
        <article><span>Total reports</span><strong><?php echo $analytics['total']; ?></strong></article>
        <article><span>Pending review</span><strong><?php echo $analytics['Pending']; ?></strong></article>
        <article><span>In progress</span><strong><?php echo $analytics['In Progress'] + $analytics['Assigned']; ?></strong></article>
        <article><span>Completed</span><strong><?php echo $analytics['Completed']; ?></strong></article>
    </section>
    <?php endif; ?>

    <?php if ($role === 'resident'): ?>
    <section class="dashboard-grid">
        <article class="panel" id="report-form">
            <div class="panel-heading"><div><h2>Submit a waste report</h2></div></div>
            <?php if (isset($_GET['submitted'])): ?><p class="notice success">Report submitted successfully.</p><?php endif; ?>
            <?php if (isset($_GET['error'])): ?><p class="notice error">Complete the report and upload a valid image.</p><?php endif; ?>
            <form class="stacked-form" action="core/handleForms.php" method="POST" enctype="multipart/form-data">
                <label>Report title<input type="text" name="title" maxlength="150" required></label>
                <label>Waste type<select name="waste_type" required><option value="">Choose type</option><option>Household waste</option><option>Illegal dumping</option><option>Creek pollution</option><option>Bulk garbage</option><option>Street litter</option></select></label>
                <label>Location<input type="text" name="location" maxlength="255" placeholder="Street, landmark, or creek area" required></label>
                <label>Description<textarea name="description" rows="5" maxlength="2000" required></textarea></label>
                <label>Problem photo<input class="image-preview-input" type="file" name="reportImage" accept="image/jpeg,image/png,image/webp" required></label>
                <div class="image-preview" hidden aria-live="polite"></div>
                <button class="button primary" type="submit" name="submitReportBtn">Submit report</button>
            </form>
        </article>
        <article class="panel">
            <div class="panel-heading"><div><h2>Submitted reports</h2></div></div>
            <div class="report-list">
            <?php foreach ($residentReports as $report): ?>
                <?php $imageMetadata = getUploadedImageMetadata($report['image_path']); ?>
                <article class="report-item">
                    <a href="uploads/reports/<?php echo rawurlencode(basename($report['image_path'])); ?>" target="_blank" rel="noopener">
                        <img src="uploads/reports/<?php echo rawurlencode(basename($report['image_path'])); ?>" alt="Waste report photo">
                    </a>
                    <div>
                        <span class="status <?php echo strtolower(str_replace(' ', '-', $report['status'])); ?>"><?php echo htmlspecialchars($report['status']); ?></span>
                        <h3>Title: <?php echo htmlspecialchars($report['title']); ?></h3>
                        <p><strong>Location:</strong> <?php echo htmlspecialchars($report['location']); ?></p>
                        <p><strong>Waste type:</strong> <?php echo htmlspecialchars($report['waste_type']); ?></p>
                        <p><strong>Comment:</strong> <?php echo nl2br(htmlspecialchars($report['description'])); ?></p>
                        <?php if (!empty($report['admin_notes'])): ?>
                            <p><strong>Staff comment:</strong> <?php echo nl2br(htmlspecialchars($report['admin_notes'])); ?>
                                <?php if ($report['updater_first_name'] !== null): ?>
                                    <br>Updated by <?php echo htmlspecialchars(trim($report['updater_first_name'] . ' ' . $report['updater_last_name'])); ?>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                        <?php if ($imageMetadata): ?>
                            <p class="image-details">Original image: <?php echo (int) $imageMetadata['width']; ?> × <?php echo (int) $imageMetadata['height']; ?> px ·
                                <?php echo $imageMetadata['bytes'] < 1024 * 1024
                                    ? number_format($imageMetadata['bytes'] / 1024, 1) . ' KB'
                                    : number_format($imageMetadata['bytes'] / (1024 * 1024), 2) . ' MB'; ?>
                            </p>
                        <?php else: ?>
                            <p class="image-details">Original image unavailable.</p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; if (!$residentReports): ?><p class="empty-state">No reports submitted yet.</p><?php endif; ?>
            </div>
        </article>
    </section>
    <section class="dashboard-grid" id="community-updates">
        <article class="panel"><div class="panel-heading"><div><h2>Recent announcements</h2></div></div>
            <?php foreach ($announcements as $announcement): ?><article class="list-entry"><h3><?php echo htmlspecialchars($announcement['title']); ?></h3><p>Posted by <?php echo htmlspecialchars(trim($announcement['author_first_name'] . ' ' . $announcement['author_last_name'])); ?></p><p><?php echo nl2br(htmlspecialchars($announcement['content'])); ?></p></article><?php endforeach; ?>
            <?php if (!$announcements): ?><p class="empty-state">No announcements yet.</p><?php endif; ?>
        </article>
        <article class="panel"><div class="panel-heading"><div><h2>Cleanup schedules</h2></div></div>
            <?php foreach ($schedules as $schedule): ?><article class="schedule-item"><time><?php echo date('M j, Y', strtotime($schedule['schedule_date'])); ?><strong><?php echo date('g:i A', strtotime($schedule['schedule_time'])); ?></strong></time><div><h3><?php echo htmlspecialchars($schedule['title']); ?></h3><p><?php echo htmlspecialchars($schedule['location']); ?></p></div></article><?php endforeach; ?>
            <?php if (!$schedules): ?><p class="empty-state">No upcoming cleanup activities.</p><?php endif; ?>
        </article>
    </section>
    <?php else: ?>
    <section class="dashboard-grid" id="community-updates">
        <article class="panel"><div class="panel-heading"><div><h2>Recent announcements</h2></div></div>
            <?php foreach ($announcements as $announcement): ?><article class="list-entry"><h3><?php echo htmlspecialchars($announcement['title']); ?></h3><p>Posted by <?php echo htmlspecialchars(trim($announcement['author_first_name'] . ' ' . $announcement['author_last_name'])); ?></p><p><?php echo htmlspecialchars($announcement['content']); ?></p></article><?php endforeach; ?>
            <?php if (!$announcements): ?><p class="empty-state">No announcements yet.</p><?php endif; ?>
        </article>
        <article class="panel"><div class="panel-heading"><div><h2>Cleanup schedules</h2></div></div>
            <?php foreach ($schedules as $schedule): ?><article class="schedule-item"><time><?php echo date('M j, Y', strtotime($schedule['schedule_date'])); ?><strong><?php echo date('g:i A', strtotime($schedule['schedule_time'])); ?></strong></time><div><h3><?php echo htmlspecialchars($schedule['title']); ?></h3><p><?php echo htmlspecialchars($schedule['location']); ?></p></div></article><?php endforeach; ?>
            <?php if (!$schedules): ?><p class="empty-state">No upcoming cleanup activities.</p><?php endif; ?>
        </article>
    </section>
    <?php endif; ?>
</main>
<script src="image-preview.js"></script>
</body>
</html>

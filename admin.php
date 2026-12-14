<?php
require_once 'core/auth.php';
requireRole(['barangay_staff', 'barangay_official', 'admin']);
require_once 'core/dbConfig.php';
require_once 'core/models.php';
$canProcessReports = currentRole() === 'barangay_staff' || isAdmin();
$canPostAnnouncements = in_array(currentRole(), ['barangay_staff', 'barangay_official'], true) || isAdmin();
$reports = getAllReports($pdo);
$personnelStmt = $pdo->prepare("SELECT user_id, first_name, last_name
                               FROM users
                               WHERE is_active = 1
                                 AND (role = 'cleanup_personnel' OR (? = 1 AND user_id = ?))
                               ORDER BY first_name, last_name");
$personnelStmt->execute([isAdmin() ? 1 : 0, currentUserId()]);
$personnel = $personnelStmt->fetchAll();
$analytics = getAnalytics($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Reports</title><link rel="stylesheet" href="styles.css"></head>
<body>
<?php require 'core/nav.php'; ?>
<main class="app-shell">
    <section class="page-heading"><div><p class="eyebrow">Operations</p><h1>Community waste reports</h1></div></section>
    <?php if (isset($_GET['reviewed'])): ?><p class="notice success">Report reviewed successfully.</p><?php endif; ?>
    <section class="stat-grid"><article><span>Total</span><strong><?php echo $analytics['total']; ?></strong></article><article><span>Pending</span><strong><?php echo $analytics['Pending']; ?></strong></article><article><span>Assigned</span><strong><?php echo $analytics['Assigned']; ?></strong></article><article><span>Completed</span><strong><?php echo $analytics['Completed']; ?></strong></article></section>

    <section class="panel table-panel" id="reports">
        <div class="table-wrap">
        <table><thead><tr><th>Report</th><th>Resident</th><th>Location</th><th>Type</th><th>Status</th><th>Submitted</th><th>Evidence</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($reports as $report): ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($report['title']); ?></strong><small><?php echo htmlspecialchars($report['description']); ?></small></td>
                <td><?php echo htmlspecialchars(trim($report['first_name'] . ' ' . $report['last_name'])); ?></td>
                <td><?php echo htmlspecialchars($report['location']); ?></td><td><?php echo htmlspecialchars($report['waste_type']); ?></td>
                <td><span class="status <?php echo strtolower(str_replace(' ', '-', $report['status'])); ?>"><?php echo htmlspecialchars($report['status']); ?></span></td>
                <td><?php echo date('M j, Y g:i A', strtotime($report['created_at'])); ?></td>
                <td>
                    <a class="evidence-link" href="uploads/reports/<?php echo rawurlencode(basename($report['image_path'])); ?>" target="_blank" rel="noopener" aria-label="Open full-size report photo">
                        <img class="evidence-thumbnail" src="uploads/reports/<?php echo rawurlencode(basename($report['image_path'])); ?>" alt="Reported waste area">
                    </a>
                </td>
                <td>
                    <?php if ($report['status'] === 'Pending' && $canProcessReports): ?>
                    <form class="compact-form" action="core/handleForms.php" method="POST">
                        <input type="hidden" name="report_id" value="<?php echo (int) $report['report_id']; ?>">
                        <input type="hidden" name="reviewReportBtn" value="1">
                        <textarea name="admin_notes" placeholder="Review notes"></textarea>
                        <button type="submit" name="status" value="Approved">Approve</button><button class="danger-button" type="submit" name="status" value="Rejected">Reject</button>
                    </form>
                    <?php elseif (in_array($report['status'], ['Approved', 'Assigned', 'In Progress'], true) && $canProcessReports): ?>
                    <form class="compact-form" action="core/handleForms.php" method="POST">
                        <input type="hidden" name="assignTaskBtn" value="1"><input type="hidden" name="report_id" value="<?php echo (int) $report['report_id']; ?>">
                        <input type="hidden" name="title" value="Clean: <?php echo htmlspecialchars($report['title']); ?>"><input type="hidden" name="location" value="<?php echo htmlspecialchars($report['location']); ?>">
                        <select name="personnel_id" required><option value="">Assign personnel</option><?php foreach ($personnel as $person): ?><option value="<?php echo (int) $person['user_id']; ?>"><?php echo htmlspecialchars($person['first_name'] . ' ' . $person['last_name']); ?></option><?php endforeach; ?></select>
                        <input type="datetime-local" name="scheduled_at"><button type="submit">Assign task</button>
                    </form>
                    <?php else: ?>
                    <span>Review complete</span>
                    <?php endif; ?>
                    <?php if ($canProcessReports): ?>
                    <form class="compact-form" action="core/handleForms.php" method="POST">
                        <input type="hidden" name="report_id" value="<?php echo (int) $report['report_id']; ?>">
                        <input type="hidden" name="updateReportBtn" value="1">
                        <label>Update status<select name="status"><?php foreach (['Pending', 'Approved', 'Rejected', 'Assigned', 'In Progress', 'Completed'] as $status): ?><option value="<?php echo htmlspecialchars($status); ?>" <?php echo $report['status'] === $status ? 'selected' : ''; ?>><?php echo htmlspecialchars($status); ?></option><?php endforeach; ?></select></label>
                        <textarea name="admin_notes" placeholder="Status notes"><?php echo htmlspecialchars($report['admin_notes'] ?? ''); ?></textarea>
                        <button type="submit">Save status</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table>
        </div>
    </section>

    <?php if ($canPostAnnouncements): ?>
    <section class="dashboard-grid">
        <article class="panel" id="announcement-form"><div class="panel-heading"><h2>Post announcement</h2></div><form class="stacked-form" action="core/handleForms.php" method="POST"><label>Title<input name="title" required></label><label>Message<textarea name="content" rows="4" required></textarea></label><button class="button primary" type="submit" name="createAnnouncementBtn">Publish</button></form></article>
    </section>
    <?php endif; ?>
</main>
</body></html>

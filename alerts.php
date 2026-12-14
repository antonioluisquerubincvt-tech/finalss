<?php
require_once 'core/auth.php';
requireLogin();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

$notifications = getNotifications($pdo, currentUserId());
$role = currentRole();
$hasUnread = false;
foreach ($notifications as $notification) {
    if (!(bool) $notification['is_read']) {
        $hasUnread = true;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Alerts</title><link rel="stylesheet" href="styles.css"></head>
<body>
<?php require 'core/nav.php'; ?>
<main class="app-shell">
    <section class="page-heading">
        <div><p class="eyebrow">Updates for <?php echo htmlspecialchars(roleLabel($role)); ?></p><h1>Alerts and notifications</h1></div>
        <?php if ($hasUnread): ?>
        <form action="core/handleForms.php" method="POST">
            <button class="button primary" type="submit" name="markNotificationsRead">Mark all as read</button>
        </form>
        <?php endif; ?>
    </section>

    <section class="panel notification-list">
        <?php foreach ($notifications as $notification): ?>
            <?php
                $message = (string) $notification['message'];
                if ($notification['report_id'] && $role === 'cleanup_personnel') {
                    $target = 'tasks.php#tasks';
                } elseif ($notification['report_id'] && in_array($role, ['barangay_staff', 'barangay_official', 'admin'], true)) {
                    $target = 'admin.php#reports';
                } elseif (stripos($message, 'schedule') !== false) {
                    $target = 'tasks.php#schedules';
                } elseif (stripos($message, 'announcement') !== false) {
                    $target = 'index.php#community-updates';
                } elseif ($notification['report_id']) {
                    $target = 'index.php#report-form';
                } else {
                    $target = 'index.php';
                }
            ?>
            <article class="list-entry <?php echo $notification['is_read'] ? '' : 'unread'; ?>">
                <div>
                    <p><?php echo htmlspecialchars($message); ?></p>
                    <time datetime="<?php echo htmlspecialchars(date(DATE_ATOM, strtotime($notification['created_at']))); ?>"><?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($notification['created_at']))); ?></time>
                </div>
                <a class="button" href="<?php echo htmlspecialchars($target); ?>"><?php echo $notification['report_id'] ? 'Open update' : 'View'; ?></a>
            </article>
        <?php endforeach; ?>
        <?php if (!$notifications): ?><p class="empty-state">You have no notifications yet.</p><?php endif; ?>
    </section>
</main>
</body>
</html>

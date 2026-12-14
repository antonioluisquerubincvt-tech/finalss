<?php
$role = currentRole();
$username = $_SESSION['username'] ?? 'User';
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$userId = currentUserId();
$notificationCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    $notificationCount = (int) $stmt->fetchColumn();
} catch (Throwable $e) {}
?>
<header class="topbar">
    <a class="brand" href="index.php" aria-label="Waste monitoring dashboard">
        <span class="brand-copy"><strong>Community Waste</strong><small>Langkaan II</small></span>
    </a>
    <nav class="main-nav" aria-label="Main navigation">
        <a href="index.php" <?php echo $currentPage === 'index.php' ? 'aria-current="page"' : ''; ?>>Dashboard</a>
        <?php if (isAdmin() || in_array($role, ['barangay_staff', 'barangay_official'], true)): ?>
            <a href="admin.php" <?php echo $currentPage === 'admin.php' ? 'aria-current="page"' : ''; ?>>Reports</a>
        <?php endif; ?>
        <?php if (isAdmin() || in_array($role, ['resident', 'barangay_staff', 'barangay_official', 'cleanup_personnel', 'environmental_officer'], true)): ?>
            <a href="tasks.php" <?php echo $currentPage === 'tasks.php' ? 'aria-current="page"' : ''; ?>>Tasks &amp; Schedules</a>
        <?php endif; ?>
        <?php if (isAdmin() || in_array($role, ['environmental_officer', 'barangay_official'], true)): ?>
            <a href="monitoring.php" <?php echo $currentPage === 'monitoring.php' ? 'aria-current="page"' : ''; ?>>Monitoring</a>
        <?php endif; ?>
        <?php if (isAdmin()): ?>
            <a href="users.php" <?php echo $currentPage === 'users.php' ? 'aria-current="page"' : ''; ?>>User Management</a>
        <?php endif; ?>
    </nav>
    <div class="account-menu">
        <a class="notification-badge" href="alerts.php" <?php echo $currentPage === 'alerts.php' ? 'aria-current="page"' : ''; ?> aria-label="Notifications<?php echo $notificationCount ? ', ' . $notificationCount . ' unread' : ''; ?>" title="Notifications">Alerts<?php if ($notificationCount): ?> <span><?php echo $notificationCount; ?></span><?php endif; ?></a>
        <a href="account.php" class="role-chip" <?php echo $currentPage === 'account.php' ? 'aria-current="page"' : ''; ?>><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></a>
        <form action="logout.php" method="POST"><button class="icon-button" type="submit" title="Log out">Logout</button></form>
    </div>
</header>

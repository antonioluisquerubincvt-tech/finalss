<?php

function ensureDefaultAdmin(PDO $pdo): void {
    $stmt = $pdo->prepare("SELECT user_id, password_hash FROM users WHERE username = 'admin' AND email = 'admin@langkaan.local' AND role = 'admin' LIMIT 1");
    $stmt->execute();
    $admin = $stmt->fetch();
    if ($admin) {
        $legacyHash = '$2y$10$ygkJKfy/gUg.Lq2ho/xvOOw7BbV5T5OvWUQ1GDrR3P3/X9j0K.YrC';
        if (hash_equals($legacyHash, $admin['password_hash'])) {
            $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?")
                ->execute([password_hash('demo123', PASSWORD_DEFAULT), $admin['user_id']]);
        }
        return;
    }
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE role = 'admin' ORDER BY user_id ASC LIMIT 1");
    $stmt->execute();
    if ($stmt->fetch()) {
        return;
    }
    $stmt = $pdo->prepare("INSERT INTO users (username, first_name, last_name, email, password_hash, address, phone, role) VALUES ('admin', 'Barangay', 'Administrator', 'admin@langkaan.local', ?, 'Barangay Hall, Langkaan II', '', 'admin')");
    $stmt->execute([password_hash('demo123', PASSWORD_DEFAULT)]);
}

function ensureDemoRoleAccounts(PDO $pdo): void {
    $accounts = [
        ['resident', 'resident@langkaan.local', 'Resident', '', 'resident'],
        ['staff', 'staff@langkaan.local', 'Barangay Staff', '', 'barangay_staff'],
        ['official', 'official@langkaan.local', 'Barangay Official', '', 'barangay_official'],
        ['cleanup', 'cleanup@langkaan.local', 'Cleanup Personnel', '', 'cleanup_personnel'],
        ['environmental', 'environmental@langkaan.local', 'Environmental Officer', '', 'environmental_officer'],
    ];
    $findOld = $pdo->prepare("SELECT user_id FROM users WHERE username = ? OR email = ? LIMIT 1");
    $findNew = $pdo->prepare("SELECT user_id FROM users WHERE username = ? OR email = ? LIMIT 1");
    $rename = $pdo->prepare("UPDATE users SET username = ?, email = ? WHERE user_id = ?");
    $insert = $pdo->prepare("INSERT INTO users (username, first_name, last_name, email, password_hash, address, phone, role) VALUES (?, ?, ?, ?, ?, 'Barangay Langkaan II', '', ?)");
    $updateName = $pdo->prepare("UPDATE users SET first_name = ?, last_name = '' WHERE user_id = ?");
    foreach ($accounts as [$username, $email, $firstName, $lastName, $role]) {
        $findNew->execute([$username, $email]);
        $account = $findNew->fetch();
        if (!$account) {
            $oldUsername = 'demo_' . $username;
            $oldEmail = 'demo_' . $username . '@langkaan.local';
            $findOld->execute([$oldUsername, $oldEmail]);
            $oldAccount = $findOld->fetch();
            if ($oldAccount) {
                $rename->execute([$username, $email, $oldAccount['user_id']]);
                $account = $oldAccount;
            } else {
                $insert->execute([$username, $firstName, $lastName, $email, password_hash('demo123', PASSWORD_DEFAULT), $role]);
                $account = ['user_id' => $pdo->lastInsertId()];
            }
        }
        if ($account) {
            $updateName->execute([$firstName, $account['user_id']]);
        }
    }
}

function getUserByLogin(PDO $pdo, string $login): ?array {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1 LIMIT 1");
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function getUserById(PDO $pdo, int $userId): ?array {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function createUser(PDO $pdo, array $data): bool {
    $stmt = $pdo->prepare("INSERT INTO users (username, first_name, last_name, email, password_hash, address, phone, role) VALUES (?, ?, ?, ?, ?, ?, ?, 'resident')");
    return $stmt->execute([$data['username'], $data['first_name'], $data['last_name'], $data['email'], $data['password_hash'], $data['address'], $data['phone']]);
}

function getManagedUsers(PDO $pdo): array {
    return $pdo->query("SELECT user_id, username, first_name, last_name, email, address, phone, role, is_active, created_at FROM users ORDER BY created_at DESC")->fetchAll();
}

function userIdentityExists(PDO $pdo, string $username, string $email, ?int $exceptUserId = null): bool {
    $sql = "SELECT COUNT(*) FROM users WHERE (username = ? OR email = ?)";
    $params = [$username, $email];
    if ($exceptUserId !== null) {
        $sql .= " AND user_id != ?";
        $params[] = $exceptUserId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
}

function createManagedUser(PDO $pdo, array $data): bool {
    $stmt = $pdo->prepare("INSERT INTO users (username, first_name, last_name, email, password_hash, address, phone, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
    return $stmt->execute([$data['username'], $data['first_name'], $data['last_name'], $data['email'], $data['password_hash'], $data['address'], $data['phone'], $data['role']]);
}

function updateManagedUser(PDO $pdo, int $userId, array $data): bool {
    $roles = ['resident', 'barangay_staff', 'barangay_official', 'cleanup_personnel', 'environmental_officer', 'admin'];
    if (!in_array($data['role'], $roles, true)) {
        return false;
    }

    $current = getUserById($pdo, $userId);
    if (!$current) {
        return false;
    }
    if ($current['role'] === 'admin' && (!$data['is_active'] || $data['role'] !== 'admin')) {
        $activeAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
        if ((bool) $current['is_active'] && $activeAdmins <= 1) {
            return false;
        }
    }

    $sql = "UPDATE users SET username = ?, first_name = ?, last_name = ?, email = ?, address = ?, phone = ?, role = ?, is_active = ?";
    $params = [$data['username'], $data['first_name'], $data['last_name'], $data['email'], $data['address'], $data['phone'], $data['role'], $data['is_active'] ? 1 : 0];
    if ($data['password_hash'] !== null) {
        $sql .= ", password_hash = ?";
        $params[] = $data['password_hash'];
    }
    $sql .= " WHERE user_id = ?";
    $params[] = $userId;
    return $pdo->prepare($sql)->execute($params);
}

function updateOwnProfile(PDO $pdo, int $userId, array $data): bool {
    $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, address = ?, phone = ? WHERE user_id = ?");
    return $stmt->execute([$data['first_name'], $data['last_name'], $data['email'], $data['address'], $data['phone'], $userId]);
}

function updatePassword(PDO $pdo, int $userId, string $hash): bool {
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
    return $stmt->execute([$hash, $userId]);
}

function createWasteReport(PDO $pdo, int $residentId, array $data): int {
    $stmt = $pdo->prepare("INSERT INTO waste_reports (resident_id, title, description, location, waste_type, image_path) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$residentId, $data['title'], $data['description'], $data['location'], $data['waste_type'], $data['image_path']]);
    $reportId = (int) $pdo->lastInsertId();
    addNotification($pdo, $residentId, $reportId, 'Your waste report was submitted and is pending review.');
    notifyUsersByRoles($pdo, ['barangay_staff', 'admin'], $reportId, 'A resident requested help: ' . $data['title'] . ' needs review.');
    logActivity($pdo, $residentId, 'Submitted waste report', 'Report #' . $reportId);
    return $reportId;
}

function getResidentReports(PDO $pdo, int $residentId): array {
    $stmt = $pdo->prepare("SELECT r.*, u.first_name AS updater_first_name, u.last_name AS updater_last_name
                           FROM waste_reports r
                           LEFT JOIN users u ON u.user_id = r.verified_by
                           WHERE r.resident_id = ?
                           ORDER BY r.created_at DESC");
    $stmt->execute([$residentId]);
    return $stmt->fetchAll();
}

function getUploadedImageMetadata(string $filename, string $folder = 'reports'): ?array {
    if (!in_array($folder, ['reports', 'completions'], true)) {
        return null;
    }

    $path = dirname(__DIR__) . '/uploads/' . $folder . '/' . basename($filename);
    if (!is_file($path)) {
        return null;
    }

    $dimensions = getimagesize($path);
    $bytes = filesize($path);
    if ($dimensions === false || $bytes === false) {
        return null;
    }

    return ['width' => $dimensions[0], 'height' => $dimensions[1], 'bytes' => $bytes];
}

function getAllReports(PDO $pdo, ?string $startDate = null, ?string $endDate = null): array {
    if ($startDate !== null && $endDate !== null) {
        $stmt = $pdo->prepare("SELECT r.*, u.first_name, u.last_name FROM waste_reports r JOIN users u ON u.user_id = r.resident_id WHERE DATE(r.created_at) BETWEEN ? AND ? ORDER BY r.created_at DESC");
        $stmt->execute([$startDate, $endDate]);
        return $stmt->fetchAll();
    }
    return $pdo->query("SELECT r.*, u.first_name, u.last_name FROM waste_reports r JOIN users u ON u.user_id = r.resident_id ORDER BY r.created_at DESC")->fetchAll();
}

function getReport(PDO $pdo, int $reportId): ?array {
    $stmt = $pdo->prepare("SELECT r.*, u.first_name, u.last_name FROM waste_reports r JOIN users u ON u.user_id = r.resident_id WHERE r.report_id = ? LIMIT 1");
    $stmt->execute([$reportId]);
    $report = $stmt->fetch();
    return $report ?: null;
}

function updateReportStatus(PDO $pdo, int $reportId, int $userId, string $status, string $notes = ''): bool {
    $allowed = ['Pending', 'Approved', 'Rejected', 'Assigned', 'In Progress', 'Completed'];
    if (!in_array($status, $allowed, true)) return false;
    $stmt = $pdo->prepare("UPDATE waste_reports SET status = ?, admin_notes = ?, verified_by = ? WHERE report_id = ?");
    $ok = $stmt->execute([$status, $notes ?: null, $userId, $reportId]);
    if ($ok && $stmt->rowCount() > 0) {
        $report = getReport($pdo, $reportId);
        if ($report) addNotification($pdo, (int) $report['resident_id'], $reportId, "Your report status changed to {$status}.");
        logActivity($pdo, $userId, 'Updated waste report', "Report #{$reportId}: {$status}");
    }
    return $ok;
}

function addNotification(PDO $pdo, int $userId, ?int $reportId, string $message): void {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, report_id, message) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $reportId, $message]);
}

function notifyUsersByRoles(PDO $pdo, array $roles, ?int $reportId, string $message): void {
    if (!$roles) {
        return;
    }

    $placeholders = implode(', ', array_fill(0, count($roles), '?'));
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE is_active = 1 AND role IN ({$placeholders})");
    $stmt->execute($roles);
    $insert = $pdo->prepare("INSERT INTO notifications (user_id, report_id, message) VALUES (?, ?, ?)");
    foreach ($stmt->fetchAll() as $user) {
        $insert->execute([(int) $user['user_id'], $reportId, $message]);
    }
}

function notifyResidents(PDO $pdo, string $message): void {
    notifyUsersByRoles($pdo, ['resident'], null, $message);
}

function getNotifications(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function markNotificationsRead(PDO $pdo, int $userId): void {
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$userId]);
}

function createTask(PDO $pdo, int $reportId, int $personnelId, int $assignerId, string $title, string $location, ?string $scheduledAt): int {
    $stmt = $pdo->prepare("INSERT INTO cleanup_tasks (report_id, personnel_id, task_title, location, assigned_by, scheduled_at) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$reportId, $personnelId, $title, $location, $assignerId, $scheduledAt ?: null]);
    $taskId = (int) $pdo->lastInsertId();
    $pdo->prepare("UPDATE waste_reports SET status = 'Assigned', verified_by = ? WHERE report_id = ?")->execute([$assignerId, $reportId]);
    $report = getReport($pdo, $reportId);
    if ($report) {
        addNotification($pdo, (int) $report['resident_id'], $reportId, "A cleanup task has been assigned for your report: {$title}.");
    }
    addNotification($pdo, $personnelId, $reportId, "A cleanup task was assigned: {$title}");
    logActivity($pdo, $assignerId, 'Assigned cleanup task', "Task #{$taskId}");
    return $taskId;
}

function getTasks(PDO $pdo, ?int $personnelId = null): array {
    if ($personnelId) {
        $stmt = $pdo->prepare("SELECT t.*, r.title AS report_title, r.description AS report_description, r.image_path FROM cleanup_tasks t JOIN waste_reports r ON r.report_id = t.report_id WHERE t.personnel_id = ? ORDER BY t.created_at DESC");
        $stmt->execute([$personnelId]);
        return $stmt->fetchAll();
    }
    return $pdo->query("SELECT t.*, r.title AS report_title, u.first_name, u.last_name FROM cleanup_tasks t JOIN waste_reports r ON r.report_id = t.report_id LEFT JOIN users u ON u.user_id = t.personnel_id ORDER BY t.created_at DESC")->fetchAll();
}

function updateTask(PDO $pdo, int $taskId, int $userId, string $status, int $progress, ?string $imagePath, string $notes, bool $isAdmin = false): bool {
    $allowed = ['Assigned', 'In Progress', 'Completed', 'Cancelled'];
    if (!in_array($status, $allowed, true)) return false;
    $progress = max(0, min(100, $progress));
    $completedAt = $status === 'Completed' ? date('Y-m-d H:i:s') : null;
    $sql = "UPDATE cleanup_tasks
            SET status = ?, progress_percent = ?, completion_image = COALESCE(?, completion_image),
                completion_notes = ?, completed_at = ?
            WHERE task_id = ?" . ($isAdmin ? "" : " AND personnel_id = ?");
    $params = [$status, $progress, $imagePath, $notes, $completedAt, $taskId];
    if (!$isAdmin) {
        $params[] = $userId;
    }
    $stmt = $pdo->prepare($sql);
    $ok = $stmt->execute($params) && $stmt->rowCount() > 0;
    if ($ok) {
        $taskStmt = $pdo->prepare("SELECT report_id FROM cleanup_tasks WHERE task_id = ?");
        $taskStmt->execute([$taskId]);
        $task = $taskStmt->fetch();
        if ($task) {
            $reportStatus = $status === 'Completed' ? 'Completed' : ($status === 'In Progress' ? 'In Progress' : 'Assigned');
            $pdo->prepare("UPDATE waste_reports SET status = ?, verified_by = ? WHERE report_id = ?")->execute([$reportStatus, $userId, $task['report_id']]);
            $report = getReport($pdo, (int) $task['report_id']);
            if ($report) {
                addNotification($pdo, (int) $report['resident_id'], (int) $task['report_id'], "Cleanup task update: your report is now {$reportStatus}.");
            }
        }
        logActivity($pdo, $userId, 'Updated cleanup task', "Task #{$taskId}: {$status}");
    }
    return $ok;
}

function createSchedule(PDO $pdo, array $data, int $userId): int {
    $stmt = $pdo->prepare("INSERT INTO cleanup_schedules (title, description, location, schedule_date, schedule_time, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$data['title'], $data['description'], $data['location'], $data['date'], $data['time'], $userId]);
    $id = (int) $pdo->lastInsertId();
    notifyResidents($pdo, 'A cleanup schedule was added: ' . $data['title'] . ' on ' . $data['date'] . ' at ' . $data['time'] . '.');
    logActivity($pdo, $userId, 'Created cleanup schedule', 'Schedule #' . $id);
    return $id;
}

function getSchedules(PDO $pdo): array {
    return $pdo->query("SELECT * FROM cleanup_schedules WHERE status = 'Scheduled' AND schedule_date >= CURRENT_DATE ORDER BY schedule_date ASC, schedule_time ASC")->fetchAll();
}

function updateSchedule(PDO $pdo, int $scheduleId, array $data, int $userId): bool {
    $check = $pdo->prepare("SELECT schedule_id FROM cleanup_schedules WHERE schedule_id = ? AND status = 'Scheduled'");
    $check->execute([$scheduleId]);
    if (!$check->fetch()) {
        return false;
    }
    $stmt = $pdo->prepare("UPDATE cleanup_schedules SET title = ?, description = ?, location = ?, schedule_date = ?, schedule_time = ? WHERE schedule_id = ? AND status = 'Scheduled'");
    $stmt->execute([$data['title'], $data['description'], $data['location'], $data['date'], $data['time'], $scheduleId]);
    notifyResidents($pdo, 'A cleanup schedule was updated: ' . $data['title'] . ' on ' . $data['date'] . ' at ' . $data['time'] . '.');
    logActivity($pdo, $userId, 'Updated cleanup schedule', 'Schedule #' . $scheduleId);
    return true;
}

function cancelSchedule(PDO $pdo, int $scheduleId, int $userId): bool {
    $find = $pdo->prepare("SELECT title FROM cleanup_schedules WHERE schedule_id = ? AND status = 'Scheduled'");
    $find->execute([$scheduleId]);
    $schedule = $find->fetch();
    if (!$schedule) {
        return false;
    }
    $stmt = $pdo->prepare("UPDATE cleanup_schedules SET status = 'Cancelled' WHERE schedule_id = ? AND status = 'Scheduled'");
    $updated = $stmt->execute([$scheduleId]);
    if ($updated && $stmt->rowCount() > 0) {
        notifyResidents($pdo, 'A cleanup schedule was cancelled: ' . $schedule['title'] . '.');
        logActivity($pdo, $userId, 'Cancelled cleanup schedule', 'Schedule #' . $scheduleId);
        return true;
    }
    return false;
}

function createAnnouncement(PDO $pdo, array $data, int $userId): int {
    $stmt = $pdo->prepare("INSERT INTO announcements (title, content, created_by) VALUES (?, ?, ?)");
    $stmt->execute([$data['title'], $data['content'], $userId]);
    $id = (int) $pdo->lastInsertId();
    $message = 'New barangay announcement: ' . $data['title'];
    $users = $pdo->query("SELECT user_id FROM users WHERE is_active = 1")->fetchAll();
    $notification = $pdo->prepare("INSERT INTO notifications (user_id, report_id, message) VALUES (?, NULL, ?)");
    foreach ($users as $account) {
        $notification->execute([(int) $account['user_id'], $message]);
    }
    logActivity($pdo, $userId, 'Published announcement', 'Announcement #' . $id);
    return $id;
}

function getAnnouncements(PDO $pdo): array {
    return $pdo->query("SELECT a.*, u.first_name AS author_first_name, u.last_name AS author_last_name FROM announcements a JOIN users u ON u.user_id = a.created_by ORDER BY a.created_at DESC LIMIT 20")->fetchAll();
}

function getAnalytics(PDO $pdo, ?string $startDate = null, ?string $endDate = null): array {
    $where = '';
    $params = [];
    if ($startDate !== null && $endDate !== null) {
        $where = ' WHERE DATE(created_at) BETWEEN ? AND ?';
        $params = [$startDate, $endDate];
    }
    $stmt = $pdo->prepare("SELECT status, COUNT(*) AS total FROM waste_reports" . $where . " GROUP BY status");
    $stmt->execute($params);
    $counts = $stmt->fetchAll();
    $result = ['total' => 0, 'Pending' => 0, 'Approved' => 0, 'Rejected' => 0, 'Assigned' => 0, 'In Progress' => 0, 'Completed' => 0];
    foreach ($counts as $row) { $result['total'] += (int) $row['total']; $result[$row['status']] = (int) $row['total']; }
    $taskWhere = $startDate !== null && $endDate !== null ? ' AND DATE(created_at) BETWEEN ? AND ?' : '';
    $taskStmt = $pdo->prepare("SELECT COUNT(*) FROM cleanup_tasks WHERE status NOT IN ('Completed', 'Cancelled')" . $taskWhere);
    $taskStmt->execute($params);
    $result['active_tasks'] = (int) $taskStmt->fetchColumn();
    $hotspotStmt = $pdo->prepare("SELECT location, COUNT(*) AS reports FROM waste_reports" . $where . " GROUP BY location ORDER BY reports DESC, location ASC LIMIT 5");
    $hotspotStmt->execute($params);
    $result['hotspots'] = $hotspotStmt->fetchAll();
    $completedWhere = $startDate !== null && $endDate !== null ? ' AND DATE(completed_at) BETWEEN ? AND ?' : '';
    $completedStmt = $pdo->prepare("SELECT COUNT(*) FROM cleanup_tasks WHERE status = 'Completed'" . $completedWhere);
    $completedStmt->execute($params);
    $result['completed_tasks'] = (int) $completedStmt->fetchColumn();
    return $result;
}

function getRecentActivity(PDO $pdo): array {
    return $pdo->query("SELECT a.*, u.username FROM system_activity a LEFT JOIN users u ON u.user_id = a.user_id ORDER BY a.created_at DESC LIMIT 50")->fetchAll();
}

function logActivity(PDO $pdo, ?int $userId, string $action, ?string $details = null): void {
    $stmt = $pdo->prepare("INSERT INTO system_activity (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $action, $details]);
}

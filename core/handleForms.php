<?php
require_once 'dbConfig.php';
require_once 'models.php';
require_once 'auth.php';

function uploadImage(string $field, string $folder): ?string {
    if (!isset($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed');
    if ($file['size'] > 5 * 1024 * 1024) throw new RuntimeException('Image is too large');
    $type = mime_content_type($file['tmp_name']);
    if (!in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true)) throw new RuntimeException('Invalid image type');
    $extension = match ($type) { 'image/png' => 'png', 'image/webp' => 'webp', default => 'jpg' };
    $directory = dirname(__DIR__) . '/uploads/' . $folder;
    if (!is_dir($directory)) mkdir($directory, 0775, true);
    $name = bin2hex(random_bytes(12)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) throw new RuntimeException('Upload could not be saved');
    return $name;
}

if (isset($_POST['loginBtn'])) {
    ensureDefaultAdmin($pdo);
    ensureDemoRoleAccounts($pdo);
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $user = getUserByLogin($pdo, $login);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        header('Location: ../login.php?error=invalid'); exit;
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['user_role'] = $user['role'];
    unset($_SESSION['super_admin'], $_SESSION['operating_role']);
    logActivity($pdo, (int) $user['user_id'], 'Logged in');
    header('Location: ../index.php'); exit;
}

if (isset($_POST['registerBtn'])) {
    $data = [
        'username' => trim($_POST['username'] ?? ''),
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'phone' => trim($_POST['phone'] ?? '')
    ];
    $password = $_POST['password'] ?? '';
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $data['username']) || $data['first_name'] === '' || $data['last_name'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        header('Location: ../register.php?error=details');
        exit;
    }
    $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
    try {
        createUser($pdo, $data);
    } catch (PDOException $e) {
        header('Location: ../register.php?error=account_taken');
        exit;
    }
    header('Location: ../login.php?registered=1');
    exit;
}

requireLogin();
$user = getUserById($pdo, currentUserId());
if (!$user || !(bool) $user['is_active']) { session_destroy(); header('Location: ../login.php?error=account_reset'); exit; }
$_SESSION['user_role'] = $user['role'];

if (isset($_POST['updateProfileBtn'])) {
    $data = ['first_name' => trim($_POST['first_name'] ?? ''), 'last_name' => trim($_POST['last_name'] ?? ''), 'email' => trim($_POST['email'] ?? ''), 'address' => trim($_POST['address'] ?? ''), 'phone' => trim($_POST['phone'] ?? '')];
    if ($data['first_name'] === '' || $data['last_name'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        header('Location: ../account.php?error=details'); exit;
    }
    try { updateOwnProfile($pdo, currentUserId(), $data); }
    catch (PDOException $e) { header('Location: ../account.php?error=email_taken'); exit; }
    header('Location: ../account.php?updated=1'); exit;
}

if (isset($_POST['createManagedUserBtn'])) {
    requireAdmin();
    $data = [
        'username' => trim($_POST['username'] ?? ''),
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'role' => $_POST['role'] ?? '',
    ];
    $password = $_POST['password'] ?? '';
    $roles = ['resident', 'barangay_staff', 'barangay_official', 'cleanup_personnel', 'environmental_officer', 'admin'];
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $data['username']) || $data['first_name'] === '' || $data['last_name'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL) || !in_array($data['role'], $roles, true) || strlen($password) < 6) {
        header('Location: ../users.php?error=details'); exit;
    }
    if (userIdentityExists($pdo, $data['username'], $data['email'])) {
        header('Location: ../users.php?error=account_taken'); exit;
    }
    $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
    createManagedUser($pdo, $data);
    logActivity($pdo, currentUserId(), 'Created user account', $data['username'] . ' (' . $data['role'] . ')');
    header('Location: ../users.php?created=1'); exit;
}

if (isset($_POST['updateManagedUserBtn'])) {
    requireAdmin();
    $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $data = [
        'username' => trim($_POST['username'] ?? ''),
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'role' => $_POST['role'] ?? '',
        'is_active' => ($_POST['is_active'] ?? '') === '1',
        'password_hash' => null,
    ];
    $password = $_POST['password'] ?? '';
    $roles = ['resident', 'barangay_staff', 'barangay_official', 'cleanup_personnel', 'environmental_officer', 'admin'];
    if (!$userId || $userId === currentUserId() || !preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $data['username']) || $data['first_name'] === '' || $data['last_name'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL) || !in_array($data['role'], $roles, true) || ($password !== '' && strlen($password) < 6)) {
        header('Location: ../users.php?error=details'); exit;
    }
    if (userIdentityExists($pdo, $data['username'], $data['email'], $userId)) {
        header('Location: ../users.php?error=account_taken'); exit;
    }
    if ($password !== '') {
        $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
    }
    $updated = updateManagedUser($pdo, $userId, $data);
    if (!$updated) {
        header('Location: ../users.php?error=last_admin'); exit;
    }
    logActivity($pdo, currentUserId(), 'Updated user account', $data['username'] . ' (' . $data['role'] . ')');
    header('Location: ../users.php?updated=1'); exit;
}

if (isset($_POST['changePasswordBtn'])) {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    if (!password_verify($current, $user['password_hash']) || strlen($new) < 6) { header('Location: ../account.php?error=password'); exit; }
    updatePassword($pdo, currentUserId(), password_hash($new, PASSWORD_DEFAULT));
    header('Location: ../account.php?password=1'); exit;
}

if (isset($_POST['submitReportBtn'])) {
    requireRole(['resident']);
    $data = ['title' => trim($_POST['title'] ?? ''), 'description' => trim($_POST['description'] ?? ''), 'location' => trim($_POST['location'] ?? ''), 'waste_type' => trim($_POST['waste_type'] ?? '')];
    if ($data['title'] === '' || $data['description'] === '' || $data['location'] === '' || $data['waste_type'] === '') { header('Location: ../index.php?error=report'); exit; }
    try {
        $data['image_path'] = uploadImage('reportImage', 'reports');
        if (!$data['image_path']) throw new RuntimeException('Image required');
        createWasteReport($pdo, currentUserId(), $data);
        header('Location: ../index.php?submitted=1'); exit;
    } catch (RuntimeException $e) { header('Location: ../index.php?error=upload'); exit; }
}

if (isset($_POST['reviewReportBtn'])) {
    requireRole(['barangay_staff']);
    $reportId = filter_input(INPUT_POST, 'report_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    $notes = trim($_POST['admin_notes'] ?? '');
    if (!$reportId || !in_array($status, ['Approved', 'Rejected'], true)) exit('Invalid report action');
    updateReportStatus($pdo, $reportId, currentUserId(), $status, $notes);
    header('Location: ../admin.php?reviewed=1'); exit;
}

if (isset($_POST['updateReportBtn'])) {
    requireRole(['barangay_staff']);
    $reportId = filter_input(INPUT_POST, 'report_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    $notes = trim($_POST['admin_notes'] ?? '');
    if (!$reportId || !in_array($status, ['Pending', 'Approved', 'Rejected', 'Assigned', 'In Progress', 'Completed'], true)) {
        header('Location: ../admin.php?error=report'); exit;
    }
    updateReportStatus($pdo, $reportId, currentUserId(), $status, $notes);
    header('Location: ../admin.php?reviewed=1'); exit;
}

if (isset($_POST['assignTaskBtn'])) {
    requireRole(['barangay_staff']);
    $reportId = filter_input(INPUT_POST, 'report_id', FILTER_VALIDATE_INT);
    $personnelId = filter_input(INPUT_POST, 'personnel_id', FILTER_VALIDATE_INT);
    $title = trim($_POST['title'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $scheduledAt = trim($_POST['scheduled_at'] ?? '') ?: null;
    $personnel = $personnelId ? getUserById($pdo, $personnelId) : null;
    $validPersonnel = $personnel
        && (bool) $personnel['is_active']
        && ($personnel['role'] === 'cleanup_personnel' || (isAdmin() && $personnelId === currentUserId()));
    if (!$reportId || !$validPersonnel || $title === '' || $location === '') exit('Invalid task');
    createTask($pdo, $reportId, $personnelId, currentUserId(), $title, $location, $scheduledAt);
    header('Location: ../tasks.php?assigned=1'); exit;
}

if (isset($_POST['updateTaskBtn'])) {
    requireRole(['cleanup_personnel', 'admin']);
    $taskId = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? 'In Progress';
    $progress = filter_input(INPUT_POST, 'progress', FILTER_VALIDATE_INT) ?: 0;
    $notes = trim($_POST['completion_notes'] ?? '');
    $imagePath = null;
    try { $imagePath = uploadImage('completionImage', 'completions'); } catch (RuntimeException $e) { header('Location: ../tasks.php?error=upload'); exit; }
    if ($status === 'Completed' && !$imagePath) { header('Location: ../tasks.php?error=proof'); exit; }
    if (!$taskId || !updateTask($pdo, $taskId, currentUserId(), $status, $progress, $imagePath, $notes, isAdmin())) exit('Invalid task');
    header('Location: ../tasks.php?updated=1'); exit;
}

if (isset($_POST['createScheduleBtn'])) {
    requireRole(['barangay_staff', 'barangay_official', 'environmental_officer']);
    $data = ['title' => trim($_POST['title'] ?? ''), 'description' => trim($_POST['description'] ?? ''), 'location' => trim($_POST['location'] ?? ''), 'date' => trim($_POST['schedule_date'] ?? ''), 'time' => trim($_POST['schedule_time'] ?? '')];
    if ($data['title'] === '' || $data['location'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['date']) || !checkdate((int) substr($data['date'], 5, 2), (int) substr($data['date'], 8, 2), (int) substr($data['date'], 0, 4)) || !preg_match('/^\d{2}:\d{2}$/', $data['time'])) {
        header('Location: ../tasks.php?error=schedule'); exit;
    }
    createSchedule($pdo, $data, currentUserId());
    header('Location: ../tasks.php?schedule=1'); exit;
}

if (isset($_POST['updateScheduleBtn'])) {
    requireRole(['barangay_staff', 'barangay_official', 'environmental_officer']);
    $scheduleId = filter_input(INPUT_POST, 'schedule_id', FILTER_VALIDATE_INT);
    $data = ['title' => trim($_POST['title'] ?? ''), 'description' => trim($_POST['description'] ?? ''), 'location' => trim($_POST['location'] ?? ''), 'date' => trim($_POST['schedule_date'] ?? ''), 'time' => trim($_POST['schedule_time'] ?? '')];
    if (!$scheduleId || $data['title'] === '' || $data['location'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['date']) || !checkdate((int) substr($data['date'], 5, 2), (int) substr($data['date'], 8, 2), (int) substr($data['date'], 0, 4)) || !preg_match('/^\d{2}:\d{2}$/', $data['time'])) {
        header('Location: ../tasks.php?error=schedule'); exit;
    }
    if (!updateSchedule($pdo, $scheduleId, $data, currentUserId())) {
        header('Location: ../tasks.php?error=schedule'); exit;
    }
    header('Location: ../tasks.php?schedule_updated=1'); exit;
}

if (isset($_POST['cancelScheduleBtn'])) {
    requireRole(['barangay_staff', 'barangay_official', 'environmental_officer']);
    $scheduleId = filter_input(INPUT_POST, 'schedule_id', FILTER_VALIDATE_INT);
    if (!$scheduleId || !cancelSchedule($pdo, $scheduleId, currentUserId())) {
        header('Location: ../tasks.php?error=schedule'); exit;
    }
    header('Location: ../tasks.php?schedule_cancelled=1'); exit;
}

if (isset($_POST['createAnnouncementBtn'])) {
    requireRole(['barangay_staff', 'barangay_official', 'admin']);
    $data = ['title' => trim($_POST['title'] ?? ''), 'content' => trim($_POST['content'] ?? '')];
    if ($data['title'] === '' || $data['content'] === '') exit('Invalid announcement');
    createAnnouncement($pdo, $data, currentUserId());
    header('Location: ../admin.php?announcement=1'); exit;
}

if (isset($_POST['markNotificationsRead'])) {
    markNotificationsRead($pdo, currentUserId());
    header('Location: ../alerts.php'); exit;
}

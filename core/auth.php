<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax'
    ]);
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: login.php?error=required');
        exit;
    }
}

function currentUserId(): int {
    return (int) $_SESSION['user_id'];
}

function currentRole(): string {
    if (($_SESSION['super_admin'] ?? false) === true) {
        return 'admin';
    }
    return $_SESSION['user_role'] ?? '';
}

function isAdmin(): bool {
    return currentRole() === 'admin';
}

function requireRole(array $roles): void {
    requireLogin();
    if (!isAdmin() && !in_array(currentRole(), $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}

function requireAdmin(): void {
    requireRole(['admin']);
}

function roleLabel(string $role): string {
    return match ($role) {
        'resident' => 'Resident',
        'barangay_staff' => 'Barangay Staff',
        'barangay_official' => 'Barangay Official',
        'cleanup_personnel' => 'Cleanup Personnel',
        'environmental_officer' => 'Environmental Officer',
        'admin' => 'Administrator',
        default => 'User'
    };
}

function roleWorkflows(): array {
    return [
        'resident' => [
            'description' => 'Reports local waste problems and follows community updates.',
            'modules' => [
                ['name' => 'Submit and track reports', 'url' => 'index.php#report-form'],
                ['name' => 'Announcements and notifications', 'url' => 'index.php#community-updates'],
                ['name' => 'Cleanup schedules', 'url' => 'tasks.php']
            ]
        ],
        'barangay_staff' => [
            'description' => 'Reviews resident concerns and coordinates cleanup work.',
            'modules' => [
                ['name' => 'Review and update reports', 'url' => 'admin.php#reports'],
                ['name' => 'Assign cleanup tasks', 'url' => 'admin.php#reports'],
                ['name' => 'Manage schedules', 'url' => 'tasks.php#schedules'],
                ['name' => 'Post announcements', 'url' => 'admin.php#announcement-form']
            ]
        ],
        'barangay_official' => [
            'description' => 'Oversees reports, cleanup progress, and barangay operations.',
            'modules' => [
                ['name' => 'View all reports', 'url' => 'admin.php#reports'],
                ['name' => 'Monitor cleanup progress', 'url' => 'tasks.php#tasks'],
                ['name' => 'Environmental analytics', 'url' => 'monitoring.php'],
                ['name' => 'Manage announcements', 'url' => 'admin.php#announcement-form'],
                ['name' => 'Manage schedules', 'url' => 'tasks.php#schedules']
            ]
        ],
        'cleanup_personnel' => [
            'description' => 'Works on assigned cleanup tasks and records completion proof.',
            'modules' => [
                ['name' => 'Assigned cleanup tasks', 'url' => 'tasks.php#tasks'],
                ['name' => 'Cleanup schedules', 'url' => 'tasks.php#schedules']
            ]
        ],
        'environmental_officer' => [
            'description' => 'Monitors recurring waste concerns and helps coordinate environmental activities.',
            'modules' => [
                ['name' => 'Waste monitoring and recurring areas', 'url' => 'monitoring.php'],
                ['name' => 'Environmental activity schedules', 'url' => 'tasks.php#schedules']
            ]
        ],
        'admin' => [
            'description' => 'Manages accounts and system activity, with access to every operational module.',
            'modules' => [
                ['name' => 'Manage users and assign roles', 'url' => 'users.php'],
                ['name' => 'Reports and review', 'url' => 'admin.php#reports'],
                ['name' => 'Tasks and schedules', 'url' => 'tasks.php'],
                ['name' => 'Environmental monitoring and analytics', 'url' => 'monitoring.php'],
                ['name' => 'System activity', 'url' => 'users.php#activity']
            ]
        ]
    ];
}

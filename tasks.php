<?php
require_once 'core/auth.php';
requireRole(['resident', 'barangay_staff', 'barangay_official', 'cleanup_personnel', 'environmental_officer', 'admin']);
require_once 'core/dbConfig.php';
require_once 'core/models.php';
$isPersonnel = currentRole() === 'cleanup_personnel';
$canUpdateTasks = $isPersonnel || isAdmin();
$canManageSchedules = isAdmin() || in_array(currentRole(), ['barangay_staff', 'barangay_official', 'environmental_officer'], true);
$tasks = in_array(currentRole(), ['resident', 'environmental_officer'], true) ? [] : getTasks($pdo, $isPersonnel ? currentUserId() : null);
$schedules = getSchedules($pdo);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Tasks &amp; Schedules</title><link rel="stylesheet" href="styles.css"></head><body>
<?php require 'core/nav.php'; ?>
<main class="app-shell">
<section class="page-heading"><div><p class="eyebrow">Field operations</p><h1>Cleanup tasks and schedules</h1></div></section>
<?php if (isset($_GET['assigned'])): ?><p class="notice success">Cleanup task assigned.</p><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><p class="notice success">Task updated.</p><?php endif; ?>
<?php if (isset($_GET['schedule'])): ?><p class="notice success">Cleanup schedule created.</p><?php endif; ?>
<?php if (isset($_GET['schedule_updated'])): ?><p class="notice success">Cleanup schedule updated.</p><?php endif; ?>
<?php if (isset($_GET['schedule_cancelled'])): ?><p class="notice success">Cleanup schedule cancelled.</p><?php endif; ?>
<?php if (isset($_GET['error'])): ?><p class="notice error"><?php echo $_GET['error'] === 'proof' ? 'Upload a completion photo before marking the task complete.' : ($_GET['error'] === 'upload' ? 'The image upload failed. Use a JPEG, PNG, or WebP image under 5 MB.' : 'The schedule could not be saved. Check the details and try again.'); ?></p><?php endif; ?>

<section class="dashboard-grid">
<?php if (!in_array(currentRole(), ['resident', 'environmental_officer'], true)): ?>
<article class="panel" id="tasks"><div class="panel-heading"><h2><?php echo $isPersonnel ? 'My assigned cleanup tasks' : 'Cleanup task progress'; ?></h2></div>
<div class="task-list">
<?php foreach ($tasks as $task): ?>
<article class="task-item"><div><span class="status <?php echo strtolower(str_replace(' ', '-', $task['status'])); ?>"><?php echo htmlspecialchars($task['status']); ?></span><h3><?php echo htmlspecialchars($task['task_title']); ?></h3><p><?php echo htmlspecialchars($task['location']); ?></p><div class="progress-track"><span style="width:<?php echo (int) $task['progress_percent']; ?>%"></span></div>
<?php if (!empty($task['image_path'])): ?><a class="evidence-link" href="uploads/reports/<?php echo rawurlencode(basename($task['image_path'])); ?>" target="_blank" rel="noopener" aria-label="Open full-size reported area photo"><img class="evidence-thumbnail" src="uploads/reports/<?php echo rawurlencode(basename($task['image_path'])); ?>" alt="Reported waste area"></a><?php endif; ?>
<?php if (!empty($task['completion_image'])): ?><a class="evidence-link" href="uploads/completions/<?php echo rawurlencode(basename($task['completion_image'])); ?>" target="_blank" rel="noopener" aria-label="Open full-size cleanup completion photo"><img class="evidence-thumbnail" src="uploads/completions/<?php echo rawurlencode(basename($task['completion_image'])); ?>" alt="Cleanup completion proof"></a><?php endif; ?>
<?php if (!empty($task['completion_notes'])): ?><p><?php echo nl2br(htmlspecialchars($task['completion_notes'])); ?></p><?php endif; ?></div>
<?php if ($canUpdateTasks): ?>
<form class="compact-form" action="core/handleForms.php" method="POST" enctype="multipart/form-data">
<input type="hidden" name="task_id" value="<?php echo (int) $task['task_id']; ?>"><input type="hidden" name="updateTaskBtn" value="1">
<select name="status"><option>In Progress</option><option>Completed</option></select>
<label>Progress %<input type="number" name="progress" min="0" max="100" value="<?php echo (int) $task['progress_percent']; ?>"></label>
<label>Completion photo<input class="image-preview-input" type="file" name="completionImage" accept="image/jpeg,image/png,image/webp"></label>
<div class="image-preview" hidden aria-live="polite"></div>
<textarea name="completion_notes" placeholder="Completion notes"></textarea><button type="submit">Update</button>
</form>
<?php endif; ?></article>
<?php endforeach; if (!$tasks): ?><p class="empty-state">No cleanup tasks assigned.</p><?php endif; ?>
</div></article>
<?php endif; ?>

<article class="panel" id="schedules"><div class="panel-heading"><h2>Upcoming cleanup schedules</h2></div>
<?php foreach ($schedules as $schedule): ?>
    <article class="schedule-item">
        <time><?php echo date('M j, Y', strtotime($schedule['schedule_date'])); ?><strong><?php echo date('g:i A', strtotime($schedule['schedule_time'])); ?></strong></time>
        <div><h3><?php echo htmlspecialchars($schedule['title']); ?></h3><p><?php echo htmlspecialchars($schedule['location']); ?></p><?php if ($schedule['description']): ?><p><?php echo nl2br(htmlspecialchars($schedule['description'])); ?></p><?php endif; ?></div>
        <?php if ($canManageSchedules): ?>
            <details><summary>Edit schedule</summary>
                <form class="compact-form" action="core/handleForms.php" method="POST">
                    <input type="hidden" name="schedule_id" value="<?php echo (int) $schedule['schedule_id']; ?>">
                    <label>Title<input name="title" value="<?php echo htmlspecialchars($schedule['title']); ?>" required></label>
                    <label>Location<input name="location" value="<?php echo htmlspecialchars($schedule['location']); ?>" required></label>
                    <label>Date<input type="date" name="schedule_date" value="<?php echo htmlspecialchars($schedule['schedule_date']); ?>" required></label>
                    <label>Time<input type="time" name="schedule_time" value="<?php echo htmlspecialchars(substr($schedule['schedule_time'], 0, 5)); ?>" required></label>
                    <label>Details<textarea name="description" rows="3"><?php echo htmlspecialchars($schedule['description'] ?? ''); ?></textarea></label>
                    <button type="submit" name="updateScheduleBtn">Save changes</button>
                </form>
                <form action="core/handleForms.php" method="POST" onsubmit="return confirm('Cancel this cleanup schedule?');">
                    <input type="hidden" name="schedule_id" value="<?php echo (int) $schedule['schedule_id']; ?>">
                    <button class="danger-button" type="submit" name="cancelScheduleBtn">Cancel schedule</button>
                </form>
            </details>
        <?php endif; ?>
    </article>
<?php endforeach; if (!$schedules): ?><p class="empty-state">No upcoming cleanup activities.</p><?php endif; ?>
<?php if ($canManageSchedules): ?><form class="stacked-form schedule-form" action="core/handleForms.php" method="POST"><h3>Add schedule</h3><label>Title<input name="title" required></label><label>Location<input name="location" required></label><div class="field-row"><label>Date<input type="date" name="schedule_date" required></label><label>Time<input type="time" name="schedule_time" required></label></div><label>Details<textarea name="description" rows="3"></textarea></label><button class="button primary" name="createScheduleBtn" type="submit">Create schedule</button></form><?php endif; ?>
</article>
</section>
</main><script src="image-preview.js"></script></body></html>

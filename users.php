<?php
require_once 'core/auth.php';
requireAdmin();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

$users = getManagedUsers($pdo);
$activities = getRecentActivity($pdo);
$roles = ['resident', 'barangay_staff', 'barangay_official', 'cleanup_personnel', 'environmental_officer', 'admin'];
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>User Management</title><link rel="stylesheet" href="styles.css"></head>
<body>
<?php require 'core/nav.php'; ?>
<main class="app-shell">
    <section class="page-heading"><div><p class="eyebrow">Administrator</p><h1>User and system management</h1></div></section>
    <?php if (isset($_GET['created'])): ?><p class="notice success">Account created.</p><?php endif; ?>
    <?php if (isset($_GET['updated'])): ?><p class="notice success">Account updated.</p><?php endif; ?>
    <?php if (isset($_GET['error'])): ?><p class="notice error"><?php echo $_GET['error'] === 'last_admin' ? 'The last active administrator cannot be deactivated or demoted.' : ($_GET['error'] === 'account_taken' ? 'That username or email is already in use.' : 'Check the account details and password.'); ?></p><?php endif; ?>

    <section class="panel">
        <h2>Add user account</h2>
        <form class="stacked-form" action="core/handleForms.php" method="POST">
            <div class="field-row"><label>Username<input name="username" minlength="3" maxlength="50" required></label><label>Email<input type="email" name="email" required></label></div>
            <div class="field-row"><label>First name<input name="first_name" required></label><label>Last name<input name="last_name" required></label></div>
            <div class="field-row"><label>Role<select name="role" required><?php foreach ($roles as $role): ?><option value="<?php echo htmlspecialchars($role); ?>"><?php echo htmlspecialchars(roleLabel($role)); ?></option><?php endforeach; ?></select></label><label>Temporary password<input type="password" name="password" minlength="6" required></label></div>
            <div class="field-row"><label>Address<input name="address"></label><label>Phone<input name="phone"></label></div>
            <button class="button primary" type="submit" name="createManagedUserBtn">Create account</button>
        </form>
    </section>

    <section class="panel table-panel">
        <h2>Accounts</h2>
        <div class="table-wrap"><table><thead><tr><th>Username</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        <?php foreach ($users as $account): ?>
            <tr>
                <td><?php echo htmlspecialchars($account['username']); ?></td>
                <td><?php echo htmlspecialchars($account['first_name'] . ' ' . $account['last_name']); ?></td>
                <td><?php echo htmlspecialchars($account['email']); ?></td>
                <td><?php echo htmlspecialchars(roleLabel($account['role'])); ?></td>
                <td><?php echo $account['is_active'] ? 'Active' : 'Inactive'; ?></td>
                <td>
                    <?php if ((int) $account['user_id'] === currentUserId()): ?>
                        <span>Your administrator account is managed from Profile.</span>
                    <?php else: ?>
                        <details><summary>Edit account</summary>
                            <form class="compact-form" action="core/handleForms.php" method="POST">
                                <input type="hidden" name="user_id" value="<?php echo (int) $account['user_id']; ?>">
                                <label>Username<input name="username" value="<?php echo htmlspecialchars($account['username']); ?>" required></label>
                                <label>First name<input name="first_name" value="<?php echo htmlspecialchars($account['first_name']); ?>" required></label>
                                <label>Last name<input name="last_name" value="<?php echo htmlspecialchars($account['last_name']); ?>" required></label>
                                <label>Email<input type="email" name="email" value="<?php echo htmlspecialchars($account['email']); ?>" required></label>
                                <label>Address<input name="address" value="<?php echo htmlspecialchars($account['address'] ?? ''); ?>"></label>
                                <label>Phone<input name="phone" value="<?php echo htmlspecialchars($account['phone'] ?? ''); ?>"></label>
                                <label>Role<select name="role"><?php foreach ($roles as $role): ?><option value="<?php echo htmlspecialchars($role); ?>" <?php echo $account['role'] === $role ? 'selected' : ''; ?>><?php echo htmlspecialchars(roleLabel($role)); ?></option><?php endforeach; ?></select></label>
                                <label>Account status<select name="is_active"><option value="1" <?php echo $account['is_active'] ? 'selected' : ''; ?>>Active</option><option value="0" <?php echo !$account['is_active'] ? 'selected' : ''; ?>>Inactive</option></select></label>
                                <label>New password (optional)<input type="password" name="password" minlength="6"></label>
                                <button type="submit" name="updateManagedUserBtn">Save account</button>
                            </form>
                        </details>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>

    <section class="panel table-panel" id="activity">
        <h2>Recent system activity</h2>
        <div class="table-wrap"><table><thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th></tr></thead><tbody>
        <?php foreach ($activities as $activity): ?><tr><td><?php echo htmlspecialchars($activity['created_at']); ?></td><td><?php echo htmlspecialchars($activity['username'] ?? 'System'); ?></td><td><?php echo htmlspecialchars($activity['action']); ?></td><td><?php echo htmlspecialchars($activity['details'] ?? ''); ?></td></tr><?php endforeach; ?>
        <?php if (!$activities): ?><tr><td colspan="4">No activity recorded.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</main>
</body>
</html>

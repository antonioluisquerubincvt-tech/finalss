<?php
require_once 'core/auth.php';
requireLogin();
require_once 'core/dbConfig.php';
require_once 'core/models.php';

$user = getUserById($pdo, currentUserId());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php require 'core/nav.php'; ?>

    <main class="app-shell">
        <section class="page-heading">
            <div>
                <h1>Profile and security</h1>
            </div>
        </section>

        <section class="dashboard-grid">
            <article class="panel">
                <h2>Personal information</h2>

                <?php if (isset($_GET['updated'])): ?>
                    <p class="notice success">Profile updated.</p>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <p class="notice error">Check your account details.</p>
                <?php endif; ?>

                <form class="stacked-form" action="core/handleForms.php" method="POST">
                    <div class="field-row">
                        <label>
                            First name
                            <input
                                name="first_name"
                                value="<?php echo htmlspecialchars($user['first_name']); ?>"
                                required
                            >
                        </label>

                        <label>
                            Last name
                            <input
                                name="last_name"
                                value="<?php echo htmlspecialchars($user['last_name']); ?>"
                                required
                            >
                        </label>
                    </div>

                    <label>
                        Email
                        <input
                            type="email"
                            name="email"
                            value="<?php echo htmlspecialchars($user['email']); ?>"
                            required
                        >
                    </label>

                    <label>
                        Address
                        <input
                            name="address"
                            value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>"
                        >
                    </label>

                    <label>
                        Phone
                        <input
                            name="phone"
                            value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                        >
                    </label>

                    <button class="button primary" type="submit" name="updateProfileBtn">
                        Save profile
                    </button>
                </form>
            </article>

            <article class="panel">
                <h2>Change password</h2>

                <?php if (isset($_GET['password'])): ?>
                    <p class="notice success">Password changed.</p>
                <?php endif; ?>

                <form class="stacked-form" action="core/handleForms.php" method="POST">
                    <label>
                        Current password
                        <input type="password" name="current_password" required>
                    </label>

                    <label>
                        New password
                        <input type="password" name="new_password" minlength="6" required>
                    </label>

                    <button class="button primary" type="submit" name="changePasswordBtn">
                        Change password
                    </button>
                </form>

            </article>
        </section>
    </main>
</body>
</html>

<?php
require_once 'core/auth.php';
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="auth-page">
<main class="auth-shell">
    <section class="auth-brand">
        <p class="login-header-label">Barangay Langkaan II</p>
        <h1>Community Waste</h1>
        <p>Create an account to report waste concerns and track your reports.</p>
    </section>
    <section class="auth-card">
        <h2>Register</h2>
        <?php if (isset($_GET['error'])): ?>
            <p class="notice error"><?php echo $_GET['error'] === 'account_taken' ? 'Username or email is already in use.' : 'Please complete valid account details.'; ?></p>
        <?php endif; ?>
        <form class="stacked-form" action="core/handleForms.php" method="POST">
            <label>Username<input name="username" pattern="[A-Za-z0-9_.-]+" minlength="3" maxlength="50" required></label>
            <div class="field-row">
                <label>First name<input name="first_name" required></label>
                <label>Last name<input name="last_name" required></label>
            </div>
            <label>Email<input type="email" name="email" required></label>
            <label>Password<input type="password" name="password" minlength="6" required></label>
            <label>Address<input name="address"></label>
            <label>Phone<input name="phone"></label>
            <button class="button primary full" type="submit" name="registerBtn">Create account</button>
        </form>
        <p class="auth-switch">Already registered? <a href="login.php">Sign in</a></p>
    </section>
</main>
</body>
</html>

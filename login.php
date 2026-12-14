<?php
require_once 'core/auth.php';
require_once 'core/dbConfig.php';
require_once 'core/models.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

ensureDefaultAdmin($pdo);
ensureDemoRoleAccounts($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="auth-page">
    <header class="login-header">
        <p class="login-header-label">Barangay Langkaan II</p>
        <h1>Community Waste</h1>
        <p>Report waste concerns and follow local cleanup activities.</p>
    </header>
    <h2 class="login-title">Login to your account</h2>

    <?php if (isset($_GET['error'])): ?>
        <p class="auth-error" role="alert">Invalid login or account access.</p>
    <?php endif; ?>

    <?php if (isset($_GET['registered'])): ?>
        <p class="notice success" role="status">Registration complete. Please log in.</p>
    <?php endif; ?>

    <form action="core/handleForms.php" method="POST">
        <p>
            <label for="login">Username or email</label>
            <input id="login" type="text" name="login" autocomplete="username" required>
        </p>
        <p>
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>
        </p>
        <p>
            <input type="submit" name="loginBtn" value="Login">
        </p>
    </form>

    <section class="demo-accounts" aria-label="Accounts">
        <h3>Accounts (password: demo123)</h3>
        <p>Administrator: <b>admin</b></p>
        <p>Barangay Staff: <b>staff</b></p>
        <p>Barangay Official: <b>official</b></p>
        <p>Cleanup Personnel: <b>cleanup</b></p>
        <p>Environmental Officer: <b>environmental</b></p>
    </section>
    <p class="auth-switch">
        <span>Don't have an account?</span>
        <a href="register.php">REGISTER</a>
    </p>
</body>
</html>

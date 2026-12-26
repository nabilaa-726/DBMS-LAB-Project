<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$error = '';

if (isLoggedIn()) {
    $user = getLoggedInUser();
    $dashboardPage = $user === null
        ? null
        : getDashboardPageForRole((string) $user['role']);

    if ($dashboardPage !== null) {
        header('Location: ' . $dashboardPage, true, 302);
        exit;
    }

    logoutSession();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid or expired form submission. Please try again.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'Email and password are required.';
        } else {
            try {
                $user = loginWithEmailAndPassword(
                    getDatabaseConnection(),
                    $email,
                    $password
                );

                if ($user === null) {
                    $error = 'Invalid email or password.';
                } else {
                    $dashboardPage = getDashboardPageForRole($user['role']);

                    if ($dashboardPage === null) {
                        logoutSession();
                        $error = 'This account does not have dashboard access.';
                    } else {
                        header('Location: ' . $dashboardPage, true, 303);
                        exit;
                    }
                }
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }
    }
}

$csrfToken = getCsrfToken();
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Smart Campus Access Control System</title>
    <link rel="stylesheet" href="app.css">
</head>
<body>
    <header>
        <h1>Smart Campus Access Control System</h1>
        <p>University Security and Access Management System</p>
    </header>

    <nav class="navbar">
        <button class="menu-button" type="button" onclick="toggleMenu()">☰</button>
        <div class="menu-links">
            <a href="login.php">Access Portal</a>
        </div>
    </nav>

    <main class="container">
        <section class="login-section">
            <h2>Login to Your Account</h2>
            <p>Access your account securely</p>

            <?php if ($error !== ''): ?>
                <p class="form-error" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form method="post" action="login.php">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                >

                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    autocomplete="username"
                    required
                >

                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >

                <p class="role-note">Your account role determines which dashboard opens.</p>
                <button type="submit">Login</button>
            </form>
        </section>
    </main>

    <footer>
        <p>DBMS Lab Project | United International University</p>
    </footer>

    <script>
        function toggleMenu() {
            document.querySelector(".menu-links").classList.toggle("show");
        }
    </script>
</body>
</html>

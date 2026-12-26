<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$error = '';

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
                $user = loginWithEmailAndPassword(getDatabaseConnection(), $email, $password);

                if ($user === null) {
                    $error = 'Invalid email or password.';
                }
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }
    }
}

$user = getLoggedInUser();
$csrfToken = getCsrfToken();

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backend Login Test</title>
</head>
<body>
    <h1>Smart Campus - Backend Login Test</h1>

    <?php if ($user !== null): ?>
        <h2>Logged in</h2>
        <p><strong>Name:</strong> <?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Role:</strong> <?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?></p>

        <h3>Role checks</h3>
        <ul>
            <?php foreach (getSupportedUserRoles() as $role): ?>
                <li>
                    <?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>:
                    <?= in_array($user['role'], [$role], true) ? 'authorized' : 'not authorized' ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <p><a href="logout.php">Logout</a></p>
    <?php else: ?>
        <?php if ($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" action="login_test.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <p>
                <label for="email">Email</label><br>
                <input type="email" id="email" name="email" autocomplete="email" required>
            </p>

            <p>
                <label for="password">Password</label><br>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </p>

            <button type="submit">Login</button>
        </form>
    <?php endif; ?>
</body>
</html>

<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';

const SUPPORTED_USER_ROLES = ['Admin', 'Student', 'Faculty', 'Staff', 'Security'];

function getSupportedUserRoles(): array
{
    return SUPPORTED_USER_ROLES;
}

function getDashboardPageForRole(string $role): ?string
{
    $pages = [
        'Admin' => 'admin_dashboard.php',
        'Student' => 'student_dashboard.php',
        'Faculty' => 'faculty_dashboard.php',
        'Staff' => 'staff_dashboard.php',
        'Security' => 'security_dashboard.php',
    ];

    return $pages[$role] ?? null;
}

function loginWithEmailAndPassword(
    PDO $pdo,
    string $email,
    string $password
): ?array {
    $email = strtolower(trim($email));

    $statement = $pdo->prepare(
        'SELECT user_id, full_name, email, password_hash, user_role
         FROM users
         WHERE email = :email
         LIMIT 1'
    );
    $statement->execute(['email' => $email]);
    $user = $statement->fetch();

    if (!$user || $user['password_hash'] === null) {
        return null;
    }

    if (!in_array($user['user_role'], SUPPORTED_USER_ROLES, true)) {
        return null;
    }

    if (!password_verify($password, (string) $user['password_hash'])) {
        return null;
    }

    if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $update = $pdo->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE user_id = :user_id'
        );
        $update->execute([
            'password_hash' => $newHash,
            'user_id' => $user['user_id'],
        ]);
    }

    startSecureSession();
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'user_id' => (int) $user['user_id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['user_role'],
    ];
    $_SESSION['last_activity'] = time();

    return $_SESSION['user'];
}

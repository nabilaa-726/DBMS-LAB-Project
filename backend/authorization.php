<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function requireLogin(): array
{
    $user = getLoggedInUser();

    if ($user === null) {
        http_response_code(401);
        header('Location: login_test.php');
        exit;
    }

    return $user;
}

function requireRole(array $allowedRoles): array
{
    $user = requireLogin();
    $role = (string) $user['role'];

    if (
        !in_array($role, SUPPORTED_USER_ROLES, true)
        || !in_array($role, $allowedRoles, true)
    ) {
        http_response_code(403);
        echo '<h1>403 Forbidden</h1>';
        echo '<p>You do not have permission to access this page.</p>';
        exit;
    }

    return $user;
}

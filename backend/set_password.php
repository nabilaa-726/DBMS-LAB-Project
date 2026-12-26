<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This password setup script may only be run from the command line.\n");
}

require_once __DIR__ . '/db.php';

$pdo = getDatabaseConnection();

$statement = $pdo->query(
    "SELECT user_id, full_name, email
     FROM users
     WHERE password_hash IS NULL
     ORDER BY user_id"
);
$users = $statement->fetchAll();

if (!$users) {
    echo "There are no local test users with a NULL password_hash.\n";
    exit(0);
}

echo "Users that need passwords:\n";
foreach ($users as $user) {
    echo sprintf(
        "%d. %s <%s>\n",
        $user['user_id'],
        $user['full_name'],
        $user['email']
    );
}

echo "\nEnter the email address to update: ";
$email = trim((string) fgets(STDIN));

$selected = null;
foreach ($users as $user) {
    if (strtolower($user['email']) === strtolower($email)) {
        $selected = $user;
        break;
    }
}

if ($selected === null) {
    echo "The email does not belong to a user with a NULL password.\n";
    exit(1);
}

echo "Enter the new password: ";
$password = trim((string) fgets(STDIN));
echo "Enter the new password again: ";
$confirmation = trim((string) fgets(STDIN));

if ($password === '' || strlen($password) < 8) {
    echo "Password must contain at least 8 characters.\n";
    exit(1);
}

if (!hash_equals($password, $confirmation)) {
    echo "Passwords do not match.\n";
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

if ($hash === false) {
    echo "Password hashing failed.\n";
    exit(1);
}

$update = $pdo->prepare(
    'UPDATE users SET password_hash = :password_hash WHERE user_id = :user_id'
);
$update->execute([
    'password_hash' => $hash,
    'user_id' => $selected['user_id'],
]);

echo "Password updated successfully for " . $selected['email'] . ".\n";

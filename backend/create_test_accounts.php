<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This account setup script may only be run from the command line.\n");
}

require_once __DIR__ . '/db.php';

const TEST_ACCOUNT_ROLES = ['Admin', 'Faculty'];
const PASSWORD_ROLES_TO_SET = ['Staff', 'Security'];

function readInput(string $prompt): string
{
    echo $prompt;
    $input = fgets(STDIN);

    if ($input === false) {
        throw new RuntimeException('Could not read input from the terminal.');
    }

    return trim($input);
}

function readPassword(string $prompt): string
{
    echo $prompt;
    $input = fgets(STDIN);

    if ($input === false) {
        throw new RuntimeException('Could not read the password from the terminal.');
    }

    return rtrim($input, "\r\n");
}

function getConfirmedPassword(string $role, string $email): string
{
    $password = readPassword("Temporary password for {$role} ({$email}): ");
    $confirmation = readPassword('Re-enter the temporary password: ');

    if (strlen($password) < 8) {
        throw new RuntimeException('Temporary passwords must be at least 8 characters.');
    }

    if (!hash_equals($password, $confirmation)) {
        throw new RuntimeException('The passwords did not match.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    unset($password, $confirmation);

    if ($hash === false) {
        throw new RuntimeException('Password hashing failed.');
    }

    return $hash;
}

function getUserCountForRole(PDO $pdo, string $role): int
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM users WHERE user_role = :user_role'
    );
    $statement->execute(['user_role' => $role]);

    return (int) $statement->fetchColumn();
}

try {
    $pdo = getDatabaseConnection();
    $database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

    if ($database !== 'smart_campus_db') {
        throw new RuntimeException(
            'Connected to "' . $database . '", not the required smart_campus_db.'
        );
    }

    $accountsToCreate = [];
    foreach (TEST_ACCOUNT_ROLES as $role) {
        if (getUserCountForRole($pdo, $role) === 0) {
            $accountsToCreate[] = $role;
        }
    }

    $statement = $pdo->prepare(
        'SELECT user_id, full_name, email, user_role
         FROM users
         WHERE user_role IN (?, ?)
           AND password_hash IS NULL
         ORDER BY user_role, user_id'
    );
    $statement->execute(PASSWORD_ROLES_TO_SET);
    $accountsNeedingPasswords = $statement->fetchAll();

    if ($accountsToCreate === [] && $accountsNeedingPasswords === []) {
        echo "No missing Admin/Faculty test accounts or NULL Staff/Security passwords found.\n";
        exit(0);
    }

    $plannedAccounts = [];
    foreach ($accountsToCreate as $role) {
        echo "\nNo {$role} account exists. Enter details for a new local test account.\n";
        $fullName = readInput('Full name: ');
        $email = strtolower(readInput('Email address: '));

        if ($fullName === '' || strlen($fullName) > 100) {
            throw new RuntimeException('Name must contain 1 to 100 characters.');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 120) {
            throw new RuntimeException('Enter a valid email address (maximum 120 characters).');
        }

        $emailCheck = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $emailCheck->execute(['email' => $email]);
        if ((int) $emailCheck->fetchColumn() !== 0) {
            throw new RuntimeException('That email address is already in use.');
        }

        $plannedAccounts[] = [
            'role' => $role,
            'full_name' => $fullName,
            'email' => $email,
            'password_hash' => getConfirmedPassword($role, $email),
        ];
    }

    $plannedPasswordUpdates = [];
    foreach ($accountsNeedingPasswords as $account) {
        echo sprintf(
            "\nSetting a password for existing %s account %s <%s>.\n",
            $account['user_role'],
            $account['full_name'],
            $account['email']
        );

        $plannedPasswordUpdates[] = [
            'user_id' => (int) $account['user_id'],
            'user_role' => $account['user_role'],
            'email' => $account['email'],
            'password_hash' => getConfirmedPassword(
                $account['user_role'],
                $account['email']
            ),
        ];
    }

    echo "\nReview: create " . count($plannedAccounts)
        . " account(s), set " . count($plannedPasswordUpdates)
        . " previously NULL password(s).\n";
    echo "Existing users and non-NULL passwords will not be changed.\n";
    echo "Type APPLY to continue, or anything else to cancel: ";

    $confirmation = trim((string) fgets(STDIN));
    if ($confirmation !== 'APPLY') {
        echo "Cancelled. No database changes were made.\n";
        exit(0);
    }

    $pdo->beginTransaction();

    $insert = $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, user_role)
         VALUES (:full_name, :email, :password_hash, :user_role)'
    );

    foreach ($plannedAccounts as $account) {
        if (getUserCountForRole($pdo, $account['role']) !== 0) {
            throw new RuntimeException(
                'An account for ' . $account['role']
                . ' was added while setup was in progress. No planned changes were saved.'
            );
        }

        $insert->execute([
            'full_name' => $account['full_name'],
            'email' => $account['email'],
            'password_hash' => $account['password_hash'],
            'user_role' => $account['role'],
        ]);
    }

    $update = $pdo->prepare(
        'UPDATE users
         SET password_hash = :password_hash
         WHERE user_id = :user_id
           AND user_role = :user_role
           AND password_hash IS NULL'
    );

    foreach ($plannedPasswordUpdates as $account) {
        $update->execute([
            'password_hash' => $account['password_hash'],
            'user_id' => $account['user_id'],
            'user_role' => $account['user_role'],
        ]);

        if ($update->rowCount() !== 1) {
            throw new RuntimeException(
                'A password target changed before it could be updated. '
                . 'No planned changes were saved.'
            );
        }
    }

    $pdo->commit();

    foreach ($plannedAccounts as $account) {
        echo "Created " . $account['role'] . " test account: "
            . $account['email'] . PHP_EOL;
    }

    foreach ($plannedPasswordUpdates as $account) {
        echo "Set password for existing "
            . $account['user_role'] . " account: "
            . $account['email'] . PHP_EOL;
    }
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, 'Account setup failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

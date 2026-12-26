<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This migration may only be run from the command line.\n");
}

require_once __DIR__ . '/db.php';

const TARGET_DATABASE = 'smart_campus_db';
const TARGET_ROLES = ['Admin', 'Student', 'Faculty', 'Staff', 'Security'];

function stopMigration(string $message): void
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

function escapeMysqlOptionValue(string $value): string
{
    if (str_contains($value, "\n") || str_contains($value, "\r")) {
        stopMigration('Database settings may not contain line breaks.');
    }

    return str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
}

function getPasswordFingerprint(PDO $pdo): string
{
    $context = hash_init('sha256');
    $statement = $pdo->query(
        'SELECT user_id, password_hash FROM users ORDER BY user_id'
    );

    while ($user = $statement->fetch()) {
        $passwordHash = $user['password_hash'] === null
            ? "\1"
            : "\0" . $user['password_hash'];
        hash_update(
            $context,
            (string) $user['user_id'] . "\0" . $passwordHash . "\n"
        );
    }

    return hash_final($context);
}

function createDatabaseBackup(string $database): string
{
    $backupDirectory = getenv('DB_BACKUP_DIR')
        ?: 'D:\\xampp\\backups\\smart_campus_db';
    $dumpExecutable = getenv('MYSQLDUMP_PATH')
        ?: 'D:\\xampp\\mysql\\bin\\mysqldump.exe';

    if (!is_file($dumpExecutable)) {
        stopMigration('mysqldump was not found. Set MYSQLDUMP_PATH to its full path.');
    }

    if (!is_dir($backupDirectory)
        && !mkdir($backupDirectory, 0700, true)
        && !is_dir($backupDirectory)
    ) {
        stopMigration('Could not create the backup directory: ' . $backupDirectory);
    }

    $realBackupDirectory = realpath($backupDirectory);
    $repositoryRoot = realpath(dirname(__DIR__));

    if ($realBackupDirectory === false || $repositoryRoot === false) {
        stopMigration('Could not resolve the backup directory or repository path.');
    }

    $backupPrefix = rtrim(strtolower($realBackupDirectory), '\\/')
        . DIRECTORY_SEPARATOR;
    $repositoryPrefix = rtrim(strtolower($repositoryRoot), '\\/')
        . DIRECTORY_SEPARATOR;

    if (
        strtolower($realBackupDirectory) === strtolower($repositoryRoot)
        || str_starts_with($backupPrefix, $repositoryPrefix)
    ) {
        stopMigration('The database backup directory must be outside the repository.');
    }

    $backupFile = $realBackupDirectory
        . DIRECTORY_SEPARATOR
        . 'smart_campus_db_' . date('Ymd_His') . '.sql';

    if (file_exists($backupFile)) {
        stopMigration('The backup file already exists; refusing to overwrite it.');
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $username = getenv('DB_USER') ?: 'root';
    $password = getenv('DB_PASS') ?: '';

    $defaultsFile = tempnam(sys_get_temp_dir(), 'campus-db-');
    if ($defaultsFile === false) {
        stopMigration('Could not create a temporary MySQL options file.');
    }

    $options = "[client]\n"
        . 'host="' . escapeMysqlOptionValue($host) . '"' . "\n"
        . 'user="' . escapeMysqlOptionValue($username) . '"' . "\n"
        . 'password="' . escapeMysqlOptionValue($password) . '"' . "\n";

    if (file_put_contents($defaultsFile, $options, LOCK_EX) === false) {
        unlink($defaultsFile);
        stopMigration('Could not write the temporary MySQL options file.');
    }
    chmod($defaultsFile, 0600);

    $command = escapeshellarg($dumpExecutable)
        . ' ' . escapeshellarg('--defaults-extra-file=' . $defaultsFile)
        . ' --single-transaction --routines --triggers --events'
        . ' ' . escapeshellarg('--result-file=' . $backupFile)
        . ' ' . escapeshellarg($database);

    try {
        $process = proc_open(
            $command,
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes
        );

        if (!is_resource($process)) {
            stopMigration('Could not start mysqldump.');
        }

        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $errorOutput = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
    } finally {
        if (file_exists($defaultsFile)) {
            unlink($defaultsFile);
        }
    }

    if ($exitCode !== 0 || !is_file($backupFile) || filesize($backupFile) === 0) {
        if (is_file($backupFile)) {
            unlink($backupFile);
        }

        stopMigration(
            "mysqldump failed. "
            . trim((string) $errorOutput . ' ' . (string) $output)
        );
    }

    return $backupFile;
}

function ensureFacultyTable(PDO $pdo): void
{
    $exists = (bool) $pdo->query(
        "SELECT COUNT(*)
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'faculty'"
    )->fetchColumn();

    if (!$exists) {
        $pdo->exec(
            'CREATE TABLE faculty (
                faculty_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL UNIQUE,
                faculty_code VARCHAR(30) NOT NULL UNIQUE,
                department VARCHAR(80) NOT NULL,
                designation VARCHAR(80) NOT NULL,
                CONSTRAINT fk_faculty_user
                    FOREIGN KEY (user_id) REFERENCES users(user_id)
                    ON DELETE CASCADE
            )'
        );
        echo "Created the missing faculty table.\n";
        return;
    }

    $columns = $pdo->query('SHOW COLUMNS FROM faculty')->fetchAll(PDO::FETCH_COLUMN);
    $requiredColumns = [
        'faculty_id',
        'user_id',
        'faculty_code',
        'department',
        'designation',
    ];

    if (array_diff($requiredColumns, $columns) !== []) {
        stopMigration(
            'A faculty table already exists but does not match the expected schema; '
            . 'it was left unchanged.'
        );
    }

    echo "The faculty table already exists; left it unchanged.\n";
}

try {
    $pdo = getDatabaseConnection();
} catch (RuntimeException $exception) {
    stopMigration($exception->getMessage());
}

$database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
if ($database !== TARGET_DATABASE) {
    stopMigration(
        'Connected to "' . $database . '", not the required "' . TARGET_DATABASE . '".'
    );
}

$roles = $pdo->query('SELECT DISTINCT user_role FROM users')->fetchAll(PDO::FETCH_COLUMN);
$roleMap = [
    'admin' => 'Admin',
    'student' => 'Student',
    'faculty' => 'Faculty',
    'staff' => 'Staff',
    'officer' => 'Security',
    'security' => 'Security',
];

foreach ($roles as $role) {
    if (!array_key_exists(strtolower((string) $role), $roleMap)) {
        stopMigration(
            'Found an unsupported existing role "' . $role
            . '". No database changes were made.'
        );
    }
}

$facultyExists = (bool) $pdo->query(
    "SELECT COUNT(*)
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'faculty'"
)->fetchColumn();

if ($facultyExists) {
    $facultyColumns = $pdo->query('SHOW COLUMNS FROM faculty')
        ->fetchAll(PDO::FETCH_COLUMN);
    $requiredColumns = [
        'faculty_id',
        'user_id',
        'faculty_code',
        'department',
        'designation',
    ];

    if (array_diff($requiredColumns, $facultyColumns) !== []) {
        stopMigration(
            'A faculty table already exists but does not match the expected schema. '
            . 'No database changes were made.'
        );
    }
}

$userCountBefore = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$passwordFingerprintBefore = getPasswordFingerprint($pdo);
$backupFile = createDatabaseBackup($database);

echo "Backup created: " . $backupFile . PHP_EOL;
echo "This migration will map officer to Security, normalize role capitalization, "
    . "and create faculty only if it is missing.\n";
echo "No user rows or password hashes are intentionally changed.\n";
echo "Type APPLY to continue, or anything else to stop: ";

$confirmation = trim((string) fgets(STDIN));
if ($confirmation !== 'APPLY') {
    echo "Migration cancelled. The backup was kept; no database changes were made.\n";
    exit(0);
}

$pdo->exec(
    "ALTER TABLE users
     MODIFY user_role VARCHAR(20) NOT NULL DEFAULT 'Student'"
);

$update = $pdo->prepare(
    'UPDATE users
     SET user_role = :new_role
     WHERE LOWER(user_role) = :old_role'
);
foreach ($roleMap as $oldRole => $newRole) {
    $update->execute([
        'new_role' => $newRole,
        'old_role' => $oldRole,
    ]);
}

$pdo->exec(
    "ALTER TABLE users
     MODIFY user_role
     ENUM('Admin', 'Student', 'Faculty', 'Staff', 'Security')
     NOT NULL DEFAULT 'Student'"
);

ensureFacultyTable($pdo);

$userCountAfter = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$passwordFingerprintAfter = getPasswordFingerprint($pdo);
$finalRoles = $pdo->query('SELECT DISTINCT user_role FROM users')
    ->fetchAll(PDO::FETCH_COLUMN);

if (
    $userCountAfter !== $userCountBefore
    || !hash_equals($passwordFingerprintBefore, $passwordFingerprintAfter)
    || array_diff($finalRoles, TARGET_ROLES) !== []
) {
    stopMigration(
        'Post-migration verification failed. Keep the backup and inspect the database '
        . 'before making further changes.'
    );
}

echo "Migration completed and verified.\n";
echo "User count and password hashes are unchanged; roles now use the five target values.\n";

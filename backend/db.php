<?php

declare(strict_types=1);

/**
 * Creates a PDO connection to the local Smart Campus database.
 *
 * XAMPP default values are convenient for local development.
 * Override them with environment variables in production:
 * DB_HOST, DB_NAME, DB_USER, and DB_PASS.
 */
function getDatabaseConnection(): PDO
{
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $database = getenv('DB_NAME') ?: 'smart_campus_db';
    $username = getenv('DB_USER') ?: 'root';
    $password = getenv('DB_PASS') ?: '';

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=utf8mb4',
        $host,
        $database
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        return new PDO($dsn, $username, $password, $options);
    } catch (PDOException $exception) {
        throw new RuntimeException(
            'Database connection failed. Check that MySQL is running and the database settings are correct.',
            0,
            $exception
        );
    }
}

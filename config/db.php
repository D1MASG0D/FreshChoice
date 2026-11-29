<?php
/**
 * The one and only database connection.
 *
 * These settings belong to the database design we agreed to use
 * (database/schema.sql, imported through phpMyAdmin or the mariadb client).
 * Change the four values below when the project is uploaded to a real host,
 * and keep this file out of git wherever it holds a real password.
 */

$host     = 'localhost';
$dbname   = 'freshchoice_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

/**
 * Returns the shared connection.
 *
 * The front controller builds every controller with this, so the whole
 * request uses one PDO instance. Turning off emulated prepares above means
 * real prepared statements reach MariaDB, which is what blocks SQL injection.
 */
function db(): PDO
{
    global $pdo;

    return $pdo;
}

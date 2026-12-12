<?php
/**
 * Database Connection Configuration (Core PHP PDO for MySQL 8+)
 * Supports config/local.php (XAMPP) and Railway env vars (MYSQLHOST / MYSQL_URL / DB_*).
 */

declare(strict_types=1);

require_once __DIR__ . '/app.php';

$localConfigPath = __DIR__ . '/local.php';
$localConfig = is_file($localConfigPath) ? (array) require $localConfigPath : [];

$parsedUrl = [];
$rawMysqlUrl = getenv('MYSQL_URL') ?: (getenv('DATABASE_URL') ?: '');
if ($rawMysqlUrl !== '') {
    $parts = parse_url($rawMysqlUrl);
    if (is_array($parts)) {
        $parsedUrl = [
            'host' => $parts['host'] ?? null,
            'port' => $parts['port'] ?? null,
            'name' => isset($parts['path']) ? ltrim((string) $parts['path'], '/') : null,
            'user' => $parts['user'] ?? null,
            'pass' => $parts['pass'] ?? null,
        ];
    }
}

define('DB_HOST', (string) ($localConfig['db_host'] ?? (getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: ($parsedUrl['host'] ?? '127.0.0.1')))));
define('DB_PORT', (int) ($localConfig['db_port'] ?? (getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: ($parsedUrl['port'] ?? 3306)))));
define('DB_NAME', (string) ($localConfig['db_name'] ?? (getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: ($parsedUrl['name'] ?? 'crop_weather_advisory')))));
define('DB_USER', (string) ($localConfig['db_user'] ?? (getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: ($parsedUrl['user'] ?? 'root')))));
define('DB_PASS', (string) ($localConfig['db_pass'] ?? (getenv('DB_PASS') !== false ? getenv('DB_PASS') : (getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : ($parsedUrl['pass'] ?? '')))));
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO instance configured for strict prepared statements.
 *
 * @throws PDOException When the database connection fails.
 */
function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    $pdo->exec("SET time_zone = '+05:30'");

    return $pdo;
}

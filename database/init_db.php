<?php
/**
 * Railway / Container Database Initializer
 * Waits for MySQL, creates schema tables in the target DB if missing,
 * runs seed.sql, and creates initial demo accounts if users table is empty.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../config/database.php';

function splitSqlStatements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $len = strlen($sql);
    $inSingle = false;
    $inDouble = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = $i + 1 < $len ? $sql[$i + 1] : '';

        // Skip -- line comments outside quotes
        if (!$inSingle && !$inDouble && $ch === '-' && $next === '-') {
            while ($i < $len && $sql[$i] !== "\n") {
                $i++;
            }
            continue;
        }

        // Skip /* ... */ block comments outside quotes
        if (!$inSingle && !$inDouble && $ch === '/' && $next === '*') {
            $i += 2;
            while ($i + 1 < $len && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                $i++;
            }
            $i++;
            continue;
        }

        if ($ch === "'" && !$inDouble) {
            if ($i > 0 && $sql[$i - 1] === '\\') {
                // escaped
            } else {
                $inSingle = !$inSingle;
            }
        } elseif ($ch === '"' && !$inSingle) {
            if ($i > 0 && $sql[$i - 1] === '\\') {
                // escaped
            } else {
                $inDouble = !$inDouble;
            }
        }

        if ($ch === ';' && !$inSingle && !$inDouble) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
        } else {
            $buffer .= $ch;
        }
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }
    return $statements;
}

function runSqlFile(PDO $pdo, string $filePath): void
{
    $raw = file_get_contents($filePath);
    if ($raw === false) {
        throw new RuntimeException('Unable to read SQL file: ' . $filePath);
    }

    foreach (splitSqlStatements($raw) as $stmt) {
        if (preg_match('/^\s*(CREATE\s+DATABASE|USE\s+)/i', $stmt)) {
            continue;
        }
        $pdo->exec($stmt);
    }
}

$maxAttempts = 15;
$pdo = null;
for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
    try {
        $pdo = getDBConnection();
        break;
    } catch (Throwable $e) {
        fwrite(STDERR, "[init_db] Waiting for MySQL ({$attempt}/{$maxAttempts}): {$e->getMessage()}\n");
        sleep(2);
    }
}

if (!$pdo instanceof PDO) {
    fwrite(STDERR, "[init_db] Could not connect to MySQL; skipping auto-init.\n");
    exit(0);
}

$hasUsers = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
if (!$hasUsers) {
    fwrite(STDOUT, "[init_db] Importing schema.sql into " . DB_NAME . "...\n");
    runSqlFile($pdo, __DIR__ . '/schema.sql');

    fwrite(STDOUT, "[init_db] Importing seed.sql...\n");
    runSqlFile($pdo, __DIR__ . '/seed.sql');

    fwrite(STDOUT, "[init_db] Seeding initial demo accounts...\n");
    require __DIR__ . '/seed_users.php';
} else {
    // Ensure password_resets table exists on upgrades
    runSqlFile($pdo, __DIR__ . '/migrations/002_password_resets.sql');
    fwrite(STDOUT, "[init_db] Database already initialized.\n");
}

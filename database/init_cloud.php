<?php
declare(strict_types=1);

/**
 * RankGrow first-run cloud initialization (idempotent, non-destructive).
 *
 * For hosts where importing SQL by hand is impractical (e.g. Render +
 * TiDB Cloud). Run automatically by the Docker entrypoint on every boot,
 * or manually:
 *
 *   php database/init_cloud.php
 *
 * What it does, using the DB_* environment variables:
 *   1. Connects (with TLS when DB_SSL=true), retrying a few times so a
 *      briefly-unavailable database does not crash-loop the container.
 *   2. Creates the configured database if it does not exist and the
 *      user is allowed to (TiDB Cloud root can).
 *   3. Imports database/schema.sql only when tables are missing
 *      (CREATE TABLE IF NOT EXISTS; existing data is never dropped).
 *   4. Imports database/seed.sql only when the plans table is empty,
 *      so admin edits to plans/categories are never overwritten.
 *   5. If ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD are set and no
 *      admin account exists yet, creates the first admin (password
 *      stored hashed, never logged). Remove ADMIN_PASSWORD from the
 *      environment after the first successful boot.
 *
 * Individual statement errors are collected and reported; the script
 * exits non-zero only when it could not connect at all. The Docker
 * entrypoint ignores failures so Apache still starts.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

$config = require dirname(__DIR__) . '/app/config/config.php';
$db = $config['db'];

function log_line(string $message): void
{
    fwrite(STDOUT, '[RankGrow init] ' . $message . PHP_EOL);
}

function pdo_options(array $db): array
{
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 10,
    ];
    if (!empty($db['ssl'])) {
        $ca = (string) ($db['ssl_ca'] ?? '');
        if ($ca !== '' && is_file($ca)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
        }
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
    }
    return $options;
}

/** Split a .sql file into statements, respecting single-quoted strings. */
function split_sql(string $sql): array
{
    // Strip -- line comments (our SQL files use them; no '--' in strings).
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $statements = [];
    $buffer = '';
    $inString = false;
    $length = strlen($sql);
    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        if ($inString) {
            $buffer .= $char;
            if ($char === '\\' && $i + 1 < $length) {
                $buffer .= $sql[++$i];
            } elseif ($char === "'") {
                if ($i + 1 < $length && $sql[$i + 1] === "'") {
                    $buffer .= $sql[++$i]; // escaped '' inside string
                } else {
                    $inString = false;
                }
            }
            continue;
        }
        if ($char === "'") {
            $inString = true;
            $buffer .= $char;
        } elseif ($char === ';') {
            $statement = trim($buffer);
            if ($statement !== '') {
                $statements[] = $statement;
            }
            $buffer = '';
        } else {
            $buffer .= $char;
        }
    }
    $statement = trim($buffer);
    if ($statement !== '') {
        $statements[] = $statement;
    }
    return $statements;
}

/**
 * Run statements one by one, collecting errors instead of aborting.
 * CREATE DATABASE / USE lines are skipped: the database is created and
 * selected from the DB_* environment, whatever its configured name is.
 */
function run_sql_file(PDO $pdo, string $path): array
{
    $sql = (string) file_get_contents($path);
    $errors = [];
    foreach (split_sql($sql) as $statement) {
        if (preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $statement)) {
            continue;
        }
        try {
            $pdo->exec($statement);
        } catch (PDOException $ex) {
            $errors[] = substr(preg_replace('/\s+/', ' ', $statement) ?? '', 0, 80)
                . '... => ' . $ex->getMessage();
        }
    }
    return $errors;
}

$host = (string) $db['host'];
$port = (string) $db['port'];
$database = (string) $db['database'];
if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
    fwrite(STDERR, "[RankGrow init] Invalid DB_DATABASE name.\n");
    exit(1);
}

// 1. Connect without a database selected, with retries.
$pdo = null;
$attempts = max(1, (int) env('INIT_DB_RETRIES', '6'));
for ($attempt = 1; $attempt <= $attempts; $attempt++) {
    try {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port),
            (string) $db['username'],
            (string) $db['password'],
            pdo_options($db)
        );
        break;
    } catch (PDOException $ex) {
        log_line("Database connection attempt {$attempt}/{$attempts} failed: " . $ex->getMessage());
        if ($attempt < $attempts) {
            sleep(5);
        }
    }
}
if (!$pdo instanceof PDO) {
    fwrite(STDERR, "[RankGrow init] Could not connect to the database; skipping initialization.\n");
    exit(1);
}

// 2. Create the database if permitted, then select it.
try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
} catch (PDOException $ex) {
    log_line('CREATE DATABASE not permitted or failed (continuing): ' . $ex->getMessage());
}
try {
    $pdo->exec("USE `{$database}`");
} catch (PDOException $ex) {
    fwrite(STDERR, "[RankGrow init] Cannot use database `{$database}`: " . $ex->getMessage() . "\n");
    exit(1);
}

// 3. Schema, only when tables are missing.
$schemaPath = __DIR__ . '/schema.sql';
preg_match_all('/CREATE TABLE IF NOT EXISTS\s+`?(\w+)`?/i', (string) file_get_contents($schemaPath), $m);
$expectedTables = $m[1];
$stmt = $pdo->prepare(
    'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = :schema'
);
$stmt->execute(['schema' => $database]);
$existingTables = array_column($stmt->fetchAll(), 'TABLE_NAME');
$missingTables = array_values(array_diff($expectedTables, $existingTables));

if ($missingTables === []) {
    log_line('All ' . count($expectedTables) . ' tables already exist; schema import skipped.');
} else {
    log_line('Creating missing tables: ' . implode(', ', $missingTables));
    foreach (run_sql_file($pdo, $schemaPath) as $error) {
        log_line('Schema statement error: ' . $error);
    }
}

// 4. Seed, only when plans is empty (never overwrite admin edits).
try {
    $planCount = (int) $pdo->query('SELECT COUNT(*) FROM plans')->fetchColumn();
} catch (PDOException) {
    $planCount = -1;
}
if ($planCount === 0) {
    log_line('Seeding categories, plans and blog categories.');
    foreach (run_sql_file($pdo, __DIR__ . '/seed.sql') as $error) {
        log_line('Seed statement error: ' . $error);
    }
} elseif ($planCount > 0) {
    log_line('Seed data already present; seed import skipped.');
} else {
    log_line('Plans table unavailable; seed import skipped.');
}

// 5. First admin from environment, only when no admin exists.
$adminName = trim((string) env('ADMIN_NAME', ''));
$adminEmail = trim((string) env('ADMIN_EMAIL', ''));
$adminPassword = (string) env('ADMIN_PASSWORD', '');
if ($adminName !== '' && $adminEmail !== '' && $adminPassword !== '') {
    try {
        $adminCount = (int) $pdo
            ->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")
            ->fetchColumn();
        if ($adminCount > 0) {
            log_line('An admin account already exists; ADMIN_* environment ignored.');
        } elseif (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($adminPassword) < 8) {
            log_line('ADMIN_EMAIL invalid or ADMIN_PASSWORD under 8 characters; admin not created.');
        } else {
            $hash = password_hash($adminPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
            $stmt->execute(['email' => $adminEmail]);
            $existingId = $stmt->fetchColumn();
            if ($existingId !== false) {
                $pdo->prepare(
                    "UPDATE users SET name = :name, role = 'admin', status = 'active',
                     password_hash = :hash WHERE id = :id"
                )->execute(['name' => $adminName, 'hash' => $hash, 'id' => $existingId]);
            } else {
                $pdo->prepare(
                    "INSERT INTO users (name, email, password_hash, role, status)
                     VALUES (:name, :email, :hash, 'admin', 'active')"
                )->execute(['name' => $adminName, 'email' => $adminEmail, 'hash' => $hash]);
            }
            log_line("Admin account ready for {$adminEmail}. "
                . 'Remove ADMIN_PASSWORD from the environment now.');
        }
    } catch (PDOException $ex) {
        log_line('Admin creation failed: ' . $ex->getMessage());
    }
}

log_line('Initialization finished.');

<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use PDOException;

/**
 * PDO connection singleton. All queries in this project use prepared
 * statements with bound parameters (SQL-injection protection).
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static bool $failed = false;

    public static function connection(): ?PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        if (self::$failed) {
            return null;
        }
        $db = config('db');
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $db['host'], $db['port'], $db['database']
        );
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if (!empty($db['ssl'])) {
            // Cloud MySQL providers such as TiDB Cloud require TLS.
            // Verify the server certificate against the system CA bundle
            // (ca-certificates package in the Docker image).
            $ca = (string) ($db['ssl_ca'] ?? '');
            if ($ca !== '' && is_file($ca)) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
            }
            if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
            }
        }
        try {
            self::$pdo = new PDO($dsn, $db['username'], $db['password'], $options);
        } catch (PDOException $ex) {
            self::$failed = true;
            error_log('[RankGrow] DB connection failed: ' . $ex->getMessage());
            return null;
        }
        return self::$pdo;
    }

    public static function isAvailable(): bool
    {
        return self::connection() instanceof PDO;
    }

    /** Run a prepared SELECT and return all rows ([] when DB unavailable). */
    public static function select(string $sql, array $params = []): array
    {
        $pdo = self::connection();
        if (!$pdo) {
            return [];
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function selectOne(string $sql, array $params = []): ?array
    {
        $rows = self::select($sql, $params);
        return $rows[0] ?? null;
    }

    /** Run a prepared INSERT/UPDATE/DELETE. Returns affected rows, or -1 if no DB. */
    public static function execute(string $sql, array $params = []): int
    {
        $pdo = self::connection();
        if (!$pdo) {
            return -1;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function lastInsertId(): ?string
    {
        $pdo = self::connection();
        return $pdo ? $pdo->lastInsertId() : null;
    }

    public static function count(string $table): int
    {
        // Table names are only ever hard-coded in our own code, never user input.
        $row = self::selectOne("SELECT COUNT(*) AS c FROM `{$table}`");
        return (int) ($row['c'] ?? 0);
    }
}

<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;
use Throwable;

/**
 * Thin wrapper around PDO.
 *
 * Every query in the application goes through these methods, and every one of
 * them uses a PREPARED STATEMENT: the SQL text and the user's data travel to
 * MySQL separately, so data can never be interpreted as SQL (no SQL injection).
 *
 *   DB::all('SELECT * FROM customers WHERE phone = ?', [$phone]);
 */
final class DB
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = require BASE_PATH . '/config/database.php';
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], $c['port'], $c['database'], $c['charset']);
            self::$pdo = new PDO($dsn, $c['username'], $c['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errors throw exceptions
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows as ['column' => value]
                PDO::ATTR_EMULATE_PREPARES   => false,                  // real server-side prepared statements
            ]);
            // Same character set/collation as the tables (MySQL 8 would otherwise default
            // to utf8mb4_0900_ai_ci and refuse to compare text from views and tables).
            self::$pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
            // Keep MySQL's clock in step with PHP's timezone (NOW(), CURRENT_TIMESTAMP).
            self::$pdo->exec("SET time_zone = '" . date('P') . "'");
        }
        return self::$pdo;
    }

    /** Run any statement and return the PDOStatement. */
    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $positional = array_is_list($params);   // [a, b] for "?"  or  ['id' => 1] for ":id"
        foreach ($params as $key => $value) {
            $name = $positional ? $key + 1 : ':' . ltrim((string) $key, ':');
            $stmt->bindValue($name, $value, self::type($value));
        }
        $stmt->execute();
        return $stmt;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** First column of the first row (e.g. a COUNT). */
    public static function value(string $sql, array $params = []): mixed
    {
        $v = self::run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Insert an associative array into a table and return the new id. */
    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = sprintf(
            'INSERT INTO `%s` (`%s`) VALUES (%s)',
            $table,
            implode('`, `', $cols),
            implode(', ', array_fill(0, count($cols), '?'))
        );
        self::run($sql, array_values($data));
        return (int) self::pdo()->lastInsertId();
    }

    /** Update rows: DB::update('customers', ['phone' => '07..'], 'id = ?', [5]). Returns affected rows. */
    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $set = implode(', ', array_map(fn ($c) => "`$c` = ?", array_keys($data)));
        return self::run("UPDATE `$table` SET $set WHERE $where", [...array_values($data), ...$whereParams])->rowCount();
    }

    /**
     * Run several statements as ONE unit of work. If anything throws, every change
     * is rolled back, so the database is never left half-updated
     * (e.g. stock deducted but the part not linked to the repair).
     */
    public static function transaction(callable $work): mixed
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) {        // nested call: join the outer transaction
            return $work();
        }
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function type(mixed $value): int
    {
        return match (true) {
            is_int($value)  => PDO::PARAM_INT,
            is_bool($value) => PDO::PARAM_BOOL,
            $value === null => PDO::PARAM_NULL,
            default         => PDO::PARAM_STR,
        };
    }
}

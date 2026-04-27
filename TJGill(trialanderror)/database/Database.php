<?php
/**
 * TJ Grill — Database Helper Class
 * 
 * Provides reusable query methods with prepared statements,
 * transaction management, and error logging. All database
 * interactions should go through this class.
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

require_once APP_ROOT . '/database/config.php';

class Database
{
    /** @var PDO Database connection instance */
    private PDO $pdo;

    /** @var string Path to error log file */
    private string $logFile;

    /**
     * Initialise with an existing PDO or create a new connection.
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? getDbConnection();
        $this->logFile = APP_ROOT . '/logs/error.log';
        $this->ensureLogDir();
    }

    /**
     * Get the raw PDO instance.
     */
    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    // ========================================================================
    // SELECT helpers
    // ========================================================================

    /**
     * Execute a SELECT query and return all matching rows.
     *
     * @param string $sql    SQL query with ? or :named placeholders
     * @param array  $params Bound parameter values
     * @return array         Array of associative-array rows
     */
    public function selectAll(string $sql, array $params = []): array
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            $this->logError($e, $sql, $params);
            return [];
        }
    }

    /**
     * Execute a SELECT query and return the first matching row.
     *
     * @param string $sql    SQL query
     * @param array  $params Bound parameter values
     * @return array|null    Single row or null
     */
    public function selectOne(string $sql, array $params = []): ?array
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            $this->logError($e, $sql, $params);
            return null;
        }
    }

    /**
     * Return a single column value from the first matching row.
     *
     * @param string $sql    SQL query
     * @param array  $params Bound parameter values
     * @return mixed|null    Column value or null
     */
    public function selectValue(string $sql, array $params = [])
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $value = $stmt->fetchColumn();
            return $value !== false ? $value : null;
        } catch (PDOException $e) {
            $this->logError($e, $sql, $params);
            return null;
        }
    }

    // ========================================================================
    // INSERT / UPDATE / DELETE
    // ========================================================================

    /**
     * Execute an INSERT query and return the last inserted ID.
     * 
     * NOTE: This method supports two call signatures:
     * 1. insert($sql, $params) - Raw SQL with bound parameters
     * 2. insert($table, $data) - Helper syntax (delegates to insertRow)
     *
     * @param string $sql_or_table INSERT SQL OR table name
     * @param array  $params_or_data Bound parameters OR column=>value pairs
     * @return int|false     Last insert ID or false on failure
     */
    public function insert(string $sql_or_table, array $params_or_data = [])
    {
        // If the first param doesn't contain spaces/parentheses, assume it's a table name
        // and the second param is an associative array (helper syntax)
        if (!preg_match('/[\s\(\)]/', $sql_or_table) && !empty($params_or_data)) {
            // Check if it's an associative array (has string keys)
            $firstKey = array_key_first($params_or_data);
            if (is_string($firstKey)) {
                return $this->insertRow($sql_or_table, $params_or_data);
            }
        }
        
        // Otherwise, treat as raw SQL
        try {
            $stmt = $this->pdo->prepare($sql_or_table);
            $stmt->execute($params_or_data);
            return (int) $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            $this->logError($e, $sql_or_table, $params_or_data);
            return false;
        }
    }

    /**
     * Execute an UPDATE query and return the number of affected rows.
     * 
     * NOTE: This method supports two call signatures:
     * 1. update($sql, $params) - Raw SQL with bound parameters
     * 2. update($table, $data, $where, $whereParams) - Helper syntax (delegates to updateRow)
     *
     * @param string $sql_or_table  SQL query OR table name
     * @param array  $params_or_data Bound parameters OR column=>value pairs
     * @param string|null $where    WHERE clause (only for helper syntax)
     * @param array  $whereParams   WHERE parameters (only for helper syntax)
     * @return int           Number of rows affected
     */
    public function update(string $sql_or_table, array $params_or_data = [], ?string $where = null, array $whereParams = []): int
    {
        // If $where is provided (3rd param), use helper syntax
        if ($where !== null) {
            return $this->updateRow($sql_or_table, $params_or_data, $where, $whereParams);
        }
        
        // Otherwise, use raw SQL syntax
        try {
            $stmt = $this->pdo->prepare($sql_or_table);
            $stmt->execute($params_or_data);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            $this->logError($e, $sql_or_table, $params_or_data);
            return 0;
        }
    }

    /**
     * Execute a DELETE query and return the number of affected rows.
     * 
     * NOTE: This method supports two call signatures:
     * 1. delete($sql, $params) - Raw SQL with bound parameters
     * 2. delete($table, $where, $whereParams) - Helper syntax
     *
     * @param string $sql_or_table  SQL query OR table name
     * @param string|array $where_or_params WHERE clause OR bound parameters
     * @param array  $whereParams   WHERE parameters (only for helper syntax)
     * @return int           Number of rows deleted
     */
    public function delete(string $sql_or_table, $where_or_params = [], array $whereParams = []): int
    {
        // If $where_or_params is a string (WHERE clause), use helper syntax
        if (is_string($where_or_params)) {
            $sql = "DELETE FROM {$sql_or_table} WHERE {$where_or_params}";
            return $this->update($sql, $whereParams);
        }
        
        // Otherwise, treat as raw SQL
        return $this->update($sql_or_table, $where_or_params);
    }

    /**
     * Execute an arbitrary statement (e.g. SET, ALTER).
     *
     * @param string $sql    SQL statement
     * @param array  $params Bound parameters
     * @return bool          Success flag
     */
    public function execute(string $sql, array $params = []): bool
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            $this->logError($e, $sql, $params);
            return false;
        }
    }

    // ========================================================================
    // TRANSACTION MANAGEMENT
    // ========================================================================

    /**
     * Begin a database transaction.
     */
    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    /**
     * Commit the current transaction.
     */
    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    /**
     * Roll back the current transaction.
     */
    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }

    /**
     * Execute a callable inside a transaction. Rolls back on exception.
     *
     * @param callable $callback Receives this Database instance
     * @return mixed             The callback's return value
     * @throws \Throwable        Re-throws after rollback
     */
    public function transaction(callable $callback)
    {
        $this->beginTransaction();
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->rollBack();
            $this->logError($e);
            throw $e;
        }
    }

    // ========================================================================
    // CONVENIENCE BUILDERS
    // ========================================================================

    /**
     * Build and execute a simple INSERT from an associative array.
     *
     * @param string $table  Table name
     * @param array  $data   Column => value pairs
     * @return int|false     Last insert ID or false
     */
    public function insertRow(string $table, array $data)
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        return $this->insert($sql, array_values($data));
    }

    /**
     * Build and execute a simple UPDATE from an associative array.
     *
     * @param string $table      Table name
     * @param array  $data       Column => value pairs to set
     * @param string $where      WHERE clause (e.g. "user_id = ?")
     * @param array  $whereParams Bound parameters for the WHERE clause
     * @return int               Affected rows
     */
    public function updateRow(string $table, array $data, string $where, array $whereParams = []): int
    {
        $setParts = [];
        foreach (array_keys($data) as $col) {
            $setParts[] = "{$col} = ?";
        }
        $setClause = implode(', ', $setParts);
        $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
        $params = array_merge(array_values($data), $whereParams);
        return $this->update($sql, $params);
    }

    /**
     * Count rows matching a condition.
     *
     * @param string $table Table name
     * @param string $where WHERE clause
     * @param array  $params Bound parameters
     * @return int           Row count
     */
    public function count(string $table, string $where = '1=1', array $params = []): int
    {
        $sql = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
        return (int) $this->selectValue($sql, $params);
    }

    // ========================================================================
    // ERROR LOGGING
    // ========================================================================

    /**
     * Write an error to the log file.
     */
    private function logError(\Throwable $e, string $sql = '', array $params = []): void
    {
        $message = date('[Y-m-d H:i:s]') . " DB Error: " . $e->getMessage();
        if ($sql) {
            $message .= " | SQL: " . $sql;
        }
        if ($params) {
            $message .= " | Params: " . json_encode($params);
        }
        $message .= " | Trace: " . $e->getTraceAsString() . PHP_EOL;

        error_log($message, 3, $this->logFile);
    }

    /**
     * Ensure the logs directory exists.
     */
    private function ensureLogDir(): void
    {
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }
}

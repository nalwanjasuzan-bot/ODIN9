<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Database Connection File
 * Version: 1.0.0
 * 
 * This file handles the PDO database connection and provides
 * database utility functions.
 */

// Load configuration if not already loaded
if (!defined('BASE_PATH')) {
    require_once __DIR__ . '/config.php';
}

// ============================================================
// DATABASE CONNECTION CLASS
// ============================================================

class Database {
    /**
     * @var PDO|null Singleton PDO instance
     */
    private static $instance = null;
    
    /**
     * @var array Query log for debugging
     */
    private static $queryLog = [];
    
    /**
     * @var bool Enable query logging
     */
    private static $logQueries = false;
    
    /**
     * Private constructor - prevents direct instantiation
     */
    private function __construct() {}
    
    /**
     * Get database connection instance (Singleton pattern)
     * 
     * @return PDO
     * @throws PDOException
     */
    public static function getInstance() {
        if (self::$instance === null) {
            try {
                $dsn = sprintf(
                    'mysql:host=%s;dbname=%s;charset=%s',
                    DB_HOST,
                    DB_NAME,
                    DB_CHARSET
                );
                
                self::$instance = new PDO(
                    $dsn,
                    DB_USER,
                    DB_PASS,
                    DB_OPTIONS
                );
                
                // Set connection attributes
                self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                self::$instance->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
                
                // Set timezone for connection
                self::$instance->exec("SET time_zone = '+00:00'");
                
            } catch (PDOException $e) {
                // Log the error
                $errorMsg = "Database connection failed: " . $e->getMessage();
                logMessage($errorMsg, 'critical');
                
                // Re-throw with user-friendly message
                throw new PDOException(
                    "Unable to connect to database. Please check your configuration.",
                    (int)$e->getCode(),
                    $e
                );
            }
        }
        
        return self::$instance;
    }
    
    /**
     * Enable or disable query logging
     * 
     * @param bool $enabled
     * @return void
     */
    public static function setQueryLogging($enabled = true) {
        self::$logQueries = $enabled;
    }
    
    /**
     * Get query log
     * 
     * @return array
     */
    public static function getQueryLog() {
        return self::$queryLog;
    }
    
    /**
     * Clear query log
     * 
     * @return void
     */
    public static function clearQueryLog() {
        self::$queryLog = [];
    }
    
    /**
     * Execute a query with logging
     * 
     * @param string $query SQL query
     * @param array $params Parameters for prepared statement
     * @return PDOStatement
     */
    public static function execute($query, $params = []) {
        $startTime = microtime(true);
        $db = self::getInstance();
        
        try {
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            
            // Log query if enabled
            if (self::$logQueries) {
                $endTime = microtime(true);
                $executionTime = ($endTime - $startTime) * 1000;
                
                self::$queryLog[] = [
                    'query' => $query,
                    'params' => $params,
                    'time' => round($executionTime, 2) . 'ms',
                    'timestamp' => date('Y-m-d H:i:s')
                ];
            }
            
            return $stmt;
            
        } catch (PDOException $e) {
            logMessage("Query failed: " . $e->getMessage() . " | Query: " . $query, 'error');
            throw $e;
        }
    }
    
    /**
     * Begin a transaction
     * 
     * @return bool
     */
    public static function beginTransaction() {
        return self::getInstance()->beginTransaction();
    }
    
    /**
     * Commit a transaction
     * 
     * @return bool
     */
    public static function commit() {
        return self::getInstance()->commit();
    }
    
    /**
     * Rollback a transaction
     * 
     * @return bool
     */
    public static function rollback() {
        return self::getInstance()->rollback();
    }
    
    /**
     * Get last inserted ID
     * 
     * @return string
     */
    public static function lastInsertId() {
        return self::getInstance()->lastInsertId();
    }
    
    /**
     * Get row count from a statement
     * 
     * @param PDOStatement $stmt
     * @return int
     */
    public static function rowCount($stmt) {
        return $stmt->rowCount();
    }
    
    /**
     * Fetch all rows
     * 
     * @param string $query SQL query
     * @param array $params Parameters
     * @return array
     */
    public static function fetchAll($query, $params = []) {
        $stmt = self::execute($query, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Fetch a single row
     * 
     * @param string $query SQL query
     * @param array $params Parameters
     * @return array|null
     */
    public static function fetchOne($query, $params = []) {
        $stmt = self::execute($query, $params);
        return $stmt->fetch();
    }
    
    /**
     * Fetch a single column value
     * 
     * @param string $query SQL query
     * @param array $params Parameters
     * @param int $column Column index (0-based)
     * @return mixed
     */
    public static function fetchColumn($query, $params = [], $column = 0) {
        $stmt = self::execute($query, $params);
        return $stmt->fetchColumn($column);
    }
    
    /**
     * Check if a table exists
     * 
     * @param string $tableName
     * @return bool
     */
    public static function tableExists($tableName) {
        $query = "SHOW TABLES LIKE ?";
        $result = self::fetchOne($query, [$tableName]);
        return $result !== null;
    }
    
    /**
     * Get table structure
     * 
     * @param string $tableName
     * @return array
     */
    public static function getTableStructure($tableName) {
        $query = "DESCRIBE " . self::quoteIdentifier($tableName);
        return self::fetchAll($query);
    }
    
    /**
     * Quote an identifier (table/column name)
     * 
     * @param string $identifier
     * @return string
     */
    public static function quoteIdentifier($identifier) {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
    
    /**
     * Build WHERE clause from array conditions
     * 
     * @param array $conditions Associative array [column => value]
     * @param string $operator AND or OR
     * @return array [whereClause, params]
     */
    public static function buildWhere($conditions, $operator = 'AND') {
        if (empty($conditions)) {
            return ['1=1', []];
        }
        
        $whereParts = [];
        $params = [];
        
        foreach ($conditions as $column => $value) {
            if ($value === null) {
                $whereParts[] = self::quoteIdentifier($column) . ' IS NULL';
            } else {
                $whereParts[] = self::quoteIdentifier($column) . ' = ?';
                $params[] = $value;
            }
        }
        
        $whereClause = implode(" {$operator} ", $whereParts);
        return [$whereClause, $params];
    }
    
    /**
     * Build ORDER BY clause
     * 
     * @param array $orderBy Associative array [column => direction]
     * @return string
     */
    public static function buildOrderBy($orderBy) {
        if (empty($orderBy)) {
            return '';
        }
        
        $parts = [];
        foreach ($orderBy as $column => $direction) {
            $direction = strtoupper($direction);
            if (!in_array($direction, ['ASC', 'DESC'])) {
                $direction = 'ASC';
            }
            $parts[] = self::quoteIdentifier($column) . " {$direction}";
        }
        
        return 'ORDER BY ' . implode(', ', $parts);
    }
    
    /**
     * Build LIMIT clause
     * 
     * @param int $limit
     * @param int $offset
     * @return string
     */
    public static function buildLimit($limit, $offset = 0) {
        if ($limit <= 0) {
            return '';
        }
        
        if ($offset > 0) {
            return "LIMIT {$offset}, {$limit}";
        }
        
        return "LIMIT {$limit}";
    }
    
    /**
     * Get paginated results
     * 
     * @param string $baseQuery Base SELECT query (without ORDER BY and LIMIT)
     * @param array $params Query parameters
     * @param int $page Page number (1-indexed)
     * @param int $perPage Items per page
     * @param array $orderBy Order by columns
     * @return array [data, total, page, perPage, totalPages]
     */
    public static function paginate($baseQuery, $params, $page, $perPage, $orderBy = []) {
        // Get total count
        $countQuery = preg_replace('/^SELECT\s+(.*?)\s+FROM\s+/i', 'SELECT COUNT(*) as total FROM ', $baseQuery);
        $total = self::fetchColumn($countQuery, $params);
        
        // Build pagination
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;
        $totalPages = ceil($total / $perPage);
        
        // Build full query
        $query = $baseQuery;
        if (!empty($orderBy)) {
            $query .= ' ' . self::buildOrderBy($orderBy);
        }
        $query .= ' ' . self::buildLimit($perPage, $offset);
        
        $data = self::fetchAll($query, $params);
        
        return [
            'data' => $data,
            'total' => (int)$total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int)$totalPages,
            'has_next' => $page < $totalPages,
            'has_prev' => $page > 1
        ];
    }
    
    /**
     * Close the database connection
     * 
     * @return void
     */
    public static function close() {
        self::$instance = null;
    }
}

// ============================================================
// HELPER FUNCTIONS
// ============================================================

/**
 * Get database connection (shortcut function)
 * 
 * @return PDO
 */
function db() {
    return Database::getInstance();
}

/**
 * Execute a query (shortcut function)
 * 
 * @param string $query SQL query
 * @param array $params Parameters
 * @return PDOStatement
 */
function dbExecute($query, $params = []) {
    return Database::execute($query, $params);
}

/**
 * Fetch all rows (shortcut function)
 * 
 * @param string $query SQL query
 * @param array $params Parameters
 * @return array
 */
function dbFetchAll($query, $params = []) {
    return Database::fetchAll($query, $params);
}

/**
 * Fetch one row (shortcut function)
 * 
 * @param string $query SQL query
 * @param array $params Parameters
 * @return array|null
 */
function dbFetchOne($query, $params = []) {
    return Database::fetchOne($query, $params);
}

/**
 * Fetch a single column (shortcut function)
 * 
 * @param string $query SQL query
 * @param array $params Parameters
 * @param int $column Column index
 * @return mixed
 */
function dbFetchColumn($query, $params = [], $column = 0) {
    return Database::fetchColumn($query, $params, $column);
}

/**
 * Begin a transaction (shortcut function)
 * 
 * @return bool
 */
function dbBeginTransaction() {
    return Database::beginTransaction();
}

/**
 * Commit transaction (shortcut function)
 * 
 * @return bool
 */
function dbCommit() {
    return Database::commit();
}

/**
 * Rollback transaction (shortcut function)
 * 
 * @return bool
 */
function dbRollback() {
    return Database::rollback();
}

/**
 * Get last insert ID (shortcut function)
 * 
 * @return string
 */
function dbLastInsertId() {
    return Database::lastInsertId();
}

/**
 * Paginate results (shortcut function)
 * 
 * @param string $query Base query
 * @param array $params Parameters
 * @param int $page Page number
 * @param int $perPage Items per page
 * @param array $orderBy Order by columns
 * @return array
 */
function dbPaginate($query, $params, $page, $perPage, $orderBy = []) {
    return Database::paginate($query, $params, $page, $perPage, $orderBy);
}

// ============================================================
// INITIALIZE DATABASE CONNECTION ON LOAD (Optional)
// ============================================================

// Uncomment the line below to automatically establish connection on file load
// $db = Database::getInstance();

// ============================================================
// END OF DATABASE CONNECTION FILE
// ============================================================

require_once dirname(__DIR__) . '/includes/models.php';
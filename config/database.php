<?php
/**
 * Time Shop Save - Database Configuration
 * 
 * PDO database connection singleton class.
 * 
 * @package TimeShopSave
 * @author Time Shop Save Team
 * @version 1.0.0
 */

// ─── Database Credentials ───
define('DB_HOST', 'localhost');
define('DB_NAME', 'tipmrnhl_timeshopsave');
define('DB_USER', 'tipmrnhl_timesave');
define('DB_PASS', 'SecurePass123!');
define('DB_CHARSET', 'utf8mb4');
define('DB_PORT', 3306);

/**
 * Database class - PDO Singleton
 */
class Database {
    private static ?PDO $instance = null;
    private static ?PDO $writeInstance = null;
    
    /**
     * Get database connection (read replica if available, else master)
     * 
     * @return PDO
     * @throws PDOException
     */
    public static function getInstance(): PDO {
        if (self::$instance === null) {
            self::$instance = self::connect(DB_HOST);
        }
        return self::$instance;
    }
    
    /**
     * Get write connection (always master)
     * 
     * @return PDO
     * @throws PDOException
     */
    public static function getWriteInstance(): PDO {
        if (self::$writeInstance === null) {
            self::$writeInstance = self::connect(DB_HOST);
        }
        return self::$writeInstance;
    }
    
    /**
     * Create a new PDO connection
     * 
     * @param string $host
     * @return PDO
     */
    private static function connect(string $host): PDO {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $host,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ];
        
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            return $pdo;
        } catch (PDOException $e) {
            if (APP_DEBUG) {
                die('Database Connection Failed: ' . $e->getMessage());
            }
            die('Database connection error. Please try again later.');
        }
    }
    
    /**
     * Begin a transaction
     */
    public static function beginTransaction(): void {
        self::getWriteInstance()->beginTransaction();
    }
    
    /**
     * Commit a transaction
     */
    public static function commit(): void {
        self::getWriteInstance()->commit();
    }
    
    /**
     * Rollback a transaction
     */
    public static function rollback(): void {
        if (self::getWriteInstance()->inTransaction()) {
            self::getWriteInstance()->rollBack();
        }
    }
    
    /**
     * Close all connections
     */
    public static function close(): void {
        self::$instance = null;
        self::$writeInstance = null;
    }
}

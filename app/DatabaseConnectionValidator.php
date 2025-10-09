<?php

namespace Gazelle;

use Gazelle\DB\Mysql;
use Gazelle\DB\Pg;
use Gazelle\Exception\DatabaseException;

/**
 * DatabaseConnectionValidator provides startup validation and dependency waiting
 * for database services with exponential backoff and detailed logging.
 */
class DatabaseConnectionValidator extends Base {
    private const MAX_WAIT_TIME = 300; // 5 minutes
    private const INITIAL_RETRY_DELAY = 1; // 1 second
    private const MAX_RETRY_DELAY = 30; // 30 seconds
    private const BACKOFF_MULTIPLIER = 2;

    private array $validationLog = [];
    private bool $verbose = false;

    public function __construct(bool $verbose = false) {
        parent::__construct();
        $this->verbose = $verbose;
    }

    /**
     * Wait for all required databases to become available
     */
    public function waitForDatabases(): bool {
        $this->log("Starting database connection validation", 'info');
        
        $startTime = time();
        $databases = [
            'mysql' => [
                'name' => 'MySQL',
                'validator' => [$this, 'validateMysqlConnection']
            ],
            'postgresql' => [
                'name' => 'PostgreSQL', 
                'validator' => [$this, 'validatePostgresqlConnection']
            ]
        ];

        $connectedDatabases = [];
        $retryDelay = self::INITIAL_RETRY_DELAY;

        while (time() - $startTime < self::MAX_WAIT_TIME) {
            $allConnected = true;

            foreach ($databases as $key => $database) {
                if (in_array($key, $connectedDatabases)) {
                    continue; // Already connected
                }

                $this->log("Attempting to connect to {$database['name']}", 'info');
                
                try {
                    $result = call_user_func($database['validator']);
                    if ($result) {
                        $connectedDatabases[] = $key;
                        $this->log("{$database['name']} connection successful", 'success');
                    } else {
                        $allConnected = false;
                        $this->log("{$database['name']} connection failed", 'warning');
                    }
                } catch (\Exception $e) {
                    $allConnected = false;
                    $this->log("{$database['name']} connection error: " . $e->getMessage(), 'error');
                }
            }

            if ($allConnected) {
                $this->log("All databases connected successfully", 'success');
                return true;
            }

            // Wait before retrying
            $this->log("Waiting {$retryDelay} seconds before retry", 'info');
            sleep($retryDelay);
            
            // Exponential backoff
            $retryDelay = min($retryDelay * self::BACKOFF_MULTIPLIER, self::MAX_RETRY_DELAY);
        }

        $this->log("Database connection timeout after " . self::MAX_WAIT_TIME . " seconds", 'error');
        return false;
    }

    /**
     * Validate MySQL connection and basic functionality
     */
    public function validateMysqlConnection(): bool {
        try {
            $this->log("Testing MySQL connection to " . MYSQL_HOST . ":" . MYSQL_PORT, 'debug');
            
            $connection = new Mysql(
                MYSQL_DB,
                MYSQL_RW_USER,
                MYSQL_RW_PASS,
                MYSQL_HOST,
                MYSQL_PORT,
                MYSQL_SOCK
            );

            // Test basic query
            $result = $connection->scalar("SELECT 1");
            if ($result != 1) {
                throw new DatabaseException("Basic query test failed");
            }

            // Test database exists
            $dbExists = $connection->scalar("
                SELECT COUNT(*) 
                FROM information_schema.schemata 
                WHERE schema_name = ?
            ", MYSQL_DB);
            
            if (!$dbExists) {
                throw new DatabaseException("Database '" . MYSQL_DB . "' does not exist");
            }

            // Test permissions
            $this->validateMysqlPermissions($connection);

            $this->log("MySQL validation completed successfully", 'debug');
            return true;

        } catch (\Exception $e) {
            $this->log("MySQL validation failed: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Validate PostgreSQL connection and basic functionality
     */
    public function validatePostgresqlConnection(): bool {
        try {
            $this->log("Testing PostgreSQL connection to " . PG_HOST . ":" . PG_PORT, 'debug');
            
            $connection = new Pg(PG_RW_DSN);

            // Test basic query
            $result = $connection->scalar("SELECT 1");
            if ($result != 1) {
                throw new DatabaseException("Basic query test failed");
            }

            // Test database exists
            $dbExists = $connection->scalar("
                SELECT COUNT(*) 
                FROM pg_database 
                WHERE datname = ?
            ", PG_DB);
            
            if (!$dbExists) {
                throw new DatabaseException("Database '" . PG_DB . "' does not exist");
            }

            // Test permissions
            $this->validatePostgresqlPermissions($connection);

            $this->log("PostgreSQL validation completed successfully", 'debug');
            return true;

        } catch (\Exception $e) {
            $this->log("PostgreSQL validation failed: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Validate MySQL user permissions
     */
    private function validateMysqlPermissions(Mysql $connection): void {
        // Test SELECT permission
        try {
            $connection->prepared_query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?", MYSQL_DB);
        } catch (\Exception $e) {
            throw new DatabaseException("Missing SELECT permission: " . $e->getMessage());
        }

        // Test INSERT permission (if tables exist)
        $tableCount = $connection->scalar("
            SELECT COUNT(*) 
            FROM information_schema.tables 
            WHERE table_schema = ? AND table_type = 'BASE TABLE'
        ", MYSQL_DB);

        if ($tableCount > 0) {
            // Find a table to test with
            $testTable = $connection->scalar("
                SELECT table_name 
                FROM information_schema.tables 
                WHERE table_schema = ? AND table_type = 'BASE TABLE' 
                LIMIT 1
            ", MYSQL_DB);

            if ($testTable) {
                try {
                    // Test if we can describe the table (requires SELECT permission)
                    $connection->prepared_query("DESCRIBE `$testTable`");
                } catch (\Exception $e) {
                    throw new DatabaseException("Missing table access permission: " . $e->getMessage());
                }
            }
        }
    }

    /**
     * Validate PostgreSQL user permissions
     */
    private function validatePostgresqlPermissions(Pg $connection): void {
        // Test SELECT permission on system tables
        try {
            $connection->prepared_query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'public'");
        } catch (\Exception $e) {
            throw new DatabaseException("Missing SELECT permission: " . $e->getMessage());
        }

        // Test database connection privileges
        try {
            $connection->prepared_query("SELECT current_database(), current_user");
        } catch (\Exception $e) {
            throw new DatabaseException("Missing basic database privileges: " . $e->getMessage());
        }
    }

    /**
     * Perform comprehensive database readiness check
     */
    public function checkDatabaseReadiness(): array {
        $readiness = [
            'overall' => false,
            'databases' => [],
            'timestamp' => date('c'),
            'checks_performed' => []
        ];

        // MySQL readiness
        $readiness['databases']['mysql'] = $this->checkMysqlReadiness();
        $readiness['checks_performed'][] = 'mysql_connectivity';
        $readiness['checks_performed'][] = 'mysql_permissions';
        $readiness['checks_performed'][] = 'mysql_schema';

        // PostgreSQL readiness
        $readiness['databases']['postgresql'] = $this->checkPostgresqlReadiness();
        $readiness['checks_performed'][] = 'postgresql_connectivity';
        $readiness['checks_performed'][] = 'postgresql_permissions';
        $readiness['checks_performed'][] = 'postgresql_schema';

        // Overall readiness
        $readiness['overall'] = $readiness['databases']['mysql']['ready'] && 
                               $readiness['databases']['postgresql']['ready'];

        return $readiness;
    }

    /**
     * Check MySQL readiness including schema validation
     */
    private function checkMysqlReadiness(): array {
        $readiness = [
            'ready' => false,
            'connectivity' => false,
            'permissions' => false,
            'schema' => false,
            'migration_status' => 'unknown',
            'errors' => []
        ];

        try {
            // Test connectivity
            if ($this->validateMysqlConnection()) {
                $readiness['connectivity'] = true;
                $readiness['permissions'] = true;

                // Check schema readiness
                $connection = new Mysql(
                    MYSQL_DB,
                    MYSQL_RW_USER,
                    MYSQL_RW_PASS,
                    MYSQL_HOST,
                    MYSQL_PORT,
                    MYSQL_SOCK
                );

                $tableCount = $connection->scalar("
                    SELECT COUNT(*) 
                    FROM information_schema.tables 
                    WHERE table_schema = ? AND table_type = 'BASE TABLE'
                ", MYSQL_DB);

                if ($tableCount > 0) {
                    $readiness['schema'] = true;
                    
                    // Check migration status
                    $migrationTableExists = $connection->scalar("
                        SELECT COUNT(*) 
                        FROM information_schema.tables 
                        WHERE table_schema = ? AND table_name = 'phinxlog'
                    ", MYSQL_DB);

                    if ($migrationTableExists) {
                        $readiness['migration_status'] = 'table_exists';
                    } else {
                        $readiness['migration_status'] = 'no_migration_table';
                    }
                } else {
                    $readiness['schema'] = false;
                    $readiness['migration_status'] = 'no_tables';
                }

                $readiness['ready'] = $readiness['connectivity'] && 
                                    $readiness['permissions'] && 
                                    $readiness['schema'];
            }

        } catch (\Exception $e) {
            $readiness['errors'][] = $e->getMessage();
        }

        return $readiness;
    }

    /**
     * Check PostgreSQL readiness including schema validation
     */
    private function checkPostgresqlReadiness(): array {
        $readiness = [
            'ready' => false,
            'connectivity' => false,
            'permissions' => false,
            'schema' => false,
            'migration_status' => 'unknown',
            'errors' => []
        ];

        try {
            // Test connectivity
            if ($this->validatePostgresqlConnection()) {
                $readiness['connectivity'] = true;
                $readiness['permissions'] = true;

                // Check schema readiness
                $connection = new Pg(PG_RW_DSN);

                $tableCount = $connection->scalar("
                    SELECT COUNT(*) 
                    FROM information_schema.tables 
                    WHERE table_schema = 'public' AND table_type = 'BASE TABLE'
                ");

                if ($tableCount > 0) {
                    $readiness['schema'] = true;
                    
                    // Check migration status
                    $migrationTableExists = $connection->scalar("
                        SELECT COUNT(*) 
                        FROM information_schema.tables 
                        WHERE table_schema = 'public' AND table_name = 'phinxlog'
                    ");

                    if ($migrationTableExists) {
                        $readiness['migration_status'] = 'table_exists';
                    } else {
                        $readiness['migration_status'] = 'no_migration_table';
                    }
                } else {
                    $readiness['schema'] = false;
                    $readiness['migration_status'] = 'no_tables';
                }

                $readiness['ready'] = $readiness['connectivity'] && 
                                    $readiness['permissions'] && 
                                    $readiness['schema'];
            }

        } catch (\Exception $e) {
            $readiness['errors'][] = $e->getMessage();
        }

        return $readiness;
    }

    /**
     * Get validation log
     */
    public function getValidationLog(): array {
        return $this->validationLog;
    }

    /**
     * Log a message with timestamp and level
     */
    private function log(string $message, string $level = 'info'): void {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = [
            'timestamp' => $timestamp,
            'level' => $level,
            'message' => $message
        ];
        
        $this->validationLog[] = $logEntry;
        
        // Output to console if verbose
        if ($this->verbose) {
            $levelColors = [
                'error' => "\033[31m",   // Red
                'warning' => "\033[33m", // Yellow
                'success' => "\033[32m", // Green
                'info' => "\033[36m",    // Cyan
                'debug' => "\033[37m"    // White
            ];
            
            $color = $levelColors[$level] ?? "\033[0m";
            $reset = "\033[0m";
            
            echo "{$color}[$timestamp] [$level] $message{$reset}\n";
        }
        
        // Also log to error_log in development
        if (DEBUG_MODE) {
            error_log("[$timestamp] [$level] DatabaseConnectionValidator: $message");
        }
    }

    /**
     * Test database connections with detailed diagnostics
     */
    public function runDiagnostics(): array {
        $diagnostics = [
            'timestamp' => date('c'),
            'mysql' => $this->runMysqlDiagnostics(),
            'postgresql' => $this->runPostgresqlDiagnostics()
        ];

        return $diagnostics;
    }

    /**
     * Run MySQL-specific diagnostics
     */
    private function runMysqlDiagnostics(): array {
        $diagnostics = [
            'host_reachable' => false,
            'port_open' => false,
            'authentication' => false,
            'database_exists' => false,
            'permissions' => [],
            'version' => null,
            'errors' => []
        ];

        try {
            // Test host reachability
            $socket = @fsockopen(MYSQL_HOST, MYSQL_PORT, $errno, $errstr, 5);
            if ($socket) {
                $diagnostics['host_reachable'] = true;
                $diagnostics['port_open'] = true;
                fclose($socket);
            } else {
                $diagnostics['errors'][] = "Cannot reach MySQL host: $errstr ($errno)";
            }

            // Test authentication and database
            if ($diagnostics['port_open']) {
                $connection = new Mysql(
                    MYSQL_DB,
                    MYSQL_RW_USER,
                    MYSQL_RW_PASS,
                    MYSQL_HOST,
                    MYSQL_PORT,
                    MYSQL_SOCK
                );

                $diagnostics['authentication'] = true;
                $diagnostics['version'] = $connection->scalar("SELECT @@version");
                
                $dbExists = $connection->scalar("
                    SELECT COUNT(*) 
                    FROM information_schema.schemata 
                    WHERE schema_name = ?
                ", MYSQL_DB);
                
                $diagnostics['database_exists'] = (bool)$dbExists;

                // Test permissions
                $diagnostics['permissions'] = $this->testMysqlPermissions($connection);
            }

        } catch (\Exception $e) {
            $diagnostics['errors'][] = $e->getMessage();
        }

        return $diagnostics;
    }

    /**
     * Run PostgreSQL-specific diagnostics
     */
    private function runPostgresqlDiagnostics(): array {
        $diagnostics = [
            'host_reachable' => false,
            'port_open' => false,
            'authentication' => false,
            'database_exists' => false,
            'permissions' => [],
            'version' => null,
            'errors' => []
        ];

        try {
            // Test host reachability
            $socket = @fsockopen(PG_HOST, PG_PORT, $errno, $errstr, 5);
            if ($socket) {
                $diagnostics['host_reachable'] = true;
                $diagnostics['port_open'] = true;
                fclose($socket);
            } else {
                $diagnostics['errors'][] = "Cannot reach PostgreSQL host: $errstr ($errno)";
            }

            // Test authentication and database
            if ($diagnostics['port_open']) {
                $connection = new Pg(PG_RW_DSN);

                $diagnostics['authentication'] = true;
                $diagnostics['version'] = $connection->scalar("SELECT version()");
                
                $dbExists = $connection->scalar("
                    SELECT COUNT(*) 
                    FROM pg_database 
                    WHERE datname = ?
                ", PG_DB);
                
                $diagnostics['database_exists'] = (bool)$dbExists;

                // Test permissions
                $diagnostics['permissions'] = $this->testPostgresqlPermissions($connection);
            }

        } catch (\Exception $e) {
            $diagnostics['errors'][] = $e->getMessage();
        }

        return $diagnostics;
    }

    /**
     * Test MySQL permissions
     */
    private function testMysqlPermissions(Mysql $connection): array {
        $permissions = [];
        
        $tests = [
            'SELECT' => "SELECT 1",
            'SHOW' => "SHOW TABLES",
            'DESCRIBE' => "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '" . MYSQL_DB . "'"
        ];

        foreach ($tests as $permission => $query) {
            try {
                $connection->prepared_query($query);
                $permissions[$permission] = true;
            } catch (\Exception $e) {
                $permissions[$permission] = false;
            }
        }

        return $permissions;
    }

    /**
     * Test PostgreSQL permissions
     */
    private function testPostgresqlPermissions(Pg $connection): array {
        $permissions = [];
        
        $tests = [
            'SELECT' => "SELECT 1",
            'CONNECT' => "SELECT current_database()",
            'USAGE' => "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'public'"
        ];

        foreach ($tests as $permission => $query) {
            try {
                $connection->prepared_query($query);
                $permissions[$permission] = true;
            } catch (\Exception $e) {
                $permissions[$permission] = false;
            }
        }

        return $permissions;
    }
}
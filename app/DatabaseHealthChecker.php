<?php

namespace Gazelle;

use Gazelle\DB\Mysql;
use Gazelle\DB\Pg;
use Gazelle\Exception\DatabaseException;

/**
 * DatabaseHealthChecker provides comprehensive database health monitoring
 * with retry logic, connection validation, and performance metrics.
 */
class DatabaseHealthChecker extends Base {
    private const DEFAULT_TIMEOUT = 5;
    private const DEFAULT_MAX_RETRIES = 3;
    private const DEFAULT_RETRY_DELAY = 1;
    private const CONNECTION_POOL_SIZE = 10;

    private array $healthStatus = [];
    private array $connectionPools = [];
    private int $timeout;
    private int $maxRetries;
    private float $retryDelay;

    public function __construct(
        int $timeout = self::DEFAULT_TIMEOUT,
        int $maxRetries = self::DEFAULT_MAX_RETRIES,
        float $retryDelay = self::DEFAULT_RETRY_DELAY
    ) {
        parent::__construct();
        $this->timeout = $timeout;
        $this->maxRetries = $maxRetries;
        $this->retryDelay = $retryDelay;
    }

    /**
     * Perform comprehensive health check on all databases
     */
    public function checkHealth(): array {
        $this->healthStatus = [
            'overall' => 'healthy',
            'timestamp' => date('c'),
            'databases' => [],
            'summary' => [
                'total' => 0,
                'healthy' => 0,
                'degraded' => 0,
                'unhealthy' => 0
            ]
        ];

        // Check MySQL
        $this->healthStatus['databases']['mysql'] = $this->checkMysqlHealth();
        
        // Check PostgreSQL
        $this->healthStatus['databases']['postgresql'] = $this->checkPostgresqlHealth();

        // Calculate summary
        $this->calculateHealthSummary();

        return $this->healthStatus;
    }

    /**
     * Check MySQL database health
     */
    private function checkMysqlHealth(): array {
        $startTime = microtime(true);
        $health = [
            'type' => 'mysql',
            'status' => 'unhealthy',
            'response_time_ms' => 0,
            'details' => [],
            'metrics' => [],
            'errors' => []
        ];

        try {
            // Test basic connectivity
            $connection = $this->connectMysqlWithRetry();
            $health['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);
            
            // Perform health checks
            $health['details']['connection'] = 'successful';
            $health['details']['version'] = $this->getMysqlVersion($connection);
            
            // Check database-specific health
            $health['metrics'] = $this->getMysqlMetrics($connection);
            $health['details']['tables'] = $this->validateMysqlTables($connection);
            
            // Determine overall status
            $health['status'] = $this->determineMysqlStatus($health['metrics']);
            
        } catch (\Exception $e) {
            $health['errors'][] = $e->getMessage();
            $health['details']['connection'] = 'failed';
            $health['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);
        }

        return $health;
    }

    /**
     * Check PostgreSQL database health
     */
    private function checkPostgresqlHealth(): array {
        $startTime = microtime(true);
        $health = [
            'type' => 'postgresql',
            'status' => 'unhealthy',
            'response_time_ms' => 0,
            'details' => [],
            'metrics' => [],
            'errors' => []
        ];

        try {
            // Test basic connectivity
            $connection = $this->connectPostgresqlWithRetry();
            $health['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);
            
            // Perform health checks
            $health['details']['connection'] = 'successful';
            $health['details']['version'] = $this->getPostgresqlVersion($connection);
            
            // Check database-specific health
            $health['metrics'] = $this->getPostgresqlMetrics($connection);
            $health['details']['tables'] = $this->validatePostgresqlTables($connection);
            
            // Determine overall status
            $health['status'] = $this->determinePostgresqlStatus($health['metrics']);
            
        } catch (\Exception $e) {
            $health['errors'][] = $e->getMessage();
            $health['details']['connection'] = 'failed';
            $health['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);
        }

        return $health;
    }

    /**
     * Connect to MySQL with retry logic and exponential backoff
     */
    private function connectMysqlWithRetry(): Mysql {
        $lastException = null;
        
        for ($attempt = 1; $attempt <= $this->maxRetries; $attempt++) {
            try {
                $connection = new Mysql(
                    MYSQL_DB,
                    MYSQL_RW_USER,
                    MYSQL_RW_PASS,
                    MYSQL_HOST,
                    MYSQL_PORT,
                    MYSQL_SOCK
                );
                
                // Test the connection
                $connection->prepared_query("SELECT 1");
                return $connection;
                
            } catch (\Exception $e) {
                $lastException = $e;
                
                if ($attempt < $this->maxRetries) {
                    $delay = $this->retryDelay * pow(2, $attempt - 1); // Exponential backoff
                    usleep((int)($delay * 1000000)); // Convert to microseconds
                }
            }
        }
        
        throw new DatabaseException(
            "Failed to connect to MySQL after {$this->maxRetries} attempts: " . 
            ($lastException ? $lastException->getMessage() : 'Unknown error')
        );
    }

    /**
     * Connect to PostgreSQL with retry logic and exponential backoff
     */
    private function connectPostgresqlWithRetry(): Pg {
        $lastException = null;
        
        for ($attempt = 1; $attempt <= $this->maxRetries; $attempt++) {
            try {
                $connection = new Pg(PG_RW_DSN);
                
                // Test the connection
                $connection->prepared_query("SELECT 1");
                return $connection;
                
            } catch (\Exception $e) {
                $lastException = $e;
                
                if ($attempt < $this->maxRetries) {
                    $delay = $this->retryDelay * pow(2, $attempt - 1); // Exponential backoff
                    usleep((int)($delay * 1000000)); // Convert to microseconds
                }
            }
        }
        
        throw new DatabaseException(
            "Failed to connect to PostgreSQL after {$this->maxRetries} attempts: " . 
            ($lastException ? $lastException->getMessage() : 'Unknown error')
        );
    }

    /**
     * Get MySQL version information
     */
    private function getMysqlVersion(Mysql $connection): string {
        return (string)$connection->scalar("SELECT @@version");
    }

    /**
     * Get PostgreSQL version information
     */
    private function getPostgresqlVersion(Pg $connection): string {
        return (string)$connection->scalar("SELECT version()");
    }

    /**
     * Get MySQL performance metrics
     */
    private function getMysqlMetrics(Mysql $connection): array {
        $metrics = [];
        
        try {
            // Connection metrics
            $connection->prepared_query("SHOW GLOBAL STATUS LIKE 'Threads_connected'");
            $result = $connection->next_record();
            $metrics['connections_active'] = (int)($result[1] ?? 0);
            
            $connection->prepared_query("SHOW GLOBAL STATUS LIKE 'Max_used_connections'");
            $result = $connection->next_record();
            $metrics['connections_max_used'] = (int)($result[1] ?? 0);
            
            // Query metrics
            $connection->prepared_query("SHOW GLOBAL STATUS LIKE 'Queries'");
            $result = $connection->next_record();
            $metrics['total_queries'] = (int)($result[1] ?? 0);
            
            // Slow query metrics
            $connection->prepared_query("SHOW GLOBAL STATUS LIKE 'Slow_queries'");
            $result = $connection->next_record();
            $metrics['slow_queries'] = (int)($result[1] ?? 0);
            
            // Buffer pool metrics
            $connection->prepared_query("SHOW GLOBAL STATUS LIKE 'Innodb_buffer_pool_read_requests'");
            $result = $connection->next_record();
            $metrics['buffer_pool_reads'] = (int)($result[1] ?? 0);
            
            // Uptime
            $connection->prepared_query("SHOW GLOBAL STATUS LIKE 'Uptime'");
            $result = $connection->next_record();
            $metrics['uptime_seconds'] = (int)($result[1] ?? 0);
            
        } catch (\Exception $e) {
            $metrics['error'] = $e->getMessage();
        }
        
        return $metrics;
    }

    /**
     * Get PostgreSQL performance metrics
     */
    private function getPostgresqlMetrics(Pg $connection): array {
        $metrics = [];
        
        try {
            // Connection metrics
            $result = $connection->scalar("SELECT count(*) FROM pg_stat_activity WHERE state = 'active'");
            $metrics['connections_active'] = (int)$result;
            
            // Database size
            $result = $connection->scalar("SELECT pg_database_size(current_database())");
            $metrics['database_size_bytes'] = (int)$result;
            
            // Transaction metrics
            $result = $connection->scalar("SELECT sum(xact_commit) FROM pg_stat_database WHERE datname = current_database()");
            $metrics['transactions_committed'] = (int)$result;
            
            $result = $connection->scalar("SELECT sum(xact_rollback) FROM pg_stat_database WHERE datname = current_database()");
            $metrics['transactions_rolled_back'] = (int)$result;
            
            // Cache hit ratio
            $result = $connection->scalar("
                SELECT round(
                    100.0 * sum(blks_hit) / (sum(blks_hit) + sum(blks_read) + 1), 2
                ) FROM pg_stat_database WHERE datname = current_database()
            ");
            $metrics['cache_hit_ratio'] = (float)$result;
            
        } catch (\Exception $e) {
            $metrics['error'] = $e->getMessage();
        }
        
        return $metrics;
    }

    /**
     * Validate critical MySQL tables exist
     */
    private function validateMysqlTables(Mysql $connection): array {
        $criticalTables = [
            'users_main', 'torrents', 'torrents_group', 'forums_topics', 
            'forums_posts', 'permissions', 'users_info'
        ];
        
        $tableStatus = [];
        
        foreach ($criticalTables as $table) {
            try {
                $result = $connection->scalar("
                    SELECT COUNT(*) 
                    FROM information_schema.tables 
                    WHERE table_schema = ? AND table_name = ?
                ", MYSQL_DB, $table);
                
                $tableStatus[$table] = (int)$result > 0 ? 'exists' : 'missing';
            } catch (\Exception $e) {
                $tableStatus[$table] = 'error: ' . $e->getMessage();
            }
        }
        
        return $tableStatus;
    }

    /**
     * Validate critical PostgreSQL tables exist
     */
    private function validatePostgresqlTables(Pg $connection): array {
        $criticalTables = [
            'relay_request', 'relay_database', 'phinxlog'
        ];
        
        $tableStatus = [];
        
        foreach ($criticalTables as $table) {
            try {
                $result = $connection->scalar("
                    SELECT COUNT(*) 
                    FROM information_schema.tables 
                    WHERE table_schema = 'public' AND table_name = ?
                ", $table);
                
                $tableStatus[$table] = (int)$result > 0 ? 'exists' : 'missing';
            } catch (\Exception $e) {
                $tableStatus[$table] = 'error: ' . $e->getMessage();
            }
        }
        
        return $tableStatus;
    }

    /**
     * Determine MySQL health status based on metrics
     */
    private function determineMysqlStatus(array $metrics): string {
        if (isset($metrics['error'])) {
            return 'unhealthy';
        }
        
        $issues = 0;
        
        // Check connection usage (warn if > 80% of max connections)
        if (isset($metrics['connections_active'], $metrics['connections_max_used'])) {
            $maxConnections = 151; // Default MySQL max_connections
            if ($metrics['connections_active'] > ($maxConnections * 0.8)) {
                $issues++;
            }
        }
        
        // Check slow queries ratio
        if (isset($metrics['slow_queries'], $metrics['total_queries'])) {
            $slowQueryRatio = $metrics['total_queries'] > 0 
                ? $metrics['slow_queries'] / $metrics['total_queries'] 
                : 0;
            if ($slowQueryRatio > 0.05) { // More than 5% slow queries
                $issues++;
            }
        }
        
        return match (true) {
            $issues === 0 => 'healthy',
            $issues <= 2 => 'degraded',
            default => 'unhealthy'
        };
    }

    /**
     * Determine PostgreSQL health status based on metrics
     */
    private function determinePostgresqlStatus(array $metrics): string {
        if (isset($metrics['error'])) {
            return 'unhealthy';
        }
        
        $issues = 0;
        
        // Check cache hit ratio (warn if < 95%)
        if (isset($metrics['cache_hit_ratio']) && $metrics['cache_hit_ratio'] < 95.0) {
            $issues++;
        }
        
        // Check active connections (warn if > 50)
        if (isset($metrics['connections_active']) && $metrics['connections_active'] > 50) {
            $issues++;
        }
        
        return match (true) {
            $issues === 0 => 'healthy',
            $issues <= 1 => 'degraded',
            default => 'unhealthy'
        };
    }

    /**
     * Calculate overall health summary
     */
    private function calculateHealthSummary(): void {
        $summary = ['total' => 0, 'healthy' => 0, 'degraded' => 0, 'unhealthy' => 0];
        
        foreach ($this->healthStatus['databases'] as $db) {
            $summary['total']++;
            $summary[$db['status']]++;
        }
        
        $this->healthStatus['summary'] = $summary;
        
        // Determine overall status
        if ($summary['unhealthy'] > 0) {
            $this->healthStatus['overall'] = 'unhealthy';
        } elseif ($summary['degraded'] > 0) {
            $this->healthStatus['overall'] = 'degraded';
        } else {
            $this->healthStatus['overall'] = 'healthy';
        }
    }

    /**
     * Wait for databases to become available with timeout
     */
    public function waitForDatabases(int $timeoutSeconds = 60): bool {
        $startTime = time();
        $checkInterval = 2; // Check every 2 seconds
        
        while (time() - $startTime < $timeoutSeconds) {
            $health = $this->checkHealth();
            
            if ($health['overall'] === 'healthy' || $health['overall'] === 'degraded') {
                return true;
            }
            
            sleep($checkInterval);
        }
        
        return false;
    }

    /**
     * Get connection pool status and optimization recommendations
     */
    public function getConnectionPoolStatus(): array {
        return [
            'mysql' => $this->getMysqlConnectionPoolStatus(),
            'postgresql' => $this->getPostgresqlConnectionPoolStatus()
        ];
    }

    /**
     * Get MySQL connection pool recommendations
     */
    private function getMysqlConnectionPoolStatus(): array {
        try {
            $connection = $this->connectMysqlWithRetry();
            
            $connection->prepared_query("SHOW GLOBAL VARIABLES LIKE 'max_connections'");
            $result = $connection->next_record();
            $maxConnections = (int)($result[1] ?? 151);
            
            $connection->prepared_query("SHOW GLOBAL STATUS LIKE 'Threads_connected'");
            $result = $connection->next_record();
            $currentConnections = (int)($result[1] ?? 0);
            
            $utilization = $maxConnections > 0 ? ($currentConnections / $maxConnections) * 100 : 0;
            
            return [
                'max_connections' => $maxConnections,
                'current_connections' => $currentConnections,
                'utilization_percent' => round($utilization, 2),
                'status' => $utilization > 80 ? 'high' : ($utilization > 60 ? 'medium' : 'low'),
                'recommendations' => $this->getMysqlPoolRecommendations($utilization, $maxConnections)
            ];
            
        } catch (\Exception $e) {
            return [
                'error' => $e->getMessage(),
                'status' => 'error'
            ];
        }
    }

    /**
     * Get PostgreSQL connection pool recommendations
     */
    private function getPostgresqlConnectionPoolStatus(): array {
        try {
            $connection = $this->connectPostgresqlWithRetry();
            
            $maxConnections = (int)$connection->scalar("SHOW max_connections");
            $currentConnections = (int)$connection->scalar("SELECT count(*) FROM pg_stat_activity");
            
            $utilization = $maxConnections > 0 ? ($currentConnections / $maxConnections) * 100 : 0;
            
            return [
                'max_connections' => $maxConnections,
                'current_connections' => $currentConnections,
                'utilization_percent' => round($utilization, 2),
                'status' => $utilization > 80 ? 'high' : ($utilization > 60 ? 'medium' : 'low'),
                'recommendations' => $this->getPostgresqlPoolRecommendations($utilization, $maxConnections)
            ];
            
        } catch (\Exception $e) {
            return [
                'error' => $e->getMessage(),
                'status' => 'error'
            ];
        }
    }

    /**
     * Get MySQL connection pool optimization recommendations
     */
    private function getMysqlPoolRecommendations(float $utilization, int $maxConnections): array {
        $recommendations = [];
        
        if ($utilization > 80) {
            $recommendations[] = "High connection utilization detected. Consider increasing max_connections or implementing connection pooling.";
        }
        
        if ($maxConnections < 200) {
            $recommendations[] = "Consider increasing max_connections for better concurrency (current: $maxConnections).";
        }
        
        $recommendations[] = "Implement connection pooling in application layer for better resource management.";
        $recommendations[] = "Monitor slow queries to reduce connection hold time.";
        
        return $recommendations;
    }

    /**
     * Get PostgreSQL connection pool optimization recommendations
     */
    private function getPostgresqlPoolRecommendations(float $utilization, int $maxConnections): array {
        $recommendations = [];
        
        if ($utilization > 80) {
            $recommendations[] = "High connection utilization detected. Consider using connection pooling (PgBouncer).";
        }
        
        if ($maxConnections > 200) {
            $recommendations[] = "High max_connections setting. Consider using connection pooling to reduce memory usage.";
        }
        
        $recommendations[] = "Use PgBouncer or similar connection pooler for production deployments.";
        $recommendations[] = "Monitor connection idle time and implement connection timeouts.";
        
        return $recommendations;
    }

    /**
     * Perform a quick health check (basic connectivity only)
     */
    public function quickHealthCheck(): array {
        $result = [
            'mysql' => false,
            'postgresql' => false,
            'overall' => false
        ];
        
        try {
            $this->connectMysqlWithRetry();
            $result['mysql'] = true;
        } catch (\Exception $e) {
            // MySQL connection failed
        }
        
        try {
            $this->connectPostgresqlWithRetry();
            $result['postgresql'] = true;
        } catch (\Exception $e) {
            // PostgreSQL connection failed
        }
        
        $result['overall'] = $result['mysql'] && $result['postgresql'];
        
        return $result;
    }
}
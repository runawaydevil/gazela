<?php

namespace Gazelle;

use Gazelle\Exception\DatabaseException;

/**
 * HealthChecker provides comprehensive multi-level health monitoring
 * for all system services including databases, cache, search, and tracker.
 */
class HealthChecker extends Base {
    private const DEFAULT_TIMEOUT = 5;
    private const DEFAULT_MAX_RETRIES = 3;
    private const DEFAULT_RETRY_DELAY = 1;

    private DatabaseHealthChecker $dbHealthChecker;
    private array $healthStatus = [];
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
        $this->dbHealthChecker = new DatabaseHealthChecker($timeout, $maxRetries, $retryDelay);
    }

    /**
     * Perform shallow health check (basic connectivity only)
     */
    public function shallowHealthCheck(): array {
        $startTime = microtime(true);
        
        $this->healthStatus = [
            'level' => 'shallow',
            'overall' => 'healthy',
            'timestamp' => date('c'),
            'response_time_ms' => 0,
            'services' => [],
            'summary' => [
                'total' => 0,
                'healthy' => 0,
                'degraded' => 0,
                'unhealthy' => 0
            ]
        ];

        // Quick database connectivity check
        $dbQuickCheck = $this->dbHealthChecker->quickHealthCheck();
        $this->healthStatus['services']['mysql'] = [
            'status' => $dbQuickCheck['mysql'] ? 'healthy' : 'unhealthy',
            'type' => 'database',
            'details' => ['connection' => $dbQuickCheck['mysql'] ? 'successful' : 'failed']
        ];
        
        $this->healthStatus['services']['postgresql'] = [
            'status' => $dbQuickCheck['postgresql'] ? 'healthy' : 'unhealthy',
            'type' => 'database',
            'details' => ['connection' => $dbQuickCheck['postgresql'] ? 'successful' : 'failed']
        ];

        // Quick cache check
        $this->healthStatus['services']['memcached'] = $this->checkMemcachedShallow();
        
        // Quick search check
        $this->healthStatus['services']['sphinx'] = $this->checkSphinxShallow();
        
        // Quick tracker check
        $this->healthStatus['services']['ocelot'] = $this->checkOcelotShallow();

        $this->calculateHealthSummary();
        $this->healthStatus['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);

        return $this->healthStatus;
    }

    /**
     * Perform deep health check (connectivity + performance metrics)
     */
    public function deepHealthCheck(): array {
        $startTime = microtime(true);
        
        $this->healthStatus = [
            'level' => 'deep',
            'overall' => 'healthy',
            'timestamp' => date('c'),
            'response_time_ms' => 0,
            'services' => [],
            'summary' => [
                'total' => 0,
                'healthy' => 0,
                'degraded' => 0,
                'unhealthy' => 0
            ]
        ];

        // Comprehensive database health check
        $dbHealth = $this->dbHealthChecker->checkHealth();
        $this->healthStatus['services']['mysql'] = $dbHealth['databases']['mysql'];
        $this->healthStatus['services']['postgresql'] = $dbHealth['databases']['postgresql'];

        // Deep cache check
        $this->healthStatus['services']['memcached'] = $this->checkMemcachedDeep();
        
        // Deep search check
        $this->healthStatus['services']['sphinx'] = $this->checkSphinxDeep();
        
        // Deep tracker check
        $this->healthStatus['services']['ocelot'] = $this->checkOcelotDeep();

        $this->calculateHealthSummary();
        $this->healthStatus['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);

        return $this->healthStatus;
    }

    /**
     * Perform application-level health check (business logic validation)
     */
    public function applicationHealthCheck(): array {
        $startTime = microtime(true);
        
        $this->healthStatus = [
            'level' => 'application',
            'overall' => 'healthy',
            'timestamp' => date('c'),
            'response_time_ms' => 0,
            'services' => [],
            'application_checks' => [],
            'summary' => [
                'total' => 0,
                'healthy' => 0,
                'degraded' => 0,
                'unhealthy' => 0
            ]
        ];

        // Start with deep health check
        $deepHealth = $this->deepHealthCheck();
        $this->healthStatus['services'] = $deepHealth['services'];

        // Application-specific checks
        $this->healthStatus['application_checks']['user_system'] = $this->checkUserSystem();
        $this->healthStatus['application_checks']['torrent_system'] = $this->checkTorrentSystem();
        $this->healthStatus['application_checks']['forum_system'] = $this->checkForumSystem();
        $this->healthStatus['application_checks']['search_functionality'] = $this->checkSearchFunctionality();

        $this->calculateHealthSummary();
        $this->healthStatus['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);

        return $this->healthStatus;
    }

    /**
     * Shallow Memcached health check
     */
    private function checkMemcachedShallow(): array {
        $startTime = microtime(true);
        $health = [
            'status' => 'unhealthy',
            'type' => 'cache',
            'response_time_ms' => 0,
            'details' => [],
            'errors' => []
        ];

        try {
            $cache = new Cache();
            $testKey = 'health_check_' . time();
            $testValue = 'test_value';
            
            // Test basic set/get operations
            if ($cache->cache_value($testKey, $testValue, 60)) {
                $retrievedValue = $cache->get_value($testKey);
                if ($retrievedValue === $testValue) {
                    $health['status'] = 'healthy';
                    $health['details']['connection'] = 'successful';
                    $health['details']['operations'] = 'set/get working';
                } else {
                    $health['status'] = 'degraded';
                    $health['details']['connection'] = 'successful';
                    $health['details']['operations'] = 'get operation failed';
                }
                // Clean up test key
                $cache->delete($testKey);
            } else {
                $health['status'] = 'degraded';
                $health['details']['connection'] = 'successful';
                $health['details']['operations'] = 'set operation failed';
            }
        } catch (\Exception $e) {
            $health['errors'][] = $e->getMessage();
            $health['details']['connection'] = 'failed';
        }

        $health['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);
        return $health;
    }

    /**
     * Deep Memcached health check with metrics
     */
    private function checkMemcachedDeep(): array {
        $health = $this->checkMemcachedShallow();
        
        if ($health['status'] !== 'unhealthy') {
            try {
                $cache = new Cache();
                $stats = $cache->getStats();
                
                if ($stats) {
                    $serverStats = reset($stats); // Get first server stats
                    $health['metrics'] = [
                        'uptime' => $serverStats['uptime'] ?? 0,
                        'curr_connections' => $serverStats['curr_connections'] ?? 0,
                        'total_connections' => $serverStats['total_connections'] ?? 0,
                        'cmd_get' => $serverStats['cmd_get'] ?? 0,
                        'cmd_set' => $serverStats['cmd_set'] ?? 0,
                        'get_hits' => $serverStats['get_hits'] ?? 0,
                        'get_misses' => $serverStats['get_misses'] ?? 0,
                        'bytes' => $serverStats['bytes'] ?? 0,
                        'limit_maxbytes' => $serverStats['limit_maxbytes'] ?? 0,
                    ];
                    
                    // Calculate hit ratio
                    $totalGets = $health['metrics']['cmd_get'];
                    $hitRatio = $totalGets > 0 ? ($health['metrics']['get_hits'] / $totalGets) * 100 : 0;
                    $health['metrics']['hit_ratio_percent'] = round($hitRatio, 2);
                    
                    // Calculate memory usage
                    $memoryUsage = $health['metrics']['limit_maxbytes'] > 0 
                        ? ($health['metrics']['bytes'] / $health['metrics']['limit_maxbytes']) * 100 
                        : 0;
                    $health['metrics']['memory_usage_percent'] = round($memoryUsage, 2);
                    
                    // Determine status based on metrics
                    $issues = 0;
                    if ($hitRatio < 80) $issues++; // Low hit ratio
                    if ($memoryUsage > 90) $issues++; // High memory usage
                    if ($health['metrics']['curr_connections'] > 100) $issues++; // High connections
                    
                    if ($issues > 1 && $health['status'] === 'healthy') {
                        $health['status'] = 'degraded';
                    }
                }
            } catch (\Exception $e) {
                $health['errors'][] = 'Failed to get metrics: ' . $e->getMessage();
            }
        }
        
        return $health;
    }

    /**
     * Shallow Sphinx health check
     */
    private function checkSphinxShallow(): array {
        $startTime = microtime(true);
        $health = [
            'status' => 'unhealthy',
            'type' => 'search',
            'response_time_ms' => 0,
            'details' => [],
            'errors' => []
        ];

        try {
            if (!defined('SPHINXQL_HOST') || !defined('SPHINXQL_PORT')) {
                $health['errors'][] = 'Sphinx configuration not defined';
                $health['details']['connection'] = 'configuration_missing';
            } else {
                $sphinx = \Sphinxql::init_connection(SPHINXQL_HOST, SPHINXQL_PORT, SPHINXQL_SOCK ?? '');
                
                // Test basic connectivity with a simple query
                $result = $sphinx->query("SHOW STATUS");
                if ($result) {
                    $health['status'] = 'healthy';
                    $health['details']['connection'] = 'successful';
                    $health['details']['query'] = 'basic query working';
                } else {
                    $health['status'] = 'degraded';
                    $health['details']['connection'] = 'successful';
                    $health['details']['query'] = 'query failed';
                }
            }
        } catch (\Exception $e) {
            $health['errors'][] = $e->getMessage();
            $health['details']['connection'] = 'failed';
        }

        $health['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);
        return $health;
    }

    /**
     * Deep Sphinx health check with metrics
     */
    private function checkSphinxDeep(): array {
        $health = $this->checkSphinxShallow();
        
        if ($health['status'] !== 'unhealthy') {
            try {
                $sphinx = \Sphinxql::init_connection(SPHINXQL_HOST, SPHINXQL_PORT, SPHINXQL_SOCK ?? '');
                
                // Get Sphinx status information
                $result = $sphinx->query("SHOW STATUS");
                if ($result) {
                    $health['metrics'] = [];
                    while ($row = $result->fetch_array()) {
                        $health['metrics'][$row[0]] = $row[1];
                    }
                    
                    // Get index information
                    $indexResult = $sphinx->query("SHOW TABLES");
                    $health['details']['indexes'] = [];
                    if ($indexResult) {
                        while ($row = $indexResult->fetch_array()) {
                            $health['details']['indexes'][] = $row[0];
                        }
                    }
                    
                    // Check for common performance indicators
                    $issues = 0;
                    if (isset($health['metrics']['uptime']) && $health['metrics']['uptime'] < 300) {
                        $issues++; // Recently restarted
                    }
                    
                    if ($issues > 0 && $health['status'] === 'healthy') {
                        $health['status'] = 'degraded';
                    }
                }
            } catch (\Exception $e) {
                $health['errors'][] = 'Failed to get metrics: ' . $e->getMessage();
            }
        }
        
        return $health;
    }

    /**
     * Shallow Ocelot tracker health check
     */
    private function checkOcelotShallow(): array {
        $startTime = microtime(true);
        $health = [
            'status' => 'unhealthy',
            'type' => 'tracker',
            'response_time_ms' => 0,
            'details' => [],
            'errors' => []
        ];

        try {
            $tracker = new Tracker();
            
            // Test basic tracker connectivity by checking if we can make a request
            // We'll use a simple status check that doesn't modify data
            $requests = $tracker->requestList();
            
            // If we can instantiate the tracker without errors, consider it healthy
            $health['status'] = 'healthy';
            $health['details']['connection'] = 'successful';
            $health['details']['requests_count'] = count($requests);
            
        } catch (\Exception $e) {
            $health['errors'][] = $e->getMessage();
            $health['details']['connection'] = 'failed';
        }

        $health['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);
        return $health;
    }

    /**
     * Deep Ocelot tracker health check
     */
    private function checkOcelotDeep(): array {
        $health = $this->checkOcelotShallow();
        
        if ($health['status'] !== 'unhealthy') {
            try {
                $tracker = new Tracker();
                
                // Get tracker request history
                $requests = $tracker->requestList();
                $health['metrics'] = [
                    'total_requests' => count($requests),
                    'last_error' => $tracker->lastError() ?: 'none'
                ];
                
                // Check if there are recent errors
                if ($tracker->lastError()) {
                    $health['status'] = 'degraded';
                    $health['details']['last_error'] = $tracker->lastError();
                }
                
            } catch (\Exception $e) {
                $health['errors'][] = 'Failed to get metrics: ' . $e->getMessage();
            }
        }
        
        return $health;
    }

    /**
     * Check user system functionality
     */
    private function checkUserSystem(): array {
        $startTime = microtime(true);
        $check = [
            'status' => 'healthy',
            'response_time_ms' => 0,
            'details' => [],
            'errors' => []
        ];

        try {
            // Test basic user table access
            $userCount = self::$db->scalar("SELECT COUNT(*) FROM users_main LIMIT 1");
            $check['details']['user_count'] = $userCount;
            
            // Test permissions table
            $permissionCount = self::$db->scalar("SELECT COUNT(*) FROM permissions LIMIT 1");
            $check['details']['permission_count'] = $permissionCount;
            
            if ($userCount === false || $permissionCount === false) {
                $check['status'] = 'unhealthy';
                $check['errors'][] = 'Failed to query user system tables';
            }
            
        } catch (\Exception $e) {
            $check['status'] = 'unhealthy';
            $check['errors'][] = $e->getMessage();
        }

        $check['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);
        return $check;
    }

    /**
     * Check torrent system functionality
     */
    private function checkTorrentSystem(): array {
        $startTime = microtime(true);
        $check = [
            'status' => 'healthy',
            'response_time_ms' => 0,
            'details' => [],
            'errors' => []
        ];

        try {
            // Test torrent tables access
            $torrentCount = self::$db->scalar("SELECT COUNT(*) FROM torrents LIMIT 1");
            $check['details']['torrent_count'] = $torrentCount;
            
            $groupCount = self::$db->scalar("SELECT COUNT(*) FROM torrents_group LIMIT 1");
            $check['details']['group_count'] = $groupCount;
            
            if ($torrentCount === false || $groupCount === false) {
                $check['status'] = 'unhealthy';
                $check['errors'][] = 'Failed to query torrent system tables';
            }
            
        } catch (\Exception $e) {
            $check['status'] = 'unhealthy';
            $check['errors'][] = $e->getMessage();
        }

        $check['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);
        return $check;
    }

    /**
     * Check forum system functionality
     */
    private function checkForumSystem(): array {
        $startTime = microtime(true);
        $check = [
            'status' => 'healthy',
            'response_time_ms' => 0,
            'details' => [],
            'errors' => []
        ];

        try {
            // Test forum tables access
            $forumCount = self::$db->scalar("SELECT COUNT(*) FROM forums LIMIT 1");
            $check['details']['forum_count'] = $forumCount;
            
            $topicCount = self::$db->scalar("SELECT COUNT(*) FROM forums_topics LIMIT 1");
            $check['details']['topic_count'] = $topicCount;
            
            if ($forumCount === false || $topicCount === false) {
                $check['status'] = 'unhealthy';
                $check['errors'][] = 'Failed to query forum system tables';
            }
            
        } catch (\Exception $e) {
            $check['status'] = 'unhealthy';
            $check['errors'][] = $e->getMessage();
        }

        $check['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);
        return $check;
    }

    /**
     * Check search functionality
     */
    private function checkSearchFunctionality(): array {
        $startTime = microtime(true);
        $check = [
            'status' => 'healthy',
            'response_time_ms' => 0,
            'details' => [],
            'errors' => []
        ];

        try {
            if (!defined('SPHINXQL_HOST') || !defined('SPHINXQL_PORT')) {
                $check['status'] = 'degraded';
                $check['errors'][] = 'Sphinx not configured';
            } else {
                $sphinx = \Sphinxql::init_connection(SPHINXQL_HOST, SPHINXQL_PORT, SPHINXQL_SOCK ?? '');
                
                // Test a simple search query
                $result = $sphinx->query("SELECT * FROM torrents LIMIT 1");
                if ($result) {
                    $check['details']['search_query'] = 'successful';
                } else {
                    $check['status'] = 'degraded';
                    $check['details']['search_query'] = 'failed';
                }
            }
        } catch (\Exception $e) {
            $check['status'] = 'degraded';
            $check['errors'][] = $e->getMessage();
        }

        $check['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);
        return $check;
    }

    /**
     * Calculate overall health summary
     */
    private function calculateHealthSummary(): void {
        $summary = ['total' => 0, 'healthy' => 0, 'degraded' => 0, 'unhealthy' => 0];
        
        foreach ($this->healthStatus['services'] as $service) {
            $summary['total']++;
            $summary[$service['status']]++;
        }
        
        // Include application checks if they exist
        if (isset($this->healthStatus['application_checks'])) {
            foreach ($this->healthStatus['application_checks'] as $check) {
                $summary['total']++;
                $summary[$check['status']]++;
            }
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
     * Wait for all services to become available
     */
    public function waitForServices(int $timeoutSeconds = 120): bool {
        $startTime = time();
        $checkInterval = 5; // Check every 5 seconds
        
        while (time() - $startTime < $timeoutSeconds) {
            $health = $this->deepHealthCheck();
            
            if ($health['overall'] === 'healthy' || $health['overall'] === 'degraded') {
                return true;
            }
            
            sleep($checkInterval);
        }
        
        return false;
    }

    /**
     * Get service-specific health status
     */
    public function getServiceHealth(string $serviceName): ?array {
        $health = $this->deepHealthCheck();
        return $health['services'][$serviceName] ?? null;
    }

    /**
     * Check if a specific service is healthy
     */
    public function isServiceHealthy(string $serviceName): bool {
        $serviceHealth = $this->getServiceHealth($serviceName);
        return $serviceHealth && in_array($serviceHealth['status'], ['healthy', 'degraded']);
    }

    /**
     * Get health check recommendations
     */
    public function getHealthRecommendations(): array {
        $health = $this->deepHealthCheck();
        $recommendations = [];
        
        foreach ($health['services'] as $serviceName => $service) {
            if ($service['status'] === 'unhealthy') {
                $recommendations[] = "Service '$serviceName' is unhealthy and requires immediate attention.";
            } elseif ($service['status'] === 'degraded') {
                $recommendations[] = "Service '$serviceName' is degraded and may need optimization.";
            }
            
            // Service-specific recommendations
            if ($serviceName === 'memcached' && isset($service['metrics'])) {
                if ($service['metrics']['hit_ratio_percent'] < 80) {
                    $recommendations[] = "Memcached hit ratio is low ({$service['metrics']['hit_ratio_percent']}%). Consider reviewing cache strategies.";
                }
                if ($service['metrics']['memory_usage_percent'] > 90) {
                    $recommendations[] = "Memcached memory usage is high ({$service['metrics']['memory_usage_percent']}%). Consider increasing memory limit.";
                }
            }
        }
        
        return $recommendations;
    }
}
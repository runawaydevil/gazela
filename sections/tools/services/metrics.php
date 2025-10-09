<?php
/** @phpstan-var \Gazelle\User $Viewer */

declare(strict_types=1);

namespace Gazelle;

// Metrics endpoint for performance monitoring - requires authentication
if (!$Viewer || !$Viewer->permitted('admin_manage_permissions')) {
    Error403::error('You do not have permission to access metrics.');
}

header('Content-Type: application/json');

try {
    $healthChecker = new HealthChecker();
    $dbHealthChecker = new DatabaseHealthChecker();
    
    // Collect comprehensive metrics
    $metrics = [
        'timestamp' => date('c'),
        'system' => [
            'php_version' => PHP_VERSION,
            'memory_usage' => memory_get_usage(true),
            'memory_peak' => memory_get_peak_usage(true),
            'memory_limit' => ini_get('memory_limit'),
            'uptime' => time() - $_SERVER['REQUEST_TIME_FLOAT'],
        ],
        'services' => [],
        'database_pools' => [],
        'performance' => []
    ];
    
    // Get service health with metrics
    $health = $healthChecker->deepHealthCheck();
    foreach ($health['services'] as $serviceName => $service) {
        if (isset($service['metrics'])) {
            $metrics['services'][$serviceName] = $service['metrics'];
        }
    }
    
    // Get database connection pool status
    $metrics['database_pools'] = $dbHealthChecker->getConnectionPoolStatus();
    
    // Add performance metrics
    $startTime = microtime(true);
    
    // Test database query performance
    $dbStart = microtime(true);
    try {
        DB::DB()->scalar("SELECT 1");
        $metrics['performance']['mysql_query_time_ms'] = round((microtime(true) - $dbStart) * 1000, 2);
    } catch (\Exception $e) {
        $metrics['performance']['mysql_query_error'] = $e->getMessage();
    }
    
    // Test cache performance
    $cacheStart = microtime(true);
    try {
        $cache = new Cache();
        $testKey = 'metrics_test_' . time();
        $cache->cache_value($testKey, 'test', 60);
        $cache->get_value($testKey);
        $cache->delete($testKey);
        $metrics['performance']['cache_operation_time_ms'] = round((microtime(true) - $cacheStart) * 1000, 2);
    } catch (\Exception $e) {
        $metrics['performance']['cache_operation_error'] = $e->getMessage();
    }
    
    $metrics['performance']['total_collection_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);
    
    echo json_encode($metrics, JSON_PRETTY_PRINT);
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode([
        'timestamp' => date('c'),
        'error' => 'Metrics collection failed: ' . $e->getMessage(),
        'system' => [
            'php_version' => PHP_VERSION,
            'memory_usage' => memory_get_usage(true),
        ]
    ], JSON_PRETTY_PRINT);
}
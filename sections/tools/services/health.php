<?php
/** @phpstan-var \Gazelle\User $Viewer */

declare(strict_types=1);

namespace Gazelle;

// Basic health check endpoint - accessible without authentication for load balancers
header('Content-Type: application/json');

try {
    $healthChecker = new HealthChecker();
    $health = $healthChecker->shallowHealthCheck();
    
    // Set appropriate HTTP status code
    $statusCode = match ($health['overall']) {
        'healthy' => 200,
        'degraded' => 200, // Still operational
        'unhealthy' => 503, // Service unavailable
        default => 500
    };
    
    http_response_code($statusCode);
    echo json_encode($health, JSON_PRETTY_PRINT);
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode([
        'level' => 'shallow',
        'overall' => 'unhealthy',
        'timestamp' => date('c'),
        'error' => 'Health check failed: ' . $e->getMessage(),
        'services' => [],
        'summary' => [
            'total' => 0,
            'healthy' => 0,
            'degraded' => 0,
            'unhealthy' => 1
        ]
    ], JSON_PRETTY_PRINT);
}
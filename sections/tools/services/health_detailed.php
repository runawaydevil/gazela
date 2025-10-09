<?php
/** @phpstan-var \Gazelle\User $Viewer */

declare(strict_types=1);

namespace Gazelle;

// Detailed health check endpoint - requires authentication
if (!$Viewer || !$Viewer->permitted('admin_manage_permissions')) {
    Error403::error('You do not have permission to access health monitoring.');
}

header('Content-Type: application/json');

try {
    $healthChecker = new HealthChecker();
    
    // Determine check level based on query parameter
    $level = $_GET['level'] ?? 'deep';
    
    $health = match ($level) {
        'shallow' => $healthChecker->shallowHealthCheck(),
        'deep' => $healthChecker->deepHealthCheck(),
        'application' => $healthChecker->applicationHealthCheck(),
        default => $healthChecker->deepHealthCheck()
    };
    
    // Add recommendations if requested
    if (isset($_GET['recommendations']) && $_GET['recommendations'] === '1') {
        $health['recommendations'] = $healthChecker->getHealthRecommendations();
    }
    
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
        'level' => $_GET['level'] ?? 'deep',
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
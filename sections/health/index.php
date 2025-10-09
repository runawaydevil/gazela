<?php

declare(strict_types=1);

namespace Gazelle;

// Health check endpoints - accessible without authentication for load balancers and monitoring systems
header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? 'basic';

try {
    $healthChecker = new HealthChecker();
    
    switch ($action) {
        case 'basic':
        case 'shallow':
            $health = $healthChecker->shallowHealthCheck();
            break;
            
        case 'detailed':
        case 'deep':
            $health = $healthChecker->deepHealthCheck();
            break;
            
        case 'application':
            $health = $healthChecker->applicationHealthCheck();
            break;
            
        case 'service':
            $serviceName = $_GET['service'] ?? '';
            if (empty($serviceName)) {
                http_response_code(400);
                echo json_encode(['error' => 'Service name required']);
                exit;
            }
            
            $serviceHealth = $healthChecker->getServiceHealth($serviceName);
            if ($serviceHealth === null) {
                http_response_code(404);
                echo json_encode(['error' => 'Service not found']);
                exit;
            }
            
            echo json_encode([
                'service' => $serviceName,
                'timestamp' => date('c'),
                'health' => $serviceHealth
            ], JSON_PRETTY_PRINT);
            exit;
            
        case 'wait':
            // Wait for services to become available (useful for container startup)
            $timeout = min((int)($_GET['timeout'] ?? 60), 300); // Max 5 minutes
            $success = $healthChecker->waitForServices($timeout);
            
            $health = $healthChecker->shallowHealthCheck();
            $health['wait_result'] = [
                'success' => $success,
                'timeout_seconds' => $timeout,
                'waited' => !$success
            ];
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
            exit;
    }
    
    // Set appropriate HTTP status code based on health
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
<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use Gazelle\AssetBuilder;

echo "Testing AssetBuilder...\n";

try {
    // Test with development configuration
    $builder = new AssetBuilder(__DIR__, true, [
        'SITE_HOST' => 'localhost',
        'SITE_NAME' => 'Gazelle-Test',
        'SITE_URL' => 'http://localhost:7001',
        'STATIC_SERVER' => '/static',
    ]);

    echo "✓ AssetBuilder initialized successfully\n";

    // Test configuration generation
    $builder->buildAll();
    echo "✓ Build process completed\n";

    // Test statistics
    $stats = $builder->getBuildStats();
    echo "✓ Statistics gathered:\n";
    echo "  - SCSS Files: " . $stats['scss_files'] . "\n";
    echo "  - JS Files: " . $stats['js_files'] . "\n";
    echo "  - CSS Output Size: " . formatBytes($stats['css_output_size']) . "\n";
    echo "  - JS Output Size: " . formatBytes($stats['js_output_size']) . "\n";

    echo "\nAssetBuilder test completed successfully!\n";

} catch (Exception $e) {
    echo "✗ Test failed: " . $e->getMessage() . "\n";
    exit(1);
}

function formatBytes(int $bytes): string
{
    if ($bytes === 0) return '0 Bytes';
    
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = (int) floor(log($bytes) / log($k));
    
    return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}
#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Gazelle\AssetBuilder;

/**
 * CLI interface for the AssetBuilder
 */
class AssetBuilderCLI
{
    private AssetBuilder $builder;

    public function __construct()
    {
        $isDevelopment = ($_ENV['NODE_ENV'] ?? 'development') !== 'production';
        $config = [
            'SITE_HOST' => $_ENV['SITE_HOST'] ?? 'localhost',
            'SITE_NAME' => $_ENV['SITE_NAME'] ?? 'Gazelle',
            'SITE_URL' => $_ENV['SITE_URL'] ?? 'http://localhost:7001',
            'STATIC_SERVER' => $_ENV['STATIC_SERVER'] ?? '/static',
        ];

        $this->builder = new AssetBuilder(null, $isDevelopment, $config);
    }

    public function run(array $args): int
    {
        $command = $args[1] ?? 'build';

        switch ($command) {
            case 'build':
                return $this->build();

            case 'scss':
                return $this->buildScss();

            case 'js':
                return $this->buildJavaScript();

            case 'watch':
                return $this->watch();

            case 'clean':
                return $this->clean();

            case 'stats':
                return $this->stats();

            case 'help':
            case '--help':
            case '-h':
                return $this->showHelp();

            default:
                echo "Unknown command: $command\n";
                $this->showHelp();
                return 1;
        }
    }

    private function build(): int
    {
        echo "Building all assets...\n";
        $success = $this->builder->buildAll();
        return $success ? 0 : 1;
    }

    private function buildScss(): int
    {
        echo "Building SCSS files...\n";
        $success = $this->builder->buildScss();
        return $success ? 0 : 1;
    }

    private function buildJavaScript(): int
    {
        echo "Building JavaScript files...\n";
        $success = $this->builder->buildJavaScript();
        return $success ? 0 : 1;
    }

    private function watch(): int
    {
        echo "Starting file watcher...\n";
        echo "Note: For better file watching, use the Node.js version: npm run assets:watch\n";
        
        try {
            $this->builder->startWatching();
            return 0;
        } catch (Exception $e) {
            echo "Watch failed: " . $e->getMessage() . "\n";
            return 1;
        }
    }

    private function clean(): int
    {
        echo "Cleaning build artifacts...\n";
        $this->builder->clean();
        return 0;
    }

    private function stats(): int
    {
        echo "Gathering build statistics...\n";
        $stats = $this->builder->getBuildStats();
        
        echo "\nBuild Statistics:\n";
        echo "================\n";
        echo "SCSS Files: " . $stats['scss_files'] . "\n";
        echo "JavaScript Files: " . $stats['js_files'] . "\n";
        echo "CSS Output Size: " . $this->formatBytes($stats['css_output_size']) . "\n";
        echo "JS Output Size: " . $this->formatBytes($stats['js_output_size']) . "\n";
        
        if ($stats['last_build']) {
            echo "Last Build: " . $stats['last_build'] . "\n";
        }
        
        return 0;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes === 0) {
            return '0 Bytes';
        }

        $k = 1024;
        $sizes = ['Bytes', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes) / log($k));

        return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
    }

    private function showHelp(): int
    {
        echo "Asset Builder CLI\n";
        echo "================\n\n";
        echo "Usage: php bin/asset-builder.php [command]\n\n";
        echo "Commands:\n";
        echo "  build    Build all assets (SCSS + JavaScript)\n";
        echo "  scss     Build only SCSS files\n";
        echo "  js       Build only JavaScript files\n";
        echo "  watch    Watch files for changes (basic PHP implementation)\n";
        echo "  clean    Clean build artifacts\n";
        echo "  stats    Show build statistics\n";
        echo "  help     Show this help message\n\n";
        echo "Environment Variables:\n";
        echo "  NODE_ENV        Set to 'production' for production builds\n";
        echo "  SITE_HOST       Site hostname (default: localhost)\n";
        echo "  SITE_NAME       Site name (default: Gazelle)\n";
        echo "  SITE_URL        Site URL (default: http://localhost:7001)\n";
        echo "  STATIC_SERVER   Static server path (default: /static)\n\n";
        echo "For better file watching and hot-reload, use the Node.js version:\n";
        echo "  npm run assets:watch\n";
        
        return 0;
    }
}

// Run the CLI
if (php_sapi_name() === 'cli') {
    $cli = new AssetBuilderCLI();
    exit($cli->run($argv));
}
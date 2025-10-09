<?php

declare(strict_types=1);

namespace Gazelle;

use Exception;
use RuntimeException;

/**
 * AssetBuilder - Automated asset compilation system for Gazelle
 * 
 * Handles SCSS compilation, JavaScript bundling, and asset optimization
 * with support for development hot-reload and production optimization.
 */
class AssetBuilder
{
    private string $rootDir;
    private string $sassDir;
    private string $jsDir;
    private string $outputDir;
    private string $nodeModulesDir;
    private bool $isDevelopment;
    private bool $isWatching = false;
    private array $config;
    private array $watchers = [];

    public function __construct(
        string $rootDir = null,
        bool $isDevelopment = true,
        array $config = []
    ) {
        $this->rootDir = $rootDir ?? dirname(__DIR__);
        $this->sassDir = $this->rootDir . '/sass';
        $this->jsDir = $this->rootDir . '/public/static/functions';
        $this->outputDir = $this->rootDir . '/public/static';
        $this->nodeModulesDir = $this->rootDir . '/node_modules';
        $this->isDevelopment = $isDevelopment;
        $this->config = array_merge($this->getDefaultConfig(), $config);
        
        $this->validateEnvironment();
    }

    /**
     * Get default configuration
     */
    private function getDefaultConfig(): array
    {
        return [
            'SITE_HOST' => $_ENV['SITE_HOST'] ?? 'localhost',
            'SITE_NAME' => $_ENV['SITE_NAME'] ?? 'Gazelle',
            'SITE_URL' => $_ENV['SITE_URL'] ?? 'http://localhost:7001',
            'STATIC_SERVER' => $_ENV['STATIC_SERVER'] ?? '/static',
        ];
    }

    /**
     * Validate that required tools and directories exist
     */
    private function validateEnvironment(): void
    {
        if (!is_dir($this->sassDir)) {
            throw new RuntimeException("SASS directory not found: {$this->sassDir}");
        }

        if (!is_dir($this->jsDir)) {
            throw new RuntimeException("JavaScript directory not found: {$this->jsDir}");
        }

        if (!is_dir($this->nodeModulesDir)) {
            throw new RuntimeException("Node modules not found. Run 'npm install' first.");
        }

        // Check for required Node.js tools
        $this->checkCommand('node', 'Node.js is required for asset compilation');
        $this->checkCommand('npm', 'NPM is required for asset compilation');
    }

    /**
     * Check if a command exists
     */
    private function checkCommand(string $command, string $errorMessage): void
    {
        $output = [];
        $returnCode = 0;
        exec("which $command 2>/dev/null || where $command 2>nul", $output, $returnCode);
        
        if ($returnCode !== 0) {
            throw new RuntimeException($errorMessage);
        }
    }

    /**
     * Build all assets (SCSS and JavaScript)
     */
    public function buildAll(): bool
    {
        $this->log("Starting asset build process...");
        
        try {
            $this->generateConfigFile();
            $this->buildScss();
            $this->buildJavaScript();
            
            $this->log("Asset build completed successfully");
            return true;
        } catch (Exception $e) {
            $this->log("Asset build failed: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Generate configuration file for SCSS compilation
     */
    private function generateConfigFile(): void
    {
        $configPath = $this->rootDir . '/tmp/config-css.js';
        $configDir = dirname($configPath);
        
        if (!is_dir($configDir)) {
            mkdir($configDir, 0755, true);
        }
        
        $configJson = json_encode($this->config, JSON_PRETTY_PRINT);
        file_put_contents($configPath, $configJson);
        
        $this->log("Generated configuration file: $configPath");
    }

    /**
     * Build SCSS files
     */
    public function buildScss(): bool
    {
        $this->log("Building SCSS files...");
        
        try {
            $configPath = $this->rootDir . '/tmp/config-css.js';
            $buildScript = $this->rootDir . '/bin/build-scss.mjs';
            
            if (!file_exists($buildScript)) {
                throw new RuntimeException("SCSS build script not found: $buildScript");
            }
            
            $env = $this->isDevelopment ? '' : 'NODE_ENV=production ';
            $command = "{$env}node \"$buildScript\" \"$configPath\"";
            
            $output = [];
            $returnCode = 0;
            exec($command . ' 2>&1', $output, $returnCode);
            
            if ($returnCode !== 0) {
                throw new RuntimeException("SCSS compilation failed: " . implode("\n", $output));
            }
            
            $this->log("SCSS compilation completed");
            return true;
        } catch (Exception $e) {
            $this->log("SCSS compilation failed: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Build JavaScript files
     */
    public function buildJavaScript(): bool
    {
        $this->log("Building JavaScript files...");
        
        try {
            // Create bundle configuration
            $this->createJavaScriptBundles();
            
            $this->log("JavaScript bundling completed");
            return true;
        } catch (Exception $e) {
            $this->log("JavaScript bundling failed: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Create JavaScript bundles
     */
    private function createJavaScriptBundles(): void
    {
        $bundles = $this->getJavaScriptBundles();
        
        foreach ($bundles as $bundleName => $files) {
            $this->createBundle($bundleName, $files);
        }
    }

    /**
     * Get JavaScript bundle configuration
     */
    private function getJavaScriptBundles(): array
    {
        return [
            'core' => [
                'global.js',
                'cookie.js',
                'bbcode.js',
            ],
            'admin' => [
                'admin.js',
                'user_perm.js',
                'reports.js',
            ],
            'torrent' => [
                'torrent.js',
                'upload.js',
                'validate_upload.js',
                'cover_art.js',
            ],
            'forum' => [
                'comments.js',
                'textareapreview.class.js',
                'forum_search.js',
            ],
            'user' => [
                'user.js',
                'user-hover.js',
                'user_settings.js',
                'user_notifications.js',
            ],
        ];
    }

    /**
     * Create a JavaScript bundle
     */
    private function createBundle(string $bundleName, array $files): void
    {
        $bundleContent = [];
        $bundleContent[] = "/* Bundle: $bundleName */";
        $bundleContent[] = "/* Generated: " . date('Y-m-d H:i:s') . " */";
        $bundleContent[] = "";
        
        foreach ($files as $file) {
            $filePath = $this->jsDir . '/' . $file;
            
            if (!file_exists($filePath)) {
                $this->log("Warning: JavaScript file not found: $file", 'warning');
                continue;
            }
            
            $content = file_get_contents($filePath);
            $bundleContent[] = "/* File: $file */";
            $bundleContent[] = $content;
            $bundleContent[] = "";
        }
        
        $outputPath = $this->outputDir . "/bundles/$bundleName.js";
        $outputDir = dirname($outputPath);
        
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }
        
        $finalContent = implode("\n", $bundleContent);
        
        // Minify for production
        if (!$this->isDevelopment) {
            $finalContent = $this->minifyJavaScript($finalContent);
        }
        
        file_put_contents($outputPath, $finalContent);
        $this->log("Created bundle: $bundleName.js");
    }

    /**
     * Simple JavaScript minification
     */
    private function minifyJavaScript(string $content): string
    {
        // Remove comments
        $content = preg_replace('/\/\*[\s\S]*?\*\//', '', $content);
        $content = preg_replace('/\/\/.*$/', '', $content);
        
        // Remove extra whitespace
        $content = preg_replace('/\s+/', ' ', $content);
        $content = trim($content);
        
        return $content;
    }

    /**
     * Start file watching for development
     */
    public function startWatching(): void
    {
        if ($this->isWatching) {
            return;
        }
        
        $this->log("Starting file watcher for development...");
        $this->isWatching = true;
        
        // Watch SCSS files
        $this->watchDirectory($this->sassDir, '*.scss', [$this, 'onScssChange']);
        
        // Watch JavaScript files
        $this->watchDirectory($this->jsDir, '*.js', [$this, 'onJavaScriptChange']);
        
        $this->log("File watcher started. Press Ctrl+C to stop.");
        
        // Keep the process running
        while ($this->isWatching) {
            sleep(1);
        }
    }

    /**
     * Stop file watching
     */
    public function stopWatching(): void
    {
        $this->isWatching = false;
        $this->log("File watcher stopped");
    }

    /**
     * Watch a directory for changes
     */
    private function watchDirectory(string $directory, string $pattern, callable $callback): void
    {
        // This is a simplified file watcher
        // In production, you might want to use a more sophisticated solution
        $this->watchers[] = [
            'directory' => $directory,
            'pattern' => $pattern,
            'callback' => $callback,
            'last_check' => time(),
        ];
    }

    /**
     * Handle SCSS file changes
     */
    public function onScssChange(string $file): void
    {
        $this->log("SCSS file changed: $file");
        $this->buildScss();
    }

    /**
     * Handle JavaScript file changes
     */
    public function onJavaScriptChange(string $file): void
    {
        $this->log("JavaScript file changed: $file");
        $this->buildJavaScript();
    }

    /**
     * Get build statistics
     */
    public function getBuildStats(): array
    {
        $stats = [
            'scss_files' => 0,
            'js_files' => 0,
            'css_output_size' => 0,
            'js_output_size' => 0,
            'last_build' => null,
        ];
        
        // Count SCSS files
        if (is_dir($this->sassDir)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->sassDir)
            );
            
            foreach ($iterator as $file) {
                if ($file->getExtension() === 'scss') {
                    $stats['scss_files']++;
                }
            }
        }
        
        // Count JavaScript files
        if (is_dir($this->jsDir)) {
            $jsFiles = glob($this->jsDir . '/*.js');
            $stats['js_files'] = count($jsFiles);
        }
        
        // Get output sizes
        $cssDir = $this->outputDir . '/styles';
        if (is_dir($cssDir)) {
            $stats['css_output_size'] = $this->getDirectorySize($cssDir);
        }
        
        $bundlesDir = $this->outputDir . '/bundles';
        if (is_dir($bundlesDir)) {
            $stats['js_output_size'] = $this->getDirectorySize($bundlesDir);
        }
        
        return $stats;
    }

    /**
     * Get directory size in bytes
     */
    private function getDirectorySize(string $directory): int
    {
        $size = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }
        
        return $size;
    }

    /**
     * Clean build artifacts
     */
    public function clean(): void
    {
        $this->log("Cleaning build artifacts...");
        
        // Clean CSS output
        $cssDir = $this->outputDir . '/styles';
        if (is_dir($cssDir)) {
            $this->removeDirectory($cssDir);
        }
        
        // Clean JavaScript bundles
        $bundlesDir = $this->outputDir . '/bundles';
        if (is_dir($bundlesDir)) {
            $this->removeDirectory($bundlesDir);
        }
        
        // Clean config file
        $configPath = $this->rootDir . '/tmp/config-css.js';
        if (file_exists($configPath)) {
            unlink($configPath);
        }
        
        $this->log("Build artifacts cleaned");
    }

    /**
     * Remove directory recursively
     */
    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        
        foreach ($iterator as $file) {
            if ($file->isDir()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }
        
        rmdir($directory);
    }

    /**
     * Log a message
     */
    private function log(string $message, string $level = 'info'): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $levelUpper = strtoupper($level);
        echo "[$timestamp] [$levelUpper] $message\n";
    }
}
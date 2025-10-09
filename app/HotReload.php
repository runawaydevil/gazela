<?php

declare(strict_types=1);

namespace Gazelle;

/**
 * HotReload - PHP integration for development hot-reload
 * 
 * Provides cache invalidation and template reloading support
 * for the development hot-reload system.
 */
class HotReload
{
    private bool $enabled;
    private string $hotReloadUrl;
    private string $cacheDir;
    private array $watchedFiles = [];

    public function __construct(
        bool $enabled = null,
        string $hotReloadUrl = null,
        string $cacheDir = null
    ) {
        $this->enabled = $enabled ?? ($_ENV['HOT_RELOAD_ENABLED'] ?? false);
        $this->hotReloadUrl = $hotReloadUrl ?? ($_ENV['HOT_RELOAD_URL'] ?? 'http://localhost:3001');
        $this->cacheDir = $cacheDir ?? (dirname(__DIR__) . '/cache');
    }

    /**
     * Check if hot-reload is enabled
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Get the hot-reload script tag for HTML injection
     */
    public function getScriptTag(): string
    {
        if (!$this->enabled) {
            return '';
        }

        return sprintf(
            '<script src="%s/hot-reload.js" defer></script>',
            htmlspecialchars($this->hotReloadUrl)
        );
    }

    /**
     * Invalidate template cache
     */
    public function invalidateTemplateCache(): bool
    {
        if (!$this->enabled) {
            return false;
        }

        try {
            // Clear Twig cache if it exists
            $twigCacheDir = $this->cacheDir . '/twig';
            if (is_dir($twigCacheDir)) {
                $this->clearDirectory($twigCacheDir);
            }

            // Clear any other template caches
            $templateCacheDir = $this->cacheDir . '/templates';
            if (is_dir($templateCacheDir)) {
                $this->clearDirectory($templateCacheDir);
            }

            $this->log('Template cache invalidated');
            return true;
        } catch (Exception $e) {
            $this->log('Failed to invalidate template cache: ' . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Invalidate asset cache
     */
    public function invalidateAssetCache(): bool
    {
        if (!$this->enabled) {
            return false;
        }

        try {
            // Clear asset cache files
            $assetCacheFiles = [
                $this->cacheDir . '/asset-manifest.json',
                $this->cacheDir . '/css-cache.json',
                $this->cacheDir . '/js-cache.json',
            ];

            foreach ($assetCacheFiles as $file) {
                if (file_exists($file)) {
                    unlink($file);
                }
            }

            $this->log('Asset cache invalidated');
            return true;
        } catch (Exception $e) {
            $this->log('Failed to invalidate asset cache: ' . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Watch a file for changes
     */
    public function watchFile(string $filePath): void
    {
        if (!$this->enabled) {
            return;
        }

        $realPath = realpath($filePath);
        if ($realPath && !in_array($realPath, $this->watchedFiles)) {
            $this->watchedFiles[] = $realPath;
        }
    }

    /**
     * Check if any watched files have changed
     */
    public function hasChanges(): bool
    {
        if (!$this->enabled || empty($this->watchedFiles)) {
            return false;
        }

        static $lastCheck = [];

        foreach ($this->watchedFiles as $file) {
            if (!file_exists($file)) {
                continue;
            }

            $mtime = filemtime($file);
            $lastMtime = $lastCheck[$file] ?? 0;

            if ($mtime > $lastMtime) {
                $lastCheck[$file] = $mtime;
                return true;
            }
        }

        return false;
    }

    /**
     * Get asset URL with cache busting
     */
    public function getAssetUrl(string $assetPath): string
    {
        if (!$this->enabled) {
            return $assetPath;
        }

        // Add cache buster for development
        $separator = strpos($assetPath, '?') !== false ? '&' : '?';
        return $assetPath . $separator . '_t=' . time();
    }

    /**
     * Inject hot-reload script into HTML
     */
    public function injectScript(string $html): string
    {
        if (!$this->enabled) {
            return $html;
        }

        $script = $this->getScriptTag();
        
        // Try to inject before closing body tag
        if (preg_match('/<\/body>/i', $html)) {
            return preg_replace('/<\/body>/i', $script . "\n</body>", $html, 1);
        }
        
        // Try to inject before closing html tag
        if (preg_match('/<\/html>/i', $html)) {
            return preg_replace('/<\/html>/i', $script . "\n</html>", $html, 1);
        }
        
        // Append to end if no suitable location found
        return $html . "\n" . $script;
    }

    /**
     * Create a middleware for automatic script injection
     */
    public function createMiddleware(): callable
    {
        return function ($request, $response, $next) {
            $response = $next($request, $response);
            
            if ($this->enabled && $this->isHtmlResponse($response)) {
                $body = (string) $response->getBody();
                $modifiedBody = $this->injectScript($body);
                
                $response->getBody()->rewind();
                $response->getBody()->write($modifiedBody);
            }
            
            return $response;
        };
    }

    /**
     * Check if response is HTML
     */
    private function isHtmlResponse($response): bool
    {
        $contentType = $response->getHeaderLine('Content-Type');
        return strpos($contentType, 'text/html') !== false;
    }

    /**
     * Clear directory contents
     */
    private function clearDirectory(string $directory): void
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
    }

    /**
     * Log a message
     */
    private function log(string $message, string $level = 'info'): void
    {
        if (!$this->enabled) {
            return;
        }

        $timestamp = date('Y-m-d H:i:s');
        $levelUpper = strtoupper($level);
        error_log("[$timestamp] [HOT-RELOAD] [$levelUpper] $message");
    }

    /**
     * Get hot-reload status
     */
    public function getStatus(): array
    {
        return [
            'enabled' => $this->enabled,
            'url' => $this->hotReloadUrl,
            'watched_files' => count($this->watchedFiles),
            'cache_dir' => $this->cacheDir,
        ];
    }

    /**
     * Create a development helper for templates
     */
    public static function createTwigExtension(): \Twig\Extension\AbstractExtension
    {
        return new class extends \Twig\Extension\AbstractExtension {
            public function getFunctions(): array
            {
                return [
                    new \Twig\TwigFunction('hot_reload_script', [$this, 'getHotReloadScript'], [
                        'is_safe' => ['html']
                    ]),
                    new \Twig\TwigFunction('asset_url', [$this, 'getAssetUrl']),
                ];
            }

            public function getHotReloadScript(): string
            {
                $hotReload = new HotReload();
                return $hotReload->getScriptTag();
            }

            public function getAssetUrl(string $path): string
            {
                $hotReload = new HotReload();
                return $hotReload->getAssetUrl($path);
            }
        };
    }
}
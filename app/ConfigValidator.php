<?php

declare(strict_types=1);

namespace Gazelle;

/**
 * ConfigValidator - Validates configuration values and dependencies
 */
class ConfigValidator
{
    private array $config;
    private array $errors = [];
    private array $warnings = [];
    
    public function __construct(array $config)
    {
        $this->config = $config;
    }
    
    /**
     * Validate all configuration
     */
    public function validate(): array
    {
        $this->errors = [];
        $this->warnings = [];
        
        $this->validateSecrets();
        $this->validateDatabase();
        $this->validateSite();
        $this->validatePaths();
        $this->validateServices();
        $this->validateSecurity();
        
        return [
            'errors' => $this->errors,
            'warnings' => $this->warnings,
            'valid' => empty($this->errors)
        ];
    }
    
    /**
     * Validate required secrets
     */
    private function validateSecrets(): void
    {
        $requiredSecrets = [
            'ENCKEY' => 'Encryption key for cookies and sessions',
            'AUTHKEY' => 'Authentication key for cookies',
            'RSS_HASH' => 'RSS authentication salt',
            'SEEDBOX_SALT' => 'Seedbox ID hashing salt',
            'AVATAR_SALT' => 'Avatar hashing salt',
        ];
        
        foreach ($requiredSecrets as $key => $description) {
            if (empty($this->config[$key])) {
                $this->errors[] = "Missing required secret: {$key} ({$description})";
            } elseif (strlen($this->config[$key]) < 16) {
                $this->warnings[] = "Secret {$key} is shorter than recommended (16+ characters)";
            }
        }
        
        // Validate tracker secrets
        $trackerSecrets = ['TRACKER_SECRET', 'TRACKER_REPORTKEY'];
        foreach ($trackerSecrets as $key) {
            if (!empty($this->config[$key])) {
                if (strlen($this->config[$key]) !== 32) {
                    $this->errors[] = "Tracker secret {$key} must be exactly 32 characters";
                }
                if (!ctype_alnum($this->config[$key])) {
                    $this->errors[] = "Tracker secret {$key} must contain only alphanumeric characters";
                }
            }
        }
    }
    
    /**
     * Validate database configuration
     */
    private function validateDatabase(): void
    {
        // MySQL validation
        $mysqlRequired = ['MYSQL_HOST', 'MYSQL_DB', 'MYSQL_RW_USER', 'MYSQL_RW_PASS'];
        foreach ($mysqlRequired as $key) {
            if (empty($this->config[$key])) {
                $this->errors[] = "Missing MySQL configuration: {$key}";
            }
        }
        
        // PostgreSQL validation
        $pgRequired = ['PG_HOST', 'PG_DB', 'PG_RW_USER', 'PG_RW_PASS'];
        foreach ($pgRequired as $key) {
            if (empty($this->config[$key])) {
                $this->errors[] = "Missing PostgreSQL configuration: {$key}";
            }
        }
        
        // Validate ports
        if (isset($this->config['MYSQL_PORT']) && !$this->isValidPort($this->config['MYSQL_PORT'])) {
            $this->errors[] = "Invalid MySQL port: {$this->config['MYSQL_PORT']}";
        }
        
        if (isset($this->config['PG_PORT']) && !$this->isValidPort($this->config['PG_PORT'])) {
            $this->errors[] = "Invalid PostgreSQL port: {$this->config['PG_PORT']}";
        }
    }
    
    /**
     * Validate site configuration
     */
    private function validateSite(): void
    {
        if (empty($this->config['SITE_NAME'])) {
            $this->errors[] = "Missing site name configuration";
        }
        
        if (empty($this->config['SITE_HOST'])) {
            $this->errors[] = "Missing site host configuration";
        }
        
        if (empty($this->config['SITE_URL'])) {
            $this->errors[] = "Missing site URL configuration";
        } elseif (!filter_var($this->config['SITE_URL'], FILTER_VALIDATE_URL)) {
            $this->errors[] = "Invalid site URL format: {$this->config['SITE_URL']}";
        }
        
        // Validate launch year
        if (isset($this->config['SITE_LAUNCH_YEAR'])) {
            $year = (int)$this->config['SITE_LAUNCH_YEAR'];
            $currentYear = (int)date('Y');
            if ($year < 2000 || $year > $currentYear + 1) {
                $this->warnings[] = "Site launch year seems unusual: {$year}";
            }
        }
    }
    
    /**
     * Validate file paths
     */
    private function validatePaths(): void
    {
        $paths = [
            'TMPDIR' => 'Temporary directory',
            'STORAGE_PATH_GENERAL' => 'General storage path',
            'STORAGE_PATH_TORRENT' => 'Torrent storage path',
            'STORAGE_PATH_RIPLOG' => 'Riplog storage path',
            'STORAGE_PATH_RIPLOGHTML' => 'Riplog HTML storage path',
            'SERVER_ROOT' => 'Server root directory',
        ];
        
        foreach ($paths as $key => $description) {
            if (empty($this->config[$key])) {
                $this->warnings[] = "Missing path configuration: {$key} ({$description})";
            } elseif (!$this->isAbsolutePath($this->config[$key])) {
                $this->warnings[] = "Path should be absolute: {$key} = {$this->config[$key]}";
            }
        }
    }
    
    /**
     * Validate service configurations
     */
    private function validateServices(): void
    {
        // Validate memcache configuration
        if (isset($this->config['MEMCACHE_HOST_LIST']) && is_array($this->config['MEMCACHE_HOST_LIST'])) {
            foreach ($this->config['MEMCACHE_HOST_LIST'] as $i => $host) {
                if (!isset($host['host']) || !isset($host['port'])) {
                    $this->errors[] = "Invalid memcache host configuration at index {$i}";
                }
            }
        }
        
        // Validate Sphinx configuration
        $sphinxHosts = ['SPHINX_HOST', 'SPHINXQL_HOST'];
        foreach ($sphinxHosts as $key) {
            if (empty($this->config[$key])) {
                $this->warnings[] = "Missing Sphinx configuration: {$key}";
            }
        }
        
        // Validate tracker configuration
        if (!empty($this->config['TRACKER_HOST']) && !empty($this->config['TRACKER_PORT'])) {
            if (!$this->isValidPort($this->config['TRACKER_PORT'])) {
                $this->errors[] = "Invalid tracker port: {$this->config['TRACKER_PORT']}";
            }
        }
    }
    
    /**
     * Validate security settings
     */
    private function validateSecurity(): void
    {
        // Check debug mode in production-like environments
        if (!empty($this->config['DEBUG_MODE']) && $this->isProdLikeEnvironment()) {
            $this->warnings[] = "Debug mode is enabled in production-like environment";
        }
        
        // Check open registration in production
        if (!empty($this->config['OPEN_REGISTRATION']) && $this->isProdLikeEnvironment()) {
            $this->warnings[] = "Open registration is enabled in production-like environment";
        }
        
        // Validate user limits
        if (isset($this->config['USER_LIMIT']) && $this->config['USER_LIMIT'] < 0) {
            $this->errors[] = "User limit cannot be negative";
        }
        
        // Validate login attempt backoff
        if (isset($this->config['LOGIN_ATTEMPT_BACKOFF']) && is_array($this->config['LOGIN_ATTEMPT_BACKOFF'])) {
            $backoff = $this->config['LOGIN_ATTEMPT_BACKOFF'];
            if (count($backoff) < 5) {
                $this->warnings[] = "Login attempt backoff should have at least 5 levels";
            }
        }
    }
    
    /**
     * Check if port number is valid
     */
    private function isValidPort($port): bool
    {
        $port = (int)$port;
        return $port >= 1 && $port <= 65535;
    }
    
    /**
     * Check if path is absolute
     */
    private function isAbsolutePath(string $path): bool
    {
        return $path[0] === '/' || (PHP_OS_FAMILY === 'Windows' && preg_match('/^[A-Z]:/i', $path));
    }
    
    /**
     * Check if we're in a production-like environment
     */
    private function isProdLikeEnvironment(): bool
    {
        $env = strtolower(getenv('APP_ENV') ?: getenv('ENVIRONMENT') ?: 'production');
        return in_array($env, ['production', 'prod', 'staging', 'stage']);
    }
    
    /**
     * Get validation summary
     */
    public function getSummary(): string
    {
        $result = $this->validate();
        
        $summary = "Configuration Validation Summary:\n";
        $summary .= "=====================================\n";
        
        if ($result['valid']) {
            $summary .= "✅ Configuration is valid\n";
        } else {
            $summary .= "❌ Configuration has errors\n";
        }
        
        if (!empty($result['errors'])) {
            $summary .= "\nErrors:\n";
            foreach ($result['errors'] as $error) {
                $summary .= "  - {$error}\n";
            }
        }
        
        if (!empty($result['warnings'])) {
            $summary .= "\nWarnings:\n";
            foreach ($result['warnings'] as $warning) {
                $summary .= "  - {$warning}\n";
            }
        }
        
        return $summary;
    }
}
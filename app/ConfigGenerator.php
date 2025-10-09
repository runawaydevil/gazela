<?php

declare(strict_types=1);

namespace Gazelle;

/**
 * ConfigGenerator - Dynamic configuration generation from environment variables
 * 
 * This class generates configuration files based on environment variables,
 * templates, and fallback values. It supports environment-specific configurations
 * and dynamic site naming.
 */
class ConfigGenerator
{
    private string $environment;
    private array $config = [];
    private array $secrets = [];
    private array $templates = [];
    
    public function __construct(string $environment = null)
    {
        $this->environment = $environment ?? $this->detectEnvironment();
        $this->loadEnvironmentVariables();
        $this->loadSecrets();
        $this->loadTemplates();
    }
    
    /**
     * Generate configuration file content
     */
    public function generate(): string
    {
        $config = $this->buildConfiguration();
        return $this->renderConfiguration($config);
    }
    
    /**
     * Write configuration to file
     */
    public function writeToFile(string $filePath): bool
    {
        $content = $this->generate();
        $result = file_put_contents($filePath, $content);
        
        if ($result === false) {
            throw new \RuntimeException("Failed to write configuration to: {$filePath}");
        }
        
        return true;
    }
    
    /**
     * Validate configuration values
     */
    public function validate(): array
    {
        $config = $this->buildConfiguration();
        $validator = new ConfigValidator($config);
        $result = $validator->validate();
        
        // Return only errors for backward compatibility
        return $result['errors'];
    }
    
    /**
     * Get detailed validation results
     */
    public function validateDetailed(): array
    {
        $config = $this->buildConfiguration();
        $validator = new ConfigValidator($config);
        return $validator->validate();
    }
    
    /**
     * Get dynamic site name based on environment
     */
    public function getSiteName(): string
    {
        $baseName = $this->getConfigValue('SITE_BASE_NAME', 'Gazelle');
        
        switch ($this->environment) {
            case 'development':
                return "{$baseName}-development";
            case 'testing':
                return "{$baseName}-testing";
            case 'staging':
                return "{$baseName}-staging";
            case 'production':
                return $baseName;
            default:
                return "{$baseName}-{$this->environment}";
        }
    }
    
    /**
     * Detect current environment
     */
    private function detectEnvironment(): string
    {
        // Check environment variable first
        $env = getenv('APP_ENV') ?: getenv('ENVIRONMENT') ?: getenv('NODE_ENV');
        
        if ($env) {
            return strtolower($env);
        }
        
        // Check if we're in a container
        if (file_exists('/.dockerenv')) {
            return 'development'; // Default for Docker
        }
        
        // Default fallback
        return 'production';
    }
    
    /**
     * Load environment variables
     */
    private function loadEnvironmentVariables(): void
    {
        // Load all environment variables that start with GAZELLE_
        foreach ($_ENV as $key => $value) {
            if (strpos($key, 'GAZELLE_') === 0) {
                $configKey = substr($key, 8); // Remove GAZELLE_ prefix
                $this->config[$configKey] = $value;
            }
        }
        
        // Also check $_SERVER for environment variables
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'GAZELLE_') === 0) {
                $configKey = substr($key, 8);
                $this->config[$configKey] = $value;
            }
        }
    }
    
    /**
     * Load secrets from environment or Docker secrets
     */
    private function loadSecrets(): void
    {
        $secretKeys = [
            'ENCKEY', 'AUTHKEY', 'RSS_HASH', 'SEEDBOX_SALT', 'AVATAR_SALT',
            'FILE_SALT', 'FOLDER_CLASH_SALT', 'TOP10_SALT', 'USER_AUTH_SALT',
            'USER_HASH_SALT', 'USER_EDIT_SALT', 'TRACKER_SECRET', 'TRACKER_REPORTKEY',
            'MYSQL_RW_PASS', 'MYSQL_RO_PASS', 'MYSQL_PHINX_PASS',
            'PG_RW_PASS', 'PG_RO_PASS', 'PUSH_SERVER_SECRET', 'IMAGE_CACHE_SECRET'
        ];
        
        foreach ($secretKeys as $key) {
            // Try environment variable first
            $value = getenv("GAZELLE_{$key}") ?: getenv($key);
            
            // Try Docker secrets
            if (!$value) {
                $secretFile = "/run/secrets/{$key}";
                if (file_exists($secretFile)) {
                    $value = trim(file_get_contents($secretFile));
                }
            }
            
            // Always generate random value if not set (Docker should auto-generate)
            if (!$value) {
                $value = $this->generateRandomSecret($key);
            }
            
            $this->secrets[$key] = $value;
        }
    }
    
    /**
     * Load configuration templates
     */
    private function loadTemplates(): void
    {
        $templateDir = __DIR__ . '/../misc/config-templates';
        
        if (!is_dir($templateDir)) {
            return;
        }
        
        $templateFiles = [
            'base.php',
            "{$this->environment}.php"
        ];
        
        foreach ($templateFiles as $file) {
            $filePath = "{$templateDir}/{$file}";
            if (file_exists($filePath)) {
                $this->templates[] = include $filePath;
            }
        }
    }
    
    /**
     * Build complete configuration array
     */
    private function buildConfiguration(): array
    {
        $config = [];
        
        // Start with template defaults
        foreach ($this->templates as $template) {
            if (is_array($template)) {
                $config = array_merge($config, $template);
            }
        }
        
        // Apply environment-specific overrides
        $config = array_merge($config, $this->getEnvironmentDefaults());
        
        // Apply environment variables
        $config = array_merge($config, $this->config);
        
        // Apply secrets
        $config = array_merge($config, $this->secrets);
        
        // Apply dynamic values
        $config['SITE_NAME'] = $this->getSiteName();
        $config['SITE_LAUNCH_YEAR'] = date('Y');
        $config['TOP_TEN_HISTORY_BEGIN'] = date('Y-m-d');
        
        return $config;
    }
    
    /**
     * Get environment-specific default values
     */
    private function getEnvironmentDefaults(): array
    {
        $defaults = [
            'SITE_HOST' => 'localhost',
            'MYSQL_HOST' => 'mysql',
            'PG_HOST' => 'pg',
            'SPHINX_HOST' => 'sphinxsearch',
            'TRACKER_HOST' => 'ocelot',
            'MEMCACHE_HOST_LIST' => [['host' => 'memcached', 'port' => 11211, 'buckets' => 1]]
        ];
        
        switch ($this->environment) {
            case 'development':
                return array_merge($defaults, [
                    'SITE_URL' => 'http://localhost:7001',
                    'DEBUG_MODE' => true,
                    'DEBUG_EMAIL' => true,
                    'DEBUG_WARNINGS' => true,
                    'OPEN_REGISTRATION' => true,
                    'DISABLE_IRC' => true,
                    'DISABLE_TRACKER' => false,
                    'SCHEDULER_DELAY' => 1200
                ]);
                
            case 'testing':
                return array_merge($defaults, [
                    'SITE_URL' => 'http://localhost:8001',
                    'DEBUG_MODE' => true,
                    'DEBUG_EMAIL' => true,
                    'OPEN_REGISTRATION' => true,
                    'DISABLE_IRC' => true,
                    'DISABLE_TRACKER' => true
                ]);
                
            case 'production':
                return array_merge($defaults, [
                    'DEBUG_MODE' => false,
                    'DEBUG_EMAIL' => false,
                    'DEBUG_WARNINGS' => false,
                    'OPEN_REGISTRATION' => false,
                    'DISABLE_IRC' => false,
                    'DISABLE_TRACKER' => false
                ]);
                
            default:
                return $defaults;
        }
    }
    
    /**
     * Render configuration as PHP code
     */
    private function renderConfiguration(array $config): string
    {
        $output = "<?php\n\n";
        $output .= "// Auto-generated configuration for environment: {$this->environment}\n";
        $output .= "// Generated at: " . date('Y-m-d H:i:s T') . "\n\n";
        
        foreach ($config as $key => $value) {
            $output .= $this->renderDefine($key, $value);
        }
        
        return $output;
    }
    
    /**
     * Render a single define statement
     */
    private function renderDefine(string $key, $value): string
    {
        if (is_array($value)) {
            $arrayStr = $this->renderArray($value);
            return "define('{$key}', {$arrayStr});\n";
        } elseif (is_bool($value)) {
            $boolStr = $value ? 'true' : 'false';
            return "define('{$key}', {$boolStr});\n";
        } elseif (is_numeric($value)) {
            return "define('{$key}', {$value});\n";
        } else {
            $escapedValue = addslashes($value);
            return "define('{$key}', '{$escapedValue}');\n";
        }
    }
    
    /**
     * Render array as PHP code
     */
    private function renderArray(array $array): string
    {
        $elements = [];
        foreach ($array as $key => $value) {
            if (is_numeric($key)) {
                if (is_array($value)) {
                    $elements[] = $this->renderArray($value);
                } elseif (is_string($value)) {
                    $elements[] = "'" . addslashes($value) . "'";
                } else {
                    $elements[] = var_export($value, true);
                }
            } else {
                if (is_array($value)) {
                    $elements[] = "'{$key}' => " . $this->renderArray($value);
                } elseif (is_string($value)) {
                    $elements[] = "'{$key}' => '" . addslashes($value) . "'";
                } else {
                    $elements[] = "'{$key}' => " . var_export($value, true);
                }
            }
        }
        
        return '[' . implode(', ', $elements) . ']';
    }
    
    /**
     * Generate random secret for development
     */
    private function generateRandomSecret(string $key): string
    {
        $length = 32;
        
        // Some keys need specific lengths
        if (in_array($key, ['TRACKER_SECRET', 'TRACKER_REPORTKEY'])) {
            $length = 32;
        } elseif (in_array($key, ['ENCKEY', 'AUTHKEY'])) {
            $length = 64;
        }
        
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $secret = '';
        
        for ($i = 0; $i < $length; $i++) {
            $secret .= $characters[random_int(0, strlen($characters) - 1)];
        }
        
        return $secret;
    }
    
    /**
     * Get configuration value with fallback
     */
    private function getConfigValue(string $key, $default = null)
    {
        return $this->secrets[$key] ?? $this->config[$key] ?? $default;
    }
}
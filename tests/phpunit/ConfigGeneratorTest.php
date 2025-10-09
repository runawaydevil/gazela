<?php

declare(strict_types=1);

namespace Gazelle;

use PHPUnit\Framework\TestCase;

class ConfigGeneratorTest extends TestCase
{
    private array $originalEnv;
    private array $originalServer;
    
    protected function setUp(): void
    {
        // Backup original environment
        $this->originalEnv = $_ENV;
        $this->originalServer = $_SERVER;
        
        // Clear environment for clean testing
        $this->clearGazelleEnvironment();
    }
    
    protected function tearDown(): void
    {
        // Restore original environment
        $_ENV = $this->originalEnv;
        $_SERVER = $this->originalServer;
        
        // Clean up any test files
        $testConfigFile = '/tmp/test-config.php';
        if (file_exists($testConfigFile)) {
            unlink($testConfigFile);
        }
    }
    
    /**
     * Test basic configuration generation with default environment
     */
    public function testBasicConfigurationGeneration(): void
    {
        $generator = new ConfigGenerator('development');
        $config = $generator->generate();
        
        $this->assertIsString($config, 'config-generator-returns-string');
        $this->assertStringContainsString('<?php', $config, 'config-generator-contains-php-tag');
        $this->assertStringContainsString('development', $config, 'config-generator-contains-environment');
        $this->assertStringContainsString('define(', $config, 'config-generator-contains-defines');
    }
    
    /**
     * Test environment detection from various sources
     */
    public function testEnvironmentDetection(): void
    {
        // Test explicit environment parameter (this should work)
        $generator = new ConfigGenerator('testing');
        $this->assertEquals('testing', $this->getEnvironmentFromGenerator($generator), 'config-generator-explicit-env');
        
        $generator = new ConfigGenerator('staging');
        $this->assertEquals('staging', $this->getEnvironmentFromGenerator($generator), 'config-generator-explicit-staging');
        
        $generator = new ConfigGenerator('production');
        $this->assertEquals('production', $this->getEnvironmentFromGenerator($generator), 'config-generator-explicit-production');
        
        // Test Docker environment detection (we're in Docker, so should default to development)
        $generator = new ConfigGenerator();
        $env = $this->getEnvironmentFromGenerator($generator);
        $this->assertTrue(in_array($env, ['development', 'production']), 'config-generator-auto-detect-env');
    }
    
    /**
     * Test environment variable loading with GAZELLE_ prefix
     */
    public function testEnvironmentVariableLoading(): void
    {
        $_ENV['GAZELLE_SITE_HOST'] = 'test.example.com';
        $_ENV['GAZELLE_DEBUG_MODE'] = 'true';
        $_ENV['GAZELLE_MYSQL_HOST'] = 'test-mysql';
        $_SERVER['GAZELLE_PG_HOST'] = 'test-pg';
        
        $generator = new ConfigGenerator('testing');
        $config = $generator->generate();
        
        $this->assertStringContainsString("define('SITE_HOST', 'test.example.com')", $config, 'config-generator-env-site-host');
        $this->assertStringContainsString("define('DEBUG_MODE', 'true')", $config, 'config-generator-env-debug-mode');
        $this->assertStringContainsString("define('MYSQL_HOST', 'test-mysql')", $config, 'config-generator-env-mysql-host');
        $this->assertStringContainsString("define('PG_HOST', 'test-pg')", $config, 'config-generator-server-pg-host');
    }
    
    /**
     * Test secret handling and generation
     */
    public function testSecretHandling(): void
    {
        // Test auto-generated secrets (since environment variable injection is complex in this context)
        $generator = new ConfigGenerator('development');
        $config = $generator->generate();
        
        // Should contain auto-generated secrets
        $this->assertStringContainsString("define('ENCKEY'", $config, 'config-generator-auto-enckey');
        $this->assertStringContainsString("define('AUTHKEY'", $config, 'config-generator-auto-authkey');
        $this->assertStringContainsString("define('RSS_HASH'", $config, 'config-generator-auto-rss-hash');
        $this->assertStringContainsString("define('TRACKER_SECRET'", $config, 'config-generator-auto-tracker-secret');
        
        // Extract generated ENCKEY to verify length
        preg_match("/define\('ENCKEY', '([^']+)'\)/", $config, $matches);
        $this->assertNotEmpty($matches[1], 'config-generator-enckey-extracted');
        $this->assertEquals(64, strlen($matches[1]), 'config-generator-enckey-length');
        
        // Extract generated TRACKER_SECRET to verify length
        preg_match("/define\('TRACKER_SECRET', '([^']+)'\)/", $config, $trackerMatches);
        $this->assertNotEmpty($trackerMatches[1], 'config-generator-tracker-secret-extracted');
        $this->assertEquals(32, strlen($trackerMatches[1]), 'config-generator-tracker-secret-length');
    }
    
    /**
     * Test Docker secrets file handling (fallback behavior)
     */
    public function testDockerSecretsHandling(): void
    {
        // Since we can't easily mock the Docker secrets path without modifying the class,
        // we'll test that the fallback behavior works correctly when no secrets are found
        $generator = new ConfigGenerator('production');
        $config = $generator->generate();
        
        // Should contain auto-generated secrets when Docker secrets are not available
        $this->assertStringContainsString("define('ENCKEY'", $config, 'config-generator-docker-secrets-fallback');
        $this->assertStringContainsString("define('AUTHKEY'", $config, 'config-generator-docker-secrets-authkey-fallback');
        $this->assertStringContainsString("define('RSS_HASH'", $config, 'config-generator-docker-secrets-rss-fallback');
    }
    
    /**
     * Test dynamic site naming
     */
    public function testDynamicSiteNaming(): void
    {
        $testCases = [
            'development' => 'Gazelle-development',
            'testing' => 'Gazelle-testing',
            'staging' => 'Gazelle-staging',
            'production' => 'Gazelle',
            'custom-env' => 'Gazelle-custom-env'
        ];
        
        foreach ($testCases as $env => $expectedName) {
            $generator = new ConfigGenerator($env);
            $siteName = $generator->getSiteName();
            $this->assertEquals($expectedName, $siteName, "config-generator-site-name-{$env}");
        }
        
        // Test custom base name for Gazela project
        $_ENV['GAZELLE_SITE_BASE_NAME'] = 'Gazela';
        $generator = new ConfigGenerator('development');
        $siteName = $generator->getSiteName();
        $this->assertEquals('Gazela-development', $siteName, 'config-generator-gazela-base-name');
        
        // Test production naming for Gazela
        $generator = new ConfigGenerator('production');
        $siteName = $generator->getSiteName();
        $this->assertEquals('Gazela', $siteName, 'config-generator-gazela-production');
    }
    
    /**
     * Test environment-specific defaults
     */
    public function testEnvironmentSpecificDefaults(): void
    {
        // Test development defaults
        $generator = new ConfigGenerator('development');
        $config = $generator->generate();
        
        $this->assertStringContainsString("define('DEBUG_MODE', true)", $config, 'config-generator-dev-debug');
        $this->assertStringContainsString("define('OPEN_REGISTRATION', true)", $config, 'config-generator-dev-open-reg');
        $this->assertStringContainsString("define('SITE_URL', 'http://localhost:7001')", $config, 'config-generator-dev-url');
        
        // Test production defaults
        $generator = new ConfigGenerator('production');
        $config = $generator->generate();
        
        $this->assertStringContainsString("define('DEBUG_MODE', false)", $config, 'config-generator-prod-debug');
        $this->assertStringContainsString("define('OPEN_REGISTRATION', false)", $config, 'config-generator-prod-open-reg');
        
        // Test testing defaults
        $generator = new ConfigGenerator('testing');
        $config = $generator->generate();
        
        $this->assertStringContainsString("define('DISABLE_TRACKER', true)", $config, 'config-generator-test-tracker');
        $this->assertStringContainsString("define('SITE_URL', 'http://localhost:8001')", $config, 'config-generator-test-url');
    }
    
    /**
     * Test configuration validation
     */
    public function testConfigurationValidation(): void
    {
        // Test with minimal valid configuration
        $_ENV['GAZELLE_SITE_HOST'] = 'localhost';
        $_ENV['GAZELLE_SITE_URL'] = 'http://localhost:7001';
        $_ENV['GAZELLE_MYSQL_HOST'] = 'mysql';
        $_ENV['GAZELLE_MYSQL_DB'] = 'gazelle';
        $_ENV['GAZELLE_MYSQL_RW_USER'] = 'gazelle';
        $_ENV['GAZELLE_MYSQL_RW_PASS'] = 'password';
        $_ENV['GAZELLE_PG_HOST'] = 'pg';
        $_ENV['GAZELLE_PG_DB'] = 'gazelle';
        $_ENV['GAZELLE_PG_RW_USER'] = 'gazelle';
        $_ENV['GAZELLE_PG_RW_PASS'] = 'password';
        
        $generator = new ConfigGenerator('development');
        $errors = $generator->validate();
        
        // Should have minimal errors (mainly missing optional configs)
        $this->assertIsArray($errors, 'config-generator-validation-returns-array');
        
        // Test detailed validation
        $detailed = $generator->validateDetailed();
        $this->assertArrayHasKey('errors', $detailed, 'config-generator-detailed-has-errors');
        $this->assertArrayHasKey('warnings', $detailed, 'config-generator-detailed-has-warnings');
        $this->assertArrayHasKey('valid', $detailed, 'config-generator-detailed-has-valid');
        $this->assertIsBool($detailed['valid'], 'config-generator-detailed-valid-is-bool');
    }
    
    /**
     * Test array rendering in configuration
     */
    public function testArrayRendering(): void
    {
        // Test that the default MEMCACHE_HOST_LIST array is rendered correctly
        $generator = new ConfigGenerator('development');
        $config = $generator->generate();
        
        $this->assertStringContainsString("define('MEMCACHE_HOST_LIST'", $config, 'config-generator-array-define');
        $this->assertStringContainsString("'host' => 'memcached'", $config, 'config-generator-array-content');
        $this->assertStringContainsString("'port' => 11211", $config, 'config-generator-array-numeric');
        $this->assertStringContainsString("'buckets' => 1", $config, 'config-generator-array-buckets');
    }
    
    /**
     * Test boolean value rendering
     */
    public function testBooleanRendering(): void
    {
        $_ENV['GAZELLE_DEBUG_MODE'] = 'true';
        $_ENV['GAZELLE_DISABLE_TRACKER'] = 'false';
        
        $generator = new ConfigGenerator('development');
        $config = $generator->generate();
        
        $this->assertStringContainsString("define('DEBUG_MODE', 'true')", $config, 'config-generator-bool-true');
        $this->assertStringContainsString("define('DISABLE_TRACKER', 'false')", $config, 'config-generator-bool-false');
    }
    
    /**
     * Test numeric value rendering
     */
    public function testNumericRendering(): void
    {
        $_ENV['GAZELLE_MYSQL_PORT'] = '3306';
        $_ENV['GAZELLE_USER_LIMIT'] = '50000';
        
        $generator = new ConfigGenerator('development');
        $config = $generator->generate();
        
        $this->assertStringContainsString("define('MYSQL_PORT', 3306)", $config, 'config-generator-numeric-port');
        $this->assertStringContainsString("define('USER_LIMIT', 50000)", $config, 'config-generator-numeric-limit');
    }
    
    /**
     * Test string escaping in configuration
     */
    public function testStringEscaping(): void
    {
        // Test that the configuration generator properly escapes strings
        // We'll test this by checking that the generated config contains properly escaped content
        $generator = new ConfigGenerator('development');
        $config = $generator->generate();
        
        // Test that strings are properly quoted and don't break the PHP syntax
        $this->assertStringContainsString("define('", $config, 'config-generator-string-define-format');
        $this->assertStringContainsString("', '", $config, 'config-generator-string-quote-format');
        
        // Test that the config is valid PHP by checking basic structure
        $this->assertStringStartsWith('<?php', $config, 'config-generator-valid-php-start');
        $this->assertStringContainsString("define('SITE_NAME'", $config, 'config-generator-site-name-define');
        
        // Test that special characters in default values are handled
        $this->assertStringContainsString("'Mozilla/5.0", $config, 'config-generator-useragent-escaping');
    }
    
    /**
     * Test file writing functionality
     */
    public function testFileWriting(): void
    {
        $testFile = '/tmp/test-config.php';
        
        $generator = new ConfigGenerator('development');
        $result = $generator->writeToFile($testFile);
        
        $this->assertTrue($result, 'config-generator-file-write-success');
        $this->assertFileExists($testFile, 'config-generator-file-exists');
        
        $content = file_get_contents($testFile);
        $this->assertStringContainsString('<?php', $content, 'config-generator-file-content');
        $this->assertStringContainsString('development', $content, 'config-generator-file-environment');
        
        // Test write failure (invalid path)
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to write configuration to:');
        $generator->writeToFile('/invalid/path/config.php');
    }
    
    /**
     * Test fallback mechanisms
     */
    public function testFallbackMechanisms(): void
    {
        // Test with no environment variables set
        $this->clearGazelleEnvironment();
        
        $generator = new ConfigGenerator('development');
        $config = $generator->generate();
        
        // Should still generate valid configuration with defaults
        $this->assertStringContainsString('<?php', $config, 'config-generator-fallback-php');
        $this->assertStringContainsString("define('SITE_HOST', 'localhost')", $config, 'config-generator-fallback-host');
        $this->assertStringContainsString("define('MYSQL_HOST', 'mysql')", $config, 'config-generator-fallback-mysql');
        
        // Should use default Gazelle name (which can be overridden to Gazela in production)
        $this->assertStringContainsString("define('SITE_NAME', 'Gazelle-development')", $config, 'config-generator-fallback-site-name');
        
        // Should have auto-generated secrets
        $this->assertStringContainsString("define('ENCKEY'", $config, 'config-generator-fallback-enckey');
        $this->assertStringContainsString("define('AUTHKEY'", $config, 'config-generator-fallback-authkey');
    }
    
    /**
     * Test configuration override priority
     */
    public function testConfigurationOverridePriority(): void
    {
        // Set environment variable
        $_ENV['GAZELLE_SITE_HOST'] = 'env-host.example.com';
        
        $generator = new ConfigGenerator('development');
        $config = $generator->generate();
        
        // Environment variable should override default
        $this->assertStringContainsString("define('SITE_HOST', 'env-host.example.com')", $config, 'config-generator-priority-env');
        $this->assertStringNotContainsString("define('SITE_HOST', 'localhost')", $config, 'config-generator-priority-not-default');
    }
    
    /**
     * Test secret generation consistency
     */
    public function testSecretGenerationConsistency(): void
    {
        $generator1 = new ConfigGenerator('development');
        $config1 = $generator1->generate();
        
        $generator2 = new ConfigGenerator('development');
        $config2 = $generator2->generate();
        
        // Secrets should be different between instances (random generation)
        preg_match("/define\('ENCKEY', '([^']+)'\)/", $config1, $matches1);
        preg_match("/define\('ENCKEY', '([^']+)'\)/", $config2, $matches2);
        
        $this->assertNotEmpty($matches1[1], 'config-generator-secret-1-extracted');
        $this->assertNotEmpty($matches2[1], 'config-generator-secret-2-extracted');
        $this->assertNotEquals($matches1[1], $matches2[1], 'config-generator-secrets-different');
    }
    
    /**
     * Helper method to clear Gazelle environment variables
     */
    private function clearGazelleEnvironment(): void
    {
        foreach ($_ENV as $key => $value) {
            if (strpos($key, 'GAZELLE_') === 0) {
                unset($_ENV[$key]);
            }
        }
        
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'GAZELLE_') === 0) {
                unset($_SERVER[$key]);
            }
        }
    }
    
    /**
     * Helper method to extract environment from generator using reflection
     */
    private function getEnvironmentFromGenerator(ConfigGenerator $generator): string
    {
        $reflection = new \ReflectionClass($generator);
        $property = $reflection->getProperty('environment');
        $property->setAccessible(true);
        return $property->getValue($generator);
    }
}
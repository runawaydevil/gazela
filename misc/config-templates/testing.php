<?php

// Testing environment configuration template

return [
    // Site configuration
    'SITE_URL' => 'http://localhost:8001',
    
    // Debug settings for testing
    'DEBUG_MODE' => true,
    'DEBUG_EMAIL' => true,
    'DEBUG_WARNINGS' => false, // Less verbose in tests
    'DEBUG_UPLOAD_NOTIFICATION' => false,
    'DEBUG_CONTEST_PAYOUT' => true, // Test mode for contests
    'DEBUG_TRACKER_TOKEN_EXPIRE' => false,
    
    // Feature flags for testing
    'OPEN_REGISTRATION' => true,
    'DISABLE_IRC' => true,
    'DISABLE_TRACKER' => true, // Disable tracker in tests
    
    // Testing database configuration
    'MYSQL_DB' => 'gazelle_test',
    'PG_DB' => 'gz_test',
    
    // Testing-specific passwords
    'MYSQL_RW_PASS' => 'test_password',
    'MYSQL_RO_PASS' => 'test_passro',
    'MYSQL_PHINX_PASS' => 'test_phinx',
    
    'PG_RW_PASS' => 'test_nyalapw',
    'PG_RO_PASS' => 'test_nyropw',
    
    // Fast scheduler for testing
    'SCHEDULER_DELAY' => 60, // 1 minute for faster tests
    
    // Testing-friendly settings
    'USER_LIMIT' => 100, // Limited users for testing
    'STARTING_INVITES' => 10, // More invites for test scenarios
    
    // Relaxed security for testing
    'BLOCK_TOR' => false,
    'BLOCK_OPERA_MINI' => false,
    
    // Testing email settings
    'MAIL_HOST' => 'localhost',
    
    // Testing cache settings
    'MEMCACHE_HOST_LIST' => [['host' => 'localhost', 'port' => 11211, 'buckets' => 1]],
    'CACHE_ID' => 'test',
    
    // Testing secrets (predictable for tests)
    'TRACKER_SECRET' => 'test0000000000000000000000000000',
    'TRACKER_REPORTKEY' => 'test0000000000000000000000000000',
    
    // Testing performance settings
    'MYSQL_SLOW_QUERY_TIMEOUT' => 30, // Very short timeout for tests
    
    // Testing-specific limits
    'MAX_LOG_DEPTH' => 1000, // Smaller log depth for tests
    'USER_TORRENT_DELETE_MAX' => 10, // More deletions allowed in tests
    'USER_TORRENT_DELETE_HOURS' => 1, // Shorter cooldown for tests
    
    // Testing reaper settings
    'MAX_NEVER_SEEDED_PER_RUN' => 100,
    'REMOVE_NEVER_SEEDED_HOUR' => 1,
    'UNSEEDED_NOTIFICATION_HOUR' => [2, 4],
    'REMOVE_UNSEEDED_HOUR' => 6,
    
    // Testing inactivity settings
    'INACTIVE_USER_DEACTIVATE_DAYS' => 7,
    'INACTIVE_USER_WARN_DAYS' => 5,
    
    // Testing paths
    'TMPDIR' => '/tmp/gazelle-test',
    'STORAGE_PATH_GENERAL' => '/tmp/gazelle-test/general',
    'STORAGE_PATH_RIPLOG' => '/tmp/gazelle-test/riplog',
    'STORAGE_PATH_RIPLOGHTML' => '/tmp/gazelle-test/riploghtml',
    'STORAGE_PATH_TORRENT' => '/tmp/gazelle-test/torrent',
    
    // Testing image cache
    'IMAGE_CACHE_ENABLED' => false,
    'IMAGE_CACHE_SECRET' => 'test-image-cache',
    
    // Testing API settings
    'LASTFM_API_KEY' => 'test-lastfm-key',
    'PASSWORD_CHECK_URL' => 'http://localhost:8080/check-password',
    
    // Testing login settings (faster backoff for tests)
    'LOGIN_ATTEMPT_BACKOFF' => [0, 1, 2, 5, 10, 30, 60, 120, 300, 600],
    'LOGIN_SLEEP_USEC' => 1000, // Much faster for tests
];
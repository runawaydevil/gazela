<?php

// Staging environment configuration template

return [
    // Site configuration
    'SITE_URL' => 'https://staging.example.com', // Should be overridden
    
    // Debug settings for staging (limited debugging)
    'DEBUG_MODE' => false,
    'DEBUG_EMAIL' => true, // Keep email debugging for staging
    'DEBUG_WARNINGS' => true, // Show warnings to catch issues
    'DEBUG_UPLOAD_NOTIFICATION' => false,
    'DEBUG_CONTEST_PAYOUT' => true, // Test mode for contests
    'DEBUG_TRACKER_TOKEN_EXPIRE' => false,
    
    // Feature flags for staging
    'OPEN_REGISTRATION' => true, // Allow registration for testing
    'DISABLE_IRC' => false,
    'DISABLE_TRACKER' => false,
    
    // Staging database configuration
    'MYSQL_DB' => 'gazelle_staging',
    'PG_DB' => 'gz_staging',
    
    // Staging-specific passwords (should be overridden)
    'MYSQL_RW_PASS' => 'staging_password',
    'MYSQL_RO_PASS' => 'staging_passro',
    'MYSQL_PHINX_PASS' => 'staging_phinx',
    
    'PG_RW_PASS' => 'staging_nyalapw',
    'PG_RO_PASS' => 'staging_nyropw',
    
    // Moderate scheduler for staging
    'SCHEDULER_DELAY' => 300, // 5 minutes
    
    // Staging-friendly settings
    'USER_LIMIT' => 1000, // Limited users for staging
    'STARTING_INVITES' => 3, // Some invites for testing
    
    // Relaxed security for staging
    'BLOCK_TOR' => false,
    'BLOCK_OPERA_MINI' => false,
    
    // Staging email settings
    'MAIL_HOST' => 'mail.staging.example.com', // Should be overridden
    
    // Staging cache settings
    'CACHE_ID' => 'staging',
    
    // Staging performance settings
    'MYSQL_SLOW_QUERY_TIMEOUT' => 600, // 10 minutes
    
    // Staging paths
    'TMPDIR' => '/var/lib/gazelle/staging/tmp',
    'STORAGE_PATH_GENERAL' => '/var/lib/gazelle/staging/general',
    'STORAGE_PATH_RIPLOG' => '/var/lib/gazelle/staging/riplog',
    'STORAGE_PATH_RIPLOGHTML' => '/var/lib/gazelle/staging/riploghtml',
    'STORAGE_PATH_TORRENT' => '/var/lib/gazelle/staging/torrent',
    
    // Staging static assets
    'STATIC_SERVER' => 'https://static.staging.example.com', // Should be overridden
    
    // Staging IRC settings
    'IRC_HOSTNAME' => 'irc.staging.example.com', // Should be overridden
    'IRC_PORT' => 6697, // SSL port
    
    // Staging tracker settings
    'TRACKER_NAME' => 'tracker.staging.example.com', // Should be overridden
    'TRACKER_PUBLIC_HOST' => 'https://tracker.staging.example.com', // Should be overridden
    
    // Staging image cache
    'IMAGE_CACHE_ENABLED' => true,
    'IMAGE_CACHE_HOST' => 'https://images.staging.example.com', // Should be overridden
    
    // Staging GeoIP
    'GEOIP_SERVER' => 'https://geoip.staging.example.com', // Should be overridden
    
    // Staging push notifications
    'PUSH_SERVER_HOST' => 'https://push.staging.example.com', // Should be overridden
    
    // Staging limits (between development and production)
    'MAX_LOG_DEPTH' => 25000,
    'USER_TORRENT_DELETE_MAX' => 5,
    'USER_TORRENT_DELETE_HOURS' => 12,
    
    // Staging reaper settings (faster than production)
    'MAX_NEVER_SEEDED_PER_RUN' => 2000,
    'REMOVE_NEVER_SEEDED_HOUR' => 24, // 1 day
    'UNSEEDED_NOTIFICATION_HOUR' => [48, 96], // 2, 4 days
    'REMOVE_UNSEEDED_HOUR' => 168, // 1 week
    
    // Staging inactivity settings (shorter than production)
    'INACTIVE_USER_DEACTIVATE_DAYS' => 60, // 2 months
    'INACTIVE_USER_WARN_DAYS' => 53, // 1 week before deactivation
    
    // Staging login settings (moderate security)
    'LOGIN_SLEEP_USEC' => 500000, // 0.5 seconds
    
    // Staging performance optimizations
    'UNSEEDED_DRAIN_INTERVAL' => 3600 * 8, // 8 hours
    'TRACKER_REFRESH_TIMEOUT' => 7,
    
    // Staging image hosting (more permissive than production)
    'IMAGE_HOST_BANNED' => [
        'tinypic.com',
    ],
    'IMAGE_HOST_RECOMMENDED' => [
        'ptpimg.me',
        'imgbox.com',
        'imgur.com', // Allow imgur in staging
    ],
];
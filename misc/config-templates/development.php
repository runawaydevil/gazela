<?php

// Development environment configuration template

return [
    // Site configuration
    'SITE_URL' => 'http://localhost:7001',
    
    // Debug settings
    'DEBUG_MODE' => true,
    'DEBUG_EMAIL' => true,
    'DEBUG_WARNINGS' => true,
    'DEBUG_UPLOAD_NOTIFICATION' => true,
    'DEBUG_CONTEST_PAYOUT' => false,
    'DEBUG_TRACKER_TOKEN_EXPIRE' => false,
    'DEBUG_URI' => '/thisifine/',
    'DEBUG_TRACE' => '',
    
    // Feature flags for development
    'OPEN_REGISTRATION' => true,
    'DISABLE_IRC' => true,
    'DISABLE_TRACKER' => false,
    
    // Development-specific database passwords
    'MYSQL_RW_PASS' => 'password',
    'MYSQL_RO_PASS' => 'passro',
    'MYSQL_PHINX_PASS' => 'sc5tlc9JSCC6',
    
    'PG_RW_PASS' => 'nyalapw',
    'PG_RO_PASS' => 'nyropw',
    
    // Relaxed scheduler for development
    'SCHEDULER_DELAY' => 1200, // 20 minutes instead of default
    
    // Development-friendly settings
    'USER_LIMIT' => 0, // Unlimited users in development
    'STARTING_INVITES' => 5, // More invites for testing
    
    // Relaxed security for development
    'BLOCK_TOR' => false,
    'BLOCK_OPERA_MINI' => false,
    
    // Development email settings
    'MAIL_HOST' => 'localhost',
    
    // Development IRC settings
    'IRC_HOSTNAME' => 'localhost',
    
    // Development tracker settings
    'TRACKER_NAME' => 'localhost:34000',
    'TRACKER_PUBLIC_HOST' => 'http://localhost:34000',
    
    // Development secrets (will be overridden by generated values)
    'TRACKER_SECRET' => '00000000000000000000000000000000',
    'TRACKER_REPORTKEY' => '00000000000000000000000000000000',
    
    // Development push settings
    'PUSH_SERVER_HOST' => '',
    'PUSH_SERVER_SECRET' => 'dev-secret',
    
    // Development image cache
    'IMAGE_CACHE_ENABLED' => false,
    'IMAGE_CACHE_SECRET' => 'dev-image-cache',
    'IMAGE_CACHE_HOST' => 'http://localhost:7001',
    
    // Development GeoIP
    'GEOIP_SERVER' => false,
    
    // Development API keys
    'LASTFM_API_KEY' => false,
    'PASSWORD_CHECK_URL' => '',
    
    // Development donation settings
    'MONERO_DONATION_ADDRESS' => '',
    'BITCOIN_DONATION_XYZPUB' => '',
    
    // Development-specific paths
    'TMPDIR' => '/tmp',
    
    // Development performance settings
    'MYSQL_SLOW_QUERY_TIMEOUT' => 60, // Shorter timeout for development
];
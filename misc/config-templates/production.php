<?php

// Production environment configuration template

return [
    // Site configuration (to be overridden by environment variables)
    'SITE_URL' => 'https://localhost', // Should be overridden
    
    // Production debug settings (all disabled)
    'DEBUG_MODE' => false,
    'DEBUG_EMAIL' => false,
    'DEBUG_WARNINGS' => false,
    'DEBUG_UPLOAD_NOTIFICATION' => false,
    'DEBUG_CONTEST_PAYOUT' => false,
    'DEBUG_TRACKER_TOKEN_EXPIRE' => false,
    'DEBUG_URI' => '',
    'DEBUG_TRACE' => '',
    
    // Production feature flags
    'OPEN_REGISTRATION' => false,
    'DISABLE_IRC' => false,
    'DISABLE_TRACKER' => false,
    
    // Production security settings
    'BLOCK_TOR' => true,
    'BLOCK_OPERA_MINI' => true,
    'HTTP_PROXY' => false,
    
    // Production performance settings
    'MYSQL_SLOW_QUERY_TIMEOUT' => 1200, // 20 minutes
    
    // Production user settings
    'USER_LIMIT' => 50000, // Higher limit for production
    'STARTING_INVITES' => 0, // No free invites in production
    'DONOR_INVITES' => 2,
    
    // Production scheduler settings
    'SCHEDULER_DELAY' => 450, // Default 7.5 minutes
    
    // Production cache settings
    'CACHE_ID' => 'prod',
    
    // Production paths (should be outside web root)
    'TMPDIR' => '/var/lib/gazelle/tmp',
    'STORAGE_PATH_GENERAL' => '/var/lib/gazelle/general',
    'STORAGE_PATH_RIPLOG' => '/var/lib/gazelle/riplog',
    'STORAGE_PATH_RIPLOGHTML' => '/var/lib/gazelle/riploghtml',
    'STORAGE_PATH_TORRENT' => '/var/lib/gazelle/torrent',
    
    // Production static assets
    'STATIC_SERVER' => 'https://static.example.com', // Should be overridden
    
    // Production email settings
    'MAIL_HOST' => 'mail.example.com', // Should be overridden
    
    // Production IRC settings
    'IRC_HOSTNAME' => 'irc.example.com', // Should be overridden
    'IRC_PORT' => 6697, // SSL port for production
    
    // Production tracker settings
    'TRACKER_NAME' => 'tracker.example.com', // Should be overridden
    'TRACKER_PUBLIC_HOST' => 'https://tracker.example.com', // Should be overridden
    
    // Production image cache
    'IMAGE_CACHE_ENABLED' => true,
    'IMAGE_CACHE_HOST' => 'https://images.example.com', // Should be overridden
    
    // Production GeoIP
    'GEOIP_SERVER' => 'https://geoip.example.com', // Should be overridden
    
    // Production push notifications
    'PUSH_SERVER_HOST' => 'https://push.example.com', // Should be overridden
    
    // Production donation settings
    'DONATION_MANAGER_USER_ID' => 1, // Should be overridden
    
    // Production limits and thresholds
    'MAX_LOG_DEPTH' => 50000, // Higher for production
    'COLLAGE_SAMPLE_THRESHOLD' => 6,
    'PERSONAL_COLLAGE_SAMPLE_THRESHOLD' => 6,
    
    // Production reaper settings
    'MAX_NEVER_SEEDED_PER_RUN' => 10000,
    'REMOVE_NEVER_SEEDED_HOUR' => 72, // 3 days
    'UNSEEDED_NOTIFICATION_HOUR' => [168, 336, 504], // 1, 2, 3 weeks
    'REMOVE_UNSEEDED_HOUR' => 672, // 4 weeks
    
    // Production inactivity settings
    'INACTIVE_USER_DEACTIVATE_DAYS' => 180, // 6 months
    'INACTIVE_USER_WARN_DAYS' => 173, // 1 week before deactivation
    
    // Production security
    'LOGIN_SLEEP_USEC' => 1000000, // 1 second to prevent timing attacks
    
    // Production performance optimizations
    'UNSEEDED_DRAIN_INTERVAL' => 3600 * 12, // 12 hours
    'TRACKER_REFRESH_TIMEOUT' => 10, // Longer timeout for production
    
    // Production image hosting restrictions
    'IMAGE_HOST_BANNED' => [
        'imgur.com',
        'tinypic.com',
        'photobucket.com',
    ],
    'IMAGE_HOST_RECOMMENDED' => [
        'ptpimg.me',
        'imgbox.com',
    ],
    
    // Production ranking weights (more conservative)
    'RANKING_WEIGHT' => [
        'uploaded' => [15, 'DataUpload'],
        'downloaded' => [20, 'DataDownload'],
        'uploads' => [20, 'Uploads'],
        'requests' => [15, 'RequestsFilled'],
        'posts' => [8, 'ForumPosts'],
        'bounty' => [5, 'BountySpent'],
        'artists' => [3, 'ArtistsAdded'],
        'collage-add' => [4, 'CollageContributed'],
        'collage-create' => [6, 'CollageCreated'],
        'votes' => [4, 'ReleaseVotes'],
        'bonus' => [3, 'BonusPoints'],
        'comment-t' => [12, 'CommentTorrent'],
    ],
];
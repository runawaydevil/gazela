<?php

// Base configuration template
// This file contains default values that apply to all environments

return [
    // Database configuration
    'MYSQL_HOST' => 'mysql',
    'MYSQL_PORT' => 3306,
    'MYSQL_DB' => 'gazelle',
    'MYSQL_RW_USER' => 'gazelle',
    'MYSQL_RO_USER' => 'gazro',
    'MYSQL_PHINX_USER' => 'root',
    
    'PG_HOST' => 'pg',
    'PG_PORT' => 5432,
    'PG_DB' => 'gz',
    'PG_RW_USER' => 'nyala',
    'PG_RO_USER' => 'nyro',
    
    // Cache configuration
    'MEMCACHE_HOST_LIST' => [['host' => 'memcached', 'port' => 11211, 'buckets' => 1]],
    'CACHE_ID' => 'ops',
    
    // Search configuration
    'SPHINX_HOST' => 'sphinxsearch',
    'SPHINX_PORT' => 9312,
    'SPHINXQL_HOST' => 'sphinxsearch',
    'SPHINXQL_PORT' => 9306,
    'SPHINXQL_SOCK' => false,
    'SPHINX_MAX_MATCHES' => 1000,
    
    // Tracker configuration
    'TRACKER_HOST' => 'ocelot',
    'TRACKER_PORT' => 34000,
    'TRACKER_NAME' => '127.0.0.1:34000',
    'TRACKER_PUBLIC_HOST' => 'https://127.0.0.1:34000',
    'TRACKER_REFRESH_TIMEOUT' => 5,
    
    // Site configuration
    'SITE_HOST' => 'localhost',
    'SITE_LAUNCH_YEAR' => date('Y'),
    'BETA' => false,
    'SOURCE_FLAG' => 'GZL',
    
    // Storage paths
    'TMPDIR' => '/tmp',
    'STORAGE_PATH_GENERAL' => '/var/lib/gazelle/general',
    'STORAGE_PATH_RIPLOG' => '/var/lib/gazelle/riplog',
    'STORAGE_PATH_RIPLOGHTML' => '/var/lib/gazelle/riploghtml',
    'STORAGE_PATH_TORRENT' => '/var/lib/gazelle/torrent',
    'STATIC_SERVER' => '/static',
    'SERVER_ROOT' => '/var/www',
    'SERVER_ROOT_LIVE' => '/var/www',
    
    // System configuration
    'SYSTEM_USER_ID' => 17,
    'PARANOIA_PREVIEW_USER' => 17,
    'DONATION_MANAGER_USER_ID' => 0,
    
    // Security defaults
    'DIGEST_ALGO' => 'sha256',
    'PASSWORD_ALGO' => 'sha256',
    'FAKE_USERAGENT' => 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.11 (KHTML, like Gecko) Chrome/23.0.1271.1 Safari/537.11',
    
    // Feature flags
    'SHOW_LOGO' => true,
    'USER_LIMIT' => 5000,
    'SHOW_PUBLIC_INDEX' => true,
    'FEATURE_EMAIL_REENABLE' => false,
    'BLOCK_TOR' => true,
    'BLOCK_OPERA_MINI' => true,
    'HTTP_PROXY' => false,
    
    // User settings
    'STARTING_UPLOAD' => 3 * 1024 * 1024 * 1024, // 3 GiB
    'STARTING_INVITES' => 0,
    'DONOR_INVITES' => 2,
    'DONOR_RANK_PRICE' => 10,
    'MIN_INVITE_CLASS' => 150, // CLASSLEVEL_MEMBER
    'STAFF_LEVEL' => 820,
    
    // Class levels
    'CLASSLEVEL_USER' => 100,
    'CLASSLEVEL_MEMBER' => 150,
    'CLASSLEVEL_STAFF' => 800,
    
    // Torrent settings
    'STACKABLE_FREELEECH_TOKENS' => true,
    'FREELEECH_TOKEN_EXPIRY_DAYS' => 30,
    'NEUTRAL_LEECH_UNIT' => 'm',
    'NEUTRAL_LEECH_THRESHOLD' => 1024,
    'RATIO_GAMBLE' => 10 * 1024 ** 3, // 10 GiB
    
    // Request settings
    'REQUEST_MIN' => 100, // in MiB
    'REQUEST_TAX' => 0.0,
    
    // Statistics settings
    'DELETE_USER_STATS_DAILY_DAY' => 15,
    'DELETE_USER_STATS_MONTHLY_DAY' => 120,
    
    // Security settings
    'IP_OVERLAPS' => 5,
    'IP_HISTORY_NEW_INTERVAL' => 3600 * 24 * 7, // One week
    'MAX_PATH_LEN' => 200,
    'MAX_LOG_DEPTH' => 10000,
    
    // Collage settings
    'COLLAGE_SAMPLE_THRESHOLD' => 4,
    'PERSONAL_COLLAGE_SAMPLE_THRESHOLD' => 4,
    
    // Random selection settings
    'RANDOM_ARTIST_MIN_ENTRIES' => 3,
    'RANDOM_COLLAGE_MIN_ENTRIES' => 5,
    'RANDOM_TORRENT_MIN_SEEDS' => 3,
    
    // User limits
    'USER_TORRENT_DELETE_MAX' => 3,
    'USER_TORRENT_DELETE_HOURS' => 24,
    
    // Scheduler settings
    'SCHEDULER_DELAY' => 450,
    'UNSEEDED_DRAIN_INTERVAL' => 3600 * 6, // 6 hours
    
    // Image hosting
    'IMAGE_HOST_BANNED' => [],
    'IMAGE_HOST_RECOMMENDED' => [],
    'IMAGE_CACHE_ENABLED' => false,
    
    // Email settings
    'MAIL_HOST' => 'mail.localhost',
    
    // IRC settings
    'IRC_PORT' => 7000,
    'IRC_BOT' => 'Rippy',
    'IRC_HTTP_SOCKET_ADDRESS' => 'http://localhost:51011/',
    'IRC_CHAN' => '#mygazelle',
    'IRC_CHAN_ANNOUNCE' => '#announce',
    'IRC_CHAN_REQUEST' => '#requests',
    'IRC_CHAN_BLOCKED' => '#blocked',
    'IRC_CHAN_STAFF' => '#staff',
    'IRC_CHAN_MOD' => '#staff',
    'IRC_CHAN_DEV' => '#gazelle-lab',
    'IRC_CHAN_STATUS' => '#gazelle-status',
    
    // Push notifications
    'PUSH_SERVER_HOST' => '',
    'PUSH_SETTINGS_WIKI_PAGE_ID' => 0,
    
    // GeoIP
    'GEOIP_SERVER' => false,
    'COUNTRY_MINIMUM' => 20,
    'COUNTRY_STEP' => 10,
    
    // API settings
    'LASTFM_API_KEY' => false,
    'PASSWORD_CHECK_URL' => '',
    
    // Top 10 settings
    'TOP_TEN_HEADING' => 'Top 10',
    
    // Login settings
    'LOGIN_ATTEMPT_BACKOFF' => [0, 30, 90, 300, 900, 10800, 21600, 86400, 259200, 604800],
    'LOGIN_SLEEP_USEC' => 600000,
    
    // Hidden tags
    'HIDDEN_TAGS' => [0],
    
    // Performance monitoring
    'IGNORE_PAGE_MAX_MEMORY' => ['artist', 'bookmark'],
    'IGNORE_PAGE_MAX_TIME' => ['top10'],
    
    // Reseeding settings
    'RESEED_NEVER_ACTIVE_TORRENT' => 3,
    'RESEED_TORRENT' => 14,
    
    // Template settings
    'TEMPLATE_PATH' => 'templates/',
    
    // Inactivity settings
    'INACTIVE_USER_DEACTIVATE_DAYS' => 120,
    'INACTIVE_USER_WARN_DAYS' => 113, // INACTIVE_USER_DEACTIVATE_DAYS - 7
    
    // Reaper settings
    'MAX_NEVER_SEEDED_PER_RUN' => 4000,
    'REMOVE_NEVER_SEEDED_HOUR' => 72,
    'UNSEEDED_NOTIFICATION_HOUR' => [168, 336], // 1 week, 2 weeks
    'REMOVE_UNSEEDED_HOUR' => 504, // 3 weeks
    
    // Ranking weights
    'RANKING_WEIGHT' => [
        'uploaded' => [10, 'DataUpload'],
        'downloaded' => [25, 'DataDownload'],
        'uploads' => [25, 'Uploads'],
        'requests' => [15, 'RequestsFilled'],
        'posts' => [6, 'ForumPosts'],
        'bounty' => [4, 'BountySpent'],
        'artists' => [2, 'ArtistsAdded'],
        'collage-add' => [5, 'CollageContributed'],
        'collage-create' => [8, 'CollageCreated'],
        'votes' => [7, 'ReleaseVotes'],
        'bonus' => [4, 'BonusPoints'],
        'comment-t' => [16, 'CommentTorrent'],
    ],
    
    // Binary paths
    'BIN_COMPOSER' => '/usr/local/bin/composer',
    'BIN_GIT' => '/usr/bin/git',
    'BIN_PHINX' => '/var/www/vendor/bin/phinx',
    'PHINX_MYSQL' => '/var/www/phinx.php',
    
    // QR Code settings
    'QRCODE_LOGO' => '/var/www/public/android-chrome-192x192.png',
];
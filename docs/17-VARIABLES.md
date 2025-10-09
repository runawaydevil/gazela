# Variáveis de Configuração do Sistema Gazela + Ocelot

Este documento mapeia todas as variáveis de configuração do sistema integrado Gazela + Ocelot.

## 📊 Estatísticas Gerais

- **Gazela (PHP)**: ~336 variáveis de configuração
- **Ocelot (C++)**: ~32 variáveis de configuração
- **Total**: ~368 variáveis de configuração

## 🏗️ Gazela (PHP) - Variáveis Principais

### Configurações Gerais do Site
```php
// Identidade do site
defined('SITE_NAME') or define('SITE_NAME', 'Gazelle');
defined('SITE_HOST') or define('SITE_HOST', 'localhost');
defined('SITE_URL') or define('SITE_URL', 'https://' . SITE_HOST);
defined('SITE_LAUNCH_YEAR') or define('SITE_LAUNCH_YEAR', 2018);
defined('BETA') or define('BETA', false);

// Hosts alternativos
defined('ALT_SITE_HOST') or define('ALT_SITE_HOST', SITE_HOST);
defined('ALT_SITE_URL') or define('ALT_SITE_URL', 'https://' . ALT_SITE_HOST);

// Sistema
defined('SYSTEM_USER_ID') or define('SYSTEM_USER_ID', 17);
defined('PARANOIA_PREVIEW_USER') or define('PARANOIA_PREVIEW_USER', SYSTEM_USER_ID);
defined('DONATION_MANAGER_USER_ID') or define('DONATION_MANAGER_USER_ID', 0);
```

### Caminhos e Armazenamento
```php
// Diretórios temporários
defined('TMPDIR') or define('TMPDIR', '/tmp');

// Caminhos de armazenamento
defined('STORAGE_PATH_GENERAL')    or define('STORAGE_PATH_GENERAL',    '/var/lib/gazelle/general');
defined('STORAGE_PATH_RIPLOG')     or define('STORAGE_PATH_RIPLOG',     '/var/lib/gazelle/riplog');
defined('STORAGE_PATH_RIPLOGHTML') or define('STORAGE_PATH_RIPLOGHTML', '/var/lib/gazelle/riploghtml');
defined('STORAGE_PATH_TORRENT')    or define('STORAGE_PATH_TORRENT',    '/var/lib/gazelle/torrent');

// Servidor de assets
defined('STATIC_SERVER') or define('STATIC_SERVER', '/static');
defined('SERVER_ROOT') or define('SERVER_ROOT', '/var/www');
defined('SERVER_ROOT_LIVE') or define('SERVER_ROOT_LIVE', SERVER_ROOT);
```

### Chaves Secretas (OBRIGATÓRIAS)
```php
// Chaves de criptografia e autenticação
defined('ENCKEY') or define('ENCKEY', 'changeme');
defined('AUTHKEY') or define('AUTHKEY', 'changeme');
defined('RSS_HASH') or define('RSS_HASH', 'changeme');

// Salts para hashing
defined('AVATAR_SALT') or define('AVATAR_SALT', 'changeme');
defined('FILE_SALT') or define('FILE_SALT', 'changeme');
defined('FOLDER_CLASH_SALT') or define('FOLDER_CLASH_SALT', 'changeme');
defined('SEEDBOX_SALT') or define('SEEDBOX_SALT', 'changeme');
defined('TOP10_SALT') or define('TOP10_SALT', 'changeme');
defined('USER_AUTH_SALT') or define('USER_AUTH_SALT', 'changeme');
defined('USER_HASH_SALT') or define('USER_HASH_SALT', 'changeme');
defined('USER_EDIT_SALT') or define('USER_EDIT_SALT', 'changeme');
```

### Configurações MySQL
```php
// Host e porta
defined('MYSQL_HOST') or define('MYSQL_HOST', 'mysql');
defined('MYSQL_PORT') or define('MYSQL_PORT', 3306);
defined('MYSQL_SOCK') or define('MYSQL_SOCK', null);

// Banco de dados
defined('MYSQL_DB') or define('MYSQL_DB', 'gazelle');

// Usuários Read-Write
defined('MYSQL_RW_USER') or define('MYSQL_RW_USER', 'gazelle');
defined('MYSQL_RW_PASS') or define('MYSQL_RW_PASS', 'password');

// Usuários Read-Only
defined('MYSQL_RO_USER') or define('MYSQL_RO_USER', 'gazro');
defined('MYSQL_RO_PASS') or define('MYSQL_RO_PASS', 'passro');

// Usuários específicos
defined('MYSQL_PHINX_USER') or define('MYSQL_PHINX_USER', 'root');
defined('MYSQL_PHINX_PASS') or define('MYSQL_PHINX_PASS', 'sc5tlc9JSCC6');
```

### Configurações PostgreSQL
```php
// Host e porta
defined('PG_HOST') or define('PG_HOST', 'pg');
defined('PG_PORT') or define('PG_PORT', 5432);

// Banco de dados
defined('PG_DB') or define('PG_DB', 'gz');

// Usuários
defined('PG_USER') or define('PG_USER', 'nyala');
defined('PG_PASS') or define('PG_PASS', 'nyalapw');
defined('PG_RO_USER') or define('PG_RO_USER', 'nyro');
defined('PG_RO_PASS') or define('PG_RO_PASS', 'nyropw');
```

### Configurações Memcached
```php
// Lista de servidores Memcached
defined('MEMCACHE_HOST_LIST') or define('MEMCACHE_HOST_LIST', [
    ['host' => 'memcached', 'port' => 11211, 'buckets' => 1]
]);
```

### Configurações Sphinx
```php
// Host e porta
defined('SPHINX_HOST') or define('SPHINX_HOST', 'sphinxsearch');
defined('SPHINX_PORT') or define('SPHINX_PORT', 36307);
defined('SPHINXQL_HOST') or define('SPHINXQL_HOST', SPHINX_HOST);
defined('SPHINXQL_PORT') or define('SPHINXQL_PORT', SPHINX_PORT);
defined('SPHINXQL_SOCK') or define('SPHINXQL_SOCK', null);
```

### Configurações Ocelot (Integração)
```php
// Controle do tracker
defined('DISABLE_TRACKER') or define('DISABLE_TRACKER', false);

// Host e porta do Ocelot
defined('TRACKER_HOST') or define('TRACKER_HOST', 'ocelot');
defined('TRACKER_PORT') or define('TRACKER_PORT', 34000);
defined('TRACKER_NAME') or define('TRACKER_NAME', '127.0.0.1' . ":" . TRACKER_PORT);

// Chaves secretas do Ocelot
defined('TRACKER_SECRET') or define('TRACKER_SECRET', '00000000000000000000000000000000');
defined('TRACKER_REPORTKEY') or define('TRACKER_REPORTKEY', '00000000000000000000000000000000');

// Timeouts
defined('TRACKER_REFRESH_TIMEOUT') or define('TRACKER_REFRESH_TIMEOUT', 5);

// Debug
defined('DEBUG_TRACKER_TOKEN_EXPIRE') or define('DEBUG_TRACKER_TOKEN_EXPIRE', false);
```

### Configurações de Usuários
```php
// Classes de usuário
defined('USER_CLASS') or define('USER_CLASS', [
    'User' => 0,
    'Member' => 1,
    'Power User' => 2,
    'Elite' => 3,
    'Torrent Master' => 4,
    'VIP' => 5,
    'Moderator' => 10,
    'Administrator' => 20,
    'Sysop' => 30
]);

// Limites de usuários
defined('USER_LIMITS') or define('USER_LIMITS', [
    'max_torrents' => 1000,
    'max_requests' => 100,
    'max_collages' => 10
]);
```

### Configurações de Upload
```php
// Mídia principal
defined('PRIMARY_MEDIA') or define('PRIMARY_MEDIA', 'audio');

// Categorias
defined('CATEGORY') or define('CATEGORY', [
    'Music',
    'Applications',
    'E-Books',
    'Audiobooks',
    'Comedy',
    'Comics'
]);

// Formatos
defined('FORMAT') or define('FORMAT', [
    'MP3',
    'FLAC',
    'AAC',
    'AC3',
    'DTS'
]);
```

### Configurações de Cache
```php
// Configurações de cache
defined('CACHE_BULK_FLUSH') or define('CACHE_BULK_FLUSH', 500);
defined('CACHE_EXPIRY') or define('CACHE_EXPIRY', 3600);
```

### Configurações de Email
```php
// SMTP
defined('SMTP_HOST') or define('SMTP_HOST', 'localhost');
defined('SMTP_PORT') or define('SMTP_PORT', 587);
defined('SMTP_USER') or define('SMTP_USER', '');
defined('SMTP_PASS') or define('SMTP_PASS', '');
defined('SMTP_FROM') or define('SMTP_FROM', 'noreply@' . SITE_HOST);
```

### Configurações IRC
```php
// IRC
defined('IRC_HOSTNAME') or define('IRC_HOSTNAME', 'localhost');
defined('IRC_PORT') or define('IRC_PORT', 6667);
defined('IRC_CHAN') or define('IRC_CHAN', '#gazelle');
defined('IRC_CHAN_DEV') or define('IRC_CHAN_DEV', '#gazelle-dev');
```

### Configurações de Doação
```php
// Monero
defined('MONERO_DONATION_ADDRESS') or define('MONERO_DONATION_ADDRESS', '');

// Bitcoin
defined('BITCOIN_DONATION_XYZPUB') or define('BITCOIN_DONATION_XYZPUB', '');
```

### Configurações de Debug
```php
// Debug
defined('DEBUG_MODE') or define('DEBUG_MODE', false);
defined('DEBUG_EMAIL') or define('DEBUG_EMAIL', false);
defined('DEBUG_WARNINGS') or define('DEBUG_WARNINGS', false);
defined('DEBUG_UPLOAD_NOTIFICATION') or define('DEBUG_UPLOAD_NOTIFICATION', false);
```

## 🎯 Ocelot (C++) - Variáveis Principais

### Configurações de Rede
```cpp
// Porta e conexões
add("listen_port", 34000u);
add("max_connections", 1024u);
add("max_middlemen", 20000u);
add("max_read_buffer", 4096u);
add("connection_timeout", 10u);
add("keepalive_timeout", 0u);
add("daemonize", false);
```

### Configurações de Tracker
```cpp
// Intervalos de anúncio
add("announce_interval", 1800u);
add("announce_jitter", 240u);
add("max_request_size", 4096u);
add("numwant_limit", 50u);
add("request_log_size", 500u);
```

### Configurações de Tempo
```cpp
// Timeouts e intervalos
add("del_reason_lifetime", 86400u);
add("peers_timeout", 7200u);
add("reap_peers_interval", 1800u);
add("schedule_interval", 3u);
```

### Configurações MySQL
```cpp
// Conexão MySQL
add("mysql_db", "gazelle");
add("mysql_host", "localhost");
add("mysql_port", 3306u);
add("mysql_username", "");
add("mysql_password", "");
```

### Configurações de Comunicação com Site
```cpp
// Comunicação com Gazela
add("site_host", "127.0.0.1");
add("site_service", "http");
add("site_path", "");
add("site_password", "00000000000000000000000000000000");
add("report_password", "00000000000000000000000000000000");
```

### Configurações de Log
```cpp
// Logging
add("log", false);
add("log_path", "ocelot");
add("report_path", "/tmp");
```

### Configurações de Debug
```cpp
// Modo somente leitura
add("readonly", false);
```

## 🔗 Variáveis de Integração

### Sincronização Gazela ↔ Ocelot
```php
// Gazela → Ocelot
TRACKER_SECRET    = site_password (Ocelot)
TRACKER_REPORTKEY = report_password (Ocelot)
TRACKER_HOST      = mysql_host (Ocelot)
TRACKER_PORT      = listen_port (Ocelot)

// Ocelot → Gazela
mysql_host     = MYSQL_HOST (Gazela)
mysql_username = MYSQL_RW_USER (Gazela)
mysql_password = MYSQL_RW_PASS (Gazela)
mysql_db       = MYSQL_DB (Gazela)
mysql_port     = MYSQL_PORT (Gazela)
```

### Variáveis de Ambiente Docker
```yaml
# docker-compose.yml
environment:
  - MYSQL_USER=gazelle
  - MYSQL_PASSWORD=password
  - DEVELOPMENT=true
```

## 📋 Configurações por Ambiente

### Desenvolvimento (`misc/example.local.config.php`)
```php
define('SITE_URL', 'http://localhost:7001');
define('DISABLE_TRACKER', false);
define('DISABLE_IRC', true);
define('DEBUG_EMAIL', true);
define('DEBUG_MODE', true);
define('OPEN_REGISTRATION', true);
define('MEMCACHE_HOST_LIST', [['host' => 'memcached', 'port' => 11211, 'buckets' => 1]]);
```

### Produção (`misc/example.production.config.php`)
```php
define('SITE_NAME', 'Gazelle');
define('SITE_HOST', 'localhost');
define('TRACKER_HOST', '10.0.0.2');
define('TRACKER_NAME', 'tracker.example.com');
define('TRACKER_PORT', 12345);
define('SQLHOST', '10.0.0.1');
define('IRC_HOSTNAME', 'irc.example.com');
```

## 🚨 Variáveis Críticas

### OBRIGATÓRIAS para Produção
```php
// Chaves secretas (32 caracteres)
ENCKEY, AUTHKEY, RSS_HASH
AVATAR_SALT, FILE_SALT, SEEDBOX_SALT
TRACKER_SECRET, TRACKER_REPORTKEY

// Credenciais de banco
MYSQL_RW_USER, MYSQL_RW_PASS
MYSQL_RO_USER, MYSQL_RO_PASS

// Configurações de rede
SITE_HOST, SITE_URL
TRACKER_HOST, TRACKER_PORT
```

### Recomendadas para Produção
```php
// Configurações de segurança
DISABLE_TRACKER = false
DEBUG_MODE = false
OPEN_REGISTRATION = false

// Configurações de performance
CACHE_BULK_FLUSH = 500
MEMCACHE_HOST_LIST = [servers]
```

## 🔧 Gerenciamento de Variáveis

### Arquivos de Configuração
1. **`lib/config.php`**: Configurações padrão
2. **`lib/override.config.php`**: Overrides de produção
3. **`misc/example.local.config.php`**: Exemplo para desenvolvimento
4. **`misc/example.production.config.php`**: Exemplo para produção
5. **`misc/ocelot/ocelot.conf`**: Configuração do Ocelot

### Ordem de Carregamento
1. `lib/config.php` (valores padrão)
2. `lib/override.config.php` (overrides)
3. Variáveis de ambiente Docker
4. `misc/ocelot/ocelot.conf` (Ocelot)

### Validação
```php
// Verificar se variáveis críticas estão definidas
if (ENCKEY === 'changeme') {
    die('ENCKEY deve ser alterada!');
}

if (strlen(TRACKER_SECRET) !== 32) {
    die('TRACKER_SECRET deve ter 32 caracteres!');
}
```

## 📊 Monitoramento de Variáveis

### Logs de Configuração
```php
// Debug de configurações
if (DEBUG_MODE) {
    error_log("SITE_NAME: " . SITE_NAME);
    error_log("TRACKER_HOST: " . TRACKER_HOST);
    error_log("MYSQL_HOST: " . MYSQL_HOST);
}
```

### Verificação de Integridade
```bash
# Verificar se todas as variáveis estão definidas
php -r "include 'lib/config.php'; echo 'Config loaded successfully';"
```

## 🎯 Próximos Passos

1. **Documentar**: Todas as variáveis específicas do projeto
2. **Validar**: Configurações críticas
3. **Monitorar**: Uso e performance
4. **Otimizar**: Configurações para produção
5. **Backup**: Configurações de produção

---

**Total de Variáveis**: ~368 variáveis de configuração
**Críticas**: ~15 variáveis obrigatórias
**Recomendadas**: ~50 variáveis para produção

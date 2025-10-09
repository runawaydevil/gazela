# The Change: Migração para Sistema .env Unificado

Este documento detalha todas as mudanças necessárias para implementar um sistema de configuração unificado usando arquivo `.env` para Gazela + Ocelot.

## 🎯 Objetivo

Migrar de múltiplos arquivos de configuração para um único arquivo `.env` na raiz do projeto, gerenciando todas as ~368 variáveis de configuração de forma centralizada.

## 📋 Mudanças Necessárias

### 1. Estrutura de Arquivos

#### Arquivos a Criar
```
.env                          # Arquivo principal de configuração
.env.example                  # Template com valores padrão
.env.local                    # Configurações locais (gitignored)
.env.production               # Template para produção
scripts/
├── env-to-gazelle.php        # Conversor .env → Gazela
├── env-to-ocelot.sh          # Conversor .env → Ocelot
├── validate-env.php          # Validador de configurações
└── generate-configs.sh        # Gerador de todos os configs
```

#### Arquivos a Modificar
```
lib/config.php                # Adicionar suporte a .env
docker-compose.yml            # Usar variáveis do .env
misc/ocelot/entrypoint.sh     # Gerar ocelot.conf do .env
```

#### Arquivos a Manter (Compatibilidade)
```
lib/override.config.php       # Manter para compatibilidade
misc/ocelot/ocelot.conf       # Gerado automaticamente
```

### 2. Arquivo .env Principal

#### Estrutura do .env
```env
# ===========================================
# GAZELA + OCELOT - CONFIGURAÇÃO UNIFICADA
# ===========================================

# === CONFIGURAÇÕES GERAIS ===
SITE_NAME=Gazela
SITE_HOST=localhost
SITE_URL=http://localhost:7001
SITE_LAUNCH_YEAR=2024
BETA=false

# === BANCO DE DADOS MYSQL ===
MYSQL_HOST=mysql
MYSQL_PORT=3306
MYSQL_DB=gazelle
MYSQL_RW_USER=gazelle
MYSQL_RW_PASS=password
MYSQL_RO_USER=gazro
MYSQL_RO_PASS=passro
MYSQL_PHINX_USER=root
MYSQL_PHINX_PASS=sc5tlc9JSCC6

# === BANCO DE DADOS POSTGRESQL ===
PG_HOST=pg
PG_PORT=5432
PG_DB=gz
PG_USER=nyala
PG_PASS=nyalapw
PG_RO_USER=nyro
PG_RO_PASS=nyropw

# === CACHE MEMCACHED ===
MEMCACHE_HOST=memcached
MEMCACHE_PORT=11211

# === BUSCA SPHINX ===
SPHINX_HOST=sphinxsearch
SPHINX_PORT=36307

# === OCELOT TRACKER ===
OCELOT_LISTEN_PORT=34000
OCELOT_MAX_CONNECTIONS=1024
OCELOT_MAX_MIDDLEMEN=2000
OCELOT_MAX_READ_BUFFER=4096
OCELOT_CONNECTION_TIMEOUT=10
OCELOT_KEEPALIVE_TIMEOUT=0
OCELOT_DAEMONIZE=false

# === OCELOT TRACKER REQUESTS ===
OCELOT_ANNOUNCE_INTERVAL=900
OCELOT_ANNOUNCE_JITTER=30
OCELOT_MAX_REQUEST_SIZE=4096
OCELOT_NUMWANT_LIMIT=10
OCELOT_REQUEST_LOG_SIZE=500

# === OCELOT TIMERS ===
OCELOT_DEL_REASON_LIFETIME=600
OCELOT_PEERS_TIMEOUT=120
OCELOT_REAP_PEERS_INTERVAL=300
OCELOT_SCHEDULE_INTERVAL=3

# === OCELOT MYSQL ===
OCELOT_MYSQL_HOST=mysql
OCELOT_MYSQL_PORT=3306
OCELOT_MYSQL_USERNAME=gazelle
OCELOT_MYSQL_PASSWORD=password
OCELOT_MYSQL_DB=gazelle

# === OCELOT SITE COMMUNICATION ===
OCELOT_SITE_HOST=127.0.0.1
OCELOT_SITE_SERVICE=http
OCELOT_SITE_PATH=
OCELOT_SITE_PASSWORD=00000000000000000000000000000000
OCELOT_REPORT_PASSWORD=00000000000000000000000000000000

# === OCELOT LOGGING ===
OCELOT_LOG=false
OCELOT_LOG_PATH=/tmp/ocelot
OCELOT_REPORT_PATH=/tmp/ocelot

# === OCELOT DEBUG ===
OCELOT_READONLY=false

# === CHAVES SECRETAS ===
ENCKEY=changeme_32_chars_long_secret_key
AUTHKEY=changeme_32_chars_long_secret_key
RSS_HASH=changeme_32_chars_long_secret_key
AVATAR_SALT=changeme_32_chars_long_secret_key
FILE_SALT=changeme_32_chars_long_secret_key
FOLDER_CLASH_SALT=changeme_32_chars_long_secret_key
SEEDBOX_SALT=changeme_32_chars_long_secret_key
TOP10_SALT=changeme_32_chars_long_secret_key
USER_AUTH_SALT=changeme_32_chars_long_secret_key
USER_HASH_SALT=changeme_32_chars_long_secret_key
USER_EDIT_SALT=changeme_32_chars_long_secret_key

# === CONFIGURAÇÕES DE DESENVOLVIMENTO ===
DEBUG_MODE=true
DEBUG_EMAIL=true
DEBUG_WARNINGS=true
DEBUG_UPLOAD_NOTIFICATION=true
OPEN_REGISTRATION=true
DISABLE_TRACKER=false
DISABLE_IRC=true

# === CONFIGURAÇÕES DE ARMAZENAMENTO ===
TMPDIR=/tmp
STORAGE_PATH_GENERAL=/var/lib/gazelle/general
STORAGE_PATH_RIPLOG=/var/lib/gazelle/riplog
STORAGE_PATH_RIPLOGHTML=/var/lib/gazelle/riploghtml
STORAGE_PATH_TORRENT=/var/lib/gazelle/torrent

# === CONFIGURAÇÕES DE ASSETS ===
STATIC_SERVER=/static
SERVER_ROOT=/var/www
SERVER_ROOT_LIVE=/var/www

# === CONFIGURAÇÕES DE SISTEMA ===
SYSTEM_USER_ID=17
PARANOIA_PREVIEW_USER=17
DONATION_MANAGER_USER_ID=0

# === CONFIGURAÇÕES DE EMAIL ===
SMTP_HOST=localhost
SMTP_PORT=587
SMTP_USER=
SMTP_PASS=
SMTP_FROM=noreply@localhost

# === CONFIGURAÇÕES IRC ===
IRC_HOSTNAME=localhost
IRC_PORT=6667
IRC_CHAN=#gazelle
IRC_CHAN_DEV=#gazelle-dev

# === CONFIGURAÇÕES DE DOAÇÃO ===
MONERO_DONATION_ADDRESS=
BITCOIN_DONATION_XYZPUB=

# === CONFIGURAÇÕES DE CACHE ===
CACHE_BULK_FLUSH=500
CACHE_EXPIRY=3600

# === CONFIGURAÇÕES DE TOP 10 ===
TOP_TEN_HISTORY_BEGIN=2023-06-23
TOP_TEN_HEADING=Top 10
```

### 3. Scripts de Conversão

#### env-to-gazelle.php
```php
<?php
/**
 * Converte arquivo .env para configurações do Gazela
 * Gera lib/override.config.php automaticamente
 */

class EnvToGazelle {
    private $envFile = '.env';
    private $outputFile = 'lib/override.config.php';
    
    public function convert() {
        $envVars = $this->loadEnvFile();
        $phpConfig = $this->generatePhpConfig($envVars);
        $this->writeConfigFile($phpConfig);
    }
    
    private function loadEnvFile() {
        // Implementar carregamento do .env
    }
    
    private function generatePhpConfig($vars) {
        // Implementar geração do PHP
    }
    
    private function writeConfigFile($config) {
        // Implementar escrita do arquivo
    }
}
```

#### env-to-ocelot.sh
```bash
#!/bin/bash
# Converte arquivo .env para configurações do Ocelot
# Gera misc/ocelot/ocelot.conf automaticamente

ENV_FILE=".env"
OUTPUT_FILE="misc/ocelot/ocelot.conf"

convert_env_to_ocelot() {
    echo "# Ocelot config file" > "$OUTPUT_FILE"
    echo "# Generated from .env file" >> "$OUTPUT_FILE"
    echo "" >> "$OUTPUT_FILE"
    
    # Converter variáveis específicas do Ocelot
    grep "^OCELOT_" "$ENV_FILE" | while IFS='=' read -r key value; do
        ocelot_key=$(echo "$key" | sed 's/^OCELOT_//' | tr '[:upper:]' '[:lower:]')
        echo "$ocelot_key = $value" >> "$OUTPUT_FILE"
    done
}

convert_env_to_ocelot
```

#### validate-env.php
```php
<?php
/**
 * Valida arquivo .env
 * Verifica tipos, formatos e dependências
 */

class EnvValidator {
    private $envFile = '.env';
    private $errors = [];
    
    public function validate() {
        $this->validateRequired();
        $this->validateFormats();
        $this->validateDependencies();
        return empty($this->errors);
    }
    
    private function validateRequired() {
        $required = [
            'SITE_NAME', 'SITE_HOST', 'SITE_URL',
            'MYSQL_HOST', 'MYSQL_DB', 'MYSQL_RW_USER', 'MYSQL_RW_PASS',
            'ENCKEY', 'AUTHKEY', 'RSS_HASH'
        ];
        
        foreach ($required as $var) {
            if (!getenv($var)) {
                $this->errors[] = "Variável obrigatória não encontrada: $var";
            }
        }
    }
    
    private function validateFormats() {
        // Validar chaves de 32 caracteres
        $secretKeys = ['ENCKEY', 'AUTHKEY', 'RSS_HASH', 'OCELOT_SITE_PASSWORD'];
        foreach ($secretKeys as $key) {
            $value = getenv($key);
            if ($value && strlen($value) !== 32) {
                $this->errors[] = "$key deve ter exatamente 32 caracteres";
            }
        }
        
        // Validar portas
        $ports = ['MYSQL_PORT', 'PG_PORT', 'OCELOT_LISTEN_PORT'];
        foreach ($ports as $port) {
            $value = getenv($port);
            if ($value && (!is_numeric($value) || $value < 1 || $value > 65535)) {
                $this->errors[] = "$port deve ser um número entre 1 e 65535";
            }
        }
    }
    
    private function validateDependencies() {
        // Validar sincronização Gazela ↔ Ocelot
        $gazelleTrackerSecret = getenv('TRACKER_SECRET');
        $ocelotSitePassword = getenv('OCELOT_SITE_PASSWORD');
        
        if ($gazelleTrackerSecret !== $ocelotSitePassword) {
            $this->errors[] = "TRACKER_SECRET e OCELOT_SITE_PASSWORD devem ser iguais";
        }
    }
}
```

#### generate-configs.sh
```bash
#!/bin/bash
# Gera todos os arquivos de configuração a partir do .env

set -euo pipefail

echo "Gerando configurações a partir do .env..."

# Carregar .env
if [ -f .env ]; then
    export $(cat .env | grep -v '^#' | xargs)
else
    echo "Arquivo .env não encontrado!"
    exit 1
fi

# Validar configurações
php scripts/validate-env.php
if [ $? -ne 0 ]; then
    echo "Erro na validação do .env"
    exit 1
fi

# Gerar configurações do Gazela
php scripts/env-to-gazelle.php

# Gerar configurações do Ocelot
bash scripts/env-to-ocelot.sh

echo "Configurações geradas com sucesso!"
```

### 4. Modificações no Gazela

#### lib/config.php
```php
<?php
// Adicionar no início do arquivo, antes das definições

// Carregar arquivo .env se existir
if (file_exists(__DIR__ . '/../.env')) {
    $envFile = file_get_contents(__DIR__ . '/../.env');
    $lines = explode("\n", $envFile);
    
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || $line[0] === '#') {
            continue;
        }
        
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remover aspas se existirem
            if (($value[0] === '"' && $value[-1] === '"') || 
                ($value[0] === "'" && $value[-1] === "'")) {
                $value = substr($value, 1, -1);
            }
            
            if (!defined($key)) {
                define($key, $value);
            }
        }
    }
}

// Continuar com as definições padrão...
defined('SITE_NAME') or define('SITE_NAME', 'Gazelle');
// ... resto do arquivo
```

### 5. Modificações no Docker

#### docker-compose.yml
```yaml
services:
  web:
    build: .
    ports:
      - 127.0.0.1:7001:80
    depends_on:
      - memcached
      - mysql
      - pg
      - ocelot
    volumes:
      - .:/var/www
      - ./misc/docker/web/nginx.conf:/etc/nginx/sites-available/gazelle.conf
    env_file:
      - .env
    environment:
      - ENV=dev

  ocelot:
    build: ./Ocelot
    ports:
      - 127.0.0.1:34000:34000
    depends_on:
      - mysql
      - web
    volumes:
      - ./misc/ocelot/ocelot.conf:/srv/ocelot.conf
      - ./misc/ocelot/entrypoint.sh:/srv/entrypoint.sh
    env_file:
      - .env
    command:
      - bash
      - /srv/entrypoint.sh
```

#### misc/ocelot/entrypoint.sh
```bash
#!/bin/bash

set -euo pipefail

# Gerar ocelot.conf do .env se não existir
if [ ! -f /srv/ocelot.conf ]; then
    echo "Gerando ocelot.conf do .env..."
    bash /var/www/scripts/env-to-ocelot.sh
fi

# Aguardar web
while ! nc -z web 80; do
    echo "Waiting for web..."
    sleep 10
done

# Iniciar Ocelot
exec /srv/ocelot
```

### 6. Scripts de Desenvolvimento

#### dev.sh (Atualizado)
```bash
#!/bin/bash

# Adicionar comandos para gerenciar .env
case "${1:-help}" in
    env-generate)
        echo "Gerando configurações do .env..."
        bash scripts/generate-configs.sh
        ;;
    env-validate)
        echo "Validando .env..."
        php scripts/validate-env.php
        ;;
    env-example)
        echo "Criando .env.example..."
        cp .env .env.example
        ;;
    *)
        # Comandos existentes...
        ;;
esac
```

### 7. Documentação

#### .env.example
```env
# Copie este arquivo para .env e configure as variáveis
# NUNCA commite o arquivo .env real!

# Configurações básicas
SITE_NAME=Gazela
SITE_HOST=localhost
SITE_URL=http://localhost:7001

# Banco de dados
MYSQL_HOST=mysql
MYSQL_DB=gazelle
MYSQL_RW_USER=gazelle
MYSQL_RW_PASS=password

# Chaves secretas (OBRIGATÓRIAS)
ENCKEY=changeme_32_chars_long_secret_key
AUTHKEY=changeme_32_chars_long_secret_key
RSS_HASH=changeme_32_chars_long_secret_key

# Ocelot
OCELOT_LISTEN_PORT=34000
OCELOT_MYSQL_HOST=mysql
OCELOT_SITE_PASSWORD=00000000000000000000000000000000
```

#### README.md (Atualizado)
```markdown
# Gazela + Ocelot

## Configuração

1. Copie `.env.example` para `.env`
2. Configure as variáveis necessárias
3. Execute `./dev.sh env-generate` para gerar configurações
4. Execute `./dev.sh start` para iniciar

## Variáveis Críticas

- `ENCKEY`: Chave de criptografia (32 caracteres)
- `AUTHKEY`: Chave de autenticação (32 caracteres)
- `RSS_HASH`: Hash para RSS (32 caracteres)
- `OCELOT_SITE_PASSWORD`: Senha do Ocelot (32 caracteres)
```

### 8. Validação e Testes

#### Testes de Validação
```bash
# Testar carregamento do .env
php -r "include 'lib/config.php'; echo 'Config loaded successfully';"

# Testar geração do Ocelot
bash scripts/env-to-ocelot.sh
cat misc/ocelot/ocelot.conf

# Testar validação
php scripts/validate-env.php
```

#### Testes de Integração
```bash
# Testar integração completa
./dev.sh env-generate
./dev.sh start
./dev.sh logs-web
./dev.sh logs-ocelot
```

### 9. Migração Gradual

#### Fase 1: Preparação
1. Criar arquivo `.env.example`
2. Implementar scripts de conversão
3. Testar em ambiente de desenvolvimento
4. Documentar processo

#### Fase 2: Implementação
1. Modificar `lib/config.php`
2. Atualizar `docker-compose.yml`
3. Modificar `entrypoint.sh`
4. Testar integração

#### Fase 3: Validação
1. Testar todas as funcionalidades
2. Validar sincronização Gazela ↔ Ocelot
3. Testar em diferentes ambientes
4. Documentar resultados

#### Fase 4: Deploy
1. Deploy em ambiente de teste
2. Deploy em produção
3. Monitorar funcionamento
4. Documentar lições aprendidas

### 10. Benefícios Esperados

#### Desenvolvimento
- ✅ Configuração centralizada
- ✅ Fácil de entender e modificar
- ✅ Versionamento simples
- ✅ Separação por ambiente

#### Produção
- ✅ Configuração centralizada
- ✅ Secrets em arquivo separado
- ✅ Validação automática
- ✅ Backup simples

#### Manutenção
- ✅ Menos arquivos para gerenciar
- ✅ Validação centralizada
- ✅ Documentação unificada
- ✅ Monitoramento simplificado

### 11. Riscos e Mitigações

#### Riscos
- ❌ Quebra de compatibilidade
- ❌ Erros de configuração
- ❌ Perda de configurações
- ❌ Problemas de sincronização

#### Mitigações
- ✅ Manter arquivos originais
- ✅ Validação rigorosa
- ✅ Backup de configurações
- ✅ Testes extensivos

### 12. Cronograma

#### Semana 1: Preparação
- Criar estrutura de arquivos
- Implementar scripts básicos
- Testar em desenvolvimento

#### Semana 2: Implementação
- Modificar código principal
- Integrar com Docker
- Testar funcionalidades

#### Semana 3: Validação
- Testes extensivos
- Validação de integração
- Correção de bugs

#### Semana 4: Deploy
- Deploy em teste
- Deploy em produção
- Monitoramento

## 🎯 Conclusão

Esta migração transformará o sistema de configuração de múltiplos arquivos para um único arquivo `.env`, simplificando significativamente o gerenciamento e manutenção do sistema Gazela + Ocelot.

**Estimativa de esforço**: 4 semanas
**Complexidade**: Média-Alta
**Benefício**: Alto
**Risco**: Médio

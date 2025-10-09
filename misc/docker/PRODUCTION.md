# Production Deployment Guide

Este guia descreve como configurar e implantar o Gazelle em um ambiente de produção usando Docker com segurança e otimizações adequadas.

## Configuração Rápida

### 1. Configuração do Ambiente

```bash
# Copie o arquivo de exemplo
cp .env.example .env

# Execute o script de migração para configurar variáveis
bash misc/docker/web/migrate-env-config.sh

# Edite o arquivo .env com suas configurações específicas
nano .env
```

### 2. Configurações Essenciais para Produção

No arquivo `.env`, certifique-se de configurar:

```bash
# Ambiente
ENV=production
DEBUG=false
XDEBUG_MODE=off
HOT_RELOAD=false

# Site
SITE_NAME=Seu Site
SITE_HOST=seu-dominio.com
SITE_URL=https://seu-dominio.com
SITE_EMAIL=admin@seu-dominio.com

# Segurança (gere valores seguros)
ENCRYPTION_KEY=$(openssl rand -hex 32)
AUTH_KEY=$(openssl rand -hex 32)
RSS_HASH=$(openssl rand -hex 16)
HEALTH_CHECK_TOKEN=$(openssl rand -hex 16)

# Senhas do banco (altere as padrões)
MYSQL_PASSWORD=sua_senha_mysql_forte
POSTGRES_PASSWORD=sua_senha_postgres_forte

# SSL/TLS
SSL_CERT_PATH=/etc/nginx/ssl/cert.pem
SSL_KEY_PATH=/etc/nginx/ssl/key.pem

# Sessões seguras
SESSION_COOKIE_SECURE=1
SESSION_COOKIE_HTTPONLY=1
SESSION_COOKIE_SAMESITE=Strict
```

### 3. Deploy em Produção

```bash
# Construir e iniciar os serviços
docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d

# Verificar status dos serviços
docker-compose ps

# Verificar logs
docker-compose logs -f web
```

## Configurações de Segurança

### Hardening do Sistema

O sistema inclui um script de hardening que é executado automaticamente em produção:

```bash
# Executar manualmente se necessário
docker-compose exec web bash /var/www/misc/docker/web/security-hardening.sh
```

### Configurações de Segurança Aplicadas

1. **PHP Security**:
   - Funções perigosas desabilitadas
   - `expose_php = Off`
   - `allow_url_fopen = Off`
   - `allow_url_include = Off`
   - Configurações de sessão seguras

2. **Nginx Security**:
   - Headers de segurança (HSTS, CSP, X-Frame-Options, etc.)
   - Rate limiting
   - Bloqueio de arquivos sensíveis
   - Configuração SSL/TLS segura

3. **Sistema**:
   - Permissões de arquivo restritivas
   - Logs de segurança
   - Monitoramento de integridade

### Gerenciamento de Secrets

Todos os secrets são gerenciados através de variáveis de ambiente:

```bash
# Gerar secrets seguros
openssl rand -hex 32  # Para ENCRYPTION_KEY e AUTH_KEY
openssl rand -hex 16  # Para RSS_HASH e tokens

# Usar Docker Secrets (recomendado para produção)
echo "sua_senha_mysql" | docker secret create mysql_password -
echo "sua_chave_criptografia" | docker secret create encryption_key -
```

## SSL/TLS Configuration

### 1. Certificados SSL

```bash
# Criar diretório para certificados
mkdir -p misc/docker/nginx/ssl

# Copiar seus certificados
cp seu-certificado.pem misc/docker/nginx/ssl/cert.pem
cp sua-chave-privada.key misc/docker/nginx/ssl/key.pem
cp cadeia-certificados.pem misc/docker/nginx/ssl/chain.pem

# Gerar parâmetros DH para Perfect Forward Secrecy
openssl dhparam -out misc/docker/nginx/ssl/dhparam.pem 2048
```

### 2. Configuração HTTPS

No arquivo `.env`:

```bash
SITE_URL=https://seu-dominio.com
SESSION_COOKIE_SECURE=1
SSL_CERT_PATH=/etc/nginx/ssl/cert.pem
SSL_KEY_PATH=/etc/nginx/ssl/key.pem
```

### 3. Redirecionamento HTTP para HTTPS

O Nginx está configurado para redirecionar automaticamente HTTP para HTTPS em produção.

## Monitoramento e Logs

### Health Checks

```bash
# Verificar saúde da aplicação
curl http://localhost/health

# Verificar saúde detalhada
curl http://localhost/health/detailed

# Com token de autenticação
curl -H "Authorization: Bearer $HEALTH_CHECK_TOKEN" http://localhost/health/detailed
```

### Logs

```bash
# Logs da aplicação
docker-compose logs -f web

# Logs do banco de dados
docker-compose logs -f mysql

# Logs específicos
docker-compose exec web tail -f /var/log/gazelle/application.log
docker-compose exec web tail -f /var/log/php/error.log
docker-compose exec web tail -f /var/log/nginx/access.log
```

### Rotação de Logs

Os logs são automaticamente rotacionados usando logrotate:

- Rotação diária
- Compressão após rotação
- Manutenção de 30 dias de logs
- Recarregamento automático dos serviços

## Performance e Otimização

### PHP OPcache

Configurado automaticamente para produção:

```ini
opcache.enable=1
opcache.memory_consumption=256
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
opcache.revalidate_freq=0
```

### Database Connection Pooling

Configurações otimizadas para produção:

- MySQL: `max_connections=500`
- PostgreSQL: `max_connections=200`
- PHP-FPM: `pm.max_children=50`

### Memcached

Configurado com:

- Memória: 1GB em produção
- Conexões máximas: 2048

## Backup e Recuperação

### Backup Automático

```bash
# Configurar backup no .env
BACKUP_ENCRYPTION_KEY=sua_chave_backup
BACKUP_S3_BUCKET=seu-bucket-backup
BACKUP_S3_ACCESS_KEY=sua_access_key
BACKUP_S3_SECRET_KEY=sua_secret_key
```

### Backup Manual

```bash
# Backup do banco MySQL
docker-compose exec mysql mysqldump -u root -p gazelle > backup_mysql.sql

# Backup do banco PostgreSQL
docker-compose exec pg pg_dump -U nyala gz > backup_postgres.sql

# Backup dos arquivos
docker-compose exec web tar -czf backup_files.tar.gz /var/lib/gazelle
```

## Troubleshooting

### Problemas Comuns

1. **Erro de conexão com banco**:
   ```bash
   # Verificar se os serviços estão rodando
   docker-compose ps
   
   # Verificar logs do banco
   docker-compose logs mysql
   ```

2. **Erro de permissões**:
   ```bash
   # Corrigir permissões
   docker-compose exec web chown -R gazelle:gazelle /var/www
   ```

3. **Problemas de SSL**:
   ```bash
   # Verificar certificados
   docker-compose exec web nginx -t
   
   # Verificar configuração SSL
   openssl s_client -connect seu-dominio.com:443
   ```

### Debug em Produção

```bash
# Habilitar logs de debug temporariamente
docker-compose exec web sed -i 's/log_errors = On/log_errors = On\nerror_reporting = E_ALL/' /etc/php/8.4/fpm/php.ini
docker-compose exec web systemctl reload php8.4-fpm

# Verificar logs de erro
docker-compose exec web tail -f /var/log/php/error.log
```

## Atualizações

### Atualização da Aplicação

```bash
# Fazer backup antes da atualização
bash misc/docker/web/backup.sh

# Atualizar código
git pull origin main

# Reconstruir containers
docker-compose -f docker-compose.yml -f docker-compose.prod.yml build --no-cache

# Executar migrações
docker-compose exec web php bin/migration-manager.php --env=production

# Reiniciar serviços
docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d
```

### Rollback

```bash
# Voltar para versão anterior
git checkout versao-anterior

# Reconstruir
docker-compose -f docker-compose.yml -f docker-compose.prod.yml build --no-cache

# Restaurar backup se necessário
bash misc/docker/web/restore.sh backup_timestamp
```

## Segurança Adicional

### Firewall

```bash
# Configurar UFW (Ubuntu)
ufw allow 22/tcp    # SSH
ufw allow 80/tcp    # HTTP
ufw allow 443/tcp   # HTTPS
ufw enable
```

### Fail2Ban

```bash
# Instalar fail2ban
apt-get install fail2ban

# Configurar para Nginx
cat > /etc/fail2ban/jail.local << EOF
[nginx-http-auth]
enabled = true
port = http,https
logpath = /var/log/nginx/error.log

[nginx-limit-req]
enabled = true
port = http,https
logpath = /var/log/nginx/error.log
maxretry = 10
EOF

systemctl restart fail2ban
```

### Monitoramento de Segurança

O sistema inclui monitoramento automático de segurança que verifica:

- Tentativas de login falhadas
- Modificações em arquivos críticos
- Conexões de rede suspeitas
- Integridade dos arquivos de configuração

Os logs de segurança estão disponíveis em `/var/log/gazelle/security.log`.

## Suporte

Para problemas específicos de produção:

1. Verifique os logs de erro
2. Execute o health check
3. Consulte este guia de troubleshooting
4. Verifique a documentação do Gazelle

Para emergências de segurança, execute imediatamente:

```bash
# Parar todos os serviços
docker-compose down

# Verificar logs de segurança
docker-compose exec web tail -100 /var/log/gazelle/security.log

# Executar verificação de integridade
docker-compose exec web /usr/local/bin/security-monitor.sh
```
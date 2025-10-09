# Ambiente de Desenvolvimento Gazela

Este documento explica como usar o ambiente de desenvolvimento integrado do Gazela com Ocelot.

## 🚀 Início Rápido

### Windows
```cmd
# Iniciar tudo
dev.bat start

# Ver logs
dev.bat logs-web

# Entrar no container
dev.bat shell
```

### Linux/macOS
```bash
# Iniciar tudo
./dev.sh start

# Ver logs
./dev.sh logs-web

# Entrar no container
./dev.sh shell
```

## 📋 Comandos Disponíveis

| Comando | Descrição |
|---------|-----------|
| `start` | Inicia todos os serviços |
| `stop` | Para todos os serviços |
| `restart` | Reinicia todos os serviços |
| `build` | Reconstrói todas as imagens |
| `logs` | Mostra logs de todos os serviços |
| `logs-web` | Mostra logs apenas do serviço web |
| `logs-ocelot` | Mostra logs apenas do Ocelot |
| `shell` | Abre shell no container web |
| `shell-ocelot` | Abre shell no container Ocelot |
| `status` | Mostra status dos serviços |
| `clean` | Remove containers, volumes e imagens |
| `reset` | Para tudo, remove volumes e reinicia |
| `ps` | Lista containers em execução |
| `help` | Mostra ajuda |

## 🏗️ Arquitetura dos Serviços

### Serviços Principais
- **web**: PHP 8.4 + Nginx (porta 7001)
- **mysql**: Percona MySQL 8.0 (porta 36000)
- **pg**: PostgreSQL 17 (porta 54321)
- **memcached**: Cache (porta 11211)
- **sphinxsearch**: Busca full-text (porta 36307)
- **ocelot**: Tracker BitTorrent (porta 34000)

### Dependências
```
web → memcached, mysql, pg, ocelot
sphinxsearch → mysql, web
ocelot → mysql, web
```

## 🔧 Configuração

### Arquivos de Configuração
- `docker-compose.yml`: Configuração principal
- `misc/ocelot/ocelot.conf`: Configuração do Ocelot
- `misc/ocelot/entrypoint.sh`: Script de inicialização do Ocelot
- `misc/example.local.config.php`: Configuração de desenvolvimento

### Variáveis de Ambiente
- `ENV=dev`: Modo desenvolvimento
- `MYSQL_USER=gazelle`: Usuário MySQL
- `MYSQL_PASSWORD=password`: Senha MySQL
- `DEVELOPMENT=true`: Flag de desenvolvimento

## 🐳 Docker Compose

### Comandos Manuais
```bash
# Iniciar tudo
docker-compose up -d

# Parar tudo
docker-compose down

# Rebuild
docker-compose build --no-cache

# Logs
docker-compose logs -f

# Status
docker-compose ps
```

### Volumes Persistentes
- `mysql-data`: Dados MySQL
- `pg-data`: Dados PostgreSQL
- `sphinx-data`: Índices Sphinx

## 🔍 Debugging

### Logs do Web
```bash
# Linux/macOS
./dev.sh logs-web

# Windows
dev.bat logs-web
```

### Logs do Ocelot
```bash
# Linux/macOS
./dev.sh logs-ocelot

# Windows
dev.bat logs-ocelot
```

### Shell no Container
```bash
# Web container
./dev.sh shell

# Ocelot container
./dev.sh shell-ocelot
```

## 🧪 Testes e Customização

### Workflow de Desenvolvimento
1. **Iniciar ambiente**: `./dev.sh start`
2. **Fazer alterações**: Editar arquivos localmente
3. **Testar**: Acessar http://localhost:7001
4. **Debug**: `./dev.sh logs-web`
5. **Reset se necessário**: `./dev.sh reset`

### Hot Reload
- **PHP**: Alterações refletem imediatamente
- **CSS/JS**: Precisa rebuild (`./dev.sh build`)
- **Configurações**: Precisa restart (`./dev.sh restart`)

### Reset Completo
```bash
# Para tudo, remove volumes e reinicia
./dev.sh reset
```

## 🚨 Troubleshooting

### Problemas Comuns

#### Container não inicia
```bash
# Ver logs
./dev.sh logs

# Rebuild
./dev.sh build

# Reset completo
./dev.sh reset
```

#### Ocelot não conecta
```bash
# Verificar logs do Ocelot
./dev.sh logs-ocelot

# Verificar configuração
cat misc/ocelot/ocelot.conf
```

#### MySQL não conecta
```bash
# Verificar logs do MySQL
docker-compose logs mysql

# Verificar status
./dev.sh status
```

### Portas em Uso
Se alguma porta estiver em uso:
```bash
# Verificar portas
netstat -tulpn | grep :7001
netstat -tulpn | grep :34000

# Parar serviços conflitantes
sudo systemctl stop apache2  # exemplo
```

## 📊 Monitoramento

### Status dos Serviços
```bash
./dev.sh status
```

### Uso de Recursos
```bash
docker stats
```

### Logs em Tempo Real
```bash
./dev.sh logs
```

## 🔒 Segurança

### Desenvolvimento vs Produção
- **Desenvolvimento**: Senhas padrão, debug habilitado
- **Produção**: Senhas fortes, debug desabilitado, SSL

### Configurações de Segurança
- MySQL: `mysql_native_password` (compatível com Ocelot)
- Ocelot: Senhas de 32 caracteres
- Web: Headers de segurança via Nginx

## 📚 Recursos Adicionais

### Documentação
- [README.md](README.md): Documentação principal
- [custom.md](custom.md): Guia de customização
- [docs/](docs/): Documentação técnica

### Links Úteis
- **Web**: http://localhost:7001
- **Ocelot**: localhost:34000
- **MySQL**: localhost:36000
- **PostgreSQL**: localhost:54321

### Comandos Úteis
```bash
# Limpar tudo
./dev.sh clean

# Ver ajuda
./dev.sh help

# Listar containers
./dev.sh ps
```

## 🎯 Próximos Passos

1. **Customização**: Veja [custom.md](custom.md)
2. **Deploy**: Configure para produção
3. **Monitoramento**: Configure alertas
4. **Backup**: Configure backup automático

---

**Dica**: Use `./dev.sh help` para ver todos os comandos disponíveis!

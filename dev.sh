#!/bin/bash

# Script para gerenciar o ambiente de desenvolvimento do Gazela
# Uso: ./dev.sh [comando]

set -euo pipefail

COMPOSE_FILE="docker-compose.yml"
PROJECT_NAME="gazela"

# Cores para output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Função para imprimir mensagens coloridas
print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Função para mostrar ajuda
show_help() {
    echo "Gerenciador de Ambiente de Desenvolvimento Gazela"
    echo ""
    echo "Uso: $0 [comando]"
    echo ""
    echo "Comandos disponíveis:"
    echo "  start       - Inicia todos os serviços"
    echo "  stop        - Para todos os serviços"
    echo "  restart     - Reinicia todos os serviços"
    echo "  build       - Reconstrói todas as imagens"
    echo "  logs        - Mostra logs de todos os serviços"
    echo "  logs-web    - Mostra logs apenas do serviço web"
    echo "  logs-ocelot - Mostra logs apenas do Ocelot"
    echo "  shell       - Abre shell no container web"
    echo "  shell-ocelot - Abre shell no container Ocelot"
    echo "  status      - Mostra status dos serviços"
    echo "  clean       - Remove containers, volumes e imagens"
    echo "  reset       - Para tudo, remove volumes e reinicia"
    echo "  ps          - Lista containers em execução"
    echo "  help        - Mostra esta ajuda"
    echo ""
    echo "Exemplos:"
    echo "  $0 start     # Inicia o ambiente"
    echo "  $0 logs-web  # Vê logs do web"
    echo "  $0 shell     # Entra no container web"
    echo "  $0 reset     # Reset completo"
}

# Função para verificar se o Docker está rodando
check_docker() {
    if ! docker info > /dev/null 2>&1; then
        print_error "Docker não está rodando. Inicie o Docker primeiro."
        exit 1
    fi
}

# Função para iniciar serviços
start_services() {
    print_status "Iniciando serviços do Gazela..."
    docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" up -d
    print_success "Serviços iniciados!"
    print_status "Acesse: http://localhost:7001"
    print_status "Ocelot tracker: localhost:34000"
}

# Função para parar serviços
stop_services() {
    print_status "Parando serviços..."
    docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" down
    print_success "Serviços parados!"
}

# Função para reiniciar serviços
restart_services() {
    print_status "Reiniciando serviços..."
    docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" restart
    print_success "Serviços reiniciados!"
}

# Função para reconstruir imagens
build_images() {
    print_status "Reconstruindo imagens..."
    docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" build --no-cache
    print_success "Imagens reconstruídas!"
}

# Função para mostrar logs
show_logs() {
    docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" logs -f
}

# Função para mostrar logs do web
show_logs_web() {
    docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" logs -f web
}

# Função para mostrar logs do Ocelot
show_logs_ocelot() {
    docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" logs -f ocelot
}

# Função para abrir shell no web
open_shell_web() {
    print_status "Abrindo shell no container web..."
    docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" exec web bash
}

# Função para abrir shell no Ocelot
open_shell_ocelot() {
    print_status "Abrindo shell no container Ocelot..."
    docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" exec ocelot bash
}

# Função para mostrar status
show_status() {
    print_status "Status dos serviços:"
    docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" ps
}

# Função para limpeza completa
clean_all() {
    print_warning "Isso irá remover todos os containers, volumes e imagens!"
    read -p "Tem certeza? (y/N): " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        print_status "Removendo containers..."
        docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" down -v --remove-orphans
        print_status "Removendo imagens..."
        docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" rmi -f
        print_success "Limpeza completa realizada!"
    else
        print_status "Operação cancelada."
    fi
}

# Função para reset completo
reset_all() {
    print_warning "Isso irá parar tudo, remover volumes e reiniciar!"
    read -p "Tem certeza? (y/N): " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        print_status "Parando serviços..."
        docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" down -v
        print_status "Iniciando serviços..."
        docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" up -d
        print_success "Reset completo realizado!"
    else
        print_status "Operação cancelada."
    fi
}

# Função para listar containers
list_containers() {
    docker-compose -f "$COMPOSE_FILE" -p "$PROJECT_NAME" ps
}

# Main
check_docker

case "${1:-help}" in
    start)
        start_services
        ;;
    stop)
        stop_services
        ;;
    restart)
        restart_services
        ;;
    build)
        build_images
        ;;
    logs)
        show_logs
        ;;
    logs-web)
        show_logs_web
        ;;
    logs-ocelot)
        show_logs_ocelot
        ;;
    shell)
        open_shell_web
        ;;
    shell-ocelot)
        open_shell_ocelot
        ;;
    status)
        show_status
        ;;
    clean)
        clean_all
        ;;
    reset)
        reset_all
        ;;
    ps)
        list_containers
        ;;
    help|--help|-h)
        show_help
        ;;
    *)
        print_error "Comando desconhecido: $1"
        echo ""
        show_help
        exit 1
        ;;
esac

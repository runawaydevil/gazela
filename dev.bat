@echo off
setlocal enabledelayedexpansion

REM Script para gerenciar o ambiente de desenvolvimento do Gazela no Windows
REM Uso: dev.bat [comando]

set COMPOSE_FILE=docker-compose.yml
set PROJECT_NAME=gazela

REM Função para mostrar ajuda
:show_help
echo Gerenciador de Ambiente de Desenvolvimento Gazela
echo.
echo Uso: %0 [comando]
echo.
echo Comandos disponíveis:
echo   start       - Inicia todos os serviços
echo   stop        - Para todos os serviços
echo   restart     - Reinicia todos os serviços
echo   build       - Reconstrói todas as imagens
echo   logs        - Mostra logs de todos os serviços
echo   logs-web    - Mostra logs apenas do serviço web
echo   logs-ocelot - Mostra logs apenas do Ocelot
echo   shell       - Abre shell no container web
echo   shell-ocelot - Abre shell no container Ocelot
echo   status      - Mostra status dos serviços
echo   clean       - Remove containers, volumes e imagens
echo   reset       - Para tudo, remove volumes e reinicia
echo   ps          - Lista containers em execução
echo   help        - Mostra esta ajuda
echo.
echo Exemplos:
echo   %0 start     # Inicia o ambiente
echo   %0 logs-web  # Vê logs do web
echo   %0 shell     # Entra no container web
echo   %0 reset     # Reset completo
goto :eof

REM Função para verificar se o Docker está rodando
:check_docker
docker info >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Docker não está rodando. Inicie o Docker primeiro.
    exit /b 1
)
goto :eof

REM Função para iniciar serviços
:start_services
echo [INFO] Iniciando serviços do Gazela...
docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% up -d
if errorlevel 1 (
    echo [ERROR] Falha ao iniciar serviços
    exit /b 1
)
echo [SUCCESS] Serviços iniciados!
echo [INFO] Acesse: http://localhost:7001
echo [INFO] Ocelot tracker: localhost:34000
goto :eof

REM Função para parar serviços
:stop_services
echo [INFO] Parando serviços...
docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% down
echo [SUCCESS] Serviços parados!
goto :eof

REM Função para reiniciar serviços
:restart_services
echo [INFO] Reiniciando serviços...
docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% restart
echo [SUCCESS] Serviços reiniciados!
goto :eof

REM Função para reconstruir imagens
:build_images
echo [INFO] Reconstruindo imagens...
docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% build --no-cache
echo [SUCCESS] Imagens reconstruídas!
goto :eof

REM Função para mostrar logs
:show_logs
docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% logs -f
goto :eof

REM Função para mostrar logs do web
:show_logs_web
docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% logs -f web
goto :eof

REM Função para mostrar logs do Ocelot
:show_logs_ocelot
docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% logs -f ocelot
goto :eof

REM Função para abrir shell no web
:open_shell_web
echo [INFO] Abrindo shell no container web...
docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% exec web bash
goto :eof

REM Função para abrir shell no Ocelot
:open_shell_ocelot
echo [INFO] Abrindo shell no container Ocelot...
docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% exec ocelot bash
goto :eof

REM Função para mostrar status
:show_status
echo [INFO] Status dos serviços:
docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% ps
goto :eof

REM Função para limpeza completa
:clean_all
echo [WARNING] Isso irá remover todos os containers, volumes e imagens!
set /p confirm="Tem certeza? (y/N): "
if /i "%confirm%"=="y" (
    echo [INFO] Removendo containers...
    docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% down -v --remove-orphans
    echo [INFO] Removendo imagens...
    docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% rmi -f
    echo [SUCCESS] Limpeza completa realizada!
) else (
    echo [INFO] Operação cancelada.
)
goto :eof

REM Função para reset completo
:reset_all
echo [WARNING] Isso irá parar tudo, remover volumes e reiniciar!
set /p confirm="Tem certeza? (y/N): "
if /i "%confirm%"=="y" (
    echo [INFO] Parando serviços...
    docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% down -v
    echo [INFO] Iniciando serviços...
    docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% up -d
    echo [SUCCESS] Reset completo realizado!
) else (
    echo [INFO] Operação cancelada.
)
goto :eof

REM Função para listar containers
:list_containers
docker-compose -f %COMPOSE_FILE% -p %PROJECT_NAME% ps
goto :eof

REM Main
call :check_docker
if errorlevel 1 exit /b 1

set COMMAND=%1
if "%COMMAND%"=="" set COMMAND=help

if "%COMMAND%"=="start" (
    call :start_services
) else if "%COMMAND%"=="stop" (
    call :stop_services
) else if "%COMMAND%"=="restart" (
    call :restart_services
) else if "%COMMAND%"=="build" (
    call :build_images
) else if "%COMMAND%"=="logs" (
    call :show_logs
) else if "%COMMAND%"=="logs-web" (
    call :show_logs_web
) else if "%COMMAND%"=="logs-ocelot" (
    call :show_logs_ocelot
) else if "%COMMAND%"=="shell" (
    call :open_shell_web
) else if "%COMMAND%"=="shell-ocelot" (
    call :open_shell_ocelot
) else if "%COMMAND%"=="status" (
    call :show_status
) else if "%COMMAND%"=="clean" (
    call :clean_all
) else if "%COMMAND%"=="reset" (
    call :reset_all
) else if "%COMMAND%"=="ps" (
    call :list_containers
) else if "%COMMAND%"=="help" (
    call :show_help
) else (
    echo [ERROR] Comando desconhecido: %COMMAND%
    echo.
    call :show_help
    exit /b 1
)

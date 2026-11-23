@echo off
chcp 65001 >nul
title UnionDental - Clinica Dental
cd /d "%~dp0"

echo ============================================
echo   UnionDental - Iniciando sistema...
echo ============================================
echo.

docker info >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Docker Desktop no esta en ejecucion.
    echo Abre Docker Desktop, espera a que cargue y vuelve a ejecutar este archivo.
    pause
    exit /b 1
)

docker compose up -d --build
if errorlevel 1 (
    echo [ERROR] No se pudo iniciar los contenedores.
    pause
    exit /b 1
)

echo.
echo Esperando a que la base de datos este lista (20 segundos)...
timeout /t 20 /nobreak >nul

echo.
echo Sistema listo:
echo   App:         http://localhost:8095/?url=auth/login
echo   Graficos:    http://localhost:8095/?url=reportes/index
echo   Archivos:           http://localhost:8095/?url=documentos/index
echo   phpMyAdmin:  http://localhost:8090
echo.
echo Usuario: admin@clinicadental.local
echo Clave:   Admin1234!
echo.

start "" "http://localhost:8095/?url=auth/login"
pause

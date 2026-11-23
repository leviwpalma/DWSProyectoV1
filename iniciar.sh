#!/usr/bin/env bash
cd "$(dirname "$0")"

if ! docker info >/dev/null 2>&1; then
  echo "[ERROR] Docker no esta en ejecucion."; exit 1
fi

docker compose up -d --build || exit 1
echo "Esperando a la base de datos (20s)..."
sleep 20

echo
echo "App:      http://localhost:8095/?url=auth/login"
echo "Graficos: http://localhost:8095/?url=reportes/index"
echo "Usuario:  admin@clinicadental.local  |  Clave: Admin1234!"

(xdg-open "http://localhost:8095/?url=auth/login" || open "http://localhost:8095/?url=auth/login") >/dev/null 2>&1

# Sistema de Gestión - Clínica Dental (UnionDental)

Sistema web desarrollado bajo arquitectura MVC en PHP 8.2, MySQL 8.0 y Docker para la gestión integral de pacientes, citas médicas, horarios de atención, evolución clínica y expedientes digitales (PDF).

---

## Requisitos Previos

* **Entorno Local:** Docker, Docker Desktop y Git.
* **Entorno Servidor (Ubuntu/Debian):** Docker Engine, Docker Compose (`docker compose` v2) y Git.

---

## 1. Despliegue desde Cero en Servidor Linux

### Paso 1: Crear carpeta del proyecto y clonar el repositorio
Conéctate por SSH al servidor y ubica el proyecto en un directorio limpio (por ejemplo, `/opt/proyectos` o `~/proyectos`):

```bash
mkdir -p ~/proyectos
cd ~/proyectos
git clone [https://github.com/leviwpalma/DWSProyectoV1.git](https://github.com/leviwpalma/DWSProyectoV1.git)
cd DWSProyectoV1
```

### Paso 2: Crear carpetas de almacenamiento y asignar permisos (Subida de PDFs)
El servidor web dentro del contenedor (`Apache` con usuario `www-data`, UID/GID `33`) requiere permisos de escritura sobre la carpeta pública donde se guardan los documentos y expedientes clínicos:

```bash
mkdir -p src/public/uploads/documentos
sudo chown -R 33:33 src/public/uploads
sudo chmod -R 775 src/public/uploads
```

### Paso 3: Variables de entorno
No es necesario crear un archivo `.env` manualmente para levantar la infraestructura, ya que `docker-compose.yml` inyecta las variables de conexión directamente en los contenedores:

| Variable | Valor por defecto | Descripción |
| :--- | :--- | :--- |
| `DB_HOST` | `clinica_db` | Nombre del servicio MySQL en la red interna |
| `DB_PORT` | `3306` | Puerto interno de MySQL |
| `DB_NAME` | `clinica_dental_db` | Nombre de la base de datos |
| `DB_USER` | `clinica_user` | Usuario de aplicación |
| `DB_PASS` | `Clinica2026!Pass` | Contraseña de aplicación |

### Paso 4: Construir y levantar los contenedores
Ejecuta Docker Compose en segundo plano:

```bash
docker compose up -d --build
```

Al iniciar por primera vez, MySQL ejecutará automáticamente `./docker/mysql/init.sql`, creando las 11 tablas en UTF-8 y cargando los roles, categorías de servicio y el usuario administrador inicial.

### Paso 5: Verificar estado de los servicios
Comprueba que los tres contenedores estén activos (`Up`):

```bash
docker compose ps
```

Puertos expuestos en el servidor:
* **Aplicación Web (`clinica_backend`):** `http://<IP_SERVIDOR>:8095`
* **phpMyAdmin (`clinica_phpmyadmin`):** `http://<IP_SERVIDOR>:8090`
* **Base de Datos MySQL (`clinica_database`):** Puerto externo `3308`

---

## 2. Credenciales de Acceso Inicial

Una vez levantado el sistema, ingresa a la plataforma con la cuenta administrativa por defecto:

* **Correo electrónico:** `admin@clinicadental.local`
* **Contraseña:** `Admin1234!`

*(Se recomienda actualizar esta contraseña después del primer inicio de sesión).*

---

## 3. Puesta en Marcha Rápida (Entorno Local)

1. Clonar el repositorio:
   ```bash
   git clone [https://github.com/leviwpalma/DWSProyectoV1.git](https://github.com/leviwpalma/DWSProyectoV1.git)
   cd DWSProyectoV1
   ```
2. Levantar los contenedores:
   ```bash
   docker compose up -d --build
   ```
3. Acceder desde el navegador:
   * **Sistema Web:** `http://localhost:8095`
   * **phpMyAdmin:** `http://localhost:8090`

---

## 4. Comandos Útiles de Mantenimiento en Servidor

* **Actualizar el proyecto con nuevos cambios de GitHub:**
  ```bash
  git pull origin main
  docker compose up -d --build
  ```
* **Ver logs en tiempo real:**
  ```bash
  docker logs -f clinica_backend
  docker logs -f clinica_database
  ```
* **Reiniciar contenedores sin perder datos:**
  ```bash
  docker compose restart
  ```
* **Reiniciar desde cero borrando la base de datos (elimina el volumen `clinica_db_data`):**
  ```bash
  docker compose down -v
  docker compose up -d --build
  ```
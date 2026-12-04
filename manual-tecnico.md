# Manual Técnico — Sistema de Gestión: Clínica Dental (`DWSProyectoV1`)

| Atributo Técnico | Especificación |
| :--- | :--- |
| **Proyecto / Repositorio** | `DWSProyectoV1` (Sistema de Gestión — Clínica Dental) |
| **Stack Principal** | PHP 8.2 (Apache + `mod_rewrite`), PDO, MySQL 8.0, HTML5/CSS3/JS |
| **Infraestructura** | Docker & Docker Compose (Red puente `clinica_net`) |
| **Base de Datos** | `clinica_dental_db` (Motor InnoDB, cotejamiento `utf8mb4_unicode_ci`) |
| **Versión del Documento** | 1.0 — Diciembre 2026 |
| **Autoría / Equipo** | Levi Asael Valle Palma y equipo de desarrollo DWS |

---

## 1. Información General y Alcance del Sistema

El **Sistema de Gestión — Clínica Dental (`DWSProyectoV1`)** es una aplicación web desarrollada bajo el patrón arquitectónico **Modelo-Vista-Controlador (MVC)** en PHP 8.2 nativo con acceso a datos mediante **PDO** y motor relacional **MySQL 8.0**. Su objetivo es centralizar la administración operativa de una clínica odontológica en un entorno completamente contenerizado mediante Docker.

### 1.1 Objetivos y Alcance Funcional
* **Control de Acceso Basado en Roles (RBAC):** Gestión de autenticación segura mediante contraseñas cifradas con BCRYPT y sesiones PHP para cuatro perfiles operativos: *Administrador, Recepcionista, Doctor* y *Cliente*.
* **Gestión de Médicos y Disponibilidad Horaria:** Administración del directorio de odontólogos, especialidades, número de junta de vigilancia y bloques semanales de atención con exposición de disponibilidad vía API JSON.
* **Expedientes Clínicos de Pacientes:** Registro, búsqueda multicriterio, edición, consulta de historial de citas e inactivación lógica de pacientes con validación estricta de DUI/Pasaporte, teléfono y antecedentes médicos.
* **Catálogo de Servicios Odontológicos:** Clasificación por categorías de atención (*General* y *Especializada*), control de duración estimada en minutos, precios de referencia y validación de reglas de negocio (`RN-03`).
* **Motor de Agenda y Prevención de Traslapes:** Programación, reprogramación y seguimiento de estados de citas médicas (*Programada, Confirmada, Atendida, Cancelada*) apoyado en índices compuestos para evitar solapamientos horarios por médico.

---

## 2. Arquitectura Tecnológica y Contenedores Docker

La plataforma utiliza una arquitectura desacoplada en tres contenedores orquestados mediante **Docker Compose**, interconectados a través de una red puente interna aislada denominada `clinica_net`.

### 2.1 Topología de Servicios en Docker Compose

| Servicio / Contenedor | Imagen Base | Mapeo de Puertos | Función y Configuración Técnica |
| :--- | :--- | :--- | :--- |
| **`clinica_app`** (`clinica_backend`) | Build local (`./docker/php/Dockerfile`) | `8095:80` (`http://localhost:8095`) | Servidor Apache con PHP 8.2, `mod_rewrite` y extensiones `pdo` / `pdo_mysql`. Monta `./src` en `/var/www/html` con `DocumentRoot` en `/public`. |
| **`clinica_db`** (`clinica_database`) | `mysql:8.0` | `3308:3306` (Puerto host `3308`) | Motor MySQL 8.0 con plugin `mysql_native_password`, volumen persistente `clinica_db_data` y ejecución automática de `./docker/mysql/init.sql`. |
| **`clinica_pma`** (`clinica_phpmyadmin`) | `phpmyadmin/phpmyadmin` | `8090:80` (`http://localhost:8090`) | Herramienta web de administración de base de datos conectada internamente al host `clinica_db` en el puerto `3306`. |

### 2.2 Configuración de la Imagen PHP (`Dockerfile`)

La imagen del servidor de aplicaciones parte de `php:8.2-apache`, habilita la reescritura de URLs limpias mediante `a2enmod rewrite`, compila los controladores nativos `pdo` y `pdo_mysql` y redirige el `DocumentRoot` de Apache hacia `/var/www/html/public` para proteger los archivos fuente del núcleo MVC:

```dockerfile
FROM php:8.2-apache

# Habilitar mod_rewrite de Apache para URLs amigables del patrón MVC
RUN a2enmod rewrite

# Instalar extensiones requeridas para MySQL PDO
RUN docker-php-ext-install pdo pdo_mysql

# Ajustar DocumentRoot de Apache a la carpeta public/
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html
```

### 2.3 Variables de Entorno y Parámetros de Conexión

| Variable | Valor Configurado | Descripción |
| :--- | :--- | :--- |
| `DB_HOST` | `clinica_db` | Nombre del servicio de base de datos dentro de la red Docker `clinica_net`. |
| `DB_PORT` | `3306` | Puerto interno de escucha de MySQL dentro del contenedor (expuesto como `3308` en el host). |
| `DB_NAME` | `clinica_dental_db` | Nombre de la base de datos inicializada por `init.sql` (cotejamiento `utf8mb4_unicode_ci`). |
| `DB_USER` | `clinica_user` | Usuario de aplicación con privilegios sobre `clinica_dental_db`. |
| `DB_PASS` | `Clinica2026!Pass` | Contraseña configurada en `docker-compose.yml` para la conexión PDO de `clinica_app`. |
| `MYSQL_ROOT_PASSWORD` | `Root2026!Pass` | Contraseña del superusuario `root` de MySQL 8.0 para tareas administrativas. |

> **Nota de Mantenimiento sobre Variables de Entorno (`.env` vs `docker-compose.yml`):** El archivo `.env.example` define valores de plantilla (`DB_HOST=db`, `DB_NAME=uniondental`), mientras que `docker-compose.yml` inyecta directamente en el entorno del contenedor `clinica_app` las credenciales activas (`DB_HOST=clinica_db`, `DB_NAME=clinica_dental_db`). Al desplegar en producción, se recomienda sincronizar ambos archivos y evitar versionar credenciales reales en Git (`.env` está excluido en `.gitignore`).

---

## 3. Estructura de Directorios y Patrón MVC

El repositorio separa la configuración de infraestructura de Docker respecto al código fuente de la aplicación web alojado en `src/`, garantizando que únicamente el directorio `public/` sea accesible vía HTTP.

```text
DWSProyectoV1/
├── docker/
│   ├── mysql/
│   │   └── init.sql              # Esquema DDL completo, índices y datos semilla iniciales
│   └── php/
│       └── Dockerfile            # Definición de contenedor PHP 8.2 + Apache + PDO
├── src/                          # Código fuente montado en /var/www/html
│   ├── config/                   # Clase Database (conexión PDO)
│   ├── controllers/              # Controladores MVC (Auth, Home, Medicos, Pacientes, Servicio, Citas)
│   ├── models/                   # Modelos de acceso a datos con sentencias preparadas PDO
│   ├── views/                    # Plantillas de interfaz de usuario organizadas por módulo
│   └── public/                   # DocumentRoot público (index.php front-controller, CSS, JS, assets)
├── .env.example                  # Plantilla de variables de entorno
├── .gitignore                    # Exclusión de .env, vendor/, logs y datos locales
├── docker-compose.yml            # Orquestación de servicios clinica_app, clinica_db y clinica_pma
└── README.md                     # Guía rápida de inicio local
```

### 3.1 Flujo de Peticiones HTTP (Front Controller)
1. **Enrutamiento por parámetro URL:** Las peticiones ingresan por `public/index.php` mediante el formato `?url=controlador/accion` (por ejemplo, `?url=auth/login`, `?url=medicos/horarios`, `?url=servicio/index` o `?url=pacientes/index`).
2. **Capa de Controladores (`Namespace Controllers`):** Valida el método HTTP (`GET`/`POST`), verifica la sesión activa, sanitiza entradas y delega la persistencia a los modelos.
3. **Capa de Modelos (`Namespace Models`):** Ejecuta consultas SQL parametrizadas mediante PDO, retornando arreglos asociativos o booleanos sin exponer lógica de presentación.
4. **Capa de Vistas (`views/`):** Renderiza las interfaces HTML/PHP o responde en formato JSON (`Content-Type: application/json`) cuando se invocan endpoints AJAX/API.

---

## 4. Guía de Instalación y Despliegue Local

### 4.1 Prerrequisitos de Software
* **Docker Engine y Docker Compose v2+:** Instalados y en ejecución (Docker Desktop en Windows/macOS o servicio `dockerd` en Linux).
* **Git:** Cliente de control de versiones para clonar el repositorio y gestionar ramas.
* **Puertos locales disponibles:** `8095` (Web), `8090` (phpMyAdmin) y `3308` (MySQL). El puerto `3308` fue asignado intencionalmente para evitar colisiones con instancias locales de MySQL/MariaDB en `3306` o `3307`.

### 4.2 Procedimiento de Despliegue Paso a Paso

```bash
# 1. Clonar el repositorio oficial y acceder al directorio
git clone https://github.com/leviwpalma/DWSProyectoV1.git
cd DWSProyectoV1

# 2. Verificar/actualizar ramas remotas y situarse en la rama de trabajo
git fetch --all --prune
git checkout main

# 3. Construir la imagen PHP y levantar los 3 contenedores en segundo plano
docker compose up -d --build

# 4. Verificar que los contenedores estén en estado 'Up'
docker compose ps
```

### 4.3 Verificación y Credenciales de Acceso Inicial

Durante el primer arranque del contenedor `clinica_db`, MySQL ejecuta automáticamente `docker/mysql/init.sql`, creando las 8 tablas del sistema y cargando los datos semilla (roles, categorías, servicios base y usuario administrador).

| Punto de Acceso | URL / Dirección | Credenciales por Defecto |
| :--- | :--- | :--- |
| **Aplicación Web Principal** | `http://localhost:8095` | **Usuario:** `admin@clinicadental.local`<br>**Contraseña:** `Admin1234!` |
| **Gestor phpMyAdmin** | `http://localhost:8090` | **Servidor:** `clinica_db`<br>**Usuario:** `clinica_user` \| **Clave:** `Clinica2026!Pass` |
| **Cliente SQL Externo (DBeaver / Workbench)** | Host: `127.0.0.1` \| Puerto: `3308` | **Base de datos:** `clinica_dental_db`<br>**Usuario:** `root` \| **Clave:** `Root2026!Pass` |

---

## 5. Arquitectura de Base de Datos y Diccionario de Datos

La base de datos `clinica_dental_db` está diseñada bajo el motor transaccional **InnoDB** con codificación `utf8mb4_unicode_ci`, garantizando integridad referencial mediante llaves foráneas (`FOREIGN KEY`) e índices compuestos optimizados para búsquedas rápidas y detección de traslapes horarios.

### 5.1 Resumen de Relaciones Entidad-Relación (DER)
* `roles (1) ──< (N) usuarios`: Cada usuario pertenece a un rol del sistema (*Administrador, Recepcionista, Doctor* o *Cliente*).
* `usuarios (1) ── (1) medicos`: Relación uno a uno mediante `id_usuario UNIQUE`; si se elimina el usuario, se elimina en cascada el perfil médico (`ON DELETE CASCADE`).
* `medicos (1) ──< (N) horarios_atencion`: Un odontólogo puede tener múltiples franjas horarias por día de la semana (`ON DELETE CASCADE`).
* `categorias_servicio (1) ──< (N) servicios`: Agrupa los tratamientos dentales por especialidad o tipo de atención.
* `pacientes`, `medicos`, `servicios`, `usuarios (1) ──< (N) citas`: La tabla transaccional `citas` consolida al paciente atendido, el médico asignado, el servicio a realizar y el usuario que registró la cita.

### 5.2 Tabla: `roles`
Catálogo maestro para el control de acceso basado en roles (RBAC).

| Campo | Tipo de Dato | Llave / Índice | Nulo | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `id_rol` | `INT` | PK, AI | NO | Identificador único del rol. |
| `nombre` | `VARCHAR(50)` | UNIQUE | NO | Nombre del rol (`Administrador`, `Recepcionista`, `Doctor`, `Cliente`). |
| `descripcion` | `VARCHAR(255)` | - | SÍ | Descripción funcional de los permisos del rol. |
| `creado_en` | `TIMESTAMP` | - | NO | Fecha y hora de creación (`CURRENT_TIMESTAMP`). |

### 5.3 Tabla: `usuarios`
Almacena las credenciales y estado de acceso de todos los usuarios del sistema.

| Campo | Tipo de Dato | Llave / Índice | Nulo | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `id_usuario` | `INT` | PK, AI | NO | Identificador único del usuario. |
| `id_rol` | `INT` | FK | NO | Referencia a `roles(id_rol)` con `ON UPDATE CASCADE`. |
| `nombre` | `VARCHAR(100)` | - | NO | Nombre(s) del usuario. |
| `apellido` | `VARCHAR(100)` | - | NO | Apellido(s) del usuario. |
| `email` | `VARCHAR(150)` | UNIQUE | NO | Correo electrónico utilizado para iniciar sesión. |
| `password_hash` | `VARCHAR(255)` | - | NO | Hash seguro de contraseña generado con `password_hash` (BCRYPT). |
| `estado` | `ENUM` | - | NO | Estado de la cuenta: `'activo'` (por defecto) o `'inactivo'`. |
| `creado_en` | `TIMESTAMP` | - | NO | Marca de tiempo de registro. |
| `actualizado_en` | `TIMESTAMP` | - | NO | Marca de tiempo de última modificación (`ON UPDATE`). |

### 5.4 Tabla: `medicos`
Perfil profesional de los odontólogos vinculados a una cuenta de usuario.

| Campo | Tipo de Dato | Llave / Índice | Nulo | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `id_medico` | `INT` | PK, AI | NO | Identificador único del médico. |
| `id_usuario` | `INT` | FK, UNIQUE | NO | Relación 1:1 con `usuarios(id_usuario)` (`ON DELETE CASCADE`). |
| `especialidad` | `VARCHAR(100)` | - | NO | Especialidad odontológica (ej. Odontología General, Endodoncia). |
| `numero_junta` | `VARCHAR(50)` | - | SÍ | Número de registro o junta de vigilancia profesional. |
| `telefono` | `VARCHAR(20)` | - | SÍ | Teléfono de contacto profesional. |
| `estado` | `ENUM` | - | NO | Disponibilidad del perfil: `'activo'` o `'inactivo'`. |
| `creado_en` | `TIMESTAMP` | - | NO | Fecha de alta del perfil médico. |

### 5.5 Tabla: `horarios_atencion`
Bloques horarios semanales configurados por cada odontólogo (índice compuesto `idx_medico_dia`).

| Campo | Tipo de Dato | Llave / Índice | Nulo | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `id_horario` | `INT` | PK, AI | NO | Identificador único del bloque horario. |
| `id_medico` | `INT` | FK, IDX | NO | Referencia a `medicos(id_medico)` (`ON DELETE CASCADE`). |
| `dia_semana` | `ENUM` | IDX | NO | Día laboral: `Lunes`, `Martes`, `Miercoles`, `Jueves`, `Viernes`, `Sabado`, `Domingo`. |
| `hora_inicio` | `TIME` | - | NO | Hora de inicio de atención en el bloque. |
| `hora_fin` | `TIME` | - | NO | Hora de finalización de atención en el bloque. |
| `creado_en` | `TIMESTAMP` | - | NO | Fecha de creación del horario. |

### 5.6 Tabla: `categorias_servicio`
Clasificación general de los servicios odontológicos ofrecidos.

| Campo | Tipo de Dato | Llave / Índice | Nulo | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `id_categoria` | `INT` | PK, AI | NO | Identificador único de la categoría. |
| `nombre` | `VARCHAR(100)` | UNIQUE | NO | Nombre de la categoría (ej. *Atención General*, *Atención Especializada*). |
| `descripcion` | `TEXT` | - | SÍ | Detalle descriptivo de los tratamientos incluidos. |
| `estado` | `ENUM` | - | NO | Estado de visibilidad: `'activo'` o `'inactivo'`. |
| `creado_en` | `TIMESTAMP` | - | NO | Fecha de registro de la categoría. |

### 5.7 Tabla: `servicios`
Catálogo de procedimientos dentales, tiempos estimados y tarifas.

| Campo | Tipo de Dato | Llave / Índice | Nulo | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `id_servicio` | `INT` | PK, AI | NO | Identificador único del servicio. |
| `id_categoria` | `INT` | FK | NO | Referencia a `categorias_servicio(id_categoria)` (`ON UPDATE CASCADE`). |
| `nombre` | `VARCHAR(120)` | - | NO | Nombre del procedimiento (ej. *Consulta General*, *Limpieza Dental*). |
| `descripcion` | `TEXT` | - | SÍ | Descripción clínica del procedimiento. |
| `duracion_minutos` | `INT` | - | NO | Duración estimada en minutos (valor por defecto: `30`). |
| `precio_ref` | `DECIMAL(10,2)` | - | NO | Precio de referencia (por defecto `0.00`). |
| `estado` | `ENUM` | - | NO | Estado operativo: `'activo'` o `'inactivo'`. |
| `creado_en` | `TIMESTAMP` | - | NO | Fecha de creación del servicio. |

### 5.8 Tabla: `pacientes`
Expediente demográfico y antecedentes clínicos de los pacientes (índice compuesto `idx_busqueda_paciente`).

| Campo | Tipo de Dato | Llave / Índice | Nulo | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `id_paciente` | `INT` | PK, AI | NO | Identificador interno del paciente. |
| `codigo_expediente` | `VARCHAR(30)` | UNIQUE, IDX | NO | Código único de expediente clínico asignado al paciente. |
| `nombres` | `VARCHAR(100)` | IDX | NO | Nombres del paciente (indexado para búsqueda rápida). |
| `apellidos` | `VARCHAR(100)` | IDX | NO | Apellidos del paciente (indexado para búsqueda rápida). |
| `documento_identidad` | `VARCHAR(20)` | - | SÍ | DUI (9 dígitos) o Pasaporte alfanumérico. |
| `fecha_nacimiento` | `DATE` | - | SÍ | Fecha de nacimiento del paciente. |
| `genero` | `ENUM` | - | SÍ | Género registrado: `'M'`, `'F'` u `'Otro'`. |
| `telefono` | `VARCHAR(20)` | IDX | NO | Teléfono de contacto (formato validado `0000-0000`). |
| `email` | `VARCHAR(150)` | - | SÍ | Correo electrónico de contacto y notificaciones. |
| `direccion` | `TEXT` | - | SÍ | Dirección domiciliar del paciente. |
| `antecedentes_medicos` | `TEXT` | - | SÍ | Alergias, padecimientos crónicos o notas clínicas relevantes. |
| `estado` | `ENUM` | - | NO | Estado del expediente: `'activo'` o `'inactivo'` (baja lógica). |
| `creado_en` | `TIMESTAMP` | - | NO | Fecha de apertura del expediente. |

### 5.9 Tabla: `citas`
Registro transaccional de citas agendadas y control de disponibilidad (índice compuesto `idx_citas_traslape`).

| Campo | Tipo de Dato | Llave / Índice | Nulo | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `id_cita` | `INT` | PK, AI | NO | Identificador único de la cita. |
| `id_paciente` | `INT` | FK | NO | Referencia a `pacientes(id_paciente)` (`ON UPDATE CASCADE`). |
| `id_medico` | `INT` | FK, IDX | NO | Referencia a `medicos(id_medico)` (`ON UPDATE CASCADE`). |
| `id_servicio` | `INT` | FK | NO | Referencia a `servicios(id_servicio)` (`ON UPDATE CASCADE`). |
| `id_usuario_registro` | `INT` | FK | NO | Usuario que creó la cita (referencia a `usuarios(id_usuario)`). |
| `fecha_hora_inicio` | `DATETIME` | IDX | NO | Fecha y hora exacta de inicio de la cita. |
| `fecha_hora_fin` | `DATETIME` | IDX | NO | Fecha y hora calculada de finalización según duración del servicio. |
| `estado` | `ENUM` | IDX | NO | Estado: `'Programada'`, `'Confirmada'`, `'Atendida'` o `'Cancelada'`. |
| `motivo_consulta` | `VARCHAR(255)` | - | SÍ | Motivo breve indicado al agendar. |
| `observaciones` | `TEXT` | - | SÍ | Notas adicionales post-consulta o de recepción. |
| `creado_en` | `TIMESTAMP` | - | NO | Fecha y hora de creación de la reserva. |
| `actualizado_en` | `TIMESTAMP` | - | NO | Última actualización de estado u horario. |

---

## 6. Descripción Técnica de Módulos y Controladores

### 6.1 Módulo de Autenticación (`AuthController.php`)
* **Rutas gestionadas:** `?url=auth/login` (`GET`), `?url=auth/autenticar` (`POST`) y `?url=auth/logout` (`GET`).
* **Flujo de validación:** Verifica que la petición sea `POST` (retornando HTTP `405` en caso contrario), comprueba campos no vacíos, consulta el usuario por correo mediante `Usuario::buscarPorEmail()`, verifica que el campo `estado` sea `'activo'` y contrasta la contraseña con `password_verify($password, $usuario['password_hash'])`.
* **Gestión de sesión:** Al autenticar exitosamente, almacena en `$_SESSION['usuario']` los campos `id_usuario`, `id_rol`, `nombre`, `apellido`, `email` y `rol`, redirigiendo a `?url=home/index`. El cierre de sesión limpia `$_SESSION` y ejecuta `session_destroy()`.

### 6.2 Módulo de Médicos y Horarios (`MedicosController.php`)
* **Vistas principales:** `?url=medicos` (listado de odontólogos y especialidades) y `?url=medicos/horarios` (administración de turnos semanales).
* **Endpoint API de Disponibilidad (`?url=medicos/getDisponibilidad`):** Recibe los parámetros GET `id_medico` y `fecha` (`YYYY-MM-DD`). Convierte la fecha al día de la semana en español (`Lunes` a `Domingo`) y consulta `HorarioAtencion::obtenerBloquesPorDia($idMedico, $diaSemana)`, retornando un objeto JSON estructurado con el estado y los `bloques_atencion` disponibles para alimentar el selector dinámico del calendario de citas.

### 6.3 Módulo de Pacientes y Expedientes (`PacientesController.php`)
* **Operaciones CRUD y Búsqueda:** Soporta listado general y filtrado (`?url=pacientes/index?q=...`), endpoint JSON para autocompletado (`?url=pacientes/search`), creación (`create`), edición (`edit`), vista detallada con historial clínico de citas (`show`) e inactivación lógica (`desactivar`) sin pérdida de integridad referencial.
* **Detección de peticiones AJAX:** Mediante el método privado `esAjax()` inspecciona la cabecera `HTTP_X_REQUESTED_WITH` para responder JSON en búsquedas asíncronas o renderizar vistas HTML completas en navegación tradicional.
* **Reglas de validación de servidor (`validaciones()`):**
  * **Nombres y apellidos:** Solo caracteres alfabéticos y espacios, mínimo 3 caracteres.
  * **Documento de identidad:** Formato DUI (9 dígitos exactos: `/^\d{9}$/`) o Pasaporte (`/^[A-Z]{1,3}\d{6,9}$/`).
  * **Fecha de nacimiento:** Fecha válida anterior a hoy y con antigüedad menor a 120 años.
  * **Teléfono:** Formato `0000-0000` (`/^\d{4}-\d{4}$/`).
  * **Correo electrónico:** Validación estándar mediante `FILTER_VALIDATE_EMAIL`.

### 6.4 Módulo de Catálogo de Servicios (`ServicioController.php`)
* **Gestión del catálogo:** Implementa `index`, `crear`, `guardar`, `editar`, `actualizar` y `desactivar` (baja lógica cambiando `estado` a `'inactivo'`).
* **Validación de integridad y Regla de Negocio `RN-03`:** Antes de guardar o actualizar un servicio, valida que `duracion_minutos > 0`, `precio_ref >= 0` y que la categoría asociada exista y se encuentre activa. Adicionalmente, expone los endpoints JSON `?url=servicio/validarServicio/{id}` (`RN-03`) y `?url=servicio/listarActivos` para que el módulo de citas verifique en tiempo real que el procedimiento seleccionado sea válido.

### 6.5 Motor de Citas, Control de Traslapes y Reportes
* **Prevención de traslapes horarios (`idx_citas_traslape`):** La tabla `citas` cuenta con el índice compuesto `(id_medico, fecha_hora_inicio, fecha_hora_fin, estado)`. Al agendar o editar una cita en el calendario, el motor calcula `fecha_hora_fin` sumando `duracion_minutos` del servicio seleccionado a `fecha_hora_inicio`, y verifica que no exista otra cita activa (`estado != 'Cancelada'`) para el mismo `id_medico` donde `(nueva_inicio < existente_fin) AND (nueva_fin > existente_inicio)`.
* **Módulo de Gráficas y Analítica:** Consume consultas agregadas SQL (`COUNT`, `SUM`, `GROUP BY`) sobre la tabla `citas` enlazada con `servicios` y `medicos` para visualizar indicadores clave como citas por estado, demanda por especialidad/servicio e ingresos proyectados por período.

---

## 7. Seguridad, Manejo de Errores y Buenas Prácticas

| Mecanismo / Área | Implementación Técnica en el Proyecto |
| :--- | :--- |
| **Prevención de Inyección SQL (SQLi)** | Todas las consultas a MySQL se ejecutan mediante **PDO** con sentencias preparadas (`prepare` / `execute`) y parámetros vinculados. |
| **Cifrado de Credenciales** | Las contraseñas nunca se almacenan en texto plano; se utiliza `password_hash()` con algoritmo **BCRYPT** y verificación mediante `password_verify()`. |
| **Validación en Servidor y Métodos HTTP** | Los controladores rechazan métodos HTTP no permitidos con códigos de estado estándar (`405 Method Not Allowed`, `400 Bad Request`, `404 Not Found`) y validan tipos de datos y expresiones regulares en backend. |
| **Integridad Referencial y Baja Lógica** | Las entidades críticas (`pacientes`, `servicios`, `usuarios`) utilizan el campo `estado` (`'activo'`/`'inactivo'`) para desactivaciones, preservando el historial clínico y contable de las citas pasadas. |
| **Aislamiento de Red y Contenedores** | El motor MySQL opera dentro de la red puente `clinica_net` y el servidor Apache restringe el `DocumentRoot` exclusivamente a `/var/www/html/public`. |
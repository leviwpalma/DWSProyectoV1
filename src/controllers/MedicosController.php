<?php

namespace Controllers;

require_once __DIR__ . '/../models/Medico.php';
require_once __DIR__ . '/../models/HorarioAtencion.php';
require_once __DIR__ . '/../models/Usuario.php';

use Models\Medico;
use Models\HorarioAtencion;
use Models\Usuario;
use Config\Database;
use PDO;

class MedicosController
{
    private Medico $medicoModel;
    private HorarioAtencion $horarioModel;
    private Usuario $usuarioModel;
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        if (empty($_SESSION['usuario'])) {
            header('Location: ?url=auth/login');
            exit;
        }

        if ($db === null) {
            $db = Database::getConnection();
        }

        $this->db = $db;
        $this->medicoModel = new Medico($db);
        $this->horarioModel = new HorarioAtencion($db);
        $this->usuarioModel = new Usuario();
    }

    /**
     * Gestión de médicos.
     * SOLO Administrador.
     */
    public function index(): void
    {
        $this->exigirAdmin();

        $medicos = $this->medicoModel->obtenerTodos();

        $esAdmin = true;
        $error = $_GET['error'] ?? null;
        $exito = $_GET['exito'] ?? null;

        require __DIR__ . '/../views/medicos/index.php';
    }

    /**
     * Formulario para crear médico.
     * SOLO Administrador.
     */
    public function crear(): void
    {
        $this->exigirAdmin();

        $errores = [];

        require __DIR__ . '/../views/medicos/crear.php';
    }

    /**
     * Guardar nuevo médico.
     * SOLO Administrador.
     */
    public function guardar(): void
    {
        $this->exigirAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?url=medicos/index');
            exit;
        }

        $nombre = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $especialidad = trim($_POST['especialidad'] ?? '');
        $numeroJunta = trim($_POST['numero_junta'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $passwordDoc = $_POST['password'] ?? '';
        $adminPassword = $_POST['admin_password'] ?? '';

        $errores = [];

        // Confirmar contraseña del administrador
        if (!$this->verificarPasswordAdmin($adminPassword)) {
            $errores[] =
                'Contraseña del Administrador incorrecta. Acción no autorizada.';
        }

        // Validar nombre y apellido
        if ($nombre === '' || $apellido === '') {
            $errores[] = 'Nombre y apellido son obligatorios.';
        }

        // Validar correo
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Ingrese un correo electrónico válido.';
        } else {
            if ($this->usuarioModel->buscarPorEmail($email)) {
                $errores[] = 'El correo ya se encuentra registrado.';
            }
        }

        // Validar especialidad
        if ($especialidad === '') {
            $errores[] = 'La especialidad es obligatoria.';
        }

        // Validar contraseña
        if (mb_strlen($passwordDoc) < 6) {
            $errores[] =
                'La contraseña del médico debe tener al menos 6 caracteres.';
        }

        if (!empty($errores)) {
            require __DIR__ . '/../views/medicos/crear.php';
            return;
        }

        $this->medicoModel->crearConUsuario([
            'nombre' => $nombre,
            'apellido' => $apellido,
            'email' => $email,
            'especialidad' => $especialidad,
            'numero_junta' => $numeroJunta !== ''
                ? $numeroJunta
                : null,
            'telefono' => $telefono !== ''
                ? $telefono
                : null,
            'password' => $passwordDoc
        ]);

        header('Location: ?url=medicos/index&exito=creado');
        exit;
    }

    /**
     * Cambiar estado del médico.
     * SOLO Administrador.
     */
    public function cambiarEstado(int $id): void
    {
        $this->exigirAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?url=medicos/index');
            exit;
        }

        $adminPassword = $_POST['admin_password'] ?? '';
        $nuevoEstado = $_POST['estado'] ?? 'inactivo';

        if (!in_array(
            $nuevoEstado,
            ['activo', 'inactivo'],
            true
        )) {
            header(
                'Location: ?url=medicos/index&error=estado_invalido'
            );
            exit;
        }

        if (!$this->verificarPasswordAdmin($adminPassword)) {
            header(
                'Location: ?url=medicos/index&error=password_incorrecta'
            );
            exit;
        }

        $this->medicoModel->cambiarEstado(
            $id,
            $nuevoEstado
        );

        header(
            'Location: ?url=medicos/index&exito=actualizado'
        );
        exit;
    }

    /**
     * Disponibilidad.
     *
     * Administrador:
     * puede consultar cualquier médico.
     *
     * Doctor:
     * SOLO puede consultar su propia disponibilidad.
     */
    public function horarios(): void
    {
        $rol = $_SESSION['usuario']['rol'] ?? '';

        $fechaSeleccionada =
            !empty($_GET['fecha'])
            ? $_GET['fecha']
            : date('Y-m-d');

        $medicoSesion = null;

        /*
         * ========================================
         * DOCTOR
         * ========================================
         */
        if ($rol === 'Doctor') {

            $idUsuario = (int) (
                $_SESSION['usuario']['id_usuario'] ?? 0
            );

            if ($idUsuario <= 0) {
                http_response_code(403);
                exit('No se pudo identificar el usuario de la sesión.');
            }

            /*
             * Buscar el médico vinculado al usuario
             * que inició sesión.
             */
            $medicoSesion =
                $this->medicoModel->obtenerPorUsuario(
                    $idUsuario
                );

            if (!$medicoSesion) {
                http_response_code(403);
                exit('No existe un perfil médico activo asociado a este usuario.');
            }

            /*
             * IMPORTANTE:
             * Ignoramos totalmente $_GET['id_medico'].
             */
            $idMedicoSeleccionado =
                (int) $medicoSesion['id_medico'];

            /*
             * La vista recibe únicamente al médico
             * que inició sesión.
             */
            $medicos = [$medicoSesion];
        }

        /*
         * ========================================
         * ADMINISTRADOR
         * ========================================
         */ elseif ($rol === 'Administrador') {

            $medicos =
                $this->medicoModel->obtenerActivos();

            $idMedicoSolicitado = isset(
                $_GET['id_medico']
            )
                ? (int) $_GET['id_medico']
                : 0;

            /*
             * Verificar que el médico solicitado
             * esté dentro de los médicos activos.
             */
            $idsMedicosActivos = array_map(
                static function (array $medico): int {
                    return (int) $medico['id_medico'];
                },
                $medicos
            );

            if (
                $idMedicoSolicitado > 0
                && in_array(
                    $idMedicoSolicitado,
                    $idsMedicosActivos,
                    true
                )
            ) {
                $idMedicoSeleccionado =
                    $idMedicoSolicitado;
            } else {
                $idMedicoSeleccionado =
                    !empty($medicos)
                    ? (int) $medicos[0]['id_medico']
                    : 0;
            }
        }

        /*
         * Cualquier otro rol.
         */ else {
            header('Location: ?url=home/index');
            exit;
        }

        /*
         * ========================================
         * CONSULTAR CITAS DEL MÉDICO
         * ========================================
         */
        $citasDelDia = [];

        if ($idMedicoSeleccionado > 0) {

            $sql = "
                SELECT
                    c.id_cita,
                    c.id_paciente,
                    c.id_medico,
                    c.id_servicio,
                    c.fecha_hora_inicio,
                    c.fecha_hora_fin,
                    c.estado,
                    c.motivo_consulta,
                    CONCAT(
                        p.nombres,
                        ' ',
                        p.apellidos
                    ) AS paciente,
                    p.telefono,
                    s.nombre AS servicio,
                    s.duracion_minutos
                FROM citas c
                INNER JOIN pacientes p
                    ON p.id_paciente = c.id_paciente
                INNER JOIN servicios s
                    ON s.id_servicio = c.id_servicio
                WHERE c.id_medico = :id_medico
                  AND DATE(c.fecha_hora_inicio) = :fecha
                  AND c.estado != 'Cancelada'
                ORDER BY c.fecha_hora_inicio ASC
            ";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':id_medico' =>
                $idMedicoSeleccionado,
                ':fecha' =>
                $fechaSeleccionada
            ]);

            $citasDelDia =
                $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        /*
         * ========================================
         * GENERAR HORARIOS 08:00 - 17:00
         * ========================================
         */
        $horaApertura = strtotime(
            $fechaSeleccionada . ' 08:00:00'
        );

        $horaCierre = strtotime(
            $fechaSeleccionada . ' 17:00:00'
        );

        $grillaHorarios = [];

        for (
            $horaActual = $horaApertura;
            $horaActual < $horaCierre;
            $horaActual += (30 * 60)
        ) {

            $finSlot =
                $horaActual + (30 * 60);

            $citaOcupante = null;

            foreach ($citasDelDia as $cita) {

                $inicioCita = strtotime(
                    $cita['fecha_hora_inicio']
                );

                $finCita = strtotime(
                    $cita['fecha_hora_fin']
                );

                /*
                 * Revisar si la cita intersecta
                 * con el bloque actual.
                 */
                if (
                    $horaActual < $finCita
                    && $finSlot > $inicioCita
                ) {
                    $citaOcupante = $cita;
                    break;
                }
            }

            $grillaHorarios[] = [
                'hora_inicio_str' =>
                date('H:i', $horaActual),

                'hora_fin_str' =>
                date('H:i', $finSlot),

                'ocupado' => ($citaOcupante !== null),

                'cita' =>
                $citaOcupante
            ];
        }

        // Pacientes activos
        $stmt = $this->db->query("
        SELECT id_paciente, nombres, apellidos
        FROM pacientes
        WHERE estado = 'activo'
        ORDER BY nombres, apellidos
        ");
        $pacientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Médicos activos
        $medicosDisponibles = $this->medicoModel->obtenerActivos();

        // Servicios activos
        $stmt = $this->db->query("
        SELECT id_servicio, nombre, duracion_minutos
        FROM servicios
        WHERE estado = 'activo'
        ORDER BY nombre
        ");
        $serviciosDisponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        require __DIR__
            . '/../views/medicos/horarios.php';
    }

    /**
     * API de disponibilidad.
     *
     * También aplica seguridad por rol.
     */
    public function getDisponibilidad(): void
    {
        header(
            'Content-Type: application/json; charset=utf-8'
        );

        $rol =
            $_SESSION['usuario']['rol'] ?? '';

        $fecha =
            $_GET['fecha'] ?? null;

        /*
         * La fecha siempre es obligatoria.
         */
        if (!$fecha) {
            http_response_code(400);

            echo json_encode([
                'status' => 'error',
                'message' =>
                'Falta el parámetro requerido fecha.'
            ]);

            return;
        }

        /*
         * ========================================
         * DOCTOR
         * ========================================
         */
        if ($rol === 'Doctor') {

            $idUsuario = (int) (
                $_SESSION['usuario']['id_usuario']
                ?? 0
            );

            $medicoSesion =
                $this->medicoModel->obtenerPorUsuario(
                    $idUsuario
                );

            if (!$medicoSesion) {
                http_response_code(403);

                echo json_encode([
                    'status' => 'error',
                    'message' =>
                    'No existe un perfil médico asociado al usuario.'
                ]);

                return;
            }

            /*
             * El Doctor SIEMPRE usa su propio ID.
             */
            $idMedico =
                (int) $medicoSesion['id_medico'];
        }

        /*
         * ========================================
         * ADMINISTRADOR
         * ========================================
         */ elseif ($rol === 'Administrador') {

            $idMedico = isset(
                $_GET['id_medico']
            )
                ? (int) $_GET['id_medico']
                : 0;

            if ($idMedico <= 0) {
                http_response_code(400);

                echo json_encode([
                    'status' => 'error',
                    'message' =>
                    'Falta el parámetro id_medico.'
                ]);

                return;
            }

            /*
             * Verificar que realmente exista.
             */
            $medico =
                $this->medicoModel->obtenerPorId(
                    $idMedico
                );

            if (
                !$medico
                || $medico['estado'] !== 'activo'
            ) {
                http_response_code(400);

                echo json_encode([
                    'status' => 'error',
                    'message' =>
                    'El médico seleccionado no existe o está inactivo.'
                ]);

                return;
            }
        }

        /*
         * Otro rol.
         */ else {
            http_response_code(403);

            echo json_encode([
                'status' => 'error',
                'message' =>
                'No tiene permisos para consultar esta información.'
            ]);

            return;
        }

        /*
         * ========================================
         * DÍA DE LA SEMANA
         * ========================================
         */
        $diasInglesAEspanol = [
            'Sunday' =>
            'Domingo',

            'Monday' =>
            'Lunes',

            'Tuesday' =>
            'Martes',

            'Wednesday' =>
            'Miercoles',

            'Thursday' =>
            'Jueves',

            'Friday' =>
            'Viernes',

            'Saturday' =>
            'Sabado'
        ];

        $diaIngles =
            date('l', strtotime($fecha));

        $diaSemana =
            $diasInglesAEspanol[$diaIngles];

        /*
         * Consultar bloques únicamente
         * del médico permitido.
         */
        $bloques =
            $this->horarioModel
            ->obtenerBloquesPorDia(
                $idMedico,
                $diaSemana
            );

        echo json_encode([
            'status' =>
            'success',

            'id_medico' =>
            $idMedico,

            'fecha' =>
            $fecha,

            'dia_semana' =>
            $diaSemana,

            'bloques_atencion' =>
            $bloques
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Exigir Administrador.
     */
    private function exigirAdmin(): void
    {
        if (
            ($_SESSION['usuario']['rol'] ?? '')
            !== 'Administrador'
        ) {
            /*
             * Para páginas visuales es mejor
             * regresar al inicio.
             */
            header('Location: ?url=home/index');
            exit;
        }
    }

    /**
     * Verificar contraseña del Administrador.
     */
    private function verificarPasswordAdmin(
        string $password
    ): bool {

        if (empty($password)) {
            return false;
        }

        $idAdmin = (int) (
            $_SESSION['usuario']['id_usuario']
            ?? 0
        );

        if ($idAdmin <= 0) {
            return false;
        }

        $stmt = $this->db->prepare(
            "
            SELECT password_hash
            FROM usuarios
            WHERE id_usuario = :id
            LIMIT 1
            "
        );

        $stmt->execute([
            ':id' => $idAdmin
        ]);

        $hash =
            $stmt->fetchColumn();

        return $hash
            ? password_verify(
                $password,
                $hash
            )
            : false;
    }
}

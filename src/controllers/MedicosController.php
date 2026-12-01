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

    private function obtenerOInicializarMedicoPorUsuario(int $idUsuario): ?array
    {
        $medico = $this->medicoModel->obtenerPorUsuario($idUsuario);
        if ($medico) {
            return $medico;
        }

        // Si el usuario tiene rol Doctor pero falta o está inactivo su registro en `medicos`, sincronizarlo
        $stmtCheck = $this->db->prepare("SELECT id_medico FROM medicos WHERE id_usuario = :u LIMIT 1");
        $stmtCheck->execute([':u' => $idUsuario]);
        $idExistente = $stmtCheck->fetchColumn();

        if ($idExistente !== false) {
            $upd = $this->db->prepare("UPDATE medicos SET estado = 'activo' WHERE id_medico = :id");
            $upd->execute([':id' => (int) $idExistente]);
        } else {
            $ins = $this->db->prepare("
                INSERT INTO medicos (id_usuario, especialidad, numero_junta, telefono, estado)
                VALUES (:u, 'Odontología General', NULL, NULL, 'activo')
            ");
            $ins->execute([':u' => $idUsuario]);
        }

        return $this->medicoModel->obtenerPorUsuario($idUsuario);
    }

    /**
     * Disponibilidad de consulta.
     * - Administrador y Recepcionista: pueden consultar y agendar en cualquier médico activo.
     * - Doctor: consulta exclusivamente su propia disponibilidad.
     */
    public function horarios(): void
    {
        $rol = $_SESSION['usuario']['rol'] ?? '';

        $fechaSeleccionada = !empty($_GET['fecha'])
            ? $_GET['fecha']
            : date('Y-m-d');

        $medicoSesion = null;

        if ($rol === 'Doctor') {
            $idUsuario = (int) ($_SESSION['usuario']['id_usuario'] ?? 0);

            if ($idUsuario <= 0) {
                http_response_code(403);
                exit('No se pudo identificar el usuario de la sesión.');
            }

            $medicoSesion = $this->obtenerOInicializarMedicoPorUsuario($idUsuario);

            if (!$medicoSesion) {
                http_response_code(403);
                exit('No existe un perfil médico activo asociado a este usuario.');
            }

            $idMedicoSeleccionado = (int) $medicoSesion['id_medico'];
            $medicos = [$medicoSesion];
        } elseif (in_array($rol, ['Administrador', 'Recepcionista'], true)) {
            $medicos = $this->medicoModel->obtenerActivos();

            $idMedicoSolicitado = isset($_GET['id_medico'])
                ? (int) $_GET['id_medico']
                : 0;

            $idsMedicosActivos = array_map(
                static fn(array $medico): int => (int) $medico['id_medico'],
                $medicos
            );

            if ($idMedicoSolicitado > 0 && in_array($idMedicoSolicitado, $idsMedicosActivos, true)) {
                $idMedicoSeleccionado = $idMedicoSolicitado;
            } else {
                $idMedicoSeleccionado = !empty($medicos)
                    ? (int) $medicos[0]['id_medico']
                    : 0;
            }
        } else {
            header('Location: ?url=home/index');
            exit;
        }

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
                    CONCAT(p.nombres, ' ', p.apellidos) AS paciente,
                    p.telefono,
                    s.nombre AS servicio,
                    s.duracion_minutos
                FROM citas c
                INNER JOIN pacientes p ON p.id_paciente = c.id_paciente
                INNER JOIN servicios s ON s.id_servicio = c.id_servicio
                WHERE c.id_medico = :id_medico
                  AND DATE(c.fecha_hora_inicio) = :fecha
                  AND c.estado != 'Cancelada'
                ORDER BY c.fecha_hora_inicio ASC
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_medico' => $idMedicoSeleccionado,
                ':fecha'     => $fechaSeleccionada
            ]);

            $citasDelDia = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // Generar horarios 08:00 - 17:00
        $horaApertura = strtotime($fechaSeleccionada . ' 08:00:00');
        $horaCierre   = strtotime($fechaSeleccionada . ' 17:00:00');

        $grillaHorarios = [];

        for ($horaActual = $horaApertura; $horaActual < $horaCierre; $horaActual += (30 * 60)) {
            $finSlot = $horaActual + (30 * 60);
            $citaOcupante = null;

            foreach ($citasDelDia as $cita) {
                $inicioCita = strtotime($cita['fecha_hora_inicio']);
                $finCita    = strtotime($cita['fecha_hora_fin']);

                if ($horaActual < $finCita && $finSlot > $inicioCita) {
                    $citaOcupante = $cita;
                    break;
                }
            }

            $grillaHorarios[] = [
                'hora_inicio_str' => date('H:i', $horaActual),
                'hora_fin_str'    => date('H:i', $finSlot),
                'ocupado'         => ($citaOcupante !== null),
                'cita'            => $citaOcupante
            ];
        }

        $pacientes = $this->db->query("
            SELECT id_paciente, nombres, apellidos
            FROM pacientes
            WHERE estado = 'activo'
            ORDER BY nombres, apellidos
        ")->fetchAll(PDO::FETCH_ASSOC);

        $medicosDisponibles = $this->medicoModel->obtenerActivos();

        $serviciosDisponibles = $this->db->query("
            SELECT id_servicio, nombre, duracion_minutos
            FROM servicios
            WHERE estado = 'activo'
            ORDER BY nombre
        ")->fetchAll(PDO::FETCH_ASSOC);

        require __DIR__ . '/../views/medicos/horarios.php';
    }

    /**
     * API de disponibilidad por médico y fecha.
     */
    public function getDisponibilidad(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $rol   = $_SESSION['usuario']['rol'] ?? '';
        $fecha = $_GET['fecha'] ?? null;

        if (!$fecha) {
            http_response_code(400);
            echo json_encode([
                'status'  => 'error',
                'message' => 'Falta el parámetro requerido fecha.'
            ]);
            return;
        }

        if ($rol === 'Doctor') {
            $idUsuario    = (int) ($_SESSION['usuario']['id_usuario'] ?? 0);
            $medicoSesion = $this->obtenerOInicializarMedicoPorUsuario($idUsuario);

            if (!$medicoSesion) {
                http_response_code(403);
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'No existe un perfil médico asociado al usuario.'
                ]);
                return;
            }

            $idMedico = (int) $medicoSesion['id_medico'];
        } elseif (in_array($rol, ['Administrador', 'Recepcionista'], true)) {
            $idMedico = isset($_GET['id_medico']) ? (int) $_GET['id_medico'] : 0;

            if ($idMedico <= 0) {
                http_response_code(400);
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Falta el parámetro id_medico.'
                ]);
                return;
            }

            $medico = $this->medicoModel->obtenerPorId($idMedico);

            if (!$medico || $medico['estado'] !== 'activo') {
                http_response_code(400);
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'El médico seleccionado no existe o está inactivo.'
                ]);
                return;
            }
        } else {
            http_response_code(403);
            echo json_encode([
                'status'  => 'error',
                'message' => 'No tiene permisos para consultar esta información.'
            ]);
            return;
        }

        $diasInglesAEspanol = [
            'Sunday'    => 'Domingo',
            'Monday'    => 'Lunes',
            'Tuesday'   => 'Martes',
            'Wednesday' => 'Miercoles',
            'Thursday'  => 'Jueves',
            'Friday'    => 'Viernes',
            'Saturday'  => 'Sabado'
        ];

        $diaIngles = date('l', strtotime($fecha));
        $diaSemana = $diasInglesAEspanol[$diaIngles];

        $bloques = $this->horarioModel->obtenerBloquesPorDia($idMedico, $diaSemana);

        echo json_encode([
            'status'           => 'success',
            'id_medico'        => $idMedico,
            'fecha'            => $fecha,
            'dia_semana'       => $diaSemana,
            'bloques_atencion' => $bloques
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
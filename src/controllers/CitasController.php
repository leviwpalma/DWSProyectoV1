<?php

namespace Controllers;

use Config\Database;
use PDO;
use DateTime;

class CitasController
{
    private PDO $db;

    public function __construct()
    {
        if (empty($_SESSION['usuario'])) {
            header('Location: ?url=auth/login');
            exit;
        }

        $this->db = Database::getConnection();
    }

    public function index(): void
    {
        $filtroEstado = $_GET['estado'] ?? 'hoy';
        $filtroFecha  = $_GET['fecha'] ?? '';

        $hoyStr    = date('Y-m-d');
        $mananaStr = date('Y-m-d', strtotime('+1 day'));

        $rol = $_SESSION['usuario']['rol'] ?? '';
        $idUsuario = (int) $_SESSION['usuario']['id_usuario'];
        $idMedicoSesion = null;

        if ($rol === 'Doctor') {
            $stmtM = $this->db->prepare("SELECT id_medico FROM medicos WHERE id_usuario = :u LIMIT 1");
            $stmtM->execute([':u' => $idUsuario]);
            $idMedicoSesion = (int) $stmtM->fetchColumn();
        }

        // Contadores rápidos para Hoy y Mañana (excluyendo canceladas)
        $condMedico = $rol === 'Doctor' ? " AND id_medico = :m" : "";
        $paramsCont = [':hoy' => $hoyStr, ':manana' => $mananaStr];
        if ($rol === 'Doctor') {
            $paramsCont[':m'] = $idMedicoSesion;
        }

        $stmtCont = $this->db->prepare("
            SELECT
                SUM(CASE WHEN DATE(fecha_hora_inicio) = :hoy AND estado != 'Cancelada' THEN 1 ELSE 0 END) AS total_hoy,
                SUM(CASE WHEN DATE(fecha_hora_inicio) = :manana AND estado IN ('Programada', 'Confirmada') THEN 1 ELSE 0 END) AS total_manana
            FROM citas
            WHERE 1=1 {$condMedico}
        ");
        $stmtCont->execute($paramsCont);
        $contadores = $stmtCont->fetch(PDO::FETCH_ASSOC);
        $totalHoy    = (int) ($contadores['total_hoy'] ?? 0);
        $totalManana = (int) ($contadores['total_manana'] ?? 0);

        // Si el usuario entra sin filtro explícito y hoy no hay citas pero sí hay pendientes futuras, mostrar 'pendientes'
        if (!isset($_GET['estado']) && empty($filtroFecha) && $totalHoy === 0) {
            $filtroEstado = 'pendientes';
        }

        $where = [];
        $params = [];

        if ($rol === 'Doctor') {
            $where[] = "c.id_medico = :mi_medico";
            $params[':mi_medico'] = $idMedicoSesion;
        }

        if (!empty($filtroFecha)) {
            $where[] = "DATE(c.fecha_hora_inicio) = :fecha";
            $params[':fecha'] = $filtroFecha;
        } else {
            if ($filtroEstado === 'hoy') {
                $where[] = "DATE(c.fecha_hora_inicio) = :hoy";
                $params[':hoy'] = $hoyStr;
            } elseif ($filtroEstado === 'manana') {
                $where[] = "DATE(c.fecha_hora_inicio) = :manana";
                $params[':manana'] = $mananaStr;
            } elseif ($filtroEstado === 'pendientes') {
                $where[] = "c.estado IN ('Programada', 'Confirmada')";
            } elseif ($filtroEstado === 'atendidas') {
                $where[] = "c.estado = 'Atendida'";
            }
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT c.id_cita, c.id_medico, c.fecha_hora_inicio, c.fecha_hora_fin, c.estado, c.motivo_consulta,
                       CONCAT(p.nombres, ' ', p.apellidos) AS paciente,
                       p.telefono AS paciente_telefono,
                       CONCAT(u.nombre, ' ', u.apellido) AS medico,
                       s.nombre AS servicio,
                       (SELECT id_consulta FROM consultas_medicas cm WHERE cm.id_cita = c.id_cita LIMIT 1) AS id_consulta
                FROM citas c
                INNER JOIN pacientes p ON p.id_paciente = c.id_paciente
                INNER JOIN medicos m ON m.id_medico = c.id_medico
                INNER JOIN usuarios u ON u.id_usuario = m.id_usuario
                INNER JOIN servicios s ON s.id_servicio = c.id_servicio
                {$whereSql}
                ORDER BY c.fecha_hora_inicio ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $pacientes = $this->db->query("SELECT id_paciente, CONCAT(nombres, ' ', apellidos) AS nombre_completo, codigo_expediente FROM pacientes WHERE estado = 'activo' ORDER BY nombres ASC")->fetchAll(PDO::FETCH_ASSOC);
        $medicos   = $this->db->query("SELECT m.id_medico, CONCAT(u.nombre, ' ', u.apellido) AS nombre_completo, m.especialidad FROM medicos m INNER JOIN usuarios u ON u.id_usuario = m.id_usuario WHERE m.estado = 'activo'")->fetchAll(PDO::FETCH_ASSOC);
        $servicios = $this->db->query("SELECT id_servicio, nombre, duracion_minutos, precio_ref FROM servicios WHERE estado = 'activo'")->fetchAll(PDO::FETCH_ASSOC);

        $error = $_GET['error'] ?? null;
        $exito = $_GET['exito'] ?? null;

        require __DIR__ . '/../views/citas/index.php';
    }

    public function agendar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?url=citas/index');
            exit;
        }

        $idPaciente = (int) ($_POST['id_paciente'] ?? 0);
        $idMedico   = (int) ($_POST['id_medico'] ?? 0);
        $idServicio = (int) ($_POST['id_servicio'] ?? 0);
        $fechaHora  = $_POST['fecha_hora'] ?? '';
        $motivo     = trim($_POST['motivo_consulta'] ?? '');

        if (!$idPaciente || !$idMedico || !$idServicio || empty($fechaHora)) {
            header('Location: ?url=citas/index&error=campos_requeridos');
            exit;
        }

        $stmtServ = $this->db->prepare("SELECT duracion_minutos FROM servicios WHERE id_servicio = :id LIMIT 1");
        $stmtServ->execute([':id' => $idServicio]);
        $duracion = (int) $stmtServ->fetchColumn() ?: 30;

        $inicioTs = strtotime($fechaHora);
        $finTs    = $inicioTs + ($duracion * 60);

        $inicioStr = date('Y-m-d H:i:s', $inicioTs);
        $finStr    = date('Y-m-d H:i:s', $finTs);

        $sqlConf = "SELECT COUNT(*) FROM citas 
                    WHERE id_medico = :id_medico 
                      AND estado IN ('Programada', 'Confirmada')
                      AND fecha_hora_inicio < :fin 
                      AND fecha_hora_fin > :inicio";
        $stmtConf = $this->db->prepare($sqlConf);
        $stmtConf->execute([':id_medico' => $idMedico, ':inicio' => $inicioStr, ':fin' => $finStr]);

        if ($stmtConf->fetchColumn() > 0) {
            header('Location: ?url=citas/index&error=horario_ocupado');
            exit;
        }

        $idUsuario = (int) $_SESSION['usuario']['id_usuario'];
        $sqlIns = "INSERT INTO citas (id_paciente, id_medico, id_servicio, id_usuario_registro, fecha_hora_inicio, fecha_hora_fin, estado, motivo_consulta)
                   VALUES (:p, :m, :s, :u, :ini, :fin, 'Programada', :motivo)";
        $stmtIns = $this->db->prepare($sqlIns);
        $stmtIns->execute([
            ':p'      => $idPaciente,
            ':m'      => $idMedico,
            ':s'      => $idServicio,
            ':u'      => $idUsuario,
            ':ini'    => $inicioStr,
            ':fin'    => $finStr,
            ':motivo' => $motivo ?: null
        ]);

        header('Location: ?url=citas/index&estado=pendientes&exito=cita_agendada');
        exit;
    }

    public function actualizar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?url=citas/index');
            exit;
        }

        $rol = $_SESSION['usuario']['rol'] ?? '';
        if (!in_array($rol, ['Administrador', 'Recepcionista'], true)) {
            header('Location: ?url=citas/index&error=sin_permiso');
            exit;
        }

        $idCita     = (int) ($_POST['id_cita'] ?? 0);
        $idPaciente = (int) ($_POST['id_paciente'] ?? 0);
        $idMedico   = (int) ($_POST['id_medico'] ?? 0);
        $idServicio = (int) ($_POST['id_servicio'] ?? 0);
        $fecha      = $_POST['fecha'] ?? '';
        $hora       = $_POST['hora'] ?? '';
        $motivo     = trim($_POST['motivo_consulta'] ?? '');

        if (!$idCita || !$idPaciente || !$idMedico || !$idServicio) {
            header('Location: ?url=citas/index&error=campos_requeridos');
            exit;
        }

        $fechaHora = DateTime::createFromFormat('!Y-m-d H:i', $fecha . ' ' . $hora);
        if (!$fechaHora || $fechaHora->format('Y-m-d H:i') !== $fecha . ' ' . $hora) {
            header('Location: ?url=citas/index&error=fecha_invalida');
            exit;
        }

        $stmt = $this->db->prepare("SELECT * FROM citas WHERE id_cita = :id LIMIT 1");
        $stmt->execute([':id' => $idCita]);
        $cita = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cita) {
            header('Location: ?url=citas/index&error=cita_no_encontrada');
            exit;
        }

        if (in_array($cita['estado'], ['Atendida', 'Cancelada'], true)) {
            header('Location: ?url=citas/index&error=cita_no_editable');
            exit;
        }

        $stmt = $this->db->prepare("SELECT duracion_minutos FROM servicios WHERE id_servicio = :id AND estado = 'activo' LIMIT 1");
        $stmt->execute([':id' => $idServicio]);
        $duracion = $stmt->fetchColumn();

        if (!$duracion || (int) $duracion <= 0) {
            header('Location: ?url=citas/index&error=servicio_invalido');
            exit;
        }

        $inicioTs  = $fechaHora->getTimestamp();
        $finTs     = $inicioTs + ((int) $duracion * 60);
        $inicioStr = date('Y-m-d H:i:s', $inicioTs);
        $finStr    = date('Y-m-d H:i:s', $finTs);

        $sqlConf = "SELECT COUNT(*) FROM citas
                    WHERE id_medico = :id_medico
                      AND id_cita <> :id_cita
                      AND estado IN ('Programada', 'Confirmada')
                      AND fecha_hora_inicio < :fin
                      AND fecha_hora_fin > :inicio";
        $stmtConf = $this->db->prepare($sqlConf);
        $stmtConf->execute([
            ':id_medico' => $idMedico,
            ':id_cita'   => $idCita,
            ':inicio'    => $inicioStr,
            ':fin'       => $finStr
        ]);

        if ($stmtConf->fetchColumn() > 0) {
            header('Location: ?url=citas/index&error=horario_ocupado');
            exit;
        }

        $sqlUpdate = "UPDATE citas
                      SET id_paciente = :paciente,
                          id_medico = :medico,
                          id_servicio = :servicio,
                          fecha_hora_inicio = :inicio,
                          fecha_hora_fin = :fin,
                          motivo_consulta = :motivo
                      WHERE id_cita = :id";
        $stmtUpdate = $this->db->prepare($sqlUpdate);
        $stmtUpdate->execute([
            ':paciente' => $idPaciente,
            ':medico'   => $idMedico,
            ':servicio' => $idServicio,
            ':inicio'   => $inicioStr,
            ':fin'      => $finStr,
            ':motivo'   => $motivo !== '' ? $motivo : null,
            ':id'       => $idCita
        ]);

        header('Location: ?url=medicos/horarios&fecha=' . urlencode($fecha) . '&id_medico=' . $idMedico . '&exito=cita_actualizada');
        exit;
    }

    public function cancelar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?url=medicos/horarios');
            exit;
        }

        $rol = $_SESSION['usuario']['rol'] ?? '';
        if (!in_array($rol, ['Administrador', 'Recepcionista'], true)) {
            header('Location: ?url=medicos/horarios');
            exit;
        }

        $idCita = (int) ($_POST['id_cita'] ?? 0);
        if ($idCita <= 0) {
            header('Location: ?url=medicos/horarios');
            exit;
        }

        $stmt = $this->db->prepare("SELECT id_cita, id_medico, estado FROM citas WHERE id_cita = :id_cita");
        $stmt->execute([':id_cita' => $idCita]);
        $cita = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cita || in_array($cita['estado'], ['Atendida', 'Cancelada'], true)) {
            header('Location: ?url=medicos/horarios');
            exit;
        }

        $stmt = $this->db->prepare("UPDATE citas SET estado = 'Cancelada' WHERE id_cita = :id_cita");
        $stmt->execute([':id_cita' => $idCita]);

        $_SESSION['mensaje_toast'] = [
            'tipo'  => 'success',
            'texto' => 'La cita se canceló correctamente.'
        ];

        header('Location: ?url=medicos/horarios');
        exit;
    }
}
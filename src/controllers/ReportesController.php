<?php

namespace Controllers;

use Config\Database;
use PDO;

class ReportesController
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

    /**
     * Panel de gráficos estadísticos de la clínica.
     * Si el usuario es Doctor, solo ve datos de sus propias citas.
     */
    public function index(): void
    {
        $rol = $_SESSION['usuario']['rol'] ?? '';
        $idUsuario = (int) $_SESSION['usuario']['id_usuario'];

        // Filtro por médico cuando el usuario es Doctor
        $filtroMedico = '';
        $params = [];

        if ($rol === 'Doctor') {
            $stmtM = $this->db->prepare("SELECT id_medico FROM medicos WHERE id_usuario = :u LIMIT 1");
            $stmtM->execute([':u' => $idUsuario]);
            $idMedico = (int) $stmtM->fetchColumn();

            $filtroMedico = ' AND c.id_medico = :id_medico';
            $params[':id_medico'] = $idMedico;
        }

        // 1. Citas por estado
        $stmt = $this->db->prepare("
            SELECT c.estado, COUNT(*) AS total
            FROM citas c
            WHERE 1 = 1 {$filtroMedico}
            GROUP BY c.estado
        ");
        $stmt->execute($params);
        $citasPorEstado = $stmt->fetchAll();

        // 2. Citas de los últimos 6 meses (sin canceladas)
        $stmt = $this->db->prepare("
            SELECT DATE_FORMAT(c.fecha_hora_inicio, '%Y-%m') AS mes, COUNT(*) AS total
            FROM citas c
            WHERE c.estado != 'Cancelada'
              AND c.fecha_hora_inicio >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
              {$filtroMedico}
            GROUP BY mes
            ORDER BY mes
        ");
        $stmt->execute($params);
        $citasPorMes = $stmt->fetchAll();

        // 3. Servicios más solicitados (top 5, sin canceladas)
        $stmt = $this->db->prepare("
            SELECT s.nombre, COUNT(*) AS total
            FROM citas c
            INNER JOIN servicios s ON s.id_servicio = c.id_servicio
            WHERE c.estado != 'Cancelada' {$filtroMedico}
            GROUP BY s.id_servicio, s.nombre
            ORDER BY total DESC
            LIMIT 5
        ");
        $stmt->execute($params);
        $serviciosTop = $stmt->fetchAll();

        // 4. Citas por día de la semana (sin canceladas)
        $stmt = $this->db->prepare("
            SELECT WEEKDAY(c.fecha_hora_inicio) AS dia, COUNT(*) AS total
            FROM citas c
            WHERE c.estado != 'Cancelada' {$filtroMedico}
            GROUP BY dia
            ORDER BY dia
        ");
        $stmt->execute($params);
        $citasPorDia = $stmt->fetchAll();

        // 5. Citas por médico (solo Administrador y Recepcionista)
        $citasPorMedico = [];
        if ($rol !== 'Doctor') {
            $stmt = $this->db->query("
                SELECT CONCAT(u.nombre, ' ', u.apellido) AS medico, COUNT(*) AS total
                FROM citas c
                INNER JOIN medicos m ON m.id_medico = c.id_medico
                INNER JOIN usuarios u ON u.id_usuario = m.id_usuario
                WHERE c.estado != 'Cancelada'
                GROUP BY m.id_medico, u.nombre, u.apellido
                ORDER BY total DESC
                LIMIT 6
            ");
            $citasPorMedico = $stmt->fetchAll();
        }

        // 6. Pacientes activos por género
        $pacientesPorGenero = $this->db->query("
            SELECT COALESCE(genero, 'Sin dato') AS genero, COUNT(*) AS total
            FROM pacientes
            WHERE estado = 'activo'
            GROUP BY genero
        ")->fetchAll();

        // Tarjetas resumen
        $totalCitas = array_sum(array_map('intval', array_column($citasPorEstado, 'total')));
        $totalAtendidas = 0;
        $totalCanceladas = 0;
        foreach ($citasPorEstado as $fila) {
            if ($fila['estado'] === 'Atendida') {
                $totalAtendidas = (int) $fila['total'];
            }
            if ($fila['estado'] === 'Cancelada') {
                $totalCanceladas = (int) $fila['total'];
            }
        }
        $totalPacientes = array_sum(array_map('intval', array_column($pacientesPorGenero, 'total')));

        require __DIR__ . '/../views/reportes/index.php';
    }
}

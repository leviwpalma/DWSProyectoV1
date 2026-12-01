<?php

namespace Controllers;

use Config\Database;
use PDO;

class HomeController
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
        $rol = $_SESSION['usuario']['rol'] ?? '';
        $idUsuario = (int) ($_SESSION['usuario']['id_usuario'] ?? 0);

        if ($rol === 'Doctor') {
            $stmtM = $this->db->prepare("SELECT id_medico FROM medicos WHERE id_usuario = :u LIMIT 1");
            $stmtM->execute([':u' => $idUsuario]);
            $idMedico = (int) $stmtM->fetchColumn();

            $stmtCitas = $this->db->prepare("
                SELECT COUNT(*) FROM citas
                WHERE id_medico = :m
                  AND DATE(fecha_hora_inicio) = CURDATE()
                  AND estado != 'Cancelada'
            ");
            $stmtCitas->execute([':m' => $idMedico]);
            $totalCitasHoy = (int) $stmtCitas->fetchColumn();

            $stmtPac = $this->db->prepare("
                SELECT COUNT(DISTINCT p.id_paciente)
                FROM pacientes p
                INNER JOIN citas c ON c.id_paciente = p.id_paciente
                WHERE p.estado = 'activo'
                  AND c.id_medico = :m
            ");
            $stmtPac->execute([':m' => $idMedico]);
            $totalPacientes = (int) $stmtPac->fetchColumn();
        } else {
            $totalCitasHoy = (int) $this->db->query("
                SELECT COUNT(*) FROM citas
                WHERE DATE(fecha_hora_inicio) = CURDATE()
                  AND estado != 'Cancelada'
            ")->fetchColumn();

            $totalPacientes = (int) $this->db->query("
                SELECT COUNT(*) FROM pacientes WHERE estado = 'activo'
            ")->fetchColumn();
        }

        $totalServicios = (int) $this->db->query("
            SELECT COUNT(*) FROM servicios WHERE estado = 'activo'
        ")->fetchColumn();

        require __DIR__ . '/../views/home/index.php';
    }
}
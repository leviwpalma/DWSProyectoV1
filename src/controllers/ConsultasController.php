<?php

namespace Controllers;

require_once __DIR__ . '/../models/Consulta.php';

use Config\Database;
use Models\Consulta;
use PDO;

class ConsultasController
{
    private PDO $db;
    private Consulta $consultaModel;

    public function __construct()
    {
        if (empty($_SESSION['usuario'])) {
            header('Location: ?url=auth/login');
            exit;
        }

        $this->db = Database::getConnection();
        $this->consultaModel = new Consulta($this->db);
    }

    /**
     * Mostrar la evolución / consulta de una cita.
     */
    public function atender(int $idCita): void
    {
        /*
         * Obtener información completa de la cita.
         */
        $sql = "
            SELECT
                c.*,

                p.nombres,
                p.apellidos,
                p.codigo_expediente,
                p.documento_identidad,
                p.fecha_nacimiento,
                p.telefono,
                p.antecedentes_medicos,

                s.nombre AS servicio_nombre,

                m.id_usuario AS medico_id_usuario,
                m.especialidad,
                m.numero_junta,

                CONCAT(
                    u.nombre,
                    ' ',
                    u.apellido
                ) AS medico_nombre

            FROM citas c

            INNER JOIN pacientes p
                ON p.id_paciente = c.id_paciente

            INNER JOIN servicios s
                ON s.id_servicio = c.id_servicio

            INNER JOIN medicos m
                ON m.id_medico = c.id_medico

            INNER JOIN usuarios u
                ON u.id_usuario = m.id_usuario

            WHERE c.id_cita = :id_cita

            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':id_cita' => $idCita
        ]);

        $cita = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cita) {
            http_response_code(404);
            die('Cita no encontrada.');
        }

        /*
         * =========================================
         * PERMISOS
         * =========================================
         */

        $rolSesion = $_SESSION['usuario']['rol'] ?? '';

        $idUsuarioSesion = (int) (
            $_SESSION['usuario']['id_usuario'] ?? 0
        );

        $puedeEditar = false;

        /*
         * Solo el Doctor asignado a la cita
         * puede redactar o modificar la consulta.
         */
        if (
            $rolSesion === 'Doctor'
            && $idUsuarioSesion > 0
        ) {

            $sqlPermiso = "
                SELECT m.id_medico

                FROM medicos m

                INNER JOIN citas c
                    ON c.id_medico = m.id_medico

                WHERE m.id_usuario = :id_usuario
                  AND c.id_cita = :id_cita
                  AND m.estado = 'activo'

                LIMIT 1
            ";

            $stmtPermiso = $this->db->prepare(
                $sqlPermiso
            );

            $stmtPermiso->execute([
                ':id_usuario' => $idUsuarioSesion,
                ':id_cita' => $idCita
            ]);

            $idMedicoPermitido =
                $stmtPermiso->fetchColumn();

            $puedeEditar =
                $idMedicoPermitido !== false;
        }

        /*
         * =========================================
         * EDAD DEL PACIENTE
         * =========================================
         */

        $edad = '—';

        if (!empty($cita['fecha_nacimiento'])) {

            $fechaNacimiento =
                new \DateTime(
                    $cita['fecha_nacimiento']
                );

            $fechaConsulta =
                new \DateTime(
                    $cita['fecha_hora_inicio']
                );

            $edad =
                $fechaNacimiento
                    ->diff($fechaConsulta)
                    ->y
                . ' años';
        }

        /*
         * Obtener consulta previamente registrada.
         */
        $consultaExistente =
            $this->consultaModel
                ->obtenerPorCita($idCita);

        require __DIR__
            . '/../views/consultas/atender.php';
    }

    /**
     * Guardar o actualizar consulta.
     */
    public function guardar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

            header(
                'Location: ?url=citas/index'
            );

            exit;
        }

        $idCita = (int) (
            $_POST['id_cita'] ?? 0
        );

        if ($idCita <= 0) {
            http_response_code(400);
            die('Cita inválida.');
        }

        /*
         * =========================================
         * VALIDAR MÉDICO TRATANTE
         * =========================================
         */

        $rolSesion =
            $_SESSION['usuario']['rol'] ?? '';

        $idUsuario =
            (int) (
                $_SESSION['usuario']['id_usuario']
                ?? 0
            );

        if (
            $rolSesion !== 'Doctor'
            || $idUsuario <= 0
        ) {
            http_response_code(403);

            die(
                'Acceso denegado: solo el médico tratante asignado puede guardar o modificar esta consulta.'
            );
        }

        /*
         * Verificar que el médico logueado
         * sea el médico asignado a la cita.
         */
        $sqlMedico = "
            SELECT m.id_medico

            FROM medicos m

            INNER JOIN citas c
                ON c.id_medico = m.id_medico

            WHERE m.id_usuario = :id_usuario
              AND c.id_cita = :id_cita
              AND m.estado = 'activo'

            LIMIT 1
        ";

        $stmtMedico =
            $this->db->prepare($sqlMedico);

        $stmtMedico->execute([
            ':id_usuario' => $idUsuario,
            ':id_cita' => $idCita
        ]);

        $medicoValido =
            $stmtMedico->fetchColumn();

        if ($medicoValido === false) {

            http_response_code(403);

            die(
                'Acceso denegado: esta cita no está asignada al médico que inició sesión.'
            );
        }

        /*
         * =========================================
         * VALIDACIONES BÁSICAS
         * =========================================
         */

        $idPaciente =
            (int) (
                $_POST['id_paciente']
                ?? 0
            );

        $motivoConsulta =
            trim(
                $_POST['motivo_consulta']
                ?? ''
            );

        $diagnostico =
            trim(
                $_POST['diagnostico']
                ?? ''
            );

        $tratamiento =
            trim(
                $_POST['tratamiento_realizado']
                ?? ''
            );

        if (
            $idPaciente <= 0
            || $motivoConsulta === ''
            || $diagnostico === ''
            || $tratamiento === ''
        ) {
            http_response_code(400);

            die(
                'Debe completar los campos obligatorios de la consulta.'
            );
        }

        /*
         * =========================================
         * GUARDAR O ACTUALIZAR CONSULTA
         * =========================================
         */

        $this->consultaModel->guardar([

            'id_cita' =>
                $idCita,

            'id_paciente' =>
                $idPaciente,

            'id_medico' =>
                (int) $medicoValido,

            'motivo_consulta' =>
                $motivoConsulta,

            'sintomas' =>
                trim(
                    $_POST['sintomas']
                    ?? ''
                ),

            'diagnostico' =>
                $diagnostico,

            'tratamiento_realizado' =>
                $tratamiento,

            'receta_medica' =>
                trim(
                    $_POST['receta_medica']
                    ?? ''
                ),

            'notas_observaciones' =>
                trim(
                    $_POST['notas_observaciones']
                    ?? ''
                ),

            'proxima_cita_sugerida' =>
                !empty(
                    $_POST['proxima_cita_sugerida']
                )
                    ? $_POST['proxima_cita_sugerida']
                    : null
        ]);

        /*
         * =========================================
         * CAMBIAR CITA A ATENDIDA
         * =========================================
         */

        $stmtActualizarCita = $this->db->prepare("
            UPDATE citas
            SET estado = 'Atendida'
            WHERE id_cita = :id_cita
        ");

        $stmtActualizarCita->execute([
            ':id_cita' => $idCita
        ]);

        /*
         * Redirigir nuevamente a la consulta.
         */
        header(
            "Location: ?url=consultas/atender/{$idCita}&exito=guardado"
        );

        exit;
    }

    /**
     * Imprimir consulta.
     */
    public function imprimir(int $idCita): void
    {
        /*
         * Datos de la clínica.
         */
        $stmtClinica =
            $this->db->query(
                "
                SELECT *
                FROM configuracion_clinica
                WHERE id_config = 1
                LIMIT 1
                "
            );

        $clinica =
            $stmtClinica->fetch(
                PDO::FETCH_ASSOC
            );

        /*
         * Información de la consulta.
         */
        $sql = "
            SELECT
                c.*,
                cm.*,

                p.nombres,
                p.apellidos,
                p.codigo_expediente,
                p.documento_identidad,
                p.fecha_nacimiento,
                p.telefono,
                p.antecedentes_medicos,

                s.nombre AS servicio_nombre,

                CONCAT(
                    u.nombre,
                    ' ',
                    u.apellido
                ) AS medico_nombre,

                m.especialidad,
                m.numero_junta

            FROM citas c

            INNER JOIN consultas_medicas cm
                ON cm.id_cita = c.id_cita

            INNER JOIN pacientes p
                ON p.id_paciente = c.id_paciente

            INNER JOIN servicios s
                ON s.id_servicio = c.id_servicio

            INNER JOIN medicos m
                ON m.id_medico = c.id_medico

            INNER JOIN usuarios u
                ON u.id_usuario = m.id_usuario

            WHERE c.id_cita = :id_cita

            LIMIT 1
        ";

        $stmt =
            $this->db->prepare($sql);

        $stmt->execute([
            ':id_cita' => $idCita
        ]);

        $datos =
            $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$datos) {
            die(
                'Esta cita aún no tiene consulta redactada.'
            );
        }

        /*
         * Edad del paciente.
         */
        $edad = '—';

        if (
            !empty(
                $datos['fecha_nacimiento']
            )
        ) {

            $fn =
                new \DateTime(
                    $datos['fecha_nacimiento']
                );

            $fc =
                new \DateTime(
                    $datos['fecha_consulta']
                );

            $edad =
                $fn->diff($fc)->y
                . ' años';
        }

        require __DIR__
            . '/../views/consultas/imprimir.php';
    }
}
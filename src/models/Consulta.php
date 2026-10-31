<?php

namespace Models;

use PDO;

class Consulta
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Obtener la consulta asociada a una cita.
     */
    public function obtenerPorCita(int $idCita): ?array
    {
        $sql = "
            SELECT
                id_consulta,
                id_cita,
                id_paciente,
                id_medico,
                motivo_consulta,
                sintomas,
                diagnostico,
                tratamiento_realizado,
                receta_medica,
                notas_observaciones,
                proxima_cita_sugerida,
                fecha_consulta
            FROM consultas_medicas
            WHERE id_cita = :id_cita
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':id_cita' => $idCita
        ]);

        $consulta = $stmt->fetch(PDO::FETCH_ASSOC);

        return $consulta ?: null;
    }

    public function guardar(array $datos): bool
    {
       
        $sqlExiste = "
            SELECT id_consulta
            FROM consultas_medicas
            WHERE id_cita = :id_cita
            LIMIT 1
        ";

        $stmtExiste = $this->db->prepare($sqlExiste);

        $stmtExiste->execute([
            ':id_cita' => $datos['id_cita']
        ]);

        $idConsulta = $stmtExiste->fetchColumn();

        /*
         * ==========================================
         * ACTUALIZAR CONSULTA EXISTENTE
         * ==========================================
         */
        if ($idConsulta !== false) {

            $sql = "
                UPDATE consultas_medicas
                SET
                    id_paciente = :id_paciente,
                    id_medico = :id_medico,
                    motivo_consulta = :motivo_consulta,
                    sintomas = :sintomas,
                    diagnostico = :diagnostico,
                    tratamiento_realizado = :tratamiento_realizado,
                    receta_medica = :receta_medica,
                    notas_observaciones = :notas_observaciones,
                    proxima_cita_sugerida = :proxima_cita_sugerida
                WHERE id_cita = :id_cita
            ";

            $stmt = $this->db->prepare($sql);

            return $stmt->execute([
                ':id_cita' => $datos['id_cita'],
                ':id_paciente' => $datos['id_paciente'],
                ':id_medico' => $datos['id_medico'],
                ':motivo_consulta' => $datos['motivo_consulta'],
                ':sintomas' => $datos['sintomas'] ?? null,
                ':diagnostico' => $datos['diagnostico'],
                ':tratamiento_realizado' => $datos['tratamiento_realizado'],
                ':receta_medica' => $datos['receta_medica'] ?? null,
                ':notas_observaciones' => $datos['notas_observaciones'] ?? null,
                ':proxima_cita_sugerida' => $datos['proxima_cita_sugerida'] ?? null
            ]);
        }

        /*
         * ==========================================
         * CREAR NUEVA CONSULTA
         * ==========================================
         */
        $sql = "
            INSERT INTO consultas_medicas
            (
                id_cita,
                id_paciente,
                id_medico,
                motivo_consulta,
                sintomas,
                diagnostico,
                tratamiento_realizado,
                receta_medica,
                notas_observaciones,
                proxima_cita_sugerida,
                fecha_consulta
            )
            VALUES
            (
                :id_cita,
                :id_paciente,
                :id_medico,
                :motivo_consulta,
                :sintomas,
                :diagnostico,
                :tratamiento_realizado,
                :receta_medica,
                :notas_observaciones,
                :proxima_cita_sugerida,
                NOW()
            )
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':id_cita' => $datos['id_cita'],
            ':id_paciente' => $datos['id_paciente'],
            ':id_medico' => $datos['id_medico'],
            ':motivo_consulta' => $datos['motivo_consulta'],
            ':sintomas' => $datos['sintomas'] ?? null,
            ':diagnostico' => $datos['diagnostico'],
            ':tratamiento_realizado' => $datos['tratamiento_realizado'],
            ':receta_medica' => $datos['receta_medica'] ?? null,
            ':notas_observaciones' => $datos['notas_observaciones'] ?? null,
            ':proxima_cita_sugerida' => $datos['proxima_cita_sugerida'] ?? null
        ]);
    }
}
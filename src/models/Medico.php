<?php

namespace Models;

use PDO;
use PDOException;

class Medico
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Obtener todos los médicos registrados.
     */
    public function obtenerTodos(): array
    {
        $sql = "
            SELECT 
                m.id_medico,
                m.id_usuario,
                m.especialidad,
                m.numero_junta,
                m.telefono,
                m.estado,
                u.email,
                COALESCE(
                    CONCAT(u.nombre, ' ', u.apellido),
                    'Sin usuario asignado'
                ) AS nombre_completo
            FROM medicos m
            LEFT JOIN usuarios u 
                ON m.id_usuario = u.id_usuario
            ORDER BY m.id_medico DESC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener únicamente médicos activos.
     */
    public function obtenerActivos(): array
    {
        $sql = "
            SELECT 
                m.id_medico,
                m.id_usuario,
                m.especialidad,
                m.numero_junta,
                m.telefono,
                m.estado,
                u.nombre,
                u.apellido,
                u.email,
                CONCAT(u.nombre, ' ', u.apellido) AS nombre_completo
            FROM medicos m
            INNER JOIN usuarios u
                ON m.id_usuario = u.id_usuario
            WHERE m.estado = 'activo'
              AND u.estado = 'activo'
            ORDER BY u.nombre, u.apellido
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener un médico mediante su id_medico.
     */
    public function obtenerPorId(int $idMedico): ?array
    {
        $sql = "
            SELECT 
                m.id_medico,
                m.id_usuario,
                m.especialidad,
                m.numero_junta,
                m.telefono,
                m.estado,
                u.nombre,
                u.apellido,
                u.email,
                CONCAT(u.nombre, ' ', u.apellido) AS nombre_completo
            FROM medicos m
            LEFT JOIN usuarios u 
                ON m.id_usuario = u.id_usuario
            WHERE m.id_medico = :id_medico
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':id_medico' => $idMedico
        ]);

        $res = $stmt->fetch(PDO::FETCH_ASSOC);

        return $res ?: null;
    }

    public function obtenerPorUsuario(int $idUsuario): ?array
    {
        $sql = "
            SELECT 
                m.id_medico,
                m.id_usuario,
                m.especialidad,
                m.numero_junta,
                m.telefono,
                m.estado,
                u.nombre,
                u.apellido,
                u.email,
                CONCAT(u.nombre, ' ', u.apellido) AS nombre_completo
            FROM medicos m
            INNER JOIN usuarios u
                ON m.id_usuario = u.id_usuario
            WHERE m.id_usuario = :id_usuario
              AND m.estado = 'activo'
              AND u.estado = 'activo'
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':id_usuario' => $idUsuario
        ]);

        $res = $stmt->fetch(PDO::FETCH_ASSOC);

        return $res ?: null;
    }

    /**
     * Crear usuario Doctor y su registro médico.
     */
    public function crearConUsuario(array $datos): int
    {
        try {
            $this->db->beginTransaction();

            /*
             * 1. Crear usuario con rol Doctor.
             * id_rol = 3
             */
            $sqlUsuario = "
                INSERT INTO usuarios
                (
                    id_rol,
                    nombre,
                    apellido,
                    email,
                    password_hash,
                    estado
                )
                VALUES
                (
                    3,
                    :nombre,
                    :apellido,
                    :email,
                    :password_hash,
                    'activo'
                )
            ";

            $stmtUser = $this->db->prepare($sqlUsuario);

            $stmtUser->execute([
                ':nombre' => $datos['nombre'],
                ':apellido' => $datos['apellido'],
                ':email' => $datos['email'],
                ':password_hash' => password_hash(
                    $datos['password'],
                    PASSWORD_BCRYPT
                )
            ]);

            $idUsuario = (int) $this->db->lastInsertId();

            /*
             * 2. Crear registro médico vinculado
             * al usuario recién creado.
             */
            $sqlMedico = "
                INSERT INTO medicos
                (
                    id_usuario,
                    especialidad,
                    numero_junta,
                    telefono,
                    estado
                )
                VALUES
                (
                    :id_usuario,
                    :especialidad,
                    :numero_junta,
                    :telefono,
                    'activo'
                )
            ";

            $stmtMed = $this->db->prepare($sqlMedico);

            $stmtMed->execute([
                ':id_usuario' => $idUsuario,
                ':especialidad' => $datos['especialidad'],
                ':numero_junta' => $datos['numero_junta'] ?? null,
                ':telefono' => $datos['telefono'] ?? null
            ]);

            $idMedico = (int) $this->db->lastInsertId();

            $this->db->commit();

            return $idMedico;

        } catch (PDOException $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Cambiar estado de un médico.
     */
    public function cambiarEstado(
        int $idMedico,
        string $nuevoEstado
    ): bool {

        if (!in_array(
            $nuevoEstado,
            ['activo', 'inactivo'],
            true
        )) {
            return false;
        }

        $sql = "
            UPDATE medicos
            SET estado = :estado
            WHERE id_medico = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':estado' => $nuevoEstado,
            ':id' => $idMedico
        ]);
    }
}
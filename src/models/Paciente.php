<?php

namespace Models;

use PDO;
use PDOException;

class Paciente
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function generarCodigoExpediente(): string
    {
        $sql = "SELECT codigo_expediente FROM pacientes ORDER BY id_paciente DESC LIMIT 1 FOR UPDATE";
        $stmt = $this->db->query($sql);
        $ultimo = $stmt->fetchColumn();

        $siguiente = $ultimo ? ((int) preg_replace('/\D/', '', substr($ultimo, -4))) + 1 : 1;
        return 'EXP-' . date('Y') . '-' . str_pad((string) $siguiente, 4, '0', STR_PAD_LEFT);
    }

    public function crear(array $datos): int
    {
        try {
            $this->db->beginTransaction();

            $codigo = $this->generarCodigoExpediente();

            $sql = "INSERT INTO pacientes (codigo_expediente, nombres, apellidos, documento_identidad, fecha_nacimiento, genero, telefono, email, direccion, antecedentes_medicos, estado)
                    VALUES (:codigo, :nombres, :apellidos, :documento, :fecha_nacimiento, :genero, :telefono, :email, :direccion, :antecedentes, 'activo')";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':codigo'           => $codigo,
                ':nombres'          => $datos['nombres'],
                ':apellidos'        => $datos['apellidos'],
                ':documento'        => $datos['documento_identidad'] ?? null,
                ':fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
                ':genero'           => $datos['genero'] ?? null,
                ':telefono'         => $datos['telefono'],
                ':email'            => $datos['email'] ?? null,
                ':direccion'        => $datos['direccion'] ?? null,
                ':antecedentes'     => $datos['antecedentes_medicos'] ?? null,
            ]);

            $id = (int) $this->db->lastInsertId();
            $this->db->commit();
            return $id;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function actualizar(int $id, array $datos): bool
    {
        $sql = "UPDATE pacientes
                SET nombres = :nombres,
                    apellidos = :apellidos,
                    documento_identidad = :documento,
                    fecha_nacimiento = :fecha_nacimiento,
                    genero = :genero,
                    telefono = :telefono,
                    email = :email,
                    direccion = :direccion,
                    antecedentes_medicos = :antecedentes
                WHERE id_paciente = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'               => $id,
            ':nombres'          => $datos['nombres'],
            ':apellidos'        => $datos['apellidos'],
            ':documento'        => $datos['documento_identidad'] ?? null,
            ':fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
            ':genero'           => $datos['genero'] ?? null,
            ':telefono'         => $datos['telefono'],
            ':email'            => $datos['email'] ?? null,
            ':direccion'        => $datos['direccion'] ?? null,
            ':antecedentes'     => $datos['antecedentes_medicos'] ?? null,
        ]);
    }

    public function inactivar(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE pacientes SET estado = 'inactivo' WHERE id_paciente = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM pacientes WHERE id_paciente = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ?: null;
    }

    public function perteneceAMedico(int $idPaciente, int $idMedico): bool
    {
        $stmt = $this->db->prepare("
            SELECT 1 FROM citas
            WHERE id_paciente = :p AND id_medico = :m
            LIMIT 1
        ");
        $stmt->execute([':p' => $idPaciente, ':m' => $idMedico]);
        return $stmt->fetchColumn() !== false;
    }

    public function all(?int $idMedicoFiltro = null): array
    {
        if ($idMedicoFiltro !== null) {
            $sql = "SELECT DISTINCT p.*
                    FROM pacientes p
                    INNER JOIN citas c ON c.id_paciente = p.id_paciente
                    WHERE p.estado = 'activo'
                      AND c.id_medico = :m
                    ORDER BY p.id_paciente DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':m' => $idMedicoFiltro]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $this->db->query("SELECT * FROM pacientes WHERE estado = 'activo' ORDER BY id_paciente DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscar(string $q, ?int $idMedicoFiltro = null): array
    {
        $joinMedico = $idMedicoFiltro !== null
            ? "INNER JOIN citas c ON c.id_paciente = p.id_paciente AND c.id_medico = :m"
            : "";

        $sql = "SELECT DISTINCT p.id_paciente, p.codigo_expediente, p.nombres, p.apellidos, p.documento_identidad, p.telefono, p.email, p.fecha_nacimiento
                FROM pacientes p
                {$joinMedico}
                WHERE p.estado = 'activo'
                  AND (p.codigo_expediente LIKE :q1 OR CONCAT(p.nombres, ' ', p.apellidos) LIKE :q2 OR p.telefono LIKE :q3 OR p.documento_identidad LIKE :q4)
                ORDER BY p.id_paciente DESC
                LIMIT 25";
        $stmt = $this->db->prepare($sql);
        $params = [
            ':q1' => '%' . $q . '%',
            ':q2' => '%' . $q . '%',
            ':q3' => '%' . $q . '%',
            ':q4' => '%' . $q . '%',
        ];
        if ($idMedicoFiltro !== null) {
            $params[':m'] = $idMedicoFiltro;
        }
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
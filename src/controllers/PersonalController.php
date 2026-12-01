<?php

namespace Controllers;

require_once __DIR__ . '/../models/Medico.php';
require_once __DIR__ . '/../models/Usuario.php';

use Models\Medico;
use Models\Usuario;
use Config\Database;
use PDO;

class PersonalController
{
    private Medico $medicoModel;
    private Usuario $usuarioModel;
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        if (empty($_SESSION['usuario'])) {
            header('Location: ?url=auth/login');
            exit;
        }

        $this->exigirAdmin();

        $this->db = $db ?? Database::getConnection();
        $this->medicoModel = new Medico($this->db);
        $this->usuarioModel = new Usuario();
    }

    public function index(): void
    {
        $filtroRol = $_GET['rol'] ?? 'todos';
        $where = "WHERE u.id_rol IN (2, 3)";
        $params = [];

        if ($filtroRol === 'doctores') {
            $where = "WHERE u.id_rol = 3";
        } elseif ($filtroRol === 'recepcionistas') {
            $where = "WHERE u.id_rol = 2";
        }

        $sql = "
            SELECT
                u.id_usuario,
                u.id_rol,
                r.nombre AS rol,
                u.nombre,
                u.apellido,
                CONCAT(u.nombre, ' ', u.apellido) AS nombre_completo,
                u.email,
                u.estado,
                m.id_medico,
                m.especialidad,
                m.numero_junta,
                m.telefono
            FROM usuarios u
            INNER JOIN roles r ON r.id_rol = u.id_rol
            LEFT JOIN medicos m ON m.id_usuario = u.id_usuario
            {$where}
            ORDER BY u.id_usuario DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $personal = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $error = $_GET['error'] ?? null;
        $exito = $_GET['exito'] ?? null;

        require __DIR__ . '/../views/personal/index.php';
    }

    public function crear(): void
    {
        $errores = [];
        require __DIR__ . '/../views/personal/crear.php';
    }

    public function guardar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?url=personal/index');
            exit;
        }

        $tipoRol       = (int) ($_POST['id_rol'] ?? 0);
        $nombre        = trim($_POST['nombre'] ?? '');
        $apellido      = trim($_POST['apellido'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $especialidad  = trim($_POST['especialidad'] ?? '');
        $numeroJunta   = trim($_POST['numero_junta'] ?? '');
        $telefono      = trim($_POST['telefono'] ?? '');
        $passwordUser  = $_POST['password'] ?? '';
        $adminPassword = $_POST['admin_password'] ?? '';

        $errores = [];

        if (!$this->verificarPasswordAdmin($adminPassword)) {
            $errores[] = 'Contraseña del Administrador incorrecta. Acción no autorizada.';
        }

        if (!in_array($tipoRol, [2, 3], true)) {
            $errores[] = 'Debe seleccionar un rol válido (Doctor o Recepcionista).';
        }

        if ($nombre === '' || $apellido === '') {
            $errores[] = 'Nombre y apellido son obligatorios.';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Ingrese un correo electrónico válido.';
        } elseif ($this->usuarioModel->buscarPorEmail($email)) {
            $errores[] = 'El correo ya se encuentra registrado.';
        }

        if ($tipoRol === 3 && $especialidad === '') {
            $errores[] = 'La especialidad odontológica es obligatoria para el rol Doctor.';
        }

        if (mb_strlen($passwordUser) < 6) {
            $errores[] = 'La contraseña inicial debe tener al menos 6 caracteres.';
        }

        if (!empty($errores)) {
            require __DIR__ . '/../views/personal/crear.php';
            return;
        }

        if ($tipoRol === 3) {
            $this->medicoModel->crearConUsuario([
                'nombre'       => $nombre,
                'apellido'     => $apellido,
                'email'        => $email,
                'especialidad' => $especialidad,
                'numero_junta' => $numeroJunta !== '' ? $numeroJunta : null,
                'telefono'     => $telefono !== '' ? $telefono : null,
                'password'     => $passwordUser
            ]);
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO usuarios (id_rol, nombre, apellido, email, password_hash, estado)
                VALUES (2, :nombre, :apellido, :email, :hash, 'activo')
            ");
            $stmt->execute([
                ':nombre'   => $nombre,
                ':apellido' => $apellido,
                ':email'    => $email,
                ':hash'     => password_hash($passwordUser, PASSWORD_BCRYPT)
            ]);
        }

        header('Location: ?url=personal/index&exito=creado');
        exit;
    }

    public function cambiarEstado(int $idUsuario): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?url=personal/index');
            exit;
        }

        $adminPassword = $_POST['admin_password'] ?? '';
        $nuevoEstado   = $_POST['estado'] ?? 'inactivo';

        if (!in_array($nuevoEstado, ['activo', 'inactivo'], true)) {
            header('Location: ?url=personal/index&error=estado_invalido');
            exit;
        }

        if (!$this->verificarPasswordAdmin($adminPassword)) {
            header('Location: ?url=personal/index&error=password_incorrecta');
            exit;
        }

        $stmtU = $this->db->prepare("UPDATE usuarios SET estado = :e WHERE id_usuario = :id AND id_rol IN (2, 3)");
        $stmtU->execute([':e' => $nuevoEstado, ':id' => $idUsuario]);

        $stmtM = $this->db->prepare("UPDATE medicos SET estado = :e WHERE id_usuario = :id");
        $stmtM->execute([':e' => $nuevoEstado, ':id' => $idUsuario]);

        header('Location: ?url=personal/index&exito=actualizado');
        exit;
    }

    private function exigirAdmin(): void
    {
        if (($_SESSION['usuario']['rol'] ?? '') !== 'Administrador') {
            header('Location: ?url=home/index');
            exit;
        }
    }

    private function verificarPasswordAdmin(string $password): bool
    {
        if ($password === '') {
            return false;
        }

        $idAdmin = (int) ($_SESSION['usuario']['id_usuario'] ?? 0);
        if ($idAdmin <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("SELECT password_hash FROM usuarios WHERE id_usuario = :id LIMIT 1");
        $stmt->execute([':id' => $idAdmin]);
        $hash = $stmt->fetchColumn();

        return $hash ? password_verify($password, $hash) : false;
    }
}
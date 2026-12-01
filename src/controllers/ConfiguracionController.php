<?php

namespace Controllers;

use Config\Database;
use PDO;

class ConfiguracionController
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
        $esAdmin = ($_SESSION['usuario']['rol'] ?? '') === 'Administrador';

        $stmtConf = $this->db->query("SELECT * FROM configuracion_clinica WHERE id_config = 1 LIMIT 1");
        $clinica = $stmtConf->fetch(PDO::FETCH_ASSOC) ?: [
            'nombre_clinica'   => 'UnionDental',
            'telefono'         => '2222-0000',
            'email'            => 'contacto@uniondental.com',
            'direccion'        => 'San Salvador, El Salvador',
            'horario_apertura' => '08:00',
            'horario_cierre'   => '17:00'
        ];

        $tab   = $_GET['tab'] ?? 'perfil';
        if ($tab !== 'clinica' || !$esAdmin) {
            $tab = 'perfil';
        }

        $error = $_GET['error'] ?? null;
        $exito = $_GET['exito'] ?? null;

        require __DIR__ . '/../views/configuracion/index.php';
    }

    public function cambiarPassword(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?url=configuracion/index');
            exit;
        }

        $idUsuario = (int) $_SESSION['usuario']['id_usuario'];
        $actual    = $_POST['password_actual'] ?? '';
        $nueva     = $_POST['password_nueva'] ?? '';
        $confirmar = $_POST['password_confirm'] ?? '';

        if ($actual === '' || $nueva === '' || $confirmar === '') {
            header('Location: ?url=configuracion/index&tab=perfil&error=campos_vacios');
            exit;
        }

        if ($nueva !== $confirmar) {
            header('Location: ?url=configuracion/index&tab=perfil&error=password_no_coincide');
            exit;
        }

        if (mb_strlen($nueva) < 6) {
            header('Location: ?url=configuracion/index&tab=perfil&error=password_corta');
            exit;
        }

        $stmt = $this->db->prepare("SELECT password_hash FROM usuarios WHERE id_usuario = :id LIMIT 1");
        $stmt->execute([':id' => $idUsuario]);
        $hashActual = $stmt->fetchColumn();

        if (!$hashActual || !password_verify($actual, $hashActual)) {
            header('Location: ?url=configuracion/index&tab=perfil&error=password_actual_invalida');
            exit;
        }

        $nuevoHash = password_hash($nueva, PASSWORD_BCRYPT);
        $stmtUp = $this->db->prepare("UPDATE usuarios SET password_hash = :p WHERE id_usuario = :id");
        $stmtUp->execute([':p' => $nuevoHash, ':id' => $idUsuario]);

        header('Location: ?url=configuracion/index&tab=perfil&exito=password_actualizada');
        exit;
    }

    public function guardarClinica(): void
    {
        $this->exigirAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?url=configuracion/index&tab=clinica');
            exit;
        }

        $nombre    = trim($_POST['nombre_clinica'] ?? 'UnionDental');
        $telefono  = trim($_POST['telefono'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $direccion = trim($_POST['direccion'] ?? '');

        $sql = "UPDATE configuracion_clinica 
                SET nombre_clinica = :nom, telefono = :tel, email = :email, direccion = :dir 
                WHERE id_config = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nom'   => $nombre,
            ':tel'   => $telefono,
            ':email' => $email,
            ':dir'   => $direccion
        ]);

        header('Location: ?url=configuracion/index&tab=clinica&exito=clinica_actualizada');
        exit;
    }

    private function exigirAdmin(): void
    {
        if (($_SESSION['usuario']['rol'] ?? '') !== 'Administrador') {
            http_response_code(403);
            die('Acceso denegado.');
        }
    }
}
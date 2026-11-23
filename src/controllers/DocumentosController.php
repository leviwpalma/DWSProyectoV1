<?php

namespace Controllers;

use Config\Database;
use PDO;

/**
 * Módulo de documentos por paciente (PDF y Excel).
 * Permite subir archivos al expediente y muestra gráficas del paciente
 * en cuanto tiene al menos un documento cargado.
 */
class DocumentosController
{
    private PDO $db;

    // PHP en Docker permite 2 MB por defecto (upload_max_filesize)
    private const TAMANO_MAXIMO = 2 * 1024 * 1024;

    // Extensiones permitidas
    private const EXTENSIONES = ['pdf', 'xlsx', 'xls'];

    public function __construct()
    {
        if (empty($_SESSION['usuario'])) {
            header('Location: ?url=auth/login');
            exit;
        }

        // El rol Cliente no gestiona expedientes
        if (($_SESSION['usuario']['rol'] ?? '') === 'Cliente') {
            http_response_code(403);
            exit('Acceso no autorizado.');
        }

        $this->db = Database::getConnection();
    }

    /**
     * Carpeta privada (fuera de public/) donde se guardan los PDF.
     */
    private function carpeta(): string
    {
        return __DIR__ . '/../uploads/documentos';
    }

    /**
     * Listado de pacientes activos con su cantidad de PDF.
     */
    public function index(): void
    {
        $q = trim($_GET['q'] ?? '');

        $sql = "SELECT p.id_paciente, p.codigo_expediente, p.nombres, p.apellidos,
                       COUNT(d.id_documento) AS total_docs
                FROM pacientes p
                LEFT JOIN paciente_documentos d ON d.id_paciente = p.id_paciente
                WHERE p.estado = 'activo'";
        $params = [];

        if ($q !== '') {
            $sql .= " AND (p.codigo_expediente LIKE :q1 OR CONCAT(p.nombres, ' ', p.apellidos) LIKE :q2)";
            $params[':q1'] = '%' . $q . '%';
            $params[':q2'] = '%' . $q . '%';
        }

        $sql .= " GROUP BY p.id_paciente, p.codigo_expediente, p.nombres, p.apellidos
                  ORDER BY p.id_paciente";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $pacientes = $stmt->fetchAll();

        require __DIR__ . '/../views/documentos/index.php';
    }

    /**
     * Documentos y gráficas de un paciente.
     */
    public function paciente(int $id): void
    {
        $paciente = $this->obtenerPaciente($id);

        $stmt = $this->db->prepare("
            SELECT d.id_documento, d.nombre_archivo, d.tamano_bytes, d.descripcion, d.creado_en,
                   CONCAT(u.nombre, ' ', u.apellido) AS subido_por
            FROM paciente_documentos d
            INNER JOIN usuarios u ON u.id_usuario = d.id_usuario_subio
            WHERE d.id_paciente = :id
            ORDER BY d.creado_en DESC, d.id_documento DESC
        ");
        $stmt->execute([':id' => $id]);
        $documentos = $stmt->fetchAll();

        // --- Datos para las gráficas (solo si hay PDF) ---
        $docsPorMes = [];
        $citasPorEstado = [];
        $citasPorServicio = [];
        $citasPorMes = [];

        if (!empty($documentos)) {
            $stmt = $this->db->prepare("
                SELECT DATE_FORMAT(creado_en, '%Y-%m') AS mes, COUNT(*) AS total
                FROM paciente_documentos
                WHERE id_paciente = :id
                  AND creado_en >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
                GROUP BY mes
                ORDER BY mes
            ");
            $stmt->execute([':id' => $id]);
            $docsPorMes = $stmt->fetchAll();

            $stmt = $this->db->prepare("
                SELECT DATE_FORMAT(fecha_hora_inicio, '%Y-%m') AS mes, COUNT(*) AS total
                FROM citas
                WHERE id_paciente = :id
                  AND estado != 'Cancelada'
                  AND fecha_hora_inicio >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
                GROUP BY mes
                ORDER BY mes
            ");
            $stmt->execute([':id' => $id]);
            $citasPorMes = $stmt->fetchAll();

            $stmt = $this->db->prepare("
                SELECT estado, COUNT(*) AS total
                FROM citas
                WHERE id_paciente = :id
                GROUP BY estado
            ");
            $stmt->execute([':id' => $id]);
            $citasPorEstado = $stmt->fetchAll();

            $stmt = $this->db->prepare("
                SELECT s.nombre, COUNT(*) AS total
                FROM citas c
                INNER JOIN servicios s ON s.id_servicio = c.id_servicio
                WHERE c.id_paciente = :id AND c.estado != 'Cancelada'
                GROUP BY s.id_servicio, s.nombre
                ORDER BY total DESC
                LIMIT 5
            ");
            $stmt->execute([':id' => $id]);
            $citasPorServicio = $stmt->fetchAll();
        }

        $mensaje = $_SESSION['flash_doc']['mensaje'] ?? null;
        $error = $_SESSION['flash_doc']['error'] ?? null;
        unset($_SESSION['flash_doc']);

        $tamanoMaximoMb = self::TAMANO_MAXIMO / 1024 / 1024;
        $puedeEliminar = in_array($_SESSION['usuario']['rol'] ?? '', ['Administrador', 'Recepcionista'], true);

        require __DIR__ . '/../views/documentos/paciente.php';
    }

    /**
     * Recibe y guarda un PDF (POST).
     */
    public function subir(int $id): void
    {
        $this->obtenerPaciente($id);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        $archivo = $_FILES['archivo'] ?? null;

        if (!$archivo || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
            $this->volver($id, null, 'Selecciona un archivo PDF o Excel.');
        }

        if ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE) {
            $this->volver($id, null, 'El archivo supera el tamaño permitido (2 MB).');
        }

        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            $this->volver($id, null, 'No se pudo recibir el archivo. Intenta de nuevo.');
        }

        if ($archivo['size'] > self::TAMANO_MAXIMO) {
            $this->volver($id, null, 'El archivo supera el tamaño permitido (2 MB).');
        }

        // Validar que el archivo sea realmente un PDF o un Excel
        $nombreOriginal = basename($archivo['name']);
        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

        if (!in_array($extension, self::EXTENSIONES, true) || !$this->contenidoValido($archivo['tmp_name'], $extension)) {
            $this->volver($id, null, 'Solo se permiten archivos PDF o Excel (.xlsx, .xls) válidos.');
        }

        // Crear carpeta privada si no existe
        $carpeta = $this->carpeta();
        if (!is_dir($carpeta) && !@mkdir($carpeta, 0775, true)) {
            $this->volver($id, null, 'No se pudo crear la carpeta de almacenamiento.');
        }

        // Nombre aleatorio en disco (el original solo se guarda en la BD)
        $nombreDisco = bin2hex(random_bytes(16)) . '.' . $extension;

        if (!move_uploaded_file($archivo['tmp_name'], $carpeta . '/' . $nombreDisco)) {
            $this->volver($id, null, 'No se pudo guardar el archivo en el servidor.');
        }

        $descripcion = trim($_POST['descripcion'] ?? '');
        $descripcion = mb_substr($descripcion, 0, 255);

        $stmt = $this->db->prepare("
            INSERT INTO paciente_documentos
                (id_paciente, id_usuario_subio, nombre_archivo, ruta_archivo, tamano_bytes, descripcion)
            VALUES (:p, :u, :nombre, :ruta, :tam, :desc)
        ");
        $stmt->execute([
            ':p'      => $id,
            ':u'      => (int) $_SESSION['usuario']['id_usuario'],
            ':nombre' => mb_substr($nombreOriginal, 0, 255),
            ':ruta'   => $nombreDisco,
            ':tam'    => (int) $archivo['size'],
            ':desc'   => $descripcion !== '' ? $descripcion : null,
        ]);

        $this->volver($id, 'Archivo subido correctamente.', null);
    }

    /**
     * Muestra (PDF) o descarga (Excel) un archivo. ?d=1 fuerza la descarga.
     */
    public function ver(int $idDocumento): void
    {
        $doc = $this->obtenerDocumento($idDocumento);
        $ruta = $this->carpeta() . '/' . $doc['ruta_archivo'];

        if (!is_file($ruta)) {
            http_response_code(404);
            exit('El archivo ya no existe en el servidor.');
        }

        $extension = strtolower(pathinfo($doc['ruta_archivo'], PATHINFO_EXTENSION));
        $tipos = [
            'pdf'  => 'application/pdf',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls'  => 'application/vnd.ms-excel',
        ];

        // Solo el PDF se abre en el navegador; Excel siempre se descarga
        $disposicion = ($extension === 'pdf' && !isset($_GET['d'])) ? 'inline' : 'attachment';
        $nombre = str_replace(['"', "\r", "\n"], '', $doc['nombre_archivo']);

        header('Content-Type: ' . ($tipos[$extension] ?? 'application/octet-stream'));
        header('Content-Length: ' . filesize($ruta));
        header('Content-Disposition: ' . $disposicion . '; filename="' . $nombre . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($ruta);
        exit;
    }

    /**
     * Elimina un PDF (POST, solo Administrador y Recepcionista).
     */
    public function eliminar(int $idDocumento): void
    {
        if (!in_array($_SESSION['usuario']['rol'] ?? '', ['Administrador', 'Recepcionista'], true)) {
            http_response_code(403);
            exit('Acceso no autorizado.');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        $doc = $this->obtenerDocumento($idDocumento);

        $ruta = $this->carpeta() . '/' . $doc['ruta_archivo'];
        if (is_file($ruta)) {
            @unlink($ruta);
        }

        $stmt = $this->db->prepare("DELETE FROM paciente_documentos WHERE id_documento = :id");
        $stmt->execute([':id' => $idDocumento]);

        $this->volver((int) $doc['id_paciente'], 'Archivo eliminado.', null);
    }

    // ---------------------------------------------------------------

    /**
     * Comprueba que el contenido real del archivo corresponda a su extensión.
     */
    private function contenidoValido(string $ruta, string $extension): bool
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($ruta);
        $cabecera = (string) file_get_contents($ruta, false, null, 0, 8);

        if ($extension === 'pdf') {
            return $mime === 'application/pdf' && str_starts_with($cabecera, '%PDF-');
        }

        if ($extension === 'xlsx') {
            // .xlsx es un ZIP que contiene la carpeta xl/
            $mimesOk = [
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/zip',
                'application/x-zip-compressed',
                'application/octet-stream',
            ];
            return in_array($mime, $mimesOk, true)
                && str_starts_with($cabecera, "PK\x03\x04")
                && str_contains((string) file_get_contents($ruta), 'xl/');
        }

        if ($extension === 'xls') {
            // .xls usa el formato binario OLE2
            $mimesOk = [
                'application/vnd.ms-excel',
                'application/x-ole-storage',
                'application/CDFV2',
                'application/octet-stream',
            ];
            return in_array($mime, $mimesOk, true)
                && str_starts_with($cabecera, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1");
        }

        return false;
    }

    private function obtenerPaciente(int $id): array
    {
        $stmt = $this->db->prepare("SELECT * FROM pacientes WHERE id_paciente = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $paciente = $stmt->fetch();

        if (!$paciente) {
            http_response_code(404);
            exit('Paciente no existe');
        }

        return $paciente;
    }

    private function obtenerDocumento(int $id): array
    {
        $stmt = $this->db->prepare("SELECT * FROM paciente_documentos WHERE id_documento = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $doc = $stmt->fetch();

        if (!$doc) {
            http_response_code(404);
            exit('Documento no existe');
        }

        return $doc;
    }

    private function volver(int $idPaciente, ?string $mensaje, ?string $error): void
    {
        $_SESSION['flash_doc'] = ['mensaje' => $mensaje, 'error' => $error];
        header('Location: ?url=documentos/paciente/' . $idPaciente);
        exit;
    }
}

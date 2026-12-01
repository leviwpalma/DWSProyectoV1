<?php
$esAdministrativo = in_array($_SESSION['usuario']['rol'] ?? '', ['Administrador', 'Recepcionista'], true);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pacientes - UnionDental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="css/app.css">
    <style>
        .acciones {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            white-space: nowrap;
        }
        .acciones a {
            text-decoration: none;
            font-size: 16px;
        }
        .acciones .ver { color: #0284c7; }
        .acciones .editar { color: #d97706; }
        .acciones .eliminar { color: #dc2626; }
    </style>
</head>
<body>
<div class="app">

    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main">
        <div class="header">
            <div>
                <h1><?= $esAdministrativo ? 'Lista de Pacientes' : 'Mis Pacientes Asignados' ?></h1>
                <p><?= $esAdministrativo ? 'Gestión de expedientes y datos personales' : 'Expedientes clínicos de pacientes con citas bajo su atención' ?></p>
            </div>
            <?php if ($esAdministrativo): ?>
                <a href="?url=pacientes/create" class="btn btn-primary">+ Nuevo paciente</a>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-bottom: 24px; padding: 18px 22px;">
            <label for="search">Busca pacientes por nombre, teléfono o documento</label>
            <input
                type="text"
                id="search"
                placeholder="Ingresa nombre, teléfono, documento o N° de expediente..."
                value="<?= htmlspecialchars($_GET['q'] ?? '') ?>"
            >
        </div>

        <div class="panel">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nombres</th>
                            <th>Apellidos</th>
                            <th>N° Expediente</th>
                            <th>Documento</th>
                            <th>Fecha de Nacimiento</th>
                            <th>Teléfono</th>
                            <th>Correo</th>
                            <th style="text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="pacientes-table">
                        <?php if (empty($pacientes)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: #64748b; padding: 30px;">
                                    No se encuentran pacientes registrados.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pacientes as $p): ?>
                                <tr>
                                    <td><?= htmlspecialchars($p['nombres']) ?></td>
                                    <td><?= htmlspecialchars($p['apellidos']) ?></td>
                                    <td><strong><?= htmlspecialchars($p['codigo_expediente']) ?></strong></td>
                                    <td><?= htmlspecialchars($p['documento_identidad'] ?? '—') ?></td>
                                    <td>
                                        <?= !empty($p['fecha_nacimiento']) ? htmlspecialchars(date('d/m/Y', strtotime($p['fecha_nacimiento']))) : '—' ?>
                                    </td>
                                    <td><?= htmlspecialchars($p['telefono']) ?></td>
                                    <td><?= htmlspecialchars($p['email'] ?? '—') ?></td>
                                    <td>
                                        <div class="acciones">
                                            <a href="?url=pacientes/show/<?= (int) $p['id_paciente'] ?>" class="ver" title="Ver Expediente"><i class="bi bi-eye"></i></a>
                                            <?php if ($esAdministrativo): ?>
                                                <a href="?url=pacientes/edit/<?= (int) $p['id_paciente'] ?>" class="editar" title="Editar"><i class="bi bi-pencil"></i></a>
                                                <a href="?url=pacientes/eliminar/<?= (int) $p['id_paciente'] ?>" class="eliminar" title="Eliminar"><i class="bi bi-trash"></i></a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
document.getElementById('search').addEventListener('input', function () {
    const filtro = this.value.toLowerCase().trim();
    const filas = document.querySelectorAll('#pacientes-table tr');
    filas.forEach(fila => {
        if (fila.cells.length > 1) {
            const texto = fila.textContent.toLowerCase();
            fila.style.display = texto.includes(filtro) ? '' : 'none';
        }
    });
});
</script>
</body>
</html>
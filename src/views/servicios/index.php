<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo de Servicios - UnionDental</title>
    <link rel="stylesheet" href="css/app.css">
    <style>
        .acciones {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            white-space: nowrap;
        }
    </style>
</head>
<body>
<div class="app">

    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main">
        <div class="header">
            <div>
                <h1>Catálogo de Servicios</h1>
                <p>Administra los procedimientos, duración y precios de referencia.</p>
            </div>
            <a href="?url=servicio/crear" class="btn btn-primary">+ Nuevo servicio</a>
        </div>

        <div class="panel">
            <?php if (empty($servicios)): ?>
                <div style="padding: 35px; text-align: center; color: #64748b; font-size: 14px;">
                    No hay servicios registrados.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Servicio</th>
                                <th>Categoría</th>
                                <th>Duración</th>
                                <th>Precio</th>
                                <th>Estado</th>
                                <th style="text-align: right;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($servicios as $servicio): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($servicio['nombre']) ?></strong></td>
                                    <td><?= htmlspecialchars($servicio['categoria']) ?></td>
                                    <td><?= (int) $servicio['duracion_minutos'] ?> min</td>
                                    <td>$<?= number_format((float) $servicio['precio_ref'], 2) ?></td>
                                    <td>
                                        <span class="badge <?= $servicio['estado'] === 'activo' ? 'badge-success' : 'badge-danger' ?>">
                                            <?= ucfirst(htmlspecialchars($servicio['estado'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="acciones">
                                            <a href="?url=servicio/editar/<?= (int) $servicio['id_servicio'] ?>" class="btn btn-sm btn-secondary">
                                                Editar
                                            </a>
                                            <?php if ($servicio['estado'] === 'activo'): ?>
                                                <a href="?url=servicio/desactivar/<?= (int) $servicio['id_servicio'] ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirm('¿Deseas desactivar este servicio?')">
                                                    Desactivar
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>
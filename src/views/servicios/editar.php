<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Servicio - UnionDental</title>
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<div class="app">

    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main">
        <div class="header">
            <div>
                <h1>Editar Servicio</h1>
                <p>Actualiza los parámetros del procedimiento dental.</p>
            </div>
        </div>

        <div class="card card-form">
            <?php if (!empty($errores)): ?>
                <div class="alert alert-error">
                    <ul style="margin: 0; padding-left: 20px;">
                        <?php foreach ($errores as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="?url=servicio/actualizar/<?= (int) $servicio['id_servicio'] ?>">
                <div class="form-group">
                    <label for="nombre">Nombre del servicio</label>
                    <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($servicio['nombre']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_categoria">Categoría</label>
                    <select id="id_categoria" name="id_categoria" required>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?= (int) $categoria['id_categoria'] ?>"
                                <?= ((int) $servicio['id_categoria'] === (int) $categoria['id_categoria']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($categoria['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" rows="4"><?= htmlspecialchars($servicio['descripcion'] ?? '') ?></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="duracion_minutos">Duración (minutos)</label>
                        <input type="number" id="duracion_minutos" name="duracion_minutos" min="1" value="<?= (int) $servicio['duracion_minutos'] ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="precio_ref">Precio de referencia ($)</label>
                        <input type="number" id="precio_ref" name="precio_ref" min="0" step="0.01" value="<?= htmlspecialchars($servicio['precio_ref']) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="estado">Estado</label>
                    <select id="estado" name="estado" required>
                        <option value="activo" <?= $servicio['estado'] === 'activo' ? 'selected' : '' ?>>Activo</option>
                        <option value="inactivo" <?= $servicio['estado'] === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>

                <div class="form-actions">
                    <a href="?url=servicio/index" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </div>
            </form>
        </div>
    </main>
</div>
</body>
</html>
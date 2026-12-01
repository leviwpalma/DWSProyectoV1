<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Servicio - UnionDental</title>
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<div class="app">

    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main">
        <div class="header">
            <div>
                <h1>Nuevo Servicio</h1>
                <p>Registra un nuevo procedimiento dentro del catálogo dental.</p>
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

            <form method="POST" action="?url=servicio/guardar">
                <div class="form-group">
                    <label for="nombre">Nombre del servicio</label>
                    <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_categoria">Categoría</label>
                    <select id="id_categoria" name="id_categoria" required>
                        <option value="">Seleccione una categoría</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?= (int) $categoria['id_categoria'] ?>"
                                <?= ((int) ($_POST['id_categoria'] ?? 0) === (int) $categoria['id_categoria']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($categoria['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" rows="4"><?= htmlspecialchars($_POST['descripcion'] ?? '') ?></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="duracion_minutos">Duración (minutos)</label>
                        <input type="number" id="duracion_minutos" name="duracion_minutos" min="1" value="<?= htmlspecialchars($_POST['duracion_minutos'] ?? '30') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="precio_ref">Precio de referencia ($)</label>
                        <input type="number" id="precio_ref" name="precio_ref" min="0" step="0.01" value="<?= htmlspecialchars($_POST['precio_ref'] ?? '0.00') ?>" required>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="?url=servicio/index" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar servicio</button>
                </div>
            </form>
        </div>
    </main>
</div>
</body>
</html>
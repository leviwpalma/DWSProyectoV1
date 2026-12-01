<?php
$editando = isset($paciente) && $paciente !== null && !isset($eliminando);
$eliminando = isset($eliminando) && $eliminando === true;
$title = ($eliminando ? 'Eliminar' : ($editando ? 'Editar' : 'Nuevo')) . ' paciente - UnionDental';
$action = $editando
    ? '?url=pacientes/edit/' . (int) $paciente['id_paciente']
    : '?url=pacientes/create';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<div class="app">

    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main">
        <div class="header">
            <div>
                <h1><?= $eliminando ? 'Eliminar paciente' : ($editando ? 'Editar paciente' : 'Nuevo paciente') ?></h1>
                <p>Complete o verifique la ficha de datos generales del paciente</p>
            </div>
            <a href="?url=pacientes/index" class="btn btn-secondary">Volver a Pacientes</a>
        </div>

        <div class="card card-form">
            <?php if (!empty($errores)): ?>
                <div class="alert alert-error">
                    <strong>Corrige los siguientes errores:</strong>
                    <ul style="margin: 8px 0 0; padding-left: 20px;">
                        <?php foreach ($errores as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= htmlspecialchars($action) ?>">
                <div class="grid-2">
                    <div class="form-group">
                        <label for="nombres">Nombres *</label>
                        <input type="text" id="nombres" name="nombres" required maxlength="100"
                               pattern="[A-Za-zÁÉÍÓÚáéíóúÑñÜü\s]+"
                               placeholder="Ingrese los nombres del paciente"
                               value="<?= htmlspecialchars($paciente['nombres'] ?? '') ?>"
                               <?= $eliminando ? 'readonly' : '' ?>>
                    </div>

                    <div class="form-group">
                        <label for="apellidos">Apellidos *</label>
                        <input type="text" id="apellidos" name="apellidos" required maxlength="100"
                               pattern="[A-Za-zÁÉÍÓÚáéíóúÑñÜü\s]+"
                               placeholder="Ingrese los apellidos del paciente"
                               value="<?= htmlspecialchars($paciente['apellidos'] ?? '') ?>"
                               <?= $eliminando ? 'readonly' : '' ?>>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="documento_identidad">Documento de identidad (DUI / Pasaporte) *</label>
                        <input type="text" id="documento_identidad" name="documento_identidad" required maxlength="12"
                               pattern="(\d{8}-?\d|[A-Z]{1,3}\d{6,9})"
                               title="DUI: 00000000-0 (con o sin guion) o Pasaporte: A1234567"
                               placeholder="Ej. 05481920-4 o A1234567"
                               value="<?= htmlspecialchars($paciente['documento_identidad'] ?? '') ?>"
                               <?= $eliminando ? 'readonly' : '' ?>>
                    </div>

                    <div class="form-group">
                        <label for="fecha_nacimiento">Fecha de nacimiento *</label>
                        <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" required max="<?= date('Y-m-d') ?>"
                               value="<?= htmlspecialchars($paciente['fecha_nacimiento'] ?? '') ?>"
                               <?= $eliminando ? 'readonly' : '' ?>>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="genero">Género *</label>
                        <select id="genero" name="genero" required <?= $eliminando ? 'disabled' : '' ?>>
                            <option value="">Seleccionar</option>
                            <option value="M" <?= ($paciente['genero'] ?? '') === 'M' ? 'selected' : '' ?>>Masculino</option>
                            <option value="F" <?= ($paciente['genero'] ?? '') === 'F' ? 'selected' : '' ?>>Femenino</option>
                            <option value="Otro" <?= ($paciente['genero'] ?? '') === 'Otro' ? 'selected' : '' ?>>Otro</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="telefono">Teléfono (0000-0000) *</label>
                        <input type="text" id="telefono" name="telefono" required maxlength="9"
                               pattern="\d{4}-\d{4}"
                               placeholder="0000-0000"
                               value="<?= htmlspecialchars($paciente['telefono'] ?? '') ?>"
                               <?= $eliminando ? 'readonly' : '' ?>>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="email">Correo electrónico *</label>
                        <input type="email" id="email" name="email" required maxlength="150"
                               placeholder="paciente@correo.com"
                               value="<?= htmlspecialchars($paciente['email'] ?? '') ?>"
                               <?= $eliminando ? 'readonly' : '' ?>>
                    </div>

                    <div class="form-group">
                        <label for="direccion">Dirección</label>
                        <input type="text" id="direccion" name="direccion" maxlength="255"
                               placeholder="Ingrese la dirección del paciente"
                               value="<?= htmlspecialchars($paciente['direccion'] ?? '') ?>"
                               <?= $eliminando ? 'readonly' : '' ?>>
                    </div>
                </div>

                <div class="form-group">
                    <label for="antecedentes_medicos">Antecedentes médicos / Alergias</label>
                    <textarea id="antecedentes_medicos" name="antecedentes_medicos" rows="3" maxlength="1000"
                              placeholder="Ingrese alergias, medicamentos o antecedentes relevantes"
                              <?= $eliminando ? 'readonly' : '' ?>><?= htmlspecialchars($paciente['antecedentes_medicos'] ?? '') ?></textarea>
                </div>

                <div class="form-actions">
                    <a href="?url=pacientes/index" class="btn btn-secondary">Cancelar</a>
                    <?php if ($eliminando): ?>
                        <button type="button" class="btn btn-danger" onclick="document.getElementById('modalConfirmarEliminar').style.display = 'flex'">
                            Eliminar paciente
                        </button>
                    <?php else: ?>
                        <button type="submit" class="btn btn-primary">
                            <?= $editando ? 'Guardar cambios' : 'Agregar paciente' ?>
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </main>
</div>

<?php if ($eliminando): ?>
    <div class="modal-backdrop" id="modalConfirmarEliminar" style="display: flex;">
        <div class="modal-card" style="max-width: 420px; text-align: center;">
            <h3>Eliminar paciente</h3>
            <p style="color: #64748b; font-size: 14px; margin-bottom: 22px;">
                ¿Estás seguro de que deseas inactivar el expediente de <strong><?= htmlspecialchars(($paciente['nombres'] ?? '') . ' ' . ($paciente['apellidos'] ?? '')) ?></strong>?
            </p>
            <div class="form-actions" style="justify-content: center;">
                <a href="?url=pacientes/index" class="btn btn-secondary">Regresar</a>
                <form method="POST" action="?url=pacientes/desactivar/<?= (int) $paciente['id_paciente'] ?>" style="margin: 0;">
                    <button type="submit" class="btn btn-danger">Sí, eliminar</button>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>
</body>
</html>
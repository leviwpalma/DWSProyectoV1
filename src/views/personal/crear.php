<?php
$rolSeleccionado = (int) ($_POST['id_rol'] ?? 3);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Personal - UnionDental</title>
    <link rel="stylesheet" href="css/app.css">
    <style>
        .seguridad-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            padding: 16px;
            border-radius: 8px;
            margin-top: 12px;
        }
        .seguridad-box h4 {
            margin: 0 0 4px;
            color: #1e40af;
            font-size: 14px;
        }
        .seguridad-box p {
            margin: 0 0 10px;
            color: #3b82f6;
            font-size: 13px;
        }
    </style>
</head>
<body>
<div class="app">

    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main">
        <div class="header">
            <div>
                <h1>Registrar Nuevo Personal</h1>
                <p>Cree la cuenta de acceso y perfil operativo para doctores o recepcionistas</p>
            </div>
        </div>

        <div class="card card-form">
            <?php if (!empty($errores)): ?>
                <div class="alert alert-error">
                    <ul style="margin: 0; padding-left: 20px;">
                        <?php foreach ($errores as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="?url=personal/guardar">
                <div class="form-group">
                    <label for="id_rol">Rol en la Clínica</label>
                    <select id="id_rol" name="id_rol" required onchange="actualizarCamposRol()">
                        <option value="3" <?= $rolSeleccionado === 3 ? 'selected' : '' ?>>Doctor / Especialista</option>
                        <option value="2" <?= $rolSeleccionado === 2 ? 'selected' : '' ?>>Recepcionista / Atención al Paciente</option>
                    </select>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="nombre">Nombres</label>
                        <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="apellido">Apellidos</label>
                        <input type="text" id="apellido" name="apellido" value="<?= htmlspecialchars($_POST['apellido'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="grid-2" id="bloqueDoctor">
                    <div class="form-group">
                        <label for="especialidad">Especialidad Odontológica</label>
                        <select id="especialidad" name="especialidad">
                            <option value="">Seleccione una especialidad</option>
                            <option value="Odontología General" <?= (($_POST['especialidad'] ?? '') === 'Odontología General') ? 'selected' : '' ?>>Odontología General</option>
                            <option value="Ortodoncia" <?= (($_POST['especialidad'] ?? '') === 'Ortodoncia') ? 'selected' : '' ?>>Ortodoncia</option>
                            <option value="Endodoncia" <?= (($_POST['especialidad'] ?? '') === 'Endodoncia') ? 'selected' : '' ?>>Endodoncia</option>
                            <option value="Periodoncia" <?= (($_POST['especialidad'] ?? '') === 'Periodoncia') ? 'selected' : '' ?>>Periodoncia</option>
                            <option value="Cirugía Maxilofacial" <?= (($_POST['especialidad'] ?? '') === 'Cirugía Maxilofacial') ? 'selected' : '' ?>>Cirugía Maxilofacial</option>
                            <option value="Odontopediatría" <?= (($_POST['especialidad'] ?? '') === 'Odontopediatría') ? 'selected' : '' ?>>Odontopediatría</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="numero_junta">N° de Junta de Vigilancia</label>
                        <input type="text" id="numero_junta" name="numero_junta" placeholder="Ej. JVPO-1234" value="<?= htmlspecialchars($_POST['numero_junta'] ?? '') ?>">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="email">Correo Institucional (Acceso)</label>
                        <input type="email" id="email" name="email" placeholder="usuario@uniondental.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    </div>
                    <div class="form-group" id="bloqueTelefono">
                        <label for="telefono">Teléfono</label>
                        <input type="text" id="telefono" name="telefono" placeholder="0000-0000" value="<?= htmlspecialchars($_POST['telefono'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Contraseña inicial de acceso</label>
                    <input type="password" id="password" name="password" minlength="6" placeholder="Mínimo 6 caracteres" required>
                </div>

                <div class="seguridad-box">
                    <h4>Autorización Requerida</h4>
                    <p>Confirme su contraseña de Administrador para autorizar el registro:</p>
                    <div class="form-group" style="margin-bottom: 0;">
                        <input type="password" name="admin_password" placeholder="Tu contraseña de Administrador" required autocomplete="current-password">
                    </div>
                </div>

                <div class="form-actions">
                    <a href="?url=personal/index" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar Registro</button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
function actualizarCamposRol() {
    const rol = document.getElementById('id_rol').value;
    const bloqueDoctor = document.getElementById('bloqueDoctor');
    const bloqueTelefono = document.getElementById('bloqueTelefono');
    const especialidad = document.getElementById('especialidad');

    if (rol === '3') {
        bloqueDoctor.style.display = 'grid';
        bloqueTelefono.style.display = 'block';
        especialidad.required = true;
    } else {
        bloqueDoctor.style.display = 'none';
        bloqueTelefono.style.display = 'none';
        especialidad.required = false;
    }
}

document.addEventListener('DOMContentLoaded', actualizarCamposRol);
</script>
</body>
</html>
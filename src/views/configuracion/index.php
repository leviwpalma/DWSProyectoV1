<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración - UnionDental</title>
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<div class="app">

    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main">
        <div class="header">
            <div>
                <h1>Configuración del Sistema</h1>
                <p>Ajustes de seguridad de cuenta e información institucional de la clínica</p>
            </div>
            <a href="?url=home/index" class="btn btn-secondary">Volver al Inicio</a>
        </div>

        <?php if ($error === 'campos_vacios'): ?>
            <div class="alert alert-error">Complete todos los campos solicitados.</div>
        <?php elseif ($error === 'password_no_coincide'): ?>
            <div class="alert alert-error">La nueva contraseña y su confirmación no coinciden.</div>
        <?php elseif ($error === 'password_corta'): ?>
            <div class="alert alert-error">La nueva contraseña debe tener al menos 6 caracteres.</div>
        <?php elseif ($error === 'password_actual_invalida'): ?>
            <div class="alert alert-error">La contraseña actual ingresada es incorrecta.</div>
        <?php elseif ($exito === 'password_actualizada'): ?>
            <div class="alert alert-success">Su contraseña ha sido actualizada correctamente.</div>
        <?php elseif ($exito === 'clinica_actualizada'): ?>
            <div class="alert alert-success">Los datos institucionales de la clínica fueron actualizados.</div>
        <?php endif; ?>

        <div class="tabs">
            <a href="?url=configuracion/index&tab=perfil" class="tab-btn <?= $tab === 'perfil' ? 'active' : '' ?>">Mi Perfil y Seguridad</a>
            <?php if ($esAdmin): ?>
                <a href="?url=configuracion/index&tab=clinica" class="tab-btn <?= $tab === 'clinica' ? 'active' : '' ?>">Datos de la Clínica</a>
            <?php endif; ?>
        </div>

        <?php if ($tab === 'perfil'): ?>
            <div class="card card-form">
                <h3 style="margin-top: 0;">Actualizar Contraseña</h3>
                <p style="color: #64748b; font-size: 13px; margin-bottom: 20px;">
                    Usuario actual: <strong><?= htmlspecialchars($_SESSION['usuario']['email']) ?></strong> (<?= htmlspecialchars($_SESSION['usuario']['rol']) ?>)
                </p>
                <form method="POST" action="?url=configuracion/cambiarPassword">
                    <div class="form-group">
                        <label for="password_actual">Contraseña Actual:</label>
                        <input type="password" name="password_actual" id="password_actual" required>
                    </div>
                    <div class="form-group">
                        <label for="password_nueva">Nueva Contraseña (mínimo 6 caracteres):</label>
                        <input type="password" name="password_nueva" id="password_nueva" minlength="6" required>
                    </div>
                    <div class="form-group">
                        <label for="password_confirm">Confirmar Nueva Contraseña:</label>
                        <input type="password" name="password_confirm" id="password_confirm" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Cambiar Contraseña</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'clinica' && $esAdmin): ?>
            <div class="card card-form">
                <h3 style="margin-top: 0;">Información de la Clínica</h3>
                <p style="color: #64748b; font-size: 13px; margin-bottom: 20px;">Estos datos se mostrarán en los encabezados de expedientes clínicos, recetas e impresiones.</p>
                <form method="POST" action="?url=configuracion/guardarClinica">
                    <div class="form-group">
                        <label for="nombre_clinica">Nombre de la Clínica:</label>
                        <input type="text" name="nombre_clinica" id="nombre_clinica" value="<?= htmlspecialchars($clinica['nombre_clinica']) ?>" required>
                    </div>
                    <div class="grid-2">
                        <div class="form-group">
                            <label for="tel_clinica">Teléfono de Contacto:</label>
                            <input type="text" name="telefono" id="tel_clinica" value="<?= htmlspecialchars($clinica['telefono'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="email_clinica">Correo de Contacto:</label>
                            <input type="email" name="email" id="email_clinica" value="<?= htmlspecialchars($clinica['email'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="dir_clinica">Dirección Física:</label>
                        <input type="text" name="direccion" id="dir_clinica" value="<?= htmlspecialchars($clinica['direccion'] ?? '') ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Guardar Datos de la Clínica</button>
                </form>
            </div>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
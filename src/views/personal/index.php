<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal de la Clínica - UnionDental</title>
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<div class="app">

    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main">
        <div class="header">
            <div>
                <h1>Personal de la Clínica</h1>
                <p>Gestión unificada de doctores, recepcionistas y credenciales de acceso</p>
            </div>
            <a href="?url=personal/crear" class="btn btn-primary">+ Nuevo Personal</a>
        </div>

        <?php if ($error === 'password_incorrecta'): ?>
            <div class="alert alert-error">Contraseña de Administrador incorrecta. No se modificó el estado del usuario.</div>
        <?php elseif ($exito === 'creado'): ?>
            <div class="alert alert-success">Miembro del personal registrado y credenciales creadas con éxito.</div>
        <?php elseif ($exito === 'actualizado'): ?>
            <div class="alert alert-success">Estado del usuario actualizado correctamente.</div>
        <?php endif; ?>

        <div class="tabs">
            <a href="?url=personal/index&rol=todos" class="tab-btn <?= $filtroRol === 'todos' ? 'active' : '' ?>">Todos</a>
            <a href="?url=personal/index&rol=doctores" class="tab-btn <?= $filtroRol === 'doctores' ? 'active' : '' ?>">Doctores</a>
            <a href="?url=personal/index&rol=recepcionistas" class="tab-btn <?= $filtroRol === 'recepcionistas' ? 'active' : '' ?>">Recepcionistas</a>
        </div>

        <div class="panel">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre Completo</th>
                            <th>Rol</th>
                            <th>Especialidad / Área</th>
                            <th>N° Junta</th>
                            <th>Teléfono</th>
                            <th>Correo</th>
                            <th>Estado</th>
                            <th style="text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($personal)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: #64748b; padding: 30px;">
                                    No hay personal registrado bajo este filtro.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($personal as $p): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($p['nombre_completo']) ?></strong></td>
                                    <td>
                                        <span class="badge <?= (int) $p['id_rol'] === 3 ? 'badge-info' : 'badge-neutral' ?>">
                                            <?= htmlspecialchars($p['rol']) ?>
                                        </span>
                                    </td>
                                    <td><?= (int) $p['id_rol'] === 3 ? htmlspecialchars($p['especialidad'] ?? '—') : 'Recepción y Agenda' ?></td>
                                    <td><?= (int) $p['id_rol'] === 3 ? htmlspecialchars($p['numero_junta'] ?? '—') : '—' ?></td>
                                    <td><?= htmlspecialchars($p['telefono'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($p['email']) ?></td>
                                    <td>
                                        <span class="badge <?= $p['estado'] === 'activo' ? 'badge-success' : 'badge-danger' ?>">
                                            <?= ucfirst(htmlspecialchars($p['estado'])) ?>
                                        </span>
                                    </td>
                                    <td style="text-align: right;">
                                        <?php if ($p['estado'] === 'activo'): ?>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-danger"
                                                onclick="abrirModalConfirmacion(<?= (int) $p['id_usuario'] ?>, 'inactivo', '<?= htmlspecialchars($p['nombre_completo'], ENT_QUOTES) ?>')">
                                                Desactivar
                                            </button>
                                        <?php else: ?>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-success"
                                                onclick="abrirModalConfirmacion(<?= (int) $p['id_usuario'] ?>, 'activo', '<?= htmlspecialchars($p['nombre_completo'], ENT_QUOTES) ?>')">
                                                Activar
                                            </button>
                                        <?php endif; ?>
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

<div class="modal-backdrop" id="modalConfirm">
    <div class="modal-card">
        <h3>Confirmar Autorización</h3>
        <p id="modalDesc" style="font-size: 13px; color: #64748b; margin-bottom: 16px;"></p>
        <form method="POST" id="formCambiarEstado" action="">
            <input type="hidden" name="estado" id="inputEstado" value="">
            <div class="form-group">
                <label for="admin_password_modal">Contraseña de Administrador:</label>
                <input type="password" id="admin_password_modal" name="admin_password" placeholder="Tu contraseña actual" required autocomplete="current-password">
            </div>
            <div class="form-actions" style="margin-top: 16px;">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary">Confirmar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalConfirmacion(idUsuario, nuevoEstado, nombre) {
    const modal = document.getElementById('modalConfirm');
    const form = document.getElementById('formCambiarEstado');
    const inputEstado = document.getElementById('inputEstado');
    const desc = document.getElementById('modalDesc');

    form.action = '?url=personal/cambiarEstado/' + idUsuario;
    inputEstado.value = nuevoEstado;
    desc.innerText = '¿Desea cambiar a estado ' + nuevoEstado + ' a ' + nombre + '? Ingrese su contraseña para confirmar:';
    modal.style.display = 'flex';
}

function cerrarModal() {
    document.getElementById('modalConfirm').style.display = 'none';
}
</script>
</body>
</html>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendario y Citas - UnionDental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="css/app.css">
    <style>
        .filtros-bar {
            background: #ffffff;
            padding: 14px 20px;
            border-radius: 12px;
            border: 1px solid #eef2f6;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }
        .filtros-tabs {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .filtros-tabs a {
            text-decoration: none;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
            background: #f8fafc;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .filtros-tabs a.active {
            background: #2563eb;
            color: #ffffff;
        }
        .pill-count {
            background: rgba(37, 99, 235, 0.14);
            color: #1d4ed8;
            padding: 1px 7px;
            border-radius: 999px;
            font-size: 11px;
        }
        .filtros-tabs a.active .pill-count {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }
        .filtro-fecha-form {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }
        .filtro-fecha-form input[type="date"] {
            width: auto;
            padding: 6px 10px;
            font-size: 13px;
        }
        .acciones {
            display: flex;
            justify-content: flex-end;
            gap: 6px;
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
                <h1>Agenda y Citas</h1>
                <p>Monitoreo diario del calendario clínico (Hoy: <?= date('d/m/Y') ?>)</p>
            </div>

            <button type="button" class="btn btn-primary" onclick="abrirModal()">
                <i class="bi bi-calendar-plus"></i>
                Agendar Cita
            </button>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">No se pudo completar la operación (<?= htmlspecialchars($error) ?>).</div>
        <?php elseif (!empty($exito)): ?>
            <div class="alert alert-success">La cita fue registrada correctamente.</div>
        <?php endif; ?>

        <?php if ($totalManana > 0 && $filtroEstado !== 'manana'): ?>
            <div class="alert alert-warning" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <span>
                    <strong>Recordatorio de agenda:</strong> Tiene <strong><?= $totalManana ?></strong> <?= $totalManana === 1 ? 'cita programada' : 'citas programadas' ?> para mañana (<?= date('d/m/Y', strtotime('+1 day')) ?>).
                </span>
                <a href="?url=citas/index&estado=manana" class="btn btn-sm btn-secondary">Ver agenda de mañana</a>
            </div>
        <?php endif; ?>

        <div class="filtros-bar">
            <div class="filtros-tabs">
                <a href="?url=citas/index&estado=hoy"
                   class="<?= ($filtroEstado === 'hoy' && empty($filtroFecha)) ? 'active' : '' ?>">
                    Hoy <span class="pill-count"><?= $totalHoy ?></span>
                </a>
                <a href="?url=citas/index&estado=manana"
                   class="<?= ($filtroEstado === 'manana' && empty($filtroFecha)) ? 'active' : '' ?>">
                    Mañana <span class="pill-count"><?= $totalManana ?></span>
                </a>
                <a href="?url=citas/index&estado=pendientes"
                   class="<?= ($filtroEstado === 'pendientes' && empty($filtroFecha)) ? 'active' : '' ?>">
                    Pendientes
                </a>
                <a href="?url=citas/index&estado=atendidas"
                   class="<?= ($filtroEstado === 'atendidas' && empty($filtroFecha)) ? 'active' : '' ?>">
                    Atendidas
                </a>
                <a href="?url=citas/index&estado=todos"
                   class="<?= ($filtroEstado === 'todos' && empty($filtroFecha)) ? 'active' : '' ?>">
                    Todas
                </a>
            </div>

            <form method="GET" action="" class="filtro-fecha-form">
                <input type="hidden" name="url" value="citas/index">
                <input type="hidden" name="estado" value="<?= htmlspecialchars($filtroEstado) ?>">
                <label for="filtro_fecha" style="margin: 0; color: #64748b;">Fecha específica:</label>
                <input type="date" id="filtro_fecha" name="fecha" value="<?= htmlspecialchars($filtroFecha) ?>" onchange="this.form.submit()">
                <?php if (!empty($filtroFecha)): ?>
                    <a href="?url=citas/index&estado=hoy" style="color: #dc2626; font-size: 12px; text-decoration: none; font-weight: 600;">
                        Volver a Hoy
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <div class="panel">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha y Hora</th>
                            <th>Paciente</th>
                            <th>Teléfono</th>
                            <th>Doctor</th>
                            <th>Procedimiento</th>
                            <th>Estado</th>
                            <th style="text-align: right;">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($citas)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #64748b; padding: 35px;">
                                No se encontraron citas para el criterio seleccionado.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                        $rolSesion   = $_SESSION['usuario']['rol'] ?? '';
                        $idMedSesion = $idMedicoSesion ?? 0;
                        ?>
                        <?php foreach ($citas as $c): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars(date('d/m/Y', strtotime($c['fecha_hora_inicio']))) ?></strong><br>
                                    <small style="color: #64748b;">
                                        <?= htmlspecialchars(date('H:i', strtotime($c['fecha_hora_inicio']))) ?> -
                                        <?= htmlspecialchars(date('H:i', strtotime($c['fecha_hora_fin']))) ?>
                                    </small>
                                </td>
                                <td><?= htmlspecialchars($c['paciente']) ?></td>
                                <td><?= htmlspecialchars($c['paciente_telefono']) ?></td>
                                <td><?= htmlspecialchars($c['medico']) ?></td>
                                <td><?= htmlspecialchars($c['servicio']) ?></td>
                                <td>
                                    <span class="badge badge-<?= strtolower($c['estado']) ?>">
                                        <?= htmlspecialchars($c['estado']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="acciones">
                                        <?php if ($c['estado'] === 'Atendida'): ?>
                                            <a href="?url=consultas/atender/<?= (int) $c['id_cita'] ?>" class="btn btn-sm btn-secondary">
                                                <i class="bi bi-eye"></i> Ver Consulta
                                            </a>
                                            <button type="button"
                                                    class="btn btn-sm btn-solid-success"
                                                    onclick="abrirVistaPrevia('?url=consultas/imprimir/<?= (int) $c['id_cita'] ?>', 'Receta e Informe Clínico - Cita #<?= (int) $c['id_cita'] ?>')">
                                                <i class="bi bi-file-earmark-pdf"></i> PDF
                                            </button>
                                        <?php else: ?>
                                            <?php if ($rolSesion === 'Doctor' && (int) $c['id_medico'] === (int) $idMedSesion): ?>
                                                <a href="?url=consultas/atender/<?= (int) $c['id_cita'] ?>" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-clipboard2-pulse"></i> Atender Cita
                                                </a>
                                            <?php else: ?>
                                                <span style="font-size: 12px; color: #94a3b8; font-style: italic;">
                                                    <?= $rolSesion === 'Doctor' ? 'No asignado' : 'Pendiente' ?>
                                                </span>
                                            <?php endif; ?>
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

<!-- Modal Agendar Nueva Cita -->
<div class="modal-backdrop" id="modalCita">
    <div class="modal-card" style="max-width: 520px;">
        <h3>Agendar Nueva Cita</h3>
        <form method="POST" action="?url=citas/agendar">
            <div class="form-group">
                <label for="id_paciente">Paciente:</label>
                <select name="id_paciente" id="id_paciente" required>
                    <option value="">Seleccione el paciente</option>
                    <?php foreach ($pacientes as $pac): ?>
                        <option value="<?= (int) $pac['id_paciente'] ?>">
                            <?= htmlspecialchars($pac['nombre_completo']) ?> (<?= htmlspecialchars($pac['codigo_expediente']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="id_medico">Médico Tratante:</label>
                <select name="id_medico" id="id_medico" required>
                    <option value="">Seleccione el médico</option>
                    <?php foreach ($medicos as $med): ?>
                        <option value="<?= (int) $med['id_medico'] ?>">
                            Dr(a). <?= htmlspecialchars($med['nombre_completo']) ?> - <?= htmlspecialchars($med['especialidad']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="id_servicio">Servicio / Procedimiento:</label>
                <select name="id_servicio" id="id_servicio" required>
                    <option value="">Seleccione el servicio</option>
                    <?php foreach ($servicios as $serv): ?>
                        <option value="<?= (int) $serv['id_servicio'] ?>">
                            <?= htmlspecialchars($serv['nombre']) ?> (<?= (int) $serv['duracion_minutos'] ?> min - $<?= number_format((float) $serv['precio_ref'], 2) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="fecha_hora">Fecha y Hora de Inicio:</label>
                <input type="datetime-local" name="fecha_hora" id="fecha_hora" required>
            </div>

            <div class="form-group">
                <label for="motivo_consulta">Motivo u observaciones:</label>
                <textarea name="motivo_consulta" id="motivo_consulta" rows="2" placeholder="Opcional..."></textarea>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg"></i> Guardar Cita
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Vista Previa PDF -->
<div class="modal-backdrop" id="modalVistaPrevia">
    <div class="modal-card" style="max-width: 920px; width: 95%; padding: 18px 22px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; gap: 12px; flex-wrap: wrap;">
            <h3 id="tituloVistaPrevia" style="margin: 0;">Vista Previa de Impresión</h3>
            <div style="display: flex; gap: 8px;">
                <button type="button" class="btn btn-sm btn-primary" onclick="imprimirIframe()">
                    <i class="bi bi-printer"></i> Imprimir / Guardar PDF
                </button>
                <button type="button" class="btn btn-sm btn-secondary" onclick="cerrarVistaPrevia()">
                    Cerrar
                </button>
            </div>
        </div>
        <iframe id="iframeVistaPrevia" src="" style="width: 100%; height: 74vh; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff;"></iframe>
    </div>
</div>

<script>
function abrirModal() {
    document.getElementById('modalCita').style.display = 'flex';
}
function cerrarModal() {
    document.getElementById('modalCita').style.display = 'none';
}
function abrirVistaPrevia(url, titulo) {
    document.getElementById('tituloVistaPrevia').innerText = titulo;
    document.getElementById('iframeVistaPrevia').src = url;
    document.getElementById('modalVistaPrevia').style.display = 'flex';
}
function cerrarVistaPrevia() {
    document.getElementById('modalVistaPrevia').style.display = 'none';
    document.getElementById('iframeVistaPrevia').src = '';
}
function imprimirIframe() {
    const iframe = document.getElementById('iframeVistaPrevia');
    if (iframe && iframe.contentWindow) {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
    }
}
</script>
</body>
</html>
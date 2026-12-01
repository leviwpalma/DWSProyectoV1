<?php
$rolSesion = $_SESSION['usuario']['rol'] ?? '';
$puedeAgendar = in_array($rolSesion, ['Administrador', 'Recepcionista'], true);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Disponibilidad de Consulta - UnionDental</title>
    <link rel="stylesheet" href="css/app.css">
    <style>
        .filtros-card {
            background: #ffffff;
            padding: 20px 24px;
            border-radius: 12px;
            border: 1px solid #eef2f6;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            margin-bottom: 24px;
            display: flex;
            gap: 18px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .form-filtro {
            flex: 1;
            min-width: 220px;
        }
        .leyenda {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 600;
            flex-wrap: wrap;
        }
        .leyenda-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .cuadro-leyenda {
            width: 16px;
            height: 16px;
            border-radius: 4px;
        }
        .bg-libre {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
        }
        .bg-ocupado {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
        }
        .timeline-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 14px;
        }
        .time-slot {
            position: relative;
            padding: 14px 16px;
            border-radius: 10px;
            transition: all 0.2s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .time-slot.libre {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }
        .time-slot.libre.agendable {
            cursor: pointer;
        }
        .time-slot.libre.agendable:hover {
            background: #d1fae5;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(5, 150, 105, 0.12);
        }
        .time-slot.ocupado {
            background: #eff6ff;
            border: 1px solid #93c5fd;
            border-left: 5px solid #2563eb;
            color: #1e40af;
            flex-direction: column;
            align-items: flex-start;
        }
        .time-slot.ocupado:hover {
            background: #dbeafe;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.15);
        }
        .hora-texto {
            font-weight: 700;
            font-size: 14px;
        }
        .estado-texto {
            font-size: 12px;
            font-weight: 600;
        }
        .acciones-cita {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-top: 12px;
            width: 100%;
        }
        .acciones-cita .btn-sm,
        .acciones-cita form button {
            width: 100%;
        }
        .tooltip-teams {
            display: none;
            position: absolute;
            bottom: calc(100% + 10px);
            left: 50%;
            transform: translateX(-50%);
            width: 250px;
            background: #1e293b;
            color: #ffffff;
            padding: 14px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
            font-size: 12px;
            line-height: 1.5;
            z-index: 100;
            pointer-events: none;
        }
        .tooltip-teams::after {
            content: '';
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            border-width: 6px;
            border-style: solid;
            border-color: #1e293b transparent transparent transparent;
        }
        .time-slot.ocupado:hover .tooltip-teams {
            display: block;
        }
        .tooltip-title {
            font-weight: 700;
            color: #93c5fd;
            margin-bottom: 4px;
            font-size: 13px;
            border-bottom: 1px solid #334155;
            padding-bottom: 4px;
        }
        .modal-encabezado {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }
        .modal-encabezado h2 {
            margin: 0;
            font-size: 18px;
            color: #0f172a;
        }
        .modal-encabezado button {
            border: none;
            background: transparent;
            font-size: 24px;
            cursor: pointer;
            color: #64748b;
        }
        .icono-confirmacion {
            width: 52px;
            height: 52px;
            margin: 0 auto 14px;
            border-radius: 50%;
            background: #fee2e2;
            color: #dc2626;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            font-weight: 700;
        }
        .toast-notificacion {
            position: fixed;
            top: 24px;
            right: 24px;
            z-index: 2000;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 20px;
            background: #ffffff;
            color: #1f2937;
            border-left: 5px solid #22c55e;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }
        .toast-icono {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: #dcfce7;
            color: #16a34a;
            font-weight: 700;
        }
        @media (max-width: 768px) {
            .filtros-card {
                flex-direction: column;
                align-items: stretch;
            }
            .form-filtro {
                min-width: 100%;
            }
        }
    </style>
</head>
<body>
<div class="app">

    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main">
        <div class="header">
            <div>
                <h1>Disponibilidad de Consulta</h1>
                <p>Jornada diaria y estado de bloques de atención por médico<?= $puedeAgendar ? ' (clic en un bloque disponible para agendar)' : '' ?></p>
            </div>
        </div>

        <form method="GET" action="" class="filtros-card">
            <input type="hidden" name="url" value="medicos/horarios">

            <div class="form-filtro">
                <label for="id_medico">Médico / Especialista:</label>
                <?php if ($rolSesion === 'Doctor'): ?>
                    <input type="hidden" name="id_medico" value="<?= (int) $idMedicoSeleccionado ?>">
                    <input type="text" value="<?= !empty($medicos[0]) ? 'Dr(a). ' . htmlspecialchars($medicos[0]['nombre_completo']) . ' - ' . htmlspecialchars($medicos[0]['especialidad']) : '' ?>" readonly>
                <?php else: ?>
                    <select name="id_medico" id="id_medico" required>
                        <?php foreach ($medicos as $m): ?>
                            <option value="<?= (int) $m['id_medico'] ?>" <?= ($idMedicoSeleccionado === (int) $m['id_medico']) ? 'selected' : '' ?>>
                                Dr(a). <?= htmlspecialchars($m['nombre_completo']) ?> - <?= htmlspecialchars($m['especialidad']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>

            <div class="form-filtro">
                <label for="fecha">Día de consulta:</label>
                <input type="date" name="fecha" id="fecha" value="<?= htmlspecialchars($fechaSeleccionada) ?>" required>
            </div>

            <button type="submit" class="btn btn-primary" style="height: 41px;">Ver Horarios</button>
        </form>

        <div class="card">
            <div class="leyenda">
                <div class="leyenda-item">
                    <span class="cuadro-leyenda bg-libre"></span>
                    Disponible<?= $puedeAgendar ? ' (Clic para agendar)' : '' ?>
                </div>
                <div class="leyenda-item">
                    <span class="cuadro-leyenda bg-ocupado"></span>
                    Ocupado (Cita Agendada)
                </div>
            </div>

            <div class="timeline-grid">
                <?php foreach ($grillaHorarios as $slot): ?>
                    <?php if ($slot['ocupado']): ?>
                        <div class="time-slot ocupado">
                            <span class="hora-texto">
                                <?= htmlspecialchars($slot['hora_inicio_str']) ?> - <?= htmlspecialchars($slot['hora_fin_str']) ?>
                            </span>
                            <span class="estado-texto">Ocupado</span>

                            <?php if ($puedeAgendar): ?>
                                <div class="acciones-cita">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-primary"
                                        onclick="abrirModalEdicion(this)"
                                        data-id="<?= (int) $slot['cita']['id_cita'] ?>"
                                        data-paciente="<?= (int) $slot['cita']['id_paciente'] ?>"
                                        data-medico="<?= (int) $slot['cita']['id_medico'] ?>"
                                        data-servicio="<?= (int) $slot['cita']['id_servicio'] ?>"
                                        data-fecha="<?= htmlspecialchars(date('Y-m-d', strtotime($slot['cita']['fecha_hora_inicio']))) ?>"
                                        data-hora="<?= htmlspecialchars(date('H:i', strtotime($slot['cita']['fecha_hora_inicio']))) ?>"
                                        data-motivo="<?= htmlspecialchars($slot['cita']['motivo_consulta'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        Editar
                                    </button>

                                    <form method="POST" action="?url=citas/cancelar" class="form-cancelar-cita">
                                        <input type="hidden" name="id_cita" value="<?= (int) $slot['cita']['id_cita'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            Cancelar cita
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>

                            <div class="tooltip-teams">
                                <div class="tooltip-title">
                                    Cita #<?= (int) $slot['cita']['id_cita'] ?> (<?= htmlspecialchars($slot['cita']['estado']) ?>)
                                </div>
                                <div><strong>Paciente:</strong> <?= htmlspecialchars($slot['cita']['paciente']) ?></div>
                                <div><strong>Procedimiento:</strong> <?= htmlspecialchars($slot['cita']['servicio']) ?></div>
                                <div><strong>Tel:</strong> <?= htmlspecialchars($slot['cita']['telefono']) ?></div>
                                <?php if (!empty($slot['cita']['motivo_consulta'])): ?>
                                    <div style="margin-top: 4px; color: #cbd5e1; font-style: italic;">
                                        "<?= htmlspecialchars($slot['cita']['motivo_consulta']) ?>"
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="time-slot libre <?= $puedeAgendar ? 'agendable' : '' ?>"
                             <?php if ($puedeAgendar): ?>
                                 onclick="abrirModalAgendarRapido(<?= (int) $idMedicoSeleccionado ?>, '<?= htmlspecialchars($fechaSeleccionada, ENT_QUOTES) ?>', '<?= htmlspecialchars($slot['hora_inicio_str'], ENT_QUOTES) ?>')"
                             <?php endif; ?>>
                            <span class="hora-texto">
                                <?= htmlspecialchars($slot['hora_inicio_str']) ?> - <?= htmlspecialchars($slot['hora_fin_str']) ?>
                            </span>
                            <span class="estado-texto"><?= $puedeAgendar ? '+ Agendar' : 'Disponible' ?></span>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<!-- Modal Agendar Rápido desde Bloque Libre -->
<?php if ($puedeAgendar): ?>
<div id="modalAgendarRapido" class="modal-backdrop">
    <div class="modal-card" style="max-width: 500px;">
        <div class="modal-encabezado">
            <h2>Agendar Cita en Bloque Libre</h2>
            <button type="button" onclick="cerrarModalAgendarRapido()">&times;</button>
        </div>

        <form method="POST" action="?url=citas/agendar">
            <div class="form-group">
                <label for="rapido_paciente">Paciente *</label>
                <select name="id_paciente" id="rapido_paciente" required>
                    <option value="">Seleccione el paciente</option>
                    <?php foreach ($pacientes as $paciente): ?>
                        <option value="<?= (int) $paciente['id_paciente'] ?>">
                            <?= htmlspecialchars($paciente['nombres'] . ' ' . $paciente['apellidos']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="rapido_medico">Médico Tratante *</label>
                <select name="id_medico" id="rapido_medico" required>
                    <?php foreach ($medicosDisponibles as $medico): ?>
                        <option value="<?= (int) $medico['id_medico'] ?>">
                            Dr(a). <?= htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']) ?> - <?= htmlspecialchars($medico['especialidad']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="rapido_servicio">Servicio / Procedimiento *</label>
                <select name="id_servicio" id="rapido_servicio" required>
                    <option value="">Seleccione el servicio</option>
                    <?php foreach ($serviciosDisponibles as $servicio): ?>
                        <option value="<?= (int) $servicio['id_servicio'] ?>">
                            <?= htmlspecialchars($servicio['nombre']) ?> (<?= (int) $servicio['duracion_minutos'] ?> min)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="rapido_fecha_hora">Fecha y Hora de Inicio *</label>
                <input type="datetime-local" name="fecha_hora" id="rapido_fecha_hora" required>
            </div>

            <div class="form-group">
                <label for="rapido_motivo">Motivo u observaciones</label>
                <textarea name="motivo_consulta" id="rapido_motivo" rows="2" placeholder="Opcional..."></textarea>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalAgendarRapido()">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Cita</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal Editar Cita -->
<div id="modalEditarCita" class="modal-backdrop">
    <div class="modal-card" style="max-width: 500px;">
        <div class="modal-encabezado">
            <h2>Editar cita</h2>
            <button type="button" onclick="cerrarModalEdicion()">&times;</button>
        </div>

        <form method="POST" action="?url=citas/actualizar" id="formEditarCita">
            <input type="hidden" name="id_cita" id="editar_id_cita">

            <div class="form-group">
                <label for="editar_paciente">Paciente</label>
                <select name="id_paciente" id="editar_paciente" required>
                    <?php foreach ($pacientes as $paciente): ?>
                        <option value="<?= (int) $paciente['id_paciente'] ?>">
                            <?= htmlspecialchars($paciente['nombres'] . ' ' . $paciente['apellidos']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="editar_medico">Médico</label>
                <select name="id_medico" id="editar_medico" required>
                    <?php foreach ($medicosDisponibles as $medico): ?>
                        <option value="<?= (int) $medico['id_medico'] ?>">
                            <?= htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="editar_servicio">Servicio</label>
                <select name="id_servicio" id="editar_servicio" required>
                    <?php foreach ($serviciosDisponibles as $servicio): ?>
                        <option value="<?= (int) $servicio['id_servicio'] ?>">
                            <?= htmlspecialchars($servicio['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="editar_fecha">Fecha</label>
                    <input type="date" name="fecha" id="editar_fecha" required>
                </div>
                <div class="form-group">
                    <label for="editar_hora">Hora de inicio</label>
                    <input type="time" name="hora" id="editar_hora" required>
                </div>
            </div>

            <div class="form-group">
                <label for="editar_motivo">Motivo de consulta</label>
                <textarea name="motivo_consulta" id="editar_motivo" rows="2"></textarea>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalEdicion()">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<div id="modalConfirmarCancelacion" class="modal-backdrop">
    <div class="modal-card" style="max-width: 400px; text-align: center;">
        <div class="icono-confirmacion">!</div>
        <h3>¿Cancelar esta cita?</h3>
        <p style="color: #64748b; font-size: 14px; margin-bottom: 22px;">
            Esta acción cambiará su estado a Cancelada y liberará el bloque horario.
        </p>
        <div class="form-actions" style="justify-content: center;">
            <button type="button" class="btn btn-secondary" onclick="cerrarConfirmacionCancelacion()">Volver</button>
            <button type="button" class="btn btn-danger" onclick="enviarCancelacion()">Sí, cancelar</button>
        </div>
    </div>
</div>

<script>
function abrirModalAgendarRapido(idMedico, fecha, hora) {
    const modal = document.getElementById('modalAgendarRapido');
    if (!modal) return;
    document.getElementById('rapido_medico').value = idMedico;
    document.getElementById('rapido_fecha_hora').value = fecha + 'T' + hora;
    modal.style.display = 'flex';
}

function cerrarModalAgendarRapido() {
    const modal = document.getElementById('modalAgendarRapido');
    if (modal) modal.style.display = 'none';
}

function abrirModalEdicion(boton) {
    const datos = boton.dataset;
    document.getElementById('editar_id_cita').value = datos.id;
    document.getElementById('editar_paciente').value = datos.paciente;
    document.getElementById('editar_medico').value = datos.medico;
    document.getElementById('editar_servicio').value = datos.servicio;
    document.getElementById('editar_fecha').value = datos.fecha;
    document.getElementById('editar_hora').value = datos.hora;
    document.getElementById('editar_motivo').value = datos.motivo;
    document.getElementById('modalEditarCita').style.display = 'flex';
}

function cerrarModalEdicion() {
    document.getElementById('modalEditarCita').style.display = 'none';
}

document.getElementById('modalEditarCita').addEventListener('click', function (event) {
    if (event.target === this) {
        cerrarModalEdicion();
    }
});

let formularioCancelacionActual = null;
document.querySelectorAll('.form-cancelar-cita').forEach(formulario => {
    formulario.addEventListener('submit', function (event) {
        event.preventDefault();
        formularioCancelacionActual = this;
        document.getElementById('modalConfirmarCancelacion').style.display = 'flex';
    });
});

function cerrarConfirmacionCancelacion() {
    document.getElementById('modalConfirmarCancelacion').style.display = 'none';
    formularioCancelacionActual = null;
}

function enviarCancelacion() {
    if (formularioCancelacionActual) {
        formularioCancelacionActual.submit();
    }
}

const toast = document.getElementById('toast');
if (toast) {
    setTimeout(() => {
        toast.style.transition = 'opacity 0.4s ease';
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 400);
    }, 3000);
}
</script>

<?php if (!empty($_SESSION['mensaje_toast'])): ?>
    <div id="toast" class="toast-notificacion">
        <span class="toast-icono">OK</span>
        <span><?= htmlspecialchars($_SESSION['mensaje_toast']['texto'], ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <?php unset($_SESSION['mensaje_toast']); ?>
<?php endif; ?>

</body>
</html>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Disponibilidad de Consulta - UnionDental</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f7fb;
            color: #1f2937;
        }

        .app {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR - mismo formato del resto del sistema */
        .sidebar {
            width: 230px;
            background: #ffffff;
            border-right: 1px solid #e5e7eb;
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }

        .logo {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 40px;
        }

        .logo .union {
            color: #3b82f6;
        }

        .logo .dental {
            color: #1f2937;
        }

        .menu {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .menu a {
            text-decoration: none;
            color: #4b5563;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 14px;
        }

        .menu a:hover {
            background: #eff6ff;
            color: #2563eb;
        }

        .menu a.active {
            background: #dbeafe;
            color: #2563eb;
            font-weight: 600;
        }

        .user-box {
            margin-top: auto;
            padding: 14px;
            background: #eff6ff;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .user-name {
            font-weight: 700;
            color: #1f2937;
        }

        .user-role {
            color: #6b7280;
            margin-top: 4px;
        }

        .logout a {
            display: block;
            text-decoration: none;
            color: #dc2626;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 14px;
        }

        .logout a:hover {
            background: #fee2e2;
        }

        /* CONTENIDO PRINCIPAL */
        .main {
            flex: 1;
            padding: 35px;
        }

        .header {
            margin-bottom: 24px;
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
        }

        .header p {
            color: #6b7280;
            margin-top: 5px;
            margin-bottom: 0;
        }

        /* Barra de filtros */
        .filtros-card {
            background: #ffffff;
            padding: 20px 24px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 24px;
            display: flex;
            gap: 20px;
            align-items: flex-end;
        }

        .form-filtro {
            flex: 1;
        }

        .form-filtro label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #4b5563;
            margin-bottom: 6px;
        }

        .form-filtro select,
        .form-filtro input {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            background: #ffffff;
        }

        .form-filtro select:focus,
        .form-filtro input:focus {
            border-color: #3b82f6;
        }

        .form-filtro input[readonly] {
            background: #f8fafc;
            cursor: default;
        }

        .btn-filtrar {
            background: #2563eb;
            color: white;
            border: none;
            padding: 10px 22px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            height: 42px;
            font-size: 14px;
        }

        .btn-filtrar:hover {
            background: #1d4ed8;
        }

        /* Grilla de horarios */
        .panel-agenda {
            background: #ffffff;
            padding: 26px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .leyenda {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 600;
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
            grid-template-columns: repeat(auto-fill,
                    minmax(220px, 1fr));
            gap: 14px;
        }

        .time-slot {
            position: relative;
            padding: 14px 16px;
            border-radius: 10px;
            cursor: pointer;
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

        .time-slot.libre:hover {
            background: #d1fae5;
            transform: translateY(-2px);
        }

        .time-slot.ocupado {
            background: #eff6ff;
            border: 1px solid #93c5fd;
            border-left: 5px solid #2563eb;
            color: #1e40af;

            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .time-slot.ocupado:hover {
            background: #dbeafe;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.15);
            transform: translateY(-2px);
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

        .btn-editar,
        .btn-cancelar {
            border: none;
            padding: 7px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-editar {
            background: #2563eb;
            color: white;
        }

        .btn-editar:hover {
            background: #1d4ed8;
        }

        .btn-cancelar {
            background: #fee2e2;
            color: #dc2626;
        }

        .btn-cancelar:hover {
            background: #fecaca;
        }

        /* Tooltip */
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
            border-color:
                #1e293b transparent transparent transparent;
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

        .modal-cita {
            display: none;
            position: fixed;
            z-index: 1000;
            inset: 0;
            background: rgba(0, 0, 0, 0.55);
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .modal-contenido {
            background: white;
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .modal-encabezado {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-encabezado h2 {
            margin: 0;
            color: #1e40af;
        }

        .modal-encabezado button {
            border: none;
            background: transparent;
            font-size: 26px;
            cursor: pointer;
            color: #64748b;
        }

        .modal-contenido form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .modal-contenido label {
            font-weight: 600;
            color: #334155;
            margin-top: 5px;
        }

        .modal-contenido input,
        .modal-contenido select,
        .modal-contenido textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
        }

        .modal-contenido textarea {
            min-height: 75px;
            resize: vertical;
        }

        .modal-acciones {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 15px;
        }

        .modal-acciones button {
            border: none;
            border-radius: 6px;
            padding: 10px 16px;
            cursor: pointer;
            font-weight: 600;
        }

        .modal-acciones button[type="button"] {
            background: #e2e8f0;
            color: #334155;
        }

        .modal-acciones button[type="submit"] {
            background: #2563eb;
            color: white;
        }

        .modal-cancelacion {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 3000;
            background: rgba(0, 0, 0, 0.55);
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .contenido-confirmacion {
            background: white;
            width: 100%;
            max-width: 400px;
            padding: 30px;
            border-radius: 14px;
            text-align: center;
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.2);
            animation: aparecerToast 0.25s ease;
        }

        .icono-confirmacion {
            width: 55px;
            height: 55px;
            margin: 0 auto 18px;
            border-radius: 50%;
            background: #fee2e2;
            color: #dc2626;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            font-weight: bold;
        }

        .contenido-confirmacion h2 {
            margin-bottom: 10px;
            color: #222;
        }

        .contenido-confirmacion p {
            color: #666;
            line-height: 1.5;
            margin-bottom: 25px;
        }

        .acciones-confirmacion {
            display: flex;
            gap: 12px;
        }

        .acciones-confirmacion button {
            flex: 1;
            padding: 11px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-volver {
            background: #e5e7eb;
            color: #333;
        }

        .btn-confirmar-cancelacion {
            background: #dc2626;
            color: white;
        }

        .toast-notificacion {
            position: fixed;
            top: 25px;
            right: 25px;
            z-index: 2000;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px 22px;
            background: #ffffff;
            color: #333333;
            border-left: 5px solid #22c55e;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            animation: aparecerToast 0.3s ease;
        }

        .toast-icono {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 27px;
            height: 27px;
            border-radius: 50%;
            background: #dcfce7;
            color: #16a34a;
            font-weight: bold;
        }

        @keyframes aparecerToast {
            from {
                opacity: 0;
                transform: translateY(-15px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>

    <div class="app">

        <!-- Sidebar compartido según el rol -->
        <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

        <main class="main">

            <div class="header">

                <h1>
                    Disponibilidad de Consulta
                </h1>

                <p>
                    Jornada diaria y estado de bloques de atención por médico
                </p>

            </div>


            <!-- FILTROS -->
            <form
                method="GET"
                action=""
                class="filtros-card">

                <input
                    type="hidden"
                    name="url"
                    value="medicos/horarios">

                <div class="form-filtro">

                    <label for="id_medico">
                        Médico / Especialista:
                    </label>

                    <?php
                    $rolSesion =
                        $_SESSION['usuario']['rol']
                        ?? '';
                    ?>

                    <?php if ($rolSesion === 'Doctor'): ?>

                        <!--
                    Para Doctor mostramos únicamente
                    su propio médico y no permitimos
                    seleccionar otro.
                    -->

                        <input
                            type="hidden"
                            name="id_medico"
                            value="<?= (int) $idMedicoSeleccionado ?>">

                        <input
                            type="text"
                            value="<?=
                                    !empty($medicos[0])
                                        ? 'Dr(a). '
                                        . htmlspecialchars(
                                            $medicos[0]['nombre_completo']
                                        )
                                        . ' - '
                                        . htmlspecialchars(
                                            $medicos[0]['especialidad']
                                        )
                                        : ''
                                    ?>"
                            readonly>

                    <?php else: ?>

                        <!--
                    Administrador puede seleccionar
                    cualquiera de los médicos activos.
                    -->

                        <select
                            name="id_medico"
                            id="id_medico"
                            required>

                            <?php foreach ($medicos as $m): ?>

                                <option
                                    value="<?= (int) $m['id_medico'] ?>"
                                    <?= (
                                        $idMedicoSeleccionado
                                        ===
                                        (int) $m['id_medico']
                                    )
                                        ? 'selected'
                                        : ''
                                    ?>>
                                    Dr(a).
                                    <?= htmlspecialchars(
                                        $m['nombre_completo']
                                    ) ?>
                                    -
                                    <?= htmlspecialchars(
                                        $m['especialidad']
                                    ) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    <?php endif; ?>

                </div>


                <div class="form-filtro">

                    <label for="fecha">
                        Día de consulta:
                    </label>

                    <input
                        type="date"
                        name="fecha"
                        id="fecha"
                        value="<?= htmlspecialchars(
                                    $fechaSeleccionada
                                ) ?>"
                        required>

                </div>


                <button
                    type="submit"
                    class="btn-filtrar">
                    Ver Horarios
                </button>

            </form>


            <!-- AGENDA -->
            <div class="panel-agenda">

                <div class="leyenda">

                    <div class="leyenda-item">

                        <span
                            class="cuadro-leyenda bg-libre"></span>

                        Disponible

                    </div>

                    <div class="leyenda-item">

                        <span
                            class="cuadro-leyenda bg-ocupado"></span>

                        Ocupado (Cita Agendada)

                    </div>

                </div>


                <div class="timeline-grid">

                    <?php foreach ($grillaHorarios as $slot): ?>

                        <?php if ($slot['ocupado']): ?>

                            <div class="time-slot ocupado">

                                <span class="hora-texto">
                                    <?= htmlspecialchars(
                                        $slot['hora_inicio_str']
                                    ) ?>
                                    -
                                    <?= htmlspecialchars(
                                        $slot['hora_fin_str']
                                    ) ?>
                                </span>

                                <span class="estado-texto">
                                    Ocupado
                                </span>

                                <?php if (in_array($_SESSION['usuario']['rol'] ?? '', ['Administrador', 'Recepcionista'], true)): ?>

                                    <div class="acciones-cita">

                                        <button
                                            type="button"
                                            class="btn-editar"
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

                                        <form method="POST" action="?url=citas/cancelar"
                                            class="form-cancelar-cita">

                                            <input type="hidden" name="id_cita"
                                                value="<?= (int) $slot['cita']['id_cita'] ?>">

                                            <button type="submit" class="btn-cancelar">
                                                Cancelar cita
                                            </button>
                                        </form>

                                    </div>

                                <?php endif; ?>

                                <!-- Tooltip -->
                                <div class="tooltip-teams">

                                    <div class="tooltip-title">

                                        Cita #
                                        <?= (int) $slot['cita']['id_cita'] ?>

                                        (
                                        <?= htmlspecialchars(
                                            $slot['cita']['estado']
                                        ) ?>
                                        )

                                    </div>


                                    <div>
                                        <strong>
                                            Paciente:
                                        </strong>

                                        <?= htmlspecialchars(
                                            $slot['cita']['paciente']
                                        ) ?>
                                    </div>


                                    <div>
                                        <strong>
                                            Procedimiento:
                                        </strong>

                                        <?= htmlspecialchars(
                                            $slot['cita']['servicio']
                                        ) ?>
                                    </div>


                                    <div>
                                        <strong>
                                            Tel:
                                        </strong>

                                        <?= htmlspecialchars(
                                            $slot['cita']['telefono']
                                        ) ?>
                                    </div>


                                    <?php if (
                                        !empty($slot['cita']['motivo_consulta'])
                                    ): ?>

                                        <div
                                            style="
                                            margin-top: 4px;
                                            color: #cbd5e1;
                                            font-style: italic;
                                        ">

                                            "<?= htmlspecialchars(
                                                    $slot['cita']['motivo_consulta']
                                                ) ?>"

                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>

                        <?php else: ?>

                            <div class="time-slot libre">

                                <span class="hora-texto">

                                    <?= htmlspecialchars(
                                        $slot['hora_inicio_str']
                                    ) ?>

                                    -

                                    <?= htmlspecialchars(
                                        $slot['hora_fin_str']
                                    ) ?>

                                </span>

                                <span class="estado-texto">
                                    Disponible
                                </span>

                            </div>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </div>

            </div>

        </main>

    </div>

    <!-- MODAL PARA EDITAR CITA -->
    <div id="modalEditarCita" class="modal-cita">
        <div class="modal-contenido">

            <div class="modal-encabezado">
                <h2>Editar cita</h2>
                <button type="button" onclick="cerrarModalEdicion()">×</button>
            </div>

            <form method="POST" action="?url=citas/actualizar" id="formEditarCita">

                <input type="hidden" name="id_cita" id="editar_id_cita">

                <label>Paciente</label>
                <select name="id_paciente" id="editar_paciente" required>
                    <?php foreach ($pacientes as $paciente): ?>
                        <option value="<?= (int) $paciente['id_paciente'] ?>">
                            <?= htmlspecialchars($paciente['nombres'] . ' ' . $paciente['apellidos']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Médico</label>
                <select name="id_medico" id="editar_medico" required>
                    <?php foreach ($medicosDisponibles as $medico): ?>
                        <option value="<?= (int) $medico['id_medico'] ?>">
                            <?= htmlspecialchars($medico['nombre'] . ' ' . $medico['apellido']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Servicio</label>
                <select name="id_servicio" id="editar_servicio" required>
                    <?php foreach ($serviciosDisponibles as $servicio): ?>
                        <option value="<?= (int) $servicio['id_servicio'] ?>">
                            <?= htmlspecialchars($servicio['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Fecha</label>
                <input type="date" name="fecha" id="editar_fecha" required>

                <label>Hora de inicio</label>
                <input type="time" name="hora" id="editar_hora" required>

                <label>Motivo de consulta</label>
                <textarea name="motivo_consulta" id="editar_motivo"></textarea>

                <div class="modal-acciones">
                    <button type="button" onclick="cerrarModalEdicion()">Cancelar</button>
                    <button type="submit">Guardar cambios</button>
                </div>

            </form>
        </div>
    </div>

    <div id="modalConfirmarCancelacion" class="modal-cancelacion">
        <div class="contenido-confirmacion">

            <div class="icono-confirmacion">
                <span>!</span>
            </div>

            <h2>¿Cancelar esta cita?</h2>

            <p>
                ¿Estás seguro de que deseas cancelar esta cita?
                Esta acción cambiará su estado a Cancelada.
            </p>

            <div class="acciones-confirmacion">
                <button type="button" class="btn-volver"
                    onclick="cerrarConfirmacionCancelacion()">
                    Volver
                </button>

                <button type="button" class="btn-confirmar-cancelacion"
                    onclick="enviarCancelacion()">
                    Sí, cancelar
                </button>
            </div>

        </div>
    </div>

    <script>
        function abrirModalEdicion(boton) {
            const modal = document.getElementById('modalEditarCita');

            const datos = boton.dataset;

            document.getElementById('editar_id_cita').value = datos.id;
            document.getElementById('editar_paciente').value = datos.paciente;
            document.getElementById('editar_medico').value = datos.medico;
            document.getElementById('editar_servicio').value = datos.servicio;
            document.getElementById('editar_fecha').value = datos.fecha;
            document.getElementById('editar_hora').value = datos.hora;
            document.getElementById('editar_motivo').value = datos.motivo;

            modal.style.display = 'flex';
        }

        function cerrarModalEdicion() {
            document.getElementById('modalEditarCita').style.display = 'none';
        }

        document.getElementById('modalEditarCita').addEventListener('click', function(event) {
            if (event.target === this) {
                cerrarModalEdicion();
            }
        });

        let formularioCancelacionActual = null;

        document.querySelectorAll('.form-cancelar-cita').forEach(formulario => {
            formulario.addEventListener('submit', function(event) {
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

                setTimeout(() => {
                    toast.remove();
                }, 400);
            }, 3000);
        }
    </script>

    <?php if (!empty($_SESSION['mensaje_toast'])): ?>
        <div id="toast" class="toast-notificacion">
            <span class="toast-icono">✓</span>
            <span>
                <?= htmlspecialchars($_SESSION['mensaje_toast']['texto'], ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>

        <?php unset($_SESSION['mensaje_toast']); ?>
    <?php endif; ?>

</body>

</html>
<?php
$rolSesion = $_SESSION['usuario']['rol'] ?? '';
$esMedicoDeEstaCita = $puedeEditar ?? false;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta Odontológica - UnionDental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="css/app.css">
    <style>
        .ficha-paciente {
            background: #ffffff;
            padding: 20px 24px;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.05);
            border: 1px solid #eef2f6;
            border-left: 5px solid #2563eb;
            margin-bottom: 24px;
        }
        .ficha-item small {
            display: block;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .ficha-item strong {
            font-size: 15px;
            color: #0f172a;
        }
        .antecedentes-alerta {
            margin-top: 14px;
            font-size: 13px;
            color: #991b1b;
            background: #fee2e2;
            padding: 10px 14px;
            border-radius: 8px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }
        .receta-builder {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 12px;
        }
        .receta-grid {
            display: grid;
            grid-template-columns: 1.5fr 0.9fr 1.6fr auto;
            gap: 10px;
            align-items: end;
        }
        @media (max-width: 900px) {
            .receta-grid {
                grid-template-columns: 1fr;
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
                <h1>Evolución y Consulta Dental</h1>
                <p>Cita #<?= (int) $cita['id_cita'] ?> &bull; <?= htmlspecialchars($cita['servicio_nombre']) ?></p>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <?php if ($consultaExistente): ?>
                    <button type="button"
                            class="btn btn-solid-success"
                            onclick="abrirVistaPrevia('?url=consultas/imprimir/<?= (int) $cita['id_cita'] ?>', 'Receta e Informe Clínico - Cita #<?= (int) $cita['id_cita'] ?>')">
                        <i class="bi bi-printer"></i> Vista Previa / Imprimir PDF
                    </button>
                <?php endif; ?>
                <a href="?url=pacientes/show/<?= (int) $cita['id_paciente'] ?>" class="btn btn-secondary">
                    <i class="bi bi-folder2-open"></i> Expediente Paciente
                </a>
                <a href="?url=citas/index" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Volver a Citas
                </a>
            </div>
        </div>

        <?php if (isset($_GET['exito'])): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill"></i> Consulta guardada y cita actualizada a "Atendida". Puede generar la vista previa e imprimir la receta desde el botón superior.
            </div>
        <?php endif; ?>

        <?php if (!$esMedicoDeEstaCita): ?>
            <div class="alert alert-warning">
                <strong>Modo Lectura:</strong> Solo el Doctor asignado a esta cita (Dr(a). <?= htmlspecialchars($cita['medico_nombre']) ?>) tiene permisos clínicos para redactar o actualizar la evolución médica.
            </div>
        <?php endif; ?>

        <div class="ficha-paciente">
            <div style="font-weight: 700; color: #1e40af; margin-bottom: 12px; font-size: 12px; letter-spacing: 0.03em;">
                INFORMACIÓN DEL PACIENTE
            </div>

            <div class="grid-4">
                <div class="ficha-item">
                    <small>Paciente</small>
                    <strong><?= htmlspecialchars($cita['nombres'] . ' ' . $cita['apellidos']) ?></strong>
                </div>
                <div class="ficha-item">
                    <small>N° Expediente</small>
                    <strong><?= htmlspecialchars($cita['codigo_expediente']) ?></strong>
                </div>
                <div class="ficha-item">
                    <small>Edad en consulta</small>
                    <strong><?= htmlspecialchars((string) $edad) ?></strong>
                </div>
                <div class="ficha-item">
                    <small>DUI / Documento</small>
                    <strong><?= htmlspecialchars($cita['documento_identidad'] ?? '—') ?></strong>
                </div>
            </div>

            <?php if (!empty($cita['antecedentes_medicos'])): ?>
                <div class="antecedentes-alerta">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>
                        <strong>Alergias / Antecedentes Médicos:</strong>
                        <?= htmlspecialchars($cita['antecedentes_medicos']) ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if (!empty($documentosPaciente)): ?>
                <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid #f1f5f9;">
                    <small style="display: block; color: #64748b; font-size: 11px; font-weight: 700; text-transform: uppercase; margin-bottom: 8px;">
                        Documentos y Exámenes Adjuntos del Paciente (<?= count($documentosPaciente) ?>)
                    </small>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                        <?php foreach ($documentosPaciente as $doc): ?>
                            <button type="button"
                                    class="btn btn-sm btn-secondary"
                                    onclick="abrirVistaPrevia('<?= htmlspecialchars($doc['ruta_archivo'], ENT_QUOTES) ?>', '<?= htmlspecialchars($doc['nombre_archivo'], ENT_QUOTES) ?>')">
                                <i class="bi bi-file-earmark-pdf"></i>
                                <?= htmlspecialchars($doc['descripcion'] ?: $doc['nombre_archivo']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <form method="POST" action="?url=consultas/guardar">
                <input type="hidden" name="id_cita" value="<?= (int) $cita['id_cita'] ?>">
                <input type="hidden" name="id_paciente" value="<?= (int) $cita['id_paciente'] ?>">
                <input type="hidden" name="id_medico" value="<?= (int) $cita['id_medico'] ?>">

                <div class="form-group">
                    <label for="motivo_consulta">Motivo de la Consulta *</label>
                    <input type="text" id="motivo_consulta" name="motivo_consulta"
                           value="<?= htmlspecialchars($consultaExistente['motivo_consulta'] ?? $cita['motivo_consulta'] ?? '') ?>"
                           <?= !$esMedicoDeEstaCita ? 'readonly' : '' ?> required>
                </div>

                <div class="form-group">
                    <label for="sintomas">Sintomatología y Anamnesis</label>
                    <textarea id="sintomas" name="sintomas" rows="2" placeholder="Dolor, inflamación, sensibilidad al frío/calor..."
                              <?= !$esMedicoDeEstaCita ? 'readonly' : '' ?>><?= htmlspecialchars($consultaExistente['sintomas'] ?? '') ?></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="diagnostico">Diagnóstico Dental *</label>
                        <textarea id="diagnostico" name="diagnostico" rows="2" placeholder="Piezas dentales afectadas, patología detectada..."
                                  <?= !$esMedicoDeEstaCita ? 'readonly' : '' ?> required><?= htmlspecialchars($consultaExistente['diagnostico'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="tratamiento_realizado">Procedimiento / Tratamiento Realizado *</label>
                        <textarea id="tratamiento_realizado" name="tratamiento_realizado" rows="2" placeholder="Procedimiento odontológico ejecutado en sesión..."
                                  <?= !$esMedicoDeEstaCita ? 'readonly' : '' ?> required><?= htmlspecialchars($consultaExistente['tratamiento_realizado'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- Prescripción Médica Estructurada -->
                <div class="form-group">
                    <label for="receta_medica">Prescripción / Receta Médica</label>

                    <?php if ($esMedicoDeEstaCita): ?>
                        <div class="receta-builder">
                            <div style="font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 10px;">
                                Agregar medicamento a la receta:
                            </div>
                            <div class="receta-grid">
                                <div>
                                    <label for="rx_medicamento" style="font-size: 12px;">Medicamento y concentración</label>
                                    <input type="text" id="rx_medicamento" placeholder="Ej. Amoxicilina 500 mg / Ibuprofeno 400 mg">
                                </div>
                                <div>
                                    <label for="rx_cantidad" style="font-size: 12px;">Cantidad</label>
                                    <input type="text" id="rx_cantidad" placeholder="Ej. 21 cápsulas / 1 caja">
                                </div>
                                <div>
                                    <label for="rx_indicaciones" style="font-size: 12px;">Toma / Frecuencia y duración</label>
                                    <input type="text" id="rx_indicaciones" placeholder="Ej. Tomar 1 cápsula cada 8 horas por 7 días">
                                </div>
                                <div>
                                    <button type="button" class="btn btn-secondary" onclick="agregarMedicamento()" style="width: 100%;">
                                        + Añadir
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <textarea id="receta_medica" name="receta_medica" rows="4"
                              placeholder="Detalle de medicamentos, cantidad y pauta de administración..."
                              <?= !$esMedicoDeEstaCita ? 'readonly' : '' ?>><?= htmlspecialchars($consultaExistente['receta_medica'] ?? '') ?></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="notas_observaciones">Indicaciones Post-Operatorias / Observaciones</label>
                        <textarea id="notas_observaciones" name="notas_observaciones" rows="3"
                                  placeholder="Dieta blanda, higiene oral, signos de alarma..."
                                  <?= !$esMedicoDeEstaCita ? 'readonly' : '' ?>><?= htmlspecialchars($consultaExistente['notas_observaciones'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="proxima_cita_sugerida">Próxima Cita Sugerida</label>
                        <input type="date" id="proxima_cita_sugerida" name="proxima_cita_sugerida"
                               value="<?= htmlspecialchars($consultaExistente['proxima_cita_sugerida'] ?? '') ?>"
                               <?= !$esMedicoDeEstaCita ? 'readonly' : '' ?>>
                    </div>
                </div>

                <?php if ($esMedicoDeEstaCita): ?>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-floppy"></i>
                            <?= $consultaExistente ? 'Actualizar Consulta' : 'Guardar y Finalizar Consulta' ?>
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </main>
</div>

<!-- Modal Vista Previa de Impresión / PDF -->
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
function agregarMedicamento() {
    const med = document.getElementById('rx_medicamento').value.trim();
    const cant = document.getElementById('rx_cantidad').value.trim();
    const ind = document.getElementById('rx_indicaciones').value.trim();
    const textarea = document.getElementById('receta_medica');

    if (!med) {
        document.getElementById('rx_medicamento').focus();
        return;
    }

    let linea = '- ' + med;
    if (cant) linea += ' | Cantidad: ' + cant;
    if (ind) linea += ' | Indicación: ' + ind;

    textarea.value = textarea.value.trim() !== ''
        ? textarea.value.trim() + '\n' + linea
        : linea;

    document.getElementById('rx_medicamento').value = '';
    document.getElementById('rx_cantidad').value = '';
    document.getElementById('rx_indicaciones').value = '';
    document.getElementById('rx_medicamento').focus();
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
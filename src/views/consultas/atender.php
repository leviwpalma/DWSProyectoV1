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
                    <a href="?url=consultas/imprimir/<?= (int) $cita['id_cita'] ?>" target="_blank" class="btn btn-secondary">
                        <i class="bi bi-file-earmark-pdf"></i> Imprimir / PDF
                    </a>
                <?php endif; ?>
                <a href="?url=citas/index" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Volver a Citas
                </a>
            </div>
        </div>

        <?php if (isset($_GET['exito'])): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill"></i> Consulta guardada y cita actualizada a "Atendida".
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

                <div class="form-group">
                    <label for="diagnostico">Diagnóstico Dental *</label>
                    <textarea id="diagnostico" name="diagnostico" rows="2" placeholder="Piezas dentales afectadas, patología detectada..."
                              <?= !$esMedicoDeEstaCita ? 'readonly' : '' ?> required><?= htmlspecialchars($consultaExistente['diagnostico'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="tratamiento_realizado">Procedimiento / Tratamiento Realizado *</label>
                    <textarea id="tratamiento_realizado" name="tratamiento_realizado" rows="3" placeholder="Procedimiento odontológico ejecutado en sesión..."
                              <?= !$esMedicoDeEstaCita ? 'readonly' : '' ?> required><?= htmlspecialchars($consultaExistente['tratamiento_realizado'] ?? '') ?></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="receta_medica">Prescripción / Medicación Recetada</label>
                        <textarea id="receta_medica" name="receta_medica" rows="3" placeholder="Fármaco, posología y duración..."
                                  <?= !$esMedicoDeEstaCita ? 'readonly' : '' ?>><?= htmlspecialchars($consultaExistente['receta_medica'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="notas_observaciones">Notas Clínicas y Observaciones Libres</label>
                        <textarea id="notas_observaciones" name="notas_observaciones" rows="3" placeholder="Indicaciones post-operatorias o notas de seguimiento..."
                                  <?= !$esMedicoDeEstaCita ? 'readonly' : '' ?>><?= htmlspecialchars($consultaExistente['notas_observaciones'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="form-group" style="max-width: 300px;">
                    <label for="proxima_cita_sugerida">Próxima Cita Sugerida</label>
                    <input type="date" id="proxima_cita_sugerida" name="proxima_cita_sugerida"
                           value="<?= htmlspecialchars($consultaExistente['proxima_cita_sugerida'] ?? '') ?>"
                           <?= !$esMedicoDeEstaCita ? 'readonly' : '' ?>>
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
</body>
</html>
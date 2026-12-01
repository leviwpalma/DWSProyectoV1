<?php
$titulo = 'Expediente ' . htmlspecialchars($paciente['codigo_expediente']) . ' - UnionDental';
$generos = ['M' => 'Masculino', 'F' => 'Femenino', 'Otro' => 'Otro'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="css/app.css">
    <style>
        .dato-item small {
            display: block;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 2px;
        }
        .dato-item span {
            font-size: 14px;
            color: #0f172a;
            font-weight: 500;
        }
        .upload-bar {
            display: grid;
            grid-template-columns: 1.2fr 1.5fr auto;
            gap: 12px;
            align-items: end;
            background: #f8fafc;
            padding: 16px;
            border-radius: 10px;
            border: 1px dashed #cbd5e1;
            margin-bottom: 18px;
        }
        @media (max-width: 768px) {
            .upload-bar {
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
                <h1>Expediente <?= htmlspecialchars($paciente['codigo_expediente']) ?></h1>
                <p><?= htmlspecialchars($paciente['nombres'] . ' ' . $paciente['apellidos']) ?></p>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="?url=pacientes/index" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Volver a Pacientes
                </a>
                <a href="?url=pacientes/edit/<?= (int) $paciente['id_paciente'] ?>" class="btn btn-primary">
                    <i class="bi bi-pencil"></i> Editar
                </a>
                <a href="?url=pacientes/eliminar/<?= (int) $paciente['id_paciente'] ?>" class="btn btn-danger">
                    <i class="bi bi-trash"></i> Eliminar
                </a>
            </div>
        </div>

        <?php if ($docError === 'formato'): ?>
            <div class="alert alert-error">Formato no permitido. Solo se aceptan archivos PDF, JPG o PNG.</div>
        <?php elseif ($docError === 'tamano'): ?>
            <div class="alert alert-error">El archivo excede el tamaño máximo permitido de 8 MB.</div>
        <?php elseif ($docError): ?>
            <div class="alert alert-error">No se pudo cargar el documento. Verifique los permisos del servidor.</div>
        <?php elseif ($docExito === 'subido'): ?>
            <div class="alert alert-success">Documento adjuntado al expediente correctamente.</div>
        <?php elseif ($docExito === 'eliminado'): ?>
            <div class="alert alert-success">Documento eliminado del expediente.</div>
        <?php endif; ?>

        <div class="card" style="margin-bottom: 24px;">
            <h2 style="margin-top: 0; margin-bottom: 18px; font-size: 17px; color: #1e40af;">Datos Personales y Clínicos</h2>

            <div class="grid-3">
                <div class="dato-item">
                    <small>Nombres</small>
                    <span><?= htmlspecialchars($paciente['nombres']) ?></span>
                </div>
                <div class="dato-item">
                    <small>Apellidos</small>
                    <span><?= htmlspecialchars($paciente['apellidos']) ?></span>
                </div>
                <div class="dato-item">
                    <small>Documento de Identidad</small>
                    <span><?= htmlspecialchars($paciente['documento_identidad'] ?? '—') ?></span>
                </div>
                <div class="dato-item">
                    <small>Fecha de Nacimiento</small>
                    <span><?= !empty($paciente['fecha_nacimiento']) ? htmlspecialchars(date('d/m/Y', strtotime($paciente['fecha_nacimiento']))) : '—' ?></span>
                </div>
                <div class="dato-item">
                    <small>Género</small>
                    <span><?= htmlspecialchars($generos[$paciente['genero'] ?? ''] ?? '—') ?></span>
                </div>
                <div class="dato-item">
                    <small>Teléfono</small>
                    <span><?= htmlspecialchars($paciente['telefono']) ?></span>
                </div>
                <div class="dato-item">
                    <small>Correo Electrónico</small>
                    <span><?= htmlspecialchars($paciente['email'] ?? '—') ?></span>
                </div>
                <div class="dato-item" style="grid-column: span 2;">
                    <small>Dirección</small>
                    <span><?= htmlspecialchars($paciente['direccion'] ?? '—') ?></span>
                </div>
            </div>

            <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid #f1f5f9;">
                <small style="display: block; color: #64748b; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Antecedentes Médicos</small>
                <div style="font-size: 14px; color: #1f2937;">
                    <?= nl2br(htmlspecialchars($paciente['antecedentes_medicos'] ?? 'Sin observaciones registradas.')) ?>
                </div>
            </div>
        </div>

        <!-- Documentos Clínicos / Exámenes PDF -->
        <div class="card" style="margin-bottom: 24px;">
            <h2 style="margin-top: 0; margin-bottom: 6px; font-size: 18px;">Documentos, Radiografías y Exámenes (PDF / Imagen)</h2>
            <p style="margin: 0 0 16px; color: #64748b; font-size: 13px;">Adjunte recetas previas, consentimientos informados o exámenes diagnósticos del paciente (máx. 8 MB).</p>

            <form method="POST" action="?url=pacientes/subirDocumento/<?= (int) $paciente['id_paciente'] ?>" enctype="multipart/form-data" class="upload-bar">
                <div>
                    <label for="archivo_pdf">Archivo (PDF, JPG, PNG) *</label>
                    <input type="file" id="archivo_pdf" name="archivo_pdf" accept=".pdf,.jpg,.jpeg,.png" required style="padding: 7px 10px; background: #ffffff;">
                </div>
                <div>
                    <label for="descripcion_doc">Descripción o estudio</label>
                    <input type="text" id="descripcion_doc" name="descripcion" placeholder="Ej. Radiografía panorámica, Receta externa...">
                </div>
                <div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="bi bi-upload"></i> Subir Archivo
                    </button>
                </div>
            </form>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Archivo</th>
                            <th>Descripción</th>
                            <th>Tamaño</th>
                            <th>Subido por</th>
                            <th>Fecha</th>
                            <th style="text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($documentos)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #64748b; padding: 22px;">
                                    No hay documentos adjuntos en este expediente.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($documentos as $doc): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($doc['nombre_archivo']) ?></strong></td>
                                    <td><?= htmlspecialchars($doc['descripcion'] ?? '—') ?></td>
                                    <td><?= number_format(((int) $doc['tamano_bytes']) / 1024, 1) ?> KB</td>
                                    <td><?= htmlspecialchars($doc['subido_por']) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($doc['creado_en'])) ?></td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <button type="button"
                                                class="btn btn-sm btn-secondary"
                                                onclick="abrirVistaPrevia('<?= htmlspecialchars($doc['ruta_archivo'], ENT_QUOTES) ?>', '<?= htmlspecialchars($doc['nombre_archivo'], ENT_QUOTES) ?>')">
                                            <i class="bi bi-eye"></i> Ver
                                        </button>
                                        <a href="<?= htmlspecialchars($doc['ruta_archivo']) ?>" download="<?= htmlspecialchars($doc['nombre_archivo']) ?>" class="btn btn-sm btn-solid-success">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        <form method="POST" action="?url=pacientes/eliminarDocumento/<?= (int) $doc['id_documento'] ?>" style="display: inline;" onsubmit="return confirm('¿Eliminar este archivo del expediente?')">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Historial Clínico de Consultas -->
        <div class="panel">
            <div style="padding: 20px 24px 12px;">
                <h2 style="margin: 0; font-size: 18px;">Historial Clínico y Consultas Atendidas</h2>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha Consulta</th>
                            <th>Procedimiento</th>
                            <th>Médico Tratante</th>
                            <th>Diagnóstico / Resultado</th>
                            <th>Estado</th>
                            <th style="text-align: right;">Expediente</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($citas)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #64748b; padding: 28px;">
                                    El paciente aún no registra consultas en su historial.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($citas as $c): ?>
                                <tr>
                                    <td><strong><?= date('d/m/Y H:i', strtotime($c['fecha_hora_inicio'])) ?></strong></td>
                                    <td><?= htmlspecialchars($c['servicio']) ?></td>
                                    <td>Dr(a). <?= htmlspecialchars($c['medico']) ?></td>
                                    <td>
                                        <?php if (!empty($c['diagnostico'])): ?>
                                            <span title="<?= htmlspecialchars($c['diagnostico']) ?>">
                                                <?= htmlspecialchars(mb_strimwidth($c['diagnostico'], 0, 50, '...')) ?>
                                            </span>
                                        <?php else: ?>
                                            <em style="color: #94a3b8;">Sin diagnóstico registrado</em>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= strtolower($c['estado']) ?>">
                                            <?= htmlspecialchars($c['estado']) ?>
                                        </span>
                                    </td>
                                    <td style="text-align: right;">
                                        <?php if ($c['estado'] === 'Atendida'): ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-solid-success"
                                                    onclick="abrirVistaPrevia('?url=consultas/imprimir/<?= (int) $c['id_cita'] ?>', 'Registro de Consulta #<?= (int) $c['id_cita'] ?>')">
                                                <i class="bi bi-file-earmark-pdf"></i> Ver / PDF
                                            </button>
                                        <?php else: ?>
                                            <span style="color: #94a3b8; font-size: 13px;">Pendiente</span>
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

<!-- Modal Vista Previa Documento / PDF -->
<div class="modal-backdrop" id="modalVistaPrevia">
    <div class="modal-card" style="max-width: 920px; width: 95%; padding: 18px 22px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; gap: 12px; flex-wrap: wrap;">
            <h3 id="tituloVistaPrevia" style="margin: 0;">Vista Previa</h3>
            <div style="display: flex; gap: 8px;">
                <button type="button" class="btn btn-sm btn-primary" onclick="imprimirIframe()">
                    <i class="bi bi-printer"></i> Imprimir / Guardar PDF
                </button>
                <button type="button" class="btn btn-sm btn-secondary" onclick="cerrarVistaPrevia()">
                    Cerrar
                </button>
            </div>
        </div>
        <iframe id="iframeVistaPrevia" src="" style="width: 100%; height: 72vh; border: 1px solid #cbd5e1; border-radius: 8px; background: #f8fafc;"></iframe>
    </div>
</div>

<script>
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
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
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
                <a href="?url=pacientes/edit/<?= (int) $paciente['id_paciente'] ?>" class="btn btn-primary">
                    <i class="bi bi-pencil"></i> Editar
                </a>
                <a href="?url=pacientes/eliminar/<?= (int) $paciente['id_paciente'] ?>" class="btn btn-danger">
                    <i class="bi bi-trash"></i> Eliminar
                </a>
            </div>
        </div>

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
                                            <a href="?url=consultas/imprimir/<?= (int) $c['id_cita'] ?>" target="_blank" class="btn btn-sm btn-solid-success">
                                                <i class="bi bi-file-earmark-pdf"></i> PDF
                                            </a>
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
</body>
</html>
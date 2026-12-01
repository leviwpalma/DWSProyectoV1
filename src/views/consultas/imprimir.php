<?php
$fechaImpresion = date('d/m/Y H:i');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Receta e Informe Clínico #<?= (int) $datos['id_consulta'] ?> - <?= htmlspecialchars($clinica['nombre_clinica'] ?? 'UnionDental') ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 28px 34px;
            color: #1e293b;
            line-height: 1.5;
            font-size: 13px;
            background: #ffffff;
        }
        .top-meta {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: #64748b;
            margin-bottom: 10px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .logo-title {
            font-size: 24px;
            font-weight: 700;
            color: #2563eb;
        }
        .logo-title span {
            color: #1e293b;
        }
        .clinica-info {
            text-align: right;
            font-size: 11px;
            color: #475569;
        }
        .box {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 12px 14px;
            margin-bottom: 14px;
        }
        .box-rx {
            border: 1.5px solid #93c5fd;
            background: #f8fafc;
        }
        .box-title {
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 8px;
            color: #1e40af;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
        }
        .grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
        }
        .rx-content {
            font-size: 13.5px;
            color: #0f172a;
            white-space: pre-line;
            margin: 0;
        }
        .footer-doc {
            margin-top: 48px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .proxima-cita {
            font-size: 12px;
            color: #334155;
            background: #f1f5f9;
            padding: 8px 12px;
            border-radius: 6px;
        }
        .firma {
            text-align: center;
            width: 260px;
            border-top: 1px solid #1e293b;
            padding-top: 6px;
            font-size: 12px;
        }
        @media print {
            body { margin: 15mm; }
        }
    </style>
</head>
<body>
    <div class="top-meta">
        <span>Folio Clínico: #<?= (int) $datos['id_consulta'] ?> &bull; Expediente: <?= htmlspecialchars($datos['codigo_expediente']) ?></span>
        <span>Fecha y hora de impresión: <?= $fechaImpresion ?></span>
    </div>

    <div class="header">
        <div>
            <div class="logo-title">Union<span>Dental</span></div>
            <div style="font-weight: 700; margin-top: 4px; font-size: 12px; color: #334155;">
                COMPROBANTE DE ATENCIÓN Y RECETA MÉDICA
            </div>
            <div style="font-size: 12px; color: #475569;">
                Fecha de consulta: <?= date('d/m/Y H:i', strtotime($datos['fecha_consulta'])) ?>
            </div>
        </div>
        <div class="clinica-info">
            <strong><?= htmlspecialchars($clinica['nombre_clinica'] ?? 'UnionDental') ?></strong><br>
            <?= htmlspecialchars($clinica['direccion'] ?? '') ?><br>
            Tel: <?= htmlspecialchars($clinica['telefono'] ?? '') ?><br>
            <?= htmlspecialchars($clinica['email'] ?? '') ?>
        </div>
    </div>

    <div class="box">
        <div class="box-title">Datos del Paciente</div>
        <div class="grid-4">
            <div><strong>Paciente:</strong><br><?= htmlspecialchars($datos['nombres'] . ' ' . $datos['apellidos']) ?></div>
            <div><strong>N° Expediente:</strong><br><?= htmlspecialchars($datos['codigo_expediente']) ?></div>
            <div><strong>Edad en Consulta:</strong><br><?= htmlspecialchars($edad) ?></div>
            <div><strong>DUI / Documento:</strong><br><?= htmlspecialchars($datos['documento_identidad'] ?? '—') ?></div>
        </div>
    </div>

    <div class="box">
        <div class="box-title">Resumen de Evolución Clínica</div>
        <p style="margin: 0 0 6px;"><strong>Procedimiento:</strong> <?= htmlspecialchars($datos['servicio_nombre']) ?></p>
        <p style="margin: 0 0 6px;"><strong>Motivo de consulta:</strong> <?= nl2br(htmlspecialchars($datos['motivo_consulta'])) ?></p>
        <?php if (!empty($datos['sintomas'])): ?>
            <p style="margin: 0 0 6px;"><strong>Sintomatología:</strong> <?= nl2br(htmlspecialchars($datos['sintomas'])) ?></p>
        <?php endif; ?>
        <p style="margin: 0 0 6px;"><strong>Diagnóstico:</strong> <?= nl2br(htmlspecialchars($datos['diagnostico'])) ?></p>
        <p style="margin: 0;"><strong>Tratamiento realizado:</strong> <?= nl2br(htmlspecialchars($datos['tratamiento_realizado'])) ?></p>
    </div>

    <div class="box box-rx">
        <div class="box-title">Rx — Prescripción e Indicaciones Médicas</div>
        <?php if (!empty($datos['receta_medica'])): ?>
            <p class="rx-content"><?= htmlspecialchars($datos['receta_medica']) ?></p>
        <?php else: ?>
            <p style="margin: 0; color: #64748b; font-style: italic;">No se prescribieron medicamentos en esta sesión.</p>
        <?php endif; ?>
    </div>

    <?php if (!empty($datos['notas_observaciones'])): ?>
        <div class="box">
            <div class="box-title">Recomendaciones e Indicaciones Generales</div>
            <p style="margin: 0;"><?= nl2br(htmlspecialchars($datos['notas_observaciones'])) ?></p>
        </div>
    <?php endif; ?>

    <div class="footer-doc">
        <div>
            <?php if (!empty($datos['proxima_cita_sugerida'])): ?>
                <div class="proxima-cita">
                    <strong>Próxima cita sugerida:</strong> <?= date('d/m/Y', strtotime($datos['proxima_cita_sugerida'])) ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="firma">
            <strong>Dr(a). <?= htmlspecialchars($datos['medico_nombre']) ?></strong><br>
            <?= htmlspecialchars($datos['especialidad']) ?><br>
            <?= !empty($datos['numero_junta']) ? 'JVPO: ' . htmlspecialchars($datos['numero_junta']) : '' ?>
        </div>
    </div>
</body>
</html>
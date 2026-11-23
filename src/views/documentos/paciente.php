<?php
/**
 * @var array  $paciente
 * @var array  $documentos
 * @var array  $docsPorMes
 * @var array  $citasPorEstado
 * @var array  $citasPorServicio
 * @var array  $citasPorMes
 * @var ?string $mensaje
 * @var ?string $error
 * @var int|float $tamanoMaximoMb
 * @var bool   $puedeEliminar
 */
// ---------- Preparación de datos para las gráficas ----------
$nombresMes = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

// PDF subidos por mes (últimos 6 meses, rellenando con 0)
$mapaMes = [];
foreach ($docsPorMes as $f) {
    $mapaMes[$f['mes']] = (int) $f['total'];
}
$mesLabels = [];
$mesData = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime(date('Y-m-01') . " -{$i} month");
    $mesLabels[] = $nombresMes[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    $mesData[] = $mapaMes[date('Y-m', $ts)] ?? 0;
}

// Tamaño de los últimos 8 PDF (en KB)
$ultimos = array_reverse(array_slice($documentos, 0, 8));
$tamLabels = [];
$tamData = [];
foreach ($ultimos as $d) {
    $tamLabels[] = mb_strimwidth($d['nombre_archivo'], 0, 22, '…');
    $tamData[] = round($d['tamano_bytes'] / 1024, 1);
}

// Citas del paciente por mes (últimos 6 meses, rellenando con 0)
$mapaCitas = [];
foreach ($citasPorMes as $f) {
    $mapaCitas[$f['mes']] = (int) $f['total'];
}
$citaMesData = [];
for ($i = 5; $i >= 0; $i--) {
    $citaMesData[] = $mapaCitas[date('Y-m', strtotime(date('Y-m-01') . " -{$i} month"))] ?? 0;
}

// Citas del paciente por estado
$coloresEstado = ['Programada' => '#3b82f6', 'Confirmada' => '#1d4ed8', 'Atendida' => '#166534', 'Cancelada' => '#dc2626'];
$estadoLabels = [];
$estadoData = [];
$estadoColors = [];
foreach ($citasPorEstado as $f) {
    $estadoLabels[] = $f['estado'];
    $estadoData[] = (int) $f['total'];
    $estadoColors[] = $coloresEstado[$f['estado']] ?? '#94a3b8';
}

// Servicios más usados por el paciente
$servLabels = array_column($citasPorServicio, 'nombre');
$servData = array_map('intval', array_column($citasPorServicio, 'total'));

function formatoTamano(int $bytes): string
{
    return $bytes >= 1048576
        ? number_format($bytes / 1048576, 2) . ' MB'
        : number_format($bytes / 1024, 1) . ' KB';
}

$totalBytes = array_sum(array_map('intval', array_column($documentos, 'tamano_bytes')));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archivos de <?= htmlspecialchars($paciente['nombres']) ?> - UnionDental</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; background: #f4f7fb; color: #1f2937; }
        .app { display: flex; min-height: 100vh; }

        /* Estilos del sidebar unificados (230px) */
        .sidebar { width: 230px; background: #ffffff; border-right: 1px solid #e5e7eb; padding: 30px 20px; display: flex; flex-direction: column; flex-shrink: 0; }
        .logo { font-size: 24px; font-weight: 700; margin-bottom: 40px; }
        .logo .union { color: #3b82f6; }
        .logo .dental { color: #1f2937; }
        .menu { display: flex; flex-direction: column; gap: 8px; }
        .menu a { text-decoration: none; color: #4b5563; padding: 12px 14px; border-radius: 8px; font-size: 14px; }
        .menu a:hover { background: #eff6ff; color: #2563eb; }
        .menu a.active { background: #dbeafe; color: #2563eb; font-weight: 600; }
        .user-box { margin-top: auto; padding: 14px; background: #eff6ff; border-radius: 8px; font-size: 13px; margin-bottom: 15px; }
        .user-name { font-weight: 700; color: #1f2937; }
        .user-role { color: #6b7280; margin-top: 4px; }
        .logout a { display: block; text-decoration: none; color: #dc2626; padding: 12px 14px; border-radius: 8px; font-size: 14px; }
        .logout a:hover { background: #fee2e2; }

        .main { flex: 1; padding: 35px; min-width: 0; }
        .header { margin-bottom: 24px; }
        .header h1 { margin: 0; font-size: 28px; }
        .header p { margin: 6px 0 0; color: #6b7280; font-size: 14px; }
        .volver { display: inline-block; margin-bottom: 14px; color: #2563eb; text-decoration: none; font-size: 14px; font-weight: 600; }
        .volver:hover { text-decoration: underline; }

        .alerta { padding: 12px 16px; border-radius: 8px; font-size: 14px; margin-bottom: 20px; }
        .alerta.ok { background: #dcfce7; color: #166534; }
        .alerta.error { background: #fee2e2; color: #991b1b; }

        .panel { background: #ffffff; padding: 26px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05); margin-bottom: 24px; min-width: 0; }
        .panel h2 { margin: 0 0 4px; font-size: 18px; }
        .panel .sub { margin: 0 0 18px; color: #6b7280; font-size: 13px; }

        .upload { display: grid; grid-template-columns: 1fr 1fr auto; gap: 14px; align-items: end; }
        .upload label { display: block; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 6px; }
        .upload input[type=text], .upload input[type=file] { width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; background: #fff; }
        .upload input:focus { outline: none; border-color: #2563eb; }
        .btn-primary { display: inline-block; background: #2563eb; color: white; text-decoration: none; padding: 11px 18px; border-radius: 8px; font-weight: 600; font-size: 14px; border: none; cursor: pointer; }
        .btn-primary:hover { background: #1d4ed8; }

        .cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 24px; }
        .card { background: #ffffff; padding: 24px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05); }
        .card-title { color: #6b7280; font-size: 14px; margin-bottom: 12px; }
        .card-number { font-size: 32px; font-weight: 700; color: #1f2937; }

        .charts { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .charts .panel { margin-bottom: 0; }
        .chart-box { position: relative; height: 260px; }
        .section-title { font-size: 18px; margin: 28px 0 16px; }

        .tabla-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        thead { background: #f8fafc; }
        th, td { padding: 14px 16px; border-bottom: 1px solid #e5e7eb; font-size: 14px; }
        th { font-weight: 600; color: #475569; }
        tr:hover td { background: #fbfcfe; }
        .acciones a, .acciones button { text-decoration: none; margin-right: 12px; font-weight: 600; font-size: 13px; color: #2563eb; background: none; border: none; padding: 0; cursor: pointer; font-family: inherit; }
        .acciones a:hover, .acciones button:hover { text-decoration: underline; }
        .acciones .eliminar { color: #dc2626; margin-right: 0; }
        .acciones form { display: inline; }
        .empty { padding: 30px; text-align: center; color: #6b7280; font-size: 14px; }

        @media (max-width: 1000px) {
            .upload { grid-template-columns: 1fr; }
            .cards, .charts { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="app">

    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main">

        <a href="?url=documentos/index" class="volver">← Volver a documentos</a>

        <div class="header">
            <h1><?= htmlspecialchars($paciente['nombres'] . ' ' . $paciente['apellidos']) ?></h1>
            <p>Expediente <?= htmlspecialchars($paciente['codigo_expediente']) ?> · Documentos y gráficas</p>
        </div>

        <?php if ($mensaje): ?>
            <div class="alerta ok"><?= htmlspecialchars($mensaje) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alerta error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Subir PDF -->
        <div class="panel">
            <h2>Subir archivo</h2>
            <p class="sub">Archivos PDF o Excel (.xlsx, .xls), máximo <?= (int) $tamanoMaximoMb ?> MB.</p>

            <form class="upload" method="post" enctype="multipart/form-data"
                  action="?url=documentos/subir/<?= (int) $paciente['id_paciente'] ?>">
                <div>
                    <label for="archivo">Archivo</label>
                    <input type="file" id="archivo" name="archivo" accept=".pdf,.xlsx,.xls,application/pdf" required>
                </div>
                <div>
                    <label for="descripcion">Descripción (opcional)</label>
                    <input type="text" id="descripcion" name="descripcion" maxlength="255" placeholder="Ej: Radiografía o presupuesto">
                </div>
                <button type="submit" class="btn-primary">Subir archivo</button>
            </form>
        </div>

        <?php if (empty($documentos)): ?>
            <div class="panel">
                <div class="empty">
                    Este paciente aún no tiene archivos. Sube el primero y las gráficas aparecerán aquí.
                </div>
            </div>
        <?php else: ?>

            <div class="cards">
                <div class="card">
                    <div class="card-title">Archivos en el expediente</div>
                    <div class="card-number"><?= count($documentos) ?></div>
                </div>
                <div class="card">
                    <div class="card-title">Espacio utilizado</div>
                    <div class="card-number"><?= formatoTamano((int) $totalBytes) ?></div>
                </div>
                <div class="card">
                    <div class="card-title">Último archivo subido</div>
                    <div class="card-number" style="font-size: 20px; padding-top: 8px;">
                        <?= date('d/m/Y', strtotime($documentos[0]['creado_en'])) ?>
                    </div>
                </div>
            </div>

            <h2 class="section-title">Gráficas del paciente</h2>

            <div class="charts">
                <div class="panel">
                    <h2>Archivos subidos por mes</h2>
                    <p class="sub">Últimos 6 meses.</p>
                    <div class="chart-box"><canvas id="chartDocsMes"></canvas></div>
                </div>

                <div class="panel">
                    <h2>Citas por mes</h2>
                    <p class="sub">Visitas del paciente en los últimos 6 meses (sin canceladas).</p>
                    <div class="chart-box"><canvas id="chartCitasMes"></canvas></div>
                </div>

                <div class="panel" style="grid-column: 1 / -1;">
                    <h2>Tamaño de los archivos</h2>
                    <p class="sub">Últimos documentos, en KB.</p>
                    <div class="chart-box"><canvas id="chartTamano"></canvas></div>
                </div>

                <div class="panel">
                    <h2>Citas por estado</h2>
                    <p class="sub">Historial de citas del paciente.</p>
                    <?php if (empty($estadoData)): ?>
                        <div class="empty">Este paciente aún no tiene citas.</div>
                    <?php else: ?>
                        <div class="chart-box"><canvas id="chartEstados"></canvas></div>
                    <?php endif; ?>
                </div>

                <div class="panel">
                    <h2>Servicios recibidos</h2>
                    <p class="sub">Procedimientos más frecuentes (sin canceladas).</p>
                    <?php if (empty($servData)): ?>
                        <div class="empty">Este paciente aún no tiene citas.</div>
                    <?php else: ?>
                        <div class="chart-box"><canvas id="chartServicios"></canvas></div>
                    <?php endif; ?>
                </div>
            </div>

            <h2 class="section-title">Documentos del expediente</h2>

            <div class="panel" style="padding: 0; overflow: hidden;">
                <div class="tabla-wrap">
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
                            <?php foreach ($documentos as $d): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($d['nombre_archivo']) ?></strong></td>
                                    <td><?= htmlspecialchars($d['descripcion'] ?? '—') ?></td>
                                    <td><?= formatoTamano((int) $d['tamano_bytes']) ?></td>
                                    <td><?= htmlspecialchars($d['subido_por']) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($d['creado_en'])) ?></td>
                                    <td class="acciones" style="text-align: right; white-space: nowrap;">
                                        <?php if (strtolower(pathinfo($d['nombre_archivo'], PATHINFO_EXTENSION)) === 'pdf'): ?>
                                            <a href="?url=documentos/ver/<?= (int) $d['id_documento'] ?>" target="_blank">Ver</a>
                                        <?php endif; ?>
                                        <a href="?url=documentos/ver/<?= (int) $d['id_documento'] ?>&d=1">Descargar</a>
                                        <?php if ($puedeEliminar): ?>
                                            <form method="post" action="?url=documentos/eliminar/<?= (int) $d['id_documento'] ?>"
                                                  onsubmit="return confirm('¿Eliminar este archivo? Esta acción no se puede deshacer.');">
                                                <button type="submit" class="eliminar">Eliminar</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php endif; ?>

    </main>
</div>

<?php if (!empty($documentos)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    // Paleta del sistema
    const AZUL = '#2563eb';
    const AZUL_CLARO = '#3b82f6';
    const GRIS_TEXTO = '#6b7280';
    const GRIS_LINEA = '#e5e7eb';

    Chart.defaults.font.family = 'Arial, Helvetica, sans-serif';
    Chart.defaults.color = GRIS_TEXTO;

    const ejes = {
        x: { grid: { display: false } },
        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRIS_LINEA } }
    };

    function crear(id, config) {
        const el = document.getElementById(id);
        if (el) { new Chart(el, config); }
    }

    // PDF subidos por mes
    crear('chartDocsMes', {
        type: 'bar',
        data: {
            labels: <?= json_encode($mesLabels, JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{ label: 'Archivos', data: <?= json_encode($mesData) ?>, backgroundColor: AZUL_CLARO, hoverBackgroundColor: AZUL, borderRadius: 6 }]
        },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: ejes }
    });

    // Citas del paciente por mes
    crear('chartCitasMes', {
        type: 'line',
        data: {
            labels: <?= json_encode($mesLabels, JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{
                label: 'Citas',
                data: <?= json_encode($citaMesData) ?>,
                borderColor: AZUL,
                backgroundColor: 'rgba(59, 130, 246, 0.15)',
                fill: true,
                tension: 0.35,
                pointBackgroundColor: AZUL,
                pointRadius: 4
            }]
        },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: ejes }
    });

    // Tamaño de cada archivo
    crear('chartTamano', {
        type: 'bar',
        data: {
            labels: <?= json_encode($tamLabels, JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{ label: 'KB', data: <?= json_encode($tamData) ?>, backgroundColor: AZUL, hoverBackgroundColor: '#1d4ed8', borderRadius: 6 }]
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, grid: { color: GRIS_LINEA } },
                y: { grid: { display: false } }
            }
        }
    });

    // Citas por estado
    crear('chartEstados', {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($estadoLabels, JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{ data: <?= json_encode($estadoData) ?>, backgroundColor: <?= json_encode($estadoColors) ?>, borderColor: '#ffffff', borderWidth: 3 }]
        },
        options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
    });

    // Servicios recibidos
    crear('chartServicios', {
        type: 'bar',
        data: {
            labels: <?= json_encode($servLabels, JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{ label: 'Citas', data: <?= json_encode($servData) ?>, backgroundColor: AZUL_CLARO, hoverBackgroundColor: AZUL, borderRadius: 6 }]
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRIS_LINEA } },
                y: { grid: { display: false } }
            }
        }
    });
</script>
<?php endif; ?>
</body>
</html>

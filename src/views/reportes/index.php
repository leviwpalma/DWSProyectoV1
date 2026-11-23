<?php
/**
 * @var array $citasPorEstado
 * @var array $citasPorMes
 * @var array $serviciosTop
 * @var array $citasPorDia
 * @var array $citasPorMedico
 * @var array $pacientesPorGenero
 * @var int   $totalCitas
 * @var int   $totalAtendidas
 * @var int   $totalCanceladas
 * @var int   $totalPacientes
 */
// ---------- Preparación de datos para los gráficos ----------

// Estado de citas (colores alineados con los badges del sistema)
$coloresEstado = [
    'Programada' => '#3b82f6',
    'Confirmada' => '#1d4ed8',
    'Atendida'   => '#166534',
    'Cancelada'  => '#dc2626',
];
$estadoLabels = [];
$estadoData = [];
$estadoColors = [];
foreach ($citasPorEstado as $f) {
    $estadoLabels[] = $f['estado'];
    $estadoData[] = (int) $f['total'];
    $estadoColors[] = $coloresEstado[$f['estado']] ?? '#94a3b8';
}

// Últimos 6 meses (rellenando con 0 los meses sin citas)
$nombresMes = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
$mapaMes = [];
foreach ($citasPorMes as $f) {
    $mapaMes[$f['mes']] = (int) $f['total'];
}
$mesLabels = [];
$mesData = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime(date('Y-m-01') . " -{$i} month");
    $mesLabels[] = $nombresMes[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    $mesData[] = $mapaMes[date('Y-m', $ts)] ?? 0;
}

// Servicios más solicitados
$servLabels = array_column($serviciosTop, 'nombre');
$servData = array_map('intval', array_column($serviciosTop, 'total'));

// Citas por día de la semana (WEEKDAY: 0 = lunes)
$diasNombre = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
$diaData = array_fill(0, 7, 0);
foreach ($citasPorDia as $f) {
    $diaData[(int) $f['dia']] = (int) $f['total'];
}

// Citas por médico
$medLabels = array_column($citasPorMedico, 'medico');
$medData = array_map('intval', array_column($citasPorMedico, 'total'));

// Pacientes por género
$nombresGenero = ['M' => 'Masculino', 'F' => 'Femenino', 'Otro' => 'Otro', 'Sin dato' => 'Sin dato'];
$genLabels = [];
$genData = [];
foreach ($pacientesPorGenero as $f) {
    $genLabels[] = $nombresGenero[$f['genero']] ?? $f['genero'];
    $genData[] = (int) $f['total'];
}

$esDoctor = ($_SESSION['usuario']['rol'] ?? '') === 'Doctor';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - UnionDental</title>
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
        .header { margin-bottom: 28px; }
        .header h1 { margin: 0; font-size: 28px; }
        .header p { margin: 8px 0 0; color: #6b7280; font-size: 14px; }

        .cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 28px; }
        .card { background: #ffffff; padding: 24px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05); }
        .card-title { color: #6b7280; font-size: 14px; margin-bottom: 12px; }
        .card-number { font-size: 32px; font-weight: 700; color: #1f2937; }

        .charts { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .panel { background: #ffffff; padding: 26px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05); min-width: 0; }
        .panel.wide { grid-column: span 2; }
        .panel h2 { margin: 0 0 4px; font-size: 18px; }
        .panel .sub { margin: 0 0 18px; color: #6b7280; font-size: 13px; }
        .chart-box { position: relative; height: 280px; }

        .empty { height: 280px; display: flex; align-items: center; justify-content: center; text-align: center; color: #6b7280; font-size: 14px; }

        @media (max-width: 1100px) {
            .cards { grid-template-columns: repeat(2, 1fr); }
            .charts { grid-template-columns: 1fr; }
            .panel.wide { grid-column: span 1; }
        }
    </style>
</head>

<body>
<div class="app">

    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main">

        <div class="header">
            <h1>Reportes y estadísticas</h1>
            <p>
                <?= $esDoctor
                    ? 'Resumen gráfico de tus citas y pacientes.'
                    : 'Resumen gráfico de la actividad de la clínica.' ?>
            </p>
        </div>

        <div class="cards">
            <div class="card">
                <div class="card-title">Total de citas</div>
                <div class="card-number"><?= (int) $totalCitas ?></div>
            </div>
            <div class="card">
                <div class="card-title">Citas atendidas</div>
                <div class="card-number"><?= (int) $totalAtendidas ?></div>
            </div>
            <div class="card">
                <div class="card-title">Citas canceladas</div>
                <div class="card-number"><?= (int) $totalCanceladas ?></div>
            </div>
            <div class="card">
                <div class="card-title">Pacientes activos</div>
                <div class="card-number"><?= (int) $totalPacientes ?></div>
            </div>
        </div>

        <div class="charts">

            <div class="panel wide">
                <h2>Citas por mes</h2>
                <p class="sub">Últimos 6 meses, sin contar citas canceladas.</p>
                <div class="chart-box"><canvas id="chartMeses"></canvas></div>
            </div>

            <div class="panel">
                <h2>Citas por estado</h2>
                <p class="sub">Distribución general de las citas.</p>
                <?php if (empty($estadoData)): ?>
                    <div class="empty">Aún no hay citas registradas.</div>
                <?php else: ?>
                    <div class="chart-box"><canvas id="chartEstados"></canvas></div>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h2>Servicios más solicitados</h2>
                <p class="sub">Top 5 por cantidad de citas.</p>
                <?php if (empty($servData)): ?>
                    <div class="empty">Aún no hay citas registradas.</div>
                <?php else: ?>
                    <div class="chart-box"><canvas id="chartServicios"></canvas></div>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h2>Citas por día de la semana</h2>
                <p class="sub">Días con mayor demanda.</p>
                <div class="chart-box"><canvas id="chartDias"></canvas></div>
            </div>

            <?php if (!$esDoctor): ?>
                <div class="panel">
                    <h2>Citas por médico</h2>
                    <p class="sub">Carga de trabajo por profesional.</p>
                    <?php if (empty($medData)): ?>
                        <div class="empty">Aún no hay citas registradas.</div>
                    <?php else: ?>
                        <div class="chart-box"><canvas id="chartMedicos"></canvas></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="panel">
                <h2>Pacientes por género</h2>
                <p class="sub">Solo pacientes activos.</p>
                <?php if (empty($genData)): ?>
                    <div class="empty">Aún no hay pacientes registrados.</div>
                <?php else: ?>
                    <div class="chart-box"><canvas id="chartGenero"></canvas></div>
                <?php endif; ?>
            </div>

        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    // Paleta del sistema
    const AZUL = '#2563eb';
    const AZUL_CLARO = '#3b82f6';
    const AZUL_SUAVE = '#dbeafe';
    const GRIS_TEXTO = '#6b7280';
    const GRIS_LINEA = '#e5e7eb';
    const PALETA = ['#2563eb', '#3b82f6', '#1d4ed8', '#93c5fd', '#64748b', '#cbd5e1'];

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

    // Citas por mes (línea con área)
    crear('chartMeses', {
        type: 'line',
        data: {
            labels: <?= json_encode($mesLabels, JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{
                label: 'Citas',
                data: <?= json_encode($mesData) ?>,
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

    // Citas por estado (dona)
    crear('chartEstados', {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($estadoLabels, JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{
                data: <?= json_encode($estadoData) ?>,
                backgroundColor: <?= json_encode($estadoColors) ?>,
                borderColor: '#ffffff',
                borderWidth: 3
            }]
        },
        options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
    });

    // Servicios más solicitados (barras horizontales)
    crear('chartServicios', {
        type: 'bar',
        data: {
            labels: <?= json_encode($servLabels, JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{
                label: 'Citas',
                data: <?= json_encode($servData) ?>,
                backgroundColor: AZUL_CLARO,
                hoverBackgroundColor: AZUL,
                borderRadius: 6
            }]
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

    // Citas por día de la semana (barras)
    crear('chartDias', {
        type: 'bar',
        data: {
            labels: <?= json_encode($diasNombre, JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{
                label: 'Citas',
                data: <?= json_encode($diaData) ?>,
                backgroundColor: AZUL_CLARO,
                hoverBackgroundColor: AZUL,
                borderRadius: 6
            }]
        },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: ejes }
    });

    // Citas por médico (barras horizontales)
    crear('chartMedicos', {
        type: 'bar',
        data: {
            labels: <?= json_encode($medLabels, JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{
                label: 'Citas',
                data: <?= json_encode($medData) ?>,
                backgroundColor: AZUL,
                hoverBackgroundColor: '#1d4ed8',
                borderRadius: 6
            }]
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

    // Pacientes por género (pastel)
    crear('chartGenero', {
        type: 'pie',
        data: {
            labels: <?= json_encode($genLabels, JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{
                data: <?= json_encode($genData) ?>,
                backgroundColor: PALETA,
                borderColor: '#ffffff',
                borderWidth: 3
            }]
        },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
</script>
</body>
</html>

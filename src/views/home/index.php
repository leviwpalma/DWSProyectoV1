<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio - UnionDental</title>
    <link rel="stylesheet" href="css/app.css">
    <style>
        .stat-label {
            color: #64748b;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #0f172a;
        }
        .quick-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
<div class="app">

    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main">
        <div class="header">
            <div>
                <h1>Resumen de la clínica</h1>
                <p>Bienvenido al sistema de gestión de UnionDental.</p>
            </div>
        </div>

        <div class="grid-3" style="margin-bottom: 24px;">
            <div class="card">
                <div class="stat-label">Citas de hoy</div>
                <div class="stat-value"><?= $totalCitasHoy ?? 0 ?></div>
            </div>
            <div class="card">
                <div class="stat-label">Pacientes registrados</div>
                <div class="stat-value"><?= $totalPacientes ?? 0 ?></div>
            </div>
            <div class="card">
                <div class="stat-label">Servicios activos</div>
                <div class="stat-value"><?= $totalServicios ?? 0 ?></div>
            </div>
        </div>

        <div class="card">
            <h2 style="margin-top: 0; margin-bottom: 18px; font-size: 18px;">Accesos rápidos</h2>
            <div class="quick-actions">
                <?php if (($_SESSION['usuario']['rol'] ?? '') === 'Administrador'): ?>
                    <a href="?url=personal/index" class="btn btn-primary">Gestionar Personal</a>
                <?php endif; ?>
                <a href="?url=medicos/horarios" class="btn btn-secondary">Disponibilidad Médica</a>
                <a href="?url=citas/index" class="btn btn-secondary">Agenda y Citas</a>
                <a href="?url=pacientes/index" class="btn btn-secondary">Pacientes</a>
                <?php if (($_SESSION['usuario']['rol'] ?? '') === 'Administrador'): ?>
                    <a href="?url=servicio/index" class="btn btn-secondary">Ver Servicios</a>
                    <a href="?url=servicio/crear" class="btn btn-secondary">Nuevo Servicio</a>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
</body>
</html>
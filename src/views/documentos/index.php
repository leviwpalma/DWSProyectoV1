<?php
/**
 * @var array  $pacientes
 * @var string $q
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documentos - UnionDental</title>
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
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; gap: 16px; flex-wrap: wrap; }
        .header h1 { margin: 0; font-size: 28px; }
        .header p { margin: 6px 0 0; color: #6b7280; font-size: 14px; }

        .search { display: flex; gap: 10px; }
        .search input { padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; width: 260px; }
        .search input:focus { outline: none; border-color: #2563eb; }
        .btn-primary { display: inline-block; background: #2563eb; color: white; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-weight: 600; font-size: 14px; border: none; cursor: pointer; }
        .btn-primary:hover { background: #1d4ed8; }

        .card { background: white; border-radius: 12px; box-shadow: 0 4px 18px rgba(0, 0, 0, 0.05); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        thead { background: #f8fafc; }
        th, td { padding: 14px 16px; border-bottom: 1px solid #e5e7eb; font-size: 14px; }
        th { font-weight: 600; color: #475569; }
        tr:hover td { background: #fbfcfe; }
        .pill { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #dbeafe; color: #1e40af; }
        .pill.cero { background: #e5e7eb; color: #4b5563; }
        .acciones a { text-decoration: none; font-weight: 600; font-size: 13px; color: #2563eb; }
        .acciones a:hover { text-decoration: underline; }
        .empty { padding: 35px; text-align: center; color: #6b7280; font-size: 14px; }
    </style>
</head>
<body>
<div class="app">

    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <main class="main">

        <div class="header">
            <div>
                <h1>Documentos del paciente</h1>
                <p>Selecciona un paciente para subir PDF o Excel a su expediente y ver sus gráficas.</p>
            </div>

            <form class="search" method="get" action="">
                <input type="hidden" name="url" value="documentos/index">
                <input type="text" name="q" placeholder="Buscar por nombre o expediente" value="<?= htmlspecialchars($q) ?>">
                <button type="submit" class="btn-primary">Buscar</button>
            </form>
        </div>

        <div class="card">
            <?php if (empty($pacientes)): ?>
                <div class="empty">No se encontraron pacientes.</div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Expediente</th>
                            <th>Paciente</th>
                            <th>Archivos subidos</th>
                            <th style="text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pacientes as $p): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['codigo_expediente']) ?></strong></td>
                                <td><?= htmlspecialchars($p['nombres'] . ' ' . $p['apellidos']) ?></td>
                                <td>
                                    <span class="pill <?= (int) $p['total_docs'] === 0 ? 'cero' : '' ?>">
                                        <?= (int) $p['total_docs'] ?>
                                    </span>
                                </td>
                                <td class="acciones" style="text-align: right;">
                                    <a href="?url=documentos/paciente/<?= (int) $p['id_paciente'] ?>">Subir / ver archivos y gráficas</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </main>
</div>
</body>
</html>

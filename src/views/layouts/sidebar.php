<?php
$urlActual = $_GET['url'] ?? 'home/index';
$rolActual = $_SESSION['usuario']['rol'] ?? '';
$nombreUsuario = trim(($_SESSION['usuario']['nombre'] ?? '') . ' ' . ($_SESSION['usuario']['apellido'] ?? ''));

$esActivo = function (string $prefijo) use ($urlActual): string {
    return str_starts_with($urlActual, $prefijo) ? 'active' : '';
};

$logoSvg = '
<svg width="32" height="32" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="flex-shrink: 0;">
    <defs>
        <linearGradient id="udGrad" x1="4" y1="4" x2="36" y2="36" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#2563eb"/>
            <stop offset="100%" stop-color="#0ea5e9"/>
        </linearGradient>
    </defs>
    <rect width="40" height="40" rx="11" fill="url(#udGrad)"/>
    <path d="M13.5 11.5C11.2 11.5 9.5 13.4 9.8 15.8C10.3 19.6 11.4 26.8 14.1 28.4C15.5 29.2 16.8 27.6 17.6 24.8C18.2 22.8 19.1 22.1 20 22.1C20.9 22.1 21.8 22.8 22.4 24.8C23.2 27.6 24.5 29.2 25.9 28.4C28.6 26.8 29.7 19.6 30.2 15.8C30.5 13.4 28.8 11.5 26.5 11.5C24.4 11.5 22.5 12.6 20 12.6C17.5 12.6 15.6 11.5 13.5 11.5Z" fill="#ffffff"/>
    <path d="M14.5 17.5C16.2 19.4 23.8 19.4 25.5 17.5" stroke="#0ea5e9" stroke-width="2.2" stroke-linecap="round"/>
</svg>';
?>

<div class="mobile-topbar">
    <div style="display: flex; align-items: center; gap: 10px;">
        <?= $logoSvg ?>
        <div class="logo" style="margin-bottom: 0; font-size: 20px;">Union<span>Dental</span></div>
    </div>
    <button type="button" class="menu-toggle" onclick="toggleSidebar()" aria-label="Abrir menú">
        ☰ Menú
    </button>
</div>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="appSidebar">
    <div style="display: flex; align-items: center; gap: 11px; margin-bottom: 24px;">
        <?= $logoSvg ?>
        <div class="logo" style="margin-bottom: 0;">Union<span>Dental</span></div>
    </div>

    <ul class="menu">
        <li><a href="?url=home/index" class="<?= $esActivo('home/') ?>">Inicio</a></li>

        <?php if ($rolActual === 'Administrador'): ?>
            <li><a href="?url=personal/index" class="<?= $esActivo('personal/') ?>">Personal</a></li>
            <li><a href="?url=servicio/" class="<?= $esActivo('servicio/') ?>">Servicios</a></li>
        <?php endif; ?>

        <li><a href="?url=medicos/horarios" class="<?= $esActivo('medicos/horarios') ?>">Disponibilidad</a></li>
        <li><a href="?url=citas/" class="<?= $esActivo('citas/') || $esActivo('consultas/') ? 'active' : '' ?>">Calendario</a></li>
        <li><a href="?url=pacientes/" class="<?= $esActivo('pacientes/') ?>">Pacientes</a></li>
        <li><a href="?url=configuracion/" class="<?= $esActivo('configuracion/') ?>">Configuración</a></li>
    </ul>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-name"><?= htmlspecialchars($nombreUsuario) ?></div>
            <div class="user-role"><?= htmlspecialchars($rolActual) ?></div>
        </div>
        <a href="?url=auth/logout" class="logout-link">Cerrar sesión</a>
    </div>
</aside>

<script>
function toggleSidebar() {
    document.getElementById('appSidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('open');
}
</script>